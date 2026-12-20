<?php
/**
 * services/roundEngine.php — Round lifecycle and settlement.
 * The engine is lazy: tick() is called on game requests and closes/settles
 * any expired round before returning the live one.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../games/colorPrediction.php';
require_once __DIR__ . '/wallet.php';

if (!function_exists('getSetting')) {
    function getSetting(PDO $pdo, string $key, $default = null)
    {
        $stmt = $pdo->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : $default;
    }
}

if (!function_exists('getRoundDuration')) {
    function getRoundDuration(PDO $pdo): int
    {
        $value = (int)getSetting($pdo, 'round_duration', 60);
        return max(15, min(600, $value ?: 60));
    }
}

if (!function_exists('createRound')) {
    function createRound(PDO $pdo, string $gameType): array
    {
        $duration = getRoundDuration($pdo);
        $startedAt = new DateTimeImmutable('now');
        $endsAt = $startedAt->modify('+' . $duration . ' seconds');

        $stmt = $pdo->prepare('INSERT INTO game_rounds (game_type, round_no, status, started_at, betting_ends_at) VALUES (?,?,?,?,?)');
        $stmt->execute([
            $gameType,
            0,
            'betting',
            $startedAt->format('Y-m-d H:i:s'),
            $endsAt->format('Y-m-d H:i:s'),
        ]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE game_rounds SET round_no = ? WHERE id = ?')->execute([$id, $id]);

        return [
            'id' => $id,
            'game_type' => $gameType,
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

if (!function_exists('closeAndSettle')) {
    /**
     * Settle a round atomically. Returns the final result array.
     */
    function closeAndSettle(PDO $pdo, int $roundId, string $gameType): array
    {
        $startedHere = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = ? FOR UPDATE');
            $stmt->execute([$roundId, $gameType]);
            $round = $stmt->fetch();
            if (!$round) {
                throw new RuntimeException('Round not found');
            }

            if ($round['status'] === 'result' && !empty($round['result'])) {
                $existing = json_decode((string)$round['result'], true);
                if ($startedHere) {
                    $pdo->commit();
                }
                return is_array($existing) ? $existing : [];
            }

            // Forced result (admin control) applies to exactly one round.
            $forced = null;
            $stmt = $pdo->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
            $stmt->execute(['forced_result_' . $gameType]);
            $forcedRow = $stmt->fetch();
            if ($forcedRow && $forcedRow['value'] !== '') {
                $decoded = json_decode((string)$forcedRow['value'], true);
                if (is_array($decoded) && isset($decoded['number'])) {
                    $forced = [
                        'number' => (int)$decoded['number'],
                        'color' => (string)($decoded['color'] ?? ''),
                        'size' => (string)($decoded['size'] ?? ''),
                    ];
                    if ($forced['color'] === '' || $forced['size'] === '') {
                        $forced = resultForNumber($forced['number']);
                    }
                }
                $pdo->prepare('DELETE FROM settings WHERE `key` = ?')->execute(['forced_result_' . $gameType]);
            }

            $stmt = $pdo->prepare('SELECT * FROM bets WHERE round_id = ? AND status = "pending" FOR UPDATE');
            $stmt->execute([$roundId]);
            $bets = $stmt->fetchAll();

            if ($forced) {
                $result = $forced;
            } elseif ((string)getSetting($pdo, 'profit_mode', 'on') === 'on') {
                $minProfit = (float)getSetting($pdo, 'min_profit', 1);
                $topProbability = (float)getSetting($pdo, 'profit_top_probability', 0.7);
                $result = profitResult($bets, $minProfit, $topProbability);
            } else {
                $result = generateResult();
            }

            $stmt = $pdo->prepare('UPDATE game_rounds SET status = "result", result = ?, ended_at = NOW() WHERE id = ? AND status <> "result"');
            $stmt->execute([json_encode($result), $roundId]);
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
                $win = isWin((string)$bet['selection'], $result);
                if ($win) {
                    $payout = round((float)$bet['amount'] * multiplier((string)$bet['selection']), 2);
                    $updateBet->execute(['won', $payout, $bet['id']]);
                    credit(
                        $pdo,
                        (int)$bet['user_id'],
                        $payout,
                        'win',
                        'round:' . $roundId,
                        'Win on ' . $bet['selection'],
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

if (!function_exists('tick')) {
    /**
     * Return the current betting round, settling and replacing an expired one.
     * Uses a MySQL advisory lock so concurrent polls cannot double-settle.
     */
    function tick(PDO $pdo, string $gameType): ?array
    {
        $lockName = 'wx_round_' . preg_replace('/[^a-z0-9_]/i', '', $gameType);
        $hasLock = false;
        try {
            $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
            $stmt->execute([$lockName]);
            $hasLock = ((int)$stmt->fetchColumn()) === 1;

            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$gameType]);
            $round = $stmt->fetch();

            // Another request holds the lock and is already advancing the
            // lifecycle. Serve the latest known round without touching state;
            // creating rounds here would produce orphan rounds that never
            // settle (and bets stuck on them forever).
            if (!$hasLock) {
                return $round ?: null;
            }

            if (!$round) {
                return createRound($pdo, $gameType);
            }

            $now = time();
            $endsAt = strtotime((string)$round['betting_ends_at']);

            if ($round['status'] === 'betting' && $endsAt !== false && $now >= $endsAt) {
                $pdo->prepare('UPDATE game_rounds SET status = "closed" WHERE id = ? AND status = "betting"')
                    ->execute([$round['id']]);
                closeAndSettle($pdo, (int)$round['id'], $gameType);
                return createRound($pdo, $gameType);
            }

            if (in_array($round['status'], ['closed', 'result'], true)) {
                return createRound($pdo, $gameType);
            }

            return $round;
        } catch (Throwable $e) {
            error_log('[roundEngine] ' . $e->getMessage());
            // Fall back to the latest round if settlement fails.
            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$gameType]);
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
