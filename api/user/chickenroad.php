<?php
/**
 * api/user/chickenroad.php — Solo Chicken Road game endpoints.
 *
 * GET  ?action=config   → difficulties + multiplier tables + bet limits
 * GET  ?action=state    → current active game (if any), balance, limits
 * GET  ?action=history  → last completed games
 * POST action=start     → { amount, difficulty }
 * POST action=step      → { gameId }
 * POST action=cashout   → { gameId }
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../services/wallet.php';
require_once __DIR__ . '/../../services/chickenroadEngine.php';

/** @var string $method */
/** @var string $resource */
/** @var array $input */
/** @var PDO $pdo */
/** @var int $userId */

$userId = (int)($_SESSION['user_id'] ?? 0);

if (!function_exists('chickenroad_public_config')) {
    function chickenroad_public_config(): array
    {
        // Single difficulty: Hard. The selector is removed from the UI; the
        // game is intentionally tough (high per-lane crash chance).
        $out = [];
        foreach (['hard' => chickenroadDifficulties()['hard']] as $key => $config) {
            $out[] = [
                'key' => $key,
                'label' => $config['label'],
                'lanes' => (int)$config['lanes'],
                'multipliers' => array_values(chickenroadMultiplierTable($config)),
            ];
        }
        return $out;
    }
}

if ($method === 'GET') {
    $action = (string)($_GET['action'] ?? 'config');
    $minBet = (float)setting($pdo, 'min_bet', 10);
    $maxBet = (float)setting($pdo, 'max_bet', 10000);

    if ($action === 'config') {
        json_out([
            'success' => true,
            'difficulties' => chickenroad_public_config(),
            'min_bet' => $minBet,
            'max_bet' => $maxBet,
        ]);
    }

    $userId = require_user();

    if ($action === 'state') {
        $active = chickenroadActiveGame($pdo, $userId);
        json_out([
            'success' => true,
            'game' => $active,
            'balance' => getBalance($pdo, $userId),
            'difficulties' => chickenroad_public_config(),
            'min_bet' => $minBet,
            'max_bet' => $maxBet,
        ]);
    }

    if ($action === 'history') {
        json_out([
            'success' => true,
            'history' => chickenroadHistory($pdo, $userId, 10),
            'balance' => getBalance($pdo, $userId),
        ]);
    }

    json_out(['success' => false, 'message' => 'Unknown Chicken Road action'], 400);
}

if ($method === 'POST') {
    $userId = require_user();
    $action = (string)($input['action'] ?? '');
    $minBet = (float)setting($pdo, 'min_bet', 10);
    $maxBet = (float)setting($pdo, 'max_bet', 10000);

    try {
        if ($action === 'start') {
            $amount = round((float)($input['amount'] ?? 0), 2);
            $difficulty = 'hard';

            if ($amount <= 0) {
                json_out(['success' => false, 'message' => 'Enter a valid bet amount'], 422);
            }
            if ($amount < $minBet || $amount > $maxBet) {
                json_out([
                    'success' => false,
                    'message' => 'Bet must be between ' . number_format($minBet, 0) . ' and ' . number_format($maxBet, 0),
                ], 422);
            }

            $game = chickenroadStart($pdo, $userId, $amount, $difficulty);
            json_out([
                'success' => true,
                'message' => 'Chicken is on the road!',
                'game' => $game,
                'balance' => getBalance($pdo, $userId),
            ]);
        }

        if ($action === 'step' || $action === 'cashout') {
            $gameId = (int)($input['gameId'] ?? 0);
            if ($gameId <= 0) {
                json_out(['success' => false, 'message' => 'Game is required'], 422);
            }

            $game = $action === 'step'
                ? chickenroadStep($pdo, $userId, $gameId)
                : chickenroadCashout($pdo, $userId, $gameId);

            $messages = [
                'active' => 'Safe! Keep going or cash out.',
                'lost' => 'A car got you. Better luck next time!',
                'won' => 'Nice! Winnings added to your wallet.',
            ];

            json_out([
                'success' => true,
                'message' => $messages[$game['status']] ?? 'Updated',
                'game' => $game,
                'balance' => getBalance($pdo, $userId),
            ]);
        }

        json_out(['success' => false, 'message' => 'Unknown Chicken Road action'], 400);
    } catch (Throwable $e) {
        json_out(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

json_out(['success' => false, 'message' => 'Method not allowed'], 405);
