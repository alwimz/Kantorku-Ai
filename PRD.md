# Product Requirements Document (PRD) — Website Toko Online (Marketplace Multi-Vendor)

**Dokumen Kontrol**
- **Nama Proyek:** Website Toko Online (Multi-Vendor Marketplace)
- **Klien / Sponsor:** Bos Alwi
- **Product Manager & Delivery Lead:** Iyan (Kantor AI)
- **Target Platform:** `web_only` (Aplikasi Web Responsif Desktop & Mobile Browser)
- **Stack Config:** `{"preset":"laravel_flutter"}` — *Catatan Arsitektur:* Karena target platform saat ini adalah `web_only`, implementasi Fase 1 (MVP) berfokus penuh pada **Web Application berbasis Laravel** (Backend + Web Storefront/Seller Center/Admin Panel). Kontrak API tetap dirancang standar REST/JSON (`/api/v1/*`) agar siap diekspansi ke klien Flutter di masa mendatang tanpa mengubah logika bisnis inti.
- **Tahap Saat Ini:** Gerbang 1 — Planning (Iterasi 1)
- **Status Dokumen:** Siap untuk Handoff ke Arsitek/UI, Backend (Alif), Web Frontend, QA (Adi), dan Security (Ikram).

---

## 1. Ringkasan Eksekutif & Tujuan Bisnis Klien

### 1.1 Terjemahan Brief Klien (*No Unstated Assumptions*)
Brief dari Bos Alwi adalah **"Mirip kayak tokopedia"**. Untuk menghindari fitur setengah jadi atau asumsi liar selama development, definisi *"mirip Tokopedia"* pada MVP Fase 1 (`web_only`) ditetapkan sebagai **platform Marketplace Multi-Vendor (C2C/B2C) dengan sistem Escrow terpusat**, yang memiliki empat pilar pengalaman inti Tokopedia:
1. **Storefront & Eksplorasi Katalog:** Halaman beranda bernuansa hijau-putih yang bersih, pencarian produk/toko dengan filter lengkap (kategori, rentang harga, kota toko, rating, pengurutan), halaman detail produk (PDP) dengan galeri foto & ulasan pembeli, serta halaman profil toko publik.
2. **Keranjang Multi-Toko & Checkout Terpecah (*Order Splitting*):** Satu keranjang dapat berisi produk dari banyak toko berbeda yang dikelompokkan per toko; saat checkout, pembeli dapat memilih kurir per toko dan membayar seluruh toko dalam satu transaksi (*Unified Payment Invoice*) sementara sistem memecah pesanan per toko (`Order`).
3. **Alur Escrow & Pelacakan Pesanan Ketat:** Pembayaran diverifikasi oleh platform terlebih dahulu sebelum diteruskan ke penjual. Dana ditahan di escrow platform hingga pembeli mengonfirmasi **Pesanan Diterima**, barulah saldo masuk ke dompet toko penjual dan dapat dicairkan (*payout*).
4. **Seller Center & Admin Panel Terintegrasi:** Satu akun pembeli dapat mengaktifkan toko (*Buka Toko*) untuk mengelola produk dan pesanan masuk tanpa perlu mendaftar akun terpisah; Admin platform memverifikasi pembayaran, mengelola kategori, memoderasi pengguna/toko bermasalah, dan memproses pencairan dana penjual.

### 1.2 Tujuan Bisnis & KPI MVP
| Tujuan Bisnis | Indikator Keberhasilan (KPI MVP) |
|---|---|
| Memudahkan transaksi aman antar banyak penjual & pembeli | 100% transaksi melalui state machine escrow (`pending_payment` → `waiting_verification` → `paid` → `processing` → `shipped` → `completed`) tanpa kebocoran stok atau bypass status. |
| Pengalaman belanja terstruktur seperti marketplace modern | Pembeli dapat mencari produk, menambah ke keranjang multi-toko, checkout, melacak resi, dan memberi ulasan produk selesai dalam ≤ 5 langkah per fase. |
| Pemberdayaan penjual mandiri (*Self-Service Seller*) | Pembeli terautentikasi dapat membuka toko, mengunggah produk beserta gambar, dan memproses pesanan masuk secara mandiri tanpa intervensi admin. |
| Siap produksi tanpa fitur dummy | Seluruh tombol, menu, filter, dan tautan di UI terhubung 100% ke database dan logika bisnis nyata (0 placeholder/dead link). |

### 1.3 Batasan Ruang Lingkup (*Scope Boundary*)
- **IN-SCOPE (Web MVP):** Web Storefront (Desktop & Mobile Responsive), Auth & Profil, Multi-Alamat, Katalog & Pencarian, Keranjang Multi-Toko, Checkout & Ongkir Deterministik per Zona/Kurir, Upload Bukti Pembayaran & Verifikasi Admin, Seller Center (Produk, Pesanan, Saldo & Payout), Wishlist, Ulasan & Rating Terverifikasi, Notifikasi In-App berbasis Database, Admin Moderation Panel.
- **OUT-OF-SCOPE (Fase 1 / Tidak Dibangun & Dilarang Muncul sebagai Tombol Mati di UI):**
  - Aplikasi Mobile Native / Flutter (karena `Target Platform = web_only`).
  - Integrasi Payment Gateway pihak ketiga berbayar (Midtrans/Xendit live) — diganti dengan **Transfer Rekening Escrow Platform + Upload Bukti Pembayaran yang diverifikasi Admin** agar 100% nyata, aman, dan bebas celah bypass.
  - Integrasi API RajaOngkir / pelacakan resi kurir real-time eksternal — diganti dengan **Tabel Tarif Ongkos Kirim Deterministik berbasis Kurir & Berat (kg)** serta input nomor resi manual oleh penjual.
  - Real-time WebSocket Chat (Pembeli–Penjual), Live Streaming, Gamifikasi (Koin/Panen), Pinjaman/PayLater, Tagihan PPOB (Pulsa/Listrik), dan Sistem Komplain/Retur kompleks.

---

## 2. User Personas & Matriks Hak Akses (RBAC)

### 2.1 Definisi Role & Persona
Sistem menggunakan **Single-Account Multi-Capability Model** (seperti Tokopedia):
1. **Guest (Pengunjung Anonim):** Calon pembeli yang belum login. Hanya dapat melihat katalog publik, mencari produk/toko, dan membaca ulasan. Diblokir dari aksi transaksional dan diarahkan ke halaman login/register.
2. **Buyer (Pembeli Terautentikasi — `role: user`, `has_shop: false/true`):** Pengguna terdaftar yang berbelanja. Dapat mengelola profil, multi-alamat, keranjang, wishlist, melakukan checkout, mengunggah bukti bayar, melacak pesanan, konfirmasi terima barang, dan memberi ulasan.
3. **Seller (Penjual — `role: user` dengan relasi `Shop` aktif):** Pembeli yang telah menyelesaikan alur **Buka Toko**. Memiliki seluruh hak Buyer (kecuali membeli dari tokonya sendiri) ditambah akses penuh ke **Seller Center** untuk tokonya sendiri (CRUD produk, proses pesanan masuk, lihat saldo & ajukan pencairan dana).
4. **Admin Platform (`role: admin`):** Staf/operator marketplace yang mengelola kesehatan sistem: memverifikasi bukti pembayaran, mengelola kategori global, memoderasi (suspend/aktifkan) akun atau toko, dan memproses permintaan penarikan dana penjual (*payout*). Admin tidak melakukan checkout/belanja menggunakan akun admin.

### 2.2 Matriks Hak Akses (RBAC Matrix)

| Modul / Aksi | Guest | Buyer | Seller (Toko Sendiri) | Seller (Toko Orang Lain) | Admin |
|---|:---:|:---:|:---:|:---:|:---:|
| Lihat Beranda, Katalog, Detail Produk, Profil Toko, Ulasan | ✅ | ✅ | ✅ | ✅ | ✅ |
| Cari & Filter Produk / Toko | ✅ | ✅ | ✅ | ✅ | ✅ |
| Register, Login, Lupa/Reset Password | ✅ | ❌ (Redirect) | ❌ (Redirect) | ❌ | ❌ (Redirect) |
| Kelola Profil & Multi-Alamat Pribadi | ❌ | ✅ (Milik sendiri) | ✅ (Milik sendiri) | ❌ | ✅ (Profil admin) |
| Wishlist & Keranjang Belanja | ❌ (Prompt Login) | ✅ (Milik sendiri) | ❌ (Dilarang produk sendiri) | ✅ (Produk toko lain) | ❌ |
| Checkout & Upload Bukti Bayar | ❌ | ✅ (Order sendiri) | ❌ | ✅ (Order sendiri) | ❌ |
| Lihat & Batalkan Order (`pending_payment`) / Konfirmasi Diterima (`shipped`) | ❌ | ✅ (Order sendiri) | ❌ | ✅ (Order sendiri) | ❌ (Hanya view) |
| Tulis Ulasan & Rating (Order `completed`) | ❌ | ✅ (Item sendiri, 1x) | ❌ | ✅ (Item sendiri, 1x) | ❌ |
| Buka Toko (Onboarding 1 user = max 1 toko) | ❌ | ✅ (Jika belum punya) | ❌ (Sudah punya) | ❌ | ❌ |
| Seller Center: CRUD Produk & Stok | ❌ | ❌ | ✅ (Produk toko sendiri) | ❌ (403 Forbidden) | ✅ (Hanya Nonaktifkan/Moderasi) |
| Seller Center: Proses Pesanan, Tolak Order, Input Resi | ❌ | ❌ | ✅ (Order toko sendiri) | ❌ (403 Forbidden) | ❌ |
| Seller Center: Lihat Mutasi Saldo & Ajukan Payout | ❌ | ❌ | ✅ (Saldo toko sendiri) | ❌ (403 Forbidden) | ❌ |
| Admin Panel: Verifikasi Pembayaran (Approve/Reject) | ❌ | ❌ | ❌ | ❌ | ✅ |
| Admin Panel: CRUD Kategori Produk | ❌ | ❌ | ❌ | ❌ | ✅ |
| Admin Panel: Suspend / Aktifkan User & Toko | ❌ | ❌ | ❌ | ❌ | ✅ |
| Admin Panel: Approve / Reject Payout Seller | ❌ | ❌ | ❌ | ❌ | ✅ |

**Aturan Keamanan Batas Role (*Role Boundary Rules*):**
- Setiap endpoint privat wajib dilindungi middleware `auth` + `active_user` (akun `is_suspended = true` otomatis logout / HTTP `403`).
- Semua resource milik user/toko (`Address`, `CartItem`, `Order`, `Product`, `PayoutRequest`) wajib menerapkan **Laravel Policy / Ownership Check** di sisi server (mencegah IDOR).
- **Anti Self-Purchase:** Sistem wajib menolak penambahan produk ke keranjang dan checkout jika `product.shop.user_id === auth()->id()`.

---

## 3. Prioritas Fitur MVP (P0 Wajib Rilis / P1 Opsional)

### 3.1 Backlog Prioritas P0 (Wajib Rilis & Teruji End-to-End)
| ID | Fitur | Deskripsi Singkat & Cakupan Nyata |
|---|---|---|
| **MVP-01** | **Autentikasi & Akun** | Register (validasi email unik, password kuat), Login, Logout, Reset Password via token, Edit Profil & Ganti Password. |
| **MVP-02** | **Manajemen Multi-Alamat** | Tambah, edit, hapus alamat pengiriman (label, nama penerima, no HP, provinsi/kota, alamat lengkap, kode pos), set Alamat Utama. |
| **MVP-03** | **Storefront & Pencarian** | Beranda (Banner promo statis/terkelola, Kategori populer, Produk Terbaru & Terlaris), Pencarian keyword (nama produk/toko), Filter (kategori, harga min/max, kota toko, rating min), Sort (Terbaru, Terlaris, Harga Termurah, Harga Termahal), Pagination. |
| **MVP-04** | **Detail Produk (PDP) & Toko** | Galeri hingga 5 foto produk, info harga, stok real-time, berat, kondisi (Baru/Bekas), deskripsi, info toko & rating, daftar ulasan + filter rating, tombol `+ Keranjang`, `Beli Langsung`, dan `Wishlist`. Halaman Toko publik dengan search/filter internal toko. |
| **MVP-05** | **Wishlist** | Tambah/hapus produk favorit, halaman daftar Wishlist dengan status ketersediaan stok. |
| **MVP-06** | **Keranjang Multi-Toko** | Pengelompokan item per toko, checkbox pilih per item/per toko, ubah qty (+/-) dengan validasi stok & min_order, hapus item, penanda otomatis item tidak valid (stok habis/produk nonaktif/toko suspend). |
| **MVP-07** | **Checkout & Order Splitting** | Pilih alamat pengiriman, pilih kurir per toko (Reguler / Express / Hemat dengan ongkir dihitung dari berat total × tarif kurir), ringkasan tagihan, pembuatan `PaymentInvoice` + pemecahan `Order` per toko, pengurangan stok atomik (`DB::transaction` + `lockForUpdate`). |
| **MVP-08** | **Pembayaran Escrow** | Halaman tagihan invoice (nomor rekening tujuan platform, total tepat, batas waktu 24 jam, detail order), upload bukti transfer (JPG/PNG/PDF max 2MB), status `waiting_verification`, batalkan invoice sebelum dibayar. |
| **MVP-09** | **Pelacakan & Penyelesaian Pesanan (Buyer)** | Daftar Pesanan Saya dengan tab filter status (`Semua`, `Menunggu Bayar`, `Menunggu Verifikasi`, `Diproses`, `Dikirim`, `Selesai`, `Dibatalkan`), detail pesanan & nomor resi, tombol **Pesanan Diterima** (`shipped` → `completed`). |
| **MVP-10** | **Ulasan & Rating Terverifikasi** | Form ulasan (bintang 1–5 + komentar) khusus untuk item pada pesanan berstatus `completed` (1x per item order). Otomatis menghitung ulang rata-rata rating produk & rating toko. |
| **MVP-11** | **Seller Center: Buka Toko & Produk** | Onboarding Buka Toko (nama unik, slug, kota, deskripsi, logo), Dashboard statistik toko, CRUD Produk (upload 1–5 gambar, atur gambar utama, kategori, harga, stok, berat, min_order, kondisi, status aktif/arsip). |
| **MVP-12** | **Seller Center: Manajemen Pesanan** | Daftar pesanan masuk per tab status, Terima & Proses Pesanan (`paid` → `processing`), Tolak Pesanan (`paid` → `cancelled` dengan alasan wajib & pengembalian stok), Input Kurir & Nomor Resi (`processing` → `shipped`). |
| **MVP-13** | **Saldo Toko & Pencairan Dana (Payout)** | Pencatatan mutasi saldo otomatis saat order `completed`, simpan rekening bank toko, ajukan penarikan saldo (*payout*) dengan validasi saldo mencukupi. |
| **MVP-14** | **Admin Panel** | Dashboard ringkasan platform, Antrian Verifikasi Pembayaran (lihat bukti bayar, Approve / Reject dengan alasan), CRUD Kategori Produk, Moderasi User & Toko (Suspend / Aktifkan), Proses Payout Seller (Approve dengan bukti transfer / Reject + kembalikan saldo). |
| **MVP-15** | **Notifikasi In-App** | Ikon lonceng dengan badge jumlah belum dibaca di header, daftar notifikasi berbasis database untuk perubahan status order, pembayaran, pesanan masuk seller, dan status payout. |

### 3.2 Backlog Prioritas P1 (Opsional — Hanya Jika P0 Lulus Total; Jangan Tampilkan Dummy di UI)
| ID | Fitur P1 | Alasan Ditunda dari P0 |
|---|---|---|
| **P1-01** | **Varian Produk (Warna/Ukuran)** | Menambah kompleksitas matriks SKU & keranjang; pada P0 produk menggunakan unit tunggal dengan stok & harga pasti agar bebas bug checkout. |
| **P1-02** | **Voucher / Kode Promo Diskon** | Logika batas kuota promo & pembagian subsidi diskon multi-toko tidak kritikal untuk validasi alur inti marketplace. |
| **P1-03** | **Chat Buyer–Seller** | Membutuhkan polling/WebSocket real-time dan moderasi spam; cukup nomor resi & catatan pesanan per item pada P0. |
| **P1-04** | **Pusat Komplain & Retur Dana** | Memerlukan eskalasi mediasi 3 pihak; pada P0 pembeli memverifikasi barang sebelum menekan *Pesanan Diterima*. |
| **P1-05** | **Export Laporan Penjualan CSV/Excel** | Fitur analitik tambahan untuk Seller & Admin setelah transaksi berjalan. |

> **ATURAN KETAT ZERO-DUMMY:** Jika fitur P1 tidak diimplementasikan pada iterasi ini, **dilarang keras** memasang tombol, menu sidebar, atau tab bertuliskan "Chat", "Voucher", "Komplain", atau "Coming Soon" di UI.

---

## 4. End-to-End User Flows & Edge Cases

### 4.1 Flow Utama (Happy Path)

#### A. Eksplorasi → Keranjang → Checkout Multi-Toko
1. Guest/Buyer membuka Beranda (`/`), mencari produk lewat search bar atau memilih kategori.
2. Di halaman hasil pencarian (`/search`), pengguna memfilter berdasarkan kategori, rentang harga, kota, atau mengurutkan harga/terlaris.
3. Pengguna membuka Detail Produk (`/products/{slug}`), melihat galeri, deskripsi, toko, dan ulasan.
4. Pengguna memilih kuantitas (default `1`, minimal `product.min_order`) lalu klik **+ Keranjang** (jika Guest → redirect ke `/login?redirect=...`).
5. Di halaman Keranjang (`/cart`), item dikelompokkan berdasarkan **Toko**. Pengguna mencentang item dari 1 atau beberapa toko, menyesuaikan kuantitas, lalu klik **Beli (Checkout)**.
6. Di halaman Checkout (`/checkout`):
   - Sistem memvalidasi ulang stok, status aktif produk, dan status tidak ter-suspend dari toko.
   - Pembeli memilih **Alamat Pengiriman** (atau tambah alamat baru lewat modal/link).
   - Untuk setiap grup toko, pembeli memilih **Kurir Pengiriman** (`hemat`, `reguler`, `express`). Ongkos kirim dihitung otomatis: `ceil(total_berat_gram / 1000) * tarif_per_kg_kurir` (minimum 1 kg per toko).
   - Pembeli mengisi catatan opsional per item/toko dan memilih metode pembayaran (`Transfer Bank Escrow`).
   - Pembeli klik **Buat Pesanan**.
7. Server menjalankan transaksi atomik:
   - Lock baris `products` terkait (`SELECT ... FOR UPDATE`), cek stok `>= qty`.
   - Kurangi `products.stock` secara atomik.
   - Buat 1 record `payment_invoices` (`status: pending_payment`, `expired_at: now + 24 jam`).
   - Buat 1 record `orders` per toko (`status: pending_payment`) dan `order_items` (menyimpan *snapshot* `product_name`, `price`, `weight_gram` saat checkout agar perubahan harga produk di masa depan tidak merusak histori order!).
   - Hapus hanya item yang di-checkout dari `cart_items`.
   - Redirect pembeli ke halaman Pembayaran Invoice (`/invoices/{invoice_number}`).

#### B. Pembayaran → Verifikasi Admin → Pengiriman → Selesai → Ulasan
1. Di `/invoices/{invoice_number}`, pembeli melihat instruksi rekening bank tujuan platform, total tagihan (Subtotal Produk + Total Ongkir), dan hitung mundur `expired_at`.
2. Pembeli mengunggah gambar/PDF bukti transfer (`POST /invoices/{invoice_number}/payment-proof`) → status invoice & seluruh order di bawahnya berubah menjadi `waiting_verification`. Notifikasi dikirim ke Admin.
3. Admin membuka `/admin/payments`, memeriksa gambar bukti transfer:
   - **Approve:** Status invoice → `paid`; status setiap `order` → `paid`. Notifikasi dikirim ke Pembeli ("Pembayaran terverifikasi") dan masing-masing Penjual ("Ada pesanan baru").
   - **Reject:** Admin wajib mengisi alasan penolakan (`rejection_reason`). Status invoice & order kembali ke `pending_payment` agar pembeli dapat mengunggah ulang bukti yang benar.
4. Seller membuka `/seller/orders`:
   - Pada tab **Pesanan Baru (`paid`)**, Seller klik **Terima & Proses Pesanan** → status order menjadi `processing`.
   - *(Alternatif)* Jika stok fisik ternyata rusak/berkendala, Seller klik **Tolak Pesanan** dengan alasan wajib → status order menjadi `cancelled`, stok produk dikembalikan atomik, dan invoice/order ditandai `refund_required` untuk dicatat Admin.
   - Pada tab **Perlu Dikirim (`processing`)**, setelah mengemas barang, Seller menginput **Nomor Resi** (min 5 karakter alfanumerik) & klik **Kirim Pesanan** → status order menjadi `shipped`, `shipped_at` tercatat, notifikasi dikirim ke Pembeli.
5. Pembeli menerima paket fisik, membuka `/orders/{order_number}`, mengecek nomor resi, lalu klik **Pesanan Diterima** (dengan modal konfirmasi):
   - Status order → `completed`, `completed_at` tercatat.
   - Saldo toko (`shops.balance`) bertambah sebesar `order.subtotal + order.shipping_cost` (atau subtotal + ongkir karena kurir dibayar penjual; dicatat eksplisit dalam `shop_balance_mutations` tipe `credit_order`).
6. Di halaman detail order `completed`, tombol **Beri Ulasan** aktif untuk setiap `order_item` yang belum diulas. Pembeli mengisi rating (1–5) & komentar → rating rata-rata `products` dan `shops` diperbarui.

#### C. Pencairan Saldo Toko (Payout)
1. Seller membuka `/seller/balance`, memastikan data rekening bank toko sudah diisi (Nama Bank, No Rekening, Nama Pemilik Rekening).
2. Seller mengajukan penarikan dana (`amount >= Rp 10.000` dan `amount <= shops.balance`).
3. Server mengunci record `shops`, mengurangi `shops.balance` segera (*hold balance*) agar tidak bisa diajukan ganda (*double spending*), mencatat mutasi `debit_payout_hold`, dan membuat `payout_requests` berstatus `pending`.
4. Admin membuka `/admin/payouts`, melakukan transfer manual ke rekening seller, lalu klik **Approve** (wajib lampirkan bukti transfer/referensi) → status `approved`. Jika **Reject** (wajib alasan), status → `rejected` dan saldo otomatis dikembalikan ke `shops.balance` (`credit_payout_refund`).

---

### 4.2 Matriks Edge Cases, Error States & Batas Validasi

| Kategori | Skenario Edge Case | Perilaku Sistem yang Wajib Diterapkan |
|---|---|---|
| **Empty States** | Hasil pencarian 0 produk / Toko belum punya produk / Keranjang kosong / Belum ada pesanan / Belum ada alamat | Tampilkan ilustrasi/ikon bersih + pesan informatif + tombol CTA kontekstual (contoh: *"Reset Filter"*, *"Mulai Belanja"*, *"Tambah Alamat"*, *"Tambah Produk Pertama"*). Dilarang layar blank atau error 500. |
| **Stok & Concurrency** | 2 pembeli bersamaan checkout item terakhir (stok = 1) | Gunakan `DB::transaction()` + `Product::whereIn(...)->lockForUpdate()`. Pembeli pertama berhasil; pembeli kedua menerima HTTP `409 Conflict` / pesan validasi *"Stok produk [Nama] tidak mencukupi (tersisa 0)"* tanpa pengurangan stok negatif. |
| **Stok/Harga Berubah di Cart** | Produk masuk keranjang saat harga Rp50.000 stok 5, lalu penjual ubah harga jadi Rp60.000 atau nonaktifkan produk / stok jadi 0 | Halaman Keranjang selalu membaca harga & stok live dari tabel `products`. Jika stok = 0 atau `is_active = false` atau toko `is_suspended = true`, checkbox item di-disable dengan badge *"Stok Habis / Tidak Tersedia"* dan ditolak saat submit checkout. |
| **Self-Purchase** | Penjual mencoba menambah produk tokonya sendiri ke keranjang atau membelinya | Tombol *+ Keranjang* / *Beli Langsung* disembunyikan atau diganti label *"Produk Toko Anda"* di PDP; backend juga wajib memblokir dengan HTTP `403 Forbidden` (`SELF_PURCHASE_NOT_ALLOWED`). |
| **Validasi Input Numerik** | Input `qty <= 0`, `qty < min_order`, `price <= 0`, `weight_gram <= 0`, `stock < 0`, atau `payout_amount > balance` | Ditolak di FormRequest Laravel (HTTP `422`) dengan pesan spesifik per field dan dicegah pula oleh constraint/validasi UI. |
| **Keamanan Upload File** | Upload bukti bayar atau foto produk berupa `.php`, `.html`, `.exe`, file > 2MB, atau MIME type palsu | Validasi ekstensi & MIME asli (`mimes:jpg,jpeg,png,webp` untuk produk; `jpg,jpeg,png,pdf` untuk bukti bayar, max `2048` KB). Simpan di storage terisolasi dengan nama acak (UUID/hash), **bukan** nama asli user, dan jangan eksekusi file di folder publik. |
| **Invoice Kedaluwarsa** | Pembeli belum upload bukti bayar lewat dari `expired_at` (24 jam) | Saat invoice diakses atau via scheduled command/lazy expiration check saat akses halaman invoice/order, status otomatis diubah ke `cancelled` dan stok `order_items` dikembalikan ke `products.stock` (hanya 1x — idempoten dengan pengecekan status!). |
| **Checkout Partial / Multi-Toko Batal** | Pembeli checkout 2 toko dalam 1 invoice, lalu membatalkan invoice sebelum bayar | Pembatalan saat `pending_payment` berlaku pada level `PaymentInvoice`, membatalkan seluruh `Order` di invoice tersebut dan mengembalikan stok secara atomik. Setelah `paid`, pembatalan hanya per `Order` (jika ditolak penjual). |
| **Akses Lintas User/Toko (IDOR)** | Buyer A mengakses `/orders/{order_B}` atau Seller A mengedit `/seller/products/{product_B}` | Middleware + Policy memeriksa kepemilikan. Wajib mengembalikan HTTP `403 Forbidden` (atau `404` untuk resource tersembunyi). |
| **Akun/Toko Di-suspend** | Admin men-suspend toko saat masih ada order `paid`/`processing`, atau user yang login di-suspend | User ter-suspend langsung diblokir di middleware dengan pesan akun ditangguhkan. Toko ter-suspend tidak tampil produknya di katalog dan tidak bisa menerima order baru, namun order `shipped` tetap bisa diselesaikan oleh pembeli agar dana escrow tidak menggantung. |

---

## 5. Arsitektur Data Ringkas (ERD) & State Machine

### 5.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ user_addresses : "has many"
    users ||--o| shops : "owns 0..1"
    users ||--o{ cart_items : "has many"
    users ||--o{ wishlists : "has many"
    users ||--o{ payment_invoices : "creates"
    users ||--o{ orders : "places as buyer"
    users ||--o{ reviews : "writes"
    users ||--o{ notifications : "receives"

    shops ||--o{ products : "sells"
    shops ||--o{ orders : "receives"
    shops ||--o{ shop_balance_mutations : "records"
    shops ||--o{ payout_requests : "requests"

    categories ||--o{ products : "categorizes"
    products ||--o{ product_images : "has 1..5"
    products ||--o{ cart_items : "referenced by"
    products ||--o{ wishlists : "saved in"
    products ||--o{ order_items : "ordered as"
    products ||--o{ reviews : "reviewed on"

    payment_invoices ||--|{ orders : "splits into 1..N"
    orders ||--|{ order_items : "contains 1..N"
    order_items ||--o| reviews : "reviewed once"
```

### 5.2 Spesifikasi Tabel Inti Database

| Tabel | Kolom Utama & Tipe Ringkas | Constraint / Catatan Penting |
|---|---|---|
| `users` | `id`, `name`, `email` (unique), `password`, `phone`, `avatar_path` (nullable), `role` (`enum: user, admin`), `is_suspended` (bool default false), `email_verified_at`, `timestamps` | Akun tunggal untuk Buyer & Seller. Admin tidak membuat `shops`. |
| `user_addresses` | `id`, `user_id` (FK), `label` (Rumah/Kantor), `recipient_name`, `phone`, `province`, `city`, `district`, `postal_code`, `full_address` (text), `is_default` (bool), `timestamps` | Maksimal 1 alamat per user dengan `is_default = true`. |
| `shops` | `id`, `user_id` (FK unique), `name` (unique), `slug` (unique), `city`, `description` (text), `logo_path` (nullable), `balance` (unsignedBigInteger default 0), `rating_avg` (decimal 3,2 default 0), `total_reviews` (int default 0), `bank_name`, `bank_account_number`, `bank_account_holder`, `is_suspended` (bool default false), `timestamps` | 1 user maksimal 1 toko. `balance` disimpan dalam satuan Rupiah bulat (`BIGINT`). |
| `categories` | `id`, `name` (unique), `slug` (unique), `icon` (nullable), `is_active` (bool default true), `timestamps` | Tidak boleh hapus kategori jika masih memiliki produk (atau pindahkan/soft-block). |
| `products` | `id`, `shop_id` (FK), `category_id` (FK), `name`, `slug` (unique), `description` (longText), `price` (unsignedBigInteger), `stock` (unsignedInteger), `weight_gram` (unsignedInteger), `min_order` (unsignedInteger default 1), `condition` (`enum: new, used`), `is_active` (bool default true), `sold_count` (unsignedInteger default 0), `rating_avg` (decimal 3,2 default 0), `total_reviews` (int default 0), `softDeletes`, `timestamps` | `softDeletes` wajib agar `order_items` lama tetap punya referensi meski produk dihapus penjual. |
| `product_images` | `id`, `product_id` (FK), `image_path`, `is_primary` (bool), `sort_order` (tinyInt), `timestamps` | Minimal 1, maksimal 5 gambar per produk. |
| `cart_items` | `id`, `user_id` (FK), `product_id` (FK), `quantity` (unsignedInteger), `timestamps` | Unique composite `(user_id, product_id)`. |
| `wishlists` | `id`, `user_id` (FK), `product_id` (FK), `timestamps` | Unique composite `(user_id, product_id)`. |
| `payment_invoices` | `id`, `invoice_number` (unique, e.g. `INV/20261129/0001`), `user_id` (FK), `total_amount` (unsignedBigInteger), `payment_method` (string, e.g. `bank_transfer`), `payment_proof_path` (nullable), `status` (`enum: pending_payment, waiting_verification, paid, cancelled`), `rejection_reason` (nullable text), `paid_at` (nullable), `verified_by` (nullable FK `users.id`), `expired_at` (timestamp), `timestamps` | Membungkus 1..N `orders` dari 1 aksi checkout. |
| `orders` | `id`, `order_number` (unique, e.g. `ORD/20261129/0001`), `payment_invoice_id` (FK), `buyer_id` (FK `users.id`), `shop_id` (FK), `shipping_address_snapshot` (json), `courier_code` (`hemat`/`reguler`/`express`), `courier_name`, `shipping_cost` (unsignedBigInteger), `total_weight_gram` (unsignedInteger), `subtotal` (unsignedBigInteger), `grand_total` (unsignedBigInteger), `buyer_note` (nullable text), `tracking_number` (nullable string), `status` (`enum: pending_payment, waiting_verification, paid, processing, shipped, completed, cancelled`), `cancellation_reason` (nullable text), `shipped_at`, `completed_at`, `cancelled_at`, `timestamps` | `shipping_address_snapshot` membekukan alamat pengiriman saat checkout. |
| `order_items` | `id`, `order_id` (FK), `product_id` (FK), `product_name_snapshot`, `product_image_snapshot` (nullable), `price_snapshot` (unsignedBigInteger), `weight_gram_snapshot` (unsignedInteger), `quantity` (unsignedInteger), `subtotal` (unsignedBigInteger), `timestamps` | Snapshot menjaga integritas histori transaksi jika produk diedit/dihapus. |
| `reviews` | `id`, `order_item_id` (FK unique), `product_id` (FK), `shop_id` (FK), `user_id` (FK), `rating` (tinyInt 1..5), `comment` (nullable text), `timestamps` | Unique `order_item_id` menjamin 1 ulasan per item yang dibeli. |
| `shop_balance_mutations` | `id`, `shop_id` (FK), `type` (`enum: credit_order, debit_payout_hold, credit_payout_refund`), `amount` (unsignedBigInteger), `balance_after` (unsignedBigInteger), `reference_type`, `reference_id`, `description`, `timestamps` | Ledger audit mutasi saldo penjual (immutable / append-only). |
| `payout_requests` | `id`, `shop_id` (FK), `amount` (unsignedBigInteger), `bank_name`, `bank_account_number`, `bank_account_holder`, `status` (`enum: pending, approved, rejected`), `transfer_proof_path` (nullable), `rejection_reason` (nullable), `processed_by` (nullable FK `users.id`), `processed_at` (nullable), `timestamps` | Snapshot info rekening bank saat pengajuan. |
| `notifications` | `id`, `user_id` (FK), `title`, `body`, `action_url` (nullable), `read_at` (nullable timestamp), `timestamps` | Notifikasi in-app untuk Buyer, Seller, dan Admin. |

### 5.3 Order State Machine (Transisi Status Valid)

| Status Awal | Aksi | Aktor Berwenang | Status Tujuan | Efek Samping Wajib (Atomik) |
|---|---|---|---|---|
| `pending_payment` | Upload Bukti Bayar | Buyer (Pemilik Invoice) | `waiting_verification` | Simpan `payment_proof_path` pada Invoice & sync status seluruh Order anak. |
| `pending_payment` | Batalkan / Expired 24j | Buyer / System | `cancelled` | Kembalikan `quantity` ke `products.stock` untuk seluruh item. |
| `waiting_verification` | Approve Pembayaran | Admin | `paid` | Catat `paid_at` & `verified_by`; kirim notifikasi ke Buyer & Seller. |
| `waiting_verification` | Reject Pembayaran | Admin | `pending_payment` | Simpan `rejection_reason`; kirim notifikasi ke Buyer untuk re-upload. |
| `paid` | Terima & Proses | Seller (Pemilik Toko) | `processing` | Kirim notifikasi ke Buyer. |
| `paid` | Tolak Pesanan | Seller (Pemilik Toko) | `cancelled` | Simpan `cancellation_reason`, kembalikan `products.stock`, kirim notifikasi ke Buyer & Admin untuk proses refund manual. |
| `processing` | Input Resi & Kirim | Seller (Pemilik Toko) | `shipped` | Wajib `tracking_number` non-kosong; catat `shipped_at`; notifikasi ke Buyer. |
| `shipped` | Pesanan Diterima | Buyer (Pemilik Order) | `completed` | Catat `completed_at`; naikkan `products.sold_count`; tambah `shops.balance` + tulis `shop_balance_mutations`. |

> **Transisi selain tabel di atas (mis. melompat dari `pending_payment` ke `completed` atau `paid` langsung oleh Buyer) wajib ditolak oleh server dengan HTTP `422` / `403`.**

---

## 6. Kontrak Halaman Web & Endpoint API

### 6.1 Standar Kontrak API (`/api/v1/*`) & Web Controller
Sesuai `preset: laravel_flutter` dengan target `web_only`, seluruh logic domain ditempatkan di **Service Layer** Laravel agar Web Routes (Blade/Inertia) dan API Endpoints (`/api/v1/*`) berbagi logika & validasi yang identik.

**Format Response JSON Standar (untuk endpoint API & AJAX Web):**
- **Sukses:**
  ```json
  {
    "success": true,
    "message": "Pesan deskriptif singkat",
    "data": { ... },
    "meta": { "current_page": 1, "last_page": 5, "per_page": 20, "total": 95 }
  }
  ```
- **Error Validasi (`422`):**
  ```json
  {
    "success": false,
    "message": "Data yang dikirim tidak valid.",
    "errors": {
      "quantity": ["Kuantitas melebihi stok tersedia (tersisa 3)."]
    }
  }
  ```
- **Error Auth/Permission/Bisnis (`401`, `403`, `404`, `409`):**
  ```json
  {
    "success": false,
    "error_code": "SELF_PURCHASE_NOT_ALLOWED",
    "message": "Anda tidak dapat membeli produk dari toko Anda sendiri."
  }
  ```

### 6.2 Peta Halaman Web (Web Routes)
- **Public & Katalog:**
  - `GET /` — Beranda Storefront (Hero Banner, Kategori, Produk Terlaris & Terbaru)
  - `GET /search` — Pencarian & Filter Produk/Toko (`?q=&category=&min_price=&max_price=&city=&min_rating=&sort=`)
  - `GET /products/{slug}` — Detail Produk (PDP), Galeri, Info Toko, Ulasan
  - `GET /shops/{slug}` — Halaman Toko Publik & Katalog Internal Toko
- **Autentikasi:**
  - `GET /login`, `POST /login`, `GET /register`, `POST /register`, `POST /logout`, `GET /forgot-password`, `GET /reset-password/{token}`
- **Area Buyer (Auth Required):**
  - `GET /profile` — Edit Profil, Ubah Password, Manajemen Multi-Alamat
  - `GET /wishlist` — Daftar Produk Favorit
  - `GET /cart` — Keranjang Belanja Multi-Toko
  - `GET /checkout` — Halaman Checkout (Ringkasan per Toko, Pilih Alamat & Kurir)
  - `GET /invoices/{invoice_number}` — Detail Tagihan & Upload Bukti Pembayaran
  - `GET /orders` — Daftar Pesanan Saya (Tab Status)
  - `GET /orders/{order_number}` — Detail Pesanan, Resi, Konfirmasi Terima, Form Ulasan
  - `GET /notifications` — Daftar Notifikasi In-App
- **Seller Center (Auth + Memiliki Toko):**
  - `GET /seller/onboarding` — Form Buka Toko (untuk Buyer yang belum punya toko)
  - `GET /seller/dashboard` — Ringkasan Metrik Toko
  - `GET /seller/products`, `/create`, `/{id}/edit` — Manajemen Produk Toko
  - `GET /seller/orders`, `/{order_number}` — Manajemen Pesanan Masuk & Input Resi
  - `GET /seller/balance` — Saldo Toko, Mutasi, Pengaturan Rekening & Ajukan Payout
  - `GET /seller/settings` — Pengaturan Profil Toko (Nama, Kota, Deskripsi, Logo)
- **Admin Panel (`role: admin`):**
  - `GET /admin/dashboard` — Statistik Platform
  - `GET /admin/payments` — Antrian Verifikasi Pembayaran (`waiting_verification`)
  - `GET /admin/categories` — CRUD Kategori Produk
  - `GET /admin/users` — Daftar & Moderasi User (Suspend/Aktifkan)
  - `GET /admin/shops` — Daftar & Moderasi Toko (Suspend/Aktifkan)
  - `GET /admin/payouts` — Antrian Pencairan Dana Seller (Approve/Reject)

### 6.3 Kontrak Endpoint API / Action Utama (`/api/v1/*` & Web Form Actions)

| Domain | Method & Endpoint | Guard / Role | Request Payload Utama | Response / Output & Validasi Kunci |
|---|---|---|---|---|
| **Auth** | `POST /api/v1/auth/register` | Guest | `name`, `email`, `password`, `password_confirmation`, `phone` | `201`: User object (+ token jika API). Validasi email unique, password min 8 char. |
| **Auth** | `POST /api/v1/auth/login` | Guest | `email`, `password` | `200`: User + role + `has_shop`. `403` jika `is_suspended = true`. |
| **Profile** | `GET/PUT /api/v1/profile` | Auth | `name`, `phone`, `avatar` (opsional image ≤2MB) | `200`: Data profil terupdate. |
| **Address** | `GET/POST/PUT/DELETE /api/v1/addresses/{id?}` | Auth (Owner) | `label`, `recipient_name`, `phone`, `province`, `city`, `district`, `postal_code`, `full_address`, `is_default` | `200`/`201`. Saat `is_default=true`, alamat lain milik user otomatis `false`. `403` jika akses alamat user lain. |
| **Catalog** | `GET /api/v1/products` | Public | Query: `q`, `category`, `min_price`, `max_price`, `city`, `min_rating`, `sort`, `page` | `200`: Paginated list produk aktif dari toko tidak ter-suspend. |
| **Catalog** | `GET /api/v1/products/{slug}` | Public | — | `200`: Detail produk, `images[]`, `shop` summary, `reviews` paginated & rating breakdown. `404` jika nonaktif/toko suspend. |
| **Catalog** | `GET /api/v1/shops/{slug}` | Public | Query: `q`, `category`, `sort`, `page` | `200`: Info toko + produk aktif toko tersebut. |
| **Wishlist** | `GET /api/v1/wishlists` & `POST /api/v1/wishlists/toggle` | Auth | `product_id` | `200`: `{ wishlisted: bool }`. |
| **Cart** | `GET /api/v1/cart` | Auth | — | `200`: Item dikelompokkan per `shop` beserta kalkulasi subtotal & flag `is_available`. |
| **Cart** | `POST /api/v1/cart/items` | Auth | `product_id`, `quantity` | `201`/`200`. Cek `product.is_active`, `!shop.is_suspended`, `shop.user_id != auth.id` (`403`), dan `new_qty <= product.stock` (`422`). |
| **Cart** | `PATCH /api/v1/cart/items/{id}` & `DELETE ...` | Auth (Owner) | `quantity` | `200`: Update qty tervalidasi `>= min_order` & `<= stock`, atau hapus item. |
| **Checkout** | `POST /api/v1/checkout/preview` | Auth | `address_id`, `cart_item_ids[]`, `couriers: { shop_id: courier_code }` | `200`: Ringkasan per toko, berat total, ongkir per toko, grand total (tanpa mutasi DB). |
| **Checkout** | `POST /api/v1/checkout` | Auth | `address_id`, `items: [{ cart_item_id, buyer_note }]`, `couriers: { shop_id: courier_code }` | `201`: `{ invoice_number, orders[] }`. Transaksi atomik + `lockForUpdate()`. `409` jika stok kalah race condition. |
| **Invoice** | `GET /api/v1/invoices/{invoice_number}` | Auth (Owner) | — | `200`: Detail tagihan, rekening platform, daftar order, status, `expired_at`. |
| **Invoice** | `POST /api/v1/invoices/{invoice_number}/payment-proof` | Auth (Owner) | `multipart/form-data`: `payment_proof` (jpg/jpeg/png/pdf ≤ 2MB) | `200`: Invoice & order berubah ke `waiting_verification`. `422` jika status bukan `pending_payment` atau expired. |
| **Invoice** | `POST /api/v1/invoices/{invoice_number}/cancel` | Auth (Owner) | — | `200`: Batal saat `pending_payment` + kembalikan stok atomik. |
| **Order (Buyer)** | `GET /api/v1/orders` & `GET /api/v1/orders/{order_number}` | Auth (Buyer Owner) | Query `status` | `200`: Daftar / detail order milik pembeli. `403` jika milik user lain. |
| **Order (Buyer)** | `POST /api/v1/orders/{order_number}/complete` | Auth (Buyer Owner) | — | `200`: Hanya jika status `shipped` → `completed` + kredit saldo seller. |
| **Review** | `POST /api/v1/order-items/{id}/reviews` | Auth (Buyer Owner) | `rating` (int 1..5), `comment` (nullable string max 1000) | `201`: Hanya jika `order.status === 'completed'` & belum pernah diulas. |
| **Seller** | `POST /api/v1/seller/shops` | Auth (No shop yet) | `name`, `city`, `description`, `logo` (opsional) | `201`: Buat toko baru. `409` jika user sudah punya toko atau nama toko terpakai. |
| **Seller** | `GET/POST/PUT/DELETE /api/v1/seller/products/{id?}` | Auth (Seller Owner) | `name`, `category_id`, `price`, `stock`, `weight_gram`, `min_order`, `condition`, `description`, `is_active`, `images[]` (1..5) | `200`/`201`. Hanya produk milik toko sendiri. `403` jika produk toko lain. |
| **Seller** | `GET /api/v1/seller/orders` | Auth (Seller) | Query `status` | `200`: Pesanan masuk ke toko milik seller. |
| **Seller** | `POST /api/v1/seller/orders/{order_number}/accept` | Auth (Seller Owner) | — | `200`: Status `paid` → `processing`. |
| **Seller** | `POST /api/v1/seller/orders/{order_number}/reject` | Auth (Seller Owner) | `cancellation_reason` (required min 10 char) | `200`: Status `paid` → `cancelled` + kembalikan stok. |
| **Seller** | `POST /api/v1/seller/orders/{order_number}/ship` | Auth (Seller Owner) | `tracking_number` (required min 5 char) | `200`: Status `processing` → `shipped`. |
| **Seller** | `GET /api/v1/seller/balance` & `POST /api/v1/seller/payouts` | Auth (Seller) | `amount` (≥ 10000), update rekening: `bank_name`, `bank_account_number`, `bank_account_holder` | `201`: Lock shop & kurangi saldo saat payout diajukan. |
| **Admin** | `GET /api/v1/admin/payments` & `POST .../verify` | Admin | `action` (`approve`/`reject`), `rejection_reason` (wajib jika reject) | `200`: Transisi invoice & order `waiting_verification` → `paid` atau `pending_payment`. |
| **Admin** | `GET/POST/PUT/DELETE /api/v1/admin/categories/{id?}` | Admin | `name`, `icon`, `is_active` | `200`/`201`. Tolak delete jika masih ada produk aktif/terkait (`409`). |
| **Admin** | `PATCH /api/v1/admin/users/{id}/suspend` & `.../shops/{id}/suspend` | Admin | `is_suspended` (bool) | `200`: Nonaktifkan/aktifkan user atau toko (Admin tidak bisa suspend diri sendiri). |
| **Admin** | `POST /api/v1/admin/payouts/{id}/process` | Admin | `action` (`approve`/`reject`), `transfer_proof` (wajib jika approve), `rejection_reason` (wajib jika reject) | `200`: Selesaikan payout atau kembalikan saldo jika reject. |
| **Notif** | `GET /api/v1/notifications` & `POST /api/v1/notifications/read-all` | Auth | — | `200`: Daftar notifikasi milik user + `unread_count`. |

**Ketentuan Tarif Ongkos Kirim Deterministik (MVP P0):**
Agar checkout 100% nyata tanpa ketergantungan API berbayar eksternal:
- `hemat` (Kurir Hemat, est. 4–6 hari): **Rp 7.000 / kg**
- `reguler` (Kurir Reguler, est. 2–3 hari): **Rp 12.000 / kg**
- `express` (Kurir Express, est. 1 hari): **Rp 22.000 / kg**
- Rumus per toko: `billed_kg = max(1, ceil(sum(item.weight_gram * item.quantity) / 1000))`; `shipping_cost = billed_kg * rate_per_kg`.

---

## 7. Acceptance Criteria Objektif (Given / When / Then)

Seluruh skenario berikut wajib diuji dan lulus oleh **Adi (QA)** dan **Ikram (Security Auditor)** sebelum Gerbang 2.

### AC-AUTH: Autentikasi, Akun & Alamat
- **AC-AUTH-01 (Registrasi & Login):**
  - **Given** pengunjung berada di `/register`,
  - **When** mengisi nama, email unik valid, nomor HP, dan password ≥ 8 karakter lalu submit,
  - **Then** akun tersimpan dengan `role = 'user'`, password ter-hash (bcrypt/argon2), dan pengguna langsung terautentikasi ke beranda.
- **AC-AUTH-02 (Akun Di-suspend):**
  - **Given** akun pembeli memiliki `is_suspended = true`,
  - **When** mencoba login atau mengakses rute privat dengan session lama,
  - **Then** login ditolak / sesi diinvalidasi dan sistem menampilkan pesan penangguhan akun (HTTP `403`).
- **AC-AUTH-03 (Multi-Alamat & Default):**
  - **Given** pembeli sudah memiliki Alamat A (`is_default = true`),
  - **When** pembeli menambahkan Alamat B dengan centang "Jadikan Alamat Utama",
  - **Then** Alamat B tersimpan dengan `is_default = true` dan Alamat A otomatis diperbarui menjadi `is_default = false`.

### AC-CAT: Katalog, Pencarian, PDP & Toko
- **AC-CAT-01 (Filter & Sort Pencarian):**
  - **Given** terdapat produk aktif dari toko tidak ter-suspend dan produk dari toko ter-suspend,
  - **When** pengunjung mencari keyword di `/search` dengan filter kategori & rentang harga serta urutan `Termurah`,
  - **Then** hanya produk aktif dari toko aktif yang cocok tampil terurut menaik berdasarkan `price`, dan produk toko ter-suspend tidak pernah muncul.
- **AC-CAT-02 (Empty State Pencarian):**
  - **Given** pengunjung mencari keyword `"xyztidakada999"`,
  - **When** halaman hasil dimuat,
  - **Then** muncul tampilan *Empty State* yang informatif beserta tombol "Reset Pencarian", tanpa error console maupun HTTP 500.

### AC-CART: Keranjang Multi-Toko & Batas Role
- **AC-CART-01 (Grouping Multi-Toko):**
  - **Given** pembeli menambahkan Produk 1 dari Toko A dan Produk 2 dari Toko B,
  - **When** pembeli membuka `/cart`,
  - **Then** item ditampilkan terkelompok di bawah header Toko A dan Toko B secara terpisah dengan subtotal dinamis per item terpilih.
- **AC-CART-02 (Larangan Self-Purchase):**
  - **Given** pengguna login sebagai pemilik Toko A,
  - **When** membuka PDP produk milik Toko A atau mengirim request `POST /api/v1/cart/items` untuk produk Toko A,
  - **Then** tombol *+ Keranjang* tidak aktif/tersembunyi di UI, dan endpoint backend mengembalikan HTTP `403` dengan kode `SELF_PURCHASE_NOT_ALLOWED`.
- **AC-CART-03 (Produk Tidak Tersedia di Cart):**
  - **Given** Produk X sudah ada di keranjang pembeli dengan qty 2, lalu penjual mengubah stok Produk X menjadi 0 atau menonaktifkannya,
  - **When** pembeli me-refresh `/cart`,
  - **Then** Produk X ditandai *"Stok Habis / Tidak Tersedia"*, checkbox-nya nonaktif, dan tidak dapat diikutsertakan dalam checkout.

### AC-CHK: Checkout, Order Splitting & Concurrency
- **AC-CHK-01 (Order Splitting Multi-Toko):**
  - **Given** pembeli memilih 2 item dari Toko A (total berat 1.200g, pilih `reguler`) dan 1 item dari Toko B (berat 400g, pilih `hemat`),
  - **When** pembeli menekan *Buat Pesanan* pada `/checkout`,
  - **Then** sistem menghitung ongkir Toko A = `2 kg * 12.000 = Rp24.000` dan Toko B = `1 kg * 7.000 = Rp7.000`, membuat **1 `PaymentInvoice`** berstatus `pending_payment` dan **2 `Order`** terpisah (`ORD-...` untuk Toko A dan Toko B), mengurangi stok produk secara tepat, dan menghapus item terpilih dari keranjang.
- **AC-CHK-02 (Race Condition Stok Terakhir):**
  - **Given** Produk Y memiliki `stock = 1`, dan Buyer 1 serta Buyer 2 sama-sama memiliki Produk Y di halaman checkout,
  - **When** keduanya mengirim `POST /checkout` secara bersamaan,
  - **Then** tepat 1 checkout berhasil (`stock` menjadi `0`) dan checkout kedua gagal bersih dengan status `409`/`422` tanpa membuat invoice/order dan stok tidak pernah menjadi `-1`.

### AC-PAY: Pembayaran Escrow & Verifikasi Admin
- **AC-PAY-01 (Upload Bukti Bayar & Validasi File):**
  - **Given** invoice berstatus `pending_payment` belum kedaluwarsa,
  - **When** pemilik invoice mengunggah file `.php` atau gambar > 2MB,
  - **Then** ditolak (`422`); dan **When** mengunggah file `.jpg`/`.png`/`.pdf` ≤ 2MB yang sah,
  - **Then** file tersimpan dengan nama acak aman dan status invoice serta seluruh order terkait berubah menjadi `waiting_verification`.
- **AC-PAY-02 (Verifikasi Admin Approve / Reject):**
  - **Given** invoice berstatus `waiting_verification`,
  - **When** Admin klik **Approve** di `/admin/payments`,
  - **Then** status invoice & order menjadi `paid` dan Seller menerima notifikasi pesanan baru; sedangkan **When** Admin klik **Reject** dengan alasan wajib, status kembali ke `pending_payment` dengan pesan alasan terlihat oleh pembeli.
- **AC-PAY-03 (Pembatalan & Kedaluwarsa Invoice):**
  - **Given** invoice berstatus `pending_payment` dengan item berkuantitas 3,
  - **When** pembeli membatalkan invoice (atau `expired_at` telah lewat),
  - **Then** status invoice & order menjadi `cancelled` dan `products.stock` bertambah kembali sebanyak 3.

### AC-ORD: Siklus Pesanan Seller → Buyer & Saldo Toko
- **AC-ORD-01 (Proses & Kirim Pesanan Seller):**
  - **Given** Toko A memiliki order berstatus `paid`,
  - **When** Seller Toko A menekan *Terima & Proses* → lalu menginput resi `"JNE12345678"` dan menekan *Kirim Pesanan*,
  - **Then** status order berpindah `paid` → `processing` → `shipped` dengan `tracking_number` tersimpan dan pembeli menerima notifikasi.
- **AC-ORD-02 (Tolak Pesanan Seller):**
  - **Given** Toko A memiliki order berstatus `paid`,
  - **When** Seller Toko A menolak pesanan dengan mengisi alasan pembatalan,
  - **Then** status order menjadi `cancelled` dan stok produk dari order tersebut dikembalikan ke `products.stock`.
- **AC-ORD-03 (Konfirmasi Terima Barang & Kredit Saldo):**
  - **Given** order berstatus `shipped` dengan `grand_total = Rp124.000`,
  - **When** pembeli pemilik order menekan *Pesanan Diterima*,
  - **Then** status menjadi `completed`, `sold_count` produk bertambah sesuai `quantity`, `shops.balance` bertambah `Rp124.000`, dan 1 baris `credit_order` tercatat di `shop_balance_mutations`.

### AC-REV: Ulasan & Rating Terverifikasi
- **AC-REV-01 (Proteksi Ulasan Hanya Pembeli Selesai):**
  - **Given** user belum pernah membeli Produk Z atau order-nya masih berstatus `shipped`,
  - **When** user mencoba mengirim ulasan untuk Produk Z,
  - **Then** backend menolak dengan HTTP `403`/`422`; dan **When** order sudah `completed`, ulasan 1–5 bintang tersimpan 1x dan `rating_avg` produk & toko terhitung ulang dengan akurat.

### AC-SEL: Seller Center & Payout
- **AC-SEL-01 (Buka Toko & CRUD Produk):**
  - **Given** Buyer belum memiliki toko,
  - **When** menyelesaikan form `/seller/onboarding` dengan nama toko unik,
  - **Then** `shops` terbuat dan Buyer mendapat akses penuh ke `/seller/*`, termasuk membuat produk dengan minimal 1 gambar dan melihatnya tampil di katalog publik.
- **AC-SEL-02 (Payout & Hold Saldo):**
  - **Given** Toko A memiliki `balance = Rp200.000` dan data rekening bank terisi,
  - **When** Seller mengajukan payout `Rp150.000`,
  - **Then** `shops.balance` langsung berkurang menjadi `Rp50.000` (*hold*) dan `payout_requests` berstatus `pending` dibuat; jika pengajuan kedua `Rp100.000` dikirim sebelum disetujui, sistem menolak karena sisa saldo hanya `Rp50.000`.

### AC-SEC: Keamanan & Role Boundary (Wajib Audit Ikram)
- **AC-SEC-01 (IDOR Protection):**
  - **Given** Buyer A dan Buyer B, serta Seller A dan Seller B,
  - **When** Buyer A mengakses `GET /orders/{order_B}`, `GET /invoices/{inv_B}`, atau `POST /orders/{order_B}/complete`, atau Seller A mengakses `PUT /seller/products/{product_B}`,
  - **Then** seluruh percobaan wajib gagal dengan HTTP `403` (atau `404`).
- **AC-SEC-02 (Privilege Escalation):**
  - **Given** pengguna login dengan `role = 'user'` (Buyer/Seller),
  - **When** mengakses endpoint `/admin/*` atau mencoba mengubah payload registrasi/profil dengan `{"role": "admin"}`,
  - **Then** endpoint `/admin/*` menolak dengan HTTP `403`, dan field `role` serta `is_suspended` diabaikan dari mass-assignment (`$fillable` terlindungi).
- **AC-SEC-03 (Anti Price/Amount Tampering):**
  - **Given** Buyer memodifikasi payload HTTP checkout untuk mengirim `price = 1` atau `shipping_cost = 0`,
  - **When** request diproses server,
  - **Then** server mengabaikan harga/ongkir dari client dan selalu menghitung ulang dari database (`products.price`, `products.weight_gram`, dan tabel tarif server).
- **AC-SEC-04 (XSS, SQLi & CSRF):**
  - **Given** input teks pada nama produk, deskripsi, catatan pembeli, atau ulasan mengandung payload `<script>alert(1)</script>` atau `' OR 1=1--`,
  - **When** disimpan dan dirender di halaman web,
  - **Then** tidak terjadi eksekusi script (output ter-escape otomatis) dan tidak terjadi SQL injection (Eloquent parameterized queries), serta seluruh form state-changing web dilindungi token CSRF.

---

## 8. Gerbang 2 — Checklist Final Acceptance Sign-off (Untuk Fase Pasca-Implementasi)

Setelah implementasi selesai oleh tim Engineering, PM (**Iyan**) hanya boleh memberikan status **APPROVED** pada Gerbang 2 apabila seluruh poin berikut terpenuhi:
1. Laporan QA (**Adi**) berstatus `VERDICT: PASS` dengan bukti screenshot desktop & mobile responsif tanpa cacat visual, broken image, atau tombol dummy/placeholder.
2. Laporan Security Audit (**Ikram**) berstatus `VERDICT: PASS` dengan **0 temuan `critical` dan 0 temuan `high`** terbuka.
3. Seluruh Acceptance Criteria (`AC-AUTH` s.d. `AC-SEC`) pada dokumen ini terverifikasi lulus 100% pada aplikasi berjalan.
4. Tidak ada fitur P0 yang tertinggal atau digantikan data statis/mock.
