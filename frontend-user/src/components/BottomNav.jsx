import React from 'react';
import { NavLink } from 'react-router-dom';
import { Home, Gamepad2, History, User } from 'lucide-react';

const items = [
  { to: '/', icon: Home, label: 'Home' },
  { to: '/game', icon: Gamepad2, label: 'Play' },
  { to: '/history', icon: History, label: 'History' },
  { to: '/wallet', icon: User, label: 'Profile' }
];

export default function BottomNav() {
  return (
    <nav className="fixed bottom-0 left-1/2 -translate-x-1/2 w-full max-w-[400px] bg-white border-t border-[#ECE6FA] z-50">
      <div className="flex justify-around items-center px-[8px] pt-[8px] pb-[calc(8px+env(safe-area-inset-bottom))]">
        {items.map(function (it) {
          const Icon = it.icon;
          return (
            <NavLink
              key={it.to}
              to={it.to}
              end={it.to === '/'}
              className={function (p) {
                return 'flex flex-col items-center justify-center gap-[4px] min-w-[58px] px-[10px] py-[6px] rounded-[12px] transition-colors ' +
                  (p.isActive ? 'text-[#7964F5] bg-[#F1EDFE]' : 'text-[#9A93B0]');
              }}
            >
              <Icon size={22} strokeWidth={2} />
              <span className="text-[11px] font-semibold leading-none">{it.label}</span>
            </NavLink>
          );
        })}
      </div>
    </nav>
  );
}
