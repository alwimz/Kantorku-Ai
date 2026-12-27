@php
    $brand = $brandSettings ?? app(\App\Services\BrandSettingsService::class)->get(auth()->user());
    $brandName = $brand['brand_name'] ?? config('kantor.brand_name', 'Kantorku Ai');
    $brandSubtitle = $brand['brand_subtitle'] ?? config('kantor.brand_subtitle', 'BY MUH ALWI SYAHRIR');
@endphp
@extends('layouts.app')

@section('title', 'Ruang Kantor 3D — ' . $brandName)

@section('content')
    @php
        $roleStyles = [
            'pm' => ['avatar' => 'bg-blue-600 text-white', 'dot' => 'bg-blue-600'],
            'uiux' => ['avatar' => 'bg-rose-500 text-white', 'dot' => 'bg-rose-500'],
            'backend' => ['avatar' => 'bg-emerald-600 text-white', 'dot' => 'bg-emerald-600'],
            'mobile' => ['avatar' => 'bg-sky-500 text-white', 'dot' => 'bg-sky-500'],
            'qa' => ['avatar' => 'bg-amber-500 text-white', 'dot' => 'bg-amber-500'],
            'security' => ['avatar' => 'bg-indigo-600 text-white', 'dot' => 'bg-indigo-600'],
            'ugc_strategist' => ['avatar' => 'bg-blue-600 text-white', 'dot' => 'bg-blue-600'],
            'ugc_script' => ['avatar' => 'bg-rose-500 text-white', 'dot' => 'bg-rose-500'],
            'ugc_producer' => ['avatar' => 'bg-violet-600 text-white', 'dot' => 'bg-violet-600'],
            'ugc_reviewer' => ['avatar' => 'bg-amber-500 text-white', 'dot' => 'bg-amber-500'],
            'ugc_qc' => ['avatar' => 'bg-emerald-600 text-white', 'dot' => 'bg-emerald-600'],
        ];

        $statusBadgeStyles = [
            'working' => 'border-blue-200 bg-blue-50 text-blue-700',
            'reviewing' => 'border-amber-200 bg-amber-50 text-amber-700',
            'auditing' => 'border-indigo-200 bg-indigo-50 text-indigo-700',
            'waiting' => 'border-amber-200 bg-amber-50 text-amber-700',
            'done' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            'failed' => 'border-rose-200 bg-rose-50 text-rose-700',
            'stopped' => 'border-slate-300 bg-slate-100 text-slate-700',
            'idle' => 'border-slate-200 bg-slate-100 text-slate-600',
        ];

        $displayOwnerName = trim((string) ($brand['owner_name'] ?? $ownerName ?? auth()->user()?->name ?? config('kantor.admin.name', 'Bos Alwi'))) ?: 'Bos Alwi';
        $currentAiSettings = $aiSettings ?? app(\App\Services\AiModelSettingsService::class)->get();
        $provConfigured = $currentAiSettings['providers_configured'] ?? [];
        $activeApiProviderInit = $currentAiSettings['active_api_provider'] ?? 'deepseek';
        $anyProviderKeySaved = collect($provConfigured)->contains(true);
        $currentProviderSaved = ! empty($provConfigured[$activeApiProviderInit]) || $anyProviderKeySaved;
        $isFloorTwo = (int) ($activeFloor ?? 1) === 2;
        $submittedFloor = (int) old('floor', $isFloorTwo ? 2 : 1);
        $hasProjectFormErrors = $submittedFloor === 1 && $errors->hasAny(['name', 'target_type', 'stack_preset', 'brief']);
        $hasUgcFormErrors = $submittedFloor === 2 && $errors->hasAny(['name', 'target_type', 'content_type', 'ugc_platforms', 'ugc_niche', 'ugc_subtopic', 'ugc_style', 'voice_gender', 'image_aspect_ratio', 'ugc_batch_count', 'product_url', 'brief']);
        $hasFloor2SettingsErrors = old('_section', 'autopilot') !== 'upload'
            && $errors->hasAny(['default_content_type', 'default_content_style', 'default_voice_gender', 'default_image_ratio', 'video_driver', 'video_duration', 'autopilot_batches_per_day', 'autopilot_run_time', 'autopilot_batch_size', 'default_platforms', 'default_niche', 'default_subtopic']);
        $hasFloor2UploadErrors = old('_section') === 'upload'
            && $errors->hasAny(['auto_upload_enabled', 'upload_webhook_url']);
        $hasRevisionFormErrors = $errors->hasAny(['revision_mode', 'target_employee_slug', 'target_employee_slugs', 'instructions']);

        $platformOptions = [
            'tiktok' => 'TikTok',
            'youtube_shorts' => 'YouTube Shorts',
            'youtube_video' => 'YouTube Video 16:9',
            'instagram_reels' => 'Instagram Reels',
            'shopee_video' => 'Shopee Video',
        ];
    @endphp

    <div class="min-h-screen roblox-stud-bg pb-20 sm:pb-10">
        {{-- Clean Unified Header (Flat Modern Controls + Dark/Light Mode Toggle) --}}
        <header class="border-b border-blue-800/80 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-800 text-white">
            <div
                class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-2 gap-y-2 px-3 py-2.5 sm:px-6 lg:h-15 lg:flex-nowrap lg:py-0">
                <div class="flex min-w-0 flex-1 items-center gap-2.5 lg:order-1 lg:flex-initial">
                    <img src="/images/kantorku-ai-logo.svg" alt="Logo {{ $brandName }}"
                        class="h-8 w-8 shrink-0 rounded-xl border border-white/30 sm:h-9 sm:w-9">
                    <div class="min-w-0 leading-tight">
                        <h1 id="header-brand-name" class="truncate text-sm font-extrabold tracking-tight text-white sm:text-base">{{ $brandName }}</h1>
                        <p id="header-brand-subtitle" class="{{ $brandSubtitle === '' ? 'hidden' : '' }} truncate text-[10px] font-bold tracking-wider text-blue-100 sm:text-[11px]">{{ $brandSubtitle }}</p>
                    </div>
                </div>

                {{-- Pindah Lantai 1 <-> Lantai 2 --}}
                <nav aria-label="Pindah Lantai Kantor"
                    class="order-4 grid w-full shrink-0 grid-cols-2 gap-1 rounded-xl border border-white/15 bg-blue-950/35 p-1 lg:order-2 lg:flex lg:w-auto">
                    <a href="{{ route('dashboard', ['floor' => 1]) }}"
                        @if (!$isFloorTwo) aria-current="page" data-floor-tab-active="true" @endif
                        class="truncate rounded-lg px-2 py-1.5 text-center text-[11px] font-bold leading-tight transition sm:px-3.5 sm:text-xs lg:flex-none {{ !$isFloorTwo ? 'bg-white text-blue-800 shadow-xs' : 'text-blue-100 hover:bg-white/15 hover:text-white' }}">
                        Lantai 1 • Software House
                    </a>
                    <a href="{{ route('dashboard', ['floor' => 2]) }}"
                        @if ($isFloorTwo) aria-current="page" data-floor-tab-active="true" @endif
                        class="inline-flex min-w-0 items-center justify-center gap-1.5 truncate rounded-lg px-2 py-1.5 text-center text-[11px] font-bold leading-tight transition sm:px-3.5 sm:text-xs lg:flex-none {{ $isFloorTwo ? 'bg-white text-blue-800 shadow-xs' : 'text-blue-100 hover:bg-white/15 hover:text-white' }}">
                        @if ($floor2Settings['autopilot_enabled'] ?? false)
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-400 animate-pulse"></span>
                        @endif
                        <span class="truncate">Lantai 2 • Studio Konten</span>
                    </a>
                </nav>

                {{-- Mobile Full-Width Active AI Model Strip (Zero Brand/Model Cutoff on Phone) --}}
                <button type="button" data-open-modal="account-pool-modal"
                    title="Status Worker &amp; Engine AI Aktif — Klik untuk Setup Akun"
                    class="order-3 flex h-8 w-full cursor-pointer items-center justify-between gap-2 rounded-lg border border-white/20 bg-blue-950/40 px-2.5 text-[11px] font-bold text-blue-50 transition hover:bg-white/15 sm:hidden">
                    <span class="flex min-w-0 items-center gap-1.5">
                        <span data-header-worker-dot
                            class="h-2 w-2 shrink-0 rounded-full {{ ($workerAlive ?? true) ? 'bg-emerald-300 animate-pulse' : 'bg-amber-300' }}"></span>
                        <span data-header-ai-model-label class="truncate">{{ $currentAiSettings['model_label'] ?? 'AI Engine' }}</span>
                    </span>
                    <span class="shrink-0 text-[10px] font-extrabold text-sky-200">Setup AI ↗</span>
                </button>

                <div class="order-2 flex shrink-0 items-center gap-1.5 lg:order-3 lg:gap-2">
                    {{-- Topbar Status Pill (Tablet & Desktop) --}}
                    <button type="button" data-open-modal="account-pool-modal"
                        title="Status Worker &amp; Engine AI Aktif — Klik untuk Setup Akun"
                        class="hidden h-9 max-w-[230px] cursor-pointer items-center gap-1.5 rounded-lg border border-white/25 bg-blue-950/40 px-3 text-[11px] font-bold text-blue-50 transition hover:bg-white/20 hover:text-white sm:inline-flex">
                        <span id="header-worker-dot" data-header-worker-dot
                            class="h-2 w-2 shrink-0 rounded-full {{ ($workerAlive ?? true) ? 'bg-emerald-300 animate-pulse' : 'bg-amber-300' }}"></span>
                        <span id="header-ai-model-label" data-header-ai-model-label class="truncate">{{ $currentAiSettings['model_label'] ?? 'AI Engine' }}</span>
                    </button>

                        <button type="button" data-theme-toggle aria-label="Mode Gelap atau Terang"
                            title="Ganti Tema Dark / Light"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/25 bg-white/15 text-xs font-bold text-white transition hover:bg-white hover:text-blue-800 sm:h-9 sm:w-auto sm:gap-1.5 sm:px-2.5">
                            <svg data-theme-sun class="hidden h-4 w-4 shrink-0 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                            </svg>
                            <svg data-theme-moon class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                            </svg>
                            <span data-theme-label class="hidden md:inline">Dark</span>
                        </button>

                        <button type="button" data-open-modal="account-pool-modal"
                            aria-label="Setup Akun"
                            class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/25 bg-white/15 text-xs font-bold text-white transition hover:bg-white hover:text-blue-800 sm:h-9 sm:w-auto sm:gap-1.5 sm:px-3"
                            title="Setup Model AI, API Key Universal &amp; Panduan PC/VPS">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 0 1 1.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 0 1-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.398.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 0 1-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.108-1.204l-.526-.738a1.125 1.125 0 0 1 .12-1.45l.773-.773a1.125 1.125 0 0 1 1.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894Z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <span class="hidden sm:inline">Setup Akun</span>
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" aria-label="Keluar" title="Keluar"
                                class="inline-flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-white/25 bg-white/15 text-xs font-bold text-white transition hover:bg-white hover:text-blue-700 sm:h-9 sm:w-auto sm:gap-1.5 sm:px-3">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                <span class="hidden sm:inline">Keluar</span>
                            </button>
                        </form>
                    </div>
            </div>
        </header>

        <main class="mx-auto max-w-7xl space-y-4 px-3 pt-3.5 sm:space-y-5 sm:px-6 sm:pt-5">
            {{-- Flash Status / Validation Banner --}}
            @if (session('status'))
                <div
                    class="flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 shadow-xs sm:text-sm">
                    <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs"
                    role="alert">
                    <p class="font-bold">Periksa kembali input Anda:</p>
                    <ul class="mt-1 list-disc pl-5 text-xs">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Collapsible Quick-Start Banner for First-Time Buyers --}}
            @if ($accounts->isEmpty() && empty($currentProviderSaved))
                <details open class="group roblox-card overflow-hidden border-blue-300 bg-gradient-to-r from-blue-50 via-white to-sky-50">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-xs sm:px-5">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-xs font-extrabold text-white">1m</span>
                            <div class="min-w-0">
                                <p class="truncate font-extrabold text-blue-950 sm:text-sm">Panduan Cepat Setup Awal (Siap Jalan dalam 1 Menit)</p>
                                <p class="truncate text-[11px] text-slate-600">Hubungkan 1 API Key atau Akun Google CLI &amp; atur identitas kantor Anda.</p>
                            </div>
                        </div>
                        <span class="ka-chevron-box group-open:rotate-180">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </span>
                    </summary>
                    <div class="grid grid-cols-1 gap-3 border-t border-blue-100 px-4 py-3.5 text-xs sm:grid-cols-3 sm:px-5">
                        <div class="rounded-xl border border-blue-200/80 bg-white p-3 space-y-1.5">
                            <p class="font-extrabold text-blue-950">1. Hubungkan Engine AI</p>
                            <p class="text-[11px] leading-relaxed text-slate-600">Tempel API Key (Gemini / DeepSeek / Claude / OpenAI) atau klik <strong>Login Google (Browser)</strong> tanpa terminal.</p>
                            <button type="button" data-open-ai-setup-tab="main"
                                class="mt-1 inline-flex cursor-pointer items-center gap-1 rounded-lg bg-blue-600 px-3 py-1.5 text-[11px] font-extrabold text-white hover:bg-blue-700">
                                <span>Buka Setup Engine AI ↗</span>
                            </button>
                        </div>
                        <div class="rounded-xl border border-blue-200/80 bg-white p-3 space-y-1.5">
                            <p class="font-extrabold text-blue-950">2. Ganti Nama Kantor &amp; Password</p>
                            <p class="text-[11px] leading-relaxed text-slate-600">Ubah nama brand kantor, nama panggilan Bos, email login, serta password admin bawaan dalam 1 klik.</p>
                            <button type="button" data-open-ai-setup-tab="brand"
                                class="mt-1 inline-flex cursor-pointer items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 text-[11px] font-extrabold text-blue-800 hover:bg-blue-100">
                                <span>Atur Profil &amp; White-Label ↗</span>
                            </button>
                        </div>
                        <div class="rounded-xl border border-blue-200/80 bg-white p-3 space-y-1.5">
                            <p class="font-extrabold text-blue-950">3. Kirim Perintah Pertama</p>
                            <p class="text-[11px] leading-relaxed text-slate-600">Gunakan <strong>Lantai 1</strong> untuk buat Web/APK/Game lengkap, atau <strong>Lantai 2</strong> untuk produksi Video Studio 9:16.</p>
                            <button type="button" data-open-modal="{{ $isFloorTwo ? 'ugc-campaign-modal' : 'new-project-modal' }}"
                                class="mt-1 inline-flex cursor-pointer items-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-[11px] font-extrabold text-emerald-800 hover:bg-emerald-600 hover:text-white">
                                <span>+ Buat Proyek Pertama</span>
                            </button>
                        </div>
                    </div>
                </details>
            @endif

            {{-- MAIN WORKSPACE: 3D Virtual Office + Real-Time Activity Log --}}
            <section id="sec-kantor" class="scroll-mt-4 grid grid-cols-1 gap-5 lg:grid-cols-12">
                {{-- 3D Kantor AI Stage --}}
                <div id="kantor-3d-stage"
                    class="roblox-card flex min-w-0 flex-col overflow-hidden border-blue-200/90 bg-white lg:col-span-7 lg:h-[560px] xl:col-span-8 xl:h-[610px]">
                    <div
                        class="flex flex-nowrap items-center justify-between gap-2 border-b border-blue-100 bg-white px-2.5 py-2 sm:px-4 sm:py-2.5">
                        <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-2.5">
                            <div
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-white sm:h-8 sm:w-8">
                                <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                </svg>
                            </div>
                            <div class="kantor-fs-hide-mobile min-w-0 leading-tight">
                                <h2 class="truncate text-xs font-extrabold tracking-tight text-blue-950 sm:text-sm">
                                    {{ $isFloorTwo ? 'Lantai 2 • Studio 3D' : 'Lantai 1 • Kantor 3D' }}
                                </h2>
                                <p class="hidden truncate text-[10px] font-medium text-slate-500 sm:block">
                                    {{ $isFloorTwo ? 'Studio Creator Ring-Light & Editing Desk' : 'Putar / geser bebas • Klik karyawan untuk detail' }}
                                </p>
                            </div>
                            @if ($activeProject)
                                <span id="kantor-fs-project-chip"
                                    class="kantor-fs-only hidden min-w-0 flex-1 items-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2 py-1 text-[11px] font-bold text-blue-900 sm:flex-initial sm:max-w-[240px] sm:px-2.5">
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-blue-600"></span>
                                    <span class="truncate">{{ $activeProject->name }}</span>
                                </span>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-1 sm:gap-1.5">
                            <span
                                class="inline-flex h-7 shrink-0 items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2 text-[10px] font-bold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 sm:h-8 sm:px-2.5 sm:text-[11px]">
                                <span class="relative flex h-1.5 w-1.5">
                                    <span
                                        class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                </span>
                                <span>Live</span>
                            </span>
                            <button type="button" id="btn-toggle-bubbles" aria-pressed="false"
                                aria-label="Balon Ucapan"
                                title="Tampilkan / sembunyikan balon ucapan karyawan"
                                class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5">
                                <svg class="h-3.5 w-3.5 shrink-0 sm:h-3 sm:w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                                </svg>
                                <span class="hidden sm:inline" data-bubble-label>Balon</span>
                            </button>
                            <button type="button" id="btn-toggle-nav-mode"
                                aria-label="Mode Putar atau Geser"
                                title="Ganti mode sentuh/klik: Putar vs Geser"
                                class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-blue-200 bg-white text-[11px] font-bold text-blue-700 transition hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-800 dark:text-sky-300 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5">
                                <svg class="h-3.5 w-3.5 shrink-0 sm:h-3 sm:w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                </svg>
                                <span class="hidden sm:inline" data-nav-mode-label>Putar</span>
                            </button>
                            <button type="button" id="btn-reset-camera"
                                aria-label="Reset Kamera"
                                title="Reset posisi kamera Kantor 3D"
                                class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-[11px] font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5">
                                <svg class="h-3.5 w-3.5 shrink-0 sm:h-3 sm:w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3" />
                                </svg>
                                <span class="hidden sm:inline">Reset</span>
                            </button>
                            <button type="button" id="btn-fullscreen-office" aria-pressed="false"
                                aria-label="Layar Penuh Kantor 3D"
                                title="Perbesar Kantor 3D menjadi Layar Penuh (Pintasan: F / Esc)"
                                class="inline-flex h-7 w-7 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-blue-600 text-[11px] font-bold text-white transition hover:bg-blue-700 sm:h-8 sm:w-auto sm:gap-1 sm:px-2.5">
                                <svg data-fs-expand class="h-3.5 w-3.5 shrink-0 sm:h-3 sm:w-3" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                                </svg>
                                <svg data-fs-compress class="hidden h-3.5 w-3.5 shrink-0 sm:h-3 sm:w-3" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25" />
                                </svg>
                                <span data-fullscreen-label class="hidden sm:inline">Layar Penuh</span>
                            </button>
                        </div>
                    </div>

                    <div class="relative h-[320px] w-full flex-1 touch-none bg-blue-100/60 sm:h-[440px] lg:h-auto"
                        id="kantor-3d-wrapper">
                        <canvas id="kantor-3d-canvas" class="block h-full w-full touch-none outline-none"></canvas>
                        <div id="kantor-3d-labels" class="pointer-events-none absolute inset-0 overflow-hidden"></div>

                        {{-- Floating Top-Left Actions (Hanya tampil di Mode Fullscreen) --}}
                        <div id="kantor-fs-actions"
                            class="kantor-fs-only pointer-events-auto absolute top-3 left-3 z-20 hidden items-center gap-1.5">
                            <button type="button" id="btn-fs-logs" aria-expanded="false"
                                aria-label="Log Real-Time"
                                title="Buka / tutup panel Obrolan Tim &amp; Log Live"
                                class="inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-lg border border-blue-200 bg-white/95 px-3 text-xs font-bold text-blue-800 backdrop-blur transition hover:bg-blue-50 dark:border-slate-700 dark:bg-slate-900/95 dark:text-sky-300">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12" />
                                </svg>
                                <span>Chat Tim</span>
                            </button>
                            <button type="button" id="btn-fs-new-project"
                                data-fs-open-project="{{ $isFloorTwo ? 'ugc-campaign-modal' : 'new-project-modal' }}"
                                aria-label="Tambah Proyek Baru"
                                title="Buat &amp; perintah proyek baru tanpa keluar layar penuh"
                                class="inline-flex h-8 cursor-pointer items-center gap-1 rounded-lg bg-emerald-600 px-2.5 text-xs font-bold text-white transition hover:bg-emerald-700">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Proyek</span>
                            </button>
                        </div>

                        {{-- Toast Notifikasi Cepat di Mode Fullscreen --}}
                        <div id="kantor-fs-toast"
                            class="pointer-events-none absolute top-3 left-1/2 z-40 hidden -translate-x-1/2 rounded-full bg-emerald-600 px-3.5 py-1.5 text-[11px] font-bold text-white"></div>

                        {{-- Floating Collapsible Team Chat Drawer (Mode Fullscreen) --}}
                        <div id="kantor-fs-log-drawer"
                            class="roblox-card pointer-events-auto absolute top-3.5 right-3.5 bottom-3.5 z-30 hidden w-[min(390px,92vw)] flex-col overflow-hidden border-blue-200 bg-white">
                            <div class="shrink-0 border-b border-blue-900/30 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-3 text-white">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-300"></span>
                                            <h3 class="truncate text-sm font-extrabold tracking-tight">Obrolan Tim &amp; Log Live</h3>
                                        </div>
                                        <p id="fs-log-project-subtitle" class="mt-0.5 truncate text-[11px] font-medium text-blue-100">
                                            {{ $activeProject ? $activeProject->name . ' • ' . $activeProject->status->labelForFloor((int) $activeProject->floor) : 'Menunggu perintah proyek baru' }}
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <span id="fs-pipeline-progress-badge"
                                            class="rounded-lg bg-white px-2.5 py-0.5 text-[11px] font-extrabold text-blue-800">
                                            {{ $progressPercent }}%
                                        </span>
                                        <button type="button" id="btn-close-fs-logs" aria-label="Tutup Panel Log"
                                            class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-white/15 text-white transition hover:bg-white hover:text-blue-800">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-blue-950/35">
                                    <div id="fs-pipeline-progress-bar"
                                        class="h-full rounded-full bg-gradient-to-r from-sky-300 via-cyan-200 to-white transition-all duration-500"
                                        style="width: {{ $progressPercent }}%"></div>
                                </div>
                            </div>
                            <div class="ka-chat-filterbar no-scrollbar flex shrink-0 items-center gap-1.5 overflow-x-auto border-b px-3.5 py-2">
                                <button type="button" data-log-filter="all"
                                    class="ka-filter-pill-active shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-bold transition">Semua</button>
                                <button type="button" data-log-filter="queue"
                                    class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition">Antrean</button>
                                <button type="button" data-log-filter="owner" data-owner-name-pill
                                    class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition">{{ $displayOwnerName }}</button>
                                @foreach ($employees as $emp)
                                    <button type="button" data-log-filter="{{ $emp->slug }}"
                                        class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition">{{ $emp->name }}</button>
                                @endforeach
                            </div>
                            <div id="kantor-fs-log-list" class="ka-chat-feed roblox-chat-scroll min-h-0 flex-1 space-y-2 overflow-y-auto p-3 text-xs"></div>
                        </div>

                        {{-- On-Screen Pan & Zoom Pad --}}
                        <div id="kantor-3d-controls-pad"
                            class="pointer-events-auto absolute right-2 bottom-2 z-20 flex origin-bottom-right scale-[0.80] flex-col items-end gap-1.5 transition-all duration-200 sm:right-3 sm:bottom-3 sm:scale-100">
                            <div
                                class="grid grid-cols-3 gap-1 rounded-xl border border-blue-200 bg-white/95 p-1 backdrop-blur">
                                <span></span>
                                <button type="button" data-pan="up" aria-label="Geser Atas"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-600 hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m4.5 15.75 7.5-7.5 7.5 7.5" />
                                    </svg>
                                </button>
                                <span></span>
                                <button type="button" data-pan="left" aria-label="Geser Kiri"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-600 hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 19.5 8.25 12l7.5-7.5" />
                                    </svg>
                                </button>
                                <button type="button" data-pan="down" aria-label="Geser Bawah"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-600 hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                                <button type="button" data-pan="right" aria-label="Geser Kanan"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-600 hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                    </svg>
                                </button>
                            </div>
                            <div
                                class="flex gap-1 rounded-xl border border-blue-200 bg-white/95 p-1 backdrop-blur">
                                <button type="button" data-zoom="in" aria-label="Perbesar"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-blue-600 text-white transition hover:bg-blue-700">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                </button>
                                <button type="button" data-zoom="out" aria-label="Perkecil"
                                    class="flex h-7 w-7 cursor-pointer items-center justify-center rounded-lg bg-blue-50 text-blue-700 transition hover:bg-blue-600 hover:text-white">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Live Team Chat & Pipeline Progress Panel (Balanced Mobile Height + Full Light & Dark Mode) --}}
                <aside id="sec-log"
                    class="roblox-card flex h-[490px] min-w-0 flex-col overflow-hidden border-blue-200/90 bg-white text-slate-800 sm:h-[520px] lg:col-span-5 lg:h-[560px] lg:max-h-none xl:col-span-4 xl:h-[610px]">
                    <div class="shrink-0 border-b border-blue-900/30 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-3.5 py-2.5 text-white sm:px-4 sm:py-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="h-2 w-2 animate-pulse rounded-full bg-emerald-300"></span>
                                    <h2 class="text-sm font-extrabold tracking-tight">Obrolan Tim &amp; Log Live</h2>
                                </div>
                                <p id="log-project-subtitle" class="mt-0.5 truncate text-[11px] font-medium text-blue-100">
                                    {{ $activeProject ? $activeProject->name . ' • ' . $activeProject->status->labelForFloor((int) $activeProject->floor) : 'Menunggu perintah proyek baru' }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                @php
                                    $actionMode = $officePayload['active_project']['action_mode'] ?? 'none';
                                @endphp
                                <form id="pipeline-resume-form" method="POST"
                                    data-confirm-action="resume"
                                    data-project-name="{{ $activeProject?->name ?? 'Proyek Aktif' }}"
                                    action="{{ $activeProject ? route('projects.resume', $activeProject) : '#' }}"
                                    class="{{ $actionMode === 'resume' ? '' : 'hidden' }}">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-emerald-500 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-emerald-400"
                                        title="Lanjutkan perbaikan & audit sampai aman">
                                        <span>Lanjutkan</span>
                                    </button>
                                </form>
                                <form id="pipeline-stop-form" method="POST"
                                    data-confirm-action="stop"
                                    data-project-name="{{ $activeProject?->name ?? 'Proyek Aktif' }}"
                                    action="{{ $activeProject ? route('projects.stop', $activeProject) : '#' }}"
                                    class="{{ $actionMode === 'stop' ? '' : 'hidden' }}">
                                    @csrf
                                    <button type="submit"
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-rose-500 px-2.5 py-1 text-[11px] font-bold text-white transition hover:bg-rose-400"
                                        title="Hentikan pekerjaan proyek yang sedang berjalan">
                                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20">
                                            <rect x="5" y="5" width="10" height="10" rx="1.5" />
                                        </svg>
                                        <span>Hentikan</span>
                                    </button>
                                </form>
                                <span id="pipeline-progress-badge"
                                    class="shrink-0 rounded-lg bg-white px-2.5 py-0.5 text-[11px] font-extrabold text-blue-800">
                                    {{ $progressPercent }}%
                                </span>
                            </div>
                        </div>

                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-blue-950/35">
                            <div id="pipeline-progress-bar"
                                class="h-full rounded-full bg-gradient-to-r from-sky-300 via-cyan-200 to-white transition-all duration-500"
                                style="width: {{ $progressPercent }}%"></div>
                        </div>
                    </div>

                    <div
                        class="ka-chat-filterbar no-scrollbar shrink-0 flex items-center gap-1.5 overflow-x-auto border-b px-3.5 py-2">
                        <button type="button" data-log-filter="all"
                            class="ka-filter-pill-active shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-bold transition">
                            Semua
                        </button>
                        <button type="button" data-log-filter="queue" id="btn-log-queue-tab"
                            class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition">
                            Antrean
                            ({{ $activeProject ? $activeProject->tasks->whereIn('status', [\App\Enums\TaskStatus::Running, \App\Enums\TaskStatus::Pending])->count() : 0 }})
                        </button>
                        <button type="button" data-log-filter="owner" data-owner-name-pill
                            class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition">
                            {{ $displayOwnerName }}
                        </button>
                        @foreach ($employees as $emp)
                            <button type="button" data-log-filter="{{ $emp->slug }}"
                                class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition">
                                {{ $emp->name }}
                            </button>
                        @endforeach
                    </div>

                    <div id="live-activity-log"
                        class="ka-chat-feed roblox-chat-scroll min-h-0 flex-1 space-y-2 overflow-y-auto p-3 text-xs sm:p-3.5"></div>
                </aside>
            </section>

            {{-- FOLDER PROYEK KLIEN / STUDIO LANTAI 2 --}}
            <section id="sec-daftar-proyek"
                class="roblox-card overflow-hidden border-blue-300/90 bg-white">
                <div
                    class="flex flex-col gap-3 border-b border-blue-100 bg-white px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
                    @if ($isFloorTwo)
                        @php
                            $batchSizeVal = (int) ($floor2Settings['autopilot_batch_size'] ?? 1);
                            $batchesPerDayVal = (int) ($floor2Settings['autopilot_batches_per_day'] ?? 1);
                            $schedTime = $floor2Settings['autopilot_run_time'] ?? '09:00';
                            $schedSummary = "{$batchSizeVal}×{$batchesPerDayVal}/hari • {$schedTime} WIB";
                            $isAutoOn = (bool) ($floor2Settings['autopilot_enabled'] ?? false);
                            $isWebhookOn = (bool) ($floor2Settings['auto_upload_enabled'] ?? false);
                        @endphp
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <h2 class="text-sm font-extrabold text-blue-950 sm:text-base">Produksi Konten, Animasi &amp; Desain (Lantai 2)</h2>
                                <span class="rounded-md border border-blue-200 bg-blue-50 px-2 py-0.5 text-[10.5px] font-bold text-blue-700">
                                    Hari Ini: {{ $todayUgcCount ?? 0 }} Konten
                                </span>
                                <span class="rounded-md border px-2 py-0.5 text-[10.5px] font-bold {{ $isAutoOn ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-slate-200 bg-slate-100 text-slate-600' }}">
                                    {{ $isAutoOn ? 'Autopilot ON' : 'Autopilot OFF' }} • {{ $batchSizeVal }} Konten/Hari ({{ $schedTime }} WIB)
                                </span>
                                <span class="rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-[10.5px] font-bold text-sky-700">
                                    {{ $isWebhookOn ? 'Webhook Aktif' : 'Manual Upload' }}
                                </span>
                            </div>
                            <p class="text-xs leading-relaxed text-slate-600">
                                Riset ide konten viral, penulisan naskah, render video Studio 9:16 &amp; animasi 2D/3D + suara Indonesia, QC frame/audio, hingga paket siap posting.
                            </p>
                        </div>
                        @php
                            $hasAnyActiveFloor2 = $recentProjects->contains(fn ($p): bool => ! in_array($p->status, [\App\Enums\ProjectStatus::Completed, \App\Enums\ProjectStatus::ReadyForReview, \App\Enums\ProjectStatus::Failed], true));
                        @endphp
                        <div class="flex w-full shrink-0 items-center justify-between gap-2 sm:w-auto sm:justify-end">
                            <div class="ka-toolbar-tray">
                                @if ($hasAnyActiveFloor2)
                                    <form method="POST" action="{{ route('projects.stop-all') }}"
                                        data-confirm-action="stop-all"
                                        data-floor-label="Lantai 2 • Studio Konten"
                                        class="inline-flex">
                                        @csrf
                                        <input type="hidden" name="floor" value="2">
                                        <button type="submit"
                                            data-ka-tip="Hentikan Semua"
                                            aria-label="Hentikan Semua"
                                            class="ka-icon-btn ka-icon-btn-danger">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <rect x="4" y="4" width="12" height="12" rx="2" />
                                            </svg>
                                            <span class="sr-only">Hentikan Semua</span>
                                        </button>
                                    </form>
                                @endif
                                <button type="button" data-open-modal="floor2-settings-modal"
                                    data-ka-tip="Atur Otomasi &amp; Jadwal"
                                    aria-label="Atur Otomasi"
                                    class="ka-icon-btn">
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75" />
                                    </svg>
                                    <span class="sr-only">Atur Otomasi</span>
                                </button>
                                <button type="button" data-open-modal="floor2-upload-modal"
                                    data-ka-tip="Atur Upload &amp; Repliz"
                                    aria-label="Atur Upload"
                                    class="ka-icon-btn">
                                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                    </svg>
                                    <span class="sr-only">Atur Upload</span>
                                </button>
                                <form method="POST" action="{{ route('floor2.autopilot.run') }}" class="inline-flex">
                                    @csrf
                                    <button type="submit"
                                        data-ka-tip="Generate Batch Sekarang"
                                        aria-label="Generate Sekarang"
                                        class="ka-icon-btn ka-icon-btn-play">
                                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                                        </svg>
                                        <span class="sr-only">Generate Sekarang</span>
                                    </button>
                                </form>
                            </div>
                            <button type="button" data-open-modal="ugc-campaign-modal"
                                class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-4 text-xs font-extrabold text-white transition hover:bg-blue-700 sm:flex-none">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span class="truncate">Perintah Studio</span>
                            </button>
                        </div>
                    @else
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-extrabold text-blue-950">Daftar Proyek Klien</h2>
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-800">
                                    {{ $recentProjects->count() }} Proyek
                                </span>
                            </div>
                            <p class="text-xs text-slate-600">
                                Tampilan ringkas menampilkan 4 proyek terbaru agar rapi. Gunakan cari/filter atau klik
                                tampilkan lainnya bila perlu.
                            </p>
                        </div>
                        @php
                            $hasAnyActiveFloor1 = $recentProjects->contains(fn ($p): bool => ! in_array($p->status, [\App\Enums\ProjectStatus::Completed, \App\Enums\ProjectStatus::ReadyForReview, \App\Enums\ProjectStatus::Failed], true));
                        @endphp
                        <div class="flex w-full shrink-0 items-center justify-between gap-2 sm:w-auto sm:justify-end">
                            @if ($hasAnyActiveFloor1)
                                <div class="ka-toolbar-tray">
                                    <form method="POST" action="{{ route('projects.stop-all') }}"
                                        data-confirm-action="stop-all"
                                        data-floor-label="Lantai 1 • Software House"
                                        class="inline-flex">
                                        @csrf
                                        <input type="hidden" name="floor" value="1">
                                        <button type="submit"
                                            data-ka-tip="Hentikan Semua"
                                            aria-label="Hentikan Semua"
                                            class="ka-icon-btn ka-icon-btn-danger">
                                            <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                <rect x="4" y="4" width="12" height="12" rx="2" />
                                            </svg>
                                            <span class="sr-only">Hentikan Semua</span>
                                        </button>
                                    </form>
                                </div>
                            @endif
                            <button type="button" data-open-modal="new-project-modal"
                                class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-4 text-xs font-extrabold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700 sm:flex-none">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah Proyek Baru</span>
                            </button>
                        </div>
                    @endif
                </div>

                @if ($recentProjects->isNotEmpty())
                    <div
                        class="flex flex-col gap-2.5 border-b border-blue-100/80 bg-slate-50/70 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <div class="relative w-full sm:max-w-xs">
                            <input type="search" id="project-search-input" placeholder="Cari nama proyek..."
                                style="padding-left: 2.35rem;"
                                class="h-9 w-full rounded-xl border border-blue-200 bg-white pr-3 pl-9 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                            <svg class="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-slate-400" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </div>
                        <div class="no-scrollbar flex items-center gap-1.5 overflow-x-auto text-[11px] font-bold">
                            <button type="button" data-project-filter="all"
                                class="ka-filter-pill-active shrink-0 cursor-pointer rounded-lg px-3 py-1 text-white transition">Semua</button>
                            <button type="button" data-project-filter="active"
                                class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-3 py-1 transition">Berjalan</button>
                            <button type="button" data-project-filter="done"
                                class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-3 py-1 transition">Selesai</button>
                            <button type="button" data-project-filter="failed"
                                class="ka-filter-pill shrink-0 cursor-pointer rounded-lg px-3 py-1 transition">Gagal</button>
                        </div>
                    </div>
                @endif

                <div class="p-4 sm:p-5">
                    @if ($recentProjects->isEmpty())
                        <div class="rounded-2xl border border-dashed border-blue-200 bg-blue-50/40 p-8 text-center">
                            <p class="text-sm font-bold text-blue-950">
                                {{ $isFloorTwo ? 'Belum ada produksi Konten & Video Lantai 2' : 'Belum ada folder proyek' }}
                            </p>
                            <p class="mt-1 text-xs text-slate-600">
                                @if ($isFloorTwo)
                                    Klik <strong>Kirim Perintah Manual Studio</strong> untuk memberi brief spesifik, atau klik
                                    <strong>Generate Sekarang</strong> agar Raka mencari produk &amp; ide otomatis.
                                @else
                                    Klik tombol <strong>Tambah Proyek Baru</strong> di atas untuk menugaskan tim Kantorku Ai.
                                @endif
                            </p>
                        </div>
                    @else
                        <div id="project-cards-grid" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @foreach ($recentProjects as $proj)
                                        @php
                                            $isCurrent = $activeProject && $activeProject->id === $proj->id;
                                            $projTotal = max(1, (int) ($proj->tasks_count ?? 0));
                                            $projDone = (int) ($proj->passed_tasks_count ?? 0);
                                            $projPercent = (int) round(($projDone / $projTotal) * 100);
                                            $projGroup = match ($proj->status) {
                                                \App\Enums\ProjectStatus::Completed, \App\Enums\ProjectStatus::ReadyForReview => 'done',
                                                \App\Enums\ProjectStatus::Failed => 'failed',
                                                default => 'active',
                                            };
                                        @endphp
                                        <article data-project-card data-project-card-id="{{ $proj->id }}" data-project-idx="{{ $loop->index }}"
                                            data-project-name="{{ strtolower($proj->name) }}" data-project-status-group="{{ $projGroup }}"
                                            class="group relative pt-3 {{ $loop->index >= 4 ? 'hidden' : '' }}">
                                            {{-- Folder Top Tab --}}
                                            <div
                                                class="ml-3 flex w-36 items-center gap-1.5 rounded-t-xl border border-b-0 px-3 py-1 text-[10px] font-extrabold uppercase tracking-wider {{ $isCurrent ? 'border-blue-500 bg-blue-600 text-white' : 'border-blue-200 bg-blue-100/80 text-blue-800' }}">
                                                <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M2 6a2 2 0 012-2h4l2 2h6a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z" />
                                                </svg>
                                                <span class="truncate">{{ $isCurrent ? 'Folder Aktif' : 'Folder Proyek' }}</span>
                                            </div>

                                            {{-- Folder Body --}}
                                            <div
                                                class="roblox-card flex flex-col justify-between rounded-tl-none border p-4 transition {{ $isCurrent ? 'border-blue-400 bg-blue-50/40' : 'border-blue-200/80 bg-white hover:border-blue-300' }}">
                                                <div role="button" tabindex="0" data-open-folder="{{ route('projects.workspace', $proj) }}"
                                                    class="cursor-pointer text-left focus:outline-none">
                                                    <div class="flex items-start justify-between gap-2">
                                                        <div class="flex min-w-0 items-center gap-2.5">
                                                            <div
                                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600/10 text-blue-700 transition group-hover:bg-blue-600 group-hover:text-white">
                                                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                                    stroke-width="1.9">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                                                                </svg>
                                                            </div>
                                                            <div class="min-w-0">
                                                                <h3
                                                                    class="truncate text-sm font-extrabold text-blue-950 group-hover:text-blue-700">
                                                                    {{ $proj->name }}
                                                                </h3>
                                                                <p class="truncate text-[11px] font-medium text-slate-500">
                                                                    @php
                                                                        $projCt = (string) ($proj->stack_config_json['content_type'] ?? 'video_ugc');
                                                                        $projSt = (string) ($proj->stack_config_json['ugc_style'] ?? '');
                                                                        $akMapCard = \App\Support\Floor2ContentCatalog::animationKitStyleMap();
                                                                        $akBadgeCard = ($proj->floor === 2 && $projCt === 'animation_kit' && isset($akMapCard[$projSt]))
                                                                            ? "[{$akMapCard[$projSt]['code']} · {$akMapCard[$projSt]['tag']}] "
                                                                            : '';
                                                                        $projCharCount = is_array($proj->stack_config_json['story_characters'] ?? null)
                                                                            ? count($proj->stack_config_json['story_characters'])
                                                                            : 0;
                                                                    @endphp
                                                                    {{ $proj->floor === 2
                                ? $akBadgeCard . \App\Support\Floor2ContentCatalog::shortContentLabel($projCt) . ($projCharCount > 0 ? " • {$projCharCount} Karakter" : '')
                                : $proj->target_type->label() }} •
                                                                    {{ $proj->updated_at?->diffForHumans() }}
                                                                </p>
                                                            </div>
                                                        </div>
                                                        <a href="{{ route('dashboard', ['floor' => $proj->floor, 'project' => $proj->id]) }}"
                                                            data-project-status-badge
                                                            onclick="event.stopPropagation();"
                                                            title="Klik untuk pantau proyek ini di Kantor 3D &amp; Log"
                                                            class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-extrabold transition {{ $isCurrent ? 'bg-blue-600 text-white' : 'bg-blue-100 text-blue-800 hover:bg-blue-200' }}">
                                                            {{ $proj->status->labelForFloor((int) $proj->floor) }}
                                                        </a>
                                                    </div>

                                                    <p class="mt-2 line-clamp-1 text-xs text-slate-600">{{ $proj->brief }}</p>

                                                    <div class="mt-3">
                                                        <div
                                                            class="mb-1 flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                                            <span>Progres ({{ $projDone }}/{{ $proj->tasks_count ?? 0 }} •
                                                                {{ $proj->revisions_count ?? 0 }} Revisi •
                                                                {{ $proj->audit_findings_count ?? 0 }} Temuan)</span>
                                                            <span data-project-progress-label class="text-blue-700">{{ $projPercent }}%</span>
                                                        </div>
                                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-blue-100">
                                                            <div data-project-progress-bar class="h-full rounded-full bg-blue-600 transition-all duration-300" style="width: {{ $projPercent }}%">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="mt-4 space-y-2 border-t border-blue-100 pt-3">
                                                    <div class="flex items-center gap-1.5">
                                                        <button type="button" data-open-folder="{{ route('projects.workspace', $proj) }}"
                                                            class="inline-flex h-9 flex-1 cursor-pointer items-center justify-center gap-1.5 whitespace-nowrap rounded-xl bg-blue-600 px-3 text-xs font-extrabold text-white shadow-xs transition hover:bg-blue-700">
                                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                                                stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M3.75 9.776c.112-.017.227-.026.344-.026h15.812c.117 0 .232.009.344.026m-16.5 0a2.25 2.25 0 0 0-1.883 2.542l.857 6a2.25 2.25 0 0 0 2.227 1.932H19.05a2.25 2.25 0 0 0 2.227-1.932l.857-6a2.25 2.25 0 0 0-1.883-2.542m-16.5 0V6A2.25 2.25 0 0 1 6 3.75h3.879a1.5 1.5 0 0 1 1.06.44l2.122 2.12a1.5 1.5 0 0 0 1.06.44H18A2.25 2.25 0 0 1 20.25 9v.776" />
                                                            </svg>
                                                            <span>Buka Folder</span>
                                                        </button>
                                                        @php
                                                            $isStalledRevision = $proj->status === \App\Enums\ProjectStatus::NeedsRevision
                                                                && (int) ($proj->active_tasks_count ?? 0) === 0;
                                                        @endphp
                                                        @if ($proj->status === \App\Enums\ProjectStatus::Failed || $isStalledRevision)
                                                            <form method="POST" action="{{ route('projects.resume', $proj) }}"
                                                                data-confirm-action="resume"
                                                                data-project-name="{{ $proj->name }}"
                                                                class="flex-1">
                                                                @csrf
                                                                <button type="submit"
                                                                    class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1 whitespace-nowrap rounded-xl bg-emerald-600 px-3 text-xs font-extrabold text-white shadow-xs transition hover:bg-emerald-700">
                                                                    <span>Lanjutkan</span>
                                                                </button>
                                                            </form>
                                                        @elseif (
                                                                in_array($proj->status, [
                                                                    \App\Enums\ProjectStatus::Queued,
                                                                    \App\Enums\ProjectStatus::Planning,
                                                                    \App\Enums\ProjectStatus::Designing,
                                                                    \App\Enums\ProjectStatus::Building,
                                                                    \App\Enums\ProjectStatus::Auditing,
                                                                    \App\Enums\ProjectStatus::NeedsRevision,
                                                                ], true)
                                                            )
                                                            <form method="POST" action="{{ route('projects.stop', $proj) }}"
                                                                data-confirm-action="stop"
                                                                data-project-name="{{ $proj->name }}"
                                                                class="flex-1">
                                                                @csrf
                                                                <button type="submit"
                                                                    class="inline-flex h-9 w-full cursor-pointer items-center justify-center gap-1 whitespace-nowrap rounded-xl border border-rose-200 bg-rose-50 px-3 text-xs font-extrabold text-rose-700 transition hover:bg-rose-600 hover:text-white"
                                                                    title="Hentikan pekerjaan proyek ini">
                                                                    <svg class="h-3 w-3 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                                                        <rect x="5" y="5" width="10" height="10" rx="1.5" />
                                                                    </svg>
                                                                    <span>Hentikan</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                    <div class="flex items-center gap-1.5">
                                                        <button type="button" data-open-folder="{{ route('projects.workspace', $proj) }}"
                                                            data-folder-initial-tab="chat"
                                                            class="inline-flex h-9 flex-1 cursor-pointer items-center justify-center gap-1 whitespace-nowrap rounded-xl border border-indigo-200 bg-indigo-50 px-2.5 text-xs font-extrabold text-indigo-800 transition hover:bg-indigo-600 hover:text-white">
                                                            <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                                                stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                                                            </svg>
                                                            <span>Tanya AI</span>
                                                        </button>
                                                        <button type="button" data-open-revision-modal
                                                            data-revision-url="{{ route('projects.revisions.store', $proj) }}"
                                                            data-project-name="{{ $proj->name }}"
                                                            data-project-revision-next="{{ $proj->revision_count + 1 }}"
                                                            class="inline-flex h-9 flex-1 cursor-pointer items-center justify-center gap-1 whitespace-nowrap rounded-xl border border-amber-300 bg-amber-50 px-2.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100">
                                                            <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24"
                                                                stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Z" />
                                                            </svg>
                                                            <span>Revisi</span>
                                                        </button>
                                                        <button type="button" data-open-delete-modal
                                                            data-delete-url="{{ route('projects.destroy', $proj) }}"
                                                            data-project-name="{{ $proj->name }}"
                                                            data-project-floor="{{ (int) $proj->floor }}"
                                                            data-project-workspace="{{ $proj->workspace_path }}"
                                                            class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-rose-50/70 text-rose-600 transition hover:border-rose-500 hover:bg-rose-600 hover:text-white"
                                                            title="Hapus proyek &amp; workspace permanen"
                                                            aria-label="Hapus proyek {{ $proj->name }}">
                                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                                stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                            </svg>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </article>
                            @endforeach
                        </div>
                        <div id="project-filter-empty"
                            class="mt-3 hidden rounded-2xl border border-dashed border-blue-200 bg-blue-50/40 p-6 text-center text-xs text-slate-600">
                            Tidak ada proyek yang cocok dengan pencarian/filter ini.
                        </div>
                        @if ($recentProjects->count() > 4)
                            <div class="mt-4 flex justify-center">
                                <button type="button" id="btn-toggle-more-projects" data-expanded="false"
                                    data-hidden-count="{{ $recentProjects->count() - 4 }}"
                                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-2 text-xs font-extrabold text-blue-800 transition hover:bg-blue-600 hover:text-white">
                                    <span>Tampilkan Proyek Lainnya (+{{ $recentProjects->count() - 4 }} proyek)</span>
                                </button>
                            </div>
                        @endif
                    @endif
                </div>
            </section>

            {{-- TIM BOS & KARYAWAN AI SPESIALIS PER LANTAI --}}
            <section id="sec-tim" class="space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-blue-950">
                            Tim Bos &amp; {{ $employees->count() }} Karyawan AI Spesialis •
                            {{ $isFloorTwo ? 'Lantai 2 (Studio Konten & Animasi)' : 'Lantai 1 (Software House)' }}
                        </h2>
                        <p class="text-xs text-slate-600">
                            Pantau status aktif, SOP spesialis, serta ubah nama Bos &amp; karyawan sesuai kebutuhan.
                        </p>
                    </div>
                    <span class="rounded-full bg-blue-600 px-3 py-1 text-xs font-bold text-white shadow-xs">
                        1 Bos + {{ $employees->count() }} Spesialis Aktif
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
                    {{-- CARD BOS / OWNER KANTOR AI (HANYA NAMA YANG BISA DIGANTI) --}}
                    <article data-boss-card
                        class="roblox-card flex flex-col justify-between border-amber-300/80 bg-gradient-to-br from-blue-50/50 via-white to-amber-50/30 p-4 transition hover:border-blue-400">
                        <div>
                            <div class="mb-3 flex items-start justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-3">
                                    <div data-boss-avatar
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-extrabold text-amber-300 shadow-xs ring-2 ring-amber-300/60">
                                        {{ strtoupper(substr($displayOwnerName, 0, 2)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <h3 data-boss-name class="truncate text-sm font-extrabold text-slate-900">{{ $displayOwnerName }}</h3>
                                            <button type="button" data-toggle-boss-rename
                                                title="Ganti Nama Bos"
                                                class="inline-flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-blue-400 hover:bg-blue-50 hover:text-blue-700">
                                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                                </svg>
                                            </button>
                                        </div>
                                        <p class="text-xs font-semibold text-blue-700">Owner &amp; Director</p>
                                    </div>
                                </div>
                                <span data-boss-status-badge
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    Santai / Off
                                </span>
                            </div>

                            {{-- Inline Rename Form (Hanya Nama Bos) --}}
                            <form data-rename-boss-form method="POST" action="{{ route('team.boss.update') }}"
                                class="mb-3 hidden rounded-xl border border-blue-200 bg-white p-2.5 shadow-xs">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                                <label class="block text-[10px] font-extrabold uppercase tracking-wide text-slate-600">
                                    Nama Bos (Jabatan tetap Owner &amp; Director)
                                </label>
                                <div class="mt-1.5 flex items-center gap-1.5">
                                    <input type="text" name="name" value="{{ $displayOwnerName }}" required minlength="2" maxlength="50"
                                        class="h-8 min-w-0 flex-1 rounded-lg border border-blue-200 bg-slate-50 px-2.5 text-xs font-bold text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-none">
                                    <button type="submit"
                                        class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-blue-600 px-2.5 text-[11px] font-extrabold text-white hover:bg-blue-700">
                                        Simpan
                                    </button>
                                    <button type="button" data-cancel-boss-rename
                                        class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-bold text-slate-600 hover:bg-slate-100">
                                        Batal
                                    </button>
                                </div>
                                <p data-boss-rename-msg class="mt-1 hidden text-[10px] font-bold"></p>
                            </form>

                            <div class="mb-3 rounded-xl border border-amber-200/80 bg-amber-50/70 px-3 py-2">
                                <p class="truncate text-xs font-medium text-slate-800">
                                    Komando utama {{ $brandName }} &amp; persetujuan hasil proyek.
                                </p>
                            </div>

                            <ul class="space-y-1.5 text-xs text-slate-600">
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                    <span class="line-clamp-1">Memberi perintah proyek baru &amp; revisi kapan saja</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                    <span class="line-clamp-1">Memantau progres real-time, preview live &amp; chat tim</span>
                                </li>
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                                    <span class="line-clamp-1">Otorisasi deploy GitHub, build APK &amp; penyelesaian</span>
                                </li>
                            </ul>
                        </div>

                        <div class="mt-4 flex items-center border-t border-amber-200/60 pt-3">
                            <button type="button" data-toggle-boss-rename
                                class="min-h-[36px] w-full cursor-pointer rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-bold text-amber-200 shadow-xs transition hover:bg-blue-700 hover:text-white">
                                Ganti Nama Bos
                            </button>
                        </div>
                    </article>

                    @foreach ($employees as $employee)
                        @php
                            $style = $roleStyles[$employee->slug] ?? $roleStyles['pm'];
                            $state = $employeeStates->get($employee->slug);
                            $statusKey = $state['status'] ?? 'idle';
                            $statusLabel = $state['status_label'] ?? 'Tidak Bekerja';
                            $activityText = \Illuminate\Support\Str::limit($state['activity'] ?? "Siap menerima perintah {$displayOwnerName}", 150);
                            $badgeClass = $statusBadgeStyles[$statusKey] ?? $statusBadgeStyles['idle'];
                            $checklist = $employee->checklist_json ?? [];
                        @endphp
                        <article data-employee-card="{{ $employee->slug }}"
                            class="roblox-card flex flex-col justify-between border-blue-200/70 bg-white p-4 transition hover:border-blue-400">
                            <div>
                                <div class="mb-3 flex items-start justify-between gap-2">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div data-employee-avatar="{{ $employee->slug }}"
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-sm font-extrabold shadow-xs {{ $style['avatar'] }}">
                                            {{ strtoupper(substr($employee->name, 0, 2)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <h3 data-employee-name="{{ $employee->slug }}" class="truncate text-sm font-extrabold text-slate-900">{{ $employee->name }}</h3>
                                                <button type="button" data-toggle-emp-rename="{{ $employee->slug }}"
                                                    title="Ganti Nama Karyawan"
                                                    class="inline-flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition hover:border-blue-400 hover:bg-blue-50 hover:text-blue-700">
                                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                                    </svg>
                                                </button>
                                            </div>
                                            <p class="truncate text-xs font-medium text-slate-500">{{ $employee->title }}</p>
                                        </div>
                                    </div>
                                    <span data-employee-status-badge="{{ $employee->slug }}"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold {{ $badgeClass }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $style['dot'] }}"></span>
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                {{-- Inline Rename Form (Hanya Nama Karyawan, Jabatan & SOP Tetap) --}}
                                <form data-rename-employee-form="{{ $employee->slug }}" method="POST"
                                    action="{{ route('team.employees.update', $employee) }}"
                                    class="mb-3 hidden rounded-xl border border-blue-200 bg-blue-50/40 p-2.5">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                                    <label class="block text-[10px] font-extrabold uppercase tracking-wide text-slate-600">
                                        Nama Karyawan (Jabatan {{ $employee->title }} &amp; SOP tidak berubah)
                                    </label>
                                    <div class="mt-1.5 flex items-center gap-1.5">
                                        <input type="text" name="name" value="{{ $employee->name }}" required minlength="2" maxlength="50"
                                            class="h-8 min-w-0 flex-1 rounded-lg border border-blue-200 bg-white px-2.5 text-xs font-bold text-slate-900 focus:border-blue-500 focus:outline-none">
                                        <button type="submit"
                                            class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-blue-600 px-2.5 text-[11px] font-extrabold text-white hover:bg-blue-700">
                                            Simpan
                                        </button>
                                        <button type="button" data-cancel-emp-rename="{{ $employee->slug }}"
                                            class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-bold text-slate-600 hover:bg-slate-100">
                                            Batal
                                        </button>
                                    </div>
                                    <p data-emp-rename-msg="{{ $employee->slug }}" class="mt-1 hidden text-[10px] font-bold"></p>
                                </form>

                                <div class="mb-3 rounded-xl border border-blue-100/80 bg-blue-50/50 px-3 py-2">
                                    <p data-employee-activity-text="{{ $employee->slug }}"
                                        class="truncate text-xs font-medium text-blue-950" title="{{ $activityText }}">
                                        {{ $activityText }}
                                    </p>
                                </div>

                                <ul class="space-y-1.5 text-xs text-slate-600">
                                    @foreach (array_slice($checklist, 0, 3) as $item)
                                        <li class="flex items-start gap-2">
                                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-blue-500"></span>
                                            <span class="line-clamp-1">{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="mt-4 flex items-center border-t border-slate-100 pt-3">
                                <button type="button" data-open-sop="{{ $employee->slug }}"
                                    class="min-h-[36px] w-full cursor-pointer rounded-xl bg-blue-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-blue-700">
                                    SOP ({{ count($checklist) }})
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        </main>

        {{-- Compact Phone-Only Bottom Navigation Bar --}}
        <nav
            class="fixed inset-x-0 bottom-0 z-30 border-t border-blue-200/80 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-lg shadow-blue-900/10 backdrop-blur-md sm:hidden">
            <div class="mx-auto flex h-14 max-w-md items-center justify-around px-2 text-[11px] font-bold">
                <a href="#sec-kantor" class="flex flex-1 flex-col items-center justify-center gap-0.5 py-1 text-blue-700 dark:text-sky-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                    </svg>
                    <span>Kantor 3D</span>
                </a>
                <a href="#sec-log"
                    class="flex flex-1 flex-col items-center justify-center gap-0.5 py-1 text-slate-500 hover:text-blue-700 dark:text-slate-400 dark:hover:text-sky-300">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 0 1 0 3.75H5.625a1.875 1.875 0 0 1 0-3.75Z" />
                    </svg>
                    <span>Log Live</span>
                </a>
                <a href="#sec-daftar-proyek"
                    class="flex flex-1 flex-col items-center justify-center gap-0.5 py-1 text-slate-500 hover:text-blue-700 dark:text-slate-400 dark:hover:text-sky-300">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                    </svg>
                    <span>Proyek</span>
                </a>
                <a href="#sec-tim"
                    class="flex flex-1 flex-col items-center justify-center gap-0.5 py-1 text-slate-500 hover:text-blue-700 dark:text-slate-400 dark:hover:text-sky-300">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                    </svg>
                    <span>Tim AI</span>
                </a>
            </div>
        </nav>
    </div>

    {{-- MODAL 1: COMPACT PERINTAH PROYEK BARU (LANTAI 1 — RAPAT & PAS TANPA RUANG KOSONG) --}}
    @if (!$isFloorTwo)
        <dialog id="new-project-modal" data-auto-open="{{ $hasProjectFormErrors ? 'true' : 'false' }}"
            class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
            <div
                class="shrink-0 flex items-center justify-between gap-2 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-extrabold">Tambah Proyek Baru (Lantai 1)</h3>
                    <p class="line-clamp-2 text-[11px] leading-snug text-blue-100 sm:truncate">Isi kebutuhan proyek, pilih target &amp; stack, lalu tugaskan tim AI.</p>
                </div>
                <button type="button" data-close-modal="new-project-modal"
                    class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 hover:bg-white hover:text-blue-800">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    <span>Tutup</span>
                </button>
            </div>

            <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data"
                class="ka-modal-form text-xs">
                @csrf

                <div class="ka-modal-scroll space-y-3 p-4">
                    <div>
                        <label for="project-name" class="mb-1 block text-[11px] font-bold text-blue-950">Nama Proyek Klien <span class="text-rose-500">*</span></label>
                        <input id="project-name" name="name" type="text" required value="{{ old('name') }}"
                            placeholder="Contoh: Sistem Booking & Kasir Klinik Gigi"
                            class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="project-target" class="mb-1 block text-[11px] font-bold text-blue-950">Platform Target Utama</label>
                            <select id="project-target" name="target_type" data-branded-select
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-blue-600 focus:outline-none">
                                <option value="web_only" @selected(old('target_type', 'web_only') === 'web_only')>Website (Frontend &amp; Admin)</option>
                                <option value="web_frontend_only" @selected(old('target_type') === 'web_frontend_only')>Website Only (Landing / Frontend Saja)</option>
                                <option value="fullstack_web_mobile" @selected(old('target_type') === 'fullstack_web_mobile')>Fullstack Website + Mobile App</option>
                                <option value="mobile_only" @selected(old('target_type') === 'mobile_only')>Mobile App Only (Tanpa Web Admin)</option>
                                <option value="game" @selected(old('target_type') === 'game')>Game 2D / 3D Interaktif (Browser Web / Mobile APK)</option>
                            </select>
                        </div>

                        <div>
                            <label for="project-database" class="mb-1 block text-[11px] font-bold text-blue-950">Database Proyek</label>
                            <select id="project-database" name="database_engine" data-branded-select
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-blue-600 focus:outline-none">
                                <option value="sqlite" @selected(old('database_engine', 'sqlite') === 'sqlite')>SQLite (Server DB • Siap Jalan Lokal)</option>
                                <option value="local_device" @selected(old('database_engine') === 'local_device')>Offline Lokal — Memori HP / Perangkat</option>
                                <option value="mysql" @selected(old('database_engine') === 'mysql')>MySQL</option>
                                <option value="mariadb" @selected(old('database_engine') === 'mariadb')>MariaDB</option>
                                <option value="postgresql" @selected(old('database_engine') === 'postgresql')>PostgreSQL</option>
                                <option value="firebase" @selected(old('database_engine') === 'firebase')>Firebase (Firestore / Auth / Storage)</option>
                                <option value="supabase" @selected(old('database_engine') === 'supabase')>Supabase (Cloud PostgreSQL + Auth)</option>
                                <option value="none" @selected(old('database_engine') === 'none')>Tanpa Database / Offline Statis Only</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="project-stack" class="mb-1 block text-[11px] font-bold text-blue-950">Stack Teknologi, Backend &amp; Bahasa</label>
                        <select id="project-stack" name="stack_preset" data-branded-select
                            class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs transition focus:border-blue-600 focus:outline-none">
                                <optgroup label="Website (Berbagai Bahasa & Framework)" data-target-group="web_only">
                                    <option value="laravel_tailwind" @selected(old('stack_preset', 'laravel_tailwind') === 'laravel_tailwind')>Laravel + Blade + Tailwind CSS</option>
                                    <option value="laravel_react" @selected(old('stack_preset') === 'laravel_react')>Laravel + React (Inertia / Vite)</option>
                                    <option value="laravel_vue" @selected(old('stack_preset') === 'laravel_vue')>Laravel + Vue 3 (Inertia / Vite)</option>
                                    <option value="nextjs_tailwind" @selected(old('stack_preset') === 'nextjs_tailwind')>Next.js + TypeScript + Tailwind</option>
                                    <option value="react_vite" @selected(old('stack_preset') === 'react_vite')>React + Vite + Tailwind (SPA)</option>
                                    <option value="node_react" @selected(old('stack_preset') === 'node_react')>Node.js (Express/Nest) + React</option>
                                    <option value="php_native" @selected(old('stack_preset') === 'php_native')>PHP Native + MySQL + Tailwind</option>
                                    <option value="html_css_js" @selected(old('stack_preset') === 'html_css_js')>HTML5 + CSS + Vanilla JS (Landing Page)</option>
                                    <option value="python_fastapi" @selected(old('stack_preset') === 'python_fastapi')>Python (FastAPI / Django) + Tailwind</option>
                                    <option value="go_react" @selected(old('stack_preset') === 'go_react')>Go (Gin / Fiber) + React + Tailwind</option>
                                </optgroup>
                                <optgroup label="Fullstack Web + Mobile App" data-target-group="fullstack_web_mobile">
                                    <option value="laravel_flutter" @selected(old('stack_preset') === 'laravel_flutter')>Laravel Web + API + Flutter Mobile</option>
                                    <option value="nextjs_flutter" @selected(old('stack_preset') === 'nextjs_flutter')>Next.js Web + API + Flutter Mobile</option>
                                    <option value="node_flutter" @selected(old('stack_preset') === 'node_flutter')>Node.js (Express/Nest) + React Web + Flutter Mobile</option>
                                    <option value="golang_flutter" @selected(old('stack_preset') === 'golang_flutter')>Go (Gin/Fiber) + React Web + Flutter Mobile</option>
                                    <option value="python_flutter" @selected(old('stack_preset') === 'python_flutter')>Python (FastAPI) + React Web + Flutter Mobile</option>
                                    <option value="firebase_flutter" @selected(old('stack_preset') === 'firebase_flutter')>Next.js/React Web + Firebase/Supabase + Flutter</option>
                                    <option value="laravel_expo" @selected(old('stack_preset') === 'laravel_expo')>Laravel Web + API + Expo React Native</option>
                                    <option value="nextjs_expo" @selected(old('stack_preset') === 'nextjs_expo')>Next.js Web + API + Expo React Native</option>
                                    <option value="node_expo" @selected(old('stack_preset') === 'node_expo')>Node.js + React Web + Expo React Native</option>
                                </optgroup>
                                <optgroup label="Mobile App Only (Tanpa Web Admin)" data-target-group="mobile_only">
                                    <option value="flutter_only" @selected(old('stack_preset') === 'flutter_only')>Flutter Standalone (Android/iOS Lokal Tanpa Server)</option>
                                    <option value="expo_only" @selected(old('stack_preset') === 'expo_only')>Expo React Native Standalone (Tanpa Server)</option>
                                    <option value="flutter_laravel" @selected(old('stack_preset') === 'flutter_laravel')>Flutter (Android/iOS) + Laravel REST API (JSON Only)</option>
                                    <option value="flutter_node" @selected(old('stack_preset') === 'flutter_node')>Flutter (Android/iOS) + Node.js REST API (JSON Only)</option>
                                    <option value="flutter_firebase" @selected(old('stack_preset') === 'flutter_firebase')>Flutter (Android/iOS) + Firebase / Supabase</option>
                                    <option value="expo_laravel" @selected(old('stack_preset') === 'expo_laravel')>Expo React Native + Laravel REST API (JSON Only)</option>
                                    <option value="expo_node" @selected(old('stack_preset') === 'expo_node')>Expo React Native + Node.js REST API (JSON Only)</option>
                                </optgroup>
                                <optgroup label="Game Studio 2D &amp; 3D (Browser Web / Mobile APK)" data-target-group="game">
                                    <option value="phaser_2d" @selected(old('stack_preset') === 'phaser_2d')>Phaser 3 / PixiJS 2D Web Game (Browser Online / Offline)</option>
                                    <option value="threejs_3d" @selected(old('stack_preset') === 'threejs_3d')>Three.js 3D WebGL Game (Browser Online / Offline)</option>
                                    <option value="html5_canvas_game" @selected(old('stack_preset') === 'html5_canvas_game')>HTML5 Canvas 2D Web Game (Browser Online / Statis)</option>
                                    <option value="flutter_flame" @selected(old('stack_preset') === 'flutter_flame')>Flutter Flame Mobile Game Only (APK • Memori HP / Tanpa Web Admin)</option>
                                    <option value="flutter_flame_api" @selected(old('stack_preset') === 'flutter_flame_api')>Flutter Flame Mobile Game + REST API / Admin Online</option>
                                    <option value="web_flutter_game" @selected(old('stack_preset') === 'web_flutter_game')>Fullstack Web Game Browser + Mobile Game APK (Online)</option>
                                </optgroup>
                            </select>
                    </div>

                    <div>
                        <label for="project-brief" class="mb-1 block text-[11px] font-bold text-blue-950">Perintah / Detail Kebutuhan Klien <span class="text-rose-500">*</span></label>
                        <textarea id="project-brief" name="brief" rows="3" required
                            placeholder="Tuliskan alur fitur utama, role pengguna, warna tema, dan target hasil secara jelas..."
                            class="w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs leading-relaxed text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">{{ old('brief') }}</textarea>
                    </div>

                    <div>
                        <span class="mb-1 block text-[11px] font-bold text-blue-950">Upload Referensi PDF / Word / Gambar <span class="font-normal text-slate-500">(Opsional)</span></span>
                        <label for="project-attachments"
                            class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-blue-300 bg-blue-50/40 px-3 py-2.5 text-center transition hover:border-blue-600 hover:bg-blue-50">
                            <span class="font-bold text-blue-700">+ Pilih file PDF, .doc/.docx, atau gambar (Maks. 25 File @ 10MB)</span>
                            <input id="project-attachments" name="attachments[]" type="file" multiple
                                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" data-file-preview="project-file-list"
                                class="sr-only">
                        </label>
                        <ul id="project-file-list" class="mt-1.5 space-y-1 text-slate-600"></ul>
                    </div>
                </div>

                <div class="ka-modal-footer flex items-center justify-end gap-2 px-4 py-2.5">
                    <button type="button" data-close-modal="new-project-modal"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-blue-200 bg-slate-50 px-4 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-5 text-xs font-extrabold text-white shadow-md shadow-blue-600/25 transition hover:bg-blue-700 sm:flex-none">
                        <span>Kirim Perintah ke Tim {{ $brandName }}</span>
                    </button>
                </div>
            </form>
        </dialog>
    @endif

    {{-- MODAL 2: COMPACT KIRIM REVISI KLIEN (AUTO / MULTI-EMPLOYEE) --}}
    <dialog id="revision-modal" data-auto-open="{{ $hasRevisionFormErrors && $activeProject ? 'true' : 'false' }}"
        class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
        <div
            class="shrink-0 flex items-center justify-between gap-2 bg-gradient-to-r from-blue-800 via-blue-700 to-sky-600 px-4 py-2.5 text-white">
            <div class="min-w-0">
                <h3 id="revision-modal-title" class="truncate text-sm font-extrabold">
                    Revisi Klien{{ $activeProject ? ' — ' . $activeProject->name : '' }}
                </h3>
                <p id="revision-modal-subtitle" class="text-[11px] text-blue-100">
                    Revisi ke-#{{ $activeProject ? $activeProject->revision_count + 1 : 1 }}
                </p>
            </div>
            <button type="button" data-close-modal="revision-modal"
                class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 hover:bg-white hover:text-blue-800">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
                <span>Tutup</span>
            </button>
        </div>

            <form id="revision-modal-form" method="POST"
                action="{{ $activeProject ? route('projects.revisions.store', $activeProject) : '#' }}"
                enctype="multipart/form-data" class="ka-modal-form text-xs">
                @csrf
                <div class="ka-modal-scroll space-y-3 p-3.5 sm:p-4">

                <div class="space-y-2">
                    <label class="block font-bold text-blue-950">Tugaskan Revisi Ke (Bisa Otomatis atau Pilih &gt;1
                        Tim)</label>

                    <label
                        class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-blue-200 bg-blue-50/70 p-2.5 transition hover:border-blue-400">
                        <input type="radio" id="revision-mode-auto" name="revision_mode" value="auto" checked
                            class="mt-0.5 h-4 w-4 accent-blue-600">
                        <div class="min-w-0 leading-snug">
                            <p class="font-extrabold text-blue-950">Otomatis / Bingung Pilih Siapa?</p>
                            <p class="text-[11px] text-slate-600">
                                {{ $isFloorTwo
        ? 'Tim Lantai 2 (Raka → Sinta → Dito → Tari Reviewer → Nadia QC) otomatis kerjakan perbaikan berurutan.'
        : 'Iyan (PM) analisa dulu, lalu tim terkait + Adi (QA) otomatis kerjakan berurutan.' }}
                            </p>
                        </div>
                    </label>

                    <label
                        class="flex cursor-pointer items-center gap-2 rounded-xl border border-blue-100 bg-white px-2.5 py-2 transition hover:border-blue-300">
                        <input type="radio" id="revision-mode-manual" name="revision_mode" value="manual"
                            class="h-4 w-4 accent-blue-600">
                        <span class="font-bold text-slate-800">Pilih Karyawan Spesifik (bisa centang lebih dari 1)</span>
                    </label>

                    <div id="revision-multi-team" class="grid grid-cols-2 gap-2">
                        @foreach ($employees as $emp)
                            @php
                                $shortMap = [
                                    'pm' => 'PM',
                                    'uiux' => 'UI/UX',
                                    'backend' => 'Web/API',
                                    'mobile' => 'Mobile',
                                    'qa' => 'QA',
                                    'security' => 'Security',
                                    'ugc_strategist' => 'Riset',
                                    'ugc_script' => 'Script',
                                    'ugc_producer' => 'Video',
                                    'ugc_reviewer' => 'Review',
                                    'ugc_qc' => 'QC',
                                ];
                                $roleShort = $shortMap[$emp->slug] ?? $emp->slug;
                            @endphp
                            <label
                                class="flex min-w-0 cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-2.5 py-2 text-[11px] font-bold text-slate-700 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-900">
                                <input type="checkbox" name="target_employee_slugs[]" value="{{ $emp->slug }}"
                                    data-revision-emp-check class="h-3.5 w-3.5 shrink-0 rounded accent-blue-600">
                                <span data-revision-emp-name="{{ $emp->slug }}" class="truncate">{{ $emp->name }}</span>
                                <span
                                    class="ml-auto shrink-0 whitespace-nowrap rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold text-slate-500">{{ $roleShort }}</span>
                            </label>
                        @endforeach
                    </div>

                    <label id="revision-qa-wrap"
                        class="hidden cursor-pointer items-center gap-2 rounded-lg bg-blue-50/50 px-2.5 py-1.5 text-[11px] font-semibold text-blue-900">
                        <input type="checkbox" name="include_qa_check" value="1" checked
                            class="h-3.5 w-3.5 rounded accent-blue-600">
                        <span>{{ $isFloorTwo ? 'Tambahkan review ulang Tari (Audio/Frame) & Nadia (QC) setelah perbaikan selesai' : 'Tambahkan uji ulang Adi (QA) setelah revisi selesai' }}</span>
                    </label>
                </div>

                <div>
                    <label for="revision-instructions" class="mb-1 block text-[10.5px] font-bold text-blue-950">Catatan Revisi dari
                        Klien</label>
                    <textarea id="revision-instructions" name="instructions" rows="2" required
                        placeholder="{{ $isFloorTwo ? 'Contoh: Pakai foto produk asli lebih jelas di video, ganti hook 3 detik awal lebih menarik, & sesuaikan nada voiceover...' : 'Contoh: Tambah kolom No. WhatsApp di form registrasi & perbaiki cetak PDF...' }}"
                        class="w-full rounded-xl border border-blue-200 bg-blue-50/30 px-3 py-2 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none">{{ old('instructions') }}</textarea>
                </div>

                <div>
                    <span class="mb-1 block text-[11px] font-bold text-blue-950">{{ $isFloorTwo ? 'Lampirkan Foto Produk / Referensi' : 'Lampirkan PDF / Word / Screenshot' }} <span class="font-normal text-slate-500">(Opsional)</span></span>
                    <label for="revision-attachments"
                        class="flex cursor-pointer items-center justify-between rounded-xl border border-dashed border-blue-300 bg-blue-50/40 px-3 py-2.5 transition hover:border-blue-600 hover:bg-blue-50">
                        <span
                            class="font-bold text-blue-700">{{ $isFloorTwo ? '+ Pilih Foto Produk / Referensi' : '+ Pilih PDF / Word / Screenshot' }}</span>
                        <span class="text-[10px] text-slate-500">Maks. 25 File</span>
                        <input id="revision-attachments" name="attachments[]" type="file" multiple
                            accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp" data-file-preview="revision-file-list"
                            class="sr-only">
                    </label>
                    <ul id="revision-file-list" class="mt-1.5 space-y-1 text-slate-600"></ul>
                </div>
                </div>

                <div class="ka-modal-footer px-4 py-2.5">
                    <button type="submit"
                        class="h-10 w-full cursor-pointer rounded-xl bg-blue-600 px-4 text-xs font-extrabold text-white shadow-md shadow-blue-600/25 transition hover:bg-blue-700">
                        Kirim Revisi Klien Sekarang
                    </button>
                </div>
            </form>
    </dialog>

    {{-- MODAL 3: COMPACT EMPLOYEE SOP --}}
    <dialog id="sop-modal"
        class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
        <div
            class="shrink-0 flex items-center justify-between gap-2 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
            <div class="min-w-0">
                <h3 id="modal-emp-name" class="truncate text-sm font-extrabold"></h3>
                <p id="modal-emp-title" class="truncate text-[11px] text-blue-100"></p>
            </div>
            <button type="button" id="btn-close-sop"
                class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 hover:bg-white hover:text-blue-800">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
                <span>Tutup</span>
            </button>
        </div>
        <div class="ka-modal-scroll space-y-3 p-3.5 text-xs sm:p-4">
            <div>
                <h4 class="mb-1.5 text-[10.5px] font-extrabold uppercase tracking-wider text-blue-700">Checklist Wajib</h4>
                <ul id="modal-emp-checklist" class="space-y-1.5 text-slate-700"></ul>
            </div>
            <details class="ka-collapse group rounded-xl border border-blue-200/80 bg-slate-50/70">
                <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-extrabold text-blue-950">
                    <span>System Prompt &amp; SOP Lengkap</span>
                    <span class="ka-chevron-box group-open:rotate-180">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                        </svg>
                    </span>
                </summary>
                <div class="border-t border-blue-100 p-3">
                    <pre id="modal-emp-prompt"
                        class="max-h-60 overflow-y-auto whitespace-pre-wrap rounded-xl border border-blue-100 bg-blue-50/40 p-3 font-mono text-[11px] leading-relaxed text-slate-800"></pre>
                </div>
            </details>
        </div>
    </dialog>

    {{-- MODAL 4: UNIFIED 1-TAB SETUP AKUN (DROPDOWN POOL AKUN CLI vs API KEY LANGSUNG + RESTART WORKER TANPA TERMINAL) --}}
    @php
        $currentAiSettings = $aiSettings ?? app(\App\Services\AiModelSettingsService::class)->get();
        $modelCatalog = $aiModelCatalog ?? app(\App\Services\AiModelSettingsService::class)->catalog();
        $cliModelCatalog = collect($modelCatalog)
            ->filter(fn (array $m): bool => ($m['source'] ?? 'cli') === 'cli')
            ->all();
        $groupedCliModels = collect($cliModelCatalog)->groupBy('group', preserveKeys: true)->all();
        $provConfigured = $currentAiSettings['providers_configured'] ?? [];
        $apiModelsByProvider = collect($modelCatalog)
            ->filter(fn (array $m): bool => ($m['source'] ?? 'cli') !== 'cli')
            ->groupBy('source')
            ->map(fn ($items) => $items->values()->all())
            ->all();
        $providerOptions = [
            'deepseek' => ['label' => 'DeepSeek', 'placeholder' => 'sk-... (platform.deepseek.com)'],
            'gemini' => ['label' => 'Google Gemini', 'placeholder' => 'AIzaSy... (aistudio.google.com)'],
            'anthropic' => ['label' => 'Anthropic Claude', 'placeholder' => 'sk-ant-... (console.anthropic.com)'],
            'openai' => ['label' => 'OpenAI (GPT / o4)', 'placeholder' => 'sk-proj-... (platform.openai.com)'],
            'openrouter' => ['label' => 'OpenRouter', 'placeholder' => 'sk-or-v1-... (openrouter.ai)'],
            'custom' => ['label' => 'Custom Endpoint (Groq / Ollama)', 'placeholder' => 'API Key endpoint kompatibel OpenAI'],
        ];
        $activeProviderMode = ($currentAiSettings['provider_mode'] ?? 'cli') === 'api' ? 'api' : 'cli';
        $activeApiProvider = $currentAiSettings['active_api_provider'] ?? 'deepseek';
        if (! isset($providerOptions[$activeApiProvider])) {
            $activeApiProvider = 'deepseek';
        }
        $selectedCliModel = isset($cliModelCatalog[$currentAiSettings['model']])
            ? $currentAiSettings['model']
            : (isset($cliModelCatalog[$currentAiSettings['last_cli_model'] ?? '']) ? $currentAiSettings['last_cli_model'] : 'gemini-4-hydrogen-high');
        $activeModeSummaryText = $activeProviderMode === 'api'
            ? 'API Key ' . strtoupper($activeApiProvider)
            : 'Pool Akun Google CLI';
        $currentProviderSaved = ! empty($provConfigured[$activeApiProvider]);
        $currentProviderModels = $apiModelsByProvider[$activeApiProvider] ?? [];
    @endphp
    <dialog id="account-pool-modal"
        class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
        <div
            class="shrink-0 flex items-center justify-between gap-2 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
            <div class="min-w-0">
                <h3 class="truncate text-sm font-extrabold">Setup Akun, Model AI, MCP &amp; White-Label</h3>
                <p class="line-clamp-2 text-[11px] leading-snug text-blue-100 sm:truncate">
                    Aktif Sekarang:
                    <span id="modal-ai-mode-pill" class="rounded bg-white/20 px-1.5 py-0.5 font-extrabold text-white">{{ $activeModeSummaryText }}</span>
                    • Model: <strong id="modal-ai-model-label" class="text-amber-200">{{ $currentAiSettings['model_label'] }}</strong>
                </p>
            </div>
            <button type="button" data-close-modal="account-pool-modal"
                class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 transition hover:bg-white hover:text-blue-800">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
                <span>Tutup</span>
            </button>
        </div>

        {{-- Centered Segmented Sub-Tabs --}}
        <div class="ka-chat-filterbar no-scrollbar shrink-0 flex items-center justify-start overflow-x-auto border-b px-3 py-2 text-xs sm:justify-center sm:px-4">
            <div class="ka-segmented-tray inline-flex shrink-0 items-center gap-1 rounded-xl p-1">
                <button type="button" data-ai-setup-tab="main"
                    class="ka-filter-pill-active inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-bold transition">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                    <span>Engine AI</span>
                </button>
                <button type="button" data-ai-setup-tab="mcp"
                    class="ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold transition">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                    </svg>
                    <span>MCP Server</span>
                </button>
                <button type="button" data-ai-setup-tab="elevenlabs"
                    class="ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold transition">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z" />
                    </svg>
                    <span>ElevenLabs</span>
                </button>
                <button type="button" data-ai-setup-tab="gemini_tts"
                    class="ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold transition">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                    </svg>
                    <span>Google AI Studio (TTS)</span>
                </button>
                <button type="button" data-ai-setup-tab="brand"
                    class="ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold transition">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                    <span>White-Label</span>
                </button>
                <button type="button" data-ai-setup-tab="guide"
                    class="ka-filter-pill inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg px-2.5 py-1.5 text-[10.5px] font-semibold transition">
                    <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 7.5l3 2.25-3 2.25m4.5 0h3m-9 8.25h13.5A2.25 2.25 0 0 0 21 18V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v12a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span>Panduan</span>
                </button>
            </div>
        </div>

        <div class="ka-modal-scroll space-y-3 p-3.5 text-xs sm:p-4">
            {{-- TAB UTAMA: DROPDOWN PILIH POOL AKUN CLI ATAU API KEY LANGSUNG --}}
            <div data-ai-setup-panel="main" class="space-y-3.5">
                {{-- KARTU KONTROL UTAMA: PILIH SUMBER ENGINE + RESTART SERVER CACHE & WORKER --}}
                <div class="rounded-2xl border border-blue-200/90 bg-slate-50/80 p-3.5 space-y-2.5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <label class="block min-w-0 flex-1">
                            <span class="mb-1.5 block text-[10px] font-extrabold uppercase tracking-wider text-blue-800">
                                Sumber Engine AI (Eksklusif • Tidak Bentrok)
                            </span>
                            <select id="ai-engine-mode-switcher" autocomplete="off"
                                class="h-10 w-full rounded-xl border border-blue-300 bg-white pl-3.5 text-xs font-extrabold text-slate-900">
                                <option value="cli" @selected($activeProviderMode === 'cli')>
                                    Pool Akun Google CLI ({{ $accounts->count() }} Akun • Rotasi Otomatis)
                                </option>
                                <option value="api" @selected($activeProviderMode === 'api')>
                                    Pakai API Key Langsung (DeepSeek / Gemini / Claude / GPT)
                                </option>
                            </select>
                        </label>

                        <div class="shrink-0 sm:w-56">
                            <div class="mb-1.5 flex items-center justify-between text-[10px]">
                                <span class="font-extrabold uppercase tracking-wider text-slate-600">Status Server</span>
                                <span id="modal-worker-badge"
                                    class="inline-flex items-center gap-1 font-bold {{ ($workerAlive ?? true) ? 'text-emerald-700' : 'text-rose-700' }}">
                                    <span id="modal-worker-dot"
                                        class="h-1.5 w-1.5 rounded-full {{ ($workerAlive ?? true) ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' }}"></span>
                                    <span id="modal-worker-text">{{ ($workerAlive ?? true) ? 'Worker Aktif' : 'Worker Mati!' }}</span>
                                </span>
                            </div>
                            <button type="button" id="btn-restart-system-workers"
                                data-restart-url="{{ route('ai-settings.restart-workers') }}"
                                class="inline-flex h-10 w-full cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-indigo-200 bg-white px-3 text-[11px] font-extrabold text-indigo-800 transition hover:bg-indigo-600 hover:text-white disabled:cursor-not-allowed disabled:bg-indigo-800 disabled:text-indigo-100">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182" />
                                </svg>
                                <span>Restart Worker &amp; Cache</span>
                            </button>
                        </div>
                    </div>

                    <div id="restart-workers-feedback" class="hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>
                </div>

                {{-- ======================================================================= --}}
                {{-- PILIHAN A: POOL AKUN GOOGLE CLI (MUNCUL SAAT DROPDOWN = "cli")         --}}
                {{-- ======================================================================= --}}
                <div id="engine-section-cli" class="{{ $activeProviderMode === 'cli' ? '' : 'hidden' }} space-y-3">
                    <form id="ai-model-settings-form" method="POST" action="{{ route('ai-settings.update') }}"
                        class="space-y-3 rounded-2xl border border-blue-200/80 bg-white p-4">
                        @csrf
                        <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                        <input type="hidden" name="provider_mode" value="cli">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[13px] font-extrabold text-blue-950">Pilih Model AI Manual (Pool Akun Google CLI)</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Pilih model utama &amp; cadangan, lalu klik <strong>Pakai Model Ini</strong> agar lebih akurat.</p>
                            </div>
                            <button type="button" id="ai-model-refresh-btn" data-refresh-url="{{ route('ai-settings.refresh') }}"
                                class="inline-flex h-8 min-w-[128px] shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 text-[10.5px] font-bold text-blue-700 transition hover:bg-blue-600 hover:text-white disabled:cursor-not-allowed disabled:bg-blue-800 disabled:text-blue-100">
                                <span>Segarkan Daftar</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                            <label class="block min-w-0 sm:col-span-5">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Model CLI Utama</span>
                                <select id="ai-model-preset-select" name="model_preset" autocomplete="off"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white pl-3 text-xs font-bold text-slate-800">
                                    @foreach ($groupedCliModels as $groupName => $items)
                                        <optgroup label="{{ $groupName }}">
                                            @foreach ($items as $modelId => $meta)
                                                @php $optionId = (string) ($meta['id'] ?? $modelId); @endphp
                                                <option value="{{ $optionId }}"
                                                    data-source="cli"
                                                    data-desc="{{ $meta['description'] }}"
                                                    @selected($selectedCliModel === $optionId)>
                                                    {{ $meta['label'] }} — {{ $meta['badge'] }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                    <option value="__custom__">Custom CLI Model ID...</option>
                                </select>
                            </label>

                            <label class="block min-w-0 sm:col-span-4">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Model Cadangan CLI</span>
                                <select id="ai-fallback-model-select" name="fallback_model" autocomplete="off"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white pl-3 text-xs font-semibold text-slate-700">
                                    @foreach ($cliModelCatalog as $modelId => $meta)
                                        @php $fallbackOptionId = (string) ($meta['id'] ?? $modelId); @endphp
                                        <option value="{{ $fallbackOptionId }}"
                                            @selected(($currentAiSettings['fallback_model'] ?? 'gemini-4-neon-high') === $fallbackOptionId)>
                                            {{ $meta['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>

                            <div class="sm:col-span-3">
                                <button id="ai-model-save-btn" type="submit"
                                    class="inline-flex h-10 w-full cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-3 text-xs font-extrabold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-800">
                                    Pakai Model Ini
                                </button>
                            </div>
                        </div>

                        <div id="ai-custom-model-wrap" class="hidden">
                            <input id="ai-custom-model-input" type="text" name="custom_model"
                                value=""
                                placeholder="Custom CLI Model ID (mis. gemini-4-hydrogen-high)"
                                class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                        </div>
                        <p id="ai-model-desc" class="text-[10.5px] text-slate-500">
                            {{ $cliModelCatalog[$selectedCliModel]['description'] ?? 'Pilih model utama CLI untuk seluruh tim AI.' }}
                        </p>
                        <div id="ai-model-feedback" class="hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>
                    </form>

                    {{-- Form Tambah Akun Gemini Baru (Buka-Tutup Rapi) --}}
                    <details @if ($accounts->isEmpty()) open @endif
                        class="ka-collapse group rounded-xl border border-blue-200/90 bg-slate-50/70">
                        <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-extrabold text-blue-950">
                            <span class="flex items-center gap-2">
                                <span>+ Tambah Akun Google / Gemini Baru</span>
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-800">1-Klik Browser</span>
                            </span>
                            <span class="ka-chevron-box group-open:rotate-180">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </span>
                        </summary>
                        <form method="POST" action="{{ route('accounts.store') }}"
                            class="border-t border-blue-100 p-3">
                            @csrf
                            <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                            <p class="mb-2.5 text-[11px] text-slate-500">Tambahkan akun lalu klik <strong>Login Google (Browser)</strong> — tanpa buka terminal!</p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-12 sm:items-end">
                                <label class="block sm:col-span-4">
                                    <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Nama Akun</span>
                                    <input type="text" name="name" placeholder="Akun Pro {{ $accounts->count() + 1 }}"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                                </label>
                                <label class="block sm:col-span-4">
                                    <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Email / Catatan</span>
                                    <input type="text" name="email_label" placeholder="email@gmail.com (opsional)"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                                </label>
                                <label class="block sm:col-span-2">
                                    <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Prioritas</span>
                                    <input type="number" name="priority" min="1" max="99"
                                        value="{{ ($accounts->max('priority') ?? 0) + 1 }}"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-2.5 text-center text-xs font-bold text-slate-800 focus:border-blue-500 focus:outline-none">
                                </label>
                                <div class="sm:col-span-2">
                                    <button type="submit"
                                        class="inline-flex h-9 w-full cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-3 text-xs font-extrabold text-white transition hover:bg-blue-700">
                                        + Tambah
                                    </button>
                                </div>
                            </div>
                        </form>
                    </details>

                    {{-- Header Status Limit Kuota Semua Akun (Anti-Ghost Safari Repaint!) --}}
                    <div class="flex flex-col gap-2 rounded-xl border border-blue-200/80 bg-blue-50/50 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-extrabold text-blue-950">Daftar Pool Akun ({{ $accounts->count() }}) &amp; Limit Kuota</p>
                            <p class="text-[10.5px] text-slate-600">Klik baris akun untuk buka/tutup detail kuota, login ulang, &amp; pengaturan.</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                            <button type="button" id="btn-reset-all-accounts" data-reset-all-url="{{ route('accounts.reset-all') }}"
                                class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-blue-200 bg-white px-2.5 text-[10.5px] font-bold text-blue-700 transition hover:bg-blue-600 hover:text-white disabled:cursor-not-allowed disabled:bg-slate-200">
                                <span>Reset Semua Akun</span>
                            </button>
                            <button type="button" id="btn-refresh-all-quotas" data-refresh-all-url="{{ route('accounts.quotas.refresh') }}"
                                class="inline-flex h-8 shrink-0 cursor-pointer items-center justify-center gap-1 rounded-lg bg-blue-600 px-2.5 text-[10.5px] font-extrabold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-800 disabled:text-blue-100">
                                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182" />
                                </svg>
                                <span>Cek Limit Semua Akun</span>
                            </button>
                        </div>
                    </div>

                    {{-- Daftar Akun Buka-Tutup Rapi & 1-Klik Login Google Browser --}}
                    <div class="space-y-2">
                        @foreach ($accounts as $account)
                            @php
                                $oauthDir = rtrim((string) $account->home_dir, '/') . '/.gemini/antigravity-cli';
                                $isOAuthConnected = (is_file($oauthDir . '/antigravity-oauth-token-unified') && (int) @filesize($oauthDir . '/antigravity-oauth-token-unified') > 0)
                                    || (is_file($oauthDir . '/antigravity-oauth-token') && (int) @filesize($oauthDir . '/antigravity-oauth-token') > 0);
                                $quota = ($accountQuotas ?? [])[$account->id] ?? null;
                                $geminiFiveHourPct = isset($quota['gemini']['five_hour']['percent']) ? (int) $quota['gemini']['five_hour']['percent'] : null;
                                $geminiSummaryPillClass = $geminiFiveHourPct === null
                                    ? 'hidden'
                                    : ($geminiFiveHourPct >= 40 ? 'bg-emerald-100 text-emerald-800' : ($geminiFiveHourPct >= 15 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800'));
                                $accStatusColor = match ($account->status) {
                                    \App\Enums\AccountStatus::Active => 'bg-emerald-100 text-emerald-800',
                                    \App\Enums\AccountStatus::Cooldown => 'bg-amber-100 text-amber-800',
                                    \App\Enums\AccountStatus::AuthRequired => 'bg-rose-100 text-rose-800',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                                $hasMainCooldown = $account->status === \App\Enums\AccountStatus::Cooldown && $account->cooldown_until?->isFuture();
                                $hasImgCooldown = $account->hasActiveImageCooldown();
                                $formatRemainingId = static function (?\Illuminate\Support\Carbon $until): string {
                                    if (! $until || ! $until->isFuture()) {
                                        return '';
                                    }
                                    $mins = max(1, (int) now()->diffInMinutes($until));
                                    $days = intdiv($mins, 1440);
                                    $hours = intdiv($mins % 1440, 60);
                                    $remMins = $mins % 60;
                                    if ($days > 0) {
                                        return $hours > 0 ? "{$days} hari {$hours} jam lagi" : "{$days} hari lagi";
                                    }
                                    if ($hours > 0) {
                                        return $remMins > 0 ? "{$hours} jam {$remMins} mnt lagi" : "{$hours} jam lagi";
                                    }
                                    return "{$remMins} mnt lagi";
                                };
                                $mainResetLabel = $hasMainCooldown
                                    ? $account->cooldown_until->copy()->setTimezone('Asia/Jakarta')->format('d M, H:i') . ' WIB'
                                    : null;
                                $mainRemainingLabel = $hasMainCooldown ? $formatRemainingId($account->cooldown_until) : null;
                                $imgResetLabel = $hasImgCooldown
                                    ? $account->image_cooldown_until->copy()->setTimezone('Asia/Jakarta')->format('d M, H:i') . ' WIB'
                                    : null;
                                $imgSameAsMain = $hasMainCooldown && $hasImgCooldown && $mainResetLabel === $imgResetLabel;
                                $rawErr = trim((string) ($account->last_error ?? ''));
                                $isRedundantCooldownErr = $hasMainCooldown && preg_match('/Limit kuota terdeteksi\s*\(cooldown/i', $rawErr) === 1;
                                $extraErrorText = ($rawErr !== '' && ! $isRedundantCooldownErr && ($account->status !== \App\Enums\AccountStatus::Active || $hasImgCooldown))
                                    ? $rawErr
                                    : null;
                            @endphp
                            <details data-account-card="{{ $account->id }}" @if ($account->status === \App\Enums\AccountStatus::AuthRequired || ! $isOAuthConnected) open @endif
                                class="ka-collapse group rounded-xl border border-blue-100 bg-white transition hover:border-blue-300">
                                <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-3.5 py-2.5">
                                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        <span class="text-xs font-extrabold tracking-tight text-blue-950">{{ $account->name }}</span>
                                        <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">P{{ $account->priority }}</span>
                                        <span data-oauth-badge="{{ $account->id }}"
                                            class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $isOAuthConnected ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $isOAuthConnected ? 'Terkoneksi OAuth' : 'Belum Login' }}
                                        </span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $accStatusColor }}">{{ $account->status->label() }}</span>
                                        <span data-quota-summary-pill="{{ $account->id }}"
                                            class="rounded-full px-2 py-0.5 text-[10px] font-extrabold {{ $geminiSummaryPillClass }}">
                                            {{ $geminiFiveHourPct !== null ? "Gemini {$geminiFiveHourPct}%" : '' }}
                                        </span>
                                    </div>
                                    <span class="ka-chevron-box group-open:rotate-180">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </span>
                                </summary>

                                <div class="space-y-2.5 border-t border-blue-100 px-3.5 py-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-slate-500">
                                            <span data-account-email-label="{{ $account->id }}" class="font-medium text-slate-600">{{ $account->email_label ?: 'Belum diberi catatan email' }}</span>
                                            <span class="text-slate-300">•</span>
                                            <span><strong class="font-bold text-slate-700">{{ number_format($account->total_runs) }}</strong> run</span>
                                            <span class="text-slate-300">•</span>
                                            <span><strong class="font-bold text-slate-700">{{ number_format($account->total_tokens_used) }}</strong> token</span>
                                        </div>
                                        <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                            <button type="button"
                                                data-quota-refresh="{{ $account->id }}"
                                                data-quota-url="{{ route('accounts.quota.refresh', $account) }}"
                                                class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50/80 px-2.5 py-1 text-[11px] font-bold text-indigo-700 transition hover:bg-indigo-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-60 {{ $isOAuthConnected ? '' : 'hidden' }}"
                                                title="Periksa sisa limit 5 jam &amp; mingguan untuk akun ini">
                                                <span>Cek Limit</span>
                                            </button>
                                            <button type="button"
                                                data-oauth-start="{{ $account->id }}"
                                                data-start-url="{{ route('accounts.oauth.start', $account) }}"
                                                data-status-url="{{ route('accounts.oauth.status', $account) }}"
                                                data-code-url="{{ route('accounts.oauth.code', $account) }}"
                                                data-cancel-url="{{ route('accounts.oauth.cancel', $account) }}"
                                                data-force="{{ $isOAuthConnected ? '1' : '0' }}"
                                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-extrabold shadow-xs transition {{ $isOAuthConnected ? 'border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-600 hover:text-white' : 'bg-blue-600 text-white hover:bg-blue-700' }}">
                                                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M21.35 11.1h-9.18v2.98h5.3c-.23 1.44-1.66 4.22-5.3 4.22-3.19 0-5.79-2.64-5.79-5.9s2.6-5.9 5.79-5.9c1.81 0 3.03.77 3.72 1.44l2.53-2.45C16.81 3.97 14.7 3 12.17 3 7.1 3 3 7.12 3 12.2s4.1 9.2 9.17 9.2c5.3 0 8.81-3.73 8.81-8.98 0-.6-.06-1.06-.13-1.32Z" />
                                                </svg>
                                                <span>{{ $isOAuthConnected ? 'Ganti / Login Ulang' : 'Login Google (Browser)' }}</span>
                                            </button>
                                            <form method="POST" action="{{ route('accounts.reset', $account) }}">
                                                @csrf
                                                <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                                                <button type="submit"
                                                    class="cursor-pointer rounded-lg border border-blue-200 bg-blue-50/70 px-2.5 py-1 text-[11px] font-bold text-blue-700 transition hover:bg-blue-600 hover:text-white">
                                                    Reset Active
                                                </button>
                                            </form>
                                            @if ($accounts->count() > 1)
                                                <form method="POST" action="{{ route('accounts.destroy', $account) }}"
                                                    onsubmit="return confirm('Hapus {{ addslashes($account->name) }} ({{ addslashes($account->email_label ?: 'tanpa email') }}) secara aman dari pool? Token OAuth dihapus dan riwayat proyek tetap aman.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                                                    <button type="submit"
                                                        class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50/70 px-2.5 py-1 text-[11px] font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white"
                                                        title="Hapus akun ini secara aman dari pool (riwayat proyek tetap tersimpan)">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>

                                {{-- Baris 3: Ringkasan Status Cooldown / Limit / Error (1 Strip Rapi, Tidak Duplikat) --}}
                                @if ($hasMainCooldown || $hasImgCooldown || $extraErrorText)
                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-xl border px-3 py-2 text-[11px] {{ $account->status === \App\Enums\AccountStatus::AuthRequired ? 'border-rose-200 bg-rose-50/80 text-rose-800' : 'border-amber-200 bg-amber-50/80 text-amber-900' }}">
                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 font-semibold">
                                            @if ($hasMainCooldown)
                                                <span>
                                                    {{ $imgSameAsMain ? 'Cooldown & Limit Gambar' : 'Cooldown Kuota' }}
                                                    s/d <strong class="font-extrabold">{{ $mainResetLabel }}</strong>
                                                </span>
                                                @if ($mainRemainingLabel)
                                                    <span class="rounded-md bg-amber-200/70 px-1.5 py-0.5 text-[10px] font-bold text-amber-950">{{ $mainRemainingLabel }}</span>
                                                @endif
                                            @endif
                                            @if ($hasImgCooldown && ! $imgSameAsMain)
                                                <span title="Akun tetap aktif untuk riset, naskah, coding, dan audit — hanya dilewati saat generate gambar AI.">
                                                    Limit Gambar s/d <strong class="font-extrabold">{{ $imgResetLabel }}</strong>
                                                </span>
                                            @endif
                                            @if ($extraErrorText)
                                                <span>{{ $extraErrorText }}</span>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                        {{-- Panel Sisa Limit 5 Jam & Mingguan (Gemini & Claude) --}}
                        <div data-quota-box="{{ $account->id }}"
                            data-quota-cached="{{ is_array($quota) && ($quota['ok'] ?? false) ? '1' : '0' }}"
                            data-quota-checked-at="{{ is_array($quota) ? ($quota['checked_at'] ?? '') : '' }}"
                            class="mt-2.5 rounded-xl border border-slate-200/90 bg-slate-50/80 p-2.5 {{ $isOAuthConnected ? '' : 'hidden' }}">
                            @if (is_array($quota) && ($quota['ok'] ?? false))
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-1 text-[10px]">
                                    <span class="font-extrabold text-slate-700">Sisa Limit Kuota Real-Time</span>
                                    <span data-iso-time="{{ $quota['checked_at'] ?? '' }}" class="text-slate-500">Terbaru</span>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    @foreach (['gemini' => 'Gemini Models', 'claude' => 'Claude / GPT Models'] as $gKey => $gLabel)
                                        @php
                                            $grp = $quota[$gKey] ?? null;
                                        @endphp
                                        <div class="rounded-lg border border-slate-200/80 bg-white p-2 space-y-1.5">
                                            <p class="text-[10px] font-extrabold text-blue-950">{{ $gLabel }}</p>
                                            @foreach (['five_hour' => 'Limit 5 Jam', 'weekly' => 'Limit Mingguan'] as $wKey => $wLabel)
                                                @php
                                                    $b = $grp[$wKey] ?? null;
                                                    $pct = isset($b['percent']) ? (int) $b['percent'] : null;
                                                    $barColor = $pct === null ? 'bg-slate-300' : ($pct >= 40 ? 'bg-emerald-500' : ($pct >= 15 ? 'bg-amber-500' : 'bg-rose-500'));
                                                    $txtColor = $pct === null ? 'text-slate-500' : ($pct >= 40 ? 'text-emerald-700' : ($pct >= 15 ? 'text-amber-700' : 'text-rose-700'));
                                                @endphp
                                                <div>
                                                    <div class="flex items-center justify-between text-[10px]">
                                                        <span class="font-semibold text-slate-600">{{ $wLabel }}</span>
                                                        <span class="font-extrabold {{ $txtColor }}">{{ $pct !== null ? "{$pct}%" : '—' }}</span>
                                                    </div>
                                                    <div class="mt-0.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                                        <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct ?? 0 }}%"></div>
                                                    </div>
                                                    <p class="mt-0.5 flex items-center justify-between text-[9.5px] text-slate-500">
                                                        <span>Reset: <strong data-iso-time="{{ $b['reset_at'] ?? '' }}" class="text-slate-700">—</strong></span>
                                                        <span>{{ $b['description'] ?? '—' }}</span>
                                                    </p>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[10.5px]">
                                    <span class="font-semibold text-slate-600">
                                        {{ is_array($quota) && !empty($quota['error']) ? $quota['error'] : 'Sisa limit 5 jam & mingguan belum dimuat. Klik Cek Limit untuk memuat data terbaru.' }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        {{-- Panel Login Google Interaktif via Browser (Tanpa Terminal) --}}
                        <div data-oauth-panel="{{ $account->id }}"
                            class="mt-2.5 hidden rounded-xl border border-blue-200 bg-blue-50/60 p-3 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <p data-oauth-msg="{{ $account->id }}" class="text-[11px] font-bold text-blue-950">
                                    Menyiapkan tautan login Google...
                                </p>
                                <button type="button" data-oauth-cancel="{{ $account->id }}"
                                    class="shrink-0 cursor-pointer rounded-lg border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-bold text-slate-600 hover:bg-slate-100">
                                    Batal
                                </button>
                            </div>
                            <div data-oauth-actions="{{ $account->id }}" class="hidden space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a data-oauth-link="{{ $account->id }}" href="#" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-[11px] font-extrabold text-white shadow-xs transition hover:bg-blue-700">
                                        <span>1. Buka Halaman Login Google ↗</span>
                                    </a>
                                    <button type="button" data-oauth-copy="{{ $account->id }}"
                                        class="cursor-pointer rounded-xl border border-blue-200 bg-white px-2.5 py-2 text-[11px] font-bold text-blue-800 hover:bg-blue-50">
                                        Salin Link
                                    </button>
                                </div>
                                <div class="rounded-xl border border-blue-200/80 bg-white p-2.5">
                                    <label class="block text-[10px] font-bold text-slate-700">
                                        2. Setelah login &amp; klik Izinkan di Google, tempel kode otorisasi (atau URL callback) di sini:
                                    </label>
                                    <div class="mt-1.5 flex flex-col gap-2 sm:flex-row">
                                        <input type="text" data-oauth-code-input="{{ $account->id }}"
                                            placeholder="Tempel kode otorisasi dari halaman Google..."
                                            class="h-9 flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3 font-mono text-[11px] text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none">
                                        <button type="button" data-oauth-submit-code="{{ $account->id }}"
                                            class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-3.5 text-[11px] font-extrabold text-white shadow-xs transition hover:bg-emerald-700">
                                            Konfirmasi Kode
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <details class="mt-2.5 rounded-xl border border-slate-200/80 bg-slate-50/70 px-3 py-2">
                            <summary class="cursor-pointer select-none text-[11px] font-bold text-slate-600 hover:text-blue-700">
                                Pengaturan Email, Prioritas &amp; Opsi Terminal Lanjutan
                            </summary>
                            <form method="POST" action="{{ route('accounts.update', $account) }}"
                                class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-12 sm:items-end">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                                <label class="block sm:col-span-5">
                                    <span class="mb-0.5 block text-[10px] font-semibold text-slate-600">Label Email</span>
                                    <input type="text" name="email_label" data-account-email-input="{{ $account->id }}" value="{{ $account->email_label }}"
                                        placeholder="email@gmail.com"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-2.5 text-[11px]">
                                </label>
                                <label class="block sm:col-span-2">
                                    <span class="mb-0.5 block text-[10px] font-semibold text-slate-600">Prioritas</span>
                                    <input type="number" name="priority" min="1" max="99" value="{{ $account->priority }}"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-2 text-center text-[11px] font-bold">
                                </label>
                                <label class="block sm:col-span-3">
                                    <span class="mb-0.5 block text-[10px] font-semibold text-slate-600">Status</span>
                                    <select name="status"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-2 text-[11px]">
                                        <option value="active" @selected($account->status->value === 'active')>Aktif</option>
                                        <option value="disabled" @selected($account->status->value === 'disabled')>Nonaktif
                                        </option>
                                    </select>
                                </label>
                                <div class="sm:col-span-2">
                                    <button type="submit"
                                        class="inline-flex h-9 w-full cursor-pointer items-center justify-center rounded-xl bg-slate-800 px-3 text-[11px] font-extrabold text-white shadow-xs transition hover:bg-blue-700">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                            <p class="mt-2 text-[10px] text-slate-500">Opsional (jika lebih suka login lewat terminal):</p>
                            <pre
                                class="mt-1 overflow-x-auto rounded-lg bg-slate-900 px-2.5 py-1.5 font-mono text-[10px] text-emerald-300">mkdir -p "{{ $account->home_dir }}" &amp;&amp; HOME="{{ $account->home_dir }}" agy</pre>
                        </details>
                                </div>
                            </details>
                @endforeach
            </div>
                </div>

                {{-- ======================================================================= --}}
                {{-- PILIHAN B: PAKAI API KEY LANGSUNG (MUNCUL SAAT DROPDOWN = "api")        --}}
                {{-- ======================================================================= --}}
                <div id="engine-section-api" class="{{ $activeProviderMode === 'api' ? '' : 'hidden' }} space-y-3">
                    <script id="kantor-ai-provider-meta" type="application/json">@json(['configured' => $provConfigured, 'models' => $apiModelsByProvider, 'options' => $providerOptions])</script>

                    <form id="ai-apikey-settings-form" method="POST" action="{{ route('ai-settings.update') }}"
                        class="space-y-3.5 rounded-2xl border border-blue-200/80 bg-white p-4">
                        @csrf
                        <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">
                        <input type="hidden" name="provider_mode" value="api">

                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[13px] font-extrabold text-blue-950">Pakai API Key Langsung (Terenkripsi AES-256)</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">Pilih 1 provider, masukkan API Key asli Anda, klik <strong>Cek Key</strong>, lalu aktifkan modelnya.</p>
                            </div>
                            <span id="ai-single-provider-badge"
                                class="shrink-0 rounded-lg px-2.5 py-1 text-[10.5px] font-extrabold {{ ($currentProviderSaved && count($currentProviderModels) > 0) ? 'bg-emerald-500/15 text-emerald-700' : 'bg-slate-500/10 text-slate-600' }}">
                                {{ ($currentProviderSaved && count($currentProviderModels) > 0) ? 'Key Valid (' . count($currentProviderModels) . ' model)' : ($currentProviderSaved ? 'Key Tersimpan' : 'Belum Diisi') }}
                            </span>
                        </div>

                        <div class="space-y-3">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">1. Pilih Provider API</span>
                                <select id="ai-single-provider-select" name="active_api_provider" autocomplete="off"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white pl-3.5 text-xs font-bold text-slate-800">
                                    @foreach ($providerOptions as $pKey => $pMeta)
                                        <option value="{{ $pKey }}" @selected($activeApiProvider === $pKey)>
                                            {{ $pMeta['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </label>

                            <div id="ai-custom-base-url-wrap" class="{{ $activeApiProvider === 'custom' ? '' : 'hidden' }}">
                                <label class="block">
                                    <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Base URL Endpoint Kompatibel OpenAI</span>
                                    <input id="ai-custom-base-url-input" type="url" name="custom_base_url"
                                        value="{{ $currentAiSettings['custom_base_url'] ?? '' }}"
                                        placeholder="https://api.groq.com/openai/v1 atau http://127.0.0.1:11434/v1"
                                        class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3.5 font-mono text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                                </label>
                            </div>

                            <div>
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">2. Masukkan API Key Resmi</span>
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                    <input id="ai-single-api-key-input" type="text"
                                        name="api_keys[{{ $activeApiProvider }}]"
                                        data-verify-url="{{ route('ai-settings.verify-provider') }}"
                                        autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                                        style="-webkit-text-security: disc;"
                                        placeholder="{{ $currentProviderSaved ? '•••••••••••• (Tersimpan • tempel key baru untuk ganti)' : $providerOptions[$activeApiProvider]['placeholder'] }}"
                                        class="h-10 min-w-0 flex-1 rounded-xl border border-blue-200 bg-white px-3.5 font-mono text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                                    <div class="flex shrink-0 items-center gap-2">
                                        <button type="button" id="btn-verify-single-provider"
                                            data-verify-url="{{ route('ai-settings.verify-provider') }}"
                                            class="inline-flex h-10 min-w-[138px] flex-1 cursor-pointer items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-3.5 text-[11.5px] font-extrabold text-blue-700 transition hover:bg-blue-600 hover:text-white disabled:cursor-not-allowed disabled:bg-blue-800 disabled:text-blue-100 sm:flex-none">
                                            Cek Key &amp; Model
                                        </button>
                                        <button type="button" id="btn-clear-single-provider"
                                            class="{{ $currentProviderSaved ? '' : 'hidden' }} inline-flex h-10 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-rose-50 px-3 text-[11.5px] font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white"
                                            title="Hapus API Key yang tersimpan pada provider ini">
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p id="ai-single-provider-status" class="hidden text-[11px] font-bold"></p>

                        {{-- 3. DROPDOWN MODEL REAL (FULL WIDTH + OTOMATIS MUNCUL DI BAWAH SETELAH KEY VALID HTTP 200) --}}
                        <div id="ai-single-provider-models-wrap" data-provider-models-wrap
                            class="{{ ($currentProviderSaved && count($currentProviderModels) > 0) ? '' : 'hidden' }} rounded-xl border border-blue-200 bg-blue-50/50 p-3.5 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span id="ai-single-provider-models-title" class="text-[10.5px] font-extrabold uppercase tracking-wider text-blue-800">
                                    3. Pilih Model Real {{ strtoupper($activeApiProvider) }} (Terverifikasi Server)
                                </span>
                                <span class="rounded-md bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white">Real Live API</span>
                            </div>
                            <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                                <select id="ai-single-provider-model-select" name="custom_model" autocomplete="off"
                                    class="h-10 min-w-0 flex-1 rounded-xl border border-blue-300 bg-white pl-3.5 text-xs font-extrabold text-slate-900">
                                    @foreach ($currentProviderModels as $pm)
                                        <option value="{{ $pm['id'] }}" @selected($currentAiSettings['model'] === ($pm['id'] ?? ''))>
                                            {{ $pm['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <button id="ai-apikey-save-btn" type="submit"
                                    class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-5 text-xs font-extrabold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-800">
                                    Pakai &amp; Aktifkan API Key Ini
                                </button>
                            </div>
                        </div>

                        <div id="ai-apikey-feedback" class="hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>
                    </form>
                </div>
            </div>

            {{-- TAB MCP SERVER HUB (1-KLIK PRESET + CUSTOM STDIO/HTTP + SINKRON OTOMATIS KE SELURUH POOL AKUN) --}}
            <div data-ai-setup-panel="mcp" class="hidden space-y-3.5"
                data-mcp-save-url="{{ route('ai-settings.mcp.save') }}"
                data-mcp-toggle-url="{{ route('ai-settings.mcp.toggle') }}"
                data-mcp-delete-url-base="{{ url('/ai-settings/mcp') }}">
                <script id="kantor-mcp-servers-json" type="application/json">@json($mcpServers ?? [])</script>
                <script id="kantor-mcp-presets-json" type="application/json">@json($mcpPresets ?? [])</script>

                <div class="rounded-2xl border border-blue-200/90 bg-slate-50/80 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-xs font-extrabold text-blue-950">Model Context Protocol (MCP) Server Hub</h4>
                                <span id="mcp-active-count-badge" class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800">
                                    {{ collect($mcpServers ?? [])->where('enabled', true)->count() }} Aktif
                                </span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-600">Pasang sekali — otomatis disinkronkan ke <code class="font-mono">mcp_config.json</code> milik <strong>seluruh Akun Pool Google CLI</strong> sehingga semua karyawan AI bisa memakai tool MCP eksternal!</p>
                        </div>
                    </div>
                    <div id="mcp-tab-feedback" class="mt-2.5 hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>
                </div>

                {{-- Preset MCP 1-Klik Populer --}}
                <div class="rounded-2xl border border-blue-200/80 bg-white p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-blue-950">Preset MCP Populer (Pasang 1-Klik)</p>
                        <span class="text-[10px] font-semibold text-slate-500">Tanpa API Key • Otomatis npx</span>
                    </div>
                    <div id="mcp-presets-grid" class="grid grid-cols-1 gap-2 sm:grid-cols-2"></div>
                </div>

                {{-- Daftar MCP Server Tersimpan --}}
                <div class="rounded-2xl border border-blue-200/80 bg-white p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-blue-950">Daftar MCP Server Terpasang</p>
                        <span class="text-[10px] font-semibold text-slate-500">Aktifkan / Nonaktifkan kapan saja</span>
                    </div>
                    <div id="mcp-servers-list" class="space-y-2"></div>
                </div>

                {{-- Tambah MCP Kustom (Stdio / HTTP) --}}
                <details class="ka-collapse group rounded-2xl border border-blue-200/80 bg-slate-50/70">
                    <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-3.5 py-2.5 text-xs font-extrabold text-blue-950">
                        <span>+ Tambah MCP Server Kustom (Command Stdio / Endpoint HTTP)</span>
                        <span class="ka-chevron-box group-open:rotate-180">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </span>
                    </summary>
                    <form id="mcp-custom-form" class="space-y-2.5 border-t border-blue-100 p-3.5">
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                            <label class="block sm:col-span-5">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">ID / Nama Unik</span>
                                <input id="mcp-custom-name" type="text" required placeholder="contoh: github-mcp atau supabase"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800">
                            </label>
                            <label class="block sm:col-span-3">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Tipe</span>
                                <select id="mcp-custom-type" class="h-9 w-full rounded-xl border border-blue-200 bg-white px-2.5 text-xs font-bold text-slate-800">
                                    <option value="stdio">Command (stdio)</option>
                                    <option value="http">Remote URL (http)</option>
                                </select>
                            </label>
                            <label class="block sm:col-span-4">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Label Tampilan</span>
                                <input id="mcp-custom-label" type="text" placeholder="GitHub / Supabase MCP"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800">
                            </label>
                        </div>

                        <div id="mcp-stdio-fields" class="grid grid-cols-1 gap-2.5 sm:grid-cols-12">
                            <label class="block sm:col-span-4">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Executable Command</span>
                                <input id="mcp-custom-command" type="text" placeholder="npx / uvx / node"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800">
                            </label>
                            <label class="block sm:col-span-8">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Argumen (Pisahkan Spasi)</span>
                                <input id="mcp-custom-args" type="text" placeholder="-y @modelcontextprotocol/server-github"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800">
                            </label>
                        </div>

                        <div id="mcp-http-fields" class="hidden">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Endpoint URL MCP (HTTPS)</span>
                                <input id="mcp-custom-url" type="url" placeholder="https://mcp.server-anda.com/mcp"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800">
                            </label>
                        </div>

                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Env Variables / Headers (Opsional, 1 per baris `KEY=VALUE`)</span>
                            <textarea id="mcp-custom-env" rows="2" placeholder="GITHUB_PERSONAL_ACCESS_TOKEN=ghp_xxx"
                                class="w-full rounded-xl border border-blue-200 bg-white px-3 py-1.5 font-mono text-xs text-slate-800"></textarea>
                        </label>

                        <button type="submit" id="btn-mcp-save-custom"
                            class="inline-flex h-9 w-full cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-extrabold text-white transition hover:bg-blue-700">
                            Simpan &amp; Sinkronkan MCP Server
                        </button>
                    </form>
                </details>
            </div>

            {{-- TAB 2: VOICEOVER ELEVENLABS (MULTI-AKUN + GANTI KEY CEPAT + CEK CREDIT) --}}
            @php
                $elAccounts = $floor2Settings['elevenlabs_accounts'] ?? [];
                $elHasActive = ! empty($floor2Settings['has_elevenlabs_api_key']);
                $elActiveAcc = collect($elAccounts)->firstWhere('is_active', true);
                $elTtsProv = $floor2Settings['tts_provider'] ?? 'auto';
                $elFem = $floor2Settings['elevenlabs_voice_female'] ?? 'I7sakys8pBZ1Z5f0UhT9';
                $elMale = $floor2Settings['elevenlabs_voice_male'] ?? '9xbpr4eAs6X2XRr5hfZ3';
                $elCustomVoice = $floor2Settings['elevenlabs_custom_voice_id'] ?? '';
            @endphp
            <div data-ai-setup-panel="elevenlabs" class="hidden space-y-3.5"
                data-el-save-url="{{ route('ai-settings.elevenlabs.save') }}"
                data-el-activate-url="{{ route('ai-settings.elevenlabs.activate') }}"
                data-el-check-url="{{ route('ai-settings.elevenlabs.check') }}"
                data-el-delete-url-base="{{ url('/ai-settings/elevenlabs') }}">
                <script id="kantor-el-accounts-json" type="application/json">@json($elAccounts)</script>

                <div class="rounded-2xl border border-blue-200/90 bg-slate-50/80 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-xs font-extrabold text-blue-950">Akun &amp; API Key ElevenLabs (Suara Alami Indonesia)</h4>
                                <span id="el-active-badge"
                                    class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold {{ $elHasActive ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $elActiveAcc ? 'Aktif: ' . $elActiveAcc['name'] : ($elHasActive ? 'API Key Aktif' : 'Belum Diisi') }}
                                </span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-600"><strong>Auto-Pool Rotasi Otomatis Aktif:</strong> Simpan banyak API Key ElevenLabs sekaligus — saat kuota akun aktif habis, sistem <strong>otomatis pindah ke akun berikutnya yang masih punya sisa karakter</strong> (atau klik <strong>Pakai Akun Ini</strong> untuk ganti manual). Akun <strong>Tier FREE</strong> juga otomatis memakai suara <strong>Premade ElevenLabs</strong> bila suara Starter+ dipilih.</p>
                        </div>
                        <button type="button" id="btn-el-check-active"
                            class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-indigo-200 bg-white px-3 text-[11px] font-extrabold text-indigo-700 transition hover:bg-indigo-600 hover:text-white disabled:cursor-not-allowed disabled:opacity-60">
                            <span>Cek Sisa Credit Aktif</span>
                        </button>
                    </div>
                    <div id="el-tab-feedback" class="mt-2.5 hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>
                </div>

                {{-- Tambah / Simpan Akun ElevenLabs Baru --}}
                <form id="el-add-account-form" class="rounded-2xl border border-blue-200/80 bg-white p-4 space-y-2.5">
                    <p class="text-xs font-extrabold text-blue-950">+ Tambah / Simpan Akun ElevenLabs Baru (Terenkripsi AES-256)</p>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                        <label class="block sm:col-span-4">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Nama Akun / Catatan</span>
                            <input id="el-new-name" type="text" placeholder="Contoh: ElevenLabs Utama / Cadangan 2"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                        </label>
                        <label class="block sm:col-span-5">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">ElevenLabs API Key (`sk_...`)</span>
                            <input id="el-new-key" type="text" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                                style="-webkit-text-security: disc;"
                                placeholder="sk_xxxxxxxxxxxxxxxxxxxxxxxx"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                        </label>
                        <div class="sm:col-span-3">
                            <button id="btn-el-add-account" type="submit"
                                class="inline-flex h-10 w-full cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-3 text-xs font-extrabold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-blue-800">
                                Simpan &amp; Aktifkan
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Daftar Akun ElevenLabs Tersimpan (Sekali Klik Ganti Aktif) --}}
                <div class="rounded-2xl border border-blue-200/80 bg-white p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <p class="text-xs font-extrabold text-blue-950">Daftar Akun ElevenLabs Tersimpan</p>
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9.5px] font-extrabold text-emerald-800">Auto-Pool Rotasi Aktif</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-500">Otomatis lanjut ke akun berikutnya saat habis • atau klik <strong>Pakai Akun Ini</strong></span>
                    </div>
                    <div id="el-accounts-list" class="space-y-2"></div>
                </div>

                {{-- Pengaturan Default Suara & Provider TTS --}}
                <form id="el-voice-defaults-form" class="rounded-2xl border border-blue-200/80 bg-white p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-blue-950">Pengaturan Suara Default ElevenLabs</p>
                        <button id="btn-el-save-voices" type="submit"
                            class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-3.5 text-[11px] font-extrabold text-white transition hover:bg-blue-700 disabled:opacity-60">
                            Simpan Pengaturan Suara
                        </button>
                    </div>
                    @php
                        $elVoiceGender = $floor2Settings['default_voice_gender'] ?? 'auto';
                    @endphp
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Mesin Suara (TTS)</span>
                            <select id="el-tts-provider" data-branded-select autocomplete="off"
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-800">
                                <option value="gemini_tts" @selected($elTtsProv === 'gemini_tts')>Google AI Studio (Gemini TTS · Multi-Key)</option>
                                <option value="elevenlabs" @selected($elTtsProv === 'elevenlabs')>Prioritaskan ElevenLabs v4</option>
                                <option value="auto" @selected($elTtsProv === 'auto')>Auto (ElevenLabs / Google + Edge-TTS)</option>
                                <option value="edge_tts" @selected($elTtsProv === 'edge_tts')>Edge-TTS Gratis</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Pilihan Suara Default (Cewek / Cowok / Acak)</span>
                            <select id="el-voice-gender" data-branded-select autocomplete="off"
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-800">
                                @foreach (\App\Support\Floor2ContentCatalog::voiceOptions() as $vgKey => $vgLabel)
                                    <option value="{{ $vgKey }}" @selected($elVoiceGender === $vgKey)>{{ $vgLabel }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Suara Cewek Default</span>
                            <select id="el-voice-female" data-branded-select autocomplete="off"
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800">
                                @foreach (\App\Support\Floor2ContentCatalog::elevenLabsFemaleVoices() as $vid => $vlabel)
                                    <option value="{{ $vid }}" @selected($elFem === $vid)>{{ $vlabel }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Suara Cowok Default</span>
                            <select id="el-voice-male" data-branded-select autocomplete="off"
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800">
                                @foreach (\App\Support\Floor2ContentCatalog::elevenLabsMaleVoices() as $vid => $vlabel)
                                    <option value="{{ $vid }}" @selected($elMale === $vid)>{{ $vlabel }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <label class="block">
                        <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Custom Voice ID ElevenLabs (Opsional)</span>
                        <input id="el-custom-voice-id" type="text" value="{{ $elCustomVoice }}"
                            placeholder="Kosongkan untuk pakai pilihan dropdown, atau tempel Voice ID kustom dari ElevenLabs"
                            class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                    </label>
                </form>
            </div>

            {{-- TAB 2B: VOICEOVER GOOGLE AI STUDIO (GEMINI TTS MULTI-KEY + PELACAK SISA LIMIT HARIAN) --}}
            @php
                $gmAccounts = $floor2Settings['gemini_tts_accounts'] ?? [];
                $gmSummary = $floor2Settings['gemini_tts_summary'] ?? ['total_keys' => 0, 'active_keys' => 0, 'total_daily_limit' => 0, 'total_used_today' => 0, 'total_remaining_today' => 0, 'active_account_name' => ''];
                $gmVoiceDef = $floor2Settings['gemini_tts_voice'] ?? 'auto';
                $gmTtsProv = $floor2Settings['tts_provider'] ?? 'auto';
            @endphp
            <div data-ai-setup-panel="gemini_tts" class="hidden space-y-3.5"
                data-gm-save-url="{{ route('ai-settings.gemini-tts.save') }}"
                data-gm-activate-url="{{ route('ai-settings.gemini-tts.activate') }}"
                data-gm-check-url="{{ route('ai-settings.gemini-tts.check') }}"
                data-gm-reset-url="{{ route('ai-settings.gemini-tts.reset-usage') }}"
                data-gm-delete-url-base="{{ url('/ai-settings/gemini-tts') }}">
                <script id="kantor-gm-accounts-json" type="application/json">@json($gmAccounts)</script>
                <script id="kantor-gm-summary-json" type="application/json">@json($gmSummary)</script>

                <div class="rounded-2xl border border-emerald-200/90 bg-slate-50/80 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-xs font-extrabold text-blue-950">Multi-API Key Google AI Studio (Suara Gemini TTS)</h4>
                                <span id="gm-summary-badge"
                                    class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold {{ ($gmSummary['total_remaining_today'] ?? 0) > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    Sisa {{ $gmSummary['total_remaining_today'] ?? 0 }} / {{ $gmSummary['total_daily_limit'] ?? 0 }} req hari ini ({{ $gmSummary['active_keys'] ?? 0 }} key aktif)
                                </span>
                            </div>
                            <p class="mt-0.5 text-[11px] text-slate-600"><strong>Auto-Pool Banyak API Key Google AI Studio:</strong> Simpan sebanyak mungkin API Key dari <span class="font-mono">aistudio.google.com</span>. Sistem otomatis melacak <strong>sisa limit harian tiap key</strong> &amp; pindah ke key berikutnya bila terkena <strong>429 Limit Habis</strong>, sekaligus tersinkronisasi ke ke-22 Style Animation Kit!</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <button type="button" id="btn-gm-check-active"
                                class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-emerald-200 bg-white px-3 text-[11px] font-extrabold text-emerald-700 transition hover:bg-emerald-600 hover:text-white disabled:opacity-60">
                                <span>Cek Limit &amp; Tes Aktif</span>
                            </button>
                            <button type="button" id="btn-gm-reset-all"
                                class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-[11px] font-bold text-slate-700 transition hover:bg-slate-200 disabled:opacity-60">
                                <span>Reset Hitungan</span>
                            </button>
                        </div>
                    </div>
                    <div id="gm-tab-feedback" class="mt-2.5 hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>
                </div>

                {{-- Tambah API Key Google AI Studio Baru --}}
                <form id="gm-add-account-form" class="rounded-2xl border border-blue-200/80 bg-white p-4 space-y-2.5">
                    <p class="text-xs font-extrabold text-blue-950">+ Tambah API Key Google AI Studio Baru (Terenkripsi AES-256)</p>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                        <label class="block sm:col-span-3">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Nama / Label Key</span>
                            <input id="gm-new-name" type="text" placeholder="Misal: Gmail Utama / Cadangan 2"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                        </label>
                        <label class="block sm:col-span-4">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">API Key Google AI Studio</span>
                            <input id="gm-new-key" type="text" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                                style="-webkit-text-security: disc;"
                                placeholder="AIzaSy... / AQ.Ab8R..."
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 font-mono text-xs text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                        </label>
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Limit / Hari</span>
                            <input id="gm-new-limit" type="number" min="1" max="100000" value="15"
                                title="Batas request TTS per hari (Gratis biasanya 15 req/hari, Paid bisa 100–1000)"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-800 focus:border-blue-500 focus:outline-none">
                        </label>
                        <div class="sm:col-span-3">
                            <button id="btn-gm-add-account" type="submit"
                                class="inline-flex h-10 w-full cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-3 text-xs font-extrabold text-white transition hover:bg-emerald-700 disabled:opacity-60">
                                Simpan &amp; Aktifkan
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Daftar Multi-Key Google AI Studio Tersimpan --}}
                <div class="rounded-2xl border border-blue-200/80 bg-white p-4 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <p class="text-xs font-extrabold text-blue-950">Daftar API Key Google AI Studio Tersimpan</p>
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[9.5px] font-extrabold text-emerald-800">Multi-Key Auto-Rotasi</span>
                        </div>
                        <span class="text-[10.5px] font-semibold text-slate-500">Reset otomatis tiap ganti hari • Bisa pilih manual atau rotasi otomatis</span>
                    </div>
                    <div id="gm-accounts-list" class="space-y-2"></div>
                </div>

                {{-- Pengaturan Default Suara & Mesin TTS --}}
                <form id="gm-voice-defaults-form" class="rounded-2xl border border-blue-200/80 bg-white p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-blue-950">Pengaturan Mesin Suara &amp; Karakter Gemini TTS</p>
                        <button id="btn-gm-save-voices" type="submit"
                            class="inline-flex h-9 cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-3.5 text-[11px] font-extrabold text-white transition hover:bg-blue-700 disabled:opacity-60">
                            Simpan Pilihan Suara
                        </button>
                    </div>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Mesin Suara Utama (TTS)</span>
                            <select id="gm-tts-provider" data-branded-select autocomplete="off"
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-800">
                                <option value="gemini_tts" @selected($gmTtsProv === 'gemini_tts')>Google AI Studio (Gemini TTS · Multi-Key)</option>
                                <option value="elevenlabs" @selected($gmTtsProv === 'elevenlabs')>ElevenLabs v4 (Indonesia Alami)</option>
                                <option value="auto" @selected($gmTtsProv === 'auto')>Auto (Key Aktif + Edge-TTS)</option>
                                <option value="edge_tts" @selected($gmTtsProv === 'edge_tts')>Edge-TTS Gratis</option>
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Suara Default Gemini TTS</span>
                            <select id="gm-voice-default" data-branded-select autocomplete="off"
                                class="kantor-select h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800">
                                @foreach (\App\Support\Floor2ContentCatalog::geminiTtsVoices() as $gvKey => $gvLabel)
                                    <option value="{{ $gvKey }}" @selected($gmVoiceDef === $gvKey)>{{ $gvLabel }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </form>
            </div>

            {{-- TAB 3: PROFIL BRAND WHITE-LABEL & AKUN ADMIN --}}
            <div data-ai-setup-panel="brand" class="hidden space-y-3.5">
                <form id="brand-profile-settings-form" method="POST" action="{{ route('ai-settings.brand-profile') }}"
                    class="space-y-3.5 rounded-2xl border border-blue-200/90 bg-white p-4">
                    @csrf
                    <input type="hidden" name="floor" value="{{ $activeFloor ?? 1 }}">

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <h4 class="text-[13px] font-extrabold text-blue-950">Identitas Kantor White-Label &amp; Profil Bos</h4>
                            <p class="mt-0.5 text-[11px] text-slate-600">Ubah nama aplikasi, tagline gedung 3D, nama panggilan Bos, dan kredensial login admin tanpa menyentuh kode atau <code class="font-mono">.env</code>.</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-blue-100 px-2.5 py-0.5 text-[10px] font-extrabold text-blue-800">1-Klik White-Label</span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Nama Brand Kantor</span>
                            <input type="text" name="brand_name" required minlength="2" maxlength="60"
                                value="{{ $brandName }}"
                                placeholder="Contoh: Studio AI Nusantara"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-900 focus:border-blue-500 focus:outline-none">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Subtitle / Tagline Brand</span>
                            <input type="text" name="brand_subtitle" maxlength="80"
                                value="{{ $brandSubtitle }}"
                                placeholder="Contoh: AI SOFTWARE & CONTENT STUDIO"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:outline-none">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Nama Panggilan Bos</span>
                            <input type="text" name="owner_name" required minlength="2" maxlength="60"
                                value="{{ $displayOwnerName }}"
                                placeholder="Contoh: Bos Budi"
                                class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-900 focus:border-blue-500 focus:outline-none">
                        </label>
                    </div>

                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50/80 p-3">
                        <input type="checkbox" name="use_niche_channel_logos" value="1"
                            @checked($brand['use_niche_channel_logos'] ?? false)
                            class="mt-0.5 h-4 w-4 rounded accent-blue-600">
                        <div class="min-w-0">
                            <p class="font-extrabold text-slate-900">Gunakan Watermark Otomatis Niche Channel Bawaan (Cek Rumah / Sinyal Tubuh)</p>
                            <p class="mt-0.5 text-[11px] leading-relaxed text-slate-600">Matikan opsi ini jika Anda menggunakan aplikasi untuk brand/klien sendiri agar video Lantai 2 bersih tanpa logo channel bawaan (kecuali logo yang Anda upload sendiri).</p>
                        </div>
                    </label>

                    <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/30 p-3.5 space-y-3">
                        <div>
                            <p class="text-xs font-extrabold text-blue-950">Keamanan Login Admin (Email &amp; Password)</p>
                            <p class="text-[11px] text-slate-600">Kosongkan kolom password baru jika hanya ingin mengubah nama brand atau email.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Email Login Admin</span>
                                <input type="email" name="email" maxlength="190"
                                    value="{{ auth()->user()?->email }}"
                                    placeholder="admin@domain-anda.com"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Password Baru (Min. 8 Karakter)</span>
                                <input type="password" name="new_password" minlength="8" maxlength="120" autocomplete="new-password"
                                    placeholder="Kosongkan jika tetap"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                            <label class="block">
                                <span class="mb-1 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Konfirmasi Password Baru</span>
                                <input type="password" name="new_password_confirmation" minlength="8" maxlength="120" autocomplete="new-password"
                                    placeholder="Ulangi password baru"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                        </div>
                    </div>

                    <div id="brand-profile-feedback" class="hidden rounded-xl border px-3 py-2 text-[11px] font-bold"></div>

                    <button type="submit" id="btn-save-brand-profile"
                        class="inline-flex min-h-[42px] w-full cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-4 py-2 text-xs font-extrabold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700 disabled:opacity-60 sm:text-sm">
                        Simpan Profil, White-Label &amp; Akun Admin
                    </button>
                </form>
            </div>

            {{-- TAB 4: PANDUAN INSTALASI LOKAL PC (MAC / WINDOWS / LINUX) & VPS PRODUCTION --}}
            <div data-ai-setup-panel="guide" class="hidden space-y-3">
                {{-- Dependency Health Checker Lintas OS (Mac / Windows / Linux) --}}
                <div class="rounded-2xl border border-blue-200 bg-white p-4 space-y-2.5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <h4 class="text-xs font-extrabold text-blue-950">Cek Kesiapan PC Otomatis (macOS • Windows • Linux)</h4>
                            <p class="text-[11px] text-slate-600">Periksa PHP, Node.js, Python, FFmpeg, Chrome, Engine AI, dan Database dalam 1 klik.</p>
                        </div>
                        <button type="button" id="btn-check-system-health"
                            data-url="{{ route('system.health') }}"
                            class="inline-flex min-h-[34px] cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-1.5 text-[11px] font-extrabold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-60">
                            <span>Cek Kesiapan PC Sekarang</span>
                        </button>
                    </div>
                    <p id="system-health-summary" class="text-[11px] font-semibold text-slate-600">Klik tombol di atas untuk memeriksa kesiapan perangkat Anda.</p>
                    <div id="system-health-list" class="grid grid-cols-1 gap-2 sm:grid-cols-2"></div>
                    <script>
                        (function () {
                            const btn = document.getElementById('btn-check-system-health');
                            if (!btn || btn.dataset.bound === '1') return;
                            btn.dataset.bound = '1';
                            btn.addEventListener('click', async () => {
                                const sumEl = document.getElementById('system-health-summary');
                                const listEl = document.getElementById('system-health-list');
                                btn.disabled = true;
                                if (sumEl) sumEl.textContent = 'Memeriksa komponen sistem...';
                                try {
                                    const res = await fetch(btn.dataset.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                                    const data = await res.json();
                                    if (sumEl) sumEl.textContent = data.summary || 'Pemeriksaan selesai.';
                                    if (listEl && Array.isArray(data.checks)) {
                                        listEl.textContent = '';
                                        data.checks.forEach((chk) => {
                                            const card = document.createElement('div');
                                            card.className = 'rounded-xl border p-2.5 ' + (chk.ok ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/60');
                                            const top = document.createElement('div');
                                            top.className = 'flex items-center justify-between gap-2';
                                            const lbl = document.createElement('span');
                                            lbl.className = 'text-[11px] font-extrabold text-slate-800';
                                            lbl.textContent = chk.label || '';
                                            const pill = document.createElement('span');
                                            pill.className = 'rounded-full px-2 py-0.5 text-[9.5px] font-extrabold ' + (chk.ok ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800');
                                            pill.textContent = chk.ok ? 'Siap ✓' : (chk.required ? 'Perlu Pasang' : 'Opsional');
                                            top.append(lbl, pill);
                                            const det = document.createElement('p');
                                            det.className = 'mt-1 truncate text-[10.5px] text-slate-600';
                                            det.textContent = chk.detail || '';
                                            card.append(top, det);
                                            if (!chk.ok && chk.install_hint) {
                                                const hint = document.createElement('p');
                                                hint.className = 'mt-1 font-mono text-[10px] text-blue-700';
                                                hint.textContent = chk.install_hint;
                                                card.appendChild(hint);
                                            }
                                            listEl.appendChild(card);
                                        });
                                    }
                                } catch {
                                    if (sumEl) sumEl.textContent = 'Gagal memeriksa kesiapan PC.';
                                } finally {
                                    btn.disabled = false;
                                }
                            });
                        })();
                    </script>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-white p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-extrabold text-blue-950">A. Instalasi 1-Klik di PC Lokal (macOS / Linux / Windows WSL2)</h4>
                            <p class="text-[11px] text-slate-600">Otomatis pasang Composer, SQLite + Akun Default, Venv Python Video/TTS, Remotion Studio, Playwright &amp; Build UI.</p>
                        </div>
                        <button type="button" data-copy-text="bash scripts/setup-local.sh"
                            class="shrink-0 cursor-pointer rounded-lg bg-blue-600 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-blue-700">
                            Salin Perintah
                        </button>
                    </div>
                    <pre class="overflow-x-auto rounded-xl bg-slate-950 p-3 font-mono text-[11px] leading-relaxed text-emerald-300">git clone &lt;repo-anda&gt; kantor-ai &amp;&amp; cd kantor-ai
bash scripts/setup-local.sh
composer run dev</pre>
                    <p class="text-[10.5px] text-slate-500">Buka <code class="font-mono text-blue-700 dark:text-sky-300">http://127.0.0.1:8000</code> • Login default: <code class="font-mono">admin@kantor-ai.local</code> / <code class="font-mono">KantorAI!2026</code> • Lalu tempel API Key Gemini/Claude/OpenRouter di tab 1.</p>
                </div>

                <div class="rounded-2xl border border-blue-200 bg-white p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-extrabold text-blue-950">B. Deploy Production di Ubuntu/Debian VPS (Nginx + Supervisor)</h4>
                            <p class="text-[11px] text-slate-600">Menyiapkan PHP 8.3+, Node 20+, Python3 + FFmpeg + Chromium, Nginx reverse proxy, dan 2 Queue Worker paralel (Lantai 1 &amp; Lantai 2 jalan bersamaan tanpa saling tunggu).</p>
                        </div>
                        <button type="button" data-copy-text="sudo bash scripts/setup-vps.sh domain-anda.com"
                            class="shrink-0 cursor-pointer rounded-lg bg-blue-600 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-blue-700">
                            Salin Perintah
                        </button>
                    </div>
                    <pre class="overflow-x-auto rounded-xl bg-slate-950 p-3 font-mono text-[11px] leading-relaxed text-sky-300">sudo bash scripts/setup-vps.sh kantor.domain-anda.com</pre>
                    <p class="text-[10.5px] text-slate-500">Dokumentasi lengkap langkah demi langkah juga tersimpan di file <code class="font-mono">PANDUAN-INSTALASI.md</code> pada root aplikasi.</p>
                </div>
            </div>
        </div>
    </dialog>

    {{-- MODAL 5: STUDIO IDE & WORKSPACE EXPLORER --}}
    <dialog id="project-folder-modal"
        class="roblox-dialog ka-modal-ide m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
        <div
            class="shrink-0 flex items-center justify-between gap-3 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 id="folder-modal-title" class="truncate text-sm font-extrabold">Memuat folder proyek...</h3>
                    <span id="folder-modal-status"
                        class="shrink-0 rounded-md bg-white/95 px-2 py-0.5 text-[10px] font-extrabold text-blue-800"></span>
                </div>
                <p id="folder-modal-path" class="mt-0.5 truncate font-mono text-[10px] text-blue-100/90"></p>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
                <a id="folder-btn-zip" href="#"
                    class="hidden min-h-[30px] shrink-0 items-center gap-1 rounded-lg bg-white/15 px-2.5 text-[11px] font-bold text-white ring-1 ring-white/25 transition hover:bg-white hover:text-blue-800"
                    title="Unduh seluruh source code & dokumen proyek (.zip)">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span class="hidden sm:inline">ZIP</span>
                </a>
                <button type="button" data-close-modal="project-folder-modal"
                    class="inline-flex min-h-[30px] cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 transition hover:bg-white hover:text-blue-800">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    <span>Tutup</span>
                </button>
            </div>
        </div>

        <div class="ka-chat-filterbar no-scrollbar shrink-0 flex items-center justify-start overflow-x-auto border-b px-4 py-2 text-[11px] sm:justify-center">
            <div class="ka-segmented-tray inline-flex shrink-0 items-center gap-1 rounded-xl p-1">
                <button type="button" data-folder-tab="files"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-3 py-1.5 font-bold text-white">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                    </svg>
                    <span>File (<span id="folder-count-files">0</span>)</span>
                </button>
                <button type="button" data-folder-tab="preview"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3 py-1.5 font-bold text-blue-800 hover:bg-blue-100">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253" />
                    </svg>
                    <span id="folder-tab-preview-label">Live Web &amp; APK</span>
                </button>
                <button type="button" data-folder-tab="screenshots"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3 py-1.5 font-bold text-blue-800 hover:bg-blue-100">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                    </svg>
                    <span><span id="folder-tab-ss-label">Screenshot</span> (<span id="folder-count-ss">0</span>)</span>
                </button>
                <button type="button" data-folder-tab="audit"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3 py-1.5 font-bold text-blue-800 hover:bg-blue-100">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                    <span><span id="folder-tab-audit-label">Audit &amp; Revisi</span> (<span id="folder-count-audit">0</span>)</span>
                </button>
                <button type="button" data-folder-tab="chat"
                    class="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-xl border border-indigo-200 bg-white px-3 py-1.5 font-bold text-indigo-800 hover:bg-indigo-100">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                    </svg>
                    <span>Asisten AI</span>
                    <span id="folder-chat-running-dot" class="hidden h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                </button>
            </div>
        </div>

        <div class="ka-modal-scroll w-full p-3.5 text-xs sm:p-4">
            <div id="folder-panel-files" class="grid w-full grid-cols-1 gap-3.5">
                <div class="min-w-0 space-y-2.5">
                    <div>
                        <p class="mb-1 text-[10px] font-extrabold uppercase tracking-wider text-blue-800">Dokumen Utama</p>
                        <div id="folder-artifacts-list" class="space-y-1"></div>
                    </div>
                    <div class="flex min-h-0 flex-1 flex-col">
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-blue-800">Folder Workspace
                            </p>
                            <button type="button" id="folder-btn-collapse-all"
                                class="cursor-pointer text-[10px] font-bold text-blue-600 hover:underline">
                                Tutup Semua
                            </button>
                        </div>
                        <input id="folder-file-search" type="search" placeholder="Cari file (mis. Product, PRD, web.php)..."
                            class="mb-1.5 w-full rounded-xl border border-blue-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                        <div id="folder-tree-list"
                            class="max-h-[260px] flex-1 space-y-0.5 overflow-y-auto rounded-xl border border-blue-100 bg-blue-50/30 p-2 md:max-h-none">
                        </div>
                    </div>
                </div>

                <div class="flex min-w-0 w-full flex-col overflow-hidden rounded-xl border border-blue-100 bg-slate-50">
                    <div class="shrink-0 flex w-full items-center justify-between gap-2 border-b border-blue-100 bg-white px-3 py-2">
                        <span id="folder-preview-filename"
                            class="truncate font-mono text-[11px] font-bold text-blue-950">Pilih file di kiri</span>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" id="folder-preview-copy"
                                class="hidden cursor-pointer items-center gap-1 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold text-blue-700 transition hover:bg-blue-100">
                                <span>Salin</span>
                            </button>
                            <a id="folder-preview-download" href="#"
                                class="hidden rounded-lg bg-blue-600 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-blue-700">
                                Unduh
                            </a>
                        </div>
                    </div>
                    <div id="folder-preview-body"
                        class="min-h-0 w-full flex-1 overflow-auto p-3.5 font-mono text-[11px] leading-relaxed text-slate-800">
                        <p class="font-sans text-slate-500">Klik folder atau cari nama file untuk melihat isi hasilnya.</p>
                    </div>
                </div>
            </div>

            <div id="folder-panel-preview" class="hidden space-y-3">
                <div id="folder-floor1-preview" class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <div class="flex flex-col justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50/40 p-3.5">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="text-xs font-extrabold text-blue-950">Live Preview Web</h4>
                                    <p id="preview-stack-label" class="truncate text-[11px] text-slate-600">Mendeteksi stack web...</p>
                                </div>
                                <span id="preview-status-badge"
                                    class="shrink-0 whitespace-nowrap rounded-full bg-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">Mati</span>
                            </div>

                            <p id="preview-feedback"
                                class="mt-2.5 hidden rounded-lg border border-blue-100 bg-white px-2.5 py-1.5 text-[11px] leading-relaxed font-medium text-blue-800"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" id="preview-start-btn"
                                class="inline-flex min-h-[34px] shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl bg-blue-600 px-3 py-1.5 text-[11px] font-extrabold text-white shadow-xs hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                <span>Jalankan &amp; Buka Web</span>
                            </button>
                            <a id="preview-open-link" href="#" target="_blank" rel="noopener noreferrer"
                                class="hidden min-h-[34px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-[11px] font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white">
                                <span id="preview-open-link-label">Buka URL Preview</span>
                            </a>
                            <a id="preview-open-web-link" href="#" target="_blank" rel="noopener noreferrer"
                                class="hidden min-h-[34px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border border-blue-300 bg-blue-50 px-3 py-1.5 text-[11px] font-bold text-blue-800 hover:bg-blue-600 hover:text-white">
                                <span>Buka Web &amp; Admin</span>
                            </a>
                            <button type="button" id="preview-stop-btn"
                                class="hidden min-h-[34px] shrink-0 cursor-pointer items-center whitespace-nowrap rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-50">
                                Matikan
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50/40 p-3.5">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="text-xs font-extrabold text-blue-950">Build &amp; Unduh APK Android</h4>
                                    <p id="apk-status-label" class="truncate text-[11px] text-slate-600">Mengecek kode mobile...</p>
                                </div>
                                <span id="apk-count-badge"
                                    class="shrink-0 whitespace-nowrap rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold text-blue-700 ring-1 ring-blue-200">0
                                    APK</span>
                            </div>

                            <div id="apk-progress-wrap" class="mt-2.5 hidden rounded-xl border border-blue-200 bg-white p-2.5">
                                <div class="mb-1 flex items-center justify-between text-[11px] font-bold">
                                    <span class="text-blue-900">Progres Build APK</span>
                                    <span id="apk-progress-percent" class="font-mono text-blue-700">0%</span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-blue-100">
                                    <div id="apk-progress-bar"
                                        class="h-full rounded-full bg-gradient-to-r from-blue-600 to-sky-400 transition-all duration-300"
                                        style="width: 0%"></div>
                                </div>
                                <p class="mt-1.5 text-[10px] font-medium text-slate-500">
                                    Aman jika ditutup — build tetap berjalan di background worker selama <code
                                        class="font-mono">queue:work</code> aktif.
                                </p>
                            </div>

                            <div id="apk-files-list" class="mt-2.5 space-y-1.5"></div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <button type="button" id="apk-build-btn"
                                class="inline-flex min-h-[34px] shrink-0 cursor-pointer items-center gap-1.5 whitespace-nowrap rounded-xl bg-blue-600 px-3 py-1.5 text-[11px] font-extrabold text-white shadow-xs hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                <span>Build APK Release</span>
                            </button>
                            <a id="preview-zip-btn" href="#"
                                class="inline-flex min-h-[34px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-xl border border-blue-200 bg-white px-3 py-1.5 text-[11px] font-bold text-blue-700 hover:bg-blue-50">
                                <span>Unduh ZIP Proyek</span>
                            </a>
                        </div>
                    </div>

                    <div id="preview-embed-wrap"
                        class="col-span-full hidden rounded-2xl border border-blue-200 bg-slate-100 p-3">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[11px] font-extrabold text-blue-950">Preview Langsung Dalam Frame</span>
                                <div id="preview-target-switcher"
                                    class="hidden items-center gap-1 rounded-lg bg-white p-0.5 ring-1 ring-blue-200 text-[10px] font-bold">
                                    <button type="button" data-preview-target="mobile"
                                        class="cursor-pointer rounded-md bg-blue-600 px-2.5 py-1 text-white">Emulator
                                        Mobile</button>
                                    <button type="button" data-preview-target="web"
                                        class="cursor-pointer rounded-md px-2.5 py-1 text-blue-800 hover:bg-blue-50">Web
                                        Utama &amp; Admin</button>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-bold">
                                <button type="button" data-preview-device="desktop"
                                    class="shrink-0 cursor-pointer whitespace-nowrap rounded-lg bg-blue-600 px-2.5 py-1 text-white">Desktop</button>
                                <button type="button" data-preview-device="portrait"
                                    class="shrink-0 cursor-pointer whitespace-nowrap rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-blue-800 hover:bg-blue-50">HP 390px</button>
                                <button type="button" data-preview-device="landscape"
                                    class="shrink-0 cursor-pointer whitespace-nowrap rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-blue-800 hover:bg-blue-50">Landscape</button>
                                <button type="button" id="preview-fullscreen-btn" aria-pressed="false"
                                    class="inline-flex shrink-0 cursor-pointer items-center gap-1 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-white transition hover:bg-blue-700">
                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                                    </svg>
                                    <span data-preview-fs-label>Layar Penuh Preview</span>
                                </button>
                            </div>
                        </div>
                        <div id="preview-embed-stage"
                            class="flex justify-center overflow-auto rounded-xl border border-slate-300 bg-slate-900/5 p-2">
                            <iframe id="preview-embed-iframe" src="about:blank" title="Live Preview App"
                                class="h-[480px] w-full rounded-lg border border-slate-300 bg-white shadow-sm transition-all"></iframe>
                        </div>
                    </div>
                </div>

                <div id="folder-floor2-preview" class="hidden w-full grid-cols-1 gap-3.5 md:grid-cols-12">
                    <div class="rounded-2xl border border-blue-200 bg-blue-50/40 p-3.5 space-y-2.5 md:col-span-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0">
                                <h4 id="ugc-preview-title" class="text-xs font-extrabold text-blue-950">Video Studio 9:16 &amp;
                                    Storyboard</h4>
                                <p id="ugc-preview-meta" class="text-[11px] text-slate-600">Memuat info produksi Studio...</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5">
                                <button type="button" id="ugc-safezone-toggle-btn" aria-pressed="false"
                                    class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-[10px] font-extrabold text-blue-800 transition hover:bg-blue-50">
                                    <span>Safe-Zone TikTok/Reels</span>
                                </button>
                                <span id="ugc-preview-badge"
                                    class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[10px] font-bold text-blue-800">9:16
                                    Studio</span>
                            </div>
                        </div>
                        <div id="ugc-preview-player-box"
                            class="relative flex items-center justify-center rounded-2xl border border-dashed border-blue-200 bg-white p-3 text-center text-[11px] text-slate-600">
                            Belum ada file MP4 dirender.
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-0.5">
                            <a id="ugc-storyboard-btn" href="#" target="_blank" rel="noopener noreferrer"
                                class="hidden items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-blue-700">
                                <span>Buka Storyboard 9:16</span>
                            </a>
                            <a id="ugc-mp4-download-btn" href="#"
                                class="hidden items-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-600 hover:text-white">
                                <span>Unduh Video MP4</span>
                            </a>
                        </div>
                    </div>

                    <div class="flex flex-col justify-between rounded-2xl border border-blue-200 bg-blue-50/40 p-3.5 space-y-2.5 md:col-span-6">
                        <div class="space-y-2.5">
                            <div>
                                <h4 id="ugc-pack-title" class="text-xs font-extrabold text-blue-950">Paket Konten &amp; Rencana Studio</h4>
                                <p class="text-[11px] text-slate-600">Akses cepat naskah, skenario produksi, &amp; caption siap posting.</p>
                            </div>
                            <div id="ugc-repliz-panel" class="hidden rounded-xl border border-emerald-200 bg-emerald-50/60 p-2.5 space-y-1.5"></div>
                            <div id="ugc-quick-files" class="space-y-1.5"></div>
                        </div>
                        <div class="pt-1">
                            <a id="ugc-zip-btn" href="#"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50">
                                <span>Unduh ZIP Proyek Studio</span>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Deploy / Push Proyek ke GitHub (Khusus Lantai 1 Software House — Buka-Tutup Rapi) --}}
                <details id="github-deploy-card" class="ka-collapse group rounded-xl border border-slate-200 bg-slate-50/70">
                    <summary class="flex cursor-pointer select-none items-center justify-between gap-2 px-3.5 py-2.5">
                        <div class="flex min-w-0 flex-wrap items-center gap-2">
                            <h4 class="text-xs font-extrabold text-slate-900">Deploy &amp; Push ke GitHub</h4>
                            <a id="github-repo-link" href="#" target="_blank" rel="noopener noreferrer"
                                class="hidden items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800 hover:bg-emerald-200">
                                Buka Repo GitHub
                            </a>
                        </div>
                        <span class="ka-chevron-box group-open:rotate-180">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </span>
                    </summary>
                    <div class="border-t border-slate-200 p-3.5">
                        <p id="github-deploy-meta" class="text-[11px] text-slate-500">Push workspace proyek ini langsung
                            ke repo GitHub (buat repo baru otomatis jika memakai Token).</p>
                        <form id="github-deploy-form" class="mt-2.5 grid grid-cols-1 gap-2.5 sm:grid-cols-12 sm:items-end">
                            <label class="block sm:col-span-7">
                                <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Nama Repo
                                    / URL GitHub (Otomatis dari Judul, Bisa Diedit)</span>
                                <input type="text" id="github-repo-input" required
                                    placeholder="game-explore-nusantara-2d atau https://github.com/user/repo.git"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                            <label class="block sm:col-span-2">
                                <span
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Branch</span>
                                <input type="text" id="github-branch-input" value="main"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                            <label class="block sm:col-span-3">
                                <span
                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Visibilitas
                                    Repo Baru</span>
                                <select id="github-visibility-input" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-2.5 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:outline-none">
                                    <option value="private">Private (Aman)</option>
                                    <option value="public">Public</option>
                                </select>
                            </label>
                            <label class="block sm:col-span-5">
                                <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">GitHub
                                    Token (Opsional jika Repo Baru / Privat)</span>
                                <input type="password" id="github-token-input" autocomplete="off"
                                    placeholder="ghp_... atau github_pat_..."
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                            <label class="block sm:col-span-5">
                                <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-600">Pesan
                                    Commit (Opsional)</span>
                                <input type="text" id="github-commit-input" placeholder="Deploy dari Kantorku Ai..."
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                            </label>
                            <div class="sm:col-span-2">
                                <button type="submit" id="github-deploy-btn"
                                    class="inline-flex h-9 w-full cursor-pointer items-center justify-center rounded-xl bg-slate-900 px-3 text-xs font-extrabold text-white shadow-xs transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                                    Push GitHub
                                </button>
                            </div>
                        </form>
                        <p id="github-deploy-feedback" class="mt-2 hidden rounded-xl px-3 py-2 text-[11px] font-semibold"></p>
                    </div>
                </details>
            </div>

            <div id="folder-panel-screenshots" class="hidden space-y-3">
                <div id="folder-screenshots-grid" class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3"></div>
            </div>

            <div id="folder-panel-audit" class="hidden grid-cols-1 gap-3 md:grid-cols-2">
                <div>
                    <h4 id="folder-findings-heading"
                        class="mb-1.5 text-[11px] font-extrabold uppercase tracking-wider text-blue-800">Temuan Audit QA
                        &amp; Security</h4>
                    <div id="folder-findings-list" class="space-y-1.5"></div>
                </div>
                <div>
                    <h4 id="folder-revisions-heading" class="mb-1.5 text-[11px] font-extrabold uppercase tracking-wider text-blue-800">Riwayat Revisi
                        Klien</h4>
                    <div id="folder-revisions-list" class="space-y-1.5"></div>
                </div>
            </div>

            <div id="folder-panel-chat" class="hidden flex-col gap-3">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-indigo-200 bg-indigo-50/70 px-3.5 py-2.5">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-indigo-950">Asisten AI Proyek (Copilot Langsung)</span>
                            <span id="project-chat-status-badge"
                                class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-indigo-200">Siap Tanya</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-slate-600">
                            Tanya apa saja, kirim screenshot, suruh jalankan tes/audit, atau cek apakah semua revisi &amp; fitur proyek sudah aman.
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button type="button" id="project-chat-stop-btn"
                            class="hidden cursor-pointer items-center gap-1 rounded-xl border border-rose-300 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-600 hover:text-white">
                            Hentikan
                        </button>
                        <button type="button" id="project-chat-clear-btn"
                            class="cursor-pointer rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                            Reset Chat
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button type="button"
                        data-chat-preset="Periksa keseluruhan UI/UX Web, Admin, dan Mobile App proyek ini vs lampiran referensi & standar produk mahal. Laporkan jujur mana yang masih kurang dan berapa skor layaknya."
                        class="cursor-pointer rounded-full border border-indigo-200 bg-white px-2.5 py-1 text-[10px] font-bold text-indigo-800 hover:bg-indigo-50">
                        Cek UI/UX &amp; Referensi
                    </button>
                    <button type="button"
                        data-chat-preset="Jalankan semua automated test, pint/analyze, serta audit_ui_fast.mjs & audit_security_fast.php sekarang. Laporkan hasil riil & cek apakah storage/logs/laravel.log ada error."
                        class="cursor-pointer rounded-full border border-indigo-200 bg-white px-2.5 py-1 text-[10px] font-bold text-indigo-800 hover:bg-indigo-50">
                        Jalankan Semua Tes &amp; Cek Log
                    </button>
                    <button type="button"
                        data-chat-preset="Cek poin per poin docs/PRD.md, Brief awal, & seluruh Revisi {{ $displayOwnerName }} vs kode nyata saat ini: apakah semua fitur sudah ada & berjalan, atau ada yang belum dikerjakan?"
                        class="cursor-pointer rounded-full border border-indigo-200 bg-white px-2.5 py-1 text-[10px] font-bold text-indigo-800 hover:bg-indigo-50">
                        Cek Fitur PRD &amp; Revisi
                    </button>
                    <button type="button"
                        data-chat-preset="Periksa menyeluruh keamanan RBAC/anti-IDOR, DB::transaction + lockForUpdate, SQLite lock, Mobile form error handling, & cek apakah semuanya aman untuk produksi."
                        class="cursor-pointer rounded-full border border-indigo-200 bg-white px-2.5 py-1 text-[10px] font-bold text-indigo-800 hover:bg-indigo-50">
                        Cek Keamanan &amp; Kode
                    </button>
                </div>

                <div id="project-chat-messages"
                    class="max-h-[300px] min-h-[190px] space-y-2.5 overflow-y-auto rounded-2xl border border-slate-200 bg-slate-50/70 p-3">
                    <p class="py-10 text-center text-[11px] text-slate-500">Memuat riwayat percakapan proyek...</p>
                </div>

                <form id="project-chat-form" class="space-y-2 rounded-2xl border border-indigo-200 bg-white p-2.5 shadow-xs">
                    <div id="project-chat-attach-preview" class="hidden flex-wrap gap-1.5"></div>
                    <textarea id="project-chat-input" rows="2"
                        placeholder="Tanya ke Asisten AI Proyek (Enter untuk kirim, Shift+Enter baris baru)..."
                        class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none"></textarea>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                            <svg class="h-3.5 w-3.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                            </svg>
                            <span>Lampirkan Screenshot / File</span>
                            <input id="project-chat-files" type="file" multiple
                                accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.md,.json,.log" class="hidden">
                        </label>
                        <button type="submit" id="project-chat-send-btn"
                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-extrabold text-white shadow-xs transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span>Kirim Tanya AI</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </dialog>

    {{-- MODAL 6: COMPACT SCREENSHOT LIGHTBOX --}}
    <dialog id="screenshot-lightbox"
        class="roblox-dialog m-auto max-h-[80dvh] w-[calc(100vw-1.25rem)] overflow-y-auto overflow-x-hidden rounded-2xl border border-blue-200 bg-white p-0 backdrop:bg-slate-950/80 sm:w-[calc(100vw-2.5rem)] sm:max-w-3xl">
        <div class="sticky top-0 z-20 flex items-center justify-between bg-blue-700 px-4 py-2.5 text-white">
            <span id="lightbox-title" class="truncate text-xs font-bold">Preview Screenshot</span>
            <div class="flex items-center gap-2">
                <a id="lightbox-download" href="#"
                    class="rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold text-blue-700 hover:bg-blue-50">Unduh</a>
                <button type="button" data-close-modal="screenshot-lightbox"
                    class="cursor-pointer rounded-lg bg-white/15 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-white hover:text-blue-800">Tutup</button>
            </div>
        </div>
        <div class="flex items-center justify-center overflow-auto bg-slate-100 p-3.5 sm:p-4">
            <img id="lightbox-image" src="" alt="Preview Screenshot"
                class="max-h-[68dvh] rounded-xl border border-slate-200 shadow-lg">
        </div>
    </dialog>

    @if ($isFloorTwo)
        {{-- MODAL 7: KIRIM PERINTAH MANUAL STUDIO (LANTAI 2 — OTOMATIS MENGIKUTI ISI & LAYAR) --}}
        <dialog id="ugc-campaign-modal" data-auto-open="{{ $hasUgcFormErrors ? 'true' : 'false' }}"
            class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
            <div
                class="shrink-0 flex items-center justify-between gap-2 bg-blue-700 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-extrabold">Kirim Perintah Manual Studio</h3>
                    <p class="line-clamp-2 text-[11px] leading-snug text-blue-100 sm:truncate">Atur format, brief, durasi &amp; suara, lalu tugaskan tim Studio Lantai 2.</p>
                </div>
                <button type="button" data-close-modal="ugc-campaign-modal"
                    class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 hover:bg-white hover:text-blue-800">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    <span>Tutup</span>
                </button>
            </div>

            <form id="ugc-campaign-form" method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data"
                class="ka-modal-form text-xs">
                @csrf
                <input type="hidden" name="floor" value="2">
                <input type="hidden" name="target_type" value="video_ugc">
                <input type="hidden" name="stack_preset" value="ugc_video_pack">

                <div class="ka-modal-scroll space-y-3 p-4">

                @php
                    $checkedPlatforms = old('ugc_platforms', $floor2Settings['default_platforms'] ?? ['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video']);
                    $f2CatalogTypes = \App\Support\Floor2ContentCatalog::contentTypes();
                    $f2StylesGrouped = \App\Support\Floor2ContentCatalog::stylesByType();
                    $f2TopicsGrouped = \App\Support\Floor2ContentCatalog::topicsByType();
                    $f2SubtopicsGrouped = \App\Support\Floor2ContentCatalog::subtopicsByTopic();
                    $f2VoiceOptions = \App\Support\Floor2ContentCatalog::voiceOptions();
                    $f2ImageRatios = \App\Support\Floor2ContentCatalog::imageRatios();
                    $selectedContentType = old('content_type', $floor2Settings['default_content_type'] ?? 'video_ugc');
                    $selectedStyle = old('ugc_style', $floor2Settings['default_content_style'] ?? 'auto');
                    $selectedTopic = \App\Support\Floor2ContentCatalog::normalizeTopicForType(
                        $selectedContentType,
                        old('ugc_niche', $floor2Settings['default_niche'] ?? 'auto')
                    );
                    $selectedSubtopic = \App\Support\Floor2ContentCatalog::normalizeSubtopicForTopic(
                        $selectedTopic,
                        old('ugc_subtopic', $floor2Settings['default_subtopic'] ?? 'auto')
                    );
                    $selectedVoice = old('voice_gender', $floor2Settings['default_voice_gender'] ?? 'auto');
                    $selectedImageRatio = old('image_aspect_ratio', $floor2Settings['default_image_ratio'] ?? '4:5');
                    $activeStylesForModal7 = $f2StylesGrouped[$selectedContentType] ?? $f2StylesGrouped['video_ugc'];
                    $activeTopicGroupModal7 = $f2TopicsGrouped[$selectedContentType] ?? $f2TopicsGrouped['video_ugc'];
                    $activeSubtopicsModal7 = $f2SubtopicsGrouped[$selectedTopic] ?? $f2SubtopicsGrouped['auto'];
                    $f2ProductAudiences = \App\Support\Floor2ContentCatalog::productAudiences();
                    $selectedProductAudience = old('product_audience', $floor2Settings['default_product_audience'] ?? 'auto');
                @endphp

                <div class="space-y-2.5">
                    <div>
                        <label for="ugc-campaign-name" class="mb-1 block text-[10.5px] font-bold text-blue-950">Nama Proyek / Judul Studio <span class="text-rose-500">*</span></label>
                        <input id="ugc-campaign-name" name="name" type="text" required
                            value="{{ $submittedFloor === 2 ? old('name') : '' }}"
                            placeholder="Contoh: Sejarah Sulawesi Selatan atau Promo Blender Portable"
                            class="h-9 w-full rounded-xl border border-blue-200 bg-blue-50/30 px-3 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:bg-white focus:outline-none">
                    </div>

                    <div>
                        <span class="mb-1 block text-[10.5px] font-bold text-blue-950">Pilih Platform Target</span>
                        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-4">
                            @foreach ($platformOptions as $pKey => $pLabel)
                                <label
                                    class="flex cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 transition hover:border-blue-400 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-900">
                                    <input type="checkbox" name="ugc_platforms[]" value="{{ $pKey }}" @checked(in_array($pKey, (array) $checkedPlatforms, true)) class="h-3.5 w-3.5 shrink-0 rounded accent-blue-600">
                                    <span class="truncate">{{ $pLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label for="ugc-content-type" class="mb-1 block text-[10.5px] font-bold text-blue-950">Format Konten Studio</label>
                            <select id="ugc-content-type" name="content_type" data-branded-select data-f2-type-select
                                data-style-target="ugc-style" data-guide-target="ugc-style-guide" data-topic-target="ugc-niche"
                                data-topic-label-target="ugc-niche-label" data-subtopic-target="ugc-subtopic"
                                data-url-label-target="ugc-product-url-label" data-url-input-target="ugc-product-url"
                                data-upload-label-target="ugc-upload-label" data-upload-hint-target="ugc-upload-hint"
                                data-video-only-target="ugc-video-only-row" data-image-only-target="ugc-image-only-row"
                                data-product-audience-target="ugc-product-audience-wrap"
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ($f2CatalogTypes as $ctVal => $ctLabel)
                                    <option value="{{ $ctVal }}" @selected($selectedContentType === $ctVal)>{{ $ctLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label id="ugc-niche-label" for="ugc-niche"
                                class="mb-1 block text-[10.5px] font-bold text-blue-950">{{ $activeTopicGroupModal7['topic_label'] }}</label>
                            <select id="ugc-niche" name="ugc_niche" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ($activeTopicGroupModal7['options'] as $tpVal => $tpLabel)
                                    <option value="{{ $tpVal }}" @selected($selectedTopic === $tpVal)>{{ $tpLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ugc-subtopic" class="mb-1 block text-[10.5px] font-bold text-blue-950">Sub-Topik / Fokus Spesifik</label>
                            <select id="ugc-subtopic" name="ugc_subtopic" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ($activeSubtopicsModal7 as $stKey => $stLabel)
                                    <option value="{{ $stKey }}" @selected($selectedSubtopic === $stKey)>{{ $stLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ugc-style" class="mb-1 block text-[10.5px] font-bold text-blue-950">Style Visual &amp; Gaya Konten</label>
                            <select id="ugc-style" name="ugc_style" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ($activeStylesForModal7 as $stVal => $stMeta)
                                    <option value="{{ $stVal }}" @selected($selectedStyle === $stVal)>{{ $stMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="ugc-product-audience-wrap" class="{{ $selectedContentType === 'video_ugc' ? '' : 'hidden' }} sm:col-span-2">
                            <label for="ugc-product-audience" class="mb-1 block text-[10.5px] font-bold text-blue-950">Segmen Target Produk (Khusus UGC)</label>
                            <select id="ugc-product-audience" name="product_audience" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ($f2ProductAudiences as $audKey => $audLabel)
                                    <option value="{{ $audKey }}" @selected($selectedProductAudience === $audKey)>{{ $audLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <p id="ugc-style-guide" class="rounded-lg bg-blue-50/70 px-2.5 py-1.5 text-[11px] text-blue-900">
                        {{ ($activeStylesForModal7[$selectedStyle]['guide'] ?? reset($activeStylesForModal7)['guide'] ?? '') }}
                    </p>

                    <div>
                        <label id="ugc-product-url-label" for="ugc-product-url"
                            class="mb-1 block text-[11px] font-bold text-blue-950">{{ $activeTopicGroupModal7['url_label'] }}</label>
                        <input id="ugc-product-url" name="product_url" type="text" value="{{ old('product_url') }}"
                            placeholder="{{ $activeTopicGroupModal7['url_placeholder'] }}"
                            class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                    </div>

                    <div>
                        <label for="ugc-brief" class="mb-1 block text-[11px] font-bold text-blue-950">Prompt / Instruksi Konten Studio <span class="text-rose-500">*</span></label>
                        <textarea id="ugc-brief" name="brief" rows="3" required
                            placeholder="Tuliskan prompt / alur cerita, poin bahasan utama, angle visual, atau pesan yang wajib disampaikan..."
                            class="w-full rounded-xl border border-blue-200 bg-white px-3 py-2 text-xs leading-relaxed text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">{{ $submittedFloor === 2 ? old('brief') : '' }}</textarea>
                    </div>

                    <div>
                        <span id="ugc-upload-label" class="mb-1 block text-[10.5px] font-bold text-blue-950">{{ $activeTopicGroupModal7['upload_label'] }}</span>
                        <label for="ugc-attachments"
                            class="flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-blue-300 bg-blue-50/40 px-3 py-2 text-center transition hover:border-blue-600 hover:bg-blue-50">
                            <span class="font-bold text-blue-700">+ Pilih Foto, Gambar, atau Video Referensi (.jpg/.png/.mp4/.mov)</span>
                            <span id="ugc-upload-hint" class="mt-0.5 text-[10px] text-slate-500">{{ $activeTopicGroupModal7['upload_hint'] }}</span>
                            <input id="ugc-attachments" name="attachments[]" type="file" multiple
                                accept=".jpg,.jpeg,.png,.webp,.mp4,.mov,.webm,.mkv,.mp3,.wav,.m4a,.ogg,.pdf,.doc,.docx" data-file-preview="ugc-file-list" class="sr-only">
                        </label>
                        <ul id="ugc-file-list" class="mt-1.5 space-y-1 text-slate-600"></ul>
                    </div>
                </div>

                <div class="space-y-2.5 border-t border-slate-100 pt-2.5">
                    {{-- OPSIONAL: KARAKTER CERITA MULTI-PERAN (UTAMA / ANTAGONIS / PENDUKUNG) --}}
                    @php
                        $modalStoryChars = old('story_characters_json');
                        if (!is_string($modalStoryChars) || trim($modalStoryChars) === '') {
                            $modalStoryChars = json_encode($floor2Settings['default_story_characters'] ?? [], JSON_UNESCAPED_UNICODE);
                        }
                    @endphp
                    <div data-story-chars-editor class="rounded-xl border border-blue-200/80 bg-slate-50/70 p-2.5 space-y-2">
                        <input type="hidden" name="story_characters_json" data-story-chars-input value="{{ $modalStoryChars }}">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div>
                                <p class="text-[11px] font-extrabold text-blue-950">Karakter Cerita <span class="font-normal text-slate-500">(Opsional · Naskah &amp; Visual Otomatis Pakai Karakter Ini)</span></p>
                                <p class="text-[10px] text-slate-500">Boleh dikosongkan, atau tambah banyak karakter sekaligus (misal 2 Utama, 2 Antagonis, 2 Pendukung).</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1">
                                <button type="button" data-add-char-role="main"
                                    class="cursor-pointer rounded-lg bg-blue-600 px-2 py-1 text-[10px] font-extrabold text-white transition hover:bg-blue-700">+ Utama</button>
                                <button type="button" data-add-char-role="antagonist"
                                    class="cursor-pointer rounded-lg bg-rose-600 px-2 py-1 text-[10px] font-extrabold text-white transition hover:bg-rose-700">+ Antagonis</button>
                                <button type="button" data-add-char-role="supporting"
                                    class="cursor-pointer rounded-lg bg-amber-600 px-2 py-1 text-[10px] font-extrabold text-white transition hover:bg-amber-700">+ Pendukung</button>
                            </div>
                        </div>
                        <div data-story-chars-list class="space-y-1.5"></div>
                    </div>

                    <div id="ugc-video-only-row"
                        class="{{ $selectedContentType === 'image_design' ? 'hidden' : 'grid' }} grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label for="ugc-duration" class="mb-1 block text-[10.5px] font-bold text-blue-950">Durasi Video</label>
                            <select id="ugc-duration" name="ugc_duration" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ([
                                        5 => '5 Detik (Hook Singkat)',
                                        10 => '10 Detik (Standar Studio)',
                                        15 => '15 Detik (TikTok / Reels / Shopee)',
                                        20 => '20 Detik (Story + Demo)',
                                        30 => '30 Detik (Full Review)',
                                        45 => '45 Detik (Deep Review)',
                                        60 => '60 Detik (1 Menit • Storytelling)',
                                        90 => '90 Detik (1,5 Menit • Alur Utuh)',
                                        120 => '120 Detik (2 Menit • Deep Story)',
                                        180 => '180 Detik (3 Menit • Panjang Detail)',
                                        480 => '8 Menit (480 Detik • Minimal YouTube Panjang)',
                                        540 => '9 Menit (540 Detik • Dokumenter YouTube)',
                                        600 => '10 Menit (600 Detik • Dokumenter YouTube)',
                                        720 => '12 Menit (720 Detik • Deep Investigation)',
                                        900 => '15 Menit (900 Detik • Full Documentary)',
                                    ] as $durSec => $durLabel)
                                    <option value="{{ $durSec }}" @selected((int) old('ugc_duration', $floor2Settings['video_duration'] ?? 15) === $durSec)>{{ $durLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            @php
                                $selectedTtsProvider = old('tts_provider', $floor2Settings['tts_provider'] ?? 'elevenlabs');
                                $gmSumModal = $floor2Settings['gemini_tts_summary'] ?? ['total_remaining_today' => 0, 'total_daily_limit' => 0];
                            @endphp
                            <div class="mb-1.5 flex items-center justify-between gap-1">
                                <label for="ugc-tts-provider" class="block text-[10.5px] font-bold text-blue-950">Mesin Suara (TTS)</label>
                                <button type="button" data-open-ai-setup-tab="gemini_tts"
                                    class="cursor-pointer text-[10px] font-extrabold text-emerald-700 hover:underline">API Key Google ({{ $gmSumModal['total_remaining_today'] ?? 0 }}/{{ $gmSumModal['total_daily_limit'] ?? 0 }}) ↗</button>
                            </div>
                            <div class="mb-1.5 grid grid-cols-2 gap-1.5" role="radiogroup" aria-label="Pilih Google AI Studio atau ElevenLabs" data-tts-card-group="ugc-tts-provider">
                                <button type="button" role="radio" data-tts-card="gemini_tts" aria-checked="{{ $selectedTtsProvider === 'gemini_tts' ? 'true' : 'false' }}"
                                    class="flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border-2 px-2 py-1 text-[10.5px] font-extrabold transition {{ $selectedTtsProvider === 'gemini_tts' ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-300' }}">
                                    <span data-tts-check class="flex h-4 w-4 items-center justify-center rounded border text-[9.5px] {{ $selectedTtsProvider === 'gemini_tts' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">✓</span>
                                    <span>Google AI Studio</span>
                                </button>
                                <button type="button" role="radio" data-tts-card="elevenlabs" aria-checked="{{ $selectedTtsProvider === 'elevenlabs' ? 'true' : 'false' }}"
                                    class="flex cursor-pointer items-center justify-center gap-1.5 rounded-lg border-2 px-2 py-1 text-[10.5px] font-extrabold transition {{ $selectedTtsProvider === 'elevenlabs' ? 'border-indigo-500 bg-indigo-50 text-indigo-800' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                                    <span data-tts-check class="flex h-4 w-4 items-center justify-center rounded border text-[9.5px] {{ $selectedTtsProvider === 'elevenlabs' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">✓</span>
                                    <span>ElevenLabs</span>
                                </button>
                            </div>
                            <select id="ugc-tts-provider" name="tts_provider" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                <option value="gemini_tts" @selected($selectedTtsProvider === 'gemini_tts')>Google AI Studio (Gemini TTS · Multi-Key)</option>
                                <option value="elevenlabs" @selected($selectedTtsProvider === 'elevenlabs')>ElevenLabs v4 (Indonesia Alami)</option>
                                <option value="auto" @selected($selectedTtsProvider === 'auto')>Auto (Key Aktif + Edge-TTS)</option>
                                <option value="edge_tts" @selected($selectedTtsProvider === 'edge_tts')>Edge-TTS (Neural Gratis)</option>
                            </select>
                        </div>

                        <div>
                            <label for="ugc-voice-gender" class="mb-1 block text-[10.5px] font-bold text-blue-950">Pilihan Suara (Cewek / Cowok / Acak)</label>
                            <select id="ugc-voice-gender" name="voice_gender" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach ($f2VoiceOptions as $vgKey => $vgLabel)
                                    <option value="{{ $vgKey }}" @selected($selectedVoice === $vgKey)>{{ $vgLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ugc-voice-character" class="mb-1 block text-[10.5px] font-bold text-blue-950">Karakter Narator Spesifik <span class="font-normal text-slate-500">(Opsional · 1 Pilihan)</span></label>
                            <select id="ugc-voice-character" name="voice_character" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @php $selectedVoiceChar = old('voice_character', 'auto'); @endphp
                                <option value="auto" @selected($selectedVoiceChar === 'auto')>Ikuti Pilihan Suara / Auto Style</option>
                                <optgroup label="Google AI Studio (Gemini TTS)">
                                    @foreach (\App\Support\Floor2ContentCatalog::geminiTtsVoices() as $gvKey => $gvLabel)
                                        @if ($gvKey !== 'auto')
                                            <option value="{{ $gvKey }}" @selected($selectedVoiceChar === $gvKey)>{{ $gvLabel }}</option>
                                        @endif
                                    @endforeach
                                </optgroup>
                                <optgroup label="ElevenLabs — Cewek Indonesia">
                                    @foreach (\App\Support\Floor2ContentCatalog::elevenLabsFemaleVoices() as $vid => $vlabel)
                                        <option value="{{ $vid }}" @selected($selectedVoiceChar === $vid)>{{ $vlabel }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="ElevenLabs — Cowok Indonesia">
                                    @foreach (\App\Support\Floor2ContentCatalog::elevenLabsMaleVoices() as $vid => $vlabel)
                                        <option value="{{ $vid }}" @selected($selectedVoiceChar === $vid)>{{ $vlabel }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                        </div>

                        <div>
                            <label for="ugc-subtitle-style" class="mb-1 block text-[10.5px] font-bold text-blue-950">Desain Subtitle Video</label>
                            @php $selectedSubtitleStyle = old('subtitle_style', $floor2Settings['default_subtitle_style'] ?? 'auto'); @endphp
                            <select id="ugc-subtitle-style" name="subtitle_style" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach (\App\Support\Floor2ContentCatalog::subtitleStyles() as $subKey => $subLabel)
                                    <option value="{{ $subKey }}" @selected($selectedSubtitleStyle === $subKey)>{{ $subLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="ugc-custom-voice-id" class="mb-1 block text-[10.5px] font-bold text-blue-950">Custom Voice ID ElevenLabs <span class="font-normal text-slate-500">(Opsional)</span></label>
                            <input id="ugc-custom-voice-id" name="custom_voice_id" type="text"
                                value="{{ old('custom_voice_id', $floor2Settings['elevenlabs_custom_voice_id'] ?? '') }}"
                                placeholder="Kosongkan jika memilih dari dropdown, atau paste Voice ID dari ElevenLabs"
                                class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-mono text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                        </div>
                    </div>

                    <div id="ugc-image-only-row" class="{{ $selectedContentType === 'image_design' ? 'block' : 'hidden' }}">
                        <label for="ugc-image-ratio" class="mb-1 block text-[10.5px] font-bold text-blue-950">Rasio &amp; Format Desain
                            Gambar</label>
                        <select id="ugc-image-ratio" name="image_aspect_ratio" data-branded-select
                            class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                            @foreach ($f2ImageRatios as $irVal => $irLabel)
                                <option value="{{ $irVal }}" @selected($selectedImageRatio === $irVal)>{{ $irLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <div>
                            <label for="ugc-batch-count" class="mb-1 block text-[10.5px] font-bold text-blue-950">Jumlah Konten</label>
                            <select id="ugc-batch-count" name="ugc_batch_count" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @for ($b = 1; $b <= 5; $b++)
                                    <option value="{{ $b }}" @selected((int) old('ugc_batch_count', 1) === $b)>{{ $b }} Konten Sekaligus
                                    </option>
                                @endfor
                            </select>
                        </div>

                        <div>
                            <label for="ugc-engine" class="mb-1 block text-[10.5px] font-bold text-blue-950">Mode Render &amp; Reviewer</label>
                            <select id="ugc-engine" name="ugc_engine" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                <option value="ai_motion_studio" @selected(old('ugc_engine', $floor2Settings['video_driver'] ?? 'ai_motion_studio') === 'ai_motion_studio')>Auto Studio (Remotion / Motion / Desain PNG)</option>
                                <option value="storyboard_only" @selected(old('ugc_engine', $floor2Settings['video_driver'] ?? 'ai_motion_studio') === 'storyboard_only')>Script + Storyboard HTML + Paket Posting</option>
                            </select>
                        </div>
                    </div>

                    <div id="ugc-batch-items-wrap" class="hidden space-y-2 rounded-xl border border-blue-200 bg-slate-50/70 p-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-blue-950">Perintah Khusus Tiap Konten Batch (#2 – #N)</span>
                            <span class="text-[10px] font-semibold text-blue-700">Biar hasilnya beda-beda</span>
                        </div>
                        <div id="ugc-batch-items-list" class="space-y-2"></div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2 dark:border-slate-700 dark:bg-slate-800/90">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-slate-800 dark:text-slate-100">Logo &amp; Watermark Brand (Pojok Kanan Atas)</span>
                            <span class="rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold text-slate-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">Semua Opsional</span>
                        </div>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label for="ugc-brand-logo" class="mb-1 block text-[10.5px] font-bold text-slate-700">Upload Logo Brand (Pojok Kanan Atas)</label>
                                <input id="ugc-brand-logo" name="brand_logo" type="file" accept=".png,.jpg,.jpeg,.webp,.svg"
                                    class="block h-9 w-full cursor-pointer rounded-xl border border-blue-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-50 file:px-2 file:py-0.5 file:text-[10.5px] file:font-bold file:text-blue-700 hover:file:bg-blue-100">
                                @if (!empty($floor2Settings['has_brand_logo']))
                                    <p class="mt-1 text-[10px] font-semibold text-emerald-700">✓ Logo Studio default siap dipakai.</p>
                                @endif
                            </div>
                            <div>
                                <label for="ugc-watermark-text" class="mb-1 block text-[10.5px] font-bold text-slate-700">Watermark Akun (Di Bawah Logo)</label>
                                <input id="ugc-watermark-text" name="watermark_text" type="text"
                                    value="{{ old('watermark_text', $floor2Settings['watermark_text'] ?? '') }}"
                                    placeholder="Contoh: @studio.anda atau Nama Channel"
                                    class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs text-slate-900 placeholder-slate-400 focus:border-blue-600 focus:outline-none">
                            </div>
                        </div>
                        <p class="text-[10px] text-slate-500">Logo menyatu rapi dengan glass tint lembut &amp; bayangan halus di pojok kanan atas, plus watermark akun persis di bawahnya agar anti-cloning.</p>
                    </div>
                </div>
                </div>

                <div class="ka-modal-footer flex items-center justify-end gap-2 px-4 py-2.5">
                    <button type="button" data-close-modal="ugc-campaign-modal"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-blue-200 bg-slate-50 px-4 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit"
                        class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-blue-600 px-5 text-xs font-extrabold text-white shadow-md shadow-blue-600/25 transition hover:bg-blue-700 sm:flex-none">
                        <span>Tugaskan Tim Lantai 2 Sekarang</span>
                    </button>
                </div>
            </form>
        </dialog>

        {{-- MODAL 8A: PENGATURAN OTOMASI & STUDIO LANTAI 2 (OTOMATIS MENGIKUTI ISI & LAYAR) --}}
        <dialog id="floor2-settings-modal" data-auto-open="{{ $hasFloor2SettingsErrors ? 'true' : 'false' }}"
            class="roblox-dialog ka-modal-std ka-modal-locked m-auto rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-xs">
            <div
                class="shrink-0 flex items-center justify-between gap-2 bg-blue-700 bg-gradient-to-r from-blue-800 via-blue-700 to-blue-600 px-4 py-2.5 text-white">
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-extrabold">Pengaturan Otomasi &amp; Studio Lantai 2</h3>
                    <p class="line-clamp-2 text-[11px] leading-snug text-blue-100 sm:truncate">Atur format default, karakter suara, watermark, dan jadwal otomasi harian.</p>
                </div>
                <button type="button" data-close-modal="floor2-settings-modal"
                    class="inline-flex min-h-[30px] shrink-0 cursor-pointer items-center gap-1 rounded-lg bg-white/15 px-2.5 text-xs font-bold text-white ring-1 ring-white/25 hover:bg-white hover:text-blue-800">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                    <span>Tutup</span>
                </button>
            </div>

            <form id="floor2-settings-form" method="POST" action="{{ route('floor2.settings') }}" enctype="multipart/form-data" class="ka-modal-form text-xs">
                @csrf
                <input type="hidden" name="_section" value="autopilot">
                <input type="hidden" name="autopilot_batches_per_day" value="1">

                @php
                    $f2DefType = old('default_content_type', $floor2Settings['default_content_type'] ?? 'video_ugc');
                    $f2DefStyle = old('default_content_style', $floor2Settings['default_content_style'] ?? 'auto');
                    $f2TopicsByType = \App\Support\Floor2ContentCatalog::topicsByType();
                    $f2SubtopicsByTopic = \App\Support\Floor2ContentCatalog::subtopicsByTopic();
                    $f2DefTopicGroup = $f2TopicsByType[$f2DefType] ?? $f2TopicsByType['video_ugc'];
                    $f2DefTopic = \App\Support\Floor2ContentCatalog::normalizeTopicForType(
                        $f2DefType,
                        old('default_niche', $floor2Settings['default_niche'] ?? 'auto')
                    );
                    $f2DefSubtopic = \App\Support\Floor2ContentCatalog::normalizeSubtopicForTopic(
                        $f2DefTopic,
                        old('default_subtopic', $floor2Settings['default_subtopic'] ?? 'auto')
                    );
                    $f2DefSubtopicsList = $f2SubtopicsByTopic[$f2DefTopic] ?? $f2SubtopicsByTopic['auto'];
                    $f2DefVoice = old('default_voice_gender', $floor2Settings['default_voice_gender'] ?? 'auto');
                    $f2DefRatio = old('default_image_ratio', $floor2Settings['default_image_ratio'] ?? '4:5');
                    $f2StylesList = \App\Support\Floor2ContentCatalog::stylesByType()[$f2DefType] ?? \App\Support\Floor2ContentCatalog::stylesByType()['video_ugc'];
                    $f2DefProductAudience = old('default_product_audience', $floor2Settings['default_product_audience'] ?? 'auto');
                @endphp

                <div class="ka-modal-scroll space-y-3.5 p-4">
                    {{-- BAGIAN 1: FORMAT & GAYA DEFAULT --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-extrabold text-blue-950">Default Format, Genre &amp; Style Studio</span>
                            <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                                Remotion + Motion Studio Aktif
                            </span>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label for="f2-content-type" class="mb-1 block text-[10.5px] font-bold text-slate-700">Format Konten Default</label>
                                <select id="f2-content-type" name="default_content_type" data-branded-select data-f2-type-select
                                    data-style-target="f2-content-style" data-guide-target="f2-style-guide"
                                    data-topic-target="f2-default-niche" data-topic-label-target="f2-niche-label"
                                    data-subtopic-target="f2-default-subtopic" data-video-only-target="f2-video-only-row"
                                    data-image-only-target="f2-image-only-row"
                                    data-product-audience-target="f2-product-audience-wrap"
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach (\App\Support\Floor2ContentCatalog::contentTypes() as $f2tVal => $f2tLabel)
                                        <option value="{{ $f2tVal }}" @selected($f2DefType === $f2tVal)>{{ $f2tLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label id="f2-niche-label" for="f2-default-niche"
                                    class="mb-1 block text-[10.5px] font-bold text-slate-700">{{ $f2DefTopicGroup['topic_label'] }}</label>
                                <select id="f2-default-niche" name="default_niche" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach ($f2DefTopicGroup['options'] as $dnVal => $dnLabel)
                                        <option value="{{ $dnVal }}" @selected($f2DefTopic === $dnVal)>{{ $dnLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="f2-default-subtopic" class="mb-1 block text-[10.5px] font-bold text-slate-700">Sub-Topik / Fokus Spesifik</label>
                                <select id="f2-default-subtopic" name="default_subtopic" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach ($f2DefSubtopicsList as $subVal => $subLabel)
                                        <option value="{{ $subVal }}" @selected($f2DefSubtopic === $subVal)>{{ $subLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="f2-content-style" class="mb-1 block text-[10.5px] font-bold text-slate-700">Style Visual Default</label>
                                <select id="f2-content-style" name="default_content_style" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach ($f2StylesList as $f2sVal => $f2sMeta)
                                        <option value="{{ $f2sVal }}" @selected($f2DefStyle === $f2sVal)>{{ $f2sMeta['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="f2-product-audience-wrap" class="{{ $f2DefType === 'video_ugc' ? '' : 'hidden' }} sm:col-span-2">
                                <label for="f2-product-audience" class="mb-1 block text-[10.5px] font-bold text-slate-700">Segmen Target Produk (Khusus UGC)</label>
                                <select id="f2-product-audience" name="default_product_audience" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach (\App\Support\Floor2ContentCatalog::productAudiences() as $audVal => $audLabel)
                                        <option value="{{ $audVal }}" @selected($f2DefProductAudience === $audVal)>{{ $audLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <p id="f2-style-guide" class="rounded-lg bg-blue-50/70 px-2.5 py-1.5 text-[11px] text-slate-600">
                            {{ ($f2StylesList[$f2DefStyle]['guide'] ?? reset($f2StylesList)['guide'] ?? '') }}
                        </p>

                        {{-- OPSIONAL: KARAKTER CERITA DEFAULT DI ATAS DURASI (BISA LEBIH DARI SATU PER PERAN) --}}
                        @php
                            $f2DefaultCharsJson = old('default_story_characters_json');
                            if (!is_string($f2DefaultCharsJson) || trim($f2DefaultCharsJson) === '') {
                                $f2DefaultCharsJson = json_encode($floor2Settings['default_story_characters'] ?? [], JSON_UNESCAPED_UNICODE);
                            }
                        @endphp
                        <div data-story-chars-editor class="rounded-xl border border-blue-200/80 bg-slate-50/70 p-2.5 space-y-2">
                            <input type="hidden" name="default_story_characters_json" data-story-chars-input value="{{ $f2DefaultCharsJson }}">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <div>
                                    <p class="text-[11px] font-extrabold text-slate-800">Karakter Cerita Default <span class="font-normal text-slate-500">(Opsional · Misal: Alwi)</span></p>
                                    <p class="text-[10px] text-slate-500">Naskah otomatis memakai karakter di sini. Bisa tambah banyak (misal 2 Utama, 2 Antagonis, 2 Pendukung).</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-1">
                                    <button type="button" data-add-char-role="main"
                                        class="cursor-pointer rounded-lg bg-blue-600 px-2 py-1 text-[10px] font-extrabold text-white transition hover:bg-blue-700">+ Utama</button>
                                    <button type="button" data-add-char-role="antagonist"
                                        class="cursor-pointer rounded-lg bg-rose-600 px-2 py-1 text-[10px] font-extrabold text-white transition hover:bg-rose-700">+ Antagonis</button>
                                    <button type="button" data-add-char-role="supporting"
                                        class="cursor-pointer rounded-lg bg-amber-600 px-2 py-1 text-[10px] font-extrabold text-white transition hover:bg-amber-700">+ Pendukung</button>
                                </div>
                            </div>
                            <div data-story-chars-list class="space-y-1.5"></div>
                        </div>

                        <div id="f2-video-only-row"
                            class="{{ $f2DefType === 'image_design' ? 'hidden' : 'grid' }} grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label for="f2-driver" class="mb-1 block text-[10.5px] font-bold text-slate-700">Mesin Video Default</label>
                                <select id="f2-driver" name="video_driver" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    <option value="ai_motion_studio" @selected(old('video_driver', $floor2Settings['video_driver'] ?? 'ai_motion_studio') === 'ai_motion_studio')>
                                        Auto Studio (Remotion + Motion .mp4)</option>
                                    <option value="storyboard_only" @selected(old('video_driver', $floor2Settings['video_driver'] ?? 'ai_motion_studio') === 'storyboard_only')>
                                        Storyboard HTML Only (Gratis)</option>
                                </select>
                            </div>
                            <div>
                                <label for="f2-duration" class="mb-1 block text-[10.5px] font-bold text-slate-700">Durasi Video Default</label>
                                <select id="f2-duration" name="video_duration" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach ([
                                            5 => '5 Detik',
                                            10 => '10 Detik',
                                            15 => '15 Detik',
                                            20 => '20 Detik',
                                            30 => '30 Detik',
                                            45 => '45 Detik',
                                            60 => '1 Menit (60 Detik)',
                                            90 => '1,5 Menit (90 Detik)',
                                            120 => '2 Menit (120 Detik)',
                                            180 => '3 Menit (180 Detik)',
                                            480 => '8 Menit (480 Detik • Minimal YT Panjang)',
                                            540 => '9 Menit (540 Detik • Dokumenter YT)',
                                            600 => '10 Menit (600 Detik • Dokumenter YT)',
                                            720 => '12 Menit (720 Detik • Deep Investigation)',
                                            900 => '15 Menit (900 Detik • Full Documentary)',
                                        ] as $f2Sec => $f2DurLbl)
                                        <option value="{{ $f2Sec }}" @selected((int) old('video_duration', $floor2Settings['video_duration'] ?? 15) === $f2Sec)>{{ $f2DurLbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div id="f2-image-only-row" class="{{ $f2DefType === 'image_design' ? 'block' : 'hidden' }}">
                            <label for="f2-image-ratio" class="mb-1 block text-[10.5px] font-bold text-slate-700">Rasio Desain Gambar Default</label>
                            <select id="f2-image-ratio" name="default_image_ratio" data-branded-select
                                class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                @foreach (\App\Support\Floor2ContentCatalog::imageRatios() as $f2rVal => $f2rLabel)
                                    <option value="{{ $f2rVal }}" @selected($f2DefRatio === $f2rVal)>{{ $f2rLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- BAGIAN 2: SUARA & BRAND --}}
                    @php
                        $f2GmSummary = $floor2Settings['gemini_tts_summary'] ?? ['total_keys' => 0, 'active_keys' => 0, 'total_daily_limit' => 0, 'total_remaining_today' => 0];
                        $f2TtsProv = old('tts_provider', $floor2Settings['tts_provider'] ?? 'elevenlabs');
                    @endphp
                    <div class="space-y-3 border-t border-slate-100 pt-3">
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2" role="radiogroup" aria-label="Pilih Mesin Suara Google AI Studio atau ElevenLabs" data-tts-card-group="f2-tts-provider">
                            <div role="radio" tabindex="0" data-tts-card="gemini_tts" aria-checked="{{ $f2TtsProv === 'gemini_tts' ? 'true' : 'false' }}"
                                class="flex h-full cursor-pointer flex-col justify-between gap-2 rounded-xl border-2 px-3 py-2.5 transition {{ $f2TtsProv === 'gemini_tts' ? 'border-emerald-500 bg-emerald-50/80 ring-1 ring-emerald-200' : 'border-slate-200 bg-white hover:border-emerald-300' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span data-tts-check
                                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border-2 text-[11px] font-black transition {{ $f2TtsProv === 'gemini_tts' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">✓</span>
                                        <div class="min-w-0">
                                            <span class="block text-[11px] font-extrabold text-slate-800">Google AI Studio (TTS)</span>
                                            <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[9.5px] font-bold {{ ($f2GmSummary['total_remaining_today'] ?? 0) > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                Sisa {{ $f2GmSummary['total_remaining_today'] ?? 0 }}/{{ $f2GmSummary['total_daily_limit'] ?? 0 }} req
                                            </span>
                                        </div>
                                    </div>
                                    <span data-tts-active-label class="shrink-0 rounded-full bg-emerald-600 px-2 py-0.5 text-[9px] font-extrabold text-white {{ $f2TtsProv === 'gemini_tts' ? '' : 'hidden' }}">Dipakai</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 border-t border-slate-200/70 pt-1.5">
                                    <span class="text-[9.5px] font-semibold text-slate-500">Klik kartu untuk pilih</span>
                                    <button type="button" data-open-ai-setup-tab="gemini_tts" data-tts-card-stop
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[10px] font-extrabold text-white transition hover:bg-emerald-700">
                                        <span>Kelola API Key Google ↗</span>
                                    </button>
                                </div>
                            </div>

                            <div role="radio" tabindex="0" data-tts-card="elevenlabs" aria-checked="{{ $f2TtsProv === 'elevenlabs' ? 'true' : 'false' }}"
                                class="flex h-full cursor-pointer flex-col justify-between gap-2 rounded-xl border-2 px-3 py-2.5 transition {{ $f2TtsProv === 'elevenlabs' ? 'border-indigo-500 bg-indigo-50/80 ring-1 ring-indigo-200' : 'border-slate-200 bg-white hover:border-indigo-300' }}">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span data-tts-check
                                            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-md border-2 text-[11px] font-black transition {{ $f2TtsProv === 'elevenlabs' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-300 bg-white text-transparent' }}">✓</span>
                                        <div class="min-w-0">
                                            <span class="block text-[11px] font-extrabold text-slate-800">Suara ElevenLabs</span>
                                            @if (!empty($floor2Settings['has_elevenlabs_api_key']))
                                                <span class="mt-0.5 inline-block rounded-full bg-emerald-100 px-2 py-0.5 text-[9.5px] font-bold text-emerald-800">ElevenLabs Aktif</span>
                                            @else
                                                <span class="mt-0.5 inline-block rounded-full bg-slate-100 px-2 py-0.5 text-[9.5px] font-bold text-slate-600">Mode Gratis</span>
                                            @endif
                                        </div>
                                    </div>
                                    <span data-tts-active-label class="shrink-0 rounded-full bg-indigo-600 px-2 py-0.5 text-[9px] font-extrabold text-white {{ $f2TtsProv === 'elevenlabs' ? '' : 'hidden' }}">Dipakai</span>
                                </div>
                                <div class="flex items-center justify-between gap-2 border-t border-slate-200/70 pt-1.5">
                                    <span class="text-[9.5px] font-semibold text-slate-500">Klik kartu untuk pilih</span>
                                    <button type="button" data-open-ai-setup-tab="elevenlabs" data-tts-card-stop
                                        class="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-indigo-600 px-2.5 py-1 text-[10px] font-extrabold text-white transition hover:bg-indigo-700">
                                        <span>Kelola ElevenLabs ↗</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <div>
                                <label for="f2-tts-provider" class="mb-1 block text-[10.5px] font-bold text-slate-700">Mesin Suara (TTS)</label>
                                <select id="f2-tts-provider" name="tts_provider" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    <option value="gemini_tts" @selected($f2TtsProv === 'gemini_tts')>Google AI Studio (Gemini TTS · Multi-Key)</option>
                                    <option value="elevenlabs" @selected($f2TtsProv === 'elevenlabs')>ElevenLabs v4 (Indonesia Alami)</option>
                                    <option value="auto" @selected($f2TtsProv === 'auto')>Auto (Key Aktif + Edge-TTS)</option>
                                    <option value="edge_tts" @selected($f2TtsProv === 'edge_tts')>Edge-TTS Gratis (Mastering)</option>
                                </select>
                            </div>

                            <div>
                                <label for="f2-voice-gender" class="mb-1 block text-[10.5px] font-bold text-slate-700">Pilihan Suara Default (Cewek / Cowok / Acak)</label>
                                <select id="f2-voice-gender" name="default_voice_gender" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach (\App\Support\Floor2ContentCatalog::voiceOptions() as $vgVal => $vgLbl)
                                        <option value="{{ $vgVal }}" @selected($f2DefVoice === $vgVal)>{{ $vgLbl }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="f2-subtitle-style" class="mb-1 block text-[10.5px] font-bold text-slate-700">Desain Subtitle Default</label>
                                @php $f2SubStyle = old('default_subtitle_style', $floor2Settings['default_subtitle_style'] ?? 'auto'); @endphp
                                <select id="f2-subtitle-style" name="default_subtitle_style" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    @foreach (\App\Support\Floor2ContentCatalog::subtitleStyles() as $subKey => $subLabel)
                                        <option value="{{ $subKey }}" @selected($f2SubStyle === $subKey)>{{ $subLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="f2-voice-character-single" class="mb-1 block text-[10.5px] font-bold text-slate-700">Karakter Suara Default <span class="font-normal text-slate-500">(1 Pilihan)</span></label>
                                @php
                                    $f2SingleVoice = old('default_voice_character', $f2TtsProv === 'gemini_tts' ? ($floor2Settings['gemini_tts_voice'] ?? 'auto') : ($f2DefVoice === 'male' ? ($floor2Settings['elevenlabs_voice_male'] ?? 'auto') : ($f2DefVoice === 'female' ? ($floor2Settings['elevenlabs_voice_female'] ?? 'auto') : 'auto')));
                                @endphp
                                <select id="f2-voice-character-single" name="default_voice_character" data-branded-select
                                    class="kantor-select h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 shadow-2xs">
                                    <option value="auto" @selected($f2SingleVoice === 'auto')>Auto Sesuai Style / Pilihan Gender</option>
                                    <optgroup label="Google AI Studio (Gemini TTS)">
                                        @foreach (\App\Support\Floor2ContentCatalog::geminiTtsVoices() as $gvKey => $gvLabel)
                                            @if ($gvKey !== 'auto')
                                                <option value="{{ $gvKey }}" @selected($f2SingleVoice === $gvKey)>{{ $gvLabel }}</option>
                                            @endif
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="ElevenLabs — Suara Cewek">
                                        @foreach (\App\Support\Floor2ContentCatalog::elevenLabsFemaleVoices() as $vid => $vlabel)
                                            <option value="{{ $vid }}" @selected($f2SingleVoice === $vid)>{{ $vlabel }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="ElevenLabs — Suara Cowok">
                                        @foreach (\App\Support\Floor2ContentCatalog::elevenLabsMaleVoices() as $vid => $vlabel)
                                            <option value="{{ $vid }}" @selected($f2SingleVoice === $vid)>{{ $vlabel }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-2.5 rounded-xl border border-blue-200/80 bg-slate-50/70 p-3 sm:grid-cols-2">
                            <div>
                                <label for="f2-el-custom-voice" class="mb-1 block text-[10.5px] font-bold text-slate-700">Custom Voice ID Default <span class="font-normal text-slate-500">(Opsional)</span></label>
                                <input id="f2-el-custom-voice" type="text" name="elevenlabs_custom_voice_id"
                                    value="{{ old('elevenlabs_custom_voice_id', $floor2Settings['elevenlabs_custom_voice_id'] ?? '') }}"
                                    placeholder="Opsional: Voice ID ElevenLabs"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-mono text-slate-800 focus:border-blue-500 focus:outline-none">
                            </div>
                            <div>
                                <label for="f2-elevenlabs-key" class="mb-1 block text-[10.5px] font-bold text-slate-700">Ganti API Key ElevenLabs <span class="font-normal text-slate-500">(Opsional)</span></label>
                                <input id="f2-elevenlabs-key" type="password" name="elevenlabs_api_key" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');" data-lpignore="true" data-1p-ignore="true"
                                    placeholder="{{ !empty($floor2Settings['has_elevenlabs_api_key']) ? 'Tersimpan aman — isi untuk ganti' : 'sk_...' }}"
                                    class="h-10 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:outline-none">
                                @if (!empty($floor2Settings['has_elevenlabs_api_key']))
                                    <label class="mt-1 inline-flex cursor-pointer items-center gap-1.5 text-[10.5px] font-semibold text-rose-700">
                                        <input type="checkbox" name="elevenlabs_clear_key" value="1"
                                            class="h-3.5 w-3.5 rounded border-rose-300 text-rose-600">
                                        <span>Hapus ElevenLabs API Key</span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2 dark:border-slate-700 dark:bg-slate-800/90">
                            <span class="block text-xs font-extrabold text-slate-800 dark:text-slate-100">Logo &amp; Watermark Brand Default (Pojok Kanan Atas — Opsional)</span>
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <div>
                                    <label for="f2-brand-logo" class="mb-1 block text-[10.5px] font-bold text-slate-700">Logo Default (.png/.webp/.svg)</label>
                                    <input id="f2-brand-logo" type="file" name="brand_logo" accept=".png,.jpg,.jpeg,.webp,.svg"
                                        class="block h-9 w-full cursor-pointer rounded-xl border border-blue-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 file:mr-2 file:rounded-lg file:border-0 file:bg-blue-50 file:px-2 file:py-0.5 file:text-[10.5px] file:font-bold file:text-blue-700">
                                    @if (!empty($floor2Settings['has_brand_logo']))
                                        <label class="mt-1 inline-flex cursor-pointer items-center gap-1.5 text-[10.5px] font-semibold text-rose-700">
                                            <input type="checkbox" name="brand_logo_clear" value="1" class="h-3.5 w-3.5 rounded border-rose-300 text-rose-600">
                                            <span>Hapus Logo Default Tersimpan</span>
                                        </label>
                                    @endif
                                </div>
                                <div>
                                    <label for="f2-watermark-text" class="mb-1 block text-[10.5px] font-bold text-slate-700">Watermark Akun Default</label>
                                    <input id="f2-watermark-text" type="text" name="watermark_text"
                                        value="{{ old('watermark_text', $floor2Settings['watermark_text'] ?? '') }}"
                                        placeholder="@akun.studio"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-semibold text-slate-800 focus:border-blue-500 focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- BAGIAN 3: JADWAL OTOMASI & PLATFORM --}}
                    <div class="space-y-3 border-t border-slate-100 pt-3">
                        <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-3.5 space-y-3">
                            <label class="flex cursor-pointer items-start gap-2.5">
                                <input type="checkbox" name="autopilot_enabled" value="1" @checked(old('autopilot_enabled', $floor2Settings['autopilot_enabled'] ?? false)) class="mt-0.5 h-4 w-4 rounded accent-blue-600">
                                <div>
                                    <p class="font-extrabold text-blue-950">Aktifkan Full Automation Harian (24 Jam Self-Healing)</p>
                                    <p class="text-[11px] text-slate-600">Sistem otomatis meriset ide/topik &amp; membuat konten sesuai jumlah per hari dan jam WIB yang Anda tentukan.</p>
                                </div>
                            </label>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="f2-batch-size" class="mb-1 block text-[10.5px] font-bold text-blue-950">Jumlah Konten per Hari</label>
                                    <input id="f2-batch-size" name="autopilot_batch_size" type="number" min="1" max="50" required
                                        value="{{ old('autopilot_batch_size', $floor2Settings['autopilot_batch_size'] ?? 1) }}"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-900 focus:border-blue-600 focus:outline-none">
                                </div>
                                <div>
                                    <label for="f2-run-time" class="mb-1 block text-[10.5px] font-bold text-blue-950">Jam Mulai Otomasi (WIB)</label>
                                    <input id="f2-run-time" name="autopilot_run_time" type="time"
                                        value="{{ old('autopilot_run_time', $floor2Settings['autopilot_run_time'] ?? '09:00') }}"
                                        class="h-9 w-full rounded-xl border border-blue-200 bg-white px-3 text-xs font-bold text-slate-900 focus:border-blue-600 focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <span class="mb-1.5 block text-[10.5px] font-bold text-blue-950">Platform Default Autopilot <span class="text-rose-500">*</span></span>
                                <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    @foreach ($platformOptions as $pKey => $pLabel)
                                        <label
                                            class="flex cursor-pointer items-center gap-1.5 rounded-xl border border-blue-200 bg-white px-2.5 py-2 text-[11px] font-bold text-slate-700 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-900">
                                            <input type="checkbox" name="default_platforms[]" value="{{ $pKey }}"
                                                @checked(in_array($pKey, (array) old('default_platforms', $floor2Settings['default_platforms'] ?? ['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video']), true)) class="h-3.5 w-3.5 shrink-0 rounded accent-blue-600">
                                            <span class="truncate">{{ $pLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ka-modal-footer flex flex-wrap items-center justify-end gap-2 px-4 py-2.5">
                    <button type="button" data-close-modal="floor2-settings-modal"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-xs font-bold text-slate-700 transition hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit" name="_action" value="save"
                        class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-blue-200 bg-blue-50 px-4 text-xs font-extrabold text-blue-800 transition hover:bg-blue-100">
                        Simpan Saja
                    </button>
                    <button type="submit" name="_action" value="save_and_run"
                        class="inline-flex h-10 flex-1 cursor-pointer items-center justify-center rounded-xl bg-blue-600 px-4 text-xs font-extrabold text-white shadow-md shadow-blue-600/25 transition hover:bg-blue-700 sm:flex-none">
                        Simpan &amp; Buat Sekarang
                    </button>
                </div>
            </form>
        </dialog>

        @include('dashboard.partials.floor2-upload-modal')
    @endif

    {{-- MODAL 9: KONFIRMASI HAPUS PROYEK PERMANEN --}}
    <dialog id="delete-project-modal"
        class="roblox-dialog m-auto max-h-[80dvh] w-[calc(100vw-1.5rem)] overflow-y-auto overflow-x-hidden rounded-2xl border border-rose-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm sm:max-h-[78dvh] sm:w-[calc(100vw-2.5rem)] sm:max-w-md">
        <div
            class="sticky top-0 z-20 flex items-center justify-between gap-3 bg-gradient-to-r from-rose-700 via-rose-600 to-red-600 px-4 py-3 text-white">
            <div class="flex min-w-0 items-center gap-3">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30">
                    <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 class="truncate text-sm font-extrabold sm:text-base">Hapus Proyek Permanen?</h3>
                    <p class="truncate text-[11px] text-rose-100">Tindakan ini tidak dapat dikembalikan</p>
                </div>
            </div>
            <button type="button" data-close-modal="delete-project-modal"
                class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-white/15 text-white ring-1 ring-white/25 transition hover:bg-white hover:text-rose-700"
                aria-label="Tutup popup konfirmasi">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-4 p-3.5 text-xs sm:p-5 sm:text-sm">
            <div class="rounded-2xl border border-slate-200 bg-slate-50/90 p-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold tracking-wide text-slate-400 uppercase">Target Proyek</span>
                    <span id="delete-modal-floor"
                        class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[10px] font-bold text-blue-800">
                        Lantai 1 • Software House
                    </span>
                </div>
                <p id="delete-modal-name" class="mt-1.5 text-sm font-extrabold text-slate-950 sm:text-base">Nama Proyek</p>
                <p id="delete-modal-workspace" class="mt-1 truncate font-mono text-[10px] text-slate-500"></p>
            </div>

            <div class="rounded-2xl border border-rose-200 bg-rose-50/80 p-3.5 text-xs text-rose-900">
                <div class="flex items-start gap-2.5">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                    </svg>
                    <div class="space-y-1">
                        <p class="font-extrabold text-rose-950">Yang akan dihapus otomatis:</p>
                        <ul class="list-disc space-y-0.5 pl-4 text-[11px] leading-relaxed text-rose-800">
                            <li>Menghentikan proses AI &amp; server preview proyek (jika masih aktif).</li>
                            <li>Menghapus folder workspace, kode sumber, video MP4, &amp; lampiran klien.</li>
                            <li>Menghapus seluruh riwayat log, revisi, dan laporan audit di database.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <form id="delete-project-form" method="POST" action="#"
                class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:items-center sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" data-close-modal="delete-project-modal"
                    class="inline-flex min-h-[40px] cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 sm:min-w-[110px]">
                    Batal
                </button>
                <button id="delete-modal-submit" type="submit"
                    class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-extrabold text-white shadow-md shadow-rose-600/25 transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                    </svg>
                    <span id="delete-modal-submit-label">Ya, Hapus Permanen</span>
                </button>
            </form>
        </div>
    </dialog>

    {{-- MODAL 9B: KONFIRMASI HENTIKAN / HENTIKAN SEMUA / LANJUTKAN PROYEK --}}
    <dialog id="action-confirm-modal"
        class="roblox-dialog m-auto max-h-[82dvh] w-[calc(100vw-1.5rem)] overflow-y-auto overflow-x-hidden rounded-2xl border border-blue-200 bg-white p-0 text-slate-800 backdrop:bg-slate-950/60 backdrop:backdrop-blur-sm sm:w-[min(calc(100vw-2.5rem),500px)] sm:max-w-[500px]">
        <div id="action-confirm-header"
            class="sticky top-0 z-20 flex items-center justify-between gap-3 bg-gradient-to-r from-rose-700 via-rose-600 to-red-600 px-4 py-3 text-white">
            <div class="flex min-w-0 items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/30">
                    <svg id="action-confirm-icon-stop" class="h-4 w-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                        <rect x="4" y="4" width="12" height="12" rx="2" />
                    </svg>
                    <svg id="action-confirm-icon-resume" class="hidden h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <h3 id="action-confirm-title" class="truncate text-sm font-extrabold sm:text-base">Hentikan Eksekusi Proyek?</h3>
                    <p id="action-confirm-subtitle" class="truncate text-[11px] text-white/85">Konfirmasi tindakan sebelum dieksekusi</p>
                </div>
            </div>
            <button type="button" data-close-modal="action-confirm-modal"
                class="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-xl bg-white/15 text-white ring-1 ring-white/25 transition hover:bg-white hover:text-slate-900"
                aria-label="Tutup popup konfirmasi">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="space-y-3.5 p-4 text-xs sm:p-5">
            <div class="rounded-2xl border border-slate-200 bg-slate-50/90 p-3.5">
                <span id="action-confirm-target-kicker" class="text-[10px] font-extrabold tracking-wide text-slate-500 uppercase">Target Proyek</span>
                <p id="action-confirm-target-name" class="mt-1 text-sm font-extrabold text-slate-950">Nama Proyek</p>
            </div>

            <p id="action-confirm-desc" class="rounded-xl border border-blue-100 bg-blue-50/60 px-3.5 py-2.5 text-xs leading-relaxed font-medium text-slate-700">
                Proses pengerjaan agen saat ini akan dihentikan dengan aman. Anda tetap bisa melanjutkannya kapan saja.
            </p>

            <div class="flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:items-center sm:justify-end">
                <button type="button" data-close-modal="action-confirm-modal"
                    class="inline-flex min-h-[40px] cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition hover:bg-slate-100 sm:min-w-[110px]">
                    Batal
                </button>
                <button type="button" id="action-confirm-submit-btn"
                    class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60">
                    <span id="action-confirm-submit-label">Ya, Hentikan</span>
                </button>
            </div>
        </div>
    </dialog>

    <script id="kantor-office-data" type="application/json">@json($officePayload)</script>
    <script id="kantor-employee-details" type="application/json">@json($employees->keyBy('slug'))</script>
    <script>
        (() => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            // 1. Unified 1-Tab Engine Mode Switcher (Pool Akun Google CLI vs API Key Langsung) + Restart Worker
            const engineModeSwitcher = document.getElementById('ai-engine-mode-switcher');
            const engineSecCli = document.getElementById('engine-section-cli');
            const engineSecApi = document.getElementById('engine-section-api');
            const modalModePill = document.getElementById('modal-ai-mode-pill');
            const modelForm = document.getElementById('ai-model-settings-form');
            const apiKeyForm = document.getElementById('ai-apikey-settings-form');
            const apiKeyFeedbackEl = document.getElementById('ai-apikey-feedback');
            const apiKeySaveBtn = document.getElementById('ai-apikey-save-btn');
            const singleProvSelect = document.getElementById('ai-single-provider-select');
            const singleApiKeyInput = document.getElementById('ai-single-api-key-input');
            const singleVerifyBtn = document.getElementById('btn-verify-single-provider');
            const singleClearBtn = document.getElementById('btn-clear-single-provider');
            const singleBadge = document.getElementById('ai-single-provider-badge');
            const singleStatusEl = document.getElementById('ai-single-provider-status');
            const singleModelsWrap = document.getElementById('ai-single-provider-models-wrap');
            const singleModelsTitle = document.getElementById('ai-single-provider-models-title');
            const singleModelSelect = document.getElementById('ai-single-provider-model-select');
            const customBaseUrlWrap = document.getElementById('ai-custom-base-url-wrap');
            const customBaseUrlInput = document.getElementById('ai-custom-base-url-input');
            const presetSelect = document.getElementById('ai-model-preset-select');
            const fallbackSelect = document.getElementById('ai-fallback-model-select');
            const customWrap = document.getElementById('ai-custom-model-wrap');
            const customInput = document.getElementById('ai-custom-model-input');
            const descEl = document.getElementById('ai-model-desc');
            const feedbackEl = document.getElementById('ai-model-feedback');
            const saveBtn = document.getElementById('ai-model-save-btn');
            const restartWorkersBtn = document.getElementById('btn-restart-system-workers');
            const restartWorkersFeedback = document.getElementById('restart-workers-feedback');
            const resetAllAccountsBtn = document.getElementById('btn-reset-all-accounts');

            let providerMeta = { configured: {}, models: {}, options: {} };
            try {
                providerMeta = JSON.parse(document.getElementById('kantor-ai-provider-meta')?.textContent || '{}');
            } catch {}

            const applyEngineModeSection = (mode) => {
                const isApi = mode === 'api';
                engineSecCli?.classList.toggle('hidden', isApi);
                engineSecApi?.classList.toggle('hidden', !isApi);
                if (engineModeSwitcher && engineModeSwitcher.value !== (isApi ? 'api' : 'cli')) {
                    engineModeSwitcher.value = isApi ? 'api' : 'cli';
                }
            };
            engineModeSwitcher?.addEventListener('change', () => {
                applyEngineModeSection(engineModeSwitcher.value);
            });

            const syncActiveModelLabels = (settings) => {
                if (!settings) return;
                const modalLabel = document.getElementById('modal-ai-model-label');
                if (settings.model_label) {
                    document.querySelectorAll('#header-ai-model-label, [data-header-ai-model-label]').forEach((el) => {
                        el.textContent = settings.model_label;
                    });
                    if (modalLabel) modalLabel.textContent = settings.model_label;
                }
                if (modalModePill && settings.provider_mode) {
                    modalModePill.textContent = settings.provider_mode === 'api'
                        ? `API Key ${(settings.active_api_provider || 'API').toUpperCase()}`
                        : 'Pool Akun Google CLI';
                }
                if (settings.provider_mode) {
                    applyEngineModeSection(settings.provider_mode);
                }
            };

            const syncPresetUi = () => {
                if (!presetSelect) return;
                const isCustom = presetSelect.value === '__custom__';
                customWrap?.classList.toggle('hidden', !isCustom);
                if (descEl) {
                    if (isCustom) {
                        descEl.textContent = 'Masukkan ID model CLI persis yang tersedia pada akun Anda.';
                    } else {
                        const opt = presetSelect.options[presetSelect.selectedIndex];
                        descEl.textContent = opt?.dataset?.desc || '';
                    }
                }
            };
            let cliSaveSeq = 0;
            let cliSaveAbort = null;
            const saveCliModelNow = async (ev = null) => {
                if (ev) ev.preventDefault();
                if (!modelForm) return;
                if (cliSaveAbort) {
                    try { cliSaveAbort.abort(); } catch {}
                }
                cliSaveAbort = new AbortController();
                const seq = ++cliSaveSeq;
                const selectedPreset = presetSelect?.value || '';
                const selectedFallback = fallbackSelect?.value || '';
                const customVal = selectedPreset === '__custom__' ? (customInput?.value?.trim() || '') : '';
                const selectedOptionText = presetSelect?.options?.[presetSelect.selectedIndex]?.textContent?.split(' — ')[0]?.trim() || selectedPreset;
                if (selectedPreset === '__custom__' && !customVal) {
                    if (feedbackEl) {
                        feedbackEl.className = 'rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-800';
                        feedbackEl.textContent = 'Masukkan ID Model Custom terlebih dahulu lalu klik Pakai Model Ini.';
                        feedbackEl.classList.remove('hidden');
                    }
                    customInput?.focus();
                    return;
                }
                const prevText = 'Pakai Model Ini';
                if (saveBtn) {
                    saveBtn.disabled = true;
                    saveBtn.textContent = 'Menyimpan...';
                }
                if (feedbackEl) {
                    feedbackEl.className = 'rounded-xl border border-blue-200 bg-blue-50 px-3 py-2 text-[11px] font-bold text-blue-800';
                    feedbackEl.textContent = `Menerapkan model: ${selectedPreset === '__custom__' ? customVal : selectedOptionText}...`;
                    feedbackEl.classList.remove('hidden');
                }
                try {
                    const floorInput = modelForm.querySelector('input[name="floor"]');
                    const res = await fetch(modelForm.action, {
                        method: 'POST',
                        signal: cliSaveAbort.signal,
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            floor: floorInput ? Number(floorInput.value || 1) : 1,
                            provider_mode: 'cli',
                            model_preset: selectedPreset,
                            custom_model: customVal,
                            fallback_model: selectedFallback,
                        }),
                    });
                    if (res.status === 419) {
                        throw new Error('Sesi halaman kedaluwarsa (419). Silakan refresh halaman lalu coba lagi.');
                    }
                    const data = await res.json().catch(() => ({}));
                    if (seq !== cliSaveSeq) return;
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || 'Gagal menerapkan model CLI.');
                    }
                    const s = data.settings || {};
                    if (presetSelect && s.model && [...presetSelect.options].some((o) => o.value === s.model)) {
                        presetSelect.value = s.model;
                    }
                    if (fallbackSelect && s.fallback_model && [...fallbackSelect.options].some((o) => o.value === s.fallback_model)) {
                        fallbackSelect.value = s.fallback_model;
                    }
                    syncPresetUi();
                    syncActiveModelLabels(s);
                    if (feedbackEl) {
                        feedbackEl.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800';
                        feedbackEl.textContent = `Model aktif diterapkan! Utama: ${s.model_label || s.model} • Cadangan: ${s.fallback_model_label || s.fallback_model || '-'}.`;
                        feedbackEl.classList.remove('hidden');
                    }
                } catch (err) {
                    if (err?.name === 'AbortError' || seq !== cliSaveSeq) return;
                    if (feedbackEl) {
                        feedbackEl.className = 'rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                        feedbackEl.textContent = err?.message || 'Gagal menerapkan model CLI.';
                        feedbackEl.classList.remove('hidden');
                    }
                } finally {
                    if (seq === cliSaveSeq && saveBtn) {
                        saveBtn.disabled = false;
                        saveBtn.textContent = prevText;
                    }
                }
            };

            const showPendingSelectionHint = () => {
                if (!feedbackEl) return;
                const chosenText = presetSelect?.value === '__custom__'
                    ? (customInput?.value?.trim() || 'Custom CLI Model')
                    : (presetSelect?.options?.[presetSelect.selectedIndex]?.textContent?.split(' — ')[0]?.trim() || 'Model terpilih');
                feedbackEl.className = 'rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-800';
                feedbackEl.textContent = `Pilihan siap: ${chosenText}. Klik "Pakai Model Ini" untuk mengaktifkan.`;
                feedbackEl.classList.remove('hidden');
            };

            presetSelect?.addEventListener('change', () => {
                syncPresetUi();
                if (presetSelect.value !== '__custom__' && customInput) {
                    customInput.value = '';
                }
                showPendingSelectionHint();
            });
            fallbackSelect?.addEventListener('change', () => {
                showPendingSelectionHint();
            });

            const rebuildCliDropdowns = (catalogObj, preferredPrimary = null, preferredFallback = null) => {
                if (!presetSelect || !catalogObj) return;
                const cliItems = Object.values(catalogObj).filter((m) => (m.source || 'cli') === 'cli');
                if (cliItems.length === 0) return;
                const prevPrimary = preferredPrimary ?? presetSelect.value;
                const prevFallback = preferredFallback ?? (fallbackSelect?.value || '');
                const grouped = {};
                cliItems.forEach((m) => {
                    const grp = m.group || 'Gemini 4 (Utama)';
                    if (!grouped[grp]) grouped[grp] = [];
                    grouped[grp].push(m);
                });
                presetSelect.textContent = '';
                Object.entries(grouped).forEach(([grpName, list]) => {
                    const og = document.createElement('optgroup');
                    og.label = grpName;
                    list.forEach((m) => {
                        const opt = document.createElement('option');
                        opt.value = m.id;
                        opt.dataset.source = 'cli';
                        opt.dataset.desc = m.description || '';
                        opt.textContent = `${m.label} — ${m.badge || 'CLI'}`;
                        og.appendChild(opt);
                    });
                    presetSelect.appendChild(og);
                });
                const customOpt = document.createElement('option');
                customOpt.value = '__custom__';
                customOpt.textContent = 'Custom CLI Model ID...';
                presetSelect.appendChild(customOpt);
                if (prevPrimary && [...presetSelect.options].some((o) => o.value === prevPrimary)) {
                    presetSelect.value = prevPrimary;
                }
                if (fallbackSelect) {
                    fallbackSelect.textContent = '';
                    cliItems.forEach((m) => {
                        const opt = document.createElement('option');
                        opt.value = m.id;
                        opt.textContent = m.label;
                        fallbackSelect.appendChild(opt);
                    });
                    if (prevFallback && [...fallbackSelect.options].some((o) => o.value === prevFallback)) {
                        fallbackSelect.value = prevFallback;
                    }
                }
                syncPresetUi();
            };

            const syncSingleProviderUi = (prov, preferredModel = null) => {
                if (!prov) return;
                const isSet = Boolean(providerMeta.configured?.[prov]);
                const models = Array.isArray(providerMeta.models?.[prov]) ? providerMeta.models[prov] : [];
                const optMeta = providerMeta.options?.[prov] || {};

                if (singleApiKeyInput) {
                    singleApiKeyInput.name = `api_keys[${prov}]`;
                    singleApiKeyInput.value = '';
                    singleApiKeyInput.placeholder = isSet
                        ? '•••••••••••• (API Key tersimpan • tempel baru untuk ganti)'
                        : (optMeta.placeholder || 'Masukkan API Key...');
                }
                customBaseUrlWrap?.classList.toggle('hidden', prov !== 'custom');
                singleClearBtn?.classList.toggle('hidden', !isSet);
                singleStatusEl?.classList.add('hidden');

                if (singleBadge) {
                    if (isSet && models.length > 0) {
                        singleBadge.className = 'shrink-0 rounded-md px-2.5 py-1 text-[10px] font-extrabold bg-emerald-500/15 text-emerald-700';
                        singleBadge.textContent = `Key Valid (${models.length} model real)`;
                    } else if (isSet) {
                        singleBadge.className = 'shrink-0 rounded-md px-2.5 py-1 text-[10px] font-extrabold bg-amber-500/15 text-amber-700';
                        singleBadge.textContent = 'Klik Cek Key & Model';
                    } else {
                        singleBadge.className = 'shrink-0 rounded-md px-2.5 py-1 text-[10px] font-extrabold bg-slate-500/10 text-slate-600';
                        singleBadge.textContent = 'Belum Diisi';
                    }
                }

                if (singleModelsTitle) {
                    singleModelsTitle.textContent = `3. Pilih Model Real ${prov.toUpperCase()} (Terverifikasi Server)`;
                }

                if (singleModelSelect && singleModelsWrap) {
                    singleModelSelect.textContent = '';
                    if (isSet && models.length > 0) {
                        models.forEach((m) => {
                            const o = document.createElement('option');
                            o.value = m.id;
                            o.textContent = m.label || m.id;
                            singleModelSelect.appendChild(o);
                        });
                        if (preferredModel && [...singleModelSelect.options].some((o) => o.value === preferredModel)) {
                            singleModelSelect.value = preferredModel;
                        }
                        singleModelsWrap.classList.remove('hidden');
                    } else {
                        singleModelsWrap.classList.add('hidden');
                    }
                }
            };

            singleProvSelect?.addEventListener('change', () => {
                apiKeyFeedbackEl?.classList.add('hidden');
                syncSingleProviderUi(singleProvSelect.value);
            });

            const verifySingleProviderKey = async () => {
                const prov = singleProvSelect?.value || 'deepseek';
                const url = singleVerifyBtn?.dataset?.verifyUrl || '';
                if (!url) return;

                const prevLabel = singleVerifyBtn ? singleVerifyBtn.textContent : 'Cek Key & Model';
                if (singleVerifyBtn) {
                    singleVerifyBtn.disabled = true;
                    singleVerifyBtn.textContent = 'Memverifikasi...';
                }
                if (singleStatusEl) {
                    singleStatusEl.className = 'text-[11px] font-bold text-blue-600';
                    singleStatusEl.textContent = `Menghubungi server resmi ${prov.toUpperCase()} & mengambil daftar model real...`;
                    singleStatusEl.classList.remove('hidden');
                }
                apiKeyFeedbackEl?.classList.add('hidden');

                try {
                    const fd = new FormData();
                    fd.append('provider', prov);
                    fd.append('api_key', singleApiKeyInput?.value || '');
                    if (prov === 'custom' && customBaseUrlInput?.value) {
                        fd.append('custom_base_url', customBaseUrlInput.value);
                    }
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || `API Key ${prov.toUpperCase()} ditolak oleh server provider.`);
                    }
                    const discovered = Array.isArray(data.models) ? data.models : [];
                    if (!providerMeta.configured) providerMeta.configured = {};
                    if (!providerMeta.models) providerMeta.models = {};
                    providerMeta.configured[prov] = true;
                    providerMeta.models[prov] = discovered;
                    syncSingleProviderUi(prov, discovered[0]?.id || null);

                    if (singleStatusEl) {
                        singleStatusEl.className = 'text-[11px] font-bold text-emerald-700';
                        singleStatusEl.textContent = `API Key ${prov.toUpperCase()} valid! ${discovered.length} model real berhasil dimuat — pilih model lalu klik Pakai & Aktifkan.`;
                        singleStatusEl.classList.remove('hidden');
                    }
                } catch (err) {
                    if (singleStatusEl) {
                        singleStatusEl.className = 'text-[11px] font-bold text-rose-700';
                        singleStatusEl.textContent = err?.message || 'Verifikasi API Key gagal.';
                        singleStatusEl.classList.remove('hidden');
                    }
                } finally {
                    if (singleVerifyBtn) {
                        singleVerifyBtn.disabled = false;
                        singleVerifyBtn.textContent = prevLabel;
                    }
                }
            };

            singleVerifyBtn?.addEventListener('click', verifySingleProviderKey);

            singleModelSelect?.addEventListener('change', () => {
                const prov = singleProvSelect?.value || '';
                if (prov && providerMeta.configured?.[prov] && apiKeyForm) {
                    apiKeyForm.dispatchEvent(new Event('submit', { cancelable: true }));
                }
            });

            singleClearBtn?.addEventListener('click', async () => {
                const prov = singleProvSelect?.value || '';
                if (!prov || !apiKeyForm) return;
                singleClearBtn.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('provider_mode', 'cli');
                    fd.append('clear_provider', prov);
                    const res = await fetch(apiKeyForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (providerMeta.configured) providerMeta.configured[prov] = false;
                    if (providerMeta.models) providerMeta.models[prov] = [];
                    syncSingleProviderUi(prov);
                    if (data.settings) {
                        syncActiveModelLabels(data.settings);
                        applyEngineModeSection('api');
                    }
                    if (singleStatusEl) {
                        singleStatusEl.className = 'text-[11px] font-bold text-amber-700';
                        singleStatusEl.textContent = `API Key ${prov.toUpperCase()} telah dihapus.`;
                        singleStatusEl.classList.remove('hidden');
                    }
                } finally {
                    singleClearBtn.disabled = false;
                }
            });

            apiKeyForm?.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                if (!apiKeySaveBtn) return;
                const prevText = apiKeySaveBtn.textContent;
                apiKeySaveBtn.disabled = true;
                apiKeySaveBtn.textContent = 'Mengaktifkan...';
                apiKeyFeedbackEl?.classList.add('hidden');
                try {
                    const fd = new FormData(apiKeyForm);
                    fd.set('provider_mode', 'api');
                    if (singleModelSelect?.value) {
                        fd.set('model_preset', '__custom__');
                        fd.set('custom_model', singleModelSelect.value);
                    }
                    const res = await fetch(apiKeyForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: fd,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || 'Gagal mengaktifkan API Key.');
                    }
                    const s = data.settings || {};
                    const cat = data.catalog || {};
                    const prov = s.active_api_provider || singleProvSelect?.value || 'deepseek';
                    if (!providerMeta.configured) providerMeta.configured = {};
                    if (!providerMeta.models) providerMeta.models = {};
                    providerMeta.configured = s.providers_configured || providerMeta.configured;
                    providerMeta.models[prov] = Object.values(cat).filter((m) => m.source === prov);
                    syncSingleProviderUi(prov, s.model);
                    syncActiveModelLabels(s);
                    if (apiKeyFeedbackEl) {
                        apiKeyFeedbackEl.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800';
                        apiKeyFeedbackEl.textContent = `Mode API Key ${prov.toUpperCase()} (${s.model_label || s.model}) aktif eksklusif! Pool Akun CLI dinonaktifkan sementara agar tidak bentrok.`;
                        apiKeyFeedbackEl.classList.remove('hidden');
                    }
                } catch (err) {
                    if (apiKeyFeedbackEl) {
                        apiKeyFeedbackEl.className = 'rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                        apiKeyFeedbackEl.textContent = err?.message || 'Gagal mengaktifkan API Key.';
                        apiKeyFeedbackEl.classList.remove('hidden');
                    }
                } finally {
                    apiKeySaveBtn.disabled = false;
                    apiKeySaveBtn.textContent = prevText;
                }
            });

            modelForm?.addEventListener('submit', saveCliModelNow);

            restartWorkersBtn?.addEventListener('click', async () => {
                const url = restartWorkersBtn.dataset.restartUrl;
                if (!url) return;
                const span = restartWorkersBtn.querySelector('span');
                const prevTxt = span ? span.textContent : 'Restart Worker & Cache';
                restartWorkersBtn.disabled = true;
                if (span) span.textContent = 'Me-restart Worker...';
                restartWorkersFeedback?.classList.add('hidden');
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || 'Gagal me-restart worker.');
                    }
                    const wBadge = document.getElementById('modal-worker-badge');
                    const wDot = document.getElementById('modal-worker-dot');
                    const wTxt = document.getElementById('modal-worker-text');
                    const headerDot = document.getElementById('header-worker-dot');
                    if (wBadge) wBadge.className = 'inline-flex items-center gap-1 font-bold text-emerald-700';
                    if (wDot) wDot.className = 'h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse';
                    if (wTxt) wTxt.textContent = 'Worker Aktif';
                    document.querySelectorAll('#header-worker-dot, [data-header-worker-dot]').forEach((dot) => {
                        dot.className = 'h-2 w-2 shrink-0 rounded-full bg-emerald-300 animate-pulse';
                    });
                    if (restartWorkersFeedback) {
                        restartWorkersFeedback.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800';
                        restartWorkersFeedback.textContent = data.message || 'Worker & Server Cache berhasil di-restart!';
                        restartWorkersFeedback.classList.remove('hidden');
                    }
                } catch (err) {
                    if (restartWorkersFeedback) {
                        restartWorkersFeedback.className = 'rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                        restartWorkersFeedback.textContent = err?.message || 'Gagal me-restart worker.';
                        restartWorkersFeedback.classList.remove('hidden');
                    }
                } finally {
                    restartWorkersBtn.disabled = false;
                    if (span) span.textContent = prevTxt;
                }
            });

            resetAllAccountsBtn?.addEventListener('click', async () => {
                const url = resetAllAccountsBtn.dataset.resetAllUrl;
                if (!url) return;
                const span = resetAllAccountsBtn.querySelector('span');
                const prev = span ? span.textContent : 'Reset Semua Akun';
                resetAllAccountsBtn.disabled = true;
                if (span) span.textContent = 'Mereset...';
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (restartWorkersFeedback && data.message) {
                        restartWorkersFeedback.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800';
                        restartWorkersFeedback.textContent = data.message;
                        restartWorkersFeedback.classList.remove('hidden');
                    }
                } finally {
                    resetAllAccountsBtn.disabled = false;
                    if (span) span.textContent = prev;
                }
            });

            const refreshModelsBtn = document.getElementById('ai-model-refresh-btn');
            refreshModelsBtn?.addEventListener('click', async () => {
                const url = refreshModelsBtn.dataset.refreshUrl;
                if (!url) return;
                const span = refreshModelsBtn.querySelector('span');
                const prev = span ? span.textContent : refreshModelsBtn.textContent;
                refreshModelsBtn.disabled = true;
                if (span) span.textContent = 'Memeriksa...';
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (data.catalog) {
                        rebuildCliDropdowns(data.catalog, presetSelect?.value, fallbackSelect?.value);
                    }
                    if (feedbackEl) {
                        feedbackEl.className = data.ok
                            ? 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800'
                            : 'rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-bold text-amber-800';
                        feedbackEl.textContent = data.message || 'Daftar model CLI diperbarui.';
                        feedbackEl.classList.remove('hidden');
                    }
                } finally {
                    refreshModelsBtn.disabled = false;
                    if (span) span.textContent = prev;
                }
            });

            // 1c. Boss & Employee Name-Only Inline Rename (AJAX + Instant 3D Sync)
            const bossRenameForm = document.querySelector('[data-rename-boss-form]');
            const bossMsgEl = document.querySelector('[data-boss-rename-msg]');
            document.querySelectorAll('[data-toggle-boss-rename]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    if (!bossRenameForm) return;
                    const opening = bossRenameForm.classList.contains('hidden');
                    bossRenameForm.classList.toggle('hidden');
                    if (opening) {
                        bossRenameForm.querySelector('input[name="name"]')?.focus();
                    }
                });
            });
            document.querySelector('[data-cancel-boss-rename]')?.addEventListener('click', () => {
                bossRenameForm?.classList.add('hidden');
                bossMsgEl?.classList.add('hidden');
            });
            bossRenameForm?.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                const submitBtn = bossRenameForm.querySelector('button[type="submit"]');
                if (submitBtn) submitBtn.disabled = true;
                try {
                    const res = await fetch(bossRenameForm.action, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: new FormData(bossRenameForm),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal mengganti nama Bos.');
                    const newName = data.name;
                    const nameEl = document.querySelector('[data-boss-name]');
                    const avatarEl = document.querySelector('[data-boss-avatar]');
                    if (nameEl) nameEl.textContent = newName;
                    if (avatarEl && data.initials) avatarEl.textContent = data.initials;
                    document.querySelectorAll('[data-owner-name-pill]').forEach((pill) => {
                        pill.textContent = newName;
                    });
                    window.dispatchEvent(new CustomEvent('kantor:team-renamed', { detail: { slug: 'boss', name: newName } }));
                    bossRenameForm.classList.add('hidden');
                } catch (err) {
                    if (bossMsgEl) {
                        bossMsgEl.className = 'mt-1 text-[10px] font-bold text-rose-700';
                        bossMsgEl.textContent = err?.message || 'Gagal mengganti nama Bos.';
                    }
                } finally {
                    if (submitBtn) submitBtn.disabled = false;
                }
            });

            document.querySelectorAll('[data-toggle-emp-rename]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const slug = btn.dataset.toggleEmpRename;
                    const form = document.querySelector(`[data-rename-employee-form="${slug}"]`);
                    if (!form) return;
                    const opening = form.classList.contains('hidden');
                    form.classList.toggle('hidden');
                    if (opening) {
                        form.querySelector('input[name="name"]')?.focus();
                    }
                });
            });
            document.querySelectorAll('[data-cancel-emp-rename]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const slug = btn.dataset.cancelEmpRename;
                    document.querySelector(`[data-rename-employee-form="${slug}"]`)?.classList.add('hidden');
                    document.querySelector(`[data-emp-rename-msg="${slug}"]`)?.classList.add('hidden');
                });
            });
            document.querySelectorAll('[data-rename-employee-form]').forEach((form) => {
                const slug = form.dataset.renameEmployeeForm;
                const msgEl = document.querySelector(`[data-emp-rename-msg="${slug}"]`);
                form.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) submitBtn.disabled = true;
                    try {
                        const res = await fetch(form.action, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                            body: new FormData(form),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal mengganti nama karyawan.');
                        const newName = data.name;
                        const nameEl = document.querySelector(`[data-employee-name="${slug}"]`);
                        const avatarEl = document.querySelector(`[data-employee-avatar="${slug}"]`);
                        if (nameEl) nameEl.textContent = newName;
                        if (avatarEl && data.initials) avatarEl.textContent = data.initials;
                        document.querySelectorAll(`[data-log-filter="${slug}"], [data-stage-pill="${slug}"], [data-revision-emp-name="${slug}"]`).forEach((el) => {
                            el.textContent = newName;
                        });
                        window.dispatchEvent(new CustomEvent('kantor:team-renamed', { detail: { slug, name: newName } }));
                        form.classList.add('hidden');
                    } catch (err) {
                        if (msgEl) {
                            msgEl.className = 'mt-1 text-[10px] font-bold text-rose-700';
                            msgEl.textContent = err?.message || 'Gagal mengganti nama karyawan.';
                        }
                    } finally {
                        if (submitBtn) submitBtn.disabled = false;
                    }
                });
            });

            // 2. 1-Click Browser Google OAuth Flow (No Terminal Required)
            const pollTimers = new Map();
            const stopPoll = (id) => {
                const t = pollTimers.get(id);
                if (t) {
                    clearInterval(t);
                    pollTimers.delete(id);
                }
            };
            document.getElementById('account-pool-modal')?.addEventListener('close', () => {
                pollTimers.forEach((t) => clearInterval(t));
                pollTimers.clear();
            });

            const syncEmailUi = (id, emailLabel) => {
                if (!emailLabel || typeof emailLabel !== 'string' || !emailLabel.trim()) return;
                const clean = emailLabel.trim();
                const spanEl = document.querySelector(`[data-account-email-label="${id}"]`);
                if (spanEl) spanEl.textContent = clean;
                const inputEl = document.querySelector(`[data-account-email-input="${id}"]`);
                if (inputEl) inputEl.value = clean;
            };

            const markConnectedUi = (id, msg, emailLabel) => {
                stopPoll(id);
                syncEmailUi(id, emailLabel);
                const badge = document.querySelector(`[data-oauth-badge="${id}"]`);
                const startBtn = document.querySelector(`[data-oauth-start="${id}"]`);
                const panel = document.querySelector(`[data-oauth-panel="${id}"]`);
                const msgEl = document.querySelector(`[data-oauth-msg="${id}"]`);
                const actionsEl = document.querySelector(`[data-oauth-actions="${id}"]`);
                if (badge) {
                    badge.textContent = 'Terkoneksi OAuth';
                    badge.className = 'rounded-full px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800';
                }
                if (startBtn) {
                    startBtn.dataset.force = '1';
                    startBtn.className = 'inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-extrabold shadow-xs transition border border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-600 hover:text-white';
                    const lbl = startBtn.querySelector('span');
                    if (lbl) lbl.textContent = 'Ganti / Login Ulang';
                }
                if (actionsEl) actionsEl.classList.add('hidden');
                if (panel && msgEl) {
                    panel.className = 'mt-2.5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 space-y-1';
                    msgEl.className = 'text-[11px] font-bold text-emerald-800';
                    msgEl.textContent = msg || 'Akun Google berhasil terhubung dan siap digunakan!';
                }
                const quotaBtn = document.querySelector(`[data-quota-refresh="${id}"]`);
                const quotaBox = document.querySelector(`[data-quota-box="${id}"]`);
                if (quotaBtn) {
                    quotaBtn.classList.remove('hidden');
                    quotaBtn.click();
                }
                quotaBox?.classList.remove('hidden');
            };

            document.querySelectorAll('[data-oauth-start]').forEach((btn) => {
                const id = btn.dataset.oauthStart;
                const startUrl = btn.dataset.startUrl;
                const statusUrl = btn.dataset.statusUrl;
                const codeUrl = btn.dataset.codeUrl;
                const cancelUrl = btn.dataset.cancelUrl;

                const panel = document.querySelector(`[data-oauth-panel="${id}"]`);
                const msgEl = document.querySelector(`[data-oauth-msg="${id}"]`);
                const actionsEl = document.querySelector(`[data-oauth-actions="${id}"]`);
                const linkEl = document.querySelector(`[data-oauth-link="${id}"]`);
                const copyBtn = document.querySelector(`[data-oauth-copy="${id}"]`);
                const codeInput = document.querySelector(`[data-oauth-code-input="${id}"]`);
                const submitCodeBtn = document.querySelector(`[data-oauth-submit-code="${id}"]`);
                const cancelBtn = document.querySelector(`[data-oauth-cancel="${id}"]`);

                const applyState = (data) => {
                    if (!panel || !msgEl) return;
                    syncEmailUi(id, data?.email_label);
                    if (data.status === 'connected' || data.oauth_connected) {
                        markConnectedUi(id, data.message, data?.email_label);
                        return;
                    }
                    const isErr = data.status === 'error' || data.status === 'expired';
                    panel.className = isErr
                        ? 'mt-2.5 rounded-xl border border-rose-200 bg-rose-50/90 p-3 space-y-2'
                        : 'mt-2.5 rounded-xl border border-blue-200 bg-blue-50/60 p-3 space-y-2.5';
                    msgEl.className = isErr
                        ? 'text-[11px] leading-relaxed font-bold text-rose-800'
                        : 'text-[11px] leading-relaxed font-bold text-blue-950';
                    msgEl.textContent = data.message || 'Menunggu login Google...';

                    if (data.auth_url && linkEl && actionsEl && !isErr) {
                        linkEl.href = data.auth_url;
                        actionsEl.classList.remove('hidden');
                    } else if (isErr && actionsEl) {
                        actionsEl.classList.add('hidden');
                    }
                    if (isErr) {
                        stopPoll(id);
                    }
                };

                btn.addEventListener('click', async () => {
                    stopPoll(id);
                    if (panel) {
                        panel.className = 'mt-2.5 rounded-xl border border-blue-200 bg-blue-50/60 p-3 space-y-2.5';
                        panel.classList.remove('hidden');
                    }
                    if (msgEl) {
                        msgEl.className = 'text-[11px] font-bold text-blue-950';
                        msgEl.textContent = 'Menyiapkan tautan login Google OAuth (2-4 detik)...';
                    }
                    if (actionsEl) actionsEl.classList.add('hidden');
                    btn.disabled = true;

                    try {
                        const res = await fetch(startUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ force: btn.dataset.force === '1' }),
                        });
                        const data = await res.json().catch(() => ({}));
                        applyState(data);

                        if (data.status !== 'connected' && data.status !== 'error') {
                            const timer = setInterval(async () => {
                                try {
                                    const sRes = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                                    const sData = await sRes.json().catch(() => ({}));
                                    applyState(sData);
                                } catch {
                                    // ignore transient polling error
                                }
                            }, 2500);
                            pollTimers.set(id, timer);
                        }
                    } catch {
                        if (msgEl) {
                            msgEl.className = 'text-[11px] font-bold text-rose-700';
                            msgEl.textContent = 'Gagal menghubungi server login OAuth. Coba klik lagi.';
                        }
                    } finally {
                        btn.disabled = false;
                    }
                });

                copyBtn?.addEventListener('click', async () => {
                    if (!linkEl?.href || linkEl.href === '#') return;
                    try {
                        await navigator.clipboard.writeText(linkEl.href);
                        copyBtn.textContent = 'Tersalin ✓';
                        setTimeout(() => { copyBtn.textContent = 'Salin Link'; }, 1800);
                    } catch {
                        // ignore clipboard permission error
                    }
                });

                submitCodeBtn?.addEventListener('click', async () => {
                    const code = (codeInput?.value || '').trim();
                    if (!code) {
                        codeInput?.focus();
                        return;
                    }
                    submitCodeBtn.disabled = true;
                    const oldText = submitCodeBtn.textContent;
                    submitCodeBtn.textContent = 'Memverifikasi...';
                    try {
                        const res = await fetch(codeUrl, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ code }),
                        });
                        const data = await res.json().catch(() => ({}));
                        applyState(data);
                        if (data.status === 'connected' && codeInput) {
                            codeInput.value = '';
                        }
                    } catch {
                        if (msgEl) {
                            msgEl.className = 'text-[11px] font-bold text-rose-700';
                            msgEl.textContent = 'Gagal mengirim kode otorisasi. Coba lagi.';
                        }
                    } finally {
                        submitCodeBtn.disabled = false;
                        submitCodeBtn.textContent = oldText;
                    }
                });

                cancelBtn?.addEventListener('click', async () => {
                    stopPoll(id);
                    panel?.classList.add('hidden');
                    try {
                        await fetch(cancelUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        });
                    } catch {
                        // ignore
                    }
                });
            });

            // 3. Account Quota (5-Hour & Weekly Limits + Local Reset Schedule)
            const formatLocalReset = (iso) => {
                if (!iso) return '—';
                const d = new Date(iso);
                if (Number.isNaN(d.getTime())) return '—';
                return d.toLocaleString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    hour: '2-digit',
                    minute: '2-digit',
                });
            };

            const hydrateIsoTimestamps = (root = document) => {
                root.querySelectorAll('[data-iso-time]').forEach((el) => {
                    const iso = el.getAttribute('data-iso-time');
                    if (iso) el.textContent = formatLocalReset(iso);
                });
            };
            hydrateIsoTimestamps();

            const renderQuotaBox = (accountId, quota) => {
                syncEmailUi(accountId, quota?.email_label);
                const box = document.querySelector(`[data-quota-box="${accountId}"]`);
                if (!box) return;
                box.classList.remove('hidden');
                box.textContent = '';

                const oauthBadge = document.querySelector(`[data-oauth-badge="${accountId}"]`);
                const summaryPill = document.querySelector(`[data-quota-summary-pill="${accountId}"]`);
                const gemPct = typeof quota?.gemini?.five_hour?.percent === 'number' ? Math.round(quota.gemini.five_hour.percent) : null;
                if (summaryPill) {
                    if (quota?.ok && gemPct !== null) {
                        summaryPill.textContent = `Gemini ${gemPct}%`;
                        summaryPill.className = `rounded-full px-2 py-0.5 text-[10px] font-extrabold ${gemPct >= 40 ? 'bg-emerald-100 text-emerald-800' : (gemPct >= 15 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800')}`;
                    } else {
                        summaryPill.classList.add('hidden');
                    }
                }
                if (quota?.oauth_expired && oauthBadge) {
                    oauthBadge.textContent = 'Perlu Login Ulang';
                    oauthBadge.className = 'rounded-full px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800';
                } else if (quota?.ok && oauthBadge) {
                    oauthBadge.textContent = 'Terkoneksi OAuth';
                    oauthBadge.className = 'rounded-full px-2 py-0.5 text-[10px] font-bold bg-emerald-100 text-emerald-800';
                }

                if (!quota || !quota.ok) {
                    const msgWrap = document.createElement('div');
                    msgWrap.className = 'flex items-center justify-between gap-2 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[10.5px] font-semibold text-amber-800';
                    const msg = document.createElement('span');
                    msg.textContent = quota?.error || 'Sisa limit akun belum dimuat.';
                    msgWrap.appendChild(msg);
                    box.appendChild(msgWrap);
                    return;
                }

                box.dataset.quotaCached = '1';
                box.dataset.quotaCheckedAt = quota.checked_at || '';

                const top = document.createElement('div');
                top.className = 'mb-2 flex flex-wrap items-center justify-between gap-1 text-[10px]';
                const title = document.createElement('span');
                title.className = 'font-extrabold text-slate-700';
                title.textContent = 'Sisa Limit Kuota Real-Time';
                const stamp = document.createElement('span');
                stamp.className = 'text-slate-500';
                stamp.textContent = quota.notice
                    ? `${quota.notice}`
                    : (quota.checked_at ? `Dicek: ${formatLocalReset(quota.checked_at)}` : 'Terbaru');
                top.append(title, stamp);
                box.appendChild(top);

                const grid = document.createElement('div');
                grid.className = 'grid grid-cols-1 gap-2 sm:grid-cols-2';

                [
                    ['gemini', 'Gemini Models'],
                    ['claude', 'Claude / GPT Models'],
                ].forEach(([gKey, gLabel]) => {
                    const grp = quota[gKey] || null;
                    const card = document.createElement('div');
                    card.className = 'rounded-lg border border-slate-200/80 bg-white p-2 space-y-1.5';
                    const heading = document.createElement('p');
                    heading.className = 'text-[10px] font-extrabold text-blue-950';
                    heading.textContent = gLabel;
                    card.appendChild(heading);

                    [
                        ['five_hour', 'Limit 5 Jam'],
                        ['weekly', 'Limit Mingguan'],
                    ].forEach(([wKey, wLabel]) => {
                        const b = grp?.[wKey] || null;
                        const pct = typeof b?.percent === 'number' ? b.percent : null;
                        const barColor = pct === null ? 'bg-slate-300' : (pct >= 40 ? 'bg-emerald-500' : (pct >= 15 ? 'bg-amber-500' : 'bg-rose-500'));
                        const txtColor = pct === null ? 'text-slate-500' : (pct >= 40 ? 'text-emerald-700' : (pct >= 15 ? 'text-amber-700' : 'text-rose-700'));

                        const wrap = document.createElement('div');
                        const row = document.createElement('div');
                        row.className = 'flex items-center justify-between text-[10px]';
                        const lbl = document.createElement('span');
                        lbl.className = 'font-semibold text-slate-600';
                        lbl.textContent = wLabel;
                        const val = document.createElement('span');
                        val.className = `font-extrabold ${txtColor}`;
                        val.textContent = pct !== null ? `${pct}%` : '—';
                        row.append(lbl, val);

                        const track = document.createElement('div');
                        track.className = 'mt-0.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100';
                        const bar = document.createElement('div');
                        bar.className = `h-full rounded-full ${barColor}`;
                        bar.style.width = `${pct ?? 0}%`;
                        track.appendChild(bar);

                        const metaRow = document.createElement('p');
                        metaRow.className = 'mt-0.5 flex items-center justify-between gap-1 text-[9.5px] text-slate-500';
                        const resetSpan = document.createElement('span');
                        resetSpan.textContent = 'Reset: ';
                        const resetStrong = document.createElement('strong');
                        resetStrong.className = 'text-slate-700';
                        resetStrong.textContent = formatLocalReset(b?.reset_at);
                        resetSpan.appendChild(resetStrong);
                        const descSpan = document.createElement('span');
                        descSpan.textContent = b?.description || '—';
                        metaRow.append(resetSpan, descSpan);

                        wrap.append(row, track, metaRow);
                        card.appendChild(wrap);
                    });

                    grid.appendChild(card);
                });

                box.appendChild(grid);
            };

            document.querySelectorAll('[data-quota-refresh]').forEach((btn) => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.quotaRefresh;
                    const url = btn.dataset.quotaUrl;
                    if (!id || !url) return;
                    const oldText = btn.textContent;
                    btn.disabled = true;
                    btn.textContent = 'Cek...';
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        });
                        const data = await res.json().catch(() => null);
                        renderQuotaBox(id, data);
                    } finally {
                        btn.disabled = false;
                        btn.textContent = oldText;
                    }
                });
            });

            const refreshAllQuotasBtn = document.getElementById('btn-refresh-all-quotas');
            const runRefreshAllQuotas = async () => {
                if (!refreshAllQuotasBtn) return;
                const url = refreshAllQuotasBtn.dataset.refreshAllUrl;
                if (!url) return;
                const labelSpan = refreshAllQuotasBtn.querySelector('span');
                const oldLabel = labelSpan ? labelSpan.textContent : '';
                refreshAllQuotasBtn.disabled = true;
                if (labelSpan) labelSpan.textContent = 'Memeriksa Limit...';
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                    const data = await res.json().catch(() => ({}));
                    const quotas = data.quotas || {};
                    Object.entries(quotas).forEach(([accId, snap]) => renderQuotaBox(accId, snap));
                } finally {
                    refreshAllQuotasBtn.disabled = false;
                    if (labelSpan) labelSpan.textContent = oldLabel;
                }
            };
            refreshAllQuotasBtn?.addEventListener('click', runRefreshAllQuotas);

            // Auto-refresh uncached connected account quotas once when Account Pool CLI section is visible
            let autoQuotaTriggered = false;
            document.querySelectorAll('[data-open-modal="account-pool-modal"]').forEach((trigger) => {
                trigger.addEventListener('click', () => {
                    if (autoQuotaTriggered) return;
                    if (engineSecCli?.classList.contains('hidden')) return;
                    const needsFetch = [...document.querySelectorAll('[data-quota-box]')].some(
                        (el) => !el.classList.contains('hidden') && el.dataset.quotaCached !== '1'
                    );
                    if (needsFetch) {
                        autoQuotaTriggered = true;
                        runRefreshAllQuotas();
                    }
                });
            });
            // 4. Multi-Account ElevenLabs Voiceover Tab inside Setup Akun Modal
            (() => {
                const elPanel = document.querySelector('[data-ai-setup-panel="elevenlabs"]');
                if (!elPanel) return;
                const saveUrl = elPanel.dataset.elSaveUrl || '';
                const activateUrl = elPanel.dataset.elActivateUrl || '';
                const checkUrl = elPanel.dataset.elCheckUrl || '';
                const deleteBase = elPanel.dataset.elDeleteUrlBase || '';
                const activeBadge = document.getElementById('el-active-badge');
                const feedbackBox = document.getElementById('el-tab-feedback');
                const listWrap = document.getElementById('el-accounts-list');
                const checkActiveBtn = document.getElementById('btn-el-check-active');
                const addForm = document.getElementById('el-add-account-form');
                const nameInput = document.getElementById('el-new-name');
                const keyInput = document.getElementById('el-new-key');
                const addBtn = document.getElementById('btn-el-add-account');
                const voiceForm = document.getElementById('el-voice-defaults-form');
                const voiceBtn = document.getElementById('btn-el-save-voices');
                const ttsSelect = document.getElementById('el-tts-provider');
                const genderSelect = document.getElementById('el-voice-gender');
                const femSelect = document.getElementById('el-voice-female');
                const maleSelect = document.getElementById('el-voice-male');
                const customVoiceInput = document.getElementById('el-custom-voice-id');

                let accounts = [];
                try {
                    accounts = JSON.parse(document.getElementById('kantor-el-accounts-json')?.textContent || '[]');
                } catch {}

                const showElFeedback = (ok, msg) => {
                    if (!feedbackBox) return;
                    feedbackBox.className = ok
                        ? 'mt-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800'
                        : 'mt-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                    feedbackBox.textContent = msg || '';
                    feedbackBox.classList.toggle('hidden', !msg);
                };

                const renderElAccounts = () => {
                    if (!listWrap) return;
                    listWrap.textContent = '';
                    const activeAcc = accounts.find((a) => a.is_active);
                    if (activeBadge) {
                        if (activeAcc) {
                            activeBadge.className = 'rounded-full px-2.5 py-0.5 text-[10px] font-extrabold bg-emerald-100 text-emerald-800';
                            activeBadge.textContent = `Aktif: ${activeAcc.name}`;
                        } else {
                            activeBadge.className = 'rounded-full px-2.5 py-0.5 text-[10px] font-extrabold bg-amber-100 text-amber-800';
                            activeBadge.textContent = accounts.length > 0 ? 'Belum Dipilih' : 'Belum Diisi';
                        }
                    }

                    if (!Array.isArray(accounts) || accounts.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3 py-2.5 text-[11px] font-semibold text-slate-500';
                        empty.textContent = 'Belum ada akun ElevenLabs tersimpan. Tempel API Key ElevenLabs Anda di form atas.';
                        listWrap.appendChild(empty);
                        return;
                    }

                    accounts.forEach((acc) => {
                        const card = document.createElement('div');
                        card.className = `flex flex-col gap-2 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between ${acc.is_active ? 'border-emerald-300 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/70'}`;

                        const info = document.createElement('div');
                        info.className = 'min-w-0 space-y-0.5';
                        const topRow = document.createElement('div');
                        topRow.className = 'flex flex-wrap items-center gap-1.5';
                        const title = document.createElement('span');
                        title.className = 'text-xs font-extrabold text-slate-900';
                        title.textContent = acc.name || 'Akun ElevenLabs';
                        const mask = document.createElement('span');
                        mask.className = 'ka-code-pill';
                        mask.textContent = acc.masked || 'sk_••••';
                        topRow.append(title, mask);
                        if (acc.is_active) {
                            const pill = document.createElement('span');
                            pill.className = 'rounded-full bg-emerald-600 px-2 py-0.5 text-[9.5px] font-extrabold text-white';
                            pill.textContent = 'Aktif Sekarang';
                            topRow.appendChild(pill);
                        }
                        info.appendChild(topRow);

                        const q = acc.last_quota || null;
                        const sub = document.createElement('p');
                        sub.className = 'text-[10.5px] font-semibold ' + (q && q.remaining_characters === 0 ? 'text-rose-700' : 'text-slate-600');
                        if (q && typeof q.remaining_characters === 'number') {
                            sub.textContent = `Tier: ${String(q.tier || 'free').toUpperCase()} • Sisa ${Number(q.remaining_characters).toLocaleString('id-ID')} / ${Number(q.character_limit || 0).toLocaleString('id-ID')} karakter`;
                        } else {
                            sub.textContent = 'Klik Cek Credit untuk melihat sisa karakter akun ini.';
                        }
                        info.appendChild(sub);

                        const actions = document.createElement('div');
                        actions.className = 'flex shrink-0 flex-wrap items-center gap-1.5';

                        const chkBtn = document.createElement('button');
                        chkBtn.type = 'button';
                        chkBtn.className = 'cursor-pointer rounded-lg border border-indigo-200 bg-white px-2.5 py-1.5 text-[10.5px] font-bold text-indigo-700 transition hover:bg-indigo-600 hover:text-white disabled:opacity-60';
                        chkBtn.textContent = 'Cek Credit';
                        chkBtn.addEventListener('click', async () => {
                            chkBtn.disabled = true;
                            chkBtn.textContent = 'Cek...';
                            try {
                                const res = await fetch(checkUrl, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify({ account_id: acc.id }),
                                });
                                const data = await res.json().catch(() => ({}));
                                if (Array.isArray(data.accounts)) accounts = data.accounts;
                                renderElAccounts();
                                showElFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal cek credit ElevenLabs.');
                            } finally {
                                chkBtn.disabled = false;
                                chkBtn.textContent = 'Cek Credit';
                            }
                        });
                        actions.appendChild(chkBtn);

                        if (!acc.is_active) {
                            const useBtn = document.createElement('button');
                            useBtn.type = 'button';
                            useBtn.className = 'cursor-pointer rounded-lg bg-blue-600 px-2.5 py-1.5 text-[10.5px] font-extrabold text-white transition hover:bg-blue-700 disabled:opacity-60';
                            useBtn.textContent = 'Pakai Akun Ini';
                            useBtn.addEventListener('click', async () => {
                                useBtn.disabled = true;
                                try {
                                    const res = await fetch(activateUrl, {
                                        method: 'POST',
                                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                        body: JSON.stringify({ account_id: acc.id }),
                                    });
                                    const data = await res.json().catch(() => ({}));
                                    if (Array.isArray(data.accounts)) accounts = data.accounts;
                                    renderElAccounts();
                                    showElFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal mengganti akun ElevenLabs.');
                                } finally {
                                    useBtn.disabled = false;
                                }
                            });
                            actions.appendChild(useBtn);
                        }

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[10.5px] font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white disabled:opacity-60';
                        delBtn.textContent = 'Hapus';
                        delBtn.addEventListener('click', async () => {
                            delBtn.disabled = true;
                            try {
                                const res = await fetch(`${deleteBase}/${encodeURIComponent(acc.id)}`, {
                                    method: 'DELETE',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                });
                                const data = await res.json().catch(() => ({}));
                                if (Array.isArray(data.accounts)) accounts = data.accounts;
                                renderElAccounts();
                                showElFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menghapus akun ElevenLabs.');
                            } finally {
                                delBtn.disabled = false;
                            }
                        });
                        actions.appendChild(delBtn);

                        card.append(info, actions);
                        listWrap.appendChild(card);
                    });
                };

                renderElAccounts();

                checkActiveBtn?.addEventListener('click', async () => {
                    checkActiveBtn.disabled = true;
                    const activeAcc = accounts.find((a) => a.is_active);
                    try {
                        const res = await fetch(checkUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ account_id: activeAcc?.id || null }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.accounts)) accounts = data.accounts;
                        renderElAccounts();
                        showElFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal cek credit ElevenLabs.');
                    } finally {
                        checkActiveBtn.disabled = false;
                    }
                });

                addForm?.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    const rawKey = keyInput?.value?.trim() || '';
                    if (!rawKey) {
                        showElFeedback(false, 'Tempel API Key ElevenLabs (sk_...) terlebih dahulu.');
                        keyInput?.focus();
                        return;
                    }
                    if (addBtn) addBtn.disabled = true;
                    try {
                        const res = await fetch(saveUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({
                                account_name: nameInput?.value?.trim() || '',
                                elevenlabs_api_key: rawKey,
                                activate_account: true,
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.accounts)) accounts = data.accounts;
                        if (res.ok && data.ok) {
                            if (nameInput) nameInput.value = '';
                            if (keyInput) keyInput.value = '';
                        }
                        renderElAccounts();
                        showElFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menyimpan akun ElevenLabs.');
                    } finally {
                        if (addBtn) addBtn.disabled = false;
                    }
                });

                voiceForm?.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    if (voiceBtn) voiceBtn.disabled = true;
                    try {
                        const res = await fetch(saveUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({
                                tts_provider: ttsSelect?.value || 'elevenlabs',
                                default_voice_gender: genderSelect?.value || 'auto',
                                elevenlabs_voice_female: femSelect?.value || '',
                                elevenlabs_voice_male: maleSelect?.value || '',
                                elevenlabs_custom_voice_id: customVoiceInput?.value?.trim() || '',
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        showElFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menyimpan pengaturan suara.');
                    } finally {
                        if (voiceBtn) voiceBtn.disabled = false;
                    }
                });
            })();

            // 4B. Google AI Studio (Gemini TTS) Multi-Key Manager & Live Limit Tracker
            (() => {
                const gmPanel = document.querySelector('[data-ai-setup-panel="gemini_tts"]');
                if (!gmPanel) return;
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const saveUrl = gmPanel.dataset.gmSaveUrl || '';
                const activateUrl = gmPanel.dataset.gmActivateUrl || '';
                const checkUrl = gmPanel.dataset.gmCheckUrl || '';
                const resetUrl = gmPanel.dataset.gmResetUrl || '';
                const deleteBase = gmPanel.dataset.gmDeleteUrlBase || '';
                const summaryBadge = document.getElementById('gm-summary-badge');
                const feedbackBox = document.getElementById('gm-tab-feedback');
                const listWrap = document.getElementById('gm-accounts-list');
                const checkActiveBtn = document.getElementById('btn-gm-check-active');
                const resetAllBtn = document.getElementById('btn-gm-reset-all');
                const addForm = document.getElementById('gm-add-account-form');
                const nameInput = document.getElementById('gm-new-name');
                const keyInput = document.getElementById('gm-new-key');
                const limitInput = document.getElementById('gm-new-limit');
                const addBtn = document.getElementById('btn-gm-add-account');
                const voiceForm = document.getElementById('gm-voice-defaults-form');
                const voiceBtn = document.getElementById('btn-gm-save-voices');
                const ttsSelect = document.getElementById('gm-tts-provider');
                const voiceDefSelect = document.getElementById('gm-voice-default');

                let accounts = [];
                let summary = {};
                try { accounts = JSON.parse(document.getElementById('kantor-gm-accounts-json')?.textContent || '[]'); } catch {}
                try { summary = JSON.parse(document.getElementById('kantor-gm-summary-json')?.textContent || '{}'); } catch {}

                const showGmFeedback = (ok, msg) => {
                    if (!feedbackBox) return;
                    feedbackBox.className = ok
                        ? 'mt-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800'
                        : 'mt-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                    feedbackBox.textContent = msg || '';
                    feedbackBox.classList.toggle('hidden', !msg);
                };

                const renderGmAccounts = () => {
                    if (!listWrap) return;
                    listWrap.textContent = '';
                    const totRem = Number(summary.total_remaining_today ?? accounts.reduce((s, a) => s + (a.status === 'invalid' ? 0 : Number(a.remaining_today || 0)), 0));
                    const totLim = Number(summary.total_daily_limit ?? accounts.reduce((s, a) => s + (a.status === 'invalid' ? 0 : Number(a.daily_limit || 15)), 0));
                    const actKeys = Number(summary.active_keys ?? accounts.filter((a) => a.status === 'active' && Number(a.remaining_today || 0) > 0).length);
                    if (summaryBadge) {
                        summaryBadge.className = 'rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ' + (totRem > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800');
                        summaryBadge.textContent = `Sisa ${totRem} / ${totLim} req hari ini (${actKeys} key aktif)`;
                    }

                    if (!Array.isArray(accounts) || accounts.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3 py-2.5 text-[11px] font-semibold text-slate-500';
                        empty.textContent = 'Belum ada API Key Google AI Studio tersimpan. Tambahkan key pertama Anda di atas.';
                        listWrap.appendChild(empty);
                        return;
                    }

                    accounts.forEach((acc) => {
                        const lim = Math.max(1, Number(acc.daily_limit || 15));
                        const rem = Math.max(0, Number(acc.remaining_today ?? lim));
                        const used = Math.max(0, Number(acc.used_today || 0));
                        const pct = Math.min(100, Math.round((rem / lim) * 100));
                        const isExh = acc.status === 'exhausted' || rem <= 0;
                        const isInv = acc.status === 'invalid';

                        const card = document.createElement('div');
                        card.className = `flex flex-col gap-2.5 rounded-xl border p-3 sm:flex-row sm:items-center sm:justify-between ${acc.is_active ? 'border-emerald-400 bg-emerald-50/70 ring-1 ring-emerald-200' : (isInv || isExh ? 'border-rose-200 bg-rose-50/40' : 'border-slate-200 bg-slate-50/70 hover:border-blue-300')}`;

                        const activateThisKey = async (btn) => {
                            if (acc.is_active || !activateUrl) return;
                            if (btn) btn.disabled = true;
                            try {
                                const res = await fetch(activateUrl, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify({ account_id: acc.id }),
                                });
                                const data = await res.json().catch(() => ({}));
                                if (Array.isArray(data.accounts)) accounts = data.accounts;
                                if (data.summary) summary = data.summary;
                                renderGmAccounts();
                                showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal mengganti key aktif.');
                            } finally {
                                if (btn) btn.disabled = false;
                            }
                        };

                        const selector = document.createElement('button');
                        selector.type = 'button';
                        selector.setAttribute('role', 'radio');
                        selector.setAttribute('aria-checked', acc.is_active ? 'true' : 'false');
                        selector.setAttribute('title', acc.is_active ? 'Key ini sedang dicentang & dipakai' : 'Klik untuk mencentang dan memakai key ini');
                        selector.className = `flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-md border-2 transition ${acc.is_active ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-slate-300 bg-white text-transparent hover:border-blue-500'}`;
                        selector.textContent = '✓';
                        selector.addEventListener('click', () => activateThisKey(selector));

                        const leftGroup = document.createElement('div');
                        leftGroup.className = 'flex min-w-0 flex-1 items-start gap-2.5';

                        const info = document.createElement('div');
                        info.className = 'min-w-0 flex-1 space-y-1';
                        const topRow = document.createElement('div');
                        topRow.className = 'flex flex-wrap items-center gap-1.5';
                        const title = document.createElement('span');
                        title.className = 'text-xs font-extrabold text-slate-900';
                        title.textContent = acc.name || 'Google AI Studio Key';
                        const mask = document.createElement('span');
                        mask.className = 'ka-code-pill';
                        mask.textContent = acc.masked || 'AIza••••';
                        topRow.append(title, mask);
                        if (acc.is_active) {
                            const pill = document.createElement('span');
                            pill.className = 'rounded-full bg-emerald-600 px-2 py-0.5 text-[9.5px] font-extrabold text-white';
                            pill.textContent = 'Aktif Sekarang';
                            topRow.appendChild(pill);
                        }
                        if (isInv) {
                            const pill = document.createElement('span');
                            pill.className = 'rounded-full bg-rose-600 px-2 py-0.5 text-[9.5px] font-extrabold text-white';
                            pill.textContent = 'Key Invalid';
                            topRow.appendChild(pill);
                        } else if (isExh) {
                            const pill = document.createElement('span');
                            pill.className = 'rounded-full bg-amber-600 px-2 py-0.5 text-[9.5px] font-extrabold text-white';
                            pill.textContent = 'Limit Habis';
                            topRow.appendChild(pill);
                        }
                        info.appendChild(topRow);

                        const sub = document.createElement('p');
                        sub.className = 'text-[10.5px] font-semibold ' + (isInv || isExh ? 'text-rose-700' : 'text-slate-600');
                        sub.textContent = `Sisa Limit Harian: ${rem} / ${lim} req (Terpakai: ${used})${acc.last_quota?.message ? ' • ' + acc.last_quota.message : ''}`;
                        info.appendChild(sub);

                        const barWrap = document.createElement('div');
                        barWrap.className = 'h-1.5 w-full max-w-xs overflow-hidden rounded-full bg-slate-200';
                        const barFill = document.createElement('div');
                        barFill.className = 'h-full rounded-full transition-all ' + (isInv || isExh ? 'bg-rose-500' : (pct > 40 ? 'bg-emerald-500' : 'bg-amber-500'));
                        barFill.style.width = `${pct}%`;
                        barWrap.appendChild(barFill);
                        info.appendChild(barWrap);

                        const actions = document.createElement('div');
                        actions.className = 'flex shrink-0 flex-wrap items-center gap-1.5';

                        const chkBtn = document.createElement('button');
                        chkBtn.type = 'button';
                        chkBtn.className = 'cursor-pointer rounded-lg border border-emerald-200 bg-white px-2.5 py-1.5 text-[10.5px] font-bold text-emerald-700 transition hover:bg-emerald-600 hover:text-white disabled:opacity-60';
                        chkBtn.textContent = 'Cek Limit';
                        chkBtn.addEventListener('click', async () => {
                            chkBtn.disabled = true;
                            chkBtn.textContent = 'Cek...';
                            try {
                                const res = await fetch(checkUrl, {
                                    method: 'POST',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                    body: JSON.stringify({ account_id: acc.id }),
                                });
                                const data = await res.json().catch(() => ({}));
                                if (Array.isArray(data.accounts)) accounts = data.accounts;
                                if (data.summary) summary = data.summary;
                                renderGmAccounts();
                                showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal cek API Key Google AI Studio.');
                            } finally {
                                chkBtn.disabled = false;
                                chkBtn.textContent = 'Cek Limit';
                            }
                        });
                        actions.appendChild(chkBtn);

                        if (!acc.is_active) {
                            const useBtn = document.createElement('button');
                            useBtn.type = 'button';
                            useBtn.className = 'cursor-pointer rounded-lg bg-blue-600 px-2.5 py-1.5 text-[10.5px] font-extrabold text-white transition hover:bg-blue-700 disabled:opacity-60';
                            useBtn.textContent = 'Pakai Key Ini';
                            useBtn.addEventListener('click', () => activateThisKey(useBtn));
                            actions.appendChild(useBtn);
                        }

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[10.5px] font-bold text-rose-700 transition hover:bg-rose-600 hover:text-white disabled:opacity-60';
                        delBtn.textContent = 'Hapus';
                        delBtn.addEventListener('click', async () => {
                            delBtn.disabled = true;
                            try {
                                const res = await fetch(`${deleteBase}/${encodeURIComponent(acc.id)}`, {
                                    method: 'DELETE',
                                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                });
                                const data = await res.json().catch(() => ({}));
                                if (Array.isArray(data.accounts)) accounts = data.accounts;
                                if (data.summary) summary = data.summary;
                                renderGmAccounts();
                                showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menghapus key.');
                            } finally {
                                delBtn.disabled = false;
                            }
                        });
                        actions.appendChild(delBtn);

                        leftGroup.append(selector, info);
                        card.append(leftGroup, actions);
                        listWrap.appendChild(card);
                    });
                };

                renderGmAccounts();

                checkActiveBtn?.addEventListener('click', async () => {
                    checkActiveBtn.disabled = true;
                    const activeAcc = accounts.find((a) => a.is_active);
                    try {
                        const res = await fetch(checkUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({ account_id: activeAcc?.id || null }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.accounts)) accounts = data.accounts;
                        if (data.summary) summary = data.summary;
                        renderGmAccounts();
                        showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal cek limit Google AI Studio.');
                    } finally {
                        checkActiveBtn.disabled = false;
                    }
                });

                resetAllBtn?.addEventListener('click', async () => {
                    resetAllBtn.disabled = true;
                    try {
                        const res = await fetch(resetUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.accounts)) accounts = data.accounts;
                        if (data.summary) summary = data.summary;
                        renderGmAccounts();
                        showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal reset hitungan.');
                    } finally {
                        resetAllBtn.disabled = false;
                    }
                });

                addForm?.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    const rawKey = keyInput?.value?.trim() || '';
                    if (!rawKey) {
                        showGmFeedback(false, 'Tempel API Key Google AI Studio terlebih dahulu.');
                        keyInput?.focus();
                        return;
                    }
                    if (addBtn) addBtn.disabled = true;
                    try {
                        const res = await fetch(saveUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({
                                account_name: nameInput?.value?.trim() || '',
                                gemini_api_key: rawKey,
                                daily_limit: Math.max(1, Number(limitInput?.value || 15)),
                                activate_account: true,
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (Array.isArray(data.accounts)) accounts = data.accounts;
                        if (data.summary) summary = data.summary;
                        if (res.ok && data.ok) {
                            if (nameInput) nameInput.value = '';
                            if (keyInput) keyInput.value = '';
                        }
                        renderGmAccounts();
                        showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menyimpan API Key Google AI Studio.');
                    } finally {
                        if (addBtn) addBtn.disabled = false;
                    }
                });

                voiceForm?.addEventListener('submit', async (ev) => {
                    ev.preventDefault();
                    if (voiceBtn) voiceBtn.disabled = true;
                    try {
                        const res = await fetch(saveUrl, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            body: JSON.stringify({
                                tts_provider: ttsSelect?.value || 'gemini_tts',
                                gemini_tts_voice: voiceDefSelect?.value || 'auto',
                            }),
                        });
                        const data = await res.json().catch(() => ({}));
                        showGmFeedback(Boolean(res.ok && data.ok), data.message || 'Gagal menyimpan pengaturan suara Gemini TTS.');
                    } finally {
                        if (voiceBtn) voiceBtn.disabled = false;
                    }
                });
            })();

            // 4C. Optional Multi-Role Story Character List Editor (Main / Antagonist / Supporting)
            document.querySelectorAll('[data-story-chars-editor]').forEach((editor) => {
                const hiddenInput = editor.querySelector('[data-story-chars-input]');
                const listEl = editor.querySelector('[data-story-chars-list]');
                if (!hiddenInput || !listEl) return;

                const roleMeta = {
                    main: { label: 'Utama', cls: 'bg-blue-100 text-blue-800 border-blue-200' },
                    antagonist: { label: 'Antagonis', cls: 'bg-rose-100 text-rose-800 border-rose-200' },
                    supporting: { label: 'Pendukung', cls: 'bg-amber-100 text-amber-800 border-amber-200' },
                };

                let rows = [];
                try {
                    const parsed = JSON.parse(hiddenInput.value || '[]');
                    if (Array.isArray(parsed)) rows = parsed;
                } catch {}

                const syncHidden = () => {
                    const clean = rows
                        .map((r) => ({
                            role: roleMeta[r.role] ? r.role : 'main',
                            name: String(r.name || '').trim(),
                            note: String(r.note || '').trim(),
                        }))
                        .filter((r) => r.name !== '');
                    hiddenInput.value = JSON.stringify(clean);
                };

                const renderRows = () => {
                    listEl.textContent = '';
                    if (rows.length === 0) {
                        const hint = document.createElement('p');
                        hint.className = 'text-[10.5px] italic text-slate-400';
                        hint.textContent = 'Belum ada karakter khusus — naskah akan membuat nama tokoh secara otomatis.';
                        listEl.appendChild(hint);
                        syncHidden();
                        return;
                    }

                    rows.forEach((row, idx) => {
                        const meta = roleMeta[row.role] || roleMeta.main;
                        const wrap = document.createElement('div');
                        wrap.className = 'grid grid-cols-12 items-center gap-1.5 rounded-lg border border-slate-200/80 bg-white p-1.5';

                        const badge = document.createElement('span');
                        badge.className = `col-span-3 sm:col-span-2 truncate rounded-md border px-1.5 py-1 text-center text-[10px] font-extrabold ${meta.cls}`;
                        badge.textContent = meta.label;

                        const nameIn = document.createElement('input');
                        nameIn.type = 'text';
                        nameIn.value = row.name || '';
                        nameIn.placeholder = 'Nama (mis. Alwi)';
                        nameIn.className = 'col-span-4 sm:col-span-4 h-8 rounded-lg border border-blue-200 bg-white px-2 text-[11px] font-semibold text-slate-800 focus:border-blue-500 focus:outline-none';
                        nameIn.addEventListener('input', () => {
                            rows[idx].name = nameIn.value;
                            syncHidden();
                        });

                        const noteIn = document.createElement('input');
                        noteIn.type = 'text';
                        noteIn.value = row.note || '';
                        noteIn.placeholder = 'Ciri / sifat (opsional)';
                        noteIn.className = 'col-span-4 sm:col-span-5 h-8 rounded-lg border border-slate-200 bg-white px-2 text-[11px] text-slate-700 focus:border-blue-500 focus:outline-none';
                        noteIn.addEventListener('input', () => {
                            rows[idx].note = noteIn.value;
                            syncHidden();
                        });

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'col-span-1 flex h-8 cursor-pointer items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-xs font-extrabold text-rose-700 hover:bg-rose-600 hover:text-white';
                        delBtn.textContent = '×';
                        delBtn.title = 'Hapus karakter';
                        delBtn.addEventListener('click', () => {
                            rows.splice(idx, 1);
                            renderRows();
                        });

                        wrap.append(badge, nameIn, noteIn, delBtn);
                        listEl.appendChild(wrap);
                    });

                    syncHidden();
                };

                editor.querySelectorAll('[data-add-char-role]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        if (rows.length >= 15) return;
                        const role = btn.getAttribute('data-add-char-role') || 'main';
                        rows.push({ role, name: '', note: '' });
                        renderRows();
                        const inputs = listEl.querySelectorAll('input[type="text"]');
                        if (inputs.length >= 2) inputs[inputs.length - 2].focus();
                    });
                });

                editor.closest('form')?.addEventListener('submit', syncHidden);
                renderRows();
            });

            // 5. Quick Jump to Specific Setup Akun Tab + White-Label Brand Profile AJAX
            document.querySelectorAll('[data-open-ai-setup-tab]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const targetTab = btn.getAttribute('data-open-ai-setup-tab') || 'main';
                    document.querySelectorAll('dialog[open]').forEach((openDlg) => {
                        if (openDlg.id !== 'account-pool-modal') {
                            openDlg.close();
                        }
                    });
                    const accModal = document.getElementById('account-pool-modal');
                    if (accModal && !accModal.open && typeof accModal.showModal === 'function') {
                        accModal.showModal();
                    }
                    const tabTrigger = document.querySelector(`[data-ai-setup-tab="${targetTab}"]`);
                    tabTrigger?.click();
                });
            });

            const brandProfileForm = document.getElementById('brand-profile-settings-form');
            const brandProfileBtn = document.getElementById('btn-save-brand-profile');
            const brandProfileFeedback = document.getElementById('brand-profile-feedback');
            brandProfileForm?.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                if (brandProfileBtn) brandProfileBtn.disabled = true;
                brandProfileFeedback?.classList.add('hidden');
                try {
                    const res = await fetch(brandProfileForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: new FormData(brandProfileForm),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok || !data.ok) {
                        const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                        throw new Error(firstErr || data.message || 'Gagal menyimpan pengaturan profil & brand.');
                    }
                    const bs = data.brand_settings || {};
                    if (bs.brand_name) {
                        const hName = document.getElementById('header-brand-name');
                        if (hName) hName.textContent = bs.brand_name;
                        document.title = `Ruang Kantor 3D — ${bs.brand_name}`;
                    }
                    const hSub = document.getElementById('header-brand-subtitle');
                    if (hSub && bs.brand_subtitle !== undefined) {
                        hSub.textContent = bs.brand_subtitle;
                        hSub.classList.toggle('hidden', !bs.brand_subtitle);
                    }
                    if (bs.owner_name) {
                        window.__KANTOR_OWNER_NAME__ = bs.owner_name;
                        const bossNameEl = document.querySelector('[data-boss-name]');
                        const bossAvatarEl = document.querySelector('[data-boss-avatar]');
                        if (bossNameEl) bossNameEl.textContent = bs.owner_name;
                        if (bossAvatarEl && data.initials) bossAvatarEl.textContent = data.initials;
                        document.querySelectorAll('[data-owner-name-pill]').forEach((pill) => {
                            pill.textContent = bs.owner_name;
                        });
                        window.dispatchEvent(new CustomEvent('kantor:team-renamed', { detail: { slug: 'boss', name: bs.owner_name } }));
                    }
                    window.dispatchEvent(new CustomEvent('kantor:brand-updated', { detail: bs }));
                    brandProfileForm.querySelectorAll('input[type="password"]').forEach((inp) => { inp.value = ''; });
                    if (brandProfileFeedback) {
                        brandProfileFeedback.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800';
                        brandProfileFeedback.textContent = data.message || 'Profil Brand White-Label berhasil disimpan!';
                        brandProfileFeedback.classList.remove('hidden');
                    }
                } catch (err) {
                    if (brandProfileFeedback) {
                        brandProfileFeedback.className = 'rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-bold text-rose-800';
                        brandProfileFeedback.textContent = err?.message || 'Gagal menyimpan pengaturan profil & brand.';
                        brandProfileFeedback.classList.remove('hidden');
                    }
                } finally {
                    if (brandProfileBtn) brandProfileBtn.disabled = false;
                }
            });

            // 5) Two-way sync for clickable Google AI Studio vs ElevenLabs radio cards
            document.querySelectorAll('[data-tts-card-group]').forEach((group) => {
                const selectId = group.getAttribute('data-tts-card-group');
                const selectEl = selectId ? document.getElementById(selectId) : null;
                if (!selectEl) return;

                const syncCards = () => {
                    const active = selectEl.value;
                    group.querySelectorAll('[data-tts-card]').forEach((card) => {
                        const prov = card.getAttribute('data-tts-card');
                        const isSel = active === prov;
                        const isGoogle = prov === 'gemini_tts';
                        card.setAttribute('aria-checked', isSel ? 'true' : 'false');
                        const isBigCard = card.tagName !== 'BUTTON';
                        if (isBigCard) {
                            card.classList.toggle(isGoogle ? 'border-emerald-500' : 'border-indigo-500', isSel);
                            card.classList.toggle(isGoogle ? 'bg-emerald-50/80' : 'bg-indigo-50/80', isSel);
                            card.classList.toggle('ring-1', isSel);
                            card.classList.toggle(isGoogle ? 'ring-emerald-200' : 'ring-indigo-200', isSel);
                            card.classList.toggle('border-slate-200', !isSel);
                            card.classList.toggle('bg-white', !isSel);
                        } else {
                            card.classList.toggle(isGoogle ? 'border-emerald-500' : 'border-indigo-500', isSel);
                            card.classList.toggle(isGoogle ? 'bg-emerald-50' : 'bg-indigo-50', isSel);
                            card.classList.toggle(isGoogle ? 'text-emerald-800' : 'text-indigo-800', isSel);
                            card.classList.toggle('border-slate-200', !isSel);
                            card.classList.toggle('bg-white', !isSel);
                            card.classList.toggle('text-slate-600', !isSel);
                        }
                        const chk = card.querySelector('[data-tts-check]');
                        if (chk) {
                            chk.classList.toggle(isGoogle ? 'border-emerald-600' : 'border-indigo-600', isSel);
                            chk.classList.toggle(isGoogle ? 'bg-emerald-600' : 'bg-indigo-600', isSel);
                            chk.classList.toggle('text-white', isSel);
                            chk.classList.toggle('border-slate-300', !isSel);
                            chk.classList.toggle('bg-white', !isSel);
                            chk.classList.toggle('text-transparent', !isSel);
                        }
                        const lbl = card.querySelector('[data-tts-active-label]');
                        if (lbl) lbl.classList.toggle('hidden', !isSel);
                    });
                };

                group.querySelectorAll('[data-tts-card-stop]').forEach((btn) => {
                    btn.addEventListener('click', (e) => e.stopPropagation());
                });

                group.querySelectorAll('[data-tts-card]').forEach((card) => {
                    const pick = () => {
                        const prov = card.getAttribute('data-tts-card');
                        if (!prov) return;
                        selectEl.value = prov;
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                        selectEl.dispatchEvent(new Event('kantor:select-sync'));
                        syncCards();
                    };
                    card.addEventListener('click', pick);
                    card.addEventListener('keydown', (e) => {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            pick();
                        }
                    });
                });

                selectEl.addEventListener('change', syncCards);
                syncCards();
            });
        })();
    </script>
    @if ($isFloorTwo)
        <script id="kantor-floor2-styles"
            type="application/json">@json(\App\Support\Floor2ContentCatalog::stylesForFrontend())</script>
        <script id="kantor-floor2-topics"
            type="application/json">@json(\App\Support\Floor2ContentCatalog::topicsForFrontend())</script>
    @endif
@endsection