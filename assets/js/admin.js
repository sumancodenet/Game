/* ==========================================================================
   LuckyX admin.js — dashboard shell, charts, tables
   ========================================================================== */
(function () {
  'use strict';

  function initSidebar() {
    const toggle = document.getElementById('sidebar-toggle');
    const overlay = document.getElementById('sidebar-overlay');
    if (!toggle) return;
    toggle.addEventListener('click', function () {
      document.body.classList.toggle('sidebar-open');
    });
    if (overlay) {
      overlay.addEventListener('click', function () {
        document.body.classList.remove('sidebar-open');
      });
    }
    document.querySelectorAll('.side-link').forEach(function (link) {
      link.addEventListener('click', function () {
        document.body.classList.remove('sidebar-open');
      });
    });
  }

  function initClock() {
    const timeEl = document.getElementById('live-clock-time');
    const dateEl = document.getElementById('live-clock-date');
    if (!timeEl) return;
    function tick() {
      const now = new Date();
      timeEl.textContent = now.toLocaleTimeString('en-IN', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      if (dateEl) dateEl.textContent = now.toLocaleDateString('en-IN', { weekday: 'short', day: '2-digit', month: 'short' });
    }
    tick();
    setInterval(tick, 1000);
  }

  async function refreshSummary() {
    const data = await request('/admin/summary');
    if (!data || !data.success) return;
    document.querySelectorAll('[data-badge="withdrawals"]').forEach(function (el) {
      el.textContent = data.pending_withdrawals ? String(data.pending_withdrawals) : '';
      el.classList.toggle('hidden', !data.pending_withdrawals);
    });
    document.querySelectorAll('[data-badge="bell"]').forEach(function (el) {
      el.textContent = data.pending_withdrawals ? String(data.pending_withdrawals) : '';
      el.classList.toggle('hidden', !data.pending_withdrawals);
    });
  }

  function initSummary() {
    refreshSummary();
    setInterval(refreshSummary, 45000);
  }

  function svgEl(name, attrs) {
    const node = document.createElementNS('http://www.w3.org/2000/svg', name);
    Object.keys(attrs || {}).forEach(function (key) {
      node.setAttribute(key, attrs[key]);
    });
    return node;
  }

  function renderAreaChart(container, rows) {
    if (!container) return;
    if (!rows || !rows.length) {
      container.innerHTML = '<div class="empty-state"><div class="empty-title">No activity yet</div></div>';
      return;
    }

    const width = 760;
    const height = 260;
    const pad = { top: 18, right: 12, bottom: 30, left: 46 };
    const innerW = width - pad.left - pad.right;
    const innerH = height - pad.top - pad.bottom;
    const max = Math.max(1, ...rows.map(function (r) {
      return Math.max(Number(r.wagered || 0), Number(r.payouts || 0), Number(r.deposits || 0));
    }));
    const stepX = rows.length > 1 ? innerW / (rows.length - 1) : 0;

    function x(i) { return pad.left + stepX * i; }
    function y(value) { return pad.top + innerH - (Number(value || 0) / max) * innerH; }

    const svg = svgEl('svg', {
      class: 'chart-svg',
      viewBox: '0 0 ' + width + ' ' + height,
      role: 'img',
      'aria-label': 'Platform activity chart',
    });

    const defs = svgEl('defs');
    const grad = svgEl('linearGradient', { id: 'wx-area-grad', x1: '0', y1: '0', x2: '0', y2: '1' });
    grad.appendChild(svgEl('stop', { offset: '0%', 'stop-color': '#8b5cf6', 'stop-opacity': '0.42' }));
    grad.appendChild(svgEl('stop', { offset: '100%', 'stop-color': '#8b5cf6', 'stop-opacity': '0' }));
    defs.appendChild(grad);
    svg.appendChild(defs);

    for (let i = 0; i <= 4; i++) {
      const gy = pad.top + (innerH / 4) * i;
      svg.appendChild(svgEl('line', {
        x1: pad.left, y1: gy, x2: width - pad.right, y2: gy, class: 'chart-grid-line',
      }));
      const label = svgEl('text', {
        x: pad.left - 9, y: gy + 3, 'text-anchor': 'end', class: 'chart-axis-label',
      });
      label.textContent = fmtCompact(max - (max / 4) * i);
      svg.appendChild(label);
    }

    const labelStep = rows.length <= 7 ? 1 : (rows.length <= 14 ? 2 : 5);
    rows.forEach(function (row, i) {
      if (i % labelStep !== 0 && i !== rows.length - 1) return;
      const label = svgEl('text', {
        x: x(i), y: height - 9, 'text-anchor': 'middle', class: 'chart-axis-label',
      });
      label.textContent = row.label;
      svg.appendChild(label);
    });

    function linePath(key) {
      return rows.map(function (row, i) {
        return (i === 0 ? 'M' : 'L') + x(i).toFixed(2) + ' ' + y(row[key]).toFixed(2);
      }).join(' ');
    }

    const area = linePath('wagered') + ' L' + x(rows.length - 1) + ' ' + (pad.top + innerH)
      + ' L' + pad.left + ' ' + (pad.top + innerH) + ' Z';
    svg.appendChild(svgEl('path', { d: area, fill: 'url(#wx-area-grad)' }));

    const wageredPath = svgEl('path', {
      d: linePath('wagered'), fill: 'none', stroke: '#a78bfa', 'stroke-width': '2.4',
      'stroke-linecap': 'round', 'stroke-linejoin': 'round',
    });
    svg.appendChild(wageredPath);

    const payoutPath = svgEl('path', {
      d: linePath('payouts'), fill: 'none', stroke: '#22d3ee', 'stroke-width': '1.8',
      'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'stroke-dasharray': '5 4',
    });
    svg.appendChild(payoutPath);

    rows.forEach(function (row, i) {
      const dot = svgEl('circle', {
        cx: x(i), cy: y(row.wagered), r: 2.6, fill: '#c4b5fd', stroke: '#0b101c', 'stroke-width': '1.5',
      });
      const title = svgEl('title');
      title.textContent = row.label + ' · Wagered ' + fmtInr(row.wagered) + ' · Payouts ' + fmtInr(row.payouts);
      dot.appendChild(title);
      svg.appendChild(dot);
    });

    container.innerHTML = '';
    container.appendChild(svg);
  }

  function renderDonut(el, active, blocked) {
    if (!el) return;
    const total = active + blocked;
    const percent = total > 0 ? active / total : 0;
    el.style.setProperty('--deg', (percent * 360).toFixed(2) + 'deg');
    const center = el.querySelector('.donut-center');
    if (center) {
      center.innerHTML = '<strong>' + (total > 0 ? Math.round(percent * 100) : 0) + '%</strong><span>Active</span>';
    }
  }

  function animateCounter(el, target, prefix) {
    if (!el) return;
    const end = Number(target || 0);
    const duration = 700;
    const start = performance.now();
    const fmt = el.getAttribute('data-format') === 'compact' ? fmtCompact : fmtNumber;
    function frame(now) {
      const progress = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = (prefix || '') + fmt(end * eased);
      if (progress < 1) requestAnimationFrame(frame);
    }
    requestAnimationFrame(frame);
  }

  function initTable(options) {
    const table = document.getElementById(options.tableId);
    if (!table) return null;
    const tbody = table.tBodies[0];
    const search = options.searchId ? document.getElementById(options.searchId) : null;
    const filterGroup = options.filterGroupId ? document.getElementById(options.filterGroupId) : null;
    const pager = options.pagerId ? document.getElementById(options.pagerId) : null;
    const count = options.countId ? document.getElementById(options.countId) : null;
    const pageSize = options.pageSize || 10;
    let page = 1;
    let filter = 'all';
    let query = '';

    function allRows() {
      return Array.prototype.slice.call(tbody.querySelectorAll('tr[data-row]'));
    }

    function filteredRows() {
      return allRows().filter(function (row) {
        const matchesFilter = filter === 'all' || row.getAttribute('data-status') === filter;
        const matchesQuery = !query || row.textContent.toLowerCase().indexOf(query) !== -1;
        return matchesFilter && matchesQuery;
      });
    }

    function renderPager(total) {
      if (!pager) return;
      const pages = Math.max(1, Math.ceil(total / pageSize));
      if (page > pages) page = pages;
      let html = '<button class="pager-btn" data-page="prev" ' + (page <= 1 ? 'disabled' : '') + '>‹</button>';
      const start = Math.max(1, page - 2);
      const end = Math.min(pages, start + 4);
      for (let i = start; i <= end; i++) {
        html += '<button class="pager-btn ' + (i === page ? 'active' : '') + '" data-page="' + i + '">' + i + '</button>';
      }
      html += '<button class="pager-btn" data-page="next" ' + (page >= pages ? 'disabled' : '') + '>›</button>';
      pager.innerHTML = html;
    }

    function render() {
      const rows = filteredRows();
      const total = rows.length;
      const pages = Math.max(1, Math.ceil(total / pageSize));
      if (page > pages) page = pages;
      const start = (page - 1) * pageSize;
      const visible = rows.slice(start, start + pageSize);

      allRows().forEach(function (row) { row.style.display = 'none'; });
      visible.forEach(function (row) { row.style.display = ''; });

      let emptyRow = tbody.querySelector('tr[data-empty]');
      if (!emptyRow) {
        emptyRow = document.createElement('tr');
        emptyRow.setAttribute('data-empty', '1');
        emptyRow.innerHTML = '<td class="table-empty" colspan="' + (options.colspan || 8) + '">'
          + '<strong>Nothing here yet</strong>No records match the current filters.</td>';
        tbody.appendChild(emptyRow);
      }
      emptyRow.style.display = total === 0 ? '' : 'none';

      if (count) count.textContent = total + (total === 1 ? ' record' : ' records');
      renderPager(total);
    }

    if (search) {
      search.addEventListener('input', function () {
        query = search.value.trim().toLowerCase();
        page = 1;
        render();
      });
    }

    if (filterGroup) {
      filterGroup.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-filter]');
        if (!btn) return;
        filterGroup.querySelectorAll('[data-filter]').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        filter = btn.getAttribute('data-filter');
        page = 1;
        render();
      });
    }

    if (pager) {
      pager.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-page]');
        if (!btn || btn.disabled) return;
        const value = btn.getAttribute('data-page');
        if (value === 'prev') page = Math.max(1, page - 1);
        else if (value === 'next') page = page + 1;
        else page = parseInt(value, 10);
        render();
      });
    }

    render();
    return { refresh: function () { page = 1; render(); }, render: render };
  }

  function initFilterTabs(groupId, onChange) {
    const group = document.getElementById(groupId);
    if (!group) return;
    group.addEventListener('click', function (event) {
      const btn = event.target.closest('[data-filter]');
      if (!btn) return;
      group.querySelectorAll('[data-filter]').forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');
      if (onChange) onChange(btn.getAttribute('data-filter'));
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
    initClock();
    initSummary();
  });

  window.Admin = {
    renderAreaChart, renderDonut, animateCounter, initTable, initFilterTabs,
    refreshSummary,
  };
})();
