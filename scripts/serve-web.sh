#!/usr/bin/env bash
set -euo pipefail
ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
mkdir -p "$ROOT_DIR/storage/logs"
/usr/sbin/lsof -ti tcp:8000 | xargs kill -9 2>/dev/null || true
sleep 0.5
cd "$ROOT_DIR/public"
unset HTTP_PROXY HTTPS_PROXY http_proxy https_proxy ALL_PROXY all_proxy CURL_CA_BUNDLE SSL_CERT_FILE PIP_CERT NODE_EXTRA_CA_CERTS REQUESTS_CA_BUNDLE AWS_CA_BUNDLE GIT_SSL_CAINFO || true
export PHP_CLI_SERVER_WORKERS=6
exec php -d memory_limit=512M -S 0.0.0.0:8000 "$ROOT_DIR/scripts/router.php" >> "$ROOT_DIR/storage/logs/web-server.log" 2>&1
