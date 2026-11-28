<?php
// user\wallet.php — Deposit / Withdraw / Transactions
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id'])) header('Location: /Game/user/login.php');
$action = $_GET['action'] ?? 'balance';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Wallet — WinX</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="page active" id="wallet-page">
    <header style="padding:16px;color:var(--text);">
      <button onclick="history.back()" style="background:none;border:none;font-size:18px;color:var(--muted);">←</button>
      <h1 style="font-size:20px;font-weight:800;display:inline;margin-left:12px;">My Wallet</h1>
    </header>
    <div style="padding:16px;">
      <div class="card">
        <div class="balance-row">
          <span class="balance-big balance-val">₹0.00</span>
          <button class="refresh" onclick="loadBalance()">🔄</button>
        </div>
        <p class="balance-label">Wallet Balance</p>
        <div class="grid-4" style="margin-top:14px;">
          <button class="btn-green" onclick="showTxn('payin')">Deposit</button>
          <button class="btn-red" onclick="showTxn('payout')">Withdrawal</button>
        </div>
      </div>
      <div id="txn-panel" class="card" style="display:none;">
        <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:8px;">Amount (₹)</label>
        <input type="number" id="wallet-amount" placeholder="Enter amount" value="100">
        <div class="presets" style="margin-bottom:14px;">
          <button onclick="setAmt('100')">₹100</button>
          <button onclick="setAmt('500')" class="active">₹500</button>
          <button onclick="setAmt('1000')">₹1000</button>
          <button onclick="setAmt('2000')">₹2000</button>
        </div>
        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;">
          <button class="btn-green btn-block" id="btn-payin" onclick="submitTxn('payin')">Deposit</button>
          <button class="btn-red btn-block" id="btn-payout" onclick="submitTxn('payout')">Withdrawal</button>
        </div>
      </div>
      <div class="card">
        <h2 style="font-size:15px;font-weight:700;color:var(--text);margin-bottom:12px;">Transactions</h2>
        <div id="wallet-history" style="display:flex;flex-direction:column;gap:0;">
          <p style="text-align:center;padding:16px;color:var(--muted);font-size:12px;">Loading transactions...</p>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
function setAmt(v) { document.getElementById('wallet-amount').value = v; }
function showTxn(type) {
  document.getElementById('txn-panel').style.display = 'block';
  document.getElementById('btn-payin').style.display = type === 'payin' ? 'block' : 'none';
  document.getElementById('btn-payout').style.display = type === 'payout' ? 'block' : 'none';
}
async function loadBalance() {
  const d = await request('/user/wallet?action=balance');
  if (d.success) {
    document.querySelectorAll('.balance-val').forEach(el => el.textContent = fmtInr(d.balance));
  }
}
async function loadHistory() {
  const d = await request('/user/wallet?action=history');
  const c = document.getElementById('wallet-history');
  c.innerHTML = '';
  if (!d.success || !d.transactions.length) {
    c.innerHTML = '<p style="text-align:center;padding:16px;color:var(--muted);font-size:12px;">No transactions yet</p>';
    return;
  }
  d.transactions.forEach(t => {
    const isCredit = ['win','deposit','refund','bonus'].includes(t.type);
    const div = document.createElement('div');
    div.className = 'flex justify-between items-center py-12 border-b border-[#F4F2FC]';
    div.innerHTML = `
      <div>
        <p style="font-size:13px;font-weight:600;color:var(--text);">${t.type}</p>
        <p style="font-size:11px;color:var(--muted);margin-top:2px;">${new Date(t.created_at).toLocaleString()}</p>
      </div>
      <div style="text-align:right;">
        <p style="font-size:13px;font-weight:700;color:${isCredit ? '#20AD70' : '#F45D65'}">${isCredit ? '+' : '-'}₹${Number(t.amount).toFixed(2)}</p>
        <p style="font-size:11px;color:var(--muted);margin-top:2px;">Bal: ₹${Number(t.balance_after).toFixed(2)}</p>
      </div>
    `;
    c.appendChild(div);
  });
}
async function submitTxn(type) {
  const amt = parseFloat(document.getElementById('wallet-amount').value);
  if (!amt || amt < 1) { showToast('Enter valid amount', 'error'); return; }
  if (type === 'payin') {
    const d = await api('/user/wallet', { action: 'deposit', amount: amt });
    if (d.success) {
      showToast('Order created. Complete payment via EasyPay.');
      const orderId = d.orderId;
      // Poll order status
      let attempts = 0;
      const timer = setInterval(async () => {
        attempts++;
        const s = await request('/user/wallet?action=order-status&orderId=' + encodeURIComponent(orderId));
        if (s.success && s.status === 'success') {
          clearInterval(timer);
          showToast('Payment successful. Wallet updated.', 'success');
          loadBalance();
          loadHistory();
        }
        if (attempts >= 20) clearInterval(timer);
      }, 2000);
    } else {
      showToast(d.message || 'Order failed', 'error');
    }
  } else {
    const d = await api('/user/wallet', { action: 'withdraw', amount: amt, paymentMethod: 'upi' });
    if (d.success) { showToast(d.message || 'Withdrawal requested'); loadBalance(); loadHistory(); }
    else showToast(d.message || 'Withdraw failed', 'error');
  }
}
loadBalance();
loadHistory();
</script>
</body>
</html>