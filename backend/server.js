import 'dotenv/config';
import express from 'express';
import http from 'http';
import cors from 'cors';
import { Server as SocketIO } from 'socket.io';
import bcrypt from 'bcryptjs';
import db from './config/db.js';
import { runMigrations } from './config/migrate.js';
import roundEngine from './services/roundEngine.js';

import userAuth from './modules/user/auth.js';
import userWallet from './modules/user/wallet.js';
import userGame from './modules/user/game.js';
import userHistory from './modules/user/history.js';
import userChat from './modules/user/chat.js';

import adminAuth from './modules/admin/auth.js';
import adminUsers from './modules/admin/users.js';
import adminTransactions from './modules/admin/transactions.js';
import adminWithdrawals from './modules/admin/withdrawals.js';
import adminSettings from './modules/admin/settings.js';
import adminResultControl from './modules/admin/resultControl.js';
import adminPayments from './modules/admin/payments.js';
import adminCallback from './modules/admin/callback.js';
import webhook from './modules/webhook.js';

import setupSocket from './socket/index.js';

function seedAdmin() {
  var username = process.env.ADMIN_USERNAME || 'admin';
  var email = process.env.ADMIN_EMAIL || 'admin@gaming.local';
  var password = process.env.ADMIN_PASSWORD || 'admin123';
  db.query('SELECT id FROM users WHERE username = ? OR email = ?', [username, email], function(err, rows) {
    if (err) return;
    if (rows && rows.length > 0) return;
    var hash = bcrypt.hashSync(password, 10);
    db.query('INSERT INTO users (username, email, password_hash, role, balance) VALUES (?,?,?,?,0)', [username, email, hash, 'admin'], function() {});
  });
}

var app = express();
function isAllowedOrigin(origin) {
  if (!origin) return true;
  if (origin.indexOf('localhost') !== -1 || origin.indexOf('127.0.0.1') !== -1) return true;
  var allowed = [process.env.USER_ORIGIN, process.env.ADMIN_ORIGIN].filter(Boolean);
  return allowed.indexOf(origin) !== -1;
}
app.use(cors({ origin: function(origin, cb) { cb(null, isAllowedOrigin(origin)); }, credentials: true }));
app.use(express.json());
app.use(express.urlencoded({ extended: true }));

app.use('/api/user/auth', userAuth);
app.use('/api/user/wallet', userWallet);
app.use('/api/user/game', userGame);
app.use('/api/user/history', userHistory);
app.use('/api/user/chat', userChat);

app.use('/api/admin/auth', adminAuth);
app.use('/api/admin/users', adminUsers);
app.use('/api/admin/transactions', adminTransactions);
app.use('/api/admin/withdrawals', adminWithdrawals);
app.use('/api/admin/settings', adminSettings);
app.use('/api/admin/result-control', adminResultControl);
app.use('/api/admin/payments', adminPayments);
app.use('/api/admin/callback', adminCallback);
app.use('/api/webhook', webhook);

app.get('/api/health', function(req, res) { res.json({ success: true, status: 'ok' }); });

runMigrations().then(function() {
  var server = http.createServer(app);
  var io = new SocketIO(server, { cors: { origin: '*' } });
  setupSocket(io);

  roundEngine.startGame('color_prediction');

  var PORT = process.env.PORT || 5000;
  server.listen(PORT, function() {
    console.log('Backend running on port ' + PORT);
    seedAdmin();
  });
}).catch(function(err) {
  console.error('[migrate] Failed to run migrations:', err);
  process.exit(1);
});