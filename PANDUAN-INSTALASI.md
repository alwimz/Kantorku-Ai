# Panduan Instalasi & Konfigurasi Kantorku Ai (PC Lokal & VPS)

Kantorku Ai dirancang agar **mudah dipasang oleh siapa saja** — baik di komputer pribadi (**macOS, Windows WSL2, Linux**) maupun di **Server VPS Ubuntu/Debian**, dengan dukungan penuh **Multi-Provider API Key** (Google Gemini, Anthropic Claude, OpenAI, OpenRouter, DeepSeek, Groq/Ollama/Custom) maupun **Pool Akun Google CLI**.

---

## 1. Persyaratan Sistem Minimum

- **PHP 8.3+** (beserta ekstensi `sqlite3`, `curl`, `mbstring`, `xml`, `zip`, `gd`) + **Composer**
- **Node.js 20+** & **NPM**
- **Python 3.10+** (untuk engine Multi-Provider AI, Studio Video 9:16, Voiceover & Audio Game)
- **FFmpeg** *(opsional, wajib jika ingin merender Video UGC / Animasi 2D & 3D / Studio Demo 9:16)*

---

## 2. Instalasi Cepat di PC Lokal (macOS / Linux / Windows WSL2)

Cukup jalankan **3 baris perintah** di Terminal:

```bash
git clone <url-repository-anda> kantor-ai
cd kantor-ai
bash scripts/setup-local.sh
```

Setelah instalasi selesai, hidupkan server web (6 worker paralel anti-macet) beserta antrean AI worker:

```bash
composer run dev
```

Lalu buka browser ke **`http://localhost:8000`**:
- **Email Default:** `admin@kantor-ai.local`
- **Password Default:** `KantorAI!2026`

---

## 3. Cara Menghubungkan AI (Bebas Pilih API Key atau Akun CLI)

Klik tombol **Setup Akun** di pojok kanan atas dashboard:

### Opsi A — Menggunakan API Key Langsung (Tanpa Install CLI)
1. Buka **Tab 1 (`1. API Key Multi-Provider`)**.
2. Tempel API Key pada salah satu (atau beberapa) provider yang Anda miliki:
   - **Google Gemini API Key** (`aistudio.google.com`)
   - **Anthropic Claude API Key** (`console.anthropic.com`)
   - **OpenAI API Key** (`platform.openai.com`)
   - **OpenRouter API Key** (`openrouter.ai` — akses ratusan model dalam 1 saldo)
   - **DeepSeek API Key** (`platform.deepseek.com` — sangat hemat biaya)
   - **Custom Endpoint** (Groq, Together, Ollama lokal `http://127.0.0.1:11434/v1`, vLLM)
3. Begitu API Key ditempel (atau klik **Cek Key**), sistem memverifikasi key secara terenkripsi AES-256 dan **otomatis memunculkan dropdown daftar model resmi tepat di bawah API Key tersebut**.
4. Pilih model yang diinginkan lalu klik **Pakai Model**.

### Opsi B — Menggunakan Pool Akun Google CLI (Rotasi & Auto-Failover)
1. Buka **Tab 2 (`2. Pool Akun & Model CLI`)**.
2. Pilih **Model CLI Utama** & **Model Cadangan CLI**, lalu klik **Login Google (Browser)** pada kartu akun yang ingin dihubungkan.

---

## 4. Deploy Production di VPS Ubuntu / Debian (1 Perintah)

Login SSH ke VPS Ubuntu 22.04 / 24.04 atau Debian 12, clone proyek ke `/var/www/kantor-ai`, lalu jalankan:

```bash
cd /var/www/kantor-ai
sudo bash scripts/setup-vps.sh kantor.domain-anda.com
```

Skrip otomatis akan memasang & mengonfigurasi:
- PHP-FPM, Composer, Node.js 20, Python 3 venv (`edge-tts`, `pillow`, `numpy`), FFmpeg, Chromium, & Font Linux
- Database SQLite + akun admin awal
- Build aset produksi (`npm run build`)
- **Nginx** reverse proxy (`client_max_body_size 64M`)
- **Supervisor** background daemon (`kantor-ai-default` 2 worker paralel + `kantor-ai-builds` 1 worker) agar eksekusi proyek jalan terus 24/7 otomatis.

Untuk mengaktifkan HTTPS gratis (SSL Let's Encrypt):

```bash
sudo apt-get install -y certbot python3-certbot-nginx
sudo certbot --nginx -d kantor.domain-anda.com
```
