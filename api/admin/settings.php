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
    'aviator_betting_duration' => '10',
    'aviator_result_pause' => '5',
    'aviator_house_edge' => '0.03',
    'aviator_growth_rate' => '0.09',
    'aviator_max_multiplier' => '100',
    'aviator_forced_crash' => '',
    'profit_mode' => 'on',
    'min_profit' => '1',
    'profit_top_probability' => '0.7',
    'min_deposit' => '100',
    'max_deposit' => '100000',
    'min_withdraw' => '100',
    'max_withdraw' => '50000',
    'withdraw_window_start' => '',
    'withdraw_window_end' => '',
    'withdraw_fee_percent' => '0',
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

        if (in_array($key, ['min_bet', 'max_bet', 'round_duration', 'coinflip_duration', 'coinflip_max_players', 'aviator_betting_duration', 'aviator_result_pause', 'aviator_max_multiplier', 'min_profit', 'min_deposit', 'max_deposit', 'min_withdraw', 'max_withdraw', 'withdraw_fee_percent'], true)) {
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
            if ($key === 'aviator_betting_duration' && ((int)$value < 5 || (int)$value > 60)) {
                $errors[] = 'Aviator betting window must be between 5 and 60 seconds';
                continue;
            }
            if ($key === 'aviator_result_pause' && ((int)$value < 2 || (int)$value > 30)) {
                $errors[] = 'Aviator result pause must be between 2 and 30 seconds';
                continue;
            }
            if ($key === 'aviator_max_multiplier' && ((float)$value < 2 || (float)$value > 1000)) {
                $errors[] = 'Aviator max multiplier must be between 2 and 1000x';
                continue;
            }
            if ($key === 'withdraw_fee_percent' && (float)$value > 20) {
                $errors[] = 'Withdrawal charge must be between 0 and 20%';
                continue;
            }
        }

        if (in_array($key, ['withdraw_window_start', 'withdraw_window_end'], true)) {
            if ($value !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value)) {
                $errors[] = 'Withdrawal window time must be HH:MM';
                continue;
            }
        }

        if ($key === 'aviator_forced_crash' && $value !== '') {
            if (!is_numeric($value) || (float)$value < 1 || (float)$value > 1000) {
                $errors[] = 'Aviator forced crash must be between 1 and 1000x or blank';
                continue;
            }
        }

        if ($key === 'aviator_house_edge' && (!is_numeric($value) || (float)$value < 0 || (float)$value > 0.2)) {
            $errors[] = 'Aviator house edge must be between 0 and 0.2';
            continue;
        }

        if ($key === 'aviator_growth_rate' && (!is_numeric($value) || (float)$value < 0.02 || (float)$value > 0.3)) {
            $errors[] = 'Aviator growth rate must be between 0.02 and 0.3';
            continue;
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
    if (isset($updated['withdraw_window_start'], $updated['withdraw_window_end'])
        && (($updated['withdraw_window_start'] === '') !== ($updated['withdraw_window_end'] === ''))) {
        json_out(['success' => false, 'message' => 'Set both withdrawal window start and end, or leave both empty for 24/7 withdrawals'], 422);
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
