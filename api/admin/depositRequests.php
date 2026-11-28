<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

require_admin();
$method = strtoupper($_SERVER['REQUEST_METHOD']);
$action = (string)($input['action'] ?? ($_POST['action'] ?? ($_GET['action'] ?? '')));

if ($method === 'GET') {
    $status = (string)($_GET['status'] ?? 'all');
    $where = '';
    $params = [];
    if ($status !== 'all') { $where = 'WHERE dr.status = ?'; $params[] = $status; }
    $sql = "SELECT dr.*, u.username, pm.label AS method_label, pm.upi_id AS method_upi
            FROM deposit_requests dr
            JOIN users u ON u.id = dr.user_id
            LEFT JOIN payment_methods pm ON pm.id = dr.method_id
            $where
            ORDER BY dr.id DESC LIMIT 100";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_out(['success' => true, 'requests' => $stmt->fetchAll()]);
}

if ($action === 'approve') {
    $id = (int)($input['id'] ?? $_POST['id'] ?? 0);
    $note = trim((string)($input['note'] ?? $_POST['note'] ?? $_POST['remarks'] ?? ''));
    $stmt = $pdo->prepare('SELECT * FROM deposit_requests WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $dr = $stmt->fetch();
    if (!$dr) json_out(['success' => false, 'message' => 'Not found'], 404);
    if ($dr['status'] !== 'pending') json_out(['success' => false, 'message' => 'Already processed'], 400);

    $pdo->beginTransaction();
    try {
        credit($pdo, (int)$dr['user_id'], (float)$dr['amount'], 'deposit', 'DEP-' . $dr['id'], 'Manual deposit approved', false);
        $pdo->prepare('UPDATE deposit_requests SET status="approved", admin_note=?, processed_at=NOW() WHERE id=?')->execute([$note, $id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        json_out(['success' => false, 'message' => $e->getMessage()], 500);
    }
    json_out(['success' => true, 'message' => 'Approved and wallet credited']);
}

if ($action === 'reject') {
    $id = (int)($input['id'] ?? $_POST['id'] ?? 0);
    $note = trim((string)($input['note'] ?? $_POST['note'] ?? $_POST['remarks'] ?? ''));
    $stmt = $pdo->prepare('SELECT * FROM deposit_requests WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $dr = $stmt->fetch();
    if (!$dr) json_out(['success' => false, 'message' => 'Not found'], 404);
    if ($dr['status'] !== 'pending') json_out(['success' => false, 'message' => 'Already processed'], 400);
    $pdo->prepare('UPDATE deposit_requests SET status="rejected", admin_note=?, processed_at=NOW() WHERE id=?')->execute([$note, $id]);
    json_out(['success' => true, 'message' => 'Rejected']);
}

json_out(['success' => false, 'message' => 'Unknown action'], 400);