/* ==========================================================================
   LuckyX core.js — shared client utilities
   ========================================================================== */
(function () {
  'use strict';

  // Derive base from this script's own URL: works at domain root or in /Game.
  let BASE = window.BASE || '';
  const scripts = document.getElementsByTagName('script');
  const selfSrc = (document.currentScript && document.currentScript.src) || (scripts[scripts.length - 1] && scripts[scripts.length - 1].src) || '';
  if (selfSrc) BASE = selfSrc.replace(/\/assets\/js\/core\.js.*$/, '');
  const API_BASE = BASE + '/api';
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const CSRF = csrfMeta ? csrfMeta.getAttribute('content') : '';
  const isAdmin = (window.WX_LOGIN || '').indexOf('/admin/') !== -1 || (location.pathname || '').indexOf('/admin/') !== -1;
  const LOGIN_URL = BASE + (isAdmin ? '/admin/login.php' : '/user/login.php');

  const inrFormatter = new Intl.NumberFormat('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
  const compactFormatter = new Intl.NumberFormat('en-IN', {
    notation: 'compact',
    maximumFractionDigits: 1,
  });

  function esc(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function parseDate(value) {
    if (!value) return null;
    if (value instanceof Date) return value;
    let s = String(value).trim();
    if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(s)) {
      s = s.replace(' ', 'T');
    }
    const d = new Date(s);
    return isNaN(d.getTime()) ? null : d;
  }

  function fmtInr(n) {
    const num = Number(n || 0);
    return '₹' + inrFormatter.format(Number.isFinite(num) ? num : 0);
  }

  function fmtCompact(n) {
    const num = Number(n || 0);
    if (!Number.isFinite(num)) return '0';
    try {
      return compactFormatter.format(num);
    } catch (e) {
      return String(Math.round(num));
    }
  }

  function fmtNumber(n) {
    return Number(n || 0).toLocaleString('en-IN');
  }

  function fmtDate(value, opts) {
    const d = parseDate(value);
    if (!d) return '—';
    return d.toLocaleDateString('en-IN', opts || { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function fmtTime(value) {
    const d = parseDate(value);
    if (!d) return '—';
    return d.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit' });
  }

  function fmtDateTime(value) {
    const d = parseDate(value);
    if (!d) return '—';
    return d.toLocaleString('en-IN', {
      day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit',
    });
  }

  function timeAgo(value) {
    const d = parseDate(value);
    if (!d) return '—';
    const diff = Math.floor((Date.now() - d.getTime()) / 1000);
    if (diff < 10) return 'just now';
    if (diff < 60) return diff + 's ago';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
    return fmtDate(d);
  }

  async function request(route, opts) {
    opts = opts || {};
    const headers = Object.assign({}, opts.headers || {});
    if (opts.body !== undefined && opts.body !== null) {
      headers['Content-Type'] = headers['Content-Type'] || 'application/json';
    }
    if (CSRF) headers['X-CSRF-Token'] = CSRF;

    let response;
    try {
      response = await fetch(API_BASE + (route.startsWith('/') ? route : '/' + route), {
        method: opts.method || 'GET',
        headers,
        credentials: 'same-origin',
        body: opts.body === undefined || opts.body === null
          ? undefined
          : (typeof opts.body === 'string' ? opts.body : JSON.stringify(opts.body)),
      });
    } catch (err) {
      return { success: false, message: 'Network error. Check your connection.' };
    }

    const text = await response.text();
    let data = null;
    try {
      data = text ? JSON.parse(text) : {};
    } catch (err) {
      return { success: false, message: 'Unexpected server response.' };
    }

    if (response.status === 401 && !route.includes('/auth')) {
      setTimeout(function () { window.location.href = LOGIN_URL; }, 700);
      return { success: false, message: data.message || 'Please sign in again.' };
    }

    return data || { success: false, message: 'Empty response.' };
  }

  function api(route, body, method) {
    return request(route, { method: method || 'POST', body: body });
  }

  function showToast(message, type) {
    type = type || 'success';
    let root = document.getElementById('toast-root');
    if (!root) {
      root = document.createElement('div');
      root.id = 'toast-root';
      document.body.appendChild(root);
    }
    const icons = { success: '✓', error: '✕', warning: '!', info: 'i' };
    const el = document.createElement('div');
    el.className = 'toast toast-' + type;
    el.innerHTML = '<span class="toast-icon">' + (icons[type] || 'i') + '</span><span>' + esc(message) + '</span>';
    root.appendChild(el);
    requestAnimationFrame(function () { el.classList.add('show'); });
    setTimeout(function () {
      el.classList.remove('show');
      setTimeout(function () { el.remove(); }, 320);
    }, 3400);
  }

  function lockScroll() {
    document.body.classList.add('no-scroll');
  }

  function unlockScroll() {
    if (!document.querySelector('.modal.open, .sheet-backdrop.open, .result-overlay.open')) {
      document.body.classList.remove('no-scroll');
    }
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('open');
    lockScroll();
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('open');
    unlockScroll();
  }

  function openSheet(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.add('open');
    lockScroll();
  }

  function closeSheet(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.classList.remove('open');
    unlockScroll();
  }

  function setLoading(button, loading) {
    if (!button) return;
    if (loading) {
      button.classList.add('loading');
      button.disabled = true;
    } else {
      button.classList.remove('loading');
      button.disabled = false;
    }
  }

  function colorHex(color) {
    return { green: '#22e58c', red: '#ff4d6d', violet: '#b44cff' }[color] || '#8b5cf6';
  }

  function ballClass(color) {
    return { green: 'ball-green', red: 'ball-red', violet: 'ball-violet' }[color] || '';
  }

  function selectionLabel(selection) {
    const map = { red: 'Red', green: 'Green', violet: 'Violet', big: 'Big', small: 'Small' };
    return map[selection] || String(selection);
  }

  function selectionTone(selection) {
    const map = {
      red: 'sel-red', green: 'sel-green', violet: 'sel-violet',
      big: 'sel-big', small: 'sel-small',
    };
    return map[selection] || 'sel-number';
  }

  function initials(name) {
    const value = String(name || '?').trim();
    if (!value) return '?';
    return value.slice(0, 1).toUpperCase();
  }

  function debounce(fn, wait) {
    let timer = null;
    return function () {
      const args = arguments;
      const ctx = this;
      clearTimeout(timer);
      timer = setTimeout(function () { fn.apply(ctx, args); }, wait || 180);
    };
  }

  function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text);
    }
    const area = document.createElement('textarea');
    area.value = text;
    area.style.position = 'fixed';
    area.style.opacity = '0';
    document.body.appendChild(area);
    area.select();
    try { document.execCommand('copy'); } catch (e) {}
    area.remove();
    return Promise.resolve();
  }

  function qs(selector, root) { return (root || document).querySelector(selector); }
  function qsa(selector, root) { return Array.prototype.slice.call((root || document).querySelectorAll(selector)); }

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn);
    } else {
      fn();
    }
  }

  // Global modal / sheet interactions
  document.addEventListener('click', function (event) {
    const closeTarget = event.target.closest('[data-close]');
    if (closeTarget) {
      const modal = closeTarget.closest('.modal');
      const sheet = closeTarget.closest('.sheet-backdrop');
      if (modal) closeModal(modal.id);
      if (sheet) closeSheet(sheet.id);
    }
    // Modals/sheets close only via explicit close/cancel buttons (no backdrop click).
  });

  // Escape does not auto-close modals/sheets; use Cancel/X buttons.

  window.WX = {
    API_BASE, CSRF, LOGIN_URL,
    request, api, showToast,
    openModal, closeModal, openSheet, closeSheet, setLoading,
    esc, parseDate, fmtInr, fmtCompact, fmtNumber, fmtDate, fmtTime, fmtDateTime, timeAgo,
    colorHex, ballClass, selectionLabel, selectionTone, initials, debounce, copyText,
    qs, qsa, onReady,
  };

  // Escape closes any open modal or sheet (a safe, standard interaction).
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('.modal.open, .sheet-backdrop.open').forEach(function (el) {
      el.classList.remove('open');
    });
    unlockScroll();
  });

  // Prevent mouse-wheel from changing number inputs unless the user types.
  document.addEventListener('wheel', function (event) {
    var target = event.target;
    if (target && target.tagName === 'INPUT' && target.type === 'number') {
      event.preventDefault();
    }
  }, { passive: false });

  // Backwards-compatible globals used by page scripts.
  window.request = request;
  window.api = api;
  window.showToast = showToast;
  window.fmtInr = fmtInr;
  window.fmtCompact = fmtCompact;
  window.fmtNumber = fmtNumber;
  window.fmtDate = fmtDate;
  window.fmtTime = fmtTime;
  window.fmtDateTime = fmtDateTime;
  window.timeAgo = timeAgo;
  window.esc = esc;
  window.colorHex = colorHex;
  window.ballClass = ballClass;
  window.selectionLabel = selectionLabel;
  window.selectionTone = selectionTone;
  window.initials = initials;
  window.openModal = openModal;
  window.closeModal = closeModal;
  window.openSheet = openSheet;
  window.closeSheet = closeSheet;
  window.setLoading = setLoading;
})();
