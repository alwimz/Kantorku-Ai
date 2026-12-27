#!/usr/bin/env python3
"""
Fast QC Inspector for Floor 2 Videos (Tari).
Verifies 9:16 resolution, audio stream sync, layout cleanliness flags,
and extracts 4 visual frames into `docs/qc-frames/` for Tari to inspect via `read_file`.
"""
import argparse
import hashlib
import json
import os
import re
import shutil
import subprocess
from pathlib import Path


def find_bin(name: str) -> str:
    env_override = os.environ.get(f"{name.upper()}_PATH", "")
    for candidate in (env_override, shutil.which(name) or "", f"/opt/homebrew/bin/{name}", f"/usr/local/bin/{name}", name):
        if candidate and (candidate == name or os.path.isfile(candidate)):
            return candidate
    return name


def main() -> int:
    parser = argparse.ArgumentParser(description="Inspect Floor 2 MP4 quality & extract QC frames")
    parser.add_argument("--workspace", required=True)
    parser.add_argument("--video", default="public/videos/ugc-final.mp4")
    args = parser.parse_args()

    ws = Path(args.workspace).resolve()
    mp4 = Path(args.video) if os.path.isabs(args.video) else (ws / args.video)
    if not mp4.is_file():
        print(json.dumps({"ok": False, "error": f"Video tidak ditemukan: {mp4}"}))
        return 1

    ffprobe = find_bin("ffprobe")
    ffmpeg = find_bin("ffmpeg")

    probe = subprocess.run(
        [ffprobe, "-v", "error", "-show_streams", "-show_format", "-of", "json", str(mp4)],
        capture_output=True,
        text=True,
        check=True,
    )
    info = json.loads(probe.stdout)
    streams = info.get("streams", [])
    v_stream = next((s for s in streams if s.get("codec_type") == "video"), None)
    a_stream = next((s for s in streams if s.get("codec_type") == "audio"), None)

    v_dur = float(v_stream.get("duration") or info.get("format", {}).get("duration") or 0) if v_stream else 0.0
    a_dur = float(a_stream.get("duration") or v_dur) if a_stream else 0.0
    width = int(v_stream.get("width") or 0) if v_stream else 0
    height = int(v_stream.get("height") or 0) if v_stream else 0

    plan_path = ws / "docs" / "UGC_VIDEO_PLAN.json"
    plan = json.loads(plan_path.read_text(encoding="utf-8")) if plan_path.is_file() else {}
    target_dur = float(plan.get("duration") or 0)

    qc_dir = ws / "docs" / "qc-frames"
    qc_dir.mkdir(parents=True, exist_ok=True)
    for old_f in qc_dir.glob("frame-*.jpg"):
        old_f.unlink(missing_ok=True)

    raw_timings = plan.get("scene_timings") if isinstance(plan.get("scene_timings"), list) else []
    raw_scenes = plan.get("scenes") if isinstance(plan.get("scenes"), list) else []

    # Account for prepended 0.60s intro thumbnail cover if already embedded so extracted QC frames always align with exact VO scene midpoints!
    cover_offset = 0.0
    embed_marker_path = ws / "public" / "videos" / ".thumb-embedded.json"
    if embed_marker_path.is_file():
        try:
            cover_offset = float(json.loads(embed_marker_path.read_text(encoding="utf-8")).get("cover_sec") or 0.0)
        except Exception:
            cover_offset = 0.0
    if cover_offset <= 0.01 and raw_timings and isinstance(raw_timings[-1], dict):
        expected_audio_dur = float(plan.get("audio_duration_seconds") or raw_timings[-1].get("end") or 0.0)
        if expected_audio_dur > 5.0 and (v_dur - expected_audio_dur) >= 0.45:
            cover_offset = round(min(1.0, max(0.0, v_dur - expected_audio_dur)), 3)

    timestamps: list[float] = []
    if len(raw_timings) >= 4 and v_dur > 2.0:
        for st in raw_timings:
            if not isinstance(st, dict):
                continue
            s_val = float(st.get("start") or 0.0) + cover_offset
            e_val = float(st.get("end") or (float(st.get("start") or 0.0) + float(st.get("duration") or 5.0))) + cover_offset
            mid = min(max(0.4, v_dur - 0.35), max(0.35, s_val + (e_val - s_val) * 0.52))
            timestamps.append(mid)
    elif len(raw_scenes) >= 4 and v_dur > 4.0:
        avail_dur = max(2.0, v_dur - cover_offset)
        step = avail_dur / len(raw_scenes)
        timestamps = [min(v_dur - 0.35, max(0.4, cover_offset + (i + 0.52) * step)) for i in range(len(raw_scenes))]
    if not timestamps:
        timestamps = [min(v_dur - 0.35, cover_offset + 1.5), max(2.5, v_dur * 0.35), max(4.0, v_dur * 0.65), max(1.0, v_dur - 1.5)]

    extracted = []
    for idx, ts in enumerate(timestamps, start=1):
        out_jpg = qc_dir / f"frame-{idx}.jpg"
        subprocess.run(
            [ffmpeg, "-y", "-ss", f"{ts:.2f}", "-i", str(mp4), "-frames:v", "1", "-q:v", "3", str(out_jpg)],
            capture_output=True,
            check=False,
        )
        if out_jpg.is_file():
            extracted.append(str(out_jpg.relative_to(ws)))
    custom_scene = ws / "docs" / "CustomMotionScene.jsx"
    custom_code = custom_scene.read_text(encoding="utf-8") if custom_scene.is_file() else ""
    scene3d_html = ws / "docs" / "Scene3D.html"
    scene3d_code = scene3d_html.read_text(encoding="utf-8") if scene3d_html.is_file() else ""
    scene2d_html = ws / "docs" / "Scene2D.html"
    scene2d_code = scene2d_html.read_text(encoding="utf-8") if scene2d_html.is_file() else ""

    is_landscape_16_9 = (
        str(plan.get("content_type") or plan.get("format") or "").strip().lower() == "youtube_long_doc"
        or str(plan.get("aspect_ratio") or plan.get("image_aspect_ratio") or "").strip() == "16:9"
    )
    issues = []
    if is_landscape_16_9:
        min_yt_dur = max(478.0, target_dur - 12.0) if target_dur > 480.0 else 478.0
        if width <= height or width < 1280:
            issues.append(f"Resolusi YouTube Panjang bukan 16:9 landscape layak tayang ({width}x{height})")
        if v_dur < min_yt_dur:
            issues.append(f"Durasi video dokumenter YouTube ({v_dur:.1f}s) di bawah batas minimal {int(round(min_yt_dur))}s")
        if scene2d_code:
            if "2.5D Studio" in scene2d_code or "2.5D Non-Grafis Studio" in scene2d_code:
                issues.append("Scene2D.html masih menampilkan teks teknis '2.5D Studio' di layar (wajib cukup 'ANIMASI ILUSTRASI' saja)")
            if "REKONSTRUKSI NON-GRAFIS • AMAN TAYANG" in scene2d_code:
                issues.append("Scene2D.html memakai kotak teks teknis 'REKONSTRUKSI NON-GRAFIS' alih-alih adegan ilustrasi nyata")
            if re.search(r"#host-wrap\s*\{[^}]*border\s*:\s*[1-9]", scene2d_code, re.S):
                issues.append("Host ALWI (#host-wrap) masih memakai bingkai/border kotak (wajib floating transparan tanpa kotak)")
        plan_scenes = plan.get("scenes") if isinstance(plan, dict) else None
        if isinstance(plan_scenes, list) and v_dur >= 478.0 and len(plan_scenes) < 30:
            issues.append(f"Jumlah beat/scene terlalu sedikit ({len(plan_scenes)} scene untuk {v_dur:.0f}s) — wajib 40-60 beat (8-15s/beat) dengan 1 audio per beat agar 100% sinkron")
    elif height <= width or width < 540:
        issues.append(f"Resolusi bukan 9:16 portrait layak tayang ({width}x{height})")
    if a_stream is None:
        issues.append("Audio stream tidak ditemukan (video bisu)")
    if v_dur > 0 and abs(v_dur - a_dur) > 1.0:
        issues.append(f"Durasi video ({v_dur:.2f}s) dan audio ({a_dur:.2f}s) tidak selaras")
    if custom_scene.is_file() and "active_chunk" not in custom_code and "subtitle_chunks" not in custom_code:
        issues.append("CustomMotionScene.jsx tidak memakai prop subtitle_chunks/active_chunk dari WordBoundary TTS")

    # Single-pass audio loudness + silence gate (volumedetect + silencedetect with -vn)
    mean_vol_db = None
    max_vol_db = None
    if a_stream is not None:
        audio_qc_proc = subprocess.run(
            [
                ffmpeg,
                "-hide_banner",
                "-vn",
                "-i",
                str(mp4),
                "-af",
                "volumedetect,silencedetect=noise=-42dB:d=1.8",
                "-f",
                "null",
                "-",
            ],
            capture_output=True,
            text=True,
            check=False,
        )
        qc_stderr = audio_qc_proc.stderr or ""
        m_mean = re.search(r"mean_volume:\s*(-?\d+(?:\.\d+)?)\s*dB", qc_stderr)
        m_max = re.search(r"max_volume:\s*(-?\d+(?:\.\d+)?)\s*dB", qc_stderr)
        if m_mean:
            mean_vol_db = float(m_mean.group(1))
            if mean_vol_db < -21.5:
                issues.append(f"Volume audio terlalu pelan (mean_volume {mean_vol_db:.1f} dB < -21.5 dB)")
            elif mean_vol_db > -10.5:
                issues.append(f"Volume audio terlalu keras/over (mean_volume {mean_vol_db:.1f} dB)")
        if m_max:
            max_vol_db = float(m_max.group(1))
            if max_vol_db > -0.2:
                issues.append(f"Audio berpotensi clipping (max_volume {max_vol_db:.1f} dB)")

        for sm in re.finditer(r"silence_start:\s*(\d+(?:\.\d+)?)", qc_stderr):
            s_start = float(sm.group(1))
            if v_dur > 6.0 and 0.8 < s_start < (v_dur - 4.0):
                issues.append(f"Ada jeda hening panjang di tengah narasi mulai detik {s_start:.1f}s")
                break

    if target_dur >= 10.0 and v_dur < (target_dur - 1.5):
        issues.append(f"Durasi video ({v_dur:.1f}s) di bawah durasi minimal yang dipilih ({target_dur:.0f}s)")

    # Scene visual completeness, diversity & script quality gates
    scenes = plan.get("scenes") if isinstance(plan.get("scenes"), list) else []
    content_type = str(plan.get("content_type") or "").strip()
    if content_type in ("video_ugc", "animation_3d"):
        if not scenes:
            issues.append(f"Mode {content_type} wajib memiliki daftar scenes di UGC_VIDEO_PLAN.json")
        else:
            missing_scene_imgs = []
            for idx, sc in enumerate(scenes, start=1):
                raw_rel = str(sc.get("image_path") or "").strip() if isinstance(sc, dict) else ""
                if not raw_rel:
                    missing_scene_imgs.append(f"scene #{idx} (image_path kosong)")
                    continue
                cand_img = Path(raw_rel) if os.path.isabs(raw_rel) else (ws / raw_rel)
                if not cand_img.is_file() or cand_img.stat().st_size == 0:
                    missing_scene_imgs.append(f"scene #{idx} ({raw_rel} tidak ditemukan)")
            if missing_scene_imgs:
                issues.append(
                    f"Mode {content_type} wajib memiliki image_path nyata yang ada di disk untuk setiap adegan ("
                    + ", ".join(missing_scene_imgs)
                    + ")"
                )

    scene_paths = [str(s.get("image_path") or "").strip() for s in scenes if isinstance(s, dict) and str(s.get("image_path") or "").strip()]
    unique_scene_hashes = set()
    for rel in scene_paths:
        cand = Path(rel) if os.path.isabs(rel) else (ws / rel)
        if cand.is_file():
            unique_scene_hashes.add(hashlib.sha1(cand.read_bytes()).hexdigest())
    if len(scenes) >= 3 and len(scene_paths) >= 3 and len(unique_scene_hashes) <= 1:
        issues.append("Seluruh scene mendaur ulang 1 file gambar yang sama (wajib buat aset visual berbeda tiap scene)")
    elif len(scene_paths) >= 2 and len(unique_scene_hashes) < len(scene_paths):
        issues.append(
            f"Ada scene yang mendaur ulang gambar duplikat ({len(unique_scene_hashes)} gambar unik untuk {len(scene_paths)} adegan); setiap adegan WAJIB punya gambar unik berbeda (`scene-1`..`scene-{len(scene_paths)}`)"
        )

    raw_scene_hits = []
    for idx, sc in enumerate(scenes, start=1):
        if not isinstance(sc, dict):
            continue
        rel = str(sc.get("image_path") or "").strip().replace("\\", "/")
        if rel and (
            rel.startswith("docs/product-assets/")
            or "/product-assets/" in rel
            or rel.startswith("docs/client-attachments/")
            or "/client-attachments/" in rel
        ):
            raw_scene_hits.append(f"scene #{idx} ({rel})")
    if raw_scene_hits:
        issues.append(
            "Scene menempel foto/banner produk mentah langsung tanpa diproses UGC/3D/2D via image-generator ("
            + ", ".join(raw_scene_hits)
            + "); WAJIB proses semua scene ke `docs/scenes/scene-*.png` dengan foto produk hanya sebagai reference_images"
        )

    plan_style = str(plan.get("style_key") or "").strip().lower()
    plan_style_lower = plan_style
    plan_genre_lower = str(plan.get("genre") or plan.get("ugc_niche") or "").strip().lower()
    is_silent_visual = bool(
        plan.get("no_voiceover") is True
        or str(plan.get("voice_mode") or "").strip().lower() == "none"
        or plan_style_lower in ("2d_metafora_bisu", "3d_metafora_bisu")
        or plan_genre_lower == "cerita_bisu_metafora"
    )
    vo_text = str(plan.get("voiceover_text") or "").strip()
    if is_silent_visual:
        if len(scenes) < 4:
            issues.append("Mode cerita bisu tanpa VO (2d_metafora_bisu) wajib memiliki minimal 4 adegan visual bersambung di scenes[]")
        ending_quote = str(plan.get("ending_quote") or "").strip()
        if len(ending_quote) < 8:
            issues.append("Mode cerita bisu tanpa VO (2d_metafora_bisu) wajib mengisi ending_quote (1 kalimat penutup menyentuh) di UGC_VIDEO_PLAN.json")
    elif len(vo_text) < 20:
        issues.append("voiceover_text di UGC_VIDEO_PLAN.json kosong atau terlalu pendek")
    else:
        # Full Script <-> VO <-> Scene Timings <-> Timeline Sync Gate
        def _norm_sync(txt: str) -> str:
            cleaned = re.sub(r"\[[^\]]+\]", " ", str(txt or ""))
            return re.sub(r"\s+", " ", cleaned).strip().lower()

        seg_texts = [str(sc.get("voiceover_segment") or "").strip() for sc in scenes if isinstance(sc, dict)]
        if seg_texts and all(seg_texts):
            norm_vo = _norm_sync(vo_text)
            norm_segs = _norm_sync(" ".join(seg_texts))
            if norm_vo != norm_segs:
                issues.append(
                    "voiceover_text tidak sinkron kata-per-kata dengan gabungan scenes[].voiceover_segment di docs/UGC_VIDEO_PLAN.json; wajib samakan 100% lalu render ulang suara & video!"
                )
        if scenes and raw_timings and len(raw_timings) != len(scenes):
            issues.append(
                f"Jumlah scene_timings ({len(raw_timings)}) tidak sama dengan jumlah scenes ({len(scenes)}) di docs/UGC_VIDEO_PLAN.json"
            )
        ugc_script_path = ws / "docs" / "UGC_SCRIPT.md"
        if ugc_script_path.is_file() and len(seg_texts) >= 2:
            norm_script = _norm_sync(ugc_script_path.read_text(encoding="utf-8", errors="ignore"))
            first_probe = " ".join(_norm_sync(seg_texts[0]).split()[:6])
            last_probe = " ".join(_norm_sync(seg_texts[-1]).split()[:6])
            if (first_probe and first_probe not in norm_script) or (last_probe and last_probe not in norm_script):
                issues.append(
                    "Isi docs/UGC_SCRIPT.md belum sinkron dengan scenes[].voiceover_segment terbaru di docs/UGC_VIDEO_PLAN.json; wajib selaraskan naskah Sinta agar frame & VO sinkron!"
                )

        # Check unnatural translationese / stiff robotic jargon in HUD titles, kickers, facts & voiceover
        all_hud_texts = [vo_text, str(plan.get("content_title") or "")]
        for sc in scenes:
            if isinstance(sc, dict):
                all_hud_texts.append(str(sc.get("title") or ""))
                all_hud_texts.append(str(sc.get("kicker") or ""))
                for fc in (sc.get("facts") or []):
                    all_hud_texts.append(str(fc or ""))
        for lbl_m in re.finditer(r"makeScaleLabel\s*\(\s*['\"]([^'\"]+)['\"]", scene3d_code):
            all_hud_texts.append(lbl_m.group(1))
        joined_texts = " | ".join(all_hud_texts)

        # Natural Single-Sentence Title Gate: forbid stiff essay/colon metaphor titles like "Kisah X: Kenapa Y?"
        content_title_str = str(plan.get("content_title") or "").strip()
        if content_title_str and re.match(r"^(?:kisah|cerita|parabel|filosofi|misteri|rahasia|analogi|pelajaran)\b[^:]{2,45}:\s+\S+", content_title_str, re.IGNORECASE):
            issues.append(
                f"Judul konten ('{content_title_str}') memakai format dua bagian bertitik dua (':') ala makalah yang kaku/kurang nyambung; wajib ganti [REVISI_NASKAH] menjadi 1 kalimat tunggal Bahasa Indonesia natural yang langsung nyambung dengan isi video"
            )

        # Natural Indonesian Caption Gate: catch robotic AI templates, stiff motivationese & forced interview CTAs in CAPTION_PACK / POSTING_PACK
        for cap_rel in ("docs/CAPTION_PACK.md", "docs/POSTING_PACK.md"):
            cap_path = ws / cap_rel
            if not cap_path.is_file():
                continue
            cap_text = cap_path.read_text(encoding="utf-8")
            ai_cap_hit = re.search(
                r"(?:menjelaskan\s+alasannya\s+dengan\s+cara\s+sederhana|"
                r"(?:video|kisah|cerita|analogi)\s+[\w\s-]{0,35}ini\s+(?:menjelaskan|membahas|mengungkap)|"
                r"(?:coba\s+)?tonton\s+(?:video|kisah|cerita)\s+[\w\s-]{0,35}ini\s+sampai\s+(?:selesai|akhir)|"
                r"tonton\s+sampai\s+(?:akhir|selesai),?\s+siapa\s+tahu\s+hatimu|"
                r"simpan\s+video\s+ini\s+(?:buat|untuk)\s+pengingat\s+saat|"
                r"menempa\s+mental\s+biar\s+nggak\s+gampang\s+runtuh|"
                r"yang\s+tugasnya\s+sudah\s+selesai|"
                r"seberapa\s+ngaruh\s+sih\b|"
                r"kamu\s+(?:sendiri\s+)?lagi\s+di\s+fase\s+[\w\s-]{2,28}\s+atau|"
                r"kamu\s+tim\s+[\w\s-]{2,24}\s+atau\b|"
                r"murni\s+kecerdikan\s+strategi)",
                cap_text,
                re.IGNORECASE,
            )
            if ai_cap_hit:
                issues.append(
                    f"Caption di {cap_rel} terdengar kaku seperti template robot AI ('{ai_cap_hit.group(0)}'); wajib perbaiki [REVISI_NASKAH] menjadi 1-2 kalimat pendek (12-28 kata) bahasa biasa sehari-hari yang santai, jujur, & gampang dimengerti tanpa pertanyaan wawancara yang dipaksakan"
                )

        # Unisex Zero-Gender Gate: forbid mentioning wanita/cewek/pria/cowok on general illnesses/home topics
        plan_niche_check = str(plan.get("niche") or plan.get("category") or plan.get("genre") or "").lower()
        plan_subtopic_check = str(plan.get("subtopic") or plan.get("sub_topic") or "").lower()
        is_edu_unisex_candidate = (
            plan_niche_check in ("kesehatan_tubuh", "masalah_rumah")
            and content_type != "video_ugc"
        )
        is_single_gender_bio = (
            plan_subtopic_check in ("kesehatan_wanita_hormon", "stamina_vitalitas_pria", "mens_lifestyle")
            or re.search(
                r"\b(?:haid|menstruasi|dismenore|pms|keputihan|hamil|kehamilan|menyusui|nifas|rahim|ovarium|menopause|prostat|jenggot|janggut|kumis|brewok|vitalitas\s+pria)\b",
                joined_texts,
                re.IGNORECASE,
            )
            is not None
        )
        if is_edu_unisex_candidate and not is_single_gender_bio and not bool(plan.get("allow_gender_mention", False)):
            gender_hit = re.search(
                r"\b(?:wanita|perempuan|cewek|berhijab|hijab|pria|cowok|laki-laki)\b",
                joined_texts,
                re.IGNORECASE,
            )
            if gender_hit:
                issues.append(
                    f"Topik ini bersifat UNISEX (dialami semua orang), tetapi naskah/teks layar masih menyebut gender ('{gender_hit.group(0)}'); hapus penyebutan gender agar umum & netral (kecuali topik spesifik 1 gender seperti haid/jenggot)"
                )

        # Gender-Visual Match Gate: female biological topics MUST use female 3D character (never male/short-hair!)
        is_female_only_bio = (
            plan_subtopic_check in ("kesehatan_wanita_hormon",)
            or re.search(
                r"\b(?:haid|menstruasi|dismenore|pms|keputihan|hamil|kehamilan|menyusui|nifas|rahim|ovarium|menopause)\b",
                joined_texts,
                re.IGNORECASE,
            )
            is not None
        )
        is_male_only_bio = (
            plan_subtopic_check in ("stamina_vitalitas_pria", "mens_lifestyle")
            or re.search(
                r"\b(?:prostat|jenggot|janggut|kumis|brewok|vitalitas\s+pria)\b",
                joined_texts,
                re.IGNORECASE,
            )
            is not None
        )
        if is_female_only_bio and scene3d_code and "everydayPerson3D" in scene3d_code:
            if re.search(r"everydayPerson3D\s*\([^)]*gender\s*:\s*['\"](?:male|pria|cowok)['\"]", scene3d_code, re.IGNORECASE) or re.search(r"everydayPerson3D\s*\([^)]*hairStyle\s*:\s*['\"]short['\"]", scene3d_code, re.IGNORECASE):
                issues.append(
                    "Topik biologis khusus wanita (haid/PMS/hamil/rahim) memakai karakter 3D pria (`gender: 'male'` / `hairStyle: 'short'`); WAJIB ubah ke `gender: 'female'` dengan `hairStyle: 'long' | 'ponytail' | 'bob' | 'hijab'`"
                )
        if is_male_only_bio and scene3d_code and "everydayPerson3D" in scene3d_code:
            if re.search(r"everydayPerson3D\s*\([^)]*gender\s*:\s*['\"](?:female|wanita|cewek)['\"]", scene3d_code, re.IGNORECASE):
                issues.append(
                    "Topik biologis khusus pria (jenggot/kumis/prostat) memakai karakter 3D wanita (`gender: 'female'`); WAJIB ubah ke `gender: 'male', hairStyle: 'short'`"
                )

        # Pure Natural Ending Gate: keep product solution, product animation & subtle 'cek di tautan bawah', strictly forbid 'BPOM'
        if is_edu_unisex_candidate or (plan_niche_check in ("kesehatan_tubuh", "masalah_rumah") and content_type != "video_ugc"):
            if re.search(r"\bbpom\b", joined_texts, re.IGNORECASE):
                issues.append(
                    "Naskah/teks layar menyebut kata 'BPOM' yang terkesan kaku/jualan; hapus kata 'BPOM' (tetap pertahankan solusi produk, animasi produk, & arahan halus cek tautan di bawah)"
                )
        awkward_hit = re.search(
            r"\b(?:"
            r"cukur\s+licin|retraksi\s+elastis|efek\s+pegas|paradoks\s+cukur|multi-bilah|"
            r"sekeras\s+kawat\s+tembaga|sekuat\s+air\s+aki|konveyor\s+epitel|"
            r"bantalan\s+(?:dinding\s+)?hidung|rambut\s+penyapu|garam\s+bilas|"
            r"menebasnya|memantul\s+tenggelam|memotong\s+rata\s+pori|"
            r"rebahan\s+di\s+ac\b|minum\s+hangat\b|buang\s+pelan\b|buang\s+di\s+wastafel\b|"
            r"bantal\s+\d+\s*(?:sampai|-|–)\s*\d+\s*derajat|"
            r"perangkap\s+(?:air\s+)?(?:huruf\s+)?u\b|segel\s+air\s+pipa|kumparan\s+pendingin|"
            r"ruang\s+paruh|kotak\s+enam\s+yard|penjaga\s+bersih|mencetak\s+topi\s+trik|lemparan\s+dalam\b|"
            r"sepak\s+mula|luar\s+posisi\b|trigol\b|rekor\s+\d+\s+tahun\s+di\s+dunia|diskors\s+\d+\s+tahun\s+dilarang|"
            r"awan\s+komputasi|pembelajaran\s+mesin\s+dalam|arus\s+kas\s+terbakar|mengambil\s+keuntungan\s+dari|"
            r"ini\s+adalah\s+alasan\s+mengapa|hal\s+ini\s+dikarenakan\s+oleh|di\s+bawah\s+pemerintahan\s+dari|"
            r"memainkan\s+peran\s+kunci\s+dalam|pada\s+akhir\s+hari\b|membuat\s+hari\s+(?:saya|anda|kamu)|"
            r"memberikan\s+(?:saya|anda|kamu)\s+tatapan|diformulasikan\s+secara\s+khusus\s+untuk\s+memberikan|"
            r"contoh\s+[\w\s-]{3,40}\s+bisa\s+dicek\s+di\s+tautan|"
            r"kenapa\s+(?:leher|kepala|kaki|tangan|perut|hidung|mata|wajah|kulit)\s+(?:justru\s+|malah\s+)?muncul\s+|"
            r"terlalu\s+\w+(?:\s+\w+)?\s+(?:untuk|buat)\s+(?:ikut\s+|bisa\s+)?(?:roboh|jatuh|patah|hancur|gagal|menyerah|hilang|rusak|lupa|goyah|tumbang|dilewatkan|diabaikan|dikalahkan)\b|"
            r"merobek\s+dinding(?:nya|\s+pori)|(?:bahan\s+)?larut\s+minyak(?:\s+dari\s+dalam)?|"
            r"eksfoliasi\s+[\w\s-]{2,26}\s+lembut\b|air\s+suhu\s+ruang\b|filamen\s+minyak\b|"
            r"tanpa\s+tumbang(?:\s+duluan)?|sering\s+tumbang\b|habis\s+tenaga\s+sendiri\b|mengisi\s+diri\s+sendiri\b|"
            r"di\s+hidup\s+(?:nyata|juga\s+sama)\b|gengsi\s+mundur\b|persiapan\s+sunyi\b|"
            r"di\s+depan\s+hidung(?:nya|mu)?\b|berhenti\s+rapat\b|angkutan\s+jalur\s+baru\b|"
            r"napasnya\s+terengah\b|menyipratkan\s+genangan|terlihat\s+jalur\s+yang\s+dilewati\b|"
            r"(?:maju|melangkah|berjalan)\s+(?:dengan\s+)?mantap\b|lembap\s+oleh\s+lumut\b|"
            r"mendongak\b|(?:nggak|tidak|tak)\s+beranjak\b|penuh\s+harap\b|kena\s+tempias\b|menatap\s+ujung\s+aspal"
            r")",
            joined_texts,
            re.IGNORECASE,
        )
        if awkward_hit:
            issues.append(
                f"Teks/naskah memakai kalimat kaku, buntung, atau terjemahan tidak natural ('{awkward_hit.group(0)}'); wajib perbaiki [REVISI_NASKAH] ke Bahasa Indonesia sehari-hari yang utuh & luwes"
            )
        if re.search(r"\b(?:jenggot|janggut|kumis)\b", joined_texts, re.IGNORECASE) and re.search(r"\bkulit\s+leher\b", joined_texts, re.IGNORECASE):
            issues.append(
                "Konteks tidak natural ('kulit leher' untuk cukur jenggot/kumis hasil terjemahan Barat); gunakan istilah Indonesia natural seperti 'kulit dagu' atau 'area dagu & rahang'"
            )
        plan_niche = str(plan.get("niche") or plan.get("genre") or "").lower()
        plan_style = str(plan.get("style_key") or plan.get("style") or "").lower()
        is_horror_plan = any(k in f"{plan_niche} {plan_style}" for k in ("horor", "mistis", "pelita", "creepypasta", "merinding", "senyap", "lawas", "suar", "lilin", "jelaga"))
        if not is_horror_plan:
            whisper_scenes = []
            for s_i, sc in enumerate(scenes, start=1):
                if not isinstance(sc, dict):
                    continue
                cue_s = f"{sc.get('emotion_cue') or ''} {sc.get('voiceover_segment') or ''} {sc.get('sfx_cue') or ''}".lower()
                if re.search(r"(?:\bwhispers?\b|\[whispers?\]|\[nervous\]|\[gasps?\]|\bbisik\b|\beerie_wind\b)", cue_s):
                    whisper_scenes.append(f"scene #{s_i}")
            if whisper_scenes:
                issues.append(
                    f"Intonasi/SFX horor berbisik ([whispers]/[nervous]/eerie_wind) ditemukan pada video non-horor ({', '.join(whisper_scenes)}); ganti ke [warmly]/[curious] agar suara jernih & natural"
                )
        excl_count = vo_text.count("!")
        if excl_count > 3:
            issues.append(f"Terlalu banyak tanda seru ({excl_count}x '!') membuat intonasi TTS datar/monoton; batasi maksimal 2x")
        if str(plan.get("content_type") or "") == "video_ugc" and not bool(plan.get("allow_price_mention", False)):
            price_match = re.search(
                r"(?:rp\.?\s*\d[\d.,]*|harga(?:nya)?\s+(?:cuma\s+|sekitar\s+|di\s+)?\d[\d.,]*\s*(?:ribu|ribuan|rb|juta|jutaan)?|\d[\d.,]*\s*(?:ribuan|ratusan\s+ribu|jutaan)|(?:dua|tiga|empat|lima|enam|tujuh|delapan|sembilan)\s+(?:puluh|ratus)\s+ribu(?:an)?)",
                vo_text,
                re.IGNORECASE,
            )
            if price_match:
                issues.append(
                    f"voiceover_text menyebut nominal harga ('{price_match.group(0)}'); dilarang menyebut harga di naskah UGC agar penonton tidak kabur di awal"
                )

    if str(plan.get("content_type") or "") == "animation_3d_code":
        if not scene3d_html.is_file():
            issues.append("Mode animation_3d_code wajib memiliki file docs/Scene3D.html dengan Three.js multi-adegan")
        elif "renderAt" not in scene3d_code or "THREE" not in scene3d_code:
            issues.append("docs/Scene3D.html wajib menggunakan Three.js (THREE.*) dan fungsi deterministik window.renderAt(t, state)")
        else:
            box_count = len(re.findall(r"BoxGeometry\s*\(", scene3d_code))
            organic_count = len(re.findall(r"(?:loftSlices|variableTube|hairStrand|hairBundle|soccerBall|footballPitch|goalPost|trajectoryArrow3D|stylizedPlayer3D|everydayPerson3D|legAndFoot3D|kneeJoint3D|hand3D|magnifierCutaway3D|organModel3D|homeCutaway3D|productPackage3D|LatheGeometry|ExtrudeGeometry|TubeGeometry|CatmullRomCurve3|QuadraticBezierCurve3|CubicBezierCurve3)\s*\(", scene3d_code))
            is_intentional_block_style = any(k in plan_style for k in ("voxel", "kotak", "ketik", "negeri", "buildforge", "infrastruktur", "skala"))
            if not is_intentional_block_style and (organic_count < 2 or (box_count > organic_count * 3 and organic_count < 4)):
                issues.append(
                    f"Geometri Scene3D.html terlalu kaku/kotak (BoxGeometry={box_count}, organik={organic_count}); wajib gunakan kontur organik Kantor3D.loftSlices/variableTube/soccerBall/footballPitch/LatheGeometry + CatmullRomCurve3 yang detail, bukan balok kotak polos"
                )
            if re.search(r"\b(?:rambut|ketombe|folikel|kulit\s+kepala|jenggot|kumis|pisau\s+cukur|bulu\s+mata)\b", vo_text, re.IGNORECASE):
                if "hairStrand" not in scene3d_code and "hairBundle" not in scene3d_code:
                    issues.append(
                        "Topik membahas rambut/folikel/jenggot/bulu mata tetapi Scene3D.html belum memakai Kantor3D.hairStrand / Kantor3D.hairBundle (dilarang memakai tabung/kapsul tumpul tegak untuk helai rambut!)"
                    )
            if re.search(r"new\s+THREE\.OrthographicCamera\s*\(", scene3d_code):
                issues.append(
                    "Scene3D.html membuat OrthographicCamera HUD sendiri yang memicu teks double; serahkan judul/kicker atas & chip fakta tengah sepenuhnya ke #ka-official-hud"
                )
            if "fillText(" in scene3d_code and "measureText(" not in scene3d_code and ".makeScaleLabel(" not in scene3d_code:
                issues.append(
                    "Scene3D.html menggambar fillText() pada canvas tanpa mengukur measureText() / Kantor3D.makeScaleLabel() sehingga teks label 3D berisiko terpotong border"
                )
            if re.search(r"function\s+(?:makeScalePill|createSingleScaleLabel|makeLabelPill)\s*\(", scene3d_code) and "Kantor3D.makeScaleLabel" not in scene3d_code:
                issues.append(
                    "Scene3D.html membuat fungsi pill manual (makeScalePill/createSingleScaleLabel) sehingga ukuran teks tengah tidak konsisten antar kamera; wajib gunakan window.Kantor3D.makeScaleLabel(text) yang terkunci proporsinya"
                )
            if "Points(" not in scene3d_code and "createAtmosphereParticles" not in scene3d_code:
                issues.append(
                    "Scene3D.html belum memiliki partikel atmosfer hidup (THREE.Points / Kantor3D.createAtmosphereParticles); tambahkan partikel halus agar adegan 3D lebih hidup"
                )
            dark_prop_matches = re.findall(
                r"(?:bolster|pillow|pad|mat|desk|table|foam|cushion)\w*\s*=\s*new\s+THREE\.Mesh(?:Standard|Physical)Material\s*\(\s*\{[^}]*color\s*:\s*0x(?:020617|090d16|0b1120|0f172a|111827)",
                scene3d_code,
                re.IGNORECASE,
            )
            if dark_prop_matches:
                issues.append(
                    "Scene3D.html memakai warna gelap pekat (0x0f172a/0x111827) pada bantal/alas/meja sehingga tenggelam di background gelap; gunakan Kantor3D.softPropMaterial() dengan warna cerah kontras"
                )

    if str(plan.get("content_type") or "") == "animation_2d_code":
        if not scene2d_html.is_file():
            issues.append("Mode animation_2d_code wajib memiliki file docs/Scene2D.html dengan animasi 2D HTML/SVG multi-adegan")
        elif "renderAt" not in scene2d_code:
            issues.append("docs/Scene2D.html wajib memiliki fungsi deterministik window.renderAt(t, state)")
        else:
            curve_2d_count = len(re.findall(r"(?:<path\b|bezierCurveTo\s*\(|quadraticCurveTo\s*\(|arcTo\s*\(|ellipse\s*\(|Path2D\s*\()", scene2d_code, re.IGNORECASE))
            rect_2d_count = len(re.findall(r"(?:<rect\b|fillRect\s*\(|strokeRect\s*\()", scene2d_code, re.IGNORECASE))
            is_intentional_grid_2d = any(k in plan_style for k in ("piksel", "terminal", "kisi", "blueprint", "ketik", "data", "statistik"))
            if not is_intentional_grid_2d and (curve_2d_count < 4 or (rect_2d_count > curve_2d_count * 4 and curve_2d_count < 8)):
                issues.append(
                    f"Ilustrasi Scene2D.html terlalu kaku/kotak (rect={rect_2d_count}, kurva/path={curve_2d_count}); wajib rakit subjek dari kurva Bezier <path> / bezierCurveTo / quadraticCurveTo berlapis sesuai OBJECT_REALISM_GUIDE.md"
                )
            if re.search(r"svgOrigin\s*:\s*['\"]0\s+0['\"]", scene2d_code):
                issues.append(
                    "Scene2D.html memakai svgOrigin: '0 0' yang memutar elemen mengelilingi pojok kiri-atas kanvas; ganti ke transformOrigin: '0px 0px' (poros lokal elemen) agar jarum/lengan berputar di poros sebenarnya"
                )
            # Detect frozen/static long scenes (>8s) where <1.5% of mid-canvas pixels change between 18% and 78% of scene duration
            if raw_timings and v_dur > 8.0:
                try:
                    from PIL import Image, ImageChops
                    longest_st = max(
                        (st for st in raw_timings if isinstance(st, dict)),
                        key=lambda st: float(st.get("duration") or (float(st.get("end") or 0) - float(st.get("start") or 0))),
                        default=None,
                    )
                    if longest_st is not None:
                        s0 = float(longest_st.get("start") or 0.0)
                        d0 = float(longest_st.get("duration") or (float(longest_st.get("end") or s0) - s0))
                        if d0 >= 8.0:
                            t_a = min(v_dur - 0.5, max(0.3, s0 + d0 * 0.18))
                            t_b = min(v_dur - 0.3, max(t_a + 1.0, s0 + d0 * 0.78))
                            p_a = qc_dir / "_motion_a.jpg"
                            p_b = qc_dir / "_motion_b.jpg"
                            subprocess.run([ffmpeg, "-y", "-ss", f"{t_a:.2f}", "-i", str(mp4), "-frames:v", "1", "-q:v", "4", str(p_a)], capture_output=True, check=False)
                            subprocess.run([ffmpeg, "-y", "-ss", f"{t_b:.2f}", "-i", str(mp4), "-frames:v", "1", "-q:v", "4", str(p_b)], capture_output=True, check=False)
                            if p_a.is_file() and p_b.is_file():
                                with Image.open(p_a) as ia, Image.open(p_b) as ib:
                                    ca = ia.convert("RGB").crop((0, int(ia.height * 0.12), ia.width, int(ia.height * 0.78))).resize((180, 220))
                                    cb = ib.convert("RGB").crop((0, int(ib.height * 0.12), ib.width, int(ib.height * 0.78))).resize((180, 220))
                                    diff_im = ImageChops.difference(ca, cb)
                                    pxs = list(diff_im.getdata())
                                    changed = sum(1 for r, g, b in pxs if (r + g + b) > 36)
                                    change_ratio = changed / max(1, len(pxs))
                                    if change_ratio < 0.015:
                                        issues.append(
                                            f"Adegan terpanjang ({d0:.1f}s) terlalu statis/beku (perubahan piksel {change_ratio * 100:.2f}% antara awal & akhir adegan); pecah menjadi 2-3 micro-beat aksi & gerakan kamera aktif sesuai STYLES_2D.md #7"
                                        )
                            p_a.unlink(missing_ok=True)
                            p_b.unlink(missing_ok=True)
                except Exception:
                    pass

    # Universal Hero-Stage Occupancy Check (catches tiny zoomed-out objects drowned in >95% empty background on ANY topic!)
    if str(plan.get("content_type") or "") in ("animation_3d_code", "animation_2d_code") and extracted:
        try:
            from PIL import Image
            tiny_frames = []
            for f_rel in extracted:
                f_abs = ws / f_rel
                if not f_abs.is_file():
                    continue
                with Image.open(f_abs) as im:
                    rgb = im.convert("RGB")
                    w_im, h_im = rgb.size
                    if w_im >= 720 and h_im >= 1280:
                        bg = rgb.getpixel((int(w_im * 0.06), int(h_im * 0.24)))
                        fg_hits = 0
                        total_pts = 0
                        # Sample upper-middle hero stage (y: 22%..58%, x: 15%..85% — strictly between top title and bottom pedestal/subtitle)
                        for sy in range(int(h_im * 0.22), int(h_im * 0.58), 18):
                            for sx in range(int(w_im * 0.15), int(w_im * 0.85), 18):
                                px = rgb.getpixel((sx, sy))
                                dist = abs(px[0] - bg[0]) + abs(px[1] - bg[1]) + abs(px[2] - bg[2])
                                total_pts += 1
                                if dist > 42:
                                    fg_hits += 1
                        occ = (fg_hits / total_pts) if total_pts > 0 else 1.0
                        if occ < 0.045:
                            tiny_frames.append(f"{Path(f_rel).name} ({occ * 100:.1f}%)")
            if tiny_frames:
                issues.append(
                    f"Subjek visual terlalu kecil/jauh di bawah sehingga panggung tengah-atas kosong pada {', '.join(tiny_frames)}; dekatkan kamera (camera.z ≈ 5.8–6.8, lookY ≈ 0.05–0.18) atau tambahkan Kantor3D.magnifierCutaway3D agar detail objek terbaca besar (>= 9/10)"
                )
        except Exception:
            pass

    mix_report_path = ws / "docs" / ".audio-cache" / "mix-report.json"
    mix_report = json.loads(mix_report_path.read_text(encoding="utf-8")) if mix_report_path.is_file() else None
    if isinstance(mix_report, dict):
        sfx_events = mix_report.get("sfx_events") or []
        footsteps_hits = sum(1 for ev in sfx_events if "sfx_footsteps" in str((ev or {}).get("file", "")))
        if not is_silent_visual and footsteps_hits >= 3 and "jalan kaki" not in str(plan.get("voiceover_text") or "").lower():
            issues.append(
                f"Audio SFX memutar sfx_footsteps.wav sebanyak {footsteps_hits}x padahal bukan adegan jalan kaki; perbaiki sfx_cue di docs/UGC_VIDEO_PLAN.json"
            )
    if custom_scene.is_file() and str(plan.get("content_type") or "") == "animation_3d" and "WebGLRenderer" in custom_code:
        if "RoomEnvironment" not in custom_code or "PMREMGenerator" not in custom_code:
            issues.append("CustomMotionScene 3D Three.js wajib memakai RoomEnvironment + PMREMGenerator agar pencahayaan tidak flat")

    # Dedicated structural guard STRICTLY for `2d_peta` (keeps all other 2D styles untouched!)
    if plan_style == "2d_peta" and scene2d_html.is_file():
        try:
            s2d_code = scene2d_html.read_text(encoding="utf-8", errors="ignore")
            discrete_groups = re.findall(r'<(?:g|div|section)[^>]*(?:id=["\'](?:scene|sc|slide)-?\d+["\']|class=["\'][^"\']*(?:scene-group|slide-group))', s2d_code)
            has_world_group = bool(re.search(r'id=["\']world["\']', s2d_code))
            cam_move_hits = len(re.findall(r'\b(?:panTo|dollyZoom|flyTo|follow)\s*\(', s2d_code))
            js_slide_switch = bool(re.search(r'\b(?:showScene|setScene|switchScene|sceneGroups)\b', s2d_code))
            if not has_world_group:
                issues.append(
                    "Style 2d_peta wajib membungkus seluruh peta & diorama di dalam SATU kanvas <g id=\"world\"> (di luar <g id=\"hud\">)!"
                )
            if len(discrete_groups) >= 2 or js_slide_switch:
                issues.append(
                    f"Style 2d_peta masih memakai slide/scene terpisah (ditemukan {len(discrete_groups)} grup scene/slide); WAJIB 1 kanvas <g id=\"world\"> utuh dengan kamera GSAP (panTo: geser, zoom in, & zoom out) tanpa ganti slide atau tiba-tiba berubah!"
                )
            if "createCamera2D" not in s2d_code or cam_move_hits < 4:
                issues.append(
                    f"Style 2d_peta wajib menggerakkan kamera GSAP secara kontinu (KantorMotion.createCamera2D('#world') + minimal 4 perpindahan panTo/dollyZoom geser-zoom in-zoom out, baru ditemukan {cam_move_hits}); dilarang diam atau lompat antar slide!"
                )
            if "createGeoIsland" not in s2d_code:
                issues.append(
                    "Style 2d_peta wajib memakai peta Natural Earth 50m (Kantor2D.createGeoIsland) bukan kontur oval/kotak buatan sendiri"
                )
        except Exception:
            pass
    if plan_style == "2d_peta":
        thumb_title = str(plan.get("thumbnail_title") or "").strip()
        title_check = f"{plan.get('content_title') or ''} {thumb_title}"
        if not thumb_title:
            issues.append(
                "Style 2d_peta wajib mengisi field 'thumbnail_title' di docs/UGC_VIDEO_PLAN.json (hook kontras 4–7 kata Bahasa Indonesia menarik klik, mis. 'Ruang Tamunya di Indonesia, Dapurnya di Malaysia!')"
            )
        elif len(thumb_title.split()) > 9 or len(thumb_title) > 68:
            issues.append(
                f"Field 'thumbnail_title' terlalu panjang ({len(thumb_title)} huruf); ringkas menjadi 4–7 kata agar utuh tidak kepotong di thumbnail"
            )
        if re.search(r"\bterbelah\s+sampai\b", title_check, re.IGNORECASE):
            issues.append(
                "Judul/thumbnail mengandung frasa kaku & rancu ('terbelah sampai ...' seolah pulaunya retak fisik beneran); ganti ke kalimat natural akurat + isi field 'thumbnail_title' 4–7 kata (mis. 'Ruang Tamunya di Indonesia, Dapurnya di Malaysia!')"
            )
        # Anti-lebay SFX gate strictly for 2d_peta
        banned_peta_sfx = []
        pop_count = 0
        vo_lower = str(plan.get("voiceover_text") or "").lower()
        for sc in scenes:
            if not isinstance(sc, dict):
                continue
            sc_cues = [str(sc.get("sfx_cue") or "").strip()] + [str(ev.get("sfx") or "").strip() for ev in (sc.get("sfx_events") or []) if isinstance(ev, dict)]
            for cue_name in sc_cues:
                if cue_name in ("creak_knock", "chime_sparkle", "cartoon_boing", "heavy_thud"):
                    banned_peta_sfx.append(cue_name)
                elif cue_name == "deep_impact" and not any(k in vo_lower for k in ("meletus", "letusan", "gempa", "tsunami", "krakatau")):
                    banned_peta_sfx.append(cue_name)
                elif cue_name == "pop_alert":
                    pop_count += 1
        if banned_peta_sfx or pop_count >= 3:
            issues.append(
                f"SFX di docs/UGC_VIDEO_PLAN.json terlalu lebay/tidak sesuai naskah peta tenang (terdeteksi {sorted(set(banned_peta_sfx))}, pop_alert={pop_count}x); pakai maksimal 4–7 micro-SFX halus yang relevan dengan narasi (whoosh lembut, page_turn, footsteps, earth_rumble, counter_tick)"
            )

    generated_thumb_rel = None
    _thumb_out = ws / "public" / "videos" / "thumbnail.jpg"
    if is_landscape_16_9 or width > height:
        # YouTube 16:9 long-form uses a separate 16:9 thumbnail file; NEVER embed a 9:16 Shorts intro cover frame!
        if _thumb_out.is_file():
            generated_thumb_rel = str(_thumb_out.relative_to(ws))
    else:
        try:
            from generate_auto_thumbnail import generate_thumbnail as _gen_auto_thumb, embed_cover_intro_frame as _embed_cover
            if _gen_auto_thumb(ws, _thumb_out):
                generated_thumb_rel = str(_thumb_out.relative_to(ws))
                _embed_cover(mp4, _thumb_out, 0.60)
        except Exception:
            pass

    print(json.dumps({
        "ok": True,
        "video": str(mp4.relative_to(ws)),
        "thumbnail": generated_thumb_rel,
        "size_bytes": mp4.stat().st_size,
        "resolution": f"{width}x{height}",
        "is_portrait_9_16": height > width,
        "has_audio": a_stream is not None,
        "video_duration_sec": round(v_dur, 2),
        "audio_duration_sec": round(a_dur, 2),
        "av_sync_diff_sec": round(abs(v_dur - a_dur), 3),
        "mean_volume_db": mean_vol_db,
        "max_volume_db": max_vol_db,
        "unique_scene_images": len(unique_scene_hashes),
        "show_scene_label": bool(plan.get("show_scene_label", False)),
        "show_cta": bool(plan.get("show_cta", False)),
        "custom_motion_scene_present": custom_scene.is_file(),
        "scene3d_html_present": scene3d_html.is_file(),
        "scene2d_html_present": scene2d_html.is_file(),
        "audio_mix": mix_report,
        "extracted_frames": extracted,
        "auto_issues": issues,
    }, indent=2, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
