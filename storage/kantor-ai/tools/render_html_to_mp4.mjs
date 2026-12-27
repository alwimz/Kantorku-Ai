#!/usr/bin/env node
/**
 * Generic Deterministic HTML + Three.js (`window.renderAt(t, state)`) -> MP4 Exporter.
 * Features:
 * - Pre-injects local bundled `window.THREE` (offline, zero CDN failures).
 * - Cross-platform Chrome/Chromium resolution (macOS + Linux).
 * - Parallel Multi-Tab Frame Sharding (`totalFrames >= 90` -> up to 4 parallel browser tabs)
 *   encoding directly with hardware `h264_videotoolbox` / `h264_nvenc` (fallback `libx264 -preset veryfast`).
 * - Overlays official Kantor AI HUD (`--hud-json`): top segmented progress bar synced to `scene_timings`,
 *   top-right side-by-side circular logo + brand text watermark lockup, and bottom karaoke subtitles.
 */
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { execFileSync, spawn } from 'node:child_process';
import { fileURLToPath, pathToFileURL } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const remotionRendererPath = path.join(__dirname, 'remotion-studio', 'node_modules', '@remotion', 'renderer', 'dist', 'index.js');
const localThreeBundlePath = path.join(__dirname, 'three.bundle.js');
const kantor3dKitPath = path.join(__dirname, 'kantor-3d-kit.js');
const localGsapBundlePath = path.join(__dirname, 'gsap.bundle.js');
const localGeoAtlasPath = path.join(__dirname, 'geo-atlas-kit.js');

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

function findFfmpegBin() {
    const localAppData = process.env.LOCALAPPDATA || '';
    const candidates = [
        process.env.FFMPEG_PATH || '',
        ...(process.platform === 'win32'
            ? [
                localAppData ? path.join(localAppData, 'Microsoft', 'WinGet', 'Links', 'ffmpeg.exe') : '',
                'C:\\ffmpeg\\bin\\ffmpeg.exe',
                'C:\\Program Files\\ffmpeg\\bin\\ffmpeg.exe',
            ]
            : ['/opt/homebrew/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/usr/bin/ffmpeg']),
        'ffmpeg',
    ].filter(Boolean);
    return candidates.find((p) => p === 'ffmpeg' || fs.existsSync(p)) || 'ffmpeg';
}

function detectFastH264Args(ffmpegBin) {
    const candidates = [];
    if (process.platform === 'darwin') {
        candidates.push(['-c:v', 'h264_videotoolbox', '-b:v', '8M', '-allow_sw', '1', '-pix_fmt', 'yuv420p']);
    } else if (process.platform === 'win32') {
        candidates.push(['-c:v', 'h264_nvenc', '-preset', 'p4', '-b:v', '8M', '-pix_fmt', 'yuv420p']);
        // Windows MediaFoundation/QSV/AMF encoders frequently deadlock on long 1080p renders; opt-in only.
        if (process.env.KANTOR_ALLOW_WIN_HW_ENC === '1') {
            candidates.push(['-c:v', 'h264_qsv', '-preset', 'veryfast', '-b:v', '8M', '-pix_fmt', 'yuv420p']);
            candidates.push(['-c:v', 'h264_amf', '-quality', 'speed', '-b:v', '8M', '-pix_fmt', 'yuv420p']);
            candidates.push(['-c:v', 'h264_mf', '-b:v', '8M', '-pix_fmt', 'yuv420p']);
        }
    } else {
        candidates.push(['-c:v', 'h264_nvenc', '-preset', 'p4', '-b:v', '8M', '-pix_fmt', 'yuv420p']);
    }

    for (const encArgs of candidates) {
        try {
            execFileSync(
                ffmpegBin,
                [
                    '-hide_banner',
                    '-loglevel', 'error',
                    '-f', 'lavfi',
                    '-i', 'color=c=black:s=256x256:r=30',
                    '-frames:v', '1',
                    ...encArgs,
                    '-f', 'null',
                    '-',
                ],
                { stdio: 'pipe', timeout: 5000 }
            );
            return encArgs;
        } catch {
            // Try next candidate
        }
    }
    const swPreset = process.platform === 'win32' ? 'superfast' : 'veryfast';
    return ['-c:v', 'libx264', '-preset', swPreset, '-crf', '20', '-pix_fmt', 'yuv420p'];
}

function resolveBrowserExecutable() {
    const localAppData = process.env.LOCALAPPDATA || '';
    const chromeCandidates = [
        process.env.CHROME_PATH || '',
        ...(process.platform === 'win32'
            ? [
                'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
                localAppData ? path.join(localAppData, 'Google', 'Chrome', 'Application', 'chrome.exe') : '',
                'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
                'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            ]
            : [
                '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
                '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser',
                '/usr/bin/google-chrome-stable',
                '/usr/bin/google-chrome',
                '/usr/bin/chromium-browser',
                '/usr/bin/chromium',
            ]),
    ].filter(Boolean);
    return chromeCandidates.find((p) => fs.existsSync(p)) || null;
}

async function openInitializedPage(browser, { fileUrl, width, height, threeBundleSrc, kantor3dKitSrc, gsapBundleSrc, geoAtlasSrc, hudConfig, roundedFontDataUri }) {
    const page = await browser.newPage();
    await page.setViewport({ width, height, deviceScaleFactor: 1 });
    await page.evaluateOnNewDocument((bundleCode, kitCode, gsapCode, geoCode, hudObj, fontUri) => {
        window.__HEADLESS_CAPTURE__ = true;
        window.__KANTOR_HUD__ = hudObj || null;
        window.__KANTOR_ROUNDED_FONT_URI__ = fontUri || '';
        if (fontUri && typeof FontFace === 'function' && document.fonts) {
            try {
                const ff = new FontFace('KantorRounded', `url(${fontUri})`, { weight: '700 900' });
                ff.load().then((loaded) => document.fonts.add(loaded)).catch(() => {});
            } catch {}
        }
        if (bundleCode && typeof window.THREE === 'undefined') {
            try {
                (0, eval)(bundleCode);
            } catch (e) {
                console.error('Failed to pre-inject local THREE bundle:', e);
            }
        }
        if (kitCode && typeof window.Kantor3D === 'undefined') {
            try {
                (0, eval)(kitCode);
            } catch (e) {
                console.error('Failed to pre-inject Kantor3D kit:', e);
            }
        }
        if (gsapCode && typeof window.gsap === 'undefined') {
            try {
                (0, eval)(gsapCode);
            } catch (e) {
                console.error('Failed to pre-inject local GSAP bundle:', e);
            }
        }
        if (geoCode && typeof window.KantorGeoAtlas === 'undefined') {
            try {
                (0, eval)(geoCode);
            } catch (e) {
                console.error('Failed to pre-inject local GeoAtlas bundle:', e);
            }
        }
        if (hudObj && window.THREE?.WebGLRenderer) {
            window.THREE.WebGLRenderer = new Proxy(window.THREE.WebGLRenderer, {
                construct(Target, args, newTarget) {
                    const inst = Reflect.construct(Target, args, newTarget);
                    const origRender = inst.render.bind(inst);
                    const origClear = typeof inst.clear === 'function' ? inst.clear.bind(inst) : null;
                    let sawPerspectiveInFrame = false;
                    let autoStudioEnvTex = null;
                    let envAttempted = false;
                    const ensureStudioEnv = () => {
                        if (envAttempted) return autoStudioEnvTex;
                        envAttempted = true;
                        try {
                            if (typeof window.THREE.PMREMGenerator === 'function') {
                                const pmrem = new window.THREE.PMREMGenerator(inst);
                                const envScene = new window.THREE.Scene();
                                envScene.background = new window.THREE.Color(0x1b2b38);
                                const addPanel = (color, intensity, w, h, x, y, z, rx, ry) => {
                                    const m = new window.THREE.Mesh(
                                        new window.THREE.PlaneGeometry(w, h),
                                        new window.THREE.MeshBasicMaterial({ color: new window.THREE.Color(color).multiplyScalar(intensity), side: window.THREE.DoubleSide })
                                    );
                                    m.position.set(x, y, z);
                                    m.rotation.set(rx || 0, ry || 0, 0);
                                    envScene.add(m);
                                };
                                addPanel(0xfffbeb, 1.35, 10, 10, 4, 10.5, 4, Math.PI / 2, 0);
                                addPanel(0x7dd3fc, 1.45, 9, 12, -11, 4, 2, 0, Math.PI / 2);
                                addPanel(0xfde68a, 1.30, 9, 11, 11, 4.5, 3, 0, -Math.PI / 2);
                                addPanel(0x2dd4bf, 1.15, 11, 7, 0, 3, -11, 0, 0);
                                addPanel(0x1e293b, 0.55, 14, 14, 0, -10, 0, -Math.PI / 2, 0);
                                autoStudioEnvTex = pmrem.fromScene(envScene, 0.04).texture;
                                pmrem.dispose();
                            }
                        } catch {
                            autoStudioEnvTex = null;
                        }
                        return autoStudioEnvTex;
                    };
                    if (origClear) {
                        inst.clear = (...cArgs) => {
                            sawPerspectiveInFrame = false;
                            return origClear(...cArgs);
                        };
                    }
                    inst.render = (sc, cam, ...rArgs) => {
                        if (cam?.isPerspectiveCamera) {
                            sawPerspectiveInFrame = true;
                            if (sc && !sc.environment) {
                                const envTex = ensureStudioEnv();
                                if (envTex) sc.environment = envTex;
                            }
                        } else if (cam?.isOrthographicCamera && sawPerspectiveInFrame) {
                            return;
                        }
                        return origRender(sc, cam, ...rArgs);
                    };
                    return inst;
                },
            });
        }
    }, threeBundleSrc, kantor3dKitSrc, gsapBundleSrc, geoAtlasSrc, hudConfig, roundedFontDataUri);

    await page.goto({ url: fileUrl, timeout: 30000, options: { waitUntil: 'load' } });
    await page.evaluate(() => (document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve())).catch(() => {});

    const waitStart = Date.now();
    let hasRenderAt = false;
    while (Date.now() - waitStart < 15000) {
        hasRenderAt = await page.evaluate(() => typeof window.renderAt === 'function').catch(() => false);
        if (hasRenderAt) break;
        await new Promise((r) => setTimeout(r, 80));
    }
    if (!hasRenderAt) {
        throw new Error(`window.renderAt(t) was not registered in ${fileUrl}`);
    }
    return page;
}

async function injectHudAndStateHelper(page, hudConfig, duration) {
    await page.evaluate(async (cfg, totalDur) => {
        const rawScenes = Array.isArray(cfg?.scenes) && cfg.scenes.length > 0 ? cfg.scenes : null;
        const rawTimings = Array.isArray(cfg?.scene_timings) && cfg.scene_timings.length > 0 ? cfg.scene_timings : null;
        const scCount = rawScenes
            ? rawScenes.length
            : (rawTimings ? rawTimings.length : 1);
        const scenesArr = rawScenes || Array.from({ length: scCount }, () => ({ title: '', facts: [] }));

        const equalDur = totalDur / Math.max(1, scCount);
        const sceneBounds = [];
        for (let i = 0; i < scCount; i += 1) {
            const st = rawTimings && rawTimings[i] ? rawTimings[i] : null;
            if (st && Number.isFinite(Number(st.start)) && (Number.isFinite(Number(st.end)) || Number.isFinite(Number(st.duration)))) {
                const s = Math.max(0, Number(st.start));
                const e = Number.isFinite(Number(st.end)) ? Number(st.end) : (s + Math.max(0.05, Number(st.duration)));
                const d = Math.max(0.05, Number(st.duration || (e - s) || 0.05));
                sceneBounds.push({ index: i, start: s, end: Math.max(s + 0.05, e), duration: d });
            } else {
                const s = i * equalDur;
                const e = (i + 1) * equalDur;
                sceneBounds.push({ index: i, start: s, end: e, duration: Math.max(0.05, equalDur) });
            }
        }

        const computeSceneState = (t) => {
            let scIdx = scCount - 1;
            for (let i = 0; i < scCount; i += 1) {
                if (t < sceneBounds[i].end || i === scCount - 1) {
                    scIdx = i;
                    break;
                }
            }
            const b = sceneBounds[scIdx] || { start: 0, end: totalDur, duration: Math.max(0.05, totalDur) };
            const localT = Math.max(0, t - b.start);
            const prog = Math.max(0, Math.min(1, localT / Math.max(0.05, b.duration)));
            return {
                t,
                duration: totalDur,
                progress: Math.max(0, Math.min(1, t / Math.max(0.01, totalDur))),
                sceneIndex: scIdx,
                sceneCount: scCount,
                sceneStart: b.start,
                sceneEnd: b.end,
                sceneDuration: b.duration,
                sceneLocalT: localT,
                sceneProgress: prog,
                sceneTimings: sceneBounds,
                sceneTitle: String(scenesArr[scIdx]?.title || ''),
                sceneKicker: String(scenesArr[scIdx]?.kicker || ''),
                sceneFacts: Array.isArray(scenesArr[scIdx]?.facts) ? scenesArr[scIdx].facts : [],
            };
        };

        if (!cfg) {
            window.__updateKantorHud = computeSceneState;
            return;
        }

        const fontUri = window.__KANTOR_ROUNDED_FONT_URI__ || '';
        const styleHay = `${String(cfg.style_key || '')} ${String(cfg.genre || '')} ${String(cfg.content_type || '')} ${String(cfg.theme_accent || '')} ${String(cfg.subtitle_style || '')}`.toLowerCase();

        let fontStack = `"KantorRounded", "SF Pro Rounded", "Arial Rounded MT Bold", "Avenir Next", "Trebuchet MS", sans-serif`;
        let profile = {
            hlColor: '#fbbf24',
            subColor: '#ffffff',
            kickerBg: 'rgba(13, 33, 43, 0.88)',
            kickerBorder: 'rgba(45, 212, 191, 0.65)',
            kickerText: '#5eead4',
            kickerDot: '#2dd4bf',
            uppercase: true,
            letterSpacing: '0.01em',
            particlePalette: ['#38bdf8', '#2dd4bf', '#fde68a', '#bae6fd'],
            particleShape: 'orb',
        };

        let titleShadow = '0 5px 22px rgba(0, 0, 0, 0.86), 0 2px 5px rgba(0, 0, 0, 0.94)';

        if (/(stadion|taktik|tarkam|olahraga_sport)/.test(styleHay)) {
            fontStack = `"DIN Alternate", "Avenir Next Condensed", "Futura", "KantorRounded", sans-serif`;
            profile = {
                hlColor: '#facc15',
                subColor: '#ffffff',
                kickerBg: 'rgba(6, 46, 34, 0.92)',
                kickerBorder: 'rgba(52, 211, 153, 0.78)',
                kickerText: '#6ee7b7',
                kickerDot: '#facc15',
                uppercase: true,
                letterSpacing: '0.025em',
                particlePalette: ['#34d399', '#facc15', '#ffffff', '#38bdf8'],
                particleShape: 'diamond',
            };
        } else if (/(skala|3d_code_bongkar|3d_code_precision|rancang|timeforge|innerworks|geometrik|sketsa|cuan|angka|tajuk|2d_miniatur|batin)/.test(styleHay)) {
            fontStack = /(tajuk|batin)/.test(styleHay)
                ? `"Palatino", "Georgia", "Optima", serif`
                : `"Avenir Next", "DIN Alternate", "KantorRounded", sans-serif`;
            titleShadow = '0 2px 14px rgba(255, 255, 255, 0.96), 0 1px 3px rgba(255, 255, 255, 0.99)';
            profile = {
                hlColor: /(rancang|angka)/.test(styleHay) ? '#2563eb' : '#dc2626',
                subColor: '#0f172a',
                kickerBg: 'rgba(15, 23, 42, 0.90)',
                kickerBorder: 'rgba(37, 99, 235, 0.55)',
                kickerText: '#fde68a',
                kickerDot: '#f97316',
                uppercase: !/(tajuk|batin|sketsa)/.test(styleHay),
                letterSpacing: '0.015em',
                particlePalette: ['#94a3b8', '#f59e0b', '#3b82f6'],
                particleShape: 'orb',
            };
        } else if (/(luxury_dark|emas|spotlight|parfum|skincare|glass_frosted|temaram)/.test(styleHay)) {
            fontStack = `"Optima", "Avenir Next", "Palatino", "Georgia", serif`;
            profile = {
                hlColor: '#fde68a',
                subColor: '#fffbeb',
                kickerBg: 'rgba(17, 14, 10, 0.90)',
                kickerBorder: 'rgba(251, 191, 36, 0.72)',
                kickerText: '#fde68a',
                kickerDot: '#fbbf24',
                uppercase: true,
                letterSpacing: '0.035em',
                particlePalette: ['#fde047', '#f59e0b', '#fef3c7', '#ffffff'],
                particleShape: 'diamond',
            };
        } else if (/(sejarah|storybook|arsip|kliping|editorial_paper|pusaka|chronicle|hikayat|konglo|worldforge)/.test(styleHay)) {
            fontStack = `"Palatino", "Georgia", "Optima", serif`;
            profile = {
                hlColor: '#fcd34d',
                subColor: '#fef3c7',
                kickerBg: 'rgba(32, 21, 13, 0.90)',
                kickerBorder: 'rgba(245, 158, 11, 0.65)',
                kickerText: '#fde68a',
                kickerDot: '#fb923c',
                uppercase: false,
                letterSpacing: '0.01em',
                particlePalette: ['#fbbf24', '#fdba74', '#fef3c7'],
                particleShape: 'orb',
            };
        } else if (/(horor|mistis|cinestory|pelita|misteri|senyap|merinding|lawas|suar|lilin|jelaga|palung)/.test(styleHay)) {
            fontStack = `"Optima", "Avenir Next Condensed", "Georgia", serif`;
            profile = {
                hlColor: '#fb7185',
                subColor: '#f1f5f9',
                kickerBg: 'rgba(36, 11, 20, 0.90)',
                kickerBorder: 'rgba(251, 113, 133, 0.68)',
                kickerText: '#fda4af',
                kickerDot: '#f43f5e',
                uppercase: true,
                letterSpacing: '0.04em',
                particlePalette: ['#fb7185', '#f43f5e', '#94a3b8'],
                particleShape: 'ember',
            };
        } else if (/(precision|blueprint|terminal|neon_cyber|teknologi|gadget|ketik|titik|midnight)/.test(styleHay)) {
            fontStack = `"DIN Alternate", "Futura", "Avenir Next", sans-serif`;
            profile = {
                hlColor: '#38bdf8',
                subColor: '#f8fafc',
                kickerBg: 'rgba(9, 24, 42, 0.90)',
                kickerBorder: 'rgba(56, 189, 248, 0.72)',
                kickerText: '#7dd3fc',
                kickerDot: '#38bdf8',
                uppercase: true,
                letterSpacing: '0.025em',
                particlePalette: ['#22d3ee', '#38bdf8', '#a855f7', '#facc15'],
                particleShape: 'square',
            };
        } else if (/(panelverse|voxel|tiktok_pop|lantang|komik|piksel|pixelstory|mabar|kotak|tipikal|nekat|babad)/.test(styleHay)) {
            fontStack = `"Avenir Next", "Futura", "KantorRounded", sans-serif`;
            profile = {
                hlColor: '#facc15',
                subColor: '#ffffff',
                kickerBg: 'rgba(22, 16, 50, 0.92)',
                kickerBorder: 'rgba(168, 85, 247, 0.75)',
                kickerText: '#e9d5ff',
                kickerDot: '#facc15',
                uppercase: true,
                letterSpacing: '0.02em',
                particlePalette: ['#facc15', '#a855f7', '#22d3ee', '#fb7185'],
                particleShape: 'square',
            };
        } else if (/(clay|lempung|paperworld|pastel|flatlife|tubuh|rintis|negeri|cerdik|lidi)/.test(styleHay)) {
            fontStack = `"KantorRounded", "Arial Rounded MT Bold", "Chalkboard SE", "Avenir Next", sans-serif`;
            profile = {
                hlColor: '#fde047',
                subColor: '#ffffff',
                kickerBg: 'rgba(39, 23, 36, 0.88)',
                kickerBorder: 'rgba(251, 113, 133, 0.70)',
                kickerText: '#fecdd3',
                kickerDot: '#fb7185',
                uppercase: true,
                letterSpacing: '0.015em',
                particlePalette: ['#fda4af', '#fde68a', '#a7f3d0', '#bae6fd'],
                particleShape: 'orb',
            };
        } else if (/(cek_rumah|masalah_rumah|rumah|bongkar|amber|ulik|infrastruktur|bedah|buildforge)/.test(styleHay)) {
            fontStack = `"Avenir Next", "Futura", "KantorRounded", sans-serif`;
            profile = {
                hlColor: '#fbbf24',
                subColor: '#ffffff',
                kickerBg: 'rgba(34, 22, 10, 0.90)',
                kickerBorder: 'rgba(251, 191, 36, 0.70)',
                kickerText: '#fde68a',
                kickerDot: '#fbbf24',
                uppercase: true,
                letterSpacing: '0.018em',
                particlePalette: ['#fbbf24', '#fde68a', '#38bdf8', '#e2e8f0'],
                particleShape: 'diamond',
            };
        }

        const styleEl = document.createElement('style');
        styleEl.textContent = `
            ${fontUri ? `@font-face { font-family: 'KantorRounded'; src: url('${fontUri}') format('truetype'); font-weight: 400 900; font-display: block; }` : ''}
            #ka-ambient-particles {
                position: fixed;
                inset: 0;
                width: 100%;
                height: 100%;
                pointer-events: none;
                z-index: 99990;
                opacity: 0.52;
            }
            #ka-official-hud {
                position: fixed;
                inset: 0;
                width: 100%;
                height: 100%;
                pointer-events: none;
                z-index: 99999;
                font-family: ${fontStack};
            }
            #ka-progress-track {
                display: none !important;
            }
            #ka-brand-lockup {
                position: absolute;
                top: 44px;
                right: 36px;
                display: inline-flex;
                flex-direction: row;
                align-items: center;
                gap: 11px;
                padding: 8px 19px 8px 9px;
                border-radius: 999px;
                background: rgba(9, 13, 22, 0.78);
                border: 1.5px solid rgba(255, 255, 255, 0.24);
                box-shadow: 0 8px 22px rgba(0, 0, 0, 0.42);
            }
            #ka-brand-lockup.handle-clean {
                top: 42px;
                right: 36px;
                padding: 0;
                background: transparent;
                border: none;
                box-shadow: none;
            }
            #ka-brand-lockup.handle-clean span {
                font-family: 'Avenir Next', 'SF Pro Rounded', 'Plus Jakarta Sans', 'Montserrat', 'Helvetica Neue', sans-serif;
                color: rgba(255, 255, 255, 0.74);
                font-size: 23.5px;
                font-weight: 500;
                letter-spacing: 0.045em;
                text-transform: none;
                text-shadow: 0 1px 5px rgba(0, 0, 0, 0.36);
            }
            #ka-brand-lockup.handle-clean.on-light span {
                color: rgba(15, 23, 42, 0.58);
                text-shadow: 0 1px 4px rgba(255, 255, 255, 0.72);
            }
            #ka-brand-lockup.icon-only {
                padding: 7px;
            }
            #ka-brand-lockup img {
                width: 44px !important;
                height: 44px !important;
                border-radius: 999px;
                object-fit: cover;
                background: rgba(255, 255, 255, 0.95);
                border: 2px solid rgba(255, 255, 255, 0.70);
                flex-shrink: 0;
                display: block;
            }
            #ka-brand-lockup svg {
                width: 40px !important;
                height: 40px !important;
                flex-shrink: 0;
                display: block;
            }
            #ka-brand-lockup span {
                color: #f8fafc;
                font-size: 20.5px;
                font-weight: 800;
                letter-spacing: 0.085em;
                text-transform: uppercase;
                text-shadow: 0 2px 6px rgba(0, 0, 0, 0.65);
                max-width: 340px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            #ka-scene-header {
                position: absolute;
                top: 126px;
                left: 48px;
                right: 48px;
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 14px;
                text-align: center;
            }
            #ka-scene-title {
                margin: 0;
                max-width: 950px;
                color: ${profile.subColor};
                font-family: ${fontStack};
                font-size: 46px;
                font-weight: 900;
                line-height: 1.14;
                letter-spacing: ${profile.letterSpacing};
                text-transform: ${profile.uppercase ? 'uppercase' : 'none'};
                text-shadow: ${titleShadow};
            }
            #ka-scene-title .ka-hl {
                color: var(--ka-title-hl, ${profile.hlColor});
                display: inline;
            }
            #ka-scene-title .ka-sub {
                color: ${profile.subColor};
                display: inline;
            }
            #ka-scene-kicker {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                padding: 9px 26px;
                border-radius: 999px;
                background: var(--ka-kicker-bg, ${profile.kickerBg});
                border: 1.8px solid var(--ka-kicker-border, ${profile.kickerBorder});
                color: var(--ka-kicker-text, ${profile.kickerText});
                box-shadow: 0 10px 26px rgba(0, 0, 0, 0.50);
                font-family: ${fontStack};
                font-size: 20px;
                font-weight: 800;
                letter-spacing: 0.075em;
                text-transform: uppercase;
                line-height: 1.2;
                max-width: 900px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            #ka-scene-kicker::before {
                content: "";
                width: 9px;
                height: 9px;
                border-radius: 999px;
                background: var(--ka-kicker-dot, #2dd4bf);
                box-shadow: 0 0 10px var(--ka-kicker-dot, #2dd4bf);
                flex-shrink: 0;
            }
            #ka-scene-facts {
                display: none !important;
            }
            #ka-subtitle-wrap {
                position: absolute;
                left: 48px;
                right: 48px;
                bottom: 188px;
                display: flex;
                justify-content: center;
                align-items: center;
                text-align: center;
            }
            #ka-subtitle-pill {
                display: inline-flex;
                flex-wrap: wrap;
                justify-content: center;
                align-items: baseline;
                gap: 8px 15px;
                max-width: 960px;
                padding: 14px 28px;
                border-radius: 22px;
                background: rgba(8, 12, 22, 0.84);
                border: 1.5px solid rgba(255, 255, 255, 0.16);
                box-shadow: 0 14px 36px rgba(0, 0, 0, 0.52);
                font-size: 40px;
                line-height: 1.24;
                font-weight: 900;
                letter-spacing: -0.01em;
                color: #ffffff;
            }
            #ka-subtitle-pill.style-tiktok_pop {
                background: rgba(15, 23, 42, 0.88);
                border: 2px solid rgba(250, 204, 21, 0.55);
                font-size: 44px;
                text-transform: uppercase;
            }
            #ka-subtitle-pill.style-editorial_paper {
                background: rgba(255, 252, 245, 0.94);
                color: #0f172a;
                border: 1.5px solid rgba(15, 23, 42, 0.16);
            }
            #ka-subtitle-pill.style-neon_cyber {
                background: rgba(6, 14, 30, 0.88);
                border: 1.5px solid rgba(56, 189, 248, 0.6);
            }
            #ka-subtitle-pill.style-clean_shadow {
                background: rgba(0, 0, 0, 0.62);
                border: 1px solid rgba(255, 255, 255, 0.12);
            }
            #ka-subtitle-pill.style-karaoke_green {
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
                padding: 6px 12px;
                gap: 8px 12px;
                font-size: 42px;
                color: #ffffff;
                text-shadow: 0 3px 10px rgba(0, 0, 0, 0.92), 0 1px 3px rgba(0, 0, 0, 0.98);
            }
            .ka-word {
                display: inline-block;
                color: inherit;
            }
            .ka-word.active {
                color: #facc15;
                transform: scale(1.06);
                margin-inline: 2.5px;
            }
            #ka-subtitle-pill.style-karaoke_green .ka-word {
                padding: 3px 6px;
                border-radius: 11px;
            }
            #ka-subtitle-pill.style-karaoke_green .ka-word.active {
                background: #7bc043;
                color: #071907;
                padding: 3px 13px;
                text-shadow: none;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.42);
                transform: scale(1.04);
            }
            #ka-subtitle-pill.style-editorial_paper .ka-word.active {
                color: #b45309;
            }
            #ka-subtitle-pill.style-neon_cyber .ka-word.active {
                color: #38bdf8;
            }
        `;
        document.head.appendChild(styleEl);

        // Suppress ALL duplicate inner HTML text overlays so only 1 crisp official top title + 3D/2D visual + 1 bottom subtitle show
        const cleanCss = document.createElement('style');
        cleanCss.textContent = `
            #hud, .hud, .hud-kicker, .hud-title, .hud-facts, .fact-chip, #metric-badge, .metric-badge, .scene-header, .top-banner {
                display: none !important;
            }
        `;
        document.head.appendChild(cleanCss);
        const isSilentMetaphorStyle = /(3d_metafora_bisu|2d_metafora_bisu)/.test(String(cfg.style_key || ''));
        const hasCanvasOnly = Boolean(document.querySelector('canvas')) && !document.querySelector('svg');
        for (const el of Array.from(document.body.querySelectorAll('*'))) {
            if (el.closest('#ka-official-hud') || el.closest('[data-ka-keep="1"]')) continue;
            if (isSilentMetaphorStyle && el.closest('#ui-layer, #vignette, #hit-flash')) continue;
            const tag = el.tagName.toLowerCase();
            if (tag === 'canvas' || tag === 'svg' || tag === 'script' || tag === 'style') continue;
            if (hasCanvasOnly) {
                if (!el.querySelector('canvas')) {
                    el.style.setProperty('display', 'none', 'important');
                }
            } else if (el.parentElement === document.body && !el.querySelector('canvas, svg')) {
                el.style.setProperty('display', 'none', 'important');
            }
        }

        const ambientCanvas = document.createElement('canvas');
        ambientCanvas.id = 'ka-ambient-particles';
        ambientCanvas.width = 1080;
        ambientCanvas.height = 1920;
        const ambCtx = ambientCanvas.getContext('2d');
        const ambItems = Array.from({ length: 34 }, (_, idx) => {
            const u1 = ((idx * 0.6180339 + 0.17) % 1);
            const u2 = ((idx * 0.3819660 + 0.31) % 1);
            const u3 = ((idx * 0.7548776 + 0.09) % 1);
            return {
                x: 54 + u1 * 972,
                y: 220 + u2 * 1420,
                r: profile.particleShape === 'square' ? (3 + u3 * 5) : (2.2 + u3 * 6.5),
                col: profile.particlePalette[idx % profile.particlePalette.length],
                alpha: 0.18 + (idx % 5) * 0.08,
                speedY: 14 + (idx % 6) * 5,
                ampX: 10 + (idx % 4) * 7,
                phase: idx * 1.17,
            };
        });
        document.body.appendChild(ambientCanvas);

        const hud = document.createElement('div');
        hud.id = 'ka-official-hud';

        const cleanLogo = String(cfg.brand_logo_data_uri || '').trim();
        const rawWm = String(cfg.watermark_text || '').trim();
        const isHandleWm = rawWm.startsWith('@');
        const cleanWm = isHandleWm
            ? `@${rawWm.replace(/^@+/, '').trim()}`
            : rawWm.replace(/^@+/, '').trim();
        const isKnownLightStyle = /(2d_peta|2d_sketsa|2d_geometrik|2d_tajuk|2d_cuan|2d_angka|2d_miniatur|2d_batin|2d_flatlife|3d_code_skala|3d_code_bongkar|3d_code_precision|3d_code_rancang|3d_code_timeforge|3d_code_innerworks)/.test(styleHay);
        const detectLightWatermark = () => {
            try {
                const bg = window.getComputedStyle(document.body).backgroundColor || '';
                const m = bg.match(/rgba?\((\d+),\s*(\d+),\s*(\d+)(?:,\s*([\d.]+))?/i);
                if (m && (m[4] === undefined || Number(m[4]) > 0.1)) {
                    const lum = (0.2126 * Number(m[1]) + 0.7152 * Number(m[2]) + 0.0722 * Number(m[3])) / 255;
                    if (lum > 0.62) return true;
                    if (lum < 0.35) return false;
                }
            } catch {}
            return isKnownLightStyle;
        };
        if (cleanLogo || cleanWm) {
            const lockup = document.createElement('div');
            lockup.id = 'ka-brand-lockup';
            if (cleanLogo && !cleanWm) {
                lockup.className = 'icon-only';
            } else if (!cleanLogo && cleanWm) {
                lockup.className = detectLightWatermark() ? 'handle-clean on-light' : 'handle-clean';
            }
            if (cleanLogo) {
                const img = document.createElement('img');
                img.src = cleanLogo;
                lockup.appendChild(img);
            }
            if (cleanWm) {
                const sp = document.createElement('span');
                sp.textContent = cleanWm.slice(0, 32);
                if (isHandleWm) {
                    sp.style.textTransform = 'none';
                    sp.style.letterSpacing = '0.025em';
                }
                lockup.appendChild(sp);
            }
            hud.appendChild(lockup);
        }

        hud.style.setProperty('--ka-kicker-bg', profile.kickerBg);
        hud.style.setProperty('--ka-kicker-border', profile.kickerBorder);
        hud.style.setProperty('--ka-kicker-text', profile.kickerText);
        hud.style.setProperty('--ka-kicker-dot', profile.kickerDot);
        hud.style.setProperty('--ka-title-hl', profile.hlColor);

        const sceneHeader = document.createElement('div');
        sceneHeader.id = 'ka-scene-header';
        const sceneKickerEl = document.createElement('div');
        sceneKickerEl.id = 'ka-scene-kicker';
        sceneKickerEl.style.display = 'none';
        const sceneTitleEl = document.createElement('h2');
        sceneTitleEl.id = 'ka-scene-title';
        sceneTitleEl.style.display = 'none';
        // Kicker ON TOP + Main Display Headline BELOW (matches viral Reels safe layout!)
        sceneHeader.appendChild(sceneKickerEl);
        sceneHeader.appendChild(sceneTitleEl);
        hud.appendChild(sceneHeader);

        const subWrap = document.createElement('div');
        subWrap.id = 'ka-subtitle-wrap';
        const subPill = document.createElement('div');
        subPill.id = 'ka-subtitle-pill';
        subPill.className = `style-${String(cfg.subtitle_style || 'karaoke_gold')}`;
        subPill.style.display = 'none';
        subWrap.appendChild(subPill);
        hud.appendChild(subWrap);

        document.body.appendChild(hud);

        const chunks = Array.isArray(cfg.subtitle_chunks) ? cfg.subtitle_chunks : [];
        let lastRenderedTitle = null;
        window.__updateKantorHud = (t) => {
            const state = computeSceneState(t);

            const hideTopHud = cfg.hide_top_title === false
                ? false
                : Boolean(
                    cfg.hide_top_title === true
                    || /(3d_metafora_bisu|2d_metafora_bisu|2d_cerita_akar|2d_code_cerita_akar|full_canvas_story|2d_orbit|2d_batin|2d_peta|2d_suar|2d_pelita|2d_senyap|2d_merinding|2d_lawas|2d_lilin|2d_jelaga|2d_teduh|2d_pendar|2d_lidi|2d_piksel|2d_anime_lofi|2d_code_komik|3d_code_palung|3d_code_worldforge|3d_code_cinestory|3d_code_storybook|3d_code_character_flow|3d_code_paperworld|3d_code_voxelverse|3d_code_pixelstory)/.test(String(cfg.style_key || ''))
                );

            // Deterministic ambient style particles (disabled in clean full-canvas 2D cel-shaded story mode)
            if (ambCtx) {
                ambCtx.clearRect(0, 0, 1080, 1920);
                if (!hideTopHud) {
                    for (let p = 0; p < ambItems.length; p += 1) {
                        const it = ambItems[p];
                        const px = it.x + Math.sin(t * 0.85 + it.phase) * it.ampX;
                        const py = 200 + (((it.y - t * it.speedY) % 1460 + 1460) % 1460);
                        const pulse = 0.68 + 0.32 * Math.sin(t * 1.9 + it.phase);
                        ambCtx.save();
                        ambCtx.globalAlpha = it.alpha * pulse;
                        ambCtx.fillStyle = it.col;
                        ambCtx.shadowColor = it.col;
                        ambCtx.shadowBlur = it.r * 2.4;
                        if (profile.particleShape === 'square') {
                            ambCtx.fillRect(px - it.r * 0.5, py - it.r * 0.5, it.r, it.r);
                        } else if (profile.particleShape === 'diamond') {
                            ambCtx.beginPath();
                            ambCtx.moveTo(px, py - it.r);
                            ambCtx.lineTo(px + it.r, py);
                            ambCtx.lineTo(px, py + it.r);
                            ambCtx.lineTo(px - it.r, py);
                            ambCtx.closePath();
                            ambCtx.fill();
                        } else {
                            ambCtx.beginPath();
                            ambCtx.arc(px, py, it.r, 0, Math.PI * 2);
                            ambCtx.fill();
                        }
                        ambCtx.restore();
                    }
                }
            }

            const normCmp = (s) => String(s || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
            const cleanHeadline = String(state.sceneTitle || '').trim().slice(0, 64);
            const cleanKicker = String(state.sceneKicker || '').trim().slice(0, 56);
            const sceneToneText = `${cleanHeadline} ${cleanKicker}`.toLowerCase();

            // Context-reactive scene kicker colors (coral-rose on warning/pain, emerald on solution/clean, default theme on mechanism)
            if (/\b(bahaya|awas|jangan|nyeri|perih|bengkak|terjepit|kesemutan|kebas|pengap|rusak|bocor|mampet|perlemakan|radang|infeksi|luka)\b/.test(sceneToneText)) {
                hud.style.setProperty('--ka-kicker-bg', 'rgba(48, 15, 24, 0.88)');
                hud.style.setProperty('--ka-kicker-border', 'rgba(251, 113, 133, 0.72)');
                hud.style.setProperty('--ka-kicker-text', '#fecdd3');
                hud.style.setProperty('--ka-kicker-dot', '#fb7185');
            } else if (/\b(solusi|cara|tips|aman|lega|pulih|bersih|sejuk|nyaman|tuntas|bebas)\b/.test(sceneToneText)) {
                hud.style.setProperty('--ka-kicker-bg', 'rgba(10, 38, 32, 0.88)');
                hud.style.setProperty('--ka-kicker-border', 'rgba(52, 211, 153, 0.72)');
                hud.style.setProperty('--ka-kicker-text', '#a7f3d0');
                hud.style.setProperty('--ka-kicker-dot', '#34d399');
            } else {
                hud.style.setProperty('--ka-kicker-bg', profile.kickerBg);
                hud.style.setProperty('--ka-kicker-border', profile.kickerBorder);
                hud.style.setProperty('--ka-kicker-text', profile.kickerText);
                hud.style.setProperty('--ka-kicker-dot', profile.kickerDot);
            }

            if (!hideTopHud && cleanHeadline) {
                if (cleanHeadline !== lastRenderedTitle) {
                    lastRenderedTitle = cleanHeadline;
                    sceneTitleEl.textContent = '';
                    const words = cleanHeadline.split(/\s+/).filter(Boolean);
                    if (words.length >= 3) {
                        const splitAt = Math.min(4, Math.ceil(words.length * 0.55));
                        const hlSpan = document.createElement('span');
                        hlSpan.className = 'ka-hl';
                        hlSpan.textContent = words.slice(0, splitAt).join(' ');
                        const br = document.createElement('br');
                        const subSpan = document.createElement('span');
                        subSpan.className = 'ka-sub';
                        subSpan.textContent = words.slice(splitAt).join(' ');
                        sceneTitleEl.append(hlSpan, br, subSpan);
                    } else {
                        const hlSpan = document.createElement('span');
                        hlSpan.className = 'ka-hl';
                        hlSpan.textContent = cleanHeadline;
                        sceneTitleEl.appendChild(hlSpan);
                    }
                }
                sceneTitleEl.style.display = 'block';
                const titleInP = Math.max(0, Math.min(1, ((state.sceneLocalT || 0) - 0.05) / 0.32));
                if (titleInP < 1 && window.KantorMotion) {
                    const te = window.KantorMotion.ease('power3.out', titleInP);
                    const fade = Math.min(1, titleInP * 1.45);
                    sceneTitleEl.style.opacity = fade.toFixed(3);
                    sceneTitleEl.style.transform = `translate3d(0, ${((1 - te) * 14).toFixed(2)}px, 0) scale(${(0.955 + 0.045 * te).toFixed(4)})`;
                } else {
                    sceneTitleEl.style.opacity = '1';
                    sceneTitleEl.style.transform = 'none';
                }
            } else {
                sceneTitleEl.style.display = 'none';
            }

            if (!hideTopHud && cleanKicker && normCmp(cleanKicker) !== normCmp(cleanHeadline)) {
                sceneKickerEl.textContent = cleanKicker;
                sceneKickerEl.style.display = 'inline-flex';
                const kickerInP = Math.max(0, Math.min(1, (state.sceneLocalT || 0) / 0.28));
                if (kickerInP < 1 && window.KantorMotion) {
                    const ke = window.KantorMotion.ease('back.out(1.45)', kickerInP);
                    const fade = Math.min(1, kickerInP * 1.65);
                    sceneKickerEl.style.opacity = fade.toFixed(3);
                    sceneKickerEl.style.transform = `translate3d(0, ${((1 - Math.min(1, ke)) * -8).toFixed(2)}px, 0) scale(${(0.86 + 0.14 * ke).toFixed(4)})`;
                } else {
                    sceneKickerEl.style.opacity = '1';
                    sceneKickerEl.style.transform = 'none';
                }
            } else {
                sceneKickerEl.style.display = 'none';
            }

            const activeChunk = chunks.find((c) => t >= c.start && t <= (c.effective_end ?? (c.end + 0.35))) || null;
            if (!activeChunk || !Array.isArray(activeChunk.words) || activeChunk.words.length === 0) {
                subPill.style.display = 'none';
                return state;
            }

            subPill.style.display = 'inline-flex';
            subPill.textContent = '';
            let activeWordIdx = -1;
            for (let wi = activeChunk.words.length - 1; wi >= 0; wi -= 1) {
                const wObj = activeChunk.words[wi];
                const nextWObj = activeChunk.words[wi + 1];
                const wStart = Number(wObj.start || 0);
                const wEnd = nextWObj ? Number(nextWObj.start || 0) : Number(activeChunk.effective_end ?? (Number(wObj.end || 0) + 0.12));
                if (t >= wStart - 0.015) {
                    if (t < wEnd) activeWordIdx = wi;
                    break;
                }
            }
            activeChunk.words.forEach((w, idx) => {
                const sp = document.createElement('span');
                sp.className = idx === activeWordIdx ? 'ka-word active' : 'ka-word';
                sp.textContent = String(w.text ?? w.word ?? '');
                subPill.appendChild(sp);
            });

            return state;
        };
        if (document.fonts && typeof document.fonts.load === 'function') {
            try {
                await Promise.race([
                    Promise.all([
                        document.fonts.load('800 58px "KantorRounded"'),
                        document.fonts.load('800 32px "KantorRounded"'),
                        document.fonts.ready,
                    ]),
                    new Promise((r) => setTimeout(r, 600)),
                ]);
            } catch {}
        }
    }, hudConfig, duration);
}

function withTimeout(promise, ms, label) {
    let timer = null;
    const timeoutPromise = new Promise((_, reject) => {
        timer = setTimeout(() => {
            reject(new Error(`Timeout after ${ms}ms during ${label}`));
        }, ms);
    });
    return Promise.race([promise, timeoutPromise]).finally(() => {
        if (timer) clearTimeout(timer);
    });
}

async function renderFrameSlice({
    page,
    ffmpegBin,
    h264Args,
    startFrame,
    endFrame,
    totalFrames,
    fps,
    width,
    height,
    duration,
    segmentMp4,
    audioPath = '',
    onFrameCaptured = null,
}) {
    const startTs = Number((startFrame / fps).toFixed(6));
    await withTimeout(
        page.evaluate(async (ts) => {
            const state = typeof window.__updateKantorHud === 'function' ? window.__updateKantorHud(ts) : { t: ts };
            await window.renderAt(ts, state);
        }, startTs),
        30000,
        `initial renderAt(${startTs})`
    );

    const cdp = page._client();
    const hasAudio = Boolean(audioPath && fs.existsSync(audioPath));
    const sliceDuration = Number(((endFrame - startFrame) / fps).toFixed(6));

    const ffArgs = [
        '-y',
        '-hide_banner',
        '-loglevel', 'warning',
        '-f', 'image2pipe',
        '-vcodec', 'mjpeg',
        '-framerate', String(fps),
        '-i', 'pipe:0',
    ];
    if (hasAudio) {
        ffArgs.push('-i', audioPath);
    }
    ffArgs.push(
        ...h264Args,
        '-r', String(fps),
        '-video_track_timescale', '15360',
        '-movflags', '+faststart',
    );
    if (hasAudio) {
        ffArgs.push('-c:a', 'aac', '-b:a', '192k', '-t', String(duration));
    } else {
        ffArgs.push('-an', '-t', String(sliceDuration));
    }
    ffArgs.push(segmentMp4);

    // Ignore stdout so Windows pipe buffer can never stall ffmpeg.
    const ff = spawn(ffmpegBin, ffArgs, { stdio: ['pipe', 'ignore', 'pipe'] });
    ff.stdin.setMaxListeners(0);
    let ffErr = '';
    let ffClosed = false;
    let ffExitCode = null;
    let ffSpawnErr = null;
    ff.stderr.on('data', (chunk) => {
        ffErr += chunk.toString();
        if (ffErr.length > 16384) {
            ffErr = ffErr.slice(-16384);
        }
    });
    ff.once('error', (err) => {
        ffSpawnErr = err;
    });
    ff.once('close', (code) => {
        ffClosed = true;
        ffExitCode = code;
    });

    const writeFrame = (buf, frameIndex) => new Promise((resolve, reject) => {
        if (ffSpawnErr) {
            reject(ffSpawnErr);
            return;
        }
        if (ffClosed || ff.stdin.destroyed) {
            reject(new Error(`ffmpeg closed early (code ${ffExitCode}) at frame ${frameIndex}: ${ffErr.slice(-800)}`));
            return;
        }

        let settled = false;
        let timer = null;
        const cleanup = () => {
            if (timer) clearTimeout(timer);
            ff.stdin.off('drain', onDrain);
            ff.stdin.off('error', onErr);
            ff.off('close', onClose);
        };
        const finishOk = () => {
            if (settled) return;
            settled = true;
            cleanup();
            resolve();
        };
        const finishErr = (err) => {
            if (settled) return;
            settled = true;
            cleanup();
            reject(err);
        };
        const onErr = (err) => finishErr(err);
        const onDrain = () => finishOk();
        const onClose = (code) => finishErr(new Error(`ffmpeg exited unexpectedly (code ${code}) while writing frame ${frameIndex}: ${ffErr.slice(-800)}`));

        ff.stdin.once('error', onErr);
        ff.once('close', onClose);
        if (!ff.stdin.write(buf)) {
            timer = setTimeout(() => {
                finishErr(new Error(`ffmpeg stdin drain timed out at frame ${frameIndex}/${totalFrames}: ${ffErr.slice(-800)}`));
            }, 30000);
            ff.stdin.once('drain', onDrain);
        } else {
            finishOk();
        }
    });

    const captureQuality = process.platform === 'win32' ? 84 : 90;
    let pendingWrite = Promise.resolve();

    try {
        for (let f = startFrame; f < endFrame; f += 1) {
            const t = Number((f / fps).toFixed(6));
            await withTimeout(
                page.evaluate(async (ts) => {
                    const state = typeof window.__updateKantorHud === 'function' ? window.__updateKantorHud(ts) : { t: ts };
                    await window.renderAt(ts, state);
                }, t),
                25000,
                `renderAt frame ${f}/${totalFrames}`
            );

            let shot = null;
            try {
                shot = await withTimeout(
                    cdp.send('Page.captureScreenshot', {
                        format: 'jpeg',
                        quality: captureQuality,
                        optimizeForSpeed: true,
                        fromSurface: true,
                    }),
                    25000,
                    `captureScreenshot frame ${f}/${totalFrames}`
                );
            } catch (captureErr) {
                // One retry with optimizeForSpeed: false if Chromium compositor stalls transiently.
                shot = await withTimeout(
                    cdp.send('Page.captureScreenshot', {
                        format: 'jpeg',
                        quality: captureQuality,
                        optimizeForSpeed: false,
                        fromSurface: true,
                    }),
                    30000,
                    `captureScreenshot retry frame ${f}/${totalFrames} (${captureErr.message})`
                );
            }

            const b64 = shot?.value?.data ?? shot?.data;
            if (!b64) {
                throw new Error(`Missing screenshot data at frame ${f}/${totalFrames}`);
            }
            await pendingWrite;
            pendingWrite = writeFrame(Buffer.from(b64, 'base64'), f);
            if (onFrameCaptured) onFrameCaptured();
        }

        await pendingWrite;

        await new Promise((resolve, reject) => {
            if (ffClosed) {
                if (ffExitCode === 0) resolve();
                else reject(new Error(`ffmpeg exited with code ${ffExitCode}: ${ffErr.slice(-800)}`));
                return;
            }
            const closeTimer = setTimeout(() => {
                try { ff.kill('SIGKILL'); } catch { }
                reject(new Error(`ffmpeg finalization timed out after 45s: ${ffErr.slice(-800)}`));
            }, 45000);
            ff.once('close', (code) => {
                clearTimeout(closeTimer);
                if (code === 0) resolve();
                else reject(new Error(`ffmpeg exited with code ${code}: ${ffErr.slice(-800)}`));
            });
            try {
                ff.stdin.end();
            } catch (endErr) {
                clearTimeout(closeTimer);
                reject(endErr);
            }
        });
    } catch (err) {
        if (!ffClosed) {
            try { ff.kill('SIGKILL'); } catch { }
        }
        throw err;
    }
}

async function main() {
    const args = parseArgs(process.argv);
    const htmlPath = path.resolve(args.html || '');
    if (!htmlPath || !fs.existsSync(htmlPath)) {
        throw new Error(`HTML file not found: ${htmlPath}`);
    }
    const outputMp4 = path.resolve(args.output || htmlPath.replace(/\.html?$/i, '.mp4'));
    const audioPath = args.audio ? path.resolve(args.audio) : '';
    const sfxEventsOutPath = args['sfx-events-out'] ? path.resolve(args['sfx-events-out']) : '';
    const hudJsonPath = args['hud-json'] ? path.resolve(args['hud-json']) : '';
    const hudConfig = hudJsonPath && fs.existsSync(hudJsonPath)
        ? JSON.parse(fs.readFileSync(hudJsonPath, 'utf8'))
        : null;

    const width = Number(args.width || 1080);
    const height = Number(args.height || 1920);
    const fps = Number(args.fps || 30);
    const durationArg = args.duration ? Number(args.duration) : (hudConfig?.duration ? Number(hudConfig.duration) : null);

    fs.mkdirSync(path.dirname(outputMp4), { recursive: true });

    const ffmpegBin = findFfmpegBin();
    const h264Args = detectFastH264Args(ffmpegBin);
    const threeBundleSrc = fs.existsSync(localThreeBundlePath)
        ? fs.readFileSync(localThreeBundlePath, 'utf8')
        : '';
    const kantor3dKitSrc = fs.existsSync(kantor3dKitPath)
        ? fs.readFileSync(kantor3dKitPath, 'utf8')
        : '';
    const gsapBundleSrc = fs.existsSync(localGsapBundlePath)
        ? fs.readFileSync(localGsapBundlePath, 'utf8')
        : '';
    const geoAtlasSrc = fs.existsSync(localGeoAtlasPath)
        ? fs.readFileSync(localGeoAtlasPath, 'utf8')
        : '';
    const roundedFontCandidates = process.platform === 'win32'
        ? [
            'C:\\Windows\\Fonts\\ARLRDBD.TTF',
            'C:\\Windows\\Fonts\\arialbd.ttf',
            'C:\\Windows\\Fonts\\segoeuib.ttf',
        ]
        : [
            '/System/Library/Fonts/Supplemental/Arial Rounded Bold.ttf',
            '/System/Library/Fonts/SFNSRounded.ttf',
        ];
    const foundRoundedFontPath = roundedFontCandidates.find((fp) => fs.existsSync(fp)) || '';
    const roundedFontDataUri = foundRoundedFontPath
        ? `data:font/ttf;base64,${fs.readFileSync(foundRoundedFontPath).toString('base64')}`
        : '';

    const { ensureBrowser, openBrowser } = await import(pathToFileURL(remotionRendererPath).href);
    const browserExecutable = resolveBrowserExecutable();
    if (!browserExecutable) {
        await ensureBrowser();
    }
    const browser = await openBrowser('chrome', {
        chromiumOptions: {
            gl: 'angle',
            enableMultiProcessOnLinux: true,
        },
        browserExecutable,
        logLevel: 'error',
        shouldDumpIo: false,
    });

    let shardTmpDir = null;
    try {
        const fileUrl = pathToFileURL(htmlPath).href;
        const page0 = await openInitializedPage(browser, {
            fileUrl,
            width,
            height,
            threeBundleSrc,
            kantor3dKitSrc,
            gsapBundleSrc,
            geoAtlasSrc,
            hudConfig,
            roundedFontDataUri,
        });

        const pageDuration = await page0.evaluate(() => Number(window.DURATION || 20));
        if (sfxEventsOutPath) {
            try {
                const capturedSfx = await page0.evaluate(() => (
                    Array.isArray(window.__KANTOR_SFX_EVENTS__) ? window.__KANTOR_SFX_EVENTS__ : []
                ));
                fs.writeFileSync(sfxEventsOutPath, JSON.stringify(capturedSfx), 'utf8');
            } catch {
                // Non-fatal if scene registered no custom SFX events
            }
        }
        const duration = durationArg
            ? Math.max(0.5, Number(durationArg))
            : Math.max(5, Number(pageDuration));
        const totalFrames = Math.max(1, Math.round(duration * fps));

        await injectHudAndStateHelper(page0, hudConfig, duration);

        // Default to 1 sequential worker on Windows to prevent Chromium/FFmpeg shard deadlocks on laptops.
        const winWorkers = Math.max(1, Math.min(3, Number(process.env.KANTOR_WIN_WORKERS || 1) || 1));
        const maxWorkers = process.platform === 'win32' ? winWorkers : 4;
        const workerCount = totalFrames < 90
            ? 1
            : Math.min(maxWorkers, Math.max(2, Math.floor(totalFrames / 60)));

        const progressFiles = [path.join(path.dirname(outputMp4), '.kantor-render-progress.json')];
        const wsVideosDir = path.resolve(path.dirname(htmlPath), '..', 'public', 'videos');
        if (fs.existsSync(path.dirname(wsVideosDir))) {
            try { fs.mkdirSync(wsVideosDir, { recursive: true }); } catch { }
            if (fs.existsSync(wsVideosDir)) {
                progressFiles.push(path.join(wsVideosDir, '.kantor-render-progress.json'));
            }
        }
        let lastProgressWriteAt = 0;
        const reportProgress = (doneFrames, force = false) => {
            const nowMs = Date.now();
            if (!force && (nowMs - lastProgressWriteAt) < 4000) return;
            lastProgressWriteAt = nowMs;
            const pct = Math.min(100, Math.round((doneFrames / totalFrames) * 100));
            const payload = JSON.stringify({
                pct,
                done_frames: doneFrames,
                total_frames: totalFrames,
                workers: workerCount,
                updated_at: Math.floor(nowMs / 1000),
            });
            for (const pf of progressFiles) {
                try { fs.writeFileSync(pf, payload); } catch { }
            }
        };

        if (workerCount <= 1) {
            let doneFrames = 0;
            await renderFrameSlice({
                page: page0,
                ffmpegBin,
                h264Args,
                startFrame: 0,
                endFrame: totalFrames,
                totalFrames,
                fps,
                width,
                height,
                duration,
                segmentMp4: outputMp4,
                audioPath,
                onFrameCaptured: () => {
                    doneFrames += 1;
                    reportProgress(doneFrames, doneFrames === totalFrames);
                    if (doneFrames % 60 === 1 || doneFrames === totalFrames) {
                        const pct = Math.round((doneFrames / totalFrames) * 100);
                        process.stdout.write(`[HTML->MP4] Frame ${doneFrames}/${totalFrames} (${pct}%)\n`);
                    }
                },
            });
        } else {
            shardTmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'kantor-html-shards-'));
            const extraPages = await Promise.all(
                Array.from({ length: workerCount - 1 }, async () => {
                    const p = await openInitializedPage(browser, {
                        fileUrl,
                        width,
                        height,
                        threeBundleSrc,
                        kantor3dKitSrc,
                        gsapBundleSrc,
                        geoAtlasSrc,
                        hudConfig,
                        roundedFontDataUri,
                    });
                    await injectHudAndStateHelper(p, hudConfig, duration);
                    return p;
                })
            );
            const pages = [page0, ...extraPages];

            const basePerShard = Math.floor(totalFrames / workerCount);
            const remainder = totalFrames % workerCount;
            const shards = [];
            let cursor = 0;
            for (let w = 0; w < workerCount; w += 1) {
                const count = basePerShard + (w < remainder ? 1 : 0);
                const segPath = path.join(shardTmpDir, `seg_${w}.mp4`);
                shards.push({
                    index: w,
                    page: pages[w],
                    startFrame: cursor,
                    endFrame: cursor + count,
                    segPath,
                });
                cursor += count;
            }

            let doneFrames = 0;
            let lastLoggedPct = -10;
            await Promise.all(
                shards.map((sh) =>
                    renderFrameSlice({
                        page: sh.page,
                        ffmpegBin,
                        h264Args,
                        startFrame: sh.startFrame,
                        endFrame: sh.endFrame,
                        totalFrames,
                        fps,
                        width,
                        height,
                        duration,
                        segmentMp4: sh.segPath,
                        audioPath: '',
                        onFrameCaptured: () => {
                            doneFrames += 1;
                            reportProgress(doneFrames, doneFrames === totalFrames);
                            const pct = Math.round((doneFrames / totalFrames) * 100);
                            if ((pct - lastLoggedPct >= 15 && doneFrames % 10 === 0) || doneFrames === totalFrames) {
                                lastLoggedPct = pct;
                                process.stdout.write(`[HTML->MP4][${workerCount}x] Frame ${doneFrames}/${totalFrames} (${pct}%)\n`);
                            }
                        },
                    })
                )
            );

            const concatListPath = path.join(shardTmpDir, 'list.txt');
            const concatLines = shards.map((sh) => `file '${sh.segPath.replace(/'/g, "'\\''")}'`).join('\n') + '\n';
            fs.writeFileSync(concatListPath, concatLines, 'utf8');

            const hasAudio = Boolean(audioPath && fs.existsSync(audioPath));
            const muxArgs = ['-y', '-f', 'concat', '-safe', '0', '-i', concatListPath];
            if (hasAudio) {
                muxArgs.push('-i', audioPath);
            }
            muxArgs.push('-map', '0:v:0');
            if (hasAudio) {
                muxArgs.push('-map', '1:a:0', '-c:v', 'copy', '-c:a', 'aac', '-b:a', '192k', '-t', String(duration));
            } else {
                muxArgs.push('-c:v', 'copy', '-an', '-t', String(duration));
            }
            muxArgs.push('-movflags', '+faststart', outputMp4);
            execFileSync(ffmpegBin, muxArgs, { stdio: 'pipe' });
        }

        const stat = fs.statSync(outputMp4);
        console.log(JSON.stringify({
            ok: true,
            html: htmlPath,
            output: outputMp4,
            width,
            height,
            fps,
            workers: workerCount,
            duration_seconds: duration,
            frames: totalFrames,
            bytes: stat.size,
        }));
    } finally {
        if (shardTmpDir) {
            try { fs.rmSync(shardTmpDir, { recursive: true, force: true }); } catch { }
        }
        await Promise.race([
            browser.close().catch(() => {}),
            new Promise((resolve) => setTimeout(resolve, 8000)),
        ]);
    }
}

main().catch((err) => {
    console.error(err?.stack || String(err));
    process.exit(1);
});
