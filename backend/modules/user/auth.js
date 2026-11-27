import express from 'express';
import bcrypt from 'bcryptjs';
import jwt from 'jsonwebtoken';
import db from '../../config/db.js';

var router = express.Router();

router.post('/register', function(req, res) {
  var username = req.body.username;
  var email = req.body.email;
  var phone = req.body.phone;
  var password = req.body.password;
  if (!username || !email || !password) return res.status(400).json({ success: false, message: 'Missing fields' });
  var hash = bcrypt.hashSync(password, 10);
  db.query('INSERT INTO users (username, email, phone, password_hash, role) VALUES (?,?,?,?,?)', [username, email, phone || null, hash, 'user'], function(err, r) {
    if (err) return res.status(400).json({ success: false, message: 'Username or email already exists' });
    var token = jwt.sign({ id: r.insertId, username: username, role: 'user' }, process.env.JWT_SECRET, { expiresIn: process.env.JWT_EXPIRES_IN || '7d' });
    res.json({ success: true, token: token, user: { id: r.insertId, username: username, email: email, role: 'user', balance: 0 } });
  });
});

router.post('/login', function(req, res) {
  var email = req.body.email || req.body.username;
  var password = req.body.password;
  db.query('SELECT * FROM users WHERE (email = ? OR username = ?) AND role = "user"', [email, email], function(err, rows) {
    if (err || !rows || rows.length === 0) return res.status(401).json({ success: false, message: 'Invalid credentials' });
    var u = rows[0];
    if (u.status === 'blocked') return res.status(403).json({ success: false, message: 'Account blocked' });
    if (!bcrypt.compareSync(password, u.password_hash)) return res.status(401).json({ success: false, message: 'Invalid credentials' });
    var token = jwt.sign({ id: u.id, username: u.username, role: u.role }, process.env.JWT_SECRET, { expiresIn: process.env.JWT_EXPIRES_IN || '7d' });
    res.json({ success: true, token: token, user: { id: u.id, username: u.username, email: u.email, role: u.role, balance: parseFloat(u.balance) } });
  });
});

export default router;