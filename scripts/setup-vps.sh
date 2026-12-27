#!/usr/bin/env bash
set -euo pipefail

DOMAIN="${1:-_}"
APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
WEB_USER="${SUDO_USER:-www-data}"

if [ "$(id -u)" -ne 0 ]; then
  echo "[ERROR] Jalankan skrip VPS ini dengan sudo: sudo bash scripts/setup-vps.sh domain-anda.com"
  exit 1
fi

echo "========================================================"
echo "  Kantorku Ai — Production Installer Ubuntu/Debian VPS"
echo "  Domain: $DOMAIN | Path: $APP_DIR"
echo "========================================================"

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common curl git unzip sqlite3 ffmpeg supervisor nginx \
  python3 python3-venv python3-pip fonts-dejavu-core fonts-liberation fonts-noto-core chromium-browser || \
apt-get install -y software-properties-common curl git unzip sqlite3 ffmpeg supervisor nginx \
  python3 python3-venv python3-pip fonts-dejavu-core fonts-liberation fonts-noto-core chromium

if ! command -v php >/dev/null 2>&1; then
  add-apt-repository -y ppa:ondrej/php
  apt-get update -y
  apt-get install -y php8.3-fpm php8.3-cli php8.3-sqlite3 php8.3-mysql php8.3-pgsql php8.3-curl \
    php8.3-mbstring php8.3-xml php8.3-zip php8.3-gd php8.3-bcmath
fi

if ! command -v composer >/dev/null 2>&1; then
  curl -fsSL https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

if ! command -v node >/dev/null 2>&1; then
  curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
  apt-get install -y nodejs
fi

cd "$APP_DIR"
if [ ! -f .env ]; then
  cp .env.example .env
  sed -i "s|APP_ENV=local|APP_ENV=production|g" .env
  sed -i "s|APP_DEBUG=true|APP_DEBUG=false|g" .env
  if [ "$DOMAIN" != "_" ]; then
    sed -i "s|APP_URL=http://localhost:8000|APP_URL=https://${DOMAIN}|g" .env
  fi
fi

mkdir -p database storage/kantor-ai/accounts storage/kantor-ai/workspaces storage/kantor-ai/logs storage/kantor-ai/pids
touch database/database.sqlite

composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force --no-interaction || true
php artisan migrate --seed --force --no-interaction

npm install
npm run build

python3 -m venv storage/kantor-ai/tools/venv
storage/kantor-ai/tools/venv/bin/pip install --upgrade pip
storage/kantor-ai/tools/venv/bin/pip install edge-tts pillow numpy

if [ -f storage/kantor-ai/tools/remotion-studio/package.json ]; then
  (cd storage/kantor-ai/tools/remotion-studio && npm install --no-audit --no-fund) || true
fi

chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache" "$APP_DIR/database"

PHP_SOCK="$(ls /run/php/php*-fpm.sock 2>/dev/null | head -n 1 || echo '/run/php/php8.3-fpm.sock')"

cat >/etc/nginx/sites-available/kantor-ai <<EOF
server {
    listen 80;
    server_name ${DOMAIN};
    root ${APP_DIR}/public;
    index index.php;
    client_max_body_size 64M;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_SOCK};
        fastcgi_read_timeout 300;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

ln -sf /etc/nginx/sites-available/kantor-ai /etc/nginx/sites-enabled/kantor-ai
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

cat >/etc/supervisor/conf.d/kantor-ai-workers.conf <<EOF
[program:kantor-ai-chat]
process_name=%(program_name)s_%(process_num)02d
command=php ${APP_DIR}/artisan queue:work --queue=chat --sleep=1 --tries=1 --timeout=600 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/worker-chat.log

[program:kantor-ai-default]
process_name=%(program_name)s_%(process_num)02d
command=php ${APP_DIR}/artisan queue:work --queue=high,default --sleep=1 --tries=1 --timeout=5400 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/worker-default.log

[program:kantor-ai-builds]
process_name=%(program_name)s_%(process_num)02d
command=php ${APP_DIR}/artisan queue:work --queue=builds --sleep=1 --tries=1 --timeout=3600 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=${APP_DIR}/storage/logs/worker-builds.log
EOF

cat >/etc/cron.d/kantor-ai-scheduler <<EOF
* * * * * www-data php ${APP_DIR}/artisan schedule:run >> /dev/null 2>&1
EOF
chmod 0644 /etc/cron.d/kantor-ai-scheduler

supervisorctl reread
supervisorctl update
supervisorctl restart kantor-ai-chat:* kantor-ai-default:* kantor-ai-builds:* || true

echo ""
echo "========================================================"
echo "  DEPLOY VPS BERHASIL!"
echo "  URL   : http://${DOMAIN}"
echo "  Login : admin@kantor-ai.local / KantorAI!2026"
echo "  (Segera ganti password admin & tempel API Key di Setup Akun)"
echo "========================================================"
