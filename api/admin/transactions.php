<?php
/**
 * api/admin/transactions.php — Platform-wide wallet ledger.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

require_admin();

if ($method !== 'GET') {
    json_out(['success' => false, 'message' => 'Method not allowed'], 405);
}

$q = trim((string)($_GET['q'] ?? ''));
$type = (string)($_GET['type'] ?? 'all');
$validTypes = ['deposit', 'withdraw', 'bet', 'win', 'refund', 'bonus', 'adjust'];
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = min(100, max(10, (int)($_GET['limit'] ?? 40)));
$offset = ($page - 1) * $pageSize;

$where = ['1=1'];
$params = [];
if (in_array($type, $validTypes, true)) {
    $where[] = 't.type = ?';
    $params[] = $type;
}
if ($q !== '') {
    $where[] = '(u.username LIKE ? OR t.ref_id LIKE ? OR t.note LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare('SELECT COUNT(*) FROM transactions t JOIN users u ON u.id = t.user_id WHERE ' . $whereSql);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    'SELECT t.*, u.username FROM transactions t JOIN users u ON u.id = t.user_id
     WHERE ' . $whereSql . '
     ORDER BY t.id DESC LIMIT ' . $pageSize . ' OFFSET ' . $offset
);
$stmt->execute($params);
$transactions = $stmt->fetchAll();
foreach ($transactions as &$tx) {
    $tx['amount'] = (float)$tx['amount'];
    $tx['balance_after'] = (float)$tx['balance_after'];
}
unset($tx);

$summary = ['credit' => 0, 'debit' => 0, 'today_credit' => 0, 'today_debit' => 0];
$creditTypes = ['deposit', 'win', 'refund', 'bonus'];
try {
    $stmt = $pdo->query('SELECT type, COALESCE(SUM(amount),0) AS total, COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN amount ELSE 0 END),0) AS today FROM transactions GROUP BY type');
    foreach ($stmt->fetchAll() as $row) {
        $isCredit = in_array($row['type'], $creditTypes, true);
        if ($isCredit) {
            $summary['credit'] += (float)$row['total'];
            $summary['today_credit'] += (float)$row['today'];
        } else {
            $summary['debit'] += (float)$row['total'];
            $summary['today_debit'] += (float)$row['today'];
        }
    }
} catch (Throwable $e) {
    error_log('[admin transactions] ' . $e->getMessage());
}

json_out([
    'success' => true,
    'transactions' => $transactions,
    'summary' => $summary,
    'total' => $total,
    'page' => $page,
    'pages' => max(1, (int)ceil($total / $pageSize)),
]);
