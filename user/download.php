<?php
// user/download.php — LuckyX Royale APK download page
$pageTitle = 'Download App';
$activeNav = 'download';
require_once __DIR__ . '/includes/head.php';
?><a href="/Game/user/home.php" class="back-btn" aria-label="Back to home"><svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="M19 5v7a2 2 0 0 1-2 2H7"/><line x1="12" x2="12" y1="1" y2="3"/><line x1="12" x2="12" y1="21" y2="23"/></svg> Back</a><div class="page-head anim-up">
  <div>
    <span class="page-kicker"><?= icon('chip', 'icon icon-xs') ?> Royale Club · Mobile App</span>
    <h1 class="page-title">Download App</h1>
    <p class="page-sub">LuckyX Royale khelne ke liye official Android app download karein.</p>
  </div>
</div>

<section class="section anim-up delay-1">
  <div class="card card-pad">
    <div class="app-info">
      <div class="app-icon-wrap">
        <img src="<?= BASE ?>/assets/img/logo-royale.svg?v=2" alt="LuckyX Royale" class="app-icon">
        <span class="app-badge">APK</span>
      </div>
      <div class="app-details">
        <div class="app-name">LuckyX Royale</div>
        <div class="app-version">Version 1.0.0 <span class="fs-10 text-muted">· Android 8+</span></div>
        <div class="app-size">Size: <span class="fw-700">~12 MB</span></div>
      </div>
    </div>

    <div class="download-actions">
      <a id="download-apk" class="btn btn-primary btn-block" href="#" target="_blank" rel="noopener">
        <span><?= icon('download', 'icon icon-sm') ?> Download APK</span>
        <span class="fs-11 text-muted ml-auto">Tap to install</span>
      </a>
      <p class="fs-10 text-muted text-center mt-10">Install hone ke baad "Install from unknown sources" enable karein.</p>
    </div>

    <div class="features-grid mt-16">
      <div class="feature-item"><span class="f-icon"><?= icon('gamepad', 'icon icon-xs') ?></span><div><div class="f-title">Quick Tables</div><div class="f-sub">Color prediction, coin flip, aviator</div></div></div>
      <div class="feature-item"><span class="f-icon"><?= icon('wallet', 'icon icon-xs') ?></span><div><div class="f-title">Instant Cashout</div><div class="f-sub">Wallet, history aur leaderboard</div></div></div>
      <div class="feature-item"><span class="f-icon"><?= icon('shield-check', 'icon icon-xs') ?></span><div><div class="f-title">Secure Login</div><div class="f-sub">Encrypted session aur wallet protection</div></div></div>
      <div class="feature-item"><span class="f-icon"><?= icon('clock', 'icon icon-xs') ?></span><div><div class="f-title">24/7 Support</div><div class="f-sub">Concierge se help lein kabhi bhi</div></div></div>
    </div>

    <div class="note-box mt-14">
      <strong>App security:</strong> ye APK sirf official server se download karein. Third-party stores se bachein.
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var apkUrl = '<?= BASE ?>/assets/apk/LuckyX-Royale.apk';
  var btn = document.getElementById('download-apk');
  if (btn) {
    btn.href = apkUrl;
    btn.addEventListener('click', function () {
      if (typeof ga === 'function') ga('send', 'event', 'App', 'Download APK', 'royale-1.0.0');
    });
  }
})();
</script>

<?php require_once __DIR__ . '/includes/foot.php'; ?>
