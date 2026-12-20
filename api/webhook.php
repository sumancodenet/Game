<?php
/**
 * api/webhook.php — UPI / EasyPay callback handler.
 * Authenticated by HMAC signature when EASYPAY_SECRET_KEY is configured.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../services/wallet.php';

if (!function_exists('webhook_verify')) {
    function webhook_verify(array $payload, string $secret): bool
    {
        $signature = (string)($payload['signature'] ?? '');
        if ($signature === '') {
            return false;
        }
        $fields = array_filter(explode(',', (string)($payload['signature_fields'] ?? '')));
        if (!$fields) {
            $fields = ['orderId', 'transactionId', 'status', 'amount'];
        }
        $parts = [];
        foreach ($fields as $field) {
            $field = trim($field);
            $parts[] = $field . '=' . (string)($payload[$field] ?? '');
        }
        $expected = hash_hmac('sha256', implode('&', $parts), $secret);
        return hash_equals($expected, $signature);
    }
}

if ($method !== 'POST' || $section !== 'webhook' || $resource !== 'easypay') {
    http_response_code(404);
    echo 'not found';
    exit;
}

$payload = is_array($input) ? $input : [];
$secret = (string)($_ENV['EASYPAY_SECRET_KEY'] ?? getenv('EASYPAY_SECRET_KEY') ?: '');
if ($secret === '') {
    // Without a shared secret the payload cannot be authenticated, so the
    // webhook must not be trusted. Configure EASYPAY_SECRET_KEY to enable it.
    http_response_code(503);
    echo 'webhook not configured';
    exit;
}
if (!webhook_verify($payload, $secret)) {
    http_response_code(401);
    echo 'bad signature';
    exit;
}

$event = strtolower((string)($payload['event'] ?? $payload['type'] ?? $payload['eventType'] ?? ''));
$status = strtolower((string)($payload['status'] ?? $payload['paymentStatus'] ?? $payload['payment_status'] ?? ''));
$transactionType = strtolower((string)($payload['transactionType'] ?? $payload['transaction_type'] ?? 'payin'));
$orderId = (string)($payload['orderId'] ?? $payload['order_id'] ?? $payload['merchantOrderId'] ?? '');
$transactionId = (string)($payload['transactionId'] ?? $payload['transaction_id'] ?? '');

if ($orderId === '') {
    http_response_code(400);
    echo 'orderId required';
    exit;
}

$isSuccess = in_array($status, ['success', 'completed', 'paid', 'approved', 'captured', 'settled'], true);
$isFailed = in_array($status, ['failed', 'rejected', 'cancelled', 'canceled', 'expired'], true);
$isSubmitted = strpos($event, 'submitted') !== false || in_array($status, ['submitted', 'initiated', 'pending'], true);

error_log('[easypay webhook] ' . json_encode(['order' => $orderId, 'status' => $status, 'event' => $event, 'type' => $transactionType]));

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM payment_orders WHERE order_id = ? FOR UPDATE');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) {
        $pdo->commit();
        http_response_code(200);
        echo 'ignored';
        exit;
    }

    if ($isSuccess) {
        // Never credit more than the order actually asked for: the signed
        // payload amount must match the stored order amount.
        $payloadAmount = $payload['amount'] ?? null;
        if (is_numeric($payloadAmount) && abs((float)$payloadAmount - (float)$order['amount']) > 0.01) {
            $pdo->rollBack();
            error_log('[easypay webhook] amount mismatch for ' . $orderId . ': payload=' . $payloadAmount . ' order=' . $order['amount']);
            http_response_code(400);
            echo 'amount mismatch';
            exit;
        }
        if ($order['status'] !== 'success') {
            $stmt = $pdo->prepare('UPDATE payment_orders SET status = "success", transaction_id = COALESCE(NULLIF(?, ""), transaction_id), raw_response = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$transactionId, json_encode($payload), $order['id']]);
            if ($transactionType !== 'payout') {
                credit($pdo, (int)$order['user_id'], (float)$order['amount'], 'deposit', $orderId, 'Deposit via UPI', false);
            }
        }
        $pdo->commit();
        http_response_code(200);
        echo 'ok';
        exit;
    }

    if ($isFailed) {
        if ($order['status'] !== 'success') {
            $stmt = $pdo->prepare('UPDATE payment_orders SET status = "failed", transaction_id = COALESCE(NULLIF(?, ""), transaction_id), raw_response = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$transactionId, json_encode($payload), $order['id']]);
        }
        $pdo->commit();
        http_response_code(200);
        echo 'ok';
        exit;
    }

    if ($isSubmitted && $order['status'] === 'pending') {
        $stmt = $pdo->prepare('UPDATE payment_orders SET status = "initiated", transaction_id = COALESCE(NULLIF(?, ""), transaction_id), raw_response = ?, updated_at = NOW() WHERE id = ?');
        $stmt->execute([$transactionId, json_encode($payload), $order['id']]);
    }

    $pdo->commit();
    http_response_code(200);
    echo 'ok';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[easypay webhook] ' . $e->getMessage());
    http_response_code(500);
    echo 'error';
}
