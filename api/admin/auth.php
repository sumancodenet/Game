<?php
// api/admin/auth.php — Admin login
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

if ($method === 'POST' && $section === 'admin' && $resource === 'auth') {
    $action = $input['action'] ?? '';
    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Logged out']);
        exit;
    }
    if ($action === 'login') {
        $email = $input['email'] ?? $input['username'] ?? '';
        $password = $input['password'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND role = "admin"');
        $stmt->execute([$email, $email]);
        $u = $stmt->fetch();
        if (!$u) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
            exit;
        }
        if (!password_verify($password, $u['password_hash'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
            exit;
        }
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['user_role'] = 'admin';
        $_SESSION['username'] = $u['username'];
        echo json_encode([
            'success' => true,
            'user' => ['id' => (int)$u['id'], 'username' => $u['username'], 'email' => $u['email'], 'role' => 'admin']
        ]);
        exit;
    }
}