<?php
/**
 * api/admin/summary.php — Lightweight counters for the admin shell.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

require_admin();

$pendingWithdrawals = (int)$pdo->query('SELECT COUNT(*) FROM withdraw_requests WHERE status = "pending"')->fetchColumn();
$pendingOrders = (int)$pdo->query('SELECT COUNT(*) FROM payment_orders WHERE status = "initiated"')->fetchColumn();
$blockedUsers = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = "blocked"')->fetchColumn();

json_out([
    'success' => true,
    'pending_withdrawals' => $pendingWithdrawals,
    'pending_orders' => $pendingOrders,
    'blocked_users' => $blockedUsers,
    'bell' => $pendingWithdrawals + $pendingOrders,
    'server_time' => date('c'),
]);
