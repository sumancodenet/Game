<?php
// api/admin/settings.php — Get/update settings
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

function requireAdmin() {
    if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
}

if ($method === 'GET' && $section === 'admin' && $resource === 'settings') {
    requireAdmin();
    $stmt = $pdo->query('SELECT * FROM settings');
    $rows = $stmt->fetchAll();
    $obj = [];
    foreach ($rows as $r) {
        $obj[$r['key']] = $r['value'];
    }
    echo json_encode(['success' => true, 'settings' => $obj]);
    exit;
}

if ($method === 'PUT' && $section === 'admin' && $resource === 'settings') {
    requireAdmin();
    $settings = $input['settings'] ?? [];
    foreach ($settings as $k => $v) {
        $stmt = $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = ?');
        $stmt->execute([$k, $v, $v]);
    }
    echo json_encode(['success' => true]);
    exit;
}