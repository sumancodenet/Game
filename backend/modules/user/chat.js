import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';

var router = express.Router();

router.get('/messages', auth.userRequired, function(req, res) {
  db.query('SELECT cm.id, cm.message, cm.created_at, u.username FROM chat_messages cm JOIN users u ON u.id = cm.user_id ORDER BY cm.id DESC LIMIT 50', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, messages: (rows || []).reverse() });
  });
});

router.post('/send', auth.userRequired, function(req, res) {
  var msg = (req.body.message || '').trim();
  if (!msg) return res.status(400).json({ success: false, message: 'Empty message' });
  db.query('INSERT INTO chat_messages (user_id, message) VALUES (?,?)', [req.user.id, msg], function(err, r) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, id: r.insertId });
  });
});

export default router;
