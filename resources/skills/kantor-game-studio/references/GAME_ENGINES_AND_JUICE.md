# Studio Game Engines, Physics & Juice Patterns (`Lantai 1`)

Panduan wajib bagi **Winda** (`uiux`), **Alif** (`backend`), **Iwar** (`mobile`), dan **Adi** (`qa`) untuk semua proyek bertipe `game` (Web Game 2D/3D maupun Mobile Game) agar hasil akhir terasa seperti rilis indie/studio papan atas (`Supercell`, `itch.io Featured`, `Steam Indie Polish`).

---

## 1. Wajib Engine Game Sejati (DILARANG Platformer `CustomPainter` / `fillRect` Mentah!)

- **2D Web Game:** Wajib menggunakan **Phaser 3** (`Phaser.Game` dengan Arcade/Matter Physics, Scene Manager, Tweens, Particle Emitter, & Scale.FIT).
- **3D Web Game:** Wajib menggunakan **Three.js** (`WebGLRenderer` dengan `ACESFilmicToneMapping`, `HemisphereLight` + `DirectionalLight` shadow, geometri multi-mesh/model, dan delta-time physics).
- **Mobile / Cross-Platform Game (`Flutter`):** Wajib menggunakan **Flutter Flame** (`FlameGame` dengan `HasCollisionDetection`, `CameraComponent`, `SpriteAnimationComponent`, `ParticleSystemComponent`, & `HudMarginComponent`).
- **⛔ LARANGAN KERAS (`VERDICT: FAIL`):**
  - **DILARANG** membangun platformer/action game menggunakan `CustomPainter` mentah atau `ctx.fillRect()` kotak warna-warni polos!
  - **DILARANG** membuat menu `Title Screen`, `World Map`, atau `Shop` berbentuk form tabel/input aplikasi kantor (`SearchBar` + `ListTile` putih polos)!

---

## 2. Standar Kinestetik, Kamera & "Game Juice" Wajib

1. **Camera Lerp & Trauma Screen Shake:**
   - Kamera tidak boleh menempel kaku 1:1 pada koordinat pemain. Gunakan smooth damping/lerp (`camera.startFollow(player, true, 0.12, 0.12)` di Phaser atau `camera.follow(player, maxSpeed: ...)` / `lerp` dengan sedikit *lookahead* ke arah gerak).
   - Gunakan sistem *trauma shake* (`shakeIntensity *= Math.pow(0.04, dt)`) saat ledakan, bos menghantam tanah, atau pemain terkena serangan.
2. **Coyote Time (`100ms`) + Jump Buffering (`120ms`) + Variable Jump:**
   - Simpan `coyoteTimer = 0.10` setiap kali pemain menyentuh tanah, dan kurangi dengan `dt` saat jatuh dari tepi platform — izinkan lompatan selama `coyoteTimer > 0`!
   - Simpan `jumpBufferTimer = 0.12` saat tombol lompat ditekan sedikit sebelum mendarat sehingga karakter langsung melompat begitu menyentuh tanah.
   - Jika tombol lompat dilepas saat kecepatan vertikal masih naik (`vy < 0`), kalikan `vy *= 0.5` agar pemain bisa mengatur lompatan pendek vs tinggi secara responsif.
3. **Hit-Stop (`35–60ms`), Hit-Flash & Object-Pooled VFX:**
   - Saat serangan mengenai musuh/bos, bekukan sementara simulasi aksi selama `35–60ms` (*hit-stop*), beri *white tint flash* `80ms` pada sprite target, semburkan partikel benturan, dan munculkan *floating score/damage text* yang memudar ke atas.
   - Gunakan pool objek tetap untuk peluru, partikel debu/percikan, dan teks angka agar framerate stabil **60fps** tanpa jeda *garbage collection*.

---

## 3. HUD Contrast Plates & Kontrol Ganda (Desktop + Layar Sentuh Mobile)

1. **HUD Contrast Plates (Anti Teks Hilang di Latar Terang):**
   - Jangan pernah menggambar teks putih skor/HP telanjang langsung di atas langit/pemandangan!
   - Setiap elemen HUD (HP Bar, Koin, Skor, Wave/Timer, tombol Pause & Mute) **WAJIB** berada di atas **Contrast Plate** gelap semi-transparan (`background: rgba(15, 23, 42, 0.76)`, border halus `1px solid rgba(255,255,255,0.16)`, radius pil `999px` atau `12px`, dan angka `tabular-nums`).
2. **Kontrol Ganda Responsif (`1440px` Desktop & `390x844` / `844x390` Mobile):**
   - Dukung penuh input keyboard/mouse (`WASD`, `Arrow Keys`, `Space`, `Esc`/`P` untuk Pause, `M` untuk Mute).
   - Sediakan kontrol sentuh on-screen (`D-Pad` / Virtual Joystick kiri + tombol `Jump`/`Attack`/`Dash` kanan berukuran minimal `56×56px` dengan umpan balik tekan jelas) yang otomatis aktif di perangkat sentuh atau viewport sempit tanpa memicu scroll/zoom halaman browser (`touch-action: none; user-select: none;`).

---

## 4. Pipeline Sprite RGBA Bersih & Audio Non-Blocking

1. **Pembersihan Alpha Sprite Wajib:**
   - Seluruh sprite karakter, musuh, bos, proyektil, dan item hasil `image-generator` wajib dibersihkan dari kotak latar putih/abu-abu memakai:
     ```bash
     python3 "$KANTOR_TOOLS_DIR/clean_sprite_alpha.py" --input assets/sprites --inplace
     ```
2. **Audio BGM & SFX Multi-Genre Aman Safari/Mobile:**
   - Bangkitkan file audio nyata memakai:
     ```bash
     python3 "$KANTOR_TOOLS_DIR/generate_game_audio.py" --out assets/audio --genre <arcade|fantasy|scifi|horror|puzzle|racing|cozy>
     ```
   - Picu `AudioContext.resume()` / pemutaran BGM secara *fire-and-forget* saat klik tombol `Mulai Main` pertama kali (jangan pernah `await` BGM sebelum scene selesai dirender).
