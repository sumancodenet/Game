import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';
import * as wallet from '../../services/wallet.js';

var router = express.Router();

router.get('/', auth.adminRequired, function(req, res) {
  db.query('SELECT id, username, email, role, balance, kyc_status, status, created_at FROM users ORDER BY id DESC', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, users: rows });
  });
});

router.put('/:id/balance', auth.adminRequired, function(req, res) {
  var amount = parseFloat(req.body.amount);
  var mode = req.body.mode || 'credit';
  var userId = parseInt(req.params.id, 10);
  var fn = mode === 'debit' ? wallet.debit : wallet.credit;
  var type = mode === 'debit' ? 'adjust' : 'bonus';
  fn(userId, Math.abs(amount), type, 'admin-adjust', 'Admin adjust', function(err, r) {
    if (err) return res.status(400).json({ success: false, message: err.message });
    res.json({ success: true, balance: r.balance });
  });
});

router.put('/:id/status', auth.adminRequired, function(req, res) {
  var status = req.body.status;
  db.query('UPDATE users SET status = ? WHERE id = ?', [status, req.params.id], function(err) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true });
  });
});

export default router;

