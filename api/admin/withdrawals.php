<?php
/**
 * api/admin/withdrawals.php — Review and process player withdrawals.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$adminId = require_admin();

if ($method === 'GET') {
    $status = (string)($_GET['status'] ?? 'all');
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = min(100, max(10, (int)($_GET['limit'] ?? 30)));
    $offset = ($page - 1) * $pageSize;

    $where = ['1=1'];
    $params = [];
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $where[] = 'w.status = ?';
        $params[] = $status;
    }
    $whereSql = implode(' AND ', $where);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM withdraw_requests w WHERE ' . $whereSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT w.*, u.username, u.balance FROM withdraw_requests w JOIN users u ON u.id = w.user_id
         WHERE ' . $whereSql . '
         ORDER BY FIELD(w.status, "pending", "approved", "rejected"), w.id DESC
         LIMIT ' . $pageSize . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $withdrawals = $stmt->fetchAll();
    foreach ($withdrawals as &$w) {
        $w['amount'] = (float)$w['amount'];
        $w['balance'] = (float)$w['balance'];
    }
    unset($w);

    $summary = [
        'pending' => (int)$pdo->query('SELECT COUNT(*) FROM withdraw_requests WHERE status = "pending"')->fetchColumn(),
        'pending_amount' => (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM withdraw_requests WHERE status = "pending"')->fetchColumn(),
        'approved' => (int)$pdo->query('SELECT COUNT(*) FROM withdraw_requests WHERE status = "approved"')->fetchColumn(),
        'approved_amount' => (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM withdraw_requests WHERE status = "approved"')->fetchColumn(),
        'rejected' => (int)$pdo->query('SELECT COUNT(*) FROM withdraw_requests WHERE status = "rejected"')->fetchColumn(),
    ];

    json_out([
        'success' => true,
        'withdrawals' => $withdrawals,
        'summary' => $summary,
        'total' => $total,
        'page' => $page,
        'pages' => max(1, (int)ceil($total / $pageSize)),
    ]);
}

if ($method === 'PUT' || $method === 'POST') {
    $id = (int)($input['id'] ?? 0);
    $status = (string)($input['status'] ?? '');
    $adminNote = trim((string)($input['adminNote'] ?? ''));
    if ($id <= 0 || !in_array($status, ['approved', 'rejected'], true)) {
        json_out(['success' => false, 'message' => 'Request and a valid status are required'], 422);
    }

    $startedHere = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        $stmt = $pdo->prepare('SELECT * FROM withdraw_requests WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $request = $stmt->fetch();
        if (!$request) {
            throw new RuntimeException('Withdrawal request not found');
        }
        if ($request['status'] !== 'pending') {
            throw new RuntimeException('This request has already been processed');
        }

        if ($status === 'rejected') {
            credit(
                $pdo,
                (int)$request['user_id'],
                (float)$request['amount'],
                'refund',
                'wd:' . $id,
                'Withdrawal rejected — refund',
                false
            );
        }

        $stmt = $pdo->prepare('UPDATE withdraw_requests SET status = ?, admin_note = ?, processed_at = NOW() WHERE id = ? AND status = "pending"');
        $stmt->execute([$status, $adminNote !== '' ? $adminNote : null, $id]);
        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('This request has already been processed');
        }

        if ($startedHere) {
            $pdo->commit();
        }

        log_admin(
            $pdo,
            'withdrawal_' . $status,
            'Withdrawal #' . $id . ' ' . $status . ' — ₹' . number_format((float)$request['amount'], 2) . ($adminNote !== '' ? ' — ' . $adminNote : ''),
            (int)$request['user_id']
        );

        json_out([
            'success' => true,
            'message' => $status === 'approved' ? 'Withdrawal approved' : 'Withdrawal rejected and refunded',
        ]);
    } catch (Throwable $e) {
        if ($startedHere && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_out(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
