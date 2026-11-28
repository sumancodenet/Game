<?php
/**
 * api/user/auth.php — Player registration, login, session and profile.
 * Routed via api/index.php (defines $method, $resource, $input).
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$action = (string)($input['action'] ?? ($_GET['action'] ?? ''));

if ($method === 'GET' && $action === 'me') {
    $userId = require_user();
    $stmt = $pdo->prepare('SELECT id, username, email, phone, balance, kyc_status, status, created_at, last_login_at FROM users WHERE id = ? AND role = "user"');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        json_out(['success' => false, 'message' => 'Session invalid'], 401);
    }
    $user['balance'] = (float)$user['balance'];
    json_out(['success' => true, 'user' => $user]);
}

if ($method !== 'POST') {
    json_out(['success' => false, 'message' => 'Method not allowed'], 405);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_out(['success' => true, 'message' => 'Logged out']);
}

if ($action === 'register') {
    $username = trim((string)($input['username'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $phone = preg_replace('/\D+/', '', (string)($input['phone'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        json_out(['success' => false, 'message' => 'Username must be 3–30 characters (letters, numbers, underscore)'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['success' => false, 'message' => 'Enter a valid email address'], 422);
    }
    if ($phone !== '' && strlen($phone) < 10) {
        json_out(['success' => false, 'message' => 'Enter a valid phone number'], 422);
    }
    if (strlen($password) < 8) {
        json_out(['success' => false, 'message' => 'Password must be at least 8 characters'], 422);
    }
    if (strlen($password) > 200) {
        json_out(['success' => false, 'message' => 'Password is too long'], 422);
    }

    $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) {
        json_out(['success' => false, 'message' => 'That username or email is already registered'], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, email, phone, password_hash, role, balance, status) VALUES (?,?,?,?,?,?,?)');
    try {
        $stmt->execute([$username, $email, $phone !== '' ? $phone : null, $hash, 'user', 0, 'active']);
    } catch (PDOException $e) {
        error_log('[register] ' . $e->getMessage());
        json_out(['success' => false, 'message' => 'That username or email is already registered'], 409);
    }

    $userId = (int)$pdo->lastInsertId();
    try {
        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$userId]);
    } catch (Throwable $e) {
        // Migration not applied yet — registration should still succeed.
    }
    try { session_regenerate_id(true); } catch (Throwable $e) { /* session backend may be read-only */ }
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_role'] = 'user';
    $_SESSION['username'] = $username;
    $_SESSION['login_at'] = time();

    json_out([
        'success' => true,
        'message' => 'Account created',
        'user' => [
            'id' => $userId,
            'username' => $username,
            'email' => $email,
            'role' => 'user',
            'balance' => 0.0,
        ],
    ]);
}

if ($action === 'login') {
    $identity = trim((string)($input['email'] ?? $input['username'] ?? ''));
    $password = (string)($input['password'] ?? '');

    if ($identity === '' || $password === '') {
        json_out(['success' => false, 'message' => 'Enter your email/username and password'], 422);
    }

    // Simple session-based brute force throttle.
    $attempts = (int)($_SESSION['login_attempts'] ?? 0);
    $lockedUntil = (int)($_SESSION['login_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        $wait = $lockedUntil - time();
        json_out(['success' => false, 'message' => 'Too many attempts. Try again in ' . $wait . ' seconds.'], 429);
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE (email = ? OR username = ?) AND role = "user" LIMIT 1');
    $stmt->execute([$identity, $identity]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        $_SESSION['login_attempts'] = $attempts + 1;
        if ($_SESSION['login_attempts'] >= 6) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_locked_until'] = time() + 60;
        }
        json_out(['success' => false, 'message' => 'Invalid email/username or password'], 401);
    }

    if (($user['status'] ?? 'active') === 'blocked') {
        json_out(['success' => false, 'message' => 'This account has been blocked. Contact support.'], 403);
    }

    unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);
    try { session_regenerate_id(true); } catch (Throwable $e) { /* session backend may be read-only */ }
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_role'] = 'user';
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['login_at'] = time();

    try {
        $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int)$user['id']]);
    } catch (Throwable $e) {
        // Migration not applied yet — login should still succeed.
    }

    json_out([
        'success' => true,
        'message' => 'Signed in',
        'user' => [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => 'user',
            'balance' => (float)$user['balance'],
        ],
    ]);
}

json_out(['success' => false, 'message' => 'Unknown auth action'], 400);
