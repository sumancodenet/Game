import React from 'react';
import { ChevronLeft, ChevronRight, Inbox } from 'lucide-react';

export var tableHeadClass =
  'px-5 py-3 text-left text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-400';
export var tableCellClass = 'px-5 py-3.5 text-sm text-slate-600';

export function EmptyState({ icon: Icon = Inbox, title = 'Nothing here yet', description, action, className = '' }) {
  return (
    <div className={['flex flex-col items-center justify-center px-6 py-14 text-center', className].join(' ')}>
      <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
        <Icon className="h-6 w-6" />
      </div>
      <p className="text-sm font-semibold text-ink">{title}</p>
      {description ? <p className="mt-1 max-w-sm text-xs leading-relaxed text-muted">{description}</p> : null}
      {action ? <div className="mt-4">{action}</div> : null}
    </div>
  );
}

export function Skeleton({ className = '' }) {
  return <div className={['animate-pulse rounded-lg bg-slate-100', className].join(' ')} />;
}

export function Pagination({ page, pageSize, total, onPageChange }) {
  var pages = Math.max(1, Math.ceil(total / pageSize));
  if (total <= pageSize) return null;
  var from = (page - 1) * pageSize + 1;
  var to = Math.min(total, page * pageSize);

  return (
    <div className="flex flex-col items-center justify-between gap-3 border-t border-line px-5 py-3 sm:flex-row">
      <p className="text-xs text-muted">
        Showing <span className="font-semibold text-ink">{from}–{to}</span> of{' '}
        <span className="font-semibold text-ink">{total}</span>
      </p>
      <div className="flex items-center gap-1">
        <button
          type="button"
          disabled={page <= 1}
          onClick={function () {
            onPageChange(page - 1);
          }}
          className="rounded-lg border border-line p-1.5 text-slate-500 transition hover:bg-slate-50 disabled:pointer-events-none disabled:opacity-40"
          aria-label="Previous page"
        >
          <ChevronLeft className="h-4 w-4" />
        </button>
        <span className="px-2 text-xs font-medium text-slate-600">
          Page {page} / {pages}
        </span>
        <button
          type="button"
          disabled={page >= pages}
          onClick={function () {
            onPageChange(page + 1);
          }}
          className="rounded-lg border border-line p-1.5 text-slate-500 transition hover:bg-slate-50 disabled:pointer-events-none disabled:opacity-40"
          aria-label="Next page"
        >
          <ChevronRight className="h-4 w-4" />
        </button>
      </div>
    </div>
  );
}
