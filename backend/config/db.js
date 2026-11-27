import mysql from 'mysql2';

var pool = mysql.createPool({
  host: process.env.DB_HOST || 'localhost',
  port: process.env.DB_PORT || 3306,
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  database: process.env.DB_NAME || 'gaming_db',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0
});

function query(sql, params, cb) {
  pool.query(sql, params || [], function(err, results) {
    if (cb) cb(err, results);
  });
}

function getConnection(cb) {
  pool.getConnection(cb);
}

export { pool, query, getConnection };
export default { pool: pool, query: query, getConnection: getConnection };