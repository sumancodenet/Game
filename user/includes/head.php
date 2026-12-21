<?php
/**
 * user/includes/head.php — App shell header for authenticated user pages.
 * Set $pageTitle and $activeNav before including.
 */
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../assets/icons.php';

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'user') {
    header('Location: ' . BASE . '/user/login.php');
    exit;
}

// Maintenance mode: block players when enabled by admin.
if (function_exists('setting') && (string)setting($pdo, 'maintenance_mode', 'off') === 'on') {
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Maintenance · LuckyX</title>';
    echo '<link rel="stylesheet" href="' . BASE . '/assets/css/theme.css?v=3">';
    echo '</head><body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:var(--bg,#0b0f1a);color:var(--text,#fff);font-family:Inter,system-ui,sans-serif;text-align:center;padding:24px;">';
    echo '<div><div style="font-size:48px;margin-bottom:12px;">🛠️</div>';
    echo '<h1 style="font-size:22px;margin:0 0 8px;">We\'ll be right back</h1>';
    echo '<p style="color:var(--muted,#7f8aa8);max-width:360px;margin:0 auto 16px;">LuckyX is under maintenance. Please check back shortly.</p>';
    echo '<a href="' . BASE . '/user/login.php?logout=1" style="color:var(--brand-3,#a78bfa);font-weight:700;">Sign out</a>';
    echo '</div></body></html>';
    exit;
}

$pageTitle = $pageTitle ?? 'Home';
$activeNav = $activeNav ?? 'home';
$username = (string)($_SESSION['username'] ?? 'Player');
$initial = initial_of($username);
$memberNo = str_pad((string)($_SESSION['user_id'] ?? 0), 5, '0', STR_PAD_LEFT);

// Server-rendered balance so the shell never flashes ₹0.00 before JS loads.
$walletBalance = 0.0;
try {
    $stmt = $pdo->prepare('SELECT balance FROM users WHERE id = ?');
    $stmt->execute([(int)($_SESSION['user_id'] ?? 0)]);
    $walletBalance = (float)$stmt->fetchColumn();
} catch (Throwable $e) {
    $walletBalance = 0.0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#0b0907">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($pageTitle) ?> · LuckyX Royale</title>
<link rel="icon" type="image/svg+xml" href="<?= BASE ?>/assets/img/logo-royale.svg?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/Game/assets/css/theme.css?v=3">
<link rel="stylesheet" href="/Game/assets/css/user.css?v=44">
<script>window.BASE = '<?= BASE ?>'; window.WX_LOGIN = window.BASE + '/user/login.php';</script>
<script src="/Game/assets/js/core.js?v=3"></script>
<script src="/Game/assets/js/app.js"></script>
</head>
<body class="app-body" data-nav="<?= e($activeNav) ?>">
<div class="bg-aura" aria-hidden="true"><span></span><span></span><span></span></div>
<div class="app-shell">
  <header class="app-header">
    <a class="brand" href="/Game/user/home.php" aria-label="LuckyX Royale home">
      <img class="brand-logo" src="<?= BASE ?>/assets/img/logo-royale.svg?v=2" alt="">
      <span class="brand-name">LuckyX</span>
      <span class="brand-badge">ROYALE</span>
    </a>
    <div class="header-actions">
      <a class="balance-pill" href="/Game/user/wallet.php" title="Wallet balance">
        <span class="coin">₹</span>
        <span class="balance-val"><?= e(number_format($walletBalance, 2, '.', '')) ?></span>
      </a>
      <button class="avatar-btn" id="profile-trigger" type="button" aria-label="Account menu">
        <span class="avatar"><?= e($initial) ?></span>
      </button>
    </div>
  </header>

  <div class="profile-menu" id="profile-menu">
    <div class="profile-head">
      <span class="avatar avatar-lg"><?= e($initial) ?></span>
      <div class="profile-head-copy">
        <strong><?= e($username) ?></strong>
        <span class="profile-tier"><?= icon('crown', 'icon icon-xs') ?> Gold member</span>
        <span class="profile-member-no">Member No. <?= e($memberNo) ?></span>
      </div>
    </div>
    <div class="profile-links">
      <a class="profile-link" href="/Game/user/wallet.php"><?= icon('wallet', 'icon icon-sm') ?> My Wallet</a>
      <a class="profile-link" href="/Game/user/history.php"><?= icon('history', 'icon icon-sm') ?> Bet History</a>
      <a class="profile-link" href="/Game/user/leaderboard.php"><?= icon('trophy', 'icon icon-sm') ?> Leaderboard</a>
      <a class="profile-link" href="/Game/user/lounge.php"><?= icon('chat', 'icon icon-sm') ?> Global Chat</a>
      <a class="profile-link danger" href="/Game/user/login.php?logout=1&amp;token=<?= e(csrf_token()) ?>"><?= icon('logout', 'icon icon-sm') ?> Log out</a>
    </div>
  </div>

  <main class="app-main">
