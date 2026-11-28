<?php
// api/admin/transactions.php — All transactions
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

function requireAdmin() {
    if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
}

if ($method === 'GET' && $section === 'admin' && $resource === 'transactions') {
    requireAdmin();
    $stmt = $pdo->query('SELECT t.*, u.username FROM transactions t JOIN users u ON u.id = t.user_id ORDER BY t.id DESC LIMIT 500');
    echo json_encode(['success' => true, 'transactions' => $stmt->fetchAll()]);
    exit;
}