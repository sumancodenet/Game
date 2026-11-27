import React, { useEffect, useMemo, useState } from 'react';
import { Banknote, CheckCircle2, Clock3, XCircle } from 'lucide-react';
import { request } from '../api.js';
import {
  Badge,
  Button,
  Card,
  CardHeader,
  EmptyState,
  Field,
  Modal,
  PageHeader,
  SearchInput,
  Skeleton,
  StatCard,
  Textarea,
  tableCellClass,
  tableHeadClass,
  useToast
} from '../components/ui/index.js';
import { formatDateTime, inr, initials } from '../lib/format.js';
import { statusTone, titleCase } from '../lib/status.js';

var TABS = [
  { key: 'all', label: 'All' },
  { key: 'pending', label: 'Pending' },
  { key: 'approved', label: 'Approved' },
  { key: 'rejected', label: 'Rejected' }
];

function WithdrawalsSkeleton() {
  return (
    <div className="space-y-4 p-5">
      {[0, 1, 2, 3, 4].map(function (index) {
        return (
          <div key={index} className="flex items-center gap-3">
            <Skeleton className="h-9 w-9 rounded-full" />
            <div className="flex-1 space-y-1.5">
              <Skeleton className="h-3 w-32" />
              <Skeleton className="h-2.5 w-48" />
            </div>
            <Skeleton className="h-3 w-20" />
            <Skeleton className="h-6 w-20 rounded-full" />
          </div>
        );
      })}
    </div>
  );
}

export default function Withdrawals() {
  var toast = useToast();
  var [list, setList] = useState([]);
  var [loading, setLoading] = useState(true);
  var [tab, setTab] = useState('all');
  var [search, setSearch] = useState('');
  var [selected, setSelected] = useState(null);
  var [note, setNote] = useState('');
  var [action, setAction] = useState(null);

  function load(silent) {
    if (!silent) setLoading(true);
    request('/api/admin/withdrawals')
      .then(function (data) {
        if (data.success) {
          setList(data.withdrawals || []);
        } else if (!silent) {
          toast.error(data.message || 'Failed to load withdrawals.');
        }
      })
      .catch(function () {
        if (!silent) toast.error('Could not load withdrawals.');
      })
      .finally(function () {
        if (!silent) setLoading(false);
      });
  }

  useEffect(function () {
    load();
  }, []);

  var pending = list.filter(function (item) {
    return item.status === 'pending';
  });
  var approved = list.filter(function (item) {
    return item.status === 'approved';
  });
  var rejected = list.filter(function (item) {
    return item.status === 'rejected';
  });
  var pendingAmount = pending.reduce(function (sum, item) {
    return sum + (Number(item.amount) || 0);
  }, 0);

  var counts = {
    all: list.length,
    pending: pending.length,
    approved: approved.length,
    rejected: rejected.length
  };

  var filtered = useMemo(
    function () {
      var query = search.trim().toLowerCase();
      return list.filter(function (item) {
        var matchesTab = tab === 'all' || item.status === tab;
        var matchesSearch =
          !query ||
          [item.username, item.details, item.id].join(' ').toLowerCase().indexOf(query) !== -1;
        return matchesTab && matchesSearch;
      });
    },
    [list, tab, search]
  );

  function openReview(withdrawal) {
    setSelected(withdrawal);
    setNote(withdrawal.admin_note || '');
  }

  function closeReview() {
    if (action) return;
    setSelected(null);
    setNote('');
  }

  function act(status) {
    if (!selected) return;
    setAction(status);

    request('/api/admin/withdrawals/' + selected.id, {
      method: 'PUT',
      body: { status: status, adminNote: note }
    })
      .then(function (data) {
        if (data.success) {
          toast.success(
            status === 'approved'
              ? 'Withdrawal approved.'
              : 'Withdrawal rejected and the amount refunded to the player.'
          );
          window.dispatchEvent(new Event('zenith:refresh-pending'));
          setSelected(null);
          setNote('');
          load(true);
        } else {
          toast.error(data.message || 'Could not process the request.');
        }
      })
      .catch(function () {
        toast.error('Could not reach the server.');
      })
      .finally(function () {
        setAction(null);
      });
  }

  return (
    <div className="space-y-6">
      <PageHeader
        eyebrow="Management"
        title="Withdrawals"
        description="Review payout requests and process them safely."
      />

      <div className="grid gap-4 sm:grid-cols-3">
        <StatCard
          label="Pending requests"
          value={pending.length}
          hint={inr(pendingAmount) + ' awaiting review'}
          icon={Clock3}
          tone="warning"
        />
        <StatCard
          label="Approved"
          value={approved.length}
          hint="Payouts processed successfully"
          icon={CheckCircle2}
          tone="success"
        />
        <StatCard
          label="Rejected"
          value={rejected.length}
          hint="Amounts refunded to wallets"
          icon={XCircle}
          tone="danger"
        />
      </div>

      <Card className="overflow-hidden">
        <CardHeader
          title="Withdrawal requests"
          description={filtered.length + ' of ' + list.length + ' requests'}
        />

        <div className="flex flex-col gap-3 border-b border-line px-5 py-3 lg:flex-row lg:items-center lg:justify-between">
          <div className="flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1">
            {TABS.map(function (item) {
              var isActive = tab === item.key;
              return (
                <button
                  key={item.key}
                  type="button"
                  onClick={function () {
                    setTab(item.key);
                  }}
                  className={[
                    'flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                    isActive ? 'bg-white text-ink shadow-sm' : 'text-slate-500 hover:text-ink'
                  ].join(' ')}
                >
                  {item.label}
                  <span
                    className={[
                      'rounded-full px-1.5 py-0.5 text-[10px]',
                      isActive ? 'bg-brand-50 text-brand-700' : 'bg-slate-200/70 text-slate-500'
                    ].join(' ')}
                  >
                    {counts[item.key]}
                  </span>
                </button>
              );
            })}
          </div>

          <SearchInput
            value={search}
            onChange={setSearch}
            placeholder="Search by user, details or ID..."
            className="lg:w-72"
          />
        </div>

        {loading ? (
          <WithdrawalsSkeleton />
        ) : filtered.length === 0 ? (
          <EmptyState
            icon={Banknote}
            title="No withdrawal requests"
            description={
              search || tab !== 'all'
                ? 'Try a different search or switch tabs.'
                : 'New payout requests will appear here for review.'
            }
          />
        ) : (
          <>
            <div className="hidden overflow-x-auto md:block">
              <table className="w-full min-w-[960px] text-left">
                <thead>
                  <tr className="border-b border-line bg-slate-50/70">
                    <th className={tableHeadClass}>ID</th>
                    <th className={tableHeadClass}>User</th>
                    <th className={tableHeadClass}>Amount</th>
                    <th className={tableHeadClass}>Requested</th>
                    <th className={tableHeadClass}>Details</th>
                    <th className={tableHeadClass}>Status</th>
                    <th className={[tableHeadClass, 'text-right'].join(' ')}>Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {filtered.map(function (withdrawal) {
                    return (
                      <tr key={withdrawal.id} className="transition hover:bg-slate-50/60">
                        <td className={tableCellClass}>
                          <span className="text-xs font-semibold text-slate-500">#{withdrawal.id}</span>
                        </td>
                        <td className={tableCellClass}>
                          <div className="flex items-center gap-3">
                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-700">
                              {initials(withdrawal.username)}
                            </span>
                            <div className="min-w-0">
                              <p className="truncate text-sm font-semibold text-ink">{withdrawal.username}</p>
                              <p className="text-[11px] text-slate-400">User #{withdrawal.user_id}</p>
                            </div>
                          </div>
                        </td>
                        <td className={tableCellClass}>
                          <span className="font-semibold text-ink">{inr(withdrawal.amount)}</span>
                        </td>
                        <td className={tableCellClass}>
                          <span className="text-xs text-slate-500">{formatDateTime(withdrawal.created_at)}</span>
                        </td>
                        <td className={tableCellClass}>
                          <p className="max-w-[220px] truncate text-xs text-slate-500">
                            {withdrawal.details || '—'}
                          </p>
                        </td>
                        <td className={tableCellClass}>
                          <Badge tone={statusTone(withdrawal.status)} dot>
                            {titleCase(withdrawal.status)}
                          </Badge>
                        </td>
                        <td className={[tableCellClass, 'text-right'].join(' ')}>
                          <Button
                            variant={withdrawal.status === 'pending' ? 'primary' : 'secondary'}
                            size="xs"
                            onClick={function () {
                              openReview(withdrawal);
                            }}
                          >
                            {withdrawal.status === 'pending' ? 'Review' : 'View'}
                          </Button>
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            <div className="divide-y divide-line md:hidden">
              {filtered.map(function (withdrawal) {
                return (
                  <div key={withdrawal.id} className="p-4">
                    <div className="flex items-start justify-between gap-3">
                      <div className="flex min-w-0 items-center gap-3">
                        <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-[11px] font-bold text-brand-700">
                          {initials(withdrawal.username)}
                        </span>
                        <div className="min-w-0">
                          <p className="truncate text-sm font-semibold text-ink">{withdrawal.username}</p>
                          <p className="text-[11px] text-slate-400">Request #{withdrawal.id}</p>
                        </div>
                      </div>
                      <Badge tone={statusTone(withdrawal.status)} dot>
                        {titleCase(withdrawal.status)}
                      </Badge>
                    </div>

                    <div className="mt-3 flex items-end justify-between gap-3 rounded-xl bg-slate-50 p-3">
                      <div>
                        <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                          Amount
                        </p>
                        <p className="mt-0.5 text-lg font-bold text-ink">{inr(withdrawal.amount)}</p>
                      </div>
                      <p className="text-right text-[11px] text-slate-400">
                        {formatDateTime(withdrawal.created_at)}
                      </p>
                    </div>

                    {withdrawal.details ? (
                      <p className="mt-2 line-clamp-2 text-xs text-slate-500">{withdrawal.details}</p>
                    ) : null}

                    <Button
                      variant={withdrawal.status === 'pending' ? 'primary' : 'secondary'}
                      size="sm"
                      className="mt-3 w-full"
                      onClick={function () {
                        openReview(withdrawal);
                      }}
                    >
                      {withdrawal.status === 'pending' ? 'Review request' : 'View details'}
                    </Button>
                  </div>
                );
              })}
            </div>
          </>
        )}
      </Card>

      <Modal
        open={!!selected}
        onClose={closeReview}
        title="Withdrawal request"
        description={selected ? 'Request #' + selected.id + ' · ' + formatDateTime(selected.created_at) : ''}
      >
        {selected ? (
          <div className="space-y-4">
            <div className="grid grid-cols-2 gap-4 rounded-xl bg-slate-50 p-4">
              <div>
                <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">User</p>
                <div className="mt-1.5 flex items-center gap-2">
                  <span className="flex h-8 w-8 items-center justify-center rounded-full bg-white text-[10px] font-bold text-brand-700 ring-1 ring-line">
                    {initials(selected.username)}
                  </span>
                  <div className="min-w-0">
                    <p className="truncate text-sm font-semibold text-ink">{selected.username}</p>
                    <p className="text-[10px] text-slate-400">User #{selected.user_id}</p>
                  </div>
                </div>
              </div>
              <div>
                <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Amount</p>
                <p className="mt-1.5 text-xl font-bold text-ink">{inr(selected.amount)}</p>
              </div>
              <div>
                <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Status</p>
                <div className="mt-1.5">
                  <Badge tone={statusTone(selected.status)} dot>
                    {titleCase(selected.status)}
                  </Badge>
                </div>
              </div>
              <div>
                <p className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                  Requested
                </p>
                <p className="mt-1.5 text-xs font-medium text-ink">{formatDateTime(selected.created_at)}</p>
              </div>
            </div>

            <div>
              <p className="mb-1.5 text-xs font-semibold text-slate-600">Payment details</p>
              <div className="whitespace-pre-wrap rounded-xl border border-line bg-white p-3 text-sm text-slate-600">
                {selected.details || 'No details provided.'}
              </div>
            </div>

            {selected.status === 'pending' ? (
              <>
                <Field label="Admin note (optional)" hint="Saved with the request after processing.">
                  <Textarea
                    value={note}
                    onChange={function (event) {
                      setNote(event.target.value);
                    }}
                    placeholder="Add a note for this decision..."
                  />
                </Field>

                <div className="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                  <Button variant="secondary" size="sm" onClick={closeReview} disabled={!!action}>
                    Cancel
                  </Button>
                  <Button
                    variant="danger"
                    size="sm"
                    onClick={function () {
                      act('rejected');
                    }}
                    loading={action === 'rejected'}
                    disabled={!!action && action !== 'rejected'}
                  >
                    Reject & refund
                  </Button>
                  <Button
                    variant="success"
                    size="sm"
                    onClick={function () {
                      act('approved');
                    }}
                    loading={action === 'approved'}
                    disabled={!!action && action !== 'approved'}
                  >
                    Approve payout
                  </Button>
                </div>
              </>
            ) : (
              <div className="space-y-3">
                {selected.admin_note ? (
                  <div>
                    <p className="mb-1.5 text-xs font-semibold text-slate-600">Admin note</p>
                    <p className="rounded-xl bg-slate-50 p-3 text-sm text-slate-600">{selected.admin_note}</p>
                  </div>
                ) : null}
                <p className="text-[11px] text-slate-400">
                  Processed {selected.processed_at ? formatDateTime(selected.processed_at) : '—'}
                </p>
                <div className="flex justify-end">
                  <Button variant="secondary" size="sm" onClick={closeReview}>
                    Close
                  </Button>
                </div>
              </div>
            )}
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
