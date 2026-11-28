<?php
/**
 * api/admin/auth.php — Admin authentication.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

$action = (string)($input['action'] ?? ($_GET['action'] ?? ''));

if ($method !== 'POST') {
    json_out(['success' => false, 'message' => 'Method not allowed'], 405);
}

if ($action === 'logout') {
    $adminId = (int)($_SESSION['user_id'] ?? 0);
    if ($adminId > 0) {
        log_admin($pdo, 'logout', 'Admin signed out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    json_out(['success' => true, 'message' => 'Logged out']);
}

if ($action !== 'login') {
    json_out(['success' => false, 'message' => 'Unknown auth action'], 400);
}

$identity = trim((string)($input['email'] ?? $input['username'] ?? ''));
$password = (string)($input['password'] ?? '');

if ($identity === '' || $password === '') {
    json_out(['success' => false, 'message' => 'Enter your username and password'], 422);
}

$attempts = (int)($_SESSION['admin_login_attempts'] ?? 0);
$lockedUntil = (int)($_SESSION['admin_locked_until'] ?? 0);
if ($lockedUntil > time()) {
    json_out(['success' => false, 'message' => 'Too many attempts. Try again in ' . ($lockedUntil - time()) . ' seconds.'], 429);
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE (username = ? OR email = ?) AND role = "admin" LIMIT 1');
$stmt->execute([$identity, $identity]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, (string)$admin['password_hash'])) {
    $_SESSION['admin_login_attempts'] = $attempts + 1;
    if ($_SESSION['admin_login_attempts'] >= 5) {
        $_SESSION['admin_login_attempts'] = 0;
        $_SESSION['admin_locked_until'] = time() + 120;
    }
    json_out(['success' => false, 'message' => 'Invalid credentials'], 401);
}

if (($admin['status'] ?? 'active') === 'blocked') {
    json_out(['success' => false, 'message' => 'This admin account is disabled'], 403);
}

unset($_SESSION['admin_login_attempts'], $_SESSION['admin_locked_until']);
session_regenerate_id(true);
$_SESSION['user_id'] = (int)$admin['id'];
$_SESSION['user_role'] = 'admin';
$_SESSION['username'] = (string)$admin['username'];
$_SESSION['login_at'] = time();

try {
    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int)$admin['id']]);
} catch (Throwable $e) {
    // Migration not applied yet.
}
log_admin($pdo, 'login', 'Admin signed in');

json_out([
    'success' => true,
    'message' => 'Signed in',
    'user' => [
        'id' => (int)$admin['id'],
        'username' => $admin['username'],
        'email' => $admin['email'],
        'role' => 'admin',
    ],
]);
