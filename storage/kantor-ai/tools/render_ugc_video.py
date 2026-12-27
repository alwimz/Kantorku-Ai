#!/usr/bin/env python3
"""Render a polished vertical 9:16 (1080x1920) Indonesian UGC video with:
- ElevenLabs / Microsoft Edge Neural Indonesian voiceover (`id-ID-GadisNeural` / `id-ID-ArdiNeural`) + subtle ambient pad
- Smooth Ken Burns zoom/pan + crossfade transitions across scene images
- CapCut/TikTok-style word-highlighted dynamic subtitles synced to voiceover timestamps
- Safe-zone floating Hook pill & Product/CTA pill

Works completely offline-fallback safe (if Edge TTS network is unavailable, falls back to macOS `say` / soft tone).
"""

from __future__ import annotations

import argparse
import asyncio
import difflib
import hashlib
import json
import math
import os
import random
import re
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path
from typing import Any

from PIL import Image, ImageDraw, ImageFilter, ImageFont

WIDTH = 1080
HEIGHT = 1920
FPS = 30

_FAST_H264_CACHE: dict[str, list[str]] = {}


def detect_fast_h264_encoder(ffmpeg_bin: str) -> list[str]:
    cached = _FAST_H264_CACHE.get(ffmpeg_bin)
    if cached is not None:
        return list(cached)

    candidates: list[list[str]] = []
    if sys.platform == "darwin":
        candidates.append(["-c:v", "h264_videotoolbox", "-b:v", "8M", "-allow_sw", "1", "-pix_fmt", "yuv420p"])
    elif sys.platform == "win32":
        candidates.append(["-c:v", "h264_nvenc", "-preset", "p4", "-b:v", "8M", "-pix_fmt", "yuv420p"])
        candidates.append(["-c:v", "h264_qsv", "-preset", "veryfast", "-b:v", "8M", "-pix_fmt", "yuv420p"])
        candidates.append(["-c:v", "h264_amf", "-quality", "speed", "-b:v", "8M", "-pix_fmt", "yuv420p"])
        candidates.append(["-c:v", "h264_mf", "-b:v", "8M", "-pix_fmt", "yuv420p"])
    else:
        candidates.append(["-c:v", "h264_nvenc", "-preset", "p4", "-b:v", "8M", "-pix_fmt", "yuv420p"])

    sw_preset = "superfast" if sys.platform == "win32" else "veryfast"
    fallback = ["-c:v", "libx264", "-preset", sw_preset, "-crf", "20", "-pix_fmt", "yuv420p"]
    for enc_args in candidates:
        try:
            res = subprocess.run(
                [
                    ffmpeg_bin,
                    "-hide_banner",
                    "-loglevel",
                    "error",
                    "-f",
                    "lavfi",
                    "-i",
                    "color=c=black:s=256x256:r=30",
                    "-frames:v",
                    "1",
                    *enc_args,
                    "-f",
                    "null",
                    "-",
                ],
                capture_output=True,
                timeout=4,
                check=False,
            )
            if res.returncode == 0:
                _FAST_H264_CACHE[ffmpeg_bin] = enc_args
                return list(enc_args)
        except Exception:
            continue

    _FAST_H264_CACHE[ffmpeg_bin] = fallback
    return list(fallback)


def _win_ffmpeg_candidates(exe: str) -> list[str]:
    if sys.platform != "win32":
        return []
    import glob as _glob
    local_app = os.environ.get("LOCALAPPDATA", "")
    out = [f"C:\\ffmpeg\\bin\\{exe}", f"C:\\Program Files\\ffmpeg\\bin\\{exe}"]
    if local_app:
        out.append(os.path.join(local_app, "Microsoft", "WinGet", "Links", exe))
        out.extend(_glob.glob(os.path.join(local_app, "Microsoft", "WinGet", "Packages", "Gyan.FFmpeg*", "*", "bin", exe)))
    return out


def find_ffmpeg() -> str:
    for cand in [os.environ.get("FFMPEG_PATH", ""), shutil.which("ffmpeg") or "", *_win_ffmpeg_candidates("ffmpeg.exe"), "/opt/homebrew/bin/ffmpeg", "/usr/local/bin/ffmpeg"]:
        if cand and os.path.isfile(cand):
            return cand
    raise RuntimeError("ffmpeg binary not found. Install FFmpeg (macOS: brew install ffmpeg | Windows: winget install Gyan.FFmpeg | Linux: apt install ffmpeg)")


def find_ffprobe() -> str:
    for cand in [os.environ.get("FFPROBE_PATH", ""), shutil.which("ffprobe") or "", *_win_ffmpeg_candidates("ffprobe.exe"), "/opt/homebrew/bin/ffprobe", "/usr/local/bin/ffprobe"]:
        if cand and os.path.isfile(cand):
            return cand
    raise RuntimeError("ffprobe binary not found.")


def load_font(size: int, heavy: bool = True) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    heavy_candidates = [
        "/System/Library/Fonts/Supplemental/Arial Black.ttf",
        "/System/Library/Fonts/Supplemental/Arial Bold.ttf",
        "/System/Library/Fonts/SFNSRounded.ttf",
        "/System/Library/Fonts/HelveticaNeue.ttc",
        "/System/Library/Fonts/Helvetica.ttc",
        "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
        "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf",
        "/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf",
    ]
    regular_candidates = [
        "/System/Library/Fonts/Supplemental/Arial Bold.ttf",
        "/System/Library/Fonts/HelveticaNeue.ttc",
        "/System/Library/Fonts/Helvetica.ttc",
        "/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf",
        "/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf",
        "/usr/share/fonts/truetype/noto/NotoSans-Regular.ttf",
    ]
    for path in (heavy_candidates if heavy else regular_candidates):
        if os.path.isfile(path):
            try:
                return ImageFont.truetype(path, size)
            except Exception:
                continue
    return ImageFont.load_default()


def load_tts_config() -> dict[str, Any]:
    env_provider = os.environ.get("KANTOR_TTS_PROVIDER", "").strip()
    env_api_key = os.environ.get("ELEVENLABS_API_KEY", "").strip()
    env_female = os.environ.get("ELEVENLABS_VOICE_FEMALE", "").strip()
    env_male = os.environ.get("ELEVENLABS_VOICE_MALE", "").strip()
    env_char = os.environ.get("KANTOR_VOICE_CHARACTER", "").strip()
    env_watermark = os.environ.get("KANTOR_WATERMARK_TEXT", "").strip()
    cfg: dict[str, Any] = {
        "provider": env_provider or "auto",
        "api_key": env_api_key,
        "accounts_pool": [env_api_key] if env_api_key else [],
        "voice_female": env_female or "I7sakys8pBZ1Z5f0UhT9",
        "voice_male": env_male or "9xbpr4eAs6X2XRr5hfZ3",
        "voice_character": env_char,
        "watermark_text": env_watermark,
        "brand_logo_path": os.environ.get("KANTOR_BRAND_LOGO_PATH", "").strip(),
    }
    helper = Path(__file__).resolve().parent / "read_elevenlabs_config.php"
    php_bin = shutil.which("php") or "/opt/homebrew/bin/php"
    if helper.is_file() and os.path.isfile(php_bin):
        try:
            res = subprocess.run([php_bin, str(helper)], capture_output=True, text=True, timeout=8, check=False)
            if res.returncode == 0 and res.stdout.strip():
                loaded = json.loads(res.stdout.strip())
                if isinstance(loaded, dict):
                    if not env_provider:
                        cfg["provider"] = str(loaded.get("provider") or cfg["provider"])
                    raw_pool = loaded.get("accounts_pool")
                    loaded_pool = [str(k or "").strip() for k in (raw_pool if isinstance(raw_pool, list) else []) if str(k or "").strip()]
                    merged_pool: list[str] = []
                    # If env_api_key is an explicit external override not stored in floor2-settings pool, try it first;
                    # otherwise follow read_elevenlabs_config.php's smart funded-first pool ordering!
                    seed_keys = (
                        ([env_api_key] + loaded_pool)
                        if (env_api_key and env_api_key not in loaded_pool)
                        else (loaded_pool + ([env_api_key] if env_api_key else []))
                    )
                    for ks in seed_keys:
                        if ks and ks not in merged_pool:
                            merged_pool.append(ks)
                    cfg["accounts_pool"] = merged_pool
                    cfg["has_funded_account"] = bool(loaded.get("has_funded_account", False))
                    if merged_pool:
                        cfg["api_key"] = merged_pool[0]
                    elif not cfg["api_key"]:
                        cfg["api_key"] = str(loaded.get("api_key") or "").strip()
                    if not env_female:
                        cfg["voice_female"] = str(loaded.get("voice_female") or cfg["voice_female"]).strip()
                    if not env_male:
                        cfg["voice_male"] = str(loaded.get("voice_male") or cfg["voice_male"]).strip()
                    if not env_watermark:
                        cfg["watermark_text"] = str(loaded.get("watermark_text") or "").strip()
                    if not cfg["brand_logo_path"]:
                        cfg["brand_logo_path"] = str(loaded.get("brand_logo_path") or "").strip()
        except Exception:
            pass
    if env_char and env_char != "auto":
        cfg["voice_female"] = env_char
        cfg["voice_male"] = env_char
    return cfg


TAG_TOKEN_RE = re.compile(r"^\[[^\]]+\][.,!?;:]*$")

_ID_PHONETIC_RULES: list[tuple[re.Pattern[str], str]] = [
    (re.compile(r"(\d+(?:[.,]\d+)?)\s*°\s*C\b"), r"\1 derajat selsius"),
    (re.compile(r"(\d+(?:[.,]\d+)?)\s*°\s*F\b"), r"\1 derajat fahrenheit"),
    (re.compile(r"°\s*C\b"), "derajat selsius"),
    (re.compile(r"(\d+(?:[.,]\d+)?)\s*m²"), r"\1 meter persegi"),
    (re.compile(r"\bAC\b"), "A-Se"),
    (re.compile(r"\bWC\b"), "We-Se"),
    (re.compile(r"\bBPOM\b", re.IGNORECASE), "Be-POM"),
    (re.compile(r"\bUMKM\b", re.IGNORECASE), "U-M-K-M"),
    (re.compile(r"\bPVC\b", re.IGNORECASE), "Pe-Ve-Se"),
    (re.compile(r"\bCCTV\b", re.IGNORECASE), "Si-Si-Ti-Vi"),
    (re.compile(r"\bKPR\b"), "Ka-Pe-Er"),
    (re.compile(r"\bKTP\b"), "Ka-Te-Pe"),
    (re.compile(r"\bSHM\b"), "Es-Ha-Em"),
    (re.compile(r"\bHGB\b"), "Ha-Ge-Be"),
    (re.compile(r"\bPDAM\b"), "Pe-De-A-Em"),
    (re.compile(r"\bPLN\b"), "Pe-El-En"),
    (re.compile(r"\bPLTS\b"), "Pe-El-Te-Es"),
    (re.compile(r"\bBPJS\b", re.IGNORECASE), "Be-Pe-Je-Es"),
    (re.compile(r"\bICU\b"), "Ai-Si-Yu"),
    (re.compile(r"\bUGD\b"), "U-Ge-De"),
    (re.compile(r"\bIGD\b"), "I-Ge-De"),
    (re.compile(r"\bSPF\b"), "Es-Pe-Ef"),
    (re.compile(r"\bUV\b"), "Yu-Vi"),
    (re.compile(r"\bpH\b"), "Pe-Ha"),
]


def _id_number_to_words(n: int) -> str:
    """Spell non-negative integer into natural spoken Indonesian words so ElevenLabs never stumbles on digits/years."""
    if n < 0:
        return "minus " + _id_number_to_words(-n)
    satuan = ["nol", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas"]
    if n < 12:
        return satuan[n]
    if n < 20:
        return satuan[n - 10] + " belas"
    if n < 100:
        puluh, sisa = divmod(n, 10)
        return satuan[puluh] + " puluh" + ("" if sisa == 0 else " " + satuan[sisa])
    if n < 200:
        sisa = n - 100
        return "seratus" + ("" if sisa == 0 else " " + _id_number_to_words(sisa))
    if n < 1000:
        ratus, sisa = divmod(n, 100)
        return satuan[ratus] + " ratus" + ("" if sisa == 0 else " " + _id_number_to_words(sisa))
    if n < 2000:
        sisa = n - 1000
        return "seribu" + ("" if sisa == 0 else " " + _id_number_to_words(sisa))
    if n < 1_000_000:
        ribu, sisa = divmod(n, 1000)
        return _id_number_to_words(ribu) + " ribu" + ("" if sisa == 0 else " " + _id_number_to_words(sisa))
    if n < 1_000_000_000:
        juta, sisa = divmod(n, 1_000_000)
        return _id_number_to_words(juta) + " juta" + ("" if sisa == 0 else " " + _id_number_to_words(sisa))
    miliar, sisa = divmod(n, 1_000_000_000)
    return _id_number_to_words(miliar) + " miliar" + ("" if sisa == 0 else " " + _id_number_to_words(sisa))


def _normalize_id_numbers_and_years(seg: str) -> str:
    # Currency: $200.000 / $5,800 -> "dua ratus ribu dolar"
    def _usd_repl(m: re.Match[str]) -> str:
        raw = m.group(1).replace(".", "").replace(",", "")
        return (_id_number_to_words(int(raw)) + " dolar") if raw.isdigit() and len(raw) <= 12 else m.group(0)

    def _idr_repl(m: re.Match[str]) -> str:
        raw = m.group(1).replace(".", "").replace(",", "")
        return (_id_number_to_words(int(raw)) + " rupiah") if raw.isdigit() and len(raw) <= 12 else m.group(0)

    seg = re.sub(r"\$\s*(\d{1,3}(?:[.,]\d{3})+|\d+)(?!\d)", _usd_repl, seg)
    seg = re.sub(r"\bRp\.?\s*(\d{1,3}(?:[.,]\d{3})+|\d+)(?!\d)", _idr_repl, seg, flags=re.IGNORECASE)

    # Thousands formatted numbers: 10.000, 194.200 -> "sepuluh ribu", "seratus sembilan puluh empat ribu dua ratus"
    def _thou_repl(m: re.Match[str]) -> str:
        raw = m.group(0).replace(".", "")
        return _id_number_to_words(int(raw)) if raw.isdigit() and len(raw) <= 12 else m.group(0)

    seg = re.sub(r"\b\d{1,3}(?:\.\d{3})+\b", _thou_repl, seg)

    # 4-digit years (1800-2099): natural Indonesian spoken style!
    # 1971 -> "sembilan belas tujuh puluh satu" (concise, natural — NOT slow "seribu sembilan ratus...")
    # 2016 -> "dua ribu enam belas"
    def _year_repl(m: re.Match[str]) -> str:
        val = int(m.group(0))
        if 1800 <= val <= 1999:
            century, tail = divmod(val, 100)
            if tail == 0:
                return _id_number_to_words(century) + " ratus"
            if tail < 10:
                return _id_number_to_words(century) + " kosong " + _id_number_to_words(tail)
            return _id_number_to_words(century) + " " + _id_number_to_words(tail)
        return _id_number_to_words(val)

    seg = re.sub(r"\b(?:18|19|20)\d{2}\b", _year_repl, seg)
    return seg


def normalize_indonesian_tts_pronunciation(text: str) -> str:
    """Convert Indonesian abbreviations, numbers, currency & years to natural spoken phonetics without touching [...] tags."""
    if not text:
        return text
    parts = re.split(r"(\[[^\]]+\])", text)
    out: list[str] = []
    for idx, part in enumerate(parts):
        if idx % 2 == 1:
            out.append(part)
            continue
        seg = part
        for pat, repl in _ID_PHONETIC_RULES:
            seg = pat.sub(repl, seg)
        seg = _normalize_id_numbers_and_years(seg)
        out.append(seg)
    return "".join(out)


def _alnum_lower(s: str) -> str:
    return re.sub(r"[^0-9a-z]+", "", s.lower())


def remap_boundaries_to_display_text(
    tts_boundaries: list[dict[str, Any]],
    display_text: str,
) -> list[dict[str, Any]]:
    """Map TTS word boundaries (which may contain phonetic expansions like 'A-Se' or 'derajat selsius')
    back onto crisp original display tokens ('AC', '16°C', 'BPOM') with exact spoken start..end spans.
    """
    if not tts_boundaries:
        return []
    compact_display = re.sub(r"(\d+(?:[.,]\d+)?)\s*°\s*([CF])\b", r"\1°\2", strip_audio_tags(display_text))
    orig_tokens = [tok.strip() for tok in compact_display.split() if tok.strip()]
    if not orig_tokens:
        return tts_boundaries

    exp_chars_list: list[str] = []
    token_char_spans: list[tuple[int, int]] = []
    cur_c = 0
    for tok in orig_tokens:
        phon = normalize_indonesian_tts_pronunciation(tok)
        norm_c = _alnum_lower(phon) or _alnum_lower(tok) or "x"
        exp_chars_list.append(norm_c)
        token_char_spans.append((cur_c, cur_c + len(norm_c)))
        cur_c += len(norm_c)
    expected_str = "".join(exp_chars_list)

    act_chars_list: list[str] = []
    char_to_bidx: list[int] = []
    for b_idx, b in enumerate(tts_boundaries):
        bc = _alnum_lower(str(b.get("text") or "")) or "x"
        act_chars_list.append(bc)
        char_to_bidx.extend([b_idx] * len(bc))
    actual_str = "".join(act_chars_list)

    if not expected_str or not actual_str or not char_to_bidx:
        return tts_boundaries

    matcher = difflib.SequenceMatcher(None, expected_str, actual_str, autojunk=False)
    exp_to_act: list[int | None] = [None] * len(expected_str)
    for block in matcher.get_matching_blocks():
        for k in range(block.size):
            exp_to_act[block.a + k] = block.b + k

    mapped_spans: list[tuple[int, int] | None] = []
    for c_start, c_end in token_char_spans:
        hit_b = [char_to_bidx[exp_to_act[c]] for c in range(c_start, c_end) if exp_to_act[c] is not None]
        if hit_b:
            mapped_spans.append((min(hit_b), max(hit_b)))
        else:
            mapped_spans.append(None)

    total_start = float(tts_boundaries[0]["start"])
    total_end = float(tts_boundaries[-1]["end"])
    result: list[dict[str, Any]] = []
    n_toks = len(orig_tokens)

    for i, tok in enumerate(orig_tokens):
        sp = mapped_spans[i]
        if sp is not None:
            s_t = float(tts_boundaries[sp[0]]["start"])
            e_t = float(tts_boundaries[sp[1]]["end"])
        else:
            prev_end = result[-1]["end"] if result else total_start
            next_start = total_end
            for j in range(i + 1, n_toks):
                if mapped_spans[j] is not None:
                    next_start = float(tts_boundaries[mapped_spans[j][0]]["start"])
                    break
            gap_count = 1
            for j in range(i + 1, n_toks):
                if mapped_spans[j] is None:
                    gap_count += 1
                else:
                    break
            step = max(0.06, (max(prev_end + 0.06, next_start) - prev_end) / gap_count)
            s_t = prev_end
            e_t = prev_end + step
        result.append({
            "text": tok,
            "start": round(max(0.0, s_t), 4),
            "end": round(max(s_t + 0.06, e_t), 4),
        })
    return result


def strip_audio_tags(text: str) -> str:
    return re.sub(r"\s+", " ", re.sub(r"\[[^\]]+\]\s*", "", text)).strip()


def alignment_chars_to_word_boundaries(alignment: dict[str, Any]) -> list[dict[str, Any]]:
    chars = list(alignment.get("characters") or [])
    starts = list(alignment.get("character_start_times_seconds") or [])
    ends = list(alignment.get("character_end_times_seconds") or [])
    if not chars or len(chars) != len(starts) or len(chars) != len(ends):
        return []

    boundaries: list[dict[str, Any]] = []
    word_chars: list[str] = []
    word_start: float | None = None
    word_end: float = 0.0

    def flush_word() -> None:
        nonlocal word_chars, word_start, word_end
        if not word_chars or word_start is None:
            word_chars = []
            word_start = None
            return
        w_text = "".join(word_chars)
        # Hide inline ElevenLabs v3 acting tags like [curious] or [whispers] from subtitles
        w_clean = re.sub(r"\[[^\]]+\]", "", w_text).strip()
        if w_clean and not TAG_TOKEN_RE.match(w_text):
            boundaries.append({
                "text": w_clean,
                "start": max(0.0, word_start),
                "end": max(word_start + 0.06, word_end),
            })
        word_chars = []
        word_start = None

    for ch, s_raw, e_raw in zip(chars, starts, ends):
        c_str = str(ch)
        if c_str.isspace():
            flush_word()
        else:
            if word_start is None:
                word_start = float(s_raw)
            word_end = float(e_raw)
            word_chars.append(c_str)

    flush_word()
    return boundaries


def detect_is_horror(style_key: str, content_type: str, text: str = "") -> bool:
    genre_sig = f"{style_key} {content_type}".lower()
    if any(k in genre_sig for k in ("2d_pelita", "pelita", "mistis_horor", "horor", "mistis", "creepypasta", "merinding")):
        return True
    txt_low = text[:260].lower()
    return any(k in txt_low for k in ("hantu ", "parakang", "pocong", "kuntilanak", "arwah", "angker", "kuburan"))


def detect_voice_genre_mode(style_key: str, content_type: str, text: str = "", genre: str = "") -> str:
    """Classify video genre into 5 natural broadcast voice modes to avoid overacted/lebay TTS intonation."""
    sig = f"{genre} {style_key} {content_type}".lower()
    txt_low = text[:260].lower()
    if detect_is_horror(style_key, content_type, text) or any(
        k in sig for k in ("mistis", "horor", "pelita", "suar", "senyap", "merinding", "lawas", "lilin", "jelaga", "creepypasta")
    ):
        return "horror_mystery"
    if content_type == "video_ugc" or any(
        k in sig for k in ("promo_produk", "showcase_produk", "ugc_review", "unboxing", "before_after", "problem_solution", "ugc_impact", "ugc_creator_pop")
    ):
        return "ugc_natural"
    if any(
        k in sig
        for k in (
            "2d_cerita_akar",
            "cerita_akar",
            "motivasi_inspirasi",
            "psikologi_perilaku",
            "cerita_drama",
            "quotes_cerita",
            "storytelling",
            "2d_batin",
            "2d_teduh",
            "2d_pendar",
            "2d_lidi",
            "2d_temaram",
            "2d_hening",
            "2d_anime_lofi",
            "3d_code_cinestory",
            "3d_code_storybook",
            "3d_code_character_flow",
            "3d_cinestory",
            "3d_storybook",
        )
    ) or any(k in txt_low for k in ("kisah dua", "suatu hari", "pernah merasa", "di suatu desa")):
        return "story_calm"
    if any(
        k in sig
        for k in (
            "olahraga_sport",
            "komedi_parodi",
            "taktik_sport",
            "stadion_taktik",
            "tarkam",
            "2d_flatlife",
            "2d_mabar",
            "2d_cuan",
            "3d_code_tipikal",
            "3d_code_nekat",
        )
    ):
        return "sport_comedy"
    return "edu_explainer"


def sanitize_non_horror_tags(text: str, is_horror: bool, genre_mode: str = "edu_explainer") -> str:
    if not is_horror:
        text = re.sub(
            r"\[\s*(?:whispers?|whispering|nervous|scared|fearful|gasps?|sighs?|crying|creepy|eerie|tense|trembling)\s*\]\s*",
            "",
            text,
            flags=re.IGNORECASE,
        )
    # Strip overly theatrical / shouting tags on calm storytelling & educational explainers so narration never sounds lebay
    if genre_mode in ("story_calm", "edu_explainer", "ugc_natural"):
        text = re.sub(
            r"\[\s*(?:excited|amazed|impressed|shouts?|shouting|yelling|dramatic|enthusiastic|energetic|surprised|shocked)\s*\]\s*",
            "",
            text,
            flags=re.IGNORECASE,
        )
    return re.sub(r"\s+", " ", text).strip()


def cue_to_v3_tag(
    cue: str,
    idx: int,
    total: int,
    is_horror: bool,
    is_ugc_promo: bool,
    is_tech_news: bool,
    genre_mode: str = "edu_explainer",
) -> str:
    """Return subtle, genre-calibrated acting tag — defaulting to empty string (natural punctuation prosody) to prevent lebay overacting."""
    low = (cue or "").lower().strip()
    if genre_mode == "horror_mystery" or is_horror:
        # Keep horror low, eerie, and clear — only whisper on explicit whisper cues at peak moments, never every scene
        if any(k in low for k in ("bisik", "whisper", "lirih")) and idx in (0, total - 1):
            return "[whispers]"
        if any(k in low for k in ("tegang", "serius", "mencekam", "gelap")):
            return "[serious]"
        return "[serious]" if idx == 0 else ""

    if genre_mode == "story_calm":
        # Warm, sincere, grounded storytelling (like @milyty__) — ZERO [amazed]/[excited] overacting!
        if any(k in low for k in ("hangat", "warm", "lembut", "tenang", "haru", "soft", "calm")):
            return "[warmly]" if idx in (0, total - 1) else ""
        return ""

    if genre_mode == "edu_explainer":
        # Clear, intelligent conversational explainer — let clean Indonesian phrasing carry the tone with ZERO theatrical tags
        if idx == 0 and any(k in low for k in ("tanya", "penasaran", "curious")):
            return "[curious]"
        return ""

    if genre_mode == "ugc_natural":
        # Friendly authentic peer recommendation — never loud teleshopping hype
        if idx in (0, total - 1) and any(k in low for k in ("hangat", "ramah", "akrab", "warm")):
            return "[warmly]"
        return ""

    # sport_comedy: lively & engaging without shouting every line
    if idx == 0 and any(k in low for k in ("tanya", "penasaran", "curious", "seru")):
        return "[curious]"
    if idx == total - 1 and any(k in low for k in ("hangat", "ramah", "warm")):
        return "[warmly]"
    return ""


def build_expressive_v3_text(
    clean_text: str,
    style_key: str,
    content_type: str,
    scenes: list[dict[str, Any]] | None = None,
    genre: str = "",
) -> str:
    """Keep Indonesian narration natural & genre-matched without lebay tag spam or shouted exclamation monotony."""
    genre_mode = detect_voice_genre_mode(style_key, content_type, clean_text, genre)
    is_horror = genre_mode == "horror_mystery"
    if re.search(r"\[[a-z][a-z\s]{2,20}\]", clean_text):
        return sanitize_non_horror_tags(re.sub(r"\s*—\s*", ", ", clean_text), is_horror, genre_mode)
    is_ugc_promo = genre_mode == "ugc_natural"
    is_tech_news = genre_mode == "edu_explainer"

    def soften_punctuation(seg: str, allow_excited: bool = False) -> str:
        out = re.sub(r"\s*—\s*", ", ", seg.strip())
        # Prevent over-excited shouting by converting unnecessary exclamation marks into calm periods
        parts = re.split(r"(?<=[.!?])\s+", out)
        fixed: list[str] = []
        for p_idx, part in enumerate(parts):
            p = part.strip()
            if not p:
                continue
            if p.endswith("!") and (genre_mode in ("story_calm", "edu_explainer") or not allow_excited):
                p = p[:-1] + "."
            fixed.append(p)
        return " ".join(fixed)

    if isinstance(scenes, list) and len(scenes) >= 2:
        segs: list[str] = []
        raw_segs = [str(s.get("voiceover_segment") or "").strip() for s in scenes]
        joined_segs = re.sub(r"\s+", " ", " ".join(raw_segs)).strip()
        if joined_segs and abs(len(joined_segs) - len(clean_text)) <= max(35, int(len(clean_text) * 0.25)):
            for idx, sc in enumerate(scenes):
                seg_txt = str(sc.get("voiceover_segment") or "").strip()
                if not seg_txt:
                    continue
                cue = str(sc.get("emotion_cue") or "")
                tag = cue_to_v3_tag(cue, idx, len(scenes), is_horror, is_ugc_promo, is_tech_news, genre_mode)
                body = soften_punctuation(seg_txt, allow_excited=(genre_mode == "sport_comedy" and idx == 0))
                segs.append(f"{tag} {body}".strip() if tag else body)
            if segs:
                return " ".join(segs)

    return soften_punctuation(clean_text, allow_excited=(genre_mode == "sport_comedy"))


def detect_elevenlabs_voice_profile(
    style_key: str,
    content_type: str,
    text: str,
    voice: str,
    tts_cfg: dict[str, str],
    genre: str = "",
) -> tuple[str, str, dict[str, Any]]:
    """Select natural, genre-calibrated ElevenLabs voice ID & low-exaggeration settings (anti-lebay!)."""
    genre_mode = detect_voice_genre_mode(style_key, content_type, text, genre)
    is_male = "Ardi" in voice or voice == "male"

    explicit_char = tts_cfg.get("voice_character", "").strip()
    has_explicit_char = bool(explicit_char and explicit_char != "auto")

    if genre_mode == "horror_mystery":
        default_vid = "q8qwd1jY2jS3AWOBeq25" if is_male else "I7sakys8pBZ1Z5f0UhT9"
        voice_id = explicit_char if has_explicit_char else (tts_cfg.get("voice_male" if is_male else "voice_female") or default_vid)
        return "eleven_v4", voice_id, {
            "stability": 0.5,
            "similarity_boost": 0.80,
            "style": 0.25,
            "use_speaker_boost": True,
            "speed": 0.94,
        }

    if genre_mode == "story_calm":
        # Warm, natural human Indonesian storyteller on flagship Eleven v4 (Natural 0.5 stability)
        default_vid = "9xbpr4eAs6X2XRr5hfZ3" if is_male else "I7sakys8pBZ1Z5f0UhT9"
        voice_id = explicit_char if has_explicit_char else (tts_cfg.get("voice_male" if is_male else "voice_female") or default_vid)
        return "eleven_v4", voice_id, {
            "stability": 0.5,
            "similarity_boost": 0.80,
            "style": 0.20,
            "use_speaker_boost": True,
            "speed": 0.97,
        }

    if genre_mode == "ugc_natural":
        default_vid = "9xbpr4eAs6X2XRr5hfZ3" if is_male else "vkW2LzXraZVeZ5G7Yv7c"
        voice_id = explicit_char if has_explicit_char else (tts_cfg.get("voice_male" if is_male else "voice_female") or default_vid)
        return "eleven_v4", voice_id, {
            "stability": 0.5,
            "similarity_boost": 0.80,
            "style": 0.24,
            "use_speaker_boost": True,
            "speed": 1.00,
        }

    if genre_mode == "sport_comedy":
        default_vid = "eESTQeTcGUli0jYysKtx" if is_male else "iWydkXKoiVtvdn4vLKp9"
        voice_id = explicit_char if has_explicit_char else (tts_cfg.get("voice_male" if is_male else "voice_female") or default_vid)
        return "eleven_v4", voice_id, {
            "stability": 0.5,
            "similarity_boost": 0.80,
            "style": 0.30,
            "use_speaker_boost": True,
            "speed": 1.02,
        }

    # edu_explainer: natural, crisp, engaging conversational Indonesian on flagship Eleven v4
    default_vid = "9xbpr4eAs6X2XRr5hfZ3" if is_male else "I7sakys8pBZ1Z5f0UhT9"
    voice_id = explicit_char if has_explicit_char else (tts_cfg.get("voice_male" if is_male else "voice_female") or default_vid)
    return "eleven_v4", voice_id, {
        "stability": 0.5,
        "similarity_boost": 0.80,
        "style": 0.18,
        "use_speaker_boost": True,
        "speed": 1.00,
    }


def _split_long_segment(seg_text: str, max_chars: int = 340) -> list[str]:
    clean = re.sub(r"\s+", " ", seg_text).strip()
    if len(clean) <= max_chars:
        return [clean] if clean else []
    sentences = [s.strip() for s in re.split(r"(?<=[.!?])\s+", clean) if s.strip()]
    chunks: list[str] = []
    buf = ""
    for sent in sentences:
        if buf and len(buf) + 1 + len(sent) > max_chars:
            chunks.append(buf)
            buf = sent
        else:
            buf = f"{buf} {sent}".strip() if buf else sent
    if buf:
        chunks.append(buf)
    return chunks or [clean]


def build_elevenlabs_chunks(
    clean_text: str,
    style_key: str,
    content_type: str,
    scenes: list[dict[str, Any]] | None = None,
    genre: str = "",
) -> list[tuple[str, str, int | None]]:
    """Split narration into natural per-scene chunks with genre-calibrated anti-lebay prosody."""
    genre_mode = detect_voice_genre_mode(style_key, content_type, clean_text, genre)
    is_horror = genre_mode == "horror_mystery"
    is_ugc_promo = genre_mode == "ugc_natural"
    is_tech_news = genre_mode == "edu_explainer"

    def normalize_seg(seg: str) -> str:
        s = sanitize_non_horror_tags(re.sub(r"\s*—\s*", ", ", re.sub(r"\s+", " ", seg).strip()), is_horror, genre_mode)
        # Collapse spammy multiple '!!!' to a single '!' without flattening genuine single climax emphasis
        s = re.sub(r"!{2,}", "!", s)
        return s

    # Prefer synchronized per-scene segments with explicit emotion cues
    if isinstance(scenes, list) and len(scenes) >= 2:
        raw_segs = [str(s.get("voiceover_segment") or "").strip() for s in scenes]
        joined_segs = re.sub(r"\s+", " ", " ".join(raw_segs)).strip()
        if joined_segs and abs(len(joined_segs) - len(clean_text)) <= max(45, int(len(clean_text) * 0.28)):
            out: list[tuple[str, str, int | None]] = []
            for idx, sc in enumerate(scenes):
                seg_txt = normalize_seg(str(sc.get("voiceover_segment") or ""))
                if not seg_txt:
                    continue
                cue = str(sc.get("emotion_cue") or "")
                tag = cue_to_v3_tag(cue, idx, len(scenes), is_horror, is_ugc_promo, is_tech_news, genre_mode)
                for sub_idx, part in enumerate(_split_long_segment(seg_txt, max_chars=340)):
                    plain = strip_audio_tags(part)
                    if not plain:
                        continue
                    expr = part if re.search(r"\[[a-z][a-z\s]{2,20}\]", part) else (f"{tag} {plain}" if (sub_idx == 0 and tag) else plain)
                    out.append((expr, plain, idx))
            if out:
                return out

    # Fallback: split clean_text into sentence chunks <= 320 chars
    parts = _split_long_segment(normalize_seg(clean_text), max_chars=320)
    out = []
    for idx, part in enumerate(parts):
        plain = strip_audio_tags(part)
        if not plain:
            continue
        tag = cue_to_v3_tag("", idx, len(parts), is_horror, is_ugc_promo, is_tech_news, genre_mode)
        expr = part if re.search(r"\[[a-z][a-z\s]{2,20}\]", part) else (f"{tag} {plain}" if tag else plain)
        out.append((expr, plain, None))
    return out


def _elevenlabs_request_json_with_status(
    url: str,
    api_key: str,
    payload_dict: dict[str, Any],
    ssl_ctx: Any,
    timeout_sec: int = 35,
) -> tuple[dict[str, Any] | None, str, str]:
    import urllib.request

    payload = json.dumps(payload_dict).encode("utf-8")
    curl_bin = shutil.which("curl")
    model_id = str(payload_dict.get("model_id") or "")
    last_http = ""
    last_err = ""

    for attempt in range(2):
        if curl_bin:
            hdr_fd, hdr_path = tempfile.mkstemp(prefix="kantor-el-hdr-", suffix=".cfg")
            body_fd, body_path = tempfile.mkstemp(prefix="kantor-el-body-", suffix=".json")
            os.close(body_fd)
            try:
                os.chmod(hdr_path, 0o600)
                with os.fdopen(hdr_fd, "w", encoding="utf-8") as hf:
                    hf.write(f'header = "xi-api-key: {api_key}"\n')
                    hf.write('header = "Content-Type: application/json"\n')
                    hf.write('header = "Accept: application/json"\n')
                res = subprocess.run(
                    [
                        curl_bin,
                        "-sS",
                        "--max-time",
                        str(timeout_sec),
                        "-w",
                        "%{http_code}",
                        "-o",
                        body_path,
                        "-X",
                        "POST",
                        url,
                        "-K",
                        hdr_path,
                        "--data-binary",
                        "@-",
                    ],
                    input=payload,
                    capture_output=True,
                    timeout=timeout_sec + 8,
                )
                http_code = res.stdout.decode("utf-8", errors="replace").strip()
                raw_bytes = Path(body_path).read_bytes() if os.path.isfile(body_path) else b""
                if res.returncode == 0 and http_code == "200" and raw_bytes:
                    data = json.loads(raw_bytes.decode("utf-8"))
                    if isinstance(data, dict) and data.get("audio_base64"):
                        return data, "200", ""
                elif http_code and http_code != "200" and http_code != "000":
                    err_snip = raw_bytes[:240].decode("utf-8", errors="replace")
                    last_http, last_err = http_code, err_snip
                    print(f"[ElevenLabs] model={model_id} HTTP {http_code}: {err_snip}", file=sys.stderr)
                    # Non-transient client error (e.g. 400/401/402/403/404/422): stop retrying same payload
                    if http_code.startswith("4") and http_code != "429":
                        return None, http_code, err_snip
                else:
                    err_snip = res.stderr.decode("utf-8", errors="replace")[:180]
                    last_http, last_err = http_code, err_snip
                    print(f"[ElevenLabs] curl attempt={attempt + 1} model={model_id} rc={res.returncode} http={http_code}: {err_snip}", file=sys.stderr)
            except Exception as exc:
                last_err = str(exc)
                print(f"[ElevenLabs] curl exc attempt={attempt + 1} model={model_id}: {exc}", file=sys.stderr)
            finally:
                for p_tmp in (hdr_path, body_path):
                    try:
                        os.unlink(p_tmp)
                    except OSError:
                        pass
        else:
            req = urllib.request.Request(
                url,
                data=payload,
                headers={
                    "xi-api-key": api_key,
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                },
            )
            try:
                with urllib.request.urlopen(req, timeout=timeout_sec, context=ssl_ctx) as resp:
                    data = json.loads(resp.read().decode("utf-8"))
                    if isinstance(data, dict) and data.get("audio_base64"):
                        return data, "200", ""
            except Exception as exc:
                last_err = str(exc)
                print(f"[ElevenLabs] urllib exc attempt={attempt + 1} model={model_id}: {exc}", file=sys.stderr)
    return None, last_http, last_err


def _elevenlabs_request_json(
    url: str,
    api_key: str,
    payload_dict: dict[str, Any],
    ssl_ctx: Any,
    timeout_sec: int = 35,
) -> dict[str, Any] | None:
    data, _, _ = _elevenlabs_request_json_with_status(url, api_key, payload_dict, ssl_ctx, timeout_sec)
    return data


def probe_duration(ffprobe_bin: str, media_path: Path) -> float:
    if not ffprobe_bin or not media_path.is_file():
        return 0.0
    try:
        probe = subprocess.run(
            [
                ffprobe_bin,
                "-v",
                "error",
                "-show_entries",
                "format=duration",
                "-of",
                "default=noprint_wrappers=1:nokey=1",
                str(media_path),
            ],
            capture_output=True,
            text=True,
            timeout=15,
            check=False,
        )
        val = float((probe.stdout or "").strip() or 0.0)
        return val if val > 0.0 else 0.0
    except Exception:
        return 0.0


def _sync_elevenlabs_failover_state(exhausted_keys: list[str], active_key: str) -> None:
    if not exhausted_keys and not active_key:
        return
    helper = Path(__file__).resolve().parent / "read_elevenlabs_config.php"
    php_bin = shutil.which("php") or "/opt/homebrew/bin/php"
    if not helper.is_file() or not os.path.isfile(php_bin):
        return
    try:
        subprocess.run(
            [php_bin, str(helper), "--sync-failover"],
            input=json.dumps({"exhausted_keys": exhausted_keys, "active_key": active_key}),
            text=True,
            capture_output=True,
            timeout=10,
            check=False,
        )
    except Exception:
        pass


def synthesize_elevenlabs_tts(
    text: str,
    voice: str,
    tts_cfg: dict[str, Any],
    mp3_out: Path,
    style_key: str = "",
    content_type: str = "",
    scenes: list[dict[str, Any]] | None = None,
    ffmpeg_bin: str = "",
    ffprobe_bin: str = "",
    tmp_dir: Path | None = None,
    genre: str = "",
) -> tuple[list[dict[str, Any]], str, dict[int, float]] | None:
    import base64
    import ssl

    raw_pool = tts_cfg.get("accounts_pool")
    api_keys_pool: list[str] = []
    primary_key = str(tts_cfg.get("api_key") or "").strip()
    for cand_key in ([primary_key] if primary_key else []) + (list(raw_pool) if isinstance(raw_pool, list) else []):
        ks = str(cand_key or "").strip()
        if ks and ks not in api_keys_pool:
            api_keys_pool.append(ks)

    if not api_keys_pool or tts_cfg.get("provider") == "edge_tts":
        return None

    primary_model, voice_id, voice_settings = detect_elevenlabs_voice_profile(
        style_key, content_type, text, voice, tts_cfg, genre=genre
    )
    chunks = build_elevenlabs_chunks(text, style_key, content_type, scenes, genre=genre)
    if not chunks:
        return None

    male_voice_ids = {
        "9xbpr4eAs6X2XRr5hfZ3", "eESTQeTcGUli0jYysKtx", "WXmGNP5rvPWuO0RYTqfP",
        "zmqLb9Ysr8fUvDD7hXK8", "SCDJ1Fy4al0KS1awS6H9", "ZVrEtGeSUGWD8ZxwiQFj",
        "Ij5fL53dSDi2wO4weHqc", "UFHqTMrq8xJwvZqvLPBv", "RMwK8ThMVBJ6qopVD8K9",
        "5sa6S1y3Hjwny6ROnxnW", "KCiLcCPs7bkrLUKGPXsU", "iXU0mLW4S1QJu3df6t39",
        "q8qwd1jY2jS3AWOBeq25", "GrxM8OEUWBzyFR2xP2Qd", "nPczCjzI2devNBz1zQrb",
        "pNInz6obpgDQGcFmaJgB", "iP95p4xoKVk53GoZ742B", "onwK4e9ZLuTAKqWW03F9",
    }
    is_male_voice = ("Ardi" in voice or voice == "male" or voice_id in male_voice_ids)
    # Young, natural premade fallbacks (Will & Liam for young male, Sarah/Jessica/Laura for young female — ZERO old-man Brian/Adam!)
    premade_fallbacks = (
        ("bIHbv24MWmeRgasZH58o", "TX3LPaxmHKxFdv7VOQHJ")
        if is_male_voice
        else ("EXAVITQu4vr4xnSDxMaL", "cgSgspJ2msm6clMCkdW9", "FGY2WhTYpPnrIDTdsKH5")
    )
    voice_candidates: list[str] = [voice_id]
    for fb_vid in premade_fallbacks:
        if fb_vid not in voice_candidates:
            voice_candidates.append(fb_vid)
    active_voice_id = voice_id
    active_key_idx = 0
    exhausted_keys_seen: list[str] = []

    bundled_ca = str(Path(__file__).resolve().parent.parent / "certs" / "cacert.pem")
    ssl_ca = os.environ.get("SSL_CERT_FILE", "").strip() or os.environ.get("REQUESTS_CA_BUNDLE", "").strip()
    if not ssl_ca or not os.path.isfile(ssl_ca):
        try:
            import certifi
            ssl_ca = certifi.where()
        except Exception:
            if os.path.isfile(bundled_ca):
                ssl_ca = bundled_ca
            else:
                ssl_ca = "/etc/ssl/cert.pem" if os.path.isfile("/etc/ssl/cert.pem") else ""
    ssl_ctx = ssl.create_default_context(cafile=ssl_ca) if ssl_ca and os.path.isfile(ssl_ca) else ssl.create_default_context()

    work_dir = tmp_dir or mp3_out.parent
    seg_files: list[Path] = []
    combined_boundaries: list[dict[str, Any]] = []
    measured_scene_durs: dict[int, float] = {}
    offset_sec = 0.0
    used_model = primary_model

    # Use flagship Eleven v4 first (Natural 0.5 stability + 0.80 similarity + Indonesian 'id' accent lock), falling back cleanly
    v4_clean_settings = {
        "stability": 0.5,
        "similarity_boost": float(voice_settings.get("similarity_boost", 0.80)),
        "use_speaker_boost": True,
        "speed": float(voice_settings.get("speed", 1.0)),
    }
    v4_minimal_settings = {
        "stability": 0.5,
        "similarity_boost": float(voice_settings.get("similarity_boost", 0.80)),
    }
    model_candidates = (
        ("eleven_v4", True, v4_clean_settings, "id"),
        ("eleven_v4", True, v4_minimal_settings, "id"),
        ("eleven_v4", True, v4_minimal_settings, ""),
        ("eleven_v3", True, {**voice_settings, "stability": 0.5}, "id"),
        ("eleven_multilingual_v2", False, {**voice_settings, "stability": 0.58, "style": min(0.24, float(voice_settings.get("style", 0.20)))}, ""),
    )

    for idx, (expr_text, plain_text, chunk_sc_idx) in enumerate(chunks):
        tts_expr = normalize_indonesian_tts_pronunciation(expr_text)
        tts_plain = normalize_indonesian_tts_pronunciation(plain_text)
        prev_ctx = normalize_indonesian_tts_pronunciation(chunks[idx - 1][1][-180:]) if idx > 0 else ""
        next_ctx = normalize_indonesian_tts_pronunciation(chunks[idx + 1][1][:180]) if idx + 1 < len(chunks) else ""

        chunk_data = None
        chunk_model = primary_model

        while active_key_idx < len(api_keys_pool):
            cur_api_key = api_keys_pool[active_key_idx]
            candidate_list = [active_voice_id] + [v for v in voice_candidates if v != active_voice_id]
            account_exhausted = False

            for cand_vid in candidate_list:
                cand_url = f"https://api.elevenlabs.io/v1/text-to-speech/{cand_vid}/with-timestamps?output_format=mp3_44100_128"
                for m_id, use_expr, m_settings, lang_code in model_candidates:
                    req_body: dict[str, Any] = {
                        "text": tts_expr if use_expr else tts_plain,
                        "model_id": m_id,
                        "voice_settings": m_settings,
                    }
                    if lang_code:
                        req_body["language_code"] = lang_code
                    if prev_ctx:
                        req_body["previous_text"] = prev_ctx
                    if next_ctx:
                        req_body["next_text"] = next_ctx
                    chunk_data, http_code, err_snip = _elevenlabs_request_json_with_status(
                        cand_url, cur_api_key, req_body, ssl_ctx, timeout_sec=35
                    )
                    if chunk_data is not None:
                        chunk_model = m_id
                        if cand_vid != active_voice_id:
                            print(
                                f"[ElevenLabs] Auto-fallback ke Premade voice {cand_vid} (voice {active_voice_id} butuh plan berbayar).",
                                file=sys.stderr,
                            )
                            active_voice_id = cand_vid
                        break
                    err_low = err_snip.lower()
                    is_library_voice_plan_gate = http_code in ("402", "403", "404") and (
                        "paid_plan_required" in err_low
                        or "library voices" in err_low
                        or "free users cannot use" in err_low
                        or "voice_not_found" in err_low
                    )
                    if is_library_voice_plan_gate:
                        # Try next Premade voice on the SAME account first
                        break
                    if (
                        http_code in ("401", "402", "429")
                        or any(
                            tok in err_low
                            for tok in (
                                "quota_exceeded",
                                "character_limit",
                                "max_character_limit",
                                "exceeds your character",
                                "not enough credits",
                                "insufficient",
                                "credits remaining",
                                "invalid_api_key",
                                "unauthorized",
                                "unusual_activity",
                                "detected_unusual_activity",
                                "payment_required",
                            )
                        )
                    ):
                        account_exhausted = True
                        break
                if chunk_data is not None or account_exhausted:
                    break

            if chunk_data is not None:
                break
            if account_exhausted:
                if cur_api_key not in exhausted_keys_seen:
                    exhausted_keys_seen.append(cur_api_key)
                active_key_idx += 1
                if active_key_idx < len(api_keys_pool):
                    print(
                        f"[ElevenLabs] Akun #{active_key_idx} habis kuota/limit, auto-rotasi ke akun #{active_key_idx + 1}/{len(api_keys_pool)}.",
                        file=sys.stderr,
                    )
                    active_voice_id = voice_id
                    continue
            break

        if chunk_data is None:
            if exhausted_keys_seen:
                _sync_elevenlabs_failover_state(exhausted_keys_seen, "")
            for sf in seg_files:
                sf.unlink(missing_ok=True)
            return None

        used_model = chunk_model
        audio_bytes = base64.b64decode(str(chunk_data.get("audio_base64") or ""))
        if len(audio_bytes) < 1200:
            for sf in seg_files:
                sf.unlink(missing_ok=True)
            return None

        align = chunk_data.get("alignment") or chunk_data.get("normalized_alignment") or {}
        raw_bounds = alignment_chars_to_word_boundaries(align) if isinstance(align, dict) else []
        seg_bounds = remap_boundaries_to_display_text(raw_bounds, plain_text) if raw_bounds else []

        if len(chunks) == 1:
            mp3_out.write_bytes(audio_bytes)
            dur = probe_duration(ffprobe_bin, mp3_out) if ffprobe_bin else 10.0
            if not seg_bounds:
                seg_bounds = words_to_proportional_boundaries(plain_text, dur, 0.0)
            if chunk_sc_idx is not None and dur > 0.0:
                measured_scene_durs[chunk_sc_idx] = dur
            if exhausted_keys_seen or active_key_idx > 0:
                _sync_elevenlabs_failover_state(exhausted_keys_seen, api_keys_pool[active_key_idx])
            return seg_bounds, f"elevenlabs:{active_voice_id}:{used_model}", measured_scene_durs

        seg_mp3 = work_dir / f"el_seg_{idx:02d}.mp3"
        seg_mp3.write_bytes(audio_bytes)
        seg_files.append(seg_mp3)

        seg_dur = probe_duration(ffprobe_bin, seg_mp3) if ffprobe_bin else 0.0
        if seg_dur <= 0.1:
            seg_dur = (seg_bounds[-1]["end"] + 0.12) if seg_bounds else max(1.5, len(plain_text.split()) * 0.4)

        if chunk_sc_idx is not None:
            measured_scene_durs[chunk_sc_idx] = measured_scene_durs.get(chunk_sc_idx, 0.0) + seg_dur

        if not seg_bounds:
            seg_bounds = words_to_proportional_boundaries(plain_text, seg_dur, 0.0)
        for b in seg_bounds:
            combined_boundaries.append({
                "text": b["text"],
                "start": round(offset_sec + float(b["start"]), 4),
                "end": round(offset_sec + float(b["end"]), 4),
            })
        offset_sec += seg_dur

    if not seg_files:
        return None

    concat_list = work_dir / "el_concat.txt"
    concat_list.write_text("\n".join(f"file '{sf.as_posix()}'" for sf in seg_files) + "\n", encoding="utf-8")
    ff_cmd = ffmpeg_bin or shutil.which("ffmpeg") or "ffmpeg"
    subprocess.run(
        [
            ff_cmd,
            "-y",
            "-f",
            "concat",
            "-safe",
            "0",
            "-i",
            str(concat_list),
            "-c:a",
            "libmp3lame",
            "-ar",
            "44100",
            "-b:a",
            "128k",
            str(mp3_out),
        ],
        capture_output=True,
        check=False,
    )
    for sf in seg_files:
        sf.unlink(missing_ok=True)
    concat_list.unlink(missing_ok=True)

    if mp3_out.is_file() and mp3_out.stat().st_size >= 1500 and combined_boundaries:
        if exhausted_keys_seen or active_key_idx > 0:
            _sync_elevenlabs_failover_state(exhausted_keys_seen, api_keys_pool[active_key_idx])
        return combined_boundaries, f"elevenlabs:{active_voice_id}:{used_model}", measured_scene_durs
    return None


def resolve_edge_prosody(cue: str, voice: str, idx: int, total: int, style_key: str) -> tuple[str, str]:
    cue_l = f"{cue} {style_key}".lower()
    base_pitch_hz = 2 if "Gadis" in voice else -2
    if detect_is_horror(style_key, "", "") and any(k in cue_l for k in ("seram", "horor", "misteri", "pelita", "tegangan", "takut", "bisik")):
        return ("-5%", f"{base_pitch_hz - 3:+d}Hz")
    if any(k in cue_l for k in ("kaget", "panik", "shock", "takjub", "excited", "antusias", "semangat")) or idx == 0:
        return ("+6%", f"{base_pitch_hz + 3:+d}Hz")
    if any(k in cue_l for k in ("hangat", "warm", "penutup", "ramah", "akrab")) or (total > 1 and idx == total - 1):
        return ("-1%", f"{base_pitch_hz + 1:+d}Hz")
    return ("+1%", f"{base_pitch_hz:+d}Hz")


async def synthesize_edge_tts(
    text: str,
    voice: str,
    mp3_out: Path,
    rate: str = "+2%",
    pitch: str | None = None,
) -> list[dict[str, Any]]:
    import edge_tts

    raw_boundaries: list[dict[str, Any]] = []
    resolved_pitch = pitch or ("+2Hz" if "Gadis" in voice else "-2Hz")
    spoken_text = normalize_indonesian_tts_pronunciation(strip_audio_tags(text))
    # edge-tts v7+ defaults to SentenceBoundary; explicitly request WordBoundary for true ms word sync.
    communicate = edge_tts.Communicate(
        text=spoken_text,
        voice=voice,
        rate=rate,
        pitch=resolved_pitch,
        boundary="WordBoundary",
    )
    with open(mp3_out, "wb") as f:
        async for chunk in communicate.stream():
            ctype = chunk.get("type")
            if ctype == "audio":
                f.write(chunk["data"])
            elif ctype == "WordBoundary":
                offset_sec = float(chunk.get("offset", 0)) / 10_000_000.0
                dur_sec = float(chunk.get("duration", 0)) / 10_000_000.0
                word_txt = str(chunk.get("text", "")).strip()
                if word_txt:
                    raw_boundaries.append({
                        "text": word_txt,
                        "start": max(0.0, offset_sec),
                        "end": max(offset_sec + 0.06, offset_sec + dur_sec),
                    })
    return remap_boundaries_to_display_text(raw_boundaries, text) if raw_boundaries else []


def synthesize_edge_segmented(
    scenes: list[dict[str, Any]],
    voice: str,
    mp3_out: Path,
    ffmpeg_bin: str,
    ffprobe_bin: str,
    tmp_dir: Path,
    style_key: str,
) -> tuple[list[dict[str, Any]], dict[int, float]] | None:
    valid_segs = [
        (idx, str(s.get("voiceover_segment") or "").strip(), str(s.get("emotion_cue") or ""))
        for idx, s in enumerate(scenes)
        if isinstance(s, dict) and str(s.get("voiceover_segment") or "").strip()
    ]
    if len(valid_segs) < 2:
        return None

    seg_dir = tmp_dir / "edge_segs"
    seg_dir.mkdir(parents=True, exist_ok=True)
    pause_sec = 0.22
    pause_mp3 = seg_dir / "pause.mp3"
    subprocess.run(
        [
            ffmpeg_bin, "-y", "-f", "lavfi", "-i", "anullsrc=r=24000:cl=mono",
            "-t", f"{pause_sec:.2f}", "-q:a", "4", str(pause_mp3),
        ],
        capture_output=True,
        check=False,
    )

    concat_list: list[Path] = []
    combined_boundaries: list[dict[str, Any]] = []
    measured_scene_durs: dict[int, float] = {}
    cursor = 0.0
    total = len(valid_segs)

    for order, (sc_idx, seg_text, cue) in enumerate(valid_segs):
        seg_mp3 = seg_dir / f"seg_{order:02d}.mp3"
        rate, pitch = resolve_edge_prosody(cue, voice, order, total, style_key)
        seg_bounds = asyncio.run(synthesize_edge_tts(seg_text, voice, seg_mp3, rate=rate, pitch=pitch))
        if not seg_mp3.is_file() or seg_mp3.stat().st_size < 400:
            return None
        probe = subprocess.run(
            [ffprobe_bin, "-v", "error", "-show_entries", "format=duration", "-of", "default=noprint_wrappers=1:nokey=1", str(seg_mp3)],
            capture_output=True,
            text=True,
            check=False,
        )
        try:
            seg_dur = max(0.2, float((probe.stdout or "").strip()))
        except ValueError:
            seg_dur = max(0.5, (seg_bounds[-1]["end"] if seg_bounds else 1.0))

        for b in seg_bounds:
            combined_boundaries.append({
                "text": b["text"],
                "start": round(cursor + b["start"], 4),
                "end": round(cursor + b["end"], 4),
            })

        concat_list.append(seg_mp3)
        step_dur = seg_dur
        cursor += seg_dur
        if order < total - 1 and pause_mp3.is_file():
            concat_list.append(pause_mp3)
            cursor += pause_sec
            step_dur += pause_sec
        measured_scene_durs[sc_idx] = measured_scene_durs.get(sc_idx, 0.0) + step_dur

    list_file = seg_dir / "concat.txt"
    list_file.write_text("\n".join(f"file '{p.as_posix()}'" for p in concat_list), encoding="utf-8")
    subprocess.run(
        [
            ffmpeg_bin, "-y", "-f", "concat", "-safe", "0", "-i", str(list_file),
            "-af", "aresample=24000", "-codec:a", "libmp3lame", "-b:a", "96k", str(mp3_out),
        ],
        capture_output=True,
        check=False,
    )
    if mp3_out.is_file() and mp3_out.stat().st_size >= 1000 and combined_boundaries:
        return combined_boundaries, measured_scene_durs
    return None


def words_to_proportional_boundaries(text: str, duration_sec: float, offset_sec: float = 0.0) -> list[dict[str, Any]]:
    words = [w.strip() for w in strip_audio_tags(text).split() if w.strip()]
    if not words:
        return []
    weights = [max(1.0, len(re.sub(r"[^\w]", "", w))) for w in words]
    total_w = sum(weights) or float(len(words))
    dur = max(0.3, float(duration_sec) - 0.12)
    cur = offset_sec + 0.05
    bounds: list[dict[str, Any]] = []
    for w, wt in zip(words, weights):
        w_dur = dur * (wt / total_w)
        bounds.append({
            "text": w,
            "start": round(cur, 4),
            "end": round(cur + max(0.06, w_dur), 4),
        })
        cur += w_dur
    return bounds


def compute_scene_timings(
    scenes: list[dict[str, Any]] | None,
    total_duration: float,
    boundaries: list[dict[str, Any]] | None = None,
    measured_scene_durs: dict[int, float] | None = None,
) -> list[dict[str, Any]]:
    """Compute exact per-scene {index, start, end, duration} from measured TTS segment durations,
    word boundary spans, or word-count-weighted proportional durations (never naive equal splits).
    """
    sc_list = list(scenes or [])
    total_dur = max(0.5, float(total_duration))
    if not sc_list:
        return [{"index": 0, "start": 0.0, "end": round(total_dur, 3), "duration": round(total_dur, 3)}]
    if len(sc_list) == 1:
        return [{"index": 0, "start": 0.0, "end": round(total_dur, 3), "duration": round(total_dur, 3)}]

    n = len(sc_list)
    word_weights: list[float] = []
    seg_word_counts: list[int] = []
    for sc in sc_list:
        if isinstance(sc, dict):
            seg_txt = strip_audio_tags(str(sc.get("voiceover_segment") or "").strip())
            fb_txt = strip_audio_tags(str(sc.get("caption") or sc.get("title") or "").strip())
        else:
            seg_txt, fb_txt = "", ""
        wc_seg = len(seg_txt.split()) if seg_txt else 0
        wc_any = wc_seg or (len(fb_txt.split()) if fb_txt else 4)
        seg_word_counts.append(wc_seg)
        word_weights.append(float(max(2, wc_any)))

    raw_durs: list[float] = []
    if measured_scene_durs and len(measured_scene_durs) > 0:
        known_sum = sum(measured_scene_durs.values())
        known_wt = sum(word_weights[i] for i in measured_scene_durs if 0 <= i < n) or 1.0
        sec_per_wt = max(0.25, known_sum / known_wt)
        for i in range(n):
            if i in measured_scene_durs and measured_scene_durs[i] > 0.15:
                raw_durs.append(float(measured_scene_durs[i]))
            else:
                raw_durs.append(max(0.8, word_weights[i] * sec_per_wt))
    elif boundaries and sum(1 for c in seg_word_counts if c > 0) >= 2 and sum(seg_word_counts) <= len(boundaries) + 4:
        b_len = len(boundaries)
        total_seg_words = max(1, sum(max(1, c) for c in seg_word_counts))
        w_cursor = 0
        prev_t = 0.0
        for i in range(n):
            take = max(1, round(b_len * (max(1, seg_word_counts[i]) / total_seg_words)))
            end_w_idx = (b_len - 1) if i == n - 1 else min(b_len - 1, w_cursor + take - 1)
            next_start_t = float(boundaries[end_w_idx + 1]["start"]) if end_w_idx + 1 < b_len else float(boundaries[-1]["end"])
            dur_i = max(0.6, next_start_t - prev_t)
            raw_durs.append(dur_i)
            prev_t = next_start_t
            w_cursor = min(b_len - 1, end_w_idx + 1)
    else:
        raw_durs = list(word_weights)

    sum_raw = sum(raw_durs) or float(n)
    # If raw_durs came from measured speech that ends before total_duration (e.g. BGM/outro tail pad),
    # ALWAYS preserve exact spoken transition timestamps for scenes 0..n-2 and place trailing tail pad on the final scene!
    if measured_scene_durs and len(measured_scene_durs) == n and total_dur >= sum_raw - 0.15:
        scaled = list(raw_durs)
        scaled[-1] = max(0.5, scaled[-1] + (total_dur - sum_raw))
    else:
        scale = total_dur / sum_raw
        scaled = [max(0.5, d * scale) for d in raw_durs]
        re_sum = sum(scaled) or total_dur
        scaled = [d * (total_dur / re_sum) for d in scaled]

    timings: list[dict[str, Any]] = []
    cur = 0.0
    for i, d in enumerate(scaled):
        start_s = round(cur, 3)
        end_s = round(total_dur, 3) if i == n - 1 else round(min(total_dur, cur + d), 3)
        if end_s <= start_s:
            end_s = round(start_s + 0.1, 3)
        timings.append({
            "index": i,
            "start": start_s,
            "end": end_s,
            "duration": round(end_s - start_s, 3),
        })
        cur = end_s
    return timings


def load_gemini_tts_config() -> dict[str, Any]:
    cfg: dict[str, Any] = {
        "provider": "",
        "voice": "auto",
        "model": "gemini-3.8-flash-lite-tts",
        "api_key": os.environ.get("GEMINI_API_KEY", "").strip(),
        "accounts_pool": [],
    }
    helper = Path(__file__).resolve().parent / "read_gemini_tts_config.php"
    if helper.is_file():
        try:
            res = subprocess.run(["php", str(helper)], capture_output=True, text=True, timeout=10)
            if res.returncode == 0 and res.stdout.strip():
                parsed = json.loads(res.stdout.strip())
                if isinstance(parsed, dict):
                    cfg.update(parsed)
        except Exception:
            pass
    if not cfg.get("accounts_pool") and cfg.get("api_key"):
        cfg["accounts_pool"] = [cfg["api_key"]]
    return cfg


def _sync_gemini_tts_usage(used_key: str, exhausted_keys: list[str]) -> None:
    helper = Path(__file__).resolve().parent / "read_gemini_tts_config.php"
    if not helper.is_file():
        return
    try:
        payload = json.dumps({"used_key": used_key, "exhausted_keys": exhausted_keys})
        subprocess.run(["php", str(helper), "--sync-usage"], input=payload, capture_output=True, text=True, timeout=10)
    except Exception:
        pass


def synthesize_gemini_tts(
    text: str,
    voice: str,
    tts_cfg: dict[str, Any],
    out_mp3: Path,
    ffmpeg_bin: str,
    ffprobe_bin: str,
    tmp_dir: Path,
) -> tuple[list[dict[str, Any]], str, dict[int, float]] | None:
    import base64
    import urllib.error
    import urllib.request

    gcfg = load_gemini_tts_config()
    pool = [str(k).strip() for k in (gcfg.get("accounts_pool") or []) if str(k).strip()]
    if not pool:
        return None

    vc = str(tts_cfg.get("voice_character") or gcfg.get("voice") or "auto").strip()
    valid_gemini = {"Sulafat", "Fola", "Kore", "Aoede", "Leda", "Puck", "Charon", "Fenrir", "Orus", "Zephyr"}
    if vc in valid_gemini:
        voice_name = vc
    elif "Ardi" in voice or voice == "male":
        voice_name = "Charon"
    else:
        voice_name = "Sulafat"

    model_name = str(gcfg.get("model") or "gemini-3.8-flash-lite-tts")
    style_prefix = "[berbicara dalam Bahasa Indonesia dengan pelafalan asli penutur Indonesia yang jelas, natural, tanpa logat Inggris, bertempo nyaman] "
    url = f"https://generativelanguage.googleapis.com/v1beta/models/{model_name}:generateContent"
    payload = {
        "contents": [{"parts": [{"text": style_prefix + text}]}],
        "generationConfig": {
            "responseModalities": ["AUDIO"],
            "speechConfig": {
                "voiceConfig": {
                    "prebuiltVoiceConfig": {"voiceName": voice_name}
                }
            },
        },
    }

    exhausted: list[str] = []
    audio_bytes: bytes | None = None
    mime_type = "audio/wav"
    used_key = ""

    for api_key in pool:
        req = urllib.request.Request(
            url,
            data=json.dumps(payload).encode("utf-8"),
            headers={"Content-Type": "application/json", "x-goog-api-key": api_key},
            method="POST",
        )
        try:
            with urllib.request.urlopen(req, timeout=90) as resp:
                body = json.loads(resp.read().decode("utf-8"))
                parts = body.get("candidates", [{}])[0].get("content", {}).get("parts", [])
                for part in parts:
                    inline = part.get("inlineData") or part.get("inline_data") or {}
                    b64 = inline.get("data")
                    if b64:
                        audio_bytes = base64.b64decode(b64)
                        mime_type = str(inline.get("mimeType") or inline.get("mime_type") or "audio/wav")
                        used_key = api_key
                        break
                if audio_bytes:
                    break
        except urllib.error.HTTPError as he:
            if he.code == 429:
                exhausted.append(api_key)
                continue
            print(f"[GeminiTTS] HTTP {he.code} pada key, mencoba key berikutnya.", file=sys.stderr)
            continue
        except Exception as exc:
            print(f"[GeminiTTS] Error jaringan: {exc}", file=sys.stderr)
            continue

    if exhausted or used_key:
        _sync_gemini_tts_usage(used_key, exhausted)

    if not audio_bytes:
        return None

    raw_ext = ".pcm" if "L16" in mime_type.upper() or "PCM" in mime_type.upper() else ".wav"
    raw_file = tmp_dir / f"gemini_vo_raw{raw_ext}"
    raw_file.write_bytes(audio_bytes)

    if raw_ext == ".pcm":
        cmd = [
            ffmpeg_bin, "-hide_banner", "-y", "-f", "s16le", "-ar", "24000", "-ac", "1",
            "-i", str(raw_file), "-af", "loudnorm=I=-16:TP=-1.5:LRA=7",
            "-ar", "48000", "-ac", "2", "-b:a", "192k", str(out_mp3),
        ]
    else:
        cmd = [
            ffmpeg_bin, "-hide_banner", "-y", "-i", str(raw_file),
            "-af", "loudnorm=I=-16:TP=-1.5:LRA=7",
            "-ar", "48000", "-ac", "2", "-b:a", "192k", str(out_mp3),
        ]
    res = subprocess.run(cmd, capture_output=True, text=True)
    if res.returncode != 0 or not out_mp3.is_file():
        return None

    dur_out = subprocess.run(
        [ffprobe_bin, "-v", "error", "-show_entries", "format=duration", "-of", "default=nw=1:nk=1", str(out_mp3)],
        capture_output=True, text=True,
    ).stdout.strip()
    total_dur = float(dur_out) if dur_out else max(4.0, len(text.split()) / 2.5)
    words_list = [w for w in text.split() if w.strip()]
    boundaries: list[dict[str, Any]] = []
    if words_list:
        step = total_dur / len(words_list)
        for idx, w in enumerate(words_list):
            boundaries.append({
                "text": w,
                "offset_s": round(idx * step, 3),
                "duration_s": round(max(0.08, step * 0.92), 3),
            })
    return boundaries, f"gemini_tts:{voice_name}:{model_name}", {}


def synthesize_audio_with_fallback(
    text: str,
    voice: str,
    target_duration: float,
    ffmpeg_bin: str,
    ffprobe_bin: str,
    tmp_dir: Path,
    style_key: str = "",
    content_type: str = "",
    scenes: list[dict[str, Any]] | None = None,
    workspace: Path | None = None,
    regenerate_voice: bool = False,
    skip_bgm: bool = False,
    genre: str = "",
) -> tuple[Path, list[dict[str, Any]], float, str, list[dict[str, Any]]]:
    vo_mp3 = tmp_dir / "voiceover.mp3"
    boundaries: list[dict[str, Any]] = []
    measured_scene_durs: dict[int, float] = {}
    actual_voice = voice
    clean_text = re.sub(r"\s+", " ", text).strip()
    if not clean_text:
        clean_text = "Produk favorit yang lagi viral dan wajib kamu coba sekarang."

    tts_cfg = load_tts_config()
    provider = tts_cfg.get("provider", "elevenlabs")
    offline_test = os.environ.get("KANTOR_OFFLINE_TEST", "") == "1"

    cache_mp3: Path | None = None
    cache_meta: Path | None = None
    if workspace is not None and not offline_test:
        resolved_chunks = build_elevenlabs_chunks(clean_text, style_key, content_type, scenes, genre=genre)
        vo_fp = hashlib.sha256(
            json.dumps(
                {
                    "v": 3,
                    "genre": detect_voice_genre_mode(style_key, content_type, clean_text, genre),
                    "text": clean_text,
                    "chunks": [[c[0], c[1]] for c in resolved_chunks],
                    "voice": voice,
                    "vc": tts_cfg.get("voice_character", ""),
                    "prov": provider,
                },
                sort_keys=True,
                ensure_ascii=False,
            ).encode("utf-8")
        ).hexdigest()[:16]
        cache_dir = workspace / "docs" / ".audio-cache"
        cache_mp3 = cache_dir / f"vo-{vo_fp}.mp3"
        cache_meta = cache_dir / f"vo-{vo_fp}.json"

    if (
        not regenerate_voice
        and cache_mp3 is not None
        and cache_meta is not None
        and cache_mp3.is_file()
        and cache_meta.is_file()
        and cache_mp3.stat().st_size > 1500
    ):
        try:
            cached_obj = json.loads(cache_meta.read_text(encoding="utf-8"))
            cached_voice = str(cached_obj.get("actual_voice") or voice)
            stale_edge_fallback = (
                provider in ("auto", "elevenlabs")
                and bool(tts_cfg.get("accounts_pool"))
                and bool(tts_cfg.get("has_funded_account", False))
                and "Neural" in cached_voice
            )
            if not stale_edge_fallback:
                shutil.copy2(cache_mp3, vo_mp3)
                boundaries = list(cached_obj.get("boundaries") or [])
                actual_voice = cached_voice
                raw_durs = cached_obj.get("measured_scene_durs") or {}
                measured_scene_durs = {int(k): float(v) for k, v in raw_durs.items()}
            else:
                print(
                    f"[ElevenLabs] Cache audio lama memakai Edge TTS ({cached_voice}) padahal akun ElevenLabs berkuota tersedia — re-sintesis otomatis!",
                    file=sys.stderr,
                )
        except Exception:
            boundaries = []

    if not offline_test and (not boundaries or not vo_mp3.is_file() or vo_mp3.stat().st_size < 1000):
        used_gemini = None
        if provider == "gemini_tts":
            used_gemini = synthesize_gemini_tts(
                clean_text,
                voice,
                tts_cfg,
                vo_mp3,
                ffmpeg_bin=ffmpeg_bin,
                ffprobe_bin=ffprobe_bin,
                tmp_dir=tmp_dir,
            )
        if used_gemini is not None:
            boundaries, actual_voice, measured_scene_durs = used_gemini

        used_eleven = None
        if (not boundaries or not vo_mp3.is_file()) and provider in ("auto", "elevenlabs"):
            used_eleven = synthesize_elevenlabs_tts(
                clean_text,
                voice,
                tts_cfg,
                vo_mp3,
                style_key=style_key,
                content_type=content_type,
                scenes=scenes,
                ffmpeg_bin=ffmpeg_bin,
                ffprobe_bin=ffprobe_bin,
                tmp_dir=tmp_dir,
                genre=genre,
            )
        if used_eleven is not None:
            boundaries, actual_voice, measured_scene_durs = used_eleven

        if not boundaries or not vo_mp3.is_file() or vo_mp3.stat().st_size < 1000:
            segmented_res = None
            if scenes:
                try:
                    segmented_res = synthesize_edge_segmented(
                        scenes, voice, vo_mp3, ffmpeg_bin, ffprobe_bin, tmp_dir, style_key
                    )
                except Exception:
                    segmented_res = None
            if segmented_res:
                boundaries, measured_scene_durs = segmented_res
            else:
                try:
                    boundaries = asyncio.run(synthesize_edge_tts(clean_text, voice, vo_mp3))
                except Exception:
                    boundaries = []

        if (
            cache_mp3 is not None
            and cache_meta is not None
            and boundaries
            and vo_mp3.is_file()
            and vo_mp3.stat().st_size > 1500
        ):
            try:
                cache_mp3.parent.mkdir(parents=True, exist_ok=True)
                shutil.copy2(vo_mp3, cache_mp3)
                cache_meta.write_text(
                    json.dumps(
                        {
                            "actual_voice": actual_voice,
                            "boundaries": boundaries,
                            "measured_scene_durs": {str(k): v for k, v in measured_scene_durs.items()},
                        },
                        ensure_ascii=False,
                    ),
                    encoding="utf-8",
                )
            except Exception:
                pass

    if not vo_mp3.is_file() or vo_mp3.stat().st_size < 1000:
        # Offline fallback: macOS `say` (if available) or warm harmonic chime bed
        aiff_path = tmp_dir / "say_vo.aiff"
        say_bin = shutil.which("say") or "/usr/bin/say"
        generated = False
        if os.path.isfile(say_bin):
            try:
                spoken_fallback = normalize_indonesian_tts_pronunciation(strip_audio_tags(clean_text))
                subprocess.run(
                    [say_bin, "-v", "Damayanti", "-r", "185", "-o", str(aiff_path), spoken_fallback],
                    check=True,
                    capture_output=True,
                    timeout=30,
                )
                subprocess.run(
                    [ffmpeg_bin, "-y", "-i", str(aiff_path), "-codec:a", "libmp3lame", "-q:a", "3", str(vo_mp3)],
                    check=True,
                    capture_output=True,
                    timeout=30,
                )
                generated = vo_mp3.is_file() and vo_mp3.stat().st_size > 1000
            except Exception:
                generated = False

        if not generated:
            subprocess.run(
                [
                    ffmpeg_bin,
                    "-y",
                    "-f",
                    "lavfi",
                    "-i",
                    f"aevalsrc=0.05*sin(2*PI*220*t)+0.03*sin(2*PI*330*t):d={max(5.0, target_duration)}",
                    "-codec:a",
                    "libmp3lame",
                    "-q:a",
                    "4",
                    str(vo_mp3),
                ],
                check=True,
                capture_output=True,
            )

    probe = subprocess.run(
        [ffprobe_bin, "-v", "error", "-show_entries", "format=duration", "-of", "default=noprint_wrappers=1:nokey=1", str(vo_mp3)],
        check=True,
        capture_output=True,
        text=True,
    )
    vo_duration = float(probe.stdout.strip() or target_duration)
    total_duration = max(float(target_duration), vo_duration + 0.7)

    if not boundaries:
        boundaries = words_to_proportional_boundaries(clean_text, vo_duration, 0.0)

    scene_timings = compute_scene_timings(
        scenes=scenes,
        total_duration=total_duration,
        boundaries=boundaries,
        measured_scene_durs=measured_scene_durs,
    )

    # Broadcast voice mastering (warmth EQ + gentle vocal compression + clean loudness + ultra-subtle ducked ambient warmth)
    mixed_m4a = tmp_dir / "audio_mixed.m4a"
    vo_master = (
        "highpass=f=80,"
        "equalizer=f=220:width_type=h:width=150:g=2.0,"
        "equalizer=f=3200:width_type=h:width=900:g=1.4,"
        "equalizer=f=6800:width_type=h:width=1200:g=-1.2,"
        "acompressor=threshold=-18dB:ratio=2.4:attack=8:release=130:makeup=1.5,"
        "loudnorm=I=-15:TP=-1.5:LRA=7,"
        f"apad=whole_dur={total_duration:.2f}"
    )
    studio_audio_dir = Path(__file__).resolve().parent / "studio-audio"
    hay_bgm = f"{style_key} {content_type} {clean_text[:120]}".lower()
    seed_idx = sum(ord(c) for c in hay_bgm)
    if any(k in hay_bgm for k in ("storytelling", "cerita", "parabel", "motivasi", "drama", "perjuangan", "batin")):
        bgm_pool = ["bgm_story_piano.wav", "bgm_cinematic.wav", "bgm_lofi_chill.wav"]
    elif any(k in hay_bgm for k in ("parfum", "skincare", "luxury", "mewah", "elegan")):
        bgm_pool = ["bgm_luxury_velvet.wav", "bgm_upbeat.wav"]
    elif any(k in hay_bgm for k in ("rumah", "dapur", "pipa", "wastafel", "alat")):
        bgm_pool = ["bgm_home_craft.wav", "bgm_upbeat.wav"]
    elif any(k in hay_bgm for k in ("tubuh", "kesehatan", "kulit", "rambut", "saraf")):
        bgm_pool = ["bgm_medical_pulse.wav", "bgm_curious_marimba.wav"]
    elif any(k in hay_bgm for k in ("santai", "kopi", "kamar")):
        bgm_pool = ["bgm_lofi_chill.wav", "bgm_cinematic.wav"]
    else:
        bgm_pool = ["bgm_upbeat.wav", "bgm_luxury_velvet.wav", "bgm_curious_marimba.wav"]
    bgm_wav = studio_audio_dir / bgm_pool[seed_idx % len(bgm_pool)]
    if not bgm_wav.is_file():
        bgm_wav = studio_audio_dir / "bgm_upbeat.wav"
    fade_out_st = max(0.3, total_duration - 0.9)
    if not skip_bgm and bgm_wav.is_file():
        # Build precision multi-SFX foley events for video_ugc (scene sfx_events + word-boundary action foley + transitions)
        sfx_map_py = {
            "whip_whoosh": ("sfx_whip_whoosh.wav", 0.24),
            "whoosh_clean": ("sfx_whoosh.wav", 0.20),
            "whoosh": ("sfx_whoosh.wav", 0.20),
            "rock_crack": ("sfx_rock_crack.wav", 0.30),
            "heavy_thud": ("sfx_heavy_thud.wav", 0.29),
            "thunder_storm": ("sfx_thunder_storm.wav", 0.27),
            "earth_rumble": ("sfx_earth_rumble.wav", 0.25),
            "wood_grow": ("sfx_wood_grow.wav", 0.24),
            "cartoon_boing": ("sfx_cartoon_boing.wav", 0.23),
            "stone_bounce": ("sfx_stone_bounce.wav", 0.23),
            "counter_tick": ("sfx_counter_tick.wav", 0.22),
            "soft_pop": ("sfx_soft_pop.wav", 0.21),
            "pop_alert": ("sfx_pop_alert.wav", 0.22),
            "scan_tech": ("sfx_scan_tech.wav", 0.20),
            "electric_zap": ("sfx_electric_zap.wav", 0.23),
            "heartbeat": ("sfx_heartbeat.wav", 0.24),
            "water": ("sfx_water.wav", 0.24),
            "spray_mist": ("sfx_spray_mist.wav", 0.24),
            "fabric_pillow": ("sfx_fabric_pillow.wav", 0.23),
            "brush_scrub": ("sfx_brush_scrub.wav", 0.23),
            "metallic_click": ("sfx_metallic_click.wav", 0.22),
            "camera_shutter": ("sfx_camera_shutter.wav", 0.22),
            "glass_ding": ("sfx_glass_ding.wav", 0.22),
            "chime_sparkle": ("sfx_chime_sparkle.wav", 0.24),
            "page_turn": ("sfx_page_turn.wav", 0.21),
            "deep_impact": ("sfx_deep_impact.wav", 0.27),
            "creak_knock": ("sfx_creak_knock.wav", 0.23),
            "eerie_wind": ("sfx_eerie_wind.wav", 0.22),
            "sizzle_heat": ("sfx_sizzle_heat.wav", 0.22),
            "footsteps": ("sfx_footsteps.wav", 0.22),
            "rain_gentle": ("sfx_rain_gentle.wav", 0.22),
            "wind_gust": ("sfx_wind_gust.wav", 0.21),
            "fire_crackle": ("sfx_fire_crackle.wav", 0.22),
            "glass_shatter": ("sfx_glass_shatter.wav", 0.24),
            "bubble_pop": ("sfx_bubble_pop.wav", 0.22),
            "coin_clink": ("sfx_coin_clink.wav", 0.22),
            "clock_tick": ("sfx_clock_tick.wav", 0.21),
            "crowd_cheer": ("sfx_crowd_cheer.wav", 0.23),
            "whistle_blow": ("sfx_whistle_blow.wav", 0.22),
            "keyboard_type": ("sfx_keyboard_type.wav", 0.21),
            "door_slam": ("sfx_door_slam.wav", 0.24),
            "riser_tension": ("sfx_riser_tension.wav", 0.25),
            "success_fanfare": ("sfx_success_fanfare.wav", 0.26),
            "crowd_laugh": ("sfx_crowd_laugh.wav", 0.30),
            "crash_impact": ("sfx_crash_impact.wav", 0.34),
            "wood_snap": ("sfx_wood_snap.wav", 0.32),
            "lightning_bolt": ("sfx_lightning_bolt.wav", 0.34),
            "gasp_shock": ("sfx_gasp_shock.wav", 0.26),
            "applause_clap": ("sfx_applause_clap.wav", 0.28),
            "siren_alarm": ("sfx_siren_alarm.wav", 0.26),
            "paper_crumple": ("sfx_paper_crumple.wav", 0.26),
            "engine_rev": ("sfx_engine_rev.wav", 0.26),
            "bird_morning": ("sfx_bird_morning.wav", 0.25),
        }
        ugc_word_rules = [
            (re.compile(r"^(?:tertawa|ketawa|menertawakan|ngakak|mengejek)$"), "crowd_laugh"),
            (re.compile(r"^(?:tabrak|nabrak|menabrak|bentur|tubruk)$"), "crash_impact"),
            (re.compile(r"^(?:patah|mematahkan|putus)$"), "wood_snap"),
            (re.compile(r"^(?:petir|kilat|halilintar)$"), "lightning_bolt"),
            (re.compile(r"^(?:tepuk|salut|apresiasi)$"), "applause_clap"),
            (re.compile(r"^(?:motor|mobil|mesin|melaju)$"), "engine_rev"),
            (re.compile(r"^(?:semprot|spray|mist|parfum|wangi|aroma)$"), "spray_mist"),
            (re.compile(r"^(?:air|bilas|cuci|basah|tetes|lembap|serum|toner|minum|segar)$"), "water"),
            (re.compile(r"^(?:hujan|gerimis|rintik)$"), "rain_gentle"),
            (re.compile(r"^(?:angin|hembusan|bertiup)$"), "wind_gust"),
            (re.compile(r"^(?:api|terbakar|bara|menyala)$"), "fire_crackle"),
            (re.compile(r"^(?:gelembung|busa|foaming)$"), "bubble_pop"),
            (re.compile(r"^(?:uang|koin|untung|cuan|hemat|bonus)$"), "coin_clink"),
            (re.compile(r"^(?:jam|menit|detik|waktu|menunggu)$"), "clock_tick"),
            (re.compile(r"^(?:gol|stadion|sorak|juara)$"), "crowd_cheer"),
            (re.compile(r"^(?:ketik|laptop|server|data|kode)$"), "keyboard_type"),
            (re.compile(r"^(?:retak|pecah|belah|patah|hancur)$"), "rock_crack"),
            (re.compile(r"^(?:tumbang|jatuh|hantam|banting|gebrak|keras)$"), "heavy_thud"),
            (re.compile(r"^(?:badai|petir|guntur|kilat|topan)$"), "thunder_storm"),
            (re.compile(r"^(?:gempa|getar|bergetar|berguncang)$"), "earth_rumble"),
            (re.compile(r"^(?:gosok|sikat|bersih|sapu|usap|poles)$"), "brush_scrub"),
            (re.compile(r"^(?:klik|buka|tutup|kunci|botol|kotak|paket|unboxing)$"), "metallic_click"),
            (re.compile(r"^(?:bantal|kain|baju|handuk|kasur|lembut|kapas)$"), "fabric_pillow"),
            (re.compile(r"^(?:foto|kamera|jepret|potret)$"), "camera_shutter"),
            (re.compile(r"^(?:glowing|cerah|kilau|bersinar|sempurna|cantik|rapi|berhasil|aman)$"), "chime_sparkle"),
            (re.compile(r"^(?:mantul|kocak|lucu|kejutan|muncul)$"), "cartoon_boing"),
            (re.compile(r"^(?:kaget|bahaya|awas|stop|ternyata|rahasia|promo|diskon)$"), "pop_alert"),
        ]
        raw_ugc_sfx = []
        # 1) Explicit scenes[].sfx_events (at_word / offset_sec)
        for s_idx, sc in enumerate(scenes):
            if not isinstance(sc, dict) or s_idx >= len(scene_timings):
                continue
            st_obj = scene_timings[s_idx]
            s_start = float(st_obj.get("start") or 0.0)
            s_end = float(st_obj.get("end") or (s_start + 4.0))
            ev_list = sc.get("sfx_events") if isinstance(sc.get("sfx_events"), list) else []
            for ev in ev_list:
                if not isinstance(ev, dict):
                    continue
                sfx_key = str(ev.get("sfx") or "").strip().lower()
                if sfx_key not in sfx_map_py:
                    continue
                t_ev = None
                at_word = str(ev.get("at_word") or "").strip().lower()
                if at_word:
                    for b in boundaries:
                        bw = re.sub(r"[^a-z0-9]+", "", str(b.get("word") or b.get("text") or "").lower())
                        bt = float(b.get("start") or 0.0)
                        if s_start - 0.15 <= bt <= s_end + 0.15 and at_word in bw:
                            t_ev = bt
                            break
                if t_ev is None and ev.get("offset_sec") is not None:
                    t_ev = s_start + float(ev.get("offset_sec") or 0.0)
                if t_ev is not None and 0.12 <= t_ev < total_duration - 0.3:
                    raw_ugc_sfx.append((t_ev, sfx_key, 100))
            cue_key = str(sc.get("sfx_cue") or "").strip().lower()
            if cue_key in sfx_map_py and s_start + 0.35 < total_duration - 0.35:
                raw_ugc_sfx.append((max(0.18, s_start + 0.35), cue_key, 60))
            if s_idx > 0 and s_start < total_duration - 0.4:
                raw_ugc_sfx.append((max(0.15, s_start - 0.06), "whip_whoosh" if s_idx % 2 == 1 else "whoosh_clean", 45))

        # 2) Automatic word-boundary action foley across spoken words
        for b in boundaries:
            bt = float(b.get("start") or 0.0)
            if bt < 0.15 or bt >= total_duration - 0.35:
                continue
            bw = re.sub(r"[^a-z0-9]+", "", str(b.get("word") or b.get("text") or "").lower())
            if len(bw) < 3:
                continue
            for pat, sfx_key in ugc_word_rules:
                if pat.match(bw):
                    raw_ugc_sfx.append((bt, sfx_key, 80))
                    break

        # De-clutter (>= 0.52s minimum spacing, max 26 events, prioritizing explicit cues)
        raw_ugc_sfx.sort(key=lambda item: (-item[2], item[0]))
        accepted_sfx = []
        for t_ev, sfx_key, prio in raw_ugc_sfx:
            fname, gain = sfx_map_py[sfx_key]
            wav_p = studio_audio_dir / fname
            if not wav_p.is_file():
                continue
            if any(abs(t_ev - ex[0]) < 0.52 for ex in accepted_sfx):
                continue
            accepted_sfx.append((t_ev, sfx_key, wav_p, gain))
            if len(accepted_sfx) >= 26:
                break
        accepted_sfx.sort(key=lambda item: item[0])

        ff_mix_cmd = [
            ffmpeg_bin,
            "-y",
            "-i",
            str(vo_mp3),
            "-stream_loop",
            "-1",
            "-i",
            str(bgm_wav),
        ]
        for _, _, wav_p, _ in accepted_sfx:
            ff_mix_cmd.extend(["-i", str(wav_p)])

        filter_parts = [
            f"[0:a]aresample=48000,{vo_master},asplit=2[vo_main][vo_sc]",
            f"[1:a]aresample=48000,volume=0.26,afade=t=in:st=0:d=0.4,afade=t=out:st={fade_out_st:.2f}:d=0.8[pad_raw]",
            "[pad_raw][vo_sc]sidechaincompress=threshold=0.025:ratio=3.6:attack=22:release=380:makeup=1.12[pad_duck]",
        ]
        mix_inputs = ["[vo_main]", "[pad_duck]"]
        for s_i, (t_ev, _, _, gain) in enumerate(accepted_sfx):
            inp_idx = s_i + 2
            delay_ms = max(0, int(round(t_ev * 1000)))
            lbl = f"sfx{s_i}"
            filter_parts.append(
                f"[{inp_idx}:a]aresample=48000,volume={gain:.3f},adelay={delay_ms}|{delay_ms}[{lbl}]"
            )
            mix_inputs.append(f"[{lbl}]")
        filter_parts.append(
            f"{''.join(mix_inputs)}amix=inputs={len(mix_inputs)}:duration=first:dropout_transition=2:normalize=0,alimiter=limit=0.95[out]"
        )

        ff_mix_cmd.extend([
            "-filter_complex",
            ";".join(filter_parts),
            "-map",
            "[out]",
            "-c:a",
            "aac",
            "-b:a",
            "192k",
            "-ar",
            "48000",
            "-t",
            f"{total_duration:.2f}",
            str(mixed_m4a),
        ])
        subprocess.run(ff_mix_cmd, check=True, capture_output=True)
        try:
            cache_dir_ugc = workspace / "docs" / ".audio-cache"
            cache_dir_ugc.mkdir(parents=True, exist_ok=True)
            (cache_dir_ugc / "mix-report.json").write_text(
                json.dumps(
                    {
                        "bgm_track": bgm_wav.name,
                        "sfx_count": len(accepted_sfx),
                        "sfx_events": [
                            {"at_sec": round(t_ev, 3), "sfx": sfx_key, "file": wav_p.name}
                            for t_ev, sfx_key, wav_p, _ in accepted_sfx
                        ],
                    },
                    indent=2,
                ),
                encoding="utf-8",
            )
        except Exception:
            pass
    else:
        subprocess.run(
            [
                ffmpeg_bin,
                "-y",
                "-i",
                str(vo_mp3),
                "-f",
                "lavfi",
                "-i",
                f"aevalsrc=0.018*sin(2*PI*130.81*t)*sin(2*PI*0.12*t)+0.012*sin(2*PI*196.00*t)+0.009*sin(2*PI*246.94*t):s=48000:d={total_duration:.2f}",
                "-filter_complex",
                f"[0:a]aresample=48000,{vo_master},asplit=2[vo_main][vo_sc];[1:a]lowpass=f=480,volume=0.14[pad_raw];[pad_raw][vo_sc]sidechaincompress=threshold=0.03:ratio=5:attack=25:release=350[pad_duck];[vo_main][pad_duck]amix=inputs=2:duration=first:dropout_transition=2:normalize=0,alimiter=limit=0.95[out]",
                "-map",
                "[out]",
                "-c:a",
                "aac",
                "-b:a",
                "192k",
                "-ar",
                "48000",
                "-t",
                f"{total_duration:.2f}",
                str(mixed_m4a),
            ],
            check=True,
            capture_output=True,
        )

    return mixed_m4a, boundaries, total_duration, actual_voice, scene_timings


def discover_authentic_product_images(workspace: Path, plan: dict[str, Any] | None = None) -> list[Path]:
    allowed_exts = {".jpg", ".jpeg", ".png", ".webp"}
    found: list[Path] = []
    seen: set[Path] = set()

    if isinstance(plan, dict):
        for raw in (plan.get("authentic_product_images") or []):
            cand = Path(str(raw)) if os.path.isabs(str(raw)) else (workspace / str(raw))
            if cand.is_file() and cand.suffix.lower() in allowed_exts and cand.stat().st_size > 1024:
                resolved = cand.resolve()
                if resolved not in seen:
                    seen.add(resolved)
                    found.append(cand)

    for folder in [workspace / "docs" / "client-attachments", workspace / "docs" / "product-assets"]:
        if folder.is_dir():
            for p in sorted(folder.glob("*")):
                if p.is_file() and p.suffix.lower() in allowed_exts and p.stat().st_size > 1024:
                    resolved = p.resolve()
                    if resolved not in seen:
                        seen.add(resolved)
                        found.append(p)

    return found


def prepare_vertical_scene_image(src_path: Path | None, dst_path: Path, title: str, caption: str, index: int) -> None:
    if src_path and src_path.is_file():
        with Image.open(src_path) as im:
            im = im.convert("RGB")
            # Keep vertical 9:16 lifestyle scenes full-bleed; preserve square/landscape authentic product packshots intact inside a clean studio card
            src_w, src_h = im.size
            target_ratio = WIDTH / HEIGHT
            src_ratio = src_w / max(1, src_h)

            if src_ratio > 0.72 or src_ratio < 0.45:
                bg = im.resize((WIDTH, HEIGHT), Image.Resampling.LANCZOS).filter(ImageFilter.GaussianBlur(radius=45))
                dim = Image.new("RGBA", (WIDTH, HEIGHT), (10, 16, 30, 115))
                bg_rgba = Image.alpha_composite(bg.convert("RGBA"), dim)
                fg_scale = min((WIDTH - 114) / src_w, (HEIGHT * 0.54) / src_h)
                fg_size = (max(1, int(src_w * fg_scale)), max(1, int(src_h * fg_scale)))
                fg = im.resize(fg_size, Image.Resampling.LANCZOS).convert("RGBA")
                paste_x = (WIDTH - fg_size[0]) // 2
                paste_y = int(HEIGHT * 0.24)
                card_pad = 15
                card_layer = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
                cdraw = ImageDraw.Draw(card_layer)
                cdraw.rounded_rectangle(
                    [(paste_x - card_pad, paste_y - card_pad), (paste_x + fg_size[0] + card_pad, paste_y + fg_size[1] + card_pad)],
                    radius=42,
                    fill=(255, 255, 255, 245),
                )
                bg_rgba = Image.alpha_composite(bg_rgba, card_layer)
                bg_rgba.paste(fg, (paste_x, paste_y), fg)
                out = bg_rgba.convert("RGB")
            else:
                if src_ratio > target_ratio:
                    new_w = int(src_h * target_ratio)
                    left = (src_w - new_w) // 2
                    cropped = im.crop((left, 0, left + new_w, src_h))
                else:
                    new_h = int(src_w / target_ratio)
                    top = (src_h - new_h) // 2
                    cropped = im.crop((0, top, src_w, top + new_h))
                out = cropped.resize((WIDTH, HEIGHT), Image.Resampling.LANCZOS)
            out.save(dst_path, quality=95)
            return

    # Crisp studio fallback card when no scene image exists
    palettes = [
        ((15, 23, 42), (37, 99, 235)),
        ((24, 24, 27), (16, 185, 129)),
        ((30, 27, 75), (244, 63, 94)),
        ((17, 24, 39), (245, 158, 11)),
    ]
    c_top, c_bot = palettes[index % len(palettes)]
    canvas = Image.new("RGB", (WIDTH, HEIGHT))
    draw = ImageDraw.Draw(canvas)
    for y in range(HEIGHT):
        r = y / HEIGHT
        col = tuple(int(c_top[i] * (1 - r) + c_bot[i] * r) for i in range(3))
        draw.line([(0, y), (WIDTH, y)], fill=col)

    f_title = load_font(63, heavy=True)
    f_sub = load_font(45, heavy=False)
    draw.rounded_rectangle([(84, 540), (WIDTH - 84, 1290)], radius=54, fill=(255, 255, 255), outline=(226, 232, 240), width=6)
    draw.text((WIDTH // 2, 810), title[:34], font=f_title, fill=(15, 23, 42), anchor="mm")
    draw.text((WIDTH // 2, 930), caption[:42], font=f_sub, fill=(51, 65, 85), anchor="mm")
    canvas.save(dst_path, quality=95)


def build_base_hud(
    hook_badge: str,
    product_title: str,
    price_tag: str,
    cta_text: str,
    authentic_thumb_path: Path | None = None,
    show_cta: bool = False,
    watermark_text: str = "",
    brand_logo_path: Path | None = None,
) -> Image.Image:
    """Create static translucent HUD (top hook badge, optional pinned real-product card, gradient & CTA pill) at Full HD 1080x1920."""
    hud = Image.new("RGBA", (WIDTH, HEIGHT), (0, 0, 0, 0))
    draw = ImageDraw.Draw(hud)

    # Bottom cinematic dark gradient so white/amber subtitles pop effortlessly
    y_start = int(HEIGHT * 0.58)
    span = max(1, HEIGHT - y_start)
    for y in range(y_start, HEIGHT):
        ratio = max(0.0, (y - y_start) / span)
        alpha = int(min(210, (ratio ** 1.35) * 210))
        draw.line([(0, y), (WIDTH, y)], fill=(8, 12, 24, alpha))

    # Top subtle vignette (kept minimal for natural creator framing)
    for y in range(0, 240):
        alpha = int(max(0, (1.0 - y / 240.0) * 90))
        draw.line([(0, y), (WIDTH, y)], fill=(8, 12, 24, alpha))

    # Top hook/title pills only shown when explicitly requested (omitted in clean UGC camera mode)
    if hook_badge.strip():
        f_hook = load_font(35, heavy=True)
        badge_txt = hook_badge.strip()[:44].upper()
        bbox = draw.textbbox((0, 0), badge_txt, font=f_hook)
        bw = min(WIDTH - 96, (bbox[2] - bbox[0]) + 60)
        x0 = (WIDTH - bw) // 2
        draw.rounded_rectangle([(x0, 138), (x0 + bw, 210)], radius=36, fill=(250, 204, 21, 240))
        draw.text((WIDTH // 2, 174), badge_txt, font=f_hook, fill=(15, 23, 42), anchor="mm")

    if product_title.strip():
        prod_txt = product_title.strip()[:58]
        f_prod = load_font(27 if len(prod_txt) > 36 else 30, heavy=False)
        bbox = draw.textbbox((0, 0), prod_txt, font=f_prod)
        pw = min(WIDTH - 72, (bbox[2] - bbox[0]) + 51)
        px0 = (WIDTH - pw) // 2
        py0 = 225 if hook_badge.strip() else 144
        draw.rounded_rectangle([(px0, py0), (px0 + pw, py0 + 57)], radius=29, fill=(15, 23, 42, 185), outline=(255, 255, 255, 70), width=3)
        draw.text((WIDTH // 2, py0 + 29), prod_txt, font=f_prod, fill=(255, 255, 255, 245), anchor="mm")

    # Bottom safe-zone CTA + Price pill ONLY when explicitly requested by prompt/plan
    cta_parts = [p.strip() for p in [price_tag, cta_text] if p.strip()]
    if show_cta and cta_parts:
        cta_full = " • ".join(cta_parts)[:48]
        f_cta = load_font(33, heavy=True)
        bbox = draw.textbbox((0, 0), cta_full, font=f_cta)
        cw = min(WIDTH - 96, (bbox[2] - bbox[0]) + 63)
        cx0 = (WIDTH - cw) // 2
        draw.rounded_rectangle([(cx0, 1578), (cx0 + cw, 1656)], radius=39, fill=(16, 185, 129, 238))
        draw.text((WIDTH // 2, 1617), cta_full, font=f_cta, fill=(255, 255, 255, 255), anchor="mm")

    # Authentic pinned real-product thumbnail in top-right safe-zone so exact packaging stays visible
    if authentic_thumb_path and authentic_thumb_path.is_file():
        try:
            with Image.open(authentic_thumb_path) as pim:
                pim = pim.convert("RGB")
                box_s = 156
                scale = min(box_s / max(1, pim.width), box_s / max(1, pim.height))
                tw, th = max(1, int(pim.width * scale)), max(1, int(pim.height * scale))
                thumb = pim.resize((tw, th), Image.Resampling.LANCZOS).convert("RGBA")
                card_w, card_h = 198, 222
                card_x = WIDTH - card_w - 30
                card_y = 327
                draw.rounded_rectangle(
                    [(card_x, card_y), (card_x + card_w, card_y + card_h)],
                    radius=27,
                    fill=(255, 255, 255, 245),
                    outline=(59, 130, 246, 220),
                    width=4,
                )
                px = card_x + (card_w - tw) // 2
                py = card_y + 12 + (box_s - th) // 2
                hud.paste(thumb, (px, py), thumb)
                f_lbl = load_font(17, heavy=True)
                draw.rounded_rectangle(
                    [(card_x + 15, card_y + card_h - 39), (card_x + card_w - 15, card_y + card_h - 9)],
                    radius=15,
                    fill=(37, 99, 235, 245),
                )
                draw.text((card_x + card_w // 2, card_y + card_h - 24), "PRODUK ASLI", font=f_lbl, fill=(255, 255, 255, 255), anchor="mm")
        except Exception:
            pass

    # Optional Top-Left Integrated Brand Lockup (Soft Logo + Account Watermark stacked underneath)
    lockup_left = 42
    lockup_top = 66
    logo_bottom = lockup_top
    logo_center_x = lockup_left + 48

    if brand_logo_path and brand_logo_path.is_file() and brand_logo_path.suffix.lower() in (".png", ".jpg", ".jpeg", ".webp"):
        try:
            with Image.open(brand_logo_path) as lim:
                lim = lim.convert("RGBA")
                max_w, max_h = 118, 94
                scale = min(max_w / max(1, lim.width), max_h / max(1, lim.height))
                lw, lh = max(28, int(lim.width * scale)), max(28, int(lim.height * scale))
                logo_img = lim.resize((lw, lh), Image.Resampling.LANCZOS)

                # Soft rounded edge vignette + semi-translucent blend so logo feels natively integrated into film lighting
                mask = Image.new("L", (lw, lh), 0)
                mdraw = ImageDraw.Draw(mask)
                mdraw.rounded_rectangle([(0, 0), (lw - 1, lh - 1)], radius=max(14, min(lw, lh) // 5), fill=236)
                r_ch, g_ch, b_ch, a_ch = logo_img.split()
                combined_alpha = Image.eval(a_ch, lambda v: min(v, 236))
                merged_alpha = Image.composite(combined_alpha, mask, mask)
                logo_img.putalpha(merged_alpha)

                pad = 10
                box_w, box_h = lw + pad * 2, lh + pad * 2
                draw.rounded_rectangle(
                    [(lockup_left, lockup_top), (lockup_left + box_w, lockup_top + box_h)],
                    radius=22,
                    fill=(15, 23, 42, 82),
                    outline=(255, 255, 255, 52),
                    width=2,
                )
                hud.paste(logo_img, (lockup_left + pad, lockup_top + pad), logo_img)
                logo_bottom = lockup_top + box_h + 10
                logo_center_x = lockup_left + box_w // 2
        except Exception:
            pass

    wm_clean = watermark_text.strip()[:40]
    if wm_clean:
        has_logo = logo_bottom > lockup_top
        f_wm = load_font(23 if has_logo else 26, heavy=True)
        bbox = draw.textbbox((0, 0), wm_clean, font=f_wm)
        text_w = bbox[2] - bbox[0]
        if has_logo:
            ww = min(390, text_w + 30)
            wh = 40
            wx0 = max(24, logo_center_x - ww // 2)
            wy0 = logo_bottom
            draw.rounded_rectangle(
                [(wx0, wy0), (wx0 + ww, wy0 + wh)],
                radius=wh // 2,
                fill=(15, 23, 42, 68),
                outline=(255, 255, 255, 44),
                width=2,
            )
            draw.text((wx0 + ww // 2, wy0 + wh // 2), wm_clean, font=f_wm, fill=(255, 255, 255, 225), anchor="mm")
        else:
            # Ultra-simple subtle thin creator watermark in top-right using refined geometric Avenir Next font
            f_wm_thin = None
            for wm_font_path in (
                "/System/Library/Fonts/Avenir Next.ttc",
                "/System/Library/Fonts/SFNSRounded.ttf",
                "/System/Library/Fonts/Supplemental/Futura.ttc",
                "/System/Library/Fonts/HelveticaNeue.ttc",
            ):
                if os.path.isfile(wm_font_path):
                    try:
                        f_wm_thin = ImageFont.truetype(wm_font_path, 21)
                        break
                    except Exception:
                        pass
            if f_wm_thin is None:
                f_wm_thin = load_font(24, heavy=False)
            else:
                try:
                    f_wm_thin = ImageFont.truetype(f_wm_thin.path, 24)
                except Exception:
                    pass
            tx = WIDTH - 38
            ty = 58
            draw.text((tx, ty + 1), wm_clean, font=f_wm_thin, fill=(0, 0, 0, 88), anchor="rm")
            draw.text((tx, ty), wm_clean, font=f_wm_thin, fill=(255, 255, 255, 188), anchor="rm")

    return hud


def group_subtitle_chunks(boundaries: list[dict[str, Any]], max_words: int = 4) -> list[dict[str, Any]]:
    chunks: list[dict[str, Any]] = []
    if not boundaries:
        return chunks

    buf: list[dict[str, Any]] = []
    for item in boundaries:
        buf.append(item)
        txt = item["text"]
        at_strong_end = txt.endswith((".", "!", "?", ";", ":"))
        at_soft_comma = txt.endswith(",") and len(buf) >= 2
        if len(buf) >= max_words or (at_strong_end and len(buf) >= 2) or at_soft_comma:
            chunks.append({
                "words": buf,
                "start": float(buf[0]["start"]),
                "end": float(buf[-1]["end"]),
            })
            buf = []
    if buf:
        if len(buf) == 1 and chunks and (float(buf[0]["start"]) - float(chunks[-1]["end"])) < 0.65 and len(chunks[-1]["words"]) <= max_words:
            chunks[-1]["words"].append(buf[0])
            chunks[-1]["end"] = float(buf[0]["end"])
        else:
            chunks.append({
                "words": buf,
                "start": float(buf[0]["start"]),
                "end": float(buf[-1]["end"]),
            })

    # Bridge adjacent chunks cleanly when pauses <= 0.85s so subtitle never disappears & blinks between phrases
    for idx, ch in enumerate(chunks):
        if idx + 1 < len(chunks):
            next_start = float(chunks[idx + 1]["start"])
            gap = next_start - float(ch["end"])
            if gap <= 0.85:
                ch["end"] = max(float(ch["start"]) + 0.08, next_start)
            else:
                ch["end"] = max(float(ch["start"]) + 0.08, float(ch["end"]) + 0.22)
        else:
            ch["end"] = float(ch["end"]) + 0.30

    return chunks


def resolve_subtitle_style(subtitle_style: str, style_key: str = "", content_type: str = "") -> str:
    clean = (subtitle_style or "auto").strip().lower()
    valid = {"karaoke_gold", "clean_shadow", "tiktok_pop", "glass_frosted", "neon_cyber", "editorial_paper"}
    if clean in valid:
        return clean
    hay = f"{style_key} {content_type}".lower()
    if any(k in hay for k in ("blueprint", "terminal", "precision", "teknologi")):
        return "neon_cyber"
    if any(k in hay for k in ("arsip", "kliping", "sejarah", "paperworld")):
        return "editorial_paper"
    if any(k in hay for k in ("pelita", "cinestory", "anime", "horor")):
        return "clean_shadow"
    if any(k in hay for k in ("lantang", "impact", "racun", "promo")):
        return "tiktok_pop"
    return "karaoke_gold"


def render_subtitle_overlay_png(
    chunk: dict[str, Any],
    active_word_idx: int,
    hud: Image.Image,
    out_path: Path,
    subtitle_style: str = "karaoke_gold",
    has_cta: bool = False,
) -> None:
    frame = hud.copy()
    draw = ImageDraw.Draw(frame)
    font = load_font(42, heavy=True)
    words = [w["text"] for w in chunk["words"]]

    gap = 15
    widths = []
    for w in words:
        bb = draw.textbbox((0, 0), w, font=font)
        widths.append(bb[2] - bb[0])
    total_w = sum(widths) + gap * max(0, len(words) - 1)

    if total_w > WIDTH - 144:
        font = load_font(35, heavy=True)
        widths = [draw.textbbox((0, 0), w, font=font)[2] - draw.textbbox((0, 0), w, font=font)[0] for w in words]
        gap = 12
        total_w = sum(widths) + gap * max(0, len(words) - 1)

    y_center = 1490 if has_cta else 1560
    pad_x, pad_y = 27, 20
    box_x0 = (WIDTH - total_w) // 2 - pad_x
    box_x1 = (WIDTH + total_w) // 2 + pad_x

    styles = {
        "karaoke_gold": ((9, 13, 22, 195), (255, 255, 255, 42), (250, 204, 21, 255), (248, 250, 252, 248)),
        "clean_shadow": (None, None, (253, 224, 71, 255), (255, 255, 255, 255)),
        "tiktok_pop": (None, None, (9, 9, 11, 255), (255, 255, 255, 255)),
        "glass_frosted": ((12, 16, 28, 215), (245, 158, 11, 165), (251, 191, 36, 255), (254, 243, 199, 250)),
        "neon_cyber": ((8, 15, 36, 220), (34, 211, 238, 210), (34, 211, 238, 255), (226, 232, 240, 250)),
        "editorial_paper": ((254, 243, 199, 245), (146, 64, 14, 230), (180, 83, 9, 255), (28, 25, 23, 250)),
    }
    bg_col, border_col, active_col, inactive_col = styles.get(subtitle_style, styles["karaoke_gold"])
    if bg_col is not None:
        draw.rounded_rectangle(
            [(max(36, box_x0), y_center - pad_y - 18), (min(WIDTH - 36, box_x1), y_center + pad_y + 18)],
            radius=20,
            fill=bg_col,
            outline=border_col,
            width=3 if subtitle_style in ("neon_cyber", "editorial_paper") else 2,
        )

    cur_x = (WIDTH - total_w) // 2
    for idx, w in enumerate(words):
        w_width = widths[idx]
        if subtitle_style == "tiktok_pop" and idx == active_word_idx:
            draw.rounded_rectangle(
                [(cur_x - 9, y_center - 29), (cur_x + w_width + 9, y_center + 29)],
                radius=12,
                fill=(250, 204, 21, 255),
            )
        fill_color = active_col if idx == active_word_idx else inactive_col
        if subtitle_style != "editorial_paper" and not (subtitle_style == "tiktok_pop" and idx == active_word_idx):
            draw.text((cur_x + 2, y_center + 3), w, font=font, fill=(0, 0, 0, 210), anchor="lm")
        draw.text((cur_x, y_center), w, font=font, fill=fill_color, anchor="lm")
        cur_x += w_width + gap

    frame.save(out_path)


def extract_fallback_plan(workspace: Path, plan_path: Path | None) -> dict[str, Any]:
    if plan_path and plan_path.is_file():
        return json.loads(plan_path.read_text(encoding="utf-8"))

    muse_prompt_file = workspace / "docs" / "MUSE_PROMPT.json"
    muse_data = json.loads(muse_prompt_file.read_text(encoding="utf-8")) if muse_prompt_file.is_file() else {}

    script_file = workspace / "docs" / "UGC_SCRIPT.md"
    script_text = script_file.read_text(encoding="utf-8") if script_file.is_file() else ""

    # Pull voiceover sentences cleanly if plan JSON doesn't exist
    vo_lines: list[str] = []
    for line in script_text.splitlines():
        s = line.strip()
        if s.startswith(">") or s.startswith('"'):
            cleaned = re.sub(r'^[>"\s*]+|["*\s]+$', "", s)
            if len(cleaned) > 15 and "Prinsip Penulisan" not in cleaned and "Kepatuhan Audio" not in cleaned:
                vo_lines.append(cleaned)
    voiceover_text = " ".join(vo_lines[:5]) or str(muse_data.get("prompt", ""))[:320]

    scene_imgs = sorted((workspace / "docs" / "scenes").glob("*")) if (workspace / "docs" / "scenes").is_dir() else []
    pool = scene_imgs

    scenes = []
    motions = ["zoom_in", "pan_left", "zoom_out", "pan_right"]
    for i in range(4):
        scenes.append({
            "image_path": str(pool[i]) if i < len(pool) else (str(pool[i % len(pool)]) if pool else ""),
            "motion": motions[i % len(motions)],
            "caption": f"Scene {i + 1}",
        })

    return {
        "product_title": muse_data.get("product_title", "Rekomendasi Produk Viral"),
        "hook_badge": muse_data.get("hook_badge", "WAJIB PUNYA! REVIEW JUJUR"),
        "price_tag": muse_data.get("price_tag", ""),
        "cta_text": muse_data.get("cta_text", "Cek Keranjang Sekarang!"),
        "voice": "id-ID-GadisNeural",
        "duration": int(muse_data.get("duration", 15)),
        "voiceover_text": voiceover_text,
        "scenes": scenes,
    }


def main() -> int:
    parser = argparse.ArgumentParser(description="Render 9:16 TikTok/Reels Indonesian UGC Video")
    parser.add_argument("--workspace", required=True, help="Workspace directory path")
    parser.add_argument("--plan", default="", help="Path to UGC_VIDEO_PLAN.json (optional)")
    parser.add_argument("--output", default="", help="Output MP4 path (default: <workspace>/public/videos/ugc-final.mp4)")
    parser.add_argument("--audio-only", default="", help="Optional directory to output audio_mixed.m4a + boundaries.json only")
    parser.add_argument("--regenerate-voice", action="store_true", help="Force regenerate voiceover audio instead of reusing docs/.audio-cache")
    args = parser.parse_args()

    workspace = Path(args.workspace).resolve()
    if args.plan:
        plan_candidate = Path(args.plan)
        plan_path = plan_candidate.resolve() if plan_candidate.is_absolute() else (workspace / plan_candidate).resolve()
    else:
        plan_path = workspace / "docs" / "UGC_VIDEO_PLAN.json"
    if args.output:
        out_candidate = Path(args.output)
        output_mp4 = out_candidate.resolve() if out_candidate.is_absolute() else (workspace / out_candidate).resolve()
    else:
        output_mp4 = workspace / "public" / "videos" / "ugc-final.mp4"
    output_mp4.parent.mkdir(parents=True, exist_ok=True)

    ffmpeg_bin = find_ffmpeg()
    ffprobe_bin = find_ffprobe()
    plan = extract_fallback_plan(workspace, plan_path)
    authentic_imgs = discover_authentic_product_images(workspace, plan)
    # Default off for natural camera-clean UGC; render floating corner thumb only if explicitly requested
    authentic_thumb = authentic_imgs[0] if authentic_imgs and bool(plan.get("show_product_thumb", False)) else None

    target_dur = float(plan.get("duration") or 15)
    voice = str(plan.get("voice") or "id-ID-GadisNeural")
    if voice == "female":
        voice = "id-ID-GadisNeural"
    elif voice == "male":
        voice = "id-ID-ArdiNeural"
    elif voice == "random":
        voice = random.choice(["id-ID-GadisNeural", "id-ID-ArdiNeural"])
    voiceover_text = str(plan.get("voiceover_text") or "")
    show_header = bool(plan.get("show_header", False))
    product_title = str(plan.get("product_title") or "").strip() if show_header else ""
    hook_badge = str(plan.get("hook_badge") or "").strip() if show_header else ""
    price_tag = str(plan.get("price_tag") or "").strip()
    cta_text = str(plan.get("cta_text") or "").strip()
    fallback_title = str(plan.get("product_title") or "Produk Pilihan")
    style_key = str(plan.get("style_key") or "")
    content_type = str(plan.get("content_type") or "")
    if not os.environ.get("KANTOR_TTS_PROVIDER") and str(plan.get("tts_provider") or "").strip():
        os.environ["KANTOR_TTS_PROVIDER"] = str(plan.get("tts_provider")).strip()
    if not os.environ.get("KANTOR_VOICE_CHARACTER") and str(plan.get("voice_character") or "").strip() not in ("", "auto"):
        os.environ["KANTOR_VOICE_CHARACTER"] = str(plan.get("voice_character")).strip()
    tts_cfg_now = load_tts_config()
    plan_niche_low = str(plan.get("niche") or plan.get("genre") or plan.get("category") or "").strip().lower()
    is_niche_logo_cat = plan_niche_low in ("kesehatan_tubuh", "masalah_rumah")
    watermark_text = str(plan.get("watermark_text") or "").strip() or (tts_cfg_now.get("watermark_text", "") if is_niche_logo_cat else "")
    has_explicit_logo_key = "brand_logo_path" in plan
    logo_raw = str(plan.get("brand_logo_path") or "").strip()
    if not logo_raw and not has_explicit_logo_key and is_niche_logo_cat:
        logo_raw = tts_cfg_now.get("brand_logo_path", "")
    brand_logo_path = None
    if logo_raw:
        cand_logo = Path(logo_raw) if os.path.isabs(logo_raw) else (workspace / logo_raw)
        if cand_logo.is_file():
            brand_logo_path = cand_logo
    if brand_logo_path is None:
        att_dir = workspace / "docs" / "client-attachments"
        if att_dir.is_dir():
            for cand_file in sorted(att_dir.iterdir()):
                if cand_file.is_file() and cand_file.name.lower().startswith("brand-logo."):
                    brand_logo_path = cand_file
                    break
    scenes = list(plan.get("scenes") or []) or [{"image_path": "", "caption": product_title, "motion": "zoom_in"}]

    plan_genre = str(plan.get("niche") or plan.get("genre") or plan.get("category") or "").strip()
    regenerate_voice = bool(args.regenerate_voice or plan.get("regenerate_voice", False))
    if args.audio_only:
        audio_dir = Path(args.audio_only).resolve()
        audio_dir.mkdir(parents=True, exist_ok=True)
        audio_m4a, boundaries, total_duration, actual_voice, scene_timings = synthesize_audio_with_fallback(
            voiceover_text, voice, target_dur, ffmpeg_bin, ffprobe_bin, audio_dir,
            style_key=style_key, content_type=content_type, scenes=scenes,
            workspace=workspace, regenerate_voice=regenerate_voice, skip_bgm=True, genre=plan_genre,
        )
        (audio_dir / "boundaries.json").write_text(
            json.dumps({
                "audio_m4a": str(audio_m4a),
                "duration_seconds": round(total_duration, 3),
                "voice": actual_voice,
                "boundaries": boundaries,
                "scene_timings": scene_timings,
            }),
            encoding="utf-8",
        )
        print(json.dumps({
            "ok": True,
            "audio_m4a": str(audio_m4a),
            "duration_seconds": round(total_duration, 3),
            "voice": actual_voice,
            "scene_timings": scene_timings,
        }))
        return 0

    allow_placeholder = os.environ.get("KANTOR_ALLOW_PLACEHOLDER", "") == "1"
    if not allow_placeholder:
        missing_imgs = []
        valid_img_count = 0
        for idx, sc in enumerate(scenes, start=1):
            raw_img = str(sc.get("image_path") or "").strip() if isinstance(sc, dict) else ""
            if not raw_img:
                continue
            cand = Path(raw_img) if os.path.isabs(raw_img) else (workspace / raw_img)
            if cand.is_file():
                valid_img_count += 1
            else:
                missing_imgs.append(f"scene #{idx}: {raw_img}")
        if missing_imgs or valid_img_count == 0:
            reason = (
                ", ".join(missing_imgs)
                if missing_imgs
                else "tidak ada satupun file gambar adegan nyata yang valid"
            )
            print(
                json.dumps(
                    {
                        "ok": False,
                        "error": f"Gambar adegan tidak ditemukan di disk — menolak render placeholder 'Produk Pilihan': {reason}",
                    },
                    ensure_ascii=False,
                ),
                file=sys.stderr,
            )
            return 2

    h264_args = detect_fast_h264_encoder(ffmpeg_bin)

    with tempfile.TemporaryDirectory(prefix="ugc_studio_") as tmp_str:
        tmp_dir = Path(tmp_str)
        audio_m4a, boundaries, total_duration, actual_voice, scene_timings = synthesize_audio_with_fallback(
            voiceover_text, voice, target_dur, ffmpeg_bin, ffprobe_bin, tmp_dir,
            style_key=style_key, content_type=content_type, scenes=scenes,
            workspace=workspace, regenerate_voice=regenerate_voice, genre=plan_genre,
        )

        # Prepare vertical scene images synced to exact per-scene narration timings
        scene_count = len(scenes)
        min_sc_dur = min((float(st.get("duration") or 2.0) for st in scene_timings), default=2.0)
        xfade_dur = min(0.35, max(0.12, min_sc_dur * 0.28)) if scene_count > 1 else 0.0

        scene_clips: list[Path] = []
        clip_durs: list[float] = []
        for idx, sc in enumerate(scenes):
            raw_img = str(sc.get("image_path") or "").strip()
            src_img = None
            if raw_img:
                cand = Path(raw_img) if os.path.isabs(raw_img) else (workspace / raw_img)
                if cand.is_file():
                    src_img = cand

            norm_img = tmp_dir / f"scene_norm_{idx}.jpg"
            prepare_vertical_scene_image(src_img, norm_img, fallback_title, str(sc.get("caption") or ""), idx)

            st_dur = float(scene_timings[idx]["duration"]) if idx < len(scene_timings) else (total_duration / max(1, scene_count))
            this_clip_dur = max(0.8, st_dur + (xfade_dur if idx < scene_count - 1 else 0.0))
            clip_durs.append(this_clip_dur)

            clip_mp4 = tmp_dir / f"clip_{idx}.mp4"
            frames = max(24, int(math.ceil(this_clip_dur * FPS)))
            motion = str(sc.get("motion") or ("zoom_in" if idx % 2 == 0 else "zoom_out"))
            # Single-frame decode + oversampled zoompan for fast, jitter-free Full HD 1080x1920 Ken Burns
            if motion == "zoom_out":
                zp = f"zoompan=z='max(1.0,1.14-0.14*(on/{frames}))':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d={frames}:s={WIDTH}x{HEIGHT}:fps={FPS}"
            elif motion == "pan_left":
                zp = f"zoompan=z='1.12':x='(iw-iw/zoom)*(1-on/{frames})':y='ih/2-(ih/zoom/2)':d={frames}:s={WIDTH}x{HEIGHT}:fps={FPS}"
            elif motion == "pan_right":
                zp = f"zoompan=z='1.12':x='(iw-iw/zoom)*(on/{frames})':y='ih/2-(ih/zoom/2)':d={frames}:s={WIDTH}x{HEIGHT}:fps={FPS}"
            else:
                zp = f"zoompan=z='min(1.16,1.0+0.16*(on/{frames}))':x='iw/2-(iw/zoom/2)':y='ih/2-(ih/zoom/2)':d={frames}:s={WIDTH}x{HEIGHT}:fps={FPS}"

            subprocess.run(
                [
                    ffmpeg_bin,
                    "-y",
                    "-i",
                    str(norm_img),
                    "-vf",
                    f"scale=1440:2560,{zp},eq=contrast=1.03:saturation=1.04,unsharp=3:3:0.3:3:3:0.0,format=yuv420p",
                    "-t",
                    f"{this_clip_dur:.3f}",
                    *h264_args,
                    str(clip_mp4),
                ],
                check=True,
                capture_output=True,
            )
            scene_clips.append(clip_mp4)

        # Combine scene clips with smooth xfade transitions at exact scene_timings boundaries
        bg_mp4 = tmp_dir / "bg_motion.mp4"
        if len(scene_clips) == 1:
            shutil.copy2(scene_clips[0], bg_mp4)
        else:
            cmd = [ffmpeg_bin, "-y"]
            for c in scene_clips:
                cmd += ["-i", str(c)]
            transitions = ["fade", "wipeleft", "smoothleft", "fadeblack"]
            filter_parts = []
            prev_label = "[0:v]"
            offset = clip_durs[0] - xfade_dur
            for i in range(1, len(scene_clips)):
                out_label = f"[v{i}]" if i < len(scene_clips) - 1 else "[vout]"
                trans = transitions[(i - 1) % len(transitions)]
                filter_parts.append(f"{prev_label}[{i}:v]xfade=transition={trans}:duration={xfade_dur:.2f}:offset={max(0.1, offset):.3f}{out_label}")
                prev_label = out_label
                offset += clip_durs[i] - xfade_dur
            cmd += [
                "-filter_complex",
                ";".join(filter_parts),
                "-map",
                "[vout]",
                *h264_args,
                "-t",
                f"{total_duration:.2f}",
                str(bg_mp4),
            ]
            subprocess.run(cmd, check=True, capture_output=True)

        # Render static HUD + continuous gap-free ffconcat subtitle PNG stream (supports unlimited duration without flicker)
        show_cta = bool(plan.get("show_cta", False))
        has_cta = show_cta and bool(price_tag or cta_text)
        hud = build_base_hud(
            hook_badge, product_title, price_tag, cta_text, authentic_thumb,
            show_cta=show_cta, watermark_text=watermark_text, brand_logo_path=brand_logo_path,
        )
        hud_png = tmp_dir / "hud_base.png"
        hud.save(hud_png)

        sub_style = resolve_subtitle_style(
            str(plan.get("subtitle_style") or os.environ.get("KANTOR_SUBTITLE_STYLE", "auto")),
            style_key,
            content_type,
        )
        chunks = group_subtitle_chunks(boundaries, max_words=4)
        raw_events: list[tuple[Path, float, float]] = []
        for c_idx, ch in enumerate(chunks):
            ch_end = float(ch["end"])
            for w_idx, w_info in enumerate(ch["words"]):
                png_path = tmp_dir / f"sub_{c_idx}_{w_idx}.png"
                render_subtitle_overlay_png(ch, w_idx, hud, png_path, subtitle_style=sub_style, has_cta=has_cta)
                w_start = float(w_info["start"])
                w_end = float(ch["words"][w_idx + 1]["start"]) if w_idx + 1 < len(ch["words"]) else ch_end
                if w_end <= w_start:
                    w_end = w_start + 0.08
                raw_events.append((png_path, max(0.0, w_start), min(total_duration, w_end)))

        concat_lines = ["ffconcat version 1.0"]
        cursor = 0.0
        last_img = hud_png
        for img_path, s_t, e_t in raw_events:
            s_clamped = max(cursor, s_t)
            if s_clamped - cursor > 0.015:
                concat_lines.append(f"file '{hud_png}'")
                concat_lines.append(f"duration {s_clamped - cursor:.4f}")
                last_img = hud_png
                cursor = s_clamped
            seg_dur = max(0.034, e_t - cursor)
            concat_lines.append(f"file '{img_path}'")
            concat_lines.append(f"duration {seg_dur:.4f}")
            last_img = img_path
            cursor += seg_dur
        if total_duration - cursor > 0.015:
            concat_lines.append(f"file '{hud_png}'")
            concat_lines.append(f"duration {total_duration - cursor:.4f}")
            last_img = hud_png
        concat_lines.append(f"file '{last_img}'")

        concat_file = tmp_dir / "sub_stream.ffconcat"
        concat_file.write_text("\n".join(concat_lines) + "\n", encoding="utf-8")

        comp_cmd = [
            ffmpeg_bin,
            "-y",
            "-i",
            str(bg_mp4),
            "-f",
            "concat",
            "-safe",
            "0",
            "-i",
            str(concat_file),
            "-i",
            str(audio_m4a),
            "-filter_complex",
            "[0:v][1:v]overlay=0:0:shortest=1[vfinal]",
            "-map",
            "[vfinal]",
            "-map",
            "2:a",
            *h264_args,
            "-c:a",
            "aac",
            "-b:a",
            "160k",
            "-movflags",
            "+faststart",
            "-t",
            f"{total_duration:.2f}",
            str(output_mp4),
        ]
        subprocess.run(comp_cmd, check=True, capture_output=True)

    print(json.dumps({
        "ok": True,
        "output": str(output_mp4),
        "width": WIDTH,
        "height": HEIGHT,
        "bytes": output_mp4.stat().st_size,
        "duration_seconds": round(total_duration, 2),
        "voice": actual_voice,
        "subtitle_events": len(raw_events),
        "scene_timings": scene_timings,
    }))
    return 0


if __name__ == "__main__":
    sys.exit(main())
