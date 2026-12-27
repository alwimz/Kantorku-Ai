#!/usr/bin/env bash
# 1-Click Launcher Kantor AI untuk Linux (Ubuntu / Debian / Arch / WSL2)
set -e

cd "$(dirname "$0")"

echo "=============================================="
echo "  Menjalankan Kantor AI (Linux Launcher)..."
echo "=============================================="

if ! command -v php >/dev/null 2>&1; then
  echo "[ERROR] PHP belum terpasang. Jalankan: sudo apt install -y php8.3 php8.3-cli php8.3-sqlite3 php8.3-curl php8.3-mbstring php8.3-xml"
  exit 1
fi

if [ ! -f ".env" ]; then
  cp .env.example .env
  php artisan key:generate --force
fi

if [ ! -f "database/database.sqlite" ]; then
  mkdir -p database
  touch database/database.sqlite
fi

if [ ! -d "vendor" ]; then
  composer install --no-interaction
fi

if [ ! -d "public/build" ] && command -v npm >/dev/null 2>&1; then
  npm install && npm run build
fi

php artisan migrate --force
php artisan db:seed --force

php artisan queue:listen --queue=chat,default --timeout=0 --tries=1 > storage/logs/worker-main.log 2>&1 &
WORKER_MAIN_PID=$!
php artisan queue:listen --queue=builds --timeout=0 --tries=1 > storage/logs/worker-builds.log 2>&1 &
WORKER_BUILDS_PID=$!

cleanup() {
  echo ""
  echo "[STOP] Menghentikan Kantor AI..."
  kill "$WORKER_MAIN_PID" "$WORKER_BUILDS_PID" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

if command -v xdg-open >/dev/null 2>&1; then
  (sleep 2 && xdg-open "http://127.0.0.1:8000" >/dev/null 2>&1) &
fi

echo "[READY] Kantor AI berjalan di http://127.0.0.1:8000"
PHP_CLI_SERVER_WORKERS=6 php -d memory_limit=512M -S 127.0.0.1:8000 -t public scripts/router.php >> storage/logs/web-server.log 2>&1
