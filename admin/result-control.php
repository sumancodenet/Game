<?php
// admin/result-control.php — Forced result and round control
$pageTitle = 'Result control';
$pageSub = 'Force or clear round results, apply numbers to upcoming rounds';
$activeAdminNav = 'result-control';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Result control</h1>
    <p class="page-intro-sub">Force outcomes and manage live rounds.</p>
  </div>
  <div class="page-intro-actions">
    <a class="btn btn-ghost btn-sm" href="/Game/admin/dashboard.php"><?= icon('dashboard', 'icon icon-sm') ?> Back</a>
  </div>
</div>

<div class="panel anim-up delay-1">
  <form class="result-layout">
    <div class="panel-head">
      <div>
        <div class="panel-title">Forced result for next round</div>
        <div class="panel-sub" id="result-notes">Leave blank to use normal result generation.</div>
      </div>
      <div class="panel-actions">
        <button class="btn btn-primary" type="button" id="apply-now" <?= !isset($_GET['forced']) ? 'disabled' : '' ?>>
          <?= icon('play', 'icon icon-sm') ?> Apply now and settle</button>
        <button class="btn btn-ghost" type="button" id="clear-forced"><?= icon('delete', 'icon icon-sm') ?> Clear forced result</button>
      </div>
    </div>

    <div class="number-picker">
      <?php foreach (['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'] as $num): ?>
        <div class="picker-tile<?= isset($forced['number']) && $forced['number'] == $num ? ' active' : '' ?>"
             data-number="<?= $num ?>">
          <span class="num"><?= $num ?></span>
          <span class="tone"></span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="preview-card">
      <div class="preview-ball-wrap"><span class="preview-ball" id="preview-ball">?</span></div>
      <div class="preview-meta">
        <span class="preview-color" id="preview-color">—</span>
        <span class="preview-size" id="preview-size">—</span>
      </div>
      <div class="preview-note" id="preview-note">Awaiting selection...</div>
    </div>
  </form>
</div>

<div class="forced-status active" id="forced-status">
  <svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
  <span>Forced result active: <strong id="forced-number">#--</strong> · <span id="forced-color">Red</strong> · <span id="forced-size">Small</strong></span> — applies to the next settled round.</span>
</div>

<div class="panel anim-up delay-1" style="margin-top:24px;">
  <div class="panel-head">
    <div>
      <div class="panel-title">Recent results</div>
      <span class="badge badge-brand">Last 10</span>
    </div>
    <a class="section-link" href="/Game/admin/result-control.php">View all <?= icon('chevron-right', 'icon icon-xs') ?></a>
  </div>
  <div class="panel-body">
    <div class="h-scroll" id="recent-results">
      <span class="fs-11 text-muted">Loading…</span>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  function loadForced() {
    request('/admin/resultControl?forced=1').then(function (data) {
      if (!data || !data.success) return;
      const forced = data.forced;
      const forcedEl = document.getElementById('forced-status');
      if (forced && forced.number !== undefined) {
        forcedEl.classList.add('active');
        document.getElementById('forced-number').textContent = '#' + forced.number;
        document.getElementById('forced-color').textContent = forced.color || '—';
        document.getElementById('forced-size').textContent = forced.size || '—';
        document.getElementById('apply-now').disabled = false;
      } else {
        forcedEl.classList.remove('active');
        document.getElementById('forced-number').textContent = '--';
        document.getElementById('forced-color').textContent = '—';
        document.getElementById('forced-size').textContent = '—';
        document.getElementById('apply-now').disabled = true;
      }
    });
  }

  function loadRecent() {
    request('/admin/resultControl').then(function (data) {
      if (!data || !data.success) return;
      const recent = data.recent || [];
      const wrap = document.getElementById('recent-results');
      if (recent.length === 0) {
        wrap.innerHTML = '<span class="fs-11 text-muted">No completed rounds yet.</span>';
        return;
      }
      wrap.innerHTML = recent.slice(0, 10).map(function (r) {
        return '<span class="ball ball-sm ' + WX.ballClass(r.result.color) + '" title="Round ' + r.round_no + '">' + esc(r.result.number) + '</span>';
      }).join('');
      document.getElementById('color-red').textContent = data.color_mix.red || 0;
      document.getElementById('color-green').textContent = data.color_mix.green || 0;
      document.getElementById('color-violet').textContent = data.color_mix.violet || 0;
      const total = (data.color_mix.red || 0) + (data.color_mix.green || 0) + (data.color_mix.violet || 0);
      document.getElementById('color-total').textContent = total + ' rounds';
      const redPct = total ? Math.round((data.color_mix.red / total) * 100) : 0;
      document.getElementById('color-red-pct').textContent = redPct + '%';
      if (!total) return;
      const redDeg = (data.color_mix.red / total) * 360;
      const greenDeg = redDeg + (data.color_mix.green / total) * 360;
      document.getElementById('color-donut').style.background = 'conic-gradient(var(--red) 0deg ' + redDeg + 'deg, var(--green) ' + redDeg + 'deg ' + greenDeg + 'deg, var(--violet) ' + greenDeg + 'deg 360deg)';
    });
  }

  async function applyNow() {
    const btn = document.getElementById('apply-now');
    setLoading(btn, true);
    const data = await api('/admin/resultControl', { action: 'apply-now' });
    setLoading(btn, false);
    if (data && data.success) {
      showToast('Round settled with result ' + data.result.number + ' (' + data.result.color + ' / ' + data.result.size + ')', 'success');
      loadForced();
      loadRecent();
    } else {
      showToast((data && data.message) || 'Apply failed', 'error');
    }
  }

  async function clearForced() {
    const data = await api('/admin/resultControl', { action: 'clear' });
    if (data && data.success) {
      showToast('Forced result cleared', 'success');
      loadForced();
      loadRecent();
    } else {
      showToast((data && data.message) || 'Clear failed', 'error');
    }
  }

  function selectNumber(num) {
    // Update UI
    document.querySelectorAll('.picker-tile').forEach(function (el) { el.classList.remove('active'); });
    event.target.closest('.picker-tile').classList.add('active');
    document.getElementById('preview-ball').textContent = num;
    document.getElementById('preview-note').textContent = 'Result: #' + num;

    // Build result from roundEngine helper
    const result = resultForNumber(num);
    document.getElementById('preview-color').textContent = result.color;
    document.getElementById('preview-size').textContent = result.size;
    document.querySelector('.picker-tile.active .tone').innerHTML = '<svg class="icon icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>';
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadForced();
    loadRecent();

    // Color picker tiles
    document.querySelectorAll('.picker-tile').forEach(function (el) {
      el.addEventListener('click', function () { selectNumber(el.getAttribute('data-number')); });
    });

    document.getElementById('apply-now').addEventListener('click', applyNow);
    document.getElementById('clear-forced').addEventListener('click', clearForced);
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>