@php
    $brandName = $brandSettings['brand_name'] ?? 'Kantorku AI';
    $brandSubtitle = trim((string) ($brandSettings['brand_subtitle'] ?? '')) ?: 'Kantor Virtual AI Lokal & VPS';
    $isLoggedAdmin = auth()->check() && (bool) (auth()->user()?->is_admin ?? false);
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <link rel="icon" type="image/svg+xml" href="/images/kantorku-ai-logo.svg">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <title>{{ $brandName }} — Kantor Virtual AI Lokal &amp; VPS (Tanpa API Key / Pakai API Key)</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
    html {
        scroll-behavior: smooth;
        color-scheme: light;
    }
    @media (prefers-reduced-motion: reduce) {
        html {
            scroll-behavior: auto;
        }
    }

    .landing-tab[aria-selected="true"] {
        background-color: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08), 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .landing-faq summary {
        list-style: none;
    }
    .landing-faq summary::-webkit-details-marker {
        display: none;
    }
    .landing-faq summary::after {
        content: "";
        inline-size: 1.125rem;
        block-size: 1.125rem;
        flex-shrink: 0;
        background-color: #64748b;
        mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='black' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='m19.5 8.25-7.5 7.5-7.5-7.5'/%3E%3C/svg%3E") no-repeat center / contain;
        rotate: 0deg;
    }
    .landing-faq details[open] > summary::after {
        rotate: 180deg;
        background-color: #0f172a;
    }
    @media (prefers-reduced-motion: no-preference) {
        .landing-faq summary::after {
            transition: rotate 0.2s ease-out;
        }
        .landing-faq details::details-content {
            interpolate-size: allow-keywords;
            overflow: clip;
            contain: layout;
            transition: block-size 0.24s ease-out, content-visibility 0.24s ease-out, display 0.24s ease-out;
            transition-behavior: allow-discrete;
        }
        .landing-faq details:not([open])::details-content {
            block-size: 0;
        }
    }

    #landing-mobile-menu {
        inset: 72px 16px auto 16px;
        width: auto;
        height: fit-content;
        max-height: calc(100dvh - 88px);
        overflow-y: auto;
        margin: 0;
    }
    #landing-mobile-menu:not(:is(:popover-open, .\:popover-open)) {
        display: none;
    }
    #landing-mobile-menu:is(:popover-open, .\:popover-open) {
        display: flex;
        flex-direction: column;
    }
    </style>
</head>
<body class="min-h-screen overflow-x-clip bg-white text-slate-900 antialiased selection:bg-blue-100 selection:text-blue-950">

<div class="min-h-screen bg-white text-slate-900 antialiased selection:bg-blue-100 selection:text-blue-950">
    {{-- STICKY HEADER --}}
    <header class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-5 py-3.5 sm:px-8">
            <a href="{{ route('landing') }}" aria-current="page" class="flex min-w-0 items-center gap-2.5">
                <img src="/images/kantorku-ai-logo.svg" alt="Logo {{ $brandName }}" width="32" height="32"
                    class="h-8 w-8 shrink-0 rounded-lg border border-slate-200 bg-slate-50">
                <span class="truncate text-[15px] font-bold tracking-tight text-slate-900">{{ $brandName }}</span>
            </a>

            <nav aria-label="Navigasi utama" class="flex items-center gap-2 sm:gap-6">
                <ul class="hidden items-center gap-7 text-[13.5px] font-medium text-slate-600 lg:flex">
                    <li><a href="#keunggulan" class="transition hover:text-slate-950">Keunggulan</a></li>
                    <li><a href="#simulasi" class="transition hover:text-slate-950">Cara Kerja</a></li>
                    <li><a href="#galeri" class="transition hover:text-slate-950">Hasil Video</a></li>
                    <li><a href="#panduan" class="transition hover:text-slate-950">Panduan</a></li>
                    <li><a href="#harga" class="transition hover:text-slate-950">Harga</a></li>
                    <li><a href="#faq" class="transition hover:text-slate-950">FAQ</a></li>
                </ul>

                <div class="hidden items-center gap-3 sm:flex">
                    @if ($isLoggedAdmin)
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex min-h-[38px] items-center rounded-full border border-slate-200 px-4 text-xs font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="inline-flex min-h-[38px] items-center px-2.5 text-[13px] font-medium text-slate-600 transition hover:text-slate-950">
                            Masuk
                        </a>
                    @endif
                    <a href="#harga"
                        class="inline-flex min-h-[38px] items-center rounded-full bg-slate-900 px-4.5 text-[13px] font-semibold text-white transition hover:bg-slate-800">
                        Ambil Akses
                    </a>
                </div>

                <button type="button" popovertarget="landing-mobile-menu" popovertargetaction="toggle" aria-controls="landing-mobile-menu"
                    class="inline-flex min-h-[38px] cursor-pointer items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-800 lg:hidden">
                    <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span>Menu</span>
                </button>

                <ul id="landing-mobile-menu" popover="auto"
                    class="fixed z-50 gap-1 rounded-2xl border border-slate-200 bg-white p-3 text-sm font-medium text-slate-700 shadow-2xl shadow-slate-900/15">
                    <li><a href="#keunggulan" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-50 hover:text-slate-950">Keunggulan</a></li>
                    <li><a href="#simulasi" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-50 hover:text-slate-950">Cara Kerja 2 Lantai</a></li>
                    <li><a href="#galeri" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-50 hover:text-slate-950">Hasil Video</a></li>
                    <li><a href="#panduan" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-50 hover:text-slate-950">Tutorial Video &amp; PDF</a></li>
                    <li><a href="#harga" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-50 hover:text-slate-950">Harga All-In (Rp49.000)</a></li>
                    <li><a href="#faq" class="block rounded-xl px-3.5 py-2.5 hover:bg-slate-50 hover:text-slate-950">FAQ</a></li>
                    <li class="mt-2 flex items-center gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ $isLoggedAdmin ? route('dashboard') : route('login') }}"
                            class="flex-1 rounded-full border border-slate-200 py-2.5 text-center text-xs font-semibold text-slate-700">
                            {{ $isLoggedAdmin ? 'Dashboard' : 'Masuk' }}
                        </a>
                        <a href="#harga"
                            class="flex-1 rounded-full bg-slate-900 py-2.5 text-center text-xs font-semibold text-white">
                            Ambil · Rp49rb
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        {{-- SECTION 1: HERO (AIRY, CLEAN, HIGH-CRAFT) --}}
        <section class="border-b border-slate-200/70 bg-white">
            <div class="mx-auto grid max-w-6xl gap-12 px-5 py-16 sm:px-8 lg:grid-cols-12 lg:items-center lg:gap-14 lg:py-24">
                <div class="lg:col-span-7">
                    <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-medium text-slate-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        <span>Bisa Laptop Lokal (Tanpa VPS) &amp; Siap VPS 24 Jam</span>
                    </div>

                    <h1 class="mt-6 text-[34px] leading-[1.1] font-bold tracking-[-0.03em] text-slate-950 sm:text-5xl lg:text-[52px]">
                        Kantor AI Sendiri untuk Bikin Software &amp; Video Viral.
                    </h1>

                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-[17px]">
                        Jalankan langsung di laptop pribadi <strong class="font-semibold text-slate-900">Tanpa VPS &amp; Tanpa API Key</strong>
                        memakai akun <strong class="font-semibold text-slate-900">Google Gemini Plus ke atas</strong> — atau colok API Key &amp; pasang di VPS 24 jam kapan pun Anda siap scale.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center gap-3.5">
                        <a href="#harga"
                            class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-slate-900 px-7 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800">
                            <span>Ambil Akses All-In · Rp49.000</span>
                            <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                        <a href="#galeri"
                            class="inline-flex min-h-[48px] items-center justify-center rounded-full border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                            Tonton Hasil Video
                        </a>
                    </div>

                    <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2.5 text-[13px] font-medium text-slate-600">
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Sekali bayar, milik sendiri</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Video Tutorial &amp; Modul PDF</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <svg class="h-4 w-4 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                            <span>Auto-Post IG, TikTok &amp; YT Shorts</span>
                        </li>
                    </ul>
                </div>

                {{-- Hero Right: Clean Floating Studio Frames --}}
                <div class="lg:col-span-5">
                    <div class="grid grid-cols-2 gap-4 sm:gap-5">
                        <figure class="overflow-hidden rounded-[22px] border border-slate-200/90 bg-slate-950 shadow-[0_24px_50px_-16px_rgba(15,23,42,0.18)]">
                            <div class="relative aspect-[9/16]">
                                <img src="/landing/poster-drama-2d.jpg" alt="Contoh Video Cerita Dunia 2D {{ $brandName }}"
                                    fetchpriority="high" width="360" height="640"
                                    class="block h-full w-full object-cover">
                                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/90 via-slate-950/50 to-transparent p-3.5">
                                    <span class="text-[10px] font-semibold tracking-wider text-emerald-300 uppercase">Cerita 2D</span>
                                    <p class="mt-0.5 line-clamp-2 text-xs font-semibold leading-snug text-white">Diam-Diam Pulang Tangan Kosong</p>
                                </figcaption>
                            </div>
                        </figure>

                        <figure class="mt-7 overflow-hidden rounded-[22px] border border-slate-200/90 bg-slate-950 shadow-[0_24px_50px_-16px_rgba(15,23,42,0.18)]">
                            <div class="relative aspect-[9/16]">
                                <img src="/landing/poster-peta-sejarah.jpg" alt="Contoh Video Atlas Geo Sejarah {{ $brandName }}"
                                    width="360" height="640"
                                    class="block h-full w-full object-cover">
                                <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/90 via-slate-950/50 to-transparent p-3.5">
                                    <span class="text-[10px] font-semibold tracking-wider text-sky-200 uppercase">Atlas Geo 2D</span>
                                    <p class="mt-0.5 line-clamp-2 text-xs font-semibold leading-snug text-white">Jalan Pantura Anyer–Panarukan</p>
                                </figcaption>
                            </div>
                        </figure>
                    </div>
                </div>
            </div>
        </section>

        {{-- SECTION 2: 4 KEUNGGULAN UTAMA (CLEAN BENTO) --}}
        <section id="keunggulan" class="scroll-mt-20 border-b border-slate-200/70 bg-slate-50/70 py-20 sm:py-24">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">Kenapa {{ $brandName }}</p>
                    <h2 class="mt-2.5 text-2xl font-bold tracking-[-0.025em] text-slate-950 sm:text-4xl">
                        Fleksibel dari Hari Pertama. Hemat Tanpa Biaya Tersembunyi.
                    </h2>
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-600">
                        Mulai dari laptop pribadi tanpa sewa server dan tanpa beli saldo API — lalu pindahkan ke VPS kapan saja saat produksi Anda makin ramai.
                    </p>
                </div>

                <div class="mt-12 grid gap-5 sm:grid-cols-2">
                    <article class="rounded-2xl border border-slate-200/80 bg-white p-7 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800">
                            <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 0 1-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0 1 15 18.257V17.25m6-12V15a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 15V5.25m18 0A2.25 2.25 0 0 0 18.75 3H5.25A2.25 2.25 0 0 0 3 5.25m18 0V12a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 12V5.25" />
                            </svg>
                        </span>
                        <h3 class="mt-5 text-base font-bold text-slate-950">Jalan di Laptop Lokal (Tanpa VPS)</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            Pasang langsung di Mac, Windows, atau Linux pribadi. Biaya server bulanan Rp0 dan seluruh hasil video tersimpan aman di komputer Anda.
                        </p>
                    </article>

                    <article class="rounded-2xl border border-slate-200/80 bg-white p-7 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-800">
                            <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 0 1-3-3m3 3a3 3 0 1 0 0 6h13.5a3 3 0 1 0 0-6m-16.5-3a3 3 0 0 1 3-3h13.5a3 3 0 0 1 3 3m-19.5 0a4.5 4.5 0 0 1 .9-2.7L5.737 5.1a3.375 3.375 0 0 1 2.7-1.35h7.126c1.062 0 2.062.5 2.7 1.35l2.587 3.45a4.5 4.5 0 0 1 .9 2.7" />
                            </svg>
                        </span>
                        <h3 class="mt-5 text-base font-bold text-slate-950">Siap Deploy ke VPS 24 Jam</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            Ingin antrean render dan jadwal posting bekerja otomatis sambil tidur? Script instalasi &amp; worker VPS Ubuntu sudah termasuk di paket yang sama.
                        </p>
                    </article>

                    <article class="rounded-2xl border border-slate-200/80 bg-white p-7 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 5.25a3 3 0 0 1 3 3m3 0a6 6 0 0 1-7.029 5.912c-.563-.097-1.159.026-1.563.43L10.5 17.25H8.25v2.25H6v2.25H2.25v-2.818c0-.597.237-1.17.659-1.591l6.499-6.499c.404-.404.527-1 .43-1.563A6 6 0 1 1 21.75 8.25Z" />
                            </svg>
                        </span>
                        <h3 class="mt-5 text-base font-bold text-slate-950">Bisa Tanpa API Key (Gemini Plus ke Atas)</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            Hubungkan akun Google Gemini Plus atau AI Pro Anda ke fitur Pool Multi-Akun. Saat satu akun kena limit, sistem otomatis pindah ke akun cadangan.
                        </p>
                    </article>

                    <article class="rounded-2xl border border-slate-200/80 bg-white p-7 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-700">
                            <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75 22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3-4.5 16.5" />
                            </svg>
                        </span>
                        <h3 class="mt-5 text-base font-bold text-slate-950">Tetap Bebas Pakai API Key</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            Sudah punya API Key sendiri? Tinggal tempel dan pakai Gemini API, OpenAI, Claude, OpenRouter, Groq, DeepSeek, hingga custom endpoint.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        {{-- SECTION 3: ARSITEKTUR 2 LANTAI (CLEAN SEGMENTED TABS) --}}
        <section id="simulasi" class="scroll-mt-20 border-b border-slate-200/70 bg-white py-20 sm:py-24">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                    <div class="max-w-xl">
                        <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">Arsitektur Kantor Virtual</p>
                        <h2 class="mt-2.5 text-2xl font-bold tracking-[-0.025em] text-slate-950 sm:text-4xl">
                            Dua Lantai Spesialis dalam Satu Aplikasi
                        </h2>
                        <p class="mt-3 text-[15px] leading-relaxed text-slate-600">
                            Satu kantor virtual dengan dua lantai terpisah: Lantai 1 untuk membangun software &amp; game, Lantai 2 untuk produksi video &amp; auto-post.
                        </p>
                    </div>
                </div>

                {{-- Visual Showcase Nyata Lantai 1 & Lantai 2 --}}
                <div class="mt-10 grid gap-6 lg:grid-cols-2">
                    {{-- Visual Lantai 1 --}}
                    <article class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_8px_30px_-14px_rgba(15,23,42,0.1)]">
                        <div class="relative aspect-[16/9] overflow-hidden border-b border-slate-100 bg-[#f8fafc]">
                            <img src="/landing/visual-lantai-1.jpg" alt="Visual Kantor 3D Lantai 1 — Pabrik Software & Game {{ $brandName }}"
                                loading="lazy" width="1280" height="720"
                                class="h-full w-full object-cover">
                            <span class="absolute top-4 left-4 rounded-full border border-slate-200/90 bg-white/90 px-3 py-1 text-[11px] font-semibold text-slate-800 backdrop-blur-xs">
                                Lantai 1 · Software &amp; Game
                            </span>
                        </div>
                        <div class="p-6 sm:p-7">
                            <h3 class="text-lg font-bold tracking-tight text-slate-950">Pabrik Website, SaaS &amp; Game Otomatis</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                Tim engineer AI (Architect, Frontend, Backend, QA) bekerja berurutan dari brief sampai aplikasi jadi dan lolos uji browser.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-slate-600">
                                <span class="rounded-full bg-slate-100 px-3 py-1">Web &amp; SaaS</span>
                                <span class="rounded-full bg-slate-100 px-3 py-1">Game 2D/3D</span>
                                <span class="rounded-full bg-slate-100 px-3 py-1">QA &amp; White-Label</span>
                            </div>
                        </div>
                    </article>

                    {{-- Visual Lantai 2 (Asli dari Aplikasi 3D Office) --}}
                    <article class="overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_8px_30px_-14px_rgba(15,23,42,0.1)]">
                        <div class="relative aspect-[16/9] overflow-hidden border-b border-slate-100 bg-[#dbeafe]">
                            <img src="/landing/visual-lantai-2.jpg" alt="Visual Asli Kantor 3D Lantai 2 — Studio Konten Video {{ $brandName }}"
                                loading="lazy" width="1280" height="720"
                                class="block h-full w-full object-cover">
                            <span class="absolute top-4 left-4 rounded-full border border-slate-200/90 bg-white/90 px-3 py-1 text-[11px] font-semibold text-slate-800 backdrop-blur-xs">
                                Lantai 2 · Studio Konten Video
                            </span>
                        </div>
                        <div class="p-6 sm:p-7">
                            <h3 class="text-lg font-bold tracking-tight text-slate-950">Studio Video 2D/3D, Suara &amp; Auto-Post</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                Riset topik, naskah hook, voiceover Indonesia, render animasi {{ $totalStyles }}+ gaya, sampai unggah otomatis ke IG Reels, TikTok &amp; YT Shorts.
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-slate-600">
                                <span class="rounded-full bg-slate-100 px-3 py-1">Animasi 2D &amp; 3D</span>
                                <span class="rounded-full bg-slate-100 px-3 py-1">Suara + Karaoke</span>
                                <span class="rounded-full bg-slate-100 px-3 py-1">Auto-Post Multi-Platform</span>
                            </div>
                        </div>
                    </article>
                </div>

                {{-- Segmented Control Tablist --}}
                <div class="mt-10 flex justify-center sm:justify-start">
                    <div role="tablist" aria-label="Eksplorasi modul {{ $brandName }}"
                        class="inline-flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1.5">
                        <button id="tab-lantai2" role="tab" type="button" aria-selected="true" aria-controls="panel-lantai2" data-tab-target="panel-lantai2"
                            class="landing-tab cursor-pointer rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-950 sm:text-[13px]">
                            Alur Lantai 2 · Video
                        </button>
                        <button id="tab-lantai1" role="tab" type="button" aria-selected="false" aria-controls="panel-lantai1" data-tab-target="panel-lantai1"
                            class="landing-tab cursor-pointer rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-950 sm:text-[13px]">
                            Alur Lantai 1 · Software
                        </button>
                        <button id="tab-mode" role="tab" type="button" aria-selected="false" aria-controls="panel-mode" data-tab-target="panel-mode"
                            class="landing-tab cursor-pointer rounded-xl px-4 py-2 text-xs font-semibold text-slate-600 transition hover:text-slate-950 sm:text-[13px]">
                            Alur Lokal &amp; No-API
                        </button>
                    </div>
                </div>

                {{-- Panel 1: Lantai 2 --}}
                <div id="panel-lantai2" role="tabpanel" aria-labelledby="tab-lantai2"
                    class="mt-10 rounded-3xl border border-slate-200/80 bg-slate-50/60 p-6 sm:p-10">
                    <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
                        <div class="lg:col-span-5">
                            <h3 class="text-xl font-bold tracking-tight text-slate-950">
                                Produksi Video 9:16 Otomatis sampai Terbit ke Sosmed
                            </h3>
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                                Tulis satu ide topik atau aktifkan mode autopilot. Tim AI Lantai 2 langsung menulis naskah hook, merekam voiceover Indonesia, merender animasi 2D/3D resolusi 1080×1920, hingga auto-post ke Instagram Reels, TikTok, Facebook &amp; YouTube Shorts.
                            </p>
                        </div>
                        <ol class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">01 · Naskah &amp; Riset</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">Hook Kuat 3 Detik</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Bahasa Indonesia luwes dengan struktur cerita yang menjaga retensi penonton.</p>
                            </li>
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">02 · Suara &amp; Subtitle</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">Voiceover + Karaoke</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Dukung auto-pool ElevenLabs atau TTS gratis dengan subtitle sinkron per kata.</p>
                            </li>
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">03 · Render Visual</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">{{ $totalStyles }}+ Gaya 2D &amp; 3D</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Animasi kode HTML/SVG &amp; Three.js tanpa menghabiskan kuota gambar berbayar.</p>
                            </li>
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">04 · Distribusi</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">Auto-Post Terjadwal</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Terhubung Repliz untuk unggah otomatis ke IG Reels, TikTok, FB &amp; YT Shorts.</p>
                            </li>
                        </ol>
                    </div>
                </div>

                {{-- Panel 2: Lantai 1 --}}
                <div id="panel-lantai1" role="tabpanel" aria-labelledby="tab-lantai1" hidden
                    class="mt-10 rounded-3xl border border-slate-200/80 bg-slate-50/60 p-6 sm:p-10">
                    <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
                        <div class="lg:col-span-5">
                            <h3 class="text-xl font-bold tracking-tight text-slate-950">
                                Tim Engineering AI untuk Bangun Website, SaaS &amp; Game
                            </h3>
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">
                                Selain studio konten, Anda juga memiliki Lantai 1 berisi tim engineer AI lengkap (Architect, Frontend, Backend, QA) untuk membangun produk digital dari brief sampai siap uji.
                            </p>
                        </div>
                        <ol class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">01 · Perencanaan</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">PRD &amp; Arsitektur Rapi</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Memecah kebutuhan klien menjadi struktur modul dan tugas terukur otomatis.</p>
                            </li>
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">02 · Implementasi</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">Full-Stack Web &amp; Game</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Menulis UI, API, database migration, hingga aset interaktif secara mandiri.</p>
                            </li>
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">03 · Uji Kualitas</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">Audit &amp; Perbaikan Bug</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Mengecek error runtime serta responsivitas layar sebelum proyek dinyatakan selesai.</p>
                            </li>
                            <li class="rounded-2xl border border-slate-200/80 bg-white p-5">
                                <span class="text-xs font-semibold text-blue-600">04 · White-Label</span>
                                <p class="mt-1.5 text-sm font-bold text-slate-900">Pakai Nama Brand Sendiri</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Ganti logo, nama kantor, dan identitas dashboard untuk kebutuhan agensi Anda.</p>
                            </li>
                        </ol>
                    </div>
                </div>

                {{-- Panel 3: Mode Lokal & Tanpa API Key --}}
                <div id="panel-mode" role="tabpanel" aria-labelledby="tab-mode" hidden
                    class="mt-10 rounded-3xl border border-slate-200/80 bg-slate-50/60 p-6 sm:p-10">
                    <div class="grid gap-5 md:grid-cols-2">
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                            <span class="inline-block rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold text-emerald-700">Skenario Paling Hemat</span>
                            <h3 class="mt-3 text-lg font-bold text-slate-950">Laptop Lokal + Gemini Plus (Rp0 Server &amp; Rp0 API)</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                Jalankan di laptop pribadi tanpa sewa VPS. Login akun Google Gemini Plus atau AI Pro di menu Setup Akun, dan langsung mulai produksi tanpa kartu kredit API.
                            </p>
                        </div>
                        <div class="rounded-2xl border border-slate-200/80 bg-white p-6">
                            <span class="inline-block rounded-full bg-blue-50 px-3 py-1 text-[11px] font-semibold text-blue-700">Skenario Skala 24 Jam</span>
                            <h3 class="mt-3 text-lg font-bold text-slate-950">VPS Ubuntu + Multi-Akun / API Key</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                                Pindahkan ke VPS untuk produksi nonstop. Bebas gunakan rotasi multi-akun Gemini Plus atau API Key favorit (Gemini API, OpenAI, Claude, OpenRouter, Groq, DeepSeek).
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- SECTION 4: GALERI HASIL NYATA --}}
        <section id="galeri" class="scroll-mt-20 border-b border-slate-200/70 bg-slate-50/70 py-20 sm:py-24">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div class="max-w-2xl">
                        <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">Hasil Nyata</p>
                        <h2 class="mt-2.5 text-2xl font-bold tracking-[-0.025em] text-slate-950 sm:text-4xl">
                            Tonton Langsung Video Render {{ $brandName }}
                        </h2>
                        <p class="mt-3 text-[15px] leading-relaxed text-slate-600">
                            Seluruh video di bawah ini dirender langsung oleh sistem — lengkap dengan animasi, suara natural Indonesia, dan subtitle karaoke.
                        </p>
                    </div>
                    <p class="text-xs font-semibold text-slate-500">{{ $completedFloor2Count }}+ produksi teruji</p>
                </div>

                <div class="mt-12 grid gap-7 md:grid-cols-3">
                    @foreach ($showcaseVideos as $video)
                        <article class="flex flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-[0_8px_30px_-14px_rgba(15,23,42,0.12)]">
                            <div class="relative aspect-[9/16] bg-slate-950">
                                <video controls playsinline loading="lazy" preload="metadata" width="360" height="640"
                                    poster="{{ $video['poster'] }}"
                                    class="h-full w-full object-cover">
                                    <source src="{{ $video['mp4'] }}" type="video/mp4">
                                    Browser Anda tidak mendukung pemutar video HTML5.
                                </video>
                            </div>
                            <div class="flex flex-1 flex-col p-5">
                                <div class="flex items-center justify-between gap-2 text-[11px] font-semibold">
                                    <span class="text-blue-600">{{ $video['badge'] }}</span>
                                    <span class="text-slate-400">{{ $video['stats'] }}</span>
                                </div>
                                <h3 class="mt-2 text-[15px] font-bold leading-snug text-slate-950">{{ $video['title'] }}</h3>
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $video['desc'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-10 flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-xs font-semibold text-slate-500">{{ $totalStyles }}+ Gaya Tersedia:</span>
                    @foreach (array_slice($featuredStyles, 0, 10) as $style)
                        <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-700">
                            {{ explode(' — ', $style['label'])[0] }}
                        </span>
                    @endforeach
                    <span class="rounded-full bg-slate-900 px-3 py-1 text-xs font-medium text-white">
                        + {{ max(0, $totalStyles - 10) }} gaya lainnya
                    </span>
                </div>
            </div>
        </section>

        {{-- SECTION 5: PANDUAN SETUP LENGKAP (VIDEO TUTORIAL + MODUL PDF) --}}
        <section id="panduan" class="scroll-mt-20 border-b border-slate-200/70 bg-white py-20 sm:py-24">
            <div class="mx-auto max-w-6xl px-5 sm:px-8">
                <div class="max-w-2xl">
                    <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">Panduan Pemula</p>
                    <h2 class="mt-2.5 text-2xl font-bold tracking-[-0.025em] text-slate-950 sm:text-4xl">
                        Sudah Termasuk Video Tutorial Setup &amp; Modul Panduan PDF
                    </h2>
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-600">
                        Tidak perlu paham teknis rumit. Anda tinggal ikuti rekaman video langkah-demi-langkah atau salin perintah dari modul PDF sampai aplikasi siap produksi.
                    </p>
                </div>

                <div class="mt-12 grid gap-6 lg:grid-cols-2">
                    <article class="rounded-3xl border border-slate-200/90 bg-slate-50/70 p-7 sm:p-9">
                        <div class="flex items-center gap-3.5">
                            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-white">
                                <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-semibold text-blue-600">Format 01</p>
                                <h3 class="text-lg font-bold text-slate-950">Video Tutorial Setup Praktik Langsung</h3>
                            </div>
                        </div>
                        <ul class="mt-6 space-y-3 text-sm text-slate-600">
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Setup lengkap di laptop lokal (Mac, Windows, Linux) tanpa VPS</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Cara deploy ke VPS Ubuntu &amp; aktivasi worker 24 jam</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Login multi-akun Gemini Plus/Pro tanpa API Key, pasang API Key, hingga Auto-Post</span>
                            </li>
                        </ul>
                    </article>

                    <article class="rounded-3xl border border-slate-200/90 bg-slate-50/70 p-7 sm:p-9">
                        <div class="flex items-center gap-3.5">
                            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-white text-slate-900">
                                <svg class="h-5 w-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-semibold text-blue-600">Format 02</p>
                                <h3 class="text-lg font-bold text-slate-950">Modul Panduan PDF &amp; Checklist Copy-Paste</h3>
                            </div>
                        </div>
                        <ul class="mt-6 space-y-3 text-sm text-slate-600">
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Daftar perintah instalasi siap salin beserta checklist prasyarat</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Panduan setting <code class="rounded bg-slate-200/70 px-1.5 py-0.5 text-xs font-semibold text-slate-800">.env</code>, ElevenLabs/TTS, Repliz &amp; White-Label brand</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                </svg>
                                <span>Bagian troubleshooting praktis jika menemui kendala saat instalasi</span>
                            </li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        {{-- SECTION 6: 1 HARGA ALL-IN --}}
        <section id="harga" class="scroll-mt-20 border-b border-slate-200/70 bg-slate-50/70 py-20 sm:py-24">
            <div class="mx-auto max-w-4xl px-5 sm:px-8">
                <div class="text-center">
                    <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">Satu Harga · Akses Penuh</p>
                    <h2 class="mt-2.5 text-2xl font-bold tracking-[-0.025em] text-slate-950 sm:text-4xl">
                        Sekali Bayar, Semua Fitur &amp; Panduan Langsung Milik Anda
                    </h2>
                    <p class="mx-auto mt-3 max-w-xl text-[15px] leading-relaxed text-slate-600">
                        Tidak ada paket yang dikunci atau biaya bulanan. Satu harga sudah mencakup versi Lokal, VPS, Tanpa API Key, API Key, serta Video &amp; PDF Setup.
                    </p>
                </div>

                <article class="mt-12 overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-[0_24px_60px_-24px_rgba(15,23,42,0.14)]">
                    <div class="grid gap-8 p-7 sm:p-11 lg:grid-cols-12 lg:items-center">
                        <div class="lg:col-span-5 lg:border-r lg:border-slate-100 lg:pr-9">
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                                Paket All-In
                            </span>
                            <h3 class="mt-4 text-xl font-bold text-slate-950">{{ $brandName }} Full Access</h3>

                            <div class="mt-5">
                                <p class="text-sm font-medium text-slate-400 line-through">Rp199.000</p>
                                <p class="mt-1 text-4xl font-extrabold tracking-tight text-slate-950 sm:text-5xl">Rp49.000</p>
                                <p class="mt-2 text-xs font-medium text-slate-500">Sekali bayar · Tanpa langganan bulanan</p>
                            </div>

                            <button type="button" data-order-trigger data-plan="{{ $brandName }} All-In" data-price="Rp49.000"
                                class="mt-7 inline-flex min-h-[48px] w-full cursor-pointer items-center justify-center gap-2 rounded-full bg-slate-900 px-6 text-sm font-semibold text-white transition hover:bg-slate-800">
                                <span>Ambil Akses Sekarang</span>
                                <svg class="h-4 w-4" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                </svg>
                            </button>
                            <p class="mt-3 text-center text-xs text-slate-500">
                                Dibantu setup jika ada kendala
                            </p>
                        </div>

                        <div class="lg:col-span-7">
                            <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Yang Anda Dapatkan</p>
                            <ul class="mt-5 grid gap-3.5 text-[13.5px] text-slate-700 sm:grid-cols-2">
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Full Source Code Lantai 1 &amp; Lantai 2</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Bisa Laptop Lokal (Tanpa VPS) &amp; VPS 24 Jam</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Mode Tanpa API Key (Gemini Plus / AI Pro+)</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>Bebas API Key (Gemini, OpenAI, Claude, dll.)</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span><strong class="font-semibold text-slate-950">Video Tutorial Setup Lengkap</strong></span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span><strong class="font-semibold text-slate-950">Modul Panduan PDF</strong> &amp; Checklist</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>{{ $totalStyles }}+ Gaya Video 2D/3D &amp; Auto-Post</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <span>White-Label Nama, Logo &amp; Gratis Update</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        {{-- SECTION 7: FAQ --}}
        <section id="faq" class="landing-faq scroll-mt-20 bg-white py-20 sm:py-24">
            <div class="mx-auto max-w-3xl px-5 sm:px-8">
                <div class="text-center">
                    <p class="text-xs font-semibold tracking-wider text-blue-600 uppercase">FAQ</p>
                    <h2 class="mt-2.5 text-2xl font-bold tracking-[-0.025em] text-slate-950 sm:text-3xl">
                        Pertanyaan Yang Sering Ditanyakan
                    </h2>
                </div>

                <div class="mt-10 divide-y divide-slate-200 border-y border-slate-200">
                    <details class="py-5" open>
                        <summary class="flex cursor-pointer items-center justify-between gap-4 text-[15px] font-semibold text-slate-950">
                            <span>Benarkah bisa dipakai tanpa VPS dan tanpa beli API Key?</span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Benar. Anda bisa menjalankan {{ $brandName }} langsung di laptop pribadi (Mac, Windows, atau Linux) sehingga biaya VPS Rp0. Untuk AI-nya, cukup hubungkan akun Google Gemini Plus atau AI Pro lewat Pool Multi-Akun tanpa perlu membeli API Key.
                        </p>
                    </details>

                    <details class="py-5">
                        <summary class="flex cursor-pointer items-center justify-between gap-4 text-[15px] font-semibold text-slate-950">
                            <span>Saya masih pemula, apakah ada panduan instalasinya?</span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Ada lengkap. Setiap pembelian langsung mendapatkan <strong>Video Tutorial Setup</strong> praktik layar penuh dan <strong>Modul Panduan PDF</strong> berisi langkah copy-paste dari instalasi Lokal/VPS, login akun Gemini Plus/Pro, hingga auto-post video pertama.
                        </p>
                    </details>

                    <details class="py-5">
                        <summary class="flex cursor-pointer items-center justify-between gap-4 text-[15px] font-semibold text-slate-950">
                            <span>Kalau nanti ingin pindah ke VPS atau pakai API Key, apakah harus bayar lagi?</span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Tidak perlu bayar lagi. Dengan 1 harga All-In (Rp49.000), script VPS dan dukungan semua API Key (Gemini API, OpenAI, Claude, OpenRouter, Groq, DeepSeek) sudah terbuka sejak awal.
                        </p>
                    </details>

                    <details class="py-5">
                        <summary class="flex cursor-pointer items-center justify-between gap-4 text-[15px] font-semibold text-slate-950">
                            <span>Apakah ada biaya langganan bulanan ke {{ $brandName }}?</span>
                        </summary>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            Tidak ada. Pembayaran Rp49.000 hanya sekali di awal untuk memiliki aplikasi beserta source code penuh dan seluruh panduan Video + PDF.
                        </p>
                    </details>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-200/80 bg-slate-50/50 py-8">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 text-xs text-slate-500 sm:px-8">
            <p>© {{ date('Y') }} {{ $brandName }} — {{ $brandSubtitle }}</p>
            <div class="flex items-center gap-6">
                <a href="https://www.instagram.com/muhalwisyahrir99/" target="_blank" rel="noopener noreferrer" class="transition hover:text-slate-900">Instagram</a>
                <a href="https://www.youtube.com/@muhalwisyahrir" target="_blank" rel="noopener noreferrer" class="transition hover:text-slate-900">YouTube</a>
                <a href="{{ $isLoggedAdmin ? route('dashboard') : route('login') }}" class="transition hover:text-slate-900">Dashboard</a>
            </div>
        </div>
    </footer>
</div>

{{-- NATIVE ACCESSIBLE ORDER DIALOG --}}
<dialog id="order-dialog" closedby="any" aria-labelledby="order-dialog-title"
    class="m-auto w-[calc(100vw-2rem)] max-w-md rounded-3xl border border-slate-200 bg-white p-6 text-slate-900 shadow-2xl backdrop:bg-slate-950/50 backdrop:backdrop-blur-xs">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold text-blue-600">Konfirmasi Pemesanan</p>
            <h2 id="order-dialog-title" class="mt-1 text-lg font-bold text-slate-950">Ambil {{ $brandName }} All-In</h2>
        </div>
        <form method="dialog">
            <button type="submit" aria-label="Tutup popup pemesanan"
                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-full border border-slate-200 text-sm text-slate-500 transition hover:bg-slate-100 hover:text-slate-900">
                ✕
            </button>
        </form>
    </div>

    <form id="order-form" class="mt-5 space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-slate-700" id="order-plan-label">{{ $brandName }} All-In</span>
                <strong id="order-price-label" class="text-sm font-extrabold text-slate-950">Rp49.000</strong>
            </div>
            <p class="mt-1 text-[11px] text-slate-500">Full Source Code (Lokal &amp; VPS) + Video Tutorial Setup + Modul Panduan PDF.</p>
        </div>

        <div>
            <label for="order-buyer-name" class="mb-1.5 block text-xs font-semibold text-slate-700">Nama Lengkap / Panggilan</label>
            <input id="order-buyer-name" type="text" required autocomplete="name" placeholder="Contoh: Budi Santoso"
                class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-slate-900 focus:outline-none">
        </div>

        <div>
            <label for="order-env" class="mb-1.5 block text-xs font-semibold text-slate-700">Rencana Pemakaian Awal</label>
            <select id="order-env"
                class="min-h-[42px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-slate-900 focus:outline-none">
                <option value="Laptop Lokal (Tanpa VPS) + Gemini Plus/Pro (Tanpa API Key)">Laptop Lokal (Tanpa VPS) + Tanpa API Key (Gemini Plus+)</option>
                <option value="VPS 24 Jam + Multi-Akun / API Key">VPS 24 Jam + Multi-Akun / API Key</option>
                <option value="Mulai Laptop Lokal dulu lalu lanjut VPS">Mulai Laptop Lokal dulu lalu lanjut VPS</option>
            </select>
        </div>

        <p id="order-copy-feedback" class="hidden rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800" role="status"></p>

        <button type="submit"
            class="min-h-[46px] w-full cursor-pointer rounded-full bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-800">
            Salin Format Pesanan &amp; Lanjut Chat Admin
        </button>
    </form>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Accessible Tabs
    const tabs = Array.from(document.querySelectorAll('[role="tab"][data-tab-target]'));
    const panels = Array.from(document.querySelectorAll('[role="tabpanel"]'));

    const selectTab = (selectedTab) => {
        const targetId = selectedTab.dataset.tabTarget;
        tabs.forEach((tab) => {
            tab.setAttribute('aria-selected', tab === selectedTab ? 'true' : 'false');
        });
        panels.forEach((panel) => {
            panel.hidden = panel.id !== targetId;
        });
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => selectTab(tab));
    });

    // 2. Fallback for browsers without native HTMLMediaElement.prototype.loading ("lazy" on video)
    if (!Object.hasOwn(HTMLMediaElement.prototype, 'loading')) {
        const lazyVideos = document.querySelectorAll('video[loading="lazy"]');
        if ('IntersectionObserver' in window && lazyVideos.length > 0) {
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    const media = entry.target;
                    if (media.dataset.preload) {
                        media.preload = media.dataset.preload;
                        delete media.dataset.preload;
                    }
                    media.load();
                    obs.unobserve(media);
                });
            }, { rootMargin: '200px 0px' });

            lazyVideos.forEach((media) => {
                media.dataset.preload = media.getAttribute('preload') || 'metadata';
                media.preload = 'none';
                observer.observe(media);
            });
        }
    }

    // 3. Respect prefers-reduced-motion
    const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
    const syncReducedMotion = (prefersReduced) => {
        if (!prefersReduced) return;
        document.querySelectorAll('video[autoplay]').forEach((video) => {
            video.removeAttribute('autoplay');
            video.pause();
        });
    };
    syncReducedMotion(reducedMotionQuery.matches);
    reducedMotionQuery.addEventListener('change', (event) => syncReducedMotion(event.matches));

    // 4. Native Order Modal
    const orderDialog = document.getElementById('order-dialog');
    const orderPlanLabel = document.getElementById('order-plan-label');
    const orderPriceLabel = document.getElementById('order-price-label');
    const orderForm = document.getElementById('order-form');
    const orderCopyFeedback = document.getElementById('order-copy-feedback');

    let selectedPlan = @json($brandName . ' All-In');
    let selectedPrice = 'Rp49.000';

    document.querySelectorAll('[data-order-trigger]').forEach((btn) => {
        btn.addEventListener('click', () => {
            selectedPlan = btn.dataset.plan || selectedPlan;
            selectedPrice = btn.dataset.price || 'Rp49.000';
            if (orderPlanLabel) orderPlanLabel.textContent = selectedPlan;
            if (orderPriceLabel) orderPriceLabel.textContent = selectedPrice;
            if (orderCopyFeedback) orderCopyFeedback.classList.add('hidden');
            orderDialog?.showModal();
        });
    });

    // Close mobile popover when anchor link clicked
    document.querySelectorAll('#landing-mobile-menu a').forEach((link) => {
        link.addEventListener('click', () => {
            const menu = document.getElementById('landing-mobile-menu');
            if (menu && typeof menu.hidePopover === 'function' && menu.matches(':popover-open')) {
                menu.hidePopover();
            }
        });
    });

    orderForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const buyer = document.getElementById('order-buyer-name')?.value.trim() || 'Pembeli';
        const envChoice = document.getElementById('order-env')?.value || '';
        const text = `Halo Admin {{ $brandName }}, saya ${buyer} mau ambil paket *${selectedPlan}* (${selectedPrice}, termasuk Video Tutorial & Modul PDF). Rencana pakai: ${envChoice}.`;
        try {
            await navigator.clipboard.writeText(text);
            if (orderCopyFeedback) {
                orderCopyFeedback.textContent = 'Format pesanan sudah tersalin! Tinggal paste di WhatsApp / DM Instagram @muhalwisyahrir99.';
                orderCopyFeedback.classList.remove('hidden');
            }
        } catch {
            if (orderCopyFeedback) {
                orderCopyFeedback.textContent = text;
                orderCopyFeedback.classList.remove('hidden');
            }
        }
    });
});
</script>
</body>
</html>
