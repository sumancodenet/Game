<?php
/**
 * services/coinflipEngine.php — Coin Flip round lifecycle and settlement.
 *
 * Rounds are lazy like the colour-prediction engine: tick() is called on every
 * game request, closes any expired round, settles it, and opens the next one.
 *
 * Outcome rule: the side that leaves the house with the larger profit wins.
 * With a 2x payout the house profit is (losing stake - winning stake), so the
 * engine simply picks the side with the smaller total stake.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/wallet.php';

if (!function_exists('coinflipSetting')) {
    function coinflipSetting(PDO $pdo, string $key, $default = null)
    {
        $stmt = $pdo->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : $default;
    }
}

if (!function_exists('coinflipDuration')) {
    function coinflipDuration(PDO $pdo): int
    {
        $value = (int)coinflipSetting($pdo, 'coinflip_duration', 30);
        return max(10, min(300, $value ?: 30));
    }
}

if (!function_exists('coinflipMaxPlayers')) {
    function coinflipMaxPlayers(PDO $pdo): int
    {
        $value = (int)coinflipSetting($pdo, 'coinflip_max_players', 30);
        return max(2, min(500, $value ?: 30));
    }
}

if (!function_exists('coinflipCreateRound')) {
    function coinflipCreateRound(PDO $pdo): array
    {
        $duration = coinflipDuration($pdo);
        $startedAt = new DateTimeImmutable('now');
        $endsAt = $startedAt->modify('+' . $duration . ' seconds');

        $stmt = $pdo->prepare('INSERT INTO game_rounds (game_type, round_no, status, started_at, betting_ends_at) VALUES (?,?,?,?,?)');
        $stmt->execute([
            'coinflip',
            0,
            'betting',
            $startedAt->format('Y-m-d H:i:s'),
            $endsAt->format('Y-m-d H:i:s'),
        ]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE game_rounds SET round_no = ? WHERE id = ?')->execute([$id, $id]);

        return [
            'id' => $id,
            'game_type' => 'coinflip',
            'round_no' => $id,
            'status' => 'betting',
            'result' => null,
            'started_at' => $startedAt->format('Y-m-d H:i:s'),
            'betting_ends_at' => $endsAt->format('Y-m-d H:i:s'),
            'ended_at' => null,
            'duration' => $duration,
        ];
    }
}

if (!function_exists('coinflipChooseSide')) {
    /**
     * Pick the side that maximises house profit. A tie is random.
     *
     * @param array<int,array<string,mixed>> $bets
     */
    function coinflipChooseSide(array $bets): string
    {
        $heads = 0.0;
        $tails = 0.0;
        foreach ($bets as $bet) {
            $amount = (float)($bet['amount'] ?? 0);
            if (strtolower((string)($bet['selection'] ?? '')) === 'tails') {
                $tails += $amount;
            } else {
                $heads += $amount;
            }
        }

        // Profit if heads wins = tails - heads, and vice versa.
        $profitHeads = $tails - $heads;
        $profitTails = $heads - $tails;

        if (abs($profitHeads - $profitTails) < 0.00001) {
            return mt_rand(0, 1) === 1 ? 'heads' : 'tails';
        }
        return $profitHeads > $profitTails ? 'heads' : 'tails';
    }
}

if (!function_exists('coinflipSettle')) {
    /**
     * Settle one coin-flip round atomically and return the result array.
     */
    function coinflipSettle(PDO $pdo, int $roundId): array
    {
        $startedHere = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = "coinflip" FOR UPDATE');
            $stmt->execute([$roundId]);
            $round = $stmt->fetch();
            if (!$round) {
                throw new RuntimeException('Round not found');
            }

            if ($round['status'] === 'result' && !empty($round['result'])) {
                $existing = json_decode((string)$round['result'], true);
                if ($startedHere) {
                    $pdo->commit();
                }
                return is_array($existing) ? $existing : ['side' => 'heads'];
            }

            $stmt = $pdo->prepare('SELECT * FROM bets WHERE round_id = ? AND status = "pending" FOR UPDATE');
            $stmt->execute([$roundId]);
            $bets = $stmt->fetchAll();

            if (strtolower((string)coinflipSetting($pdo, 'profit_mode', 'on')) === 'on') {
                $side = coinflipChooseSide($bets);
            } else {
                $side = mt_rand(0, 1) === 1 ? 'heads' : 'tails';
            }

            $result = ['side' => $side];

            $stmt = $pdo->prepare('UPDATE game_rounds SET status = "result", result = ?, ended_at = ? WHERE id = ? AND status <> "result"');
            $stmt->execute([json_encode($result), date('Y-m-d H:i:s'), $roundId]);
            if ($stmt->rowCount() === 0) {
                // Another worker settled it first.
                $stmt = $pdo->prepare('SELECT result FROM game_rounds WHERE id = ?');
                $stmt->execute([$roundId]);
                $row = $stmt->fetch();
                if ($startedHere) {
                    $pdo->commit();
                }
                $decoded = $row ? json_decode((string)$row['result'], true) : null;
                return is_array($decoded) ? $decoded : $result;
            }

            $updateBet = $pdo->prepare('UPDATE bets SET status = ?, payout = ? WHERE id = ?');
            foreach ($bets as $bet) {
                $win = strtolower((string)$bet['selection']) === $side;
                if ($win) {
                    $payout = round((float)$bet['amount'] * 2, 2);
                    $updateBet->execute(['won', $payout, $bet['id']]);
                    credit(
                        $pdo,
                        (int)$bet['user_id'],
                        $payout,
                        'win',
                        'coinflip:' . $roundId,
                        'Coin Flip win (' . $side . ')',
                        false
                    );
                } else {
                    $updateBet->execute(['lost', 0, $bet['id']]);
                }
            }

            if ($startedHere) {
                $pdo->commit();
            }
            return $result;
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('coinflipTick')) {
    /**
     * Return the current betting round, settling and replacing an expired one.
     * A MySQL advisory lock keeps concurrent polls from double-settling.
     */
    function coinflipTick(PDO $pdo): ?array
    {
        $lockName = 'wx_round_coinflip';
        $hasLock = false;
        try {
            $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
            $stmt->execute([$lockName]);
            $hasLock = ((int)$stmt->fetchColumn()) === 1;

            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE game_type = "coinflip" ORDER BY id DESC LIMIT 1');
            $stmt->execute();
            $round = $stmt->fetch();

            if (!$round) {
                return coinflipCreateRound($pdo);
            }

            $now = time();
            $endsAt = strtotime((string)$round['betting_ends_at']);

            if ($round['status'] === 'betting' && $endsAt !== false && $now >= $endsAt) {
                $pdo->prepare('UPDATE game_rounds SET status = "closed" WHERE id = ? AND status = "betting"')
                    ->execute([$round['id']]);
                coinflipSettle($pdo, (int)$round['id']);
                // Re-fetch the settled round; do NOT create the next round yet.
                // The next round opens only after the result has been on screen
                // for a while (see the 'result' branch below).
                $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ?');
                $stmt->execute([$round['id']]);
                $fresh = $stmt->fetch();
                return $fresh ?: $round;
            }

            if ($round['status'] === 'closed') {
                coinflipSettle($pdo, (int)$round['id']);
                $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ?');
                $stmt->execute([$round['id']]);
                $fresh = $stmt->fetch();
                return $fresh ?: $round;
            }

            if ($round['status'] === 'result') {
                // Keep the result round visible for ~13s so the client can finish
                // the flip animation before the next betting round begins.
                $endedAt = strtotime((string)$round['ended_at']);
                if ($endedAt !== false && $now >= $endedAt + 13) {
                    return coinflipCreateRound($pdo);
                }
                return $round;
            }

            return $round;
        } catch (Throwable $e) {
            error_log('[coinflipEngine] ' . $e->getMessage());
            // Fall back to the latest round; the client keeps polling.
            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE game_type = "coinflip" ORDER BY id DESC LIMIT 1');
            $stmt->execute();
            return $stmt->fetch() ?: null;
        } finally {
            if ($hasLock) {
                try {
                    $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
                } catch (Throwable $e) {
                    // ignore
                }
            }
        }
    }
}
