# Nobu BiFast Server & Logging

## Deskripsi
Aplikasi ini menjalankan server PHP untuk layanan BiFast, menyimpan log transaksi dan log server ke database SQLite, serta mengelola token API secara otomatis.

## Struktur Utama
- `run_bifast.bat` : Menjalankan PHP built-in server dan menyimpan log server ke folder `logs`.
- `transfer_bifast.php`, `inquiry_bifast.php`, `status_bifast.php` : Endpoint utama, log request/response ke SQLite.
- `get_token.php` : Mengambil dan menyimpan access token ke `token.json`.
- `import_server_log.php` : Mengimpor log server harian ke SQLite (sekali jalan).

## Instalasi
1. Pastikan PHP dan SQLite sudah terpasang.
2. Konfigurasikan credential di `config.php` (clientKey, partnerId, privateKey, dll).
3. Pastikan file `cacert.pem` tersedia di folder utama.

## Otomatisasi (Cron)
Agar token dan log server selalu terupdate, tambahkan ke cron (Linux) atau Task Scheduler (Windows):

### 1. Refresh Token Otomatis
Jalankan setiap 15 menit (atau sesuai expiry token):
```
*/30 * * * * php /path/to/get_token.php
```

### 2. Import Log Server Otomatis
Jalankan setiap jam (atau sesuai kebutuhan):
```
0 * * * * php /path/to/import_server_log.php
```


## Tabel SQLite
- `requests` : Menyimpan log transaksi (request/response).
- `server_logs` : Menyimpan log server dari file log harian.

## Catatan
- Untuk data log yang sangat besar, pertimbangkan backup dan rotasi database secara berkala.
- Jika performa mulai menurun, pertimbangkan migrasi ke database server seperti MySQL/PostgreSQL.

## Support
Jika ada kendala, cek file log dan pastikan credential serta file konfigurasi sudah benar.
