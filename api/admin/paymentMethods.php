<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

require_admin();
$method = strtoupper($_SERVER['REQUEST_METHOD']);
$action = (string)($input['action'] ?? ($_POST['action'] ?? ($_GET['action'] ?? '')));

if ($method === 'GET') {
    $rows = $pdo->query('SELECT * FROM payment_methods ORDER BY id DESC')->fetchAll();
    json_out(['success' => true, 'methods' => $rows]);
}

if ($action === 'add') {
    $label = trim((string)($_POST['label'] ?? $input['label'] ?? ''));
    $upi = trim((string)($_POST['upi_id'] ?? $input['upi_id'] ?? ''));
    if ($label === '' || $upi === '') {
        json_out(['success' => false, 'message' => 'Label and UPI ID required'], 422);
    }
    $qrPath = null;
    if (!empty($_FILES['qr_image']['tmp_name'])) {
        $file = $_FILES['qr_image'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            json_out(['success' => false, 'message' => 'QR upload failed'], 422);
        }
        if ((int)($file['size'] ?? 0) > 2 * 1024 * 1024) {
            json_out(['success' => false, 'message' => 'QR image must be 2 MB or smaller'], 422);
        }
        $info = @getimagesize($file['tmp_name']);
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if (!$info || !isset($allowed[$info[2]])) {
            json_out(['success' => false, 'message' => 'Only JPG, PNG or WEBP images are allowed'], 422);
        }
        $ext = $allowed[$info[2]];
        $dir = __DIR__ . '/../../uploads/payment_methods';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $fname = 'qr_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $dir . '/' . $fname;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $qrPath = BASE . '/uploads/payment_methods/' . $fname;
        }
    }
    $stmt = $pdo->prepare('INSERT INTO payment_methods (label, upi_id, qr_image, is_active) VALUES (?,?,?,1)');
    $stmt->execute([$label, $upi, $qrPath]);
    json_out(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? $input['id'] ?? 0);
    $pdo->prepare('DELETE FROM payment_methods WHERE id = ?')->execute([$id]);
    json_out(['success' => true]);
}

if ($action === 'toggle') {
    $id = (int)($_POST['id'] ?? $input['id'] ?? 0);
    $pdo->prepare('UPDATE payment_methods SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    json_out(['success' => true]);
}

json_out(['success' => false, 'message' => 'Unknown action'], 400);