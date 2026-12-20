<?php
/**
 * create_admin.php — Create (or reset) the default administrator account.
 *
 * Usage: open http://localhost/Game/create_admin.php in the browser,
 *        or run: php create_admin.php
 *
 * Default credentials created by this script:
 *   username : admin
 *   password : Asdf@1234
 *
 * IMPORTANT: delete this file from the server after use.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/helpers.php';

// This script can reset the admin password, so it must never be usable by an
// anonymous web visitor. Allowed from the CLI, or from a signed-in admin.
if (PHP_SAPI !== 'cli') {
    require_once __DIR__ . '/config/session.php';
    if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo 'Access denied. Sign in as an administrator or run this script from the command line.';
        exit;
    }
}

$username = 'admin';
$password = 'Asdf@1234';
$email    = 'admin@gaming.local';

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$username, $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->prepare('UPDATE users SET username = ?, email = ?, password_hash = ?, role = "admin", status = "active" WHERE id = ?')
            ->execute([$username, $email, $hash, (int)$existing['id']]);
        $msg = 'Admin account updated (id ' . (int)$existing['id'] . ').';
    } else {
        $pdo->prepare('INSERT INTO users (username, email, password_hash, role, balance, status) VALUES (?,?,?,?,0,"active")')
            ->execute([$username, $email, $hash, 'admin']);
        $msg = 'Admin account created (id ' . (int)$pdo->lastInsertId() . ').';
    }
    echo $msg . "\n";
    echo "Username: {$username}\n";
    echo "Password: {$password}\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Failed: ' . $e->getMessage() . "\n";
    exit(1);
}
?>