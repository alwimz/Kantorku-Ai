#!/usr/bin/env node
/**
 * Kantor AI In-House Studio Demo Engine (v2) — ZERO external GitHub repo dependency.
 * Uses Playwright directly on running Web / Web Admin + Mobile Web (with `.kantor-api-base-url`
 * rewritten locally) to capture crisp live keyframes + exact DOM/Semantics bounding boxes,
 * then drives `render_kantor_demo.py` for Audio-First, Zero-Gap, True-60fps 9:16 rendering.
 */
import fs from 'node:fs';
import path from 'node:path';
import net from 'node:net';
import http from 'node:http';
import { createRequire } from 'node:module';
import { spawn, execFileSync } from 'node:child_process';

const KANTOR_ROOT = path.resolve(import.meta.dirname, '..', '..', '..');
const TOOLS_DIR = path.join(KANTOR_ROOT, 'storage', 'kantor-ai', 'tools');
const PYTHON_VENV = path.join(TOOLS_DIR, 'venv', 'bin', 'python');
const RENDERER_SCRIPT = path.join(TOOLS_DIR, 'render_kantor_demo.py');
const requireFromTools = createRequire(path.join(TOOLS_DIR, 'video-demo', 'package.json'));
const { chromium } = requireFromTools('playwright');

function parseArgs(argv) {
  const out = {};
  for (let i = 2; i < argv.length; i += 1) {
    if (argv[i].startsWith('--') && i + 1 < argv.length) {
      out[argv[i].slice(2)] = argv[i + 1];
      i += 1;
    }
  }
  return out;
}

function getFreePort(start = 18940) {
  return new Promise((resolve) => {
    const srv = net.createServer();
    srv.listen(start, '127.0.0.1', () => {
      const port = srv.address().port;
      srv.close(() => resolve(port));
    });
    srv.on('error', () => resolve(getFreePort(start + 1)));
  });
}

async function waitForHttp(url, timeoutMs = 18000) {
  const deadline = Date.now() + timeoutMs;
  let lastError = '';
  while (Date.now() < deadline) {
    try {
      const res = await fetch(url, { redirect: 'manual' });
      if (res.status < 500) return { ok: true, error: '' };
      lastError = `HTTP ${res.status}`;
    } catch (err) {
      lastError = err?.cause?.code || err?.message || 'fetch failed';
    }
    await new Promise((r) => setTimeout(r, 250));
  }
  return { ok: false, error: lastError };
}

function findFlutterWebDir(workspace) {
  for (const dir of [
    path.join(workspace, 'mobile-app', 'build', 'web'),
    path.join(workspace, 'build', 'web'),
  ]) {
    if (fs.existsSync(path.join(dir, 'index.html'))) return dir;
  }
  return null;
}

function findLaravelBackendDir(workspace) {
  for (const dir of [
    workspace,
    path.join(workspace, 'backend'),
    path.join(workspace, 'backend-api'),
    path.join(workspace, 'web'),
  ]) {
    if (fs.existsSync(path.join(dir, 'artisan'))) return dir;
  }
  return null;
}

function detectDesktopWebServer(workspace, port) {
  const phpBin = fs.existsSync('/opt/homebrew/bin/php') ? '/opt/homebrew/bin/php' : 'php';
  const laravelDir = findLaravelBackendDir(workspace);
  if (laravelDir) {
    return { cmd: phpBin, args: ['artisan', 'serve', '--no-reload', '--host=127.0.0.1', `--port=${port}`], cwd: laravelDir };
  }
  for (const dir of [
    path.join(workspace, 'dist'),
    path.join(workspace, 'public'),
    path.join(workspace, 'build'),
    path.join(workspace, 'build', 'web'),
    path.join(workspace, 'mobile-app', 'build', 'web'),
  ]) {
    if (fs.existsSync(path.join(dir, 'index.html'))) {
      return { cmd: phpBin, args: ['-S', `127.0.0.1:${port}`, '-t', dir], cwd: dir };
    }
  }
  if (fs.existsSync(path.join(workspace, 'package.json'))) {
    try {
      const pkg = JSON.parse(fs.readFileSync(path.join(workspace, 'package.json'), 'utf8'));
      if (pkg?.scripts?.preview) {
        return { cmd: 'npm', args: ['run', 'preview', '--', '--host', '127.0.0.1', '--port', String(port)], cwd: workspace };
      }
      if (pkg?.scripts?.dev) {
        return { cmd: 'npm', args: ['run', 'dev', '--', '--host', '127.0.0.1', '--port', String(port)], cwd: workspace };
      }
    } catch { }
  }
  return null;
}

function discoverCredCandidates(workspace) {
  const creds = [];
  for (const dir of [
    path.join(workspace, 'database', 'seeders'),
    path.join(workspace, 'backend', 'database', 'seeders'),
    path.join(workspace, 'backend-api', 'database', 'seeders'),
  ]) {
    if (!fs.existsSync(dir)) continue;
    try {
      const txt = fs.readdirSync(dir)
        .filter((f) => f.endsWith('.php'))
        .map((f) => fs.readFileSync(path.join(dir, f), 'utf8'))
        .join('\n');
      const emails = [...new Set([...txt.matchAll(/['"]([a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})['"]/g)].map((m) => m[1]))];
      const passMatch = [...txt.matchAll(/(?:Hash::make|bcrypt)\(\s*['"]([^'"]+)['"]\s*\)/g)].map((m) => m[1]);
      const passwords = [...new Set([...passMatch, 'Password123!', 'password'])];
      for (const email of emails.slice(0, 8)) {
        for (const password of passwords.slice(0, 3)) {
          creds.push({ email, password });
        }
      }
    } catch { }
  }
  if (creds.length === 0) {
    creds.push(
      { email: 'admin@example.com', password: 'password' },
      { email: 'demo@example.com', password: 'password' },
    );
  }
  return creds;
}

function pickCustomerMobileCreds(workspace) {
  const all = discoverCredCandidates(workspace);
  const cust = all.find((c) => !/admin|kurir|courier|driver|mitra/i.test(c.email))
    || all.find((c) => !/admin/i.test(c.email))
    || all[0];
  return cust || { email: 'customer@example.com', password: 'Password123!' };
}

function looksLikeInstruction(text) {
  const t = String(text || '').trim().toLowerCase();
  if (!t) return false;
  return /\b(?:buat|rekam\w*|bikin|tolong|coba|mulai\s+login|saja|aja|jelaskan)\b/.test(t);
}

function sanitizeCopy(projectName, rawHook, rawCta, rawPrompt, mode) {
  const cleanName = String(projectName || '')
    .replace(/^\d{4}-\d{2}-\d{2}[_-]+/, '')
    .split(/[—–]/)[0]
    .replace(/[_-]+/g, ' ')
    .trim();
  const shortName = cleanName.slice(0, 32) || 'Aplikasi Bisnis';
  let promptGoal = String(rawPrompt || '').trim();
  let hook = String(rawHook || '').trim();
  let cta = String(rawCta || '').trim();

  if (looksLikeInstruction(hook)) {
    if (!promptGoal) promptGoal = hook;
    hook = mode === 'mobile'
      ? `Demo Live Aplikasi Mobile ${shortName}!`
      : `Sistem ${shortName} Modern & Siap Pakai Bisnis!`;
  }
  if (!hook) {
    hook = mode === 'mobile'
      ? `Demo Live Aplikasi Mobile ${shortName}`
      : `Sistem ${shortName} Rapi & Siap Pakai Bisnis!`;
  }
  if (!cta || looksLikeInstruction(cta) || cta.toLowerCase() === String(rawHook || '').trim().toLowerCase()) {
    cta = 'Mau dibuatkan sistem seperti ini? DM / WhatsApp!';
  }
  return { shortName, hook, cta, promptGoal };
}

function startFlutterWebServer(flutterDir, mobilePort, localApiBaseUrl = '') {
  let bakedBaseUrl = '';
  const bakedFile = path.join(flutterDir, '.kantor-api-base-url');
  if (fs.existsSync(bakedFile)) {
    bakedBaseUrl = fs.readFileSync(bakedFile, 'utf8').trim().replace(/\/+$/, '');
  }
  const normalizedLocal = String(localApiBaseUrl || '').trim().replace(/\/+$/, '');
  const MIME = {
    '.html': 'text/html; charset=utf-8',
    '.js': 'application/javascript; charset=utf-8',
    '.mjs': 'application/javascript; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.webp': 'image/webp',
    '.svg': 'image/svg+xml',
    '.woff2': 'font/woff2',
    '.woff': 'font/woff',
    '.ttf': 'font/ttf',
    '.wasm': 'application/wasm',
  };

  const server = http.createServer((req, res) => {
    const reqPath = decodeURIComponent((req.url || '/').split('?')[0]);
    const rel = reqPath === '/' ? 'index.html' : reqPath.replace(/^\/+/, '');
    let filePath = path.resolve(flutterDir, rel);
    if (!filePath.startsWith(path.resolve(flutterDir)) || !fs.existsSync(filePath) || fs.statSync(filePath).isDirectory()) {
      filePath = path.join(flutterDir, 'index.html');
    }
    const ext = path.extname(filePath).toLowerCase();
    res.writeHead(200, {
      'Content-Type': MIME[ext] || 'application/octet-stream',
      'Cache-Control': 'no-store',
    });
    if (ext === '.js' && bakedBaseUrl && normalizedLocal && path.basename(filePath) === 'main.dart.js') {
      const content = fs.readFileSync(filePath, 'utf8').split(bakedBaseUrl).join(normalizedLocal);
      res.end(content);
      return;
    }
    fs.createReadStream(filePath).pipe(res);
  });

  return new Promise((resolve, reject) => {
    server.on('error', reject);
    server.listen(mobilePort, '127.0.0.1', () => resolve(server));
  });
}

async function discoverAndCaptureWeb({ baseUrl, workspace, mode, copy, scenesDir, maxScenes = 2, includeOpeningHook = true, includeClosingCta = false }) {
  const isAdminTarget = mode === 'desktop_admin' || mode === 'desktop';
  const stageW = 1920;
  const stageH = 1080;
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ viewport: { width: stageW, height: stageH }, deviceScaleFactor: 1 });
  const page = await context.newPage();
  const captured = [];

  try {
    await page.goto(baseUrl, { waitUntil: 'networkidle', timeout: 22000 }).catch(() => { });
    await page.waitForTimeout(700);

    const rawCreds = discoverCredCandidates(workspace);
    const adminEmailRe = /(?:admin|superadmin|owner|manager)/i;
    const credList = [...rawCreds].sort((a, b) => Number(adminEmailRe.test(b.email)) - Number(adminEmailRe.test(a.email)));
    const onLoginScreen = async () => /\/(?:login|masuk|signin)/i.test(page.url()) || (await page.locator('input[type="password"]').count()) > 0;

    if (isAdminTarget && !(await onLoginScreen()) && !/\/(?:admin|dashboard|panel)\b/i.test(page.url())) {
      const adminTargetUrl = await page.evaluate(() => {
        for (const a of document.querySelectorAll('a[href]')) {
          try {
            const url = new URL(a.href, location.origin);
            if (url.origin !== location.origin) continue;
            const text = (a.innerText || a.getAttribute('title') || '').trim();
            if (/\/(?:admin|dashboard|panel|login|masuk|signin)\b/i.test(url.pathname) || /\b(admin|dashboard|login|masuk)\b/i.test(text)) {
              return url.href;
            }
          } catch { }
        }
        return null;
      });
      if (adminTargetUrl) {
        await page.goto(adminTargetUrl, { waitUntil: 'networkidle', timeout: 15000 }).catch(() => { });
        await page.waitForTimeout(600);
      }
    }

    if (await onLoginScreen()) {
      const loginUrl = /\/(?:login|masuk|signin)/i.test(page.url()) ? page.url() : `${baseUrl}/login`;
      for (const c of credList) {
        try {
          await page.goto(loginUrl, { waitUntil: 'domcontentloaded', timeout: 12000 });
          const emailInput = page.locator('input[type="email"], input[name="email"], input[name="login"]').first();
          const passInput = page.locator('input[type="password"]').first();
          if ((await emailInput.count()) === 0 || (await passInput.count()) === 0) break;
          await emailInput.fill(c.email);
          await passInput.fill(c.password);
          await Promise.all([
            page.waitForLoadState('networkidle', { timeout: 7000 }).catch(() => { }),
            page.locator('button[type="submit"], input[type="submit"]').first().click(),
          ]);
          await page.waitForTimeout(600);
          if (!/\/(?:login|masuk|signin)/i.test(page.url()) && (await page.locator('input[type="password"]').count()) === 0) break;
        } catch { }
      }
    }

    const startUrl = page.url();

    // --- SCENE 1: Web Overview + Scroll to Core Services/Stats ---
    const s1Before = path.join(scenesDir, 'web_s1_before.png');
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.waitForTimeout(350);
    await page.screenshot({ path: s1Before });

    const heroBox = await page.evaluate(() => {
      const cand = document.querySelector('form input, h1, a.btn, button[type="submit"], .card');
      if (cand) {
        const r = cand.getBoundingClientRect();
        if (r.width > 30 && r.height > 20) return { x: r.left, y: r.top, w: r.width, h: r.height };
      }
      return { x: 420, y: 260, w: 400, h: 160 };
    });

    await page.evaluate(() => window.scrollTo({ top: Math.min(480, Math.max(220, document.body.scrollHeight * 0.25)), behavior: 'instant' }));
    await page.waitForTimeout(400);
    const s1After = path.join(scenesDir, 'web_s1_after.png');
    await page.screenshot({ path: s1After });

    const s1Narration = includeOpeningHook
      ? `${copy.hook} Ini halaman utama ${copy.shortName}, lengkap dengan pilihan layanan cepat.`
      : `Ini dashboard utama ${copy.shortName}, tersusun rapi dan responsif untuk pengguna.`;

    captured.push({
      id: 'web_overview',
      kind: 'web',
      badge: isAdminTarget ? 'WEB ADMIN • LIVE DEMO' : 'WEB & ADMIN • LIVE DEMO',
      narration: s1Narration,
      targetBox: { ...heroBox, stageW, stageH },
      zoomFactor: 1.52,
      actionAtRatio: 0.44,
      frames: [s1Before, s1After],
    });

    // Discover real routes & interactive inputs for Scene 2+
    await page.goto(startUrl, { waitUntil: 'networkidle', timeout: 15000 }).catch(() => { });
    await page.waitForTimeout(350);

    const navTargets = await page.evaluate((skipAdmin) => {
      const skipRe = skipAdmin
        ? /logout|keluar|sign-out|login|register|daftar|delete|destroy|export|download|print|\badmin\b/i
        : /logout|keluar|sign-out|login|register|daftar|delete|destroy|export|download|print/i;
      const links = [];
      const seen = new Set();
      for (const a of document.querySelectorAll('nav a[href], aside a[href], header a[href], a[href]')) {
        try {
          const url = new URL(a.href, location.origin);
          if (url.origin !== location.origin || url.pathname === location.pathname || seen.has(url.pathname)) continue;
          const label = (a.innerText || a.getAttribute('title') || '').trim().replace(/\s+/g, ' ');
          if (!label || label.length > 42 || skipRe.test(url.pathname) || skipRe.test(label)) continue;
          seen.add(url.pathname);
          links.push({ url: url.href, path: url.pathname, label });
        } catch { }
      }
      return links;
    }, !isAdminTarget);

    // Pick best route matching prompt or primary menu (regex-escaped safely!)
    const escapeRx = (s) => s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const goalTokens = copy.promptGoal
      ? copy.promptGoal.split(/\s+/).map((w) => w.replace(/[^\p{L}\p{N}_-]/gu, '')).filter((w) => w.length >= 3).slice(0, 6).map(escapeRx)
      : [];
    const goalRe = goalTokens.length > 0 ? new RegExp(goalTokens.join('|'), 'i') : /dashboard|produk|katalog|layanan|transaksi|laporan|order|booking/i;
    const orderedRoutes = [
      ...navTargets.filter((r) => goalRe.test(`${r.label} ${r.path}`)),
      ...navTargets.filter((r) => !goalRe.test(`${r.label} ${r.path}`)),
    ].slice(0, Math.max(1, maxScenes - 1));

    if (orderedRoutes.length === 0) {
      orderedRoutes.push({ url: startUrl, path: '/', label: 'Fitur Utama' });
    }

    for (let i = 0; i < Math.min(maxScenes - 1, orderedRoutes.length); i += 1) {
      const route = orderedRoutes[i];
      await page.goto(route.url, { waitUntil: 'networkidle', timeout: 15000 }).catch(() => { });
      await page.waitForTimeout(450);

      const sBefore = path.join(scenesDir, `web_s${i + 2}_before.png`);
      await page.screenshot({ path: sBefore });

      // Look for an interactive search / tracking input OR quick demo pill OR table/card
      const box = await page.evaluate(() => {
        const input = document.querySelector('main input[type="text"], main input[type="search"], input[name*="resi"], input[placeholder*="resi" i], input[placeholder*="cari" i]');
        if (input) {
          const r = input.getBoundingClientRect();
          if (r.width > 40 && r.height > 20) return { x: r.left, y: r.top, w: r.width, h: r.height, hasInput: true };
        }
        const actionBtn = document.querySelector('main button, main a.btn, table, .card');
        if (actionBtn) {
          const r = actionBtn.getBoundingClientRect();
          if (r.width > 40 && r.height > 20) return { x: r.left, y: r.top, w: Math.min(r.width, 620), h: Math.min(r.height, 240), hasInput: false };
        }
        return { x: 560, y: 320, w: 600, h: 180, hasInput: false };
      });

      const framesList = [sBefore];

      // Check quick demo pill or text input for real interaction
      const inputLoc = page.locator('main input[type="text"], main input[type="search"], input[name*="resi"], input[placeholder*="resi" i], input[placeholder*="cari" i]').first();
      if ((await inputLoc.count()) > 0 && await inputLoc.isVisible().catch(() => false)) {
        const sampleVal = await page.evaluate(() => {
          const demoBtn = [...document.querySelectorAll('button, a')].find((el) => /INV-|ORD-|TRX-|\d{4,}/i.test(el.innerText || ''));
          return demoBtn ? demoBtn.innerText.trim() : 'Demo Pencarian';
        });
        await inputLoc.click().catch(() => { });
        await inputLoc.fill(sampleVal).catch(() => { });
        await page.waitForTimeout(250);
        const sMid = path.join(scenesDir, `web_s${i + 2}_mid.png`);
        await page.screenshot({ path: sMid });
        framesList.push(sMid);

        const submitLoc = page.locator('main button[type="submit"], button:has-text("Lacak"), button:has-text("Cari"), button:has-text("Cek"), button:has-text("Hitung")').first();
        if ((await submitLoc.count()) > 0 && await submitLoc.isVisible().catch(() => false)) {
          await submitLoc.click().catch(() => { });
          await page.waitForTimeout(750);
        }
      } else {
        await page.evaluate(() => window.scrollBy(0, 260));
        await page.waitForTimeout(350);
      }

      const sAfter = path.join(scenesDir, `web_s${i + 2}_after.png`);
      await page.screenshot({ path: sAfter });
      framesList.push(sAfter);

      const isLastWeb = i === Math.min(maxScenes - 1, orderedRoutes.length) - 1;
      const routeTitle = route.label || 'Lacak Resi';
      let nar = /lacak|resi|track/i.test(`${routeTitle} ${route.path}`)
        ? `Tinggal masukkan nomor resi, posisi paket dan riwayat pengiriman langsung tampil real-time.`
        : `Masuk ke menu ${routeTitle}, semua data dan aksi langsung diproses cepat dan akurat.`;
      if (isLastWeb && includeClosingCta) {
        nar = `${nar} ${copy.cta}`;
      }

      captured.push({
        id: `web_step_${i + 2}`,
        kind: 'web',
        badge: isAdminTarget ? 'WEB ADMIN • LIVE DEMO' : 'WEB & ADMIN • LIVE DEMO',
        narration: nar,
        targetBox: { x: box.x, y: box.y, w: box.w, h: box.h, stageW, stageH },
        zoomFactor: 1.62,
        actionAtRatio: 0.36,
        frames: framesList,
      });
    }

    return captured;
  } finally {
    await browser.close();
  }
}

async function captureMobileScenes({ mobileBaseUrl, customerCred, copy, scenesDir, maxScenes = 2, includeOpeningHook = false, includeClosingCta = true }) {
  const stageW = 450;
  const stageH = 920;
  const browser = await chromium.launch({ headless: true });
  const context = await browser.newContext({ viewport: { width: stageW, height: stageH }, deviceScaleFactor: 2 });
  const page = await context.newPage();
  const captured = [];

  const tapSem = async (patternStr) => {
    const pt = await page.evaluate(({ pat, maxW, maxH }) => {
      document.querySelector('flt-semantics-placeholder')?.click();
      const re = new RegExp(pat, 'i');
      const matches = [];
      for (const el of document.querySelectorAll('flt-semantics, flt-semantics-container, button, [role="button"], [role="tab"]')) {
        const r = el.getBoundingClientRect();
        if (r.width < 12 || r.height < 12 || (r.width >= maxW && r.height >= maxH)) continue;
        const role = (el.getAttribute('role') || '').toLowerCase();
        const txt = (el.getAttribute('aria-label') || el.innerText || '').trim().replace(/\s+/g, ' ');
        if (!txt || txt.length > 120 || !re.test(txt)) continue;
        const boost = role === 'button' || role === 'tab' ? 0 : 100000;
        matches.push({ x: r.left + r.width / 2, y: r.top + r.height / 2, r, area: boost + r.width * r.height });
      }
      matches.sort((a, b) => a.area - b.area);
      return matches[0] || null;
    }, { pat: patternStr, maxW: stageW * 0.9, maxH: stageH * 0.65 });

    if (pt) {
      await page.mouse.click(pt.x, pt.y);
      await page.waitForTimeout(850);
      return pt;
    }
    return null;
  };

  try {
    await page.goto(mobileBaseUrl, { waitUntil: 'domcontentloaded', timeout: 25000 }).catch(() => { });
    await page.waitForSelector('canvas', { timeout: 15000 }).catch(() => { });
    await page.waitForTimeout(3200);
    await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
    await page.waitForTimeout(600);

    for (let i = 0; i < 3; i += 1) {
      if (await tapSem('Lewati|Skip|Mulai|Get Started')) break;
      if (!(await tapSem('Lanjutkan|Berikutnya|Next'))) break;
    }
    await page.waitForTimeout(450);
    await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
    await page.waitForTimeout(400);

    const inputs = await page.evaluate(() => [...document.querySelectorAll('input:not([type=hidden]), textarea')]
      .map((el) => el.getBoundingClientRect())
      .filter((r) => r.width > 30 && r.height > 14));
    if (inputs.length >= 2) {
      await page.mouse.click(inputs[0].left + 40, inputs[0].top + 14);
      await page.keyboard.type(customerCred.email);
      await page.waitForTimeout(120);
      await page.mouse.click(inputs[1].left + 40, inputs[1].top + 14);
      await page.keyboard.type(customerCred.password);
      await page.waitForTimeout(120);
      await tapSem('Masuk|Login|Sign In');
      await page.waitForTimeout(2400);
      await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
      await page.waitForTimeout(500);
    }

    // --- MOBILE SCENE 1: Logged-In Beranda + Order Berjalan ---
    const m1Before = path.join(scenesDir, 'mob_s1_before.png');
    await page.screenshot({ path: m1Before });

    const focusBox1 = await page.evaluate(() => {
      document.querySelector('flt-semantics-placeholder')?.click();
      for (const el of document.querySelectorAll('flt-semantics, flt-semantics-container')) {
        const txt = (el.getAttribute('aria-label') || el.innerText || '').trim();
        if (/Order Berjalan|Lacak Live|5 Layanan|Layanan/i.test(txt)) {
          const r = el.getBoundingClientRect();
          if (r.width > 60 && r.height > 20 && r.width < 430) {
            return { x: r.left, y: r.top, w: r.width, h: Math.min(r.height, 160) };
          }
        }
      }
      return { x: 45, y: 320, w: 360, h: 160 };
    });

    await page.mouse.move(stageW * 0.5, stageH * 0.55);
    await page.mouse.wheel(0, 260);
    await page.waitForTimeout(550);
    const m1After = path.join(scenesDir, 'mob_s1_after.png');
    await page.screenshot({ path: m1After });

    const m1Nar = includeOpeningHook
      ? `${copy.hook} Dari beranda mobile, layanan dan order aktif langsung terpantau.`
      : `Di aplikasi mobile, pengguna langsung melihat semua layanan dan status order aktif.`;

    captured.push({
      id: 'mobile_home',
      kind: 'mobile',
      badge: 'MOBILE APP • LIVE DEMO',
      narration: m1Nar,
      targetBox: { ...focusBox1, stageW, stageH },
      zoomFactor: 1.15,
      actionAtRatio: 0.45,
      frames: [m1Before, m1After],
    });

    // --- MOBILE SCENE 2: Tap Buat Order / Pesan Sekarang -> Isi Detail ---
    await page.mouse.wheel(0, -300);
    await page.waitForTimeout(350);
    const tappedOrder = await tapSem('Pesan Sekarang|Buat Order|Order Baru|Pesan|Lacak Live|Pesanan');
    await page.waitForTimeout(700);
    await page.evaluate(() => document.querySelector('flt-semantics-placeholder')?.click());
    await page.waitForTimeout(450);

    const m2Before = path.join(scenesDir, 'mob_s2_before.png');
    await page.screenshot({ path: m2Before });

    const orderInputs = await page.evaluate(() => [...document.querySelectorAll('input:not([type=hidden]), textarea')]
      .map((el) => el.getBoundingClientRect())
      .filter((r) => r.width > 50 && r.height > 16 && r.top > 120 && r.top < 820));

    const m2Frames = [m2Before];
    let focusBox2 = tappedOrder?.r
      ? { x: tappedOrder.r.left, y: 320, w: 320, h: 120 }
      : { x: 40, y: 320, w: 360, h: 120 };

    if (orderInputs.length > 0) {
      const targetIn = orderInputs[0];
      focusBox2 = { x: targetIn.left, y: targetIn.top, w: targetIn.width, h: targetIn.height };
      await page.mouse.click(targetIn.left + 40, targetIn.top + Math.min(20, targetIn.height * 0.5));
      await page.keyboard.type('Contoh Data Utama');
      await page.waitForTimeout(350);
      const m2Mid = path.join(scenesDir, 'mob_s2_mid.png');
      await page.screenshot({ path: m2Mid });
      m2Frames.push(m2Mid);
    }

    await page.mouse.move(stageW * 0.5, stageH * 0.6);
    await page.mouse.wheel(0, 320);
    await page.waitForTimeout(450);
    const m2After = path.join(scenesDir, 'mob_s2_after.png');
    await page.screenshot({ path: m2After });
    m2Frames.push(m2After);

    let m2Nar = 'Alur transaksi dan input data utama di aplikasi mobile berjalan cepat, responsif, dan langsung tersinkron.';
    if (maxScenes <= 2 && includeClosingCta) {
      m2Nar = `${m2Nar} ${copy.cta}`;
    }

    captured.push({
      id: 'mobile_action',
      kind: 'mobile',
      badge: 'MOBILE APP • LIVE DEMO',
      narration: m2Nar,
      targetBox: { ...focusBox2, stageW, stageH },
      zoomFactor: 1.16,
      actionAtRatio: 0.36,
      frames: m2Frames,
    });

    if (maxScenes >= 3) {
      await tapSem('Lacak|Pesanan|Riwayat');
      await page.waitForTimeout(700);
      const m3Before = path.join(scenesDir, 'mob_s3_before.png');
      await page.screenshot({ path: m3Before });
      await page.mouse.wheel(0, 200);
      await page.waitForTimeout(450);
      const m3After = path.join(scenesDir, 'mob_s3_after.png');
      await page.screenshot({ path: m3After });

      captured.push({
        id: 'mobile_tracking',
        kind: 'mobile',
        badge: 'MOBILE APP • LIVE DEMO',
        narration: `Riwayat dan status aktivitas terpantau real-time langsung dari layar ponsel pengguna. ${copy.cta}`,
        targetBox: { x: 40, y: 280, w: 370, h: 180, stageW, stageH },
        zoomFactor: 1.15,
        actionAtRatio: 0.42,
        frames: [m3Before, m3After],
      });
    }

    return captured;
  } finally {
    await browser.close();
  }
}

async function main() {
  const args = parseArgs(process.argv);
  const workspace = path.resolve(args.workspace || process.cwd());
  const outDir = path.resolve(args.out || path.join(workspace, 'demo-out'));
  const mode = String(args.mode || 'auto').toLowerCase();
  const durationSec = Math.max(15, Math.min(120, Number(args.duration || 30)));
  const voice = args.voice || 'id-ID-ArdiNeural';
  const watermark = String(args.watermark || process.env.KANTOR_WATERMARK_TEXT || '').trim();

  fs.mkdirSync(outDir, { recursive: true });
  const scenesDir = path.join(outDir, 'captured-scenes');
  fs.rmSync(scenesDir, { recursive: true, force: true });
  fs.mkdirSync(scenesDir, { recursive: true });

  const serverEnv = { ...process.env };
  for (const k of ['HTTP_PROXY', 'HTTPS_PROXY', 'ALL_PROXY', 'http_proxy', 'https_proxy', 'all_proxy']) {
    delete serverEnv[k];
  }

  const flutterDir = findFlutterWebDir(workspace);
  const laravelDir = findLaravelBackendDir(workspace);
  const hasWeb = Boolean(laravelDir) || Boolean(detectDesktopWebServer(workspace, 19999));
  const hasCombo = Boolean(flutterDir) && Boolean(laravelDir);

  const isForcedDesktop = ['desktop', 'desktop_web', 'desktop_admin'].includes(mode);
  const desktopMode = mode === 'desktop_web'
    ? 'desktop_web'
    : (/(?:admin|dashboard|kelola)/i.test(args.prompt || '') ? 'desktop_admin' : 'desktop_web');
  const useMobileOnly = !isForcedDesktop && (mode === 'mobile' || (Boolean(flutterDir) && !hasWeb));
  const useCombo = (mode === 'combo' || mode === 'auto') && hasCombo;

  const copy = sanitizeCopy(args.name || path.basename(workspace), args.hook || '', args.cta || '', args.prompt || '', useMobileOnly ? 'mobile' : 'web');

  const procs = [];
  const httpServers = [];
  const allScenes = [];

  try {
    let apiBaseUrl = '';
    if (hasWeb) {
      const apiPort = await getFreePort(18940);
      const launch = detectDesktopWebServer(workspace, apiPort);
      if (launch) {
        const srv = spawn(launch.cmd, launch.args, { cwd: launch.cwd, env: serverEnv, stdio: 'ignore', detached: true });
        procs.push(srv);
        apiBaseUrl = `http://127.0.0.1:${apiPort}`;
        const probe = await waitForHttp(apiBaseUrl, 20000);
        if (!probe.ok) {
          throw new Error(`Server web demo gagal merespons di ${apiBaseUrl} (${probe.error || 'timeout'}).`);
        }
      }
    }

    if (useCombo) {
      const webSceneCount = durationSec >= 42 ? 3 : 2;
      const mobSceneCount = durationSec >= 42 ? 3 : 2;
      const webScenes = await discoverAndCaptureWeb({
        baseUrl: apiBaseUrl,
        workspace,
        mode: desktopMode,
        copy,
        scenesDir,
        maxScenes: webSceneCount,
        includeOpeningHook: true,
        includeClosingCta: false,
      });
      allScenes.push(...webScenes);

      const mobilePort = await getFreePort(18970);
      const staticSrv = await startFlutterWebServer(flutterDir, mobilePort, apiBaseUrl);
      httpServers.push(staticSrv);
      const mobileUrl = `http://127.0.0.1:${mobilePort}`;
      const customerCred = pickCustomerMobileCreds(workspace);
      const mobScenes = await captureMobileScenes({
        mobileBaseUrl: mobileUrl,
        customerCred,
        copy,
        scenesDir,
        maxScenes: mobSceneCount,
        includeOpeningHook: false,
        includeClosingCta: true,
      });
      allScenes.push(...mobScenes);
    } else if (useMobileOnly && flutterDir) {
      const mobilePort = await getFreePort(18970);
      const staticSrv = await startFlutterWebServer(flutterDir, mobilePort, apiBaseUrl);
      httpServers.push(staticSrv);
      const mobileUrl = `http://127.0.0.1:${mobilePort}`;
      const customerCred = pickCustomerMobileCreds(workspace);
      const mobScenes = await captureMobileScenes({
        mobileBaseUrl: mobileUrl,
        customerCred,
        copy,
        scenesDir,
        maxScenes: durationSec >= 40 ? 3 : 2,
        includeOpeningHook: true,
        includeClosingCta: true,
      });
      allScenes.push(...mobScenes);
    } else if (apiBaseUrl) {
      const webScenes = await discoverAndCaptureWeb({
        baseUrl: apiBaseUrl,
        workspace,
        mode: isForcedDesktop ? mode : desktopMode,
        copy,
        scenesDir,
        maxScenes: durationSec >= 40 ? 4 : 3,
        includeOpeningHook: true,
        includeClosingCta: true,
      });
      allScenes.push(...webScenes);
    } else {
      throw new Error(`Tidak ditemukan server Web atau build/web Flutter yang bisa dijalankan di ${workspace}.`);
    }

    const manifestPath = path.join(outDir, 'demo-manifest.json');
    const manifest = {
      project_name: args.name || copy.shortName,
      mode: useCombo ? 'combo' : (useMobileOnly ? 'mobile' : (isForcedDesktop ? mode : desktopMode)),
      hook: copy.hook,
      cta: copy.cta,
      voice,
      watermark,
      duration_target: durationSec,
      scenes: allScenes,
    };
    fs.writeFileSync(manifestPath, JSON.stringify(manifest, null, 2));

    const pyBin = fs.existsSync(PYTHON_VENV) ? PYTHON_VENV : 'python3';
    const pyEnv = {
      ...serverEnv,
      KANTOR_TTS_PROVIDER: String(args['tts-provider'] || process.env.KANTOR_TTS_PROVIDER || 'elevenlabs'),
      KANTOR_VOICE_CHARACTER: String(args['voice-character'] || process.env.KANTOR_VOICE_CHARACTER || 'auto'),
    };
    const outMp4 = path.join(outDir, 'demo-reel-9x16.mp4');
    const rawOut = execFileSync(pyBin, [
      RENDERER_SCRIPT,
      '--manifest', manifestPath,
      '--out', outMp4,
    ], { env: pyEnv, encoding: 'utf8', maxBuffer: 8 * 1024 * 1024 });

    const rendered = JSON.parse(rawOut.trim().split('\n').slice(rawOut.trim().split('\n').findIndex((l) => l.trim().startsWith('{'))).join('\n'));
    fs.writeFileSync(path.join(outDir, 'result.json'), JSON.stringify(rendered, null, 2));
    console.log(JSON.stringify(rendered, null, 2));
  } finally {
    for (const s of httpServers) {
      try { s.close(); } catch { }
    }
    for (const p of procs) {
      try {
        if (p.pid) process.kill(-p.pid, 'SIGTERM');
        else p.kill('SIGTERM');
      } catch {
        try { p.kill('SIGTERM'); } catch { }
      }
    }
  }
}

main().catch((err) => {
  console.error(err?.stack || err?.message || String(err));
  process.exit(1);
});
