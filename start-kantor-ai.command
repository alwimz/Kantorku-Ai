#!/bin/bash
# 1-Click Launcher Kantor AI untuk macOS (Klik 2x di Finder)
set -e

cd "$(dirname "$0")"
export PATH="/opt/homebrew/bin:/usr/local/bin:$HOME/.local/bin:$PATH"

echo "=============================================="
echo "  Menjalankan Kantor AI (macOS Launcher)..."
echo "=============================================="

if ! command -v php >/dev/null 2>&1; then
  echo "[ERROR] PHP belum terpasang. Jalankan: brew install php"
  read -p "Tekan Enter untuk menutup..."
  exit 1
fi

if [ ! -f ".env" ]; then
  echo "[SETUP] Membuat file .env dari .env.example..."
  cp .env.example .env
  php artisan key:generate --force
fi

if [ ! -f "database/database.sqlite" ]; then
  mkdir -p database
  touch database/database.sqlite
fi

if [ ! -d "vendor" ]; then
  echo "[SETUP] Menginstal dependency PHP (composer install)..."
  composer install --no-interaction
fi

if [ ! -d "public/build" ] && command -v npm >/dev/null 2>&1; then
  echo "[SETUP] Menginstal & membangun aset frontend (npm run build)..."
  npm install && npm run build
fi

php artisan migrate --force
php artisan db:seed --force

mkdir -p storage/logs

echo "[START] Menyalakan Worker Antrean (chat, high, default, builds) & Scheduler..."
php artisan queue:work --queue=chat --sleep=1 --tries=1 --timeout=600 --max-time=3600 >> storage/logs/worker-chat.log 2>&1 &
WORKER_CHAT_PID=$!
php artisan queue:work --queue=high,default --sleep=1 --tries=1 --timeout=5400 --max-time=3600 >> storage/logs/worker-main.log 2>&1 &
WORKER_MAIN_PID=$!
php artisan queue:work --queue=builds --sleep=1 --tries=1 --timeout=3600 --max-time=3600 >> storage/logs/worker-builds.log 2>&1 &
WORKER_BUILDS_PID=$!
php artisan schedule:work >> storage/logs/scheduler.log 2>&1 &
SCHED_PID=$!

cleanup() {
  echo ""
  echo "[STOP] Menghentikan Kantor AI..."
  kill "$WORKER_CHAT_PID" "$WORKER_MAIN_PID" "$WORKER_BUILDS_PID" "$SCHED_PID" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

(sleep 2 && open "http://127.0.0.1:8000") &

echo "[READY] Kantor AI berjalan di http://127.0.0.1:8000"
echo "        (Jangan tutup jendela Terminal ini selama Kantor AI digunakan)"
PHP_CLI_SERVER_WORKERS=6 php -d memory_limit=512M -S 127.0.0.1:8000 -t public scripts/router.php >> storage/logs/web-server.log 2>&1
