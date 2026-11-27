import React, { useState, useEffect } from 'react';
import { request } from '../api.js';
import { easyPayInit } from '../easypay.js';
import { ArrowDownToLine, ArrowUpFromLine, RotateCw } from 'lucide-react';
import { toast } from 'react-toastify';

export default function Wallet() {
  const [balance, setBalance] = useState(0);
  const [amount, setAmount] = useState('100');
  const [history, setHistory] = useState([]);
  const [busy, setBusy] = useState(false);
  const [pendingOrderId, setPendingOrderId] = useState(null);

  function load() {
    request('/api/user/wallet/balance').then(function (d) { if (d.success) setBalance(d.balance); });
    request('/api/user/wallet/history').then(function (d) { if (d.success) setHistory(d.transactions); });
  }
  useEffect(load, []);

  useEffect(function () {
    if (!pendingOrderId) return;
    var attempts = 0;
    var timer = setInterval(async function () {
      attempts += 1;
      try {
        var statusResponse = await request('/api/user/wallet/order-status/' + encodeURIComponent(pendingOrderId));
        if (statusResponse && statusResponse.success && statusResponse.status === 'success') {
          clearInterval(timer);
          setPendingOrderId(null);
          toast.success('Payment successful. Wallet updated.');
          load();
          return;
        }
      } catch (e) {}
      if (attempts >= 20) {
        clearInterval(timer);
        setPendingOrderId(null);
      }
    }, 2000);
    return function () { clearInterval(timer); };
  }, [pendingOrderId]);

  async function submitTxn(transactionType) {
    const amt = parseFloat(amount);
    if (!amt || amt < 1) { toast.error('Enter a valid amount'); return; }
    setBusy(true);
    try {
      const u = JSON.parse(localStorage.getItem('user') || '{}');
      if (transactionType === 'payin') {
        // create payin order server-side, then open EasyPay SDK checkout
        const d = await request('/api/user/wallet/deposit', { method: 'POST', body: { amount: amt, transactionType: 'payin', redirectUrl: window.location.origin + '/wallet' } });
        if (!d.success) { toast.error(d.message || 'Order failed'); setBusy(false); return; }
        // In mock mode there is NO real EasyPay token; don't hit real EasyPay.

        if (!d.token) { toast.error('Payment token unavailable. Try again.'); setBusy(false); return; }
        // Option A Token Flow: EasyPay.init('','',{baseUrl}) + checkout({ token, amount, orderId }).
        // `token` is server-issued (POST /api/payment-tokens); secret key NEVER in browser. amount/orderId must match token.
        const EP = await easyPayInit(d.baseUrl);
        EP.checkout({
          transactionType: 'payin',
          token: d.token,
          orderId: d.orderId,
          amount: amt,
          currency: 'INR',
          customerName: u.username || '',
          customerEmail: u.email || '',
          customerPhone: u.phone || '',
          redirectUrl: window.location.origin + '/wallet'
        });
        setPendingOrderId(d.orderId);
         toast.success('EasyPay checkout opened. Complete payment.');
      } else {
        // payout order server-side; only transactionType differs
        const d = await request('/api/user/wallet/withdraw', { method: 'POST', body: { amount: amt, transactionType: 'payout', paymentMethod: 'upi' } });
        const message = d.message || (d.success ? 'Withdrawal requested' : 'Withdraw failed');
        if (d.success) { toast.success(message); load(); } else toast.error(message);
      }
    } catch (e) {
      toast.error(transactionType === 'payin' ? 'EasyPay unavailable. Please try again.' : 'Network error');
    } finally {
      setBusy(false);
    }
  }

  const inputClass = 'w-full h-[50px] rounded-[14px] bg-[#F4F2FC] border border-[#E6E0F8] px-[16px] text-[16px] font-bold text-[#2F2A45] placeholder:text-[#B0A8C4] placeholder:font-normal outline-none focus:border-[#7964F5] focus:bg-white transition';

  return (
    <div className="px-[16px] pt-[20px] pb-[100px]">
      <h1 className="text-[20px] font-extrabold text-[#2F2A45] mb-[16px]">My Wallet</h1>

      <div className="bg-white rounded-[20px] p-[18px] shadow-[0_8px_30px_rgba(121,100,245,0.08)] mb-[16px]">
        <div className="flex items-center justify-center gap-[8px]">
          <span className="text-[28px] font-extrabold text-[#2F2A45]">₹{Number(balance).toFixed(2)}</span>
          <button onClick={load} className="p-[4px] text-[#9A93B0] active:rotate-180 transition-transform"><RotateCw size={16} /></button>
        </div>
        <p className="text-center text-[12px] text-[#8d7baf] mt-[2px]">Wallet Balance</p>
      </div>

      <div className="bg-white rounded-[18px] p-[18px] shadow-sm mb-[16px]">
        <label className="block text-[12px] font-semibold text-[#8d7baf] mb-[8px]">Amount (₹)</label>
        <input className={inputClass} type="number" min="1" inputMode="decimal" placeholder="Enter amount" value={amount} onChange={function (e) { setAmount(e.target.value); }} />

        <div className="grid grid-cols-4 gap-[8px] mt-[10px]">
          {['100', '500', '1000', '2000'].map(function (v) {
            return (
              <button key={v} onClick={function () { setAmount(v); }} className={'h-[36px] rounded-full text-[12px] font-semibold transition ' + (amount === v ? 'bg-[#7964F5] text-white' : 'bg-[#F4F2FC] text-[#7964F5] border border-[#E6E0F8]')}>₹{v}</button>
            );
          })}
        </div>

        <div className="grid grid-cols-2 gap-[10px] mt-[14px]">
          <button
            onClick={function () { submitTxn('payin'); }}
            disabled={busy}
            className="h-[50px] rounded-[14px] bg-gradient-to-r from-[#20AE68] to-[#69D9A0] text-white text-[15px] font-bold shadow-[0_6px_16px_rgba(32,174,104,0.25)] active:scale-[0.98] transition flex items-center justify-center gap-[8px]"
          >
            <ArrowDownToLine size={18} /> Deposit
          </button>
          <button
            onClick={function () { submitTxn('payout'); }}
            disabled={busy}
            className="h-[50px] rounded-[14px] bg-gradient-to-r from-[#F45D83] to-[#F45D65] text-white text-[15px] font-bold shadow-[0_6px_16px_rgba(244,93,101,0.25)] active:scale-[0.98] transition flex items-center justify-center gap-[8px]"
          >
            <ArrowUpFromLine size={18} /> Withdrawal
          </button>
        </div>


      </div>

      <div className="bg-white rounded-[18px] p-[18px] shadow-sm">
        <h2 className="text-[15px] font-bold text-[#2F2A45] mb-[12px]">Transactions</h2>
        {history.length === 0 ? <p className="text-center text-[12px] text-[#8d7baf] py-[16px]">No transactions yet</p> : null}
        <div className="divide-y divide-[#F4F2FC]">
          {history.map(function (t) {
            const isCredit = ['win', 'deposit', 'refund', 'bonus'].indexOf(t.type) !== -1;
            return (
              <div key={t.id} className="flex justify-between items-center py-[12px]">
                <div className="min-w-0">
                  <p className="text-[13px] font-semibold text-[#2F2A45] capitalize">{t.type}</p>
                  <p className="text-[11px] text-[#8d7baf] mt-[2px]">{new Date(t.created_at).toLocaleString()}</p>
                </div>
                <div className="text-right shrink-0 ml-[12px]">
                  <p className="text-[13px] font-bold" style={{ color: isCredit ? '#20AD70' : '#F45D65' }}>{isCredit ? '+' : '-'}₹{Number(t.amount).toFixed(2)}</p>
                  <p className="text-[11px] text-[#8d7baf] mt-[2px]">Bal: ₹{Number(t.balance_after).toFixed(2)}</p>
                </div>
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
}
