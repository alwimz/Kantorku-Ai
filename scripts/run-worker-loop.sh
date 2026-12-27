#!/usr/bin/env bash
set -u

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
QUEUE_NAMES="${1:-high,default}"
TIMEOUT_SEC="${2:-7200}"

cd "$APP_DIR" || exit 1
unset HTTP_PROXY HTTPS_PROXY http_proxy https_proxy ALL_PROXY all_proxy CURL_CA_BUNDLE SSL_CERT_FILE PIP_CERT NODE_EXTRA_CA_CERTS REQUESTS_CA_BUNDLE AWS_CA_BUNDLE GIT_SSL_CAINFO || true

while true; do
    php "$APP_DIR/artisan" kantor:watchdog >/dev/null 2>&1 || true
    php "$APP_DIR/artisan" queue:work --queue="$QUEUE_NAMES" --sleep=1 --tries=1 --timeout="$TIMEOUT_SEC" --max-time=3600
    sleep 2
done
