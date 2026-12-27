---
name: kantor-web-craft
description: Standar Principal Web, SaaS & Enterprise Studio Flagship (Linear, Stripe, Airbnb, Vercel) untuk Lantai 1: Design Tokens, tipografi editorial/SaaS presisi, WCAG AA contrast, zero AI slop, dan kepatuhan 100% terhadap CLIENT_BRIEF_LOCK.json.
---

# Kantor Web Craft — Standar Website, SaaS & Dashboard Flagship (`Lantai 1`)

Skill ini berlaku untuk seluruh proyek **Website, Portal Publik, SaaS, Marketplace, & Web Admin** (Laravel, Next.js, Vite/React, Express/Node) agar hasil akhir setara agensi kelas dunia — **tajam, cepat, kohesif, dan 100% patuh pada brief & referensi klien**.

> **WAJIB BACA REFERENSI TEKNIS:** Buka dan ikuti **`references/ANTI_SLOP_AND_PATTERNS.md`** untuk resep lengkap Tailwind v4 `@theme` palettes, Bento & SaaS Command Center layouts, visualisasi data SVG/Chart.js/Recharts nyata (anti `<div>` bar palsu), serta integrasi peta Leaflet/MapLibre street tiles asli!

## 1. Kontrak Kepatuhan Brief & Design Tokens (Wajib Dibuat & Diikuti 100%)
1. **`docs/CLIENT_BRIEF_LOCK.json` (Iyan → Semua Agen):**
   - Wajib dibaca oleh Winda, Alif, dan Adi sebelum mulai kerja.
   - Setiap lampiran di `docs/client-attachments/` wajib diinspeksi dengan `read_file` dan ditranslasikan penuh (identitas brand, logo, warna, komposisi layar, serta daftar fitur `REQ-01..N` + larangan eksplisit klien).
   - Saat ada Revisi Klien, item revisi (`REV#-01..N`) otomatis **mengalahkan** PRD/Brief awal apabila bertentangan.
2. **`docs/design-tokens.json` (Winda → Alif):**
   - Kontrak tunggal untuk `palette` (light & dark surface, text primary/muted, primary/accent/status), `typography` (display/body/mono + skala ukuran), `radius`, `shadow` (layered elevation), `spacing`, dan `motion` (`180–240ms cubic-bezier`).
   - Alif wajib meng-import/memetakan seluruh token tersebut langsung ke CSS variables (`:root` / Tailwind `@theme`), dilarang mengarang warna acak di luar token.

## 2. Visual Flagship & Anti-AI-Slop
1. **Layered Elevation (Basmi Wireframe Garis Abu-Abu):**
   - Gunakan kontras permukaan bertingkat (`#F4F6FA`/`#F8FAFC` kanvas vs kartu putih berbayang lembut; atau `#0B1120` vs `#111827`/`#1E293B` pada mode gelap) alih-alih membungkus semua blok dengan border tipis `1px solid #E2E8F0` berulang.
2. **Tipografi & Hierarki Tajam:**
   - Gunakan `tabular-nums` untuk seluruh angka KPI, harga, kode transaksi, dan tabel; kontras teks **minimal WCAG AA (4.5:1 teks normal, 3:1 teks besar/tombol)**.
   - Grid kartu **simetris penuh** di desktop (`1440px`), tablet (`1024px`), dan mobile (`390px`) — dilarang meninggalkan 1 kartu melompong atau ruang putih kosong `> 40%`.
3. **Zero AI Slop & Real Data/Map Components:**
   - Dilarang palet hitam-ungu-pink neon generik kecuali diminta brief/referensi.
   - Dilarang grafik batang `<div>` tinggi statis palsu — gunakan `<svg viewBox>` terukur, `Chart.js`, atau `Recharts` dari data nyata; gunakan **Leaflet / MapLibre** dengan street tiles nyata untuk fitur peta lokasi.
   - Dilarang copy klise (*"Solusi All-in-One Revolusioner"*, *"Era Baru Digitalisasi"*), pola 3 kartu emoji berulang, bocoran string debug internal, judul kartu/testimoni kembar, maupun nama dummy Barat (*John Doe*, *Sarah Miller*). Gunakan copy Bahasa Indonesia konkret + data seed lokal realistis.
   - Dilarang emoji dekoratif di heading/tombol/sidebar — gunakan ikon SVG seragam (`stroke-width: 1.75–2`).

## 3. Kelengkapan Produksi & Interaksi Nyata
- **4 UI States Wajib di Setiap Halaman Data:** Loading skeleton/spinner, Empty state berilustrasi + CTA, Error state + tombol coba lagi, dan Success state nyata.
- **Form, Filter & Tabel:** Setiap `<input>`/`<select>` punya `<label for="...">`, validasi inline + pesan error jelas, custom select chevron seragam, serta tabel yang berubah rapi menjadi card list di `390px` (zero horizontal overflow).
- **Aksesibilitas & Production Polish:** Navigasi keyboard (`focus-visible`), halaman `404`/`500` kustom sesuai brand, meta title/description/OpenGraph + favicon SVG/PNG nyata, serta aset gambar full-bleed tanpa stiker berkotak putih.
- **Live Boot Check:** Aplikasi wajib sukses jalan dalam mode produksi (`NODE_ENV=production` / `php artisan serve` + `npm run build`), HTTP `200`, `0` console error, `0` failed network request, dan seluruh rute `/admin/*` / portal teruji dalam kondisi **sudah login**.
