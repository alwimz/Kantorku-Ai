@php
    $resolvedBrand = $brandSettings ?? app(\App\Services\BrandSettingsService::class)->get(auth()->user());
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/images/kantorku-ai-logo.svg">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    <title>@yield('title', $resolvedBrand['brand_name'] ?? config('app.name', 'Kantorku Ai'))</title>
    <script>
        window.__KANTOR_OWNER_NAME__ = @js($resolvedBrand['owner_name'] ?? 'Bos Alwi');
        (function () {
            try {
                var saved = localStorage.getItem('kantor_theme');
                var isDark = saved === 'dark';
                document.documentElement.classList.toggle('dark', isDark);
                document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-clip bg-[#f6f9fe] text-slate-900 antialiased transition-colors duration-150 selection:bg-blue-200 selection:text-blue-950 dark:bg-[#070b14] dark:text-slate-100 dark:selection:bg-sky-500/30 dark:selection:text-white">
    @yield('content')
</body>
</html>