<?php
// config/db.php — PHP MySQL connection (replaces Node.js mysql2 pool)
$host = $_ENV['DB_HOST'] ?? 'sql300.infinityfree.com';
$port = $_ENV['DB_PORT'] ?? '3306';
$dbname = $_ENV['DB_NAME'] ?? 'if0_43557950_gamming_db';
$user = $_ENV['DB_USER'] ?? 'if0_43557950';
$pass = $_ENV['DB_PASSWORD'] ?? 'IuvzB7kCNmaXZ';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}