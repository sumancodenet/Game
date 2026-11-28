<?php
// admin/settings.php — Platform configuration and admin security
$pageTitle = 'Settings';
$pageSub = 'Platform configuration and admin account management';
$activeAdminNav = 'settings';
require_once __DIR__ . '/includes/head.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Platform settings</h1>
    <p class="page-intro-sub">Configure game rules, deposit/withdrawal limits and system defaults.</p>
  </div>
</div>

<div class="panel anim-up delay-1">
  <form class="settings-layout">
    <div class="settings-card">
      <div class="settings-section-head"><span class="settings-section-icon"><?= icon('settings', 'icon', 18) ?></span><span class="settings-section-title">Game rules</span></div>
      <div class="form-grid">
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Minimum bet</strong>
            <input class="input" id="setting-min-bet" type="number" min="0" step="1" value="<?= setting($pdo, 'min_bet', 10) ?>" data-key="min_bet">
          </div>
          <div>
            <strong class="settings-row-info">Maximum bet</strong>
            <input class="input" id="setting-max-bet" type="number" min="0" step="1" value="<?= setting($pdo, 'max_bet', 10000) ?>" data-key="max_bet">
          </div>
        </div>
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Round duration</strong>
            <input class="input" id="setting-round-duration" type="number" min="15" max="600" step="15" value="<?= setting($pdo, 'round_duration', 60) ?>" data-key="round_duration"> seconds
          </div>
          <div>
            <strong class="settings-row-info">Profit mode</strong>
            <select class="select" id="setting-profit-mode">
              <option value="on" <?= (string)setting($pdo, 'profit_mode', 'on') === 'on' ? 'selected' : '' ?>>On</option>
              <option value="off" <?= (string)setting($pdo, 'profit_mode', 'on') !== 'on' ? 'selected' : '' ?>>Off</option>
            </select>
          </div>
        </div>
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Minimum profit</strong>
            <input class="input" id="setting-min-profit" type="number" min="1" step="1" value="<?= setting($pdo, 'min_profit', 1) ?>" data-key="min_profit">
          </div>
          <div>
            <strong class="settings-row-info">Top probability</strong>
            <input class="input" id="setting-profit-prob" type="number" min="0" max="1" step="0.01" value="<?= setting($pdo, 'profit_top_probability', 0.7) ?>" data-key="profit_top_probability">
          </div>
        </div>
      </div>
    </div>

    <div class="settings-card">
      <div class="settings-section-head"><span class="settings-section-icon"><?= icon('dollar', 'icon', 18) ?></span><span class="settings-section-title">Wallet limits</span></div>
      <div class="form-grid">
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Minimum deposit</strong>
            <input class="input" id="setting-min-deposit" type="number" min="0" step="100" value="<?= setting($pdo, 'min_deposit', 100) ?>" data-key="min_deposit">
          </div>
          <div>
            <strong class="settings-row-info">Maximum deposit</strong>
            <input class="input" id="setting-max-deposit" type="number" min="0" step="100" value="<?= setting($pdo, 'max_deposit', 100000) ?>" data-key="max_deposit">
          </div>
        </div>
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Minimum withdraw</strong>
            <input class="input" id="setting-min-withdraw" type="number" min="0" step="100" value="<?= setting($pdo, 'min_withdraw', 100) ?>" data-key="min_withdraw">
          </div>
          <div>
            <strong class="settings-row-info">Maximum withdraw</strong>
            <input class="input" id="setting-max-withdraw" type="number" min="0" step="100" value="<?= setting($pdo, 'max_withdraw', 50000) ?>" data-key="max_withdraw">
          </div>
        </div>
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">UPI ID</strong>
            <input class="input" id="setting-upi-id" type="text" value="<?= setting($pdo, 'upi_id', 'luckyX@upi') ?>" data-key="upi_id">
          </div>
          <div>
            <strong class="settings-row-info">Merchant name</strong>
            <input class="input" id="setting-merchant-name" type="text" value="<?= setting($pdo, 'merchant_name', 'LuckyX Gaming') ?>" data-key="merchant_name">
          </div>
        </div>
      </div>
    </div>

    <div class="settings-card">
      <div class="settings-section-head"><span class="settings-section-icon"><?= icon('globe', 'icon', 18) ?></span><span class="settings-section-title">System identity</span></div>
      <div class="form-grid">
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Site name</strong>
            <input class="input" id="setting-site-name" type="text" value="<?= setting($pdo, 'site_name', 'LuckyX') ?>" data-key="site_name">
          </div>
          <div>
            <strong class="settings-row-info">Support email</strong>
            <input class="input" id="setting-support-email" type="email" value="<?= setting($pdo, 'support_email', 'support@luckyX.example') ?>" data-key="support_email">
          </div>
        </div>
        <div class="settings-row">
          <div>
            <strong class="settings-row-info">Maintenance mode</strong>
            <select class="select" id="setting-maintenance-mode">
              <option value="off" <?= (string)setting($pdo, 'maintenance_mode', 'off') === 'off' ? 'selected' : '' ?>>Off</option>
              <option value="on" <?= (string)setting($pdo, 'maintenance_mode', 'off') !== 'off' ? 'selected' : '' ?>>On</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <div class="save-bar">
      <div class="save-bar-text"><strong>Save changes</strong> updating settings...</div>
      <button class="btn btn-primary" type="button" id="settings-save">Save all</button>
    </div>
  </form>
</div>

<script>
(function () {
  'use strict';

  const allowedKeys = ['min_bet', 'max_bet', 'round_duration', 'profit_mode', 'min_profit', 'profit_top_probability', 'min_deposit', 'max_deposit', 'min_withdraw', 'max_withdraw', 'upi_id', 'merchant_name', 'site_name', 'support_email', 'maintenance_mode'];

  async function saveSettings() {
    const btn = document.getElementById('settings-save');
    setLoading(btn, true);
    const updated = {};

    // Read all input values and validate
    const read = (id) => { const v = document.getElementById(id); return v ? v.value : ''; };

    for (const key of allowedKeys) {
      const val = read('setting-' + key);
      if (val === '') continue;

      // Numeric validation
      if (in_array(key, ['min_bet', 'max_bet', 'round_duration', 'min_profit', 'min_deposit', 'max_deposit', 'min_withdraw', 'max_withdraw'], true)) {
        const n = parseFloat(val);
        if (!isFinite(n) || n < 0) { showToast(key + ' must be positive', 'error'); setLoading(btn, false); return; }
        if (key === 'round_duration' && (n < 15 || n > 600)) { showToast('Round duration must be 15–600 seconds', 'error'); setLoading(btn, false); return; }
        updated[key] = String(n);
        continue;
      }
      if (key === 'profit_top_probability') {
        const n = parseFloat(val);
        if (!isFinite(n) || n < 0 || n > 1) { showToast('Profit probability must be 0–1', 'error'); setLoading(btn, false); return; }
        updated[key] = String(n);
        continue;
      }
      if (key === 'profit_mode' || key === 'maintenance_mode') {
        if (val !== 'on' && val !== 'off') { showToast(key + ' must be on or off', 'error'); setLoading(btn, false); return; }
        updated[key] = val;
        continue;
      }
      // String fields with length check
      if (key === 'upi_id' || key === 'merchant_name' || key === 'site_name') {
        if (val.length > 120) { showToast(key + ' too long', 'error'); setLoading(btn, false); return; }
        if (val === '') { continue; }
        updated[key] = val;
        continue;
      }
      if (key === 'support_email') {
        if (!val || !val.includes('@')) { showToast('Valid email required', 'error'); setLoading(btn, false); return; }
        updated[key] = val;
        continue;
      }
    }

    if (Object.keys(updated).length === 0) { showToast('No valid changes detected', 'warning'); setLoading(btn, false); return; }

    const data = await api('/admin/settings', { settings: updated });
    setLoading(btn, false);
    if (data && data.success) {
      showToast('Settings saved', 'success');
      // Update the UI values to reflect what was saved
      for (const key of Object.keys(updated)) {
        const el = document.querySelector('[data-key="' + key + '"]');
        if (el) el.value = updated[key];
      }
    } else {
      showToast((data && data.message) || 'Save failed', 'error');
    }
  }

  document.getElementById('settings-save').addEventListener('click', saveSettings);
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>