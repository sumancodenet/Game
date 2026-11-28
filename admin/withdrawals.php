<?php
$pageTitle = 'Withdrawals';
$pageSub = 'Review and process player withdrawal requests';
$activeAdminNav = 'withdrawals';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Withdrawals</h1>
    <p class="page-intro-sub">Approve or reject pending withdrawal requests.</p>
  </div>
  <div class="page-intro-actions">
    <button class="btn btn-primary btn-sm" type="button" id="wd-refresh"><?= icon('refresh','icon icon-sm') ?> Refresh</button>
  </div>
</div>

<div class="stat-strip anim-up delay-1">
  <div class="stat-chip gold"><span>Pending</span><strong id="stat-pending">—</strong></div>
  <div class="stat-chip green"><span>Approved</span><strong id="stat-approved">—</strong></div>
  <div class="stat-chip red"><span>Rejected</span><strong id="stat-rejected">—</strong></div>
</div>

<div class="panel anim-up delay-1">
  <div class="toolbar">
    <div class="filter-tabs" id="wd-status-tabs">
      <button class="filter-tab active" type="button" data-filter="all">All</button>
      <button class="filter-tab" type="button" data-filter="pending">Pending</button>
      <button class="filter-tab" type="button" data-filter="approved">Approved</button>
      <button class="filter-tab" type="button" data-filter="rejected">Rejected</button>
    </div>
    <span class="toolbar-meta" id="wd-count">— requests</span>
  </div>
  <div class="table-wrap">
    <table class="data-table" id="wd-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Amount</th>
          <th>Details</th>
          <th>Status</th>
          <th>Created</th>
          <th class="cell-right">Actions</th>
        </tr>
      </thead>
      <tbody id="wd-tbody">
        <tr><td colspan="7" class="table-empty"><strong>Loading…</strong>Fetching withdrawals.</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Review modal -->
<div class="modal" id="wd-modal">
  <div class="modal-card" role="dialog" aria-modal="true" style="max-width:420px;">
    <div class="modal-head">
      <div>
        <h2 class="modal-title">Review withdrawal</h2>
        <p class="modal-sub">Approve or reject this request</p>
      </div>
      <button class="modal-close" type="button" data-close aria-label="Close"><?= icon('x','icon icon-sm') ?></button>
    </div>
    <div class="field">
      <label class="label" for="wd-note">Admin note</label>
      <textarea class="input" id="wd-note" rows="3" placeholder="Optional note"></textarea>
    </div>
    <div class="bet-slip-actions" style="margin-top:16px;">
      <button class="btn btn-ghost" type="button" data-close>Cancel</button>
      <button class="btn btn-danger" type="button" id="wd-reject">Reject (refund)</button>
      <button class="btn btn-success" type="button" id="wd-approve">Approve</button>
    </div>
  </div>
</div>

<script>
(function(){
  'use strict';
  const state = { status: 'all' };
  let currentId = null;

  function statusClass(s){ return s==='approved'?'green':s==='rejected'?'red':'gold'; }

  async function load(){
    const btn = document.getElementById('wd-refresh');
    if (btn) btn.classList.add('loading');
    const data = await request('/admin/withdrawals?status=' + encodeURIComponent(state.status));
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) { showToast((data&&data.message)||'Failed','error'); return; }
    const rows = data.withdrawals || [];
    const tbody = document.getElementById('wd-tbody');
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="table-empty"><strong>No requests</strong>No withdrawals match.</td></tr>';
    } else {
      tbody.innerHTML = rows.map(function(w){
        return '<tr>'
          + '<td class="cell-mono">#' + w.id + '</td>'
          + '<td><div class="table-user"><span class="avatar avatar-sm">' + esc((w.username||'?').slice(0,1).toUpperCase()) + '</span>'
          + '<div class="table-user-info"><strong>' + esc(w.username) + '</strong><span>User #' + w.user_id + '</span></div></div></td>'
          + '<td class="cell-strong">' + fmtInr(w.amount) + '</td>'
          + '<td class="cell-muted">' + esc(w.details || '—') + '</td>'
          + '<td><span class="badge ' + statusClass(w.status) + '">' + esc(w.status) + '</span></td>'
          + '<td class="cell-muted">' + fmtDateTime(w.created_at) + '</td>'
          + '<td class="cell-right">' + (w.status==='pending'
              ? '<button class="btn btn-primary btn-xs" data-review="' + w.id + '">Review</button>'
              : '<span class="text-muted btn-xs">Processed</span>') + '</td>'
          + '</tr>';
      }).join('');
    }
    document.getElementById('wd-count').textContent = (data.total || rows.length) + ' requests';
    const s = data.summary || {};
    document.getElementById('stat-pending').textContent = (s.pending||0) + ' (' + fmtInr(s.pending_amount||0) + ')';
    document.getElementById('stat-approved').textContent = (s.approved||0) + ' (' + fmtInr(s.approved_amount||0) + ')';
    document.getElementById('stat-rejected').textContent = (s.rejected||0);
  }

  function openReview(id){ currentId=id; document.getElementById('wd-note').value=''; openModal('wd-modal'); }
  function closeReview(){ currentId=null; closeModal('wd-modal'); }

  async function process(status){
    if (!currentId) return;
    if (!(await confirmDialog(status==='approved'?'Approve this withdrawal?':'Reject and refund this withdrawal?'))) return;
    const note = document.getElementById('wd-note').value;
    const data = await api('/admin/withdrawals', { id: currentId, status: status, adminNote: note });
    if (data && data.success) {
      showToast(data.message || 'Done','success');
      closeReview();
      load();
    } else {
      showToast((data&&data.message)||'Failed','error');
    }
  }

  document.addEventListener('DOMContentLoaded', function(){
    load();
    document.getElementById('wd-refresh').addEventListener('click', load);
    document.getElementById('wd-status-tabs').addEventListener('click', function(e){
      const btn = e.target.closest('[data-filter]');
      if (!btn) return;
      document.querySelectorAll('#wd-status-tabs [data-filter]').forEach(function(b){ b.classList.remove('active'); });
      btn.classList.add('active');
      state.status = btn.getAttribute('data-filter');
      load();
    });
    document.getElementById('wd-tbody').addEventListener('click', function(e){
      const btn = e.target.closest('[data-review]');
      if (btn) openReview(parseInt(btn.getAttribute('data-review'),10));
    });
    document.getElementById('wd-approve').addEventListener('click', function(){ process('approved'); });
    document.getElementById('wd-reject').addEventListener('click', function(){ process('rejected'); });
    document.querySelectorAll('[data-close]').forEach(function(b){ b.addEventListener('click', closeReview); });
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>