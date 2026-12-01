<?php
// admin/reports.php — Real-time reports & analytics
$pageTitle = 'Reports';
$pageSub = 'New users, deposits, withdrawals and bet history';
$activeAdminNav = 'reports';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Reports &amp; analytics</h1>
    <p class="page-intro-sub">Real-time platform activity, date-wise.</p>
  </div>
  <div class="page-intro-actions">
    <button class="btn btn-primary btn-sm" type="button" id="rep-refresh"><?= icon('refresh','icon icon-sm') ?> Refresh</button>
  </div>
</div>

<!-- Date filter -->
<div class="panel anim-up delay-1" style="margin-bottom:16px;">
  <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;padding:14px 16px;">
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
      <button class="filter-tab active" type="button" data-range="today">Today</button>
      <button class="filter-tab" type="button" data-range="yesterday">Yesterday</button>
      <button class="filter-tab" type="button" data-range="7">Last 7 days</button>
      <button class="filter-tab" type="button" data-range="30">Last 30 days</button>
      <button class="filter-tab" type="button" data-range="custom">Custom</button>
    </div>
    <div id="custom-range" style="display:none;gap:6px;align-items:center;">
      <input class="input" type="date" id="rep-from" style="max-width:150px;">
      <span style="color:var(--muted);">to</span>
      <input class="input" type="date" id="rep-to" style="max-width:150px;">
      <button class="btn btn-ghost btn-sm" type="button" id="rep-apply">Apply</button>
    </div>
    <span class="toolbar-meta" id="rep-range-label" style="margin-left:auto;">—</span>
  </div>
</div>

<!-- KPI cards -->
<div class="kpi-grid anim-up delay-1" style="margin-bottom:16px;">
  <div class="kpi-card">
    <div class="kpi-top"><span class="kpi-icon"><?= icon('users','icon',18) ?></span></div>
    <div class="kpi-label">New users today</div>
    <div class="kpi-value" id="kpi-new-users">—</div>
    <div class="kpi-foot" id="kpi-new-users-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top"><span class="kpi-icon green"><?= icon('wallet','icon',18) ?></span></div>
    <div class="kpi-label">Deposits today</div>
    <div class="kpi-value" id="kpi-deposits">—</div>
    <div class="kpi-foot" id="kpi-deposits-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top"><span class="kpi-icon red"><?= icon('banknote','icon',18) ?></span></div>
    <div class="kpi-label">Withdrawals today</div>
    <div class="kpi-value" id="kpi-withdrawals">—</div>
    <div class="kpi-foot" id="kpi-withdrawals-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top"><span class="kpi-icon cyan"><?= icon('activity','icon',18) ?></span></div>
    <div class="kpi-label">Wagered today</div>
    <div class="kpi-value" id="kpi-wagered">—</div>
    <div class="kpi-foot" id="kpi-wagered-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top"><span class="kpi-icon gold"><?= icon('trophy','icon',18) ?></span></div>
    <div class="kpi-label">Wins today</div>
    <div class="kpi-value" id="kpi-wins">—</div>
    <div class="kpi-foot">Total payouts</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top"><span class="kpi-icon violet"><?= icon('users','icon',18) ?></span></div>
    <div class="kpi-label">Total players</div>
    <div class="kpi-value" id="kpi-total-users">—</div>
    <div class="kpi-foot" id="kpi-total-users-foot">Loading…</div>
  </div>
</div>

<!-- New user banner -->
<div class="panel anim-up delay-2" id="new-user-banner" style="margin-bottom:16px;display:none;">
  <div style="display:flex;align-items:center;gap:12px;padding:14px 16px;">
    <span class="kpi-icon green"><?= icon('users','icon',18) ?></span>
    <div>
      <strong id="new-user-banner-text">New user registered today!</strong>
      <div style="font-size:11px;color:var(--muted);" id="new-user-banner-sub"></div>
    </div>
  </div>
</div>

<!-- Tabs -->
<div class="panel anim-up delay-2">
  <div id="rep-tabs" style="display:flex;flex-wrap:wrap;gap:6px;padding:12px 16px;border-bottom:1px solid var(--line);">
    <button class="filter-tab active" type="button" data-tab="new-users">New users</button>
    <button class="filter-tab" type="button" data-tab="deposits">Deposits by date</button>
    <button class="filter-tab" type="button" data-tab="withdrawals">Withdrawals by date</button>
    <button class="filter-tab" type="button" data-tab="bets">Bet history</button>
    <button class="filter-tab" type="button" data-tab="live">Live bets</button>
    <span class="toolbar-meta" id="rep-count" style="margin-left:auto;">—</span>
  </div>

  <div id="tab-new-users" style="padding:0;">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>Username</th><th>Email</th><th>Phone</th><th>Balance</th><th>Registered</th></tr></thead>
        <tbody id="new-users-tbody"><tr><td colspan="6" class="table-empty">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>

  <div id="tab-deposits" style="display:none;">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Transactions</th><th>Total amount</th></tr></thead>
        <tbody id="deposits-tbody"><tr><td colspan="3" class="table-empty">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>

  <div id="tab-withdrawals" style="display:none;">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Transactions</th><th>Total amount</th></tr></thead>
        <tbody id="withdrawals-tbody"><tr><td colspan="3" class="table-empty">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>

  <div id="tab-bets" style="display:none;">
    <div style="display:flex;flex-wrap:wrap;gap:8px;padding:12px 16px;border-bottom:1px solid var(--line);">
      <select class="select" id="bet-game" style="max-width:160px;"><option value="">All games</option><option value="color_prediction">Color Prediction</option><option value="coinflip">Coin Flip</option><option value="aviator">Aviator</option></select>
      <select class="select" id="bet-status" style="max-width:140px;"><option value="">All statuses</option><option value="won">Won</option><option value="lost">Lost</option><option value="pending">Pending</option></select>
      <input class="input" id="bet-user" placeholder="Username…" style="max-width:160px;">
      <button class="btn btn-ghost btn-sm" type="button" id="bet-apply">Apply</button>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>User</th><th>Game</th><th>Round</th><th>Selection</th><th>Amount</th><th>Payout</th><th>Status</th><th>When</th></tr></thead>
        <tbody id="bets-tbody"><tr><td colspan="9" class="table-empty">Loading…</td></tr></tbody>
      </table>
    </div>
    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 16px;">
      <span id="bets-page-meta" style="font-size:11px;color:var(--muted);">Page 1</span>
      <div style="display:flex;gap:6px;">
        <button class="btn btn-ghost btn-sm" type="button" id="bets-prev">Prev</button>
        <button class="btn btn-ghost btn-sm" type="button" id="bets-next">Next</button>
      </div>
    </div>
  </div>

  <div id="tab-live" style="display:none;">
    <div style="display:flex;flex-wrap:wrap;gap:8px;padding:12px 16px;border-bottom:1px solid var(--line);align-items:center;">
      <select class="select" id="live-game" style="max-width:180px;"><option value="color_prediction">Color Prediction</option><option value="coinflip">Coin Flip</option><option value="aviator">Aviator</option></select>
      <span class="toolbar-meta" id="live-round-info">—</span>
      <span class="toolbar-meta" id="live-totals" style="margin-left:auto;">—</span>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>User</th><th>Selection</th><th>Amount</th><th>Status</th><th>When</th></tr></thead>
        <tbody id="live-tbody"><tr><td colspan="6" class="table-empty">Loading…</td></tr></tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';
  let range = 'today';
  let from = '', to = '';
  let betPage = 1;

  function fmt(n) { return (window.fmtInr ? fmtInr(n) : '₹' + Number(n||0).toFixed(2)); }
  function esc2(s){ return (window.esc ? esc(s) : String(s||'')); }

  function setRange(r) {
    range = r;
    document.querySelectorAll('[data-range]').forEach(function(b){ b.classList.toggle('active', b.getAttribute('data-range')===r); });
    const custom = document.getElementById('custom-range');
    if (r === 'custom') {
      if (custom) custom.style.display = 'flex';
      return;
    }
    if (custom) custom.style.display = 'none';
    const now = new Date();
    const pad = function(n){ return String(n).padStart(2,'0'); };
    const iso = function(d){ return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate()); };
    if (r === 'today') { from = to = iso(now); }
    else if (r === 'yesterday') { const y = new Date(now); y.setDate(y.getDate()-1); from = to = iso(y); }
    else if (r === '7') { const s = new Date(now); s.setDate(s.getDate()-6); from = iso(s); to = iso(now); }
    else if (r === '30') { const s = new Date(now); s.setDate(s.getDate()-29); from = iso(s); to = iso(now); }
    document.getElementById('rep-range-label').textContent = from + ' → ' + to;
    loadAll();
  }

  async function loadSummary() {
    const data = await request('/admin/reports?action=summary');
    if (!data || !data.success) return;
    document.getElementById('kpi-new-users').textContent = data.new_users_today;
    document.getElementById('kpi-new-users-foot').textContent = data.new_users_yesterday + ' yesterday · ' + data.new_users_30d + ' in 30d';
    document.getElementById('kpi-deposits').textContent = fmt(data.deposits_today);
    document.getElementById('kpi-deposits-foot').textContent = 'Yesterday: ' + fmt(data.deposits_yesterday);
    document.getElementById('kpi-withdrawals').textContent = fmt(data.withdrawals_today);
    document.getElementById('kpi-withdrawals-foot').textContent = 'Yesterday: ' + fmt(data.withdrawals_yesterday);
    document.getElementById('kpi-wagered').textContent = fmt(data.wagered_today);
    document.getElementById('kpi-wagered-foot').textContent = 'Wins: ' + fmt(data.wins_today);
    document.getElementById('kpi-wins').textContent = fmt(data.wins_today);
    document.getElementById('kpi-total-users').textContent = data.total_users;
    document.getElementById('kpi-total-users-foot').textContent = data.pending_deposits + ' pending deposits · ' + data.pending_withdrawals + ' pending withdrawals';
    document.getElementById('kpi-pending-wd').textContent = data.pending_withdrawals;

    const banner = document.getElementById('new-user-banner');
    if (data.new_user_today) {
      banner.style.display = 'flex';
      document.getElementById('new-user-banner-text').textContent = data.new_users_today + ' new user' + (data.new_users_today > 1 ? 's' : '') + ' registered today';
      document.getElementById('new-user-banner-sub').textContent = 'Total players: ' + data.total_users;
    } else {
      banner.style.display = 'none';
    }
  }

  async function loadNewUsers() {
    const data = await request('/admin/reports?action=new-users&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to));
    if (!data || !data.success) return;
    const tbody = document.getElementById('new-users-tbody');
    const rows = data.users || [];
    document.getElementById('rep-count').textContent = rows.length + ' users';
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="6" class="table-empty">No new users in this range.</td></tr>'; return; }
    tbody.innerHTML = rows.map(function (u) {
      return '<tr>'
        + '<td>' + u.id + '</td>'
        + '<td><strong>' + esc2(u.username) + '</strong></td>'
        + '<td>' + esc2(u.email) + '</td>'
        + '<td>' + esc2(u.phone || '—') + '</td>'
        + '<td>' + fmt(u.balance) + '</td>'
        + '<td>' + (window.fmtDateTime ? fmtDateTime(u.created_at) : u.created_at) + '</td>'
        + '</tr>';
    }).join('');
  }

  async function loadDeposits() {
    const data = await request('/admin/reports?action=deposits&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to));
    if (!data || !data.success) return;
    const tbody = document.getElementById('deposits-tbody');
    const rows = data.rows || [];
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="3" class="table-empty">No deposits in this range.</td></tr>'; return; }
    tbody.innerHTML = rows.map(function (r) {
      return '<tr><td>' + r.d + '</td><td>' + r.cnt + '</td><td>' + fmt(r.total) + '</td></tr>';
    }).join('');
  }

  async function loadWithdrawals() {
    const data = await request('/admin/reports?action=withdrawals&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to));
    if (!data || !data.success) return;
    const tbody = document.getElementById('withdrawals-tbody');
    const rows = data.rows || [];
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="3" class="table-empty">No withdrawals in this range.</td></tr>'; return; }
    tbody.innerHTML = rows.map(function (r) {
      return '<tr><td>' + r.d + '</td><td>' + r.cnt + '</td><td>' + fmt(r.total) + '</td></tr>';
    }).join('');
  }

  async function loadLive() {
    const game = document.getElementById('live-game').value;
    const data = await request('/admin/reports?action=live-bets&game=' + encodeURIComponent(game));
    if (!data || !data.success) return;
    const r = data.round || {};
    document.getElementById('live-round-info').textContent = r.id ? ('Round #' + String(r.round_no).padStart(6,'0') + ' · ' + r.status) : 'No round';
    const t = data.totals || {};
    document.getElementById('live-totals').textContent = (t.count || 0) + ' bets · Total ' + fmt(t.total || 0) + (game === 'coinflip' ? ' · H ' + fmt(t.heads||0) + ' · T ' + fmt(t.tails||0) : '');
    const tbody = document.getElementById('live-tbody');
    const rows = data.bets || [];
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="6" class="table-empty">No bets this round.</td></tr>'; return; }
    tbody.innerHTML = rows.map(function (b) {
      const badge = b.status === 'won' ? 'badge-success' : b.status === 'lost' ? 'badge-danger' : 'badge-warning';
      return '<tr>'
        + '<td>' + b.id + '</td>'
        + '<td><strong>' + esc2(b.username) + '</strong></td>'
        + '<td>' + esc2(b.selection) + '</td>'
        + '<td>' + fmt(b.amount) + '</td>'
        + '<td><span class="badge ' + badge + '">' + esc2(b.status) + '</span></td>'
        + '<td>' + (window.fmtDateTime ? fmtDateTime(b.created_at) : b.created_at) + '</td>'
        + '</tr>';
    }).join('');
  }

  async function loadBets() {
    const game = document.getElementById('bet-game').value;
    const status = document.getElementById('bet-status').value;
    const user = document.getElementById('bet-user').value.trim();
    const data = await request('/admin/reports?action=bets&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to) + '&game=' + encodeURIComponent(game) + '&status=' + encodeURIComponent(status) + '&user=' + encodeURIComponent(user) + '&page=' + betPage);
    if (!data || !data.success) return;
    const tbody = document.getElementById('bets-tbody');
    const rows = data.bets || [];
    document.getElementById('bets-page-meta').textContent = 'Page ' + data.page + ' · ' + rows.length + ' of ' + data.total;
    if (!rows.length) { tbody.innerHTML = '<tr><td colspan="9" class="table-empty">No bets in this range.</td></tr>'; return; }
    tbody.innerHTML = rows.map(function (b) {
      const badge = b.status === 'won' ? 'badge-success' : b.status === 'lost' ? 'badge-danger' : 'badge-warning';
      return '<tr>'
        + '<td>' + b.id + '</td>'
        + '<td><strong>' + esc2(b.username) + '</strong></td>'
        + '<td>' + esc2(b.game_type) + '</td>'
        + '<td>#' + String(b.round_no).padStart(6,'0') + '</td>'
        + '<td>' + esc2(b.selection) + '</td>'
        + '<td>' + fmt(b.amount) + '</td>'
        + '<td>' + fmt(b.payout) + '</td>'
        + '<td><span class="badge ' + badge + '">' + esc2(b.status) + '</span></td>'
        + '<td>' + (window.fmtDateTime ? fmtDateTime(b.created_at) : b.created_at) + '</td>'
        + '</tr>';
    }).join('');
  }

  function loadAll() {
    loadSummary();
    const activeTab = document.querySelector('#rep-tabs .filter-tab.active');
    const tab = activeTab ? activeTab.getAttribute('data-tab') : 'new-users';
    if (tab === 'new-users') loadNewUsers();
    else if (tab === 'deposits') loadDeposits();
    else if (tab === 'withdrawals') loadWithdrawals();
    else if (tab === 'bets') loadBets();
    else if (tab === 'live') loadLive();
  }

  document.addEventListener('DOMContentLoaded', function () {
    setRange('today');

    document.querySelectorAll('[data-range]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const r = btn.getAttribute('data-range');
        if (r === 'custom') {
          document.querySelectorAll('[data-range]').forEach(function(b){ b.classList.remove('active'); });
          btn.classList.add('active');
          document.getElementById('custom-range').style.display = 'flex';
          return;
        }
        setRange(r);
      });
    });
    document.getElementById('rep-apply').addEventListener('click', function () {
      from = document.getElementById('rep-from').value;
      to = document.getElementById('rep-to').value;
      if (!from || !to) { showToast('Select both dates', 'warning'); return; }
      document.getElementById('rep-range-label').textContent = from + ' → ' + to;
      loadAll();
    });

    document.querySelectorAll('#rep-tabs .filter-tab').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.querySelectorAll('#rep-tabs .filter-tab').forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
        ['new-users','deposits','withdrawals','bets','live'].forEach(function(t){
          const el = document.getElementById('tab-' + t);
          if (el) el.style.display = (t === btn.getAttribute('data-tab')) ? '' : 'none';
        });
        loadAll();
      });
    });

    document.getElementById('bet-apply').addEventListener('click', function () { betPage = 1; loadBets(); });
    document.getElementById('bets-prev').addEventListener('click', function () { if (betPage > 1) { betPage--; loadBets(); } });
    document.getElementById('bets-next').addEventListener('click', function () { betPage++; loadBets(); });
    document.getElementById('live-game').addEventListener('change', loadLive);
    document.getElementById('rep-refresh').addEventListener('click', loadAll);

    // Auto-refresh live bets every 5s when on live tab
    setInterval(function () {
      const activeTab = document.querySelector('#rep-tabs .filter-tab.active');
      if (activeTab && activeTab.getAttribute('data-tab') === 'live') loadLive();
    }, 5000);

    setInterval(loadSummary, 30000);
  });
})();
</script>

<?php require_once __DIR__ . '/includes/foot.php'; ?>
