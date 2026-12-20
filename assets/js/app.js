/* ==========================================================================
   LuckyX app.js — user shell behaviour
   ========================================================================== */
(function () {
  'use strict';

  async function loadBalance() {
    const data = await request('/user/wallet?action=balance');
    if (data && data.success) {
      document.querySelectorAll('.balance-val').forEach(function (el) {
        el.textContent = WX.fmtInr(data.balance).replace('₹', '');
      });
      document.querySelectorAll('.balance-val-full').forEach(function (el) {
        // The hero amount renders its own ₹ symbol, so keep this value bare.
        el.textContent = WX.fmtInr(data.balance).replace('₹', '');
      });
    }
    return data;
  }

  function initProfileMenu() {
    const trigger = document.getElementById('profile-trigger');
    const menu = document.getElementById('profile-menu');
    if (!trigger || !menu) return;

    trigger.addEventListener('click', function (event) {
      event.stopPropagation();
      menu.classList.toggle('open');
    });

    document.addEventListener('click', function (event) {
      if (!menu.contains(event.target) && !trigger.contains(event.target)) {
        menu.classList.remove('open');
      }
    });
  }

  function initNav() {
    const current = document.body.getAttribute('data-nav');
    if (!current) return;
    document.querySelectorAll('.nav-item[data-nav-key]').forEach(function (item) {
      item.classList.toggle('active', item.getAttribute('data-nav-key') === current);
    });
  }

  function initRefreshButtons() {
    document.querySelectorAll('[data-refresh-balance]').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        btn.classList.add('loading');
        await loadBalance();
        setTimeout(function () { btn.classList.remove('loading'); }, 500);
        showToast('Balance refreshed', 'info');
      });
    });
  }

  function initBackButtons() {
    document.querySelectorAll('.back-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.history.back();
      });
    });
  }

  function initCountUp() {
    document.querySelectorAll('[data-countup]').forEach(function (el) {
      const target = parseFloat(el.getAttribute('data-countup')) || 0;
      const prefix = el.getAttribute('data-prefix') || '';
      const suffix = el.getAttribute('data-suffix') || '';
      const duration = 900;
      const start = performance.now();
      function frame(now) {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        const value = target * eased;
        el.textContent = prefix + (target % 1 === 0 ? Math.round(value) : value.toFixed(2)) + suffix;
        if (progress < 1) requestAnimationFrame(frame);
      }
      requestAnimationFrame(frame);
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initProfileMenu();
    initNav();
    initRefreshButtons();
    initCountUp();
    initBackButtons();
  });

  window.loadBalance = loadBalance;
})();
