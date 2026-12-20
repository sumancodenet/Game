<?php
// user/chickenroad.php — Solo Chicken Road game
$pageTitle = 'Chicken Road';
$activeNav = 'game';
$pageScript = ['/Game/assets/js/chickenroad.js?v=21'];
require_once __DIR__ . '/includes/head.php';
?>

<a href="/Game/user/livegames.php" class="back-btn" aria-label="Back to games"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a>

<div class="game-topbar anim-up">
  <div class="game-title-row">
    <h1 class="game-title">Chicken Road</h1>
    <span class="badge badge-success badge-dot">Live</span>
  </div>
  <div class="game-top-actions">
    <a class="icon-btn" href="/Game/user/history.php" title="Bet history" aria-label="Bet history"><?= icon('history', 'icon', 18) ?></a>
  </div>
</div>

<section class="cr-hero anim-up delay-1">
  <div class="cr-hero-top">
    <div>
      <span class="cr-kicker">Current multiplier</span>
      <strong class="cr-mult" id="cr-mult">1.00x</strong>
    </div>
    <div class="cr-hero-stats">
      <div class="cr-stat">
        <span>Lane</span>
        <strong id="cr-lane">0 / 10</strong>
      </div>
    </div>
  </div>

  <div class="cr-stage" id="cr-stage" aria-live="polite">
    <div class="cr-track" id="cr-track"></div>
    <div class="cr-chicken" id="cr-chicken">
      <span class="cr-chicken-shadow"></span>
      <span class="cr-chicken-sprite" id="cr-chicken-sprite">🐔</span>
    </div>
    <div class="cr-flash" id="cr-flash"></div>
    <div class="cr-stage-badge" id="cr-stage-badge">Ready</div>
  </div>
  <div class="cr-caption" id="cr-caption">Pick a stake to start.</div>

  <div class="cr-result" id="cr-result" hidden></div>

  <div class="cr-setup" id="cr-setup">
    <div class="field">
      <label class="label" for="cr-amount">Stake amount</label>
      <div class="amount-field">
        <span class="amount-currency">₹</span>
        <input class="input" id="cr-amount" type="number" inputmode="decimal" value="100" min="10" step="1">
        <button class="amount-max" type="button" id="cr-max">MAX</button>
      </div>
      <div class="amount-chips">
        <button class="amount-chip" type="button" data-cr-amount="10">₹10</button>
        <button class="amount-chip" type="button" data-cr-amount="50">₹50</button>
        <button class="amount-chip active" type="button" data-cr-amount="100">₹100</button>
        <button class="amount-chip" type="button" data-cr-amount="500">₹500</button>
        <button class="amount-chip" type="button" data-cr-amount="1000">₹1K</button>
      </div>
    </div>

    <div class="cr-payout-preview">
      <span>First lane pays</span>
      <strong id="cr-first-pay">₹162.00</strong>
    </div>

    <button class="btn btn-primary btn-block cr-start" id="cr-start" type="button">
      <?= icon('play', 'icon icon-sm') ?> Start game
    </button>
  </div>

  <div class="cr-controls" id="cr-controls" hidden>
    <button class="btn btn-ghost cr-cashout" id="cr-cashout" type="button">Cash out</button>
    <button class="btn btn-primary cr-cross" id="cr-cross" type="button">Cross</button>
  </div>
</section>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title">How to play</h2>
  </div>
  <div class="card card-pad-sm cr-howto">
    <ol class="cr-steps">
      <li><span>1</span> Pick a stake, then start the game.</li>
      <li><span>2</span> Tap <strong>Cross</strong> to move the chicken one lane forward. Every safe lane raises your multiplier.</li>
      <li><span>3</span> Tap <strong>Cash out</strong> anytime to keep your winnings. If a car hits, the stake is lost.</li>
    </ol>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">Your recent games</h2>
    <span class="fs-11 text-muted">Last 10 games</span>
  </div>
  <div class="cr-history" id="cr-history">
    <div class="history-empty">Loading games…</div>
  </div>
</section>

<div class="cr-exit-modal" id="cr-exit-modal" hidden>
  <div class="cr-exit-backdrop"></div>
  <div class="cr-exit-box">
    <h3>Leave game?</h3>
    <p>You have an active Chicken Road game. Your progress is saved and you can resume anytime. Leave anyway?</p>
    <div class="cr-exit-actions">
      <button class="btn btn-ghost" id="cr-exit-stay" type="button">Stay</button>
      <button class="btn btn-danger" id="cr-exit-leave" type="button">Leave</button>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/foot.php'; ?>
