<?php
// api/admin/withdrawals.php — List, approve/reject withdrawals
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

if ($method === 'GET' && $section === 'admin' && $resource === 'withdrawals') {
    requireAdmin();
    $stmt = $pdo->query('SELECT w.*, u.username FROM withdraw_requests w JOIN users u ON u.id = w.user_id ORDER BY w.id DESC');
    echo json_encode(['success' => true, 'withdrawals' => $stmt->fetchAll()]);
    exit;
}

if ($method === 'PUT' && $section === 'admin' && $resource === 'withdrawals') {
    requireAdmin();
    $id = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? '';
    $adminNote = $input['adminNote'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM withdraw_requests WHERE id = ?');
    $stmt->execute([$id]);
    $w = $stmt->fetch();
    if (!$w) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Not found']);
        exit;
    }
    if ($w['status'] !== 'pending') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Already processed']);
        exit;
    }
    if ($status === 'rejected') {
        credit($pdo, (int)$w['user_id'], (float)$w['amount'], 'refund', 'wd:' . $id, 'Withdraw rejected refund');
        $stmt = $pdo->prepare('UPDATE withdraw_requests SET status = "rejected", admin_note = ?, processed_at = NOW() WHERE id = ?');
        $stmt->execute([$adminNote, $id]);
        echo json_encode(['success' => true]);
    } else {
        $stmt = $pdo->prepare('UPDATE withdraw_requests SET status = "approved", admin_note = ?, processed_at = NOW() WHERE id = ?');
        $stmt->execute([$adminNote, $id]);
        echo json_encode(['success' => true]);
    }
    exit;
}