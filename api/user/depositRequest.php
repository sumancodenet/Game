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

    $minDeposit = (float)setting($pdo, 'min_deposit', 100);
    $maxDeposit = (float)setting($pdo, 'max_deposit', 100000);
    if ($amount < $minDeposit || $amount > $maxDeposit) {
        json_out(['success' => false, 'message' => 'Deposit must be between ' . number_format($minDeposit, 0) . ' and ' . number_format($maxDeposit, 0)], 422);
    }

    $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    if ($stmt->fetchColumn() !== 'active') {
        json_out(['success' => false, 'message' => 'Your account is not active'], 403);
    }

    if ($utr === '' || !preg_match('/^[A-Za-z0-9]{6,30}$/', $utr)) {
        json_out(['success' => false, 'message' => 'Enter a valid UTR / reference number'], 422);
    }

    $screenshotPath = null;
    if (!empty($_FILES['screenshot']['tmp_name'])) {
        $file = $_FILES['screenshot'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            json_out(['success' => false, 'message' => 'Screenshot upload failed'], 422);
        }
        if ((int)($file['size'] ?? 0) > 2 * 1024 * 1024) {
            json_out(['success' => false, 'message' => 'Screenshot must be 2 MB or smaller'], 422);
        }
        $info = @getimagesize($file['tmp_name']);
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($allowed[$info[2]])) {
            json_out(['success' => false, 'message' => 'Only JPG, PNG or WEBP images are allowed'], 422);
        }
        $ext = $allowed[$info[2]];
        $dir = __DIR__ . '/../../uploads/deposits';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $fname = 'dep_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $fname;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $screenshotPath = BASE . '/uploads/deposits/' . $fname;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO deposit_requests (user_id, amount, method_id, utr_number, screenshot, status) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$userId, $amount, $methodId ?: null, $utr, $screenshotPath, 'pending']);
    json_out(['success' => true, 'id' => (int)$pdo->lastInsertId(), 'message' => 'Deposit request submitted. Admin will verify.']);
}

json_out(['success' => false, 'message' => 'Unknown action'], 400);