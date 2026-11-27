import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';

var router = express.Router();

router.get('/', auth.adminRequired, function(req, res) {
  db.query('SELECT * FROM settings', function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    var obj = {};
    (rows || []).forEach(function(r) { obj[r.key] = r.value; });
    res.json({ success: true, settings: obj });
  });
});

router.put('/', auth.adminRequired, function(req, res) {
  var settings = req.body.settings || {};
  var keys = Object.keys(settings);
  var i = 0;
  function next() {
    if (i >= keys.length) return res.json({ success: true });
    var k = keys[i++];
    db.query('INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value` = ?', [k, settings[k], settings[k]], function() { next(); });
  }
  next();
});

export default router;
