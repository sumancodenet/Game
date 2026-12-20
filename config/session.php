<?php
// config/session.php — Secure PHP session bootstrap + CSRF token

// One clock for the whole app: PHP and MySQL (see config/db.php) both use IST.
date_default_timezone_set('Asia/Kolkata');

// Baseline security headers for every page and API response.
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: frame-ancestors 'none'");
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('LUCKYXSESS');
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return (string)($_SESSION['csrf_token'] ?? '');
    }
}

// Base path: derived from the current script so the app works from a domain
// root, XAMPP's /Game folder, or any renamed sub-folder (e.g. /luckyx).
if (!defined('BASE')) {
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if ($scriptDir === '.' || $scriptDir === '/') {
        $scriptDir = '';
    }

    if (PHP_SAPI === 'cli' || $scriptName === '' || $scriptName[0] !== '/') {
        // CLI (install scripts) or an unusual SAPI: fall back to a filesystem probe.
        $docRoot = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
        $base = is_file($docRoot . '/Game/index.php') ? '/Game' : '';
    } else {
        // Pages live in /admin, /user and /api. Their parent is the app root.
        $base = preg_replace('#/(admin|user|api)$#', '', $scriptDir);
        if ($base === null) {
            $base = $scriptDir;
        }
    }

    define('BASE', $base);
}

// Rewrite hardcoded /Game/ URLs in rendered HTML/JS to the active base path.
// This keeps local XAMPP working while root deployments load assets correctly.
if (!headers_sent()) {
    ob_start(function ($buffer) {
        return str_replace('/Game/', BASE . '/', (string)$buffer);
    });
}
