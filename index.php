<?php
// index.php — Player landing splash. Opens the Royale lobby after 5 seconds.
require_once __DIR__ . '/config/session.php';

// Returning players skip the splash entirely.
$role = $_SESSION['user_role'] ?? '';
if (!empty($_SESSION['user_id']) && $role === 'user') {
    header('Location: ' . BASE . '/user/home.php');
    exit;
}
if (!empty($_SESSION['user_id']) && $role === 'admin') {
    header('Location: ' . BASE . '/admin/dashboard.php');
    exit;
}

$redirect = BASE . '/user/login.php';
$logo = BASE . '/assets/img/logo-royale.svg?v=2';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#070605">
<meta name="robots" content="noindex">
<title>LuckyX Royale · Private Players' Lobby</title>
<link rel="icon" type="image/svg+xml" href="<?= $logo ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #070605;
    --gold: #d8b76a;
    --gold-hi: #f8e9bb;
    --gold-lo: #8c6a2f;
    --ruby: #a3283b;
    --cream: #f4ecd9;
    --muted: #a3947b;
  }
  * { box-sizing: border-box; }
  html, body { margin: 0; min-height: 100%; }
  body {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100svh;
    padding: 28px 18px;
    overflow-x: hidden;
    position: relative;
    isolation: isolate;
    color: var(--cream);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background:
      radial-gradient(1000px 680px at 50% -12%, rgba(163, 40, 59, 0.34), transparent 60%),
      radial-gradient(760px 580px at 8% 102%, rgba(216, 183, 106, 0.1), transparent 58%),
      radial-gradient(680px 600px at 94% 90%, rgba(163, 40, 59, 0.14), transparent 60%),
      var(--ink);
  }
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    z-index: -2;
    pointer-events: none;
    background-image:
      repeating-linear-gradient(45deg, rgba(216, 183, 106, 0.055) 0 1px, transparent 1px 22px),
      repeating-linear-gradient(-45deg, rgba(216, 183, 106, 0.038) 0 1px, transparent 1px 22px);
    -webkit-mask-image: radial-gradient(circle at 50% 42%, #000 0%, transparent 78%);
    mask-image: radial-gradient(circle at 50% 42%, #000 0%, transparent 78%);
  }
  body::after {
    content: '';
    position: fixed;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background: radial-gradient(circle at 50% 44%, transparent 32%, rgba(0, 0, 0, 0.6) 100%);
  }
  .suit {
    position: fixed;
    z-index: -1;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: clamp(110px, 19vw, 220px);
    line-height: 1;
    color: rgba(216, 183, 106, 0.07);
    pointer-events: none;
    user-select: none;
    animation: drift 9s ease-in-out infinite;
  }
  .suit.red { color: rgba(163, 40, 59, 0.16); }
  .suit.s1 { top: 4%; left: 3%; transform: rotate(-14deg); }
  .suit.s2 { top: 12%; right: 2%; transform: rotate(16deg); animation-delay: -2.5s; }
  .suit.s3 { bottom: 2%; left: 5%; transform: rotate(10deg); animation-delay: -5s; }
  .suit.s4 { bottom: 6%; right: 3%; transform: rotate(-18deg); animation-delay: -7s; }

  .club-card {
    position: relative;
    width: min(100%, 420px);
    padding: 34px 30px 26px;
    text-align: center;
    border-radius: 22px;
    border: 1px solid rgba(216, 183, 106, 0.34);
    background:
      radial-gradient(120% 78% at 50% 0%, rgba(163, 40, 59, 0.2), transparent 55%),
      linear-gradient(180deg, rgba(25, 19, 13, 0.94), rgba(9, 7, 5, 0.97));
    box-shadow:
      0 44px 100px rgba(0, 0, 0, 0.72),
      0 0 0 6px rgba(216, 183, 106, 0.035),
      inset 0 1px 0 rgba(255, 246, 205, 0.16);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    animation: rise 0.9s cubic-bezier(0.22, 0.68, 0.24, 1) both;
  }
  .club-card::before {
    content: '';
    position: absolute;
    inset: 10px;
    border: 1px solid rgba(216, 183, 106, 0.15);
    border-radius: 14px;
    pointer-events: none;
  }
  .corner {
    position: absolute;
    width: 18px;
    height: 18px;
    border: 2px solid rgba(216, 183, 106, 0.72);
    pointer-events: none;
  }
  .corner.tl { top: 16px; left: 16px; border-right: 0; border-bottom: 0; border-radius: 6px 0 0 0; }
  .corner.tr { top: 16px; right: 16px; border-left: 0; border-bottom: 0; border-radius: 0 6px 0 0; }
  .corner.bl { bottom: 16px; left: 16px; border-right: 0; border-top: 0; border-radius: 0 0 0 6px; }
  .corner.br { bottom: 16px; right: 16px; border-left: 0; border-top: 0; border-radius: 0 0 6px 0; }

  .eyebrow {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-size: 8.5px;
    font-weight: 700;
    letter-spacing: 0.34em;
    text-transform: uppercase;
    color: var(--gold);
  }
  .eyebrow::before, .eyebrow::after {
    content: '';
    width: 26px;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(216, 183, 106, 0.6));
  }
  .eyebrow::after { transform: scaleX(-1); }

  .logo-ring {
    position: relative;
    display: grid;
    place-items: center;
    width: 94px;
    height: 94px;
    margin: 24px auto 20px;
    border-radius: 50%;
    border: 1px solid rgba(216, 183, 106, 0.42);
    background: radial-gradient(circle at 50% 34%, rgba(216, 183, 106, 0.22), rgba(7, 6, 5, 0.92) 70%);
    box-shadow:
      0 0 46px rgba(216, 183, 106, 0.18),
      inset 0 0 22px rgba(216, 183, 106, 0.08);
  }
  .logo-ring::before {
    content: '';
    position: absolute;
    inset: -6px;
    border-radius: 50%;
    border: 1px dashed rgba(216, 183, 106, 0.25);
    animation: spin 30s linear infinite;
  }
  .logo-ring::after {
    content: '';
    position: absolute;
    inset: 7px;
    border-radius: 50%;
    border: 1px solid rgba(216, 183, 106, 0.12);
  }
  .logo-ring img {
    position: relative;
    z-index: 1;
    width: 60px;
    height: 60px;
    border-radius: 15px;
    filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.5));
  }

  h1 {
    margin: 0;
    font-family: 'Cinzel', Georgia, serif;
    font-size: clamp(30px, 7vw, 37px);
    font-weight: 700;
    line-height: 1;
    letter-spacing: 0.1em;
    background: linear-gradient(180deg, #fff8e4 0%, #f0d78c 52%, #b98d36 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    filter: drop-shadow(0 5px 22px rgba(216, 183, 106, 0.18));
  }
  .royale {
    margin-top: 9px;
    padding-left: 0.62em;
    font-family: 'Cinzel', Georgia, serif;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 0.62em;
    text-transform: uppercase;
    color: var(--gold);
  }
  .tagline {
    margin: 12px 0 0;
    font-family: 'Cinzel', Georgia, serif;
    font-size: 11.5px;
    letter-spacing: 0.06em;
    color: #cdbfa4;
  }
  .suits {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 13px;
    margin: 18px 0 0;
    font-family: Georgia, 'Times New Roman', serif;
    font-size: 15px;
    color: #d8b76a;
    opacity: 0.86;
  }
  .suits .red { color: #c4445a; }
  .suits i {
    width: 3px;
    height: 3px;
    border-radius: 50%;
    background: rgba(216, 183, 106, 0.36);
  }

  .divider {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 22px 0 18px;
    color: rgba(216, 183, 106, 0.5);
  }
  .divider::before, .divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(216, 183, 106, 0.28));
  }
  .divider::after { transform: scaleX(-1); }
  .divider span { font-size: 12px; }

  .status { text-align: left; }
  .status-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 9px;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: #c9b993;
  }
  .deal { display: inline-flex; gap: 4px; }
  .deal i {
    width: 4px;
    height: 4px;
    border-radius: 50%;
    background: var(--gold);
    animation: blink 1.4s ease-in-out infinite;
  }
  .deal i:nth-child(2) { animation-delay: 0.18s; }
  .deal i:nth-child(3) { animation-delay: 0.36s; }
  .bar {
    position: relative;
    height: 4px;
    border-radius: 999px;
    overflow: hidden;
    background: rgba(216, 183, 106, 0.12);
    box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.5);
  }
  .bar span {
    position: absolute;
    inset: 0 auto 0 0;
    width: 0;
    border-radius: inherit;
    background: linear-gradient(90deg, #8c6a2f, #e3bf63 55%, #fff3c0);
    box-shadow: 0 0 14px rgba(227, 191, 99, 0.45);
    animation: fill 5s linear forwards;
  }
  .bar span::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.7), transparent);
    animation: sweep 1.8s ease-in-out infinite;
  }
  .status p {
    margin: 10px 0 0;
    font-size: 10px;
    line-height: 1.5;
    color: var(--muted);
  }

  .enter {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    width: 100%;
    margin-top: 18px;
    padding: 13px 18px;
    border-radius: 11px;
    border: 1px solid rgba(255, 246, 205, 0.5);
    background: linear-gradient(180deg, #fff0b5 0%, #e7c469 42%, #bd9138 78%, #9a7228 100%);
    box-shadow:
      0 12px 28px rgba(150, 105, 22, 0.28),
      inset 0 1px 0 rgba(255, 255, 255, 0.72);
    color: #261804;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    text-decoration: none;
    transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
  }
  .enter:hover {
    transform: translateY(-1px);
    filter: brightness(1.05);
    box-shadow:
      0 16px 34px rgba(150, 105, 22, 0.36),
      inset 0 1px 0 rgba(255, 255, 255, 0.78);
  }
  .enter:focus-visible { outline: 2px solid #fff3c0; outline-offset: 3px; }
  .enter svg { width: 14px; height: 14px; }

  .foot {
    margin-top: 18px;
    font-size: 8px;
    font-weight: 600;
    letter-spacing: 0.2em;
    text-transform: uppercase;
    color: #7f7059;
  }
  .foot b { color: #b9a67f; font-weight: 700; }

  @keyframes fill { to { width: 100%; } }
  @keyframes sweep { 0% { transform: translateX(-100%); } 100% { transform: translateX(100%); } }
  @keyframes rise { from { opacity: 0; transform: translateY(26px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
  @keyframes spin { to { transform: rotate(360deg); } }
  @keyframes blink { 0%, 100% { opacity: 0.25; transform: translateY(0); } 50% { opacity: 1; transform: translateY(-2px); } }
  @keyframes drift { 0%, 100% { translate: 0 0; } 50% { translate: 0 -12px; } }

  @media (max-width: 380px) {
    .club-card { padding: 28px 22px 22px; }
    .logo-ring { width: 82px; height: 82px; margin-top: 20px; }
    .logo-ring img { width: 52px; height: 52px; }
    .suit { font-size: 96px; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: 0.001ms !important; animation-iteration-count: 1 !important; }
    .bar span { width: 100%; }
  }
</style>
<noscript><meta http-equiv="refresh" content="5;url=<?= htmlspecialchars($redirect, ENT_QUOTES) ?>"></noscript>
</head>
<body>
  <span class="suit s1" aria-hidden="true">♠</span>
  <span class="suit s2 red" aria-hidden="true">♥</span>
  <span class="suit s3" aria-hidden="true">♣</span>
  <span class="suit s4 red" aria-hidden="true">♦</span>

  <main class="club-card">
    <span class="corner tl" aria-hidden="true"></span>
    <span class="corner tr" aria-hidden="true"></span>
    <span class="corner bl" aria-hidden="true"></span>
    <span class="corner br" aria-hidden="true"></span>

    <div class="eyebrow">Private players' lobby</div>

    <div class="logo-ring">
      <img src="<?= $logo ?>" alt="LuckyX Royale">
    </div>

    <h1>LuckyX</h1>
    <div class="royale">Royale</div>
    <p class="tagline">Where the night deals the cards.</p>

    <div class="suits" aria-hidden="true">
      <span>♠</span><i></i><span class="red">♥</span><i></i><span>♣</span><i></i><span class="red">♦</span>
    </div>

    <div class="divider" aria-hidden="true"><span>♛</span></div>

    <div class="status" role="status" aria-live="polite">
      <div class="status-top">
        <span>Shuffling the deck</span>
        <span class="deal" aria-hidden="true"><i></i><i></i><i></i></span>
      </div>
      <div class="bar" role="progressbar" aria-label="Opening the Royale lobby"><span></span></div>
      <p>Your seat is being prepared — auto entry in 5 seconds.</p>
    </div>

    <a class="enter" href="<?= htmlspecialchars($redirect, ENT_QUOTES) ?>">
      Enter the lobby
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
    </a>

    <div class="foot" style="margin-top:10px;">
      New here? <a href="<?= BASE ?>/user/register.php" style="color:#d8b76a;font-weight:700;">Create your account</a>
    </div>

    <div class="foot"><b>18+</b> · Play responsibly · High stakes · 24/7 tables</div>
  </main>

<script>
  setTimeout(function () {
    window.location.replace('<?= htmlspecialchars($redirect, ENT_QUOTES) ?>');
  }, 5000);
</script>
</body>
</html>
