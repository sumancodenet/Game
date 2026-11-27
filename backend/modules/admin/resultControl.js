import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';

var router = express.Router();

router.post('/', auth.adminRequired, function(req, res) {
  var gameType = req.body.gameType || 'color_prediction';
  var result = req.body.result;
  db.query('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = ?',
    ['forced_result_' + gameType, JSON.stringify(result), JSON.stringify(result)], function(err) {
      if (err) return res.status(500).json({ success: false, message: err.message });
      res.json({ success: true, message: 'Result override saved for next round' });
    });
});

router.delete('/', auth.adminRequired, function(req, res) {
  var gameType = req.body.gameType || 'color_prediction';
  db.query('DELETE FROM settings WHERE `key` = ?', ['forced_result_' + gameType], function(err) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true });
  });
});

export default router;
