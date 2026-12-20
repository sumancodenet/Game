<?php
/**
 * api/user/game.php — Live round, bets, results and stats.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';
require_once __DIR__ . '/../../services/roundEngine.php';

$gameType = 'color_prediction';
$userId = (int)($_SESSION['user_id'] ?? 0);

function game_round_out(array $round, PDO $pdo): array
{
    $started = strtotime((string)$round['started_at']);
    $ends = strtotime((string)$round['betting_ends_at']);
    $duration = ($started && $ends) ? max(1, $ends - $started) : getRoundDuration($pdo);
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

function game_recent_results(PDO $pdo, string $gameType, int $limit = 10): array
{
    $stmt = $pdo->prepare('SELECT id, round_no, result, ended_at FROM game_rounds WHERE game_type = ? AND status = "result" ORDER BY id DESC LIMIT ' . (int)$limit);
    $stmt->execute([$gameType]);
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $decoded = json_decode((string)$row['result'], true);
        if (!is_array($decoded)) {
            continue;
        }
        $out[] = [
            'round_id' => (int)$row['id'],
            'round_no' => (int)$row['round_no'],
            'result' => $decoded,
            'ended_at_iso' => iso_time($row['ended_at']),
        ];
    }
    return $out;
}

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'round');

    if ($action === 'round') {
        $current = tick($pdo, $gameType);
        if (!$current) {
            json_out(['success' => false, 'message' => 'Could not load round'], 500);
        }
        if (($current['status'] ?? '') === 'result') {
            $current = tick($pdo, $gameType);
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
                    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) AS staked, COALESCE(SUM(payout),0) AS payout FROM bets WHERE user_id = ? AND round_id = ?');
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
            'round' => game_round_out($current, $pdo),
            'last_result' => $lastResult,
            'recent_results' => game_recent_results($pdo, $gameType, 8),
        ]);
    }

    if ($action === 'my-bets') {
        $userId = require_user();
        $roundId = (int)($_GET['roundId'] ?? 0);
        if ($roundId <= 0) {
            $stmt = $pdo->prepare('SELECT id FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$gameType]);
            $roundId = (int)($stmt->fetchColumn() ?: 0);
        }
        $stmt = $pdo->prepare('SELECT b.*, r.round_no FROM bets b JOIN game_rounds r ON r.id = b.round_id WHERE b.user_id = ? AND b.round_id = ? ORDER BY b.id DESC');
        $stmt->execute([$userId, $roundId]);
        $bets = $stmt->fetchAll();
        $staked = 0.0;
        $payout = 0.0;
        foreach ($bets as &$bet) {
            $bet['id'] = (int)$bet['id'];
            $bet['amount'] = (float)$bet['amount'];
            $bet['payout'] = (float)$bet['payout'];
            $bet['round_no'] = (int)$bet['round_no'];
            $staked += $bet['amount'];
            $payout += $bet['payout'];
        }
        unset($bet);
        json_out([
            'success' => true,
            'roundId' => $roundId,
            'bets' => $bets,
            'stats' => ['staked' => $staked, 'payout' => $payout],
        ]);
    }

    if ($action === 'live-bets') {
        if ($userId <= 0) {
            json_out(['success' => true, 'bets' => []]);
        }
        $stmt = $pdo->prepare('SELECT b.id, b.selection, b.amount, b.created_at, u.username FROM bets b JOIN users u ON u.id = b.user_id JOIN game_rounds r ON r.id = b.round_id WHERE r.game_type = ? AND r.status = "betting" ORDER BY b.id DESC LIMIT 40');
        $stmt->execute([$gameType]);
        $bets = $stmt->fetchAll();
        foreach ($bets as &$bet) {
            $bet['id'] = (int)$bet['id'];
            $bet['amount'] = (float)$bet['amount'];
        }
        unset($bet);
        json_out(['success' => true, 'bets' => $bets]);
    }

    if ($action === 'history') {
        $stmt = $pdo->prepare('SELECT id, round_no, result, started_at, ended_at FROM game_rounds WHERE game_type = ? AND status = "result" ORDER BY id DESC LIMIT 30');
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
                'result' => $decoded,
                'started_at' => $row['started_at'],
                'ended_at_iso' => iso_time($row['ended_at']),
            ];
        }
        json_out(['success' => true, 'history' => $history]);
    }

    if ($action === 'stats') {
        $players = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = "active"')->fetchColumn();
        $stmt = $pdo->query('SELECT COALESCE(SUM(amount),0) FROM bets WHERE DATE(created_at) = CURDATE()');
        $wageredToday = (float)$stmt->fetchColumn();
        $stmt = $pdo->query('SELECT COUNT(*) FROM game_rounds WHERE game_type = "color_prediction" AND DATE(started_at) = CURDATE()');
        $roundsToday = (int)$stmt->fetchColumn();

        $myStats = ['staked' => 0, 'payout' => 0, 'bets' => 0, 'wins' => 0];
        if ($userId > 0) {
            $stmt = $pdo->prepare('SELECT COUNT(*) AS bets, COALESCE(SUM(amount),0) AS staked, COALESCE(SUM(payout),0) AS payout, COALESCE(SUM(status = "won"),0) AS wins FROM bets WHERE user_id = ?');
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            if ($row) {
                $myStats = [
                    'staked' => (float)$row['staked'],
                    'payout' => (float)$row['payout'],
                    'bets' => (int)$row['bets'],
                    'wins' => (int)$row['wins'],
                ];
            }
        }

        json_out([
            'success' => true,
            'stats' => [
                'players' => $players,
                'wagered_today' => $wageredToday,
                'rounds_today' => $roundsToday,
                'mine' => $myStats,
            ],
        ]);
    }

    json_out(['success' => false, 'message' => 'Unknown game action'], 400);
}

if ($method === 'POST') {
    $action = (string)($input['action'] ?? 'bet');

    if ($action !== 'bet') {
        json_out(['success' => false, 'message' => 'Unknown game action'], 400);
    }

    $userId = require_user();

    $selection = strtolower(trim((string)($input['selection'] ?? '')));
    if (preg_match('/^\d$/', $selection)) {
        $selection = (string)(int)$selection;
    }
    $validSelections = ['red', 'green', 'violet', 'big', 'small', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    if (!in_array($selection, $validSelections, true)) {
        json_out(['success' => false, 'message' => 'Invalid selection'], 422);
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

        // Bets may only be placed on the newest round. Older rounds that are
        // still marked "betting" (e.g. after a crashed worker) never settle.
        $stmt = $pdo->prepare('SELECT MAX(id) FROM game_rounds WHERE game_type = ?');
        $stmt->execute([$gameType]);
        if ((int)$stmt->fetchColumn() !== $roundId) {
            throw new RuntimeException('This round has ended. Join the new round.');
        }

        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $status = $stmt->fetchColumn();
        if ($status !== 'active') {
            throw new RuntimeException('Your account is not active. Contact support.');
        }

        $wallet = debit($pdo, $userId, $amount, 'bet', 'round:' . $roundId, 'Bet on ' . $selection, false);

        $stmt = $pdo->prepare('INSERT INTO bets (user_id, round_id, game_type, selection, amount, status) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$userId, $roundId, $gameType, $selection, $amount, 'pending']);
        $betId = (int)$pdo->lastInsertId();

        if ($startedHere) {
            $pdo->commit();
        }

        json_out([
            'success' => true,
            'message' => 'Bet placed',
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
