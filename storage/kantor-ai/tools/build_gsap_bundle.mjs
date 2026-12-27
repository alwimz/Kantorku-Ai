#!/usr/bin/env node
/**
 * Concatenates official offline GSAP v3 plugins + `kantor-motion-kit.js` into `gsap.bundle.js`.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const gsapDistDir = path.join(__dirname, 'remotion-studio', 'node_modules', 'gsap', 'dist');
const motionKitPath = path.join(__dirname, 'kantor-motion-kit.js');
const outBundlePath = path.join(__dirname, 'gsap.bundle.js');

const pluginFiles = [
    'gsap.min.js',
    'CustomEase.min.js',
    'CustomWiggle.min.js',
    'CustomBounce.min.js',
    'DrawSVGPlugin.min.js',
    'MorphSVGPlugin.min.js',
    'MotionPathPlugin.min.js',
    'Physics2DPlugin.min.js',
];

const chunks = [
    '/* Kantor AI Offline GSAP v3 + 2D/3D Studio Motion, Camera2D & Micro-SFX Bundle (Auto-generated) */',
];

for (const file of pluginFiles) {
    const abs = path.join(gsapDistDir, file);
    if (!fs.existsSync(abs)) {
        throw new Error(`Missing GSAP dist file: ${abs}`);
    }
    chunks.push(`\n/* --- ${file} --- */\n` + fs.readFileSync(abs, 'utf8').trim());
}

chunks.push('\n/* --- kantor-motion-kit.js --- */\n' + fs.readFileSync(motionKitPath, 'utf8').trim());
fs.writeFileSync(outBundlePath, chunks.join('\n') + '\n', 'utf8');
const stats = fs.statSync(outBundlePath);
console.log(`Built ${outBundlePath} (${Math.round(stats.size / 1024)} KB)`);
