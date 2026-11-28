<?php
// admin\withdrawals.php — Withdrawal management
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Withdrawals — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Withdrawals</h1>
    <a href="/Game/admin/dashboard.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">← Back</a>
  </div>
  <div class="stat-card">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>User</th><th>Amount</th><th>Status</th><th>Created</th><th>Action</th></tr>
      </thead>
      <tbody id="wd-table-body">
        <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">Loading...</td></tr>
      </tbody>
    </table>
  </div>
</div>
<div class="modal hidden" id="wd-modal">
  <div class="modal-content">
    <h2 style="font-size:17px;font-weight:700;color:var(--text);margin-bottom:16px;">Review Withdrawal</h2>
    <div style="margin-bottom:16px;">
      <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);">Admin Note</label>
      <textarea id="wd-note" style="width:100%;padding:10px;border:2px solid #E6E0F8;border-radius:10px;font-size:13px;" rows="3"></textarea>
    </div>
    <div style="display:flex;gap:10px;">
      <button class="btn btn-outline" onclick="closeWdModal()">Cancel</button>
      <button class="btn btn-red" onclick="processWd('rejected')">Reject</button>
      <button class="btn btn-brand" onclick="processWd('approved')">Approve</button>
    </div>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
let currentWdId = null;
async function loadWithdrawals() {
  const d = await request('/admin/withdrawals');
  const c = document.getElementById('wd-table-body');
  c.innerHTML = '';
  if (!d.success || !d.withdrawals.length) {
    c.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">No withdrawal requests</td></tr>';
    return;
  }
  d.withdrawals.forEach(w => {
    const tr = document.createElement('tr');
    const badgeClass = w.status === 'pending' ? 'badge-warning' : (w.status === 'approved' ? 'badge-success' : 'badge-danger');
    tr.innerHTML = `
      <td>#${w.id}</td>
      <td>${w.username}</td>
      <td>${fmtInr(w.amount)}</td>
      <td><span class="badge ${badgeClass}">${w.status}</span></td>
      <td style="font-size:11px;color:var(--muted);">${new Date(w.created_at).toLocaleDateString()}</td>
      <td>${w.status === 'pending' ? `<button class="btn btn-sm btn-outline" onclick="openWdModal(${w.id})">Review</button>` : '<span style="font-size:11px;color:var(--muted);">Processed</span>'}</td>
    `;
    c.appendChild(tr);
  });
}
function openWdModal(id) {
  currentWdId = id;
  document.getElementById('wd-modal').classList.remove('hidden');
}
function closeWdModal() {
  document.getElementById('wd-modal').classList.add('hidden');
  currentWdId = null;
}
async function processWd(status) {
  const note = document.getElementById('wd-note').value;
  const d = await api('/admin/withdrawals', { id: currentWdId, status, adminNote: note });
  if (d.success) {
    showToast('Withdrawal ' + status);
    closeWdModal();
    loadWithdrawals();
  } else {
    showToast(d.message || 'Failed', 'error');
  }
}
loadWithdrawals();
</script>
</body>
</html>