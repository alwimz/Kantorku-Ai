# Panduan Instalasi & Penggunaan Kantor AI (macOS • Windows • Linux)

Selamat datang di **Kantor AI** — ruang kantor virtual 3D dengan tim karyawan AI otonom untuk **Lantai 1 (Software House: Web, Mobile, Game)** dan **Lantai 2 (Studio Konten: Video 2D/3D Motion, UGC & Desain Sosmed + Auto-Post Repliz)**.

---

## 1. Kebutuhan Sistem (Minimal)
- **PHP 8.2+** (dengan ekstensi `sqlite3`, `curl`, `mbstring`, `xml`, `zip`) + **Composer**
- **Node.js 18+** (untuk Vite frontend, Remotion Video Studio, & QA Audit)
- **Python 3.10+** (untuk audio TTS & alat verifikasi video)
- **FFmpeg** (untuk render & mixing video MP4 Full HD `1080×1920`)
- **Google Chrome / Chromium** (disarankan untuk Render Video Remotion & Audit Visual UI)

---

## 2. Cara Menjalankan 1-Klik

### macOS (Apple Silicon / Intel)
1. Pastikan prasyarat terpasang (sekali saja):
   ```bash
   brew install php composer node python3 ffmpeg
   ```
2. Klik dua kali file **`start-kantor-ai.command`** di Finder (atau jalankan `./start-kantor-ai.command` di Terminal).
3. Browser otomatis membuka **`http://127.0.0.1:8000`**.

### Windows 10 / 11
1. Pasang prasyarat (sekali saja lewat PowerShell / Laragon / Herd):
   ```powershell
   winget install PHP.PHP.8.3 OpenJS.NodeJS.LTS Python.Python.3.12 Gyan.FFmpeg Google.Chrome
   ```
2. Klik dua kali file **`start-kantor-ai.bat`**.
3. Browser otomatis membuka **`http://127.0.0.1:8000`**.

### Linux (Ubuntu / Debian / VPS)
1. Pasang prasyarat:
   ```bash
   sudo apt update && sudo apt install -y php8.3 php8.3-cli php8.3-sqlite3 php8.3-curl php8.3-mbstring php8.3-xml composer nodejs npm python3 python3-venv ffmpeg chromium-browser
   ```
2. Jalankan:
   ```bash
   chmod +x start-kantor-ai.sh && ./start-kantor-ai.sh
   ```

---

## 3. Login Pertama & Kustomisasi Nama Brand (White-Label)
- **Email default:** lihat `KANTOR_ADMIN_EMAIL` di `.env` (default `admin@kantor-ai.local`)
- **Password default:** lihat `KANTOR_ADMIN_PASSWORD` di `.env` (default `KantorAI!2026`)
- **Ubah Nama Brand & Nama Owner:** edit di file `.env` (lalu refresh):
  ```env
  KANTOR_BRAND_NAME="Nama Kantor Anda"
  KANTOR_BRAND_SUBTITLE="BY NAMA ANDA"
  KANTOR_ADMIN_NAME="Bos Anda"
  ```

---

## 4. Setup Engine AI & Cek Kesiapan PC
1. Klik tombol **`Setup Akun`** di pojok kanan atas dashboard.
2. Buka tab **`Panduan Setup PC & VPS`** lalu klik **`Cek Kesiapan PC Sekarang`** untuk memastikan PHP, Node, Python, FFmpeg, Chrome, Engine AI, dan Database sudah berstatus **Siap ✓**.
3. Di tab **`Setup Engine AI & Akun`**, pilih salah satu mode:
   - **Pool Akun Google CLI (`agy`):** Login OAuth Google (mendukung multi-akun dengan rotasi otomatis saat kuota habis).
   - **API Key Langsung Universal:** Masukkan API Key Gemini, Claude, OpenAI, OpenRouter, Groq, atau DeepSeek.

---

## 5. Setup Auto-Post Sosmed Lantai 2 (Repliz — FB Page, IG, YouTube)
1. Masuk ke **`Lantai 2 • Studio Konten`**.
2. Klik **`Pengaturan Upload / Auto-Post`**.
3. Masukkan **Repliz Access Key** & **Secret Key** dari menu *Settings → Public API* di dashboard Repliz (paket Premium+), klik **Cek & Muat Akun Sosmed**, centang Facebook Page / Instagram / YouTube tujuan, lalu klik **Simpan**.
4. Setiap video baru yang selesai akan otomatis diunggah ke Repliz Storage dan dijadwalkan tayang — atau klik tombol 1-klik **`Post FB/IG/YT`** di tab Media proyek kapan saja.
