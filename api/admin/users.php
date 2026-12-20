<?php
/**
 * api/admin/users.php — Player directory and account management.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$adminId = require_admin();

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'list');

    if ($action === 'detail') {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id, username, email, phone, role, balance, kyc_status, status, created_at, last_login_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        if (!$user) {
            json_out(['success' => false, 'message' => 'User not found'], 404);
        }
        $stmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 15');
        $stmt->execute([$id]);
        $transactions = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT b.*, r.round_no FROM bets b JOIN game_rounds r ON r.id = b.round_id WHERE b.user_id = ? ORDER BY b.id DESC LIMIT 15');
        $stmt->execute([$id]);
        $bets = $stmt->fetchAll();
        json_out(['success' => true, 'user' => $user, 'transactions' => $transactions, 'bets' => $bets]);
    }

    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? 'all');
    $role = (string)($_GET['role'] ?? 'user');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = min(100, max(5, (int)($_GET['limit'] ?? 25)));
    $offset = ($page - 1) * $pageSize;

    $where = ['1=1'];
    $params = [];
    if ($role !== 'all') {
        $where[] = 'role = ?';
        $params[] = $role;
    }
    if (in_array($status, ['active', 'blocked'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $where[] = '(username LIKE ? OR email LIKE ? OR phone LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $whereSql = implode(' AND ', $where);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE ' . $whereSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT id, username, email, phone, role, balance, kyc_status, status, created_at, last_login_at FROM users WHERE ' . $whereSql . ' ORDER BY id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    foreach ($users as &$user) {
        $user['balance'] = (float)$user['balance'];
    }
    unset($user);

    $stats = [
        'total' => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user"')->fetchColumn(),
        'active' => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = "active"')->fetchColumn(),
        'blocked' => (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = "blocked"')->fetchColumn(),
        'balance' => (float)$pdo->query('SELECT COALESCE(SUM(balance),0) FROM users WHERE role = "user"')->fetchColumn(),
    ];

    json_out([
        'success' => true,
        'users' => $users,
        'stats' => $stats,
        'total' => $total,
        'page' => $page,
        'pages' => max(1, (int)ceil($total / $pageSize)),
    ]);
}

if ($method === 'PUT' || $method === 'POST') {
    $targetId = (int)($input['id'] ?? 0);
    $action = (string)($input['action'] ?? '');
    if ($targetId <= 0) {
        json_out(['success' => false, 'message' => 'User is required'], 422);
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$targetId]);
    $target = $stmt->fetch();
    if (!$target) {
        json_out(['success' => false, 'message' => 'User not found'], 404);
    }
    if ($targetId === $adminId) {
        json_out(['success' => false, 'message' => 'You cannot modify your own admin account here'], 422);
    }
    if ((string)($target['role'] ?? '') === 'admin') {
        json_out(['success' => false, 'message' => 'Admin accounts cannot be modified from the player directory'], 422);
    }

    if ($action === 'balance') {
        $amount = round(abs((float)($input['amount'] ?? 0)), 2);
        $mode = (string)($input['mode'] ?? 'credit') === 'debit' ? 'debit' : 'credit';
        $note = trim((string)($input['note'] ?? ''));
        if ($amount <= 0 || $amount > 1000000) {
            json_out(['success' => false, 'message' => 'Enter a valid adjustment amount'], 422);
        }
        try {
            $result = $mode === 'credit'
                ? credit($pdo, $targetId, $amount, 'bonus', 'admin:' . $adminId, $note !== '' ? $note : 'Admin credit')
                : debit($pdo, $targetId, $amount, 'adjust', 'admin:' . $adminId, $note !== '' ? $note : 'Admin debit');
            log_admin($pdo, 'balance_' . $mode, 'User #' . $targetId . ' ' . $mode . ' ' . $amount . ($note !== '' ? ' — ' . $note : ''), $targetId);
            json_out([
                'success' => true,
                'message' => 'Balance updated',
                'balance' => $result['balance'],
            ]);
        } catch (Throwable $e) {
            json_out(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    if ($action === 'status') {
        $status = (string)($input['status'] ?? '');
        if (!in_array($status, ['active', 'blocked'], true)) {
            json_out(['success' => false, 'message' => 'Invalid status'], 422);
        }
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$status, $targetId]);
        log_admin($pdo, 'status_' . $status, 'User #' . $targetId . ' set to ' . $status, $targetId);
        json_out(['success' => true, 'message' => 'Account ' . $status]);
    }

    if ($action === 'kyc') {
        $kyc = (string)($input['kyc_status'] ?? '');
        if (!in_array($kyc, ['none', 'pending', 'verified'], true)) {
            json_out(['success' => false, 'message' => 'Invalid KYC status'], 422);
        }
        $pdo->prepare('UPDATE users SET kyc_status = ? WHERE id = ?')->execute([$kyc, $targetId]);
        log_admin($pdo, 'kyc_' . $kyc, 'User #' . $targetId . ' KYC set to ' . $kyc, $targetId);
        json_out(['success' => true, 'message' => 'KYC status updated']);
    }

    if ($action === 'reset-password') {
        $password = (string)($input['password'] ?? '');
        if (strlen($password) < 8) {
            json_out(['success' => false, 'message' => 'Password must be at least 8 characters'], 422);
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $targetId]);
        log_admin($pdo, 'reset_password', 'Password reset for user #' . $targetId, $targetId);
        json_out(['success' => true, 'message' => 'Password reset']);
    }

    json_out(['success' => false, 'message' => 'Unknown user action'], 400);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
