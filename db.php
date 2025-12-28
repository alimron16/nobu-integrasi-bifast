<?php
// db.php
$dbFile = __DIR__ . '/logs/requests.db';
try {
    $db = new PDO('sqlite:' . $dbFile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE IF NOT EXISTS requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        endpoint TEXT,
        request_body TEXT,
        response_body TEXT,
        created_at TEXT
    );');
    $db->exec('CREATE TABLE IF NOT EXISTS logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        log_type TEXT,
        log_message TEXT,
        created_at TEXT
    );');
        function log_message($type, $message) {
            global $db;
            $stmt = $db->prepare('INSERT INTO logs (log_type, log_message, created_at) VALUES (?, ?, ?)');
            $stmt->execute([$type, $message, date('Y-m-d H:i:s')]);
        }
} catch (Exception $e) {
    die('Failed to connect to SQLite: ' . $e->getMessage());
}
