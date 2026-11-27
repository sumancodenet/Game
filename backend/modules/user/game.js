import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';
import * as wallet from '../../services/wallet.js';

var router = express.Router();

router.get('/history', auth.userRequired, function(req, res) {
  db.query('SELECT id, round_no, status, result, started_at FROM game_rounds WHERE game_type = "color_prediction" AND status = "result" ORDER BY id DESC LIMIT 20', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    var out = (rows || []).map(function(r) {
      var res = null;
      try { if (r.result) res = JSON.parse(r.result); } catch (e) {}
      return { id: r.id, round_no: r.round_no, result: res, started_at: r.started_at };
    });
    res.json({ success: true, history: out });
  });
});

router.get('/round', auth.userRequired, function(req, res) {
  db.query('SELECT * FROM game_rounds WHERE game_type = "color_prediction" ORDER BY id DESC LIMIT 1', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    var round = rows && rows[0];
    if (!round) return res.json({ success: true, round: null });
    var result = null;
    try { if (round.result) result = JSON.parse(round.result); } catch (e) {}
    res.json({ success: true, round: { id: round.id, round_no: round.round_no, status: round.status, result: result, betting_ends_at: round.betting_ends_at } });
  });
});

router.post('/bet', auth.userRequired, function(req, res) {
  var selection = req.body.selection;
  var amount = parseFloat(req.body.amount);
  var roundId = req.body.roundId;
  if (!amount || amount < 1) return res.status(400).json({ success: false, message: 'Invalid amount' });
  if (!roundId) return res.status(400).json({ success: false, message: 'roundId required' });
  if (!selection) return res.status(400).json({ success: false, message: 'selection required' });

  db.query('SELECT value FROM settings WHERE `key` = "min_bet"', function(e1, r1) {
    db.query('SELECT value FROM settings WHERE `key` = "max_bet"', function(e2, r2) {
      var minBet = r1 && r1.length ? parseFloat(r1[0].value) : (process.env.MIN_BET ? parseFloat(process.env.MIN_BET) : 10);
      var maxBet = r2 && r2.length ? parseFloat(r2[0].value) : (process.env.MAX_BET ? parseFloat(process.env.MAX_BET) : 10000);
      if (amount < minBet || amount > maxBet) return res.status(400).json({ success: false, message: 'Bet out of range' });

      db.query('SELECT * FROM game_rounds WHERE id = ? AND game_type = "color_prediction"', [roundId], function(err, rows) {
        if (err || !rows || rows.length === 0) return res.status(404).json({ success: false, message: 'Round not found' });
        var round = rows[0];
        if (round.status !== 'betting') return res.status(400).json({ success: false, message: 'Betting closed' });
        wallet.debit(req.user.id, amount, 'bet', 'round:' + roundId, 'Bet ' + selection, function(err2) {
          if (err2) return res.status(400).json({ success: false, message: err2.message });
          db.query('INSERT INTO bets (user_id, round_id, game_type, selection, amount) VALUES (?,?,?,?,?)',
            [req.user.id, roundId, 'color_prediction', selection, amount], function(err3, r) {
              if (err3) return res.status(500).json({ success: false, message: err3.message });
              res.json({ success: true, betId: r.insertId, message: 'Bet placed' });
            });
        });
      });
    });
  });
});

export default router;
