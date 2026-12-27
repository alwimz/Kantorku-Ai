#!/usr/bin/env python3
"""
Clean AI-generated game sprites by flood-filling solid or checkerboard borders
into clean transparent RGBA PNGs with soft anti-aliased edges and auto-trim.
Uses Pillow (PIL) + Python stdlib only (no numpy required).
"""
from __future__ import annotations

import argparse
from collections import deque
from pathlib import Path

from PIL import Image


def max_rgb_diff(a: tuple[int, int, int], b: tuple[int, int, int]) -> int:
    return max(abs(a[0] - b[0]), abs(a[1] - b[1]), abs(a[2] - b[2]))


def is_border_match(rgb: tuple[int, int, int], bg_colors: list[tuple[int, int, int]], tol: int) -> bool:
    return any(max_rgb_diff(rgb, bg) <= tol for bg in bg_colors)


def detect_corner_colors(px, w: int, h: int) -> list[tuple[int, int, int]]:
    coords = [
        (0, 0),
        (w - 1, 0),
        (0, h - 1),
        (w - 1, h - 1),
        (w // 2, 0),
        (w // 2, h - 1),
        (0, h // 2),
        (w - 1, h // 2),
    ]
    clusters: list[tuple[int, int, int]] = []
    for x, y in coords:
        c = px[x, y][:3]
        if not any(max_rgb_diff(c, existing) <= 22 for existing in clusters):
            clusters.append(c)
    return clusters[:2]


def clean_sprite_file(src: Path, dst: Path, tolerance: int = 34, pad: int = 2) -> dict[str, int | str]:
    with Image.open(src) as im:
        rgba = im.convert("RGBA")

    w, h = rgba.size
    px = rgba.load()

    # Check if borders are already mostly transparent
    border_total = 0
    border_trans = 0
    for x in range(w):
        for y in (0, h - 1):
            border_total += 1
            if px[x, y][3] < 16:
                border_trans += 1
    for y in range(h):
        for x in (0, w - 1):
            border_total += 1
            if px[x, y][3] < 16:
                border_trans += 1

    if border_total > 0 and (border_trans / border_total) < 0.85:
        bg_colors = detect_corner_colors(px, w, h)
        visited = bytearray(w * h)
        bg_mask = bytearray(w * h)
        q: deque[tuple[int, int]] = deque()

        def try_seed(x: int, y: int) -> None:
            idx = y * w + x
            if not visited[idx] and is_border_match(px[x, y][:3], bg_colors, tolerance):
                visited[idx] = 1
                q.append((x, y))

        for x in range(w):
            try_seed(x, 0)
            try_seed(x, h - 1)
        for y in range(h):
            try_seed(0, y)
            try_seed(w - 1, y)

        bg_count = 0
        while q:
            cx, cy = q.popleft()
            cidx = cy * w + cx
            bg_mask[cidx] = 1
            bg_count += 1
            if cx > 0:
                nidx = cidx - 1
                if not visited[nidx] and is_border_match(px[cx - 1, cy][:3], bg_colors, tolerance):
                    visited[nidx] = 1
                    q.append((cx - 1, cy))
            if cx + 1 < w:
                nidx = cidx + 1
                if not visited[nidx] and is_border_match(px[cx + 1, cy][:3], bg_colors, tolerance):
                    visited[nidx] = 1
                    q.append((cx + 1, cy))
            if cy > 0:
                nidx = cidx - w
                if not visited[nidx] and is_border_match(px[cx, cy - 1][:3], bg_colors, tolerance):
                    visited[nidx] = 1
                    q.append((cx, cy - 1))
            if cy + 1 < h:
                nidx = cidx + w
                if not visited[nidx] and is_border_match(px[cx, cy + 1][:3], bg_colors, tolerance):
                    visited[nidx] = 1
                    q.append((cx, cy + 1))

        if bg_count < int(w * h * 0.96):
            for y in range(h):
                row_off = y * w
                for x in range(w):
                    if bg_mask[row_off + x]:
                        r, g, b, _ = px[x, y]
                        px[x, y] = (r, g, b, 0)

            # Soft 1px feathering on boundary pixels
            feather_limit = int(tolerance * 1.45)
            for y in range(h):
                row_off = y * w
                for x in range(w):
                    idx = row_off + x
                    if bg_mask[idx]:
                        continue
                    adj_bg = (
                        (x > 0 and bg_mask[idx - 1])
                        or (x + 1 < w and bg_mask[idx + 1])
                        or (y > 0 and bg_mask[idx - w])
                        or (y + 1 < h and bg_mask[idx + w])
                    )
                    if adj_bg:
                        r, g, b, a = px[x, y]
                        min_d = min(max_rgb_diff((r, g, b), bg) for bg in bg_colors)
                        if min_d < feather_limit:
                            scale = max(0.0, min(1.0, (min_d - tolerance * 0.5) / max(1.0, float(tolerance))))
                            px[x, y] = (r, g, b, int(a * scale))

    # Auto-trim transparent borders with small padding
    bbox = rgba.getchannel("A").point(lambda a: 255 if a > 12 else 0).getbbox()
    if bbox:
        x0 = max(0, bbox[0] - pad)
        y0 = max(0, bbox[1] - pad)
        x1 = min(w, bbox[2] + pad)
        y1 = min(h, bbox[3] + pad)
        rgba = rgba.crop((x0, y0, x1, y1))

    dst.parent.mkdir(parents=True, exist_ok=True)
    rgba.save(dst, format="PNG", optimize=True)
    return {"file": str(dst), "width": rgba.width, "height": rgba.height}


def main() -> int:
    parser = argparse.ArgumentParser(description="Clean solid/checkerboard backgrounds from game sprites into RGBA PNGs")
    parser.add_argument("--input", required=True, help="Input image file or directory of PNG/JPG/WebP sprites")
    parser.add_argument("--out", default="", help="Output file or directory (required unless --inplace)")
    parser.add_argument("--inplace", action="store_true", help="Overwrite input PNGs in place (converts JPG/WebP to .png)")
    parser.add_argument("--tolerance", type=int, default=34, help="Color tolerance (default 34)")
    parser.add_argument("--pad", type=int, default=2, help="Transparent padding around trimmed sprite (default 2)")
    args = parser.parse_args()

    inp = Path(args.input).resolve()
    if not inp.exists():
        raise SystemExit(f"Input not found: {inp}")

    exts = {".png", ".jpg", ".jpeg", ".webp"}
    results = []
    if inp.is_file():
        dst = inp.with_suffix(".png") if args.inplace else Path(args.out or inp.with_name(inp.stem + "_clean.png")).resolve()
        results.append(clean_sprite_file(inp, dst, args.tolerance, args.pad))
    else:
        out_dir = inp if args.inplace else Path(args.out or (str(inp) + "_clean")).resolve()
        for f in sorted(inp.iterdir()):
            if f.is_file() and f.suffix.lower() in exts:
                dst = out_dir / (f.stem + ".png")
                results.append(clean_sprite_file(f, dst, args.tolerance, args.pad))

    print(f"Cleaned {len(results)} sprite(s).")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
