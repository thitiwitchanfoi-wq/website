const Database = require('better-sqlite3');
const path = require('path');
const fs = require('fs');

const dataDir = path.join(__dirname, 'data');
if (!fs.existsSync(dataDir)) {
  fs.mkdirSync(dataDir, { recursive: true });
}

const dbPath = path.join(dataDir, 'sales.db');
const db = new Database(dbPath);

db.exec(`
  CREATE TABLE IF NOT EXISTS sales (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sale_date TEXT NOT NULL,
    item TEXT NOT NULL,
    amount REAL NOT NULL,
    profit REAL NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
  )
`);

const cols = db.prepare('PRAGMA table_info(sales)').all();
const hasProfit = cols.some(col => col.name === 'profit');
if (!hasProfit) {
  db.exec('ALTER TABLE sales ADD COLUMN profit REAL NOT NULL DEFAULT 0');
}

module.exports = db;
