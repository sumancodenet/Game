<?php
// api/user/auth.php — Register & Login
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

if ($method === 'POST' && $resource === 'auth') {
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

    if ($action === 'register') {
        $username = $input['username'] ?? '';
        $email = $input['email'] ?? '';
        $phone = $input['phone'] ?? '';
        $password = $input['password'] ?? '';
        if (!$username || !$email || !$password) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Missing fields']);
            exit;
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare('INSERT INTO users (username, email, phone, password_hash, role) VALUES (?,?,?,?,?)');
            $stmt->execute([$username, $email, $phone ?: null, $hash, 'user']);
            $userId = (int)$pdo->lastInsertId();
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_role'] = 'user';
            $_SESSION['username'] = $username;
            echo json_encode([
                'success' => true,
                'user' => ['id' => $userId, 'username' => $username, 'email' => $email, 'role' => 'user', 'balance' => 0]
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Username or email already exists']);
        }
        exit;
    }

    if ($action === 'login') {
        $email = $input['email'] ?? $input['username'] ?? '';
        $password = $input['password'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND role = "user"');
        $stmt->execute([$email, $email]);
        $u = $stmt->fetch();
        if (!$u) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
            exit;
        }
        if ($u['status'] === 'blocked') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Account blocked']);
            exit;
        }
        if (!password_verify($password, $u['password_hash'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
            exit;
        }
        $_SESSION['user_id'] = (int)$u['id'];
        $_SESSION['user_role'] = 'user';
        $_SESSION['username'] = $u['username'];
        echo json_encode([
            'success' => true,
            'user' => [
                'id' => (int)$u['id'],
                'username' => $u['username'],
                'email' => $u['email'],
                'role' => 'user',
                'balance' => (float)$u['balance']
            ]
        ]);
        exit;
    }
}