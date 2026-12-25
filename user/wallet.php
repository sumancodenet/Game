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
  <div class="hero-amount"><span class="currency">₹</span><span class="balance-val-full"><?= e(number_format($walletBalance, 2, '.', '')) ?></span></div>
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

    <div class="withdraw-window" id="withdraw-window">
      <span class="withdraw-window-icon"><?= icon('clock', 'icon icon-sm') ?></span>
      <div class="withdraw-window-copy">
        <strong id="withdraw-window-title">Withdrawals open</strong>
        <span id="withdraw-window-sub">Requests are processed within 24 hours</span>
      </div>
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
      <div class="input-hint" id="withdraw-fee">No withdrawal charge</div>
    </div>

    <div class="field" style="margin-top:12px;">
      <label class="label" for="withdraw-method">Payout method</label>
      <select class="select" id="withdraw-method">
        <option value="upi">UPI transfer</option>
        <option value="bank">Bank account</option>
      </select>
    </div>

    <div class="field" style="margin-top:12px;" id="withdraw-upi-field">
      <label class="label" for="withdraw-details">UPI ID</label>
      <input class="input" id="withdraw-details" type="text" placeholder="yourname@upi" autocomplete="off">
    </div>

    <div id="withdraw-bank-fields" class="hidden">
      <div class="field" style="margin-top:12px;">
        <label class="label" for="withdraw-holder">Account holder name</label>
        <input class="input" id="withdraw-holder" type="text" placeholder="Name as per bank" autocomplete="off">
      </div>
      <div class="field" style="margin-top:12px;">
        <label class="label" for="withdraw-bank-name">Bank name</label>
        <input class="input" id="withdraw-bank-name" type="text" placeholder="e.g. State Bank of India" autocomplete="off">
      </div>
      <div class="field" style="margin-top:12px;">
        <label class="label" for="withdraw-account">Account number</label>
        <input class="input" id="withdraw-account" type="text" inputmode="numeric" placeholder="Bank account number" autocomplete="off">
      </div>
      <div class="field" style="margin-top:12px;">
        <label class="label" for="withdraw-ifsc">IFSC code</label>
        <input class="input" id="withdraw-ifsc" type="text" maxlength="11" placeholder="e.g. SBIN0001234" autocomplete="off" style="text-transform:uppercase;">
      </div>
    </div>

    <div class="input-hint" id="withdraw-hint" style="margin-top:10px;">Minimum ₹100 · Processed in 24 hours</div>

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
    withdraw: {
      open: true, configured: false, fee_percent: 0,
      window_label: '', next_open_in: 0, closes_in: 0,
    },
    selectedUpi: null,
    paymentMethods: [],
  };

  const byId = function (id) { return document.getElementById(id); };

  function setText(id, value) {
    const el = byId(id);
    if (el) el.textContent = value;
  }

  function fmtCountdown(seconds) {
    seconds = Math.max(0, Math.floor(Number(seconds) || 0));
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    if (h > 0) return h + 'h ' + m + 'm';
    if (m > 0) return m + 'm ' + s + 's';
    return s + 's';
  }

  function withdrawFee(amount) {
    const pct = Number(wallet.withdraw.fee_percent) || 0;
    return Math.round(amount * pct) / 100;
  }

  function renderWithdrawWindow() {
    const w = wallet.withdraw;
    const box = byId('withdraw-window');
    const title = byId('withdraw-window-title');
    const sub = byId('withdraw-window-sub');
    const submit = byId('withdraw-submit');
    if (!box || !title || !sub) return;
    box.classList.toggle('is-closed', !w.open);
    if (submit) submit.disabled = !w.open;
    if (!w.configured) {
      title.textContent = 'Withdrawals open 24/7';
      sub.textContent = 'Requests are processed within 24 hours';
    } else if (w.open) {
      title.textContent = 'Withdrawals open now';
      sub.textContent = w.window_label + (w.closes_in > 0 ? ' · closes in ' + fmtCountdown(w.closes_in) : '');
    } else {
      title.textContent = 'Bank server is down';
      sub.textContent = 'Reopens in ' + fmtCountdown(w.next_open_in) + ' · ' + w.window_label;
    }
    updateWithdrawFee();
  }

  function updateWithdrawFee() {
    const amountInput = byId('withdraw-amount');
    const amount = parseFloat(amountInput ? amountInput.value : 0) || 0;
    const pct = Number(wallet.withdraw.fee_percent) || 0;
    const fee = withdrawFee(amount);
    const net = Math.max(0, amount - fee);
    setText('withdraw-fee', pct > 0 && amount > 0
      ? 'Charge ' + pct + '% (' + fmtInr(fee) + ') · You will receive ' + fmtInr(net)
      : 'No withdrawal charge');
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
      wallet.withdraw = Object.assign(wallet.withdraw, data.withdraw || {});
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
      renderWithdrawWindow();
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
    renderWithdrawWindow();
    openSheet('withdraw-sheet');
    // Remove action=withdraw from URL so refresh doesn't reopen the sheet.
    if (window.history && window.history.replaceState) {
      const url = new URL(window.location.href);
      url.searchParams.delete('action');
      window.history.replaceState({}, '', url.toString());
    }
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

  async function submitWithdraw() {
    const w = wallet.withdraw;
    if (!w.open) {
      showToast('Bank server is down. Withdrawals reopen in ' + fmtCountdown(w.next_open_in) + '.', 'warning');
      return;
    }
    const amount = parseFloat(byId('withdraw-amount').value) || 0;
    const method = byId('withdraw-method').value;
    if (amount < wallet.limits.min_withdraw) {
      showToast('Minimum withdrawal is ' + fmtInr(wallet.limits.min_withdraw), 'warning');
      return;
    }
    if (amount > wallet.balance) {
      showToast('Amount exceeds your available balance', 'warning');
      return;
    }

    const payload = { action: 'withdraw', amount: amount, paymentMethod: method };
    if (method === 'upi') {
      const upi = byId('withdraw-details').value.trim();
      if (upi.length < 4) {
        showToast('Enter a valid UPI ID', 'warning');
        return;
      }
      payload.details = upi;
    } else {
      const holder = byId('withdraw-holder').value.trim();
      const bankName = byId('withdraw-bank-name').value.trim();
      const accountNumber = byId('withdraw-account').value.replace(/\s+/g, '');
      const ifsc = byId('withdraw-ifsc').value.trim().toUpperCase();
      if (holder.length < 2 || bankName.length < 2) {
        showToast('Enter the account holder name and bank name', 'warning');
        return;
      }
      if (!/^\d{6,20}$/.test(accountNumber)) {
        showToast('Enter a valid account number', 'warning');
        return;
      }
      if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifsc)) {
        showToast('Enter a valid IFSC code (e.g. SBIN0001234)', 'warning');
        return;
      }
      payload.bank = { holder: holder, bankName: bankName, accountNumber: accountNumber, ifsc: ifsc };
    }

    const btn = byId('withdraw-submit');
    setLoading(btn, true);
    let data = null;
    try {
      data = await api('/user/wallet', payload);
    } catch (e) {
      data = { success: false, message: 'Network error. Please try again.' };
    }
    setLoading(btn, false);
    if (data && data.success) {
      showToast(data.message || 'Withdrawal requested. We will review it shortly.', 'success');
      closeSheet('withdraw-sheet');
      byId('withdraw-amount').value = '';
      byId('withdraw-details').value = '';
      byId('withdraw-holder').value = '';
      byId('withdraw-bank-name').value = '';
      byId('withdraw-account').value = '';
      byId('withdraw-ifsc').value = '';
      loadWallet();
    } else {
      if (data && data.withdraw) {
        wallet.withdraw = Object.assign(wallet.withdraw, data.withdraw);
        renderWithdrawWindow();
      }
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
    byId('withdraw-max').addEventListener('click', function () {
      byId('withdraw-amount').value = Math.min(wallet.balance, wallet.limits.max_withdraw);
      updateWithdrawFee();
    });
    byId('withdraw-amount').addEventListener('input', updateWithdrawFee);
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
        updateWithdrawFee();
      });
    });
    byId('withdraw-method').addEventListener('change', function () {
      const bank = this.value === 'bank';
      byId('withdraw-upi-field').classList.toggle('hidden', bank);
      byId('withdraw-bank-fields').classList.toggle('hidden', !bank);
    });

    // Live countdown for the withdrawal window ("Bank server is down…").
    setInterval(function () {
      const w = wallet.withdraw;
      if (!w.configured) return;
      if (w.open && w.closes_in > 0) {
        w.closes_in -= 1;
        if (w.closes_in <= 0) { loadWallet(); return; }
        renderWithdrawWindow();
      } else if (!w.open) {
        w.next_open_in -= 1;
        if (w.next_open_in <= 0) { loadWallet(); return; }
        renderWithdrawWindow();
      }
    }, 1000);
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
