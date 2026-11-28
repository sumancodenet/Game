<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_user();
$stmt = $pdo->query('SELECT id, label, upi_id, qr_image FROM payment_methods WHERE is_active=1 ORDER BY id DESC');
json_out(['success' => true, 'methods' => $stmt->fetchAll()]);