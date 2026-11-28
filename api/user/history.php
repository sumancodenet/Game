<?php
/**
 * api/user/history.php — Personal bet history, summaries and leaderboards.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($method !== 'GET') {
    json_out(['success' => false, 'message' => 'Method not allowed'], 405);
}

$action = (string)($_GET['action'] ?? 'bets');

if ($action === 'bets') {
    $userId = require_user();
    $status = strtolower((string)($_GET['status'] ?? 'all'));
    if (!in_array($status, ['all', 'won', 'lost', 'pending'], true)) {
        $status = 'all';
    }
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = 12;
    $offset = ($page - 1) * $pageSize;

    $where = 'b.user_id = ?';
    $params = [$userId];
    if ($status !== 'all') {
        $where .= ' AND b.status = ?';
        $params[] = $status;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bets b WHERE ' . $where);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT b.id, b.round_id, b.selection, b.amount, b.payout, b.status, b.created_at,
                r.round_no, r.result, r.ended_at
         FROM bets b JOIN game_rounds r ON r.id = b.round_id
         WHERE ' . $where . '
         ORDER BY b.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $bets = $stmt->fetchAll();
    foreach ($bets as &$bet) {
        $bet['id'] = (int)$bet['id'];
        $bet['round_id'] = (int)$bet['round_id'];
        $bet['round_no'] = (int)$bet['round_no'];
        $bet['amount'] = (float)$bet['amount'];
        $bet['payout'] = (float)$bet['payout'];
        $bet['result'] = $bet['result'] ? json_decode((string)$bet['result'], true) : null;
    }
    unset($bet);

    $stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(amount),0) AS staked, COALESCE(SUM(payout),0) AS payout, COALESCE(SUM(status = "won"),0) AS wins, COALESCE(SUM(status IN ("won","lost")),0) AS settled FROM bets WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch() ?: [];
    $staked = (float)($row['staked'] ?? 0);
    $payout = (float)($row['payout'] ?? 0);
    $settled = (int)($row['settled'] ?? 0);
    $wins = (int)($row['wins'] ?? 0);
    $summary = [
        'total' => (int)($row['total'] ?? 0),
        'staked' => $staked,
        'payout' => $payout,
        'wins' => $wins,
        'settled' => $settled,
        'net' => round($payout - $staked, 2),
        'win_rate' => $settled > 0 ? round(($wins / $settled) * 100, 1) : 0,
    ];

    json_out([
        'success' => true,
        'bets' => $bets,
        'summary' => $summary,
        'total' => $total,
        'page' => $page,
        'pages' => max(1, (int)ceil($total / $pageSize)),
    ]);
}

if ($action === 'summary') {
    $userId = require_user();
    $stmt = $pdo->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(amount),0) AS staked, COALESCE(SUM(payout),0) AS payout, COALESCE(SUM(status = "won"),0) AS wins, COALESCE(SUM(status IN ("won","lost")),0) AS settled FROM bets WHERE user_id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch() ?: [];
    $staked = (float)($row['staked'] ?? 0);
    $payout = (float)($row['payout'] ?? 0);
    $settled = (int)($row['settled'] ?? 0);
    $wins = (int)($row['wins'] ?? 0);
    json_out([
        'success' => true,
        'summary' => [
            'total' => (int)($row['total'] ?? 0),
            'staked' => $staked,
            'payout' => $payout,
            'wins' => $wins,
            'settled' => $settled,
            'net' => round($payout - $staked, 2),
            'win_rate' => $settled > 0 ? round(($wins / $settled) * 100, 1) : 0,
        ],
    ]);
}

if ($action === 'leaderboard') {
    $userId = require_user();
    $type = strtolower((string)($_GET['type'] ?? 'balance'));
    if (!in_array($type, ['balance', 'winners', 'wins'], true)) {
        $type = 'balance';
    }

    if ($type === 'balance') {
        $stmt = $pdo->prepare('SELECT id, username, balance, 0 AS payout, 0 AS wins FROM users WHERE role = "user" AND status = "active" ORDER BY balance DESC, id ASC LIMIT 50');
        $stmt->execute();
    } elseif ($type === 'winners') {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.username, u.balance, COALESCE(SUM(b.payout),0) AS payout, COUNT(*) AS wins
             FROM bets b JOIN users u ON u.id = b.user_id
             WHERE b.status = "won" AND b.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND u.status = "active"
             GROUP BY u.id, u.username, u.balance
             ORDER BY payout DESC, wins DESC LIMIT 50'
        );
        $stmt->execute();
        $rows = $stmt->fetchAll();
        if (!$rows) {
            $stmt = $pdo->prepare(
                'SELECT u.id, u.username, u.balance, COALESCE(SUM(b.payout),0) AS payout, COUNT(*) AS wins
                 FROM bets b JOIN users u ON u.id = b.user_id
                 WHERE b.status = "won" AND u.status = "active"
                 GROUP BY u.id, u.username, u.balance
                 ORDER BY payout DESC, wins DESC LIMIT 50'
            );
            $stmt->execute();
        }
    } else {
        $stmt = $pdo->prepare(
            'SELECT u.id, u.username, u.balance, COALESCE(SUM(b.payout),0) AS payout, COUNT(*) AS wins
             FROM bets b JOIN users u ON u.id = b.user_id
             WHERE b.status = "won" AND u.status = "active"
             GROUP BY u.id, u.username, u.balance
             ORDER BY wins DESC, payout DESC LIMIT 50'
        );
        $stmt->execute();
    }

    $rows = $stmt->fetchAll();
    $out = [];
    foreach ($rows as $index => $row) {
        $isMe = (int)$row['id'] === $userId;
        if ($type === 'balance') {
            $score = (int)floor(((float)$row['balance']) / 10);
        } elseif ($type === 'winners') {
            $score = (int)floor(((float)$row['payout']) / 10);
        } else {
            $score = (int)$row['wins'];
        }
        $out[] = [
            'rank' => $index + 1,
            'id' => (int)$row['id'],
            'username' => (string)$row['username'],
            'balance' => 0.0,
            'payout' => 0.0,
            'wins' => (int)$row['wins'],
            'score' => $score,
            'is_me' => $isMe,
        ];
    }

    json_out(['success' => true, 'type' => $type, 'leaderboard' => $out]);
}

if ($action === 'rounds') {
    require_user();
    $stmt = $pdo->query('SELECT id, round_no, result, started_at, ended_at FROM game_rounds WHERE game_type = "color_prediction" AND status = "result" ORDER BY id DESC LIMIT 50');
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $result = json_decode((string)$row['result'], true);
        if (!is_array($result)) {
            continue;
        }
        $rows[] = [
            'id' => (int)$row['id'],
            'round_no' => (int)$row['round_no'],
            'result' => $result,
            'started_at' => $row['started_at'],
            'ended_at_iso' => iso_time($row['ended_at']),
        ];
    }
    json_out(['success' => true, 'rounds' => $rows]);
}

json_out(['success' => false, 'message' => 'Unknown history action'], 400);
