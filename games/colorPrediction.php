<?php
// games/colorPrediction.php — Core game logic (replaces Node.js version)

function resultForNumber($num) {
    if ($num === 0 || $num === 5) {
        $color = 'violet';
    } elseif ($num % 2 === 0) {
        $color = 'red';
    } else {
        $color = 'green';
    }
    $size = $num >= 5 ? 'big' : 'small';
    return ['number' => $num, 'color' => $color, 'size' => $size];
}

function generateResult() {
    return resultForNumber(mt_rand(0, 9));
}

function isWin($selection, $result) {
    $selection = strtolower((string)$selection);
    if ($selection === 'red' || $selection === 'green' || $selection === 'violet') {
        return $selection === $result['color'];
    }
    if ($selection === 'big' || $selection === 'small') {
        return $selection === $result['size'];
    }
    if (preg_match('/^\d$/', $selection)) {
        return (int)$selection === $result['number'];
    }
    return false;
}

function multiplier($selection) {
    $selection = strtolower((string)$selection);
    if ($selection === 'violet') return 4.5;
    if ($selection === 'red' || $selection === 'green') return 2;
    if ($selection === 'big' || $selection === 'small') return 2;
    if (preg_match('/^\d$/', $selection)) {
        // Every number has the same 1/10 chance, so it must pay the same.
        // (0 and 5 used to pay 20x, which made them +EV for the player.)
        return 9;
    }
    return 0;
}

// Profit mode: choose result that yields admin profit >= minProfit
function profitResult($bets, $minProfit = 1, $topProbability = 0.7) {
    if (!$bets || count($bets) === 0) {
        return generateResult();
    }
    $minProfit = (float)$minProfit;
    $topProbability = (float)$topProbability;
    $candidates = [];
    for ($n = 0; $n <= 9; $n++) {
        $res = resultForNumber($n);
        $totalWagered = 0;
        $totalPayout = 0;
        foreach ($bets as $b) {
            $amt = (float)$b['amount'];
            $totalWagered += $amt;
            if (isWin($b['selection'], $res)) {
                $totalPayout += $amt * multiplier($b['selection']);
            }
        }
        $profit = $totalWagered - $totalPayout;
        $candidates[] = ['result' => $res, 'profit' => $profit];
    }
    $profitable = [];
    foreach ($candidates as $c) {
        if ($c['profit'] >= $minProfit) {
            $profitable[] = $c;
        }
    }
    if (count($profitable) === 0) {
        // No result keeps the house in profit. Take the least-bad option
        // instead of a fair random draw: a random fallback lets players force
        // an unbiased outcome by covering every number, which is exploitable.
        usort($candidates, function($a, $b) {
            return $b['profit'] <=> $a['profit'];
        });
        return $candidates[0]['result'];
    }
    usort($profitable, function($a, $b) {
        return $b['profit'] <=> $a['profit'];
    });
    if (mt_rand(0, 1000) / 1000 < $topProbability) {
        $chosen = $profitable[0];
    } else {
        $chosen = $profitable[array_rand($profitable)];
    }
    return $chosen['result'];
}