<?php
/**
 * api/admin/payments.php — Deposit orders and manual confirmation.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$adminId = require_admin();

if ($method === 'GET') {
    $status = (string)($_GET['status'] ?? 'all');
    $q = trim((string)($_GET['q'] ?? ''));
    $page = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = min(100, max(10, (int)($_GET['limit'] ?? 30)));
    $offset = ($page - 1) * $pageSize;

    $where = ['1=1'];
    $params = [];
    if (in_array($status, ['pending', 'initiated', 'success', 'failed'], true)) {
        $where[] = 'po.status = ?';
        $params[] = $status;
    }
    if ($q !== '') {
        $where[] = '(po.order_id LIKE ? OR po.transaction_id LIKE ? OR u.username LIKE ?)';
        $like = '%' . $q . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
    $whereSql = implode(' AND ', $where);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM payment_orders po JOIN users u ON u.id = po.user_id WHERE ' . $whereSql);
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT po.*, u.username FROM payment_orders po JOIN users u ON u.id = po.user_id
         WHERE ' . $whereSql . '
         ORDER BY po.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset
    );
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
    foreach ($payments as &$payment) {
        $payment['amount'] = (float)$payment['amount'];
    }
    unset($payment);

    $summary = [
        'success_count' => (int)$pdo->query('SELECT COUNT(*) FROM payment_orders WHERE status = "success"')->fetchColumn(),
        'success_amount' => (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM payment_orders WHERE status = "success"')->fetchColumn(),
        'pending_count' => (int)$pdo->query('SELECT COUNT(*) FROM payment_orders WHERE status IN ("pending","initiated")')->fetchColumn(),
        'failed_count' => (int)$pdo->query('SELECT COUNT(*) FROM payment_orders WHERE status = "failed"')->fetchColumn(),
        'today_amount' => (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM payment_orders WHERE status = "success" AND DATE(updated_at) = CURDATE()')->fetchColumn(),
    ];

    json_out([
        'success' => true,
        'payments' => $payments,
        'summary' => $summary,
        'total' => $total,
        'page' => $page,
        'pages' => max(1, (int)ceil($total / $pageSize)),
    ]);
}

if ($method === 'PUT' || $method === 'POST') {
    $id = (int)($input['id'] ?? 0);
    $action = (string)($input['action'] ?? '');
    if ($id <= 0 || !in_array($action, ['approve', 'reject'], true)) {
        json_out(['success' => false, 'message' => 'Order and a valid action are required'], 422);
    }

    $startedHere = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new RuntimeException('Payment order not found');
        }

        if ($action === 'approve') {
            if ($order['status'] === 'success') {
                if ($startedHere) {
                    $pdo->commit();
                }
                json_out(['success' => true, 'message' => 'Order is already marked successful']);
            }
            $stmt = $pdo->prepare('UPDATE payment_orders SET status = "success", updated_at = NOW(), raw_response = ? WHERE id = ?');
            $stmt->execute([json_encode(['manual_approval' => date('c'), 'admin_id' => $adminId]), $id]);
            credit($pdo, (int)$order['user_id'], (float)$order['amount'], 'deposit', (string)$order['order_id'], 'Deposit manually approved', false);
            if ($startedHere) {
                $pdo->commit();
            }
            log_admin($pdo, 'payment_approve', 'Approved order ' . $order['order_id'] . ' — ₹' . number_format((float)$order['amount'], 2), (int)$order['user_id']);
            json_out(['success' => true, 'message' => 'Deposit approved and wallet credited']);
        }

        if ($order['status'] === 'success') {
            throw new RuntimeException('A successful deposit cannot be rejected');
        }
        $pdo->prepare('UPDATE payment_orders SET status = "failed", updated_at = NOW(), raw_response = ? WHERE id = ?')
            ->execute([json_encode(['manual_rejection' => date('c'), 'admin_id' => $adminId]), $id]);
        if ($startedHere) {
            $pdo->commit();
        }
        log_admin($pdo, 'payment_reject', 'Rejected order ' . $order['order_id'], (int)$order['user_id']);
        json_out(['success' => true, 'message' => 'Deposit order rejected']);
    } catch (Throwable $e) {
        if ($startedHere && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_out(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
