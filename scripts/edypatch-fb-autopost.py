#!/usr/bin/env python3
"""
EDY Patch -> Facebook Page Auto-Poster (Meta Graph API)
-------------------------------------------------------
Reads newly published posts from:
  https://edypatch123.blogspot.com/feeds/posts/default?alt=json
and posts ONLY to Facebook Page "PES Patch All Update"
(Page ID: 100065259841577 | https://www.facebook.com/Pespatchallupdate/).

Security:
  - NEVER hardcode or commit tokens.
  - Set FB_PAGE_ACCESS_TOKEN in env OR put it in storage/edypatch/fb_config.json
    (gitignored, chmod 600).
  - Never prints or logs token contents.

Examples:
  # 1. Preview posts without sending anything (no token needed):
  python3 scripts/edypatch-fb-autopost.py --dry-run

  # 2. Mark existing old posts as already posted (run once before enabling cron):
  python3 scripts/edypatch-fb-autopost.py --init-seen

  # 3. Verify token belongs to Page "PES Patch All Update":
  python3 scripts/edypatch-fb-autopost.py --check-token

  # 4. Post up to 3 new articles (clickable link preview card):
  python3 scripts/edypatch-fb-autopost.py --max-per-run 3 --mode feed

  # 5. Post using HD photo + caption (alternative reach format):
  python3 scripts/edypatch-fb-autopost.py --max-per-run 3 --mode photo
"""
import argparse
import html
import json
import os
import re
import stat
import sys
import time
import urllib.error
import urllib.parse
import urllib.request

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DATA_DIR = os.path.join(BASE_DIR, "storage", "edypatch")
CONFIG_PATH = os.path.join(DATA_DIR, "fb_config.json")
STATE_PATH = os.path.join(DATA_DIR, "fb_posted.json")

DEFAULT_BLOG_FEED = "https://edypatch123.blogspot.com/feeds/posts/default?alt=json&max-results=25"
DEFAULT_PAGE_ID = "100065259841577"
GRAPH_VERSION = "v21.0"
HEADERS = {"User-Agent": "Mozilla/5.0"}


def clean_text(raw):
    txt = re.sub(r"<(?:script|style)[^>]*>.*?</(?:script|style)>", " ", raw or "", flags=re.I | re.S)
    txt = re.sub(r"<[^>]+>", " ", txt)
    txt = html.unescape(txt).replace("\xa0", " ")
    return re.sub(r"\s+", " ", txt).strip()


def extract_first_image(body_html, thumb_raw):
    for m in re.findall(r"<img[^>]+src=['\"](https?://[^'\"]+)['\"]", body_html or "", re.I):
        low = m.lower()
        if any(b in low for b in ("favicon", "avatar", "emoji", "pes-patch.com", "1x1", "pixel")):
            continue
        u = re.sub(r"/s\d+(-[a-zA-Z0-9-]+)?/", "/s1080/", m)
        return u
    if thumb_raw:
        return re.sub(r"/s\d+(-[a-zA-Z0-9-]+)?/", "/s1080/", thumb_raw)
    return ""


def load_config():
    cfg = {
        "page_id": DEFAULT_PAGE_ID,
        "page_access_token": os.environ.get("FB_PAGE_ACCESS_TOKEN", "").strip(),
        "blog_feed_url": os.environ.get("EDY_BLOG_FEED_URL", DEFAULT_BLOG_FEED).strip(),
    }
    if os.path.exists(CONFIG_PATH):
        mode = stat.S_IMODE(os.stat(CONFIG_PATH).st_mode)
        if mode & 0o077:
            print(f"[WARN] {CONFIG_PATH} is readable by others (mode {oct(mode)}). Run: chmod 600 {CONFIG_PATH}", file=sys.stderr)
        with open(CONFIG_PATH, "r", encoding="utf-8") as f:
            file_cfg = json.load(f)
        if file_cfg.get("page_id"):
            cfg["page_id"] = str(file_cfg["page_id"]).strip()
        if not cfg["page_access_token"] and file_cfg.get("page_access_token"):
            cfg["page_access_token"] = str(file_cfg["page_access_token"]).strip()
        if file_cfg.get("blog_feed_url"):
            cfg["blog_feed_url"] = str(file_cfg["blog_feed_url"]).strip()
    return cfg


def load_posted():
    if os.path.exists(STATE_PATH):
        try:
            with open(STATE_PATH, "r", encoding="utf-8") as f:
                return set(json.load(f))
        except Exception:
            return set()
    return set()


def save_posted(posted):
    os.makedirs(DATA_DIR, exist_ok=True)
    with open(STATE_PATH, "w", encoding="utf-8") as f:
        json.dump(sorted(posted), f, indent=2)


def fetch_blog_posts(feed_url):
    req = urllib.request.Request(feed_url, headers=HEADERS)
    with urllib.request.urlopen(req, timeout=20) as r:
        data = json.loads(r.read().decode("utf-8"))
    posts = []
    for e in data.get("feed", {}).get("entry", []):
        title = (e.get("title", {}).get("$t") or "").strip()
        url = next((l["href"] for l in e.get("link", []) if l.get("rel") == "alternate"), "")
        body_html = e.get("content", {}).get("$t") or e.get("summary", {}).get("$t") or ""
        thumb = e.get("media$thumbnail", {}).get("url", "")
        pub = (e.get("published", {}).get("$t") or "")[:19]
        labels = [c.get("term", "").strip() for c in e.get("category", []) if c.get("term")]
        if not title or not url:
            continue
        # Safety check: never post any link containing personal identifiers
        if re.search(r"muh\s*alwi|alwhieaf", title + " " + url, re.I):
            continue
        snippet = clean_text(body_html)
        if len(snippet) > 180:
            snippet = snippet[:177].rsplit(" ", 1)[0] + "..."
        posts.append({
            "title": title,
            "url": url,
            "published": pub,
            "labels": labels,
            "snippet": snippet,
            "image": extract_first_image(body_html, thumb),
        })
    return posts


def build_hashtags(labels):
    tags = []
    seen = set()
    for lb in labels[:4]:
        tag = "#" + re.sub(r"[^A-Za-z0-9]", "", lb)
        if len(tag) > 2 and tag.lower() not in seen:
            seen.add(tag.lower())
            tags.append(tag)
    for base in ("#PESPatch", "#eFootball", "#PES"):
        if base.lower() not in seen:
            seen.add(base.lower())
            tags.append(base)
    return " ".join(tags[:6])


def build_caption(post, include_link=True):
    lines = [
        post["title"],
        "",
    ]
    if post["snippet"]:
        lines.append(post["snippet"])
        lines.append("")
    if include_link:
        lines.append(f"Download & Details: {post['url']}")
        lines.append("")
    lines.append(build_hashtags(post["labels"]))
    return "\n".join(lines).strip()


def graph_get(path, params):
    url = f"https://graph.facebook.com/{GRAPH_VERSION}/{path}?" + urllib.parse.urlencode(params)
    req = urllib.request.Request(url, headers=HEADERS)
    with urllib.request.urlopen(req, timeout=20) as r:
        return json.loads(r.read().decode("utf-8"))


def graph_post(path, payload):
    url = f"https://graph.facebook.com/{GRAPH_VERSION}/{path}"
    data = urllib.parse.urlencode(payload).encode("utf-8")
    req = urllib.request.Request(url, data=data, method="POST", headers=HEADERS)
    with urllib.request.urlopen(req, timeout=30) as r:
        return json.loads(r.read().decode("utf-8"))


def main():
    ap = argparse.ArgumentParser(description="Auto-post EDY Patch Blogger articles to Facebook Page PES Patch All Update")
    ap.add_argument("--dry-run", action="store_true", help="Preview posts without calling Meta Graph API")
    ap.add_argument("--init-seen", action="store_true", help="Mark current Blogger feed posts as already posted")
    ap.add_argument("--check-token", action="store_true", help="Verify Page Access Token belongs to PES Patch All Update")
    ap.add_argument("--mode", choices=["feed", "photo"], default="feed", help="feed=clickable link card, photo=HD image + link caption")
    ap.add_argument("--max-per-run", type=int, default=3, help="Max new posts published per execution")
    ap.add_argument("--delay", type=int, default=10, help="Seconds to wait between posts")
    args = ap.parse_args()

    cfg = load_config()
    page_id = cfg["page_id"]
    token = cfg["page_access_token"]

    if args.check_token:
        if not token:
            print("MISSING TOKEN: set FB_PAGE_ACCESS_TOKEN or fill storage/edypatch/fb_config.json", file=sys.stderr)
            sys.exit(2)
        try:
            info = graph_get(page_id, {"fields": "id,name,followers_count", "access_token": token})
            print(f"TOKEN OK -> Page: {info.get('name')} (ID: {info.get('id')}, followers: {info.get('followers_count')})")
            return
        except urllib.error.HTTPError as ex:
            err_body = ex.read().decode("utf-8", "ignore")
            print(f"TOKEN ERROR HTTP {ex.code}: {err_body}", file=sys.stderr)
            sys.exit(1)

    posts = fetch_blog_posts(cfg["blog_feed_url"])
    posted = load_posted()

    if args.init_seen:
        before = len(posted)
        for p in posts:
            posted.add(p["url"])
        save_posted(posted)
        print(f"INIT DONE: marked {len(posted) - before} posts as seen (total tracked: {len(posted)}). Future new posts will auto-post.")
        return

    # Oldest new post first so Page timeline stays in publishing order
    pending = [p for p in reversed(posts) if p["url"] not in posted][: max(1, args.max_per_run)]

    if not pending:
        print("No new posts to publish to Facebook Page.")
        return

    print(f"Found {len(pending)} new post(s) for Facebook Page {page_id} (mode={args.mode}, dry_run={args.dry_run})")

    if not args.dry_run and not token:
        print("MISSING TOKEN: set FB_PAGE_ACCESS_TOKEN or fill storage/edypatch/fb_config.json (see fb_config.example.json).", file=sys.stderr)
        sys.exit(2)

    for idx, p in enumerate(pending, 1):
        include_link = True if args.mode == "photo" else False
        caption = build_caption(p, include_link=include_link)
        if args.dry_run:
            print(f"\n--- [DRY-RUN #{idx}] {p['published']} ---")
            print(f"Target Page ID : {page_id}")
            print(f"Endpoint       : /{page_id}/{'photos' if (args.mode == 'photo' and p['image']) else 'feed'}")
            print(f"Link           : {p['url']}")
            print(f"Image          : {p['image'] or '(none)'}")
            print("Caption        :")
            print(caption)
            continue

        try:
            if args.mode == "photo" and p["image"]:
                res = graph_post(f"{page_id}/photos", {
                    "url": p["image"],
                    "caption": caption,
                    "access_token": token,
                })
            else:
                res = graph_post(f"{page_id}/feed", {
                    "message": caption,
                    "link": p["url"],
                    "access_token": token,
                })
            fb_post_id = res.get("post_id") or res.get("id") or "ok"
            print(f"POSTED #{idx}: {p['title']} -> FB ID {fb_post_id}")
            posted.add(p["url"])
            save_posted(posted)
            if idx < len(pending) and args.delay > 0:
                time.sleep(args.delay)
        except urllib.error.HTTPError as ex:
            err_body = ex.read().decode("utf-8", "ignore")
            print(f"FAILED #{idx} ({p['title']}): HTTP {ex.code} {err_body}", file=sys.stderr)
            break


if __name__ == "__main__":
    main()
