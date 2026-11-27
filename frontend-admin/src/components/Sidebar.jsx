import React from 'react';
import { NavLink, useNavigate } from 'react-router-dom';
import {
  ArrowLeftRight,
  Banknote,
  CreditCard,
  LayoutDashboard,
  LogOut,
  Settings,
  Target,
  Users,
  X
} from 'lucide-react';
import { clearToken, getAdminUser } from '../api.js';
import { initials } from '../lib/format.js';

var NAV = [
  {
    label: 'Overview',
    items: [{ to: '/', label: 'Dashboard', icon: LayoutDashboard, end: true }]
  },
  {
    label: 'Management',
    items: [
      { to: '/users', label: 'Users', icon: Users },
      { to: '/transactions', label: 'Transactions', icon: ArrowLeftRight },
      { to: '/withdrawals', label: 'Withdrawals', icon: Banknote },
      { to: '/payments', label: 'Payments', icon: CreditCard }
    ]
  },
  {
    label: 'Control',
    items: [
      { to: '/result-control', label: 'Result Control', icon: Target },
      { to: '/settings', label: 'Settings', icon: Settings }
    ]
  }
];

export default function Sidebar({ open, onClose }) {
  var nav = useNavigate();
  var admin = getAdminUser();

  function logout() {
    clearToken();
    nav('/login');
  }

  return (
    <>
      {open ? (
        <div
          className="fixed inset-0 z-40 bg-slate-900/30 backdrop-blur-[2px] lg:hidden"
          onClick={onClose}
          aria-hidden="true"
        />
      ) : null}

      <aside
        className={[
          'fixed inset-y-0 left-0 z-50 flex w-[264px] flex-col border-r border-line bg-white transition-transform duration-200 lg:translate-x-0',
          open ? 'translate-x-0' : '-translate-x-full'
        ].join(' ')}
      >
        <div className="flex h-16 items-center gap-3 border-b border-line px-5">
          <div className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-extrabold text-white shadow-sm shadow-brand-600/30">
            Z
          </div>
          <div className="min-w-0">
            <p className="text-sm font-bold tracking-tight text-ink">Zenith</p>
            <p className="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">
              Admin console
            </p>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="ml-auto rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600 lg:hidden"
            aria-label="Close navigation"
          >
            <X className="h-4 w-4" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto px-3 py-4">
          {NAV.map(function (section) {
            return (
              <div key={section.label} className="mb-5 last:mb-0">
                <p className="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">
                  {section.label}
                </p>
                <div className="space-y-1">
                  {section.items.map(function (item) {
                    var Icon = item.icon;
                    return (
                      <NavLink
                        key={item.to}
                        to={item.to}
                        end={item.end}
                        onClick={onClose}
                        className={function (state) {
                          return [
                            'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            state.isActive
                              ? 'bg-brand-50 text-brand-700'
                              : 'text-slate-600 hover:bg-slate-50 hover:text-ink'
                          ].join(' ');
                        }}
                      >
                        {function (state) {
                          return (
                            <>
                              <Icon
                                className={[
                                  'h-[18px] w-[18px] shrink-0 transition',
                                  state.isActive
                                    ? 'text-brand-600'
                                    : 'text-slate-400 group-hover:text-slate-600'
                                ].join(' ')}
                              />
                              <span className="flex-1">{item.label}</span>
                              {state.isActive ? (
                                <span className="h-1.5 w-1.5 rounded-full bg-brand-500" />
                              ) : null}
                            </>
                          );
                        }}
                      </NavLink>
                    );
                  })}
                </div>
              </div>
            );
          })}
        </div>

        <div className="border-t border-line p-3">
          <div className="flex items-center gap-3 rounded-xl bg-slate-50 p-2.5">
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-[11px] font-bold text-white">
              {initials(admin && admin.username ? admin.username : 'Admin')}
            </span>
            <div className="min-w-0 flex-1">
              <p className="truncate text-xs font-semibold text-ink">
                {admin && admin.username ? admin.username : 'Admin'}
              </p>
              <p className="text-[10px] text-slate-400">Administrator</p>
            </div>
            <button
              type="button"
              onClick={logout}
              title="Sign out"
              aria-label="Sign out"
              className="rounded-lg p-2 text-slate-400 transition hover:bg-white hover:text-red-600"
            >
              <LogOut className="h-4 w-4" />
            </button>
          </div>
        </div>
      </aside>
    </>
  );
}
