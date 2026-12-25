<?php
// user/aviator.php — Live Aviator crash game
$pageTitle = 'Aviator';
$activeNav = 'game';
$pageScript = ['/Game/assets/js/aviator.js?v=3'];
require_once __DIR__ . '/includes/head.php';
?>

<a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a>

<div class="game-topbar anim-up">
  <div class="game-title-row">
    <h1 class="game-title">Aviator</h1>
    <span class="badge badge-success badge-dot">Live</span>
  </div>
  <div class="game-top-actions">
    <button class="icon-btn" type="button" id="avi-sound-toggle" title="Mute sounds" aria-label="Toggle sound">
      <span class="sound-off-icon"><?= icon('volume-x', 'icon', 18) ?></span>
      <span class="sound-on-icon hidden"><?= icon('volume', 'icon', 18) ?></span>
    </button>
    <a class="icon-btn" href="/Game/user/history.php" title="Bet history" aria-label="Bet history"><?= icon('history', 'icon', 18) ?></a>
  </div>
</div>

<section class="aviator-hero anim-up delay-1" id="aviator-hero">
  <div class="aviator-head">
    <span class="round-period" id="avi-round">#------</span>
    <span class="avi-players"><?= icon('users', 'icon icon-xs') ?> <span id="avi-players">0 players</span></span>
    <span class="round-status" id="avi-status"><span class="live-dot"></span><span id="avi-status-text">Betting open</span></span>
  </div>

  <div class="aviator-stage" id="avi-stage">
    <canvas id="avi-canvas" aria-hidden="true"></canvas>
    <div class="avi-sky-haze" aria-hidden="true"></div>
    <div class="avi-flash" id="avi-flash" aria-hidden="true"></div>
    <div class="avi-crash-badge" id="avi-crash-badge" hidden>FLEW AWAY</div>
    <div class="avi-mult-wrap">
      <div class="avi-mult" id="avi-mult">1.00<span class="avi-mult-x">×</span></div>
      <div class="avi-mult-label" id="avi-mult-label">Next flight in 10s</div>
    </div>
    <div class="avi-runway" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
  </div>

  <div class="aviator-timer-row">
    <div>
      <div class="avi-clock" id="avi-clock">00:10</div>
      <div class="avi-clock-label" id="avi-clock-label">Betting closes in</div>
    </div>
    <div class="avi-pot">
      <span>Round pot</span>
      <strong id="avi-pot">₹0.00</strong>
    </div>
  </div>
  <div class="avi-timer-track"><i id="avi-timer-bar"></i></div>

  <div class="aviator-bet-zone" id="avi-bet-zone">
    <div class="avi-bet-form" id="avi-bet-form">
      <div class="field">
        <label class="label" for="avi-amount">Bet amount</label>
        <div class="amount-field">
          <span class="amount-currency">₹</span>
          <input class="input" id="avi-amount" type="number" inputmode="decimal" value="100" min="10" step="1" onfocus="this.select()">
          <button class="amount-max" type="button" id="avi-max">MAX</button>
        </div>
        <div class="amount-chips">
          <button class="amount-chip" type="button" data-avi-amount="10">₹10</button>
          <button class="amount-chip" type="button" data-avi-amount="50">₹50</button>
          <button class="amount-chip active" type="button" data-avi-amount="100">₹100</button>
          <button class="amount-chip" type="button" data-avi-amount="500">₹500</button>
          <button class="amount-chip" type="button" data-avi-amount="1000">₹1K</button>
        </div>
      </div>
      <button class="btn btn-primary btn-block avi-place-btn" type="button" id="avi-place">
        <?= icon('plane', 'icon icon-sm') ?> Place bet
      </button>
      <div class="avi-bet-balance">Balance <strong id="avi-balance">₹0.00</strong></div>
    </div>

    <div class="avi-wait" id="avi-wait" hidden>
      <span class="avi-wait-icon"><?= icon('clock', 'icon', 20) ?></span>
      <div>
        <strong>You're in!</strong>
        <span>Bet <strong id="avi-wait-stake">₹0.00</strong> placed · waiting for takeoff</span>
      </div>
    </div>

    <div class="avi-cashout-wrap" id="avi-cashout-wrap" hidden>
      <button class="avi-cashout-btn" type="button" id="avi-cashout">
        <span class="avi-cashout-label">Cash out</span>
        <span class="avi-cashout-mult" id="avi-cashout-mult">1.00×</span>
        <span class="avi-cashout-value" id="avi-cashout-value">₹0.00</span>
      </button>
    </div>

    <div class="avi-my-bet" id="avi-my-bet" hidden>
      <span class="avi-my-stake-label">Your bet</span>
      <strong id="avi-my-stake">₹0.00</strong>
      <span class="avi-my-state" id="avi-my-state">Waiting for takeoff</span>
    </div>

    <div class="avi-note" id="avi-note">Place your bet before takeoff. Cash out before the plane crashes.</div>
  </div>
</section>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title">Live bets</h2>
    <span class="fs-11 text-muted"><strong id="avi-live-count">0</strong> bets this round</span>
  </div>
  <div class="live-feed avi-live-feed" id="avi-live-feed">
    <div class="empty-state" style="padding:20px 10px;">
      <div class="empty-title">Loading live bets…</div>
      <div class="empty-text">Players who join this flight will appear here.</div>
    </div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">Crash history</h2>
    <span class="fs-11 text-muted">Last 12 rounds</span>
  </div>
  <div class="avi-history" id="avi-history">
    <div class="history-empty">Loading results…</div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/foot.php'; ?>
