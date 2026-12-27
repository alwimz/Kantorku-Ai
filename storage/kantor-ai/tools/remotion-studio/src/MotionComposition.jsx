import React from 'react';
import {
    AbsoluteFill,
    Img,
    Sequence,
    interpolate,
    spring,
    useCurrentFrame,
    useVideoConfig,
} from 'remotion';
import { ThreeScene3D } from './ThreeScene3D.jsx';

const THEME_BY_STYLE = {
    '3d_character_flow': { bg: 'linear-gradient(155deg, #163561 0%, #3b5998 52%, #f7b267 100%)', accent: '#f59e0b', cardBg: 'rgba(15, 23, 42, 0.86)', text: '#f8fafc', is3d: true, isLight: false },
    '3d_cinestory': { bg: 'linear-gradient(155deg, #081b26 0%, #16324f 52%, #9a3412 100%)', accent: '#fb923c', cardBg: 'rgba(15, 23, 42, 0.88)', text: '#f8fafc', is3d: true, isLight: false },
    '3d_storybook': { bg: 'linear-gradient(155deg, #2e1065 0%, #4c1d95 52%, #b45309 100%)', accent: '#fbbf24', cardBg: 'rgba(30, 27, 75, 0.88)', text: '#fef3c7', is3d: true, isLight: false },
    '3d_panelverse': { bg: 'linear-gradient(155deg, #1d4ed8 0%, #2563eb 52%, #facc15 100%)', accent: '#facc15', cardBg: 'rgba(15, 23, 42, 0.88)', text: '#ffffff', is3d: true, isLight: false },
    '3d_luxury_dark': { bg: 'linear-gradient(155deg, #090d1a 0%, #172554 55%, #0f172a 100%)', accent: '#f59e0b', cardBg: 'rgba(15, 23, 42, 0.86)', text: '#f8fafc', is3d: true, isLight: false },
    '3d_precision': { bg: 'linear-gradient(155deg, #020617 0%, #0f172a 50%, #1e40af 100%)', accent: '#10b981', cardBg: 'rgba(15, 23, 42, 0.88)', text: '#f8fafc', is3d: true, isLight: false },
    '3d_bongkar': { bg: 'linear-gradient(155deg, #0b1120 0%, #1d4ed8 55%, #0284c7 100%)', accent: '#38bdf8', cardBg: 'rgba(15, 23, 42, 0.85)', text: '#f8fafc', is3d: true, isLight: false },
    '3d_clay_lempung': { bg: 'linear-gradient(155deg, #fdf2f8 0%, #ede9fe 52%, #dbeafe 100%)', accent: '#ec4899', cardBg: 'rgba(255, 255, 255, 0.92)', text: '#0f172a', is3d: true, isLight: true },
    '3d_miniatur': { bg: 'linear-gradient(155deg, #eff6ff 0%, #dbeafe 55%, #e0e7ff 100%)', accent: '#2563eb', cardBg: 'rgba(255, 255, 255, 0.92)', text: '#0f172a', is3d: true, isLight: true },
    '3d_paperworld': { bg: 'linear-gradient(155deg, #fefce8 0%, #ffedd5 55%, #fef3c7 100%)', accent: '#ea580c', cardBg: 'rgba(255, 255, 255, 0.94)', text: '#1c1917', is3d: true, isLight: true },
    '3d_voxelverse': { bg: 'linear-gradient(155deg, #0f172a 0%, #1e1b4b 55%, #312e81 100%)', accent: '#38bdf8', cardBg: 'rgba(15, 23, 42, 0.86)', text: '#f8fafc', is3d: true, isLight: false },
    '2d_kliping': { bg: 'linear-gradient(160deg, #faf5ef 0%, #f3e8d8 55%, #e7d7c1 100%)', accent: '#dc2626', cardBg: 'rgba(255, 251, 245, 0.96)', text: '#1c1917', is3d: false, isLight: true },
    '2d_flatlife': { bg: 'linear-gradient(160deg, #f0f9ff 0%, #e0f2fe 55%, #fef3c7 100%)', accent: '#0284c7', cardBg: 'rgba(255, 255, 255, 0.96)', text: '#0f172a', is3d: false, isLight: true },
    '2d_sketsa': { bg: 'linear-gradient(160deg, #fcfbf7 0%, #f5f2e9 55%, #eae5d7 100%)', accent: '#2563eb', cardBg: 'rgba(255, 255, 255, 0.96)', text: '#18181b', is3d: false, isLight: true },
    '2d_anime_lofi': { bg: 'linear-gradient(160deg, #1e1b4b 0%, #4c1d95 52%, #c2410c 100%)', accent: '#fb923c', cardBg: 'rgba(30, 27, 75, 0.88)', text: '#fff7ed', is3d: false, isLight: false },
    '2d_lantang': { bg: 'linear-gradient(160deg, #09090b 0%, #18181b 55%, #1e3a8a 100%)', accent: '#facc15', cardBg: 'rgba(24, 24, 27, 0.90)', text: '#ffffff', is3d: false, isLight: false },
    '2d_geometrik': { bg: 'linear-gradient(155deg, #fafaf9 0%, #f4f4f5 55%, #e4e4e7 100%)', accent: '#dc2626', cardBg: 'rgba(255, 255, 255, 0.98)', text: '#09090b', is3d: false, isLight: true },
    '2d_tajuk': { bg: 'linear-gradient(160deg, #fffbeb 0%, #fef3c7 55%, #fde68a 100%)', accent: '#b45309', cardBg: 'rgba(255, 255, 255, 0.96)', text: '#1c1917', is3d: false, isLight: true },
    '2d_arsip': { bg: 'linear-gradient(160deg, #292524 0%, #1c1917 55%, #0c0a09 100%)', accent: '#f59e0b', cardBg: 'rgba(254, 243, 199, 0.96)', text: '#1c1917', is3d: false, isLight: true },
    '2d_blueprint': { bg: 'linear-gradient(160deg, #0c1938 0%, #1e3a8a 55%, #172554 100%)', accent: '#38bdf8', cardBg: 'rgba(15, 23, 42, 0.85)', text: '#e0f2fe', is3d: false, isLight: false },
    '2d_terminal': { bg: 'linear-gradient(160deg, #020617 0%, #090d16 55%, #064e3b 100%)', accent: '#10b981', cardBg: 'rgba(9, 13, 22, 0.92)', text: '#ecfdf5', is3d: false, isLight: false },
    '2d_pelita': { bg: 'linear-gradient(160deg, #060608 0%, #1c0f08 55%, #09090b 100%)', accent: '#fb923c', cardBg: 'rgba(18, 12, 10, 0.88)', text: '#fff7ed', is3d: false, isLight: false },
    '2d_kaset': { bg: 'linear-gradient(160deg, #18181b 0%, #312e81 55%, #0f172a 100%)', accent: '#f43f5e', cardBg: 'rgba(15, 23, 42, 0.88)', text: '#f8fafc', is3d: false, isLight: false },
    default2d: { bg: 'linear-gradient(160deg, #0f172a 0%, #1d4ed8 55%, #0284c7 100%)', accent: '#38bdf8', cardBg: 'rgba(15, 23, 42, 0.85)', text: '#ffffff', is3d: false, isLight: false },
    default3d: { bg: 'linear-gradient(155deg, #0f172a 0%, #1e3a8a 50%, #312e81 100%)', accent: '#38bdf8', cardBg: 'rgba(15, 23, 42, 0.86)', text: '#ffffff', is3d: true, isLight: false },
};

function resolveStudioFont(styleKey = '') {
    const key = String(styleKey || '').toLowerCase();
    if (key === '2d_terminal') {
        return '"SF Mono", ui-monospace, Menlo, monospace';
    }
    if (/(luxury_dark|cinestory|pelita)/.test(key)) {
        return '"Optima", "Avenir Next", "Palatino", Georgia, serif';
    }
    if (/(storybook|arsip|kliping|geometrik|tajuk)/.test(key)) {
        return '"Palatino", Georgia, "Optima", serif';
    }
    if (/(precision|blueprint|voxelverse|kaset)/.test(key)) {
        return '"DIN Alternate", "Futura", "Avenir Next", sans-serif';
    }
    if (/(panelverse|lantang|bongkar|miniatur)/.test(key)) {
        return '"Avenir Next", "Futura", "Arial Rounded MT Bold", sans-serif';
    }
    return '"Arial Rounded MT Bold", "SF Pro Rounded", "Avenir Next", "Trebuchet MS", sans-serif';
}

const StudioParticleOverlay = ({ styleKey = '', frame = 0, accentHex = '#38bdf8', isLight = false }) => {
    const key = String(styleKey || '').toLowerCase();
    let colors = [accentHex || '#38bdf8', '#fde68a', '#bae6fd', '#5eead4'];
    let shape = 'orb';
    if (/(luxury_dark|storybook|tajuk|arsip)/.test(key)) {
        colors = ['#fde047', '#f59e0b', '#fef3c7', '#ffffff'];
        shape = 'diamond';
    } else if (/(precision|blueprint|terminal|voxelverse|panelverse)/.test(key)) {
        colors = ['#22d3ee', '#38bdf8', '#a855f7', '#facc15'];
        shape = 'square';
    } else if (/(pelita|cinestory|kaset)/.test(key)) {
        colors = ['#fb7185', '#fb923c', '#fda4af', '#fde68a'];
        shape = 'orb';
    } else if (/(clay|paperworld|flatlife)/.test(key)) {
        colors = ['#f472b6', '#fbbf24', '#34d399', '#60a5fa'];
        shape = 'orb';
    }

    const count = 22;
    return (
        <svg
            width="720"
            height="1280"
            viewBox="0 0 720 1280"
            style={{ position: 'absolute', inset: 0, pointerEvents: 'none', zIndex: 16, opacity: isLight ? 0.52 : 0.72 }}
        >
            {Array.from({ length: count }, (_, i) => {
                const seed = (i * 97 + 31) % 1000;
                const baseX = 36 + ((seed * 7.3) % 648);
                const speedY = 0.55 + (i % 5) * 0.24;
                const rawY = 1240 - (((frame * speedY) + (seed * 1.3)) % 1180);
                const driftX = baseX + Math.sin(frame * 0.035 + i * 1.7) * (10 + (i % 4) * 4);
                const pulse = 0.42 + 0.55 * (0.5 + 0.5 * Math.sin(frame * 0.08 + i * 2.1));
                const r = 2.2 + (i % 4) * 1.25;
                const col = colors[i % colors.length];
                if (shape === 'diamond') {
                    const s = r * 1.45;
                    return (
                        <polygon
                            key={i}
                            points={`${driftX},${rawY - s} ${driftX + s * 0.75},${rawY} ${driftX},${rawY + s} ${driftX - s * 0.75},${rawY}`}
                            fill={col}
                            opacity={pulse * 0.65}
                        />
                    );
                }
                if (shape === 'square') {
                    const s = r * 1.6;
                    return (
                        <rect
                            key={i}
                            x={driftX - s * 0.5}
                            y={rawY - s * 0.5}
                            width={s}
                            height={s}
                            rx={1.5}
                            fill={col}
                            opacity={pulse * 0.58}
                        />
                    );
                }
                return <circle key={i} cx={driftX} cy={rawY} r={r} fill={col} opacity={pulse * 0.62} />;
            })}
        </svg>
    );
};

function findActiveChunk(chunks, timeSec) {
    for (let i = 0; i < chunks.length; i += 1) {
        const ch = chunks[i];
        const next = chunks[i + 1];
        const gap = next ? next.start - ch.end : 99;
        const maxEnd = ch.effective_end ?? (next ? (gap <= 0.85 ? next.start : ch.end + 0.22) : ch.end + 0.3);
        const minStart = i === 0 ? Math.max(0, ch.start - 0.02) : ch.start;
        if (timeSec >= minStart && timeSec < maxEnd) {
            return ch;
        }
    }
    return null;
}

const PelitaHorrorOverlay = ({ frame, sceneLocalFrame, fps }) => {
    const flicker = 0.72 + Math.sin(frame * 0.42) * 0.14 + Math.cos(frame * 1.15) * 0.09;
    const fogX = ((frame * 2.2) % 900) - 450;
    const shadowScale = interpolate(sceneLocalFrame, [0, fps * 4], [0.92, 1.24], { extrapolateRight: 'clamp' });
    const sway = Math.sin(frame / 16) * 8;

    return (
        <>
            {/* Flickering lantern radial spotlight */}
            <div
                style={{
                    position: 'absolute',
                    inset: 0,
                    background: `radial-gradient(circle at ${50 + Math.sin(frame / 22) * 5}% 44%, rgba(251, 146, 60, ${0.26 * flicker}) 0%, rgba(124, 45, 18, ${0.14 * flicker}) 32%, rgba(5, 5, 8, 0.86) 76%)`,
                    pointerEvents: 'none',
                    zIndex: 5,
                }}
            />
            {/* Creeping silhouette shadow & animated SVG lantern SVG */}
            <svg
                width="720"
                height="1280"
                viewBox="0 0 720 1280"
                style={{ position: 'absolute', inset: 0, pointerEvents: 'none', zIndex: 14, opacity: 0.72 }}
            >
                <g transform={`translate(${360 + sway}, 880) scale(${shadowScale})`}>
                    <ellipse cx="0" cy="-210" rx="52" ry="62" fill="#050507" opacity="0.88" />
                    <path d="M-95,120 C-85,-120 -55,-145 0,-145 C55,-145 85,-120 95,120 Z" fill="#050507" opacity="0.92" />
                    <circle cx="-16" cy="-212" r="5" fill="#fb923c" opacity={flicker} />
                    <circle cx="16" cy="-212" r="5" fill="#fb923c" opacity={flicker} />
                </g>
                {/* Drifting volumetric mist paths */}
                <ellipse cx={360 + fogX * 0.45} cy="1020" rx="460" ry="95" fill="rgba(255,247,237,0.06)" />
                <ellipse cx={260 - fogX * 0.35} cy="720" rx="420" ry="70" fill="rgba(251,146,60,0.05)" />
            </svg>
        </>
    );
};

const ProceduralStageGraphic = ({ styleKey, palette, activeScene, sceneIdx, sceneCount, sceneLocalFrame, frame, fps }) => {
    const enter = spring({ frame: sceneLocalFrame, fps, config: { damping: 12, stiffness: 150, mass: 0.65 } });
    const rawCaption = String(activeScene.caption || `Bagian ${sceneIdx + 1}`);
    const words = rawCaption.split(/\s+/).filter(Boolean);
    const statValue = Math.round(enter * (activeScene.bar_percent || 86));

    if (styleKey === '2d_pelita') {
        const sway = Math.sin(frame / 16) * 6;
        const mist = (frame * 2.4) % 360;
        const approach = interpolate(frame, [0, fps * 14], [0.55, 1.28], { extrapolateRight: 'clamp' });
        const flick = 0.72 + Math.sin(frame * 0.45) * 0.16 + Math.cos(frame * 1.2) * 0.1;
        return (
            <svg width="100%" height="100%" viewBox="0 0 640 720" preserveAspectRatio="xMidYMid slice">
                <defs>
                    <linearGradient id="pelitaNight" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#04050a" />
                        <stop offset="60%" stopColor="#0f0b0e" />
                        <stop offset="100%" stopColor="#1c0d07" />
                    </linearGradient>
                    <radialGradient id="pelitaHalo" cx="50%" cy="50%" r="50%">
                        <stop offset="0%" stopColor="#fed7aa" stopOpacity={0.95 * flick} />
                        <stop offset="35%" stopColor="#fb923c" stopOpacity={0.45 * flick} />
                        <stop offset="100%" stopColor="#04050a" stopOpacity="0" />
                    </radialGradient>
                </defs>
                <rect width="640" height="720" fill="url(#pelitaNight)" />
                <circle cx={120 + (frame * 0.25)} cy="120" r="36" fill="#e2e8f0" opacity="0.18" />
                <path d="M0,470 Q90,410 180,455 Q290,390 390,450 Q510,400 640,460 L640,720 L0,720 Z" fill="#07080d" />
                <g transform={`rotate(${sway * 0.45} 90 540)`}>
                    <path d="M80,580 Q70,350 45,160" stroke="#040507" strokeWidth="10" fill="none" />
                    <path d="M58,280 Q10,250 0,210 Q38,240 64,268 Z" fill="#040507" />
                </g>
                <g transform={`rotate(${-sway * 0.5} 550 560)`}>
                    <path d="M560,600 Q570,370 595,180" stroke="#040507" strokeWidth="11" fill="none" />
                    <path d="M572,300 Q505,270 480,235 Q535,255 574,286 Z" fill="#040507" />
                </g>
                <g transform="translate(190, 250)">
                    <polygon points="10,95 130,15 250,95" fill="#18110e" />
                    <rect x="35" y="95" width="190" height="145" fill="#120c09" stroke="#2c1d15" strokeWidth="2" />
                    <rect x="105" y="125" width="50" height="115" fill="#050406" />
                    <circle cx="130" cy="120" r="145" fill="url(#pelitaHalo)" />
                    <g transform={`translate(130, 95) rotate(${sway})`}>
                        <line x1="0" y1="0" x2="0" y2="20" stroke="#7c2d12" strokeWidth="2.5" />
                        <path d="M-9,20 L9,20 L12,38 L-12,38 Z" fill="rgba(251,146,60,0.55)" stroke="#ea580c" strokeWidth="2" />
                        <ellipse cx="0" cy="30" rx="5" ry="8" fill="#fff7ed" opacity={flick} />
                    </g>
                </g>
                <g transform={`translate(${320 + sway * 1.1}, 620) scale(${approach})`}>
                    <ellipse cx="0" cy="-145" rx="34" ry="42" fill="#040507" opacity="0.92" />
                    <path d="M-64,95 C-56,-85 -36,-102 0,-102 C36,-102 56,-85 64,95 Z" fill="#040507" opacity="0.94" />
                    <circle cx="-11" cy="-148" r="3.5" fill="#fb923c" opacity={flick} />
                    <circle cx="11" cy="-148" r="3.5" fill="#fb923c" opacity={flick} />
                </g>
                <ellipse cx={160 + mist * 0.45} cy="560" rx="320" ry="48" fill="rgba(255,247,237,0.06)" />
                <ellipse cx={480 - mist * 0.4} cy="650" rx="340" ry="52" fill="rgba(251,146,60,0.05)" />
            </svg>
        );
    }

    if (styleKey === '2d_blueprint') {
        const dashOffset = interpolate(sceneLocalFrame, [0, 35], [420, 0], { extrapolateRight: 'clamp' });
        return (
            <div style={{ position: 'relative', flex: 1, display: 'flex', flexDirection: 'column', justifyContent: 'center', alignItems: 'center', gap: 18, padding: 24 }}>
                <svg width="260" height="220" viewBox="0 0 260 220">
                    <circle cx="130" cy="110" r="84" fill="none" stroke="#38bdf8" strokeWidth="2.5" strokeDasharray="420" strokeDashoffset={dashOffset} />
                    <rect x="70" y="55" width="120" height="110" rx="14" fill="none" stroke="#e0f2fe" strokeWidth="2.5" strokeDasharray="460" strokeDashoffset={dashOffset} />
                    <g transform={`rotate(${frame * 1.4} 130 110)`}>
                        <line x1="130" y1="20" x2="130" y2="200" stroke="#38bdf8" strokeWidth="1.5" opacity="0.6" />
                        <line x1="40" y1="110" x2="220" y2="110" stroke="#38bdf8" strokeWidth="1.5" opacity="0.6" />
                    </g>
                    <text x="130" y="118" textAnchor="middle" fill="#ffffff" fontSize="28" fontWeight="900">{`#${sceneIdx + 1}`}</text>
                </svg>
                <div style={{ fontSize: 34, fontWeight: 900, textAlign: 'center', lineHeight: 1.2 }}>{rawCaption}</div>
            </div>
        );
    }

    if (styleKey === '2d_terminal') {
        const visibleChars = Math.min(rawCaption.length, Math.max(1, Math.floor(sceneLocalFrame * 1.6)));
        return (
            <div style={{ flex: 1, display: 'flex', flexDirection: 'column', justifyContent: 'space-between', padding: 22, gap: 14 }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: 8, borderBottom: '1px solid rgba(16,185,129,0.28)', paddingBottom: 10 }}>
                    <span style={{ width: 11, height: 11, borderRadius: 99, backgroundColor: '#ef4444' }} />
                    <span style={{ width: 11, height: 11, borderRadius: 99, backgroundColor: '#f59e0b' }} />
                    <span style={{ width: 11, height: 11, borderRadius: 99, backgroundColor: '#10b981' }} />
                    <span style={{ marginLeft: 8, fontSize: 13, opacity: 0.78 }}>{`session-0${sceneIdx + 1}.sh`}</span>
                </div>
                <div style={{ flex: 1, display: 'flex', flexDirection: 'column', justifyContent: 'center', gap: 16 }}>
                    <div style={{ background: 'rgba(16,185,129,0.12)', border: '1px solid rgba(16,185,129,0.35)', borderRadius: 16, padding: 18, fontSize: 28, fontWeight: 800, lineHeight: 1.35 }}>
                        <span style={{ color: '#10b981' }}>{'> '}</span>
                        {rawCaption.slice(0, visibleChars)}
                        {frame % 16 < 9 ? <span style={{ color: '#10b981' }}>▌</span> : null}
                    </div>
                    {[0, 1, 2].map((row) => {
                        const rowProg = spring({ frame: Math.max(0, sceneLocalFrame - row * 6), fps, config: { damping: 14, stiffness: 140 } });
                        const pct = Math.min(100, Math.round(rowProg * (70 + row * 12)));
                        return (
                            <div key={row} style={{ opacity: rowProg, transform: `translateX(${(1 - rowProg) * 28}px)` }}>
                                <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: 13, marginBottom: 4, opacity: 0.85 }}>
                                    <span>{`METRIK #${row + 1}`}</span>
                                    <span>{`${pct}%`}</span>
                                </div>
                                <div style={{ height: 10, borderRadius: 999, background: 'rgba(148,163,184,0.2)' }}>
                                    <div style={{ width: `${pct}%`, height: '100%', borderRadius: 999, background: '#10b981' }} />
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        );
    }

    if (styleKey === '2d_tajuk' || styleKey === '2d_geometrik') {
        const bars = [44, 72, statValue, 92];
        return (
            <div style={{ flex: 1, display: 'flex', flexDirection: 'column', justifyContent: 'center', alignItems: 'center', padding: 26, gap: 22 }}>
                <div style={{ fontSize: 72, fontWeight: 900, color: palette.accent, lineHeight: 1 }}>{`${statValue}%`}</div>
                <div style={{ display: 'flex', alignItems: 'flex-end', gap: 16, height: 150 }}>
                    {bars.map((val, bi) => {
                        const bSpring = spring({ frame: Math.max(0, sceneLocalFrame - bi * 4), fps, config: { damping: 13, stiffness: 140 } });
                        return (
                            <div
                                key={bi}
                                style={{
                                    width: 44,
                                    height: `${Math.round(bSpring * val)}%`,
                                    borderRadius: '10px 10px 4px 4px',
                                    background: bi === 2 ? palette.accent : (palette.isLight ? '#1e293b' : '#38bdf8'),
                                }}
                            />
                        );
                    })}
                </div>
                <div style={{ fontSize: 34, fontWeight: 900, textAlign: 'center', lineHeight: 1.2 }}>{rawCaption}</div>
            </div>
        );
    }

    // Default energetic procedural kinetic beat card (words pop one by one + bar)
    return (
        <div style={{ flex: 1, display: 'flex', flexDirection: 'column', justifyContent: 'center', alignItems: 'center', padding: 26, textAlign: 'center', gap: 22 }}>
            <div style={{ fontSize: 20, fontWeight: 900, color: palette.accent, textTransform: 'uppercase', letterSpacing: '0.12em' }}>
                {`BAGIAN ${sceneIdx + 1} / ${sceneCount}`}
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', justifyContent: 'center', gap: 10 }}>
                {words.map((word, wi) => {
                    const ws = spring({ frame: Math.max(0, sceneLocalFrame - wi * 3), fps, config: { damping: 11, stiffness: 185, mass: 0.6 } });
                    return (
                        <span
                            key={`${wi}-${word}`}
                            style={{
                                fontSize: 40,
                                fontWeight: 900,
                                lineHeight: 1.15,
                                transform: `scale(${0.7 + ws * 0.3}) translateY(${(1 - ws) * 20}px)`,
                                opacity: ws,
                                color: wi === 0 ? palette.accent : palette.text,
                            }}
                        >
                            {word}
                        </span>
                    );
                })}
            </div>
            <div style={{ width: '84%', height: 14, borderRadius: 999, backgroundColor: 'rgba(148,163,184,0.26)', overflow: 'hidden' }}>
                <div style={{ width: `${statValue}%`, height: '100%', backgroundColor: palette.accent, borderRadius: 999 }} />
            </div>
        </div>
    );
};

const BrandLockupOverlay = ({ logoDataUri, watermarkText, frame, isLight = false }) => {
    const cleanLogo = String(logoDataUri || '').trim();
    const rawText = String(watermarkText || '').trim();
    const isHandle = rawText.startsWith('@');
    const cleanText = isHandle
        ? `@${rawText.replace(/^@+/, '').trim()}`
        : rawText.replace(/^@+/, '').trim();
    if (!cleanLogo && !cleanText) return null;

    const fadeIn = Math.min(1, frame / 10);

    // Ultra-simple subtle thin creator watermark when no image logo is uploaded (slightly larger & clearer, still thin)
    if (!cleanLogo && cleanText) {
        return (
            <div
                style={{
                    position: 'absolute',
                    top: 24,
                    right: 26,
                    zIndex: 60,
                    pointerEvents: 'none',
                    opacity: fadeIn * 0.74,
                }}
            >
                <span
                    style={{
                        fontFamily: "'Avenir Next', 'SF Pro Rounded', 'Plus Jakarta Sans', 'Montserrat', 'Helvetica Neue', sans-serif",
                        color: isLight ? 'rgba(15, 23, 42, 0.66)' : 'rgba(255, 255, 255, 0.96)',
                        fontSize: 16,
                        fontWeight: 500,
                        letterSpacing: isHandle ? '0.045em' : '0.06em',
                        textTransform: isHandle || /[a-z]/.test(cleanText) ? 'none' : 'uppercase',
                        textShadow: isLight ? '0 1px 3px rgba(255,255,255,0.45)' : '0 1px 5px rgba(0,0,0,0.36)',
                        whiteSpace: 'nowrap',
                    }}
                >
                    {cleanText.slice(0, 32)}
                </span>
            </div>
        );
    }

    return (
        <div
            style={{
                position: 'absolute',
                top: 22,
                right: 24,
                zIndex: 60,
                pointerEvents: 'none',
                display: 'inline-flex',
                flexDirection: 'row',
                alignItems: 'center',
                gap: 9,
                padding: isLight ? '6px 15px 6px 8px' : '5px 14px 5px 7px',
                borderRadius: 999,
                backgroundColor: isLight ? 'rgba(15, 23, 42, 0.88)' : 'rgba(9, 13, 22, 0.78)',
                border: isLight ? '1px solid rgba(255, 255, 255, 0.28)' : '1px solid rgba(255, 255, 255, 0.22)',
                boxShadow: isLight ? '0 5px 16px rgba(15, 23, 42, 0.28)' : '0 4px 14px rgba(0, 0, 0, 0.44)',
                opacity: fadeIn * 0.97,
            }}
        >
            <Img
                src={cleanLogo}
                style={{
                    width: 30,
                    height: 30,
                    borderRadius: 999,
                    objectFit: 'cover',
                    backgroundColor: 'rgba(255, 255, 255, 0.95)',
                    border: '1.5px solid rgba(255, 255, 255, 0.70)',
                    flexShrink: 0,
                }}
            />
            {cleanText ? (
                <span
                    style={{
                        color: 'rgba(255, 255, 255, 0.92)',
                        fontSize: 15,
                        fontWeight: 700,
                        letterSpacing: isHandle ? '0.025em' : '0.06em',
                        textTransform: isHandle || /[a-z]/.test(cleanText) ? 'none' : 'uppercase',
                        textShadow: '0 1px 4px rgba(0,0,0,0.45)',
                        maxWidth: 240,
                        overflow: 'hidden',
                        textOverflow: 'ellipsis',
                        whiteSpace: 'nowrap',
                    }}
                >
                    {cleanText.slice(0, 32)}
                </span>
            ) : null}
        </div>
    );
};

const StoryProgressBar = () => null;

// Top-positioned single concise chapter/place badge (NEVER stacked above bottom subtitles!)
const InteractiveStageHud = ({ scene, subBeat, frame, isSpeaking, accentHex, topOffset = 14 }) => {
    const facts = Array.isArray(scene?.facts) ? scene.facts.filter(Boolean) : [];
    const title = String(scene?.title || scene?.caption || '').trim();
    const activeFact = facts.length > 0 ? String(facts[subBeat % facts.length]).trim() : '';
    const displayLabel = title || activeFact;
    if (!displayLabel) return null;

    const badgeText = activeFact && title && !title.toLowerCase().includes(activeFact.toLowerCase())
        ? `${title.slice(0, 42)} • ${activeFact.slice(0, 32)}`
        : displayLabel.slice(0, 64);

    return (
        <div
            style={{
                position: 'absolute',
                top: topOffset,
                left: 14,
                right: 14,
                display: 'flex',
                justifyContent: 'center',
                pointerEvents: 'none',
                zIndex: 18,
            }}
        >
            <div
                style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: 8,
                    padding: '6px 14px',
                    borderRadius: 16,
                    backgroundColor: 'rgba(9, 13, 22, 0.82)',
                    border: `1.5px solid ${accentHex || '#38bdf8'}`,
                    color: '#f8fafc',
                    fontSize: 13.5,
                    fontWeight: 800,
                    maxWidth: '94%',
                    textAlign: 'center',
                }}
            >
                <div style={{ display: 'flex', alignItems: 'flex-end', gap: 2, height: 13, flexShrink: 0 }}>
                    {[0, 1, 2, 3].map((bar) => {
                        const h = isSpeaking ? 4 + Math.abs(Math.sin(frame * 0.32 + bar * 1.4)) * 9 : 4;
                        return (
                            <span
                                key={bar}
                                style={{
                                    width: 3,
                                    height: h,
                                    borderRadius: 2,
                                    backgroundColor: accentHex || '#38bdf8',
                                }}
                            />
                        );
                    })}
                </div>
                <span style={{ lineHeight: 1.25 }}>{badgeText}</span>
            </div>
        </div>
    );
};

export const EditorialSubtitle = ({ chunk, timeSec, subtitleStyle = 'karaoke_gold', styleKey = '', showCta = false, hasCta = false }) => {
    if (!chunk) return null;
    const resolvedStyle = subtitleStyle === 'clean_shadow' || styleKey === '2d_pelita'
        ? 'clean_shadow'
        : ((subtitleStyle === 'auto' || !subtitleStyle) && (styleKey === '2d_cerita_akar' || styleKey === '2d_code_cerita_akar')
            ? 'karaoke_green'
            : subtitleStyle);

    const studioFont = resolveStudioFont(styleKey);
    const boxConfigs = {
        karaoke_gold: {
            bg: 'rgba(9, 13, 22, 0.82)',
            border: '1px solid rgba(255,255,255,0.16)',
            radius: 16,
            pad: '9px 18px',
            shadow: '0 10px 26px rgba(0,0,0,0.38)',
            font: studioFont,
            activeColor: '#facc15',
            inactiveColor: '#f8fafc',
            activeBg: 'transparent',
            textShadow: '0 2px 10px rgba(0,0,0,0.85)',
        },
        karaoke_green: {
            bg: 'transparent',
            border: 'none',
            radius: 10,
            pad: '4px 10px',
            shadow: 'none',
            font: '"Arial Rounded MT Bold", "SF Pro Rounded", "Avenir Next", sans-serif',
            activeColor: '#071907',
            inactiveColor: '#ffffff',
            activeBg: '#7bc043',
            textShadow: '0 3px 12px rgba(0,0,0,0.95), 0 1px 4px rgba(0,0,0,0.9)',
        },
        clean_shadow: {
            bg: 'transparent',
            border: 'none',
            radius: 0,
            pad: '4px 12px',
            shadow: 'none',
            font: studioFont,
            activeColor: '#fde047',
            inactiveColor: '#ffffff',
            activeBg: 'transparent',
            textShadow: '0 3px 14px rgba(0,0,0,0.95), 0 0 6px rgba(0,0,0,0.9)',
        },
        tiktok_pop: {
            bg: 'transparent',
            border: 'none',
            radius: 0,
            pad: '4px 8px',
            shadow: 'none',
            font: '"Arial Rounded MT Bold", "SF Pro Rounded", "Avenir Next", sans-serif',
            activeColor: '#09090b',
            inactiveColor: '#ffffff',
            activeBg: '#facc15',
            textShadow: '0 3px 10px rgba(0,0,0,0.95)',
        },
        glass_frosted: {
            bg: 'rgba(12, 16, 28, 0.86)',
            border: '1px solid rgba(245, 158, 11, 0.55)',
            radius: 12,
            pad: '10px 20px',
            shadow: '0 12px 28px rgba(0,0,0,0.45)',
            font: '"Optima", "Palatino", Georgia, serif',
            activeColor: '#fbbf24',
            inactiveColor: '#fef3c7',
            activeBg: 'transparent',
            textShadow: '0 2px 8px rgba(0,0,0,0.85)',
        },
        neon_cyber: {
            bg: 'rgba(8, 15, 36, 0.88)',
            border: '1.5px solid #22d3ee',
            radius: 12,
            pad: '9px 18px',
            shadow: '0 0 20px rgba(34,211,238,0.28)',
            font: '"DIN Alternate", "Futura", ui-monospace, SFMono-Regular, Menlo, monospace',
            activeColor: '#22d3ee',
            inactiveColor: '#e2e8f0',
            activeBg: 'transparent',
            textShadow: '0 2px 10px rgba(0,0,0,0.9)',
        },
        editorial_paper: {
            bg: '#fef3c7',
            border: '2px solid #92400e',
            radius: 12,
            pad: '9px 18px',
            shadow: '0 10px 24px rgba(0,0,0,0.34)',
            font: '"Palatino", Georgia, "Optima", serif',
            activeColor: '#b45309',
            inactiveColor: '#1c1917',
            activeBg: 'transparent',
            textShadow: 'none',
        },
    };
    const cfg = boxConfigs[resolvedStyle] || boxConfigs.karaoke_gold;

    return (
        <div
            style={{
                position: 'absolute',
                bottom: showCta && hasCta ? 225 : 155,
                left: 32,
                right: 32,
                display: 'flex',
                justifyContent: 'center',
                zIndex: 35,
                pointerEvents: 'none',
            }}
        >
            <div
                style={{
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    flexWrap: 'wrap',
                    gap: '5px 11px',
                    padding: cfg.pad,
                    borderRadius: cfg.radius,
                    backgroundColor: cfg.bg,
                    border: cfg.border,
                    boxShadow: cfg.shadow,
                    maxWidth: 630,
                }}
            >
                {(() => {
                    const wordsArr = chunk.words || [];
                    let activeIdx = -1;
                    for (let wi = wordsArr.length - 1; wi >= 0; wi -= 1) {
                        const wItem = wordsArr[wi];
                        const nextItem = wordsArr[wi + 1];
                        const wEnd = nextItem ? nextItem.start : chunk.effective_end;
                        if (timeSec >= wItem.start - 0.01) {
                            if (timeSec < wEnd) activeIdx = wi;
                            break;
                        }
                    }
                    return wordsArr.map((w, idx) => {
                        const isSpoken = idx === activeIdx;
                        return (
                            <span
                                key={`${idx}-${w.text}`}
                                style={{
                                    fontFamily: cfg.font,
                                    fontSize: resolvedStyle === 'tiktok_pop' || resolvedStyle === 'karaoke_green' ? 28 : 25,
                                    lineHeight: 1.25,
                                    fontWeight: resolvedStyle === 'tiktok_pop' || resolvedStyle === 'karaoke_green' ? 900 : 800,
                                    letterSpacing: '-0.01em',
                                    color: isSpoken ? cfg.activeColor : cfg.inactiveColor,
                                    backgroundColor: isSpoken ? cfg.activeBg : 'transparent',
                                    padding: cfg.activeBg !== 'transparent' && isSpoken ? (resolvedStyle === 'karaoke_green' ? '2px 10px' : '1px 7px') : 0,
                                    borderRadius: resolvedStyle === 'karaoke_green' ? 10 : 7,
                                    textShadow: isSpoken && cfg.activeBg !== 'transparent' ? 'none' : cfg.textShadow,
                                    transform: isSpoken ? 'scale(1.06)' : 'scale(1.0)',
                                    marginInline: isSpoken ? 2 : 0,
                                    display: 'inline-block',
                                }}
                            >
                                {w.text}
                            </span>
                        );
                    });
                })()}
            </div>
        </div>
    );
};

function buildSceneSequences(safeScenes, sceneTimings, durationInFrames, fps) {
    const count = Math.max(1, safeScenes.length);
    const totalFrames = Math.max(count, durationInFrames);
    const useExactTimings = Array.isArray(sceneTimings) && sceneTimings.length === count && count > 0;

    const sequences = [];
    let prevEndFrame = 0;

    for (let i = 0; i < count; i += 1) {
        const fromFrame = i === 0 ? 0 : prevEndFrame;
        let endFrame;
        if (i === count - 1) {
            endFrame = totalFrames;
        } else if (useExactTimings) {
            const st = sceneTimings[i] || {};
            const rawStart = Number(st.start || 0);
            const rawEnd = Number.isFinite(Number(st.end))
                ? Number(st.end)
                : rawStart + Math.max(0.2, Number(st.duration || 1));
            const targetEnd = Math.round(rawEnd * fps);
            const maxAllowedEnd = totalFrames - (count - 1 - i);
            endFrame = Math.min(maxAllowedEnd, Math.max(fromFrame + 1, targetEnd));
        } else {
            const equalStep = Math.max(1, Math.floor(totalFrames / count));
            endFrame = Math.min(totalFrames - (count - 1 - i), Math.max(fromFrame + 1, (i + 1) * equalStep));
        }
        const durFrames = Math.max(1, endFrame - fromFrame);
        sequences.push({
            index: i,
            from: fromFrame,
            durationInFrames: durFrames,
            endFrame: fromFrame + durFrames,
        });
        prevEndFrame = fromFrame + durFrames;
    }
    return sequences;
}

const SceneStageContent = ({
    style_key,
    palette,
    is3dMode,
    isLight,
    isPelita,
    glitchShift,
    floatY,
    safeScenes,
    sceneIdx,
    framesPerScene,
    globalFrame,
    fps,
    show_scene_label,
    isSpeaking,
}) => {
    const sceneLocalFrame = useCurrentFrame();
    const activeScene = safeScenes[sceneIdx] || safeScenes[0];
    const prevScene = sceneIdx > 0 ? safeScenes[sceneIdx - 1] : null;
    const crossfadeFrames = 12;
    const subBeatFrames = Math.max(18, Math.floor(framesPerScene / 3));
    const subBeat = Math.min(2, Math.floor(sceneLocalFrame / subBeatFrames));
    const beatLocalFrame = sceneLocalFrame - subBeat * subBeatFrames;

    const entrance = spring({
        frame: sceneLocalFrame,
        fps,
        config: { damping: 13, stiffness: 140, mass: 0.7 },
    });
    const beatSpring = spring({
        frame: beatLocalFrame,
        fps,
        config: { damping: 12, stiffness: 165, mass: 0.65 },
    });

    const rotY = is3dMode ? Math.sin(globalFrame / 22) * 4.5 : interpolate(entrance, [0, 1], [-3.5, 0]);
    const panDir = (sceneIdx + subBeat) % 2 === 0 ? 1 : -1;
    const panX = panDir * interpolate(sceneLocalFrame, [0, Math.max(1, framesPerScene)], [-26, 26]);
    const panY = (subBeat === 1 ? -1 : 1) * interpolate(beatLocalFrame, [0, Math.max(1, subBeatFrames)], [-10, 12]);
    const beatZoomBase = subBeat === 1 ? 1.13 : subBeat === 2 ? 1.07 : 1.0;
    const zoomScale = beatZoomBase + interpolate(beatLocalFrame, [0, Math.max(1, subBeatFrames)], [0.0, 0.08]);

    return (
        <>
            {isPelita ? <PelitaHorrorOverlay frame={globalFrame} sceneLocalFrame={sceneLocalFrame} fps={fps} /> : null}

            {is3dMode ? (
                <div style={{ position: 'absolute', inset: 0, zIndex: 10, overflow: 'hidden' }}>
                    <ThreeScene3D
                        styleKey={style_key}
                        sceneIndex={sceneIdx}
                        framesPerScene={framesPerScene}
                        sceneLocalFrame={sceneLocalFrame}
                        globalFrame={globalFrame}
                        sceneDataUri={activeScene.data_uri || ''}
                        prevSceneDataUri={prevScene?.data_uri || ''}
                        accentHex={palette.accent}
                        sceneObj={activeScene}
                        isSpeaking={isSpeaking}
                        fullBleed
                    />
                    <div
                        style={{
                            position: 'absolute',
                            inset: 0,
                            background: 'linear-gradient(180deg, rgba(6,10,18,0.48) 0%, rgba(6,10,18,0.0) 16%, rgba(6,10,18,0.0) 72%, rgba(6,10,18,0.72) 91%, rgba(6,10,18,0.88) 100%)',
                            pointerEvents: 'none',
                            zIndex: 12,
                        }}
                    />
                    {style_key === '3d_bongkar' && (activeScene.title || activeScene.caption) ? (
                        <div
                            style={{
                                position: 'absolute',
                                top: 68,
                                left: 26,
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: 11,
                                padding: '9px 18px',
                                borderRadius: 999,
                                backgroundColor: 'rgba(10, 12, 20, 0.88)',
                                border: `1.8px solid ${palette.accent}`,
                                boxShadow: `0 0 22px ${palette.accent}55`,
                                maxWidth: 440,
                                zIndex: 25,
                            }}
                        >
                            <div style={{ width: 10, height: 10, borderRadius: 999, backgroundColor: palette.accent, flexShrink: 0 }} />
                            <div style={{ display: 'flex', flexDirection: 'column', lineHeight: 1.15, minWidth: 0 }}>
                                <span style={{ color: '#ffffff', fontSize: 15, fontWeight: 900, letterSpacing: '0.05em', textTransform: 'uppercase', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                    {String(activeScene.title || activeScene.caption).slice(0, 38)}
                                </span>
                                {activeScene.caption && activeScene.title && activeScene.caption !== activeScene.title ? (
                                    <span style={{ color: '#cbd5e1', fontSize: 12.5, fontWeight: 600, overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                                        {String(activeScene.caption).slice(0, 44)}
                                    </span>
                                ) : null}
                            </div>
                        </div>
                    ) : null}
                    {show_scene_label ? (
                        <InteractiveStageHud
                            scene={activeScene}
                            subBeat={subBeat}
                            beatSpring={beatSpring}
                            frame={globalFrame}
                            isSpeaking={isSpeaking}
                            accentHex={palette.accent}
                            topOffset={90}
                        />
                    ) : null}
                </div>
            ) : (
                <div
                    style={{
                        position: 'absolute',
                        top: 138,
                        left: 26,
                        right: 26,
                        height: 780,
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        perspective: 1100,
                        zIndex: 10,
                    }}
                >
                    <div
                        style={{
                            width: '100%',
                            height: '100%',
                            borderRadius: 34,
                            background: palette.cardBg,
                            border: isLight ? '2px solid rgba(59,130,246,0.22)' : '2px solid rgba(255,255,255,0.16)',
                            boxShadow: '0 28px 64px rgba(2,6,23,0.45)',
                            transform: `translateX(${glitchShift}px) translateY(${floatY}px) rotateY(${rotY}deg) scale(${0.92 + entrance * 0.08})`,
                            overflow: 'hidden',
                            display: 'flex',
                            flexDirection: 'column',
                            justifyContent: 'space-between',
                            padding: 16,
                        }}
                    >
                        {activeScene.data_uri ? (
                            <div style={{ flex: 1, borderRadius: 24, overflow: 'hidden', position: 'relative', backgroundColor: isLight ? '#f8fafc' : '#020617' }}>
                                {prevScene && prevScene.data_uri && sceneLocalFrame < crossfadeFrames ? (
                                    <Img
                                        src={prevScene.data_uri}
                                        style={{
                                            position: 'absolute',
                                            inset: 0,
                                            width: '100%',
                                            height: '100%',
                                            objectFit: prevScene.is_raw_product ? 'contain' : 'cover',
                                            opacity: interpolate(sceneLocalFrame, [0, crossfadeFrames], [1, 0]),
                                        }}
                                    />
                                ) : null}
                                <Img
                                    src={activeScene.data_uri}
                                    style={{
                                        width: '100%',
                                        height: '100%',
                                        objectFit: activeScene.is_raw_product ? 'contain' : 'cover',
                                        transform: `scale(${zoomScale}) translate(${panX}px, ${panY}px)`,
                                        opacity: sceneLocalFrame < crossfadeFrames && prevScene?.data_uri
                                            ? interpolate(sceneLocalFrame, [0, crossfadeFrames], [0.18, 1])
                                            : 1,
                                    }}
                                />
                                <div
                                    style={{
                                        position: 'absolute',
                                        inset: 0,
                                        background: `linear-gradient(125deg, transparent 20%, rgba(255,255,255,0.08) ${38 + (globalFrame % 90) * 0.4}%, transparent 72%)`,
                                        pointerEvents: 'none',
                                    }}
                                />
                                <InteractiveStageHud
                                    scene={activeScene}
                                    subBeat={subBeat}
                                    beatSpring={beatSpring}
                                    frame={globalFrame}
                                    isSpeaking={isSpeaking}
                                    accentHex={palette.accent}
                                />
                                {show_scene_label ? (
                                    <div
                                        style={{
                                            position: 'absolute',
                                            top: 18,
                                            left: 18,
                                            backgroundColor: palette.accent,
                                            color: '#09090b',
                                            fontWeight: 900,
                                            fontSize: 15,
                                            padding: '5px 12px',
                                            borderRadius: 999,
                                            transform: `scale(${entrance})`,
                                            boxShadow: '0 8px 18px rgba(0,0,0,0.3)',
                                        }}
                                    >
                                        {`ADEGAN ${sceneIdx + 1}/${safeScenes.length}`}
                                    </div>
                                ) : null}
                            </div>
                        ) : (
                            <ProceduralStageGraphic
                                styleKey={style_key}
                                palette={palette}
                                activeScene={activeScene}
                                sceneIdx={sceneIdx}
                                sceneCount={safeScenes.length}
                                sceneLocalFrame={sceneLocalFrame}
                                frame={globalFrame}
                                fps={fps}
                            />
                        )}

                        {show_scene_label ? (
                            <div
                                style={{
                                    marginTop: 12,
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'space-between',
                                    gap: 12,
                                    padding: '10px 16px',
                                    borderRadius: 18,
                                    backgroundColor: isLight ? '#eff6ff' : 'rgba(255,255,255,0.08)',
                                }}
                            >
                                <span style={{ fontSize: 19, fontWeight: 800, color: isLight ? '#1e3a8a' : '#f8fafc' }}>
                                    {activeScene.caption || `Bagian ${sceneIdx + 1}`}
                                </span>
                                <span style={{ fontSize: 15, fontWeight: 900, color: palette.accent }}>
                                    {sceneIdx + 1}/{safeScenes.length}
                                </span>
                            </div>
                        ) : null}
                    </div>
                </div>
            )}
        </>
    );
};

export const MotionComposition = (props) => {
    const {
        product_title = '',
        hook_badge = '',
        price_tag = '',
        cta_text = '',
        watermark_text = '',
        brand_logo_data_uri = '',
        subtitle_style = 'karaoke_gold',
        show_scene_label = false,
        show_cta = false,
        content_type = 'animation_2d',
        style_key = '2d_lantang',
        authentic_thumb_data_uri = '',
        scenes = [],
        scene_timings = [],
        subtitle_chunks = [],
        custom_component = null,
    } = props;

    const frame = useCurrentFrame();
    const { fps, durationInFrames, width: compWidth } = useVideoConfig();
    const hdZoom = compWidth / 720;
    const timeSec = frame / fps;
    const activeChunk = findActiveChunk(subtitle_chunks, timeSec);

    const safeScenes = scenes.length > 0 ? scenes : [{ caption: product_title, data_uri: '', bar_percent: 88, facts: [] }];
    const sceneSequences = buildSceneSequences(safeScenes, scene_timings, durationInFrames, fps);
    const activeSeq = sceneSequences.find((sq) => frame >= sq.from && frame < sq.endFrame) || sceneSequences[sceneSequences.length - 1];
    const sceneIdx = activeSeq ? activeSeq.index : 0;
    const activeLocalFrame = activeSeq ? Math.max(0, frame - activeSeq.from) : 0;
    const activeDurFrames = activeSeq ? Math.max(1, activeSeq.durationInFrames) : Math.max(1, durationInFrames);
    const sceneProgress = Math.min(1, activeLocalFrame / activeDurFrames);

    // Allow per-project bespoke React/Remotion component generated by Dito (docs/CustomMotionScene.jsx)
    if (custom_component) {
        const CustomComp = custom_component;
        return (
            <AbsoluteFill style={{ overflow: 'hidden' }}>
                <div style={{ width: 720, height: 1280, transform: `scale(${hdZoom})`, transformOrigin: 'top left', position: 'relative' }}>
                    <CustomComp
                        {...props}
                        cta_text={show_cta ? cta_text : ''}
                        price_tag={show_cta ? price_tag : ''}
                        watermark_text={watermark_text}
                        subtitle_style={subtitle_style}
                        show_scene_label={show_scene_label}
                        show_cta={show_cta}
                        active_chunk={activeChunk}
                        time_sec={timeSec}
                        scene_timings={scene_timings}
                        scene_sequences={sceneSequences}
                        active_scene_index={sceneIdx}
                        scene_local_frame={activeLocalFrame}
                        scene_duration_frames={activeDurFrames}
                        scene_progress={sceneProgress}
                    />
                    <BrandLockupOverlay
                        logoDataUri={brand_logo_data_uri}
                        watermarkText={watermark_text}
                        frame={frame}
                        isLight={Boolean((THEME_BY_STYLE[style_key] || {}).isLight)}
                    />
                    <StudioParticleOverlay
                        styleKey={style_key}
                        frame={frame}
                        accentHex={(THEME_BY_STYLE[style_key] || {}).accent || '#38bdf8'}
                        isLight={Boolean((THEME_BY_STYLE[style_key] || {}).isLight)}
                    />
                </div>
            </AbsoluteFill>
        );
    }

    const is3dMode = content_type === 'animation_3d' || String(style_key).startsWith('3d_');
    const palette = THEME_BY_STYLE[style_key] || (is3dMode ? THEME_BY_STYLE.default3d : THEME_BY_STYLE.default2d);
    const isLight = Boolean(palette.isLight);
    const isBlueprint = style_key === '2d_blueprint';
    const isPelita = style_key === '2d_pelita';
    const isKaset = style_key === '2d_kaset';
    const isArsip = style_key === '2d_arsip' || style_key === '2d_kliping';

    const floatY = Math.sin(frame / 14) * 7;
    const glitchShift = isKaset && frame % 45 < 3 ? (frame % 2 === 0 ? 6 : -6) : 0;

    const ctaParts = [price_tag, cta_text].filter((v) => String(v || '').trim() !== '').join(' • ');
    const clockSec = String(Math.floor(timeSec) % 60).padStart(2, '0');

    return (
        <AbsoluteFill
            style={{
                background: palette.bg,
                fontFamily: resolveStudioFont(style_key),
                color: palette.text,
                overflow: 'hidden',
            }}
        >
            <div style={{ width: 720, height: 1280, transform: `scale(${hdZoom})`, transformOrigin: 'top left', position: 'relative', overflow: 'hidden' }}>
                {/* Blueprint animated scrolling CAD grid */}
                {isBlueprint ? (
                    <div
                        style={{
                            position: 'absolute',
                            inset: -60,
                            backgroundImage:
                                'linear-gradient(rgba(56,189,248,0.16) 1px, transparent 1px), linear-gradient(90deg, rgba(56,189,248,0.16) 1px, transparent 1px)',
                            backgroundSize: '42px 42px',
                            transform: `translate(${-(frame % 42)}px, ${-(frame % 42)}px)`,
                        }}
                    />
                ) : null}

                {/* VHS CRT scanlines & REC HUD for 2d_kaset */}
                {isKaset ? (
                    <>
                        <div
                            style={{
                                position: 'absolute',
                                inset: 0,
                                backgroundImage: 'repeating-linear-gradient(0deg, rgba(255,255,255,0.04) 0px, rgba(255,255,255,0.04) 2px, transparent 2px, transparent 6px)',
                                pointerEvents: 'none',
                                zIndex: 22,
                            }}
                        />
                        <div style={{ position: 'absolute', top: 52, left: 32, display: 'flex', alignItems: 'center', gap: 8, fontFamily: 'ui-monospace, monospace', fontSize: 16, fontWeight: 800, color: '#f43f5e', zIndex: 24 }}>
                            <span style={{ opacity: frame % 20 < 12 ? 1 : 0.2 }}>● REC</span>
                            <span style={{ color: '#e2e8f0' }}>{`00:00:${clockSec}`}</span>
                        </div>
                    </>
                ) : null}

                {/* Ambient moving glow orbs & Brand Lockup */}
                <StoryProgressBar sceneCount={safeScenes.length} sceneIdx={sceneIdx} sceneProgress={sceneProgress} accentHex={palette.accent} />
                <StudioParticleOverlay styleKey={style_key} frame={frame} accentHex={palette.accent} isLight={isLight} />
                <BrandLockupOverlay logoDataUri={brand_logo_data_uri} watermarkText={watermark_text} frame={frame} isLight={isLight} />
                <div
                    style={{
                        position: 'absolute',
                        width: 440,
                        height: 440,
                        borderRadius: 999,
                        background: palette.accent,
                        opacity: isLight ? 0.14 : 0.22,
                        filter: 'blur(70px)',
                        top: -90 + floatY * 1.6,
                        left: -80 + Math.cos(frame / 18) * 35,
                    }}
                />

                {/* Top Safe-zone Badge & Title */}
                <div
                    style={{
                        position: 'absolute',
                        top: 84,
                        left: 32,
                        right: 32,
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        gap: 10,
                        zIndex: 20,
                        transform: `translateX(${glitchShift}px)`,
                    }}
                >
                    {hook_badge ? (
                        <div
                            style={{
                                backgroundColor: '#facc15',
                                color: '#0f172a',
                                padding: '9px 22px',
                                borderRadius: 999,
                                fontWeight: 900,
                                fontSize: 21,
                                letterSpacing: '0.03em',
                                textTransform: 'uppercase',
                                boxShadow: '0 10px 24px rgba(0,0,0,0.22)',
                            }}
                        >
                            {String(hook_badge).slice(0, 42)}
                        </div>
                    ) : null}
                    {product_title ? (
                        <div
                            style={{
                                backgroundColor: isLight ? 'rgba(15,23,42,0.88)' : 'rgba(15,23,42,0.72)',
                                color: '#ffffff',
                                border: '2px solid rgba(255,255,255,0.22)',
                                padding: '8px 20px',
                                borderRadius: 999,
                                fontSize: 19,
                                fontWeight: 700,
                            }}
                        >
                            {String(product_title).slice(0, 44)}
                        </div>
                    ) : null}
                </div>

                {authentic_thumb_data_uri ? (
                    <div
                        style={{
                            position: 'absolute',
                            top: 205,
                            right: 22,
                            width: 118,
                            padding: 6,
                            borderRadius: 18,
                            backgroundColor: 'rgba(255,255,255,0.96)',
                            border: '3px solid #3b82f6',
                            boxShadow: '0 12px 28px rgba(0,0,0,0.28)',
                            display: 'flex',
                            flexDirection: 'column',
                            alignItems: 'center',
                            gap: 4,
                            zIndex: 25,
                        }}
                    >
                        <Img src={authentic_thumb_data_uri} style={{ width: 100, height: 100, objectFit: 'contain', borderRadius: 12 }} />
                        <div style={{ backgroundColor: '#2563eb', color: '#ffffff', fontSize: 11, fontWeight: 900, padding: '2px 8px', borderRadius: 8 }}>PRODUK ASLI</div>
                    </div>
                ) : null}

                {/* Exact per-scene narration <Sequence> timeline */}
                {sceneSequences.map((seq) => (
                    <Sequence
                        key={`scene-seq-${seq.index}`}
                        from={seq.from}
                        durationInFrames={seq.durationInFrames}
                    >
                        <SceneStageContent
                            style_key={style_key}
                            palette={palette}
                            is3dMode={is3dMode}
                            isLight={isLight}
                            isPelita={isPelita}
                            glitchShift={glitchShift}
                            floatY={floatY}
                            safeScenes={safeScenes}
                            sceneIdx={seq.index}
                            framesPerScene={seq.durationInFrames}
                            globalFrame={frame}
                            fps={fps}
                            show_scene_label={show_scene_label}
                            isSpeaking={Boolean(activeChunk)}
                        />
                    </Sequence>
                ))}

                {/* Clean Single Bottom Editorial Subtitle (Zero stacking!) */}
                <EditorialSubtitle
                    chunk={activeChunk}
                    timeSec={timeSec}
                    subtitleStyle={subtitle_style}
                    styleKey={style_key}
                    showCta={show_cta}
                    hasCta={Boolean(ctaParts)}
                />

                {/* Bottom Safe-Zone CTA Pill ONLY when explicitly requested */}
                {show_cta && ctaParts ? (
                    <div
                        style={{
                            position: 'absolute',
                            bottom: 165,
                            left: 32,
                            right: 32,
                            display: 'flex',
                            justifyContent: 'center',
                            zIndex: 25,
                        }}
                    >
                        <div
                            style={{
                                backgroundColor: '#10b981',
                                color: '#ffffff',
                                padding: '11px 24px',
                                borderRadius: 999,
                                fontSize: 19,
                                fontWeight: 800,
                                boxShadow: '0 12px 26px rgba(16,185,129,0.35)',
                            }}
                        >
                            {ctaParts.slice(0, 48)}
                        </div>
                    </div>
                ) : null}
            </div>
        </AbsoluteFill>
    );
};
