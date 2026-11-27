import React, { useState, useEffect } from 'react';
import { request } from '../api.js';

import BackButton from '../components/BackButton.jsx';

export default function History() {
  const [bets, setBets] = useState([]);

  useEffect(function () {
    request('/api/user/history/bets').then(function (d) { if (d.success) setBets(d.bets); });
  }, []);

  const totalWagered = bets.reduce(function (s, b) { return s + parseFloat(b.amount); }, 0);
  const totalWon = bets.reduce(function (s, b) { return s + parseFloat(b.payout || 0); }, 0);
  const net = totalWon - totalWagered;

  return (
    <div className="px-[16px] pt-[20px] pb-[100px]">
      <div className="flex items-center gap-[12px] mb-[16px]">
        <BackButton />
        <h1 className="text-[20px] font-extrabold text-[#2F2A45]">Bet History</h1>
      </div>

      <div className="bg-white rounded-[18px] p-[18px] shadow-sm mb-[16px] grid grid-cols-3 gap-[8px]">
        <div>
          <p className="text-[11px] text-[#8d7baf]">Wagered</p>
          <p className="text-[15px] font-extrabold text-[#2F2A45] mt-[4px]">₹{totalWagered.toFixed(0)}</p>
        </div>
        <div>
          <p className="text-[11px] text-[#8d7baf]">Won</p>
          <p className="text-[15px] font-extrabold text-[#20AD70] mt-[4px]">₹{totalWon.toFixed(0)}</p>
        </div>
        <div>
          <p className="text-[11px] text-[#8d7baf]">Net P/L</p>
          <p className="text-[15px] font-extrabold mt-[4px]" style={{ color: net >= 0 ? '#20AD70' : '#F45D65' }}>
            {net >= 0 ? '+' : ''}₹{net.toFixed(0)}
          </p>
        </div>
      </div>

      {bets.length === 0 ? (
        <div className="bg-white rounded-[18px] p-[24px] text-center shadow-sm">
          <p className="text-[13px] text-[#8d7baf]">No bets yet. Start playing to see your history.</p>
        </div>
      ) : null}

      <div className="space-y-[10px]">
        {bets.map(function (b) {
          const col = b.selection === 'Red' ? '#F45D65' : b.selection === 'Green' ? '#20AD70' : b.selection === 'Violet' ? '#C15BEA' : '#68A5EA';
          const statusColor = b.status === 'won' ? '#20AD70' : b.status === 'lost' ? '#F45D65' : '#F5A64B';
          return (
            <div key={b.id} className="bg-white rounded-[16px] p-[14px] shadow-sm">
              <div className="flex justify-between items-center">
                <div className="flex items-center gap-[10px] min-w-0">
                  <span className="px-[12px] py-[5px] rounded-full text-[11px] font-bold text-white shrink-0" style={{ background: col }}>{b.selection}</span>
                  <div className="min-w-0">
                    <p className="text-[12px] font-semibold text-[#2F2A45]">Round #{b.round_id}</p>
                    <p className="text-[10px] text-[#8d7baf] mt-[2px]">{b.created_at ? new Date(b.created_at).toLocaleString() : ''}</p>
                  </div>
                </div>
                <div className="text-right shrink-0 ml-[10px]">
                  <p className="text-[13px] font-bold text-[#2F2A45]">₹{Number(b.amount).toFixed(2)}</p>
                  <p className="text-[11px] font-bold capitalize mt-[2px]" style={{ color: statusColor }}>
                    {b.status}{b.status === 'won' ? ' +₹' + Number(b.payout).toFixed(2) : ''}
                  </p>
                </div>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
