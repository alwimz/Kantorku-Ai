<?php
/**
 * Fast Security, Backend Reliability & Mobile Release Pre-Auditor for Kantor AI (Ikram).
 * Runs in <1s over Laravel/Node/Flutter/Expo workspaces and reports exact risky file:line findings as JSON.
 */

$options = getopt('', ['workspace:']);
$wsArg = $options['workspace'] ?? null;
if ($wsArg === null) {
    foreach ($argv as $i => $arg) {
        if ($arg === '--workspace' && isset($argv[$i + 1])) {
            $wsArg = $argv[$i + 1];
        } elseif (str_starts_with($arg, '--workspace=')) {
            $wsArg = substr($arg, 12);
        }
    }
}
$workspace = realpath($wsArg ?: getcwd()) ?: getcwd();

$findings = [];
$ignored = ['vendor', 'node_modules', '.git', '.dart_tool', 'build', '.next', 'storage', 'dist'];

function findMatchLine(string $content, string $pattern): int
{
    if (preg_match($pattern, $content, $m, PREG_OFFSET_CAPTURE) !== 1) {
        return 1;
    }

    return substr_count(substr($content, 0, (int) $m[0][1]), "\n") + 1;
}

function addFinding(array &$findings, string $severity, string $category, string $rel, int $line, string $issue): void
{
    $findings[] = [
        'severity' => $severity,
        'category' => $category,
        'file' => "{$rel}:{$line}",
        'line' => $line,
        'issue' => $issue,
    ];
}

$iter = new RecursiveIteratorIterator(
    new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($workspace, RecursiveDirectoryIterator::SKIP_DOTS),
        function ($current) use ($ignored) {
            return ! ($current->isDir() && in_array($current->getFilename(), $ignored, true));
        }
    )
);

foreach ($iter as $file) {
    if (! $file->isFile()) {
        continue;
    }
    $fname = $file->getFilename();
    $ext = strtolower($file->getExtension());
    $isBlade = str_ends_with($fname, '.blade.php');
    $isGradle = in_array($fname, ['build.gradle', 'build.gradle.kts'], true);
    $isExpoJson = $fname === 'app.json';
    if (! in_array($ext, ['php', 'dart', 'xml', 'ts', 'tsx', 'js', 'jsx'], true) && ! $isBlade && ! $isGradle && ! $isExpoJson) {
        continue;
    }

    $rel = ltrim(str_replace($workspace, '', $file->getPathname()), DIRECTORY_SEPARATOR);
    $content = @file_get_contents($file->getPathname());
    if ($content === false) {
        continue;
    }

    // Hardcoded live API keys / secrets in any tracked source file (skip tests)
    if (! str_contains($rel, 'test') && ! str_contains($rel, 'Test') && ! str_contains($rel, 'spec')) {
        $secretRe = '/(?:AIzaSy[0-9A-Za-z_\-]{25,}|sk_live_[0-9A-Za-z]{20,}|ghp_[0-9A-Za-z]{30,}|xox[baprs]-[0-9A-Za-z\-]{10,})/';
        if (preg_match($secretRe, $content) === 1) {
            addFinding($findings, 'critical', 'hardcoded_secret', $rel, findMatchLine($content, $secretRe), 'Hardcoded live API key/token detected in source code; move to environment variables.');
        }
    }

    if ($isGradle || $isExpoJson) {
        $exRe = '/(?:applicationId|namespace|"package")\s*[=:]\s*["\']com\.example\.[^"\']+["\']/';
        if (preg_match($exRe, $content) === 1) {
            addFinding($findings, 'high', 'mobile_release_id', $rel, findMatchLine($content, $exRe), 'Default com.example.* applicationId/package detected (rejected by Google Play Store).');
        }
    }

    if (str_ends_with($rel, 'src/main/AndroidManifest.xml')) {
        if (! str_contains($content, 'android.permission.INTERNET')) {
            addFinding($findings, 'critical', 'mobile_network', $rel, 1, 'Missing android.permission.INTERNET in AndroidManifest.xml (release APK blocked from network).');
        }
        if (! str_contains($content, 'usesCleartextTraffic') && ! str_contains($content, 'networkSecurityConfig')) {
            addFinding($findings, 'high', 'mobile_network', $rel, 1, 'Missing android:usesCleartextTraffic or networkSecurityConfig for local HTTP API servers.');
        }
    }

    if ($ext === 'dart') {
        if (str_contains($content, 'Demo') && ! str_contains($content, 'kDebugMode') && str_contains($rel, 'presentation')) {
            addFinding($findings, 'medium', 'mobile_auth', $rel, findMatchLine($content, '/Demo/'), 'Check if Demo login/shortcut button is guarded by kDebugMode.');
        }
    }

    if ($ext === 'php' && ! $isBlade) {
        if (preg_match('/\$guarded\s*=\s*\[\s*\]\s*;/', $content) === 1) {
            addFinding($findings, 'high', 'mass_assignment', $rel, findMatchLine($content, '/\$guarded\s*=\s*\[\s*\]\s*;/'), 'Model uses empty $guarded = []; risk of mass-assignment privilege escalation.');
        }
        $sqlRe = '/(?:whereRaw|selectRaw|orderByRaw|havingRaw|DB::raw|DB::select|DB::statement)\s*\([^)]*\$[a-zA-Z_]/';
        if (preg_match($sqlRe, $content) === 1) {
            addFinding($findings, 'critical', 'sql_injection', $rel, findMatchLine($content, $sqlRe), 'Potential interpolated variable inside raw SQL query (use parameter bindings).');
        }
        if (str_contains($rel, 'Http/Controllers')) {
            $reqAllRe = '/::(?:create|update)\s*\(\s*\$request->all\(\)\s*\)/';
            if (preg_match($reqAllRe, $content) === 1) {
                addFinding($findings, 'high', 'mass_assignment', $rel, findMatchLine($content, $reqAllRe), 'Controller passes $request->all() directly to create()/update(); use $request->validated().');
            }
            if (preg_match('/::all\(\)/', $content) === 1) {
                addFinding($findings, 'medium', 'unbounded_query', $rel, findMatchLine($content, '/::all\(\)/'), 'Unbounded Model::all() in Controller (use pagination or bounded limit).');
            }
        }
        if (preg_match('/catch\s*\([^)]+\)\s*\{\s*\}/', $content) === 1) {
            addFinding($findings, 'medium', 'swallowed_error', $rel, findMatchLine($content, '/catch\s*\([^)]+\)\s*\{\s*\}/'), 'Empty catch block silently swallows exceptions.');
        }
        if (preg_match('/json_array_length|STRFTIME\(/i', $content) === 1) {
            addFinding($findings, 'medium', 'portability', $rel, findMatchLine($content, '/json_array_length|STRFTIME\(/i'), 'SQLite-only function used; breaks on MySQL/PostgreSQL.');
        }
        if (str_ends_with($rel, 'config/cors.php')) {
            if (preg_match("/'allowed_origins'\s*=>\s*\[\s*'\*'\s*\]/", $content) === 1 && preg_match("/'supports_credentials'\s*=>\s*true/", $content) === 1) {
                addFinding($findings, 'critical', 'cors_misconfig', $rel, findMatchLine($content, "/'supports_credentials'\s*=>\s*true/"), 'CORS allows wildcard origin (*) together with supports_credentials=true.');
            }
        }
        if (preg_match('#(^|/)routes/(web|api)\.php$#', $rel) === 1) {
            $authRouteRe = '/Route::post\s*\(\s*[\'"][^\'"]*(?:login|register)[^\'"]*[\'"]/i';
            if (preg_match($authRouteRe, $content) === 1 && ! str_contains($content, 'throttle:')) {
                addFinding($findings, 'medium', 'missing_rate_limit', $rel, findMatchLine($content, $authRouteRe), 'Auth POST route (login/register) lacks throttle: rate limiting middleware.');
            }
        }
    }

    if (in_array($ext, ['js', 'jsx', 'ts', 'tsx'], true)) {
        if (preg_match('/\.catch\(\s*\([^)]*\)\s*=>\s*\{\s*\}\s*\)/', $content) === 1) {
            addFinding($findings, 'medium', 'swallowed_error', $rel, findMatchLine($content, '/\.catch\(\s*\([^)]*\)\s*=>\s*\{\s*\}\s*\)/'), 'Empty JS .catch(() => {}) silently swallows promise/API errors.');
        }
        $xssRe = '/dangerouslySetInnerHTML\s*=|\.innerHTML\s*=\s*(?![\'"]{2})/';
        if (preg_match($xssRe, $content) === 1) {
            addFinding($findings, 'high', 'xss', $rel, findMatchLine($content, $xssRe), 'Dynamic innerHTML or dangerouslySetInnerHTML without sanitization risks XSS.');
        }
        if (preg_match('/BEGIN PRIVATE KEY|FIREBASE_SERVICE_ACCOUNT/i', $content) === 1 && ! str_contains($rel, 'server') && ! str_contains($rel, 'backend')) {
            addFinding($findings, 'critical', 'secret_exposure', $rel, findMatchLine($content, '/BEGIN PRIVATE KEY|FIREBASE_SERVICE_ACCOUNT/i'), 'Private key detected inside frontend/client source file.');
        }
        if (preg_match('/cors\s*\(\s*\{[^}]*origin\s*:\s*[\'"]\*[\'"][^}]*credentials\s*:\s*true/s', $content) === 1) {
            addFinding($findings, 'critical', 'cors_misconfig', $rel, findMatchLine($content, '/cors\s*\(/'), 'CORS wildcard origin (*) combined with credentials: true.');
        }
        if (str_contains($content, 'helmet(') && str_contains($content, 'contentSecurityPolicy') && ! str_contains($content, 'upgradeInsecureRequests')) {
            addFinding($findings, 'high', 'safari_csp_http', $rel, findMatchLine($content, '/helmet\(/'), 'Helmet CSP sets upgrade-insecure-requests by default without disabling it for local HTTP, which breaks Safari on http://localhost.');
        }
        if (str_contains($content, 'express.static') && preg_match('/maxAge\s*:\s*[\'"]\d+d[\'"]/', $content) === 1 && ! str_contains($content, 'no-store')) {
            addFinding($findings, 'medium', 'localhost_static_cache', $rel, findMatchLine($content, '/express\.static/'), 'express.static hardcodes multi-day maxAge on local HTTP without no-store guard.');
        }
    }

    if ($isBlade) {
        $bladeXssRe = '/\{!!\s*\$(?!errors|slot)[a-zA-Z0-9_>-]+\s*!!\}/';
        if (preg_match($bladeXssRe, $content) === 1) {
            addFinding($findings, 'high', 'xss', $rel, findMatchLine($content, $bladeXssRe), 'Unescaped Blade output {!! $var !!} detected.');
        }
    }
}

foreach (['.env', 'backend-api/.env', 'backend/.env', 'web/.env'] as $envRel) {
    $envPath = $workspace.DIRECTORY_SEPARATOR.$envRel;
    if (is_file($envPath)) {
        $envRaw = (string) @file_get_contents($envPath);
        if (preg_match('/^DB_CONNECTION=sqlite/m', $envRaw) === 1 && preg_match('/^CACHE_STORE=database/m', $envRaw) === 1) {
            addFinding($findings, 'critical', 'sqlite_cache_lock', $envRel, findMatchLine($envRaw, '/^CACHE_STORE=database/m'), 'CACHE_STORE=database with SQLite risks HTTP 500 "database is locked" under concurrent API calls (switch to CACHE_STORE=file + WAL).');
        }
    }
}

foreach (['storage/logs/laravel.log', 'backend-api/storage/logs/laravel.log', 'backend/storage/logs/laravel.log', 'web/storage/logs/laravel.log'] as $logRel) {
    $logPath = $workspace.DIRECTORY_SEPARATOR.$logRel;
    if (is_file($logPath) && filesize($logPath) > 0) {
        $tail = (string) @file_get_contents($logPath, false, null, max(0, (int) filesize($logPath) - 32768));
        if (preg_match('/\.(ERROR|CRITICAL):[^\n]*(SQLSTATE|500|Exception|database is locked)/i', $tail, $m) === 1) {
            addFinding($findings, 'high', 'runtime_log_error', $logRel, 1, 'Runtime server error in laravel.log: '.substr($m[0], 0, 140));
        }
    }
}

echo json_encode([
    'ok' => true,
    'workspace' => $workspace,
    'candidate_findings_count' => count($findings),
    'findings' => $findings,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
