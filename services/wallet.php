<?php
// services/wallet.php — Credit/debit with transaction locking (PDO)

require_once __DIR__ . '/../config/db.php';

function getBalance($pdo, $userId) {
    $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new Exception('User not found');
    }
    return (float)$row['balance'];
}

function runTx($pdo, $userId, $amount, $type, $refId, $note, $mode) {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) {
            $pdo->rollBack();
            throw new Exception('User not found');
        }
        $bal = (float)$row['balance'];
        if ($mode === 'debit' && $bal < $amount) {
            $pdo->rollBack();
            throw new Exception('Insufficient balance');
        }
        $newBal = $mode === 'credit' ? $bal + $amount : $bal - $amount;
        $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
        $stmt->execute([$newBal, $userId]);
        $stmt = $pdo->prepare('INSERT INTO transactions (user_id, type, amount, balance_after, ref_id, note) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$userId, $type, $amount, $newBal, $refId ?: null, $note ?: null]);
        $txId = $pdo->lastInsertId();
        $pdo->commit();
        return ['balance' => $newBal, 'transactionId' => $txId];
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function credit($pdo, $userId, $amount, $type, $refId, $note) {
    return runTx($pdo, $userId, $amount, $type, $refId, $note, 'credit');
}

function debit($pdo, $userId, $amount, $type, $refId, $note) {
    return runTx($pdo, $userId, $amount, $type, $refId, $note, 'debit');
}