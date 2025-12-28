<?php
// import_server_log.php
// Script untuk memasukkan log server (logs/server_YYYYMMDD.log) ke SQLite
date_default_timezone_set("Asia/Jakarta");
include 'db.php';

// Tentukan file log yang akan di-import (bisa diubah sesuai kebutuhan)
$logDate = date('Ymd');
$logFile = __DIR__ . "/logs/server_{$logDate}.log";

if (!file_exists($logFile)) {
    die("File log tidak ditemukan: $logFile\n");
}

// Buat tabel jika belum ada
db_create_server_logs_table($db);

// Baca file log baris per baris dan masukkan ke SQLite
$handle = fopen($logFile, "r");
if ($handle) {
    while (($line = fgets($handle)) !== false) {
        $line = trim($line);
        if ($line === '') continue;
        $stmt = $db->prepare('INSERT INTO server_logs (log_date, log_line, created_at) VALUES (?, ?, ?)');
        $stmt->execute([
            $logDate,
            $line,
            date('Y-m-d H:i:s')
        ]);
    }
    fclose($handle);
    echo "Import log selesai.\n";
} else {
    echo "Gagal membuka file log.\n";
}

// Fungsi untuk membuat tabel server_logs jika belum ada
function db_create_server_logs_table($db) {
    $db->exec('CREATE TABLE IF NOT EXISTS server_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        log_date TEXT,
        log_line TEXT,
        created_at TEXT
    )');
}
