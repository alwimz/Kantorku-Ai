#!/usr/bin/env node
/**
 * Fast All-Pages, All-Menus, Assets & Visual Craft Auditor for Kantor AI (Adi).
 * Auto-discovers routes & navigation links (including Flutter Web builds),
 * audits 1440x900 Desktop + 390x844 Mobile via Chrome CDP, computes strict
 * auto_visual_score (0-100) + auto_issues[], and captures PNGs into docs/audit-ui/.
 */
import fs from 'node:fs';
import path from 'node:path';
import net from 'node:net';
import crypto from 'node:crypto';
import { spawn } from 'node:child_process';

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

function findChromeBinary() {
    const candidates = [
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser',
        '/usr/bin/google-chrome',
        '/usr/bin/chromium',
    ];
    return candidates.find((p) => fs.existsSync(p)) || 'google-chrome';
}

function getFreePort(start = 18910) {
    return new Promise((resolve) => {
        const srv = net.createServer();
        srv.listen(start, '127.0.0.1', () => {
            const port = srv.address().port;
            srv.close(() => resolve(port));
        });
        srv.on('error', () => resolve(getFreePort(start + 1)));
    });
}

async function waitForHttp(url, timeoutMs = 15000) {
    const deadline = Date.now() + timeoutMs;
    while (Date.now() < deadline) {
        try {
            const res = await fetch(url);
            if (res.status < 500) return true;
        } catch {
            // retry
        }
        await new Promise((r) => setTimeout(r, 120));
    }
    return false;
}

function discoverStaticRoutes(workspace) {
    const routes = new Set(['/']);
    const webPhp = path.join(workspace, 'routes', 'web.php');
    if (fs.existsSync(webPhp)) {
        const content = fs.readFileSync(webPhp, 'utf8');
        const matches = content.matchAll(/Route::get\(\s*['"]([^'"{}]+)['"]/g);
        for (const m of matches) {
            const r = m[1].startsWith('/') ? m[1] : `/${m[1]}`;
            if (!r.includes('logout') && !r.includes('download')) {
                routes.add(r);
            }
        }
    }
    const appFiles = [
        path.join(workspace, 'src', 'App.tsx'),
        path.join(workspace, 'src', 'App.jsx'),
        path.join(workspace, 'src', 'router.tsx'),
    ];
    for (const f of appFiles) {
        if (fs.existsSync(f)) {
            const txt = fs.readFileSync(f, 'utf8');
            const matches = txt.matchAll(/path\s*[:=]\s*['"](\/[a-zA-Z0-9_-]*)['"]/g);
            for (const m of matches) routes.add(m[1]);
        }
    }
    return [...routes];
}

function findFlutterWebDir(workspace) {
    const candidates = [
        path.join(workspace, 'build', 'web'),
        path.join(workspace, 'mobile-app', 'build', 'web'),
        path.join(workspace, 'mobile', 'build', 'web'),
        path.join(workspace, 'app_mobile', 'build', 'web'),
        path.join(workspace, 'flutter', 'build', 'web'),
    ];
    return candidates.find((d) => fs.existsSync(path.join(d, 'index.html'))) || null;
}

function findApiServerCommand(workspace, port) {
    const phpBin = fs.existsSync('/opt/homebrew/bin/php') ? '/opt/homebrew/bin/php' : 'php';
    const nodeBin = process.execPath || 'node';
    for (const rel of ['backend-api', 'backend', 'api', 'server', 'web', '.']) {
        const dir = path.resolve(workspace, rel);
        if (fs.existsSync(path.join(dir, 'artisan'))) {
            return { cmd: phpBin, args: ['artisan', 'serve', '--no-reload', '--host=127.0.0.1', `--port=${port}`], cwd: dir };
        }
        for (const entry of ['server.js', 'src/server.js', 'index.js', 'src/index.js']) {
            if (fs.existsSync(path.join(dir, entry)) && fs.existsSync(path.join(dir, 'package.json'))) {
                try {
                    const pkg = JSON.parse(fs.readFileSync(path.join(dir, 'package.json'), 'utf8'));
                    const deps = { ...(pkg.dependencies || {}), ...(pkg.devDependencies || {}) };
                    if (deps.express || deps.fastify || deps.koa || deps.hono) {
                        return {
                            cmd: nodeBin,
                            args: [entry],
                            cwd: dir,
                            env: { ...process.env, PORT: String(port), HOST: '127.0.0.1' },
                        };
                    }
                } catch {}
            }
        }
    }
    return null;
}

function detectLaunchCommand(workspace, port, target = 'auto', spaRouterPath = '') {
    const phpBin = fs.existsSync('/opt/homebrew/bin/php') ? '/opt/homebrew/bin/php' : 'php';
    const nodeBin = fs.existsSync('/opt/homebrew/bin/node') ? '/opt/homebrew/bin/node' : 'node';
    const flutterWeb = findFlutterWebDir(workspace);
    const routerArgs = spaRouterPath ? [spaRouterPath] : [];
    const hasWebApp =
        fs.existsSync(path.join(workspace, 'artisan')) ||
        fs.existsSync(path.join(workspace, 'web', 'artisan')) ||
        fs.existsSync(path.join(workspace, 'dist-server', 'index.js')) ||
        fs.existsSync(path.join(workspace, 'dist', 'index.html'));

    if (target === 'mobile' || (!hasWebApp && flutterWeb)) {
        if (flutterWeb) {
            return { cmd: phpBin, args: ['-S', `127.0.0.1:${port}`, '-t', flutterWeb, ...routerArgs], cwd: flutterWeb, isFlutterWeb: true };
        }
    }
    if (fs.existsSync(path.join(workspace, 'artisan'))) {
        return { cmd: phpBin, args: ['artisan', 'serve', '--no-reload', '--host=127.0.0.1', `--port=${port}`], cwd: workspace };
    }
    if (fs.existsSync(path.join(workspace, 'web', 'artisan'))) {
        return { cmd: phpBin, args: ['artisan', 'serve', '--no-reload', '--host=127.0.0.1', `--port=${port}`], cwd: path.join(workspace, 'web') };
    }
    const builtNodeEntry = [
        path.join(workspace, 'dist-server', 'index.js'),
        path.join(workspace, 'dist', 'server', 'index.js'),
        path.join(workspace, 'dist', 'index.js'),
    ].find((p) => fs.existsSync(p));
    if (builtNodeEntry) {
        return {
            cmd: nodeBin,
            args: [builtNodeEntry],
            cwd: workspace,
            env: { ...process.env, PORT: String(port), HOST: '127.0.0.1' },
        };
    }
    if (fs.existsSync(path.join(workspace, 'dist', 'index.html'))) {
        return { cmd: phpBin, args: ['-S', `127.0.0.1:${port}`, '-t', path.join(workspace, 'dist'), ...routerArgs], cwd: workspace };
    }
    if (fs.existsSync(path.join(workspace, 'public', 'index.html')) || fs.existsSync(path.join(workspace, 'public', 'index.php'))) {
        return { cmd: phpBin, args: ['-S', `127.0.0.1:${port}`, '-t', path.join(workspace, 'public'), ...routerArgs], cwd: workspace };
    }
    if (fs.existsSync(path.join(workspace, 'web', 'index.html'))) {
        return { cmd: phpBin, args: ['-S', `127.0.0.1:${port}`, '-t', path.join(workspace, 'web'), ...routerArgs], cwd: workspace };
    }
    return null;
}

class CdpClient {
    constructor(wsUrl) {
        this.ws = new WebSocket(wsUrl);
        this.id = 0;
        this.pending = new Map();
        this.events = [];
        this.ready = new Promise((resolve, reject) => {
            this.ws.addEventListener('open', resolve);
            this.ws.addEventListener('error', reject);
        });
        this.ws.addEventListener('message', (evt) => {
            const msg = JSON.parse(String(evt.data));
            if (msg.id && this.pending.has(msg.id)) {
                const { resolve, reject } = this.pending.get(msg.id);
                this.pending.delete(msg.id);
                if (msg.error) reject(new Error(msg.error.message || 'CDP error'));
                else resolve(msg.result || {});
            } else if (msg.method) {
                this.events.push(msg);
            }
        });
    }

    async send(method, params = {}) {
        await this.ready;
        const id = ++this.id;
        return new Promise((resolve, reject) => {
            this.pending.set(id, { resolve, reject });
            this.ws.send(JSON.stringify({ id, method, params }));
        });
    }

    close() {
        try {
            this.ws.close();
        } catch { }
    }
}

const INSPECT_EXPR = `(() => {
    const vw = window.innerWidth;
    const sw = document.documentElement.scrollWidth;
    const bodyText = (document.body?.innerText || '').trim();
    const isFlutterCanvas = Boolean(document.querySelector('flutter-view, flt-glass-pane, [flt-renderer]'));
    const imgs = [...document.images];
    const brokenImgs = imgs.filter(i => !i.complete || i.naturalWidth === 0).map(i => i.src || i.alt || 'img');

    const imgSrcCounts = new Map();
    imgs.forEach(i => {
        if (i.src && i.getBoundingClientRect().width > 36) {
            imgSrcCounts.set(i.src, (imgSrcCounts.get(i.src) || 0) + 1);
        }
    });
    const maxRepeatedImg = Math.max(0, ...imgSrcCounts.values());

    const navItems = [...document.querySelectorAll('nav a, nav button, header a, header button')].filter(el => {
        const r = el.getBoundingClientRect();
        return r.width > 0 && r.height > 0 && r.height < 90;
    });
    let overlapCount = 0;
    let navWrappedCount = 0;
    for (let i = 0; i < navItems.length; i++) {
        const a = navItems[i].getBoundingClientRect();
        const csA = getComputedStyle(navItems[i]);
        const lh = parseFloat(csA.lineHeight) || 20;
        if (vw >= 1024 && a.height > lh * 2.4 && (navItems[i].innerText || '').trim().length > 0) {
            navWrappedCount++;
        }
        for (let j = i + 1; j < navItems.length; j++) {
            const b = navItems[j].getBoundingClientRect();
            const ix = Math.max(0, Math.min(a.right, b.right) - Math.max(a.left, b.left));
            const iy = Math.max(0, Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top));
            if (ix > 4 && iy > 4) overlapCount++;
        }
    }

    const clippedCandidates = [...document.querySelectorAll('a, button, h1, h2, h3, h4, label, th, [role="tab"], [role="button"], [class*="chip"], [class*="badge"], [class*="pill"]')].filter(el => {
        const r = el.getBoundingClientRect();
        if (r.width <= 0 || r.height <= 0) return false;
        const txt = (el.innerText || '').trim().replace(/\s+/g, ' ');
        if (!txt) return false;
        const cs = getComputedStyle(el);
        const hiddenClip = (cs.overflowX === 'hidden' || cs.overflowX === 'clip') && cs.textOverflow !== 'ellipsis' && el.scrollWidth > el.clientWidth + 4;
        const shortEllipsisClip = cs.textOverflow === 'ellipsis' && txt.length >= 3 && txt.length <= 22 && el.matches('button, nav a, [role="tab"], [class*="chip"], [class*="badge"]') && el.scrollWidth > el.clientWidth + 4;
        let parentClipped = false;
        let p = el.parentElement;
        while (p && p !== document.body) {
            const pcs = getComputedStyle(p);
            if (pcs.overflowX === 'auto' || pcs.overflowX === 'scroll') break;
            if (pcs.overflowX === 'hidden' || pcs.overflowX === 'clip') {
                const pr = p.getBoundingClientRect();
                if (pr.width > 0 && (r.right > pr.right + 6 || r.left < pr.left - 6)) {
                    parentClipped = true;
                }
                break;
            }
            p = p.parentElement;
        }
        return hiddenClip || shortEllipsisClip || parentClipped;
    });
    const clippedEls = clippedCandidates.length;
    const clippedSamples = [...new Set(clippedCandidates.map(el => (el.innerText || '').trim().replace(/\s+/g, ' ').slice(0, 36)).filter(Boolean))].slice(0, 4);

    const inputs = [...document.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), select, textarea')].filter(el => el.getBoundingClientRect().height > 0);
    const missingLabels = inputs.filter(el => {
        const id = el.id;
        const hasLabel = id && document.querySelector('label[for="' + CSS.escape(id) + '"]');
        return !hasLabel && !el.closest('label') && !el.getAttribute('aria-label');
    }).length;

    const smallTapTargets = vw < 500
        ? [...document.querySelectorAll('button, a[href], select, input:not([type=hidden])')].filter(el => {
            const r = el.getBoundingClientRect();
            return r.width > 0 && r.height > 0 && (r.height < 34 || r.width < 32);
        }).length
        : 0;

    const wrappedButtons = [...document.querySelectorAll('button, a[role="button"], .btn')].filter(el => {
        const r = el.getBoundingClientRect();
        if (r.width <= 0 || r.height <= 0) return false;
        const txt = (el.innerText || '').trim().replace(/\s+/g, ' ');
        if (!txt || txt.length > 18 || txt.split(' ').length > 2) return false;
        const cs = getComputedStyle(el);
        const lh = parseFloat(cs.lineHeight) || (parseFloat(cs.fontSize) * 1.4) || 20;
        const rawLines = (el.innerText || '').trim().split(/\n+/).filter(Boolean).length;
        return rawLines > 1 || r.height > (lh * 2.1 + 16);
    }).length;

    let whiteBoxStickers = 0;
    if (!isFlutterCanvas) {
        const stickerImgs = imgs.filter(img => {
            if (!img.complete || img.naturalWidth < 16) return false;
            const r = img.getBoundingClientRect();
            return r.width >= 20 && r.width <= 128 && r.height >= 20 && r.height <= 128;
        });
        for (const img of stickerImgs) {
            const parentBg = (() => {
                let p = img.parentElement;
                while (p && p !== document.body) {
                    const bg = getComputedStyle(p).backgroundColor;
                    if (bg && bg !== 'rgba(0, 0, 0, 0)' && bg !== 'transparent') return bg;
                    p = p.parentElement;
                }
                return '';
            })();
            const isTintedParent = parentBg && parentBg !== 'rgb(255, 255, 255)';
            if (!isTintedParent) continue;
            try {
                const c = document.createElement('canvas');
                c.width = 16;
                c.height = 16;
                const ctx = c.getContext('2d');
                if (ctx) {
                    ctx.drawImage(img, 0, 0, 16, 16);
                    const d = ctx.getImageData(0, 0, 16, 16).data;
                    const corners = [0, 15, 15 * 16, 15 * 16 + 15];
                    const solidWhiteCorners = corners.filter((idx) => {
                        const o = idx * 4;
                        return d[o + 3] >= 245 && d[o] >= 242 && d[o + 1] >= 242 && d[o + 2] >= 242;
                    }).length;
                    if (solidWhiteCorners >= 4) whiteBoxStickers += 1;
                }
            } catch { }
        }
    }

    const blankTargetProofLinks = !isFlutterCanvas && /^\/admin/i.test(window.location.pathname)
        ? [...document.querySelectorAll('a[target="_blank"][href]')].filter(a => {
            const href = String(a.getAttribute('href') || '');
            return /\/storage\/|\.(?:png|jpe?g|webp|gif)(?:\?|$)/i.test(href);
        }).length
        : 0;

    const emojiRegex = /[\u{1F300}-\u{1FAFF}\u{2600}-\u{26FF}]/u;
    const rawEmojiNodes = [...document.querySelectorAll('nav a, nav button, header a, header button, h1, h2, h3, button')].filter(el => emojiRegex.test(el.innerText || '')).length;

    const bodyCs = getComputedStyle(document.body);
    const h1 = document.querySelector('h1');
    const h1Cs = h1 ? getComputedStyle(h1) : bodyCs;
    const styledButtons = [...document.querySelectorAll('button, a.btn, [class*="bg-"]')].filter(el => el.getBoundingClientRect().height > 0).length;
    const rawSelects = !isFlutterCanvas
        ? [...document.querySelectorAll('select')].filter(el => el.getBoundingClientRect().height > 0 && getComputedStyle(el).appearance !== 'none').length
        : 0;
    const unstyledHtmlSuspected = !isFlutterCanvas && document.styleSheets.length === 0 && styledButtons === 0 && bodyText.length > 0;

    const links = [...document.querySelectorAll('a[href]')].map(a => a.getAttribute('href')).filter(h => h && h.startsWith('/') && !h.startsWith('//') && !h.includes('logout') && !h.includes('download'));
    const hasCustomWebFont = [...document.fonts].some(f => f.status === 'loaded')
        || Boolean(document.querySelector('link[href*="fonts.googleapis"], link[href*="fonts.bunny"], link[href*="font"]'))
        || !/^(times|arial|serif|sans-serif|system-ui|-apple-system)$/i.test(bodyCs.fontFamily.split(',')[0].replace(/["']/g, '').trim());
    const richVisualEls = [
        ...imgs.filter(i => i.complete && i.naturalWidth >= 80 && i.getBoundingClientRect().width >= 80 && i.getBoundingClientRect().height >= 60),
        ...[...document.querySelectorAll('svg')].filter(s => {
            const r = s.getBoundingClientRect();
            return r.width >= 72 && r.height >= 72;
        }),
    ].length;
    const cardEls = [...document.querySelectorAll('div, section, article, aside')].filter(el => {
        const r = el.getBoundingClientRect();
        return r.width >= 160 && r.height >= 56 && r.height <= 640;
    });
    const wireframeBoxes = cardEls.filter(el => {
        const cs = getComputedStyle(el);
        const bw = Math.max(parseFloat(cs.borderTopWidth) || 0, parseFloat(cs.borderLeftWidth) || 0);
        return bw >= 1 && cs.boxShadow === 'none' && cs.borderRadius !== '0px';
    }).length;
    const shadowCards = cardEls.filter(el => getComputedStyle(el).boxShadow !== 'none').length;
    const styleSignature = {
        font: bodyCs.fontFamily.split(',')[0].trim(),
        bg: bodyCs.backgroundColor,
        h1Size: h1Cs.fontSize,
        stylesheets: document.styleSheets.length,
        svgs: document.querySelectorAll('svg').length,
        imgs: imgs.length,
        hasCustomWebFont,
        richVisualEls,
        wireframeBoxes,
        shadowCards,
    };

    const debugLeakPatterns = [
        { re: /\bsqlite\s+parity\s+adapter\b/i, label: 'SQLite Parity Adapter' },
        { re: /\bparity\s+adapter\b/i, label: 'Parity Adapter' },
        { re: /\bmock\s+mode\b/i, label: 'Mock Mode' },
        { re: /\bdemo\s+bypass\b/i, label: 'Demo Bypass' },
        { re: /\bclient_brief_lock\b/i, label: 'CLIENT_BRIEF_LOCK' },
        { re: /\bkantor-config\.json\b/i, label: 'kantor-config.json' },
        { re: /\blorem\s+ipsum\b|\bdolor\s+sit\s+amet\b/i, label: 'Lorem Ipsum' },
        { re: /\[object\s+Object\]/, label: '[object Object]' },
        { re: /\b(?:Rp|IDR|\$)\s*(?:NaN|undefined|null)\b/i, label: 'Currency NaN/undefined' },
    ];
    const leakedDebugStrings = !isFlutterCanvas
        ? debugLeakPatterns.filter((p) => p.re.test(bodyText)).map((p) => p.label)
        : [];

    const duplicateCardHeadings = [];
    if (!isFlutterCanvas) {
        const ignoredCardHeadings = new Set(['detail', 'lihat semua', 'selengkapnya', 'aksi', 'status', 'total', 'ringkasan', 'kategori', 'filter', 'menu', 'fitur', 'layanan', 'ulasan', 'testimoni']);
        const sectionGroups = [...document.querySelectorAll('section, main, [class*="grid"]')];
        const seenDup = new Set();
        for (const group of sectionGroups) {
            const directHeadings = [...group.querySelectorAll('article h3, article h4, [class*="card"] h3, [class*="card"] h4, li h3, li h4, div > h3, div > h4')]
                .filter((el) => {
                    const r = el.getBoundingClientRect();
                    return r.width > 40 && r.height > 12;
                })
                .map((el) => (el.innerText || '').trim().replace(/\s+/g, ' '))
                .filter((txt) => txt.length >= 8 && txt.length <= 90 && !ignoredCardHeadings.has(txt.toLowerCase()) && !/^\d+$/.test(txt));
            const counts = new Map();
            for (const h of directHeadings) {
                const key = h.toLowerCase();
                counts.set(key, { raw: h, count: (counts.get(key)?.count || 0) + 1 });
            }
            for (const [key, info] of counts.entries()) {
                if (info.count >= 2 && !seenDup.has(key)) {
                    seenDup.add(key);
                    duplicateCardHeadings.push(info.raw);
                }
            }
        }
    }

    return {
        title: document.title,
        textLen: bodyText.length,
        isFlutterCanvas,
        hasOverflow: sw > vw + 1,
        scrollWidth: sw,
        innerWidth: vw,
        brokenImgs,
        maxRepeatedImg,
        overlapCount,
        navWrappedCount,
        clippedEls,
        clippedSamples,
        leakedDebugStrings,
        duplicateCardHeadings: duplicateCardHeadings.slice(0, 4),
        missingLabels,
        rawSelects,
        smallTapTargets,
        wrappedButtons,
        whiteBoxStickers,
        blankTargetProofLinks,
        rawEmojiNodes,
        unstyledHtmlSuspected,
        wireframeHeavySuspected: !isFlutterCanvas && wireframeBoxes >= 14 && shadowCards === 0,
        lacksCustomFont: !isFlutterCanvas && bodyText.length > 80 && !hasCustomWebFont,
        lacksHeroVisualMedia: !isFlutterCanvas && vw >= 1024 && bodyText.length > 150 && richVisualEls === 0,
        blankPageSuspected: !isFlutterCanvas && bodyText.length < 30 && richVisualEls === 0,
        discoveredLinks: [...new Set(links)],
        finalPath: window.location.pathname,
        styleSignature,
        hasPlaceholderLorem: /lorem ipsum|coming soon|segera hadir|dalam pengembangan|placeholder text|dummy product/i.test(bodyText),
        hasAiSlopCopy: /\b(?:john doe|jane doe|sarah miller|john smith|alex johnson|test user|dummy user|solusi all-in-one revolusioner|era baru digitalisasi|tingkatkan efisiensi bisnis anda hingga)\b/i.test(bodyText),
    };
})()`;

function discoverSeedCredentials(workspace, args) {
    if (args['login-email'] && args['login-password']) {
        return { email: String(args['login-email']), password: String(args['login-password']) };
    }
    const seederDir = path.join(workspace, 'database', 'seeders');
    if (!fs.existsSync(seederDir)) return null;
    try {
        const files = fs.readdirSync(seederDir).filter((f) => f.endsWith('.php'));
        const combined = files.map((f) => fs.readFileSync(path.join(seederDir, f), 'utf8')).join('\n');
        const emailMatch = combined.match(/['"]([a-zA-Z0-9._+-]*admin[a-zA-Z0-9._+-]*@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})['"]/i)
            || combined.match(/['"]([a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})['"]/);
        const passMatch = combined.match(/Hash::make\(\s*['"]([^'"]+)['"]\s*\)/)
            || combined.match(/['"]password['"]\s*=>\s*(?:bcrypt|Hash::make)\(\s*['"]([^'"]+)['"]\s*\)/);
        if (emailMatch?.[1]) {
            return {
                email: emailMatch[1],
                password: passMatch?.[1] || 'password',
            };
        }
    } catch { }
    return null;
}

function discoverMobileRoleCreds(workspace) {
    const out = { customer: null, secondary: null };
    for (const rel of ['backend-api/database/seeders', 'backend/database/seeders', 'database/seeders']) {
        const seederDir = path.join(workspace, rel);
        if (!fs.existsSync(seederDir)) continue;
        try {
            const combined = fs.readdirSync(seederDir)
                .filter((f) => f.endsWith('.php'))
                .map((f) => fs.readFileSync(path.join(seederDir, f), 'utf8'))
                .join('\n');
            const emails = [...combined.matchAll(/['"]([a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})['"]/g)].map((m) => m[1]);
            const passMatch = combined.match(/Hash::make\(\s*['"]([^'"]+)['"]\s*\)/)
                || combined.match(/['"]password['"]\s*=>\s*(?:bcrypt|Hash::make)\(\s*['"]([^'"]+)['"]\s*\)/);
            const pass = passMatch?.[1] || 'Password123!';
            const uniq = [...new Set(emails)];
            const cust = uniq.find((e) => !/admin|kurir|courier|driver|mitra/i.test(e)) || uniq.find((e) => !/admin/i.test(e));
            const sec = uniq.find((e) => /kurir|courier|driver|mitra/i.test(e));
            if (cust) out.customer = { email: cust, password: pass };
            if (sec) out.secondary = { email: sec, password: pass };
            if (out.customer || out.secondary) return out;
        } catch { }
    }
    return out;
}

async function tapAt(cdp, x, y) {
    await cdp.send('Input.dispatchMouseEvent', { type: 'mouseMoved', x, y, button: 'none' });
    await cdp.send('Input.dispatchMouseEvent', { type: 'mousePressed', x, y, button: 'left', clickCount: 1 });
    await cdp.send('Input.dispatchMouseEvent', { type: 'mouseReleased', x, y, button: 'left', clickCount: 1 });
}

async function tapSemanticMatch(cdp, patternStr, options = {}) {
    const minY = options.minY ?? 0;
    const maxY = options.maxY ?? 9999;
    const exactRect = await cdp.send('Runtime.evaluate', {
        expression: `(() => {
            document.querySelector('flt-semantics-placeholder')?.click();
            const re = new RegExp(${JSON.stringify(patternStr)}, 'i');
            const nodes = [...document.querySelectorAll('flt-semantics, flt-semantics-container, button, [role="button"], [role="tab"]')];
            const matches = [];
            for (const el of nodes) {
                const r = el.getBoundingClientRect();
                if (r.width < 12 || r.height < 12 || r.top < ${minY} || r.top > ${maxY}) continue;
                // Skip full-viewport root semantic wrappers so clicks hit actual leaf widgets.
                if (r.width >= 360 && r.height >= 450) continue;
                const role = (el.getAttribute('role') || '').toLowerCase();
                const ownText = el.getAttribute('aria-label') || el.innerText || '';
                const txt = ownText.trim().replace(/\\s+/g, ' ');
                if (!txt || txt.length > 120 || !re.test(txt)) continue;
                const exactBoost = role === 'button' || role === 'tab' ? 0 : 100000;
                matches.push({
                    x: r.left + r.width / 2,
                    y: r.top + r.height / 2,
                    area: exactBoost + r.width * r.height,
                    label: txt.slice(0, 60),
                });
            }
            matches.sort((a, b) => a.area - b.area);
            return matches[0] || null;
        })()`,
        returnByValue: true,
    });
    const pt = exactRect?.result?.value;
    if (!pt) return null;
    await tapAt(cdp, pt.x, pt.y);
    await new Promise((r) => setTimeout(r, options.waitMs ?? 800));
    return pt;
}

async function fillFlutterAuthAndLogin(cdp, creds) {
    if (!creds?.email) return false;
    await cdp.send('Runtime.evaluate', {
        expression: `document.querySelector('flt-semantics-placeholder')?.click();`,
    });
    await new Promise((r) => setTimeout(r, 350));
    const fieldsRes = await cdp.send('Runtime.evaluate', {
        expression: `(() => {
            const inputs = [...document.querySelectorAll('input:not([type=hidden]), textarea')]
                .map(el => ({ r: el.getBoundingClientRect(), type: el.type || 'text' }))
                .filter(item => item.r.width > 30 && item.r.height > 14);
            return inputs.map(i => ({ x: i.r.left + i.r.width / 2, y: i.r.top + i.r.height / 2, type: i.type }));
        })()`,
        returnByValue: true,
    });
    const fields = fieldsRes?.result?.value || [];
    if (fields.length < 2) return false;

    // Fill email & password via real focus + select-all + Input.insertText so Flutter TextEditingController sees it
    const vals = [creds.email, creds.password];
    for (let i = 0; i < 2; i += 1) {
        await tapAt(cdp, fields[i].x, fields[i].y);
        await new Promise((r) => setTimeout(r, 200));
        await cdp.send('Runtime.evaluate', {
            expression: `(() => {
                const inputs = [...document.querySelectorAll('input:not([type=hidden]), textarea')].filter(el => el.getBoundingClientRect().width > 30);
                if (inputs[${i}]) { inputs[${i}].focus(); inputs[${i}].value = ''; }
            })()`,
        });
        await cdp.send('Input.insertText', { text: vals[i] });
        await new Promise((r) => setTimeout(r, 200));
    }
    const clicked = await tapSemanticMatch(cdp, 'Masuk|Login|Sign In', { minY: 220, waitMs: 1800 });
    return Boolean(clicked);
}

async function exploreFlutterMobileFlow(cdp, baseUrl, workspace, outDir) {
    const captured = [];
    const distinctHashes = new Set();
    const formSteps = [];
    const unchangedTaps = [];
    const creds = discoverMobileRoleCreds(workspace);

    const captureBuf = async () => {
        const shot = await cdp.send('Page.captureScreenshot', { format: 'png' });
        return shot?.data ? Buffer.from(shot.data, 'base64') : null;
    };

    const saveShotIfNewOrNamed = async (filename, prevBuf = null) => {
        const buf = await captureBuf();
        if (!buf) return { changed: false, buf: prevBuf };
        const hash = crypto.createHash('sha1').update(buf).digest('hex');
        const changed = !prevBuf || Buffer.compare(buf, prevBuf) !== 0;
        fs.writeFileSync(path.join(outDir, filename), buf);
        captured.push(filename);
        distinctHashes.add(hash);
        return { changed, buf };
    };

    await cdp.send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await cdp.send('Page.navigate', { url: baseUrl });
    await new Promise((r) => setTimeout(r, 2400));
    await cdp.send('Runtime.evaluate', { expression: `document.querySelector('flt-semantics-placeholder')?.click();` });
    await new Promise((r) => setTimeout(r, 500));

    // Skip onboarding slides if present
    for (let s = 0; s < 3; s += 1) {
        const skipped = await tapSemanticMatch(cdp, 'Lewati|Skip|Mulai|Get Started', { minY: 600, waitMs: 900 });
        if (skipped) break;
        const nextSlide = await tapSemanticMatch(cdp, 'Lanjutkan|Berikutnya|Next', { minY: 620, waitMs: 600 });
        if (!nextSlide) break;
    }
    await cdp.send('Runtime.evaluate', { expression: `document.querySelector('flt-semantics-placeholder')?.click();` });
    await new Promise((r) => setTimeout(r, 600));
    const authRes = await saveShotIfNewOrNamed('mobile-app-auto-auth.png');
    let lastBuf = authRes.buf;

    // Login Customer & capture Home + Bottom Nav tabs + Multi-Step Form Wizard (Step 1 -> 2 -> 3)
    const loggedCust = await fillFlutterAuthAndLogin(cdp, creds.customer);
    if (loggedCust) {
        await cdp.send('Runtime.evaluate', { expression: `document.querySelector('flt-semantics-placeholder')?.click();` });
        await new Promise((r) => setTimeout(r, 900));
        const homeRes = await saveShotIfNewOrNamed('mobile-app-auto-customer-home.png', lastBuf);
        const homeBuf = homeRes.buf;
        lastBuf = homeBuf;

        // Inspect fixed Bottom Navigation bar strictly (y >= 776, height <= 92, width <= 135)
        const tabsRes = await cdp.send('Runtime.evaluate', {
            expression: `(() => {
                document.querySelector('flt-semantics-placeholder')?.click();
                const seen = new Set();
                return [...document.querySelectorAll('flt-semantics, [role="tab"], [role="button"]')]
                    .map(el => {
                        const r = el.getBoundingClientRect();
                        const lbl = (el.getAttribute('aria-label') || el.innerText || '').trim().replace(/\\s+/g, ' ');
                        return { x: r.left + r.width / 2, y: r.top + r.height / 2, top: r.top, lbl, w: r.width, h: r.height };
                    })
                    .filter(t => t.top >= 776 && t.w >= 36 && t.w <= 135 && t.h >= 24 && t.h <= 92 && t.lbl && t.lbl.length <= 28)
                    .filter(t => {
                        const bucket = Math.round(t.x / 65);
                        if (seen.has(bucket)) return false;
                        seen.add(bucket);
                        return true;
                    })
                    .sort((a, b) => a.x - b.x);
            })()`,
            returnByValue: true,
        });
        const bottomTabs = tabsRes?.result?.value || [];
        const probeTabs = bottomTabs.length >= 2
            ? bottomTabs
            : [
                { x: 49, y: 812, lbl: 'Tab 1' },
                { x: 146, y: 812, lbl: 'Tab 2' },
                { x: 244, y: 812, lbl: 'Tab 3' },
                { x: 341, y: 812, lbl: 'Tab 4' },
            ];
        for (let ti = 1; ti < probeTabs.length; ti += 1) {
            await tapAt(cdp, probeTabs[ti].x, probeTabs[ti].y);
            await new Promise((r) => setTimeout(r, 950));
            const cleanTab = probeTabs[ti].lbl.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || `tab${ti + 1}`;
            const tabRes = await saveShotIfNewOrNamed(`mobile-app-auto-tab-${cleanTab}.png`, homeBuf);
            if (!tabRes.changed) {
                unchangedTaps.push(`tab:${cleanTab}`);
            }
        }
        if (probeTabs.length > 0) {
            await tapAt(cdp, probeTabs[0].x, probeTabs[0].y);
            await new Promise((r) => setTimeout(r, 800));
        }

        // Probe primary form / multi-step wizard dynamically across any domain (Step 1 -> Step 2 -> Step 3)
        let enteredForm = await tapSemanticMatch(cdp, 'Buat|Tambah|Mulai|Pesan|Order Baru|Booking|Daftar Baru|Create|New', { minY: 200, maxY: 740, waitMs: 1100 });
        if (!enteredForm) {
            enteredForm = await tapSemanticMatch(cdp, 'Detail|Layanan|Produk|Katalog|Jadwal|Menu', { minY: 240, maxY: 560, waitMs: 1100 });
        }
        if (enteredForm) {
            const s1Res = await saveShotIfNewOrNamed('mobile-app-auto-form-step1.png', homeBuf);
            if (s1Res.changed) {
                formSteps.push('step1');
                const step2 = await tapSemanticMatch(cdp, '^Lanjutkan$|Berikutnya|Next Step', { minY: 660, waitMs: 1100 });
                if (step2) {
                    const s2Res = await saveShotIfNewOrNamed('mobile-app-auto-form-step2.png', s1Res.buf);
                    if (s2Res.changed) {
                        formSteps.push('step2');
                        const step3 = await tapSemanticMatch(cdp, '^Lanjutkan$|Berikutnya|Next Step|Konfirmasi', { minY: 660, waitMs: 1100 });
                        if (step3) {
                            const s3Res = await saveShotIfNewOrNamed('mobile-app-auto-form-step3.png', s2Res.buf);
                            if (s3Res.changed) formSteps.push('step3');
                        }
                    }
                }
            }
        }
    }

    return {
        captured,
        distinctScreens: distinctHashes.size,
        formSteps,
        unchangedTaps,
    };
}

function walkFilesQuickDart(dir) {
    try {
        for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
            if (['.git', '.dart_tool', 'build'].includes(entry.name)) continue;
            const full = path.join(dir, entry.name);
            if (entry.isDirectory()) {
                if (walkFilesQuickDart(full)) return true;
            } else if (entry.name.endsWith('.dart')) {
                const txt = fs.readFileSync(full, 'utf8');
                if (/(?:currentStep|Detail Muatan|Stepper)\b/i.test(txt) && /step\s*2/i.test(txt)) return true;
            }
        }
    } catch { }
    return false;
}

async function attemptWebLogin(cdp, baseUrl, creds) {
    if (!creds?.email || !creds?.password) return false;
    try {
        await cdp.send('Page.navigate', { url: `${baseUrl}/login` });
        await new Promise((r) => setTimeout(r, 900));
        const fillResult = await cdp.send('Runtime.evaluate', {
            expression: `(() => {
                const emailInput = document.querySelector('input[type="email"], input[name="email"], input[name="login"], input[name*="email" i]');
                const passInput = document.querySelector('input[type="password"], input[name="password"]');
                const form = passInput?.closest('form') || document.querySelector('form');
                if (!emailInput || !passInput || !form) return false;
                emailInput.focus();
                emailInput.value = ${JSON.stringify(creds.email)};
                emailInput.dispatchEvent(new Event('input', { bubbles: true }));
                emailInput.dispatchEvent(new Event('change', { bubbles: true }));
                passInput.focus();
                passInput.value = ${JSON.stringify(creds.password)};
                passInput.dispatchEvent(new Event('input', { bubbles: true }));
                passInput.dispatchEvent(new Event('change', { bubbles: true }));
                const submitBtn = form.querySelector('button[type="submit"], input[type="submit"], button:not([type])');
                if (submitBtn) submitBtn.click();
                else form.submit();
                return true;
            })()`,
            returnByValue: true,
        });
        if (!fillResult?.result?.value) return false;
        await new Promise((r) => setTimeout(r, 1400));
        const postUrl = await cdp.send('Runtime.evaluate', {
            expression: 'window.location.pathname',
            returnByValue: true,
        });
        return !/^\/(?:login|masuk)$/i.test(String(postUrl?.result?.value || ''));
    } catch {
        return false;
    }
}

function evaluatePageQuality(pagesReport, consoleErrors, failedRequests, headerIssues = []) {
    let score = 100;
    const issues = [...headerIssues];

    if (headerIssues.length > 0) {
        score -= Math.min(35, headerIssues.length * 18);
    }
    if (consoleErrors.length > 0) {
        score -= Math.min(25, consoleErrors.length * 10);
        issues.push(`Ditemukan ${consoleErrors.length} error JS runtime/console.`);
    }
    if (failedRequests.length > 0) {
        score -= Math.min(25, failedRequests.length * 8);
        issues.push(`Ditemukan ${failedRequests.length} HTTP asset/network 4xx/5xx error.`);
    }

    for (const p of pagesReport) {
        for (const vp of ['desktop', 'tablet', 'landscape', 'mobile']) {
            const m = p[vp];
            if (!m) continue;
            const tag = `${p.route} (${vp})`;
            if (m.unstyledHtmlSuspected) {
                score -= 30;
                issues.push(`${tag}: CSS/Tailwind tidak termuat (HTML mentah tanpa stylesheet).`);
            }
            if (m.hasOverflow) {
                score -= 15;
                issues.push(`${tag}: Horizontal overflow (${m.scrollWidth}px > ${m.innerWidth}px).`);
            }
            if (Array.isArray(m.brokenImgs) && m.brokenImgs.length > 0) {
                score -= 15;
                issues.push(`${tag}: ${m.brokenImgs.length} gambar pecah/tidak termuat.`);
            }
            if ((m.overlapCount || 0) > 0) {
                score -= 12;
                issues.push(`${tag}: ${m.overlapCount} elemen navigasi bertumpuk.`);
            }
            if ((m.navWrappedCount || 0) > 0) {
                score -= 8;
                issues.push(`${tag}: ${m.navWrappedCount} tombol/menu header membungkus berbaris.`);
            }
            if ((m.clippedEls || 0) > 0) {
                score -= 8;
                const sampleNote = Array.isArray(m.clippedSamples) && m.clippedSamples.length > 0
                    ? ` (contoh: "${m.clippedSamples.join('", "')}")`
                    : '';
                issues.push(`${tag}: ${m.clippedEls} teks tombol/heading/chip terpotong horizontal${sampleNote}.`);
            }
            if (Array.isArray(m.leakedDebugStrings) && m.leakedDebugStrings.length > 0) {
                score -= 18;
                issues.push(`${tag}: Terdeteksi bocoran string debug internal / placeholder di UI (${m.leakedDebugStrings.join(', ')}).`);
            }
            if (Array.isArray(m.duplicateCardHeadings) && m.duplicateCardHeadings.length > 0) {
                score -= 12;
                issues.push(`${tag}: Terdeteksi judul kartu/testimoni kembar berulang di halaman yang sama ("${m.duplicateCardHeadings.join('", "')}").`);
            }
            if ((m.missingLabels || 0) > 0) {
                score -= 10;
                issues.push(`${tag}: ${m.missingLabels} input/select/textarea tanpa <label> eksplisit.`);
            }
            if ((m.rawSelects || 0) > 0) {
                score -= 6;
                issues.push(`${tag}: ${m.rawSelects} <select> masih memakai panah native kaku tanpa appearance-none custom chevron.`);
            }
            if ((m.smallTapTargets || 0) > 0) {
                score -= (m.smallTapTargets > 3 ? 10 : 5);
                issues.push(`${tag}: ${m.smallTapTargets} tombol/link terlalu kecil (<34px) di layar HP.`);
            }
            if ((m.wrappedButtons || 0) > 0) {
                score -= 10;
                issues.push(`${tag}: ${m.wrappedButtons} tombol berlabel pendek membungkus menjadi >=2 baris (indikasi lebar tombol/teks tidak responsif).`);
            }
            if ((m.whiteBoxStickers || 0) > 0) {
                score -= 10;
                issues.push(`${tag}: ${m.whiteBoxStickers} ikon/stiker PNG memiliki background kotak putih solid menempel di atas tile berwarna (wajib PNG alpha transparan).`);
            }
            if ((m.blankTargetProofLinks || 0) > 0) {
                score -= 5;
                issues.push(`${tag}: ${m.blankTargetProofLinks} link foto bukti di Admin masih memakai target="_blank" alih-alih Lightbox Modal.`);
            }
            if ((m.rawEmojiNodes || 0) > 0) {
                score -= 8;
                issues.push(`${tag}: Masih memakai emoji mentah sebagai ikon UI (${m.rawEmojiNodes} tempat).`);
            }
            if ((m.maxRepeatedImg || 0) >= 4) {
                score -= 10;
                issues.push(`${tag}: Gambar placeholder kembar dipakai berulang (${m.maxRepeatedImg}x).`);
            }
            if (m.blankPageSuspected || m.frozenCanvasSuspected) {
                score -= 35;
                issues.push(`${tag}: Halaman tampak kosong/membeku di loading screen.`);
            }
            if (m.lacksCustomFont) {
                score -= 8;
                issues.push(`${tag}: Tipografi masih font sistem mentah tanpa webfont modern terpasang.`);
            }
            if (p.route === '/' && m.lacksHeroVisualMedia) {
                score -= 14;
                issues.push(`${tag}: Beranda web tidak memiliki aset visual hero/ilustrasi/foto nyata >=80px (terkesan template teks polos).`);
            }
            if (m.hasPlaceholderLorem) {
                score -= 15;
                issues.push(`${tag}: Masih ada teks placeholder/Lorem Ipsum.`);
            }
            if (m.hasAiSlopCopy) {
                score -= 12;
                issues.push(`${tag}: Terdeteksi copywriting AI slop atau nama dummy klise ('John Doe'/'Solusi All-in-One Revolusioner').`);
            }
            if (m.wireframeHeavySuspected) {
                score -= 10;
                issues.push(`${tag}: Dominan kotak border tipis tanpa elevasi shadow (terasa wireframe 2024).`);
            }
            if (p.route && !/^\/(?:login|masuk|register|daftar)?$/i.test(p.route) && /^\/(?:login|masuk)$/i.test(String(m.finalPath || ''))) {
                score -= 12;
                issues.push(`${tag}: Route terproteksi redirect ke ${m.finalPath} — halaman Admin/Pelanggan belum teraudit dalam keadaan login!`);
            }
        }
    }

    const baseFont = pagesReport[0]?.desktop?.styleSignature?.font;
    if (baseFont) {
        const fontDiffPage = pagesReport.find(p => p.desktop?.styleSignature?.font && p.desktop.styleSignature.font !== baseFont);
        if (fontDiffPage) {
            score -= 8;
            issues.push(`Inkonsistensi font antarhalaman: ${fontDiffPage.route} memakai "${fontDiffPage.desktop.styleSignature.font}" vs beranda "${baseFont}".`);
        }
    }

    return {
        auto_visual_score: Math.max(0, Math.min(100, score)),
        auto_issues: [...new Set(issues)],
    };
}

async function runAudit() {
    const args = parseArgs(process.argv);
    const workspace = path.resolve(args.workspace || process.cwd());
    const outDir = path.resolve(workspace, args.out || 'docs/audit-ui');
    fs.mkdirSync(outDir, { recursive: true });

    const target = String(args.target || 'auto').toLowerCase();
    let serverProc = null;
    let apiProc = null;
    let baseUrl = args.url ? args.url.replace(/\/+$/, '') : '';
    let chromeProc = null;
    let cdp = null;
    let isFlutterWeb = false;
    let userDataDir = fs.mkdtempSync('/tmp/kantor-ui-audit-');
    const spaRouterPath = path.join(userDataDir, 'spa-router.php');
    fs.writeFileSync(
        spaRouterPath,
        `<?php
$docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? getcwd())) ?: (string) ($_SERVER['DOCUMENT_ROOT'] ?? getcwd());
$uri = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$cleanRel = ltrim($uri, '/');
$candidate = $docRoot . ($cleanRel !== '' ? '/' . $cleanRel : '');
$realCandidate = realpath($candidate);
if ($cleanRel !== '' && $realCandidate !== false && str_starts_with($realCandidate, $docRoot) && is_file($realCandidate)) return false;
if ($cleanRel !== '' && is_dir($candidate) && (is_file($candidate . '/index.html') || is_file($candidate . '/index.php'))) return false;
$ext = strtolower(pathinfo($cleanRel, PATHINFO_EXTENSION));
if ($ext !== '' && !in_array($ext, ['html', 'htm', 'php'], true)) return false;
if (is_file($docRoot . '/index.html')) { header('Content-Type: text/html; charset=UTF-8'); readfile($docRoot . '/index.html'); return true; }
if (is_file($docRoot . '/index.php')) { require $docRoot . '/index.php'; return true; }
return false;
`
    );

    try {
        if (!baseUrl) {
            const port = await getFreePort(18910);
            const launch = detectLaunchCommand(workspace, port, target, spaRouterPath);
            if (!launch) {
                console.log(JSON.stringify({ ok: false, error: 'Tidak terdeteksi entry point web untuk dijalankan otomatis.' }));
                process.exit(1);
            }
            isFlutterWeb = Boolean(launch.isFlutterWeb);
            serverProc = spawn(launch.cmd, launch.args, {
                cwd: launch.cwd,
                env: launch.env || process.env,
                stdio: 'ignore',
                detached: false,
            });
            baseUrl = `http://127.0.0.1:${port}`;
            if (isFlutterWeb) {
                const apiPort = await getFreePort(port + 1);
                const apiLaunch = findApiServerCommand(workspace, apiPort);
                if (apiLaunch) {
                    apiProc = spawn(apiLaunch.cmd, apiLaunch.args, {
                        cwd: apiLaunch.cwd,
                        env: apiLaunch.env || process.env,
                        stdio: 'ignore',
                        detached: false,
                    });
                    await waitForHttp(`http://127.0.0.1:${apiPort}`, 10000);
                    baseUrl = `${baseUrl}/?api_base_url=${encodeURIComponent(`http://127.0.0.1:${apiPort}`)}`;
                }
            }
            const up = await waitForHttp(`http://127.0.0.1:${port}`, 15000);
            if (!up) {
                console.log(JSON.stringify({ ok: false, error: `Server lokal tidak merespons di ${baseUrl}` }));
                process.exit(1);
            }
        }

        const cdpPort = await getFreePort(19222);
        chromeProc = spawn(
            findChromeBinary(),
            [
                '--headless=new',
                '--disable-gpu',
                '--use-gl=angle',
                '--use-angle=swiftshader-webgl',
                '--enable-webgl',
                '--ignore-gpu-blocklist',
                '--no-sandbox',
                '--no-first-run',
                '--no-default-browser-check',
                '--remote-allow-origins=*',
                `--remote-debugging-port=${cdpPort}`,
                `--user-data-dir=${userDataDir}`,
                'about:blank',
            ],
            { stdio: 'ignore' }
        );

        let wsUrl = '';
        for (let i = 0; i < 45; i++) {
            try {
                const res = await fetch(`http://127.0.0.1:${cdpPort}/json`);
                const pages = await res.json();
                const page = pages.find((p) => p.type === 'page') || pages[0];
                if (page?.webSocketDebuggerUrl) {
                    wsUrl = page.webSocketDebuggerUrl;
                    break;
                }
            } catch { }
            await new Promise((r) => setTimeout(r, 120));
        }
        if (!wsUrl) throw new Error('Gagal terhubung ke Chrome CDP.');

        cdp = new CdpClient(wsUrl);
        await cdp.send('Page.enable');
        await cdp.send('Runtime.enable');
        await cdp.send('Network.enable');

        const discovered = isFlutterWeb ? [''] : discoverStaticRoutes(workspace);
        const protectedPattern = /^\/(?:admin|dashboard|pesan|pesanan|alamat|courier|mitra|profile|orders|settings|wallet)/i;
        const publicQueue = isFlutterWeb ? [''] : discovered.filter((r) => !protectedPattern.test(r));
        const protectedQueue = isFlutterWeb ? [] : discovered.filter((r) => protectedPattern.test(r));
        const queue = [...publicQueue, ...protectedQueue];
        const visited = new Set();
        const pagesReport = [];
        const consoleErrors = [];
        const failedRequests = [];
        const headerIssues = new Set();
        const seedCreds = !isFlutterWeb ? discoverSeedCredentials(workspace, args) : null;
        let loggedInForProtected = false;

        cdp.ws.addEventListener('message', (evt) => {
            const msg = JSON.parse(String(evt.data));
            if (msg.method === 'Runtime.exceptionThrown') {
                consoleErrors.push(msg.params?.exceptionDetails?.text || 'JS Exception');
            }
            if (msg.method === 'Network.responseReceived') {
                const resp = msg.params?.response;
                const status = resp?.status || 0;
                const respUrl = String(resp?.url || '');
                if (status >= 400) {
                    failedRequests.push(`${status} ${respUrl}`);
                }
                if (msg.params?.type === 'Document' && /^http:\/\/(?:localhost|127\.0\.0\.1)(?::\d+)?\//i.test(respUrl)) {
                    const rawHeaders = resp?.headers || {};
                    const hdrMap = Object.fromEntries(
                        Object.entries(rawHeaders).map(([k, v]) => [String(k).toLowerCase(), String(v || '')])
                    );
                    const csp = (hdrMap['content-security-policy'] || '').toLowerCase();
                    const xfo = (hdrMap['x-frame-options'] || '').toLowerCase();
                    if (csp.includes('upgrade-insecure-requests')) {
                        headerIssues.add(`Header CSP memuat 'upgrade-insecure-requests' pada HTTP lokal (${respUrl}) — Safari akan memblokir CSS/JS/gambar! Wajib set upgradeInsecureRequests: null & hsts: false di HTTP lokal.`);
                    }
                    if (xfo.includes('deny') || xfo.includes('sameorigin') || (csp.includes('frame-ancestors') && !csp.includes('localhost'))) {
                        headerIssues.add(`Header ${xfo ? 'X-Frame-Options' : 'CSP frame-ancestors'} memblokir iframe Live Preview pada ${respUrl} (wajib izinkan http://localhost:* dan xFrameOptions: false).`);
                    }
                }
            }
        });

        let idx = 0;
        while (queue.length > 0) {
            const routePath = queue.shift();
            if (visited.has(routePath)) continue;
            if (!isFlutterWeb && protectedPattern.test(routePath) && !loggedInForProtected) {
                loggedInForProtected = await attemptWebLogin(cdp, baseUrl, seedCreds);
            }
            visited.add(routePath);
            idx += 1;
            const slug = routePath === '/' || routePath === ''
                ? (isFlutterWeb ? 'flutter-entry' : 'home')
                : routePath.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '');

            const pageEntry = { route: routePath, desktop: null, tablet: null, landscape: null, mobile: null };
            const viewports = isFlutterWeb
                ? [
                    { key: 'mobile', width: 390, height: 844, mobile: true },
                    { key: 'landscape', width: 844, height: 390, mobile: true },
                    { key: 'desktop', width: 1280, height: 800, mobile: false },
                ]
                : [
                    { key: 'desktop', width: 1440, height: 900, mobile: false },
                    { key: 'tablet', width: 1024, height: 768, mobile: false },
                    { key: 'mobile', width: 390, height: 844, mobile: true },
                ];

            for (const vp of viewports) {
                await cdp.send('Emulation.setDeviceMetricsOverride', {
                    width: vp.width,
                    height: vp.height,
                    deviceScaleFactor: 1,
                    mobile: vp.mobile,
                });
                await cdp.send('Page.navigate', { url: `${baseUrl}${routePath}` });
                if (isFlutterWeb) {
                    const deadline = Date.now() + 9000;
                    while (Date.now() < deadline) {
                        const readyRes = await cdp.send('Runtime.evaluate', {
                            expression: `(() => {
                                const glass = document.querySelector('flt-glass-pane');
                                const canvas = document.querySelector('canvas');
                                const cRect = canvas ? canvas.getBoundingClientRect() : null;
                                return Boolean(glass && cRect && cRect.width > 50 && cRect.height > 50);
                            })()`,
                            returnByValue: true,
                        });
                        if (readyRes?.result?.value) break;
                        await new Promise((r) => setTimeout(r, 250));
                    }
                    await new Promise((r) => setTimeout(r, 1200));
                    await cdp.send('Runtime.evaluate', {
                        expression: `document.querySelector('flt-semantics-placeholder')?.click();`,
                        returnByValue: true,
                    });
                    await new Promise((r) => setTimeout(r, 300));
                } else {
                    const settledDeadline = Date.now() + 2600;
                    await new Promise((r) => setTimeout(r, 220));
                    while (Date.now() < settledDeadline) {
                        const readyState = await cdp.send('Runtime.evaluate', {
                            expression: `(() => {
                                const docReady = document.readyState === 'complete';
                                const imgs = Array.from(document.images || []);
                                const imgsDone = imgs.every((im) => im.complete);
                                const fontsReady = !document.fonts || document.fonts.status === 'loaded';
                                return docReady && imgsDone && fontsReady;
                            })()`,
                            returnByValue: true,
                        });
                        if (readyState?.result?.value) break;
                        await new Promise((r) => setTimeout(r, 80));
                    }
                    await new Promise((r) => setTimeout(r, 120));
                }

                const evalRes = await cdp.send('Runtime.evaluate', {
                    expression: INSPECT_EXPR,
                    returnByValue: true,
                });
                const metrics = evalRes?.result?.value || {};
                pageEntry[vp.key] = metrics;

                if (!isFlutterWeb && vp.key === 'desktop' && Array.isArray(metrics.discoveredLinks)) {
                    for (const l of metrics.discoveredLinks) {
                        if (!visited.has(l) && !queue.includes(l)) queue.push(l);
                    }
                }

                if (vp.key === 'desktop' || vp.key === 'mobile' || idx <= 10) {
                    const shot = await cdp.send('Page.captureScreenshot', {
                        format: 'png',
                        captureBeyondViewport: !isFlutterWeb,
                    });
                    if (shot?.data) {
                        const file = isFlutterWeb
                            ? `mobile-app-${vp.key}-entry.png`
                            : `${vp.key}-${String(idx).padStart(2, '0')}-${slug}.png`;
                        const buf = Buffer.from(shot.data, 'base64');
                        fs.writeFileSync(path.join(outDir, file), buf);
                        pageEntry[`${vp.key}_screenshot`] = path.join(args.out || 'docs/audit-ui', file);
                        if (isFlutterWeb && vp.key === 'desktop' && buf.length < 12000) {
                            pageEntry[vp.key].frozenCanvasSuspected = true;
                        }
                    }
                }
            }
            pagesReport.push(pageEntry);
        }

        const evalQuality = evaluatePageQuality(pagesReport, [...new Set(consoleErrors)], [...new Set(failedRequests)], [...headerIssues]);
        let mobileExploration = null;
        if (isFlutterWeb) {
            mobileExploration = await exploreFlutterMobileFlow(cdp, baseUrl, workspace, outDir);
            const existingMobilePngs = fs.existsSync(outDir)
                ? fs.readdirSync(outDir).filter((f) => /^mobile-app-.*\.png$/i.test(f))
                : [];
            const distinctScreens = mobileExploration.distinctScreens || 0;
            if (distinctScreens < 4 && existingMobilePngs.length < 8) {
                evalQuality.auto_visual_score = Math.max(0, evalQuality.auto_visual_score - 15);
                evalQuality.auto_issues.push(`Live Mobile baru berpindah ke ${distinctScreens} layar unik (<4) — tab/navigasi atau form Mobile belum terekplorasi penuh.`);
            }
            const mobileLibDir = fs.existsSync(path.join(workspace, 'mobile-app', 'lib'))
                ? path.join(workspace, 'mobile-app', 'lib')
                : path.join(workspace, 'lib');
            const hasMultiStepDart = fs.existsSync(mobileLibDir) && walkFilesQuickDart(mobileLibDir);
            if (hasMultiStepDart && !mobileExploration.formSteps.includes('step2')) {
                evalQuality.auto_visual_score = Math.max(0, evalQuality.auto_visual_score - 15);
                evalQuality.auto_issues.push('Form multi-step Mobile (Step 2 / Step 3) gagal dimasuki/diverifikasi saat eksplorasi live — wajib audit & potret Step 1 -> Step 2 -> Step 3!');
            }
            if ((mobileExploration.unchangedTaps || []).length >= 2) {
                evalQuality.auto_visual_score = Math.max(0, evalQuality.auto_visual_score - 10);
                evalQuality.auto_issues.push(`Tombol/tab Mobile berikut tidak merespons berpindah layar saat ditap: ${mobileExploration.unchangedTaps.join(', ')}.`);
            }
            const flutterWebDir = findFlutterWebDir(workspace);
            const bsPath = flutterWebDir ? path.join(flutterWebDir, 'flutter_bootstrap.js') : null;
            if (bsPath && fs.existsSync(bsPath)) {
                const bsTxt = fs.readFileSync(bsPath, 'utf8');
                const usesLocalCk = /"useLocalCanvasKit"\s*:\s*true/.test(bsTxt) && fs.existsSync(path.join(flutterWebDir, 'canvaskit'));
                if (!usesLocalCk && /gstatic\.com\/flutter-canvaskit/.test(bsTxt)) {
                    evalQuality.auto_visual_score = Math.max(0, evalQuality.auto_visual_score - 20);
                    evalQuality.auto_issues.push('Flutter Web build masih memuat CanvasKit dari gstatic.com (wajib --no-web-resources-cdn agar tidak macet di Safari/offline).');
                }
            }
        }
        const summary = {
            ok: true,
            mode: isFlutterWeb ? 'flutter_web_mobile' : 'web_app',
            base_url: baseUrl,
            audited_routes: pagesReport.length,
            auto_visual_score: evalQuality.auto_visual_score,
            auto_issues: evalQuality.auto_issues,
            mobile_auto_screenshots: mobileExploration?.captured || [],
            mobile_form_steps_captured: mobileExploration?.formSteps || [],
            console_errors: [...new Set(consoleErrors)],
            failed_requests: [...new Set(failedRequests)],
            pages: pagesReport,
        };
        const summaryFile = isFlutterWeb && target === 'mobile' ? 'mobile-live-summary.json' : 'summary.json';
        fs.writeFileSync(path.join(outDir, summaryFile), JSON.stringify(summary, null, 2));
        console.log(JSON.stringify(summary, null, 2));
    } finally {
        if (cdp) cdp.close();
        if (chromeProc) try { chromeProc.kill('SIGKILL'); } catch { }
        if (serverProc) try { serverProc.kill('SIGTERM'); } catch { }
        if (apiProc) try { apiProc.kill('SIGTERM'); } catch { }
        if (userDataDir) try { fs.rmSync(userDataDir, { recursive: true, force: true }); } catch { }
    }
}

runAudit().catch((err) => {
    console.error(JSON.stringify({ ok: false, error: err?.message || String(err) }));
    process.exit(1);
});
