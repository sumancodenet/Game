<?php
// admin/payments.php — Deposit orders and manual confirmation
$pageTitle = 'Deposits';
$pageSub = 'Review and approve/reject deposit orders';
$activeAdminNav = 'payments';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Deposit orders</h1>
    <p class="page-intro-sub">Approve pending deposits and reject failed ones.</p>
  </div>
  <div class="page-intro-actions">
    <button class="btn btn-primary btn-sm" type="button" id="pay-refresh"><?= icon('refresh', 'icon icon-sm') ?> Refresh</button>
  </div>
</div>

<div class="stat-strip anim-up delay-1">
  <div class="stat-chip green"><span>Approved count</span><strong id="stat-success-count">—</strong></div>
  <div class="stat-chip gold"><span>Approved amount</span><strong id="stat-success-amt">—</strong></div>
  <div class="stat-chip red"><span>Rejected count</span><strong id="stat-failed-count">—</strong></div>
  <div class="stat-chip brand"><span>Today approved</span><strong id="stat-today-amt">—</strong></div>
</div>

<div class="panel anim-up delay-1">
  <div class="toolbar">
    <div class="search-box">
      <span class="input-icon"><?= icon('search', 'icon icon-sm') ?></span>
      <input class="input" id="pay-search" type="search" placeholder="Search order ID, user or ref…">
    </div>
    <div class="filter-tabs" id="pay-status-tabs">
      <button class="filter-tab active" type="button" data-filter="all">All</button>
      <button class="filter-tab" type="button" data-filter="pending">Pending</button>
      <button class="filter-tab" type="button" data-filter="initiated">Initiated</button>
      <button class="filter-tab" type="button" data-filter="success">Success</button>
      <button class="filter-tab" type="button" data-filter="failed">Failed</button>
    </div>
    <span class="toolbar-meta" id="pay-count">— orders</span>
  </div>
  <div class="table-wrap">
    <table class="data-table" id="pay-table">
      <thead>
        <tr>
          <th>Order ID</th>
          <th>User</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Created</th>
          <th class="cell-right">Actions</th>
        </tr>
      </thead>
      <tbody id="pay-tbody">
        <tr><td colspan="6" class="table-empty"><strong>Loading…</strong>Fetching deposit orders.</td></tr>
      </tbody>
    </table>
  </div>
  <div class="table-footer">
    <span id="pay-page-meta">Page 1</span>
    <div class="pager" id="pay-pager"></div>
  </div>
</div>

<script>
(function () {
  'use strict';

  const state = { page: 1, pageSize: 30, status: 'all', query: '', total: 0 };

  function statusClass(status) {
    const map = { pending: 'gold', initiated: 'brand', success: 'green', failed: 'red' };
    return map[status] || 'neutral';
  }

  function statusLabel(status) {
    return status.replace(/./, function (c) { return c.toUpperCase(); });
  }

  function renderRows(rows) {
    const tbody = document.getElementById('pay-tbody');
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="table-empty"><strong>No orders</strong>No deposits match these filters.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (po) {
      const cls = statusClass(po.status);
      return '<tr data-row data-status="' + esc(po.status) + '">'
        + '<td class="cell-mono">' + esc(po.order_id) + '</td>'
        + '<td><div class="table-user"><span class="avatar avatar-sm">' + esc((po.username || '?').slice(0, 1).toUpperCase()) + '</span>'
        + '<div class="table-user-info"><strong>' + esc(po.username) + '</strong><span>User #' + po.user_id + '</span></div></div></td>'
        + '<td class="cell-strong ' + cls + '">' + fmtInr(po.amount) + '</td>'
        + '<td><span class="badge ' + cls + '">' + esc(statusLabel(po.status)) + '</span></td>'
        + '<td class="cell-muted">' + fmtDate(po.created_at) + '</td>'
        + '<td class="cell-right"><div class="table-actions">'
        + (po.status === 'pending' || po.status === 'initiated'
            ? '<button class="btn btn-success btn-xs" type="button" data-action="approve" data-id="' + po.id + '">Approve</button>'
            : '<span class="text-muted btn-xs disabled">Done</span>')
        + (po.status !== 'success'
            ? '<button class="btn btn-danger btn-xs" type="button" data-action="reject" data-id="' + po.id + '">Reject</button>'
            : '<span class="text-muted btn-xs disabled">Done</span>')
        + '</div></td></tr>';
    }).join('');
  }

  function renderPager() {
    const pages = Math.max(1, Math.ceil(state.total / state.pageSize));
    const pager = document.getElementById('pay-pager');
    let html = '<button class="pager-btn" data-page="prev" ' + (state.page <= 1 ? 'disabled' : '') + '>‹</button>';
    const start = Math.max(1, state.page - 2);
    const end = Math.min(pages, start + 4);
    for (let i = start; i <= end; i++) {
      html += '<button class="pager-btn ' + (i === state.page ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
    }
    html += '<button class="pager-btn" data-page="next" ' + (state.page >= pages ? 'disabled' : '') + '>›</button>';
    pager.innerHTML = html;
    document.getElementById('pay-page-meta').textContent = 'Page ' + state.page + ' of ' + pages;
    document.getElementById('pay-count').textContent = fmtNumber(state.total) + ' orders';
  }

  function renderSummary(s) {
    document.getElementById('stat-success-count').textCount = fmtNumber(s.success_count || 0);
    document.getElementById('stat-success-amt').textContent = fmtInr(s.success_amount || 0);
    document.getElementById('stat-failed-count').textContent = fmtNumber(s.rejected_count || 0);
    document.getElementById('stat-today-amt').textContent = fmtInr(s.today_amount || 0);
  }

  async function loadPayments() {
    const btn = document.getElementById('pay-refresh');
    if (btn) btn.classList.add('loading');
    const data = await request('/admin/payments?status=' + encodeURIComponent(state.status) + '&q=' + encodeURIComponent(state.query) + '&page=' + state.page + '&limit=' + state.pageSize);
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) {
      showToast((data && data.message) || 'Could not load deposits', 'error');
      return;
    }
    state.total = data.total || 0;
    renderRows(data.payments || []);
    renderPager();
    renderSummary(data.summary || {});
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadPayments();
    document.getElementById('pay-refresh').addEventListener('click', loadPayments);
    document.getElementById('pay-search').addEventListener('input', function (e) {
      state.query = e.target.value.trim();
      state.page = 1;
      clearTimeout(window.__paySearchTimer);
      window.__paySearchTimer = setTimeout(loadPayments, 260);
    });
    document.getElementById('pay-status-tabs').addEventListener('click', function (e) {
      const btn = e.target.closest('[data-filter]');
      if (!btn) return;
      document.querySelectorAll('#pay-status-tabs [data-filter]').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      state.status = btn.getAttribute('data-filter');
      state.page = 1;
      loadPayments();
    });
    document.getElementById('pay-pager').addEventListener('click', function (e) {
      const btn = e.target.closest('[data-page]');
      if (!btn || btn.disabled) return;
      const value = btn.getAttribute('data-page');
      const pages = Math.max(1, Math.ceil(state.total / state.pageSize));
      if (value === 'prev') state.page = Math.max(1, state.page - 1);
      else if (value === 'next') state.page = Math.min(pages, state.page + 1);
      else state.page = parseInt(value, 10);
      loadPayments();
    });
    document.getElementById('pay-tbody').addEventListener('click', async function (e) {
      const btn = e.target.closest('[data-action]');
      if (!btn) return;
      const id = parseInt(btn.getAttribute('data-id'), 10);
      const action = btn.getAttribute('data-action');
      if (action === 'approve') {
        if (await confirmDialog('Approve this deposit? The user\'s wallet will be credited.')) {
          approvePayment(id);
        }
      }
      if (action === 'reject') {
        if (await confirmDialog('Reject this deposit? The order will be marked failed.')) {
          rejectPayment(id);
        }
      }
    });
  });

  async function approvePayment(id) {
    const data = await api('/admin/payments', { id: id, action: 'approve' });
    if (data && data.success) {
      showToast('Deposit approved and wallet credited', 'success');
      loadPayments();
    } else {
      showToast((data && data.message) || 'Approve failed', 'error');
    }
  }

  async function rejectPayment(id) {
    const data = await api('/admin/payments', { id: id, action: 'reject' });
    if (data && data.success) {
      showToast('Deposit order rejected', 'success');
      loadPayments();
    } else {
      showToast((data && data.message) || 'Reject failed', 'error');
    }
  }
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>