import React, { useState, useEffect, useRef } from 'react';
import { toast } from 'react-toastify';
import { request, clearToken } from '../api.js';
import { connect } from '../socket.js';
import { useNavigate } from 'react-router-dom';
import { ArrowDownToLine, ArrowUpFromLine, RotateCw, Play, Headset, User, X } from 'lucide-react';

const numbers = [
  { n: 0, color: 'violet', payout: '20X' },
  { n: 1, color: 'green', payout: '9X' },
  { n: 2, color: 'red', payout: '9X' },
  { n: 3, color: 'green', payout: '9X' },
  { n: 4, color: 'red', payout: '9X' },
  { n: 5, color: 'violet', payout: '20X' },
  { n: 6, color: 'red', payout: '9X' },
  { n: 7, color: 'green', payout: '9X' },
  { n: 8, color: 'red', payout: '9X' },
  { n: 9, color: 'green', payout: '9X' }
];

const colorHex = { green: '#20AD70', red: '#F45D65', violet: '#C15BEA' };
const colorSoft = { green: '#E9F8F0', red: '#FEEDEE', violet: '#F6EBFD' };

import BackButton from '../components/BackButton.jsx';

export default function Game() {
  const nav = useNavigate();
  const [selectedNumber, setSelectedNumber] = useState(null);
  const [selectedColor, setSelectedColor] = useState('');
  const [pendingBet, setPendingBet] = useState(null);
  const [betAmount, setBetAmount] = useState('10');
  const [size, setSize] = useState('');
  const [activeGame, setActiveGame] = useState('1Min');
  const [activeTab, setActiveTab] = useState('Game history');
  const [time, setTime] = useState(60);
  const [balance, setBalance] = useState(0);
  const [round, setRound] = useState(null);
  const [gameHistory, setGameHistory] = useState([]);
  const [myBets, setMyBets] = useState([]);
  const [showRules, setShowRules] = useState(false);
  const socketRef = useRef(null);

  function showToast(text) {
    toast(text);
  }

  function loadBalance() {
    request('/api/user/wallet/balance').then(function (d) { if (d.success) setBalance(d.balance); });
  }

  function loadRound() {
    request('/api/user/game/round').then(function (d) {
      if (d.success && d.round) {
        setRound(d.round);
        if (d.round.status === 'betting' && d.round.betting_ends_at) {
          const left = Math.ceil((new Date(d.round.betting_ends_at) - new Date()) / 1000);
          setTime(Math.max(0, Math.min(60, left)));
        }
      }
    });
  }

  function loadHistory() {
    request('/api/user/game/history').then(function (d) { if (d.success) setGameHistory(d.history); });
    request('/api/user/history/bets').then(function (d) { if (d.success) setMyBets(d.bets); });
  }

  function selColor(p) {
    if (!p) return '#7964F5';
    if (p.kind === 'number') return colorHex[p.color];
    if (p.kind === 'color') return colorHex[String(p.selection).toLowerCase()];
    if (p.kind === 'size') return p.selection === 'Big' ? '#F5A64B' : '#68A5EA';
    return '#7964F5';
  }

  function openBetPanel(selection, info) {
    if (!round || round.status !== 'betting') { showToast('Betting closed. Wait for next round.'); return; }
    setPendingBet(Object.assign({ selection: selection }, info));
    setBetAmount('10');
  }

  function closeModal() { setPendingBet(null); }

  function amountPanel(cls) {
    const n = parseFloat(betAmount);
    const shownAmount = isNaN(n) ? 0 : n;
    return (
      <div className={'bg-[#F7F5FE] rounded-[14px] p-[14px] border border-[#ECE6FA] ' + (cls || '')}>
        <div className="flex items-center justify-between mb-[12px]">
          <div className="flex items-center gap-[8px] min-w-0">
            <span className="px-[12px] py-[4px] rounded-full text-[12px] font-bold text-white shrink-0" style={{ background: selColor(pendingBet) }}>{pendingBet.selection}</span>
            <span className="text-[13px] font-bold text-[#2F2A45] truncate">Choose amount</span>
          </div>
          <button onClick={closeModal} className="w-[30px] h-[30px] rounded-full bg-white flex items-center justify-center text-[#8d7baf] shrink-0 border border-[#ECE6FA]" aria-label="Close">
            <X size={15} />
          </button>
        </div>

        <label className="block text-[12px] font-semibold text-[#8d7baf] mb-[6px]">Amount (₹)</label>
        <input
          type="number"
          min="1"
          inputMode="decimal"
          className="w-full h-[44px] rounded-[12px] bg-white border border-[#E6E0F8] px-[14px] text-[14px] text-[#2F2A45] placeholder:text-[#B0A8C4] outline-none focus:border-[#7964F5] transition"
          value={betAmount}
          onChange={function (e) { setBetAmount(e.target.value); }}
          placeholder="Enter amount"
        />

        <div className="grid grid-cols-5 gap-[6px] mt-[10px]">
          {presetAmounts.map(function (v) {
            const active = betAmount === v;
            return (
              <button
                key={v}
                onClick={function () { setBetAmount(v); }}
                className={'h-[34px] rounded-[10px] text-[11px] font-bold transition active:scale-[0.96] ' +
                  (active ? 'bg-[#7964F5] text-white shadow-[0_4px_10px_rgba(121,100,245,0.35)]' : 'bg-white border border-[#E6E0F8] text-[#7964F5]')}
              >
                ₹{v}
              </button>
            );
          })}
        </div>

        <button
          onClick={confirmBet}
          className="w-full h-[46px] rounded-[12px] bg-gradient-to-r from-[#7964F5] to-[#6954E8] text-white text-[14px] font-bold mt-[14px] shadow-[0_6px_16px_rgba(121,100,245,0.3)] active:scale-[0.98] transition"
        >
          Place Bet ₹{shownAmount}
        </button>
      </div>
    );
  }

  function confirmBet() {
    if (!pendingBet) return;
    const amount = parseFloat(betAmount);
    if (!amount || amount <= 0 || isNaN(amount)) { showToast('Enter a valid amount'); return; }
    if (!round || round.status !== 'betting') { showToast('Betting closed. Wait for next round.'); setPendingBet(null); return; }
    const selection = pendingBet.selection;
    request('/api/user/game/bet', { method: 'POST', body: { gameType: 'color_prediction', selection: selection, amount: amount, roundId: round.id } })
      .then(function (d) {
        if (d.success) { showToast('Bet placed: ' + selection + ' ₹' + amount); loadBalance(); }
        else showToast(d.message || 'Bet failed');
      }).catch(function () { showToast('Network error'); });
    setPendingBet(null);
  }

  useEffect(function () {
    loadBalance();
    loadRound();
    loadHistory();
    const s = connect();
    socketRef.current = s;

    function onTimer(d) { setTime(d.secondsLeft); }
    function onNew(d) {
      setRound({ id: d.roundId, round_no: d.roundId, status: 'betting', betting_ends_at: d.bettingEnds });
      const left = Math.max(1, Math.ceil((new Date(d.bettingEnds) - new Date()) / 1000));
      setTime(left);
      setSelectedColor('');
      setSelectedNumber(null);
      setSize('');
    }
    function onResult(d) {
      setRound(function (prev) { return prev ? Object.assign({}, prev, { status: 'result', result: d.result }) : prev; });
      loadBalance();
      setTimeout(loadHistory, 1000);
    }

    s.on('round:timer', onTimer);
    s.on('round:new', onNew);
    s.on('round:result', onResult);
    return function () {
      s.off('round:timer', onTimer);
      s.off('round:new', onNew);
      s.off('round:result', onResult);
    };
  }, []);

  useEffect(function () { return undefined; }, []);

  const mm = Math.floor(time / 60);
  const ss = time % 60;
  const digits = [Math.floor(mm / 10) % 10, mm % 10, Math.floor(ss / 10), ss % 10];
  const period = round ? (round.round_no || round.id) : '------';
  const last5 = (gameHistory || []).slice(0, 5);
  const fallbackBalls = [6, 4, 3, 7, 1];

  const presetAmounts = ['10', '50', '100', '500', '1000'];
  const npr = numPanelRow();

  function renderNumber(item) {
    const active = selectedNumber === item.n;
    return (
      <button
        key={item.n}
        onClick={function () { setSelectedNumber(item.n); setSelectedColor(''); openBetPanel(String(item.n), { kind: 'number', selection: String(item.n), color: item.color }); }}
        className="flex flex-col items-center"
      >
        <span
          className="w-[46px] h-[46px] rounded-full flex items-center justify-center text-[18px] font-extrabold border-[3px] bg-white transition"
          style={{
            borderColor: colorHex[item.color],
            color: colorHex[item.color],
            boxShadow: active ? '0 0 0 4px ' + colorSoft[item.color] : 'none',
            transform: active ? 'scale(1.06)' : 'none'
          }}
        >
          {item.n}
        </span>
        <span className="text-[10px] font-bold text-[#6B6480] mt-[5px]">{item.payout}</span>
      </button>
    );
  }

  function numPanelRow() {
    if (!pendingBet || pendingBet.kind !== 'number') return 0;
    const n = parseInt(pendingBet.selection, 10);
    return n < 5 ? 1 : 2;
  }

  function logout() {
    if (window.confirm('Logout from your account?')) {
      clearToken();
      localStorage.removeItem('user');
      nav('/login');
    }
  }

  return (
    <div className="pb-[100px]">

      <header className="bg-gradient-to-r from-[#7b6bb8] to-[#9a8ad0] px-[16px] pt-[16px] pb-[38px] rounded-b-[26px]">
        <div className="flex items-center justify-between">
          <div className="flex items-center gap-[10px]">
            <BackButton inverse />
            <span className="w-[38px] h-[38px] rounded-[11px] bg-[#F5C542] flex items-center justify-center text-white text-[20px] font-extrabold shadow-sm">W</span>
            <span className="text-[21px] font-extrabold text-white tracking-tight">WinX</span>
          </div>
          <div className="flex items-center gap-[10px]">
            <button onClick={function () { nav('/chat'); }} className="w-[38px] h-[38px] rounded-full bg-white/20 flex items-center justify-center text-white active:scale-[0.94] transition">
              <Headset size={19} />
            </button>
            <button onClick={logout} className="w-[38px] h-[38px] rounded-full bg-white/20 flex items-center justify-center text-white active:scale-[0.94] transition">
              <User size={19} />
            </button>
          </div>
        </div>
      </header>

      <section className="px-[16px] -mt-[26px]">
        <div className="bg-white rounded-[20px] p-[18px] shadow-[0_10px_30px_rgba(92,77,156,0.15)]">
          <div className="flex items-center justify-center gap-[8px]">
            <span className="text-[28px] font-extrabold text-[#2F2A45]">₹{Number(balance).toFixed(2)}</span>
            <button onClick={loadBalance} className="p-[4px] text-[#9A93B0] active:rotate-180 transition-transform"><RotateCw size={16} /></button>
          </div>
          <p className="text-center text-[12px] text-[#8d7baf] mt-[2px]">Wallet Balance</p>
          <div className="grid grid-cols-2 gap-[12px] mt-[14px]">
            <button
              onClick={function () { nav('/wallet'); }}
              className="h-[42px] rounded-full bg-gradient-to-r from-[#F45D83] to-[#F45D65] text-white text-[13px] font-semibold flex items-center justify-center gap-[6px] shadow-[0_6px_14px_rgba(244,93,101,0.25)] active:scale-[0.98] transition"
            >
              <ArrowUpFromLine size={16} /> Withdraw
            </button>
            <button
              onClick={function () { nav('/wallet'); }}
              className="h-[42px] rounded-full bg-gradient-to-r from-[#20AE68] to-[#69D9A0] text-white text-[13px] font-semibold flex items-center justify-center gap-[6px] shadow-[0_6px_14px_rgba(32,174,104,0.25)] active:scale-[0.98] transition"
            >
              <ArrowDownToLine size={16} /> Deposit
            </button>
          </div>
        </div>
      </section>

      <section className="px-[16px] mt-[14px]">
        <div className="h-[42px] rounded-full bg-[#F2EFFA] border border-[#E6E0F8] flex items-center gap-[8px] px-[12px]">
          <span className="w-[26px] h-[26px] rounded-full bg-[#7964F5] flex items-center justify-center shrink-0 text-[12px]">📢</span>
          <p className="flex-1 text-[11px] text-[#6B6480] truncate">Welcome to WinX! Play responsibly. 18+ only.</p>
          <button onClick={function () { showToast('🎉 Website upgrade complete. New season started!'); }} className="shrink-0 h-[28px] px-[12px] rounded-full bg-[#7964F5] text-white text-[11px] font-semibold">Detail</button>
        </div>
      </section>

      <section className="px-[16px] mt-[14px]">
        <div className="grid grid-cols-4 gap-[6px] bg-white rounded-[16px] p-[6px] shadow-sm">
          {['1Min', '3Min', '5Min', '10Min'].map(function (game) {
            const active = activeGame === game;
            return (
              <button
                key={game}
                onClick={function () { setActiveGame(game); }}
                className={'h-[58px] rounded-[12px] flex flex-col items-center justify-center gap-[2px] transition ' +
                  (active ? 'bg-gradient-to-b from-[#7964F5] to-[#6954E8] text-white shadow-[0_6px_14px_rgba(121,100,245,0.3)]' : 'text-[#8d7baf]')}
              >
                <span className={'w-[20px] h-[20px] rounded-full border-[2.5px] flex items-center justify-center ' + (active ? 'border-[#C7B9FF]' : 'border-[#C9C1DD]')}>
                  <span className={'w-[8px] h-[8px] rounded-full ' + (active ? 'bg-[#C7B9FF]' : 'bg-[#C9C1DD]')} />
                </span>
                <span className="text-[10px] font-semibold leading-none mt-[3px]">WinX</span>
                <span className="text-[11px] font-bold leading-none mt-[2px]">{game}</span>
              </button>
            );
          })}
        </div>
      </section>

      <section className="px-[16px] mt-[14px]">
        <div className="rounded-[16px] bg-gradient-to-r from-[#7964F5] to-[#9a8ad0] text-white p-[14px] flex shadow-[0_8px_20px_rgba(121,100,245,0.25)]">
          <div className="w-1/2 pr-[12px] border-r-2 border-dashed border-white/50 flex flex-col">
            <button onClick={function () { setShowRules(true); }} className="h-[30px] rounded-full bg-white/20 text-[11px] font-semibold flex items-center justify-center gap-[6px] active:scale-[0.98] transition">
              <Play size={12} /> How to play
            </button>
            <p className="text-[11px] text-white/90 mt-[9px]">WinX · {activeGame}</p>
            <div className="flex gap-[5px] mt-[9px]">
              {last5.length > 0
                ? last5.map(function (h, i) {
                    const n = h.result ? h.result.number : '-';
                    const c = h.result ? colorHex[h.result.color] : '#8d7baf';
                    return <span key={i} className="w-[22px] h-[22px] rounded-full flex items-center justify-center text-[10px] font-bold text-white border-2 border-white/40" style={{ background: c }}>{n}</span>;
                  })
                : fallbackBalls.map(function (n, i) {
                    const c = n === 0 || n === 5 ? '#C15BEA' : n % 2 === 0 ? '#F45D65' : '#20AD70';
                    return <span key={i} className="w-[22px] h-[22px] rounded-full flex items-center justify-center text-[10px] font-bold text-white border-2 border-white/40" style={{ background: c }}>{n}</span>;
                  })}
            </div>
          </div>
          <div className="w-1/2 pl-[12px] flex flex-col items-center justify-center">
            <p className="text-[11px] text-white/90">Time Remaining</p>
            <div className="flex items-center gap-[3px] mt-[5px]">
              {digits.map(function (d, i) {
                return (
                  <React.Fragment key={i}>
                    {i === 2 ? <span className="text-[18px] font-bold px-[1px]">:</span> : null}
                    <span className="w-[24px] h-[32px] rounded-[6px] bg-[#5B47C9] flex items-center justify-center text-[19px] font-extrabold text-white">{d}</span>
                  </React.Fragment>
                );
              })}
            </div>
            <p className="text-[12px] font-bold mt-[7px] tracking-wide">{period}</p>
          </div>
        </div>
      </section>

      <section className="px-[16px] mt-[16px]">
        <div className="grid grid-cols-3 gap-[10px]">
          {[
            { c: 'Green', cls: 'from-[#69D9A0] to-[#20AD70]', shadow: 'rgba(32,173,112,0.3)' },
            { c: 'Violet', cls: 'from-[#C15BEA] to-[#9b59b6]', shadow: 'rgba(193,91,234,0.3)' },
            { c: 'Red', cls: 'from-[#F45D65] to-[#ff416c]', shadow: 'rgba(244,93,101,0.3)' }
          ].map(function (x) {
            const active = selectedColor === x.c;
            return (
              <button
                key={x.c}
                onClick={function () { setSelectedColor(x.c); setSelectedNumber(null); openBetPanel(x.c, { kind: 'color', selection: x.c }); }}
                className={'h-[48px] rounded-[14px] bg-gradient-to-r text-white text-[15px] font-bold uppercase tracking-wide active:scale-[0.97] transition ' + x.cls + (active ? ' ring-2 ring-offset-2 ring-[#2F2A45]/25' : '')}
                style={{ boxShadow: '0 6px 16px ' + x.shadow }}
              >
                {x.c}
              </button>
            );
          })}
        </div>
        {pendingBet && pendingBet.kind === 'color' ? amountPanel('mt-[12px]') : null}
      </section>

      <section className="px-[16px] mt-[18px]">
        <div className="grid grid-cols-5 gap-x-[8px] gap-y-[14px]">
          {numbers.slice(0, 5).map(function (item) { return renderNumber(item); })}
        </div>
        {npr === 1 ? amountPanel('mt-[12px] mb-[2px]') : null}
        <div className={'grid grid-cols-5 gap-x-[8px] gap-y-[14px] ' + (npr === 1 ? 'mt-[12px]' : 'mt-[14px]')}>
          {numbers.slice(5).map(function (item) { return renderNumber(item); })}
        </div>
        {npr === 2 ? amountPanel('mt-[12px]') : null}
      </section>

      <section className="px-[16px] mt-[16px]">
        <div className="grid grid-cols-2 gap-[10px]">
          <button
            onClick={function () { setSize('Big'); setSelectedColor(''); setSelectedNumber(null); openBetPanel('Big', { kind: 'size', selection: 'Big' }); }}
            className={'h-[50px] rounded-[14px] bg-gradient-to-r from-[#ffb347] to-[#ff9f1c] text-white text-[16px] font-extrabold shadow-[0_6px_16px_rgba(255,159,28,0.3)] active:scale-[0.97] transition' + (size === 'Big' ? ' ring-2 ring-offset-2 ring-[#2F2A45]/25' : '')}
          >
            Big
          </button>
          <button
            onClick={function () { setSize('Small'); setSelectedColor(''); setSelectedNumber(null); openBetPanel('Small', { kind: 'size', selection: 'Small' }); }}
            className={'h-[50px] rounded-[14px] bg-gradient-to-r from-[#63b3ff] to-[#3a86ff] text-white text-[16px] font-extrabold shadow-[0_6px_16px_rgba(58,134,255,0.3)] active:scale-[0.97] transition' + (size === 'Small' ? ' ring-2 ring-offset-2 ring-[#2F2A45]/25' : '')}
          >
            Small
          </button>
        </div>
        {pendingBet && pendingBet.kind === 'size' ? amountPanel('mt-[12px]') : null}
      </section>

      <section className="px-[16px] mt-[20px]">
        <div className="grid grid-cols-3 bg-white rounded-t-[14px] overflow-hidden border-b border-[#F0EDF9]">
          {['Game history', 'Chart', 'My history'].map(function (tab) {
            const active = activeTab === tab;
            return (
              <button
                key={tab}
                onClick={function () { setActiveTab(tab); }}
                className={'h-[44px] text-[12px] font-semibold transition ' + (active ? 'bg-[#7964F5] text-white' : 'text-[#8d7baf]')}
              >
                {tab}
              </button>
            );
          })}
        </div>

        {activeTab !== 'Chart' ? (
          <div className="grid grid-cols-4 bg-gradient-to-r from-[#7964F5] to-[#9479EF] text-white text-[11px] font-semibold">
            {(activeTab === 'Game history' ? ['Period', 'Number', 'Big/Small', 'Color'] : ['Period', 'Bet', 'Status', 'Amount']).map(function (h) {
              return <span key={h} className="py-[11px] text-center">{h}</span>;
            })}
          </div>
        ) : null}

        <div className="bg-white rounded-b-[14px] overflow-hidden">
          {activeTab === 'Game history' ? (
            gameHistory.length === 0
              ? <p className="text-center text-[12px] text-[#8d7baf] py-[20px]">No history yet</p>
              : gameHistory.slice(0, 8).map(function (h) {
                  const c = h.result ? colorHex[h.result.color] : '#8d7baf';
                  return (
                    <div key={h.id} className="grid grid-cols-4 items-center text-[11px] text-center py-[11px] border-b border-[#F5F2FC] last:border-0">
                      <span className="text-[10px] text-[#8d7baf]">{h.round_no || h.id}</span>
                      <span className="font-extrabold text-[13px]" style={{ color: c }}>{h.result ? h.result.number : '-'}</span>
                      <span className="text-[#4A4460] font-medium">{h.result ? h.result.size : '-'}</span>
                      <span className="font-bold capitalize" style={{ color: c }}>{h.result ? h.result.color : '-'}</span>
                    </div>
                  );
                })
          ) : null}

          {activeTab === 'My history' ? (
            myBets.length === 0
              ? <p className="text-center text-[12px] text-[#8d7baf] py-[20px]">No bets yet</p>
              : myBets.slice(0, 8).map(function (b) {
                  const statusColor = b.status === 'won' ? '#20AD70' : b.status === 'lost' ? '#F45D65' : '#F5A64B';
                  return (
                    <div key={b.id} className="grid grid-cols-4 items-center text-[11px] text-center py-[11px] border-b border-[#F5F2FC] last:border-0">
                      <span className="text-[10px] text-[#8d7baf]">#{b.round_id}</span>
                      <span className="font-bold text-[#2F2A45]">{b.selection}</span>
                      <span className="font-bold capitalize" style={{ color: statusColor }}>{b.status}</span>
                      <span className="font-bold text-[#2F2A45]">₹{Number(b.payout || 0).toFixed(0)}</span>
                    </div>
                  );
                })
          ) : null}

          {activeTab === 'Chart' ? (
            gameHistory.length === 0
              ? <p className="text-center text-[12px] text-[#8d7baf] py-[20px]">No results yet</p>
              : <div className="flex flex-wrap gap-[8px] p-[14px]">
                  {gameHistory.map(function (h) {
                    const c = h.result ? colorHex[h.result.color] : '#C9C1DD';
                    return (
                      <span key={h.id} className="w-[30px] h-[30px] rounded-full flex items-center justify-center text-[12px] font-bold text-white shadow-sm" style={{ background: c }}>
                        {h.result ? h.result.number : '-'}
                      </span>
                    );
                  })}
                </div>
          ) : null}
        </div>
      </section>


      {showRules ? (
        <div className="fixed inset-0 z-[110] bg-[#2F2A45]/50 backdrop-blur-sm flex items-center justify-center px-[24px]">
          <div className="bg-white rounded-[20px] p-[24px] w-full max-w-[340px] shadow-2xl">
            <div className="flex items-center justify-between mb-[14px]">
              <h2 className="text-[17px] font-bold text-[#2F2A45]">How to Play</h2>
              <button onClick={function () { setShowRules(false); }} className="w-[32px] h-[32px] rounded-full bg-[#F4F2FC] flex items-center justify-center text-[#8d7baf]"><X size={16} /></button>
            </div>
            <ul className="space-y-[10px] text-[13px] text-[#4A4460] leading-relaxed">
              <li className="flex gap-[8px]"><span className="text-[#7964F5] font-bold">1.</span> Pick a color, number, or Big/Small and place your bet.</li>
              <li className="flex gap-[8px]"><span className="text-[#7964F5] font-bold">2.</span> Betting closes when the timer reaches 00:00.</li>
              <li className="flex gap-[8px]"><span className="text-[#7964F5] font-bold">3.</span> The winning result is revealed and payouts are credited instantly.</li>
              <li className="flex gap-[8px]"><span className="text-[#7964F5] font-bold">4.</span> Green/Red/Big/Small pay 2x, Violet pays 4.5x, numbers pay 9x (0 & 5 pay 20x).</li>
            </ul>
            <button onClick={function () { setShowRules(false); }} className="w-full h-[46px] rounded-[12px] bg-gradient-to-r from-[#7964F5] to-[#6954E8] text-white text-[14px] font-bold mt-[20px] active:scale-[0.98] transition">
              Got it
            </button>
          </div>
        </div>
      ) : null}
    </div>
  );
}
