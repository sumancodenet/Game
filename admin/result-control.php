<?php
// admin\result-control.php — Force next round result
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') header('Location: /Game/admin/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Result Control — Admin</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="admin-container">
  <div class="admin-header">
    <h1>Result Control</h1>
    <a href="/Game/admin/dashboard.php" class="btn btn-brand" style="padding:8px 14px;font-size:13px;">← Back</a>
  </div>
  <div style="display:grid;grid-template-columns:1.2fr 0.8fr;gap:24px;">
    <div class="stat-card">
      <div style="font-size:12px;font-weight:700;color:var(--muted);margin-bottom:16px;">Pick a number (0-9)</div>
      <div style="display:grid;grid-template-columns:repeat(5,1fr);gap:8px;" id="number-buttons"></div>
      <div style="margin-top:14px;padding:10px;background:#FEF4E8;border-radius:8px;font-size:12px;color:#F5A64B;">
        The override applies to the next round only and clears automatically after the result is declared.
      </div>
    </div>
    <div class="stat-card">
      <div style="font-size:12px;font-weight:700;color:var(--muted);margin-bottom:16px;">Preview & Apply</div>
      <div style="background:#F2EFFA;border-radius:16px;padding:20px;text-align:center;">
        <div id="preview-number" style="width:60px;height:60px;border-radius:20px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:24px;margin:0 auto 16px;background:#7964F5;">5</div>
        <div style="display:flex;gap:8px;justify-content:center;margin-bottom:8px;">
          <span id="preview-color" class="badge" style="padding:4px 12px;">Green</span>
          <span id="preview-size" class="badge badge-neutral" style="padding:4px 12px;">Small</span>
        </div>
        <p id="preview-text" style="font-size:11px;color:var(--muted);margin-bottom:16px;">Number 5 · Green · Small</p>
        <div style="display:flex;gap:8px;">
          <button class="btn btn-outline" style="flex:1;" onclick="clearResult()">Clear</button>
          <button class="btn btn-brand" style="flex:1;" onclick="forceResult()">Force Result</button>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
let selectedNum = 5;
const btnsContainer = document.getElementById('number-buttons');
for (let i = 0; i <= 9; i++) {
  const b = document.createElement('button');
  b.textContent = i;
  b.className = i === selectedNum ? 'btn-brand' : 'btn btn-outline';
  b.style.padding = '14px 8px';
  b.style.fontSize = '18px';
  b.style.fontWeight = '700';
  b.onclick = () => { selectedNum = i; updatePreview(); document.querySelectorAll('#number-buttons button').forEach(x => x.className = i === selectedNum ? 'btn-brand' : 'btn btn-outline'); b.className = 'btn-brand'; };
  btnsContainer.appendChild(b);
}
function getColor(n) { return n === 0 || n === 5 ? 'violet' : n % 2 === 0 ? 'red' : 'green'; }
function getSize(n) { return n >= 5 ? 'big' : 'small'; }
function updatePreview() {
  const color = getColor(selectedNum);
  const size = getSize(selectedNum);
  document.getElementById('preview-number').textContent = selectedNum;
  document.getElementById('preview-number').style.background = colorHex(color);
  document.getElementById('preview-color').textContent = color;
  document.getElementById('preview-color').className = 'badge ' + {green:'badge-success',red:'badge-danger',violet:'badge-neutral'}[color];
  document.getElementById('preview-size').textContent = size;
  document.getElementById('preview-text').textContent = `Number ${selectedNum} · ${color} · ${size}`;
}
async function forceResult() {
  const color = getColor(selectedNum);
  const size = getSize(selectedNum);
  const d = await api('/admin/result-control', { gameType: 'color_prediction', result: { number: selectedNum, color, size } });
  if (d.success) { showToast('Result override saved for next round.'); }
  else showToast(d.message || 'Failed', 'error');
}
async function clearResult() {
  const d = await api('/admin/result-control', { gameType: 'color_prediction' }, 'DELETE');
  if (d.success) { showToast('Forced result cleared.'); }
  else showToast(d.message || 'Failed', 'error');
}
updatePreview();
</script>
</body>
</html>