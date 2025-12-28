@echo off
:: === Konfigurasi ===
set PHP_PATH=C:\nobunew\php\php.exe
set HOST=0.0.0.0
set PORT=8001
set PROJECT_DIR=%cd%
set LOG_DIR=%PROJECT_DIR%\logs
set LOG_FILE=%LOG_DIR%\server_%date:~-4%%date:~4,2%%date:~7,2%.log

:: Buat folder log jika belum ada
if not exist "%LOG_DIR%" mkdir "%LOG_DIR%"

echo ======================================
echo  Menjalankan PHP Server di %HOST%:%PORT%
echo  Project Directory: %PROJECT_DIR%
echo  Log File: %LOG_FILE%
echo ======================================
echo Server Running...

:: Buka browser default ke index
start http://localhost:%PORT%/index.html

:: Jalankan PHP built-in server, arahkan stdout & stderr ke file log
"%PHP_PATH%" -S %HOST%:%PORT% -t "%PROJECT_DIR%" >> "%LOG_FILE%" 2>&1



pause

