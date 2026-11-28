<?php
/**
 * api/admin/settings.php — Platform configuration and admin security.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';

$adminId = require_admin();

$defaults = [
    'min_bet' => '10',
    'max_bet' => '10000',
    'round_duration' => '60',
    'coinflip_duration' => '30',
    'coinflip_max_players' => '30',
    'profit_mode' => 'on',
    'min_profit' => '1',
    'profit_top_probability' => '0.7',
    'min_deposit' => '100',
    'max_deposit' => '100000',
    'min_withdraw' => '100',
    'max_withdraw' => '50000',
    'upi_id' => 'luckyX@upi',
    'merchant_name' => 'LuckyX Gaming',
    'site_name' => 'LuckyX',
    'support_email' => 'support@luckyX.example',
    'maintenance_mode' => 'off',
];

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
    $settings = $defaults;
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['key']] = $row['value'];
    }
    $stmt = $pdo->prepare('SELECT id, username, email, last_login_at FROM users WHERE id = ?');
    $stmt->execute([$adminId]);
    $admin = $stmt->fetch() ?: null;

    json_out(['success' => true, 'settings' => $settings, 'admin' => $admin]);
}

if ($method === 'PUT' || $method === 'POST') {
    $action = (string)($input['action'] ?? 'save');

    if ($action === 'password') {
        $current = (string)($input['current_password'] ?? '');
        $new = (string)($input['new_password'] ?? '');
        if (strlen($new) < 8) {
            json_out(['success' => false, 'message' => 'New password must be at least 8 characters'], 422);
        }
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$adminId]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($current, $hash)) {
            json_out(['success' => false, 'message' => 'Current password is incorrect'], 401);
        }
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $adminId]);
        log_admin($pdo, 'password_change', 'Admin changed their password');
        json_out(['success' => true, 'message' => 'Password updated']);
    }

    $settings = $input['settings'] ?? [];
    if (!is_array($settings) || !$settings) {
        json_out(['success' => false, 'message' => 'No settings supplied'], 422);
    }

    $allowed = array_keys($defaults);
    $updated = [];
    $errors = [];

    foreach ($settings as $key => $value) {
        if (!in_array($key, $allowed, true)) {
            continue;
        }
        $value = trim((string)$value);

        if (in_array($key, ['min_bet', 'max_bet', 'round_duration', 'coinflip_duration', 'coinflip_max_players', 'min_profit', 'min_deposit', 'max_deposit', 'min_withdraw', 'max_withdraw'], true)) {
            if (!is_numeric($value) || (float)$value < 0) {
                $errors[] = $key . ' must be a positive number';
                continue;
            }
            if ($key === 'round_duration' && ((int)$value < 15 || (int)$value > 600)) {
                $errors[] = 'Round duration must be between 15 and 600 seconds';
                continue;
            }
            if ($key === 'coinflip_duration' && ((int)$value < 10 || (int)$value > 300)) {
                $errors[] = 'Coin flip duration must be between 10 and 300 seconds';
                continue;
            }
            if ($key === 'coinflip_max_players' && ((int)$value < 2 || (int)$value > 500)) {
                $errors[] = 'Coin flip max players must be between 2 and 500';
                continue;
            }
        }

        if ($key === 'profit_top_probability') {
            if (!is_numeric($value) || (float)$value < 0 || (float)$value > 1) {
                $errors[] = 'Profit probability must be between 0 and 1';
                continue;
            }
        }

        if ($key === 'profit_mode' || $key === 'maintenance_mode') {
            $value = in_array($value, ['on', 'off'], true) ? $value : 'off';
        }

        if (in_array($key, ['upi_id', 'merchant_name', 'site_name', 'support_email'], true)) {
            if ($value === '' || strlen($value) > 120) {
                $errors[] = $key . ' is invalid';
                continue;
            }
        }

        $updated[$key] = $value;
    }

    if ($errors) {
        json_out(['success' => false, 'message' => implode('. ', $errors)], 422);
    }
    if (!$updated) {
        json_out(['success' => false, 'message' => 'Nothing to update'], 422);
    }

    if (isset($updated['min_bet'], $updated['max_bet']) && (float)$updated['min_bet'] > (float)$updated['max_bet']) {
        json_out(['success' => false, 'message' => 'Minimum bet cannot exceed maximum bet'], 422);
    }
    if (isset($updated['min_deposit'], $updated['max_deposit']) && (float)$updated['min_deposit'] > (float)$updated['max_deposit']) {
        json_out(['success' => false, 'message' => 'Minimum deposit cannot exceed maximum deposit'], 422);
    }
    if (isset($updated['min_withdraw'], $updated['max_withdraw']) && (float)$updated['min_withdraw'] > (float)$updated['max_withdraw']) {
        json_out(['success' => false, 'message' => 'Minimum withdrawal cannot exceed maximum withdrawal'], 422);
    }

    $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
    foreach ($updated as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    log_admin($pdo, 'settings_update', 'Updated: ' . implode(', ', array_keys($updated)));

    json_out([
        'success' => true,
        'message' => 'Settings saved',
        'updated' => array_keys($updated),
    ]);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
