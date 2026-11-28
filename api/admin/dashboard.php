<?php
/**
 * api/admin/dashboard.php — Aggregated metrics, charts and activity feed.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/roundEngine.php';

require_admin();

function dash_scalar(PDO $pdo, string $sql, array $params = [], $default = 0)
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $value = $stmt->fetchColumn();
        return $value === false || $value === null ? $default : $value;
    } catch (Throwable $e) {
        error_log('[dashboard] ' . $e->getMessage());
        return $default;
    }
}

$totalUsers = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM users WHERE role = "user"');
$activeUsers = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM users WHERE role = "user" AND status = "active"');
$blockedUsers = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM users WHERE role = "user" AND status = "blocked"');
$totalBalance = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(balance),0) FROM users WHERE role = "user"');

$totalDeposits = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM payment_orders WHERE status = "success"');
$totalWithdrawals = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM withdraw_requests WHERE status = "approved"');
$pendingWithdrawals = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM withdraw_requests WHERE status = "pending"');
$pendingWithdrawalAmount = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM withdraw_requests WHERE status = "pending"');

$totalWagered = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM bets');
$totalPayout = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(payout),0) FROM bets');
$grossRevenue = round($totalWagered - $totalPayout, 2);

$todayWagered = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM bets WHERE DATE(created_at) = CURDATE()');
$todayPayout = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(payout),0) FROM bets WHERE DATE(created_at) = CURDATE()');
$todayDeposits = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM payment_orders WHERE status = "success" AND DATE(updated_at) = CURDATE()');
$todayNewUsers = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM users WHERE role = "user" AND DATE(created_at) = CURDATE()');
$todayBets = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM bets WHERE DATE(created_at) = CURDATE()');

$yesterdayWagered = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM bets WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)');
$yesterdayDeposits = (float)dash_scalar($pdo, 'SELECT COALESCE(SUM(amount),0) FROM payment_orders WHERE status = "success" AND DATE(updated_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)');
$yesterdayNewUsers = (int)dash_scalar($pdo, 'SELECT COUNT(*) FROM users WHERE role = "user" AND DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)');

$delta = function (float $today, float $yesterday): ?float {
    if ($yesterday <= 0) {
        return $today > 0 ? 100.0 : null;
    }
    return round((($today - $yesterday) / $yesterday) * 100, 1);
};

$activity = [];
$start = new DateTimeImmutable('today -6 days');
$depositsByDay = [];
$betsByDay = [];
$usersByDay = [];
try {
    $stmt = $pdo->query('SELECT DATE(updated_at) AS d, COALESCE(SUM(amount),0) AS total FROM payment_orders WHERE status = "success" AND updated_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(updated_at)');
    foreach ($stmt->fetchAll() as $row) {
        $depositsByDay[$row['d']] = (float)$row['total'];
    }
    $stmt = $pdo->query('SELECT DATE(created_at) AS d, COALESCE(SUM(amount),0) AS wagered, COALESCE(SUM(payout),0) AS payouts FROM bets WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)');
    foreach ($stmt->fetchAll() as $row) {
        $betsByDay[$row['d']] = ['wagered' => (float)$row['wagered'], 'payouts' => (float)$row['payouts']];
    }
    $stmt = $pdo->query('SELECT DATE(created_at) AS d, COUNT(*) AS total FROM users WHERE role = "user" AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)');
    foreach ($stmt->fetchAll() as $row) {
        $usersByDay[$row['d']] = (int)$row['total'];
    }
} catch (Throwable $e) {
    error_log('[dashboard chart] ' . $e->getMessage());
}
for ($i = 0; $i < 7; $i++) {
    $day = $start->modify('+' . $i . ' days');
    $key = $day->format('Y-m-d');
    $activity[] = [
        'date' => $key,
        'label' => $day->format('d M'),
        'deposits' => $depositsByDay[$key] ?? 0,
        'wagered' => $betsByDay[$key]['wagered'] ?? 0,
        'payouts' => $betsByDay[$key]['payouts'] ?? 0,
        'new_users' => $usersByDay[$key] ?? 0,
    ];
}

$recentTransactions = [];
try {
    $stmt = $pdo->query('SELECT t.id, t.user_id, t.type, t.amount, t.balance_after, t.note, t.created_at, u.username FROM transactions t JOIN users u ON u.id = t.user_id ORDER BY t.id DESC LIMIT 8');
    $recentTransactions = $stmt->fetchAll();
    foreach ($recentTransactions as &$tx) {
        $tx['amount'] = (float)$tx['amount'];
        $tx['balance_after'] = (float)$tx['balance_after'];
    }
    unset($tx);
} catch (Throwable $e) {
    error_log('[dashboard transactions] ' . $e->getMessage());
}

$pendingList = [];
try {
    $stmt = $pdo->query('SELECT w.id, w.amount, w.details, w.created_at, u.username FROM withdraw_requests w JOIN users u ON u.id = w.user_id WHERE w.status = "pending" ORDER BY w.id DESC LIMIT 5');
    $pendingList = $stmt->fetchAll();
    foreach ($pendingList as &$w) {
        $w['amount'] = (float)$w['amount'];
    }
    unset($w);
} catch (Throwable $e) {
    error_log('[dashboard withdrawals] ' . $e->getMessage());
}

$recentUsers = [];
try {
    $stmt = $pdo->query('SELECT id, username, email, balance, status, created_at, last_login_at FROM users WHERE role = "user" ORDER BY id DESC LIMIT 5');
    $recentUsers = $stmt->fetchAll();
    foreach ($recentUsers as &$u) {
        $u['balance'] = (float)$u['balance'];
    }
    unset($u);
} catch (Throwable $e) {
    try {
        $stmt = $pdo->query('SELECT id, username, email, balance, status, created_at FROM users WHERE role = "user" ORDER BY id DESC LIMIT 5');
        $recentUsers = $stmt->fetchAll();
    } catch (Throwable $e2) {
        error_log('[dashboard users] ' . $e2->getMessage());
    }
}

$topPlayers = [];
try {
    $stmt = $pdo->query('SELECT id, username, balance FROM users WHERE role = "user" ORDER BY balance DESC LIMIT 5');
    $topPlayers = $stmt->fetchAll();
    foreach ($topPlayers as &$p) {
        $p['balance'] = (float)$p['balance'];
    }
    unset($p);
} catch (Throwable $e) {
    error_log('[dashboard top players] ' . $e->getMessage());
}

$latestRounds = [];
try {
    $stmt = $pdo->query('SELECT id, round_no, status, result, started_at, betting_ends_at, ended_at FROM game_rounds WHERE game_type = "color_prediction" ORDER BY id DESC LIMIT 6');
    foreach ($stmt->fetchAll() as $round) {
        $latestRounds[] = [
            'id' => (int)$round['id'],
            'round_no' => (int)$round['round_no'],
            'status' => $round['status'],
            'result' => $round['result'] ? json_decode((string)$round['result'], true) : null,
            'started_at' => $round['started_at'],
            'betting_ends_at_iso' => iso_time($round['betting_ends_at']),
            'ended_at_iso' => iso_time($round['ended_at']),
        ];
    }
} catch (Throwable $e) {
    error_log('[dashboard rounds] ' . $e->getMessage());
}

$liveRound = $latestRounds[0] ?? null;
if ($liveRound && $liveRound['status'] !== 'betting') {
    try {
        $current = tick($pdo, 'color_prediction');
        if ($current) {
            $liveRound = [
                'id' => (int)$current['id'],
                'round_no' => (int)$current['round_no'],
                'status' => $current['status'],
                'result' => null,
                'betting_ends_at_iso' => iso_time($current['betting_ends_at']),
            ];
        }
    } catch (Throwable $e) {
        error_log('[dashboard tick] ' . $e->getMessage());
    }
}

$colorMix = ['red' => 0, 'green' => 0, 'violet' => 0];
try {
    $stmt = $pdo->query('SELECT result FROM game_rounds WHERE game_type = "color_prediction" AND status = "result" ORDER BY id DESC LIMIT 50');
    foreach ($stmt->fetchAll() as $row) {
        $result = json_decode((string)$row['result'], true);
        if (is_array($result) && isset($colorMix[$result['color']])) {
            $colorMix[$result['color']]++;
        }
    }
} catch (Throwable $e) {
    error_log('[dashboard colors] ' . $e->getMessage());
}

$paymentMix = ['success' => 0, 'initiated' => 0, 'pending' => 0, 'failed' => 0];
try {
    $stmt = $pdo->query('SELECT status, COUNT(*) AS total FROM payment_orders GROUP BY status');
    foreach ($stmt->fetchAll() as $row) {
        if (isset($paymentMix[$row['status']])) {
            $paymentMix[$row['status']] = (int)$row['total'];
        }
    }
} catch (Throwable $e) {
    error_log('[dashboard payments] ' . $e->getMessage());
}

$forced = null;
try {
    $row = $pdo->query('SELECT `value` FROM settings WHERE `key` = "forced_result_color_prediction" LIMIT 1')->fetch();
    if ($row && $row['value'] !== '') {
        $decoded = json_decode((string)$row['value'], true);
        if (is_array($decoded)) {
            $forced = $decoded;
        }
    }
} catch (Throwable $e) {
    // ignore
}

$recentBets = [];
try {
    $stmt = $pdo->query('SELECT b.id, b.selection, b.amount, b.payout, b.status, b.created_at, u.username, r.round_no FROM bets b JOIN users u ON u.id = b.user_id JOIN game_rounds r ON r.id = b.round_id ORDER BY b.id DESC LIMIT 6');
    $recentBets = $stmt->fetchAll();
    foreach ($recentBets as &$bet) {
        $bet['amount'] = (float)$bet['amount'];
        $bet['payout'] = (float)$bet['payout'];
        $bet['round_no'] = (int)$bet['round_no'];
    }
    unset($bet);
} catch (Throwable $e) {
    error_log('[dashboard bets] ' . $e->getMessage());
}

json_out([
    'success' => true,
    'server_now' => date('c'),
    'kpis' => [
        'total_users' => $totalUsers,
        'active_users' => $activeUsers,
        'blocked_users' => $blockedUsers,
        'total_balance' => $totalBalance,
        'total_deposits' => $totalDeposits,
        'total_withdrawals' => $totalWithdrawals,
        'pending_withdrawals' => $pendingWithdrawals,
        'pending_withdrawal_amount' => $pendingWithdrawalAmount,
        'total_wagered' => $totalWagered,
        'total_payout' => $totalPayout,
        'gross_revenue' => $grossRevenue,
        'today_wagered' => $todayWagered,
        'today_payout' => $todayPayout,
        'today_deposits' => $todayDeposits,
        'today_new_users' => $todayNewUsers,
        'today_bets' => $todayBets,
        'deposit_delta' => $delta($todayDeposits, $yesterdayDeposits),
        'wagered_delta' => $delta($todayWagered, $yesterdayWagered),
        'users_delta' => $delta((float)$todayNewUsers, (float)$yesterdayNewUsers),
    ],
    'activity' => $activity,
    'recent_transactions' => $recentTransactions,
    'pending_withdrawals_list' => $pendingList,
    'recent_users' => $recentUsers,
    'top_players' => $topPlayers,
    'latest_rounds' => $latestRounds,
    'live_round' => $liveRound,
    'color_mix' => $colorMix,
    'payment_mix' => $paymentMix,
    'forced_result' => $forced,
    'recent_bets' => $recentBets,
]);
