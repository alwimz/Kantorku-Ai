#!/usr/bin/env node
/**
 * Fast Mobile UI, Branding & Asset Craft Inspector for Kantor AI (Adi).
 * Evaluates Flutter/Expo mobile projects for bespoke visual assets, launcher icons,
 * theme polish, 4 UI states (Loading/Empty/Error/Success), SafeArea, and code slop.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFileSync } from 'node:child_process';

const __toolsDir = path.dirname(fileURLToPath(import.meta.url));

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

function detectMobileDir(ws) {
    const candidates = ['.', 'mobile-app', 'mobile', 'mobile_app', 'app_mobile', 'flutter', 'flutter_app', 'client_mobile', 'app'];
    for (const rel of candidates) {
        const full = path.resolve(ws, rel);
        if (fs.existsSync(path.join(full, 'pubspec.yaml'))) {
            return { type: 'flutter', dir: full };
        }
        if (fs.existsSync(path.join(full, 'package.json')) && fs.existsSync(path.join(full, 'app.json'))) {
            return { type: 'expo', dir: full };
        }
    }
    return null;
}

function walkFiles(dir, exts, results = []) {
    if (!fs.existsSync(dir)) return results;
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        if (['.git', '.dart_tool', 'build', 'node_modules', 'ios', '.idea'].includes(entry.name)) continue;
        const full = path.join(dir, entry.name);
        if (entry.isDirectory()) {
            walkFiles(full, exts, results);
        } else if (exts.some((e) => entry.name.toLowerCase().endsWith(e))) {
            results.push(full);
        }
    }
    return results;
}

function main() {
    const args = parseArgs(process.argv);
    const ws = path.resolve(args.workspace || process.cwd());
    const found = detectMobileDir(ws);
    if (!found) {
        console.log(JSON.stringify({ ok: false, error: 'Project mobile Flutter/Expo tidak ditemukan di workspace.' }, null, 2));
        process.exit(1);
    }

    const { type, dir } = found;
    let score = 100;
    const issues = [];

    const assetImages = walkFiles(path.join(dir, 'assets'), ['.png', '.jpg', '.jpeg', '.webp', '.svg', '.json']);
    const richRasterAssets = assetImages.filter((p) => {
        const ext = path.extname(p).toLowerCase();
        if (!['.png', '.jpg', '.jpeg', '.webp'].includes(ext)) return false;
        try {
            return fs.statSync(p).size >= 10240;
        } catch {
            return false;
        }
    });

    if (assetImages.length < 2) {
        score -= 18;
        issues.push(`Aset visual mobile minim (${assetImages.length} file di assets/): aplikasi/game wajib punya aset ikon, ilustrasi, atau sprite nyata, bukan kotak kosong.`);
    }
    if (richRasterAssets.length < 2) {
        score -= 14;
        issues.push(`Aset artwork/banner resolusi tinggi (PNG/JPG/WebP >=10KB hasil image-generator) masih kurang (${richRasterAssets.length} file): hindari mengandalkan segitiga/kapsul SVG atau CustomPainter polos!`);
    }

    const sourceFiles = type === 'flutter'
        ? walkFiles(path.join(dir, 'lib'), ['.dart'])
        : [
            ...walkFiles(path.join(dir, 'src'), ['.tsx', '.ts', '.jsx', '.js']),
            ...walkFiles(path.join(dir, 'app'), ['.tsx', '.ts', '.jsx', '.js']),
            ...['App.tsx', 'App.jsx', 'App.ts', 'App.js'].map((f) => path.join(dir, f)).filter((p) => fs.existsSync(p)),
        ];
    let audioFiles = [];
    let combinedCode = '';
    const bloatedFiles = [];
    for (const sf of sourceFiles) {
        const txt = fs.readFileSync(sf, 'utf8');
        combinedCode += `\n${txt}`;
        const lines = txt.split('\n').length;
        if (lines > 550) bloatedFiles.push(`${path.relative(dir, sf)} (${lines} baris)`);
    }

    if (sourceFiles.length < 3) {
        score -= 20;
        issues.push(`Struktur layar terlalu tipis (${sourceFiles.length} file UI).`);
    }
    if (bloatedFiles.length > 0) {
        score -= 8;
        issues.push(`Widget/layar terlalu gemuk belum dimodularisasi: ${bloatedFiles.join(', ')}.`);
    }

    const todoMatches = (combinedCode.match(/\b(TODO|FIXME|Placeholder\(\)|Colors\.grey\s*,\s*child:\s*SizedBox)\b/g) || []).length;
    if (todoMatches > 0) {
        score -= Math.min(18, todoMatches * 6);
        issues.push(`Ditemukan ${todoMatches} placeholder/TODO mentah di kode UI mobile.`);
    }

    if (type === 'flutter') {
        const hasTheme = /ThemeData|ColorScheme|GoogleFonts|TextTheme/.test(combinedCode);
        const hasSafeArea = /SafeArea|SliverAppBar|Scaffold/.test(combinedCode);
        const hasLoading = /CircularProgressIndicator|Shimmer|LinearProgressIndicator|isLoading/.test(combinedCode);
        const hasErrorRetry = /Coba Lagi|Retry|onRetry|hasError|errorMessage/.test(combinedCode);
        const hasEmptyState = /Empty|Belum ada|Kosong|isEmpty/.test(combinedCode);

        if (!hasTheme) {
            score -= 12;
            issues.push('Belum ada design tokens ThemeData / ColorScheme / Typography konsisten.');
        }
        if (!hasSafeArea) {
            score -= 10;
            issues.push('Belum memakai SafeArea pada layar mobile.');
        }
        if (!hasLoading || !hasErrorRetry || !hasEmptyState) {
            score -= 12;
            issues.push('4 UI state belum lengkap (Loading, Empty State berilustrasi, Error + Coba Lagi, Success).');
        }

        const hasSrcATopMask = /ColorFilter\.mode\([^)]*BlendMode\.srcATop\)/.test(combinedCode);
        if (hasSrcATopMask) {
            score -= 14;
            issues.push('Ditemukan ColorFilter.mode(..., BlendMode.srcATop) yang menimpa latar kartu menjadi kotak abu-abu polos seragam (gunakan grayscale matrix + Opacity).');
        }

        const hasMotionCraft = /AnimatedContainer|AnimatedSwitcher|AnimatedScale|TweenAnimationBuilder|PageRouteBuilder|AnimatedOpacity/.test(combinedCode);
        if (!hasMotionCraft) {
            score -= 10;
            issues.push('Desain mobile masih terasa kaku/statis: belum ada transisi/animasi halus (AnimatedSwitcher, AnimatedContainer, AnimatedScale, PageRouteBuilder).');
        }

        const hasResponsiveTitle = /OrientationBuilder|LayoutBuilder/.test(combinedCode);
        if (!hasResponsiveTitle) {
            score -= 10;
            issues.push('Belum ada LayoutBuilder / OrientationBuilder untuk responsivitas landscape vs portrait pada menu utama.');
        }

        if (/\$scheme:\/\/\$host:8000\b/.test(combinedCode)) {
            score -= 10;
            issues.push('AppConfig kIsWeb masih menembak port :8000 statis (berisiko 404 ke server Kantor AI saat Live Preview).');
        }

        audioFiles = walkFiles(path.join(dir, 'assets'), ['.wav', '.mp3', '.ogg', '.m4a', '.aac']);
        const mentionsAudio = /bgmVolume|sfxVolume|bgm_asset|assets\/audio\//i.test(combinedCode);
        const isGameCode = /\b(?:FlameGame|GameLoop|WorldMap|SpriteComponent)\b|flame\/game\.dart/i.test(combinedCode);
        if ((mentionsAudio || isGameCode) && audioFiles.length < 3) {
            score -= 18;
            issues.push(`Fitur audio/suara game belum nyata (${audioFiles.length} file audio di assets/): jangan hanya pasang slider BGM/SFX palsu tanpa file .wav/.mp3 dan AudioService aktif!`);
        }

        if (/\bawait\s+[\w.]*playBgm\s*\(/.test(combinedCode)) {
            score -= 15;
            issues.push('Pemanggilan `await ...playBgm(...)` terdeteksi memblokir alur async (berisiko membekukan layar loading Safari Web — panggil non-blocking / setelah `_loading = false`).');
        }

        const fontFiles = walkFiles(path.join(dir, 'assets'), ['.ttf', '.otf']);
        if (/GoogleFonts\./.test(combinedCode) && fontFiles.length === 0) {
            score -= 10;
            issues.push('Memakai `GoogleFonts` tanpa bundel `.ttf`/`.otf` lokal di `assets/fonts/` (berisiko gagal render font saat offline).');
        }

        const webBuildDir = path.join(dir, 'build', 'web');
        const bootstrapJs = path.join(webBuildDir, 'flutter_bootstrap.js');
        if (fs.existsSync(bootstrapJs)) {
            const bsTxt = fs.readFileSync(bootstrapJs, 'utf8');
            const usesLocalCk = /"useLocalCanvasKit"\s*:\s*true/.test(bsTxt) && fs.existsSync(path.join(webBuildDir, 'canvaskit'));
            if (!usesLocalCk && /gstatic\.com\/flutter-canvaskit/.test(bsTxt)) {
                score -= 15;
                issues.push('Build `build/web` masih mengarah ke CDN `gstatic.com/flutter-canvaskit` (wajib rebuild memakai `--no-web-resources-cdn`).');
            }
        }

        if (isGameCode) {
            const hasSpritePng = assetImages.some((p) => /hero|player|character|enemy|boss|sprite/i.test(path.basename(p)) && p.toLowerCase().endsWith('.png'));
            const drawsSpriteImage = /drawImageRect|drawImageNine|Image\.asset/.test(combinedCode);
            const drawsCloudCapsule = /_TitleCloudPainter|drawRRect\([^)]*Radius\.circular\(10\)/.test(combinedCode);
            const hasAdminMapUi = sourceFiles.some((sf) => /(?:title_screen|world_map)/i.test(path.basename(sf)) && /SearchBar\(|FilterChip\(/.test(fs.readFileSync(sf, 'utf8')));
            if (!hasSpritePng || !drawsSpriteImage) {
                score -= 14;
                issues.push('Sprite karakter/musuh/boss game masih terdeteksi minim PNG transparan / masih mengandalkan kotak drawRect CustomPainter.');
            }
            if (drawsCloudCapsule) {
                score -= 10;
                issues.push('Masih menggambar awan kapsul/kotak drawRRect di atas kanvas game.');
            }
            if (hasAdminMapUi) {
                score -= 12;
                issues.push('Title Screen / World Map game masih memakai komponen formulir admin (`SearchBar`/`FilterChip`) alih-alih eksplorasi visual game.');
            }
        }

        const manifestPath = path.join(dir, 'android', 'app', 'src', 'main', 'AndroidManifest.xml');
        if (fs.existsSync(manifestPath)) {
            const manifest = fs.readFileSync(manifestPath, 'utf8');
            if (/android:label="(?:flutter_app|mobile|example|app)"/i.test(manifest)) {
                score -= 12;
                issues.push('AndroidManifest android:label masih nama template default.');
            }
            if (!manifest.includes('NormalTheme') || !manifest.includes('android.intent.action.MAIN')) {
                score -= 12;
                issues.push('AndroidManifest belum lengkap (wajib NormalTheme + intent-filter MAIN/LAUNCHER agar tidak macet saat launch Android).');
            }
        }

        const pragmaExecuteMatches = combinedCode.match(
            /\.execute\s*\(\s*['"][^'"]*PRAGMA\s+(?:journal_mode|busy_timeout|synchronous|wal_checkpoint|cache_size|temp_store|locking_mode)\b/gi,
        );
        if (pragmaExecuteMatches && pragmaExecuteMatches.length > 0) {
            score -= 25;
            issues.push(
                'FATAL Android crash: ditemukan `db.execute(\'PRAGMA journal_mode/busy_timeout/...\')` pada `sqflite` — Android SQLiteDatabase.execSQL() melempar exception untuk PRAGMA yang mengembalikan baris dan membuat APK stuck selamanya di splash screen! Wajib pakai `rawQuery(...)` di dalam `try/catch`.',
            );
        }

        const mainDartPath = path.join(dir, 'lib', 'main.dart');
        if (fs.existsSync(mainDartPath)) {
            const mainTxt = fs.readFileSync(mainDartPath, 'utf8');
            const mainIdx = mainTxt.search(/\bmain\s*\(/);
            const runAppIdx = mainTxt.search(/\brunApp\s*\(/);
            if (mainIdx !== -1 && runAppIdx > mainIdx) {
                const preRunApp = mainTxt.slice(mainIdx, runAppIdx);
                const dangerousPreAwait = /\bawait\s+[\w.]*\.(?:init|ensureInitialized|openDatabase|getInstance|initializeApp|openBox|playBgm)\s*\(/.test(preRunApp);
                const hasTryCatchInPre = /\btry\s*\{/.test(preRunApp) && /\bcatch\b/.test(preRunApp);
                if (dangerousPreAwait && !hasTryCatchInPre) {
                    score -= 20;
                    issues.push(
                        'FATAL Android/iOS splash-freeze risk: ada `await ...init()/ensureInitialized()/openDatabase()` di `main()` sebelum `runApp(...)` tanpa `try/catch` + fallback. Bila inisialisasi gagal di HP nyata, `runApp()` tidak pernah terpanggil dan layar stuck di logo splash/hitam.',
                    );
                }
            }
        }

        const iconPath = path.join(dir, 'android', 'app', 'src', 'main', 'res', 'mipmap-xxhdpi', 'ic_launcher.png');
        if (!fs.existsSync(iconPath)) {
            score -= 10;
            issues.push('Icon launcher ic_launcher.png resolusi tinggi (mipmap-xxhdpi) belum tersedia.');
        }

        const opaqueStickerAssets = (() => {
            const candidates = assetImages.filter((p) => {
                const base = path.basename(p).toLowerCase();
                if (/(?:pattern|banner|wallpaper|background|_bg\b|backdrop|splash|cover)/.test(base)) return false;
                return base.endsWith('.png') && /(?:service|icon|mascot|sticker|badge|character|enemy|boss)/.test(base);
            });
            if (candidates.length === 0) return [];
            const venvPy = path.join(__toolsDir, 'venv', 'bin', 'python');
            if (fs.existsSync(venvPy)) {
                try {
                    const out = execFileSync(venvPy, [
                        '-c',
                        'import json, sys; from PIL import Image; bad=[]\nfor p in sys.argv[1:]:\n  try:\n    im=Image.open(p).convert("RGBA"); w,h=im.size\n    cs=[im.getpixel(pt) for pt in [(2,2),(w-3,2),(2,h-3),(w-3,h-3)]]\n    if all(px[3]>=240 for px in cs):\n      bad.append(p)\n  except Exception: pass\nprint(json.dumps(bad))',
                        ...candidates,
                    ], { encoding: 'utf8', timeout: 8000 });
                    const parsed = JSON.parse(out.trim() || '[]');
                    if (Array.isArray(parsed)) return parsed;
                } catch { }
            }
            return candidates.filter((p) => {
                try {
                    const buf = fs.readFileSync(p);
                    if (buf.length < 26 || buf.toString('ascii', 1, 4) !== 'PNG') return false;
                    const colorType = buf.readUInt8(25);
                    return colorType === 2 || colorType === 0;
                } catch {
                    return false;
                }
            });
        })();
        if (opaqueStickerAssets.length > 0) {
            score -= 12;
            const names = opaqueStickerAssets.map((p) => path.basename(p)).join(', ');
            issues.push(`Aset PNG ikon/stiker/maskot masih punya 4 sudut latar solid (belum transparan alfa penuh): ${names}. Risiko tampil stiker kotak putih/biru menempel di atas kartu — wajib hapus background menjadi PNG transparan!`);
        }

        const tightButtonWrapFiles = sourceFiles.filter((sf) => {
            const txt = fs.readFileSync(sf, 'utf8');
            const hasTightBackFlex = /Expanded\s*\(\s*flex:\s*1\b[\s\S]{0,160}?(?:Kembali|Batal|Tutup)/.test(txt);
            const hasTightSizedBtn = /SizedBox\s*\([\s\S]{0,80}?width:\s*(?:[5-9]\d|1[0-2]\d)\b[\s\S]{0,160}?(?:Kembali|Batal|Tutup)/.test(txt);
            const hasUnprotectedRowButton = /(?:OutlinedButton|TextButton)[\s\S]{0,140}?(?:Kembali|Batal|Tutup)/.test(txt)
                && !/softWrap:\s*false|maxLines:\s*1|FittedBox/.test(txt);
            return hasTightBackFlex || hasTightSizedBtn || hasUnprotectedRowButton;
        });
        if (tightButtonWrapFiles.length > 0) {
            score -= 10;
            const files = tightButtonWrapFiles.map((p) => path.relative(dir, p)).join(', ');
            issues.push(`Risiko tombol teks pendek ('Kembali'/'Batal'/'Tutup') patah ke >=2 baris (contoh 'Kembal\\ni') di layar sempit pada: ${files}. Beri proporsi flex/lebar memadai (>=132dp) + maxLines: 1, softWrap: false / FittedBox(fit: BoxFit.scaleDown).`);
        }

        const boxedOnboardingFiles = sourceFiles.filter((sf) => {
            if (!/(?:onboard|welcome|entry|splash)/i.test(path.basename(sf))) return false;
            const txt = fs.readFileSync(sf, 'utf8');
            return /BoxDecoration\s*\([\s\S]{0,220}?color\s*:[\s\S]{0,260}?Image\.asset\s*\([\s\S]{0,120}?(?:mascot|hero|courier|ilustra)/i.test(txt);
        });
        if (boxedOnboardingFiles.length > 0) {
            score -= 8;
            const files = boxedOnboardingFiles.map((p) => path.relative(dir, p)).join(', ');
            issues.push(`Maskot/ilustrasi onboarding pada ${files} masih terkurung kotak berwarna/bingkai di atas gradien (kesannya tempelan kotak). Integrasikan maskot transparan menyatu alami dengan latar atau kurva UI.`);
        }

        const clippedBottomNavTracking = sourceFiles.filter((sf) => {
            if (!/(?:tracking|track|map|active)/i.test(path.basename(sf))) return false;
            const txt = fs.readFileSync(sf, 'utf8');
            const hasBottomNavClearance = /kBottomNavigationBarHeight|padding:\s*const\s*EdgeInsets\.only\([^)]*bottom:\s*(?:[7-9]\d|1\d\d)|SizedBox\s*\(\s*height:\s*(?:[7-9]\d|1\d\d)/.test(txt);
            const hasPinnedBottomCard = /Positioned\s*\([\s\S]{0,120}?bottom:\s*(?:0|[1-9]|1\d)\b|DraggableScrollableSheet/.test(txt);
            return hasPinnedBottomCard && !hasBottomNavClearance;
        });
        if (clippedBottomNavTracking.length > 0) {
            score -= 8;
            const files = clippedBottomNavTracking.map((p) => path.relative(dir, p)).join(', ');
            issues.push(`Kartu/sheet bawah pada layar tracking/peta (${files}) berisiko terpotong oleh BottomNavigationBar — beri clearance bottom padding memadai agar kartu tidak kepotong.`);
        }

        const sparseAuthFiles = sourceFiles.filter((sf) => {
            if (!/(?:auth|login|signin)/i.test(path.basename(sf))) return false;
            const txt = fs.readFileSync(sf, 'utf8');
            const hasFullHeightCenterOrFooter = /LayoutBuilder|ConstrainedBox\s*\(\s*constraints:\s*BoxConstraints\s*\(\s*minHeight|Spacer\(|mainAxisAlignment:\s*MainAxisAlignment\.spaceBetween/.test(txt);
            return /SingleChildScrollView/.test(txt) && !hasFullHeightCenterOrFooter;
        });
        if (sparseAuthFiles.length > 0) {
            score -= 6;
            const files = sparseAuthFiles.map((p) => path.relative(dir, p)).join(', ');
            issues.push(`Layar Auth/Login (${files}) memakai SingleChildScrollView tanpa minHeight/LayoutBuilder/footer pengisi — berisiko menyisakan ~35% ruang kosong di bagian bawah layar portrait dan potensi header terpotong saat landscape.`);
        }

        const truncatedOrderCodeFiles = sourceFiles.filter((sf) => {
            const txt = fs.readFileSync(sf, 'utf8');
            return /Order\s+Berjalan[\s\S]{0,180}?overflow:\s*TextOverflow\.ellipsis|#[A-Z]{2,5}-\d{3,}[\s\S]{0,120}?overflow:\s*TextOverflow\.ellipsis/.test(txt);
        });
        if (truncatedOrderCodeFiles.length > 0) {
            score -= 6;
            const files = truncatedOrderCodeFiles.map((p) => path.relative(dir, p)).join(', ');
            issues.push(`Nomor resi / kode order di ${files} berisiko terpotong elipsis ('#AK-202...') karena satu baris dengan badge status — tampilkan kode resi penuh pada baris tersendiri.`);
        }

        const outDirCheck = path.join(ws, 'docs', 'audit-ui');
        const mobilePngs = fs.existsSync(outDirCheck)
            ? fs.readdirSync(outDirCheck).filter((f) => /^mobile-app-.*\.png$/i.test(f))
            : [];
        const hasMultiStepForm = /(?:currentStep|Detail Muatan|Stepper)\b/i.test(combinedCode)
            && /step\s*2/i.test(combinedCode);
        if (hasMultiStepForm) {
            const hasStep2Proof = mobilePngs.some((f) => /step[-_]?2|wizard[-_]?2|detail[-_]?muatan/i.test(f));
            if (!hasStep2Proof) {
                score -= 12;
                issues.push('Form multi-step Mobile (Step 2 / Step 3) BELUM ada bukti screenshot di docs/audit-ui/ (`mobile-app-*step2*.png`). DILARANG skor 100 sebelum Step 2 & Step 3 diuji dan dipotret langsung!');
            }
        }
        const liveSummaryPath = path.join(outDirCheck, 'mobile-live-summary.json');
        if (fs.existsSync(liveSummaryPath)) {
            try {
                const live = JSON.parse(fs.readFileSync(liveSummaryPath, 'utf8'));
                if ((live?.auto_visual_score ?? 100) < 100 && Array.isArray(live?.auto_issues)) {
                    const filteredLive = live.auto_issues.filter((iss) => {
                        if (mobilePngs.length >= 8 && /baru berpindah ke 1 layar unik/i.test(iss)) return false;
                        if (!hasMultiStepForm && /Form multi-step Mobile/i.test(iss)) return false;
                        return true;
                    });
                    if (filteredLive.length > 0) {
                        score -= Math.min(15, 100 - live.auto_visual_score);
                        for (const iss of filteredLive) {
                            issues.push(`[Live Mobile] ${iss}`);
                        }
                    }
                }
            } catch { }
        }
    } else if (type === 'expo') {
        const appJsonPath = path.join(dir, 'app.json');
        if (fs.existsSync(appJsonPath)) {
            try {
                const appJson = JSON.parse(fs.readFileSync(appJsonPath, 'utf8'));
                const expo = appJson.expo || appJson;
                const pkg = String(expo?.android?.package || '');
                if (!pkg || pkg.startsWith('com.example.')) {
                    score -= 12;
                    issues.push('app.json expo.android.package belum disetel atau masih memakai com.example.*.');
                }
                const iconRel = String(expo?.icon || '');
                if (!iconRel || !fs.existsSync(path.join(dir, iconRel))) {
                    score -= 10;
                    issues.push('Icon aplikasi pada app.json (expo.icon) belum tersedia di disk.');
                }
            } catch { }
        }
        const hasSafeArea = /SafeAreaView|SafeAreaProvider|useSafeAreaInsets/.test(combinedCode);
        const hasLoading = /ActivityIndicator|isLoading|Skeleton/.test(combinedCode);
        const hasErrorRetry = /Coba Lagi|Retry|onRetry|error/i.test(combinedCode);
        const hasEmptyState = /Empty|Belum ada|Kosong|isEmpty/i.test(combinedCode);
        if (!hasSafeArea) {
            score -= 10;
            issues.push('Expo/React Native belum memakai SafeAreaView / SafeAreaProvider.');
        }
        if (!hasLoading || !hasErrorRetry || !hasEmptyState) {
            score -= 12;
            issues.push('4 UI state Expo belum lengkap (Loading, Empty State, Error + Coba Lagi, Success).');
        }
    }

    const payload = {
        ok: true,
        mobile_type: type,
        mobile_dir: path.relative(ws, dir) || '.',
        asset_files_count: assetImages.length,
        rich_raster_assets_count: richRasterAssets.length,
        audio_assets_count: typeof audioFiles !== 'undefined' ? audioFiles.length : 0,
        ui_source_files_count: sourceFiles.length,
        auto_mobile_score: Math.max(0, Math.min(100, score)),
        auto_issues: issues,
    };
    const outDir = path.join(ws, 'docs', 'audit-ui');
    fs.mkdirSync(outDir, { recursive: true });
    fs.writeFileSync(path.join(outDir, 'mobile-summary.json'), JSON.stringify(payload, null, 2));
    console.log(JSON.stringify(payload, null, 2));
}

main();
