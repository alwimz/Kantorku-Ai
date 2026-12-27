---
name: kantor-mobile-craft
description: Standar Principal Mobile App Engineering & UI/UX (Flutter & Expo/React Native) 100% netral domain untuk Lantai 1: Design Tokens, arsitektur feature-first, offline resilience, Play Store hardening, dan zero wireframe slop.
---

# Kantor Mobile Craft — Standar Aplikasi Mobile Komersial (`Flutter` & `Expo / React Native`)

Skill ini **100% netral domain** (berlaku sama baiknya untuk e-commerce, klinik, sekolah, POS, komunitas, fintech, logistik, booking, maupun SaaS mobile).

> **WAJIB BACA REFERENSI TEKNIS:** Buka dan ikuti **`references/FLUTTER_AGENCY_PATTERNS.md`** untuk implementasi pembaca `kantor-config.json` dinamis, rail chip/kartu horizontal bebas terpotong, integrasi peta jalan asli `flutter_map`, skeleton loading, dan keamanan SQLite Android!

## 1. Kontrak Brief, Referensi & Design Tokens
1. Baca `docs/CLIENT_BRIEF_LOCK.json` + seluruh lampiran `docs/client-attachments/` via `read_file` sebelum menulis kode.
2. Konsumsi `docs/design-tokens.json` secara langsung melalui Flutter `ThemeExtension` / `ColorScheme` atau Expo `theme/tokens.ts` (dukungan Light/Dark bersih & WCAG AA contrast `>= 4.5:1`).
3. **Arsitektur Feature-First & Modular:** Pisahkan kode ke `features/<domain>/{data,presentation,widgets}` + `core/{network,storage,theme,config}`. Maksimal `< 450` baris per file agar mudah dirawat.

## 2. Standar Visual Native Flagship (Anti Wireframe & Anti Ruang Kosong)
1. **Layered Elevation & Visual Kaya:** Kanvas lembut (`#F4F6FA` / dark `#0B1120`), kartu berbayang lembut (`BoxShadow` halus, hindari `Border.all` tipis berulang di setiap kotak), header modern dengan lengkung/floating bar, dan aset PNG RGBA transparan tanpa kotak putih.
2. **Zero Layar Kosong (`> 40%`):** Beranda, halaman detail, daftar transaksi/aktivitas, notifikasi, dan profil wajib seimbang & bermakna — sertakan ringkasan KPI/status, aksi cepat, atau riwayat relevan.
3. **Responsive Phone Frame, Real Street Maps & Anti Tombol/Chip Pecah:**
   - Di browser desktop (`width >= 680px`), bungkus app dalam bingkai ponsel terpusat (`maxWidth: 440px`) dengan latar halus.
   - Gunakan `flutter_map` + street tiles asli untuk setiap layar peta/lokasi (dilarang menggambar kotak abu-abu `CustomPainter` palsu).
   - Rail `ChoiceChip`/`FilterChip` horizontal wajib memiliki `height >= 44dp` + padding horizontal cukup, dan tombol berdampingan (mis. `Kembali` + `Lanjutkan`) wajib memakai proporsi `flex: 2` vs `flex: 3` + `maxLines: 1, softWrap: false` / `FittedBox(fit: BoxFit.scaleDown)` agar teks tidak pernah terpotong atau patah baris.
   - Setiap halaman scroll yang memakai `BottomNavigationBar` wajib memiliki `bottom padding >= 28` + `SafeArea` agar kartu terbawah tidak terpotong.
   - Target sentuh minimal `48×48dp` pada seluruh tombol dan tab.

## 3. Kualitas UX & Ketahanan Runtime
- **4 UI States Wajib:** Loading shimmer/skeleton, Empty state berilustrasi + CTA, Error state + tombol `Coba Lagi`, dan Success state dengan `RefreshIndicator` (pull-to-refresh) + pagination.
- **Form Anti Macet:** Setiap tombol submit wajib menampilkan indikator loading dan menangkap **semua** error (network, timeout, HTTP 4xx/5xx) menjadi pesan error ramah pengguna; gunakan `HapticFeedback.lightImpact()` pada aksi utama.
- **Konfigurasi API Runtime (Cepat & Tanpa Rebuild):**
  - Flutter Web membaca `kantor-config.json` (fallback `--dart-define=API_BASE_URL` lalu `AppConfig.defaultBaseUrl`) sehingga URL API dapat diganti seketika tanpa menunggu `flutter build web` ulang.
  - Gunakan font `.ttf` lokal di `assets/fonts/` (hindari fetch runtime `GoogleFonts` yang memblokir offline/Safari).
- **Play Store & Build Hardening:**
  - `applicationId` / `bundleIdentifier` unik sesuai nama proyek (**dilarang keras** `com.example.*`!).
  - `android:label` sesuai nama aplikasi, ikon `ic_launcher` penuh 100% kanvas + splash screen rapi, permission `INTERNET` & `network_security_config.xml` ketat.
  - Build Flutter Web wajib memakai `flutter build web --release --no-web-resources-cdn`.
  - Untuk **Expo / React Native**: pastikan `app.json` punya `name`, `slug`, `android.package` unik (bukan `com.example.*`), dan `npx tsc --noEmit` + `npx expo export --platform web` lolos bersih.
