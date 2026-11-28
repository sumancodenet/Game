<?php
// admin\transactions.php — All transactions
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Transactions — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Transactions</h1>
    <a href="/Game/admin/dashboard.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">← Back</a>
  </div>
  <div class="stat-card">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>User</th><th>Type</th><th>Amount</th><th>Balance After</th><th>Date</th></tr>
      </thead>
      <tbody id="txn-table-body">
        <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">Loading...</td></tr>
      </tbody>
    </table>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
async function loadTransactions() {
  const d = await request('/admin/transactions');
  const c = document.getElementById('txn-table-body');
  c.innerHTML = '';
  if (!d.success || !d.transactions.length) {
    c.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No transactions</td></tr>';
    return;
  }
  d.transactions.forEach(tx => {
    const isCredit = ['deposit','win','refund','bonus'].includes(tx.type);
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>#${tx.id}</td>
      <td>${tx.username}</td>
      <td><span class="badge ${isCredit ? 'badge-success' : 'badge-danger'}">${tx.type}</span></td>
      <td style="color:${isCredit ? '#20AD70' : '#F45D65'};font-weight:700;">${isCredit ? '+' : '−'}${fmtInr(tx.amount)}</td>
      <td>${fmtInr(tx.balance_after)}</td>
      <td style="font-size:11px;color:var(--muted);">${new Date(tx.created_at).toLocaleString()}</td>
    `;
    c.appendChild(tr);
  });
}
loadTransactions();
</script>
</body>
</html>