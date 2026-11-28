<?php
$route = $argv[1] ?? 'user/payment-methods';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = ['route' => $route];
$_POST = [];
require __DIR__.'/config/session.php';
$_SESSION['user_id'] = 2;
$_SESSION['user_role'] = strpos($route, 'admin/') === 0 ? 'admin' : 'user';
$_SESSION['username'] = 'testuser';
$_SERVER['HTTP_X_CSRF_TOKEN'] = $_SESSION['csrf_token'];
require __DIR__.'/api/index.php';
?>