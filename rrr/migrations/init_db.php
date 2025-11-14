<?php
// สร้างโฟลเดอร์ data และไฟล์ SQLite พร้อมตาราง
$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}
$dbFile = $dataDir . '/sales.db';
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE IF NOT EXISTS sales (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sale_date TEXT NOT NULL,
    item TEXT NOT NULL,
    amount REAL NOT NULL,
    profit REAL NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL
)");

// Only print when run from CLI to avoid sending output during web requests
if (php_sapi_name() === 'cli') {
    echo "Database initialized at: $dbFile\n";
}
