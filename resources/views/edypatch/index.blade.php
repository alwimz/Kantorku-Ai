<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#090d16">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="EDY Patch Hub">
  <title>EDY Patch Auto-Hub</title>
  <style>
    :root {
      color-scheme: dark;
      --bg: #070b14;
      --surface: rgba(15, 23, 42, 0.78);
      --surface-solid: #0f172a;
      --surface-2: rgba(30, 41, 59, 0.65);
      --border: rgba(148, 163, 184, 0.16);
      --border-strong: rgba(148, 163, 184, 0.28);
      --text: #f1f5f9;
      --muted: #94a3b8;
      --coral: #f05a46;
      --coral-2: #e11d48;
      --blue: #3b82f6;
      --blue-2: #2563eb;
      --green: #22c55e;
      --green-2: #16a34a;
      --amber: #f59e0b;
    }
    * { box-sizing: border-box; }
    html { -webkit-tap-highlight-color: transparent; }
    body {
      margin: 0;
      min-height: 100vh;
      font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Segoe UI", Roboto, sans-serif;
      color: var(--text);
      line-height: 1.5;
      background:
        radial-gradient(900px 500px at 8% -10%, rgba(240, 90, 70, 0.16), transparent 60%),
        radial-gradient(850px 500px at 95% -5%, rgba(59, 130, 246, 0.18), transparent 60%),
        radial-gradient(600px 400px at 50% 105%, rgba(34, 197, 94, 0.08), transparent 60%),
        var(--bg);
      background-attachment: fixed;
    }
    .wrap {
      max-width: 1140px;
      margin: 0 auto;
      padding: 20px 16px 64px;
    }
    /* Hero Header */
    .hero {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 16px;
      padding: 18px 20px;
      margin-bottom: 18px;
      border-radius: 18px;
      background: linear-gradient(135deg, rgba(15, 23, 42, 0.92), rgba(23, 33, 56, 0.85));
      border: 1px solid var(--border);
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
      min-width: 0;
    }
    .brand-mark {
      width: 46px;
      height: 46px;
      border-radius: 13px;
      background: linear-gradient(135deg, var(--coral), var(--coral-2));
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      box-shadow: 0 8px 22px rgba(240, 90, 70, 0.38);
      font-weight: 900;
      font-size: 17px;
      letter-spacing: -0.5px;
      color: #fff;
    }
    .brand-text h1 {
      margin: 0;
      font-size: 20px;
      font-weight: 800;
      letter-spacing: -0.35px;
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }
    .live-dot {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 11px;
      font-weight: 700;
      color: #86efac;
      background: rgba(34, 197, 94, 0.14);
      border: 1px solid rgba(34, 197, 94, 0.3);
      padding: 3px 9px;
      border-radius: 999px;
      letter-spacing: 0.2px;
    }
    .live-dot::before {
      content: "";
      width: 7px;
      height: 7px;
      border-radius: 999px;
      background: #4ade80;
      box-shadow: 0 0 8px #4ade80;
    }
    .brand-text .sub {
      color: var(--muted);
      font-size: 12.5px;
      margin-top: 2px;
    }
    .quick-links {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }
    .pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 13px;
      border-radius: 10px;
      border: 1px solid var(--border);
      background: rgba(30, 41, 59, 0.55);
      color: #e2e8f0;
      text-decoration: none;
      font-size: 12.5px;
      font-weight: 600;
      transition: all 0.16s ease;
    }
    .pill:hover {
      background: rgba(51, 65, 85, 0.85);
      border-color: var(--border-strong);
      transform: translateY(-1px);
    }
    .pill svg { width: 14px; height: 14px; opacity: 0.85; flex-shrink: 0; }

    /* Alerts */
    .alert {
      border-radius: 14px;
      padding: 14px 16px;
      margin-bottom: 18px;
      border: 1px solid var(--border);
      background: var(--surface);
      backdrop-filter: blur(10px);
    }
    .alert.ok { border-color: rgba(34, 197, 94, 0.45); background: rgba(5, 46, 22, 0.8); }
    .alert.err { border-color: rgba(239, 68, 68, 0.5); background: rgba(69, 10, 10, 0.82); }
    .alert.info { border-color: rgba(59, 130, 246, 0.45); background: rgba(12, 29, 61, 0.82); }
    .alert strong { display: block; font-size: 13.5px; margin-bottom: 8px; color: #fff; }
    pre {
      margin: 0;
      background: rgba(2, 6, 23, 0.65);
      border: 1px solid rgba(148, 163, 184, 0.14);
      border-radius: 10px;
      padding: 12px;
      font-size: 11.8px;
      line-height: 1.5;
      overflow-x: auto;
      max-height: 280px;
      white-space: pre-wrap;
      word-break: break-word;
      color: #cbd5e1;
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    }

    /* Stat Cards */
    .stats {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
      margin-bottom: 18px;
    }
    .stat {
      position: relative;
      overflow: hidden;
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 15px;
      padding: 15px 16px;
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      transition: transform 0.16s ease, border-color 0.16s ease;
    }
    .stat:hover { transform: translateY(-2px); border-color: var(--border-strong); }
    .stat-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .stat .lbl {
      font-size: 11px;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.55px;
      font-weight: 700;
    }
    .stat-ico {
      width: 30px; height: 30px; border-radius: 9px;
      display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .stat-ico svg { width: 16px; height: 16px; }
    .ico-blue { background: rgba(59, 130, 246, 0.16); color: #60a5fa; }
    .ico-coral { background: rgba(240, 90, 70, 0.16); color: #fb923c; }
    .ico-green { background: rgba(34, 197, 94, 0.16); color: #4ade80; }
    .ico-amber { background: rgba(245, 158, 11, 0.16); color: #fbbf24; }
    .stat .val {
      font-size: 28px;
      font-weight: 800;
      letter-spacing: -0.6px;
      margin-top: 6px;
      color: #fff;
      line-height: 1.1;
    }
    .stat .val.val-sm { font-size: 18px; padding-top: 6px; letter-spacing: -0.2px; }
    .stat .hint { font-size: 11.8px; color: var(--muted); margin-top: 4px; }

    /* Action Cards */
    .actions {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
      margin-bottom: 18px;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 18px 20px;
      margin-bottom: 16px;
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.22);
    }
    .card-action { margin-bottom: 0; display: flex; flex-direction: column; }
    .card-head {
      display: flex; align-items: center; gap: 11px; margin-bottom: 8px;
    }
    .card-step {
      width: 28px; height: 28px; border-radius: 9px;
      display: inline-flex; align-items: center; justify-content: center;
      font-weight: 800; font-size: 13px; color: #fff; flex-shrink: 0;
    }
    .step-blue { background: linear-gradient(135deg, #3b82f6, #1d4ed8); box-shadow: 0 4px 14px rgba(59, 130, 246, 0.35); }
    .step-green { background: linear-gradient(135deg, #22c55e, #15803d); box-shadow: 0 4px 14px rgba(34, 197, 94, 0.32); }
    .card h2 { margin: 0; font-size: 15.5px; font-weight: 800; letter-spacing: -0.2px; color: #fff; }
    .card p.desc { margin: 0 0 14px; font-size: 12.8px; color: var(--muted); }
    .ctrl-grid {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: 9px;
      align-items: center;
      margin-top: auto;
    }
    .ctrl-stack { display: flex; flex-direction: column; gap: 9px; margin-top: auto; }
    select {
      width: 100%;
      min-width: 0;
      background: rgba(2, 6, 23, 0.55);
      color: var(--text);
      border: 1px solid var(--border-strong);
      border-radius: 10px;
      padding: 11px 12px;
      font-size: 13.5px;
      font-weight: 600;
      outline: none;
      appearance: none;
      -webkit-appearance: none;
      background-image: linear-gradient(45deg, transparent 50%, #94a3b8 50%), linear-gradient(135deg, #94a3b8 50%, transparent 50%);
      background-position: calc(100% - 17px) calc(50% - 2px), calc(100% - 12px) calc(50% - 2px);
      background-size: 5px 5px, 5px 5px;
      background-repeat: no-repeat;
      padding-right: 32px;
    }
    select:focus { border-color: #60a5fa; }
    button.btn {
      border: 0;
      border-radius: 10px;
      padding: 11px 18px;
      font-size: 13.5px;
      font-weight: 700;
      color: #fff;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      white-space: nowrap;
      transition: transform 0.14s ease, box-shadow 0.18s ease, opacity 0.15s ease;
    }
    button.btn svg { width: 15px; height: 15px; flex-shrink: 0; }
    button.btn:hover { transform: translateY(-1px); }
    button.btn:active { transform: translateY(0); }
    button.btn:disabled { opacity: 0.65; cursor: wait; transform: none; }
    .btn-blue {
      background: linear-gradient(135deg, #3b82f6, #1d4ed8);
      box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    }
    .btn-blue:hover { box-shadow: 0 8px 22px rgba(37, 99, 235, 0.48); }
    .btn-green {
      background: linear-gradient(135deg, #22c55e, #15803d);
      box-shadow: 0 6px 18px rgba(22, 163, 74, 0.32);
    }
    .btn-green:hover { box-shadow: 0 8px 22px rgba(22, 163, 74, 0.46); }
    .btn-ghost {
      width: 100%;
      background: rgba(30, 41, 59, 0.6);
      border: 1px solid var(--border-strong);
      color: #e2e8f0;
      padding: 9px 14px;
      font-size: 12.8px;
    }
    .btn-ghost:hover { background: rgba(51, 65, 85, 0.85); }
    .note {
      font-size: 11.8px;
      color: var(--muted);
      margin-top: 10px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    /* Tables */
    .table-head {
      display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between;
      gap: 8px; margin-bottom: 12px;
    }
    .table-head span { font-size: 12px; color: var(--muted); }
    .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td {
      text-align: left;
      padding: 11px 10px;
      border-bottom: 1px solid var(--border);
      vertical-align: middle;
    }
    th {
      font-size: 10.8px;
      text-transform: uppercase;
      letter-spacing: 0.55px;
      color: var(--muted);
      font-weight: 700;
    }
    tbody tr { transition: background 0.14s ease; }
    tbody tr:hover { background: rgba(30, 41, 59, 0.35); }
    tbody tr:last-child td { border-bottom: 0; }
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      white-space: nowrap;
    }
    .b-ok { background: rgba(34, 197, 94, 0.15); color: #86efac; border: 1px solid rgba(34, 197, 94, 0.32); }
    .b-wait { background: rgba(245, 158, 11, 0.15); color: #fcd34d; border: 1px solid rgba(245, 158, 11, 0.32); }
    .b-xml { background: rgba(59, 130, 246, 0.16); color: #93c5fd; border: 1px solid rgba(59, 130, 246, 0.3); }
    .b-html { background: rgba(168, 85, 247, 0.16); color: #d8b4fe; border: 1px solid rgba(168, 85, 247, 0.3); }
    .thumb {
      width: 72px; height: 44px; object-fit: cover; border-radius: 8px;
      border: 1px solid var(--border); background: #1e293b; display: block;
    }
    .dl-link {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 7px 13px; border-radius: 8px;
      background: linear-gradient(135deg, #3b82f6, #1d4ed8);
      color: #fff; text-decoration: none; font-size: 12px; font-weight: 700;
      white-space: nowrap;
      transition: transform 0.14s ease, box-shadow 0.16s ease;
    }
    .dl-link:hover { transform: translateY(-1px); box-shadow: 0 6px 14px rgba(37, 99, 235, 0.35); }
    a.post-link { color: #e2e8f0; text-decoration: none; font-weight: 600; transition: color 0.14s; }
    a.post-link:hover { color: #60a5fa; }
    code.fname {
      font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
      font-size: 12px;
      color: #cbd5e1;
      background: rgba(2, 6, 23, 0.45);
      padding: 3px 7px;
      border-radius: 6px;
      border: 1px solid rgba(148, 163, 184, 0.12);
    }

    /* Responsive Mobile */
    @media (max-width: 900px) {
      .stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .actions { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
      .wrap { padding: 14px 12px 48px; }
      .hero { padding: 15px; border-radius: 15px; }
      .brand-mark { width: 40px; height: 40px; font-size: 15px; border-radius: 11px; }
      .brand-text h1 { font-size: 17px; }
      .quick-links { width: 100%; }
      .pill { flex: 1 1 auto; justify-content: center; padding: 8px 10px; font-size: 12px; }
      .stat { padding: 12px 13px; }
      .stat .val { font-size: 23px; }
      .ctrl-grid { grid-template-columns: 1fr; }
      button.btn { width: 100%; }
      .card { padding: 15px; border-radius: 14px; }
      .hide-sm { display: none; }
      .thumb { width: 58px; height: 36px; }
    }
  </style>
</head>
<body>
<div class="wrap">
  <header class="hero">
    <div class="brand">
      <div class="brand-mark">EP</div>
      <div class="brand-text">
        <h1>
          EDY Patch Auto-Hub
          <span class="live-dot">Aktif 24/7</span>
        </h1>
        <div class="sub">Kontrol 1-Klik: Scrape Mod PES / eFootball &amp; Auto-Post ke Halaman FB <strong>PES Patch All Update</strong></div>
      </div>
    </div>
    <nav class="quick-links" aria-label="Tautan Cepat">
      <a class="pill" href="https://edypatch123.blogspot.com" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15 15 0 0 1 0 20M12 2a15 15 0 0 0 0 20"/></svg>
        Blog Live
      </a>
      <a class="pill" href="https://www.blogger.com/blog/posts/6942839639403541383" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
        Postingan
      </a>
      <a class="pill" href="https://www.blogger.com/blog/settings/6942839639403541383" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        Impor XML
      </a>
      <a class="pill" href="https://www.facebook.com/Pespatchallupdate/" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/></svg>
        Halaman FB
      </a>
    </nav>
  </header>

  @if (session('action_title'))
    <div class="alert {{ session('action_status', 'info') }}">
      <strong>{{ session('action_title') }}</strong>
      <pre>{{ session('action_output') }}</pre>
    </div>
  @endif

  <section class="stats">
    <div class="stat">
      <div class="stat-top">
        <div class="lbl">File Stok Harian</div>
        <div class="stat-ico ico-blue">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
        </div>
      </div>
      <div class="val">{{ count($files) }}</div>
      <div class="hint">100% Direct Link XML</div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="lbl">Total URL Ter-Scrape</div>
        <div class="stat-ico ico-coral">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        </div>
      </div>
      <div class="val">{{ $seenCount }}</div>
      <div class="hint">Anti-duplikat (19 feed / 7 situs)</div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="lbl">Terjadwal / Terposting FB</div>
        <div class="stat-ico ico-green">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
        </div>
      </div>
      <div class="val">{{ $postedCount }}</div>
      <div class="hint">Khusus PES Patch All Update</div>
    </div>
    <div class="stat">
      <div class="stat-top">
        <div class="lbl">Jadwal Otomatis</div>
        <div class="stat-ico ico-amber">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
      </div>
      <div class="val val-sm">07:00 &amp; /5m</div>
      <div class="hint">Scrape WITA + auto-FB tiap 5 mnt</div>
    </div>
  </section>

  <section class="actions">
    <div class="card card-action">
      <div class="card-head">
        <span class="card-step step-blue">1</span>
        <h2>Scrape Konten Baru (100% Direct)</h2>
      </div>
      <p class="desc">Ambil mod terbaru yang belum pernah diambil dari PES-Files, Tauvic99, SmokePatch, PESfooty, PES Modding, Ultigamerz, &amp; Kazemario — lengkap dengan semua foto detail, link Part/Versi direct, &amp; Credits modder.</p>
      <div class="ctrl-stack">
        <form method="POST" action="{{ route('edypatch.scrape') }}" onsubmit="lockBtn(this, 'Mengambil konten baru...')">
          @csrf
          <div class="ctrl-grid">
            <select name="batch_size" aria-label="Jumlah artikel">
              <option value="10">10 artikel baru</option>
              <option value="20" selected>20 artikel baru (Rekomendasi)</option>
              <option value="30">30 artikel baru</option>
            </select>
            <button type="submit" class="btn btn-blue">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
              Scrape Sekarang
            </button>
          </div>
        </form>
      </div>
      <div class="note">Output XML langsung tersimpan ke Desktop &amp; siap di-download dari HP/PC (±30 detik).</div>
    </div>

    <div class="card card-action">
      <div class="card-head">
        <span class="card-step step-green">2</span>
        <h2>Auto-Post ke Facebook Page</h2>
      </div>
      <p class="desc">Kirim artikel terbaru dari <code>edypatch123.blogspot.com</code> langsung ke Halaman <strong>PES Patch All Update</strong> via Repliz API. Akun pribadi &amp; akun lain tetap aman tidak tersentuh.</p>
      <div class="ctrl-stack">
        <form method="POST" action="{{ route('edypatch.fb-post') }}" onsubmit="lockBtn(this, 'Menjadwalkan ke FB...')">
          @csrf
          <div class="ctrl-grid">
            <select name="max" aria-label="Jumlah post Facebook">
              <option value="1">1 artikel terbaru</option>
              <option value="5">5 artikel</option>
              <option value="10">10 artikel</option>
              <option value="20" selected>Semua / maks 20 artikel</option>
              <option value="30">Semua / maks 30 artikel</option>
            </select>
            <button type="submit" class="btn btn-green">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
              Posting FB Sekarang
            </button>
          </div>
        </form>
        <form method="POST" action="{{ route('edypatch.fb-preview') }}" onsubmit="lockBtn(this, 'Memuat preview...')">
          @csrf
          <button type="submit" class="btn btn-ghost">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
            Preview Post Berikutnya (Dry-Run)
          </button>
        </form>
      </div>
      <div class="note">Otomatis menjadwalkan semua artikel baru (jeda <strong>10 menit</strong> antar-post) agar aman dari anti-spam Facebook.</div>
    </div>
  </section>

  <section class="card">
    <div class="table-head">
      <h2>10 Artikel Terbaru di Blog</h2>
      <span>Status auto-post ke Halaman PES Patch All Update</span>
    </div>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>Gambar</th>
            <th>Judul Artikel</th>
            <th class="hide-sm">Tanggal</th>
            <th>Status FB</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($livePosts as $p)
            <tr>
              <td>
                @if ($p['image'] !== '')
                  <img src="{{ $p['image'] }}" alt="" class="thumb" loading="lazy" referrerpolicy="no-referrer">
                @else
                  <div class="thumb" style="display:flex;align-items:center;justify-content:center;font-size:10px;color:#64748b;">No Img</div>
                @endif
              </td>
              <td><a href="{{ $p['url'] }}" target="_blank" rel="noopener" class="post-link">{{ $p['title'] }}</a></td>
              <td class="hide-sm" style="white-space:nowrap;color:var(--muted);">{{ $p['published'] }}</td>
              <td>
                @if ($p['posted'])
                  <span class="badge b-ok">✓ Terjadwal FB</span>
                @else
                  <span class="badge b-wait">• Menunggu</span>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4" style="color:var(--muted);">Gagal memuat feed Blogger sementara — coba refresh halaman.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <div class="table-head">
      <h2>Daftar File XML &amp; Copy-Paste Harian</h2>
      <span>Upload 1 file (20 post) per hari di Blogger → Setelan → Impor konten</span>
    </div>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>Nama File</th>
            <th class="hide-sm">Tipe</th>
            <th>Isi</th>
            <th class="hide-sm">Ukuran</th>
            <th class="hide-sm">Update</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($files as $f)
            <tr>
              <td><code class="fname">{{ $f['name'] }}</code></td>
              <td class="hide-sm"><span class="badge {{ $f['ext'] === 'XML' ? 'b-xml' : 'b-html' }}">{{ $f['ext'] }}</span></td>
              <td style="white-space:nowrap;"><strong>{{ $f['entries'] }}</strong> post</td>
              <td class="hide-sm" style="white-space:nowrap;color:var(--muted);">{{ $f['size_kb'] }} KB</td>
              <td class="hide-sm" style="white-space:nowrap;color:var(--muted);">{{ $f['mtime'] }}</td>
              <td><a class="dl-link" href="{{ route('edypatch.download', ['filename' => $f['name']]) }}">Download</a></td>
            </tr>
          @empty
            <tr><td colspan="6" style="color:var(--muted);">Belum ada file XML — klik tombol "Scrape Sekarang" di atas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <div class="table-head">
      <h2>Riwayat Log Scraper Terbaru</h2>
      <span>storage/logs/edypatch-scrape.log</span>
    </div>
    <pre>{{ $logTail }}</pre>
  </section>
</div>
<script>
function lockBtn(form, label) {
  var btn = form.querySelector('button[type="submit"]');
  if (btn) {
    btn.disabled = true;
    btn.textContent = label;
  }
}
</script>
</body>
</html>
