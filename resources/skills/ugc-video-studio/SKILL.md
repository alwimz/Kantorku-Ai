---
name: ugc-video-studio
description: Skill produksi video UGC vertikal 9:16 Bahasa Indonesia bermodal AI Visual (`image-generator` subagent) + voiceover ekspresif ElevenLabs `eleven_v3` / fallback prosodi `edge-tts` + motion compositor, menghasilkan `public/videos/ugc-final.mp4` dengan animasi halus, audio broadcast `-16 LUFS`, dan subtitle karaoke stabil.
---

# UGC Video Studio Skill (`AI Visual & Motion Studio`)

Gunakan skill ini saat bertugas di **Lantai 2 (Studio Video UGC)** pada mode **`ai_motion_studio`** untuk menghasilkan video **Full HD 9:16 (1080×1920, -crf 18) siap tayang (`public/videos/ugc-final.mp4`)** lengkap dengan gambar konsisten 4 adegan berbeda, animasi kamera halus (*Ken Burns + xfade*), subtitle dinamis karaoke, dan suara voiceover Bahasa Indonesia ekspresif (`eleven_v3` atau fallback prosodi `id-ID-GadisNeural` / `id-ID-ArdiNeural`).

## Alur Kerja Wajib (4 Langkah Cepat)

### 1. Kunci & Pakai Aset Produk Asli 100% Identik (`docs/client-attachments/` / `docs/product-assets/`)
- **ATURAN MUTLAK KEASLIAN PRODUK & ANTI-FOTO-MENTAH:**
  1. Periksa dulu foto produk asli di **`docs/client-attachments/`** atau **`docs/product-assets/`**. Bila belum ada, cari **foto fisik produk BERSIH** (tanpa teks promo marketplace seperti ✓/badge diskon/kolase) memakai `"$KANTOR_TOOLS_DIR/venv/bin/python" "$KANTOR_TOOLS_DIR/fetch_product_assets.py" --workspace . --query "<nama produk terbaru>" --max 3`, lalu verifikasi visual lewat `read_file` (hapus/abaikan file yang berupa banner iklan).
  2. **⛔ DILARANG KERAS MENEMPEL FOTO PRODUK MENTAH LANGSUNG KE VIDEO:** Jangan pernah mengisi `scenes[i].image_path` dengan `docs/product-assets/...` atau `docs/client-attachments/...` langsung! Foto produk asli HANYA berfungsi sebagai **referensi input (`reference_images`)**.
  3. **⚡ POLA CEPAT ANCHOR-THEN-PARALLEL `image-generator`:** Generate **`docs/scenes/scene-1.png`** terlebih dahulu dengan menyertakan foto produk asli sebagai referensi utama untuk mengunci wajah kreator, pencahayaan, & keaslian kemasan produk (**100% identik bentuk botol, warna, logo, tipografi label, & tutupnya**). Begitu `scene-1.png` jadi, panggil `image-generator` untuk **`docs/scenes/scene-2.png` s.d. `scene-4.png` / `scene-6.png` secara PARALEL sekaligus dalam 1 giliran** menggunakan foto produk asli + `scene-1.png` sebagai referensi agar produksi 3x lebih cepat dan tetap 100% konsisten!
  4. **⛔ DILARANG MENDUPLIKAT / MENGGUNAKAN ULANG `scene-*.png` KARENA KUOTA:** Tiap adegan (`scene-1`..`scene-N`) WAJIB punya gambar uniknya sendiri! Bila `image-generator` gagal `RESOURCE_EXHAUSTED (429)` bahkan pada 1 adegan (misal adegan 3/4/5), **SEGERA HENTIKAN & laporkan `RESOURCE_EXHAUSTED` TANPA mendaur ulang `scene-1/2/6`** supaya sistem otomatis memindahkan proyek ke Akun Pro lain yang kuotanya masih penuh!
- Simpan SEMUA adegan hasil `image-generator` ke `<workspace>/docs/scenes/scene-1.png` ... `scene-4.png` (atau `scene-6.png`).

### 2. Tulis Rencana Produksi (`docs/UGC_VIDEO_PLAN.json`) — Bersih, Minimalis & Siap Tayang
Tulis file JSON valid di `<workspace>/docs/UGC_VIDEO_PLAN.json`:
```json
{
  "product_title": "",
  "hook_badge": "",
  "price_tag": "",
  "cta_text": "",
  "show_scene_label": false,
  "show_cta": false,
  "voice": "id-ID-GadisNeural",
  "duration": 15,
  "authentic_product_images": ["docs/client-attachments/foto-produk-asli.jpg"],
  "show_product_thumb": false,
  "voiceover_text": "Naskah suara Bahasa Indonesia mengalir alami (~2.1 kata/detik sesuai durasi 5s-180s) dengan titik, koma, tanda tanya (?), elipsis (...), dan maksimal 1-2 tanda seru (!) di klimaks.",
  "scenes": [
    {"image_path": "docs/scenes/scene-1.png", "caption": "", "motion": "zoom_in", "emotion_cue": "", "sfx_cue": "soft_pop", "voiceover_segment": "Bagian pembuka yang memancing rasa ingin tahu secara santai."},
    {"image_path": "docs/scenes/scene-2.png", "caption": "", "motion": "pan_left", "emotion_cue": "", "sfx_events": [{"at_word": "semprot", "sfx": "spray_mist"}], "voiceover_segment": "Bagian penjelasan utama dengan transisi halus."},
    {"image_path": "docs/scenes/scene-3.png", "caption": "", "motion": "zoom_out", "emotion_cue": "", "sfx_cue": "chime_sparkle", "voiceover_segment": "Bagian puncak fakta atau manfaat utama yang disampaikan wajar."},
    {"image_path": "docs/scenes/scene-4.png", "caption": "", "motion": "zoom_in", "emotion_cue": "[warmly]", "sfx_cue": "soft_pop", "voiceover_segment": "Penutup hangat yang mengajak cek tautan tanpa nada teriak."}
  ]
}
```
- **STANDAR UNIVERSAL LOLOS RONDE 1 (`>= 9/10` SEKALI JADI — HEMAT WAKTU & TOKEN!):**
  - Patuhi **12 Hukum Universal di `../remotion-motion-studio/references/OBJECT_REALISM_GUIDE.md`**: subjek utama 100% utuh di frame (anti terpotong tepi layar), pose & 5 jari anatomis memegang properti fisik nyata, kemasan 100% identik produk asli, **naskah natural + lengkap (durasi boleh mengalir lebih panjang hingga `+50%` dari pilihan minimal agar alur cerita tidak terburu-buru & informasi utuh!)**, **intonasi suara natural anti-lebay** (`emotion_cue` default `""`, dilarang `[excited]`/`[amazed]` berlebihan!), serta sertakan `sfx_cue` / `sfx_events` dari **42 Foley SFX Studio** dan `"bgm_track"` sesuai mood agar video langsung memikat & lulus audit Tari di percobaan pertama!
- **⛔ LARANGAN MENYEBUT NOMINAL HARGA DI NASKAH:** **DILARANG KERAS** menyebut nominal angka harga/uang di dalam `voiceover_text` maupun `UGC_SCRIPT.md` (`Rp...`, `ratusan ribu`, `puluhan ribu`, `350 ribuan`, `39 ribuan`, `harga segini`), agar penonton tidak langsung kabur/drop-off saat tahu harganya di awal! Cukup arahkan penonton mengecek promo/voucher langsung di keranjang atau tautan profil (kecuali Bos Alwi eksplisit meminta menyebut harga promo tertentu).
- **ATURAN BERSIH & READY-TO-POST**: Set `"show_scene_label": false`, `"show_cta": false`, `"hook_badge": ""`, `"product_title": ""`, `"cta_text": ""`, dan `"show_product_thumb": false` secara default! **DILARANG** memunculkan keterangan scene (`03 • ...`, `ADEGAN`) maupun banner CTA bawah di dalam video — bagian bawah frame KHUSUS subtitle sinkron `WordBoundary` (`~28px` editorial rapi) kecuali Bos Alwi eksplisit memintanya di prompt/revisi.
- **BAHASA INDONESIA SEHARI-HARI NATURAL & KOMPOSISI `80% INFORMASI + TIPS` : `20% PRODUK`:** Seluruh teks, judul (`content_title`), naskah, dan keterangan **WAJIB memakai Bahasa Indonesia percakapan sehari-hari yang wajar & sesuai budaya lokal Indonesia** (dilarang kata terjemahan Barat/jurnal kaku seperti *"cukur licin"*, *"kulit leher"* untuk jenggot yang seharusnya *dagu/rahang*, *"sekeras kawat tembaga"*, *"retraksi elastis"*), saling menyambung mulus dari awal sampai akhir sesuai durasi (`5s–180s`).
- **DILARANG** memakai julukan generik warna kemasan seperti *"jar ungu"*, *"botol biru"*, *"si pink"*, atau spam *"STOP SKIP!"*. Selalu sebutkan **nama produk/merek aslinya** secara alami!
- Pilihan suara neural gratis: `"id-ID-GadisNeural"` (wanita natural TikTok/Shopee) atau `"id-ID-ArdiNeural"` (pria ramah/fakta/horor).

### 3. Preflight `--audio-only` (Opsional), Hemat Kredit ElevenLabs, & Wajib Render Ulang MP4 Saat Revisi
- **ATURAN HEMAT KREDIT ELEVENLABS (`docs/.audio-cache/`):** Jika ada revisi pada gambar/visual/framing dan **BUKAN revisi voiceover atau naskah**, **DILARANG mengubah `voiceover_text` / `voiceover_segment` dan DILARANG memakai `--regenerate-voice`**! Skrip otomatis memakai ulang suara & timestamp ElevenLabs yang sudah tersimpan di `docs/.audio-cache/` (`0` kredit terpakai!). Hanya gunakan `--regenerate-voice` bila suara memang salah atau diminta direvisi.
- **SAAT REVISI, Anda tetap WAJIB ME-RENDER ULANG (`overwrite`) file `public/videos/ugc-final.mp4`** setelah memperbaiki visual agar perubahan masuk ke video final:
```bash
"$KANTOR_TOOLS_DIR/venv/bin/python" "$KANTOR_TOOLS_DIR/render_ugc_video.py" --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4
"$KANTOR_TOOLS_DIR/venv/bin/python" "$KANTOR_TOOLS_DIR/verify_video_qc.py" --workspace . --video public/videos/ugc-final.mp4
```
Skrip otomatis mensintesis audio ElevenLabs / neural `edge-tts`, mencampur ambience halus, menambahkan *Ken Burns* motion + transisi *xfade*, serta merender subtitle Bahasa Indonesia sinkron kata demi kata langsung ke `public/videos/ugc-final.mp4`. **DILARANG** membuang token membaca source code internal di `$KANTOR_TOOLS_DIR`.

### 4. Buat Storyboard & Verifikasi Berkas
- Tetap hasilkan `docs/UGC_STORYBOARD.html` dan `docs/UGC_PRODUCTION_PACK.md` (100% Bahasa Indonesia).
- Verifikasi ukuran file `public/videos/ugc-final.mp4` (`> 50 KB`) sebelum menyerahkan ke **Tari** (`ugc_reviewer`).
