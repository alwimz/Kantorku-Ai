#!/usr/bin/env python3
"""
Auto-Thumbnail Generator for Kantorku AI Floor 2 Videos (100% Local, Zero API Quota).
Generates a high-CTR, context-aware 9:16 (1080x1920) thumbnail at `public/videos/thumbnail.jpg`
using the cleanest/richest scene frame + bold typographic hook + smart keyword highlight.
"""
import argparse
import hashlib
import json
import math
import re
import subprocess
from pathlib import Path
from typing import List, Optional, Tuple

from PIL import Image, ImageDraw, ImageEnhance, ImageFilter, ImageFont, ImageStat

FONT_CANDIDATES_BOLD = [
    "/System/Library/Fonts/Supplemental/Arial Black.ttf",
    "/System/Library/Fonts/Supplemental/Impact.ttf",
    "/System/Library/Fonts/Supplemental/Arial Bold.ttf",
    "/System/Library/Fonts/HelveticaNeue.ttc",
    "/Library/Fonts/Arial Bold.ttf",
    "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
    "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf",
]

FONT_CANDIDATES_SEMI = [
    "/System/Library/Fonts/Supplemental/Arial Bold.ttf",
    "/System/Library/Fonts/HelveticaNeue.ttc",
    "/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf",
    "/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf",
]

STOPWORDS = {
    "kenapa", "mengapa", "bagaimana", "tahukah", "kamu", "yang", "dan", "atau",
    "dari", "untuk", "dengan", "pada", "dalam", "bisa", "jadi", "cuma", "hanya",
    "lebih", "padahal", "karena", "saat", "ketika", "ini", "itu", "oleh", "sejak",
    "akan", "tetap", "bukan", "tanpa", "agar", "biar", "nggak", "tidak", "tapi",
    "sih", "aja", "kok", "pun", "para", "satu", "dua",
}


def load_font(size: int, bold: bool = True) -> ImageFont.FreeTypeFont:
    candidates = FONT_CANDIDATES_BOLD if bold else FONT_CANDIDATES_SEMI
    for path in candidates:
        p = Path(path)
        if p.is_file():
            try:
                return ImageFont.truetype(str(p), size=size)
            except Exception:
                continue
    return ImageFont.load_default()


def score_frame(img_path: Path) -> float:
    try:
        with Image.open(img_path) as im:
            rgb = im.convert("RGB").resize((270, 480))
            # Focus on center 65% where the main map/subject lives
            crop = rgb.crop((20, 90, 250, 380))
            edges = crop.convert("L").filter(ImageFilter.FIND_EDGES)
            edge_mean = ImageStat.Stat(edges).mean[0]
            sat_std = sum(ImageStat.Stat(crop).stddev) / 3.0
            # Penalize very dark/blank frames
            luma = ImageStat.Stat(crop.convert("L")).mean[0]
            luma_bonus = 1.0 if 35 <= luma <= 235 else 0.45
            return (edge_mean * 1.4 + sat_std * 0.8) * luma_bonus
    except Exception:
        return -1.0


def pick_best_frame(ws: Path, is_duel: bool = False, is_map: bool = False) -> Optional[Path]:
    qc_dir = ws / "docs" / "qc-frames"
    # Prefer clean subtitle-free scene-preview frames first!
    previews = sorted(
        qc_dir.glob("scene-preview-*.jpg"),
        key=lambda p: int(re.search(r"(\d+)", p.stem).group(1)) if re.search(r"(\d+)", p.stem) else 0,
    )
    frames = sorted(
        qc_dir.glob("frame-*.jpg"),
        key=lambda p: int(re.search(r"(\d+)", p.stem).group(1)) if re.search(r"(\d+)", p.stem) else 0,
    )
    pool = previews if previews else frames
    if not pool:
        return None
    # For 2d_duel_diorama (100 vs 100), prefer the LAST split-screen finale frame (maximum success-vs-chaos contrast!)
    if is_duel:
        if previews:
            return previews[-1]
        for pref_name in ("frame-1.jpg",):
            cand = qc_dir / pref_name
            if cand.is_file():
                return cand
    # For 2d_peta, pick the cleanest hero map among opening scenes (1-4), preferring frames WITHOUT bright UI callout cards in the header zone!
    if is_map and len(pool) >= 2:
        hero_cands = []
        for i, p in enumerate(pool[:4]):
            s = score_frame(p)
            if s < 2.2:
                continue
            try:
                with Image.open(p) as im_chk:
                    top_ui = band_ui_box_ratio(im_chk, int(im_chk.height * 0.09), int(im_chk.height * 0.27))
                    bot_ui = band_ui_box_ratio(im_chk, int(im_chk.height * 0.65), int(im_chk.height * 0.85))
                    sea_ratio = band_atlas_sea_ratio(im_chk)
            except Exception:
                top_ui, bot_ui, sea_ratio = 0.0, 0.0, 0.0
            # Heavily reward frames with clean atlas ocean + island + radar/bubble framing over interior boxes
            ui_penalty = 1.0 - min(0.65, max(0.0, top_ui - 0.08) * 3.0) - min(0.30, max(0.0, bot_ui - 0.14) * 1.5)
            sea_bonus = 1.35 if sea_ratio >= 0.22 else (1.10 if sea_ratio >= 0.10 else 0.72)
            order_bonus = 1.25 if i == 0 else (1.10 if i == 1 else 0.96)
            hero_cands.append((s * ui_penalty * sea_bonus * order_bonus, i, p))
        if hero_cands:
            hero_cands.sort(key=lambda x: x[0], reverse=True)
            return hero_cands[0][2]

    scored: List[Tuple[float, Path]] = []
    for idx, p in enumerate(pool):
        s = score_frame(p)
        if idx < 4:
            s *= 1.08
        scored.append((s, p))
    scored.sort(key=lambda x: x[0], reverse=True)
    return scored[0][1] if scored else pool[0]


DANGLING_TAIL_WORDS = {
    "sampai", "hingga", "di", "ke", "dari", "yang", "dengan", "untuk", "oleh",
    "pada", "dalam", "karena", "dan", "atau", "saat", "ketika", "kalau", "bila",
    "tapi", "namun", "biar", "agar", "serta", "seperti", "hingga",
}


def band_atlas_sea_ratio(im: Image.Image) -> float:
    """Measure soft slate-blue atlas ocean coverage so opening map+island+bubble heroes always win over interior floorplans."""
    try:
        rgb = im.convert("RGB").resize((180, 320))
        pixels = list(rgb.getdata())
        sea = sum(1 for (r, g, b) in pixels if b > r + 14 and b >= 165 and g >= 150)
        return sea / max(1, len(pixels))
    except Exception:
        return 0.0


def band_ui_box_ratio(im: Image.Image, y0: int, y1: int) -> float:
    """Detect flat bright UI callout cards in a horizontal strip so thumbnails avoid ugly card-on-card collisions."""
    try:
        rgb = im.convert("RGB").crop((40, max(0, y0), im.width - 40, min(im.height, y1))).resize((250, 90))
        pixels = list(rgb.getdata())
        bright_flat = sum(1 for (r, g, b) in pixels if r >= 232 and g >= 228 and b >= 215)
        return bright_flat / max(1, len(pixels))
    except Exception:
        return 0.0


def band_busyness(im: Image.Image, y0: int, y1: int) -> float:
    """Measure edge energy in a horizontal strip so headline card avoids busy focal illustrations."""
    try:
        crop = im.convert("L").crop((60, max(0, y0), im.width - 60, min(im.height, y1)))
        edges = crop.filter(ImageFilter.FIND_EDGES)
        return float(ImageStat.Stat(edges).mean[0])
    except Exception:
        return 0.0


def resolve_kicker_and_accent(plan: dict) -> Tuple[str, Tuple[int, int, int]]:
    style = str(plan.get("style_key") or plan.get("style") or "").lower()
    niche = str(plan.get("niche") or "").lower()
    if style == "2d_duel_diorama" or "duel" in style:
        return ("DUEL 100 VS 100", (234, 88, 12))  # Vibrant Punchy Orange
    if style == "2d_peta" or "peta" in style:
        return ("FAKTA PETA", (220, 38, 38))  # Editorial Crimson
    if "sport" in style or "olahraga" in niche:
        return ("BEDAH SPORT", (16, 185, 129))  # Emerald
    if "anatomi" in style or "kesehatan" in niche:
        return ("FAKTA TUBUH", (14, 165, 233))  # Sky
    if "rumah" in style or "masalah_rumah" in niche:
        return ("TIPS RUMAH", (245, 158, 11))  # Amber
    if "horor" in niche or style in ("2d_jelaga", "2d_merinding", "2d_lilin"):
        return ("MISTERI", (185, 28, 28))
    if "sejarah" in niche or "politik" in niche:
        return ("SEJARAH", (217, 119, 6))
    return ("CERITA & FAKTA", (16, 185, 129))


def build_hook_headline(plan: dict, max_chars: int = 68) -> str:
    # Prefer an explicit short editorial `thumbnail_title` crafted for clean CTR thumbnails
    raw = str(plan.get("thumbnail_title") or plan.get("content_title") or "").strip()
    if not raw:
        scenes = plan.get("scenes") or []
        if scenes and isinstance(scenes[0], dict):
            raw = str(scenes[0].get("title") or "").strip()
    raw = re.sub(r"\s+", " ", raw).strip(" \"'“”")
    # Strip redundant channel prefix like "GARIS PETA:" from thumbnail headline
    raw = re.sub(r"^(?:garis\s+peta|fakta\s+peta)\s*[:\-–—]\s*", "", raw, flags=re.IGNORECASE).strip()
    if len(raw) > max_chars:
        # Prefer splitting at a natural clause boundary instead of amputating mid-phrase
        clauses = [c.strip(" ,;:-–—") for c in re.split(r"[,:;—–]+", raw) if len(c.strip()) >= 14]
        chosen = None
        for idx in range(len(clauses), 0, -1):
            joined = ", ".join(clauses[:idx])
            if len(joined) <= max_chars:
                chosen = joined
                break
        if chosen:
            raw = chosen
        else:
            words = raw.split()
            out = []
            for w in words:
                if len(" ".join(out + [w])) > max_chars:
                    break
                out.append(w)
            while len(out) > 2 and re.sub(r"[^A-Za-z]", "", out[-1]).lower() in DANGLING_TAIL_WORDS:
                out.pop()
            raw = " ".join(out).rstrip(",;:")
    return raw.upper() if raw else "FAKTA MENARIK DI BALIK PETA"


def pick_highlight_indices(words: List[str]) -> set:
    highlighted = set()
    # 1. Always highlight numbers/units (e.g. 193, KM, 2.019, 1824, 4X)
    for i, w in enumerate(words):
        clean = re.sub(r"[^A-Za-z0-9]", "", w)
        if re.search(r"\d", clean):
            highlighted.add(i)
            if i + 1 < len(words) and re.sub(r"[^A-Za-z]", "", words[i + 1]).lower() in ("km", "tahun", "hari", "kali", "negara", "pulau", "persen"):
                highlighted.add(i + 1)
    # 2. If fewer than 2 words highlighted, pick 2 strongest content words (longest non-stopwords)
    if len(highlighted) < 2:
        ranked = [
            (len(re.sub(r"[^A-Za-z]", "", w)), i)
            for i, w in enumerate(words)
            if re.sub(r"[^A-Za-z]", "", w).lower() not in STOPWORDS and len(re.sub(r"[^A-Za-z]", "", w)) >= 4
        ]
        ranked.sort(reverse=True)
        for _, idx in ranked[:2]:
            highlighted.add(idx)
    return highlighted


def wrap_words(draw: ImageDraw.ImageDraw, words: List[str], font: ImageFont.FreeTypeFont, max_w: int) -> List[List[int]]:
    lines: List[List[int]] = []
    cur: List[int] = []
    for i, w in enumerate(words):
        cand = " ".join(words[j] for j in (cur + [i]))
        bbox = draw.textbbox((0, 0), cand, font=font, stroke_width=8)
        if cur and (bbox[2] - bbox[0]) > max_w:
            lines.append(cur)
            cur = [i]
        else:
            cur.append(i)
    if cur:
        lines.append(cur)
    return lines[:4]


def generate_thumbnail(ws: Path, output_path: Path) -> Optional[Path]:
    plan_path = ws / "docs" / "UGC_VIDEO_PLAN.json"
    plan = json.loads(plan_path.read_text(encoding="utf-8")) if plan_path.is_file() else {}
    style_key = str(plan.get("style_key") or plan.get("style") or "").lower()
    is_duel = style_key == "2d_duel_diorama" or "duel" in style_key
    is_map = style_key == "2d_peta" or "peta" in style_key
    src_frame = pick_best_frame(ws, is_duel=is_duel, is_map=is_map)
    if not src_frame or not src_frame.is_file():
        return None

    W, H = 1080, 1920
    with Image.open(src_frame) as base_im:
        im = base_im.convert("RGB")
        # Scale & center-crop to 1080x1920
        scale = max(W / im.width, H / im.height)
        nw, nh = int(round(im.width * scale)), int(round(im.height * scale))
        im = im.resize((nw, nh), Image.Resampling.LANCZOS)
        left = (nw - W) // 2
        top = (nh - H) // 2
        im = im.crop((left, top, left + W, top + H))

    # Subtle editorial punch so it pops in tiny mobile feeds
    im = ImageEnhance.Contrast(im).enhance(1.07)
    im = ImageEnhance.Color(im).enhance(1.12)
    im = ImageEnhance.Sharpness(im).enhance(1.15)
    im = im.convert("RGBA")

    # Dedicated clean "100 vs 100" thumbnail layout (matches viral split-screen reference: giant top "100 vs 100", zero bottom clutter!)
    if is_duel:
        scrim = Image.new("RGBA", (W, H), (0, 0, 0, 0))
        sdraw = ImageDraw.Draw(scrim)
        top_h = 340
        for y in range(top_h):
            a = int(110 * ((1.0 - y / top_h) ** 1.5))
            sdraw.line([(0, y), (W, y)], fill=(9, 15, 28, a))
        im = Image.alpha_composite(im, scrim)
        draw = ImageDraw.Draw(im)

        vs_font = load_font(156, bold=True)
        vs_mid_font = load_font(104, bold=True)
        top_y = 205
        b1 = draw.textbbox((0, 0), "100", font=vs_font, stroke_width=16)
        b2 = draw.textbbox((0, 0), "vs", font=vs_mid_font, stroke_width=14)
        w1, w2 = b1[2] - b1[0], b2[2] - b2[0]
        gap = 28
        tot_w = w1 + gap + w2 + gap + w1
        sx = (W - tot_w) // 2

        # Left "100" — Bright Yellow with heavy dark outline
        draw.text((sx + w1 / 2 + 5, top_y + 8), "100", font=vs_font, fill=(0, 0, 0, 175), stroke_width=16, stroke_fill=(0, 0, 0, 175), anchor="mm")
        draw.text((sx + w1 / 2, top_y), "100", font=vs_font, fill=(250, 204, 21, 255), stroke_width=16, stroke_fill=(15, 23, 42, 255), anchor="mm")
        # Middle "vs" — Crisp White with heavy dark outline
        vx = sx + w1 + gap + w2 / 2
        draw.text((vx + 4, top_y + 14), "vs", font=vs_mid_font, fill=(0, 0, 0, 175), stroke_width=14, stroke_fill=(0, 0, 0, 175), anchor="mm")
        draw.text((vx, top_y + 8), "vs", font=vs_mid_font, fill=(255, 255, 255, 255), stroke_width=14, stroke_fill=(15, 23, 42, 255), anchor="mm")
        # Right "100" — Crisp White with heavy dark outline
        rx = sx + w1 + gap + w2 + gap + w1 / 2
        draw.text((rx + 5, top_y + 8), "100", font=vs_font, fill=(0, 0, 0, 175), stroke_width=16, stroke_fill=(0, 0, 0, 175), anchor="mm")
        draw.text((rx, top_y), "100", font=vs_font, fill=(255, 255, 255, 255), stroke_width=16, stroke_fill=(15, 23, 42, 255), anchor="mm")

        output_path.parent.mkdir(parents=True, exist_ok=True)
        im.convert("RGB").save(output_path, format="JPEG", quality=92, optimize=True)
        return output_path

    # Measure edge energy + bright UI callout cards in header vs footer band so typography NEVER clashes with boxes!
    top_busy = band_busyness(im, 120, 480)
    bot_busy = band_busyness(im, 1300, 1680)
    top_ui = band_ui_box_ratio(im, 130, 470)
    bot_ui = band_ui_box_ratio(im, 1310, 1680)
    if top_ui > 0.14 and bot_ui < 0.10:
        use_top_band = False
    elif bot_ui > 0.14 and top_ui < 0.10:
        use_top_band = True
    else:
        use_top_band = (top_busy <= bot_busy * 1.15) if not is_map else (top_ui <= bot_ui + 0.04)

    kicker_text, accent_rgb = resolve_kicker_and_accent(plan)
    headline = build_hook_headline(plan, max_chars=64 if is_map else 68)
    words = headline.split()
    hi_idx = pick_highlight_indices(words)

    # Sleek Floating Editorial Typography (NO clunky opaque rectangle border obscuring/colliding with map!)
    draw = ImageDraw.Draw(im)
    font_size = 72 if len(headline) <= 28 else (64 if len(headline) <= 42 else (56 if len(headline) <= 56 else 50))
    h_font = load_font(font_size, bold=True)
    margin_x = 64
    accent_bar_gap = 24 if is_map else 0
    # Leave breathing room on the top-right for the atlas compass rose when placing header on top of a map
    right_reserve = 195 if (is_map and use_top_band) else 0
    max_text_w = W - (margin_x * 2) - accent_bar_gap - right_reserve
    lines = wrap_words(draw, words, h_font, max_text_w)
    while len(lines) > 3 and font_size > 42:
        font_size -= 4
        h_font = load_font(font_size, bold=True)
        lines = wrap_words(draw, words, h_font, max_text_w)

    k_font = load_font(28, bold=True)
    kb = draw.textbbox((0, 0), kicker_text, font=k_font)
    kw, kh = kb[2] - kb[0], kb[3] - kb[1]
    pill_w = kw + 44
    pill_h = kh + 24

    line_h = int(font_size * 1.18)
    total_text_h = len(lines) * line_h
    gap_pill_text = 20
    block_h = pill_h + gap_pill_text + total_text_h

    if use_top_band:
        block_y = 114 if is_map else 140
    else:
        block_y = H - 305 - block_h

    # Tight localized deep-navy edge feather gradient (keeps middle atlas sea crystal-clear & blue without grey smudge!)
    scrim = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    sdraw = ImageDraw.Draw(scrim)
    feather_col = (12, 32, 54) if is_map else (8, 16, 32)
    if use_top_band:
        fade_h = min(H, block_y + block_h + 95)
        for y in range(fade_h):
            t = max(0.0, 1.0 - (y / max(1, fade_h)))
            a = int(148 * (t ** 1.35)) if is_map else int(205 * (t ** 1.2))
            sdraw.line([(0, y), (W, y)], fill=(*feather_col, a))
    else:
        fade_start = max(0, block_y - 115)
        span = H - fade_start
        for y in range(fade_start, H):
            t = (y - fade_start) / max(1, span)
            a = int(165 * (min(1.0, t * 1.15) ** 1.25)) if is_map else int(205 * (min(1.0, t * 1.15) ** 1.2))
            sdraw.line([(0, y), (W, y)], fill=(*feather_col, a))

    im = Image.alpha_composite(im, scrim)
    draw = ImageDraw.Draw(im)

    # Top row: crisp crimson/accent kicker capsule + subtle right-aligned watermark
    pill_x = margin_x
    pill_y = block_y
    draw.rounded_rectangle(
        [pill_x, pill_y, pill_x + pill_w, pill_y + pill_h],
        radius=pill_h // 2,
        fill=(*accent_rgb, 252),
    )
    draw.text(
        (pill_x + pill_w / 2, pill_y + pill_h / 2),
        kicker_text,
        font=k_font,
        fill=(255, 255, 255, 255),
        anchor="mm",
    )

    wm = str(plan.get("watermark_text") or "").strip()
    if wm:
        wm_font = load_font(24, bold=True)
        draw.text(
            (W - margin_x + 1, pill_y + pill_h / 2 + 2),
            wm.upper(),
            font=wm_font,
            fill=(0, 0, 0, 180),
            anchor="rm",
        )
        draw.text(
            (W - margin_x, pill_y + pill_h / 2),
            wm.upper(),
            font=wm_font,
            fill=(226, 232, 240, 235),
            anchor="rm",
        )

    # Editorial left accent bar alongside the headline (for maps) so it feels magazine-grade without enclosing boxes
    text_top_y = pill_y + pill_h + gap_pill_text
    if is_map:
        draw.rounded_rectangle(
            [margin_x, text_top_y + 8, margin_x + 8, text_top_y + total_text_h - 6],
            radius=4,
            fill=(250, 204, 21, 245),
        )

    # Render crisp floating headline with heavy legibility outline + soft shadow (zero boxy container)
    space_w = draw.textbbox((0, 0), " ", font=h_font)[2]
    y_cursor = text_top_y
    for line_indices in lines:
        word_widths = []
        for idx in line_indices:
            wb = draw.textbbox((0, 0), words[idx], font=h_font, stroke_width=8)
            word_widths.append(wb[2] - wb[0])
        line_w = sum(word_widths) + space_w * max(0, len(line_indices) - 1)
        x_cursor = (margin_x + accent_bar_gap) if is_map else (W - line_w) // 2
        for pos, idx in enumerate(line_indices):
            w_text = words[idx]
            fill_col = (250, 204, 21, 255) if idx in hi_idx else (255, 255, 255, 255)
            draw.text((x_cursor + 3, y_cursor + 5), w_text, font=h_font, fill=(0, 0, 0, 195), stroke_width=8, stroke_fill=(0, 0, 0, 195))
            draw.text((x_cursor, y_cursor), w_text, font=h_font, fill=fill_col, stroke_width=8, stroke_fill=(11, 20, 38, 255))
            x_cursor += word_widths[pos] + space_w
        y_cursor += line_h

    output_path.parent.mkdir(parents=True, exist_ok=True)
    im.convert("RGB").save(output_path, format="JPEG", quality=92, optimize=True)
    return output_path


def embed_cover_intro_frame(mp4_path: Path, thumb_path: Path, cover_sec: float = 0.60) -> bool:
    """
    Idempotently prepends a 0.60s (~18 frames) silent cover-frame of `thumb_path` to `mp4_path`
    so YouTube Shorts, TikTok, and IG Reels reliably sample and display the high-CTR thumbnail as cover!
    """
    if not mp4_path.is_file() or not thumb_path.is_file():
        return False
    marker = mp4_path.parent / ".thumb-embedded.json"
    mp4_sig = f"{mp4_path.stat().st_size}:{int(mp4_path.stat().st_mtime)}"
    if marker.is_file():
        try:
            prev = json.loads(marker.read_text(encoding="utf-8"))
            if prev.get("mp4_sig") == mp4_sig:
                return True
        except Exception:
            pass

    tmp_out = mp4_path.parent / f".{mp4_path.stem}-with-cover.mp4"
    cmd = [
        "ffmpeg", "-y",
        "-loop", "1", "-t", f"{cover_sec:.2f}", "-framerate", "30", "-i", str(thumb_path),
        "-f", "lavfi", "-t", f"{cover_sec:.2f}", "-i", "anullsrc=channel_layout=stereo:sample_rate=44100",
        "-i", str(mp4_path),
        "-filter_complex",
        "[0:v]scale=1080:1920:force_original_aspect_ratio=increase,crop=1080:1920,setsar=1,fps=30,format=yuv420p[v0];"
        "[2:v]scale=1080:1920:force_original_aspect_ratio=increase,crop=1080:1920,setsar=1,fps=30,format=yuv420p[v1];"
        "[1:a]aresample=44100,aformat=channel_layouts=stereo[a0];"
        "[2:a]aresample=44100,aformat=channel_layouts=stereo[a1];"
        "[v0][a0][v1][a1]concat=n=2:v=1:a=1[v][a]",
        "-map", "[v]", "-map", "[a]",
        "-c:v", "libx264", "-preset", "veryfast", "-crf", "20", "-pix_fmt", "yuv420p",
        "-c:a", "aac", "-b:a", "192k",
        "-movflags", "+faststart",
        str(tmp_out),
    ]
    res = subprocess.run(cmd, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    if res.returncode == 0 and tmp_out.is_file() and tmp_out.stat().st_size > 50_000:
        tmp_out.replace(mp4_path)
        new_sig = f"{mp4_path.stat().st_size}:{int(mp4_path.stat().st_mtime)}"
        marker.write_text(json.dumps({"mp4_sig": new_sig, "cover_sec": cover_sec}), encoding="utf-8")
        return True
    if tmp_out.is_file():
        tmp_out.unlink(missing_ok=True)
    return False


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--workspace", required=True)
    ap.add_argument("--output", default="public/videos/thumbnail.jpg")
    ap.add_argument("--embed-video", default="")
    args = ap.parse_args()
    ws = Path(args.workspace).resolve()
    out = (ws / args.output).resolve()
    res = generate_thumbnail(ws, out)
    if res:
        embedded = False
        if args.embed_video:
            embedded = embed_cover_intro_frame((ws / args.embed_video).resolve(), res)
        try:
            rel_thumb = str(res.relative_to(ws))
        except ValueError:
            rel_thumb = str(res)
        print(json.dumps({"ok": True, "thumbnail": rel_thumb, "size_bytes": res.stat().st_size, "embedded_cover": embedded}))
        return 0
    print(json.dumps({"ok": False, "error": "No source frames found"}))
    return 1


if __name__ == "__main__":
    raise SystemExit(main())
