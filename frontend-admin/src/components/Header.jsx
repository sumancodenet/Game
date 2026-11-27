import React, { useEffect, useState } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router-dom';
import { Bell, Menu, Search } from 'lucide-react';
import { getAdminUser, request } from '../api.js';
import { initials } from '../lib/format.js';

var TITLES = {
  '/': 'Dashboard',
  '/users': 'Users',
  '/transactions': 'Transactions',
  '/withdrawals': 'Withdrawals',
  '/payments': 'Payments',
  '/result-control': 'Result Control',
  '/settings': 'Settings'
};

export default function Header({ onMenuClick }) {
  var nav = useNavigate();
  var location = useLocation();
  var admin = getAdminUser();
  var [query, setQuery] = useState('');
  var [pending, setPending] = useState(0);
  var title = TITLES[location.pathname] || 'Dashboard';

  useEffect(function () {
    var alive = true;

    function load() {
      request('/api/admin/withdrawals')
        .then(function (data) {
          if (!alive || !data || !data.success) return;
          setPending(
            (data.withdrawals || []).filter(function (item) {
              return item.status === 'pending';
            }).length
          );
        })
        .catch(function () {});
    }

    load();
    window.addEventListener('zenith:refresh-pending', load);
    var timer = window.setInterval(load, 60000);

    return function () {
      alive = false;
      window.removeEventListener('zenith:refresh-pending', load);
      window.clearInterval(timer);
    };
  }, []);

  function submit(event) {
    event.preventDefault();
    var value = query.trim();
    if (!value) return;
    nav('/users?q=' + encodeURIComponent(value));
  }

  return (
    <header className="sticky top-0 z-30 border-b border-line bg-white/80 backdrop-blur">
      <div className="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button
          type="button"
          onClick={onMenuClick}
          className="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 lg:hidden"
          aria-label="Open navigation"
        >
          <Menu className="h-5 w-5" />
        </button>

        <div className="hidden min-w-0 sm:block">
          <p className="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
            Zenith Admin
          </p>
          <p className="truncate text-sm font-semibold text-ink">{title}</p>
        </div>

        <div className="flex flex-1 items-center justify-end gap-2">
          <form onSubmit={submit} className="hidden w-full max-w-xs md:block">
            <div className="relative">
              <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
              <input
                value={query}
                onChange={function (event) {
                  setQuery(event.target.value);
                }}
                placeholder="Search users..."
                className="h-9 w-full rounded-full border border-line bg-slate-50 pl-9 pr-3 text-sm text-ink outline-none transition placeholder:text-slate-400 focus:border-brand-300 focus:bg-white focus:ring-4 focus:ring-brand-100"
              />
            </div>
          </form>

          <button
            type="button"
            onClick={function () {
              nav('/users');
            }}
            className="rounded-full p-2 text-slate-500 transition hover:bg-slate-100 md:hidden"
            aria-label="Search users"
          >
            <Search className="h-[18px] w-[18px]" />
          </button>

          <button
            type="button"
            onClick={function () {
              nav('/withdrawals');
            }}
            className="relative rounded-full p-2 text-slate-500 transition hover:bg-slate-100"
            aria-label="Pending withdrawals"
          >
            <Bell className="h-[18px] w-[18px]" />
            {pending > 0 ? (
              <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white ring-2 ring-white">
                {pending > 9 ? '9+' : pending}
              </span>
            ) : null}
          </button>

          <NavLink
            to="/settings"
            className="ml-1 flex items-center gap-2 rounded-full border border-line bg-white py-1 pl-1 pr-3 transition hover:bg-slate-50"
          >
            <span className="flex h-7 w-7 items-center justify-center rounded-full bg-brand-600 text-[11px] font-bold text-white">
              {initials(admin && admin.username ? admin.username : 'Admin')}
            </span>
            <span className="hidden text-left sm:block">
              <span className="block text-xs font-semibold leading-tight text-ink">
                {admin && admin.username ? admin.username : 'Admin'}
              </span>
              <span className="block text-[10px] leading-tight text-slate-400">Administrator</span>
            </span>
          </NavLink>
        </div>
      </div>
    </header>
  );
}
