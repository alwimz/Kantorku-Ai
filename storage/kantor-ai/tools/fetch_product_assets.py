#!/usr/bin/env python3
"""
Download, validate, and normalize authentic product reference photos for Kantor AI Floor 2.
Supports:
1. Searching Pinterest + Bing/Web image results for latest real product photos & UGC aesthetic photos
2. Downloading explicit URLs found via search_web (--url ...)
3. Converting WebP/RGBA images into crisp RGB JPEG (`>= 400px`, `> 15 KB`) so Gemini, Remotion, and FFmpeg work reliably
"""

from __future__ import annotations

import argparse
import io
import json
import re
import sys
import urllib.parse
import urllib.request
from pathlib import Path

from PIL import Image, ImageDraw, ImageOps

USER_AGENT = (
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) "
    "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36"
)


def is_junk_image_url(url: str) -> bool:
    lower = url.lower()
    blocked_tokens = (
        "favicon",
        "logo",
        "sprite",
        "icon",
        "avatar",
        "emoji",
        "badge",
        "pixel",
        "tracker",
        "1x1",
        "placeholder",
        "blank.",
        "svg",
        "data:image",
    )
    return any(tok in lower for tok in blocked_tokens)


def upgrade_pinterest_url(url: str) -> list[str]:
    """Return higher-resolution Pinterest image URL candidates first."""
    if "i.pinimg.com/" not in url:
        return [url]
    candidates: list[str] = []
    for size in ("originals", "736x", "564x"):
        upgraded = re.sub(
            r"(https?://i\.pinimg\.com/)(\d+x|originals)/",
            rf"\g<1>{size}/",
            url,
        )
        if upgraded not in candidates:
            candidates.append(upgraded)
    if url not in candidates:
        candidates.append(url)
    return candidates


def fetch_url_bytes(url: str, timeout: int = 18) -> bytes:
    req = urllib.request.Request(
        url,
        headers={
            "User-Agent": USER_AGENT,
            "Accept": "text/html,application/xhtml+xml,image/avif,image/webp,image/png,image/jpeg,*/*;q=0.8",
            "Accept-Language": "id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7",
        },
    )
    with urllib.request.urlopen(req, timeout=timeout) as resp:
        return resp.read()


def discover_image_urls_from_query(query: str, source: str = "all") -> list[str]:
    urls: list[str] = []
    queries: list[str] = []
    if source in ("all", "pinterest"):
        queries.append(f"site:pinterest.com {query} product photo")
    if source in ("all", "google", "bing"):
        queries.append(f"{query} produk resmi terbaru foto asli")

    for q in queries:
        encoded = urllib.parse.quote_plus(q)
        search_url = f"https://www.bing.com/images/search?q={encoded}&form=HDRSC3"
        try:
            html = fetch_url_bytes(search_url, timeout=15).decode("utf-8", errors="ignore")
        except Exception:
            continue
        for match in re.findall(r'murl&quot;:&quot;(https?://[^&]+?)&quot;', html):
            clean = urllib.parse.unquote(match)
            if not is_junk_image_url(clean) and clean not in urls:
                urls.append(clean)
        for match in re.findall(r"https://i\.pinimg\.com/(?:originals|736x|564x|474x)/[^\s\"'<>\\]+", html):
            if not is_junk_image_url(match) and match not in urls:
                urls.append(match)
    return urls


def save_validated_image(raw: bytes, out_path: Path, min_dim: int = 380, min_bytes: int = 15000) -> dict | None:
    try:
        with Image.open(io.BytesIO(raw)) as img:
            width, height = img.size
            if width < min_dim or height < min_dim:
                return None
            if img.mode in ("RGBA", "LA", "P"):
                bg = Image.new("RGB", img.size, (255, 255, 255))
                converted = img.convert("RGBA")
                bg.paste(converted, mask=converted.split()[-1])
                rgb = bg
            else:
                rgb = img.convert("RGB")

            buf = io.BytesIO()
            rgb.save(buf, format="JPEG", quality=92, optimize=True)
            out_bytes = buf.getvalue()
            if len(out_bytes) < min_bytes:
                return None

            out_path.parent.mkdir(parents=True, exist_ok=True)
            out_path.write_bytes(out_bytes)
            return {
                "path": str(out_path),
                "width": width,
                "height": height,
                "bytes": len(out_bytes),
            }
    except Exception:
        return None


def build_contact_sheet(saved: list[dict], out_dir: Path) -> str | None:
    if len(saved) < 2:
        return None

    cols = 2
    rows = (len(saved) + cols - 1) // cols
    tile_w, tile_h, label_h, pad = 560, 560, 40, 16
    sheet_w = cols * tile_w + (cols + 1) * pad
    sheet_h = rows * (tile_h + label_h) + (rows + 1) * pad
    sheet = Image.new("RGB", (sheet_w, sheet_h), (248, 250, 252))
    draw = ImageDraw.Draw(sheet)

    for idx, item in enumerate(saved):
        r, c = divmod(idx, cols)
        x = pad + c * (tile_w + pad)
        y = pad + r * (tile_h + label_h + pad)
        with Image.open(item["path"]) as src:
            thumb = ImageOps.contain(src.convert("RGB"), (tile_w, tile_h), method=Image.Resampling.LANCZOS)
        sheet.paste(thumb, (x + (tile_w - thumb.width) // 2, y + (tile_h - thumb.height) // 2))
        draw.rectangle([x, y + tile_h, x + tile_w, y + tile_h + label_h], fill=(15, 23, 42))
        caption = f"#{idx + 1} {Path(item['path']).name} ({item['width']}x{item['height']})"
        draw.text((x + 12, y + tile_h + 11), caption, fill=(248, 250, 252))

    contact_path = out_dir / "candidates-grid.jpg"
    sheet.save(contact_path, format="JPEG", quality=90, optimize=True)
    return str(contact_path)


def main() -> int:
    parser = argparse.ArgumentParser(description="Fetch & validate authentic product images from Pinterest / Web")
    parser.add_argument("--workspace", default=".", help="Project workspace root")
    parser.add_argument("--query", default="", help="Product search query (searches Pinterest + Web images)")
    parser.add_argument("--source", default="all", choices=["all", "pinterest", "google", "bing"])
    parser.add_argument("--url", action="append", default=[], help="Explicit candidate image URL(s)")
    parser.add_argument("--max", type=int, default=3, help="Max product images to save")
    parser.add_argument("--out-dir", default="docs/product-assets", help="Output directory relative to workspace")
    args = parser.parse_args()

    workspace = Path(args.workspace).resolve()
    out_dir = workspace / args.out_dir

    candidates: list[str] = []
    for raw_url in args.url:
        if raw_url and not is_junk_image_url(raw_url):
            candidates.extend(upgrade_pinterest_url(raw_url))

    if args.query.strip():
        for found in discover_image_urls_from_query(args.query.strip(), args.source):
            candidates.extend(upgrade_pinterest_url(found))

    deduped: list[str] = []
    for c in candidates:
        if c not in deduped:
            deduped.append(c)

    saved: list[dict] = []
    skipped: list[dict] = []

    for url in deduped:
        if len(saved) >= args.max:
            break
        try:
            raw = fetch_url_bytes(url, timeout=18)
            target = out_dir / f"product-{len(saved) + 1}.jpg"
            info = save_validated_image(raw, target)
            if info:
                info["source_url"] = url
                saved.append(info)
            else:
                skipped.append({"url": url, "reason": "too_small_or_invalid_image"})
        except Exception as exc:
            skipped.append({"url": url, "reason": str(exc)[:120]})

    contact_sheet = build_contact_sheet(saved, out_dir)
    result = {
        "ok": len(saved) > 0,
        "saved_count": len(saved),
        "saved": saved,
        "contact_sheet": contact_sheet,
        "skipped_count": len(skipped),
        "hint": (
            "Step 1: Inspect contact_sheet (candidates-grid.jpg) with read_file to screen out watermarked/off-brand candidates quickly. Step 2: ALWAYS call read_file on your chosen full-res product-N.jpg (and final rendered output) to verify label sharpness, framing, and edges 100% cleanly."
            if contact_sheet
            else "Inspect each saved JPEG with read_file to confirm the product label/packaging matches 100%."
        ),
    }
    print(json.dumps(result, ensure_ascii=False, indent=2))
    return 0 if saved else 1


if __name__ == "__main__":
    sys.exit(main())
