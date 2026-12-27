#!/usr/bin/env python3
"""
SkripsiLab AI — 100% Real-Capture + ElevenLabs Exact Word-Timestamp Master Tutorial (1080x1920 · 30fps)
- Uses ElevenLabs `/with-timestamps` API (character-level alignment -> exact millisecond word karaoke!)
- Energetic upbeat male voice (`speed: 1.12, stability: 0.52, style: 0.55`) — ZERO sleepy mid-video drift!
- Subtitle text matches spoken VO 1-to-1 (chunked into crisp 6-word karaoke groups, exact display prettification)
- Clean pronunciation: "Skripsi Lab AI", "skripsi lab AI dot com", "AI", "nim"
- 100% REAL live captures of SkripsiLab AI (native 1180x924 -> 980x767, ZERO gepeng, ZERO cut-off menu!)
- Includes ALL 7 Workspace tabs (Sampul -> Bab I-V -> Daftar Pustaka), Pengaturan Sitasi, Simulasi Sidang score 9.2/10, 13 PPT themes, and Royal Blue Closing CTA!
"""
import argparse
import base64
import json
import os
import re
import subprocess
import sys

sys.path.insert(0, "/opt/homebrew/var/www/kantor-ai/scripts")
import skripsilab_cinema_promo as engine

CAP_DIR = "/Users/muhalwisyahrir/.gemini/antigravity/brain/763e179a-3751-42dc-825b-ff5bc93710bf/scratch/skripsilab-real-flow"
OUT_DIR = "/opt/homebrew/var/www/skripsi Ai/storage/app/marketing/cinema-25d"
WORK_DIR = "/Users/muhalwisyahrir/.gemini/antigravity/brain/763e179a-3751-42dc-825b-ff5bc93710bf/scratch/skripsilab-real-master-v4"


# Punchy, energetic, natural Indonesian sentences — subtitle auto-generated 1-to-1 from exact spoken words!
SCENES_CONFIG = [
    {
        "id": "cari_judul",
        "title": "Cari 10 Ide Judul Skripsi Otomatis",
        "subtitle": "Ketik topik, scroll semua 10 pilihan judul, lalu pilih yang paling cocok",
        "url": "skripsilabai.com/app/cari-judul",
        "beats": [
            "Lagi stuck skripsi dan bingung mulai dari mana? Tenang, cobain Skripsi Lab AI!",
            "Pertama, masuk menu Cari Judul, ketik topikmu, pilih metode dan prodi, lalu klik Temukan Sepuluh Judul!",
            "Langsung keluar sepuluh rekomendasi judul spesifik! Tinggal scroll ke bawah buat lihat semuanya.",
            "Udah nemu yang paling pas? Langsung klik Gunakan Judul!",
        ],
    },
    {
        "id": "buat_proyek",
        "title": "Lengkapi Form & Pengaturan Sitasi",
        "subtitle": "Judul terisi otomatis — atur identitas, gaya sitasi APA 7th, spasi & sumber Sinta/Scopus",
        "url": "skripsilabai.com/app/create",
        "beats": [
            "Judul pilihanmu otomatis langsung masuk ke form proyek! Lengkapi jurusan, nama, nim, dan kampusmu.",
            "Scroll ke bawah buat atur Pengaturan Sitasi sesuai pedoman kampus! Mulai dari tahun jurnal, gaya sitasi APA tujuh, spasi satu koma lima, sampai sumber Sinta dan Scopus.",
            "Sudah beres semua? Langsung klik Buat Proyek dan Buka Workspace!",
        ],
    },
    {
        "id": "workspace_generate",
        "title": "Generate Bab I–V Live di Workspace",
        "subtitle": "1 klik Susun Skripsi — AI menyusun naskah A4 berurutan 0 sampai 100 persen",
        "url": "skripsilabai.com/project/workspace",
        "beats": [
            "Nah ini dia Workspace Penulisan! Semua struktur dari Sampul sampai Bab lima udah siap di kiri. Klik tombol biru Susun Skripsi Bab satu sampai lima!",
            "Lihat prosesnya jalan live dari nol sampai seratus persen! AI menyusun Sampul, Bab satu sampai Bab lima, dan Daftar Pustaka secara berurutan.",
            "Selesai seratus persen! Naskahmu langsung rapi di kertas A empat, lengkap dari Sampul, Bab satu, Bab dua, Bab tiga, Bab empat, Bab lima, sampai Daftar Pustaka ber-DOI!",
        ],
    },
    {
        "id": "export_word_pdf",
        "title": "Atur Format Pedoman Kampus & Export Word / PDF",
        "subtitle": "Margin, font & spasi bebas diubah sesuai pedoman kampus — langsung unduh siap cetak",
        "url": "skripsilabai.com/project/workspace#export",
        "beats": [
            "Margin, jenis font, dan spasi di kiri bawah bisa kamu ubah-ubah sesuai pedoman kampusmu! Kalau udah pas, klik tombol Word buat unduh.",
            "Atau klik tombol pe de ef di sebelahnya! Langsung terunduh rapi siap cetak buat bimbingan.",
        ],
    },
    {
        "id": "simulasi_sidang",
        "title": "Latihan Simulasi Sidang Penguji AI",
        "subtitle": "Atur karakter penguji, jawab pertanyaan sesuai skripsimu & lihat skor evaluasi",
        "url": "skripsilabai.com/app/simulasi-sidang",
        "beats": [
            "Sebelum maju sidang, wajib latihan di Simulasi Sidang! Pilih karakter dosen penguji, lalu klik Mulai Sidang.",
            "Dosen penguji AI langsung kasih pertanyaan tajam sesuai isi skripsimu lengkap kisi-kisinya! Ketik jawabanmu, lalu klik Selesai dan Lihat Skor Evaluasi.",
            "Langsung keluar hasil evaluasi, skor penilaian, dan saran perbaikannya! Hari H sidang jadi makin tenang dan percaya diri.",
        ],
    },
    {
        "id": "ppt_sidang",
        "title": "Terakhir: Generate PPT Sidang 13 Tema",
        "subtitle": "Pilih desain template favoritmu, cek pratinjau slide & unduh file .pptx",
        "url": "skripsilabai.com/app/generate-ppt",
        "beats": [
            "Terakhir buat presentasi sidang, masuk Generate slide presentasi! Ada tiga belas tema desain modern yang bisa langsung kamu ganti tampilannya.",
            "Semua slide dari cover sampai isi udah tersusun rapi! Tinggal klik Unduh, file presentasimu langsung siap tampil.",
        ],
    },
    {
        "id": "closing_cta",
        "title": "SkripsiLab AI",
        "subtitle": "Semua Kebutuhan Skripsi dalam Satu Workspace!",
        "url": "skripsilabai.com",
        "beats": [
            "Semua kebutuhan skripsimu beres dalam satu workspace! Yuk daftar gratis dan cobain sekarang di skripsi lab AI dot com, klik link di bio ya!",
        ],
    },
]


# Display prettifiers (exact multi-word spoken sequence -> crisp display token, preserving exact start/end timestamps!)
DISPLAY_PHRASES = [
    (["skripsi", "lab", "ai", "dot", "com"], "skripsilabai.com"),
    (["skripsi", "lab", "ai"], "SkripsiLab AI"),
    (["a", "empat"], "A4"),
    (["pe", "de", "ef"], "PDF"),
    (["apa", "tujuh"], "APA 7th"),
    (["empat", "empat", "tiga", "tiga"], "4-4-3-3"),
    (["satu", "koma", "lima"], "1,5"),
]

SINGLE_PRETTY = {
    "nim": "NIM",
    "ai": "AI",
    "sinta": "SINTA",
    "scopus": "Scopus",
    "ber-doi": "ber-DOI",
    "word": "Word",
}


def norm_word(w):
    return re.sub(r"[^a-z0-9\-]", "", w.lower())


def alignment_to_words(alignment, time_offset=0.0):
    """Convert ElevenLabs character-level alignment into exact millisecond word tokens."""
    chars = alignment.get("characters", [])
    starts = alignment.get("character_start_times_seconds", [])
    ends = alignment.get("character_end_times_seconds", [])
    raw_words = []
    cur_text = ""
    cur_start = None
    cur_end = None

    for ch, st, en in zip(chars, starts, ends):
        if ch.isspace():
            if cur_text:
                raw_words.append({"text": cur_text, "start": cur_start, "end": cur_end})
                cur_text = ""
                cur_start = None
                cur_end = None
        else:
            if cur_start is None:
                cur_start = float(st)
            cur_end = float(en)
            cur_text += ch
    if cur_text:
        raw_words.append({"text": cur_text, "start": cur_start, "end": cur_end})

    # Merge phonetic phrases into crisp display tokens while keeping exact waveform start/end!
    merged = []
    i = 0
    while i < len(raw_words):
        matched = False
        for seq, disp in DISPLAY_PHRASES:
            n = len(seq)
            if i + n <= len(raw_words):
                slice_norm = [norm_word(raw_words[i + k]["text"]) for k in range(n)]
                if slice_norm == seq:
                    # Keep trailing punctuation from last word if any
                    tail_punct = re.findall(r"[!?.,]+$", raw_words[i + n - 1]["text"])
                    suffix = tail_punct[0] if tail_punct else ""
                    merged.append({
                        "text": disp + suffix,
                        "start": round(raw_words[i]["start"] + time_offset, 3),
                        "end": round(raw_words[i + n - 1]["end"] + time_offset, 3),
                    })
                    i += n
                    matched = True
                    break
        if not matched:
            w = raw_words[i]
            nw = norm_word(w["text"])
            disp = w["text"]
            if nw in SINGLE_PRETTY:
                tail_punct = re.findall(r"[!?.,]+$", w["text"])
                disp = SINGLE_PRETTY[nw] + (tail_punct[0] if tail_punct else "")
            merged.append({
                "text": disp,
                "start": round(w["start"] + time_offset, 3),
                "end": round(w["end"] + time_offset, 3),
            })
            i += 1
    return merged


def chunk_words_for_karaoke(words, max_words=6):
    """Split word list into crisp 5-6 word karaoke chunks (respecting sentence punctuation)."""
    chunks = []
    cur = []
    for w in words:
        cur.append(w)
        ends_sent = bool(re.search(r"[!?.]$", w["text"]))
        if len(cur) >= max_words or (ends_sent and len(cur) >= 3):
            chunks.append({
                "start": cur[0]["start"],
                "end": cur[-1]["end"],
                "words": cur,
            })
            cur = []
    if cur:
        chunks.append({
            "start": cur[0]["start"],
            "end": cur[-1]["end"],
            "words": cur,
        })
    return chunks


def synthesize_elevenlabs_with_timestamps(text, out_wav, out_meta_json, el_cfg, voice_gender="male", force_refresh=False):
    """Synthesize energetic ElevenLabs audio WITH exact character timestamps (no silent trim shift!)."""
    if not force_refresh and os.path.exists(out_wav) and os.path.exists(out_meta_json) and os.path.getsize(out_wav) > 4000:
        meta = engine.load_json(out_meta_json, {})
        return meta.get("duration", engine.get_audio_duration(out_wav)), meta.get("alignment", {})

    keys = []
    if el_cfg.get("api_key"):
        keys.append(el_cfg["api_key"])
    for k in el_cfg.get("accounts_pool", []):
        if k and k not in keys:
            keys.append(k)

    voice_id = (el_cfg.get("voice_male") if voice_gender == "male" else el_cfg.get("voice_female")) or "eESTQeTcGUli0jYysKtx"
    payload = json.dumps({
        "text": text,
        "model_id": "eleven_multilingual_v2",
        "voice_settings": {
            "stability": 0.52,
            "similarity_boost": 0.82,
            "style": 0.55,
            "use_speaker_boost": True,
            "speed": 1.12,
        },
    })

    resp_json = None
    for k_idx, api_key in enumerate(keys):
        url = f"https://api.elevenlabs.io/v1/text-to-speech/{voice_id}/with-timestamps?output_format=mp3_44100_128"
        res = subprocess.run(
            [
                "curl", "-sS", "-X", "POST", url,
                "-H", f"xi-api-key: {api_key}",
                "-H", "Content-Type: application/json",
                "--data-raw", payload,
            ],
            capture_output=True, text=True, timeout=40,
        )
        if res.returncode == 0 and res.stdout.strip().startswith("{"):
            d = json.loads(res.stdout)
            if d.get("audio_base64") and d.get("alignment"):
                resp_json = d
                print(f"    [TTS+TS] ElevenLabs OK (voice={voice_gender}, key=#{k_idx+1}, speed=1.12, chars={len(d['alignment'].get('characters',[]))})")
                break
        print(f"    [TTS+TS] Key #{k_idx+1} failed, trying next...")

    if not resp_json:
        raise RuntimeError("ElevenLabs with-timestamps failed on all keys")

    mp3_path = out_wav.replace(".wav", ".mp3")
    with open(mp3_path, "wb") as f:
        f.write(base64.b64decode(resp_json["audio_base64"]))

    # IMPORTANT: Do NOT silenceremove the start — keep exact 0.000s timestamp alignment!
    subprocess.run(
        ["ffmpeg", "-y", "-i", mp3_path, "-ar", "44100", "-ac", "1", out_wav],
        check=True, capture_output=True,
    )
    if os.path.exists(mp3_path):
        os.remove(mp3_path)

    dur = engine.get_audio_duration(out_wav)
    alignment = resp_json["alignment"]
    with open(out_meta_json, "w", encoding="utf-8") as f:
        json.dump({"duration": dur, "alignment": alignment}, f)
    return dur, alignment


def generate_html(payload, out_html):
    data_json = json.dumps(payload, ensure_ascii=False)
    html = f"""<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=1080, height=1920, initial-scale=1.0" />
<title>SkripsiLab AI — Exact Word-Synced Master Tutorial</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  html, body {{
    width: 1080px; height: 1920px; overflow: hidden; background: #070D1F;
    font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Plus Jakarta Sans", "Inter", "Segoe UI", sans-serif;
    color: #F8FAFC; -webkit-font-smoothing: antialiased;
  }}

  .studio-bg {{
    position: absolute; inset: 0;
    background:
      radial-gradient(880px 760px at 18% 12%, rgba(37, 99, 235, 0.34), transparent 64%),
      radial-gradient(840px 780px at 85% 82%, rgba(79, 70, 229, 0.30), transparent 62%),
      linear-gradient(168deg, #070D1F 0%, #0D1633 52%, #081024 100%);
  }}
  .grid-floor {{
    position: absolute; left: -240px; right: -240px; bottom: -140px; height: 700px;
    background-image:
      linear-gradient(rgba(96, 165, 250, 0.12) 1.5px, transparent 1.5px),
      linear-gradient(90deg, rgba(96, 165, 250, 0.12) 1.5px, transparent 1.5px);
    background-size: 64px 64px;
    transform: perspective(900px) rotateX(68deg); transform-origin: center bottom;
    mask-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 55%, transparent 100%);
    -webkit-mask-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 55%, transparent 100%);
  }}

  .top-bar {{ position: absolute; top: 48px; left: 48px; right: 48px; z-index: 40; }}
  .brand-row {{ display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }}
  .brand-left {{ display: flex; align-items: center; gap: 14px; }}
  .brand-logo {{
    width: 44px; height: 44px; border-radius: 13px;
    background: linear-gradient(135deg, #2563EB, #4F46E5);
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 20px rgba(37,99,235,0.45);
    border: 1.5px solid rgba(255,255,255,0.25); overflow: hidden;
  }}
  .brand-logo img {{ width: 32px; height: 32px; object-fit: contain; }}
  .brand-name {{ font-size: 27px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.02em; }}
  .brand-url {{
    font-size: 21px; font-weight: 700; color: #93C5FD;
    background: rgba(37, 99, 235, 0.18); border: 1px solid rgba(147, 197, 253, 0.3);
    padding: 7px 18px; border-radius: 999px;
  }}
  .progress-track {{ width: 100%; height: 6px; border-radius: 999px; background: rgba(255,255,255,0.12); overflow: hidden; }}
  .progress-fill {{
    height: 100%; width: 0%; border-radius: 999px;
    background: linear-gradient(90deg, #38BDF8, #3B82F6, #818CF8);
    box-shadow: 0 0 14px rgba(56, 189, 248, 0.8);
  }}

  .scene-header {{ position: absolute; top: 158px; left: 48px; right: 48px; text-align: center; z-index: 30; }}
  .scene-title {{
    font-size: 46px; font-weight: 900; line-height: 1.13; letter-spacing: -0.025em;
    color: #FFFFFF; text-shadow: 0 6px 24px rgba(0,0,0,0.45); margin-bottom: 10px;
  }}
  .scene-subtitle {{ font-size: 23px; font-weight: 500; color: #CBD5E1; line-height: 1.32; max-width: 940px; margin: 0 auto; }}

  .stage-viewport {{ position: absolute; top: 344px; left: 0; width: 1080px; height: 870px; z-index: 20; }}
  .camera-rig {{ position: absolute; left: 50px; top: 18px; width: 980px; height: 819px; transform-origin: center center; }}
  .browser-card {{
    position: relative; width: 980px; height: 819px; border-radius: 26px; background: #FFFFFF;
    box-shadow: 0 40px 85px rgba(2, 6, 23, 0.78), 0 12px 32px rgba(37, 99, 235, 0.30), 0 0 0 2px rgba(255, 255, 255, 0.22);
    overflow: hidden;
  }}
  .browser-chrome {{
    height: 52px; background: linear-gradient(180deg, #F8FAFC 0%, #EEF2F7 100%);
    border-bottom: 1.5px solid #E2E8F0; display: flex; align-items: center; padding: 0 20px; gap: 14px;
    position: relative; z-index: 10;
  }}
  .dots {{ display: flex; gap: 8px; }}
  .dot {{ width: 13px; height: 13px; border-radius: 999px; }}
  .dot.r {{ background: #FF5F56; }} .dot.y {{ background: #FFBD2E; }} .dot.g {{ background: #27C93F; }}
  .url-pill {{
    flex: 1; max-width: 560px; margin: 0 auto; height: 32px; border-radius: 10px;
    background: #FFFFFF; border: 1px solid #CBD5E1;
    display: flex; align-items: center; justify-content: center; gap: 7px;
    font-size: 16px; font-weight: 700; color: #334155;
  }}

  .screen-wrap {{ position: relative; width: 980px; height: 767px; overflow: hidden; background: #F8FAFC; }}
  .screen-camera {{ position: absolute; inset: 0; width: 980px; height: 767px; transform-origin: center center; }}
  .screen-img {{ position: absolute; inset: 0; width: 980px; height: 767px; display: block; }}

  .ws-loading-box {{
    position: absolute; left: 245px; top: 96px; right: 34px; bottom: 54px; z-index: 22;
    background: rgba(248, 250, 252, 0.93); backdrop-filter: blur(6px); border-radius: 18px;
    display: none; align-items: center; justify-content: center;
  }}
  .loading-card {{
    width: 560px; background: #FFFFFF; border-radius: 22px; border: 1.5px solid #BFDBFE;
    padding: 28px 30px; box-shadow: 0 24px 55px rgba(37,99,235,0.18); text-align: center; color: #0F172A;
  }}
  .spinner-ring {{ width: 52px; height: 52px; margin: 0 auto 14px; border-radius: 999px; border: 5px solid #DBEAFE; border-top-color: #2563EB; }}
  .load-bar-bg {{ width: 100%; height: 14px; border-radius: 999px; background: #E2E8F0; overflow: hidden; margin: 14px 0 8px; }}
  .load-bar-fill {{ height: 100%; width: 0%; border-radius: 999px; background: linear-gradient(90deg, #2563EB, #38BDF8); }}
  .load-steps {{ text-align: left; margin-top: 14px; display: flex; flex-direction: column; gap: 7px; }}
  .load-step-row {{
    display: flex; align-items: center; justify-content: space-between;
    padding: 8px 12px; border-radius: 10px; font-size: 13.5px; font-weight: 700; background: #F8FAFC; color: #64748B;
  }}
  .load-step-row.done {{ background: #ECFDF5; color: #047857; }}
  .load-step-row.active {{ background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; }}

  .app-toast {{
    position: absolute; right: 22px; top: 18px; z-index: 35;
    padding: 12px 18px; border-radius: 14px; background: #0F172A; color: #FFFFFF;
    font-size: 15px; font-weight: 800; border: 1.5px solid #38BDF8;
    box-shadow: 0 16px 36px rgba(2,6,23,0.45); opacity: 0;
  }}
  .click-ripple {{
    position: absolute; width: 110px; height: 110px; margin-left: -55px; margin-top: -55px;
    border-radius: 999px; border: 5px solid #2563EB; pointer-events: none; z-index: 45; opacity: 0;
  }}
  .cursor-wrap {{
    position: absolute; left: 0; top: 0; width: 52px; height: 52px;
    z-index: 50; pointer-events: none;
    filter: drop-shadow(0 8px 14px rgba(2, 6, 23, 0.55)); transform-origin: 6px 4px;
  }}

  .feature-pill-wrap {{
    position: absolute; top: 1234px; left: 56px; right: 56px;
    display: flex; flex-direction: column; align-items: center; gap: 14px; z-index: 35;
  }}
  .feature-pill {{
    padding: 15px 28px; border-radius: 999px; font-size: 24px; font-weight: 800;
    background: linear-gradient(135deg, #2563EB, #4F46E5); color: #FFFFFF;
    border: 1.5px solid rgba(191,219,254,0.55); box-shadow: 0 16px 36px rgba(2,6,23,0.55);
  }}
  .feature-pill-sub {{
    padding: 13px 26px; border-radius: 999px; font-size: 22px; font-weight: 700;
    background: rgba(15, 23, 42, 0.85); color: #E2E8F0; border: 1.5px solid rgba(148,163,184,0.35);
  }}

  /* Crisp 6-Word Karaoke Subtitle (100% Millisecond-Locked to ElevenLabs Alignment!) */
  .caption-zone {{ position: absolute; left: 44px; right: 44px; bottom: 136px; display: flex; justify-content: center; z-index: 75; }}
  .caption-box {{
    display: inline-flex; flex-wrap: wrap; justify-content: center; align-items: center;
    gap: 8px 12px; padding: 20px 30px; border-radius: 26px;
    background: rgba(8, 14, 30, 0.92); border: 1.5px solid rgba(147, 197, 253, 0.32);
    box-shadow: 0 20px 44px rgba(0, 0, 0, 0.65); max-width: 980px;
  }}
  .k-word {{ font-size: 38px; font-weight: 900; line-height: 1.2; color: rgba(241, 245, 249, 0.78); padding: 3px 9px; border-radius: 11px; }}
  .k-word.spoken {{ color: #FFFFFF; }}
  .k-word.active {{
    color: #071226; background: linear-gradient(135deg, #FACC15, #FDE047);
    box-shadow: 0 4px 16px rgba(250, 204, 21, 0.55); transform: scale(1.07);
  }}
  .footer-brand {{ position: absolute; bottom: 58px; left: 50%; transform: translateX(-50%); font-size: 22px; font-weight: 800; color: #93C5FD; z-index: 55; }}

  .intro-cover {{
    position: absolute; inset: 0; z-index: 66;
    display: flex; flex-direction: column; align-items: center; justify-content: flex-start; padding: 130px 64px 260px;
    background:
      radial-gradient(880px 760px at 50% 28%, rgba(37, 99, 235, 0.55), transparent 65%),
      linear-gradient(165deg, rgba(7, 13, 31, 0.96) 0%, rgba(15, 23, 56, 0.98) 100%);
  }}
  .cover-kicker {{
    padding: 12px 28px; border-radius: 999px; background: linear-gradient(135deg, #FACC15, #F59E0B);
    color: #0F172A; font-size: 23px; font-weight: 900; letter-spacing: 0.06em;
    margin-bottom: 30px; box-shadow: 0 10px 28px rgba(245,158,11,0.45);
  }}
  .cover-headline {{ font-size: 64px; font-weight: 950; line-height: 1.09; text-align: center; color: #FFFFFF; letter-spacing: -0.03em; margin-bottom: 36px; max-width: 920px; }}
  .cover-preview {{
    width: 840px; height: 658px; border-radius: 24px; overflow: hidden;
    border: 3px solid rgba(147,197,253,0.65); box-shadow: 0 34px 74px rgba(0,0,0,0.72);
    margin-bottom: 36px; background: #FFF;
  }}
  .cover-preview img {{ width: 100%; height: 100%; display: block; }}
  .cover-brand-bar {{
    display: inline-flex; align-items: center; gap: 14px; padding: 14px 32px; border-radius: 999px;
    background: rgba(255,255,255,0.12); border: 1.5px solid rgba(255,255,255,0.28); font-size: 27px; font-weight: 800; color: #FFFFFF;
  }}

  .closing-cta {{
    position: absolute; inset: 0; z-index: 68; display: none;
    flex-direction: column; align-items: center; justify-content: flex-start;
    padding: 140px 56px 260px;
    background: linear-gradient(180deg, #1D4ED8 0%, #2563EB 45%, #3B49DF 100%);
  }}
  .cta-rings {{ position: relative; width: 220px; height: 220px; display: flex; align-items: center; justify-content: center; margin-bottom: 18px; }}
  .cta-ring {{ position: absolute; border-radius: 999px; border: 2px solid rgba(255,255,255,0.18); }}
  .cta-logo-box {{
    width: 126px; height: 126px; border-radius: 32px;
    background: linear-gradient(135deg, #3B82F6, #6366F1);
    box-shadow: 0 18px 42px rgba(15,23,42,0.35), 0 0 0 3px rgba(255,255,255,0.28);
    display: flex; align-items: center; justify-content: center; overflow: hidden;
  }}
  .cta-logo-box img {{ width: 88px; height: 88px; object-fit: contain; }}
  .cta-title {{ font-size: 62px; font-weight: 950; color: #FFFFFF; letter-spacing: -0.025em; margin-bottom: 10px; text-align: center; }}
  .cta-sub {{ font-size: 30px; font-weight: 700; color: #E0F2FE; margin-bottom: 34px; text-align: center; }}
  .cta-browser {{ width: 890px; border-radius: 24px; overflow: hidden; background: #FFFFFF; box-shadow: 0 34px 70px rgba(15, 23, 42, 0.42); margin-bottom: 42px; }}
  .cta-browser-img {{ width: 890px; height: 615px; object-fit: cover; object-position: top center; display: block; }}
  .cta-url-pill {{
    display: inline-flex; align-items: center; gap: 14px;
    padding: 20px 54px; border-radius: 999px; background: #FFFFFF; color: #1D4ED8;
    font-size: 38px; font-weight: 900; box-shadow: 0 18px 40px rgba(15,23,42,0.28); margin-bottom: 24px;
  }}
  .cta-bio-pill {{
    padding: 14px 34px; border-radius: 999px;
    background: rgba(15, 23, 42, 0.34); border: 1.5px solid rgba(255,255,255,0.38);
    font-size: 25px; font-weight: 800; color: #FFFFFF;
  }}
</style>
</head>
<body>
  <div class="studio-bg"><div class="grid-floor" id="gridFloor"></div></div>

  <div class="top-bar">
    <div class="brand-row">
      <div class="brand-left">
        <div class="brand-logo" id="brandLogo"></div>
        <div class="brand-name">SkripsiLab AI</div>
      </div>
      <div class="brand-url">skripsilabai.com</div>
    </div>
    <div class="progress-track"><div class="progress-fill" id="progressFill"></div></div>
  </div>

  <div class="scene-header" id="sceneHeader">
    <div class="scene-title" id="sceneTitle"></div>
    <div class="scene-subtitle" id="sceneSubtitle"></div>
  </div>

  <div class="stage-viewport" id="stageViewport">
    <div class="camera-rig" id="cameraRig">
      <div class="browser-card">
        <div class="browser-chrome">
          <div class="dots"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span></div>
          <div class="url-pill"><span>🔒</span><span id="urlText">skripsilabai.com</span></div>
        </div>
        <div class="screen-wrap">
          <div class="screen-camera" id="screenCamera">
            <img id="imgBase" class="screen-img" alt="UI" />
            <img id="imgTop" class="screen-img" alt="UI Overlay" style="opacity:0;" />
            <div class="ws-loading-box" id="wsLoading">
              <div class="loading-card">
                <div class="spinner-ring" id="wsSpinner"></div>
                <div style="font-size:21px;font-weight:900;color:#0F172A;">Menyusun Skripsi Lengkap (Bab I–V)...</div>
                <div style="font-size:14px;color:#64748B;margin-top:4px;">Format A4 Margin 4-4-3-3 &amp; sitasi jurnal ber-DOI asli</div>
                <div class="load-bar-bg"><div class="load-bar-fill" id="wsBarFill"></div></div>
                <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:800;color:#2563EB;">
                  <span id="wsStatusTxt">Menyusun Sampul &amp; Bab I...</span>
                  <span id="wsPctTxt">0%</span>
                </div>
                <div class="load-steps">
                  <div class="load-step-row" id="ls0"><span>1. Sampul, Daftar Isi &amp; Bab I Pendahuluan</span><span id="ls0s">...</span></div>
                  <div class="load-step-row" id="ls1"><span>2. Bab II Tinjauan Pustaka + Sitasi DOI</span><span id="ls1s">...</span></div>
                  <div class="load-step-row" id="ls2"><span>3. Bab III Metodologi Penelitian</span><span id="ls2s">...</span></div>
                  <div class="load-step-row" id="ls3"><span>4. Bab IV Hasil &amp; Bab V Penutup</span><span id="ls3s">...</span></div>
                  <div class="load-step-row" id="ls4"><span>5. Daftar Pustaka APA 7th Ber-DOI</span><span id="ls4s">...</span></div>
                </div>
              </div>
            </div>
            <div class="app-toast" id="appToast"></div>
            <div class="click-ripple" id="clickRipple"></div>
            <div class="cursor-wrap" id="cursorWrap">
              <svg viewBox="0 0 36 36" width="50" height="50">
                <path d="M5 3 L5 29 L12.2 22.4 L17.6 33 L22 30.8 L16.6 20.2 L26.5 20.2 Z"
                      fill="#FFFFFF" stroke="#0F172A" stroke-width="2.6" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="feature-pill-wrap" id="featurePillWrap">
    <div class="feature-pill" id="pillPrimary"></div>
    <div class="feature-pill-sub" id="pillSecondary"></div>
  </div>

  <div class="closing-cta" id="closingCta">
    <div class="cta-rings">
      <div class="cta-ring" style="width:220px;height:220px;"></div>
      <div class="cta-ring" style="width:172px;height:172px;"></div>
      <div class="cta-logo-box" id="ctaLogoBox"></div>
    </div>
    <div class="cta-title">SkripsiLab AI</div>
    <div class="cta-sub">Semua Kebutuhan Skripsi dalam Satu Workspace!</div>
    <div class="cta-browser">
      <div class="browser-chrome">
        <div class="dots"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span></div>
        <div class="url-pill"><span>🔒</span><span>skripsilabai.com</span></div>
      </div>
      <img id="ctaLandingImg" class="cta-browser-img" alt="Landing" />
    </div>
    <div class="cta-url-pill"><span>🌐</span><span>skripsilabai.com</span></div>
    <div class="cta-bio-pill">✨ Daftar Gratis &amp; Coba Sekarang — Link di Bio! 👇</div>
  </div>

  <div class="caption-zone"><div class="caption-box" id="captionBox" style="display:none;"></div></div>
  <div class="footer-brand" id="footerBrand">skripsilabai.com · Workspace Skripsi Otomatis</div>

  <div class="intro-cover" id="introCover">
    <div class="cover-kicker">SOLUSI PEJUANG SKRIPSI · DARI NOL SAMPAI SIDANG</div>
    <div class="cover-headline">Lagi Stuck Skripsi &amp; Bingung Mulai dari Mana?</div>
    <div class="cover-preview"><img id="coverPreviewImg" alt="Workspace" /></div>
    <div class="cover-brand-bar"><span>🎓</span><span>SkripsiLab AI · skripsilabai.com</span></div>
  </div>

<script>
const DATA = {data_json};
window.DURATION = DATA.duration;

const IMG = DATA.images;
const PT = DATA.points;
const CHUNKS = DATA.karaoke_chunks || [];

const logoBox = document.getElementById('brandLogo');
const ctaLogoBox = document.getElementById('ctaLogoBox');
if (DATA.logo_uri) {{
  const i1 = document.createElement('img'); i1.src = DATA.logo_uri; logoBox.appendChild(i1);
  const i2 = document.createElement('img'); i2.src = DATA.logo_uri; ctaLogoBox.appendChild(i2);
}} else {{ logoBox.textContent = '🎓'; ctaLogoBox.textContent = '🎓'; }}
document.getElementById('coverPreviewImg').src = IMG.s3_ws_ready || '';
document.getElementById('ctaLandingImg').src = IMG.s0_landing || IMG.s1_empty || '';

const PILLS = {{
  cari_judul: ['✓ Gratis Unlimited · 10 Ide Judul Spesifik Siap ACC', '✓ Tinggal Scroll & Klik Gunakan Judul'],
  buat_proyek: ['✓ Pengaturan Sitasi Lengkap: APA 7th, IEEE, Harvard & SINTA/Scopus', '✓ Format Penomoran, Spasi 1,5 & Margin 4-4-3-3 Otomatis'],
  workspace_generate: ['✓ 1 Klik Susun Skripsi (Bab I–V) — Live Progress 0–100%', '✓ Format A4 Standar Kampus + Sitasi Jurnal Ber-DOI Asli'],
  export_word_pdf: ['✓ Margin, Font & Spasi Bebas Diubah Sesuai Pedoman Kampus', '✓ Export 1 Klik ke Word (.docx) & PDF (.pdf) Siap Cetak'],
  simulasi_sidang: ['✓ Penguji AI Kritis & Metodologis Sesuai Isi Skripsimu', '✓ Dilengkapi Kisi-kisi Jawaban + Skor Evaluasi Otomatis'],
  ppt_sidang: ['✓ 13 Tema Desain Modern (Royal Blue, Oxford Navy Gold, Emerald, dll.)', '✓ Pratinjau Slide Langsung & Unduh File .pptx Siap Presentasi'],
}};

const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeOut = (x) => 1 - Math.pow(1 - clamp(x, 0, 1), 3);
const easeInOut = (x) => {{ const t = clamp(x, 0, 1); return t < 0.5 ? 4*t*t*t : 1 - Math.pow(-2*t+2, 3)/2; }};

const imgBase = document.getElementById('imgBase');
const imgTop = document.getElementById('imgTop');
const cameraRig = document.getElementById('cameraRig');
const sceneHeader = document.getElementById('sceneHeader');
const sceneTitle = document.getElementById('sceneTitle');
const sceneSubtitle = document.getElementById('sceneSubtitle');
const urlText = document.getElementById('urlText');
const wsLoading = document.getElementById('wsLoading');
const appToast = document.getElementById('appToast');
const clickRipple = document.getElementById('clickRipple');
const cursorWrap = document.getElementById('cursorWrap');
const captionBox = document.getElementById('captionBox');
const progressFill = document.getElementById('progressFill');
const introCover = document.getElementById('introCover');
const closingCta = document.getElementById('closingCta');
const stageViewport = document.getElementById('stageViewport');
const featurePillWrap = document.getElementById('featurePillWrap');
const pillPrimary = document.getElementById('pillPrimary');
const pillSecondary = document.getElementById('pillSecondary');
const footerBrand = document.getElementById('footerBrand');
const gridFloor = document.getElementById('gridFloor');

let lastBaseSrc = '', lastTopSrc = '', lastSceneId = '';

function setImages(baseSrc, topSrc, topAlpha) {{
  if (baseSrc && lastBaseSrc !== baseSrc) {{ imgBase.src = baseSrc; lastBaseSrc = baseSrc; }}
  if (topSrc && topAlpha > 0.005) {{
    if (lastTopSrc !== topSrc) {{ imgTop.src = topSrc; lastTopSrc = topSrc; }}
    imgTop.style.opacity = String(clamp(topAlpha, 0, 1).toFixed(3));
  }} else {{ imgTop.style.opacity = '0'; }}
}}

function multiGlide(tNorm, pts) {{
  // Smooth piecewise cubic glide through array of [x, y] waypoints across tNorm in [0, 1]
  if (!pts || pts.length === 0) return [0.5, 0.5];
  if (pts.length === 1) return pts[0];
  const segs = pts.length - 1;
  const pos = clamp(tNorm, 0, 0.9999) * segs;
  const i = Math.min(segs - 1, Math.floor(pos));
  const f = easeInOut(pos - i);
  return [lerp(pts[i][0], pts[i+1][0], f), lerp(pts[i][1], pts[i+1][1], f)];
}}

function setCursor(xn, yn, visible, clickDt) {{
  if (!visible) {{ cursorWrap.style.opacity = '0'; clickRipple.style.opacity = '0'; return; }}
  const px = xn * 980, py = yn * 767;
  let sc = 1.0;
  if (clickDt >= -0.05 && clickDt <= 0.22) {{
    sc = 1.0 - Math.sin(clamp((clickDt + 0.05)/0.27, 0, 1) * Math.PI) * 0.20;
  }}
  cursorWrap.style.opacity = '1';
  cursorWrap.style.transform = `translate3d(${{px.toFixed(1)}}px, ${{py.toFixed(1)}}px, 0) scale(${{sc.toFixed(3)}})`;
  if (clickDt >= 0 && clickDt <= 0.45) {{
    const rp = clickDt / 0.45;
    clickRipple.style.left = px.toFixed(1) + 'px'; clickRipple.style.top = py.toFixed(1) + 'px';
    clickRipple.style.opacity = String((1 - rp).toFixed(3));
    clickRipple.style.transform = `scale(${{(0.35 + rp * 1.35).toFixed(3)}})`;
  }} else {{ clickRipple.style.opacity = '0'; }}
}}

function showToast(text, alpha) {{
  if (!text || alpha <= 0.01) {{ appToast.style.opacity = '0'; return; }}
  appToast.textContent = text;
  appToast.style.opacity = String(clamp(alpha, 0, 1).toFixed(3));
}}

window.renderAt = async function(t) {{
  const total = DATA.duration || 60;
  progressFill.style.width = (clamp(t / total, 0, 1) * 100).toFixed(2) + '%';
  gridFloor.style.backgroundPosition = `0px ${{(t * 30) % 64}}px`;

  // Keep Intro Cover smoothly visible for the ENTIRE Opening Hook (Beat 0), then transition RIGHT as Beat 1 ("Pertama, masuk menu Cari Judul...") starts!
  const coverFadeStart = (DATA.scenes[0] && DATA.scenes[0].beats[0]) ? (DATA.scenes[0].beats[0].end - 0.12) : 4.2;
  const coverFadeEnd = coverFadeStart + 0.36;
  if (t < coverFadeStart) {{
    introCover.style.display = 'flex'; introCover.style.opacity = '1'; introCover.style.transform = 'scale(1)';
  }} else if (t < coverFadeEnd) {{
    const cp = easeInOut((t - coverFadeStart) / 0.36);
    introCover.style.display = 'flex'; introCover.style.opacity = String((1 - cp).toFixed(3));
    introCover.style.transform = `scale(${{(1 + cp * 0.08).toFixed(4)}})`;
  }} else {{ introCover.style.display = 'none'; }}

  let sIdx = DATA.scenes.length - 1;
  for (let i = 0; i < DATA.scenes.length; i++) {{
    if (t >= DATA.scenes[i].start && t < DATA.scenes[i].end) {{ sIdx = i; break; }}
  }}
  const sc = DATA.scenes[sIdx];
  const localT = Math.max(0, t - sc.start);
  const sDur = Math.max(1, sc.end - sc.start);

  if (lastSceneId !== sc.id) {{
    lastSceneId = sc.id;
    sceneTitle.textContent = sc.title;
    sceneSubtitle.textContent = sc.subtitle;
    urlText.textContent = sc.url;
    const pl = PILLS[sc.id] || ['', ''];
    pillPrimary.textContent = pl[0]; pillSecondary.textContent = pl[1];
  }}

  if (sc.id === 'closing_cta') {{
    closingCta.style.display = 'flex';
    const cp = easeOut(localT / 0.42);
    closingCta.style.opacity = String(cp.toFixed(3));
    closingCta.style.transform = `scale(${{lerp(0.96, 1.0, cp).toFixed(4)}})`;
    stageViewport.style.display = 'none'; sceneHeader.style.display = 'none';
    featurePillWrap.style.display = 'none'; footerBrand.style.display = 'none';
  }} else {{
    closingCta.style.display = 'none';
    stageViewport.style.display = 'block'; sceneHeader.style.display = 'block';
    featurePillWrap.style.display = 'flex'; footerBrand.style.display = 'block';
  }}

  const inP = easeOut(localT / 0.35);
  const outP = (localT > sDur - 0.25 && sIdx < DATA.scenes.length - 1) ? 1 - easeInOut((localT - (sDur - 0.25)) / 0.25) : 1;
  const dir = sIdx % 2 === 0 ? 1 : -1;
  const rigX = localT < 0.35 ? lerp(60 * dir, 0, inP) : (outP < 1 ? lerp(-64 * dir, 0, outP) : 0);
  const breatheScale = 1.0 + Math.sin(localT * 1.1) * 0.008;
  cameraRig.style.opacity = String((clamp(localT / 0.22, 0, 1) * outP).toFixed(3));
  cameraRig.style.transform = `translate3d(${{rigX.toFixed(1)}}px, 0, 0) scale(${{breatheScale.toFixed(4)}})`;
  sceneHeader.style.opacity = String((inP * outP).toFixed(3));
  featurePillWrap.style.opacity = String((inP * outP).toFixed(3));

  const bs = (i) => sc.beats[i] ? (sc.beats[i].start - sc.start) : sDur;
  const be = (i) => sc.beats[i] ? (sc.beats[i].end - sc.start) : sDur;

  wsLoading.style.display = 'none';
  showToast('', 0);

  if (sc.id === 'cari_judul') {{
    const pTopik = PT.s1_topik || [0.46, 0.33];
    const pMetode = [0.42, 0.425];
    const pProdi = [0.74, 0.425];
    const pTemukan = PT.s1_temukan || [0.876, 0.516];
    const pGunakan = PT.s1_gunakan || [0.896, 0.68];
    const click1 = be(1) - 0.16;
    const click2 = be(3) - 0.42;

    if (localT < bs(1)) {{
      setImages(IMG.s1_empty, '', 0);
      const gp = easeInOut(localT / Math.max(0.8, bs(1)));
      setCursor(lerp(0.55, pTopik[0], gp), lerp(0.52, pTopik[1], gp), true, 99);
    }} else if (localT < bs(2)) {{
      // Live multi-step: click Topik -> type -> click Metode -> click Prodi -> click Temukan 10 Judul!
      const b1d = Math.max(1.2, click1 - bs(1));
      const p = clamp((localT - bs(1)) / b1d, 0, 1);
      if (p < 0.25) setImages(IMG.s1_empty, IMG.s1_type1, p / 0.25);
      else if (p < 0.58) setImages(IMG.s1_type1, IMG.s1_type2, (p - 0.25) / 0.33);
      else setImages(IMG.s1_type2, IMG.s1_type3, clamp((p - 0.58) / 0.25, 0, 1));
      const [cx, cy] = multiGlide(p, [pTopik, pMetode, pProdi, pTemukan]);
      let cDt = localT - click1;
      if (Math.abs(localT - (bs(1) + b1d * 0.34)) < 0.25) cDt = localT - (bs(1) + b1d * 0.34);
      else if (Math.abs(localT - (bs(1) + b1d * 0.67)) < 0.25) cDt = localT - (bs(1) + b1d * 0.67);
      setCursor(cx, cy, true, cDt);
    }} else if (localT < bs(3)) {{
      const sp = clamp((localT - bs(2)) / Math.max(1.0, be(2) - bs(2)), 0, 1);
      if (sp < 0.35) setImages(IMG.s1_res_top, '', 0);
      else if (sp < 0.70) setImages(IMG.s1_res_top, IMG.s1_res_mid, easeInOut((sp - 0.35) / 0.22));
      else setImages(IMG.s1_res_mid, IMG.s1_res_bot, easeInOut((sp - 0.70) / 0.22));
      const [cx, cy] = multiGlide(sp, [pTemukan, [0.58, 0.72], [0.58, 0.86]]);
      setCursor(cx, cy, true, 99);
    }} else {{
      setImages(IMG.s1_res_top, '', 0);
      const gp = easeInOut((localT - bs(3)) / Math.max(0.45, click2 - bs(3)));
      setCursor(lerp(0.58, pGunakan[0], gp), lerp(0.84, pGunakan[1], gp), true, localT - click2);
      if (localT >= click2) showToast('✓ Judul #1 dipilih — masuk Form Proyek!', clamp((localT - click2)/0.22, 0, 1));
    }}
  }}

  else if (sc.id === 'buat_proyek') {{
    const pSubmit = PT.s2_submit || [0.817, 0.794];
    const clickSubmit = be(2) - 0.35;

    if (localT < bs(1)) {{
      // Move across Judul -> Jurusan -> Nama -> NIM -> Kampus!
      const fp = clamp((localT - bs(0)) / Math.max(1.0, be(0) - bs(0)), 0, 1);
      setImages(IMG.s2_form_top, IMG.s2_form_filled, easeInOut(clamp((fp - 0.25)/0.55, 0, 1)));
      const [cx, cy] = multiGlide(fp, [[0.52, 0.28], [0.42, 0.48], [0.42, 0.62], [0.74, 0.62], [0.42, 0.74]]);
      setCursor(cx, cy, true, 99);
    }} else if (localT < bs(2)) {{
      // Tap Tahun Jurnal -> Gaya Sitasi APA 7th -> Spasi 1.5 -> Sumber SINTA & Scopus!
      setImages(IMG.s2_sitasi, '', 0);
      const b1d = Math.max(1.2, be(1) - bs(1));
      const gp = clamp((localT - bs(1)) / b1d, 0, 1);
      const [cx, cy] = multiGlide(gp, [[0.38, 0.21], [0.38, 0.31], [0.74, 0.40], [0.55, 0.59], [0.78, 0.59]]);
      let cDt = 99;
      for (const frac of [0.25, 0.50, 0.75, 0.92]) {{
        if (Math.abs(localT - (bs(1) + b1d * frac)) < 0.22) cDt = localT - (bs(1) + b1d * frac);
      }}
      setCursor(cx, cy, true, cDt);
    }} else {{
      setImages(IMG.s2_sitasi, '', 0);
      const gp = easeInOut((localT - bs(2)) / Math.max(0.45, clickSubmit - bs(2)));
      setCursor(lerp(0.78, pSubmit[0], gp), lerp(0.59, pSubmit[1], gp), true, localT - clickSubmit);
      if (localT >= clickSubmit) showToast('✓ Proyek dibuat — membuka Workspace!', clamp((localT - clickSubmit)/0.22, 0, 1));
    }}
  }}

  else if (sc.id === 'workspace_generate') {{
    const pSusun = PT.s3_susun || [0.117, 0.779];
    const clickSusun = be(0) - 0.16;

    if (localT < bs(1)) {{
      setImages(IMG.s3_ws_ready, '', 0);
      const b0d = Math.max(1.0, clickSusun - bs(0));
      const p = clamp((localT - bs(0)) / b0d, 0, 1);
      const [cx, cy] = multiGlide(p, [[0.115, 0.27], [0.115, 0.50], pSusun]);
      setCursor(cx, cy, true, localT - clickSusun);
    }} else if (localT < bs(2)) {{
      setImages(IMG.s3_ws_ready, '', 0);
      setCursor(pSusun[0], pSusun[1], true, 99);
      wsLoading.style.display = 'flex';
      const lp = clamp((localT - bs(1)) / Math.max(1.0, (be(1) - 0.15) - bs(1)), 0, 1);
      const pct = Math.min(100, Math.round(lp * 100));
      document.getElementById('wsSpinner').style.transform = `rotate(${{(t * 360).toFixed(0)}}deg)`;
      document.getElementById('wsBarFill').style.width = pct + '%';
      document.getElementById('wsPctTxt').textContent = pct + '%';
      const labels = ['Menyusun Sampul & Bab I...', 'Menyusun Bab II + Sitasi DOI...', 'Menyusun Bab III Metodologi...', 'Menyusun Bab IV & Bab V...', 'Merapikan Daftar Pustaka APA 7th...'];
      const activeIdx = Math.min(4, Math.floor(pct / 20));
      document.getElementById('wsStatusTxt').textContent = pct >= 100 ? 'Selesai 100%!' : labels[activeIdx];
      for (let i = 0; i < 5; i++) {{
        const r = document.getElementById('ls' + i), s = document.getElementById('ls' + i + 's');
        if (pct >= (i + 1) * 20) {{ r.className = 'load-step-row done'; s.textContent = '✓ Selesai'; }}
        else if (i === activeIdx) {{ r.className = 'load-step-row active'; s.textContent = 'Menulis...'; }}
        else {{ r.className = 'load-step-row'; s.textContent = 'Menunggu'; }}
      }}
    }} else {{
      // Cursor visibly clicks down each real sidebar tab (Sampul -> Bab I..V -> Daftar Pustaka) as each page opens!
      const tabs = [IMG.s3_ws_ready, IMG.s3_bab1, IMG.s3_bab2 || IMG.s3_bab1, IMG.s3_bab3 || IMG.s3_bab4, IMG.s3_bab4, IMG.s3_bab5 || IMG.s3_pustaka, IMG.s3_pustaka];
      const tabYs = [0.27, 0.325, 0.37, 0.415, 0.46, 0.505, 0.55];
      const sp = clamp((localT - bs(2)) / Math.max(1.0, be(2) - bs(2)), 0, 0.999);
      const pos = sp * tabs.length;
      const idx = Math.min(tabs.length - 1, Math.floor(pos));
      const frac = pos - idx;
      const nextIdx = Math.min(tabs.length - 1, idx + 1);
      if (frac > 0.80 && nextIdx > idx) setImages(tabs[idx], tabs[nextIdx], (frac - 0.80) / 0.20);
      else setImages(tabs[idx], '', 0);
      const curY = lerp(tabYs[idx], tabYs[nextIdx], easeInOut(clamp((frac - 0.65)/0.35, 0, 1)));
      setCursor(0.115, curY, true, frac < 0.25 ? frac * 1.2 : 99);
      showToast('✓ Sampul, Bab I–V & Daftar Pustaka Selesai 100%!', clamp((localT - bs(2))/0.25, 0, 1));
    }}
  }}

  else if (sc.id === 'export_word_pdf') {{
    const pWord = PT.s4_word || [0.062, 0.96];
    const pPdf = PT.s4_pdf || [0.17, 0.96];
    const clickWord = be(0) - 0.22;
    const clickPdf = bs(1) + 0.85;
    setImages(IMG.s3_pustaka, '', 0);

    if (localT < bs(1)) {{
      const p = clamp((localT - bs(0)) / Math.max(0.8, clickWord - bs(0)), 0, 1);
      const [cx, cy] = multiGlide(p, [[0.115, 0.87], [0.115, 0.91], pWord]);
      setCursor(cx, cy, true, localT - clickWord);
      if (localT >= clickWord) showToast('↓ Skripsi_Winda_Bab1-5.docx terunduh (A4)', clamp((localT - clickWord)/0.22, 0, 1));
    }} else {{
      const gp = easeInOut((localT - (clickPdf - 0.55)) / 0.55);
      setCursor(lerp(pWord[0], pPdf[0], gp), pPdf[1], true, localT - clickPdf);
      if (localT >= clickPdf) showToast('✓ File Word (.docx) & PDF (.pdf) Siap Cetak!', clamp((localT - clickPdf)/0.22, 0, 1));
      else showToast('↓ Skripsi_Winda_Bab1-5.docx terunduh (A4)', 1);
    }}
  }}

  else if (sc.id === 'simulasi_sidang') {{
    const pMulai = PT.s5_mulai || [0.91, 0.58];
    const pEval = PT.s5_eval_btn || [0.846, 0.787];
    const clickMulai = be(0) - 0.20;
    const clickEval = be(1) - 0.20;
    if (localT < bs(1)) {{
      setImages(IMG.s5_setup, '', 0);
      const p = clamp((localT - bs(0)) / Math.max(0.8, clickMulai - bs(0)), 0, 1);
      const [cx, cy] = multiGlide(p, [[0.38, 0.41], [0.60, 0.41], pMulai]);
      setCursor(cx, cy, true, localT - clickMulai);
    }} else if (localT < bs(2)) {{
      const b1d = Math.max(1.2, clickEval - bs(1));
      const tp = clamp((localT - (bs(1) + b1d * 0.35)) / (b1d * 0.40), 0, 1);
      setImages(IMG.s5_q_empty, IMG.s5_q_typed2, easeInOut(tp));
      const p = clamp((localT - bs(1)) / b1d, 0, 1);
      const [cx, cy] = multiGlide(p, [[0.48, 0.44], [0.46, 0.62], pEval]);
      setCursor(cx, cy, true, localT - clickEval);
    }} else {{
      setImages(IMG.s5_eval || IMG.s5_q_typed2, '', 0);
      setCursor(0.75, 0.35, true, 99);
      showToast('✓ Hasil Evaluasi & Skor Sidang Keluar!', clamp((localT - bs(2))/0.25, 0, 1));
    }}
  }}

  else if (sc.id === 'ppt_sidang') {{
    const pUnduh = PT.s6_unduh_btn || [0.619, 0.373];
    const clickUnduh = be(1) - 0.45;
    if (localT < bs(1)) {{
      // Cursor visibly clicks Royal Blue -> Dark Tech Cyber (live theme switch!) -> Slide Selanjutnya (Slide 2!)
      const b0d = Math.max(1.2, be(0) - bs(0));
      const sp = clamp((localT - bs(0)) / b0d, 0, 1);
      if (sp < 0.40) setImages(IMG.s6_ppt_editor, '', 0);
      else if (sp < 0.72) setImages(IMG.s6_ppt_editor, IMG.s6_ppt_theme_dark || IMG.s6_ppt_preview, easeInOut((sp - 0.40) / 0.14));
      else setImages(IMG.s6_ppt_theme_dark || IMG.s6_ppt_preview, IMG.s6_ppt_slide2 || IMG.s6_ppt_preview, easeInOut((sp - 0.72) / 0.14));
      const [cx, cy] = multiGlide(sp, [[0.42, 0.44], [0.54, 0.53], [0.88, 0.94]]);
      let cDt = 99;
      if (Math.abs(sp - 0.40) < 0.06) cDt = (sp - 0.40) * b0d;
      else if (Math.abs(sp - 0.72) < 0.06) cDt = (sp - 0.72) * b0d;
      setCursor(cx, cy, true, cDt);
    }} else {{
      setImages(IMG.s6_ppt_editor, '', 0);
      const gp = easeInOut((localT - bs(1)) / Math.max(0.55, clickUnduh - bs(1)));
      setCursor(lerp(0.70, pUnduh[0], gp), lerp(0.75, pUnduh[1], gp), true, localT - clickUnduh);
      if (localT >= clickUnduh) showToast('↓ PPT_Sidang_Winda.pptx siap presentasi!', clamp((localT - clickUnduh)/0.22, 0, 1));
    }}
  }}

  // 100% MILLISECOND-EXACT ELEVENLABS KARAOKE CHUNKS!
  let activeChunk = null;
  for (let i = 0; i < CHUNKS.length; i++) {{
    const c = CHUNKS[i];
    if (t >= c.start - 0.04 && t <= c.end + 0.14) {{ activeChunk = c; break; }}
  }}
  if (!activeChunk || t < 0.25) {{ captionBox.style.display = 'none'; }}
  else {{
    captionBox.style.display = 'inline-flex';
    captionBox.textContent = '';
    let activeIdx = -1;
    for (let wi = activeChunk.words.length - 1; wi >= 0; wi--) {{
      const w = activeChunk.words[wi];
      if (t >= w.start - 0.015) {{ activeIdx = wi; break; }}
    }}
    for (let wi = 0; wi < activeChunk.words.length; wi++) {{
      const w = activeChunk.words[wi];
      const sp = document.createElement('span');
      let cls = 'k-word';
      if (wi === activeIdx && t <= w.end + 0.14) cls += ' active';
      else if (wi < activeIdx || t > w.end + 0.14) cls += ' spoken';
      sp.className = cls; sp.textContent = w.text; captionBox.appendChild(sp);
    }}
  }}
}};
</script>
</body>
</html>
"""
    with open(out_html, "w", encoding="utf-8") as f:
        f.write(html)


def render_real_master(voice="male", bgm="bgm_upbeat.wav", out_name="TUTORIAL-LENGKAP-FINAL-SkripsiLab-AI.mp4", reuse_vo=False):
    os.makedirs(WORK_DIR, exist_ok=True)
    meta = engine.load_json(os.path.join(CAP_DIR, "meta.json"), {})
    el_cfg = engine.get_elevenlabs_config()

    images_uri = {}
    for k, p in meta.get("images", {}).items():
        if p and os.path.exists(p):
            images_uri[k] = engine.img_to_data_uri(p)
    for extra_k, extra_fn in [
        ("s0_landing", "s0_landing.png"),
        ("s6_ppt_theme_dark", "s6_3_ppt_theme_dark.png"),
        ("s6_ppt_slide2", "s6_4_ppt_slide2.png"),
    ]:
        ep = os.path.join(CAP_DIR, extra_fn)
        if os.path.exists(ep):
            images_uri[extra_k] = engine.img_to_data_uri(ep)

    voice_clips = []
    sfx_events = []
    timeline_scenes = []
    all_karaoke_chunks = []

    cursor_t = 0.50

    for s_idx, sc in enumerate(SCENES_CONFIG):
        sc_start = cursor_t
        if s_idx > 0:
            sfx_events.append({"file": "sfx_whip_whoosh.wav", "time": max(0.0, sc_start - 0.14), "volume": 0.34})

        beats_out = []
        for b_idx, say_text in enumerate(sc["beats"]):
            wav_path = os.path.join(WORK_DIR, f"{sc['id']}_b{b_idx}.wav")
            meta_json = os.path.join(WORK_DIR, f"{sc['id']}_b{b_idx}.json")
            dur, alignment = synthesize_elevenlabs_with_timestamps(
                say_text, wav_path, meta_json, el_cfg=el_cfg, voice_gender=voice, force_refresh=not reuse_vo
            )
            b_start = cursor_t + 0.08
            b_end = b_start + dur
            voice_clips.append({"wav": wav_path, "start": b_start, "end": b_end})

            # Exact millisecond word timings directly from ElevenLabs waveform alignment!
            words = alignment_to_words(alignment, time_offset=b_start)
            chunks = chunk_words_for_karaoke(words, max_words=6)
            all_karaoke_chunks.extend(chunks)

            beats_out.append({"start": round(b_start, 3), "end": round(b_end, 3)})
            cursor_t = b_end + (0.28 if (s_idx == 0 and b_idx == 0) else 0.14)

        sc_end = cursor_t + (0.65 if sc["id"] == "closing_cta" else 0.36)
        cursor_t = sc_end

        bs = lambda i: beats_out[i]["start"]
        be = lambda i: beats_out[i]["end"]

        if sc["id"] == "cari_judul":
            sfx_events.append({"file": "sfx_whoosh.wav", "time": be(0) - 0.10, "volume": 0.40})
            sfx_events.append({"file": "sfx_keyboard_type.wav", "time": bs(1), "volume": 0.28})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(1) - 0.16, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2), "volume": 0.34})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(3) - 0.42, "volume": 0.48})
        elif sc["id"] == "buat_proyek":
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(1), "volume": 0.30})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(2) - 0.35, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": be(2) - 0.15, "volume": 0.34})
        elif sc["id"] == "workspace_generate":
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(0) - 0.16, "volume": 0.50})
            sfx_events.append({"file": "sfx_scan_tech.wav", "time": bs(1), "volume": 0.26})
            b1d = be(1) - bs(1)
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(1) + b1d * 0.35, "volume": 0.25})
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(1) + b1d * 0.70, "volume": 0.25})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2), "volume": 0.38})
        elif sc["id"] == "export_word_pdf":
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(0) - 0.22, "volume": 0.48})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": bs(1) + 0.85, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(1) + 1.05, "volume": 0.34})
        elif sc["id"] == "simulasi_sidang":
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(0) - 0.20, "volume": 0.48})
            sfx_events.append({"file": "sfx_keyboard_type.wav", "time": bs(1) + 1.3, "volume": 0.28})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(1) - 0.20, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2), "volume": 0.38})
        elif sc["id"] == "ppt_sidang":
            b0d = be(0) - bs(0)
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(0) + b0d * 0.40, "volume": 0.32})
            sfx_events.append({"file": "sfx_page_turn.wav", "time": bs(0) + b0d * 0.72, "volume": 0.32})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(1) - 0.45, "volume": 0.48})
        elif sc["id"] == "closing_cta":
            sfx_events.append({"file": "sfx_success_fanfare.wav", "time": sc_start + 0.15, "volume": 0.32})

        timeline_scenes.append({
            "id": sc["id"], "title": sc["title"], "subtitle": sc["subtitle"], "url": sc["url"],
            "start": round(sc_start, 3), "end": round(sc_end, 3), "beats": beats_out,
        })

    total_duration = round(cursor_t + 0.40, 3)
    mixed_m4a = os.path.join(WORK_DIR, "mixed_audio.m4a")
    print(f"=== Mixing {len(voice_clips)} Energetic Male ElevenLabs VO ({len(all_karaoke_chunks)} exact chunks) + {len(sfx_events)} SFX ({total_duration:.1f}s) ===")
    engine.mix_cinema_audio(voice_clips, sfx_events, total_duration, bgm, mixed_m4a)

    logo_uri = engine.img_to_data_uri(os.path.join(engine.SKRIPSI_ROOT, "public/images/logo.png"))
    html_path = os.path.join(WORK_DIR, "scene_real_master.html")
    generate_html({
        "logo_uri": logo_uri,
        "duration": total_duration,
        "images": images_uri,
        "points": meta.get("points", {}),
        "scenes": timeline_scenes,
        "karaoke_chunks": all_karaoke_chunks,
    }, html_path)

    out_mp4 = os.path.join(OUT_DIR, out_name)
    os.makedirs(OUT_DIR, exist_ok=True)
    print(f"=== Rendering 1080x1920 30fps MP4 -> {out_mp4} ===")
    subprocess.run(
        [
            "node", engine.RENDER_HTML_MJS,
            "--html", html_path, "--output", out_mp4, "--audio", mixed_m4a,
            "--duration", f"{total_duration:.3f}", "--width", "1080", "--height", "1920", "--fps", "30",
        ],
        check=True,
    )
    print(f"=== DONE! {out_mp4} ({os.path.getsize(out_mp4) / (1024*1024):.2f} MB) ===")


if __name__ == "__main__":
    p = argparse.ArgumentParser()
    p.add_argument("--voice", default="male", choices=["female", "male"])
    p.add_argument("--bgm", default="bgm_upbeat.wav")
    p.add_argument("--out", default="TUTORIAL-LENGKAP-FINAL-SkripsiLab-AI.mp4")
    p.add_argument("--reuse-vo", action="store_true")
    args = p.parse_args()
    render_real_master(voice=args.voice, bgm=args.bgm, out_name=args.out, reuse_vo=args.reuse_vo)
