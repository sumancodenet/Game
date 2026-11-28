<?php
// api/webhook.php — EasyPay webhook/callback
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../services/wallet.php';

function verifyCallback($payload, $secretKey) {
    $sig = $payload['signature'] ?? '';
    $fields = explode(',', $payload['signature_fields'] ?? '');
    $str = '';
    foreach ($fields as $k) {
        $str .= $k . '=' . ($payload[$k] ?? '') . '&';
    }
    $str = rtrim($str, '&');
    $expected = hash_hmac('sha256', $str, $secretKey);
    return hash_equals($expected, $sig);
}

if ($method === 'POST' && $section === 'webhook' && $resource === 'easypay') {
    $payload = $input;
    error_log('[easypay webhook] payload=' . json_encode($payload));
    $secret = $_ENV['EASYPAY_SECRET_KEY'] ?? '';
    $event = strtolower($payload['event'] ?? $payload['type'] ?? $payload['eventType'] ?? '');
    $status = strtolower($payload['status'] ?? $payload['paymentStatus'] ?? $payload['payment_status'] ?? '');
    $transactionType = strtolower($payload['transactionType'] ?? $payload['transaction_type'] ?? 'payin');
    $orderId = $payload['orderId'] ?? $payload['order_id'] ?? $payload['merchantOrderId'] ?? null;
    $transactionId = $payload['transactionId'] ?? $payload['transaction_id'] ?? null;

    if (!$orderId) {
        http_response_code(400);
        echo 'orderId required';
        exit;
    }

    $isSuccess = in_array($status, ['success','completed','paid','approved','captured','settled']);
    $isFailed = in_array($status, ['failed','rejected','cancelled','canceled','expired']);
    $isSubmitted = strpos($event, 'submitted') !== false || in_array($status, ['submitted','initiated','pending']);

    if ($isSubmitted && !$isSuccess && !$isFailed) {
        $stmt = $pdo->prepare('UPDATE payment_orders SET status = IF(status = "success", status, "initiated"), transaction_id = COALESCE(?, transaction_id) WHERE order_id = ?');
        $stmt->execute([$transactionId, $orderId]);
        http_response_code(200);
        exit;
    }

    if ($secret) {
        if (!verifyCallback($payload, $secret)) {
            http_response_code(401);
            echo 'bad signature';
            exit;
        }
    }

    $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE order_id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        http_response_code(200);
        exit;
    }

    if ($isSuccess) {
        if ($order['status'] === 'success') {
            http_response_code(200);
            exit;
        }
        $stmt = $pdo->prepare('UPDATE payment_orders SET status = "success", transaction_id = COALESCE(?, transaction_id) WHERE id = ?');
        $stmt->execute([$transactionId, $order['id']]);
        if ($transactionType !== 'payout') {
            try {
                credit($pdo, (int)$order['user_id'], (float)$order['amount'], 'deposit', $orderId, 'Deposit via EasyPay');
            } catch (Exception $e) {
                error_log('[webhook] credit failed: ' . $e->getMessage());
            }
        }
        http_response_code(200);
        exit;
    } elseif ($isFailed) {
        $stmt = $pdo->prepare('UPDATE payment_orders SET status = "failed", transaction_id = COALESCE(?, transaction_id) WHERE id = ?');
        $stmt->execute([$transactionId, $order['id']]);
        http_response_code(200);
        exit;
    } else {
        http_response_code(200);
        exit;
    }
}