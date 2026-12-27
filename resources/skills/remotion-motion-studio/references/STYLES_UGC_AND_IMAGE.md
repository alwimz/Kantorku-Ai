# Blueprint Style Video UGC & Desain Gambar Sosmed (`image_design` / `video_ugc`)

## A. Blueprint Desain Gambar & Carousel Siap Upload (`content_type = image_design`)
Hasil akhir WAJIB disimpan ke **`public/designs/slide-1.png`** s.d. **`public/designs/slide-4.png`** dengan rasio pilihan (`4:5`, `1:1`, atau `9:16`) + pratinjau **`docs/DESIGN_BOARD.html`**:

1. **`img_carousel_tips` (Carousel Edukasi & Tips Microblog 4 Slide)**:
   - *Slide 1*: Cover headline BESAR kontras + badge topik + ilustrasi/foto bersih, tulisan besar terbaca jelas dari thumbnail HP.
   - *Slide 2 & 3*: 1–2 poin inti per slide dengan nomor urut (`01`, `02`), jarak napas lega (*whitespace*), ikon pendukung.
   - *Slide 4*: Kesimpulan + ajakan `"Simpan & Bagikan ke Temanmu!"` (atau info produk asli).
2. **`img_story_cerita` (Media Cerita / Quotes Sinematik)**:
   - Nuansa fotografi/ilustrasi puitis hangat (senja, jendela hujan, meja kopi, jalan malam) dengan tipografi Quotes/Cerita Bahasa Indonesia bersih di area tengah/bawah dengan gradasi gelap lembut agar teks sangat terbaca.
3. **`img_infografis` (Infografis Data, Perbandingan & Checklist)**:
   - Layout kartu terstruktur bersih: tabel perbandingan kiri vs kanan (`Salah ❌` vs `Benar ✅`) atau checklist berurutan bernomor rapi.
4. **`img_poster_produk` (Poster Promo & Katalog Produk Asli)**:
   - **WAJIB pakai foto produk asli** sebagai gambar referensi utama tanpa mengubah kemasan/label/merek sama sekali! Letakkan produk di atas podium estetik + badge harga promo tajam.
5. **`img_editorial` (Editorial Majalah Minimalis)**:
   - Palet cream/ivory (`#FAF7F2`), teks hitam arang, tipografi bergaya serif majalah mewah dengan komposisi minimal berkelas.
6. **`img_kliping_zine` (Kliping Kolase Scrapbook)**:
   - Potongan kertas koran/majalah, selotip washi tape, highlight marker kuning stabilo yang artsy & eye-catching.
7. **`img_komik_meme` (Komik 4 Panel / Kartun Lucu Indonesia)**:
   - Ilustrasi ekspresif situasi sehari-hari netizen Indonesia + teks dialog pendek lucu berbahasa gaul Indonesia yang rapi & tidak terpotong.
8. **`img_sport_statistik` (Kartu Fakta, Taktik & Rekor Olahraga / Sepak Bola)**:
   - Layout poster/carousel olahraga kontras tinggi (hijau stadion `#166534` / obsidian `#0B1528` + aksen emas `#FACC15` & merah `#DC2626`) dengan diagram formasi lapangan, statistik rekor tajam & sorotan momen ikonik.

## B. Blueprint Gaya Tambahan Video UGC (`video_ugc`)
- **`ugc_sport_action`**: Review energik perlengkapan olahraga, sepatu bola/futsal, jersey, raket, atau alat gym dengan sorotan tekstur bahan, tapak *stud/outsole*, & aksi pemakaian nyata.
- **`ugc_impact`**: Hook teks raksasa kuning/merah di 3 detik pertama, cutting cepat.
- **`ugc_editorial`**: Grading hangat ala film, teks serif rapi bersih, tidak norak.
- **`ugc_creator_pop`**: Energi muda penuh stiker pop & subtitle outline tebal.
- **`ugc_mograph_mix`**: Padukan shot memegang produk asli dengan grafik angka/poin manfaat.
- **Semua kampanye produk WAJIB menjaga keaslian kemasan dari `docs/client-attachments/` atau `docs/product-assets/` HANYA sebagai `reference_images` untuk `image-generator` (atau objek di dalam adegan berlatar hidup) — DILARANG menempel foto produk mentah / banner promo marketplace langsung menjadi `scenes[].image_path`!**

## C. Patokan Detail Sinematik Semua Topik & Format (`video_ugc`, `animation_3d`, & `image_design` — Lulus Audit Tari Sejak Awal)
1. **Kecepatan Anchor-then-Parallel + Detail Tekstur Makro (`image-generator`):** Generate `scene-1.png` / `slide-1.png` terlebih dahulu untuk mengunci gaya visual, karakter, pencahayaan 3-titik, & kemasan produk asli, lalu panggil `image-generator` **secara PARALEL dalam 1 giliran** untuk seluruh `scene-2..N.png` / `slide-2..4.png` menggunakan `scene-1` sebagai referensi. Wajib sertakan deskripsi **detail tekstur mikro nyata** sesuai tema (butir embun kaca botol, tekstur krim/gel/kapsul herbal, pori kulit natural Indonesia, serat kain, uap hangat, kedalaman *depth-of-field*, dan anatomi jari tangan utuh 5 jari saat memegang produk) — serta **WAJIB periksa setiap gambar dengan `read_file`** segera setelah digenerate dan ulangi bila ada jari cacat, teks buram, atau kemasan melenceng!
2. **Nol Teks Terpotong & Nol Daur Ulang Gambar:** Beri margin aman minimal `8%` dari tepi kanvas pada seluruh slide `image_design` (`4:5`, `1:1`, `9:16`) dengan kontras teks `>= 4.5:1` dan tipografi display proporsional sesuai style. Pada video, setiap adegan wajib memakai file gambar unik (dilarang mendaur ulang 1 gambar untuk beberapa adegan).
3. **Clean Frame, Lafal Alami & Hemat Kredit ElevenLabs:** Set `"show_scene_label": false`, `"show_cta": false`, `"show_header": false`; hindari penyebutan nominal harga di `voiceover_text` (kecuali diminta Bos Alwi), batasi tanda seru (`!`) maksimal 1–2 kali, dan **jangan ubah `voiceover_text` saat revisi visual** agar cache `docs/.audio-cache/` dipakai ulang otomatis (`0` kredit ElevenLabs terpakai).
