<?php
// api/admin/resultControl.php — Force next round result
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

function requireAdmin() {
    if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Admin access required']);
        exit;
    }
}

if ($method === 'POST' && $section === 'admin' && $resource === 'result-control') {
    requireAdmin();
    $gameType = $input['gameType'] ?? 'color_prediction';
    $result = $input['result'] ?? null;
    $stmt = $pdo->prepare('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = ?');
    $stmt->execute(['forced_result_' . $gameType, json_encode($result), json_encode($result)]);
    echo json_encode(['success' => true, 'message' => 'Result override saved for next round']);
    exit;
}

if ($method === 'DELETE' && $section === 'admin' && $resource === 'result-control') {
    requireAdmin();
    $gameType = $input['gameType'] ?? 'color_prediction';
    $stmt = $pdo->prepare('DELETE FROM settings WHERE `key` = ?');
    $stmt->execute(['forced_result_' . $gameType]);
    echo json_encode(['success' => true]);
    exit;
}