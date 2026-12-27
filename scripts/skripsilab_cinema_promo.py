#!/usr/bin/env python3
"""
SkripsiLab AI — 2.5D/3D Cinema SaaS Promo & Tutorial Video Engine
Upgrades flat slide tutorials into 30fps GSAP 3 + 3D CSS Perspective camera-driven
promo videos with smooth zoom-in/out, 3D tilt, animated cursor clicks, live UI state
transitions, real studio SFX, ducked tech BGM, natural Indonesian voiceover, and
word-by-word karaoke captions.
"""
import argparse
import base64
import json
import math
import os
import re
import shutil
import subprocess
import sys
import urllib.error
import urllib.request
import wave

KANTOR_ROOT = "/opt/homebrew/var/www/kantor-ai"
SKRIPSI_ROOT = "/opt/homebrew/var/www/skripsi Ai"
TOPICS_FILE = os.path.join(SKRIPSI_ROOT, "scripts/social/topics.json")
RENDER_CONTENT_MJS = os.path.join(SKRIPSI_ROOT, "scripts/social/render_content.mjs")
RENDER_HTML_MJS = os.path.join(KANTOR_ROOT, "storage/kantor-ai/tools/render_html_to_mp4.mjs")
STUDIO_AUDIO_DIR = os.path.join(KANTOR_ROOT, "storage/kantor-ai/tools/studio-audio")
ELEVENLABS_CONFIG_PHP = os.path.join(KANTOR_ROOT, "storage/kantor-ai/tools/read_elevenlabs_config.php")
OUT_BASE = os.path.join(SKRIPSI_ROOT, "storage/app/marketing/cinema-25d")
EDGE_TTS_BIN = "/opt/homebrew/var/www/kantor-ai/storage/kantor-ai/tools/venv/bin/edge-tts"
if not os.path.exists(EDGE_TTS_BIN):
    EDGE_TTS_BIN = "/Users/muhalwisyahrir/Library/Python/3.9/bin/edge-tts"


def load_json(path, default=None):
    if os.path.exists(path):
        with open(path, "r", encoding="utf-8") as f:
            return json.load(f)
    return default


def img_to_data_uri(path):
    if not path or not os.path.exists(path):
        return ""
    ext = os.path.splitext(path)[1].lower().lstrip(".")
    mime = "image/jpeg" if ext in ("jpg", "jpeg") else "image/png"
    with open(path, "rb") as f:
        b64 = base64.b64encode(f.read()).decode("ascii")
    return f"data:{mime};base64,{b64}"


def get_elevenlabs_config():
    try:
        res = subprocess.run(
            ["php", ELEVENLABS_CONFIG_PHP],
            capture_output=True,
            text=True,
            timeout=10,
        )
        if res.returncode == 0 and res.stdout.strip():
            return json.loads(res.stdout.strip())
    except Exception:
        pass
    return {}


def get_audio_duration(path):
    res = subprocess.run(
        [
            "ffprobe",
            "-v",
            "error",
            "-show_entries",
            "format=duration",
            "-of",
            "default=noprint_wrappers=1:nokey=1",
            path,
        ],
        capture_output=True,
        text=True,
    )
    try:
        return max(1.0, float(res.stdout.strip()))
    except Exception:
        return 3.0


NATURAL_SCRIPTS = {
    1: [
        [
            ("Jujur deh, udah berapa kali judul skripsimu dicoret dosen gara-gara dibilang terlalu umum?", "Udah berapa kali judulmu dicoret dosen karena terlalu umum?"),
            ("Daripada pusing mikir sendiri semalaman, mending cobain cara ini. Gratis, nggak perlu login dulu.", "Mending cobain cara ini, gratis tanpa perlu login dulu!"),
        ],
        [
            ("Tinggal masukin topik yang kamu suka, pilih jurusan sama metode penelitiannya, terus klik buat ide judul.", "Masukin topik, jurusan & metode, lalu klik Buat 3 Ide Judul."),
            ("Nggak nyampe sepuluh detik, langsung keluar tiga judul yang udah spesifik banget, lengkap sama contoh rumusan masalahnya.", "Kurang dari 10 detik, keluar 3 judul spesifik + rumusan masalah!"),
        ],
        [
            ("Nah, kalau mau lebih puas lagi, masuk aja ke dalam workspace-nya. Di sini cari judul sama cari jurnal ber-DOI itu gratis unlimited.", "Masuk ke workspace, Cari Judul & Jurnal ber-DOI gratis unlimited!"),
            ("Jadi mau eksplor puluhan ide buat bimbingan besok juga aman banget.", "Mau eksplor puluhan ide buat bimbingan besok juga aman banget."),
        ],
        [
            ("Kalau udah nemu judul yang sreg, tinggal klik lanjut susun. Nanti langsung dibantu rapihin dari sampul sampai Bab lima.", "Nemu judul yang cocok? Langsung lanjut susun dari Sampul sampai Bab V!"),
            ("Cobain aja langsung di skripsilabai dot com ya, siapa tahu besok judulmu langsung ACC!", "Cobain di skripsilabai.com, siapa tahu besok langsung ACC!"),
        ],
    ],
    2: [
        [
            ("Hati-hati ya, dosen sekarang tuh rajin banget ngecek link DOI di daftar pustaka. Jangan sampai ketahuan pakai referensi ngarang.", "Hati-hati, dosen sekarang rajin cek link DOI di daftar pustaka!"),
            ("Untungnya di SkripsiLab AI, kamu bisa cari jurnal Sinta sama Scopus yang asli, dan ini gratis unlimited.", "Di SkripsiLab AI, cari jurnal SINTA & Scopus asli gratis unlimited!"),
        ],
        [
            ("Caranya gampang, tinggal ketik variabel skripsimu, terus klik cari jurnal.", "Tinggal ketik variabel skripsimu, lalu klik Cari Jurnal."),
            ("Langsung muncul artikel asli lengkap sama tombol download PDF-nya. Mau salin sitasi APA juga tinggal sekali klik.", "Muncul artikel asli + download PDF & salin sitasi APA 1 klik!"),
        ],
        [
            ("Enaknya lagi, jurnal yang kamu pilih bisa langsung disimpan ke proyek skripsimu biar nyambung otomatis ke daftar pustaka.", "Jurnalnya bisa langsung disimpan ke proyek & daftar pustaka otomatis!"),
            ("Lumayan banget kan, hemat waktu berjam-jam. Langsung aja cobain di skripsilabai dot com!", "Hemat waktu berjam-jam! Cobain langsung di skripsilabai.com!"),
        ],
    ],
    4: [
        [
            ("Paling males nggak sih, udah capek nulis skripsi, eh masih harus begadang gara-gara margin empat empat tiga tiga sama daftar isi yang berantakan?", "Paling males begadang cuma benerin margin 4-4-3-3 & daftar isi Word!"),
            ("Di sini kamu nggak perlu pusing lagi, soalnya format A4, halaman Romawi, sampai daftar isinya udah otomatis rapi sendiri.", "Di sini format A4, halaman Romawi & daftar isi otomatis rapi sendiri!"),
        ],
        [
            ("Semua bab dari Bab satu sampai Bab lima udah tersusun rapi sesuai standar kampus, lengkap sama tabel dan sitasinya.", "Bab I sampai Bab V tersusun rapi standar kampus + tabel & sitasi."),
            ("Kalau udah beres, tinggal download aja ke Word atau PDF, langsung siap cetak buat bimbingan. Cobain langsung di skripsilabai dot com ya!", "Tinggal download Word/PDF siap cetak! Cobain di skripsilabai.com!"),
        ],
    ],
}


def synthesize_tts_segment(text, out_wav, el_cfg=None, voice_gender="female", use_elevenlabs=True, force_refresh=False):
    """Synthesize natural Indonesian voiceover -> 44.1kHz mono WAV using Kantorku AI ElevenLabs via curl."""
    if not force_refresh and os.path.exists(out_wav) and os.path.getsize(out_wav) > 4000:
        return get_audio_duration(out_wav)
    mp3_path = out_wav.replace(".wav", ".mp3")
    ok = False

    if use_elevenlabs and el_cfg:
        keys = []
        if el_cfg.get("api_key"):
            keys.append(el_cfg["api_key"])
        for k in el_cfg.get("accounts_pool", []):
            if k and k not in keys:
                keys.append(k)
        voice_id = (
            el_cfg.get("voice_male")
            if voice_gender == "male"
            else el_cfg.get("voice_female")
        ) or "I7sakys8pBZ1Z5f0UhT9"

        payload = json.dumps(
            {
                "text": text,
                "model_id": "eleven_multilingual_v2",
                "voice_settings": {
                    "stability": 0.38,
                    "similarity_boost": 0.78,
                    "style": 0.42,
                    "use_speaker_boost": True,
                },
            }
        )
        for k_idx, api_key in enumerate(keys):
            url = f"https://api.elevenlabs.io/v1/text-to-speech/{voice_id}?output_format=mp3_44100_128"
            res = subprocess.run(
                [
                    "curl",
                    "-sS",
                    "-w",
                    "%{http_code}",
                    "-o",
                    mp3_path,
                    "-X",
                    "POST",
                    url,
                    "-H",
                    f"xi-api-key: {api_key}",
                    "-H",
                    "Content-Type: application/json",
                    "-H",
                    "Accept: audio/mpeg",
                    "--data-raw",
                    payload,
                ],
                capture_output=True,
                text=True,
                timeout=35,
            )
            http_code = (res.stdout or "").strip()
            if res.returncode == 0 and http_code == "200" and os.path.exists(mp3_path) and os.path.getsize(mp3_path) > 2000:
                print(f"    [TTS] ElevenLabs OK (voice={voice_gender}, key=#{k_idx+1}, {os.path.getsize(mp3_path)//1024}KB)")
                ok = True
                break
            else:
                print(f"    [TTS] ElevenLabs key #{k_idx+1} HTTP {http_code}, trying next...")

    if not ok:
        # High-quality free fallback: Microsoft Edge Neural TTS (Indonesian)
        voice_name = "id-ID-ArdiNeural" if voice_gender == "male" else "id-ID-GadisNeural"
        cmd = (
            [EDGE_TTS_BIN]
            if os.path.exists(EDGE_TTS_BIN)
            else [sys.executable, "-m", "edge_tts"]
        )
        res = subprocess.run(
            cmd + ["--voice", voice_name, "--rate=+8%", "--text", text, "--write-media", mp3_path],
            capture_output=True,
            text=True,
        )
        if res.returncode == 0 and os.path.exists(mp3_path) and os.path.getsize(mp3_path) > 500:
            ok = True

    if not ok:
        # Offline fallback: macOS Damayanti
        aiff_path = out_wav.replace(".wav", ".aiff")
        subprocess.run(["say", "-v", "Damayanti", "-r", "190", "-o", aiff_path, text], check=True)
        subprocess.run(
            ["ffmpeg", "-y", "-i", aiff_path, "-ar", "44100", "-ac", "1", out_wav],
            check=True,
            capture_output=True,
        )
        if os.path.exists(aiff_path):
            os.remove(aiff_path)
    else:
        # Trim leading/trailing dead silence lightly and normalize to 44.1kHz mono wav
        subprocess.run(
            [
                "ffmpeg",
                "-y",
                "-i",
                mp3_path,
                "-af",
                "silenceremove=start_periods=1:start_silence=0.05:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_silence=0.05:start_threshold=-45dB,areverse",
                "-ar",
                "44100",
                "-ac",
                "1",
                out_wav,
            ],
            check=True,
            capture_output=True,
        )
        if os.path.exists(mp3_path):
            os.remove(mp3_path)

    return get_audio_duration(out_wav)


def build_word_timings(caption_text, start_sec, duration_sec):
    """Distribute word timings proportionally by character length for crisp karaoke highlighting."""
    words = [w for w in caption_text.strip().split() if w]
    if not words:
        return []
    weights = [max(2, len(re.sub(r"[^a-zA-Z0-9]", "", w))) for w in words]
    total_w = float(sum(weights))
    cur = start_sec
    usable = max(0.3, duration_sec - 0.08)
    out = []
    for w, wt in zip(words, weights):
        wdur = usable * (wt / total_w)
        out.append({"text": w, "start": round(cur, 3), "end": round(cur + wdur, 3)})
        cur += wdur
    return out


def mix_cinema_audio(voice_clips, sfx_events, total_duration, bgm_name, out_m4a):
    """Mix voiceover clips + synced studio SFX + smoothly ducked modern tech BGM into AAC m4a."""
    inputs = []
    filter_parts = []
    idx = 0

    # 0: Base silence track to lock exact total_duration
    inputs += ["-f", "lavfi", "-t", f"{total_duration:.3f}", "-i", "anullsrc=r=44100:cl=stereo"]
    idx += 1

    # 1: BGM track (looped, trimmed, low-pass warmth, ducked under voiceover)
    bgm_path = os.path.join(STUDIO_AUDIO_DIR, bgm_name)
    if not os.path.exists(bgm_path):
        bgm_path = os.path.join(STUDIO_AUDIO_DIR, "bgm_upbeat.wav")
    inputs += ["-stream_loop", "-1", "-i", bgm_path]
    bgm_idx = idx
    idx += 1

    fade_out_start = max(0.5, total_duration - 1.2)
    filter_parts.append(
        f"[{bgm_idx}:a]atrim=0:{total_duration:.3f},asetpts=PTS-STARTPTS,"
        f"volume=0.14,afade=t=in:st=0:d=0.6,afade=t=out:st={fade_out_start:.3f}:d=1.1,"
        f"aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo[bgm]"
    )

    # Voice clips
    vo_labels = []
    for clip in voice_clips:
        inputs += ["-i", clip["wav"]]
        c_idx = idx
        idx += 1
        delay_ms = int(round(clip["start"] * 1000))
        lbl = f"vo{c_idx}"
        filter_parts.append(
            f"[{c_idx}:a]adelay={delay_ms}|{delay_ms},"
            f"highpass=f=85,compand=attacks=0.01:decays=0.15:points=-80/-80|-20/-16|0/-2,"
            f"volume=1.35,aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo[{lbl}]"
        )
        vo_labels.append(f"[{lbl}]")

    # SFX events
    sfx_labels = []
    for ev in sfx_events:
        sfx_file = os.path.join(STUDIO_AUDIO_DIR, ev["file"])
        if not os.path.exists(sfx_file):
            continue
        inputs += ["-i", sfx_file]
        s_idx = idx
        idx += 1
        delay_ms = max(0, int(round(ev["time"] * 1000)))
        vol = ev.get("volume", 0.36)
        lbl = f"sfx{s_idx}"
        filter_parts.append(
            f"[{s_idx}:a]atrim=0:2.2,asetpts=PTS-STARTPTS,"
            f"adelay={delay_ms}|{delay_ms},volume={vol:.2f},"
            f"aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo[{lbl}]"
        )
        sfx_labels.append(f"[{lbl}]")

    all_mix = ["[0:a]", "[bgm]"] + vo_labels + sfx_labels
    mix_count = len(all_mix)
    filter_parts.append(
        f"{''.join(all_mix)}amix=inputs={mix_count}:duration=first:dropout_transition=0:normalize=0,"
        f"alimiter=limit=0.95:attack=5:release=50[aout]"
    )

    cmd = (
        ["ffmpeg", "-y"]
        + inputs
        + [
            "-filter_complex",
            ";".join(filter_parts),
            "-map",
            "[aout]",
            "-c:a",
            "aac",
            "-b:a",
            "192k",
            "-t",
            f"{total_duration:.3f}",
            out_m4a,
        ]
    )
    subprocess.run(cmd, check=True, capture_output=True)


def generate_cinema_html(topic, timeline_scenes, logo_uri, total_duration, out_html):
    """Generate deterministic GSAP 3 + 2.5D/3D Perspective HTML stage with window.renderAt(t)."""
    payload = {
        "hook": topic.get("hook", "SkripsiLab AI"),
        "badge_top": topic.get("badge_top", "TUTORIAL SKRIPSILAB AI"),
        "category": topic.get("category", "Tips Skripsi"),
        "cta_text": topic.get("cta_text", "Coba gratis di skripsilabai.com"),
        "steps_bar": topic.get("steps_bar", ["1. Judul", "2. Proyek", "3. Bab I-V", "4. Jurnal", "5. PPT", "6. Sidang"]),
        "logo_uri": logo_uri,
        "duration": round(total_duration, 3),
        "scenes": timeline_scenes,
    }
    data_json = json.dumps(payload, ensure_ascii=False)

    html = f"""<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=1080, height=1920, initial-scale=1.0" />
<title>SkripsiLab AI 2.5D Cinema Promo</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  html, body {{
    width: 1080px;
    height: 1920px;
    overflow: hidden;
    background: #070D1F;
    font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Plus Jakarta Sans", "Inter", "Segoe UI", sans-serif;
    color: #F8FAFC;
    -webkit-font-smoothing: antialiased;
  }}

  /* === 2.5D STUDIO BACKGROUND === */
  .studio-bg {{
    position: absolute;
    inset: 0;
    background:
      radial-gradient(900px 760px at 18% 12%, rgba(37, 99, 235, 0.34), transparent 65%),
      radial-gradient(850px 780px at 86% 78%, rgba(79, 70, 229, 0.32), transparent 62%),
      radial-gradient(640px 560px at 52% 46%, rgba(6, 182, 212, 0.16), transparent 65%),
      linear-gradient(165deg, #070D1F 0%, #0D1633 48%, #091024 100%);
    overflow: hidden;
  }}

  /* 3D Perspective Studio Grid Floor */
  .grid-floor {{
    position: absolute;
    left: -260px;
    right: -260px;
    bottom: -140px;
    height: 760px;
    background-image:
      linear-gradient(rgba(96, 165, 250, 0.14) 1.5px, transparent 1.5px),
      linear-gradient(90deg, rgba(96, 165, 250, 0.14) 1.5px, transparent 1.5px);
    background-size: 64px 64px;
    transform: perspective(900px) rotateX(68deg);
    transform-origin: center bottom;
    mask-image: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.28) 55%, transparent 100%);
    -webkit-mask-image: linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.28) 55%, transparent 100%);
  }}

  .orb {{
    position: absolute;
    border-radius: 999px;
    filter: blur(42px);
    opacity: 0.42;
    pointer-events: none;
  }}
  .orb-1 {{ width: 420px; height: 420px; background: #2563EB; left: -120px; top: 360px; }}
  .orb-2 {{ width: 380px; height: 380px; background: #06B6D4; right: -100px; top: 820px; }}
  .orb-3 {{ width: 460px; height: 460px; background: #6366F1; left: 260px; bottom: 160px; opacity: 0.28; }}

  /* Floating Ambient Bokeh Particles */
  #particles {{
    position: absolute;
    inset: 0;
    pointer-events: none;
  }}
  .pt {{
    position: absolute;
    border-radius: 999px;
    background: rgba(147, 197, 253, 0.55);
    box-shadow: 0 0 14px rgba(96, 165, 250, 0.8);
  }}

  /* === TOP BRAND & PROGRESS HUD === */
  .top-hud {{
    position: absolute;
    top: 52px;
    left: 52px;
    right: 52px;
    z-index: 40;
  }}
  .brand-row {{
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 18px;
  }}
  .brand-left {{
    display: flex;
    align-items: center;
    gap: 14px;
  }}
  .brand-logo-wrap {{
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #2563EB, #4F46E5);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 24px rgba(37, 99, 235, 0.45);
    overflow: hidden;
    border: 1.5px solid rgba(255,255,255,0.28);
  }}
  .brand-logo-wrap img {{
    width: 34px;
    height: 34px;
    object-fit: contain;
  }}
  .brand-name {{
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: #FFFFFF;
  }}
  .brand-url {{
    font-size: 22px;
    font-weight: 700;
    color: #93C5FD;
    background: rgba(37, 99, 235, 0.18);
    border: 1px solid rgba(147, 197, 253, 0.3);
    padding: 8px 18px;
    border-radius: 999px;
    backdrop-filter: blur(10px);
  }}

  .progress-track {{
    width: 100%;
    height: 7px;
    border-radius: 999px;
    background: rgba(255,255,255,0.12);
    overflow: hidden;
    margin-bottom: 18px;
  }}
  .progress-fill {{
    height: 100%;
    width: 0%;
    border-radius: 999px;
    background: linear-gradient(90deg, #38BDF8, #3B82F6, #818CF8);
    box-shadow: 0 0 18px rgba(56, 189, 248, 0.8);
  }}

  .steps-row {{
    display: flex;
    gap: 10px;
    justify-content: space-between;
  }}
  .step-pill {{
    flex: 1;
    text-align: center;
    font-size: 19px;
    font-weight: 700;
    padding: 10px 6px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.07);
    color: rgba(226, 232, 240, 0.62);
    border: 1px solid rgba(255, 255, 255, 0.08);
    white-space: nowrap;
  }}
  .step-pill.done {{
    background: rgba(16, 185, 129, 0.18);
    color: #6EE7B7;
    border-color: rgba(16, 185, 129, 0.42);
  }}
  .step-pill.active {{
    background: linear-gradient(135deg, #2563EB, #4F46E5);
    color: #FFFFFF;
    border-color: rgba(191, 219, 254, 0.6);
    box-shadow: 0 8px 22px rgba(37, 99, 235, 0.55);
    transform: scale(1.04);
  }}

  /* === DYNAMIC SCENE HEADER === */
  .scene-header {{
    position: absolute;
    top: 214px;
    left: 56px;
    right: 56px;
    text-align: center;
    z-index: 30;
  }}
  .scene-badge {{
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 22px;
    border-radius: 999px;
    font-size: 20px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #E0F2FE;
    background: linear-gradient(135deg, rgba(37, 99, 235, 0.85), rgba(79, 70, 229, 0.85));
    border: 1.5px solid rgba(191, 219, 254, 0.5);
    box-shadow: 0 10px 26px rgba(37, 99, 235, 0.4);
    margin-bottom: 16px;
  }}
  .scene-title {{
    font-size: 46px;
    font-weight: 900;
    line-height: 1.13;
    letter-spacing: -0.025em;
    color: #FFFFFF;
    text-shadow: 0 6px 28px rgba(0,0,0,0.45);
    margin-bottom: 10px;
  }}
  .scene-subtitle {{
    font-size: 24px;
    font-weight: 500;
    line-height: 1.32;
    color: #CBD5E1;
    max-width: 920px;
    margin: 0 auto;
  }}

  /* === 2.5D / 3D PERSPECTIVE BROWSER STAGE === */
  .stage-viewport {{
    position: absolute;
    top: 432px;
    left: 0;
    width: 1080px;
    height: 920px;
    perspective: 1650px;
    perspective-origin: 50% 48%;
    z-index: 20;
    overflow: visible;
  }}

  .camera-rig {{
    position: absolute;
    left: 54px;
    top: 38px;
    width: 972px;
    height: 760px;
    transform-style: preserve-3d;
    transform-origin: center center;
  }}

  /* 3D Browser Chassis with Glass Bevel & Depth Shadow */
  .browser-card {{
    position: relative;
    width: 972px;
    height: 750px;
    border-radius: 28px;
    background: #FFFFFF;
    box-shadow:
      0 42px 90px rgba(2, 6, 23, 0.78),
      0 14px 34px rgba(37, 99, 235, 0.34),
      0 0 0 2px rgba(255, 255, 255, 0.22),
      0 10px 0 0 #1E293B;
    overflow: hidden;
    transform-style: preserve-3d;
  }}

  .browser-chrome {{
    height: 54px;
    background: linear-gradient(180deg, #F8FAFC 0%, #EEF2F7 100%);
    border-bottom: 1.5px solid #E2E8F0;
    display: flex;
    align-items: center;
    padding: 0 20px;
    gap: 14px;
    position: relative;
    z-index: 6;
  }}
  .dots {{ display: flex; gap: 9px; }}
  .dot {{ width: 13px; height: 13px; border-radius: 999px; }}
  .dot.r {{ background: #FF5F56; }}
  .dot.y {{ background: #FFBD2E; }}
  .dot.g {{ background: #27C93F; }}
  .url-pill {{
    flex: 1;
    max-width: 580px;
    margin: 0 auto;
    height: 32px;
    border-radius: 10px;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 16px;
    font-weight: 700;
    color: #334155;
    box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.04);
  }}
  .url-lock {{ color: #10B981; font-size: 15px; }}

  .screen-wrap {{
    position: relative;
    width: 972px;
    height: 696px;
    overflow: hidden;
    background: #F8FAFC;
  }}
  .screen-camera {{
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    transform-origin: center center;
    will-change: transform;
  }}
  .screen-img {{
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
  }}
  #imgAfter {{
    opacity: 0;
  }}

  /* Specular 3D Light Glare Sweep */
  .glass-glare {{
    position: absolute;
    inset: -120px;
    background: linear-gradient(115deg, transparent 36%, rgba(255,255,255,0.22) 48%, rgba(255,255,255,0.04) 55%, transparent 65%);
    pointer-events: none;
    z-index: 12;
  }}

  /* Spotlight Focus Ring & Ripple on Click Target */
  .focus-ring {{
    position: absolute;
    width: 112px;
    height: 112px;
    margin-left: -56px;
    margin-top: -56px;
    border-radius: 999px;
    border: 4px solid #3B82F6;
    background: radial-gradient(circle, rgba(59,130,246,0.22) 0%, rgba(59,130,246,0.0) 70%);
    box-shadow: 0 0 28px rgba(37, 99, 235, 0.85), inset 0 0 18px rgba(56, 189, 248, 0.45);
    pointer-events: none;
    z-index: 15;
    opacity: 0;
  }}
  .click-ripple {{
    position: absolute;
    width: 140px;
    height: 140px;
    margin-left: -70px;
    margin-top: -70px;
    border-radius: 999px;
    border: 5px solid #38BDF8;
    pointer-events: none;
    z-index: 16;
    opacity: 0;
  }}

  /* Crisp macOS Vector Pointer */
  .cursor-wrap {{
    position: absolute;
    left: 0;
    top: 0;
    width: 56px;
    height: 56px;
    z-index: 25;
    pointer-events: none;
    filter: drop-shadow(0 8px 14px rgba(2, 6, 23, 0.55));
    transform-origin: 6px 4px;
  }}

  /* === FLOATING 3D GLASS CALLOUT PILLS === */
  .callouts-wrap {{
    position: absolute;
    top: 1272px;
    left: 56px;
    right: 56px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 14px;
    z-index: 35;
  }}
  .callout-pill {{
    display: inline-flex;
    align-items: center;
    gap: 12px;
    padding: 15px 28px;
    border-radius: 999px;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.01em;
    box-shadow: 0 16px 36px rgba(2, 6, 23, 0.55);
    max-width: 960px;
    text-align: center;
  }}
  .callout-pill.primary {{
    background: linear-gradient(135deg, #2563EB, #4F46E5);
    color: #FFFFFF;
    border: 1.5px solid rgba(191, 219, 254, 0.55);
  }}
  .callout-pill.secondary {{
    background: rgba(15, 23, 42, 0.84);
    color: #E2E8F0;
    border: 1.5px solid rgba(148, 163, 184, 0.35);
    backdrop-filter: blur(12px);
  }}

  /* === WORD-BY-WORD KARAOKE CAPTION === */
  .caption-zone {{
    position: absolute;
    left: 48px;
    right: 48px;
    bottom: 132px;
    display: flex;
    justify-content: center;
    z-index: 50;
  }}
  .caption-box {{
    display: inline-flex;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
    gap: 8px 11px;
    padding: 20px 30px;
    border-radius: 26px;
    background: rgba(8, 14, 30, 0.88);
    border: 1.5px solid rgba(147, 197, 253, 0.28);
    box-shadow: 0 20px 44px rgba(0, 0, 0, 0.65);
    backdrop-filter: blur(16px);
    max-width: 970px;
  }}
  .k-word {{
    font-size: 36px;
    font-weight: 900;
    line-height: 1.2;
    color: rgba(241, 245, 249, 0.78);
    padding: 3px 8px;
    border-radius: 10px;
    transition: none;
  }}
  .k-word.spoken {{
    color: #FFFFFF;
  }}
  .k-word.active {{
    color: #071226;
    background: linear-gradient(135deg, #FACC15, #FDE047);
    box-shadow: 0 4px 16px rgba(250, 204, 21, 0.55);
    transform: scale(1.06);
  }}

  /* === INTRO HOOK COVER OVERLAY (t = 0.0 -> 0.75s, also acts as high-CTR Cover Frame!) === */
  .intro-cover {{
    position: absolute;
    inset: 0;
    z-index: 80;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 72px;
    background:
      radial-gradient(880px 760px at 50% 28%, rgba(37, 99, 235, 0.55), transparent 65%),
      linear-gradient(165deg, rgba(7, 13, 31, 0.94) 0%, rgba(15, 23, 56, 0.96) 100%);
    pointer-events: none;
  }}
  .cover-kicker {{
    padding: 12px 28px;
    border-radius: 999px;
    background: linear-gradient(135deg, #FACC15, #F59E0B);
    color: #0F172A;
    font-size: 24px;
    font-weight: 900;
    letter-spacing: 0.07em;
    text-transform: uppercase;
    box-shadow: 0 10px 30px rgba(245, 158, 11, 0.45);
    margin-bottom: 34px;
  }}
  .cover-headline {{
    font-size: 68px;
    font-weight: 950;
    line-height: 1.09;
    letter-spacing: -0.03em;
    text-align: center;
    color: #FFFFFF;
    text-shadow: 0 10px 34px rgba(0, 0, 0, 0.55);
    margin-bottom: 40px;
    max-width: 920px;
  }}
  .cover-preview {{
    width: 820px;
    height: 580px;
    border-radius: 26px;
    overflow: hidden;
    border: 3px solid rgba(147, 197, 253, 0.55);
    box-shadow: 0 38px 80px rgba(0, 0, 0, 0.72), 0 0 40px rgba(37, 99, 235, 0.45);
    margin-bottom: 40px;
    background: #FFF;
  }}
  .cover-preview img {{
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: top center;
  }}
  .cover-brand-bar {{
    display: inline-flex;
    align-items: center;
    gap: 16px;
    padding: 14px 32px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.12);
    border: 1.5px solid rgba(255, 255, 255, 0.25);
    font-size: 28px;
    font-weight: 800;
    color: #FFFFFF;
  }}

  /* === OUTRO CTA BANNER === */
  .outro-badge {{
    position: absolute;
    bottom: 54px;
    left: 50%;
    transform: translateX(-50%);
    font-size: 22px;
    font-weight: 800;
    color: #93C5FD;
    letter-spacing: 0.02em;
    z-index: 45;
  }}
</style>
</head>
<body>
  <div class="studio-bg">
    <div class="orb orb-1" id="orb1"></div>
    <div class="orb orb-2" id="orb2"></div>
    <div class="orb orb-3" id="orb3"></div>
    <div class="grid-floor" id="gridFloor"></div>
    <div id="particles"></div>
  </div>

  <!-- Top Brand & Progress HUD -->
  <div class="top-hud">
    <div class="brand-row">
      <div class="brand-left">
        <div class="brand-logo-wrap" id="brandLogoWrap"></div>
        <div class="brand-name">SkripsiLab AI</div>
      </div>
      <div class="brand-url">skripsilabai.com</div>
    </div>
    <div class="progress-track">
      <div class="progress-fill" id="progressFill"></div>
    </div>
    <div class="steps-row" id="stepsRow"></div>
  </div>

  <!-- Scene Header -->
  <div class="scene-header" id="sceneHeader">
    <div class="scene-badge" id="sceneBadge">TUTORIAL SKRIPSILAB AI</div>
    <div class="scene-title" id="sceneTitle">SkripsiLab AI</div>
    <div class="scene-subtitle" id="sceneSubtitle"></div>
  </div>

  <!-- 2.5D / 3D Perspective Browser Stage -->
  <div class="stage-viewport">
    <div class="camera-rig" id="cameraRig">
      <div class="browser-card" id="browserCard">
        <div class="browser-chrome">
          <div class="dots">
            <span class="dot r"></span>
            <span class="dot y"></span>
            <span class="dot g"></span>
          </div>
          <div class="url-pill">
            <span class="url-lock">🔒</span>
            <span id="urlText">skripsilabai.com</span>
          </div>
        </div>
        <div class="screen-wrap" id="screenWrap">
          <div class="screen-camera" id="screenCamera">
            <img id="imgBefore" class="screen-img" alt="UI Before" />
            <img id="imgAfter" class="screen-img" alt="UI After" />
            <div class="focus-ring" id="focusRing"></div>
            <div class="click-ripple" id="clickRipple"></div>
            <div class="cursor-wrap" id="cursorWrap">
              <svg viewBox="0 0 36 36" width="52" height="52">
                <path d="M5 3 L5 29 L12.2 22.4 L17.6 33 L22 30.8 L16.6 20.2 L26.5 20.2 Z"
                      fill="#FFFFFF" stroke="#0F172A" stroke-width="2.6" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>
          <div class="glass-glare" id="glassGlare"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Floating 3D Callout Pills -->
  <div class="callouts-wrap" id="calloutsWrap">
    <div class="callout-pill primary" id="callout0"></div>
    <div class="callout-pill secondary" id="callout1"></div>
  </div>

  <!-- Word-by-Word Karaoke Caption -->
  <div class="caption-zone">
    <div class="caption-box" id="captionBox" style="display:none;"></div>
  </div>

  <div class="outro-badge" id="outroBadge">skripsilabai.com · Workspace Skripsi Otomatis</div>

  <!-- High-CTR 0.0s Intro Cover Frame -->
  <div class="intro-cover" id="introCover">
    <div class="cover-kicker" id="coverKicker"></div>
    <div class="cover-headline" id="coverHeadline"></div>
    <div class="cover-preview">
      <img id="coverPreviewImg" alt="Preview" />
    </div>
    <div class="cover-brand-bar" id="coverBrandBar">
      <span>🎓</span><span>SkripsiLab AI · skripsilabai.com</span>
    </div>
  </div>

<script>
const DATA = {data_json};
window.DURATION = DATA.duration;

// Populate Logo
const logoWrap = document.getElementById('brandLogoWrap');
if (DATA.logo_uri) {{
  const im = document.createElement('img');
  im.src = DATA.logo_uri;
  logoWrap.appendChild(im);
}} else {{
  logoWrap.textContent = '🎓';
  logoWrap.style.fontSize = '26px';
}}

// Populate Intro Cover
document.getElementById('coverKicker').textContent = DATA.badge_top || 'TUTORIAL SKRIPSILAB AI';
document.getElementById('coverHeadline').textContent = DATA.hook || 'SkripsiLab AI';
if (DATA.scenes.length > 0) {{
  document.getElementById('coverPreviewImg').src = DATA.scenes[0].after_uri || DATA.scenes[0].before_uri || '';
}}

// Populate Step Pills
const stepsRow = document.getElementById('stepsRow');
const stepEls = [];
(DATA.steps_bar || []).forEach((label) => {{
  const el = document.createElement('div');
  el.className = 'step-pill';
  el.textContent = label;
  stepsRow.appendChild(el);
  stepEls.push(el);
}});

// Populate Ambient Particles (deterministic)
const particlesEl = document.getElementById('particles');
const ptData = [];
for (let i = 0; i < 24; i++) {{
  const el = document.createElement('div');
  el.className = 'pt';
  const sz = 4 + ((i * 7) % 9);
  const bx = (i * 137) % 1040 + 20;
  const by = (i * 211) % 1820 + 40;
  el.style.width = sz + 'px';
  el.style.height = sz + 'px';
  el.style.opacity = (0.18 + ((i % 5) * 0.1)).toFixed(2);
  particlesEl.appendChild(el);
  ptData.push({{ el, bx, by, sp: 18 + (i % 7) * 8, ph: i * 0.7 }});
}}

// Preload all scene image URIs
const imgBefore = document.getElementById('imgBefore');
const imgAfter = document.getElementById('imgAfter');
const cameraRig = document.getElementById('cameraRig');
const screenCamera = document.getElementById('screenCamera');
const browserCard = document.getElementById('browserCard');
const glassGlare = document.getElementById('glassGlare');
const focusRing = document.getElementById('focusRing');
const clickRipple = document.getElementById('clickRipple');
const cursorWrap = document.getElementById('cursorWrap');
const sceneHeader = document.getElementById('sceneHeader');
const sceneBadge = document.getElementById('sceneBadge');
const sceneTitle = document.getElementById('sceneTitle');
const sceneSubtitle = document.getElementById('sceneSubtitle');
const urlText = document.getElementById('urlText');
const callout0 = document.getElementById('callout0');
const callout1 = document.getElementById('callout1');
const captionBox = document.getElementById('captionBox');
const progressFill = document.getElementById('progressFill');
const introCover = document.getElementById('introCover');
const gridFloor = document.getElementById('gridFloor');
const orb1 = document.getElementById('orb1');
const orb2 = document.getElementById('orb2');

const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeOutCubic = (x) => 1 - Math.pow(1 - clamp(x, 0, 1), 3);
const easeInOutCubic = (x) => {{
  const t = clamp(x, 0, 1);
  return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
}};
const easeOutBack = (x) => {{
  const t = clamp(x, 0, 1);
  const c1 = 1.70158;
  const c3 = c1 + 1;
  return 1 + c3 * Math.pow(t - 1, 3) + c1 * Math.pow(t - 1, 2);
}};

let activeSceneIdx = -1;

window.renderAt = async function(t) {{
  const total = DATA.duration || 30;
  const globalP = clamp(t / total, 0, 1);

  // 1. Progress Bar & Ambient Studio Depth Motion
  progressFill.style.width = (globalP * 100).toFixed(2) + '%';
  gridFloor.style.backgroundPosition = `0px ${{(t * 36) % 64}}px`;
  orb1.style.transform = `translate3d(${{Math.sin(t * 0.5) * 34}}px, ${{Math.cos(t * 0.4) * 28}}px, 0)`;
  orb2.style.transform = `translate3d(${{Math.cos(t * 0.45) * 32}}px, ${{Math.sin(t * 0.55) * 30}}px, 0)`;

  for (let i = 0; i < ptData.length; i++) {{
    const p = ptData[i];
    const px = p.bx + Math.sin(t * 0.7 + p.ph) * 24;
    const py = ((p.by - t * p.sp) % 1920 + 1920) % 1920;
    p.el.style.transform = `translate3d(${{px.toFixed(1)}}px, ${{py.toFixed(1)}}px, 0)`;
  }}

  // 2. High-CTR 0.0s Intro Cover (stays sharp at t=0.0..0.55s, smoothly zooms out 0.55..0.95s)
  if (t < 0.55) {{
    introCover.style.display = 'flex';
    introCover.style.opacity = '1';
    introCover.style.transform = 'scale(1)';
  }} else if (t < 0.95) {{
    const cp = easeInOutCubic((t - 0.55) / 0.40);
    introCover.style.display = 'flex';
    introCover.style.opacity = String((1 - cp).toFixed(3));
    introCover.style.transform = `scale(${{(1 + cp * 0.14).toFixed(4)}})`;
  }} else {{
    introCover.style.display = 'none';
  }}

  // 3. Find Active Scene
  let sIdx = DATA.scenes.length - 1;
  for (let i = 0; i < DATA.scenes.length; i++) {{
    if (t >= DATA.scenes[i].start && t < DATA.scenes[i].end) {{
      sIdx = i;
      break;
    }}
  }}
  const sc = DATA.scenes[sIdx];
  const localT = Math.max(0, t - sc.start);
  const sDur = Math.max(1.0, sc.end - sc.start);
  const localP = clamp(localT / sDur, 0, 1);

  if (sIdx !== activeSceneIdx) {{
    activeSceneIdx = sIdx;
    sceneBadge.textContent = sc.badge || DATA.badge_top;
    sceneTitle.textContent = sc.title || '';
    sceneSubtitle.textContent = sc.subtitle || '';
    urlText.textContent = sc.url_display || 'skripsilabai.com';
    imgBefore.src = sc.before_uri || '';
    imgAfter.src = sc.after_uri || sc.before_uri || '';
    const hl = sc.highlights || [];
    callout0.textContent = hl[0] || '';
    callout0.style.display = hl[0] ? 'inline-flex' : 'none';
    callout1.textContent = hl[1] || '';
    callout1.style.display = hl[1] ? 'inline-flex' : 'none';

    const curStep = Number(sc.step_index ?? 0);
    stepEls.forEach((el, idx) => {{
      el.className = 'step-pill' + (idx < curStep ? ' done' : (idx === curStep ? ' active' : ''));
    }});
  }}

  // 4. Scene Header Entrance / Exit
  const hdrIn = easeOutCubic(localT / 0.45);
  const hdrOut = localT > sDur - 0.35 ? 1 - easeInOutCubic((localT - (sDur - 0.35)) / 0.35) : 1;
  sceneHeader.style.opacity = String((hdrIn * hdrOut).toFixed(3));
  sceneHeader.style.transform = `translate3d(0, ${{( (1 - hdrIn) * 26 ).toFixed(1)}}px, 0)`;

  // 5. DUAL-LAYER STRAIGHT (LURUS) CINEMA CAMERA CHOREOGRAPHY
  // 100% straight horizontal/vertical alignment (ZERO tilt/miring!), smooth slide-in/out & crisp 1.56x inner zoom onto target!
  const cx = Number(sc.click_x ?? 0.65);
  const cy = Number(sc.click_y ?? 0.50);
  const clickTime = Number(sc.click_local_t ?? (sDur * 0.44));
  const zoomStart = Math.max(0.50, clickTime - 0.85);
  const zoomHoldEnd = Math.min(sDur - 1.15, clickTime + 1.85);
  const zoomOutEnd = Math.min(sDur - 0.35, zoomHoldEnd + 0.90);

  const innerZoomMax = Number(sc.zoom_max ?? 1.56);
  const maxPanX = 972 * (innerZoomMax - 1) * 0.5;
  const maxPanY = 696 * (innerZoomMax - 1) * 0.5;
  const targetInnerX = clamp((0.5 - cx) * 972 * innerZoomMax, -maxPanX, maxPanX);
  const targetInnerY = clamp((0.48 - cy) * 696 * innerZoomMax, -maxPanY, maxPanY);
  const dirSign = (sIdx % 2 === 0) ? 1 : -1;

  let rigScale = 1.0;
  let rigX = 0;
  let rigY = 0;
  let cardOpacity = 1.0;

  let innerScale = 1.0;
  let innerX = 0;
  let innerY = 0;

  // Phase A: Smooth Straight Glide-In (0 -> 0.55s)
  if (localT < 0.55) {{
    const p = easeOutCubic(localT / 0.55);
    rigScale = lerp(0.92, 1.0, p);
    rigX = lerp(95 * dirSign, 0, p);
    rigY = lerp(24, 0, p);
    cardOpacity = lerp(0, 1, clamp(localT / 0.32, 0, 1));
  }}
  // Phase B: Smooth Camera Zoom-In onto Click Target (synced right before click!)
  else if (localT >= zoomStart && localT < clickTime + 0.20) {{
    const p = easeInOutCubic((localT - zoomStart) / Math.max(0.25, (clickTime + 0.20) - zoomStart));
    rigScale = lerp(1.0, 1.045, p);
    innerScale = lerp(1.0, innerZoomMax, p);
    innerX = lerp(0, targetInnerX, p);
    innerY = lerp(0, targetInnerY, p);
  }}
  // Phase C: Hold Zoomed-In on Result with Gentle Dolly-Out
  else if (localT >= clickTime + 0.20 && localT < zoomHoldEnd) {{
    const drift = (localT - (clickTime + 0.20)) / Math.max(0.2, zoomHoldEnd - (clickTime + 0.20));
    rigScale = lerp(1.045, 1.03, drift);
    innerScale = lerp(innerZoomMax, Math.max(1.22, innerZoomMax - 0.14), drift);
    innerX = lerp(targetInnerX, targetInnerX * 0.78, drift);
    innerY = lerp(targetInnerY, targetInnerY * 0.78, drift);
  }}
  // Phase D: Smooth Pull-Back to Full Crisp Straight View
  else if (localT >= zoomHoldEnd && localT < zoomOutEnd) {{
    const p = easeInOutCubic((localT - zoomHoldEnd) / Math.max(0.2, zoomOutEnd - zoomHoldEnd));
    rigScale = lerp(1.03, 1.0, p);
    innerScale = lerp(Math.max(1.22, innerZoomMax - 0.14), 1.0, p);
    innerX = lerp(targetInnerX * 0.78, 0, p);
    innerY = lerp(targetInnerY * 0.78, 0, p);
  }}
  // Phase E: Smooth Straight Exit Transition
  else if (localT >= sDur - 0.36 && sIdx < DATA.scenes.length - 1) {{
    const p = easeInOutCubic((localT - (sDur - 0.36)) / 0.36);
    rigScale = lerp(1.0, 0.92, p);
    rigX = lerp(0, -110 * dirSign, p);
    cardOpacity = lerp(1, 0, p);
  }} else {{
    rigScale = 1.0 + Math.sin(localT * 1.4) * 0.008;
  }}

  const floatY = Math.sin(t * 1.8) * 3.0;
  cameraRig.style.opacity = String(cardOpacity.toFixed(3));
  cameraRig.style.transform =
    `translate3d(${{rigX.toFixed(1)}}px, ${{(rigY + floatY).toFixed(1)}}px, 0) ` +
    `scale(${{rigScale.toFixed(4)}})`;

  screenCamera.style.transform =
    `translate3d(${{innerX.toFixed(1)}}px, ${{innerY.toFixed(1)}}px, 0) scale(${{innerScale.toFixed(4)}})`;

  // Specular Light Glare Sweep across Browser Card
  const glareX = lerp(-420, 460, localP);
  glassGlare.style.transform = `translate3d(${{glareX.toFixed(1)}}px, 0, 0)`;

  // 6. Before -> After Live UI State Crossfade (triggered cleanly right after click!)
  const afterAlpha = clamp((localT - (clickTime + 0.08)) / 0.32, 0, 1);
  imgAfter.style.opacity = String(easeOutCubic(afterAlpha).toFixed(3));

  // 7. Animated Cursor Glide + Click Press + Focus Ring + Electric Ripple
  const screenW = 972;
  const screenH = 696;
  const tx = cx * screenW;
  const ty = cy * screenH;
  const sx = (cx > 0.5 ? 0.16 : 0.84) * screenW;
  const sy = Math.min(0.86, cy + 0.28) * screenH;

  const glideStart = Math.max(0.25, clickTime - 0.95);
  const glideP = easeInOutCubic((localT - glideStart) / Math.max(0.2, clickTime - glideStart));
  // Curved Bezier arc for natural hand motion
  const arcX = lerp(sx, tx, glideP) + Math.sin(glideP * Math.PI) * (cx > 0.5 ? -42 : 42);
  const arcY = lerp(sy, ty, glideP) - Math.sin(glideP * Math.PI) * 56;

  let cursorScale = 1.0;
  if (localT >= clickTime - 0.06 && localT <= clickTime + 0.22) {{
    const pressP = (localT - (clickTime - 0.06)) / 0.28;
    cursorScale = 1.0 - Math.sin(clamp(pressP, 0, 1) * Math.PI) * 0.24;
  }}
  const cursorAlpha =
    clamp((localT - 0.20) / 0.25, 0, 1) *
    (localT > clickTime + 1.4 ? clamp(1 - (localT - (clickTime + 1.4)) / 0.4, 0, 1) : 1);

  cursorWrap.style.opacity = String(cursorAlpha.toFixed(3));
  cursorWrap.style.transform = `translate3d(${{arcX.toFixed(1)}}px, ${{arcY.toFixed(1)}}px, 0) scale(${{cursorScale.toFixed(3)}})`;

  // Focus Ring around Target before/at click
  focusRing.style.left = tx.toFixed(1) + 'px';
  focusRing.style.top = ty.toFixed(1) + 'px';
  if (localT >= clickTime - 0.55 && localT <= clickTime + 0.75) {{
    const fp = clamp((localT - (clickTime - 0.55)) / 0.35, 0, 1);
    const fOut = localT > clickTime + 0.35 ? 1 - clamp((localT - (clickTime + 0.35)) / 0.40, 0, 1) : 1;
    const pulse = 1 + Math.sin(localT * 10) * 0.07;
    focusRing.style.opacity = String((fp * fOut * 0.95).toFixed(3));
    focusRing.style.transform = `scale(${{(pulse * lerp(1.3, 1.0, fp)).toFixed(3)}})`;
  }} else {{
    focusRing.style.opacity = '0';
  }}

  // Click Ripple Expansion at clickTime
  clickRipple.style.left = tx.toFixed(1) + 'px';
  clickRipple.style.top = ty.toFixed(1) + 'px';
  if (localT >= clickTime && localT <= clickTime + 0.55) {{
    const rp = (localT - clickTime) / 0.55;
    clickRipple.style.opacity = String((1 - rp).toFixed(3));
    clickRipple.style.transform = `scale(${{(0.35 + rp * 1.45).toFixed(3)}})`;
  }} else {{
    clickRipple.style.opacity = '0';
  }}

  // 8. Floating 3D Callout Pills Spring Pop-In
  const c0p = easeOutBack((localT - 0.55) / 0.45);
  const c1p = easeOutBack((localT - (clickTime + 0.25)) / 0.45);
  const cOut = localT > sDur - 0.32 ? 1 - clamp((localT - (sDur - 0.32)) / 0.32, 0, 1) : 1;
  callout0.style.opacity = String((clamp((localT - 0.55) / 0.22, 0, 1) * cOut).toFixed(3));
  callout0.style.transform = `translate3d(0, ${{( (1 - clamp(c0p, 0, 1.15)) * 28 ).toFixed(1)}}px, 0) scale(${{(0.85 + 0.15 * clamp(c0p, 0, 1.08)).toFixed(3)}})`;
  callout1.style.opacity = String((clamp((localT - (clickTime + 0.25)) / 0.22, 0, 1) * cOut).toFixed(3));
  callout1.style.transform = `translate3d(0, ${{( (1 - clamp(c1p, 0, 1.15)) * 28 ).toFixed(1)}}px, 0) scale(${{(0.85 + 0.15 * clamp(c1p, 0, 1.08)).toFixed(3)}})`;

  // 9. Word-by-Word Karaoke Subtitles
  let activeBeat = null;
  for (let i = 0; i < sc.beats.length; i++) {{
    const b = sc.beats[i];
    if (t >= b.start - 0.04 && t <= b.end + 0.12) {{
      activeBeat = b;
      break;
    }}
  }}
  if (!activeBeat || !activeBeat.words || activeBeat.words.length === 0 || t < 0.75) {{
    captionBox.style.display = 'none';
  }} else {{
    captionBox.style.display = 'inline-flex';
    captionBox.textContent = '';
    for (let wi = 0; wi < activeBeat.words.length; wi++) {{
      const w = activeBeat.words[wi];
      const sp = document.createElement('span');
      let cls = 'k-word';
      if (t >= w.start - 0.02 && t <= w.end + 0.04) cls += ' active';
      else if (t > w.end + 0.04) cls += ' spoken';
      sp.className = cls;
      sp.textContent = w.text;
      captionBox.appendChild(sp);
    }}
  }}
}};
</script>
</body>
</html>
"""
    with open(out_html, "w", encoding="utf-8") as f:
        f.write(html)


def build_video_for_day(day_num, captures_dir, out_mp4, voice_gender="female", use_elevenlabs=True, bgm_name="bgm_tech_synth.wav", force_refresh_vo=False):
    topics = load_json(TOPICS_FILE, [])
    topic = next((t for t in topics if t["day"] == day_num), topics[0])
    print(f"\n=== Building 2.5D/3D Cinema Promo: Day {day_num} ({topic['slug']}) ===")

    captures_meta = load_json(os.path.join(captures_dir, "captures_meta.json"), {})
    if not captures_meta:
        raise RuntimeError(f"Missing captures_meta.json in {captures_dir}. Run render_content.mjs first.")

    el_cfg = get_elevenlabs_config() if use_elevenlabs else {}
    work_dir = os.path.join(captures_dir, "_cinema_work")
    os.makedirs(work_dir, exist_ok=True)

    voice_clips = []
    sfx_events = []
    timeline_scenes = []

    # Reserve 0.80s at start for crisp high-CTR intro cover frame + whoosh into Scene 1
    cursor_t = 0.80
    sfx_events.append({"file": "sfx_whoosh.wav", "time": 0.55, "volume": 0.42})

    scenes = topic.get("video_scenes", [])
    for s_idx, sc in enumerate(scenes):
        sc_start = cursor_t
        ckey = sc.get("capture_key", "")
        meta = captures_meta.get(ckey, {})

        before_path = meta.get("before") or ""
        after_path = meta.get("after") or before_path
        click_xy = meta.get("cursor_target") or meta.get("click") or [0.65, 0.50]
        click_x = float(click_xy[0]) if isinstance(click_xy, list) and len(click_xy) >= 2 else 0.65
        click_y = float(click_xy[1]) if isinstance(click_xy, list) and len(click_xy) >= 2 else 0.50

        if s_idx > 0:
            sfx_events.append({"file": "sfx_whip_whoosh.wav", "time": max(0.0, sc_start - 0.18), "volume": 0.36})

        beats_out = []
        natural_day = NATURAL_SCRIPTS.get(day_num)
        if natural_day and s_idx < len(natural_day):
            sub_beats = [{"say": s, "caption": c} for (s, c) in natural_day[s_idx]]
        else:
            sub_beats = sc.get("sub_beats", [])
        for b_idx, beat in enumerate(sub_beats):
            say_text = beat.get("say", "").strip()
            cap_text = beat.get("caption", say_text).strip()
            wav_path = os.path.join(work_dir, f"s{s_idx}_b{b_idx}.wav")
            dur = synthesize_tts_segment(
                say_text,
                wav_path,
                el_cfg=el_cfg,
                voice_gender=voice_gender,
                use_elevenlabs=use_elevenlabs,
                force_refresh=force_refresh_vo,
            )
            b_start = cursor_t + 0.12
            b_end = b_start + dur
            voice_clips.append({"wav": wav_path, "start": b_start, "end": b_end})
            beats_out.append(
                {
                    "start": round(b_start, 3),
                    "end": round(b_end, 3),
                    "caption": cap_text,
                    "words": build_word_timings(cap_text, b_start, dur),
                }
            )
            cursor_t = b_end + 0.18

        sc_end = max(sc_start + 3.8, cursor_t + 0.35)
        cursor_t = sc_end
        sc_dur = sc_end - sc_start

        # Sync click EXACTLY to the end of Beat 1 so narration and UI reveal match 100%!
        if beats_out:
            click_local_t = round(max(1.2, (beats_out[0]["end"] - sc_start) - 0.10), 3)
        else:
            click_local_t = round(min(sc_dur * 0.44, 2.5), 3)
        zoom_sfx_t = sc_start + max(0.35, click_local_t - 0.70)
        click_sfx_t = sc_start + click_local_t
        reveal_sfx_t = click_sfx_t + 0.16
        pop_sfx_t = sc_start + 0.55

        sfx_events.append({"file": "sfx_soft_pop.wav", "time": pop_sfx_t, "volume": 0.28})
        sfx_events.append({"file": "sfx_scan_tech.wav", "time": zoom_sfx_t, "volume": 0.22})
        sfx_events.append({"file": "sfx_metallic_click.wav", "time": click_sfx_t, "volume": 0.50})
        sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": reveal_sfx_t, "volume": 0.34})

        timeline_scenes.append(
            {
                "step_index": sc.get("step_index", s_idx),
                "badge": sc.get("badge", ""),
                "title": sc.get("title", ""),
                "subtitle": sc.get("subtitle", ""),
                "url_display": sc.get("url_display", "skripsilabai.com"),
                "highlights": sc.get("highlights", []),
                "before_uri": img_to_data_uri(before_path),
                "after_uri": img_to_data_uri(after_path),
                "click_x": round(click_x, 3),
                "click_y": round(click_y, 3),
                "click_local_t": click_local_t,
                "start": round(sc_start, 3),
                "end": round(sc_end, 3),
                "beats": beats_out,
            }
        )

    total_duration = round(cursor_t + 0.9, 3)
    sfx_events.append({"file": "sfx_success_fanfare.wav", "time": max(0.5, total_duration - 1.3), "volume": 0.32})

    mixed_m4a = os.path.join(work_dir, "mixed_audio.m4a")
    print(f"  -> Mixing {len(voice_clips)} VO clips + {len(sfx_events)} studio SFX + {bgm_name} ({total_duration:.1f}s)...")
    mix_cinema_audio(voice_clips, sfx_events, total_duration, bgm_name, mixed_m4a)

    logo_uri = img_to_data_uri(os.path.join(SKRIPSI_ROOT, "public/images/logo.png"))
    html_path = os.path.join(work_dir, "scene_cinema.html")
    print("  -> Generating 2.5D/3D GSAP HTML scene...")
    generate_cinema_html(topic, timeline_scenes, logo_uri, total_duration, html_path)

    os.makedirs(os.path.dirname(out_mp4), exist_ok=True)
    print(f"  -> Rendering 1080x1920 30fps MP4 -> {out_mp4}...")
    subprocess.run(
        [
            "node",
            RENDER_HTML_MJS,
            "--html",
            html_path,
            "--output",
            out_mp4,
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
    print(f"  -> DONE! Saved {out_mp4} ({os.path.getsize(out_mp4) / (1024*1024):.2f} MB)")


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--day", type=int, required=True)
    parser.add_argument("--captures-dir", type=str, required=True)
    parser.add_argument("--output", type=str, required=True)
    parser.add_argument("--voice", type=str, default="female", choices=["female", "male"])
    parser.add_argument("--bgm", type=str, default="bgm_tech_synth.wav")
    parser.add_argument("--no-elevenlabs", action="store_true")
    parser.add_argument("--refresh-vo", action="store_true")
    args = parser.parse_args()

    build_video_for_day(
        day_num=args.day,
        captures_dir=args.captures_dir,
        out_mp4=args.output,
        voice_gender=args.voice,
        use_elevenlabs=not args.no_elevenlabs,
        bgm_name=args.bgm,
        force_refresh_vo=args.refresh_vo,
    )


if __name__ == "__main__":
    main()
