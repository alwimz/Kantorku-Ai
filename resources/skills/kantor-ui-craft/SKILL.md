---
name: kantor-ui-craft
description: Standar Principal UI/UX Design & Creative Direction 100% kelas studio & startup global (Apple, Linear, Stripe, Nintendo, Supercell) untuk Web, Apps, Web Game, & Mobile Game pada Lantai 1.
---

# Kantor UI/UX Craft — Standar Desain Flagship 100% (`Lantai 1`)

Tujuan skill ini memastikan setiap produk (**Website, SaaS, Web App, Mobile App, Web Game, & Mobile Game**) dirancang dengan **kreativitas penuh tanpa batasan kaku**, sekaligus tetap kokoh di tata letak, hierarki visual, tipografi, interaksi nyata, responsivitas multi-layar, dan bebas bug runtime.

## 0. Wajib Bedah & Ikuti 100% Brief + Lampiran Referensi Klien (`docs/client-attachments/`)
- **Iyan, Winda, Alif, Iwar, dan Adi WAJIB memanggil `read_file` langsung pada seluruh lampiran klien** sebelum merancang, coding, atau mengaudit.
- **Jangan cuma menyalin judul section dari referensi!** Tangkap dan terapkan **visual language aslinya**: kedalaman bayangan kartu, foto/banner full-bleed, kontras permukaan, header lengkung/floating, avatar/gambar produk nyata, komposisi layar, dan flow klien **100%** — dilarang menurunkan referensi kelas produk mahal menjadi kotak-garis wireframe 50%!

---

## 1. Filosofi Desain Kelas Produk Mahal Global vs "Wireframe 2024" & Anti-AI-Slop
Setiap produk (**Website, SaaS, Web App, Mobile App, maupun Game**) wajib terasa setara produk bernilai miliaran (**Gojek, Grab, Lalamove, Uber, Airbnb, Stripe, Linear, Supercell**):
1. **Basmi "Penyakit Kotak Garis Abu-Abu" (*Anti-Wireframe Border Disease*):** DILARANG membungkus setiap blok dengan `border: 1px solid #E2E8F0` tipis berulang di atas latar polos! Untuk Web & Mobile Apps modern, gunakan **Layered Elevation** (kanvas netral lembut `#F4F6FA`/`#F8FAFC` atau dark surface `#0B1120`, kartu putih **tanpa garis border kasar** memakai `shadow` bertingkat lembut, radius konsisten, pemisahan visual lewat warna permukaan/padding lega, & aksen tegas hanya pada CTA).
2. **Aset Visual Kaya & Nyata (Bukan 5 Ikon Kecil Doang!):** Di Web maupun Mobile App komersial, Winda WAJIB men-generate lewat `image-generator` aset hero penuh, foto/ilustrasi produk/kuliner/merchant/kategori yang menyatu mulus (tanpa stiker latar kotak putih di kartu warna!), avatar kurir/pelanggan berkarakter, serta ilustrasi empty-state khas brand.
3. **Dilarang Menumpuk Pola Kaku atau Layar Setengah Kosong:** Setiap layar punya fokus visual, ritme, & proporsi seimbang (grid kartu Web harus simetris — DILARANG `3+2` timpang menyisakan lubang atau `1` kartu review memanjang `1200px` sendirian!; layar dalam Mobile/Admin DILARANG kosong putih `> 40%`).
4. **Dilarang Hanya Rapi di Beranda & Anti Blokir Safari:** Halaman Dalam, Auth, Order Wizard, Live Tracking, Order Aktif, Dompet, Profil, Modal, Web Admin (`/admin/*`), Empty/Error State wajib sama matangnya; animasi halus (`200ms ease`) & **DILARANG `await audio.playBgm(...)` sebelum loading selesai (`_loading = false`)**.
5. **Basmi "AI Slop" Estetika, Copywriting & Data Seed Klise:**
   - **Zero Palet Klise AI (*Purple-Indigo Dark Glow Slop*):** Dilarang memakai latar hitam-keunguan generik dengan tombol/gradasi neon ungu mengkilap saat tidak diminta di brief maupun lampiran referensi — pilih palet berkarakter sesuai domain bisnis/instansi nyata.
   - **Zero Copywriting Klise AI & Layout Monoton:** Dilarang menulis kalimat generik ala AI seperti *"Solusi All-in-One Revolusioner"*, *"Era Baru Digitalisasi"*, *"Bukan Sekadar X, Tapi Y"*, *"Tingkatkan Efisiensi Bisnis Anda Hingga 10x"*, maupun pola badge pil kecil di atas SETIAP judul section + selalu tepat 3 kartu identik berulang dari atas sampai bawah. Tulis copy Bahasa Indonesia yang konkret, spesifik audiens, dan relevan lokal.
   - **Zero Nama Dummy Klise (`John Doe`, `Jane Doe`, `Sarah Miller`, `Alex Johnson`, `Test User`):** Gunakan selalu nama tokoh/warga/pelanggan Indonesia yang realistis & beragam sesuai wilayah proyek.
   - **Zero Emoji Dekoratif UI:** Dilarang menaruh emoji (`✨`, `🚀`, `💡`, `🔥`) di heading, tombol aksi, kartu KPI, atau navigasi — gunakan ikon vektor SVG yang seragam.

---

## 2. Mode Website, Portal Publik, SaaS & Web Admin (`/admin/*`)
Rancang agar tampil sekelas situs & dashboard startup global (**Stripe, Linear, Lalamove, Airbnb** — BEBAS dari template Tailwind/Bootstrap 2024):
- **Hero & Komposisi Landing Kelas Atas:** Hero berdimensi (kombinasi tipografi kontras tajam `tabular-nums`, *floating preview card*/status tracker, artwork/foto beresolusi tinggi yang terintegrasi ke latar, & *Quick Track / CTA* mencolok). Section kartu layanan disusun **simetris penuh** (mis. 5 kolom seragam di `1440px` atau Bento `2` besar + `3` seragam yang rata kiri-kanan!), bagian testimoni/ulasan WAJIB **multi-kartu seimbang** (minimal 3 kartu grid, bukan 1 baris memanjang sendirian), & kalkulator/CTA punya pemisahan panel kiri-kanan modern berbayang lembut.
- **Web Admin & Halaman Pelanggan yang Kaya & Ergonomis:** Sidebar/header elegan dengan badge antrean real-time, kartu KPI berikon warna lembut & tren angka, grafik/bagan organisasi SVG bersih tanpa tabrakan label (lebar kotak `<rect>` wajib `>= (jumlah_karakter × fontSize × 0.68) + 40px` agar teks jabatan tidak meluber keluar kotak di mobile `390px`!), gambar hero/profil memakai dimensi eksplisit + `decoding="sync"` agar langsung ter-render penuh di screenshot audit, seluruh tombol/menu mobile `>= 44×44px`, filter chip + `<x-select>` custom chevron + `<label for="...">` eksplisit, serta tabel adaptif menjadi card list terstruktur di `390px`.
- **Zero Error & Responsive Utuh:** `zero horizontal overflow` di `1440px`, `1024px`, `390px`, webfont lokal/modern konsisten di seluruh halaman.

---

## 3. Mode Game (Web Game & Mobile Game `Flutter`/`Expo`/Canvas)
Rancang agar tampil **100% layaknya game studio berkelas di Play Store / Steam / Nintendo / Supercell**, bebas berkreasi membangun dunia, UI tematik, dan efek atmosfer sesuai tema game:
- **Title Screen:** Visual penuh panggung game + emblem/logo berkarakter + animasi hidup + CTA jelas tanpa menutup pemandangan dengan kotak form putih kantor.
- **Peta Dunia / Seleksi Stage (`World Map`):** Tampilkan eksplorasi peta/jalur berkarakter (bukan daftar `ListView` + `SearchBar` + `FilterChip` ala aplikasi admin!).
- **Toko / Koleksi / Peringkat / Pengaturan:** Setiap layar memiliki pengalaman visual khas game (showcase, galeri artwork, podium/ranking tematik, kartu terkunci pakai grayscale + opacity — jangan pakai `BlendMode.srcATop` yang menimpa gambar jadi kotak abu-abu polos!).
- **Gameplay HUD & Visual In-Game:** HUD ringkas & responsif agar arena bermain tetap lega. Karakter, musuh, bos, properti dunia, dan latar belakang menggunakan artwork/sprite PNG transparan & berkualitas hasil `image-generator` **sebanyak yang benar-benar dibutuhkan dunia game tersebut** (dilarang mengganti karakter/musuh dengan kotak `drawRect` polos).
- **Audio & Fisika Nyata:** Generate & sambungkan SFX/BGM nyata via `python3 "$KANTOR_TOOLS_DIR/generate_game_audio.py" --out assets/audio` (`AudioService`), terapkan non-blocking BGM di Web/Safari, gunakan engine game sejati (`Phaser 3` / `Three.js` / `Flutter Flame`), serta aktifkan fisika/gravitasi/kolisi pada **seluruh musuh & bos**.

---

## 4. Standar Visual Flagship & Teknikal Mobile Commercial (`Flutter` / `Expo` — Kelas Native Gojek / Grab / Lalamove!)
- **Tampilan Native Mahal, Anti Wireframe Kotak Garis:** Gunakan kanvas halus (`#F4F6FA`), header warna gradien berkarakter dengan lengkung atau *floating search/address pill*, dan **kartu putih berbayang lembut (`BoxShadow` blur halus, HINDARI garis `Border.all` tipis `#E2E8F0` berulang di semua kartu!)**. Icon kategori/layanan harus tajam menyatu dengan ubin lembut/ilustrasi kaya — JANGAN menempel stiker PNG latar putih kotak di dalam pastel atau membuat grid `3+2` terasa seperti form wireframe!
- **Kelengkapan Beranda & Layar Dalam (ZERO > 40% Ruang Putih Kosong!):**
  - **Beranda Pelanggan:** Header sapaan + avatar berkarakter + dropdown lokasi cepat, bilah cari/lacak cepat, baris kategori ikon seragam elegan, section visual kaya (mis. *Rekomendasi Populer / Tarif Cepat / Merchant Unggulan* dengan gambar/foto nyata), banner promo berdimensi, & ringkasan order berjalan interaktif.
  - **Layar Pelacakan / Peta Live:** Jangan hanya menggambar kotak grid polos dengan 1 garis lurus — sajikan komponen peta rute kaya bertingkat (jalan utama, taman/area visual, pin jemput/antar berlabel, ikon kurir aktif, badge jarak & ETA *Arriving in X min*, serta **floating curved sheet** berisi stepper 4-tahap, kartu kurir berfoto + tombol telepon/chat, dan kartu PIN 4-digit mencolok).
  - **Layar Order Aktif / Detail / Bursa / Dompet / Profil:** Dilarang menyisakan layar `70–75%` putih kosong (seperti halaman `Order Saya` cuma berisi 1 card kecil di atas)! Isi ruang bawah secara bermakna (mis. ringkasan performa/komisi hari ini, checklist langkah aktif kurir, quick-action upload bukti/chat/PIN, atau riwayat/pintasan relevan) dan lengkapi tab `Profil`/`Akun` dengan header gradien + summary KPI + daftar menu terkelompok berikon vektor.
- **Browser Desktop vs HP (`390px`), Anti Tombol Pecah & Safe Scroll Padding:** Saat dibuka di browser desktop (`width >= 680px`), bungkus app shell dalam bingkai ponsel responsif terpusat (`maxWidth: 430–480px`) dengan latar gradasi halus. Pada tombol baris berdampingan seperti `Kembali` + `Lanjutkan`, **DILARANG** memakai `Expanded(flex: 1)` sempit yang membuat label tombol pendek patah menjadi 2 baris — berikan proporsi cukup (`flex: 2` vs `flex: 3` atau minimum width) + `maxLines: 1, softWrap: false` / `FittedBox(fit: BoxFit.scaleDown)`. Kode/ID transaksi di kartu beranda dilarang terpotong (letakkan badge status terpisah atau beri baris sendiri), semua ikon layanan & maskot **WAJIB PNG RGBA transparan tanpa kotak putih/biru**, peta lokasi menggunakan `flutter_map` street tiles nyata, dan halaman scroll yang memakai `BottomNavigationBar` wajib punya `padding.bottom >= 28` agar kartu terbawah tidak terpotong tepi nav bar.
- **Interaksi & Form Anti Macet:** Setiap form submit (`Daftar`, `Masuk`, `Buat Order`, `Ambil Order`, `Top-Up`) wajib menampilkan loading spinner & menangkap **SEMUA error** (`on ApiException` DAN `catch (e)` umum) menjadi banner error terlihat.
- **Standar Teknikal Wajib:** Font `.ttf` lokal di `assets/fonts/` (tanpa fetch `GoogleFonts`), `SafeArea`, `OrientationBuilder`/`LayoutBuilder`, 4 UI states (*Loading Shimmer*, *Empty berilustrasi + CTA*, *Error + Retry*, *Success*), tombol aksi `48–54dp`, file modular `< 450` baris/file, `android:label` + `ic_launcher.png` penuh 100% kanvas + `INTERNET`/`usesCleartextTraffic="true"`, serta build `flutter build web --release --no-web-resources-cdn`.

---

## 5. Standar Audit Menyeluruh Adi (Web + Admin Login + Mobile + Benchmark Referensi!)
Sebelum memberi verdict, **Adi** wajib membandingkan hasil akhir **SECARA LANGSUNG (*side-by-side*!) dengan `docs/client-attachments/*` serta standar aplikasi & web komersial sungguhan (`Gojek/Grab/Stripe/Supercell`)**, BUKAN sekadar mencocokkan terhadap `docs/UI_UX_SPEC.md`:
- **Web & Web Admin (WAJIB DALAM KONDISI LOGIN!):** Jalankan `node "$KANTOR_TOOLS_DIR/audit_ui_fast.mjs" --workspace .` (`summary.json`). Pastikan rute `/admin/*` & portal pelanggan TIDAK ter-redirect `/login`!
- **Mobile Static + Live Simulator (`>= 4` layar dalam setelah login!):**
  1. Jalankan `node "$KANTOR_TOOLS_DIR/audit_mobile_fast.mjs" --workspace .` (`mobile-summary.json`)
  2. Jalankan `node "$KANTOR_TOOLS_DIR/audit_ui_fast.mjs" --workspace . --target mobile` (`mobile-live-summary.json`)
  3. Aktifkan Semantics Flutter (`document.querySelector('flt-semantics-placeholder')?.click()`), **uji klik E2E Register/Login/Transaksi langsung ke server API asli (`200/201`)**, wajib **melangkahi seluruh Multi-Step Form / Wizard hingga akhir (`Step 1 -> isi -> Step 2 -> Step 3`, bukan cuma Step 1!)** serta modal bukti Admin (dilarang `target="_blank"`), lalu login ke **SEMUA peran & tab utama Mobile + seluruh submenu `/admin/*`**, potret ke `docs/audit-ui/`, dan panggil `read_file` pada **SEMUA PNG Web, Admin, Mobile, DAN gambar referensi `docs/client-attachments/*`**.
- **HARD FAIL (`VERDICT: FAIL`) — DILARANG KERAS MELULUSKAN JIKA:**
  - Masih ada detail mikro cacat: tombol pendek patah baris, teks/chip/ID terpotong (`...`), bocoran string debug internal (`Mock Mode`, `Lorem Ipsum`), judul kartu/testimoni kembar di halaman yang sama, stiker ikon PNG kotak putih di atas tile berwarna, sidebar Admin tanpa ikon SVG, `target="_blank"` foto bukti Admin, atau `smallTapTargets > 0` di `summary.json`.
  - Tampilan Web, Admin, maupun Mobile App masih terasa **"kotak garis wireframe `50%`"**, memakai copywriting klise AI / dummy Barat (`John Doe`, `Solusi All-in-One Revolusioner`) / palet neon ungu-pink AI slop tanpa diminta brief, grafik batang `<div>` statis palsu, kotak peta abu-abu palsu, atau tertinggal jauh dari komposisi & kualitas `docs/client-attachments/*` (**jangan tertipu `auto_visual_score: 100`** — periksa selalu kualitas visual nyata di PNG!).
  - Ada layar dengan `> 40%` ruang putih kosong melompong, ada rute `/admin/*` yang ter-redirect `/login`, `mobile-app-*.png` kurang dari 4 layar dalam, atau E2E Register/Login gagal!
- **Ambang Kelulusan & Anti-Eceran:** Periksa seluruh layar sampai tuntas dan catat **SEMUA temuan `1..N` sekaligus** dalam 1 laporan lengkap (dilarang mencicil temuan!). Berikan **`VERDICT: PASS`** hanya bila **Zero Objective Defects (`0` cacat objektif)**, `auto_visual_score === 100`, 100% patuh Revisi Manual + Brief + Lampiran Referensi, zero error runtime/`laravel.log`, dan mutu visual Agency Craft mencapai **>= 9.2 / 10**!
