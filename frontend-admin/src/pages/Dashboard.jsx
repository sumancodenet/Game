import React, { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  Banknote,
  CheckCircle2,
  Clock3,
  CreditCard,
  Target,
  Users as UsersIcon,
  Wallet
} from 'lucide-react';
import { request } from '../api.js';
import {
  Badge,
  Card,
  CardHeader,
  EmptyState,
  LinkButton,
  PageHeader,
  Skeleton,
  StatCard
} from '../components/ui/index.js';
import { compactInr, formatNumber, inr, initials, timeAgo } from '../lib/format.js';
import { statusTone, titleCase } from '../lib/status.js';

var CREDIT_TYPES = ['deposit', 'win', 'refund', 'bonus'];
var TICKS = [0, 0.25, 0.5, 0.75, 1];

function isCredit(type) {
  return CREDIT_TYPES.indexOf(type) !== -1;
}

function lastSevenDays(transactions) {
  var days = [];
  var now = new Date();

  for (var i = 6; i >= 0; i--) {
    var day = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i);
    var next = new Date(day.getFullYear(), day.getMonth(), day.getDate() + 1);
    var deposits = 0;
    var withdrawals = 0;

    transactions.forEach(function (transaction) {
      var at = new Date(transaction.created_at);
      if (at >= day && at < next) {
        var amount = Number(transaction.amount) || 0;
        if (transaction.type === 'deposit') deposits += amount;
        if (transaction.type === 'withdraw') withdrawals += amount;
      }
    });

    days.push({
      label: day.toLocaleDateString('en-IN', { weekday: 'short' }),
      deposits: deposits,
      withdrawals: withdrawals
    });
  }

  return days;
}

function ActivityChart({ data }) {
  var width = 640;
  var height = 240;
  var pad = { top: 20, right: 12, bottom: 34, left: 46 };
  var innerW = width - pad.left - pad.right;
  var innerH = height - pad.top - pad.bottom;
  var max = Math.max(
    1,
    ...data.map(function (day) {
      return Math.max(day.deposits, day.withdrawals);
    })
  );
  var groupW = innerW / data.length;
  var barW = Math.min(14, groupW / 3.2);

  function y(value) {
    return pad.top + innerH - (value / max) * innerH;
  }

  return (
    <svg
      viewBox={'0 0 ' + width + ' ' + height}
      className="w-full"
      role="img"
      aria-label="Deposits and withdrawals for the last seven days"
    >
      {TICKS.map(function (tick, index) {
        var lineY = pad.top + innerH - tick * innerH;
        return (
          <g key={index}>
            <line
              x1={pad.left}
              x2={width - pad.right}
              y1={lineY}
              y2={lineY}
              stroke="#eef1f6"
              strokeDasharray={tick === 0 || tick === 1 ? '0' : '4 4'}
            />
            <text x={pad.left - 10} y={lineY + 4} textAnchor="end" fontSize="10" fill="#94a3b8">
              {compactInr(max * tick)}
            </text>
          </g>
        );
      })}

      {data.map(function (day, index) {
        var centerX = pad.left + groupW * index + groupW / 2;
        var depositHeight = (day.deposits / max) * innerH;
        var withdrawalHeight = (day.withdrawals / max) * innerH;

        return (
          <g key={index}>
            <rect
              x={centerX - barW - 2}
              y={y(day.deposits)}
              width={barW}
              height={Math.max(0, depositHeight)}
              rx={3}
              fill="#10b981"
            >
              <title>{'Deposits: ' + inr(day.deposits)}</title>
            </rect>
            <rect
              x={centerX + 2}
              y={y(day.withdrawals)}
              width={barW}
              height={Math.max(0, withdrawalHeight)}
              rx={3}
              fill="#f43f5e"
            >
              <title>{'Withdrawals: ' + inr(day.withdrawals)}</title>
            </rect>
            <text x={centerX} y={height - 12} textAnchor="middle" fontSize="10" fill="#94a3b8">
              {day.label}
            </text>
          </g>
        );
      })}
    </svg>
  );
}

function UserDonut({ active, blocked }) {
  var total = active + blocked;
  var activePercent = total > 0 ? (active / total) * 100 : 0;
  var blockedPercent = total > 0 ? (blocked / total) * 100 : 0;

  return (
    <div className="relative h-40 w-40">
      <svg viewBox="0 0 42 42" className="h-full w-full -rotate-90">
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#f1f5f9" strokeWidth="5" />
        {activePercent > 0 ? (
          <circle
            cx="21"
            cy="21"
            r="15.9155"
            fill="none"
            stroke="#10b981"
            strokeWidth="5"
            strokeDasharray={activePercent + ' ' + (100 - activePercent)}
            strokeLinecap="round"
          />
        ) : null}
        {blockedPercent > 0 ? (
          <circle
            cx="21"
            cy="21"
            r="15.9155"
            fill="none"
            stroke="#f43f5e"
            strokeWidth="5"
            strokeDasharray={blockedPercent + ' ' + (100 - blockedPercent)}
            strokeDashoffset={-activePercent}
            strokeLinecap="round"
          />
        ) : null}
      </svg>
      <div className="absolute inset-0 flex flex-col items-center justify-center">
        <span className="text-2xl font-bold text-ink">{total}</span>
        <span className="text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">Users</span>
      </div>
    </div>
  );
}

function DashboardSkeleton() {
  return (
    <div className="space-y-6">
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {[0, 1, 2, 3].map(function (index) {
          return (
            <Card key={index} className="p-5">
              <Skeleton className="h-3 w-24" />
              <Skeleton className="mt-3 h-7 w-32" />
              <Skeleton className="mt-2 h-3 w-40" />
            </Card>
          );
        })}
      </div>

      <div className="grid gap-4 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <div className="border-b border-line px-5 py-4">
            <Skeleton className="h-4 w-32" />
            <Skeleton className="mt-2 h-3 w-48" />
          </div>
          <div className="p-5">
            <Skeleton className="h-56 w-full" />
          </div>
        </Card>
        <Card>
          <div className="border-b border-line px-5 py-4">
            <Skeleton className="h-4 w-24" />
            <Skeleton className="mt-2 h-3 w-36" />
          </div>
          <div className="flex flex-col items-center gap-4 p-5">
            <Skeleton className="h-40 w-40 rounded-full" />
            <Skeleton className="h-3 w-full" />
            <Skeleton className="h-3 w-full" />
          </div>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        {[0, 1].map(function (index) {
          return (
            <Card key={index}>
              <div className="border-b border-line px-5 py-4">
                <Skeleton className="h-4 w-36" />
                <Skeleton className="mt-2 h-3 w-48" />
              </div>
              <div className="space-y-4 p-5">
                {[0, 1, 2, 3].map(function (row) {
                  return (
                    <div key={row} className="flex items-center gap-3">
                      <Skeleton className="h-9 w-9 rounded-full" />
                      <div className="flex-1 space-y-1.5">
                        <Skeleton className="h-3 w-32" />
                        <Skeleton className="h-2.5 w-24" />
                      </div>
                      <Skeleton className="h-4 w-16" />
                    </div>
                  );
                })}
              </div>
            </Card>
          );
        })}
      </div>
    </div>
  );
}

export default function Dashboard() {
  var [users, setUsers] = useState([]);
  var [transactions, setTransactions] = useState([]);
  var [withdrawals, setWithdrawals] = useState([]);
  var [payments, setPayments] = useState([]);
  var [loading, setLoading] = useState(true);

  useEffect(function () {
    var alive = true;

    Promise.all([
      request('/api/admin/users').catch(function () {
        return null;
      }),
      request('/api/admin/transactions').catch(function () {
        return null;
      }),
      request('/api/admin/withdrawals').catch(function () {
        return null;
      }),
      request('/api/admin/payments').catch(function () {
        return null;
      })
    ]).then(function (results) {
      if (!alive) return;
      if (results[0] && results[0].success) setUsers(results[0].users || []);
      if (results[1] && results[1].success) setTransactions(results[1].transactions || []);
      if (results[2] && results[2].success) setWithdrawals(results[2].withdrawals || []);
      if (results[3] && results[3].success) setPayments(results[3].payments || []);
      setLoading(false);
    });

    return function () {
      alive = false;
    };
  }, []);

  var totalUsers = users.length;
  var activeUsers = users.filter(function (user) {
    return user.status === 'active';
  }).length;
  var blockedUsers = totalUsers - activeUsers;
  var walletTotal = users.reduce(function (sum, user) {
    return sum + (Number(user.balance) || 0);
  }, 0);

  var pendingWithdrawals = withdrawals.filter(function (withdrawal) {
    return withdrawal.status === 'pending';
  });
  var pendingAmount = pendingWithdrawals.reduce(function (sum, withdrawal) {
    return sum + (Number(withdrawal.amount) || 0);
  }, 0);

  var successfulPayments = payments.filter(function (payment) {
    return payment.status === 'success' || payment.status === 'completed';
  });
  var depositTotal = successfulPayments.reduce(function (sum, payment) {
    return sum + (Number(payment.amount) || 0);
  }, 0);

  var daily = lastSevenDays(transactions);
  var hasActivity = daily.some(function (day) {
    return day.deposits > 0 || day.withdrawals > 0;
  });
  var recentTransactions = transactions.slice(0, 5);

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Overview"
        title="Dashboard"
        description="Live snapshot of players, balances and payouts."
        actions={
          <>
            <LinkButton to="/withdrawals" variant="secondary" size="sm" icon={Banknote}>
              Review withdrawals
            </LinkButton>
            <LinkButton to="/result-control" size="sm" icon={Target}>
              Result control
            </LinkButton>
          </>
        }
      />

      {loading ? (
        <DashboardSkeleton />
      ) : (
        <>
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
              label="Total users"
              value={formatNumber(totalUsers)}
              hint={formatNumber(activeUsers) + ' active · ' + formatNumber(blockedUsers) + ' blocked'}
              icon={UsersIcon}
              tone="brand"
            />
            <StatCard
              label="Wallet balance"
              value={compactInr(walletTotal)}
              hint="Across all player wallets"
              icon={Wallet}
              tone="success"
            />
            <StatCard
              label="Pending withdrawals"
              value={formatNumber(pendingWithdrawals.length)}
              hint={compactInr(pendingAmount) + ' awaiting review'}
              icon={Clock3}
              tone="warning"
            />
            <StatCard
              label="Total deposits"
              value={compactInr(depositTotal)}
              hint={formatNumber(successfulPayments.length) + ' successful payments'}
              icon={CreditCard}
              tone="info"
            />
          </div>

          <div className="grid gap-4 lg:grid-cols-3">
            <Card className="lg:col-span-2">
              <CardHeader
                title="Last 7 days"
                description="Deposits and withdrawals across the platform."
                action={
                  <div className="flex items-center gap-3 text-[11px] font-medium text-slate-500">
                    <span className="flex items-center gap-1.5">
                      <span className="h-2 w-2 rounded-full bg-emerald-500" />
                      Deposits
                    </span>
                    <span className="flex items-center gap-1.5">
                      <span className="h-2 w-2 rounded-full bg-rose-500" />
                      Withdrawals
                    </span>
                  </div>
                }
              />
              <div className="p-5">
                <div className="relative">
                  <ActivityChart data={daily} />
                  {!hasActivity ? (
                    <div className="absolute inset-0 flex items-center justify-center">
                      <p className="rounded-full bg-white/90 px-3 py-1 text-xs text-muted shadow-sm">
                        No transactions in the last 7 days
                      </p>
                    </div>
                  ) : null}
                </div>
              </div>
            </Card>

            <Card className="flex flex-col">
              <CardHeader title="User status" description="Active vs blocked accounts." />
              <div className="flex flex-1 flex-col items-center justify-center gap-5 p-5">
                <UserDonut active={activeUsers} blocked={blockedUsers} />
                <div className="w-full space-y-2.5">
                  <div className="flex items-center justify-between text-xs">
                    <span className="flex items-center gap-2 text-slate-500">
                      <span className="h-2 w-2 rounded-full bg-emerald-500" />
                      Active
                    </span>
                    <span className="font-semibold text-ink">{formatNumber(activeUsers)}</span>
                  </div>
                  <div className="flex items-center justify-between text-xs">
                    <span className="flex items-center gap-2 text-slate-500">
                      <span className="h-2 w-2 rounded-full bg-rose-500" />
                      Blocked
                    </span>
                    <span className="font-semibold text-ink">{formatNumber(blockedUsers)}</span>
                  </div>
                </div>
              </div>
            </Card>
          </div>

          <div className="grid gap-4 lg:grid-cols-2">
            <Card>
              <CardHeader
                title="Recent transactions"
                description="Latest wallet movements."
                action={
                  <Link to="/transactions" className="text-xs font-semibold text-brand-600 hover:text-brand-700">
                    View all
                  </Link>
                }
              />
              {recentTransactions.length === 0 ? (
                <EmptyState
                  icon={Wallet}
                  title="No transactions yet"
                  description="Player wallet activity will appear here."
                />
              ) : (
                <div className="divide-y divide-line">
                  {recentTransactions.map(function (transaction) {
                    return (
                      <div key={transaction.id} className="flex items-center gap-3 px-5 py-3">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-600">
                          {initials(transaction.username)}
                        </span>
                        <div className="min-w-0 flex-1">
                          <p className="truncate text-sm font-semibold text-ink">{transaction.username}</p>
                          <div className="mt-0.5 flex items-center gap-2">
                            <Badge tone={statusTone(transaction.type)}>{titleCase(transaction.type)}</Badge>
                            <span className="text-[11px] text-slate-400">{timeAgo(transaction.created_at)}</span>
                          </div>
                        </div>
                        <p
                          className={[
                            'shrink-0 text-sm font-semibold',
                            isCredit(transaction.type) ? 'text-emerald-600' : 'text-red-600'
                          ].join(' ')}
                        >
                          {isCredit(transaction.type) ? '+' : '−'}
                          {inr(transaction.amount)}
                        </p>
                      </div>
                    );
                  })}
                </div>
              )}
            </Card>

            <Card>
              <CardHeader
                title="Pending withdrawals"
                description={
                  formatNumber(pendingWithdrawals.length) +
                  ' request' +
                  (pendingWithdrawals.length === 1 ? '' : 's') +
                  ' awaiting review'
                }
                action={
                  <Link to="/withdrawals" className="text-xs font-semibold text-brand-600 hover:text-brand-700">
                    Review all
                  </Link>
                }
              />
              {pendingWithdrawals.length === 0 ? (
                <EmptyState
                  icon={CheckCircle2}
                  title="All caught up"
                  description="No withdrawal requests are pending right now."
                />
              ) : (
                <div className="divide-y divide-line">
                  {pendingWithdrawals.slice(0, 4).map(function (withdrawal) {
                    return (
                      <div key={withdrawal.id} className="flex items-center gap-3 px-5 py-3">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                          <Clock3 className="h-4 w-4" />
                        </span>
                        <div className="min-w-0 flex-1">
                          <p className="truncate text-sm font-semibold text-ink">{withdrawal.username}</p>
                          <p className="mt-0.5 truncate text-[11px] text-slate-400">
                            {timeAgo(withdrawal.created_at)} · Request #{withdrawal.id}
                          </p>
                        </div>
                        <div className="shrink-0 text-right">
                          <p className="text-sm font-semibold text-ink">{inr(withdrawal.amount)}</p>
                          <Link
                            to="/withdrawals"
                            className="text-[11px] font-semibold text-brand-600 hover:text-brand-700"
                          >
                            Review
                          </Link>
                        </div>
                      </div>
                    );
                  })}
                </div>
              )}
            </Card>
          </div>
        </>
      )}
    </div>
  );
}
