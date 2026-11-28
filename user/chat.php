<?php
// user\chat.php — Global chat
require_once __DIR__ . '/../config/session.php';
if (empty($_SESSION['user_id'])) header('Location: /Game/user/login.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Chat — WinX</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="page active" id="chat-page">
    <header style="padding:16px;color:var(--text);">
      <button onclick="history.back()" style="background:none;border:none;font-size:18px;color:var(--muted);">←</button>
      <h1 style="font-size:20px;font-weight:800;display:inline;margin-left:12px;">Chat</h1>
    </header>
    <div style="padding:16px;">
      <div id="chat-messages" style="background:#fff;border-radius:16px;padding:14px;height:60vh;overflow-y:auto;display:flex;flex-direction:column;gap:10px;margin-bottom:16px;box-shadow:0 2px 8px rgba(0,0,0,0.05);">
        <p style="text-align:center;color:var(--muted);font-size:12px;">No messages yet</p>
      </div>
      <div style="display:flex;gap:8px;">
        <input type="text" id="chat-input" placeholder="Type a message..." style="flex:1;padding:12px 16px;border:2px solid #E6E0F8;border-radius:12px;font-size:14px;outline:none;">
        <button onclick="sendMsg()" class="btn-brand" style="padding:12px 20px;font-size:14px;">Send</button>
      </div>
    </div>
  </div>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
async function loadMsgs() {
  const d = await request('/user/history?action=chat-messages');
  const c = document.getElementById('chat-messages');
  c.innerHTML = '';
  if (!d.success || !d.messages.length) {
    c.innerHTML = '<p style="text-align:center;color:var(--muted);font-size:12px;">No messages yet</p>';
    return;
  }
  d.messages.forEach(m => {
    const div = document.createElement('div');
    div.style.padding = '8px 12px';
    div.style.background = '#F7F5FE';
    div.style.borderRadius = '10px';
    div.style.fontSize = '13px';
    div.innerHTML = `<strong style="color:#7964F5;">${m.username}</strong>: ${m.message}`;
    c.appendChild(div);
  });
  c.scrollTop = c.scrollHeight;
}
function sendMsg() {
  const input = document.getElementById('chat-input');
  const msg = input.value.trim();
  if (!msg) return;
  api('/user/history', { action: 'chat-send', message: msg }).then(d => {
    if (d.success) {
      input.value = '';
      loadMsgs();
    }
  });
}
setInterval(loadMsgs, 3000);
loadMsgs();
document.getElementById('chat-input').addEventListener('keypress', e => { if (e.key === 'Enter') sendMsg(); });
</script>
</body>
</html>