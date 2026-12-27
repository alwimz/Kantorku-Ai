<?php

namespace App\Services;

use App\Enums\ProjectTargetType;
use App\Models\Project;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ProjectPreviewService
{
    /**
     * @return array<string, mixed>
     */
    public function status(Project $project, string $host = '127.0.0.1'): array
    {
        $stateFile = $this->stateFilePath($project);
        $workspacePath = (string) $project->workspace_path;
        $isMobileOnly = $project->target_type === ProjectTargetType::MobileOnly;
        $stackInfo = $this->detectWebStack($workspacePath, ! $isMobileOnly);

        if (! File::exists($stateFile)) {
            return [
                'supported' => $stackInfo['supported'],
                'stack_label' => $stackInfo['label'],
                'running' => false,
                'port' => null,
                'api_port' => null,
                'url' => null,
                'api_url' => null,
                'log_tail' => '',
            ];
        }

        $state = json_decode((string) File::get($stateFile), true);
        if (! is_array($state)) {
            File::delete($stateFile);

            return [
                'supported' => $stackInfo['supported'],
                'stack_label' => $stackInfo['label'],
                'running' => false,
                'port' => null,
                'api_port' => null,
                'url' => null,
                'api_url' => null,
                'log_tail' => '',
            ];
        }

        $pid = (int) ($state['pid'] ?? 0);
        $port = (int) ($state['port'] ?? 0);
        $logPath = (string) ($state['log_path'] ?? '');

        if ($pid <= 0 || $port <= 0 || ! $this->isProcessAlive($pid)) {
            File::delete($stateFile);

            return [
                'supported' => $stackInfo['supported'],
                'stack_label' => $stackInfo['label'],
                'running' => false,
                'port' => null,
                'api_port' => null,
                'url' => null,
                'api_url' => null,
                'log_tail' => $this->readLogTail($logPath),
            ];
        }

        $safeHost = $host !== '' ? $host : '127.0.0.1';
        $apiPort = isset($state['api_port']) && (int) $state['api_port'] > 0 ? (int) $state['api_port'] : null;
        $apiUrl = $apiPort !== null ? "http://{$safeHost}:{$apiPort}" : null;
        $previewUrl = "http://{$safeHost}:{$port}";

        if ($apiPort !== null && str_starts_with($stackInfo['type'], 'flutter')) {
            $flutterApiParam = is_string($state['flutter_api_url'] ?? null) && $state['flutter_api_url'] !== ''
                ? $state['flutter_api_url']
                : "http://{$safeHost}:{$apiPort}";
            $previewUrl .= '/?api_base_url='.rawurlencode($flutterApiParam);
        }

        return [
            'supported' => $stackInfo['supported'],
            'stack_label' => (string) ($state['stack_label'] ?? $stackInfo['label']),
            'running' => true,
            'port' => $port,
            'api_port' => $apiPort,
            'url' => $previewUrl,
            'api_url' => $apiUrl,
            'log_tail' => $this->readLogTail($logPath),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function start(Project $project, string $host = '127.0.0.1'): array
    {
        $existing = $this->status($project, $host);
        $isMobileOnly = $project->target_type === ProjectTargetType::MobileOnly;
        if ($existing['running']) {
            $existingLabel = strtolower((string) ($existing['stack_label'] ?? ''));
            $isStaleServerOnlyOnMobile = $isMobileOnly
                && ! str_contains($existingLabel, 'flutter')
                && ! str_contains($existingLabel, 'expo');

            if (! $isStaleServerOnlyOnMobile) {
                $this->refreshFlutterWebIfStale($project, isset($existing['api_port']) ? (int) $existing['api_port'] : null, $host);

                return $existing;
            }

            $this->stop($project, $host);
        }

        $workspacePath = (string) $project->workspace_path;
        $realRoot = $workspacePath !== '' ? realpath($workspacePath) : false;
        if ($realRoot === false || ! is_dir($realRoot)) {
            throw new RuntimeException('Folder workspace proyek tidak ditemukan.');
        }

        $stackInfo = $this->detectWebStack($realRoot, ! $isMobileOnly);
        if (! $stackInfo['supported']) {
            throw new RuntimeException($isMobileOnly
                ? 'Simulator Mobile Web belum tersedia (tunggu tahap Mobile App / Flutter selesai dibangun).'
                : 'Aplikasi web belum siap dijalankan (tidak ditemukan entry point web di workspace).');
        }

        $workDir = $stackInfo['doc_root'] ?? $realRoot;
        $previewsDir = storage_path('kantor-ai/previews');
        File::ensureDirectoryExists($previewsDir);
        $logPath = "{$previewsDir}/project-{$project->id}.log";
        $pidFile = "{$previewsDir}/project-{$project->id}.pid";

        $apiPid = null;
        $apiPort = null;
        $apiRoot = $stackInfo['api_root'] ?? null;
        if (is_string($apiRoot) && $apiRoot !== '' && is_dir($apiRoot)) {
            $apiPort = $this->findAvailablePort(8200 + ((($project->id * 17) + 1) % 1500));
            $apiType = (string) ($stackInfo['api_type'] ?? (is_file("{$apiRoot}/artisan") ? 'laravel' : 'node_express_start'));
            $apiEnvOverrides = $this->prepareEnvironment($apiRoot, $apiType);
            $lanIp = $host !== '' && ! in_array($host, ['localhost', '127.0.0.1'], true) ? $host : $this->detectLanIp();
            if ($apiType === 'laravel') {
                $envFile = "{$apiRoot}/.env";
                if (is_file($envFile)) {
                    $envRaw = (string) File::get($envFile);
                    $updatedEnv = (string) preg_replace('/^APP_URL=.*$/m', "APP_URL=http://{$lanIp}:{$apiPort}", $envRaw);
                    if ($updatedEnv !== $envRaw) {
                        File::put($envFile, $updatedEnv);
                    }
                }
            }
            $apiCmd = $this->buildLaunchCommand(
                $apiRoot,
                [
                    'supported' => true,
                    'type' => $apiType,
                    'label' => 'Companion API',
                    'entry' => $stackInfo['api_entry'] ?? null,
                ],
                $apiPort,
                $apiEnvOverrides
            );
            $apiPid = $this->spawnDetachedServer($apiCmd, $apiRoot, "{$previewsDir}/project-{$project->id}-api.log", "{$previewsDir}/project-{$project->id}-api.pid");
        }

        $basePort = 8200 + (($project->id * 17) % 1500);
        if ($apiPort !== null && $basePort === $apiPort) {
            $basePort++;
        }
        $port = $this->findAvailablePort($basePort);

        $flutterApiUrl = null;
        $safeHostForStart = $host !== '' ? $host : '127.0.0.1';
        if (in_array($stackInfo['type'], ['flutter_web', 'flutter_web_pending'], true)) {
            $this->refreshFlutterWebIfStale($project, $apiPort, $host);
            $flutterRoot = (string) ($stackInfo['flutter_root'] ?? $realRoot);
            $builtWebDir = rtrim($flutterRoot, '/').'/build/web';
            if (! is_file("{$builtWebDir}/index.html")) {
                $this->killPid($apiPid, $apiPort);
                throw new RuntimeException('Build Simulator Flutter Web belum selesai atau gagal (tunggu tahap Mobile selesai dulu).');
            }
            $workDir = $builtWebDir;
            $stackInfo['type'] = 'flutter_web';
            $stackInfo['label'] = $apiPort !== null ? 'Flutter Web App + REST API' : 'Flutter Web App (Simulator Browser)';
            if ($apiPort !== null) {
                $flutterApiUrl = is_file("{$apiRoot}/artisan")
                    ? app(ProjectBuildService::class)->syncApiEnvAndBuildUrl(
                        $workspacePath,
                        $stackInfo['api_root'] ?? null,
                        $safeHostForStart,
                        $apiPort
                    )
                    : "http://{$safeHostForStart}:{$apiPort}";
                @File::put("{$builtWebDir}/kantor-config.json", json_encode([
                    'api_base_url' => $flutterApiUrl,
                    'updated_at' => now()->toIso8601String(),
                ], JSON_UNESCAPED_SLASHES));
            }
        } elseif ($apiPort !== null && $stackInfo['type'] === 'static' && is_dir($workDir)) {
            @File::put(rtrim($workDir, '/').'/kantor-config.json', json_encode([
                'api_base_url' => "http://{$safeHostForStart}:{$apiPort}",
                'updated_at' => now()->toIso8601String(),
            ], JSON_UNESCAPED_SLASHES));
        }

        $envTargetDir = $stackInfo['type'] === 'laravel' ? $workDir : $realRoot;
        $envOverrides = $this->prepareEnvironment($envTargetDir, $stackInfo['type']);
        if ($apiPort !== null && in_array($stackInfo['type'], ['node_start', 'node_express_start', 'node_dev'], true)) {
            $companionUrl = "http://{$safeHostForStart}:{$apiPort}";
            $envOverrides['VITE_API_URL'] = $companionUrl;
            $envOverrides['NEXT_PUBLIC_API_URL'] = $companionUrl;
            $envOverrides['API_BASE_URL'] = $companionUrl;
        }
        $commandString = $this->buildLaunchCommand($workDir, $stackInfo, $port, $envOverrides);
        $pid = $this->spawnDetachedServer($commandString, $workDir, $logPath, $pidFile);

        File::put($this->stateFilePath($project), (string) json_encode([
            'pid' => $pid,
            'port' => $port,
            'api_pid' => $apiPid,
            'api_port' => $apiPort,
            'flutter_api_url' => $flutterApiUrl,
            'stack_label' => $stackInfo['label'],
            'log_path' => $logPath,
            'started_at' => now('Asia/Jakarta')->toIso8601String(),
        ], JSON_PRETTY_PRINT));

        return $this->status($project, $host);
    }

    /**
     * @return array<string, mixed>
     */
    public function stop(Project $project, string $host = '127.0.0.1'): array
    {
        $stateFile = $this->stateFilePath($project);
        if (File::exists($stateFile)) {
            $state = json_decode((string) File::get($stateFile), true);
            $this->killPid((int) ($state['pid'] ?? 0), (int) ($state['port'] ?? 0));
            $this->killPid((int) ($state['api_pid'] ?? 0), (int) ($state['api_port'] ?? 0));
            File::delete($stateFile);
        }

        return $this->status($project, $host);
    }

    private function killPid(?int $pid, ?int $port = null): void
    {
        if ($pid !== null && $pid > 0) {
            if (function_exists('shell_exec')) {
                @shell_exec('pkill -TERM -P '.(int) $pid.' >/dev/null 2>&1');
            }
            if (function_exists('posix_kill')) {
                @posix_kill($pid, 15);
                usleep(120000);
                if (@posix_kill($pid, 0)) {
                    @posix_kill($pid, 9);
                }
            }
        }

        if ($port !== null && $port > 0 && function_exists('shell_exec')) {
            $bound = trim((string) @shell_exec('lsof -ti tcp:'.(int) $port.' 2>/dev/null'));
            foreach (preg_split('/\s+/', $bound) ?: [] as $bPidStr) {
                $bPid = (int) $bPidStr;
                if ($bPid > 0 && function_exists('posix_kill')) {
                    @posix_kill($bPid, 15);
                }
            }
        }
    }

    /**
     * @param  array{path: string, type: string}|null  $mobileRoot
     * @return array{path: string, type: string, label: string, entry: string|null}|null
     */
    private function detectCompanionApi(string $workspacePath, ?array $mobileRoot): ?array
    {
        $mobileReal = ($mobileRoot !== null && isset($mobileRoot['path'])) ? (realpath($mobileRoot['path']) ?: $mobileRoot['path']) : null;

        foreach (['backend-api', 'backend', 'api', 'server', 'web'] as $apiDir) {
            $candidate = "{$workspacePath}/{$apiDir}";
            if (! is_dir($candidate)) {
                continue;
            }
            $candReal = realpath($candidate) ?: $candidate;
            if ($mobileReal !== null && $candReal === $mobileReal) {
                continue;
            }

            if (is_file("{$candidate}/artisan")) {
                return ['path' => $candidate, 'type' => 'laravel', 'label' => 'Laravel API Server', 'entry' => null];
            }

            $pkgPath = "{$candidate}/package.json";
            $scripts = [];
            if (is_file($pkgPath)) {
                $pkg = json_decode((string) @file_get_contents($pkgPath), true);
                $scripts = is_array($pkg['scripts'] ?? null) ? $pkg['scripts'] : [];
                if (is_dir("{$candidate}/.next") && isset($scripts['start'])) {
                    return ['path' => $candidate, 'type' => 'node_start', 'label' => 'Next.js API Server', 'entry' => null];
                }
                if (isset($scripts['start'])) {
                    return ['path' => $candidate, 'type' => 'node_express_start', 'label' => 'Node.js / Express API', 'entry' => null];
                }
            }

            foreach (['dist-server/index.js', 'dist/server/index.js', 'dist/index.js', 'server.js', 'src/server.js', 'index.js', 'src/index.js'] as $entry) {
                if (is_file("{$candidate}/{$entry}")) {
                    return ['path' => $candidate, 'type' => 'node_direct', 'label' => 'Node.js API Server', 'entry' => $entry];
                }
            }

            if (isset($scripts['dev'])) {
                return ['path' => $candidate, 'type' => 'node_dev', 'label' => 'Node.js Dev API', 'entry' => null];
            }
        }

        if ($mobileRoot !== null && $mobileRoot['path'] !== $workspacePath && is_file("{$workspacePath}/artisan")) {
            return ['path' => $workspacePath, 'type' => 'laravel', 'label' => 'Laravel API Server', 'entry' => null];
        }

        return null;
    }

    /**
     * @return array{supported: bool, type: string, label: string, doc_root?: string, api_root?: string|null, api_type?: string|null, api_entry?: string|null, entry?: string|null}
     */
    public function detectWebStack(string $workspacePath, bool $allowServerOnlyFallback = true): array
    {
        if ($workspacePath === '' || ! is_dir($workspacePath)) {
            return ['supported' => false, 'type' => 'none', 'label' => 'Belum ada workspace'];
        }

        $mobileRoot = app(ProjectBuildService::class)->detectMobileRoot($workspacePath);
        $companionApi = $this->detectCompanionApi($workspacePath, $mobileRoot);
        $apiRoot = $companionApi['path'] ?? null;
        $apiType = $companionApi['type'] ?? null;
        $apiEntry = $companionApi['entry'] ?? null;

        if ($mobileRoot !== null && $mobileRoot['type'] === 'flutter') {
            $flutterPath = $mobileRoot['path'];
            if (is_file("{$flutterPath}/build/web/index.html")) {
                return [
                    'supported' => true,
                    'type' => 'flutter_web',
                    'label' => $apiRoot !== null ? 'Flutter Web App + REST API' : 'Flutter Web App (Simulator Browser)',
                    'doc_root' => "{$flutterPath}/build/web",
                    'flutter_root' => $flutterPath,
                    'api_root' => $apiRoot,
                    'api_type' => $apiType,
                    'api_entry' => $apiEntry,
                ];
            }

            if (! $allowServerOnlyFallback) {
                return [
                    'supported' => true,
                    'type' => 'flutter_web_pending',
                    'label' => 'Simulator Flutter Web (Siap Build & Jalankan)',
                    'doc_root' => $flutterPath,
                    'flutter_root' => $flutterPath,
                    'api_root' => $apiRoot,
                    'api_type' => $apiType,
                    'api_entry' => $apiEntry,
                ];
            }
        }

        if ($mobileRoot !== null) {
            foreach (['dist', 'web-build'] as $expoWebDir) {
                if (is_file("{$mobileRoot['path']}/{$expoWebDir}/index.html")) {
                    return [
                        'supported' => true,
                        'type' => 'static',
                        'label' => 'Expo Mobile Web Simulator',
                        'doc_root' => "{$mobileRoot['path']}/{$expoWebDir}",
                        'api_root' => $apiRoot,
                        'api_type' => $apiType,
                        'api_entry' => $apiEntry,
                    ];
                }
            }
        }

        if (! $allowServerOnlyFallback) {
            return ['supported' => false, 'type' => 'none', 'label' => 'Menunggu Simulator Mobile Web selesai dibangun'];
        }

        if (is_file("{$workspacePath}/artisan")) {
            return ['supported' => true, 'type' => 'laravel', 'label' => 'Laravel Web App'];
        }

        if (is_file("{$workspacePath}/web/artisan")) {
            return ['supported' => true, 'type' => 'laravel', 'label' => 'Laravel Web App', 'doc_root' => "{$workspacePath}/web"];
        }

        if (is_file("{$workspacePath}/package.json")) {
            $pkg = json_decode((string) @file_get_contents("{$workspacePath}/package.json"), true);
            $scripts = is_array($pkg['scripts'] ?? null) ? $pkg['scripts'] : [];
            $hasBuiltNodeServer = is_file("{$workspacePath}/dist-server/index.js")
                || is_file("{$workspacePath}/dist/server/index.js")
                || is_file("{$workspacePath}/dist/index.js");
            $subApiMeta = ($apiRoot !== null && (realpath($apiRoot) ?: $apiRoot) !== (realpath($workspacePath) ?: $workspacePath))
                ? ['api_root' => $apiRoot, 'api_type' => $apiType, 'api_entry' => $apiEntry]
                : [];

            if (is_dir("{$workspacePath}/.next") && isset($scripts['start'])) {
                return ['supported' => true, 'type' => 'node_start', 'label' => 'Next.js / Node Production', ...$subApiMeta];
            }
            if ($hasBuiltNodeServer && isset($scripts['start'])) {
                return ['supported' => true, 'type' => 'node_express_start', 'label' => 'Node.js Fullstack (Server + UI)'];
            }
            if (is_dir("{$workspacePath}/dist")) {
                return [
                    'supported' => true,
                    'type' => 'static',
                    'label' => $subApiMeta !== [] ? 'Built Static Web (dist) + REST API' : 'Built Static Web (dist)',
                    'doc_root' => "{$workspacePath}/dist",
                    ...$subApiMeta,
                ];
            }
            if (isset($scripts['dev'])) {
                return ['supported' => true, 'type' => 'node_dev', 'label' => 'Node.js / Vite Dev Server', ...$subApiMeta];
            }
        }

        foreach (['frontend/dist', 'client/dist'] as $subFrontendDist) {
            if (is_file("{$workspacePath}/{$subFrontendDist}/index.html")) {
                return [
                    'supported' => true,
                    'type' => 'static',
                    'label' => $apiRoot !== null ? 'SPA Frontend + Companion API' : 'SPA Frontend (dist)',
                    'doc_root' => "{$workspacePath}/{$subFrontendDist}",
                    'api_root' => $apiRoot,
                    'api_type' => $apiType,
                    'api_entry' => $apiEntry,
                ];
            }
        }

        if ($companionApi !== null) {
            return [
                'supported' => true,
                'type' => $companionApi['type'],
                'label' => $companionApi['label'],
                'doc_root' => $companionApi['path'],
                'entry' => $companionApi['entry'],
            ];
        }

        if (is_file("{$workspacePath}/public/index.php") || is_file("{$workspacePath}/public/index.html")) {
            return ['supported' => true, 'type' => 'php_static', 'label' => 'PHP / Static Web (public/)', 'doc_root' => "{$workspacePath}/public"];
        }

        if (is_file("{$workspacePath}/index.php") || is_file("{$workspacePath}/index.html")) {
            return ['supported' => true, 'type' => 'php_static', 'label' => 'PHP / HTML Web', 'doc_root' => $workspacePath];
        }

        return ['supported' => false, 'type' => 'none', 'label' => 'Web entry point belum dibuat'];
    }

    /**
     * @param  array{supported: bool, type: string, label: string, doc_root?: string, entry?: string|null}  $stackInfo
     * @param  array<string, string>  $envOverrides
     */
    private function buildLaunchCommand(string $workDir, array $stackInfo, int $port, array $envOverrides = []): string
    {
        $phpBin = PHP_BINARY ?: '/opt/homebrew/bin/php';
        $envPrefix = $this->formatEnvPrefix($envOverrides);
        $spaRouter = $this->ensureSpaRouterScript();

        return match ($stackInfo['type']) {
            'laravel' => sprintf(
                '%s artisan serve --no-reload --host=0.0.0.0 --port=%d',
                escapeshellarg($phpBin),
                $port
            ),
            'node_start' => sprintf('%snpm run start -- -p %d -H 0.0.0.0', $envPrefix, $port),
            'node_express_start' => sprintf('env PORT=%d HOST=0.0.0.0 %snpm run start', $port, $this->formatEnvAssignments($envOverrides)),
            'node_direct' => sprintf(
                'env PORT=%d HOST=0.0.0.0 %snode %s',
                $port,
                $this->formatEnvAssignments($envOverrides),
                escapeshellarg((string) ($stackInfo['entry'] ?? 'index.js'))
            ),
            'node_dev' => sprintf('%snpm run dev -- --port %d --host 0.0.0.0', $envPrefix, $port),
            default => sprintf(
                '%s -S 0.0.0.0:%d -t %s %s',
                escapeshellarg($phpBin),
                $port,
                escapeshellarg($workDir),
                escapeshellarg($spaRouter)
            ),
        };
    }

    private function ensureSpaRouterScript(): string
    {
        $previewsDir = storage_path('kantor-ai/previews');
        File::ensureDirectoryExists($previewsDir);
        $routerPath = "{$previewsDir}/.kantor-spa-router.php";

        $routerSource = <<<'PHP'
<?php
$docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? getcwd())) ?: (string) ($_SERVER['DOCUMENT_ROOT'] ?? getcwd());
$uri = rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
$cleanRel = ltrim($uri, '/');
$candidate = $docRoot . ($cleanRel !== '' ? '/' . $cleanRel : '');
$realCandidate = realpath($candidate);

if ($cleanRel !== '' && $realCandidate !== false && str_starts_with($realCandidate, $docRoot) && is_file($realCandidate)) {
    return false;
}

if ($cleanRel !== '' && is_dir($candidate) && (is_file($candidate . '/index.html') || is_file($candidate . '/index.php'))) {
    return false;
}

$ext = strtolower(pathinfo($cleanRel, PATHINFO_EXTENSION));
if ($ext !== '' && ! in_array($ext, ['html', 'htm', 'php'], true)) {
    return false;
}

if (is_file($docRoot . '/index.html')) {
    header('Content-Type: text/html; charset=UTF-8');
    header('Cache-Control: no-store');
    readfile($docRoot . '/index.html');

    return true;
}

if (is_file($docRoot . '/index.php')) {
    require $docRoot . '/index.php';

    return true;
}

return false;
PHP;

        if (! is_file($routerPath) || @file_get_contents($routerPath) !== $routerSource) {
            @File::put($routerPath, $routerSource);
        }

        return $routerPath;
    }

    /**
     * @param  array<string, string>  $envOverrides
     */
    private function formatEnvAssignments(array $envOverrides): string
    {
        $parts = [];
        foreach ($envOverrides as $key => $value) {
            if (! preg_match('/^[A-Z0-9_]+$/', $key)) {
                continue;
            }
            $parts[] = $key.'='.escapeshellarg($value);
        }

        return $parts === [] ? '' : implode(' ', $parts).' ';
    }

    /**
     * @param  array<string, string>  $envOverrides
     */
    private function formatEnvPrefix(array $envOverrides): string
    {
        $assignments = $this->formatEnvAssignments($envOverrides);

        return $assignments === '' ? '' : 'env '.$assignments;
    }

    /**
     * @return array<string, string>
     */
    private function prepareEnvironment(string $realRoot, string $type): array
    {
        if (! is_file("{$realRoot}/.env") && is_file("{$realRoot}/.env.example")) {
            @copy("{$realRoot}/.env.example", "{$realRoot}/.env");
        }

        if ($type === 'laravel') {
            if (! is_file("{$realRoot}/database/database.sqlite") && is_dir("{$realRoot}/database")) {
                @touch("{$realRoot}/database/database.sqlite");
            }

            return [];
        }

        if (in_array($type, ['node_start', 'node_express_start', 'node_direct', 'node_dev'], true)) {
            return $this->ensureNodePreviewSecrets($realRoot);
        }

        return [];
    }

    /**
     * @return array<string, string>
     */
    private function ensureNodePreviewSecrets(string $realRoot): array
    {
        $envPath = "{$realRoot}/.env";
        $raw = is_file($envPath) ? (string) @file_get_contents($envPath) : '';
        $updated = $raw;
        $secrets = [];

        foreach (['SESSION_SECRET' => true, 'JWT_SECRET' => false, 'COOKIE_SECRET' => false, 'AUTH_SECRET' => false] as $key => $createIfMissing) {
            $pattern = '/^'.preg_quote($key, '/').'=(.*)$/m';
            if (preg_match($pattern, $updated, $match) === 1) {
                $val = trim(trim((string) $match[1]), "\"'");
                if (strlen($val) < 24) {
                    $val = bin2hex(random_bytes(24));
                    $updated = (string) preg_replace($pattern, "{$key}={$val}", $updated, 1);
                }
                $secrets[$key] = $val;
            } elseif ($createIfMissing) {
                $val = bin2hex(random_bytes(24));
                $prefix = ($updated !== '' && ! str_ends_with($updated, "\n")) ? "\n" : '';
                $updated .= "{$prefix}{$key}={$val}\n";
                $secrets[$key] = $val;
            }
        }

        if ($updated !== $raw || ! is_file($envPath)) {
            @file_put_contents($envPath, $updated);
        }

        return $secrets;
    }

    private function spawnDetachedServer(string $commandString, string $workDir, string $logPath, string $pidFile): int
    {
        @unlink($pidFile);
        @file_put_contents($logPath, '');

        $shellCmd = sprintf(
            'cd %s && nohup %s > %s 2>&1 < /dev/null & echo $! > %s',
            escapeshellarg($workDir),
            $commandString,
            escapeshellarg($logPath),
            escapeshellarg($pidFile)
        );

        $proc = @proc_open(
            ['sh', '-c', $shellCmd],
            [
                0 => ['file', '/dev/null', 'r'],
                1 => ['file', '/dev/null', 'w'],
                2 => ['file', '/dev/null', 'w'],
            ],
            $pipes,
            $workDir
        );

        if (is_resource($proc)) {
            proc_close($proc);
        }

        $pid = 0;
        for ($i = 0; $i < 12; $i++) {
            if (is_file($pidFile)) {
                $pid = (int) preg_replace('/\D+/', '', (string) @file_get_contents($pidFile));
                if ($pid > 0) {
                    break;
                }
            }
            usleep(100000);
        }

        if ($pid <= 0) {
            throw new RuntimeException('Gagal memulai proses server preview proyek.');
        }

        for ($i = 0; $i < 8; $i++) {
            $logContent = (string) @file_get_contents($logPath);
            if (str_contains($logContent, 'Server running') || str_contains($logContent, 'Development Server') || str_contains($logContent, 'Local:') || str_contains($logContent, 'ready in')) {
                break;
            }
            if (! $this->isProcessAlive($pid)) {
                break;
            }
            usleep(150000);
        }

        if (! $this->isProcessAlive($pid)) {
            $tail = $this->readLogTail($logPath);
            throw new RuntimeException($tail !== '' ? "Server gagal berjalan: {$tail}" : 'Server preview langsung berhenti saat dinyalakan.');
        }

        return $pid;
    }

    public function detectLanIp(): string
    {
        if (function_exists('net_get_interfaces')) {
            $interfaces = @net_get_interfaces() ?: [];
            foreach (['en0', 'en1', 'wlan0', 'eth0'] as $preferred) {
                if (! isset($interfaces[$preferred]['unicast'])) {
                    continue;
                }
                foreach ($interfaces[$preferred]['unicast'] as $entry) {
                    $addr = (string) ($entry['address'] ?? '');
                    if (($entry['family'] ?? 0) === AF_INET && ! str_starts_with($addr, '127.')) {
                        return $addr;
                    }
                }
            }
            foreach ($interfaces as $ifaceData) {
                foreach ($ifaceData['unicast'] ?? [] as $entry) {
                    $addr = (string) ($entry['address'] ?? '');
                    if (($entry['family'] ?? 0) === AF_INET && preg_match('/^(192\.168\.|10\.|172\.(1[6-9]|2\d|3[01])\.)/', $addr) === 1) {
                        return $addr;
                    }
                }
            }
        }

        $resolved = @gethostbyname((string) gethostname());

        return is_string($resolved) && $resolved !== '' && ! str_starts_with($resolved, '127.') ? $resolved : '127.0.0.1';
    }

    private function refreshFlutterWebIfStale(Project $project, ?int $apiPort = null, string $host = '127.0.0.1'): void
    {
        $builds = app(ProjectBuildService::class);
        $workspacePath = (string) $project->workspace_path;
        $stackInfo = $this->detectWebStack($workspacePath, $project->target_type !== ProjectTargetType::MobileOnly);
        $targetHost = $host !== '' ? $host : $this->detectLanIp();
        $apiRoot = $stackInfo['api_root'] ?? null;
        $apiBaseUrl = null;
        if ($apiPort !== null && $apiPort > 0) {
            $apiBaseUrl = (is_string($apiRoot) && is_file("{$apiRoot}/artisan"))
                ? $builds->syncApiEnvAndBuildUrl($workspacePath, $apiRoot, $targetHost, $apiPort)
                : "http://{$targetHost}:{$apiPort}";
        }

        $mobileRoot = $builds->detectMobileRoot($workspacePath);
        if ($mobileRoot !== null && $mobileRoot['type'] === 'flutter') {
            $builtWebDir = rtrim($mobileRoot['path'], '/').'/build/web';
            $hasBuiltBundle = is_file("{$builtWebDir}/index.html")
                && (is_file("{$builtWebDir}/main.dart.js") || is_file("{$builtWebDir}/main.dart.mjs") || is_file("{$builtWebDir}/flutter_bootstrap.js"));

            // Never freeze HTTP preview requests with a 600s `flutter build web` when the bundle already exists!
            if ($hasBuiltBundle) {
                if ($apiBaseUrl !== null) {
                    @File::put("{$builtWebDir}/kantor-config.json", json_encode([
                        'api_base_url' => $apiBaseUrl,
                        'updated_at' => now()->toIso8601String(),
                    ], JSON_UNESCAPED_SLASHES));
                }

                return;
            }
        }

        $builds->rebuildFlutterWebIfStale($project, $apiBaseUrl);
    }

    private function findAvailablePort(int $startPort): int
    {
        for ($port = $startPort; $port < $startPort + 50; $port++) {
            $socket = @stream_socket_server("tcp://0.0.0.0:{$port}", $errno, $errstr);
            if (is_resource($socket)) {
                fclose($socket);

                return $port;
            }
        }

        return $startPort;
    }

    private function isProcessAlive(int $pid): bool
    {
        return $pid > 0 && function_exists('posix_kill') && @posix_kill($pid, 0);
    }

    private function readLogTail(string $logPath): string
    {
        if ($logPath === '' || ! is_file($logPath)) {
            return '';
        }

        $lines = @file($logPath, FILE_IGNORE_NEW_LINES) ?: [];

        return implode("\n", array_slice($lines, -12));
    }

    private function stateFilePath(Project $project): string
    {
        return storage_path("kantor-ai/previews/project-{$project->id}.json");
    }
}
