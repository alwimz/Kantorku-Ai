<div align="center">

# Kantorku Ai

### Kantor Virtual 3D Karyawan AI Otonom

**Developed & Created by [Muh Alwi Syahrir](https://github.com/alwimz)**

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![Node.js](https://img.shields.io/badge/Node.js-20+-339933?style=for-the-badge&logo=nodedotjs&logoColor=white)
![Python](https://img.shields.io/badge/Python-3.10+-3776AB?style=for-the-badge&logo=python&logoColor=white)
![Three.js](https://img.shields.io/badge/3D_Office-Virtual_HQ-0C3249?style=for-the-badge)

*Ruang kantor virtual 3D interaktif yang mengorkestrasi tim karyawan AI otonom dalam dua lantai terpisah: **Software House (Lantai 1)** dan **Studio Konten & Desain (Lantai 2)**.*

</div>

---

## Kredit & Developer

| Peran | Nama / Sumber |
|---|---|
| **Creator & Lead Developer** | **Muh Alwi Syahrir** |
| **Konsep & Arsitektur Sistem** | Kantorku Ai — Autonomous 3D Virtual Office |
| **Style Studio & Animation Kit** | **Ratware Animation Kit** *(referensi style 2D/3D, motion & Remotion Studio Lantai 2 — paket kit & model lokal di-exclude dari repo publik)* |
| **Stack Utama** | Laravel 12 · SQLite/MySQL · Vite · Tailwind CSS · Three.js 3D · Python 3 · FFmpeg · Remotion |

---

## Preview Kantor Virtual 3D

<table>
  <tr>
    <td align="center" width="50%">
      <img src="public/landing/visual-lantai-1.jpg" alt="Preview Lantai 1 — Software House" width="100%" />
      <br />
      <b>Lantai 1 — AI Software House</b>
    </td>
    <td align="center" width="50%">
      <img src="public/landing/visual-lantai-2.jpg" alt="Preview Lantai 2 — Studio Konten" width="100%" />
      <br />
      <b>Lantai 2 — AI Studio Konten</b>
    </td>
  </tr>
</table>

### Contoh Hasil Output Lantai 2 (Studio Konten 9:16)

<table>
  <tr>
    <td align="center" width="33%">
      <img src="public/landing/poster-drama-2d.jpg" alt="Drama 2D Motion" width="100%" />
      <br /><sub>Animasi Drama 2D</sub>
    </td>
    <td align="center" width="33%">
      <img src="public/landing/poster-anatomi-3d.jpg" alt="Visual Anatomi 3D" width="100%" />
      <br /><sub>Visual Edukasi 3D</sub>
    </td>
    <td align="center" width="33%">
      <img src="public/landing/poster-peta-sejarah.jpg" alt="Peta Sejarah Motion" width="100%" />
      <br /><sub>Motion Peta Sejarah</sub>
    </td>
  </tr>
</table>

---

## Penjelasan Lantai 1 & Lantai 2

Kantorku Ai memisahkan seluruh alur kerja AI menjadi **2 lantai kantor 3D** dengan karyawan spesialis masing-masing yang bekerja berurutan secara otomatis melalui background queue (*auto-review & auto-fix loop*).

### Lantai 1 — AI Software House (Web, Backend & Mobile)
Mengubah brief singkat menjadi aplikasi web, REST API, maupun mobile app lengkap dengan pengujian otomatis, screenshot UI, dan audit keamanan OWASP.

| Karyawan AI | Role | Tugas Utama |
|---|---|---|
| **Iyan** | Product Manager (PM) | Memecah brief menjadi PRD, daftar fitur wajib, user flow, acceptance criteria, serta approval akhir. |
| **Winda** | UI/UX Designer | Merancang design system, palet warna, tipografi, tata letak responsif Desktop & Mobile, serta empty/error state. |
| **Alif** | Backend & Web Engineer | Membangun arsitektur database, migrasi, REST API, auth/RBAC, serta Web Admin Dashboard. |
| **Iwar** | Mobile App Engineer | Membangun aplikasi mobile (Flutter / Expo React Native) yang terhubung ke REST API backend. |
| **Adi** | QA & Visual Reviewer | Menjalankan automated test, build check, serta mengambil screenshot UI Desktop & Mobile untuk deteksi bug/overflow. |
| **Ikram** | Security & Code Auditor | Audit keamanan menyeluruh (SQLi, XSS, CSRF, IDOR, kebocoran secret, validasi upload) & kualitas kode. |

**Alur Kerja Lantai 1:**  
`Brief Proyek` → **Iyan (PM)** → **Winda (UI/UX)** → **Alif (Web/API)** & **Iwar (Mobile)** → **Adi (QA Visual)** & **Ikram (Security)** → *(Auto-Fix Loop jika ada temuan)* → **Approval PM** → **Siap Review / Deploy**.

---

### Lantai 2 — AI Studio Konten (Video 2D/3D Motion, UGC & Sosmed)
Memproduksi konten vertikal `9:16` (`1080×1920`), naskah, voiceover TTS, visual/animasi 2D & 3D, QC frame-by-frame, hingga paket publikasi media sosial.

| Karyawan AI | Role | Tugas Utama |
|---|---|---|
| **Raka** | Trend, Topic & Product Strategist | Riset topik, angle hook, positioning konten/produk, dan arah strategi publikasi. |
| **Sinta** | Scriptwriter & UGC Scene Director | Menulis naskah, dialog/voiceover, pembagian adegan (*storyboard*), dan caption/CTA. |
| **Dito** | AI Visual & Motion Studio Producer | Menghasilkan aset visual 2D/3D, audio TTS, komposisi Remotion/FFmpeg, dan render video MP4 Full HD. |
| **Tari** | Video, Audio & Frame Reviewer | Memeriksa sinkronisasi audio, subtitle, kualitas frame, pacing, serta kelayakan visual video. |
| **Nadia** | Compliance & Platform Posting Packager | Audit kepatuhan platform (FB, IG, TikTok, YouTube), metadata SEO, serta integrasi penjadwalan/auto-post (mis. Repliz). |

**Alur Kerja Lantai 2:**  
`Brief Konten` → **Raka (Strategist)** → **Sinta (Script)** → **Dito (Producer/Render)** → **Tari (Reviewer)** → **Nadia (Compliance & Packager)** → **Siap Tayang / Auto-Post**.

---

## Fitur Unggulan

- **Kantor Virtual 3D Interaktif** dengan status karyawan real-time (`Tidak Bekerja`, `Menunggu`, `Sedang Bekerja`, `Selesai`, `Komando Aktif`).
- **Multi-Provider AI Engine:**
  - **API Key Langsung** (Google Gemini, Anthropic Claude, OpenAI, OpenRouter, DeepSeek, Groq/Together/Ollama/Custom OpenAI-compatible).
  - **Pool Akun Google CLI (`agy`)** dengan rotasi & auto-failover saat rate limit (`429` / kuota habis).
- **1-Click Launcher** untuk **macOS** (`start-kantor-ai.command`), **Windows** (`start-kantor-ai.bat`), dan **Linux/VPS** (`start-kantor-ai.sh` / `scripts/setup-vps.sh`).
- **White-Label Ready** (ubah nama brand, subtitle, dan nama owner cukup lewat `.env`).

> **Catatan ukuran repo:** File binary/media besar (`yt-dlp`, video demo `.mp4`, dan library audio `.wav` mentah) sengaja di-exclude dari repo publik agar proses `git clone` cepat dan ringan. Semua gambar preview tetap disertakan.

---

## Persyaratan Sistem

- **PHP 8.3+** (ekstensi: `sqlite3`, `curl`, `mbstring`, `xml`, `zip`, `gd`) & **Composer**
- **Node.js 20+** & **NPM**
- **Python 3.10+** (untuk engine TTS, Studio Video 9:16 & utilitas media)
- **FFmpeg** *(wajib untuk render & mixing video MP4 di Lantai 2)*
- **Google Chrome / Chromium** *(disarankan untuk Render Remotion & Audit Visual QA)*

---

## Panduan Setup

### 1. macOS (Apple Silicon / Intel)

1. Pasang prasyarat (sekali saja):
   ```bash
   brew install php composer node python3 ffmpeg
   ```
2. Clone repository & jalankan installer otomatis:
   ```bash
   git clone https://github.com/alwimz/Kantorku-Ai.git kantor-ai
   cd kantor-ai
   bash scripts/setup-local.sh
   ```
3. Jalankan aplikasi (pilih salah satu):
   - **Cara 1-Klik:** klik dua kali **`start-kantor-ai.command`** di Finder (atau `./start-kantor-ai.command`).
   - **Via Terminal:** `composer run dev`
4. Buka browser di **`http://127.0.0.1:8000`**.

---

### 2. Windows 10 / 11

#### Opsi A — Native Windows (`start-kantor-ai.bat`)
1. Pasang prasyarat sekali saja lewat PowerShell *(atau gunakan Laragon / Laravel Herd)*:
   ```powershell
   winget install PHP.PHP.8.3 OpenJS.NodeJS.LTS Python.Python.3.12 Gyan.FFmpeg Google.Chrome
   ```
   Pastikan **Composer** juga sudah terpasang (`composer --version`) dan ekstensi `sqlite3`, `curl`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd` aktif di `php.ini`.
2. Clone repository:
   ```powershell
   git clone https://github.com/alwimz/Kantorku-Ai.git kantor-ai
   cd kantor-ai
   ```
3. Klik dua kali **`start-kantor-ai.bat`** (otomatis menyiapkan `.env`, database SQLite, migrasi, build frontend, server web, & queue worker).
4. Browser otomatis membuka **`http://127.0.0.1:8000`**.

#### Opsi B — Windows WSL2 (Ubuntu)
Jika ingin pengalaman paling identik dengan server Linux:
```bash
git clone https://github.com/alwimz/Kantorku-Ai.git kantor-ai
cd kantor-ai
bash scripts/setup-local.sh
composer run dev
```

---

### 3. Deploy Production di VPS (Ubuntu 22.04 / 24.04 / Debian 12)

1. Login SSH ke VPS, clone proyek ke `/var/www/kantor-ai`:
   ```bash
   sudo git clone https://github.com/alwimz/Kantorku-Ai.git /var/www/kantor-ai
   cd /var/www/kantor-ai
   ```
2. Jalankan **production installer 1 perintah** (ganti domain Anda):
   ```bash
   sudo bash scripts/setup-vps.sh kantor.domain-anda.com
   ```
   Skrip otomatis memasang & mengatur:
   - PHP-FPM 8.3, Composer, Node.js 20, Python 3 venv (`edge-tts`, `pillow`, `numpy`), FFmpeg, Chromium & Font Linux
   - File `.env` mode produksi, database SQLite, migrasi + seeder akun admin awal
   - Build aset Vite (`npm run build`)
   - **Nginx** reverse proxy (`client_max_body_size 64M`)
   - **Supervisor** background worker (`default` & `builds`) agar antrean AI berjalan 24/7 otomatis
3. Aktifkan HTTPS gratis (SSL Let's Encrypt):
   ```bash
   sudo apt-get install -y certbot python3-certbot-nginx
   sudo certbot --nginx -d kantor.domain-anda.com
   ```
4. *(Opsional)* Menjalankan langsung tanpa Nginx via skrip Linux:
   ```bash
   chmod +x start-kantor-ai.sh && ./start-kantor-ai.sh
   ```

---

## Login Default & Kustomisasi White-Label

- **URL Lokal:** `http://127.0.0.1:8000`
- **Email Default:** `admin@kantor-ai.local`
- **Password Default:** `KantorAI!2026` *(segera ubah di `.env` atau menu akun saat dipakai di VPS publik!)*

Kustomisasi nama brand di `.env`:
```env
APP_NAME="Kantorku Ai"
KANTOR_BRAND_NAME="Kantorku Ai"
KANTOR_BRAND_SUBTITLE="BY MUH ALWI SYAHRIR"
KANTOR_ADMIN_NAME="Bos Alwi"
KANTOR_ADMIN_EMAIL=admin@kantor-ai.local
KANTOR_ADMIN_PASSWORD=GantiPasswordKuat!
```

## Menghubungkan Engine AI

1. Klik tombol **`Setup Akun`** di pojok kanan atas dashboard.
2. Pilih salah satu mode:
   - **Tab `1. API Key Multi-Provider`** — tempel API Key (Gemini / Claude / OpenAI / OpenRouter / DeepSeek / Custom Endpoint/Ollama), klik **Cek Key**, pilih model yang muncul otomatis, lalu klik **Pakai Model**.
   - **Tab `2. Pool Akun & Model CLI`** — gunakan akun Google CLI (`agy`) dengan rotasi & failover otomatis saat kuota habis.

---

<div align="center">
<sub>Dibangun dengan dedikasi oleh <b>Muh Alwi Syahrir</b> · Kantorku Ai</sub>
</div>
