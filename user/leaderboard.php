<?php
// user/leaderboard.php — Player rankings
$pageTitle = 'Leaderboard';
$activeNav = 'leaderboard';
require_once __DIR__ . '/includes/head.php';
?><a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a><div class="page-head anim-up">
  <div>
    <span class="page-kicker"><?= icon('trophy', 'icon icon-xs') ?> Hall of fame · Royale Club</span>
    <h1 class="page-title">Leaderboard</h1>
    <p class="page-sub">The sharpest players and biggest winners in the club.</p>
  </div>
  <button class="icon-btn" type="button" id="ranks-refresh" title="Refresh" aria-label="Refresh leaderboard"><?= icon('refresh', 'icon icon-sm') ?></button>
</div>

<div class="podium anim-up delay-1" id="podium">
  <div class="podium-item second">
    <div class="podium-avatar-wrap"><span class="avatar">—</span></div>
    <span class="podium-name">Loading</span>
    <span class="podium-amount">—</span>
    <span class="podium-rank">2</span>
  </div>
  <div class="podium-item first">
    <div class="podium-avatar-wrap">
      <span class="podium-crown"><?= icon('crown', 'icon', 24) ?></span>
      <span class="avatar avatar-gold">—</span>
    </div>
    <span class="podium-name">Loading</span>
    <span class="podium-amount">—</span>
    <span class="podium-rank">1</span>
  </div>
  <div class="podium-item third">
    <div class="podium-avatar-wrap"><span class="avatar">—</span></div>
    <span class="podium-name">Loading</span>
    <span class="podium-amount">—</span>
    <span class="podium-rank">3</span>
  </div>
</div>

<div class="tabs anim-up delay-2" id="rank-tabs">
  <button class="tab active" type="button" data-rank-type="balance"><?= icon('wallet', 'icon icon-xs') ?> Richest</button>
  <button class="tab" type="button" data-rank-type="winners"><?= icon('flame', 'icon icon-xs') ?> Top winners</button>
  <button class="tab" type="button" data-rank-type="wins"><?= icon('target', 'icon icon-xs') ?> Most wins</button>
</div>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title" id="rank-title">Wallet leaders</h2>
    <span class="fs-11 text-muted" id="rank-meta">—</span>
  </div>
  <div class="rank-list" id="rank-list">
    <div class="empty-state"><div class="empty-title">Loading rankings…</div></div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="card card-pad-sm" style="display:flex;align-items:center;gap:11px;">
    <span class="quick-icon" style="background:var(--gold-soft);color:var(--gold);border-color:rgba(255,209,102,.2);"><?= icon('sparkles', 'icon', 18) ?></span>
    <div style="flex:1;min-width:0;">
      <div class="wallet-panel-title">Climb the ranks</div>
      <div class="wallet-panel-sub">Win more rounds to enter the top 3 and earn your crown.</div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';

  const ME = <?= json_encode((string)$username, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  let type = 'balance';
  let loading = false;

  const titles = {
    balance: 'Wallet leaders',
    winners: 'Top winners',
    wins: 'Most wins',
  };
  const valueLabels = {
    balance: 'Score',
    winners: 'Score',
    wins: 'Wins',
  };

  function rowValue(row) {
    if (!row) return '—';
    if (type === 'wins') return fmtNumber(row.wins);
    return fmtNumber(row.score != null ? row.score : (type === 'balance' ? Math.floor((row.balance || 0) / 10) : Math.floor((row.payout || 0) / 10)));
  }

  function renderPodium(rows) {
    const podium = document.getElementById('podium');
    const order = [rows[1], rows[0], rows[2]];
    const classes = ['second', 'first', 'third'];
    const ranks = [2, 1, 3];
    podium.innerHTML = order.map(function (row, index) {
      const cls = classes[index];
      const rank = ranks[index];
      if (!row) {
        return '<div class="podium-item ' + cls + '">'
          + '<div class="podium-avatar-wrap"><span class="avatar' + (cls === 'first' ? ' avatar-gold' : '') + '">?</span></div>'
          + '<span class="podium-name">Open slot</span><span class="podium-amount">—</span>'
          + '<span class="podium-rank">' + rank + '</span></div>';
      }
      const crown = cls === 'first' ? '<span class="podium-crown">' + crownSvg() + '</span>' : '';
      const me = row.is_me ? ' style="outline:2px solid rgba(139,92,246,.5);outline-offset:2px;"' : '';
      return '<div class="podium-item ' + cls + '">'
        + '<div class="podium-avatar-wrap">' + crown
        + '<span class="avatar ' + (cls === 'first' ? 'avatar-gold' : cls === 'second' ? 'avatar-green' : 'avatar-red') + '"' + me + '>' + esc((row.username || '?').slice(0, 1).toUpperCase()) + '</span>'
        + '</div>'
        + '<span class="podium-name">' + (row.is_me ? 'You' : esc(row.username)) + '</span>'
        + '<span class="podium-amount">' + rowValue(row) + '</span>'
        + '<span class="podium-rank">' + rank + '</span>'
        + '</div>';
    }).join('');
  }

  function crownSvg() {
    return '<svg class="icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>';
  }

  function renderList(rows) {
    const list = document.getElementById('rank-list');
    if (!rows || !rows.length) {
      list.innerHTML = '<div class="empty-state"><div class="empty-icon">'
        + '<svg class="icon icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg></div>'
        + '<div class="empty-title">No rankings yet</div><div class="empty-text">Play a few rounds to appear here.</div></div>';
      return;
    }
    list.innerHTML = rows.map(function (row, index) {
      return '<div class="rank-item ' + (row.is_me ? 'me' : '') + '">'
        + '<span class="rank-num">' + (index + 1) + '</span>'
        + '<span class="avatar">' + esc((row.username || '?').slice(0, 1).toUpperCase()) + '</span>'
        + '<div class="rank-info"><strong>' + (row.is_me ? 'You' : esc(row.username)) + '</strong>'
        + '<span>' + (row.is_me ? 'Your position' : (index < 3 ? 'Top predictor' : 'Active player')) + '</span></div>'
        + '<div class="rank-value' + (index === 0 ? ' gold' : '') + '"><strong>' + rowValue(row) + '</strong>'
        + '<span>' + valueLabels[type] + '</span></div>'
        + '</div>';
    }).join('');
  }

  async function loadRanks() {
    if (loading) return;
    loading = true;
    const btn = document.getElementById('ranks-refresh');
    if (btn) btn.classList.add('loading');
    const data = await request('/user/history?action=leaderboard&type=' + encodeURIComponent(type));
    loading = false;
    if (btn) btn.classList.remove('loading');
    if (!data || !data.success) {
      showToast((data && data.message) || 'Could not load leaderboard', 'error');
      return;
    }
    document.getElementById('rank-title').textContent = titles[type];
    document.getElementById('rank-meta').textContent = data.leaderboard.length + ' players ranked';
    renderPodium(data.leaderboard.slice(0, 3));
    renderList(data.leaderboard.slice(0, 50));
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof loadBalance === 'function') loadBalance();
    loadRanks();
    document.getElementById('ranks-refresh').addEventListener('click', loadRanks);
    document.getElementById('rank-tabs').addEventListener('click', function (event) {
      const btn = event.target.closest('[data-rank-type]');
      if (!btn) return;
      type = btn.getAttribute('data-rank-type');
      document.querySelectorAll('[data-rank-type]').forEach(function (b) { b.classList.toggle('active', b === btn); });
      document.getElementById('rank-list').innerHTML = '<div class="empty-state"><div class="empty-title">Loading rankings…</div></div>';
      loadRanks();
    });
    setInterval(loadRanks, 60000);
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
