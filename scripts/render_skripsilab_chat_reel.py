#!/usr/bin/env python3
"""
SkripsiLab AI — Viral Smartphone Chat Story Promo Reel (1080x1920 · 30fps · ~45s)
Inspired by high-retention peer-to-peer WhatsApp chat reels, crafted uniquely for SkripsiLab AI:
- Two contrasting ElevenLabs voices (Female "Rina (temen sempro)" + Male "Kamu") via `/with-timestamps`
- Exact millisecond punchy 2-3 word sticker karaoke captions (white + deep-navy stroke, gold power-word highlights)
- Live smartphone chat UI with smooth vertical auto-scroll, "mengetik..." indicator, emoji reactions, and
  REAL embedded SkripsiLab AI proof cards (Link card, Journal SINTA/Scopus DOI card, real A4 Bab I screenshot)
- Floating Finale CTA Banner (`SkripsiLab AI | skripsilabai.com ->`)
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
import render_skripsilab_real_master as master

CAP_DIR = "/Users/muhalwisyahrir/.gemini/antigravity/brain/763e179a-3751-42dc-825b-ff5bc93710bf/scratch/skripsilab-real-flow"
OUT_DIR = "/opt/homebrew/var/www/skripsi Ai/storage/app/marketing/cinema-25d"
WORK_DIR = "/Users/muhalwisyahrir/.gemini/antigravity/brain/763e179a-3751-42dc-825b-ff5bc93710bf/scratch/skripsilab-chat-reel"

POWER_WORDS = {
    "skripsilab", "ai", "skripsilabai.com", "jurnal", "sinta", "scopus",
    "doi", "ber-doi", "gratis", "margin", "simulasi", "sidang", "penulisnya",
    "link-nya", "bab", "draf", "pdf", "otomatis", "pedoman", "kampus",
}

MESSAGES = [
    {
        "side": "left",
        "voice": "female",
        "headline": "SKRIPSIMU UDAH SAMPAI MANA?",
        "pill": "CURHAT SEMPRO",
        "say": "Bro, skripsimu udah sampai mana? Aku masih bengong di depan Word nih!",
        "bubble": "Bro, skripsimu udah sampai mana? 😩 Aku masih bengong di depan Word nih 😭",
    },
    {
        "side": "right",
        "voice": "male",
        "headline": "NGGAK DARI NOL LAGI!",
        "pill": "CURHAT SEMPRO",
        "say": "Udah masuk Bab tiga nih. Sekarang ngerjain nggak mulai dari halaman kosong lagi!",
        "bubble": "Udah masuk Bab 3 nih 😎 Sekarang ngerjain nggak mulai dari halaman kosong lagi!",
    },
    {
        "side": "left",
        "voice": "female",
        "headline": "KOK BISA SECEPAT ITU?!",
        "pill": "RAHASIANYA",
        "say": "Hah, kok bisa secepat itu? Bagi rahasianya dong!",
        "bubble": "HAH?? Kok bisa secepat itu?! 🤯 Bagi rahasianya dong!",
    },
    {
        "side": "right",
        "voice": "male",
        "headline": "INI RAHASIANYA 👇",
        "pill": "LANGKAH 1",
        "say": "Pakai Skripsi Lab AI! Tinggal masukin topik, langsung dibantu susun draf Bab satu sampai Bab lima!",
        "bubble": "Pakai SkripsiLab AI! Tinggal masukin topik, langsung dibantu susun draf Bab I–V ✨",
        "proof": "link_card",
        "reaction": "🔥",
    },
    {
        "side": "left",
        "voice": "female",
        "headline": "REFERENSINYA NGARANG?",
        "pill": "CEK FAKTA",
        "say": "Eh, tapi referensinya ngarang nggak? Dosenku rajin cek DOI soalnya!",
        "bubble": "Eh, referensinya ngarang nggak? 🤨 Dosenku rajin banget cek link DOI soalnya!",
    },
    {
        "side": "right",
        "voice": "male",
        "headline": "JURNAL ASLI BER-DOI!",
        "pill": "LANGKAH 2",
        "say": "Aman banget! Jurnal Sinta sama Scopus-nya asli, bisa unduh pe de ef dan link DOI-nya aktif!",
        "bubble": "Aman banget! Jurnal SINTA & Scopus-nya asli, bisa unduh PDF + DOI aktif. Nih:",
        "proof": "journal_card",
    },
    {
        "side": "left",
        "voice": "female",
        "headline": "FORMAT KAMPUSNYA?",
        "pill": "FORMAT WORD",
        "say": "Terus format margin sama spasinya gimana?",
        "bubble": "Terus format margin sama spasinya gimana? Ribet nggak?",
    },
    {
        "side": "right",
        "voice": "male",
        "headline": "ATUR SESUAI KAMPUS!",
        "pill": "LANGKAH 3",
        "say": "Margin, font, sama spasi tinggal ubah ikut pedoman kampus. Revisi dosen juga bisa per sub-bab!",
        "bubble": "Margin, font & spasi tinggal ubah ikut pedoman kampus! Revisi juga bisa per sub-bab 👇",
        "proof": "bab1_card",
    },
    {
        "side": "left",
        "voice": "female",
        "headline": "TERUS KAMU NGAPAIN?",
        "pill": "ETIKA SKRIPSI",
        "say": "Lah, terus kamu ngapain dong?",
        "bubble": "Lah, terus kamu ngapain dong? 😂",
    },
    {
        "side": "right",
        "voice": "male",
        "headline": "TETAP PENULISNYA!",
        "pill": "SIAP SIDANG",
        "say": "Ya baca, pahami, sama latihan di Simulasi Sidang AI-nya! Aku tetap penulisnya dong.",
        "bubble": "Ya baca, pahami, revisi & latihan di Simulasi Sidang AI-nya ✍️ Aku tetap penulisnya dong!",
        "proof": "sidang_badge",
    },
    {
        "side": "left",
        "voice": "female",
        "headline": "KIRIM LINK-NYA!!",
        "pill": "COBA GRATIS",
        "say": "Gila keren banget, kirim link-nya sekarang!",
        "bubble": "Gila keren banget!! KIRIM LINK-NYA SEKARANG!! 😭🙌",
    },
    {
        "side": "right",
        "voice": "male",
        "headline": "SKRIPSILABAI.COM",
        "pill": "LINK DI BIO 👇",
        "say": "Nih, buka aja skripsi lab AI dot com! Gratis dicoba langsung, klik link di bio ya!",
        "bubble": "Nih 👉 skripsilabai.com — gratis dicoba langsung, klik link di bio ya!",
        "proof": "link_card_final",
        "reaction": "🙏",
    },
]


def chunk_punchy_karaoke(words, max_words=3):
    """Split words into ultra-punchy 2-3 word sticker karaoke chunks for fast Reels retention."""
    chunks = []
    cur = []
    for w in words:
        cur.append(w)
        ends_sent = bool(re.search(r"[!?.]$", w["text"]))
        if len(cur) >= max_words or (ends_sent and len(cur) >= 1):
            chunks.append({
                "start": cur[0]["start"],
                "end": cur[-1]["end"],
                "words": cur,
            })
            cur = []
    if cur:
        chunks.append({"start": cur[0]["start"], "end": cur[-1]["end"], "words": cur})
    return chunks


def generate_chat_reel_html(payload, out_html):
    data_json = json.dumps(payload, ensure_ascii=False)
    html = f"""<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=1080, height=1920, initial-scale=1.0" />
<title>SkripsiLab AI — Chat Promo Reel</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  html, body {{
    width: 1080px; height: 1920px; overflow: hidden;
    font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Plus Jakarta Sans", "Inter", "Segoe UI", sans-serif;
    -webkit-font-smoothing: antialiased;
  }}

  /* Soft Academic Periwinkle-Cobalt Gradient Canvas (distinct SkripsiLab AI identity!) */
  .bg-canvas {{
    position: absolute; inset: 0;
    background:
      radial-gradient(760px 760px at 14% 14%, rgba(165, 180, 252, 0.45), transparent 65%),
      radial-gradient(820px 820px at 88% 82%, rgba(56, 189, 248, 0.30), transparent 62%),
      linear-gradient(155deg, #6379E5 0%, #4E63D2 48%, #3B4CB8 100%);
    overflow: hidden;
  }}

  /* Subtle floating academic icons in outer margins */
  .float-icon {{
    position: absolute; font-size: 52px; opacity: 0.24; pointer-events: none;
    filter: drop-shadow(0 8px 14px rgba(15,23,42,0.22));
  }}

  /* Top-Left Persistent Brand Watermark */
  .wm-badge {{
    position: absolute; top: 52px; left: 48px; z-index: 40;
    display: inline-flex; align-items: center; gap: 11px;
    padding: 9px 18px 9px 12px; border-radius: 999px;
    background: rgba(15, 23, 42, 0.38); border: 1.5px solid rgba(255,255,255,0.30);
    backdrop-filter: blur(10px);
  }}
  .wm-logo {{
    width: 34px; height: 34px; border-radius: 10px; background: #2563EB;
    display: flex; align-items: center; justify-content: center; overflow: hidden;
  }}
  .wm-logo img {{ width: 26px; height: 26px; object-fit: contain; }}
  .wm-text {{ font-size: 22px; font-weight: 900; color: #FFFFFF; letter-spacing: -0.02em; }}

  /* Top Progress Thin Bar */
  .prog-track {{
    position: absolute; top: 24px; left: 48px; right: 48px; height: 6px;
    border-radius: 999px; background: rgba(255,255,255,0.24); overflow: hidden; z-index: 45;
  }}
  .prog-fill {{ height: 100%; width: 0%; background: #FACC15; border-radius: 999px; }}

  /* Dynamic Sticker-Style Top Headline (ALL-CAPS, White + Thick Deep-Navy Stroke!) */
  .top-headline-wrap {{
    position: absolute; top: 112px; left: 44px; right: 44px;
    text-align: center; z-index: 35;
  }}
  .top-headline {{
    display: inline-block;
    font-size: 56px; font-weight: 950; line-height: 1.08; letter-spacing: -0.02em;
    color: #FFFFFF; text-transform: uppercase;
    -webkit-text-stroke: 11px #172554;
    paint-order: stroke fill;
    filter: drop-shadow(0 8px 0 #172554) drop-shadow(0 16px 26px rgba(15,23,42,0.34));
  }}

  /* Perched Emerald Step/Topic Pill on Top Phone Bezel */
  .bezel-pill {{
    position: absolute; top: 294px; left: 50%; transform: translateX(-50%); z-index: 42;
    padding: 10px 28px; border-radius: 999px;
    background: #10B981; color: #FFFFFF;
    font-size: 24px; font-weight: 950; letter-spacing: 0.05em; text-transform: uppercase;
    border: 4px solid #172554;
    box-shadow: 0 7px 0 #172554, 0 14px 24px rgba(15,23,42,0.32);
    white-space: nowrap;
  }}

  /* HERO SMARTPHONE CHAT MOCKUP (Crisp upright frame, zero rotation drop-tile bugs) */
  .phone-shell {{
    position: absolute; top: 322px; left: 50%; transform: translateX(-50%);
    width: 790px; height: 1246px; border-radius: 54px;
    background: #172554; padding: 18px;
    box-shadow: 0 38px 80px rgba(15, 23, 42, 0.48), 0 0 0 4px rgba(255,255,255,0.22);
    z-index: 20;
  }}
  .phone-screen {{
    position: relative; width: 100%; height: 100%; border-radius: 40px;
    background: #F4F1EA; overflow: hidden; display: flex; flex-direction: column;
  }}

  /* Sticky WhatsApp-style Chat Header */
  .chat-header {{
    height: 112px; background: linear-gradient(135deg, #1E3A8A, #2563EB);
    padding: 26px 26px 14px; display: flex; align-items: center; gap: 16px;
    color: #FFFFFF; position: relative; z-index: 15;
    box-shadow: 0 6px 18px rgba(15,23,42,0.18);
  }}
  .chat-avatar {{
    width: 58px; height: 58px; border-radius: 999px;
    background: linear-gradient(135deg, #FACC15, #F59E0B); color: #172554;
    font-size: 28px; font-weight: 950; display: flex; align-items: center; justify-content: center;
    border: 3px solid rgba(255,255,255,0.85); flex-shrink: 0;
  }}
  .chat-name {{ font-size: 25px; font-weight: 900; line-height: 1.15; }}
  .chat-status {{ font-size: 17px; font-weight: 700; color: #86EFAC; display: flex; align-items: center; gap: 6px; margin-top: 2px; }}
  .status-dot {{ width: 9px; height: 9px; border-radius: 999px; background: #4ADE80; }}

  /* Scrollable Chat Stream Area */
  .chat-body-clip {{
    flex: 1; position: relative; overflow: hidden; padding: 24px 24px 320px;
    background-image: radial-gradient(rgba(30, 58, 138, 0.05) 1.5px, transparent 1.5px);
    background-size: 26px 26px;
  }}
  .chat-stream {{
    display: flex; flex-direction: column; gap: 18px;
  }}
  .chat-bottom-fade {{
    position: absolute; left: 0; right: 0; bottom: 0; height: 220px; z-index: 10; pointer-events: none;
    background: linear-gradient(to top, #F4F1EA 18%, rgba(244,241,234,0.0) 100%);
  }}

  /* Chat Bubbles */
  .msg-row {{ display: flex; width: 100%; position: relative; }}
  .msg-row.left {{ justify-content: flex-start; }}
  .msg-row.right {{ justify-content: flex-end; }}

  .bubble {{
    max-width: 86%; padding: 18px 22px; border-radius: 24px;
    font-size: 25px; font-weight: 800; line-height: 1.32; position: relative;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.10);
  }}
  .msg-row.left .bubble {{
    background: #FFFFFF; color: #0F172A; border-top-left-radius: 6px;
    border: 2px solid #E2E8F0;
  }}
  .msg-row.right .bubble {{
    background: linear-gradient(135deg, #1E40AF, #2563EB); color: #FFFFFF;
    border-top-right-radius: 6px;
  }}

  /* Floating Reaction Emoji Pill on Bubble Corner */
  .react-pill {{
    position: absolute; right: -14px; bottom: -16px;
    width: 46px; height: 46px; border-radius: 999px;
    background: #FFFFFF; border: 3px solid #172554;
    display: flex; align-items: center; justify-content: center; font-size: 24px;
    box-shadow: 0 6px 14px rgba(15,23,42,0.22);
  }}

  /* Embedded Proof Cards Inside Bubbles */
  .proof-card {{
    margin-top: 12px; border-radius: 16px; background: #FFFFFF; color: #0F172A;
    padding: 14px 16px; border: 2px solid #DBEAFE; box-shadow: 0 6px 14px rgba(15,23,42,0.12);
  }}
  .proof-link {{ display: flex; align-items: center; gap: 12px; }}
  .proof-link-ico {{
    width: 48px; height: 48px; border-radius: 13px; background: #2563EB; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; overflow: hidden;
  }}
  .proof-link-ico img {{ width: 34px; height: 34px; object-fit: contain; }}
  .proof-jurnal {{ border-bottom: 5px solid #FACC15; }}
  .proof-img-wrap {{
    margin-top: 12px; border-radius: 14px; overflow: hidden;
    border: 2.5px solid #FFFFFF; box-shadow: 0 8px 18px rgba(15,23,42,0.22);
    height: 235px; background: #FFF;
  }}
  .proof-img-wrap img {{ width: 100%; height: 100%; object-fit: cover; object-position: 62% 20%; display: block; }}

  /* Punchy Sticker Karaoke Captions (Clean unobstructed stage below phone bezel!) */
  .karaoke-zone {{
    position: absolute; left: 48px; right: 48px; bottom: 184px;
    display: flex; justify-content: center; align-items: center; flex-wrap: wrap;
    gap: 14px 26px; z-index: 65; pointer-events: none;
  }}
  .k-word {{
    font-size: 58px; font-weight: 950; line-height: 1.08; letter-spacing: -0.01em;
    color: #FFFFFF;
    -webkit-text-stroke: 10px #172554;
    paint-order: stroke fill;
    filter: drop-shadow(0 6px 0 #172554) drop-shadow(0 12px 18px rgba(15,23,42,0.36));
    transform-origin: center center;
  }}
  .k-word.active {{
    color: #FACC15;
    transform: scale(1.12);
  }}
  .k-word.power {{
    color: #FDE047;
  }}

  /* FINALE FLOATING CTA PILL BAR (Springs across lower phone in final 4s!) */
  .finale-cta {{
    position: absolute; left: 50%; bottom: 392px; transform: translateX(-50%) scale(0.8);
    z-index: 70; opacity: 0; pointer-events: none;
    display: flex; align-items: center; justify-content: space-between; gap: 22px;
    width: 860px; padding: 20px 26px 20px 30px; border-radius: 999px;
    background: #FFFFFF; border: 5px solid #172554;
    box-shadow: 0 12px 0 #FACC15, 0 26px 48px rgba(15,23,42,0.45);
  }}
  .f-left {{ display: flex; align-items: center; gap: 16px; }}
  .f-logo {{
    width: 58px; height: 58px; border-radius: 16px; background: #2563EB;
    display: flex; align-items: center; justify-content: center; overflow: hidden;
  }}
  .f-logo img {{ width: 42px; height: 42px; object-fit: contain; }}
  .f-brand {{ font-size: 32px; font-weight: 950; color: #0F172A; letter-spacing: -0.02em; }}
  .f-btn {{
    padding: 16px 32px; border-radius: 999px; background: #FACC15; color: #172554;
    border: 4px solid #172554; font-size: 28px; font-weight: 950; white-space: nowrap;
  }}
</style>
</head>
<body>
  <div class="bg-canvas" id="bgCanvas">
    <div class="float-icon" id="fi0" style="left:44px;top:380px;">📚</div>
    <div class="float-icon" id="fi1" style="right:42px;top:460px;">🎓</div>
    <div class="float-icon" id="fi2" style="left:36px;top:940px;">☕</div>
    <div class="float-icon" id="fi3" style="right:38px;top:1020px;">💻</div>
    <div class="float-icon" id="fi4" style="left:52px;top:1480px;">✏️</div>
    <div class="float-icon" id="fi5" style="right:52px;top:1420px;">✨</div>
  </div>

  <div class="prog-track"><div class="prog-fill" id="progFill"></div></div>

  <div class="wm-badge">
    <div class="wm-logo" id="wmLogo"></div>
    <div class="wm-text">SkripsiLab AI</div>
  </div>

  <div class="top-headline-wrap">
    <div class="top-headline" id="topHeadline">SKRIPSIMU UDAH SAMPAI MANA?</div>
  </div>

  <div class="bezel-pill" id="bezelPill">CURHAT SEMPRO</div>

  <div class="phone-shell" id="phoneShell">
    <div class="phone-screen">
      <div class="chat-header">
        <div class="chat-avatar">R</div>
        <div>
          <div class="chat-name">Rina (temen sempro)</div>
          <div class="chat-status"><span class="status-dot"></span><span id="chatStatusTxt">online</span></div>
        </div>
      </div>
      <div class="chat-body-clip" id="chatBodyClip">
        <div class="chat-stream" id="chatStream"></div>
        <div class="chat-bottom-fade"></div>
      </div>
    </div>
  </div>

  <div class="karaoke-zone" id="karaokeZone"></div>

  <div class="finale-cta" id="finaleCta">
    <div class="f-left">
      <div class="f-logo" id="fLogo"></div>
      <div>
        <div class="f-brand">SkripsiLab AI</div>
        <div style="font-size:17px;font-weight:700;color:#475569;">Gratis Coba · Link di Bio 👇</div>
      </div>
    </div>
    <div class="f-btn">skripsilabai.com →</div>
  </div>

<script>
const DATA = {data_json};
window.DURATION = DATA.duration;

const MSGS = DATA.messages;
const CHUNKS = DATA.karaoke_chunks;
const POWER = new Set(DATA.power_words || []);

function putLogo(id) {{
  const el = document.getElementById(id);
  if (DATA.logo_uri) {{ const im = document.createElement('img'); im.src = DATA.logo_uri; el.appendChild(im); }}
  else el.textContent = '🎓';
}}
putLogo('wmLogo'); putLogo('fLogo');

const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeOut = (x) => 1 - Math.pow(1 - clamp(x, 0, 1), 3);
const easeOutBack = (x) => {{ const t = clamp(x, 0, 1); const c1 = 1.70158, c3 = c1 + 1; return 1 + c3*Math.pow(t-1,3) + c1*Math.pow(t-1,2); }};

// Build all chat bubble DOM nodes once and measure their cumulative bottom heights for buttery auto-scroll!
const chatStream = document.getElementById('chatStream');
const msgEls = [];

function proofHTML(proofType) {{
  if (proofType === 'link_card' || proofType === 'link_card_final') {{
    return `
      <div class="proof-card">
        <div class="proof-link">
          <div class="proof-link-ico">${{DATA.logo_uri ? `<img src="${{DATA.logo_uri}}"/>` : '🎓'}}</div>
          <div>
            <div style="font-size:19px;font-weight:900;color:#1D4ED8;">SkripsiLab AI · skripsilabai.com</div>
            <div style="font-size:15px;font-weight:700;color:#475569;margin-top:2px;">Susun Bab I–V Otomatis · Jurnal DOI · Simulasi &amp; PPT Sidang</div>
          </div>
        </div>
      </div>
    `;
  }}
  if (proofType === 'journal_card') {{
    return `
      <div class="proof-card proof-jurnal">
        <div style="display:flex;gap:8px;margin-bottom:6px;">
          <span style="font-size:12px;font-weight:900;padding:3px 9px;border-radius:999px;background:#DBEAFE;color:#1D4ED8;">SINTA 2 · Scopus</span>
          <span style="font-size:12px;font-weight:900;padding:3px 9px;border-radius:999px;background:#DCFCE7;color:#15803D;">✓ DOI Aktif · PDF Asli</span>
        </div>
        <div style="font-size:16.5px;font-weight:900;color:#0F172A;line-height:1.3;">Klasifikasi Sentimen Komentar Media Sosial Berbahasa Indonesia (TF-IDF &amp; Naive Bayes)</div>
        <div style="font-size:13.5px;font-weight:700;color:#2563EB;margin-top:4px;">https://doi.org/10.22146/jnteti.v13i2.8412</div>
      </div>
    `;
  }}
  if (proofType === 'bab1_card' && DATA.bab1_uri) {{
    return `<div class="proof-img-wrap"><img src="${{DATA.bab1_uri}}" alt="Bab I A4"/></div>`;
  }}
  if (proofType === 'sidang_badge') {{
    return `
      <div class="proof-card" style="background:#ECFDF5;border-color:#6EE7B7;">
        <div style="font-size:17px;font-weight:900;color:#065F46;">🎓 Workspace Lengkap + Simulasi Penguji AI</div>
        <div style="font-size:14.5px;font-weight:700;color:#047857;margin-top:3px;">Kamu baca, pahami, revisi &amp; latihan jawab sidang!</div>
      </div>
    `;
  }}
  return '';
}}

MSGS.forEach((m, idx) => {{
  const row = document.createElement('div');
  row.className = 'msg-row ' + m.side;
  row.style.opacity = '0';
  row.style.transform = 'translateY(28px) scale(0.94)';
  const reactHtml = m.reaction ? `<div class="react-pill" id="react${{idx}}" style="opacity:0;transform:scale(0.3);">${{m.reaction}}</div>` : '';
  row.innerHTML = `<div class="bubble"><div>${{m.bubble}}</div>${{proofHTML(m.proof)}}${{reactHtml}}</div>`;
  chatStream.appendChild(row);
  msgEls.push(row);
}});

// Measure natural bottom Y of each message relative to chatStream top
const msgBottoms = msgEls.map((el) => el.offsetTop + el.offsetHeight);
const visibleHeight = 720; // safe height inside phone above bottom fade

const topHeadline = document.getElementById('topHeadline');
const bezelPill = document.getElementById('bezelPill');
const chatStatusTxt = document.getElementById('chatStatusTxt');
const phoneShell = document.getElementById('phoneShell');
const karaokeZone = document.getElementById('karaokeZone');
const finaleCta = document.getElementById('finaleCta');
const progFill = document.getElementById('progFill');
const floatIcons = [0,1,2,3,4,5].map(i => document.getElementById('fi'+i));

let lastHeadline = '';

window.renderAt = async function(t) {{
  const total = DATA.duration || 42;
  progFill.style.width = (clamp(t / total, 0, 1) * 100).toFixed(2) + '%';

  // Gentle ambient float on background academic icons (2D transform, zero GPU tile drops)
  floatIcons.forEach((el, i) => {{
    const dy = Math.sin(t * 1.1 + i * 1.3) * 14;
    const rot = Math.sin(t * 0.8 + i) * 8;
    el.style.transform = `translateY(${{dy.toFixed(1)}}px) rotate(${{rot.toFixed(1)}}deg)`;
  }});
  // Keep phone crisp & upright for 100% sharp text + zero Chrome compositor clipping
  phoneShell.style.transform = 'translateX(-50%)';

  // Find latest active message index
  let activeIdx = 0;
  for (let i = 0; i < MSGS.length; i++) {{
    if (t >= MSGS[i].start - 0.12) activeIdx = i;
  }}
  const curMsg = MSGS[activeIdx];

  // Dynamic Top Headline & Bezel Pill pop
  if (lastHeadline !== curMsg.headline) {{
    lastHeadline = curMsg.headline;
    topHeadline.textContent = curMsg.headline;
    bezelPill.textContent = curMsg.pill;
  }}
  const hPop = easeOutBack((t - (curMsg.start - 0.12)) / 0.34);
  topHeadline.style.transform = `scale(${{lerp(0.86, 1.0, clamp(hPop, 0, 1.08)).toFixed(3)}})`;
  bezelPill.style.transform = `translateX(-50%) scale(${{lerp(0.88, 1.0, clamp(hPop, 0, 1.06)).toFixed(3)}})`;

  // "mengetik..." indicator right before left-side friend messages
  const nextLeft = MSGS.find((m) => m.side === 'left' && t >= m.start - 0.55 && t < m.start);
  chatStatusTxt.textContent = nextLeft ? 'mengetik...' : 'online';

  // Animate each bubble entrance + reaction pill + compute smooth auto-scroll offset!
  let targetScroll = 0;
  for (let i = 0; i < MSGS.length; i++) {{
    const m = MSGS[i];
    const el = msgEls[i];
    const showAt = (i === 0) ? -1.0 : (m.start - 0.12);
    if (t >= showAt) {{
      if (i === 0) {{
        const p0 = easeOutBack(clamp((t + 0.08) / 0.36, 0, 1));
        el.style.opacity = '1';
        el.style.transform = `translateY(${{( (1 - clamp(p0, 0, 1.04)) * 18 ).toFixed(1)}}px) scale(${{lerp(0.95, 1.0, clamp(p0, 0, 1.03)).toFixed(3)}})`;
      }} else {{
        const p = easeOutBack((t - showAt) / 0.36);
        el.style.opacity = String(clamp((t - showAt) / 0.16, 0, 1).toFixed(3));
        el.style.transform = `translateY(${{( (1 - clamp(p, 0, 1.05)) * 24 ).toFixed(1)}}px) scale(${{lerp(0.93, 1.0, clamp(p, 0, 1.03)).toFixed(3)}})`;
      }}
      const needed = Math.max(0, msgBottoms[i] - visibleHeight);
      const scrollP = (i === 0) ? 1.0 : easeOut((t - showAt) / 0.45);
      const prevNeeded = i > 0 ? Math.max(0, msgBottoms[i-1] - visibleHeight) : 0;
      targetScroll = lerp(prevNeeded, needed, scrollP);

      if (m.reaction) {{
        const rEl = document.getElementById('react' + i);
        if (rEl && t >= m.start + 0.55) {{
          const rp = easeOutBack((t - (m.start + 0.55)) / 0.32);
          rEl.style.opacity = '1';
          rEl.style.transform = `scale(${{lerp(0.3, 1.0, clamp(rp, 0, 1.12)).toFixed(3)}})`;
        }} else if (rEl) {{
          rEl.style.opacity = '0';
        }}
      }}
    }} else {{
      el.style.opacity = '0';
    }}
  }}
  chatStream.style.marginTop = `${{(-targetScroll).toFixed(1)}}px`;

  // Finale Floating CTA Pill Bar springs in on last message!
  const lastMsg = MSGS[MSGS.length - 1];
  if (t >= lastMsg.start + 0.45) {{
    const fp = easeOutBack((t - (lastMsg.start + 0.45)) / 0.45);
    finaleCta.style.opacity = String(clamp((t - (lastMsg.start + 0.45)) / 0.20, 0, 1).toFixed(3));
    finaleCta.style.transform = `translateX(-50%) scale(${{lerp(0.76, 1.0, clamp(fp, 0, 1.06)).toFixed(3)}})`;
  }} else {{
    finaleCta.style.opacity = '0';
  }}

  // Exact Millisecond Punchy 2-3 Word Sticker Karaoke Captions!
  let activeChunk = null;
  for (let i = 0; i < CHUNKS.length; i++) {{
    const c = CHUNKS[i];
    if (t >= c.start - 0.03 && t <= c.end + 0.12) {{ activeChunk = c; break; }}
  }}
  if (!activeChunk) {{
    karaokeZone.textContent = '';
  }} else {{
    karaokeZone.textContent = '';
    let activeW = -1;
    for (let wi = activeChunk.words.length - 1; wi >= 0; wi--) {{
      if (t >= activeChunk.words[wi].start - 0.015) {{ activeW = wi; break; }}
    }}
    activeChunk.words.forEach((w, wi) => {{
      const sp = document.createElement('span');
      const clean = w.text.toLowerCase().replace(/[^a-z0-9.\\-]/g, '');
      let cls = 'k-word';
      if (wi === activeW && t <= w.end + 0.12) cls += ' active';
      else if (POWER.has(clean)) cls += ' power';
      sp.className = cls;
      sp.textContent = w.text;
      karaokeZone.appendChild(sp);
    }});
  }}
}};
</script>
</body>
</html>
"""
    with open(out_html, "w", encoding="utf-8") as f:
        f.write(html)


def render_chat_reel(out_name="PROMO-CHAT-WA-SkripsiLab-AI.mp4", reuse_vo=False):
    os.makedirs(WORK_DIR, exist_ok=True)
    el_cfg = engine.get_elevenlabs_config()

    voice_clips = []
    sfx_events = []
    timeline_msgs = []
    all_chunks = []

    cursor_t = 0.25
    for idx, m in enumerate(MESSAGES):
        wav_path = os.path.join(WORK_DIR, f"m{idx:02d}_{m['voice']}.wav")
        meta_json = os.path.join(WORK_DIR, f"m{idx:02d}_{m['voice']}.json")
        dur, alignment = master.synthesize_elevenlabs_with_timestamps(
            m["say"], wav_path, meta_json, el_cfg=el_cfg, voice_gender=m["voice"], force_refresh=not reuse_vo
        )
        m_start = cursor_t + 0.12
        m_end = m_start + dur
        voice_clips.append({"wav": wav_path, "start": m_start, "end": m_end})

        words = master.alignment_to_words(alignment, time_offset=m_start)
        chunks = chunk_punchy_karaoke(words, max_words=3)
        all_chunks.extend(chunks)

        # Crisp WhatsApp-style pop SFX per message!
        sfx_events.append({
            "file": "sfx_bubble_pop.wav" if m["side"] == "left" else "sfx_soft_pop.wav",
            "time": max(0.0, m_start - 0.08),
            "volume": 0.40,
        })
        if m.get("reaction"):
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": m_start + 0.55, "volume": 0.30})

        timeline_msgs.append({
            "side": m["side"],
            "headline": m["headline"],
            "pill": m["pill"],
            "bubble": m["bubble"],
            "proof": m.get("proof", ""),
            "reaction": m.get("reaction", ""),
            "start": round(m_start, 3),
            "end": round(m_end, 3),
        })
        cursor_t = m_end + 0.16

    total_duration = round(cursor_t + 1.4, 3)
    sfx_events.append({"file": "sfx_success_fanfare.wav", "time": timeline_msgs[-1]["start"] + 0.45, "volume": 0.32})

    mixed_m4a = os.path.join(WORK_DIR, "mixed_chat.m4a")
    print(f"=== Mixing {len(voice_clips)} 2-Voice ElevenLabs Clips ({len(all_chunks)} punchy chunks) + {len(sfx_events)} SFX ({total_duration:.1f}s) ===")
    engine.mix_cinema_audio(voice_clips, sfx_events, total_duration, "bgm_upbeat.wav", mixed_m4a)

    logo_uri = engine.img_to_data_uri(os.path.join(engine.SKRIPSI_ROOT, "public/images/logo.png"))
    bab1_uri = engine.img_to_data_uri(os.path.join(CAP_DIR, "s3_1_bab1.png"))
    html_path = os.path.join(WORK_DIR, "chat_reel.html")
    generate_chat_reel_html({
        "logo_uri": logo_uri,
        "bab1_uri": bab1_uri,
        "duration": total_duration,
        "messages": timeline_msgs,
        "karaoke_chunks": all_chunks,
        "power_words": sorted(POWER_WORDS),
    }, html_path)

    out_mp4 = os.path.join(OUT_DIR, out_name)
    os.makedirs(OUT_DIR, exist_ok=True)
    print(f"=== Rendering 1080x1920 30fps Chat Promo Reel -> {out_mp4} ===")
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
    p.add_argument("--out", default="PROMO-CHAT-WA-SkripsiLab-AI.mp4")
    p.add_argument("--reuse-vo", action="store_true")
    args = p.parse_args()
    render_chat_reel(out_name=args.out, reuse_vo=args.reuse_vo)
