<?php
// user/wallet.php — Wallet, deposits, withdrawals and ledger
$pageTitle = 'Wallet';
$activeNav = 'wallet';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-head anim-up">
  <div>
    <span class="page-kicker"><?= icon('wallet', 'icon icon-xs') ?> Cashier · Royale Club</span>
    <h1 class="page-title">My Wallet</h1>
    <p class="page-sub">Add chips, cash out winnings and track every movement.</p>
  </div>
  <button class="icon-btn" type="button" data-refresh-balance title="Refresh balance" aria-label="Refresh balance"><?= icon('refresh', 'icon icon-sm') ?></button>
</div>

<section class="wallet-hero anim-up delay-1">
  <div class="hero-top">
    <span class="hero-label">Available balance</span>
    <span class="hero-badge"><span class="live-dot"></span> Active</span>
  </div>
  <div class="hero-amount"><span class="currency">₹</span><span class="balance-val-full">0.00</span></div>
  <div class="hero-actions">
    <button class="btn btn-primary" type="button" id="open-deposit"><?= icon('plus', 'icon icon-sm') ?> Add money</button>
    <button class="btn btn-ghost" type="button" id="open-withdraw"><?= icon('arrow-up-right', 'icon icon-sm') ?> Withdraw</button>
  </div>
  <div class="hero-stats">
    <div class="hero-stat">
      <span>Deposited</span>
      <strong id="wallet-total-deposit">₹0.00</strong>
    </div>
    <div class="hero-stat">
      <span>Withdrawn</span>
      <strong id="wallet-total-withdraw">₹0.00</strong>
    </div>
    <div class="hero-stat">
      <span>Winnings</span>
      <strong id="wallet-total-wins">₹0.00</strong>
    </div>
  </div>
</section>

<section class="section anim-up delay-2">
  <div class="section-head">
    <h2 class="section-title">Recent activity</h2>
    <span class="fs-11 text-muted" id="wallet-txn-count">—</span>
  </div>
  <div class="card card-pad-sm">
    <div class="txn-list" id="wallet-transactions">
      <div class="empty-state">
        <div class="empty-icon"><?= icon('history', 'icon icon-lg') ?></div>
        <div class="empty-title">Loading transactions</div>
        <div class="empty-text">Your wallet activity will appear here.</div>
      </div>
    </div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="section-head">
    <h2 class="section-title">My transaction</h2>
    <span class="fs-11 text-muted" id="deposit-requests-count">—</span>
  </div>
  <div class="card card-pad-sm">
    <div id="deposit-requests-list">
      <div class="empty-state">
        <div class="empty-title">No deposit requests yet</div>
        <div class="empty-text">Your submitted UTR requests will appear here with status.</div>
      </div>
    </div>
  </div>
</section>

<section class="section anim-up delay-3">
  <div class="card card-pad-sm" style="display:flex;align-items:center;gap:11px;">
    <span class="wallet-panel-icon"><?= icon('shield-check', 'icon', 18) ?></span>
    <div style="flex:1;min-width:0;">
      <div class="wallet-panel-title">Safe &amp; secure</div>
      <div class="wallet-panel-sub">Payments are verified before your balance is credited.</div>
    </div>
    <span class="badge badge-success">Protected</span>
  </div>
</section>

<!-- Deposit modal (Razorpay-like) -->
<div class="modal" id="deposit-modal">
  <div class="modal-card" role="dialog" aria-modal="true" aria-label="Add money" style="max-width:460px;">
    <div class="modal-head">
      <div>
        <h2 class="modal-title">Add money</h2>
        <p class="modal-sub">Choose a payment method and complete UPI payment</p>
      </div>
      <button class="modal-close" type="button" data-close aria-label="Close"><?= icon('x', 'icon icon-sm') ?></button>
    </div>

    <div id="dep-step-amount">
      <div class="field">
        <label class="label" for="deposit-amount">Amount to add</label>
        <div class="amount-field">
          <span class="amount-currency">₹</span>
          <input class="input" id="deposit-amount" type="number" inputmode="decimal" value="500" min="100" step="50">
        </div>
        <div class="amount-chips" style="margin-top:8px;">
          <button class="amount-chip" type="button" data-deposit-amount="100">₹100</button>
          <button class="amount-chip active" type="button" data-deposit-amount="500">₹500</button>
          <button class="amount-chip" type="button" data-deposit-amount="1000">₹1,000</button>
          <button class="amount-chip" type="button" data-deposit-amount="2000">₹2,000</button>
        </div>
      </div>
      <div class="input-hint" id="deposit-limits">Minimum ₹100 · Maximum ₹1,00,000</div>
      <div class="bet-slip-actions" style="margin-top:16px;">
        <button class="btn btn-ghost" type="button" data-close>Cancel</button>
        <button class="btn btn-primary" type="button" id="dep-next">Next</button>
      </div>
    </div>

    <div id="dep-step-pay" class="hidden">
      <div class="pay-sheet-amount">
        <span>Amount payable</span>
        <strong id="dep-pay-amount">₹0.00</strong>
      </div>
      <div style="display:flex;flex-direction:column;align-items:center;margin:12px 0;">
        <img id="dep-qr" src="" alt="QR" style="width:180px;height:180px;object-fit:contain;border-radius:12px;background:#fff;padding:8px;margin:0 auto;">
        <div style="margin-top:8px;font-size:12px;color:var(--muted);text-align:center;">Scan & pay using any UPI app</div>
        <code id="dep-upi" style="display:block;margin-top:4px;text-align:center;">—</code>
      </div>
      <div style="margin-top:10px;">
        <strong style="font-size:12px;">Pay directly in app</strong>
        <div id="dep-app-links" style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-top:8px;"></div>
      </div>
      <div style="margin-top:14px;">
        <strong style="font-size:12px;">After payment, submit details</strong>
      </div>
      <div class="field" style="margin-top:8px;">
        <label class="label" for="dep-utr">UTR / Reference number</label>
        <input class="input" id="dep-utr" type="text" inputmode="numeric" maxlength="24" placeholder="12-digit UPI reference">
      </div>
      <div class="field" style="margin-top:8px;">
        <label class="label" for="dep-shot">Payment screenshot</label>
        <input type="file" id="dep-shot" accept="image/*">
      </div>
      <div class="bet-slip-actions" style="margin-top:14px;">
        <button class="btn btn-ghost" type="button" id="dep-back">Back</button>
        <button class="btn btn-primary" type="button" id="dep-submit"><?= icon('check-circle','icon icon-sm') ?> Submit request</button>
      </div>
      <p class="input-hint" style="margin-top:8px;">Admin will verify and credit your wallet.</p>
    </div>
  </div>
</div>

<!-- Withdraw sheet -->
<div class="sheet-backdrop" id="withdraw-sheet">
  <div class="sheet" role="dialog" aria-modal="true" aria-label="Withdraw funds">
    <div class="sheet-handle"></div>
    <div class="sheet-head">
      <div>
        <h2 class="modal-title">Withdraw funds</h2>
        <p class="modal-sub">Requests are reviewed within 24 hours</p>
      </div>
      <button class="modal-close" type="button" data-close aria-label="Close"><?= icon('x', 'icon icon-sm') ?></button>
    </div>

    <div class="bet-slip-balance">
      <span>Available balance</span>
      <strong id="withdraw-balance">₹0.00</strong>
    </div>

    <div class="field">
      <label class="label" for="withdraw-amount">Amount</label>
      <div class="amount-field">
        <span class="amount-currency">₹</span>
        <input class="input" id="withdraw-amount" type="number" inputmode="decimal" placeholder="0" min="100" step="50">
        <button class="amount-max" type="button" id="withdraw-max">MAX</button>
      </div>
      <div class="amount-chips">
        <button class="amount-chip" type="button" data-withdraw-amount="500">₹500</button>
        <button class="amount-chip" type="button" data-withdraw-amount="1000">₹1,000</button>
        <button class="amount-chip" type="button" data-withdraw-amount="2000">₹2,000</button>
        <button class="amount-chip" type="button" data-withdraw-amount="5000">₹5,000</button>
      </div>
    </div>

    <div class="field" style="margin-top:12px;">
      <label class="label" for="withdraw-method">Payout method</label>
      <select class="select" id="withdraw-method">
        <option value="upi">UPI transfer</option>
        <option value="bank">Bank account</option>
      </select>
    </div>

    <div class="field" style="margin-top:12px;">
      <label class="label" for="withdraw-details" id="withdraw-details-label">UPI ID</label>
      <input class="input" id="withdraw-details" type="text" placeholder="yourname@upi" autocomplete="off">
      <div class="input-hint" id="withdraw-hint">Minimum ₹100 · Processed in 24 hours</div>
    </div>

    <div class="bet-slip-actions" style="margin-top:16px;">
      <button class="btn btn-ghost" type="button" data-close>Cancel</button>
      <button class="btn btn-primary" type="button" id="withdraw-submit"><?= icon('send', 'icon icon-sm') ?> Request withdrawal</button>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  const wallet = {
    balance: 0,
    limits: {
      min_deposit: 100, max_deposit: 100000,
      min_withdraw: 100, max_withdraw: 50000,
      upi_id: 'luckyX@upi', merchant: 'LuckyX Gaming',
    },
    orderId: null,
    pollTimer: null,
    polling: false,
    selectedUpi: null,
    paymentMethods: [],
  };

  const byId = function (id) { return document.getElementById(id); };

  function setText(id, value) {
    const el = byId(id);
    if (el) el.textContent = value;
  }

  function txnIcon(type) {
    const map = {
      deposit: 'arrow-down-left', withdraw: 'arrow-up-right', bet: 'dice',
      win: 'trophy', refund: 'rotate-ccw', bonus: 'gift', adjust: 'sliders',
    };
    const icons = {
      'arrow-down-left': '<path d="M17 7 7 17"/><path d="M17 17H7V7"/>',
      'arrow-up-right': '<path d="M7 7h10v10"/><path d="M7 17 17 7"/>',
      'dice': '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M16 8h.01"/><path d="M8 8h.01"/><path d="M8 16h.01"/><path d="M16 16h.01"/><path d="M12 12h.01"/>',
      'trophy': '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
      'rotate-ccw': '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
      'gift': '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
      'sliders': '<line x1="4" x2="4" y1="21" y2="14"/><line x1="4" x2="4" y1="10" y2="3"/><line x1="12" x2="12" y1="21" y2="12"/><line x1="12" x2="12" y1="8" y2="3"/><line x1="20" x2="20" y1="21" y2="16"/><line x1="20" x2="20" y1="12" y2="3"/><line x1="2" x2="6" y1="14" y2="14"/><line x1="10" x2="14" y1="8" y2="8"/><line x1="18" x2="22" y1="16" y2="16"/>',
    };
    return icons[map[type]] || icons['dice'];
  }

  function renderTransactions(rows) {
    const wrap = byId('wallet-transactions');
    if (!rows || !rows.length) {
      wrap.innerHTML = '<div class="empty-state"><div class="empty-icon">'
        + '<svg class="icon icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>'
        + '</div><div class="empty-title">No transactions yet</div>'
        + '<div class="empty-text">Add money to start playing. Your activity will appear here.</div></div>';
      setText('wallet-txn-count', '0 records');
      return;
    }
    const creditTypes = ['deposit', 'win', 'refund', 'bonus'];
    wrap.innerHTML = rows.map(function (tx) {
      const credit = creditTypes.indexOf(tx.type) !== -1;
      return '<div class="txn-row">'
        + '<span class="txn-icon ' + (credit ? 'credit' : 'debit') + '">'
        + '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + txnIcon(tx.type) + '</svg></span>'
        + '<div class="txn-info"><strong>' + esc(tx.type.replace(/_/g, ' ')) + '</strong>'
        + '<span>' + fmtDateTime(tx.created_at) + (tx.note ? ' · ' + esc(tx.note) : '') + '</span></div>'
        + '<div class="txn-amt"><strong class="' + (credit ? 'credit' : 'debit') + '">'
        + (credit ? '+' : '−') + fmtInr(tx.amount) + '</strong>'
        + '<span>Bal ' + fmtInr(tx.balance_after) + '</span></div>'
        + '</div>';
    }).join('');
    setText('wallet-txn-count', rows.length + (rows.length === 1 ? ' record' : ' records'));
  }

  async function loadWallet() {
    const data = await request('/user/wallet?action=overview');
    if (data && data.success) {
      wallet.balance = Number(data.balance || 0);
      wallet.limits = Object.assign(wallet.limits, data.limits || {});
      document.querySelectorAll('.balance-val').forEach(function (el) {
        el.textContent = WX.fmtInr(wallet.balance).replace('₹', '');
      });
      document.querySelectorAll('.balance-val-full').forEach(function (el) {
        el.textContent = WX.fmtInr(wallet.balance).replace('₹', '');
      });
      setText('wallet-total-deposit', fmtInr(data.totals.deposit || 0));
      setText('wallet-total-withdraw', fmtInr(data.totals.withdraw || 0));
      setText('wallet-total-wins', fmtInr(data.totals.win || 0));
      setText('withdraw-balance', fmtInr(wallet.balance));
      setText('deposit-limits', 'Minimum ' + fmtInr(wallet.limits.min_deposit) + ' · Maximum ' + fmtInr(wallet.limits.max_deposit));
      setText('withdraw-hint', 'Minimum ' + fmtInr(wallet.limits.min_withdraw) + ' · Processed in 24 hours');
      const depInput = byId('deposit-amount');
      if (depInput) {
        depInput.min = wallet.limits.min_deposit;
        depInput.max = wallet.limits.max_deposit;
      }
      const wdInput = byId('withdraw-amount');
      if (wdInput) {
        wdInput.min = wallet.limits.min_withdraw;
        wdInput.max = Math.min(wallet.limits.max_withdraw, wallet.balance);
      }
      renderTransactions(data.transactions || []);
    } else if (data) {
      showToast(data.message || 'Could not load wallet', 'error');
    }
  }

  wallet.selectedMethod = null;

  async function loadPaymentMethods() {
    const data = await request('/user/payment-methods');
    wallet.paymentMethods = (data && data.success) ? (data.methods || []) : [];
    return wallet.paymentMethods;
  }

  function showPayStep(method) {
    wallet.selectedMethod = method.id;
    wallet.selectedUpi = method.upi_id || '';
    const amount = parseFloat(byId('deposit-amount').value) || 0;
    byId('dep-pay-amount').textContent = fmtInr(amount);
    byId('dep-upi').textContent = wallet.selectedUpi;
    var qr = method.qr_image || '';
    var upiString = 'upi://pay?pa=' + encodeURIComponent(wallet.selectedUpi) + '&pn=' + encodeURIComponent('LuckyX Gaming') + '&am=' + amount.toFixed(2) + '&cu=INR';
    if (qr) {
      byId('dep-qr').src = qr;
    } else {
      byId('dep-qr').src = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' + encodeURIComponent(upiString);
    }
    const links = [
      { label: 'PhonePe', href: 'phonepe://pay?pa=' + encodeURIComponent(wallet.selectedUpi) + '&pn=' + encodeURIComponent('LuckyX Gaming') + '&am=' + amount.toFixed(2) + '&cu=INR' },
      { label: 'Paytm', href: 'paytmmp://pay?pa=' + encodeURIComponent(wallet.selectedUpi) + '&pn=' + encodeURIComponent('LuckyX Gaming') + '&am=' + amount.toFixed(2) + '&cu=INR' },
      { label: 'GPay', href: 'tez://upi/pay?pa=' + encodeURIComponent(wallet.selectedUpi) + '&pn=' + encodeURIComponent('LuckyX Gaming') + '&am=' + amount.toFixed(2) + '&cu=INR' },
      { label: 'Other', href: upiString },
    ];
    const appWrap = byId('dep-app-links');
    appWrap.innerHTML = links.map(function (l) {
      return '<a class="btn btn-ghost btn-sm" href="' + esc(l.href) + '" style="text-align:center;">' + esc(l.label) + '</a>';
    }).join('');
    byId('dep-step-amount').classList.add('hidden');
    byId('dep-step-pay').classList.remove('hidden');
  }

  async function openPayStep() {
    const amount = parseFloat(byId('deposit-amount').value) || 0;
    if (amount < wallet.limits.min_deposit) {
      showToast('Minimum deposit is ' + fmtInr(wallet.limits.min_deposit), 'warning');
      return;
    }
    if (amount > wallet.limits.max_deposit) {
      showToast('Maximum deposit is ' + fmtInr(wallet.limits.max_deposit), 'warning');
      return;
    }
    if (!wallet.paymentMethods.length) {
      await loadPaymentMethods();
    }
    if (!wallet.paymentMethods.length) {
      showToast('No payment methods available. Contact support.', 'error');
      return;
    }
    showPayStep(wallet.paymentMethods[0]);
  }

  function openDeposit() {
    byId('dep-step-amount').classList.remove('hidden');
    byId('dep-step-pay').classList.add('hidden');
    wallet.selectedMethod = null;
    openModal('deposit-modal');
    loadPaymentMethods();
  }

  function openWithdraw() {
    setText('withdraw-balance', fmtInr(wallet.balance));
    openSheet('withdraw-sheet');
    // Remove action=withdraw from URL so refresh doesn't reopen the sheet.
    if (window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      url.searchParams.delete('action');
      window.history.replaceState({}, '', url.toString());
    }
  }

  function generateQr(seed) {
    const wrap = byId('pay-qr');
    let hash = 0;
    const text = String(seed || 'luckyX');
    for (let i = 0; i < text.length; i++) hash = (hash * 31 + text.charCodeAt(i)) >>> 0;
    let cells = '';
    for (let y = 0; y < 7; y++) {
      for (let x = 0; x < 7; x++) {
        const corner = (x < 2 && y < 2) || (x > 4 && y < 2) || (x < 2 && y > 4);
        hash = (hash * 1103515245 + 12345) >>> 0;
        const filled = corner || ((hash >> 16) & 1) === 1;
        cells += '<i class="' + (filled ? '' : 'blank') + '"></i>';
      }
    }
    wrap.innerHTML = cells;
  }

  function showPayPanel(data) {
    wallet.orderId = data.orderId;
    setText('pay-amount', fmtInr(data.amount));
    setText('pay-order-id', data.orderId);
    setText('pay-upi-id', (data.payment && data.payment.upi_id) || wallet.limits.upi_id);
    generateQr(data.orderId);
    byId('deposit-form-panel').classList.add('hidden');
    byId('deposit-pay-panel').classList.remove('hidden');
    const status = byId('pay-status');
    status.innerHTML = '<div class="empty-text">Complete the payment, then tap “I have paid”.</div>';
    status.classList.remove('hidden');
  }

  async function loadDepositRequests() {
    const data = await request('/user/deposit-request');
    const list = byId('deposit-requests-list');
    if (!data || !data.success) {
      if (list) list.innerHTML = '<div class="empty-state"><div class="empty-title">Could not load requests</div></div>';
      return;
    }
    const rows = data.requests || [];
    setText('deposit-requests-count', rows.length + (rows.length === 1 ? ' request' : ' requests'));
    if (!rows.length) {
      if (list) list.innerHTML = '<div class="empty-state"><div class="empty-title">No transactions yet</div><div class="empty-text">Your deposit and withdrawal requests will appear here with status.</div></div>';
      return;
    }
    list.innerHTML = rows.map(function (r) {
      const kind = r.kind || 'deposit';
      const isWithdraw = kind === 'withdraw';
      const status = r.status || 'pending';
      const badgeClass = status === 'approved' ? 'badge-success' : status === 'rejected' ? 'badge-danger' : 'badge-warning';
      const remarks = r.admin_note ? '<div style="font-size:11px;color:var(--muted);margin-top:4px;">Remarks: ' + esc(r.admin_note) + '</div>' : '';
      const label = isWithdraw ? (fmtInr(r.amount) + ' withdrawal') : (fmtInr(r.amount) + ' deposit');
      const sub = isWithdraw
        ? (esc(r.details || 'Withdrawal') + ' · ' + fmtDateTime(r.created_at))
        : (esc(r.method_label || 'UPI') + (r.utr_number ? ' · UTR ' + esc(r.utr_number) : '') + ' · ' + fmtDateTime(r.created_at));
      return '<div class="txn-row" style="align-items:flex-start;">'
        + '<div class="txn-info" style="flex:1;min-width:0;">'
        + '<strong>' + label + '</strong>'
        + '<span>' + sub + '</span>'
        + remarks
        + '</div>'
        + '<div class="txn-amt"><span class="badge ' + badgeClass + '">' + esc(status) + '</span></div>'
        + '</div>';
    }).join('');
  }

  async function submitDepositRequest() {
    const amount = parseFloat(byId('deposit-amount').value) || 0;
    if (amount < wallet.limits.min_deposit) {
      showToast('Minimum deposit is ' + fmtInr(wallet.limits.min_deposit), 'warning');
      return;
    }
    if (amount > wallet.limits.max_deposit) {
      showToast('Maximum deposit is ' + fmtInr(wallet.limits.max_deposit), 'warning');
      return;
    }
    const utr = byId('dep-utr').value.trim();
    if (!utr) { showToast('Enter UTR number', 'error'); return; }
    const fileInput = byId('dep-shot');
    const btn = byId('dep-submit');
    setLoading(btn, true);
    const fd = new FormData();
    fd.append('amount', amount);
    fd.append('method_id', wallet.selectedMethod || '');
    fd.append('utr_number', utr);
    if (fileInput.files && fileInput.files[0]) fd.append('screenshot', fileInput.files[0]);
    try {
      const res = await fetch('/Game/api/index.php?route=user/deposit-request', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': (document.querySelector('meta[name="csrf-token"]')||{}).getAttribute('content') } });
      const data = await res.json();
      setLoading(btn, false);
      if (data && data.success) {
        showToast('Deposit request submitted. Admin will verify.', 'success');
        closeModal('deposit-modal');
        byId('dep-utr').value = '';
        if (fileInput) fileInput.value = '';
        loadWallet();
        loadDepositRequests();
      } else {
        showToast((data && data.message) || 'Submit failed', 'error');
      }
    } catch (e) {
      setLoading(btn, false);
      showToast('Submit failed', 'error');
    }
  }

  function stopPolling() {
    if (wallet.pollTimer) {
      clearInterval(wallet.pollTimer);
      wallet.pollTimer = null;
    }
    wallet.polling = false;
  }

  async function checkOrder() {
    if (!wallet.orderId || wallet.polling) return;
    wallet.polling = true;
    const data = await api('/user/wallet', { action: 'order-status', orderId: wallet.orderId });
    wallet.polling = false;
    if (!data || !data.success) return;
    const status = byId('pay-status');
    if (data.status === 'success') {
      stopPolling();
      status.innerHTML = '<div class="empty-icon" style="width:42px;height:42px;background:var(--green-soft);color:var(--green);border-color:rgba(34,229,140,.25);">'
        + '<svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></div>'
        + '<div class="empty-title text-green">Payment received</div>'
        + '<div class="empty-text">' + fmtInr(data.amount) + ' has been added to your wallet.</div>';
      showToast('Deposit successful. Wallet credited.', 'success');
      loadWallet();
      setTimeout(function () { closeSheet('deposit-sheet'); }, 1600);
    } else if (data.status === 'failed') {
      stopPolling();
      status.innerHTML = '<div class="empty-title text-red">Payment failed</div><div class="empty-text">No money was deducted. Please try again.</div>';
    } else {
      status.innerHTML = '<div class="empty-title">Awaiting confirmation</div>'
        + '<div class="empty-text"><span class="live-dot" style="display:inline-block;margin-right:5px;"></span>'
        + (data.status === 'initiated' ? 'Verifying your payment with the gateway…' : 'Waiting for payment…')
        + '</div>';
    }
  }

  async function verifyPayment() {
    if (!wallet.orderId) return;
    const btn = byId('pay-verify');
    setLoading(btn, true);
    const data = await api('/user/wallet', {
      action: 'verify-payment',
      orderId: wallet.orderId,
      utrNumber: byId('pay-utr').value.trim(),
    });
    setLoading(btn, false);
    if (!data || !data.success) {
      showToast((data && data.message) || 'Could not verify payment', 'error');
      return;
    }
    showToast('Payment submitted. Confirming…', 'info');
    byId('pay-status').innerHTML = '<div class="empty-title">Awaiting confirmation</div>'
      + '<div class="empty-text"><span class="live-dot" style="display:inline-block;margin-right:5px;"></span>Verifying your payment with the gateway…</div>';
    stopPolling();
    wallet.pollTimer = setInterval(checkOrder, 2000);
    checkOrder();
  }

  async function submitWithdraw() {
    const amount = parseFloat(byId('withdraw-amount').value) || 0;
    const method = byId('withdraw-method').value;
    const details = byId('withdraw-details').value.trim();
    if (amount < wallet.limits.min_withdraw) {
      showToast('Minimum withdrawal is ' + fmtInr(wallet.limits.min_withdraw), 'warning');
      return;
    }
    if (amount > wallet.balance) {
      showToast('Amount exceeds your available balance', 'warning');
      return;
    }
    if (!details || details.length < 4) {
      showToast(method === 'upi' ? 'Enter a valid UPI ID' : 'Enter your bank account details', 'warning');
      return;
    }
    const btn = byId('withdraw-submit');
    setLoading(btn, true);
    let data = null;
    try {
      data = await api('/user/wallet', {
        action: 'withdraw',
        amount: amount,
        paymentMethod: method,
        details: details,
      });
    } catch (e) {
      data = { success: false, message: 'Network error. Please try again.' };
    }
    setLoading(btn, false);
    if (data && data.success) {
      showToast('Withdrawal requested. We will review it shortly.', 'success');
      closeSheet('withdraw-sheet');
      byId('withdraw-amount').value = '';
      byId('withdraw-details').value = '';
      loadWallet();
    } else {
      showToast((data && data.message) || 'Withdrawal failed', 'error');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadWallet();
    loadDepositRequests();
    byId('open-deposit').addEventListener('click', openDeposit);
    const params = new URLSearchParams(window.location.search);
    if (params.get('action') === 'deposit') setTimeout(openDeposit, 300);
    if (params.get('action') === 'withdraw') setTimeout(openWithdraw, 300);
    byId('open-withdraw').addEventListener('click', openWithdraw);
    byId('dep-submit').addEventListener('click', submitDepositRequest);
    byId('withdraw-submit').addEventListener('click', submitWithdraw);
    byId('dep-next').addEventListener('click', openPayStep);
    byId('dep-back').addEventListener('click', function () {
      byId('dep-step-pay').classList.add('hidden');
      byId('dep-step-amount').classList.remove('hidden');
    });
    var payCopyOrder = byId('pay-copy-order');
    if (payCopyOrder) payCopyOrder.addEventListener('click', function () {
      if (!wallet.orderId) return;
      copyText(wallet.orderId).then(function () { showToast('Order ID copied', 'info'); });
    });
    var depositMax = byId('deposit-max');
    if (depositMax) depositMax.addEventListener('click', function () {
      byId('deposit-amount').value = wallet.limits.max_deposit;
    });
    byId('withdraw-max').addEventListener('click', function () {
      byId('withdraw-amount').value = Math.min(wallet.balance, wallet.limits.max_withdraw);
    });
    document.querySelectorAll('[data-deposit-amount]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        byId('deposit-amount').value = chip.getAttribute('data-deposit-amount');
        document.querySelectorAll('[data-deposit-amount]').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
      });
    });
    document.querySelectorAll('[data-withdraw-amount]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        byId('withdraw-amount').value = chip.getAttribute('data-withdraw-amount');
        document.querySelectorAll('[data-withdraw-amount]').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
      });
    });
    byId('withdraw-method').addEventListener('change', function () {
      const upi = this.value === 'upi';
      byId('withdraw-details-label').textContent = upi ? 'UPI ID' : 'Bank account details';
      byId('withdraw-details').placeholder = upi ? 'yourname@upi' : 'Account number · IFSC · Name';
    });
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
