#!/usr/bin/env node
/**
 * Fast 2.5-second Multi-Scene Visual Previewer for `docs/Scene3D.html` / `docs/Scene2D.html`.
 * Captures 1 crisp 1080x1920 JPEG at the midpoint of EVERY scene into `docs/qc-frames/scene-preview-1..N.jpg`
 * with ZERO audio synthesis and ZERO full MP4 encoding — letting Dito visually inspect & sculpt 3D detail before final render!
 */
import fs from 'node:fs';
import path from 'node:path';
import { pathToFileURL } from 'node:url';

const scriptDir = path.dirname(new URL(import.meta.url).pathname);
const remotionRendererPath = path.join(scriptDir, 'remotion-studio', 'node_modules', '@remotion', 'renderer', 'dist', 'index.js');
const localThreeBundlePath = path.join(scriptDir, 'three.bundle.js');
const kantor3dKitPath = path.join(scriptDir, 'kantor-3d-kit.js');
const localGsapBundlePath = path.join(scriptDir, 'gsap.bundle.js');

function parseArgs(argv) {
    const out = {};
    for (let i = 2; i < argv.length; i += 1) {
        const k = argv[i];
        if (k.startsWith('--')) {
            out[k.slice(2)] = argv[i + 1] && !argv[i + 1].startsWith('--') ? argv[++i] : '1';
        }
    }
    return out;
}

function resolveBrowserExecutable() {
    const cands = [
        process.env.CHROME_PATH || '',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser',
        '/usr/bin/google-chrome-stable',
        '/usr/bin/google-chrome',
        '/usr/bin/chromium-browser',
        '/usr/bin/chromium',
    ].filter(Boolean);
    return cands.find((p) => fs.existsSync(p)) || null;
}

async function main() {
    const args = parseArgs(process.argv);
    const ws = path.resolve(args.workspace || '.');
    const planPath = path.resolve(ws, args.plan || 'docs/UGC_VIDEO_PLAN.json');
    const plan = fs.existsSync(planPath) ? JSON.parse(fs.readFileSync(planPath, 'utf8')) : {};
    const htmlCandidate = args.html
        ? path.resolve(ws, args.html)
        : (fs.existsSync(path.join(ws, 'docs/Scene3D.html'))
            ? path.join(ws, 'docs/Scene3D.html')
            : path.join(ws, 'docs/Scene2D.html'));

    if (!fs.existsSync(htmlCandidate)) {
        throw new Error(`Scene HTML file not found: ${htmlCandidate}`);
    }

    const outDir = path.join(ws, 'docs', 'qc-frames');
    fs.mkdirSync(outDir, { recursive: true });

    const duration = Math.max(5, Number(plan.duration || 60));
    const scenes = Array.isArray(plan.scenes) && plan.scenes.length > 0 ? plan.scenes : [{ title: 'Scene 1' }];
    const timings = Array.isArray(plan.scene_timings) && plan.scene_timings.length === scenes.length
        ? plan.scene_timings
        : scenes.map((_, idx) => ({
            index: idx,
            start: (idx * duration) / scenes.length,
            end: ((idx + 1) * duration) / scenes.length,
            duration: duration / scenes.length,
        }));

    const threeBundleSrc = fs.existsSync(localThreeBundlePath) ? fs.readFileSync(localThreeBundlePath, 'utf8') : '';
    const kantor3dKitSrc = fs.existsSync(kantor3dKitPath) ? fs.readFileSync(kantor3dKitPath, 'utf8') : '';
    const gsapBundleSrc = fs.existsSync(localGsapBundlePath) ? fs.readFileSync(localGsapBundlePath, 'utf8') : '';

    const { ensureBrowser, openBrowser } = await import(pathToFileURL(remotionRendererPath).href);
    const browserExecutable = resolveBrowserExecutable();
    if (!browserExecutable) await ensureBrowser();

    const browser = await openBrowser('chrome', {
        chromiumOptions: { gl: 'angle', enableMultiProcessOnLinux: true },
        browserExecutable,
        logLevel: 'error',
        shouldDumpIo: false,
    });

    try {
        const page = await browser.newPage();
        await page.setViewport({ width: 1080, height: 1920, deviceScaleFactor: 1 });
        await page.evaluateOnNewDocument((bundleCode, kitCode, gsapCode, planObj) => {
            window.__HEADLESS_CAPTURE__ = true;
            window.__KANTOR_HUD__ = {
                style_key: planObj.style_key || '',
                genre: planObj.niche || '',
                content_type: planObj.content_type || 'animation_3d_code',
                subtitle_style: planObj.subtitle_style || 'karaoke_gold',
            };
            if (bundleCode && typeof window.THREE === 'undefined') (0, eval)(bundleCode);
            if (kitCode && typeof window.Kantor3D === 'undefined') (0, eval)(kitCode);
            if (gsapCode && typeof window.gsap === 'undefined') (0, eval)(gsapCode);
        }, threeBundleSrc, kantor3dKitSrc, gsapBundleSrc, plan);

        await page.goto({ url: pathToFileURL(htmlCandidate).href, timeout: 25000, options: { waitUntil: 'load' } });
        const cdp = page._client();
        const saved = [];
        const pageErrors = [];
        page.on('pageerror', (err) => pageErrors.push(String(err?.message || err)));
        const allLayoutIssues = [];

        for (let i = 0; i < scenes.length; i += 1) {
            const b = timings[i];
            const s = Number(b.start || 0);
            const e = Number(b.end || (s + 5));
            const d = Math.max(0.1, e - s);
            const midT = Number((s + d * 0.52).toFixed(3));
            const state = {
                t: midT,
                duration,
                progress: Math.min(1, midT / duration),
                sceneIndex: i,
                sceneCount: scenes.length,
                sceneStart: s,
                sceneEnd: e,
                sceneDuration: d,
                sceneLocalT: midT - s,
                sceneProgress: 0.52,
                sceneTimings: timings,
                sceneTitle: String(scenes[i]?.title || ''),
                sceneKicker: String(scenes[i]?.kicker || ''),
                sceneFacts: Array.isArray(scenes[i]?.facts) ? scenes[i].facts : [],
            };
            const frameIssues = await page.evaluate(async (ts, st, sceneNum) => {
                if (typeof window.renderAt === 'function') await window.renderAt(ts, st);
                const issues = [];
                const isVisible = (el) => {
                    let cur = el;
                    while (cur && cur.nodeType === 1) {
                        const cs = window.getComputedStyle(cur);
                        if (cs.display === 'none' || cs.visibility === 'hidden' || parseFloat(cs.opacity || '1') < 0.08) return false;
                        cur = cur.parentElement;
                    }
                    return true;
                };
                const textNodes = Array.from(document.querySelectorAll('svg text')).filter((t) => {
                    const txt = (t.textContent || '').trim();
                    if (!txt || !isVisible(t)) return false;
                    const r = t.getBoundingClientRect();
                    return r.width > 2 && r.height > 2 && r.bottom > 0 && r.top < 1920 && r.right > 0 && r.left < 1080;
                });
                const boxes = textNodes.map((t) => ({
                    el: t,
                    text: (t.textContent || '').trim().slice(0, 36),
                    r: t.getBoundingClientRect(),
                }));
                for (const item of boxes) {
                    const { el, text, r } = item;
                    const inWorld = Boolean(el.closest && el.closest('#world'));
                    const cy = (r.top + r.bottom) * 0.5;
                    const horizClip = r.left < 6 || r.right > 1074;
                    const vertClip = !inWorld && (r.top < 6 || r.bottom > 1914);
                    if (horizClip || vertClip || (inWorld && cy > 20 && cy < 1900 && (r.top < 2 || r.bottom > 1918))) {
                        issues.push(`Scene #${sceneNum}: Teks '${text}' terpotong tepi layar (${Math.round(r.left)}..${Math.round(r.right)}, ${Math.round(r.top)}..${Math.round(r.bottom)})`);
                    }
                    const parentG = el.parentElement;
                    if (parentG && parentG.tagName.toLowerCase() === 'g') {
                        const containerShapes = Array.from(parentG.children).filter((ch) => ch !== el && /^(rect|ellipse|circle)$/i.test(ch.tagName) && isVisible(ch));
                        if (containerShapes.length > 0) {
                            let bestBox = null;
                            for (const sh of containerShapes) {
                                const sr = sh.getBoundingClientRect();
                                if (sr.width >= 40 && sr.height >= 24 && sr.width <= 960 && sr.height <= 420) {
                                    const cx = (r.left + r.right) * 0.5;
                                    const cy = (r.top + r.bottom) * 0.5;
                                    if (cx >= sr.left - 12 && cx <= sr.right + 12 && cy >= sr.top - 12 && cy <= sr.bottom + 12) {
                                        bestBox = sr;
                                        break;
                                    }
                                }
                            }
                            if (bestBox) {
                                const ov = Math.max(bestBox.left - r.left, r.right - bestBox.right, bestBox.top - r.top, r.bottom - bestBox.bottom);
                                if (ov > 6) {
                                    issues.push(`Scene #${sceneNum}: Teks '${text}' meluber ${Math.round(ov)}px keluar kotak/kartu wadahnya`);
                                }
                            }
                        }
                    }
                }
                for (let a = 0; a < boxes.length; a += 1) {
                    for (let bIdx = a + 1; bIdx < boxes.length; bIdx += 1) {
                        const ra = boxes[a].r;
                        const rb = boxes[bIdx].r;
                        const ix = Math.max(0, Math.min(ra.right, rb.right) - Math.max(ra.left, rb.left));
                        const iy = Math.max(0, Math.min(ra.bottom, rb.bottom) - Math.max(ra.top, rb.top));
                        const minArea = Math.min(ra.width * ra.height, rb.width * rb.height);
                        if (ix > 4 && iy > 4 && minArea > 0 && (ix * iy) / minArea > 0.16) {
                            issues.push(`Scene #${sceneNum}: Teks '${boxes[a].text}' bertabrakan dengan '${boxes[bIdx].text}'`);
                        }
                    }
                }
                return issues.slice(0, 6);
            }, midT, state, i + 1);

            if (Array.isArray(frameIssues) && frameIssues.length > 0) {
                allLayoutIssues.push(...frameIssues);
            }

            const shot = await cdp.send('Page.captureScreenshot', {
                format: 'jpeg',
                quality: 90,
                fromSurface: true,
                clip: { x: 0, y: 0, width: 1080, height: 1920, scale: 1 },
            });
            const b64 = shot?.value?.data ?? shot?.data;
            const outFile = path.join(outDir, `scene-preview-${i + 1}.jpg`);
            fs.writeFileSync(outFile, Buffer.from(b64, 'base64'));
            saved.push({
                scene: i + 1,
                timestamp_sec: midT,
                title: String(scenes[i]?.title || ''),
                file: path.relative(ws, outFile),
                layout_issues: frameIssues || [],
            });
        }

        console.log(JSON.stringify({
            ok: true,
            scene_count: saved.length,
            page_errors: pageErrors,
            layout_issues: allLayoutIssues,
            previews: saved,
        }, null, 2));
    } finally {
        await browser.close();
    }
}

main().catch((err) => {
    console.error(err?.stack || String(err));
    process.exit(1);
});
