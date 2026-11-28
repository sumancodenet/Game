<?php
// admin\users.php — User management
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Users — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Users</h1>
    <a href="/Game/admin/dashboard.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">← Back</a>
  </div>
  <div class="stat-card">
    <table class="admin-table">
      <thead>
        <tr><th>ID</th><th>Username</th><th>Email</th><th>Balance</th><th>KYC</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody id="users-table-body">
        <tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">Loading users...</td></tr>
      </tbody>
    </table>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
async function loadUsers() {
  const d = await request('/admin/users');
  const c = document.getElementById('users-table-body');
  c.innerHTML = '';
  if (!d.success || !d.users.length) {
    c.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;color:var(--muted);">No users found</td></tr>';
    return;
  }
  d.users.forEach(u => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>${u.id}</td>
      <td>${u.username}</td>
      <td>${u.email}</td>
      <td>${fmtInr(u.balance)}</td>
      <td><span class="badge badge-neutral">${u.kyc_status}</span></td>
      <td><span class="badge ${u.status === 'active' ? 'badge-success' : 'badge-danger'}">${u.status}</span></td>
      <td>
        <div style="display:flex;gap:6px;">
          <button class="btn btn-sm btn-outline" onclick="adjustBalance(${u.id})">Adjust Balance</button>
          <button class="btn btn-sm btn-outline" onclick="toggleStatus(${u.id}, '${u.status === 'active' ? 'blocked' : 'active'}')">${u.status === 'active' ? 'Block' : 'Unblock'}</button>
        </div>
      </td>
    `;
    c.appendChild(tr);
  });
}
async function adjustBalance(id) {
  const amt = await promptDialog('Enter amount to adjust (positive to credit, negative to debit):');
  if (amt === null) return;
  const mode = parseFloat(amt) < 0 ? 'debit' : 'credit';
  const d = await api('/admin/users', { action: 'balance', id, amount: Math.abs(amt), mode });
  if (d.success) { showToast('Balance updated'); loadUsers(); }
  else showToast(d.message || 'Failed', 'error');
}
async function toggleStatus(id, newStatus) {
  if (!(await confirmDialog('Change status to ' + newStatus + '?'))) return;
  const d = await api('/admin/users', { action: 'status', id, status: newStatus });
  if (d.success) { showToast('Status updated'); loadUsers(); }
  else showToast(d.message || 'Failed', 'error');
}
loadUsers();
</script>
</body>
</html>