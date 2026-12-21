<?php
// admin/settings.php — Platform configuration and admin security
$pageTitle = 'Settings';
$pageSub = 'Platform configuration and admin account management';
$activeAdminNav = 'settings';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/../config/db.php';
?>
<div class="page-intro anim-up">
  <div>
    <h1 class="page-intro-title">Platform settings</h1>
    <p class="page-intro-sub">Configure game rules, deposit/withdrawal limits and system defaults.</p>
  </div>
</div>

<form class="settings-layout" id="settings-form">
  <!-- Game rules -->
  <div class="panel anim-up delay-1" style="margin-bottom:16px;">
    <div class="panel-head">
      <div class="panel-title"><?= icon('gamepad', 'icon icon-sm') ?> Game rules</div>
    </div>
    <div style="padding:16px;display:grid;gap:14px;">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-min-bet">Minimum bet</label>
          <input class="input" id="setting-min-bet" type="number" min="0" step="1" value="<?= setting($pdo, 'min_bet', 10) ?>" data-key="min_bet">
        </div>
        <div class="field">
          <label class="label" for="setting-max-bet">Maximum bet</label>
          <input class="input" id="setting-max-bet" type="number" min="0" step="1" value="<?= setting($pdo, 'max_bet', 10000) ?>" data-key="max_bet">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-round-duration">Round duration (seconds)</label>
          <input class="input" id="setting-round-duration" type="number" min="15" max="600" step="15" value="<?= setting($pdo, 'round_duration', 60) ?>" data-key="round_duration">
        </div>
        <div class="field">
          <label class="label" for="setting-profit-mode">Profit mode</label>
          <select class="select" id="setting-profit-mode" data-key="profit_mode">
            <option value="on" <?= (string)setting($pdo, 'profit_mode', 'on') === 'on' ? 'selected' : '' ?>>On</option>
            <option value="off" <?= (string)setting($pdo, 'profit_mode', 'on') !== 'on' ? 'selected' : '' ?>>Off</option>
          </select>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-min-profit">Minimum profit</label>
          <input class="input" id="setting-min-profit" type="number" min="1" step="1" value="<?= setting($pdo, 'min_profit', 1) ?>" data-key="min_profit">
        </div>
        <div class="field">
          <label class="label" for="setting-profit-prob">Top probability (0–1)</label>
          <input class="input" id="setting-profit-prob" type="number" min="0" max="1" step="0.01" value="<?= setting($pdo, 'profit_top_probability', 0.7) ?>" data-key="profit_top_probability">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-coinflip-duration">Coin flip duration (seconds)</label>
          <input class="input" id="setting-coinflip-duration" type="number" min="10" max="300" step="5" value="<?= setting($pdo, 'coinflip_duration', 30) ?>" data-key="coinflip_duration">
        </div>
        <div class="field">
          <label class="label" for="setting-coinflip-max-players">Coin flip max players</label>
          <input class="input" id="setting-coinflip-max-players" type="number" min="2" max="500" step="1" value="<?= setting($pdo, 'coinflip_max_players', 30) ?>" data-key="coinflip_max_players">
        </div>
      </div>
      <div class="fs-11 text-muted" style="margin-top:4px;">Aviator</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-aviator-betting-duration">Betting window (seconds)</label>
          <input class="input" id="setting-aviator-betting-duration" type="number" min="5" max="60" step="1" value="<?= setting($pdo, 'aviator_betting_duration', 10) ?>" data-key="aviator_betting_duration">
        </div>
        <div class="field">
          <label class="label" for="setting-aviator-result-pause">Result pause (seconds)</label>
          <input class="input" id="setting-aviator-result-pause" type="number" min="2" max="30" step="1" value="<?= setting($pdo, 'aviator_result_pause', 5) ?>" data-key="aviator_result_pause">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-aviator-house-edge">House edge (0–0.2)</label>
          <input class="input" id="setting-aviator-house-edge" type="number" min="0" max="0.2" step="0.01" value="<?= setting($pdo, 'aviator_house_edge', 0.03) ?>" data-key="aviator_house_edge">
        </div>
        <div class="field">
          <label class="label" for="setting-aviator-growth-rate">Growth rate (0.02–0.3)</label>
          <input class="input" id="setting-aviator-growth-rate" type="number" min="0.02" max="0.3" step="0.01" value="<?= setting($pdo, 'aviator_growth_rate', 0.09) ?>" data-key="aviator_growth_rate">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-aviator-max-multiplier">Max crash multiplier</label>
          <input class="input" id="setting-aviator-max-multiplier" type="number" min="2" max="1000" step="1" value="<?= setting($pdo, 'aviator_max_multiplier', 100) ?>" data-key="aviator_max_multiplier">
        </div>
        <div class="field">
          <label class="label" for="setting-aviator-forced-crash">Forced next crash (×) — blank = random</label>
          <input class="input" id="setting-aviator-forced-crash" type="number" min="1" max="1000" step="0.01" value="<?= setting($pdo, 'aviator_forced_crash', '') ?>" data-key="aviator_forced_crash">
        </div>
      </div>
    </div>
  </div>

  <!-- Wallet limits -->
  <div class="panel anim-up delay-2" style="margin-bottom:16px;">
    <div class="panel-head">
      <div class="panel-title"><?= icon('wallet', 'icon icon-sm') ?> Wallet limits</div>
    </div>
    <div style="padding:16px;display:grid;gap:14px;">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-min-deposit">Minimum deposit</label>
          <input class="input" id="setting-min-deposit" type="number" min="0" step="100" value="<?= setting($pdo, 'min_deposit', 100) ?>" data-key="min_deposit">
        </div>
        <div class="field">
          <label class="label" for="setting-max-deposit">Maximum deposit</label>
          <input class="input" id="setting-max-deposit" type="number" min="0" step="100" value="<?= setting($pdo, 'max_deposit', 100000) ?>" data-key="max_deposit">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-min-withdraw">Minimum withdraw</label>
          <input class="input" id="setting-min-withdraw" type="number" min="0" step="100" value="<?= setting($pdo, 'min_withdraw', 100) ?>" data-key="min_withdraw">
        </div>
        <div class="field">
          <label class="label" for="setting-max-withdraw">Maximum withdraw</label>
          <input class="input" id="setting-max-withdraw" type="number" min="0" step="100" value="<?= setting($pdo, 'max_withdraw', 50000) ?>" data-key="max_withdraw">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-withdraw-window-start">Withdrawal window start</label>
          <input class="input" id="setting-withdraw-window-start" type="time" value="<?= e(setting($pdo, 'withdraw_window_start', '')) ?>" data-key="withdraw_window_start">
        </div>
        <div class="field">
          <label class="label" for="setting-withdraw-window-end">Withdrawal window end</label>
          <input class="input" id="setting-withdraw-window-end" type="time" value="<?= e(setting($pdo, 'withdraw_window_end', '')) ?>" data-key="withdraw_window_end">
        </div>
      </div>
      <div class="input-hint" style="margin-top:-6px;">Leave both times empty for 24/7 withdrawals. Outside this window players see “Bank server is down” with a countdown.</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-withdraw-fee">Withdrawal charge (%)</label>
          <input class="input" id="setting-withdraw-fee" type="number" min="0" max="20" step="0.1" value="<?= e(setting($pdo, 'withdraw_fee_percent', 0)) ?>" data-key="withdraw_fee_percent">
        </div>
        <div></div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-upi-id">UPI ID</label>
          <input class="input" id="setting-upi-id" type="text" value="<?= setting($pdo, 'upi_id', 'luckyX@upi') ?>" data-key="upi_id">
        </div>
        <div class="field">
          <label class="label" for="setting-merchant-name">Merchant name</label>
          <input class="input" id="setting-merchant-name" type="text" value="<?= setting($pdo, 'merchant_name', 'LuckyX Gaming') ?>" data-key="merchant_name">
        </div>
      </div>
    </div>
  </div>

  <!-- System identity -->
  <div class="panel anim-up delay-3" style="margin-bottom:16px;">
    <div class="panel-head">
      <div class="panel-title"><?= icon('globe', 'icon icon-sm') ?> System identity</div>
    </div>
    <div style="padding:16px;display:grid;gap:14px;">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-site-name">Site name</label>
          <input class="input" id="setting-site-name" type="text" value="<?= setting($pdo, 'site_name', 'LuckyX') ?>" data-key="site_name">
        </div>
        <div class="field">
          <label class="label" for="setting-support-email">Support email</label>
          <input class="input" id="setting-support-email" type="email" value="<?= setting($pdo, 'support_email', 'support@luckyX.example') ?>" data-key="support_email">
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
        <div class="field">
          <label class="label" for="setting-maintenance-mode">Maintenance mode</label>
          <select class="select" id="setting-maintenance-mode" data-key="maintenance_mode">
            <option value="off" <?= (string)setting($pdo, 'maintenance_mode', 'off') === 'off' ? 'selected' : '' ?>>Off</option>
            <option value="on" <?= (string)setting($pdo, 'maintenance_mode', 'off') !== 'off' ? 'selected' : '' ?>>On</option>
          </select>
        </div>
        <div></div>
      </div>
    </div>
  </div>

  <div class="save-bar" style="position:sticky;bottom:0;background:var(--surface);padding:12px 16px;border-top:1px solid var(--line);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:8px;">
    <div class="save-bar-text" style="font-size:12px;color:var(--muted);"><strong style="color:var(--text);">Save changes</strong> — updating settings...</div>
    <button class="btn btn-primary" type="button" id="settings-save"><?= icon('save','icon icon-sm') ?> Save all</button>
  </div>
</form>

<script>
(function () {
  'use strict';

  const allowedKeys = ['min_bet', 'max_bet', 'round_duration', 'coinflip_duration', 'coinflip_max_players', 'aviator_betting_duration', 'aviator_result_pause', 'aviator_house_edge', 'aviator_growth_rate', 'aviator_max_multiplier', 'aviator_forced_crash', 'profit_mode', 'min_profit', 'profit_top_probability', 'min_deposit', 'max_deposit', 'min_withdraw', 'max_withdraw', 'withdraw_window_start', 'withdraw_window_end', 'withdraw_fee_percent', 'upi_id', 'merchant_name', 'site_name', 'support_email', 'maintenance_mode'];

  async function saveSettings() {
    const btn = document.getElementById('settings-save');
    setLoading(btn, true);
    const updated = {};
    const read = (key) => { const v = document.querySelector('[data-key="' + key + '"]'); return v ? v.value : ''; };

    for (const key of allowedKeys) {
      if (key === 'aviator_forced_crash') {
        const v = read(key);
        if (v !== '') {
          const fn = parseFloat(v);
          if (!isFinite(fn) || fn < 1 || fn > 1000) { showToast('Forced crash must be 1–1000x or blank', 'error'); setLoading(btn, false); return; }
        }
        updated[key] = v === '' ? '' : String(parseFloat(v));
        continue;
      }
      if (key === 'withdraw_window_start' || key === 'withdraw_window_end') {
        const v = read(key);
        if (v !== '' && !/^([01]\d|2[0-3]):[0-5]\d$/.test(v)) {
          showToast('Withdrawal window time must be HH:MM', 'error');
          setLoading(btn, false);
          return;
        }
        updated[key] = v; // empty is allowed: 24/7 withdrawals
        continue;
      }
      const val = read(key);
      if (val === '') continue;

      if (['min_bet', 'max_bet', 'round_duration', 'coinflip_duration', 'coinflip_max_players', 'aviator_betting_duration', 'aviator_result_pause', 'aviator_max_multiplier', 'min_profit', 'min_deposit', 'max_deposit', 'min_withdraw', 'max_withdraw', 'withdraw_fee_percent'].includes(key)) {
        const n = parseFloat(val);
        if (!isFinite(n) || n < 0) { showToast(key + ' must be positive', 'error'); setLoading(btn, false); return; }
        if (key === 'round_duration' && (n < 15 || n > 600)) { showToast('Round duration must be 15–600 seconds', 'error'); setLoading(btn, false); return; }
        if (key === 'coinflip_duration' && (n < 10 || n > 300)) { showToast('Coin flip duration must be 10–300 seconds', 'error'); setLoading(btn, false); return; }
        if (key === 'coinflip_max_players' && (n < 2 || n > 500)) { showToast('Coin flip max players must be 2–500', 'error'); setLoading(btn, false); return; }
        if (key === 'aviator_betting_duration' && (n < 5 || n > 60)) { showToast('Aviator betting window must be 5–60 seconds', 'error'); setLoading(btn, false); return; }
        if (key === 'aviator_result_pause' && (n < 2 || n > 30)) { showToast('Aviator result pause must be 2–30 seconds', 'error'); setLoading(btn, false); return; }
        if (key === 'aviator_max_multiplier' && (n < 2 || n > 1000)) { showToast('Aviator max multiplier must be 2–1000x', 'error'); setLoading(btn, false); return; }
        if (key === 'withdraw_fee_percent' && n > 20) { showToast('Withdrawal charge must be 0–20%', 'error'); setLoading(btn, false); return; }
        updated[key] = String(n);
        continue;
      }
      if (key === 'aviator_house_edge') {
        const n = parseFloat(val);
        if (!isFinite(n) || n < 0 || n > 0.2) { showToast('Aviator house edge must be 0–0.2', 'error'); setLoading(btn, false); return; }
        updated[key] = String(n);
        continue;
      }
      if (key === 'aviator_growth_rate') {
        const n = parseFloat(val);
        if (!isFinite(n) || n < 0.02 || n > 0.3) { showToast('Aviator growth rate must be 0.02–0.3', 'error'); setLoading(btn, false); return; }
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
      if (key === 'upi_id' || key === 'merchant_name' || key === 'site_name') {
        if (val.length > 120) { showToast(key + ' too long', 'error'); setLoading(btn, false); return; }
        if (val === '') continue;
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

    const wStart = updated.withdraw_window_start || '';
    const wEnd = updated.withdraw_window_end || '';
    if ((wStart === '') !== (wEnd === '')) {
      showToast('Set both withdrawal window times, or leave both empty for 24/7', 'warning');
      setLoading(btn, false);
      return;
    }

    const data = await api('/admin/settings', { settings: updated });
    setLoading(btn, false);
    if (data && data.success) {
      showToast('Settings saved', 'success');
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
