<?php
// user/game.php — Live color prediction board
$pageTitle = 'Color Prediction';
$activeNav = 'game';
require_once __DIR__ . '/includes/head.php';

?>

<a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a>
<?php for ($n = 0; $n <= 9; $n++) {
    if ($n === 0 || $n === 5) {
        $color = 'violet';
    } elseif ($n % 2 === 0) {
        $color = 'red';
    } else {
        $color = 'green';
    }
    $numbers[] = [
        'n' => $n,
        'color' => $color,
        'mult' => ($n === 0 || $n === 5) ? '20x' : '9x',
    ];
}
?>
<div class="game-topbar anim-up">
  <div class="game-title-row">
    <h1 class="game-title">Color Prediction</h1>
    <span class="badge badge-success badge-dot">Live</span>
  </div>
  <div class="game-top-actions">
    <button class="icon-btn" type="button" id="rules-trigger" title="How to play" aria-label="How to play"><?= icon('help', 'icon', 18) ?></button>
    <a class="icon-btn" href="/Game/user/history.php" title="Bet history" aria-label="Bet history"><?= icon('history', 'icon', 18) ?></a>
  </div>
</div>

<section class="round-card anim-up delay-1">
  <div class="round-top">
    <span class="round-label"><span class="live-dot"></span> Round in progress</span>
    <span class="round-period" id="round-period">#------</span>
  </div>
  <div class="round-main">
    <div class="timer-wrap">
      <div class="timer-ring">
        <svg viewBox="0 0 120 120" aria-hidden="true">
          <defs>
            <linearGradient id="timerGrad" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="#f9e7ac"/>
              <stop offset="55%" stop-color="#d8b76a"/>
              <stop offset="100%" stop-color="#a3283b"/>
            </linearGradient>
          </defs>
          <circle class="timer-track" cx="60" cy="60" r="52"/>
          <circle class="timer-progress" id="timer-progress" cx="60" cy="60" r="52"/>
        </svg>
        <div class="timer-inner">
          <div class="timer-digits" id="timer-digits">01:00</div>
          <div class="timer-caption">Time left</div>
        </div>
      </div>
    </div>
    <div class="round-side">
      <span class="round-status" id="round-status"><span class="live-dot"></span><span id="round-status-text">Betting open</span></span>
      <div class="round-side-label" style="margin-top:14px;">Recent results</div>
      <div class="recent-results" id="recent-results">
        <span class="fs-11 text-muted">Loading…</span>
      </div>
    </div>
  </div>
  <div class="round-foot">
    <span class="round-foot-note" id="round-note"><?= icon('info', 'icon icon-xs') ?> Betting closes when the timer hits 00:00</span>
    <div class="round-tools">
      <button class="tool-btn" type="button" id="sound-toggle" title="Enable sounds">
        <span class="sound-off-icon"><?= icon('volume-x', 'icon icon-xs') ?></span>
        <span class="sound-on-icon hidden"><?= icon('volume', 'icon icon-xs') ?></span>
      </button>
    </div>
  </div>
</section>

<section class="bet-board anim-up delay-2">
  <div class="bet-board-head">
    <span class="bet-board-title">Place your bet</span>
    <span class="bet-board-balance">Balance <strong id="game-balance">₹0.00</strong></span>
  </div>

  <div class="bet-color-row">
    <button class="bet-color bet-color-green" type="button" data-bet="green" data-mult="2">
      <span class="bet-color-name">Green</span>
      <span class="bet-color-mult">2x payout</span>
    </button>
    <button class="bet-color bet-color-violet" type="button" data-bet="violet" data-mult="4.5">
      <span class="bet-color-name">Violet</span>
      <span class="bet-color-mult">4.5x payout</span>
    </button>
    <button class="bet-color bet-color-red" type="button" data-bet="red" data-mult="2">
      <span class="bet-color-name">Red</span>
      <span class="bet-color-mult">2x payout</span>
    </button>
  </div>

  <div class="number-grid">
    <?php foreach (array_slice($numbers, 0, 5) as $item): ?>
      <button class="number-tile" type="button" data-bet="<?= (int)$item['n'] ?>" data-mult="<?= $item['n'] === 0 || $item['n'] === 5 ? '20x' : '9x' ?>">
        <span class="number-dot <?= e($item['color']) ?>"></span>
        <span class="number-val"><?= (int)$item['n'] ?></span>
        <span class="number-mult"><?= e($item['mult']) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
  <div class="number-grid" style="margin-top:9px;">
    <?php foreach (array_slice($numbers, 5, 5) as $item): ?>
      <button class="number-tile" type="button" data-bet="<?= (int)$item['n'] ?>" data-mult="<?= $item['n'] === 0 || $item['n'] === 5 ? '20x' : '9x' ?>">
        <span class="number-dot <?= e($item['color']) ?>"></span>
        <span class="number-val"><?= (int)$item['n'] ?></span>
        <span class="number-mult"><?= e($item['mult']) ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <div class="size-row">
    <button class="size-btn size-big" type="button" data-bet="big" data-mult="2">
      <?= icon('trend-up', 'icon icon-sm') ?> Big <span style="opacity:.7;font-size:10px;">5–9 · 2x</span>
    </button>
    <button class="size-btn size-small" type="button" data-bet="small" data-mult="2">
      <?= icon('trend-down', 'icon icon-sm') ?> Small <span style="opacity:.7;font-size:10px;">0–4 · 2x</span>
    </button>
  </div>

  <div class="bet-footnote" id="bet-limits"><?= icon('shield-check', 'icon icon-xs') ?> Min ₹10 · Max ₹10,000 per bet</div>

  <div class="bet-suspend" id="bet-suspend" hidden>
    <div class="bet-suspend-inner">
      <span class="bet-suspend-spinner" aria-hidden="true"></span>
      <strong>Betting closed</strong>
      <span>Declaring result…</span>
    </div>
  </div>
</section>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title">My bets this round</h2>
    <span class="fs-11 text-muted">Staked <strong class="text-gold" id="my-bet-total">₹0.00</strong></span>
  </div>
  <div class="my-bets" id="my-bets">
    <div class="empty-state" style="padding:22px 12px;">
      <div class="empty-title">No bets yet</div>
      <div class="empty-text">Pick a color, number or size to join this round.</div>
    </div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">Live bets</h2>
    <span class="fs-11 text-muted"><span class="live-dot" style="display:inline-block;margin-right:4px;"></span> Real-time</span>
  </div>
  <div class="card card-pad-sm">
    <div class="live-feed" id="live-feed">
      <div class="empty-state" style="padding:20px 10px;"><div class="empty-text">Loading live bets…</div></div>
    </div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">Round history</h2>
    <a class="section-link" href="/Game/user/history.php">My history <?= icon('chevron-right', 'icon icon-xs') ?></a>
  </div>
  <div class="card card-pad-sm">
    <div class="history-row" style="padding-top:2px;padding-bottom:7px;font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--line);">
      <span>Period</span><span>Number</span><span>Big/Small</span><span>Color</span>
    </div>
    <div class="history-list" id="game-history">
      <div class="history-empty">Loading history…</div>
    </div>
  </div>
</section>

<!-- Inline bet panel (moved next to the chosen bet; no separate modal) -->
<div class="bet-inline-panel hidden" id="bet-inline-panel" role="dialog" aria-label="Place bet">
  <div class="bet-slip-head">
    <div class="bet-slip-icon" id="bet-slip-icon">G</div>
    <div style="flex:1;">
      <div class="bet-slip-title" id="bet-slip-title">Green</div>
      <div class="bet-slip-sub" id="bet-slip-sub">2x payout</div>
    </div>
    <button class="modal-close" type="button" data-inline-close aria-label="Close"><?= icon('x', 'icon icon-sm') ?></button>
  </div>
  <div class="bet-slip-balance">
    <span>Available balance</span>
    <strong id="bet-balance">₹0.00</strong>
  </div>
  <div class="field">
    <label class="label" for="bet-amount">Bet amount</label>
    <div class="amount-field">
      <span class="amount-currency">₹</span>
      <input class="input" id="bet-amount" type="number" inputmode="decimal" value="10" min="1" step="1" onfocus="this.select()">
      <button class="amount-max" type="button" data-set-max>MAX</button>
    </div>
    <div class="amount-chips">
      <button class="amount-chip" type="button" data-amount="10">₹10</button>
      <button class="amount-chip" type="button" data-amount="50">₹50</button>
      <button class="amount-chip active" type="button" data-amount="100">₹100</button>
      <button class="amount-chip" type="button" data-amount="500">₹500</button>
      <button class="amount-chip" type="button" data-amount="1000">₹1K</button>
    </div>
  </div>
  <p class="bet-balance-message" id="bet-balance-message" aria-live="polite"></p>
  <a class="bet-add-money" id="bet-add-money" href="/Game/user/wallet.php?action=deposit" hidden>Add money</a>
  <div class="payout-preview">
    <span>Potential payout</span>
    <strong id="bet-potential">₹0.00</strong>
  </div>
  <div class="bet-slip-actions">
    <button class="btn btn-ghost" type="button" data-inline-close>Cancel</button>
    <button class="btn btn-primary" type="button" id="bet-submit"><?= icon('zap', 'icon icon-sm') ?> Place bet</button>
  </div>
</div>

<!-- Rules -->
<div class="modal" id="rules-modal">
  <div class="modal-card" role="dialog" aria-modal="true" aria-label="How to play">
    <div class="modal-head">
      <div>
        <h2 class="modal-title">How to play</h2>
        <p class="modal-sub">Color prediction in four simple steps</p>
      </div>
      <button class="modal-close" type="button" data-close aria-label="Close"><?= icon('x', 'icon icon-sm') ?></button>
    </div>
    <div style="display:flex;flex-direction:column;gap:12px;">
      <div style="display:flex;gap:10px;">
        <span class="rank-pos" style="background:var(--brand-soft);color:var(--brand-3);">1</span>
        <p class="fs-12 text-soft">Pick a color, a number from 0–9, or Big / Small and place your bet.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <span class="rank-pos" style="background:var(--brand-soft);color:var(--brand-3);">2</span>
        <p class="fs-12 text-soft">Betting closes automatically when the round timer reaches 00:00.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <span class="rank-pos" style="background:var(--brand-soft);color:var(--brand-3);">3</span>
        <p class="fs-12 text-soft">The winning number is revealed and payouts are credited instantly.</p>
      </div>
      <div style="display:flex;gap:10px;">
        <span class="rank-pos" style="background:var(--brand-soft);color:var(--brand-3);">4</span>
        <p class="fs-12 text-soft">Green / Red / Big / Small pay 2x, Violet pays 4.5x, numbers pay 9x and 0 &amp; 5 pay 20x.</p>
      </div>
    </div>
    <div class="result-meta" style="justify-content:flex-start;margin:16px 0 0;">
      <span class="badge badge-success">Green</span>
      <span class="badge badge-danger">Red</span>
      <span class="badge badge-brand">Violet</span>
      <span class="badge badge-gold">Big</span>
      <span class="badge badge-info">Small</span>
    </div>
    <button class="btn btn-primary btn-block" type="button" data-close style="margin-top:18px;">Got it</button>
  </div>
</div>

<!-- Result reveal -->
<div class="result-overlay" id="result-overlay">
  <div class="result-card" role="dialog" aria-modal="true" aria-label="Round result">
    <div class="confetti-layer" id="confetti"></div>
    <div class="result-kicker">Round settled</div>
    <div class="result-title" id="result-title">Round result</div>
    <div class="result-ball-wrap">
      <span class="ball ball-xl ball-violet" id="result-ball">–</span>
    </div>
    <div class="result-meta">
      <span class="badge badge-brand" id="result-color">—</span>
      <span class="badge badge-gold" id="result-size">—</span>
    </div>
    <div class="result-payout" id="result-payout">
      <span class="label" id="result-payout-label">Total payout</span>
      <strong id="result-payout-value">₹0.00</strong>
    </div>
    <button class="btn btn-primary btn-block" type="button" id="result-close">Continue playing</button>
  </div>
</div>

<?php
$pageScript = ['/Game/assets/js/game.js?v=21'];
require_once __DIR__ . '/includes/foot.php';
?>
