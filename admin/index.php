<?php
// admin/index.php — Landing splash. Redirects to the admin login after 5 seconds.
$base = (strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/Game/') !== false) ? '/Game' : '';
$redirect = $base . '/admin/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#05070d">
<title>LuckyX Admin · Loading</title>
<link rel="icon" type="image/svg+xml" href="/Game/assets/img/logo.svg?v=2">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; }
html, body { margin: 0; height: 100%; }
body {
  display: flex;
  align-items: center;
  justify-content: center;
  background:
    radial-gradient(700px 500px at 15% 10%, rgba(124, 58, 237, 0.28), transparent 60%),
    radial-gradient(600px 500px at 85% 85%, rgba(34, 211, 238, 0.14), transparent 60%),
    #05070d;
  color: #fff;
  font-family: 'Sora', sans-serif;
  overflow: hidden;
}
.splash { text-align: center; padding: 20px; }
.brand {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  font-size: 30px;
  font-weight: 800;
  letter-spacing: -0.04em;
}
.brand img {
  width: 58px;
  height: 58px;
  border-radius: 16px;
  box-shadow: 0 12px 36px rgba(109, 40, 217, 0.45);
  animation: pop 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}
.brand span {
  background: linear-gradient(120deg, #fff 10%, #c4b5fd 55%, #67e8f9 100%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}
.tagline {
  margin-top: 8px;
  font-size: 12px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  color: #94a3b8;
  animation: fade 0.8s ease 0.2s both;
}
.loading-text {
  margin-top: 34px;
  font-size: 13px;
  color: #cbd5e1;
  animation: fade 0.8s ease 0.4s both;
}
.bar {
  position: relative;
  width: min(280px, 70vw);
  height: 6px;
  margin: 14px auto 0;
  border-radius: 999px;
  background: rgba(148, 163, 184, 0.16);
  overflow: hidden;
}
.bar-fill {
  height: 100%;
  width: 0;
  border-radius: 999px;
  background: linear-gradient(90deg, #8b5cf6, #22d3ee);
  animation: fill 5s linear forwards;
}
.skip {
  display: inline-block;
  margin-top: 22px;
  font-size: 11px;
  color: #94a3b8;
  text-decoration: none;
  border-bottom: 1px solid rgba(148, 163, 184, 0.4);
  padding-bottom: 2px;
  animation: fade 0.8s ease 0.6s both;
}
.skip:hover { color: #fff; }
@keyframes fill { to { width: 100%; } }
@keyframes pop { from { opacity: 0; transform: scale(0.6) rotate(-12deg); } to { opacity: 1; transform: scale(1) rotate(0); } }
@keyframes fade { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body>
<div class="splash">
  <div class="brand">
    <img src="/Game/assets/img/logo.svg?v=2" alt="LuckyX">
    <span>LuckyX</span>
  </div>
  <div class="tagline">Admin console</div>
  <div class="loading-text">Opening control center…</div>
  <div class="bar"><div class="bar-fill"></div></div>
  <a class="skip" href="<?= htmlspecialchars($redirect, ENT_QUOTES) ?>">Skip waiting</a>
</div>
<script>
  setTimeout(function () {
    window.location.replace('<?= htmlspecialchars($redirect, ENT_QUOTES) ?>');
  }, 5000);
</script>
</body>
</html>
