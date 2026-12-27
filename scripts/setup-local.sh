#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

echo "========================================================"
echo "  Kantorku Ai — Installer Otomatis PC Lokal (Mac/Linux/WSL2)"
echo "========================================================"

for cmd in php composer node npm python3; do
  if ! command -v "$cmd" >/dev/null 2>&1; then
    echo "[ERROR] '$cmd' belum terpasang di komputer ini."
    echo "Silakan pasang PHP 8.3+, Composer, Node.js 20+, dan Python 3 terlebih dahulu."
    exit 1
  fi
done

echo "[1/6] Menyiapkan file konfigurasi .env & database SQLite..."
if [ ! -f .env ]; then
  cp .env.example .env
fi
mkdir -p database storage/kantor-ai/accounts storage/kantor-ai/workspaces storage/kantor-ai/logs storage/kantor-ai/pids
touch database/database.sqlite

echo "[2/6] Memasang paket PHP (Composer)..."
composer install --no-interaction

php artisan key:generate --force --no-interaction || true
php artisan migrate --seed --force --no-interaction

echo "[3/6] Memasang paket Frontend & membangun UI..."
npm install
npm run build

echo "[4/6] Menyiapkan Python Virtualenv untuk Studio Video, Demo 9:16 & TTS..."
if [ ! -d storage/kantor-ai/tools/venv ]; then
  python3 -m venv storage/kantor-ai/tools/venv
fi
storage/kantor-ai/tools/venv/bin/pip install --upgrade pip >/dev/null 2>&1 || true
storage/kantor-ai/tools/venv/bin/pip install edge-tts pillow numpy >/dev/null 2>&1 || true

echo "[5/6] Menyiapkan Remotion Studio (Animasi 2D/3D)..."
if [ -f storage/kantor-ai/tools/remotion-studio/package.json ]; then
  (cd storage/kantor-ai/tools/remotion-studio && npm install --no-audit --no-fund) || true
fi

echo "[6/6] Membersihkan cache optimasi..."
php artisan optimize:clear

echo ""
echo "========================================================"
echo "  INSTALASI SELESAI! KANTORKU AI SIAP DIJALANKAN"
echo "========================================================"
echo "Jalankan perintah berikut untuk menghidupkan Web + Worker:"
echo "  composer run dev"
echo ""
echo "Akses Browser : http://localhost:8000"
echo "Email Login   : admin@kantor-ai.local"
echo "Password      : KantorAI!2026"
echo "Lalu buka tombol 'Setup Akun' di kanan atas untuk menempel API Key"
echo "(Gemini / Claude / OpenAI / OpenRouter / DeepSeek) atau Login CLI!"
