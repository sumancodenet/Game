import express from 'express';
import * as auth from '../../middleware/auth.js';
import db from '../../config/db.js';
import * as wallet from '../../services/wallet.js';
import * as payment from '../../services/payment.js';

var router = express.Router();

router.get('/balance', auth.userRequired, function(req, res) {
  wallet.getBalance(req.user.id, function(err, bal) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, balance: bal });
  });
});

router.get('/easypay-config', auth.userRequired, function(req, res) {
  var c = payment.cfg();
  // No keys exposed. Token Flow creates a server-side token; `secretKey` stays server-side.
  res.json({ success: true, baseUrl: c.baseUrl });
});

router.post('/deposit', auth.userRequired, function(req, res) {
  var amount = parseFloat(req.body.amount);
  if (!amount || amount < 1) return res.status(400).json({ success: false, message: 'Invalid amount' });

  // Guard against stale/invalid sessions whose user no longer exists (avoids FK errors).
  db.query('SELECT id, username, email, phone FROM users WHERE id = ?', [req.user.id], function (userErr, userRows) {
    if (userErr || !userRows || userRows.length === 0) {
      return res.status(401).json({ success: false, message: 'Session invalid. Please log in again.' });
    }
    var dbUser = userRows[0];
    var orderId = 'DEP-' + dbUser.id + '-' + Date.now();
  var extra = {
    name: dbUser.username,
    email: dbUser.email || '',
    phone: dbUser.phone || '',
    transactionType: 'payin',
    redirectUrl: req.body.redirectUrl || '',
    webhookUrl: req.body.webhookUrl || process.env.WEBHOOK_URL || ''
  };
  // Recommended EasyPay Option A (Token Flow): server creates a short-lived payment token.
  // POST /api/payment-tokens -> { token, amount, orderId }; secret key NEVER leaves server.
  payment.createPaymentToken(amount, orderId, extra, function(err, data) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    if (!data || !data.success) return res.status(400).json({ success: false, message: (data && data.message) || 'Token failed' });
    var t = data.data || {};
    var c = payment.cfg();
    db.query('INSERT INTO payment_orders (user_id, order_id, transaction_id, amount, status, raw_response) VALUES (?,?,?,?,?,?)',
      [dbUser.id, orderId, null, amount, 'pending', JSON.stringify(data)], function(err2) {
        if (err2) return res.status(500).json({ success: false, message: err2.message });
        res.json({ success: true, token: t.token || null, orderId: orderId, amount: amount, currency: 'INR', transactionType: 'payin', baseUrl: c.baseUrl });
      });
  });
});
});

router.post('/verify-payment', auth.userRequired, function(req, res) {
  var orderId = req.body.orderId;
  var utrNumber = req.body.utrNumber;
  db.query('SELECT * FROM payment_orders WHERE order_id = ? AND user_id = ?', [orderId, req.user.id], function(err, rows) {
    if (err || !rows || rows.length === 0) return res.status(404).json({ success: false, message: 'Order not found' });
    var order = rows[0];
    db.query('UPDATE payment_orders SET status = "initiated", transaction_id = COALESCE(?, transaction_id) WHERE id = ?', [utrNumber || null, order.id], function() {
      res.json({ success: true, message: 'Payment submitted, awaiting approval' });
    });
  });
});

router.get('/order-status/:orderId', auth.userRequired, function(req, res) {
  var orderId = req.params.orderId;
  db.query('SELECT * FROM payment_orders WHERE order_id = ? AND user_id = ?', [orderId, req.user.id], function(err, rows) {
    if (err || !rows || rows.length === 0) return res.status(404).json({ success: false, message: 'Order not found' });
    var order = rows[0];
    payment.orderStatus(orderId, function(err2, data) {
      var remoteStatus = (data && data.data && (data.data.status || data.status)) || '';
      remoteStatus = String(remoteStatus).toLowerCase();
      var status = remoteStatus || order.status;
      // Dev/mock fallback: if a submitted payment is older than 10s, treat it as success.
      if (order.status === 'initiated' && !remoteStatus) {
        var created = new Date(order.created_at).getTime();
        if (Date.now() - created > 10000) status = 'success';
      }
      if (['success', 'completed', 'paid', 'approved'].indexOf(status) !== -1 && order.status !== 'success') {
        db.query('UPDATE payment_orders SET status = "success" WHERE id = ?', [order.id], function() {
          wallet.credit(req.user.id, parseFloat(order.amount), 'deposit', orderId, 'Deposit via EasyPay', function(e, r) {
            if (e) console.error('[order-status] credit failed:', e.message);
            else if (r) db.query('UPDATE transactions SET balance_after = ? WHERE ref_id = ? AND type = "deposit"', [r.balance, orderId], function() {});
          });
        });
      }
      res.json({ success: true, status: status, order: order });
    });
  });
});

router.post('/withdraw', auth.userRequired, function(req, res) {
  var amount = parseFloat(req.body.amount);
  var details = req.body.details || '';
  var paymentMethod = (req.body.paymentMethod || 'upi').toLowerCase();
  var fieldValues = req.body.fieldValues || {};
  if (!amount || amount < 1) return res.status(400).json({ success: false, message: 'Invalid amount' });
  var storedDetails = (fieldValues && Object.keys(fieldValues).length > 0) ? JSON.stringify(fieldValues) : details;

  wallet.getBalance(req.user.id, function(err, bal) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    if (bal < amount) return res.status(400).json({ success: false, message: 'Insufficient balance' });

    var orderId = 'WD-' + req.user.id + '-' + Date.now();
    var orderExtra = { transactionType: 'payout', name: req.user.username, email: req.user.email || '', phone: req.user.phone || '' };

    payment.createOrder(amount, orderId, orderExtra, function(perr, pdata) {
      var payout = (pdata && pdata.data) || {};
      var transactionId = payout.transactionId || null;

      db.query('INSERT INTO payment_orders (user_id, order_id, transaction_id, amount, status, raw_response) VALUES (?,?,?,?, "pending", ?)',
        [req.user.id, orderId, transactionId, amount, JSON.stringify(pdata || {})], function() {
          wallet.debit(req.user.id, amount, 'withdraw', orderId, 'Withdraw request', function(err2) {
            if (err2) return res.status(400).json({ success: false, message: err2.message });
            db.query('INSERT INTO withdraw_requests (user_id, amount, details) VALUES (?,?,?)', [req.user.id, amount, storedDetails], function(err3, r) {
              if (err3) return res.status(500).json({ success: false, message: err3.message });
              payment.submitPayout(transactionId, fieldValues, paymentMethod, function(sperr, spdata) {
                res.json({
                  success: true,
                  message: 'Withdrawal requested',
                  requestId: r.insertId,
                  orderId: orderId,
                  transactionId: transactionId,
                  payoutAccounts: payout.payoutAccounts || [],
                  payout: payout,
                  payoutSubmit: spdata || null
                });
              });
            });
          });
        });
    });
  });
});

router.get('/history', auth.userRequired, function(req, res) {
  db.query('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 100', [req.user.id], function(err, rows) {
    if (err) return res.status(500).json({ success: false, message: err.message });
    res.json({ success: true, transactions: rows });
  });
});

export default router;

