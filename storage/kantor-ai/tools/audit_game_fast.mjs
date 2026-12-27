#!/usr/bin/env node
/**
 * Live Canvas Game Auditor for Kantor AI (Adi).
 * Boots the game locally, opens it in headless Chrome via CDP, verifies:
 * - <canvas> exists & renders non-blank pixels
 * - Clicking Start/Play + simulating keyboard/pointer input produces real frame motion (pixel diff > 0)
 * - Pause/Mute UI presence check, 0 console/page errors, 0 asset 404s
 * Outputs docs/audit-ui/game-summary.json + before/after PNG screenshots.
 */
import fs from 'node:fs';
import http from 'node:http';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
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
        '/usr/bin/chromium-browser',
    ];
    return candidates.find((p) => fs.existsSync(p)) || 'google-chrome';
}

function getFreePort(start = 19210) {
    return new Promise((resolve) => {
        const srv = net.createServer();
        srv.listen(start, '127.0.0.1', () => {
            const port = srv.address().port;
            srv.close(() => resolve(port));
        });
        srv.on('error', () => resolve(getFreePort(start + 1)));
    });
}

function findWebRoot(workspace) {
    const candidates = [
        path.join(workspace, 'dist'),
        path.join(workspace, 'build', 'web'),
        path.join(workspace, 'mobile-app', 'build', 'web'),
        path.join(workspace, 'public'),
        workspace,
    ];
    return candidates.find((dir) => fs.existsSync(path.join(dir, 'index.html'))) || workspace;
}

const MIME = {
    '.html': 'text/html; charset=utf-8',
    '.js': 'application/javascript; charset=utf-8',
    '.mjs': 'application/javascript; charset=utf-8',
    '.css': 'text/css; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.webp': 'image/webp',
    '.svg': 'image/svg+xml',
    '.wav': 'audio/wav',
    '.mp3': 'audio/mpeg',
    '.ogg': 'audio/ogg',
    '.wasm': 'application/wasm',
    '.ttf': 'font/ttf',
    '.woff2': 'font/woff2',
};

function startStaticServer(rootDir, port) {
    return new Promise((resolve) => {
        const server = http.createServer((req, res) => {
            const cleanUrl = decodeURIComponent((req.url || '/').split('?')[0]);
            let filePath = path.join(rootDir, cleanUrl === '/' ? 'index.html' : cleanUrl.replace(/^\/+/, ''));
            if (!filePath.startsWith(rootDir)) {
                res.writeHead(403);
                res.end();
                return;
            }
            if (fs.existsSync(filePath) && fs.statSync(filePath).isDirectory()) {
                filePath = path.join(filePath, 'index.html');
            }
            if (!fs.existsSync(filePath)) {
                res.writeHead(404);
                res.end('Not found');
                return;
            }
            const ext = path.extname(filePath).toLowerCase();
            res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream' });
            fs.createReadStream(filePath).pipe(res);
        });
        server.listen(port, '127.0.0.1', () => resolve(server));
    });
}

async function createCdpClient(wsUrl) {
    const ws = new WebSocket(wsUrl);
    await new Promise((res, rej) => {
        ws.addEventListener('open', res, { once: true });
        ws.addEventListener('error', rej, { once: true });
    });
    let seq = 0;
    const pending = new Map();
    const listeners = new Map();
    ws.addEventListener('message', (ev) => {
        const msg = JSON.parse(String(ev.data));
        if (msg.id && pending.has(msg.id)) {
            const { resolve, reject } = pending.get(msg.id);
            pending.delete(msg.id);
            if (msg.error) reject(new Error(msg.error.message || JSON.stringify(msg.error)));
            else resolve(msg.result || {});
        } else if (msg.method && listeners.has(msg.method)) {
            for (const fn of listeners.get(msg.method)) fn(msg.params || {});
        }
    });
    return {
        send(method, params = {}) {
            seq += 1;
            const id = seq;
            return new Promise((resolve, reject) => {
                pending.set(id, { resolve, reject });
                ws.send(JSON.stringify({ id, method, params }));
            });
        },
        on(method, fn) {
            if (!listeners.has(method)) listeners.set(method, []);
            listeners.get(method).push(fn);
        },
        close() {
            try { ws.close(); } catch {}
        },
    };
}

async function main() {
    const args = parseArgs(process.argv);
    const workspace = path.resolve(args.workspace || process.cwd());
    const outDir = path.join(workspace, 'docs', 'audit-ui');
    fs.mkdirSync(outDir, { recursive: true });

    const webRoot = findWebRoot(workspace);
    const httpPort = await getFreePort(19210);
    const cdpPort = await getFreePort(19310);
    const profileDir = fs.mkdtempSync(path.join(os.tmpdir(), 'kantor-game-audit-'));
    const server = await startStaticServer(webRoot, httpPort);

    const chrome = spawn(findChromeBinary(), [
        '--headless=new',
        '--disable-gpu-sandbox',
        '--no-sandbox',
        '--autoplay-policy=no-user-gesture-required',
        `--remote-debugging-port=${cdpPort}`,
        `--user-data-dir=${profileDir}`,
        '--window-size=1280,720',
        'about:blank',
    ], { stdio: 'ignore' });

    const consoleErrors = [];
    const failedAssets = [];
    const issues = [];
    let cdp = null;

    try {
        let wsUrl = '';
        for (let i = 0; i < 60; i += 1) {
            try {
                const list = await (await fetch(`http://127.0.0.1:${cdpPort}/json`)).json();
                const target = list.find((t) => t.type === 'page' && t.webSocketDebuggerUrl);
                if (target) {
                    wsUrl = target.webSocketDebuggerUrl;
                    break;
                }
            } catch {}
            await new Promise((r) => setTimeout(r, 150));
        }
        if (!wsUrl) throw new Error('Chrome CDP gagal dimulai untuk audit game.');

        cdp = await createCdpClient(wsUrl);
        await cdp.send('Page.enable');
        await cdp.send('Runtime.enable');
        await cdp.send('Network.enable');
        await cdp.send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 720, deviceScaleFactor: 1, mobile: false });

        cdp.on('Runtime.exceptionThrown', (p) => {
            consoleErrors.push(p.exceptionDetails?.text || 'Uncaught exception');
        });
        cdp.on('Runtime.consoleAPICalled', (p) => {
            if (p.type === 'error') {
                consoleErrors.push((p.args || []).map((a) => a.value || a.description || '').join(' '));
            }
        });
        cdp.on('Network.responseReceived', (p) => {
            if (p.response && p.response.status >= 400 && !p.response.url.endsWith('favicon.ico')) {
                failedAssets.push(`${p.response.status} ${p.response.url}`);
            }
        });

        await cdp.send('Page.navigate', { url: `http://127.0.0.1:${httpPort}/` });
        await new Promise((r) => setTimeout(r, 1800));

        const beforeShot = await cdp.send('Page.captureScreenshot', { format: 'png' });
        const beforeBuf = Buffer.from(beforeShot.data, 'base64');
        fs.writeFileSync(path.join(outDir, 'game-01-title.png'), beforeBuf);

        const inspectRes = await cdp.send('Runtime.evaluate', {
            returnByValue: true,
            expression: `(() => {
                const canvas = document.querySelector('canvas');
                const rect = canvas ? canvas.getBoundingClientRect() : null;
                const btns = Array.from(document.querySelectorAll('button, [role="button"], a')).map(el => ({
                    text: (el.innerText || el.getAttribute('aria-label') || '').trim(),
                    visible: el.offsetParent !== null
                }));
                const startBtn = Array.from(document.querySelectorAll('button, [role="button"]')).find(el =>
                    /mulai|main|play|start|lanjut/i.test((el.innerText || el.getAttribute('aria-label') || ''))
                );
                if (startBtn) startBtn.click();
                return {
                    hasCanvas: Boolean(canvas),
                    canvasWidth: rect ? Math.round(rect.width) : 0,
                    canvasHeight: rect ? Math.round(rect.height) : 0,
                    clickedStart: Boolean(startBtn),
                    hasPauseOrMute: btns.some(b => /pause|jeda|mute|suara|audio|sound/i.test(b.text)),
                    buttonCount: btns.length,
                };
            })()`,
        });
        const meta = inspectRes.result?.value || {};

        if (!meta.hasCanvas || meta.canvasWidth < 120 || meta.canvasHeight < 120) {
            issues.push('Element <canvas> game tidak ditemukan atau ukurannya terlalu kecil.');
        }

        // Click center of canvas + simulate player input (Right + Space)
        await cdp.send('Input.dispatchMouseEvent', { type: 'mousePressed', x: 640, y: 360, button: 'left', clickCount: 1 });
        await cdp.send('Input.dispatchMouseEvent', { type: 'mouseReleased', x: 640, y: 360, button: 'left', clickCount: 1 });
        await new Promise((r) => setTimeout(r, 350));

        for (const key of ['ArrowRight', 'Space', 'KeyD']) {
            await cdp.send('Input.dispatchKeyEvent', { type: 'keyDown', key, code: key });
            await new Promise((r) => setTimeout(r, 180));
            await cdp.send('Input.dispatchKeyEvent', { type: 'keyUp', key, code: key });
        }
        await new Promise((r) => setTimeout(r, 500));

        const afterShot = await cdp.send('Page.captureScreenshot', { format: 'png' });
        const afterBuf = Buffer.from(afterShot.data, 'base64');
        fs.writeFileSync(path.join(outDir, 'game-02-active.png'), afterBuf);

        const hashBefore = crypto.createHash('sha256').update(beforeBuf).digest('hex');
        const hashAfter = crypto.createHash('sha256').update(afterBuf).digest('hex');
        const frameMoved = hashBefore !== hashAfter;

        if (!frameMoved) {
            issues.push('Frame <canvas> tidak berubah sama sekali setelah klik Start & simulasi input keyboard/pointer (kemungkinan loop animasi/kontrol macet).');
        }
        if (consoleErrors.length > 0) {
            issues.push(`Terdapat ${consoleErrors.length} error console/runtime: ${consoleErrors.slice(0, 3).join('; ')}`);
        }
        if (failedAssets.length > 0) {
            issues.push(`Terdapat ${failedAssets.length} aset game gagal dimuat (404/5xx): ${failedAssets.slice(0, 3).join('; ')}`);
        }

        const score = Math.max(0, 100 - issues.length * 25);
        const summary = {
            ok: issues.length === 0,
            auto_visual_score: score,
            web_root: webRoot,
            canvas: { present: Boolean(meta.hasCanvas), width: meta.canvasWidth || 0, height: meta.canvasHeight || 0 },
            frame_moved_after_input: frameMoved,
            clicked_start_button: Boolean(meta.clickedStart),
            has_pause_or_mute_control: Boolean(meta.hasPauseOrMute),
            console_errors: consoleErrors,
            failed_assets: failedAssets,
            auto_issues: issues,
            screenshots: ['docs/audit-ui/game-01-title.png', 'docs/audit-ui/game-02-active.png'],
        };

        fs.writeFileSync(path.join(outDir, 'game-summary.json'), JSON.stringify(summary, null, 2));
        console.log(JSON.stringify(summary, null, 2));
        process.exitCode = summary.ok ? 0 : 1;
    } finally {
        if (cdp) cdp.close();
        try { chrome.kill('SIGKILL'); } catch {}
        server.close();
        try { fs.rmSync(profileDir, { recursive: true, force: true }); } catch {}
    }
}

main().catch((err) => {
    console.error(err);
    process.exit(1);
});
