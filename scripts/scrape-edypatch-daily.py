#!/usr/bin/env python3
"""
EDY Patch Full-Feed Daily Scraper v3
------------------------------------
Fetches FULL HTML from /feeds/posts/default (PES Modding, Ultigamerz, Kazemario)
and extracts for every article:
  1. Real HD preview screenshot (blogger.googleusercontent.com upgraded to s640)
  2. Real Modder/Creator Credits (parsed directly from Credits/Creator section — NOT source site!)
  3. Real How to Install steps (parsed from article body, or tailored per-game <ol> fallback)
  4. Real DIRECT Download Links (modsfire, mediafire, mega.nz, drive.google, sharemods, etc.)
     — supports multi-part downloads (Part 1, Part 2, ...)!
     — strictly respects anti-bot/CAPTCHA gates (never bypasses any shortener/gate).
  5. Exact edypatch123.blogspot.com label taxonomy (PES 2017 prioritized over PES 2016).
"""
import argparse
import difflib
import hashlib
import html
import json
import os
import re
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET
from datetime import datetime, timedelta, timezone
from email.utils import parsedate_to_datetime
from xml.sax.saxutils import escape

BLOG_ID = "6942839639403541383"
BLOG_TITLE = "EDY Patch | PES - FIFA Patch All Update"
STATE_FILE = os.path.join(
    os.path.dirname(os.path.dirname(os.path.abspath(__file__))),
    "storage",
    "edypatch",
    "seen_urls.json",
)

FEEDS = [
    # === 1. PES Modding (eFootball, PES 2021/FL, PES 2017, PES 2013, FC 25, FIFA 23) ===
    ("PES Modding", "https://www.pesmodding.com", "", 35),
    ("PES Modding", "https://www.pesmodding.com", "eFootball 2027", 35),
    ("PES Modding", "https://www.pesmodding.com", "eFootball 2027 Mods", 25),
    ("PES Modding", "https://www.pesmodding.com", "eFootball 2027 Tools", 20),
    ("PES Modding", "https://www.pesmodding.com", "eFootball 2026", 20),
    ("PES Modding", "https://www.pesmodding.com", "eFootball Mobile", 15),
    ("PES Modding", "https://www.pesmodding.com", "SP Football Life 2027", 25),
    ("PES Modding", "https://www.pesmodding.com", "SP Football Life 2026", 25),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021", 35),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Patches", 20),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Stadiums", 25),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Kits", 25),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Faces", 25),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Boots", 20),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Balls", 15),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Scoreboards", 15),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Gameplay", 15),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Turfs", 15),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Sider Modules", 15),
    ("PES Modding", "https://www.pesmodding.com", "PES 2021 Tools", 15),
    ("PES Modding", "https://www.pesmodding.com", "PES 2017", 25),
    ("PES Modding", "https://www.pesmodding.com", "PES 2013", 25),
    ("PES Modding", "https://www.pesmodding.com", "EA Sports FC 25", 10),
    ("PES Modding", "https://www.pesmodding.com", "FIFA 2023", 10),
    ("PES Modding", "https://www.pesmodding.com", "FIFA23 Faces", 8),
    # === 2. Ultigamerz (eFootball, PES 2021/FL26, PES 2017, PES 2013, PES 6, FIFA 23/16) ===
    ("Ultigamerz", "https://www.ultigamerz.com", "", 40),
    ("Ultigamerz", "https://www.ultigamerz.com", "EFOOTBALL 2027 MODS", 25),
    ("Ultigamerz", "https://www.ultigamerz.com", "EFOOTBALL 2027 PATCH", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "eFootball 2026 Patch", 15),
    ("Ultigamerz", "https://www.ultigamerz.com", "eFOOTBALL 2026 MOBILE", 15),
    ("Ultigamerz", "https://www.ultigamerz.com", "FOOTBALL LIFE 26", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2021 PATCH", 25),
    ("Ultigamerz", "https://www.ultigamerz.com", "pes 2021 Faces", 25),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2021 KITS", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2021 STADIUMS", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2021 BOOTS", 15),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2017", 30),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2017 FACE", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2017 KITS", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2017 STADIUMS", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2017 PATCH", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2013", 35),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2013 FACE", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 2013 PATCH", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 6", 30),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 6 FACE", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 6 PATCH", 20),
    ("Ultigamerz", "https://www.ultigamerz.com", "PES 6 STADIUM", 15),
    ("Ultigamerz", "https://www.ultigamerz.com", "FIFA 23 MODS", 12),
    ("Ultigamerz", "https://www.ultigamerz.com", "FIFA 16 PATCH", 10),
    ("Ultigamerz", "https://www.ultigamerz.com", "FIFA 16 MOBILE", 10),
    # === 3. Kazemario Evolution (eFootball, PES 2021/FL, PES 2017, PES 2013, PES 6, FC 27/26/25, FIFA 16) ===
    ("Kazemario Evolution", "https://www.kazemario.com", "eFootball 2027", 30),
    ("Kazemario Evolution", "https://www.kazemario.com", "eFootball 2027 Mods", 25),
    ("Kazemario Evolution", "https://www.kazemario.com", "SP Football Life 2027", 25),
    ("Kazemario Evolution", "https://www.kazemario.com", "SP Football Life 2026", 25),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2021", 35),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2021 FACE", 25),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2021 KITS", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2021 STADIUMS", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2021 PATCH", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2017", 45),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2017 FACE", 25),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2017 KITS", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2017 STADIUMS", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2017 PATCH", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2013", 40),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2013 FACE", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2013 KITS", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 2013 PATCH", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 6", 35),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 6 FACE", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 6 KITS", 20),
    ("Kazemario Evolution", "https://www.kazemario.com", "PES 6 STADIUMS", 15),
    ("Kazemario Evolution", "https://www.kazemario.com", "EA Sports FC 27", 10),
    ("Kazemario Evolution", "https://www.kazemario.com", "EA Sports FC 26", 12),
    ("Kazemario Evolution", "https://www.kazemario.com", "EA Sports FC 25", 10),
    ("Kazemario Evolution", "https://www.kazemario.com", "FIFA 16", 12),
    ("Kazemario Evolution", "https://www.kazemario.com", "FIFA 16 PATCH", 10),
    # === 4. PESfooty (PES 2013 & PES 2021 specialist) ===
    ("PESfooty", "https://pesfooty.blogspot.com", "", 30),
    ("PESfooty", "https://pesfooty.blogspot.com", "PES 2013 Patch", 20),
    ("PESfooty", "https://pesfooty.blogspot.com", "PES 2013 FACES", 20),
    ("PESfooty", "https://pesfooty.blogspot.com", "PES 2013 KITS", 20),
    ("PESfooty", "https://pesfooty.blogspot.com", "PES 2013 STADIUM", 15),
    ("PESfooty", "https://pesfooty.blogspot.com", "PES 2021 Kits", 15),
    ("PESfooty", "https://pesfooty.blogspot.com", "PES 2021 Face", 15),
]

WP_RSS_FEEDS = [
    ("PES-Files", "https://www.pes-files.com/feed/", 12),
    ("PESPatchs", "https://pespatchs.com/feed/", 8),
    ("Tauvic99", "https://www.tauvic99.com/feed/", 3),
    ("SmokePatch", "https://www.pessmokepatch.com/feed/", 2),
]

ATOM_FEEDS = [
    ("PeSoccerWorld", "https://www.pesoccerworld.com/foro/app.php/feed"),
]

HEADERS = {
    "User-Agent": "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36",
    "Accept": "*/*",
}

DIRECT_HOST_RE = re.compile(
    r"https?://(?:www\.)?(?:modsfire\.com|mediafire\.com|mega\.nz|mega\.co\.nz|"
    r"drive\.google\.com|sharemods\.com|uploadrar\.com|pixeldrain\.com|"
    r"gofile\.io|1fichier\.com|modsbase\.com|file-upload\.com|usersdrive\.com|"
    r"workupload\.com|qiwi\.gg|terabox\.com|katfile\.com)/[^\s\"'<>]+",
    re.I,
)
MIRROR_LINK_RE = re.compile(r"https?://link\.kazemario\.com/[^\s\"'<>]+", re.I)

_ADSENSE_UNSAFE_RE = re.compile(
    r"\b(?:crack(?:ed|s)?|keygen|warez|pirat(?:ed|e|cy)|repack|fitgirl|dodi|torrent|"
    r"serial\s*key|product\s*key|license\s*key|skidrow|codex|empress|nosteam|"
    r"unlock\s*full\s*game|full\s*game\s*(?:free\s*)?download|iso\s*download|"
    r"steam\s*bypass|no[- ]?dvd|no[- ]?cd)\b",
    re.I,
)

def _sanitize_adsense_text(text):
    t = re.sub(r"\bSteam\s*/\s*CPY\b", "PC (Steam)", text or "", flags=re.I)
    t = re.sub(r"\bCPY\s+and\s+Steam\b", "PC (Steam)", t, flags=re.I)
    t = re.sub(r"\bSteam\s+Bypass\s*[0-9.]*\b", "PC Edition", t, flags=re.I)
    t = re.sub(r"\bCPY\b", "PC", t, flags=re.I)
    return re.sub(r"\s+", " ", t).strip()

def clean_text(raw):
    t = re.sub(r"<[^>]+>", " ", raw or "")
    t = html.unescape(t)
    t = t.replace("\xa0", " ")
    return re.sub(r"\s+", " ", t).strip()

def upgrade_blogger_img(url):
    if not url:
        return ""
    u = url.strip()
    if u.startswith("//"):
        u = "https:" + u
    if not re.match(r"^https?://", u, re.I):
        return ""
    if "blogger.googleusercontent.com" in u or "bp.blogspot.com" in u:
        u = re.sub(r"/s\d+(-[a-zA-Z0-9-]+)?/", "/s640/", u)
        u = re.sub(r"/w\d+-h\d+(-[a-zA-Z0-9-]+)?/", "/s640/", u)
        u = re.sub(r"=s\d+(-[a-zA-Z0-9-]+)?$", "=s640", u)
        u = re.sub(r"=w\d+-h\d+(-[a-zA-Z0-9-]+)?$", "=s640", u)
    return u

_FL_RE = re.compile(r"\b(?:SP\s*FOOTBALL\s*LIFE|FOOTBALL\s*LIFE|SPFL\s*\d+|FL\s*202\d|FL\s*2[3-7])\b", re.I)
_FL27_RE = re.compile(r"\b(?:(?:SP\s*)?(?:FL|FOOTBALL\s*LIFE)\s*2027|FL\s*27|SPFL\s*27|FL\s*26\s*/\s*27|26\s*/\s*27|2026\s*/\s*27)\b", re.I)
_FL26_RE = re.compile(r"\b(?:(?:SP\s*)?(?:FL|FOOTBALL\s*LIFE)\s*2026|FL\s*26|SPFL\s*26|FL\s*25\s*/\s*26|25\s*/\s*26|2025\s*/\s*26)\b", re.I)

def detect_game(title, fallback_label):
    u = (title + " " + fallback_label).upper()
    if "EFOOTBALL" in u or "EPATCH" in u or "EVOMOD" in u:
        return "eFootball 2027"
    has_21 = "PES 2021" in u or "PES2021" in u
    has_fl = bool(_FL_RE.search(u))
    if has_fl and not has_21:
        return "SP Football Life"
    if has_21 or has_fl:
        return "PES 2021"
    if "PES 2017" in u or "PES2017" in u:
        return "PES 2017"
    if "PES 2013" in u or "PES2013" in u:
        return "PES 2013"
    if re.search(r"\bPES\s*6\b|\bPES6\b", u):
        return "PES 6"
    if re.search(r"\bEA\s*(?:SPORTS\s*)?FC\s*27\b|\bFC\s*27\b|\bFC27\b", u):
        return "EA FC 27"
    if re.search(r"\bEA\s*(?:SPORTS\s*)?FC\s*26\b|\bFC\s*26\b|\bFC26\b", u):
        return "EA FC 26"
    if re.search(r"\bEA\s*(?:SPORTS\s*)?FC\s*25\b|\bFC\s*25\b|\bFC25\b", u):
        return "EA FC 25"
    if re.search(r"\bFIFA\s*23\b|\bFIFA23\b", u):
        return "FIFA 23"
    if re.search(r"\bFIFA\s*16\b|\bFIFA16\b", u):
        return "FIFA 16"
    return ""

def detect_sublabel(game, title):
    u = title.upper()
    if game == "eFootball 2027":
        if re.search(r"\bKITS?\b|\bEMBLEMS?\b|\bJERSEYS?\b", u): return "eFootball 2027 Kits"
        if re.search(r"\bFACES?\b", u): return "eFootball 2027 Faces"
        if re.search(r"\bSTADIUMS?\b|\bTURF\b|\bARENAS?\b", u): return "eFootball 2027 Stadiums"
        if re.search(r"\bBOOTS?\b|\bGLOVES?\b", u): return "eFootball 2027 Boots"
        if re.search(r"\bBALLS?\b|\bBALLSERVER\b", u): return "eFootball 2027 Balls"
        if re.search(r"\bSCOREBOARDS?\b", u): return "eFootball 2027 Scoreboards"
        if re.search(r"\bADBOARDS?\b", u): return "eFootball 2027 Adboards"
        if re.search(r"\bOPTION FILE\b", u): return "eFootball 2027 OF"
        if re.search(r"\bTOOLS?\b|\bEDITOR\b|\bTWEAK\b", u): return "eFootball 2027 Tools"
        if re.search(r"\bPATCH\b|\bEVOMOD\b|\bEPATCH\b", u): return "eFootball 2027 Patch"
        return "eFootball 2027 Mods"
    if game == "SP Football Life":
        if re.search(r"\bFACES?\b|\bFACEPACK\b", u): return "SP Football Life Faces"
        if re.search(r"\bKITS?\b|\bKITPACK\b|\bKITSERVER\b", u): return "SP Football Life Kits"
        if re.search(r"\bSTADIUMS?\b|\bSTADIO\b|\bARENAS?\b|\bTURF\b", u): return "SP Football Life Stadiums"
        if re.search(r"\bBOOTS?\b|\bGLOVES?\b", u): return "SP Football Life Boots"
        if re.search(r"\bBALLS?\b|\bBALLSERVER\b", u): return "SP Football Life Balls"
        if re.search(r"\bSCOREBOARDS?\b|\bBROADCAST\b|\bVAR\b", u): return "SP Football Life Scoreboards"
        if re.search(r"\bADBOARDS?\b", u): return "SP Football Life Adboards"
        if re.search(r"\bMENUS?\b", u): return "SP Football Life Menus"
        if re.search(r"\bTOOLS?\b|\bEDITOR\b|\bSIDER\b|\bCREATOR\b|\bSERVER\b", u): return "SP Football Life Tools"
        if re.search(r"\bOPTION FILE\b|\bOF\b", u): return "SP Football Life OF"
        if re.search(r"\bPATCH\b", u): return "SP Football Life Patch"
        return "SP Football Life Mods"
    if game == "PES 2021":
        if re.search(r"\bFACES?\b|\bFACEPACK\b", u): return "PES 2021 FACES"
        if re.search(r"\bKITS?\b|\bKITPACK\b|\bKITSERVER\b", u): return "PES 2021 KITS"
        if re.search(r"\bSTADIUMS?\b|\bSTADIO\b|\bARENAS?\b|\bTURF\b", u): return "PES 2021 STADIUM"
        if re.search(r"\bBOOTS?\b|\bGLOVES?\b", u): return "PES 2021 BOOTS"
        if re.search(r"\bBALLS?\b|\bBALLSERVER\b", u): return "PES 2021 BALLS"
        if re.search(r"\bSCOREBOARDS?\b", u): return "PES 2021 SCOREBOARDS"
        if re.search(r"\bADBOARDS?\b", u): return "PES 2021 ADBOARDS"
        if re.search(r"\bMENUS?\b", u): return "PES 2021 MENUS"
        if re.search(r"\bTOOLS?\b|\bEDITOR\b|\bSIDER\b", u): return "PES 2021 TOOLS"
        if re.search(r"\bOPTION FILE\b|\bOF\b", u): return "PES 2021 OF"
        if re.search(r"\bPATCH\b|\bFL26\b|\bFL 2026\b|\bFL27\b|\bFL 2027\b|\bFOOTBALL LIFE\b", u): return "PES 2021 PATCH"
        if re.search(r"\bPACKS?\b", u): return "PES 2021 PACKS INCLUDE"
        return "PES 2021 MOD"
    if game == "PES 2017":
        if re.search(r"\bFACES?\b|\bFACEPACK\b", u): return "PES 2017 Faces"
        if re.search(r"\bKITS?\b|\bKITPACK\b", u): return "PES 2017 Kits"
        if re.search(r"\bSTADIUMS?\b|\bSTADIO\b", u): return "PES 2017 Stadium"
        if re.search(r"\bBOOTS?\b", u): return "PES 2017 Boots"
        if re.search(r"\bBALLS?\b|\bBALLSERVER\b", u): return "PES 2017 BALL"
        if re.search(r"\bSCOREBOARDS?\b", u): return "PES 2017 Scoreboards"
        if re.search(r"\bADBOARDS?\b", u): return "PES 2017 Adboards"
        if re.search(r"\bTOOLS?\b|\bEDITOR\b", u): return "PES 2017 Tools"
        if re.search(r"\bOPTION FILE\b", u): return "PES 2017 OF"
        if re.search(r"\bPATCH\b", u): return "PES 2017 Patch"
        return "PES 2017 Mod"
    if game == "PES 2016":
        if "FACE" in u: return "PES 2016 Faces"
        if "STADIUM" in u: return "PES 2016 Stadiums"
        if "SCOREBOARD" in u: return "PES 2016 Scoreboards"
        if "OPTION FILE" in u: return "PES 2016 OF"
        return "PES 2016 Patch"
    if game == "PES 2013":
        if "FACE" in u: return "PES 2013 FACES"
        if "KIT" in u: return "PES 2013 Kits"
        if "STADIUM" in u: return "PES 2013 Stadium"
        if "BOOT" in u: return "PES 2013 Boots"
        if "BALL" in u: return "PES 2013 Ball"
        if "SCOREBOARD" in u: return "PES 2013 Scoreboards"
        if "ADBOARD" in u: return "PES 2013 Adboards"
        if "OPTION FILE" in u: return "PES 2013 OF"
        return "PES 2013 Patch"
    if game == "PES 6":
        if "FACE" in u: return "PES 6 Faces"
        if "KIT" in u: return "PES 6 Kits"
        if "STADIUM" in u: return "PES 6 Stadium"
        if "BOOT" in u: return "PES 6 Boots"
        if "BALL" in u: return "PES 6 Balls"
        if "SCOREBOARD" in u: return "PES 6 Scoreboard"
        if "ADBOARD" in u: return "PES 6 Adboards"
        if "EDITOR" in u or "TOOL" in u: return "PES 6 Tools"
        if "OPTION FILE" in u: return "PES 6 OF"
        return "PES 6 Patch"
    if game.startswith(("EA FC", "FIFA")):
        if re.search(r"\bFACES?\b|\bFACEPACK\b", u): return f"{game} Faces"
        if re.search(r"\bKITS?\b|\bKITPACK\b|\bJERSEYS?\b", u): return f"{game} Kits"
        if re.search(r"\bSTADIUMS?\b|\bARENAS?\b|\bTURF\b", u): return f"{game} Stadiums"
        if re.search(r"\bBOOTS?\b|\bGLOVES?\b", u): return f"{game} Boots"
        if re.search(r"\bBALLS?\b", u): return f"{game} Balls"
        if re.search(r"\bPATCH\b|\bSQUAD\b|\bTU\d+\b", u): return f"{game} Patch"
        return f"{game} Mods"
    return game

def extract_images(body_html, thumb_raw):
    imgs = []
    seen_keys = set()
    bad_tokens = (
        "favicon", "avatar", "gravatar", "logo", "button", "emoji",
        "s.w.org", "pes-patch.com", "badge", "paypal", "ko-fi",
        "patreon", "youtube", "adsbygoogle", "doubleclick", "1x1",
        "pixel", "icon", "flag", "share", "download-btn", "btn-",
        "discord", "telegram", "facebook", "twitter", "instagram",
    )
    # Capture ALL genuine content screenshots (up to 12 per article)
    raw_srcs = re.findall(r"<img[^>]+(?:src|data-src|data-lazy-src)=['\"]((?:https?:)?//[^'\"]+)['\"]", body_html or "", re.I)
    for m in raw_srcs:
        m = html.unescape(m).strip()
        if m.startswith("//"):
            m = "https:" + m
        low = m.lower()
        if any(bad in low for bad in bad_tokens):
            continue
        if low.endswith(".svg") or low.endswith(".gif"):
            continue
        # Skip tiny WordPress/Blogger thumbnail sizing hints
        if re.search(r"-(?:16|24|32|48|50|64|72|96|100|120|150)x\d+\.", low):
            continue
        u = upgrade_blogger_img(m)
        if not u:
            continue
        # Normalize Blogger/WP sizing suffix for clean dedupe
        dedupe_key = re.sub(r"\?.*$", "", re.sub(r"/s\d+(-[a-zA-Z0-9-]+)?/", "/s/", u)).lower()
        if dedupe_key in seen_keys:
            continue
        seen_keys.add(dedupe_key)
        imgs.append(u)
        if len(imgs) >= 12:
            break
    if not imgs and thumb_raw:
        u = upgrade_blogger_img(thumb_raw)
        if u and not any(bad in u.lower() for bad in bad_tokens):
            imgs.append(u)
    return imgs

_HOST_DISPLAY = {
    "mediafire": "MediaFire",
    "mega": "MEGA",
    "modsfire": "ModsFire",
    "sharemods": "ShareMods",
    "drive": "Google Drive",
    "pixeldrain": "Pixeldrain",
    "gofile": "Gofile",
    "1fichier": "1fichier",
    "modsbase": "ModsBase",
    "uploadrar": "UploadRar",
    "file-upload": "File-Upload",
    "usersdrive": "UsersDrive",
    "workupload": "WorkUpload",
    "qiwi": "Qiwi",
    "terabox": "TeraBox",
    "katfile": "KatFile",
}

_BARE_LABEL_RE = re.compile(
    r"^(?:download(?:\s+now|\s+here|\s+link)?|here|link|click\s+here|mirror|direct|"
    r"mediafire|mega(?:\.nz)?|gdrive|google\s*drive|drive|sharemods|modsfire|"
    r"pixeldrain|gofile|1fichier|modsbase|uploadrar|file-upload|usersdrive|"
    r"workupload|qiwi|terabox|katfile|zippyshare)$",
    re.I,
)

def _pretty_host(url):
    net = urllib.parse.urlparse(url).netloc.lower().replace("www.", "")
    key = net.split(".")[0]
    return _HOST_DISPLAY.get(key, key.title())

def _extract_part_tag(text):
    m = re.search(r"\bpart[._\-\s]*0*(\d{1,2})\b", text or "", re.I)
    if m:
        return f"Part {int(m.group(1)):02d}", int(m.group(1))
    return "", None

def _has_incomplete_parts(dl_items):
    parts = set()
    for d in dl_items or []:
        _, pnum = _extract_part_tag(f"{d.get('url', '')} {d.get('label', '')}")
        if pnum is not None:
            parts.add(pnum)
    return bool(parts and min(parts) > 1 and 1 not in parts)

def _clean_dl_label(raw_label, url, idx):
    host = _pretty_host(url)
    lbl = clean_text(raw_label or "")
    lbl = re.sub(r"\bsponsored\b", "", lbl, flags=re.I).strip(" -:|•»►()")
    lbl = re.sub(r"^(?:click\s+here\s+to\s+|link\s*:\s*)", "", lbl, flags=re.I).strip(" -:|•»►")

    # Check if label already carries a Part XX number + host (e.g. "Part 3 MediaFire")
    part_tag, _ = _extract_part_tag(f"{lbl} {url}")
    if not lbl or re.match(r"^https?://", lbl, re.I) or len(lbl) > 48:
        return f"{part_tag} · {host}" if part_tag else f"Part {idx:02d} · {host}"

    if re.match(r"^(?:download|download\s+now|here|link|click\s+here|mirror|direct)$", lbl, re.I):
        return f"{part_tag} · {host}" if part_tag else f"Download Part {idx} ({host})"

    if re.match(r"^(?:mediafire|mega(?:\.nz)?|gdrive|google\s*drive|drive|sharemods|modsfire|pixeldrain|gofile|1fichier|modsbase|uploadrar|file-upload|usersdrive|workupload|qiwi|terabox|katfile|zippyshare)$", lbl, re.I):
        return f"{part_tag} · {host}" if part_tag else host

    if part_tag and re.match(rf"^{re.escape(part_tag)}\s+{re.escape(host)}$", re.sub(r"\bpart\s*0*(\d+)\b", lambda m: f"Part {int(m.group(1)):02d}", lbl, flags=re.I), re.I):
        return f"{part_tag} · {host}"

    if part_tag and not re.search(r"\bpart\b", lbl, re.I):
        return f"{part_tag} · {lbl} ({host})" if host.lower() not in lbl.lower() else f"{part_tag} · {lbl}"

    # Append host only if host name not already inside label
    if host.lower() not in lbl.lower():
        return f"{lbl} ({host})"
    return lbl

def extract_download_links(body_html, fallback_page_url):
    raw_html = html.unescape(body_html or "")
    direct = []
    mirrors = []
    seen = set()

    # Pass 1: parse full <a ...> tags to preserve aria-label/title (e.g. SmokePatch "Part 3 MediaFire")
    for attrs, inner in re.findall(r"<a\b([^>]*)>(.*?)</a>", raw_html, re.I | re.S):
        href_m = re.search(r"href=['\"](https?://[^'\"]+)['\"]", attrs, re.I)
        if not href_m:
            continue
        u = href_m.group(1).rstrip(").,;\"'")
        if "wp-content" in u.lower() or u in seen:
            continue
        lbl = clean_text(inner)
        if not lbl or _BARE_LABEL_RE.match(lbl):
            aria_m = re.search(r"aria-label=['\"]([^'\"]+)['\"]", attrs, re.I)
            title_m = re.search(r"title=['\"]([^'\"]+)['\"]", attrs, re.I)
            alt_lbl = clean_text((aria_m.group(1) if aria_m else "") or (title_m.group(1) if title_m else ""))
            alt_lbl = re.sub(r"\bsponsored\b", "", alt_lbl, flags=re.I).strip()
            if alt_lbl:
                lbl = alt_lbl
        if DIRECT_HOST_RE.match(u):
            seen.add(u)
            direct.append({"url": u, "label": lbl})
        elif MIRROR_LINK_RE.match(u):
            seen.add(u)
            mirrors.append({"url": u, "label": lbl})

    # Pass 2: catch bare URLs not wrapped inside <a> tags
    for u in DIRECT_HOST_RE.findall(raw_html):
        u = u.rstrip(").,;\"'")
        if "wp-content" in u.lower() or u in seen:
            continue
        seen.add(u)
        direct.append({"url": u, "label": ""})
    if not direct:
        for u in MIRROR_LINK_RE.findall(raw_html):
            u = u.rstrip(").,;\"'")
            if u not in seen:
                seen.add(u)
                mirrors.append({"url": u, "label": ""})

    if direct:
        # Normalize bare host labels paired right after a Part XX link (e.g. MEGA mirror with opaque ID)
        last_part_tag = ""
        for d in direct:
            pt, _ = _extract_part_tag(f"{d.get('label', '')} {d.get('url', '')}")
            if pt:
                last_part_tag = pt
            elif last_part_tag and _BARE_LABEL_RE.match(clean_text(d.get("label", ""))):
                host = _pretty_host(d["url"])
                d["label"] = f"{last_part_tag} · {host}"
        return direct[:20], "direct"
    if mirrors:
        return mirrors[:12], "mirror"
    return [{"url": fallback_page_url, "label": "Download Now"}], "page"

_SOURCE_BLOG_RE = re.compile(
    r"\b(?:kazemario(?:\s+evolution)?|pes\s*modding|ultigamerz|pes-files(?:\.com)?|"
    r"pespatchs(?:\.com)?|tauvic99(?:\.com)?|pesoccerworld(?:\.com)?|pesfooty|"
    r"blogspot(?:\.com)?|wordpress(?:\.com)?)\b",
    re.I,
)
_DONATE_PREFIX_RE = re.compile(r"\b(?:https?://)?(?:www\.)?(?:paypal\.?me|ko-fi\.com|patreon\.com|buymeacoffee\.com)/", re.I)

def extract_credits(body_html, title):
    raw = re.sub(r"<br\s*/?>|</p>|</li>|</h[1-6]>|</div>", "\n", body_html or "", flags=re.I)
    raw = html.unescape(re.sub(r"<[^>]+>", " ", raw)).replace("\xa0", " ")
    lines = [re.sub(r"\s+", " ", ln).strip() for ln in raw.splitlines()]
    lines = [ln for ln in lines if ln]

    credit_hdr_re = re.compile(
        r"^(?:(?:special\s+)?thanks(?:\s+to)?|(?:credits?|credit)(?:\s*(?:&|and)\s*thanks(?:\s+to)?|\s+to)?|"
        r"author|creator|modder|facemaker|kitmaker|stadium\s*maker|ballmaker|bootmaker|"
        r"created\s+by|made\s+by|patch\s+by|tool\s+by|converted\s+by|updated\s+by|presented\s+by)\s*:?\s*",
        re.I,
    )
    found = []
    # Pattern 1: "Credits:" / "Credits & Thanks To" / "Facemaker:" / "Created by:" etc.
    for i, ln in enumerate(lines):
        if credit_hdr_re.match(ln):
            after = credit_hdr_re.sub("", ln).strip()
            if after and not re.search(r"(found missing|wrong credits|report to|contact us|fanpage|dmca|download|https?://)", after, re.I):
                found.append(after[:140])
            # Also check next 1-3 short lines for bullet lists: Creator: X / Base Game: Y
            for nxt in lines[i + 1 : i + 4]:
                if re.search(r"^(?:found missing|download|click|\*|note|if you are|share|follow|https?://|method\s*\d|how to install|installation)", nxt, re.I):
                    break
                if re.search(r"^(?:creator|author|modder|facemaker|kitmaker|stadium\s*maker|ballmaker|bootmaker|base\s*game|thanks|by|made by|created by|converted)", nxt, re.I) or (len(nxt) <= 70 and not after):
                    if not _SOURCE_BLOG_RE.search(nxt) and not re.search(r"\bcomment\b", nxt, re.I):
                        found.append(nxt[:120])
            if found:
                break

    # Deduplicate & clean donation URLs / source blog mentions
    cleaned = []
    for f in found:
        f = re.sub(r"^s\s*:\s*", "", f.strip(" •-*|"), flags=re.I).strip()
        f = _DONATE_PREFIX_RE.sub("", f)
        f = _SOURCE_BLOG_RE.sub("", f).strip(" ,•-|")
        if f and f.lower() not in [c.lower() for c in cleaned] and len(f) <= 130:
            cleaned.append(f)
    if cleaned:
        return " • ".join(cleaned[:3])

    # Fallback: parse explicit modder credit phrase from title or first lines of body
    head_text = "\n".join([title or ""] + lines[:6])
    for pat in (
        r"\b(?:created\s+by|made\s+by|converted\s+by|presented\s+by|patch\s+by|tool\s+by|facemaker|kitmaker|stadium\s*maker)\s*:?\s+([A-Za-z0-9_.'\-& ]{2,40})",
        r"\bmade\s+([A-Za-z0-9_.'\-]{3,32})",
        r"\bby\s+([A-Za-z0-9_.'\- ]{2,34})",
    ):
        m = re.search(pat, head_text, re.I)
        if m:
            cand = _SOURCE_BLOG_RE.sub("", m.group(1)).strip(" -•|.,")
            cand = re.split(r"\b(?:for|with|from|version|update|patch|mod|pes|fifa|efootball|fl\s*2\d)\b", cand, maxsplit=1, flags=re.I)[0].strip(" -•|.,")
            if 2 <= len(cand) <= 36 and not re.match(r"^(?:the|a|an|this|our|me|us|you|konami)$", cand, re.I):
                return cand
    return "Original Modder / Facemaker • Base Game by KONAMI"

def extract_real_install_steps(body_html):
    # Extract genuine <ol>/<ul><li> steps right after "How to Install" or "Installation" heading
    raw = body_html or ""
    m = re.search(r"(?:how to install|installation(?:\s+instructions|\s+guide)?)[^<]{0,80}</(?:h[1-6]|p|strong|b|div)>(.{20,2600})", raw, re.I | re.S)
    if not m:
        return []
    chunk = m.group(1)
    # Stop before Credits / Download / Thanks heading
    stop = re.search(r"<(?:h[1-6]|strong|b)[^>]*>\s*(?:credits?|thanks|download|notes?\s*:|found missing)", chunk, re.I)
    if stop:
        chunk = chunk[:stop.start()]
    steps = []
    for li in re.findall(r"<li[^>]*>(.*?)</li>", chunk, re.I | re.S):
        tx = clean_text(li)
        if 8 <= len(tx) <= 220 and not re.search(r"(tutorial video|see this|click here|download\s+from|kazemario|pesmodding|ultigamerz)", tx, re.I):
            steps.append(tx)
        if len(steps) >= 8:
            break
    if len(steps) >= 2:
        return steps
    return []

def fallback_install_steps(game, sublabel):
    sl = (sublabel or "").upper()
    if game == "eFootball 2027":
        return [
            "Download all required parts and extract them with WinRAR or 7-Zip.",
            "Back up your original eFootball folder before overwriting files.",
            r"Copy the extracted files into your main Steam/Windows Store eFootball directory (e.g. eFootball\pak for .pak mods).",
            "Verify game version compatibility, then launch eFootball 2027.",
        ]
    if game == "SP Football Life":
        return [
            "Download all required parts and extract them using WinRAR or 7-Zip.",
            r"Copy the extracted folders into your SP Football Life directory (e.g. SiderAddons\livecpk or SiderAddons\content).",
            r"Register any new livecpk/lua module inside SiderAddons\sider.ini if required.",
            "Launch SP Football Life via FL_2026/FL_2027 launcher (or sider.exe) and enjoy!",
        ]
    if game == "PES 2021":
        if "FACES" in sl:
            return [
                "Extract the downloaded facepack archive with WinRAR or 7-Zip.",
                r"Copy the face folders to sider\livecpk\Faces\Asset\model\character\face\real (or pack into CPK for download folder).",
                r'Add cpk.root = ".\livecpk\Faces" inside your sider.ini (if not enabled yet).',
                "Launch PES 2021 / SP Football Life via sider.exe and enjoy!",
            ]
        if "KITS" in sl:
            return [
                "Extract the downloaded kitpack archive.",
                r"PC (Sider): copy kit folders into sider\content\kit-server and update map.txt.",
                "PS4 / PS5: copy WEPES folder to USB and import via Edit Mode → Import Team.",
                "Save Edit Data and check the updated jerseys in-game.",
            ]
        return [
            "Extract the downloaded archive using WinRAR or 7-Zip.",
            "Copy the Sider/content files into your eFootball PES 2021 (or Football Life) folder.",
            r"Copy EDIT00000000 into Documents\KONAMI\eFootball PES 2021 SEASON UPDATE\{USER_ID}\save.",
            "Launch via sider.exe (or import WEPES on console).",
        ]
    if game in ("PES 2017", "PES 2016"):
        yr = game[-4:]
        return [
            "Extract the downloaded archive with WinRAR or 7-Zip.",
            rf"Copy the .cpk file(s) into your {game}\download folder.",
            "Open DpFileList Generator as Administrator, check the new CPK files, and click Generate DpFileList.bin.",
            rf"Copy EDIT00000000 (if included) into Documents\KONAMI\Pro Evolution Soccer {yr}\save.",
        ]
    if game == "PES 2013":
        if "FACE" in sl:
            return [
                "Extract the downloaded face/hair archive.",
                r"Copy the .bin files into kitserver13\GDB\faces.",
                "Map the exact player ID inside map.txt matching your patch database.",
                "Save map.txt and launch PES 2013.",
            ]
        return [
            "Back up your save folder and ensure a clean PES 2013 installation.",
            "Extract all parts and copy files into your PES 2013 folder / kitserver13 GDB.",
            r"Copy EDIT.bin into Documents\KONAMI\Pro Evolution Soccer 2013\save.",
            "Launch via the patch selector / pes2013.exe.",
        ]
    if game.startswith("EA FC"):
        return [
            "Download and extract the mod archive using WinRAR or 7-Zip.",
            f"Back up your original {game} save/Squad file before applying changes.",
            "Open FIFA Mod Manager (or Live Editor) and import the .fifamod file(s).",
            f"Enable the mod in the priority list, click Launch, and enjoy {game}!",
        ]
    if game.startswith("FIFA"):
        return [
            "Download and extract the archive using WinRAR or 7-Zip.",
            f"PC: import via FIFA Mod Manager / Frosty Mod Manager (or copy legacy files to {game} folder & regenerate BH).",
            "Android (if mobile mod): extract DATA/OBB to Android/data or Android/obb accordingly.",
            f"Back up your squads/saves and launch {game}.",
        ]
    return [
        "Extract the downloaded archive using WinRAR or 7-Zip.",
        r"Copy the files into your PES 6 kitserver\GDB directory (balls/faces/uni/stadiums) and update map.txt.",
        r"Copy the Option File (if included) into Documents\KONAMI\Pro Evolution Soccer 6\save\folder1.",
        "Launch PES 6 and enjoy!",
    ]

def load_seen(state_file=STATE_FILE):
    if os.path.exists(state_file):
        try:
            with open(state_file, "r", encoding="utf-8") as f:
                return set(json.load(f))
        except Exception:
            return set()
    return set()

def save_seen(seen, state_file=STATE_FILE):
    os.makedirs(os.path.dirname(state_file) or ".", exist_ok=True)
    with open(state_file, "w", encoding="utf-8") as f:
        json.dump(sorted(seen), f, indent=2)

TITLE_FILLER_RE = re.compile(
    r"\b(?:download|free|new|for|by|the|and|with|update|updated|latest|official|"
    r"edition|release|version|convert|converted|fixed|fix|all|working|tested)\b",
    re.I,
)

def normalize_title_tokens(game, title):
    raw = re.sub(r"[^a-z0-9]+", " ", (title or "").lower()).strip()
    game_norm = re.sub(r"[^a-z0-9]+", " ", (game or "").lower()).strip()
    for tok in game_norm.split():
        raw = re.sub(rf"\b{re.escape(tok)}\b", " ", raw)
    raw = TITLE_FILLER_RE.sub(" ", raw)
    tokens = [t for t in raw.split() if len(t) > 1 or t.isdigit()]
    return tokens

def title_fingerprint(game, title):
    gslug = re.sub(r"[^a-z0-9]+", "-", (game or "other").lower()).strip("-")
    toks = sorted(set(normalize_title_tokens(game, title)))
    if not toks:
        return ""
    return f"title:{gslug}:{' '.join(toks)}"

def canon_dl_url(url):
    if not url:
        return ""
    try:
        pu = urllib.parse.urlparse(url.strip())
    except Exception:
        return ""
    host = pu.netloc.lower().replace("www.", "")
    path = pu.path.rstrip("/")
    # Keep Google Drive ?id= if present
    qs = urllib.parse.parse_qs(pu.query)
    if "drive.google.com" in host and qs.get("id"):
        return f"dl:{host}/id/{qs['id'][0]}"
    if not host or len(path) < 6:
        return ""
    return f"dl:{host}{path.lower()}"

def is_fuzzy_title_dup(tokens, accepted_token_sets):
    if len(tokens) < 3:
        return False
    tset = set(tokens)
    tstr = " ".join(sorted(tset))
    for prev_set, prev_str in accepted_token_sets:
        if len(prev_set) < 3:
            continue
        inter = len(tset & prev_set)
        union = len(tset | prev_set)
        if union > 0 and (inter / union) >= 0.80:
            return True
        if difflib.SequenceMatcher(None, tstr, prev_str).ratio() >= 0.88:
            return True
    return False

def dedupe_cross_site(items, seen):
    """Keep only the single richest version of each mod across all websites."""
    rank = {"direct": 0, "mirror": 1, "page": 2}
    # Best quality first: direct link, more screenshots, more download parts, fresher date
    ordered = sorted(
        items,
        key=lambda x: (
            rank.get(x["dl_kind"], 2),
            -len(x.get("images", [])),
            -len(x.get("dl_items", [])),
            -int(re.sub(r"\D", "", x.get("published", "")) or "0"),
        ),
    )
    seen_titles = {s for s in seen if s.startswith("title:")}
    seen_dls = {s for s in seen if s.startswith("dl:")}
    # Seed fuzzy lookup from historical saved title fingerprints
    accepted_by_game = {}
    for s in seen_titles:
        parts = s.split(":", 2)
        if len(parts) == 3:
            gkey, tstr = parts[1], parts[2]
            accepted_by_game.setdefault(gkey, []).append((set(tstr.split()), tstr))

    kept = []
    skipped_dups = 0
    for it in ordered:
        tfp = title_fingerprint(it.get("game", ""), it.get("title", ""))
        gslug = re.sub(r"[^a-z0-9]+", "-", (it.get("game", "") or "other").lower()).strip("-")
        toks = normalize_title_tokens(it.get("game", ""), it.get("title", ""))
        dl_fps = [canon_dl_url(d["url"]) for d in it.get("dl_items", [])]
        dl_fps = [fp for fp in dl_fps if fp]

        if (tfp and tfp in seen_titles) or any(fp in seen_dls for fp in dl_fps):
            skipped_dups += 1
            continue
        if is_fuzzy_title_dup(toks, accepted_by_game.get(gslug, [])):
            skipped_dups += 1
            continue

        if tfp:
            seen_titles.add(tfp)
            accepted_by_game.setdefault(gslug, []).append((set(toks), " ".join(sorted(set(toks)))))
        for fp in dl_fps:
            seen_dls.add(fp)
        kept.append(it)
    return kept, skipped_dups

def extract_intro(body_html, title):
    raw = re.sub(r"<(?:script|style)[^>]*>.*?</(?:script|style)>", " ", body_html or "", flags=re.I | re.S)
    stop = re.search(r"<(?:h[1-6]|strong|b)[^>]*>\s*(?:how to install|installation|credits?|download\s+link|features?\s*:|main\s+features?)", raw, re.I)
    chunk = raw[:stop.start()] if stop and stop.start() > 60 else raw
    tx = clean_text(chunk)
    tx = re.sub(r"^(?:Download|Credits?:?)\s+", "", tx, flags=re.I)
    tx = re.sub(r"\bDOWNLOAD\b\s*", " ", tx, flags=re.I)
    tx = re.sub(r"\s+", " ", tx).strip()
    tx = _sanitize_adsense_text(tx)
    if len(tx) > 460:
        tx = tx[:457].rsplit(" ", 1)[0] + "..."
    return tx or f"Download the latest {title} update with all preview screenshots, full features, installation guide, and verified modder credits."

def extract_features(body_html):
    raw = re.sub(r"<(?:script|style)[^>]*>.*?</(?:script|style)>", " ", body_html or "", flags=re.I | re.S)
    stop = re.search(r"<(?:h[1-6]|strong|b)[^>]*>\s*(?:how to install|installation|credits?|download\s+link|found missing)", raw, re.I)
    chunk = raw[:stop.start()] if stop else raw
    feats = []
    seen = set()
    for li in re.findall(r"<li[^>]*>(.*?)</li>", chunk, re.I | re.S):
        tx = clean_text(li)
        if not (5 <= len(tx) <= 180):
            continue
        if re.search(r"(https?://|kazemario|pesmodding|ultigamerz|pes-files|pespatchs|pesoccerworld|follow us|subscribe|join telegram|click here|download\s+from|tutorial video)", tx, re.I):
            continue
        k = tx.lower()
        if k not in seen:
            seen.add(k)
            feats.append(tx)
        if len(feats) >= 12:
            break
    return feats

def fetch_feed(site_name, base_url, label, limit):
    enc = urllib.parse.quote(label)
    url = f"{base_url}/feeds/posts/default" + (f"/-/{enc}" if label else "") + f"?alt=json&max-results={limit}"
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
    items = []
    try:
        with urllib.request.urlopen(req, timeout=20) as r:
            data = json.loads(r.read().decode("utf-8"))
        for e in data.get("feed", {}).get("entry", []):
            title = (e.get("title", {}).get("$t") or "").strip()
            link = next((l["href"] for l in e.get("link", []) if l.get("rel") == "alternate"), "")
            body_html = e.get("content", {}).get("$t", "")
            pub = (e.get("published", {}).get("$t") or "")[:10]
            thumb_raw = e.get("media$thumbnail", {}).get("url", "")
            if not title or not link or _ADSENSE_UNSAFE_RE.search(title):
                continue
            if re.search(r"\b(how .+ work|how to enable|guide:|review:|top \d+ tips)\b", title, re.I) or _ADSENSE_UNSAFE_RE.search(title):
                continue
            game = detect_game(title, label)
            if not game:
                continue
            imgs = extract_images(body_html, thumb_raw)
            if not imgs:
                continue # Skip posts without real preview screenshots!
            sub = detect_sublabel(game, title)
            dl_items, dl_kind = extract_download_links(body_html, link)
            if dl_kind != "direct" or _has_incomplete_parts(dl_items):
                continue # Strictly require complete direct file host links (skip missing Part 1 packs!)
            credits = extract_credits(body_html, title)
            steps = extract_real_install_steps(body_html) or fallback_install_steps(game, sub)
            intro = extract_intro(body_html, title)
            features = extract_features(body_html)
            items.append({
                "title": title,
                "url": link,
                "images": imgs,
                "dl_items": dl_items,
                "dl_kind": dl_kind,
                "credits": credits,
                "steps": steps,
                "features": features,
                "intro": intro,
                "published": pub or "2026-12-25",
                "game": game,
                "sublabel": sub,
            })
    except Exception as ex:
        print(f"  [SKIP] {site_name} [{label or 'LATEST'}]: {ex}")
    return items

def fetch_wp_rss(site_name, feed_url, max_pages):
    ns_c = {"content": "http://purl.org/rss/1.0/modules/content/"}
    items = []
    for pg in range(1, max_pages + 1):
        url = feed_url if pg == 1 else f"{feed_url}?paged={pg}"
        req = urllib.request.Request(url, headers=HEADERS)
        try:
            with urllib.request.urlopen(req, timeout=15) as r:
                body = r.read().decode("utf-8", "ignore")
            root = ET.fromstring(body)
            entries = root.findall(".//item")
            if not entries:
                break
            for e in entries:
                title = (e.findtext("title") or "").strip()
                link = (e.findtext("link") or "").strip()
                body_html = e.findtext("content:encoded", "", ns_c) or e.findtext("description") or ""
                pub_raw = (e.findtext("pubDate") or "").strip()
                try:
                    pub = parsedate_to_datetime(pub_raw).strftime("%Y-%m-%d")
                except Exception:
                    pub = "2026-12-25"
                if not title or not link:
                    continue
                if re.search(r"\b(how .+ work|how to enable|guide:|review:|top \d+ tips)\b", title, re.I) or _ADSENSE_UNSAFE_RE.search(title):
                    continue
                game = detect_game(title, "")
                if not game:
                    continue
                imgs = extract_images(body_html, "")
                if not imgs:
                    continue
                sub = detect_sublabel(game, title)
                dl_items, dl_kind = extract_download_links(body_html, link)
                if dl_kind != "direct" or _has_incomplete_parts(dl_items):
                    continue # Strictly require complete direct file host links (skip missing Part 1 packs!)
                credits = extract_credits(body_html, title)
                if "Original Modder / Facemaker" in credits and site_name == "SmokePatch":
                    credits = "SmokePatch"
                steps = extract_real_install_steps(body_html) or fallback_install_steps(game, sub)
                intro = extract_intro(body_html, title)
                features = extract_features(body_html)
                items.append({
                    "title": title,
                    "url": link,
                    "images": imgs,
                    "dl_items": dl_items,
                    "dl_kind": dl_kind,
                    "credits": credits,
                    "steps": steps,
                    "features": features,
                    "intro": intro,
                    "published": pub,
                    "game": game,
                    "sublabel": sub,
                })
        except Exception as ex:
            if pg == 1:
                print(f"  [SKIP] {site_name} RSS: {ex}")
            break
    return items

def fetch_atom_feed(site_name, feed_url):
    ns_a = {"a": "http://www.w3.org/2005/Atom"}
    items = []
    req = urllib.request.Request(feed_url, headers=HEADERS)
    try:
        with urllib.request.urlopen(req, timeout=15) as r:
            body = r.read().decode("utf-8", "ignore")
        root = ET.fromstring(body)
        for e in root.findall("a:entry", ns_a):
            raw_title = clean_text(e.findtext("a:title", "", ns_a))
            title = re.sub(r"^.*?[•|]\s*(?:Re:\s*)?", "", raw_title).strip()
            link_el = e.find("a:link", ns_a)
            link = (link_el.attrib.get("href", "") if link_el is not None else "").strip()
            body_html = e.findtext("a:content", "", ns_a)
            cat_el = e.find("a:category", ns_a)
            cat_lbl = (cat_el.attrib.get("label", "") if cat_el is not None else "").strip()
            pub_raw = (e.findtext("a:published", "", ns_a) or e.findtext("a:updated", "", ns_a) or "").strip()
            pub = pub_raw[:10] if len(pub_raw) >= 10 else "2026-12-25"
            if not title or not link or _ADSENSE_UNSAFE_RE.search(title):
                continue
            game = detect_game(title, cat_lbl)
            if not game:
                continue
            imgs = extract_images(body_html, "")
            dl_items, dl_kind = extract_download_links(body_html, link)
            if dl_kind != "direct" or not imgs or _has_incomplete_parts(dl_items):
                continue
            sub = detect_sublabel(game, title)
            credits = extract_credits(body_html, title)
            steps = extract_real_install_steps(body_html) or fallback_install_steps(game, sub)
            intro = extract_intro(body_html, title)
            features = extract_features(body_html)
            items.append({
                "title": title,
                "url": link,
                "images": imgs,
                "dl_items": dl_items,
                "dl_kind": dl_kind,
                "credits": credits,
                "steps": steps,
                "features": features,
                "intro": intro,
                "published": pub,
                "game": game,
                "sublabel": sub,
            })
    except Exception as ex:
        print(f"  [SKIP] {site_name} Atom: {ex}")
    return items

def _canon_page_url(u):
    if not u:
        return ""
    p = urllib.parse.urlparse(u.strip())
    host = p.netloc.lower().removeprefix("www.")
    path = re.sub(r"/+$", "", p.path.lower())
    if path.endswith("/viewtopic.php") and p.query:
        qs = urllib.parse.parse_qs(p.query)
        pid = (qs.get("p") or qs.get("t") or [""])[0]
        if pid:
            return f"{host}{path}?id={pid}"
    return f"{host}{path}"

def make_numeric_post_id(seed_str, used_ids):
    h = int(hashlib.sha256(seed_str.encode("utf-8")).hexdigest()[:15], 16)
    num = str(10**17 + (h % (8 * 10**17)))
    while num in used_ids:
        h += 1
        num = str(10**17 + (h % (8 * 10**17)))
    used_ids.add(num)
    return num

def _render_download_rows(dl_items):
    """Render 1 clean stacked row per Part / file with aligned mirror buttons."""
    if len(dl_items) == 1:
        return f"<p><a class='ka-dl-btn' href='{escape(dl_items[0]['url'])}' rel='nofollow noopener' target='_blank'>Download Now</a></p>"

    groups = []
    group_idx = {}
    for idx, d in enumerate(dl_items, 1):
        url = d["url"]
        host = _pretty_host(url)
        full_lbl = _clean_dl_label(d.get("label", ""), url, idx)
        part_tag, _ = _extract_part_tag(f"{full_lbl} {url}")
        if part_tag:
            row_key = part_tag.upper()
            row_title = part_tag
            btn_lbl = host
        else:
            # Strip trailing "(Host)" or "Host" so left column shows the clean file/item name and right button shows host
            clean_row = re.sub(rf"\s*\(\s*{re.escape(host)}\s*\)?\s*$", "", full_lbl, flags=re.I)
            clean_row = re.sub(rf"\s*[-·•|:]?\s*{re.escape(host)}\s*$", "", clean_row, flags=re.I).strip(" -·•|:()")
            if not clean_row or clean_row.lower() == host.lower():
                clean_row = f"Download Mirror {idx}" if len(dl_items) <= 3 else f"Part {idx:02d}"
            row_key = f"item:{idx}"
            row_title = clean_row
            btn_lbl = host

        if row_key not in group_idx:
            group_idx[row_key] = len(groups)
            groups.append((row_title, []))
        groups[group_idx[row_key]][1].append((url, btn_lbl))

    rows_html = []
    for r_idx, (row_title, links) in enumerate(groups):
        bg = "#f8fafc" if r_idx % 2 == 0 else "#ffffff"
        border = "border-bottom:1px solid #e2e8f0;" if r_idx < len(groups) - 1 else ""
        btns = []
        for b_idx, (u, b_lbl) in enumerate(links):
            is_primary = (r_idx == 0 and b_idx == 0)
            btn_bg = "#dc4c3e" if is_primary else "#0f172a"
            btns.append(
                f"<a href='{escape(u)}' rel='nofollow noopener' target='_blank' "
                f"style='display:inline-flex;align-items:center;justify-content:center;min-width:96px;"
                f"padding:7px 14px;border-radius:7px;background:{btn_bg};color:#ffffff;"
                f"font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap;"
                f"box-shadow:0 1px 2px rgba(15,23,42,.12);'>{escape(b_lbl)}</a>"
            )
        rows_html.append(
            f"<div style='display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;"
            f"gap:8px 12px;padding:10px 14px;background:{bg};{border}'>"
            f"<span style='font-size:14px;font-weight:700;color:#0f172a;'>{escape(row_title)}</span>"
            f"<div style='display:flex;flex-wrap:wrap;gap:8px;'>{''.join(btns)}</div>"
            f"</div>"
        )
    return (
        "<div style='border:1px solid #cbd5e1;border-radius:10px;overflow:hidden;margin:12px 0 18px;'>"
        + "".join(rows_html)
        + "</div>"
    )

def render_entry(it, ts, numeric_id):
    imgs_html = "".join(
        f"<div class='separator' style='clear: both; text-align: center; margin: 12px 0 16px;'>"
        f"<a href='{escape(u)}' rel='noopener' target='_blank'>"
        f"<img alt='{escape(it['title'])} preview {idx}' border='0' loading='lazy' referrerpolicy='no-referrer' src='{escape(u)}' "
        f"style='max-width:100%;height:auto;border-radius:10px;box-shadow:0 4px 14px rgba(15,23,42,.12);' />"
        f"</a></div>"
        for idx, u in enumerate(it["images"], 1)
    )
    steps_html = "".join(f"<li>{escape(_sanitize_adsense_text(st))}</li>" for st in it["steps"])
    feats = it.get("features") or []
    feats_html = (
        f"<h3>Features &amp; Details</h3><ul>"
        + "".join(f"<li>{escape(_sanitize_adsense_text(f))}</li>" for f in feats)
        + "</ul>"
        if feats else ""
    )
    dl_items = it["dl_items"]
    dl_html = _render_download_rows(dl_items)

    body = (
        f"<p>{escape(it['intro'])}</p>"
        f"{imgs_html}"
        f"{feats_html}"
        f"<h3>Release Information</h3>"
        f"<ul>"
        f"<li>Game Version: <strong>{escape(it['game'])}</strong></li>"
        f"<li>Category: <strong>{escape(it['sublabel'])}</strong></li>"
        f"<li>Updated: <strong>{escape(it['published'])}</strong></li>"
        f"<li>Preview Images: <strong>{len(it['images'])} screenshots</strong></li>"
        f"<li>Download Parts / Links: <strong>{len(dl_items)}</strong></li>"
        f"</ul>"
        f"<h3>How to Install</h3>"
        f"<ol>{steps_html}</ol>"
        f"<h3>Download Links</h3>"
        f"{dl_html}"
        f"<h3>Credits &amp; Thanks To</h3>"
        f"<p><strong>{escape(it['credits'])}</strong></p>"
    )
    extra_cats = []
    title_txt = it.get("title", "")
    is_fl_item = it["game"] == "SP Football Life" or bool(_FL_RE.search(title_txt))
    if is_fl_item:
        if it["game"] != "SP Football Life":
            extra_cats.append("SP Football Life")
        if _FL27_RE.search(title_txt):
            extra_cats.append("FL27")
        if _FL26_RE.search(title_txt):
            extra_cats.append("FL26")
    extra_xml = "".join(
        f'    <category scheme="http://www.blogger.com/atom/ns#" term="{escape(lbl)}"/>\n'
        for lbl in extra_cats
    )
    return (
        "  <entry>\n"
        f"    <id>tag:blogger.com,1999:blog-{BLOG_ID}.post-{numeric_id}</id>\n"
        f"    <published>{ts}</published>\n"
        f"    <updated>{ts}</updated>\n"
        '    <category scheme="http://schemas.google.com/g/2005#kind" term="http://schemas.google.com/blogger/2008/kind#post"/>\n'
        f'    <category scheme="http://www.blogger.com/atom/ns#" term="{escape(it["game"])}"/>\n'
        f'    <category scheme="http://www.blogger.com/atom/ns#" term="{escape(it["sublabel"])}"/>\n'
        f'{extra_xml}'
        f'    <title type="text">{escape(it["title"])}</title>\n'
        f'    <content type="html">{escape(body)}</content>\n'
        "    <author><name>Andro BLK</name></author>\n"
        "    <app:control><app:draft>no</app:draft></app:control>\n"
        "  </entry>"
    )

def write_xml(entries, out_path, updated_ts):
    doc = (
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:openSearch="http://a9.com/-/spec/opensearchrss/1.0/" xmlns:georss="http://www.georss.org/georss" xmlns:gd="http://schemas.google.com/g/2005" xmlns:thr="http://purl.org/syndication/thread/1.0" xmlns:app="http://www.w3.org/2007/app">\n'
        f'  <id>tag:blogger.com,1999:blog-{BLOG_ID}</id>\n'
        f'  <updated>{updated_ts}</updated>\n'
        f'  <title type="text">{escape(BLOG_TITLE)}</title>\n'
        '  <generator version="7.00" uri="http://www.blogger.com">Blogger</generator>\n'
        + "\n".join(entries)
        + "\n</feed>"
    )
    with open(out_path, "w", encoding="utf-8") as f:
        f.write(doc)
    ET.parse(out_path)

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--batch-size", type=int, default=20)
    ap.add_argument("--max-batches", type=int, default=20)
    ap.add_argument("--out-dir", default=os.path.expanduser("~/Desktop/EDYPatch-Stok-Harian"))
    ap.add_argument("--state-file", default=STATE_FILE)
    ap.add_argument("--reset-seen", action="store_true")
    args = ap.parse_args()

    out_dir = os.path.expanduser(args.out_dir)
    os.makedirs(out_dir, exist_ok=True)
    seen = set() if args.reset_seen else load_seen(args.state_file)
    collected = []
    seen_canon_pages = {_canon_page_url(s) for s in seen if s.startswith("http")}
    batch_urls = set()
    batch_canon_pages = set()

    print(f"Scanning {len(FEEDS)} Blogger feeds + {len(WP_RSS_FEEDS)} WordPress RSS feeds + {len(ATOM_FEEDS)} Atom feeds (ALL detail screenshots + direct DL + modder credits)...")
    for site_name, base_url, label, limit in FEEDS:
        rows = fetch_feed(site_name, base_url, label, limit)
        added = 0
        for r in rows:
            cp = _canon_page_url(r["url"])
            if r["url"] in seen or r["url"] in batch_urls or (cp and (cp in seen_canon_pages or cp in batch_canon_pages)):
                continue
            batch_urls.add(r["url"])
            if cp:
                batch_canon_pages.add(cp)
            collected.append(r)
            added += 1
        d_cnt = sum(1 for x in rows if x["dl_kind"] == "direct")
        print(f"  + {added:2d} new ({d_cnt:2d} direct DL) from {site_name} [{label or 'LATEST'}]")

    for site_name, feed_url, max_pages in WP_RSS_FEEDS:
        rows = fetch_wp_rss(site_name, feed_url, max_pages)
        added = 0
        for r in rows:
            cp = _canon_page_url(r["url"])
            if r["url"] in seen or r["url"] in batch_urls or (cp and (cp in seen_canon_pages or cp in batch_canon_pages)):
                continue
            batch_urls.add(r["url"])
            if cp:
                batch_canon_pages.add(cp)
            collected.append(r)
            added += 1
        d_cnt = sum(1 for x in rows if x["dl_kind"] == "direct")
        print(f"  + {added:2d} new ({d_cnt:2d} direct DL) from {site_name} [WP RSS x{max_pages}p]")

    for site_name, feed_url in ATOM_FEEDS:
        rows = fetch_atom_feed(site_name, feed_url)
        added = 0
        for r in rows:
            cp = _canon_page_url(r["url"])
            if r["url"] in seen or r["url"] in batch_urls or (cp and (cp in seen_canon_pages or cp in batch_canon_pages)):
                continue
            batch_urls.add(r["url"])
            if cp:
                batch_canon_pages.add(cp)
            collected.append(r)
            added += 1
        d_cnt = sum(1 for x in rows if x["dl_kind"] == "direct")
        print(f"  + {added:2d} new ({d_cnt:2d} direct DL) from {site_name} [Atom]")

    # Cross-site deduplication: if 1 mod appears on multiple sites (same title OR same download URL),
    # keep ONLY the single richest version (direct DL + most preview screenshots).
    collected, cross_dups = dedupe_cross_site(collected, seen)
    print(f"  -> Cross-site dedupe: {len(collected)} unique mods kept, {cross_dups} duplicate copies removed.")

    # Sort inside each game: direct download links first, then freshest published date!
    by_game = {}
    for item in collected:
        by_game.setdefault(item["game"], []).append(item)
    rank = {"direct": 0, "mirror": 1, "page": 2}
    for g in by_game:
        by_game[g].sort(key=lambda x: (rank.get(x["dl_kind"], 2), -int(re.sub(r"\D", "", x["published"]) or "0")))

    order = ["eFootball 2027", "PES 2021", "SP Football Life", "PES 2017", "PES 2013", "PES 6"]
    bonus_order = ["EA FC 27", "EA FC 26", "EA FC 25", "FIFA 23", "FIFA 16"]
    bonus_idx = 0
    round_num = 0
    balanced = []
    while True:
        progressed = False
        for g in order:
            if by_game.get(g):
                balanced.append(by_game[g].pop(0))
                progressed = True
        # Add at most 1 FIFA / EA FC bonus mod every 2 rounds (~1-2 per 20-post batch)
        if round_num % 2 == 1:
            for _ in range(len(bonus_order)):
                bg = bonus_order[bonus_idx % len(bonus_order)]
                bonus_idx += 1
                if by_game.get(bg):
                    balanced.append(by_game[bg].pop(0))
                    progressed = True
                    break
        round_num += 1
        if not progressed:
            # Append any remaining bonus items only after all PES/eFootball items are exhausted
            for bg in bonus_order:
                while by_game.get(bg):
                    balanced.append(by_game[bg].pop(0))
            break

    max_items = args.batch_size * args.max_batches
    selected = balanced[:max_items]
    if not selected:
        print("\nDONE! 0 new unseen articles found today. Existing stock kept untouched.")
        return

    today = datetime.now().strftime("%Y-%m-%d")
    now_utc = datetime.now(timezone.utc).replace(microsecond=0)
    direct_total = sum(1 for x in selected if x["dl_kind"] == "direct")
    mirror_total = sum(1 for x in selected if x["dl_kind"] == "mirror")
    multi_img_total = sum(1 for x in selected if len(x["images"]) > 1)
    total_imgs = sum(len(x["images"]) for x in selected)
    used_ids = set()

    for b_idx in range(0, len(selected), args.batch_size):
        chunk = selected[b_idx : b_idx + args.batch_size]
        day_num = (b_idx // args.batch_size) + 1
        ents = []
        for i, it in enumerate(chunk):
            ts = (now_utc - timedelta(minutes=(len(chunk) - i) * 3)).strftime("%Y-%m-%dT%H:%M:%SZ")
            nid = make_numeric_post_id(f"{today}:{day_num}:{i}:{it['url']}", used_ids)
            ents.append(render_entry(it, ts, nid))
        out_path = os.path.join(out_dir, f"edypatch-{today}-hari-{day_num:02d}-{len(chunk)}post-LENGKAP.xml")
        write_xml(ents, out_path, now_utc.strftime("%Y-%m-%dT%H:%M:%SZ"))

    # Also write ONE clean human-readable preview file (first batch HTML cards to copy-paste 1-by-1!)
    guide_path = os.path.join(out_dir, "edypatch-hari-01-COPY-PASTE.html")
    guide_parts = [f"<!doctype html><html><head><meta charset='utf-8'><title>EDY Patch — {min(args.batch_size, len(selected))} Artikel Siap Posting</title><style>body{{font-family:Arial,sans-serif;max-width:860px;margin:24px auto;padding:0 16px;background:#f1f5f9;}}article{{background:#fff;border:1px solid #cbd5e1;border-radius:12px;padding:18px;margin-bottom:22px;}}h1{{color:#0f172a;}}textarea{{width:100%;height:180px;font-family:monospace;font-size:12px;border:1px solid #94a3b8;border-radius:8px;padding:8px;margin-top:8px;}}</style></head><body><h1>EDY Patch — {min(args.batch_size, len(selected))} Artikel Siap Copy-Paste (Semua Gambar Asli + Download Now + Credits Modder)</h1>"]
    for i, it in enumerate(selected[:args.batch_size], 1):
        dl_list = ", ".join(d["url"] for d in it["dl_items"])
        raw_html = render_entry(it, now_utc.strftime("%Y-%m-%dT%H:%M:%SZ"), str(10**17 + i))
        m = re.search(r'<content type="html">(.*)</content>', raw_html, re.S)
        body_unesc = html.unescape(m.group(1)) if m else ""
        guide_parts.append(
            f"<article><h2>#{i} — {escape(it['title'])}</h2>"
            f"<p><strong>Label:</strong> {escape(it['game'])}, {escape(it['sublabel'])} • <strong>Gambar:</strong> {len(it['images'])} foto asli • <strong>Link DL:</strong> {len(it['dl_items'])} ({it['dl_kind']})<br/>"
            f"<strong>Link Download ({it['dl_kind']}):</strong> {escape(dl_list)}<br/>"
            f"<strong>Credits Modder:</strong> {escape(it['credits'])}</p>"
            f"<p><em>Paste kode HTML di bawah ini ke editor Blogger (Tampilan HTML):</em></p>"
            f"<textarea readonly onclick='this.select()'>{escape(body_unesc)}</textarea></article>"
        )
    guide_parts.append("</body></html>")
    with open(guide_path, "w", encoding="utf-8") as f:
        f.write("\n".join(guide_parts))

    for it in selected:
        seen.add(it["url"])
        tfp = title_fingerprint(it.get("game", ""), it.get("title", ""))
        if tfp:
            seen.add(tfp)
        for d in it.get("dl_items", []):
            dfp = canon_dl_url(d.get("url", ""))
            if dfp:
                seen.add(dfp)
    save_seen(seen, args.state_file)

    print(f"\nDONE! {len(selected)} articles ({len(selected) // args.batch_size + (1 if len(selected) % args.batch_size else 0)} daily XML files @ {args.batch_size}/day):")
    print(f"  - TOTAL real screenshots: {total_imgs} ({multi_img_total} articles have 2+ detail images!)")
    print(f"  - DIRECT Download Links (ModsFire/MediaFire/MEGA/Drive/dll): {direct_total}")
    print(f"  - Mirror Links (link.kazemario.com): {mirror_total}")
    print(f"  - Page Fallback: {len(selected) - direct_total - mirror_total}")
    print(f"  - Easy 1-by-1 Copy-Paste HTML: {guide_path}")

if __name__ == "__main__":
    main()
