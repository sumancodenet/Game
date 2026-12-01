<?php
/**
 * api/index.php — Central API router.
 * URL: /Game/api/{section}/{resource}  ->  api/index.php?route=section/resource
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

// CORS: allow the app origin (same-origin requests ignore these, but cross-origin
// deployments with www/non-www or a local dev host no longer fail).
$origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
header('Access-Control-Allow-Origin: ' . ($origin !== '' ? $origin : '*'));
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/helpers.php';

$method = strtoupper($_SERVER['REQUEST_METHOD']);
$route = trim((string)($_GET['route'] ?? ''), '/');
$parts = $route === '' ? [] : explode('/', $route);
$section = $parts[0] ?? '';
$resource = $parts[1] ?? '';
$id = $parts[2] ?? null;

$rawBody = file_get_contents('php://input');
$input = [];
if (is_string($rawBody) && $rawBody !== '') {
    $decoded = json_decode($rawBody, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}
if (!$input && !empty($_POST)) {
    $input = $_POST;
}

// Health endpoint (no session / CSRF required)
if ($route === 'health') {
    echo json_encode(['success' => true, 'status' => 'ok', 'time' => date('c')]);
    exit;
}

// CSRF protection for state-changing same-origin requests.
# Admin section: full CSRF check. User auth routes: exempt (login/register).
$isAdminSection = $section === 'admin';
$userAuthRoute = $section === 'user' && $resource === 'auth';

if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) && !$isAdminSection && !$userAuthRoute) {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals((string)$_SESSION['csrf_token'], (string)$token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or missing CSRF token']);
        exit;
    }
}

$map = [
    'user' => [
        'auth'    => 'user/auth.php',
        'wallet'  => 'user/wallet.php',
        'game'    => 'user/game.php',
        'coinflip'=> 'user/coinflip.php',
        'chickenroad' => 'user/chickenroad.php',
        'aviator' => 'user/aviator.php',
        'history' => 'user/history.php',
        'payment-methods' => 'user/paymentMethods.php',
        'deposit-request' => 'user/depositRequest.php',
        'chat'    => 'user/chat.php',
    ],
    'admin' => [
        'auth'           => 'admin/auth.php',
        'summary'        => 'admin/summary.php',
        'dashboard'      => 'admin/dashboard.php',
        'users'          => 'admin/users.php',
        'transactions'   => 'admin/transactions.php',
        'withdrawals'    => 'admin/withdrawals.php',
        'settings'       => 'admin/settings.php',
        'result-control' => 'admin/resultControl.php',
        'reports'        => 'admin/reports.php',
        'payments'       => 'admin/payments.php',
        'deposit-requests'=> 'admin/depositRequests.php',
        'payment-methods'=> 'admin/paymentMethods.php',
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

try {
    require_once __DIR__ . '/' . $file;
} catch (Throwable $e) {
    error_log('[api] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    error_log('[api] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    echo json_encode([
        'success' => false,
        'message' => 'Something went wrong. Please try again.',
        'debug' => $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine(),
    ]);
}
