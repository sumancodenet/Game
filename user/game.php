<?php
// user\game.php — Main betting game
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id'])) header('Location: /Game/user/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Game — WinX</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="page active" id="game-page">
    <header style="background:linear-gradient(to right,#7b6bb8,#9a8ad0);padding:16px;border-radius:0 0 26px 26px;color:#fff;">
      <div style="display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:10px;">
          <button onclick="history.back()" style="background:none;border:none;color:#fff;font-size:18px;">←</button>
          <span style="width:38px;height:38px;background:#F5C542;border-radius:11px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:20px;">W</span>
          <span style="font-size:21px;font-weight:800;color:#fff;">WinX</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <a href="/Game/user/chat.php" style="width:38px;height:38px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;">🎧</a>
          <a href="/Game/user/login.php?logout=1" style="width:38px;height:38px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;text-decoration:none;">👤</a>
        </div>
      </div>
    </header>
    <div style="padding:16px; margin-top:-20px;">
      <div class="card">
        <div class="balance-row">
          <span class="balance-big balance-val">₹0.00</span>
          <button class="refresh" onclick="loadBalance()">🔄</button>
        </div>
        <p class="balance-label">Wallet Balance</p>
        <div class="grid-4" style="margin-top:14px;">
          <button class="btn-red" onclick="location.href='/Game/user/wallet.php?action=withdraw'">Withdraw</button>
          <button class="btn-green" onclick="location.href='/Game/user/wallet.php?action=deposit'">Deposit</button>
        </div>
      </div>
      <div style="height:42px;background:#F2EFFA;border:1px solid #E6E0F8;border-radius:50px;display:flex;align-items:center;gap:8px;padding:0 12px;margin:14px 0;">
        <span style="width:26px;height:26px;background:#7964F5;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:12px;">📢</span>
        <p style="flex:1;font-size:11px;color:#6B6480;">Welcome to WinX! Play responsibly. 18+ only.</p>
      </div>
      <div style="display:flex;gap:6px;margin-bottom:14px;">
        <button class="btn" style="flex:1;padding:8px;font-size:11px;color:var(--muted);background:#fff;border:1px solid #E6E0F8;border-radius:12px;">1Min</button>
        <button class="btn" style="flex:1;padding:8px;font-size:11px;color:var(--muted);background:#fff;border:1px solid #E6E0F8;border-radius:12px;">3Min</button>
        <button class="btn" style="flex:1;padding:8px;font-size:11px;color:var(--muted);background:#fff;border:1px solid #E6E0F8;border-radius:12px;">5Min</button>
        <button class="btn" style="flex:1;padding:8px;font-size:11px;color:var(--muted);background:#fff;border:1px solid #E6E0F8;border-radius:12px;">10Min</button>
      </div>
      <div style="background:linear-gradient(to right,#7964F5,#9a8ad0);border-radius:16px;padding:14px;color:#fff;margin-bottom:16px;box-shadow:0 8px 20px rgba(121,100,245,0.25);display:flex;">
        <div style="flex:1;display:flex;flex-direction:column;">
          <button onclick="toggleRules()" style="height:30px;background:rgba(255,255,255,0.2);border:none;border-radius:50%;color:#fff;font-size:11px;font-weight:600;padding:0 12px;cursor:pointer;align-self:flex-start;">How to Play</button>
          <p style="font-size:11px;color:rgba(255,255,255,0.9);margin-top:9px;">WinX · Color Prediction</p>
          <div style="display:flex;gap:5px;margin-top:9px;" id="last5-balls">
            <span class="ball ball-red">6</span><span class="ball ball-green">4</span><span class="ball ball-red">3</span><span class="ball ball-green">7</span><span class="ball ball-green">1</span>
          </div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;padding-left:12px;">
          <p style="font-size:11px;color:rgba(255,255,255,0.9);">Time Remaining</p>
          <div style="display:flex;align-items:center;gap:3px;margin-top:5px;" id="timer-digits">
            <span class="timer-digit">0</span><span class="timer-digit">0</span><span class="timer-colon">:</span><span class="timer-digit">0</span><span class="timer-digit">0</span>
          </div>
          <p id="timer-period" style="font-size:12px;font-weight:700;margin-top:7px;letter-spacing:2px;">------</p>
        </div>
      </div>
      <div style="margin-bottom:16px;">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
          <button class="bet-type-btn" style="background:linear-gradient(to right,#69D9A0,#20AD70);" onclick="selectType('green','Green')">Green</button>
          <button class="bet-type-btn" style="background:linear-gradient(to right,#C15BEA,#9b59b6);" onclick="selectType('violet','Violet')">Violet</button>
          <button class="bet-type-btn" style="background:linear-gradient(to right,#F45D65,#ff416c);" onclick="selectType('red','Red')">Red</button>
        </div>
        <div id="color-panel" class="amount-panel" style="display:none;">
          <label>Amount (₹)</label>
          <input type="number" id="color-amount" placeholder="Enter amount">
          <div class="presets" id="color-presets"></div>
          <button class="btn-brand btn-block" onclick="confirmBet(document.getElementById('color-selection').value, document.getElementById('color-amount').value)">Place Bet</button>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-bottom:14px;" id="numbers-row-1"></div>
      <div id="num-panel-1" class="amount-panel" style="display:none;">
        <label>Amount (₹)</label>
        <input type="number" id="num-amount-1" placeholder="Enter amount">
        <div class="presets" id="num-presets-1"></div>
        <button class="btn-brand btn-block" onclick="confirmBet(document.getElementById('num-selection-1').value, document.getElementById('num-amount-1').value)">Place Bet</button>
      </div>
      <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px;" id="numbers-row-2"></div>
      <div id="num-panel-2" class="amount-panel" style="display:none;">
        <label>Amount (₹)</label>
        <input type="number" id="num-amount-2" placeholder="Enter amount">
        <div class="presets" id="num-presets-2"></div>
        <button class="btn-brand btn-block" onclick="confirmBet(document.getElementById('num-selection-2').value, document.getElementById('num-amount-2').value)">Place Bet</button>
      </div>
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:20px 0;">
        <button class="size-btn" style="background:linear-gradient(to right,#ffb347,#ff9f1c);" onclick="selectType('big','Big')">Big</button>
        <button class="size-btn" style="background:linear-gradient(to right,#63b3ff,#3a86ff);" onclick="selectType('small','Small')">Small</button>
      </div>
      <div id="size-panel" class="amount-panel" style="display:none;">
        <label>Amount (₹)</label>
        <input type="number" id="size-amount" placeholder="Enter amount">
        <div class="presets" id="size-presets"></div>
        <button class="btn-brand btn-block" onclick="confirmBet(document.getElementById('size-selection').value, document.getElementById('size-amount').value)">Place Bet</button>
      </div>
      <div style="margin-top:20px;">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;background:linear-gradient(to right,#7964F5,#9479EF);color:#fff;font-weight:600;font-size:11px;text-align:center;padding:11px 0;border-radius:14px 14px 0 0;">
          <span>Period</span><span>Number</span><span>Big/Small</span><span>Color</span>
        </div>
        <div id="game-history-list" style="background:#fff;border-radius:0 0 14px 14px;overflow:hidden;">
          <p style="text-align:center;padding:20px;color:var(--muted);font-size:12px;">Loading history...</p>
        </div>
      </div>
    </div>
  </div>
</div>
<div class="modal hidden" id="rules-modal">
  <div class="modal-content">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
      <h2 style="font-size:17px;font-weight:700;color:var(--text);">How to Play</h2>
      <button onclick="toggleRules()" style="width:32px;height:32px;border-radius:50%;background:#F4F2FC;border:none;color:#8d7baf;cursor:pointer;">✕</button>
    </div>
    <ul style="color:#4A4460;font-size:13px;line-height:1.7;">
      <li><span style="color:#7964F5;font-weight:700;">1.</span> Pick a color, number, or Big/Small and place your bet.</li>
      <li><span style="color:#7964F5;font-weight:700;">2.</span> Betting closes when the timer reaches 00:00.</li>
      <li><span style="color:#7964F5;font-weight:700;">3.</span> The winning result is revealed and payouts are credited instantly.</li>
      <li><span style="color:#7964F5;font-weight:700;">4.</span> Green/Red/Big/Small pay 2x, Violet pays 4.5x, numbers pay 9x (0 & 5 pay 20x).</li>
    </ul>
    <button onclick="toggleRules()" class="btn-brand btn-block" style="margin-top:20px;">Got it</button>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
const numbers = [
  {n:0,color:'violet',payout:'20X'},{n:1,color:'green',payout:'9X'},{n:2,color:'red',payout:'9X'},{n:3,color:'green',payout:'9X'},{n:4,color:'red',payout:'9X'},
  {n:5,color:'violet',payout:'20X'},{n:6,color:'red',payout:'9X'},{n:7,color:'green',payout:'9X'},{n:8,color:'red',payout:'9X'},{n:9,color:'green',payout:'9X'}
];
const row1 = document.getElementById('numbers-row-1');
const row2 = document.getElementById('numbers-row-2');
numbers.slice(0,5).forEach(item => {
  const btn = document.createElement('button');
  btn.className = 'number-btn';
  btn.onclick = () => selectNumber(item.n, item.color);
  btn.innerHTML = `<span class="number-val" style="color:${colorHex(item.color)}">${item.n}</span><span class="number-pay">${item.payout}</span>`;
  row1.appendChild(btn);
});
numbers.slice(5).forEach(item => {
  const btn = document.createElement('button');
  btn.className = 'number-btn';
  btn.onclick = () => selectNumber(item.n, item.color);
  btn.innerHTML = `<span class="number-val" style="color:${colorHex(item.color)}">${item.n}</span><span class="number-pay">${item.payout}</span>`;
  row2.appendChild(btn);
});
const presets = ['10','50','100','500','1000'];
function fillPresets(containerId, inputId) {
  const c = document.getElementById(containerId);
  presets.forEach(v => {
    const b = document.createElement('button');
    b.textContent = '₹' + v;
    b.className = v === '10' ? 'active' : '';
    b.onclick = () => { document.getElementById(inputId).value = v; };
    c.appendChild(b);
  });
}
fillPresets('color-presets','color-amount');
fillPresets('num-presets-1','num-amount-1');
fillPresets('num-presets-2','num-amount-2');
fillPresets('size-presets','size-amount');

let pendingSelection = null;

function selectType(sel, label) {
  pendingSelection = sel;
  document.getElementById('color-selection').value = sel;
  document.getElementById('size-selection').value = sel;
  const panel = sel === 'big' || sel === 'small' ? 'size-panel' : 'color-panel';
  document.querySelectorAll('.amount-panel').forEach(p => p.style.display = 'none');
  document.getElementById(panel).style.display = 'block';
  if (sel === 'green' || sel === 'red' || sel === 'violet') {
    document.getElementById('color-amount').focus();
  } else {
    document.getElementById('size-amount').focus();
  }
}

function selectNumber(n, color) {
  pendingSelection = String(n);
  document.getElementById('num-selection-1').value = String(n);
  document.getElementById('num-selection-2').value = String(n);
  const panel = n < 5 ? 'num-panel-1' : 'num-panel-2';
  document.getElementById('num-panel-1').style.display = 'none';
  document.getElementById('num-panel-2').style.display = 'none';
  document.getElementById(panel).style.display = 'block';
  document.getElementById(n < 5 ? 'num-amount-1' : 'num-amount-2').focus();
}

async function confirmBet(selection, amount) {
  amount = parseFloat(amount);
  if (!amount || amount <= 0) { showToast('Enter valid amount', 'error'); return; }
  if (!window.currentRound || window.currentRound.status !== 'betting') { showToast('Betting closed', 'error'); return; }
  const d = await api('/user/game', { action: 'bet', selection, amount, roundId: window.currentRound.id });
  if (d.success) {
    showToast('Bet placed: ' + selection + ' ₹' + amount);
    loadBalance();
  } else {
    showToast(d.message || 'Bet failed', 'error');
  }
  document.querySelectorAll('.amount-panel').forEach(p => p.style.display = 'none');
}

async function loadGameHistoryData() {
  const d = await request('/user/game?action=history');
  if (d.success) {
    const c = document.getElementById('game-history-list');
    c.innerHTML = '';
    (d.history || []).slice(0, 8).forEach(h => {
      const res = h.result || {};
      const bc = ballClass(res.color);
      const row = document.createElement('div');
      row.className = 'history-row';
      row.innerHTML = `<span>${h.round_no || h.id}</span><span style="font-weight:700;"><span class="ball ${bc}">${res.number}</span>${res.number}</span><span>${res.size}</span><span style="font-weight:700;color:${colorHex(res.color)}">${res.color}</span>`;
      c.appendChild(row);
    });
  }
}

function toggleRules() {
  const m = document.getElementById('rules-modal');
  m.classList.toggle('hidden');
}

loadBalance();
loadRound();
loadGameHistoryData();

if (location.search.includes('logout=1')) { location.href = '/Game/user/login.php'; }
</script>
</body>
</html>