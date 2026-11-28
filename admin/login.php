<?php
// admin\login.php — Admin login
require_once __DIR__ . '/../config/session.php';
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: /Game/admin/login.php');
    exit;
}
if (!empty($_SESSION['user_id']) && $_SESSION['user_role'] === 'admin') header('Location: /Game/admin/dashboard.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — WinX</title>
<link rel="stylesheet" href="/Game/assets/css/style.css">
<style>
body { display:flex; align-items:center; justify-content:center; min-height:100vh; background:linear-gradient(to bottom right,#1e1b4b,#3b346b); }
.admin-login-card { background:#fff; padding:40px 32px; border-radius:20px; width:100%; max-width:400px; box-shadow:0 20px 60px rgba(0,0,0,0.4); }
.admin-login-card h2 { text-align:center; margin-bottom:8px; font-size:24px; color:var(--text); }
.admin-login-card p { text-align:center; color:var(--muted); font-size:13px; margin-bottom:24px; }
.admin-login-card input { margin-bottom:16px; }
.admin-login-card .btn-brand { width:100%; font-size:16px; }
</style>
</head>
<body>
<div class="admin-login-card">
  <h2>Admin Panel</h2>
  <p>Sign in to manage the gaming platform</p>
  <form id="admin-login-form">
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" class="btn-brand btn-block">Sign In</button>
  </form>
  <p style="text-align:center;margin-top:16px;font-size:12px;color:var(--muted);">Default: admin / admin123</p>
</div>
<script src="/Game/assets/js/app.js"></script>
<script>
document.getElementById('admin-login-form').onsubmit = async function(e) {
  e.preventDefault();
  const fd = new FormData(this);
  const d = await api('/admin/auth', { action: 'login', username: fd.get('username'), password: fd.get('password') });
  if (d.success) { showToast('Admin login successful'); location.href = '/Game/admin/dashboard.php'; }
  else showToast(d.message || 'Login failed', 'error');
};
</script>
</body>
</html>