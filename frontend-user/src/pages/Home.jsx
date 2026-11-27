import React, { useState, useEffect } from 'react';
import { request } from '../api.js';
import { useNavigate } from 'react-router-dom';
import { Gamepad2, History, Trophy, MessageCircle, ChevronRight, Gift, RotateCw, ArrowDownToLine, ArrowUpFromLine } from 'lucide-react';

export default function Home() {
  const nav = useNavigate();
  const [balance, setBalance] = useState(0);
  const [round, setRound] = useState(null);
  const [username, setUsername] = useState('');

  function loadBalance() {
    request('/api/user/wallet/balance').then(function (d) { if (d.success) setBalance(d.balance); });
  }

  useEffect(function () {
    const u = JSON.parse(localStorage.getItem('user') || '{}');
    if (u.username) setUsername(u.username);
    loadBalance();
    request('/api/user/game/round').then(function (d) { if (d.success) setRound(d.round); });
  }, []);

  const quick = [
    { icon: Gamepad2, label: 'Play', to: '/game', color: '#7964F5', bg: '#F1EDFE' },
    { icon: History, label: 'History', to: '/history', color: '#20AD70', bg: '#E9F8F0' },
    { icon: Trophy, label: 'Ranks', to: '/leaderboard', color: '#F5A64B', bg: '#FEF4E8' },
    { icon: MessageCircle, label: 'Chat', to: '/chat', color: '#68A5EA', bg: '#EDF4FE' }
  ];

  const resultColor = round && round.result
    ? (round.result.color === 'red' ? '#F45D65' : round.result.color === 'green' ? '#20AD70' : '#C15BEA')
    : '#7964F5';

  return (
    <div className="px-[16px] pt-[20px] pb-[100px]">
      <div className="flex items-center justify-between mb-[18px]">
        <div className="min-w-0">
          <p className="text-[12px] text-[#8d7baf]">Welcome back 👋</p>
          <h2 className="text-[20px] font-extrabold text-[#2F2A45] mt-[2px] truncate">{username || 'Player'}</h2>
        </div>
        <div className="w-[44px] h-[44px] rounded-full bg-gradient-to-br from-[#7964F5] to-[#B99AF5] flex items-center justify-center text-white font-bold text-[17px] shadow-[0_6px_16px_rgba(121,100,245,0.3)]">
          {(username || 'P').charAt(0).toUpperCase()}
        </div>
      </div>

      <div className="bg-white rounded-[20px] p-[18px] shadow-[0_8px_30px_rgba(121,100,245,0.08)]">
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

      <div className="mt-[14px] h-[42px] rounded-full bg-[#F2EFFA] border border-[#E6E0F8] flex items-center gap-[8px] px-[12px]">
        <span className="w-[26px] h-[26px] rounded-full bg-[#7964F5] flex items-center justify-center shrink-0 text-[12px]">📢</span>
        <p className="flex-1 text-[11px] text-[#6B6480] truncate">Welcome to WinX! Play responsibly. 18+ only.</p>
        <button className="shrink-0 h-[28px] px-[12px] rounded-full bg-[#7964F5] text-white text-[11px] font-semibold">Detail</button>
      </div>

      <div className="grid grid-cols-4 gap-[10px] mt-[16px]">
        {quick.map(function (q) {
          const Icon = q.icon;
          return (
            <button
              key={q.to}
              onClick={function () { nav(q.to); }}
              className="bg-white rounded-[16px] py-[14px] px-[6px] flex flex-col items-center gap-[8px] shadow-sm active:scale-[0.97] transition"
            >
              <span className="w-[38px] h-[38px] rounded-full flex items-center justify-center" style={{ background: q.bg, color: q.color }}>
                <Icon size={19} />
              </span>
              <span className="text-[11px] font-semibold text-[#4A4460]">{q.label}</span>
            </button>
          );
        })}
      </div>

      <div className="mt-[16px] rounded-[18px] p-[18px] bg-gradient-to-r from-[#F5A64B] to-[#EF5555] text-white shadow-[0_8px_20px_rgba(239,85,85,0.25)] flex items-center gap-[14px]">
        <span className="w-[44px] h-[44px] rounded-full bg-white/20 flex items-center justify-center shrink-0">
          <Gift size={22} />
        </span>
        <div className="flex-1">
          <p className="text-[10px] font-semibold tracking-wider uppercase opacity-90">Daily Bonus</p>
          <h3 className="text-[15px] font-extrabold mt-[2px] leading-snug">Get 10% extra on deposit!</h3>
          <p className="text-[11px] opacity-90 mt-[2px]">Limited time offer</p>
        </div>
      </div>

      <h3 className="text-[15px] font-bold text-[#2F2A45] mt-[20px] mb-[10px]">Featured Game</h3>
      <button
        onClick={function () { nav('/game'); }}
        className="w-full bg-white rounded-[18px] p-[16px] shadow-sm text-left active:scale-[0.99] transition"
      >
        <div className="flex items-center gap-[12px]">
          <span className="w-[44px] h-[44px] rounded-[12px] bg-gradient-to-br from-[#7964F5] to-[#B99AF5] flex items-center justify-center text-white shrink-0">
            <Gamepad2 size={22} />
          </span>
          <div className="flex-1 min-w-0">
            <div className="text-[14px] font-bold text-[#2F2A45]">Color Prediction</div>
            <div className="text-[11px] text-[#8d7baf] mt-[2px]">Red · Green · Violet · Big · Small · 0-9</div>
          </div>
          <ChevronRight size={18} className="text-[#7964F5] shrink-0" />
        </div>
        {round && round.result ? (
          <div className="mt-[12px] p-[12px] bg-[#F7F5FE] rounded-[12px] flex items-center gap-[8px]">
            <span className="text-[10px] font-semibold text-[#8d7baf] uppercase tracking-wide">Last Result</span>
            <span className="text-[18px] font-extrabold ml-auto" style={{ color: resultColor }}>{round.result.number}</span>
            <span className="px-[10px] py-[3px] rounded-full text-[10px] font-bold text-white" style={{ background: resultColor }}>{String(round.result.color).toUpperCase()}</span>
            <span className="px-[10px] py-[3px] rounded-full text-[10px] font-bold text-white bg-[#68A5EA]">{String(round.result.size).toUpperCase()}</span>
          </div>
        ) : null}
      </button>
    </div>
  );
}
