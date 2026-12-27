<?php

namespace App\Services;

use App\Jobs\BuildProjectApkJob;
use App\Models\Project;
use App\Models\TaskLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Process\Process;

class ProjectBuildService
{
    /**
     * @return array<string, mixed>
     */
    public function status(Project $project): array
    {
        $workspacePath = (string) $project->workspace_path;
        $mobileRoot = $this->detectMobileRoot($workspacePath);
        $flutterBinary = $this->detectFlutterBinary();
        $apks = $this->findApkFiles($project);
        $state = $this->readBuildState($project);

        $isBuilding = (bool) ($state['is_building'] ?? false);
        $lastStatus = $state['status'] ?? null;
        $lastMessage = $state['message'] ?? null;

        if ($isBuilding && ! app()->runningUnitTests() && $this->isStaleBuildState($project, $state)) {
            $isBuilding = false;
            $lastStatus = 'failed';
            $lastMessage = 'Build APK sebelumnya terputus saat worker restart. Klik "Build APK Release" untuk memulai ulang.';
            $this->writeBuildState($project, [
                'is_building' => false,
                'status' => 'failed',
                'progress' => (int) ($state['progress'] ?? 0),
                'message' => $lastMessage,
            ]);
            $this->clearStaleBuildLock($project);
        }

        $progress = isset($state['progress'])
            ? (int) $state['progress']
            : match (true) {
                $lastStatus === 'success' || ($apks !== [] && ! $isBuilding) => 100,
                $lastStatus === 'building' => 40,
                $lastStatus === 'queued' => 10,
                default => 0,
            };

        return [
            'supported' => $mobileRoot !== null,
            'mobile_type' => $mobileRoot['type'] ?? null,
            'mobile_root' => $mobileRoot['path'] ?? null,
            'flutter_installed' => $flutterBinary !== null,
            'flutter_path' => $flutterBinary,
            'is_building' => $isBuilding,
            'last_status' => $lastStatus,
            'last_message' => $lastMessage,
            'progress' => max(0, min(100, $progress)),
            'apks' => $apks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function queueApkBuild(Project $project): array
    {
        $status = $this->status($project);
        if (! $status['supported']) {
            return [
                'started' => false,
                'message' => 'Proyek ini belum memiliki kode mobile Flutter/Android di workspace.',
                'apk' => $status,
            ];
        }

        if ($status['mobile_type'] === 'flutter' && ! $status['flutter_installed']) {
            return [
                'started' => false,
                'message' => 'Binary Flutter SDK belum terdeteksi di server/Mac.',
                'apk' => $status,
            ];
        }

        $this->clearStaleBuildLock($project);

        $this->writeBuildState($project, [
            'is_building' => true,
            'status' => 'queued',
            'progress' => 10,
            'message' => 'Build APK dijadwalkan di background worker (aman jika modal/browser ditutup)...',
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'employee_slug' => 'mobile',
            'employee_name' => 'Iwar',
            'role_title' => 'Mobile App Engineer',
            'level' => 'info',
            'message' => "Menjadwalkan build APK release untuk proyek \"{$project->name}\".",
        ]);

        BuildProjectApkJob::dispatch($project->id);

        return [
            'started' => true,
            'message' => 'Build APK dimulai di antrean worker. Pantau progresnya di Log Real-Time!',
            'apk' => $this->status($project),
        ];
    }

    /**
     * @return array{type: string, path: string}|null
     */
    public function detectMobileRoot(string $workspacePath): ?array
    {
        if ($workspacePath === '' || ! is_dir($workspacePath)) {
            return null;
        }

        $candidates = [
            $workspacePath,
            "{$workspacePath}/mobile-app",
            "{$workspacePath}/mobile",
            "{$workspacePath}/mobile_app",
            "{$workspacePath}/app_mobile",
            "{$workspacePath}/flutter",
            "{$workspacePath}/flutter_app",
            "{$workspacePath}/client_mobile",
            "{$workspacePath}/app",
        ];

        if (is_dir($workspacePath)) {
            foreach (File::directories($workspacePath) as $subDir) {
                $baseName = basename($subDir);
                if (str_starts_with($baseName, '.') || in_array($baseName, ['backend-api', 'backend', 'api', 'server', 'docs', 'public', 'vendor', 'node_modules'], true)) {
                    continue;
                }
                if (! in_array($subDir, $candidates, true)) {
                    $candidates[] = $subDir;
                }
            }
        }

        foreach ($candidates as $dir) {
            if (is_file("{$dir}/pubspec.yaml")) {
                return ['type' => 'flutter', 'path' => $dir];
            }
            if (is_file("{$dir}/android/gradlew")) {
                return ['type' => 'android_gradle', 'path' => "{$dir}/android"];
            }
        }

        return null;
    }

    public function detectFlutterBinary(): ?string
    {
        foreach (['/opt/homebrew/bin/flutter', '/usr/local/bin/flutter'] as $path) {
            if (is_executable($path)) {
                return $path;
            }
        }

        $which = new Process(['which', 'flutter']);
        $which->run();
        if ($which->isSuccessful()) {
            $resolved = trim($which->getOutput());
            if ($resolved !== '' && is_executable($resolved)) {
                return $resolved;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findApkFiles(Project $project): array
    {
        $workspacePath = (string) $project->workspace_path;
        $realRoot = $workspacePath !== '' ? realpath($workspacePath) : false;
        if ($realRoot === false || ! is_dir($realRoot)) {
            return [];
        }

        $apks = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($realRoot, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            if (! $item->isFile()) {
                continue;
            }

            if (strtolower($item->getExtension()) !== 'apk') {
                continue;
            }

            $relative = ltrim(str_replace('\\', '/', str_replace($realRoot, '', $item->getPathname())), '/');
            $sizeMb = round($item->getSize() / (1024 * 1024), 2);
            $apks[] = [
                'name' => $item->getFilename(),
                'relative_path' => $relative,
                'size_mb' => max(0.01, $sizeMb),
                'modified_wib' => date('d M H:i', $item->getMTime()).' WIB',
                'download_url' => route('projects.apk.download', ['project' => $project->id, 'path' => $relative], false),
            ];
        }

        usort($apks, fn (array $a, array $b): int => $a['name'] <=> $b['name']);

        // Flutter copies the exact same release APK into both build/app/outputs/apk/release/ and build/app/outputs/flutter-apk/.
        $hasFlutterApkDir = collect($apks)->contains(fn (array $item): bool => str_contains($item['relative_path'], 'outputs/flutter-apk/'));
        if ($hasFlutterApkDir) {
            $apks = array_values(array_filter(
                $apks,
                fn (array $item): bool => ! str_contains($item['relative_path'], 'outputs/apk/release/')
            ));
        }

        return $apks;
    }

    /**
     * Ensure AndroidManifest.xml allows INTERNET and cleartext local LAN HTTP traffic in release APKs.
     */
    public function ensureAndroidNetworkManifest(string $mobileRoot): void
    {
        $manifestPath = rtrim($mobileRoot, '/').'/android/app/src/main/AndroidManifest.xml';
        if (! is_file($manifestPath)) {
            return;
        }

        $xml = (string) File::get($manifestPath);
        $updated = $xml;

        if (! str_contains($updated, 'android.permission.INTERNET')) {
            $updated = (string) preg_replace(
                '/(<manifest\b[^>]*>)/i',
                "$1\n    <uses-permission android:name=\"android.permission.INTERNET\" />",
                $updated,
                1
            );
        }

        if (! str_contains($updated, 'android:usesCleartextTraffic')) {
            $updated = (string) preg_replace(
                '/<application\b/i',
                "<application\n        android:usesCleartextTraffic=\"true\"",
                $updated,
                1
            );
        }

        if ($updated !== $xml) {
            File::put($manifestPath, $updated);
        }
    }

    /**
     * Ensure the project's local backend server is started on LAN 0.0.0.0 and return its `/api` base URL for APK builds.
     */
    public function resolveLocalApiBaseUrl(Project $project, ProjectPreviewService $previewService): ?string
    {
        $workspacePath = (string) $project->workspace_path;
        $stack = $previewService->detectWebStack($workspacePath);
        if (! $stack['supported'] || app()->runningUnitTests()) {
            return null;
        }

        $lanIp = $previewService->detectLanIp();

        try {
            $preview = $previewService->start($project, $lanIp);
            $apiPort = (int) ($preview['api_port'] ?? $preview['port'] ?? 0);
            if ($apiPort > 0) {
                return $this->syncApiEnvAndBuildUrl($workspacePath, $stack['api_root'] ?? null, $lanIp, $apiPort);
            }
        } catch (\Throwable) {
            // Fall back safely when preview cannot boot during build
        }

        return null;
    }

    public function syncApiEnvAndBuildUrl(string $workspacePath, ?string $apiRootDir, string $lanIp, int $apiPort): string
    {
        $apiRoot = (string) ($apiRootDir ?: $workspacePath);
        $hasV1Prefix = is_file("{$apiRoot}/routes/api.php")
            && str_contains((string) File::get("{$apiRoot}/routes/api.php"), "prefix('v1')");

        $envPath = "{$apiRoot}/.env";
        if (is_file($envPath)) {
            $envText = (string) File::get($envPath);
            $nextEnv = (string) preg_replace('/^APP_URL=.*$/m', "APP_URL=http://{$lanIp}:{$apiPort}", $envText);
            if ($nextEnv !== $envText) {
                File::put($envPath, $nextEnv);
            }
        }

        $mobileUsesFullApiPath = $this->mobileCodeIncludesApiPrefix($workspacePath);
        if ($mobileUsesFullApiPath) {
            return "http://{$lanIp}:{$apiPort}";
        }

        return "http://{$lanIp}:{$apiPort}".($hasV1Prefix ? '/api/v1' : '/api');
    }

    private function mobileCodeIncludesApiPrefix(string $workspacePath): bool
    {
        $mobileRoot = $this->detectMobileRoot($workspacePath);
        $libDir = ($mobileRoot['path'] ?? $workspacePath).'/lib';
        if (! is_dir($libDir)) {
            return false;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($libDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || strtolower($file->getExtension()) !== 'dart') {
                continue;
            }
            $txt = (string) @file_get_contents($file->getPathname());
            if (preg_match('/[\'"]\/api(?:\/v1)?\//', $txt) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check whether `build/web/main.dart.js` is missing, older than any Dart source in `lib/` or `pubspec.yaml`,
     * or baked with a different `API_BASE_URL` than the currently active preview API server.
     */
    public function isFlutterWebStale(string $flutterRoot, ?string $expectedApiBaseUrl = null): bool
    {
        if (! is_file("{$flutterRoot}/pubspec.yaml")) {
            return false;
        }

        $bundlePath = rtrim($flutterRoot, '/').'/build/web/main.dart.js';
        $indexPath = rtrim($flutterRoot, '/').'/build/web/index.html';
        if (! is_file($bundlePath) || ! is_file($indexPath)) {
            return true;
        }

        $builtAt = (int) @filemtime($bundlePath);
        if (is_string($expectedApiBaseUrl) && $expectedApiBaseUrl !== '') {
            $metaFile = rtrim($flutterRoot, '/').'/build/web/.kantor-api-base-url';
            $bakedUrl = is_file($metaFile) ? trim((string) @file_get_contents($metaFile)) : '';
            $metaAt = is_file($metaFile) ? (int) @filemtime($metaFile) : 0;
            if ($bakedUrl !== trim($expectedApiBaseUrl) || $builtAt > ($metaAt + 5)) {
                return true;
            }
        }
        $pubspecMtime = (int) @filemtime(rtrim($flutterRoot, '/').'/pubspec.yaml');
        if ($pubspecMtime > $builtAt) {
            return true;
        }

        $libDir = rtrim($flutterRoot, '/').'/lib';
        if (! is_dir($libDir)) {
            return false;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($libDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getMTime() > $builtAt) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rebuild Flutter Web release bundle when Dart sources are newer than `build/web/main.dart.js`
     * or when the active companion API URL changed.
     */
    public function rebuildFlutterWebIfStale(Project $project, ?string $apiBaseUrl = null): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }

        $mobileRoot = $this->detectMobileRoot((string) $project->workspace_path);
        if ($mobileRoot === null || $mobileRoot['type'] !== 'flutter') {
            return false;
        }

        $flutterRoot = $mobileRoot['path'];
        if (! $this->isFlutterWebStale($flutterRoot, $apiBaseUrl)) {
            return false;
        }

        $flutter = $this->detectFlutterBinary();
        if ($flutter === null) {
            return false;
        }

        $args = ['build', 'web', '--release', '--no-web-resources-cdn'];
        if (is_string($apiBaseUrl) && $apiBaseUrl !== '') {
            $args[] = "--dart-define=API_BASE_URL={$apiBaseUrl}";
        }

        $process = new Process(array_merge([$flutter], $args), $flutterRoot, null, null, 600);
        $process->run();

        if (! $process->isSuccessful()) {
            return false;
        }

        if (is_string($apiBaseUrl) && $apiBaseUrl !== '') {
            @file_put_contents(rtrim($flutterRoot, '/').'/build/web/.kantor-api-base-url', trim($apiBaseUrl));
        }

        TaskLog::query()->create([
            'project_id' => $project->id,
            'employee_slug' => 'mobile',
            'employee_name' => 'Iwar',
            'role_title' => 'Mobile App Engineer',
            'level' => 'info',
            'file_ref' => 'build/web/index.html',
            'message' => 'Build ulang Flutter Web (build/web) selesai otomatis mengikuti revisi kode Dart terbaru.',
        ]);

        return true;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function writeBuildState(Project $project, array $state): void
    {
        $dir = storage_path('kantor-ai/previews');
        File::ensureDirectoryExists($dir);
        $state['updated_at'] = time();
        File::put("{$dir}/apk-build-{$project->id}.json", (string) json_encode($state, JSON_PRETTY_PRINT));
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function isStaleBuildState(Project $project, array $state): bool
    {
        $file = storage_path("kantor-ai/previews/apk-build-{$project->id}.json");
        $updatedAt = (int) ($state['updated_at'] ?? (@filemtime($file) ?: 0));
        $ageSeconds = time() - $updatedAt;

        if ($ageSeconds < 60) {
            return false;
        }

        $hasActiveFlutterOrGradle = false;
        try {
            $proc = new Process(['pgrep', '-f', 'flutter|gradlew|assembleRelease']);
            $proc->setTimeout(3);
            $proc->run();
            if ($proc->isSuccessful() && trim($proc->getOutput()) !== '') {
                $hasActiveFlutterOrGradle = true;
            }
        } catch (\Throwable) {
            $hasActiveFlutterOrGradle = false;
        }

        if ($hasActiveFlutterOrGradle && $ageSeconds < 1500) {
            return false;
        }

        if ($ageSeconds >= 1500) {
            return true;
        }

        if (Schema::hasTable('jobs')) {
            $queued = DB::table('jobs')
                ->where('payload', 'like', '%BuildProjectApkJob%')
                ->where('payload', 'like', '%projectId%;i:'.$project->id.';%')
                ->orderByDesc('id')
                ->first();

            if ($queued === null) {
                return $ageSeconds >= 120;
            }

            if ($queued->reserved_at !== null && ! $hasActiveFlutterOrGradle && (time() - (int) $queued->reserved_at) >= 120) {
                return true;
            }
        }

        return false;
    }

    private function clearStaleBuildLock(Project $project): void
    {
        Cache::forget("laravel_unique_job:App\\Jobs\\BuildProjectApkJob:apk-{$project->id}");
        if (Schema::hasTable('jobs')) {
            DB::table('jobs')
                ->where('payload', 'like', '%BuildProjectApkJob%')
                ->where('payload', 'like', '%projectId%;i:'.$project->id.';%')
                ->delete();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readBuildState(Project $project): array
    {
        $file = storage_path("kantor-ai/previews/apk-build-{$project->id}.json");
        if (! File::exists($file)) {
            return [];
        }

        $decoded = json_decode((string) File::get($file), true);

        return is_array($decoded) ? $decoded : [];
    }
}
