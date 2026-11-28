<?php
// api/user/game.php — Game history, current round, place bet
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../services/wallet.php';
require_once __DIR__ . '/../../games/colorPrediction.php';
require_once __DIR__ . '/../../services/roundEngine.php';

function requireUser() {
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'No token provided']);
        exit;
    }
}

$userId = (int)($_SESSION['user_id'] ?? 0);

if ($method === 'GET' && $resource === 'game') {
    $action = $_GET['action'] ?? '';
    if ($action === 'history') {
        $stmt = $pdo->query('SELECT id, round_no, status, result, started_at FROM game_rounds WHERE game_type = "color_prediction" AND status = "result" ORDER BY id DESC LIMIT 20');
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $res = null;
            if ($r['result']) {
                $res = json_decode($r['result'], true);
            }
            $out[] = ['id' => $r['id'], 'round_no' => $r['round_no'], 'result' => $res, 'started_at' => $r['started_at']];
        }
        echo json_encode(['success' => true, 'history' => $out]);
        exit;
    }
    if ($action === 'round') {
        // Auto-settle if betting time expired
        tick($pdo, 'color_prediction');
        $stmt = $pdo->query('SELECT * FROM game_rounds WHERE game_type = "color_prediction" ORDER BY id DESC LIMIT 1');
        $round = $stmt->fetch();
        if (!$round) {
            $r = createRound($pdo, 'color_prediction');
            echo json_encode([
                'success' => true,
                'round' => [
                    'id' => $r['id'],
                    'round_no' => $r['id'],
                    'status' => 'betting',
                    'result' => null,
                    'betting_ends_at' => $r['bettingEnds']
                ]
            ]);
            exit;
        }
        $result = null;
        if ($round['result']) {
            $result = json_decode($round['result'], true);
        }
        echo json_encode([
            'success' => true,
            'round' => [
                'id' => $round['id'],
                'round_no' => $round['round_no'],
                'status' => $round['status'],
                'result' => $result,
                'betting_ends_at' => $round['betting_ends_at']
            ]
        ]);
        exit;
    }
}

if ($method === 'POST' && $resource === 'game') {
    $action = $input['action'] ?? 'bet';
    if ($action === 'bet') {
        requireUser();
        $selection = $input['selection'] ?? '';
        $amount = (float)($input['amount'] ?? 0);
        $roundId = (int)($input['roundId'] ?? 0);
        if (!$amount || $amount < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid amount']);
            exit;
        }
        if (!$roundId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'roundId required']);
            exit;
        }
        if (!$selection) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'selection required']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = "min_bet"');
        $stmt->execute();
        $r1 = $stmt->fetch();
        $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = "max_bet"');
        $stmt->execute();
        $r2 = $stmt->fetch();
        $minBet = $r1 ? (float)$r1['value'] : 10;
        $maxBet = $r2 ? (float)$r2['value'] : 10000;
        if ($amount < $minBet || $amount > $maxBet) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Bet out of range']);
            exit;
        }
        $stmt = $pdo->prepare('SELECT * FROM game_rounds WHERE id = ? AND game_type = "color_prediction"');
        $stmt->execute([$roundId]);
        $round = $stmt->fetch();
        if (!$round) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Round not found']);
            exit;
        }
        if ($round['status'] !== 'betting') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Betting closed']);
            exit;
        }
        try {
            debit($pdo, $userId, $amount, 'bet', 'round:' . $roundId, 'Bet ' . $selection);
            $stmt = $pdo->prepare('INSERT INTO bets (user_id, round_id, game_type, selection, amount) VALUES (?,?,?,?,?)');
            $stmt->execute([$userId, $roundId, 'color_prediction', $selection, $amount]);
            echo json_encode(['success' => true, 'betId' => (int)$pdo->lastInsertId(), 'message' => 'Bet placed']);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }
}