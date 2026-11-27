import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';

var router = express.Router();

router.get('/', auth.adminRequired, function(req, res) {
  db.query('SELECT po.*, u.username FROM payment_orders po JOIN users u ON u.id = po.user_id ORDER BY po.id DESC LIMIT 500', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, payments: rows });
  });
});

export default router;
