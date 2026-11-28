<?php
// user\home.php — User dashboard/home
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id'])) header('Location: /Game/user/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home — WinX</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="page active" id="home-page">
    <header class="bg-gradient-to-r from-[#7b6bb8] to-[#9a8ad0] px-16 pt-16 pb-38 rounded-b-26" style="padding:16px; padding-bottom:38px; border-radius:0 0 26px 26px; background:linear-gradient(to right,#7b6bb8,#9a8ad0); color:#fff;">
      <div style="display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:10px;">
          <span style="width:38px;height:38px;background:#F5C542;border-radius:11px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:20px;">W</span>
          <span style="font-size:21px;font-weight:800;color:#fff;">WinX</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <a href="/Game/user/wallet.php" style="width:38px;height:38px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;">💰</a>
          <a href="/Game/user/login.php?logout=1" style="width:38px;height:38px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;">🚪</a>
        </div>
      </div>
    </header>
    <div style="padding:16px;">
      <div class="card">
        <div class="balance-row">
          <span class="balance-big balance-val">₹0.00</span>
          <button class="refresh" onclick="loadBalance()" title="Refresh">🔄</button>
        </div>
        <p class="balance-label">Wallet Balance</p>
        <div class="grid-4">
          <button class="btn-green" onclick="location.href='/Game/user/wallet.php?action=deposit'">Deposit</button>
          <button class="btn-red" onclick="location.href='/Game/user/wallet.php?action=withdraw'">Withdraw</button>
        </div>
      </div>
      <div style="height:42px;background:#F2EFFA;border:1px solid #E6E0F8;border-radius:50px;display:flex;align-items:center;gap:8px;padding:0 12px;margin-bottom:16px;">
        <span style="width:26px;height:26px;background:#7964F5;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;">📢</span>
        <p style="flex:1;font-size:11px;color:#6B6480;">Welcome to WinX! Play responsibly. 18+ only.</p>
      </div>
      <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:16px;">
        <button class="btn" onclick="location.href='/Game/user/game.php'" style="flex-direction:column;gap:6px;padding:14px 6px;background:#fff;border-radius:16px;box-shadow:0 2px 8px rgba(0,0,0,0.05);border:none;cursor:pointer;">
          <span style="width:38px;height:38px;background:#F1EDFE;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#7964F5;font-size:19px;">🎮</span>
          <span style="font-size:11px;font-weight:600;color:#4A4460;">Play</span>
        </button>
        <button class="btn" onclick="location.href='/Game/user/game.php#history'" style="flex-direction:column;gap:6px;padding:14px 6px;background:#fff;border-radius:16px;box-shadow:0 2px 8px rgba(0,0,0,0.05);border:none;cursor:pointer;">
          <span style="width:38px;height:38px;background:#E9F8F0;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#20AD70;font-size:19px;">📊</span>
          <span style="font-size:11px;font-weight:600;color:#4A4460;">History</span>
        </button>
        <button class="btn" onclick="location.href='#leaderboard'" style="flex-direction:column;gap:6px;padding:14px 6px;background:#fff;border-radius:16px;box-shadow:0 2px 8px rgba(0,0,0,0.05);border:none;cursor:pointer;">
          <span style="width:38px;height:38px;background:#FEF4E8;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#F5A64B;font-size:19px;">🏆</span>
          <span style="font-size:11px;font-weight:600;color:#4A4460;">Ranks</span>
        </button>
        <button class="btn" onclick="location.href='#chat'" style="flex-direction:column;gap:6px;padding:14px 6px;background:#fff;border-radius:16px;box-shadow:0 2px 8px rgba(0,0,0,0.05);border:none;cursor:pointer;">
          <span style="width:38px;height:38px;background:#EDF4FE;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#68A5EA;font-size:19px;">💬</span>
          <span style="font-size:11px;font-weight:600;color:#4A4460;">Chat</span>
        </button>
      </div>
      <div style="background:linear-gradient(to right,#F5A64B,#EF5555);border-radius:18px;padding:18px;color:#fff;margin-bottom:20px;display:flex;align-items:center;gap:14px;">
        <span style="width:44px;height:44px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;">🎁</span>
        <div style="flex:1;">
          <p style="font-size:10px;font-weight:600;text-transform:uppercase;opacity:0.9;">Daily Bonus</p>
          <h3 style="font-size:15px;font-weight:800;margin-top:2px;">Get 10% extra on deposit!</h3>
          <p style="font-size:11px;opacity:0.9;margin-top:2px;">Limited time offer</p>
        </div>
      </div>
      <h3 style="font-size:15px;font-weight:700;color:var(--text);margin-bottom:10px;">Featured Game</h3>
      <button onclick="location.href='/Game/user/game.php'" style="width:100%;background:#fff;border-radius:18px;padding:16px;box-shadow:0 2px 8px rgba(0,0,0,0.05);border:none;cursor:pointer;text-align:left;">
        <div style="display:flex;align-items:center;gap:12px;">
          <span style="width:44px;height:44px;background:linear-gradient(to bottom right,#7964F5,#B99AF5);border-radius:12px;display:flex;align-items:center;justify-content:center;color:#white;font-size:22px;">🎲</span>
          <div style="flex:1;">
            <div style="font-size:14px;font-weight:700;color:var(--text);">Color Prediction</div>
            <div style="font-size:11px;color:var(--muted);margin-top:2px;">Red · Green · Violet · Big · Small · 0-9</div>
          </div>
          <span style="color:#7964F5;">▶</span>
        </div>
      </button>
      <div id="last-result" style="margin-top:12px;padding:12px;background:#F7F5FE;border-radius:12px;display:flex;align-items:center;gap:8px;">
        <span style="font-size:10px;font-weight:600;color:var(--muted);text-transform:uppercase;">Last Result</span>
        <span id="last-result-number" style="font-size:18px;font-weight:800;color:#7964F5;">-</span>
        <span id="last-result-color" style="padding:3px 10px;border-radius:50%;color:#fff;font-size:10px;font-weight:700;">-</span>
        <span id="last-result-size" style="padding:3px 10px;border-radius:50%;background:#68A5EA;color:#fff;font-size:10px;font-weight:700;">-</span>
      </div>
    </div>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
loadBalance();
loadRound();
async function loadLastResult() {
  const d = await request('/user/game?action=history');
  if (d.success && d.history[0]) {
    const r = d.history[0].result || {};
    document.getElementById('last-result-number').textContent = r.number || '-';
    document.getElementById('last-result-color').textContent = (r.color || '-').toUpperCase();
    document.getElementById('last-result-color').style.background = colorHex(r.color);
    document.getElementById('last-result-size').textContent = (r.size || '-').toUpperCase();
  }
}
loadLastResult();
if (location.search.includes('logout=1')) {
  location.href = '/Game/user/login.php';
}
</script>
</body>
</html>