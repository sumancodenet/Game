var TONES = {
  active: 'success',
  approved: 'success',
  success: 'success',
  completed: 'success',
  verified: 'success',
  won: 'success',
  win: 'success',
  deposit: 'success',
  blocked: 'danger',
  rejected: 'danger',
  failed: 'danger',
  lost: 'danger',
  bet: 'warning',
  withdraw: 'danger',
  pending: 'warning',
  initiated: 'info',
  refund: 'info',
  bonus: 'brand',
  adjust: 'neutral',
  none: 'neutral',
  neutral: 'neutral'
};

export function statusTone(status) {
  return TONES[String(status || '').toLowerCase()] || 'neutral';
}

export function titleCase(value) {
  return String(value || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, function (char) {
      return char.toUpperCase();
    });
}
