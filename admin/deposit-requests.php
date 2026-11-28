<?php
$pageTitle = 'Manual deposits';
$pageSub = 'Review UTR and screenshot, approve to credit wallet';
$activeAdminNav = 'deposit-requests';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Manual deposit requests</h1>
    <p class="page-intro-sub">Users submit UTR + screenshot after paying via UPI.</p>
  </div>
  <div class="page-intro-actions">
    <button class="btn btn-primary btn-sm" type="button" id="dr-refresh"><?= icon('refresh','icon icon-sm') ?> Refresh</button>
  </div>
</div>

<div class="panel anim-up delay-1">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>ID</th><th>User</th><th>Amount</th><th>Method</th><th>UTR</th><th>Screenshot</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="dr-tbody"><tr><td colspan="8">Loading…</td></tr></tbody>
    </table>
  </div>
</div>

<script>
(function(){
  async function load(){
    const data = await request('/admin/deposit-requests?status=pending');
    const tbody = document.getElementById('dr-tbody');
    if(!data||!data.success){ tbody.innerHTML='<tr><td colspan="8">Failed</td></tr>'; return; }
    const rows = data.requests||[];
    if(!rows.length){ tbody.innerHTML='<tr><td colspan="8">No pending requests</td></tr>'; return; }
    tbody.innerHTML = rows.map(r=>`
      <tr>
        <td>${r.id}</td>
        <td>${esc(r.username)}</td>
        <td class="cell-strong">${fmtInr(r.amount)}</td>
        <td>${esc(r.method_label||'—')}<br><span class="cell-muted">${esc(r.method_upi||'')}</span></td>
        <td class="cell-mono">${esc(r.utr_number)}</td>
        <td>${r.screenshot?`<a href="${esc(r.screenshot)}" target="_blank">View</a>`:'—'}</td>
        <td><span class="badge gold">${esc(r.status)}</span></td>
        <td class="cell-right">
          <button class="btn btn-success btn-xs" data-approve="${r.id}">Approve</button>
          <button class="btn btn-danger btn-xs" data-reject="${r.id}">Reject</button>
        </td>
      </tr>`).join('');
  }
  document.getElementById('dr-refresh').addEventListener('click', load);
  document.getElementById('dr-tbody').addEventListener('click', async function(e){
    const a=e.target.closest('[data-approve]'); const r=e.target.closest('[data-reject]');
    if(a){
      if(!(await confirmDialog('Approve and credit wallet?'))) return;
      const remarks = prompt('Remarks for user (optional):', '') || '';
      const data = await api('/admin/deposit-requests', {action:'approve', id:parseInt(a.getAttribute('data-approve'),10), note: remarks});
      if(data&&data.success){ showToast('Approved','success'); load(); } else showToast((data&&data.message)||'Failed','error');
    }
    if(r){
      if(!(await confirmDialog('Reject this request?'))) return;
      const remarks = prompt('Rejection remarks (shown to user):', '') || '';
      const data = await api('/admin/deposit-requests', {action:'reject', id:parseInt(r.getAttribute('data-reject'),10), note: remarks});
      if(data&&data.success){ showToast('Rejected','success'); load(); } else showToast((data&&data.message)||'Failed','error');
    }
  });
  document.addEventListener('DOMContentLoaded', load);
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>