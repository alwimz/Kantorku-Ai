#!/usr/bin/env python3
"""
Replace or add a clean `Muh Alwi Syahrir` top-right handle watermark (matching
the `#ka-brand-lockup.handle-clean` style) onto an existing Floor 2 MP4 without
regenerating AI voiceover/script (0 AI credits, GPU h264_videotoolbox).
"""

import argparse
import json
import math
import os
import subprocess
import sys
from PIL import Image


def probe_video_info(mp4_path: str) -> tuple[int, int, int]:
    """Return (width, height, bitrate_bps) for input MP4."""
    cmd = [
        "ffprobe", "-v", "error", "-select_streams", "v:0",
        "-show_entries", "stream=width,height,bit_rate",
        "-of", "json", mp4_path,
    ]
    res = subprocess.run(cmd, capture_output=True, text=True, check=True)
    info = json.loads(res.stdout)["streams"][0]
    w = int(info["width"])
    h = int(info["height"])
    br = int(info.get("bit_rate") or 5_500_000)
    return w, h, max(3_000_000, min(br, 10_000_000))


def sample_top_right_luminance(mp4_path: str, w: int, h: int, tmp_dir: str) -> tuple[float, list[Image.Image]]:
    """Sample 3 frames to detect light vs dark backdrop behind the top-right watermark."""
    lums = []
    frames = []
    for idx, ts in enumerate(["2.0", "6.0", "14.0"]):
        png = os.path.join(tmp_dir, f"lum_{os.getpid()}_{idx}.png")
        subprocess.run(
            ["ffmpeg", "-y", "-ss", ts, "-i", mp4_path, "-frames:v", "1", png],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        if not os.path.isfile(png):
            continue
        im = Image.open(png).convert("RGB")
        frames.append(im)
        px = im.load()
        rx0, rx1 = int(w * 0.56), int(w * 0.66)
        ry0, ry1 = int(h * 0.015), int(h * 0.048)
        rs, gs, bs = [], [], []
        for y in range(ry0, ry1):
            for x in range(rx0, rx1):
                r, g, b = px[x, y]
                rs.append(r)
                gs.append(g)
                bs.append(b)
        n = len(rs) // 2
        mr, mg, mb = sorted(rs)[n], sorted(gs)[n], sorted(bs)[n]
        lums.append((0.2126 * mr + 0.7152 * mg + 0.0722 * mb) / 255.0)
        os.remove(png)
    if not lums:
        return 0.1, frames
    return sum(lums) / len(lums), frames


def detect_delogo_boxes(frames: list[Image.Image], w: int, h: int, old_wm: str, proj_id: int) -> list[tuple[int, int, int, int]]:
    """Return tightly fitted (x, y, bw, bh) delogo boxes for the known watermark lockups."""
    wm = (old_wm or "").strip()
    wm_low = wm.lower()

    # Exact scaled boxes relative to 1080x1920
    sx = w / 1080.0
    sy = h / 1920.0

    def sc(x: int, y: int, bw: int, bh: int) -> tuple[int, int, int, int]:
        nx = max(1, int(round(x * sx)))
        ny = max(1, int(round(y * sy)))
        nbw = min(w - nx - 1, int(round(bw * sx)))
        nbh = min(h - ny - 1, int(round(bh * sy)))
        return nx, ny, nbw, nbh

    # Top-left @alwimz pill in early 720x1280 renders (#49, #52)
    if proj_id in (49, 52) or (w == 720 and wm == ""):
        return [sc(12, 50, 210, 114)]

    # Already clean (no watermark baked in)
    if proj_id in (93, 95, 106):
        return []

    # Top-right dark pill badges (icon + uppercase label)
    if proj_id == 94:  # REKOR BOLA dark rectangle
        return [sc(754, 42, 294, 68)]
    if wm_low in ("sinyal tubuh", "sinyal tubh", "cek rumah") or proj_id in (63, 66, 102, 104, 105, 113):
        return [sc(778, 40, 270, 72)]
    if wm_low == "@alwimz" or proj_id == 62:
        return [sc(830, 40, 220, 72)]

    # Subtle text-only top-right handles (`GARIS PETA`, `muhalwisyahrir`, `@muhalwisyahrir`)
    if "garis peta" in wm_low:
        return [sc(886, 40, 166, 36)]
    if "muhalwisyahrir" in wm_low:
        return [sc(836, 40, 216, 38)]

    return []


def ensure_overlay_png(mode: str, w: int, cache_dir: str) -> str:
    """Render crisp Chrome transparent PNG header strip at width `w` with `Muh Alwi Syahrir`."""
    out_png = os.path.join(cache_dir, f"wm_{mode}_{w}.png")
    if os.path.isfile(out_png) and os.path.getsize(out_png) > 500:
        return out_png

    os.makedirs(cache_dir, exist_ok=True)
    scale = w / 1080.0
    strip_h = max(80, int(round(160 * scale)))
    top_px = int(round(42 * scale))
    right_px = int(round(36 * scale))
    font_px = round(23.5 * scale, 1)

    if mode == "light":
        color = "rgba(15, 23, 42, 0.62)"
        shadow = "0 1px 4px rgba(255, 255, 255, 0.75)"
    else:
        color = "rgba(255, 255, 255, 0.78)"
        shadow = "0 1px 5px rgba(0, 0, 0, 0.38)"

    html = f"""<!DOCTYPE html>
<html><head><meta charset="utf-8"><style>
* {{ margin:0; padding:0; box-sizing:border-box; }}
html, body {{ width:{w}px; height:{strip_h}px; background:transparent !important; overflow:hidden; }}
#wm {{
  position:absolute; top:{top_px}px; right:{right_px}px;
  font-family: "Avenir Next", "SF Pro Rounded", "Plus Jakarta Sans", "Montserrat", "Helvetica Neue", sans-serif;
  font-size: {font_px}px; font-weight: 500; letter-spacing: 0.045em;
  color: {color}; text-shadow: {shadow}; white-space: nowrap;
}}
</style></head><body><div id="wm">Muh Alwi Syahrir</div></body></html>"""

    html_p = os.path.join(cache_dir, f"wm_{mode}_{w}.html")
    with open(html_p, "w", encoding="utf-8") as f:
        f.write(html)

    subprocess.run([
        "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome",
        "--headless=new", "--no-sandbox", "--disable-gpu",
        "--default-background-color=00000000",
        f"--window-size={w},{strip_h}",
        f"--screenshot={out_png}",
        f"file://{html_p}",
    ], stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=True)
    return out_png


def rewatermark(input_mp4: str, output_mp4: str, old_wm: str, proj_id: int, cache_dir: str, preview_sec: float = 0.0) -> dict:
    w, h, bitrate = probe_video_info(input_mp4)
    lum, frames = sample_top_right_luminance(input_mp4, w, h, cache_dir)
    mode = "light" if lum >= 0.48 else "dark"
    ov_png = ensure_overlay_png(mode, w, cache_dir)
    boxes = detect_delogo_boxes(frames, w, h, old_wm, proj_id)

    delogo_chain = ",".join(f"delogo=x={bx}:y={by}:w={bw}:h={bh}" for (bx, by, bw, bh) in boxes)
    if delogo_chain:
        fc = f"[0:v]{delogo_chain}[clean];[clean][1:v]overlay=0:0:format=auto[v]"
    else:
        fc = "[0:v][1:v]overlay=0:0:format=auto[v]"

    os.makedirs(os.path.dirname(os.path.abspath(output_mp4)), exist_ok=True)
    cmd = ["ffmpeg", "-y", "-i", input_mp4, "-i", ov_png]
    if preview_sec > 0:
        cmd.extend(["-t", str(preview_sec)])
    cmd.extend([
        "-filter_complex", fc,
        "-map", "[v]", "-map", "0:a?",
        "-c:v", "h264_videotoolbox", "-b:v", str(bitrate),
        "-pix_fmt", "yuv420p", "-movflags", "+faststart",
        "-c:a", "copy",
        output_mp4,
    ])
    subprocess.run(cmd, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, check=True)
    return {"mode": mode, "lum": round(lum, 2), "boxes": boxes, "size": f"{w}x{h}"}


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("--input", required=True)
    ap.add_argument("--output", required=True)
    ap.add_argument("--old-wm", default="")
    ap.add_argument("--id", type=int, default=0)
    ap.add_argument("--cache-dir", default="/tmp/ka-wm-cache")
    ap.add_argument("--preview-sec", type=float, default=0.0)
    args = ap.parse_args()
    info = rewatermark(args.input, args.output, args.old_wm, args.id, args.cache_dir, args.preview_sec)
    print(json.dumps(info))
