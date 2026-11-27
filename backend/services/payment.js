import https from 'https';
import url from 'url';
import crypto from 'crypto';

function cfg() {
  return {
    baseUrl: process.env.EASYPAY_BASE_URL || 'https://easypay-sigma-two.vercel.app',
    apiKey: process.env.EASYPAY_API_KEY || '',
    secretKey: process.env.EASYPAY_SECRET_KEY || ''
  };
}

function request(method, path, headers, body, cb) {
  var c = cfg();
  var u = url.parse(c.baseUrl + path);
  var opts = { hostname: u.hostname, port: u.port || 443, path: u.path, method: method, headers: headers || {} };
  var req = https.request(opts, function(res) {
    var data = '';
    res.on('data', function(chunk) { data += chunk; });
    res.on('end', function() {
      var parsed = null;
      try { parsed = JSON.parse(data); } catch (e) { parsed = { raw: data }; }
      cb(null, res.statusCode, parsed);
    });
  });
  req.on('error', function(e) { cb(e); });
  if (body) req.write(body);
  req.end();
}

function createOrder(amount, orderId, extra, cb) {
  var c = cfg();
  extra = extra || {};
  var transactionType = extra.transactionType || 'payin';
  if (!c.apiKey) return cb(new Error('EASYPAY_API_KEY missing'));
  var body = JSON.stringify({
    amount: amount,
    currency: 'INR',
    orderId: orderId,
    transactionType: transactionType,
    customerName: extra.name || extra.customerName || '',
    customerEmail: extra.email || extra.customerEmail || '',
    customerPhone: extra.phone || extra.customerPhone || '',
    redirectUrl: extra.redirectUrl || '',
    webhookUrl: extra.webhookUrl || ''
  });
  var headers = { 'x-api-key': c.apiKey, 'x-secret-key': c.secretKey, 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(body) };
  request('POST', '/api/create-order', headers, body, function(err, status, data) {
    if (err) return cb(err);
    cb(null, data);
  });
}

function submitPayout(transactionId, fieldValues, paymentMethod, cb) {
  var c = cfg();
  if (!c.apiKey) return cb(new Error('EASYPAY_API_KEY missing'));
  // POST /api/verify-payment with Content-Type multipart/form-data
  var form = new FormData();
  form.append('transactionId', transactionId || '');
  form.append('paymentMethod', paymentMethod || 'upi');
  form.append('transactionType', 'payout');
  form.append('fieldValues', JSON.stringify(fieldValues || {}));
  fetch(c.baseUrl + '/api/verify-payment', {
    method: 'POST',
    headers: { 'x-api-key': c.apiKey, 'x-secret-key': c.secretKey },
    body: form
  }).then(function(res) {
    return res.json().catch(function() { return { success: false, message: 'Bad response' }; });
  }).then(function(data) { cb(null, data); }).catch(function(e) { cb(e); });
}

function orderStatus(orderId, cb) {
  var c = cfg();
  if (!c.apiKey) return cb(new Error('EASYPAY_API_KEY missing'));
  var headers = { 'x-api-key': c.apiKey, 'x-secret-key': c.secretKey };
  request('GET', '/api/order-status/' + encodeURIComponent(orderId), headers, null, function(err, status, data) {
    if (err) return cb(err);
    cb(null, data);
  });
}

function verifyCallback(payload, secretKey) {
  var c = cfg();
  var secret = secretKey || c.secretKey;
  var sig = payload.signature;
  var fields = (payload.signature_fields || '').split(',');
  var str = fields.map(function(k) { return k + '=' + payload[k]; }).join('&');
  var expected = crypto.createHmac('sha256', secret).update(str).digest('hex');
  return expected === sig;
}

function createPaymentToken(amount, orderId, extra, cb) {
  var c = cfg();
  extra = extra || {};
  var transactionType = extra.transactionType || 'payin';
  if (!c.apiKey) return cb(new Error('EASYPAY_API_KEY missing'));
  var body = JSON.stringify({
    amount: amount,
    currency: 'INR',
    orderId: orderId,
    customerName: extra.customerName || extra.name || '',
    customerEmail: extra.customerEmail || extra.email || '',
    customerPhone: extra.customerPhone || extra.phone || '',
    redirectUrl: extra.redirectUrl || '',
    webhookUrl: extra.webhookUrl || '',
    transactionType: transactionType,
    ttl: extra.ttl || 900
  });
  var headers = { 'x-api-key': c.apiKey, 'x-secret-key': c.secretKey, 'Content-Type': 'application/json', 'Content-Length': Buffer.byteLength(body) };
  request('POST', '/api/payment-tokens', headers, body, function(err, status, data) {
    if (err) return cb(err);
    cb(null, data);
  });
}

export { cfg, createOrder, createPaymentToken, orderStatus, verifyCallback, submitPayout };
