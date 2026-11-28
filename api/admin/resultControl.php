<?php
/**
 * api/admin/resultControl.php — Force or clear the next round result.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../games/colorPrediction.php';
require_once __DIR__ . '/../../services/roundEngine.php';

$adminId = require_admin();
$gameType = 'color_prediction';
$settingKey = 'forced_result_' . $gameType;

if ($method === 'GET') {
    $forced = null;
    $stmt = $pdo->prepare('SELECT `value` FROM settings WHERE `key` = ? LIMIT 1');
    $stmt->execute([$settingKey]);
    $row = $stmt->fetch();
    if ($row && $row['value'] !== '') {
        $decoded = json_decode((string)$row['value'], true);
        if (is_array($decoded)) {
            $forced = $decoded;
        }
    }

    $current = tick($pdo, $gameType);
    $round = null;
    if ($current) {
        $round = [
            'id' => (int)$current['id'],
            'round_no' => (int)$current['round_no'],
            'status' => $current['status'],
            'betting_ends_at_iso' => iso_time($current['betting_ends_at']),
            'started_at_iso' => iso_time($current['started_at']),
        ];
    }

    $recent = [];
    $stmt = $pdo->prepare('SELECT id, round_no, result, ended_at FROM game_rounds WHERE game_type = ? AND status = "result" ORDER BY id DESC LIMIT 10');
    $stmt->execute([$gameType]);
    foreach ($stmt->fetchAll() as $item) {
        $decoded = json_decode((string)$item['result'], true);
        if (is_array($decoded)) {
            $recent[] = [
                'round_id' => (int)$item['id'],
                'round_no' => (int)$item['round_no'],
                'result' => $decoded,
                'ended_at_iso' => iso_time($item['ended_at']),
            ];
        }
    }

    json_out([
        'success' => true,
        'forced' => $forced,
        'round' => $round,
        'recent' => $recent,
        'server_now' => date('c'),
    ]);
}

if ($method === 'POST') {
    $action = (string)($input['action'] ?? 'set');
    if ($action === 'clear') {
        $pdo->prepare('DELETE FROM settings WHERE `key` = ?')->execute([$settingKey]);
        log_admin($pdo, 'result_clear', 'Cleared forced result for ' . $gameType);
        json_out(['success' => true, 'message' => 'Forced result cleared']);
    }

    $number = (int)($input['number'] ?? -1);
    if ($number < 0 || $number > 9) {
        json_out(['success' => false, 'message' => 'Choose a number between 0 and 9'], 422);
    }
    $result = resultForNumber($number);

    $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
    $stmt->execute([$settingKey, json_encode($result)]);

    if ($action === 'apply-now') {
        $current = tick($pdo, $gameType);
        if ($current && $current['status'] === 'betting') {
            $pdo->prepare('UPDATE game_rounds SET status = "closed" WHERE id = ? AND status = "betting"')->execute([$current['id']]);
            closeAndSettle($pdo, (int)$current['id'], $gameType);
            createRound($pdo, $gameType);
            log_admin($pdo, 'result_apply_now', 'Forced #' . $number . ' and settled round #' . $current['round_no']);
            json_out([
                'success' => true,
                'message' => 'Round settled with result ' . $number,
                'result' => $result,
            ]);
        }
        json_out(['success' => true, 'message' => 'Forced result saved for the next round', 'result' => $result]);
    }

    log_admin($pdo, 'result_force', 'Forced result #' . $number . ' (' . $result['color'] . ') for next round');
    json_out([
        'success' => true,
        'message' => 'Next round will land on ' . $number . ' (' . $result['color'] . ' / ' . $result['size'] . ')',
        'result' => $result,
    ]);
}

if ($method === 'DELETE') {
    $pdo->prepare('DELETE FROM settings WHERE `key` = ?')->execute([$settingKey]);
    log_admin($pdo, 'result_clear', 'Cleared forced result for ' . $gameType);
    json_out(['success' => true, 'message' => 'Forced result cleared']);
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
