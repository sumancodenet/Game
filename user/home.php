<?php
// user/home.php — Player dashboard
$pageTitle = 'Home';
$activeNav = 'home';
require_once __DIR__ . '/includes/head.php';

$hour = (int)date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<div class="hello-row anim-up">
  <span class="page-kicker">Royale Club · Player dashboard</span>
  <h1 class="page-title"><?= e($greeting) ?>, <?= e($username) ?></h1>
  <p class="page-sub"><?= e(date('l, d M Y')) ?> · Your table is ready. Place your bet.</p>
</div>

<div class="royale-hud anim-up">
  <span class="avatar royale-hud-avatar"><?= e($initial) ?></span>
  <div class="royale-hud-copy">
    <span>Royale Club</span>
    <strong>Gold Member</strong>
  </div>
  <span class="royale-hud-badge"><?= icon('crown', 'icon icon-xs') ?> VIP</span>
  <span class="royale-hud-suits" aria-hidden="true"><i>♠</i><i>♥</i><i>♣</i><i>♦</i></span>
</div>

<section class="hero-balance royale-member-card anim-up delay-1">
  <span class="member-shine" aria-hidden="true"></span>
  <div class="member-strip">
    <span class="member-brand">LuckyX <em>Royale</em></span>
    <span class="member-no">No. <?= e($memberNo) ?></span>
    <span class="member-suits" aria-hidden="true"><i>♠</i><i>♥</i><i>♣</i><i>♦</i></span>
  </div>
  <div class="hero-top">
    <span class="hero-label">Total wallet balance</span>
    <span class="hero-badge"><span class="live-dot"></span> Secure</span>
  </div>
  <div class="hero-amount"><span class="currency">₹</span><span class="balance-val-full"><?= e(number_format($walletBalance, 2, '.', '')) ?></span></div>
  <div class="hero-actions">
    <a class="btn btn-primary" href="/Game/user/wallet.php?action=deposit"><?= icon('plus', 'icon icon-sm') ?> Add money</a>
    <a class="btn btn-ghost" href="/Game/user/wallet.php?action=withdraw"><?= icon('arrow-up-right', 'icon icon-sm') ?> Withdraw</a>
  </div>
  <div class="hero-stats">
    <div class="hero-stat">
      <span>Min. deposit</span>
      <strong>₹100</strong>
    </div>
    <div class="hero-stat">
      <span>Age limit</span>
      <strong>18+</strong>
    </div>
    <div class="hero-stat">
      <span>Live rounds</span>
      <strong>24/7</strong>
    </div>
  </div>
</section>

<section class="section anim-up delay-2" id="home-onboarding" hidden>
  <div class="card card-pad-sm">
    <div class="section-head" style="margin-bottom:0;">
      <div>
        <h2 class="section-title">Start in 3 steps</h2>
        <p class="section-sub">New here? You are ready in under a minute.</p>
      </div>
    </div>
    <div class="onboard-steps">
      <a class="onboard-step" href="/Game/user/wallet.php?action=deposit">
        <span class="auth-step-num">1</span>
        <div class="onboard-step-copy"><strong>Add money</strong><small>Deposit via UPI to your wallet</small></div>
        <?= icon('chevron-right', 'icon icon-xs') ?>
      </a>
      <a class="onboard-step" href="/Game/user/livegames.php">
        <span class="auth-step-num">2</span>
        <div class="onboard-step-copy"><strong>Pick a game</strong><small>Color, Coin Flip, Aviator or Chicken Road</small></div>
        <?= icon('chevron-right', 'icon icon-xs') ?>
      </a>
      <a class="onboard-step" href="/Game/user/wallet.php?action=withdraw">
        <span class="auth-step-num">3</span>
        <div class="onboard-step-copy"><strong>Cash out</strong><small>Withdraw winnings to UPI or bank</small></div>
        <?= icon('chevron-right', 'icon icon-xs') ?>
      </a>
    </div>
  </div>
</section>

<div class="quick-grid anim-up delay-2">
  <a class="quick-tile" href="/Game/user/game.php">
    <span class="quick-icon"><?= icon('gamepad', 'icon', 18) ?></span>
    <span class="quick-label">Tables</span>
  </a>
  <a class="quick-tile" href="/Game/user/history.php">
    <span class="quick-icon"><?= icon('history', 'icon', 18) ?></span>
    <span class="quick-label">Ledger</span>
  </a>
  <a class="quick-tile" href="/Game/user/leaderboard.php">
    <span class="quick-icon"><?= icon('trophy', 'icon', 18) ?></span>
    <span class="quick-label">Ranks</span>
  </a>
  <a class="quick-tile" href="/Game/user/lounge.php">
    <span class="quick-icon"><?= icon('chat', 'icon', 18) ?></span>
    <span class="quick-label">Lounge</span>
  </a>
</div>

<section class="section anim-up delay-2">
  <div class="section-head">
    <div>
      <h2 class="section-title">VIP Tables</h2>
      <p class="section-sub">Live rounds · Real-time payouts</p>
    </div>
    <a class="section-link" href="/Game/user/livegames.php">View all <?= icon('chevron-right', 'icon icon-xs') ?></a>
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
        <span id="home-round-timer">--:--</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Table min ₹10 · Last results · <span class="mono" id="home-round-period">#------</span></div>
        <div class="featured-results" id="home-results">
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
        <span id="home-coin-timer">00:30</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Table min ₹10 · Last results · <span class="mono" id="home-coin-period">#------</span></div>
        <div class="featured-results" id="home-coin-results">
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
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Hard mode · 10 lanes · Up to 124×</div>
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
        <span id="home-avi-timer">--:--</span>
      </div>
    </div>
    <div class="featured-bottom">
      <div>
        <div class="fs-11 text-muted" style="margin-bottom:5px;">Last flights · <span class="mono" id="home-avi-period">#------</span></div>
        <div class="featured-results" id="home-avi-results">
          <span class="avi-mini-chip">—</span>
        </div>
      </div>
      <span class="featured-cta">Take a seat <?= icon('arrow-right', 'icon icon-xs') ?></span>
    </div>
  </a>
</section>

<section class="section anim-up delay-3">
  <a class="promo-card royale-ticket" href="/Game/user/wallet.php?action=withdraw">
    <span class="promo-icon"><?= icon('wallet', 'icon', 20) ?></span>
    <div style="flex:1;">
      <div class="promo-title">Cash out anytime</div>
      <div class="promo-text">Winnings withdraw to UPI or bank</div>
      <div class="promo-sub">Requests reviewed within 24 hours</div>
    </div>
    <?= icon('chevron-right', 'icon', 18) ?>
  </a>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">High Rollers</h2>
    <a class="section-link" href="/Game/user/leaderboard.php">View all <?= icon('chevron-right', 'icon icon-xs') ?></a>
  </div>
  <div class="card card-pad-sm">
    <div class="rank-preview" id="home-rank-preview">
      <div class="empty-state" style="padding:18px;"><div class="empty-text">Loading leaderboard…</div></div>
    </div>
  </div>
</section>

<div class="winner-ticker anim-up delay-4" id="home-ticker">
  <div class="ticker-track">
    <span class="ticker-item"><?= icon('trophy', 'icon icon-xs') ?> <strong>High rollers</strong> are taking their seats…</span>
  </div>
</div>

<script>
(function () {
  let offset = 0;
  let homeEndsAt = 0;
  let coinEndsAt = 0;
  let aviEndsAt = 0;
  let aviStatus = '';

  function tickHomeTimer() {
    const el = document.getElementById('home-round-timer');
    if (!el || !homeEndsAt) return;
    const left = Math.max(0, Math.floor((homeEndsAt - (Date.now() + offset)) / 1000));
    el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  }

  function tickHomeCoinTimer() {
    const el = document.getElementById('home-coin-timer');
    if (!el || !coinEndsAt) return;
    const left = Math.max(0, Math.floor((coinEndsAt - (Date.now() + offset)) / 1000));
    el.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
  }

  function tickHomeAviTimer() {
    const el = document.getElementById('home-avi-timer');
    if (!el) return;
    if (aviStatus === 'flying') { el.textContent = 'Flying'; return; }
    if (aviStatus === 'result') { el.textContent = 'Crashed'; return; }
    if (!aviEndsAt) return;
    const left = Math.max(0, Math.floor((aviEndsAt - (Date.now() + offset)) / 1000));
    el.textContent = left + 's';
  }

  async function loadHomeRound() {
    const data = await request('/user/game?action=round');
    if (!data || !data.success || !data.round) return;
    if (data.server_now) offset = new Date(data.server_now).getTime() - Date.now();
    homeEndsAt = new Date(data.round.betting_ends_at_iso).getTime();
    document.getElementById('home-round-period').textContent = '#' + String(data.round.round_no || 0).padStart(6, '0');
    const wrap = document.getElementById('home-results');
    const recent = (data.recent_results || []).slice(0, 6);
    wrap.innerHTML = recent.length ? recent.map(function (item) {
      const r = item.result || {};
      return '<span class="ball ball-sm ' + ballClass(r.color) + '" title="Round ' + esc(item.round_no) + '">' + esc(r.number) + '</span>';
    }).join('') : '<span class="fs-11 text-muted">No rounds yet</span>';
    tickHomeTimer();
  }

  async function loadHomeCoinRound() {
    const data = await request('/user/coinflip?action=round');
    if (!data || !data.success || !data.round) return;
    if (data.server_now) offset = new Date(data.server_now).getTime() - Date.now();
    coinEndsAt = new Date(data.round.betting_ends_at_iso).getTime();
    tickHomeCoinTimer();
  }

  async function loadHomeCoinResults() {
    const data = await request('/user/coinflip?action=history');
    if (!data || !data.success) return;
    const wrap = document.getElementById('home-coin-results');
    const period = document.getElementById('home-coin-period');
    const recent = (data.history || []).slice(0, 6);
    if (period && recent.length) {
      period.textContent = '#' + String(recent[0].round_no || recent[0].id || 0).padStart(6, '0');
    }
    if (!wrap) return;
    wrap.innerHTML = recent.length ? recent.map(function (item) {
      const side = item.side === 'tails' ? 'tails' : 'heads';
      return '<span class="coin-chip coin-' + side + '">' + (side === 'tails' ? 'T' : 'H') + '</span>';
    }).join('') : '<span class="fs-11 text-muted">No rounds yet</span>';
  }

  function aviChip(mult) {
    const crash = Number(mult) || 1;
    const tone = crash < 1.5 ? 'low' : (crash < 3 ? 'mid' : 'high');
    return '<span class="avi-mini-chip ' + tone + '">' + crash.toFixed(2) + '×</span>';
  }

  async function loadHomeAviator() {
    const data = await request('/user/aviator?action=round');
    if (!data || !data.success || !data.round) return;
    if (data.server_now) offset = new Date(data.server_now).getTime() - Date.now();
    aviStatus = data.round.status;
    aviEndsAt = new Date(data.round.betting_ends_at_iso).getTime();
    tickHomeAviTimer();
  }

  async function loadHomeAviatorResults() {
    const data = await request('/user/aviator?action=history');
    if (!data || !data.success) return;
    const wrap = document.getElementById('home-avi-results');
    const period = document.getElementById('home-avi-period');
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

  async function loadHomeStats() {
    // Hero stats now show static responsible-gaming info (min deposit / 18+ / 24-7).
  }

  async function loadHomeRanks() {
    const data = await request('/user/history?action=leaderboard');
    const wrap = document.getElementById('home-rank-preview');
    if (!data || !data.success || !data.leaderboard.length) {
      wrap.innerHTML = '<div class="empty-state" style="padding:18px;"><div class="empty-text">No players yet.</div></div>';
      return;
    }
    const badges = ['🥇', '🥈', '🥉'];
    wrap.innerHTML = data.leaderboard.slice(0, 3).map(function (row, i) {
      const amount = Number(row.balance || row.payout || 0);
      const score = Math.floor(amount / 10); // score derived from amount, amount itself is not shown
      return '<div class="rank-row">'
        + '<span class="rank-pos">' + (badges[i] || (i + 1)) + '</span>'
        + '<span class="avatar avatar-sm">' + esc(initials(row.username)) + '</span>'
        + '<div class="rank-user"><strong>' + esc(row.username) + '</strong><span>Score ' + fmtNumber(score) + '</span></div>'
        + '</div>';
    }).join('');
  }

  async function loadWinnersTicker() {
    const data = await request('/user/history?action=leaderboard&type=winners');
    const track = document.querySelector('#home-ticker .ticker-track');
    if (!data || !data.success || !data.leaderboard.length) {
      track.innerHTML = '<span class="ticker-item">' + 'High rollers will appear here.' + '</span>';
      return;
    }
    const items = data.leaderboard.slice(0, 8).map(function (row) {
      return '<span class="ticker-item">' + iconInline('trophy') + '<strong>' + esc(row.username) + '</strong> won <span class="amount">' + fmtNumber(row.wins) + ' rounds</span></span>';
    }).join('');
    track.innerHTML = items + items;
  }

  function iconInline(name) {
    const icons = {
      trophy: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>'
    };
    return icons[name] || '';
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadBalance().then(function (data) {
      if (data && data.success && Number(data.balance) <= 0) {
        const box = document.getElementById('home-onboarding');
        if (box) box.hidden = false;
      }
    });
    loadHomeRound();
    loadHomeCoinRound();
    loadHomeCoinResults();
    loadHomeAviator();
    loadHomeAviatorResults();
    loadHomeStats();
    loadHomeRanks();
    loadWinnersTicker();
    setInterval(tickHomeTimer, 500);
    setInterval(tickHomeCoinTimer, 500);
    setInterval(tickHomeAviTimer, 500);
    setInterval(loadHomeRound, 5000);
    setInterval(loadHomeCoinRound, 5000);
    setInterval(loadHomeCoinResults, 5000);
    setInterval(loadHomeAviator, 5000);
    setInterval(loadHomeAviatorResults, 8000);
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
