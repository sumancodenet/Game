<?php
// config/db.php — PHP MySQL connection (PDO)
// Local XAMPP is tried first. A remote database can be configured through
// environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD),
// either in a .env file (see config/env.php) or the real environment.
// No credentials are stored in this file.

require_once __DIR__ . '/env.php';

$env = static function (string $key, string $default = ''): string {
    $value = $_ENV[$key] ?? getenv($key);
    return ($value === false || $value === null || $value === '') ? $default : (string)$value;
};

$configs = [
    [
        'host' => 'localhost',
        'port' => '3306',
        'dbname' => 'gaming_db',
        'user' => 'root',
        'pass' => '',
    ],
];

$remoteHost = $env('DB_HOST');
if ($remoteHost !== '' && $remoteHost !== 'localhost') {
    $configs[] = [
        'host' => $remoteHost,
        'port' => $env('DB_PORT', '3306'),
        'dbname' => $env('DB_NAME', 'gaming_db'),
        'user' => $env('DB_USER'),
        'pass' => $env('DB_PASSWORD'),
    ];
}

$pdo = null;
$lastError = '';
foreach ($configs as $cfg) {
    try {
        $pdo = new PDO(
            "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['dbname']};charset=utf8mb4",
            $cfg['user'],
            $cfg['pass'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        // Keep MySQL and PHP on the same clock (PHP uses Asia/Kolkata).
        // Some shared hosts restrict time_zone, so never fail the connection
        // because of it.
        try {
            $pdo->exec("SET time_zone = '+05:30'");
        } catch (Throwable $e) {
            // ignore: fall back to the server's default timezone
        }
        break;
    } catch (PDOException $e) {
        $lastError = $e->getMessage();
    }
}

if (!$pdo) {
    error_log('[db] connection failed: ' . $lastError);
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit;
}
