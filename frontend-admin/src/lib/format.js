export function inr(value, options) {
  var amount = Number(value);
  if (!Number.isFinite(amount)) amount = 0;
  return new Intl.NumberFormat(
    'en-IN',
    Object.assign(
      { style: 'currency', currency: 'INR', minimumFractionDigits: 0, maximumFractionDigits: 2 },
      options || {}
    )
  ).format(amount);
}

export function compactInr(value) {
  var amount = Number(value);
  if (!Number.isFinite(amount)) amount = 0;
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    notation: 'compact',
    maximumFractionDigits: 1
  }).format(amount);
}

export function formatNumber(value) {
  var amount = Number(value);
  if (!Number.isFinite(amount)) amount = 0;
  return new Intl.NumberFormat('en-IN').format(amount);
}

export function formatDate(value) {
  if (!value) return '—';
  var date = new Date(value);
  if (Number.isNaN(date.getTime())) return '—';
  return date.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' });
}

export function formatDateTime(value) {
  if (!value) return '—';
  var date = new Date(value);
  if (Number.isNaN(date.getTime())) return '—';
  return date.toLocaleString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  });
}

export function initials(name) {
  var parts = String(name || 'Admin')
    .trim()
    .split(/\s+/)
    .filter(Boolean);
  if (parts.length === 0) return 'AD';
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
}

export function timeAgo(value) {
  if (!value) return '—';
  var then = new Date(value).getTime();
  if (Number.isNaN(then)) return '—';
  var diff = Date.now() - then;
  if (diff < 0) return 'just now';
  var minutes = Math.floor(diff / 60000);
  if (minutes < 1) return 'just now';
  if (minutes < 60) return minutes + 'm ago';
  var hours = Math.floor(minutes / 60);
  if (hours < 24) return hours + 'h ago';
  var days = Math.floor(hours / 24);
  if (days < 7) return days + 'd ago';
  return formatDate(value);
}
