import React from 'react';
import { useNavigate } from 'react-router-dom';
import { ChevronLeft } from 'lucide-react';

export default function BackButton(props) {
  const nav = useNavigate();

  function goBack() {
    const idx = window.history.state && typeof window.history.state.idx === 'number' ? window.history.state.idx : 0;
    if (idx > 0) nav(-1);
    else nav(props.to || '/');
  }

  const base = 'w-[38px] h-[38px] rounded-full flex items-center justify-center active:scale-[0.94] transition shrink-0';
  const styles = props.inverse
    ? 'bg-white/20 text-white border border-white/30'
    : 'bg-white border border-[#ECE6FA] shadow-sm text-[#2F2A45]';

  return (
    <button
      onClick={goBack}
      aria-label="Go back"
      className={base + ' ' + styles + (props.className ? ' ' + props.className : '')}
    >
      <ChevronLeft size={20} />
    </button>
  );
}
