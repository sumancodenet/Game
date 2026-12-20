<?php
$pageTitle = 'Payment methods';
$pageSub = 'Manage UPI IDs and QR codes shown to users for deposits';
$activeAdminNav = 'payment-methods';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Payment methods</h1>
    <p class="page-intro-sub">Add multiple UPI IDs and scanner images for manual deposits.</p>
  </div>
</div>

<div class="panel anim-up delay-1" style="padding:16px;">
  <form id="pm-form" enctype="multipart/form-data" style="display:grid;gap:10px;grid-template-columns:1fr 1fr auto;align-items:end;">
    <div class="field">
      <label class="label">Label</label>
      <input class="input" name="label" placeholder="GPay / PhonePe" required>
    </div>
    <div class="field">
      <label class="label">UPI ID</label>
      <input class="input" name="upi_id" placeholder="name@upi" required>
    </div>
    <div class="field">
      <label class="label">QR image</label>
      <input type="file" name="qr_image" accept="image/*">
    </div>
    <div style="grid-column:1/-1;">
      <button class="btn btn-primary" type="submit"><?= icon('plus','icon icon-sm') ?> Add method</button>
    </div>
  </form>
</div>

<div class="panel anim-up delay-1" style="margin-top:16px;">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Label</th><th>UPI ID</th><th>QR</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody id="pm-tbody"><tr><td colspan="5">Loading…</td></tr></tbody>
    </table>
  </div>
</div>

<script>
(function(){
  function csrf(){ const m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; }
  async function load(){
    const data = await request('/admin/payment-methods');
    const tbody = document.getElementById('pm-tbody');
    if(!data||!data.success){ tbody.innerHTML='<tr><td colspan="5">Failed</td></tr>'; return; }
    const rows = data.methods||[];
    if(!rows.length){ tbody.innerHTML='<tr><td colspan="5">No methods</td></tr>'; return; }
    tbody.innerHTML = rows.map(m=>`
      <tr>
        <td>${esc(m.label)}</td>
        <td class="cell-mono">${esc(m.upi_id)}</td>
        <td>${m.qr_image?`<img src="${esc(m.qr_image)}" style="width:48px;height:48px;object-fit:contain;">`:'—'}</td>
        <td><span class="badge ${m.is_active==1?'green':'red'}">${m.is_active==1?'Active':'Inactive'}</span></td>
        <td class="cell-right">
          <button class="btn btn-ghost btn-xs" data-toggle="${m.id}">Toggle</button>
          <button class="btn btn-danger btn-xs" data-del="${m.id}">Delete</button>
        </td>
      </tr>`).join('');
  }
  document.getElementById('pm-form').addEventListener('submit', async function(e){
    e.preventDefault();
    const fd = new FormData(this);
    fd.append('action','add');
    const res = await fetch('/Game/api/index.php?route=admin/payment-methods', {method:'POST', body:fd, credentials:'same-origin', headers:{'X-CSRF-Token':csrf()}});
    const data = await res.json();
    if(data&&data.success){ showToast('Added','success'); this.reset(); load(); }
    else showToast((data&&data.message)||'Failed','error');
  });
  document.getElementById('pm-tbody').addEventListener('click', async function(e){
    const t=e.target.closest('[data-toggle]'); const d=e.target.closest('[data-del]');
    if(t){
      const fd=new FormData(); fd.append('action','toggle'); fd.append('id',t.getAttribute('data-toggle'));
      await fetch('/Game/api/index.php?route=admin/payment-methods',{method:'POST',body:fd,credentials:'same-origin',headers:{'X-CSRF-Token':csrf()}});
      load();
    }
    if(d){
      if(!(await confirmDialog('Delete this method?'))) return;
      const fd=new FormData(); fd.append('action','delete'); fd.append('id',d.getAttribute('data-del'));
      await fetch('/Game/api/index.php?route=admin/payment-methods',{method:'POST',body:fd,credentials:'same-origin',headers:{'X-CSRF-Token':csrf()}});
      load();
    }
  });
  document.addEventListener('DOMContentLoaded', load);
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>