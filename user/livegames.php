<?php
// user/livegames.php — Live games hub (opened from the Play button)
$pageTitle = 'Live Games';
$activeNav = 'game';
$pageScript = [];
require_once __DIR__ . '/includes/head.php';
?>

<a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a>

<div class="hello-row anim-up">
  <span class="page-kicker">Private gaming floor</span>
  <h1 class="page-title">VIP Tables</h1>
  <p class="page-sub">Four live tables. One seat is yours.</p>
</div>

<section class="section anim-up delay-1">
  <div class="section-head">
    <div>
      <h2 class="section-title">Open tables</h2>
      <p class="section-sub">All tables live · Real-time payouts</p>
    </div>
    <span class="badge badge-success"><span class="live-dot"></span> Live</span>
  </div>

  <a class="featured-card" href="/Game/user/game.php">
    <div class="featured-top">
      <span class="featured-icon"><?= icon('dice', 'icon', 18) ?></span>
      <div class="featured-info">
        <div class="featured-name">
          Color Prediction
          <span class="featured-live"><span class="live-dot"></span> Live</span>
        </div>
        <div class="featured-meta">Roulette · Red / Green / Violet · 0–9</div>
      </div>
      <div class="featured-timer">
        <?= icon('clock', 'icon icon-xs') ?>
        <span id="lg-round-timer">--:--</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Last results · <span class="mono" id="lg-round-period">#------</span></div>
        <div class="featured-results" id="lg-results">
          <span class="ball ball-sm" style="background:rgba(148,163,184,.12);">–</span>
        </div>
      </div>
      <span class="featured-cta">Take a seat <?= icon('arrow-right', 'icon icon-xs') ?></span>
    </div>
  </a>

  <a class="featured-card featured-card-coin" href="/Game/user/coinflip.php">
    <div class="featured-top">
      <span class="featured-icon"><?= icon('coins', 'icon', 20) ?></span>
      <div class="featured-info">
        <div class="featured-name">
          Coin Flip
          <span class="featured-live"><span class="live-dot"></span> Live</span>
        </div>
        <div class="featured-meta">30s rounds · Heads / Tails · 2× payout</div>
      </div>
      <div class="featured-timer">
        <?= icon('clock', 'icon icon-xs') ?>
        <span id="lg-coin-timer">00:30</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Last results · <span class="mono" id="lg-coin-period">#------</span></div>
        <div class="featured-results" id="lg-coin-results">
          <span class="coin-chip coin-heads">H</span>
          <span class="coin-chip coin-tails">T</span>
        </div>
      </div>
      <span class="featured-cta">Take a seat <?= icon('arrow-right', 'icon icon-xs') ?></span>
    </div>
  </a>

  <a class="featured-card featured-card-chicken" href="/Game/user/chickenroad.php">
    <div class="featured-top">
      <span class="featured-icon featured-icon-chicken">🐔</span>
      <div class="featured-info">
        <div class="featured-name">
          Chicken Road
          <span class="featured-live"><span class="live-dot"></span> Live</span>
        </div>
        <div class="featured-meta">Cross 10 lanes · Cash out anytime · Up to 124×</div>
      </div>
      <div class="featured-timer">
        <?= icon('zap', 'icon icon-xs') ?>
        <span>Instant</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Hard mode · 10 lanes · Up to 124x</div>
        <div class="featured-results">
          <span class="cr-mini-chip">🐔</span>
          <span class="cr-mini-chip">🛣️</span>
          <span class="cr-mini-chip">💰</span>
        </div>
      </div>
      <span class="featured-cta">Take a seat <?= icon('arrow-right', 'icon icon-xs') ?></span>
    </div>
  </a>

  <a class="featured-card featured-card-aviator" href="/Game/user/aviator.php">
    <div class="featured-top">
      <span class="featured-icon featured-icon-aviator"><?= icon('plane', 'icon', 20) ?></span>
      <div class="featured-info">
        <div class="featured-name">
          Aviator
          <span class="featured-live"><span class="live-dot"></span> Live</span>
        </div>
        <div class="featured-meta">Rising multiplier · Cash out anytime · Up to 100×</div>
      </div>
      <div class="featured-timer">
        <?= icon('clock', 'icon icon-xs') ?>
        <span id="lg-avi-timer">--:--</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Last flights · <span class="mono" id="lg-avi-period">#------</span></div>
        <div class="featured-results" id="lg-avi-results">
          <span class="avi-mini-chip">—</span>
        </div>
      </div>
      <span class="featured-cta">Take a seat <?= icon('arrow-right', 'icon icon-xs') ?></span>
    </div>
  </a>
</section>

<script>
(function () {
  let offset = 0;
  let endsAt = 0;
  let coinEndsAt = 0;
  let aviEndsAt = 0;
  let aviStatus = '';

  function tickTimer() {
    const el = document.getElementById('lg-round-timer');
    if (!el || !endsAt) return;
    const left = Math.max(0, Math.floor((endsAt - (Date.now() + offset)) / 1000));
    el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  }
  function tickCoinTimer() {
    const el = document.getElementById('lg-coin-timer');
    if (!el || !coinEndsAt) return;
    const left = Math.max(0, Math.floor((coinEndsAt - (Date.now() + offset)) / 1000));
    el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  }
  function tickAviTimer() {
    const el = document.getElementById('lg-avi-timer');
    if (!el) return;
    if (aviStatus === 'flying') { el.textContent = 'Flying'; return; }
    if (aviStatus === 'result') { el.textContent = 'Crashed'; return; }
    if (!aviEndsAt) return;
    const left = Math.max(0, Math.floor((aviEndsAt - (Date.now() + offset)) / 1000));
    el.textContent = left + 's';
  }

  function aviChip(mult) {
    const crash = Number(mult) || 1;
    const tone = crash < 1.5 ? 'low' : (crash < 3 ? 'mid' : 'high');
    return '<span class="avi-mini-chip ' + tone + '">' + crash.toFixed(2) + '×</span>';
  }

  async function loadAviator() {
    const data = await request('/user/aviator?action=round');
    if (!data || !data.success || !data.round) return;
    if (data.server_now) offset = new Date(data.server_now).getTime() - Date.now();
    aviStatus = data.round.status;
    aviEndsAt = new Date(data.round.betting_ends_at_iso).getTime();
    tickAviTimer();
  }

  async function loadAviatorHistory() {
    const data = await request('/user/aviator?action=history');
    if (!data || !data.success) return;
    const wrap = document.getElementById('lg-avi-results');
    const period = document.getElementById('lg-avi-period');
    const recent = (data.history || []).slice(0, 5);
    if (period && recent.length) {
      period.textContent = '#' + String(recent[0].round_no || recent[0].id || 0).padStart(6, '0');
    }
    if (wrap) {
      wrap.innerHTML = recent.length
        ? recent.map(function (item) { return aviChip(item.crash_multiplier); }).join('')
        : '<span class="avi-mini-chip">—</span>';
    }
  }

  async function loadColor() {
    const data = await request('/user/game?action=round');
    if (!data || !data.success || !data.round) return;
    if (data.server_now) offset = new Date(data.server_now).getTime() - Date.now();
    endsAt = new Date(data.round.betting_ends_at_iso).getTime();
    document.getElementById('lg-round-period').textContent = '#' + String(data.round.round_no || 0).padStart(6, '0');
    const wrap = document.getElementById('lg-results');
    const recent = (data.recent_results || []).slice(0, 6);
    wrap.innerHTML = recent.length ? recent.map(function (item) {
      const r = item.result || {};
      return '<span class="ball ball-sm ' + ballClass(r.color) + '" title="Round ' + esc(item.round_no) + '">' + esc(r.number) + '</span>';
    }).join('') : '<span class="fs-11 text-muted">No rounds yet</span>';
    tickTimer();
  }
  async function loadCoin() {
    const data = await request('/user/coinflip?action=round');
    if (!data || !data.success || !data.round) return;
    if (data.server_now) offset = new Date(data.server_now).getTime() - Date.now();
    coinEndsAt = new Date(data.round.betting_ends_at_iso).getTime();
    tickCoinTimer();
    const hist = await request('/user/coinflip?action=history');
    if (hist && hist.success) {
      const wrap = document.getElementById('lg-coin-results');
      const period = document.getElementById('lg-coin-period');
      const recent = (hist.history || []).slice(0, 6);
      if (period && recent.length) period.textContent = '#' + String(recent[0].round_no || recent[0].id || 0).padStart(6, '0');
      if (wrap) wrap.innerHTML = recent.length ? recent.map(function (item) {
        const side = item.side === 'tails' ? 'tails' : 'heads';
        return '<span class="coin-chip coin-' + side + '">' + (side === 'tails' ? 'T' : 'H') + '</span>';
      }).join('') : '<span class="fs-11 text-muted">No rounds yet</span>';
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadBalance();
    loadColor();
    loadCoin();
    loadAviator();
    loadAviatorHistory();
    setInterval(tickTimer, 500);
    setInterval(tickCoinTimer, 500);
    setInterval(tickAviTimer, 500);
    setInterval(loadColor, 5000);
    setInterval(loadCoin, 5000);
    setInterval(loadAviator, 3000);
    setInterval(loadAviatorHistory, 8000);
  });
})();
</script>

<?php require_once __DIR__ . '/includes/foot.php'; ?>
