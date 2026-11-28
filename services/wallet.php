<?php
// services/wallet.php — Atomic credit/debit with row locking (PDO)

require_once __DIR__ . '/../config/db.php';

if (!function_exists('getBalance')) {
    function getBalance(PDO $pdo, int $userId): float
    {
        $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new Exception('User not found');
        }
        return (float)$row['balance'];
    }
}

if (!function_exists('runTx')) {
    /**
     * @param bool $manageTransaction When false, the caller owns the transaction.
     */
    function runTx(
        PDO $pdo,
        int $userId,
        float $amount,
        string $type,
        ?string $refId,
        ?string $note,
        string $mode,
        bool $manageTransaction = true
    ): array {
        if ($amount <= 0) {
            throw new Exception('Amount must be greater than zero');
        }

        $startedHere = false;
        if ($manageTransaction && !$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedHere = true;
        }

        try {
            $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([$userId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new Exception('User not found');
            }

            $bal = (float)$row['balance'];
            if ($mode === 'debit' && $bal < $amount) {
                throw new Exception('Insufficient balance');
            }

            $newBal = $mode === 'credit' ? $bal + $amount : $bal - $amount;
            $stmt = $pdo->prepare('UPDATE users SET balance = ? WHERE id = ?');
            $stmt->execute([$newBal, $userId]);

            $stmt = $pdo->prepare('INSERT INTO transactions (user_id, type, amount, balance_after, ref_id, note) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$userId, $type, $amount, $newBal, $refId ?: null, $note ?: null]);
            $txId = (int)$pdo->lastInsertId();

            if ($startedHere) {
                $pdo->commit();
            }

            return ['balance' => $newBal, 'transactionId' => $txId];
        } catch (Throwable $e) {
            if ($startedHere && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}

if (!function_exists('credit')) {
    function credit(PDO $pdo, int $userId, float $amount, string $type, ?string $refId = null, ?string $note = null, bool $manageTransaction = true): array
    {
        return runTx($pdo, $userId, $amount, $type, $refId, $note, 'credit', $manageTransaction);
    }
}

if (!function_exists('debit')) {
    function debit(PDO $pdo, int $userId, float $amount, string $type, ?string $refId = null, ?string $note = null, bool $manageTransaction = true): array
    {
        return runTx($pdo, $userId, $amount, $type, $refId, $note, 'debit', $manageTransaction);
    }
}
