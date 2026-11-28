<?php
// api/index.php — Central API router (replaces Express routes)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

$route = $_GET['route'] ?? '';
$parts = explode('/', $route);
$section = $parts[0] ?? '';   // user | admin | webhook
$resource = $parts[1] ?? '';  // auth | wallet | game | etc.
$id = $parts[2] ?? null;

// Map to PHP controller files
$map = [
    'user' => [
        'auth'     => 'user/auth.php',
        'wallet'   => 'user/wallet.php',
        'game'     => 'user/game.php',
        'history'  => 'user/history.php',
        'chat'     => 'user/chat.php',
    ],
    'admin' => [
        'auth'           => 'admin/auth.php',
        'users'          => 'admin/users.php',
        'transactions'   => 'admin/transactions.php',
        'withdrawals'    => 'admin/withdrawals.php',
        'settings'       => 'admin/settings.php',
        'result-control' => 'admin/resultControl.php',
        'payments'       => 'admin/payments.php',
    ],
    'webhook' => [
        'easypay' => 'webhook.php',
    ],
];

$file = $map[$section][$resource] ?? null;

if (!$file) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
    exit;
}

require_once __DIR__ . '/' . $file;