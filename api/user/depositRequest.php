<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$userId = require_user();
$method = strtoupper($_SERVER['REQUEST_METHOD']);
$action = (string)($input['action'] ?? ($_POST['action'] ?? ($_GET['action'] ?? '')));
if ($method === 'POST' && $action === '') $action = 'create';

if ($method === 'GET') {
    $stmt = $pdo->prepare('SELECT dr.*, pm.label AS method_label, pm.upi_id AS method_upi FROM deposit_requests dr LEFT JOIN payment_methods pm ON pm.id=dr.method_id WHERE dr.user_id=? ORDER BY dr.id DESC LIMIT 50');
    $stmt->execute([$userId]);
    $deposits = $stmt->fetchAll();
    foreach ($deposits as &$d) { $d['kind'] = 'deposit'; }

    $stmt = $pdo->prepare('SELECT id, amount, status, details, created_at, processed_at, admin_note FROM withdraw_requests WHERE user_id=? ORDER BY id DESC LIMIT 50');
    $stmt->execute([$userId]);
    $withdraws = $stmt->fetchAll();
    foreach ($withdraws as &$w) {
        $w['kind'] = 'withdraw';
        $w['method_label'] = 'Withdrawal';
        $w['utr_number'] = '';
        $w['created_at'] = $w['created_at'];
    }
    unset($w);

    $all = array_merge($deposits, $withdraws);
    // Sort by created_at desc
    usort($all, function ($a, $b) {
        return strtotime((string)($b['created_at'] ?? '')) <=> strtotime((string)($a['created_at'] ?? ''));
    });

    json_out(['success' => true, 'requests' => $all]);
}

if ($action === 'create') {
    $amount = (float)($_POST['amount'] ?? $input['amount'] ?? 0);
    $methodId = (int)($_POST['method_id'] ?? $input['method_id'] ?? 0);
    $utr = trim((string)($_POST['utr_number'] ?? $input['utr_number'] ?? ''));
    if ($amount <= 0) json_out(['success' => false, 'message' => 'Invalid amount'], 422);
    if ($utr === '') json_out(['success' => false, 'message' => 'UTR number required'], 422);

    $screenshotPath = null;
    if (!empty($_FILES['screenshot']['tmp_name'])) {
        $dir = __DIR__ . '/../../uploads/deposits';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $ext = pathinfo($_FILES['screenshot']['name'], PATHINFO_EXTENSION);
        $fname = 'dep_' . $userId . '_' . time() . '_' . mt_rand(1000,9999) . '.' . ($ext ?: 'jpg');
        $dest = $dir . '/' . $fname;
        if (move_uploaded_file($_FILES['screenshot']['tmp_name'], $dest)) {
            $screenshotPath = '/Game/uploads/deposits/' . $fname;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO deposit_requests (user_id, amount, method_id, utr_number, screenshot, status) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$userId, $amount, $methodId ?: null, $utr, $screenshotPath, 'pending']);
    json_out(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Deposit request submitted. Admin will verify.']);
}

json_out(['success' => false, 'message' => 'Unknown action'], 400);