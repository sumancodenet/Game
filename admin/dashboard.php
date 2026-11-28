<?php
// admin\dashboard.php — Admin dashboard
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Dashboard</h1>
    <div style="display:flex;gap:10px;">
      <a href="/Game/admin/result-control.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">Result Control</a>
      <a href="/Game/admin/login.php?logout=1" class="btn btn-red" style="padding:8px 14px;font-size:13px;">Logout</a>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:24px;">
    <div class="stat-card">
      <div class="stat-label">Total Users</div>
      <div class="stat-value" id="stat-users">0</div>
      <div class="stat-hint" id="stat-users-hint">Loading...</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Wallet Balance</div>
      <div class="stat-value" id="stat-balance">₹0.00</div>
      <div class="stat-hint">Across all player wallets</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Pending Withdrawals</div>
      <div class="stat-value" id="stat-withdrawals">0</div>
      <div class="stat-hint" id="stat-withdrawals-hint">₹0.00 awaiting review</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Deposits</div>
      <div class="stat-value" id="stat-deposits">₹0.00</div>
      <div class="stat-hint" id="stat-deposits-hint">0 successful payments</div>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:2fr 1fr;gap:24px;margin-bottom:24px;">
    <div class="stat-card" style="height:340px;">
      <div style="font-size:12px;font-weight:700;color:var(--muted);margin-bottom:8px;">Last 7 Days — Activity</div>
      <canvas id="activityChart" width="600" height="240" style="width:100%;height:240px;"></canvas>
    </div>
    <div class="stat-card">
      <div style="font-size:12px;font-weight:700;color:var(--muted);margin-bottom:16px;">User Status</div>
      <div style="display:flex;align-items:center;justify-content:center;gap:16px;">
        <div style="text-align:center;">
          <div style="width:80px;height:80px;border:6px solid #f1f5f9;border-radius:50%;position:relative;">
            <div style="position:absolute;inset:0;border-radius:50%;border:6px solid #10b981;clip:rect(0px,80px,80px,40px);transform:rotate(0deg)"></div>
          </div>
          <div style="margin-top:8px;font-size:20px;font-weight:800;" id="stat-active">0</div>
          <div style="font-size:11px;color:var(--muted);">Active</div>
        </div>
        <div style="text-align:center;">
          <div style="width:80px;height:80px;border:6px solid #f1f5f9;border-radius:50%;position:relative;">
            <div style="position:absolute;inset:0;border-radius:50%;border:6px solid #f43f5e;clip:rect(0px,80px,80px,40px);transform:rotate(0deg)"></div>
          </div>
          <div style="margin-top:8px;font-size:20px;font-weight:800;" id="stat-blocked">0</div>
          <div style="font-size:11px;color:var(--muted);">Blocked</div>
        </div>
      </div>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;">
    <div class="stat-card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <div style="font-size:12px;font-weight:700;color:var(--muted);">Recent Transactions</div>
        <a href="/Game/admin/transactions.php" style="font-size:11px;font-weight:600;color:#7964F5;">View all →</a>
      </div>
      <div id="recent-txns" style="display:flex;flex-direction:column;gap:0;">
        <p style="text-align:center;padding:16px;color:var(--muted);font-size:12px;">Loading...</p>
      </div>
    </div>
    <div class="stat-card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
        <div style="font-size:12px;font-weight:700;color:var(--muted);">Pending Withdrawals</div>
        <a href="/Game/admin/withdrawals.php" style="font-size:11px;font-weight:600;color:#7964F5;">Review all →</a>
      </div>
      <div id="pending-wd" style="display:flex;flex-direction:column;gap:0;">
        <p style="text-align:center;padding:16px;color:var(--muted);font-size:12px;">Loading...</p>
      </div>
    </div>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
async function loadDashboard() {
  const [u, t, wd, p] = await Promise.all([
    request('/admin/users'),
    request('/admin/transactions'),
    request('/admin/withdrawals'),
    request('/admin/payments')
  ]);
  if (u.success) {
    const users = u.users;
    document.getElementById('stat-users').textContent = users.length;
    const active = users.filter(x => x.status === 'active').length;
    const blocked = users.length - active;
    document.getElementById('stat-users-hint').textContent = active + ' active · ' + blocked + ' blocked';
    document.getElementById('stat-active').textContent = active;
    document.getElementById('stat-blocked').textContent = blocked;
    const totalBal = users.reduce((s, x) => s + Number(x.balance || 0), 0);
    document.getElementById('stat-balance').textContent = fmtInr(totalBal);
  }
  if (wd.success) {
    const pending = wd.withdrawals.filter(x => x.status === 'pending');
    const pendingAmt = pending.reduce((s, x) => s + Number(x.amount || 0), 0);
    document.getElementById('stat-withdrawals').textContent = pending.length;
    document.getElementById('stat-withdrawals-hint').textContent = fmtInr(pendingAmt) + ' awaiting review';
    const c = document.getElementById('pending-wd');
    c.innerHTML = '';
    pending.slice(0, 4).forEach(w => {
      const div = document.createElement('div');
      div.style.padding = '12px';
      div.style.borderBottom = '1px solid #F0EDF9';
      div.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;"><div><div style="font-weight:600;color:var(--text);">${w.username}</div><div style="font-size:11px;color:var(--muted);">Request #${w.id}</div></div><div style="text-align:right;"><div style="font-weight:600;color:var(--text);">${fmtInr(w.amount)}</div><a href="/Game/admin/withdrawals.php" style="font-size:11px;color:#7964F5;">Review</a></div></div>`;
      c.appendChild(div);
    });
  }
  if (t.success) {
    const c = document.getElementById('recent-txns');
    c.innerHTML = '';
    t.transactions.slice(0, 5).forEach(tx => {
      const isCredit = ['deposit','win','refund','bonus'].includes(tx.type);
      const div = document.createElement('div');
      div.style.padding = '12px';
      div.style.borderBottom = '1px solid #F0EDF9';
      div.innerHTML = `<div style="display:flex;justify-content:space-between;align-items:center;"><div style="flex:1;"><div style="font-weight:600;color:var(--text);">${tx.username}</div><div style="font-size:11px;color:var(--muted);">${tx.type}</div></div><div style="text-align:right;"><div style="font-weight:600;color:${isCredit ? '#20AD70' : '#F45D65'}">${isCredit ? '+' : '−'}${fmtInr(tx.amount)}</div></div></div>`;
      c.appendChild(div);
    });
  }
  if (p.success) {
    const dep = p.payments.filter(x => x.status === 'success' || x.status === 'completed');
    const depAmt = dep.reduce((s, x) => s + Number(x.amount || 0), 0);
    document.getElementById('stat-deposits').textContent = fmtInr(depAmt);
    document.getElementById('stat-deposits-hint').textContent = dep.length + ' successful payments';
  }
}
loadDashboard();
</script>
</body>
</html>