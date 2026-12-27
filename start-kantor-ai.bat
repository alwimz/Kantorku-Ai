@echo off
setlocal
title Kantor AI - Launcher Windows
cd /d "%~dp0"

if defined LOCALAPPDATA set "PATH=%LOCALAPPDATA%\agy\bin;%LOCALAPPDATA%\Microsoft\WinGet\Links;%PATH%"

echo ==============================================
echo   Menjalankan Kantor AI - Windows 10/11
echo ==============================================
echo.

where php >nul 2>nul
if errorlevel 1 (
  echo [ERROR] PHP belum terpasang atau belum masuk PATH.
  echo Jalankan di PowerShell Admin:
  echo   winget install -e --id PHP.PHP.8.3
  echo Lalu restart PC atau buka ulang folder ini.
  echo.
  pause
  exit /b 1
)

if not exist "database" mkdir "database"
if not exist "database\database.sqlite" type nul > "database\database.sqlite"
if not exist "storage\logs" mkdir "storage\logs"
if not exist "storage\framework\views" mkdir "storage\framework\views"
if not exist "storage\framework\sessions" mkdir "storage\framework\sessions"
if not exist "storage\framework\cache\data" mkdir "storage\framework\cache\data"
if not exist "storage\app\public" mkdir "storage\app\public"

if exist "vendor\autoload.php" goto :after_composer
where composer >nul 2>nul
if errorlevel 1 (
  echo [ERROR] Composer belum terpasang atau belum masuk PATH.
  echo Jalankan di PowerShell Admin:
  echo   winget install -e --id Composer.Composer
  echo Lalu restart PC dan klik start-kantor-ai.bat lagi.
  echo.
  pause
  exit /b 1
)
echo [SETUP] Menginstal dependency PHP via composer install...
call composer install --no-interaction
if errorlevel 1 goto :fail

:after_composer
if not exist ".env" (
  echo [SETUP] Membuat file .env dari .env.example...
  copy /Y ".env.example" ".env" >nul
  php artisan key:generate --force
  if errorlevel 1 goto :fail
)

findstr /b /c:"APP_KEY=base64:" ".env" >nul 2>nul
if errorlevel 1 (
  echo [SETUP] Membuat APP_KEY...
  php artisan key:generate --force
  if errorlevel 1 goto :fail
)

if exist "public\build\manifest.json" goto :after_npm
where npm >nul 2>nul
if errorlevel 1 goto :after_npm
echo [SETUP] Membangun aset frontend...
call npm install
call npm run build

:after_npm
echo [CACHE] Membersihkan cache tampilan dan route...
php artisan view:clear >nul 2>nul
php artisan route:clear >nul 2>nul

if not exist "storage\downloads\animation-kit\extracted\package.json" goto :after_animation_kit
echo [CHECK] Memeriksa runtime Animation Kit (22 Style)...
if not exist "storage\downloads\animation-kit\extracted\.venv\Scripts\python.exe" (
  echo [SETUP] Menyiapkan Python venv Animation Kit...
  pushd "storage\downloads\animation-kit\extracted"
  where py >nul 2>nul && py -3.12 -m venv .venv
  if not exist ".venv\Scripts\python.exe" (
    where python >nul 2>nul && python -m venv .venv
  )
  if exist ".venv\Scripts\python.exe" (
    echo [SETUP] Menginstal library Python Animation Kit...
    ".venv\Scripts\python.exe" -m pip install -r requirements.txt
  ) else (
    echo [WARN] Python 3.12 belum terpasang. Untuk render Animation Kit jalankan di PowerShell Admin:
    echo   winget install -e --id Python.Python.3.12
  )
  popd
)
if not exist "storage\downloads\animation-kit\extracted\node_modules\@remotion\cli\remotion-cli.js" (
  where npm >nul 2>nul
  if errorlevel 1 (
    echo [WARN] Node.js/npm belum terpasang. Untuk render Animation Kit jalankan:
    echo   winget install -e --id OpenJS.NodeJS.LTS
  ) else (
    echo [SETUP] Menginstal paket Remotion Animation Kit via npm install...
    pushd "storage\downloads\animation-kit\extracted"
    call npm install
    popd
  )
)

:after_animation_kit
echo [SETUP] Menjalankan migrasi dan seeder database...
php artisan migrate --force
if errorlevel 1 goto :fail
php artisan db:seed --force
if errorlevel 1 goto :fail

echo [CLEANUP] Memastikan worker lama berhenti sebelum menyalakan yang baru...
php artisan queue:restart >nul 2>nul
taskkill /FI "WINDOWTITLE eq KantorAI -*" /T /F >nul 2>nul
taskkill /FI "WINDOWTITLE eq Administrator: KantorAI -*" /T /F >nul 2>nul

echo [START] Menyalakan Worker Antrean dan Scheduler...
start "KantorAI - Worker Chat" /min cmd /k "cd /d ""%~dp0"" && php artisan queue:work --queue=chat --sleep=1 --tries=1 --timeout=600 --max-time=86400"
start "KantorAI - Worker Main" /min cmd /k "cd /d ""%~dp0"" && php artisan queue:work --queue=high,default --sleep=1 --tries=1 --timeout=5400 --max-time=86400"
start "KantorAI - Worker Builds" /min cmd /k "cd /d ""%~dp0"" && php artisan queue:work --queue=builds --sleep=1 --tries=1 --timeout=3600 --max-time=86400"
start "KantorAI - Scheduler" /min cmd /k "cd /d ""%~dp0"" && php artisan schedule:work"

echo.
echo [READY] Membuka Kantor AI di browser: http://127.0.0.1:8000
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:8000"

echo.
echo Jangan tutup jendela ini selama Kantor AI sedang aktif.
php -d memory_limit=512M -S 127.0.0.1:8000 -t public scripts\router.php
echo.
pause
exit /b 0

:fail
echo.
echo [ERROR] Terjadi kendala saat menjalankan Kantor AI.
echo Screenshot pesan di atas agar mudah diperbaiki.
pause
exit /b 1
