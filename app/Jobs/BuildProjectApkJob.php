<?php

namespace App\Jobs;

use App\Models\Project;
use App\Models\TaskLog;
use App\Services\AgyRunnerService;
use App\Services\ProjectBuildService;
use App\Services\ProjectPreviewService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class BuildProjectApkJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $uniqueFor = 1800;

    public int $tries = 1;

    public function __construct(public int $projectId)
    {
        $this->onQueue('builds');
    }

    public function uniqueId(): string
    {
        return "apk-{$this->projectId}";
    }

    public function handle(ProjectBuildService $builds): void
    {
        $project = Project::query()->find($this->projectId);
        if (! $project instanceof Project) {
            return;
        }

        $mobileRoot = $builds->detectMobileRoot((string) $project->workspace_path);
        if ($mobileRoot === null) {
            $builds->writeBuildState($project, [
                'is_building' => false,
                'status' => 'failed',
                'message' => 'Folder proyek mobile (Flutter/Android) tidak ditemukan.',
            ]);

            return;
        }

        $builds->writeBuildState($project, [
            'is_building' => true,
            'status' => 'building',
            'progress' => 20,
            'message' => 'Mempersiapkan dependency proyek mobile (20%)...',
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'employee_slug' => 'mobile',
            'employee_name' => 'Iwar',
            'role_title' => 'Mobile App Engineer',
            'level' => 'info',
            'progress' => 20,
            'message' => 'Memulai build APK Android release...',
        ]);

        try {
            $builds->ensureAndroidNetworkManifest($mobileRoot['path']);
            $apiBaseUrl = $builds->resolveLocalApiBaseUrl($project, app(ProjectPreviewService::class));

            if ($mobileRoot['type'] === 'flutter') {
                $flutter = $builds->detectFlutterBinary() ?? 'flutter';
                $buildArgs = $apiBaseUrl !== null
                    ? ' --dart-define='.escapeshellarg("API_BASE_URL={$apiBaseUrl}")
                    : '';
                $buildWebCmd = $builds->isFlutterWebStale($mobileRoot['path'])
                    ? ' && '.escapeshellarg($flutter).' build web --release --no-web-resources-cdn'.$buildArgs
                    : '';
                $cmd = [
                    'bash',
                    '-lc',
                    escapeshellarg($flutter).' pub get && '
                    .escapeshellarg($flutter).' build apk --release'.$buildArgs
                    .$buildWebCmd,
                ];
            } else {
                $cmd = ['./gradlew', 'assembleRelease'];
            }

            $currentProgress = 20;
            $lastUpdateAt = microtime(true);

            $childEnv = AgyRunnerService::buildSanitizedChildEnv((string) ($_SERVER['HOME'] ?? getenv('HOME') ?: '/tmp'));
            $process = new Process($cmd, $mobileRoot['path'], $childEnv, null, 1500);
            $process->run(function (string $type, string $buffer) use ($builds, $project, &$currentProgress, &$lastUpdateAt): void {
                $lower = strtolower($buffer);
                [$nextProgress, $stageLabel] = match (true) {
                    str_contains($lower, 'built ') || str_contains($lower, 'build successful') => [96, 'Finalisasi berkas APK release (96%)...'],
                    str_contains($lower, 'packagerelease') || str_contains($lower, 'minifyrelease') || str_contains($lower, 'zipalign') || str_contains($lower, 'dex') => [84, 'Packaging & signing APK Android (84%)...'],
                    str_contains($lower, 'kernel_snapshot') || str_contains($lower, 'compile') || str_contains($lower, 'transform') => [68, 'Mengompilasi kode Dart & Android native (68%)...'],
                    str_contains($lower, 'running gradle') || str_contains($lower, 'gradlew') || str_contains($lower, 'task :') => [50, 'Menjalankan Gradle assembleRelease (50%)...'],
                    str_contains($lower, 'got dependencies') || str_contains($lower, 'resolving dependencies') => [35, 'Dependency siap, memulai compile Flutter (35%)...'],
                    default => [$currentProgress, null],
                };

                if ($nextProgress > $currentProgress || ($stageLabel !== null && (microtime(true) - $lastUpdateAt) >= 2.0)) {
                    $currentProgress = max($currentProgress, $nextProgress);
                    $lastUpdateAt = microtime(true);
                    $builds->writeBuildState($project, [
                        'is_building' => true,
                        'status' => 'building',
                        'progress' => $currentProgress,
                        'message' => $stageLabel ?? "Sedang build APK release ({$currentProgress}%)...",
                    ]);
                }
            });

            if (! $process->isSuccessful()) {
                $err = AgyRunnerService::sanitizeErrorMessage($process->getErrorOutput() ?: $process->getOutput());
                $builds->writeBuildState($project, [
                    'is_building' => false,
                    'status' => 'failed',
                    'progress' => $currentProgress,
                    'message' => "Build APK gagal: {$err}",
                ]);

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'employee_slug' => 'mobile',
                    'employee_name' => 'Iwar',
                    'role_title' => 'Mobile App Engineer',
                    'level' => 'error',
                    'message' => Str::limit("Build APK gagal: {$err}", 220),
                ]);

                return;
            }

            if ($mobileRoot['type'] === 'flutter' && $apiBaseUrl !== null) {
                $builtWebDir = rtrim($mobileRoot['path'], '/').'/build/web';
                if (is_dir($builtWebDir)) {
                    @file_put_contents("{$builtWebDir}/.kantor-api-base-url", $apiBaseUrl);
                    @file_put_contents("{$builtWebDir}/kantor-config.json", json_encode([
                        'api_base_url' => $apiBaseUrl,
                        'updated_at' => now()->toIso8601String(),
                    ], JSON_UNESCAPED_SLASHES));
                }
            }

            $apks = $builds->findApkFiles($project);
            $apkSummary = $apks !== []
                ? $apks[0]['name'].' ('.$apks[0]['size_mb'].' MB)'
                : 'app-release.apk';

            $builds->writeBuildState($project, [
                'is_building' => false,
                'status' => 'success',
                'progress' => 100,
                'message' => "Build APK selesai: {$apkSummary}",
            ]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'employee_slug' => 'mobile',
                'employee_name' => 'Iwar',
                'role_title' => 'Mobile App Engineer',
                'level' => 'success',
                'file_ref' => $apks[0]['relative_path'] ?? null,
                'message' => "APK selesai dibangun dan siap diunduh: {$apkSummary}",
            ]);
        } catch (Throwable $e) {
            $err = AgyRunnerService::sanitizeErrorMessage($e->getMessage());
            $builds->writeBuildState($project, [
                'is_building' => false,
                'status' => 'failed',
                'message' => $err,
            ]);
        }
    }
}
