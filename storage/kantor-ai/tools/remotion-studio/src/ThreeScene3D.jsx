import React, { useEffect, useRef } from 'react';
import * as THREE from 'three';
import { continueRender, delayRender, interpolate, spring, useCurrentFrame, useVideoConfig } from 'remotion';

const BOKEH_ALLOWED_STYLES = new Set([
    '3d_luxury_dark',
    '3d_storybook',
    '3d_cinestory',
    'mistis',
]);

function shouldEnableBokeh(styleKey) {
    const key = String(styleKey || '').trim().toLowerCase();
    return BOKEH_ALLOWED_STYLES.has(key) || key.includes('mistis');
}

function disposeObject3D(root) {
    if (!root) return;
    root.traverse((obj) => {
        if (obj.geometry && typeof obj.geometry.dispose === 'function') {
            obj.geometry.dispose();
        }
        if (obj.material) {
            const mats = Array.isArray(obj.material) ? obj.material : [obj.material];
            for (const m of mats) {
                if (m.map && typeof m.map.dispose === 'function') m.map.dispose();
                if (typeof m.dispose === 'function') m.dispose();
            }
        }
    });
}

function createSoftBokehTexture() {
    const size = 64;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const grad = ctx.createRadialGradient(size / 2, size / 2, 1, size / 2, size / 2, size / 2);
    grad.addColorStop(0, 'rgba(255,255,255,0.9)');
    grad.addColorStop(0.35, 'rgba(255,246,214,0.5)');
    grad.addColorStop(1, 'rgba(255,255,255,0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, size, size);
    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

/**
 * Custom GLSL 2.5D/3D Cinema Depth-Parallax Shader Material:
 * Uses a smooth, spatially continuous radial vignette depth field (free of per-pixel luminance
 * discontinuities) so straight architectural lines (`Cek Rumah`) and bright highlights (`Sinyal Tubuh`)
 * never warp or ripple unnaturally while still delivering silky 3D camera parallax.
 */
function createCinemaDepthShaderMaterial() {
    return new THREE.ShaderMaterial({
        transparent: true,
        uniforms: {
            uMap: { value: null },
            uOpacity: { value: 1.0 },
            uParallax: { value: new THREE.Vector2(0, 0) },
            uZoom: { value: 1.08 },
            uFocus: { value: new THREE.Vector2(0.5, 0.48) },
            uTime: { value: 0.0 },
            uLightTint: { value: new THREE.Color('#fde68a') },
            uWarmth: { value: 0.014 },
            uFlash: { value: 0.0 },
        },
        vertexShader: `
            varying vec2 vUv;
            void main() {
                vUv = uv;
                gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
            }
        `,
        fragmentShader: `
            uniform sampler2D uMap;
            uniform float uOpacity;
            uniform vec2 uParallax;
            uniform float uZoom;
            uniform vec2 uFocus;
            uniform float uTime;
            uniform vec3 uLightTint;
            uniform float uWarmth;
            uniform float uFlash;
            varying vec2 vUv;

            // Smooth radial vignette depth field: avoids luminance-triggered local warping on bright walls/highlights
            float estimateDepth(vec2 uv) {
                vec2 radialVec = (uv - vec2(0.5, 0.48)) * vec2(1.16, 0.92);
                float radialDome = 1.0 - smoothstep(0.08, 0.84, length(radialVec));
                float groundPlane = smoothstep(0.88, 0.16, uv.y) * 0.18;
                return clamp(radialDome * 0.82 + groundPlane, 0.0, 1.0);
            }

            void main() {
                vec2 zoomedUv = uFocus + (vUv - uFocus) / max(1.0, uZoom);
                float depth = estimateDepth(zoomedUv);

                // Radial edge-damped parallax so borders and architectural edges stay crisp & straight
                float edgeMask = smoothstep(0.98, 0.20, length((vUv - 0.5) * vec2(1.22, 1.12)));
                vec2 shift = uParallax * (depth - 0.36) * 0.020 * edgeMask;
                vec2 finalUv = clamp(zoomedUv + shift, 0.002, 0.998);
                vec4 texColor = texture2D(uMap, finalUv);

                // Subtle moving volumetric sunbeam / cinema light sweep
                float beamAngle = (vUv.x * 0.75 + vUv.y * 0.45) - (0.35 + sin(uTime * 0.45) * 0.22);
                float beam = exp(-pow(beamAngle * 3.8, 2.0)) * smoothstep(0.1, 0.95, vUv.y) * uWarmth;

                // Subtle cinema edge vignette + warm golden light-leak pulse during scene cuts
                float vig = smoothstep(0.98, 0.30, length((vUv - 0.5) * vec2(1.12, 1.0)));
                vec3 graded = texColor.rgb * mix(0.96, 1.015, vig) + uLightTint * (beam + uFlash * 0.14);

                gl_FragColor = vec4(graded, texColor.a * uOpacity);
                #include <colorspace_fragment>
            }
        `,
    });
}

/**
 * Full-Bleed Studio 3D WebGL Cinema Stage (`1080x1920`):
 * Elevates high-detail 3D artwork into living 3D cinema via smooth radial-vignette depth parallax,
 * dynamic multi-beat camera choreography, and silky 14-frame cross-dissolve transitions.
 * Floating bokeh dust is strictly gated behind dark/luxury/magic styles at subtle opacity (<= 0.14).
 */
export const ThreeScene3D = ({
    styleKey = '3d_character_flow',
    sceneIndex = 0,
    framesPerScene = 120,
    sceneLocalFrame,
    globalFrame,
    sceneDataUri = '',
    prevSceneDataUri = '',
    accentHex = '#f59e0b',
    fullBleed = true,
}) => {
    const canvasRef = useRef(null);
    const ctxRef = useRef(null);
    const seqFrame = useCurrentFrame();
    const { fps, width: compWidth, height: compHeight } = useVideoConfig();

    const width = compWidth >= 1000 ? 1080 : 720;
    const height = fullBleed ? (compHeight >= 1800 ? 1920 : 1280) : (compHeight >= 1800 ? 1320 : 880);
    const localF = typeof sceneLocalFrame === 'number' ? sceneLocalFrame : seqFrame;
    const absFrame = typeof globalFrame === 'number' ? globalFrame : seqFrame;
    const enableBokeh = shouldEnableBokeh(styleKey);

    const enterSpring = spring({
        frame: localF,
        fps,
        config: { damping: 16, stiffness: 95, mass: 0.85 },
    });

    // 1. Mount ONE lightweight WebGLRenderer (no unused PMREM/RoomEnvironment; bokeh strictly gated)
    useEffect(() => {
        const canvas = canvasRef.current;
        if (!canvas) return undefined;

        let renderer;
        try {
            renderer = new THREE.WebGLRenderer({
                canvas,
                antialias: true,
                alpha: true,
                preserveDrawingBuffer: true,
            });
            renderer.setSize(width, height, false);
            renderer.setPixelRatio(1);
            renderer.outputColorSpace = THREE.SRGBColorSpace;
            renderer.toneMapping = THREE.NoToneMapping;
        } catch {
            return undefined;
        }

        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(34, width / height, 0.1, 100);
        camera.position.set(0, 0, 6.2);
        camera.lookAt(0, 0, 0);

        const heroGroup = new THREE.Group();
        scene.add(heroGroup);

        let bokehTex = null;
        let dustGeo = null;
        let dustMat = null;
        let dustMeta = null;

        if (enableBokeh) {
            bokehTex = createSoftBokehTexture();
            const dustCount = 26;
            dustGeo = new THREE.BufferGeometry();
            const dustPos = new Float32Array(dustCount * 3);
            dustMeta = [];
            for (let i = 0; i < dustCount; i += 1) {
                const x = ((i * 1.618) % 1) * 4.4 - 2.2;
                const y = ((i * 0.754) % 1) * 5.2 - 2.6;
                const z = 0.75 + (i % 5) * 0.34;
                dustPos[i * 3] = x;
                dustPos[i * 3 + 1] = y;
                dustPos[i * 3 + 2] = z;
                dustMeta.push({ baseX: x, baseY: y, baseZ: z, speed: 0.32 + (i % 4) * 0.12, phase: i * 0.7 });
            }
            dustGeo.setAttribute('position', new THREE.BufferAttribute(dustPos, 3));
            dustMat = new THREE.PointsMaterial({
                size: 0.095,
                map: bokehTex,
                transparent: true,
                opacity: 0.12,
                depthWrite: false,
                blending: THREE.AdditiveBlending,
                color: new THREE.Color(accentHex || '#fde68a'),
            });
            const dustPoints = new THREE.Points(dustGeo, dustMat);
            scene.add(dustPoints);
        }

        ctxRef.current = {
            renderer,
            bokehTex,
            dustGeo,
            dustMat,
            dustMeta,
            scene,
            camera,
            heroGroup,
            activePlane: null,
            prevPlane: null,
            activeMat: null,
            prevMat: null,
            loadedTextures: [],
        };

        return () => {
            disposeObject3D(heroGroup);
            if (dustGeo) dustGeo.dispose();
            if (dustMat) dustMat.dispose();
            if (bokehTex) bokehTex.dispose();
            renderer.dispose();
            ctxRef.current = null;
        };
    }, [width, height, fullBleed, enableBokeh]);

    // 2. Load high-res scene artwork onto curved 3D depth-parallax stage
    useEffect(() => {
        const ctx = ctxRef.current;
        if (!ctx) return undefined;
        const { heroGroup, renderer, scene, camera, dustMat } = ctx;

        while (heroGroup.children.length > 0) {
            const child = heroGroup.children[0];
            heroGroup.remove(child);
            disposeObject3D(child);
        }
        if (Array.isArray(ctx.loadedTextures)) {
            ctx.loadedTextures.forEach((tx) => tx && tx.dispose());
            ctx.loadedTextures = [];
        }
        ctx.activePlane = null;
        ctx.prevPlane = null;
        ctx.activeMat = null;
        ctx.prevMat = null;

        if (dustMat) {
            dustMat.color.set(accentHex || '#fde68a');
        }

        if (!sceneDataUri) {
            return undefined;
        }

        const loader = new THREE.TextureLoader();
        const loadedTextures = [];
        const loadTex = (uri) =>
            new Promise((resolve) => {
                if (!uri) return resolve(null);
                loader.load(
                    uri,
                    (tex) => {
                        tex.colorSpace = THREE.SRGBColorSpace;
                        tex.minFilter = THREE.LinearFilter;
                        tex.magFilter = THREE.LinearFilter;
                        tex.generateMipmaps = false;
                        loadedTextures.push(tex);
                        resolve(tex);
                    },
                    undefined,
                    () => resolve(null)
                );
            });

        let cancelled = false;
        let continued = false;
        const texHandle = delayRender('Loading 3D cinema depth scene');
        const finishRender = () => {
            if (!continued) {
                continued = true;
                continueRender(texHandle);
            }
        };

        // Exact 9:16 frustum-matched gentle stereo-relief canvas (2.28 x 4.05 -> zero edge/text clipping)
        const planeW = 2.28;
        const planeH = 4.05;
        const makeReliefGeo = () => {
            const geo = new THREE.PlaneGeometry(planeW, planeH, 28, 36);
            const pos = geo.attributes.position;
            for (let i = 0; i < pos.count; i += 1) {
                const nx = pos.getX(i) / (planeW * 0.5);
                const ny = pos.getY(i) / (planeH * 0.5);
                pos.setZ(i, Math.cos(nx * 1.02) * Math.cos(ny * 0.88) * 0.10);
            }
            pos.needsUpdate = true;
            geo.computeVertexNormals();
            return geo;
        };

        const prevMat = createCinemaDepthShaderMaterial();
        const activeMat = createCinemaDepthShaderMaterial();
        const tintColor = new THREE.Color(accentHex || '#fde68a');
        prevMat.uniforms.uLightTint.value.copy(tintColor);
        activeMat.uniforms.uLightTint.value.copy(tintColor);

        const prevPlane = new THREE.Mesh(makeReliefGeo(), prevMat);
        prevPlane.position.set(0, 0, -0.05);
        const activePlane = new THREE.Mesh(makeReliefGeo(), activeMat);
        activePlane.position.set(0, 0, 0.02);

        heroGroup.add(prevPlane, activePlane);
        ctx.prevPlane = prevPlane;
        ctx.activePlane = activePlane;
        ctx.prevMat = prevMat;
        ctx.activeMat = activeMat;
        ctx.loadedTextures = loadedTextures;

        Promise.all([loadTex(sceneDataUri), loadTex(prevSceneDataUri || sceneDataUri)]).then(([activeTex, prevTex]) => {
            if (cancelled) {
                loadedTextures.forEach((tx) => tx && tx.dispose());
                finishRender();
                return;
            }
            activeMat.uniforms.uMap.value = activeTex || prevTex;
            prevMat.uniforms.uMap.value = prevTex || activeTex;
            renderer.render(scene, camera);
            finishRender();
        });

        return () => {
            cancelled = true;
            finishRender();
        };
    }, [styleKey, sceneIndex, sceneDataUri, prevSceneDataUri, accentHex]);

    // 3. Dynamic Multi-Beat 3D Cinema Choreography
    useEffect(() => {
        const ctx = ctxRef.current;
        if (!ctx) return;

        const { renderer, scene, camera, heroGroup, activePlane, activeMat, prevMat, dustGeo, dustMeta } = ctx;
        const t = absFrame / Math.max(1, fps);
        const sceneSec = localF / Math.max(1, fps);
        const sceneProgress = Math.min(1, localF / Math.max(1, framesPerScene));

        if (activePlane && activeMat && prevMat) {
            const dir = sceneIndex % 2 === 0 ? 1 : -1;
            const crossfadeFrames = 14;
            const fadeOpacity =
                sceneIndex > 0 && localF < crossfadeFrames
                    ? interpolate(localF, [0, crossfadeFrames], [0, 1], { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' })
                    : 1;

            const beatT1 = interpolate(sceneSec, [0, 4.2], [0, 1], { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' });
            const beatT2 = interpolate(sceneSec, [4.2, 9.0], [0, 1], { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' });
            const beatT3 = interpolate(sceneSec, [9.0, 15.0], [0, 1], { extrapolateLeft: 'clamp', extrapolateRight: 'clamp' });

            const smooth = (x) => x * x * (3 - 2 * x);
            const s1 = smooth(beatT1);
            const s2 = smooth(beatT2);
            const s3 = smooth(beatT3);

            const introPop = sceneIndex > 0 ? interpolate(enterSpring, [0, 1], [1.055, 1.01]) : 1.01;
            const dynamicZoom = introPop + s1 * 0.028 + s2 * 0.022 - s3 * 0.018;

            const focusX = 0.5 + dir * (s1 * 0.011 - s2 * 0.018 + s3 * 0.011);
            const focusY = 0.50 - s1 * 0.009 + s2 * 0.014 - s3 * 0.009;

            const parX = Math.sin(t * 0.92 + sceneIndex * 1.3) * 0.82 * dir + (s2 - 0.5) * 0.38 * dir;
            const parY = Math.cos(t * 0.70 + sceneIndex * 0.7) * 0.44;
            const transFlash = sceneIndex > 0 && localF < crossfadeFrames ? Math.sin(fadeOpacity * Math.PI) : 0;

            activeMat.uniforms.uOpacity.value = fadeOpacity;
            activeMat.uniforms.uZoom.value = dynamicZoom;
            activeMat.uniforms.uFocus.value.set(focusX, focusY);
            activeMat.uniforms.uParallax.value.set(parX, parY);
            activeMat.uniforms.uTime.value = t;
            activeMat.uniforms.uFlash.value = transFlash;

            prevMat.uniforms.uOpacity.value = 1.0;
            prevMat.uniforms.uZoom.value = 1.06 + (1 - fadeOpacity) * 0.035;
            prevMat.uniforms.uTime.value = t;
            prevMat.uniforms.uFlash.value = transFlash * 0.5;

            const camZ = interpolate(sceneProgress, [0, 0.55, 1], [6.28, 6.04, 6.16], {
                extrapolateLeft: 'clamp',
                extrapolateRight: 'clamp',
            });
            const camX = Math.sin(t * 0.72 + sceneIndex) * 0.055 * dir;
            const camY = Math.cos(t * 0.60 + sceneIndex * 0.5) * 0.036;
            camera.position.set(camX, camY, camZ);
            camera.lookAt(camX * 0.3, camY * 0.3, 0);

            heroGroup.rotation.y = Math.sin(t * 0.52 + sceneIndex) * 0.032 * dir;
            heroGroup.rotation.x = Math.cos(t * 0.44) * 0.018;
        }

        if (dustGeo && dustMeta) {
            const posAttr = dustGeo.attributes.position;
            for (let i = 0; i < dustMeta.length; i += 1) {
                const m = dustMeta[i];
                posAttr.setXYZ(
                    i,
                    m.baseX + Math.sin(t * m.speed + m.phase) * 0.22,
                    m.baseY + Math.cos(t * m.speed * 0.9 + m.phase) * 0.20,
                    m.baseZ
                );
            }
            posAttr.needsUpdate = true;
        }

        renderer.render(scene, camera);
    }, [absFrame, fps, localF, framesPerScene, enterSpring, sceneIndex]);

    return (
        <canvas
            ref={canvasRef}
            width={width}
            height={height}
            style={{
                width: '100%',
                height: '100%',
                display: 'block',
            }}
        />
    );
};
