/* assets/js/app.js — Shared frontend JS for PHP platform */
const API = 'http://localhost/Game/api';

let token = null;
let role = null;

function showToast(msg, type = 'success') {
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.classList.add('show'), 10);
  setTimeout(() => { t.classList.remove('show'); setTimeout(() => t.remove(), 300); }, 2500);
}

async function request(route, opts = {}) {
  opts = opts || {};
  const headers = opts.headers || {};
  if (token) headers['Authorization'] = 'Bearer ' + token;
  if (opts.body && !headers['Content-Type']) headers['Content-Type'] = 'application/json';
  const res = await fetch(API + (route.startsWith('/') ? route : '/' + route), {
    method: opts.method || 'GET',
    headers: headers,
    body: opts.body ? (typeof opts.body === 'string' ? opts.body : JSON.stringify(opts.body)) : undefined
  });
  return res.json();
}

async function api(route, body, method = 'POST') {
  return request(route, { method, body });
}

function setPage(id) {
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  const p = document.getElementById(id);
  if (p) p.classList.add('active');
}

function fmtInr(n) {
  return '₹' + Number(n || 0).toFixed(2);
}

function colorHex(c) {
  return { green: '#20AD70', red: '#F45D65', violet: '#C15BEA' }[c] || '#7964F5';
}

function ballClass(c) {
  return { green: 'ball-green', red: 'ball-red', violet: 'ball-violet' }[c] || '';
}

async function loadBalance() {
  const d = await request('/user/wallet?action=balance');
  if (d.success) {
    document.querySelectorAll('.balance-val').forEach(el => el.textContent = fmtInr(d.balance));
  }
}

async function loadRound() {
  const d = await request('/user/game?action=round');
  if (d.success && d.round) {
    window.currentRound = d.round;
    const el = document.getElementById('round-info');
    if (el && d.round.status === 'betting' && d.round.betting_ends_at) {
      const left = Math.ceil((new Date(d.round.betting_ends_at) - new Date()) / 1000);
      document.getElementById('timer-display').textContent = Math.max(0, left);
    }
  }
}

// Poll round timer every second
setInterval(async () => {
  if (!window.currentRound || window.currentRound.status !== 'betting') return;
  const d = await request('/user/game?action=round');
  if (d.success && d.round) {
    const left = Math.ceil((new Date(d.round.betting_ends_at) - new Date()) / 1000);
    const el = document.getElementById('timer-display');
    if (el) el.textContent = Math.max(0, left);
    if (left <= 0) {
      window.currentRound.status = 'closed';
      loadGameHistory();
    }
  }
}, 1000);

async function loadGameHistory() {
  const d = await request('/user/game?action=history');
  if (d.success) {
    const container = document.getElementById('game-history-list');
    if (!container) return;
    container.innerHTML = '';
    (d.history || []).forEach(h => {
      const res = h.result || {};
      const c = ballClass(res.color);
      const row = document.createElement('div');
      row.className = 'history-row';
      row.innerHTML = `<span>${h.round_no || h.id}</span><span class="font-bold"><span class="ball ${c}">${res.number}</span>${res.number}</span><span>${res.size}</span><span class="font-bold capitalize" style="color:${colorHex(res.color)}">${res.color}</span>`;
      container.appendChild(row);
    });
  }
}

async function loadMyBets() {
  const d = await request('/user/history?action=bets');
  if (d.success) {
    const container = document.getElementById('my-bets-list');
    if (!container) return;
    container.innerHTML = '';
    (d.bets || []).slice(0, 8).forEach(b => {
      const color = b.status === 'won' ? '#20AD70' : b.status === 'lost' ? '#F45D65' : '#F5A64B';
      const row = document.createElement('div');
      row.className = 'history-row';
      row.innerHTML = `<span>#${b.round_id}</span><span>${b.selection}</span><span style="color:${color};font-weight:700">${b.status}</span><span>₹${Number(b.payout || 0).toFixed(0)}</span>`;
      container.appendChild(row);
    });
  }
}