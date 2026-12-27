@echo off
setlocal
title Kantor AI - Reset Antrean Windows
cd /d "%~dp0"

if defined LOCALAPPDATA set "PATH=%LOCALAPPDATA%\agy\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%PATH%"

echo ==============================================
echo   Reset Antrean Macet Kantor AI - Windows
echo ==============================================
echo.
echo [1/4] Menghentikan proses agy.exe dan worker lama...
taskkill /IM agy.exe /T /F >nul 2>nul
taskkill /FI "WINDOWTITLE eq KantorAI -*" /T /F >nul 2>nul
taskkill /FI "WINDOWTITLE eq Administrator: KantorAI -*" /T /F >nul 2>nul

echo [2/4] Menghapus antrean macet (high dan default)...
php artisan queue:clear --queue=high --force
php artisan queue:clear --queue=default --force

echo [3/4] Membersihkan cache dan lock lama...
php artisan cache:clear
php artisan queue:restart >nul 2>nul
if exist "storage\kantor-ai\pids" del /q "storage\kantor-ai\pids\*.json" >nul 2>nul
if exist "storage\kantor-ai\pids" del /q "storage\kantor-ai\pids\*.pid" >nul 2>nul

echo [4/4] Selesai!
echo.
echo Sekarang:
echo   1. Klik 2x start-kantor-ai.bat
echo   2. Buka proyek yang ingin dilanjutkan di browser
echo   3. Klik tombol Lanjutkan
echo.
pause
exit /b 0
