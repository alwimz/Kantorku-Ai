#!/usr/bin/env python3
"""
Render 2 Complete End-to-End Tutorial Videos for SkripsiLab AI:
- Straight (Lurus) crisp framing with smooth camera zoom-in/out & pan
- 100% synced ElevenLabs voiceover (Kantorku AI pool) + Studio SFX + Ducked BGM
- Super detailed Workspace Bab I-V generation walkthrough
- Natural, engaging Indonesian script (tidak kaku)
"""
import argparse
import os
import subprocess
import sys

sys.path.insert(0, "/opt/homebrew/var/www/kantor-ai/scripts")
import skripsilab_cinema_promo as engine

CAP_BASE = "/Users/muhalwisyahrir/.gemini/antigravity/brain/763e179a-3751-42dc-825b-ff5bc93710bf/scratch/skripsilab-captures"
OUT_DIR = "/opt/homebrew/var/www/skripsi Ai/storage/app/marketing/cinema-25d"


def cap(day, name):
    return os.path.join(CAP_BASE, f"day{day}", name)


TUTORIALS = {
    "tutorial1": {
        "slug": "tutorial-lengkap-1-skripsi-dari-nol-sampai-sidang",
        "out_file": os.path.join(OUT_DIR, "TUTORIAL-LENGKAP-1-Skripsi-Dari-Nol-Sampai-Sidang.mp4"),
        "voice": "female",
        "bgm": "bgm_tech_synth.wav",
        "badge_top": "TUTORIAL LENGKAP · DARI NOL SAMPAI SIDANG",
        "hook": "Cara Bikin Skripsi Bab I–V Otomatis di SkripsiLab AI!",
        "cta_text": "Cobain langsung di skripsilabai.com",
        "steps_bar": ["1. Judul", "2. Workspace", "3. Bab I–V", "4. Export", "5. Jurnal", "6. Sidang"],
        "scenes": [
            {
                "step_index": 0,
                "badge": "STEP 1 · CARI JUDUL GRATIS TANPA LOGIN",
                "title": "Mulai dari Cari 3 Ide Judul Siap ACC",
                "subtitle": "Ketik topik, jurusan & metode — langsung dapat 3 judul spesifik",
                "url_display": "skripsilabai.com/#coba-judul",
                "before": cap(1, "day1_s0_before.png"),
                "after": cap(1, "day1_s0_after.png"),
                "click_x": 0.78,
                "click_y": 0.614,
                "zoom_max": 1.54,
                "highlights": [
                    "✓ Gratis Tanpa Login · Langsung Dapat 3 Judul Spesifik",
                    "✓ Lengkap Contoh Rumusan Masalah Siap Ajukan ke Dosen",
                ],
                "beats": [
                    (
                        "Bingung mulai skripsi dari mana? Ini tutorial lengkap pakai SkripsiLab AI dari nol sampai siap sidang. Pertama, buka skripsilabai dot com, isi topik, jurusan, sama metode penelitianmu, lalu klik Buat Tiga Ide Judul.",
                        "Buka skripsilabai.com, isi topik, jurusan & metode, lalu klik Buat 3 Ide Judul.",
                    ),
                    (
                        "Nggak nyampe sepuluh detik, langsung keluar tiga judul yang udah spesifik banget lengkap sama rumusan masalahnya. Gratis, bahkan belum perlu login dulu.",
                        "Kurang dari 10 detik, keluar 3 judul spesifik + contoh rumusan masalah!",
                    ),
                ],
            },
            {
                "step_index": 1,
                "badge": "STEP 2 · WORKSPACE PENULISAN BAB I–V",
                "title": "Klik 'Susun Skripsi (Bab I–V)' di Workspace",
                "subtitle": "Semua struktur naskah dari Sampul sampai Daftar Pustaka tertata di sidebar kiri",
                "url_display": "skripsilabai.com/project/workspace",
                "before": cap(1, "day1_s3_before.png"),
                "after": cap(1, "day1_s3_after.png"),
                "click_x": 0.115,
                "click_y": 0.78,
                "zoom_max": 1.58,
                "highlights": [
                    "✓ Struktur Lengkap: Sampul, Bab I–V, Daftar Pustaka & Lampiran",
                    "✓ 1 Klik 'Susun Skripsi (Bab I–V)' — AI Tulis Berurutan Otomatis",
                ],
                "beats": [
                    (
                        "Nah ini bagian paling penting, masuk ke Workspace Penulisan. Lihat di sidebar kiri, semua struktur mulai dari Sampul, Bab satu sampai Bab lima, sampai Daftar Pustaka udah siap. Kamu cukup klik tombol biru Susun Skripsi Bab satu sampai lima ini.",
                        "Di sidebar kiri struktur Bab I–V sudah siap, tinggal klik Susun Skripsi (Bab I–V).",
                    ),
                    (
                        "AI langsung nulis tiap bab secara berurutan dan detail, mulai dari Latar Belakang, Identifikasi Masalah, Tinjauan Pustaka, sampai kesimpulan lengkap dengan kutipan ilmiah asli.",
                        "AI langsung menyusun Bab I–V secara detail, lengkap dengan kutipan ilmiah asli!",
                    ),
                ],
            },
            {
                "step_index": 2,
                "badge": "STEP 3 · AUTO-FORMAT A4 & REVISI SUB-BAB",
                "title": "Format Margin 4-4-3-3 & Revisi Per Sub-Bab",
                "subtitle": "Times New Roman 12pt, Spasi 1,5 & Halaman Romawi otomatis rapi tanpa edit manual",
                "url_display": "skripsilabai.com/project/workspace",
                "before": cap(4, "day4_s0_before.png"),
                "after": cap(4, "day4_s0_after.png"),
                "click_x": 0.115,
                "click_y": 0.89,
                "zoom_max": 1.52,
                "highlights": [
                    "✓ Otomatis A4 · Margin 4-4-3-3 cm · Times New Roman · Spasi 1,5",
                    "✓ Ada Fitur 'Buka Revisi' Per Sub-Bab Tanpa Rusak Bab Lain",
                ],
                "beats": [
                    (
                        "Enaknya lagi, kamu nggak perlu begadang ngatur format Word manual. Cek di pojok kiri bawah ini, kertas A4 margin empat empat tiga tiga, font Times New Roman, sama spasi satu koma lima udah otomatis rapi.",
                        "Margin 4-4-3-3 cm, Times New Roman & spasi 1,5 sudah otomatis rapi di sini!",
                    ),
                    (
                        "Kalau nanti ada coretan revisi dari dosen pembimbing, tinggal klik Buka Revisi di kanan atas, kamu bisa perbaiki per sub-bab dengan cepat tanpa ngerusak susunan bab lainnya.",
                        "Ada revisi dosen? Tinggal klik Buka Revisi per sub-bab tanpa rusak bab lain!",
                    ),
                ],
            },
            {
                "step_index": 3,
                "badge": "STEP 4 · DAFTAR PUSTAKA & EXPORT WORD / PDF",
                "title": "Daftar Pustaka Ber-DOI & Download Word/PDF",
                "subtitle": "Semua referensi nyambung otomatis, tinggal 1 klik export file siap cetak",
                "url_display": "skripsilabai.com/project/export",
                "before": cap(4, "day4_s1_before.png"),
                "after": cap(4, "day4_s1_after.png"),
                "click_x": 0.062,
                "click_y": 0.96,
                "zoom_max": 1.56,
                "highlights": [
                    "✓ Daftar Pustaka APA 7th Otomatis Lengkap Link DOI Aktif",
                    "✓ Export 1 Klik ke Word (.docx) & PDF (.pdf) Siap Bimbingan",
                ],
                "beats": [
                    (
                        "Kalau semua bab dan Daftar Pustaka ber-DOI udah dicek, tinggal arahkan ke pojok kiri bawah lalu klik tombol Download Word atau PDF.",
                        "Semua bab & Daftar Pustaka beres? Tinggal klik Download Word (.docx) atau PDF!",
                    ),
                    (
                        "File dokumennya langsung jadi format A4 yang rapi, lengkap dengan logo kampus dan daftar isi otomatis, tinggal kirim atau cetak buat bimbingan.",
                        "File Word & PDF langsung rapi format A4, siap cetak buat bimbingan dosen!",
                    ),
                ],
            },
            {
                "step_index": 4,
                "badge": "STEP 5 · CARI JURNAL SINTA & SCOPUS UNLIMITED",
                "title": "Cari Jurnal Asli Ber-DOI & Unduh PDF",
                "subtitle": "Aman dari revisi sitasi fiktif — gratis unlimited di semua paket",
                "url_display": "skripsilabai.com/app/journals",
                "before": cap(2, "day2_s0_before.png"),
                "after": cap(2, "day2_s0_after.png"),
                "click_x": 0.899,
                "click_y": 0.421,
                "zoom_max": 1.52,
                "highlights": [
                    "✓ Database Jurnal Indonesia (SINTA) & Internasional (Scopus)",
                    "✓ Unduh PDF Asli + Salin Sitasi APA 7th Sekali Klik",
                ],
                "beats": [
                    (
                        "Mau nambah referensi jurnal asli biar aman pas dosen ngecek DOI? Masuk menu Cari Jurnal, ketik variabel skripsimu, lalu klik Cari Jurnal.",
                        "Masuk menu Cari Jurnal, ketik variabel skripsimu, lalu klik Cari Jurnal.",
                    ),
                    (
                        "Langsung muncul artikel Sinta dan Scopus asli lengkap tombol unduh PDF dan salin sitasi APA sekali klik. Fitur ini gratis unlimited lho!",
                        "Muncul artikel SINTA & Scopus asli + unduh PDF & salin sitasi gratis unlimited!",
                    ),
                ],
            },
            {
                "step_index": 5,
                "badge": "STEP 6 · PPT SIDANG & SIMULASI PENGUJI AI",
                "title": "Bikin PPT Sidang & Latihan Jawab Penguji",
                "subtitle": "Generate slide otomatis 13 tema + simulasi tanya jawab lengkap kisi-kisi",
                "url_display": "skripsilabai.com/app/defense",
                "before": cap(5, "day5_s0_before.png"),
                "after": cap(5, "day5_s1_after.png"),
                "click_x": 0.282,
                "click_y": 0.238,
                "zoom_max": 1.48,
                "highlights": [
                    "✓ Generate PPT Sidang Otomatis dari Isi Skripsimu (13 Tema)",
                    "✓ Simulasi Dosen Penguji AI + Kisi-kisi Jawaban Biar Nggak Blank",
                ],
                "beats": [
                    (
                        "Terakhir buat persiapan sidang, kamu bisa bikin PPT sidang otomatis dari isi skripsimu dengan tiga belas pilihan tema, terus lanjut ke menu Simulasi Sidang.",
                        "Bikin PPT sidang otomatis 13 tema, lalu latihan di menu Simulasi Sidang AI!",
                    ),
                    (
                        "Dosen penguji AI bakal ngasih pertanyaan tajam sesuai isi Bab satu sampai Bab lima lengkap sama kisi-kisi jawabannya. Yuk cobain langsung di skripsilabai dot com!",
                        "Pertanyaan penguji AI sesuai isi skripsimu + kisi-kisi! Cobain di skripsilabai.com!",
                    ),
                ],
            },
        ],
    },
    "tutorial2": {
        "slug": "tutorial-lengkap-2-workspace-bab-olah-data-dan-10-tools",
        "out_file": os.path.join(OUT_DIR, "TUTORIAL-LENGKAP-2-Workspace-Bab-Olah-Data-10-Tools.mp4"),
        "voice": "male",
        "bgm": "bgm_upbeat.wav",
        "badge_top": "TUTORIAL LENGKAP · WORKSPACE & 10 TOOLS",
        "hook": "Bedah Lengkap Workspace SkripsiLab AI: Generate Bab, Olah Data & 10 Tools!",
        "cta_text": "Langsung coba gratis di skripsilabai.com",
        "steps_bar": ["1. Judul", "2. Bab I–V", "3. Jurnal", "4. SPSS", "5. Sidang", "6. Tools"],
        "scenes": [
            {
                "step_index": 0,
                "badge": "STEP 1 · DASHBOARD & CARI 10 JUDUL UNLIMITED",
                "title": "Eksplor 10 Ide Judul Langsung di Dashboard",
                "subtitle": "Pilih topik, metodologi & jurusan — tinggal klik Gunakan Judul",
                "url_display": "skripsilabai.com/app/dashboard",
                "before": cap(1, "day1_s2_before.png"),
                "after": cap(1, "day1_s2_after.png"),
                "click_x": 0.83,
                "click_y": 0.48,
                "zoom_max": 1.50,
                "highlights": [
                    "✓ Cari Ide Judul Unlimited di Dalam Dashboard Workspace",
                    "✓ 1 Klik 'Gunakan Judul' Langsung Bikin Proyek Bab I–V",
                ],
                "beats": [
                    (
                        "Biar ngerjain skripsi nggak makan waktu berbulan-bulan, yuk kita bedah lengkap semua fitur di dalam Workspace SkripsiLab AI. Pertama, di menu Cari Judul, isi topik dan metodologi, lalu klik Temukan Sepuluh Judul.",
                        "Di dashboard Cari Judul, isi topik & metode, lalu klik Temukan 10 Judul.",
                    ),
                    (
                        "Langsung keluar sepuluh rekomendasi judul terstruktur sesuai jurusanmu. Tinggal klik Gunakan Judul buat langsung masuk ke ruang penulisan.",
                        "Keluar 10 judul terstruktur — tinggal klik Gunakan Judul ke Workspace!",
                    ),
                ],
            },
            {
                "step_index": 1,
                "badge": "STEP 2 · GENERATE BAB I–V DETAIL DI WORKSPACE",
                "title": "Generate Bab I–V Detail & Format A4 Otomatis",
                "subtitle": "Susun berurutan dari Sampul, Bab I–V, Revisi Sub-bab sampai Export Word/PDF",
                "url_display": "skripsilabai.com/project/workspace",
                "before": cap(1, "day1_s3_before.png"),
                "after": cap(1, "day1_s3_after.png"),
                "click_x": 0.115,
                "click_y": 0.78,
                "zoom_max": 1.58,
                "highlights": [
                    "✓ 1 Klik 'Susun Skripsi (Bab I–V)' — Tersusun Detail & Sistematis",
                    "✓ Margin 4-4-3-3 cm, Times New Roman & Export Word (.docx) / PDF",
                ],
                "beats": [
                    (
                        "Masuk ke Workspace Penulisan, ini tempat semua bab skripsimu dikerjakan. Di panel kiri udah ada Sampul, Bab satu sampai Bab lima, Lampiran, sampai menu Revisi. Tinggal klik tombol Susun Skripsi Bab satu sampai lima.",
                        "Di Workspace Penulisan, tinggal klik tombol Susun Skripsi (Bab I–V) ini.",
                    ),
                    (
                        "Sistem langsung nyusun setiap bab secara rinci sesuai struktur akademik kampus, lengkap sama format A4 margin empat empat tiga tiga yang siap langsung diekspor ke Word atau PDF.",
                        "Tiap bab tersusun detail format A4 4-4-3-3 & siap ekspor ke Word atau PDF!",
                    ),
                ],
            },
            {
                "step_index": 2,
                "badge": "STEP 3 · SIMPAN JURNAL DOI KE DAFTAR PUSTAKA",
                "title": "Cari Jurnal Ber-DOI & Simpan ke Proyek",
                "subtitle": "Referensi SINTA & Scopus otomatis masuk ke Daftar Pustaka skripsimu",
                "url_display": "skripsilabai.com/app/journals",
                "before": cap(2, "day2_s1_before.png"),
                "after": cap(2, "day2_s2_after.png"),
                "click_x": 0.53,
                "click_y": 0.56,
                "zoom_max": 1.50,
                "highlights": [
                    "✓ Jurnal SINTA & Internasional Terverifikasi DOI Asli",
                    "✓ Klik 'Simpan ke Proyek' — Otomatis Masuk Daftar Pustaka",
                ],
                "beats": [
                    (
                        "Supaya sitasimu seratus persen valid, masuk ke menu Cari Jurnal buat nyari jurnal Sinta dan Scopus asli, terus tinggal klik tombol Simpan ke Proyek.",
                        "Cari jurnal SINTA & Scopus ber-DOI asli, lalu klik Simpan ke Proyek.",
                    ),
                    (
                        "Otomatis semua artikel yang kamu pilih langsung tersusun rapi di halaman Daftar Pustaka proyek skripsimu lengkap sama link DOI aktif.",
                        "Referensi langsung tersusun rapi di Daftar Pustaka lengkap link DOI aktif!",
                    ),
                ],
            },
            {
                "step_index": 3,
                "badge": "STEP 4 · OLAH DATA STATISTIK & PARAFRASE",
                "title": "Olah Data Bab IV (SPSS) & Parafrase Akademik",
                "subtitle": "Hitung uji statistik lengkap interpretasi + ubah kalimat jadi bahasa ilmiah natural",
                "url_display": "skripsilabai.com/app/olah-data",
                "before": cap(6, "day6_s0_before.png"),
                "after": cap(6, "day6_s0_after.png"),
                "click_x": 0.109,
                "click_y": 0.463,
                "zoom_max": 1.48,
                "highlights": [
                    "✓ Olah Data Statistik Lengkap Interpretasi Siap Masuk Bab IV",
                    "✓ Parafrase Akademik Anti-Kaku Tanpa Mengubah Makna Ilmiah",
                ],
                "beats": [
                    (
                        "Pusing ngolah data Bab empat atau nurunin kemiripan teks? Di sidebar kiri udah tersedia fitur Olah Data Statistik dan Parafrase Akademik.",
                        "Pusing Bab IV atau cek kemiripan? Pakai Olah Data & Parafrase Akademik!",
                    ),
                    (
                        "Cukup masukkan data atau paragrafmu, langsung keluar hasil uji statistik plus penjelasan lengkapnya, sekaligus bantu ngerapihin kalimat biar lebih ilmiah dan natural.",
                        "Langsung keluar hasil uji statistik + interpretasi & parafrase yang natural!",
                    ),
                ],
            },
            {
                "step_index": 4,
                "badge": "STEP 5 · PPT SIDANG & SIMULASI PENGUJI AI",
                "title": "Siapin Slide Sidang & Latihan Tanya Jawab",
                "subtitle": "Export .pptx rapi + simulasi pertanyaan dosen penguji sesuai isi skripsimu",
                "url_display": "skripsilabai.com/app/defense",
                "before": cap(5, "day5_s1_before.png"),
                "after": cap(5, "day5_s1_after.png"),
                "click_x": 0.889,
                "click_y": 0.781,
                "zoom_max": 1.48,
                "highlights": [
                    "✓ Simulasi Penguji AI Mengacu Langsung ke Bab I–V Skripsimu",
                    "✓ Dilengkapi Kisi-kisi Jawaban & Skor Evaluasi Per Pertanyaan",
                ],
                "beats": [
                    (
                        "Sebelum maju sidang, jangan lupa latihan dulu di menu Simulasi Sidang. Jawab pertanyaan penguji AI yang dibuat khusus dari isi skripsimu, lalu klik Simpan dan Pertanyaan Berikutnya.",
                        "Latihan di Simulasi Sidang AI sesuai isi skripsimu, lalu klik Simpan Jawaban.",
                    ),
                    (
                        "Setiap pertanyaan dilengkapi kisi-kisi dan skor evaluasi, jadi pas hari H kamu udah jauh lebih tenang dan nggak gampang blank di depan dosen penguji.",
                        "Ada kisi-kisi & skor evaluasi — hari H sidang makin tenang dan siap jawab!",
                    ),
                ],
            },
            {
                "step_index": 5,
                "badge": "STEP 6 · BONUS 10 TOOLS MAHASISWA GRATIS",
                "title": "10 Tools Mahasiswa Lengkap dalam 1 Web",
                "subtitle": "PDF ↔ Word, Gabung/Pisah PDF, Kompres File, Hapus BG & Kalkulator Slovin",
                "url_display": "skripsilabai.com/tools",
                "before": cap(6, "day6_s1_before.png"),
                "after": cap(6, "day6_s1_after.png"),
                "click_x": 0.52,
                "click_y": 0.34,
                "zoom_max": 1.46,
                "highlights": [
                    "✓ Konversi PDF ⇄ Word, Gabung/Pisah PDF, Kompres & Flowchart AI",
                    "✓ Kalkulator Sampel Slovin & Hitung Kata — Semua Gratis di Browser",
                ],
                "beats": [
                    (
                        "Dan bonusnya, ada sepuluh Tools Mahasiswa gratis di satu tempat. Mulai dari konversi PDF ke Word, gabung dan pisah PDF, kompres file, sampai kalkulator sampel Slovin.",
                        "Bonus 10 Tools Mahasiswa gratis: PDF ⇄ Word, Gabung PDF, Kompres & Slovin!",
                    ),
                    (
                        "Semuanya beres di satu workspace tanpa perlu pindah-pindah web lain. Yuk langsung cobain gratis sekarang di skripsilabai dot com!",
                        "Semua beres dalam 1 web! Cobain gratis sekarang di skripsilabai.com!",
                    ),
                ],
            },
        ],
    },
}


def render_tutorial(mode_key, refresh_vo=True):
    cfg = TUTORIALS[mode_key]
    work_dir = os.path.join(CAP_BASE, f"_{mode_key}_work")
    os.makedirs(work_dir, exist_ok=True)
    el_cfg = engine.get_elevenlabs_config()

    print(f"\n=== Rendering Full Tutorial: {mode_key} ({cfg['slug']}) ===")
    voice_clips = []
    sfx_events = []
    timeline_scenes = []

    cursor_t = 0.85
    sfx_events.append({"file": "sfx_whoosh.wav", "time": 0.58, "volume": 0.40})

    for s_idx, sc in enumerate(cfg["scenes"]):
        sc_start = cursor_t
        if s_idx > 0:
            sfx_events.append({"file": "sfx_whip_whoosh.wav", "time": max(0.0, sc_start - 0.16), "volume": 0.34})

        beats_out = []
        for b_idx, (say_text, cap_text) in enumerate(sc["beats"]):
            wav_path = os.path.join(work_dir, f"s{s_idx}_b{b_idx}.wav")
            dur = engine.synthesize_tts_segment(
                say_text,
                wav_path,
                el_cfg=el_cfg,
                voice_gender=cfg["voice"],
                use_elevenlabs=True,
                force_refresh=refresh_vo,
            )
            b_start = cursor_t + 0.14
            b_end = b_start + dur
            voice_clips.append({"wav": wav_path, "start": b_start, "end": b_end})
            beats_out.append(
                {
                    "start": round(b_start, 3),
                    "end": round(b_end, 3),
                    "caption": cap_text,
                    "words": engine.build_word_timings(cap_text, b_start, dur),
                }
            )
            cursor_t = b_end + 0.22

        sc_end = max(sc_start + 4.5, cursor_t + 0.35)
        cursor_t = sc_end

        # 100% SYNCED CLICK: triggers right as Beat 1 finishes describing the button/action!
        click_local_t = round(max(1.4, (beats_out[0]["end"] - sc_start) - 0.10), 3)
        zoom_sfx_t = sc_start + max(0.35, click_local_t - 0.72)
        click_sfx_t = sc_start + click_local_t
        reveal_sfx_t = click_sfx_t + 0.14
        pop_sfx_t = sc_start + 0.55

        sfx_events.append({"file": "sfx_soft_pop.wav", "time": pop_sfx_t, "volume": 0.26})
        sfx_events.append({"file": "sfx_scan_tech.wav", "time": zoom_sfx_t, "volume": 0.22})
        sfx_events.append({"file": "sfx_metallic_click.wav", "time": click_sfx_t, "volume": 0.48})
        sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": reveal_sfx_t, "volume": 0.32})

        timeline_scenes.append(
            {
                "step_index": sc["step_index"],
                "badge": sc["badge"],
                "title": sc["title"],
                "subtitle": sc["subtitle"],
                "url_display": sc["url_display"],
                "highlights": sc["highlights"],
                "before_uri": engine.img_to_data_uri(sc["before"]),
                "after_uri": engine.img_to_data_uri(sc["after"]),
                "click_x": sc["click_x"],
                "click_y": sc["click_y"],
                "zoom_max": sc.get("zoom_max", 1.52),
                "click_local_t": click_local_t,
                "start": round(sc_start, 3),
                "end": round(sc_end, 3),
                "beats": beats_out,
            }
        )

    total_duration = round(cursor_t + 0.9, 3)
    sfx_events.append({"file": "sfx_success_fanfare.wav", "time": max(0.5, total_duration - 1.3), "volume": 0.30})

    mixed_m4a = os.path.join(work_dir, "mixed_audio.m4a")
    print(f"  -> Mixing {len(voice_clips)} ElevenLabs VO clips + {len(sfx_events)} SFX + {cfg['bgm']} ({total_duration:.1f}s)...")
    engine.mix_cinema_audio(voice_clips, sfx_events, total_duration, cfg["bgm"], mixed_m4a)

    logo_uri = engine.img_to_data_uri(os.path.join(engine.SKRIPSI_ROOT, "public/images/logo.png"))
    html_path = os.path.join(work_dir, "scene_tutorial.html")
    engine.generate_cinema_html(cfg, timeline_scenes, logo_uri, total_duration, html_path)

    os.makedirs(os.path.dirname(cfg["out_file"]), exist_ok=True)
    print(f"  -> Rendering 1080x1920 30fps MP4 -> {cfg['out_file']}...")
    subprocess.run(
        [
            "node",
            engine.RENDER_HTML_MJS,
            "--html",
            html_path,
            "--output",
            cfg["out_file"],
            "--audio",
            mixed_m4a,
            "--duration",
            f"{total_duration:.3f}",
            "--width",
            "1080",
            "--height",
            "1920",
            "--fps",
            "30",
        ],
        check=True,
    )
    print(f"  -> DONE! {cfg['out_file']} ({os.path.getsize(cfg['out_file']) / (1024*1024):.2f} MB)")


if __name__ == "__main__":
    p = argparse.ArgumentParser()
    p.add_argument("--mode", required=True, choices=["tutorial1", "tutorial2"])
    p.add_argument("--reuse-vo", action="store_true")
    args = p.parse_args()
    render_tutorial(args.mode, refresh_vo=not args.reuse_vo)
