import React from 'react';

export function Card({ className = '', children, ...props }) {
  return (
    <div
      className={[
        'rounded-2xl border border-line bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]',
        className
      ].join(' ')}
      {...props}
    >
      {children}
    </div>
  );
}

export function CardHeader({ title, description, action, className = '' }) {
  return (
    <div className={['flex items-start justify-between gap-3 border-b border-line px-5 py-4', className].join(' ')}>
      <div className="min-w-0">
        <h2 className="text-sm font-semibold text-ink">{title}</h2>
        {description ? <p className="mt-0.5 text-xs text-muted">{description}</p> : null}
      </div>
      {action ? <div className="shrink-0">{action}</div> : null}
    </div>
  );
}

export function CardBody({ className = '', children }) {
  return <div className={['p-5', className].join(' ')}>{children}</div>;
}

var STAT_TONES = {
  brand: 'bg-brand-50 text-brand-600',
  success: 'bg-emerald-50 text-emerald-600',
  warning: 'bg-amber-50 text-amber-600',
  danger: 'bg-red-50 text-red-600',
  info: 'bg-sky-50 text-sky-600'
};

export function StatCard({ label, value, hint, icon: Icon, tone = 'brand', className = '' }) {
  return (
    <Card className={['p-5', className].join(' ')}>
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="text-[11px] font-semibold uppercase tracking-[0.08em] text-slate-400">{label}</p>
          <p className="mt-1.5 truncate text-2xl font-bold tracking-tight text-ink">{value}</p>
          {hint ? <p className="mt-1 text-xs text-muted">{hint}</p> : null}
        </div>
        {Icon ? (
          <span className={['flex h-10 w-10 shrink-0 items-center justify-center rounded-xl', STAT_TONES[tone] || STAT_TONES.brand].join(' ')}>
            <Icon className="h-5 w-5" />
          </span>
        ) : null}
      </div>
    </Card>
  );
}
