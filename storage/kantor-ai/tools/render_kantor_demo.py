#!/usr/bin/env python3
"""
Kantor AI In-House Studio Demo Engine (v2) — ZERO external GitHub repo dependency.

Audio-First, True 60fps Constant-Frame-Rate (CFR) 1080x1920 renderer:
1. Synthesizes crisp Indonesian narration per scene FIRST (ElevenLabs / Edge-TTS),
   trims trailing silence, measures exact duration + word boundaries -> ZERO dead air & 100% sync.
2. Uses Playwright's measured live DOM / Flutter Semantics bounding boxes (`targetBox`)
   to compute smooth cubic-eased Zoom-In -> Focus/Click Action -> Zoom-Out curves,
   strictly clamped inside the viewport so zoom never drifts off-target.
3. Streams raw 1080x1920 RGB24 @ 60fps frames straight into FFmpeg with synced karaoke
   subtitles + compact 1-line CTA chip, completely eliminating browser WebM capture lag.
"""
from __future__ import annotations

import argparse
import asyncio
import json
import math
import os
import re
import shutil
import subprocess
import sys
import tempfile
from pathlib import Path
from typing import Any

from PIL import Image, ImageDraw, ImageFilter

TOOLS_DIR = Path(__file__).resolve().parent
if str(TOOLS_DIR) not in sys.path:
    sys.path.insert(0, str(TOOLS_DIR))

from render_ugc_video import (  # noqa: E402
    find_ffmpeg,
    find_ffprobe,
    group_subtitle_chunks,
    load_font,
    load_tts_config,
    synthesize_edge_tts,
    synthesize_elevenlabs_tts,
    words_to_proportional_boundaries,
)

W, H = 1080, 1920
FPS = 60


def ease_in_out_cubic(t: float) -> float:
    t = max(0.0, min(1.0, t))
    if t < 0.5:
        return 4.0 * t * t * t
    return 1.0 - pow(-2.0 * t + 2.0, 3) / 2.0


def clamp(v: float, lo: float, hi: float) -> float:
    return max(lo, min(hi, v))


def detect_encoder(ffmpeg_bin: str) -> list[str]:
    try:
        res = subprocess.run([ffmpeg_bin, "-hide_banner", "-encoders"], capture_output=True, text=True, timeout=6)
        if "h264_videotoolbox" in res.stdout:
            return ["-c:v", "h264_videotoolbox", "-b:v", "9M", "-profile:v", "high", "-allow_sw", "1"]
    except Exception:
        pass
    return ["-c:v", "libx264", "-preset", "veryfast", "-crf", "18"]


def probe_duration(ffprobe_bin: str, media_path: Path) -> float:
    res = subprocess.run(
        [ffprobe_bin, "-v", "error", "-show_entries", "format=duration", "-of", "default=noprint_wrappers=1:nokey=1", str(media_path)],
        capture_output=True,
        text=True,
        check=True,
    )
    return max(0.3, float((res.stdout or "0").strip() or 0.3))


def detect_leading_silence(ffmpeg_bin: str, audio_path: Path) -> float:
    try:
        res = subprocess.run(
            [ffmpeg_bin, "-i", str(audio_path), "-af", "silencedetect=noise=-42dB:d=0.08", "-f", "null", "-"],
            capture_output=True,
            text=True,
            timeout=10,
        )
        m_start = re.search(r"silence_start:\s*([0-9.]+)", res.stderr)
        m_end = re.search(r"silence_end:\s*([0-9.]+)", res.stderr)
        if m_start and m_end and float(m_start.group(1)) <= 0.05:
            return max(0.0, min(0.8, float(m_end.group(1)) - 0.05))
    except Exception:
        pass
    return 0.0


def synthesize_scene_audio(
    text: str,
    voice: str,
    ffmpeg_bin: str,
    ffprobe_bin: str,
    sc_dir: Path,
    idx: int,
) -> tuple[Path, list[dict[str, Any]], float]:
    raw_mp3 = sc_dir / "vo_raw.mp3"
    clean_text = re.sub(r"\s+", " ", text).strip()
    tts_cfg = load_tts_config()
    provider = str(tts_cfg.get("provider", "auto")).lower()
    offline_test = os.environ.get("KANTOR_OFFLINE_TEST", "") == "1"
    boundaries: list[dict[str, Any]] = []
    cue_list = [{"cue": f"S{idx}", "voiceover": clean_text}]

    if not offline_test:
        used_eleven = None
        if provider in ("auto", "elevenlabs"):
            used_eleven = synthesize_elevenlabs_tts(
                clean_text, voice, tts_cfg, raw_mp3, style_key="promo_demo", content_type="demo", scenes=cue_list
            )
        if used_eleven is not None:
            boundaries, _ = used_eleven

        if not raw_mp3.is_file() or raw_mp3.stat().st_size < 1000:
            try:
                boundaries = asyncio.run(synthesize_edge_tts(clean_text, voice, raw_mp3))
            except Exception:
                boundaries = []

    if not raw_mp3.is_file() or raw_mp3.stat().st_size < 1000:
        aiff_path = sc_dir / "say_vo.aiff"
        say_bin = shutil.which("say") or "/usr/bin/say"
        if os.path.isfile(say_bin):
            try:
                subprocess.run([say_bin, "-v", "Damayanti", "-r", "195", "-o", str(aiff_path), clean_text], check=True, capture_output=True, timeout=25)
                subprocess.run([ffmpeg_bin, "-y", "-i", str(aiff_path), "-codec:a", "libmp3lame", "-q:a", "3", str(raw_mp3)], check=True, capture_output=True, timeout=25)
            except Exception:
                pass
        if not raw_mp3.is_file() or raw_mp3.stat().st_size < 1000:
            subprocess.run(
                [ffmpeg_bin, "-y", "-f", "lavfi", "-i", "aevalsrc=0.05*sin(2*PI*220*t):d=4.0", "-codec:a", "libmp3lame", "-q:a", "4", str(raw_mp3)],
                check=True,
                capture_output=True,
            )

    raw_dur = probe_duration(ffprobe_bin, raw_mp3)
    lead_trim = detect_leading_silence(ffmpeg_bin, raw_mp3)

    # Trim dead silence at both start (exactly tracked via lead_trim) and end (via areverse), never internal words
    trimmed_wav = sc_dir / "vo_trimmed.wav"
    trim_cmd = [ffmpeg_bin, "-y", "-i", str(raw_mp3)]
    if lead_trim > 0.04:
        trim_cmd.extend(["-ss", f"{lead_trim:.3f}"])
    trim_cmd.extend([
        "-af",
        "areverse,silenceremove=start_periods=1:start_threshold=-42dB:start_duration=0.05,areverse",
        "-ar",
        "44100",
        "-ac",
        "2",
        str(trimmed_wav),
    ])
    subprocess.run(trim_cmd, check=True, capture_output=True)

    vo_dur = probe_duration(ffprobe_bin, trimmed_wav)
    if vo_dur < 1.2:
        # Fallback if aggressive trim emptied clip
        subprocess.run([ffmpeg_bin, "-y", "-i", str(raw_mp3), "-ar", "44100", "-ac", "2", str(trimmed_wav)], check=True, capture_output=True)
        lead_trim = 0.0
        vo_dur = raw_dur

    if not boundaries:
        boundaries = words_to_proportional_boundaries(clean_text, vo_dur, 0.0)
    else:
        shifted: list[dict[str, Any]] = []
        for b in boundaries:
            st = max(0.0, float(b["start"]) - lead_trim)
            en = max(st + 0.04, min(vo_dur, float(b["end"]) - lead_trim))
            if st < vo_dur:
                shifted.append({"text": str(b["text"]), "start": st, "end": en})
        boundaries = shifted or words_to_proportional_boundaries(clean_text, vo_dur, 0.0)

    # Keep a subtle 0.24s breathing tail so 0.20s crossfade between scenes never clips speech
    seg_dur = round(vo_dur + 0.24, 3)

    return trimmed_wav, vo_dur, boundaries, seg_dur


def mix_scene_audio_with_sfx(
    ffmpeg_bin: str,
    trimmed_wav: Path,
    sc_dir: Path,
    seg_dur: float,
    action_ratio: float,
) -> Path:
    """Master speech + subtle ambient bed + exact-millisecond click SFX & soft zoom chime."""
    mixed_m4a = sc_dir / "seg_audio.m4a"
    click_ms = max(120, int(round(action_ratio * seg_dur * 1000.0)))
    zoom_ms = max(40, int(round(0.11 * seg_dur * 1000.0)))

    # Crisp tactile click SFX (short 24ms decaying woody/glass transient) + soft zoom air pulse (110ms)
    click_expr = "aevalsrc=(0.70*sin(2*PI*1450*t)+0.45*sin(2*PI*2900*t))*exp(-135*t):s=44100:d=0.035"
    whoosh_expr = "aevalsrc=(0.14*sin(2*PI*360*t)+0.10*sin(2*PI*540*t))*sin(PI*min(1\\,t/0.12))*exp(-14*t):s=44100:d=0.14"

    vo_master = (
        "highpass=f=85,"
        "equalizer=f=240:width_type=h:width=160:g=2.2,"
        "equalizer=f=3200:width_type=h:width=800:g=1.6,"
        "equalizer=f=6500:width_type=h:width=1200:g=-1.5,"
        "acompressor=threshold=-17dB:ratio=2.8:attack=6:release=110:makeup=2.2,"
        "loudnorm=I=-14.5:TP=-1.2:LRA=7,"
        f"apad=whole_dur={seg_dur:.3f}"
    )
    subprocess.run(
        [
            ffmpeg_bin,
            "-y",
            "-i",
            str(trimmed_wav),
            "-f",
            "lavfi",
            "-i",
            f"aevalsrc=0.018*sin(2*PI*261.63*t)+0.014*sin(2*PI*329.63*t):s=44100:d={seg_dur:.3f}",
            "-f",
            "lavfi",
            "-i",
            click_expr,
            "-f",
            "lavfi",
            "-i",
            whoosh_expr,
            "-filter_complex",
            (
                f"[0:a]{vo_master}[vo];"
                f"[1:a]lowpass=f=700,volume=0.07[pad];"
                f"[2:a]aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo,adelay={click_ms}|{click_ms},volume=0.55[clk];"
                f"[3:a]aformat=sample_fmts=fltp:sample_rates=44100:channel_layouts=stereo,adelay={zoom_ms}|{zoom_ms},volume=0.28[wh];"
                f"[vo][pad][clk][wh]amix=inputs=4:duration=first:dropout_transition=1:normalize=0,alimiter=limit=0.95[out]"
            ),
            "-map",
            "[out]",
            "-c:a",
            "aac",
            "-b:a",
            "160k",
            "-ar",
            "44100",
            "-ac",
            "2",
            "-t",
            f"{seg_dur:.3f}",
            str(mixed_m4a),
        ],
        check=True,
        capture_output=True,
    )
    return mixed_m4a


def viewport_geometry(kind: str) -> tuple[int, int, int, int, int, int]:
    """Return (vx, vy, vw, vh, header_top, radius) inside 1080x1920 frame."""
    if kind == "mobile":
        return 190, 225, 700, 1430, 0, 36
    return 14, 590, 1052, 592, 46, 22


def build_studio_base(badge: str, hook: str, cta: str, kind: str, watermark: str = "") -> Image.Image:
    base = Image.new("RGB", (W, H), (9, 14, 26))
    draw = ImageDraw.Draw(base)

    # Subtle vertical ambient gradient matching Studio aesthetic
    for y in range(0, H, 4):
        t = y / H
        r = int(9 + 10 * math.sin(t * math.pi))
        g = int(14 + 14 * math.sin(t * math.pi))
        b = int(26 + 22 * (1.0 - abs(t - 0.5)))
        draw.rectangle([0, y, W, min(H, y + 4)], fill=(r, g, b))

    f_badge = load_font(22, heavy=True)
    f_hook = load_font(36 if kind == "mobile" else 44, heavy=True)
    f_cta = load_font(26, heavy=True)
    f_wm = load_font(20, heavy=False)

    # Top centered live badge
    bb = draw.textbbox((0, 0), badge, font=f_badge)
    bw = (bb[2] - bb[0]) + 60
    bx0 = (W - bw) // 2
    draw.rounded_rectangle([bx0, 42, bx0 + bw, 88], radius=23, fill=(15, 23, 42), outline=(56, 189, 248), width=2)
    draw.text((W // 2, 65), badge, font=f_badge, fill=(250, 204, 21), anchor="mm")

    # Crisp 1-2 line Hook
    hook_words = hook.split()
    lines: list[str] = []
    cur = ""
    max_w = W - 120
    for w in hook_words:
        test = f"{cur} {w}".strip()
        tb = draw.textbbox((0, 0), test, font=f_hook)
        if tb[2] - tb[0] <= max_w or not cur:
            cur = test
        else:
            lines.append(cur)
            cur = w
    if cur:
        lines.append(cur)
    lines = lines[:2]
    hy = 136 if kind == "mobile" else (210 if len(lines) == 1 else 188)
    step_y = 44 if kind == "mobile" else 54
    for idx, line in enumerate(lines):
        draw.text((W // 2, hy + idx * step_y), line, font=f_hook, fill=(248, 250, 252), anchor="mm")

    vx, vy, vw, vh, header_h, radius = viewport_geometry(kind)
    if header_h > 0:
        bar_y0 = vy - header_h
        draw.rounded_rectangle([vx - 2, bar_y0 - 2, vx + vw + 2, vy + vh + 2], radius=radius, fill=(17, 24, 39), outline=(59, 130, 246), width=3)
        draw.ellipse([vx + 22, bar_y0 + 16, vx + 34, bar_y0 + 28], fill=(239, 68, 68))
        draw.ellipse([vx + 44, bar_y0 + 16, vx + 56, bar_y0 + 28], fill=(250, 204, 21))
        draw.ellipse([vx + 66, bar_y0 + 16, vx + 78, bar_y0 + 28], fill=(34, 197, 94))
        if watermark.strip():
            draw.text((vx + vw - 22, bar_y0 + 22), watermark.strip()[:30], font=f_wm, fill=(148, 163, 184), anchor="rm")
    else:
        draw.rounded_rectangle([vx - 5, vy - 5, vx + vw + 5, vy + vh + 5], radius=radius + 4, fill=(15, 23, 42), outline=(56, 189, 248), width=3)

    # Compact 1-line glass CTA chip at bottom safe zone
    compact_cta = (
        re.sub(r"\s*\/\s*WhatsApp!?", " • WhatsApp", cta, flags=re.IGNORECASE)
        .replace("Mau dibuatkan sistem seperti ini?", "Butuh sistem seperti ini?")
        .replace("Mau dibuatkan aplikasi mobile seperti ini?", "Butuh app seperti ini?")
        .strip()[:48]
    )
    cb = draw.textbbox((0, 0), compact_cta, font=f_cta)
    cw = min(940, (cb[2] - cb[0]) + 72)
    cx0 = (W - cw) // 2
    cy0 = 1806 if kind == "mobile" else 1778
    draw.rounded_rectangle([cx0, cy0, cx0 + cw, cy0 + 58], radius=29, fill=(15, 23, 42), outline=(245, 158, 11), width=2)
    draw.text((W // 2, cy0 + 29), compact_cta, font=f_cta, fill=(253, 224, 71), anchor="mm")

    return base


def build_cursor_rgba() -> Image.Image:
    cur = Image.new("RGBA", (44, 44), (0, 0, 0, 0))
    d = ImageDraw.Draw(cur)
    poly = [(4, 4), (4, 34), (12, 26), (19, 39), (24, 36), (17, 23), (28, 23)]
    d.polygon(poly, fill=(255, 255, 255, 250), outline=(15, 23, 42, 255))
    return cur


def render_scene_subtitle_card(chunk: dict[str, Any], active_word_idx: int, kind: str) -> Image.Image:
    banner = Image.new("RGBA", (W, 130), (0, 0, 0, 0))
    draw = ImageDraw.Draw(banner)
    font = load_font(31 if kind == "web" else 28, heavy=True)
    words = [w["text"] for w in chunk["words"]]
    gap = 10
    widths = [draw.textbbox((0, 0), w, font=font)[2] - draw.textbbox((0, 0), w, font=font)[0] for w in words]
    total_w = sum(widths) + gap * max(0, len(words) - 1)
    if total_w > W - 110:
        font = load_font(25, heavy=True)
        widths = [draw.textbbox((0, 0), w, font=font)[2] - draw.textbbox((0, 0), w, font=font)[0] for w in words]
        gap = 8
        total_w = sum(widths) + gap * max(0, len(words) - 1)

    pad_x, pad_y = 24, 16
    box_x0 = max(28, (W - total_w) // 2 - pad_x)
    box_x1 = min(W - 28, (W + total_w) // 2 + pad_x)
    cy = 65
    draw.rounded_rectangle([box_x0, cy - pad_y - 16, box_x1, cy + pad_y + 16], radius=18, fill=(10, 15, 28, 220), outline=(56, 189, 248, 175), width=2)

    cur_x = (W - total_w) // 2
    for wi, wtxt in enumerate(words):
        col = (250, 204, 21, 255) if wi == active_word_idx else (248, 250, 252, 250)
        draw.text((cur_x, cy), wtxt, font=font, fill=col, anchor="lm")
        cur_x += widths[wi] + gap
    return banner


def render_scene_mp4(
    scene: dict[str, Any],
    idx: int,
    voice: str,
    hook: str,
    cta: str,
    watermark: str,
    ffmpeg_bin: str,
    ffprobe_bin: str,
    v_enc: list[str],
    work_dir: Path,
) -> tuple[Path, float, str]:
    sc_dir = work_dir / f"scene_{idx:02d}"
    sc_dir.mkdir(parents=True, exist_ok=True)
    kind = str(scene.get("kind") or "web")
    badge = str(scene.get("badge") or ("MOBILE APP • LIVE DEMO" if kind == "mobile" else "WEB & ADMIN • LIVE DEMO"))
    narration = str(scene.get("narration") or "").strip()

    action_ratio = clamp(float(scene.get("actionAtRatio") or 0.38), 0.25, 0.65)
    trimmed_wav, _, boundaries, seg_dur = synthesize_scene_audio(narration, voice, ffmpeg_bin, ffprobe_bin, sc_dir, idx)
    seg_audio = mix_scene_audio_with_sfx(ffmpeg_bin, trimmed_wav, sc_dir, seg_dur, action_ratio)
    seg_frames = max(int(round(seg_dur * FPS)), 60)

    # Load all captured PNG frames for this scene at native resolution
    frame_paths = [Path(f) for f in (scene.get("frames") or []) if Path(f).is_file()]
    if not frame_paths:
        raise RuntimeError(f"Scene {idx} tidak memiliki file gambar hasil capture.")
    src_images: list[Image.Image] = [Image.open(fp).convert("RGB") for fp in frame_paths]
    src_w, src_h = src_images[0].size

    # Pre-render static studio base & rounded mask & cursor
    base_rgb = build_studio_base(badge, hook, cta, kind, watermark)
    vx, vy, vw, vh, _, radius = viewport_geometry(kind)
    vp_mask = Image.new("L", (vw, vh), 255)
    if kind == "mobile":
        vp_mask = Image.new("L", (vw, vh), 0)
        ImageDraw.Draw(vp_mask).rounded_rectangle([0, 0, vw - 1, vh - 1], radius=radius, fill=255)

    cursor_rgba = build_cursor_rgba()

    # Pre-render subtitle word highlight cards cleanly positioned in safe area
    sub_y = 1350 if kind == "web" else 1668
    chunks = group_subtitle_chunks(boundaries, max_words=4)
    sub_timeline: list[tuple[float, float, Image.Image]] = []
    for ch in chunks:
        for wi, wd in enumerate(ch["words"]):
            st = float(wd["start"])
            en = float(ch["words"][wi + 1]["start"]) if wi + 1 < len(ch["words"]) else float(ch["end"])
            if en > st:
                sub_timeline.append((st, min(seg_dur, en), render_scene_subtitle_card(ch, wi, kind)))

    # Map measured targetBox to normalized [0..1] center in src_images
    tb = scene.get("targetBox") or {}
    stage_w = max(1.0, float(tb.get("stageW") or src_w))
    stage_h = max(1.0, float(tb.get("stageH") or src_h))
    cx_norm = 0.5 if kind == "mobile" else clamp((float(tb.get("x") or stage_w * 0.5) + float(tb.get("w") or 0.0) * 0.5) / stage_w, 0.14, 0.86)
    cy_norm = clamp((float(tb.get("y") or stage_h * 0.45) + float(tb.get("h") or 0.0) * 0.5) / stage_h, 0.12, 0.86)
    target_zoom = float(scene.get("zoomFactor") or (1.56 if kind == "web" else 1.16))

    out_mp4 = sc_dir / f"scene_{idx:02d}.mp4"
    ff_cmd = [
        ffmpeg_bin,
        "-y",
        "-hide_banner",
        "-loglevel",
        "error",
        "-f",
        "rawvideo",
        "-pix_fmt",
        "rgb24",
        "-s",
        f"{W}x{H}",
        "-r",
        str(FPS),
        "-i",
        "-",
        "-i",
        str(seg_audio),
        "-map",
        "0:v",
        "-map",
        "1:a",
        *v_enc,
        "-pix_fmt",
        "yuv420p",
        "-r",
        str(FPS),
        "-c:a",
        "aac",
        "-b:a",
        "160k",
        "-shortest",
        "-t",
        f"{seg_dur:.3f}",
        str(out_mp4),
    ]
    proc = subprocess.Popen(ff_cmd, stdin=subprocess.PIPE, stderr=subprocess.PIPE)
    assert proc.stdin is not None

    sub_ptr = 0
    num_srcs = len(src_images)

    try:
        for fi in range(seg_frames):
            t_sec = fi / FPS
            p = fi / max(1, seg_frames - 1)

            # 1) Smooth Zoom In (0.10 -> 0.32), Focused Hold (0.32 -> 0.72), Smooth Zoom Out (0.72 -> 0.92)
            if p < 0.10:
                z_prog = 0.0
            elif p < 0.32:
                z_prog = ease_in_out_cubic((p - 0.10) / 0.22)
            elif p < 0.72:
                z_prog = 1.0
            elif p < 0.92:
                z_prog = 1.0 - ease_in_out_cubic((p - 0.72) / 0.20)
            else:
                z_prog = 0.0

            cur_zoom = 1.0 + (target_zoom - 1.0) * z_prog
            crop_w = src_w / cur_zoom
            crop_h = src_h / cur_zoom

            # Center smoothly blends from overview midpoint to measured DOM target box
            blend_cx = 0.5 + (cx_norm - 0.5) * z_prog
            blend_cy = 0.5 + (cy_norm - 0.5) * z_prog
            x0 = clamp(blend_cx * src_w - crop_w * 0.5, 0.0, src_w - crop_w)
            y0 = clamp(blend_cy * src_h - crop_h * 0.5, 0.0, src_h - crop_h)

            # 2) Smooth cross-dissolve between UI states synchronized strictly to actionAtRatio
            if num_srcs == 1 or p < action_ratio:
                src_img = src_images[0]
            else:
                after_span = max(0.05, 0.74 - action_ratio)
                pos = ((p - action_ratio) / after_span) * (num_srcs - 1)
                idx_a = min(num_srcs - 1, 1 + int(pos))
                idx_prev = idx_a - 1
                frac = pos - int(pos)
                if frac < 0.22 and idx_prev >= 0:
                    src_img = Image.blend(src_images[idx_prev], src_images[idx_a], frac / 0.22)
                else:
                    src_img = src_images[idx_a]

            cropped = src_img.crop((int(round(x0)), int(round(y0)), int(round(x0 + crop_w)), int(round(y0 + crop_h))))
            vp_img = cropped.resize((vw, vh), Image.Resampling.LANCZOS)

            canvas = base_rgb.copy()
            canvas.paste(vp_img, (vx, vy), vp_mask if kind == "mobile" else None)

            # 3) Animated pointer cursor & click ripple strictly inside viewport
            if 0.03 <= p <= 0.86:
                move_t = ease_in_out_cubic(clamp((p - 0.03) / 0.30, 0.0, 1.0))
                rest_sx, rest_sy = src_w * 0.78, src_h * 0.82
                cur_sx = rest_sx + (cx_norm * src_w - rest_sx) * move_t
                cur_sy = rest_sy + (cy_norm * src_h - rest_sy) * move_t
                vp_px = int(vx + ((cur_sx - x0) / crop_w) * vw)
                vp_py = int(vy + ((cur_sy - y0) / crop_h) * vh)
                if vx <= vp_px <= vx + vw - 24 and vy <= vp_py <= vy + vh - 24:
                    # Subtle click ripple at exact moment of action
                    if action_ratio - 0.04 <= p <= action_ratio + 0.08:
                        rp = (p - (action_ratio - 0.04)) / 0.12
                        rad = int(10 + rp * 26)
                        ring_col = (56, 189, 248) if kind == "mobile" else (249, 115, 22)
                        ImageDraw.Draw(canvas).ellipse([vp_px - rad, vp_py - rad, vp_px + rad, vp_py + rad], outline=ring_col, width=3)
                    canvas.paste(cursor_rgba, (vp_px - 4, vp_py - 4), cursor_rgba)

            # 4) Synced karaoke subtitle overlay
            while sub_ptr < len(sub_timeline) and t_sec > sub_timeline[sub_ptr][1]:
                sub_ptr += 1
            if sub_ptr < len(sub_timeline) and sub_timeline[sub_ptr][0] <= t_sec <= sub_timeline[sub_ptr][1]:
                sub_card = sub_timeline[sub_ptr][2]
                canvas.paste(sub_card, (0, sub_y), sub_card)

            proc.stdin.write(canvas.tobytes())

        proc.stdin.close()
        stderr_out = (proc.stderr.read() or b"").decode("utf-8", errors="ignore") if proc.stderr else ""
        rc = proc.wait()
        if rc != 0:
            raise RuntimeError(f"FFmpeg encode failed (scene {idx}, rc={rc}): {stderr_out[-400:]}")
    finally:
        for im in src_images:
            im.close()

    return out_mp4, seg_dur, narration


def main() -> int:
    parser = argparse.ArgumentParser(description="Kantor AI Studio Demo Engine v2 (Audio-First 60fps)")
    parser.add_argument("--manifest", required=True, help="Path to demo-manifest.json")
    parser.add_argument("--out", required=True, help="Output MP4 path (demo-reel-9x16.mp4)")
    args = parser.parse_args()

    manifest_path = Path(args.manifest).resolve()
    manifest = json.loads(manifest_path.read_text(encoding="utf-8"))
    scenes = manifest.get("scenes") or []
    if not scenes:
        raise RuntimeError("Tidak ada scene di demo-manifest.json")

    ffmpeg_bin = find_ffmpeg()
    ffprobe_bin = find_ffprobe()
    out_mp4 = Path(args.out).resolve()
    out_mp4.parent.mkdir(parents=True, exist_ok=True)
    poster_png = out_mp4.parent / "demo-poster.png"
    v_enc = detect_encoder(ffmpeg_bin)

    voice = str(manifest.get("voice") or "id-ID-ArdiNeural")
    hook = str(manifest.get("hook") or "Sistem Siap Pakai Bisnis!")
    cta = str(manifest.get("cta") or "Mau dibuatkan sistem seperti ini? DM / WhatsApp!")
    watermark = str(manifest.get("watermark") or "")

    with tempfile.TemporaryDirectory(prefix="kantor-demo-v2-") as tmp:
        work_dir = Path(tmp)
        seg_mp4s: list[tuple[Path, float]] = []
        narrations: list[str] = []

        for idx, sc in enumerate(scenes):
            seg_mp4, seg_dur, nar = render_scene_mp4(
                scene=sc,
                idx=idx,
                voice=voice,
                hook=hook,
                cta=cta,
                watermark=watermark,
                ffmpeg_bin=ffmpeg_bin,
                ffprobe_bin=ffprobe_bin,
                v_enc=v_enc,
                work_dir=work_dir,
            )
            seg_mp4s.append((seg_mp4, seg_dur))
            narrations.append(nar)

        if len(seg_mp4s) == 1:
            subprocess.run([ffmpeg_bin, "-y", "-hide_banner", "-loglevel", "error", "-i", str(seg_mp4s[0][0]), "-c", "copy", "-movflags", "+faststart", str(out_mp4)], check=True)
        else:
            # Smooth crossfade transitions (0.20s xfade + aligned audio crossfade) so scenes flow seamlessly
            fade_d = 0.20
            cmd = [ffmpeg_bin, "-y", "-hide_banner", "-loglevel", "error"]
            for p_mp4, _ in seg_mp4s:
                cmd.extend(["-i", str(p_mp4)])

            v_filters: list[str] = []
            a_filters: list[str] = []
            cur_v = "[0:v]"
            cur_a = "[0:a]"
            cum_dur = seg_mp4s[0][1]

            for k in range(1, len(seg_mp4s)):
                offset = max(0.1, cum_dur - fade_d)
                nxt_v = f"[vx{k}]"
                nxt_a = f"[ax{k}]"
                trans = "smoothleft" if k % 2 == 1 else "fade"
                v_filters.append(f"{cur_v}[{k}:v]xfade=transition={trans}:duration={fade_d:.2f}:offset={offset:.3f}{nxt_v}")
                a_filters.append(f"{cur_a}[{k}:a]acrossfade=d={fade_d:.2f}:c1=tri:c2=tri{nxt_a}")
                cur_v = nxt_v
                cur_a = nxt_a
                cum_dur = offset + seg_mp4s[k][1]

            cmd.extend([
                "-filter_complex",
                ";".join(v_filters + a_filters),
                "-map",
                cur_v,
                "-map",
                cur_a,
                *v_enc,
                "-pix_fmt",
                "yuv420p",
                "-r",
                str(FPS),
                "-c:a",
                "aac",
                "-b:a",
                "160k",
                "-movflags",
                "+faststart",
                str(out_mp4),
            ])
            subprocess.run(cmd, check=True)

        subprocess.run(
            [ffmpeg_bin, "-y", "-hide_banner", "-loglevel", "error", "-ss", "1.2", "-i", str(out_mp4), "-vframes", "1", str(poster_png)],
            check=True,
        )

        final_dur = round(probe_duration(ffprobe_bin, out_mp4), 2)
        result = {
            "ok": True,
            "engine": "kantor-ai/demo-engine",
            "mode": str(manifest.get("mode") or "combo"),
            "hook_text": hook,
            "cta_text": cta,
            "scenes_count": len(seg_mp4s),
            "duration_sec": final_dur,
            "fps": "60/1",
            "has_audio": True,
            "narration": " • ".join(narrations),
        }
        print(json.dumps(result, ensure_ascii=False, indent=2))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
