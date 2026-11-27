import fs from 'fs/promises';
import path from 'path';
import mysql from 'mysql2';
import { query } from './db.js';

const sqlDir = path.resolve(process.cwd(), 'sql');

function q(sql, params) {
  return new Promise((resolve, reject) => {
    query(sql, params || [], function(err, results) {
      if (err) reject(err);
      else resolve(results);
    });
  });
}

function splitSql(sql) {
  const statements = [];
  let current = '';
  let inSingleQuote = false;
  let inDoubleQuote = false;
  let inBacktick = false;

  for (let i = 0; i < sql.length; i++) {
    const ch = sql[i];
    const next = sql[i + 1];

    if (inSingleQuote) {
      current += ch;
      if (ch === "'" && next !== "'") inSingleQuote = false;
      else if (ch === "'" && next === "'") { current += next; i++; }
      continue;
    }
    if (inDoubleQuote) {
      current += ch;
      if (ch === '"' && next !== '"') inDoubleQuote = false;
      else if (ch === '"' && next === '"') { current += next; i++; }
      continue;
    }
    if (inBacktick) {
      current += ch;
      if (ch === '`') inBacktick = false;
      continue;
    }

    if (ch === "'") { inSingleQuote = true; current += ch; continue; }
    if (ch === '"') { inDoubleQuote = true; current += ch; continue; }
    if (ch === '`') { inBacktick = true; current += ch; continue; }

    if (ch === ';') {
      const trimmed = current.trim();
      if (trimmed) statements.push(trimmed);
      current = '';
      continue;
    }

    current += ch;
  }

  const trimmed = current.trim();
  if (trimmed) statements.push(trimmed);

  return statements;
}

async function ensureDatabase() {
  const dbName = process.env.DB_NAME || 'gaming_db';
  const adminPool = mysql.createPool({
    host: process.env.DB_HOST || 'localhost',
    port: process.env.DB_PORT || 3306,
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || '',
    waitForConnections: true,
    connectionLimit: 2,
    queueLimit: 0
  });

  function qAdmin(sql) {
    return new Promise((resolve, reject) => {
      adminPool.query(sql, function(err, results) {
        if (err) reject(err);
        else resolve(results);
      });
    });
  }

  try {
    await qAdmin(`CREATE DATABASE IF NOT EXISTS \`${dbName}\``);
    console.log('[migrate] Database ensured: ' + dbName);
  } finally {
    adminPool.end();
  }
}

export async function runMigrations() {
  // Ensure the database exists first
  await ensureDatabase();

  // Migration tracking table
  await q(`CREATE TABLE IF NOT EXISTS migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    ran_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  )`);

  const rows = await q('SELECT name FROM migrations');
  const done = new Set(rows.map(r => r.name));

  const files = await fs.readdir(sqlDir);
  const sqlFiles = files.filter(f => f.endsWith('.sql')).sort();

  for (const file of sqlFiles) {
    if (done.has(file)) continue;

    const fullPath = path.join(sqlDir, file);
    const content = await fs.readFile(fullPath, 'utf-8');
    const statements = splitSql(content);

    for (const stmt of statements) {
      // Pool is already connected to a specific DB, skip USE
      if (/^\s*USE\s+/i.test(stmt)) continue;
      await q(stmt);
    }

    await q('INSERT INTO migrations (name) VALUES (?)', [file]);
    console.log('[migrate] Applied: ' + file);
  }

  console.log('[migrate] All migrations up to date.');
}
