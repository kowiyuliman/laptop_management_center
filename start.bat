@echo off
title Laptop Management Center (LMC)
cd /d "%~dp0"

cls
echo ===============================================================================
echo                   LAPTOP MANAGEMENT CENTER [LMC] - STARTUP
echo ===============================================================================
echo.

:: 1. Verifikasi PHP
where php >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] PHP tidak ditemukan di sistem!
    echo         Pastikan Laragon atau PHP sudah terpasang dan terdaftar di PATH.
    echo.
    pause
    exit /b 1
)

:: 2. Verifikasi Node.js
where node >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] Node.js tidak ditemukan di sistem!
    echo         Pastikan Node.js sudah terpasang dan terdaftar di PATH.
    echo.
    pause
    exit /b 1
)

:: 3. Verifikasi Status Database MySQL [Port 3306]
netstat -ano | findstr :3306 >nul 2>&1
if %errorlevel% neq 0 (
    echo [PERINGATAN] MySQL [port 3306] belum aktif!
    echo             Pastikan Laragon atau service MySQL sudah di-Start agar
    echo             aplikasi dapat terhubung ke database lmc_db.
    echo.
)

:: 4. Cek apakah Port 8000 masih menggantung dari sesi sebelumnya
netstat -aon | findstr :8000 | findstr LISTENING >nul 2>&1
if %errorlevel% equ 0 (
    echo [INFO] Port 8000 sedang digunakan. Membersihkan sesi sebelumnya...
    for /f "tokens=5" %%a in ('netstat -aon ^| findstr :8000 ^| findstr LISTENING') do taskkill /f /pid %%a >nul 2>&1
)

:: 5. Timer otomatis buka browser [jeda 3 detik agar server siap]
start "" cmd /c "ping 127.0.0.1 -n 4 >nul & start http://localhost:8000"

echo [LMC] Memulai seluruh layanan aplikasi...
echo.
echo ===============================================================================
echo  [^>] Web App      : http://localhost:8000
echo  [^>] Vite Dev     : http://localhost:5173
echo  [^>] Worker Deploy: Jalur VIP [queue=default]
echo  [^>] Worker Scan  : 2 Worker Paralel [queue=compliance]
echo -------------------------------------------------------------------------------
echo  Browser akan terbuka otomatis dalam 3 detik.
echo  Tekan [Ctrl + C] di jendela ini untuk menghentikan seluruh layanan.
echo ===============================================================================
echo.

:: 6. Jalankan Web Server, Worker Deploy VIP, 2 Worker Scan Paralel, dan Vite Dev
if exist "node_modules\.bin\concurrently.cmd" (
    call node_modules\.bin\concurrently.cmd -k -c "#60a5fa,#c084fc,#2dd4bf,#2dd4bf,#34d399" "php artisan serve --port=8000" "php artisan queue:work --queue=default --sleep=1 --tries=1 --timeout=120" "php artisan queue:work --queue=compliance --sleep=2 --tries=1 --timeout=30" "php artisan queue:work --queue=compliance --sleep=2 --tries=1 --timeout=30" "npm run dev" --names="SERVER,DEPLOY,SCAN_1,SCAN_2,VITE"
) else (
    call npx concurrently -k -c "#60a5fa,#c084fc,#2dd4bf,#2dd4bf,#34d399" "php artisan serve --port=8000" "php artisan queue:work --queue=default --sleep=1 --tries=1 --timeout=120" "php artisan queue:work --queue=compliance --sleep=2 --tries=1 --timeout=30" "php artisan queue:work --queue=compliance --sleep=2 --tries=1 --timeout=30" "npm run dev" --names="SERVER,DEPLOY,SCAN_1,SCAN_2,VITE"
)

echo.
echo ===============================================================================
echo  [LMC] Layanan telah dihentikan.
echo ===============================================================================
pause
