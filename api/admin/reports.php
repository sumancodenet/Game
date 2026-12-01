<?php
/**
 * api/admin/reports.php — Real-time reports: users, deposits, withdrawals, bets.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$adminId = require_admin();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

function report_date_range(): array
{
    $from = trim((string)($_GET['from'] ?? ''));
    $to = trim((string)($_GET['to'] ?? ''));
    if ($from === '') $from = date('Y-m-d', strtotime('-29 days'));
    if ($to === '') $to = date('Y-m-d');
    // validate
    $f = strtotime($from);
    $t = strtotime($to);
    if ($f === false) $f = strtotime('-29 days');
    if ($t === false) $t = time();
    if ($f > $t) { $tmp = $f; $f = $t; $t = $tmp; }
    return [date('Y-m-d', $f), date('Y-m-d', $t)];
}

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'summary');

    if ($action === 'summary') {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // New users today
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role="user" AND DATE(created_at)=?');
        $stmt->execute([$today]);
        $newUsersToday = (int)$stmt->fetchColumn();

        // New users yesterday
        $stmt->execute([$yesterday]);
        $newUsersYesterday = (int)$stmt->fetchColumn();

        // New users last 30 days
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role="user" AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)');
        $stmt->execute();
        $newUsers30 = (int)$stmt->fetchColumn();

        // Total users
        $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role="user"')->fetchColumn();

        // Deposits today (confirmed)
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type="deposit" AND DATE(created_at)=?');
        $stmt->execute([$today]);
        $depositsToday = (float)$stmt->fetchColumn();

        // Deposits yesterday
        $stmt->execute([$yesterday]);
        $depositsYesterday = (float)$stmt->fetchColumn();

        // Withdrawals today
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type="withdraw" AND DATE(created_at)=?');
        $stmt->execute([$today]);
        $withdrawalsToday = (float)$stmt->fetchColumn();

        // Withdrawals yesterday
        $stmt->execute([$yesterday]);
        $withdrawalsYesterday = (float)$stmt->fetchColumn();

        // Pending withdrawals
        $pendingW = (int)$pdo->query('SELECT COUNT(*) FROM withdraw_requests WHERE status="pending"')->fetchColumn();

        // Pending deposits
        $pendingD = (int)$pdo->query('SELECT COUNT(*) FROM deposit_requests WHERE status="pending"')->fetchColumn();

        // Wagered today
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM bets WHERE DATE(created_at)=?');
        $stmt->execute([$today]);
        $wageredToday = (float)$stmt->fetchColumn();

        // Wins today
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(payout),0) FROM bets WHERE status="won" AND DATE(created_at)=?');
        $stmt->execute([$today]);
        $winsToday = (float)$stmt->fetchColumn();

        json_out([
            'success' => true,
            'today' => $today,
            'yesterday' => $yesterday,
            'new_users_today' => $newUsersToday,
            'new_users_yesterday' => $newUsersYesterday,
            'new_users_30d' => $newUsers30,
            'total_users' => $totalUsers,
            'deposits_today' => $depositsToday,
            'deposits_yesterday' => $depositsYesterday,
            'withdrawals_today' => $withdrawalsToday,
            'withdrawals_yesterday' => $withdrawalsYesterday,
            'pending_withdrawals' => $pendingW,
            'pending_deposits' => $pendingD,
            'wagered_today' => $wageredToday,
            'wins_today' => $winsToday,
            'new_user_today' => $newUsersToday > 0,
        ]);
    }

    if ($action === 'new-users') {
        list($from, $to) = report_date_range();
        $stmt = $pdo->prepare('SELECT id, username, email, phone, balance, created_at FROM users WHERE role="user" AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC LIMIT 500');
        $stmt->execute([$from, $to]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['balance'] = (float)$r['balance'];
        }
        unset($r);
        json_out(['success' => true, 'from' => $from, 'to' => $to, 'users' => $rows, 'count' => count($rows)]);
    }

    if ($action === 'deposits') {
        list($from, $to) = report_date_range();
        $stmt = $pdo->prepare('SELECT DATE(created_at) AS d, COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total FROM transactions WHERE type="deposit" AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY d DESC');
        $stmt->execute([$from, $to]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) { $r['cnt'] = (int)$r['cnt']; $r['total'] = (float)$r['total']; }
        unset($r);
        json_out(['success' => true, 'from' => $from, 'to' => $to, 'rows' => $rows]);
    }

    if ($action === 'withdrawals') {
        list($from, $to) = report_date_range();
        $stmt = $pdo->prepare('SELECT DATE(created_at) AS d, COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total FROM transactions WHERE type="withdraw" AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY d DESC');
        $stmt->execute([$from, $to]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) { $r['cnt'] = (int)$r['cnt']; $r['total'] = (float)$r['total']; }
        unset($r);
        json_out(['success' => true, 'from' => $from, 'to' => $to, 'rows' => $rows]);
    }

    if ($action === 'bets') {
        $game = trim((string)($_GET['game'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $user = trim((string)($_GET['user'] ?? ''));
        list($from, $to) = report_date_range();
        $where = 'DATE(b.created_at) BETWEEN ? AND ?';
        $params = [$from, $to];
        if ($game !== '' && in_array($game, ['color_prediction', 'coinflip', 'aviator'], true)) {
            $where .= ' AND b.game_type = ?';
            $params[] = $game;
        }
        if ($status !== '' && in_array($status, ['pending', 'won', 'lost', 'refunded'], true)) {
            $where .= ' AND b.status = ?';
            $params[] = $status;
        }
        if ($user !== '') {
            $where .= ' AND u.username LIKE ?';
            $params[] = '%' . $user . '%';
        }
        $page = max(1, (int)($_GET['page'] ?? 1));
        $pageSize = 50;
        $offset = ($page - 1) * $pageSize;
        $sql = 'SELECT b.id, b.selection, b.amount, b.payout, b.status, b.created_at, u.username, gr.round_no, gr.game_type
                FROM bets b
                JOIN users u ON u.id = b.user_id
                JOIN game_rounds gr ON gr.id = b.round_id
                WHERE ' . $where . ' ORDER BY b.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['id'] = (int)$r['id'];
            $r['amount'] = (float)$r['amount'];
            $r['payout'] = (float)$r['payout'];
            $r['round_no'] = (int)$r['round_no'];
        }
        unset($r);
        // total count
        $csql = 'SELECT COUNT(*) FROM bets b JOIN users u ON u.id=b.user_id WHERE ' . $where;
        $cstmt = $pdo->prepare($csql);
        $cstmt->execute($params);
        $total = (int)$cstmt->fetchColumn();
        json_out(['success' => true, 'from' => $from, 'to' => $to, 'bets' => $rows, 'total' => $total, 'page' => $page, 'pageSize' => $pageSize]);
    }

    if ($action === 'live-bets') {
        $game = trim((string)($_GET['game'] ?? 'color_prediction'));
        if (!in_array($game, ['color_prediction', 'coinflip', 'aviator'], true)) $game = 'color_prediction';
        // current round
        $stmt = $pdo->prepare('SELECT id, round_no, status, betting_ends_at FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$game]);
        $round = $stmt->fetch();
        if (!$round) {
            json_out(['success' => true, 'round' => null, 'bets' => []]);
        }
        $stmt = $pdo->prepare('SELECT b.id, b.selection, b.amount, b.status, b.created_at, u.username, u.id AS user_id
                FROM bets b JOIN users u ON u.id = b.user_id
                WHERE b.round_id = ? ORDER BY b.id DESC LIMIT 100');
        $stmt->execute([$round['id']]);
        $bets = $stmt->fetchAll();
        foreach ($bets as &$b) {
            $b['id'] = (int)$b['id'];
            $b['user_id'] = (int)$b['user_id'];
            $b['amount'] = (float)$b['amount'];
        }
        unset($b);
        // totals
        $heads = 0; $tails = 0; $total = 0;
        foreach ($bets as $b) {
            $total += $b['amount'];
            if ($game === 'coinflip') {
                if ($b['selection'] === 'heads') $heads += $b['amount']; else $tails += $b['amount'];
            }
        }
        json_out([
            'success' => true,
            'round' => [
                'id' => (int)$round['id'],
                'round_no' => (int)$round['round_no'],
                'status' => $round['status'],
                'betting_ends_at' => $round['betting_ends_at'],
            ],
            'bets' => $bets,
            'totals' => ['total' => $total, 'heads' => $heads, 'tails' => $tails, 'count' => count($bets)],
        ]);
    }

    json_out(['success' => false, 'message' => 'Unknown report action'], 400);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
