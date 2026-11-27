import db from '../config/db.js';
import * as cp from '../games/colorPrediction.js';

var ioRef = null;
var intervals = {};

function setIO(io) { ioRef = io; }

function getSetting(key, cb) {
  db.query('SELECT value FROM settings WHERE `key` = ?', [key], function(err, rows) {
    if (err || !rows || rows.length === 0) return cb(err, null);
    cb(null, rows[0].value);
  });
}

function getRoundDuration(cb) {
  getSetting('round_duration', function(err, v) {
    cb(err, v ? parseInt(v, 10) : (process.env.ROUND_DURATION ? parseInt(process.env.ROUND_DURATION,10) : 30));
  });
}

function getMinBet(cb) { getSetting('min_bet', function(e,v){ cb(e, v ? parseFloat(v) : (process.env.MIN_BET?parseFloat(process.env.MIN_BET):10)); }); }
function getMaxBet(cb) { getSetting('max_bet', function(e,v){ cb(e, v ? parseFloat(v) : (process.env.MAX_BET?parseFloat(process.env.MAX_BET):10000)); }); }

function createRound(gameType, cb) {
  getRoundDuration(function(err, dur) {
    var now = new Date();
    var end = new Date(now.getTime() + dur * 1000);
    db.query('INSERT INTO game_rounds (game_type, round_no, status, started_at, betting_ends_at) VALUES (?,?,?,?,?)',
      [gameType, 0, 'betting', now, end], function(err, r) {
        if (err) return cb(err);
        db.query('UPDATE game_rounds SET round_no = ? WHERE id = ?', [r.insertId, r.insertId], function() {
          cb(null, { id: r.insertId, gameType: gameType, duration: dur, bettingEnds: end });
        });
      });
  });
}

function closeAndSettle(roundId, gameType, cb) {
  // forced result?
  db.query('SELECT value FROM settings WHERE `key` = ?', ['forced_result_' + gameType], function(ferr, frows) {
    var forced = null;
    if (frows && frows.length > 0) {
      try { forced = JSON.parse(frows[0].value); } catch (e) { forced = null; }
    }
    if (forced) {
      db.query('DELETE FROM settings WHERE `key` = ?', ['forced_result_' + gameType], function() {});
    }
    // profit mode?
    getSetting('profit_mode', function(pe, pv) {
      var profitMode = (pv || process.env.PROFIT_MODE || 'on').toLowerCase() === 'on';
      function finish(result) {
        db.query('UPDATE game_rounds SET status = ?, result = ?, ended_at = NOW() WHERE id = ?',
          ['result', JSON.stringify(result), roundId], function(err) {
            if (err) return cb(err);
            db.query('SELECT * FROM bets WHERE round_id = ? AND status = "pending"', [roundId], function(err, bets) {
              if (err) return cb(err);
              bets = bets || [];
              var i = 0;
              function next() {
                if (i >= bets.length) { if (cb) cb(null, result); return; }
                var b = bets[i++];
                var win = cp.isWin(b.selection, result);
                if (win) {
                  var mult = cp.multiplier(b.selection);
                  var payout = parseFloat(b.amount) * mult;
                  db.query('UPDATE bets SET status = "won", payout = ? WHERE id = ?', [payout, b.id], function() {
                    import('../services/wallet.js').then(function(w) {
                      w.credit(b.user_id, payout, 'win', 'round:' + roundId, 'Win ' + b.game_type, function() { next(); });
                    }).catch(function(){ next(); });
                  });
                } else {
                  db.query('UPDATE bets SET status = "lost", payout = 0 WHERE id = ?', [b.id], function() { next(); });
                }
              }
              next();
            });
            if (ioRef) ioRef.emit('round:result', { gameType: gameType, roundId: roundId, result: result });
          });
      }

      if (forced) { finish(forced); return; }

      if (profitMode) {
        db.query('SELECT * FROM bets WHERE round_id = ? AND status = "pending"', [roundId], function(berr, bets) {
          bets = bets || [];
          getSetting('min_profit', function(mpe, mpv) {
            var minProfit = mpv ? parseFloat(mpv) : (process.env.MIN_PROFIT ? parseFloat(process.env.MIN_PROFIT) : 1);
            getSetting('profit_top_probability', function(tpe, tpv) {
              var topProb = tpv ? parseFloat(tpv) : 0.7;
              var result = cp.profitResult(bets, minProfit, topProb);
              finish(result);
            });
          });
        });
      } else {
        finish(cp.generateResult());
      }
    });
  });
}

function startGame(gameType) {
  if (intervals[gameType]) clearInterval(intervals[gameType]);
  function tick() {
    db.query('SELECT * FROM game_rounds WHERE game_type = ? ORDER BY id DESC LIMIT 1', [gameType], function(err, rows) {
      if (err) return;
      var round = rows && rows[0];
      var now = new Date();
      if (!round || round.status !== 'betting') {
        createRound(gameType, function(err, r) {
          if (err) return;
          if (ioRef) ioRef.emit('round:new', { gameType: gameType, roundId: r.id, bettingEnds: r.bettingEnds });
        });
        return;
      }
      var ends = new Date(round.betting_ends_at);
      if (now >= ends) {
        db.query('UPDATE game_rounds SET status = "closed" WHERE id = ?', [round.id], function() {
          closeAndSettle(round.id, gameType, function(err, result) {});
        });
      } else {
        var secLeft = Math.ceil((ends - now) / 1000);
        if (ioRef) ioRef.emit('round:timer', { gameType: gameType, roundId: round.id, secondsLeft: secLeft });
      }
    });
  }
  tick();
  intervals[gameType] = setInterval(tick, 1000);
}

function stopAll() {
  for (var k in intervals) {
    if (Object.prototype.hasOwnProperty.call(intervals, k)) clearInterval(intervals[k]);
  }
  intervals = {};
}

export { setIO, startGame, stopAll, createRound, getMinBet, getMaxBet };
export default { setIO: setIO, startGame: startGame, stopAll: stopAll, createRound: createRound, getMinBet: getMinBet, getMaxBet: getMaxBet };