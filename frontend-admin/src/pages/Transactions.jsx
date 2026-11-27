import React, { useEffect, useMemo, useState } from 'react';
import { ArrowDownLeft, ArrowLeftRight, ArrowUpRight } from 'lucide-react';
import { request } from '../api.js';
import {
  Badge,
  Card,
  CardHeader,
  EmptyState,
  PageHeader,
  Pagination,
  SearchInput,
  Select,
  Skeleton,
  StatCard,
  tableCellClass,
  tableHeadClass,
  useToast
} from '../components/ui/index.js';
import { compactInr, formatDateTime, inr } from '../lib/format.js';
import { statusTone, titleCase } from '../lib/status.js';

var PAGE_SIZE = 15;
var CREDIT_TYPES = ['deposit', 'win', 'refund', 'bonus'];
var TYPE_OPTIONS = ['deposit', 'withdraw', 'bet', 'win', 'refund', 'bonus', 'adjust'];

function isCredit(type) {
  return CREDIT_TYPES.indexOf(type) !== -1;
}

function TransactionsSkeleton() {
  return (
    <div className="space-y-4 p-5">
      {[0, 1, 2, 3, 4, 5].map(function (index) {
        return (
          <div key={index} className="flex items-center gap-3">
            <Skeleton className="h-8 w-8 rounded-lg" />
            <Skeleton className="h-3 w-36" />
            <Skeleton className="h-3 w-20" />
            <div className="flex-1" />
            <Skeleton className="h-3 w-20" />
            <Skeleton className="h-3 w-24" />
          </div>
        );
      })}
    </div>
  );
}

export default function Transactions() {
  var toast = useToast();
  var [transactions, setTransactions] = useState([]);
  var [loading, setLoading] = useState(true);
  var [search, setSearch] = useState('');
  var [type, setType] = useState('all');
  var [page, setPage] = useState(1);

  function load() {
    setLoading(true);
    request('/api/admin/transactions')
      .then(function (data) {
        if (data.success) {
          setTransactions(data.transactions || []);
        } else {
          toast.error(data.message || 'Failed to load transactions.');
        }
      })
      .catch(function () {
        toast.error('Could not load transactions.');
      })
      .finally(function () {
        setLoading(false);
      });
  }

  useEffect(function () {
    load();
  }, []);

  useEffect(
    function () {
      setPage(1);
    },
    [search, type]
  );

  var filtered = useMemo(
    function () {
      var query = search.trim().toLowerCase();
      return transactions.filter(function (transaction) {
        var matchesType = type === 'all' || transaction.type === type;
        var matchesSearch =
          !query ||
          [transaction.username, transaction.type, transaction.ref_id, transaction.note, transaction.id]
            .join(' ')
            .toLowerCase()
            .indexOf(query) !== -1;
        return matchesType && matchesSearch;
      });
    },
    [transactions, search, type]
  );

  useEffect(
    function () {
      var pages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
      if (page > pages) setPage(pages);
    },
    [filtered.length, page]
  );

  var creditTotal = transactions.reduce(function (sum, transaction) {
    return isCredit(transaction.type) ? sum + (Number(transaction.amount) || 0) : sum;
  }, 0);
  var debitTotal = transactions.reduce(function (sum, transaction) {
    return !isCredit(transaction.type) ? sum + (Number(transaction.amount) || 0) : sum;
  }, 0);

  var pageItems = filtered.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Management"
        title="Transactions"
        description="Complete wallet movement history across all players."
      />

      <div className="grid gap-4 sm:grid-cols-3">
        <StatCard
          label="Total transactions"
          value={transactions.length}
          hint="All recorded wallet movements"
          icon={ArrowLeftRight}
          tone="brand"
        />
        <StatCard
          label="Credits"
          value={compactInr(creditTotal)}
          hint="Deposits, wins, refunds and bonuses"
          icon={ArrowDownLeft}
          tone="success"
        />
        <StatCard
          label="Debits"
          value={compactInr(debitTotal)}
          hint="Withdrawals, bets and adjustments"
          icon={ArrowUpRight}
          tone="danger"
        />
      </div>

      <Card className="overflow-hidden">
        <CardHeader
          title="Transaction history"
          description={filtered.length + ' of ' + transactions.length + ' records'}
        />

        <div className="flex flex-col gap-3 border-b border-line px-5 py-3 sm:flex-row sm:items-center">
          <SearchInput
            value={search}
            onChange={setSearch}
            placeholder="Search by user, type, reference or ID..."
            className="flex-1 sm:max-w-sm"
          />
          <Select
            value={type}
            onChange={function (event) {
              setType(event.target.value);
            }}
            className="sm:w-44"
          >
            <option value="all">All types</option>
            {TYPE_OPTIONS.map(function (option) {
              return (
                <option key={option} value={option}>
                  {titleCase(option)}
                </option>
              );
            })}
          </Select>
        </div>

        {loading ? (
          <TransactionsSkeleton />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon={ArrowLeftRight}
            title="No transactions found"
            description={
              search || type !== 'all'
                ? 'Try a different search or clear the filters.'
                : 'Wallet movements will appear here once players start transacting.'
            }
          />
        ) : (
          <>
            <div className="hidden overflow-x-auto md:block">
              <table className="w-full min-w-[900px] text-left">
                <thead>
                  <tr className="border-b border-line bg-slate-50/70">
                    <th className={tableHeadClass}>ID</th>
                    <th className={tableHeadClass}>User</th>
                    <th className={tableHeadClass}>Type</th>
                    <th className={tableHeadClass}>Amount</th>
                    <th className={tableHeadClass}>Balance after</th>
                    <th className={tableHeadClass}>Date</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {pageItems.map(function (transaction) {
                    return (
                      <tr key={transaction.id} className="transition hover:bg-slate-50/60">
                        <td className={tableCellClass}>
                          <p className="text-xs font-semibold text-slate-500">#{transaction.id}</p>
                          {transaction.ref_id ? (
                            <p className="mt-0.5 max-w-[150px] truncate text-[10px] text-slate-400">
                              {transaction.ref_id}
                            </p>
                          ) : null}
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-sm font-medium text-ink">{transaction.username}</span>
                        </td>
                        <td className={tableCellClass}>
                          <Badge tone={statusTone(transaction.type)}>{titleCase(transaction.type)}</Badge>
                        </td>
                        <td className={tableCellClass}>
                          <span
                            className={[
                              'font-semibold',
                              isCredit(transaction.type) ? 'text-emerald-600' : 'text-red-600'
                            ].join(' ')}
                          >
                            {isCredit(transaction.type) ? '+' : '−'}
                            {inr(transaction.amount)}
                          </span>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-sm text-slate-600">{inr(transaction.balance_after)}</span>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-xs text-slate-500">{formatDateTime(transaction.created_at)}</span>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="divide-y divide-line md:hidden">
              {pageItems.map(function (transaction) {
                return (
                  <div key={transaction.id} className="p-4">
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-ink">{transaction.username}</p>
                        <p className="mt-0.5 text-[11px] text-slate-400">
                          #{transaction.id} · {formatDateTime(transaction.created_at)}
                        </p>
                      </div>
                      <span
                        className={[
                          'shrink-0 text-sm font-semibold',
                          isCredit(transaction.type) ? 'text-emerald-600' : 'text-red-600'
                        ].join(' ')}
                      >
                        {isCredit(transaction.type) ? '+' : '−'}
                        {inr(transaction.amount)}
                      </span>
                    </div>
                    <div className="mt-3 flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                      <Badge tone={statusTone(transaction.type)}>{titleCase(transaction.type)}</Badge>
                      <span className="text-[11px] text-slate-500">
                        Balance: <span className="font-semibold text-ink">{inr(transaction.balance_after)}</span>
                      </span>
                    </div>
                    {transaction.ref_id ? (
                      <p className="mt-2 truncate text-[10px] text-slate-400">Ref: {transaction.ref_id}</p>
                    ) : null}
                  </div>
                );
              })}
            </div>

            <Pagination page={page} pageSize={PAGE_SIZE} total={filtered.length} onPageChange={setPage} />
          </>
        )}
      </Card>
    </div>
  );
}
