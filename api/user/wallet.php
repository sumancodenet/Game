<?php
/**
 * api/user/wallet.php — Balance, deposits, withdrawals and ledger.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';

$userId = (int)($_SESSION['user_id'] ?? 0);

function wallet_limits(PDO $pdo): array
{
    return [
        'min_deposit' => (float)setting($pdo, 'min_deposit', 100),
        'max_deposit' => (float)setting($pdo, 'max_deposit', 100000),
        'min_withdraw' => (float)setting($pdo, 'min_withdraw', 100),
        'max_withdraw' => (float)setting($pdo, 'max_withdraw', 50000),
        'upi_id' => (string)setting($pdo, 'upi_id', 'luckyX@upi'),
        'merchant' => (string)setting($pdo, 'merchant_name', 'LuckyX Gaming'),
    ];
}

function wallet_totals(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT type, COALESCE(SUM(amount),0) AS total FROM transactions WHERE user_id = ? GROUP BY type');
    $stmt->execute([$userId]);
    $totals = ['deposit' => 0, 'withdraw' => 0, 'win' => 0, 'bet' => 0];
    foreach ($stmt->fetchAll() as $row) {
        if (array_key_exists($row['type'], $totals)) {
            $totals[$row['type']] = (float)$row['total'];
        }
    }
    return $totals;
}

function wallet_order(PDO $pdo, int $userId, string $orderId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE order_id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();
    return $order ?: null;
}

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'overview');

    if ($action === 'balance') {
        $userId = require_user();
        json_out(['success' => true, 'balance' => getBalance($pdo, $userId)]);
    }

    if ($action === 'overview') {
        $userId = require_user();
        $stmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 60');
        $stmt->execute([$userId]);
        $transactions = $stmt->fetchAll();
        foreach ($transactions as &$tx) {
            $tx['amount'] = (float)$tx['amount'];
            $tx['balance_after'] = (float)$tx['balance_after'];
        }
        unset($tx);

        json_out([
            'success' => true,
            'balance' => getBalance($pdo, $userId),
            'totals' => wallet_totals($pdo, $userId),
            'limits' => wallet_limits($pdo),
            'transactions' => $transactions,
        ]);
    }

    if ($action === 'history') {
        $userId = require_user();
        $stmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 200');
        $stmt->execute([$userId]);
        json_out(['success' => true, 'transactions' => $stmt->fetchAll()]);
    }

    if ($action === 'order-status') {
        $userId = require_user();
        $orderId = trim((string)($_GET['orderId'] ?? ''));
        if ($orderId === '') {
            json_out(['success' => false, 'message' => 'Order ID is required'], 422);
        }
        $result = wallet_check_order($pdo, $userId, $orderId);
        json_out($result);
    }

    json_out(['success' => false, 'message' => 'Unknown wallet action'], 400);
}

if ($method === 'POST') {
    $action = (string)($input['action'] ?? '');

    if ($action === 'deposit') {
        $userId = require_user();
        $amount = round((float)($input['amount'] ?? 0), 2);
        $limits = wallet_limits($pdo);

        if ($amount < $limits['min_deposit']) {
            json_out(['success' => false, 'message' => 'Minimum deposit is ' . number_format($limits['min_deposit'], 0)], 422);
        }
        if ($amount > $limits['max_deposit']) {
            json_out(['success' => false, 'message' => 'Maximum deposit is ' . number_format($limits['max_deposit'], 0)], 422);
        }

        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        if ($stmt->fetchColumn() !== 'active') {
            json_out(['success' => false, 'message' => 'Your account is not active'], 403);
        }

        $orderId = '';
        for ($attempt = 0; $attempt < 4; $attempt++) {
            $candidate = 'DEP-' . $userId . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $stmt = $pdo->prepare('SELECT id FROM payment_orders WHERE order_id = ?');
            $stmt->execute([$candidate]);
            if (!$stmt->fetch()) {
                $orderId = $candidate;
                break;
            }
        }
        if ($orderId === '') {
            json_out(['success' => false, 'message' => 'Could not create order. Try again.'], 500);
        }

        $stmt = $pdo->prepare('INSERT INTO payment_orders (user_id, order_id, amount, status, gateway) VALUES (?,?,?,?,?)');
        $stmt->execute([$userId, $orderId, $amount, 'pending', 'upi']);

        json_out([
            'success' => true,
            'message' => 'Order created',
            'orderId' => $orderId,
            'amount' => $amount,
            'currency' => 'INR',
            'payment' => [
                'upi_id' => $limits['upi_id'],
                'merchant' => $limits['merchant'],
                'note' => 'LuckyX wallet top-up ' . $orderId,
                'mode' => 'upi',
            ],
        ]);
    }

    if ($action === 'verify-payment') {
        $userId = require_user();
        $orderId = trim((string)($input['orderId'] ?? ''));
        $utr = trim((string)($input['utrNumber'] ?? ''));
        if ($orderId === '') {
            json_out(['success' => false, 'message' => 'Order ID is required'], 422);
        }
        if ($utr !== '' && !preg_match('/^[A-Za-z0-9]{6,30}$/', $utr)) {
            json_out(['success' => false, 'message' => 'Enter a valid UTR / reference number'], 422);
        }
        $order = wallet_order($pdo, $userId, $orderId);
        if (!$order) {
            json_out(['success' => false, 'message' => 'Order not found'], 404);
        }
        if (in_array($order['status'], ['success', 'failed'], true)) {
            json_out([
                'success' => true,
                'message' => $order['status'] === 'success' ? 'Payment already confirmed' : 'This order is closed',
                'status' => $order['status'],
            ]);
        }
        $stmt = $pdo->prepare('UPDATE payment_orders SET status = "initiated", transaction_id = COALESCE(NULLIF(?, ""), transaction_id), updated_at = NOW() WHERE id = ?');
        $stmt->execute([$utr, $order['id']]);

        json_out([
            'success' => true,
            'message' => 'Payment submitted. Confirming with gateway…',
            'status' => 'initiated',
            'orderId' => $orderId,
        ]);
    }

    if ($action === 'order-status') {
        $userId = require_user();
        $orderId = trim((string)($input['orderId'] ?? ''));
        if ($orderId === '') {
            json_out(['success' => false, 'message' => 'Order ID is required'], 422);
        }
        json_out(wallet_check_order($pdo, $userId, $orderId));
    }

    if ($action === 'withdraw') {
        $userId = require_user();
        $amount = round((float)($input['amount'] ?? 0), 2);
        $details = trim((string)($input['details'] ?? ''));
        $method = strtolower(trim((string)($input['paymentMethod'] ?? 'upi')));
        $method = in_array($method, ['upi', 'bank'], true) ? $method : 'upi';
        $limits = wallet_limits($pdo);

        if ($amount < $limits['min_withdraw']) {
            json_out(['success' => false, 'message' => 'Minimum withdrawal is ' . number_format($limits['min_withdraw'], 0)], 422);
        }
        if ($amount > $limits['max_withdraw']) {
            json_out(['success' => false, 'message' => 'Maximum withdrawal is ' . number_format($limits['max_withdraw'], 0)], 422);
        }
        if (strlen($details) < 4 || strlen($details) > 200) {
            json_out(['success' => false, 'message' => 'Enter valid payout details'], 422);
        }

        $orderId = 'WD-' . $userId . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $startedHere = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedHere = true;
            }

            $wallet = debit($pdo, $userId, $amount, 'withdraw', $orderId, 'Withdrawal request', false);

            $storeDetails = ($method === 'upi' ? 'UPI · ' : 'Bank · ') . $details;
            $stmt = $pdo->prepare('INSERT INTO withdraw_requests (user_id, amount, status, details) VALUES (?,?,?,?)');
            $stmt->execute([$userId, $amount, 'pending', $storeDetails]);
            $requestId = (int)$pdo->lastInsertId();

            if ($startedHere) {
                $pdo->commit();
            }

            json_out([
                'success' => true,
                'message' => 'Withdrawal requested. We will review it within 24 hours.',
                'requestId' => $requestId,
                'orderId' => $orderId,
                'balance' => $wallet['balance'],
            ]);
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            json_out(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    json_out(['success' => false, 'message' => 'Unknown wallet action'], 400);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);

/**
 * Verify an order and auto-confirm mock/UPI payments after a short grace period.
 * Runs under a row lock so concurrent polls cannot credit twice.
 */
function wallet_check_order(PDO $pdo, int $userId, string $orderId): array
{
    $startedHere = false;
    try {
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE order_id = ? AND user_id = ? FOR UPDATE');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        if (!$order) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Order not found', 'status' => 'not_found'];
        }

        $status = (string)$order['status'];
        $amount = (float)$order['amount'];

        if ($status === 'initiated') {
            $updated = strtotime((string)($order['updated_at'] ?: $order['created_at']));
            if ($updated !== false && (time() - $updated) >= 10) {
                $stmt = $pdo->prepare('UPDATE payment_orders SET status = "success", raw_response = ?, updated_at = NOW() WHERE id = ? AND status = "initiated"');
                $stmt->execute([json_encode(['auto_confirmed_at' => date('c'), 'gateway' => 'mock']), $order['id']]);
                if ($stmt->rowCount() > 0) {
                    credit($pdo, $userId, $amount, 'deposit', $orderId, 'Deposit via UPI', false);
                    $status = 'success';
                } else {
                    $stmt = $pdo->prepare('SELECT status FROM payment_orders WHERE id = ?');
                    $stmt->execute([$order['id']]);
                    $status = (string)$stmt->fetchColumn();
                }
            }
        }

        if ($startedHere) {
            $pdo->commit();
        }

        return [
            'success' => true,
            'status' => $status,
            'orderId' => $orderId,
            'amount' => $amount,
        ];
    } catch (Throwable $e) {
        if ($startedHere && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[wallet_check_order] ' . $e->getMessage());
        return ['success' => false, 'message' => 'Could not check order status'];
    }
}
