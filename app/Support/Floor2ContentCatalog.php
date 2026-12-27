<?php

namespace App\Support;

class Floor2ContentCatalog
{
    /**
     * @return array<string, string>
     */
    public static function contentTypes(): array
    {
        return [
            'video_ugc' => 'Video Studio Produk / Kreator (9:16 MP4)',
            'animation_kit' => 'Animation Kit Studio (22 Style Berlabel • 3D Chibi / 2.5D / Clay / Minecraft / Komik)',
            'animation_3d' => 'Video Animasi 3D (Remotion + AI Studio)',
            'animation_3d_code' => 'Video Animasi 3D Three.js Kode (Multi-Adegan • Tanpa Kuota Gambar)',
            'animation_2d' => 'Video Animasi 2D / Motion Graphic (Remotion)',
            'animation_2d_code' => 'Video Animasi 2D HTML/SVG Kode (Multi-Adegan • Tanpa Kuota Gambar)',
            'youtube_long_doc' => 'Video Dokumenter Panjang YouTube 16:9 (≥ 8 Menit • Arsip Asli + 2.5D)',
            'short_doc_vertical' => 'Video Dokumenter Shorts / Reels / TikTok 9:16 (1–2 Menit • Tanpa Host & Teks Bawah)',
            'image_design' => 'Gambar / Desain Sosmed & Carousel (Siap Upload)',
        ];
    }

    public static function shortContentLabel(string $contentType): string
    {
        return match ($contentType) {
            'animation_kit' => 'Animation Kit (22 Style)',
            'animation_3d' => 'Animasi 3D',
            'animation_3d_code' => 'Animasi 3D Three.js',
            'animation_2d' => 'Animasi 2D',
            'animation_2d_code' => 'Animasi 2D HTML/SVG',
            'youtube_long_doc' => 'Dokumenter YouTube 16:9',
            'short_doc_vertical' => 'Dokumenter Shorts/Reels 9:16',
            'image_design' => 'Gambar & Carousel',
            default => 'Video Studio & Produk',
        };
    }

    /**
     * Exact metadata map for all 22 official Ratware Animation Kit styles (with easy-to-track AK-01..AK-22 badges).
     *
     * @return array<string, array{code: string, tag: string, folder: string, name: string, voice: string, visual: string, best_for: string, concepts: array<int, string>}>
     */
    public static function animationKitStyleMap(): array
    {
        return [
            'ak_style_3d' => [
                'code' => 'AK-01',
                'tag' => '3D Chibi',
                'folder' => 'style-3d',
                'name' => 'Calm 3D Chibi',
                'voice' => 'Sulafat',
                'visual' => 'Karakter chibi 3D matte-pastel tenang dengan set diorama hangat',
                'best_for' => 'Psikologi ringan, sains sehari-hari, review/spesifikasi produk, fakta hewan, storytelling hangat',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_2_5d' => [
                'code' => 'AK-02',
                'tag' => '2.5D Toon',
                'folder' => 'style-2.5d',
                'name' => '2.5D World',
                'voice' => 'Fola',
                'visual' => 'Dunia 3D toon bergaris outline dengan karakter stickman kartun 2D',
                'best_for' => 'Cerita sejarah, fakta unik lucu/motivasi, arsitektur, bedah bangunan, lokasi nyata',
                'concepts' => ['fakta-unik', 'bedah-bangunan', 'produk'],
            ],
            'ak_style_claymation' => [
                'code' => 'AK-03',
                'tag' => '3D Clay',
                'folder' => 'style-claymation',
                'name' => 'Claymation Diorama',
                'voice' => 'Sulafat',
                'visual' => 'Diorama miniatur plastisin 3D matte bersidik jari dengan efek Macro Tilt-Shift & gerak stop-motion',
                'best_for' => 'Cerita karakter, fakta hewan, sejarah ringan, eksperimen, petualangan hangat',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_minecraft' => [
                'code' => 'AK-04',
                'tag' => '3D Blok',
                'folder' => 'style-minecraft',
                'name' => '3D Pixel Block World',
                'voice' => 'Puck',
                'visual' => 'Dunia blok piksel 3D 16×16 lintas bioma ala Minecraft dengan karakter eksplorer',
                'best_for' => 'Survival, sains/eksperimen, arsitektur unik, lore, eksplorasi fakta dunia',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_roblox' => [
                'code' => 'AK-05',
                'tag' => '3D Avatar',
                'folder' => 'style-roblox',
                'name' => 'Roblox Modern World',
                'voice' => 'Puck',
                'visual' => 'Dunia 3D Roblox modern dengan avatar full-body bergerak ceria',
                'best_for' => 'Cerita seru/komedi, skenario what-if, trivia Gen-Z, eksperimen sosial, fisika populer',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_ps1' => [
                'code' => 'AK-06',
                'tag' => '3D Retro',
                'folder' => 'style-ps1',
                'name' => 'Retro PS1 Low-Poly Night',
                'voice' => 'Charon',
                'visual' => 'Dunia 3D low-poly nostalgia PS1 malam hari dengan scanline CRT',
                'best_for' => 'Nostalgia 90-an/2000-an, cerita malam, misteri/urban legend, budaya pop, kisah kota',
                'concepts' => ['fakta-unik'],
            ],
            'ak_style_popup' => [
                'code' => 'AK-07',
                'tag' => '3D Buku',
                'folder' => 'style-popup',
                'name' => '3D Pop-Up Storybook',
                'voice' => 'Sulafat',
                'visual' => 'Buku dongeng hardcover 3D terbuka dengan diorama karton pop-up',
                'best_for' => 'Sejarah dunia, dongeng, arsitektur ikonik, biografi tokoh, penjelasan bertahap',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_lightbox' => [
                'code' => 'AK-08',
                'tag' => '3D Kertas',
                'folder' => 'style-lightbox',
                'name' => 'Paper-Cut Lightbox',
                'voice' => 'Aoede',
                'visual' => 'Diorama potongan kertas berlapis backlit hangat dengan bingkai unik',
                'best_for' => 'Dongeng, refleksi malam, biologi/alam, kisah menyentuh & motivasi tenang',
                'concepts' => ['fakta-unik'],
            ],
            'ak_style_voxel' => [
                'code' => 'AK-09',
                'tag' => 'Isometrik',
                'folder' => 'style-voxel',
                'name' => 'Isometric Voxel Diorama',
                'voice' => 'Fola',
                'visual' => 'Diorama isometrik 2D SVG blok voxel cerah-matte dengan cutaway',
                'best_for' => 'Ekonomi kota, geografi, bedah bangunan, simulasi sistem, trivia modern',
                'concepts' => ['fakta-unik', 'bedah-bangunan', 'produk'],
            ],
            'ak_style_blueprint' => [
                'code' => 'AK-10',
                'tag' => 'Teknis',
                'folder' => 'style-blueprint',
                'name' => 'Technical Blueprint',
                'voice' => 'Fola',
                'visual' => 'Cetak biru arsitek 1-kanvas seamless dengan bongkar isometrik 30°',
                'best_for' => 'Cara kerja mesin, bedah bangunan, teknologi, spesifikasi produk teknis, edukasi teknik',
                'concepts' => ['fakta-unik', 'bedah-bangunan', 'produk'],
            ],
            'ak_style_comic' => [
                'code' => 'AK-11',
                'tag' => 'Komik',
                'folder' => 'style-comic',
                'name' => 'Pop-Art Comic',
                'voice' => 'Puck',
                'visual' => 'Panel komik 2D bertinta tebal dengan halftone Ben-Day dan speedlines',
                'best_for' => 'Aksi, perbandingan dramatis, biografi tokoh, fakta mengejutkan, promosi enerjik',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_manga' => [
                'code' => 'AK-12',
                'tag' => 'Manga',
                'folder' => 'style-manga',
                'name' => 'Motion Manga Multi-Panel',
                'voice' => 'Fenrir',
                'visual' => 'Halaman manga 2D SVG multi-panel hitam-putih dengan screentone',
                'best_for' => 'Psikologi gelap, plot twist sejarah, biografi dramatis, duel legendaris, motivasi tajam',
                'concepts' => ['fakta-unik'],
            ],
            'ak_style_noir' => [
                'code' => 'AK-13',
                'tag' => 'Misteri',
                'folder' => 'style-noir',
                'name' => 'Noir Detective Board',
                'voice' => 'Charon',
                'visual' => 'Papan bukti detektif 1-kanvas film noir dengan polaroid dan benang merah',
                'best_for' => 'Misteri, investigasi, sejarah gelap, kriminalitas, konspirasi fakta',
                'concepts' => ['fakta-unik'],
            ],
            'ak_style_pixel' => [
                'code' => 'AK-14',
                'tag' => 'Game 2D',
                'folder' => 'style-pixel',
                'name' => '16-Bit Pixel RPG',
                'voice' => 'Puck',
                'visual' => 'Animasi pixel-art 16-bit multi-bioma dengan HUD RPG dan dialog retro',
                'best_for' => 'Game lore, teknologi retro, fakta seru, budaya pop, komedi',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_retro_os' => [
                'code' => 'AK-15',
                'tag' => 'Komputer 90an',
                'folder' => 'style-retro-os',
                'name' => 'Retro OS Classic',
                'voice' => 'Fola',
                'visual' => 'Antarmuka desktop OS klasik 90-an dengan terminal DOS dan BSOD',
                'best_for' => 'Sejarah komputer, internet, software, studi kasus digital, gadget/tech',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_kinetic' => [
                'code' => 'AK-16',
                'tag' => 'Tipografi',
                'folder' => 'style-kinetic',
                'name' => 'Kinetic Editorial',
                'voice' => 'Kore',
                'visual' => 'Tipografi kinetik kontras tinggi Swiss/Vox dengan grafik data ritmis',
                'best_for' => 'Opini tajam, statistik, bisnis, hook cepat, spesifikasi angka produk, manifesto',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_whiteboard' => [
                'code' => 'AK-17',
                'tag' => 'Papan Tulis',
                'folder' => 'style-whiteboard',
                'name' => 'Whiteboard Explainer',
                'voice' => 'Fola',
                'visual' => 'Sketsa spidol 1-kanvas di papan putih dengan stroke-draw progresif',
                'best_for' => 'Bisnis, produktivitas, kerangka berpikir, tutorial ringkas, penjelasan produk',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_chalkboard' => [
                'code' => 'AK-18',
                'tag' => 'Papan Kapur',
                'folder' => 'style-chalkboard',
                'name' => 'Classroom Chalkboard',
                'voice' => 'Fola',
                'visual' => 'Papan kapur hijau 1-kanvas kontinu dengan diagram dan rumus kapur',
                'best_for' => 'Edukasi, fisika/matematika, konsep kuliah, sejarah ilmu',
                'concepts' => ['fakta-unik'],
            ],
            'ak_style_paperclip' => [
                'code' => 'AK-19',
                'tag' => 'Kolase',
                'folder' => 'style-paperclip',
                'name' => 'Paper-Clip Collage',
                'voice' => 'Fola',
                'visual' => 'Kolase guntingan kertas 2D dengan klip kertas dan washi tape',
                'best_for' => 'Explainer, mekanisme sains, bedah bangunan, edukasi, daftar fakta visual',
                'concepts' => ['fakta-unik', 'bedah-bangunan', 'produk'],
            ],
            'ak_style_cloud' => [
                'code' => 'AK-20',
                'tag' => 'Soft Pastel',
                'folder' => 'style-cloud',
                'name' => 'Airbrush Cloud',
                'voice' => 'Aoede',
                'visual' => 'Karakter awan airbrush tembus cahaya + line-art monoline putih di atas gradasi pastel',
                'best_for' => 'Self-care, cerita harian hangat, kesehatan mental, refleksi ringan, kebiasaan baik',
                'concepts' => ['fakta-unik', 'produk'],
            ],
            'ak_style_brush' => [
                'code' => 'AK-21',
                'tag' => 'Lukis Tinta',
                'folder' => 'style-brush',
                'name' => 'Chinese Brush (Xieyi)',
                'voice' => 'Aoede',
                'visual' => 'Lukisan tinta sapuan kuas di atas kertas Xuan bertekstur',
                'best_for' => 'Filosofi, budaya, wuxia, narasi puitis, motivasi elegan',
                'concepts' => ['fakta-unik'],
            ],
            'ak_style_ukiyoe' => [
                'code' => 'AK-22',
                'tag' => 'Seni Jepang',
                'folder' => 'style-ukiyoe',
                'name' => 'Ukiyo-e Woodblock',
                'voice' => 'Aoede',
                'visual' => 'Cetak balok kayu Jepang ukiyo-e di atas kertas washi',
                'best_for' => 'Budaya Jepang, sejarah Asia, mitologi, cerita rakyat',
                'concepts' => ['fakta-unik'],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function geminiTtsVoices(): array
    {
        return [
            'auto' => 'Auto Sesuai Style / Gender (Rekomendasi)',
            'Sulafat' => 'Sulafat (Cewek · Hangat, Tenang & Storytelling)',
            'Fola' => 'Fola (Cewek · Natural, Tegas & Jelas Dokumenter)',
            'Kore' => 'Kore (Cewek · Cerah, Energik & Promo Produk)',
            'Aoede' => 'Aoede (Cewek · Lembut, Santai & Reflektif)',
            'Leda' => 'Leda (Cewek · Muda, Ramah & Santai)',
            'Puck' => 'Puck (Cowok · Ceria, Komedi & Ekspresif)',
            'Charon' => 'Charon (Cowok · Berat, Dalam & Misteri/Dokumenter)',
            'Fenrir' => 'Fenrir (Cowok · Kuat, Tegas & Motivasi)',
            'Orus' => 'Orus (Cowok · Stabil, Informatif & Teknis)',
            'Zephyr' => 'Zephyr (Netral · Cerah & Ringan)',
        ];
    }

    /**
     * Normalize optional multi-role story characters (`main`, `antagonist`, `supporting`).
     *
     * @return array<int, array{role: string, name: string, note: string}>
     */
    public static function normalizeStoryCharacters(mixed $input): array
    {
        if (!is_array($input)) {
            return [];
        }

        $out = [];
        foreach ($input as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $role = trim((string) ($row['role'] ?? 'main'));
            if (!in_array($role, ['main', 'antagonist', 'supporting'], true)) {
                $role = 'main';
            }
            $note = trim((string) ($row['note'] ?? ''));
            $out[] = [
                'role' => $role,
                'name' => mb_substr($name, 0, 60),
                'note' => mb_substr($note, 0, 120),
            ];
            if (count($out) >= 15) {
                break;
            }
        }

        return $out;
    }

    /**
     * Format optional story characters into a strict instruction block for Floor 2 agents.
     *
     * @param  array<int, array{role: string, name: string, note: string}>  $characters
     */
    public static function formatStoryCharactersPrompt(array $characters): string
    {
        $clean = self::normalizeStoryCharacters($characters);
        if ($clean === []) {
            return '';
        }

        $roleLabels = [
            'main' => 'Karakter Utama (Protagonis)',
            'antagonist' => 'Karakter Antagonis (Lawan/Penghalang)',
            'supporting' => 'Karakter Pendukung',
        ];
        $grouped = ['main' => [], 'antagonist' => [], 'supporting' => []];
        foreach ($clean as $ch) {
            $entry = $ch['name'] . ($ch['note'] !== '' ? " ({$ch['note']})" : '');
            $grouped[$ch['role']][] = $entry;
        }

        $lines = ['## DAFTAR KARAKTER WAJIB DARI BOS (GUNAKAN OTOMATIS DI NASKAH & VISUAL!)'];
        foreach ($roleLabels as $rKey => $rLabel) {
            if ($grouped[$rKey] !== []) {
                $lines[] = "- **{$rLabel}:** " . implode(', ', $grouped[$rKey]);
            }
        }
        $lines[] = '- **ATURAN KETAT:** Naskah, voice-over, konflik/interaksi, serta desain/akting karakter di layar **WAJIB** menggunakan nama & peran karakter di atas secara konsisten (jangan mengganti nama tokohnya dengan nama acak lain!).';

        return implode("\n", $lines) . "\n";
    }

    /**
     * Curated styles grouped by content type (researched for ID creators, studio promo, 2D/3D Remotion, & carousel designs).
     *
     * @return array<string, array<string, array{label: string, guide: string}>>
     */
    public static function stylesByType(): array
    {
        return [
            'video_ugc' => [
                'auto' => [
                    'label' => 'Auto Riset Raka (Style Paling Winning)',
                    'guide' => 'Raka meneliti niche/produk dulu dan memilih gaya visual Studio paling tinggi konversinya.',
                ],
                'ugc_review' => [
                    'label' => 'Review Jujur & Racun Affiliate (Natural)',
                    'guide' => 'Kreator natural memegang produk asli di kamar/rumah pencahayaan hangat, jujur & persuasif.',
                ],
                'problem_solution' => [
                    'label' => 'Masalah → Solusi & Demo Nyata',
                    'guide' => 'Buka dengan pain-point audiens 3 detik pertama, lalu tunjukkan cara pakai produk asli hingga hasil akhir.',
                ],
                'unboxing_racun' => [
                    'label' => 'Unboxing Estetik ASMR & First Impression',
                    'guide' => 'Close-up buka kemasan paket rapi, tekstur produk asli, & kesan pemakaian pertama.',
                ],
                'before_after' => [
                    'label' => 'Transformasi Before – After & Bukti Hasil',
                    'guide' => 'Perbandingan kontras kondisi sebelum vs sesudah memakai produk dengan transisi bersih.',
                ],
                'storytelling' => [
                    'label' => 'Storyteller — POV & Mood Mengikuti Cerita',
                    'guide' => 'Alur cerita harian Indonesia dengan perubahan mood visual yang menyatu mulus.',
                ],
                'ugc_impact' => [
                    'label' => 'Impact & Bold — Stop-Scroll Kuning/Merah Tegas',
                    'guide' => 'Tempo cepat, hook raksasa tegas untuk menahan scroll detik 0–3, cocok untuk flash sale & racun checkout.',
                ],
                'ugc_editorial' => [
                    'label' => 'Editorial Clean — Elegan Ala Majalah & Reels Edukasi',
                    'guide' => 'Grading film bersih, judul serif/editorial rapi, cocok untuk skincare premium, fashion, & kopi.',
                ],
                'ugc_creator_pop' => [
                    'label' => 'Creator Pop — Subtitle Tebal + Stiker Die-Cut',
                    'guide' => 'Energi muda penuh stiker pop, marker highlight kuning, & subtitle outline mencolok.',
                ],
                'ugc_mograph_mix' => [
                    'label' => 'Mograph Mix — Video Produk + Motion Graphic Angka',
                    'guide' => 'Perpaduan adegan produk asli dengan grafik angka/poin manfaat bergerak.',
                ],
                'ugc_sport_action' => [
                    'label' => 'Sport & Gear Action — Demo Sepatu Bola, Jersey & Alat Olahraga',
                    'guide' => 'Review energik perlengkapan olahraga, jersey, sepatu bola/futsal, atau raket dengan sorotan detail bahan & performa.',
                ],
            ],
            'animation_kit' => (static function (): array{
                $out = [
                    'auto' => [
                        'label' => '[AK-AUTO] Auto Pilih Raka — Pilih 1 dari 22 Style Animation Kit Paling Cocok',
                        'guide' => 'Raka otomatis mencocokkan topik/produk Anda dengan 1 dari 22 style Animation Kit v2.7.0 terbaik (3D Chibi, 2.5D Toon, Claymation, Minecraft, Komik, Blueprint, dll.).',
                    ],
                ];
                foreach (self::animationKitStyleMap() as $key => $meta) {
                    $conceptTags = implode(' / ', array_map(
                        static fn(string $c): string => match ($c) {
                            'bedah-bangunan' => 'Bedah Bangunan',
                            'produk' => 'Produk/Affiliate',
                            default => 'Fakta Unik',
                        },
                        $meta['concepts']
                    ));
                    $out[$key] = [
                        'label' => "[{$meta['code']} · {$meta['tag']}] {$meta['name']} — {$meta['visual']}",
                        'guide' => "[{$meta['code']} • {$meta['folder']} • Suara default: {$meta['voice']} • Konsep: {$conceptTags}] Cocok untuk: {$meta['best_for']}.",
                    ];
                }

                return $out;
            })(),
            'animation_3d' => [
                'auto' => [
                    'label' => 'Auto Riset Raka (Style 3D Paling Cocok)',
                    'guide' => 'Raka riset dulu lalu memilih gaya animasi 3D paling pas untuk topik atau produk.',
                ],
                '3d_stadion_taktik' => [
                    'label' => 'Stadion & Taktik Olahraga 3D — Simulasi Lapangan, Rekor & Bola',
                    'guide' => 'Arena stadion hijau 3D sorot lampu malam, pergerakan pemain, lintasan bola melengkung, & papan skor siaran olahraga.',
                ],
                '3d_tarkam' => [
                    'label' => 'Parodi Stadion — Momen Kocak Siaran Sepak Bola 3D',
                    'guide' => 'Gaya siaran bola stadion 3D penuh penonton dengan adegan pertandingan kocak, nomor punggung tegas, & panah tendangan.',
                ],
                '3d_precision' => [
                    'label' => 'Makro Studio — Iklan Produk 3D Premium & Terurai',
                    'guide' => 'Close-up studio mewah, produk asli melayang dengan sorotan rim-light tajam & detail elegan.',
                ],
                '3d_bongkar' => [
                    'label' => 'Bedah Komponen — Lapisan & Cara Kerja 3D',
                    'guide' => 'Menunjukkan komponen/kandungan produk secara terurai berlabel rapi agar audiens paham keunggulannya.',
                ],
                '3d_character_flow' => [
                    'label' => 'Tokoh Ekspresif — Animasi Karakter 3D Alami',
                    'guide' => 'Karakter 3D lucu ekspresif memerankan naskah voiceover & memegang/mendemokan produk.',
                ],
                '3d_cinestory' => [
                    'label' => 'Sinemania 3D — Film Pendek 3D Sinematik',
                    'guide' => 'Suasana sinematik 3D di latar kamar/kota/studio berkarakter kuat untuk storytelling memikat.',
                ],
                '3d_paperworld' => [
                    'label' => 'Kerajinan Kertas — Diorama Kertas 3D Buatan Tangan',
                    'guide' => 'Estetika diorama kertas berlapis tekstur craft hangat dengan bayangan antar-lapis.',
                ],
                '3d_clay_lempung' => [
                    'label' => 'Plastisin Pastel — Dunia Lempung 3D Imut',
                    'guide' => 'Bentuk 3D clay empuk warna pastel ramah untuk edukasi ringan, skincare, ibu-anak, & UMKM.',
                ],
                '3d_voxelverse' => [
                    'label' => 'Blok Piksel 3D — Dunia Miniatur Balok Ala Game',
                    'guide' => 'Karakter & lingkungan balok voxel 3D penuh warna, menarik untuk gadget, game, & Gen-Z.',
                ],
                '3d_miniatur' => [
                    'label' => 'Miniatur Isometrik — Kota / Ruangan Mini 3D',
                    'guide' => 'Tampilan isometrik diorama meja/kamar/kota mini 3D yang bersih untuk explainer tips & simulasi.',
                ],
                '3d_storybook' => [
                    'label' => 'Buku Pop-Up — Buku Cerita 3D Terbuka Nyata',
                    'guide' => 'Halaman buku cerita fisik yang terbuka ke adegan pop-up 3D untuk cerita, dongeng, & narasi lembut.',
                ],
                '3d_panelverse' => [
                    'label' => 'Komik Pop 3D — Panel Komik Dinamis + Halftone',
                    'guide' => 'Panel komik 3D membanting dinamis dengan efek suara visual & warna pop berenergi tinggi.',
                ],
                '3d_luxury_dark' => [
                    'label' => 'Luxury Dark — Spotlight Gelap Elegan & Emas',
                    'guide' => 'Pencahayaan dramatis latar hitam kebiruan/emas untuk parfum, jam tangan, gadget, & brand mahal.',
                ],
            ],
            'animation_3d_code' => [
                'auto' => [
                    'label' => 'Auto Riset Raka (Style Three.js 3D HTML Paling Sesuai Topik)',
                    'guide' => 'Raka memilih gaya Three.js 3D HTML prosedural multi-adegan paling akurat sesuai konteks naskah (tanpa Blender & tanpa kuota gambar).',
                ],
                '3d_metafora_bisu' => [
                    'label' => 'Metafora Bisu 3D Three.js — Side-Scroll 3D Sinematik, Meter Emosi & Tanpa VO',
                    'guide' => 'Animasi cerita bisu 3D WebGL Three.js 9:16 TANPA voiceover & TANPA subtitle (murni BGM piano sinematik + Foley SFX). Dunia 3D berperspektif nyata (jalanan basah Indonesia, rumah genteng 3D, lampu jalan volumetrik, halte 3D, jurang beton 3D + jembatan kayu, tokoh 3D bersendi & bayangan lembut, proyektil kata 3D berpendar, padang bunga fajar 3D) dengan tipografi HTML/CSS modern super bersih.',
                ],
                '3d_code_anatomi' => [
                    'label' => 'Anatomi & Cutaway Medis 3D (Sinyal Tubuh)',
                    'guide' => 'Penampang organ, pembuluh, sendi & jaringan tubuh 3D PBR detail tinggi dengan partikel mikro & kamera sinematik.',
                ],
                '3d_code_rumah' => [
                    'label' => 'Cutaway Rumah & Mekanisme 3D (Cek Rumah)',
                    'guide' => 'Penampang ruangan, pipa U-trap, keramik bevel, dinding & aliran udara/air 3D realistis bertekstur prosedural.',
                ],
                '3d_code_stadion_taktik' => [
                    'label' => 'Stadion, Taktik & Fakta Sepak Bola / Olahraga 3D',
                    'guide' => 'Lapangan hijau berpola rumput, garis putih tegas, gawang berjaring 3D, pemain bernomor, panah lintasan bola melengkung & tribun stadion.',
                ],
                '3d_code_tarkam' => [
                    'label' => 'Parodi Stadion 3D — Momen Absurd Siaran Bola',
                    'guide' => 'Siaran pertandingan bola 3D di stadion penuh penonton: formasi unik/kocak, pagar betis bernomor, panah tendangan bebas & skor TV.',
                ],
                '3d_code_ulik' => [
                    'label' => 'Iris Objek 3D — Belah Benda & Bedah Lapisan Dalam',
                    'guide' => 'Benda harian di meja hangat dibelah vertikal 180° memperlihatkan dinding dalam, ruang hampa/busa, & garis penunjuk komponen.',
                ],
                '3d_code_infrastruktur' => [
                    'label' => 'Sipil Cutaway — Potongan Jalan, Jembatan & Lapisan Tanah 3D',
                    'guide' => 'Kamera melayang di atas infrastruktur aktif lalu membelah tanah di bawahnya untuk menampilkan lapisan beton, kerikil & fondasi.',
                ],
                '3d_code_bedah' => [
                    'label' => 'Diorama Arsitektur — Bangunan & Belahan Fondasi Tanah 3D',
                    'guide' => 'Blok pulau diorama 3D mengapung yang memperlihatkan arsitektur di atas tanah sekaligus lapisan fondasi & tanah di bawahnya.',
                ],
                '3d_code_rancang' => [
                    'label' => 'Rekayasa Solusi — Masalah Konstruksi Lalu Dirakit 3D',
                    'guide' => 'Menampilkan masalah bangunan/saluran lebih dulu lalu membedah tanah & merakit solusi teknik tahap demi tahap di depan kamera.',
                ],
                '3d_code_bongkar' => [
                    'label' => 'Urai Mesin 3D — Benda & Kendaraan Terurai Berlabel',
                    'guide' => 'Objek atau kendaraan 3D utuh di studio terang yang mengurai setiap bagian mesin, rangka & bodinya secara melayang.',
                ],
                '3d_code_innerworks' => [
                    'label' => 'X-Ray Mekanik — Casing Transparan & Mesin Bergerak 3D',
                    'guide' => 'Dinding luar berubah transparan/cutaway sehingga katrol, kabel, motor & mekanisme kerja di dalam alat terlihat bergerak sinkron.',
                ],
                '3d_code_precision' => [
                    'label' => 'Makro Kilap — Showcase Produk 3D Macro Studio',
                    'guide' => 'Sorotan close-up pantulan clearcoat mewah ala iklan flagship diikuti levitasi komponen internal presisi dengan garis label tipis.',
                ],
                '3d_code_skala' => [
                    'label' => 'Tinggi Raksasa — Perbandingan Ukuran & Tumpukan Objek 3D',
                    'guide' => 'Studio putih bersih dengan kamera mundur eksponensial membandingkan tinggi tumpukan benda/angka terhadap rumah & monumen 3D.',
                ],
                '3d_code_palung' => [
                    'label' => 'Selam Abis — Penyelaman Vertikal Laut Dalam & Meteran 3D',
                    'guide' => 'Satu gerakan kamera menyelam vertikal menembus kabut laut dalam bercahaya bioluminesensi dengan penggaris meter kedalaman di tepi kiri.',
                ],
                '3d_code_sejarah' => [
                    'label' => 'Diorama Arsitektur & Konstruksi 3D (Monumen / Sejarah)',
                    'guide' => 'Bangunan, monumen, atau kapal bersejarah 3D bertekstur kayu/batu/marmer dengan pencahayaan sinematik.',
                ],
                '3d_code_pusaka' => [
                    'label' => 'Monumen Arsip — Situs Bersejarah 3D + Garis Kerja Arsitektur',
                    'guide' => 'Rekonstruksi situs bersejarah atmosferik berpadu proyeksi grid kuning gambar kerja arsitektur & penunjuk sumbu bangunan di tanah.',
                ],
                '3d_code_chronicle' => [
                    'label' => 'Relief Dokumenter — Sejarah 3D Siluet & Peta Topografi',
                    'guide' => 'Peta relief pegunungan/wilayah 3D dramatis dengan siluet tokoh hitam bergaris tepi cahaya ungu/emas & partikel bara atmosferik.',
                ],
                '3d_code_worldforge' => [
                    'label' => 'Jelajah Dunia 3D — Kota Kuno & Orbit Antariksa Utuh',
                    'guide' => 'Eksplorasi kamera udara menyapu lanskap kota kuno ribuan atap atau orbit planet & wahana antariksa 3D berskala epik.',
                ],
                '3d_code_timeforge' => [
                    'label' => 'Lintas Era — Evolusi Satu Benda Antar-Zaman di Kamera 3D',
                    'guide' => 'Satu objek utama berputar mulus di studio bersih sambil bertransformasi dari wujud era lama ke era modern secara berurutan.',
                ],
                '3d_code_buildforge' => [
                    'label' => 'Rakit Denah 3D — Bangunan Dirakit Bertahap dari Tanah Kosong',
                    'guide' => 'Garis denah putih tergambar di tanah kosong lalu fondasi, tiang, dinding kayu/kaca & atap merakit diri secara bertahap.',
                ],
                '3d_code_sains' => [
                    'label' => 'Simulasi Sains, Data & Hologram 3D Futuristik',
                    'guide' => 'Visualisasi sistem teknologi, grafik 3D, partikel energi, & diagram mekanik futuristik presisi tinggi.',
                ],
                '3d_code_rintis' => [
                    'label' => 'Kisah Usaha — Bangun Toko dari Nol + Hitungan Omzet 3D',
                    'guide' => 'Kedai/usaha kecil merakit diri dari lantai kosong diikuti antrean pelanggan chibi 3D serta kartu hitungan modal, omzet & balik modal.',
                ],
                '3d_code_negeri' => [
                    'label' => 'Kota Tumbuh — Simulasi Kota & Populasi Isometrik 3D',
                    'guide' => 'Pemandangan isometrik perbukitan hijau tempat jalanan & puluhan rumah miniatur 3D tumbuh membesar disertai kartu indikator populasi.',
                ],
                '3d_code_cerdik' => [
                    'label' => 'Aksi Toon — Tokoh Kartun 3D Cel-Shaded & Trik Cerdik',
                    'guide' => 'Tokoh 3D bergaya cel-shaded garis tepi hitam ekspresif beraksi di tengah pasar/jalanan 3D penuh warna dan bayangan matahari.',
                ],
                '3d_code_lidi' => [
                    'label' => 'Garis Panggung 3D — Fakta & Sejarah Tokoh Stick 3D',
                    'guide' => 'Tokoh kepala kartun ekspresif bertubuh garis silinder hitam di dalam ruang/alam 3D penuh properti dengan kamera aktif bergerak.',
                ],
                '3d_code_tipikal' => [
                    'label' => 'Rambu Jalan — Komedi Tipe-Tipe Orang di Lingkungan 3D',
                    'guide' => 'Komedi daftar tipe orang dengan papan rambu hijau khas jalanan, nomor urut merah, gelembung komik & karakter 3D berkendara.',
                ],
                '3d_code_nekat' => [
                    'label' => 'Berlipat Ganda — Komedi Tantangan & Objek Mengganda 3D',
                    'guide' => 'Adegan komedi karakter 3D menghadapi objek/hewan berlipat ganda terus bertambah lengkap papan penghitung angka.',
                ],
                '3d_code_kotak' => [
                    'label' => 'Avatar Kubus — Cerita Tokoh Balok Ala Game di Kota 3D',
                    'guide' => 'Karakter avatar balok 3D artikulatif ala game modern memerankan premis cerita unik di sekolah, jalan, atau kota hijau cerah.',
                ],
                '3d_code_voxelverse' => [
                    'label' => 'Miniatur Kubus — Dunia Balok Voxel 3D Sinematik',
                    'guide' => 'Ruangan & tokoh yang tersusun dari ribuan kubus voxel mikro dengan lampu hangat, hujan di kaca jendela & efek bokeh sinematik.',
                ],
                '3d_code_paperworld' => [
                    'label' => 'Lapis Kertas — Diorama Potongan Kertas Craft 3D',
                    'guide' => 'Lapisan potongan kertas craft 3D bertekstur matte dengan bayangan antar-lapis, ornamen gantung berayun & cahaya hangat dari celah pintu.',
                ],
                '3d_code_pixelstory' => [
                    'label' => 'Retro 16-Bit 3D — Tokoh Pixel Art dengan Bokeh Sinematik',
                    'guide' => 'Sprite karakter pixel art 16-bit tajam di dalam ruangan 3D berlampu hangat volumetrik, partikel debu cahaya & latar bokeh lembut.',
                ],
                '3d_code_character_flow' => [
                    'label' => 'Tokoh & Pikiran 3D — Karakter Ekspresif + Gelembung Diorama',
                    'guide' => 'Tokoh 3D halus ekspresif memerankan narasi di kamar/ruang 3D lengkap gelembung pikiran bercahaya berisi diorama mini.',
                ],
                '3d_code_cinestory' => [
                    'label' => 'Layar Pendek 3D — Sinematografi Film Pendek Malam Kota',
                    'guide' => 'Sinematografi film pendek 3D dengan dual rim-light malam kota, ekspresi karakter mendalam & gerakan dolly kamera perlahan.',
                ],
                '3d_code_panelverse' => [
                    'label' => 'Panel Pop 3D — Bingkai Komik Halftone & Sunburst',
                    'guide' => 'Bingkai panel komik bergaris tinta tebal di atas kertas krem dengan karakter 3D di depan latar sinar radial pop-art & titik halftone.',
                ],
                '3d_code_storybook' => [
                    'label' => 'Halaman Pop-Up — Buku Hardcover 3D Terbuka ke Cerita',
                    'guide' => 'Buku bersampul tebal 3D di atas meja kayu yang membuka halamannya lalu kamera masuk ke panggung ilustrasi pop-up di dalamnya.',
                ],
                '3d_code_ketik' => [
                    'label' => 'Layar Kode — Narasi & Kutipan Diketik di Editor 3D Glow',
                    'guide' => 'Layar editor kode gelap miring berperspektif 3D dengan syntax highlight hangat, pantulan meja & kursor bercahaya mengikuti irama.',
                ],
            ],
            'animation_2d' => [
                'auto' => [
                    'label' => 'Auto Riset Raka (Style 2D / Motion Graphic Paling Cocok)',
                    'guide' => 'Raka memilihkan estetika motion graphics 2D paling relevan dengan topik konten.',
                ],
                '2d_cerita_akar' => [
                    'label' => 'Cerita Dunia 2D & Kamera Menyambung — Parabel, Perjuangan, Drama & Motivasi',
                    'guide' => 'Ilustrasi kartun 2D bergaris tepi tegas di satu kanvas dunia utuh (langit hingga bawah tanah) dengan kamera pan-zoom menyelam, getar gempa, whip-pan motion blur & foley presisi kata.',
                ],
                '2d_metafora_bisu' => [
                    'label' => 'Metafora Bisu 2D/2.5D — Side-Scroll Sinematik, Meter Emosi & Tanpa VO (BGM + SFX)',
                    'guide' => 'Animasi cerita bisu vertikal 9:16 TANPA voiceover & TANPA subtitle (murni BGM piano/sinematik + SFX hujan, langkah & hantaman). Kamera side-scroll paralaks berlapis melintasi jalanan kampung/kota Indonesia berhujan dengan lampu jalan volumetrik, tokoh bersendi detail, meter status di atas kepala (%), papan rambu metafora, proyektil kata berpendar + shockwave, berujung fajar hangat & 1 kalimat kutipan penutup.',
                ],
                '2d_duel_diorama' => [
                    'label' => 'Duel 100 vs 100 — Diorama Split-Screen 2.5D (Manusia, Hewan & Profesi Kocak)',
                    'guide' => 'Split-screen 2 dunia diorama paper-craft 2.5D orisinal dengan karakter soft-clay bulat ekspresif (manusia, hewan, maupun profesi), penghitung Hari/Skor real-time di tengah, kamera GSAP sorot kiri-kanan & ending twist kocak.',
                ],
                '2d_taktik_sport' => [
                    'label' => 'Taktik & Statistik Olahraga — Papan Formasi Lapangan, Rekor & Skor 2D',
                    'guide' => 'Lapangan hijau vektor 2D dengan titik formasi pemain, panah taktik/umpan melengkung, timeline menit pertandingan & kartu rekor.',
                ],
                '2d_pelita' => [
                    'label' => 'Lentera — Horor Kampung Cahaya Lentera & Bayangan Dinding',
                    'guide' => 'Siluet rumah panggung & pepohonan berlapis dalam pendar lampu minyak hangat yang berkedip dramatis.',
                ],
                '2d_arsip' => [
                    'label' => 'Berkas — Bongkar Sejarah & Fakta Ala Map Kasus Investigasi',
                    'guide' => 'Map manila di atas meja gelap, kertas arsip, lingkaran spidol merah, potongan selotip & stempel kasus investigasi.',
                ],
                '2d_kliping' => [
                    'label' => 'Zine Kolase — Potongan Kertas, Cek Fakta & Budaya Internet',
                    'guide' => 'Guntingan huruf warna-warni, kertas sobek berpola halftone, stiker label hitam & sapuan stabilo kuning ekspresif.',
                ],
                '2d_geometrik' => [
                    'label' => 'Poster Blok — Angka Raksasa & Blok Warna Tegas',
                    'guide' => 'Kertas grid krem dengan blok kuning-biru-merah tegas dan angka statistik raksasa yang langsung mengunci perhatian.',
                ],
                '2d_cuan' => [
                    'label' => 'Dompet Kartun — Edukasi Uang & Bisnis Maskot Komedi',
                    'guide' => 'Ilustrasi komik bergaris tinta bersih dengan karakter maskot kapibara kocak yang memeragakan inflasi, harga & bisnis.',
                ],
                '2d_orbit' => [
                    'label' => 'Ruang Angkasa — Kamera Zoom Mulus dari Kamar Sampai Orbit Bumi',
                    'guide' => 'Zoom kamera multi-skala tanpa putus dari objek harian hingga tata surya vektor indigo bercahaya.',
                ],
                '2d_blueprint' => [
                    'label' => 'Denah Biru — Bedah Cara Kerja Mesin Lewat Gambar Teknik',
                    'guide' => 'Kertas kerja biru cyanotype berbingkai putih dengan garis skematik teknik yang menggambar sendiri secara presisi.',
                ],
                '2d_sketsa' => [
                    'label' => 'Catatan Pena — Psikologi & Kebiasaan di Buku Tulis Bergaris',
                    'guide' => 'Kertas buku tulis bergaris dengan gambar pena tinta hitam, catatan pulpen biru & sorotan kerucut stabilo kuning.',
                ],
                '2d_hikayat' => [
                    'label' => 'Layar Wayang — Legenda & Kisah Nusantara Siluet Bercahaya',
                    'guide' => 'Siluet wayang berukir detail dengan sendi bergerak di depan layar kelir keemasan yang berpendar hangat.',
                ],
                '2d_terminal' => [
                    'label' => 'Konsol Sistem — Layar CLI Hitam-Hijau, Kode & Keamanan Digital',
                    'guide' => 'Tampilan layar sistem hitam-hijau fosfor monospace dengan kotak OTP, jendela wireframe & kursor berkedip hidup.',
                ],
                '2d_cair' => [
                    'label' => 'Kaca Cair — Visualisasi Volume Cairan & Kartu Glassmorphism',
                    'guide' => 'Permukaan cairan bergelombang lembut yang mengisi/menguras wadah kaca buram bercahaya ungu-indigo modern.',
                ],
                '2d_flatlife' => [
                    'label' => 'Vektor Harian — Tokoh 2D Lucu Memerankan Kebiasaan',
                    'guide' => 'Karakter flat-vector modern ekspresif di latar krem hangat berinteraksi langsung dengan batang grafik perbandingan.',
                ],
                '2d_lantang' => [
                    'label' => 'Tipografi Hentak — Kinetic Text Menghentak di Latar Gelap',
                    'guide' => 'Kata-kata voiceover menjadi visual utama bertipografi tebal putih & merah-oranye yang menghantam layar sesuai ketukan suara.',
                ],
                '2d_peta' => [
                    'label' => 'Atlas Geo — Kamera Terbang di Atas Peta & Garis Batas',
                    'guide' => 'Peta atlas editorial 2.5D terang (laut biru-slate ber-grid koordinat + daratan krem perkamen bergaris pantai akurat, topografi sungai/pegunungan halus, kompas, skala km & garis batas merah hidup).',
                ],
                '2d_kaset' => [
                    'label' => 'Siaran VHS — Rekaman TV Retro 90-an Lengkap PLAY & Timestamp',
                    'guide' => 'Efek garis scanline CRT, chromatic aberration ringan, indikator PLAY ► & nuansa siaran televisi klasik 90-an.',
                ],
                '2d_lempung' => [
                    'label' => 'Stop-Motion Clay — Dunia Plastisin 2D Buatan Tangan',
                    'guide' => 'Bentuk karakter & huruf bertekstur plastisin timbul lembut dengan kilap clay hangat bergaya animasi stop-motion.',
                ],
                '2d_piksel' => [
                    'label' => 'Quest 16-Bit — Kebiasaan & Fakta Hidup Ala RPG Piksel',
                    'guide' => 'Sprite pixel art 16-bit berjalan melintasi level game lengkap kotak dialog RPG biru, bar XP & angka pixel emas.',
                ],
                '2d_titik' => [
                    'label' => 'Matriks Dot — Ribuan Titik Statistik & Peluang Hidup',
                    'guide' => 'Latar obsidian gelap dengan ribuan titik cyan & koral yang menyala berurutan memvisualisasikan peluang dan populasi.',
                ],
                '2d_mabar' => [
                    'label' => 'Arena Game — Kehidupan & Komedi dalam Antarmuka Game',
                    'guide' => 'Avatar kotak ekspresif di bawah antarmuka kartu game/gacha, tombol emas & gelembung komentar bertumpuk.',
                ],
                '2d_babad' => [
                    'label' => 'Kronik Chibi — Sejarah Nyata Diperankan Tokoh Chibi Kocak',
                    'guide' => 'Tokoh sejarah bergaya chibi ekspresif lengkap kapal/istana vektor cerah dan zoom komedi cepat.',
                ],
                '2d_semesta' => [
                    'label' => 'Jurnal Bintang — Langit & Antariksa Ala Buku Sains',
                    'guide' => 'Ilustrasi malam berbintang indigo hangat bertekstur buku cerita sains dengan bingkai emas & bulan bertekstur halus.',
                ],
                '2d_tubuh' => [
                    'label' => 'Mikro Tubuh — Sel, Saraf & Organ Lucu di Dalam Tubuh',
                    'guide' => 'Zoom dari tubuh luar masuk ke interior organ merah muda tempat karakter sel & saraf ekspresif menyalakan sinyal tubuh.',
                ],
                '2d_chat' => [
                    'label' => 'Layar Pesan — Cerita & Thriller Pesan demi Pesan di HP',
                    'guide' => 'Tampilan layar chat HP realistis di ruangan redup dengan gelembung pesan masuk, indikator mengetik & sorotan file.',
                ],
                '2d_angka' => [
                    'label' => 'Hitung Garis — Matematika & Angka Berat Diperagakan Tokoh',
                    'guide' => 'Tokoh garis toska ekspresif mengangkat angka-angka fisik raksasa di atas garis bilangan & kalkulator.',
                ],
                '2d_papan' => [
                    'label' => 'Kapur Kelas — Tulisan Kapur Hidup di Papan Tulis Hijau',
                    'guide' => 'Papan tulis hijau kelas dengan tekstur goresan kapur putih-kuning yang menulis rumus & penjelasan secara langsung.',
                ],
                '2d_midnight' => [
                    'label' => 'Larut Malam — Simulasi Gelap Tegang & Spekulasi',
                    'guide' => 'Latar cyber-navy gelap dengan kartu simulasi sosial, penghitung angka menyala & atmosfer misteri spekulatif.',
                ],
                '2d_miniatur' => [
                    'label' => 'Kota Isometrik — Kota Mini 2.5D dengan Warga Hidup',
                    'guide' => 'Blok kota mini isometrik 30° cerah penuh puluhan warga mikro bergerak dengan lencana rating/pesan melayang.',
                ],
                '2d_tajuk' => [
                    'label' => 'Esai Majalah — Video Majalah Berita: Klaim, Grafik & Sumber',
                    'guide' => 'Kertas majalah krem editorial dengan potret halftone, tipografi serif tajam, lingkaran kuning & grafik data terverifikasi.',
                ],
                '2d_konglo' => [
                    'label' => 'Senja Niaga — Dokumenter Sejarah & Bisnis Bercahaya Senja',
                    'guide' => 'Ilustrasi garis tinta detail pelabuhan, kapal & gedung bersejarah di bawah gradasi langit senja keemasan berlapis paralaks.',
                ],
                '2d_batin' => [
                    'label' => 'Kanvas Tinta — Psikologi Digambar Pena di Kanvas Mengalir',
                    'guide' => 'Ilustrasi pena tinta hitam & aksen merah di atas kertas sketsa kapas dengan kamera menggeser mulus menyambung antar-adegan.',
                ],
                '2d_anime_lofi' => [
                    'label' => 'Senja Lo-Fi — Ilustrasi Senja Hangat untuk Cerita & Quotes',
                    'guide' => 'Ilustrasi 2D atmosfer senja kafe atau kamar tenang bercahaya lembut untuk narasi reflektif & journaling.',
                ],
                '2d_senyap' => [
                    'label' => 'Kabut Kota — Horor Kota Dingin Siluet Tanpa Wajah',
                    'guide' => 'Atmosfer malam perkotaan biru-abu berkabut dengan kerucut lampu jalan pucat, siluet bangunan & bayangan misterius.',
                ],
                '2d_merinding' => [
                    'label' => 'Kos Horor — Horor Remaja Kartun & Grup Chat Malam',
                    'guide' => 'Kartun malam hujan ungu-indigo dengan wajah tersorot cahaya layar HP toska dan jendela kamar kos menyala.',
                ],
                '2d_pendar' => [
                    'label' => 'Halo Malam — Tokoh Garis Berpendar di Ruang Gelap & Hangat',
                    'guide' => 'Tokoh garis putih berpendar halo ungu di ruang gelap yang berubah hangat keemasan saat lampu cerita menyala.',
                ],
                '2d_teduh' => [
                    'label' => 'Lampu Emerald — Renungan Malam Tenang di Bawah Satu Lampu',
                    'guide' => 'Ruang malam hijau-emerald gelap yang hening dengan satu sorot lampu gantung hangat dan siluet datar menenangkan.',
                ],
                '2d_hening' => [
                    'label' => 'Panggung Kontras — Dua Pilihan di Panggung Hitam & Merah',
                    'guide' => 'Layar terbelah atas-bawah di panggung hitam monokrom dengan warna merah tajam khusus menandai beban pilihan sulit.',
                ],
                '2d_lidi' => [
                    'label' => 'Sorot Garis 2D — Kartun Lidi Senja & Sorot Panggung',
                    'guide' => 'Tokoh lidi berkepala bulat mengobrol di jalanan senja lalu latar meredup disorot satu lampu panggung putih saat overthinking.',
                ],
                '2d_temaram' => [
                    'label' => 'Siluet Emas — Siluet Hitam Bergaris Emas & Renungan Malam',
                    'guide' => 'Siluet tokoh hitam pekat bergaris tepi emas hangat di kamar gelap berbingkai tipis emas dengan jam dinding larut malam.',
                ],
                '2d_pikto' => [
                    'label' => 'Minimalis OLED — Satu Gagasan per Layar Piktogram Putih',
                    'guide' => 'Gaya minimalis filosofis OLED hitam pekat dengan satu ikon piktogram geometris putih bercahaya lembut & tangga grafik.',
                ],
                '2d_lawas' => [
                    'label' => 'Sepia Kampung — Horor Tempo Dulu Boneka Kertas & Lampu Minyak',
                    'guide' => 'Tekstur kertas sepia tua, motif kain batik tradisional & tokoh boneka kertas bersendi di ruang remang lampu teplok.',
                ],
                '2d_suar' => [
                    'label' => 'Hutan Kabut — Horor Jalan Malam Hutan Pinus & Sorot Lampu',
                    'guide' => 'Kamera mengikuti pengendara menembus siluet batang hutan pinus berkabut malam dengan sorot lampu misterius dari belakang.',
                ],
                '2d_lilin' => [
                    'label' => 'Halaman Malam — Horor Kampung Clay & Sumur Tua',
                    'guide' => 'Tokoh bergaya clay lembut di halaman belakang desa malam biru gelap lengkap sumur batu tua & bayangan bambu.',
                ],
                '2d_jelaga' => [
                    'label' => 'Sinyal Darurat — Horor Peringatan Layar Merah & Pemadaman',
                    'guide' => 'Tekstur jelaga gelap analog-horror dengan karakter siluet bermata putih, layar HP peringatan merah menyala & siluet jendela.',
                ],
            ],
            'animation_2d_code' => [
                'auto' => [
                    'label' => 'Auto Riset Raka (Style 2D HTML/SVG Paling Detail)',
                    'guide' => 'Raka memilih gaya 2D HTML/SVG/Canvas multi-adegan paling tajam & kontekstual sesuai naskah (tanpa kuota gambar).',
                ],
                '2d_cerita_akar' => [
                    'label' => 'Cerita Dunia 2D & Kamera Menyambung — Parabel, Perjuangan, Drama & Motivasi',
                    'guide' => 'Ilustrasi kartun 2D bergaris tepi tegas di satu kanvas dunia utuh (langit hingga bawah tanah) dengan kamera pan-zoom menyelam, getar gempa, whip-pan motion blur & foley presisi kata.',
                ],
                '2d_metafora_bisu' => [
                    'label' => 'Metafora Bisu 2D/2.5D — Side-Scroll Sinematik, Meter Emosi & Tanpa VO (BGM + SFX)',
                    'guide' => 'Animasi cerita bisu vertikal 9:16 TANPA voiceover & TANPA subtitle (murni BGM piano/sinematik + SFX hujan, langkah & hantaman). Kamera side-scroll paralaks berlapis melintasi jalanan kampung/kota Indonesia berhujan dengan lampu jalan volumetrik, tokoh bersendi detail, meter status di atas kepala (%), papan rambu metafora, proyektil kata berpendar + shockwave, berujung fajar hangat & 1 kalimat kutipan penutup.',
                ],
                '2d_duel_diorama' => [
                    'label' => 'Duel 100 vs 100 — Diorama Split-Screen 2.5D (Manusia, Hewan & Profesi Kocak)',
                    'guide' => 'Split-screen 2 dunia diorama paper-craft 2.5D orisinal dengan karakter soft-clay bulat ekspresif (manusia, hewan, maupun profesi), penghitung Hari/Skor real-time di tengah, kamera GSAP sorot kiri-kanan & ending twist kocak.',
                ],
                '2d_code_anatomi' => [
                    'label' => 'Anatomi & Cutaway Medis 2D Vektor (Sinyal Tubuh)',
                    'guide' => 'Ilustrasi kurva SVG organik berlapis, aliran darah/saraf beranimasi, lensa pembesar, & callout medis 6–10 adegan.',
                ],
                '2d_code_rumah' => [
                    'label' => 'Cutaway Rumah & Blueprint 2D Interaktif (Cek Rumah)',
                    'guide' => 'Penampang ruangan, saluran pipa U-trap, lantai keramik, ventilasi, & mekanisme alat solusi beranimasi mulus.',
                ],
                '2d_code_taktik_sport' => [
                    'label' => 'Taktik, Formasi & Statistik Sepak Bola / Olahraga 2D HTML/SVG',
                    'guide' => 'Papan lapangan hijau SVG tajam, pergerakan formasi pemain, lintasan bola melengkung, grafik rekor & skor pertandingan.',
                ],
                '2d_code_infografis' => [
                    'label' => 'Infografis Editorial, Grafik & Data Motion 2D',
                    'guide' => 'Visualisasi fakta, kurva statistik, peta jalur animasi, & kartu perbandingan modern beresolusi vektor tajam.',
                ],
                '2d_code_komik' => [
                    'label' => 'Ilustrasi Vektor & Storytelling 2D Dinamis',
                    'guide' => 'Adegan ilustrasi 2D penuh warna dengan kamera pan-zoom halus, karakter ekspresif, & partikel atmosfer hidup.',
                ],
                '2d_pelita' => [
                    'label' => 'Lentera — Horor Kampung Cahaya Lentera & Bayangan Dinding',
                    'guide' => 'Siluet rumah panggung & pepohonan berlapis dalam pendar lampu minyak hangat yang berkedip dramatis.',
                ],
                '2d_arsip' => [
                    'label' => 'Berkas — Bongkar Sejarah & Fakta Ala Map Kasus Investigasi',
                    'guide' => 'Map manila di atas meja gelap, kertas arsip, lingkaran spidol merah, potongan selotip & stempel kasus investigasi.',
                ],
                '2d_kliping' => [
                    'label' => 'Zine Kolase — Potongan Kertas, Cek Fakta & Budaya Internet',
                    'guide' => 'Guntingan huruf warna-warni, kertas sobek berpola halftone, stiker label hitam & sapuan stabilo kuning ekspresif.',
                ],
                '2d_geometrik' => [
                    'label' => 'Poster Blok — Angka Raksasa & Blok Warna Tegas',
                    'guide' => 'Kertas grid krem dengan blok kuning-biru-merah tegas dan angka statistik raksasa yang langsung mengunci perhatian.',
                ],
                '2d_cuan' => [
                    'label' => 'Dompet Kartun — Edukasi Uang & Bisnis Maskot Komedi',
                    'guide' => 'Ilustrasi komik bergaris tinta bersih dengan karakter maskot kapibara kocak yang memeragakan inflasi, harga & bisnis.',
                ],
                '2d_orbit' => [
                    'label' => 'Ruang Angkasa — Kamera Zoom Mulus dari Kamar Sampai Orbit Bumi',
                    'guide' => 'Zoom kamera multi-skala tanpa putus dari objek harian hingga tata surya vektor indigo bercahaya.',
                ],
                '2d_blueprint' => [
                    'label' => 'Denah Biru — Bedah Cara Kerja Mesin Lewat Gambar Teknik',
                    'guide' => 'Kertas kerja biru cyanotype berbingkai putih dengan garis skematik teknik yang menggambar sendiri secara presisi.',
                ],
                '2d_sketsa' => [
                    'label' => 'Catatan Pena — Psikologi & Kebiasaan di Buku Tulis Bergaris',
                    'guide' => 'Kertas buku tulis bergaris dengan gambar pena tinta hitam, catatan pulpen biru & sorotan kerucut stabilo kuning.',
                ],
                '2d_hikayat' => [
                    'label' => 'Layar Wayang — Legenda & Kisah Nusantara Siluet Bercahaya',
                    'guide' => 'Siluet wayang berukir detail dengan sendi bergerak di depan layar kelir keemasan yang berpendar hangat.',
                ],
                '2d_terminal' => [
                    'label' => 'Konsol Sistem — Layar CLI Hitam-Hijau, Kode & Keamanan Digital',
                    'guide' => 'Tampilan layar sistem hitam-hijau fosfor monospace dengan kotak OTP, jendela wireframe & kursor berkedip hidup.',
                ],
                '2d_cair' => [
                    'label' => 'Kaca Cair — Visualisasi Volume Cairan & Kartu Glassmorphism',
                    'guide' => 'Permukaan cairan bergelombang lembut yang mengisi/menguras wadah kaca buram bercahaya ungu-indigo modern.',
                ],
                '2d_flatlife' => [
                    'label' => 'Vektor Harian — Tokoh 2D Lucu Memerankan Kebiasaan',
                    'guide' => 'Karakter flat-vector modern ekspresif di latar krem hangat berinteraksi langsung dengan batang grafik perbandingan.',
                ],
                '2d_lantang' => [
                    'label' => 'Tipografi Hentak — Kinetic Text Menghentak di Latar Gelap',
                    'guide' => 'Kata-kata voiceover menjadi visual utama bertipografi tebal putih & merah-oranye yang menghantam layar sesuai ketukan suara.',
                ],
                '2d_peta' => [
                    'label' => 'Atlas Geo — Kamera Terbang di Atas Peta & Garis Batas',
                    'guide' => 'Peta atlas editorial 2.5D terang (laut biru-slate ber-grid koordinat + daratan krem perkamen bergaris pantai akurat, topografi sungai/pegunungan halus, kompas, skala km & garis batas merah hidup).',
                ],
                '2d_kaset' => [
                    'label' => 'Siaran VHS — Rekaman TV Retro 90-an Lengkap PLAY & Timestamp',
                    'guide' => 'Efek garis scanline CRT, chromatic aberration ringan, indikator PLAY ► & nuansa siaran televisi klasik 90-an.',
                ],
                '2d_lempung' => [
                    'label' => 'Stop-Motion Clay — Dunia Plastisin 2D Buatan Tangan',
                    'guide' => 'Bentuk karakter & huruf bertekstur plastisin timbul lembut dengan kilap clay hangat bergaya animasi stop-motion.',
                ],
                '2d_piksel' => [
                    'label' => 'Quest 16-Bit — Kebiasaan & Fakta Hidup Ala RPG Piksel',
                    'guide' => 'Sprite pixel art 16-bit berjalan melintasi level game lengkap kotak dialog RPG biru, bar XP & angka pixel emas.',
                ],
                '2d_titik' => [
                    'label' => 'Matriks Dot — Ribuan Titik Statistik & Peluang Hidup',
                    'guide' => 'Latar obsidian gelap dengan ribuan titik cyan & koral yang menyala berurutan memvisualisasikan peluang dan populasi.',
                ],
                '2d_mabar' => [
                    'label' => 'Arena Game — Kehidupan & Komedi dalam Antarmuka Game',
                    'guide' => 'Avatar kotak ekspresif di bawah antarmuka kartu game/gacha, tombol emas & gelembung komentar bertumpuk.',
                ],
                '2d_babad' => [
                    'label' => 'Kronik Chibi — Sejarah Nyata Diperankan Tokoh Chibi Kocak',
                    'guide' => 'Tokoh sejarah bergaya chibi ekspresif lengkap kapal/istana vektor cerah dan zoom komedi cepat.',
                ],
                '2d_semesta' => [
                    'label' => 'Jurnal Bintang — Langit & Antariksa Ala Buku Sains',
                    'guide' => 'Ilustrasi malam berbintang indigo hangat bertekstur buku cerita sains dengan bingkai emas & bulan bertekstur halus.',
                ],
                '2d_tubuh' => [
                    'label' => 'Mikro Tubuh — Sel, Saraf & Organ Lucu di Dalam Tubuh',
                    'guide' => 'Zoom dari tubuh luar masuk ke interior organ merah muda tempat karakter sel & saraf ekspresif menyalakan sinyal tubuh.',
                ],
                '2d_chat' => [
                    'label' => 'Layar Pesan — Cerita & Thriller Pesan demi Pesan di HP',
                    'guide' => 'Tampilan layar chat HP realistis di ruangan redup dengan gelembung pesan masuk, indikator mengetik & sorotan file.',
                ],
                '2d_angka' => [
                    'label' => 'Hitung Garis — Matematika & Angka Berat Diperagakan Tokoh',
                    'guide' => 'Tokoh garis toska ekspresif mengangkat angka-angka fisik raksasa di atas garis bilangan & kalkulator.',
                ],
                '2d_papan' => [
                    'label' => 'Kapur Kelas — Tulisan Kapur Hidup di Papan Tulis Hijau',
                    'guide' => 'Papan tulis hijau kelas dengan tekstur goresan kapur putih-kuning yang menulis rumus & penjelasan secara langsung.',
                ],
                '2d_midnight' => [
                    'label' => 'Larut Malam — Simulasi Gelap Tegang & Spekulasi',
                    'guide' => 'Latar cyber-navy gelap dengan kartu simulasi sosial, penghitung angka menyala & atmosfer misteri spekulatif.',
                ],
                '2d_miniatur' => [
                    'label' => 'Kota Isometrik — Kota Mini 2.5D dengan Warga Hidup',
                    'guide' => 'Blok kota mini isometrik 30° cerah penuh puluhan warga mikro bergerak dengan lencana rating/pesan melayang.',
                ],
                '2d_tajuk' => [
                    'label' => 'Esai Majalah — Video Majalah Berita: Klaim, Grafik & Sumber',
                    'guide' => 'Kertas majalah krem editorial dengan potret halftone, tipografi serif tajam, lingkaran kuning & grafik data terverifikasi.',
                ],
                '2d_konglo' => [
                    'label' => 'Senja Niaga — Dokumenter Sejarah & Bisnis Bercahaya Senja',
                    'guide' => 'Ilustrasi garis tinta detail pelabuhan, kapal & gedung bersejarah di bawah gradasi langit senja keemasan berlapis paralaks.',
                ],
                '2d_batin' => [
                    'label' => 'Kanvas Tinta — Psikologi Digambar Pena di Kanvas Mengalir',
                    'guide' => 'Ilustrasi pena tinta hitam & aksen merah di atas kertas sketsa kapas dengan kamera menggeser mulus menyambung antar-adegan.',
                ],
                '2d_senyap' => [
                    'label' => 'Kabut Kota — Horor Kota Dingin Siluet Tanpa Wajah',
                    'guide' => 'Atmosfer malam perkotaan biru-abu berkabut dengan kerucut lampu jalan pucat, siluet bangunan & bayangan misterius.',
                ],
                '2d_merinding' => [
                    'label' => 'Kos Horor — Horor Remaja Kartun & Grup Chat Malam',
                    'guide' => 'Kartun malam hujan ungu-indigo dengan wajah tersorot cahaya layar HP toska dan jendela kamar kos menyala.',
                ],
                '2d_pendar' => [
                    'label' => 'Halo Malam — Tokoh Garis Berpendar di Ruang Gelap & Hangat',
                    'guide' => 'Tokoh garis putih berpendar halo ungu di ruang gelap yang berubah hangat keemasan saat lampu cerita menyala.',
                ],
                '2d_teduh' => [
                    'label' => 'Lampu Emerald — Renungan Malam Tenang di Bawah Satu Lampu',
                    'guide' => 'Ruang malam hijau-emerald gelap yang hening dengan satu sorot lampu gantung hangat dan siluet datar menenangkan.',
                ],
                '2d_hening' => [
                    'label' => 'Panggung Kontras — Dua Pilihan di Panggung Hitam & Merah',
                    'guide' => 'Layar terbelah atas-bawah di panggung hitam monokrom dengan warna merah tajam khusus menandai beban pilihan sulit.',
                ],
                '2d_lidi' => [
                    'label' => 'Sorot Garis 2D — Kartun Lidi Senja & Sorot Panggung',
                    'guide' => 'Tokoh lidi berkepala bulat mengobrol di jalanan senja lalu latar meredup disorot satu lampu panggung putih saat overthinking.',
                ],
                '2d_temaram' => [
                    'label' => 'Siluet Emas — Siluet Hitam Bergaris Emas & Renungan Malam',
                    'guide' => 'Siluet tokoh hitam pekat bergaris tepi emas hangat di kamar gelap berbingkai tipis emas dengan jam dinding larut malam.',
                ],
                '2d_pikto' => [
                    'label' => 'Minimalis OLED — Satu Gagasan per Layar Piktogram Putih',
                    'guide' => 'Gaya minimalis filosofis OLED hitam pekat dengan satu ikon piktogram geometris putih bercahaya lembut & tangga grafik.',
                ],
                '2d_lawas' => [
                    'label' => 'Sepia Kampung — Horor Tempo Dulu Boneka Kertas & Lampu Minyak',
                    'guide' => 'Tekstur kertas sepia tua, motif kain batik tradisional & tokoh boneka kertas bersendi di ruang remang lampu teplok.',
                ],
                '2d_suar' => [
                    'label' => 'Hutan Kabut — Horor Jalan Malam Hutan Pinus & Sorot Lampu',
                    'guide' => 'Kamera mengikuti pengendara menembus siluet batang hutan pinus berkabut malam dengan sorot lampu misterius dari belakang.',
                ],
                '2d_lilin' => [
                    'label' => 'Halaman Malam — Horor Kampung Clay & Sumur Tua',
                    'guide' => 'Tokoh bergaya clay lembut di halaman belakang desa malam biru gelap lengkap sumur batu tua & bayangan bambu.',
                ],
                '2d_jelaga' => [
                    'label' => 'Sinyal Darurat — Horor Peringatan Layar Merah & Pemadaman',
                    'guide' => 'Tekstur jelaga gelap analog-horror dengan karakter siluet bermata putih, layar HP peringatan merah menyala & siluet jendela.',
                ],
                '2d_cerita_akar' => [
                    'label' => 'Cerita Dunia 2D & Kamera Menyambung — Parabel, Perjuangan & Motivasi',
                    'guide' => 'Ilustrasi kartun 2D bergaris tepi tegas di satu kanvas dunia utuh (langit hingga bawah tanah) dengan kamera pan-zoom menyelam, getar gempa, whip-pan motion blur & foley presisi kata.',
                ],
            ],
            'image_design' => [
                'auto' => [
                    'label' => 'Auto Riset Raka (Desain Paling Estetik)',
                    'guide' => 'Raka meriset komposisi tipografi & warna paling estetik sesuai topik agar siap upload.',
                ],
                'img_carousel_tips' => [
                    'label' => 'Carousel Tips & Microblog Edukasi (4 Slide Estetik)',
                    'guide' => 'Slide 1 cover hook besar + Slide 2-3 poin ringkas berhierarki jelas + Slide 4 CTA simpan/share.',
                ],
                'img_story_cerita' => [
                    'label' => 'Media Cerita / Quotes Sinematik & Relatable',
                    'guide' => 'Gambar bernuansa film/senja dengan tipografi quotes/narasi pendek menyentuh, cocok untuk IG/Threads/Story.',
                ],
                'img_infografis' => [
                    'label' => 'Infografis Perbandingan, Checklist & Peta Langkah',
                    'guide' => 'Kartu bersih dengan ikon rapi, tabel Do vs Don’t atau langkah 1-2-3 yang mudah disimpan audiens.',
                ],
                'img_poster_produk' => [
                    'label' => 'Poster Promo & Katalog Produk Asli (Studio Lighting)',
                    'guide' => 'Memakai foto produk asli 100% persis tanpa diubah di atas podium studio bersih + badge harga promo.',
                ],
                'img_editorial' => [
                    'label' => 'Editorial Majalah Minimalis (Cream / Serif Luxury)',
                    'guide' => 'Estetika majalah cream-ivory ruang kosong lega, serif elegan, & warna hangat berkelas.',
                ],
                'img_kliping_zine' => [
                    'label' => 'Kliping Kolase Zine / Retro Scrapbook',
                    'guide' => 'Gaya kolase potongan kertas, stiker plester, & highlight stabilo yang artsy & Gen-Z banget.',
                ],
                'img_komik_meme' => [
                    'label' => 'Komik 4 Panel / Kartun Lucu Relatable Indonesia',
                    'guide' => 'Ilustrasi komik 4 kotak atau karakter lucu dengan punchline komedi lokal & soft-selling.',
                ],
                'img_quote_minimal' => [
                    'label' => 'Quote Minimalis / Catatan Harian (Threads & IG)',
                    'guide' => 'Kartu teks bersih bergaya catatan Apple Notes / Tweets / Quote aesthetic tanpa elemen video.',
                ],
                'img_trivia_fakta' => [
                    'label' => 'Kartu Fakta Menarik / Tahukah Kamu (Berita Singkat)',
                    'guide' => 'Layout headline media berita viral dengan foto utama tajam & poin ringkas mudah dibaca.',
                ],
                'img_sport_statistik' => [
                    'label' => 'Kartu Fakta, Taktik & Rekor Olahraga / Sepak Bola',
                    'guide' => 'Layout poster/carousel olahraga kontras tinggi dengan diagram lapangan, statistik rekor & sorotan momen ikonik.',
                ],
            ],
            'youtube_long_doc' => [
                '25d_dokumenter_alwi' => [
                    'label' => 'Dokumenter 2.5D Interaktif + Arsip/Artefak Asli (16:9 ≥ 8 Menit)',
                    'guide' => 'Format khusus YouTube panjang 16:9 channel Muh Alwi Syahrir (minimal 8 menit, tanpa subtitle). Mendukung segmen Kasus Nyata/Misteri maupun Sejarah Kerajaan Besar (Indonesia, Asia & Dunia) dengan animasi 2D/2.5D super hidup & interaktif (peta wilayah mengembang, pasukan/kapal bergerak, tokoh berakting detail), diselingi foto asli artefak/situs/arsip HD + kredit jujur 4 aturan, Host ALWI kanan bawah, BGM sinematik, & thumbnail CTR tinggi.',
                ],
            ],
            'short_doc_vertical' => [
                '2d_arsip_bersih' => [
                    'label' => 'Berkas Investigasi 2D Bersih (9:16 • 1–2 Menit • Tanpa Host & Teks Bawah)',
                    'guide' => 'Format vertikal cepat 9:16 (60–120 detik) khusus FB Reels, IG Reels, YT Shorts & TikTok. Gaya map kasus investigasi/kronologi tajam + peta rute + grafik data, TANPA avatar/label HOST dan TANPA teks sumber/badge di bagian bawah layar (hanya subtitle utama bersih di zona aman & watermark kanan atas; sumber lengkap masuk ke caption).',
                ],
                '25d_dokumenter_bersih' => [
                    'label' => 'Dokumenter 2.5D Sinematik Bersih (9:16 • 1–2 Menit • Tanpa Host & Teks Bawah)',
                    'guide' => 'Versi vertikal 9:16 (60–120 detik) animasi 2.5D editorial + peta & arsip relevan untuk Reels/Shorts/TikTok. Layar bawah bersih: TANPA HOST, TANPA badge kategori (`ANIMASI ILUSTRASI`/`FOTO ASLI`), dan TANPA teks sumber di dalam video.',
                ],
            ],
        ];
    }

    /**
     * Format-exclusive Niche / Genre options so each content format only offers matching categories.
     *
     * @return array<string, array{topic_label: string, url_label: string, url_placeholder: string, upload_label: string, upload_hint: string, options: array<string, string>}>
     */
    public static function topicsByType(): array
    {
        return [
            'video_ugc' => [
                'topic_label' => 'Niche Produk & Affiliate',
                'url_label' => 'Link / Nama Produk Shopee atau TikTok (Opsional)',
                'url_placeholder' => 'Kosongkan jika ingin Raka mencari produk winning otomatis...',
                'upload_label' => 'Upload Foto Produk Asli (Dipakai Sama Persis di Video)',
                'upload_hint' => 'Upload foto produk asli Anda agar kemasan, warna, & merek di dalam video 100% identik dengan aslinya (atau isi link produk di atas).',
                'options' => [
                    'auto' => 'Auto Riset Raka (Produk Paling Winning — Campuran Cewek & Cowok)',
                    'parfum_haircare' => 'Parfum, Shampo, Hair Care & Body Care (Pria / Wanita)',
                    'skincare_beauty' => 'Skincare, Grooming Pria & Kecantikan',
                    'mens_lifestyle' => 'Khusus Pria: Parfum Cowok, Shampo, Pomade & OOTD Pria',
                    'fashion_ootd' => 'Fashion, Sepatu, Tas & OOTD (Pria / Wanita)',
                    'gadget_aksesoris' => 'Gadget & Aksesoris HP',
                    'home_living' => 'Home Living & Dapur',
                    'kesehatan_herbal' => 'Kesehatan, Vitamin & Herbal',
                    'olahraga_outdoor' => 'Olahraga, Sepatu Bola/Futsal, Jersey, Raket & Alat Gym',
                    'makanan_minuman' => 'Makanan, Minuman & Cemilan Viral',
                ],
            ],
            'animation_3d' => [
                'topic_label' => 'Kategori / Genre Animasi 3D',
                'url_label' => 'Judul Ide / Link Referensi Cerita atau Topik (Opsional)',
                'url_placeholder' => 'Contoh: Misteri Kapal Hantu / Sejarah Peradaban / Cara Kerja AI (atau kosongkan)...',
                'upload_label' => 'Upload Gambar Karakter / Referensi Visual 3D (Opsional)',
                'upload_hint' => 'Jika membuat iklan/produk 3D atau karakter khusus, upload gambar referensinya agar bentuk & warnanya konsisten.',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Semua Genre)',
                    'masalah_rumah' => 'Masalah Rumah & Solusi (Dapur, Kamar Mandi, Kamar & Listrik)',
                    'kesehatan_tubuh' => 'Sinyal Tubuh & Kesehatan (Seluruh Tubuh, Keluhan & Solusi)',
                    'olahraga_sport' => 'Olahraga & Sepak Bola (Fakta Rahasia, Rekor, Sejarah, Momen Lucu & Taktik)',
                    'mistis_horor' => 'Horor & Mistis',
                    'fakta_berita' => 'Fakta Menarik & Dunia',
                    'sejarah_peristiwa' => 'Sejarah & Peradaban',
                    'politik_geopolitik' => 'Politik & Geopolitik',
                    'teknologi_sains' => 'Teknologi, AI & Sains',
                    'komedi_parodi' => 'Komedi & Hiburan',
                    'cerita_drama' => 'Drama, Cerita Kehidupan & Plot Twist',
                    'kenangan_masa_kecil' => 'Nostalgia & Kenangan Masa Kecil (90-an/2000-an)',
                    'motivasi_inspirasi' => 'Motivasi, Parabel & Inspirasi Hidup',
                    'psikologi_perilaku' => 'Psikologi, Pikiran & Perilaku Manusia',
                    'edukasi_kreator' => 'Tips Konten Kreator & Edukasi Viral (FYP, Hook, Judul, Hashtag & Algoritma)',
                    'edukasi_fb_pro' => 'Edukasi FB Pro (Mode Profesional, Monetisasi, KPM, Reels & Gaji Facebook)',
                    'edukasi_tips' => 'Edukasi, Pengetahuan & Tips Praktis',
                    'bisnis_keuangan' => 'Bisnis, Ekonomi & Keuangan',
                    'showcase_produk' => 'Iklan & Showcase Produk 3D (Khusus Produk)',
                ],
            ],
            'animation_3d_code' => [
                'topic_label' => 'Kategori / Genre Animasi 3D Three.js Kode',
                'url_label' => 'Judul Ide / Topik Simulasi 3D Spesifik (Opsional)',
                'url_placeholder' => 'Contoh: Cara Kerja Gula Darah di Pembuluh / Pipa Wastafel Mampet / Konstruksi Monas...',
                'upload_label' => 'Upload Referensi Visual / Diagram / Logo (Opsional)',
                'upload_hint' => 'Mode ini membangun 6–10 adegan 3D Three.js WebGL nyata per naskah tanpa memakai kuota image-generator.',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Semua Genre)',
                    'kesehatan_tubuh' => 'Sinyal Tubuh & Kesehatan (Anatomi 3D & Solusi)',
                    'masalah_rumah' => 'Masalah Rumah & Solusi (Cutaway Rumah & Pipa 3D)',
                    'olahraga_sport' => 'Olahraga & Sepak Bola 3D (Fakta Unik, Rekor, Sejarah, Momen Kocak & Taktik)',
                    'sejarah_peristiwa' => 'Sejarah, Arsitektur & Konstruksi 3D',
                    'teknologi_sains' => 'Teknologi, AI & Simulasi Sains 3D',
                    'fakta_berita' => 'Fakta Menarik & Infografis 3D',
                    'bisnis_keuangan' => 'Bisnis, Ekonomi & Data 3D',
                    'edukasi_kreator' => 'Tips Konten Kreator & Edukasi Viral (FYP, Hook, Judul, Hashtag & Algoritma)',
                    'edukasi_fb_pro' => 'Edukasi FB Pro (Mode Profesional, Monetisasi, KPM, Reels & Gaji Facebook)',
                    'edukasi_tips' => 'Edukasi, Pengetahuan & Tips Praktis',
                    'psikologi_perilaku' => 'Psikologi, Pikiran & Perilaku Manusia',
                    'motivasi_inspirasi' => 'Motivasi, Parabel & Inspirasi Hidup',
                    'cerita_bisu_metafora' => 'Cerita Bisu & Metafora Kehidupan 3D/2.5D (Tanpa VO • BGM Sinematik + SFX)',
                    'cerita_drama' => 'Drama, Cerita Kehidupan & Plot Twist 3D',
                    'kenangan_masa_kecil' => 'Nostalgia & Kenangan Masa Kecil (90-an/2000-an)',
                    'komedi_parodi' => 'Komedi & Hiburan 3D',
                    'mistis_horor' => 'Horor & Mistis (Atmosfer 3D)',
                    'showcase_produk' => 'Bedah Mekanisme Produk 3D',
                ],
            ],
            'animation_2d' => [
                'topic_label' => 'Kategori / Genre Animasi 2D',
                'url_label' => 'Ide Topik / Link Artikel atau Referensi (Opsional)',
                'url_placeholder' => 'Contoh: Kisah Malam Angker / Tren Teknologi AI / Geopolitik Dunia (atau kosongkan)...',
                'upload_label' => 'Upload Aset / Logo / Referensi Visual (Opsional)',
                'upload_hint' => 'Upload logo brand, ilustrasi referensi, atau produk jika ingin ikut ditampilkan ke dalam animasi 2D.',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Semua Genre)',
                    'masalah_rumah' => 'Masalah Rumah & Solusi (Dapur, Kamar Mandi, Kamar & Listrik)',
                    'kesehatan_tubuh' => 'Sinyal Tubuh & Kesehatan (Seluruh Tubuh, Keluhan & Solusi)',
                    'olahraga_sport' => 'Olahraga & Sepak Bola (Fakta Rahasia, Rekor, Sejarah, Momen Lucu & Taktik)',
                    'motivasi_inspirasi' => 'Motivasi, Parabel & Inspirasi Hidup',
                    'cerita_bisu_metafora' => 'Cerita Bisu & Metafora Kehidupan (Tanpa VO • BGM Sinematik + SFX)',
                    'cerita_drama' => 'Drama, Cerita Kehidupan & Plot Twist',
                    'kenangan_masa_kecil' => 'Nostalgia & Kenangan Masa Kecil (90-an/2000-an)',
                    'psikologi_perilaku' => 'Psikologi, Pikiran & Perilaku Manusia',
                    'edukasi_kreator' => 'Tips Konten Kreator & Edukasi Viral (FYP, Hook, Judul, Hashtag & Algoritma)',
                    'edukasi_fb_pro' => 'Edukasi FB Pro (Mode Profesional, Monetisasi, KPM, Reels & Gaji Facebook)',
                    'edukasi_tips' => 'Edukasi, Pengetahuan & Tips Praktis',
                    'mistis_horor' => 'Horor & Mistis',
                    'fakta_berita' => 'Fakta Menarik & Dunia',
                    'sejarah_peristiwa' => 'Sejarah & Peradaban',
                    'politik_geopolitik' => 'Politik & Geopolitik',
                    'teknologi_sains' => 'Teknologi, AI & Sains',
                    'komedi_parodi' => 'Komedi & Hiburan',
                    'bisnis_keuangan' => 'Bisnis, Ekonomi & Keuangan',
                    'duel_100_vs_100' => 'Duel 100 vs 100 (Manusia, Hewan & Profesi Kocak)',
                    'showcase_produk' => 'Promo Produk / UI Aplikasi 2D (Khusus Produk)',
                ],
            ],
            'animation_2d_code' => [
                'topic_label' => 'Kategori / Genre Animasi 2D HTML/SVG Kode',
                'url_label' => 'Judul Ide / Topik Animasi 2D Spesifik (Opsional)',
                'url_placeholder' => 'Contoh: Parabel Dua Benih & Batu Besar / Drama Kehidupan / Psikologi Overthinking / Pipa Mampet...',
                'upload_label' => 'Upload Referensi Visual / Diagram / Logo (Opsional)',
                'upload_hint' => 'Mode ini membangun 6–10 adegan ilustrasi 2D HTML/SVG/Canvas murni per naskah tanpa memakai kuota image-generator.',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Semua Genre)',
                    'kesehatan_tubuh' => 'Sinyal Tubuh & Kesehatan (Anatomi 2D & Solusi)',
                    'masalah_rumah' => 'Masalah Rumah & Solusi (Cutaway Rumah & Pipa 2D)',
                    'olahraga_sport' => 'Olahraga & Sepak Bola 2D (Fakta Rahasia, Rekor, Sejarah, Blunder Lucu & Taktik)',
                    'motivasi_inspirasi' => 'Motivasi, Parabel & Inspirasi Hidup',
                    'cerita_bisu_metafora' => 'Cerita Bisu & Metafora Kehidupan (Tanpa VO • BGM Sinematik + SFX)',
                    'cerita_drama' => 'Drama, Cerita Kehidupan & Plot Twist',
                    'kenangan_masa_kecil' => 'Nostalgia & Kenangan Masa Kecil (90-an/2000-an)',
                    'psikologi_perilaku' => 'Psikologi, Pikiran & Perilaku Manusia',
                    'edukasi_kreator' => 'Tips Konten Kreator & Edukasi Viral (FYP, Hook, Judul, Hashtag & Algoritma)',
                    'edukasi_fb_pro' => 'Edukasi FB Pro (Mode Profesional, Monetisasi, KPM, Reels & Gaji Facebook)',
                    'edukasi_tips' => 'Edukasi, Pengetahuan & Tips Praktis',
                    'fakta_berita' => 'Fakta Menarik & Infografis 2D',
                    'sejarah_peristiwa' => 'Sejarah, Peta & Peristiwa 2D',
                    'politik_geopolitik' => 'Politik & Geopolitik 2D',
                    'teknologi_sains' => 'Teknologi, AI & Diagram Sains 2D',
                    'bisnis_keuangan' => 'Bisnis, Ekonomi & Grafik 2D',
                    'komedi_parodi' => 'Komedi & Hiburan Kartun 2D',
                    'duel_100_vs_100' => 'Duel 100 vs 100 (Manusia, Hewan & Profesi Kocak)',
                    'mistis_horor' => 'Horor & Mistis (Ilustrasi 2D Gelap)',
                    'showcase_produk' => 'Bedah Cara Kerja Produk 2D',
                ],
            ],
            'image_design' => [
                'topic_label' => 'Kategori / Genre Slide Instagram',
                'url_label' => 'Sumber Artikel / Topik Spesifik / Link Berita (Opsional)',
                'url_placeholder' => 'Contoh: Fakta Politik Dunia / Sejarah Majapahit / Perkembangan AI / Mistis Nusantara...',
                'upload_label' => 'Upload Gambar Referensi / Foto Berita atau Produk (Opsional)',
                'upload_hint' => 'Upload gambar pendukung atau logo akun Instagram Anda (opsional; kosongkan agar tim mendesain dari riset fakta/topik pilihan).',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Semua Genre)',
                    'fakta_berita' => 'Fakta Menarik & Dunia',
                    'olahraga_sport' => 'Olahraga & Sepak Bola (Fakta Unik, Rekor Gila, Sejarah, Momen Lucu & Statistik)',
                    'politik_geopolitik' => 'Politik & Geopolitik',
                    'sejarah_peristiwa' => 'Sejarah & Peradaban',
                    'teknologi_sains' => 'Teknologi, AI & Sains',
                    'edukasi_kreator' => 'Tips Konten Kreator & Edukasi Viral (FYP, Hook, Judul, Hashtag & Algoritma)',
                    'edukasi_fb_pro' => 'Edukasi FB Pro (Mode Profesional, Monetisasi, KPM, Reels & Gaji Facebook)',
                    'edukasi_tips' => 'Edukasi, Pengetahuan & Tips Praktis',
                    'psikologi_perilaku' => 'Psikologi, Pikiran & Perilaku Manusia',
                    'motivasi_inspirasi' => 'Motivasi, Parabel & Inspirasi Hidup',
                    'cerita_bisu_metafora' => 'Cerita Bisu & Metafora Kehidupan (Tanpa VO • BGM Sinematik + SFX)',
                    'cerita_drama' => 'Drama, Cerita Kehidupan & Plot Twist',
                    'kenangan_masa_kecil' => 'Nostalgia & Kenangan Masa Kecil (90-an/2000-an)',
                    'quotes_cerita' => 'Kutipan, Quotes & Catatan Renungan',
                    'mistis_horor' => 'Horor & Mistis',
                    'bisnis_ekonomi' => 'Bisnis, Ekonomi & Keuangan',
                    'komedi_meme' => 'Komedi & Meme Relatable',
                    'promo_produk' => 'Poster Promo & Katalog Produk (Khusus Jualan)',
                ],
            ],
            'animation_kit' => [
                'topic_label' => 'Konsep & Tema Animation Kit (22 Style Asli)',
                'url_label' => 'Nama Produk / Link Referensi / Sumber Fakta (Opsional)',
                'url_placeholder' => 'Contoh: SOARFLY Powerbank 60.000 mAh / link Shopee / topik sejarah atau fakta unik...',
                'upload_label' => 'Upload Foto Produk / Referensi Visual (Opsional)',
                'upload_hint' => 'Semua 22 style Animation Kit dirender 100% dari engine Remotion + Three.js/SVG asli skill dengan suara Gemini TTS / ElevenLabs / Edge-TTS.',
                'options' => [
                    'auto' => 'Auto Riset Raka (Fakta Unik / Cerita Viral Terbaik)',
                    'edukasi_tips' => 'Edukasi, Pengetahuan & Tips Praktis',
                    'edukasi_anak' => 'Edukasi Anak-Anak (Dongeng, Calistung, Sains & Budi Pekerti)',
                    'edukasi_kreator' => 'Tips Konten Kreator & Edukasi Viral (FYP, Hook, Judul, Hashtag & Algoritma)',
                    'edukasi_fb_pro' => 'Edukasi FB Pro (Mode Profesional, Monetisasi, KPM, Reels & Gaji Facebook)',
                    'fakta_berita' => 'Fakta Unik & Sains Sehari-hari (Konsep Fakta Unik)',
                    'showcase_produk' => 'Promosi & Spesifikasi Produk / Affiliate (Soft-Selling 3D/2.5D)',
                    'kesehatan_tubuh' => 'Sinyal Tubuh & Kesehatan (Anatomi, Keluhan & Solusi)',
                    'masalah_rumah' => 'Masalah Rumah & Solusi (Dapur, Kamar Mandi, Pipa & Listrik)',
                    'olahraga_sport' => 'Olahraga & Sepak Bola (Fakta Unik, Rekor, Sejarah & Taktik)',
                    'motivasi_inspirasi' => 'Motivasi, Parabel & Kisah Nyata Inspiratif',
                    'psikologi_perilaku' => 'Psikologi, Pikiran & Perilaku Manusia',
                    'bisnis_keuangan' => 'Bisnis, Ekonomi & Keuangan',
                    'komedi_parodi' => 'Cerita Lucu, Komedi & Trivia Viral',
                    'cerita_drama' => 'Drama, Cerita Kehidupan & Plot Twist',
                    'kenangan_masa_kecil' => 'Nostalgia & Kenangan Masa Kecil (90-an/2000-an)',
                    'sejarah_peristiwa' => 'Sejarah Dunia, Nusantara & Bedah Bangunan Ikonik',
                    'politik_geopolitik' => 'Politik & Geopolitik',
                    'teknologi_sains' => 'Teknologi, Cara Kerja Mesin & Blueprint Teknis',
                    'mistis_horor' => 'Misteri, Investigasi Noir & Urban Legend',
                ],
            ],
            'youtube_long_doc' => [
                'topic_label' => 'Segmen & Wilayah Dokumenter YouTube Panjang (Kasus / Kerajaan)',
                'url_label' => 'Judul Kasus / Nama Kerajaan / Link Referensi Sumber (Opsional)',
                'url_placeholder' => 'Contoh: Majapahit / Dinasti Tang / Kekaisaran Mongol / Misteri D.B. Cooper (kosongkan agar Raka riset otomatis)...',
                'upload_label' => 'Upload Foto Artefak / Peninggalan / Arsip Asli (Opsional)',
                'upload_hint' => 'Format 16:9 minimal 8 menit (tanpa subtitle). Untuk Sejarah Kerajaan mayoritas memakai animasi 2D/2.5D hidup + foto asli artefak/prasasti/situs peninggalan dengan kredit sumber jujur.',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Kasus Nyata & Sejarah Kerajaan)',
                    'kerajaan_indonesia' => 'Sejarah Kerajaan Indonesia / Nusantara (Majapahit, Sriwijaya, Mataram, Kutai, dll.)',
                    'kerajaan_luar_negeri' => 'Sejarah Kerajaan Luar Negeri (Asia Besar, Dinasti Tiongkok, Mongol, Ottoman, Romawi, dll.)',
                    'kerajaan_dunia_nusantara' => 'Semua Sejarah Kerajaan Besar (Indonesia, Asia & Dunia)',
                    'kasus_dalam_negeri' => 'Kasus Nyata & Misteri Dalam Negeri (Indonesia)',
                    'kasus_luar_negeri' => 'Kasus Nyata & Misteri Luar Negeri (Internasional)',
                    'kasus_misteri_nyata' => 'Semua Kasus Nyata & Misteri (Dalam & Luar Negeri)',
                ],
            ],
            'short_doc_vertical' => [
                'topic_label' => 'Segmen & Wilayah Dokumenter Pendek 9:16 (1–2 Menit • Reels / Shorts / TikTok)',
                'url_label' => 'Judul Kasus / Topik / Link Referensi Sumber (Opsional)',
                'url_placeholder' => 'Contoh: Kronologi Kasus Nyata / Sejarah Singkat / Misteri (kosongkan agar Raka riset otomatis)...',
                'upload_label' => 'Upload Foto Referensi / Arsip Pendukung (Opsional)',
                'upload_hint' => 'Format vertikal 9:16 (60–120 detik) bersih tanpa HOST dan tanpa teks sumber/badge di bawah layar (kredit sumber ditulis di caption).',
                'options' => [
                    'auto' => 'Auto Riset Raka (Rotasi Kasus Nyata & Sejarah)',
                    'kasus_dalam_negeri' => 'Kasus Nyata & Berita Dalam Negeri (Indonesia)',
                    'kasus_luar_negeri' => 'Kasus Nyata & Misteri Luar Negeri (Internasional)',
                    'kasus_misteri_nyata' => 'Semua Kasus Nyata & Misteri (Dalam & Luar Negeri)',
                    'kerajaan_indonesia' => 'Sejarah Kerajaan Indonesia / Nusantara',
                    'kerajaan_luar_negeri' => 'Sejarah Kerajaan & Peristiwa Luar Negeri',
                    'kerajaan_dunia_nusantara' => 'Semua Sejarah Dunia & Nusantara',
                ],
            ],
        ];
    }

    /**
     * Granular sub-topics grouped by Genre/Niche so Bos Alwi can drill into an exact focus (e.g. Horor -> Kisah Malam).
     *
     * @return array<string, array<string, string>>
     */
    public static function subtopicsByTopic(): array
    {
        return [
            'auto' => [
                'auto' => 'Auto Pilih Raka (Sesuaikan Genre / Niche Terpilih)',
            ],
            'kasus_dalam_negeri' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Jenis Kasus Dalam Negeri)',
                'belum_terpecahkan' => 'Kasus Belum Terpecahkan (Unsolved Mystery / Cold Case)',
                'terpecahkan_puluhan_tahun' => 'Kasus Terpecahkan Setelah Puluhan Tahun (20–50 Tahun Kemudian)',
                'terpecahkan_puluhan_tahun' => 'Kasus Lama yang Akhirnya Terpecahkan (Bertahun-Tahun Kemudian)',
                'kasus_viral_terbaru' => 'Kasus Viral & Tragedi Terbaru yang Menggemparkan',
                'pembunuhan_berantai' => 'Kasus Pembunuhan Berantai & Investigasi Forensik (Monet-Safe)',
                'plot_twist_pelaku' => 'Kasus Plot Twist Tak Terduga (Pelaku Orang Terdekat / Rahasia Terbongkar)',
                'rekaman_darurat_911_119' => 'Kasus dengan Rekaman Asli (119 / 110 / CCTV / Rekaman Sidang)',
                'misteri_penerbangan_laut' => 'Misteri Penerbangan, Kapal & Orang Hilang Tanpa Jejak',
                'penipuan_pencurian_besar' => 'Kasus Perampokan, Penipuan & Skandal Nyata Besar',
            ],
            'kasus_luar_negeri' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Jenis Kasus Luar Negeri)',
                'belum_terpecahkan' => 'Kasus Belum Terpecahkan (Unsolved Mystery / Cold Case)',
                'terpecahkan_puluhan_tahun' => 'Kasus Terpecahkan Setelah Puluhan Tahun (20–50 Tahun Kemudian)',
                'terpecahkan_puluhan_tahun' => 'Kasus Lama yang Akhirnya Terpecahkan (Bertahun-Tahun Kemudian)',
                'kasus_viral_terbaru' => 'Kasus Viral & Tragedi Terbaru yang Menggemparkan',
                'pembunuhan_berantai' => 'Kasus Pembunuhan Berantai & Investigasi Forensik (Monet-Safe)',
                'plot_twist_pelaku' => 'Kasus Plot Twist Tak Terduga (Pelaku Orang Terdekat / Rahasia Terbongkar)',
                'rekaman_darurat_911_119' => 'Kasus dengan Rekaman Asli (911 / 119 / ATC / Bodycam / Sidang)',
                'misteri_penerbangan_laut' => 'Misteri Penerbangan, Kapal & Orang Hilang Tanpa Jejak',
                'penipuan_pencurian_besar' => 'Kasus Perampokan, Penipuan & Konspirasi Nyata Terbesar',
            ],
            'kasus_misteri_nyata' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Jenis Kasus Nyata)',
                'belum_terpecahkan' => 'Kasus Belum Terpecahkan (Unsolved Mystery / Cold Case)',
                'terpecahkan_puluhan_tahun' => 'Kasus Terpecahkan Setelah Puluhan Tahun (20–50 Tahun Kemudian)',
                'terpecahkan_puluhan_tahun' => 'Kasus Lama yang Akhirnya Terpecahkan (Bertahun-Tahun Kemudian)',
                'kasus_viral_terbaru' => 'Kasus Viral & Tragedi Terbaru yang Menggemparkan',
                'pembunuhan_berantai' => 'Kasus Pembunuhan Berantai & Investigasi Forensik (Monet-Safe)',
                'plot_twist_pelaku' => 'Kasus Plot Twist Tak Terduga (Pelaku Orang Terdekat / Rahasia Terbongkar)',
                'rekaman_darurat_911_119' => 'Kasus dengan Rekaman Asli (911 / 119 / ATC / CCTV / Sidang)',
                'misteri_penerbangan_laut' => 'Misteri Penerbangan, Kapal & Orang Hilang Tanpa Jejak',
                'penipuan_pencurian_besar' => 'Kasus Perampokan, Penipuan & Konspirasi Nyata Terbesar',
            ],
            'kerajaan_indonesia' => [
                'auto' => 'Auto Pilih Raka (Rotasi Kerajaan Besar Indonesia / Nusantara)',
                'kerajaan_hindu_buddha' => 'Kerajaan Besar Hindu-Buddha Nusantara (Majapahit, Sriwijaya, Kutai, Tarumanegara, Mataram Kuno, Singasari, Pajajaran)',
                'kerajaan_islam_nusantara' => 'Kesultanan & Kerajaan Islam Nusantara (Perlak, Samudera Pasai, Demak, Mataram Islam, Banten, Aceh, Gowa-Tallo, Ternate-Tidore)',
                'perang_ekspedisi_nusantara' => 'Perang Kolosal, Ekspedisi & Taktik Kerajaan Nusantara (Invasi Mongol ke Jawa, Ekspedisi Pamalayu, Perang Makassar)',
                'kejayaan_runtuhnya_nusantara' => 'Rahasia Kejayaan, Konflik Istana & Keruntuhan Kerajaan Nusantara (Suksesi Tahta & Pengkhianatan)',
                'artefak_situs_nusantara' => 'Temuan Artefak, Prasasti, Candi & Kota Kuno Kerajaan Indonesia (Trowulan, Muara Jambi, Prasasti Yupa)',
            ],
            'kerajaan_luar_negeri' => [
                'auto' => 'Auto Pilih Raka (Prioritas Kerajaan Besar Asia & Kekaisaran Dunia)',
                'kerajaan_asia_besar' => 'Kekaisaran & Kerajaan Besar Asia (Dinasti Qin/Han/Tang/Ming/Qing Tiongkok, Mongol, Mughal India, Shogun Jepang, Joseon Korea, Khmer Angkor)',
                'kerajaan_timteng_islam' => 'Kesultanan & Kekaisaran Besar Timur Tengah (Ottoman/Utsmaniyah, Abbasiyah, Umayyah, Persia Akhemeniyah & Safawi)',
                'kerajaan_eropa_klasik' => 'Kerajaan & Kekaisaran Besar Eropa (Romawi, Bizantium, Makedonia/Aleksander Agung, Inggris, Spanyol, Prancis)',
                'kerajaan_kuno_dunia' => 'Peradaban Kerajaan Kuno Dunia (Mesir Firaun, Babilonia, Aztec, Maya, Inca)',
                'perang_penaklukan_dunia' => 'Perang Kolosal, Taktik Militer & Penaklukan Kekaisaran Dunia',
                'artefak_situs_dunia' => 'Temuan Artefak, Makam Kaisar & Situs Arkeologi Kerajaan Dunia (Terakota Xi\'an, Angkor Wat, Pompeii, Giza)',
            ],
            'kerajaan_dunia_nusantara' => [
                'auto' => 'Auto Pilih Raka (Rotasi Seimbang Kerajaan Indonesia, Asia & Dunia)',
                'kerajaan_indonesia_highlight' => 'Kerajaan Besar Indonesia / Nusantara (Majapahit, Sriwijaya, Mataram, Kutai, Aceh, Gowa-Tallo)',
                'kerajaan_asia_besar' => 'Kerajaan & Kekaisaran Besar Asia (Tiongkok, Mongol, Mughal, Jepang, Korea, Khmer, Ottoman)',
                'kerajaan_dunia_klasik' => 'Kerajaan & Kekaisaran Besar Dunia Kuno (Mesir, Persia, Romawi, Bizantium, Inca/Aztec)',
                'perang_penaklukan_besar' => 'Perang Kolosal & Strategi Penaklukan Kerajaan Terbesar Sepanjang Masa',
                'artefak_penemuan_kuno' => 'Misteri Artefak, Prasasti & Situs Kerajaan Masa Lampau yang Ditemukan Arkeolog',
            ],
            'masalah_rumah' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Masalah Rumah)',
                'dapur_kerak_hama' => 'Area Dapur, Kompor & Peralatan Masak',
                'wastafel_pipa_lemak' => 'Wastafel, Pipa & Saluran Pembuangan Air',
                'kamar_mandi_saluran' => 'Kamar Mandi, Kloset & Sanitasi',
                'hama_serangga_tikus' => 'Pengendalian Hama, Serangga & Hewan Pengganggu Rumah',
                'kamar_lembab_tungau' => 'Kamar Tidur, Kasur, Lemari & Kelembaban Ruangan',
                'tembok_sofa_debu' => 'Dinding, Plafon, Atap & Kebocoran Bangunan',
                'ac_kipas_udara' => 'Pendingin Ruangan (AC), Kipas & Sirkulasi Udara',
                'kaca_keramik_lantai' => 'Kaca, Cermin, Lantai & Permukaan Keramik',
                'listrik_air_wifi' => 'Kualitas Air Rumah, Toren, Pompa & Kran',
                'kulkas_mesin_cuci' => 'Perawatan Kulkas, Mesin Cuci & Elektronik Rumah',
                'sofa_karpet_kain' => 'Perawatan Sofa, Karpet, Tirai & Kebersihan Hewan Peliharaan',
                'kayu_engsel_logam' => 'Perawatan Pintu, Perabot Kayu, Engsel & Besi Rumah',
                'sepatu_tas_pakaian' => 'Perawatan Pakaian, Laundry, Sepatu & Tas',
                'mobil_motor_garasi' => 'Perawatan Kendaraan Harian, Helm & Area Garasi',
                'hemat_listrik_keamanan' => 'Efisiensi Listrik, Kerapian & Keamanan Rumah',
            ],
            'kesehatan_tubuh' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Kesehatan & Organ Tubuh)',
                'lambung_pencernaan' => 'Kesehatan Lambung & Pencernaan Atas',
                'hati_empedu_detox' => 'Kesehatan Hati (Liver) & Kantung Empedu',
                'jantung_kolesterol_tensi' => 'Kesehatan Jantung, Pembuluh Darah, Kolesterol & Tekanan Darah',
                'gula_darah_metabolisme' => 'Pankreas, Gula Darah & Metabolisme Energi',
                'ginjal_saluran_kemih' => 'Kesehatan Ginjal & Saluran Kemih',
                'asam_urat_persendian' => 'Kesehatan Sendi, Tulang & Asam Urat',
                'sendi_otot_saraf' => 'Kesehatan Otot, Tulang Belakang & Sistem Saraf',
                'paru_tht_sinus' => 'Pernapasan, Paru-Paru, Hidung & Tenggorokan (THT)',
                'usus_sembelit_wasir' => 'Kesehatan Usus & Pencernaan Bawah',
                'gigi_mulut_gusi' => 'Kesehatan Gigi, Gusi & Rongga Mulut',
                'mata_penglihatan' => 'Kesehatan Mata & Fungsi Penglihatan',
                'telinga_pendengaran' => 'Kesehatan Telinga, Pendengaran & Keseimbangan',
                'kulit_jamur_alergi' => 'Kesehatan Kulit Tubuh, Iritasi & Alergi',
                'wajah_jerawat_flek' => 'Kesehatan Kulit Wajah & Pori-Pori',
                'kulit_rambut_badan' => 'Kesehatan Kulit Kepala, Rambut, Kuku & Kaki',
                'tidur_stres_mata' => 'Kesehatan Otak, Kualitas Tidur & Manajemen Stres',
                'darah_anemia_imun' => 'Sirkulasi Darah, Stamina & Daya Tahan Tubuh (Imun)',
                'tiroid_berat_badan' => 'Hormon Metabolisme, Berat Badan & Lemak Tubuh',
                'kesehatan_wanita_hormon' => 'Kesehatan Reproduksi & Siklus Hormon Wanita',
                'stamina_vitalitas_pria' => 'Kesehatan Fisik, Stamina & Vitalitas Pria',
            ],
            'olahraga_sport' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Olahraga & Sepak Bola)',
                'fakta_rahasia_bola' => 'Sepak Bola — Fakta Unik & Hal Rahasia yang Jarang Orang Tahu',
                'momen_lucu_blunder_bola' => 'Sepak Bola — Momen Lucu, Blunder Kocak & Kejadian Absurd',
                'rekor_gila_bola' => 'Sepak Bola — Rekor Gila, Angka & Statistik Mencengangkan',
                'sejarah_legenda_bola' => 'Sepak Bola — Sejarah, Asal-Usul & Peristiwa Bersejarah',
                'kejadian_unik_langka_bola' => 'Sepak Bola — Kejadian Langka, Drama & Plot Twist Pertandingan',
                'timnas_indonesia_garuda' => 'Sepak Bola — Timnas Indonesia, Garuda & Sepak Bola Asia',
                'kisah_bintang_bola' => 'Sepak Bola — Kisah Hidup, Perjuangan & Sisi Unik Pemain/Pelatih',
                'taktik_formasi_jenius' => 'Sepak Bola — Bedah Taktik, Formasi & Strategi Pertandingan',
                'fisika_teknologi_bola' => 'Sepak Bola — Sains Olahraga, Fisika & Teknologi Lapangan',
                'transfer_bisnis_bola' => 'Sepak Bola — Bursa Transfer, Bisnis Klub & Fakta di Balik Layar',
                'liga_eropa_rivalitas' => 'Sepak Bola — Kompetisi Dunia, Liga Top & Rivalitas Klasik',
                'badminton_rekor_unik' => 'Badminton & Olahraga Raket — Fakta, Sejarah, Rekor & Momen Unik',
                'motogp_f1_fakta_unik' => 'MotoGP & Balap Dunia — Fakta, Sejarah, Rekor & Drama Lintasan',
                'ufc_tinju_rekor' => 'Tinju, UFC & Bela Diri — Fakta, Sejarah, Rekor & Kisah Petarung',
                'basket_olimpiade_unik' => 'Basket, Voli & Olimpiade — Fakta, Sejarah, Rekor & Momen Langka',
            ],
            'olahraga_outdoor' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Perlengkapan Olahraga)',
                'sepatu_bola_futsal' => 'Sepatu & Perlengkapan Sepak Bola / Futsal',
                'jersey_outfit_sport' => 'Pakaian Olahraga, Jersey & Tas Sport',
                'raket_badminton_padel' => 'Perlengkapan Badminton & Olahraga Raket',
                'sepatu_lari_fitness' => 'Perlengkapan Lari, Gym & Kebugaran Rumah',
            ],
            'mistis_horor' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Horor & Mistis)',
                'kisah_malam' => 'Kisah Malam & Cerita Horor Nyata',
                'horor_kost_pendaki' => 'Pengalaman Mistis Perjalanan, Tempat Tinggal & Alam',
                'creepypasta' => 'Urban Legend & Misteri Populer',
                'tempat_angker' => 'Sejarah Bangunan Tua & Lokasi Misterius',
                'misteri_kasus' => 'Kasus Misterius & Fenomena Tak Terjelaskan',
                'mitos_nusantara' => 'Mitos, Tradisi & Cerita Rakyat Nusantara',
            ],
            'politik_geopolitik' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Politik & Geopolitik)',
                'geopolitik_dunia' => 'Geopolitik Dunia & Hubungan Antarnegara',
                'kebijakan_publik' => 'Kebijakan Publik & Dinamika Sosial Ekonomi',
                'politik_indonesia' => 'Dinamika & Sejarah Politik Nasional',
                'konflik_diplomasi' => 'Diplomasi Internasional, Aliansi & Konflik Global',
                'tokoh_pemimpin' => 'Profil Pemimpin & Keputusan Bersejarah',
            ],
            'sejarah_peristiwa' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Sejarah & Peta)',
                'peta_internasional' => 'Peta & Fakta Geografi Dunia / Internasional (Batas Negara Aneh, Selat Strategis & Geopolitik)',
                'peta_asia_timteng' => 'Peta Asia & Timur Tengah (Terusan Suez, Selat Hormuz, Jalur Sutra, Himalaya & Batas Negara)',
                'peta_eropa_amerika' => 'Peta Eropa, Amerika & Afrika (Terusan Panama, Gibraltar, Gurun Sahara, Amazon & Negara Terkecil)',
                'peta_nusantara_lokal' => 'Peta & Fakta Unik Lokal Indonesia (Kota, Selat, Batas Wilayah & Geografi Nusantara)',
                'peta_jawa' => 'Peta & Fakta Lokal Pulau Jawa (Sejarah Kota, Jalur Daendels, Kerajaan, Gunung & Budaya)',
                'peta_sulawesi' => 'Peta & Fakta Lokal Sulawesi (Pelaut Bugis-Makassar, Wallacea, Toraja, Minahasa & Geografi)',
                'peta_sumatra' => 'Peta & Fakta Lokal Sumatra (Danau Toba, Selat Malaka, Sriwijaya & Bukit Barisan)',
                'peta_kalimantan' => 'Peta & Fakta Lokal Kalimantan (Sungai Terpanjang, Hutan Borneo, Batas 3 Negara & IKN)',
                'peta_papua' => 'Peta & Fakta Lokal Papua (Puncak Jaya Salju Abadi, Raja Ampat, Lembah Baliem & Alam)',
                'peta_bali_nusra' => 'Peta & Fakta Lokal Bali & Nusa Tenggara (Garis Wallace, Komodo, Kelimutu & Tambora)',
                'peta_maluku' => 'Peta & Fakta Lokal Maluku & Kepulauan Rempah (Banda, Ternate-Tidore & Jalur Pala-Cengkeh)',
                'sejarah_nusantara' => 'Sejarah Nusantara, Kerajaan & Perjuangan Bangsa',
                'perang_dunia' => 'Sejarah Militer, Perang Besar & Strategi',
                'peradaban_kuno' => 'Sejarah Peradaban Kuno Dunia',
                'penemuan_dunia' => 'Sejarah Penemuan & Peristiwa Pengubah Dunia',
                'arsip_sejarah' => 'Arsip Sejarah Langka & Misteri Masa Lampau',
            ],
            'teknologi_sains' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Teknologi & Sains)',
                'ai_masa_depan' => 'Kecerdasan Buatan (AI) & Teknologi Masa Depan',
                'antariksa_sains' => 'Antariksa, Astronomi & Sains Alam Semesta',
                'keamanan_siber' => 'Dunia Digital, Keamanan Siber & Privasi',
                'inovasi_gadget' => 'Inovasi Perangkat Keras, Otomotif Modern & Robotika',
                'cara_kerja_sistem' => 'Cara Kerja Sains, Mesin & Sistem Sehari-hari',
            ],
            'fakta_berita' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Fakta Dunia)',
                'fakta_negara' => 'Fakta Unik Negara, Budaya & Geografi Dunia',
                'keajaiban_alam' => 'Fenomena Alam, Flora, Fauna & Bumi',
                'psikologi_manusia' => 'Fakta Psikologi & Perilaku Manusia',
                'trivia_mengejutkan' => 'Fakta Mengejutkan & Hal Unik yang Jarang Diketahui',
            ],
            'komedi_parodi' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Komedi)',
                'komedi_tongkrongan' => 'Komedi Tongkrongan (Obrolan Warkop, Teman Kocak & Candaan Sehari-hari)',
                'parodi_kantor_kos' => 'Komedi Kehidupan Sehari-hari, Kerja & Pergaulan',
                'satire_netizen' => 'Komedi Sosial & Kebiasaan Unik Masyarakat',
                'komedi_absurd' => 'Komedi Situasi & Cerita Plot Twist Lucu',
            ],
            'duel_100_vs_100' => [
                'auto' => 'Auto Pilih Raka (Rotasi Hewan, Profesi, Manusia & Campur)',
                'duel_hewan' => 'Duel 100 vs 100 Hewan (Kucing Oren, Anjing, Ayam, Bebek, Kapibara, Semut)',
                'duel_profesi' => 'Duel 100 vs 100 Profesi (Chef, Kuli, Dokter, Pemadam, Programmer, Petani)',
                'duel_manusia' => 'Duel 100 vs 100 Kebiasaan Manusia (Tidur, Kopi, Nabung, Olahraga, Gaya Hidup)',
                'duel_campur_absurd' => 'Duel 100 vs 100 Campur & Situasi Absurd (Manusia vs Hewan / Eksperimen Liar)',
            ],
            'komedi_meme' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Meme & Komik)',
                'meme_kerja_gajian' => 'Humor Kehidupan Kerja & Keseharian',
                'meme_sosmed_genz' => 'Humor Tren Sosial & Gaya Hidup Modern',
                'komik_4_panel' => 'Cerita Komik Singkat & Ilustrasi Lucu',
            ],
            'cerita_drama' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Drama & Cerita)',
                'drama_kehidupan_konflik' => 'Drama Kehidupan Nyata, Konflik Batin & Pilihan Sulit',
                'drama_keluarga_pengorbanan' => 'Drama Keluarga, Orang Tua & Pengorbanan Diam-Diam',
                'drama_persahabatan_romansa' => 'Drama Persahabatan, Percintaan & Pengkhianatan',
                'drama_sosial_kerja' => 'Drama Dunia Kerja, Uang & Realita Sosial',
                'drama_chat_digital' => 'Drama Interaksi Chat Modern & Plot Twist Tak Terduga',
                'cerita_keluarga_persahabatan' => 'Kisah Hangat Persahabatan & Kehidupan Sehari-hari',
                'quotes_refleksi' => 'Monolog Emosional & Perjalanan Hidup',
            ],
            'kenangan_masa_kecil' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Kenangan Masa Kecil)',
                'nostalgia_sd_mainan' => 'Nostalgia SD, Jajanan Gerobak & Mainan 90-an/2000-an',
                'kenangan_sore_hujan' => 'Kenangan Sore, Hujan-Hujanan, Pulang Ngaji & TV Minggu Pagi',
                'rumah_nenek_kampung' => 'Kenangan Rumah Nenek, Liburan Sekolah & Kampung Halaman',
                'kangen_pas_dewasa' => 'Hal-Hal Kecil Masa Kecil yang Baru Dikangenin Pas Udah Dewasa',
                'ramadhan_lebaran_kecil' => 'Suasana Ramadhan, Sahur, Petasan & Lebaran Waktu Kecil',
            ],
            'quotes_cerita' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Quotes & Renungan)',
                'quotes_malam_tenang' => 'Kutipan Refleksi, Ketenangan & Penguatan Diri',
                'catatan_apple_notes' => 'Catatan Singkat & Pemikiran Harian',
                'cerita_pendek_mikro' => 'Cerita Pendek Bermakna & Inspiratif',
            ],
            'bisnis_keuangan' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Bisnis & Keuangan)',
                'atur_gaji_investasi' => 'Keuangan Pribadi, Pengelolaan Uang & Investasi',
                'kisah_brand' => 'Sejarah, Strategi & Perjalanan Bisnis Perusahaan',
                'ide_bisnis_umkm' => 'Kewirausahaan, Peluang Usaha & Manajemen',
            ],
            'bisnis_ekonomi' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Ekonomi)',
                'ekonomi_makro' => 'Ekonomi Makro & Dampaknya bagi Masyarakat',
                'investasi_saham_kripto' => 'Literasi Pasar Keuangan & Manajemen Risiko',
                'strategi_brand_cuan' => 'Studi Kasus Bisnis, Pemasaran & Karier',
            ],
            'motivasi_inspirasi' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Motivasi & Parabel)',
                'parabel_analogi_hidup' => 'Cerita Parabel & Analogi Kehidupan (Benih, Akar, Batu & Alam)',
                'perjuangan_pantang_menyerah' => 'Perjuangan Hidup, Proses Panjang & Pantang Menyerah',
                'disiplin_konsistensi' => 'Disiplin Diri, Konsistensi & Mengalahkan Rasa Malas',
                'bangkit_dari_gagal' => 'Bangkit dari Kegagalan, Titik Terendah & Penolakan',
                'makna_hidup_renungan' => 'Renungan Malam, Makna Hidup & Syukur',
            ],
            'cerita_bisu_metafora' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Cerita Bisu Metafora Tanpa VO)',
                'perjuangan_semangat' => 'Perjuangan, Titik Terendah & Meter Semangat Bangkit',
                'overthinking_beban_pikiran' => 'Overthinking, Beban Pikiran & Suara Kepala di Malam Hujan',
                'bandingkan_diri_sosmed' => 'Perbandingan Diri, Ekspektasi Orang & Berjalan di Jalur Sendiri',
                'persahabatan_dukungan' => 'Dukungan Teman / Pasangan Saat Hampir Menyerah',
                'keluarga_pengorbanan' => 'Pengorbanan Orang Tua, Tanggung Jawab & Jalan Pulang',
                'kegagalan_bangkit' => 'Berkali-kali Gagal, Ditolak & Tetap Melangkah Pelan',
                'kesepian_harapan' => 'Kesepian di Tengah Keramaian & Cahaya Harapan Baru',
                'kerja_keras_rezeki' => 'Perjuangan Cari Nafkah, Lelah & Ketekunan Diam-Diam',
            ],
            'psikologi_perilaku' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Psikologi & Perilaku)',
                'psikologi_sosial_interaksi' => 'Psikologi Sosial, Bahasa Tubuh & Membaca Sikap Orang',
                'overthinking_emosi' => 'Overthinking, Kecemasan & Mengelola Emosi',
                'kepribadian_pola_pikir' => 'Tipe Kepribadian, Pola Pikir & Kebiasaan Bawah Sadar',
                'psikologi_hubungan' => 'Psikologi Hubungan, Keluarga & Pertemanan',
                'kesehatan_mental_burnout' => 'Kesehatan Mental, Kelelahan Batin (Burnout) & Pemulihan',
            ],
            'edukasi_kreator' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Tips Konten Kreator & Viral)',
                'hook_3_detik' => 'Hook 3 Detik Pertama & Stop-Scroll (Before vs After)',
                'judul_thumbnail_ctr' => 'Rumus Judul, Cover & Thumbnail yang Bikin Orang Klik (CTR)',
                'hashtag_seo_fyp' => 'Strategi Hashtag, Kata Kunci SEO & Biar Nembus FYP',
                'algoritma_retensi' => 'Cara Kerja Algoritma, Retensi & Watch Time Biar Direkomendasikan',
                'durasi_ideal_video' => 'Durasi Ideal Video (Shorts, Reels, TikTok & Long-Form)',
                'jam_upload_konsistensi' => 'Jam Upload Terbaik, Jadwal Posting & Konsistensi Konten',
                'bikin_penonton_penasaran' => 'Open Loop & Psikologi Penasaran Biar Nonton Sampai Habis',
                'storytelling_pacing' => 'Struktur Storytelling, Alur & Pacing Biar Nggak Membosankan',
                'ide_konten_riset' => 'Cara Riset Ide Konten Viral & Teknik ATM yang Benar',
                'cta_komentar_share' => 'Pancingan Komentar, Save & Share Organik (Aman Tanpa Bait)',
                'editing_subtitle_audio' => 'Teknik Editing, Subtitle, Audio & Ritme Visual yang Menahan Mata',
                'kesalahan_kreator_pemula' => 'Kesalahan Kreator Pemula yang Bikin Views Mentok',
                'analitik_baca_data' => 'Cara Baca Data Analitik, Drop-Off & Evaluasi Video',
                'monetisasi_affiliate' => 'Monetisasi, Affiliate, Brand Deal & Personal Branding Kreator',
                'multi_platform_repurpose' => 'Strategi Repurpose 1 Konten ke YouTube, Facebook, IG & TikTok',
                'fb_pro_pemula' => 'FB Pro Pemula: Aktifkan Mode Profesional, Setting Profil & Mulai dari Nol',
                'fb_pro_monetisasi' => 'FB Pro Monetisasi: Syarat Reels, Iklan In-Stream, Bintang & Langganan',
                'fb_pro_jangkauan_interaksi' => 'FB Pro: Tips Naikkan Jangkauan & Interaksi Organik Biar Ramai',
                'fb_pro_pelanggaran_kpm' => 'FB Pro: Hindari Pelanggaran, KPM (Konten Tidak Asli) & Rekomendasi Dibatasi',
                'fb_pro_gaji_payout' => 'FB Pro: Cara Setting Pembayaran, Pajak & Pencairan Gaji',
                'fb_pro_reels_vod_jadwal' => 'FB Pro: Strategi Reels vs Video Panjang & Jadwal Posting Khusus FB',
            ],
            'edukasi_fb_pro' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Khusus Edukasi FB Pro)',
                'fb_pro_pemula' => 'Pemula: Aktifkan Mode Profesional, Setting Profil & Mulai dari Nol',
                'fb_pro_monetisasi' => 'Syarat & Fitur Monetisasi (Reels, Iklan In-Stream, Bintang & Langganan)',
                'fb_pro_jangkauan_interaksi' => 'Tips Naikkan Jangkauan & Interaksi Organik Biar Ramai',
                'fb_pro_pelanggaran_kpm' => 'Hindari Pelanggaran, KPM (Konten Tidak Asli) & Rekomendasi Dibatasi',
                'fb_pro_banding_pemulihan' => 'Cara Cek Status Profil, Banding Pelanggaran & Pulihkan Akun',
                'fb_pro_gaji_payout' => 'Cara Setting Pembayaran, Pajak (NPWP/W-8BEN) & Pencairan Gaji',
                'fb_pro_reels_vod_jadwal' => 'Strategi Reels vs Video Panjang (VOD) & Jadwal Posting FB Pro',
                'fb_pro_hook_judul_caption' => 'Rumus Hook 3 Detik, Judul, Caption & Hashtag Khusus FB Pro',
                'fb_pro_konten_original_ide' => 'Ide Konten Original Aman Monetisasi (Tanpa Reupload / Watermark)',
                'fb_pro_dasbor_analitik' => 'Cara Baca Dasbor Profesional, Insight, Menit Tayang & Evaluasi',
                'fb_pro_kesalahan_pemula' => 'Kesalahan Kreator FB Pro Pemula yang Bikin Views & Gaji Mentok',
                'fb_pro_fb_affiliate_bisnis' => 'Strategi Gabungkan FB Pro dengan Affiliate, Jualan & Personal Branding',
            ],
            'edukasi_tips' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Edukasi & Tips Praktis)',
                'edukasi_anak_usia_dini' => 'Edukasi Anak-Anak (Belajar Ceria, Dongeng & Budi Pekerti)',
                'pengetahuan_umum_harian' => 'Pengetahuan Umum & Cara Kerja Hal Sehari-hari',
                'tips_belajar_memori' => 'Cara Belajar Cepat, Fokus & Daya Ingat',
                'produktivitas_skill' => 'Keterampilan Kerja, Karier & Produktivitas Modern',
                'komunikasi_etika' => 'Komunikasi Efektif, Bahasa & Etika Sehari-hari',
                'gaya_hidup_tidur' => 'Kebiasaan Harian, Tidur Berkualitas & Hidup Teratur',
            ],
            'edukasi_anak' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Sub-Topik Edukasi Anak)',
                'huruf_angka_calistung' => 'Belajar Huruf, Angka, Berhitung & Membaca (Calistung)',
                'sains_alam_anak' => 'Sains Seru & Mengenal Alam (Hewan, Tumbuhan, Cuaca & Tata Surya)',
                'dongeng_fabel_moral' => 'Dongeng, Fabel Hewan & Kisah Teladan Bermoral',
                'budi_pekerti_adab' => 'Budi Pekerti, Adab, Sopan Santun & Kebiasaan Baik',
                'bahasa_inggris_anak' => 'Belajar Bahasa Inggris Dasar & Kosakata Harian Anak',
                'warna_bentuk_logika' => 'Mengenal Warna, Bentuk, Profesi & Tebak-Tebakan Logika',
                'kesehatan_aman_anak' => 'Kebersihan Diri, Makanan Sehat & Keselamatan Anak',
                'budaya_nusantara_anak' => 'Mengenal Budaya Nusantara, Pahlawan & Cerita Anak Ceria',
                'ibadah_doa_anak' => 'Edukasi Ibadah, Doa Harian & Nilai Kebaikan Anak',
            ],
            'parfum_haircare' => [
                'auto' => 'Auto Pilih Raka (Rotasi Parfum, Hair Care & Body Care)',
                'parfum_wangi_tahan_lama' => 'Kategori Parfum & Wewangian',
                'shampo_haircare' => 'Kategori Perawatan Rambut & Kulit Kepala',
                'bodycare_deodorant' => 'Kategori Perawatan Tubuh & Kesegaran Harian',
            ],
            'skincare_beauty' => [
                'auto' => 'Auto Pilih Raka (Rotasi Skincare, Grooming & Kecantikan)',
                'moisturizer_barrier' => 'Pelembap & Perawatan Lapisan Kulit',
                'serum_brightening' => 'Serum & Perawatan Intensif Wajah',
                'sunscreen_uv' => 'Perlindungan Kulit dari Sinar UV',
                'facial_wash_toner' => 'Pembersih Wajah & Penyegar Kulit',
                'skincare_pria_grooming' => 'Perawatan Wajah & Grooming Pria',
                'parfum_pria_wanita' => 'Wewangian & Body Care Harian',
                'lipcare_makeup' => 'Perawatan Bibir & Kosmetik Wajah',
            ],
            'mens_lifestyle' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Kategori Produk Pria)',
                'parfum_maskulin_pria' => 'Parfum & Kesegaran Tubuh Pria',
                'shampo_grooming_pria' => 'Perawatan Rambut, Wajah & Grooming Pria',
                'outfit_sepatu_pria' => 'Pakaian, Alas Kaki & Aksesori Pria',
                'sport_gym_outdoor' => 'Perlengkapan Olahraga, Otomotif & Aktivitas Luar Pria',
            ],
            'fashion_ootd' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Kategori Fashion)',
                'outfit_pria_kasual' => 'Pakaian & Gaya Kasual Pria',
                'outfit_wanita_modis' => 'Pakaian & Gaya Modis Wanita',
                'hijab_muslim_wear' => 'Busana Muslim & Hijab',
                'sepatu_sandal' => 'Sepatu, Sandal & Alas Kaki',
                'tas_dompet' => 'Tas, Ransel & Dompet',
                'outfit_kasual_kantor' => 'Busana Kerja & Harian',
            ],
            'gadget_aksesoris' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Kategori Gadget)',
                'tws_audio' => 'Perangkat Audio & Suara Portabel',
                'powerbank_charger' => 'Pengisian Daya & Baterai Cadangan',
                'aksesoris_hp' => 'Aksesori Smartphone & Pembuat Konten',
                'setup_meja_kerja' => 'Perangkat Komputer & Perlengkapan Meja Kerja',
            ],
            'home_living' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Kategori Perlengkapan Rumah)',
                'peralatan_dapur' => 'Peralatan Masak & Perlengkapan Dapur',
                'dekor_lampu_kamar' => 'Pencahayaan, Kenyamanan & Dekorasi Ruangan',
                'rak_organizer' => 'Penyimpanan & Penataan Ruangan',
                'kebersihan_pintar' => 'Alat & Produk Kebersihan Rumah',
            ],
            'kesehatan_herbal' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Kategori Kesehatan & Herbal)',
                'vitamin_suplemen' => 'Vitamin Harian & Suplemen Daya Tahan Tubuh',
                'herbal_madu_teh' => 'Herbal Alami, Madu & Suplemen Organ Dalam',
                'obat_pencernaan_serat' => 'Produk Kesehatan Lambung, Serat & Pencernaan',
                'sendi_asam_urat_nyeri' => 'Produk Kesehatan Sendi, Otot & Pereda Nyeri',
                'kolesterol_jantung_gula' => 'Produk Penjaga Kolesterol, Jantung & Gula Darah',
                'tht_batuk_tidur' => 'Produk Pernapasan, Tenggorokan & Kualitas Tidur',
                'salep_kulit_jerawat' => 'Produk Perawatan Kulit Luar & Kebersihan Kulit',
                'mata_gigi_mulut' => 'Produk Perawatan Mata, Gigi & Mulut',
                'alat_kesehatan_rumah' => 'Alat Kesehatan & Pemantau Kondisi Tubuh Mandiri',
                'ibu_bayi_anak' => 'Produk Kesehatan Ibu & Anak',
            ],
            'makanan_minuman' => [
                'auto' => 'Auto Pilih Raka (Rotasi Semua Kategori Makanan & Minuman)',
                'cemilan_pedas_viral' => 'Camilan & Makanan Ringan',
                'kopi_teh_minuman' => 'Minuman Seduh & Siap Saji',
                'bumbu_praktis' => 'Bumbu Masak & Makanan Praktis',
            ],
            'showcase_produk' => [
                'auto' => 'Auto Pilih Raka (Rotasi Showcase Produk)',
                'bedah_fitur_teknologi' => 'Bedah Fitur, Lapisan & Cara Kerja Produk',
                'promo_peluncuran' => 'Peluncuran & Sorotan Keunggulan Produk',
            ],
            'promo_produk' => [
                'auto' => 'Auto Pilih Raka (Rotasi Poster Promo Produk)',
                'diskon_flash_sale' => 'Penawaran Promo & Paket Hemat',
                'katalog_spesifikasi' => 'Ringkasan Keunggulan & Spesifikasi Produk',
            ],
        ];
    }

    public static function normalizeSubtopicForTopic(string $topicKey, ?string $subtopicKey): string
    {
        $candidate = trim((string) $subtopicKey);
        $valid = self::subtopicsByTopic()[$topicKey] ?? self::subtopicsByTopic()['auto'];
        if ($candidate !== '' && array_key_exists($candidate, $valid)) {
            return $candidate;
        }

        return 'auto';
    }

    /**
     * Deterministically rotate across all concrete sub-topics for a given niche/topic when 'auto' is selected,
     * prioritizing sub-topics that have not been used in recent campaigns so every video explores a fresh organ/disease/problem.
     *
     * @param  array<int, string>  $recentSubtopics
     */
    public static function resolveAutomaticSubtopic(string $topicKey, ?string $subtopicKey, array $recentSubtopics = [], int $seed = 0): string
    {
        $normalized = self::normalizeSubtopicForTopic($topicKey, $subtopicKey);
        if ($normalized !== 'auto') {
            return $normalized;
        }

        $group = self::subtopicsByTopic()[$topicKey] ?? [];
        $concreteKeys = array_values(array_filter(
            array_keys($group),
            static fn(string $k): bool => $k !== 'auto' && $k !== ''
        ));
        if ($concreteKeys === []) {
            return 'auto';
        }

        $recentClean = array_values(array_filter(
            array_map('strval', $recentSubtopics),
            static fn(string $k): bool => $k !== '' && $k !== 'auto'
        ));

        // Khusus sejarah_peristiwa: otomatis selang-seling Nusantara <-> Internasional agar lolos kebijakan anti konten berulang YouTube!
        if ($topicKey === 'sejarah_peristiwa') {
            $intlPool = array_values(array_intersect(['peta_internasional', 'peta_asia_timteng', 'peta_eropa_amerika'], $concreteKeys));
            $nusantaraPool = array_values(array_intersect([
                'peta_jawa',
                'peta_sumatra',
                'peta_kalimantan',
                'peta_sulawesi',
                'peta_papua',
                'peta_bali_nusra',
                'peta_maluku',
                'peta_nusantara_lokal',
            ], $concreteKeys));
            if ($intlPool !== [] && $nusantaraPool !== []) {
                $lastUsed = $recentClean[0] ?? '';
                $preferIntl = $lastUsed !== ''
                    ? in_array($lastUsed, $nusantaraPool, true)
                    : (abs($seed) % 2 === 1);
                $targetPool = $preferIntl ? $intlPool : $nusantaraPool;

                $unusedInPool = array_values(array_diff($targetPool, $recentClean));
                if ($unusedInPool !== []) {
                    return $unusedInPool[abs($seed) % count($unusedInPool)];
                }

                $poolRank = [];
                foreach ($targetPool as $pk) {
                    $pos = array_search($pk, $recentClean, true);
                    $poolRank[$pk] = $pos === false ? 9999 : (int) $pos;
                }
                arsort($poolRank);
                $oldestPoolKeys = array_keys($poolRank);

                return $oldestPoolKeys[0];
            }
        }

        $unusedKeys = array_values(array_diff($concreteKeys, $recentClean));
        if ($unusedKeys !== []) {
            return $unusedKeys[abs($seed) % count($unusedKeys)];
        }

        // All concrete subtopics have been visited at least once: pick least-recently-used!
        $lastSeenRank = [];
        foreach ($concreteKeys as $ck) {
            $pos = array_search($ck, $recentClean, true);
            // $recentClean is ordered newest-first (index 0 = just used), so larger index = older!
            $lastSeenRank[$ck] = $pos === false ? 9999 : (int) $pos;
        }
        arsort($lastSeenRank);
        $oldestKeys = array_keys($lastSeenRank);

        return $oldestKeys[abs($seed) % min(3, count($oldestKeys))];
    }

    public static function subtopicLabel(string $topicKey, string $subtopicKey): string
    {
        $options = self::subtopicsByTopic()[$topicKey] ?? [];
        if (isset($options[$subtopicKey])) {
            return $options[$subtopicKey];
        }

        foreach (self::subtopicsByTopic() as $group) {
            if (isset($group[$subtopicKey])) {
                return $group[$subtopicKey];
            }
        }

        return $subtopicKey === 'auto' || $subtopicKey === ''
            ? 'Auto Pilih Raka'
            : $subtopicKey;
    }

    /**
     * @return array<string, array{topicLabel: string, urlLabel: string, urlPlaceholder: string, uploadLabel: string, uploadHint: string, options: array<int, array{value: string, label: string}>, subtopics: array<string, array<int, array{value: string, label: string}>>}>
     */
    public static function topicsForFrontend(): array
    {
        $allSubtopics = self::subtopicsByTopic();
        $out = [];
        foreach (self::topicsByType() as $type => $meta) {
            $opts = [];
            $subtopicsForType = [];
            foreach ($meta['options'] as $val => $label) {
                $opts[] = [
                    'value' => $val,
                    'label' => $label,
                ];
                $subs = $allSubtopics[$val] ?? $allSubtopics['auto'];
                $subList = [];
                foreach ($subs as $sVal => $sLabel) {
                    $subList[] = [
                        'value' => $sVal,
                        'label' => $sLabel,
                    ];
                }
                $subtopicsForType[$val] = $subList;
            }
            $out[$type] = [
                'topicLabel' => $meta['topic_label'],
                'urlLabel' => $meta['url_label'],
                'urlPlaceholder' => $meta['url_placeholder'],
                'uploadLabel' => $meta['upload_label'],
                'uploadHint' => $meta['upload_hint'],
                'options' => $opts,
                'subtopics' => $subtopicsForType,
            ];
        }

        return $out;
    }

    public static function topicLabel(string $contentType, string $topicKey): string
    {
        $options = self::topicsByType()[$contentType]['options'] ?? [];
        if (isset($options[$topicKey])) {
            return $options[$topicKey];
        }

        foreach (self::topicsByType() as $group) {
            if (isset($group['options'][$topicKey])) {
                return $group['options'][$topicKey];
            }
        }

        return match ($topicKey) {
            'trending_all', 'auto' => 'Auto Riset Raka',
            'cerita_lifestyle' => 'Media Cerita, Quotes & Relatable',
            default => $topicKey,
        };
    }

    public static function normalizeTopicForType(string $contentType, ?string $topicKey): string
    {
        $candidate = trim((string) $topicKey);
        $validOptions = self::topicsByType()[$contentType]['options'] ?? [];
        if ($candidate !== '' && array_key_exists($candidate, $validOptions)) {
            return $candidate;
        }

        return 'auto';
    }

    /**
     * Determine whether the Floor 2 niche is a high-buying-intent educational funnel
     * (pure educational visuals/anatomy paired with a mandatory concrete Shopee product solution).
     */
    public static function isBuyingIntentEduNiche(string $topicKey): bool
    {
        return in_array(trim($topicKey), ['masalah_rumah', 'kesehatan_tubuh'], true);
    }

    /**
     * Determine whether the Floor 2 niche targets long-form Kingdom / Empire history documentaries.
     */
    public static function isKingdomHistoryNiche(string $topicKey, string $subtopicKey = ''): bool
    {
        $niche = trim($topicKey);
        if (in_array($niche, ['kerajaan_indonesia', 'kerajaan_luar_negeri', 'kerajaan_dunia_nusantara'], true)) {
            return true;
        }

        return str_starts_with(trim($subtopicKey), 'kerajaan_');
    }

    /**
     * Determine whether the Floor 2 campaign is a physical/affiliate product showcase vs non-product editorial/genre content.
     */
    public static function isProductCampaign(string $contentType, string $styleKey, string $topicKey, string $contextText = ''): bool
    {
        if ($contentType === 'video_ugc') {
            return true;
        }

        if (in_array($topicKey, ['promo_produk', 'showcase_produk', 'parfum_haircare', 'skincare_beauty', 'mens_lifestyle', 'gadget_aksesoris', 'home_living', 'fashion_ootd', 'kesehatan_herbal', 'olahraga_outdoor', 'makanan_minuman'], true)) {
            return true;
        }

        if (in_array($styleKey, ['img_poster_produk', '3d_precision', '3d_bongkar', '3d_luxury_dark', '3d_code_precision'], true)) {
            return true;
        }

        $haystack = strtolower($contextText);
        if (preg_match('/shopee|tokopedia|tiktok shop|beli produk|keranjang kuning|skincare|sunscreen|serum|promo produk/', $haystack) === 1) {
            return true;
        }

        return false;
    }

    /**
     * Return Floor 2 task stage definitions tailored to content format.
     *
     * @return array<int, array{slug: string, stage: string, title: string}>
     */
    public static function pipelineStages(string $contentType, string $imageRatio = '4:5'): array
    {
        if ($contentType === 'image_design') {
            return [
                ['slug' => 'ugc_strategist', 'stage' => 'planning', 'title' => 'Riset Fakta, Tren Topik & Konsep Slide Visual'],
                ['slug' => 'ugc_script', 'stage' => 'designing', 'title' => 'Menulis Naskah Slide, Copy Headline & Caption Sosmed'],
                ['slug' => 'ugc_producer', 'stage' => 'building', 'title' => "Generate Desain Gambar & Carousel Estetik ({$imageRatio})"],
                ['slug' => 'ugc_reviewer', 'stage' => 'auditing', 'title' => 'Review Estetika, Tipografi & Kesesuaian Topik'],
                ['slug' => 'ugc_qc', 'stage' => 'auditing', 'title' => 'Audit Kepatuhan Platform & Paket Siap Upload'],
            ];
        }

        if ($contentType === 'youtube_long_doc') {
            return [
                ['slug' => 'ugc_strategist', 'stage' => 'planning', 'title' => 'Riset Sejarah / Kasus Terverifikasi, Foto Artefak & Sumber Kredit'],
                ['slug' => 'ugc_script', 'stage' => 'designing', 'title' => 'Menulis Naskah Dokumenter ≥ 8 Menit, Judul & Deskripsi Kredit YouTube'],
                ['slug' => 'ugc_producer', 'stage' => 'building', 'title' => 'Produksi Video 16:9 Animasi 2.5D Hidup + Foto Asli/Artefak + Host ALWI + Thumbnail'],
                ['slug' => 'ugc_reviewer', 'stage' => 'auditing', 'title' => 'Audit Ketat Detail Animasi Hidup, Audio/BGM, Naskah & Durasi ≥ 8 Menit'],
                ['slug' => 'ugc_qc', 'stage' => 'auditing', 'title' => 'Audit Monetisasi YouTube, Kredit Lengkap & Paket Upload YouTube Video'],
            ];
        }

        if ($contentType === 'short_doc_vertical') {
            return [
                ['slug' => 'ugc_strategist', 'stage' => 'planning', 'title' => 'Riset Kasus / Fakta Terverifikasi & Hook Kuat 9:16 (1–2 Menit)'],
                ['slug' => 'ugc_script', 'stage' => 'designing', 'title' => 'Menulis Naskah Padat 60–120 Detik & Caption Kredit Sosmed'],
                ['slug' => 'ugc_producer', 'stage' => 'building', 'title' => 'Produksi Video Vertikal 9:16 Bersih (Tanpa Host & Teks Bawah) + Subtitle'],
                ['slug' => 'ugc_reviewer', 'stage' => 'auditing', 'title' => 'Audit Fakta, Audio/BGM, Frame Bersih Tanpa Host/Sumber & Durasi 1–2 Menit'],
                ['slug' => 'ugc_qc', 'stage' => 'auditing', 'title' => 'Audit Kepatuhan & Paket Upload FB Reels, IG Reels, YT Shorts & TikTok'],
            ];
        }

        if ($contentType === 'animation_kit') {
            return [
                ['slug' => 'ugc_strategist', 'stage' => 'planning', 'title' => 'Riset Topik, Konsep Cerita, Style Kit & Hook Viral'],
                ['slug' => 'ugc_script', 'stage' => 'designing', 'title' => 'Menulis Naskah, Rencana Adegan & Caption Multi-Platform'],
                ['slug' => 'ugc_reviewer', 'stage' => 'designing', 'title' => 'Cek Cepat Naskah & Judul (1× • Tanpa Revisi Visual)'],
                ['slug' => 'ugc_producer', 'stage' => 'building', 'title' => 'Produksi Video Animation Kit Studio Asli (1× Render Final)'],
                ['slug' => 'ugc_qc', 'stage' => 'auditing', 'title' => 'Audit Kepatuhan Platform & Paket Siap Posting (Langsung Final)'],
            ];
        }

        if (in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code'], true)) {
            return [
                ['slug' => 'ugc_strategist', 'stage' => 'planning', 'title' => 'Riset Topik, Cerita, Genre & Konsep Visual'],
                ['slug' => 'ugc_script', 'stage' => 'designing', 'title' => 'Menulis Naskah, Skenario Adegan 9:16 & Caption'],
                ['slug' => 'ugc_producer', 'stage' => 'building', 'title' => 'Produksi Video Animasi 9:16 via Remotion Studio'],
                ['slug' => 'ugc_reviewer', 'stage' => 'auditing', 'title' => 'Review Audio/Suara, Visual Animasi & Kesesuaian Genre'],
                ['slug' => 'ugc_qc', 'stage' => 'auditing', 'title' => 'Audit Kepatuhan Platform & Paket Siap Posting'],
            ];
        }

        return [
            ['slug' => 'ugc_strategist', 'stage' => 'planning', 'title' => 'Riset Produk / Ide Konten, Style & Hook Viral'],
            ['slug' => 'ugc_script', 'stage' => 'designing', 'title' => 'Menulis Naskah, Rencana Adegan 9:16 & Caption Multi-Platform'],
            ['slug' => 'ugc_producer', 'stage' => 'building', 'title' => 'Produksi Video Studio Vertikal 9:16 via AI Motion Studio'],
            ['slug' => 'ugc_reviewer', 'stage' => 'auditing', 'title' => 'Review Audio/Suara, Kesamaan Produk Asli & Kualitas Frame'],
            ['slug' => 'ugc_qc', 'stage' => 'auditing', 'title' => 'Audit Kepatuhan Platform & Paket Siap Posting'],
        ];
    }

    /**
     * Target consumer gender / segment choices for product-focused Floor 2 campaigns.
     *
     * @return array<string, string>
     */
    public static function productAudiences(): array
    {
        return [
            'auto' => 'Campuran / Auto Rotasi (Produk Cowok, Cewek & Unisex)',
            'male' => 'Khusus Produk Cowok (Grooming, Outfit, Parfum & Hobi Pria)',
            'female' => 'Khusus Produk Cewek (Beauty, Hijab & Lifestyle Wanita)',
            'unisex' => 'Unisex / Semua Gender (Gadget, Rumah Tangga, Kuliner)',
        ];
    }

    public static function productAudienceLabel(string $audienceKey): string
    {
        return self::productAudiences()[$audienceKey] ?? self::productAudiences()['auto'];
    }

    public static function resolveAutomaticAudience(string $audienceKey, int $seed = 0): string
    {
        if (in_array($audienceKey, ['male', 'female', 'unisex'], true)) {
            return $audienceKey;
        }

        $cycle = ['male', 'female', 'unisex'];

        return $cycle[abs($seed) % count($cycle)];
    }

    /**
     * Detect whether a subtopic or brief is biologically/exclusively single-gender (e.g. menstruation vs beard/prostate).
     * Returns 'female', 'male', or null when the topic is unisex / general.
     */
    public static function detectSingleGenderTopic(string $subtopic, string $contextText = ''): ?string
    {
        $sub = strtolower(trim($subtopic));
        if ($sub === 'kesehatan_wanita_hormon') {
            return 'female';
        }
        if (in_array($sub, ['stamina_vitalitas_pria', 'mens_lifestyle', 'parfum_maskulin_pria', 'shampo_grooming_pria', 'grooming_parfum_pria', 'outfit_sepatu_pria', 'skincare_pria', 'outfit_pria'], true)) {
            return 'male';
        }

        $ctx = strtolower($contextText);
        if (preg_match('/\b(haid|menstruasi|dismenore|pms|keputihan|hamil|kehamilan|menyusui|nifas|rahim|ovarium|menopause|khusus\s+(?:wanita|cewek|perempuan))\b/u', $ctx) === 1) {
            return 'female';
        }
        if (preg_match('/\b(prostat|jenggot|janggut|kumis|brewok|cukur\s+(?:jenggot|kumis)|vitalitas\s+pria|khusus\s+(?:pria|cowok|laki-laki))\b/u', $ctx) === 1) {
            return 'male';
        }

        return null;
    }

    /**
     * Resolve audience segment cleanly: educational & general health/home/fact topics stay strictly 'unisex'
     * unless biologically specific to one gender (e.g. menstruation or beard/prostate).
     */
    public static function resolveContextualAudience(
        string $contentType,
        string $niche,
        string $subtopic,
        string $audienceKey,
        int $seed = 0,
        string $contextText = ''
    ): string {
        $singleGender = self::detectSingleGenderTopic($subtopic, $contextText);
        if ($singleGender !== null) {
            return $singleGender;
        }

        if ($contentType !== 'video_ugc' && $niche !== 'showcase_produk') {
            return 'unisex';
        }

        return self::resolveAutomaticAudience($audienceKey, $seed);
    }

    /**
     * @return array<string, string>
     */
    public static function voiceOptions(): array
    {
        return [
            'auto' => 'Otomatis (Menyesuaikan Topik / Produk)',
            'random' => 'Acak / Bergantian (Cewek & Cowok)',
            'female' => 'Khusus Suara Cewek (Karakter Cewek)',
            'male' => 'Khusus Suara Cowok (Karakter Cowok)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function elevenLabsFemaleVoices(): array
    {
        return [
            'I7sakys8pBZ1Z5f0UhT9' => 'Putri Maharani (ID) — Hangat, Natural & Storytelling [Library Starter+]',
            'TrU3igk19A4aIUi2GAA2' => 'Velora (ID) — Muda, Hangat & Konversasional [Library Starter+]',
            '4RK3Moe6TpBQ4otXBFtc' => 'Dinah (ID) — Ramah, Jelas & Stabil [Library Starter+]',
            'iWydkXKoiVtvdn4vLKp9' => 'Cahaya (ID) — Cerah, Muda & Engaging [Library Starter+]',
            'o5s6XRBkPSTD4syv6mZg' => 'Arunika (ID) — Pembawa Acara & TV Nasional [Library Starter+]',
            'yLyL4E4r0QfLyYpCwPir' => 'Sikedewi (ID) — Tegas, Jelas & Edukatif [Library Starter+]',
            'vkW2LzXraZVeZ5G7Yv7c' => 'Dila (ID) — Antusias, Review & Promosi [Library Starter+]',
            'U3dExJoUNcmTY5H6GMuG' => 'Maya (ID) — Hangat, Lembut & Tenang [Library Starter+]',
            'cgSgspJ2msm6clMCkdW9' => 'Jessica — Ekspresif, Cerah & Natural Studio [Premade • Free & Berbayar]',
            'EXAVITQu4vr4xnSDxMaL' => 'Sarah — Lembut, Tenang & Storytelling [Premade • Free & Berbayar]',
            'FGY2WhTYpPnrIDTdsKH5' => 'Laura — Antusias & Review Produk [Premade • Free & Berbayar]',
            '21m00Tcm4TlvDq8ikWAM' => 'Rachel — Klasik Jelas & Edukatif [Premade • Free & Berbayar]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function elevenLabsMaleVoices(): array
    {
        return [
            '9xbpr4eAs6X2XRr5hfZ3' => 'Ucan (ID) — Hangat, Santai & Storyteller [Library Starter+]',
            'eESTQeTcGUli0jYysKtx' => 'Senandika (ID) — Muda, Tegas & Jelas [Library Starter+]',
            'WXmGNP5rvPWuO0RYTqfP' => 'Abysa (ID) — Hangat, Netral & Memotivasi [Library Starter+]',
            'zmqLb9Ysr8fUvDD7hXK8' => 'Zan (ID) — Konversasional Natural [Library Starter+]',
            'SCDJ1Fy4al0KS1awS6H9' => 'Satria (ID) — Optimis, Netral & Jelas [Library Starter+]',
            'ZVrEtGeSUGWD8ZxwiQFj' => 'Mogski (ID) — Serius, Tegas & Tajam [Library Starter+]',
            'Ij5fL53dSDi2wO4weHqc' => 'Abay (ID) — Ceria, Enerjik & Upbeat [Library Starter+]',
            'UFHqTMrq8xJwvZqvLPBv' => 'Rijki (ID) — Hangat, Tenang & Jelas [Library Starter+]',
            'RMwK8ThMVBJ6qopVD8K9' => 'Fajar (ID) — Kasual, Santai & Stabil [Library Starter+]',
            '5sa6S1y3Hjwny6ROnxnW' => 'Arianusa (ID) — Narator Indonesia Standar [Library Starter+]',
            'KCiLcCPs7bkrLUKGPXsU' => 'Ujang (ID) — Lembut & Kalem Berlogat Jawa [Library Starter+]',
            'iXU0mLW4S1QJu3df6t39' => 'Riandi (ID) — Kasual & Ekspresif [Library Starter+]',
            'q8qwd1jY2jS3AWOBeq25' => 'Pratama (ID) — Tenang, Jelas & Berwibawa [Library Starter+]',
            'GrxM8OEUWBzyFR2xP2Qd' => 'Agus (ID) — Narator Pria Indonesia Natural [Library Starter+]',
            'nPczCjzI2devNBz1zQrb' => 'Brian — Dalam, Hangat & Berwibawa [Premade • Free & Berbayar]',
            'pNInz6obpgDQGcFmaJgB' => 'Adam — Tegas, Jelas & Horor/Fakta [Premade • Free & Berbayar]',
            'iP95p4xoKVk53GoZ742B' => 'Chris — Santai & Kasual Review [Premade • Free & Berbayar]',
            'onwK4e9ZLuTAKqWW03F9' => 'Daniel — Presenter Berita & Fakta [Premade • Free & Berbayar]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function allVoiceCharacters(): array
    {
        return ['auto' => 'Otomatis (Sesuai Pengaturan Studio / Topik)']
            + self::elevenLabsFemaleVoices()
            + self::elevenLabsMaleVoices();
    }

    public static function resolveGenderFromCharacter(string $voiceCharacter, string $fallbackGender = 'auto'): string
    {
        if (array_key_exists($voiceCharacter, self::elevenLabsMaleVoices())) {
            return 'male';
        }
        if (array_key_exists($voiceCharacter, self::elevenLabsFemaleVoices())) {
            return 'female';
        }

        return $fallbackGender;
    }

    /**
     * @return array<string, string>
     */
    public static function subtitleStyles(): array
    {
        return [
            'auto' => 'Otomatis (Menyesuaikan Tema & Style)',
            'karaoke_gold' => 'Kapsul Gelap + Sorot Gold (Klasik Rapi)',
            'karaoke_green' => 'Sorot Pill Hijau Tanpa Kotak (Storytelling 2D Viral)',
            'clean_shadow' => 'Minimalis Tanpa Kotak (Clean Sinematik)',
            'tiktok_pop' => 'Pop Kuning Bold (Enerjik / Kontras Tinggi)',
            'glass_frosted' => 'Editorial Obsidian + Aksen Emas',
            'neon_cyber' => 'Neon Cyan HUD (Tech / Gaming / AI)',
            'editorial_paper' => 'Kartu Arsip Krem + Serif (Sejarah / Dokumenter)',
            'none' => 'Tanpa Subtitle (Khusus Dokumenter Panjang / VO Jelas)',
        ];
    }

    public static function resolveSubtitleStyle(string $subtitleStyle, string $styleKey = '', string $contentType = '', string $context = ''): string
    {
        if ($contentType === 'youtube_long_doc' || $styleKey === '25d_dokumenter_alwi' || $styleKey === '2d_metafora_bisu' || $styleKey === '3d_metafora_bisu') {
            return 'none';
        }
        $hayPre = strtolower("{$styleKey} {$contentType} {$context}");
        if (str_contains($hayPre, 'metafora_bisu') || str_contains($hayPre, 'cerita_bisu_metafora')) {
            return 'none';
        }
        if ($subtitleStyle !== '' && $subtitleStyle !== 'auto' && array_key_exists($subtitleStyle, self::subtitleStyles())) {
            return $subtitleStyle;
        }
        $hay = strtolower("{$styleKey} {$contentType} {$context}");
        if (str_contains($hay, 'cerita_akar') || str_contains($hay, 'parabel')) {
            return 'karaoke_green';
        }
        if (str_contains($hay, 'blueprint') || str_contains($hay, 'terminal') || str_contains($hay, 'precision') || str_contains($hay, 'ketik') || str_contains($hay, 'titik') || str_contains($hay, 'teknologi')) {
            return 'neon_cyber';
        }
        if (str_contains($hay, 'arsip') || str_contains($hay, 'kliping') || str_contains($hay, 'sejarah') || str_contains($hay, 'paperworld') || str_contains($hay, 'hikayat') || str_contains($hay, 'pusaka') || str_contains($hay, 'konglo') || str_contains($hay, 'tajuk') || str_contains($hay, 'batin')) {
            return 'editorial_paper';
        }
        if (str_contains($hay, 'pelita') || str_contains($hay, 'cinestory') || str_contains($hay, 'anime') || str_contains($hay, 'horor') || str_contains($hay, 'senyap') || str_contains($hay, 'teduh') || str_contains($hay, 'hening') || str_contains($hay, 'temaram') || str_contains($hay, 'pendar') || str_contains($hay, 'pikto') || str_contains($hay, 'suar') || str_contains($hay, 'lilin') || str_contains($hay, 'lawas') || str_contains($hay, 'jelaga') || str_contains($hay, 'chronicle') || str_contains($hay, 'palung')) {
            return 'clean_shadow';
        }
        if (str_contains($hay, 'lantang') || str_contains($hay, 'impact') || str_contains($hay, 'racun') || str_contains($hay, 'promo') || str_contains($hay, 'tarkam') || str_contains($hay, 'tipikal') || str_contains($hay, 'nekat') || str_contains($hay, 'kotak') || str_contains($hay, 'mabar') || str_contains($hay, 'cuan') || str_contains($hay, 'babad')) {
            return 'tiktok_pop';
        }

        return 'karaoke_gold';
    }

    /**
     * Automatically derive a synchronized niche/topic from chosen content format, visual style, and context.
     */
    public static function resolveAutomaticNiche(string $contentType, string $styleKey, string $contextText = ''): string
    {
        $haystack = strtolower(trim($contextText));
        if (in_array($contentType, ['youtube_long_doc', 'short_doc_vertical'], true)) {
            if ($haystack !== '' && preg_match('/kerajaan|kekaisaran|kesultanan|dinasti|majapahit|sriwijaya|mataram|kutai|singasari|pajajaran|samudera pasai|demak|gowa|ternate|tidore|mongol|ottoman|utsmaniyah|romawi|bizantium|mughal|persia|firaun|mesir kuno|shogun|joseon|khmer|angkor|qin|ming|tang|qing|inca|aztec/', $haystack) === 1) {
                if (preg_match('/indonesia|nusantara|majapahit|sriwijaya|mataram|kutai|singasari|pajajaran|tarumanegara|samudera pasai|demak|banten|aceh|gowa|ternate|tidore|jawa|sumatra|kalimantan|sulawesi/', $haystack) === 1) {
                    return 'kerajaan_indonesia';
                }

                return 'kerajaan_luar_negeri';
            }

            return 'kasus_misteri_nyata';
        }
        if ($haystack !== '') {
            if (preg_match('/sepak bola|sepakbola|timnas|stadion|liga inggris|liga champions|piala dunia|kartu merah|penalti|kiper|striker|badminton|bulu tangkis|motogp|ufc|tinju|olimpiade|tarkam|olahraga/', $haystack) === 1) {
                return match ($contentType) {
                    'video_ugc' => 'olahraga_outdoor',
                    default => 'olahraga_sport',
                };
            }
            if (preg_match('/sakit gigi|asam lambung|gerd|maag|kesemutan|insomnia|leher kaku|nyeri lutut|bau mulut|ketombe|kolesterol|asam urat|diabetes|gula darah|ginjal|liver|perlemakan hati|wasir|ambeien|sinus|batuk|vertigo|eksim|panu|jamur kulit|anemia|sinyal tubuh|penyakit|kesehatan|obat |salep /', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code'], true) ? 'kesehatan_tubuh' : 'kesehatan_herbal';
            }
            if (preg_match('/kerak panci|wastafel|mampet|kecoa|jamur tembok|kloset|tungau|bau got|masalah rumah|trik rumah|resik rumah|cek rumah/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code'], true) ? 'masalah_rumah' : 'home_living';
            }
            if (preg_match('/parfum|perfume|edp|cologne|body mist|shampo|shampoo|conditioner|hair tonic|ketombe|rambut rontok/', $haystack) === 1) {
                return 'parfum_haircare';
            }
            if (preg_match('/skincare|serum|moisturizer|sunscreen|lip|makeup|glowing|kecantikan/', $haystack) === 1) {
                return 'skincare_beauty';
            }
            if (preg_match('/tws|gadget|laptop|keyboard|kamera|hp |iphone|powerbank|elektronik/', $haystack) === 1) {
                return 'gadget_aksesoris';
            }
            if (preg_match('/panci|dapur|rak|kamar|lampu|blender|home|rumah/', $haystack) === 1) {
                return 'home_living';
            }
            if (preg_match('/hijab|gamis|baju|jaket|sepatu|tas |fashion|ootd/', $haystack) === 1) {
                return 'fashion_ootd';
            }
            if (preg_match('/psikologi|overthinking|kepribadian|mental|burnout|emosi|introvert|ekstrovert/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'image_design'], true)
                    ? 'psikologi_perilaku'
                    : 'auto';
            }
            if (preg_match('/cerita bisu|metafora bisu|tanpa vo|tanpa suara|animasi bisu|silent animation|meter semangat|kapurnama/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d_code'], true)
                    ? 'cerita_bisu_metafora'
                    : 'auto';
            }
            if (preg_match('/parabel|motivasi|perjuangan|pantang menyerah|disiplin|inspirasi/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'image_design'], true)
                    ? 'motivasi_inspirasi'
                    : 'auto';
            }
            if (preg_match('/fb pro|facebook pro|mode profesional|iklan in-stream|bintang facebook|\bkpm\b|konten tidak asli|monetisasi facebook|gaji fb|dasbor profesional|w-8ben|payout facebook/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'image_design'], true)
                    ? 'edukasi_fb_pro'
                    : 'auto';
            }
            if (preg_match('/konten kreator|tips kreator|edukasi konten|edukasi kreator|fyp|hashtag|hastag|algoritma|retensi|watch time|\bctr\b|thumbnail|hook 3 detik|views mentok|jam upload|durasi ideal|durasi video|repurpose|ngonten|monetisasi/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'image_design'], true)
                    ? 'edukasi_kreator'
                    : 'auto';
            }
            if (preg_match('/tips|edukasi|belajar|pengetahuan|cara kerja|produktif/', $haystack) === 1) {
                return in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'image_design'], true)
                    ? 'edukasi_tips'
                    : 'auto';
            }
            if (preg_match('/bisnis|cuan|saham|karir|marketing/', $haystack) === 1) {
                return match ($contentType) {
                    'image_design' => 'bisnis_ekonomi',
                    'animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code' => 'bisnis_keuangan',
                    default => 'auto',
                };
            }
            if (preg_match('/drama|konflik|pengkhianatan|cerita|quote|relatable|horor|kopi|hidup|malam|senja|batin/', $haystack) === 1) {
                return match ($contentType) {
                    'image_design' => str_contains($haystack, 'drama') ? 'cerita_drama' : 'quotes_cerita',
                    'animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code' => 'cerita_drama',
                    default => 'auto',
                };
            }
        }

        if ($contentType === 'image_design') {
            return match ($styleKey) {
                'img_poster_produk' => 'promo_produk',
                'img_sport_statistik' => 'olahraga_sport',
                'img_carousel_tips', 'img_infografis' => 'edukasi_tips',
                'img_trivia_fakta' => 'fakta_berita',
                'img_komik_meme' => 'komedi_meme',
                'img_story_cerita', 'img_quote_minimal', 'img_kliping_zine' => 'quotes_cerita',
                default => 'auto',
            };
        }

        if (in_array($contentType, ['animation_2d', 'animation_2d_code'], true)) {
            return match ($styleKey) {
                '2d_code_anatomi', '2d_tubuh', '2d_cair' => 'kesehatan_tubuh',
                '2d_code_rumah' => 'masalah_rumah',
                '2d_taktik_sport', '2d_code_taktik_sport' => 'olahraga_sport',
                '2d_pelita', '2d_senyap', '2d_merinding', '2d_lawas', '2d_suar', '2d_lilin', '2d_jelaga' => 'mistis_horor',
                '2d_flatlife', '2d_mabar' => 'komedi_parodi',
                '2d_arsip', '2d_hikayat', '2d_babad', '2d_peta' => 'sejarah_peristiwa',
                '2d_cuan', '2d_konglo' => 'bisnis_keuangan',
                '2d_metafora_bisu' => 'cerita_bisu_metafora',
                '2d_cerita_akar', '2d_pikto', '2d_hening', '2d_temaram', '2d_piksel' => 'motivasi_inspirasi',
                '2d_sketsa', '2d_batin', '2d_teduh', '2d_pendar', '2d_lidi' => 'psikologi_perilaku',
                '2d_angka', '2d_papan' => 'edukasi_tips',
                '2d_terminal', '2d_orbit', '2d_semesta', '2d_blueprint', '2d_midnight' => 'teknologi_sains',
                '2d_lantang', '2d_geometrik', '2d_tajuk', '2d_titik', '2d_miniatur', '2d_code_infografis' => 'fakta_berita',
                '2d_kliping', '2d_kaset', '2d_anime_lofi', '2d_lempung', '2d_chat', '2d_code_komik' => 'cerita_drama',
                default => 'auto',
            };
        }

        if ($contentType === 'animation_3d_code') {
            return match ($styleKey) {
                '3d_code_anatomi' => 'kesehatan_tubuh',
                '3d_code_rumah', '3d_code_rancang' => 'masalah_rumah',
                '3d_code_stadion_taktik', '3d_code_tarkam' => 'olahraga_sport',
                '3d_code_sejarah', '3d_code_pusaka', '3d_code_chronicle', '3d_code_worldforge', '3d_code_lidi' => 'sejarah_peristiwa',
                '3d_code_sains', '3d_code_ulik', '3d_code_infrastruktur', '3d_code_bedah', '3d_code_bongkar', '3d_code_innerworks', '3d_code_timeforge', '3d_code_buildforge', '3d_code_palung' => 'teknologi_sains',
                '3d_code_rintis', '3d_code_skala' => 'bisnis_keuangan',
                '3d_code_precision' => 'showcase_produk',
                '3d_code_tipikal', '3d_code_nekat', '3d_code_cerdik', '3d_code_kotak', '3d_code_negeri' => 'fakta_berita',
                '3d_metafora_bisu' => 'cerita_bisu_metafora',
                '3d_code_character_flow', '3d_code_cinestory', '3d_code_ketik' => 'motivasi_inspirasi',
                '3d_code_paperworld', '3d_code_voxelverse', '3d_code_pixelstory', '3d_code_panelverse', '3d_code_storybook' => 'cerita_drama',
                default => 'auto',
            };
        }

        if ($contentType === 'animation_3d') {
            return match ($styleKey) {
                '3d_stadion_taktik', '3d_tarkam' => 'olahraga_sport',
                '3d_precision', '3d_bongkar', '3d_luxury_dark' => 'showcase_produk',
                '3d_cinestory', '3d_storybook', '3d_panelverse', '3d_paperworld' => 'cerita_drama',
                '3d_miniatur', '3d_clay_lempung', '3d_voxelverse', '3d_character_flow' => 'fakta_berita',
                default => 'auto',
            };
        }

        return 'auto';
    }

    /**
     * Deterministically resolve 'auto' style to the best-fitting concrete style for the chosen format, niche, and subtopic,
     * preserving any explicitly chosen style key 100% untouched.
     */
    public static function resolveAutomaticStyle(
        string $contentType,
        string $styleKey,
        string $niche,
        string $subtopic = '',
        string $contextText = '',
        int $seed = 0
    ): string {
        $validStyles = self::stylesByType()[$contentType] ?? [];
        if ($styleKey !== '' && $styleKey !== 'auto' && isset($validStyles[$styleKey])) {
            return $styleKey;
        }

        $hay = strtolower("{$subtopic} {$contextText}");
        $pick = static function (array $pool) use ($validStyles, $seed): string {
            $filtered = array_values(array_filter($pool, static fn(string $k): bool => isset($validStyles[$k])));
            if ($filtered === []) {
                return 'auto';
            }

            return $filtered[abs($seed) % count($filtered)];
        };

        if ($contentType === 'animation_3d_code') {
            if ($niche === 'olahraga_sport') {
                if (str_contains($hay, 'lucu') || str_contains($hay, 'blunder') || str_contains($hay, 'kocak') || str_contains($hay, 'absurd') || str_contains($hay, 'parodi') || str_contains($hay, 'tarkam')) {
                    return '3d_code_tarkam';
                }
                if (str_contains($hay, 'rekor') || str_contains($hay, 'statistik')) {
                    return $pick(['3d_code_stadion_taktik', '3d_code_skala']);
                }

                return '3d_code_stadion_taktik';
            }

            return match ($niche) {
                'kesehatan_tubuh' => '3d_code_anatomi',
                'masalah_rumah' => $pick(['3d_code_rumah', '3d_code_rancang', '3d_code_ulik']),
                'sejarah_peristiwa' => $pick(['3d_code_pusaka', '3d_code_chronicle', '3d_code_worldforge', '3d_code_sejarah', '3d_code_lidi']),
                'teknologi_sains' => $pick(['3d_code_ulik', '3d_code_innerworks', '3d_code_bongkar', '3d_code_timeforge', '3d_code_palung', '3d_code_sains']),
                'bisnis_keuangan' => $pick(['3d_code_rintis', '3d_code_skala', '3d_code_buildforge']),
                'fakta_berita' => $pick(['3d_code_skala', '3d_code_bedah', '3d_code_infrastruktur', '3d_code_cerdik', '3d_code_negeri']),
                'komedi_parodi' => $pick(['3d_code_tipikal', '3d_code_nekat', '3d_code_kotak', '3d_code_tarkam']),
                'mistis_horor' => $pick(['3d_code_palung', '3d_code_pusaka', '3d_code_cinestory']),
                'cerita_bisu_metafora' => '3d_metafora_bisu',
                'motivasi_inspirasi' => $pick(['3d_code_character_flow', '3d_code_cinestory', '3d_code_ketik', '3d_code_storybook']),
                'psikologi_perilaku' => $pick(['3d_code_character_flow', '3d_code_cinestory', '3d_code_lidi', '3d_code_ketik']),
                'edukasi_kreator', 'edukasi_fb_pro' => $pick(['3d_code_skala', '3d_code_cerdik', '3d_code_ulik', '3d_code_innerworks']),
                'edukasi_tips' => $pick(['3d_code_ulik', '3d_code_cerdik', '3d_code_skala', '3d_code_innerworks']),
                'cerita_drama' => $pick(['3d_code_cinestory', '3d_code_voxelverse', '3d_code_paperworld', '3d_code_pixelstory', '3d_code_storybook', '3d_code_panelverse']),
                'showcase_produk' => $pick(['3d_code_precision', '3d_code_bongkar', '3d_code_innerworks']),
                default => $pick(['3d_code_anatomi', '3d_code_rumah', '3d_code_stadion_taktik', '3d_code_ulik', '3d_code_skala']),
            };
        }

        if (in_array($contentType, ['animation_2d', 'animation_2d_code'], true)) {
            $sportKey = $contentType === 'animation_2d_code' ? '2d_code_taktik_sport' : '2d_taktik_sport';
            if ($niche === 'olahraga_sport') {
                if (str_contains($hay, 'rekor') || str_contains($hay, 'statistik')) {
                    return $pick([$sportKey, '2d_geometrik', '2d_titik']);
                }
                if (str_contains($hay, 'sejarah') || str_contains($hay, 'asal')) {
                    return $pick([$sportKey, '2d_arsip', '2d_babad']);
                }

                return $sportKey;
            }

            return match ($niche) {
                'kesehatan_tubuh' => $contentType === 'animation_2d_code'
                    ? $pick(['2d_code_anatomi', '2d_tubuh', '2d_cair'])
                    : $pick(['2d_tubuh', '2d_cair']),
                'masalah_rumah' => $contentType === 'animation_2d_code'
                    ? $pick(['2d_code_rumah', '2d_blueprint'])
                    : '2d_blueprint',
                'mistis_horor' => $pick(['2d_pelita', '2d_senyap', '2d_merinding', '2d_lawas', '2d_suar', '2d_lilin', '2d_jelaga']),
                'sejarah_peristiwa', 'politik_geopolitik' => $pick(['2d_arsip', '2d_hikayat', '2d_peta', '2d_babad', '2d_konglo']),
                'bisnis_keuangan', 'bisnis_ekonomi' => $pick(['2d_cuan', '2d_geometrik', '2d_konglo', '2d_tajuk', '2d_titik']),
                'teknologi_sains' => $pick(['2d_blueprint', '2d_terminal', '2d_orbit', '2d_semesta', '2d_angka', '2d_papan', '2d_midnight']),
                'cerita_bisu_metafora' => '2d_metafora_bisu',
                'motivasi_inspirasi' => $pick(['2d_cerita_akar', '2d_hening', '2d_pikto', '2d_temaram', '2d_teduh', '2d_pendar', '2d_piksel']),
                'psikologi_perilaku' => $pick(['2d_sketsa', '2d_batin', '2d_lidi', '2d_teduh', '2d_pendar', '2d_pikto', '2d_flatlife']),
                'edukasi_kreator', 'edukasi_fb_pro' => $pick(['2d_papan', '2d_angka', '2d_sketsa', '2d_code_infografis', '2d_lantang', '2d_flatlife', '2d_miniatur']),
                'edukasi_tips' => $pick(['2d_papan', '2d_angka', '2d_sketsa', '2d_blueprint', '2d_miniatur', '2d_code_infografis', '2d_flatlife']),
                'komedi_parodi' => $pick(['2d_duel_diorama', '2d_flatlife', '2d_mabar', '2d_cuan', '2d_kliping']),
                'duel_100_vs_100' => '2d_duel_diorama',
                'fakta_berita' => $pick(['2d_tajuk', '2d_geometrik', '2d_titik', '2d_kliping', '2d_miniatur', '2d_lantang']),
                'cerita_drama' => $pick(['2d_cerita_akar', '2d_code_komik', '2d_chat', '2d_teduh', '2d_pendar', '2d_kaset', '2d_lempung', '2d_anime_lofi']),
                'kenangan_masa_kecil' => $pick(['2d_cerita_akar', '2d_teduh', '2d_anime_lofi', '2d_pendar', '2d_kaset']),
                default => 'auto',
            };
        }

        if ($contentType === 'animation_kit') {
            return match ($niche) {
                'edukasi_tips' => $pick(['ak_style_whiteboard', 'ak_style_chalkboard', 'ak_style_paperclip', 'ak_style_2_5d', 'ak_style_3d']),
                'edukasi_anak' => $pick(['ak_style_3d', 'ak_style_claymation', 'ak_style_2_5d', 'ak_style_popup', 'ak_style_minecraft', 'ak_style_roblox', 'ak_style_comic']),
                'edukasi_kreator', 'edukasi_fb_pro' => $pick(['ak_style_kinetic', 'ak_style_whiteboard', 'ak_style_retro_os', 'ak_style_2_5d', 'ak_style_comic']),
                'kesehatan_tubuh' => $pick(['ak_style_3d', 'ak_style_2_5d', 'ak_style_paperclip', 'ak_style_whiteboard']),
                'masalah_rumah' => $pick(['ak_style_blueprint', 'ak_style_3d', 'ak_style_voxel', 'ak_style_2_5d']),
                'olahraga_sport' => $pick(['ak_style_2_5d', 'ak_style_comic', 'ak_style_pixel', 'ak_style_3d']),
                'psikologi_perilaku' => $pick(['ak_style_2_5d', 'ak_style_cloud', 'ak_style_brush', 'ak_style_whiteboard', 'ak_style_lightbox']),
                'bisnis_keuangan' => $pick(['ak_style_kinetic', 'ak_style_paperclip', 'ak_style_whiteboard', 'ak_style_2_5d']),
                'showcase_produk' => $pick(['ak_style_3d', 'ak_style_blueprint', 'ak_style_kinetic', 'ak_style_claymation']),
                'sejarah_peristiwa', 'politik_geopolitik' => $pick(['ak_style_2_5d', 'ak_style_popup', 'ak_style_ukiyoe', 'ak_style_voxel']),
                'teknologi_sains' => $pick(['ak_style_blueprint', 'ak_style_retro_os', 'ak_style_voxel', 'ak_style_paperclip']),
                'mistis_horor' => $pick(['ak_style_noir', 'ak_style_ps1', 'ak_style_manga']),
                'komedi_parodi' => $pick(['ak_style_2_5d', 'ak_style_roblox', 'ak_style_comic', 'ak_style_pixel']),
                'cerita_drama', 'kenangan_masa_kecil' => $pick(['ak_style_2_5d', 'ak_style_3d', 'ak_style_claymation', 'ak_style_lightbox', 'ak_style_brush']),
                'motivasi_inspirasi' => $pick(['ak_style_2_5d', 'ak_style_3d', 'ak_style_cloud', 'ak_style_lightbox', 'ak_style_brush']),
                default => $pick(['ak_style_3d', 'ak_style_2_5d', 'ak_style_claymation', 'ak_style_minecraft', 'ak_style_comic', 'ak_style_whiteboard']),
            };
        }

        if ($contentType === 'animation_3d' && $niche === 'olahraga_sport') {
            return (str_contains($hay, 'lucu') || str_contains($hay, 'blunder') || str_contains($hay, 'parodi'))
                ? '3d_tarkam'
                : '3d_stadion_taktik';
        }

        if ($contentType === 'image_design' && $niche === 'olahraga_sport') {
            return 'img_sport_statistik';
        }
        if ($contentType === 'image_design' && in_array($niche, ['edukasi_kreator', 'edukasi_fb_pro'], true)) {
            return $pick(['img_carousel_tips', 'img_infografis']);
        }

        if ($contentType === 'video_ugc' && $niche === 'olahraga_outdoor') {
            return 'ugc_sport_action';
        }

        return 'auto';
    }

    /**
     * @return array<string, string>
     */
    public static function imageRatios(): array
    {
        return [
            '4:5' => '4:5 Portrait Feed / Carousel (IG & TikTok Photo)',
            '1:1' => '1:1 Square Feed / Poster Katalog',
            '9:16' => '9:16 Vertical Story / Reels Cover',
            '16:9' => '16:9 Landscape YouTube Panjang (1920×1080)',
        ];
    }

    /**
     * Return all valid style keys across every content type (plus legacy aliases).
     *
     * @return array<int, string>
     */
    public static function allStyleKeys(): array
    {
        $keys = ['ugc_review', 'problem_solution', 'unboxing_racun', 'before_after', 'storytelling'];
        foreach (self::stylesByType() as $group) {
            foreach (array_keys($group) as $key) {
                if (!in_array($key, $keys, true)) {
                    $keys[] = $key;
                }
            }
        }

        return $keys;
    }

    /**
     * Flatten styles per type for frontend JSON dropdowns.
     *
     * @return array<string, array<int, array{value: string, label: string, guide: string}>>
     */
    public static function stylesForFrontend(): array
    {
        $out = [];
        foreach (self::stylesByType() as $type => $styles) {
            $list = [];
            foreach ($styles as $key => $meta) {
                $list[] = [
                    'value' => $key,
                    'label' => $meta['label'],
                    'guide' => $meta['guide'],
                ];
            }
            $out[$type] = $list;
        }

        return $out;
    }

    public static function styleLabel(string $contentType, string $styleKey): string
    {
        $group = self::stylesByType()[$contentType] ?? [];
        if (isset($group[$styleKey])) {
            return $group[$styleKey]['label'];
        }

        foreach (self::stylesByType() as $styles) {
            if (isset($styles[$styleKey])) {
                return $styles[$styleKey]['label'];
            }
        }

        return $styleKey;
    }

    public static function styleGuide(string $contentType, string $styleKey): string
    {
        $group = self::stylesByType()[$contentType] ?? [];
        if (isset($group[$styleKey])) {
            return $group[$styleKey]['guide'];
        }

        foreach (self::stylesByType() as $styles) {
            if (isset($styles[$styleKey])) {
                return $styles[$styleKey]['guide'];
            }
        }

        return 'Riset gaya visual terbaik terlebih dahulu lalu hasilkan karya estetik & tajam berbahasa Indonesia.';
    }

    /**
     * Resolve Indonesian neural TTS voice ID based on manual selection or automatic product gender detection.
     */
    public static function resolveNeuralVoice(string $voiceMode, string $contextText = '', ?int $sequenceIndex = null): string
    {
        if ($voiceMode === 'female' || $voiceMode === 'id-ID-GadisNeural') {
            return 'id-ID-GadisNeural';
        }

        if ($voiceMode === 'male' || $voiceMode === 'id-ID-ArdiNeural') {
            return 'id-ID-ArdiNeural';
        }

        if ($voiceMode === 'random') {
            if ($sequenceIndex !== null) {
                $dayParity = abs(crc32(now()->toDateString())) % 2;

                return (($sequenceIndex + $dayParity) % 2 === 0)
                    ? 'id-ID-GadisNeural'
                    : 'id-ID-ArdiNeural';
            }

            return random_int(0, 1) === 1 ? 'id-ID-ArdiNeural' : 'id-ID-GadisNeural';
        }

        $haystack = strtolower($contextText);

        $maleScore = 0;
        $femaleScore = 0;

        foreach ([
            'barber',
            'pomade',
            'brewok',
            'jenggot',
            'kumis',
            'pria',
            'cowok',
            'laki',
            'men ',
            "men's",
            'grooming',
            'shaver',
            'cukur',
            'bengkel',
            'otomotif',
            'motor',
            'mobil',
            'oli ',
            'velg',
            'helm ',
            'gaming',
            'mechanical keyboard',
            'pancing',
            'jaket pria',
            'kemeja pria',
            'mens_lifestyle',
            'skincare_pria',
            'outfit_pria',
            'parfum_maskulin_pria',
            'shampo_grooming_pria',
            'grooming_parfum_pria',
            'outfit_sepatu_pria',
            'sport_gym_outdoor',
            'produk cowok',
            'khusus pria',
            'khusus cowok',
        ] as $kw) {
            if (str_contains($haystack, $kw)) {
                $maleScore++;
            }
        }

        foreach ([
            'wanita',
            'cewek',
            'perempuan',
            'hijab',
            'gamis',
            'mukena',
            'skincare',
            'serum',
            'lip ',
            'lipstick',
            'liptint',
            'cushion',
            'blush',
            'maskara',
            'glowing',
            'makeup',
            'make up',
            'kecantikan',
            'beauty',
            'dress',
            'blouse',
            'tas wanita',
            'heels',
            'feminine',
            'ibu ',
            'bunda',
            'dapur',
            'panci',
            'air fryer',
        ] as $kw) {
            if (str_contains($haystack, $kw)) {
                $femaleScore++;
            }
        }

        if ($maleScore > $femaleScore) {
            return 'id-ID-ArdiNeural';
        }
        if ($femaleScore > $maleScore) {
            return 'id-ID-GadisNeural';
        }
        if ($sequenceIndex !== null) {
            return (abs($sequenceIndex) % 2 === 1) ? 'id-ID-ArdiNeural' : 'id-ID-GadisNeural';
        }

        return 'id-ID-GadisNeural';
    }
}
