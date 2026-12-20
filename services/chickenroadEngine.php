<?php
/**
 * services/chickenroadEngine.php — Solo "Chicken Road" game lifecycle.
 *
 * Unlike the shared-round games (colour prediction / coin flip), Chicken Road is
 * a per-player instant game:
 *   1. The player pays a stake to start.
 *   2. Each "cross" advances one lane. A hidden car may be waiting on that lane.
 *   3. Every safe lane increases the multiplier; the player may cash out anytime.
 *   4. Hitting a car loses the stake; reaching the last lane auto-cashes out.
 *
 * The crash lane is decided once at start and kept server-side, so refreshing
 * the page cannot change the outcome.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/wallet.php';

if (!function_exists('chickenroadEnsureSchema')) {
    function chickenroadEnsureSchema(PDO $pdo): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        // Never run DDL inside an open transaction: MySQL implicitly commits it.
        if ($pdo->inTransaction()) {
            return;
        }
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS chickenroad_games (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                stake DECIMAL(12,2) NOT NULL,
                difficulty VARCHAR(20) NOT NULL DEFAULT "medium",
                lane TINYINT UNSIGNED NOT NULL DEFAULT 0,
                max_lane TINYINT UNSIGNED NOT NULL DEFAULT 12,
                multiplier DECIMAL(10,2) NOT NULL DEFAULT 1.00,
                crash_lane TINYINT UNSIGNED NOT NULL DEFAULT 0,
                status ENUM("active","won","lost") NOT NULL DEFAULT "active",
                payout DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                ended_at TIMESTAMP NULL,
                INDEX idx_cr_user_status (user_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $done = true;
    }
}

if (!function_exists('chickenroadDifficulties')) {
    /**
     * Difficulty presets. "crash" is the per-lane chance of a car; "factor" is
     * the multiplier growth per safe lane (kept below 1/crash so the house has
     * a small edge on every lane).
     *
     * @return array<string,array<string,mixed>>
     */
    function chickenroadDifficulties(): array
    {
        return [
            'easy' => [
                'key' => 'easy', 'label' => 'Easy',
                'lanes' => 15, 'crash' => 0.20, 'factor' => 1.20,
            ],
            'medium' => [
                'key' => 'medium', 'label' => 'Medium',
                'lanes' => 12, 'crash' => 0.30, 'factor' => 1.36,
            ],
            'hard' => [
                'key' => 'hard', 'label' => 'Hard',
                'lanes' => 10, 'crash' => 0.45, 'factor' => 1.62,
            ],
            'daredevil' => [
                'key' => 'daredevil', 'label' => 'Daredevil',
                'lanes' => 8, 'crash' => 0.55, 'factor' => 2.05,
            ],
        ];
    }
}

if (!function_exists('chickenroadConfig')) {
    function chickenroadConfig(string $difficulty): array
    {
        $all = chickenroadDifficulties();
        return $all[$difficulty] ?? $all['medium'];
    }
}

if (!function_exists('chickenroadMultiplier')) {
    function chickenroadMultiplier(array $config, int $lane): float
    {
        if ($lane <= 0) {
            return 1.0;
        }
        return round(pow((float)$config['factor'], $lane), 2);
    }
}

if (!function_exists('chickenroadMultiplierTable')) {
    /**
     * @return array<int,float> lane => multiplier (lane 0 is the start line)
     */
    function chickenroadMultiplierTable(array $config): array
    {
        $table = [0 => 1.0];
        $lanes = (int)$config['lanes'];
        for ($lane = 1; $lane <= $lanes; $lane++) {
            $table[$lane] = chickenroadMultiplier($config, $lane);
        }
        return $table;
    }
}

if (!function_exists('chickenroadPickCrashLane')) {
    /**
     * Geometric draw: the first lane that rolls a car, or lanes+1 when the
     * player survives the whole road.
     */
    function chickenroadPickCrashLane(array $config): int
    {
        $lanes = (int)$config['lanes'];
        $chance = (float)$config['crash'];
        for ($lane = 1; $lane <= $lanes; $lane++) {
            if ((mt_rand() / mt_getrandmax()) < $chance) {
                return $lane;
            }
        }
        return $lanes + 1;
    }
}

if (!function_exists('chickenroadFormat')) {
    function chickenroadFormat(array $row): array
    {
        $config = chickenroadConfig((string)$row['difficulty']);
        $lane = (int)$row['lane'];
        $maxLane = (int)$row['max_lane'];
        $status = (string)$row['status'];
        $nextLane = $lane + 1;

        return [
            'id' => (int)$row['id'],
            'stake' => (float)$row['stake'],
            'difficulty' => (string)$row['difficulty'],
            'difficulty_label' => (string)$config['label'],
            'lane' => $lane,
            'max_lane' => $maxLane,
            'multiplier' => (float)$row['multiplier'],
            'next_multiplier' => $nextLane <= $maxLane
                ? chickenroadMultiplier($config, $nextLane)
                : (float)$row['multiplier'],
            'cashout_value' => round((float)$row['stake'] * (float)$row['multiplier'], 2),
            'status' => $status,
            'payout' => (float)$row['payout'],
            'hit_lane' => $status === 'lost' ? (int)$row['crash_lane'] : null,
            'created_at_iso' => iso_time($row['created_at'] ?? null),
            'ended_at_iso' => iso_time($row['ended_at'] ?? null),
        ];
    }
}

if (!function_exists('chickenroadState')) {
    function chickenroadState(PDO $pdo, int $gameId, int $userId): array
    {
        $stmt = $pdo->prepare('SELECT * FROM chickenroad_games WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$gameId, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Game not found');
        }
        return chickenroadFormat($row);
    }
}

if (!function_exists('chickenroadActiveGame')) {
    function chickenroadActiveGame(PDO $pdo, int $userId): ?array
    {
        chickenroadEnsureSchema($pdo);
        $stmt = $pdo->prepare('SELECT * FROM chickenroad_games WHERE user_id = ? AND status = "active" ORDER BY id DESC LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? chickenroadFormat($row) : null;
    }
}

if (!function_exists('chickenroadHistory')) {
    /**
     * @return array<int,array<string,mixed>>
     */
    function chickenroadHistory(PDO $pdo, int $userId, int $limit = 10): array
    {
        chickenroadEnsureSchema($pdo);
        $limit = max(1, min(50, $limit));
        $stmt = $pdo->prepare(
            'SELECT * FROM chickenroad_games
             WHERE user_id = ? AND status <> "active"
             ORDER BY id DESC LIMIT ' . $limit
        );
        $stmt->execute([$userId]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = chickenroadFormat($row);
        }
        return $out;
    }
}

if (!function_exists('chickenroadStart')) {
    /**
     * Debit the stake and open a new game.
     */
    function chickenroadStart(PDO $pdo, int $userId, float $amount, string $difficulty): array
    {
        chickenroadEnsureSchema($pdo);
        $config = chickenroadConfig($difficulty);
        $startedHere = false;

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            // Lock the player row first so two concurrent "start" requests
            // cannot both pass the active-game check below.
            $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            if ($stmt->fetchColumn() !== 'active') {
                throw new RuntimeException('Your account is not active. Contact support.');
            }

            $stmt = $pdo->prepare('SELECT id FROM chickenroad_games WHERE user_id = ? AND status = "active" FOR UPDATE');
            $stmt->execute([$userId]);
            if ($stmt->fetchColumn()) {
                throw new RuntimeException('Finish your current Chicken Road game first');
            }

            $wallet = debit($pdo, $userId, $amount, 'bet', 'chickenroad', 'Chicken Road stake', false);
            $crashLane = chickenroadPickCrashLane($config);

            $stmt = $pdo->prepare(
                'INSERT INTO chickenroad_games
                    (user_id, stake, difficulty, lane, max_lane, multiplier, crash_lane, status)
                 VALUES (?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $userId,
                $amount,
                (string)$config['key'],
                0,
                (int)$config['lanes'],
                1.00,
                $crashLane,
                'active',
            ]);
            $gameId = (int)$pdo->lastInsertId();

            if ($startedHere) {
                $pdo->commit();
            }

            return chickenroadState($pdo, $gameId, $userId) + ['balance' => $wallet['balance']];
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('chickenroadStep')) {
    /**
     * Advance one lane. Returns the fresh state (status "lost" on a crash and
     * "won" when the last lane auto-cashes out).
     */
    function chickenroadStep(PDO $pdo, int $userId, int $gameId): array
    {
        chickenroadEnsureSchema($pdo);
        $startedHere = false;

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM chickenroad_games WHERE id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$gameId, $userId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('Game not found');
            }
            if ((string)$row['status'] !== 'active') {
                throw new RuntimeException('This game has already ended');
            }

            $config = chickenroadConfig((string)$row['difficulty']);
            $lane = (int)$row['lane'];
            $maxLane = (int)$row['max_lane'];
            if ($lane >= $maxLane) {
                throw new RuntimeException('You already reached the finish line');
            }

            $nextLane = $lane + 1;
            $crashLane = (int)$row['crash_lane'];

            if ($nextLane >= $crashLane) {
                $pdo->prepare('UPDATE chickenroad_games SET status = "lost", payout = 0, ended_at = NOW() WHERE id = ?')
                    ->execute([$gameId]);
                if ($startedHere) {
                    $pdo->commit();
                }
                return chickenroadState($pdo, $gameId, $userId);
            }

            $multiplier = chickenroadMultiplier($config, $nextLane);

            if ($nextLane >= $maxLane) {
                // Reached the finish line: settle automatically.
                $payout = round((float)$row['stake'] * $multiplier, 2);
                credit(
                    $pdo,
                    $userId,
                    $payout,
                    'win',
                    'chickenroad:' . $gameId,
                    'Chicken Road completed',
                    false
                );
                $pdo->prepare(
                    'UPDATE chickenroad_games
                     SET lane = ?, multiplier = ?, status = "won", payout = ?, ended_at = NOW()
                     WHERE id = ?'
                )->execute([$nextLane, $multiplier, $payout, $gameId]);
            } else {
                $pdo->prepare('UPDATE chickenroad_games SET lane = ?, multiplier = ? WHERE id = ?')
                    ->execute([$nextLane, $multiplier, $gameId]);
            }

            if ($startedHere) {
                $pdo->commit();
            }

            return chickenroadState($pdo, $gameId, $userId);
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('chickenroadCashout')) {
    function chickenroadCashout(PDO $pdo, int $userId, int $gameId): array
    {
        chickenroadEnsureSchema($pdo);
        $startedHere = false;

        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            $stmt = $pdo->prepare('SELECT * FROM chickenroad_games WHERE id = ? AND user_id = ? FOR UPDATE');
            $stmt->execute([$gameId, $userId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('Game not found');
            }
            if ((string)$row['status'] !== 'active') {
                throw new RuntimeException('This game has already ended');
            }
            if ((int)$row['lane'] <= 0) {
                throw new RuntimeException('Cross at least one lane before cashing out');
            }

            $payout = round((float)$row['stake'] * (float)$row['multiplier'], 2);
            credit(
                $pdo,
                $userId,
                $payout,
                'win',
                'chickenroad:' . $gameId,
                'Chicken Road cash out',
                false
            );
            $pdo->prepare(
                'UPDATE chickenroad_games SET status = "won", payout = ?, ended_at = NOW() WHERE id = ?'
            )->execute([$payout, $gameId]);

            if ($startedHere) {
                $pdo->commit();
            }

            return chickenroadState($pdo, $gameId, $userId);
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
