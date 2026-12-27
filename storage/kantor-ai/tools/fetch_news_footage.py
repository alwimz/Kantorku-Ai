#!/usr/bin/env python3
"""
Reusable News Article Footage / og:image Fetcher for Kantorku AI Lantai 2.
Downloads real verified news photos (og:image / twitter:image) from reputable public news pages
into <workspace>/public/footage/ and records honest attribution in news_manifest.json.

Usage:
  python3 fetch_news_footage.py --workspace . --urls "https://..." "https://..."
  python3 fetch_news_footage.py --workspace . --urls-file docs/news_urls.txt --max 6
"""
import argparse
import json
import re
import ssl
import subprocess
import urllib.parse
import urllib.request
from pathlib import Path

HDRS = {
    "User-Agent": (
        "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) "
        "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36"
    ),
    "Accept": "text/html,application/xhtml+xml,image/avif,image/webp,image/*,*/*;q=0.8",
}

META_PATTERNS = [
    r'<meta[^>]+property=["\']og:image["\'][^>]+content=["\'](https?://[^"\']+)["\']',
    r'<meta[^>]+content=["\'](https?://[^"\']+)["\'][^>]+property=["\']og:image["\']',
    r'<meta[^>]+name=["\']twitter:image["\'][^>]+content=["\'](https?://[^"\']+)["\']',
    r'<meta[^>]+content=["\'](https?://[^"\']+)["\'][^>]+name=["\']twitter:image["\']',
]


def slugify_domain(url: str) -> str:
    host = urllib.parse.urlparse(url).netloc.lower().replace("www.", "")
    return re.sub(r"[^a-z0-9]+", "_", host).strip("_")[:24] or "news"


def detect_ext(data: bytes) -> str:
    if data[:8] == b"\x89PNG\r\n\x1a\n":
        return ".png"
    if data[:4] == b"RIFF" and data[8:12] == b"WEBP":
        return ".webp"
    if data[:3] == b"\xff\xd8\xff":
        return ".jpg"
    return ""


def convert_to_jpg_if_webp(path: Path) -> Path:
    if path.suffix.lower() != ".webp":
        return path
    jpg = path.with_suffix(".jpg")
    res = subprocess.run(
        ["ffmpeg", "-y", "-v", "error", "-i", str(path), "-q:v", "2", str(jpg)],
        capture_output=True,
    )
    if res.returncode == 0 and jpg.exists() and jpg.stat().st_size > 15_000:
        path.unlink(missing_ok=True)
        return jpg
    return path


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--workspace", required=True)
    ap.add_argument("--urls", nargs="*", default=[])
    ap.add_argument("--urls-file", default="")
    ap.add_argument("--max", type=int, default=6)
    ap.add_argument("--min-bytes", type=int, default=20_000)
    args = ap.parse_args()

    urls = [u.strip() for u in (args.urls or []) if u.strip().startswith("http")]
    if args.urls_file:
        fp = Path(args.urls_file)
        if fp.exists():
            for line in fp.read_text(encoding="utf-8", errors="ignore").splitlines():
                u = line.strip()
                if u.startswith("http") and u not in urls:
                    urls.append(u)

    if not urls:
        print("NO_URLS")
        return

    ws = Path(args.workspace).resolve()
    out_dir = ws / "public" / "footage"
    out_dir.mkdir(parents=True, exist_ok=True)
    manifest_path = out_dir / "news_manifest.json"
    existing = []
    if manifest_path.exists():
        try:
            existing = json.loads(manifest_path.read_text(encoding="utf-8"))
        except Exception:
            existing = []
    seen_pages = {item.get("source_page") for item in existing if isinstance(item, dict)}

    ctx = ssl.create_default_context()
    ctx.check_hostname = False
    ctx.verify_mode = ssl.CERT_NONE

    saved = list(existing)
    added = 0
    for url in urls:
        if added >= args.max:
            break
        try:
            req = urllib.request.Request(url, headers=HDRS)
            with urllib.request.urlopen(req, timeout=12, context=ctx) as resp:
                final_url = resp.geturl()
                if final_url in seen_pages:
                    continue
                html = resp.read(350_000).decode("utf-8", errors="ignore")

            img_url = ""
            for pat in META_PATTERNS:
                m = re.search(pat, html, re.I)
                if m:
                    img_url = m.group(1).replace("&amp;", "&")
                    break
            if not img_url:
                print(f"MISS og:image <- {final_url}")
                continue

            ireq = urllib.request.Request(img_url, headers={**HDRS, "Referer": final_url})
            with urllib.request.urlopen(ireq, timeout=12, context=ctx) as ir:
                data = ir.read(5_000_000)

            ext = detect_ext(data)
            if not ext or len(data) < args.min_bytes:
                print(f"SKIP invalid/small ({len(data)}B) <- {img_url}")
                continue

            idx = len(saved) + 1
            dom = slugify_domain(final_url)
            dst = out_dir / f"news_{idx:02d}_{dom}{ext}"
            dst.write_bytes(data)
            dst = convert_to_jpg_if_webp(dst)

            saved.append(
                {
                    "file": dst.name,
                    "source_domain": urllib.parse.urlparse(final_url).netloc.replace("www.", ""),
                    "source_page": final_url,
                    "image_url": img_url,
                    "bytes": dst.stat().st_size,
                }
            )
            seen_pages.add(final_url)
            added += 1
            print(f"OK {dst.name} ({dst.stat().st_size // 1024} KB) <- {final_url}")
        except Exception as exc:
            print(f"ERR {url}: {exc}")

    manifest_path.write_text(json.dumps(saved, indent=2, ensure_ascii=False), encoding="utf-8")
    print(f"SAVED_ADDED={added} TOTAL_MANIFEST={len(saved)}")


if __name__ == "__main__":
    main()
