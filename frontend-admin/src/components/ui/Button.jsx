import React from 'react';
import { Link } from 'react-router-dom';
import { Loader2 } from 'lucide-react';

var VARIANTS = {
  primary: 'bg-brand-600 text-white shadow-sm shadow-brand-600/20 hover:bg-brand-700',
  secondary: 'border border-line bg-white text-ink hover:bg-slate-50',
  subtle: 'bg-brand-50 text-brand-700 hover:bg-brand-100',
  ghost: 'text-slate-600 hover:bg-slate-100 hover:text-ink',
  danger: 'bg-red-600 text-white shadow-sm shadow-red-600/20 hover:bg-red-700',
  success: 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/20 hover:bg-emerald-700',
  dangerSubtle: 'border border-red-100 bg-red-50 text-red-700 hover:bg-red-100',
  successSubtle: 'border border-emerald-100 bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
};

var SIZES = {
  xs: 'h-7 gap-1 rounded-lg px-2.5 text-[11px]',
  sm: 'h-9 gap-1.5 rounded-xl px-3.5 text-xs',
  md: 'h-10 gap-2 rounded-xl px-4 text-sm',
  lg: 'h-11 gap-2 rounded-xl px-5 text-sm'
};

export function buttonClasses(variant, size, className) {
  return [
    'inline-flex items-center justify-center font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50',
    SIZES[size] || SIZES.md,
    VARIANTS[variant] || VARIANTS.primary,
    className || ''
  ].join(' ');
}

export default function Button({
  variant = 'primary',
  size = 'md',
  className = '',
  loading = false,
  icon: Icon,
  children,
  type = 'button',
  disabled,
  ...props
}) {
  return (
    <button
      type={type}
      disabled={disabled || loading}
      className={buttonClasses(variant, size, className)}
      {...props}
    >
      {loading ? <Loader2 className="h-4 w-4 animate-spin" /> : Icon ? <Icon className="h-4 w-4" /> : null}
      {children}
    </button>
  );
}

export function LinkButton({ to, variant = 'primary', size = 'md', className = '', icon: Icon, children, ...props }) {
  return (
    <Link to={to} className={buttonClasses(variant, size, className)} {...props}>
      {Icon ? <Icon className="h-4 w-4" /> : null}
      {children}
    </Link>
  );
}
