import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';
import * as wallet from '../../services/wallet.js';

var router = express.Router();

router.get('/', auth.adminRequired, function(req, res) {
  db.query('SELECT w.*, u.username FROM withdraw_requests w JOIN users u ON u.id = w.user_id ORDER BY w.id DESC', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, withdrawals: rows });
  });
});

router.put('/:id', auth.adminRequired, function(req, res) {
  var status = req.body.status;
  var adminNote = req.body.adminNote || '';
  var id = parseInt(req.params.id, 10);
  db.query('SELECT * FROM withdraw_requests WHERE id = ?', [id], function(err, rows) {
    if (err || !rows || rows.length === 0) return res.status(404).json({ success: false, message: 'Not found' });
    var w = rows[0];
    if (w.status !== 'pending') return res.status(400).json({ success: false, message: 'Already processed' });
    if (status === 'rejected') {
      wallet.credit(w.user_id, parseFloat(w.amount), 'refund', 'wd:' + id, 'Withdraw rejected refund', function() {
        db.query('UPDATE withdraw_requests SET status = "rejected", admin_note = ?, processed_at = NOW() WHERE id = ?', [adminNote, id], function() { res.json({ success: true }); });
      });
    } else {
      db.query('UPDATE withdraw_requests SET status = "approved", admin_note = ?, processed_at = NOW() WHERE id = ?', [adminNote, id], function(err2) {
        if (err2) return res.status(500).json({ success: false, message: err2.message });
        res.json({ success: true });
      });
    }
  });
});

export default router;

