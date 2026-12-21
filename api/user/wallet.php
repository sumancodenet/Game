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

/**
 * Withdrawal schedule and charge, configured by the admin.
 * Window times are "HH:MM" in IST; empty (or start == end) means 24/7.
 */
function wallet_withdraw_config(PDO $pdo): array
{
    $start = trim((string)setting($pdo, 'withdraw_window_start', ''));
    $end = trim((string)setting($pdo, 'withdraw_window_end', ''));
    $feePercent = max(0, min(20, (float)setting($pdo, 'withdraw_fee_percent', 0)));

    $toMinutes = static function (string $hhmm): ?int {
        if (!preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $hhmm, $m)) {
            return null;
        }
        return ((int)$m[1]) * 60 + (int)$m[2];
    };

    $startMin = $toMinutes($start);
    $endMin = $toMinutes($end);
    $configured = $startMin !== null && $endMin !== null && $startMin !== $endMin;

    $nowMin = (int)date('G') * 60 + (int)date('i');
    $nowSec = (int)date('s');
    $open = true;
    $nextOpenIn = 0;
    $closesIn = 0;

    if ($configured) {
        if ($startMin < $endMin) {
            $open = $nowMin >= $startMin && $nowMin < $endMin;
            $closesIn = $open ? ($endMin - $nowMin) * 60 - $nowSec : 0;
        } else {
            // Overnight window, e.g. 22:00 – 02:00.
            $open = $nowMin >= $startMin || $nowMin < $endMin;
            $closesIn = $open ? ((($endMin - $nowMin) + 1440) % 1440) * 60 - $nowSec : 0;
        }
        if (!$open) {
            $nextOpenMin = $nowMin < $startMin ? $startMin : $startMin + 1440;
            $nextOpenIn = ($nextOpenMin - $nowMin) * 60 - $nowSec;
        }
    }

    $fmt = static function (?int $minutes): string {
        return $minutes === null ? '' : date('g:i A', mktime(0, $minutes, 0));
    };

    return [
        'open' => $open,
        'configured' => $configured,
        'window_start' => $start,
        'window_end' => $end,
        'window_label' => $configured ? $fmt($startMin) . ' – ' . $fmt($endMin) : '',
        'fee_percent' => $feePercent,
        'next_open_in' => max(0, $nextOpenIn),
        'closes_in' => max(0, $closesIn),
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
        $stmt = $pdo->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 5');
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
            'withdraw' => wallet_withdraw_config($pdo),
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
        $stmt = $pdo->prepare('SELECT status FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        if ($stmt->fetchColumn() !== 'active') {
            json_out(['success' => false, 'message' => 'Your account is not active. Contact support.'], 403);
        }

        // Withdrawals are only accepted inside the admin's time window.
        $withdrawConfig = wallet_withdraw_config($pdo);
        if (!$withdrawConfig['open']) {
            json_out([
                'success' => false,
                'message' => 'Bank server is down. Withdrawals are open ' . $withdrawConfig['window_label'] . ' only. Please try again later.',
                'withdraw' => $withdrawConfig,
            ], 403);
        }

        $amount = round((float)($input['amount'] ?? 0), 2);
        $method = strtolower(trim((string)($input['paymentMethod'] ?? 'upi')));
        $method = in_array($method, ['upi', 'bank'], true) ? $method : 'upi';
        $limits = wallet_limits($pdo);

        if ($amount < $limits['min_withdraw']) {
            json_out(['success' => false, 'message' => 'Minimum withdrawal is ' . number_format($limits['min_withdraw'], 0)], 422);
        }
        if ($amount > $limits['max_withdraw']) {
            json_out(['success' => false, 'message' => 'Maximum withdrawal is ' . number_format($limits['max_withdraw'], 0)], 422);
        }

        // Admin charge: percentage of the requested amount, paid out as net.
        $fee = round($amount * $withdrawConfig['fee_percent'] / 100, 2);
        $netAmount = round($amount - $fee, 2);
        if ($netAmount <= 0) {
            json_out(['success' => false, 'message' => 'Withdrawal amount is too small after the charge'], 422);
        }

        if ($method === 'upi') {
            $upi = trim((string)($input['details'] ?? ''));
            if (strlen($upi) < 4 || strlen($upi) > 120) {
                json_out(['success' => false, 'message' => 'Enter a valid UPI ID'], 422);
            }
            $storeDetails = 'UPI · ' . $upi;
        } else {
            $bank = is_array($input['bank'] ?? null) ? $input['bank'] : [];
            $holder = trim((string)($bank['holder'] ?? ''));
            $bankName = trim((string)($bank['bankName'] ?? ''));
            $accountNumber = preg_replace('/\s+/', '', (string)($bank['accountNumber'] ?? ''));
            $ifsc = strtoupper(trim((string)($bank['ifsc'] ?? '')));
            if (strlen($holder) < 2 || strlen($holder) > 60 || strlen($bankName) < 2 || strlen($bankName) > 60) {
                json_out(['success' => false, 'message' => 'Enter the account holder name and bank name'], 422);
            }
            if (!preg_match('/^\d{6,20}$/', (string)$accountNumber)) {
                json_out(['success' => false, 'message' => 'Enter a valid bank account number'], 422);
            }
            if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
                json_out(['success' => false, 'message' => 'Enter a valid IFSC code (e.g. SBIN0001234)'], 422);
            }
            $storeDetails = 'Bank · Holder: ' . $holder . ' · Bank: ' . $bankName . ' · A/C: ' . $accountNumber . ' · IFSC: ' . $ifsc;
        }
        if ($fee > 0) {
            $feeLabel = rtrim(rtrim(number_format($withdrawConfig['fee_percent'], 2, '.', ''), '0'), '.');
            $storeDetails .= ' · Charge ' . $feeLabel . '% ₹' . number_format($fee, 2, '.', '')
                . ' · Net ₹' . number_format($netAmount, 2, '.', '');
        }

        $orderId = 'WD-' . $userId . '-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $startedHere = false;
        try {
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedHere = true;
            }

            $wallet = debit($pdo, $userId, $amount, 'withdraw', $orderId, 'Withdrawal request', false);

            $stmt = $pdo->prepare('INSERT INTO withdraw_requests (user_id, amount, status, details) VALUES (?,?,?,?)');
            $stmt->execute([$userId, $amount, 'pending', $storeDetails]);
            $requestId = (int)$pdo->lastInsertId();

            if ($startedHere) {
                $pdo->commit();
            }

            json_out([
                'success' => true,
                'message' => $fee > 0
                    ? 'Withdrawal requested. You will receive ₹' . number_format($netAmount, 2) . ' after review (charge ₹' . number_format($fee, 2) . ').'
                    : 'Withdrawal requested. We will review it within 24 hours.',
                'requestId' => $requestId,
                'orderId' => $orderId,
                'balance' => $wallet['balance'],
                'fee' => $fee,
                'netAmount' => $netAmount,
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
 * Return the current status of a payment order. Deposits are only credited by
 * a verified gateway webhook or an admin approval — never from here.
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

        // NOTE: an order is never auto-confirmed here. A deposit becomes
        // "success" only through a verified gateway webhook or an explicit
        // admin approval (see api/webhook.php and api/admin/payments.php).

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
