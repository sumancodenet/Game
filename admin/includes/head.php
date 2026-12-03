<?php
/**
 * admin/includes/head.php — Admin shell header.
 * Set $pageTitle, $pageSub, $activeAdminNav before including.
 */
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../assets/icons.php';

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ' . BASE . '/admin/login.php');
    exit;
}

$pageTitle = $pageTitle ?? 'Dashboard';
$pageSub = $pageSub ?? 'Platform overview and live operations';
$activeAdminNav = $activeAdminNav ?? 'dashboard';
$adminUsername = (string)($_SESSION['username'] ?? 'Admin');
$adminInitial = initial_of($adminUsername);

$navGroups = [
    'Overview' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/Game/admin/dashboard.php', 'icon' => 'dashboard'],
        ['key' => 'reports', 'label' => 'Reports', 'href' => '/Game/admin/reports.php', 'icon' => 'trend-up'],
    ],
    'Games' => [
        ['key' => 'result-control', 'label' => 'Result control', 'href' => '/Game/admin/result-control.php', 'icon' => 'target'],
    ],
    'Players' => [
        ['key' => 'users', 'label' => 'Players', 'href' => '/Game/admin/users.php', 'icon' => 'users'],
    ],
    'Finance' => [
        ['key' => 'transactions', 'label' => 'Transactions', 'href' => '/Game/admin/transactions.php', 'icon' => 'activity'],
        ['key' => 'payments', 'label' => 'Deposits', 'href' => '/Game/admin/payments.php', 'icon' => 'credit-card'],
        ['key' => 'withdrawals', 'label' => 'Withdrawals', 'href' => '/Game/admin/withdrawals.php', 'icon' => 'banknote', 'badge' => 'withdrawals'],
        ['key' => 'deposit-requests', 'label' => 'Manual deposits', 'href' => '/Game/admin/deposit-requests.php', 'icon' => 'wallet'],
        ['key' => 'payment-methods', 'label' => 'Payment methods', 'href' => '/Game/admin/payment-methods.php', 'icon' => 'qr-code'],
    ],
    'System' => [
        ['key' => 'settings', 'label' => 'Settings', 'href' => '/Game/admin/settings.php', 'icon' => 'settings'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#05070d">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($pageTitle) ?> · LuckyX Admin</title>
<link rel="icon" type="image/svg+xml" href="<?= BASE ?>/assets/img/logo.svg?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/Game/assets/css/theme.css?v=3">
<link rel="stylesheet" href="/Game/assets/css/admin.css?v=6">
<script>window.BASE = '<?= BASE ?>'; window.WX_LOGIN = window.BASE + '/admin/login.php';</script>
<script src="/Game/assets/js/core.js"></script>
<script src="/Game/assets/js/admin.js"></script>
</head>
<body class="admin-body">
<div class="sidebar-overlay" id="sidebar-overlay"></div>
<div class="admin-shell">
  <aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="/Game/admin/dashboard.php">
      <img src="<?= BASE ?>/assets/img/logo.svg?v=2" alt="">
      <span class="sidebar-brand-text">
        <span class="sidebar-brand-name">LuckyX</span>
        <span class="sidebar-brand-sub">Admin console</span>
      </span>
    </a>

    <nav class="sidebar-nav">
      <?php foreach ($navGroups as $group => $links): ?>
        <div class="nav-group">
          <div class="nav-group-label"><?= e($group) ?></div>
          <?php foreach ($links as $link): ?>
            <a class="side-link <?= $activeAdminNav === $link['key'] ? 'active' : '' ?>" href="<?= e($link['href']) ?>">
              <?= icon($link['icon'], 'icon icon-sm') ?>
              <span><?= e($link['label']) ?></span>
              <?php if (!empty($link['badge'])): ?>
                <span class="side-badge" data-badge="<?= e($link['badge']) ?>"></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
      <a class="side-view-site" href="/Game/user/home.php" target="_blank" rel="noopener">
        <?= icon('external', 'icon icon-sm') ?> View player site
      </a>
      <div class="admin-user-card">
        <span class="avatar"><?= e($adminInitial) ?></span>
        <div class="admin-user-info">
          <strong><?= e($adminUsername) ?></strong>
          <span>Super admin</span>
        </div>
        <a class="icon-btn" href="/Game/admin/login.php?logout=1&amp;token=<?= e(csrf_token()) ?>" title="Sign out" aria-label="Sign out">
          <?= icon('logout', 'icon icon-sm') ?>
        </a>
      </div>
    </div>
  </aside>

  <div class="admin-main">
    <header class="topbar">
      <div class="topbar-left">
        <button class="icon-btn topbar-hamburger" id="sidebar-toggle" type="button" aria-label="Toggle menu"><?= icon('menu', 'icon icon-sm') ?></button>
        <div>
          <div class="topbar-title"><?= e($pageTitle) ?></div>
          <div class="topbar-sub"><?= e($pageSub) ?></div>
        </div>
      </div>
      <div class="topbar-right">
        <div class="live-clock">
          <strong id="live-clock-time">--:--:--</strong>
          <span id="live-clock-date">—</span>
        </div>
        <a class="icon-btn topbar-bell" href="/Game/admin/withdrawals.php" title="Pending withdrawals" aria-label="Pending withdrawals">
          <?= icon('bell', 'icon icon-sm') ?>
          <span class="bell-dot" data-badge="bell"></span>
        </a>
        <a class="topbar-avatar" href="/Game/admin/settings.php" title="Account settings">
          <span class="avatar"><?= e($adminInitial) ?></span>
          <span class="topbar-avatar-info">
            <strong><?= e($adminUsername) ?></strong>
            <span>Administrator</span>
          </span>
        </a>
      </div>
    </header>

    <main class="admin-content">
