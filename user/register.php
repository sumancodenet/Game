<?php
// user/login.php — Player sign in / sign up
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../assets/icons.php';

if (isset($_GET['logout'])) {
    $token = (string)($_GET['token'] ?? '');
    if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        header('Location: ' . BASE . '/user/home.php');
        exit;
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . BASE . '/user/login.php');
    exit;
}

if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'user') {
    header('Location: ' . BASE . '/user/home.php');
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0b0907">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title>Join the Club · LuckyX Royale</title>
<link rel="icon" type="image/svg+xml" href="<?= BASE ?>/assets/img/logo-royale.svg?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/Game/assets/css/theme.css?v=4">
<link rel="stylesheet" href="/Game/assets/css/user.css?v=44">
<script>window.BASE = '<?= BASE ?>'; window.WX_LOGIN = window.BASE + '/user/login.php';</script>
<script src="/Game/assets/js/core.js?v=3"></script>
</head>
<body class="auth-body">
<div class="bg-aura" aria-hidden="true"><span></span><span></span><span></span></div>

<div class="auth-wrap">
  <aside class="auth-visual">
    <div class="auth-visual-brand">
      <img src="<?= BASE ?>/assets/img/logo-royale.svg?v=2" alt="">
      <span>LuckyX <em>Royale</em></span>
    </div>
    <div>
      <div class="auth-visual-copy">
        <h2>Take your seat.<br><em>Own the night.</em></h2>
        <p>Private tables, 60-second rounds and instant payouts. Step past the velvet rope and play with the club.</p>
      </div>
      <div class="auth-feature-list">
        <div class="auth-feature">
          <span class="auth-feature-icon"><?= icon('chip', 'icon icon-sm') ?></span>
          Live tables and 60-second rounds, 24/7
        </div>
        <div class="auth-feature">
          <span class="auth-feature-icon"><?= icon('wallet', 'icon icon-sm') ?></span>
          Instant wallet credits on every win
        </div>
        <div class="auth-feature">
          <span class="auth-feature-icon"><?= icon('shield-check', 'icon icon-sm') ?></span>
          Secure sessions and protected payouts
        </div>
      </div>
    </div>
    <div class="auth-visual-foot">LuckyX Royale · 18+ only · Play responsibly</div>
  </aside>

  <section class="auth-card">
    <div class="auth-logo">
      <img src="<?= BASE ?>/assets/img/logo-royale.svg?v=2" alt="LuckyX Royale">
      <span class="auth-logo-name">LuckyX Royale</span>
    </div>

    <h1 class="auth-title" id="auth-title">Claim your seat</h1>
    <p class="auth-sub" id="auth-sub">Open a Royale account in under a minute.</p>

    <form class="auth-form" id="register-form" autocomplete="on">
      <div class="field">
        <label class="label" for="reg-username">Username</label>
        <div class="input-wrap">
          <span class="input-icon"><?= icon('user', 'icon icon-sm') ?></span>
          <input class="input" id="reg-username" name="username" type="text" placeholder="Choose a username" autocomplete="username" minlength="3" maxlength="30" required>
        </div>
      </div>
      <div class="field">
        <label class="label" for="reg-email">Email address</label>
        <div class="input-wrap">
          <span class="input-icon"><?= icon('mail', 'icon icon-sm') ?></span>
          <input class="input" id="reg-email" name="email" type="email" placeholder="you@example.com" autocomplete="email" required>
        </div>
      </div>
      <div class="field">
        <label class="label" for="reg-phone">Phone <span style="text-transform:none;letter-spacing:0;font-weight:600;">(optional)</span></label>
        <div class="input-wrap">
          <span class="input-icon"><?= icon('smartphone', 'icon icon-sm') ?></span>
          <input class="input" id="reg-phone" name="phone" type="tel" inputmode="numeric" placeholder="10-digit mobile number" autocomplete="tel">
        </div>
      </div>
      <div class="field">
        <label class="label" for="reg-password">Password</label>
        <div class="input-wrap">
          <span class="input-icon"><?= icon('lock', 'icon icon-sm') ?></span>
          <input class="input" id="reg-password" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" minlength="8" required>
          <button class="auth-password-toggle" type="button" data-toggle-password="reg-password" aria-label="Show password"><?= icon('eye', 'icon icon-sm') ?></button>
        </div>
      </div>
      <div class="terms-row">
        <button class="terms-accept" id="terms-accept" type="button" aria-pressed="false" aria-label="Accept Terms and Conditions">
          <span class="terms-check" aria-hidden="true"><?= icon('check', 'icon icon-xs') ?></span>
        </button>
        <span class="terms-line">I have read and accept the <a class="terms-link" href="/Game/user/terms.php" target="_blank" rel="noopener">Terms &amp; Conditions</a></span>
      </div>
      <button class="btn btn-primary btn-block auth-submit" type="submit" id="register-submit" disabled>
        <?= icon('crown', 'icon icon-sm') ?> Join the Royale Club
      </button>
      <a class="btn btn-ghost btn-block auth-submit" href="/Game/user/login.php" style="margin-top:0;">
        <?= icon('user', 'icon icon-sm') ?> Already a player? Sign in
      </a>
    </form>

    <div class="auth-badges">
      <span class="auth-badge"><?= icon('shield-check', 'icon icon-xs') ?> SSL secured</span>
      <span class="auth-badge"><?= icon('zap', 'icon icon-xs') ?> Instant payouts</span>
      <span class="auth-badge"><?= icon('users', 'icon icon-xs') ?> Live players</span>
    </div>

    <p class="auth-footer">By entering you confirm you are 18+ and accept the house rules.<br>Need a hand? Contact the concierge from the app.</p>
  </section>
</div>

<div id="toast-root"></div>
<script>
(function () {
  'use strict';

  const registerForm = document.getElementById('register-form');
  const termsBtn = document.getElementById('terms-accept');
  const submitBtn = document.getElementById('register-submit');
  let termsAccepted = false;

  if (termsBtn && submitBtn) {
    termsBtn.addEventListener('click', function () {
      termsAccepted = !termsAccepted;
      termsBtn.classList.toggle('accepted', termsAccepted);
      termsBtn.setAttribute('aria-pressed', String(termsAccepted));
      submitBtn.disabled = !termsAccepted;
    });
  }

  document.addEventListener('click', function (event) {
    const toggle = event.target.closest('[data-toggle-password]');
    if (toggle) {
      const input = document.getElementById(toggle.getAttribute('data-toggle-password'));
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      toggle.innerHTML = show
        ? '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'
        : '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
      toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    }
  });

  registerForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    if (!termsAccepted) {
      showToast('Please accept the Terms & Conditions first', 'warning');
      return;
    }
    const btn = document.getElementById('register-submit');
    const payload = {
      action: 'register',
      username: document.getElementById('reg-username').value.trim(),
      email: document.getElementById('reg-email').value.trim(),
      phone: document.getElementById('reg-phone').value.trim(),
      password: document.getElementById('reg-password').value,
    };
    if (payload.username.length < 3) {
      showToast('Username must be at least 3 characters', 'warning');
      return;
    }
    if (payload.password.length < 8) {
      showToast('Password must be at least 8 characters', 'warning');
      return;
    }
    setLoading(btn, true);
    const data = await api('/user/auth', payload);
    setLoading(btn, false);
    if (data && data.success) {
      showToast('Account created. Let the games begin!', 'success');
      setTimeout(function () { window.location.href = '/Game/user/home.php'; }, 500);
    } else {
      showToast((data && data.message) || 'Could not create account', 'error');
    }
  });

  const first = document.getElementById('reg-username');
  if (first) setTimeout(function () { first.focus(); }, 60);
})();
</script>
</body>
</html>
