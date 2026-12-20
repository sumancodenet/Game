<?php
/**
 * config/helpers.php — Shared helpers for pages and API controllers.
 */

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('json_out')) {
    function json_out(array $data, int $status = 200): void
    {
        http_response_code($status);
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('require_user')) {
    function require_user(): int
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'user') {
            json_out(['success' => false, 'message' => 'Authentication required'], 401);
        }
        return (int)$_SESSION['user_id'];
    }
}

if (!function_exists('require_admin')) {
    function require_admin(): int
    {
        if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
            json_out(['success' => false, 'message' => 'Admin access required'], 403);
        }
        return (int)$_SESSION['user_id'];
    }
}

if (!function_exists('setting')) {
    function setting(PDO $pdo, string $key, $default = null)
    {
        $stmt = $pdo->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['value'] : $default;
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        // Only trust X-Forwarded-For when the direct peer is a local proxy
        // (loopback/private range). Otherwise clients can spoof the header.
        $isPrivate = $remote === '127.0.0.1' || $remote === '::1'
            || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $remote);
        $ip = $remote;
        if ($isPrivate && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }
        return substr((string)$ip, 0, 64);
    }
}

if (!function_exists('log_admin')) {
    function log_admin(PDO $pdo, string $action, string $details = '', ?int $targetId = null): void
    {
        try {
            $stmt = $pdo->prepare('INSERT INTO admin_logs (admin_id, action, target_user_id, details, ip_address) VALUES (?,?,?,?,?)');
            $stmt->execute([
                (int)($_SESSION['user_id'] ?? 0),
                substr($action, 0, 80),
                $targetId,
                substr($details, 0, 500),
                client_ip(),
            ]);
        } catch (Throwable $e) {
            error_log('[admin_log] ' . $e->getMessage());
        }
    }
}

if (!function_exists('iso_time')) {
    function iso_time(?string $value): ?string
    {
        if (!$value) {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('c', $ts) : null;
    }
}

if (!function_exists('initial_of')) {
    function initial_of(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '?';
        }
        if (function_exists('mb_substr')) {
            return strtoupper(mb_substr($name, 0, 1));
        }
        return strtoupper(substr($name, 0, 1));
    }
}

if (!function_exists('game_result')) {
    function game_result(?string $json): ?array
    {
        if (!$json) {
            return null;
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : null;
    }
}
