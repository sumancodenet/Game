<?php
// admin/login.php — Admin sign in
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../assets/icons.php';

if (isset($_GET['logout'])) {
    $token = (string)($_GET['token'] ?? '');
    if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        header('Location: ' . BASE . '/admin/login.php');
        exit;
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . BASE . '/admin/login.php');
    exit;
}

if (!empty($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: ' . BASE . '/admin/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#05070d">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title>Admin sign in · LuckyX</title>
<link rel="icon" type="image/svg+xml" href="<?= BASE ?>/assets/img/logo.svg?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/Game/assets/css/theme.css">
<link rel="stylesheet" href="/Game/assets/css/admin.css">
<script>window.BASE = '<?= BASE ?>'; window.WX_LOGIN = window.BASE + '/admin/login.php';</script>
<script src="/Game/assets/js/core.js"></script>
</head>
<body class="admin-login-body">
<div class="admin-login-wrap">
  <aside class="admin-login-visual">
    <div class="admin-login-visual-brand">
      <img src="<?= BASE ?>/assets/img/logo.svg?v=2" alt="">
      <span>LuckyX Admin</span>
    </div>
    <div>
      <div class="admin-login-visual-copy">
        <h2>Run the floor.<br><em>Own the outcome.</em></h2>
        <p>Live round control, player management, deposits and payouts — one secure console for the entire platform.</p>
      </div>
      <div class="admin-login-features">
        <div class="admin-login-feature"><?= icon('activity', 'icon icon-sm') ?> Real-time revenue and activity</div>
        <div class="admin-login-feature"><?= icon('target', 'icon icon-sm') ?> Forced result and round control</div>
        <div class="admin-login-feature"><?= icon('shield-check', 'icon icon-sm') ?> Audited admin actions</div>
      </div>
    </div>
    <div class="admin-login-visual-foot">Restricted access · Authorised administrators only</div>
  </aside>

  <section class="admin-login-card">
    <div class="admin-login-brand">
      <img src="<?= BASE ?>/assets/img/logo.svg?v=2" alt="LuckyX">
      <span class="admin-login-brand-name">LuckyX</span>
    </div>
    <h1 class="admin-login-title">Admin console</h1>
    <p class="admin-login-sub">Sign in with your administrator credentials.</p>

    <form class="admin-login-form" id="admin-login-form">
      <div class="field">
        <label class="label" for="admin-username">Username</label>
        <div class="input-wrap">
          <span class="input-icon"><?= icon('user', 'icon icon-sm') ?></span>
          <input class="input" id="admin-username" name="username" type="text" placeholder="Administrator username" autocomplete="username" required>
        </div>
      </div>
      <div class="field">
        <label class="label" for="admin-password">Password</label>
        <div class="input-wrap">
          <span class="input-icon"><?= icon('lock', 'icon icon-sm') ?></span>
          <input class="input" id="admin-password" name="password" type="password" placeholder="Enter password" autocomplete="current-password" required>
          <button class="auth-password-toggle" type="button" id="admin-password-toggle" aria-label="Show password"><?= icon('eye', 'icon icon-sm') ?></button>
        </div>
      </div>
      <button class="btn btn-primary btn-block" type="submit" id="admin-login-submit" style="height:50px;border-radius:14px;font-size:14px;">
        <?= icon('shield-check', 'icon icon-sm') ?> Sign in securely
      </button>
    </form>

    <div class="admin-login-security"><?= icon('lock', 'icon icon-xs') ?> Sessions are encrypted and admin actions are logged.</div>
    <p class="admin-login-foot">Not an administrator? <a href="/Game/user/login.php" style="color:var(--brand-3);font-weight:700;">Go to player site</a></p>
  </section>
</div>

<div id="toast-root"></div>
<script>
(function () {
  'use strict';

  const form = document.getElementById('admin-login-form');
  const toggle = document.getElementById('admin-password-toggle');
  const password = document.getElementById('admin-password');

  toggle.addEventListener('click', function () {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    toggle.innerHTML = show
      ? '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'
      : '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>';
  });

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    const btn = document.getElementById('admin-login-submit');
    setLoading(btn, true);
    const data = await api('/admin/auth', {
      action: 'login',
      username: document.getElementById('admin-username').value.trim(),
      password: password.value,
    });
    setLoading(btn, false);
    if (data && data.success) {
      showToast('Signed in. Loading console…', 'success');
      setTimeout(function () { window.location.href = '/Game/admin/dashboard.php'; }, 450);
    } else {
      showToast((data && data.message) || 'Sign in failed', 'error');
      password.select();
    }
  });
})();
</script>
</body>
</html>
