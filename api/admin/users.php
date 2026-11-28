<?php
// api/admin/users.php — List users, adjust balance, block/unblock
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/wallet.php';

function requireAdmin() {
    if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
}

if ($method === 'GET' && $section === 'admin' && $resource === 'users') {
    requireAdmin();
    $stmt = $pdo->query('SELECT id, username, email, role, balance, kyc_status, status, created_at FROM users ORDER BY id DESC');
    echo json_encode(['success' => true, 'users' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'PUT' && $section === 'admin' && $resource === 'users') {
    requireAdmin();
    $targetId = (int)($input['id'] ?? 0);
    $action = $input['action'] ?? '';
    if ($action === 'balance') {
        $amount = (float)($input['amount'] ?? 0);
        $mode = $input['mode'] ?? 'credit';
        $fn = $mode === 'debit' ? 'debit' : 'credit';
        $type = $mode === 'debit' ? 'adjust' : 'bonus';
        try {
            $r = $fn($pdo, $targetId, abs($amount), $type, 'admin-adjust', 'Admin adjust');
            echo json_encode(['success' => true, 'balance' => $r['balance']]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    if ($action === 'status') {
        $status = $input['status'] ?? '';
        $stmt = $pdo->prepare('UPDATE users SET status = ? WHERE id = ?');
        $stmt->execute([$status, $targetId]);
        echo json_encode(['success' => true]);
        exit;
    }
}