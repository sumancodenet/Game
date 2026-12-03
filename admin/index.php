<?php
// admin/index.php — Admin landing splash. Opens the console login after 5 seconds.
require_once __DIR__ . '/../config/session.php';
$redirect = BASE . '/admin/login.php';
$logo = BASE . '/assets/img/logo.svg?v=2';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#05070d">
<meta name="robots" content="noindex">
<title>LuckyX Admin · Secure Console</title>
<link rel="icon" type="image/svg+xml" href="<?= $logo ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<style>
  :root {
    --ink: #05070d;
    --panel: #0b101a;
    --violet: #8b5cf6;
    --violet-soft: #c4b5fd;
    --cyan: #22d3ee;
    --text: #eef2ff;
    --muted: #7f8aa8;
    --line: rgba(148, 163, 184, 0.14);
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
    color: var(--text);
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
    background:
      radial-gradient(900px 620px at 12% -10%, rgba(124, 58, 237, 0.26), transparent 60%),
      radial-gradient(760px 560px at 100% 108%, rgba(34, 211, 238, 0.12), transparent 58%),
      var(--ink);
  }
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    z-index: -2;
    pointer-events: none;
    background-image:
      linear-gradient(rgba(148, 163, 184, 0.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(148, 163, 184, 0.04) 1px, transparent 1px);
    background-size: 54px 54px;
    -webkit-mask-image: radial-gradient(circle at 50% 38%, #000 0%, transparent 76%);
    mask-image: radial-gradient(circle at 50% 38%, #000 0%, transparent 76%);
  }
  body::after {
    content: '';
    position: fixed;
    inset: 0;
    z-index: -1;
    pointer-events: none;
    background: radial-gradient(circle at 50% 46%, transparent 30%, rgba(0, 0, 0, 0.58) 100%);
  }

  .console {
    position: relative;
    width: min(100%, 460px);
    padding: 36px 32px 26px;
    overflow: hidden;
    border-radius: 24px;
    border: 1px solid rgba(139, 92, 246, 0.28);
    background:
      radial-gradient(110% 70% at 8% 0%, rgba(124, 58, 237, 0.13), transparent 55%),
      linear-gradient(180deg, rgba(17, 23, 38, 0.95), rgba(8, 12, 20, 0.98));
    box-shadow:
      0 44px 100px rgba(0, 0, 0, 0.7),
      0 0 60px rgba(124, 58, 237, 0.09),
      inset 0 1px 0 rgba(255, 255, 255, 0.06);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    animation: rise 0.9s cubic-bezier(0.22, 0.68, 0.24, 1) both;
  }
  .console::before {
    content: '';
    position: absolute;
    top: 0;
    right: 24px;
    left: 24px;
    height: 1px;
    background: linear-gradient(90deg, transparent, rgba(139, 92, 246, 0.7), rgba(34, 211, 238, 0.6), transparent);
  }
  .console::after {
    content: '';
    position: absolute;
    inset: 0;
    pointer-events: none;
    background: repeating-linear-gradient(180deg, transparent 0 3px, rgba(255, 255, 255, 0.012) 3px 4px);
    mix-blend-mode: overlay;
  }
  .console > * { position: relative; z-index: 1; }

  .topline {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 8.5px;
    font-weight: 700;
    letter-spacing: 0.28em;
    text-transform: uppercase;
    color: #a99bcf;
  }
  .pulse {
    position: relative;
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: var(--cyan);
    box-shadow: 0 0 10px rgba(34, 211, 238, 0.8);
  }
  .pulse::before {
    content: '';
    position: absolute;
    inset: -4px;
    border-radius: 50%;
    border: 1px solid rgba(34, 211, 238, 0.4);
    animation: ping 1.9s ease-out infinite;
  }

  .emblem {
    position: relative;
    display: grid;
    place-items: center;
    width: 96px;
    height: 96px;
    margin: 26px auto 22px;
    border-radius: 27px;
    border: 1px solid rgba(139, 92, 246, 0.4);
    background:
      radial-gradient(circle at 50% 30%, rgba(139, 92, 246, 0.3), rgba(8, 12, 20, 0.9) 72%);
    box-shadow:
      0 0 48px rgba(124, 58, 237, 0.28),
      inset 0 1px 0 rgba(255, 255, 255, 0.1);
  }
  .emblem img {
    width: 62px;
    height: 62px;
    border-radius: 16px;
    filter: drop-shadow(0 8px 22px rgba(0, 0, 0, 0.55));
  }
  .emblem .shield {
    position: absolute;
    right: -7px;
    bottom: -7px;
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 10px;
    border: 1px solid rgba(34, 211, 238, 0.45);
    background: linear-gradient(160deg, #13253a, #0a1420);
    color: var(--cyan);
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.5);
  }
  .emblem .shield svg { width: 16px; height: 16px; }

  h1 {
    margin: 0;
    text-align: center;
    font-family: 'Sora', 'Inter', sans-serif;
    font-size: clamp(27px, 6.4vw, 33px);
    font-weight: 800;
    line-height: 1.05;
    letter-spacing: -0.04em;
    background: linear-gradient(115deg, #ffffff 8%, #c4b5fd 55%, #67e8f9 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
  }
  h1 span {
    font-size: 0.46em;
    font-weight: 700;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: var(--violet-soft);
    -webkit-text-fill-color: var(--violet-soft);
  }
  .tagline {
    margin: 10px 0 0;
    text-align: center;
    font-size: 11px;
    letter-spacing: 0.02em;
    color: var(--muted);
  }

  .status {
    margin-top: 26px;
    padding: 15px 16px 14px;
    border-radius: 14px;
    border: 1px solid var(--line);
    background: rgba(4, 8, 15, 0.55);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.035);
  }
  .status-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #b9c3dc;
  }
  .code {
    padding: 2px 6px;
    border-radius: 4px;
    border: 1px solid rgba(34, 211, 238, 0.18);
    background: rgba(34, 211, 238, 0.06);
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 8px;
    letter-spacing: 0.08em;
    color: #67e8f9;
  }
  .bar {
    position: relative;
    height: 4px;
    border-radius: 999px;
    overflow: hidden;
    background: rgba(148, 163, 184, 0.12);
    box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.5);
  }
  .bar span {
    position: absolute;
    inset: 0 auto 0 0;
    width: 0;
    border-radius: inherit;
    background: linear-gradient(90deg, #7c5cff, #a78bfa 52%, #22d3ee);
    box-shadow: 0 0 16px rgba(124, 92, 255, 0.55);
    animation: fill 5s linear forwards;
  }
  .bar span::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.65), transparent);
    animation: sweep 1.8s ease-in-out infinite;
  }
  .status p {
    margin: 10px 0 0;
    font-size: 10px;
    line-height: 1.5;
    color: var(--muted);
  }

  .chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    justify-content: center;
    margin-top: 18px;
  }
  .chips span {
    padding: 5px 9px;
    border-radius: 999px;
    border: 1px solid rgba(148, 163, 184, 0.15);
    background: rgba(148, 163, 184, 0.04);
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #94a3b8;
  }

  .skip {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    margin-top: 20px;
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid rgba(139, 92, 246, 0.3);
    background: linear-gradient(180deg, rgba(124, 58, 237, 0.16), rgba(124, 58, 237, 0.06));
    color: #ddd6fe;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    text-decoration: none;
    transition: border-color 0.18s ease, background 0.18s ease, transform 0.18s ease;
  }
  .skip:hover {
    transform: translateY(-1px);
    border-color: rgba(167, 139, 250, 0.55);
    background: linear-gradient(180deg, rgba(124, 58, 237, 0.24), rgba(124, 58, 237, 0.1));
  }
  .skip:focus-visible { outline: 2px solid var(--cyan); outline-offset: 3px; }
  .skip svg { width: 13px; height: 13px; }

  .foot {
    margin-top: 18px;
    text-align: center;
    font-size: 8px;
    font-weight: 600;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #5f6b85;
  }

  @keyframes fill { to { width: 100%; } }
  @keyframes sweep { 0% { transform: translateX(-100%); } 100% { transform: translateX(100%); } }
  @keyframes rise { from { opacity: 0; transform: translateY(26px) scale(0.98); } to { opacity: 1; transform: translateY(0) scale(1); } }
  @keyframes ping { 0% { transform: scale(0.7); opacity: 0.8; } 100% { transform: scale(1.8); opacity: 0; } }

  @media (max-width: 380px) {
    .console { padding: 30px 22px 22px; }
    .emblem { width: 84px; height: 84px; margin-top: 22px; }
    .emblem img { width: 54px; height: 54px; }
  }
  @media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation-duration: 0.001ms !important; animation-iteration-count: 1 !important; }
    .bar span { width: 100%; }
  }
</style>
<noscript><meta http-equiv="refresh" content="5;url=<?= htmlspecialchars($redirect, ENT_QUOTES) ?>"></noscript>
</head>
<body>
  <main class="console">
    <div class="topline"><span class="pulse" aria-hidden="true"></span> Restricted access · Secure channel</div>

    <div class="emblem">
      <img src="<?= $logo ?>" alt="LuckyX Admin">
      <span class="shield" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
      </span>
    </div>

    <h1>LuckyX <span>Admin</span></h1>
    <p class="tagline">Command the floor. Control the outcome.</p>

    <div class="status" role="status" aria-live="polite">
      <div class="status-top">
        <span>Establishing secure session</span>
        <span class="code">TLS · 256</span>
      </div>
      <div class="bar" role="progressbar" aria-label="Opening the admin console"><span></span></div>
      <p>Verifying console credentials and loading the control center…</p>
    </div>

    <div class="chips" aria-hidden="true">
      <span>Live control</span>
      <span>Audited actions</span>
      <span>Role restricted</span>
    </div>

    <a class="skip" href="<?= htmlspecialchars($redirect, ENT_QUOTES) ?>">
      Skip waiting
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
    </a>

    <div class="foot">Authorised administrators only · LuckyX Operations</div>
  </main>

<script>
  setTimeout(function () {
    window.location.replace('<?= htmlspecialchars($redirect, ENT_QUOTES) ?>');
  }, 5000);
</script>
</body>
</html>
