import React, { useState, useEffect, useRef } from 'react';
import { request } from '../api.js';
import { connect } from '../socket.js';
import { Send } from 'lucide-react';

import BackButton from '../components/BackButton.jsx';

export default function Chat() {
  const [msgs, setMsgs] = useState([]);
  const [text, setText] = useState('');
  const bottomRef = useRef(null);
  const me = (JSON.parse(localStorage.getItem('user') || '{}').username || '').toLowerCase();

  function load() {
    request('/api/user/chat/messages').then(function (d) { if (d.success) setMsgs(d.messages); });
  }

  useEffect(function () {
    load();
    var s = connect();
    function onChat() { load(); }
    s.on('chat:new', onChat);
    return function () { s.off('chat:new', onChat); };
  }, []);

  useEffect(function () {
    if (bottomRef.current) bottomRef.current.scrollIntoView({ behavior: 'smooth' });
  }, [msgs]);

  function send(e) {
    e.preventDefault();
    if (!text.trim()) return;
    request('/api/user/chat/send', { method: 'POST', body: { message: text } }).then(function () { setText(''); load(); });
  }

  return (
    <div className="min-h-screen flex flex-col px-[16px] pt-[20px] pb-[100px]">
      <div className="flex items-center gap-[12px]">
        <BackButton />
        <div>
          <h1 className="text-[20px] font-extrabold text-[#2F2A45]">Live Chat</h1>
          <p className="text-[12px] text-[#8d7baf] mt-[4px]">Chat with other players</p>
        </div>
      </div>

      <div className="flex-1 mt-[16px] space-y-[8px]">
        {msgs.length === 0 ? <p className="text-center text-[12px] text-[#8d7baf] py-[20px]">No messages yet. Say hello!</p> : null}
        {msgs.map(function (m) {
          const own = (m.username || '').toLowerCase() === me;
          return (
            <div key={m.id} className={'flex ' + (own ? 'justify-end' : 'justify-start')}>
              <div className={'max-w-[80%] rounded-[14px] px-[14px] py-[10px] shadow-sm ' + (own ? 'bg-[#7964F5] text-white' : 'bg-white text-[#2F2A45]')}>
                <p className={'text-[10px] font-bold mb-[3px] ' + (own ? 'text-white/70' : 'text-[#7964F5]')}>{own ? 'You' : m.username}</p>
                <p className="text-[13px] leading-relaxed break-words">{m.message}</p>
              </div>
            </div>
          );
        })}
        <div ref={bottomRef} />
      </div>

      <form onSubmit={send} className="sticky bottom-[84px] mt-[12px] flex gap-[8px] bg-[#F4F2FC] pt-[8px] pb-[4px]">
        <input
          className="flex-1 h-[48px] rounded-full bg-white border border-[#E6E0F8] px-[18px] text-[14px] text-[#2F2A45] placeholder:text-[#B0A8C4] outline-none focus:border-[#7964F5] transition"
          value={text}
          onChange={function (e) { setText(e.target.value); }}
          placeholder="Type a message..."
        />
        <button type="submit" className="w-[48px] h-[48px] rounded-full bg-gradient-to-r from-[#7964F5] to-[#6954E8] flex items-center justify-center text-white shadow-[0_6px_16px_rgba(121,100,245,0.3)] active:scale-[0.94] transition shrink-0">
          <Send size={20} />
        </button>
      </form>
    </div>
  );
}
