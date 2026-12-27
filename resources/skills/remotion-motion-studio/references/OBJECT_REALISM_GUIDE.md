# Panduan Keaslian Bentuk Objek, Organ & Anatomi (`OBJECT_REALISM_GUIDE.md`)

Standar ringkas wajib untuk memastikan **setiap benda, kemasan, perabot, organ dalam, rambut, maupun anggota tubuh benar-benar mirip wujud aslinya** di semua format (`animation_3d_code`, `animation_2d_code`, `animation_2d`, `animation_3d`, `video_ugc`, `image_design`).

---

## A. 12 Hukum Universal Keaslian Bentuk, Timing & Anti-Revisi Ronde 1 (Berlaku SEMUA Format, Style & Topik!)

0. **SINKRONISASI OBJEK `100%` DENGAN NASKAH & PEMISAHAN TEGAS `ADEGAN SITUASI HARIAN` VS `ADEGAN ORGAN DALAM` (`Zero Uncanny Dissected Mannequin`):**
   - Setiap kata benda konkret, keluhan fisik, maupun aksi yang diucapkan di `scenes[i].voiceover_segment` dan `scenes[i].title` **WAJIB hadir nyata secara visual di `Adegan i`**!
   - **ATURAN EMAS ADEGAN KELUHAN / KEBIASAAN HARIAN (`Adegan 1 Hook` & `Adegan Tips Harian`):** Saat narasi menggambarkan **situasi/keluhan keseharian manusia** (mis. *"habis makan nasi & es teh manis, mata berat ngantuk, perut kekenyangan, tenggorokan haus"*, *bangun tidur badan loyo*, *duduk kerja leher kaku*), **WAJIB tampilkan TOKOH MANUSIA UTUH BERAMBUT & BERPAKAIAN (`Kantor3D.everydayPerson3D` di 3D / karakter manusia utuh di 2D) di situasi nyata (meja makan/kursi/kamar)** dengan ekspresi & bahasa tubuh luar yang *relatable* (kelopak mata berat mengantuk, perut bulat kekenyangan di balik baju + tangan mengelus perut, tangan menyentuh leher luar yang utuh). **⛔ DILARANG KERAS** menampilkan kepala manekin gundul dengan leher terkelupas faring/trakea atau dada kaca transparan berisi organ dalam pada adegan situasi harian!
   - **ATURAN ADEGAN MEKANISME ILMIAH (`Adegan 2 dst.`):** Organ dalam, pembuluh darah, sel, pankreas, lambung, atau blok penampang jaringan **HANYA ditampilkan pada adegan khusus penjelasan biologis di dalam tubuh** (kamera fokus makro ke organ/pembuluh tanpa menempelkan kepala manekin gundul!).
1. **Pahat Kontur 3D/2D Bervolume Mulus (Bukan Balok/Kapsul/Cetakan Kue Rata):**
   - **3D (`Scene3D.html`):** Gunakan `Kantor3D.loftSlices(slices, opts)`, `Kantor3D.variableTube(points, radii, opts)`, `THREE.LatheGeometry`, serta `Kantor3D.hairStrand` / `Kantor3D.hairBundle` agar tebal dan lebar objek berubah mulus alami. Dilarang merakit subjek utama hanya dari 1–3 `BoxGeometry`/`CylinderGeometry`/`SphereGeometry` kasar.
   - **2D (`Scene2D.html` / `CustomMotionScene.jsx`):** Rakit tiap subjek dari `6–12` `<path>` Bezier berlapis + gradien 3-stop (`highlight`, `midtone`, `shadow`), bukan tumpukan `<rect>`/`<circle>` polos.
2. **Keutuhan Cangkang & Sambungan Rapi (`Zero Gap / Zero Frankenstein`):**
   - Bodi benda utuh (sepatu, kaos kaki, helm, alat, perabot) wajib menyambung mulus tanpa celah bolong di tengah. Tepi manset/pakaian wajib menipis memeluk kulit (`+1%..+1.5%` radius) tanpa patahan kasar.
3. **Rambut, Jenggot, Bulu Mata & Serat Wajib Melengkung & Meruncing (`Zero Pole Hair`):**
   - Dilarang memakai tabung/kapsul tegak `90°` berujung bulat tumpul untuk rambut/bulu. Gunakan `Kantor3D.hairStrand` / `Kantor3D.hairBundle` (`Kantor3D.hairMaterial`): miring alami (`15°–30°`), kurva-S lembut, berakar dari pori folikel cekung, dan meruncing tajam ke ujung (`tipRadius <= 8%`).
4. **Sudut Kamera Serong `3/4` (`|rotation.y| = 0.65..1.15` rad / Isometrik Cutaway):**
   - Jangan menaruh objek memanjang menghadap lurus `0°` (*foreshortened* tumpul), `90°` saling menutupi, atau blok cutaway kulit rata `0°` seperti tembok 2D (miringkan blok cutaway ke isometrik `rotation.y = -0.42`, `rotation.x = 0.22`).
5. **Struktur Dalam di Jendela Cutaway & Konteks Utuh (`Zero Floating Veins`):**
   - Pembuluh darah, saraf, atau saluran dalam wajib berada **di dalam cekungan belahan cutaway** (dilarang menggantung di luar siluet kulit!). Jangan menaruh bola mata mengambang tanpa kelopak+alis, paha buntung menembus sandaran kursi tanpa pinggul, atau cincin `Torus` memotong mesh objek.
6. **Kontras Material Antar-Bagian:**
   - Dua bagian yang bersentuhan (kaos kaki vs kulit, sol vs kulit sepatu, cairan vs botol/pipa, plak vs pembuluh) wajib berbeda warna, kecerahan, dan kekasaran (`roughness`) secara tegas.
7. **Sinkronisasi Timing Presisi Kata (`WordBoundary Sync` — Semua Format Video):**
   - Jalankan preflight `--audio-only` lalu baca detik eksak kata kunci aksi dari `docs/.audio-cache/boundaries-*.json` (`localT = word.start - sceneStart`). Kunci perpindahan kamera, puncak animasi, dan efek suara (`KantorMotion.sfx` / `sfx_events`) tepat pada kata VO-nya (zero meleset & zero SFX ganda), serta jangan menarik kamera pergi sebelum kalimat subjek selesai diucapkan.
8. **Penjangkaran Ruang & Teks Anti-Tabrak / Anti-Terpotong (`World-Space vs Safe Label`):**
   - Elemen pengukur ruang fisik (penggaris kedalaman/ketinggian, penanda level, garis batas, retakan, bayangan) wajib terkunci di koordinat dunia (`#world` / `THREE.Group`) dan disembunyikan saat tidak relevan agar tidak melayang di ruang kosong.
   - Seluruh teks label, angka bar skala, dan koordinat tepi wajib ditempatkan di ruang kosong aman (margin `>= 18px` dari batang/garis/tepi layar, kontras garis penunjuk `>= 4.5:1`), **0% menabrak batang skala, menimpa subjek utama, maupun terpotong buntung di tepi viewport** pada semua level zoom!
9. **Kontur Organik Meruncing, Jalur Fisik Nyata & Konsistensi Warna (`Zero Clipping / Zero Impossible Path`):**
   - Elemen organik/berujung (akar, rambut, pembuluh, ranting, jari, aliran) wajib meruncing halus menyatu ke pangkal (nol garis/tabung berujung tumpul).
   - Lintasan objek bergerak (kendaraan/kapal, bola, aliran cairan, karakter) wajib mematuhi batas fisik lingkungan (tidak menembus daratan/dinding secara tidak masuk akal), nol dua objek saling bertumpuk (*clipping*), dan konsisten dalam pewarnaan/sorotan elemen antar-adegan.
10. **Framing Utuh Anti-Terpotong & Anatomi Karakter Hidup (`Zero Clipped Hero / Zero Stiff Pose`):**
    - Hitung rentang gerak akhir subjek utama yang tumbang/berputar/berpindah agar **100% siluet subjek tetap utuh di dalam frame** (tidak terpotong tepi layar). Karakter memiliki tekukan sendi natural, tangan memegang properti fisik nyata, dan wajah/aksesori menyatu proporsional ke tubuhnya.
11. **Partikel Atmosfer Hidup, Transisi Bersih (`opacity: 0`) & Audio Lengkap (`BGM + Foley`):**
    - Tambahkan partikel atmosfer halus sesuai nuansa style (debu cahaya, kilau, kabut, titik data) agar panggung terasa hidup berdimensi, namun bersihkan total elemen/partikel adegan lama dengan **`opacity: 0` penuh** (tidak tersisa samar membeku).
    - Pastikan `docs/UGC_VIDEO_PLAN.json` selalu menyertakan `"bgm_track"` sesuai mood genre, `"bgm_volume": 0.12`, micro-SFX foley kontekstual, dan intonasi voiceover natural (anti-lebay).

---

## B. Tabel Cepat Komponen Pengenal 7 Keluarga Objek

| Keluarga Objek | Material `Kantor3D` | Bagian Pengenal Wajib (Minimal `6–10` Sub-Bagian) |
| :--- | :--- | :--- |
| **1. Karakter Harian, Tubuh & Sendi** | `everydayPerson3D`, `skinMaterial`, `anatomicalCutCap` | **Adegan keluhan harian:** `Kantor3D.everydayPerson3D({ pose: 'full_sleepy', fullBelly: true, touchThroat: true })` manusia utuh berambut penuh, berpakaian, kelopak mata sayu mengantuk, perut bulat kekenyangan + tangan memegang perut / menyentuh leher luar utuh (**tanpa** bedah organ!). **Adegan sendi lokal:** tungkai/tangan 5 jari beruas + ujung potong `anatomicalCutCap`. |
| **2. Rambut, Kulit & Mata** | `hairMaterial`, `hairStrand`, `hairBundle` | Blok kulit isometrik 3 lapis (epidermis berpori cekung, dermis berkapiler, lemak kuning) + umbi *bulb* & kelenjar sebasea + helai rambut meruncing kurva-S; mata lengkap kornea cembung, iris radial, kelopak atas-bawah, *caruncle*, & bulu mata melengkung. |
| **3. Organ Dalam** | `organTissueMaterial`, `glassLiquidMaterial` | **Hati:** 2 lobus asimetris + ligamen + empedu hijau. **Lambung:** kurva `J` + sfingter + lipatan *rugae* + cairan asam. **Jantung:** kerucut miring + lengkung Aorta 3 cabang + koroner. **Ginjal:** kacang + hilus + piramida medula. **Gigi:** email *cusp* + dentin + pulpa 2 akar + gusi. |
| **4. Alas Kaki & Pakaian** | `leatherMaterial`, `fabricKnitMaterial` | **Sepatu (profil 3/4):** *outsole* berlekuk + *heel block* + *welt* jahitan + *upper* utuh dari tumit ke *toe-box* meruncing + rongga *insole* gelap + *strap*/tali + gesper logam. **Kaos kaki:** bentuk `L` warna kontras dari kulit + rib atas rata + *heel* & *toe* aksen. |
| **5. Obat, Salep & Alat** | `glassLiquidMaterial`, `satinMetal` | **Botol:** kaca amber/bening + cairan *meniscus* + leher + tutup ulir/pipet/spray + label lengkung kontras. **Tube salep:** bulat di mulut → pipih *crimped* di ekor. **Blister:** kubah bening + kapsul 2-warna. **Pisau cukur:** gagang berlekuk + *yoke* + kaset 3–5 bilah miring. |
| **6. Rumah, Pipa & Alat** | `ceramicTileMaterial`, `woodMaterial` | **Wastafel/Pipa:** mangkuk *sink* + pipa U-trap transparan + 3 mur *collar* berulir + air/sumbatan. **Kloset/Kamar mandi:** keramik ber-nat + *floor drain* ber-katup. **Dapur/AC/Helm:** kompor bertungku + wajan cekung tebal; AC ber-kisi filter & sirip; helm ber-*visor* & busa dalam. |
| **7. Hama & Arsitektur** | `loftSlices`, `woodMaterial` | **Serangga:** 3 segmen anatomis (kepala + toraks + abdomen) + 6 kaki 3-ruas + 2 antena melengkung. **Bangunan/Gadget:** mouse ergonomis ber-*scroll wheel* + tangan kulit pejal (jendela cutaway saraf di pergelangan). |
| **8. Olahraga & Sport** | `leatherMaterial`, `fabricKnitMaterial`, `satinMetal` | **Sepak Bola:** bola ber-panel pentagon/heksagon timbul & alur jahitan (bukan bola polos!), lapangan hijau ber-garis kotak penalti/lingkaran tengah putih presisi, gawang bertiang + jaring 3D, sepatu bola ber-*stud/pul* tapak bawah, panah lintasan taktik/efek *Magnus*. **Badminton/Basket/Balap:** *shuttlecock* gabus + 16 bulu kerucut, raket ber-jaring senar tipis, ring basket ber-jaring, motor/mobil balap ber-sayap aerodinamis & ban tapak lebar. |

---

## C. Protokol Mandiri Untuk Objek Baru Apa Pun ("Dan Lain-Lain" — Mesin, Kendaraan, Alat, Makanan, Bangunan, Hewan)
1. **Gunakan Pustaka Master `window.Kantor3D` Dulu Bila Tersedia:** Untuk manusia harian (`everydayPerson3D`), kaki/sendi/lutut/tangan (`legAndFoot3D`, `kneeJoint3D`, `hand3D`), 9 organ dalam (`organModel3D`), pipa/AC/bocor rumah (`homeCutaway3D`), kemasan solusi (`productPackage3D`), & stadion olahraga (`footballPitch`, `soccerBall`, `stylizedPlayer3D`), **wajib pakai fungsi bawaan `Kantor3D`** sebagai fondasi agar proporsi selalu `>= 9.5/10` di model AI mana pun!
2. **Untuk Benda Custom Baru Apa Pun ("Dan Lain-Lain") — 3 Hukum Anti-Jelek:**
   - **a) Dilarang Potongan Buntung / Sepotong (`Zero Half-Chopped Object`):** Jangan pernah memotong setengah telapak kaki, tangan buntung melayang tanpa lengan baju, pipa lurus untuk sendi, atau separuh mobil/sepatu! Selalu tampilkan siluet utuh (`7–12` komponen pengenal memakai `loftSlices` + `variableTube` + `LatheGeometry`).
   - **b) Skala Ganda `Aksi Luar + Lensa Makro Dalam` (`Kantor3D.magnifierCutaway3D`):** Setiap kali naskah membahas **aksi luar yang memicu efek mikro di dalam** (mis. *pijatan menggesek kristal ke tulang rawan*, *oli kotor menggores piston*, *air merembes ke retak beton*, *bakteri mengikis akar gigi*), tampilkan benda utuh di bawah + **Lensa Pembesar Makro `Kantor3D.magnifierCutaway3D` (`radius: 0.56..0.64`) di tengah-atas** supaya detail mikronya besar & terbaca instan!
   - **c) Hero Macro Framing (`camera.z ≈ 5.8–6.8`, Isi `50%–65%` Panggung Tengah):** Dilarang menaruh kamera terlalu jauh (`camera.z > 8.0`) yang menyisakan ruang hitam kosong di separuh atas layar!
3. Jalankan `node "$KANTOR_TOOLS_DIR/preview_scene3d_frames.mjs" --workspace . --plan docs/UGC_VIDEO_PLAN.json` (`~2,5s`) lalu periksa paralel seluruh `docs/qc-frames/scene-preview-1..N.jpg` via `read_file` dan sempurnakan via `edit_file` sebelum render MP4!
