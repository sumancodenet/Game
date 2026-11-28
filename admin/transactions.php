<?php
// admin/transactions.php — Platform wallet ledger
$pageTitle = 'Transactions';
$pageSub = 'Every wallet movement across the platform';
$activeAdminNav = 'transactions';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Transaction ledger</h1>
    <p class="page-intro-sub">Audit deposits, withdrawals, bets, wins and adjustments.</p>
  </div>
  <div class="page-intro-actions">
    <button class="btn btn-primary btn-sm" type="button" id="tx-refresh"><?= icon('refresh', 'icon icon-sm') ?> Refresh</button>
  </div>
</div>

<div class="stat-strip anim-up delay-1" id="tx-stats">
  <div class="stat-chip green"><span>Total credited</span><strong id="stat-credit">—</strong></div>
  <div class="stat-chip red"><span>Total debited</span><strong id="stat-debit">—</strong></div>
  <div class="stat-chip brand"><span>Credited today</span><strong id="stat-credit-today">—</strong></div>
  <div class="stat-chip gold"><span>Debited today</span><strong id="stat-debit-today">—</strong></div>
</div>

<div class="panel anim-up delay-1">
  <div class="toolbar">
    <div class="search-box">
      <span class="input-icon"><?= icon('search', 'icon icon-sm') ?></span>
      <input class="input" id="tx-search" type="search" placeholder="Search user, reference or note…">
    </div>
    <div class="filter-tabs" id="tx-type-tabs">
      <button class="filter-tab active" type="button" data-filter="all">All</button>
      <button class="filter-tab" type="button" data-filter="deposit">Deposits</button>
      <button class="filter-tab" type="button" data-filter="withdraw">Withdrawals</button>
      <button class="filter-tab" type="button" data-filter="bet">Bets</button>
      <button class="filter-tab" type="button" data-filter="win">Wins</button>
      <button class="filter-tab" type="button" data-filter="bonus">Bonuses</button>
    </div>
    <span class="toolbar-meta" id="tx-count">— records</span>
  </div>
  <div class="table-wrap">
    <table class="data-table" id="tx-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>User</th>
          <th>Type</th>
          <th>Amount</th>
          <th>Balance after</th>
          <th>Reference</th>
          <th>When</th>
        </tr>
      </thead>
      <tbody id="tx-tbody">
        <tr><td colspan="7" class="table-empty"><strong>Loading…</strong>Fetching ledger.</td></tr>
      </tbody>
    </table>
  </div>
  <div class="table-footer">
    <span id="tx-page-meta">Page 1</span>
    <div class="pager" id="tx-pager"></div>
  </div>
</div>

<script>
(function () {
  'use strict';

  const state = { page: 1, pageSize: 40, type: 'all', query: '', total: 0 };

  const creditTypes = ['deposit', 'win', 'refund', 'bonus'];

  function typeBadge(type) {
    const map = {
      deposit: 'badge-success', withdraw: 'badge-warning', bet: 'badge-neutral',
      win: 'badge-gold', refund: 'badge-info', bonus: 'badge-brand', adjust: 'badge-neutral',
    };
    return '<span class="badge ' + (map[type] || 'badge-neutral') + '">' + esc(type) + '</span>';
  }

  function renderRows(rows) {
    const tbody = document.getElementById('tx-tbody');
    if (!rows || !rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="table-empty"><strong>No transactions</strong>Nothing matches these filters.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (tx) {
      const credit = creditTypes.indexOf(tx.type) !== -1;
      return '<tr data-row data-status="' + esc(tx.type) + '">'
        + '<td class="cell-mono">#' + tx.id + '</td>'
        + '<td><div class="table-user"><span class="avatar avatar-sm">' + esc((tx.username || '?').slice(0, 1).toUpperCase()) + '</span>'
        + '<div class="table-user-info"><strong>' + esc(tx.username) + '</strong><span>User #' + tx.user_id + '</span></div></div></td>'
        + '<td>' + typeBadge(tx.type) + '</td>'
        + '<td class="cell-strong ' + (credit ? 'text-green' : 'text-red') + '">' + (credit ? '+' : '−') + fmtInr(tx.amount) + '</td>'
        + '<td class="cell-mono">' + fmtInr(tx.balance_after) + '</td>'
        + '<td class="cell-muted">' + esc(tx.ref_id || tx.note || '—') + '</td>'
        + '<td class="cell-muted">' + fmtDateTime(tx.created_at) + '</td>'
        + '</tr>';
    }).join('');
  }

  function renderPager() {
    const pages = Math.max(1, Math.ceil(state.total / state.pageSize));
    const pager = document.getElementById('tx-pager');
    let html = '<button class="pager-btn" data-page="prev" ' + (state.page <= 1 ? 'disabled' : '') + '>‹</button>';
    const start = Math.max(1, state.page - 2);
    const end = Math.min(pages, start + 4);
    for (let i = start; i <= end; i++) {
      html += '<button class="pager-btn ' + (i === state.page ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
    }
    html += '<button class="pager-btn" data-page="next" ' + (state.page >= pages ? 'disabled' : '') + '>›</button>';
    pager.innerHTML = html;
    document.getElementById('tx-page-meta').textContent = 'Page ' + state.page + ' of ' + pages;
    document.getElementById('tx-count').textContent = fmtNumber(state.total) + ' records';
  }

  async function loadTx() {
    const btn = document.getElementById('tx-refresh');
    if (btn) btn.classList.add('loading');
    const data = await request('/admin/transactions?type=' + encodeURIComponent(state.type) + '&q=' + encodeURIComponent(state.query) + '&page=' + state.page + '&limit=' + state.pageSize);
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) {
      showToast((data && data.message) || 'Could not load ledger', 'error');
      return;
    }
    state.total = data.total || 0;
    renderRows(data.transactions || []);
    renderPager();
    const s = data.summary || {};
    document.getElementById('stat-credit').textContent = fmtInr(s.credit || 0);
    document.getElementById('stat-debit').textContent = fmtInr(s.debit || 0);
    document.getElementById('stat-credit-today').textContent = fmtInr(s.today_credit || 0);
    document.getElementById('stat-debit-today').textContent = fmtInr(s.today_debit || 0);
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadTx();
    document.getElementById('tx-refresh').addEventListener('click', loadTx);
    document.getElementById('tx-search').addEventListener('input', function (e) {
      state.query = e.target.value.trim();
      state.page = 1;
      clearTimeout(window.__txSearchTimer);
      window.__txSearchTimer = setTimeout(loadTx, 260);
    });
    document.getElementById('tx-type-tabs').addEventListener('click', function (e) {
      const btn = e.target.closest('[data-filter]');
      if (!btn) return;
      document.querySelectorAll('#tx-type-tabs [data-filter]').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      state.type = btn.getAttribute('data-filter');
      state.page = 1;
      loadTx();
    });
    document.getElementById('tx-pager').addEventListener('click', function (e) {
      const btn = e.target.closest('[data-page]');
      if (!btn || btn.disabled) return;
      const value = btn.getAttribute('data-page');
      const pages = Math.max(1, Math.ceil(state.total / state.pageSize));
      if (value === 'prev') state.page = Math.max(1, state.page - 1);
      else if (value === 'next') state.page = Math.min(pages, state.page + 1);
      else state.page = parseInt(value, 10);
      loadTx();
    });
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>