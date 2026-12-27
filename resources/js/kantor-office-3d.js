import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

const ROLE_PALETTE = {
    pm: 0x2563eb,
    uiux: 0xe11d48,
    backend: 0x059669,
    mobile: 0x0284c7,
    qa: 0xd97706,
    security: 0x4f46e5,
    ugc_strategist: 0x2563eb,
    ugc_script: 0xe11d48,
    ugc_producer: 0x7c3aed,
    ugc_reviewer: 0xd97706,
    ugc_qc: 0x059669,
};

// Angled ergonomically so live monitors & faces are visible from the default isometric view!
const DESK_COORDINATES = [
    { x: -3.9, z: -1.5, rotY: Math.PI / 2.4 },
    { x: -3.9, z: 1.5, rotY: Math.PI / 2.4 },
    { x: 3.9, z: -1.5, rotY: -Math.PI / 2.4 },
    { x: 3.9, z: 1.5, rotY: -Math.PI / 2.4 },
    { x: -3.9, z: 4.5, rotY: Math.PI / 2.4 },
    { x: 3.9, z: 4.5, rotY: -Math.PI / 2.4 },
];

const ACCOUNT_STATUS_COLORS = {
    active: 0x10b981,
    cooldown: 0xf59e0b,
    auth_required: 0xef4444,
    disabled: 0x94a3b8,
};

const STATUS_META = {
    working: {
        label: 'Sedang Bekerja',
        pillClass: 'border-blue-300 bg-blue-600 text-white',
        cardBadgeClass: 'border-blue-200 bg-blue-50 text-blue-700',
        dotColor: '#2563eb',
    },
    reviewing: {
        label: 'Sedang Review',
        pillClass: 'border-amber-300 bg-amber-600 text-white',
        cardBadgeClass: 'border-amber-200 bg-amber-50 text-amber-700',
        dotColor: '#d97706',
    },
    auditing: {
        label: 'Sedang Audit',
        pillClass: 'border-indigo-300 bg-indigo-600 text-white',
        cardBadgeClass: 'border-indigo-200 bg-indigo-50 text-indigo-700',
        dotColor: '#4f46e5',
    },
    waiting: {
        label: 'Menunggu',
        pillClass: 'border-amber-300 bg-amber-100 text-amber-800',
        cardBadgeClass: 'border-amber-200 bg-amber-50 text-amber-700',
        dotColor: '#d97706',
    },
    done: {
        label: 'Selesai',
        pillClass: 'border-emerald-300 bg-emerald-600 text-white',
        cardBadgeClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        dotColor: '#059669',
    },
    failed: {
        label: 'Perlu Revisi',
        pillClass: 'border-rose-300 bg-rose-600 text-white',
        cardBadgeClass: 'border-rose-200 bg-rose-50 text-rose-700',
        dotColor: '#e11d48',
    },
    stopped: {
        label: 'Dihentikan',
        pillClass: 'border-slate-300 bg-slate-600 text-white',
        cardBadgeClass: 'border-slate-300 bg-slate-100 text-slate-700',
        dotColor: '#64748b',
    },
    idle: {
        label: 'Tidak Bekerja',
        pillClass: 'border-slate-200 bg-slate-100 text-slate-600',
        cardBadgeClass: 'border-slate-200 bg-slate-100 text-slate-600',
        dotColor: '#64748b',
    },
};

function drawRoleMonitorScreen(ctx, slug, status, fileName, tick) {
    const w = ctx.canvas.width;
    const h = ctx.canvas.height;
    const isActive = status === 'working' || status === 'reviewing' || status === 'auditing';

    // Always draw rich, realistic workspace UI per role (never blank/polos!), with status overlay banner
    if (slug === 'pm') {
        ctx.fillStyle = '#f8fafc';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#1d4ed8';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 16px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('PRD & KANBAN  •  IYAN (PM)', 14, 22);

        const cols = ['BACKLOG', 'IN PROGRESS', 'DONE'];
        cols.forEach((col, i) => {
            const cx = 14 + i * 164;
            ctx.fillStyle = '#e2e8f0';
            ctx.fillRect(cx, 46, 152, h - 86);
            ctx.fillStyle = '#1e3a8a';
            ctx.font = 'bold 12px ui-sans-serif, system-ui, sans-serif';
            ctx.fillText(col, cx + 10, 66);

            for (let c = 0; c < 3; c++) {
                const highlight = isActive && i === 1 && c === (Math.floor(tick / 10) % 3);
                ctx.fillStyle = highlight ? '#2563eb' : '#ffffff';
                ctx.fillRect(cx + 8, 78 + c * 46, 136, 36);
                ctx.fillStyle = highlight ? '#bfdbfe' : '#64748b';
                ctx.fillRect(cx + 16, 88 + c * 46, 92, 6);
                ctx.fillStyle = highlight ? '#93c5fd' : '#cbd5e1';
                ctx.fillRect(cx + 16, 100 + c * 46, 64, 5);
            }
        });
    } else if (slug === 'uiux') {
        ctx.fillStyle = '#f1f5f9';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#e11d48';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 16px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('FIGMA DESIGN STUDIO  •  WINDA', 14, 22);

        // Left tool rail
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(10, 44, 56, h - 82);
        ['#2563eb', '#3b82f6', '#e11d48', '#10b981', '#f59e0b'].forEach((sw, i) => {
            ctx.fillStyle = sw;
            ctx.fillRect(22, 56 + i * 32, 32, 22);
        });

        // Web artboard
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(82, 46, 250, 192);
        ctx.fillStyle = '#1d4ed8';
        ctx.fillRect(82, 46, 250, 32);
        ctx.fillStyle = '#dbeafe';
        ctx.fillRect(96, 90, 104, 56);
        ctx.fillRect(212, 90, 106, 56);
        ctx.fillStyle = '#bfdbfe';
        ctx.fillRect(96, 158, 222, 64);

        // Mobile artboard
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(352, 46, 140, 192);
        ctx.fillStyle = '#2563eb';
        ctx.fillRect(352, 46, 140, 28);
        ctx.fillStyle = '#eff6ff';
        ctx.fillRect(364, 86, 116, 56);
        ctx.fillStyle = '#3b82f6';
        ctx.fillRect(364, 154, 116, 28);
        ctx.fillStyle = '#e2e8f0';
        ctx.fillRect(364, 194, 116, 30);

        if (isActive) {
            const curX = 160 + Math.sin(tick * 0.14) * 110 + 90;
            const curY = 120 + Math.cos(tick * 0.11) * 48;
            ctx.fillStyle = '#e11d48';
            ctx.beginPath();
            ctx.moveTo(curX, curY);
            ctx.lineTo(curX + 18, curY + 12);
            ctx.lineTo(curX + 6, curY + 20);
            ctx.closePath();
            ctx.fill();
        }
    } else if (slug === 'backend') {
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#1e293b';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#34d399';
        ctx.font = 'bold 15px ui-monospace, monospace';
        ctx.fillText('VS CODE  •  ALIF BACKEND & WEB', 14, 22);

        const lines = [
            ['#60a5fa', 'class BookingController extends Controller {'],
            ['#34d399', '  public function store(StoreBookingRequest $req)'],
            ['#cbd5e1', '  {'],
            ['#fbbf24', '    return DB::transaction(function () use ($req) {'],
            ['#a78bfa', '      $booking = Booking::create($req->validated());'],
            ['#38bdf8', '      return new BookingResource($booking);'],
            ['#fbbf24', '    });'],
            ['#cbd5e1', '  }'],
            ['#4ade80', '  ✓ PHPUnit: 24 tests passed (0 failed)'],
        ];
        ctx.font = '14px ui-monospace, monospace';
        const offset = isActive ? Math.floor(tick / 5) % lines.length : 0;
        for (let i = 0; i < 7; i++) {
            const [color, text] = lines[(offset + i) % lines.length];
            ctx.fillStyle = color;
            ctx.fillText(text, 16, 62 + i * 26);
        }
    } else if (slug === 'mobile') {
        ctx.fillStyle = '#0c4a6e';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#0284c7';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-monospace, monospace';
        ctx.fillText('FLUTTER IDE  •  IWAR MOBILE APP', 14, 22);

        ctx.fillStyle = '#0f172a';
        ctx.fillRect(14, 46, 300, h - 86);
        ctx.font = '13px ui-monospace, monospace';
        const code = [
            'Widget build(BuildContext ctx) {',
            '  return Scaffold(',
            '    appBar: AppBar(title: Text("App")),',
            '    body: SafeArea(',
            '      child: BookingListView(),',
            '    ),',
            '  );',
        ];
        code.forEach((line, i) => {
            ctx.fillStyle = i % 2 === 0 ? '#38bdf8' : '#e2e8f0';
            ctx.fillText(line, 24, 72 + i * 24);
        });

        // Phone Simulator
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(334, 46, 160, h - 86);
        ctx.fillStyle = '#1d4ed8';
        ctx.fillRect(334, 46, 160, 32);
        const shift = isActive ? (tick * 3) % 24 : 0;
        ctx.fillStyle = '#dbeafe';
        ctx.fillRect(348, 90 + (shift % 14), 132, 38);
        ctx.fillStyle = '#bfdbfe';
        ctx.fillRect(348, 140 + (shift % 14), 132, 38);
        ctx.fillStyle = '#2563eb';
        ctx.fillRect(348, 192, 132, 26);
    } else if (slug === 'qa') {
        ctx.fillStyle = '#fffbeb';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#d97706';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('QA VISUAL & TEST RUNNER  •  ADI', 14, 22);

        const checks = [
            '✓ Desktop 1480x826 Layout Verified',
            '✓ Mobile 390x844 Responsive Passed',
            '✓ Zero Browser Console Errors',
            '✓ API & Auth Flow 200 OK',
            '✓ Screenshot Artifacts Captured',
        ];
        ctx.font = 'bold 15px ui-monospace, monospace';
        checks.forEach((line, idx) => {
            const lit = !isActive || idx <= (Math.floor(tick / 6) % 5);
            ctx.fillStyle = lit ? '#059669' : '#94a3b8';
            ctx.fillText(line, 20, 72 + idx * 34);
        });
    } else if (slug === 'security') {
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#4f46e5';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-monospace, monospace';
        ctx.fillText('OWASP SECURITY AUDITOR  •  IKRAM', 14, 22);

        const checks = [
            '🛡 SQL Injection Audit ...... PASS',
            '🛡 XSS Output Escaping ...... PASS',
            '🛡 CSRF & Rate Limiter ...... PASS',
            '🛡 IDOR / RBAC Policies ..... SCAN',
            '🛡 File Upload MIME Check ... PASS',
        ];
        ctx.font = 'bold 15px ui-monospace, monospace';
        checks.forEach((line, idx) => {
            ctx.fillStyle = isActive && idx === (Math.floor(tick / 5) % 5) ? '#fbbf24' : '#34d399';
            ctx.fillText(line, 20, 72 + idx * 34);
        });
    } else if (slug === 'ugc_strategist') {
        ctx.fillStyle = '#eff6ff';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#2563eb';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('AFFILIATE RADAR & HOOK  •  RAKA', 14, 22);

        ['🔥 Viral Skincare', '📦 Smart Blender', '💡 Ringlight Clip'].forEach((card, i) => {
            const cx = 14 + i * 164;
            const act = isActive && i === (Math.floor(tick / 8) % 3);
            ctx.fillStyle = act ? '#1d4ed8' : '#ffffff';
            ctx.fillRect(cx, 50, 152, 185);
            ctx.fillStyle = act ? '#ffffff' : '#1e3a8a';
            ctx.font = 'bold 13px ui-sans-serif, system-ui, sans-serif';
            ctx.fillText(card, cx + 10, 76);
            ctx.fillStyle = act ? '#bfdbfe' : '#93c5fd';
            ctx.fillRect(cx + 12, 96, 128, 70);
            ctx.fillStyle = act ? '#93c5fd' : '#cbd5e1';
            ctx.fillRect(cx + 12, 180, 100, 12);
        });
    } else if (slug === 'ugc_script') {
        ctx.fillStyle = '#fff1f2';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#e11d48';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('SCRIPT & SCENE PLAN  •  SINTA', 14, 22);

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(14, 48, 300, 190);
        ctx.fillStyle = '#be123c';
        ctx.font = 'bold 13px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('HOOK 0–3s: "Jangan skip kalau..."', 24, 76);
        for (let i = 0; i < 4; i++) {
            ctx.fillStyle = i % 2 === 0 ? '#fecdd3' : '#e2e8f0';
            ctx.fillRect(24, 96 + i * 30, 260, 16);
        }

        ctx.fillStyle = '#0f172a';
        ctx.fillRect(330, 48, 166, 190);
        ctx.fillStyle = '#fda4af';
        ctx.font = '12px ui-monospace, monospace';
        ctx.fillText('9:16 PROMPT', 344, 72);
        ctx.fillStyle = '#38bdf8';
        ctx.fillText('{"ratio":"9:16"}', 344, 102);
    } else if (slug === 'ugc_producer') {
        ctx.fillStyle = '#0f172a';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#7c3aed';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('GEMINI MOTION STUDIO  •  DITO', 14, 22);

        // 9:16 Vertical Viewport preview in center
        ctx.fillStyle = '#1e1b4b';
        ctx.fillRect(20, 46, 110, 178);
        ctx.fillStyle = '#a78bfa';
        ctx.fillRect(34, 62, 82, 130);

        // Timeline tracks
        const playhead = 155 + ((tick * 10) % 310);
        ['VIDEO 9:16', 'VOICEOVER', 'CAPTION FX'].forEach((label, idx) => {
            ctx.fillStyle = '#1e293b';
            ctx.fillRect(148, 52 + idx * 54, 344, 42);
            ctx.fillStyle = idx === 0 ? '#8b5cf6' : idx === 1 ? '#10b981' : '#38bdf8';
            ctx.fillRect(156, 66 + idx * 54, 240 + (idx * 25), 18);
            ctx.fillStyle = '#ffffff';
            ctx.font = 'bold 11px ui-sans-serif, system-ui, sans-serif';
            ctx.fillText(label, 156, 62 + idx * 54);
        });
        if (isActive) {
            ctx.fillStyle = '#f43f5e';
            ctx.fillRect(playhead, 48, 4, 174);
        }
    } else if (slug === 'ugc_reviewer') {
        ctx.fillStyle = '#fffbeb';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#d97706';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('VIDEO & AUDIO REVIEW  •  TARI', 14, 22);

        // 9:16 Safe-Zone frame box
        ctx.strokeStyle = '#d97706';
        ctx.lineWidth = 3;
        ctx.strokeRect(22, 48, 108, 176);
        ctx.fillStyle = '#fef3c7';
        ctx.fillRect(26, 52, 100, 168);

        // Audio Waveform + QC items
        for (let b = 0; b < 22; b++) {
            const amp = 12 + Math.abs(Math.sin((tick * 0.25) + b * 0.7)) * 34;
            ctx.fillStyle = '#059669';
            ctx.fillRect(150 + b * 15, 106 - amp / 2, 9, amp);
        }
        ctx.fillStyle = '#1e293b';
        ctx.font = 'bold 13px ui-monospace, monospace';
        ctx.fillText('AUDIO SYNC .... CHECK', 150, 156);
        ctx.fillText('9:16 CROP SAFE . CHECK', 150, 182);
        ctx.fillText('CUTOFF CHECK ... PASS', 150, 208);
    } else if (slug === 'ugc_qc') {
        ctx.fillStyle = '#ecfdf5';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#059669';
        ctx.fillRect(0, 0, w, 34);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 15px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('POSTING PACK & QC  •  NADIA', 14, 22);

        ['✓ TikTok Shop Ready', '✓ YouTube Shorts 9:16', '✓ Instagram Reels Pack', '✓ Shopee Video Ready'].forEach((row, i) => {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(16, 48 + i * 44, 480, 34);
            ctx.fillStyle = '#065f46';
            ctx.font = 'bold 14px ui-sans-serif, system-ui, sans-serif';
            ctx.fillText(row, 28, 70 + i * 44);
        });
    } else {
        // Bos Alwi Executive Monitor
        ctx.fillStyle = '#f8fafc';
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = '#1d4ed8';
        ctx.fillRect(0, 0, w, 36);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 16px ui-sans-serif, system-ui, sans-serif';
        ctx.fillText('KANTORKU AI  •  BOS ALWI COMMAND CENTER', 16, 24);

        for (let i = 0; i < 7; i++) {
            const barH = 38 + Math.abs(Math.sin(tick * 0.08 + i)) * 120;
            ctx.fillStyle = i % 2 === 0 ? '#2563eb' : '#38bdf8';
            ctx.fillRect(36 + i * 64, h - 42 - barH, 40, barH);
        }
    }

    // Crisp Bottom Status Strip on every monitor
    const statusBarColor =
        status === 'working'
            ? '#2563eb'
            : status === 'auditing'
                ? '#4f46e5'
                : status === 'done'
                    ? '#059669'
                    : status === 'waiting'
                        ? '#d97706'
                        : '#334155';
    ctx.fillStyle = statusBarColor;
    ctx.fillRect(0, h - 30, w, 30);
    ctx.fillStyle = '#ffffff';
    ctx.font = 'bold 13px ui-monospace, monospace';
    const meta = STATUS_META[status] || STATUS_META.idle;
    const footerText = fileName ? `${meta.label.toUpperCase()} • ${fileName}` : `${meta.label.toUpperCase()} • KANTORKU AI`;
    ctx.fillText(footerText.slice(0, 44), 12, h - 10);
}

function createMonitorScreenTexture(slug) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 288;
    const ctx = canvas.getContext('2d');
    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    drawRoleMonitorScreen(ctx, slug, 'idle', null, 0);
    texture.needsUpdate = true;
    return { canvas, ctx, texture };
}

// Distinct hangout & stroll zones spread across the office so idle avatars and badges never bunch up
const WALK_LOOP_PRESETS = [
    // PM / Strategist: North-west window lounge
    [
        [-5.2, -5.0],
        [-6.1, -4.1],
        [-3.6, -4.0],
    ],
    // UI/UX / Script: Mid-west glass window promenade
    [
        [-6.1, -0.6],
        [-6.1, 2.2],
        [-5.5, 0.8],
    ],
    // Backend / Producer: North-east coffee pantry zone
    [
        [4.6, -5.3],
        [5.8, -4.6],
        [3.4, -4.1],
    ],
    // Mobile / Reviewer: Mid-east studio wing
    [
        [6.0, -0.8],
        [6.0, 2.0],
        [5.5, 0.6],
    ],
    // QA / QC: South-west collaboration corner
    [
        [-2.8, 6.4],
        [-4.9, 6.2],
        [-2.2, 5.8],
    ],
    // Security: South-east collaboration corner
    [
        [2.8, 6.4],
        [4.9, 6.2],
        [2.2, 5.7],
    ],
    // Boss Alwi: Center executive front rug
    [
        [0.0, -2.8],
        [-1.1, -1.6],
        [1.1, -1.4],
        [0.0, 0.6],
    ],
];

function computeSeatWorldPos(deskX, deskZ, rotY) {
    return new THREE.Vector3(0, 0, -0.62)
        .applyAxisAngle(new THREE.Vector3(0, 1, 0), rotY)
        .add(new THREE.Vector3(deskX, 0, deskZ));
}

function buildStylizedCharacter(slug, shirtColor, isBoss = false) {
    const isFemale = ['uiux', 'ugc_script', 'ugc_reviewer', 'ugc_qc'].includes(slug);

    // Chair stays cleanly at the desk while avatar can stand up & stroll!
    const chairGroup = new THREE.Group();

    const chairSeat = new THREE.Mesh(
        new THREE.BoxGeometry(0.56, 0.09, 0.52),
        new THREE.MeshStandardMaterial({ color: isBoss ? 0x1e293b : 0x1e3a8a, roughness: 0.58 })
    );
    chairSeat.position.set(0, 0.44, -0.04);
    chairSeat.castShadow = true;
    chairGroup.add(chairSeat);

    const chairBack = new THREE.Mesh(
        new THREE.BoxGeometry(0.5, 0.66, 0.07),
        new THREE.MeshStandardMaterial({ color: isBoss ? 0x0f172a : 0x1e40af, roughness: 0.55 })
    );
    chairBack.position.set(0, 0.8, -0.28);
    chairBack.castShadow = true;
    chairGroup.add(chairBack);

    const headrest = new THREE.Mesh(
        new THREE.BoxGeometry(0.32, 0.14, 0.08),
        new THREE.MeshStandardMaterial({ color: isBoss ? 0x2563eb : 0x3b82f6, roughness: 0.45 })
    );
    headrest.position.set(0, 1.16, -0.27);
    chairGroup.add(headrest);

    [-0.29, 0.29].forEach((ax) => {
        const arm = new THREE.Mesh(
            new THREE.BoxGeometry(0.05, 0.04, 0.34),
            new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.45, metalness: 0.2 })
        );
        arm.position.set(ax, 0.61, -0.06);
        chairGroup.add(arm);

        const armPost = new THREE.Mesh(
            new THREE.BoxGeometry(0.04, 0.16, 0.05),
            new THREE.MeshStandardMaterial({ color: 0x64748b, metalness: 0.55 })
        );
        armPost.position.set(ax, 0.52, -0.1);
        chairGroup.add(armPost);
    });

    const chairPole = new THREE.Mesh(
        new THREE.CylinderGeometry(0.04, 0.045, 0.36, 10),
        new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.65, roughness: 0.3 })
    );
    chairPole.position.set(0, 0.22, -0.06);
    chairGroup.add(chairPole);

    for (let i = 0; i < 5; i += 1) {
        const angle = (i * Math.PI * 2) / 5;
        const spoke = new THREE.Mesh(
            new THREE.BoxGeometry(0.04, 0.035, 0.26),
            new THREE.MeshStandardMaterial({ color: 0x475569, metalness: 0.6, roughness: 0.35 })
        );
        spoke.position.set(Math.sin(angle) * 0.12, 0.05, -0.06 + Math.cos(angle) * 0.12);
        spoke.rotation.y = angle;
        chairGroup.add(spoke);
    }

    const avatarGroup = new THREE.Group();
    avatarGroup.userData = { employeeSlug: slug };
    const pantMat = new THREE.MeshStandardMaterial({ color: isFemale ? 0x1e293b : 0x263449, roughness: 0.62 });
    const shoeMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.45 });

    const createLeg = (lx) => {
        const legPivot = new THREE.Group();
        legPivot.position.set(lx, 0.62, 0.02);
        const legMesh = new THREE.Mesh(new THREE.BoxGeometry(0.185, 0.52, 0.195), pantMat);
        legMesh.position.set(0, -0.26, 0);
        legMesh.castShadow = true;
        legMesh.userData = { employeeSlug: slug };
        legPivot.add(legMesh);

        const shoe = new THREE.Mesh(new THREE.BoxGeometry(0.195, 0.1, 0.25), shoeMat);
        shoe.position.set(0, -0.56, 0.03);
        shoe.castShadow = true;
        legPivot.add(shoe);

        const sole = new THREE.Mesh(
            new THREE.BoxGeometry(0.2, 0.03, 0.26),
            new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.5 })
        );
        sole.position.set(0, -0.605, 0.03);
        legPivot.add(sole);

        return legPivot;
    };

    const leftLeg = createLeg(-0.115);
    const rightLeg = createLeg(0.115);
    avatarGroup.add(leftLeg, rightLeg);

    const bodyGroup = new THREE.Group();
    avatarGroup.add(bodyGroup);

    const torso = new THREE.Mesh(
        new THREE.BoxGeometry(isFemale ? 0.44 : 0.48, 0.54, 0.27),
        new THREE.MeshStandardMaterial({ color: shirtColor, roughness: 0.36 })
    );
    torso.position.set(0, 0.9, 0.02);
    torso.castShadow = true;
    torso.userData = { employeeSlug: slug };
    bodyGroup.add(torso);

    const collar = new THREE.Mesh(
        new THREE.BoxGeometry(0.22, 0.14, 0.285),
        new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.42 })
    );
    collar.position.set(0, 1.11, 0.025);
    bodyGroup.add(collar);

    const chestBadge = new THREE.Mesh(
        new THREE.BoxGeometry(0.09, 0.11, 0.025),
        new THREE.MeshStandardMaterial({ color: isBoss ? 0xfacc15 : 0x38bdf8, roughness: 0.3 })
    );
    chestBadge.position.set(0.12, 0.98, 0.16);
    bodyGroup.add(chestBadge);

    if (isBoss) {
        const tie = new THREE.Mesh(
            new THREE.BoxGeometry(0.065, 0.29, 0.032),
            new THREE.MeshStandardMaterial({ color: 0xf59e0b, roughness: 0.28 })
        );
        tie.position.set(0, 0.95, 0.165);
        bodyGroup.add(tie);
    }

    const neck = new THREE.Mesh(
        new THREE.CylinderGeometry(0.065, 0.07, 0.09, 12),
        new THREE.MeshStandardMaterial({ color: 0xfde0be, roughness: 0.42 })
    );
    neck.position.set(0, 1.2, 0.02);
    bodyGroup.add(neck);

    const head = new THREE.Group();
    head.position.set(0, 1.4, 0.02);
    head.userData = { employeeSlug: slug };

    const skinMat = new THREE.MeshStandardMaterial({ color: 0xfde0be, roughness: 0.4 });
    const faceCyl = new THREE.Mesh(new THREE.CylinderGeometry(0.185, 0.185, 0.27, 20), skinMat);
    faceCyl.castShadow = true;
    faceCyl.userData = { employeeSlug: slug };
    head.add(faceCyl);

    const headTopCap = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.185, 0.055, 20), skinMat);
    headTopCap.position.set(0, 0.16, 0);
    head.add(headTopCap);

    const headBotCap = new THREE.Mesh(new THREE.CylinderGeometry(0.185, 0.12, 0.045, 20), skinMat);
    headBotCap.position.set(0, -0.155, 0);
    head.add(headBotCap);

    [-0.062, 0.062].forEach((ex) => {
        const eye = new THREE.Mesh(
            new THREE.BoxGeometry(0.036, 0.058, 0.025),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.15 })
        );
        eye.position.set(ex, 0.025, 0.182);
        head.add(eye);

        const glint = new THREE.Mesh(
            new THREE.BoxGeometry(0.013, 0.015, 0.028),
            new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.1 })
        );
        glint.position.set(ex + 0.008, 0.042, 0.185);
        head.add(glint);
    });

    const smile = new THREE.Mesh(
        new THREE.BoxGeometry(0.085, 0.02, 0.024),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.25 })
    );
    smile.position.set(0, -0.055, 0.182);
    head.add(smile);

    if (isFemale) {
        const hairCrown = new THREE.Mesh(
            new THREE.CylinderGeometry(0.205, 0.215, 0.12, 16),
            new THREE.MeshStandardMaterial({ color: 0xf43f5e, roughness: 0.45 })
        );
        hairCrown.position.set(0, 0.135, -0.01);
        head.add(hairCrown);

        [-0.175, 0.175].forEach((sx) => {
            const drape = new THREE.Mesh(
                new THREE.BoxGeometry(0.09, 0.34, 0.22),
                new THREE.MeshStandardMaterial({ color: 0xf43f5e, roughness: 0.45 })
            );
            drape.position.set(sx, -0.06, -0.03);
            head.add(drape);
        });

        const backDrape = new THREE.Mesh(
            new THREE.BoxGeometry(0.39, 0.36, 0.12),
            new THREE.MeshStandardMaterial({ color: 0xe11d48, roughness: 0.45 })
        );
        backDrape.position.set(0, -0.08, -0.16);
        head.add(backDrape);

        [-0.105, 0.105].forEach((cx) => {
            const blush = new THREE.Mesh(
                new THREE.BoxGeometry(0.042, 0.024, 0.024),
                new THREE.MeshStandardMaterial({ color: 0xfda4af, roughness: 0.7 })
            );
            blush.position.set(cx, -0.03, 0.178);
            head.add(blush);
        });
    } else {
        const hairColor = isBoss ? 0x0f172a : slug === 'qa' ? 0x451a03 : 0x1e293b;
        const hairMat = new THREE.MeshStandardMaterial({ color: hairColor, roughness: 0.55 });
        const hairCap = new THREE.Mesh(new THREE.BoxGeometry(0.39, 0.11, 0.39), hairMat);
        hairCap.position.set(0, 0.155, -0.01);
        head.add(hairCap);

        const hairFringe = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.065, 0.11), hairMat);
        hairFringe.position.set(0, 0.12, 0.145);
        head.add(hairFringe);

        const hairBack = new THREE.Mesh(new THREE.BoxGeometry(0.37, 0.22, 0.08), hairMat);
        hairBack.position.set(0, 0.03, -0.175);
        head.add(hairBack);

        if (isBoss) {
            const crown = new THREE.Mesh(
                new THREE.BoxGeometry(0.2, 0.075, 0.2),
                new THREE.MeshStandardMaterial({ color: 0xfacc15, metalness: 0.45, roughness: 0.25 })
            );
            crown.position.set(0, 0.24, 0);
            head.add(crown);
        }
    }

    if (isBoss || slug === 'pm' || slug === 'qa') {
        const glassMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.5, roughness: 0.2 });
        [-0.068, 0.068].forEach((gx) => {
            const frame = new THREE.Mesh(new THREE.BoxGeometry(0.095, 0.075, 0.025), glassMat);
            frame.position.set(gx, 0.025, 0.195);
            head.add(frame);
        });
        const bridge = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.018, 0.025), glassMat);
        bridge.position.set(0, 0.035, 0.195);
        head.add(bridge);
    }

    if (slug === 'backend' || slug === 'security' || slug === 'ugc_producer' || slug === 'ugc_reviewer') {
        const hpMat = new THREE.MeshStandardMaterial({ color: 0x2563eb, metalness: 0.35, roughness: 0.3 });
        const band = new THREE.Mesh(new THREE.BoxGeometry(0.43, 0.045, 0.08), hpMat);
        band.position.set(0, 0.22, 0);
        head.add(band);
        [-0.215, 0.215].forEach((hx) => {
            const cup = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.14, 0.12), hpMat);
            cup.position.set(hx, 0.02, 0);
            head.add(cup);
        });
    }

    bodyGroup.add(head);

    const armMat = new THREE.MeshStandardMaterial({ color: shirtColor, roughness: 0.4 });
    const handMat = new THREE.MeshStandardMaterial({ color: 0xfde0be, roughness: 0.42 });

    const leftArm = new THREE.Group();
    leftArm.position.set(isFemale ? -0.295 : -0.32, 1.08, 0.02);
    const lSleeve = new THREE.Mesh(new THREE.BoxGeometry(0.145, 0.36, 0.145), armMat);
    lSleeve.position.set(0, -0.14, 0.11);
    lSleeve.rotation.x = -Math.PI / 3;
    lSleeve.castShadow = true;
    leftArm.add(lSleeve);
    const lHand = new THREE.Mesh(new THREE.BoxGeometry(0.115, 0.11, 0.115), handMat);
    lHand.position.set(0, -0.23, 0.29);
    leftArm.add(lHand);
    bodyGroup.add(leftArm);

    const rightArm = new THREE.Group();
    rightArm.position.set(isFemale ? 0.295 : 0.32, 1.08, 0.02);
    const rSleeve = new THREE.Mesh(new THREE.BoxGeometry(0.145, 0.36, 0.145), armMat);
    rSleeve.position.set(0, -0.14, 0.11);
    rSleeve.rotation.x = -Math.PI / 3;
    rSleeve.castShadow = true;
    rightArm.add(rSleeve);
    const rHand = new THREE.Mesh(new THREE.BoxGeometry(0.115, 0.11, 0.115), handMat);
    rHand.position.set(0, -0.23, 0.29);
    rightArm.add(rHand);
    bodyGroup.add(rightArm);

    return { avatarGroup, chairGroup, bodyGroup, head, leftArm, rightArm, lSleeve, rSleeve, lHand, rHand, leftLeg, rightLeg };
}

function createFloor1TileTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');

    const tones = ['#f2dfbf', '#ecd5af', '#f5e6cb', '#e8cfa6', '#efd9b8'];
    const plankH = 64;
    ctx.fillStyle = '#efe0c6';
    ctx.fillRect(0, 0, 512, 512);

    for (let row = 0; row < 512 / plankH; row += 1) {
        const y = row * plankH;
        const offset = (row % 2) * 128;
        for (let col = -1; col < 3; col += 1) {
            const x = col * 256 + offset;
            ctx.fillStyle = tones[(row * 3 + col + 4) % tones.length];
            ctx.fillRect(x, y, 256, plankH);

            ctx.strokeStyle = 'rgba(154, 110, 62, 0.14)';
            ctx.lineWidth = 1.5;
            ctx.beginPath();
            ctx.moveTo(x + 12, y + plankH * 0.35);
            ctx.lineTo(x + 210, y + plankH * 0.35);
            ctx.moveTo(x + 42, y + plankH * 0.72);
            ctx.lineTo(x + 240, y + plankH * 0.72);
            ctx.stroke();

            ctx.strokeStyle = 'rgba(138, 94, 48, 0.24)';
            ctx.lineWidth = 2;
            ctx.strokeRect(x, y, 256, plankH);

            // Subtle Roblox Studio baseplate stud circles on each plank
            for (let s = 32; s < 256; s += 64) {
                ctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
                ctx.beginPath();
                ctx.arc(x + s, y + plankH * 0.5, 9, 0, Math.PI * 2);
                ctx.fill();
                ctx.strokeStyle = 'rgba(138, 94, 48, 0.14)';
                ctx.lineWidth = 1;
                ctx.stroke();
            }
        }
    }

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    tex.repeat.set(3, 3);
    return tex;
}

function createOfficeWallSignTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 768;
    canvas.height = 176;
    const ctx = canvas.getContext('2d');

    const grad = ctx.createLinearGradient(0, 0, 768, 176);
    grad.addColorStop(0, '#0f172a');
    grad.addColorStop(1, '#1e3a8a');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 768, 176);

    ctx.strokeStyle = 'rgba(96, 165, 250, 0.6)';
    ctx.lineWidth = 4;
    ctx.strokeRect(8, 8, 752, 160);

    ctx.fillStyle = '#38bdf8';
    ctx.beginPath();
    ctx.arc(66, 88, 30, 0, Math.PI * 2);
    ctx.fill();
    ctx.fillStyle = '#0f172a';
    ctx.font = '900 28px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText('AI', 51, 98);

    ctx.fillStyle = '#ffffff';
    ctx.font = '900 46px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText('KANTORKU AI', 114, 78);

    ctx.fillStyle = '#fde68a';
    ctx.font = '800 24px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText('BY MUH ALWI SYAHRIR', 116, 124);

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

function createArchitecturalPlanter(x, z, compact = false) {
    const plantGroup = new THREE.Group();
    const scale = compact ? 0.85 : 1;

    const tray = new THREE.Mesh(
        new THREE.CylinderGeometry(0.36 * scale, 0.34 * scale, 0.05, 16),
        new THREE.MeshStandardMaterial({ color: 0xb47b48, roughness: 0.65 })
    );
    tray.position.y = 0.025;
    plantGroup.add(tray);

    const pot = new THREE.Mesh(
        new THREE.CylinderGeometry(0.32 * scale, 0.25 * scale, 0.48 * scale, 18),
        new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.35 })
    );
    pot.position.y = 0.27 * scale;
    pot.castShadow = true;
    plantGroup.add(pot);

    const potRim = new THREE.Mesh(
        new THREE.TorusGeometry(0.32 * scale, 0.025 * scale, 8, 18),
        new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.4 })
    );
    potRim.rotation.x = Math.PI / 2;
    potRim.position.y = 0.51 * scale;
    plantGroup.add(potRim);

    const soil = new THREE.Mesh(
        new THREE.CylinderGeometry(0.29 * scale, 0.29 * scale, 0.03, 14),
        new THREE.MeshStandardMaterial({ color: 0x3f2e21, roughness: 0.9 })
    );
    soil.position.y = 0.5 * scale;
    plantGroup.add(soil);

    const leafSpecs = [
        [0, 0.86, 0, 0.29, 0x15803d],
        [-0.18, 0.76, 0.14, 0.22, 0x16a34a],
        [0.19, 0.78, -0.12, 0.21, 0x22c55e],
        [0.06, 0.99, 0.1, 0.2, 0x16a34a],
    ];
    leafSpecs.forEach(([lx, ly, lz, r, col]) => {
        const crown = new THREE.Mesh(
            new THREE.SphereGeometry(r * scale, 12, 10),
            new THREE.MeshStandardMaterial({ color: col, roughness: 0.72 })
        );
        crown.position.set(lx * scale, ly * scale, lz * scale);
        crown.scale.set(1, 0.88, 1);
        crown.castShadow = true;
        plantGroup.add(crown);
    });

    plantGroup.position.set(x, 0, z);
    return plantGroup;
}

function createStudioEnvironment(scene, floorNumber = 1) {
    if (floorNumber === 1) {
        const floorMat = new THREE.MeshStandardMaterial({
            map: createFloor1TileTexture(),
            roughness: 0.48,
            metalness: 0.06,
        });
        const floor = new THREE.Mesh(new THREE.BoxGeometry(16, 0.3, 16), floorMat);
        floor.position.y = -0.15;
        floor.receiveShadow = true;
        scene.add(floor);

        // Sleek architectural zone rug for the center innovation & walking aisle
        const rugFrame = new THREE.Mesh(
            new THREE.BoxGeometry(4.3, 0.022, 9.7),
            new THREE.MeshStandardMaterial({ color: 0x1e3a8a, roughness: 0.7 })
        );
        rugFrame.position.set(0, 0.011, 1.35);
        scene.add(rugFrame);

        const rugInnerBorder = new THREE.Mesh(
            new THREE.BoxGeometry(4.06, 0.026, 9.46),
            new THREE.MeshStandardMaterial({ color: 0x3b82f6, roughness: 0.75 })
        );
        rugInnerBorder.position.set(0, 0.013, 1.35);
        scene.add(rugInnerBorder);

        const rugSurface = new THREE.Mesh(
            new THREE.BoxGeometry(3.86, 0.032, 9.24),
            new THREE.MeshStandardMaterial({ color: 0xeff6ff, roughness: 0.9 })
        );
        rugSurface.position.set(0, 0.016, 1.35);
        rugSurface.receiveShadow = true;
        scene.add(rugSurface);

        // Modern back wall with dark slate base, warm oak acoustic slats & recessed wall signage
        const backWall = new THREE.Mesh(
            new THREE.BoxGeometry(16, 3.85, 0.26),
            new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.65 })
        );
        backWall.position.set(0, 1.925, -7.82);
        backWall.receiveShadow = true;
        scene.add(backWall);

        const wallPlinth = new THREE.Mesh(
            new THREE.BoxGeometry(16.04, 0.22, 0.3),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.45 })
        );
        wallPlinth.position.set(0, 0.11, -7.81);
        scene.add(wallPlinth);

        const wallHeaderTrim = new THREE.Mesh(
            new THREE.BoxGeometry(16.04, 0.28, 0.32),
            new THREE.MeshStandardMaterial({ color: 0x1d4ed8, roughness: 0.35 })
        );
        wallHeaderTrim.position.set(0, 3.72, -7.8);
        scene.add(wallHeaderTrim);

        // Acoustic wood slat panels flanking left & right of central server bay
        const slatMat = new THREE.MeshStandardMaterial({ color: 0xb98552, roughness: 0.58 });
        const slatBackingMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.75 });
        [-5.2, 5.2].forEach((panelX) => {
            const backing = new THREE.Mesh(new THREE.BoxGeometry(3.5, 2.9, 0.06), slatBackingMat);
            backing.position.set(panelX, 1.75, -7.68);
            scene.add(backing);
            for (let s = -1.6; s <= 1.6; s += 0.2) {
                const slat = new THREE.Mesh(new THREE.BoxGeometry(0.08, 2.86, 0.08), slatMat);
                slat.position.set(panelX + s, 1.75, -7.64);
                slat.castShadow = true;
                scene.add(slat);
            }
        });

        // Glowing Studio Brand Sign mounted neatly above the Server Core
        const signBoard = new THREE.Mesh(
            new THREE.BoxGeometry(3.9, 0.88, 0.08),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35, metalness: 0.25 })
        );
        signBoard.position.set(0, 3.02, -7.66);
        scene.add(signBoard);

        const signFace = new THREE.Mesh(
            new THREE.PlaneGeometry(3.76, 0.78),
            new THREE.MeshBasicMaterial({ map: createOfficeWallSignTexture() })
        );
        signFace.position.set(0, 3.02, -7.61);
        scene.add(signFace);

        // Solid Architectural Left Wall with Framed Panoramic Windows (tidak terlalu transparan)
        const leftWallSolidMat = new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.62 });
        const leftWallSillMat = new THREE.MeshStandardMaterial({ color: 0xb98552, roughness: 0.45 });
        const leftKneeWall = new THREE.Mesh(new THREE.BoxGeometry(0.24, 1.32, 15.8), leftWallSolidMat);
        leftKneeWall.position.set(-7.88, 0.66, 0);
        leftKneeWall.receiveShadow = true;
        scene.add(leftKneeWall);

        const leftWallPlinth = new THREE.Mesh(
            new THREE.BoxGeometry(0.28, 0.2, 15.84),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.45 })
        );
        leftWallPlinth.position.set(-7.88, 0.1, 0);
        scene.add(leftWallPlinth);

        const leftWindowSill = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.08, 15.8), leftWallSillMat);
        leftWindowSill.position.set(-7.84, 1.34, 0);
        scene.add(leftWindowSill);

        const leftHeaderBeam = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.48, 15.84), leftWallSolidMat);
        leftHeaderBeam.position.set(-7.88, 3.48, 0);
        scene.add(leftHeaderBeam);

        const leftTopTrim = new THREE.Mesh(
            new THREE.BoxGeometry(0.3, 0.22, 15.88),
            new THREE.MeshStandardMaterial({ color: 0x1d4ed8, roughness: 0.35 })
        );
        leftTopTrim.position.set(-7.88, 3.74, 0);
        scene.add(leftTopTrim);

        // Soft tinted frosted glass panes strictly inside the upper window band (y = 1.38 .. 3.24)
        const glassWall = new THREE.Mesh(
            new THREE.BoxGeometry(0.08, 1.88, 15.4),
            new THREE.MeshStandardMaterial({
                color: 0xbfdbfe,
                transparent: true,
                opacity: 0.52,
                roughness: 0.16,
                metalness: 0.2,
            })
        );
        glassWall.position.set(-7.9, 2.31, 0);
        scene.add(glassWall);

        // Sleek suspended dome pendant lamps adding architectural depth like modern studio offices
        [
            [-2.2, 3.35, -1.5],
            [2.2, 3.35, -1.5],
            [-2.2, 3.35, 3.1],
            [2.2, 3.35, 3.1],
        ].forEach(([lx, ly, lz]) => {
            const stem = new THREE.Mesh(
                new THREE.CylinderGeometry(0.018, 0.018, 1.15, 8),
                new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.5 })
            );
            stem.position.set(lx, ly + 0.56, lz);
            scene.add(stem);

            const shade = new THREE.Mesh(
                new THREE.ConeGeometry(0.32, 0.22, 18, 1, true),
                new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.35, side: THREE.DoubleSide })
            );
            shade.position.set(lx, ly, lz);
            shade.castShadow = true;
            scene.add(shade);

            const bulb = new THREE.Mesh(
                new THREE.SphereGeometry(0.075, 10, 10),
                new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xfde68a, emissiveIntensity: 0.9 })
            );
            bulb.position.set(lx, ly - 0.08, lz);
            scene.add(bulb);
        });

        // Structural columns & thin dark aluminum window mullions along left wall
        const frameMat = new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.45, roughness: 0.35 });
        [-7.65, -2.6, 2.6, 7.65].forEach((pz) => {
            const pillar = new THREE.Mesh(new THREE.BoxGeometry(0.28, 3.65, 0.42), leftWallSolidMat);
            pillar.position.set(-7.88, 1.85, pz);
            pillar.castShadow = true;
            scene.add(pillar);
        });
        [-5.15, 0, 5.15].forEach((mz) => {
            const mullion = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.9, 0.08), frameMat);
            mullion.position.set(-7.9, 2.31, mz);
            scene.add(mullion);
        });

        // South Collaboration Lounge Zone (strictly z >= 6.1, clear of all walk waypoints <= 4.8)
        const sofaGroup = new THREE.Group();
        sofaGroup.position.set(0, 0, 7.05);
        const sofaBase = new THREE.Mesh(
            new THREE.BoxGeometry(2.75, 0.28, 0.85),
            new THREE.MeshStandardMaterial({ color: 0x1e3a8a, roughness: 0.72 })
        );
        sofaBase.position.y = 0.22;
        sofaBase.castShadow = true;
        sofaBase.receiveShadow = true;
        sofaGroup.add(sofaBase);

        const sofaBack = new THREE.Mesh(
            new THREE.BoxGeometry(2.75, 0.48, 0.18),
            new THREE.MeshStandardMaterial({ color: 0x1d4ed8, roughness: 0.68 })
        );
        sofaBack.position.set(0, 0.54, 0.34);
        sofaBack.castShadow = true;
        sofaGroup.add(sofaBack);

        [-1.3, 1.3].forEach((sx) => {
            const sofaArm = new THREE.Mesh(
                new THREE.BoxGeometry(0.18, 0.38, 0.85),
                new THREE.MeshStandardMaterial({ color: 0x1d4ed8, roughness: 0.68 })
            );
            sofaArm.position.set(sx, 0.38, 0);
            sofaArm.castShadow = true;
            sofaGroup.add(sofaArm);
        });
        [0xffffff, 0x38bdf8, 0xf59e0b].forEach((cColor, idx) => {
            const cushion = new THREE.Mesh(
                new THREE.BoxGeometry(0.42, 0.26, 0.12),
                new THREE.MeshStandardMaterial({ color: cColor, roughness: 0.8 })
            );
            cushion.position.set(-0.75 + idx * 0.75, 0.44, 0.18);
            cushion.rotation.x = -0.18;
            sofaGroup.add(cushion);
        });
        scene.add(sofaGroup);

        // Modern round walnut + glass coffee table in front of lounge sofa
        const coffeeTop = new THREE.Mesh(
            new THREE.CylinderGeometry(0.58, 0.58, 0.05, 24),
            new THREE.MeshStandardMaterial({ color: 0xb98552, roughness: 0.38, metalness: 0.08 })
        );
        coffeeTop.position.set(0, 0.42, 5.95);
        coffeeTop.castShadow = true;
        scene.add(coffeeTop);

        const coffeePedestal = new THREE.Mesh(
            new THREE.CylinderGeometry(0.16, 0.26, 0.4, 16),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.5, roughness: 0.35 })
        );
        coffeePedestal.position.set(0, 0.2, 5.95);
        scene.add(coffeePedestal);

        // Back-right Studio Coffee & Pantry Counter
        const pantryGroup = new THREE.Group();
        pantryGroup.position.set(6.0, 0, -6.95);
        const counter = new THREE.Mesh(
            new THREE.BoxGeometry(1.5, 0.86, 0.68),
            new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.38 })
        );
        counter.position.y = 0.43;
        counter.castShadow = true;
        pantryGroup.add(counter);

        const counterTop = new THREE.Mesh(
            new THREE.BoxGeometry(1.56, 0.06, 0.74),
            new THREE.MeshStandardMaterial({ color: 0xb98552, roughness: 0.4 })
        );
        counterTop.position.y = 0.88;
        pantryGroup.add(counterTop);

        const espresso = new THREE.Mesh(
            new THREE.BoxGeometry(0.36, 0.38, 0.3),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.45, roughness: 0.3 })
        );
        espresso.position.set(-0.35, 1.1, 0);
        espresso.castShadow = true;
        pantryGroup.add(espresso);

        const espressoGlow = new THREE.Mesh(
            new THREE.BoxGeometry(0.18, 0.04, 0.04),
            new THREE.MeshStandardMaterial({ color: 0x38bdf8, emissive: 0x38bdf8, emissiveIntensity: 0.85 })
        );
        espressoGlow.position.set(-0.35, 1.2, 0.16);
        pantryGroup.add(espressoGlow);
        scene.add(pantryGroup);

        [
            [-6.85, -6.55],
            [7.15, -6.55],
            [-6.85, 6.7],
            [6.85, 6.7],
        ].forEach(([px, pz]) => {
            scene.add(createArchitecturalPlanter(px, pz));
        });

        // Side Pantry Double-Door Office Fridge (Kulkas di pinggir) + Water Dispenser
        const fridgeGroup = new THREE.Group();
        fridgeGroup.position.set(7.32, 0, -5.2);
        fridgeGroup.rotation.y = -Math.PI / 2;

        const fridgeBody = new THREE.Mesh(
            new THREE.BoxGeometry(0.92, 1.88, 0.72),
            new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.35, roughness: 0.32 })
        );
        fridgeBody.position.y = 0.94;
        fridgeBody.castShadow = true;
        fridgeBody.receiveShadow = true;
        fridgeGroup.add(fridgeBody);

        const fridgeSeamV = new THREE.Mesh(
            new THREE.BoxGeometry(0.02, 1.78, 0.02),
            new THREE.MeshStandardMaterial({ color: 0x475569 })
        );
        fridgeSeamV.position.set(0, 0.94, 0.365);
        fridgeGroup.add(fridgeSeamV);

        [-0.08, 0.08].forEach((hx) => {
            const handle = new THREE.Mesh(
                new THREE.BoxGeometry(0.035, 0.44, 0.05),
                new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.7, roughness: 0.25 })
            );
            handle.position.set(hx, 1.05, 0.39);
            fridgeGroup.add(handle);
        });

        const waterPanel = new THREE.Mesh(
            new THREE.BoxGeometry(0.24, 0.34, 0.03),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.4 })
        );
        waterPanel.position.set(-0.24, 1.15, 0.368);
        fridgeGroup.add(waterPanel);

        const waterLed = new THREE.Mesh(
            new THREE.BoxGeometry(0.16, 0.05, 0.035),
            new THREE.MeshStandardMaterial({ color: 0x38bdf8, emissive: 0x38bdf8, emissiveIntensity: 0.9 })
        );
        waterLed.position.set(-0.24, 1.24, 0.372);
        fridgeGroup.add(waterLed);
        scene.add(fridgeGroup);

        const dispenserGroup = new THREE.Group();
        dispenserGroup.position.set(7.35, 0, -4.15);
        dispenserGroup.rotation.y = -Math.PI / 2;
        const dispBody = new THREE.Mesh(
            new THREE.BoxGeometry(0.42, 0.98, 0.42),
            new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.35 })
        );
        dispBody.position.y = 0.49;
        dispBody.castShadow = true;
        dispenserGroup.add(dispBody);
        const dispJug = new THREE.Mesh(
            new THREE.CylinderGeometry(0.16, 0.16, 0.42, 16),
            new THREE.MeshStandardMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.72, roughness: 0.15 })
        );
        dispJug.position.y = 1.18;
        dispenserGroup.add(dispJug);
        scene.add(dispenserGroup);

        // Cozy West-Window Rest Sofa Corner (Sofa istirahat karyawan)
        const restCorner = new THREE.Group();
        restCorner.position.set(-6.75, 0, 4.65);
        restCorner.rotation.y = Math.PI / 2;

        const restMat = new THREE.Mesh(
            new THREE.BoxGeometry(2.3, 0.02, 1.85),
            new THREE.MeshStandardMaterial({ color: 0xd1fae5, roughness: 0.94 })
        );
        restMat.position.set(0, 0.01, 0.2);
        restMat.receiveShadow = true;
        restCorner.add(restMat);

        const restBase = new THREE.Mesh(
            new THREE.BoxGeometry(1.95, 0.28, 0.8),
            new THREE.MeshStandardMaterial({ color: 0x0f766e, roughness: 0.72 })
        );
        restBase.position.set(0, 0.22, -0.3);
        restBase.castShadow = true;
        restCorner.add(restBase);

        const restBack = new THREE.Mesh(
            new THREE.BoxGeometry(1.95, 0.44, 0.18),
            new THREE.MeshStandardMaterial({ color: 0x0d9488, roughness: 0.68 })
        );
        restBack.position.set(0, 0.5, -0.62);
        restBack.castShadow = true;
        restCorner.add(restBack);

        [-0.9, 0.9].forEach((ax) => {
            const arm = new THREE.Mesh(
                new THREE.BoxGeometry(0.16, 0.36, 0.8),
                new THREE.MeshStandardMaterial({ color: 0x0d9488, roughness: 0.68 })
            );
            arm.position.set(ax, 0.36, -0.3);
            arm.castShadow = true;
            restCorner.add(arm);
        });

        [0xfef3c7, 0xffffff].forEach((pCol, pi) => {
            const pillow = new THREE.Mesh(
                new THREE.BoxGeometry(0.36, 0.24, 0.12),
                new THREE.MeshStandardMaterial({ color: pCol, roughness: 0.82 })
            );
            pillow.position.set(-0.46 + pi * 0.92, 0.44, -0.45);
            pillow.rotation.x = 0.2;
            restCorner.add(pillow);
        });

        const sideTableTop = new THREE.Mesh(
            new THREE.CylinderGeometry(0.3, 0.3, 0.04, 16),
            new THREE.MeshStandardMaterial({ color: 0xb98552, roughness: 0.4 })
        );
        sideTableTop.position.set(0, 0.42, 0.42);
        sideTableTop.castShadow = true;
        restCorner.add(sideTableTop);
        const sideTableLeg = new THREE.Mesh(
            new THREE.CylinderGeometry(0.06, 0.12, 0.4, 12),
            new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.4 })
        );
        sideTableLeg.position.set(0, 0.2, 0.42);
        restCorner.add(sideTableLeg);

        scene.add(restCorner);

        return;
    }

    const floor = new THREE.Mesh(
        new THREE.BoxGeometry(16, 0.3, 16),
        new THREE.MeshStandardMaterial({ color: floorNumber === 2 ? 0xf5f3ff : 0xf8fbff, roughness: 0.55, metalness: 0.05 })
    );
    floor.position.y = -0.15;
    floor.receiveShadow = true;
    scene.add(floor);

    const rugBorder = new THREE.Mesh(
        new THREE.BoxGeometry(4.1, 0.02, 9.4),
        new THREE.MeshStandardMaterial({ color: floorNumber === 2 ? 0x6d28d9 : 0x245fb5, roughness: 0.75 })
    );
    rugBorder.position.set(0, 0.01, 1.4);
    scene.add(rugBorder);

    const rug = new THREE.Mesh(
        new THREE.BoxGeometry(3.85, 0.03, 9.15),
        new THREE.MeshStandardMaterial({ color: floorNumber === 2 ? 0xede9fe : 0xe5effb, roughness: 0.88 })
    );
    rug.position.set(0, 0.015, 1.4);
    rug.receiveShadow = true;
    scene.add(rug);

    const grid = new THREE.GridHelper(16, 32, 0xc8def7, 0xe8eef6);
    grid.position.y = 0.004;
    scene.add(grid);

    const backWall = new THREE.Mesh(
        new THREE.BoxGeometry(16, 3.6, 0.24),
        new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.7 })
    );
    backWall.position.set(0, 1.8, -7.8);
    backWall.receiveShadow = true;
    scene.add(backWall);

    const blueTrim = new THREE.Mesh(
        new THREE.BoxGeometry(16.04, 0.38, 0.28),
        new THREE.MeshStandardMaterial({ color: 0x1b4b94, roughness: 0.4 })
    );
    blueTrim.position.set(0, 3.45, -7.8);
    scene.add(blueTrim);

    const f2SignBoard = new THREE.Mesh(
        new THREE.BoxGeometry(3.9, 0.88, 0.08),
        new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35, metalness: 0.25 })
    );
    f2SignBoard.position.set(0, 2.72, -7.65);
    scene.add(f2SignBoard);

    const f2SignFace = new THREE.Mesh(
        new THREE.PlaneGeometry(3.76, 0.78),
        new THREE.MeshBasicMaterial({ map: createOfficeWallSignTexture() })
    );
    f2SignFace.position.set(0, 2.72, -7.6);
    scene.add(f2SignFace);

    const leftF2SolidMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.65 });
    const leftF2Knee = new THREE.Mesh(new THREE.BoxGeometry(0.24, 1.32, 16), leftF2SolidMat);
    leftF2Knee.position.set(-7.88, 0.66, 0);
    scene.add(leftF2Knee);
    const leftF2Beam = new THREE.Mesh(new THREE.BoxGeometry(0.26, 0.45, 16), leftF2SolidMat);
    leftF2Beam.position.set(-7.88, 3.4, 0);
    scene.add(leftF2Beam);
    const glassWall = new THREE.Mesh(
        new THREE.BoxGeometry(0.1, 1.88, 15.6),
        new THREE.MeshStandardMaterial({
            color: 0xbfdbfe,
            transparent: true,
            opacity: 0.52,
            roughness: 0.16,
            metalness: 0.18,
        })
    );
    glassWall.position.set(-7.9, 2.26, 0);
    scene.add(glassWall);

    [
        [-6.8, -6.5],
        [6.8, -6.5],
        [-6.8, 6.5],
        [6.8, 6.5],
    ].forEach(([px, pz]) => {
        scene.add(createArchitecturalPlanter(px, pz, true));
    });

    if (floorNumber === 2) {
        // Creator Studio Rig: LED Ring Light + Camera Tripod + Studio Shooting Backdrop + Product Shelf
        const tripodStand = new THREE.Mesh(
            new THREE.CylinderGeometry(0.035, 0.06, 1.55, 10),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.6, roughness: 0.4 })
        );
        tripodStand.position.set(0, 0.78, 4.9);
        tripodStand.castShadow = true;
        scene.add(tripodStand);

        const tripodBase = new THREE.Mesh(
            new THREE.CylinderGeometry(0.32, 0.42, 0.08, 6),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.6 })
        );
        tripodBase.position.set(0, 0.04, 4.9);
        scene.add(tripodBase);

        const ringLight = new THREE.Mesh(
            new THREE.TorusGeometry(0.36, 0.045, 12, 28),
            new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xe0f2fe, emissiveIntensity: 0.95 })
        );
        ringLight.position.set(0, 1.72, 4.9);
        scene.add(ringLight);

        const cameraBox = new THREE.Mesh(
            new THREE.BoxGeometry(0.22, 0.16, 0.24),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.5 })
        );
        cameraBox.position.set(0, 1.72, 4.78);
        scene.add(cameraBox);

        // Backdrop Arch Screen on South Center Rug for live UGC shoot aesthetic
        const backdropBoard = new THREE.Mesh(
            new THREE.BoxGeometry(2.6, 2.2, 0.14),
            new THREE.MeshStandardMaterial({ color: 0x5b21b6, roughness: 0.45 })
        );
        backdropBoard.position.set(0, 1.1, 6.9);
        backdropBoard.castShadow = true;
        scene.add(backdropBoard);

        const studioProductTable = new THREE.Mesh(
            new THREE.BoxGeometry(1.4, 0.72, 0.65),
            new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.35 })
        );
        studioProductTable.position.set(0, 0.36, 6.1);
        studioProductTable.castShadow = true;
        scene.add(studioProductTable);

        [0xec4899, 0x38bdf8, 0xf59e0b].forEach((pCol, idx) => {
            const prop = new THREE.Mesh(
                new THREE.CylinderGeometry(0.08, 0.08, 0.26, 12),
                new THREE.MeshStandardMaterial({ color: pCol, roughness: 0.3 })
            );
            prop.position.set(-0.32 + idx * 0.32, 0.85, 6.1);
            prop.castShadow = true;
            scene.add(prop);
        });
    }
}

function createBuildingFacadeTexture(wallHex, glassHex, mullionHex = '#94a3b8', facadeType = 'curtain_wall') {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');

    if (facadeType === 'curtain_wall') {
        // Real Grade-A Glass Curtain-Wall Skyscraper (dark reflective glazing + horizontal spandrels + silver mullions)
        const baseGrad = ctx.createLinearGradient(0, 0, 0, 512);
        baseGrad.addColorStop(0, glassHex);
        baseGrad.addColorStop(0.55, wallHex);
        baseGrad.addColorStop(1, glassHex);
        ctx.fillStyle = baseGrad;
        ctx.fillRect(0, 0, 512, 512);

        const floors = 8;
        const bays = 8;
        const floorH = 512 / floors;
        const bayW = 512 / bays;

        for (let r = 0; r < floors; r += 1) {
            const fy = r * floorH;
            // Dark structural spandrel band between floors
            ctx.fillStyle = 'rgba(15, 23, 42, 0.72)';
            ctx.fillRect(0, fy, 512, floorH * 0.24);
            // Subtle metallic floor slab lip
            ctx.fillStyle = 'rgba(226, 232, 240, 0.45)';
            ctx.fillRect(0, fy + floorH * 0.22, 512, 2);

            const glassY = fy + floorH * 0.25;
            const glassH = floorH * 0.72;

            for (let c = 0; c < bays; c += 1) {
                const bx = c * bayW;
                const hash = (r * 13 + c * 7) % 11;
                // Natural sky reflection gradient on glass pane
                const paneGrad = ctx.createLinearGradient(bx, glassY, bx, glassY + glassH);
                paneGrad.addColorStop(0, 'rgba(186, 230, 253, 0.28)');
                paneGrad.addColorStop(0.45, 'rgba(15, 23, 42, 0.08)');
                paneGrad.addColorStop(1, 'rgba(15, 23, 42, 0.32)');
                ctx.fillStyle = paneGrad;
                ctx.fillRect(bx + 2, glassY, bayW - 4, glassH);

                // Subtle realistic interior office ceiling glow / blinds on select rooms
                if (hash === 1 || hash === 5 || hash === 9) {
                    ctx.fillStyle = 'rgba(254, 243, 199, 0.24)';
                    ctx.fillRect(bx + 4, glassY + glassH * 0.12, bayW - 8, glassH * 0.65);
                } else if (hash === 3 || hash === 7) {
                    // Half-drawn modern office roller blind
                    ctx.fillStyle = 'rgba(241, 245, 249, 0.22)';
                    ctx.fillRect(bx + 3, glassY, bayW - 6, glassH * 0.42);
                }

                // Crisp vertical aluminum mullion
                ctx.fillStyle = mullionHex;
                ctx.fillRect(bx, fy, 2.5, floorH);
            }
        }
    } else if (facadeType === 'stone_ribbon') {
        // Modern Architectural Limestone / Concrete Office with continuous dark Ribbon Windows
        ctx.fillStyle = wallHex;
        ctx.fillRect(0, 0, 512, 512);

        // Subtle stone panel joints
        ctx.strokeStyle = 'rgba(15, 23, 42, 0.08)';
        ctx.lineWidth = 1.5;
        for (let x = 0; x <= 512; x += 64) {
            ctx.beginPath();
            ctx.moveTo(x, 0);
            ctx.lineTo(x, 512);
            ctx.stroke();
        }

        const floors = 8;
        const floorH = 512 / floors;
        for (let r = 0; r < floors; r += 1) {
            const fy = r * floorH;
            const winY = fy + floorH * 0.28;
            const winH = floorH * 0.52;

            // Shadow recess under upper floor slab
            ctx.fillStyle = 'rgba(15, 23, 42, 0.18)';
            ctx.fillRect(0, winY - 3, 512, 4);

            // Continuous horizontal dark architectural glass ribbon
            const ribGrad = ctx.createLinearGradient(0, winY, 0, winY + winH);
            ribGrad.addColorStop(0, glassHex);
            ribGrad.addColorStop(0.65, '#334155');
            ribGrad.addColorStop(1, '#1e293b');
            ctx.fillStyle = ribGrad;
            ctx.fillRect(14, winY, 484, winH);

            // Subtle sky sheen + interior office light hints + dark mullions
            for (let c = 0; c < 8; c += 1) {
                const bx = 14 + c * (484 / 8);
                const bw = 484 / 8;
                if ((r * 7 + c * 5) % 6 === 2) {
                    ctx.fillStyle = 'rgba(254, 249, 195, 0.22)';
                    ctx.fillRect(bx + 3, winY + 3, bw - 6, winH - 6);
                }
                ctx.fillStyle = 'rgba(224, 242, 254, 0.14)';
                ctx.fillRect(bx + 2, winY + 2, bw * 0.45, winH * 0.45);
                ctx.fillStyle = '#0f172a';
                ctx.fillRect(bx, winY, 2.5, winH);
            }

            // Crisp sill highlight below window
            ctx.fillStyle = 'rgba(255, 255, 255, 0.5)';
            ctx.fillRect(14, winY + winH, 484, 2);
        }
    } else {
        // Corporate Brushed-Aluminum & Tall Vertical Glazing (SCBD / Bank HQ aesthetic)
        ctx.fillStyle = wallHex;
        ctx.fillRect(0, 0, 512, 512);

        const floors = 8;
        const bays = 6;
        const floorH = 512 / floors;
        const bayW = 512 / bays;

        for (let r = 0; r < floors; r += 1) {
            const fy = r * floorH;
            ctx.fillStyle = 'rgba(15, 23, 42, 0.14)';
            ctx.fillRect(0, fy, 512, 4);

            for (let c = 0; c < bays; c += 1) {
                const wx = c * bayW + 10;
                const wy = fy + 10;
                const ww = bayW - 20;
                const wh = floorH - 18;

                const gGrad = ctx.createLinearGradient(wx, wy, wx, wy + wh);
                gGrad.addColorStop(0, glassHex);
                gGrad.addColorStop(1, '#1e293b');
                ctx.fillStyle = gGrad;
                ctx.fillRect(wx, wy, ww, wh);

                if ((r * 5 + c * 9) % 7 === 1) {
                    ctx.fillStyle = 'rgba(254, 243, 199, 0.24)';
                    ctx.fillRect(wx + 3, wy + 4, ww - 6, wh - 8);
                }
                ctx.fillStyle = 'rgba(186, 230, 253, 0.2)';
                ctx.fillRect(wx + 2, wy + 2, ww * 0.35, wh - 4);
                ctx.strokeStyle = mullionHex;
                ctx.lineWidth = 2;
                ctx.strokeRect(wx, wy, ww, wh);
            }
        }
    }

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.wrapS = THREE.RepeatWrapping;
    tex.wrapT = THREE.RepeatWrapping;
    return tex;
}

function createTowerCrownSignTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 128;
    const ctx = canvas.getContext('2d');

    const grad = ctx.createLinearGradient(0, 0, 512, 128);
    grad.addColorStop(0, '#0b1220');
    grad.addColorStop(1, '#172554');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 512, 128);
    ctx.strokeStyle = '#60a5fa';
    ctx.lineWidth = 3;
    ctx.strokeRect(5, 5, 502, 118);

    ctx.fillStyle = '#ffffff';
    ctx.font = '900 42px ui-sans-serif, system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('KANTORKU AI', 256, 46);

    ctx.fillStyle = '#fde68a';
    ctx.font = '800 22px ui-sans-serif, system-ui, sans-serif';
    ctx.fillText('BY MUH ALWI SYAHRIR', 256, 92);

    const tex = new THREE.CanvasTexture(canvas);
    tex.colorSpace = THREE.SRGBColorSpace;
    return tex;
}

function createCitySurrounding(scene) {
    // Place realistic metropolitan CBD streets & office district 16.5 units BELOW our penthouse floor (y = 0)
    const CITY_Y = -16.5;
    const cityGroup = new THREE.Group();
    cityGroup.position.y = CITY_Y;

    // 1. OUR OWN GRADE-A FLAGSHIP OFFICE TOWER ("KANTORKU AI — BY MUH ALWI SYAHRIR")
    const towerGroup = new THREE.Group();
    const towerHeight = Math.abs(CITY_Y) - 0.3;

    // Grand Double-Height Architectural Stone & Glass Street Lobby Podium
    const travertineMat = new THREE.MeshStandardMaterial({ color: 0xe7e5e0, roughness: 0.62, metalness: 0.05 });
    const charcoalMetalMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.35, metalness: 0.55 });
    const brushedAluMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.3, metalness: 0.62 });

    const lobbyCore = new THREE.Mesh(
        new THREE.BoxGeometry(17.6, 3.2, 17.6),
        new THREE.MeshStandardMaterial({ color: 0x1e3a5f, emissive: 0xfef3c7, emissiveIntensity: 0.22, roughness: 0.15, metalness: 0.38 })
    );
    lobbyCore.position.set(0, 1.6, 0);
    towerGroup.add(lobbyCore);

    const lobbyRoofSlab = new THREE.Mesh(new THREE.BoxGeometry(18.8, 0.38, 18.8), travertineMat);
    lobbyRoofSlab.position.set(0, 3.35, 0);
    lobbyRoofSlab.receiveShadow = true;
    towerGroup.add(lobbyRoofSlab);

    // Structural Stone Colonnade Pillars around our Tower Lobby
    for (let px = -8.6; px <= 8.6; px += 4.3) {
        [-8.6, 8.6].forEach((pz) => {
            const col = new THREE.Mesh(new THREE.BoxGeometry(0.68, 3.2, 0.68), travertineMat);
            col.position.set(px, 1.6, pz);
            towerGroup.add(col);
        });
    }
    for (let pz = -4.3; pz <= 4.3; pz += 4.3) {
        [-8.6, 8.6].forEach((px) => {
            const col = new THREE.Mesh(new THREE.BoxGeometry(0.68, 3.2, 0.68), travertineMat);
            col.position.set(px, 1.6, pz);
            towerGroup.add(col);
        });
    }

    // Modern Steel & Glass Drop-Off Entrance Canopy on South (+Z)
    const canopyFrame = new THREE.Mesh(new THREE.BoxGeometry(7.2, 0.14, 2.5), charcoalMetalMat);
    canopyFrame.position.set(0, 2.72, 10.1);
    const canopyGlass = new THREE.Mesh(
        new THREE.BoxGeometry(6.8, 0.06, 2.2),
        new THREE.MeshStandardMaterial({ color: 0x7dd3fc, transparent: true, opacity: 0.45, roughness: 0.12, metalness: 0.3 })
    );
    canopyGlass.position.set(0, 2.75, 10.1);
    towerGroup.add(canopyFrame, canopyGlass);

    // Main Flagship Reflective Blue-Slate Curtain-Wall Shaft
    const hqFacadeTex = createBuildingFacadeTexture('#243b55', '#1d3557', '#94a3b8', 'curtain_wall');
    hqFacadeTex.repeat.set(2, 1.6);
    const hqShaftMat = new THREE.MeshStandardMaterial({ map: hqFacadeTex, roughness: 0.2, metalness: 0.42 });
    const hqShaft = new THREE.Mesh(
        new THREE.BoxGeometry(16.4, towerHeight - 3.3, 16.4),
        hqShaftMat
    );
    hqShaft.position.set(0, 3.3 + (towerHeight - 3.3) / 2, 0);
    hqShaft.castShadow = true;
    hqShaft.receiveShadow = true;
    towerGroup.add(hqShaft);

    // 3D Architectural Vertical Mullion Fins & Horizontal Spandrel Trims for real building depth
    [-6.0, -2.0, 2.0, 6.0].forEach((pos) => {
        const finS = new THREE.Mesh(new THREE.BoxGeometry(0.16, towerHeight - 3.3, 0.24), brushedAluMat);
        finS.position.set(pos, 3.3 + (towerHeight - 3.3) / 2, 8.26);
        const finN = finS.clone();
        finN.position.z = -8.26;
        const finE = new THREE.Mesh(new THREE.BoxGeometry(0.24, towerHeight - 3.3, 0.16), brushedAluMat);
        finE.position.set(8.26, 3.3 + (towerHeight - 3.3) / 2, pos);
        const finW = finE.clone();
        finW.position.x = -8.26;
        towerGroup.add(finS, finN, finE, finW);
    });

    // Sleek Brushed Aluminum Floor Slab Express Lines
    [6.6, 9.9, 13.2].forEach((ly) => {
        const slabLine = new THREE.Mesh(new THREE.BoxGeometry(16.82, 0.18, 16.82), brushedAluMat);
        slabLine.position.set(0, ly, 0);
        towerGroup.add(slabLine);
    });

    // Architectural Dark Charcoal Structural Corner Piers
    [
        [-8.26, -8.26], [8.26, -8.26],
        [-8.26, 8.26], [8.26, 8.26],
    ].forEach(([fx, fz]) => {
        const pier = new THREE.Mesh(new THREE.BoxGeometry(0.56, towerHeight + 0.05, 0.56), charcoalMetalMat);
        pier.position.set(fx, towerHeight / 2, fz);
        towerGroup.add(pier);
    });

    // Penthouse Concrete-Steel Crown Slab right beneath y = 0
    const cornice = new THREE.Mesh(new THREE.BoxGeometry(17.0, 0.34, 17.0), travertineMat);
    cornice.position.set(0, towerHeight - 0.12, 0);
    towerGroup.add(cornice);

    const trimBand = new THREE.Mesh(new THREE.BoxGeometry(17.12, 0.1, 17.12), charcoalMetalMat);
    trimBand.position.set(0, towerHeight - 0.32, 0);
    towerGroup.add(trimBand);

    // Exterior "KANTORKU AI / BY MUH ALWI SYAHRIR" Corporate Signage on South (+Z) & East (+X) facades
    const crownSignMat = new THREE.MeshBasicMaterial({ map: createTowerCrownSignTexture() });
    const signFrameS = new THREE.Mesh(new THREE.BoxGeometry(5.96, 1.48, 0.14), charcoalMetalMat);
    signFrameS.position.set(0, towerHeight - 1.24, 8.28);
    const signSouth = new THREE.Mesh(new THREE.PlaneGeometry(5.78, 1.32), crownSignMat);
    signSouth.position.set(0, towerHeight - 1.24, 8.36);
    towerGroup.add(signFrameS, signSouth);

    const signFrameE = new THREE.Mesh(new THREE.BoxGeometry(0.14, 1.48, 5.96), charcoalMetalMat);
    signFrameE.position.set(8.28, towerHeight - 1.24, 0);
    const signEast = new THREE.Mesh(new THREE.PlaneGeometry(5.78, 1.32), crownSignMat);
    signEast.rotation.y = Math.PI / 2;
    signEast.position.set(8.36, towerHeight - 1.24, 0);
    towerGroup.add(signFrameE, signEast);

    // Subtle Penthouse Low Frameless Glass Balustrade on Open South (+Z) & East (+X) edges
    const railGlassMat = new THREE.MeshStandardMaterial({
        color: 0xcbd5e1,
        transparent: true,
        opacity: 0.34,
        roughness: 0.12,
        metalness: 0.25,
    });
    const southGlassRail = new THREE.Mesh(new THREE.BoxGeometry(16.1, 0.46, 0.05), railGlassMat);
    southGlassRail.position.set(0, towerHeight + 0.34, 8.05);
    const southCap = new THREE.Mesh(new THREE.BoxGeometry(16.2, 0.04, 0.08), charcoalMetalMat);
    southCap.position.set(0, towerHeight + 0.58, 8.05);
    const eastGlassRail = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.46, 16.1), railGlassMat);
    eastGlassRail.position.set(8.05, towerHeight + 0.34, 0);
    const eastCap = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.04, 16.2), charcoalMetalMat);
    eastCap.position.set(8.05, towerHeight + 0.58, 0);
    towerGroup.add(southGlassRail, southCap, eastGlassRail, eastCap);

    cityGroup.add(towerGroup);

    // 2. REALISTIC URBAN BLOCK PLAZA, SIDEWALKS & 4-WAY ASPHALT AVENUES (far below at y = -16.5)
    const ground = new THREE.Mesh(
        new THREE.BoxGeometry(180, 0.24, 180),
        new THREE.MeshStandardMaterial({ color: 0xcbd5c8, roughness: 0.94 })
    );
    ground.position.set(0, -0.12, 0);
    ground.receiveShadow = true;
    cityGroup.add(ground);

    const sidewalk = new THREE.Mesh(
        new THREE.BoxGeometry(22.2, 0.16, 22.2),
        new THREE.MeshStandardMaterial({ color: 0xe5e7eb, roughness: 0.86 })
    );
    sidewalk.position.set(0, 0.04, 0);
    sidewalk.receiveShadow = true;
    cityGroup.add(sidewalk);

    const roadMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.9 });
    const laneH1 = new THREE.Mesh(new THREE.BoxGeometry(92, 0.08, 4.8), roadMat);
    laneH1.position.set(0, 0.02, 13.6);
    const laneH2 = new THREE.Mesh(new THREE.BoxGeometry(92, 0.08, 4.8), roadMat);
    laneH2.position.set(0, 0.02, -13.6);
    const laneV1 = new THREE.Mesh(new THREE.BoxGeometry(4.8, 0.08, 92), roadMat);
    laneV1.position.set(-13.6, 0.02, 0);
    const laneV2 = new THREE.Mesh(new THREE.BoxGeometry(4.8, 0.08, 92), roadMat);
    laneV2.position.set(13.6, 0.02, 0);
    cityGroup.add(laneH1, laneH2, laneV1, laneV2);

    const dashMat = new THREE.MeshStandardMaterial({ color: 0xf1f5f9, roughness: 0.72 });
    for (let d = -38; d <= 38; d += 3.4) {
        [13.6, -13.6].forEach((rz) => {
            if (Math.abs(d) > 11.2 && Math.abs(d) < 16.0) return;
            const dash = new THREE.Mesh(new THREE.BoxGeometry(1.6, 0.015, 0.14), dashMat);
            dash.position.set(d, 0.065, rz);
            cityGroup.add(dash);
        });
        [-13.6, 13.6].forEach((rx) => {
            if (Math.abs(d) > 11.2 && Math.abs(d) < 16.0) return;
            const dash = new THREE.Mesh(new THREE.BoxGeometry(0.14, 0.015, 1.6), dashMat);
            dash.position.set(rx, 0.065, d);
            cityGroup.add(dash);
        });
    }
    for (let c = -1.8; c <= 1.8; c += 0.65) {
        const stripe = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.015, 3.0), dashMat);
        stripe.position.set(c, 0.065, 13.6);
        cityGroup.add(stripe);
    }

    // Natural Urban Boulevard Trees & Modern Streetlamps
    const trunkMat = new THREE.MeshStandardMaterial({ color: 0x5c4033, roughness: 0.92 });
    const leafMat1 = new THREE.MeshStandardMaterial({ color: 0x3f6212, roughness: 0.85 });
    const leafMat2 = new THREE.MeshStandardMaterial({ color: 0x365314, roughness: 0.88 });
    const poleMat = new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.55, roughness: 0.35 });
    const lampBulbMat = new THREE.MeshStandardMaterial({ color: 0xfef3c7, emissive: 0xfde68a, emissiveIntensity: 0.8 });

    [
        [-10.2, -10.2], [-10.2, -3.5], [-10.2, 3.5], [-10.2, 10.2],
        [10.2, -10.2], [10.2, -3.5], [10.2, 3.5], [10.2, 10.2],
        [-4.5, 10.2], [4.5, 10.2], [-4.5, -10.2], [4.5, -10.2],
    ].forEach(([tx, tz], idx) => {
        const tree = new THREE.Group();
        tree.position.set(tx, 0.1, tz);
        const planterBox = new THREE.Mesh(new THREE.BoxGeometry(1.1, 0.18, 1.1), travertineMat);
        planterBox.position.y = 0.09;
        const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.13, 1.15, 8), trunkMat);
        trunk.position.y = 0.65;
        const mainLeaf = new THREE.Mesh(new THREE.SphereGeometry(0.66, 10, 8), idx % 2 === 0 ? leafMat1 : leafMat2);
        mainLeaf.position.set(0, 1.48, 0);
        mainLeaf.scale.set(1.05, 0.82, 1.05);
        const subLeaf = new THREE.Mesh(new THREE.SphereGeometry(0.46, 8, 8), leafMat1);
        subLeaf.position.set(0.28, 1.65, -0.15);
        tree.add(planterBox, trunk, mainLeaf, subLeaf);
        cityGroup.add(tree);

        if (idx % 3 === 0) {
            const pole = new THREE.Group();
            pole.position.set(tx + (tx < 0 ? -0.65 : 0.65), 0.1, tz + (tz < 0 ? -0.65 : 0.65));
            const mast = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.06, 2.8, 8), poleMat);
            mast.position.y = 1.4;
            const head = new THREE.Mesh(new THREE.BoxGeometry(0.32, 0.08, 0.16), poleMat);
            head.position.set(0, 2.82, 0);
            const glow = new THREE.Mesh(new THREE.BoxGeometry(0.24, 0.04, 0.12), lampBulbMat);
            glow.position.set(0, 2.76, 0);
            pole.add(mast, head, glow);
            cityGroup.add(pole);
        }
    });

    // 3. REALISTIC CORPORATE OFFICE SKYLINE (Grade-A Glass Towers, Limestone Ribbon Offices & Brushed-Metal HQs)
    const buildingsSpec = [
        { x: -21.5, z: -21.5, w: 8.6, d: 8.2, h: 13.6, facade: 'curtain_wall', wall: '#2c4257', glass: '#1e3a5f', mullion: '#94a3b8', form: 'stepped', roof: 'louver_crown' },
        { x: -10.2, z: -22.8, w: 7.8, d: 7.0, h: 10.6, facade: 'stone_ribbon', wall: '#e8e4dc', glass: '#1e293b', mullion: '#64748b', form: 'slab', roof: 'mechanical' },
        { x: 1.0, z: -23.4, w: 9.6, d: 7.6, h: 14.0, facade: 'curtain_wall', wall: '#1f3b4d', glass: '#172554', mullion: '#cbd5e1', form: 'twin_fin', roof: 'helipad' },
        { x: 12.0, z: -21.8, w: 8.0, d: 7.4, h: 11.4, facade: 'brushed_grid', wall: '#d6dce3', glass: '#253c59', mullion: '#94a3b8', form: 'l_tower', roof: 'mechanical' },
        { x: 22.8, z: -20.2, w: 8.4, d: 8.2, h: 13.0, facade: 'curtain_wall', wall: '#28364a', glass: '#1e3a5f', mullion: '#94a3b8', form: 'stepped', roof: 'louver_crown' },
        { x: -22.6, z: -9.5, w: 7.8, d: 8.4, h: 11.6, facade: 'brushed_grid', wall: '#dfe3e8', glass: '#243b55', mullion: '#94a3b8', form: 'twin_fin', roof: 'sky_terrace' },
        { x: -22.6, z: 2.2, w: 8.0, d: 8.0, h: 9.8, facade: 'stone_ribbon', wall: '#ece9e2', glass: '#1e293b', mullion: '#64748b', form: 'l_tower', roof: 'mechanical' },
        { x: -21.8, z: 13.6, w: 7.6, d: 7.4, h: 8.8, facade: 'curtain_wall', wall: '#2e4756', glass: '#1e3a5f', mullion: '#cbd5e1', form: 'slab', roof: 'sky_terrace' },
        { x: 22.6, z: -8.5, w: 8.2, d: 8.6, h: 11.8, facade: 'curtain_wall', wall: '#243b55', glass: '#172554', mullion: '#94a3b8', form: 'stepped', roof: 'helipad' },
        { x: 23.0, z: 3.2, w: 7.6, d: 7.8, h: 9.4, facade: 'stone_ribbon', wall: '#e5e7eb', glass: '#1e293b', mullion: '#64748b', form: 'twin_fin', roof: 'mechanical' },
        { x: 22.5, z: 14.2, w: 7.4, d: 7.2, h: 8.0, facade: 'brushed_grid', wall: '#d8dee6', glass: '#253c59', mullion: '#94a3b8', form: 'slab', roof: 'sky_terrace' },
        { x: -11.0, z: 22.6, w: 7.8, d: 6.8, h: 7.8, facade: 'stone_ribbon', wall: '#ebe7df', glass: '#1e293b', mullion: '#64748b', form: 'slab', roof: 'sky_terrace' },
        { x: 0.5, z: 23.2, w: 8.8, d: 7.0, h: 7.4, facade: 'curtain_wall', wall: '#2a4158', glass: '#1e3a5f', mullion: '#cbd5e1', form: 'twin_fin', roof: 'mechanical' },
        { x: 11.6, z: 22.6, w: 7.4, d: 6.8, h: 6.8, facade: 'brushed_grid', wall: '#dde2e8', glass: '#243b55', mullion: '#94a3b8', form: 'l_tower', roof: 'sky_terrace' },
        // Outer skyline ring for panoramic CBD horizon depth
        { x: -33.5, z: -18.0, w: 8.8, d: 8.8, h: 12.6, facade: 'curtain_wall', wall: '#243b55', glass: '#172554', mullion: '#94a3b8', form: 'stepped', roof: 'louver_crown' },
        { x: 33.5, z: -16.0, w: 8.8, d: 8.8, h: 12.2, facade: 'brushed_grid', wall: '#d5dbe3', glass: '#1e3a5f', mullion: '#94a3b8', form: 'stepped', roof: 'louver_crown' },
        { x: -14.0, z: -34.5, w: 9.6, d: 8.2, h: 13.4, facade: 'curtain_wall', wall: '#28384c', glass: '#1e3a5f', mullion: '#cbd5e1', form: 'twin_fin', roof: 'louver_crown' },
        { x: 14.0, z: -34.5, w: 9.6, d: 8.2, h: 12.6, facade: 'stone_ribbon', wall: '#e6e2da', glass: '#1e293b', mullion: '#64748b', form: 'stepped', roof: 'mechanical' },
    ];

    const concreteDeckMat = new THREE.MeshStandardMaterial({ color: 0xcbd5e1, roughness: 0.78 });
    const parapetMat = new THREE.MeshStandardMaterial({ color: 0xe2e8f0, roughness: 0.58 });
    const hvacMat = new THREE.MeshStandardMaterial({ color: 0x94a3b8, roughness: 0.45, metalness: 0.35 });
    const hvacDarkMat = new THREE.MeshStandardMaterial({ color: 0x475569, roughness: 0.5, metalness: 0.4 });
    const deckWoodMat = new THREE.MeshStandardMaterial({ color: 0xa67c52, roughness: 0.75 });
    const hedgeMat = new THREE.MeshStandardMaterial({ color: 0x4d7c0f, roughness: 0.88 });
    const facadeCache = new Map();

    const getFacadeMat = (b) => {
        const key = `${b.facade}|${b.wall}|${b.glass}|${b.mullion}`;
        if (!facadeCache.has(key)) {
            const tex = createBuildingFacadeTexture(b.wall, b.glass, b.mullion, b.facade);
            const mat = new THREE.MeshStandardMaterial({
                map: tex,
                roughness: b.facade === 'curtain_wall' ? 0.22 : 0.44,
                metalness: b.facade === 'curtain_wall' ? 0.4 : (b.facade === 'brushed_grid' ? 0.28 : 0.08),
            });
            facadeCache.set(key, mat);
        }
        return facadeCache.get(key);
    };

    const addRoofParapet = (group, w, d, topY, wallColorMat) => {
        const pH = 0.42;
        const pT = 0.22;
        const deck = new THREE.Mesh(new THREE.BoxGeometry(w - 0.1, 0.1, d - 0.1), concreteDeckMat);
        deck.position.y = topY + 0.05;
        group.add(deck);

        const nWall = new THREE.Mesh(new THREE.BoxGeometry(w, pH, pT), wallColorMat);
        nWall.position.set(0, topY + pH / 2, -d / 2 + pT / 2);
        const sWall = nWall.clone();
        sWall.position.z = d / 2 - pT / 2;
        const eWall = new THREE.Mesh(new THREE.BoxGeometry(pT, pH, d), wallColorMat);
        eWall.position.set(w / 2 - pT / 2, topY + pH / 2, 0);
        const wWall = eWall.clone();
        wWall.position.x = -w / 2 + pT / 2;
        group.add(nWall, sWall, eWall, wWall);
    };

    buildingsSpec.forEach((b) => {
        const bGroup = new THREE.Group();
        bGroup.position.set(b.x, 0, b.z);

        const facadeMat = getFacadeMat(b);
        const podiumH = 1.9;
        const podiumMat = new THREE.MeshStandardMaterial({ color: b.facade === 'curtain_wall' ? 0x334155 : 0xe5e5e0, roughness: 0.55 });

        // Realistic street-level lobby podium with recessed glazing
        const podium = new THREE.Mesh(new THREE.BoxGeometry(b.w + 0.55, podiumH, b.d + 0.55), podiumMat);
        podium.position.y = podiumH / 2;
        podium.receiveShadow = true;
        bGroup.add(podium);

        const lobbyBand = new THREE.Mesh(
            new THREE.BoxGeometry(b.w + 0.62, 1.15, b.d - 0.9),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, emissive: 0xfef3c7, emissiveIntensity: 0.18, roughness: 0.2, metalness: 0.35 })
        );
        lobbyBand.position.y = 0.85;
        bGroup.add(lobbyBand);

        const podiumCornice = new THREE.Mesh(new THREE.BoxGeometry(b.w + 0.72, 0.16, b.d + 0.72), brushedAluMat);
        podiumCornice.position.y = podiumH + 0.06;
        bGroup.add(podiumCornice);

        // Main architectural office shaft
        let topW = b.w;
        let topD = b.d;
        let topY = b.h;

        if (b.form === 'stepped') {
            const lowerH = (b.h - podiumH) * 0.68;
            const upperH = (b.h - podiumH) * 0.32;
            const lowerShaft = new THREE.Mesh(
                new THREE.BoxGeometry(b.w, lowerH, b.d),
                [facadeMat, facadeMat, concreteDeckMat, concreteDeckMat, facadeMat, facadeMat]
            );
            lowerShaft.position.y = podiumH + lowerH / 2;
            lowerShaft.castShadow = true;
            lowerShaft.receiveShadow = true;
            bGroup.add(lowerShaft);

            addRoofParapet(bGroup, b.w, b.d, podiumH + lowerH, parapetMat);

            topW = b.w * 0.74;
            topD = b.d * 0.74;
            const upperShaft = new THREE.Mesh(
                new THREE.BoxGeometry(topW, upperH, topD),
                [facadeMat, facadeMat, concreteDeckMat, concreteDeckMat, facadeMat, facadeMat]
            );
            upperShaft.position.y = podiumH + lowerH + upperH / 2;
            upperShaft.castShadow = true;
            bGroup.add(upperShaft);
        } else {
            const shaftH = b.h - podiumH;
            const shaft = new THREE.Mesh(
                new THREE.BoxGeometry(b.w, shaftH, b.d),
                [facadeMat, facadeMat, concreteDeckMat, concreteDeckMat, facadeMat, facadeMat]
            );
            shaft.position.y = podiumH + shaftH / 2;
            shaft.castShadow = true;
            shaft.receiveShadow = true;
            bGroup.add(shaft);

            if (b.form === 'l_tower') {
                const wingH = shaftH * 0.68;
                const wing = new THREE.Mesh(
                    new THREE.BoxGeometry(b.w * 0.42, wingH, b.d + 0.9),
                    [facadeMat, facadeMat, concreteDeckMat, concreteDeckMat, facadeMat, facadeMat]
                );
                wing.position.set(b.w * 0.34, podiumH + wingH / 2, 0.3);
                wing.castShadow = true;
                bGroup.add(wing);
                addRoofParapet(bGroup, b.w * 0.42, b.d + 0.9, podiumH + wingH, parapetMat);
            } else if (b.form === 'twin_fin') {
                // Architectural vertical sun-shading aluminum fins along the front & side facades
                const finOffsets = [-b.w * 0.3, 0, b.w * 0.3];
                finOffsets.forEach((ox) => {
                    const fin = new THREE.Mesh(new THREE.BoxGeometry(0.14, shaftH + 0.35, 0.22), brushedAluMat);
                    fin.position.set(ox, podiumH + shaftH / 2 + 0.15, b.d / 2 + 0.08);
                    bGroup.add(fin);
                });
            }
        }

        // Authentic concrete rooftop parapet (4 perimeter walls around flat concrete roof deck)
        addRoofParapet(bGroup, topW, topD, topY, b.facade === 'curtain_wall' ? charcoalMetalMat : parapetMat);

        // Realistic commercial office rooftop equipment (ZERO cartoon half-domes or bright colored caps!)
        if (b.roof === 'louver_crown') {
            // Architectural Mechanical Louver Penthouse Screen + slim telecom mast
            const louverBox = new THREE.Mesh(
                new THREE.BoxGeometry(topW * 0.72, 1.15, topD * 0.72),
                charcoalMetalMat
            );
            louverBox.position.y = topY + 0.65;
            const louverTop = new THREE.Mesh(
                new THREE.BoxGeometry(topW * 0.76, 0.12, topD * 0.76),
                brushedAluMat
            );
            louverTop.position.y = topY + 1.24;
            const mast = new THREE.Mesh(new THREE.CylinderGeometry(0.03, 0.06, 2.1, 8), brushedAluMat);
            mast.position.set(topW * 0.18, topY + 2.25, -topD * 0.15);
            bGroup.add(louverBox, louverTop, mast);
        } else if (b.roof === 'helipad') {
            const pad = new THREE.Mesh(
                new THREE.CylinderGeometry(Math.min(topW, topD) * 0.32, Math.min(topW, topD) * 0.33, 0.12, 24),
                hvacDarkMat
            );
            pad.position.y = topY + 0.16;
            const ring = new THREE.Mesh(
                new THREE.TorusGeometry(Math.min(topW, topD) * 0.24, 0.05, 8, 24),
                new THREE.MeshStandardMaterial({ color: 0xeab308, roughness: 0.5 })
            );
            ring.rotation.x = Math.PI / 2;
            ring.position.y = topY + 0.24;
            bGroup.add(pad, ring);
        } else if (b.roof === 'sky_terrace') {
            // Executive rooftop timber terrace with neat linear planters & subtle pergola beams
            const deck = new THREE.Mesh(new THREE.BoxGeometry(topW * 0.68, 0.08, topD * 0.64), deckWoodMat);
            deck.position.y = topY + 0.14;
            const planterN = new THREE.Mesh(new THREE.BoxGeometry(topW * 0.58, 0.26, 0.42), parapetMat);
            planterN.position.set(0, topY + 0.26, -topD * 0.24);
            const hedgeN = new THREE.Mesh(new THREE.BoxGeometry(topW * 0.52, 0.22, 0.3), hedgeMat);
            hedgeN.position.set(0, topY + 0.44, -topD * 0.24);
            const coreBox = new THREE.Mesh(new THREE.BoxGeometry(topW * 0.26, 0.78, topD * 0.28), parapetMat);
            coreBox.position.set(-topW * 0.22, topY + 0.48, topD * 0.16);
            bGroup.add(deck, planterN, hedgeN, coreBox);
        } else {
            // Standard Real Office Rooftop: Elevator/Stair Core + Twin HVAC Chiller Units
            const stairCore = new THREE.Mesh(new THREE.BoxGeometry(topW * 0.34, 0.92, topD * 0.34), parapetMat);
            stairCore.position.set(-topW * 0.18, topY + 0.54, -topD * 0.16);
            const hvac1 = new THREE.Mesh(new THREE.BoxGeometry(1.15, 0.52, 0.85), hvacMat);
            hvac1.position.set(topW * 0.18, topY + 0.36, topD * 0.12);
            const hvac2 = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.46, 0.72), hvacDarkMat);
            hvac2.position.set(topW * 0.16, topY + 0.33, -topD * 0.18);
            bGroup.add(stairCore, hvac1, hvac2);
        }

        cityGroup.add(bGroup);
    });

    // 4. ANIMATED STYLIZED CITY CARS CRUISING ON THE STREET FAR BELOW
    const buildCarMesh = (bodyColor, isVan = false) => {
        const car = new THREE.Group();
        const chassis = new THREE.Mesh(
            new THREE.BoxGeometry(0.92, isVan ? 0.56 : 0.36, isVan ? 2.05 : 1.85),
            new THREE.MeshStandardMaterial({ color: bodyColor, roughness: 0.32, metalness: 0.2 })
        );
        chassis.position.y = isVan ? 0.4 : 0.3;
        car.add(chassis);

        const cabin = new THREE.Mesh(
            new THREE.BoxGeometry(0.82, 0.32, isVan ? 1.45 : 0.98),
            new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.2, metalness: 0.35 })
        );
        cabin.position.set(0, isVan ? 0.72 : 0.6, isVan ? 0.1 : -0.05);
        car.add(cabin);

        const wheelMat = new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.85 });
        [
            [-0.45, -0.56], [0.45, -0.56],
            [-0.45, 0.56], [0.45, 0.56],
        ].forEach(([wx, wz]) => {
            const wheel = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.16, 0.12, 10), wheelMat);
            wheel.rotation.z = Math.PI / 2;
            wheel.position.set(wx, 0.16, wz);
            car.add(wheel);
        });

        const headlightMat = new THREE.MeshStandardMaterial({ color: 0xfef08a, emissive: 0xfef08a, emissiveIntensity: 0.9 });
        const taillightMat = new THREE.MeshStandardMaterial({ color: 0xef4444, emissive: 0xef4444, emissiveIntensity: 0.85 });
        [-0.3, 0.3].forEach((lx) => {
            const hl = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.09, 0.04), headlightMat);
            hl.position.set(lx, 0.32, isVan ? 1.04 : 0.94);
            const tl = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.09, 0.04), taillightMat);
            tl.position.set(lx, 0.32, -(isVan ? 1.04 : 0.94));
            car.add(hl, tl);
        });

        return car;
    };

    const roadLoops = [
        { points: [[-14.8, 14.6], [14.8, 14.6], [14.8, -14.6], [-14.8, -14.6]], speed: 4.5 },
        { points: [[12.6, -12.6], [-12.6, -12.6], [-12.6, 12.6], [12.6, 12.6]], speed: 3.8 },
    ];

    const cars = [
        { color: 0x2563eb, isVan: false, loopIdx: 0, progress: 0.05 },
        { color: 0xf59e0b, isVan: false, loopIdx: 0, progress: 0.38 },
        { color: 0x10b981, isVan: true, loopIdx: 0, progress: 0.72 },
        { color: 0xe11d48, isVan: false, loopIdx: 1, progress: 0.18 },
        { color: 0xf8fafc, isVan: true, loopIdx: 1, progress: 0.56 },
        { color: 0x6366f1, isVan: false, loopIdx: 1, progress: 0.86 },
    ].map((spec) => {
        const mesh = buildCarMesh(spec.color, spec.isVan);
        mesh.position.y = 0.08;
        cityGroup.add(mesh);
        return { ...spec, mesh, loop: roadLoops[spec.loopIdx] };
    });

    scene.add(cityGroup);

    // 5. DISTANT BACKGROUND SKY CLOUDS (strictly far behind skyline at z <= -58, y >= 15.5 so they NEVER cover the office or camera)
    const cloudMat = new THREE.MeshStandardMaterial({
        color: 0xffffff,
        transparent: true,
        opacity: 0.62,
        roughness: 0.96,
        depthWrite: false,
    });
    const clouds = [
        { x: -46, y: 16.5, z: -62, s: 1.05, speed: 0.32 },
        { x: -8, y: 19.2, z: -68, s: 1.15, speed: 0.24 },
        { x: 34, y: 17.5, z: -60, s: 0.95, speed: 0.28 },
    ].map((cfg) => {
        const cg = new THREE.Group();
        [
            [0, 0, 0, 2.0],
            [-1.7, -0.3, 0.15, 1.4],
            [1.8, -0.25, -0.1, 1.5],
            [0.5, 0.45, 0.1, 1.2],
        ].forEach(([px, py, pz, r]) => {
            const puff = new THREE.Mesh(new THREE.SphereGeometry(r, 12, 10), cloudMat);
            puff.position.set(px, py, pz);
            cg.add(puff);
        });
        cg.position.set(cfg.x, cfg.y, cfg.z);
        cg.scale.set(cfg.s, cfg.s * 0.5, cfg.s * 0.72);
        scene.add(cg);
        return { mesh: cg, speed: cfg.speed };
    });

    return { cars, clouds };
}

function createExecutiveDesk(scene, labelEntries, ownerName) {
    const group = new THREE.Group();
    group.position.set(0, 0, -4.9);
    group.userData = { employeeSlug: 'boss' };

    const deskTop = new THREE.Mesh(
        new THREE.BoxGeometry(3.25, 0.1, 1.3),
        new THREE.MeshStandardMaterial({ color: 0xb98552, roughness: 0.36, metalness: 0.08 })
    );
    deskTop.position.y = 0.75;
    deskTop.castShadow = true;
    deskTop.receiveShadow = true;
    group.add(deskTop);

    const deskInlay = new THREE.Mesh(
        new THREE.BoxGeometry(2.3, 0.02, 0.85),
        new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.65 })
    );
    deskInlay.position.set(0, 0.805, -0.08);
    group.add(deskInlay);

    const blueAccent = new THREE.Mesh(
        new THREE.BoxGeometry(3.28, 0.06, 1.33),
        new THREE.MeshStandardMaterial({ color: 0x1e3a8a, roughness: 0.32, metalness: 0.25 })
    );
    blueAccent.position.y = 0.68;
    group.add(blueAccent);

    [-1.4, 1.4].forEach((lx) => {
        const leg = new THREE.Mesh(
            new THREE.BoxGeometry(0.14, 0.68, 0.98),
            new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.4, roughness: 0.35 })
        );
        leg.position.set(lx, 0.34, 0);
        leg.castShadow = true;
        group.add(leg);
    });

    const screenAsset = createMonitorScreenTexture('boss');
    drawRoleMonitorScreen(screenAsset.ctx, 'boss', 'working', 'Kantorku Ai Dashboard', 1);
    screenAsset.texture.needsUpdate = true;

    const monitorHousing = new THREE.Mesh(
        new THREE.BoxGeometry(1.6, 0.72, 0.06),
        new THREE.MeshStandardMaterial({ color: 0x1e3a8a, roughness: 0.3, metalness: 0.3 })
    );
    monitorHousing.position.set(0, 1.2, 0.25);
    monitorHousing.castShadow = true;
    group.add(monitorHousing);

    // Front screen (facing Bos Alwi) + Rear status screen (visible from office floor!)
    const monitorFront = new THREE.Mesh(
        new THREE.PlaneGeometry(1.5, 0.64),
        new THREE.MeshBasicMaterial({ map: screenAsset.texture })
    );
    monitorFront.position.set(0, 1.2, 0.215);
    monitorFront.rotation.y = Math.PI;
    group.add(monitorFront);

    const monitorBackPreview = new THREE.Mesh(
        new THREE.PlaneGeometry(1.5, 0.64),
        new THREE.MeshBasicMaterial({ map: screenAsset.texture })
    );
    monitorBackPreview.position.set(0, 1.2, 0.285);
    group.add(monitorBackPreview);

    const bossChar = buildStylizedCharacter('boss', 0x1e3a8a, true);
    bossChar.chairGroup.position.set(0, 0, -0.62);
    group.add(bossChar.chairGroup);

    const bossSeatPos = computeSeatWorldPos(0, -4.9, 0);
    bossChar.avatarGroup.position.copy(bossSeatPos);
    bossChar.avatarGroup.rotation.y = 0;
    scene.add(bossChar.avatarGroup);

    scene.add(group);

    const rugBoss = new THREE.Mesh(
        new THREE.BoxGeometry(3.8, 0.018, 2.35),
        new THREE.MeshStandardMaterial({ color: 0xdbeafe, roughness: 0.92 })
    );
    rugBoss.position.set(0, 0.009, -0.25);
    rugBoss.receiveShadow = true;
    group.add(rugBoss);

    const bossLabelEntry = {
        worldPos: new THREE.Vector3(bossSeatPos.x, 2.15, bossSeatPos.z),
        title: ownerName || 'Bos Alwi',
        subtitle: 'Owner & Director',
        statusKey: 'working',
        statusLabel: 'Komando Aktif',
        accentHex: '#1d4ed8',
        slug: 'boss',
    };
    labelEntries.push(bossLabelEntry);

    return {
        screenAsset,
        bossRig: {
            slug: 'boss',
            employee: { name: ownerName || 'Bos Alwi', title: 'Owner & Director', slug: 'boss' },
            group,
            ...bossChar,
            labelEntry: bossLabelEntry,
            seatWorldPos: bossSeatPos,
            seatRotY: 0,
            walkWaypoints: WALK_LOOP_PRESETS[6],
            walkIndex: 0,
            walkPauseTimer: 0.6,
            walkPhase: 0,
            isWalking: false,
            emoteTimer: 0,
            customBubble: '',
            customBubbleUntil: 0,
            status: 'working',
            statusLabel: 'Komando Aktif',
            activity: 'Memimpin & mengawasi alur kerja seluruh tim',
            currentFile: null,
            focusTarget: new THREE.Vector3(0, 1.05, -4.9),
            cameraOffset: new THREE.Vector3(2.8, 2.2, 2.9),
        },
    };
}

function createAccountPoolCore(scene, accounts) {
    const coreGroup = new THREE.Group();
    coreGroup.position.set(0, 0, -7.05);

    const chassis = new THREE.Mesh(
        new THREE.BoxGeometry(3.85, 2.02, 0.68),
        new THREE.MeshStandardMaterial({ color: 0x0f172a, metalness: 0.35, roughness: 0.28 })
    );
    chassis.position.y = 1.01;
    chassis.castShadow = true;
    coreGroup.add(chassis);

    const innerFace = new THREE.Mesh(
        new THREE.BoxGeometry(3.64, 1.76, 0.06),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, metalness: 0.4, roughness: 0.35 })
    );
    innerFace.position.set(0, 1.0, 0.33);
    coreGroup.add(innerFace);

    const topCap = new THREE.Mesh(
        new THREE.BoxGeometry(3.92, 0.14, 0.74),
        new THREE.MeshStandardMaterial({ color: 0x2563eb, emissive: 0x1d4ed8, emissiveIntensity: 0.28, roughness: 0.3 })
    );
    topCap.position.y = 2.06;
    coreGroup.add(topCap);

    accounts.slice(0, 4).forEach((account, idx) => {
        const color = ACCOUNT_STATUS_COLORS[account.status] ?? ACCOUNT_STATUS_COLORS.disabled;
        const bar = new THREE.Mesh(
            new THREE.BoxGeometry(0.62, 1.35, 0.08),
            new THREE.MeshStandardMaterial({
                color,
                emissive: color,
                emissiveIntensity: account.is_healthy ? 0.55 : 0.25,
            })
        );
        bar.position.set(-1.24 + idx * 0.82, 1.02, 0.35);
        coreGroup.add(bar);
    });

    scene.add(coreGroup);
}

function createEmployeeDesk(scene, employee, coords, labelEntries, walkPresetIdx = 0) {
    const color = ROLE_PALETTE[employee.slug] ?? 0x2563eb;
    const hexColor = `#${color.toString(16).padStart(6, '0')}`;

    const group = new THREE.Group();
    group.position.set(coords.x, 0, coords.z);
    group.rotation.y = coords.rotY;
    group.userData = { employeeSlug: employee.slug };

    // Warm vibrant zone carpet under each cubicle workstation
    const rugTint = new THREE.Color(color).lerp(new THREE.Color(0xffffff), 0.45);
    const deskZoneRug = new THREE.Mesh(
        new THREE.BoxGeometry(2.74, 0.016, 2.38),
        new THREE.MeshStandardMaterial({ color: rugTint, roughness: 0.92 })
    );
    deskZoneRug.position.set(0, 0.008, -0.22);
    deskZoneRug.receiveShadow = true;
    group.add(deskZoneRug);

    // Architectural half-height cubicle partition wall (sekat) with warm oak top rail
    const partitionMat = new THREE.MeshStandardMaterial({ color: 0xece8df, roughness: 0.72 });
    const railMat = new THREE.MeshStandardMaterial({ color: 0x9c6b3b, roughness: 0.48 });
    const plinthMat = new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5 });

    const sideWall = new THREE.Mesh(new THREE.BoxGeometry(0.1, 1.24, 2.24), partitionMat);
    sideWall.position.set(-1.38, 0.62, -0.18);
    sideWall.castShadow = true;
    sideWall.receiveShadow = true;
    group.add(sideWall);

    const sideRail = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.07, 2.28), railMat);
    sideRail.position.set(-1.38, 1.26, -0.18);
    sideRail.castShadow = true;
    group.add(sideRail);

    const sidePlinth = new THREE.Mesh(new THREE.BoxGeometry(0.11, 0.08, 2.26), plinthMat);
    sidePlinth.position.set(-1.38, 0.04, -0.18);
    group.add(sidePlinth);

    const deskTop = new THREE.Mesh(
        new THREE.BoxGeometry(2.18, 0.09, 1.08),
        new THREE.MeshStandardMaterial({ color: 0xf4c5a3, roughness: 0.36, metalness: 0.05 })
    );
    deskTop.position.y = 0.72;
    deskTop.castShadow = true;
    deskTop.receiveShadow = true;
    deskTop.userData = { employeeSlug: employee.slug };
    group.add(deskTop);

    const deskPad = new THREE.Mesh(
        new THREE.BoxGeometry(0.95, 0.015, 0.44),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.75 })
    );
    deskPad.position.set(0.05, 0.77, -0.14);
    group.add(deskPad);

    const divider = new THREE.Mesh(
        new THREE.BoxGeometry(2.14, 0.36, 0.06),
        new THREE.MeshStandardMaterial({
            color,
            transparent: true,
            opacity: 0.88,
            roughness: 0.35,
        })
    );
    divider.position.set(0, 0.93, 0.51);
    group.add(divider);

    const dividerTrim = new THREE.Mesh(
        new THREE.BoxGeometry(2.18, 0.06, 0.08),
        railMat
    );
    dividerTrim.position.set(0, 1.12, 0.51);
    group.add(dividerTrim);

    // Left sleek steel leg + right walnut pedestal drawer cabinet ("meja yg bagus")
    const leftLeg = new THREE.Mesh(
        new THREE.BoxGeometry(0.08, 0.68, 0.84),
        new THREE.MeshStandardMaterial({ color: 0x334155, metalness: 0.45, roughness: 0.35 })
    );
    leftLeg.position.set(-0.94, 0.34, 0);
    leftLeg.castShadow = true;
    group.add(leftLeg);

    const pedestal = new THREE.Mesh(
        new THREE.BoxGeometry(0.48, 0.67, 0.92),
        new THREE.MeshStandardMaterial({ color: 0x7c5434, roughness: 0.52 })
    );
    pedestal.position.set(0.78, 0.335, 0);
    pedestal.castShadow = true;
    pedestal.receiveShadow = true;
    group.add(pedestal);

    [0.16, 0.34, 0.52].forEach((dy) => {
        const handle = new THREE.Mesh(
            new THREE.BoxGeometry(0.16, 0.025, 0.03),
            new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.6, roughness: 0.25 })
        );
        handle.position.set(0.78, dy, -0.47);
        group.add(handle);
    });

    const speakerTower = new THREE.Mesh(
        new THREE.BoxGeometry(0.09, 0.24, 0.09),
        new THREE.MeshStandardMaterial({ color: 0x0f172a, roughness: 0.35 })
    );
    speakerTower.position.set(-0.72, 0.88, 0.12);
    group.add(speakerTower);

    const keyboard = new THREE.Mesh(
        new THREE.BoxGeometry(0.55, 0.025, 0.2),
        new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5 })
    );
    keyboard.position.set(-0.08, 0.78, -0.14);
    group.add(keyboard);

    const mouse = new THREE.Mesh(
        new THREE.BoxGeometry(0.1, 0.025, 0.14),
        new THREE.MeshStandardMaterial({ color: 0x334155, roughness: 0.5 })
    );
    mouse.position.set(0.32, 0.78, -0.14);
    group.add(mouse);

    const mug = new THREE.Mesh(
        new THREE.CylinderGeometry(0.06, 0.055, 0.11, 12),
        new THREE.MeshStandardMaterial({ color, roughness: 0.3 })
    );
    mug.position.set(0.75, 0.82, -0.1);
    group.add(mug);

    // Live Dual-Sided Workstation Monitor (front shows live app to employee, mirror preview on back so Bos Alwi can inspect from ANY angle!)
    const screenAsset = createMonitorScreenTexture(employee.slug);
    const monitorFrame = new THREE.Mesh(
        new THREE.BoxGeometry(1.3, 0.72, 0.05),
        new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.3, metalness: 0.35 })
    );
    monitorFrame.position.set(0, 1.18, 0.22);
    monitorFrame.castShadow = true;
    monitorFrame.userData = { employeeSlug: employee.slug };
    group.add(monitorFrame);

    const monitorDisplayFront = new THREE.Mesh(
        new THREE.PlaneGeometry(1.22, 0.64),
        new THREE.MeshBasicMaterial({ map: screenAsset.texture })
    );
    monitorDisplayFront.position.set(0, 1.18, 0.19);
    monitorDisplayFront.rotation.y = Math.PI;
    monitorDisplayFront.userData = { employeeSlug: employee.slug };
    group.add(monitorDisplayFront);

    // Live screen preview also visible from aisle side so no monitor ever looks blank/polos!
    const monitorDisplayAisle = new THREE.Mesh(
        new THREE.PlaneGeometry(1.22, 0.64),
        new THREE.MeshBasicMaterial({ map: screenAsset.texture })
    );
    monitorDisplayAisle.position.set(0, 1.18, 0.25);
    monitorDisplayAisle.userData = { employeeSlug: employee.slug };
    group.add(monitorDisplayAisle);

    const monitorStand = new THREE.Mesh(
        new THREE.CylinderGeometry(0.04, 0.09, 0.22, 10),
        new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.5 })
    );
    monitorStand.position.set(0, 0.83, 0.22);
    group.add(monitorStand);

    const beaconMat = new THREE.MeshStandardMaterial({
        color,
        emissive: color,
        emissiveIntensity: 0.45,
    });
    const beacon = new THREE.Mesh(new THREE.SphereGeometry(0.08, 12, 12), beaconMat);
    beacon.position.set(-0.84, 0.84, 0.22);
    group.add(beacon);

    // Stylized Character (chair stays at desk; avatarGroup lives in scene so character can stand & stroll!)
    const character = buildStylizedCharacter(employee.slug, color, false);
    character.chairGroup.position.set(0, 0, -0.62);
    group.add(character.chairGroup);

    const seatWorldPos = computeSeatWorldPos(coords.x, coords.z, coords.rotY);
    character.avatarGroup.position.copy(seatWorldPos);
    character.avatarGroup.rotation.y = coords.rotY;
    scene.add(character.avatarGroup);

    scene.add(group);

    const statusKey = employee.status || 'idle';
    const meta = STATUS_META[statusKey] || STATUS_META.idle;

    const labelEntry = {
        worldPos: new THREE.Vector3(seatWorldPos.x, 2.08, seatWorldPos.z),
        title: employee.name,
        subtitle: employee.title,
        statusKey,
        statusLabel: employee.status_label || meta.label,
        accentHex: hexColor,
        slug: employee.slug,
    };
    labelEntries.push(labelEntry);

    return {
        slug: employee.slug,
        employee,
        group,
        ...character,
        beaconMat,
        screenAsset,
        labelEntry,
        seatWorldPos,
        seatRotY: coords.rotY,
        walkWaypoints: WALK_LOOP_PRESETS[walkPresetIdx % WALK_LOOP_PRESETS.length],
        walkIndex: 0,
        walkPauseTimer: 0.4 + walkPresetIdx * 0.35,
        walkPhase: walkPresetIdx * 1.15,
        isWalking: false,
        emoteTimer: 0,
        customBubble: '',
        customBubbleUntil: 0,
        status: statusKey,
        statusLabel: employee.status_label || meta.label,
        activity: employee.activity || 'Siap menerima perintah Bos Alwi',
        currentFile: employee.current_file || null,
        focusTarget: new THREE.Vector3(coords.x, 1.05, coords.z),
        cameraOffset: new THREE.Vector3(coords.x < 0 ? -2.8 : 2.8, 2.2, -2.5),
    };
}

export function initKantorOffice3D() {
    const canvas = document.getElementById('kantor-3d-canvas');
    const wrapper = document.getElementById('kantor-3d-wrapper');
    const labelsContainer = document.getElementById('kantor-3d-labels');
    const dataNode = document.getElementById('kantor-office-data') || document.getElementById('kantor-office-payload');

    if (!canvas || !wrapper || !labelsContainer || !dataNode) {
        return;
    }

    let payload;
    try {
        payload = JSON.parse(dataNode.textContent || '{}');
    } catch {
        return;
    }

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
    } catch {
        const fallback = document.createElement('div');
        fallback.className = 'flex h-full items-center justify-center p-6 text-center text-xs font-medium text-slate-600';
        fallback.textContent = 'WebGL tidak tersedia di browser ini. Gunakan panel Log & Kartu Tim di bawah.';
        labelsContainer.appendChild(fallback);
        return;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.domElement.addEventListener('webglcontextlost', (ev) => {
        ev.preventDefault();
    }, false);
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.03;

    const scene = new THREE.Scene();
    const syncSceneSkyTheme = () => {
        const isDark = document.documentElement.classList.contains('dark');
        const skyHex = isDark ? 0x0a1326 : 0xdbeafe;
        scene.background = new THREE.Color(skyHex);
        scene.fog = new THREE.Fog(skyHex, 68, 240);
    };
    syncSceneSkyTheme();
    window.addEventListener('kantor:theme-changed', syncSceneSkyTheme);

    const isMobileViewport = () => wrapper.clientWidth < 640;
    const getResponsiveFov = () => {
        const aspect = wrapper.clientWidth / Math.max(1, wrapper.clientHeight);
        if (aspect < 0.78) {
            return Math.min(64, Math.round(45 / Math.max(0.54, Math.sqrt(aspect))));
        }
        return isMobileViewport() ? 52 : 42;
    };
    const getDefaultCamPos = () => {
        const w = wrapper.clientWidth;
        const h = Math.max(1, wrapper.clientHeight);
        const aspect = w / h;
        if (w < 640 || aspect < 0.85) {
            const pullBack = aspect < 0.75 ? 1.44 : 1.18;
            return new THREE.Vector3(16.2 * pullBack, 13.5 * pullBack, 18.8 * pullBack);
        }
        return new THREE.Vector3(15.2, 12.6, 17.6);
    };
    const defaultTarget = new THREE.Vector3(0, 0.2, 0.2);

    const camera = new THREE.PerspectiveCamera(
        getResponsiveFov(),
        wrapper.clientWidth / Math.max(1, wrapper.clientHeight),
        0.1,
        320
    );
    camera.position.copy(getDefaultCamPos());

    const controls = new OrbitControls(camera, canvas);
    controls.target.copy(defaultTarget);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.enableZoom = true;
    controls.zoomSpeed = 1.58;
    controls.rotateSpeed = 0.88;
    controls.enablePan = true;
    controls.screenSpacePanning = true;
    controls.panSpeed = 1.08;
    controls.minDistance = 2.8;
    controls.maxDistance = 135;
    controls.maxPolarAngle = Math.PI / 1.92;
    controls.minPolarAngle = 0.16;
    controls.touches = {
        ONE: THREE.TOUCH.ROTATE,
        TWO: THREE.TOUCH.DOLLY_PAN,
    };
    controls.addEventListener('start', () => {
        targetCameraPos = null;
        targetLookAt = null;
        userInteractUntil = performance.now() + 2400;
    });

    scene.add(new THREE.AmbientLight(0xffffff, 0.85));
    scene.add(new THREE.HemisphereLight(0xf0f9ff, 0xcbd5e1, 0.7));

    const fillLight = new THREE.DirectionalLight(0xe0f2fe, 0.38);
    fillLight.position.set(-9, 8, -7);
    scene.add(fillLight);

    const keyLight = new THREE.DirectionalLight(0xfffbeb, 1.15);
    keyLight.position.set(8, 14, 9);
    keyLight.castShadow = true;
    keyLight.shadow.mapSize.width = 1024;
    keyLight.shadow.mapSize.height = 1024;
    keyLight.shadow.camera.near = 2;
    keyLight.shadow.camera.far = 35;
    keyLight.shadow.camera.left = -10;
    keyLight.shadow.camera.right = 10;
    keyLight.shadow.camera.top = 10;
    keyLight.shadow.camera.bottom = -10;
    scene.add(keyLight);

    const labelEntries = [];
    const activeFloor = Number(payload.floor || 1);
    const { cars: cityCars, clouds: skyClouds } = createCitySurrounding(scene);
    createStudioEnvironment(scene, activeFloor);
    const { screenAsset: bossScreenAsset, bossRig } = createExecutiveDesk(scene, labelEntries, payload.owner_name);
    createAccountPoolCore(scene, payload.accounts || []);

    const employeeRigs = (payload.employees || []).map((employee, idx) => {
        const coords = DESK_COORDINATES[idx % DESK_COORDINATES.length];
        return createEmployeeDesk(scene, employee, coords, labelEntries, idx);
    });
    const allCharacterRigs = [...employeeRigs, bossRig];

    const SVG_NS = 'http://www.w3.org/2000/svg';
    const tetherSvg = document.createElementNS(SVG_NS, 'svg');
    tetherSvg.setAttribute('class', 'pointer-events-none absolute inset-0 h-full w-full');
    labelsContainer.appendChild(tetherSvg);

    const labelDomMap = labelEntries.map((entry) => {
        const el = document.createElement('div');
        el.className =
            'pointer-events-none select-none absolute flex -translate-x-1/2 -translate-y-full flex-col items-center';

        const bubbleEl = document.createElement('div');
        bubbleEl.className =
            'kantor-speech-bubble mb-1 w-fit max-w-[138px] items-center gap-1 rounded-lg border border-blue-200/90 bg-white/95 px-1.5 py-[2px] text-[8px] font-semibold leading-tight text-slate-800 shadow-xs backdrop-blur dark:border-sky-400/65 dark:bg-slate-900/95 dark:text-slate-50 sm:max-w-[156px] sm:text-[8.5px]';
        bubbleEl.style.display = 'none';

        const bubbleDotsEl = document.createElement('span');
        bubbleDotsEl.className = 'kantor-typing-dot hidden h-1.5 w-1.5 shrink-0 animate-pulse rounded-full';
        bubbleDotsEl.style.background = entry.accentHex;

        const bubbleTextEl = document.createElement('span');
        bubbleTextEl.className = 'truncate';
        bubbleTextEl.textContent = 'Siap membantu!';

        bubbleEl.appendChild(bubbleDotsEl);
        bubbleEl.appendChild(bubbleTextEl);
        el.appendChild(bubbleEl);

        const cardBox = document.createElement('div');
        cardBox.className =
            'inline-flex w-fit flex-col rounded-xl border border-slate-700/85 bg-slate-900/90 px-2 py-[2.5px] text-left shadow-md shadow-slate-950/25 backdrop-blur hover:border-blue-400';

        const topRow = document.createElement('div');
        topRow.className = 'flex items-center gap-1.5 whitespace-nowrap';

        const dot = document.createElement('span');
        dot.className = 'inline-block h-1.5 w-1.5 shrink-0 rounded-full';
        dot.style.background = entry.accentHex;

        const nameSpan = document.createElement('span');
        nameSpan.className = 'text-[9.5px] font-extrabold text-white';
        nameSpan.textContent = entry.title;

        const statusPill = document.createElement('span');
        const meta = STATUS_META[entry.statusKey] || STATUS_META.idle;
        statusPill.className = `shrink-0 rounded-full border px-1.5 py-[1px] text-[7.5px] font-bold leading-tight ${meta.pillClass}`;
        statusPill.textContent = entry.statusLabel;

        topRow.appendChild(dot);
        topRow.appendChild(nameSpan);
        topRow.appendChild(statusPill);
        cardBox.appendChild(topRow);

        const roleInfoEl = document.createElement('div');
        roleInfoEl.className = 'mt-0.5 max-w-[155px] truncate border-t border-slate-700/80 pt-0.5 text-[8.5px] font-semibold text-sky-200 sm:max-w-[230px]';
        roleInfoEl.textContent = entry.subtitle;
        roleInfoEl.style.display = 'none';
        cardBox.appendChild(roleInfoEl);

        el.appendChild(cardBox);

        if (entry.slug === 'boss') {
            bossRig.statusPillEl = statusPill;
        }

        const tetherLine = document.createElementNS(SVG_NS, 'line');
        tetherLine.setAttribute('stroke', entry.accentHex);
        tetherLine.setAttribute('stroke-opacity', '0.45');
        tetherLine.setAttribute('stroke-width', '1.25');
        tetherLine.setAttribute('stroke-dasharray', '3 3');
        tetherLine.style.display = 'none';
        tetherSvg.appendChild(tetherLine);

        const tetherDot = document.createElementNS(SVG_NS, 'circle');
        tetherDot.setAttribute('r', '2.5');
        tetherDot.setAttribute('fill', entry.accentHex);
        tetherDot.setAttribute('fill-opacity', '0.7');
        tetherDot.style.display = 'none';
        tetherSvg.appendChild(tetherDot);

        labelsContainer.appendChild(el);
        return { entry, el, cardBox, nameSpan, roleInfoEl, bubbleEl, bubbleDotsEl, bubbleTextEl, statusPill, tetherLine, tetherDot };
    });

    const getOwnerName = () => String(payload.owner_name || 'Bos Alwi').trim() || 'Bos Alwi';
    const syncCharacterDisplayName = (slug, newName) => {
        const clean = String(newName || '').trim();
        if (!clean) return;
        const rig = getCharacterRig(slug);
        if (rig) {
            rig.name = clean;
        }
        const labelObj = labelDomMap.find((item) => item.entry.slug === slug);
        if (labelObj) {
            labelObj.entry.title = clean;
            if (labelObj.nameSpan && labelObj.nameSpan.textContent !== clean) {
                labelObj.nameSpan.textContent = clean;
            }
        }
    };

    let targetCameraPos = null;
    let targetLookAt = null;
    let selectedSlug = null;
    let panMode = false;
    let showSpeechBubbles = false;
    let isFallbackFullscreen = false;
    let activeLogFilter = 'all';
    let currentLogs = Array.isArray(payload.logs) ? [...payload.logs] : [];
    let currentTaskQueue = Array.isArray(payload.task_queue) ? [...payload.task_queue] : [];
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const stageEl = document.getElementById('kantor-3d-stage');
    const toggleBubblesBtn = document.getElementById('btn-toggle-bubbles');
    const fullscreenBtn = document.getElementById('btn-fullscreen-office');
    const controlsPadEl = document.getElementById('kantor-3d-controls-pad');
    const fsActionsEl = document.getElementById('kantor-fs-actions');
    const fsLogsBtn = document.getElementById('btn-fs-logs');
    const fsLogsDrawer = document.getElementById('kantor-fs-log-drawer');
    const fsLogsList = document.getElementById('kantor-fs-log-list');
    const fsCloseLogsBtn = document.getElementById('btn-close-fs-logs');
    const fsProgressBarEl = document.getElementById('fs-pipeline-progress-bar');
    const fsProgressBadgeEl = document.getElementById('fs-pipeline-progress-badge');
    const fsProjectSubtitleEl = document.getElementById('fs-log-project-subtitle');
    const fsNewProjectBtn = document.getElementById('btn-fs-new-project');
    const fsToastEl = document.getElementById('kantor-fs-toast');
    const toggleNavModeBtn = document.getElementById('btn-toggle-nav-mode');
    const resetCameraBtn = document.getElementById('btn-reset-camera');
    const logContainer = document.getElementById('live-activity-log');
    const progressBarEl = document.getElementById('pipeline-progress-bar');
    const progressBadgeEl = document.getElementById('pipeline-progress-badge');
    const projectSubtitleEl = document.getElementById('log-project-subtitle');

    const getCharacterRig = (slug) => allCharacterRigs.find((r) => r.slug === slug) || null;

    function isOfficeFullscreenActive() {
        if (!stageEl) return false;
        return Boolean(
            document.fullscreenElement === stageEl
            || document.webkitFullscreenElement === stageEl
            || isFallbackFullscreen
        );
    }

    function syncFullscreenUi() {
        if (!stageEl) return;
        const active = isOfficeFullscreenActive();
        stageEl.classList.toggle('kantor-stage-fullscreen', isFallbackFullscreen);
        document.body.style.overflow = active ? 'hidden' : '';

        if (fullscreenBtn) {
            fullscreenBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
            const labelEl = fullscreenBtn.querySelector('[data-fullscreen-label]');
            const expandIcon = fullscreenBtn.querySelector('[data-fs-expand]');
            const compressIcon = fullscreenBtn.querySelector('[data-fs-compress]');
            if (labelEl) {
                labelEl.textContent = active ? 'Tutup Penuh' : 'Layar Penuh';
            }
            if (expandIcon) expandIcon.classList.toggle('hidden', active);
            if (compressIcon) compressIcon.classList.toggle('hidden', !active);
        }
        if (!active && fsLogsDrawer) {
            fsLogsDrawer.classList.add('hidden');
            fsLogsDrawer.classList.remove('flex');
            if (fsLogsBtn) fsLogsBtn.setAttribute('aria-expanded', 'false');
        }
        if (!active && controlsPadEl) {
            controlsPadEl.classList.remove('left-2', 'sm:left-3', 'items-start', 'origin-bottom-left');
            controlsPadEl.classList.add('right-2', 'sm:right-3', 'items-end', 'origin-bottom-right');
        }

        requestAnimationFrame(() => {
            resizeRenderer();
            if (!selectedSlug) {
                targetCameraPos = getDefaultCamPos();
                targetLookAt = defaultTarget.clone();
            }
        });
        setTimeout(() => resizeRenderer(), 120);
    }

    async function exitOfficeFullscreen() {
        isFallbackFullscreen = false;
        try {
            if (document.fullscreenElement === stageEl && document.exitFullscreen) {
                await document.exitFullscreen();
            } else if (document.webkitFullscreenElement === stageEl && document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            }
        } catch {
            // Fallback class already cleared
        }
        syncFullscreenUi();
    }

    async function enterOfficeFullscreen() {
        if (!stageEl) return;
        const reqFs = stageEl.requestFullscreen || stageEl.webkitRequestFullscreen;
        if (typeof reqFs === 'function') {
            try {
                const res = reqFs.call(stageEl);
                if (res && typeof res.then === 'function') {
                    await res;
                }
                syncFullscreenUi();
                return;
            } catch {
                // Fall back to fixed viewport mode when browser blocks native fullscreen
            }
        }
        isFallbackFullscreen = true;
        syncFullscreenUi();
    }

    if (fullscreenBtn && stageEl) {
        fullscreenBtn.addEventListener('click', () => {
            if (isOfficeFullscreenActive()) {
                exitOfficeFullscreen();
            } else {
                enterOfficeFullscreen();
            }
        });
        document.addEventListener('fullscreenchange', () => {
            if (document.fullscreenElement !== stageEl) {
                isFallbackFullscreen = false;
            }
            syncFullscreenUi();
        });
        document.addEventListener('webkitfullscreenchange', () => {
            if (document.webkitFullscreenElement !== stageEl) {
                isFallbackFullscreen = false;
            }
            syncFullscreenUi();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && isFallbackFullscreen) {
                exitOfficeFullscreen();
                return;
            }
            if ((e.key === 'f' || e.key === 'F') && !e.metaKey && !e.ctrlKey && !e.altKey) {
                const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
                if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable) {
                    return;
                }
                e.preventDefault();
                if (isOfficeFullscreenActive()) {
                    exitOfficeFullscreen();
                } else {
                    enterOfficeFullscreen();
                }
            }
        });
    }

    function showFsToast(message, isError = false) {
        if (!fsToastEl) return;
        fsToastEl.textContent = message;
        fsToastEl.className = isError
            ? 'pointer-events-none absolute top-3 left-1/2 z-40 -translate-x-1/2 rounded-full bg-rose-600 px-3.5 py-1.5 text-[11px] font-extrabold text-white shadow-lg'
            : 'pointer-events-none absolute top-3 left-1/2 z-40 -translate-x-1/2 rounded-full bg-emerald-600 px-3.5 py-1.5 text-[11px] font-extrabold text-white shadow-lg';
        fsToastEl.classList.remove('hidden');
        window.clearTimeout(fsToastEl._hideTimer);
        fsToastEl._hideTimer = window.setTimeout(() => {
            fsToastEl.classList.add('hidden');
        }, 3600);
    }

    function setFsLogDrawerOpen(open) {
        if (!fsLogsDrawer) return;
        fsLogsDrawer.classList.toggle('hidden', !open);
        fsLogsDrawer.classList.toggle('flex', open);
        if (fsLogsBtn) {
            fsLogsBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        if (controlsPadEl) {
            controlsPadEl.classList.toggle('left-2', open);
            controlsPadEl.classList.toggle('sm:left-3', open);
            controlsPadEl.classList.toggle('origin-bottom-left', open);
            controlsPadEl.classList.toggle('items-start', open);
            controlsPadEl.classList.toggle('right-2', !open);
            controlsPadEl.classList.toggle('sm:right-3', !open);
            controlsPadEl.classList.toggle('origin-bottom-right', !open);
            controlsPadEl.classList.toggle('items-end', !open);
        }
        if (open) {
            renderLogStream();
        }
    }

    if (fsLogsBtn && fsLogsDrawer) {
        fsLogsBtn.addEventListener('click', () => {
            const isOpen = !fsLogsDrawer.classList.contains('hidden');
            setFsLogDrawerOpen(!isOpen);
        });
    }

    if (fsCloseLogsBtn) {
        fsCloseLogsBtn.addEventListener('click', () => setFsLogDrawerOpen(false));
    }

    if (fsNewProjectBtn && stageEl) {
        fsNewProjectBtn.addEventListener('click', () => {
            const modalId = fsNewProjectBtn.getAttribute('data-fs-open-project');
            const modal = modalId ? document.getElementById(modalId) : null;
            if (!modal || typeof modal.showModal !== 'function') {
                return;
            }
            if (!modal._fsOrigParent) {
                modal._fsOrigParent = modal.parentNode;
                modal._fsOrigNext = modal.nextSibling;
                modal.addEventListener('close', () => {
                    if (modal._fsOrigParent && modal.parentNode === stageEl) {
                        modal._fsOrigParent.insertBefore(modal, modal._fsOrigNext || null);
                    }
                });
            }
            const form = modal.querySelector('form');
            if (form && !form.dataset.fsAjaxBound) {
                form.dataset.fsAjaxBound = '1';
                form.addEventListener('submit', async (ev) => {
                    if (!isOfficeFullscreenActive()) {
                        return;
                    }
                    ev.preventDefault();
                    const submitBtn = form.querySelector('button[type="submit"]');
                    const prevText = submitBtn ? submitBtn.textContent : '';
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Mengirim...';
                    }
                    try {
                        const resp = await fetch(form.action, {
                            method: 'POST',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                            body: new FormData(form),
                        });
                        const data = await resp.json().catch(() => ({}));
                        if (!resp.ok) {
                            const errMsg = data?.message || 'Periksa kembali isian formulir proyek.';
                            showFsToast(errMsg, true);
                            return;
                        }
                        if (data.live_state_url) {
                            payload.live_state_url = data.live_state_url;
                        }
                        if (data.project_id) {
                            watchedProjectId = data.project_id;
                        }
                        form.reset();
                        modal.close();
                        showFsToast(data.message || 'Proyek baru dikirim ke tim!');
                        await pollLiveStateOnce();
                    } catch {
                        showFsToast('Gagal mengirim proyek. Coba ulangi.', true);
                    } finally {
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.textContent = prevText;
                        }
                    }
                });
            }
            if (document.fullscreenElement === stageEl || document.webkitFullscreenElement === stageEl) {
                stageEl.appendChild(modal);
            }
            modal.showModal();
        });
    }

    const GREETING_REPLIES = [
        'Siap Bos Alwi! Ada arahan baru? 🫡',
        'Hadir Bos! Langsung gas bila ada tugas!',
        'Halo Bos! Semua di pantauan aman ✨',
        'Siap menerima komando, Bos Alwi!',
    ];

    function triggerCharacterWave(rig, customReply = null) {
        if (!rig) return;
        rig.emoteTimer = 2.6;
        rig.customBubble = customReply || GREETING_REPLIES[Math.floor(Math.random() * GREETING_REPLIES.length)];
        const owner = getOwnerName();
        const replies = [
            `Siap ${owner}! Ada arahan baru? 🫡`,
            'Hadir Bos! Langsung gas bila ada tugas!',
            'Halo Bos! Semua di pantauan aman ✨',
            `Siap menerima komando, ${owner}!`,
        ];
        rig.customBubble = customReply || replies[Math.floor(Math.random() * replies.length)];
        rig.customBubbleUntil = Date.now() + 4500;
    }

    function applyEmployeeUiSync(rig) {
        const meta = STATUS_META[rig.status] || STATUS_META.idle;

        const labelObj = labelDomMap.find((item) => item.entry.slug === rig.slug);
        if (labelObj) {
            labelObj.statusPill.className = `shrink-0 rounded-full border px-1.5 py-[1px] text-[7.5px] font-bold leading-tight ${meta.pillClass}`;
            labelObj.statusPill.textContent = rig.statusLabel;
        }

        const cardBadge = document.querySelector(`[data-employee-status-badge="${rig.slug}"]`);
        if (cardBadge) {
            cardBadge.className = `inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold ${meta.cardBadgeClass}`;
            cardBadge.textContent = '';
            const dot = document.createElement('span');
            dot.className = 'h-1.5 w-1.5 rounded-full';
            dot.style.background = meta.dotColor;
            if (rig.status === 'working' || rig.status === 'reviewing' || rig.status === 'auditing') {
                dot.classList.add('animate-ping');
            }
            cardBadge.appendChild(dot);
            cardBadge.append(rig.statusLabel);
        }

        const stagePill = document.querySelector(`[data-stage-pill="${rig.slug}"]`);
        if (stagePill) {
            if (rig.status === 'done') {
                stagePill.className = 'cursor-pointer rounded-lg border border-emerald-300/50 bg-emerald-400/30 px-1.5 py-1 font-bold text-white transition hover:bg-emerald-400/45';
            } else if (rig.status === 'working' || rig.status === 'reviewing' || rig.status === 'auditing') {
                stagePill.className = 'cursor-pointer rounded-lg bg-white px-1.5 py-1 font-extrabold text-blue-700 transition';
            } else {
                stagePill.className = 'cursor-pointer rounded-lg bg-white/15 px-1.5 py-1 font-semibold text-blue-50 transition hover:bg-white/25 hover:text-white';
            }
        }

        const actEl = document.querySelector(`[data-employee-activity-text="${rig.slug}"]`);
        if (actEl) {
            actEl.textContent = rig.currentFile ? `${rig.activity} • ${rig.currentFile}` : rig.activity;
        }
    }

    function getLogRenderTargets() {
        const targets = [];
        if (logContainer) targets.push(logContainer);
        if (fsLogsList && fsLogsDrawer && !fsLogsDrawer.classList.contains('hidden')) {
            targets.push(fsLogsList);
        }
        return targets;
    }

    function renderTaskQueuePanel() {
        getLogRenderTargets().forEach((targetEl) => renderTaskQueueInto(targetEl));
    }

function renderTaskQueueInto(targetContainer) {
    if (!targetContainer) return;
    targetContainer.textContent = '';

    if (currentTaskQueue.length === 0) {
        const emptyBox = document.createElement('div');
        emptyBox.className = 'ka-chat-card flex h-44 flex-col items-center justify-center rounded-xl border-dashed p-5 text-center';
        const p = document.createElement('p');
        p.className = 'font-bold';
        p.textContent = 'Belum ada antrean tugas pada proyek ini.';
        emptyBox.appendChild(p);
        targetContainer.appendChild(emptyBox);
        return;
    }

    const statusOrder = { running: 0, pending: 1, failed: 2, passed: 3, skipped: 4 };
    const ordered = [...currentTaskQueue].sort((a, b) => {
        const rankDiff = (statusOrder[a.status] ?? 9) - (statusOrder[b.status] ?? 9);
        if (rankDiff !== 0) return rankDiff;
        return Number(a.id || 0) - Number(b.id || 0);
    });

    const activeOrPending = ordered.filter((t) => t.status === 'running' || t.status === 'pending' || t.status === 'failed');
    const finishedTasks = ordered.filter((t) => t.status !== 'running' && t.status !== 'pending' && t.status !== 'failed');

    const createQueueCard = (task) => {
        const card = document.createElement('div');
        const isRunning = task.status === 'running';
        const isPending = task.status === 'pending';
        const isFailed = task.status === 'failed';
        const isDone = task.status === 'passed';

        card.className = isRunning
            ? 'ka-chat-card-active rounded-xl p-3'
            : (isFailed
                ? 'ka-chat-card-error rounded-xl p-3'
                : 'ka-chat-card rounded-xl p-3');

        const top = document.createElement('div');
        top.className = 'flex items-center justify-between gap-2';

        const left = document.createElement('div');
        left.className = 'min-w-0';
        const title = document.createElement('p');
        title.className = 'truncate font-bold';
        title.textContent = `#${task.id} • ${task.employee_name} — ${task.title}`;
        const sub = document.createElement('p');
        sub.className = 'mt-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400';
        sub.textContent = `Stage: ${task.stage} • Iterasi ${task.iteration || 1}`;
        left.appendChild(title);
        left.appendChild(sub);

        const badge = document.createElement('span');
        badge.className = isRunning
            ? 'shrink-0 rounded-md bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white'
            : (isPending
                ? 'shrink-0 rounded-md bg-amber-500/15 px-2 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300'
                : (isFailed
                    ? 'shrink-0 rounded-md bg-rose-500/15 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:text-rose-300'
                    : (isDone
                        ? 'shrink-0 rounded-md bg-emerald-500/15 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:text-emerald-300'
                        : 'shrink-0 rounded-md bg-slate-500/15 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:text-slate-300')));
        badge.textContent = task.status_label || task.status;

        top.appendChild(left);
        top.appendChild(badge);
        card.appendChild(top);

        if ((task.can_skip && task.skip_url) || (task.can_retry && task.retry_url)) {
            const actions = document.createElement('div');
            actions.className = 'mt-2 flex flex-wrap items-center gap-1.5';

            const makePostAction = (url, label, btnClass) => {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = url;
                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = csrfToken;
                const btn = document.createElement('button');
                btn.type = 'submit';
                btn.className = btnClass;
                btn.textContent = label;
                form.appendChild(tokenInput);
                form.appendChild(btn);
                return form;
            };

            if (task.can_skip && task.skip_url) {
                actions.appendChild(
                    makePostAction(
                        task.skip_url,
                        'Lewati Task',
                        'cursor-pointer rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-900 transition hover:bg-amber-100 dark:border-amber-600/50 dark:bg-amber-500/15 dark:text-amber-200'
                    )
                );
            }
            if (task.can_retry && task.retry_url) {
                actions.appendChild(
                    makePostAction(
                        task.retry_url,
                        'Ulangi Task',
                        'cursor-pointer rounded-lg bg-blue-600 px-2.5 py-1 text-[10px] font-bold text-white transition hover:bg-blue-700'
                    )
                );
            }
            card.appendChild(actions);
        }

        return card;
    };

    if (activeOrPending.length === 0) {
        const doneBanner = document.createElement('div');
        doneBanner.className = 'ka-chat-card rounded-xl p-3 text-center font-semibold';
        doneBanner.textContent = 'Tidak ada antrean berjalan — semua tugas saat ini sudah selesai.';
        targetContainer.appendChild(doneBanner);
    } else {
        activeOrPending.forEach((task) => {
            targetContainer.appendChild(createQueueCard(task));
        });
    }

    if (finishedTasks.length > 0) {
        const details = document.createElement('details');
        details.className = 'ka-chat-readgroup rounded-xl p-2.5 text-[11px]';
        const summary = document.createElement('summary');
        summary.className = 'flex cursor-pointer list-none items-center justify-between font-bold';
        summary.textContent = `Riwayat tugas selesai (${finishedTasks.length} tugas — klik untuk buka)`;
        details.appendChild(summary);

        const listWrap = document.createElement('div');
        listWrap.className = 'mt-2 space-y-2 border-t border-slate-200 pt-2 dark:border-slate-800';
        finishedTasks.forEach((task) => {
            listWrap.appendChild(createQueueCard(task));
        });
        details.appendChild(listWrap);
        targetContainer.appendChild(details);
    }
}

function createRobloxPortraitSvg(slug) {
    const bgMap = {
        owner: '#1d4ed8',
        pm: '#2563eb',
        uiux: '#e11d48',
        backend: '#059669',
        mobile: '#0284c7',
        qa: '#d97706',
        security: '#4f46e5',
        ugc_strategist: '#2563eb',
        ugc_script: '#e11d48',
        ugc_producer: '#7c3aed',
        ugc_reviewer: '#d97706',
        ugc_qc: '#059669',
        system: '#334155',
    };
    const isFemale = ['uiux', 'ugc_script', 'ugc_reviewer', 'ugc_qc'].includes(slug);
    const shirt = bgMap[slug] || '#334155';
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 40 40');
    svg.setAttribute('class', 'h-9 w-9 shrink-0 rounded-lg border border-slate-200 dark:border-slate-700');

    const addRect = (x, y, w, h, fill, rx = 0) => {
        const r = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
        r.setAttribute('x', String(x));
        r.setAttribute('y', String(y));
        r.setAttribute('width', String(w));
        r.setAttribute('height', String(h));
        r.setAttribute('fill', fill);
        if (rx > 0) r.setAttribute('rx', String(rx));
        svg.appendChild(r);
    };

    addRect(0, 0, 40, 40, '#172554');
    addRect(6, 27, 28, 15, shirt, 4);
    addRect(15, 27, 10, 4, '#ffffff', 1);
    addRect(10, 8, 20, 19, '#fde0be', 5);

    if (isFemale) {
        addRect(8, 5, 24, 9, '#f43f5e', 4);
        addRect(8, 11, 4, 17, '#e11d48', 1);
        addRect(28, 11, 4, 17, '#e11d48', 1);
        addRect(11, 19, 3, 2, '#fda4af', 1);
        addRect(26, 19, 3, 2, '#fda4af', 1);
    } else {
        const hair = slug === 'qa' ? '#451a03' : '#0f172a';
        addRect(9, 5, 22, 7, hair, 3);
        if (slug === 'owner') {
            addRect(13, 2, 14, 4, '#facc15', 1);
        }
    }

    addRect(14, 15, 2.8, 4.2, '#0f172a', 1);
    addRect(23.2, 15, 2.8, 4.2, '#0f172a', 1);
    addRect(16, 22, 8, 1.8, '#1e293b', 1);

    if (slug === 'owner' || slug === 'pm' || slug === 'qa') {
        addRect(12, 14, 6.5, 5.5, 'rgba(15,23,42,0.22)', 1);
        addRect(21.5, 14, 6.5, 5.5, 'rgba(15,23,42,0.22)', 1);
    }
    if (slug === 'backend' || slug === 'security' || slug === 'ugc_producer') {
        addRect(6, 13, 3.5, 9, '#38bdf8', 1.5);
        addRect(30.5, 13, 3.5, 9, '#38bdf8', 1.5);
    }

    return svg;
}

function compactConsecutiveReadLogs(logs) {
    const result = [];
    let i = 0;
    while (i < logs.length) {
        const curr = logs[i];
        const isReadMsg = typeof curr.message === 'string'
            && (curr.message.startsWith('Membaca file') || curr.message.startsWith('Selesai membaca file'))
            && curr.work_state !== 'active';

        if (!isReadMsg) {
            result.push(curr);
            i += 1;
            continue;
        }

        const batch = [curr];
        let j = i + 1;
        while (
            j < logs.length
            && logs[j].employee_slug === curr.employee_slug
            && logs[j].work_state !== 'active'
            && typeof logs[j].message === 'string'
            && (logs[j].message.startsWith('Membaca file') || logs[j].message.startsWith('Selesai membaca file'))
        ) {
            batch.push(logs[j]);
            j += 1;
        }

        if (batch.length >= 2) {
            result.push({
                ...curr,
                _isReadGroup: true,
                _items: batch,
            });
        } else {
            result.push(curr);
        }
        i = j;
    }
    return result;
}

function renderLogStream() {
    const targets = getLogRenderTargets();
    if (targets.length === 0) {
        return;
    }

    if (activeLogFilter === 'queue') {
        renderTaskQueuePanel();
        return;
    }

    targets.forEach((targetEl) => renderLogsInto(targetEl));
}

function renderLogsInto(targetContainer) {
    if (!targetContainer) return;

    const openReadGroupKeys = new Set();
    targetContainer.querySelectorAll('details[open][data-read-group-key]').forEach((d) => {
        openReadGroupKeys.add(d.getAttribute('data-read-group-key'));
    });

    const filtered = activeLogFilter === 'all'
        ? currentLogs
        : currentLogs.filter((item) => item.employee_slug === activeLogFilter);

    const compacted = compactConsecutiveReadLogs(filtered);
    targetContainer.textContent = '';

    if (compacted.length === 0) {
        const emptyBox = document.createElement('div');
        emptyBox.className = 'ka-chat-card flex h-44 flex-col items-center justify-center rounded-xl border-dashed p-5 text-center';
        const title = document.createElement('p');
        title.className = 'font-bold';
        title.textContent = 'Belum ada obrolan tim';
        const desc = document.createElement('p');
        desc.className = 'mt-1 text-[11px] text-slate-500 dark:text-slate-400';
        desc.textContent = 'Klik "+ Tambah Proyek Baru" di Daftar Proyek Klien untuk menugaskan tim.';
        emptyBox.appendChild(title);
        emptyBox.appendChild(desc);
        targetContainer.appendChild(emptyBox);
        return;
    }

    const roleShortName = {
        owner: 'Owner',
        pm: 'PM',
        uiux: 'UI/UX',
        backend: 'Web/API',
        mobile: 'Mobile',
        qa: 'QA',
        security: 'Security',
        ugc_strategist: 'Riset',
        ugc_script: 'Naskah',
        ugc_producer: 'Studio',
        ugc_reviewer: 'QC',
        ugc_qc: 'Upload',
    };

    const nameColorClass = {
        owner: 'text-amber-700 dark:text-amber-300',
        pm: 'text-blue-700 dark:text-sky-300',
        uiux: 'text-rose-700 dark:text-rose-300',
        backend: 'text-emerald-700 dark:text-emerald-300',
        mobile: 'text-sky-700 dark:text-cyan-300',
        qa: 'text-amber-700 dark:text-amber-300',
        security: 'text-indigo-700 dark:text-indigo-300',
        ugc_strategist: 'text-blue-700 dark:text-sky-300',
        ugc_script: 'text-rose-700 dark:text-rose-300',
        ugc_producer: 'text-violet-700 dark:text-violet-300',
        ugc_reviewer: 'text-amber-700 dark:text-amber-300',
        ugc_qc: 'text-emerald-700 dark:text-emerald-300',
    };

    const createLogItemElement = (log) => {
        if (log._isReadGroup && Array.isArray(log._items)) {
            const details = document.createElement('details');
            const firstItem = log._items[0] || {};
            const groupKey = `${firstItem.employee_slug || 'sys'}:${firstItem.id || firstItem.created_at || ''}:${log._items.length}`;
            details.setAttribute('data-read-group-key', groupKey);
            if (openReadGroupKeys.has(groupKey)) {
                details.open = true;
            }
            details.className = 'ka-chat-readgroup min-w-0 rounded-xl px-3 py-2 text-[11px] transition';
            const summary = document.createElement('summary');
            summary.className = 'flex cursor-pointer list-none items-center justify-between gap-2 font-semibold';
            const leftWrap = document.createElement('div');
            leftWrap.className = 'flex min-w-0 items-center gap-2';
            const miniDot = document.createElement('span');
            miniDot.className = 'h-2 w-2 shrink-0 rounded-full bg-blue-600 dark:bg-sky-400';
            const left = document.createElement('span');
            left.className = 'truncate';
            left.textContent = `${log.employee_name} udah ngecek ${log._items.length} file (klik untuk detail)`;
            leftWrap.appendChild(miniDot);
            leftWrap.appendChild(left);
            const time = document.createElement('span');
            time.className = 'shrink-0 font-mono text-[10px] font-medium text-slate-400';
            time.textContent = log.time;
            summary.appendChild(leftWrap);
            summary.appendChild(time);
            details.appendChild(summary);

            const ul = document.createElement('ul');
            ul.className = 'mt-2 space-y-1 border-t border-slate-200 pt-2 font-mono text-[10px] text-slate-600 dark:border-slate-800 dark:text-slate-300';
            log._items.forEach((subLog) => {
                const li = document.createElement('li');
                li.className = 'truncate';
                li.textContent = subLog.file_ref || subLog.message;
                ul.appendChild(li);
            });
            details.appendChild(ul);
            return details;
        }

        const isError = log.work_state === 'error' || log.status === 'error';
        const isActive = log.work_state === 'active';
        const isOwner = log.work_state === 'command' || log.employee_slug === 'owner';

        const card = document.createElement('div');
        card.className = isOwner
            ? 'ka-chat-card-owner flex min-w-0 gap-2.5 overflow-hidden rounded-xl px-3 py-2.5 transition'
            : (isError
                ? 'ka-chat-card-error flex min-w-0 gap-2.5 overflow-hidden rounded-xl px-3 py-2.5 transition'
                : (isActive
                    ? 'ka-chat-card-active flex min-w-0 gap-2.5 overflow-hidden rounded-xl px-3 py-2.5 transition'
                    : 'ka-chat-card flex min-w-0 gap-2.5 overflow-hidden rounded-xl px-3 py-2.5 transition'));

        const avatarWrap = document.createElement('div');
        avatarWrap.className = 'relative shrink-0 self-start pt-0.5';
        avatarWrap.appendChild(createRobloxPortraitSvg(log.employee_slug));

        const statusDot = document.createElement('span');
        statusDot.className = isActive
            ? 'absolute -right-0.5 -bottom-0.5 h-3 w-3 animate-pulse rounded-full border-2 border-white bg-amber-400 dark:border-slate-900'
            : (log.work_state === 'done'
                ? 'absolute -right-0.5 -bottom-0.5 h-3 w-3 rounded-full border-2 border-white bg-emerald-500 dark:border-slate-900'
                : (isError
                    ? 'absolute -right-0.5 -bottom-0.5 h-3 w-3 rounded-full border-2 border-white bg-rose-500 dark:border-slate-900'
                    : 'absolute -right-0.5 -bottom-0.5 h-3 w-3 rounded-full border-2 border-white bg-blue-500 dark:border-slate-900'));
        avatarWrap.appendChild(statusDot);
        card.appendChild(avatarWrap);

        const body = document.createElement('div');
        body.className = 'min-w-0 flex-1';

        const head = document.createElement('div');
        head.className = 'flex items-center justify-between gap-2';

        const who = document.createElement('div');
        who.className = 'flex min-w-0 items-center gap-1.5';

        const whoName = document.createElement('span');
        whoName.className = `truncate text-[12px] font-extrabold ${nameColorClass[log.employee_slug] || 'text-slate-900 dark:text-white'}`;
        whoName.textContent = log.employee_name;

        const role = document.createElement('span');
        role.className = 'ka-chat-role shrink-0 rounded px-1.5 py-0.5 text-[9.5px] font-bold uppercase tracking-wide';
        role.textContent = roleShortName[log.employee_slug] || log.role_title;

        who.appendChild(whoName);
        who.appendChild(role);

        const time = document.createElement('span');
        time.className = 'shrink-0 font-mono text-[10px] font-medium text-slate-400';
        time.textContent = log.time;

        head.appendChild(who);
        head.appendChild(time);
        body.appendChild(head);

        const msg = document.createElement('p');
        msg.className = 'ka-chat-msg mt-1 break-words [overflow-wrap:anywhere] text-[12px] leading-relaxed';
        msg.textContent = log.chat_message || log.message;
        body.appendChild(msg);

        const metaRow = document.createElement('div');
        metaRow.className = 'mt-1.5 flex min-w-0 flex-wrap items-center gap-1.5 text-[9.5px]';

        if (isOwner) {
            const b = document.createElement('span');
            b.className = 'rounded bg-amber-500/15 px-1.5 py-0.5 font-bold text-amber-800 dark:text-amber-300';
            b.textContent = 'Perintah Bos';
            metaRow.appendChild(b);
        } else if (isActive) {
            const b = document.createElement('span');
            b.className = 'rounded bg-blue-500/15 px-1.5 py-0.5 font-bold text-blue-700 dark:text-sky-300';
            b.textContent = 'Lagi Proses';
            metaRow.appendChild(b);
        } else if (log.work_state === 'done') {
            const b = document.createElement('span');
            b.className = 'rounded bg-emerald-500/15 px-1.5 py-0.5 font-bold text-emerald-700 dark:text-emerald-300';
            b.textContent = 'Selesai';
            metaRow.appendChild(b);
        } else if (isError) {
            const b = document.createElement('span');
            b.className = 'rounded bg-rose-500/15 px-1.5 py-0.5 font-bold text-rose-700 dark:text-rose-300';
            b.textContent = 'Perlu Cek';
            metaRow.appendChild(b);
        }

        if (log.file_ref) {
            const fileBadge = document.createElement('span');
            fileBadge.className = 'max-w-[200px] truncate rounded border border-blue-200 bg-blue-50 px-1.5 py-0.5 font-mono font-semibold text-blue-800 dark:border-slate-700 dark:bg-slate-900 dark:text-sky-300';
            fileBadge.textContent = log.file_ref;
            fileBadge.title = log.file_ref;
            metaRow.appendChild(fileBadge);
        }

        if (log.account) {
            const accBadge = document.createElement('span');
            accBadge.className = 'rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300';
            accBadge.textContent = log.account;
            metaRow.appendChild(accBadge);
        }

        if (metaRow.childNodes.length > 0) {
            body.appendChild(metaRow);
        }

        if (isActive) {
            const track = document.createElement('div');
            track.className = 'mt-2 h-1.5 w-full overflow-hidden rounded-full bg-blue-100 dark:bg-slate-900';
            const bar = document.createElement('div');
            if (log.progress && Number(log.progress) > 0) {
                bar.className = 'h-full rounded-full bg-gradient-to-r from-blue-600 to-sky-400 transition-all duration-300';
                bar.style.width = `${Math.min(100, Math.max(8, Number(log.progress)))}%`;
            } else {
                bar.className = 'h-full w-2/3 animate-pulse rounded-full bg-gradient-to-r from-blue-600 via-sky-400 to-blue-500';
            }
            track.appendChild(bar);
            body.appendChild(track);
        }

        card.appendChild(body);
        return card;
    };

    const isSmallScreen = window.innerWidth < 640;
    const primaryLimit = isSmallScreen ? 14 : 28;
    const headSlice = compacted.slice(0, primaryLimit);
    const olderSlice = compacted.slice(primaryLimit);

    headSlice.forEach((log) => {
        targetContainer.appendChild(createLogItemElement(log));
    });

    if (olderSlice.length > 0) {
        const moreDetails = document.createElement('details');
        moreDetails.className = 'ka-chat-readgroup rounded-xl p-2.5 text-[11px]';
        const summary = document.createElement('summary');
        summary.className = 'flex cursor-pointer list-none items-center justify-between font-bold';
        summary.textContent = `Tampilkan ${olderSlice.length} obrolan sebelumnya`;
        moreDetails.appendChild(summary);

        const olderWrap = document.createElement('div');
        olderWrap.className = 'mt-2 space-y-2 border-t border-slate-200 pt-2 dark:border-slate-800';
        olderSlice.forEach((log) => {
            olderWrap.appendChild(createLogItemElement(log));
        });
        moreDetails.appendChild(olderWrap);
        targetContainer.appendChild(moreDetails);
    }
}

function updateProgressUi(percent, subtitle) {
    if (progressBarEl) {
        progressBarEl.style.width = `${percent}%`;
    }
    if (fsProgressBarEl) {
        fsProgressBarEl.style.width = `${percent}%`;
    }
    if (progressBadgeEl) {
        progressBadgeEl.textContent = `${percent}%`;
    }
    if (fsProgressBadgeEl) {
        fsProgressBadgeEl.textContent = `${percent}%`;
    }
    if (subtitle && projectSubtitleEl) {
        projectSubtitleEl.textContent = subtitle;
    }
    if (subtitle && fsProjectSubtitleEl) {
        fsProjectSubtitleEl.textContent = subtitle;
    }
    const fsChipNameEl = document.querySelector('#kantor-fs-project-chip .truncate');
    if (fsChipNameEl && payload.active_project?.name) {
        fsChipNameEl.textContent = payload.active_project.name;
    }
}

function syncSelectedRoleBadges() {
    labelDomMap.forEach(({ entry, cardBox, roleInfoEl }) => {
        const isSel = selectedSlug !== null && entry.slug === selectedSlug;
        if (roleInfoEl) {
            roleInfoEl.style.display = isSel ? 'block' : 'none';
        }
        if (cardBox) {
            cardBox.classList.toggle('ring-2', isSel);
            cardBox.classList.toggle('ring-sky-400', isSel);
            cardBox.classList.toggle('scale-105', isSel);
        }
    });
}

function selectEmployee(slug, triggerWave = false) {
    const rig = getCharacterRig(slug);
    if (!rig) {
        return;
    }
    selectedSlug = slug;
    const anchorPos = rig.avatarGroup?.position ?? rig.group?.position ?? rig.focusTarget;
    if (anchorPos) {
        const focusOffset = isMobileViewport() ? new THREE.Vector3(6.8, 6.2, 8.2) : new THREE.Vector3(5.6, 5.1, 6.8);
        targetLookAt = anchorPos.clone().add(new THREE.Vector3(0, 1.1, 0));
        targetCameraPos = anchorPos.clone().add(focusOffset);
    }
    if (triggerWave) {
        const customMsg = rig.slug === 'boss' ? `Komando ${getOwnerName()} siap! 🚀` : null;
        triggerCharacterWave(rig, customMsg);
    }
    syncSelectedRoleBadges();
    syncSpeechBubblesNow();
}

if (toggleBubblesBtn) {
    toggleBubblesBtn.addEventListener('click', () => {
        showSpeechBubbles = !showSpeechBubbles;
        toggleBubblesBtn.setAttribute('aria-pressed', showSpeechBubbles ? 'true' : 'false');
        toggleBubblesBtn.className = showSpeechBubbles
            ? 'inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-[11px] font-bold text-sky-800 transition hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5'
            : 'inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5';
        syncSpeechBubblesNow();
    });
}

function setLogFilter(filterSlug) {
    activeLogFilter = filterSlug;
    document.querySelectorAll('[data-log-filter]').forEach((btn) => {
        const isMatch = btn.getAttribute('data-log-filter') === filterSlug;
        btn.className = isMatch
            ? 'ka-filter-pill-active shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-bold transition'
            : 'ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition';
    });
    renderLogStream();
}

document.querySelectorAll('[data-log-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const slug = btn.getAttribute('data-log-filter') || 'all';
        setLogFilter(slug);
    });
});

if (toggleNavModeBtn) {
    const navModeLabel = toggleNavModeBtn.querySelector('[data-nav-mode-label]');
    toggleNavModeBtn.addEventListener('click', () => {
        panMode = !panMode;
        if (panMode) {
            controls.mouseButtons.LEFT = THREE.MOUSE.PAN;
            controls.touches.ONE = THREE.TOUCH.PAN;
            if (navModeLabel) {
                navModeLabel.textContent = 'Geser';
            }
            toggleNavModeBtn.className = 'inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-blue-600 text-[11px] font-bold text-white transition hover:bg-blue-700 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5';
        } else {
            controls.mouseButtons.LEFT = THREE.MOUSE.ROTATE;
            controls.touches.ONE = THREE.TOUCH.ROTATE;
            if (navModeLabel) {
                navModeLabel.textContent = 'Putar';
            }
            toggleNavModeBtn.className = 'inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-blue-200 bg-white text-[11px] font-bold text-blue-700 transition hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-800 dark:text-sky-300 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5';
        }
    });
}

const panStep = 1.15;
document.querySelectorAll('[data-pan]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const dir = btn.getAttribute('data-pan');
        targetCameraPos = null;
        targetLookAt = null;
        const forward = new THREE.Vector3();
        camera.getWorldDirection(forward);
        forward.y = 0;
        forward.normalize();
        const right = new THREE.Vector3().crossVectors(forward, camera.up).normalize();
        const delta = new THREE.Vector3();

        if (dir === 'left') delta.addScaledVector(right, -panStep);
        if (dir === 'right') delta.addScaledVector(right, panStep);
        if (dir === 'up') delta.addScaledVector(forward, panStep);
        if (dir === 'down') delta.addScaledVector(forward, -panStep);

        camera.position.add(delta);
        controls.target.add(delta);
        controls.update();
    });
});

document.querySelectorAll('[data-zoom]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const dir = btn.getAttribute('data-zoom');
        targetCameraPos = null;
        targetLookAt = null;
        const offset = camera.position.clone().sub(controls.target);
        const scale = dir === 'in' ? 0.84 : 1.18;
        const nextLen = THREE.MathUtils.clamp(offset.length() * scale, controls.minDistance, controls.maxDistance);
        offset.setLength(nextLen);
        camera.position.copy(controls.target).add(offset);
        controls.update();
    });
});

if (resetCameraBtn) {
    resetCameraBtn.addEventListener('click', () => {
        selectedSlug = null;
        targetCameraPos = getDefaultCamPos();
        targetLookAt = defaultTarget.clone();
        syncSelectedRoleBadges();
    });
}

function applyServerPayload(data) {
    if (!data || !Array.isArray(data.employees)) {
        return;
    }
    if (typeof data.owner_name === 'string' && data.owner_name.trim() !== '') {
        payload.owner_name = data.owner_name.trim();
        syncCharacterDisplayName('boss', payload.owner_name);
    }
    data.employees.forEach((empData) => {
        const rig = employeeRigs.find((r) => r.slug === empData.slug);
        if (!rig) {
            return;
        }
        if (typeof empData.name === 'string' && empData.name.trim() !== '') {
            syncCharacterDisplayName(empData.slug, empData.name.trim());
        }
        rig.status = empData.status || 'idle';
        rig.statusLabel = empData.status_label || (STATUS_META[rig.status]?.label ?? 'Tidak Bekerja');
        rig.activity = empData.activity || 'Siap menerima perintah Bos Alwi';
        rig.activity = empData.activity || `Siap menerima perintah ${getOwnerName()}`;
        rig.currentFile = empData.current_file || null;
        applyEmployeeUiSync(rig);
    });

    if (Array.isArray(data.task_queue)) {
        currentTaskQueue = data.task_queue;
        const queueBtn = document.getElementById('btn-log-queue-tab');
        if (queueBtn) {
            const pendingCount = currentTaskQueue.filter((t) => t.status === 'running' || t.status === 'pending').length;
            queueBtn.textContent = `Antrean (${pendingCount})`;
        }
    }
    const workerDot = document.getElementById('header-worker-dot');
    if (workerDot && typeof data.worker_alive === 'boolean') {
        workerDot.className = `h-2 w-2 shrink-0 rounded-full ${data.worker_alive ? 'bg-emerald-300 animate-pulse' : 'bg-amber-300'}`;
    }
    if (Array.isArray(data.logs)) {
        currentLogs = data.logs;
        renderLogStream();
    }
    const sub = data.active_project
        ? `${data.active_project.name} • ${data.active_project.status_label}`
        : 'Menunggu perintah — klik + Perintah Proyek Baru untuk mulai';
    updateProgressUi(data.progress_percent ?? 0, sub);

    const completeForm = document.getElementById('pipeline-complete-form');
    const resumeForm = document.getElementById('pipeline-resume-form');
    const stopForm = document.getElementById('pipeline-stop-form');
    const mode = data.active_project?.action_mode || 'none';
    if (completeForm) {
        if (data.active_project?.complete_url) completeForm.action = data.active_project.complete_url;
        completeForm.classList.toggle('hidden', mode !== 'complete');
    }
    if (resumeForm) {
        if (data.active_project?.resume_url) resumeForm.action = data.active_project.resume_url;
        if (data.active_project?.name) resumeForm.dataset.projectName = data.active_project.name;
        resumeForm.classList.toggle('hidden', mode !== 'resume');
    }
    if (stopForm) {
        if (data.active_project?.stop_url) stopForm.action = data.active_project.stop_url;
        if (data.active_project?.name) stopForm.dataset.projectName = data.active_project.name;
        stopForm.classList.toggle('hidden', mode !== 'stop');
    }

    if (Array.isArray(data.projects_summary)) {
        const activeId = data.active_project?.id ?? null;
        data.projects_summary.forEach((item) => {
            const card = document.querySelector(`[data-project-card-id="${item.id}"]`);
            if (!card) return;
            const group = item.status === 'completed' || item.status === 'ready_for_review'
                ? 'done'
                : item.status === 'failed'
                  ? 'failed'
                  : 'active';
            card.dataset.projectStatusGroup = group;
            if (typeof item.name === 'string' && item.name.trim() !== '') {
                card.dataset.projectName = item.name.trim().toLowerCase();
                const titleEl = card.querySelector('h3');
                if (titleEl) titleEl.textContent = item.name.trim();
            }
            const badgeEl = card.querySelector('[data-project-status-badge]');
            if (badgeEl && item.status_label) {
                badgeEl.textContent = item.status_label;
                const isCurr = activeId !== null && Number(activeId) === Number(item.id);
                badgeEl.className = `shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-extrabold transition ${
                    isCurr ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-800 hover:bg-blue-200'
                }`;
            }
            const pct = Math.max(0, Math.min(100, Number(item.progress ?? 0)));
            const pctLabel = card.querySelector('[data-project-progress-label]');
            const pctBar = card.querySelector('[data-project-progress-bar]');
            if (pctLabel) pctLabel.textContent = `${pct}%`;
            if (pctBar) pctBar.style.width = `${pct}%`;
            if (group === 'done') {
                const cardStopForm = card.querySelector('form[data-confirm-action="stop"]');
                if (cardStopForm) cardStopForm.classList.add('hidden');
            }
        });
    }
}

const RUNNING_PROJECT_STATUSES = new Set(['planning', 'designing', 'building', 'auditing', 'needs_revision']);
let watchedProjectId = payload.active_project?.id ?? null;
let wasWatchedRunning = RUNNING_PROJECT_STATUSES.has(payload.active_project?.status);
let waitingForNextProject =
    (!wasWatchedRunning && !payload.running_project) ||
    payload.active_project?.status === 'queued' ||
    payload.active_project?.status === 'ready_for_review' ||
    payload.active_project?.status === 'completed';

let livePollInFlight = false;
async function pollLiveStateOnce() {
    if (!payload.live_state_url || livePollInFlight) {
        return;
    }
    livePollInFlight = true;
    try {
        const res = await fetch(payload.live_state_url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (res.ok) {
            let fresh = await res.json();
            const currStatus = fresh.active_project?.status || '';
            const isCurrRunning = RUNNING_PROJECT_STATUSES.has(currStatus);

            // If backend already auto-switched active_project from a finished one to the next active/queued project, sync URL
            if (fresh.active_project?.id && watchedProjectId && fresh.active_project.id !== watchedProjectId) {
                if (fresh.running_project?.dashboard_url && fresh.running_project.id === fresh.active_project.id) {
                    window.history.replaceState(null, '', fresh.running_project.dashboard_url);
                }
            }

            if (
                (wasWatchedRunning && !isCurrRunning) ||
                currStatus === 'queued' ||
                currStatus === 'ready_for_review' ||
                currStatus === 'completed'
            ) {
                waitingForNextProject = true;
            } else if (isCurrRunning) {
                waitingForNextProject = false;
            }

            // Keep logs on the actively running project if viewing a queued/completed one, or auto-advance when finished
            if (
                waitingForNextProject &&
                !isCurrRunning &&
                fresh.running_project &&
                fresh.running_project.id !== fresh.active_project?.id &&
                fresh.running_project.live_state_url
            ) {
                const nextRes = await fetch(fresh.running_project.live_state_url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (nextRes.ok) {
                    const nextFresh = await nextRes.json();
                    if (fresh.running_project.dashboard_url) {
                        window.history.replaceState(null, '', fresh.running_project.dashboard_url);
                    }
                    fresh = nextFresh;
                    waitingForNextProject = !RUNNING_PROJECT_STATUSES.has(fresh.active_project?.status);
                }
            }

            payload = fresh;
            watchedProjectId = fresh.active_project?.id ?? watchedProjectId;
            wasWatchedRunning = RUNNING_PROJECT_STATUSES.has(fresh.active_project?.status);
            applyServerPayload(fresh);
        }
    } catch {
        // Silent retry
    } finally {
        livePollInFlight = false;
    }
}

if (payload.live_state_url) {
    window.setInterval(() => {
        if (!document.hidden) {
            pollLiveStateOnce();
        }
    }, 2500);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            pollLiveStateOnce();
        }
    });
}

document.querySelectorAll('[data-focus-employee]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const slug = btn.getAttribute('data-focus-employee');
        if (slug) {
            selectEmployee(slug, true);
            wrapper.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });
});

window.addEventListener('kantor:team-renamed', (ev) => {
    const detail = ev?.detail || {};
    if (!detail.slug || !detail.name) return;
    if (detail.slug === 'boss') {
        payload.owner_name = String(detail.name).trim();
    }
    syncCharacterDisplayName(detail.slug, detail.name);
});

const raycaster = new THREE.Raycaster();
const pointer = new THREE.Vector2();
let pointerDownPos = { x: 0, y: 0 };
const activeTouchPoints = new Set();
let gestureHadMultiTouch = false;

const findBadgeSlugAtClientPoint = (clientX, clientY) => {
    for (let i = labelDomMap.length - 1; i >= 0; i -= 1) {
        const { entry, el, cardBox } = labelDomMap[i];
        if (!el || el.style.display === 'none' || !cardBox) continue;
        const r = cardBox.getBoundingClientRect();
        if (r.width > 0 && r.height > 0 && clientX >= r.left - 4 && clientX <= r.right + 4 && clientY >= r.top - 4 && clientY <= r.bottom + 4) {
            return entry.slug;
        }
    }
    return null;
};

canvas.addEventListener('pointerdown', (e) => {
    activeTouchPoints.add(e.pointerId);
    if (activeTouchPoints.size > 1) {
        gestureHadMultiTouch = true;
    } else {
        pointerDownPos = { x: e.clientX, y: e.clientY };
    }
    targetCameraPos = null;
    targetLookAt = null;
});

const clearActivePointer = (e) => {
    activeTouchPoints.delete(e.pointerId);
    if (activeTouchPoints.size === 0) {
        setTimeout(() => {
            if (activeTouchPoints.size === 0) {
                gestureHadMultiTouch = false;
            }
        }, 40);
    }
};
canvas.addEventListener('pointercancel', clearActivePointer);

canvas.addEventListener('pointermove', (e) => {
    if (e.pointerType === 'mouse' && activeTouchPoints.size === 0) {
        const overBadge = findBadgeSlugAtClientPoint(e.clientX, e.clientY);
        canvas.style.cursor = overBadge ? 'pointer' : '';
    }
});

canvas.addEventListener('pointerup', (e) => {
    const wasMulti = gestureHadMultiTouch || activeTouchPoints.size > 1;
    clearActivePointer(e);
    if (wasMulti) {
        return;
    }
    const dx = e.clientX - pointerDownPos.x;
    const dy = e.clientY - pointerDownPos.y;
    if (Math.hypot(dx, dy) > 10) {
        return;
    }

    const badgeHitSlug = findBadgeSlugAtClientPoint(e.clientX, e.clientY);
    if (badgeHitSlug) {
        selectEmployee(badgeHitSlug, true);
        return;
    }
    const rect = canvas.getBoundingClientRect();
    pointer.x = ((e.clientX - rect.left) / rect.width) * 2 - 1;
    pointer.y = -((e.clientY - rect.top) / rect.height) * 2 + 1;
    raycaster.setFromCamera(pointer, camera);

    const pickTargets = [
        ...allCharacterRigs.map((r) => r.avatarGroup),
        ...employeeRigs.map((r) => r.group),
        bossRig.group,
    ];
    const hits = raycaster.intersectObjects(pickTargets, true);
    let hitSlug = null;
    for (let i = 0; i < hits.length && !hitSlug; i += 1) {
        let cur = hits[i].object;
        while (cur && !cur.userData?.employeeSlug) {
            cur = cur.parent;
        }
        hitSlug = cur?.userData?.employeeSlug || null;
    }
    if (hitSlug) {
        selectEmployee(hitSlug, true);
    } else if (selectedSlug !== null) {
        selectedSlug = null;
        syncSelectedRoleBadges();
    }
});

function resizeRenderer() {
    const width = wrapper.clientWidth;
    const height = wrapper.clientHeight;
    if (width === 0 || height === 0) {
        return;
    }
    camera.fov = getResponsiveFov();
    camera.aspect = width / height;
    camera.updateProjectionMatrix();
    renderer.setSize(width, height, false);
}

resizeRenderer();
window.addEventListener('resize', resizeRenderer);
if (typeof ResizeObserver !== 'undefined') {
    new ResizeObserver(() => resizeRenderer()).observe(wrapper);
}

renderLogStream();

const clock = new THREE.Clock();
const projVec = new THREE.Vector3();
let elapsed = 0;
let screenTick = 0;
let lastScreenRedraw = 0;

function normalizeAngleDiff(targetAngle, currentAngle) {
    let diff = targetAngle - currentAngle;
    while (diff > Math.PI) diff -= Math.PI * 2;
    while (diff < -Math.PI) diff += Math.PI * 2;
    return diff;
}

const DONE_BUBBLES = [
    'Semua beres hari ini ✨',
    'Fitur & kode siap diuji!',
    'Aman, siap revisi kapan saja 👌',
    'Menunggu project berikutnya 🚀',
    'Hasil sudah dicek rapi ✅',
    'Siap gas fitur baru, Bos!',
];
const IDLE_BUBBLES = [
    'Ngopi dulu sambil standby ☕',
    'Siap terima perintah Bos Alwi!',
    'Kapan proyek baru turun nih? 😄',
    'Pantau board & peregangan...',
    'Menunggu arahan proyek baru 💡',
    'Standby penuh di meja kerja!',
];

function resolveSpeechBubble(rig, isOfficeOff, timeSec, idx = 0) {
    if (!rig) return { text: '', active: false };
    if (rig.customBubble && Date.now() < rig.customBubbleUntil) {
        return { text: rig.customBubble, active: false };
    }
    if (rig.slug === 'boss') {
        if (!isOfficeOff) {
            return { text: 'Pantau komando tim live 🚀', active: true };
        }
        const bIdx = Math.floor(timeSec / 7) % 2;
        return {
            text: bIdx === 0 ? 'Kantor standby — beri arahan!' : 'Semua selesai dengan rapi 👌',
            active: false,
        };
    }

    const isActive = rig.status === 'working' || rig.status === 'reviewing' || rig.status === 'auditing';
    if (isActive) {
        if (rig.currentFile) {
            const base = rig.currentFile.split('/').pop() || rig.currentFile;
            return { text: `Kerjakan ${base}`, active: true };
        }
        const cleanAct = String(rig.activity || 'Sedang memproses...').replace(/^Sedang\s+/i, '');
        return { text: cleanAct.length > 30 ? `${cleanAct.slice(0, 29)}…` : cleanAct, active: true };
    }
    if (rig.status === 'waiting') {
        return { text: 'Antre giliran pipeline...', active: false };
    }
    if (rig.status === 'failed') {
        return { text: 'Perlu dicek & diperbaiki!', active: false };
    }
    const offsetIdx = Math.floor(timeSec / 7) + idx;
    if (rig.status === 'done') {
        return { text: DONE_BUBBLES[offsetIdx % DONE_BUBBLES.length], active: false };
    }
    return { text: IDLE_BUBBLES[offsetIdx % IDLE_BUBBLES.length], active: false };
}

function updateCharacterMotion(rig, shouldWalk, delta, timeSec, idx, isActive) {
    const phase = timeSec + idx * 0.9;
    const pos = rig.avatarGroup.position;
    const speed = 1.25;
    rig.emoteTimer = Math.max(0, (rig.emoteTimer || 0) - delta);
    const isWaving = rig.emoteTimer > 0;

    let targetPos = null;
    let moving = false;

    if (shouldWalk && !isWaving) {
        if (rig.walkPauseTimer > 0) {
            rig.walkPauseTimer = Math.max(0, rig.walkPauseTimer - delta);
            rig.head.rotation.y = Math.sin(phase * 1.4) * 0.35;
        } else {
            const wp = rig.walkWaypoints[rig.walkIndex % rig.walkWaypoints.length];
            targetPos = new THREE.Vector3(wp[0], 0, wp[1]);

            // Gentle separation from nearby strolling characters
            allCharacterRigs.forEach((other) => {
                if (other === rig) return;
                const dx = pos.x - other.avatarGroup.position.x;
                const dz = pos.z - other.avatarGroup.position.z;
                const d = Math.hypot(dx, dz);
                if (d > 0.001 && d < 1.85) {
                    pos.x += (dx / d) * delta * 1.1;
                    pos.z += (dz / d) * delta * 1.1;
                }
            });

            const dist = pos.distanceTo(targetPos);
            if (dist <= 0.12) {
                rig.walkIndex = (rig.walkIndex + 1) % rig.walkWaypoints.length;
                rig.walkPauseTimer = 1.6 + ((idx * 0.45) % 1.4);
            } else {
                moving = true;
                const step = Math.min(dist, speed * delta);
                const dirX = (targetPos.x - pos.x) / dist;
                const dirZ = (targetPos.z - pos.z) / dist;
                pos.x += dirX * step;
                pos.z += dirZ * step;
                const desiredYaw = Math.atan2(dirX, dirZ);
                rig.avatarGroup.rotation.y += normalizeAngleDiff(desiredYaw, rig.avatarGroup.rotation.y) * Math.min(1, delta * 8);
            }
        }
        rig.isWalking = true;
    } else if (!shouldWalk) {
        const distToSeat = pos.distanceTo(rig.seatWorldPos);
        if (distToSeat > 0.08) {
            moving = true;
            rig.isWalking = true;
            const step = Math.min(distToSeat, speed * 1.35 * delta);
            const dirX = (rig.seatWorldPos.x - pos.x) / distToSeat;
            const dirZ = (rig.seatWorldPos.z - pos.z) / distToSeat;
            pos.x += dirX * step;
            pos.z += dirZ * step;
            const desiredYaw = Math.atan2(dirX, dirZ);
            rig.avatarGroup.rotation.y += normalizeAngleDiff(desiredYaw, rig.avatarGroup.rotation.y) * Math.min(1, delta * 9);
        } else {
            pos.copy(rig.seatWorldPos);
            rig.avatarGroup.rotation.y += normalizeAngleDiff(rig.seatRotY, rig.avatarGroup.rotation.y) * Math.min(1, delta * 10);
            rig.isWalking = false;
        }
    }

    if (rig.isWalking) {
        rig.lSleeve.rotation.x = 0;
        rig.rSleeve.rotation.x = 0;
        rig.lHand.position.set(0, -0.32, 0.02);
        rig.rHand.position.set(0, -0.32, 0.02);

        if (isWaving) {
            const toCam = Math.atan2(camera.position.x - pos.x, camera.position.z - pos.z);
            rig.avatarGroup.rotation.y += normalizeAngleDiff(toCam, rig.avatarGroup.rotation.y) * Math.min(1, delta * 10);
            rig.leftLeg.rotation.x *= 0.8;
            rig.rightLeg.rotation.x *= 0.8;
            rig.leftArm.rotation.x = -0.15;
            rig.rightArm.rotation.x = -2.45;
            rig.rightArm.rotation.z = 0.45 + Math.sin(timeSec * 12) * 0.35;
            rig.bodyGroup.position.y = Math.abs(Math.sin(timeSec * 7)) * 0.06;
            rig.head.rotation.y = Math.sin(timeSec * 4) * 0.14;
        } else if (moving) {
            rig.walkPhase += delta * 6.5;
            const swing = Math.sin(rig.walkPhase) * 0.52;
            rig.leftLeg.rotation.x = swing;
            rig.rightLeg.rotation.x = -swing;
            rig.leftArm.rotation.x = -swing * 0.7;
            rig.rightArm.rotation.x = swing * 0.7;
            rig.rightArm.rotation.z = 0;
            rig.bodyGroup.position.y = Math.abs(Math.sin(rig.walkPhase)) * 0.035;
            rig.head.rotation.y = Math.sin(phase * 0.9) * 0.14;
        } else {
            rig.leftLeg.rotation.x *= 0.82;
            rig.rightLeg.rotation.x *= 0.82;
            rig.leftArm.rotation.x = Math.sin(phase * 1.5) * 0.05;
            rig.rightArm.rotation.x = -Math.sin(phase * 1.5) * 0.05;
            rig.rightArm.rotation.z = 0;
            rig.bodyGroup.position.y = 0;
        }
        rig.labelEntry.worldPos.set(pos.x, 2.22, pos.z);
    } else {
        rig.leftLeg.rotation.x = -Math.PI / 2;
        rig.rightLeg.rotation.x = -Math.PI / 2;
        rig.bodyGroup.position.y = -0.14;
        rig.lSleeve.rotation.x = -Math.PI / 3;
        rig.rSleeve.rotation.x = -Math.PI / 3;
        rig.lHand.position.set(0, -0.22, 0.28);
        rig.rHand.position.set(0, -0.22, 0.28);

        if (isWaving) {
            rig.rightArm.rotation.x = -2.3;
            rig.rightArm.rotation.z = 0.42 + Math.sin(timeSec * 12) * 0.34;
            rig.leftArm.rotation.x = 0.08;
            rig.head.rotation.y = Math.sin(timeSec * 5) * 0.18;
            rig.bodyGroup.position.y = -0.14 + Math.abs(Math.sin(timeSec * 7)) * 0.05;
        } else if (isActive) {
            rig.leftArm.rotation.x = Math.sin(phase * 14) * 0.22;
            rig.rightArm.rotation.x = Math.cos(phase * 14) * 0.22;
            rig.rightArm.rotation.z = 0;
            rig.head.rotation.y = Math.sin(phase * 2.1) * 0.12;
        } else {
            rig.leftArm.rotation.x = Math.sin(phase * 1.3) * 0.04;
            rig.rightArm.rotation.x = -Math.sin(phase * 1.3) * 0.04;
            rig.rightArm.rotation.z = 0;
            rig.head.rotation.y = Math.sin(phase * 0.7) * 0.16;
        }
        rig.labelEntry.worldPos.set(pos.x, rig.slug === 'boss' ? 2.15 : 2.08, pos.z);
    }
}

let latestIsOfficeOff = true;

function syncSpeechBubblesNow() {
    const isNarrowPhone = wrapper.clientWidth < 520 && !isOfficeFullscreenActive();
    labelDomMap.forEach(({ entry, bubbleEl, bubbleTextEl, bubbleDotsEl }, idx) => {
        const rig = getCharacterRig(entry.slug);
        const speech = resolveSpeechBubble(rig, latestIsOfficeOff, elapsed, idx);
        const hasCustomGreeting = Boolean(rig && rig.customBubble && Date.now() < rig.customBubbleUntil);
        const visibleForViewport =
            (showSpeechBubbles || hasCustomGreeting)
            && (!isNarrowPhone || speech.active || hasCustomGreeting || (rig && (rig.emoteTimer > 0 || rig.slug === selectedSlug)));
        if (bubbleEl) {
            bubbleEl.style.display = visibleForViewport ? 'inline-flex' : 'none';
        }
        if (bubbleTextEl && bubbleTextEl.textContent !== speech.text) {
            bubbleTextEl.textContent = speech.text;
        }
        if (bubbleDotsEl) {
            bubbleDotsEl.classList.toggle('hidden', !speech.active);
        }
    });
}

let isStageVisible = true;
let lastRenderTimestamp = 0;
let userInteractUntil = 0;
if (typeof IntersectionObserver !== 'undefined') {
    const stageObs = new IntersectionObserver((entries) => {
        isStageVisible = entries.some((e) => e.isIntersecting);
    }, { threshold: 0.02 });
    stageObs.observe(wrapper);
}
['pointerdown', 'wheel', 'touchstart'].forEach((evName) => {
    wrapper.addEventListener(evName, () => {
        userInteractUntil = performance.now() + 1800;
    }, { passive: true });
});

function animate(nowTs = 0) {
    requestAnimationFrame(animate);
    if (document.hidden || !isStageVisible) {
        clock.getDelta();
        return;
    }
    const isInteracting = nowTs < userInteractUntil || Boolean(targetCameraPos && targetLookAt);
    if (latestIsOfficeOff && !isInteracting && nowTs - lastRenderTimestamp < 48) {
        return;
    }
    lastRenderTimestamp = nowTs;
    const delta = Math.min(0.05, clock.getDelta());
    elapsed += delta;

    if (targetCameraPos && targetLookAt) {
        camera.position.lerp(targetCameraPos, 0.08);
        controls.target.lerp(targetLookAt, 0.08);
        if (camera.position.distanceTo(targetCameraPos) < 0.05) {
            targetCameraPos = null;
            targetLookAt = null;
        }
    }

    const projStatus = payload.active_project?.status || '';
    const hasActiveRunner = employeeRigs.some(
        (r) => r.status === 'working' || r.status === 'reviewing' || r.status === 'auditing'
    );
    const isProjectHaltedOrDone =
        !payload.active_project ||
        projStatus === 'failed' ||
        projStatus === 'ready_for_review' ||
        projStatus === 'completed';
    const isOfficeOff =
        (!hasActiveRunner && isProjectHaltedOrDone) ||
        !employeeRigs.some((r) => r.status === 'working' || r.status === 'reviewing' || r.status === 'auditing' || r.status === 'waiting');
    latestIsOfficeOff = isOfficeOff;

    const shouldRedrawScreens = elapsed - lastScreenRedraw > 0.14;
    if (shouldRedrawScreens) {
        lastScreenRedraw = elapsed;
        screenTick += 1;
        drawRoleMonitorScreen(bossScreenAsset.ctx, 'boss', isOfficeOff ? 'done' : 'working', 'Kantorku Ai Live', screenTick);
        bossScreenAsset.texture.needsUpdate = true;
    }

    if (bossRig.statusPillEl) {
        const wantText = isOfficeOff ? 'Santai / Off' : 'Komando Aktif';
        if (bossRig.statusPillEl.textContent !== wantText) {
            bossRig.statusPillEl.textContent = wantText;
            bossRig.statusPillEl.className = isOfficeOff
                ? 'shrink-0 rounded-full border border-slate-300 bg-slate-100 px-1.5 py-[1px] text-[7.5px] font-bold leading-tight text-slate-600'
                : 'shrink-0 rounded-full border border-blue-300 bg-blue-600 px-1.5 py-[1px] text-[7.5px] font-bold leading-tight text-white';
        }
    }
    const bossCardBadge = document.querySelector('[data-boss-status-badge]');
    if (bossCardBadge) {
        const wantText = isOfficeOff ? 'Santai / Off' : 'Komando Aktif';
        if (bossCardBadge.textContent.trim() !== wantText) {
            bossCardBadge.className = isOfficeOff
                ? 'inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600'
                : 'inline-flex shrink-0 items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-700';
            bossCardBadge.textContent = '';
            const bDot = document.createElement('span');
            bDot.className = isOfficeOff ? 'h-1.5 w-1.5 rounded-full bg-amber-500' : 'h-1.5 w-1.5 rounded-full bg-blue-600 animate-ping';
            bossCardBadge.appendChild(bDot);
            bossCardBadge.append(wantText);
        }
    }

    updateCharacterMotion(bossRig, isOfficeOff, delta, elapsed, 6, !isOfficeOff);

    employeeRigs.forEach((rig, idx) => {
        const phase = elapsed + idx * 0.9;
        const isActive = rig.status === 'working' || rig.status === 'reviewing' || rig.status === 'auditing';
        const shouldWalk = rig.status === 'idle' || isOfficeOff;

        updateCharacterMotion(rig, shouldWalk, delta, elapsed, idx, isActive);
        rig.beaconMat.emissiveIntensity =
            rig.slug === selectedSlug
                ? 1.85 + Math.sin(phase * 10) * 0.4
                : isActive
                    ? 0.85 + Math.sin(phase * 8) * 0.35
                    : 0.25;

        if (shouldRedrawScreens) {
            drawRoleMonitorScreen(rig.screenAsset.ctx, rig.slug, rig.status, rig.currentFile, screenTick + idx * 3);
            rig.screenAsset.texture.needsUpdate = true;
        }
    });

    if (shouldRedrawScreens) {
        syncSpeechBubblesNow();
    }

    // Animate outdoor street cars cruising smoothly along the 4-way loop
    cityCars.forEach((c) => {
        const pts = c.loop.points;
        const totalSegs = pts.length;
        c.progress = (c.progress + (delta * c.loop.speed) / (totalSegs * 26)) % 1;
        const scaled = c.progress * totalSegs;
        const segIdx = Math.floor(scaled) % totalSegs;
        const t = scaled - Math.floor(scaled);
        const p0 = pts[segIdx];
        const p1 = pts[(segIdx + 1) % totalSegs];
        c.mesh.position.x = p0[0] + (p1[0] - p0[0]) * t;
        c.mesh.position.z = p0[1] + (p1[1] - p0[1]) * t;
        c.mesh.rotation.y = Math.atan2(p1[0] - p0[0], p1[1] - p0[1]);
    });

    // Gently drift distant background clouds strictly across the back sky
    skyClouds.forEach((cl) => {
        cl.mesh.position.x += delta * cl.speed;
        if (cl.mesh.position.x > 64) {
            cl.mesh.position.x = -64;
        }
    });

    controls.update();
    renderer.render(scene, camera);

    const width = wrapper.clientWidth;
    const height = wrapper.clientHeight;
    const projectedLabels = [];

    // Pass 1: Project 3D anchors & toggle visibility
    labelDomMap.forEach((domItem, idx) => {
        const { entry, el, tetherLine, tetherDot } = domItem;
        projVec.copy(entry.worldPos).project(camera);
        if (projVec.z > 1) {
            el.style.display = 'none';
            tetherLine.style.display = 'none';
            tetherDot.style.display = 'none';
            delete entry._lastBadgeX;
            delete entry._lastBadgeY;
            return;
        }
        const x = (projVec.x * 0.5 + 0.5) * width;
        const y = (-projVec.y * 0.5 + 0.5) * height;
        if (x < -40 || x > width + 40 || y < -20 || y > height + 40) {
            el.style.display = 'none';
            tetherLine.style.display = 'none';
            tetherDot.style.display = 'none';
            delete entry._lastBadgeX;
            delete entry._lastBadgeY;
            return;
        }
        el.style.display = 'flex';
        projectedLabels.push({ domItem, rawX: x, rawY: y, order: idx });
    });

    // Pass 2: Batch-read exact badge sizes before positioning
    projectedLabels.forEach((item) => {
        item.w = item.domItem.el.offsetWidth || 156;
        item.h = item.domItem.el.offsetHeight || 42;
    });

    // Pass 3: 2D non-overlapping badge solver (fans sideways + vertically, respects D-pad & container edges)
    const placedBoxes = [];
    const isPadOnLeft = controlsPadEl && (controlsPadEl.classList.contains('left-3') || controlsPadEl.classList.contains('left-2'));
    if (width > 240 && height > 200) {
        const padReserveW = width < 640 ? 96 : 128;
        const padReserveH = width < 640 ? 118 : 154;
        placedBoxes.push(isPadOnLeft
            ? { left: 0, top: height - padReserveH, right: padReserveW, bottom: height }
            : { left: width - padReserveW, top: height - padReserveH, right: width, bottom: height });
    }
    if (fsActionsEl && fsActionsEl.offsetHeight > 0) {
        placedBoxes.push({
            left: 6,
            top: 6,
            right: fsActionsEl.offsetWidth + 20,
            bottom: fsActionsEl.offsetHeight + 18,
        });
    }

    const GAP_X = 8;
    const GAP_Y = 6;
    const calcOverlapArea = (cx, cy, w, h) => {
        const left = cx - w / 2 - GAP_X / 2;
        const right = cx + w / 2 + GAP_X / 2;
        const top = cy - h - GAP_Y / 2;
        const bottom = cy + GAP_Y / 2;
        let area = 0;
        for (let i = 0; i < placedBoxes.length; i += 1) {
            const b = placedBoxes[i];
            const ox = Math.min(right, b.right) - Math.max(left, b.left);
            if (ox <= 0) continue;
            const oy = Math.min(bottom, b.bottom) - Math.max(top, b.top);
            if (oy > 0) {
                area += ox * oy;
            }
        }
        return area;
    };

    // Quantize vertical bands so walking avatars at similar screen Y never flip sort order per frame
    projectedLabels.sort((a, b) => (Math.round(b.rawY / 28) - Math.round(a.rawY / 28)) || a.order - b.order);

    projectedLabels.forEach((item) => {
        const { domItem, rawX, rawY, w, h } = item;
        const { entry, el, tetherLine, tetherDot } = domItem;
        const minX = w / 2 + 8;
        const maxX = Math.max(minX, width - w / 2 - 8);
        const minY = h + 8;
        const maxY = Math.max(minY, height - 8);
        const clampPt = (cx, cy) => ({
            x: Math.max(minX, Math.min(maxX, cx)),
            y: Math.max(minY, Math.min(maxY, cy)),
        });

        const anchor = clampPt(rawX, rawY);
        let chosen = anchor;

        if (calcOverlapArea(anchor.x, anchor.y, w, h) > 0) {
            const candidates = [anchor];
            for (let i = 0; i < placedBoxes.length; i += 1) {
                const b = placedBoxes[i];
                candidates.push(clampPt(anchor.x, b.top - GAP_Y));
                candidates.push(clampPt(b.left - w / 2 - GAP_X, anchor.y));
                candidates.push(clampPt(b.right + w / 2 + GAP_X, anchor.y));
                candidates.push(clampPt(b.left - w / 2 - GAP_X, b.bottom));
                candidates.push(clampPt(b.right + w / 2 + GAP_X, b.bottom));
                candidates.push(clampPt(anchor.x, b.bottom + h + GAP_Y));
            }

            const hMults = [0, -0.65, 0.65, -1.25, 1.25, -1.9, 1.9];
            const vMults = [0, -1, 1, -2, 2, -3];
            vMults.forEach((vm) => {
                hMults.forEach((hm) => {
                    if (vm === 0 && hm === 0) return;
                    candidates.push(clampPt(anchor.x + hm * w, anchor.y + vm * (h + GAP_Y)));
                });
            });

            let bestFree = null;
            let bestFreeScore = Infinity;
            let bestFallback = anchor;
            let bestFallbackScore = Infinity;

            for (let i = 0; i < candidates.length; i += 1) {
                const c = candidates[i];
                const overlap = calcOverlapArea(c.x, c.y, w, h);
                const dx = c.x - anchor.x;
                const dy = c.y - anchor.y;
                const belowHeadPenalty = dy > 10 ? 900 : 0;
                const hystPenalty =
                    entry._lastBadgeX !== undefined
                        ? 0.45 * ((c.x - entry._lastBadgeX) ** 2 + (c.y - entry._lastBadgeY) ** 2)
                        : 0;
                const distScore = dx * dx + (dy * 1.1) ** 2 + belowHeadPenalty + hystPenalty;

                if (overlap === 0) {
                    if (distScore < bestFreeScore) {
                        bestFreeScore = distScore;
                        bestFree = c;
                    }
                } else {
                    const fallbackScore = overlap * 25 + distScore;
                    if (fallbackScore < bestFallbackScore) {
                        bestFallbackScore = fallbackScore;
                        bestFallback = c;
                    }
                }
            }
            chosen = bestFree || bestFallback;
        }

        if (entry._smoothBadgeX !== undefined && Math.hypot(chosen.x - entry._smoothBadgeX, chosen.y - entry._smoothBadgeY) < 120) {
            entry._smoothBadgeX += (chosen.x - entry._smoothBadgeX) * 0.32;
            entry._smoothBadgeY += (chosen.y - entry._smoothBadgeY) * 0.32;
        } else {
            entry._smoothBadgeX = chosen.x;
            entry._smoothBadgeY = chosen.y;
        }
        entry._lastBadgeX = chosen.x;
        entry._lastBadgeY = chosen.y;

        const drawX = Math.round(entry._smoothBadgeX);
        const drawY = Math.round(entry._smoothBadgeY);
        placedBoxes.push({
            left: drawX - w / 2,
            top: drawY - h,
            right: drawX + w / 2,
            bottom: drawY,
        });

        el.style.left = `${drawX}px`;
        el.style.top = `${drawY}px`;

        const anchorClampedX = Math.max(4, Math.min(width - 4, rawX));
        const anchorClampedY = Math.max(4, Math.min(height - 4, rawY));
        if (Math.hypot(drawX - anchorClampedX, drawY - anchorClampedY) > 26) {
            tetherLine.setAttribute('x1', anchorClampedX.toFixed(1));
            tetherLine.setAttribute('y1', anchorClampedY.toFixed(1));
            tetherLine.setAttribute('x2', drawX.toFixed(1));
            tetherLine.setAttribute('y2', (drawY - h / 2).toFixed(1));
            tetherLine.style.display = 'block';
            tetherDot.setAttribute('cx', anchorClampedX.toFixed(1));
            tetherDot.setAttribute('cy', anchorClampedY.toFixed(1));
            tetherDot.style.display = 'block';
        } else {
            tetherLine.style.display = 'none';
            tetherDot.style.display = 'none';
        }
    });
}

animate();
    }
