<?php
// user/history.php — Personal bet history and performance
$pageTitle = 'Bet History';
$activeNav = 'history';
require_once __DIR__ . '/includes/head.php';
?><a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a><div class="page-head anim-up">
  <div>
    <span class="page-kicker"><?= icon('history', 'icon icon-xs') ?> Player ledger · Royale Club</span>
    <h1 class="page-title">Bet History</h1>
    <p class="page-sub">Every hand, every round, all in one place.</p>
  </div>
  <button class="icon-btn" type="button" id="history-refresh" title="Refresh" aria-label="Refresh history"><?= icon('refresh', 'icon icon-sm') ?></button>
</div>

<div class="summary-grid anim-up delay-1">
  <div class="summary-card brand">
    <div class="summary-label">Total staked</div>
    <div class="summary-value" id="summary-staked">₹0.00</div>
    <div class="summary-hint" id="summary-bets">0 bets placed</div>
  </div>
  <div class="summary-card green">
    <div class="summary-label">Total won</div>
    <div class="summary-value" id="summary-won">₹0.00</div>
    <div class="summary-hint" id="summary-wins">0 winning bets</div>
  </div>
  <div class="summary-card gold">
    <div class="summary-label">Net profit</div>
    <div class="summary-value" id="summary-net">₹0.00</div>
    <div class="summary-hint" id="summary-net-hint">Winnings minus stakes</div>
  </div>
  <div class="summary-card">
    <div class="summary-label">Win rate</div>
    <div class="summary-value" id="summary-rate">0%</div>
    <div class="summary-hint">Across settled bets</div>
  </div>
</div>

<div class="tabs anim-up delay-2" id="history-tabs">
  <button class="tab active" type="button" data-history-status="all">All</button>
  <button class="tab" type="button" data-history-status="won">Won</button>
  <button class="tab" type="button" data-history-status="lost">Lost</button>
  <button class="tab" type="button" data-history-status="pending">Pending</button>
</div>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title" id="history-title">All bets</h2>
    <span class="fs-11 text-muted" id="history-meta">—</span>
  </div>
  <div id="history-list">
    <div class="empty-state"><div class="empty-title">Loading your bets…</div></div>
  </div>
  <button class="btn btn-ghost btn-block" type="button" id="history-more" style="margin-top:12px;" hidden>Load more</button>
</section>

<script>
(function () {
  'use strict';

  const state = { status: 'all', page: 1, pages: 1, loading: false };
  const titles = { all: 'All bets', won: 'Winning bets', lost: 'Lost bets', pending: 'Pending bets' };

  function selectionLabel(selection) {
    return WX.selectionLabel(selection);
  }

  function selectionTone(selection) {
    return WX.selectionTone(selection);
  }

  function betCard(bet) {
    const result = bet.result || null;
    const status = bet.status || 'pending';
    const tone = status === 'won' ? 'text-green' : status === 'lost' ? 'text-red' : 'text-gold';
    const resultBall = result
      ? '<span class="ball ball-sm ' + WX.ballClass(result.color) + '">' + esc(result.number) + '</span>'
      : '<span class="badge badge-neutral">Awaiting result</span>';
    const payout = Number(bet.payout || 0);
    return '<div class="bet-card">'
      + '<div class="bet-card-top">'
      + '<span class="my-bet-sel ' + selectionTone(bet.selection) + '">' + esc(selectionLabel(bet.selection)) + '</span>'
      + '<div class="bet-card-info"><strong>' + fmtInr(bet.amount) + ' stake</strong>'
      + '<span>Round #' + String(bet.round_no || bet.round_id || 0).padStart(6, '0') + ' · ' + fmtDateTime(bet.created_at) + '</span></div>'
      + '<div class="bet-card-right"><strong class="' + tone + '">' + (status === 'won' ? '+' + fmtInr(payout) : status === 'lost' ? '−' + fmtInr(bet.amount) : fmtInr(bet.amount)) + '</strong>'
      + '<span class="' + tone + '">' + esc(status) + '</span></div>'
      + '</div>'
      + '<div class="bet-card-meta"><span>Result ' + resultBall + '</span>'
      + '<span>' + (result ? esc(result.color) + ' · ' + esc(result.size) : 'Round in progress') + '</span></div>'
      + '</div>';
  }

  function renderBets(bets) {
    const list = document.getElementById('history-list');
    if (!bets.length) {
      list.innerHTML = '<div class="empty-state"><div class="empty-icon">'
        + '<svg class="icon icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg></div>'
        + '<div class="empty-title">No bets in this view</div>'
        + '<div class="empty-text">Try another filter or join the next round.</div>'
        + '<a class="btn btn-primary btn-sm" href="/Game/user/game.php" style="margin-top:8px;">Play now</a></div>';
      return;
    }
    list.innerHTML = bets.map(betCard).join('');
  }

  function updateSummary(summary) {
    if (!summary) return;
    document.getElementById('summary-staked').textContent = fmtInr(summary.staked || 0);
    document.getElementById('summary-won').textContent = fmtInr(summary.payout || 0);
    const net = Number(summary.net || 0);
    const netEl = document.getElementById('summary-net');
    netEl.textContent = (net >= 0 ? '+' : '−') + fmtInr(Math.abs(net));
    netEl.style.color = net >= 0 ? 'var(--green)' : 'var(--red)';
    document.getElementById('summary-net-hint').textContent = net >= 0 ? 'Profit so far' : 'Down so far';
    document.getElementById('summary-bets').textContent = (summary.total || 0) + ' bets placed';
    document.getElementById('summary-wins').textContent = (summary.wins || 0) + ' winning bets';
    document.getElementById('summary-rate').textContent = (summary.win_rate || 0) + '%';
  }

  async function loadBets(append) {
    if (state.loading) return;
    state.loading = true;
    const btn = document.getElementById('history-refresh');
    if (btn) btn.classList.add('loading');
    const data = await request('/user/history?action=bets&status=' + encodeURIComponent(state.status) + '&page=' + state.page);
    state.loading = false;
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) {
      showToast((data && data.message) || 'Could not load history', 'error');
      return;
    }
    state.pages = data.pages || 1;
    document.getElementById('history-title').textContent = titles[state.status] || 'Bets';
    document.getElementById('history-meta').textContent = (data.total || 0) + ' records';
    updateSummary(data.summary);

    if (append && state.page > 1) {
      const current = document.getElementById('history-list');
      const cards = data.bets.map(betCard).join('');
      if (cards) current.insertAdjacentHTML('beforeend', cards);
    } else {
      renderBets(data.bets || []);
    }
    document.getElementById('history-more').hidden = state.page >= state.pages;
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof loadBalance === 'function') loadBalance();
    loadBets(false);
    document.getElementById('history-refresh').addEventListener('click', function () {
      state.page = 1;
      loadBets(false);
    });
    document.getElementById('history-tabs').addEventListener('click', function (event) {
      const btn = event.target.closest('[data-history-status]');
      if (!btn) return;
      state.status = btn.getAttribute('data-history-status');
      state.page = 1;
      document.querySelectorAll('[data-history-status]').forEach(function (b) { b.classList.toggle('active', b === btn); });
      document.getElementById('history-list').innerHTML = '<div class="empty-state"><div class="empty-title">Loading your bets…</div></div>';
      loadBets(false);
    });
    document.getElementById('history-more').addEventListener('click', function () {
      state.page += 1;
      loadBets(true);
    });
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
