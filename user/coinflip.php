<?php
// user/coinflip.php — Live Coin Flip (30-second rounds)
$pageTitle = 'Coin Flip';
$activeNav = 'game';
$pageScript = ['/Game/assets/js/coinflip.js?v=12'];
require_once __DIR__ . '/includes/head.php';
?>

<a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a>

<div class="game-topbar anim-up">
  <div class="game-title-row">
    <h1 class="game-title">Coin Flip</h1>
    <span class="badge badge-success badge-dot">Live</span>
  </div>
  <div class="game-top-actions">
    <button class="icon-btn" type="button" id="coin-sound-toggle" title="Mute sounds" aria-label="Toggle sound">
      <span class="sound-off-icon"><?= icon('volume-x', 'icon', 18) ?></span>
      <span class="sound-on-icon hidden"><?= icon('volume', 'icon', 18) ?></span>
    </button>
    <a class="icon-btn" href="/Game/user/history.php" title="Bet history" aria-label="Bet history"><?= icon('history', 'icon', 18) ?></a>
  </div>
</div>

<section class="coinflip-hero anim-up delay-1">
  <div class="coin-head">
    <span class="round-period" id="coin-round">#------</span>
    <span class="coin-players" id="coin-players"><?= icon('users', 'icon icon-xs') ?> <span id="coin-players-text">0 / 30 players</span></span>
    <span class="round-status" id="coin-status"><span class="live-dot"></span><span id="coin-status-text">Betting open</span></span>
  </div>

  <div class="coin-timer-row">
    <div class="coin-timer-digits" id="coin-timer">00:30</div>
    <div class="coin-timer-info">
      <span>Betting closes in</span>
      <strong id="coin-timer-note">Place your bet now</strong>
    </div>
  </div>
  <div class="coin-timer-track"><i id="coin-timer-bar"></i></div>

  <div class="coin-stage">
    <div class="coin" id="coin">
      <div class="coin-face coin-front">H</div>
      <div class="coin-face coin-back">T</div>
    </div>
  </div>
  <div class="coin-result-badge" id="coin-result-badge" hidden></div>

  <p class="coin-caption">Pick Heads or Tails — a correct call pays <strong>2x</strong>.</p>

  <div class="coin-bet-zone" id="coin-bet-zone">
    <div class="coin-choice-row">
      <button class="coin-choice" type="button" data-side="heads" data-mult="2">
        <span class="coin-choice-icon heads">H</span>
        <span class="coin-choice-name">Heads</span>
        <span class="coin-choice-mult">2x</span>
        <span class="coin-choice-pl" id="coin-pl-heads" hidden></span>
      </button>
      <button class="coin-choice" type="button" data-side="tails" data-mult="2">
        <span class="coin-choice-icon tails">T</span>
        <span class="coin-choice-name">Tails</span>
        <span class="coin-choice-mult">2x</span>
        <span class="coin-choice-pl" id="coin-pl-tails" hidden></span>
      </button>
    </div>

    <div class="coin-bet-panel" id="coin-bet-panel" hidden>
      <div class="coin-bet-head">
        <div>
          <div class="coin-bet-title">Bet on <strong id="coin-bet-side">Heads</strong></div>
          <div class="coin-bet-sub" id="coin-bet-sub">2x payout · Round #------</div>
        </div>
        <button class="modal-close" type="button" id="coin-bet-close" aria-label="Close bet panel"><?= icon('x', 'icon', 16) ?></button>
      </div>
      <div class="field">
        <label class="label" for="coin-amount">Bet amount</label>
        <div class="amount-field">
          <span class="amount-currency">₹</span>
          <input class="input" id="coin-amount" type="number" inputmode="decimal" value="100" min="10" step="1" onfocus="this.select()">
          <button class="amount-max" type="button" id="coin-max">MAX</button>
        </div>
        <div class="amount-chips">
          <button class="amount-chip" type="button" data-coin-amount="10">₹10</button>
          <button class="amount-chip" type="button" data-coin-amount="50">₹50</button>
          <button class="amount-chip active" type="button" data-coin-amount="100">₹100</button>
          <button class="amount-chip" type="button" data-coin-amount="500">₹500</button>
          <button class="amount-chip" type="button" data-coin-amount="1000">₹1K</button>
        </div>
      </div>
      <div class="payout-preview">
        <span>Potential payout</span>
        <strong id="coin-potential">₹200.00</strong>
      </div>
      <button class="btn btn-primary btn-block" type="button" id="coin-place" style="height:48px;border-radius:13px;">
        <?= icon('coins', 'icon icon-sm') ?> Place bet
      </button>
      <div class="coin-bet-balance">Balance <strong id="coin-balance">₹0.00</strong></div>
    </div>

    <div class="coin-suspend" id="coin-suspend" hidden>
      
        <strong id="coin-suspend-title">Suspended</strong>
        <span id="coin-suspend-text"></span>
      
    </div>
  </div>

  <div class="coin-foot">
    <span class="coin-foot-note"><?= icon('info', 'icon icon-xs') ?> One flip every 30 seconds · 2x payout on Heads or Tails</span>
  </div>
</section>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title">Live bets</h2>
    <span class="fs-11 text-muted"><strong id="coin-live-count">0</strong> bets this round</span>
  </div>
  <div class="live-feed" id="coin-live-feed">
    <div class="empty-state" style="padding:20px 10px;">
      <div class="empty-title">Loading live bets…</div>
      <div class="empty-text">Recent coin flip entries will appear here.</div>
    </div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">Result history</h2>
    <span class="fs-11 text-muted">Last 10 rounds</span>
  </div>
  <div class="coin-history" id="coin-history">
    <div class="history-empty">Loading results…</div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/foot.php'; ?>
