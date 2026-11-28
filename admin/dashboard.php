<?php
// admin/dashboard.php — Operations dashboard
$pageTitle = 'Dashboard';
$pageSub = 'Live platform health, revenue and player activity';
$activeAdminNav = 'dashboard';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Operations overview</h1>
    <p class="page-intro-sub">Everything happening on LuckyX right now, in one place.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost btn-sm" href="/Game/admin/result-control.php"><?= icon('target', 'icon icon-sm') ?> Result control</a>
    <button class="btn btn-primary btn-sm" type="button" id="dash-refresh"><?= icon('refresh', 'icon icon-sm') ?> Refresh</button>
  </div>
</div>

<div class="kpi-grid anim-up delay-1">
  <div class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-icon"><?= icon('users', 'icon', 18) ?></span>
      <span class="kpi-delta up" id="kpi-users-delta">—</span>
    </div>
    <div class="kpi-label">Total players</div>
    <div class="kpi-value" id="kpi-users">—</div>
    <div class="kpi-foot" id="kpi-users-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-icon green"><?= icon('wallet', 'icon', 18) ?></span>
      <span class="badge badge-success">Live</span>
    </div>
    <div class="kpi-label">Player wallets</div>
    <div class="kpi-value" id="kpi-balance">—</div>
    <div class="kpi-foot">Combined available balance</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-icon gold"><?= icon('credit-card', 'icon', 18) ?></span>
      <span class="kpi-delta" id="kpi-deposits-delta">—</span>
    </div>
    <div class="kpi-label">Deposits today</div>
    <div class="kpi-value" id="kpi-deposits">—</div>
    <div class="kpi-foot" id="kpi-deposits-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-icon red"><?= icon('banknote', 'icon', 18) ?></span>
      <span class="badge badge-warning" id="kpi-pending-badge">—</span>
    </div>
    <div class="kpi-label">Pending payouts</div>
    <div class="kpi-value" id="kpi-pending">—</div>
    <div class="kpi-foot" id="kpi-pending-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-icon cyan"><?= icon('activity', 'icon', 18) ?></span>
      <span class="kpi-delta" id="kpi-wagered-delta">—</span>
    </div>
    <div class="kpi-label">Wagered today</div>
    <div class="kpi-value" id="kpi-wagered">—</div>
    <div class="kpi-foot" id="kpi-wagered-foot">Loading…</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-top">
      <span class="kpi-icon violet"><?= icon('trend-up', 'icon', 18) ?></span>
      <span class="badge badge-brand">All time</span>
    </div>
    <div class="kpi-label">Gross revenue</div>
    <div class="kpi-value" id="kpi-revenue">—</div>
    <div class="kpi-foot" id="kpi-revenue-foot">Wagered minus payouts</div>
  </div>
</div>

<div class="grid-2 anim-up delay-2">
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Revenue &amp; activity</div>
        <div class="panel-sub">Last 7 days of wagering, payouts and deposits</div>
      </div>
      <div class="panel-actions">
        <span class="badge badge-brand">7D</span>
      </div>
    </div>
    <div class="panel-body">
      <div class="chart-wrap" id="activity-chart">
        <div class="empty-state"><div class="empty-title">Loading chart…</div></div>
      </div>
    </div>
    <div class="chart-legend">
      <span class="legend-item"><span class="legend-dot brand"></span> Wagered</span>
      <span class="legend-item"><span class="legend-dot cyan"></span> Payouts</span>
      <span class="legend-item"><span class="legend-dot green"></span> Deposits</span>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Live round</div>
        <div class="panel-sub">Color prediction engine</div>
      </div>
      <span class="badge badge-success badge-dot" id="live-round-badge">Live</span>
    </div>
    <div class="panel-body">
      <div class="live-round-card">
        <span class="kpi-icon" style="width:42px;height:42px;"><?= icon('dice', 'icon', 20) ?></span>
        <div class="live-round-info">
          <strong id="live-round-period">#------</strong>
          <span id="live-round-status">Betting open</span>
        </div>
        <div class="live-round-timer" id="live-round-timer">--:--</div>
      </div>
      <div class="forced-status" id="forced-status">
        <?= icon('info', 'icon icon-sm') ?>
        <span>No forced result — the round will settle normally.</span>
      </div>
      <div class="section-head" style="margin-top:4px;">
        <span class="panel-title" style="font-size:11px;">Recent results</span>
        <a class="section-link" href="/Game/admin/result-control.php">Control <?= icon('chevron-right', 'icon icon-xs') ?></a>
      </div>
      <div class="h-scroll" id="live-recent-results" style="padding-top:2px;">
        <span class="fs-11 text-muted">Loading…</span>
      </div>
      <div class="divider"></div>
      <div class="section-head" style="margin-bottom:8px;">
        <span class="panel-title" style="font-size:11px;">Last 50 colors</span>
        <span class="fs-11 text-muted" id="color-total">0 rounds</span>
      </div>
      <div class="donut-wrap" style="padding-bottom:0;">
        <div class="donut" id="color-donut" style="background:conic-gradient(var(--green) 0deg 0deg, rgba(148,163,184,.14) 0deg 360deg);">
          <div class="donut-center"><strong id="color-red-pct">0%</strong><span>Red share</span></div>
        </div>
        <div class="donut-legend">
          <div class="donut-legend-row"><span class="legend-dot" style="background:var(--red)"></span> Red <strong id="color-red">0</strong></div>
          <div class="donut-legend-row"><span class="legend-dot" style="background:var(--green)"></span> Green <strong id="color-green">0</strong></div>
          <div class="donut-legend-row"><span class="legend-dot" style="background:var(--violet)"></span> Violet <strong id="color-violet">0</strong></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="grid-2-even anim-up delay-2">
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Recent transactions</div>
        <div class="panel-sub">Latest wallet movements</div>
      </div>
      <a class="section-link" href="/Game/admin/transactions.php">View all <?= icon('chevron-right', 'icon icon-xs') ?></a>
    </div>
    <div class="panel-body panel-body-flush">
      <div class="activity-list" id="recent-transactions" style="padding:0 18px;">
        <div class="empty-state"><div class="empty-title">Loading…</div></div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Pending withdrawals</div>
        <div class="panel-sub">Requests waiting for review</div>
      </div>
      <a class="section-link" href="/Game/admin/withdrawals.php">Review <?= icon('chevron-right', 'icon icon-xs') ?></a>
    </div>
    <div class="panel-body panel-body-flush">
      <div class="activity-list" id="pending-withdrawals" style="padding:0 18px;">
        <div class="empty-state"><div class="empty-title">Loading…</div></div>
      </div>
    </div>
  </div>
</div>

<div class="grid-2-even anim-up delay-3">
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Top players</div>
        <div class="panel-sub">Highest wallet balances</div>
      </div>
      <a class="section-link" href="/Game/admin/users.php">All players <?= icon('chevron-right', 'icon icon-xs') ?></a>
    </div>
    <div class="panel-body panel-body-flush">
      <div class="activity-list" id="top-players" style="padding:0 18px;">
        <div class="empty-state"><div class="empty-title">Loading…</div></div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Latest bets</div>
        <div class="panel-sub">Live wagers across the platform</div>
      </div>
      <a class="section-link" href="/Game/admin/transactions.php">Ledger <?= icon('chevron-right', 'icon icon-xs') ?></a>
    </div>
    <div class="panel-body panel-body-flush">
      <div class="activity-list" id="recent-bets" style="padding:0 18px;">
        <div class="empty-state"><div class="empty-title">Loading…</div></div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  let dashData = null;
  let timerEndsAt = 0;
  let serverOffset = 0;

  function deltaHtml(value) {
    if (value === null || typeof value === 'undefined') return '<span class="kpi-delta">—</span>';
    const up = Number(value) >= 0;
    return '<span class="kpi-delta ' + (up ? 'up' : 'down') + '">'
      + (up ? '▲' : '▼') + ' ' + Math.abs(Number(value)).toFixed(1) + '%</span>';
  }

  function setDelta(id, value) {
    const el = document.getElementById(id);
    if (el) el.outerHTML = deltaHtml(value).replace('class="kpi-delta', 'id="' + id + '" class="kpi-delta');
  }

  function txnTypeIcon(type) {
    const credit = ['deposit', 'win', 'refund', 'bonus'].indexOf(type) !== -1;
    const paths = {
      deposit: '<path d="M17 7 7 17"/><path d="M17 17H7V7"/>',
      withdraw: '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
      bet: '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M16 8h.01"/><path d="M8 8h.01"/><path d="M8 16h.01"/><path d="M16 16h.01"/><path d="M12 12h.01"/>',
      win: '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
      refund: '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
      bonus: '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/>',
      adjust: '<line x1="4" x2="4" y1="21" y2="14"/><line x1="4" x2="4" y1="10" y2="3"/><line x1="12" x2="12" y1="21" y2="12"/><line x1="12" x2="12" y1="8" y2="3"/><line x1="20" x2="20" y1="21" y2="16"/><line x1="20" x2="20" y1="12" y2="3"/>',
    };
    return '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (paths[type] || paths.bet) + '</svg>';
  }

  function renderTransactions(rows) {
    const wrap = document.getElementById('recent-transactions');
    if (!rows || !rows.length) {
      wrap.innerHTML = '<div class="empty-state"><div class="empty-title">No transactions yet</div><div class="empty-text">Wallet activity will appear here.</div></div>';
      return;
    }
    wrap.innerHTML = rows.map(function (tx) {
      const credit = ['deposit', 'win', 'refund', 'bonus'].indexOf(tx.type) !== -1;
      return '<div class="activity-row">'
        + '<span class="activity-icon ' + (credit ? 'credit' : 'debit') + '">' + txnTypeIcon(tx.type) + '</span>'
        + '<div class="activity-info"><strong>' + esc(tx.username) + '</strong><span>' + esc(tx.type) + ' · ' + timeAgo(tx.created_at) + '</span></div>'
        + '<div class="activity-meta"><strong class="' + (credit ? 'credit' : 'debit') + '">' + (credit ? '+' : '−') + fmtInr(tx.amount) + '</strong>'
        + '<span>Bal ' + fmtInr(tx.balance_after) + '</span></div></div>';
    }).join('');
  }

  function renderPending(rows) {
    const wrap = document.getElementById('pending-withdrawals');
    if (!rows || !rows.length) {
      wrap.innerHTML = '<div class="empty-state"><div class="empty-title">All caught up</div><div class="empty-text">No withdrawals waiting for review.</div></div>';
      return;
    }
    wrap.innerHTML = rows.map(function (w) {
      return '<div class="activity-row">'
        + '<span class="activity-icon gold">' + txnTypeIcon('withdraw') + '</span>'
        + '<div class="activity-info"><strong>' + esc(w.username) + '</strong><span>Request #' + w.id + ' · ' + timeAgo(w.created_at) + '</span></div>'
        + '<div class="activity-meta"><strong>' + fmtInr(w.amount) + '</strong><span class="text-gold">Pending</span></div></div>';
    }).join('');
  }

  function renderTopPlayers(rows) {
    const wrap = document.getElementById('top-players');
    if (!rows || !rows.length) {
      wrap.innerHTML = '<div class="empty-state"><div class="empty-title">No players yet</div></div>';
      return;
    }
    wrap.innerHTML = rows.map(function (player, index) {
      return '<div class="activity-row">'
        + '<span class="rank-pos">' + (index + 1) + '</span>'
        + '<span class="avatar avatar-sm">' + esc((player.username || '?').slice(0, 1).toUpperCase()) + '</span>'
        + '<div class="activity-info"><strong>' + esc(player.username) + '</strong><span>Player balance</span></div>'
        + '<div class="activity-meta"><strong class="text-green">' + fmtInr(player.balance) + '</strong></div></div>';
    }).join('');
  }

  function renderRecentBets(rows) {
    const wrap = document.getElementById('recent-bets');
    if (!rows || !rows.length) {
      wrap.innerHTML = '<div class="empty-state"><div class="empty-title">No bets yet</div></div>';
      return;
    }
    wrap.innerHTML = rows.map(function (bet) {
      const tone = bet.status === 'won' ? 'credit' : bet.status === 'lost' ? 'debit' : 'brand';
      return '<div class="activity-row">'
        + '<span class="activity-icon ' + tone + '">' + txnTypeIcon('bet') + '</span>'
        + '<div class="activity-info"><strong>' + esc(bet.username) + ' · ' + esc(String(bet.selection).toUpperCase()) + '</strong>'
        + '<span>Round #' + String(bet.round_no).padStart(6, '0') + ' · ' + timeAgo(bet.created_at) + '</span></div>'
        + '<div class="activity-meta"><strong>' + fmtInr(bet.amount) + '</strong><span class="' + (bet.status === 'won' ? 'credit' : bet.status === 'lost' ? 'debit' : 'text-gold') + '">' + esc(bet.status) + '</span></div></div>';
    }).join('');
  }

  function renderLive(data) {
    const live = data.live_round;
    if (!live) return;
    document.getElementById('live-round-period').textContent = '#' + String(live.round_no).padStart(6, '0');
    document.getElementById('live-round-status').textContent = live.status === 'betting' ? 'Betting open · accepting wagers' : 'Round closed · settling';
    if (live.betting_ends_at_iso) {
      timerEndsAt = new Date(live.betting_ends_at_iso).getTime();
    }
    const recent = data.latest_rounds.filter(function (r) { return r.result; }).slice(0, 6);
    const wrap = document.getElementById('live-recent-results');
    wrap.innerHTML = recent.length ? recent.map(function (r) {
      return '<span class="ball ball-sm ' + ballClass(r.result.color) + '" title="Round ' + r.round_no + '">' + esc(r.result.number) + '</span>';
    }).join('') : '<span class="fs-11 text-muted">No completed rounds yet.</span>';

    const forced = data.forced_result;
    const forcedEl = document.getElementById('forced-status');
    if (forced) {
      forcedEl.classList.add('active');
      forcedEl.innerHTML = '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>'
        + '<span>Forced result active: <strong>#' + forced.number + ' · ' + esc(forced.color) + ' · ' + esc(forced.size) + '</strong> — applies to the next settled round.</span>';
    } else {
      forcedEl.classList.remove('active');
      forcedEl.innerHTML = '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>'
        + '<span>No forced result — the round will settle normally.</span>';
    }
  }

  function renderColors(mix) {
    const total = (mix.red || 0) + (mix.green || 0) + (mix.violet || 0);
    document.getElementById('color-red').textContent = mix.red || 0;
    document.getElementById('color-green').textContent = mix.green || 0;
    document.getElementById('color-violet').textContent = mix.violet || 0;
    document.getElementById('color-total').textContent = total + ' rounds';
    const redPct = total ? Math.round((mix.red / total) * 100) : 0;
    document.getElementById('color-red-pct').textContent = redPct + '%';
    if (!total) return;
    const redDeg = (mix.red / total) * 360;
    const greenDeg = redDeg + (mix.green / total) * 360;
    document.getElementById('color-donut').style.background =
      'conic-gradient(var(--red) 0deg ' + redDeg + 'deg, var(--green) ' + redDeg + 'deg ' + greenDeg + 'deg, var(--violet) ' + greenDeg + 'deg 360deg)';
  }

  function renderKpis(k) {
    document.getElementById('kpi-users').textContent = fmtNumber(k.total_users);
    document.getElementById('kpi-users-foot').innerHTML = '<strong>' + fmtNumber(k.active_users) + '</strong> active · ' + fmtNumber(k.blocked_users) + ' blocked';
    setDelta('kpi-users-delta', k.users_delta);
    document.getElementById('kpi-balance').textContent = fmtInr(k.total_balance);
    document.getElementById('kpi-deposits').textContent = fmtInr(k.today_deposits);
    document.getElementById('kpi-deposits-foot').innerHTML = 'Lifetime <strong>' + fmtInr(k.total_deposits) + '</strong>';
    setDelta('kpi-deposits-delta', k.deposit_delta);
    document.getElementById('kpi-pending').textContent = fmtNumber(k.pending_withdrawals);
    document.getElementById('kpi-pending-foot').innerHTML = '<strong>' + fmtInr(k.pending_withdrawal_amount) + '</strong> awaiting review';
    document.getElementById('kpi-pending-badge').textContent = k.pending_withdrawals > 0 ? 'Action needed' : 'Clear';
    document.getElementById('kpi-wagered').textContent = fmtInr(k.today_wagered);
    document.getElementById('kpi-wagered-foot').innerHTML = fmtNumber(k.today_bets) + ' bets · payouts <strong>' + fmtInr(k.today_payout) + '</strong>';
    setDelta('kpi-wagered-delta', k.wagered_delta);
    document.getElementById('kpi-revenue').textContent = fmtInr(k.gross_revenue);
    document.getElementById('kpi-revenue-foot').textContent = 'Wagered ' + fmtInr(k.total_wagered) + ' · paid ' + fmtInr(k.total_payout);
  }

  function tickTimer() {
    const el = document.getElementById('live-round-timer');
    if (!el || !timerEndsAt) return;
    const left = Math.max(0, Math.floor((timerEndsAt - (Date.now() + serverOffset)) / 1000));
    el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  }

  async function loadDashboard() {
    const btn = document.getElementById('dash-refresh');
    if (btn) btn.classList.add('loading');
    const data = await request('/admin/dashboard');
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) {
      showToast((data && data.message) || 'Could not load dashboard', 'error');
      return;
    }
    dashData = data;
    if (data.server_now) serverOffset = new Date(data.server_now).getTime() - Date.now();
    renderKpis(data.kpis);
    Admin.renderAreaChart(document.getElementById('activity-chart'), data.activity);
    renderLive(data);
    renderColors(data.color_mix);
    renderTransactions(data.recent_transactions);
    renderPending(data.pending_withdrawals_list);
    renderTopPlayers(data.top_players);
    renderRecentBets(data.recent_bets);
    tickTimer();
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadDashboard();
    document.getElementById('dash-refresh').addEventListener('click', loadDashboard);
    setInterval(tickTimer, 500);
    setInterval(loadDashboard, 60000);
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
