---
name: remotion-motion-studio
description: Skill produksi video Animasi 2D (`animation_2d` & `animation_2d_code`), Animasi 3D (`animation_3d` & `animation_3d_code`), dan Motion Graphics 9:16 berbahasa Indonesia memakai Remotion Studio (`./StudioKit.jsx` + `ThreeScene3D.jsx` + `Scene3D.html` / `Scene2D.html`) + voiceover neural Indonesia, serta produksi Gambar/Carousel Estetik (`image_design`).
---

# Remotion Motion & Visual Design Studio Skill (`Lantai 2`)

> **ATURAN #0:** Catatan Revisi Manual Klien & lampiran referensi di `docs/client-attachments/` mengalahkan semua aturan default! **DILARANG** membaca source code internal di `$KANTOR_TOOLS_DIR` — langsung jalankan CLI-nya dan baca JSON outputnya.

## Baca Hanya Referensi Sesuai Format Proyek (Hemat Konteks & Fokus Tajam!)
1. **Wajib Semua Format Visual:** baca **`references/OBJECT_REALISM_GUIDE.md`** (standar keaslian bentuk objek, organ, rambut, & anatomi).
2. **Pilih 1 sesuai `content_type` aktif** (jangan baca semua sekaligus!):
   - `animation_3d` / `animation_3d_code` → baca **`references/STYLES_3D.md`**
   - `animation_2d` / `animation_2d_code` → baca **`references/STYLES_2D.md`**
   - `image_design` / `video_ugc` → baca **`references/STYLES_UGC_AND_IMAGE.md`**

---

## 1. Alur Mode `animation_2d` (`CustomMotionScene.jsx`) & `animation_3d` (`ThreeScene3D.jsx`)
- Semua animasi wajib deterministik memakai `useCurrentFrame()`, `useVideoConfig()`, `interpolate(..., { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' })`, dan `spring()` (dilarang CSS `@keyframes`/`transition`/`setInterval`, `backdropFilter`, atau `opacity` berdenyut pada teks).
- **`animation_2d`:** Gunakan komponen dari `./StudioKit.jsx` + `<EditorialSubtitle />` dari `./MotionComposition.jsx`. Lebar pil teks SVG minimal `(jumlah_karakter × fontSize × 0.72) + 44px`.
- **`animation_3d`:** Generate `docs/scenes/scene-1.png` dulu sebagai jangkar gaya/karakter, lalu `scene-2.png`..`scene-N.png` paralel via `image-generator` (`6–10` aset `9:16`), kemudian render lewat `ThreeScene3D.jsx` GLSL Depth-Parallax `1080×1920`.

## 2. Alur Mode `animation_3d_code` (`docs/Scene3D.html`) & `animation_2d_code` (`docs/Scene2D.html`)
- Tulis 1 file HTML mandiri (`1080×1920`, zero CDN eksternal, zero `image-generator`, `scenes[i].image_path: ""`) dengan fungsi deterministik **`window.renderAt(t, state)`** (`state = { t, duration, progress, sceneIndex, sceneCount, sceneLocalT, sceneProgress, sceneTitle, sceneKicker, sceneFacts }`).
- **Koreografi Gerakan Studio `window.gsap` + `window.KantorMotion` (Otomatis Disuntikkan Offline Bersama `window.THREE` & `window.Kantor3D`!):**
  - Exporter & previewer otomatis menyuntikkan **GSAP v3 lengkap (`window.gsap`, `DrawSVGPlugin`, `MorphSVGPlugin`, `MotionPathPlugin`, `CustomEase`, `CustomWiggle`, `CustomBounce`)** + helper deterministik **`window.KantorMotion`** (tanpa `<script>` CDN!).
  - **Wajib Deterministik `paused: true` + `scrub`:** Buat 1 timeline per adegan `const tl = KantorMotion.timeline();`, lalu di dalam `update(localT)` panggil **`KantorMotion.scrub(tl, localT)`** (jangan membiarkan tween GSAP berjalan bebas tanpa `paused: true` agar render 4-tab paralel `30fps` 100% presisi!).
  - **Helper 3D, Kamera Sinematik & Partikel VFX (`Scene3D.html`):** `KantorMotion.popIn3D(tl, obj3d, at, { ease: 'back.out(1.55)' })`, `KantorMotion.stagger3D(tl, items3d, at, { stagger: 0.09 })`, `KantorMotion.to3D(tl, obj3d, { x, y, z, scale, rx, ry, rz, duration, ease }, at)`, **`const cam3d = KantorMotion.glideCamera3D(tl, camera, waypoints)`** (otomatis membawa *continuous subtle breathing drift* agar kamera 3D tak pernah diam beku + `cam3d.shake(at, { intensity: 0.14 })` + `cam3d.punchZoom(at, { fovDelta: 5.5 })`), serta **Partikel & VFX 3D Deterministik**: `KantorMotion.createWeatherParticles3D(scene, tl, { preset: 'dust'|'rain'|'snow'|'embers'|'bubbles'|'sparks' })`, `KantorMotion.createBurst3D(scene, tl, at, { origin, color, count: 28 })`, dan `KantorMotion.createShockwave3D(scene, tl, at, { origin, color })`!
  - **Helper 2D, Kamera Dunia 2D After Effects & Partikel VFX (`Scene2D.html` — `window.KantorMotion` + `window.Kantor2D`):**
    - **Kamera Dunia Hidup Tanpa Diam Beku (`KantorMotion.createCamera2D('#world', { svg, viewportWidth: 1080, viewportHeight: 1920 })`):** Rakit 1 dunia vertikal/horizontal besar `<g id="world">` dengan **kontinuitas mulus antar-adegan** (mulai koordinat kamera adegan `i+1` dari akhir adegan `i`, atau gunakan 1 timeline global `KantorMotion.timeline({ global: true })` — **DILARANG jump-cut kaku atau kamera diam 3–4 detik!**). Wajib padukan: **`cam.drift(tl, at, dur, { dx, dy, dZoom, dRot })`** (napas/dolly halus saat momen tenang), `cam.follow(tl, waypoints)` (mengikuti objek jatuh/tumbuh/mengalir), **`cam.dollyZoom(tl, { x, y, zoom, duration, ease }, at)`** (push-in emosi & wide pull-back reveal), **`cam.whipPan(tl, { x, y, zoom, duration: 0.28 }, at)`** (*directional SVG motion blur* + auto `whip_whoosh`), **`cam.punchZoom(tl, at, { amount: 0.085, duration: 0.34 })`** (hentakan impact zoom di puncak aksi/plot twist), dan **`cam.shake(tl, { intensity: 14, duration: 0.55 }, at)`** (getar benturan/badai + auto `earth_rumble`)!
    - **Partikel VFX & Karakter 2D (`window.Kantor2D` — OPSIONAL SESUAI CERITA, DILARANG DIPAKSA SERAGAM!):** `KantorMotion.popIn2D`, `draw2D` (`DrawSVGPlugin`), `morph2D` (`MorphSVGPlugin`), `flowAlongPath2D` (`MotionPathPlugin`), `counter2D`, `Kantor2D.createParticles` (11 preset — **hanya yang sesuai adegan!**), `createShockwave`, `createSpeedLines`, `createLightRays`, `createCartoonFace` (variasikan wajah, pakaian, rambut, & aksesori tiap video!), serta helper opsional `createThoughtBubble`, `createCalendarHud` (**HANYA** bila narasi benar-benar menghitung hari/tahun — **JANGAN** dipasang jika cerita tidak butuh kartu waktu!), `createDepthRuler` (**HANYA** bila cerita benar-benar mengukur kedalaman/ketinggian fisik — **JANGAN** dipasang di video yang tidak butuh penggaris!), dan `createEnergySpark`.
    - **Multi-SFX Presisi Gerakan & Partikel Wajib 100% Sesuai Adegan (`Anti Lebay & Anti Asal Tempel!`):** Panggil `KantorMotion.sfx(tl, localT, ...)` dan partikel (`createParticles`/`createWeatherParticles3D`) **HANYA jika benar-benar sesuai aksi fisik & suasana adegan tersebut** (mis. air hanya saat menyiram/mencebur/cipratan nyata, percikan/gempa hanya saat retak/benturan, jangan menempel partikel atau mengulang SFX yang sama terus-menerus di adegan tenang yang tidak ada hubungannya!). Mixer mendukung hingga **44 micro-SFX presisi milidetik** dari **42 Foley SFX Studio**!
- **HUD Resmi `#ka-official-hud` (Zero Double Text & Mode Kanvas Penuh `hide_top_title`):** Exporter otomatis merender Pill Kicker atas (`top: 126px`), Judul 2-Warna (`top: 184px`), Logo Brand kanan atas, dan Subtitle Karaoke bawah (`bottom: 188px`). Khusus style bercerita kanvas penuh seperti **`2d_cerita_akar`** (atau `"hide_top_title": true` + `"subtitle_style": "karaoke_green"`), kotak judul atas otomatis disembunyikan agar pemandangan langit, pohon, & HUD kalender tidak tertutup, sementara subtitle tampil bersih dengan sorot pil hijau daun `#7bc043`! Untuk 3D, maksimal 1 kapsul keterangan tengah di bawah model (`2–4 kata`, 100% sinkron VO) **wajib panggil `window.Kantor3D.makeScaleLabel(text)`** (dilarang membuat `#hud`, `OrthographicCamera`, atau `makeScalePill` sendiri!). Jaga panggung utama di safe-zone `x: 70px..1010px`, `y: 300px..1360px` (atau full-canvas `0..1920px` saat `hide_top_title: true`).
- **Isi Tiap `scenes[i]` di `UGC_VIDEO_PLAN.json`:** `"title"` (`3–6` kata Bahasa Indonesia sehari-hari natural), `"kicker"` (`2–4` kata berbeda dari title), `"facts"` (maks 2 chip `<= 34` karakter sesuai VO), `"voiceover_segment"`, `"sfx_cue"` kontekstual + opsional `"sfx_events": [{"at_word": "retak", "sfx": "rock_crack"}]` dari **42 Foley SFX Studio** (`soft_pop`, `pop_alert`, `scan_tech`, `electric_zap`, `heartbeat`, `water`, `spray_mist`, `fabric_pillow`, `brush_scrub`, `metallic_click`, `camera_shutter`, `glass_ding`, `chime_sparkle`, `page_turn`, `deep_impact`, `creak_knock`, `eerie_wind`, `whip_whoosh`, `rock_crack`, `heavy_thud`, `thunder_storm`, `earth_rumble`, `wood_grow`, `cartoon_boing`, `stone_bounce`, `counter_tick`, **`rain_gentle`**, **`wind_gust`**, **`fire_crackle`**, **`glass_shatter`**, **`bubble_pop`**, **`coin_clink`**, **`clock_tick`**, **`crowd_cheer`**, **`whistle_blow`**, **`keyboard_type`**, **`door_slam`**, **`riser_tension`**, **`success_fanfare`**; `footsteps` hanya untuk langkah jalan nyata & `sizzle_heat` hanya untuk api/menggoreng nyata).
- **Ukuran Kode Ringkas (`750–1.350 Baris`), `edit_file`-Only, & Maksimal `1x` Preview Cepat (`~2,5s`):**
  - Bangun `docs/Scene3D.html` / `docs/Scene2D.html` secara modular & DRY (`~100–160 baris` per adegan) memanfaatkan helper `window.Kantor3D.*` — jangan menulis file membengkak `> 1.800` baris!
  - **DILARANG KERAS** menimpa ulang seluruh file ribuan baris memakai `write_file(Overwrite: true)` setelah file dibuat; wajib gunakan **`edit_file` (`Edits: [...]`)** hanya pada fungsi adegan yang diubah!
  ```bash
  node "$KANTOR_TOOLS_DIR/preview_scene3d_frames.mjs" --workspace . --plan docs/UGC_VIDEO_PLAN.json
  ```
  Jalankan preview **maksimal 1 kali**, baca semua `docs/qc-frames/scene-preview-1..N.jpg` paralel dalam 1 giliran `read_file`, rapikan sekaligus dalam 1 panggilan `edit_file`, lalu langsung render MP4 final 1x!

## 3. Preflight Audio, Hemat Kredit ElevenLabs & Verifikasi QC
1. **WAJIB Preflight Durasi & Kunci Timestamp Kata (`docs/.audio-cache/boundaries-*.json`) SEBELUM Menulis `Scene2D.html`/`Scene3D.html`:**
   ```bash
   node "$KANTOR_TOOLS_DIR/remotion-studio/render_remotion.mjs" --workspace . --plan docs/UGC_VIDEO_PLAN.json --audio-only
   ```
   Setelah `--audio-only` selesai, **baca `docs/.audio-cache/boundaries-*.json`** untuk mengambil `localT = word.start - sceneStart` kata kunci aksi (seperti *"meretakkan"*, *"tumbang"*, *"sementara"*, *"sungai"*) agar `cam.whipPan`, `cam.shake`, perubahan animasi, & `KantorMotion.sfx` terkunci 100% akurat ke suara (langsung lulus audit Tari di Ronde 1 tanpa revisi timing!). Pastikan juga `"bgm_track"` sesuai mood (mis. `"bgm_story_piano.wav"` untuk cerita/parabel/psikologi/drama) & `"bgm_volume": 0.12` terisi di `UGC_VIDEO_PLAN.json`.
2. **Hemat Kredit ElevenLabs Saat Revisi Visual:** Jangan ubah `voiceover_text` / `voiceover_segment` dan jangan pakai `--regenerate-voice` bila revisi hanya memperbaiki visual, agar suara di `docs/.audio-cache/` dipakai ulang (`0` kredit terpakai). Tetap **wajib render ulang MP4** setelah edit visual:
   ```bash
   node "$KANTOR_TOOLS_DIR/remotion-studio/render_remotion.mjs" --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4
   "$KANTOR_TOOLS_DIR/venv/bin/python" "$KANTOR_TOOLS_DIR/verify_video_qc.py" --workspace . --video public/videos/ugc-final.mp4
   ```

## 4. Alur Mode Gambar (`image_design` — Tanpa Video)
- Baca `references/STYLES_UGC_AND_IMAGE.md`, susun `docs/UGC_SCRIPT.md` + `docs/DESIGN_PLAN.json`, generate `public/designs/slide-1.png` sebagai jangkar lalu `slide-2..4.png` paralel sesuai rasio (`4:5`/`1:1`/`9:16`), dan buat `docs/DESIGN_BOARD.html` + `docs/UGC_PRODUCTION_PACK.md`.
