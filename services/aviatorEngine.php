<?php
/**
 * services/aviatorEngine.php — Shared-round Aviator (crash) game lifecycle.
 *
 * Round flow:
 *   betting  -> players place a bet before takeoff
 *   flying   -> multiplier rises from 1.00x; players may cash out
 *   result   -> plane crashed at a hidden pre-decided multiplier
 *
 * The crash multiplier is generated when betting closes and stored in
 * game_rounds.result. It is never exposed to clients while the round is flying.
 * The game reuses the existing game_rounds / bets tables; no extra table is
 * needed.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/wallet.php';

if (!function_exists('aviatorSetting')) {
    function aviatorSetting(PDO $pdo, string $key, $default = null)
    {
        return setting($pdo, $key, $default);
    }
}

if (!function_exists('aviatorBettingDuration')) {
    function aviatorBettingDuration(PDO $pdo): int
    {
        $value = (int)aviatorSetting($pdo, 'aviator_betting_duration', 10);
        return max(5, min(60, $value ?: 10));
    }
}

if (!function_exists('aviatorResultPause')) {
    function aviatorResultPause(PDO $pdo): int
    {
        $value = (int)aviatorSetting($pdo, 'aviator_result_pause', 5);
        return max(2, min(30, $value ?: 5));
    }
}

if (!function_exists('aviatorHouseEdge')) {
    function aviatorHouseEdge(PDO $pdo): float
    {
        $value = (float)aviatorSetting($pdo, 'aviator_house_edge', 0.03);
        return max(0.0, min(0.20, $value));
    }
}

if (!function_exists('aviatorGrowthRate')) {
    function aviatorGrowthRate(PDO $pdo): float
    {
        $value = (float)aviatorSetting($pdo, 'aviator_growth_rate', 0.09);
        return max(0.02, min(0.30, $value ?: 0.09));
    }
}

if (!function_exists('aviatorMaxMultiplier')) {
    function aviatorMaxMultiplier(PDO $pdo): float
    {
        $value = (float)aviatorSetting($pdo, 'aviator_max_multiplier', 100);
        return max(2.0, min(1000.0, $value ?: 100.0));
    }
}

if (!function_exists('aviatorCrashMultiplier')) {
    /**
     * Provably-fair style crash draw with a house edge:
     *   crash = (1 - edge) / (1 - r), clamped to 1.00 .. max
     *
     * P(crash <= 1) is the house edge (instant crash) and
     * P(crash >= x) = (1 - edge) / x, so cashing out at any target x has a
     * return-to-player of about (1 - edge).
     */
    function aviatorCrashMultiplier(PDO $pdo): float
    {
        // Admin-forced crash (one-time): if set, use it and clear it.
        $forced = aviatorForcedCrash($pdo);
        if ($forced !== null) {
            $max = aviatorMaxMultiplier($pdo);
            $forced = min($forced, $max);
            return max(1.00, round($forced, 2));
        }

        $edge = aviatorHouseEdge($pdo);
        $max = aviatorMaxMultiplier($pdo);
        $r = mt_rand() / mt_getrandmax();

        $crash = (1 - $edge) / max(0.000001, (1 - $r));
        $crash = min($crash, $max);
        return max(1.00, round($crash, 2));
    }

    function aviatorForcedCrash(PDO $pdo): ?float
    {
        $value = setting($pdo, 'aviator_forced_crash', '');
        if ($value === '' || $value === null) {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $forced = (float)$value;
        if ($forced < 1) {
            return null;
        }
        // Consume the one-time forced value.
        $pdo->prepare('DELETE FROM settings WHERE `key` = ?')->execute(['aviator_forced_crash']);
        return $forced;
    }
}

if (!function_exists('aviatorGrowthMultiplier')) {
    function aviatorGrowthMultiplier(float $elapsedSeconds, float $rate): float
    {
        if ($elapsedSeconds <= 0) {
            return 1.0;
        }
        return exp($rate * $elapsedSeconds);
    }
}

if (!function_exists('aviatorCrashElapsed')) {
    function aviatorCrashElapsed(float $crash, float $rate): float
    {
        if ($crash <= 1.0) {
            return 0.0;
        }
        return log($crash) / max(0.000001, $rate);
    }
}

if (!function_exists('aviatorCreateRound')) {
    function aviatorCreateRound(PDO $pdo): array
    {
        $duration = aviatorBettingDuration($pdo);
        $startedAt = new DateTimeImmutable('now');
        $endsAt = $startedAt->modify('+' . $duration . ' seconds');

        $stmt = $pdo->prepare(
            'INSERT INTO game_rounds (game_type, round_no, status, started_at, betting_ends_at)
             VALUES (?,?,?,?,?)'
        );
        $stmt->execute([
            'aviator',
            0,
            'betting',
            $startedAt->format('Y-m-d H:i:s'),
            $endsAt->format('Y-m-d H:i:s'),
        ]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE game_rounds SET round_no = ? WHERE id = ?')->execute([$id, $id]);

        $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }
}

if (!function_exists('aviatorRoundCrash')) {
    /**
     * Read the hidden crash multiplier from a round row.
     */
    function aviatorRoundCrash(array $round): ?float
    {
        if (empty($round['result'])) {
            return null;
        }
        $decoded = json_decode((string)$round['result'], true);
        if (!is_array($decoded) || !isset($decoded['crash_multiplier'])) {
            return null;
        }
        return (float)$decoded['crash_multiplier'];
    }
}

if (!function_exists('aviatorCloseBetting')) {
    /**
     * Lock in the crash multiplier and move the round to the flying phase.
     */
    function aviatorCloseBetting(PDO $pdo, int $roundId): void
    {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = "aviator" FOR UPDATE');
            $stmt->execute([$roundId]);
            $round = $stmt->fetch();
            if (!$round) {
                $pdo->commit();
                return;
            }
            if ((string)$round['status'] !== 'betting') {
                $pdo->commit();
                return;
            }

            $crash = aviatorCrashMultiplier($pdo);
            $stmt = $pdo->prepare(
                'UPDATE game_rounds SET status = "closed", result = ? WHERE id = ? AND status = "betting"'
            );
            $stmt->execute([json_encode(['crash_multiplier' => $crash]), $roundId]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('aviatorSettle')) {
    /**
     * Crash the round and mark every still-pending bet as lost. Players who
     * already cashed out are paid at cash-out time and are left untouched.
     */
    function aviatorSettle(PDO $pdo, int $roundId): ?array
    {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = "aviator" FOR UPDATE');
            $stmt->execute([$roundId]);
            $round = $stmt->fetch();
            if (!$round) {
                $pdo->commit();
                return null;
            }

            $crash = aviatorRoundCrash($round);
            if ($crash === null) {
                $crash = aviatorCrashMultiplier($pdo);
            }

            $result = ['crash_multiplier' => $crash];

            if ((string)$round['status'] === 'result') {
                $pdo->commit();
                return $result;
            }

            // Mark the round ended when the result is revealed to clients so the
            // crash screen always gets its full result pause, even if the server
            // was not polled for a while.
            $stmt = $pdo->prepare(
                'UPDATE game_rounds
                 SET status = "result", result = ?, ended_at = ?
                 WHERE id = ? AND status <> "result"'
            );
            $stmt->execute([json_encode($result), date('Y-m-d H:i:s'), $roundId]);

            if ($stmt->rowCount() > 0) {
                $pdo->prepare(
                    'UPDATE bets SET status = "lost", payout = 0
                     WHERE round_id = ? AND status = "pending"'
                )->execute([$roundId]);
            }

            $pdo->commit();
            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('aviatorTick')) {
    /**
     * Return the current round, advancing the lifecycle when needed.
     * A MySQL advisory lock prevents concurrent requests from double-settling.
     */
    function aviatorTick(PDO $pdo): ?array
    {
        $lockName = 'wx_round_aviator';
        $hasLock = false;

        try {
            $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5)');
            $stmt->execute([$lockName]);
            $hasLock = ((int)$stmt->fetchColumn()) === 1;

            // Another request is already advancing the lifecycle. Serve the
            // latest known round without touching state; the next poll retries.
            if (!$hasLock) {
                $stmt = $pdo->prepare(
                    'SELECT * FROM game_rounds WHERE game_type = "aviator" ORDER BY id DESC LIMIT 1'
                );
                $stmt->execute();
                return $stmt->fetch() ?: null;
            }

            $stmt = $pdo->prepare(
                'SELECT * FROM game_rounds WHERE game_type = "aviator" ORDER BY id DESC LIMIT 1'
            );
            $stmt->execute();
            $round = $stmt->fetch();

            if (!$round) {
                return aviatorCreateRound($pdo);
            }

            $now = time();
            $status = (string)$round['status'];
            $flightStart = strtotime((string)$round['betting_ends_at']);

            if ($status === 'betting') {
                if ($flightStart !== false && $now >= $flightStart) {
                    aviatorCloseBetting($pdo, (int)$round['id']);
                    $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ?');
                    $stmt->execute([$round['id']]);
                    $fresh = $stmt->fetch() ?: $round;
                    $crash = aviatorRoundCrash($fresh);
                    if ($crash !== null) {
                        $crashAt = $flightStart + (int)ceil(aviatorCrashElapsed($crash, aviatorGrowthRate($pdo)));
                        if ($now >= $crashAt) {
                            aviatorSettle($pdo, (int)$fresh['id']);
                            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ?');
                            $stmt->execute([$round['id']]);
                            return $stmt->fetch() ?: $fresh;
                        }
                    }
                    return $fresh;
                }
                return $round;
            }

            if ($status === 'closed') {
                $crash = aviatorRoundCrash($round);
                if ($crash === null) {
                    aviatorSettle($pdo, (int)$round['id']);
                } else {
                    $crashAt = ($flightStart !== false ? $flightStart : $now)
                        + (int)ceil(aviatorCrashElapsed($crash, aviatorGrowthRate($pdo)));
                    if ($now >= $crashAt) {
                        aviatorSettle($pdo, (int)$round['id']);
                    } else {
                        return $round;
                    }
                }
                $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ?');
                $stmt->execute([$round['id']]);
                return $stmt->fetch() ?: $round;
            }

            if ($status === 'result') {
                $endedAt = strtotime((string)($round['ended_at'] ?? ''));
                if ($endedAt !== false && $now >= $endedAt + aviatorResultPause($pdo)) {
                    return aviatorCreateRound($pdo);
                }
                return $round;
            }

            return $round;
        } catch (Throwable $e) {
            error_log('[aviatorEngine] ' . $e->getMessage());
            $stmt = $pdo->prepare(
                'SELECT * FROM game_rounds WHERE game_type = "aviator" ORDER BY id DESC LIMIT 1'
            );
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

if (!function_exists('aviatorRoundPayload')) {
    /**
     * Client-safe round shape. The crash multiplier is hidden until the round
     * has actually crashed.
     */
    function aviatorRoundPayload(PDO $pdo, array $round): array
    {
        $dbStatus = (string)$round['status'];
        $status = $dbStatus === 'closed' ? 'flying' : $dbStatus;

        $started = strtotime((string)$round['started_at']);
        $ends = strtotime((string)$round['betting_ends_at']);
        $duration = ($started && $ends) ? max(1, $ends - $started) : aviatorBettingDuration($pdo);

        $result = null;
        if ($dbStatus === 'result') {
            $result = aviatorRoundCrash($round);
            $result = $result !== null ? ['crash_multiplier' => $result] : null;
        }

        return [
            'id' => (int)$round['id'],
            'round_no' => (int)$round['round_no'],
            'status' => $status,
            'result' => $result,
            'crash_multiplier' => $result['crash_multiplier'] ?? null,
            'started_at_iso' => iso_time((string)$round['started_at']),
            'betting_ends_at_iso' => iso_time((string)$round['betting_ends_at']),
            'flight_started_at_iso' => in_array($status, ['flying', 'result'], true)
                ? iso_time((string)$round['betting_ends_at'])
                : null,
            'ended_at_iso' => iso_time($round['ended_at'] ?? null),
            'duration' => $duration,
            'result_pause' => aviatorResultPause($pdo),
            'growth_rate' => aviatorGrowthRate($pdo),
        ];
    }
}

if (!function_exists('aviatorMyBet')) {
    function aviatorMyBet(PDO $pdo, int $roundId, int $userId): ?array
    {
        if ($roundId <= 0 || $userId <= 0) {
            return null;
        }
        $stmt = $pdo->prepare(
            'SELECT * FROM bets WHERE round_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$roundId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $amount = (float)$row['amount'];
        $payout = (float)$row['payout'];
        return [
            'id' => (int)$row['id'],
            'amount' => $amount,
            'payout' => $payout,
            'status' => (string)$row['status'],
            'cashout_multiplier' => ($amount > 0 && $payout > 0) ? round($payout / $amount, 2) : null,
        ];
    }
}
