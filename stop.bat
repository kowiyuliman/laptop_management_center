@echo off
title Laptop Management Center - Stop Services
cd /d "%~dp0"

echo ===============================================================================
echo             MENGHENTIKAN LAYANAN LAPTOP MANAGEMENT CENTER [LMC]
echo ===============================================================================
echo.

:: 1. Hentikan proses pada Port 8000 [Laravel Server]
for /f "tokens=5" %%a in ('netstat -aon ^| findstr :8000 ^| findstr LISTENING') do (
    echo [OK] Menghentikan Web Server pada Port 8000 [PID: %%a]
    taskkill /f /pid %%a >nul 2>&1
)

:: 2. Hentikan proses pada Port 5173 [Vite Dev Server]
for /f "tokens=5" %%a in ('netstat -aon ^| findstr :5173 ^| findstr LISTENING') do (
    echo [OK] Menghentikan Vite Dev pada Port 5173 [PID: %%a]
    taskkill /f /pid %%a >nul 2>&1
)

:: 3. Hentikan proses Queue Worker [queue:work / queue:listen] milik LMC
powershell -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"name = 'php.exe'\" | Where-Object { \$_.CommandLine -like '*artisan queue:*' } | ForEach-Object { Stop-Process -Id \$_.ProcessId -Force -ErrorAction SilentlyContinue }" >nul 2>&1

:: 4. Hentikan proses window LMC
taskkill /f /fi "WINDOWTITLE eq *Laptop Management Center*" >nul 2>&1

echo.
echo ===============================================================================
echo  [LMC] Seluruh layanan berhasil dihentikan.
echo ===============================================================================
echo.
ping 127.0.0.1 -n 2 >nul
exit /b 0
