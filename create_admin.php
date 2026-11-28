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