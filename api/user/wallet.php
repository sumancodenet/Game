<?php
// api/user/wallet.php — Balance, deposit, withdraw, order-status, history
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/wallet.php';

function requireUser() {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No token provided']);
        exit;
    }
}

$userId = (int)($_SESSION['user_id'] ?? 0);

if ($method === 'POST' && $resource === 'wallet') {
    $action = $input['action'] ?? '';

    if ($action === 'deposit') {
        requireUser();
        $amount = (float)($input['amount'] ?? 0);
        if (!$amount || $amount < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid amount']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT id, username, email, phone FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $dbUser = $stmt->fetch();
        if (!$dbUser) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Session invalid. Please log in again.']);
            exit;
        }
        $orderId = 'DEP-' . $dbUser['id'] . '-' . time();
        // Insert pending payment order
        $stmt = $pdo->prepare('INSERT INTO payment_orders (user_id, order_id, transaction_id, amount, status) VALUES (?,?,?,?,?)');
        $stmt->execute([$dbUser['id'], $orderId, null, $amount, 'pending']);
        echo json_encode([
            'success' => true,
            'orderId' => $orderId,
            'amount' => $amount,
            'currency' => 'INR',
            'transactionType' => 'payin',
            'baseUrl' => $_ENV['EASYPAY_BASE_URL'] ?? 'https://easypay-sigma-two.vercel.app',
            'message' => 'Order created. Complete payment via EasyPay.'
        ]);
        exit;
    }

    if ($action === 'verify-payment') {
        requireUser();
        $orderId = $input['orderId'] ?? '';
        $utrNumber = $input['utrNumber'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE order_id = ? AND user_id = ?');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE payment_orders SET status = "initiated", transaction_id = COALESCE(?, transaction_id) WHERE id = ?');
        $stmt->execute([$utrNumber ?: null, $order['id']]);
        echo json_encode(['success' => true, 'message' => 'Payment submitted, awaiting approval']);
        exit;
    }

    if ($action === 'order-status') {
        requireUser();
        $orderId = $input['orderId'] ?? '';
        $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE order_id = ? AND user_id = ?');
        $stmt->execute([$orderId, $userId]);
        $order = $stmt->fetch();
        if (!$order) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            exit;
        }
        $status = $order['status'];
        // Dev/mock fallback: if initiated older than 10s, treat as success
        if ($order['status'] === 'initiated') {
            $created = strtotime($order['created_at']);
            if (time() - $created > 10) {
                $status = 'success';
            }
        }
        if (in_array($status, ['success', 'completed', 'paid', 'approved']) && $order['status'] !== 'success') {
            $stmt = $pdo->prepare('UPDATE payment_orders SET status = "success" WHERE id = ?');
            $stmt->execute([$order['id']]);
            try {
                credit($pdo, $userId, (float)$order['amount'], 'deposit', $orderId, 'Deposit via EasyPay');
            } catch (Exception $e) {
                error_log('[order-status] credit failed: ' . $e->getMessage());
            }
        }
        echo json_encode(['success' => true, 'status' => $status, 'order' => $order]);
        exit;
    }

    if ($action === 'withdraw') {
        requireUser();
        $amount = (float)($input['amount'] ?? 0);
        $details = $input['details'] ?? '';
        $paymentMethod = strtolower($input['paymentMethod'] ?? 'upi');
        if (!$amount || $amount < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid amount']);
            exit;
        }
        try {
            $bal = getBalance($pdo, $userId);
            if ($bal < $amount) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Insufficient balance']);
                exit;
            }
            $orderId = 'WD-' . $userId . '-' . time();
            $stmt = $pdo->prepare('INSERT INTO payment_orders (user_id, order_id, transaction_id, amount, status) VALUES (?,?,?,?,?)');
            $stmt->execute([$userId, $orderId, null, $amount, 'pending']);
            debit($pdo, $userId, $amount, 'withdraw', $orderId, 'Withdraw request');
            $stmt = $pdo->prepare('INSERT INTO withdraw_requests (user_id, amount, details) VALUES (?,?,?)');
            $stmt->execute([$userId, $amount, $details]);
            $withdrawId = (int)$pdo->lastInsertId();
            echo json_encode([
                'success' => true,
                'message' => 'Withdrawal requested',
                'requestId' => $withdrawId,
                'orderId' => $orderId
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}

if ($method === 'GET' && $resource === 'wallet') {
    $action = $_GET['action'] ?? '';
    if ($action === 'balance') {
        requireUser();
        try {
            $bal = getBalance($pdo, $userId);
            echo json_encode(['success' => true, 'balance' => $bal]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
    if ($action === 'history') {
        requireUser();
        $stmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 100');
        $stmt->execute([$userId]);
        echo json_encode(['success' => true, 'transactions' => $stmt->fetchAll()]);
        exit;
    }
}