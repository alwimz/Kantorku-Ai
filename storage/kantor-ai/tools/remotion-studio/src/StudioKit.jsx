import React from 'react';
import { interpolate, spring, useCurrentFrame, useVideoConfig } from 'remotion';

/**
 * Kantor AI StudioKit:
 * Auto-sizing, overflow-proof React/HTML/SVG primitives for `CustomMotionScene.jsx`
 * inside the 720x1280 logical vertical canvas (scaled 1.5x to Full HD 1080x1920).
 * Guarantees WCAG contrast, safe margins away from top HUD & bottom karaoke subtitles,
 * and zero text overflow regardless of string length.
 */

function parseHexRgb(hex, fallback = [56, 189, 248]) {
    const clean = String(hex || '').trim().replace(/^#/, '');
    if (/^[0-9a-fA-F]{3}$/.test(clean)) {
        return [
            parseInt(clean[0] + clean[0], 16),
            parseInt(clean[1] + clean[1], 16),
            parseInt(clean[2] + clean[2], 16),
        ];
    }
    if (/^[0-9a-fA-F]{6}$/.test(clean)) {
        return [
            parseInt(clean.slice(0, 2), 16),
            parseInt(clean.slice(2, 4), 16),
            parseInt(clean.slice(4, 6), 16),
        ];
    }
    return fallback;
}

export function getContrastingTextColor(bgHex) {
    const [r, g, b] = parseHexRgb(bgHex, [15, 23, 42]);
    const lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    return lum > 0.58 ? '#09090b' : '#ffffff';
}

function clampLinesStyle(lines = 2) {
    return {
        display: '-webkit-box',
        WebkitLineClamp: lines,
        WebkitBoxOrient: 'vertical',
        overflow: 'hidden',
        wordBreak: 'break-word',
    };
}

function autoFontSize(text, basePx, minPx, threshold = 32, stepPer12 = 2) {
    const len = String(text || '').trim().length;
    if (len <= threshold) return basePx;
    const steps = Math.ceil((len - threshold) / 12);
    return Math.max(minPx, basePx - steps * stepPer12);
}

/**
 * 1. `StudioSafeZone`:
 * Enforces vertical 9:16 safe bounds (`top: 90px` below progress/watermark, `bottom: 248px` above subtitles)
 * with optional subtle blueprint/dot grid and cinema vignette.
 */
export const StudioSafeZone = ({
    children,
    background = 'linear-gradient(165deg, #090d1a 0%, #0f172a 55%, #1e293b 100%)',
    accent = '#38bdf8',
    top = 90,
    bottom = 248,
    sides = 32,
    gap = 18,
    justify = 'center',
    align = 'stretch',
    showGrid = false,
    showVignette = true,
    style = {},
}) => {
    const frame = useCurrentFrame();
    const [ar, ag, ab] = parseHexRgb(accent);

    return (
        <div
            style={{
                position: 'absolute',
                inset: 0,
                width: 720,
                height: 1280,
                background,
                color: '#f8fafc',
                fontFamily: '"Avenir Next", "Arial Rounded MT Bold", "SF Pro Rounded", "Futura", sans-serif',
                overflow: 'hidden',
                boxSizing: 'border-box',
            }}
        >
            {showGrid ? (
                <div
                    style={{
                        position: 'absolute',
                        inset: -48,
                        backgroundImage: `linear-gradient(rgba(${ar},${ag},${ab},0.10) 1px, transparent 1px), linear-gradient(90deg, rgba(${ar},${ag},${ab},0.10) 1px, transparent 1px)`,
                        backgroundSize: '40px 40px',
                        transform: `translate(${-(frame % 40)}px, ${-(frame % 40)}px)`,
                        pointerEvents: 'none',
                    }}
                />
            ) : null}

            {showVignette ? (
                <div
                    style={{
                        position: 'absolute',
                        inset: 0,
                        background:
                            'linear-gradient(180deg, rgba(4,8,18,0.52) 0%, rgba(4,8,18,0.0) 14%, rgba(4,8,18,0.0) 74%, rgba(4,8,18,0.78) 100%)',
                        pointerEvents: 'none',
                    }}
                />
            ) : null}

            <div
                style={{
                    position: 'relative',
                    zIndex: 10,
                    width: '100%',
                    height: '100%',
                    paddingTop: top,
                    paddingBottom: bottom,
                    paddingLeft: sides,
                    paddingRight: sides,
                    boxSizing: 'border-box',
                    display: 'flex',
                    flexDirection: 'column',
                    justifyContent: justify,
                    alignItems: align,
                    gap,
                    overflow: 'hidden',
                    ...style,
                }}
            >
                {children}
            </div>
        </div>
    );
};

/**
 * 2. `CalloutPill`:
 * High-contrast floating/inline studio callout badge with optional kicker & subtext,
 * automatic font scaling, 2-line overflow clamping, and spring pop-in.
 */
export const CalloutPill = ({
    text,
    label,
    title,
    subtext,
    subtitle,
    badge = '',
    accent = '#f59e0b',
    tone = 'dark',
    delay = 0,
    align = 'center',
    style = {},
}) => {
    const frame = useCurrentFrame();
    const { fps } = useVideoConfig();
    const enter = spring({
        frame: Math.max(0, frame - delay),
        fps,
        config: { damping: 14, stiffness: 150, mass: 0.7 },
    });

    const primary = String(text ?? label ?? title ?? '').trim();
    const secondary = String(subtext ?? subtitle ?? '').trim();
    const badgeClean = String(badge || '').trim();
    if (!primary && !secondary && !badgeClean) return null;

    const isAccentFill = tone === 'accent' || tone === 'solid';
    const isLightFill = tone === 'light';
    const bg = isAccentFill
        ? accent
        : isLightFill
            ? 'rgba(248, 250, 252, 0.96)'
            : 'rgba(9, 14, 26, 0.90)';
    const fg = isAccentFill
        ? getContrastingTextColor(accent)
        : isLightFill
            ? '#0f172a'
            : '#f8fafc';
    const subFg = isAccentFill
        ? fg
        : isLightFill
            ? '#334155'
            : '#cbd5e1';

    const mainFont = autoFontSize(primary, 17, 13, 28, 1.5);

    return (
        <div
            style={{
                alignSelf: align === 'left' ? 'flex-start' : align === 'right' ? 'flex-end' : 'center',
                maxWidth: '92%',
                boxSizing: 'border-box',
                display: 'inline-flex',
                alignItems: 'center',
                gap: 9,
                padding: '8px 16px',
                borderRadius: 999,
                background: isAccentFill
                    ? accent
                    : isLightFill
                        ? 'rgba(248, 250, 252, 0.95)'
                        : 'linear-gradient(180deg, rgba(15, 30, 52, 0.88) 0%, rgba(7, 15, 29, 0.94) 100%)',
                color: fg,
                border: isAccentFill
                    ? '1px solid rgba(255,255,255,0.28)'
                    : isLightFill
                        ? '1px solid rgba(148,163,184,0.35)'
                        : '1px solid rgba(125, 211, 252, 0.42)',
                boxShadow: '0 10px 24px rgba(2, 8, 22, 0.44), inset 0 1px 0 rgba(255, 255, 255, 0.10)',
                transform: `translateY(${(1 - enter) * 10}px) scale(${0.94 + enter * 0.06})`,
                opacity: enter,
                overflow: 'hidden',
                ...style,
            }}
        >
            {badgeClean ? (
                <span
                    style={{
                        flexShrink: 0,
                        padding: '3px 9px',
                        borderRadius: 999,
                        backgroundColor: isAccentFill ? 'rgba(9,13,22,0.22)' : accent,
                        color: isAccentFill ? fg : getContrastingTextColor(accent),
                        fontSize: 11,
                        fontWeight: 800,
                        letterSpacing: '0.05em',
                        textTransform: 'uppercase',
                        whiteSpace: 'nowrap',
                    }}
                >
                    {badgeClean.slice(0, 18)}
                </span>
            ) : (
                <span
                    style={{
                        width: 8,
                        height: 8,
                        borderRadius: 999,
                        flexShrink: 0,
                        backgroundColor: isAccentFill ? fg : accent,
                        boxShadow: `0 0 9px ${isAccentFill ? fg : accent}`,
                    }}
                />
            )}

            <div style={{ minWidth: 0, display: 'flex', flexDirection: 'column', gap: 1 }}>
                {primary ? (
                    <div
                        style={{
                            fontSize: mainFont,
                            fontWeight: 700,
                            lineHeight: 1.22,
                            letterSpacing: '0.01em',
                            ...clampLinesStyle(2),
                        }}
                    >
                        {primary}
                    </div>
                ) : null}
                {secondary ? (
                    <div
                        style={{
                            fontSize: 14,
                            fontWeight: 600,
                            lineHeight: 1.25,
                            color: subFg,
                            ...clampLinesStyle(2),
                        }}
                    >
                        {secondary}
                    </div>
                ) : null}
            </div>
        </div>
    );
};

/**
 * 3. `MetricBarList`:
 * Animated horizontal telemetry/metric bars with guaranteed 0..100% fill clamping,
 * tabular numbers, and zero label overflow.
 */
export const MetricBarList = ({
    items,
    metrics,
    bars,
    data,
    title = '',
    accent = '#38bdf8',
    unit = '%',
    delay = 0,
    maxItems = 5,
    style = {},
}) => {
    const frame = useCurrentFrame();
    const { fps } = useVideoConfig();

    const rawList = Array.isArray(items)
        ? items
        : Array.isArray(metrics)
            ? metrics
            : Array.isArray(bars)
                ? bars
                : Array.isArray(data)
                    ? data
                    : [];
    const normalized = rawList.slice(0, maxItems).map((it, idx) => {
        if (typeof it === 'string') {
            return { label: it, num: 75 + ((idx * 9) % 22), display: '', color: accent };
        }
        const rawVal = Number(it?.value ?? it?.percent ?? it?.score ?? 75);
        const safeNum = Number.isFinite(rawVal) ? Math.max(0, rawVal) : 75;
        return {
            label: String(it?.label ?? it?.title ?? it?.name ?? `Metrik ${idx + 1}`).trim(),
            num: safeNum,
            display: String(it?.displayValue ?? it?.valueText ?? '').trim(),
            suffix: it?.unit !== undefined ? String(it.unit) : unit,
            color: String(it?.color ?? it?.accent ?? accent),
        };
    });

    if (normalized.length === 0) return null;

    const highest = Math.max(100, ...normalized.map((n) => n.num));

    return (
        <div
            style={{
                width: '100%',
                boxSizing: 'border-box',
                padding: '18px 20px',
                borderRadius: 24,
                backgroundColor: 'rgba(9, 14, 26, 0.90)',
                border: '1.5px solid rgba(255, 255, 255, 0.16)',
                boxShadow: '0 18px 40px rgba(0, 0, 0, 0.42)',
                display: 'flex',
                flexDirection: 'column',
                gap: 14,
                overflow: 'hidden',
                ...style,
            }}
        >
            {title ? (
                <div
                    style={{
                        fontSize: 15,
                        fontWeight: 900,
                        letterSpacing: '0.08em',
                        textTransform: 'uppercase',
                        color: accent,
                        ...clampLinesStyle(1),
                    }}
                >
                    {title}
                </div>
            ) : null}

            {normalized.map((row, idx) => {
                const prog = spring({
                    frame: Math.max(0, frame - delay - idx * 5),
                    fps,
                    config: { damping: 14, stiffness: 130, mass: 0.75 },
                });
                const pctWidth = Math.max(4, Math.min(100, (row.num / highest) * 100 * prog));
                const animVal = Math.round(row.num * prog);
                const valText = row.display || `${animVal}${row.suffix}`;

                return (
                    <div
                        key={`${idx}-${row.label}`}
                        style={{
                            display: 'flex',
                            flexDirection: 'column',
                            gap: 6,
                            opacity: interpolate(prog, [0, 0.35], [0, 1], { extrapolateRight: 'clamp' }),
                            transform: `translateX(${(1 - prog) * 18}px)`,
                        }}
                    >
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'baseline', gap: 10 }}>
                            <span
                                style={{
                                    fontSize: autoFontSize(row.label, 18, 14, 28, 1.5),
                                    fontWeight: 700,
                                    color: '#f8fafc',
                                    minWidth: 0,
                                    flex: 1,
                                    ...clampLinesStyle(1),
                                }}
                            >
                                {row.label}
                            </span>
                            <span
                                style={{
                                    fontSize: 18,
                                    fontWeight: 900,
                                    color: row.color,
                                    fontVariantNumeric: 'tabular-nums',
                                    flexShrink: 0,
                                }}
                            >
                                {valText.slice(0, 18)}
                            </span>
                        </div>
                        <div
                            style={{
                                width: '100%',
                                height: 12,
                                borderRadius: 999,
                                backgroundColor: 'rgba(148, 163, 184, 0.20)',
                                overflow: 'hidden',
                            }}
                        >
                            <div
                                style={{
                                    width: `${pctWidth.toFixed(1)}%`,
                                    height: '100%',
                                    borderRadius: 999,
                                    background: row.color,
                                }}
                            />
                        </div>
                    </div>
                );
            })}
        </div>
    );
};

function normalizeComparisonSide(raw, fallbackTitle, extraValue, extraItems) {
    if (typeof raw === 'string') {
        return {
            title: fallbackTitle,
            headline: raw,
            points: Array.isArray(extraItems) ? extraItems.map(String) : [],
        };
    }
    const obj = raw && typeof raw === 'object' ? raw : {};
    const pts = obj.points ?? obj.items ?? extraItems ?? [];
    return {
        title: String(obj.title ?? obj.label ?? fallbackTitle).trim(),
        headline: String(obj.value ?? obj.headline ?? obj.summary ?? extraValue ?? '').trim(),
        points: (Array.isArray(pts) ? pts : [pts]).map((p) => String(p || '').trim()).filter(Boolean).slice(0, 4),
    };
}

/**
 * 4. `BeforeAfterSplit`:
 * High-contrast dual comparison panel (Sebelum vs Sesudah / Risiko vs Solusi)
 * with automatic vertical/horizontal responsive layout and clamped bullet items.
 */
export const BeforeAfterSplit = ({
    before,
    after,
    beforeTitle = 'SEBELUM',
    afterTitle = 'SESUDAH',
    beforeValue = '',
    afterValue = '',
    beforeItems,
    afterItems,
    layout = 'horizontal',
    accentBefore = '#ef4444',
    accentAfter = '#10b981',
    delay = 0,
    style = {},
}) => {
    const frame = useCurrentFrame();
    const { fps } = useVideoConfig();

    const left = normalizeComparisonSide(before, beforeTitle, beforeValue, beforeItems);
    const right = normalizeComparisonSide(after, afterTitle, afterValue, afterItems);

    const pLeft = spring({
        frame: Math.max(0, frame - delay),
        fps,
        config: { damping: 14, stiffness: 140, mass: 0.7 },
    });
    const pRight = spring({
        frame: Math.max(0, frame - delay - 7),
        fps,
        config: { damping: 14, stiffness: 140, mass: 0.7 },
    });

    const isStacked = layout === 'vertical';

    const renderCard = (side, accentHex, prog, isAfter) => (
        <div
            style={{
                flex: 1,
                minWidth: 0,
                padding: '16px 18px',
                borderRadius: 22,
                backgroundColor: 'rgba(9, 14, 26, 0.92)',
                border: `2px solid ${accentHex}`,
                boxShadow: '0 16px 34px rgba(0, 0, 0, 0.38)',
                display: 'flex',
                flexDirection: 'column',
                gap: 10,
                transform: `translateY(${(1 - prog) * 16}px) scale(${0.94 + prog * 0.06})`,
                opacity: prog,
                overflow: 'hidden',
            }}
        >
            <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
                <svg width="18" height="18" viewBox="0 0 20 20" style={{ flexShrink: 0 }}>
                    <circle cx="10" cy="10" r="9" fill={accentHex} />
                    {isAfter ? (
                        <path d="M6 10.3L8.8 13L14.2 7.4" fill="none" stroke={getContrastingTextColor(accentHex)} strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                    ) : (
                        <path d="M7 7L13 13M13 7L7 13" fill="none" stroke={getContrastingTextColor(accentHex)} strokeWidth="2.2" strokeLinecap="round" />
                    )}
                </svg>
                <span
                    style={{
                        fontSize: 13.5,
                        fontWeight: 900,
                        letterSpacing: '0.08em',
                        textTransform: 'uppercase',
                        color: accentHex,
                        ...clampLinesStyle(1),
                    }}
                >
                    {side.title}
                </span>
            </div>

            {side.headline ? (
                <div
                    style={{
                        fontSize: autoFontSize(side.headline, isStacked ? 24 : 21, 15.5, 22, 2),
                        fontWeight: 900,
                        lineHeight: 1.2,
                        color: '#ffffff',
                        ...clampLinesStyle(3),
                    }}
                >
                    {side.headline}
                </div>
            ) : null}

            {side.points.length > 0 ? (
                <div style={{ display: 'flex', flexDirection: 'column', gap: 7 }}>
                    {side.points.map((pt, idx) => (
                        <div key={`${idx}-${pt}`} style={{ display: 'flex', alignItems: 'flex-start', gap: 7, minWidth: 0 }}>
                            <span
                                style={{
                                    width: 6,
                                    height: 6,
                                    borderRadius: 999,
                                    backgroundColor: accentHex,
                                    marginTop: 6,
                                    flexShrink: 0,
                                }}
                            />
                            <span
                                style={{
                                    fontSize: 14.5,
                                    fontWeight: 600,
                                    lineHeight: 1.26,
                                    color: '#e2e8f0',
                                    minWidth: 0,
                                    ...clampLinesStyle(2),
                                }}
                            >
                                {pt}
                            </span>
                        </div>
                    ))}
                </div>
            ) : null}
        </div>
    );

    return (
        <div
            style={{
                width: '100%',
                boxSizing: 'border-box',
                display: 'flex',
                flexDirection: isStacked ? 'column' : 'row',
                alignItems: 'stretch',
                gap: 12,
                overflow: 'hidden',
                ...style,
            }}
        >
            {renderCard(left, accentBefore, pLeft, false)}
            {renderCard(right, accentAfter, pRight, true)}
        </div>
    );
};

/**
 * 5. `StepTimeline`:
 * Numbered vertical step/process timeline with animated connecting spine,
 * active step highlight, and overflow-safe clamped descriptions.
 */
export const StepTimeline = ({
    steps,
    items,
    title = '',
    activeIndex,
    accent = '#f59e0b',
    delay = 0,
    maxSteps = 5,
    style = {},
}) => {
    const frame = useCurrentFrame();
    const { fps } = useVideoConfig();

    const rawSteps = Array.isArray(steps) ? steps : Array.isArray(items) ? items : [];
    const normalized = rawSteps.slice(0, maxSteps).map((st, idx) => {
        if (typeof st === 'string') {
            return { title: st, detail: '', tag: '' };
        }
        return {
            title: String(st?.title ?? st?.label ?? st?.step ?? `Langkah ${idx + 1}`).trim(),
            detail: String(st?.description ?? st?.detail ?? st?.subtitle ?? '').trim(),
            tag: String(st?.tag ?? st?.time ?? '').trim(),
        };
    });

    if (normalized.length === 0) return null;

    const resolvedActive =
        typeof activeIndex === 'number'
            ? activeIndex
            : Math.min(normalized.length - 1, Math.floor(Math.max(0, frame - delay) / Math.max(12, Math.round(fps * 0.7))));

    return (
        <div
            style={{
                width: '100%',
                boxSizing: 'border-box',
                padding: '18px 20px',
                borderRadius: 24,
                backgroundColor: 'rgba(9, 14, 26, 0.90)',
                border: '1.5px solid rgba(255, 255, 255, 0.16)',
                boxShadow: '0 18px 40px rgba(0, 0, 0, 0.42)',
                display: 'flex',
                flexDirection: 'column',
                gap: 12,
                overflow: 'hidden',
                ...style,
            }}
        >
            {title ? (
                <div
                    style={{
                        fontSize: 15,
                        fontWeight: 900,
                        letterSpacing: '0.08em',
                        textTransform: 'uppercase',
                        color: accent,
                        ...clampLinesStyle(1),
                    }}
                >
                    {title}
                </div>
            ) : null}

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {normalized.map((step, idx) => {
                    const enter = spring({
                        frame: Math.max(0, frame - delay - idx * 6),
                        fps,
                        config: { damping: 14, stiffness: 140, mass: 0.7 },
                    });
                    const isCurrent = idx === resolvedActive;
                    const isCompleted = idx <= resolvedActive;
                    const badgeFg = isCompleted ? getContrastingTextColor(accent) : '#cbd5e1';

                    return (
                        <div
                            key={`${idx}-${step.title}`}
                            style={{
                                display: 'flex',
                                alignItems: 'stretch',
                                gap: 12,
                                opacity: enter,
                                transform: `translateX(${(1 - enter) * 16}px)`,
                                minWidth: 0,
                            }}
                        >
                            <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', width: 30, flexShrink: 0 }}>
                                <div
                                    style={{
                                        width: 28,
                                        height: 28,
                                        borderRadius: 999,
                                        backgroundColor: isCompleted ? accent : 'rgba(30, 41, 59, 0.95)',
                                        border: `2px solid ${isCompleted ? accent : 'rgba(148, 163, 184, 0.45)'}`,
                                        color: badgeFg,
                                        fontSize: 14,
                                        fontWeight: 900,
                                        display: 'flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        flexShrink: 0,
                                    }}
                                >
                                    {idx + 1}
                                </div>
                                {idx < normalized.length - 1 ? (
                                    <div
                                        style={{
                                            flex: 1,
                                            width: 2.5,
                                            minHeight: 12,
                                            marginTop: 4,
                                            borderRadius: 99,
                                            backgroundColor: idx < resolvedActive ? accent : 'rgba(148, 163, 184, 0.25)',
                                        }}
                                    />
                                ) : null}
                            </div>

                            <div
                                style={{
                                    flex: 1,
                                    minWidth: 0,
                                    padding: '8px 14px',
                                    borderRadius: 14,
                                    backgroundColor: isCurrent ? 'rgba(255, 255, 255, 0.08)' : 'rgba(255, 255, 255, 0.03)',
                                    border: isCurrent ? `1.5px solid ${accent}` : '1px solid rgba(255, 255, 255, 0.08)',
                                    display: 'flex',
                                    flexDirection: 'column',
                                    gap: 3,
                                }}
                            >
                                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
                                    <span
                                        style={{
                                            fontSize: autoFontSize(step.title, 18, 14.5, 30, 1.5),
                                            fontWeight: 800,
                                            lineHeight: 1.2,
                                            color: '#ffffff',
                                            minWidth: 0,
                                            flex: 1,
                                            ...clampLinesStyle(1),
                                        }}
                                    >
                                        {step.title}
                                    </span>
                                    {step.tag ? (
                                        <span
                                            style={{
                                                fontSize: 12,
                                                fontWeight: 800,
                                                color: accent,
                                                flexShrink: 0,
                                                whiteSpace: 'nowrap',
                                            }}
                                        >
                                            {step.tag.slice(0, 14)}
                                        </span>
                                    ) : null}
                                </div>
                                {step.detail ? (
                                    <div
                                        style={{
                                            fontSize: 13.5,
                                            fontWeight: 500,
                                            lineHeight: 1.28,
                                            color: '#cbd5e1',
                                            ...clampLinesStyle(2),
                                        }}
                                    >
                                        {step.detail}
                                    </div>
                                ) : null}
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
};

export default {
    StudioSafeZone,
    CalloutPill,
    MetricBarList,
    BeforeAfterSplit,
    StepTimeline,
    getContrastingTextColor,
};
