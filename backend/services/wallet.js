import db from '../config/db.js';

function getBalance(userId, cb) {
  db.query('SELECT balance FROM users WHERE id = ?', [userId], function(err, rows) {
    if (err) return cb(err);
    if (!rows || rows.length === 0) return cb(new Error('User not found'));
    cb(null, parseFloat(rows[0].balance));
  });
}

function runTx(userId, amount, type, refId, note, mode, cb) {
  db.getConnection(function(err, conn) {
    if (err) return cb(err);
    conn.beginTransaction(function(err) {
      if (err) { conn.release(); return cb(err); }
      conn.query('SELECT balance FROM users WHERE id = ? FOR UPDATE', [userId], function(err, rows) {
        if (err) { conn.rollback(function(){ conn.release(); }); return cb(err); }
        if (!rows || rows.length === 0) { conn.rollback(function(){ conn.release(); }); return cb(new Error('User not found')); }
        var bal = parseFloat(rows[0].balance);
        if (mode === 'debit' && bal < amount) {
          conn.rollback(function(){ conn.release(); });
          return cb(new Error('Insufficient balance'));
        }
        var newBal = mode === 'credit' ? bal + amount : bal - amount;
        conn.query('UPDATE users SET balance = ? WHERE id = ?', [newBal, userId], function(err) {
          if (err) { conn.rollback(function(){ conn.release(); }); return cb(err); }
          conn.query('INSERT INTO transactions (user_id, type, amount, balance_after, ref_id, note) VALUES (?,?,?,?,?,?)',
            [userId, type, amount, newBal, refId || null, note || null], function(err, r) {
            if (err) { conn.rollback(function(){ conn.release(); }); return cb(err); }
            conn.commit(function(err) {
              if (err) { conn.rollback(function(){ conn.release(); }); return cb(err); }
              conn.release();
              cb(null, { balance: newBal, transactionId: r.insertId });
            });
          });
        });
      });
    });
  });
}

function credit(userId, amount, type, refId, note, cb) { runTx(userId, amount, type, refId, note, 'credit', cb); }
function debit(userId, amount, type, refId, note, cb) { runTx(userId, amount, type, refId, note, 'debit', cb); }

export { getBalance, credit, debit };