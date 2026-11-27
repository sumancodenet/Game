import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { AlertCircle, Eye, EyeOff, Gauge, ShieldCheck, Target } from 'lucide-react';
import { request, setAdminUser, setToken } from '../api.js';
import { Button, Field, Input } from '../components/ui/index.js';

var FEATURES = [
  { icon: Gauge, text: 'Live overview of users, balances and activity' },
  { icon: ShieldCheck, text: 'Review and process withdrawal requests' },
  { icon: Target, text: 'Force the next round result when needed' }
];

export default function Login() {
  var nav = useNavigate();
  var [username, setUsername] = useState('');
  var [password, setPassword] = useState('');
  var [showPassword, setShowPassword] = useState(false);
  var [error, setError] = useState('');
  var [loading, setLoading] = useState(false);

  function submit(event) {
    event.preventDefault();
    if (!username.trim() || !password) {
      setError('Enter your email/username and password.');
      return;
    }

    setLoading(true);
    setError('');

    request('/api/admin/auth/login', {
      method: 'POST',
      body: { username: username.trim(), password: password }
    })
      .then(function (data) {
        if (data.success) {
          setToken(data.token);
          setAdminUser(data.user);
          nav('/');
        } else {
          setError(data.message || 'Login failed. Please check your credentials.');
        }
      })
      .catch(function () {
        setError('Could not reach the server. Make sure the backend is running.');
      })
      .finally(function () {
        setLoading(false);
      });
  }

  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-canvas px-4 py-10">
      <div className="pointer-events-none absolute -left-32 -top-32 h-96 w-96 rounded-full bg-brand-200/40 blur-3xl" />
      <div className="pointer-events-none absolute -bottom-40 -right-24 h-96 w-96 rounded-full bg-sky-200/40 blur-3xl" />

      <div className="relative grid w-full max-w-[920px] overflow-hidden rounded-[28px] border border-line bg-white shadow-[0_24px_80px_-32px_rgba(79,70,229,0.35)] lg:grid-cols-[1.05fr_1fr]">
        <div className="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-brand-600 via-brand-700 to-[#312e81] p-10 text-white lg:flex">
          <div className="pointer-events-none absolute -right-16 -top-16 h-56 w-56 rounded-full bg-white/10 blur-2xl" />
          <div className="pointer-events-none absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-white/10 blur-2xl" />

          <div className="relative">
            <div className="flex items-center gap-3">
              <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-sm font-bold ring-1 ring-white/20">
                Z
              </div>
              <div>
                <p className="text-sm font-bold tracking-tight">Zenith</p>
                <p className="text-[10px] uppercase tracking-[0.18em] text-white/60">Admin console</p>
              </div>
            </div>

            <h2 className="mt-12 max-w-[280px] text-3xl font-bold leading-tight tracking-tight">
              Run your platform with clarity.
            </h2>
            <p className="mt-3 max-w-[300px] text-sm leading-relaxed text-white/70">
              Players, payouts and round outcomes — all in one clean control room.
            </p>

            <ul className="mt-8 space-y-4">
              {FEATURES.map(function (feature) {
                var Icon = feature.icon;
                return (
                  <li key={feature.text} className="flex items-start gap-3 text-sm text-white/80">
                    <span className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/10">
                      <Icon className="h-4 w-4" />
                    </span>
                    <span className="pt-1.5">{feature.text}</span>
                  </li>
                );
              })}
            </ul>
          </div>

          <p className="relative text-[11px] text-white/50">
            © 2026 Zenith Admin · Authorized access only
          </p>
        </div>

        <div className="p-7 sm:p-10">
          <div className="mb-8 flex items-center gap-3 lg:hidden">
            <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 text-sm font-bold text-white">
              Z
            </div>
            <div>
              <p className="text-sm font-bold tracking-tight text-ink">Zenith</p>
              <p className="text-[10px] font-semibold uppercase tracking-[0.16em] text-slate-400">
                Admin console
              </p>
            </div>
          </div>

          <h1 className="text-2xl font-bold tracking-tight text-ink">Welcome back</h1>
          <p className="mt-1 text-sm text-muted">Sign in to your admin account to continue.</p>

          <form onSubmit={submit} className="mt-7 space-y-4">
            <Field label="Email or username" htmlFor="username">
              <Input
                id="username"
                className="h-11"
                autoComplete="username"
                placeholder="admin"
                value={username}
                onChange={function (event) {
                  setUsername(event.target.value);
                }}
              />
            </Field>

            <Field label="Password" htmlFor="password">
              <div className="relative">
                <Input
                  id="password"
                  className="h-11 pr-10"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="current-password"
                  placeholder="Enter password"
                  value={password}
                  onChange={function (event) {
                    setPassword(event.target.value);
                  }}
                />
                <button
                  type="button"
                  onClick={function () {
                    setShowPassword(!showPassword);
                  }}
                  className="absolute right-2 top-1/2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                  aria-label={showPassword ? 'Hide password' : 'Show password'}
                >
                  {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                </button>
              </div>
            </Field>

            {error ? (
              <div className="flex items-start gap-2 rounded-xl border border-red-100 bg-red-50 px-3 py-2.5">
                <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-red-500" />
                <p className="text-xs font-medium leading-relaxed text-red-700">{error}</p>
              </div>
            ) : null}

            <Button type="submit" size="lg" className="w-full" loading={loading}>
              {loading ? 'Signing in...' : 'Sign in'}
            </Button>
          </form>

          <p className="mt-6 text-center text-[11px] text-slate-400">
            Protected area · Zenith Admin Console
          </p>
        </div>
      </div>
    </div>
  );
}
