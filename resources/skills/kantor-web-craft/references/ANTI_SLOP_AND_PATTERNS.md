# Anti-Slop Web Design & Production Agency Patterns (`Lantai 1`)

Panduan wajib bagi **Winda** (`uiux`), **Alif** (`backend`), dan **Adi** (`qa`) untuk memastikan setiap Website, Landing Page, E-Commerce, Portal Layanan, dan SaaS Admin memiliki mutu agensi kelas dunia (`Linear`, `Stripe`, `Vercel`, `Airbnb`, `Wise`) — **bebas dari estetika murahan AI Slop**.

---

## 1. Daftar Larangan Mutlak ("AI Slop" yang Wajib Ditolak `VERDICT: FAIL`)

1. **DILARANG Palet Neon Ungu-Pink / Indigo Glow Klise AI:**
   - Jangan memakai `bg-slate-950` + `from-purple-600 via-indigo-500 to-pink-500` atau `shadow-purple-500/30` kecuali diminta eksplisit di brief atau lampiran klien!
   - Pilih palet warna editorial dan fungsional yang sesuai industri nyata (Fintech/Logistik/Kesehatan/Kuliner/Pemerintahan/B2B).
2. **DILARANG Grafik Batang `<div>` Statis Palsu:**
   - **TOLAK KERAS** kode seperti `<div class="h-24 bg-blue-500"></div><div class="h-36 bg-blue-500"></div>` yang berpura-pura menjadi grafik analitik tanpa skala sumbu, tanpa tooltip, dan tanpa ikatan data database nyata!
   - Wajib gunakan **SVG Data Visualization terukur** (`<svg viewBox="0 0 640 220">` dengan `<path>` area/line kurva mulus, garis grid tipis `stroke-dasharray="4 4"`, label sumbu Y/X `tabular-nums`, dan titik data interaktif) ATAU library **`Chart.js` / `Recharts`** yang dirender dari agregasi database/API asli.
3. **DILARANG Pola "3 Kartu Emoji Seragam" & Copywriting Brosur AI:**
   - Jangan mengulang pola `[Badge Pil Kecil] -> [Judul H2] -> [3 Kartu Identik Berisi Emoji 🚀✨💡]` dari atas ke bawah!
   - Jangan menulis kalimat kosong seperti *"Solusi All-in-One Revolusioner"*, *"Era Baru Digitalisasi"*, atau nama dummy Barat (*John Doe*, *Jane Smith*). Gunakan metrik konkret, alur nyata, dan nama orang/bisnis/kota Indonesia yang autentik.
   - Jangan pernah menampilkan string debug/arsitektur internal (nama adapter database lokal, `Mock Mode`, `Demo Bypass`, `Lorem Ipsum`) di layar pengguna!
4. **DILARANG Kotak Abu-Abu Palsu Pengganti Peta:**
   - Bila aplikasi memiliki fitur peta cabang, properti, kurir, atau pelacakan lokasi, **DILARANG** menggambar kotak `bg-slate-200` dengan garis CSS menyilang! Wajib pasang **Leaflet / MapLibre GL** dengan street tiles asli.

---

## 2. Resep Tailwind v4 `@theme` Design Tokens (Siap Pakai & Bebas Slop)

Petakan `docs/design-tokens.json` langsung ke dalam CSS utama (`resources/css/app.css` atau `src/index.css`):

```css
@import "tailwindcss";

@theme {
  /* Contoh Palet A: Enterprise Cobalt & Crisp Slate (SaaS / Logistik / B2B) */
  --color-canvas: #F4F6FA;
  --color-surface: #FFFFFF;
  --color-surface-subtle: #EEF2F7;
  --color-ink: #0F172A;
  --color-ink-muted: #475569;
  --color-brand: #0F52BA;
  --color-brand-hover: #0A3D8F;
  --color-accent: #0D9488;
  --color-border-hairline: rgba(15, 23, 42, 0.07);

  /* Layered Elevation Shadows (Pengganti border 1px abu-abu kaku!) */
  --shadow-card: 0 1px 2px rgba(15, 23, 42, 0.04), 0 8px 24px -6px rgba(15, 23, 42, 0.06);
  --shadow-float: 0 12px 36px -8px rgba(15, 23, 42, 0.14), 0 4px 12px -2px rgba(15, 23, 42, 0.06);

  --font-sans: "Plus Jakarta Sans", "Inter", system-ui, sans-serif;
  --font-mono: "JetBrains Mono", ui-monospace, monospace;
}

/* Alternatif Palet Domain:
 * - Kuliner / Hospitality / Retail: Canvas #FAF7F2, Surface #FFFFFF, Ink #1C1917, Brand #C2410C (Terracotta) + #15803D
 * - Fintech / Klinik / Medis:       Canvas #F3F7F6, Surface #FFFFFF, Ink #062823, Brand #047857 (Emerald Deep) + #0284C7
 * - Studio Kreatif / Otomotif:      Canvas #0B0F17, Surface #131B29, Ink #F8FAFC, Brand #F59E0B (Amber Precision)
 */
```

---

## 3. Arsitektur Layout Bento & SaaS Command Center

1. **Asymmetric Hero & Bento Showcase (`1440px` → `1024px` → `390px`):**
   - Hero menggunakan grid `lg:grid-cols-12 gap-8 items-center`: kolom kiri (`lg:col-span-6`) berisi headline tajam (`tracking-tight`), proposisi nilai konkret, CTA primer + sekunder, dan bar metrik kepercayaan (`tabular-nums`); kolom kanan (`lg:col-span-6`) berisi visual utama full-bleed / interactive widget berbayang `--shadow-float`.
   - Bagian fitur utama menggunakan **Bento Grid 12-kolom** (`col-span-12 md:col-span-7` + `md:col-span-5`, lalu `md:col-span-4` × 3) sehingga tiap kartu punya ritme visual berbeda (preview mini UI, grafik tren mini, ilustrasi bersih), **simetris rata kiri-kanan tanpa celah bolong**.
2. **SaaS / Admin Command Center (`/admin/*` & Dashboard):**
   - **Sidebar Kiri (`w-64` di desktop, Drawer di `390px`)** dengan pengelompokan jelas, ikon SVG `stroke-width="1.75"`, dan indikator menu aktif beraksen halus.
   - **Top Command Bar** berisi breadcrumb, pencarian cepat (`/` atau `⌘K`), filter rentang tanggal, & profil pengguna.
   - **KPI Strip (4 Kartu):** Angka utama wajib `tabular-nums text-2xl font-bold`, badge persentase perubahan (`+12.4%` emerald / `-3.1%` rose), dan mini sparkline SVG.
   - **Tabel Responsif Anti-Overflow:** Di desktop gunakan tabel bersih dengan sticky header, hover baris halus, & kolom angka rata kanan (`text-right tabular-nums`); di layar `< 768px` (`390px`), render kartu ringkas terstruktur (`md:hidden`) sehingga **0 horizontal overflow**.

---

## 4. Peta Jalan Nyata (Leaflet + Carto Voyager / OSM Street Tiles)

Gunakan tile jalan asli (tanpa API key berbayar) setiap kali menampilkan peta lokasi/cabang/pelacakan:

```html
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<div id="live-map" class="h-80 w-full rounded-2xl shadow-sm z-0"></div>
<script>
  const map = L.map('live-map', { scrollWheelZoom: false }).setView([-6.200000, 106.816666], 13);
  L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap &copy; CARTO'
  }).addTo(map);
</script>
```

---

## 5. Polish Interaksi, Angka & Aksesibilitas Keyboard

- **`tabular-nums` Wajib:** Pasang class `tabular-nums` pada setiap harga (`Rp 145.000`), penghitung waktu, nomor transaksi, tabel keuangan, dan KPI.
- **Custom `<select>` Seragam:** Gunakan `appearance-none pr-10` dengan wrapper `relative` dan ikon SVG `ChevronDown` (`pointer-events-none absolute right-3 top-1/2 -translate-y-1/2`).
- **Keyboard & Focus Ring:** Setiap tombol, tautan, dan input wajib memiliki `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2`, modal wajib dapat ditutup dengan tombol `Escape` dan klik backdrop, serta setiap `<input>`/`<select>`/`<textarea>` wajib memiliki `<label for="...">` eksplisit.
- **Anti Teks Terpotong Horizontal:** Jangan memasang `overflow-hidden` tanpa ruang cukup pada tombol atau chip pendek; pastikan seluruh judul kartu dan testimoni unik (tidak ada copy-paste judul kartu kembar di halaman yang sama).
