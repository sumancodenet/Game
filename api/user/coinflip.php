<?php
/**
 * api/user/coinflip.php — Live Coin Flip rounds, bets, live feed and history.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';
require_once __DIR__ . '/../../services/coinflipEngine.php';

$gameType = 'coinflip';
$userId = (int)($_SESSION['user_id'] ?? 0);

if (!function_exists('coinflip_round_out')) {
    function coinflip_round_out(array $round, PDO $pdo): array
    {
        $started = strtotime((string)$round['started_at']);
        $ends = strtotime((string)$round['betting_ends_at']);
        $duration = ($started && $ends) ? max(1, $ends - $started) : coinflipDuration($pdo);
        $result = null;
        if (!empty($round['result'])) {
            $decoded = json_decode((string)$round['result'], true);
            if (is_array($decoded)) {
                $result = $decoded;
            }
        }
        return [
            'id' => (int)$round['id'],
            'round_no' => (int)$round['round_no'],
            'status' => (string)$round['status'],
            'result' => $result,
            'started_at_iso' => iso_time((string)$round['started_at']),
            'betting_ends_at_iso' => iso_time((string)$round['betting_ends_at']),
            'ended_at_iso' => iso_time($round['ended_at'] ?? null),
            'duration' => $duration,
        ];
    }
}

if (!function_exists('coinflip_stats')) {
    function coinflip_stats(PDO $pdo, int $roundId, int $userId): array
    {
        $stats = [
            'bets' => 0,
            'players' => 0,
            'max_players' => coinflipMaxPlayers($pdo),
            'heads_total' => 0.0,
            'tails_total' => 0.0,
            'my_heads' => 0.0,
            'my_tails' => 0.0,
            'my_total' => 0.0,
        ];

        if ($roundId > 0) {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) AS bets,
                        COUNT(DISTINCT user_id) AS players,
                        COALESCE(SUM(CASE WHEN selection = "heads" THEN amount ELSE 0 END), 0) AS heads_total,
                        COALESCE(SUM(CASE WHEN selection = "tails" THEN amount ELSE 0 END), 0) AS tails_total
                 FROM bets WHERE round_id = ?'
            );
            $stmt->execute([$roundId]);
            $row = $stmt->fetch();
            if ($row) {
                $stats['bets'] = (int)$row['bets'];
                $stats['players'] = (int)$row['players'];
                $stats['heads_total'] = (float)$row['heads_total'];
                $stats['tails_total'] = (float)$row['tails_total'];
            }

            if ($userId > 0) {
                $stmt = $pdo->prepare('SELECT selection, COALESCE(SUM(amount), 0) AS amount FROM bets WHERE round_id = ? AND user_id = ? GROUP BY selection');
                $stmt->execute([$roundId, $userId]);
                foreach ($stmt->fetchAll() as $mine) {
                    if (strtolower((string)$mine['selection']) === 'heads') {
                        $stats['my_heads'] = (float)$mine['amount'];
                    } elseif (strtolower((string)$mine['selection']) === 'tails') {
                        $stats['my_tails'] = (float)$mine['amount'];
                    }
                }
                $stats['my_total'] = $stats['my_heads'] + $stats['my_tails'];
            }
        }

        return $stats;
    }
}

if (!function_exists('coinflip_live_bets')) {
    function coinflip_live_bets(PDO $pdo, int $roundId, int $userId = 0): array
    {
        if ($roundId <= 0) {
            return [];
        }
        $stmt = $pdo->prepare('SELECT b.id, b.selection AS side, b.amount, b.created_at, u.username
             FROM bets b JOIN users u ON u.id = b.user_id
             WHERE b.round_id = ? ORDER BY b.id DESC LIMIT 40');
        $stmt->execute([$roundId]);
        $bets = $stmt->fetchAll();
        foreach ($bets as &$bet) {
            $bet['id'] = (int)$bet['id'];
            $bet['amount'] = (float)$bet['amount'];
            $bet['created_at_iso'] = iso_time($bet['created_at']);
        }
        unset($bet);
        return $bets;
    }
}

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'round');

    if ($action === 'round') {
        $current = coinflipTick($pdo);
        if (!$current) {
            json_out(['success' => false, 'message' => 'Could not load coin flip round'], 500);
        }
        if (($current['status'] ?? '') === 'result') {
            $current = coinflipTick($pdo);
        }
        if (!$current) {
            json_out(['success' => false, 'message' => 'Could not load coin flip round'], 500);
        }

        $roundOut = coinflip_round_out($current, $pdo);
        $stats = coinflip_stats($pdo, (int)$current['id'], $userId);
        // Hide heads/tails totals while betting is open: the outcome is chosen
        // from them, so showing them lets the last bettor snipe the winning side.
        if ((string)$current['status'] === 'betting') {
            $stats['heads_total'] = 0.0;
            $stats['tails_total'] = 0.0;
        }

        $lastResult = null;
        $stmt = $pdo->prepare('SELECT id, round_no, result, ended_at FROM game_rounds WHERE game_type = ? AND status = "result" ORDER BY id DESC LIMIT 1');
        $stmt->execute([$gameType]);
        $lastRound = $stmt->fetch();
        if ($lastRound) {
            $decoded = json_decode((string)$lastRound['result'], true);
            if (is_array($decoded)) {
                $myStake = 0.0;
                $myPayout = 0.0;
                if ($userId > 0) {
                    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) AS staked, COALESCE(SUM(payout), 0) AS payout FROM bets WHERE user_id = ? AND round_id = ?');
                    $stmt->execute([$userId, $lastRound['id']]);
                    $mine = $stmt->fetch();
                    $myStake = (float)($mine['staked'] ?? 0);
                    $myPayout = (float)($mine['payout'] ?? 0);
                }
                $lastResult = [
                    'round_id' => (int)$lastRound['id'],
                    'round_no' => (int)$lastRound['round_no'],
                    'result' => $decoded,
                    'ended_at_iso' => iso_time($lastRound['ended_at']),
                    'my_bets' => [
                        'staked' => $myStake,
                        'payout' => $myPayout,
                        'won' => $myPayout > 0,
                    ],
                ];
            }
        }

        json_out([
            'success' => true,
            'server_now' => date('c'),
            'round' => $roundOut,
            'stats' => $stats,
            'last_result' => $lastResult,
            'live_bets' => coinflip_live_bets($pdo, (int)$current['id'], $userId),
            'min_bet' => (float)setting($pdo, 'min_bet', 10),
            'max_bet' => (float)setting($pdo, 'max_bet', 10000),
        ]);
    }

    if ($action === 'live-bets') {
        $roundId = (int)($_GET['roundId'] ?? 0);
        if ($roundId <= 0) {
            $stmt = $pdo->prepare('SELECT id FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$gameType]);
            $roundId = (int)($stmt->fetchColumn() ?: 0);
        }
        json_out(['success' => true, 'bets' => coinflip_live_bets($pdo, $roundId, $userId)]);
    }

    if ($action === 'history') {
        $stmt = $pdo->prepare('SELECT id, round_no, result, started_at, ended_at FROM game_rounds WHERE game_type = ? AND status = "result" ORDER BY id DESC LIMIT 10');
        $stmt->execute([$gameType]);
        $history = [];
        foreach ($stmt->fetchAll() as $row) {
            $decoded = json_decode((string)$row['result'], true);
            if (!is_array($decoded)) {
                continue;
            }
            $history[] = [
                'id' => (int)$row['id'],
                'round_no' => (int)$row['round_no'],
                'side' => (string)($decoded['side'] ?? ''),
                'ended_at_iso' => iso_time($row['ended_at']),
            ];
        }
        json_out(['success' => true, 'history' => $history]);
    }

    json_out(['success' => false, 'message' => 'Unknown coin flip action'], 400);
}

if ($method === 'POST') {
    $action = (string)($input['action'] ?? 'bet');
    if ($action !== 'bet') {
        json_out(['success' => false, 'message' => 'Unknown coin flip action'], 400);
    }

    $userId = require_user();

    $selection = strtolower(trim((string)($input['selection'] ?? '')));
    if (!in_array($selection, ['heads', 'tails'], true)) {
        json_out(['success' => false, 'message' => 'Choose Heads or Tails'], 422);
    }

    $amount = round((float)($input['amount'] ?? 0), 2);
    $roundId = (int)($input['roundId'] ?? 0);
    if ($amount <= 0) {
        json_out(['success' => false, 'message' => 'Enter a valid bet amount'], 422);
    }
    if ($roundId <= 0) {
        json_out(['success' => false, 'message' => 'Round is required'], 422);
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
        if ($round['status'] !== 'betting') {
            throw new RuntimeException('Betting is closed for this round');
        }
        if (strtotime((string)$round['betting_ends_at']) <= time()) {
            throw new RuntimeException('Betting is closed for this round');
        }

        // Only the newest round accepts bets; orphaned old rounds never settle.
        $stmt = $pdo->prepare('SELECT MAX(id) FROM game_rounds WHERE game_type = ?');
        $stmt->execute([$gameType]);
        if ((int)$stmt->fetchColumn() !== $roundId) {
            throw new RuntimeException('This round has ended. Join the new round.');
        }

        // The board suspends once the round is full: either the player cap or the
        // bet cap (30) is reached. A player who already joined can still add to
        // an existing position until the bet cap.
        $maxPlayers = coinflipMaxPlayers($pdo);
        $stmt = $pdo->prepare('SELECT COUNT(DISTINCT user_id) FROM bets WHERE round_id = ?');
        $stmt->execute([$roundId]);
        $players = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM bets WHERE round_id = ?');
        $stmt->execute([$roundId]);
        $totalBets = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT 1 FROM bets WHERE round_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$roundId, $userId]);
        $alreadyJoined = (bool)$stmt->fetchColumn();

        if ($totalBets >= $maxPlayers) {
            throw new RuntimeException('Betting is suspended. This round already has ' . $maxPlayers . ' bets.');
        }
        if (!$alreadyJoined && $players >= $maxPlayers) {
            throw new RuntimeException('Betting is suspended. ' . $maxPlayers . ' players have already joined this round.');
        }

        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $status = $stmt->fetchColumn();
        if ($status !== 'active') {
            throw new RuntimeException('Your account is not active. Contact support.');
        }

        $wallet = debit($pdo, $userId, $amount, 'bet', 'coinflip:' . $roundId, 'Coin Flip bet on ' . $selection, false);

        $stmt = $pdo->prepare('INSERT INTO bets (user_id, round_id, game_type, selection, amount, status) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$userId, $roundId, $gameType, $selection, $amount, 'pending']);
        $betId = (int)$pdo->lastInsertId();

        if ($startedHere) {
            $pdo->commit();
        }

        json_out([
            'success' => true,
            'message' => 'Bet placed on ' . ucfirst($selection),
            'betId' => $betId,
            'balance' => $wallet['balance'],
            'roundId' => $roundId,
            'selection' => $selection,
            'amount' => $amount,
        ]);
    } catch (Throwable $e) {
        if ($startedHere && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_out(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
