<?php
// admin\settings.php — Game settings
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Settings</h1>
    <a href="/Game/admin/dashboard.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">← Back</a>
  </div>
  <div class="stat-card">
    <form id="settings-form" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;">
      <div>
        <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px;">Round Duration (seconds)</label>
        <input type="number" name="round_duration" value="60" style="width:100%;padding:10px;border:2px solid #E6E0F8;border-radius:10px;font-size:13px;">
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px;">Min Bet</label>
        <input type="number" name="min_bet" value="10" style="width:100%;padding:10px;border:2px solid #E6E0F8;border-radius:10px;font-size:13px;">
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px;">Max Bet</label>
        <input type="number" name="max_bet" value="10000" style="width:100%;padding:10px;border:2px solid #E6E0F8;border-radius:10px;font-size:13px;">
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px;">Profit Mode</label>
        <select name="profit_mode" style="width:100%;padding:10px;border:2px solid #E6E0F8;border-radius:10px;font-size:13px;">
          <option value="on">On (Rigged / House Edge)</option>
          <option value="off">Off (Fair RNG)</option>
        </select>
      </div>
      <div>
        <label style="display:block;font-size:12px;font-weight:600;color:var(--muted);margin-bottom:6px;">Min Profit</label>
        <input type="number" name="min_profit" value="1" step="0.01" style="width:100%;padding:10px;border:2px solid #E6E0F8;border-radius:10px;font-size:13px;">
      </div>
      <div style="grid-column: 1 / -1;">
        <button type="submit" class="btn-brand btn-block">Save Settings</button>
      </div>
    </form>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
async function loadSettings() {
  const d = await request('/admin/settings');
  if (d.success) {
    const s = d.settings;
    const form = document.getElementById('settings-form');
    for (const key in s) {
      const input = form.elements[key];
      if (input) input.value = s[key];
    }
  }
}
document.getElementById('settings-form').onsubmit = async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  const settings = {};
  for (const [k, v] of fd.entries()) settings[k] = v;
  const d = await api('/admin/settings', { settings }, 'PUT');
  if (d.success) showToast('Settings saved');
  else showToast(d.message || 'Failed', 'error');
};
loadSettings();
</script>
</body>
</html>