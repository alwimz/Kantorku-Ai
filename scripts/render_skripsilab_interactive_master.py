#!/usr/bin/env python3
"""
SkripsiLab AI — Atomic Beat-Locked Live Interactive Tutorial Renderer (1080x1920 · 30fps)
Every single micro-action (typing, clicking, scrolling, 0-100% loading, download toast,
score reveal, slide flip) is locked to its own atomic ElevenLabs beat so voiceover and
screen animations are 100% in sync down to the frame!
"""
import argparse
import json
import os
import subprocess
import sys

sys.path.insert(0, "/opt/homebrew/var/www/kantor-ai/scripts")
import skripsilab_cinema_promo as engine

OUT_DIR = "/opt/homebrew/var/www/skripsi Ai/storage/app/marketing/cinema-25d"
WORK_BASE = "/Users/muhalwisyahrir/.gemini/antigravity/brain/763e179a-3751-42dc-825b-ff5bc93710bf/scratch/skripsilab-interactive-v2"


SCENES_CONFIG = [
    {
        "id": "cari_judul",
        "title": "Cari 10 Ide Judul Skripsi Otomatis",
        "subtitle": "Ketik topik, scroll 10 pilihan judul, lalu pilih yang paling cocok",
        "url": "skripsilabai.com/app/cari-judul",
        "beats": [
            (
                "Lagi stuck skripsi dan bingung banget mau mulai dari mana? Tenang, cobain aja Skripsi Lab AI.",
                "Lagi stuck skripsi & bingung mulai dari mana? Cobain SkripsiLab AI!",
            ),
            (
                "Pertama, ketik topik penelitianmu di sini, pilih metode dan prodi, lalu klik Temukan Sepuluh Judul.",
                "Ketik topikmu, pilih metode & prodi, lalu klik Temukan 10 Judul!",
            ),
            (
                "Langsung muncul sepuluh rekomendasi judul spesifik. Kamu tinggal scroll ke bawah buat lihat semuanya.",
                "Muncul 10 judul spesifik — tinggal scroll buat lihat semuanya!",
            ),
            (
                "Kalau udah nemu yang pas, tinggal klik Gunakan Judul yang ini.",
                "Udah nemu yang cocok? Langsung klik Gunakan Judul!",
            ),
        ],
    },
    {
        "id": "buat_proyek",
        "title": "Lengkapi Pengaturan Form & Buat Proyek",
        "subtitle": "Judul otomatis terisi — atur jenis dokumen, data diri & margin kampus",
        "url": "skripsilabai.com/app/create",
        "beats": [
            (
                "Judul pilihanmu otomatis langsung masuk ke form pembuatan proyek.",
                "Judul pilihanmu otomatis langsung terisi di form proyek!",
            ),
            (
                "Pilih Skripsi Penuh Bab satu sampai lima, lalu lengkapi nama, NIM, dan kampusmu.",
                "Pilih Skripsi Bab I–V, lalu isi Nama, NIM & Kampusmu.",
            ),
            (
                "Kalau udah lengkap, klik Buat Proyek, langsung masuk ke Workspace Penulisan.",
                "Klik Buat Proyek — langsung masuk ke Workspace Penulisan!",
            ),
        ],
    },
    {
        "id": "workspace_generate",
        "title": "Generate Bab I–V Live di Workspace",
        "subtitle": "1 klik Susun Skripsi — AI menulis berurutan 0 sampai 100 persen",
        "url": "skripsilabai.com/project/workspace",
        "beats": [
            (
                "Di dalam Workspace ini, semua struktur dari Sampul sampai Bab lima udah siap di kiri. Tinggal klik tombol biru Susun Skripsi Bab satu sampai lima.",
                "Struktur Sampul–Bab V sudah siap! Klik Susun Skripsi (Bab I–V).",
            ),
            (
                "Lihat prosesnya jalan live dari nol sampai seratus persen. AI menyusun Sampul, Bab satu, Bab dua, Bab tiga, Bab empat, sampai Bab lima dan Daftar Pustaka berurutan.",
                "Proses live 0–100%: Sampul, Bab I–V & Daftar Pustaka tersusun otomatis!",
            ),
            (
                "Begitu selesai seratus persen, naskah lengkapmu langsung muncul rapi di kertas A4, siap dibaca, discroll, atau direvisi per sub-bab.",
                "Selesai 100%! Naskah A4 lengkap langsung muncul & bisa direvisi per sub-bab.",
            ),
        ],
    },
    {
        "id": "export_word_pdf",
        "title": "Format A4 4-4-3-3 & Export Word / PDF",
        "subtitle": "Margin, font & daftar pustaka otomatis rapi — tinggal unduh siap cetak",
        "url": "skripsilabai.com/project/workspace#export",
        "beats": [
            (
                "Format A4 margin empat empat tiga tiga dan Times New Roman udah otomatis rapi. Buat unduh, klik tombol Word di kiri bawah.",
                "Margin 4-4-3-3 otomatis rapi! Klik tombol Word (.docx) di kiri bawah.",
            ),
            (
                "Atau klik tombol PDF di sebelahnya, langsung terunduh rapi siap cetak buat bimbingan.",
                "Atau klik PDF (.pdf) — langsung terunduh siap cetak buat bimbingan!",
            ),
        ],
    },
    {
        "id": "simulasi_sidang",
        "title": "Latihan Simulasi Sidang Penguji AI",
        "subtitle": "Pertanyaan tajam sesuai isi skripsimu lengkap kisi-kisi & skor evaluasi",
        "url": "skripsilabai.com/app/simulasi-sidang",
        "beats": [
            (
                "Sebelum maju sidang, latihan dulu di Simulasi Sidang. Dosen penguji AI langsung kasih pertanyaan tajam sesuai isi skripsimu lengkap sama kisi-kisinya.",
                "Latihan di Simulasi Sidang AI — pertanyaan sesuai skripsimu + kisi-kisi!",
            ),
            (
                "Kamu tinggal ketik jawabanmu di sini, lalu klik Simpan dan Evaluasi.",
                "Tinggal ketik jawabanmu, lalu klik Simpan & Evaluasi!",
            ),
            (
                "Jawabanmu langsung keluar skor dan saran perbaikannya, biar hari H sidang makin tenang dan nggak blank.",
                "Langsung keluar skor 92/100 & saran perbaikan biar makin siap sidang!",
            ),
        ],
    },
    {
        "id": "ppt_sidang",
        "title": "Terakhir: Generate PPT Sidang Otomatis",
        "subtitle": "Pilih dari 13 tema modern, preview slide langsung & unduh file .pptx",
        "url": "skripsilabai.com/app/generate-ppt",
        "beats": [
            (
                "Terakhir buat presentasi sidang, masuk Generate PPT Sidang, pilih tema favoritmu dari tiga belas desain, lalu klik Generate PPT.",
                "Pilih desain dari 13 tema modern, lalu klik Generate PPT Sidang!",
            ),
            (
                "Slide presentasimu langsung jadi otomatis mulai dari Judul, Latar Belakang, sampai Hasil Penelitian.",
                "Slide otomatis jadi: Judul, Latar Belakang sampai Hasil Penelitian!",
            ),
            (
                "Tinggal klik Unduh PPTX, langsung siap tampil! Yuk cobain sekarang di skripsi lab A I dot com!",
                "Klik Unduh .pptx — siap tampil! Cobain sekarang di skripsilabai.com!",
            ),
        ],
    },
]


def generate_interactive_html(payload, out_html):
    data_json = json.dumps(payload, ensure_ascii=False)
    html = f"""<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=1080, height=1920, initial-scale=1.0" />
<title>SkripsiLab AI — Atomic Synced Interactive Tutorial</title>
<style>
  * {{ box-sizing: border-box; margin: 0; padding: 0; }}
  html, body {{
    width: 1080px; height: 1920px; overflow: hidden; background: #070D1F;
    font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "Plus Jakarta Sans", "Inter", "Segoe UI", sans-serif;
    color: #F8FAFC; -webkit-font-smoothing: antialiased;
  }}

  .studio-bg {{
    position: absolute; inset: 0;
    background:
      radial-gradient(880px 760px at 18% 12%, rgba(37, 99, 235, 0.34), transparent 64%),
      radial-gradient(840px 780px at 85% 82%, rgba(79, 70, 229, 0.30), transparent 62%),
      linear-gradient(168deg, #070D1F 0%, #0D1633 52%, #081024 100%);
  }}
  .grid-floor {{
    position: absolute; left: -240px; right: -240px; bottom: -140px; height: 700px;
    background-image:
      linear-gradient(rgba(96, 165, 250, 0.12) 1.5px, transparent 1.5px),
      linear-gradient(90deg, rgba(96, 165, 250, 0.12) 1.5px, transparent 1.5px);
    background-size: 64px 64px;
    transform: perspective(900px) rotateX(68deg); transform-origin: center bottom;
    mask-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 55%, transparent 100%);
    -webkit-mask-image: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.2) 55%, transparent 100%);
  }}

  /* Minimal Top Bar (NO Step 1..6 pills!) */
  .top-bar {{ position: absolute; top: 46px; left: 48px; right: 48px; z-index: 40; }}
  .brand-row {{ display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }}
  .brand-left {{ display: flex; align-items: center; gap: 14px; }}
  .brand-logo {{
    width: 44px; height: 44px; border-radius: 13px;
    background: linear-gradient(135deg, #2563EB, #4F46E5);
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 20px rgba(37,99,235,0.45);
    border: 1.5px solid rgba(255,255,255,0.25); overflow: hidden;
  }}
  .brand-logo img {{ width: 32px; height: 32px; object-fit: contain; }}
  .brand-name {{ font-size: 27px; font-weight: 800; color: #FFFFFF; letter-spacing: -0.02em; }}
  .brand-url {{
    font-size: 21px; font-weight: 700; color: #93C5FD;
    background: rgba(37, 99, 235, 0.18); border: 1px solid rgba(147, 197, 253, 0.3);
    padding: 7px 18px; border-radius: 999px;
  }}
  .progress-track {{ width: 100%; height: 6px; border-radius: 999px; background: rgba(255,255,255,0.12); overflow: hidden; }}
  .progress-fill {{
    height: 100%; width: 0%; border-radius: 999px;
    background: linear-gradient(90deg, #38BDF8, #3B82F6, #818CF8);
    box-shadow: 0 0 14px rgba(56, 189, 248, 0.8);
  }}

  .scene-header {{ position: absolute; top: 132px; left: 48px; right: 48px; text-align: center; z-index: 30; }}
  .scene-title {{
    font-size: 46px; font-weight: 900; line-height: 1.12; letter-spacing: -0.025em;
    color: #FFFFFF; text-shadow: 0 6px 24px rgba(0,0,0,0.45); margin-bottom: 8px;
  }}
  .scene-subtitle {{ font-size: 23px; font-weight: 500; color: #CBD5E1; line-height: 1.3; }}

  /* STRAIGHT (LURUS) BIGGER STAGE */
  .stage-viewport {{ position: absolute; top: 266px; left: 0; width: 1080px; height: 1180px; z-index: 20; }}
  .camera-rig {{ position: absolute; left: 44px; top: 18px; width: 992px; height: 1120px; transform-origin: center center; }}
  .browser-card {{
    position: relative; width: 992px; height: 1120px; border-radius: 26px; background: #F8FAFC;
    box-shadow: 0 40px 85px rgba(2, 6, 23, 0.78), 0 12px 32px rgba(37, 99, 235, 0.30), 0 0 0 2px rgba(255, 255, 255, 0.22);
    overflow: hidden;
  }}
  .browser-chrome {{
    height: 52px; background: linear-gradient(180deg, #F8FAFC 0%, #EEF2F7 100%);
    border-bottom: 1.5px solid #E2E8F0; display: flex; align-items: center; padding: 0 20px; gap: 14px;
    position: relative; z-index: 10;
  }}
  .dots {{ display: flex; gap: 8px; }}
  .dot {{ width: 13px; height: 13px; border-radius: 999px; }}
  .dot.r {{ background: #FF5F56; }} .dot.y {{ background: #FFBD2E; }} .dot.g {{ background: #27C93F; }}
  .url-pill {{
    flex: 1; max-width: 560px; margin: 0 auto; height: 32px; border-radius: 10px;
    background: #FFFFFF; border: 1px solid #CBD5E1;
    display: flex; align-items: center; justify-content: center; gap: 7px;
    font-size: 16px; font-weight: 700; color: #334155;
  }}

  .screen-wrap {{ position: relative; width: 992px; height: 1068px; overflow: hidden; background: #F8FAFC; color: #0F172A; }}
  .screen-camera {{ position: absolute; inset: 0; width: 992px; height: 1068px; transform-origin: center center; }}

  .app-shell {{ display: flex; width: 992px; height: 1068px; background: #F8FAFC; }}
  .app-sidebar {{
    width: 218px; background: #FFFFFF; border-right: 1.5px solid #E2E8F0;
    padding: 18px 14px; display: flex; flex-direction: column; gap: 6px; flex-shrink: 0;
  }}
  .sb-brand {{ display: flex; align-items: center; gap: 10px; padding: 4px 6px 14px; border-bottom: 1px solid #F1F5F9; margin-bottom: 8px; }}
  .sb-logo {{
    width: 30px; height: 30px; border-radius: 8px; background: #2563EB;
    color: #FFF; font-weight: 900; font-size: 15px; display: flex; align-items: center; justify-content: center;
  }}
  .sb-title {{ font-size: 15px; font-weight: 800; color: #0F172A; }}
  .sb-user {{ font-size: 11px; color: #64748B; font-weight: 600; }}
  .sb-group {{ font-size: 10px; font-weight: 800; color: #94A3B8; letter-spacing: 0.08em; margin: 10px 8px 4px; }}
  .sb-item {{
    display: flex; align-items: center; justify-content: space-between;
    padding: 9px 11px; border-radius: 10px; font-size: 13.5px; font-weight: 600; color: #475569;
  }}
  .sb-item.active {{ background: #EFF6FF; color: #1D4ED8; font-weight: 800; border: 1px solid #BFDBFE; }}
  .sb-badge {{ font-size: 10px; font-weight: 800; padding: 2px 7px; border-radius: 999px; background: #DCFCE7; color: #15803D; }}
  .sb-dot {{ width: 8px; height: 8px; border-radius: 999px; background: #CBD5E1; }}
  .sb-dot.done {{ background: #10B981; }}
  .sb-dot.spin {{ background: #2563EB; box-shadow: 0 0 8px #3B82F6; }}

  .app-main {{ flex: 1; padding: 24px 26px; overflow: hidden; position: relative; background: #F8FAFC; }}
  .kicker-blue {{ font-size: 11px; font-weight: 800; color: #2563EB; letter-spacing: 0.06em; margin-bottom: 4px; }}
  .h1-app {{ font-size: 28px; font-weight: 900; color: #0F172A; letter-spacing: -0.02em; margin-bottom: 4px; }}
  .p-app {{ font-size: 14px; color: #64748B; margin-bottom: 18px; }}

  .card {{
    background: #FFFFFF; border: 1.5px solid #E2E8F0; border-radius: 16px;
    padding: 18px 20px; box-shadow: 0 4px 14px rgba(15,23,42,0.04); margin-bottom: 16px;
  }}
  .field-lbl {{ font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 6px; display: block; }}
  .fake-input {{
    width: 100%; min-height: 44px; padding: 10px 14px; border-radius: 11px;
    border: 1.5px solid #CBD5E1; background: #FFFFFF;
    font-size: 14.5px; font-weight: 600; color: #0F172A; display: flex; align-items: center;
  }}
  .fake-input.focused {{ border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37,99,235,0.16); }}
  .caret {{ display: inline-block; width: 2px; height: 18px; background: #2563EB; margin-left: 2px; }}
  .row-2 {{ display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 12px; }}

  .btn-blue {{
    display: inline-flex; align-items: center; justify-content: center; gap: 8px;
    padding: 11px 20px; border-radius: 11px;
    background: linear-gradient(135deg, #2563EB, #1D4ED8);
    color: #FFFFFF; font-size: 14px; font-weight: 800;
    box-shadow: 0 8px 18px rgba(37,99,235,0.32);
  }}
  .btn-outline {{
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 9px 14px; border-radius: 10px;
    background: #FFFFFF; border: 1.5px solid #CBD5E1; color: #1E293B; font-size: 13px; font-weight: 700;
  }}
  .btn-outline.active-pick {{
    background: #EFF6FF; border-color: #2563EB; color: #1D4ED8;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.18);
  }}

  .judul-scroll-clip {{ height: 550px; overflow: hidden; position: relative; }}
  .judul-scroll-inner {{ display: flex; flex-direction: column; gap: 10px; }}
  .judul-row {{
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px; border-radius: 13px; background: #FFFFFF; border: 1.5px solid #E2E8F0;
  }}
  .judul-row.picked {{ background: #EFF6FF; border-color: #2563EB; box-shadow: 0 8px 20px rgba(37,99,235,0.18); }}
  .j-num {{
    width: 30px; height: 30px; border-radius: 999px; flex-shrink: 0;
    background: #DBEAFE; color: #1D4ED8; font-weight: 900; font-size: 13px;
    display: flex; align-items: center; justify-content: center;
  }}
  .j-text {{ flex: 1; font-size: 13.5px; font-weight: 700; color: #0F172A; line-height: 1.32; }}
  .j-btn {{
    padding: 7px 12px; border-radius: 9px; font-size: 12px; font-weight: 800;
    background: #F8FAFC; border: 1.5px solid #CBD5E1; color: #1E293B; white-space: nowrap;
  }}
  .judul-row.picked .j-btn {{ background: #2563EB; border-color: #2563EB; color: #FFFFFF; }}

  .a4-paper-clip {{ height: 920px; overflow: hidden; border-radius: 14px; background: #E2E8F0; padding: 16px; position: relative; }}
  .a4-scroll {{ display: flex; flex-direction: column; gap: 18px; }}
  .a4-sheet {{
    background: #FFFFFF; border-radius: 6px; padding: 38px 42px;
    box-shadow: 0 6px 20px rgba(15,23,42,0.10);
    font-family: "Times New Roman", Georgia, serif; color: #111827;
  }}
  .a4-cover-title {{ font-size: 19px; font-weight: 700; text-align: center; line-height: 1.45; margin: 12px 0 18px; }}
  .a4-h {{ font-size: 16px; font-weight: 700; text-align: center; margin-bottom: 14px; }}
  .a4-sub {{ font-size: 14px; font-weight: 700; margin: 12px 0 6px; }}
  .a4-p {{ font-size: 13.5px; line-height: 1.65; text-align: justify; text-indent: 28px; margin-bottom: 8px; }}
  .a4-cite {{ color: #1D4ED8; text-decoration: underline; }}

  .loading-overlay {{
    position: absolute; inset: 0; z-index: 20;
    background: rgba(248, 250, 252, 0.94); backdrop-filter: blur(6px);
    display: flex; align-items: center; justify-content: center;
  }}
  .loading-card {{
    width: 580px; background: #FFFFFF; border-radius: 22px; border: 1.5px solid #BFDBFE;
    padding: 32px 34px; box-shadow: 0 24px 55px rgba(37,99,235,0.18); text-align: center;
  }}
  .spinner-ring {{ width: 56px; height: 56px; margin: 0 auto 16px; border-radius: 999px; border: 5px solid #DBEAFE; border-top-color: #2563EB; }}
  .load-bar-bg {{ width: 100%; height: 14px; border-radius: 999px; background: #E2E8F0; overflow: hidden; margin: 16px 0 10px; }}
  .load-bar-fill {{ height: 100%; width: 0%; border-radius: 999px; background: linear-gradient(90deg, #2563EB, #38BDF8); }}
  .load-steps {{ text-align: left; margin-top: 16px; display: flex; flex-direction: column; gap: 8px; }}
  .load-step-row {{
    display: flex; align-items: center; justify-content: space-between;
    padding: 8px 12px; border-radius: 10px; font-size: 13.5px; font-weight: 700; background: #F8FAFC; color: #64748B;
  }}
  .load-step-row.done {{ background: #ECFDF5; color: #047857; }}
  .load-step-row.active {{ background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; }}

  .app-toast {{
    position: absolute; right: 24px; top: 20px; z-index: 35;
    padding: 13px 20px; border-radius: 14px; background: #0F172A; color: #FFFFFF;
    font-size: 15px; font-weight: 800; border: 1.5px solid #38BDF8;
    box-shadow: 0 16px 36px rgba(2,6,23,0.45); display: flex; align-items: center; gap: 10px; opacity: 0;
  }}

  .score-card {{
    background: linear-gradient(135deg, #EFF6FF, #ECFDF5); border: 2px solid #10B981; border-radius: 18px;
    padding: 20px 22px; display: flex; align-items: center; gap: 20px;
    box-shadow: 0 14px 32px rgba(16,185,129,0.16);
  }}
  .score-circle {{
    width: 96px; height: 96px; border-radius: 999px; flex-shrink: 0;
    background: linear-gradient(135deg, #10B981, #059669); color: #FFFFFF;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    box-shadow: 0 10px 24px rgba(16,185,129,0.38);
  }}
  .score-num {{ font-size: 34px; font-weight: 950; line-height: 1; }}
  .score-sub {{ font-size: 11px; font-weight: 800; opacity: 0.9; }}

  .theme-grid {{ display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 12px 0 16px; }}
  .theme-card {{ border-radius: 12px; padding: 12px; border: 2px solid #E2E8F0; background: #FFF; }}
  .theme-card.selected {{ border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37,99,235,0.2); }}
  .theme-swatch {{ height: 54px; border-radius: 8px; margin-bottom: 8px; }}
  .ppt-stage {{
    border-radius: 16px; overflow: hidden; height: 390px; position: relative;
    box-shadow: 0 18px 42px rgba(15,23,42,0.22); border: 2px solid #BFDBFE;
  }}
  .ppt-slide {{
    position: absolute; inset: 0; padding: 34px 38px;
    background: linear-gradient(135deg, #0F172A 0%, #1E3A8A 60%, #2563EB 100%);
    color: #FFFFFF; display: flex; flex-direction: column; justify-content: center;
  }}

  .focus-ring {{
    position: absolute; width: 106px; height: 106px; margin-left: -53px; margin-top: -53px;
    border-radius: 999px; border: 4px solid #3B82F6;
    background: radial-gradient(circle, rgba(59,130,246,0.22) 0%, transparent 70%);
    box-shadow: 0 0 24px rgba(37,99,235,0.85); pointer-events: none; z-index: 40; opacity: 0;
  }}
  .click-ripple {{
    position: absolute; width: 130px; height: 130px; margin-left: -65px; margin-top: -65px;
    border-radius: 999px; border: 5px solid #38BDF8; pointer-events: none; z-index: 41; opacity: 0;
  }}
  .cursor-wrap {{
    position: absolute; left: 0; top: 0; width: 54px; height: 54px;
    z-index: 50; pointer-events: none;
    filter: drop-shadow(0 8px 14px rgba(2, 6, 23, 0.55)); transform-origin: 6px 4px;
  }}

  .caption-zone {{ position: absolute; left: 44px; right: 44px; bottom: 136px; display: flex; justify-content: center; z-index: 60; }}
  .caption-box {{
    display: inline-flex; flex-wrap: wrap; justify-content: center; align-items: center;
    gap: 8px 11px; padding: 20px 28px; border-radius: 26px;
    background: rgba(8, 14, 30, 0.90); border: 1.5px solid rgba(147, 197, 253, 0.30);
    box-shadow: 0 20px 44px rgba(0, 0, 0, 0.65); max-width: 980px;
  }}
  .k-word {{ font-size: 35px; font-weight: 900; line-height: 1.2; color: rgba(241, 245, 249, 0.78); padding: 3px 8px; border-radius: 10px; }}
  .k-word.spoken {{ color: #FFFFFF; }}
  .k-word.active {{
    color: #071226; background: linear-gradient(135deg, #FACC15, #FDE047);
    box-shadow: 0 4px 16px rgba(250, 204, 21, 0.55); transform: scale(1.06);
  }}
  .footer-brand {{ position: absolute; bottom: 58px; left: 50%; transform: translateX(-50%); font-size: 22px; font-weight: 800; color: #93C5FD; z-index: 55; }}

  .intro-cover {{
    position: absolute; inset: 0; z-index: 90;
    display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 64px;
    background:
      radial-gradient(880px 760px at 50% 28%, rgba(37, 99, 235, 0.55), transparent 65%),
      linear-gradient(165deg, rgba(7, 13, 31, 0.96) 0%, rgba(15, 23, 56, 0.98) 100%);
  }}
  .cover-kicker {{
    padding: 12px 28px; border-radius: 999px; background: linear-gradient(135deg, #FACC15, #F59E0B);
    color: #0F172A; font-size: 23px; font-weight: 900; letter-spacing: 0.06em;
    margin-bottom: 30px; box-shadow: 0 10px 28px rgba(245,158,11,0.45);
  }}
  .cover-headline {{ font-size: 64px; font-weight: 950; line-height: 1.09; text-align: center; color: #FFFFFF; letter-spacing: -0.03em; margin-bottom: 38px; max-width: 920px; }}
  .cover-card-mini {{
    width: 820px; border-radius: 24px; background: #FFFFFF; color: #0F172A;
    padding: 28px 32px; border: 3px solid rgba(147,197,253,0.65); box-shadow: 0 34px 74px rgba(0,0,0,0.72); margin-bottom: 38px;
  }}
  .cover-brand-bar {{
    display: inline-flex; align-items: center; gap: 14px; padding: 14px 32px; border-radius: 999px;
    background: rgba(255,255,255,0.12); border: 1.5px solid rgba(255,255,255,0.28); font-size: 27px; font-weight: 800; color: #FFFFFF;
  }}
</style>
</head>
<body>
  <div class="studio-bg"><div class="grid-floor" id="gridFloor"></div></div>

  <div class="top-bar">
    <div class="brand-row">
      <div class="brand-left">
        <div class="brand-logo" id="brandLogo"></div>
        <div class="brand-name">SkripsiLab AI</div>
      </div>
      <div class="brand-url">skripsilabai.com</div>
    </div>
    <div class="progress-track"><div class="progress-fill" id="progressFill"></div></div>
  </div>

  <div class="scene-header" id="sceneHeader">
    <div class="scene-title" id="sceneTitle"></div>
    <div class="scene-subtitle" id="sceneSubtitle"></div>
  </div>

  <div class="stage-viewport">
    <div class="camera-rig" id="cameraRig">
      <div class="browser-card">
        <div class="browser-chrome">
          <div class="dots"><span class="dot r"></span><span class="dot y"></span><span class="dot g"></span></div>
          <div class="url-pill"><span>🔒</span><span id="urlText">skripsilabai.com</span></div>
        </div>
        <div class="screen-wrap">
          <div class="screen-camera" id="screenCamera">
            <div id="sceneRoot" style="width:992px;height:1068px;position:relative;"></div>
            <div class="app-toast" id="appToast"></div>
            <div class="focus-ring" id="focusRing"></div>
            <div class="click-ripple" id="clickRipple"></div>
            <div class="cursor-wrap" id="cursorWrap">
              <svg viewBox="0 0 36 36" width="50" height="50">
                <path d="M5 3 L5 29 L12.2 22.4 L17.6 33 L22 30.8 L16.6 20.2 L26.5 20.2 Z"
                      fill="#FFFFFF" stroke="#0F172A" stroke-width="2.6" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="caption-zone"><div class="caption-box" id="captionBox" style="display:none;"></div></div>
  <div class="footer-brand">skripsilabai.com · Workspace Skripsi Otomatis</div>

  <div class="intro-cover" id="introCover">
    <div class="cover-kicker">SOLUSI PEJUANG SKRIPSI · DARI NOL SAMPAI SIDANG</div>
    <div class="cover-headline">Lagi Stuck Skripsi &amp; Bingung Mulai dari Mana?</div>
    <div class="cover-card-mini">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <span style="font-size:20px;font-weight:900;color:#2563EB;">🎓 Workspace SkripsiLab AI</span>
        <span style="font-size:15px;font-weight:800;padding:6px 14px;border-radius:999px;background:#DCFCE7;color:#15803D;">✓ A4 Margin 4-4-3-3</span>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:18px;font-weight:800;color:#1E293B;">
        <div style="padding:14px;border-radius:12px;background:#EFF6FF;border:1.5px solid #BFDBFE;">1. Cari 10 Judul Gratis</div>
        <div style="padding:14px;border-radius:12px;background:#EFF6FF;border:1.5px solid #BFDBFE;">2. Generate Bab I–V Live</div>
        <div style="padding:14px;border-radius:12px;background:#ECFDF5;border:1.5px solid #A7F3D0;">3. Export Word &amp; PDF A4</div>
        <div style="padding:14px;border-radius:12px;background:#FEF3C7;border:1.5px solid #FDE68A;">4. Simulasi &amp; PPT Sidang</div>
      </div>
    </div>
    <div class="cover-brand-bar"><span>🎓</span><span>SkripsiLab AI · skripsilabai.com</span></div>
  </div>

<script>
const DATA = {data_json};
window.DURATION = DATA.duration;

const logoBox = document.getElementById('brandLogo');
if (DATA.logo_uri) {{ const im = document.createElement('img'); im.src = DATA.logo_uri; logoBox.appendChild(im); }}
else {{ logoBox.textContent = '🎓'; }}

const JUDUL_10 = [
  "Klasifikasi Sentimen Komentar Pengguna TikTok Menggunakan Algoritma Multinomial Naive Bayes dan TF-IDF",
  "Implementasi Kamus Normalisasi Slang Bahasa Indonesia pada Model Analisis Sentimen TikTok Shop",
  "Evaluasi Perbandingan Kinerja Naive Bayes dan Support Vector Machine dalam Pemetaan Opini Publik",
  "Rancang Bangun Dashboard Pemantauan Sentimen Otomatis Komentar TikTok Live Commerce",
  "Analisis Pengaruh Pembobotan TF-IDF Unigram dan Bigram terhadap Akurasi Klasifikasi Ulasan Produk",
  "Deteksi Emosi dan Polaritas Komentar Media Sosial Berbasis Machine Learning dan Lexicon Indonesia",
  "Optimasi Fitur Seleksi Chi-Square pada Klasifikasi Sentimen Ulasan Aplikasi E-Commerce",
  "Pemodelan Topik LDA dan Analisis Sentimen Publik terhadap Kebijakan Digital di TikTok",
  "Perbandingan SMOTE dan Random Oversampling untuk Mengatasi Imbalanced Data Komentar Netizen",
  "Sistem Rekomendasi Strategi Konten UMKM Berdasarkan Klasifikasi Sentimen Komentar Video Pendek"
];

const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v));
const lerp = (a, b, t) => a + (b - a) * t;
const easeOut = (x) => 1 - Math.pow(1 - clamp(x, 0, 1), 3);
const easeInOut = (x) => {{ const t = clamp(x, 0, 1); return t < 0.5 ? 4*t*t*t : 1 - Math.pow(-2*t+2, 3)/2; }};

const sidebarHTML = (activeKey) => `
  <div class="app-sidebar">
    <div class="sb-brand">
      <div class="sb-logo">S</div>
      <div><div class="sb-title">SkripsiLab AI</div><div class="sb-user">Winda Putri</div></div>
    </div>
    <div class="sb-group">UTAMA</div>
    <div class="sb-item ${{activeKey==='dashboard'?'active':''}}"><span>🏠 Dashboard</span></div>
    <div class="sb-item ${{activeKey==='proyek'?'active':''}}"><span>📁 Proyek Saya</span><span class="sb-badge">1</span></div>
    <div class="sb-group">PENULISAN &amp; RISET</div>
    <div class="sb-item ${{activeKey==='judul'?'active':''}}"><span>🔍 Cari Judul</span></div>
    <div class="sb-item ${{activeKey==='ppt'?'active':''}}"><span>🖥️ Generate PPT</span></div>
    <div class="sb-item ${{activeKey==='sidang'?'active':''}}"><span>🎓 Simulasi Sidang</span></div>
    <div class="sb-item"><span>📚 Cari Jurnal</span></div>
    <div class="sb-item"><span>✍️ Parafrase</span></div>
    <div class="sb-item"><span>📊 Olah Data</span><span class="sb-badge">SPSS</span></div>
    <div class="sb-item"><span>🧰 Tools Mahasiswa</span><span class="sb-badge">10</span></div>
  </div>
`;

const workspaceSidebarHTML = (activeBab, doneCount, isGenerating) => `
  <div class="app-sidebar" style="width:248px;">
    <div class="sb-item" style="background:#EFF6FF;color:#1D4ED8;font-weight:800;margin-bottom:6px;"><span>← Kembali ke Proyek</span></div>
    <div style="padding:8px 8px 12px;border-bottom:1px solid #E2E8F0;margin-bottom:8px;">
      <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:800;margin-bottom:6px;">
        <span>${{doneCount}} dari 5 Bab</span><span style="color:#2563EB;">${{Math.round(doneCount*20)}}%</span>
      </div>
      <div style="height:7px;background:#E2E8F0;border-radius:999px;overflow:hidden;">
        <div style="height:100%;width:${{doneCount*20}}%;background:#2563EB;border-radius:999px;"></div>
      </div>
    </div>
    <div class="sb-group">STRUKTUR NASKAH</div>
    <div class="sb-item ${{activeBab==='sampul'?'active':''}}"><span>📄 Sampul &amp; Depan</span><span class="sb-dot ${{doneCount>=1?'done':''}}"></span></div>
    <div class="sb-item ${{activeBab==='bab1'?'active':''}}"><span>Bab I Pendahuluan</span><span class="sb-dot ${{doneCount>=1?'done':(isGenerating?'spin':'')}}"></span></div>
    <div class="sb-item ${{activeBab==='bab2'?'active':''}}"><span>Bab II Tinjauan Pustaka</span><span class="sb-dot ${{doneCount>=2?'done':''}}"></span></div>
    <div class="sb-item ${{activeBab==='bab3'?'active':''}}"><span>Bab III Metodologi</span><span class="sb-dot ${{doneCount>=3?'done':''}}"></span></div>
    <div class="sb-item ${{activeBab==='bab4'?'active':''}}"><span>Bab IV Hasil Penelitian</span><span class="sb-dot ${{doneCount>=4?'done':''}}"></span></div>
    <div class="sb-item ${{activeBab==='bab5'?'active':''}}"><span>Bab V Penutup</span><span class="sb-dot ${{doneCount>=5?'done':''}}"></span></div>
    <div class="sb-item ${{activeBab==='pustaka'?'active':''}}"><span>Daftar Pustaka (DOI)</span><span class="sb-dot ${{doneCount>=5?'done':''}}"></span></div>

    <div style="margin-top:12px;padding:12px;border-radius:12px;background:#EFF6FF;border:1.5px solid #BFDBFE;">
      <div style="font-size:11.5px;font-weight:800;color:#1D4ED8;margin-bottom:4px;">⚡ Penulisan Berurutan</div>
      <div style="font-size:11px;color:#475569;margin-bottom:8px;">Susun otomatis Bab I–V &amp; Daftar Pustaka</div>
      <div id="btnSusunSkripsi" class="btn-blue" style="width:100%;padding:10px 8px;font-size:12.5px;">Susun Skripsi (Bab I–V)</div>
    </div>

    <div id="formatBox" style="margin-top:12px;padding:11px;border-radius:12px;background:#F8FAFC;border:1.5px solid #CBD5E1;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
        <span style="font-size:12px;font-weight:800;">Format &amp; Margin</span>
        <span style="font-size:10.5px;font-weight:800;background:#DBEAFE;color:#1D4ED8;padding:2px 7px;border-radius:999px;">4-4-3-3 cm</span>
      </div>
      <div style="font-size:11.5px;color:#334155;font-weight:700;">Times New Roman 12pt · Spasi 1,5</div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px;">
        <div id="btnWord" class="btn-blue" style="padding:9px 6px;font-size:12px;">↓ Word (.docx)</div>
        <div id="btnPdf" class="btn-outline" style="padding:9px 6px;font-size:12px;">↓ PDF (.pdf)</div>
      </div>
    </div>
  </div>
`;

const manuscriptHTML = `
  <div class="a4-sheet">
    <div style="text-align:center;font-size:13px;font-weight:700;letter-spacing:0.08em;">SKRIPSI</div>
    <div class="a4-cover-title">KLASIFIKASI SENTIMEN KOMENTAR PENGGUNA TIKTOK MENGGUNAKAN ALGORITMA MULTINOMIAL NAIVE BAYES DAN TF-IDF</div>
    <div style="text-align:center;font-size:12.5px;margin-bottom:24px;">Diajukan sebagai Salah Satu Syarat Memperoleh Gelar Sarjana<br/>Program Studi Teknik Informatika</div>
    <div style="width:68px;height:68px;border-radius:999px;border:2px solid #334155;margin:14px auto 22px;display:flex;align-items:center;justify-content:center;font-size:28px;">🎓</div>
    <div style="text-align:center;font-size:13px;font-weight:700;">OLEH:<br/><u>Winda Putri</u><br/>NIM: 2210511042</div>
  </div>
  <div class="a4-sheet">
    <div class="a4-h">BAB I<br/>PENDAHULUAN</div>
    <div class="a4-sub">1.1 Latar Belakang Masalah</div>
    <div class="a4-p">Perkembangan media sosial berbasis video pendek seperti TikTok telah mendorong munculnya jutaan opini publik setiap harinya mengenai berbagai produk digital maupun kebijakan publik <span class="a4-cite">(Putra &amp; Wibowo, 2023)</span>. Volume komentar yang sangat besar membuat proses pemetaan sentimen secara manual menjadi lambat dan rentan terhadap ketidakonsistenan.</div>
    <div class="a4-p">Penelitian terdahulu oleh <span class="a4-cite">Rahmawati et al. (2022)</span> menunjukkan bahwa kombinasi pembobotan kata TF-IDF dengan algoritma Multinomial Naive Bayes mampu memberikan akurasi klasifikasi yang stabil pada teks berbahasa Indonesia tanpa memerlukan komputasi GPU berat.</div>
    <div class="a4-sub">1.2 Rumusan Masalah</div>
    <div class="a4-p">Bagaimana tingkat akurasi algoritma Multinomial Naive Bayes dengan pembobotan TF-IDF n-gram dan kamus normalisasi slang dalam mengklasifikasikan sentimen komentar berbahasa Indonesia pada platform TikTok?</div>
  </div>
  <div class="a4-sheet">
    <div class="a4-h">DAFTAR PUSTAKA</div>
    <div class="a4-p" style="text-indent:-24px;padding-left:24px;">Putra, B. H., &amp; Wibowo, A. (2023). Klasifikasi opini pengguna media sosial menggunakan pendekatan TF-IDF dan Naive Bayes. <i>Jurnal Sistem Informasi Bisnis</i>, 13(1), 44–52. <span class="a4-cite">https://doi.org/10.21456/vol13iss1pp44-52</span></div>
    <div class="a4-p" style="text-indent:-24px;padding-left:24px;">Rahmawati, D., Firdaus, M., &amp; Prakoso, T. (2022). Analisis sentimen komentar publik terhadap layanan digital nasional. <i>JNTETI</i>, 11(4), 298–306. <span class="a4-cite">https://doi.org/10.22146/jnteti.v11i4.4120</span></div>
    <div class="a4-p" style="text-indent:-24px;padding-left:24px;">Sari, N. P., &amp; Pratama, Y. (2024). Normalisasi kata tidak baku pada data komentar TikTok berbahasa Indonesia. <i>Jurnal RESTI</i>, 8(1), 89–98. <span class="a4-cite">https://doi.org/10.29207/resti.v8i1.5432</span></div>
  </div>
`;

const sceneRoot = document.getElementById('sceneRoot');
const cameraRig = document.getElementById('cameraRig');
const screenCamera = document.getElementById('screenCamera');
const sceneHeader = document.getElementById('sceneHeader');
const sceneTitle = document.getElementById('sceneTitle');
const sceneSubtitle = document.getElementById('sceneSubtitle');
const urlText = document.getElementById('urlText');
const appToast = document.getElementById('appToast');
const focusRing = document.getElementById('focusRing');
const clickRipple = document.getElementById('clickRipple');
const cursorWrap = document.getElementById('cursorWrap');
const captionBox = document.getElementById('captionBox');
const progressFill = document.getElementById('progressFill');
const introCover = document.getElementById('introCover');
const gridFloor = document.getElementById('gridFloor');

let mountedSceneId = null;
let btnPosCache = {{}};

function measureElementCenter(selector) {{
  const root = document.getElementById('sceneRoot');
  const el = selector.startsWith('#') || selector.includes(' ') ? document.querySelector(selector) : document.getElementById(selector);
  if (!root || !el) return [0.5, 0.5];
  const prevT = screenCamera.style.transform;
  screenCamera.style.transform = 'none';
  const rr = root.getBoundingClientRect();
  const er = el.getBoundingClientRect();
  screenCamera.style.transform = prevT;
  if (!rr.width || !er.width) return [0.5, 0.5];
  return [
    clamp((er.left + er.width * 0.5 - rr.left) / rr.width, 0.04, 0.96),
    clamp((er.top + er.height * 0.5 - rr.top) / rr.height, 0.04, 0.96),
  ];
}}

function cacheSceneButtons(id) {{
  btnPosCache = {{}};
  const map = {{
    cari_judul: ['btnTemukan', '#jRow0 .j-btn'],
    buat_proyek: ['pickFullSkripsi', 'btnBuatProyek'],
    workspace_generate: ['btnSusunSkripsi'],
    export_word_pdf: ['btnWord', 'btnPdf'],
    simulasi_sidang: ['btnEvalSidang'],
    ppt_sidang: ['th0', 'btnGenPpt', 'btnUnduhPpt'],
  }};
  (map[id] || []).forEach((sel) => {{ btnPosCache[sel] = measureElementCenter(sel); }});
}}

const pt = (sel, fb) => btnPosCache[sel] || fb;

function setCameraZoom(zoom, focusX, focusY) {{
  const maxPanX = 992 * (zoom - 1) * 0.5;
  const maxPanY = 1068 * (zoom - 1) * 0.5;
  const px = clamp((0.5 - focusX) * 992 * zoom, -maxPanX, maxPanX);
  const py = clamp((0.5 - focusY) * 1068 * zoom, -maxPanY, maxPanY);
  screenCamera.style.transform = `translate3d(${{px.toFixed(1)}}px, ${{py.toFixed(1)}}px, 0) scale(${{zoom.toFixed(4)}})`;
}}

function setCursor(xNorm, yNorm, alpha, clickPulseT) {{
  const px = xNorm * 992;
  const py = yNorm * 1068;
  let sc = 1.0;
  if (clickPulseT >= -0.05 && clickPulseT <= 0.22) {{
    sc = 1.0 - Math.sin(clamp((clickPulseT + 0.05)/0.27, 0, 1) * Math.PI) * 0.24;
  }}
  cursorWrap.style.opacity = String(clamp(alpha, 0, 1).toFixed(3));
  cursorWrap.style.transform = `translate3d(${{px.toFixed(1)}}px, ${{py.toFixed(1)}}px, 0) scale(${{sc.toFixed(3)}})`;

  focusRing.style.left = px.toFixed(1) + 'px';
  focusRing.style.top = py.toFixed(1) + 'px';
  if (clickPulseT >= -0.50 && clickPulseT <= 0.50) {{
    const fp = clamp((clickPulseT + 0.50) / 0.30, 0, 1);
    const fo = clickPulseT > 0.18 ? 1 - clamp((clickPulseT - 0.18)/0.32, 0, 1) : 1;
    focusRing.style.opacity = String((fp * fo * 0.92).toFixed(3));
    focusRing.style.transform = `scale(${{lerp(1.24, 1.0, fp).toFixed(3)}})`;
  }} else {{ focusRing.style.opacity = '0'; }}

  clickRipple.style.left = px.toFixed(1) + 'px';
  clickRipple.style.top = py.toFixed(1) + 'px';
  if (clickPulseT >= 0 && clickPulseT <= 0.50) {{
    const rp = clickPulseT / 0.50;
    clickRipple.style.opacity = String((1 - rp).toFixed(3));
    clickRipple.style.transform = `scale(${{(0.35 + rp * 1.4).toFixed(3)}})`;
  }} else {{ clickRipple.style.opacity = '0'; }}
}}

function showToast(text, alpha) {{
  if (alpha <= 0.01) {{ appToast.style.opacity = '0'; return; }}
  appToast.textContent = text;
  appToast.style.opacity = String(clamp(alpha, 0, 1).toFixed(3));
  appToast.style.transform = `translate3d(0, ${{( (1 - clamp(alpha,0,1)) * -18 ).toFixed(1)}}px, 0)`;
}}

function mountScene(id) {{
  mountedSceneId = id;
  showToast('', 0);
  if (id === 'cari_judul') {{
    const listHtml = JUDUL_10.map((j, idx) => `
      <div class="judul-row" id="jRow${{idx}}">
        <div class="j-num">${{idx+1}}</div>
        <div class="j-text">${{j}}</div>
        <div class="j-btn">Gunakan Judul →</div>
      </div>
    `).join('');
    sceneRoot.innerHTML = `
      <div class="app-shell">
        ${{sidebarHTML('judul')}}
        <div class="app-main">
          <div class="kicker-blue">EKSPLORASI TOPIK · GRATIS UNLIMITED</div>
          <div class="h1-app">Cari Judul Skripsi</div>
          <div class="p-app">Ketik topik penelitianmu — AI sarankan 10 judul spesifik siap ACC</div>
          <div class="card">
            <span class="field-lbl">Topik atau Bidang Penelitian *</span>
            <div class="fake-input focused"><span id="typedTopik"></span><span class="caret" id="topikCaret"></span></div>
            <div class="row-2">
              <div><span class="field-lbl">Metodologi *</span><div class="fake-input" id="fieldMetode">Kuantitatif (Survei / Regresi)</div></div>
              <div><span class="field-lbl">Program Studi</span><div class="fake-input" id="fieldProdi">Teknik Informatika</div></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;">
              <span style="font-size:12px;font-weight:700;color:#64748B;">REKOMENDASI 10 JUDUL TERSTRUKTUR</span>
              <div class="btn-blue" id="btnTemukan">Temukan 10 Judul →</div>
            </div>
          </div>
          <div class="card" id="judulResultCard" style="opacity:0;padding:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
              <span style="font-size:15px;font-weight:900;color:#0F172A;">Rekomendasi 10 Judul Skripsi</span>
              <span style="font-size:12px;font-weight:700;color:#2563EB;">Scroll &amp; klik Gunakan Judul →</span>
            </div>
            <div class="judul-scroll-clip"><div class="judul-scroll-inner" id="judulScrollInner">${{listHtml}}</div></div>
          </div>
        </div>
      </div>
    `;
  }} else if (id === 'buat_proyek') {{
    sceneRoot.innerHTML = `
      <div class="app-shell">
        ${{sidebarHTML('proyek')}}
        <div class="app-main">
          <div class="kicker-blue">PENGATURAN PROYEK BARU</div>
          <div class="h1-app">Buat Proyek Skripsi</div>
          <div class="p-app">Judul pilihanmu otomatis terisi — lengkapi data &amp; format kampus</div>
          <div class="card">
            <span class="field-lbl">Judul Skripsi Terpilih (Otomatis Terisi)</span>
            <div class="fake-input" id="boxJudulAuto" style="background:#EFF6FF;border-color:#93C5FD;color:#1E3A8A;line-height:1.35;">
              Klasifikasi Sentimen Komentar Pengguna TikTok Menggunakan Algoritma Multinomial Naive Bayes dan TF-IDF
            </div>
            <span class="field-lbl" style="margin-top:14px;">Jenis Dokumen</span>
            <div class="row-2" style="margin-top:4px;">
              <div class="btn-outline">Proposal (Bab I–III)</div>
              <div class="btn-outline" id="pickFullSkripsi">Skripsi Penuh (Bab I–V)</div>
            </div>
            <div class="row-2">
              <div><span class="field-lbl">Nama Mahasiswa</span><div class="fake-input focused"><span id="typedNama"></span><span class="caret" id="namaCaret"></span></div></div>
              <div><span class="field-lbl">NIM / NPM</span><div class="fake-input"><span id="typedNim"></span></div></div>
            </div>
            <div class="row-2">
              <div><span class="field-lbl">Universitas / Kampus</span><div class="fake-input"><span id="typedKampus"></span></div></div>
              <div><span class="field-lbl">Format &amp; Margin</span><div class="fake-input" style="color:#1D4ED8;">A4 · Margin 4-4-3-3 · TNR 12pt</div></div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:20px;">
              <div class="btn-blue" id="btnBuatProyek" style="padding:14px 26px;font-size:15.5px;">Buat Proyek &amp; Masuk Workspace →</div>
            </div>
          </div>
        </div>
      </div>
    `;
  }} else if (id === 'workspace_generate' || id === 'export_word_pdf') {{
    sceneRoot.innerHTML = `
      <div class="app-shell">
        <div id="wsSidebarSlot">${{workspaceSidebarHTML('sampul', id==='export_word_pdf'?5:0, false)}}</div>
        <div class="app-main" style="padding:18px 20px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
            <div style="font-size:19px;font-weight:900;color:#0F172A;">Workspace Penulisan</div>
            <div style="display:flex;gap:8px;">
              <div class="btn-outline" style="padding:7px 12px;font-size:12px;">📖 Lihat Semua Bab</div>
              <div class="btn-outline" style="padding:7px 12px;font-size:12px;">🧪 Buka Revisi</div>
            </div>
          </div>
          <div class="a4-paper-clip">
            <div class="a4-scroll" id="a4Scroll">${{manuscriptHTML}}</div>
            <div class="loading-overlay" id="wsLoading" style="display:none;">
              <div class="loading-card">
                <div class="spinner-ring" id="wsSpinner"></div>
                <div style="font-size:21px;font-weight:900;color:#0F172A;">Menyusun Skripsi Lengkap (Bab I–V)...</div>
                <div style="font-size:14px;color:#64748B;margin-top:4px;">Format A4 Margin 4-4-3-3 &amp; sitasi jurnal ber-DOI asli</div>
                <div class="load-bar-bg"><div class="load-bar-fill" id="wsBarFill"></div></div>
                <div style="display:flex;justify-content:space-between;font-size:14px;font-weight:800;color:#2563EB;">
                  <span id="wsStatusTxt">Menyusun Sampul &amp; Bab I...</span>
                  <span id="wsPctTxt">0%</span>
                </div>
                <div class="load-steps">
                  <div class="load-step-row" id="ls0"><span>1. Sampul, Daftar Isi &amp; Bab I Pendahuluan</span><span id="ls0s">...</span></div>
                  <div class="load-step-row" id="ls1"><span>2. Bab II Tinjauan Pustaka + Sitasi DOI</span><span id="ls1s">...</span></div>
                  <div class="load-step-row" id="ls2"><span>3. Bab III Metodologi Penelitian</span><span id="ls2s">...</span></div>
                  <div class="load-step-row" id="ls3"><span>4. Bab IV Hasil &amp; Bab V Penutup</span><span id="ls3s">...</span></div>
                  <div class="load-step-row" id="ls4"><span>5. Daftar Pustaka APA 7th Ber-DOI</span><span id="ls4s">...</span></div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    `;
  }} else if (id === 'simulasi_sidang') {{
    sceneRoot.innerHTML = `
      <div class="app-shell">
        ${{sidebarHTML('sidang')}}
        <div class="app-main">
          <div class="kicker-blue">LATIHAN TANYA JAWAB DOSEN PENGUJI AI</div>
          <div class="h1-app">Simulasi Sidang Skripsi</div>
          <div class="p-app">Pertanyaan disusun langsung dari isi Bab I–V skripsimu</div>
          <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
              <span style="font-size:12px;font-weight:800;padding:4px 12px;border-radius:999px;background:#DBEAFE;color:#1D4ED8;">Penguji Metodologi &amp; Data</span>
              <span style="font-size:12.5px;font-weight:700;color:#64748B;">Pertanyaan 1 dari 5</span>
            </div>
            <div style="font-size:17px;font-weight:800;color:#0F172A;line-height:1.38;margin-bottom:12px;">
              Mengapa Anda memilih algoritma Multinomial Naive Bayes + TF-IDF dibandingkan IndoBERT, dan bagaimana cara menangani kata slang pada komentar TikTok?
            </div>
            <div style="padding:12px 14px;border-radius:11px;background:#FEFCE8;border:1px solid #FDE047;font-size:13px;color:#854D0E;margin-bottom:14px;">
              <b>💡 Kisi-kisi Jawaban:</b> Jelaskan efisiensi komputasi tanpa GPU berat pada 5.000 data, serta peran kamus normalisasi slang yang menaikkan akurasi menjadi 89,4%.
            </div>
            <span class="field-lbl">Jawabanmu</span>
            <div class="fake-input focused" style="min-height:110px;align-items:flex-start;line-height:1.45;">
              <span id="typedJawab"></span><span class="caret" id="jawabCaret"></span>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:14px;">
              <div class="btn-blue" id="btnEvalSidang">Simpan &amp; Evaluasi Jawaban →</div>
            </div>
          </div>
          <div class="score-card" id="scoreCard" style="opacity:0;transform:translateY(18px);">
            <div class="score-circle"><div class="score-num" id="scoreNum">0</div><div class="score-sub">/ 100</div></div>
            <div>
              <div style="font-size:18px;font-weight:900;color:#065F46;margin-bottom:4px;">✓ Sangat Siap Sidang! (Nilai A)</div>
              <div style="font-size:13.5px;color:#1E293B;line-height:1.42;">Argumentasi metodologi kuat &amp; terukur. Menyebutkan bukti empiris peningkatan akurasi 82,1% → 89,4% dengan 10-Fold Cross Validation.</div>
            </div>
          </div>
        </div>
      </div>
    `;
  }} else if (id === 'ppt_sidang') {{
    sceneRoot.innerHTML = `
      <div class="app-shell">
        ${{sidebarHTML('ppt')}}
        <div class="app-main">
          <div class="kicker-blue">SLIDE PRESENTASI OTOMATIS · 13 TEMA</div>
          <div class="h1-app">Generate PPT Sidang</div>
          <div class="p-app">Pilih tema desain, generate otomatis dari skripsimu, lalu unduh .pptx</div>
          <div class="card" style="padding:16px 18px;">
            <span class="field-lbl">Pilih Tema Desain (13 Tema Tersedia)</span>
            <div class="theme-grid">
              <div class="theme-card" id="th0"><div class="theme-swatch" style="background:linear-gradient(135deg,#0F172A,#2563EB);"></div><div style="font-size:13px;font-weight:800;">Royal Blue</div></div>
              <div class="theme-card" id="th1"><div class="theme-swatch" style="background:linear-gradient(135deg,#064E3B,#10B981);"></div><div style="font-size:13px;font-weight:800;">Emerald Academic</div></div>
              <div class="theme-card" id="th2"><div class="theme-swatch" style="background:linear-gradient(135deg,#312E81,#6366F1);"></div><div style="font-size:13px;font-weight:800;">Indigo Clean</div></div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="font-size:13px;font-weight:700;color:#475569;">Proyek: Klasifikasi Sentimen TikTok (Bab I–V)</span>
              <div class="btn-blue" id="btnGenPpt">✨ Generate PPT Sidang →</div>
            </div>
          </div>
          <div id="pptPreviewWrap" style="opacity:0;">
            <div class="ppt-stage">
              <div class="ppt-slide" id="pptSlide0">
                <div style="font-size:13px;font-weight:800;color:#93C5FD;letter-spacing:0.1em;margin-bottom:12px;">SEMINAR SIDANG SKRIPSI · SLIDE 1 / 10</div>
                <div style="font-size:28px;font-weight:950;line-height:1.22;margin-bottom:18px;">Klasifikasi Sentimen Komentar TikTok Menggunakan Multinomial Naive Bayes &amp; TF-IDF</div>
                <div style="font-size:16px;color:#DBEAFE;font-weight:600;">Winda Putri (2210511042) · Program Studi Teknik Informatika</div>
              </div>
              <div class="ppt-slide" id="pptSlide1" style="opacity:0;background:linear-gradient(135deg,#0B132B,#1D4ED8);">
                <div style="font-size:13px;font-weight:800;color:#FDE047;letter-spacing:0.1em;margin-bottom:14px;">BAB I · LATAR BELAKANG &amp; RUMUSAN MASALAH · SLIDE 2 / 10</div>
                <div style="font-size:24px;font-weight:900;margin-bottom:16px;">Mengapa Penelitian Ini Penting?</div>
                <div style="display:flex;flex-direction:column;gap:12px;font-size:16px;font-weight:600;color:#E0F2FE;">
                  <div>• Jutaan komentar TikTok sulit dipetakan manual secara akurat.</div>
                  <div>• Normalisasi slang Indonesia krusial untuk meningkatkan akurasi NLP.</div>
                  <div>• Naive Bayes + TF-IDF efisien &amp; cepat tanpa kebutuhan GPU berat.</div>
                </div>
              </div>
              <div class="ppt-slide" id="pptSlide2" style="opacity:0;background:linear-gradient(135deg,#064E3B,#0F766E);">
                <div style="font-size:13px;font-weight:800;color:#A7F3D0;letter-spacing:0.1em;margin-bottom:14px;">BAB IV · HASIL PENELITIAN · SLIDE 8 / 10</div>
                <div style="font-size:25px;font-weight:900;margin-bottom:18px;">Peningkatan Akurasi Model: 82,1% → 89,4%</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                  <div style="padding:18px;border-radius:14px;background:rgba(255,255,255,0.14);"><div style="font-size:13px;opacity:0.85;">Baseline Naive Bayes</div><div style="font-size:34px;font-weight:950;">82,1%</div></div>
                  <div style="padding:18px;border-radius:14px;background:rgba(250,204,21,0.22);border:1.5px solid #FACC15;"><div style="font-size:13px;color:#FEF08A;">+ Kamus Slang &amp; TF-IDF</div><div style="font-size:34px;font-weight:950;color:#FDE047;">89,4%</div></div>
                </div>
              </div>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;">
              <span style="font-size:14px;font-weight:800;color:#0F172A;">✓ 10 Slide Siap Presentasi · Tema Royal Blue</span>
              <div class="btn-blue" id="btnUnduhPpt">↓ Unduh File .pptx</div>
            </div>
          </div>
        </div>
      </div>
    `;
  }}
}}

window.renderAt = async function(t) {{
  const total = DATA.duration || 60;
  progressFill.style.width = (clamp(t / total, 0, 1) * 100).toFixed(2) + '%';
  gridFloor.style.backgroundPosition = `0px ${{(t * 34) % 64}}px`;

  // 0.0s -> 0.55s Cover Frame, 0.55 -> 0.88s clean zoom-fade out
  if (t < 0.55) {{
    introCover.style.display = 'flex'; introCover.style.opacity = '1'; introCover.style.transform = 'scale(1)';
  }} else if (t < 0.88) {{
    const cp = easeInOut((t - 0.55) / 0.33);
    introCover.style.display = 'flex'; introCover.style.opacity = String((1 - cp).toFixed(3));
    introCover.style.transform = `scale(${{(1 + cp * 0.12).toFixed(4)}})`;
  }} else {{ introCover.style.display = 'none'; }}

  let sIdx = DATA.scenes.length - 1;
  for (let i = 0; i < DATA.scenes.length; i++) {{
    if (t >= DATA.scenes[i].start && t < DATA.scenes[i].end) {{ sIdx = i; break; }}
  }}
  const sc = DATA.scenes[sIdx];
  const localT = Math.max(0, t - sc.start);
  const sDur = Math.max(1, sc.end - sc.start);

  if (mountedSceneId !== sc.id) {{
    mountScene(sc.id);
    cacheSceneButtons(sc.id);
    sceneTitle.textContent = sc.title;
    sceneSubtitle.textContent = sc.subtitle;
    urlText.textContent = sc.url;
  }}

  // Straight (LURUS) scene entrance/exit
  const inP = easeOut(localT / 0.42);
  const outP = (localT > sDur - 0.32 && sIdx < DATA.scenes.length - 1) ? 1 - easeInOut((localT - (sDur - 0.32)) / 0.32) : 1;
  const dir = sIdx % 2 === 0 ? 1 : -1;
  const rigX = localT < 0.42 ? lerp(75 * dir, 0, inP) : (outP < 1 ? lerp(-85 * dir, 0, outP) : 0);
  const rigScale = localT < 0.42 ? lerp(0.96, 1.0, inP) : (outP < 1 ? lerp(0.96, 1.0, outP) : 1.0);
  cameraRig.style.opacity = String((clamp(localT / 0.25, 0, 1) * outP).toFixed(3));
  cameraRig.style.transform = `translate3d(${{rigX.toFixed(1)}}px, 0, 0) scale(${{rigScale.toFixed(4)}})`;
  sceneHeader.style.opacity = String((inP * outP).toFixed(3));

  // Helper to get beat start/end relative to scene start
  const bs = (i) => sc.beats[i] ? (sc.beats[i].start - sc.start) : sDur;
  const be = (i) => sc.beats[i] ? (sc.beats[i].end - sc.start) : sDur;

  // === ATOMIC BEAT-LOCKED ANIMATIONS ===
  if (sc.id === 'cari_judul') {{
    const fullTopik = "Analisis sentimen komentar TikTok Naive Bayes";
    const pTemukan = pt('btnTemukan', [0.84, 0.34]);
    const pGunakan = pt('#jRow0 .j-btn', [0.86, 0.505]);
    const click1 = be(1) - 0.14;
    const click2 = be(3) - 0.32;

    // Beat 0: clean empty form (no typing yet!) -> Beat 1: live typing runs EXACTLY bs(1) -> click1 - 1.1s!
    const typeP = clamp((localT - bs(1)) / Math.max(1.2, (click1 - 1.1) - bs(1)), 0, 1);
    document.getElementById('typedTopik').textContent = fullTopik.slice(0, Math.round(typeP * fullTopik.length));
    document.getElementById('topikCaret').style.opacity = (localT >= bs(1) && localT < click1 && Math.floor(t*3)%2===0) ? '1' : '0';

    // Beat 2: 10 judul reveal RIGHT at bs(2), smooth scroll down during Beat 2!
    const resCard = document.getElementById('judulResultCard');
    const scrollInner = document.getElementById('judulScrollInner');
    resCard.style.opacity = String(easeOut((localT - bs(2)) / 0.38).toFixed(3));

    let scrollY = 0;
    if (localT >= bs(2) + 0.5 && localT < bs(3)) {{
      const sp = easeInOut((localT - (bs(2) + 0.5)) / Math.max(0.8, be(2) - (bs(2) + 0.6)));
      scrollY = lerp(0, -490, sp);
    }} else if (localT >= bs(3)) {{
      const backP = easeInOut((localT - bs(3)) / 0.85);
      scrollY = lerp(-490, 0, backP);
    }}
    scrollInner.style.transform = `translate3d(0, ${{scrollY.toFixed(1)}}px, 0)`;

    const j0 = document.getElementById('jRow0');
    if (localT >= click2) {{
      j0.className = 'judul-row picked';
      showToast('✓ Judul #1 dipilih — masuk form proyek!', clamp((localT - click2)/0.25, 0, 1));
    }} else {{ j0.className = 'judul-row'; showToast('', 0); }}

    if (localT < bs(1)) {{
      setCameraZoom(1.0, 0.5, 0.5);
      setCursor(0.55, 0.25, 0.0, 99);
    }} else if (localT < bs(2)) {{
      const zp = easeInOut((localT - bs(1)) / 0.8);
      setCameraZoom(lerp(1.0, 1.30, zp), pTemukan[0] - 0.14, pTemukan[1]);
      const gp = easeInOut((localT - (click1 - 0.85)) / 0.85);
      setCursor(lerp(0.42, pTemukan[0], gp), lerp(0.24, pTemukan[1], gp), clamp((localT - bs(1))/0.3,0,1), localT - click1);
    }} else if (localT < bs(3)) {{
      const zp = easeInOut((localT - bs(2)) / 0.6);
      setCameraZoom(lerp(1.30, 1.04, zp), 0.58, 0.62);
      setCursor(pTemukan[0], 0.55, 0.35, 99);
    }} else {{
      const zp = easeInOut((localT - (bs(3) + 0.4)) / 0.7);
      setCameraZoom(lerp(1.04, 1.32, zp), pGunakan[0] - 0.14, pGunakan[1]);
      const gp = easeInOut((localT - (click2 - 0.75)) / 0.75);
      setCursor(lerp(0.65, pGunakan[0], gp), lerp(0.66, pGunakan[1], gp), 1, localT - click2);
    }}
  }}

  else if (sc.id === 'buat_proyek') {{
    const pPick = pt('pickFullSkripsi', [0.76, 0.35]);
    const pBuat = pt('btnBuatProyek', [0.78, 0.54]);
    const clickPick = bs(1) + 0.55;
    const clickBuat = bs(2) + 1.15;

    // Beat 1: pick Skripsi Penuh + live typing Nama, NIM, Kampus across bs(1) -> be(1)!
    const pickEl = document.getElementById('pickFullSkripsi');
    pickEl.className = localT >= clickPick ? 'btn-outline active-pick' : 'btn-outline';
    pickEl.textContent = localT >= clickPick ? '✓ Skripsi Penuh (Bab I–V)' : 'Skripsi Penuh (Bab I–V)';

    const typeSpan = Math.max(1.5, be(1) - (clickPick + 0.3));
    const tp = clamp((localT - (clickPick + 0.3)) / typeSpan, 0, 1);
    const tNama = "Winda Putri", tNim = "2210511042", tKampus = "Universitas Negeri Makassar";
    document.getElementById('typedNama').textContent = tNama.slice(0, Math.round(clamp(tp/0.35, 0, 1) * tNama.length));
    document.getElementById('typedNim').textContent = tNim.slice(0, Math.round(clamp((tp-0.35)/0.25, 0, 1) * tNim.length));
    document.getElementById('typedKampus').textContent = tKampus.slice(0, Math.round(clamp((tp-0.60)/0.40, 0, 1) * tKampus.length));
    document.getElementById('namaCaret').style.opacity = (tp > 0 && tp < 0.35 && Math.floor(t*3)%2===0) ? '1' : '0';

    const btn = document.getElementById('btnBuatProyek');
    if (localT >= clickBuat) {{
      btn.textContent = '✓ Membuka Workspace Penulisan...';
      showToast('✓ Proyek Skripsi berhasil dibuat!', clamp((localT - clickBuat)/0.25, 0, 1));
    }} else {{ btn.textContent = 'Buat Proyek & Masuk Workspace →'; showToast('', 0); }}

    if (localT < bs(1)) {{
      const zp = easeInOut(localT / 0.8);
      setCameraZoom(lerp(1.0, 1.24, zp), 0.58, 0.24);
      setCursor(0.55, 0.24, 0.0, 99);
    }} else if (localT < bs(2)) {{
      const zp = easeInOut((localT - bs(1)) / 0.7);
      setCameraZoom(lerp(1.24, 1.18, zp), 0.58, 0.42);
      const gp = easeInOut((localT - bs(1)) / 0.55);
      setCursor(lerp(0.55, pPick[0], gp), lerp(0.28, pPick[1], gp), 1, localT - clickPick);
    }} else {{
      const zp = easeInOut((localT - bs(2)) / 0.7);
      setCameraZoom(lerp(1.18, 1.32, zp), pBuat[0] - 0.12, pBuat[1]);
      const gp = easeInOut((localT - (clickBuat - 0.75)) / 0.75);
      setCursor(lerp(pPick[0], pBuat[0], gp), lerp(pPick[1], pBuat[1], gp), 1, localT - clickBuat);
    }}
  }}

  else if (sc.id === 'workspace_generate') {{
    const pSusun = pt('btnSusunSkripsi', [0.125, 0.56]);
    const clickSusun = be(0) - 0.14;
    const loadStart = bs(1);
    const loadEnd = bs(2);
    const wsLoading = document.getElementById('wsLoading');
    const a4Scroll = document.getElementById('a4Scroll');
    const sbSlot = document.getElementById('wsSidebarSlot');

    if (localT < loadStart) {{
      wsLoading.style.display = 'none';
      sbSlot.innerHTML = workspaceSidebarHTML('sampul', 0, false);
      a4Scroll.style.transform = 'translate3d(0,0,0)';
      showToast('', 0);
      const zp = easeInOut((localT - 0.8) / 0.9);
      setCameraZoom(lerp(1.0, 1.42, zp), pSusun[0] + 0.04, pSusun[1]);
      const gp = easeInOut((localT - (clickSusun - 0.9)) / 0.9);
      setCursor(lerp(0.48, pSusun[0], gp), lerp(0.32, pSusun[1], gp), clamp(localT/0.4,0,1), localT - clickSusun);
    }} else if (localT < loadEnd) {{
      wsLoading.style.display = 'flex';
      const lp = clamp((localT - loadStart) / Math.max(1.0, (be(1) - 0.15) - loadStart), 0, 1);
      const pct = Math.min(100, Math.round(lp * 100));
      const doneBabs = Math.min(5, Math.floor(pct / 20));
      sbSlot.innerHTML = workspaceSidebarHTML('bab' + Math.min(5, doneBabs+1), doneBabs, true);
      document.getElementById('wsSpinner').style.transform = `rotate(${{(t * 360).toFixed(0)}}deg)`;
      document.getElementById('wsBarFill').style.width = pct + '%';
      document.getElementById('wsPctTxt').textContent = pct + '%';
      const labels = ['Menyusun Sampul & Bab I...', 'Menyusun Bab II + Sitasi DOI...', 'Menyusun Bab III Metodologi...', 'Menyusun Bab IV & Bab V...', 'Merapikan Daftar Pustaka APA 7th...'];
      const activeIdx = Math.min(4, Math.floor(pct / 20));
      document.getElementById('wsStatusTxt').textContent = pct >= 100 ? 'Selesai 100%!' : labels[activeIdx];
      for (let i = 0; i < 5; i++) {{
        const r = document.getElementById('ls' + i), s = document.getElementById('ls' + i + 's');
        if (pct >= (i + 1) * 20) {{ r.className = 'load-step-row done'; s.textContent = '✓ Selesai'; }}
        else if (i === activeIdx) {{ r.className = 'load-step-row active'; s.textContent = 'Menulis...'; }}
        else {{ r.className = 'load-step-row'; s.textContent = 'Menunggu'; }}
      }}
      const zp = easeInOut((localT - loadStart) / 0.7);
      setCameraZoom(lerp(1.42, 1.14, zp), 0.60, 0.48);
      setCursor(pSusun[0], pSusun[1], 0.25, 99);
    }} else {{
      wsLoading.style.display = 'none';
      sbSlot.innerHTML = workspaceSidebarHTML('bab1', 5, false);
      const sp = easeInOut((localT - loadEnd) / Math.max(1.5, be(2) - loadEnd));
      a4Scroll.style.transform = `translate3d(0, ${{(lerp(0, -640, sp)).toFixed(1)}}px, 0)`;
      showToast('✓ Bab I–V & Daftar Pustaka Selesai 100%!', clamp((localT - loadEnd)/0.3, 0, 1));
      setCameraZoom(1.06, 0.58, 0.50);
      setCursor(0.62, 0.42, 0.0, 99);
    }}
  }}

  else if (sc.id === 'export_word_pdf') {{
    const pWord = pt('btnWord', [0.075, 0.77]);
    const pPdf = pt('btnPdf', [0.185, 0.77]);
    const clickWord = be(0) - 0.22;
    const clickPdf = bs(1) + 0.95;
    document.getElementById('a4Scroll').style.transform = 'translate3d(0, -640px, 0)';
    document.getElementById('wsSidebarSlot').innerHTML = workspaceSidebarHTML('pustaka', 5, false);

    if (localT < bs(1)) {{
      const zp = easeInOut((localT - 0.5) / 0.8);
      setCameraZoom(lerp(1.0, 1.50, zp), pWord[0] + 0.06, pWord[1]);
      const gp = easeInOut((localT - (clickWord - 0.85)) / 0.85);
      setCursor(lerp(0.42, pWord[0], gp), lerp(0.55, pWord[1], gp), clamp(localT/0.3,0,1), localT - clickWord);
      if (localT >= clickWord) showToast('↓ Skripsi_Winda_Bab1-5.docx terunduh (A4)', clamp((localT - clickWord)/0.25, 0, 1));
      else showToast('', 0);
    }} else {{
      const zOut = localT > clickPdf + 1.1 ? easeInOut((localT - (clickPdf + 1.1)) / 0.9) : 0;
      setCameraZoom(lerp(1.50, 1.04, zOut), pPdf[0] + 0.06, pPdf[1]);
      const gp = easeInOut((localT - (clickPdf - 0.55)) / 0.55);
      setCursor(lerp(pWord[0], pPdf[0], gp), pPdf[1], 1 - zOut * 0.5, localT - clickPdf);
      if (localT >= clickPdf) showToast('✓ Word (.docx) & PDF (.pdf) Siap Cetak!', clamp((localT - clickPdf)/0.2, 0, 1));
      else showToast('↓ Skripsi_Winda_Bab1-5.docx terunduh (A4)', 1);
    }}
  }}

  else if (sc.id === 'simulasi_sidang') {{
    const fullJawab = "Kami memilih Multinomial Naive Bayes + TF-IDF karena efisien pada 5.000 data teks tanpa GPU berat. Kamus normalisasi slang menaikkan akurasi dari 82,1% menjadi 89,4% dengan 10-Fold Cross Validation.";
    const pEval = pt('btnEvalSidang', [0.80, 0.56]);
    const clickEval = be(1) - 0.14;

    // Beat 0: clean question + kisi-kisi (NO typing yet!) -> Beat 1: typing runs EXACTLY bs(1) -> clickEval - 0.9s!
    const typeP = clamp((localT - bs(1)) / Math.max(1.2, (clickEval - 0.9) - bs(1)), 0, 1);
    document.getElementById('typedJawab').textContent = fullJawab.slice(0, Math.round(typeP * fullJawab.length));
    document.getElementById('jawabCaret').style.opacity = (localT >= bs(1) && typeP < 1 && Math.floor(t*3)%2===0) ? '1' : '0';

    // Beat 2: Score card pops up RIGHT at bs(2)!
    const scCard = document.getElementById('scoreCard');
    if (localT >= bs(2)) {{
      const ep = easeOut((localT - bs(2)) / 0.65);
      scCard.style.opacity = String(ep.toFixed(3));
      scCard.style.transform = `translate3d(0, ${{( (1 - ep) * 22 ).toFixed(1)}}px, 0)`;
      document.getElementById('scoreNum').textContent = String(Math.round(ep * 92));
      showToast('✓ Evaluasi AI selesai — Skor 92/100!', clamp((localT - bs(2))/0.25, 0, 1));
    }} else {{ scCard.style.opacity = '0'; showToast('', 0); }}

    if (localT < bs(1)) {{
      const zp = easeInOut(localT / 0.8);
      setCameraZoom(lerp(1.0, 1.18, zp), 0.58, 0.34);
      setCursor(0.55, 0.35, 0.0, 99);
    }} else if (localT < bs(2)) {{
      const zp = easeInOut((localT - bs(1)) / 0.8);
      setCameraZoom(lerp(1.18, 1.26, zp), pEval[0] - 0.16, pEval[1] - 0.06);
      const gp = easeInOut((localT - (clickEval - 0.85)) / 0.85);
      setCursor(lerp(0.50, pEval[0], gp), lerp(0.45, pEval[1], gp), 1, localT - clickEval);
    }} else {{
      const zp = easeInOut((localT - bs(2)) / 0.7);
      setCameraZoom(lerp(1.26, 1.16, zp), 0.58, 0.66);
      setCursor(pEval[0], pEval[1], 0.25, 99);
    }}
  }}

  else if (sc.id === 'ppt_sidang') {{
    const pTh0 = pt('th0', [0.36, 0.24]);
    const pGen = pt('btnGenPpt', [0.82, 0.31]);
    const pUnduh = pt('btnUnduhPpt', [0.84, 0.77]);
    const clickTheme = bs(0) + Math.max(1.8, (be(0) - bs(0)) * 0.52);
    const clickGen = be(0) - 0.14;
    const clickUnduh = bs(2) + 0.85;

    document.getElementById('th0').className = localT >= clickTheme ? 'theme-card selected' : 'theme-card';
    const wrap = document.getElementById('pptPreviewWrap');
    wrap.style.opacity = String(easeOut((localT - bs(1)) / 0.45).toFixed(3));

    // Beat 1: Cycle live PPT slides RIGHT synced to "Judul, Latar Belakang, sampai Hasil Penelitian"!
    const s1 = document.getElementById('pptSlide1'), s2 = document.getElementById('pptSlide2');
    const b1Dur = Math.max(1.5, be(1) - bs(1));
    const sp = (localT - bs(1)) / b1Dur;
    s1.style.opacity = String(clamp((sp - 0.36) / 0.12, 0, 1).toFixed(3));
    s2.style.opacity = String(clamp((sp - 0.68) / 0.12, 0, 1).toFixed(3));

    if (localT >= clickUnduh) showToast('↓ PPT_Sidang_Winda.pptx siap presentasi!', clamp((localT - clickUnduh)/0.25, 0, 1));
    else showToast('', 0);

    if (localT < bs(1)) {{
      const zp = easeInOut((localT - 0.6) / 0.8);
      setCameraZoom(lerp(1.0, 1.26, zp), 0.58, pGen[1] - 0.03);
      if (localT < clickTheme + 0.45) {{
        const gp = easeInOut((localT - (clickTheme - 0.7)) / 0.7);
        setCursor(lerp(0.65, pTh0[0], gp), lerp(0.45, pTh0[1], gp), clamp(localT/0.4,0,1), localT - clickTheme);
      }} else {{
        const gp = easeInOut((localT - (clickGen - 0.75)) / 0.75);
        setCursor(lerp(pTh0[0], pGen[0], gp), lerp(pTh0[1], pGen[1], gp), 1, localT - clickGen);
      }}
    }} else if (localT < bs(2)) {{
      const zp = easeInOut((localT - bs(1)) / 0.7);
      setCameraZoom(lerp(1.26, 1.14, zp), 0.58, 0.58);
      setCursor(pGen[0], pGen[1], 0.20, 99);
    }} else {{
      const zp = easeInOut((localT - bs(2)) / 0.6);
      setCameraZoom(lerp(1.14, 1.30, zp), pUnduh[0] - 0.14, pUnduh[1]);
      const gp = easeInOut((localT - (clickUnduh - 0.70)) / 0.70);
      setCursor(lerp(0.60, pUnduh[0], gp), lerp(0.60, pUnduh[1], gp), 1, localT - clickUnduh);
    }}
  }}

  // Karaoke caption
  let activeBeat = null;
  for (let i = 0; i < sc.beats.length; i++) {{
    const b = sc.beats[i];
    if (t >= b.start - 0.04 && t <= b.end + 0.12) {{ activeBeat = b; break; }}
  }}
  if (!activeBeat || t < 0.75) {{ captionBox.style.display = 'none'; }}
  else {{
    captionBox.style.display = 'inline-flex';
    captionBox.textContent = '';
    for (let wi = 0; wi < activeBeat.words.length; wi++) {{
      const w = activeBeat.words[wi];
      const sp = document.createElement('span');
      let cls = 'k-word';
      if (t >= w.start - 0.02 && t <= w.end + 0.04) cls += ' active';
      else if (t > w.end + 0.04) cls += ' spoken';
      sp.className = cls; sp.textContent = w.text; captionBox.appendChild(sp);
    }}
  }}
}};
</script>
</body>
</html>
"""
    with open(out_html, "w", encoding="utf-8") as f:
        f.write(html)


def render_master(voice="male", bgm="bgm_upbeat.wav", out_name="TUTORIAL-INTERAKTIF-LENGKAP-SkripsiLab-AI-V2.mp4", reuse_vo=False):
    work_dir = os.path.join(WORK_BASE, voice)
    os.makedirs(work_dir, exist_ok=True)
    el_cfg = engine.get_elevenlabs_config()

    voice_clips = []
    sfx_events = []
    timeline_scenes = []

    cursor_t = 0.85
    sfx_events.append({"file": "sfx_whoosh.wav", "time": 0.56, "volume": 0.40})

    for s_idx, sc in enumerate(SCENES_CONFIG):
        sc_start = cursor_t
        if s_idx > 0:
            sfx_events.append({"file": "sfx_whip_whoosh.wav", "time": max(0.0, sc_start - 0.14), "volume": 0.34})

        beats_out = []
        for b_idx, (say_text, cap_text) in enumerate(sc["beats"]):
            wav_path = os.path.join(work_dir, f"{sc['id']}_b{b_idx}.wav")
            dur = engine.synthesize_tts_segment(
                say_text, wav_path, el_cfg=el_cfg, voice_gender=voice, use_elevenlabs=True, force_refresh=not reuse_vo
            )
            b_start = cursor_t + 0.12
            b_end = b_start + dur
            voice_clips.append({"wav": wav_path, "start": b_start, "end": b_end})
            beats_out.append({
                "start": round(b_start, 3), "end": round(b_end, 3),
                "caption": cap_text, "words": engine.build_word_timings(cap_text, b_start, dur),
            })
            cursor_t = b_end + 0.18

        sc_end = cursor_t + 0.32
        cursor_t = sc_end

        # ATOMIC BEAT-LOCKED SFX
        bs = lambda i: beats_out[i]["start"]
        be = lambda i: beats_out[i]["end"]

        if sc["id"] == "cari_judul":
            sfx_events.append({"file": "sfx_keyboard_type.wav", "time": bs(1), "volume": 0.30})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(1) - 0.14, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2), "volume": 0.34})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(3) - 0.32, "volume": 0.48})
        elif sc["id"] == "buat_proyek":
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(1) + 0.55, "volume": 0.32})
            sfx_events.append({"file": "sfx_keyboard_type.wav", "time": bs(1) + 0.85, "volume": 0.30})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": bs(2) + 1.15, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2) + 1.35, "volume": 0.34})
        elif sc["id"] == "workspace_generate":
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(0) - 0.14, "volume": 0.50})
            sfx_events.append({"file": "sfx_scan_tech.wav", "time": bs(1), "volume": 0.28})
            b1_dur = be(1) - bs(1)
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(1) + b1_dur * 0.35, "volume": 0.26})
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(1) + b1_dur * 0.70, "volume": 0.26})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2), "volume": 0.38})
        elif sc["id"] == "export_word_pdf":
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(0) - 0.22, "volume": 0.48})
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": be(0) - 0.05, "volume": 0.30})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": bs(1) + 0.95, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(1) + 1.15, "volume": 0.34})
        elif sc["id"] == "simulasi_sidang":
            sfx_events.append({"file": "sfx_keyboard_type.wav", "time": bs(1), "volume": 0.30})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(1) - 0.14, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(2), "volume": 0.38})
        elif sc["id"] == "ppt_sidang":
            sfx_events.append({"file": "sfx_soft_pop.wav", "time": bs(0) + max(1.8, (be(0)-bs(0))*0.52), "volume": 0.32})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": be(0) - 0.14, "volume": 0.48})
            sfx_events.append({"file": "sfx_chime_sparkle.wav", "time": bs(1), "volume": 0.34})
            b1_dur = be(1) - bs(1)
            sfx_events.append({"file": "sfx_page_turn.wav", "time": bs(1) + b1_dur * 0.38, "volume": 0.34})
            sfx_events.append({"file": "sfx_page_turn.wav", "time": bs(1) + b1_dur * 0.70, "volume": 0.34})
            sfx_events.append({"file": "sfx_metallic_click.wav", "time": bs(2) + 0.85, "volume": 0.48})

        timeline_scenes.append({
            "id": sc["id"], "title": sc["title"], "subtitle": sc["subtitle"], "url": sc["url"],
            "start": round(sc_start, 3), "end": round(sc_end, 3), "beats": beats_out,
        })

    total_duration = round(cursor_t + 0.85, 3)
    sfx_events.append({"file": "sfx_success_fanfare.wav", "time": max(0.5, total_duration - 1.25), "volume": 0.34})

    mixed_m4a = os.path.join(work_dir, "mixed_audio.m4a")
    print(f"=== Mixing {len(voice_clips)} Male ElevenLabs VO + {len(sfx_events)} SFX + {bgm} ({total_duration:.1f}s) ===")
    engine.mix_cinema_audio(voice_clips, sfx_events, total_duration, bgm, mixed_m4a)

    logo_uri = engine.img_to_data_uri(os.path.join(engine.SKRIPSI_ROOT, "public/images/logo.png"))
    html_path = os.path.join(work_dir, "scene_interactive.html")
    generate_interactive_html({"logo_uri": logo_uri, "duration": total_duration, "scenes": timeline_scenes}, html_path)

    out_mp4 = os.path.join(OUT_DIR, out_name)
    os.makedirs(OUT_DIR, exist_ok=True)
    print(f"=== Rendering 1080x1920 30fps MP4 -> {out_mp4} ===")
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
    p.add_argument("--voice", default="male", choices=["female", "male"])
    p.add_argument("--bgm", default="bgm_upbeat.wav")
    p.add_argument("--out", default="TUTORIAL-INTERAKTIF-LENGKAP-SkripsiLab-AI-V2.mp4")
    p.add_argument("--reuse-vo", action="store_true")
    args = p.parse_args()
    render_master(voice=args.voice, bgm=args.bgm, out_name=args.out, reuse_vo=args.reuse_vo)
