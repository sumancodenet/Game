<?php
/**
 * api/user/aviator.php — Shared Aviator (crash) rounds.
 *
 * GET  ?action=round     -> current round (crash hidden while flying) + stats
 * GET  ?action=live-bets -> current round bets feed
 * GET  ?action=history   -> recent crash multipliers
 * POST action=bet       -> { amount, roundId }
 * POST action=cashout   -> { roundId }
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';
require_once __DIR__ . '/../../services/aviatorEngine.php';

$gameType = 'aviator';
$userId = (int)($_SESSION['user_id'] ?? 0);

if (!function_exists('aviator_round_stats')) {
    function aviator_round_stats(PDO $pdo, int $roundId, int $userId): array
    {
        $stats = [
            'bets' => 0,
            'players' => 0,
            'total_stake' => 0.0,
            'total_payout' => 0.0,
            'my_bet' => null,
        ];

        if ($roundId <= 0) {
            return $stats;
        }

        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS bets,
                    COUNT(DISTINCT user_id) AS players,
                    COALESCE(SUM(amount), 0) AS total_stake,
                    COALESCE(SUM(CASE WHEN status = "won" THEN payout ELSE 0 END), 0) AS total_payout
             FROM bets WHERE round_id = ?'
        );
        $stmt->execute([$roundId]);
        $row = $stmt->fetch();
        if ($row) {
            $stats['bets'] = (int)$row['bets'];
            $stats['players'] = (int)$row['players'];
            $stats['total_stake'] = (float)$row['total_stake'];
            $stats['total_payout'] = (float)$row['total_payout'];
        }

        if ($userId > 0) {
            $stats['my_bet'] = aviatorMyBet($pdo, $roundId, $userId);
        }

        return $stats;
    }
}

if (!function_exists('aviator_live_bets')) {
    function aviator_live_bets(PDO $pdo, int $roundId, int $userId = 0): array
    {
        if ($roundId <= 0) {
            return [];
        }
        $stmt = $pdo->prepare(
            'SELECT b.id, b.amount, b.payout, b.status, b.created_at, u.username
             FROM bets b JOIN users u ON u.id = b.user_id
             WHERE b.round_id = ? ORDER BY b.id DESC LIMIT 40'
        );
        $stmt->execute([$roundId]);
        $bets = $stmt->fetchAll();

        foreach ($bets as &$bet) {
            $amount = (float)$bet['amount'];
            $payout = (float)$bet['payout'];
            $bet['id'] = (int)$bet['id'];
            $bet['amount'] = $amount;
            $bet['payout'] = $payout;
            $bet['cashout_multiplier'] = ($payout > 0 && $amount > 0)
                ? round($payout / $amount, 2)
                : null;
            $bet['created_at_iso'] = iso_time($bet['created_at']);
        }
        unset($bet);

        return $bets;
    }
}

if (!function_exists('aviator_last_result')) {
    function aviator_last_result(PDO $pdo, int $userId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, round_no, result, ended_at
             FROM game_rounds WHERE game_type = "aviator" AND status = "result"
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute();
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $crash = aviatorRoundCrash($row);
        if ($crash === null) {
            return null;
        }

        return [
            'round_id' => (int)$row['id'],
            'round_no' => (int)$row['round_no'],
            'crash_multiplier' => $crash,
            'ended_at_iso' => iso_time($row['ended_at']),
            'my_bet' => aviatorMyBet($pdo, (int)$row['id'], $userId),
        ];
    }
}

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'round');

    if ($action === 'round') {
        $current = aviatorTick($pdo);
        if (!$current) {
            json_out(['success' => false, 'message' => 'Could not load Aviator round'], 500);
        }

        $roundOut = aviatorRoundPayload($pdo, $current);
        $stats = aviator_round_stats($pdo, (int)$current['id'], $userId);
        $myBet = $stats['my_bet'];
        $canCashout = false;

        if ($userId > 0 && $roundOut['status'] === 'flying' && $myBet && $myBet['status'] === 'pending') {
            $crash = aviatorRoundCrash($current);
            $flightStart = strtotime((string)$current['betting_ends_at']);
            if ($crash !== null && $flightStart !== false) {
                $elapsed = max(0, time() - $flightStart);
                $liveMultiplier = aviatorGrowthMultiplier($elapsed, aviatorGrowthRate($pdo));
                $canCashout = $liveMultiplier < $crash;
            }
        }

        json_out([
            'success' => true,
            'server_now' => date('c'),
            'round' => $roundOut,
            'stats' => $stats,
            'can_cashout' => $canCashout,
            'last_result' => aviator_last_result($pdo, $userId),
            'live_bets' => aviator_live_bets($pdo, (int)$current['id'], $userId),
            'min_bet' => (float)setting($pdo, 'min_bet', 10),
            'max_bet' => (float)setting($pdo, 'max_bet', 10000),
            'balance' => $userId > 0 ? getBalance($pdo, $userId) : 0,
        ]);
    }

    if ($action === 'live-bets') {
        $roundId = (int)($_GET['roundId'] ?? 0);
        if ($roundId <= 0) {
            $stmt = $pdo->prepare('SELECT id FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$gameType]);
            $roundId = (int)($stmt->fetchColumn() ?: 0);
        }
        json_out(['success' => true, 'bets' => aviator_live_bets($pdo, $roundId, $userId)]);
    }

    if ($action === 'history') {
        $stmt = $pdo->prepare(
            'SELECT id, round_no, result, started_at, ended_at
             FROM game_rounds WHERE game_type = ? AND status = "result"
             ORDER BY id DESC LIMIT 12'
        );
        $stmt->execute([$gameType]);
        $history = [];
        foreach ($stmt->fetchAll() as $row) {
            $crash = aviatorRoundCrash($row);
            if ($crash === null) {
                continue;
            }
            $history[] = [
                'id' => (int)$row['id'],
                'round_no' => (int)$row['round_no'],
                'crash_multiplier' => $crash,
                'ended_at_iso' => iso_time($row['ended_at']),
            ];
        }
        json_out(['success' => true, 'history' => $history]);
    }

    json_out(['success' => false, 'message' => 'Unknown Aviator action'], 400);
}

if ($method === 'POST') {
    $action = (string)($input['action'] ?? 'bet');
    $userId = require_user();

    $roundId = (int)($input['roundId'] ?? 0);
    if ($roundId <= 0) {
        json_out(['success' => false, 'message' => 'Round is required'], 422);
    }

    if ($action === 'bet') {
        $amount = round((float)($input['amount'] ?? 0), 2);
        if ($amount <= 0) {
            json_out(['success' => false, 'message' => 'Enter a valid bet amount'], 422);
        }

        $minBet = (float)setting($pdo, 'min_bet', 10);
        $maxBet = (float)setting($pdo, 'max_bet', 10000);
        if ($amount < $minBet || $amount > $maxBet) {
            json_out([
                'success' => false,
                'message' => 'Bet must be between ' . number_format($minBet, 0) . ' and ' . number_format($maxBet, 0),
            ], 422);
        }

        $startedHere = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedHere = true;
            }

            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = ? FOR UPDATE');
            $stmt->execute([$roundId, $gameType]);
            $round = $stmt->fetch();
            if (!$round) {
                throw new RuntimeException('Round not found');
            }
            if ((string)$round['status'] !== 'betting') {
                throw new RuntimeException('Betting is closed — the plane is already flying');
            }
            if (strtotime((string)$round['betting_ends_at']) <= time()) {
                throw new RuntimeException('Betting is closed — the plane is taking off');
            }

            // Only the newest round accepts bets; orphaned old rounds never settle.
            $stmt = $pdo->prepare('SELECT MAX(id) FROM game_rounds WHERE game_type = ?');
            $stmt->execute([$gameType]);
            if ((int)$stmt->fetchColumn() !== $roundId) {
                throw new RuntimeException('This round has ended. Join the new round.');
            }

            $stmt = $pdo->prepare('SELECT 1 FROM bets WHERE round_id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$roundId, $userId]);
            if ($stmt->fetchColumn()) {
                throw new RuntimeException('You already have a bet in this round');
            }

            $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            if ($stmt->fetchColumn() !== 'active') {
                throw new RuntimeException('Your account is not active. Contact support.');
            }

            $wallet = debit($pdo, $userId, $amount, 'bet', 'aviator:' . $roundId, 'Aviator bet', false);

            $stmt = $pdo->prepare(
                'INSERT INTO bets (user_id, round_id, game_type, selection, amount, status)
                 VALUES (?,?,?,?,?,?)'
            );
            $stmt->execute([$userId, $roundId, $gameType, 'aviator', $amount, 'pending']);
            $betId = (int)$pdo->lastInsertId();

            if ($startedHere) {
                $pdo->commit();
            }

            json_out([
                'success' => true,
                'message' => 'Bet placed — wait for takeoff',
                'betId' => $betId,
                'balance' => $wallet['balance'],
                'roundId' => $roundId,
                'amount' => $amount,
            ]);
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_out(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    if ($action === 'cashout') {
        $startedHere = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedHere = true;
            }

            $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = ? FOR UPDATE');
            $stmt->execute([$roundId, $gameType]);
            $round = $stmt->fetch();
            if (!$round) {
                throw new RuntimeException('Round not found');
            }
            if ((string)$round['status'] !== 'closed') {
                throw new RuntimeException('Cash out is only available while the plane is flying');
            }

            $crash = aviatorRoundCrash($round);
            $flightStart = strtotime((string)$round['betting_ends_at']);
            if ($crash === null || $flightStart === false) {
                throw new RuntimeException('Flight data is not ready yet');
            }

            $now = time();
            $rate = aviatorGrowthRate($pdo);
            $crashAt = $flightStart + (int)ceil(aviatorCrashElapsed($crash, $rate));
            if ($now >= $crashAt) {
                throw new RuntimeException('The plane has already crashed');
            }
            if ($now < $flightStart) {
                throw new RuntimeException('The plane has not taken off yet');
            }

            $stmt = $pdo->prepare(
                'SELECT * FROM bets WHERE round_id = ? AND user_id = ? AND status = "pending"
                 ORDER BY id DESC LIMIT 1 FOR UPDATE'
            );
            $stmt->execute([$roundId, $userId]);
            $bet = $stmt->fetch();
            if (!$bet) {
                throw new RuntimeException('You have no active bet in this round');
            }

            $elapsed = max(0, $now - $flightStart);
            $multiplier = aviatorGrowthMultiplier($elapsed, $rate);
            if ($multiplier >= $crash) {
                throw new RuntimeException('The plane has already crashed');
            }
            $multiplier = round($multiplier, 2);
            $payout = round((float)$bet['amount'] * $multiplier, 2);
            if ($payout <= 0) {
                throw new RuntimeException('Cash out amount is too small');
            }

            credit(
                $pdo,
                $userId,
                $payout,
                'win',
                'aviator:' . $roundId,
                'Aviator cash out at ' . number_format($multiplier, 2) . 'x',
                false
            );

            $stmt = $pdo->prepare('UPDATE bets SET status = "won", payout = ? WHERE id = ? AND status = "pending"');
            $stmt->execute([$payout, $bet['id']]);
            if ($stmt->rowCount() === 0) {
                throw new RuntimeException('This bet has already been settled');
            }

            if ($startedHere) {
                $pdo->commit();
            }

            json_out([
                'success' => true,
                'message' => 'Cashed out at ' . number_format($multiplier, 2) . 'x',
                'multiplier' => $multiplier,
                'payout' => $payout,
                'balance' => getBalance($pdo, $userId),
                'roundId' => $roundId,
            ]);
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_out(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    json_out(['success' => false, 'message' => 'Unknown Aviator action'], 400);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
