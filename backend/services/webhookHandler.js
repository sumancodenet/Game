import * as payment from './payment.js';
import * as wallet from './wallet.js';
import db from '../config/db.js';

// EasyPay Webhooks & Callbacks
//  - payment.submitted: customer submitted UTR/proof -> order becomes "initiated"; user sees PENDING. No signature on this event.
//  - payment.status: admin approved/rejected -> verify HMAC-SHA256 signature; on success credit wallet + set status.
// Best practices: return 200 OK within 10s; reconcile by transactionId/orderId; verify HMAC-SHA256; IDEMPOTENT.
function handleEasyPayCallback(payload, res) {
  payload = payload || {};

  console.log('[easypay webhook] payload=%o', payload);

  var secret = process.env.EASYPAY_SECRET_KEY || '';
  var event = String(payload.event || payload.type || payload.eventType || payload.event_name || '').toLowerCase();
  var status = String(payload.status || payload.paymentStatus || payload.payment_status || payload.state || '').toLowerCase();
  var transactionType = String(payload.transactionType || payload.transaction_type || 'payin').toLowerCase();
  var orderId = payload.orderId || payload.order_id || payload.merchantOrderId || payload.merchant_order_id;
  var transactionId = payload.transactionId || payload.transaction_id || payload.txnId || null;

  console.log('[easypay webhook] event=%s status=%s type=%s orderId=%s txnId=%s', event, status, transactionType, orderId, transactionId);

  if (!orderId) return res.status(400).send('orderId required');

  var isSuccess = ['success', 'completed', 'paid', 'approved', 'captured', 'settled'].indexOf(status) !== -1;
  var isFailed = ['failed', 'rejected', 'cancelled', 'canceled', 'expired'].indexOf(status) !== -1;
  var isSubmitted = event.indexOf('submitted') !== -1 || status === 'submitted' || status === 'initiated' || status === 'pending';

  // --- payment.submitted: payment proof submitted; mark initiated (pending), don't credit yet. ---
  if (isSubmitted && !isSuccess && !isFailed) {
    db.query(
      'UPDATE payment_orders SET status = IF(status = "success", status, "initiated"), transaction_id = COALESCE(?, transaction_id) WHERE order_id = ?',
      [transactionId, orderId],
      function () { res.sendStatus(200); }
    );
    return;
  }

  // --- payment.status: admin approve/reject. Verify HMAC-SHA256 signature when a secret is configured. ---
  if (secret) {
    var ok = payment.verifyCallback(payload, secret);
    if (!ok) {
      console.warn('[easypay webhook] bad signature for orderId=%s', orderId);
      return res.status(401).send('bad signature');
    }
  }

  db.query('SELECT * FROM payment_orders WHERE order_id = ?', [orderId], function (err, rows) {
    // Idempotent: unknown/duplicate order -> still 200 OK.
    if (err || !rows || rows.length === 0) {
      console.warn('[easypay webhook] order not found: %s', orderId);
      return res.sendStatus(200);
    }
    var order = rows[0];

    if (isSuccess) {
      // IDEMPOTENT: never credit twice for the same order.
      if (order.status === 'success') return res.sendStatus(200);

      db.query(
        'UPDATE payment_orders SET status = "success", transaction_id = COALESCE(?, transaction_id) WHERE id = ?',
        [transactionId, order.id],
        function (updateErr) {
          if (updateErr) {
            console.error('[easypay webhook] update failed:', updateErr.message);
            return res.sendStatus(200);
          }

          // payout (you pay customer) must NOT credit the user's wallet; only payin deposit credits.
          if (transactionType === 'payout') return res.sendStatus(200);

          wallet.credit(order.user_id, parseFloat(order.amount), 'deposit', orderId, 'Deposit via EasyPay', function (creditErr, result) {
            if (creditErr) {
              console.error('[easypay webhook] credit failed:', creditErr.message);
            } else {
              console.log('[easypay webhook] credited user=%s amount=%s balance=%s', order.user_id, order.amount, result && result.balance);
              if (result && result.transactionId) {
                db.query('UPDATE transactions SET balance_after = ? WHERE id = ?', [result.balance, result.transactionId], function () {});
              }
            }
            res.sendStatus(200);
          });
        }
      );
    } else if (isFailed) {
      db.query('UPDATE payment_orders SET status = "failed", transaction_id = COALESCE(?, transaction_id) WHERE id = ?', [transactionId, order.id], function () {
        res.sendStatus(200);
      });
    } else {
      res.sendStatus(200);
    }
  });
}

export { handleEasyPayCallback };
