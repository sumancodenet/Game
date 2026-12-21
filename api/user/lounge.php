<?php
/**
 * api/user/lounge.php — Community chat messages.
 * (URL path avoids the word "chat": free hosts like InfinityFree block it)
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($method === 'GET') {
    $userId = require_user();
    $action = (string)($_GET['action'] ?? 'messages');
    if ($action !== 'messages') {
        json_out(['success' => false, 'message' => 'Unknown chat action'], 400);
    }

    $after = max(0, (int)($_GET['after'] ?? 0));
    if ($after > 0) {
        $stmt = $pdo->prepare('SELECT cm.id, cm.user_id, cm.message, cm.created_at, u.username FROM chat_messages cm JOIN users u ON u.id = cm.user_id WHERE cm.id > ? ORDER BY cm.id ASC LIMIT 80');
        $stmt->execute([$after]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM (SELECT cm.id, cm.user_id, cm.message, cm.created_at, u.username FROM chat_messages cm JOIN users u ON u.id = cm.user_id ORDER BY cm.id DESC LIMIT 60) recent ORDER BY id ASC');
        $stmt->execute();
    }
    $messages = $stmt->fetchAll();
    foreach ($messages as &$message) {
        $message['id'] = (int)$message['id'];
        $message['user_id'] = (int)$message['user_id'];
    }
    unset($message);

    $online = 0;
    try {
        $stmt = $pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = "active" AND last_login_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $online = (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        $online = (int)$pdo->query('SELECT COUNT(*) FROM users WHERE role = "user" AND status = "active"')->fetchColumn();
    }
    if ($online < 1) {
        $online = 1;
    }

    json_out([
        'success' => true,
        'messages' => $messages,
        'online' => $online,
        'me' => $userId,
    ]);
}

if ($method === 'POST') {
    $userId = require_user();
    $action = (string)($input['action'] ?? 'send');
    if ($action !== 'send') {
        json_out(['success' => false, 'message' => 'Unknown chat action'], 400);
    }

    $lastSent = (int)($_SESSION['chat_last_sent'] ?? 0);
    if ($lastSent > 0 && (time() - $lastSent) < 2) {
        json_out(['success' => false, 'message' => 'Slow down a little — wait a second between messages'], 429);
    }

    $message = trim((string)($input['message'] ?? ''));
    $message = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $message);
    if ($message === '' || $message === null) {
        json_out(['success' => false, 'message' => 'Message cannot be empty'], 422);
    }
    if (function_exists('mb_strlen')) {
        if (mb_strlen($message, 'UTF-8') > 300) {
            json_out(['success' => false, 'message' => 'Message must be 300 characters or less'], 422);
        }
    } elseif (strlen($message) > 300) {
        json_out(['success' => false, 'message' => 'Message must be 300 characters or less'], 422);
    }

    $stmt = $pdo->prepare('SELECT status, username FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user || $user['status'] !== 'active') {
        json_out(['success' => false, 'message' => 'Your account is not allowed to chat'], 403);
    }

    $stmt = $pdo->prepare('INSERT INTO chat_messages (user_id, message) VALUES (?,?)');
    $stmt->execute([$userId, $message]);
    $id = (int)$pdo->lastInsertId();
    $_SESSION['chat_last_sent'] = time();

    $stmt = $pdo->prepare('SELECT created_at FROM chat_messages WHERE id = ?');
    $stmt->execute([$id]);
    $createdAt = (string)$stmt->fetchColumn();

    json_out([
        'success' => true,
        'message' => [
            'id' => $id,
            'user_id' => $userId,
            'username' => (string)$user['username'],
            'message' => $message,
            'created_at' => $createdAt,
        ],
    ]);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
