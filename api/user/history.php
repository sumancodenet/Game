<?php
// api/user/history.php — My bets, leaderboard
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

function requireUser() {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No token provided']);
        exit;
    }
}

$userId = (int)($_SESSION['user_id'] ?? 0);

if ($method === 'GET' && $resource === 'history') {
    $action = $_GET['action'] ?? '';
    if ($action === 'bets') {
        requireUser();
        $stmt = $pdo->prepare('SELECT * FROM bets WHERE user_id = ? ORDER BY id DESC LIMIT 200');
        $stmt->execute([$userId]);
        echo json_encode(['success' => true, 'bets' => $stmt->fetchAll()]);
        exit;
    }
    if ($action === 'leaderboard') {
        requireUser();
        $stmt = $pdo->query('SELECT username, balance FROM users WHERE role = "user" ORDER BY balance DESC LIMIT 20');
        echo json_encode(['success' => true, 'leaderboard' => $stmt->fetchAll()]);
        exit;
    }
    if ($action === 'chat-messages') {
        requireUser();
        $stmt = $pdo->query('SELECT cm.id, cm.message, cm.created_at, u.username FROM chat_messages cm JOIN users u ON u.id = cm.user_id ORDER BY cm.id DESC LIMIT 50');
        $rows = $stmt->fetchAll();
        echo json_encode(['success' => true, 'messages' => array_reverse($rows)]);
        exit;
    }
}

if ($method === 'POST' && $resource === 'history') {
    $action = $input['action'] ?? '';
    if ($action === 'chat-send') {
        requireUser();
        $msg = trim($input['message'] ?? '');
        if (!$msg) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Empty message']);
            exit;
        }
        $stmt = $pdo->prepare('INSERT INTO chat_messages (user_id, message) VALUES (?,?)');
        $stmt->execute([$userId, $msg]);
        echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
        exit;
    }
}