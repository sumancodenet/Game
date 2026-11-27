import express from 'express';
import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';
import db from '../../config/db.js';

var router = express.Router();

router.post('/login', function(req, res) {
  var email = req.body.email || req.body.username;
  var password = req.body.password;
  db.query('SELECT * FROM users WHERE (email = ? OR username = ?) AND role = "admin"', [email, email], function(err, rows) {
    if (err || !rows || rows.length === 0) return res.status(401).json({ success: false, message: 'Invalid credentials' });
    var u = rows[0];
    if (!bcrypt.compareSync(password, u.password_hash)) return res.status(401).json({ success: false, message: 'Invalid credentials' });
    var token = jwt.sign({ id: u.id, username: u.username, role: 'admin' }, process.env.JWT_SECRET, { expiresIn: process.env.JWT_EXPIRES_IN || '7d' });
    res.json({ success: true, token: token, user: { id: u.id, username: u.username, email: u.email, role: 'admin' } });
  });
});

export default router;