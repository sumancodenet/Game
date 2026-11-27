import React, { useEffect, useMemo, useState } from 'react';
import { CircleDollarSign, Clock3, CreditCard, XCircle } from 'lucide-react';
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
var STATUS_OPTIONS = ['pending', 'initiated', 'success', 'failed'];

function normalizeStatus(status) {
  return status === 'completed' ? 'success' : status;
}

function PaymentsSkeleton() {
  return (
    <div className="space-y-4 p-5">
      {[0, 1, 2, 3, 4, 5].map(function (index) {
        return (
          <div key={index} className="flex items-center gap-3">
            <Skeleton className="h-8 w-8 rounded-lg" />
            <div className="flex-1 space-y-1.5">
              <Skeleton className="h-3 w-40" />
              <Skeleton className="h-2.5 w-24" />
            </div>
            <Skeleton className="h-3 w-20" />
            <Skeleton className="h-6 w-20 rounded-full" />
          </div>
        );
      })}
    </div>
  );
}

export default function Payments() {
  var toast = useToast();
  var [list, setList] = useState([]);
  var [loading, setLoading] = useState(true);
  var [search, setSearch] = useState('');
  var [status, setStatus] = useState('all');
  var [page, setPage] = useState(1);

  function load() {
    setLoading(true);
    request('/api/admin/payments')
      .then(function (data) {
        if (data.success) {
          setList(
            (data.payments || []).map(function (payment) {
              return Object.assign({}, payment, { status: normalizeStatus(payment.status) });
            })
          );
        } else {
          toast.error(data.message || 'Failed to load payments.');
        }
      })
      .catch(function () {
        toast.error('Could not load payments.');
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
    [search, status]
  );

  var successful = list.filter(function (payment) {
    return payment.status === 'success';
  });
  var pending = list.filter(function (payment) {
    return payment.status === 'pending';
  });
  var failed = list.filter(function (payment) {
    return payment.status === 'failed';
  });
  var successAmount = successful.reduce(function (sum, payment) {
    return sum + (Number(payment.amount) || 0);
  }, 0);

  var filtered = useMemo(
    function () {
      var query = search.trim().toLowerCase();
      return list.filter(function (payment) {
        var matchesStatus = status === 'all' || payment.status === status;
        var matchesSearch =
          !query ||
          [payment.username, payment.order_id, payment.transaction_id, payment.id]
            .join(' ')
            .toLowerCase()
            .indexOf(query) !== -1;
        return matchesStatus && matchesSearch;
      });
    },
    [list, search, status]
  );

  useEffect(
    function () {
      var pages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
      if (page > pages) setPage(pages);
    },
    [filtered.length, page]
  );

  var pageItems = filtered.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Management"
        title="Payments"
        description="Deposit orders and gateway payment records."
      />

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <StatCard
          label="Total payments"
          value={list.length}
          hint="All deposit orders"
          icon={CreditCard}
          tone="brand"
        />
        <StatCard
          label="Successful volume"
          value={compactInr(successAmount)}
          hint={successful.length + ' completed payments'}
          icon={CircleDollarSign}
          tone="success"
        />
        <StatCard
          label="Pending"
          value={pending.length}
          hint="Awaiting gateway confirmation"
          icon={Clock3}
          tone="warning"
        />
        <StatCard
          label="Failed"
          value={failed.length}
          hint="Payments that did not complete"
          icon={XCircle}
          tone="danger"
        />
      </div>

      <Card className="overflow-hidden">
        <CardHeader
          title="Payment records"
          description={filtered.length + ' of ' + list.length + ' orders'}
        />

        <div className="flex flex-col gap-3 border-b border-line px-5 py-3 sm:flex-row sm:items-center">
          <SearchInput
            value={search}
            onChange={setSearch}
            placeholder="Search by user, order ID or transaction..."
            className="flex-1 sm:max-w-sm"
          />
          <Select
            value={status}
            onChange={function (event) {
              setStatus(event.target.value);
            }}
            className="sm:w-44"
          >
            <option value="all">All statuses</option>
            {STATUS_OPTIONS.map(function (option) {
              return (
                <option key={option} value={option}>
                  {titleCase(option)}
                </option>
              );
            })}
          </Select>
        </div>

        {loading ? (
          <PaymentsSkeleton />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon={CreditCard}
            title="No payments found"
            description={
              search || status !== 'all'
                ? 'Try a different search or clear the filters.'
                : 'Deposit orders will appear here once players pay.'
            }
          />
        ) : (
          <>
            <div className="hidden overflow-x-auto md:block">
              <table className="w-full min-w-[900px] text-left">
                <thead>
                  <tr className="border-b border-line bg-slate-50/70">
                    <th className={tableHeadClass}>Order</th>
                    <th className={tableHeadClass}>User</th>
                    <th className={tableHeadClass}>Amount</th>
                    <th className={tableHeadClass}>Gateway</th>
                    <th className={tableHeadClass}>Status</th>
                    <th className={tableHeadClass}>Date</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {pageItems.map(function (payment) {
                    return (
                      <tr key={payment.id} className="transition hover:bg-slate-50/60">
                        <td className={tableCellClass}>
                          <p className="max-w-[200px] truncate font-mono text-xs font-medium text-slate-700">
                            {payment.order_id}
                          </p>
                          <p className="mt-0.5 text-[10px] text-slate-400">#{payment.id}</p>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-sm font-medium text-ink">{payment.username}</span>
                        </td>
                        <td className={tableCellClass}>
                          <span className="font-semibold text-ink">{inr(payment.amount)}</span>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-xs capitalize text-slate-500">{payment.gateway || '—'}</span>
                        </td>
                        <td className={tableCellClass}>
                          <Badge tone={statusTone(payment.status)} dot>
                            {titleCase(payment.status)}
                          </Badge>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-xs text-slate-500">{formatDateTime(payment.created_at)}</span>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="divide-y divide-line md:hidden">
              {pageItems.map(function (payment) {
                return (
                  <div key={payment.id} className="p-4">
                    <div className="flex items-start justify-between gap-3">
                      <div className="min-w-0">
                        <p className="truncate font-mono text-xs font-medium text-slate-700">
                          {payment.order_id}
                        </p>
                        <p className="mt-0.5 text-[11px] text-slate-400">
                          {payment.username} · {formatDateTime(payment.created_at)}
                        </p>
                      </div>
                      <Badge tone={statusTone(payment.status)} dot>
                        {titleCase(payment.status)}
                      </Badge>
                    </div>

                    <div className="mt-3 flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                      <span className="text-xs capitalize text-slate-500">{payment.gateway || 'Gateway'}</span>
                      <span className="text-sm font-semibold text-ink">{inr(payment.amount)}</span>
                    </div>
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
