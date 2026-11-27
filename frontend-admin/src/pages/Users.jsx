import React, { useEffect, useMemo, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import { Ban, Minus, Plus, UserCheck, Users as UsersIcon, Wallet } from 'lucide-react';
import { request } from '../api.js';
import {
  Badge,
  Button,
  Card,
  CardHeader,
  ConfirmDialog,
  EmptyState,
  Field,
  Input,
  Modal,
  PageHeader,
  SearchInput,
  Select,
  Skeleton,
  StatCard,
  tableCellClass,
  tableHeadClass,
  useToast
} from '../components/ui/index.js';
import { formatDate, inr, initials } from '../lib/format.js';
import { statusTone, titleCase } from '../lib/status.js';

function AdjustBalanceModal({ user, open, onClose, onSaved }) {
  var toast = useToast();
  var [mode, setMode] = useState('credit');
  var [amount, setAmount] = useState('');
  var [error, setError] = useState('');
  var [saving, setSaving] = useState(false);

  useEffect(
    function () {
      if (open) {
        setMode('credit');
        setAmount('');
        setError('');
      }
    },
    [open, user]
  );

  if (!user) return null;

  var currentBalance = Number(user.balance) || 0;
  var parsedAmount = Number(amount) || 0;
  var nextBalance = mode === 'credit' ? currentBalance + parsedAmount : Math.max(0, currentBalance - parsedAmount);

  function submit(event) {
    event.preventDefault();
    if (!parsedAmount || parsedAmount <= 0) {
      setError('Enter an amount greater than 0.');
      return;
    }
    if (mode === 'debit' && parsedAmount > currentBalance) {
      setError('Debit amount cannot exceed the current balance.');
      return;
    }

    setSaving(true);
    setError('');

    request('/api/admin/users/' + user.id + '/balance', {
      method: 'PUT',
      body: { amount: parsedAmount, mode: mode }
    })
      .then(function (data) {
        if (data.success) {
          toast.success(
            (mode === 'credit' ? 'Credited ' : 'Debited ') +
              inr(parsedAmount) +
              (mode === 'credit' ? ' to ' : ' from ') +
              user.username
          );
          onSaved();
          onClose();
        } else {
          setError(data.message || 'Adjustment failed.');
        }
      })
      .catch(function () {
        setError('Could not reach the server.');
      })
      .finally(function () {
        setSaving(false);
      });
  }

  return (
    <Modal
      open={open}
      onClose={onClose}
      title="Adjust balance"
      description={user.username + ' · Current balance ' + inr(currentBalance)}
    >
      <form onSubmit={submit} className="space-y-4">
        <div className="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
          <button
            type="button"
            onClick={function () {
              setMode('credit');
              setError('');
            }}
            className={[
              'flex h-9 items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition',
              mode === 'credit' ? 'bg-white text-emerald-600 shadow-sm' : 'text-slate-500 hover:text-ink'
            ].join(' ')}
          >
            <Plus className="h-3.5 w-3.5" />
            Credit
          </button>
          <button
            type="button"
            onClick={function () {
              setMode('debit');
              setError('');
            }}
            className={[
              'flex h-9 items-center justify-center gap-1.5 rounded-lg text-xs font-semibold transition',
              mode === 'debit' ? 'bg-white text-red-600 shadow-sm' : 'text-slate-500 hover:text-ink'
            ].join(' ')}
          >
            <Minus className="h-3.5 w-3.5" />
            Debit
          </button>
        </div>

        <Field label="Amount" hint="Enter a positive amount." error={error}>
          <div className="relative">
            <span className="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-slate-400">₹</span>
            <Input
              className="pl-7"
              type="number"
              min="0"
              step="0.01"
              placeholder="0.00"
              value={amount}
              onChange={function (event) {
                setAmount(event.target.value);
                setError('');
              }}
              autoFocus
            />
          </div>
        </Field>

        <div className="rounded-xl border border-line bg-slate-50 px-4 py-3">
          <div className="flex items-center justify-between text-xs">
            <span className="text-muted">Current balance</span>
            <span className="font-semibold text-ink">{inr(currentBalance)}</span>
          </div>
          <div className="mt-1.5 flex items-center justify-between text-xs">
            <span className="text-muted">After adjustment</span>
            <span className={['font-semibold', mode === 'credit' ? 'text-emerald-600' : 'text-red-600'].join(' ')}>
              {inr(nextBalance)}
            </span>
          </div>
        </div>

        <div className="flex justify-end gap-2 pt-1">
          <Button variant="secondary" size="sm" onClick={onClose} disabled={saving}>
            Cancel
          </Button>
          <Button
            type="submit"
            variant={mode === 'debit' ? 'danger' : 'success'}
            size="sm"
            loading={saving}
          >
            Apply {mode === 'credit' ? 'credit' : 'debit'}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function UsersTableSkeleton() {
  return (
    <div className="space-y-4 p-5">
      {[0, 1, 2, 3, 4].map(function (index) {
        return (
          <div key={index} className="flex items-center gap-3">
            <Skeleton className="h-9 w-9 rounded-full" />
            <div className="flex-1 space-y-1.5">
              <Skeleton className="h-3 w-40" />
              <Skeleton className="h-2.5 w-56" />
            </div>
            <Skeleton className="h-3 w-16" />
            <Skeleton className="h-3 w-20" />
          </div>
        );
      })}
    </div>
  );
}

export default function Users() {
  var toast = useToast();
  var [searchParams] = useSearchParams();
  var [users, setUsers] = useState([]);
  var [loading, setLoading] = useState(true);
  var [search, setSearch] = useState(searchParams.get('q') || '');
  var [status, setStatus] = useState('all');
  var [adjustUser, setAdjustUser] = useState(null);
  var [blockUser, setBlockUser] = useState(null);
  var [saving, setSaving] = useState(false);

  useEffect(
    function () {
      setSearch(searchParams.get('q') || '');
    },
    [searchParams]
  );

  function load(silent) {
    if (!silent) setLoading(true);
    request('/api/admin/users')
      .then(function (data) {
        if (data.success) {
          setUsers(data.users || []);
        } else if (!silent) {
          toast.error(data.message || 'Failed to load users.');
        }
      })
      .catch(function () {
        if (!silent) toast.error('Could not load users.');
      })
      .finally(function () {
        if (!silent) setLoading(false);
      });
  }

  useEffect(function () {
    load();
  }, []);

  var activeCount = users.filter(function (user) {
    return user.status === 'active';
  }).length;
  var blockedCount = users.length - activeCount;
  var totalBalance = users.reduce(function (sum, user) {
    return sum + (Number(user.balance) || 0);
  }, 0);

  var filtered = useMemo(
    function () {
      var query = search.trim().toLowerCase();
      return users.filter(function (user) {
        var matchesSearch =
          !query ||
          [user.username, user.email, user.id].join(' ').toLowerCase().indexOf(query) !== -1;
        var matchesStatus = status === 'all' || user.status === status;
        return matchesSearch && matchesStatus;
      });
    },
    [users, search, status]
  );

  function confirmToggle() {
    if (!blockUser) return;
    var nextStatus = blockUser.status === 'active' ? 'blocked' : 'active';

    setSaving(true);
    request('/api/admin/users/' + blockUser.id + '/status', {
      method: 'PUT',
      body: { status: nextStatus }
    })
      .then(function (data) {
        if (data.success) {
          toast.success(
            blockUser.username + ' has been ' + (nextStatus === 'blocked' ? 'blocked.' : 'unblocked.')
          );
          setBlockUser(null);
          load(true);
        } else {
          toast.error(data.message || 'Could not update user status.');
        }
      })
      .catch(function () {
        toast.error('Could not reach the server.');
      })
      .finally(function () {
        setSaving(false);
      });
  }

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Management"
        title="Users"
        description="Manage players, balances and account access."
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard label="Total users" value={users.length} hint="All registered accounts" icon={UsersIcon} tone="brand" />
        <StatCard label="Active" value={activeCount} hint="Can sign in and play" icon={UserCheck} tone="success" />
        <StatCard label="Blocked" value={blockedCount} hint="Access currently restricted" icon={Ban} tone="danger" />
        <StatCard label="Wallet balance" value={inr(totalBalance)} hint="Combined player balance" icon={Wallet} tone="info" />
      </div>

      <Card className="overflow-hidden">
        <CardHeader
          title="All users"
          description={filtered.length + ' of ' + users.length + ' accounts'}
        />

        <div className="flex flex-col gap-3 border-b border-line px-5 py-3 sm:flex-row sm:items-center">
          <SearchInput
            value={search}
            onChange={setSearch}
            placeholder="Search by username, email or ID..."
            className="flex-1 sm:max-w-xs"
          />
          <Select
            value={status}
            onChange={function (event) {
              setStatus(event.target.value);
            }}
            className="sm:w-40"
          >
            <option value="all">All statuses</option>
            <option value="active">Active</option>
            <option value="blocked">Blocked</option>
          </Select>
        </div>

        {loading ? (
          <UsersTableSkeleton />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon={UsersIcon}
            title="No users found"
            description={
              search || status !== 'all'
                ? 'Try a different search or clear the filters.'
                : 'Registered players will appear here.'
            }
            action={
              search || status !== 'all' ? (
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={function () {
                    setSearch('');
                    setStatus('all');
                  }}
                >
                  Clear filters
                </Button>
              ) : null
            }
          />
        ) : (
          <>
            <div className="hidden overflow-x-auto md:block">
              <table className="w-full min-w-[860px] text-left">
                <thead>
                  <tr className="border-b border-line bg-slate-50/70">
                    <th className={tableHeadClass}>User</th>
                    <th className={tableHeadClass}>Balance</th>
                    <th className={tableHeadClass}>KYC</th>
                    <th className={tableHeadClass}>Status</th>
                    <th className={tableHeadClass}>Joined</th>
                    <th className={[tableHeadClass, 'text-right'].join(' ')}>Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {filtered.map(function (user) {
                    return (
                      <tr key={user.id} className="transition hover:bg-slate-50/60">
                        <td className={tableCellClass}>
                          <div className="flex items-center gap-3">
                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-700">
                              {initials(user.username)}
                            </span>
                            <div className="min-w-0">
                              <p className="truncate text-sm font-semibold text-ink">{user.username}</p>
                              <p className="truncate text-xs text-slate-400">{user.email}</p>
                            </div>
                          </div>
                        </td>
                        <td className={tableCellClass}>
                          <span className="font-semibold text-ink">{inr(user.balance)}</span>
                        </td>
                        <td className={tableCellClass}>
                          <Badge tone={statusTone(user.kyc_status)}>{titleCase(user.kyc_status || 'none')}</Badge>
                        </td>
                        <td className={tableCellClass}>
                          <Badge tone={statusTone(user.status)} dot>
                            {titleCase(user.status)}
                          </Badge>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-xs text-slate-500">{formatDate(user.created_at)}</span>
                        </td>
                        <td className={[tableCellClass, 'text-right'].join(' ')}>
                          <div className="flex justify-end gap-2">
                            <Button variant="secondary" size="xs" onClick={function () { setAdjustUser(user); }}>
                              Adjust
                            </Button>
                            <Button
                              variant={user.status === 'active' ? 'dangerSubtle' : 'successSubtle'}
                              size="xs"
                              onClick={function () { setBlockUser(user); }}
                            >
                              {user.status === 'active' ? 'Block' : 'Unblock'}
                            </Button>
                          </div>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="divide-y divide-line md:hidden">
              {filtered.map(function (user) {
                return (
                  <div key={user.id} className="p-4">
                    <div className="flex items-start gap-3">
                      <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700">
                        {initials(user.username)}
                      </span>
                      <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-semibold text-ink">{user.username}</p>
                        <p className="truncate text-xs text-slate-400">{user.email}</p>
                      </div>
                      <Badge tone={statusTone(user.status)} dot>
                        {titleCase(user.status)}
                      </Badge>
                    </div>

                    <div className="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-3 text-xs">
                      <div>
                        <p className="text-slate-400">Balance</p>
                        <p className="mt-0.5 font-semibold text-ink">{inr(user.balance)}</p>
                      </div>
                      <div>
                        <p className="text-slate-400">KYC</p>
                        <p className="mt-0.5 font-medium text-ink">{titleCase(user.kyc_status || 'none')}</p>
                      </div>
                      <div>
                        <p className="text-slate-400">Joined</p>
                        <p className="mt-0.5 font-medium text-ink">{formatDate(user.created_at)}</p>
                      </div>
                      <div>
                        <p className="text-slate-400">User ID</p>
                        <p className="mt-0.5 font-medium text-ink">#{user.id}</p>
                      </div>
                    </div>

                    <div className="mt-3 flex gap-2">
                      <Button variant="secondary" size="sm" className="flex-1" onClick={function () { setAdjustUser(user); }}>
                        Adjust balance
                      </Button>
                      <Button
                        variant={user.status === 'active' ? 'dangerSubtle' : 'successSubtle'}
                        size="sm"
                        className="flex-1"
                        onClick={function () { setBlockUser(user); }}
                      >
                        {user.status === 'active' ? 'Block' : 'Unblock'}
                      </Button>
                    </div>
                  </div>
                );
              })}
            </div>
          </>
        )}
      </Card>

      <AdjustBalanceModal
        user={adjustUser}
        open={!!adjustUser}
        onClose={function () { setAdjustUser(null); }}
        onSaved={function () { load(true); }}
      />

      <ConfirmDialog
        open={!!blockUser}
        onClose={function () {
          if (!saving) setBlockUser(null);
        }}
        onConfirm={confirmToggle}
        title={blockUser && blockUser.status === 'active' ? 'Block user?' : 'Unblock user?'}
        message={
          blockUser
            ? blockUser.status === 'active'
              ? blockUser.username + ' will not be able to sign in or place bets until unblocked.'
              : blockUser.username + ' will be able to sign in and place bets again.'
            : ''
        }
        confirmLabel={blockUser && blockUser.status === 'active' ? 'Block user' : 'Unblock user'}
        tone={blockUser && blockUser.status === 'active' ? 'danger' : 'success'}
        loading={saving}
      />
    </div>
  );
}
