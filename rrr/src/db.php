<?php
// เชื่อมต่อฐานข้อมูล SQLite ผ่าน PDO
function get_db_pdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dbFile = __DIR__ . '/../data/sales.db';
        $dataDir = dirname($dbFile);
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }
        $pdo = new PDO('sqlite:' . $dbFile);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Ensure table exists (create silently) with profit column
        $pdo->exec("CREATE TABLE IF NOT EXISTS sales (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            sale_date TEXT NOT NULL,
            item TEXT NOT NULL,
            amount REAL NOT NULL,
            profit REAL NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )");

        // If table exists but profit column missing (older DB), add it
        $cols = [];
        $res = $pdo->query("PRAGMA table_info(sales)");
        foreach ($res->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $cols[] = $row['name'];
        }
        if (!in_array('profit', $cols, true)) {
            $pdo->exec("ALTER TABLE sales ADD COLUMN profit REAL NOT NULL DEFAULT 0");
        }
    }
    return $pdo;
}
