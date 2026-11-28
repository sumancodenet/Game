<?php
// user\login.php — User login page
require_once __DIR__ . '/../config/session.php';
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /Game/user/login.php');
    exit;
}
if (!empty($_SESSION['user_id'])) header('Location: /Game/user/home.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — WinX</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
</head>
<body>
<div class="container">
  <div class="page active" id="login-page">
    <div class="card" style="max-width:340px;margin:40px auto;padding:32px 24px;">
      <h2 style="text-align:center;margin-bottom:24px;color:var(--text);">Welcome back</h2>
      <div style="display:flex;gap:8px;margin-bottom:20px;">
        <button onclick="switchTab('login')" id="tab-login" class="btn btn-brand" style="flex:1;padding:10px;">Login</button>
        <button onclick="switchTab('register')" id="tab-register" class="btn btn-outline" style="flex:1;padding:10px;">Register</button>
      </div>
      <form id="login-form" style="display:block;">
        <div style="margin-bottom:16px;">
          <label style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;">Email / Username</label>
          <input type="text" name="login" placeholder="Enter email or username" required>
        </div>
        <div style="margin-bottom:20px;">
          <label style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;">Password</label>
          <input type="password" name="password" placeholder="Enter password" required>
        </div>
        <button type="submit" class="btn btn-brand btn-block" style="font-size:16px;">Login</button>
      </form>
      <form id="register-form" style="display:none;margin-top:20px;">
        <div style="margin-bottom:16px;">
          <label style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;">Username</label>
          <input type="text" name="username" placeholder="Choose username" required>
        </div>
        <div style="margin-bottom:16px;">
          <label style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;">Email</label>
          <input type="email" name="email" placeholder="Enter email" required>
        </div>
        <div style="margin-bottom:16px;">
          <label style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;">Phone (optional)</label>
          <input type="text" name="phone" placeholder="Enter phone">
        </div>
        <div style="margin-bottom:20px;">
          <label style="display:block;font-size:12px;color:var(--muted);margin-bottom:6px;">Password</label>
          <input type="password" name="password" placeholder="Create password" required>
        </div>
        <button type="submit" class="btn btn-brand btn-block" style="font-size:16px;">Create Account</button>
      </form>
      <p style="text-align:center;margin-top:16px;font-size:12px;color:var(--muted);">18+ only. Play responsibly.</p>
    </div>
  </div>
</div>
<div id="toast-root"></div>
<script src="/Game/assets/js/app.js"></script>
<script>
function switchTab(tab) {
  document.getElementById('tab-login').className = tab === 'login' ? 'btn btn-brand' : 'btn btn-outline';
  document.getElementById('tab-register').className = tab === 'register' ? 'btn btn-brand' : 'btn btn-outline';
  document.getElementById('login-form').style.display = tab === 'login' ? 'block' : 'none';
  document.getElementById('register-form').style.display = tab === 'register' ? 'block' : 'none';
}
document.getElementById('login-form').onsubmit = async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  const d = await api('/user/auth', { action: 'login', email: fd.get('login'), password: fd.get('password') });
  if (d.success) { showToast('Login successful'); setTimeout(() => location.href = '/Game/user/home.php', 800); }
  else showToast(d.message || 'Login failed', 'error');
};
document.getElementById('register-form').onsubmit = async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  const d = await api('/user/auth', { action: 'register', username: fd.get('username'), email: fd.get('email'), phone: fd.get('phone'), password: fd.get('password') });
  if (d.success) { showToast('Account created'); setTimeout(() => location.href = '/Game/user/home.php', 800); }
  else showToast(d.message || 'Register failed', 'error');
};
</script>
</body>
</html>