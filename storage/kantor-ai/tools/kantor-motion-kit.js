/**
 * KantorMotion & Kantor2D — Deterministic 2D/3D Studio Choreography, Virtual Camera2D & Micro-SFX Kit.
 * Bundled into `gsap.bundle.js` for 100% offline injection into `Scene2D.html` & `Scene3D.html`.
 */
(function () {
    if (typeof window === 'undefined' || !window.gsap) return;
    const gsap = window.gsap;
    const SVG_NS = 'http://www.w3.org/2000/svg';

    const optionalPlugins = [
        window.CustomEase,
        window.CustomWiggle,
        window.CustomBounce,
        window.DrawSVGPlugin,
        window.MorphSVGPlugin,
        window.MotionPathPlugin,
        window.Physics2DPlugin,
    ].filter(Boolean);

    if (optionalPlugins.length > 0) {
        gsap.registerPlugin(...optionalPlugins);
    }

    gsap.ticker.lagSmoothing(0);
    if (window.__HEADLESS_CAPTURE__) {
        // Freeze wall-clock RAF ticker so 4-tab parallel frame capture is 100% deterministic via scrub(tl, localT)
        gsap.ticker.sleep();
    }

    if (window.CustomEase) {
        window.CustomEase.create('kantorSnap', 'M0,0 C0.14,0.88 0.28,1.06 1,1');
        window.CustomEase.create('kantorSmooth', 'M0,0 C0.25,0.1 0.18,1 1,1');
    }
    if (window.CustomWiggle) {
        window.CustomWiggle.create('kantorPainPulse', { wiggles: 6, type: 'easeOut' });
    }

    window.__KANTOR_SFX_EVENTS__ = Array.isArray(window.__KANTOR_SFX_EVENTS__) ? window.__KANTOR_SFX_EVENTS__ : [];
    let autoTimelineCounter = 0;
    let cameraFilterCounter = 0;

    function recordSfxEvent(tlOrIdx, localT, sfxName, gain = 0.14) {
        if (!sfxName || sfxName === false || sfxName === 'none') return;
        const tNum = Number(localT);
        if (!Number.isFinite(tNum) || tNum < 0) return;
        let sceneIndex = 0;
        let isGlobal = false;
        if (typeof tlOrIdx === 'number') {
            sceneIndex = tlOrIdx;
        } else if (tlOrIdx && typeof tlOrIdx === 'object') {
            isGlobal = Boolean(tlOrIdx.__kmGlobal);
            sceneIndex = Number.isInteger(tlOrIdx.__kmSceneIndex) ? tlOrIdx.__kmSceneIndex : 0;
        }
        const safeT = Number(tNum.toFixed(3));
        const minGap = isGlobal ? 1.5 : 1.1;
        const tooClose = window.__KANTOR_SFX_EVENTS__.some(
            (ev) => ev.sceneIndex === sceneIndex && Boolean(ev.isGlobal) === isGlobal && Math.abs(ev.localT - safeT) < minGap
        );
        if (tooClose) return;
        const clampedGain = Math.max(0.05, Math.min(0.18, Number(gain || 0.14)));
        window.__KANTOR_SFX_EVENTS__.push({
            sceneIndex,
            isGlobal,
            localT: safeT,
            sfx: String(sfxName),
            gain: Number(clampedGain.toFixed(3)),
        });
    }

    function captureRest3D(obj) {
        if (!obj || !obj.isObject3D) return null;
        obj.userData = obj.userData || {};
        if (!obj.userData.__kmRest) {
            obj.userData.__kmRest = {
                px: obj.position.x,
                py: obj.position.y,
                pz: obj.position.z,
                sx: obj.scale.x,
                sy: obj.scale.y,
                sz: obj.scale.z,
                rx: obj.rotation.x,
                ry: obj.rotation.y,
                rz: obj.rotation.z,
            };
        }
        return obj.userData.__kmRest;
    }

    const KantorMotion = {
        gsap,

        timeline(opts) {
            const o = Object.assign({}, opts || {});
            const sceneIndex = Number.isInteger(o.sceneIndex) ? o.sceneIndex : autoTimelineCounter++;
            const isGlobal = Boolean(o.global);
            const explicitDefaults = (o.defaults && typeof o.defaults === 'object') ? o.defaults : {};
            // CRITICAL: Never leak timeline-level options (especially `paused: true`!) into child tween `defaults`,
            // otherwise every child tween becomes permanently paused and `scrub(tl, localT)` freezes at t=0!
            const childDefaults = Object.assign({ ease: 'power2.out', duration: 0.6 }, explicitDefaults);
            for (const k of ['ease', 'duration', 'overwrite']) {
                if (o[k] !== undefined && explicitDefaults[k] === undefined) {
                    childDefaults[k] = o[k];
                }
            }
            const tl = gsap.timeline({
                paused: true,
                smoothChildTiming: false,
                defaults: childDefaults,
            });
            tl.__kmSceneIndex = sceneIndex;
            tl.__kmGlobal = isGlobal;
            return tl;
        },

        sfx(tlOrSceneIdx, localT, sfxName, gain = 0.25) {
            recordSfxEvent(tlOrSceneIdx, localT, sfxName, gain);
            return tlOrSceneIdx;
        },

        scrub(tl, localT) {
            if (!tl || typeof tl.totalTime !== 'function') return;
            const total = typeof tl.totalDuration === 'function' ? tl.totalDuration() : 0;
            if (total <= 0) return;
            const clamped = Math.max(0, Math.min(Number(localT) || 0, total));
            if (Math.abs(tl.totalTime() - clamped) < 1e-7) {
                tl.totalTime(clamped > 0 ? Math.max(0, clamped - 0.0001) : Math.min(total, 0.0001), true);
            }
            tl.totalTime(clamped, false);
        },

        ease(easeName, p) {
            const clamped = Math.max(0, Math.min(1, Number(p) || 0));
            const fn = gsap.parseEase(easeName || 'power2.out');
            return fn ? fn(clamped) : clamped;
        },

        createCamera2D(worldTarget, opts = {}) {
            const worldEl = typeof worldTarget === 'string' ? document.querySelector(worldTarget) : worldTarget;
            const vw = opts.viewportWidth || 1080;
            const vh = opts.viewportHeight || 1920;
            const cx = vw * 0.5;
            const cy = vh * 0.5;

            let blurNode = null;
            let filterId = '';
            const ownerSvg = worldEl && worldEl.ownerSVGElement ? worldEl.ownerSVGElement : null;
            if (ownerSvg && typeof document !== 'undefined') {
                filterId = `km-whip-blur-${++cameraFilterCounter}`;
                let defs = ownerSvg.querySelector('defs');
                if (!defs) {
                    defs = document.createElementNS(SVG_NS, 'defs');
                    ownerSvg.insertBefore(defs, ownerSvg.firstChild);
                }
                const flt = document.createElementNS(SVG_NS, 'filter');
                flt.setAttribute('id', filterId);
                flt.setAttribute('x', '-35%');
                flt.setAttribute('y', '-35%');
                flt.setAttribute('width', '170%');
                flt.setAttribute('height', '170%');
                blurNode = document.createElementNS(SVG_NS, 'feGaussianBlur');
                blurNode.setAttribute('in', 'SourceGraphic');
                blurNode.setAttribute('stdDeviation', '0,0');
                flt.appendChild(blurNode);
                defs.appendChild(flt);
            }

            const state = {
                x: opts.x !== undefined ? opts.x : cx,
                y: opts.y !== undefined ? opts.y : cy,
                zoom: opts.zoom !== undefined ? opts.zoom : 1.0,
                rot: opts.rot || 0,
                punchScale: 1.0,
                driftX: 0,
                driftY: 0,
                driftZoom: 0,
                driftRot: 0,
                shakePhase: 0,
                shakeAmp: 0,
                blurX: 0,
                blurY: 0,
            };

            const apply = () => {
                if (!worldEl) return;
                const sx = state.shakeAmp > 0.05 ? Math.sin(state.shakePhase * 31.4) * state.shakeAmp : 0;
                const sy = state.shakeAmp > 0.05 ? Math.cos(state.shakePhase * 27.1) * state.shakeAmp * 0.78 : 0;
                const sr = state.shakeAmp > 0.05 ? Math.sin(state.shakePhase * 23.7) * (state.shakeAmp * 0.045) : 0;
                const z = Math.max(0.08, (state.zoom + state.driftZoom) * state.punchScale);
                const tx = (cx + sx).toFixed(2);
                const ty = (cy + sy).toFixed(2);
                const rot = (state.rot + state.driftRot + sr).toFixed(3);
                const wx = (-(state.x + state.driftX)).toFixed(2);
                const wy = (-(state.y + state.driftY)).toFixed(2);

                if (ownerSvg) {
                    worldEl.setAttribute(
                        'transform',
                        `translate(${tx} ${ty}) scale(${z.toFixed(4)}) rotate(${rot}) translate(${wx} ${wy})`
                    );
                    if (blurNode) {
                        const bx = Math.max(0, state.blurX);
                        const by = Math.max(0, state.blurY);
                        if (bx > 0.35 || by > 0.35) {
                            blurNode.setAttribute('stdDeviation', `${bx.toFixed(1)},${by.toFixed(1)}`);
                            worldEl.setAttribute('filter', `url(#${filterId})`);
                        } else if (worldEl.hasAttribute('filter')) {
                            worldEl.removeAttribute('filter');
                        }
                    }
                } else if (worldEl.style) {
                    worldEl.style.transformOrigin = '0 0';
                    worldEl.style.transform = `translate3d(${tx}px, ${ty}px, 0) scale(${z.toFixed(4)}) rotate(${rot}deg) translate3d(${wx}px, ${wy}px, 0)`;
                }
            };
            apply();

            return {
                state,
                apply,

                set(arg1, arg2, zoom = 1.0, rot = 0) {
                    if (arg1 && typeof arg1.to === 'function' && arg2 && typeof arg2 === 'object') {
                        const tl = arg1;
                        const o = arg2;
                        const at = typeof zoom === 'number' ? zoom : 0;
                        if (at <= 0) {
                            if (o.x !== undefined) state.x = Number(o.x);
                            if (o.y !== undefined) state.y = Number(o.y);
                            if (o.zoom !== undefined) state.zoom = Number(o.zoom);
                            if (o.rot !== undefined) state.rot = Number(o.rot);
                            apply();
                        }
                        tl.set(
                            state,
                            Object.assign(
                                {},
                                o.x !== undefined ? { x: Number(o.x) } : {},
                                o.y !== undefined ? { y: Number(o.y) } : {},
                                o.zoom !== undefined ? { zoom: Number(o.zoom) } : {},
                                o.rot !== undefined ? { rot: Number(o.rot) } : {},
                                { onComplete: apply }
                            ),
                            at
                        );
                        return this;
                    }
                    if (arg1 && typeof arg1 === 'object') {
                        if (arg1.x !== undefined) state.x = Number(arg1.x);
                        if (arg1.y !== undefined) state.y = Number(arg1.y);
                        if (arg1.zoom !== undefined) state.zoom = Number(arg1.zoom);
                        if (arg1.rot !== undefined) state.rot = Number(arg1.rot);
                        apply();
                        return this;
                    }
                    state.x = Number(arg1 || 0);
                    state.y = Number(arg2 || 0);
                    state.zoom = Number(zoom || 1.0);
                    state.rot = Number(rot || 0);
                    apply();
                    return this;
                },

                panTo(tl, xOrOpts, y, zoom = null, at = 0, moveOpts = {}) {
                    if (!tl) return this;
                    let tx = xOrOpts;
                    let ty = y;
                    let tz = zoom;
                    let tAt = at;
                    let optsObj = moveOpts || {};
                    if (typeof xOrOpts === 'number' && y && typeof y === 'object') {
                        // Support (tl, at, { x, y, zoom, duration, ease, rot, sfx }) order seamlessly
                        optsObj = y;
                        tAt = xOrOpts;
                        tx = optsObj.x ?? state.x;
                        ty = optsObj.y ?? state.y;
                        tz = optsObj.zoom !== undefined ? optsObj.zoom : null;
                    } else if (xOrOpts && typeof xOrOpts === 'object') {
                        optsObj = xOrOpts;
                        tx = optsObj.x ?? state.x;
                        ty = optsObj.y ?? state.y;
                        tz = optsObj.zoom !== undefined ? optsObj.zoom : null;
                        tAt = typeof y === 'number' ? y : (optsObj.at ?? 0);
                    }
                    const dur = optsObj.duration ?? 0.95;
                    const numX = Number(tx);
                    const numY = Number(ty);
                    const targetX = Number.isFinite(numX) ? numX : state.x;
                    const targetY = Number.isFinite(numY) ? numY : state.y;
                    const hasZoom = tz !== null && tz !== undefined && Number.isFinite(Number(tz));
                    const targetZ = hasZoom ? Math.max(0.08, Number(tz)) : state.zoom;
                    const hasRot = optsObj.rot !== undefined && Number.isFinite(Number(optsObj.rot));
                    const targetRot = hasRot ? Number(optsObj.rot) : state.rot;

                    // Hyperbolic Van Wijk & Nuij zoom-pan coupling: keeps zoomed target dead-center without edge swing!
                    const proxy = { u: 0 };
                    let startX = state.x;
                    let startY = state.y;
                    let startZ = state.zoom;
                    let startRot = state.rot;
                    let captured = false;

                    tl.to(proxy, {
                        u: 1,
                        duration: dur,
                        ease: optsObj.ease || 'power3.inOut',
                        onStart() {
                            startX = state.x;
                            startY = state.y;
                            startZ = Math.max(0.08, state.zoom);
                            startRot = state.rot;
                            captured = true;
                        },
                        onUpdate() {
                            if (!captured) {
                                startX = state.x;
                                startY = state.y;
                                startZ = Math.max(0.08, state.zoom);
                                startRot = state.rot;
                                captured = true;
                            }
                            const p = Math.max(0, Math.min(1, proxy.u));
                            const ratio = targetZ / startZ;
                            if (Math.abs(ratio - 1) > 0.08) {
                                const zCur = startZ * Math.pow(ratio, p);
                                const inv0 = 1 / startZ;
                                const inv1 = 1 / targetZ;
                                const alpha = Math.abs(inv1 - inv0) > 1e-6 ? (inv0 - 1 / zCur) / (inv0 - inv1) : p;
                                state.x = startX + (targetX - startX) * alpha;
                                state.y = startY + (targetY - startY) * alpha;
                                state.zoom = zCur;
                            } else {
                                state.x = startX + (targetX - startX) * p;
                                state.y = startY + (targetY - startY) * p;
                                state.zoom = startZ + (targetZ - startZ) * p;
                            }
                            if (hasRot) state.rot = startRot + (targetRot - startRot) * p;
                            apply();
                        },
                    }, tAt);
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.20);
                    }
                    return this;
                },

                zoomTo(tl, zoomOrOpts, at = 0, zoomOpts = {}) {
                    if (!tl) return this;
                    let tz = zoomOrOpts;
                    let tAt = at;
                    let optsObj = zoomOpts || {};
                    if (typeof zoomOrOpts === 'number' && at && typeof at === 'object') {
                        // Support (tl, at, { zoom, duration, ease, sfx }) order seamlessly
                        optsObj = at;
                        tAt = zoomOrOpts;
                        tz = optsObj.zoom ?? 1.0;
                    } else if (zoomOrOpts && typeof zoomOrOpts === 'object') {
                        optsObj = zoomOrOpts;
                        tz = optsObj.zoom ?? 1.0;
                        tAt = typeof at === 'number' ? at : (optsObj.at ?? 0);
                    }
                    const numZ = Number(tz);
                    tl.to(
                        state,
                        {
                            zoom: Number.isFinite(numZ) ? numZ : state.zoom,
                            duration: optsObj.duration ?? 0.8,
                            ease: optsObj.ease || 'power2.inOut',
                            onUpdate: apply,
                        },
                        tAt
                    );
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.20);
                    }
                    return this;
                },

                follow(tl, waypoints = [], followOpts = {}) {
                    if (!tl || !Array.isArray(waypoints) || waypoints.length === 0) return this;
                    const first = waypoints[0];
                    if (Number(first.at || 0) === 0) {
                        if (first.x !== undefined) state.x = Number(first.x);
                        if (first.y !== undefined) state.y = Number(first.y);
                        if (first.zoom !== undefined) state.zoom = Number(first.zoom);
                        apply();
                    }
                    for (let i = 1; i < waypoints.length; i += 1) {
                        const prev = waypoints[i - 1];
                        const wp = waypoints[i];
                        const sAt = Number(prev.at || 0);
                        const eAt = Number(wp.at ?? (sAt + 1.5));
                        const segDur = Math.max(0.05, eAt - sAt);
                        const vars = {
                            duration: segDur,
                            ease: wp.ease || followOpts.ease || 'sine.inOut',
                            onUpdate: apply,
                        };
                        if (wp.x !== undefined) vars.x = Number(wp.x);
                        if (wp.y !== undefined) vars.y = Number(wp.y);
                        if (wp.zoom !== undefined) vars.zoom = Number(wp.zoom);
                        if (wp.rot !== undefined) vars.rot = Number(wp.rot);
                        tl.to(state, vars, sAt);
                        if (wp.sfx) {
                            recordSfxEvent(tl, sAt, wp.sfx, wp.gain || 0.22);
                        }
                    }
                    return this;
                },

                whipPan(tl, toXOrOpts, toY, toZoom = null, at = 0, whipOpts = {}) {
                    if (!tl) return this;
                    let tx = toXOrOpts;
                    let ty = toY;
                    let tz = toZoom;
                    let tAt = at;
                    let optsObj = whipOpts || {};
                    if (toXOrOpts && typeof toXOrOpts === 'object') {
                        optsObj = toXOrOpts;
                        tx = optsObj.x ?? state.x;
                        ty = optsObj.y ?? state.y;
                        tz = optsObj.zoom !== undefined ? optsObj.zoom : null;
                        tAt = typeof toY === 'number' ? toY : (optsObj.at ?? 0);
                    }
                    const dur = optsObj.duration ?? 0.28;
                    const peakBlur = optsObj.blur ?? 24;
                    const dx = Math.abs(Number(tx) - state.x);
                    const dy = Math.abs(Number(ty) - state.y);
                    const horiz = optsObj.axis ? optsObj.axis === 'x' : (dx >= dy);
                    const vars = {
                        x: Number(tx),
                        y: Number(ty),
                        duration: dur,
                        ease: optsObj.ease || 'expo.inOut',
                        onUpdate: apply,
                    };
                    if (tz !== null && tz !== undefined) vars.zoom = Number(tz);
                    tl.to(state, vars, tAt);
                    tl.fromTo(
                        state,
                        { blurX: 0, blurY: 0 },
                        {
                            blurX: horiz ? peakBlur : Math.max(4, peakBlur * 0.35),
                            blurY: horiz ? Math.max(4, peakBlur * 0.35) : peakBlur,
                            duration: dur * 0.48,
                            ease: 'power2.in',
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    tl.to(
                        state,
                        {
                            blurX: 0,
                            blurY: 0,
                            duration: dur * 0.52,
                            ease: 'power2.out',
                            onUpdate: apply,
                        },
                        tAt + dur * 0.48
                    );
                    const sfxName = optsObj.sfx !== undefined ? optsObj.sfx : 'whip_whoosh';
                    recordSfxEvent(tl, tAt, sfxName, optsObj.gain || 0.24);
                    return this;
                },

                shake(tl, atOrOpts = 0, shakeOpts = {}) {
                    if (!tl) return this;
                    let tAt = atOrOpts;
                    let optsObj = shakeOpts || {};
                    if (atOrOpts && typeof atOrOpts === 'object') {
                        optsObj = atOrOpts;
                        tAt = typeof shakeOpts === 'number' ? shakeOpts : (optsObj.at ?? 0);
                    }
                    const dur = optsObj.duration ?? 0.48;
                    const amp = optsObj.intensity ?? 18;
                    tl.fromTo(
                        state,
                        { shakeAmp: amp, shakePhase: 0 },
                        {
                            shakeAmp: 0,
                            shakePhase: dur * 4.0,
                            duration: dur,
                            ease: 'power2.out',
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    const sfxName = optsObj.sfx !== undefined ? optsObj.sfx : 'earth_rumble';
                    recordSfxEvent(tl, tAt, sfxName, optsObj.gain || 0.25);
                    return this;
                },

                punchZoom(tl, atOrOpts = 0, punchOpts = {}) {
                    if (!tl) return this;
                    let tAt = atOrOpts;
                    let optsObj = punchOpts || {};
                    if (atOrOpts && typeof atOrOpts === 'object') {
                        optsObj = atOrOpts;
                        tAt = typeof punchOpts === 'number' ? punchOpts : (optsObj.at ?? 0);
                    }
                    const amount = Number(optsObj.amount ?? 0.085);
                    const dur = Number(optsObj.duration ?? 0.34);
                    const peak = 1.0 + amount;
                    tl.fromTo(
                        state,
                        { punchScale: 1.0 },
                        {
                            punchScale: peak,
                            duration: dur * 0.32,
                            ease: 'power2.out',
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    tl.to(
                        state,
                        {
                            punchScale: 1.0,
                            duration: dur * 0.68,
                            ease: 'back.out(1.6)',
                            onUpdate: apply,
                        },
                        tAt + dur * 0.32
                    );
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.24);
                    }
                    return this;
                },

                drift(tl, atOrOpts = 0, durOrOpts = 3.5, driftOpts = {}) {
                    if (!tl) return this;
                    let tAt = atOrOpts;
                    let dur = durOrOpts;
                    let optsObj = driftOpts || {};
                    if (atOrOpts && typeof atOrOpts === 'object') {
                        optsObj = atOrOpts;
                        tAt = Number(optsObj.at ?? 0);
                        dur = Number(optsObj.duration ?? 3.5);
                    } else if (durOrOpts && typeof durOrOpts === 'object') {
                        optsObj = durOrOpts;
                        dur = Number(optsObj.duration ?? 3.5);
                    }
                    const dx = Number(optsObj.dx ?? 12);
                    const dy = Number(optsObj.dy ?? -10);
                    const dZoom = Number(optsObj.dZoom ?? 0.045);
                    const dRot = Number(optsObj.dRot ?? 0.35);
                    const ease = optsObj.ease || 'sine.inOut';
                    tl.fromTo(
                        state,
                        { driftX: 0, driftY: 0, driftZoom: 0, driftRot: 0 },
                        {
                            driftX: dx,
                            driftY: dy,
                            driftZoom: dZoom,
                            driftRot: dRot,
                            duration: Math.max(0.2, Number(dur) || 3.5),
                            ease,
                            immediateRender: false,
                            onUpdate: apply,
                        },
                        tAt
                    );
                    return this;
                },

                dollyZoom(tl, targetOpts = {}, at = 0) {
                    if (!tl) return this;
                    let optsObj = targetOpts;
                    let tAt = at;
                    if (typeof targetOpts === 'number' && at && typeof at === 'object') {
                        // Support (tl, at, { x, y, zoom, duration, ease, blur, sfx }) order seamlessly
                        optsObj = at;
                        tAt = targetOpts;
                    }
                    if (!optsObj || typeof optsObj !== 'object') return this;
                    tAt = typeof tAt === 'number' ? tAt : (optsObj.at ?? 0);
                    const dur = Number(optsObj.duration ?? 1.4);
                    const vars = {
                        duration: dur,
                        ease: optsObj.ease || 'power2.inOut',
                        onUpdate: apply,
                    };
                    if (optsObj.x !== undefined && Number.isFinite(Number(optsObj.x))) vars.x = Number(optsObj.x);
                    if (optsObj.y !== undefined && Number.isFinite(Number(optsObj.y))) vars.y = Number(optsObj.y);
                    if (optsObj.zoom !== undefined && Number.isFinite(Number(optsObj.zoom))) vars.zoom = Number(optsObj.zoom);
                    if (optsObj.rot !== undefined && Number.isFinite(Number(optsObj.rot))) vars.rot = Number(optsObj.rot);
                    tl.to(state, vars, tAt);
                    if (optsObj.blur && Number(optsObj.blur) > 0) {
                        const b = Number(optsObj.blur);
                        tl.fromTo(
                            state,
                            { blurX: 0, blurY: 0 },
                            { blurX: b, blurY: b, duration: dur * 0.4, ease: 'sine.in', immediateRender: false, onUpdate: apply },
                            tAt
                        );
                        tl.to(
                            state,
                            { blurX: 0, blurY: 0, duration: dur * 0.6, ease: 'sine.out', onUpdate: apply },
                            tAt + dur * 0.4
                        );
                    }
                    if (optsObj.sfx) {
                        recordSfxEvent(tl, tAt, optsObj.sfx, optsObj.gain || 0.22);
                    }
                    return this;
                },

                getState() {
                    return { x: state.x, y: state.y, zoom: state.zoom, rot: state.rot };
                },
            };
        },

        popIn3D(tl, obj, at = 0, opts = {}) {
            if (!tl || !obj || !obj.isObject3D) return tl;
            const rest = captureRest3D(obj);
            const dur = opts.duration ?? 0.56;
            const ease = opts.ease || 'back.out(1.55)';
            const fromScale = opts.fromScale ?? 0.001;
            const fromYOffset = opts.fromYOffset ?? -0.22;
            const fromXOffset = opts.fromXOffset ?? 0;

            tl.fromTo(
                obj.scale,
                {
                    x: rest.sx * fromScale,
                    y: rest.sy * fromScale,
                    z: rest.sz * fromScale,
                },
                {
                    x: rest.sx,
                    y: rest.sy,
                    z: rest.sz,
                    duration: dur,
                    ease,
                    immediateRender: true,
                },
                at
            );

            if (fromYOffset !== 0 || fromXOffset !== 0) {
                tl.fromTo(
                    obj.position,
                    {
                        x: rest.px + fromXOffset,
                        y: rest.py + fromYOffset,
                    },
                    {
                        x: rest.px,
                        y: rest.py,
                        duration: dur,
                        ease: 'power3.out',
                        immediateRender: true,
                    },
                    at
                );
            }

            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.14);
            return tl;
        },

        stagger3D(tl, objects, at = 0.15, opts = {}) {
            if (!tl || !Array.isArray(objects) || objects.length === 0) return tl;
            const step = opts.stagger ?? 0.09;
            objects.forEach((obj, idx) => {
                if (obj && obj.isObject3D) {
                    const itemOpts = Object.assign({}, opts, {
                        sfx: opts.sfx !== undefined ? (idx === 0 || step >= 0.35 ? opts.sfx : false) : (idx === 0 ? 'soft_pop' : false),
                    });
                    KantorMotion.popIn3D(tl, obj, at + idx * step, itemOpts);
                }
            });
            return tl;
        },

        to3D(tl, obj, props = {}, at = '>') {
            if (!tl || !obj || !obj.isObject3D) return tl;
            const dur = props.duration ?? 0.7;
            const ease = props.ease || 'power2.inOut';
            const rawAt = at;

            const posVars = {};
            if (props.x !== undefined) posVars.x = props.x;
            if (props.y !== undefined) posVars.y = props.y;
            if (props.z !== undefined) posVars.z = props.z;
            if (Object.keys(posVars).length > 0) {
                tl.to(obj.position, Object.assign({ duration: dur, ease }, posVars), at);
                at = '<';
            }

            const scaleVars = {};
            if (props.scale !== undefined) {
                scaleVars.x = props.scale;
                scaleVars.y = props.scale;
                scaleVars.z = props.scale;
            }
            if (props.sx !== undefined) scaleVars.x = props.sx;
            if (props.sy !== undefined) scaleVars.y = props.sy;
            if (props.sz !== undefined) scaleVars.z = props.sz;
            if (Object.keys(scaleVars).length > 0) {
                tl.to(obj.scale, Object.assign({ duration: dur, ease }, scaleVars), at);
                at = '<';
            }

            const rotVars = {};
            if (props.rx !== undefined) rotVars.x = props.rx;
            if (props.ry !== undefined) rotVars.y = props.ry;
            if (props.rz !== undefined) rotVars.z = props.rz;
            if (Object.keys(rotVars).length > 0) {
                tl.to(obj.rotation, Object.assign({ duration: dur, ease }, rotVars), at);
            }

            if (props.sfx && typeof rawAt === 'number') {
                recordSfxEvent(tl, rawAt, props.sfx, props.gain || 0.22);
            }
            return tl;
        },

        glideCamera3D(tl, camera, waypoints = [], opts = {}) {
            if (!tl || !camera || !Array.isArray(waypoints) || waypoints.length === 0) return null;
            const first = waypoints[0];
            const breathAmp = opts.breath === false ? 0 : Number(opts.breath ?? 0.032);
            const rig = {
                px: first.pos ? first.pos[0] : camera.position.x,
                py: first.pos ? first.pos[1] : camera.position.y,
                pz: first.pos ? first.pos[2] : camera.position.z,
                lx: first.look ? first.look[0] : 0,
                ly: first.look ? first.look[1] : 0.45,
                lz: first.look ? first.look[2] : 0,
                shakeAmp: 0,
                shakePhase: 0,
                breathPhase: 0,
            };
            const applyRig = () => {
                const bx = breathAmp > 0 ? Math.sin(rig.breathPhase * 1.7) * breathAmp : 0;
                const by = breathAmp > 0 ? Math.cos(rig.breathPhase * 1.3) * (breathAmp * 0.65) : 0;
                const sx = rig.shakeAmp > 0.002 ? Math.sin(rig.shakePhase * 34.0) * rig.shakeAmp : 0;
                const sy = rig.shakeAmp > 0.002 ? Math.cos(rig.shakePhase * 29.0) * rig.shakeAmp * 0.8 : 0;
                camera.position.set(rig.px + bx + sx, rig.py + by + sy, rig.pz);
                camera.lookAt(rig.lx, rig.ly, rig.lz);
            };
            applyRig();

            let maxEndAt = 0;
            for (let i = 1; i < waypoints.length; i += 1) {
                const prev = waypoints[i - 1];
                const wp = waypoints[i];
                const startAt = Number(prev.at || 0);
                const endAt = Number(wp.at ?? (startAt + 3.0));
                if (endAt > maxEndAt) maxEndAt = endAt;
                const segDur = Math.max(0.05, endAt - startAt);
                tl.to(
                    rig,
                    {
                        px: wp.pos ? wp.pos[0] : rig.px,
                        py: wp.pos ? wp.pos[1] : rig.py,
                        pz: wp.pos ? wp.pos[2] : rig.pz,
                        lx: wp.look ? wp.look[0] : rig.lx,
                        ly: wp.look ? wp.look[1] : rig.ly,
                        lz: wp.look ? wp.look[2] : rig.lz,
                        duration: segDur,
                        ease: wp.ease || (segDur <= 0.85 ? 'power3.inOut' : (opts.ease || 'sine.inOut')),
                        onUpdate: applyRig,
                    },
                    startAt
                );
                if (wp.sfx) {
                    recordSfxEvent(tl, startAt, wp.sfx, wp.gain || 0.21);
                } else if (segDur <= 0.65 && startAt >= 0.4) {
                    recordSfxEvent(tl, startAt, 'whip_whoosh', 0.18);
                }
            }
            if (breathAmp > 0 && maxEndAt > 0.5) {
                tl.to(rig, { breathPhase: maxEndAt * 1.1, duration: maxEndAt, ease: 'none', onUpdate: applyRig }, 0);
            }
            const handle = {
                rig,
                applyRig,
                shake(at = 0, shakeOpts = {}) {
                    return KantorMotion.shakeCamera3D(tl, handle, at, shakeOpts);
                },
                punchZoom(at = 0, punchOpts = {}) {
                    return KantorMotion.punchZoom3D(tl, camera, at, punchOpts);
                },
            };
            return handle;
        },

        shakeCamera3D(tl, rigHandleOrCam, at = 0, opts = {}) {
            if (!tl || !rigHandleOrCam) return tl;
            const dur = Number(opts.duration ?? 0.45);
            const intensity = Number(opts.intensity ?? 0.14);
            if (rigHandleOrCam.rig && typeof rigHandleOrCam.applyRig === 'function') {
                tl.fromTo(
                    rigHandleOrCam.rig,
                    { shakeAmp: intensity, shakePhase: 0 },
                    {
                        shakeAmp: 0,
                        shakePhase: dur * 4.2,
                        duration: dur,
                        ease: 'power2.out',
                        immediateRender: false,
                        onUpdate: rigHandleOrCam.applyRig,
                    },
                    at
                );
            } else if (rigHandleOrCam.position) {
                const base = { x: rigHandleOrCam.position.x, y: rigHandleOrCam.position.y };
                const proxy = { amp: intensity, ph: 0 };
                tl.fromTo(
                    proxy,
                    { amp: intensity, ph: 0 },
                    {
                        amp: 0,
                        ph: dur * 4.2,
                        duration: dur,
                        ease: 'power2.out',
                        immediateRender: false,
                        onUpdate: () => {
                            rigHandleOrCam.position.x = base.x + Math.sin(proxy.ph * 34.0) * proxy.amp;
                            rigHandleOrCam.position.y = base.y + Math.cos(proxy.ph * 29.0) * proxy.amp * 0.78;
                        },
                    },
                    at
                );
            }
            const sfxName = opts.sfx !== undefined ? opts.sfx : 'earth_rumble';
            if (sfxName) recordSfxEvent(tl, at, sfxName, opts.gain || 0.24);
            return tl;
        },

        punchZoom3D(tl, camera, at = 0, opts = {}) {
            if (!tl || !camera || typeof camera.fov !== 'number') return tl;
            const baseFov = Number(opts.baseFov ?? camera.fov);
            const fovDelta = Number(opts.fovDelta ?? 5.5);
            const dur = Number(opts.duration ?? 0.36);
            const updateProj = () => {
                if (typeof camera.updateProjectionMatrix === 'function') camera.updateProjectionMatrix();
            };
            tl.fromTo(
                camera,
                { fov: baseFov },
                { fov: Math.max(18, baseFov - fovDelta), duration: dur * 0.32, ease: 'power2.out', immediateRender: false, onUpdate: updateProj },
                at
            );
            tl.to(
                camera,
                { fov: baseFov, duration: dur * 0.68, ease: 'back.out(1.6)', onUpdate: updateProj },
                at + dur * 0.32
            );
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.23);
            return tl;
        },

        createBurst3D(scene, tl, at = 0, opts = {}) {
            if (!scene || !tl || !window.THREE) return null;
            const THREE = window.THREE;
            const count = Math.max(6, Math.min(80, Number(opts.count ?? 28)));
            const origin = opts.origin || [0, 0.5, 0];
            const color = opts.color ?? 0xfbbf24;
            const spread = Number(opts.spread ?? 1.4);
            const gravity = Number(opts.gravity ?? 2.2);
            const size = Number(opts.size ?? 0.075);
            const dur = Number(opts.duration ?? 0.95);
            const grp = new THREE.Group();
            grp.position.set(origin[0] || 0, origin[1] || 0, origin[2] || 0);
            scene.add(grp);

            const geo = opts.shape === 'box' ? new THREE.BoxGeometry(size, size, size) : new THREE.SphereGeometry(size * 0.65, 8, 8);
            const mat = new THREE.MeshStandardMaterial({
                color,
                emissive: opts.emissive ?? color,
                emissiveIntensity: opts.emissiveIntensity ?? 0.45,
                roughness: 0.35,
                transparent: true,
                opacity: 0,
            });
            const items = [];
            let seed = Math.abs(Math.floor((origin[0] * 73 + origin[1] * 131 + at * 997) * 100)) + 17;
            const nextRand = () => {
                seed = (seed * 1664525 + 1013904223) % 4294967296;
                return seed / 4294967296;
            };
            for (let i = 0; i < count; i += 1) {
                const m = new THREE.Mesh(geo, mat);
                const theta = nextRand() * Math.PI * 2;
                const phi = (nextRand() * 0.7 + 0.15) * Math.PI;
                const spd = (0.45 + nextRand() * 0.75) * spread;
                items.push({
                    mesh: m,
                    vx: Math.sin(phi) * Math.cos(theta) * spd,
                    vy: Math.abs(Math.cos(phi)) * spd * 1.15 + 0.35,
                    vz: Math.sin(phi) * Math.sin(theta) * spd,
                    sc: 0.55 + nextRand() * 0.85,
                });
                grp.add(m);
            }
            const proxy = { p: 0 };
            const updateBurst = () => {
                const p = proxy.p;
                const visible = p > 0.002 && p < 0.998;
                grp.visible = visible;
                mat.opacity = visible ? Math.max(0, 1.0 - Math.pow(p, 1.6)) : 0;
                const tSec = p * dur;
                for (let i = 0; i < items.length; i += 1) {
                    const it = items[i];
                    it.mesh.position.set(it.vx * tSec, it.vy * tSec - 0.5 * gravity * tSec * tSec, it.vz * tSec);
                    const sc = Math.max(0.01, it.sc * (1.0 - p * 0.65));
                    it.mesh.scale.setScalar(sc);
                }
            };
            updateBurst();
            tl.fromTo(proxy, { p: 0 }, { p: 1, duration: dur, ease: 'none', immediateRender: false, onUpdate: updateBurst }, at);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.22);
            return grp;
        },

        createShockwave3D(scene, tl, at = 0, opts = {}) {
            if (!scene || !tl || !window.THREE) return null;
            const THREE = window.THREE;
            const origin = opts.origin || [0, 0.2, 0];
            const color = opts.color ?? 0x38bdf8;
            const maxScale = Number(opts.maxScale ?? 2.6);
            const dur = Number(opts.duration ?? 0.65);
            const ringGeo = new THREE.TorusGeometry(0.45, 0.035, 12, 48);
            const ringMat = new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0, depthWrite: false });
            const ring = new THREE.Mesh(ringGeo, ringMat);
            ring.position.set(origin[0] || 0, origin[1] || 0, origin[2] || 0);
            ring.rotation.x = opts.rotX !== undefined ? opts.rotX : Math.PI * 0.5;
            scene.add(ring);

            const proxy = { p: 0 };
            const updateRing = () => {
                const p = proxy.p;
                ring.visible = p > 0.002 && p < 0.995;
                const s = 0.2 + p * maxScale;
                ring.scale.set(s, s, s);
                ringMat.opacity = ring.visible ? (1.0 - p) * 0.85 : 0;
            };
            updateRing();
            tl.fromTo(proxy, { p: 0 }, { p: 1, duration: dur, ease: 'power2.out', immediateRender: false, onUpdate: updateRing }, at);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.22);
            return ring;
        },

        createWeatherParticles3D(scene, tl, opts = {}) {
            if (!scene || !tl || !window.THREE) return null;
            const THREE = window.THREE;
            const preset = String(opts.preset || 'dust').toLowerCase();
            const count = Math.max(20, Math.min(260, Number(opts.count ?? (preset === 'rain' ? 140 : 75))));
            const bounds = opts.bounds || { x: 7, y: 6, z: 5 };
            const dur = Number(opts.duration ?? 8.0);
            const at = Number(opts.at ?? 0);
            const colorMap = {
                rain: 0x93c5fd,
                snow: 0xf8fafc,
                embers: 0xf97316,
                bubbles: 0x67e8f9,
                sparks: 0xfde047,
                dust: 0xe2e8f0,
            };
            const color = opts.color ?? (colorMap[preset] || 0xe2e8f0);
            const positions = new Float32Array(count * 3);
            const base = [];
            let seed = 4242 + count * 19;
            const rand = () => {
                seed = (seed * 1664525 + 1013904223) % 4294967296;
                return seed / 4294967296;
            };
            for (let i = 0; i < count; i += 1) {
                const bx = (rand() - 0.5) * bounds.x;
                const by = (rand() - 0.5) * bounds.y + 0.6;
                const bz = (rand() - 0.5) * bounds.z;
                const spd = 0.65 + rand() * 0.8;
                const ph = rand() * Math.PI * 2;
                base.push({ bx, by, bz, spd, ph });
                positions[i * 3] = bx;
                positions[i * 3 + 1] = by;
                positions[i * 3 + 2] = bz;
            }
            const geo = new THREE.BufferGeometry();
            geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
            const mat = new THREE.PointsMaterial({
                color,
                size: Number(opts.size ?? (preset === 'rain' ? 0.05 : 0.075)),
                transparent: true,
                opacity: Number(opts.opacity ?? 0.68),
                depthWrite: false,
            });
            const points = new THREE.Points(geo, mat);
            scene.add(points);

            const proxy = { t: 0 };
            const updateWeather = () => {
                const t = proxy.t;
                const arr = geo.attributes.position.array;
                const halfY = bounds.y * 0.5;
                for (let i = 0; i < count; i += 1) {
                    const b = base[i];
                    let x = b.bx;
                    let y = b.by;
                    const z = b.bz;
                    if (preset === 'rain') {
                        y = (((b.by - t * 6.5 * b.spd) + halfY) % bounds.y + bounds.y) % bounds.y - halfY + 0.6;
                        x = b.bx - ((t * 1.1 * b.spd) % 1.4);
                    } else if (preset === 'snow') {
                        y = (((b.by - t * 1.15 * b.spd) + halfY) % bounds.y + bounds.y) % bounds.y - halfY + 0.6;
                        x = b.bx + Math.sin(t * 1.9 + b.ph) * 0.35;
                    } else if (preset === 'embers' || preset === 'bubbles' || preset === 'sparks') {
                        y = (((b.by + t * 1.45 * b.spd) + halfY) % bounds.y + bounds.y) % bounds.y - halfY + 0.6;
                        x = b.bx + Math.sin(t * 2.4 + b.ph) * 0.28;
                    } else {
                        y = b.by + Math.sin(t * 0.9 + b.ph) * 0.26;
                        x = b.bx + Math.cos(t * 0.7 + b.ph) * 0.24;
                    }
                    arr[i * 3] = x;
                    arr[i * 3 + 1] = y;
                    arr[i * 3 + 2] = z;
                }
                geo.attributes.position.needsUpdate = true;
            };
            updateWeather();
            tl.fromTo(proxy, { t: 0 }, { t: dur, duration: dur, ease: 'none', immediateRender: false, onUpdate: updateWeather }, at);
            return points;
        },

        popIn2D(tl, targets, at = 0, opts = {}) {
            if (!tl || !targets) return tl;
            tl.fromTo(
                targets,
                {
                    opacity: 0,
                    scale: opts.fromScale ?? 0.78,
                    y: opts.fromY ?? 22,
                    x: opts.fromX ?? 0,
                    transformOrigin: opts.origin || '50% 50%',
                },
                {
                    opacity: 1,
                    scale: 1,
                    y: 0,
                    x: 0,
                    duration: opts.duration ?? 0.52,
                    stagger: opts.stagger ?? 0.09,
                    ease: opts.ease || 'back.out(1.5)',
                    immediateRender: true,
                },
                at
            );
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.13);
            return tl;
        },

        draw2D(tl, targets, at = 0, opts = {}) {
            if (!tl || !targets) return tl;
            if (window.DrawSVGPlugin) {
                tl.fromTo(
                    targets,
                    { drawSVG: opts.from || '0%' },
                    {
                        drawSVG: opts.to || '100%',
                        duration: opts.duration ?? 0.85,
                        stagger: opts.stagger ?? 0.12,
                        ease: opts.ease || 'power2.inOut',
                        immediateRender: true,
                    },
                    at
                );
            }
            if (opts.sfx) {
                recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.21);
            }
            return tl;
        },

        morph2D(tl, target, toShape, at = 0, opts = {}) {
            if (!tl || !target || !toShape || !window.MorphSVGPlugin) return tl;
            tl.to(
                target,
                {
                    morphSVG: toShape,
                    duration: opts.duration ?? 0.9,
                    ease: opts.ease || 'power2.inOut',
                },
                at
            );
            if (opts.sfx) {
                recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.22);
            }
            return tl;
        },

        flowAlongPath2D(tl, targets, pathSelector, at = 0, opts = {}) {
            if (!tl || !targets || !pathSelector || !window.MotionPathPlugin) return tl;
            tl.fromTo(
                targets,
                { opacity: opts.fadeIn === false ? 1 : 0 },
                {
                    opacity: 1,
                    duration: opts.duration ?? 1.6,
                    stagger: opts.stagger ?? 0.18,
                    ease: opts.ease || 'power1.inOut',
                    motionPath: {
                        path: pathSelector,
                        align: pathSelector,
                        alignOrigin: [0.5, 0.5],
                        autoRotate: opts.autoRotate ?? true,
                        start: opts.start ?? 0,
                        end: opts.end ?? 1,
                    },
                    immediateRender: true,
                },
                at
            );
            if (opts.sfx) {
                recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.21);
            }
            return tl;
        },

        counter2D(tl, textTarget, fromValOrOpts, toVal, at = 0, opts = {}) {
            const el = typeof textTarget === 'string' ? document.querySelector(textTarget) : textTarget;
            if (!tl || !el) return tl;
            let startNum = fromValOrOpts;
            let endNum = toVal;
            let tAt = at;
            let optsObj = opts || {};
            if (fromValOrOpts && typeof fromValOrOpts === 'object') {
                optsObj = fromValOrOpts;
                startNum = optsObj.from ?? 0;
                endNum = optsObj.to ?? 100;
                tAt = typeof toVal === 'number' ? toVal : (optsObj.at ?? 0);
            }
            const proxy = { val: Number(startNum || 0) };
            const prefix = optsObj.prefix || '';
            const suffix = optsObj.suffix || '';
            const decimals = optsObj.decimals || 0;
            const renderVal = () => {
                el.textContent = prefix + proxy.val.toFixed(decimals) + suffix;
            };
            renderVal();
            tl.fromTo(
                proxy,
                { val: Number(startNum || 0) },
                {
                    val: Number(endNum || 0),
                    duration: optsObj.duration ?? 1.2,
                    ease: optsObj.ease || 'power2.inOut',
                    immediateRender: false,
                    onUpdate: renderVal,
                },
                tAt
            );
            const sfxName = optsObj.sfx !== undefined ? optsObj.sfx : 'counter_tick';
            if (sfxName) recordSfxEvent(tl, tAt, sfxName, optsObj.gain || 0.22);
            return tl;
        },
    };

    /* --- Kantor2D Expressive Cartoon Storytelling Kit (Polymorphic: supports (parent, opts), (opts), or positional args) --- */
    function isDomParent(node) {
        return Boolean(node && typeof node === 'object' && typeof node.appendChild === 'function');
    }

    const Kantor2D = {
        svgEl(tag, attrs = {}, parent = null) {
            const el = document.createElementNS(SVG_NS, tag);
            if (attrs && typeof attrs === 'object') {
                Object.keys(attrs).forEach((k) => {
                    if (attrs[k] !== undefined && attrs[k] !== null) {
                        el.setAttribute(k, String(attrs[k]));
                    }
                });
            }
            if (isDomParent(parent)) parent.appendChild(el);
            return el;
        },

        createCartoonFace(parentOrOpts = {}, maybeOpts = {}) {
            const parent = isDomParent(parentOrOpts) ? parentOrOpts : null;
            const opts = parent ? (maybeOpts || {}) : (parentOrOpts || {});
            const s = opts.r ? (Number(opts.r) / 30) : (Number(opts.size || 60) / 60);
            const stroke = opts.stroke && opts.stroke !== 'none' ? opts.stroke : '#29221d';
            const g = Kantor2D.svgEl('g', { transform: `translate(${Number(opts.x || 0)} ${Number(opts.y || 0)}) scale(${s.toFixed(3)})` }, parent);

            const resolvedFill = opts.fill === 'none' || opts.noHead === true
                ? null
                : (opts.fill || opts.headFill || (opts.headbandColor ? '#fcd5b5' : null));
            if (resolvedFill) {
                Kantor2D.svgEl('circle', {
                    cx: 0,
                    cy: 0,
                    r: 30,
                    fill: resolvedFill,
                    stroke,
                    'stroke-width': '3.5',
                }, g);
            }

            if (opts.headbandColor) {
                const band = Kantor2D.svgEl('path', {
                    d: 'M -34 -18 Q 0 -28 34 -18 L 32 -8 Q 0 -18 -32 -8 Z',
                    fill: opts.headbandColor,
                    stroke,
                    'stroke-width': '3',
                    'stroke-linejoin': 'round',
                });
                const knot = Kantor2D.svgEl('path', {
                    d: 'M 30 -14 L 46 -22 L 42 -10 L 48 -3 L 31 -9 Z',
                    fill: opts.headbandColor,
                    stroke,
                    'stroke-width': '2.6',
                    'stroke-linejoin': 'round',
                });
                g.appendChild(band);
                g.appendChild(knot);
            }

            const makeExprGroup = (name, buildFn) => {
                const eg = Kantor2D.svgEl('g', { 'data-expr': name, opacity: (opts.expression || 'happy') === name ? '1' : '0' });
                buildFn(eg);
                g.appendChild(eg);
                return eg;
            };

            makeExprGroup('happy', (eg) => {
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -17 -4 Q -12 -11 -7 -4', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M 7 -4 Q 12 -11 17 -4', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -9 9 Q 0 18 9 9', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
            });

            makeExprGroup('sad', (eg) => {
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -12, cy: -2, r: 3.4, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 12, cy: -2, r: 3.4, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -18 -11 L -7 -8 M 18 -11 L 7 -8', stroke, 'stroke-width': '3', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -8 13 Q 0 6 8 13', fill: 'none', stroke, 'stroke-width': '3.2', 'stroke-linecap': 'round' }));
            });

            makeExprGroup('struggle', (eg) => {
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -18 -8 L -8 -3 L -18 2 M 18 -8 L 8 -3 L 18 2', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -11 12 L -5 9 L 0 13 L 5 9 L 11 12', fill: 'none', stroke, 'stroke-width': '3.2', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }));
            });

            makeExprGroup('determined', (eg) => {
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -11, cy: -2, r: 3.6, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 11, cy: -2, r: 3.6, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -18 -12 L -6 -6 M 18 -12 L 6 -6', stroke, 'stroke-width': '3.6', 'stroke-linecap': 'round' }));
                eg.appendChild(Kantor2D.svgEl('path', { d: 'M -8 11 Q 0 8 8 11', fill: 'none', stroke, 'stroke-width': '3.4', 'stroke-linecap': 'round' }));
            });

            makeExprGroup('shocked', (eg) => {
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -12, cy: -3, r: 5.5, fill: '#ffffff', stroke, 'stroke-width': '2.8' }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 12, cy: -3, r: 5.5, fill: '#ffffff', stroke, 'stroke-width': '2.8' }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: -12, cy: -3, r: 2.3, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('circle', { cx: 12, cy: -3, r: 2.3, fill: stroke }));
                eg.appendChild(Kantor2D.svgEl('ellipse', { cx: 0, cy: 12, rx: 5.5, ry: 7, fill: stroke }));
            });

            const sweat = Kantor2D.svgEl('path', {
                d: 'M 24 -12 C 28 -4, 31 2, 24 6 C 17 2, 20 -4, 24 -12 Z',
                fill: '#7dd3fc',
                stroke,
                'stroke-width': '2.2',
                opacity: opts.sweat ? '1' : '0',
            });
            g.appendChild(sweat);

            return {
                el: g,
                sweatEl: sweat,
                setExpression(tl, exprName, at = 0, showSweat = null) {
                    if (!tl) return;
                    const groups = Array.from(g.querySelectorAll('[data-expr]'));
                    groups.forEach((eg) => {
                        const isTarget = eg.getAttribute('data-expr') === exprName;
                        tl.to(eg, { opacity: isTarget ? 1 : 0, duration: 0.12 }, at);
                    });
                    if (showSweat !== null) {
                        tl.to(sweat, { opacity: showSweat ? 1 : 0, duration: 0.15 }, at);
                    }
                },
            };
        },

        createThoughtBubble(arg1, arg2 = {}, arg3 = {}) {
            let parent = null;
            let x = 0;
            let y = 0;
            let opts = {};
            if (isDomParent(arg1)) {
                parent = arg1;
                if (typeof arg2 === 'number') {
                    x = arg2;
                    y = typeof arg3 === 'number' ? arg3 : 0;
                } else {
                    opts = arg2 || {};
                    x = Number(opts.x || 0);
                    y = Number(opts.y || 0);
                }
            } else if (arg1 && typeof arg1 === 'object') {
                opts = arg1;
                x = Number(opts.x || 0);
                y = Number(opts.y || 0);
            } else {
                x = Number(arg1 || 0);
                y = Number(arg2 || 0);
                opts = arg3 || {};
            }
            const stroke = opts.stroke || '#29221d';
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})` }, parent);
            g.appendChild(Kantor2D.svgEl('circle', { cx: -75, cy: 115, r: 9, fill: '#ffffff', stroke, 'stroke-width': '3.5' }));
            g.appendChild(Kantor2D.svgEl('circle', { cx: -52, cy: 84, r: 15, fill: '#ffffff', stroke, 'stroke-width': '3.5' }));
            g.appendChild(Kantor2D.svgEl('path', {
                d: 'M -95 25 C -125 25, -135 -25, -100 -42 C -98 -82, -45 -98, -10 -78 C 22 -102, 78 -90, 88 -52 C 128 -45, 132 12, 96 28 C 98 62, 48 75, 14 58 C -18 78, -76 68, -95 25 Z',
                fill: '#ffffff',
                stroke,
                'stroke-width': '4',
                'stroke-linejoin': 'round',
            }));
            const content = Kantor2D.svgEl('g', { class: 'bubble-content' });
            g.appendChild(content);
            const renderBubbleText = (rawText) => {
                while (content.firstChild) content.removeChild(content.firstChild);
                const clean = String(rawText || '').trim();
                if (!clean) return;
                const words = clean.split(/\s+/);
                let lines = [clean];
                if (clean.length > 12 && words.length >= 2) {
                    const mid = Math.ceil(words.length / 2);
                    lines = [words.slice(0, mid).join(' '), words.slice(mid).join(' ')];
                }
                const maxChars = Math.max(...lines.map((l) => l.length));
                const fs = Math.max(16, Math.min(26, Math.floor(176 / Math.max(6, maxChars * 0.62))));
                const startY = lines.length === 1 ? 6 : -(fs * 0.35);
                lines.forEach((ln, idx) => {
                    const tEl = Kantor2D.svgEl('text', {
                        x: 0,
                        y: (startY + idx * (fs * 1.18)).toFixed(1),
                        'text-anchor': 'middle',
                        fill: '#111827',
                        'font-size': String(fs),
                        'font-weight': '900',
                        'font-family': 'system-ui, sans-serif',
                    }, content);
                    tEl.textContent = ln;
                });
            };
            if (opts.text) {
                renderBubbleText(opts.text);
            }
            return { el: g, content, setText: renderBubbleText };
        },

        createCalendarHud(arg1 = 852, arg2 = 152, label = 'HARI', startVal = 1) {
            let parent = null;
            let x = 852;
            let y = 152;
            let lbl = label;
            let sVal = startVal;
            if (isDomParent(arg1)) {
                parent = arg1;
                const o = (arg2 && typeof arg2 === 'object') ? arg2 : {};
                x = Number(o.x ?? 852);
                y = Number(o.y ?? 152);
                lbl = String(o.title || o.label || 'HARI');
                sVal = o.value ?? o.day ?? o.startVal ?? 1;
            } else if (arg1 && typeof arg1 === 'object') {
                x = Number(arg1.x ?? 852);
                y = Number(arg1.y ?? 152);
                lbl = String(arg1.title || arg1.label || 'HARI');
                sVal = arg1.value ?? arg1.day ?? arg1.startVal ?? 1;
            } else {
                x = Number(arg1 ?? 852);
                y = Number(arg2 ?? 152);
            }
            const stroke = '#1f2937';
            const cardW = 176;
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})` }, parent);
            g.appendChild(Kantor2D.svgEl('rect', { x: 0, y: 0, width: cardW, height: 186, rx: 22, fill: '#ffffff', stroke, 'stroke-width': '4.5' }));
            g.appendChild(Kantor2D.svgEl('path', { d: `M 0 22 A 22 22 0 0 1 22 0 L ${cardW - 22} 0 A 22 22 0 0 1 ${cardW} 22 L ${cardW} 58 L 0 58 Z`, fill: '#dc2626', stroke, 'stroke-width': '4.5' }));
            const titleEl = Kantor2D.svgEl('text', { x: cardW / 2, y: 40, 'text-anchor': 'middle', fill: '#ffffff', 'font-size': '26', 'font-weight': '900', 'font-family': 'system-ui, sans-serif' });
            const numEl = Kantor2D.svgEl('text', { x: cardW / 2, y: 142, 'text-anchor': 'middle', fill: '#111827', 'font-size': '64', 'font-weight': '900', 'font-family': 'system-ui, sans-serif' });

            const fitTitle = () => {
                const txt = String(titleEl.textContent || '').trim();
                const fs = txt.length <= 6 ? 26 : Math.max(16, Math.floor(144 / (txt.length * 0.64)));
                titleEl.setAttribute('font-size', String(fs));
                titleEl.setAttribute('y', String(Math.round(31 + fs * 0.34)));
            };
            const fitValue = () => {
                const txt = String(numEl.textContent || '').trim();
                let fs = 64;
                if (txt.length === 3) fs = 52;
                else if (txt.length === 4) fs = 42;
                else if (txt.length === 5) fs = 35;
                else if (txt.length >= 6) fs = Math.max(20, Math.floor(142 / (txt.length * 0.64)));
                numEl.setAttribute('font-size', String(fs));
                numEl.setAttribute('y', String(Math.round(122 + fs * 0.36)));
            };

            titleEl.textContent = lbl;
            numEl.textContent = String(sVal);
            fitTitle();
            fitValue();

            if (typeof MutationObserver !== 'undefined') {
                const obs = new MutationObserver(() => {
                    fitTitle();
                    fitValue();
                });
                obs.observe(titleEl, { characterData: true, childList: true, subtree: true });
                obs.observe(numEl, { characterData: true, childList: true, subtree: true });
            }

            g.appendChild(titleEl);
            g.appendChild(numEl);
            return {
                el: g,
                titleEl,
                numEl,
                dayText: numEl,
                setLabel(nextLbl) {
                    titleEl.textContent = String(nextLbl ?? '');
                    fitTitle();
                },
                setValue(nextVal) {
                    numEl.textContent = String(nextVal ?? '');
                    fitValue();
                },
            };
        },

        createDepthRuler(arg1 = 920, arg2 = 420, height = 980) {
            let parent = null;
            let x = 920;
            let y = 420;
            let h = height;
            if (isDomParent(arg1)) {
                parent = arg1;
                const o = (arg2 && typeof arg2 === 'object') ? arg2 : {};
                x = Number(o.x ?? 48);
                y = Number(o.y ?? o.yStart ?? 420);
                h = Number(o.height ?? (o.yEnd !== undefined && o.yStart !== undefined ? Math.abs(Number(o.yEnd) - Number(o.yStart)) : 920));
            } else if (arg1 && typeof arg1 === 'object') {
                x = Number(arg1.x ?? 48);
                y = Number(arg1.y ?? arg1.yStart ?? 420);
                h = Number(arg1.height ?? (arg1.yEnd !== undefined && arg1.yStart !== undefined ? Math.abs(Number(arg1.yEnd) - Number(arg1.yStart)) : 920));
            } else {
                x = Number(arg1 ?? 920);
                y = Number(arg2 ?? 420);
                h = Number(height ?? 980);
            }
            const stroke = '#29221d';
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})` }, parent);
            g.appendChild(Kantor2D.svgEl('rect', { x: 0, y: 0, width: 62, height: h, rx: 8, fill: '#eab308', stroke, 'stroke-width': '3.8' }));
            const ticks = Math.floor(h / 36);
            for (let i = 1; i < ticks; i += 1) {
                const ty = i * 36;
                const w = i % 3 === 0 ? 32 : 18;
                g.appendChild(Kantor2D.svgEl('line', { x1: 0, y1: ty, x2: w, y2: ty, stroke, 'stroke-width': '3.2', 'stroke-linecap': 'round' }));
            }
            return { el: g };
        },

        createEnergySpark(arg1 = 24, arg2 = '#ffffff') {
            let parent = null;
            let x = 0;
            let y = 0;
            let size = 24;
            let fill = '#ffffff';
            if (isDomParent(arg1)) {
                parent = arg1;
                const o = (arg2 && typeof arg2 === 'object') ? arg2 : {};
                x = Number(o.x || 0);
                y = Number(o.y || 0);
                size = Number(o.size || 24);
                fill = String(o.color || o.fill || '#ffffff');
            } else if (arg1 && typeof arg1 === 'object') {
                x = Number(arg1.x || 0);
                y = Number(arg1.y || 0);
                size = Number(arg1.size || 24);
                fill = String(arg1.color || arg1.fill || '#ffffff');
            } else {
                size = Number(arg1 || 24);
                fill = String(arg2 || '#ffffff');
            }
            const r = size;
            const ir = size * 0.28;
            const attrs = {
                d: `M 0 ${-r} Q ${ir} ${-ir} ${r} 0 Q ${ir} ${ir} 0 ${r} Q ${-ir} ${ir} ${-r} 0 Q ${-ir} ${-ir} 0 ${-r} Z`,
                fill,
                stroke: '#29221d',
                'stroke-width': '2',
            };
            if (x !== 0 || y !== 0) {
                attrs.transform = `translate(${x} ${y})`;
            }
            return Kantor2D.svgEl('path', attrs, parent);
        },

        createParticles(parent, tl, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const preset = String(opts.preset || 'dust').toLowerCase();
            const count = Math.max(8, Math.min(90, Number(opts.count ?? (preset === 'rain' ? 48 : 26))));
            const xMin = Number(opts.xMin ?? 0);
            const xMax = Number(opts.xMax ?? 1080);
            const yMin = Number(opts.yMin ?? 0);
            const yMax = Number(opts.yMax ?? 1920);
            const at = Number(opts.at ?? 0);
            const dur = Number(opts.duration ?? 8.0);
            const spanX = Math.max(40, xMax - xMin);
            const spanY = Math.max(40, yMax - yMin);

            const palettes = {
                dust: ['#fde68a', '#ffffff', '#e2e8f0'],
                rain: ['#93c5fd', '#bae6fd', '#e0f2fe'],
                snow: ['#ffffff', '#e0f2fe', '#f1f5f9'],
                sparks: ['#fde047', '#fb923c', '#ffffff'],
                embers: ['#f97316', '#ef4444', '#fde047'],
                leaves: ['#4ade80', '#22c55e', '#84cc16', '#eab308'],
                confetti: ['#ef4444', '#facc15', '#38bdf8', '#4ade80', '#c084fc'],
                bubbles: ['#67e8f9', '#a5f3fc', '#ffffff'],
                smoke: ['#cbd5e1', '#94a3b8', '#e2e8f0'],
                blood_cells: ['#ef4444', '#dc2626', '#f87171'],
                debris: ['#78716c', '#57534e', '#a8a29e'],
            };
            const colors = Array.isArray(opts.colors) && opts.colors.length > 0 ? opts.colors : (palettes[preset] || palettes.dust);
            const g = Kantor2D.svgEl('g', { class: `km-particles-${preset}`, 'pointer-events': 'none' }, parent);

            let seed = Math.abs(Math.floor(count * 97 + at * 131 + xMin + yMin)) + 31;
            const rand = () => {
                seed = (seed * 1664525 + 1013904223) % 4294967296;
                return seed / 4294967296;
            };

            const items = [];
            for (let i = 0; i < count; i += 1) {
                const col = colors[i % colors.length];
                const bx = xMin + rand() * spanX;
                const by = yMin + rand() * spanY;
                const sz = Number(opts.size ?? (preset === 'smoke' ? 20 : (preset === 'rain' ? 28 : 7))) * (0.55 + rand() * 0.9);
                const spd = 0.65 + rand() * 0.85;
                const ph = rand() * Math.PI * 2;
                let node;
                if (preset === 'rain') {
                    node = Kantor2D.svgEl('line', {
                        x1: 0, y1: 0, x2: -sz * 0.25, y2: sz,
                        stroke: col, 'stroke-width': '2.4', 'stroke-linecap': 'round', opacity: (0.45 + rand() * 0.4).toFixed(2),
                    }, g);
                } else if (preset === 'leaves') {
                    node = Kantor2D.svgEl('path', {
                        d: `M 0 ${-sz} Q ${sz * 0.8} 0 0 ${sz} Q ${-sz * 0.8} 0 0 ${-sz} Z`,
                        fill: col, stroke: '#1f2937', 'stroke-width': '1.4', opacity: '0.88',
                    }, g);
                } else if (preset === 'confetti' || preset === 'debris') {
                    node = Kantor2D.svgEl('rect', {
                        x: (-sz * 0.5).toFixed(1), y: (-sz * 0.35).toFixed(1),
                        width: sz.toFixed(1), height: (sz * 0.7).toFixed(1),
                        rx: preset === 'debris' ? '2' : '1', fill: col, opacity: '0.9',
                    }, g);
                } else if (preset === 'bubbles') {
                    node = Kantor2D.svgEl('circle', {
                        cx: 0, cy: 0, r: sz.toFixed(1),
                        fill: 'none', stroke: col, 'stroke-width': '2.2', opacity: '0.72',
                    }, g);
                } else if (preset === 'blood_cells') {
                    node = Kantor2D.svgEl('ellipse', {
                        cx: 0, cy: 0, rx: sz.toFixed(1), ry: (sz * 0.68).toFixed(1),
                        fill: col, stroke: '#7f1d1d', 'stroke-width': '1.6', opacity: '0.9',
                    }, g);
                } else {
                    node = Kantor2D.svgEl('circle', {
                        cx: 0, cy: 0, r: sz.toFixed(1),
                        fill: col, opacity: (preset === 'smoke' ? 0.26 : (0.42 + rand() * 0.45)).toFixed(2),
                    }, g);
                }
                items.push({ node, bx, by, spd, ph, rotSpd: (rand() - 0.5) * 180 });
            }

            const proxy = { t: 0 };
            const update = () => {
                const t = proxy.t;
                for (let i = 0; i < items.length; i += 1) {
                    const it = items[i];
                    let x = it.bx;
                    let y = it.by;
                    let rot = 0;
                    if (preset === 'rain') {
                        y = yMin + (((it.by - yMin + t * 980 * it.spd) % spanY) + spanY) % spanY;
                        x = xMin + (((it.bx - xMin - t * 210 * it.spd) % spanX) + spanX) % spanX;
                    } else if (preset === 'snow' || preset === 'leaves' || preset === 'confetti' || preset === 'debris') {
                        const fallSpeed = preset === 'debris' ? 420 : (preset === 'confetti' ? 280 : 145);
                        y = yMin + (((it.by - yMin + t * fallSpeed * it.spd) % spanY) + spanY) % spanY;
                        x = it.bx + Math.sin(t * 2.1 * it.spd + it.ph) * 44;
                        rot = t * it.rotSpd;
                    } else if (preset === 'embers' || preset === 'bubbles' || preset === 'smoke' || preset === 'sparks') {
                        const riseSpeed = preset === 'sparks' ? 320 : 165;
                        y = yMin + (((it.by - yMin - t * riseSpeed * it.spd) % spanY) + spanY) % spanY;
                        x = it.bx + Math.sin(t * 2.4 * it.spd + it.ph) * 32;
                    } else if (preset === 'blood_cells') {
                        x = xMin + (((it.bx - xMin + t * 240 * it.spd) % spanX) + spanX) % spanX;
                        y = it.by + Math.sin(t * 3.1 + it.ph) * 18;
                        rot = Math.sin(t * 2.5 + it.ph) * 28;
                    } else {
                        x = it.bx + Math.cos(t * 0.75 * it.spd + it.ph) * 26;
                        y = it.by + Math.sin(t * 0.9 * it.spd + it.ph) * 24;
                    }
                    it.node.setAttribute('transform', `translate(${x.toFixed(1)} ${y.toFixed(1)}) rotate(${rot.toFixed(1)})`);
                }
            };
            update();
            tl.fromTo(proxy, { t: 0 }, { t: dur, duration: dur, ease: 'none', immediateRender: false, onUpdate: update }, at);
            return g;
        },

        createShockwave(parent, tl, at = 0, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 960);
            const maxR = Number(opts.maxRadius ?? 190);
            const dur = Number(opts.duration ?? 0.55);
            const color = String(opts.color || '#ffffff');
            const ring = Kantor2D.svgEl('circle', {
                cx: x, cy: y, r: 8,
                fill: 'none', stroke: color, 'stroke-width': String(opts.strokeWidth ?? 10),
                opacity: '0', 'pointer-events': 'none',
            }, parent);
            const proxy = { p: 0 };
            const update = () => {
                const p = proxy.p;
                const vis = p > 0.002 && p < 0.995;
                ring.setAttribute('r', (8 + p * maxR).toFixed(1));
                ring.setAttribute('stroke-width', Math.max(1.2, Number(opts.strokeWidth ?? 10) * (1 - p * 0.82)).toFixed(1));
                ring.setAttribute('opacity', vis ? ((1 - p) * 0.88).toFixed(3) : '0');
            };
            update();
            tl.fromTo(proxy, { p: 0 }, { p: 1, duration: dur, ease: 'power2.out', immediateRender: false, onUpdate: update }, at);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.23);
            return ring;
        },

        createSpeedLines(parent, tl, at = 0, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const cx = Number(opts.cx ?? 540);
            const cy = Number(opts.cy ?? 960);
            const count = Math.max(8, Math.min(36, Number(opts.count ?? 18)));
            const innerR = Number(opts.innerRadius ?? 280);
            const outerR = Number(opts.outerRadius ?? 1120);
            const dur = Number(opts.duration ?? 0.5);
            const color = String(opts.color || '#ffffff');
            const g = Kantor2D.svgEl('g', { opacity: '0', 'pointer-events': 'none' }, parent);
            for (let i = 0; i < count; i += 1) {
                const ang = (i / count) * Math.PI * 2 + (i % 2) * 0.06;
                const r0 = innerR + (i % 3) * 45;
                const x1 = cx + Math.cos(ang) * r0;
                const y1 = cy + Math.sin(ang) * r0;
                const x2 = cx + Math.cos(ang) * outerR;
                const y2 = cy + Math.sin(ang) * outerR;
                Kantor2D.svgEl('line', {
                    x1: x1.toFixed(1), y1: y1.toFixed(1), x2: x2.toFixed(1), y2: y2.toFixed(1),
                    stroke: color, 'stroke-width': String(2.5 + (i % 3) * 1.5), 'stroke-linecap': 'round', opacity: '0.68',
                }, g);
            }
            tl.fromTo(g, { opacity: 0 }, { opacity: 0.85, duration: dur * 0.28, ease: 'power2.out', immediateRender: false }, at);
            tl.to(g, { opacity: 0, duration: dur * 0.72, ease: 'power2.in' }, at + dur * 0.28);
            if (opts.sfx) recordSfxEvent(tl, at, opts.sfx, opts.gain || 0.21);
            return g;
        },

        createLightRays(parent, tl, opts = {}) {
            if (!isDomParent(parent) || !tl) return null;
            const cx = Number(opts.cx ?? 540);
            const cy = Number(opts.cy ?? 180);
            const count = Math.max(4, Math.min(14, Number(opts.count ?? 7)));
            const radius = Number(opts.radius ?? 1450);
            const color = String(opts.color || '#fef08a');
            const at = Number(opts.at ?? 0);
            const dur = Number(opts.duration ?? 8.0);
            const g = Kantor2D.svgEl('g', {
                transform: `translate(${cx} ${cy})`,
                opacity: String(opts.opacity ?? 0.22),
                'pointer-events': 'none',
            }, parent);
            for (let i = 0; i < count; i += 1) {
                const a1 = (i / count) * Math.PI * 2;
                const a2 = a1 + (Math.PI / count) * 0.52;
                const x1 = Math.cos(a1) * radius;
                const y1 = Math.sin(a1) * radius;
                const x2 = Math.cos(a2) * radius;
                const y2 = Math.sin(a2) * radius;
                Kantor2D.svgEl('polygon', { points: `0,0 ${x1.toFixed(1)},${y1.toFixed(1)} ${x2.toFixed(1)},${y2.toFixed(1)}`, fill: color }, g);
            }
            const proxy = { rot: 0 };
            tl.fromTo(
                proxy,
                { rot: 0 },
                {
                    rot: Number(opts.rotateDeg ?? 28),
                    duration: dur,
                    ease: 'none',
                    immediateRender: false,
                    onUpdate: () => g.setAttribute('transform', `translate(${cx} ${cy}) rotate(${proxy.rot.toFixed(2)})`),
                },
                at
            );
            return g;
        },

        // --- 2D PETA EDITORIAL ATLAS KIT (Vox / Johnny Harris 2.5D Clarity) ---
        createAtlasBackdrop(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const w = Number(opts.width ?? 1080);
            const h = Number(opts.height ?? 1920);
            const gridStep = Math.max(60, Number(opts.gridStep ?? 120));
            const oceanTop = String(opts.oceanTop || '#C4D9E4');
            const oceanMid = String(opts.oceanMid || '#A7C3D4');
            const oceanBot = String(opts.oceanBottom || '#8BAEC3');
            const uid = 'ka-atlas-' + Math.floor(Math.random() * 1e6);
            const g = Kantor2D.svgEl('g', { class: 'ka-atlas-backdrop', 'pointer-events': 'none' }, parent);

            const ownerSvg = parent.ownerSVGElement || (parent.tagName && parent.tagName.toLowerCase() === 'svg' ? parent : null);
            if (ownerSvg) {
                let defs = ownerSvg.querySelector('defs');
                if (!defs) {
                    defs = Kantor2D.svgEl('defs', {}, ownerSvg);
                }
                const lg = Kantor2D.svgEl('linearGradient', { id: uid + '-ocean', x1: '0%', y1: '0%', x2: '0%', y2: '100%' }, defs);
                Kantor2D.svgEl('stop', { offset: '0%', 'stop-color': oceanTop }, lg);
                Kantor2D.svgEl('stop', { offset: '55%', 'stop-color': oceanMid }, lg);
                Kantor2D.svgEl('stop', { offset: '100%', 'stop-color': oceanBot }, lg);

                const rg = Kantor2D.svgEl('radialGradient', { id: uid + '-vig', cx: '50%', cy: '48%', r: '68%' }, defs);
                Kantor2D.svgEl('stop', { offset: '62%', 'stop-color': '#0F172A', 'stop-opacity': '0' }, rg);
                Kantor2D.svgEl('stop', { offset: '100%', 'stop-color': '#0F172A', 'stop-opacity': '0.18' }, rg);

                Kantor2D.svgEl('rect', { x: -160, y: -160, width: w + 320, height: h + 320, fill: `url(#${uid}-ocean)` }, g);
            } else {
                Kantor2D.svgEl('rect', { x: -160, y: -160, width: w + 320, height: h + 320, fill: oceanMid }, g);
            }

            // Latitude / Longitude graticule lines
            const gridG = Kantor2D.svgEl('g', { stroke: '#334E68', 'stroke-opacity': '0.14', 'stroke-width': '1.5' }, g);
            for (let x = 0; x <= w; x += gridStep) {
                Kantor2D.svgEl('line', { x1: x, y1: -120, x2: x, y2: h + 120 }, gridG);
            }
            for (let y = 0; y <= h; y += gridStep) {
                Kantor2D.svgEl('line', { x1: -120, y1: y, x2: w + 120, y2: y }, gridG);
            }

            if (opts.showCoords !== false) {
                const coordG = Kantor2D.svgEl('g', {
                    fill: '#1E3A5F',
                    'fill-opacity': '0.42',
                    'font-family': "'Plus Jakarta Sans', 'Inter', sans-serif",
                    'font-size': '15',
                    'font-weight': '600',
                    'letter-spacing': '0.06em',
                }, g);
                const lats = Array.isArray(opts.latLabels) ? opts.latLabels : ['5°LU', '0°', '5°LS', '10°LS'];
                lats.forEach((lbl, idx) => {
                    const ty = 340 + idx * 360;
                    if (ty < h - 220) {
                        const t = Kantor2D.svgEl('text', { x: 26, y: ty }, coordG);
                        t.textContent = lbl;
                    }
                });
            }

            // Editorial double map frame + subtle degree border ticks + vignette
            if (ownerSvg) {
                Kantor2D.svgEl('rect', { x: -160, y: -160, width: w + 320, height: h + 320, fill: `url(#${uid}-vig)` }, g);
            }
            Kantor2D.svgEl('rect', { x: 18, y: 18, width: w - 36, height: h - 36, fill: 'none', stroke: '#1E293B', 'stroke-opacity': '0.28', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('rect', { x: 25, y: 25, width: w - 50, height: h - 50, fill: 'none', stroke: '#1E293B', 'stroke-opacity': '0.14', 'stroke-width': '1' }, g);
            const tickG = Kantor2D.svgEl('g', { stroke: '#1E293B', 'stroke-opacity': '0.26', 'stroke-width': '1.2' }, g);
            for (let tx = 60; tx < w - 40; tx += 60) {
                Kantor2D.svgEl('line', { x1: tx, y1: 18, x2: tx, y2: 25 }, tickG);
                Kantor2D.svgEl('line', { x1: tx, y1: h - 25, x2: tx, y2: h - 18 }, tickG);
            }
            for (let ty = 60; ty < h - 40; ty += 60) {
                Kantor2D.svgEl('line', { x1: 18, y1: ty, x2: 25, y2: ty }, tickG);
                Kantor2D.svgEl('line', { x1: w - 25, y1: ty, x2: w - 18, y2: ty }, tickG);
            }
            return g;
        },

        createMapPin(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 960);
            const label = String(opts.label || '').trim();
            const sublabel = String(opts.sublabel || '').trim();
            const accent = String(opts.color || '#DC2626');
            const theme = String(opts.theme || 'dark'); // 'dark' | 'light'
            const side = String(opts.side || 'top'); // 'top' | 'right' | 'left' | 'bottom'
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})`, class: 'ka-map-pin' }, parent);

            // Radar pulse halo + crisp dot
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: 22, fill: accent, opacity: '0.22' }, g);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: 11, fill: accent, stroke: '#FFFFFF', 'stroke-width': '4' }, g);

            if (label !== '') {
                const fontSize = Number(opts.fontSize ?? 24);
                const subSize = Math.max(15, Math.round(fontSize * 0.68));
                const maxLen = Math.max(label.length, Math.ceil(sublabel.length * 0.72));
                const boxW = Math.max(130, Math.round(maxLen * fontSize * 0.62) + 42);
                const boxH = sublabel !== '' ? Math.round(fontSize * 2.55) : Math.round(fontSize * 1.85);
                let bx = -boxW / 2;
                let by = -boxH - 28;
                let lx = 0;
                let ly = -28;
                if (side === 'right') { bx = 28; by = -boxH / 2; lx = 28; ly = 0; }
                else if (side === 'left') { bx = -boxW - 28; by = -boxH / 2; lx = -28; ly = 0; }
                else if (side === 'bottom') { bx = -boxW / 2; by = 28; lx = 0; ly = 28; }

                Kantor2D.svgEl('line', { x1: 0, y1: 0, x2: lx, y2: ly, stroke: theme === 'dark' ? '#0F172A' : '#334155', 'stroke-width': '3' }, g);
                Kantor2D.svgEl('rect', {
                    x: bx, y: by, width: boxW, height: boxH, rx: 12,
                    fill: theme === 'dark' ? '#0F172A' : '#FFFDF7',
                    stroke: accent, 'stroke-width': '3',
                }, g);
                const t1 = Kantor2D.svgEl('text', {
                    x: bx + boxW / 2,
                    y: by + (sublabel !== '' ? fontSize + 12 : boxH / 2 + fontSize * 0.34),
                    'text-anchor': 'middle',
                    fill: theme === 'dark' ? '#F8FAFC' : '#0F172A',
                    'font-family': "'Plus Jakarta Sans', 'Inter', sans-serif",
                    'font-size': String(fontSize),
                    'font-weight': '800',
                    'letter-spacing': '0.02em',
                }, g);
                t1.textContent = label;
                if (sublabel !== '') {
                    const t2 = Kantor2D.svgEl('text', {
                        x: bx + boxW / 2,
                        y: by + fontSize + subSize + 20,
                        'text-anchor': 'middle',
                        fill: theme === 'dark' ? '#CBD5E1' : '#475569',
                        'font-family': "'Plus Jakarta Sans', 'Inter', sans-serif",
                        'font-size': String(subSize),
                        'font-weight': '600',
                    }, g);
                    t2.textContent = sublabel;
                }
            }
            return g;
        },

        createAnimatedRoute(parent, tl, opts = {}) {
            if (!isDomParent(parent)) return null;
            const d = String(opts.d || '');
            if (!d) return null;
            const color = String(opts.color || '#DC2626');
            const width = Number(opts.width ?? 7.5);
            const at = Number(opts.at ?? 0.3);
            const dur = Number(opts.duration ?? 2.0);
            const g = Kantor2D.svgEl('g', { class: 'ka-map-route' }, parent);

            const halo = Kantor2D.svgEl('path', {
                d, fill: 'none', stroke: '#FFFFFF', 'stroke-width': String(width + 5),
                'stroke-linecap': 'round', 'stroke-linejoin': 'round', opacity: '0.88',
            }, g);
            const line = Kantor2D.svgEl('path', {
                d, fill: 'none', stroke: color, 'stroke-width': String(width),
                'stroke-linecap': 'round', 'stroke-linejoin': 'round',
            }, g);
            if (opts.dashed) {
                line.setAttribute('stroke-dasharray', String(opts.dashPattern || '18 12'));
            }
            if (tl) {
                let totalLen = 900;
                try { if (typeof line.getTotalLength === 'function') totalLen = Math.max(40, line.getTotalLength()); } catch (_) {}
                if (!opts.dashed) {
                    halo.setAttribute('stroke-dasharray', String(totalLen));
                    halo.setAttribute('stroke-dashoffset', String(totalLen));
                    line.setAttribute('stroke-dasharray', String(totalLen));
                    line.setAttribute('stroke-dashoffset', String(totalLen));
                    tl.to([halo, line], { strokeDashoffset: 0, duration: dur, ease: opts.ease || 'power2.inOut' }, at);
                } else {
                    tl.fromTo(g, { opacity: 0 }, { opacity: 1, duration: Math.min(0.6, dur), ease: 'power1.out' }, at);
                }
            }
            return g;
        },

        createCompassRose(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 950);
            const y = Number(opts.y ?? 255);
            const r = Number(opts.r ?? 46);
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})`, class: 'ka-compass-rose' }, parent);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r, fill: '#FFFDF7', 'fill-opacity': '0.9', stroke: '#1E293B', 'stroke-width': '3' }, g);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: r * 0.84, fill: 'none', stroke: '#94A3B8', 'stroke-width': '1.5', 'stroke-dasharray': '4 4' }, g);
            Kantor2D.svgEl('polygon', { points: `0,${-r * 0.72} ${r * 0.16},0 0,${r * 0.1} ${-r * 0.16},0`, fill: '#DC2626' }, g);
            Kantor2D.svgEl('polygon', { points: `0,${r * 0.72} ${r * 0.16},0 0,${-r * 0.1} ${-r * 0.16},0`, fill: '#334155' }, g);
            Kantor2D.svgEl('circle', { cx: 0, cy: 0, r: r * 0.1, fill: '#F59E0B', stroke: '#1E293B', 'stroke-width': '2' }, g);
            const u = Kantor2D.svgEl('text', { x: 0, y: -r * 0.76 - 2, 'text-anchor': 'middle', fill: '#DC2626', 'font-size': '14', 'font-weight': '800', 'font-family': 'sans-serif' }, g);
            u.textContent = 'U';
            return g;
        },

        createScaleBar(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 82);
            const y = Number(opts.y ?? 1440);
            const label = String(opts.label || '0     250     500 KM');
            const w = Math.max(Number(opts.width ?? 230), Math.ceil(label.length * 9.5) + 20);
            const g = Kantor2D.svgEl('g', { transform: `translate(${x} ${y})`, class: 'ka-scale-bar' }, parent);
            Kantor2D.svgEl('rect', { x: -12, y: -28, width: w + 24, height: 48, rx: 8, fill: '#FFFDF7', 'fill-opacity': '0.9', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('rect', { x: 0, y: 0, width: w / 2, height: 10, fill: '#0F172A' }, g);
            Kantor2D.svgEl('rect', { x: w / 2, y: 0, width: w / 2, height: 10, fill: '#FFFFFF', stroke: '#0F172A', 'stroke-width': '2' }, g);
            const t = Kantor2D.svgEl('text', { x: 0, y: -8, fill: '#0F172A', 'font-size': '14', 'font-weight': '700', 'font-family': "'Plus Jakarta Sans', sans-serif" }, g);
            t.textContent = label;
            return g;
        },

        // Accurate geographic coastlines (normalized Nusantara equirectangular coordinates, 1000x1000 local space)
        // Eliminates oval/baguette/sausage island approximations & renders 5-layer editorial cartography automatically.
        GEO_COASTLINES: {
                  "sumatra": {
                            "d": "M 137,321.7 L 145.7,338 L 143.6,351.4 L 141.1,350.1 L 139.3,342.6 L 135.4,338.7 L 133.5,330.8 L 129.2,323 L 132.5,323.3 L 134.7,319.4 L 137,321.7 Z M 169.6,427.7 L 167.8,427.7 L 163.2,422.2 L 158.7,408.8 L 160.3,401.3 L 165.1,400.6 L 169,416.6 L 171.7,422.8 L 171.7,426.4 L 169.6,427.7 Z M 117.8,199 L 127.1,197.7 L 138.3,199.7 L 145.3,210.5 L 147.1,217.6 L 151.9,225.5 L 151.7,233 L 153.1,236.2 L 159.9,241.5 L 162.2,247 L 180.6,265.9 L 196.1,298.2 L 203.1,306 L 202,296.6 L 206.2,295.9 L 211.1,304.1 L 214.6,314.5 L 220.6,316.8 L 226.6,325.3 L 228.9,336.4 L 232.2,342.3 L 235.7,345.2 L 241.1,346.2 L 244.6,350.7 L 245.4,353.7 L 244.2,356 L 235.3,362.5 L 241.9,360.5 L 250.6,353 L 253.4,354 L 257,360.2 L 259.4,368 L 252.4,375.9 L 252,381.4 L 253.9,385 L 252.6,388.6 L 254.3,394.1 L 258,398.7 L 270.8,404.6 L 273.3,429 L 274.5,432.3 L 279.9,437.8 L 279.5,442.4 L 276.1,448.9 L 276.1,454.1 L 282.3,447 L 290.6,447.3 L 294.1,450.9 L 303.4,472.7 L 299.1,487.4 L 300.9,494.6 L 298.9,505.4 L 300.1,533.1 L 298.8,554.9 L 297.4,559.5 L 294.9,558.9 L 289.6,550.7 L 284.4,557.2 L 275.9,549.7 L 276.6,561.8 L 275.1,562.4 L 260.2,535.4 L 235.1,505 L 227.2,487.1 L 216.5,473.1 L 211.3,458.7 L 207.6,454.1 L 203.1,443 L 202.5,432.9 L 195.4,412.1 L 191.5,395.7 L 183.1,379.8 L 179.5,368 L 169.6,358.2 L 162.6,320.7 L 158.7,308.7 L 147.3,296.6 L 141.3,292.7 L 139.1,276.7 L 135.2,272.4 L 127.1,252.9 L 123.8,248.6 L 116.8,245 L 98.6,214.4 L 93,197.4 L 93.1,189.6 L 96.6,186 L 101.1,186.7 L 110.8,197.1 L 117.8,199 Z M 219,301.8 L 220.2,306.4 L 219.2,311.3 L 215,313.2 L 213,307.7 L 213.2,303.8 L 217.7,300.2 L 219,301.8 Z M 233,337.4 L 232,338.3 L 230.1,334.4 L 229.7,324 L 233.2,329.5 L 233,337.4 Z M 234.2,322 L 234.4,326.3 L 226.2,320.7 L 225,317.1 L 233.8,320.4 L 234.2,322 Z M 244.6,345.2 L 244.2,346.5 L 234.2,341.6 L 234.5,334.1 L 235.3,332.8 L 244.1,341.6 L 244.6,345.2 Z M 247.3,341.3 L 245.8,341.9 L 241.9,337 L 238.2,335.4 L 238.8,331.8 L 244.1,334.7 L 247.3,341.3 Z M 249.5,352 L 246.8,351.7 L 247.7,346.8 L 248.7,346.8 L 249.5,352 Z M 252.8,348.1 L 250.6,344.2 L 251.6,341.3 L 253.8,346.2 L 252.8,348.1 Z M 263.8,331.2 L 266.2,331.5 L 264.6,337.4 L 262.1,334.7 L 263.8,331.2 Z M 274.9,329.9 L 276.3,335.4 L 274.7,342.6 L 273.1,341.9 L 272,335.4 L 268.3,336.7 L 268.3,333.8 L 270.4,331.2 L 274.9,329.9 Z M 278.6,375.5 L 279.7,374.2 L 282.8,378.8 L 281.1,380.1 L 277,376.5 L 274.3,377.8 L 272.2,375.9 L 273.9,369 L 278.6,375.5 Z M 272.6,380.4 L 274.9,385 L 273.3,389.2 L 271.4,388.6 L 270.4,391.2 L 268.5,384.7 L 272.6,380.4 Z M 258.4,381.1 L 253,381.4 L 254.7,377.2 L 258,378.8 L 258.4,381.1 Z M 231.8,548.4 L 230.3,548.4 L 226.8,543.2 L 228.5,542.2 L 231.8,544.8 L 231.8,548.4 Z M 194,473.4 L 194.8,478.3 L 189.9,467.2 L 189.7,460.7 L 194.6,467.5 L 194,473.4 Z M 189.9,459 L 188.4,461.6 L 186.1,461.6 L 185.3,454.8 L 186.1,451.5 L 189.9,459 Z M 182.8,446 L 178.3,443.4 L 176.9,440.1 L 177.5,435.9 L 179.8,436.9 L 182.8,446 Z M 156,386.9 L 154.8,388.6 L 153.1,386.9 L 155.4,377.2 L 153.3,369.7 L 155.2,370.3 L 157.7,378.1 L 156,386.9 Z M 117.2,292.7 L 104.6,283.2 L 102.8,277.3 L 104.6,274.4 L 106.3,275.4 L 116.4,287.8 L 117.2,292.7 Z M 297.6,276.4 L 296.2,269.8 L 299.1,272.4 L 297.6,276.4 Z",
                            "mountains": [
                                      [
                                                119.9,
                                                229.4
                                      ],
                                      [
                                                141.3,
                                                265.3
                                      ],
                                      [
                                                164.5,
                                                310.9
                                      ],
                                      [
                                                182,
                                                356.6
                                      ],
                                      [
                                                199.4,
                                                399
                                      ],
                                      [
                                                216.9,
                                                441.4
                                      ],
                                      [
                                                238.2,
                                                483.8
                                      ],
                                      [
                                                261.5,
                                                523
                                      ]
                            ],
                            "rivers": [
                                      "M 170.3,317.5 Q 209.1,333.8 236.3,346.8",
                                      "M 195.6,386 Q 224.7,382.7 251.8,376.2",
                                      "M 230.5,451.2 Q 259.6,461 280.9,447.9"
                            ],
                            "lake": {
                                      "cx": 163.6,
                                      "cy": 284.8,
                                      "rx": 7,
                                      "ry": 3.5,
                                      "rot": 45
                            }
                  },
                  "malaya": {
                            "d": "M 188.2,159.6 L 190.1,151.4 L 192.7,156 L 200.6,158.9 L 202.7,165.8 L 206.2,166.1 L 206.8,175.2 L 204.9,181.4 L 207.4,185.7 L 210.3,180.8 L 216.1,176.9 L 218.4,181.1 L 220.6,181.1 L 225.8,170.7 L 226.6,166.1 L 230.1,167.4 L 234.9,178.5 L 246,193.2 L 252.2,211.4 L 252.8,217.3 L 253.2,226.4 L 251,246.7 L 252.8,254.8 L 252.6,274.1 L 254.5,279.3 L 259.8,285.5 L 267.7,313.5 L 269.1,321.4 L 268.3,324.3 L 265.6,323.7 L 263.1,316.8 L 263.3,322 L 257.4,322.4 L 253.4,326.3 L 251,319.1 L 238.8,309 L 220.4,285.8 L 215.3,282.2 L 211.1,275.4 L 212,271.5 L 211.1,263.6 L 199.8,240.1 L 201.4,238.5 L 197.9,227.1 L 197.9,218 L 192.7,187.3 L 192.5,174.6 L 188.2,159.6 Z M 267.7,280.6 L 266,279.3 L 266.9,276 L 267.7,280.6 Z M 191.5,196.8 L 189.5,197.4 L 190.5,191.2 L 192.5,193.2 L 191.5,196.8 Z M 183,158.6 L 184.3,162.2 L 180.8,165.4 L 179.1,160.2 L 183,158.6 Z M 211.5,272.1 L 210.5,272.8 L 211.3,269.5 L 211.5,272.1 Z",
                            "mountains": [
                                      [
                                                213,
                                                200
                                      ],
                                      [
                                                216.9,
                                                232.6
                                      ],
                                      [
                                                224.7,
                                                265.3
                                      ]
                            ],
                            "rivers": [
                                      "M 220.8,239.2 Q 238.2,252.2 251.8,255.5"
                            ]
                  },
                  "singapura": {
                            "d": "M 262.9,326.3 L 260,328.2 L 256.7,326.3 L 257.6,323.3 L 260,322.4 L 263.4,325 L 262.9,326.3 Z",
                            "mountains": [],
                            "rivers": []
                  },
                  "bangka_belitung": {
                            "d": "M 303,424.1 L 309.2,449.9 L 318.1,453.5 L 315.4,457.7 L 314.1,464.3 L 315.2,469.8 L 302.2,462 L 300.5,455.8 L 301.1,450.9 L 299.5,448.6 L 298.2,440.8 L 293.5,437.5 L 289.4,438.8 L 285.4,436.2 L 286.5,432.3 L 290,428.7 L 290,423.8 L 291.8,420.9 L 294.1,419.6 L 296.4,426.1 L 297.4,423.8 L 296.8,419.6 L 300.5,418.6 L 302.8,421.5 L 303,424.1 Z M 345.1,467.5 L 344.3,472.1 L 342.2,475 L 338.3,470.4 L 337.5,472.7 L 333.5,474.4 L 334.1,471.4 L 332.5,464.9 L 334.6,453.5 L 337.9,452.2 L 345.3,457.7 L 346.7,462 L 345.1,467.5 Z",
                            "mountains": [],
                            "rivers": []
                  },
                  "jawa": {
                            "d": "M 328.8,565.7 L 330.8,569.3 L 334.6,572.6 L 343.8,575.2 L 346.7,573.9 L 351.1,580.7 L 352.7,589.2 L 356.2,591.8 L 366.3,593.8 L 370.1,591.8 L 378.7,595.4 L 383.7,594.4 L 388.2,596.4 L 391.1,591.8 L 393.4,582.3 L 396.1,579.1 L 399.2,580.4 L 402.7,587.9 L 409.7,586.6 L 413.6,590.5 L 418.4,591.8 L 421.3,595.1 L 429.1,595.7 L 431.2,605.2 L 433.9,607.8 L 433.9,615.9 L 438.2,619.5 L 442.9,621.5 L 447.7,621.5 L 458.8,618.5 L 465.4,623.8 L 465.9,630.6 L 465,644 L 466.1,648.9 L 469.1,654.4 L 468.7,655.7 L 466.3,654.8 L 462.8,650.8 L 456.3,649.2 L 442.9,640.1 L 431.8,644 L 420.8,641.1 L 409.1,640.4 L 391.7,635.5 L 380.6,627 L 365.9,621.2 L 355.4,619.9 L 352.1,621.2 L 349.8,624.1 L 339.5,621.5 L 332.3,615.6 L 327.3,613.3 L 311,610.1 L 310.4,605.8 L 312.3,599.6 L 306.1,595.7 L 299.1,593.1 L 287.9,592.8 L 287.5,590.8 L 289.4,587.2 L 291.8,591.1 L 294.1,587.2 L 295.6,580.7 L 296.6,581.7 L 298.2,580.4 L 299.7,569.3 L 303.6,562.4 L 318.3,568.6 L 321.8,565.7 L 322.6,562.1 L 328.8,565.7 Z",
                            "mountains": [
                                      [
                                                319.7,
                                                591.5
                                      ],
                                      [
                                                337.2,
                                                602.9
                                      ],
                                      [
                                                364.3,
                                                606.1
                                      ],
                                      [
                                                387.6,
                                                612.7
                                      ],
                                      [
                                                412.8,
                                                619.2
                                      ],
                                      [
                                                436.1,
                                                625.7
                                      ],
                                      [
                                                457.4,
                                                629
                                      ]
                            ],
                            "rivers": [
                                      "M 397.3,624.1 Q 414.7,607.8 430.3,594.7",
                                      "M 331.3,601.3 Q 329.4,581.7 323.6,565.4"
                            ]
                  },
                  "madura": {
                            "d": "M 454.5,601.3 L 450.6,601.6 L 447.1,605.2 L 440.5,605.2 L 433.4,602.6 L 432.8,600.3 L 435.5,594.7 L 457,593.8 L 459,597.7 L 455.3,599.6 L 454.5,601.3 Z",
                            "mountains": [],
                            "rivers": []
                  },
                  "bali": {
                            "d": "M 485.5,635.8 L 487.5,637.5 L 490.2,642.4 L 490.4,644 L 483.2,650.8 L 481.5,656.7 L 479.7,658.3 L 478.6,657.7 L 479.5,655.7 L 479.5,653.4 L 478,649.2 L 473.7,644.6 L 469.2,643 L 467.1,639.1 L 466.5,636.2 L 467.1,634.5 L 475.6,636.8 L 479.7,632.9 L 485.5,635.8 Z",
                            "mountains": [
                                      [
                                                485.5,
                                                641.7
                                      ]
                            ],
                            "rivers": []
                  },
                  "nusatenggara": {
                            "d": "M 683.4,635.2 L 682,640.7 L 680.7,639.4 L 682.2,636.5 L 682.8,635.5 L 683.4,635.2 Z M 672.1,679.9 L 670,670.1 L 672.7,669.4 L 673.7,664.5 L 672.7,663.2 L 669.6,664.9 L 669.2,661.3 L 674.3,651.8 L 686.5,646.6 L 702.2,645.6 L 709,641.1 L 715.4,644.3 L 707.8,654.1 L 703.2,656.1 L 697.5,661.9 L 678.7,672.4 L 672.1,679.9 Z M 652.2,674.3 L 659.9,669.4 L 659.3,673.3 L 656.8,677.3 L 653.1,676.9 L 652.2,674.3 Z M 508.6,650.5 L 506.1,657.4 L 507.7,659.6 L 503.6,661 L 493.9,657.7 L 493.5,656.4 L 493.7,654.8 L 497.8,655.1 L 497.4,645 L 504,637.1 L 510.2,641.7 L 508.6,650.5 Z M 705.7,619.9 L 705.9,622.1 L 701.4,624.4 L 699.3,629 L 692.3,626.7 L 686.3,630 L 687.1,624.7 L 689.6,619.5 L 694.4,621.2 L 702,616.6 L 705.7,619.9 Z M 662.4,635.2 L 663,637.1 L 665.9,635.8 L 671.7,636.5 L 673.1,637.5 L 673.3,641.4 L 659.9,645.3 L 658.8,644.3 L 658.2,643.3 L 659.7,640.4 L 658.9,638.8 L 659.7,636.5 L 662.4,635.2 Z M 627.7,650.5 L 621.7,654.4 L 614.3,655.1 L 605.8,660 L 604.6,657.4 L 601.1,657 L 599.6,660.6 L 596.9,659.6 L 594.9,661 L 584.5,656.7 L 580,657.4 L 576.1,656.1 L 572,658.7 L 570.1,653.4 L 571.5,644.3 L 573,645 L 580.6,639.1 L 585.6,638.4 L 601.9,649.5 L 612,645.6 L 618.8,651.2 L 621.7,649.2 L 623.3,644.6 L 629.1,640.4 L 630.4,637.8 L 627.3,636.8 L 629.1,633.6 L 630.4,633.9 L 631.6,635.5 L 632,641.4 L 628.3,646.3 L 629.1,648.9 L 627.7,650.5 Z M 574,675.6 L 578.1,679.9 L 579.4,684.4 L 583.5,685.1 L 588.9,694.6 L 589.9,697.2 L 587.4,702.7 L 582.3,705.3 L 578.6,703.7 L 574.8,699.8 L 572.4,694.9 L 566,688.4 L 555.9,686.4 L 553.6,680.2 L 557.9,675.6 L 566.2,674.7 L 569.9,675.6 L 572.6,673 L 574,675.6 Z M 539.7,641.1 L 540.6,642.4 L 544.5,639.4 L 546.8,639.7 L 548.8,644.3 L 549.5,641.4 L 553,640.4 L 554.2,641.7 L 555.2,648.9 L 556.9,652.5 L 554.4,655.1 L 552.5,653.4 L 549.5,654.4 L 551.3,657 L 550.7,658 L 548,657 L 544.3,658.7 L 542.8,657 L 542.4,652.5 L 537.5,658.7 L 529.8,660.6 L 525.5,663.6 L 519.7,664.2 L 516.8,666.5 L 511.5,663.6 L 511.3,652.5 L 512.3,647.9 L 518.7,642.7 L 522.6,644.6 L 526.7,644.6 L 531.3,653.8 L 534.4,654.4 L 536.9,651.8 L 539.1,651.8 L 539.5,649.9 L 536.9,645.9 L 534.6,645.6 L 531.5,641.7 L 530,637.1 L 530.3,635.5 L 533.4,633.6 L 537.3,634.5 L 539.7,641.1 Z M 669.2,661.3 L 669.6,664.9 L 672.7,663.2 L 673.7,664.5 L 672.7,669.4 L 670,670.1 L 672.1,679.9 L 670,685.1 L 659.7,700.7 L 654.7,701.7 L 648.7,706.9 L 644.6,706 L 643.8,703 L 645.9,698.5 L 643.4,694.9 L 645.8,683.5 L 652.2,674.3 L 653.1,676.9 L 657.6,676.6 L 659.3,673.3 L 659.9,669.4 L 664,667.1 L 669.2,661.3 Z M 631,725.5 L 628.7,725.2 L 629.1,720.6 L 633.1,718.7 L 639.2,711.2 L 640.1,717.1 L 636.3,722.3 L 631,725.5 Z M 657,641.4 L 654.3,647.9 L 652.7,648.6 L 651.8,645 L 650,645.3 L 650.8,642 L 652.7,641.1 L 653.5,642.4 L 656,637.1 L 657.2,638.1 L 657,641.4 Z M 650,639.4 L 647.3,640.4 L 645.6,644.3 L 644.2,644.3 L 642.7,649.2 L 641.5,647.9 L 639.9,649.9 L 636.4,647.9 L 641.3,641.1 L 639.5,639.7 L 643.6,640.1 L 646.9,636.8 L 650,639.4 Z M 638.2,642 L 637.8,643.7 L 632.6,643.3 L 634.5,638.8 L 636.3,638.1 L 638.6,639.4 L 638.2,642 Z M 563.5,654.8 L 562,654.8 L 561.8,649.9 L 563.1,644.6 L 565.3,647.6 L 562.9,652.5 L 563.5,654.8 Z M 526.5,642.7 L 525.1,642 L 525.1,636.5 L 528.6,635.5 L 526.5,642.7 Z M 610.3,715.1 L 606.8,714.1 L 610.1,710.2 L 612.6,710.5 L 612.2,713.1 L 610.3,715.1 Z M 631.6,648.6 L 631,650.2 L 629.8,649.9 L 630,647.9 L 632.2,645.3 L 634.9,646.3 L 631.6,648.6 Z",
                            "mountains": [
                                      [
                                                504.9,
                                                644
                                      ],
                                      [
                                                535,
                                                638.8
                                      ],
                                      [
                                                593.2,
                                                651.8
                                      ],
                                      [
                                                680.5,
                                                658.3
                                      ]
                            ],
                            "rivers": []
                  },
                  "kalimantan": {
                            "d": "M 372.7,303.4 L 373.8,308 L 377.1,312.2 L 386.6,313.5 L 392.8,319.1 L 398.1,320.1 L 401.2,324 L 403.5,324 L 399.8,318.8 L 402.1,312.9 L 404.5,299.8 L 403.3,297.9 L 403.9,290.1 L 407.8,292 L 407.8,283.9 L 411.3,277.7 L 437.8,266.6 L 455.9,231.3 L 457,221.2 L 458.8,219.9 L 460.7,221.9 L 463.6,230.7 L 465.6,230.7 L 469.2,238.5 L 472.3,233.6 L 473.7,226.4 L 472,215.7 L 477.4,209.8 L 478.9,226.4 L 483,227.4 L 479.5,209.8 L 484.2,208.8 L 487.7,203.6 L 488.1,200.4 L 485.9,198.4 L 485,193.2 L 488.4,187 L 491.2,189.3 L 493.9,186.7 L 497.4,177.8 L 498.9,169.7 L 505.9,157 L 511.3,141.6 L 512.7,146.9 L 511.5,154 L 513.9,152.4 L 518.1,142.3 L 520.5,143.9 L 521.2,151.7 L 528.2,158.6 L 529,165.1 L 527.4,167.4 L 528,173.9 L 525.3,177.8 L 531.5,175.9 L 535,172.3 L 537.3,178.5 L 533.8,180.8 L 534.4,183.4 L 541.8,180.1 L 544.9,182.7 L 546.4,187.3 L 559.4,194.5 L 559.2,200 L 556.9,203.3 L 548,207.9 L 540,206.9 L 538.5,212.1 L 545.9,222.9 L 545.7,226.8 L 535.2,231 L 529.2,228.1 L 526.9,233.6 L 526.9,233.6 L 524.5,236.6 L 530.7,249.3 L 527.8,250.9 L 525.5,248 L 524.3,251.2 L 516.8,251.6 L 522.2,257.8 L 522.4,265.6 L 527.4,269.8 L 528,273.4 L 526.7,274.1 L 529.2,275.4 L 528,277.3 L 530.7,279.9 L 536.2,294 L 535.8,297.2 L 530.9,303.4 L 536.6,314.2 L 547.4,326.6 L 554.2,337.7 L 549.7,342.3 L 545.3,343.2 L 538.7,341.3 L 533.3,333.8 L 534.2,340.6 L 530,345.8 L 525.7,361.8 L 524.5,380.1 L 526.5,394.8 L 520.3,400 L 513.9,409.4 L 511.7,408.1 L 510.6,403.6 L 510.8,413 L 501.6,428 L 504.4,428 L 504.9,432.3 L 504.4,436.5 L 502.4,439.5 L 506.5,441.7 L 507.1,444.7 L 506.5,451.5 L 502.4,452.8 L 502.2,454.5 L 503.6,453.8 L 502.6,464.3 L 499.1,466.9 L 501.3,471.8 L 499.5,473.4 L 495.4,486.8 L 471,505.7 L 469.6,503.7 L 467.7,479.9 L 466.1,483.2 L 464,481.9 L 463.2,480.9 L 464,475.3 L 461.9,479.3 L 459,476.6 L 456.6,480.2 L 451.8,482.5 L 450.2,481.2 L 449.8,474 L 444.6,475.7 L 438.8,465.2 L 437.4,473.7 L 433.4,478 L 430.3,480.6 L 424.1,478 L 415.9,485.5 L 414.9,467.8 L 412.8,463.9 L 411.3,466.5 L 406.4,465.2 L 397.9,469.8 L 395.9,467.5 L 397.3,464.6 L 393.4,468.2 L 390.9,463.9 L 384.9,466.5 L 381.8,434.9 L 379.1,430.3 L 380.6,419.6 L 379.4,411.4 L 375.8,402.6 L 369.2,398 L 366.8,398.4 L 365.5,396.1 L 367.6,390.5 L 363.5,385.6 L 362.8,382.4 L 364.1,370 L 365.5,368.7 L 359.5,357.9 L 358.9,352.4 L 359.7,332.8 L 363,328.9 L 360.6,329.2 L 361.4,322.7 L 367.8,307 Z M 518.3,135.8 L 517.2,137.7 L 516.8,132.8 L 520.8,129.9 L 520.8,134.1 L 518.3,135.8 Z M 406.8,290.7 L 405.2,290.1 L 405.6,279.3 L 406.8,290.7 Z M 374.2,408.1 L 369.4,411.4 L 369.7,401.9 L 374.8,403.6 L 374.2,408.1 Z M 502,495.9 L 498,501.8 L 497.4,500.5 L 497.8,494.3 L 496.6,490.3 L 497.4,482.5 L 498.5,478.6 L 501.4,475.7 L 502,495.9 Z M 528.4,262.7 L 526.5,261 L 526.3,257.8 L 528.8,258.4 L 528.4,262.7 Z M 527.8,235.3 L 528.2,233.6 L 529.4,230.7 L 532.7,233 L 533.4,237.5 L 530,239.2 L 527.8,235.3 Z",
                            "borderD": "M 526.9,233.6 L 517.5,228.1 L 506.1,227.1 L 504.4,229.1 L 500.9,227.4 L 496.6,229.7 L 493.5,227.8 L 490,233 L 487.9,241.1 L 487.9,257.1 L 485.5,270.5 L 482.8,272.1 L 481.7,270.8 L 478.6,277 L 478.4,283.9 L 480.3,287.4 L 472.7,296.3 L 472.9,308 L 470.6,310.3 L 467.3,322.4 L 465,320.7 L 457.4,322 L 450,329.2 L 438.2,323 L 436.9,318.4 L 427.9,318.8 L 422.3,322.7 L 420.2,332.5 L 417.1,333.4 L 414.9,336.7 L 401.2,335.4 L 389.5,341.6 L 374.6,320.1 L 372.8,311.6 L 371.1,309.3 L 372.7,303.4",
                            "mountains": [
                                      [
                                                506.9,
                                                171.3
                                      ],
                                      [
                                                486.5,
                                                265.3
                                      ],
                                      [
                                                457.4,
                                                333.8
                                      ],
                                      [
                                                428.3,
                                                356.6
                                      ],
                                      [
                                                488.4,
                                                451.2
                                      ]
                            ],
                            "rivers": [
                                      "M 453.5,343.6 Q 408.9,363.1 364.3,372.9",
                                      "M 472.9,386 Q 467.1,434.9 467.1,477.3",
                                      "M 484.6,356.6 Q 505.9,376.2 523.4,386"
                            ]
                  },
                  "sulawesi": {
                            "d": "M 635.5,518.1 L 635.9,526.9 L 634.3,523.6 L 633,524.6 L 631.4,537.3 L 631.6,539 L 633,538 L 634.9,539.9 L 635.7,543.5 L 632.8,546.5 L 631.8,545.5 L 628.3,554.6 L 625,554.3 L 624,548.7 L 627.5,539.6 L 629.1,520.4 L 632.8,512.9 L 635.5,518.1 Z M 625,541.6 L 623.6,545.5 L 620.2,543.8 L 618.6,545.1 L 618,543.2 L 620.3,535 L 619,527.9 L 619.8,525.3 L 626.2,520.4 L 627.3,530.5 L 624.6,537.3 L 625,541.6 Z M 670.2,425.4 L 672.7,426.4 L 673.7,424.8 L 674.7,427.7 L 677,428.7 L 677,431 L 671,432.9 L 667.5,431.6 L 661.5,435.2 L 659.5,434.9 L 657.8,430.3 L 659.5,423.8 L 664.2,423.1 L 670.2,425.4 Z M 668.6,337 L 659.7,354.3 L 655.6,357.3 L 642.3,359.9 L 637.2,358.9 L 632,353.7 L 609.5,355.3 L 601.5,353.3 L 593.4,355.3 L 585,352.4 L 580.6,355 L 577.5,360.8 L 574,376.2 L 575,387.6 L 578.4,398 L 583.9,403.6 L 586.8,414.3 L 594,415.6 L 604.4,396.7 L 609.7,400.6 L 618,394.4 L 629.8,394.1 L 628.7,391.2 L 635.3,388.2 L 639.4,390.9 L 640.3,395.1 L 639.4,402.3 L 637.8,403.3 L 633,398 L 630,399 L 619,418.6 L 609.9,424.8 L 605.8,431.6 L 600.9,429.3 L 600.2,431 L 600,433.3 L 608.1,442.7 L 612.8,456.4 L 618.2,464.6 L 620.3,474 L 618.8,476.6 L 617.4,487.7 L 623.8,496.2 L 626,502.7 L 629.1,502.4 L 629.5,512.9 L 626.6,511.2 L 626.6,513.5 L 621.7,513.8 L 614.9,517.7 L 613.6,520.4 L 613.4,527.2 L 604.6,524.9 L 602.7,519.1 L 605.2,503.1 L 599.2,497.5 L 591.1,484.5 L 594.2,473.1 L 594.2,459.4 L 593,456.7 L 586.4,456.7 L 580.4,463.3 L 578.6,469.1 L 581.4,478.9 L 582.3,490.7 L 580.8,503.1 L 581.7,523.9 L 579.2,535.7 L 582.1,552 L 579.8,550.4 L 572.8,551.7 L 569.1,555.3 L 565.3,552.7 L 561.8,546.5 L 561.4,543.2 L 564.5,528.8 L 566.4,501.1 L 562.5,482.8 L 554.2,485.1 L 552.8,483.2 L 551.1,476.6 L 551.7,465.2 L 550.1,458.4 L 556.1,450.6 L 557.7,439.5 L 560.6,432.6 L 560.4,415.6 L 564.3,399.3 L 568.2,391.8 L 570.7,397.7 L 568.4,372.6 L 570.7,370.3 L 570.1,361.8 L 572,355 L 579,338 L 581.9,341.9 L 585.4,341.9 L 591.4,327.6 L 594.7,326.3 L 601.1,329.2 L 603.9,334.4 L 621.1,336.4 L 628.9,341.9 L 632.2,339 L 650,341.9 L 656.8,336.4 L 661.7,329.5 L 663,324.3 L 666.7,321.7 L 670.6,314.2 L 672.9,314.5 L 675.2,320.7 L 668.6,337 Z M 613.4,547.1 L 612.2,547.8 L 608.9,541.2 L 610.8,535 L 613.4,538 L 613.4,547.1 Z M 636.1,407.8 L 636.6,415 L 638.6,410.4 L 640.5,410.1 L 642.7,413.4 L 641.9,417 L 639.2,418.9 L 637.2,416.6 L 636.6,421.2 L 635.3,422.5 L 634.3,420.5 L 635.5,418.3 L 634.9,412.1 L 629.8,421.5 L 628.3,416.3 L 628.7,411.4 L 630.2,408.1 L 636.1,407.8 Z M 609.9,383 L 610.8,384.3 L 610.3,386 L 605.8,386.9 L 607.7,383 L 609.9,383 Z M 584.1,575.2 L 583.3,580.4 L 582.1,571.2 L 583.1,558.2 L 584.5,564.4 L 584.1,575.2 Z M 643.6,425.1 L 641.3,424.5 L 642.3,418.6 L 644,422.8 L 643.6,425.1 Z M 636.6,503.7 L 633.5,507.6 L 631.8,505 L 631.4,501.1 L 632.6,499.5 L 636.1,500.1 L 636.6,503.7 Z",
                            "mountains": [
                                      [
                                                665,
                                                330.5
                                      ],
                                      [
                                                597.1,
                                                343.6
                                      ],
                                      [
                                                568,
                                                447.9
                                      ],
                                      [
                                                604.8,
                                                464.3
                                      ],
                                      [
                                                571.9,
                                                526.2
                                      ]
                            ],
                            "rivers": []
                  },
                  "maluku": {
                            "d": "M 783.5,369.7 L 792.6,374.5 L 793.8,379.1 L 792.2,381.7 L 789.1,380.4 L 787.3,381.4 L 783.5,377.2 L 780.9,372.3 L 779.8,372.6 L 782.5,379.1 L 785.2,380.7 L 785.2,383.4 L 782.3,384 L 781.1,379.4 L 778.4,381.7 L 777.5,378.5 L 772.4,376.5 L 773.4,372.9 L 774.7,371.9 L 776.1,372.9 L 783.5,369.7 Z M 737.7,302.8 L 734.8,303.1 L 734,301.8 L 733.2,294.6 L 735.4,289.1 L 740.6,284.8 L 742.3,289.1 L 741,297.2 L 739.6,301.1 L 737.7,302.8 Z M 731.9,423.8 L 730.1,425.4 L 723.9,424.8 L 720.4,426.1 L 717.1,423.5 L 718.5,417 L 722.2,413 L 731.9,421.8 L 731.9,423.8 Z M 691.1,449.6 L 689.8,448.6 L 687.5,437.5 L 688.6,433.9 L 690,435.2 L 689.6,440.4 L 691.3,447 L 691.1,449.6 Z M 690.6,428 L 696.6,429 L 689.4,432.3 L 680.1,432.9 L 679.1,432.9 L 678.3,429.7 L 690.6,428 Z M 793.4,630.6 L 789.5,630.6 L 788.9,626.4 L 789.9,620.2 L 790.8,619.9 L 792.2,613.3 L 793.9,612 L 797.6,605.2 L 798,602.6 L 799.6,601.6 L 801.5,604.5 L 799.6,606.8 L 800.5,612.3 L 799.2,618.5 L 794.5,626.4 L 793.4,630.6 Z M 787.2,412.7 L 784.2,412.7 L 782.9,410.8 L 780.8,401 L 785.2,398.7 L 788.7,401.3 L 787.2,412.7 Z M 723.7,341.9 L 726.6,342.6 L 728.4,335.7 L 732.1,331.8 L 732.1,326.6 L 733.2,324 L 739.4,318.8 L 742.3,318.4 L 742.5,333.4 L 734.8,340.9 L 734,345.8 L 740.8,351.7 L 742.3,355.3 L 742.3,357.9 L 746.4,362.5 L 737.7,356.9 L 731.1,354.6 L 727.6,355.3 L 726.8,359.9 L 726.8,368 L 728.6,377.8 L 733.8,393.5 L 737.3,398.7 L 734.4,398 L 733.6,395.4 L 729.9,392.8 L 726.8,383.4 L 723,377.5 L 723.3,360.2 L 720.2,353.7 L 720,349.8 L 721.4,341.9 L 719.7,339.6 L 717.9,332.5 L 717.7,328.9 L 720,321.7 L 719.8,318.4 L 721.8,309.6 L 727,299.8 L 729.7,297.9 L 726.8,307.3 L 726.8,310 L 729.2,314.2 L 729.2,326.3 L 726.8,331.8 L 721.8,337.7 L 723.7,341.9 Z M 762.9,463.3 L 767.4,466.9 L 775.1,467.2 L 778.8,471.8 L 780.8,480.2 L 782.7,481.2 L 784.2,484.8 L 783.5,495.6 L 768.1,482.8 L 764.7,478.3 L 758.3,478.3 L 758.4,481.5 L 757.5,482.2 L 747.8,478.3 L 747,475 L 744.5,476 L 741.4,481.5 L 739.1,482.2 L 737.1,481.2 L 734.4,475.3 L 731.5,472.7 L 730.5,473.4 L 729.5,478.6 L 727,483.8 L 727.6,478.6 L 726.6,474.7 L 732.8,463.3 L 748.2,462 L 749.5,462.3 L 750.7,465.6 L 756.7,460.7 L 762.9,463.3 Z M 706.9,470.4 L 710.2,473.1 L 714,480.2 L 714,488.1 L 703.6,494.3 L 694.4,487.4 L 691.3,481.2 L 690.8,473.1 L 691.9,471.1 L 694.4,472.4 L 700.8,469.8 L 706.9,470.4 Z M 714.4,386 L 711.9,386.6 L 712.1,378.8 L 715.2,378.8 L 714.4,380.1 L 715,382.4 L 714.4,386 Z M 720.6,380.1 L 722.8,385 L 721.4,389.6 L 722.4,392.2 L 725.9,393.1 L 726.6,396.1 L 725.9,397.4 L 724.3,398.4 L 721.6,394.8 L 718.5,396.1 L 718.7,390.5 L 715.4,386 L 715.8,380.7 L 716.7,380.4 L 718.3,383 L 719.1,380.7 L 720.6,380.1 Z M 734.2,489.4 L 732.7,491.7 L 731.7,491.3 L 731.9,489.7 L 728.6,492.6 L 727.6,491.7 L 727.6,489.7 L 729.4,487.1 L 735.4,484.5 L 734.2,489.4 Z M 784.4,641.1 L 782.9,642 L 787.5,633.6 L 790.6,634.9 L 785.4,638.8 L 784.4,641.1 Z M 764.7,629 L 763.5,632.2 L 762.1,631.9 L 759.8,628 L 760.2,624.1 L 764.1,624.7 L 764.7,629 Z M 725.5,633.9 L 730.9,634.9 L 731.3,636.2 L 729.4,639.1 L 725.5,636.8 L 725.5,633.9 Z M 774.5,424.8 L 775.9,428.4 L 775.1,431.6 L 775.9,433.9 L 772.6,436.5 L 765.6,434.6 L 762.7,430.7 L 767.6,427.1 L 774.5,424.8 Z M 785.4,395.1 L 783.9,397.7 L 775.5,399.7 L 777.3,396.7 L 783.5,396.1 L 783.5,394.4 L 785.4,395.1 Z M 715.4,395.1 L 712.7,394.4 L 713.6,389.9 L 714.6,389.9 L 715.4,395.1 Z",
                            "mountains": [
                                      [
                                                725.1,
                                                333.8
                                      ],
                                      [
                                                752.2,
                                                467.5
                                      ]
                            ],
                            "rivers": []
                  },
                  "papua": {
                            "d": "M 980.7,667.1 L 980.7,595.1 L 978.4,589.5 L 980.7,576.8 L 980.5,454.8 L 983.3,454.8 L 1011.2,474 L 1029.8,481.5 L 1041.6,494.3 L 1048.6,494.6 L 1060.5,511.6 L 1065.3,512.5 L 1073.6,526.9 L 1073.3,545.8 L 1098.1,562.8 L 1107.6,566 L 1113,575.5 L 1113.8,586.9 L 1099.8,588.9 L 1096.7,592.4 L 1101.2,610.4 L 1111.7,626.7 L 1119.4,633.9 L 1121.4,647.3 L 1125.6,653.4 L 1128.1,664.9 L 1140.2,664.2 L 1141.3,679.5 L 1155.9,685.7 L 1151,689.7 L 1153.2,696.2 L 1162.7,702.1 L 1172.2,703.7 L 1163.6,706.9 L 1168.3,712.8 L 1161.9,717.1 L 1156.1,714.8 L 1150.8,707.3 L 1112.4,698.1 L 1097.9,676 L 1096.1,671.4 L 1096.7,665.2 L 1094.6,666.2 L 1090.3,661.6 L 1079.7,634.2 L 1057.2,623.4 L 1056,618.5 L 1049.2,616.6 L 1047.7,620.2 L 1042,622.8 L 1032.5,613 L 1038.1,629 L 1036.2,628.7 L 1036,631.6 L 1030,630.6 L 1031.7,637.1 L 1010.6,641.1 L 1007.3,636.2 L 1004.6,637.1 L 1006.9,637.1 L 1009.6,642.7 L 1016,641.7 L 1022,645.9 L 1027.3,655.4 L 1027.1,661.9 L 1013.1,674 L 1005,668.8 L 983.6,670.4 L 980.7,667.1 Z M 872.1,390.9 L 882,393.5 L 891.3,405.2 L 887.4,409.1 L 882.4,408.1 L 879.3,396.4 L 877.2,398.4 L 873.1,394.8 L 872.1,390.9 Z M 873.9,421.5 L 898.1,426.1 L 901.4,428.4 L 888.6,431.3 L 874.2,424.1 L 873.9,421.5 Z M 859.9,555.9 L 859.9,570.9 L 857.8,577.4 L 853.9,576.1 L 848.3,567.3 L 851.2,565.7 L 851.9,559.8 L 849.2,555.9 L 851.9,555.9 L 855.2,547.1 L 857.4,547.1 L 859.9,555.9 Z M 855.8,579.7 L 851.6,593.1 L 849.2,595.1 L 847.1,592.4 L 847.5,580.7 L 849,581 L 847.7,579.4 L 847.5,571.6 L 855.8,579.7 Z M 933.2,639.4 L 928.8,644 L 916.1,643.3 L 919.6,628.3 L 924.5,616.6 L 928.8,612.3 L 937.9,610.7 L 942.1,620.8 L 938.3,632.6 L 933.2,639.4 Z M 980.5,454.8 L 980.7,576.8 L 978.4,589.5 L 980.7,595.1 L 980.7,667.1 L 961.7,637.1 L 964.1,628 L 960.6,633.9 L 949.7,636.8 L 947.8,634.2 L 947.2,630 L 946,633.6 L 940.2,638.4 L 939.6,635.2 L 941,627.7 L 944.1,617.2 L 937.5,606.1 L 945.8,604.2 L 939.2,602.6 L 934.6,596 L 939.8,593.4 L 931.5,576.5 L 928.8,563.7 L 930.3,560.2 L 926.8,559.2 L 929.5,554.9 L 924.7,555.9 L 924.1,548.1 L 909,531.1 L 907.4,532.4 L 896.2,526.9 L 883.8,517.4 L 868.4,514.8 L 859.9,506.7 L 858.5,502.7 L 859.1,498.5 L 862.6,498.2 L 850.6,498.5 L 848.3,493.6 L 844.8,494.3 L 839.1,483.2 L 839.5,475.7 L 842.2,469.1 L 839.5,470.4 L 838.6,479.3 L 836,480.9 L 836.4,484.5 L 834.1,491.3 L 833.7,496.9 L 830.8,502.1 L 824.4,502.1 L 821.1,490.3 L 823.4,485.5 L 821.1,477 L 813.3,466.5 L 807.5,464.6 L 806,460.7 L 811,457.1 L 820.5,460.7 L 826.5,450.9 L 829.6,449.2 L 839.5,455.1 L 840.5,449.6 L 843.6,447.6 L 843.4,444.7 L 841.3,444.4 L 843.8,438.2 L 839.7,441.1 L 825.2,443.7 L 812.6,442.7 L 806.9,434.6 L 805.2,420.5 L 793,415 L 788.3,417 L 787.2,414.7 L 790.8,407.8 L 793,396.7 L 802.7,392.5 L 809.1,384.3 L 814.1,381.4 L 823.2,383.4 L 835.1,393.5 L 844.8,393.8 L 847.5,397.4 L 846.7,402.3 L 850.4,414 L 847.5,425.8 L 849,445 L 854.3,462 L 854.7,453.8 L 856.4,451.5 L 857.6,452.5 L 858.9,465.2 L 861.6,464.6 L 863.2,475.7 L 869.6,479.6 L 874.2,478.6 L 881.4,467.5 L 884.3,458.7 L 888.8,453.8 L 891.7,443.7 L 904.9,438.5 L 906.8,435.9 L 905.9,429.7 L 919.2,417.9 L 935.5,428 L 938.6,432.3 L 957.7,446.3 L 964.6,446.3 L 973.8,449.6 L 976.3,454.8 L 980.5,454.8 Z M 940.2,643.3 L 934.6,642.7 L 933.8,640.7 L 938.4,636.2 L 940.2,643.3 Z M 864,406.2 L 861.1,403.6 L 862.6,400.3 L 864.7,403.3 L 864,406.2 Z M 824.6,562.1 L 823,565 L 828.1,542.9 L 829.2,544.2 L 828.3,551.7 L 825.4,556.9 L 824.6,562.1 Z M 822.3,560.5 L 821.1,563.7 L 819.7,562.4 L 818.8,552.7 L 820.9,554.3 L 822.3,560.5 Z",
                            "mountains": [
                                      [
                                                829.8,
                                                405.5
                                      ],
                                      [
                                                907.4,
                                                502.7
                                      ],
                                      [
                                                938.4,
                                                508.3
                                      ],
                                      [
                                                965.6,
                                                514.8
                                      ]
                            ],
                            "rivers": [
                                      "M 932.6,493.6 Q 926.8,454.5 921,418.6"
                            ]
                  },
                  "china": {
                            "d": "M 685.3,689.9 L 683.4,700.5 L 676.7,688.4 L 675.6,674.3 L 685.6,653.4 L 691.7,649.6 L 695.5,654.3 L 689.6,681.6 L 685.3,689.9 Z M 541.1,706.8 L 526.6,699.6 L 525.4,691.7 L 528,687.5 L 517.6,685.4 L 511.3,679 L 506.7,682 L 504.9,686.9 L 498.8,687.2 L 496.6,691.1 L 493,687.5 L 491.6,690.4 L 489.5,687.8 L 486.3,692.5 L 480.3,687.9 L 476.6,693.6 L 471.9,691.9 L 469.8,695.5 L 472.2,701.9 L 471.9,712.2 L 466.5,711.2 L 464.9,703 L 459.6,707.4 L 454.7,707.2 L 452.1,698.9 L 443.8,697.1 L 447.6,684.8 L 440.4,681.3 L 438.4,671.4 L 440.1,667.2 L 426,670.4 L 427.7,665.5 L 425.7,659.4 L 428.9,650 L 438.2,640.8 L 438.1,614.8 L 434.2,615.1 L 432,606.2 L 427.1,600.7 L 423.4,605 L 411.9,602.1 L 415.2,596.8 L 413.6,592.4 L 410.3,594.4 L 412.8,589.4 L 409.2,586.3 L 402,592.5 L 393.5,588.4 L 384,597.2 L 378.4,598.8 L 370.6,610.1 L 364.3,612.4 L 360.5,612 L 360.6,609.5 L 356.5,607.1 L 353.7,608.8 L 341.3,603.9 L 336.7,607.4 L 330.2,618.6 L 328.6,615.6 L 329.7,610.3 L 327.2,606.9 L 316.1,611.2 L 305.1,606.8 L 302.7,609.4 L 299.8,606.5 L 298.2,609.7 L 294.7,604.1 L 288.5,603.5 L 288.9,599.4 L 284.9,599.8 L 278.6,594.5 L 277.2,589.8 L 271.5,590.4 L 254.4,573 L 247.6,572.8 L 244.1,577.4 L 234,569.3 L 233.5,566 L 226.2,563 L 222,556.7 L 217.9,558 L 217.8,548.2 L 214.1,539.3 L 217.5,538.5 L 219.9,542.2 L 223.2,540.1 L 222,529 L 218.6,524.9 L 217.8,516.4 L 220.1,512 L 212.9,507.4 L 210.2,494.9 L 199.7,493.8 L 193.7,488.6 L 189.6,489.8 L 186.6,486.2 L 185.9,477.1 L 169.6,469.7 L 177.9,465.9 L 175.4,462.7 L 174.8,450.6 L 168.6,446.6 L 163.3,447.4 L 161.4,434.6 L 164.5,432.7 L 165.4,425.7 L 174.7,421.3 L 175,418.9 L 182.3,416.7 L 184.1,421.6 L 191.2,421 L 197.7,410.8 L 211.1,409.9 L 217.9,402.6 L 234.5,395.3 L 233.6,385.8 L 237.8,382.8 L 236.2,380.2 L 240.6,378.4 L 235.7,364.1 L 237,354.2 L 230.4,352.3 L 250.6,345.1 L 259.7,348.5 L 260.7,344.1 L 257.4,342 L 265.4,317.2 L 284.8,322.7 L 292.5,319.2 L 294.5,316.3 L 292.9,306.2 L 294.8,300.2 L 304.3,296.9 L 308.6,288.3 L 318.2,287.3 L 317.5,291.6 L 321,294.2 L 320.1,296.6 L 331.9,304.9 L 336.7,304.5 L 345.9,309.8 L 353.4,323.9 L 353.5,334.7 L 349.7,342.4 L 352.2,347.4 L 381.4,351.4 L 394.5,360.3 L 401.6,361.4 L 401.4,365 L 413.1,385 L 469.5,387.8 L 476.9,393.5 L 494,399.7 L 502.8,397.8 L 502.8,401.1 L 508.1,402 L 527.9,391.6 L 556.3,389.3 L 568,384.3 L 574.7,375.6 L 584.9,370 L 579.1,360 L 584.6,349.5 L 603.9,354.1 L 614,344.5 L 626.4,343.5 L 632.1,339.2 L 636.1,330.9 L 644.6,329.8 L 645.8,326.3 L 661.3,323.8 L 672.7,325.1 L 670.9,317.8 L 657.6,305.2 L 649.5,305.1 L 644.8,310.3 L 638.3,306.9 L 628.8,309.6 L 624.6,303 L 627.6,301.2 L 627.9,296.1 L 637.4,277.3 L 650.6,282 L 666,273.5 L 667,270.4 L 664.9,268.4 L 674.9,250.3 L 682.4,242.8 L 681.4,235.6 L 674.7,233.3 L 685,224.9 L 714.1,220.8 L 736.6,228.5 L 744.2,238.8 L 750.7,257.9 L 755,263.8 L 755.3,269.3 L 758.1,271.4 L 757.6,277.6 L 762.6,281.1 L 779.2,283.9 L 785.2,290.2 L 790.8,291.9 L 793.7,299.8 L 792.8,304.6 L 795.8,309.6 L 812.1,309.3 L 819.5,303.3 L 832.1,299.3 L 836.2,301.2 L 835.2,304.6 L 837.2,309.3 L 830.8,315.6 L 827.4,331.5 L 820,343 L 819.1,348.5 L 817.2,350 L 805.2,345.4 L 795.6,352.7 L 798.6,364.6 L 798.6,375 L 796.5,382.3 L 789.4,384.9 L 791.2,387.3 L 783.6,380.8 L 781.4,389.1 L 777.7,389.3 L 772.8,395.3 L 763,396.1 L 765.8,401.9 L 764.3,405.2 L 748.7,400.1 L 740.4,412.6 L 728.2,419.3 L 721.4,427.5 L 705.5,432.4 L 687.5,445.4 L 686.4,442.7 L 692.7,439.8 L 694.3,435.5 L 688.3,435.5 L 688.2,433.1 L 699.1,418.7 L 694.4,411.6 L 687.2,412.6 L 679.5,422.8 L 667.4,430.1 L 662.9,438.7 L 649.6,439.5 L 647.1,446.2 L 648.2,450.3 L 652.1,453.9 L 662.4,456 L 664.1,461.2 L 662.5,466.8 L 664.3,468.8 L 671.5,469.5 L 677,461.5 L 682.4,459.2 L 692.3,464.8 L 703.7,465.7 L 700,474.4 L 695.5,472.4 L 683.1,477.4 L 684.2,479.7 L 681.2,485 L 676.1,483.9 L 677.4,487.3 L 667.8,497.6 L 665,504.4 L 677.1,513.2 L 683.8,532.2 L 683.7,537.6 L 689,541.1 L 694.7,550.4 L 692.7,552 L 679.9,546 L 674.5,548.6 L 682,547.9 L 692.5,558 L 694.9,564 L 683.2,572.7 L 676.4,574.3 L 679.7,573.4 L 681.1,576 L 688.1,573.4 L 697.1,579.9 L 690.8,585.9 L 695,583.6 L 695.9,585.7 L 695.4,591.2 L 693.2,589.2 L 690.2,591.2 L 692.6,593 L 690.4,598.6 L 691.9,603.9 L 686.9,603.3 L 682.4,608.2 L 680.9,617.3 L 675.1,628.5 L 669.6,626.7 L 672.8,633.6 L 668.2,637.9 L 664.6,636.8 L 669.9,638.7 L 669.9,647.9 L 665.1,647 L 666.3,650.3 L 662.9,650.6 L 662.1,654.9 L 659.1,656.2 L 659.3,659.6 L 650.3,661.9 L 652.7,665.2 L 645.1,675.2 L 640,674.3 L 635.1,684.9 L 624.4,688.4 L 621.1,686.9 L 617.2,689.9 L 615,687.9 L 613.9,691.3 L 607.9,691.6 L 602.5,682.6 L 600.4,685.5 L 602.8,696 L 598.4,698.1 L 597.7,696.1 L 596.6,700.2 L 592.2,702.7 L 590,699.6 L 589,703.3 L 585,701.6 L 569.9,711.3 L 568.1,709.3 L 565.3,715.4 L 569.2,721.8 L 567.4,725.3 L 562.3,724.2 L 559.8,715.7 L 562.8,707.2 L 558.8,704 L 557.4,707.2 L 553.4,707.8 L 553.6,705.5 L 546.8,700.8 L 547,704.9 L 541.1,706.8 Z M 573.4,729.8 L 574.7,734.8 L 564.4,753.2 L 558.3,756.7 L 549.2,751.8 L 548.7,740.7 L 555.4,731.5 L 570.1,730 L 570.8,727.5 L 573.4,729.8 Z",
                            "mountains": [
                                      [
                                                308.2,
                                                609.8
                                      ],
                                      [
                                                254,
                                                494.6
                                      ],
                                      [
                                                353.5,
                                                532.5
                                      ],
                                      [
                                                475.1,
                                                562.8
                                      ],
                                      [
                                                563.6,
                                                517.3
                                      ],
                                      [
                                                751.5,
                                                396
                                      ]
                            ],
                            "rivers": [
                                      "M 397.7,502.1 Q 508.3,487 652,459.7",
                                      "M 419.8,547.6 Q 541.5,570.4 690.7,556.7"
                            ]
                  },
                  "sebatik": {
                            "d": "M 282.5,472.3 L 304.1,416.3 L 345.7,371.5 L 402.8,337.9 L 464.5,319.2 L 526.2,341.6 L 572.5,378.9 L 628.1,408.8 L 680.5,442.4 L 714.5,476 L 726.8,520.8 L 711.4,554.4 L 689.8,580.5 L 702.1,617.9 L 733,658.9 L 742.2,711.2 L 714.5,759.7 L 674.3,789.6 L 618.8,800.8 L 560.2,789.6 L 510.8,748.5 L 464.5,696.3 L 424.4,651.5 L 375,621.6 L 331.8,591.7 L 301,546.9 L 285.5,505.9 L 282.5,472.3 Z M 237.7,728 L 288.6,685.1 L 344.2,677.6 L 390.5,714.9 L 402.8,778.4 L 362.7,826.9 L 294.8,834.4 L 242.3,789.6 L 237.7,728 Z",
                            "borderD": "M 260.9,500.8 L 739.1,500.8",
                            "mountains": [
                                      [
                                                484.6,
                                                517.1
                                      ],
                                      [
                                                546.3,
                                                546.9
                                      ],
                                      [
                                                422.9,
                                                448
                                      ]
                            ],
                            "rivers": [
                                      "M 492.3,550.7 Q 600.3,588 692.9,606.7",
                                      "M 461.4,513.3 Q 384.3,550.7 322.6,588"
                            ]
                  },
                  "sunda_strait": {
                            "d": "M 144.2,355.7 L 178.1,244.3 L 296.7,295.7 L 364.5,325.7 L 432.2,244.3 L 508.5,270 L 559.3,338.6 L 618.6,381.4 L 665.2,364.3 L 694.8,312.9 L 694.8,244.3 L 144.2,244.3 L 144.2,355.7 Z M 703.3,398.6 L 813.4,407.1 L 855.8,510 L 855.8,827.1 L 550.8,810 L 436.5,792.9 L 428,758.6 L 483.1,715.7 L 533.9,762.9 L 584.7,711.4 L 631.3,638.6 L 686.4,578.6 L 694.8,484.3 L 703.3,398.6 Z M 398.4,655.7 L 449.2,647.1 L 466.1,690 L 423.8,711.4 L 389.9,681.4 L 398.4,655.7 Z M 525.4,398.6 L 559.3,398.6 L 567.8,424.3 L 533.9,432.9 L 516.9,415.7 L 525.4,398.6 Z M 542.4,372.9 L 567.8,372.9 L 572,394.3 L 542.4,394.3 L 542.4,372.9 Z M 500,488.6 L 521.2,484.3 L 525.4,505.7 L 504.2,510 L 495.8,497.1 L 500,488.6 Z",
                            "mountains": [
                                      [
                                                593.2,
                                                338.6
                                      ],
                                      [
                                                508.5,
                                                497.1
                                      ],
                                      [
                                                745.6,
                                                497.1
                                      ]
                            ],
                            "rivers": [
                                      "M 775.3,561.4 Q 732.9,510 699.1,484.3"
                            ]
                  }
        },

        createGeoIsland(parent, regionOrPath, opts = {}) {
            if (!isDomParent(parent)) return null;
            const preset = typeof regionOrPath === 'string' && Kantor2D.GEO_COASTLINES[regionOrPath]
                ? Kantor2D.GEO_COASTLINES[regionOrPath]
                : { d: String(regionOrPath || ''), mountains: opts.mountains || [], rivers: opts.rivers || [] };
            if (!preset.d) return null;

            const uid = 'ka-geo-' + Math.floor(Math.random() * 1e6);
            const g = Kantor2D.svgEl('g', {
                class: 'ka-geo-island',
                transform: opts.transform || '',
            }, parent);

            const ownerSvg = parent.ownerSVGElement || (parent.tagName && parent.tagName.toLowerCase() === 'svg' ? parent : null);
            let landFill = opts.fill || '#F3EBD6';
            if (ownerSvg && !opts.fill) {
                let defs = ownerSvg.querySelector('defs');
                if (!defs) defs = Kantor2D.svgEl('defs', {}, ownerSvg);
                const lg = Kantor2D.svgEl('linearGradient', { id: uid + '-land', x1: '0%', y1: '0%', x2: '100%', y2: '100%' }, defs);
                Kantor2D.svgEl('stop', { offset: '0%', 'stop-color': '#F7F1E1' }, lg);
                Kantor2D.svgEl('stop', { offset: '55%', 'stop-color': '#EFE4CA' }, lg);
                Kantor2D.svgEl('stop', { offset: '100%', 'stop-color': '#E2D2B1' }, lg);
                landFill = `url(#${uid}-land)`;
            }

            // Layer 1: 3-tier coastal bathymetry shelf + delicate dashed continental shelf contour
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#DFEEF5', 'stroke-width': String(opts.shelfOuter ?? 28), 'stroke-linejoin': 'round', opacity: '0.42' }, g);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#C6DFEC', 'stroke-width': String(opts.shelfInner ?? 13), 'stroke-linejoin': 'round', opacity: '0.62' }, g);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#5C88A6', 'stroke-width': '1.2', 'stroke-dasharray': '5 5', 'stroke-linejoin': 'round', opacity: '0.32', transform: 'translate(0 0) scale(1)' }, g);

            // Layer 2: Soft 2.5D depth shadow
            Kantor2D.svgEl('path', { d: preset.d, fill: '#1E3A5F', opacity: '0.20', transform: 'translate(5 7)' }, g);

            // Layer 3: Parchment base landmass + clipped hypsometric contour shading
            let clipAttr = {};
            if (ownerSvg) {
                let defs = ownerSvg.querySelector('defs');
                if (!defs) defs = Kantor2D.svgEl('defs', {}, ownerSvg);
                const cp = Kantor2D.svgEl('clipPath', { id: uid + '-clip' }, defs);
                Kantor2D.svgEl('path', { d: preset.d }, cp);
                clipAttr = { 'clip-path': `url(#${uid}-clip)` };
            }
            Kantor2D.svgEl('path', { d: preset.d, fill: landFill, stroke: 'none' }, g);
            // Subtle inner coastal rim highlight + hypsometric contour rings clipped inside landmass
            const reliefG = Kantor2D.svgEl('g', { ...clipAttr, 'pointer-events': 'none' }, g);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#D4C29E', 'stroke-width': '14', 'stroke-linejoin': 'round', opacity: '0.45' }, reliefG);
            Kantor2D.svgEl('path', { d: preset.d, fill: 'none', stroke: '#BFA980', 'stroke-width': '1.4', 'stroke-dasharray': '8 4', 'stroke-linejoin': 'round', opacity: '0.42', transform: 'translate(3 3)' }, reliefG);

            // Layer 4: Super-detailed topographic shaded mountain ridges, optional volcanoes, branching rivers & lake
            const topoG = Kantor2D.svgEl('g', { ...clipAttr, 'pointer-events': 'none' }, g);
            if (opts.showTopography !== false) {
                const mList = Array.isArray(opts.mountains) ? opts.mountains : (preset.mountains || []);
                mList.forEach(([mx, my], idx) => {
                    const s = idx % 2 === 0 ? 1.05 : 0.85;
                    // Highland soft halo behind mountain range
                    Kantor2D.svgEl('ellipse', {
                        cx: mx, cy: my + 2, rx: 18 * s, ry: 11 * s,
                        fill: '#CBB68D', opacity: '0.26',
                    }, topoG);
                    // Sunlit organic alpine massif left flank
                    Kantor2D.svgEl('path', {
                        d: `M ${mx - 15 * s},${my + 7 * s} Q ${mx - 6 * s},${my - 6 * s} ${mx},${my - 8 * s} Q ${mx + 1 * s},${my + 1 * s} ${mx + 2 * s},${my + 7 * s} Z`,
                        fill: '#F5EBD4', opacity: '0.88',
                    }, topoG);
                    // Shaded SE slope (Swiss hillshade)
                    Kantor2D.svgEl('path', {
                        d: `M ${mx},${my - 8 * s} Q ${mx + 7 * s},${my - 3 * s} ${mx + 15 * s},${my + 7 * s} Q ${mx + 6 * s},${my + 8 * s} ${mx + 2 * s},${my + 7 * s} Q ${mx + 1 * s},${my + 1 * s} ${mx},${my - 8 * s} Z`,
                        fill: '#9E845E', opacity: '0.55',
                    }, topoG);
                    // Delicate curved ridge crest stroke
                    Kantor2D.svgEl('path', {
                        d: `M ${mx - 14 * s},${my + 6 * s} Q ${mx - 4 * s},${my - 7 * s} ${mx},${my - 8 * s} Q ${mx + 5 * s},${my - 4 * s} ${mx + 14 * s},${my + 6 * s}`,
                        fill: 'none', stroke: '#6E5A3E', 'stroke-width': '1.2', 'stroke-linecap': 'round', opacity: '0.72',
                    }, topoG);
                    if (opts.showVolcanoes && idx % 2 === 0) {
                        Kantor2D.svgEl('circle', { cx: mx, cy: my - 8 * s, r: 2.6, fill: '#DC2626', stroke: '#FFFDF7', 'stroke-width': '1' }, topoG);
                    }
                });

                const rList = Array.isArray(opts.rivers) ? opts.rivers : (preset.rivers || []);
                rList.forEach((rd) => {
                    // Subtle river valley halo + crisp main river channel
                    Kantor2D.svgEl('path', {
                        d: rd, fill: 'none', stroke: '#A8CBE0', 'stroke-width': '4.2', 'stroke-linecap': 'round', opacity: '0.32',
                    }, topoG);
                    Kantor2D.svgEl('path', {
                        d: rd, fill: 'none', stroke: '#4F84A8', 'stroke-width': '1.8', 'stroke-linecap': 'round', opacity: '0.75',
                    }, topoG);
                });

                if (preset.lake) {
                    const lk = preset.lake;
                    Kantor2D.svgEl('ellipse', {
                        cx: lk.cx, cy: lk.cy, rx: lk.rx + 3, ry: lk.ry + 2,
                        transform: lk.rot ? `rotate(${lk.rot} ${lk.cx} ${lk.cy})` : '',
                        fill: '#C4DFEE', opacity: '0.55',
                    }, topoG);
                    Kantor2D.svgEl('ellipse', {
                        cx: lk.cx, cy: lk.cy, rx: lk.rx, ry: lk.ry,
                        transform: lk.rot ? `rotate(${lk.rot} ${lk.cx} ${lk.cy})` : '',
                        fill: '#6FA3C2', stroke: '#2F5B78', 'stroke-width': '1.3',
                    }, topoG);
                }
            }

            // Optional translucent political tint overlay (keeps rivers & mountains visible underneath!)
            if (opts.highlightFill) {
                Kantor2D.svgEl('path', {
                    d: preset.d,
                    fill: opts.highlightFill,
                    opacity: String(opts.highlightOpacity ?? 0.36),
                }, g);
            }

            // Layer 4b: Optional internal political border (e.g. Borneo / Sebatik 4°10' LU)
            if (preset.borderD && opts.showBorder !== false) {
                Kantor2D.svgEl('path', {
                    d: preset.borderD,
                    fill: 'none',
                    stroke: opts.borderColor || '#DC2626',
                    'stroke-width': String(opts.borderWidth ?? 2.2),
                    'stroke-dasharray': opts.borderDash || '7 5',
                    'stroke-linecap': 'round',
                    opacity: '0.82',
                }, g);
            }

            // Layer 5: Crisp slate ink coastline
            Kantor2D.svgEl('path', {
                d: preset.d,
                fill: 'none',
                stroke: opts.stroke || '#334155',
                'stroke-width': String(opts.strokeWidth ?? 2.4),
                'stroke-linejoin': 'round',
            }, g);

            return g;
        },

        createDetailedHouse25D(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const mode = String(opts.mode || 'exterior'); // 'exterior' | 'cutaway_border'
            const g = Kantor2D.svgEl('g', {
                class: 'ka-house-25d',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);

            if (mode === 'cutaway_border') {
                const w = Number(opts.width ?? 420);
                const h = Number(opts.height ?? 440);
                const hw = w / 2, hh = h / 2;
                const splitY = opts.splitY !== undefined ? Number(opts.splitY) : 0;
                // Cast shadow + timber deck border around house
                Kantor2D.svgEl('rect', { x: -hw + 12, y: -hh + 14, width: w, height: h, rx: 14, fill: '#1E293B', opacity: '0.24' }, g);
                Kantor2D.svgEl('rect', { x: -hw - 16, y: -hh - 16, width: w + 32, height: h + 32, rx: 14, fill: '#D9C5A0', stroke: '#947D56', 'stroke-width': '2' }, g);
                // North vs South floor zoning (e.g. Dapur Utara vs Ruang Tamu Selatan)
                const northH = Math.max(80, Math.min(h - 80, hh + splitY));
                const southH = h - northH;
                Kantor2D.svgEl('rect', { x: -hw, y: -hh, width: w, height: northH, fill: opts.northFloor || '#E2ECEF' }, g);
                Kantor2D.svgEl('rect', { x: -hw, y: splitY, width: w, height: southH, fill: opts.southFloor || '#F6E7D2' }, g);
                // Ceramic tile grid
                const tileG = Kantor2D.svgEl('g', { stroke: '#64748B', 'stroke-opacity': '0.18', 'stroke-width': '1' }, g);
                for (let tx = -hw + 42; tx < hw; tx += 42) Kantor2D.svgEl('line', { x1: tx, y1: -hh, x2: tx, y2: hh }, tileG);
                for (let ty = -hh + 42; ty < hh; ty += 42) Kantor2D.svgEl('line', { x1: -hw, y1: ty, x2: hw, y2: ty }, tileG);
                // North kitchen appliances: 2-door fridge + granite countertop + gas stove with pot/steam + double sink & faucet
                Kantor2D.svgEl('rect', { x: -hw + 14, y: -hh + 14, width: 50, height: 48, rx: 6, fill: '#E2E8F0', stroke: '#475569', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('line', { x1: -hw + 38, y1: -hh + 14, x2: -hw + 38, y2: -hh + 62, stroke: '#94A3B8', 'stroke-width': '1.5' }, g);
                Kantor2D.svgEl('line', { x1: -hw + 34, y1: -hh + 28, x2: -hw + 34, y2: -hh + 48, stroke: '#475569', 'stroke-width': '2', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('line', { x1: -hw + 42, y1: -hh + 28, x2: -hw + 42, y2: -hh + 48, stroke: '#475569', 'stroke-width': '2', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 70, y: -hh + 14, width: w - 84, height: 54, rx: 5, fill: '#475569', stroke: '#1E293B', 'stroke-width': '2' }, g);
                // Stove unit + grates + simmering cooking pot + cutting board
                Kantor2D.svgEl('rect', { x: -hw + 80, y: -hh + 20, width: 102, height: 42, rx: 5, fill: '#0F172A', stroke: '#94A3B8', 'stroke-width': '1.5' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 106, cy: -hh + 41, r: 14, fill: '#1E293B', stroke: '#38BDF8', 'stroke-width': '2', opacity: '0.85' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 106, cy: -hh + 41, r: 10, fill: '#F97316', stroke: '#FDBA74', 'stroke-width': '1.8' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 93, y: -hh + 38, width: 26, height: 6, rx: 3, fill: '#CBD5E1' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 154, cy: -hh + 41, r: 12, fill: '#1E293B', stroke: '#64748B', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('circle', { cx: -hw + 154, cy: -hh + 41, r: 7, fill: '#0F172A', stroke: '#94A3B8', 'stroke-width': '1.2' }, g);
                // Wooden cutting board w/ chef knife & sliced carrot/greens
                Kantor2D.svgEl('rect', { x: -hw + 194, y: -hh + 24, width: 36, height: 32, rx: 5, fill: '#D97706', stroke: '#78350F', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('path', { d: `M ${-hw + 201},${-hh + 33} L ${-hw + 216},${-hh + 45}`, stroke: '#E2E8F0', 'stroke-width': '3', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('ellipse', { cx: -hw + 218, cy: -hh + 33, rx: 5, ry: 3.5, fill: '#EF4444' }, g);
                Kantor2D.svgEl('ellipse', { cx: -hw + 205, cy: -hh + 47, rx: 4.5, ry: 3, fill: '#22C55E' }, g);
                // Stainless sink + faucet + dish rack
                Kantor2D.svgEl('rect', { x: hw - 140, y: -hh + 20, width: 112, height: 42, rx: 6, fill: '#CBD5E1', stroke: '#475569', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 130, y: -hh + 26, width: 46, height: 30, rx: 4, fill: '#7DD3FC', opacity: '0.8', stroke: '#0284C7', 'stroke-width': '1.2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 76, y: -hh + 26, width: 38, height: 30, rx: 4, fill: '#94A3B8', opacity: '0.65' }, g);
                Kantor2D.svgEl('path', { d: `M ${hw - 84},${-hh + 20} Q ${hw - 84},${-hh + 34} ${hw - 102},${-hh + 34}`, fill: 'none', stroke: '#F8FAFC', 'stroke-width': '3.5', 'stroke-linecap': 'round' }, g);
                // Kitchen wooden dining table + 4 curved architectural chairs + dinnerware & cutlery
                [[-44, -hh + 72, 1], [16, -hh + 72, 1], [-44, -hh + 158, -1], [16, -hh + 158, -1]].forEach(([cx, cy, dir]) => {
                    Kantor2D.svgEl('rect', { x: cx, y: cy, width: 28, height: 14, rx: 5, fill: '#B45309', stroke: '#451A03', 'stroke-width': '1.5' }, g);
                    Kantor2D.svgEl('path', { d: `M ${cx - 1},${cy + (dir > 0 ? 3 : 11)} Q ${cx + 14},${cy + (dir > 0 ? -5 : 19)} ${cx + 29},${cy + (dir > 0 ? 3 : 11)}`, fill: 'none', stroke: '#451A03', 'stroke-width': '3.5', 'stroke-linecap': 'round' }, g);
                });
                Kantor2D.svgEl('rect', { x: -70, y: -hh + 88, width: 140, height: 68, rx: 12, fill: '#92400E', stroke: '#451A03', 'stroke-width': '2.5' }, g);
                Kantor2D.svgEl('rect', { x: -60, y: -hh + 96, width: 120, height: 52, rx: 8, fill: '#A16207', opacity: '0.35' }, g);
                Kantor2D.svgEl('line', { x1: -54, y1: -hh + 110, x2: 54, y2: -hh + 110, stroke: '#B45309', 'stroke-opacity': '0.5', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('line', { x1: -54, y1: -hh + 134, x2: 54, y2: -hh + 134, stroke: '#B45309', 'stroke-opacity': '0.5', 'stroke-width': '1.4' }, g);
                [-38, 38].forEach((px) => {
                    Kantor2D.svgEl('ellipse', { cx: px, cy: -hh + 122, rx: 12, ry: 10, fill: '#FFFBEB', stroke: '#CBD5E1', 'stroke-width': '1.5' }, g);
                    Kantor2D.svgEl('ellipse', { cx: px, cy: -hh + 122, rx: 6.5, ry: 5, fill: '#FDE68A' }, g);
                    Kantor2D.svgEl('line', { x1: px + 14, y1: -hh + 115, x2: px + 14, y2: -hh + 129, stroke: '#E2E8F0', 'stroke-width': '1.8', 'stroke-linecap': 'round' }, g);
                });
                Kantor2D.svgEl('ellipse', { cx: 0, cy: -hh + 122, rx: 14, ry: 9, fill: '#F8FAFC', stroke: '#78350F', 'stroke-width': '1.5' }, g);
                Kantor2D.svgEl('ellipse', { cx: 0, cy: -hh + 122, rx: 9, ry: 5, fill: '#F59E0B' }, g);
                // South living room: woven rug with ornate border, curved sofas w/ armrests & throw pillows, TV, tea set & organic potted palm
                const rugTop = Math.max(splitY + 26, 22);
                const rugH = hh - Math.max(splitY + 52, 48);
                Kantor2D.svgEl('rect', { x: -hw + 68, y: rugTop, width: w - 136, height: rugH, rx: 10, fill: '#FEF3C7', stroke: '#D97706', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 78, y: rugTop + 10, width: w - 156, height: Math.max(24, rugH - 20), rx: 6, fill: '#FDE68A', opacity: '0.65', stroke: '#B45309', 'stroke-width': '1.4', 'stroke-dasharray': '5 4' }, g);
                // Left 3-cushion sofa w/ rolled armrests, backrest & throw pillows
                Kantor2D.svgEl('rect', { x: -hw + 16, y: hh - 148, width: 52, height: 114, rx: 12, fill: '#991B1B', stroke: '#450A0A', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 16, y: hh - 148, width: 16, height: 114, rx: 7, fill: '#7F1D1D' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 18, y: hh - 148, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                Kantor2D.svgEl('rect', { x: -hw + 18, y: hh - 45, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                [-133, -99, -65].forEach((sy) => {
                    Kantor2D.svgEl('rect', { x: -hw + 34, y: hh + sy, width: 30, height: 28, rx: 6, fill: '#DC2626', stroke: '#7F1D1D', 'stroke-width': '1.2' }, g);
                });
                Kantor2D.svgEl('rect', { x: -hw + 36, y: hh - 129, width: 15, height: 15, rx: 4, fill: '#FBBF24', transform: `rotate(-14 ${-hw + 43} ${hh - 121})` }, g);
                // Right 2-cushion loveseat w/ armrests & pillow
                Kantor2D.svgEl('rect', { x: hw - 68, y: hh - 142, width: 52, height: 102, rx: 12, fill: '#991B1B', stroke: '#450A0A', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 32, y: hh - 142, width: 16, height: 102, rx: 7, fill: '#7F1D1D' }, g);
                Kantor2D.svgEl('rect', { x: hw - 66, y: hh - 142, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                Kantor2D.svgEl('rect', { x: hw - 66, y: hh - 51, width: 48, height: 11, rx: 5, fill: '#7F1D1D', stroke: '#450A0A', 'stroke-width': '1.2' }, g);
                [-128, -84].forEach((sy) => {
                    Kantor2D.svgEl('rect', { x: hw - 64, y: hh + sy, width: 30, height: 34, rx: 6, fill: '#DC2626', stroke: '#7F1D1D', 'stroke-width': '1.2' }, g);
                });
                Kantor2D.svgEl('rect', { x: hw - 52, y: hh - 122, width: 15, height: 15, rx: 4, fill: '#FBBF24', transform: `rotate(16 ${hw - 45} ${hh - 115})` }, g);
                // TV cabinet / floor console + coffee table w/ curved ceramic teapot & saucer cups + organic corner palm
                Kantor2D.svgEl('rect', { x: -66, y: hh - 50, width: 132, height: 32, rx: 6, fill: '#78350F', stroke: '#451A03', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -38, y: hh - 43, width: 76, height: 12, rx: 3, fill: '#0F172A', stroke: '#475569', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('rect', { x: -52, y: Math.max(splitY + 42, 46), width: 104, height: 50, rx: 9, fill: '#78350F', stroke: '#451A03', 'stroke-width': '2' }, g);
                Kantor2D.svgEl('rect', { x: -38, y: Math.max(splitY + 49, 53), width: 76, height: 36, rx: 5, fill: '#A16207', opacity: '0.55' }, g);
                const coffeeCy = Math.max(splitY + 67, 71);
                Kantor2D.svgEl('path', { d: `M -24,${coffeeCy} Q -24,${coffeeCy - 9} -13,${coffeeCy - 9} Q -4,${coffeeCy - 9} -4,${coffeeCy} Q -4,${coffeeCy + 9} -13,${coffeeCy + 9} Q -24,${coffeeCy + 9} -24,${coffeeCy} Z M -4,${coffeeCy - 3} L 2,${coffeeCy - 6}`, fill: '#F8FAFC', stroke: '#451A03', 'stroke-width': '1.4' }, g);
                Kantor2D.svgEl('ellipse', { cx: 18, cy: coffeeCy - 6, rx: 6, ry: 5, fill: '#FFFBEB', stroke: '#451A03', 'stroke-width': '1.1' }, g);
                Kantor2D.svgEl('ellipse', { cx: 18, cy: coffeeCy + 8, rx: 6, ry: 5, fill: '#FFFBEB', stroke: '#451A03', 'stroke-width': '1.1' }, g);
                // Organic scalloped palm/monstera houseplant in terracotta pot
                const px = hw - 32, py = hh - 26;
                Kantor2D.svgEl('ellipse', { cx: px, cy: py, rx: 12, ry: 11, fill: '#B45309', stroke: '#78350F', 'stroke-width': '1.6' }, g);
                Kantor2D.svgEl('path', { d: `M ${px},${py} Q ${px - 18},${py - 12} ${px - 14},${py - 2} Q ${px - 10},${py + 6} ${px},${py} M ${px},${py} Q ${px + 17},${py - 12} ${px + 13},${py + 1} Q ${px + 8},${py + 8} ${px},${py} M ${px},${py} Q ${px - 3},${py - 20} ${px + 6},${py - 14} Q ${px + 10},${py - 6} ${px},${py}`, fill: '#16A34A', stroke: '#052E16', 'stroke-width': '1.2' }, g);
                // Welcome mat at threshold
                Kantor2D.svgEl('rect', { x: -32, y: hh + 5, width: 64, height: 14, rx: 4, fill: '#B45309', stroke: '#451A03', 'stroke-width': '1.5' }, g);
                // Thick structural walls + doorway gap + swing arc
                const wt = 12;
                Kantor2D.svgEl('path', {
                    d: `M ${-hw},${-hh} L ${hw},${-hh} L ${hw},${hh} L 42,${hh} M -42,${hh} L ${-hw},${hh} Z`,
                    fill: 'none', stroke: '#3F2E21', 'stroke-width': String(wt), 'stroke-linejoin': 'miter', 'stroke-linecap': 'square',
                }, g);
                // Door swing arc at south entry
                Kantor2D.svgEl('path', { d: `M -40,${hh} A 76 76 0 0 1 36,${hh - 76}`, fill: 'none', stroke: '#78716C', 'stroke-width': '1.8', 'stroke-dasharray': '4 4' }, g);
                Kantor2D.svgEl('line', { x1: -40, y1: hh, x2: -40, y2: hh - 74, stroke: '#92400E', 'stroke-width': '5', 'stroke-linecap': 'round' }, g);
                return g;
            }

            // Default 'exterior': 2.5D Indonesian village stilt/brick house with pitched roof, timber siding, awning, porch & windows
            const roofCol = String(opts.roofColor || '#C2410C');
            const roofShade = String(opts.roofShade || '#9A3412');
            const wallCol = String(opts.wallColor || '#FEF3C7');
            const wallShade = String(opts.wallShade || '#E5D3B3');
            // Ground drop shadow
            Kantor2D.svgEl('ellipse', { cx: 8, cy: 52, rx: 86, ry: 20, fill: '#0F172A', opacity: '0.22' }, g);
            // Brick/stone plinth + stilt stairs
            Kantor2D.svgEl('polygon', { points: '-68,36 16,52 72,30 72,42 16,64 -68,48', fill: '#64748B', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('polygon', { points: '-38,44 -14,49 -14,62 -38,57', fill: '#CBD5E1', stroke: '#334155', 'stroke-width': '1.5' }, g);
            // Left sunlit wall & right shaded gable wall
            Kantor2D.svgEl('polygon', { points: '-66,-12 16,6 16,52 -66,36', fill: wallCol, stroke: '#451A03', 'stroke-width': '2', 'stroke-linejoin': 'round' }, g);
            Kantor2D.svgEl('polygon', { points: '16,6 70,-18 70,30 16,52', fill: wallShade, stroke: '#451A03', 'stroke-width': '2', 'stroke-linejoin': 'round' }, g);
            // Subtle horizontal timber clapboard texture lines
            for (let wy = 4; wy < 38; wy += 11) {
                Kantor2D.svgEl('line', { x1: -64, y1: wy - 10, x2: 14, y2: wy + 8, stroke: '#B45309', 'stroke-opacity': '0.25', 'stroke-width': '1.2' }, g);
            }
            // Paneled wooden front door + brass knob
            Kantor2D.svgEl('polygon', { points: '-36,12 -14,17 -14,48 -36,43', fill: '#78350F', stroke: '#451A03', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('circle', { cx: -18, cy: 33, r: 2.2, fill: '#FACC15' }, g);
            // Framed mullioned windows (warm glowing interior) + sun awnings
            Kantor2D.svgEl('polygon', { points: '-58,4 -42,8 -42,26 -58,22', fill: '#FDE047', stroke: '#451A03', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('line', { x1: -50, y1: 6, x2: -50, y2: 24, stroke: '#78350F', 'stroke-width': '1.5' }, g);
            Kantor2D.svgEl('polygon', { points: '28,2 56,-10 56,12 28,24', fill: '#FDE047', stroke: '#451A03', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('line', { x1: 42, y1: -4, x2: 42, y2: 18, stroke: '#78350F', 'stroke-width': '1.5' }, g);
            // Under-eave roof shadow
            Kantor2D.svgEl('polygon', { points: '-72,-10 16,10 74,-16 16,16', fill: '#1E293B', opacity: '0.28' }, g);
            // Pitched hipped terracotta roof + gable ridge
            Kantor2D.svgEl('polygon', { points: '-80,-8 -38,-56 44,-38 18,12', fill: roofCol, stroke: '#431407', 'stroke-width': '2.4', 'stroke-linejoin': 'round' }, g);
            Kantor2D.svgEl('polygon', { points: '44,-38 80,-16 18,12', fill: roofShade, stroke: '#431407', 'stroke-width': '2.4', 'stroke-linejoin': 'round' }, g);
            // Roof ridge beam + subtle tile ribs
            Kantor2D.svgEl('line', { x1: -38, y1: -56, x2: 44, y2: -38, stroke: '#FEF3C7', 'stroke-width': '3', 'stroke-linecap': 'round', opacity: '0.75' }, g);
            for (let rx = -24; rx <= 26; rx += 16) {
                Kantor2D.svgEl('line', { x1: rx, y1: -52 + (rx + 24) * 0.22, x2: rx - 22, y2: -10 + (rx + 24) * 0.25, stroke: '#7C2D12', 'stroke-opacity': '0.42', 'stroke-width': '1.5' }, g);
            }
            if (opts.label) {
                const lbl = String(opts.label);
                const bw = Math.max(96, lbl.length * 10 + 24);
                Kantor2D.svgEl('rect', { x: -bw / 2, y: -88, width: bw, height: 26, rx: 13, fill: '#0F172A', stroke: '#FACC15', 'stroke-width': '2' }, g);
                const lt = Kantor2D.svgEl('text', { x: 0, y: -70, 'text-anchor': 'middle', fill: '#FFFDF7', 'font-size': '13', 'font-weight': '800', 'font-family': "'Plus Jakarta Sans', sans-serif" }, g);
                lt.textContent = lbl;
            }
            return g;
        },

        createFoliageCluster(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const variant = String(opts.variant || 'canopy'); // 'canopy' | 'palm'
            const g = Kantor2D.svgEl('g', {
                class: 'ka-foliage-cluster',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);

            Kantor2D.svgEl('ellipse', { cx: 4, cy: 26, rx: 34, ry: 11, fill: '#0F172A', opacity: '0.20' }, g);
            if (variant === 'palm') {
                Kantor2D.svgEl('path', { d: 'M -5,26 Q -8,-6 4,-34 L 11,-34 Q 2,-4 6,26 Z', fill: '#78350F', stroke: '#451A03', 'stroke-width': '1.8' }, g);
                [[-36, -24, -14, -52], [38, -24, 18, -50], [-42, -44, -10, -48], [44, -44, 16, -46], [-18, -58, 0, -44], [24, -56, 8, -42]].forEach(([fx, fy, cx1, cy1], i) => {
                    Kantor2D.svgEl('path', {
                        d: `M 7,-34 Q ${cx1},${cy1} ${fx},${fy} Q ${cx1 + 4},${cy1 + 10} 7,-30 Z`,
                        fill: i % 2 === 0 ? '#16A34A' : '#15803D',
                        stroke: '#14532D',
                        'stroke-width': '1.4',
                    }, g);
                });
                Kantor2D.svgEl('circle', { cx: 5, cy: -29, r: 4, fill: '#92400E' }, g);
                Kantor2D.svgEl('circle', { cx: 11, cy: -28, r: 3.8, fill: '#78350F' }, g);
                return g;
            }
            // Layered scalloped forest canopy (4 depth-sorted leaf clusters + trunk)
            Kantor2D.svgEl('path', { d: 'M -7,26 L -5,-4 L -15,-14 L -9,-17 L 0,-7 L 10,-16 L 14,-12 L 5,-3 L 7,26 Z', fill: '#78350F', stroke: '#451A03', 'stroke-width': '1.8' }, g);
            const pathCanopy = 'M -30,-6 C -38,-22 -22,-36 -10,-32 C -6,-46 16,-48 22,-32 C 36,-32 40,-14 28,-4 C 34,8 16,14 4,10 C -10,16 -34,10 -30,-6 Z';
            Kantor2D.svgEl('path', { d: pathCanopy, fill: '#14532D', transform: 'translate(3 4)', opacity: '0.75' }, g);
            Kantor2D.svgEl('path', { d: pathCanopy, fill: '#15803D', stroke: '#052E16', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('path', { d: 'M -22,-12 C -26,-24 -14,-32 -4,-28 C 0,-38 14,-38 18,-26 C 24,-22 18,-10 8,-8 C -2,-4 -18,-6 -22,-12 Z', fill: '#22C55E', opacity: '0.88' }, g);
            Kantor2D.svgEl('ellipse', { cx: -5, cy: -22, rx: 12, ry: 7, fill: '#86EFAC', opacity: '0.62' }, g);
            return g;
        },

        createVolcanoIcon(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const active = opts.active !== false;
            const g = Kantor2D.svgEl('g', {
                class: 'ka-volcano-icon',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);
            // Basalt foundation + stratified flanks
            Kantor2D.svgEl('ellipse', { cx: 0, cy: 32, rx: 68, ry: 14, fill: '#334155', opacity: '0.28' }, g);
            Kantor2D.svgEl('path', { d: 'M -64,30 Q -30,8 -16,-24 L 0,-20 L 0,34 Z', fill: '#57534E', stroke: '#292524', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('path', { d: 'M 0,-20 L 16,-24 Q 30,8 64,30 L 0,34 Z', fill: '#78716C', stroke: '#292524', 'stroke-width': '2' }, g);
            // Furrowed slope ridges
            Kantor2D.svgEl('path', { d: 'M -8,-14 Q -18,10 -34,28 M 8,-14 Q 20,10 38,28', fill: 'none', stroke: '#292524', 'stroke-width': '1.5', opacity: '0.55' }, g);
            // Crater rim
            Kantor2D.svgEl('ellipse', { cx: 0, cy: -23, rx: 16, ry: 5, fill: active ? '#F97316' : '#44403C', stroke: '#292524', 'stroke-width': '2' }, g);
            if (active) {
                // Lava veins + layered ash plume
                Kantor2D.svgEl('path', { d: 'M -3,-21 Q -6,0 -12,18 M 4,-21 Q 10,-2 18,16', fill: 'none', stroke: '#EF4444', 'stroke-width': '3', 'stroke-linecap': 'round' }, g);
                Kantor2D.svgEl('path', { d: 'M -12,-34 C -26,-52 -16,-78 6,-76 C 24,-84 42,-64 26,-46 C 34,-34 14,-24 -12,-34 Z', fill: '#64748B', opacity: '0.75', stroke: '#334155', 'stroke-width': '1.6' }, g);
                Kantor2D.svgEl('circle', { cx: -4, cy: -50, r: 11, fill: '#94A3B8', opacity: '0.68' }, g);
                Kantor2D.svgEl('circle', { cx: 12, cy: -60, r: 14, fill: '#CBD5E1', opacity: '0.55' }, g);
            }
            return g;
        },

        createBorderPillar(parent, opts = {}) {
            if (!isDomParent(parent)) return null;
            const x = Number(opts.x ?? 540);
            const y = Number(opts.y ?? 920);
            const scale = Number(opts.scale ?? 1.0);
            const plateText = String(opts.plateText || "4°10' LU");
            const g = Kantor2D.svgEl('g', {
                class: 'ka-border-pillar',
                transform: `translate(${x} ${y}) scale(${scale})`,
            }, parent);
            Kantor2D.svgEl('ellipse', { cx: 4, cy: 36, rx: 32, ry: 9, fill: '#0F172A', opacity: '0.24' }, g);
            // Stepped concrete pedestal plinth
            Kantor2D.svgEl('rect', { x: -24, y: 20, width: 48, height: 14, rx: 3, fill: '#94A3B8', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('rect', { x: -18, y: 10, width: 36, height: 11, rx: 2, fill: '#CBD5E1', stroke: '#334155', 'stroke-width': '2' }, g);
            // Chamfered monument shaft + pyramid cap
            Kantor2D.svgEl('polygon', { points: '-13,-34 13,-34 15,10 -15,10', fill: '#F8FAFC', stroke: '#334155', 'stroke-width': '2' }, g);
            Kantor2D.svgEl('polygon', { points: '0,-48 15,-34 -15,-34', fill: '#DC2626', stroke: '#334155', 'stroke-width': '2' }, g);
            // Brass plaque
            Kantor2D.svgEl('rect', { x: -10, y: -22, width: 20, height: 14, rx: 2, fill: '#F59E0B', stroke: '#78350F', 'stroke-width': '1.2' }, g);
            const pt = Kantor2D.svgEl('text', { x: 0, y: -12, 'text-anchor': 'middle', fill: '#0F172A', 'font-size': '6.5', 'font-weight': '800', 'font-family': 'sans-serif' }, g);
            pt.textContent = plateText;
            return g;
        },
    };

    window.KantorMotion = KantorMotion;
    window.Kantor2D = Kantor2D;
    if (window.Kantor3D) {
        window.Kantor3D.motion = KantorMotion;
        window.Kantor3D.gsap = gsap;
    }
})();
