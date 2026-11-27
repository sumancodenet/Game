import React, { useState, useEffect } from 'react';
import { request } from '../api.js';
import { Trophy } from 'lucide-react';

import BackButton from '../components/BackButton.jsx';

export default function Leaderboard() {
  const [list, setList] = useState([]);

  useEffect(function () {
    request('/api/user/history/leaderboard').then(function (d) { if (d.success) setList(d.leaderboard); });
  }, []);

  const rankStyle = ['#F5A64B', '#9AA3B2', '#C98A5B'];

  return (
    <div className="px-[16px] pt-[20px] pb-[100px]">
      <div className="flex items-center gap-[10px] mb-[4px]">
        <BackButton />
        <span className="w-[38px] h-[38px] rounded-full bg-[#FEF4E8] text-[#F5A64B] flex items-center justify-center"><Trophy size={20} /></span>
        <div>
          <h1 className="text-[20px] font-extrabold text-[#2F2A45]">Leaderboard</h1>
          <p className="text-[12px] text-[#8d7baf]">Top players by balance</p>
        </div>
      </div>

      <div className="mt-[16px] space-y-[10px]">
        {list.length === 0 ? <p className="text-center text-[12px] text-[#8d7baf] py-[20px]">No players yet</p> : null}
        {list.map(function (u, i) {
          return (
            <div key={i} className="bg-white rounded-[16px] p-[14px] shadow-sm flex justify-between items-center">
              <div className="flex items-center gap-[12px] min-w-0">
                <span
                  className="w-[34px] h-[34px] rounded-full flex items-center justify-center text-[13px] font-extrabold text-white shrink-0"
                  style={{ background: i < 3 ? rankStyle[i] : '#C9C1DD' }}
                >
                  {i + 1}
                </span>
                <span className="text-[14px] font-semibold text-[#2F2A45] truncate">{u.username}</span>
              </div>
              <span className="text-[14px] font-bold text-[#7964F5] shrink-0 ml-[12px]">₹{Number(u.balance).toFixed(2)}</span>
            </div>
          );
        })}
      </div>
    </div>
  );
}
