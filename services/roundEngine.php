<?php
// services/roundEngine.php — Round lifecycle & settlement (lazy, called on each game request)
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../games/colorPrediction.php';
require_once __DIR__ . '/wallet.php';

function getSetting($pdo, $key, $default = null) {
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['value'] : $default;
}

function getRoundDuration($pdo) {
    $v = getSetting($pdo, 'round_duration', $_ENV['ROUND_DURATION'] ?? 60);
    return (int)$v;
}

function createRound($pdo, $gameType) {
    $dur = getRoundDuration($pdo);
    $now = new DateTime();
    $end = clone $now;
    $end->modify("+$dur seconds");
    $stmt = $pdo->prepare('INSERT INTO game_rounds (game_type, round_no, status, started_at, betting_ends_at) VALUES (?,?,?,?,?)');
    $stmt->execute([$gameType, 0, 'betting', $now->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE game_rounds SET round_no = ? WHERE id = ?')->execute([$id, $id]);
    return ['id' => $id, 'gameType' => $gameType, 'duration' => $dur, 'bettingEnds' => $end->format('Y-m-d H:i:s')];
}

function closeAndSettle($pdo, $roundId, $gameType) {
    // Forced result?
    $stmt = $pdo->prepare('SELECT value FROM settings WHERE `key` = ?');
    $stmt->execute(['forced_result_' . $gameType]);
    $frow = $stmt->fetch();
    $forced = null;
    if ($frow) {
        $forced = json_decode($frow['value'], true);
        $pdo->prepare('DELETE FROM settings WHERE `key` = ?')->execute(['forced_result_' . $gameType]);
    }

    $profitMode = (getSetting($pdo, 'profit_mode', $_ENV['PROFIT_MODE'] ?? 'on') === 'on');

    $finish = function($result) use ($pdo, $roundId, $gameType) {
        $stmt = $pdo->prepare('UPDATE game_rounds SET status = ?, result = ?, ended_at = NOW() WHERE id = ?');
        $stmt->execute(['result', json_encode($result), $roundId]);
        $stmt = $pdo->prepare('SELECT * FROM bets WHERE round_id = ? AND status = "pending"');
        $stmt->execute([$roundId]);
        $bets = $stmt->fetchAll();
        foreach ($bets as $b) {
            $win = isWin($b['selection'], $result);
            if ($win) {
                $mult = multiplier($b['selection']);
                $payout = (float)$b['amount'] * $mult;
                $stmt = $pdo->prepare('UPDATE bets SET status = "won", payout = ? WHERE id = ?');
                $stmt->execute([$payout, $b['id']]);
                try {
                    credit($pdo, (int)$b['user_id'], $payout, 'win', 'round:' . $roundId, 'Win ' . $b['game_type']);
                } catch (Exception $e) {
                    error_log('[settle] credit failed: ' . $e->getMessage());
                }
            } else {
                $stmt = $pdo->prepare('UPDATE bets SET status = "lost", payout = 0 WHERE id = ?');
                $stmt->execute([$b['id']]);
            }
        }
        return $result;
    };

    if ($forced) {
        return $finish($forced);
    }

    if ($profitMode) {
        $stmt = $pdo->prepare('SELECT * FROM bets WHERE round_id = ? AND status = "pending"');
        $stmt->execute([$roundId]);
        $bets = $stmt->fetchAll();
        $minProfit = (float)(getSetting($pdo, 'min_profit', $_ENV['MIN_PROFIT'] ?? 1));
        $topProb = (float)(getSetting($pdo, 'profit_top_probability', 0.7));
        $result = profitResult($bets, $minProfit, $topProb);
        return $finish($result);
    } else {
        return $finish(generateResult());
    }
}

function tick($pdo, $gameType) {
    $stmt = $pdo->query("SELECT * FROM game_rounds WHERE game_type = '$gameType' ORDER BY id DESC LIMIT 1");
    $round = $stmt->fetch();
    $now = new DateTime();
    if (!$round || $round['status'] !== 'betting') {
        return createRound($pdo, $gameType);
    }
    $ends = new DateTime($round['betting_ends_at']);
    if ($now >= $ends) {
        $pdo->prepare('UPDATE game_rounds SET status = "closed" WHERE id = ?')->execute([$round['id']]);
        closeAndSettle($pdo, (int)$round['id'], $gameType);
        return null;
    }
    return $round;
}