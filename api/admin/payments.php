<?php
// api/admin/payments.php — Payment orders list
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

function requireAdmin() {
    if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
}

if ($method === 'GET' && $section === 'admin' && $resource === 'payments') {
    requireAdmin();
    $stmt = $pdo->query('SELECT po.*, u.username FROM payment_orders po JOIN users u ON u.id = po.user_id ORDER BY po.id DESC LIMIT 500');
    echo json_encode(['success' => true, 'payments' => $stmt->fetchAll()]);
    exit;
}