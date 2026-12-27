---
name: kantor-game-studio
description: Standar Studio Game 2D/3D (HTML5 Canvas, Phaser, Three.js, Flutter Flame) untuk Lantai 1: fixed-timestep 60fps, Game Feel/Juice, sprite RGBA bersih via clean_sprite_alpha.py, audio multi-genre via generate_game_audio.py, & audit live canvas via audit_game_fast.mjs.
---

# Kantor Game Studio — Standar Game 2D & 3D Kelas Studio (`Lantai 1`)

Berlaku untuk seluruh proyek Game (`Phaser 3`, `Three.js`, `Flutter Flame`). Hasil akhir wajib terasa seperti **game studio komersial siap rilis**, bukan prototipe kotak polos.

> **WAJIB BACA REFERENSI TEKNIS:** Buka dan ikuti **`references/GAME_ENGINES_AND_JUICE.md`** untuk standar wajib engine game sejati (`Phaser 3` / `Three.js` / `Flutter Flame` — dilarang platformer `CustomPainter`/`fillRect` mentah!), camera lerp, coyote time, jump buffering, hit-stop, dan HUD contrast plates!

## 1. Arsitektur Gameplay & State Machine Penuh
1. **State Machine Jelas:** `BOOT/PRELOAD` → `TITLE` (panggung visual hidup + emblem + tombol `Main` + `Pengaturan`/`Peringkat`) → `STAGE_SELECT` (peta/pilihan arena tematik, bukan daftar form admin!) → `PLAYING` → `PAUSED` → `VICTORY` / `GAME_OVER` (skor, high-score tersimpan di `localStorage`/storage, tombol `Main Lagi` & `Menu`).
2. **Fixed-Timestep Loop & 60fps Stabil:**
   - Pisahkan `update(dt)` (clamp `dt <= 0.05s`) dan `render(alpha)`.
   - Gunakan **object pooling** untuk peluru, partikel, musuh, dan floating text agar bebas GC stutter.
   - Aktifkan fisika, gravitasi, dan deteksi kolisi nyata untuk **pemain, seluruh musuh, proyektil, dan bos**.

## 2. Game Feel ("Juice") Wajib Ada
- **Responsivitas Kontrol:** Input keyboard (WASD / Panah / Spasi / Esc) **dan** kontrol sentuh/mobile on-screen yang nyaman (`>= 52px`), ditambah *coyote time* (`~100ms`) & *jump/input buffering* pada platformer/aksi.
- **Umpan Balik Visual & Kinestetik:**
  - *Screen shake* terukur saat kena hit / ledakan / kombo.
  - *Hit-stop* singkat (`30–60ms`) pada serangan berat/bos.
  - *Particle VFX* (percikan, debu lari, ledakan, kilau koin/power-up) dan *floating damage/score text*.
  - HUD ringkas & kontras tinggi (HP/Nyawa, Skor, Level/Wave, Tombol Pause & Mute) tanpa menutupi area bermain.

## 3. Aset Sprite RGBA Bersih & Audio Multi-Genre Nyata
1. **Sprite & Background Tanpa Kotak Solid:**
   - Generate karakter, musuh, bos, item, dan background memakai `image-generator` (dilarang mengganti karakter/musuh dengan kotak `fillRect`/`drawRect` polos).
   - **WAJIB bersihkan latar kotak sprite** menjadi PNG RGBA transparan + auto-trim memakai:
     ```bash
     python3 "$KANTOR_TOOLS_DIR/clean_sprite_alpha.py" --input assets/sprites --inplace
     ```
2. **Audio BGM & SFX Sesuai Genre Game:**
   - Generate paket audio tematik (BGM + SFX) memakai:
     ```bash
     python3 "$KANTOR_TOOLS_DIR/generate_game_audio.py" --out assets/audio --genre <arcade|fantasy|scifi|horror|puzzle|racing|cozy>
     ```
   - **Anti-Blokir Autoplay Safari/Chrome:** Mulai BGM secara non-blocking pada interaksi klik/tap pertama (`Start`), sertakan tombol `Mute/Unmute` berfungsi penuh, dan dilarang `await audio.playBgm()` sebelum layar selesai dimuat.

## 4. Verifikasi Live Canvas (Audit Anti-Bohong)
- Sebelum menyatakan selesai atau `VERDICT: PASS`, wajib jalankan verifikasi mesin:
  ```bash
  node "$KANTOR_TOOLS_DIR/audit_game_fast.mjs" --workspace .
  ```
- Game lulus hanya jika `<canvas>` merender frame non-blank, **pixel-diff > 0** setelah klik `Start` + simulasi input keyboard/sentuh, tombol Pause/Mute responsif, `0` error aset (404), dan `0` console/page error.
