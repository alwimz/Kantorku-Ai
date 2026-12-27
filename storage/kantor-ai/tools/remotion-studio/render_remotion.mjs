#!/usr/bin/env node
/**
 * Kantor AI Remotion Studio Renderer:
 * - Generates Indonesian neural voiceover & word timings via Edge TTS
 * - Supports per-project bespoke React scenes (`docs/CustomMotionScene.jsx`) OR procedural 2D / Three.js 3D MotionComposition
 * - Mixes subtle procedural SFX / ambient atmosphere underneath voiceover via FFmpeg
 */
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import crypto from 'node:crypto';
import util from 'node:util';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { bundle } from '@remotion/bundler';
import { renderMedia, selectComposition } from '@remotion/renderer';

function parseArgs(argv) {
    const out = {};
    for (let i = 2; i < argv.length; i += 1) {
        if (argv[i].startsWith('--')) {
            const key = argv[i].slice(2);
            if (i + 1 < argv.length && !argv[i + 1].startsWith('--')) {
                out[key] = argv[i + 1];
                i += 1;
            } else {
                out[key] = true;
            }
        }
    }
    return out;
}

function fileToDataUri(absPath) {
    if (!absPath || !fs.existsSync(absPath)) return '';
    const ext = path.extname(absPath).toLowerCase();
    const mime = ext === '.png' ? 'image/png' : ext === '.webp' ? 'image/webp' : ext === '.svg' ? 'image/svg+xml' : 'image/jpeg';
    const b64 = fs.readFileSync(absPath).toString('base64');
    return `data:${mime};base64,${b64}`;
}

function groupSubtitleChunks(boundaries, maxWords = 4) {
    const rawChunks = [];
    let buf = [];
    for (const item of boundaries || []) {
        buf.push(item);
        const t = String(item.text || '');
        const atStrongEnd = /[.;:!?]$/.test(t);
        const atSoftComma = t.endsWith(',') && buf.length >= 2;
        if (buf.length >= maxWords || (atStrongEnd && buf.length >= 2) || atSoftComma) {
            rawChunks.push({ words: buf, start: Number(buf[0].start), end: Number(buf[buf.length - 1].end) });
            buf = [];
        }
    }
    if (buf.length > 0) {
        if (
            buf.length === 1 &&
            rawChunks.length > 0 &&
            Number(buf[0].start) - rawChunks[rawChunks.length - 1].end < 0.65 &&
            rawChunks[rawChunks.length - 1].words.length <= maxWords
        ) {
            rawChunks[rawChunks.length - 1].words.push(buf[0]);
            rawChunks[rawChunks.length - 1].end = Number(buf[0].end);
        } else {
            rawChunks.push({ words: buf, start: Number(buf[0].start), end: Number(buf[buf.length - 1].end) });
        }
    }
    return rawChunks.map((ch, idx) => {
        const next = rawChunks[idx + 1];
        const gap = next ? Number(next.start) - ch.end : 99;
        // Bridge gaps <= 1.2s so subtitle box stays steady without blinking between phrases
        const effectiveEnd = next
            ? gap <= 1.2
                ? Math.max(ch.start + 0.08, Number(next.start))
                : Math.max(ch.start + 0.08, ch.end + 0.25)
            : ch.end + 0.35;
        return { ...ch, effective_end: effectiveEnd };
    });
}

function prepareEntryPoint(__dirname, workspace, contentType = 'animation_2d') {
    const customPath = path.join(workspace, 'docs', 'CustomMotionScene.jsx');
    if (!fs.existsSync(customPath)) {
        return { entryPoint: path.join(__dirname, 'src', 'index.js'), cleanupDir: null };
    }
    if (contentType === 'animation_3d') {
        const srcText = fs.readFileSync(customPath, 'utf8');
        const usesReal3D = /ThreeScene3D|from ['"]three['"]|THREE\./.test(srcText);
        if (!usesReal3D) {
            return { entryPoint: path.join(__dirname, 'src', 'index.js'), cleanupDir: null };
        }
    }

    const workSrc = fs.mkdtempSync(path.join(__dirname, '.tmp-scene-'));
    fs.cpSync(path.join(__dirname, 'src'), workSrc, { recursive: true });
    let customSrc = fs.readFileSync(customPath, 'utf8');
    customSrc = customSrc.replace(
        /(from\s+['"])(?:\.\.?\/)+(?:remotion-studio\/src\/)?StudioKit(?:\.jsx?)?(['"])/g,
        '$1./StudioKit.jsx$2'
    );
    fs.writeFileSync(path.join(workSrc, 'CustomMotionScene.jsx'), customSrc, 'utf8');
    if (fs.existsSync(path.join(workSrc, 'StudioKit.jsx')) && !fs.existsSync(path.join(workSrc, 'StudioKit.js'))) {
        fs.writeFileSync(path.join(workSrc, 'StudioKit.js'), "export * from './StudioKit.jsx';\n", 'utf8');
    }
    const rootJsx = `import React from 'react';
import { Composition } from 'remotion';
import { MotionComposition } from './MotionComposition.jsx';
import CustomMotionScene from './CustomMotionScene.jsx';

const WrappedMotion = (props) => <MotionComposition {...props} custom_component={CustomMotionScene} />;

export const RemotionRoot = () => (
    <Composition
        id="KantorMotion9x16"
        component={WrappedMotion}
        durationInFrames={450}
        fps={30}
        width={1080}
        height={1920}
        calculateMetadata={({ props }) => ({
            durationInFrames: Math.round(Math.max(5, Math.min(1200, Number(props?.duration_seconds || 15))) * 30),
        })}
        defaultProps={{ product_title: 'Animasi Kustom', duration_seconds: 15, scenes: [], scene_timings: [], subtitle_chunks: [] }}
    />
);
`;
    fs.writeFileSync(path.join(workSrc, 'Root.jsx'), rootJsx);

    return { entryPoint: path.join(workSrc, 'index.js'), cleanupDir: workSrc };
}

function resolveStudioBgmAsset({ toolsDir, pythonBin, styleKey = '', contentType = '', genre = '', bgmTrack = '' }) {
    const studioAudioDir = path.join(toolsDir, 'studio-audio');
    const generatorScript = path.join(studioAudioDir, 'generate_studio_bgm_sfx.py');
    const requiredFiles = [
        'bgm_explainer.wav',
        'bgm_upbeat.wav',
        'bgm_cinematic.wav',
        'bgm_mystery.wav',
        'bgm_comedy.wav',
        'bgm_medical_pulse.wav',
        'bgm_home_craft.wav',
        'bgm_lofi_chill.wav',
        'bgm_luxury_velvet.wav',
        'bgm_tech_synth.wav',
        'bgm_nusantara_epic.wav',
        'bgm_curious_marimba.wav',
        'bgm_story_piano.wav',
        'sfx_whoosh.wav',
        'sfx_whip_whoosh.wav',
        'sfx_footsteps.wav',
        'sfx_water.wav',
        'sfx_heartbeat.wav',
        'sfx_eerie_wind.wav',
        'sfx_creak_knock.wav',
        'sfx_metallic_click.wav',
        'sfx_scan_tech.wav',
        'sfx_sizzle_heat.wav',
        'sfx_pop_alert.wav',
        'sfx_chime_sparkle.wav',
        'sfx_soft_pop.wav',
        'sfx_camera_shutter.wav',
        'sfx_fabric_pillow.wav',
        'sfx_brush_scrub.wav',
        'sfx_spray_mist.wav',
        'sfx_electric_zap.wav',
        'sfx_glass_ding.wav',
        'sfx_page_turn.wav',
        'sfx_deep_impact.wav',
        'sfx_rock_crack.wav',
        'sfx_heavy_thud.wav',
        'sfx_thunder_storm.wav',
        'sfx_earth_rumble.wav',
        'sfx_wood_grow.wav',
        'sfx_cartoon_boing.wav',
        'sfx_stone_bounce.wav',
        'sfx_counter_tick.wav',
    ];
    const missingAny = requiredFiles.some((f) => !fs.existsSync(path.join(studioAudioDir, f)));
    if (missingAny && fs.existsSync(generatorScript)) {
        try {
            execFileSync(pythonBin || (process.platform === 'win32' ? 'python' : 'python3'), [generatorScript], { stdio: 'pipe' });
        } catch {
            // Safe fallback if generator fails
        }
    }

    const hay = `${styleKey} ${contentType} ${genre}`.toLowerCase();
    let hashSeed = 0;
    for (let i = 0; i < hay.length; i += 1) {
        hashSeed = ((hashSeed << 5) - hashSeed + hay.charCodeAt(i)) | 0;
    }
    const pickPool = (pool) => pool[Math.abs(hashSeed) % pool.length];

    let bgmName = 'bgm_explainer.wav';
    const requestedBgm = String(bgmTrack || '').trim();
    const requestedBgmFile = requestedBgm
        ? (requestedBgm.endsWith('.wav') ? requestedBgm : `${requestedBgm}.wav`)
        : '';
    if (requestedBgmFile && fs.existsSync(path.join(studioAudioDir, requestedBgmFile))) {
        bgmName = requestedBgmFile;
    } else if (/(metafora_bisu|cerita_bisu_metafora)/.test(hay) && fs.existsSync(path.join(studioAudioDir, 'bgm_story_piano.wav'))) {
        bgmName = 'bgm_story_piano.wav';
    } else if (/(youtube_long_doc|25d_dokumenter_alwi|kasus_dalam_negeri|kasus_luar_negeri|kasus_misteri_nyata)/.test(hay) && fs.existsSync(path.join(studioAudioDir, 'bgm_kasus_misteri.wav'))) {
        bgmName = 'bgm_kasus_misteri.wav';
    } else if (/(pelita|mistis|horor|merinding|senyap|misteri|kubur|hantu|angker)/.test(hay)) {
        bgmName = 'bgm_mystery.wav';
    } else if (/(cerita_akar|motivasi|inspirasi|parabel|perjuangan|quotes|teduh|temaram|batin)/.test(hay)) {
        bgmName = pickPool(['bgm_story_piano.wav', 'bgm_cinematic.wav']);
    } else if (/(flatlife|komedi|meme|parodi|lucu)/.test(hay)) {
        bgmName = pickPool(['bgm_comedy.wav', 'bgm_curious_marimba.wav']);
    } else if (/(luxury_dark|parfum|skincare|emas|mewah|elegan)/.test(hay)) {
        bgmName = pickPool(['bgm_luxury_velvet.wav', 'bgm_cinematic.wav']);
    } else if (/(sejarah|storybook|arsip|kliping|nusantara|kerajaan)/.test(hay)) {
        bgmName = pickPool(['bgm_nusantara_epic.wav', 'bgm_cinematic.wav']);
    } else if (/(clay|lempung|paperworld|anime_lofi|pastel|santai|kopi)/.test(hay)) {
        bgmName = pickPool(['bgm_lofi_chill.wav', 'bgm_curious_marimba.wav']);
    } else if (/(precision|blueprint|terminal|cyber|teknologi|gadget|voxel)/.test(hay)) {
        bgmName = pickPool(['bgm_tech_synth.wav', 'bgm_medical_pulse.wav']);
    } else if (/(masalah_rumah|cek_rumah|rumah|bongkar|diy|pipa|dapur)/.test(hay)) {
        bgmName = pickPool(['bgm_home_craft.wav', 'bgm_curious_marimba.wav', 'bgm_explainer.wav']);
    } else if (/(kesehatan|sinyal_tubuh|tubuh|anatomi|medis)/.test(hay)) {
        bgmName = pickPool(['bgm_medical_pulse.wav', 'bgm_curious_marimba.wav', 'bgm_explainer.wav']);
    } else if (/(cinestory|cerita|drama)/.test(hay)) {
        bgmName = pickPool(['bgm_cinematic.wav', 'bgm_lofi_chill.wav']);
    } else if (/(lantang|panelverse|kaset|video_ugc|promo|racun|upbeat|fashion)/.test(hay)) {
        bgmName = pickPool(['bgm_upbeat.wav', 'bgm_luxury_velvet.wav']);
    } else {
        bgmName = pickPool(['bgm_curious_marimba.wav', 'bgm_explainer.wav', 'bgm_medical_pulse.wav']);
    }
    const bgmPath = path.join(studioAudioDir, bgmName);
    const whooshPath = path.join(studioAudioDir, 'sfx_whoosh.wav');
    return {
        studioAudioDir,
        bgmName,
        bgmPath: fs.existsSync(bgmPath) ? bgmPath : '',
        whooshPath: fs.existsSync(whooshPath) ? whooshPath : '',
    };
}

function matchContextualSfxName(scene, idx, totalScenes, genreHay = '') {
    const isHorrorGenre = /(horor|mistis|pelita|merinding|creepypasta)/.test(genreHay);
    const rawCue = String(scene?.sfx_cue || scene?.sfx || '').toLowerCase().trim();
    const bodyText = `${String(scene?.title || '')} ${String(scene?.visual_direction || '')} ${String(scene?.voiceover_segment || '')} ${String(scene?.caption || '')}`.toLowerCase();

    // 1. Honor explicit valid sfx_cue from UGC_VIDEO_PLAN.json FIRST so body text words ('langkah', 'lorong', 'panas') never hijack it!
    if (rawCue) {
        if (/^(none|silent|off|tanpa)$/.test(rawCue)) return '';
        if (rawCue.includes('laugh') || rawCue.includes('tertawa') || rawCue.includes('ketawa')) return 'sfx_crowd_laugh.wav';
        if (rawCue.includes('crash') || rawCue.includes('nabrak') || rawCue.includes('tabrak') || rawCue.includes('bentur')) return 'sfx_crash_impact.wav';
        if (rawCue.includes('snap') || rawCue.includes('patah')) return 'sfx_wood_snap.wav';
        if (rawCue.includes('lightning') || rawCue.includes('petir') || rawCue.includes('kilat')) return 'sfx_lightning_bolt.wav';
        if (rawCue.includes('gasp') || rawCue.includes('kaget') || rawCue.includes('shock')) return 'sfx_gasp_shock.wav';
        if (rawCue.includes('applause') || rawCue.includes('clap') || rawCue.includes('tepuk')) return 'sfx_applause_clap.wav';
        if (rawCue.includes('siren') || rawCue.includes('alarm')) return 'sfx_siren_alarm.wav';
        if (rawCue.includes('crumple') || rawCue.includes('robek')) return 'sfx_paper_crumple.wav';
        if (rawCue.includes('engine') || rawCue.includes('motor') || rawCue.includes('mobil')) return 'sfx_engine_rev.wav';
        if (rawCue.includes('bird') || rawCue.includes('burung') || rawCue.includes('pagi')) return 'sfx_bird_morning.wav';
        if (rawCue.includes('rain') || rawCue.includes('hujan') || rawCue.includes('gerimis')) return 'sfx_rain_gentle.wav';
        if (rawCue.includes('wind_gust') || rawCue.includes('gust') || rawCue.includes('angin_kencang')) return 'sfx_wind_gust.wav';
        if (rawCue.includes('fire') || rawCue.includes('crackle') || rawCue.includes('api') || rawCue.includes('bara')) return 'sfx_fire_crackle.wav';
        if (rawCue.includes('shatter') || rawCue.includes('pecah_kaca')) return 'sfx_glass_shatter.wav';
        if (rawCue.includes('bubble_pop') || rawCue.includes('gelembung')) return 'sfx_bubble_pop.wav';
        if (rawCue.includes('coin') || rawCue.includes('clink') || rawCue.includes('koin') || rawCue.includes('uang')) return 'sfx_coin_clink.wav';
        if (rawCue.includes('clock') || rawCue.includes('detak_jam')) return 'sfx_clock_tick.wav';
        if (rawCue.includes('crowd') || rawCue.includes('cheer') || rawCue.includes('stadion') || rawCue.includes('sorak')) return 'sfx_crowd_cheer.wav';
        if (rawCue.includes('whistle') || rawCue.includes('peluit')) return 'sfx_whistle_blow.wav';
        if (rawCue.includes('keyboard') || rawCue.includes('type') || rawCue.includes('ketik')) return 'sfx_keyboard_type.wav';
        if (rawCue.includes('door_slam') || rawCue.includes('slam') || rawCue.includes('banting')) return 'sfx_door_slam.wav';
        if (rawCue.includes('riser') || rawCue.includes('tension') || rawCue.includes('reveal')) return 'sfx_riser_tension.wav';
        if (rawCue.includes('fanfare') || rawCue.includes('triumph') || rawCue.includes('victory')) return 'sfx_success_fanfare.wav';
        if (rawCue.includes('rock_crack') || rawCue.includes('crack') || rawCue.includes('retak')) return 'sfx_rock_crack.wav';
        if (rawCue.includes('heavy_thud') || rawCue.includes('thud') || rawCue.includes('tumbang')) return 'sfx_heavy_thud.wav';
        if (rawCue.includes('thunder') || rawCue.includes('storm') || rawCue.includes('badai')) return 'sfx_thunder_storm.wav';
        if (rawCue.includes('earth_rumble') || rawCue.includes('rumble') || rawCue.includes('quake') || rawCue.includes('shake')) return 'sfx_earth_rumble.wav';
        if (rawCue.includes('wood_grow') || rawCue.includes('grow') || rawCue.includes('root') || rawCue.includes('akar')) return 'sfx_wood_grow.wav';
        if (rawCue.includes('cartoon_boing') || rawCue.includes('boing') || rawCue.includes('sprout')) return 'sfx_cartoon_boing.wav';
        if (rawCue.includes('stone_bounce') || rawCue.includes('bounce') || rawCue.includes('pebble')) return 'sfx_stone_bounce.wav';
        if (rawCue.includes('counter_tick') || rawCue.includes('counter') || rawCue.includes('tick')) return 'sfx_counter_tick.wav';
        if (rawCue.includes('whip_whoosh') || rawCue.includes('whip')) return 'sfx_whip_whoosh.wav';
        if (rawCue.includes('electric') || rawCue.includes('zap') || rawCue.includes('tingle')) return 'sfx_electric_zap.wav';
        if (rawCue.includes('pillow') || rawCue.includes('fabric') || rawCue.includes('cushion') || rawCue.includes('foam')) return 'sfx_fabric_pillow.wav';
        if (rawCue.includes('brush') || rawCue.includes('scrub') || rawCue.includes('wipe')) return 'sfx_brush_scrub.wav';
        if (rawCue.includes('spray') || rawCue.includes('mist') || rawCue.includes('spritz')) return 'sfx_spray_mist.wav';
        if (rawCue.includes('shutter') || rawCue.includes('focus') || rawCue.includes('zoom')) return 'sfx_camera_shutter.wav';
        if (rawCue.includes('glass') || rawCue.includes('ding') || rawCue.includes('stat')) return 'sfx_glass_ding.wav';
        if (rawCue.includes('page') || rawCue.includes('paper') || rawCue.includes('book')) return 'sfx_page_turn.wav';
        if (rawCue.includes('impact') || rawCue.includes('boom')) return 'sfx_deep_impact.wav';
        if (rawCue.includes('soft_pop') || rawCue.includes('bubble')) return 'sfx_soft_pop.wav';
        if (rawCue.includes('scan_tech') || rawCue.includes('scan') || rawCue.includes('sensor')) return 'sfx_scan_tech.wav';
        if (rawCue.includes('metallic') || rawCue.includes('click') || rawCue.includes('mouse')) return 'sfx_metallic_click.wav';
        if (rawCue.includes('water') || rawCue.includes('air') || rawCue.includes('droplet') || rawCue.includes('kompres')) return 'sfx_water.wav';
        if (rawCue.includes('chime') || rawCue.includes('sparkle') || rawCue.includes('success')) return 'sfx_chime_sparkle.wav';
        if (rawCue.includes('pop') || rawCue.includes('alert')) return 'sfx_pop_alert.wav';
        if (rawCue.includes('creak') || rawCue.includes('knock')) return 'sfx_creak_knock.wav';
        if (rawCue.includes('whoosh') || rawCue.includes('swoosh')) return 'sfx_whoosh.wav';
        if (isHorrorGenre && rawCue.includes('wind')) return 'sfx_eerie_wind.wav';
        if ((isHorrorGenre || /\b(jantung|detak jantung|kardio)\b/.test(bodyText)) && rawCue.includes('heart')) return 'sfx_heartbeat.wav';
        if (rawCue.includes('footstep') && (/(metafora_bisu|cerita_bisu_metafora)/.test(genreHay) || /\b(kaki|sepatu|melangkah pergi|berjalan kaki|lari|mendaki)\b/.test(bodyText))) return 'sfx_footsteps.wav';
        if (rawCue.includes('sizzle') && /\b(goreng|wajan|kompor|mendidih|gosong|soda api)\b/.test(bodyText)) return 'sfx_sizzle_heat.wav';
    }

    // 2. Fallback contextual scan on bodyText (strictly literal physical actions — NO figurative 'langkah', 'jalan', 'lorong', or 'panas'!)
    if (/\b(suara langkah kaki|berjalan kaki|melangkah pergi|berlari kencang|mendaki gunung)\b/.test(bodyText)) return 'sfx_footsteps.wav';
    if (/\b(ketuk pintu|buka pintu|pintu berderit|jendela berderit)\b/.test(bodyText)) return 'sfx_creak_knock.wav';
    if (/\b(kesemutan|setrum|korsleting|listrik|kebas menjalar)\b/.test(bodyText)) return 'sfx_electric_zap.wav';
    if (/\b(bantal|kasur|memory foam|bantalan empuk|kain lembut|handuk lembut)\b/.test(bodyText)) return 'sfx_fabric_pillow.wav';
    if (/\b(sikat|menyikat|gosok|menggosok|sisir silikon|keramas)\b/.test(bodyText)) return 'sfx_brush_scrub.wav';
    if (/\b(semprot|menyemprot|parfum|body mist|spray)\b/.test(bodyText)) return 'sfx_spray_mist.wav';
    if (/\b(halaman buku|arsip|kertas|dokumen)\b/.test(bodyText)) return 'sfx_page_turn.wav';
    if (/\b(air mengalir|mandi|basuh|keran|wastafel|hujan|tetes air|siraman|cuci|kompres air|kompres sejuk|minum air)\b/.test(bodyText)) return 'sfx_water.wav';
    if (isHorrorGenre && (/(hantu|parakan|mistis|horor|angker|angin malam|kabut|bayangan|merinding|sukma)/.test(bodyText) || idx === 0)) return 'sfx_eerie_wind.wav';
    if (/\b(gosong|menggoreng|wajan panas|kompor menyala|air mendidih|soda api mendesis)\b/.test(bodyText)) return 'sfx_sizzle_heat.wav';
    if ((isHorrorGenre && /(jantung|denyut|panik|tegang)/.test(bodyText)) || /\b(detak jantung|denyut jantung|kardio)\b/.test(bodyText)) return 'sfx_heartbeat.wav';
    if (idx === totalScenes - 1 || /\b(solusi|lega|pulih|sembuh|bebas nyeri|aman nyaman)\b/.test(bodyText)) return 'sfx_chime_sparkle.wav';
    if (/\b(1 dari|persen|%|juta orang|statistik|fakta unik)\b/.test(bodyText)) return 'sfx_glass_ding.wav';
    if (/\b(mouse|klik|pisau|cukur|bilah|logam|pinset|kunci|katup|alat)\b/.test(bodyText)) return 'sfx_metallic_click.wav';
    if (/\b(mikro|penampang|cutaway|zoom|lensa)\b/.test(bodyText)) return 'sfx_camera_shutter.wav';
    if (/\b(saraf|anatomi|sensor|ukur|derajat|mmhg|data)\b/.test(bodyText)) return 'sfx_scan_tech.wav';
    if (/\b(jangan|bahaya|awas|tersumbat|mampet|bocor|terjepit)\b/.test(bodyText)) return 'sfx_pop_alert.wav';
    return 'sfx_soft_pop.wav';
}

function buildPrecisionMultiSfxEvents({
    scenes = [],
    sceneTimings = [],
    durationSeconds = 15,
    studioAudioDir = '',
    genreHay = '',
    htmlSfxEvents = [],
    wordBoundaries = [],
    whooshPath = '',
}) {
    const scList = Array.isArray(scenes) ? scenes : [];
    const total = Math.max(1, scList.length);
    const dur = Math.max(2, Number(durationSeconds || 15));
    const fallbackStep = dur / total;
    const isHorrorGenre = /(horor|mistis|pelita|merinding|creepypasta)/.test(genreHay);

    const resolveCueToFile = (cueName, sceneCtx = null, idx = 0) => {
        const c = String(cueName || '').trim();
        if (!c) return '';
        const directPath = path.join(studioAudioDir, c.endsWith('.wav') ? c : `sfx_${c}.wav`);
        if (fs.existsSync(directPath)) return path.basename(directPath);
        return matchContextualSfxName({ ...(sceneCtx || {}), sfx_cue: c }, idx, total, genreHay);
    };

    const candidates = [];
    const pushCandidate = (priority, timeSec, file, gain = 0.24) => {
        if (!file) return;
        const wavPath = path.join(studioAudioDir, file);
        if (!fs.existsSync(wavPath)) return;
        const t = Number(timeSec);
        if (!Number.isFinite(t) || t < 0.04 || t > dur - 0.18) return;
        candidates.push({
            priority,
            timeSec: Number(t.toFixed(2)),
            file,
            path: wavPath,
            gain: Number(Math.max(0.12, Math.min(0.42, gain)).toFixed(2)),
        });
    };

    // 1. Exact Animation Timeline Micro-SFX from KantorMotion (`window.__KANTOR_SFX_EVENTS__`)
    if (Array.isArray(htmlSfxEvents)) {
        for (const ev of htmlSfxEvents) {
            if (!ev || !ev.sfx) continue;
            const sIdx = Math.max(0, Math.min(total - 1, Number(ev.sceneIndex || 0)));
            const baseStart = ev.isGlobal
                ? 0
                : (Number.isFinite(Number(sceneTimings?.[sIdx]?.start)) ? Number(sceneTimings[sIdx].start) : sIdx * fallbackStep);
            const file = resolveCueToFile(ev.sfx, scList[sIdx], sIdx);
            pushCandidate(1, baseStart + Number(ev.localT || 0), file, Number(ev.gain || 0.23));
        }
    }

    // 2. Explicit per-scene `scenes[i].sfx_events` (`[{ at_word: "retak", sfx: "rock_crack" }, { offset_sec: 1.8, sfx: "soft_pop" }]`)
    const words = Array.isArray(wordBoundaries) ? wordBoundaries : [];
    for (let i = 0; i < scList.length; i += 1) {
        const sc = scList[i];
        const sStart = Number.isFinite(Number(sceneTimings?.[i]?.start)) ? Number(sceneTimings[i].start) : i * fallbackStep;
        const sEnd = Number.isFinite(Number(sceneTimings?.[i]?.end)) ? Number(sceneTimings[i].end) : (sStart + fallbackStep);
        if (Array.isArray(sc?.sfx_events)) {
            for (const sev of sc.sfx_events) {
                if (!sev || !sev.sfx) continue;
                const file = resolveCueToFile(sev.sfx, sc, i);
                let hitTime = null;
                if (sev.at_word) {
                    const needle = String(sev.at_word).toLowerCase().replace(/[^a-z0-9]/g, '');
                    const matchedW = words.find((w) => {
                        const ws = Number(w.start ?? w.offset ?? 0);
                        const wt = String(w.text ?? w.word ?? '').toLowerCase().replace(/[^a-z0-9]/g, '');
                        return ws >= sStart - 0.15 && ws <= sEnd + 0.15 && wt.includes(needle);
                    });
                    if (matchedW) hitTime = Math.max(0.05, Number(matchedW.start ?? 0) - 0.03);
                }
                if (hitTime === null && (sev.offset_sec !== undefined || sev.at_sec !== undefined)) {
                    hitTime = sStart + Number(sev.offset_sec ?? sev.at_sec ?? 0);
                }
                if (hitTime !== null) pushCandidate(1, hitTime, file, Number(sev.gain || 0.25));
            }
        }
    }

    // Track which scenes already have explicit precision SFX from timeline or sfx_events
    const scenesWithExplicitSfx = new Set();
    if (Array.isArray(htmlSfxEvents)) {
        for (const ev of htmlSfxEvents) {
            if (!ev || !ev.sfx) continue;
            const sIdx = Math.max(0, Math.min(total - 1, Number(ev.sceneIndex || 0)));
            scenesWithExplicitSfx.add(sIdx);
        }
    }
    for (let i = 0; i < scList.length; i += 1) {
        if (Array.isArray(scList[i]?.sfx_events) && scList[i].sfx_events.length > 0) {
            scenesWithExplicitSfx.add(i);
        }
    }

    // 3. Automatic Word-Boundary Physical Action Foley (always fires on concrete physical words like petir/hujan/angin/tertawa/nabrak/patah!)
    const wordActionRules = [
        { rx: /^(tertawa|ketawa|menertawakan|ngakak|mengejek|cemooh|ditertawakan)$/i, file: 'sfx_crowd_laugh.wav', gain: 0.34 },
        { rx: /^(tabrak|nabrak|menabrak|bertabrakan|bentur|membentur|tubruk|hantam|menghantam)$/i, file: 'sfx_crash_impact.wav', gain: 0.38 },
        { rx: /^(patah|mematahkan|terpatah|putus|terputus)$/i, file: 'sfx_wood_snap.wav', gain: 0.36 },
        { rx: /^(petir|kilat|halilintar|menyambar)$/i, file: 'sfx_lightning_bolt.wav', gain: 0.36 },
        { rx: /^(retak|meretak|pecah|terbelah|membelah)$/i, file: 'sfx_rock_crack.wav', gain: 0.36 },
        { rx: /^(tumbang|roboh|ambruk|terjatuh)$/i, file: 'sfx_heavy_thud.wav', gain: 0.36 },
        { rx: /^(badai|guntur|gemuruh)$/i, file: 'sfx_thunder_storm.wav', gain: 0.32 },
        { rx: /^(berguncang|gempa|bergetar|guncangan)$/i, file: 'sfx_earth_rumble.wav', gain: 0.30 },
        { rx: /^(hujan|gerimis|rintik|deras)$/i, file: 'sfx_rain_gentle.wav', gain: 0.30 },
        { rx: /^(angin|hembusan|bertiup|kencang)$/i, file: 'sfx_wind_gust.wav', gain: 0.30 },
        { rx: /^(kaget|terkejut|syok|terbelalak)$/i, file: 'sfx_gasp_shock.wav', gain: 0.28 },
        { rx: /^(tepuk|apresiasi|salut|kagum)$/i, file: 'sfx_applause_clap.wav', gain: 0.30 },
        { rx: /^(sirine|alarm|darurat)$/i, file: 'sfx_siren_alarm.wav', gain: 0.28 },
        { rx: /^(robek|diremas|meremas|kertas)$/i, file: 'sfx_paper_crumple.wav', gain: 0.28 },
        { rx: /^(motor|mobil|mesin|melaju)$/i, file: 'sfx_engine_rev.wav', gain: 0.28 },
        { rx: /^(burung|fajar|sunrise|terbit)$/i, file: 'sfx_bird_morning.wav', gain: 0.26 },
        { rx: /^(akar|akarnya|tunas|menggali|menembus)$/i, file: 'sfx_wood_grow.wav', gain: 0.26 },
        { rx: /^(tertimbun|bebatuan|memantul|kerikil)$/i, file: 'sfx_stone_bounce.wav', gain: 0.28 },
        { rx: /^(api|terbakar|bara|menyala)$/i, file: 'sfx_fire_crackle.wav', gain: 0.28 },
        { rx: /^(kaca|berkeping)$/i, file: 'sfx_glass_shatter.wav', gain: 0.32 },
        { rx: /^(gelembung|busa|menggelegak)$/i, file: 'sfx_bubble_pop.wav', gain: 0.26 },
        { rx: /^(uang|koin|untung|cuan|triliun|miliar)$/i, file: 'sfx_coin_clink.wav', gain: 0.26 },
        { rx: /^(gol|stadion|suporter|juara|sorak)$/i, file: 'sfx_crowd_cheer.wav', gain: 0.30 },
        { rx: /^(peluit|wasit|kick-off)$/i, file: 'sfx_whistle_blow.wav', gain: 0.28 },
        { rx: /^(ketik|kode|program|server)$/i, file: 'sfx_keyboard_type.wav', gain: 0.24 },
        { rx: /^(cipratan|mencebur|menyiram|membilas)$/i, file: 'sfx_water.wav', gain: 0.32 },
        { rx: /^(berhari-hari|berminggu-minggu|kalender)$/i, file: 'sfx_counter_tick.wav', gain: 0.24 },
        { rx: /^(kesemutan|setrum|listrik)$/i, file: 'sfx_electric_zap.wav', gain: 0.28 },
    ];
    let lastAutoWordFile = '';
    let lastAutoWordTime = -10;
    for (const w of words) {
        const cleanW = String(w?.text ?? w?.word ?? '').replace(/^[^a-zA-Z0-9]+|[^a-zA-Z0-9-]+$/g, '');
        if (!cleanW) continue;
        const ws = Number(w?.start ?? 0);
        if (!Number.isFinite(ws) || ws < 0.25) continue;
        for (const rule of wordActionRules) {
            if (rule.rx.test(cleanW)) {
                if (rule.file === lastAutoWordFile && (ws - lastAutoWordTime) < 6.5) break;
                if (!isHorrorGenre && rule.file === 'sfx_eerie_wind.wav') break;
                pushCandidate(2, Math.max(0.08, ws - 0.03), rule.file, rule.gain);
                lastAutoWordFile = rule.file;
                lastAutoWordTime = ws;
                break;
            }
        }
    }

    // 4. Scene Primary Anchor Foley ONLY when a scene has NO explicit timeline/word SFX (prevents unrelated fallback pops/bloops!)
    let prevSfx = '';
    for (let i = 0; i < scList.length; i += 1) {
        if (scenesWithExplicitSfx.has(i)) continue;
        const rawCue = String(scList[i]?.sfx_cue || scList[i]?.sfx || '').trim().toLowerCase();
        if (rawCue === 'none' || rawCue === 'silent' || rawCue === 'off') continue;
        let sfxName = matchContextualSfxName(scList[i], i, total, genreHay);
        if (!sfxName) continue;
        if (sfxName === prevSfx && sfxName !== 'sfx_chime_sparkle.wav') {
            continue;
        }
        prevSfx = sfxName;
        const startSec = Number.isFinite(Number(sceneTimings?.[i]?.start))
            ? Number(sceneTimings[i].start)
            : (i * fallbackStep);
        pushCandidate(3, Math.min(dur - 0.5, Math.max(0.18, startSec + 0.30)), sfxName, 0.26);
    }

    // 5. Scene Transition Whooshes ONLY when transitioning without nearby explicit camera/action SFX (never spam whoosh on calm holds!)
    if (whooshPath && fs.existsSync(whooshPath) && scenesWithExplicitSfx.size < Math.ceil(total * 0.5)) {
        const transitions = computeTransitionSeconds(sceneTimings, scList.length || 1, dur);
        for (const tr of transitions) {
            const hasNearbyExplicit = candidates.some((c) => c.priority <= 2 && Math.abs(c.timeSec - tr) < 1.35);
            if (!hasNearbyExplicit) {
                pushCandidate(4, Math.max(0.05, tr - 0.08), 'sfx_whoosh.wav', 0.16);
            }
        }
    }

    const byPriority = [...candidates].sort((a, b) => (a.priority - b.priority) || (a.timeSec - b.timeSec));
    const selected = [];
    const MIN_GAP_SEC = 0.55;
    const SAME_FILE_COOLDOWN_SEC = 6.5;
    const MAX_EVENTS = 44;
    for (const cand of byPriority) {
        if (selected.length >= MAX_EVENTS) break;
        const clashes = selected.some((ex) => Math.abs(ex.timeSec - cand.timeSec) < MIN_GAP_SEC);
        const repeatsTooSoon = cand.priority >= 2 && selected.some((ex) => ex.file === cand.file && Math.abs(ex.timeSec - cand.timeSec) < SAME_FILE_COOLDOWN_SEC);
        if (!clashes && !repeatsTooSoon) {
            selected.push(cand);
        }
    }

    return selected.sort((a, b) => a.timeSec - b.timeSec);
}

function computeTransitionSeconds(sceneTimings, scenesCount, durationSeconds) {
    const dur = Math.max(1, Number(durationSeconds || 15));
    const rawTransitions = [];
    if (Array.isArray(sceneTimings) && sceneTimings.length > 1) {
        for (let i = 1; i < sceneTimings.length; i += 1) {
            const st = Number(sceneTimings[i]?.start || 0);
            if (Number.isFinite(st) && st > 0.35 && st < dur - 0.35) {
                rawTransitions.push(st);
            }
        }
    } else if (Number(scenesCount) > 1) {
        const count = Number(scenesCount);
        const step = dur / count;
        for (let i = 1; i < count; i += 1) {
            const st = i * step;
            if (st > 0.35 && st < dur - 0.35) {
                rawTransitions.push(st);
            }
        }
    }
    return rawTransitions.slice(0, 16);
}

function muxAudioWithSfx(ffmpegBin, silentMp4, voiceM4a, outputMp4, opts = {}) {
    const {
        toolsDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..'),
        pythonBin = process.platform === 'win32' ? 'python' : 'python3',
        workspace = '',
        styleKey = '',
        contentType = '',
        genre = '',
        durationSeconds = 15,
        sceneTimings = [],
        scenes = [],
        scenesCount = 1,
        htmlSfxEvents = [],
        wordBoundaries = [],
        noVoiceover = false,
        bgmTrack = '',
        bgmVolume = null,
    } = opts;

    const { studioAudioDir, bgmName, bgmPath, whooshPath } = resolveStudioBgmAsset({
        toolsDir,
        pythonBin,
        styleKey,
        contentType,
        genre,
        bgmTrack,
    });

    if (bgmPath) {
        try {
            const dur = Math.max(2, Number(durationSeconds || 15));
            const fadeOutStart = Math.max(0.4, dur - (noVoiceover ? 1.5 : 0.95)).toFixed(2);
            const allSfxEvents = buildPrecisionMultiSfxEvents({
                scenes,
                sceneTimings,
                durationSeconds: dur,
                studioAudioDir,
                genreHay: `${styleKey} ${genre}`.toLowerCase(),
                htmlSfxEvents,
                wordBoundaries,
                whooshPath,
            });

            const effectiveBgmVol = Number.isFinite(Number(bgmVolume)) && Number(bgmVolume) > 0
                ? Math.min(noVoiceover ? 2.0 : 0.95, Math.max(0.08, Number(bgmVolume)))
                : (noVoiceover ? 1.35 : 0.28);

            const rainFilePath = studioAudioDir ? path.join(studioAudioDir, 'sfx_rain_gentle.wav') : '';
            const hasRainBed = noVoiceover
                && rainFilePath
                && fs.existsSync(rainFilePath)
                && allSfxEvents.some((ev) => path.basename(ev.path) === 'sfx_rain_gentle.wav');
            const activeSfxEvents = hasRainBed
                ? allSfxEvents.filter((ev) => path.basename(ev.path) !== 'sfx_rain_gentle.wav')
                : allSfxEvents;

            const ffArgs = [
                '-y',
                '-i', silentMp4,
                '-i', voiceM4a,
                '-stream_loop', '-1',
                '-i', bgmPath,
            ];

            let nextInputIdx = 3;
            const filterParts = [];
            if (noVoiceover) {
                filterParts.push(
                    `[2:a]aresample=44100,aformat=sample_fmts=fltp:channel_layouts=stereo,atrim=0:${dur.toFixed(3)},asetpts=PTS-STARTPTS,volume=${effectiveBgmVol.toFixed(2)},afade=t=in:st=0:d=0.95,afade=t=out:st=${fadeOutStart}:d=1.45[bgm_base]`
                );
                if (hasRainBed) {
                    const rainIdx = nextInputIdx++;
                    ffArgs.push('-stream_loop', '-1', '-i', rainFilePath);
                    const rainEnd = Math.max(4.0, dur * 0.78);
                    const rainFadeOutStart = Math.max(1.0, rainEnd - 2.6).toFixed(3);
                    filterParts.push(
                        `[${rainIdx}:a]aresample=44100,aformat=sample_fmts=fltp:channel_layouts=stereo,atrim=0:${rainEnd.toFixed(3)},asetpts=PTS-STARTPTS,volume=0.38,afade=t=in:st=0:d=0.85,afade=t=out:st=${rainFadeOutStart}:d=2.60[rain_bed]`
                    );
                    filterParts.push(
                        '[bgm_base][rain_bed]amix=inputs=2:duration=first:dropout_transition=0:normalize=0[bgm]'
                    );
                } else {
                    filterParts.push('[bgm_base]anull[bgm]');
                }
            } else {
                filterParts.push(
                    '[1:a]aresample=44100,aformat=sample_fmts=fltp:channel_layouts=stereo,asplit=2[vo][vo_sc]',
                    `[2:a]aresample=44100,aformat=sample_fmts=fltp:channel_layouts=stereo,volume=${effectiveBgmVol.toFixed(2)},afade=t=in:st=0:d=0.45,afade=t=out:st=${fadeOutStart}:d=0.85[bgm_raw]`,
                    '[bgm_raw][vo_sc]sidechaincompress=threshold=0.025:ratio=3.6:attack=22:release=380:makeup=1.12[bgm]'
                );
            }

            if (activeSfxEvents.length > 0) {
                const sfxNodeLabels = [];
                activeSfxEvents.forEach((ev, idx) => {
                    const inputIdx = nextInputIdx + idx;
                    ffArgs.push('-i', ev.path);
                    const ms = Math.max(0, Math.round(ev.timeSec * 1000));
                    const lbl = `[sfx${idx}]`;
                    const sfxGain = noVoiceover ? Math.min(0.85, Number(ev.gain || 0.26) * 1.45) : ev.gain;
                    filterParts.push(
                        `[${inputIdx}:a]aresample=44100,aformat=sample_fmts=fltp:channel_layouts=stereo,volume=${sfxGain.toFixed(2)},adelay=${ms}|${ms}${lbl}`
                    );
                    sfxNodeLabels.push(lbl);
                });
                if (sfxNodeLabels.length === 1) {
                    filterParts.push(
                        noVoiceover
                            ? `[bgm]${sfxNodeLabels[0]}amix=inputs=2:duration=first:dropout_transition=0:normalize=0,alimiter=limit=0.95[aout]`
                            : `[vo][bgm]${sfxNodeLabels[0]}amix=inputs=3:duration=first:dropout_transition=0:normalize=0,alimiter=limit=0.95[aout]`
                    );
                } else {
                    filterParts.push(
                        `${sfxNodeLabels.join('')}amix=inputs=${sfxNodeLabels.length}:duration=longest:dropout_transition=0:normalize=0[sfx_bus]`
                    );
                    filterParts.push(
                        noVoiceover
                            ? '[bgm][sfx_bus]amix=inputs=2:duration=first:dropout_transition=0:normalize=0,alimiter=limit=0.95[aout]'
                            : '[vo][bgm][sfx_bus]amix=inputs=3:duration=first:dropout_transition=0:normalize=0,alimiter=limit=0.95[aout]'
                    );
                }
            } else {
                filterParts.push(
                    noVoiceover
                        ? '[bgm]alimiter=limit=0.95[aout]'
                        : '[vo][bgm]amix=inputs=2:duration=first:dropout_transition=0:normalize=0,alimiter=limit=0.95[aout]'
                );
            }

            ffArgs.push(
                '-filter_complex', filterParts.join(';'),
                '-map', '0:v:0',
                '-map', '[aout]',
                '-c:v', 'copy',
                '-c:a', 'aac',
                '-b:a', '192k',
                '-ar', '44100',
                '-shortest',
                '-movflags', '+faststart',
                outputMp4,
            );
            execFileSync(ffmpegBin, ffArgs, { stdio: 'pipe' });

            if (workspace) {
                try {
                    const mixReportDir = path.join(workspace, 'docs', '.audio-cache');
                    fs.mkdirSync(mixReportDir, { recursive: true });
                    fs.writeFileSync(path.join(mixReportDir, 'mix-report.json'), JSON.stringify({
                        bgm_track: bgmName,
                        bgm_volume: effectiveBgmVol,
                        no_voiceover: Boolean(noVoiceover),
                        sidechain_ducking: !noVoiceover,
                        sfx_events: allSfxEvents.map((e) => ({ file: e.file, time_sec: e.timeSec })),
                    }, null, 2));
                } catch { }
            }
            return true;
        } catch {
            // Safe fallback to lossless stream copy below if FFmpeg audio filter fails
        }
    }

    execFileSync(
        ffmpegBin,
        [
            '-y',
            '-i',
            silentMp4,
            '-i',
            voiceM4a,
            '-map',
            '0:v:0',
            '-map',
            '1:a:0',
            '-c:v',
            'copy',
            '-c:a',
            'copy',
            '-shortest',
            '-movflags',
            '+faststart',
            outputMp4,
        ],
        { stdio: 'pipe' }
    );
    return false;
}

function extractSceneFacts(sc, idx) {
    if (Array.isArray(sc.facts) && sc.facts.length > 0) {
        return sc.facts.map((f) => String(f || '').trim()).filter(Boolean).slice(0, 2);
    }
    const candidates = [];
    const sourceText = `${String(sc.caption || '')} ${String(sc.voiceover_segment || '')}`.trim();
    const numericMatches = sourceText.match(/(?:Rp\s?[\d.,]+|\d+(?:[.,]\d+)?\s?(?:%|cm|mm|ribu|juta|jiwa|tahun|abad|detik|menit|jam|hari|kali|derajat)?)/gi) || [];
    for (const m of numericMatches) {
        const clean = m.trim();
        if (clean.length >= 2 && /\d/.test(clean) && !candidates.includes(clean)) {
            candidates.push(clean);
        }
        if (candidates.length >= 2) break;
    }
    const cap = String(sc.caption || '').trim();
    if (cap && candidates.length < 2) {
        candidates.push(cap.slice(0, 42));
    }
    return candidates.slice(0, 2);
}

function detectThemeAccent(plan, wmText) {
    const hay = `${String(plan?.style_key || '')} ${String(plan?.genre || '')} ${String(wmText || '')}`.toLowerCase();
    if (/(rumah|pipa|mesin|teknologi|blueprint|otomotif|listrik|konstruksi)/.test(hay)) return 'cyan';
    if (/(sejarah|arsip|ekonomi|peta|emas|kerajaan|nusantara)/.test(hay)) return 'amber';
    if (/(horor|misteri|kasus|gelap|bahaya)/.test(hay)) return 'rose';
    return 'teal';
}

function extractSceneKicker(sc, plan, idx, total, wmText) {
    const explicit = String(sc?.kicker || sc?.tag || sc?.subtitle || '').trim();
    if (explicit) return explicit.toUpperCase().slice(0, 52);
    const hay = `${String(plan?.style_key || '')} ${String(plan?.genre || '')} ${String(wmText || '')}`.toLowerCase();
    const ratio = idx / Math.max(1, total - 1);
    if (/(anatomi|sinyal|tubuh|medis|kesehatan|biologi)/.test(hay)) {
        if (idx === 0) return 'KELUHAN SEHARI-HARI';
        if (ratio < 0.6) return 'APA YANG TERJADI DI TUBUH';
        if (ratio < 0.85) return 'TIPS MERAWAT YANG BENAR';
        return 'CARA AMAN & PRAKTIS';
    }
    if (/(rumah|pipa|tukang|bangunan|mesin|teknik)/.test(hay)) {
        if (idx === 0) return 'MASALAH DI RUMAH';
        if (ratio < 0.6) return 'PENYEBAB UTAMANYA';
        if (ratio < 0.85) return 'TIPS MENGATASI DI RUMAH';
        return 'SOLUSI PRAKTIS & RAPI';
    }
    if (/(sejarah|arsip|peta|peradaban)/.test(hay)) {
        return idx === 0 ? 'JEJAK SEJARAH' : (idx === total - 1 ? 'WARISAN SEJARAH' : 'CERITA DI BALIKNYA');
    }
    return idx === 0 ? 'FAKTA MENARIK' : (idx === total - 1 ? 'KESIMPULAN PENTING' : `POIN PENTING #${idx + 1}`);
}

async function main() {
    const args = parseArgs(process.argv);
    const workspace = path.resolve(args.workspace || process.cwd());
    const planPath = args.plan
        ? (path.isAbsolute(args.plan) ? args.plan : path.resolve(workspace, args.plan))
        : path.join(workspace, 'docs', 'UGC_VIDEO_PLAN.json');
    const outputMp4 = args.output
        ? (path.isAbsolute(args.output) ? args.output : path.resolve(workspace, args.output))
        : path.join(workspace, 'public', 'videos', 'ugc-final.mp4');
    fs.mkdirSync(path.dirname(outputMp4), { recursive: true });

    const __dirname = path.dirname(fileURLToPath(import.meta.url));
    const toolsDir = path.resolve(__dirname, '..');
    const venvPython = process.platform === 'win32'
        ? path.join(toolsDir, 'venv', 'Scripts', 'python.exe')
        : path.join(toolsDir, 'venv', 'bin', 'python');
    const pythonBin = fs.existsSync(venvPython)
        ? venvPython
        : (process.platform === 'win32' ? 'python' : 'python3');
    const pyRenderer = path.join(toolsDir, 'render_ugc_video.py');
    const plan = fs.existsSync(planPath) ? JSON.parse(fs.readFileSync(planPath, 'utf8')) : {};
    const scene3dHtmlPath = path.join(workspace, 'docs', 'Scene3D.html');
    const scene2dHtmlPath = path.join(workspace, 'docs', 'Scene2D.html');
    const planContentType = String(plan.content_type || '');
    const isThreeJsCodeMode = planContentType === 'animation_3d_code' || (planContentType !== 'animation_2d_code' && fs.existsSync(scene3dHtmlPath));
    const isHtml2dCodeMode = planContentType === 'animation_2d_code' || (!isThreeJsCodeMode && fs.existsSync(scene2dHtmlPath));
    const isDirectHtmlCodeMode = isThreeJsCodeMode || isHtml2dCodeMode;
    if (process.env.KANTOR_ALLOW_PLACEHOLDER !== '1' && !isDirectHtmlCodeMode) {
        const missingSceneFiles = (plan.scenes || [])
            .map((sc, idx) => {
                const rawImg = String(sc?.image_path || '').trim();
                if (!rawImg) return null;
                const absImg = path.isAbsolute(rawImg) ? rawImg : path.join(workspace, rawImg);
                return fs.existsSync(absImg) ? null : `scene #${idx + 1}: ${rawImg}`;
            })
            .filter(Boolean);
        if (missingSceneFiles.length > 0) {
            throw new Error(`Gambar adegan tidak ditemukan di disk — menolak render placeholder: ${missingSceneFiles.join(', ')}`);
        }
    }

    const renderEnv = { ...process.env };
    const ttsProvider = String(args['tts-provider'] || plan.tts_provider || renderEnv.KANTOR_TTS_PROVIDER || '').trim();
    const voiceCharacter = String(args['voice-character'] || plan.voice_character || renderEnv.KANTOR_VOICE_CHARACTER || '').trim();
    let wmText = String(args.watermark || plan.watermark_text || renderEnv.KANTOR_WATERMARK_TEXT || '').trim();
    const hasExplicitPlanLogoKey = Object.prototype.hasOwnProperty.call(plan, 'brand_logo_path');
    const planNicheRaw = String(plan.niche || plan.genre || plan.category || '').trim().toLowerCase();
    const isNicheLogoCategory = planNicheRaw === 'kesehatan_tubuh' || planNicheRaw === 'masalah_rumah';
    let brandLogoRaw = String(args.logo || plan.brand_logo_path || renderEnv.KANTOR_BRAND_LOGO_PATH || '').trim();
    if (!wmText || (!brandLogoRaw && !hasExplicitPlanLogoKey && isNicheLogoCategory)) {
        const cfgHelper = path.join(toolsDir, 'read_elevenlabs_config.php');
        if (fs.existsSync(cfgHelper)) {
            try {
                const rawCfg = execFileSync('php', [cfgHelper], { stdio: 'pipe', encoding: 'utf8' });
                const parsedCfg = JSON.parse(rawCfg.trim() || '{}');
                if (!wmText && isNicheLogoCategory) wmText = String(parsedCfg.watermark_text || '').trim();
                if (!brandLogoRaw && !hasExplicitPlanLogoKey && isNicheLogoCategory) {
                    brandLogoRaw = String(parsedCfg.brand_logo_path || '').trim();
                }
            } catch {
                // Ignore config fallback failure
            }
        }
    }
    let brandLogoAbs = '';
    if (brandLogoRaw) {
        const cand = path.isAbsolute(brandLogoRaw) ? brandLogoRaw : path.join(workspace, brandLogoRaw);
        if (fs.existsSync(cand)) brandLogoAbs = cand;
    }
    if (!brandLogoAbs) {
        const attDir = path.join(workspace, 'docs', 'client-attachments');
        if (fs.existsSync(attDir)) {
            const logoMatch = fs.readdirSync(attDir).find((f) => /^brand-logo\.(png|jpe?g|webp|svg)$/i.test(f));
            if (logoMatch) brandLogoAbs = path.join(attDir, logoMatch);
        }
    }
    if (ttsProvider) renderEnv.KANTOR_TTS_PROVIDER = ttsProvider;
    if (voiceCharacter && voiceCharacter !== 'auto') renderEnv.KANTOR_VOICE_CHARACTER = voiceCharacter;
    if (wmText) renderEnv.KANTOR_WATERMARK_TEXT = wmText;
    if (brandLogoAbs) renderEnv.KANTOR_BRAND_LOGO_PATH = brandLogoAbs;

    const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'kantor-remotion-'));
    let customCleanupDir = null;
    let bundleLocation = null;

    try {
        const audioOnlyFlag = args['audio-only'] === true || typeof args['audio-only'] === 'string';
        const audioOnlyOutDir = typeof args['audio-only'] === 'string' ? path.resolve(workspace, args['audio-only']) : '';
        const preStyleKey = String(plan.style_key || '').trim().toLowerCase();
        const preGenreKey = String(plan.genre || plan.ugc_niche || '').trim().toLowerCase();
        const isSilentVisualMode = Boolean(
            plan.no_voiceover === true
            || String(plan.voice_mode || '').trim().toLowerCase() === 'none'
            || preStyleKey === '2d_metafora_bisu'
            || preStyleKey === '3d_metafora_bisu'
            || preGenreKey === 'cerita_bisu_metafora'
        );
        const cacheDir = path.join(workspace, 'docs', '.audio-cache');
        const audioFingerprint = crypto.createHash('sha256').update(JSON.stringify({
            noVo: isSilentVisualMode,
            dur: Number(plan.duration || 46),
            vo: String(plan.voiceover_text || '').trim(),
            segs: (plan.scenes || []).map((s) => String(s?.voiceover_segment || s?.duration_seconds || '').trim()),
            voice: String(plan.voice || ''),
            vc: voiceCharacter,
            tts: ttsProvider,
        })).digest('hex').slice(0, 16);
        const cachedBoundsPath = path.join(cacheDir, `boundaries-${audioFingerprint}.json`);
        const cachedAudioPath = path.join(cacheDir, `audio-${audioFingerprint}.m4a`);

        const reuseAudioDir = typeof args['audio-dir'] === 'string' ? path.resolve(args['audio-dir']) : '';
        const reuseBoundsPath = reuseAudioDir ? path.join(reuseAudioDir, 'boundaries.json') : '';
        const reuseAudioPath = reuseAudioDir ? path.join(reuseAudioDir, 'audio_mixed.m4a') : '';

        const regenerateVoice = Boolean(args['regenerate-voice'] || plan.regenerate_voice === true);
        let bypassStaleEdgeCache = false;
        if (!isSilentVisualMode && !regenerateVoice && fs.existsSync(cachedBoundsPath) && fs.existsSync(cachedAudioPath) && fs.statSync(cachedAudioPath).size > 2048) {
            try {
                const cachedMeta = JSON.parse(fs.readFileSync(cachedBoundsPath, 'utf8'));
                const cachedVoice = String(cachedMeta?.voice || '');
                const wantEleven = !ttsProvider || ttsProvider === 'elevenlabs' || ttsProvider === 'auto';
                if (wantEleven && /Neural/i.test(cachedVoice)) {
                    const cfgHelper = path.join(toolsDir, 'read_elevenlabs_config.php');
                    if (fs.existsSync(cfgHelper)) {
                        const rawCfg = execFileSync('php', [cfgHelper], { stdio: 'pipe', encoding: 'utf8' });
                        const parsedCfg = JSON.parse(rawCfg.trim() || '{}');
                        if (parsedCfg?.has_funded_account) {
                            bypassStaleEdgeCache = true;
                            console.error(`[Remotion] Bypass stale Edge TTS cache (${cachedVoice}) because funded ElevenLabs account is available.`);
                        }
                    }
                }
            } catch {
                // Ignore stale cache check errors
            }
        }

        const regenerateVoiceEff = regenerateVoice || bypassStaleEdgeCache;
        if (isSilentVisualMode) {
            const rawScenes = Array.isArray(plan.scenes) && plan.scenes.length > 0 ? plan.scenes : [{}];
            const fallbackTotal = Math.max(15, Number(plan.duration || 46));
            const perSceneFallback = fallbackTotal / rawScenes.length;
            let cursorSec = 0;
            const silentTimings = rawScenes.map((sc, idx) => {
                const segDur = Number(sc?.duration_seconds || sc?.duration || 0) > 0.5
                    ? Number(sc.duration_seconds || sc.duration)
                    : perSceneFallback;
                const st = Number(cursorSec.toFixed(3));
                cursorSec += segDur;
                return { index: idx, start: st, end: Number(cursorSec.toFixed(3)) };
            });
            const silentTotalDur = Number(Math.max(fallbackTotal, cursorSec).toFixed(3));
            if (silentTimings.length > 0) {
                silentTimings[silentTimings.length - 1].end = silentTotalDur;
            }
            const localAppDataSil = process.env.LOCALAPPDATA || '';
            const ffmpegSilentCands = [
                process.env.FFMPEG_PATH || '',
                ...(process.platform === 'win32'
                    ? [
                        localAppDataSil ? path.join(localAppDataSil, 'Microsoft', 'WinGet', 'Links', 'ffmpeg.exe') : '',
                        'C:\\ffmpeg\\bin\\ffmpeg.exe',
                    ]
                    : ['/opt/homebrew/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/usr/bin/ffmpeg']),
                'ffmpeg',
            ].filter(Boolean);
            const ffmpegBinSil = ffmpegSilentCands.find((p) => p === 'ffmpeg' || fs.existsSync(p)) || 'ffmpeg';
            const silentAudioOut = path.join(tmpDir, 'audio_mixed.m4a');
            execFileSync(ffmpegBinSil, [
                '-y', '-hide_banner', '-loglevel', 'error',
                '-f', 'lavfi', '-i', 'anullsrc=r=44100:cl=stereo',
                '-t', String(silentTotalDur),
                '-c:a', 'aac', '-b:a', '128k',
                silentAudioOut,
            ], { stdio: 'pipe' });
            const silentMeta = {
                audio_m4a: silentAudioOut,
                duration_seconds: silentTotalDur,
                scene_timings: silentTimings,
                boundaries: [],
                voice: 'none_bgm_only',
                no_voiceover: true,
            };
            fs.writeFileSync(path.join(tmpDir, 'boundaries.json'), JSON.stringify(silentMeta, null, 2));
            try {
                fs.mkdirSync(cacheDir, { recursive: true });
                fs.copyFileSync(path.join(tmpDir, 'boundaries.json'), cachedBoundsPath);
                fs.copyFileSync(silentAudioOut, cachedAudioPath);
            } catch { }
            if (fs.existsSync(planPath)) {
                plan.no_voiceover = true;
                plan.subtitle_style = 'none';
                plan.hide_top_title = true;
                plan.scene_timings = silentTimings;
                plan.audio_duration_seconds = silentTotalDur;
                fs.writeFileSync(planPath, JSON.stringify(plan, null, 2));
            }
        } else if (reuseAudioDir && fs.existsSync(reuseBoundsPath) && fs.existsSync(reuseAudioPath)) {
            fs.copyFileSync(reuseBoundsPath, path.join(tmpDir, 'boundaries.json'));
            fs.copyFileSync(reuseAudioPath, path.join(tmpDir, 'audio_mixed.m4a'));
            const metaTmp = JSON.parse(fs.readFileSync(path.join(tmpDir, 'boundaries.json'), 'utf8'));
            metaTmp.audio_m4a = path.join(tmpDir, 'audio_mixed.m4a');
            fs.writeFileSync(path.join(tmpDir, 'boundaries.json'), JSON.stringify(metaTmp));
        } else if (!regenerateVoiceEff && fs.existsSync(cachedBoundsPath) && fs.existsSync(cachedAudioPath) && fs.statSync(cachedAudioPath).size > 2048) {
            fs.copyFileSync(cachedBoundsPath, path.join(tmpDir, 'boundaries.json'));
            fs.copyFileSync(cachedAudioPath, path.join(tmpDir, 'audio_mixed.m4a'));
            const metaTmp = JSON.parse(fs.readFileSync(path.join(tmpDir, 'boundaries.json'), 'utf8'));
            metaTmp.audio_m4a = path.join(tmpDir, 'audio_mixed.m4a');
            fs.writeFileSync(path.join(tmpDir, 'boundaries.json'), JSON.stringify(metaTmp));
            // Sync scene_timings back to plan if missing
            if (Array.isArray(metaTmp.scene_timings) && metaTmp.scene_timings.length > 0 && fs.existsSync(planPath)) {
                plan.scene_timings = metaTmp.scene_timings;
                if (Number(metaTmp.duration_seconds) > 0) {
                    plan.audio_duration_seconds = Number(Number(metaTmp.duration_seconds).toFixed(3));
                }
                fs.writeFileSync(planPath, JSON.stringify(plan, null, 2));
            }
        } else {
            const pyArgs = [pyRenderer, '--workspace', workspace, '--plan', planPath, '--audio-only', tmpDir];
            if (regenerateVoiceEff) pyArgs.push('--regenerate-voice');
            execFileSync(pythonBin, pyArgs, {
                stdio: ['ignore', 'pipe', 'inherit'],
                env: renderEnv,
            });
            try {
                fs.mkdirSync(cacheDir, { recursive: true });
                fs.copyFileSync(path.join(tmpDir, 'boundaries.json'), cachedBoundsPath);
                fs.copyFileSync(path.join(tmpDir, 'audio_mixed.m4a'), cachedAudioPath);
            } catch {
                // Non-fatal cache write failure
            }
            // Always persist newly synthesized scene_timings & audio_duration_seconds back to UGC_VIDEO_PLAN.json so frames & Scene2D stay 100% synced!
            try {
                const freshMeta = JSON.parse(fs.readFileSync(path.join(tmpDir, 'boundaries.json'), 'utf8'));
                if (Array.isArray(freshMeta.scene_timings) && freshMeta.scene_timings.length > 0 && fs.existsSync(planPath)) {
                    plan.scene_timings = freshMeta.scene_timings;
                    if (Number(freshMeta.duration_seconds) > 0) {
                        plan.audio_duration_seconds = Number(Number(freshMeta.duration_seconds).toFixed(3));
                    }
                    fs.writeFileSync(planPath, JSON.stringify(plan, null, 2));
                }
            } catch {
                // Non-fatal plan timing writeback failure
            }
        }

        const audioMeta = JSON.parse(fs.readFileSync(path.join(tmpDir, 'boundaries.json'), 'utf8'));

        if (audioOnlyFlag) {
            if (audioOnlyOutDir) {
                fs.mkdirSync(audioOnlyOutDir, { recursive: true });
                fs.copyFileSync(path.join(tmpDir, 'boundaries.json'), path.join(audioOnlyOutDir, 'boundaries.json'));
                fs.copyFileSync(path.join(tmpDir, 'audio_mixed.m4a'), path.join(audioOnlyOutDir, 'audio_mixed.m4a'));
            }
            try { fs.rmSync(tmpDir, { recursive: true, force: true }); } catch { }
            console.log(JSON.stringify({
                ok: true,
                audio_only: true,
                duration_seconds: Number(Number(audioMeta.duration_seconds || plan.duration || 15).toFixed(3)),
                scene_timings: audioMeta.scene_timings || [],
                voice: audioMeta.voice || plan.voice || 'id-ID-GadisNeural',
            }));
            return;
        }

        const scenes = (plan.scenes || []).map((sc, idx) => {
            const rawImg = String(sc.image_path || '').trim();
            const absImg = rawImg ? (path.isAbsolute(rawImg) ? rawImg : path.join(workspace, rawImg)) : '';
            const isRaw = absImg.includes('client-attachments') || absImg.includes('product-assets') || Boolean(sc.is_raw_product);
            return {
                title: String(sc.title || sc.caption || `Bagian ${idx + 1}`),
                caption: String(sc.caption || `Bagian ${idx + 1}`),
                visual_direction: String(sc.visual_direction || ''),
                voiceover_segment: String(sc.voiceover_segment || ''),
                facts: extractSceneFacts(sc, idx),
                data_uri: fileToDataUri(absImg),
                is_raw_product: isRaw,
                bar_percent: sc.bar_percent || 72 + ((idx * 9) % 24),
            };
        });

        let authenticDataUri = '';
        if (plan.show_product_thumb === true) {
            const authCandidates = [];
            for (const p of plan.authentic_product_images || []) {
                authCandidates.push(path.isAbsolute(p) ? p : path.join(workspace, p));
            }
            for (const folder of [path.join(workspace, 'docs', 'client-attachments'), path.join(workspace, 'docs', 'product-assets')]) {
                if (fs.existsSync(folder)) {
                    for (const f of fs.readdirSync(folder).sort()) {
                        if (/\.(jpe?g|png|webp)$/i.test(f) && !/^brand-logo\./i.test(f)) {
                            authCandidates.push(path.join(folder, f));
                        }
                    }
                }
            }
            const firstValid = authCandidates.find((p) => fs.existsSync(p));
            if (firstValid) authenticDataUri = fileToDataUri(firstValid);
        }

        const styleKey = String(plan.style_key || '2d_lantang');
        const contentType = String(plan.content_type || 'animation_2d');
        let subtitleStyle = isSilentVisualMode
            ? 'none'
            : String(args['subtitle-style'] || plan.subtitle_style || renderEnv.KANTOR_SUBTITLE_STYLE || 'auto').trim();
        if (!subtitleStyle || subtitleStyle === 'auto') {
            const hay = `${styleKey} ${contentType} ${String(plan.genre || '')}`.toLowerCase();
            if (hay.includes('blueprint') || hay.includes('terminal') || hay.includes('precision') || hay.includes('teknologi')) {
                subtitleStyle = 'neon_cyber';
            } else if (hay.includes('arsip') || hay.includes('kliping') || hay.includes('sejarah') || hay.includes('paperworld')) {
                subtitleStyle = 'editorial_paper';
            } else if (hay.includes('pelita') || hay.includes('cinestory') || hay.includes('anime') || hay.includes('horor')) {
                subtitleStyle = 'clean_shadow';
            } else if (hay.includes('cerita_akar') || hay.includes('motivasi') || hay.includes('inspirasi') || hay.includes('parabel')) {
                subtitleStyle = 'karaoke_green';
            } else if (hay.includes('lantang') || hay.includes('impact') || hay.includes('racun') || hay.includes('promo')) {
                subtitleStyle = 'tiktok_pop';
            } else {
                subtitleStyle = 'karaoke_gold';
            }
        }
        const showSceneLabel = Boolean(plan.show_scene_label === true);
        const showCta = Boolean(plan.show_cta === true);
        const showHeader = Boolean(plan.show_header === true);
        const finalDurationSeconds = Math.max(Number(plan.duration || 15), Number(audioMeta.duration_seconds || 0));
        const sceneTimings = Array.isArray(audioMeta.scene_timings) ? audioMeta.scene_timings : [];
        const inputProps = {
            product_title: showHeader ? String(plan.product_title || '') : '',
            hook_badge: showHeader ? String(plan.hook_badge || '') : '',
            price_tag: showCta ? String(plan.price_tag || '') : '',
            cta_text: showCta ? String(plan.cta_text || '') : '',
            watermark_text: wmText,
            brand_logo_data_uri: fileToDataUri(brandLogoAbs),
            subtitle_style: subtitleStyle,
            show_scene_label: showSceneLabel,
            show_cta: showCta,
            content_type: contentType,
            style_key: styleKey,
            duration_seconds: finalDurationSeconds,
            authentic_thumb_data_uri: authenticDataUri,
            scenes,
            scene_timings: sceneTimings,
            subtitle_chunks: groupSubtitleChunks(audioMeta.boundaries || [], 4),
        };

        // Direct Multi-Scene HTML -> MP4 bridge (`animation_3d_code`/`docs/Scene3D.html` or `animation_2d_code`/`docs/Scene2D.html`)
        if (isDirectHtmlCodeMode) {
            const targetHtmlPath = isHtml2dCodeMode ? scene2dHtmlPath : scene3dHtmlPath;
            const expectedRel = isHtml2dCodeMode ? 'docs/Scene2D.html' : 'docs/Scene3D.html';
            const expectedMode = isHtml2dCodeMode ? 'animation_2d_code' : 'animation_3d_code';
            if (!fs.existsSync(targetHtmlPath)) {
                throw new Error(`Mode ${expectedMode} wajib menyertakan file ${expectedRel} dengan fungsi window.renderAt(t, state).`);
            }
            const planScenes = Array.isArray(plan.scenes) ? plan.scenes : [];
            const hudPath = path.join(tmpDir, 'kantor_hud.json');
            const sfxEventsJsonPath = path.join(tmpDir, 'kantor_sfx_events.json');
            fs.writeFileSync(hudPath, JSON.stringify({
                duration: finalDurationSeconds,
                watermark_text: wmText,
                brand_logo_data_uri: inputProps.brand_logo_data_uri,
                subtitle_style: subtitleStyle,
                style_key: styleKey,
                content_type: contentType,
                genre: String(plan.genre || plan.ugc_niche || ''),
                theme_accent: detectThemeAccent(plan, wmText),
                show_scene_label: showSceneLabel,
                hide_top_title: plan.hide_top_title === false
                    ? false
                    : Boolean(
                        plan.hide_top_title === true
                        || /(3d_metafora_bisu|2d_metafora_bisu|2d_cerita_akar|2d_code_cerita_akar|full_canvas_story|2d_orbit|2d_batin|2d_peta|2d_suar|2d_pelita|2d_senyap|2d_merinding|2d_lawas|2d_lilin|2d_jelaga|2d_teduh|2d_pendar|2d_lidi|2d_piksel|2d_anime_lofi|2d_code_komik|3d_code_palung|3d_code_worldforge|3d_code_cinestory|3d_code_storybook|3d_code_character_flow|3d_code_paperworld|3d_code_voxelverse|3d_code_pixelstory)/.test(styleKey)
                    ),
                scenes: planScenes.map((sc, idx) => ({
                    title: String(sc.title || sc.caption || `Adegan ${idx + 1}`),
                    kicker: extractSceneKicker(sc, plan, idx, planScenes.length, wmText),
                    facts: extractSceneFacts(sc, idx),
                })),
                scene_timings: sceneTimings,
                subtitle_chunks: inputProps.subtitle_chunks,
            }));
            const rawHtmlMp4 = path.join(tmpDir, 'html_video_vo.mp4');
            const htmlExporter = path.join(toolsDir, 'render_html_to_mp4.mjs');
            const isLandscape16x9 = contentType === 'youtube_long_doc' || String(plan.image_aspect_ratio || plan.aspect_ratio || '') === '16:9';
            execFileSync('node', [
                htmlExporter,
                '--html', targetHtmlPath,
                '--output', rawHtmlMp4,
                '--audio', audioMeta.audio_m4a,
                '--hud-json', hudPath,
                '--sfx-events-out', sfxEventsJsonPath,
                '--duration', String(finalDurationSeconds),
                '--width', isLandscape16x9 ? '1920' : '1080',
                '--height', isLandscape16x9 ? '1080' : '1920',
                '--fps', isLandscape16x9 ? '24' : '30',
            ], {
                stdio: 'inherit',
                env: renderEnv,
            });
            let capturedHtmlSfxEvents = [];
            if (fs.existsSync(sfxEventsJsonPath)) {
                try {
                    capturedHtmlSfxEvents = JSON.parse(fs.readFileSync(sfxEventsJsonPath, 'utf8'));
                } catch {
                    capturedHtmlSfxEvents = [];
                }
            }
            const localAppDataHtml = process.env.LOCALAPPDATA || '';
            const ffmpegPathsHtml = [
                process.env.FFMPEG_PATH || '',
                ...(process.platform === 'win32'
                    ? [
                        localAppDataHtml ? path.join(localAppDataHtml, 'Microsoft', 'WinGet', 'Links', 'ffmpeg.exe') : '',
                        'C:\\ffmpeg\\bin\\ffmpeg.exe',
                    ]
                    : ['/opt/homebrew/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/usr/bin/ffmpeg']),
                'ffmpeg',
            ].filter(Boolean);
            const ffmpegBinHtml = ffmpegPathsHtml.find((p) => p === 'ffmpeg' || fs.existsSync(p)) || 'ffmpeg';
            const htmlUsedSfx = muxAudioWithSfx(ffmpegBinHtml, rawHtmlMp4, audioMeta.audio_m4a, outputMp4, {
                toolsDir,
                pythonBin,
                workspace,
                styleKey,
                contentType,
                genre: `${String(plan.genre || plan.ugc_niche || '')} ${String(plan.content_title || plan.product_title || path.basename(workspace))}`,
                durationSeconds: finalDurationSeconds,
                sceneTimings,
                scenes: planScenes,
                scenesCount: planScenes.length || scenes.length,
                htmlSfxEvents: capturedHtmlSfxEvents,
                wordBoundaries: audioMeta.boundaries || [],
                noVoiceover: isSilentVisualMode,
                bgmTrack: String(plan.bgm_track || ''),
                bgmVolume: plan.bgm_volume ?? (isSilentVisualMode ? 1.35 : null),
            });
            const stat = fs.statSync(outputMp4);
            try { fs.rmSync(tmpDir, { recursive: true, force: true }); } catch { }
            console.log(JSON.stringify({
                ok: true,
                engine: isHtml2dCodeMode ? 'html_2d_code' : 'threejs_html',
                custom_scene: true,
                sfx_mixed: htmlUsedSfx,
                output: outputMp4,
                bytes: stat.size,
                duration_seconds: Number(finalDurationSeconds.toFixed(2)),
                voice: audioMeta.voice || plan.voice || 'id-ID-GadisNeural',
            }));
            return;
        }

        const localAppDataChrome = process.env.LOCALAPPDATA || '';
        const chromePaths = [
            process.env.CHROME_PATH || '',
            ...(process.platform === 'win32'
                ? [
                    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
                    localAppDataChrome ? path.join(localAppDataChrome, 'Google', 'Chrome', 'Application', 'chrome.exe') : '',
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
        const browserExecutable = chromePaths.find((p) => fs.existsSync(p));
        const prepared = prepareEntryPoint(__dirname, workspace, contentType);
        customCleanupDir = prepared.cleanupDir;

        let bundleIsCached = false;
        const cleanupAll = () => {
            if (customCleanupDir) {
                try { fs.rmSync(customCleanupDir, { recursive: true, force: true }); } catch { }
                customCleanupDir = null;
            }
            if (bundleLocation && !bundleIsCached) {
                try { fs.rmSync(bundleLocation, { recursive: true, force: true }); } catch { }
                bundleLocation = null;
            }
            try { fs.rmSync(tmpDir, { recursive: true, force: true }); } catch { }
        };
        process.once('SIGINT', () => { cleanupAll(); process.exit(130); });
        process.once('SIGTERM', () => { cleanupAll(); process.exit(143); });

        // Persistent bundle cache for default (non-custom) scenes skips 10-15s webpack rebuilds
        if (!customCleanupDir) {
            const srcDir = path.join(__dirname, 'src');
            let maxSrcMtime = 0;
            try {
                for (const fname of fs.readdirSync(srcDir)) {
                    const st = fs.statSync(path.join(srcDir, fname));
                    if (st.mtimeMs > maxSrcMtime) maxSrcMtime = Math.floor(st.mtimeMs);
                }
            } catch { }
            const cacheDir = path.join(__dirname, '.cached-default-bundle');
            const stampFile = path.join(cacheDir, '.src-mtime');
            if (fs.existsSync(path.join(cacheDir, 'index.html')) && fs.existsSync(stampFile) && fs.readFileSync(stampFile, 'utf8').trim() === String(maxSrcMtime)) {
                bundleLocation = cacheDir;
                bundleIsCached = true;
            } else {
                try { fs.rmSync(cacheDir, { recursive: true, force: true }); } catch { }
                bundleLocation = await bundle({
                    entryPoint: prepared.entryPoint,
                    outDir: cacheDir,
                    enableCaching: true,
                });
                try { fs.writeFileSync(stampFile, String(maxSrcMtime)); } catch { }
                bundleIsCached = true;
            }
        } else {
            bundleLocation = await bundle({
                entryPoint: prepared.entryPoint,
                enableCaching: false,
            });
        }
        const renderPort = 3100 + (process.pid % 1500);
        const composition = await selectComposition({
            serveUrl: bundleLocation,
            id: 'KantorMotion9x16',
            inputProps,
            port: renderPort,
            timeoutInMilliseconds: 180000,
            chromiumOptions: { gl: 'angle' },
            ...(browserExecutable ? { browserExecutable } : {}),
        });

        const silentMp4 = path.join(tmpDir, 'video_silent.mp4');
        const autoConcurrency = process.platform === 'win32'
            ? 2
            : Math.min(6, Math.max(2, (os.cpus()?.length || 4) - 2));
        let lastPct = -10;
        await renderMedia({
            composition,
            serveUrl: bundleLocation,
            codec: 'h264',
            crf: 21,
            x264Preset: process.platform === 'win32' ? 'superfast' : 'veryfast',
            imageFormat: 'jpeg',
            jpegQuality: 88,
            concurrency: autoConcurrency,
            timeoutInMilliseconds: 180000,
            port: renderPort,
            outputLocation: silentMp4,
            inputProps,
            muted: true,
            chromiumOptions: { gl: 'angle' },
            onProgress: ({ progress }) => {
                const pct = Math.round((progress || 0) * 100);
                if (pct - lastPct >= 15 || pct === 100) {
                    lastPct = pct;
                    console.error(`[Remotion] Render frame ${pct}%`);
                }
            },
            ...(browserExecutable ? { browserExecutable } : {}),
        });

        const localAppDataFf = process.env.LOCALAPPDATA || '';
        const ffmpegPaths = [
            process.env.FFMPEG_PATH || '',
            ...(process.platform === 'win32'
                ? [
                    localAppDataFf ? path.join(localAppDataFf, 'Microsoft', 'WinGet', 'Links', 'ffmpeg.exe') : '',
                    'C:\\ffmpeg\\bin\\ffmpeg.exe',
                ]
                : ['/opt/homebrew/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/usr/bin/ffmpeg']),
            'ffmpeg',
        ].filter(Boolean);
        const ffmpegBin = ffmpegPaths.find((p) => p === 'ffmpeg' || fs.existsSync(p)) || 'ffmpeg';
        const usedSfx = muxAudioWithSfx(ffmpegBin, silentMp4, audioMeta.audio_m4a, outputMp4, {
            toolsDir,
            pythonBin,
            workspace,
            styleKey,
            contentType,
            genre: String(plan.genre || ''),
            durationSeconds: finalDurationSeconds,
            sceneTimings,
            scenes: Array.isArray(plan.scenes) ? plan.scenes : scenes,
            scenesCount: scenes.length,
            wordBoundaries: audioMeta.boundaries || [],
            noVoiceover: isSilentVisualMode,
            bgmTrack: String(plan.bgm_track || ''),
            bgmVolume: plan.bgm_volume ?? (isSilentVisualMode ? 1.35 : null),
        });

        const stats = fs.statSync(outputMp4);
        console.log(
            JSON.stringify({
                ok: true,
                engine: 'remotion',
                custom_scene: fs.existsSync(path.join(workspace, 'docs', 'CustomMotionScene.jsx')),
                sfx_mixed: usedSfx,
                output: outputMp4,
                bytes: stats.size,
                duration_seconds: finalDurationSeconds,
                voice: audioMeta.voice,
            })
        );
    } finally {
        if (customCleanupDir) fs.rmSync(customCleanupDir, { recursive: true, force: true });
        if (typeof bundleLocation === 'string' && bundleLocation && !bundleLocation.endsWith('.cached-default-bundle')) {
            try { fs.rmSync(bundleLocation, { recursive: true, force: true }); } catch { }
        }
        fs.rmSync(tmpDir, { recursive: true, force: true });
    }
    process.exit(0);
}

main().catch((err) => {
    const stderrText = err?.stderr ? `\nstderr: ${String(err.stderr)}` : '';
    console.error((err?.stack || err?.message || util.inspect(err, { depth: 4 })) + stderrText);
    process.exit(1);
});
