<?php
// admin/users.php — User management
$pageTitle = 'Players';
$pageSub = 'Manage player accounts, balances and status';
$activeAdminNav = 'users';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Players</h1>
    <p class="page-intro-sub">Search, review and manage player accounts.</p>
  </div>
  <div class="page-intro-actions">
    <button class="btn btn-primary btn-sm" type="button" id="users-refresh"><?= icon('refresh','icon icon-sm') ?> Refresh</button>
  </div>
</div>

<div class="stat-strip anim-up delay-1">
  <div class="stat-chip"><span>Total players</span><strong id="stat-total">—</strong></div>
  <div class="stat-chip green"><span>Active</span><strong id="stat-active">—</strong></div>
  <div class="stat-chip red"><span>Blocked</span><strong id="stat-blocked">—</strong></div>
  <div class="stat-chip gold"><span>Total balance</span><strong id="stat-balance">—</strong></div>
</div>

<div class="panel anim-up delay-1">
  <div class="toolbar">
    <div class="filter-tabs" id="status-tabs">
      <button class="filter-tab active" type="button" data-status="all">All</button>
      <button class="filter-tab" type="button" data-status="active">Active</button>
      <button class="filter-tab" type="button" data-status="blocked">Blocked</button>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex:1;justify-content:flex-end;">
      <input class="input" id="user-search" type="text" placeholder="Search username, email, phone…" style="max-width:260px;">
    </div>
    <span class="toolbar-meta" id="users-count">— users</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>User</th><th>Email / Phone</th><th>Balance</th><th>KYC</th><th>Status</th><th class="cell-right">Actions</th></tr>
      </thead>
      <tbody id="users-tbody"><tr><td colspan="7" class="table-empty"><strong>Loading…</strong>Fetching players.</td></tr></tbody>
    </table>
  </div>
</div>

<!-- Edit modal -->
<div class="modal" id="edit-modal">
  <div class="modal-card" role="dialog" aria-modal="true" style="max-width:420px;">
    <div class="modal-head">
      <div>
        <h2 class="modal-title">Edit player</h2>
        <p class="modal-sub" id="edit-sub">Update status, KYC or password</p>
      </div>
      <button class="modal-close" type="button" data-close aria-label="Close"><?= icon('x','icon icon-sm') ?></button>
    </div>
    <div class="field">
      <label class="label" for="edit-status">Status</label>
      <select class="select" id="edit-status">
        <option value="active">Active</option>
        <option value="blocked">Blocked</option>
      </select>
    </div>
    <div class="field" style="margin-top:10px;">
      <label class="label" for="edit-kyc">KYC status</label>
      <select class="select" id="edit-kyc">
        <option value="none">None</option>
        <option value="pending">Pending</option>
        <option value="verified">Verified</option>
      </select>
    </div>
    <div class="field" style="margin-top:10px;">
      <label class="label" for="edit-password">New password (optional)</label>
      <input class="input" id="edit-password" type="password" placeholder="Leave blank to keep current">
    </div>
    <div class="bet-slip-actions" style="margin-top:16px;">
      <button class="btn btn-ghost" type="button" data-close>Cancel</button>
      <button class="btn btn-primary" type="button" id="edit-save">Save changes</button>
    </div>
  </div>
</div>

<script>
(function(){
  'use strict';
  const state = { status: 'all', q: '', page: 1 };
  let currentId = null;

  function kycClass(k){ return k === 'verified' ? 'green' : k === 'pending' ? 'gold' : 'neutral'; }
  function statusClass(s){ return s === 'active' ? 'green' : 'red'; }

  async function load(){
    const btn = document.getElementById('users-refresh');
    if (btn) btn.classList.add('loading');
    const params = new URLSearchParams({ status: state.status, q: state.q, page: state.page, limit: 50 });
    if (state.status === 'all') params.delete('status');
    const data = await request('/admin/users?' + params.toString());
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) { showToast((data&&data.message)||'Failed','error'); return; }

    const rows = data.users || [];
    const tbody = document.getElementById('users-tbody');
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="table-empty"><strong>No players</strong>No users match your filters.</td></tr>';
    } else {
      tbody.innerHTML = rows.map(function(u){
        return '<tr>'
          + '<td class="cell-mono">#' + u.id + '</td>'
          + '<td><div class="table-user"><span class="avatar avatar-sm">' + esc((u.username||'?').slice(0,1).toUpperCase()) + '</span>'
          + '<div class="table-user-info"><strong>' + esc(u.username) + '</strong><span>User #' + u.id + '</span></div></div></td>'
          + '<td class="cell-muted">' + esc(u.email || '—') + (u.phone ? '<br>' + esc(u.phone) : '') + '</td>'
          + '<td class="cell-strong">' + fmtInr(u.balance) + '</td>'
          + '<td><span class="badge ' + kycClass(u.kyc_status) + '">' + esc(u.kyc_status) + '</span></td>'
          + '<td><span class="badge ' + statusClass(u.status) + '">' + esc(u.status) + '</span></td>'
          + '<td class="cell-right">'
          + '<div style="display:flex;gap:6px;justify-content:flex-end;">'
          + '<button class="btn btn-ghost btn-xs" data-edit="' + u.id + '" data-status="' + esc(u.status) + '" data-kyc="' + esc(u.kyc_status) + '" data-name="' + esc(u.username) + '">Edit</button>'
          + '<button class="btn btn-primary btn-xs" data-balance="' + u.id + '" data-name="' + esc(u.username) + '">Adjust</button>'
          + '<button class="btn btn-danger btn-xs" data-toggle="' + u.id + '" data-status="' + esc(u.status) + '">' + (u.status === 'active' ? 'Block' : 'Unblock') + '</button>'
          + '</div>'
          + '</td>'
          + '</tr>';
      }).join('');
    }

    document.getElementById('users-count').textContent = (data.total || rows.length) + ' users';
    const s = data.stats || {};
    document.getElementById('stat-total').textContent = s.total || 0;
    document.getElementById('stat-active').textContent = s.active || 0;
    document.getElementById('stat-blocked').textContent = s.blocked || 0;
    document.getElementById('stat-balance').textContent = fmtInr(s.balance || 0);
  }

  async function adjustBalance(id, name){
    const amt = await promptDialog('Adjust balance for ' + name + ' (positive credit, negative debit):');
    if (amt === null || amt.trim() === '') return;
    const value = parseFloat(amt);
    if (isNaN(value) || value === 0) { showToast('Enter a non-zero amount','warning'); return; }
    const mode = value < 0 ? 'debit' : 'credit';
    const note = await promptDialog('Optional note:') || '';
    const data = await api('/admin/users', { id: id, action: 'balance', amount: Math.abs(value), mode: mode, note: note });
    if (data && data.success) { showToast('Balance updated','success'); load(); }
    else showToast((data&&data.message)||'Failed','error');
  }

  async function toggleStatus(id, current){
    const next = current === 'active' ? 'blocked' : 'active';
    if (!(await confirmDialog('Change status to ' + next + '?'))) return;
    const data = await api('/admin/users', { id: id, action: 'status', status: next });
    if (data && data.success) { showToast('Status updated','success'); load(); }
    else showToast((data&&data.message)||'Failed','error');
  }

  function openEdit(id, status, kyc, name){
    currentId = id;
    document.getElementById('edit-sub').textContent = name + ' (#' + id + ')';
    document.getElementById('edit-status').value = status || 'active';
    document.getElementById('edit-kyc').value = kyc || 'none';
    document.getElementById('edit-password').value = '';
    openModal('edit-modal');
  }

  async function saveEdit(){
    if (!currentId) return;
    const btn = document.getElementById('edit-save');
    setLoading(btn, true);
    const status = document.getElementById('edit-status').value;
    const kyc = document.getElementById('edit-kyc').value;
    const password = document.getElementById('edit-password').value.trim();

    let ok = true, msg = 'Saved';
    let data = await api('/admin/users', { id: currentId, action: 'status', status: status });
    if (!data || !data.success) { ok = false; msg = (data&&data.message)||'Status update failed'; }

    data = await api('/admin/users', { id: currentId, action: 'kyc', kyc_status: kyc });
    if (!data || !data.success) { ok = false; msg = (data&&data.message)||'KYC update failed'; }

    if (password.length >= 8) {
      data = await api('/admin/users', { id: currentId, action: 'reset-password', password: password });
      if (!data || !data.success) { ok = false; msg = (data&&data.message)||'Password reset failed'; }
    } else if (password.length > 0) {
      ok = false; msg = 'Password must be at least 8 characters';
    }

    setLoading(btn, false);
    if (ok) {
      showToast('Player updated','success');
      closeModal('edit-modal');
      currentId = null;
      load();
    } else {
      showToast(msg,'error');
    }
  }

  document.addEventListener('DOMContentLoaded', function(){
    load();
    document.getElementById('users-refresh').addEventListener('click', load);
    document.getElementById('status-tabs').addEventListener('click', function(e){
      const btn = e.target.closest('[data-status]');
      if (!btn) return;
      document.querySelectorAll('#status-tabs [data-status]').forEach(function(b){ b.classList.remove('active'); });
      btn.classList.add('active');
      state.status = btn.getAttribute('data-status');
      state.page = 1;
      load();
    });
    const searchInput = document.getElementById('user-search');
    let searchTimer = null;
    searchInput.addEventListener('input', function(){
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function(){ state.q = searchInput.value.trim(); state.page = 1; load(); }, 300);
    });
    document.getElementById('users-tbody').addEventListener('click', function(e){
      const editBtn = e.target.closest('[data-edit]');
      const balBtn = e.target.closest('[data-balance]');
      const togBtn = e.target.closest('[data-toggle]');
      if (editBtn) openEdit(parseInt(editBtn.getAttribute('data-edit'),10), editBtn.getAttribute('data-status'), editBtn.getAttribute('data-kyc'), editBtn.getAttribute('data-name'));
      if (balBtn) adjustBalance(parseInt(balBtn.getAttribute('data-balance'),10), balBtn.getAttribute('data-name'));
      if (togBtn) toggleStatus(parseInt(togBtn.getAttribute('data-toggle'),10), togBtn.getAttribute('data-status'));
    });
    document.getElementById('edit-save').addEventListener('click', saveEdit);
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>