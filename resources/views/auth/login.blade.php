@php
    $loginBrand = $brandSettings ?? app(\App\Services\BrandSettingsService::class)->get();
    $loginBrandName = $loginBrand['brand_name'] ?? config('kantor.brand_name', 'Kantorku Ai');
    $loginBrandSubtitle = trim((string) ($loginBrand['brand_subtitle'] ?? '')) ?: ('Command Center • ' . ($loginBrand['owner_name'] ?? 'Admin'));
@endphp
@extends('layouts.app')

@section('title', 'Masuk — ' . $loginBrandName)

@section('content')
<main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-blue-800 via-blue-700 to-sky-600 px-4 py-10 dark:from-[#070d1d] dark:via-[#0b1936] dark:to-[#0f2552]">
    <div class="absolute top-4 right-4 z-10">
        <button type="button" data-theme-toggle aria-label="Ganti Tema Gelap atau Terang"
            class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-white/25 bg-white/15 px-3 text-xs font-bold text-white backdrop-blur transition hover:bg-white/25">
            <svg data-theme-sun class="hidden h-4 w-4 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
            </svg>
            <svg data-theme-moon class="h-4 w-4 text-sky-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
            </svg>
            <span data-theme-label>Dark</span>
        </button>
    </div>

    <div class="roblox-card relative w-full max-w-md border-blue-200 bg-white p-6 sm:p-8">
        <div class="mb-7 flex items-center gap-3.5">
            <img src="/images/kantorku-ai-logo.svg" alt="Logo {{ $loginBrandName }}" class="h-11 w-11 shrink-0 rounded-xl border border-blue-200 dark:border-slate-700">
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <h1 class="truncate text-xl font-extrabold tracking-tight text-blue-950">{{ $loginBrandName }}</h1>
                    <span class="shrink-0 rounded-md bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">
                        PRO
                    </span>
                </div>
                <p class="truncate text-xs font-medium text-slate-500">{{ $loginBrandSubtitle }}</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">
                    Email Admin
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="admin@kantor-ai.local"
                    class="min-h-[46px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/15"
                >
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">
                    Kata Sandi
                </label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••••••"
                    class="min-h-[46px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 transition focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-4 focus:ring-blue-500/15"
                >
            </div>

            <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500/30"
                >
                <span>Ingat sesi saya di perangkat ini</span>
            </label>

            <button
                type="submit"
                class="min-h-[46px] w-full cursor-pointer rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/25"
            >
                Masuk ke Ruang Kantor
            </button>
        </form>

        <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-4 text-[11px] font-medium text-slate-500">
            <span class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                Proteksi Rate-Limit Aktif
            </span>
            <span class="rounded-md bg-blue-50 px-2 py-0.5 font-semibold text-blue-700">Sesi Terenkripsi</span>
        </div>
    </div>
</main>
@endsection
