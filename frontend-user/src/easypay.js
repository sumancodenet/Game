// EasyPay JavaScript SDK integration (https://easypay-sigma-two.vercel.app)
// Full checkout modal: QR, UPI links, bank details, payment submission.
//
// RECOMMENDED "Token Flow" (Option A):
//   - server creates a short-lived payment token via POST /api/payment-tokens
//   - browser NEVER receives apiKey/secretKey; `EasyPay.init('', '', { baseUrl })`
//   - `EasyPay.checkout({ token, amount, orderId })` — `token` satisfies init (hasToken)
//   - token locks amount + orderId; browser cannot tamper
//
// Base URL for SDK + API: https://easypay-sigma-two.vercel.app

const SDK_PATH = '/sdk/easypay-sdk.js';
const DEFAULT_BASE_URL = 'https://easypay-sigma-two.vercel.app';

let sdkPromise = null;

export function loadEasyPay(baseUrl) {
  const base = (baseUrl || DEFAULT_BASE_URL).replace(/\/$/, '');
  if (window.EasyPay) return Promise.resolve(window.EasyPay);
  if (sdkPromise) return sdkPromise;
  sdkPromise = new Promise(function (resolve, reject) {
    const script = document.createElement('script');
    script.src = base + SDK_PATH;
    script.async = true;
    script.setAttribute('data-easypay-sdk', '1');
    script.onload = function () { resolve(window.EasyPay); };
    script.onerror = function () { sdkPromise = null; reject(new Error('Failed to load EasyPay SDK')); };
    document.head.appendChild(script);
  });
  return sdkPromise;
}

// Option A: no keys in browser.
export async function easyPayInit(baseUrl) {
  const EP = await loadEasyPay(baseUrl);
  EP.init('', '', { baseUrl: (baseUrl || DEFAULT_BASE_URL).replace(/\/$/, '') });
  return EP;
}

// Payin checkout. `token` comes from YOUR server (POST /api/payment-tokens); order/token created server-side.
export async function easyPayPayinCheckout(opts) {
  const EP = await easyPayInit(opts.baseUrl);
  return EP.checkout({
    token: opts.token,
    orderId: opts.orderId,
    amount: opts.amount,
    currency: opts.currency || 'INR',
    customerName: opts.customerName || '',
    customerEmail: opts.customerEmail || '',
    customerPhone: opts.customerPhone || '',
    redirectUrl: opts.redirectUrl || (window.location.origin + '/wallet')
  });
}

// Payout checkout (you pay customer). transactionType: 'payout'.
// Payout orders are created server-side (POST /api/create-order transactionType=payout, x-api-key+x-secret-key)
// and payout details submitted server-side (POST /api/verify-payment transactionType=payout + fieldValues).
// NOTE: with Option A token flow, `token` applies to payin; payout is driven by your backend.
export async function easyPayPayoutCheckout(opts) {
  const EP = await easyPayInit(opts.baseUrl);
  return EP.checkout({
    amount: opts.amount,
    currency: opts.currency || 'INR',
    orderId: opts.orderId,
    transactionType: 'payout',
    token: opts.token,
    redirectUrl: opts.redirectUrl || (window.location.origin + '/wallet')
  });
}
