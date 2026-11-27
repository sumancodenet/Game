// Color prediction game logic (ES6 module, ES5-style code)
function resultForNumber(num) {
  var color;
  if (num === 0 || num === 5) color = 'violet';
  else if (num % 2 === 0) color = 'red';
  else color = 'green';
  var size = num >= 5 ? 'big' : 'small';
  return { number: num, color: color, size: size };
}

function generateResult() {
  return resultForNumber(Math.floor(Math.random() * 10));
}

function isWin(selection, result) {
  selection = String(selection).toLowerCase();
  if (selection === 'red' || selection === 'green' || selection === 'violet') {
    return selection === result.color;
  }
  if (selection === 'big' || selection === 'small') {
    return selection === result.size;
  }
  if (/^\d$/.test(selection)) {
    return parseInt(selection, 10) === result.number;
  }
  return false;
}

function multiplier(selection) {
  selection = String(selection).toLowerCase();
  if (selection === 'violet') return 4.5;
  if (selection === 'red' || selection === 'green') return 2;
  if (selection === 'big' || selection === 'small') return 2;
  if (/^\d$/.test(selection)) {
    if (selection === '0' || selection === '5') return 20;
    return 9;
  }
  return 0;
}

// Profit mode: choose result that yields admin profit >= minProfit
function profitResult(bets, minProfit, topProbability) {
  if (!bets || bets.length === 0) return generateResult();
  minProfit = (minProfit === undefined || minProfit === null) ? 1 : parseFloat(minProfit);
  topProbability = (topProbability === undefined || topProbability === null) ? 0.7 : parseFloat(topProbability);
  var candidates = [];
  for (var n = 0; n <= 9; n++) {
    var res = resultForNumber(n);
    var totalWagered = 0;
    var totalPayout = 0;
    for (var i = 0; i < bets.length; i++) {
      var b = bets[i];
      var amt = parseFloat(b.amount);
      totalWagered += amt;
      if (isWin(b.selection, res)) {
        totalPayout += amt * multiplier(b.selection);
      }
    }
    var profit = totalWagered - totalPayout;
    candidates.push({ result: res, profit: profit });
  }
  var profitable = [];
  for (var j = 0; j < candidates.length; j++) {
    if (candidates[j].profit >= minProfit) profitable.push(candidates[j]);
  }
  if (profitable.length === 0) return generateResult();
  var pool = profitable;
  pool.sort(function(a, b) { return b.profit - a.profit; });
  var chosen;
  if (Math.random() < topProbability) {
    chosen = pool[0];
  } else {
    chosen = pool[Math.floor(Math.random() * pool.length)];
  }
  return chosen.result;
}

export { resultForNumber, generateResult, isWin, multiplier, profitResult };