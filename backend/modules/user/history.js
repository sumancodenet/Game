import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';

var router = express.Router();

router.get('/bets', auth.userRequired, function(req, res) {
  db.query('SELECT * FROM bets WHERE user_id = ? ORDER BY id DESC LIMIT 200', [req.user.id], function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, bets: rows });
  });
});

router.get('/leaderboard', auth.userRequired, function(req, res) {
  db.query('SELECT username, balance FROM users WHERE role = "user" ORDER BY balance DESC LIMIT 20', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, leaderboard: rows });
  });
});

export default router;
