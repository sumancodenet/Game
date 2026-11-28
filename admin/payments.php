<?php
// admin\payments.php — Payment orders
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payments — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Payments</h1>
    <a href="/Game/admin/dashboard.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">← Back</a>
  </div>
  <div class="stat-card">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>User</th><th>Order ID</th><th>Amount</th><th>Status</th><th>Gateway</th><th>Date</th></tr>
      </thead>
      <tbody id="pay-table-body">
        <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">Loading...</td></tr>
      </tbody>
    </table>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
async function loadPayments() {
  const d = await request('/admin/payments');
  const c = document.getElementById('pay-table-body');
  c.innerHTML = '';
  if (!d.success || !d.payments.length) {
    c.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">No payment orders</td></tr>';
    return;
  }
  d.payments.forEach(p => {
    const badgeClass = p.status === 'success' ? 'badge-success' : (p.status === 'failed' ? 'badge-danger' : 'badge-warning');
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>#${p.id}</td>
      <td>${p.username}</td>
      <td style="font-size:11px;font-family:monospace;">${p.order_id}</td>
      <td>${fmtInr(p.amount)}</td>
      <td><span class="badge ${badgeClass}">${p.status}</span></td>
      <td>${p.gateway}</td>
      <td style="font-size:11px;color:var(--muted);">${new Date(p.created_at).toLocaleDateString()}</td>
    `;
    c.appendChild(tr);
  });
}
loadPayments();
</script>
</body>
</html>