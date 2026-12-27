# BLUEPRINT — Kantor AI (Autonomous AI Software House)

> **Lokasi Proyek Lokal:** `/opt/homebrew/var/www/kantor-ai`  
> **Target Server Produksi:** VPS Linux **Ubuntu 24.04 LTS** *(Hostinger KVM 2: 2 vCPU, 8 GB RAM, 100 GB NVMe)*  
> **Target Kontrol User:** Browser HP / Desktop Web Dashboard + Notifikasi/Perintah Telegram Bot  
> **Model Eksekusi AI:** Google Antigravity CLI (`agy`) memakai **4 Akun Google AI Pro (OAuth)** dengan **Auto-Failover Pool** — **0 Gemini API Key berbayar**.

---

## 1. Visi & Prinsip Kerja

**Kantor AI** adalah sistem orkestrasi software house pribadi yang bekerja **24/7 secara otonom** di VPS, dengan alur kerja layaknya tim developer manusia yang terstruktur.  
Kamu cukup membuka **1 URL Dashboard Web di browser HP** (atau chat lewat Telegram), mengirim perintah proyek (Web, Backend, atau Mobile App), lalu memantau progres hingga aplikasi siap pakai — lengkap dengan **screenshot UI/UX** dan **laporan audit error/keamanan**.

### Prinsip Inti Arsitektur
1. **Role Terpisah ≠ Akun Terkunci:**  
   Karyawan AI dibagi berdasarkan **spesialisasi peran** (PM, UI/UX, Web/Backend, Mobile, QA Visual, Security Auditor), sementara **4 Akun Google AI Pro** berfungsi sebagai **kolam bahan bakar (*Account Pool*)**.
2. **Pemakaian Berurutan + Failover Otomatis (*No Split Idle Quota*):**  
   Semua tugas memakai **Akun Pro #1** terlebih dahulu. Saat **Akun #1** menyentuh batas kuota/rate limit (`429` / `RESOURCE_EXHAUSTED`), sistem otomatis memindahkan eksekusi berikutnya ke **Akun Pro #2 -> #3 -> #4**, dan menandai akun yang limit dalam status *cooldown*.
3. **Cross-Review & Quality Gate Wajib:**  
   Kode yang dibuat oleh Developer **wajib diaudit** oleh agent QA & Security Auditor di sesi terpisah (menggunakan checklist objektif + automated test + screenshot headless browser). Jika ada error/bug/celah keamanan, otomatis dikembalikan ke Developer (*Auto-Fix Loop*) hingga lolos.
4. **100% Tanpa API Key Berbayar:**  
   Setiap worker dijalankan lewat `agy` CLI yang sudah terautentikasi OAuth akun pribadi Google AI Pro (`~/.gemini/antigravity-cli/settings.json` **tidak boleh** menyetel `"modelProvider": "gemini"`).

---

## 2. Struktur Karyawan AI (6 Divisi Spesialis)

Apakah **Product Manager (PM)** perlu? **Sangat perlu.** Tanpa PM, perintah singkat dari HP sering menghasilkan fitur setengah jadi, alur bisnis bolong, atau ketidakcocokan antara Backend API dan Mobile UI. PM menjadi **gerbang pertama** (perencanaan) dan **gerbang terakhir** (*acceptance check*).

| Urutan | Role Karyawan AI | Tanggung Jawab Utama | Output Wajib (Artifact) |
|---|---|---|---|
| **1** | **Product Manager (PM)** | Memecah prompt singkat user menjadi **PRD**, User Flow, daftar fitur MVP, *Acceptance Criteria*, serta memberi persetujuan akhir sebelum selesai. | `docs/PRD.md`, Daftar Task Kanban |
| **2** | **UI/UX Designer** | Merancang *Design System* (palet warna, tipografi, spacing, komponen), layout responsif Mobile & Desktop, serta *loading / empty / error state*. | `docs/UI_UX_SPEC.md`, Referensi Komponen |
| **3** | **Backend & Web Engineer** | Membangun arsitektur DB, migrasi, REST API + validasi + auth/RBAC, serta Web Admin Dashboard (Laravel / Next.js / Vite). | Kode Backend + Web Admin + API Docs |
| **4** | **Mobile App Engineer** | Membangun aplikasi mobile (Flutter / Expo React Native) sesuai `UI_UX_SPEC.md` & kontrak API dari Backend. *(Aktif jika proyek mencakup mobile)*. | Source Code Mobile + Build Check / APK |
| **5** | **QA & Visual Reviewer** | Menjalankan automated test (`phpunit`, `npm test`, `flutter analyze`), membuka app via headless Chromium/Puppeteer, mengambil screenshot Desktop & Mobile, mendeteksi blank screen / UI bertumpuk / console error. | Test Log + Screenshot UI (`desktop.png`, `mobile_*.png`) |
| **6** | **Security & Code Auditor** | Audit menyeluruh: SQL Injection, XSS, CSRF, IDOR / auth bypass antar-role, kebocoran `.env`/secret, validasi upload file, N+1 query, dan code quality. | `docs/AUDIT_REPORT.md` (`PASS` / `FAIL` + Tiket Revisi) |

> **Catatan Model:** Di Antigravity CLI, role perencanaan & audit (**PM** dan **Security Auditor**) dapat diarahkan memakai model reasoning kuat / **Orchestrator** (`--model` atau default profil), sedangkan fase eksekusi cepat bisa memanfaatkan `--mode auto`.

---

## 3. Pipeline Orkestrasi & Auto-Fix Loop

Setiap proyek berjalan melewati *state machine* terstruktur di background queue:

```text
[Brief Masuk dari Web HP / Telegram]
        │
        ▼
[Stage 1: PM] ──► Susun PRD, ERD ringkas & Acceptance Criteria
        │
        ▼
[Stage 2: UI/UX Designer] ──► Susun Design System & Wireframe Flow
        │
        ▼
[Stage 3: Builder (Web/Backend & Mobile)] ──► Implementasi Fitur + Unit/Feature Test dasar
        │
        ▼
[Stage 4: QA Visual + Security Auditor]
   ├── Jalankan semua test suite + build check
   ├── Screenshot UI (Desktop 1480px & Mobile 390px) + inspeksi visual
   └── Audit keamanan OWASP & kelengkapan fitur sesuai PRD
        │
   ┌────┴────────────────────────────────┐
   │ Ada Temuan Error / UI / Security?   │
   ▼                                     ▼
[YA (Iterasi < Max 3)]               [TIDAK / PASS]
Buat Tiket Revisi Otomatis               │
Kembali ke Stage 3 (Builder)             ▼
                                 [Stage 5: PM Acceptance Check]
                                         │
                                         ▼
                             [READY FOR USER REVIEW]
                        Kirim Notif ke Telegram & Dashboard HP
                        (Tampilkan Screenshot + Laporan Audit +
                         Tombol Approve / Revisi / Deploy)
```

---

## 4. Arsitektur Pool 4 Akun Google AI Pro (Failover Engine)

### A. Isolasi 4 Akun di VPS Linux
Di Ubuntu 24.04 LTS, tiap akun Google AI Pro memiliki folder home & konfigurasi sendiri agar token OAuth dan *keyring* tidak saling menimpa:
- `/srv/kantor-ai/accounts/acc1` (`HOME=/srv/kantor-ai/accounts/acc1`) → Login Akun Pro #1
- `/srv/kantor-ai/accounts/acc2` (`HOME=/srv/kantor-ai/accounts/acc2`) → Login Akun Pro #2
- `/srv/kantor-ai/accounts/acc3` (`HOME=/srv/kantor-ai/accounts/acc3`) → Login Akun Pro #3
- `/srv/kantor-ai/accounts/acc4` (`HOME=/srv/kantor-ai/accounts/acc4`) → Login Akun Pro #4

Login cukup dilakukan **1x per akun** melalui **Remote SSH OAuth Flow** bawaan `agy` (CLI mencetak URL -> buka di browser laptop/HP -> paste kode balik ke SSH).

### B. Cara Eksekusi Worker (`agy` Headless Mode)
Worker Kantor AI memanggil `agy` non-interaktif dengan format stream JSON agar progress real-time bisa tampil di Web Dashboard HP:

```bash
HOME=/srv/kantor-ai/accounts/acc1 \
agy -p "<System Role + Task Prompt + Context Paths>" \
    --output-format stream-json \
    --mode auto \
    --project "<project_slug>"
```

*(Opsional per akun: bisa juga menjalankan `agy remote-control start` jika suatu saat ingin memantau langsung via `antigravity.google.com`, namun kontrol utama tetap melalui 1 Dashboard Web Kantor AI).*

### C. Logika Failover Saat Akun Terkena Limit
1. Selalu ambil akun dengan `priority` terkecil (1 -> 2 -> 3 -> 4) yang berstatus **`active`** (`cooldown_until IS NULL OR cooldown_until <= NOW()`).
2. Parse baris NDJSON (`stream-json`) dan `stderr`. Jika terdeteksi pola kuota/limit (`RESOURCE_EXHAUSTED`, `HTTP 429`, `quota reached`, `rate limit`):
   - Tandai akun saat ini sebagai **`cooldown`** (mis. cooldown 1–2 jam sesuai pesan reset, atau default 60 menit).
   - Catat event failover ke log & kirim notifikasi ringkas ke Dashboard/Telegram (*"Akun Pro #1 limit -> otomatis beralih ke Akun Pro #2"*).
   - Simpan state/file yang sudah dikerjakan (lewat `git status`/handoff summary di workspace proyek) lalu **otomatis jalankan ulang task yang tertunda memakai akun sehat berikutnya**.
3. Jika terdeteksi error autentikasi (`authentication required` / token expired):
   - Tandai akun **`auth_required`** dan kirim alert ke Dashboard + Telegram agar user login ulang via SSH untuk akun tersebut, sambil tetap melanjutkan pekerjaan dengan sisa akun yang sehat.

---

## 5. Arsitektur Aplikasi Web "Kantor AI"

### Tech Stack yang Disarankan (Ringan, Cepat, Mudah Dikembangkan)
- **Backend & Web Dashboard:** **Laravel 12** (PHP 8.3+) + **Tailwind CSS** + **React/Vite** *(atau Blade + Alpine/Livewire)* — konsisten dengan stack utama developer dan sangat ringan di RAM.
- **Database:** **MySQL 8** *(di VPS)* / **SQLite** *(untuk dev lokal cepat di Mac)*.
- **Background Queue & Runner:** Laravel Queue Worker (`database`/`redis`) + **Node.js Runner Service** (`node` + `child_process` untuk spawn `agy`, streaming NDJSON log via **Server-Sent Events / SSE** atau polling cepat ke HP, serta menjalankan **Puppeteer/Chromium** untuk screenshot UI QA).
- **Driver Abstraction (`AGY_DRIVER`):**
  - `AGY_DRIVER=cli` → Memanggil binary asli `/path/to/agy` (dipakai di VPS & Mac setelah `agy` terpasang).
  - `AGY_DRIVER=mock` → Simulator respons `stream-json` + dummy failover + dummy screenshot untuk mengembangkan dan mengetes Dashboard Web Kantor AI di Mac dengan super cepat sebelum terhubung ke `agy` sungguhan.

### Skema Database Inti
1. **`ai_accounts`**
   - `id`, `name` (`Akun Pro 1..4`), `email_label`, `home_dir`, `priority` (1..4), `status` (`active`, `cooldown`, `auth_required`, `disabled`), `cooldown_until`, `last_error`, `total_runs`, `total_tokens_used`
2. **`ai_employees`**
   - `id`, `slug` (`pm`, `uiux`, `backend`, `mobile`, `qa`, `security`), `name`, `title`, `avatar`, `system_prompt`, `checklist_json`, `sort_order`, `is_active`
3. **`projects`**
   - `id`, `name`, `slug`, `workspace_path`, `repo_url`, `target_type` (`web_only`, `mobile_only`, `fullstack_web_mobile`), `stack_config_json` (`laravel+flutter`, `laravel+expo`, `nextjs`, dll.), `brief`, `status` (`queued`, `planning`, `designing`, `building`, `auditing`, `needs_revision`, `ready_for_review`, `completed`, `failed`), `current_stage`, `revision_count`, `max_revisions`
4. **`project_tasks`**
   - `id`, `project_id`, `employee_id`, `stage`, `title`, `instructions`, `status` (`pending`, `running`, `passed`, `failed`, `skipped`), `output_summary`, `iteration`
5. **`task_runs`**
   - `id`, `project_task_id`, `ai_account_id`, `conversation_id`, `status` (`running`, `success`, `rate_limited`, `auth_error`, `failed`), `exit_code`, `log_path`, `tokens_input`, `tokens_output`, `started_at`, `finished_at`
6. **`task_artifacts`**
   - `id`, `project_id`, `project_task_id`, `type` (`prd`, `uiux_spec`, `screenshot_desktop`, `screenshot_mobile`, `test_report`, `security_report`), `title`, `file_path`, `summary`
7. **`audit_findings`**
   - `id`, `project_id`, `project_task_id`, `category` (`bug`, `uiux`, `security`, `feature_gap`), `severity` (`critical`, `high`, `medium`, `low`), `title`, `description`, `file_ref`, `status` (`open`, `fixed`, `verified`)

---

## 6. Desain Halaman Web Dashboard (Mobile-First untuk Browser HP)

Antarmuka dibuat seperti **Virtual AI Office Command Center**, dengan navigasi bawah (*bottom tab*) di HP agar nyaman dipakai satu tangan:

1. **Ruang Kantor (Home / Live Office):**
   - Visual kartu **6 Karyawan AI** lengkap dengan status animasi (`Idle`, `Sedang Bekerja`, `Audit`), proyek aktif yang ditangani, serta badge akun mana yang sedang dipakai (`Akun Pro #1`).
   - Status **4 Akun Pro Pool** (bar ringkas di atas: `Acc 1 ● Active | Acc 2 ● Ready | Acc 3 ● Ready | Acc 4 ● Ready`).
2. **Proyek & Pipeline:**
   - Form **"Perintah Proyek Baru"** (isi ide aplikasi, pilih tipe Web / Mobile / Keduanya, pilih stack, lampirkan catatan tambahan -> klik **Mulai Kerja**).
   - Timeline progres visual: `PM -> UI/UX -> Builder -> QA & Security -> Done`.
3. **Live Monitor & Preview UI:**
   - Stream log langkah kerja agent (*tool calls*, file yang dibuat/diedit, test yang dijalankan).
   - **Galeri Screenshot Desktop & Mobile** hasil capture Karyawan QA agar kamu bisa langsung cek hasil desain UI/UX dari HP.
4. **Pusat Audit & Approval:**
   - Skor & daftar temuan bug/keamanan beserta status perbaikannya.
   - Tombol cepat: **Approve & Selesai**, **Minta Revisi UI/Fitur** *(kirim catatan baru ke PM/Builder)*, atau **Hentikan Worker**.
5. **Pengaturan Akun & Telegram:**
   - Pengaturan Pool 4 Akun Pro (ubah prioritas, reset cooldown manual, lihat command SSH login), pengaturan batas iterasi auto-fix, dan koneksi Telegram Bot Token + Chat ID.

---

## 7. Roadmap Implementasi Bertahap

### Fase 1 — Fondasi Project & Database (Lokal Mac)
- Inisialisasi proyek Laravel 12 + Vite/Tailwind di `/opt/homebrew/var/www/kantor-ai`.
- Buat migrasi & seeder untuk `ai_accounts` (4 akun default), `ai_employees` (6 role karyawan beserta system prompt & SOP ketat masing-masing), `projects`, `project_tasks`, `task_runs`, `task_artifacts`, dan `audit_findings`.
- Buat autentikasi login aman (hanya kamu pemilik kantor yang bisa akses dashboard dari internet/HP).

### Fase 2 — AI Runner & Failover Engine
- Bangun `AccountPoolService` (pemilihan akun sehat berurutan, deteksi `429/RESOURCE_EXHAUSTED` -> auto-cooldown + auto-failover ke akun berikutnya).
- Bangun `AgyRunnerService` dengan 2 driver (`mock` untuk dev/testing cepat dan `cli` untuk eksekusi nyata `agy -p --output-format stream-json --mode auto`).
- Bangun `PipelineOrchestratorJob` yang menggerakkan proyek otomatis melewati tahap **PM -> UI/UX -> Web/Mobile Builder -> QA Visual -> Security Audit -> Auto-Fix Loop -> PM Final Sign-off**.

### Fase 3 — QA Visual Runner & Security Audit Checklist
- Tambahkan skrip Puppeteer internal agar Karyawan **QA** bisa menjalankan server proyek sementara di port lokal, mengambil screenshot Desktop (`1480x826`) & Mobile (`390x844`), dan menyimpannya sebagai `task_artifacts`.
- Lengkapi SOP & prompt **Security Auditor** (cek OWASP Top 10, permission bypass, validation, `.env` exposure) yang menghasilkan JSON terstruktur untuk masuk ke tabel `audit_findings`.

### Fase 4 — Web Dashboard Mobile-First & Telegram Bot
- Bangun UI **"Kantor AI"** yang responsif di browser HP (Live Office cards, Project Pipeline, Live Log Stream via SSE/polling, Screenshot Lightbox, Audit Findings, & Account Pool Monitor).
- Tambahkan integrasi Webhook/Command **Telegram Bot**: `/baru <ide proyek>`, `/status`, `/akun`, dan notifikasi otomatis setiap ada fase selesai, failover akun, atau *Ready for Review*.

### Fase 5 — Deployment ke VPS Hostinger KVM 2 (Ubuntu 24.04 LTS)
- Siapkan swap **4 GB NVMe**, Nginx + SSL (HTTPS), MySQL, Supervisor (untuk `queue:work` 24/7), Node.js + Chromium (untuk Puppeteer QA), PHP 8.3+, serta Flutter / EAS CLI.
- Buat 4 direktori akun terisolasi `/srv/kantor-ai/accounts/acc1..acc4`.
- Install `agy` (`curl -fsSL https://antigravity.google/cli/install.sh | bash`) lalu jalankan login OAuth satu per satu untuk 4 Akun Google AI Pro.
- Aktifkan `AGY_DRIVER=cli` dan uji proyek pertamamu langsung dari browser HP!

---

## 8. Cara Memulai di Folder Baru Ini

Buka folder `/opt/homebrew/var/www/kantor-ai` di **project/percakapan Antigravity baru**, lalu kirim prompt berikut:

> *"Baca `BLUEPRINT.md` di workspace ini. Mari kita bangun proyek **Kantor AI** secara bertahap dimulai dari **Fase 1** (setup Laravel, schema database, seeder 4 akun pool + 6 karyawan AI spesialis, dan login admin yang aman)."*
