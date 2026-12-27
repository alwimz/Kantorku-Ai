<?php

namespace App\Jobs;

use App\Enums\ArtifactType;
use App\Enums\FindingCategory;
use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Models\AiEmployee;
use App\Models\AuditFinding;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskArtifact;
use App\Models\TaskLog;
use App\Services\AccountPoolService;
use App\Services\AgyRunnerService;
use App\Services\BrandSettingsService;
use App\Services\MuseVideoService;
use App\Services\ProjectBuildService;
use App\Services\ProjectPreviewService;
use App\Services\ReplizAutoPostService;
use App\Services\TeamCollaborationService;
use App\Support\Floor2ContentCatalog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class RunProjectPipelineJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 14400;

    public int $tries = 1;

    public function __construct(public int $projectId)
    {
    }

    public static function jobLockFilePath(int $projectId): string
    {
        return storage_path("kantor-ai/pids/job-{$projectId}.json");
    }

    public static function releaseStaleLock(int $projectId): void
    {
        if (!self::hasLiveWorkerPid($projectId)) {
            Cache::lock("kantor-pipeline-run-{$projectId}")->forceRelease();
            @unlink(self::jobLockFilePath($projectId));

            if (Schema::hasTable('jobs')) {
                DB::table('jobs')
                    ->whereNotNull('reserved_at')
                    ->where('reserved_at', '<=', time() - 120)
                    ->where('payload', 'like', '%RunProjectPipelineJob%')
                    ->where('payload', 'like', '%projectId%;i:' . $projectId . ';%')
                    ->delete();
            }
        }
    }

    public static function isPipelineRunning(int $projectId): bool
    {
        return self::hasLiveWorkerPid($projectId);
    }

    /**
     * Immediately wake up projects parked in Queued due to temporary account/image quota cooldown
     * once an account is reset or newly authenticated.
     */
    public static function resumeCooldownDeferredProjects(): int
    {
        $resumed = 0;

        $projects = Project::query()
            ->where('status', ProjectStatus::Queued)
            ->whereHas('tasks', function ($q): void {
                $q->where('status', TaskStatus::Pending)
                    ->where('output_summary', 'like', 'Menunggu cooldown%');
            })
            ->get();

        foreach ($projects as $project) {
            if (self::isPipelineRunning($project->id)) {
                continue;
            }
            self::dispatch($project->id);
            $resumed++;
        }

        return $resumed;
    }

    private static function isPidAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            return app(\App\Services\AgyOAuthBridgeService::class)->isProcessAlive($pid);
        }

        if (!function_exists('posix_kill')) {
            return false;
        }

        if (@posix_kill($pid, 0)) {
            return true;
        }

        // EPERM (1) across macOS sandbox/user boundaries proves the PID exists and is alive.
        return function_exists('posix_get_last_error') && posix_get_last_error() === 1;
    }

    private static function hasLiveWorkerPid(int $projectId): bool
    {
        $jobLockFile = self::jobLockFilePath($projectId);
        if (is_file($jobLockFile)) {
            $decoded = json_decode((string) @file_get_contents($jobLockFile), true);
            $jobPid = is_array($decoded) ? (int) ($decoded['pid'] ?? 0) : 0;
            $updatedAt = is_array($decoded) ? (int) ($decoded['updated_at'] ?? 0) : 0;
            if (self::isPidAlive($jobPid)) {
                return true;
            }
            if ($jobPid === 0 && $updatedAt >= (time() - 180)) {
                return true;
            }
            @unlink($jobLockFile);
        }

        $pidFile = AgyRunnerService::pidFilePath($projectId);
        if (!is_file($pidFile)) {
            return false;
        }

        $pid = (int) trim((string) @file_get_contents($pidFile));
        if (self::isPidAlive($pid)) {
            return true;
        }

        @unlink($pidFile);

        return false;
    }

    private static function touchJobHeartbeat(int $projectId): void
    {
        $jobLockFile = self::jobLockFilePath($projectId);
        File::ensureDirectoryExists(dirname($jobLockFile));
        @file_put_contents($jobLockFile, json_encode([
            'pid' => getmypid() ?: 0,
            'updated_at' => time(),
        ]));
    }

    public function handle(AgyRunnerService $runner): void
    {
        $lockKey = "kantor-pipeline-run-{$this->projectId}";
        $lock = Cache::lock($lockKey, 7200);

        if (!$lock->get()) {
            if (self::hasLiveWorkerPid($this->projectId)) {
                return;
            }

            // Previous worker died or stop() terminated it mid-run; clear orphaned lock so Lanjutkan never gets stuck.
            Cache::lock($lockKey)->forceRelease();
            if (!$lock->get()) {
                return;
            }
        }

        self::touchJobHeartbeat($this->projectId);

        try {
            $this->processPipeline($runner);
        } finally {
            @unlink(self::jobLockFilePath($this->projectId));
            $lock->release();
        }
    }

    private function processPipeline(AgyRunnerService $runner): void
    {
        $project = Project::query()
            ->with(['tasks.employee', 'artifacts', 'revisions', 'auditFindings'])
            ->find($this->projectId);

        if (!$project instanceof Project) {
            return;
        }

        $workspacePath = $project->workspace_path
            ?: Project::buildWorkspacePath((int) $project->floor, (int) $project->id, (string) $project->name, $project->created_at, $project->isAutopilot());

        if ($project->workspace_path !== $workspacePath) {
            $project->update(['workspace_path' => $workspacePath]);
        }

        $this->prepareWorkspaceWithAttachments($project, $workspacePath);
        $ownerName = $this->resolveOwnerName();

        $guardCounter = 0;

        while ($guardCounter < 90) {
            $guardCounter++;
            self::touchJobHeartbeat($project->id);

            if (AgyRunnerService::isStopRequested($project->id)) {
                $project->tasks()
                    ->where('status', TaskStatus::Running)
                    ->update([
                        'status' => TaskStatus::Failed,
                        'output_summary' => "Dihentikan oleh {$ownerName}.",
                    ]);
                $project->update(['status' => ProjectStatus::Failed]);
                AgyRunnerService::clearStopRequest($project->id);

                return;
            }

            if ($project->tasks()->where('status', TaskStatus::Failed)->exists()) {
                $project->update(['status' => ProjectStatus::Failed]);

                return;
            }

            $project->load('artifacts');
            $this->prepareWorkspaceWithAttachments($project, $workspacePath);

            $firstAuditId = $project->floor === 2
                ? (AiEmployee::query()->where('slug', 'ugc_reviewer')->value('id') ?? 0)
                : (AiEmployee::query()->where('slug', 'qa')->value('id') ?? 0);

            $nextTask = ProjectTask::query()
                ->with('employee')
                ->where('project_id', $project->id)
                ->whereIn('status', [TaskStatus::Running, TaskStatus::Pending])
                ->orderByRaw("CASE WHEN status = 'running' THEN 0 ELSE 1 END")
                ->orderByRaw("CASE
                    WHEN title LIKE 'Auto-Lengkapi & Perdetail PRD%' THEN 0
                    WHEN title LIKE 'Auto-Recovery Bos:%' OR title LIKE 'Fail-Fast Fix:%' THEN 1
                    WHEN stage = 'revision' AND title LIKE 'Kolaborasi @%' THEN 2
                    ELSE 3
                END")
                ->orderBy('iteration')
                ->orderByRaw("CASE
                    WHEN stage = 'planning' THEN 0
                    WHEN stage = 'designing' THEN 1
                    WHEN stage IN ('building', 'building_web', 'building_mobile') AND COALESCE(output_summary, '') NOT LIKE 'Menunggu @%' THEN 2
                    WHEN stage IN ('building', 'building_web', 'building_mobile') THEN 3
                    WHEN stage = 'revision' AND COALESCE(output_summary, '') NOT LIKE 'Menunggu @%' THEN 4
                    WHEN stage = 'revision' THEN 5
                    ELSE 6
                END")
                ->orderByRaw("CASE WHEN stage = 'auditing' AND employee_id = ? THEN 0 ELSE 1 END", [$firstAuditId])
                ->orderBy('id')
                ->first();

            if (!$nextTask instanceof ProjectTask) {
                break;
            }

            $employee = $nextTask->employee;
            $slug = $employee?->slug ?? 'pm';
            $stageProgress = $this->calculateStageProgress($project);

            $project->update([
                'status' => $this->projectStatusForStage($nextTask->stage),
                'current_stage' => $slug,
            ]);

            $nextTask->update([
                'status' => TaskStatus::Running,
                'output_summary' => "Sedang dikerjakan oleh {$employee?->name}...",
            ]);

            $prompt = $this->buildPrompt($project, $nextTask, $workspacePath);
            $runStartedAt = time();

            try {
                $run = $runner->runTaskWithFailover($nextTask, $prompt, $workspacePath, $stageProgress);
            } catch (Throwable $e) {
                $safeError = AgyRunnerService::sanitizeErrorMessage($e->getMessage());
                $requiresImg = AgyRunnerService::taskRequiresImageGeneration($nextTask);
                $waitCooldownSec = str_contains($safeError, 'Tidak ada Akun Pro sehat')
                    ? app(AccountPoolService::class)->soonestCooldownSeconds($requiresImg)
                    : null;

                if ($waitCooldownSec !== null && $waitCooldownSec <= 604800) {
                    $resumeAt = now()->addSeconds($waitCooldownSec + 10);
                    $nextWakeAt = now()->addSeconds(min($waitCooldownSec + 10, 1800));
                    $resumeWib = $resumeAt->copy()->setTimezone('Asia/Jakarta')->format('d M H:i');
                    $quotaLabel = $requiresImg ? 'kuota pembuat gambar' : 'kuota Akun Pro';

                    $nextTask->update([
                        'status' => TaskStatus::Pending,
                        'output_summary' => "Menunggu cooldown {$quotaLabel} selesai (~{$resumeWib} WIB) lalu otomatis lanjut.",
                    ]);
                    $project->update(['status' => ProjectStatus::Queued]);

                    TaskLog::query()->create([
                        'project_id' => $project->id,
                        'project_task_id' => $nextTask->id,
                        'employee_slug' => $slug,
                        'employee_name' => $employee?->name ?? 'Sistem',
                        'role_title' => $employee?->title ?? 'Orkestrator',
                        'level' => 'warning',
                        'progress' => $stageProgress,
                        'message' => "Semua Akun Pro sedang cooldown {$quotaLabel} — proyek dijeda aman dan otomatis lanjut begitu pulih (~{$resumeWib} WIB) atau saat akun baru diaktifkan.",
                    ]);

                    self::dispatch($project->id)->delay($nextWakeAt);

                    return;
                }

                $nextTask->update([
                    'status' => TaskStatus::Failed,
                    'output_summary' => $safeError,
                ]);

                $project->update(['status' => ProjectStatus::Failed]);

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $nextTask->id,
                    'employee_slug' => $slug,
                    'employee_name' => $employee?->name ?? 'Sistem',
                    'role_title' => $employee?->title ?? 'Orkestrator',
                    'level' => 'error',
                    'progress' => $stageProgress,
                    'message' => 'Pipeline berhenti: ' . $safeError,
                ]);

                return;
            }

            if (AgyRunnerService::isStopRequested($project->id)) {
                $this->ensureBuiltFrontendAssets($workspacePath);
                $nextTask->update([
                    'status' => TaskStatus::Failed,
                    'output_summary' => "Dihentikan oleh {$ownerName}.",
                ]);
                $project->update(['status' => ProjectStatus::Failed]);
                AgyRunnerService::clearStopRequest($project->id);

                return;
            }

            if ($run->status !== RunStatus::Success) {
                $this->ensureBuiltFrontendAssets($workspacePath);
                $existingSummary = trim((string) $nextTask->fresh()?->output_summary);
                $isRecoverableFailure = str_contains($existingSummary, 'Batas waktu eksekusi')
                    || str_contains($existingSummary, 'macet tanpa aktivitas')
                    || str_contains($existingSummary, 'interrupted')
                    || str_contains($existingSummary, 'CLI menghentikan eksekusi tanpa output akhir')
                    || str_contains($existingSummary, 'Belum selesai — proses berhenti')
                    || (bool) preg_match('/network issue|ECONNRESET|ETIMEDOUT|EAI_AGAIN|socket hang up|503 Service/i', $existingSummary);
                $attemptsUsed = $nextTask->runs()
                    ->whereNotIn('status', [RunStatus::RateLimited->value, RunStatus::AuthError->value])
                    ->count();

                if ($isRecoverableFailure && $attemptsUsed < 4 && !AgyRunnerService::isStopRequested($project->id)) {
                    $nextAttempt = $attemptsUsed + 1;
                    $nextTask->update([
                        'status' => TaskStatus::Pending,
                        'output_summary' => "Auto-Retry (#{$nextAttempt}/4): {$existingSummary}",
                    ]);

                    TaskLog::query()->create([
                        'project_id' => $project->id,
                        'project_task_id' => $nextTask->id,
                        'employee_slug' => $slug,
                        'employee_name' => $nextTask->employee?->name ?? 'Sistem',
                        'role_title' => $nextTask->employee?->title ?? 'Orkestrator',
                        'level' => 'warning',
                        'progress' => $stageProgress,
                        'message' => "Auto-Retry ({$nextAttempt}/4): {$existingSummary} — otomatis melanjutkan progres terakhir tanpa berhenti.",
                    ]);

                    sleep(2);

                    continue;
                }

                if (
                    config('kantor.driver') !== 'mock'
                    && !app()->runningUnitTests()
                    && $attemptsUsed < 2
                    && !AgyRunnerService::isStopRequested($project->id)
                    && app(TeamCollaborationService::class)->escalateErrorToSupervisor(
                        $project,
                        $nextTask,
                        $existingSummary !== '' ? $existingSummary : 'Eksekusi terhenti pada percobaan sebelumnya.',
                        $workspacePath,
                        $stageProgress
                    )
                ) {
                    $project->refresh();
                    sleep(2);

                    continue;
                }

                if (
                    config('kantor.driver') !== 'mock'
                    && !app()->runningUnitTests()
                    && $isRecoverableFailure
                    && !AgyRunnerService::isStopRequested($project->id)
                ) {
                    $healKey = "kantor-pipeline-autoheal-task-{$nextTask->id}";
                    $healsUsed = (int) Cache::get($healKey, 0);
                    if ($healsUsed < 6) {
                        $nextHeal = $healsUsed + 1;
                        Cache::put($healKey, $nextHeal, now()->addHours(24));
                        $backoffSec = min(600, 45 * $nextHeal);

                        $nextTask->update([
                            'status' => TaskStatus::Pending,
                            'output_summary' => "Auto-Heal 24 Jam (#{$nextHeal}/6) — dijadwalkan lanjut otomatis dalam {$backoffSec} detik.",
                        ]);
                        $project->update(['status' => ProjectStatus::Queued]);

                        TaskLog::query()->create([
                            'project_id' => $project->id,
                            'project_task_id' => $nextTask->id,
                            'employee_slug' => $slug,
                            'employee_name' => $nextTask->employee?->name ?? 'Watchdog 24 Jam',
                            'role_title' => 'Auto-Heal 24 Jam',
                            'level' => 'warning',
                            'progress' => $stageProgress,
                            'message' => "Auto-Heal 24 Jam (#{$nextHeal}/6): mendeteksi kendala sementara ({$existingSummary}) — sistem menjadwalkan lanjut otomatis dalam {$backoffSec} detik tanpa perlu klik manual.",
                        ]);

                        self::dispatch($project->id)->onQueue('high')->delay(now()->addSeconds($backoffSec));

                        return;
                    }
                }

                $isGenericPlaceholder = $existingSummary === '' || str_starts_with($existingSummary, 'Sedang dikerjakan');
                $nextTask->update([
                    'status' => TaskStatus::Failed,
                    'output_summary' => $isGenericPlaceholder
                        ? 'Eksekusi terhenti — cek Log Real-Time untuk detail error.'
                        : $existingSummary,
                ]);

                $project->update(['status' => ProjectStatus::Failed]);

                return;
            }

            $this->ensureBuiltFrontendAssets($workspacePath);

            if ($project->floor === 1 && $slug === 'uiux') {
                $this->autoCleanUiuxSpriteAlpha($workspacePath);
            }

            if ($project->floor === 2 && $slug === 'ugc_producer') {
                $videoOk = $this->runMuseVideoStep($project, $nextTask, $workspacePath, $stageProgress, $runStartedAt);
                if (!$videoOk) {
                    return;
                }
            }

            if (!$this->verifyMandatoryAuditReport($project, $nextTask, $workspacePath, $runStartedAt, $stageProgress)) {
                return;
            }

            if ($project->floor === 1 && in_array($slug, ['qa', 'security'], true)) {
                $this->enforceIndependentMachineAudit($project, $nextTask, $workspacePath, $runStartedAt, $stageProgress);
            }

            $nextTask->update(['status' => TaskStatus::Passed]);
            $this->syncWorkspaceArtifacts($project, $nextTask, $workspacePath);
            $collabResult = app(TeamCollaborationService::class)->processTeamMessagesAfterTask($project, $nextTask, $workspacePath, $stageProgress);
            if ($collabResult['handoffs_queued'] > 0) {
                $project->refresh();
            }

            if ($project->floor === 1 && $slug === 'pm' && $this->enforcePrdCompletenessGate($project, $nextTask, $workspacePath, $stageProgress)) {
                $project->refresh();

                continue;
            }

            if ($project->floor === 1 && in_array($slug, ['backend', 'mobile'], true) && $this->runBuilderFailFastPreCheck($project, $nextTask, $workspacePath, $stageProgress)) {
                $project->refresh();

                continue;
            }

            if ($project->floor === 2 && $slug === 'ugc_script') {
                $earlyTitle = Project::resolveContentTitleFromWorkspace($workspacePath);
                if ($earlyTitle !== null && $project->isAutopilotGenericName()) {
                    $project->update(['name' => $earlyTitle]);
                }
            }

            $isAnimationKitProject = $project->floor === 2
                && (($project->stack_config_json['content_type'] ?? '') === 'animation_kit');

            if ($project->floor === 2 && $slug === 'ugc_qc' && ($isAnimationKitProject || !$this->didAuditFail($nextTask, $workspacePath))) {
                $this->handleFloor2AutoUpload($project, $nextTask, $workspacePath);
            }

            // Khusus Animation Kit Studio (22 style):
            // Hanya boleh 1x cek cepat & revisi NASKAH oleh Sinta (tanpa revisi visual / tanpa render ulang Dito).
            if ($isAnimationKitProject && $slug === 'ugc_reviewer' && $this->didAuditFail($nextTask, $workspacePath) && $project->revision_count < 1) {
                $this->queueAnimationKitScriptFixOnce($project, $nextTask);
                $project->refresh();

                continue;
            }

            // Auto-fix loop if QA (Adi), Security (Ikram), Video Reviewer (Tari), or Content QC (Nadia) flags VERDICT: FAIL
            if (!$isAnimationKitProject && in_array($slug, ['qa', 'security', 'ugc_reviewer', 'ugc_qc'], true) && $this->didAuditFail($nextTask, $workspacePath)) {
                try {
                    app(\App\Services\AuditLearningService::class)->learnFromAuditFailure($project, $nextTask, $workspacePath);
                } catch (\Throwable) {
                    // Never block auto-fix queue if audit learning fails
                }
                $maxAutoFixForAuditor = max($project->max_revisions, (int) config('kantor.default_max_revisions', 25));
                if ($project->revision_count < $maxAutoFixForAuditor) {
                    if ($project->floor === 2) {
                        $this->queueFloor2AutoFixIteration($project, $nextTask);
                    } else {
                        $this->queueAutoFixIteration($project, $nextTask);
                    }
                    $project->refresh();

                    continue;
                }

                // Never skip past failing QA/Video Reviewer straight into Security/Publishing just because max_revisions ran out.
                if (in_array($slug, ['qa', 'ugc_reviewer'], true)) {
                    break;
                }
            }

            // Mark client revisions completed only after ALL queued revision tasks finish
            if ($nextTask->stage === 'revision') {
                $hasRemainingRevisions = $project->tasks()
                    ->where('stage', 'revision')
                    ->whereIn('status', [TaskStatus::Running, TaskStatus::Pending])
                    ->exists();
                if (!$hasRemainingRevisions) {
                    $project->revisions()
                        ->where('status', 'in_progress')
                        ->update(['status' => 'completed']);
                }
            }
        }

        $hasFailures = $project->tasks()->where('status', TaskStatus::Failed)->exists();
        if (!$hasFailures) {
            if (self::hasUnresolvedAuditVerdict($project, $workspacePath)) {
                $project->update([
                    'status' => ProjectStatus::NeedsRevision,
                    'current_stage' => $project->floor === 2
                        ? 'ugc_producer'
                        : ($project->target_type === ProjectTargetType::MobileOnly ? 'mobile' : 'backend'),
                ]);

                $openCodesSummary = $project->auditFindings()
                    ->where('status', FindingStatus::Open)
                    ->pluck('title')
                    ->take(5)
                    ->map(fn(string $t): string => Str::limit($t, 60))
                    ->implode('; ');
                $sisaDetail = $openCodesSummary !== '' ? " (Sisa temuan open: {$openCodesSummary})" : '';

                $effectiveMaxRevisions = max((int) $project->max_revisions, (int) config('kantor.default_max_revisions', 10));

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'employee_slug' => 'system',
                    'employee_name' => 'Sistem',
                    'role_title' => 'Orkestrator',
                    'level' => 'warning',
                    'progress' => 95,
                    'message' => "Batas auto-fix ({$effectiveMaxRevisions}) tercapai dan masih ada temuan VERDICT: FAIL{$sisaDetail}. Klik 'Lanjutkan' untuk meneruskan perbaikan hingga VERDICT: PASS.",
                ]);

                return;
            }

            if ($project->floor === 2) {
                $project->syncAutopilotTitleAndFolder();
                $workspacePath = (string) $project->workspace_path;

                $project->update([
                    'status' => ProjectStatus::Completed,
                    'current_stage' => 'ugc_strategist',
                ]);

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'employee_slug' => 'ugc_strategist',
                    'employee_name' => 'Raka',
                    'role_title' => 'Product & Viral Hook Strategist',
                    'level' => 'success',
                    'progress' => 100,
                    'message' => "Produksi Konten Studio Lantai 2 \"{$project->name}\" selesai 100%! Status otomatis Selesai (tetap bisa direvisi manual kapan saja) di {$workspacePath}.",
                ]);

                self::dispatchNextWaitingOrAutopilot(2, (int) $project->id);

                return;
            }

            $this->syncMobileBuildsIfStale($project);

            $project->update([
                'status' => ProjectStatus::Completed,
                'current_stage' => 'pm',
            ]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'employee_slug' => 'pm',
                'employee_name' => 'Iyan',
                'role_title' => 'Product Manager (PM)',
                'level' => 'success',
                'progress' => 100,
                'message' => "Seluruh tahapan proyek \"{$project->name}\" selesai 100%! Status otomatis Selesai (tetap bisa direvisi manual kapan saja) di {$workspacePath}.",
            ]);

            self::dispatchNextWaitingOrAutopilot((int) $project->floor, (int) $project->id);
        }
    }

    public static function dispatchNextWaitingOrAutopilot(int $floor, int $excludeProjectId = 0): void
    {
        $alreadyActive = Project::query()
            ->where('floor', $floor)
            ->when($excludeProjectId > 0, fn($q) => $q->where('id', '!=', $excludeProjectId))
            ->whereIn('status', [
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ])
            ->exists();

        if ($alreadyActive) {
            return;
        }

        $nextQueued = Project::query()
            ->where('floor', $floor)
            ->when($excludeProjectId > 0, fn($q) => $q->where('id', '!=', $excludeProjectId))
            ->where('status', ProjectStatus::Queued->value)
            ->whereHas('tasks', fn($tq) => $tq->where('status', TaskStatus::Pending))
            ->orderBy('id')
            ->first();

        if ($nextQueued instanceof Project) {
            if (!self::isPipelineRunning((int) $nextQueued->id)) {
                self::dispatch((int) $nextQueued->id)->onQueue('high');
            }

            return;
        }

        if ($floor === 2 && !app()->runningUnitTests()) {
            try {
                $settings = app(MuseVideoService::class)->getSettings();
                if (!empty($settings['autopilot_enabled'])) {
                    $dailyQuota = max(0, (int) ($settings['daily_video_quota'] ?? 0));
                    $todayCount = Project::query()
                        ->where('floor', 2)
                        ->whereDate('created_at', today())
                        ->count();
                    if ($dailyQuota === 0 || $todayCount < $dailyQuota) {
                        \Illuminate\Support\Facades\Artisan::call('kantor:run-daily-ugc', ['--limit' => 1]);
                    }
                }
            } catch (Throwable) {
                // Non-fatal autopilot chaining guard
            }
        }
    }

    private function syncMobileBuildsIfStale(Project $project): void
    {
        $builds = app(ProjectBuildService::class);
        $mobileRoot = $builds->detectMobileRoot((string) $project->workspace_path);
        if ($mobileRoot === null || $mobileRoot['type'] !== 'flutter') {
            return;
        }

        if (!$builds->isFlutterWebStale($mobileRoot['path'])) {
            return;
        }

        $preview = app(ProjectPreviewService::class);
        $apiBaseUrl = $builds->resolveLocalApiBaseUrl($project, $preview);
        $builds->rebuildFlutterWebIfStale($project, $apiBaseUrl);
        BuildProjectApkJob::dispatch($project->id);
    }

    private function prepareWorkspaceWithAttachments(Project $project, string $workspacePath): void
    {
        if (!File::isDirectory($workspacePath)) {
            File::makeDirectory($workspacePath, 0755, true);
        }

        $attachmentsDir = "{$workspacePath}/docs/client-attachments";
        if (!File::isDirectory($attachmentsDir)) {
            File::makeDirectory($attachmentsDir, 0755, true);
        }

        $this->ensureFlagshipRootGuides($project, $workspacePath);

        $skillFolders = $project->floor === 2
            ? ['ugc-video-studio', 'remotion-motion-studio', 'youtube-long-doc-studio']
            : ['kantor-ui-craft', 'kantor-web-craft', 'kantor-mobile-craft', 'kantor-game-studio', 'kantor-security-reliability'];

        foreach ($skillFolders as $skillFolder) {
            $skillSrcDir = resource_path("skills/{$skillFolder}");
            $skillDstDir = "{$workspacePath}/.gemini/skills/{$skillFolder}";
            if (File::isDirectory($skillSrcDir)) {
                $this->syncSkillDirectoryIfNewer($skillSrcDir, $skillDstDir);
            }
        }

        foreach ($project->artifacts as $artifact) {
            if (!in_array($artifact->type, [ArtifactType::BriefAttachment, ArtifactType::RevisionAttachment], true)) {
                continue;
            }

            if (Storage::disk('local')->exists($artifact->file_path)) {
                $destination = "{$attachmentsDir}/{$artifact->title}";
                if (!File::exists($destination)) {
                    File::put($destination, (string) Storage::disk('local')->get($artifact->file_path));
                }

                $ext = strtolower(pathinfo($destination, PATHINFO_EXTENSION));
                if (in_array($ext, ['docx', 'doc'], true) && !File::exists("{$destination}.txt")) {
                    $extracted = $this->extractWordDocumentText($destination, $ext);
                    if ($extracted !== '') {
                        File::put("{$destination}.txt", $extracted);
                    }
                }
            }
        }

        if ($project->floor === 2) {
            $projectLogo = trim((string) ($project->stack_config_json['brand_logo_path'] ?? ''));
            $hasLogoInWorkspace = collect(File::files($attachmentsDir))
                ->contains(fn($f): bool => str_starts_with(strtolower($f->getFilename()), 'brand-logo.'));
            if (!$hasLogoInWorkspace && $projectLogo !== '' && is_file($projectLogo)) {
                $ext = strtolower(pathinfo($projectLogo, PATHINFO_EXTENSION) ?: 'png');
                File::copy($projectLogo, "{$attachmentsDir}/brand-logo.{$ext}");
            }
        }
    }

    public function buildPrompt(Project $project, ProjectTask $task, string $workspacePath): string
    {
        $employee = $task->employee;
        $checklist = collect($employee?->checklist_json ?? [])
            ->map(fn(string $item): string => "- {$item}")
            ->implode("\n");

        $stackConfig = $project->stack_config_json ?? [];
        $stack = json_encode($stackConfig, JSON_UNESCAPED_SLASHES);
        $dbEngine = (string) ($stackConfig['database'] ?? 'sqlite');
        $dbLabel = match ($dbEngine) {
            'mysql' => 'MySQL',
            'mariadb' => 'MariaDB',
            'postgresql' => 'PostgreSQL',
            'firebase' => 'Firebase (Firestore / Auth / Storage)',
            'supabase' => 'Supabase (PostgreSQL + Auth + Storage)',
            'firebase_supabase' => 'Firebase / Supabase (BaaS)',
            'local_device' => 'Apps Offline — Simpan di Memori HP (SQLite Lokal / Hive / AsyncStorage)',
            'none' => 'Tanpa Database (Lokal / Statis)',
            default => 'SQLite (Siap Jalan Lokal)',
        };

        $ownerName = $this->resolveOwnerName();
        $resumeContinuitySection = $this->buildTaskResumeContinuitySection($task);
        $toolsDir = storage_path('kantor-ai/tools');
        $empSlug = $employee?->slug ?? '';

        $attachmentList = $project->artifacts
            ->whereIn('type', [ArtifactType::BriefAttachment, ArtifactType::RevisionAttachment])
            ->map(function (TaskArtifact $a) use ($workspacePath): string {
                $tag = $a->type === ArtifactType::RevisionAttachment ? '[Lampiran Revisi] ' : '';
                $line = "- {$tag}docs/client-attachments/{$a->title} ({$a->summary})";
                if (File::exists("{$workspacePath}/docs/client-attachments/{$a->title}.txt")) {
                    $line .= "\n  -> Teks terekstrak siap baca: docs/client-attachments/{$a->title}.txt";
                }

                return $line;
            })
            ->implode("\n");

        $revisionHistory = $project->revisions
            ->map(fn($rev): string => "- Revisi #{$rev->revision_number} ({$rev->target_employee_slug}): {$rev->instructions}")
            ->implode("\n");

        if ($project->floor === 2) {
            return $this->buildUgcPrompt(
                $project,
                $task,
                $workspacePath,
                $checklist,
                $attachmentList,
                $revisionHistory,
                $resumeContinuitySection,
                $ownerName
            );
        }

        $hasOwnPriorAuditReport = match ($empSlug) {
            'qa' => File::exists("{$workspacePath}/docs/QA_REPORT.md"),
            'security' => File::exists("{$workspacePath}/docs/AUDIT_REPORT.md"),
            default => false,
        };
        $isScopedReauditTask = $task->stage === 'auditing'
            && in_array($empSlug, ['qa', 'security'], true)
            && (
                str_contains((string) $task->title, 'Pasca-Fix')
                || str_starts_with((string) $task->title, 'Revisi Klien')
                || $hasOwnPriorAuditReport
            );

        if ($task->stage === 'revision' || $isScopedReauditTask) {
            $empName = $employee?->name ?? 'Karyawan AI';
            $empTitle = $employee?->title ?? 'Spesialis';
            $taskMetaText = $task->title . "\n" . $task->instructions;
            $isAutoFixTask = str_starts_with((string) $task->title, 'Auto-Fix Temuan');
            $isAuditFixRevision = $isAutoFixTask || $isScopedReauditTask || (bool) preg_match(
                '/audit_report|qa_report|audit_findings|\b(?:aud|sec|qa)-\d+\b|temuan audit|audit ulang|verifikasi ulang|auto-fix|\bikram\b|\badi\b|\bowasp\b/i',
                $taskMetaText
            );
            $targetFiles = self::extractTargetFilesFromText((string) $task->instructions);

            $targetFilesSection = match (true) {
                $targetFiles !== [] && ($isAutoFixTask || !$isScopedReauditTask) => "## TARGET FILE WAJIB FOKUS (PRIORITAS UTAMA + CEK DEPENDENSI TERKAIT)\n"
                    . collect($targetFiles)->map(fn(string $f): string => "- `{$f}`")->implode("\n")
                    . "\n- Prioritaskan memperbaiki seluruh file di daftar atas secara tuntas, **DAN WAJIB cek file layout, router, komponen, token desain, API/service, CSS, serta detail kecil di modul sekitar yang terhubung** agar konsisten 100% dan bebas regresi.",
                default => null,
            };

            $auditExecutionNote = null;
            if ($isAuditFixRevision || in_array($empSlug, ['qa', 'security'], true)) {
                $reportInstruction = $targetFiles !== []
                    ? '- Detail temuan, file target, dan langkah `Fix wajib` sudah disediakan di bawah — periksa juga komponen/layout/route terkait agar perbaikan menyeluruh hingga detail kecilnya selaras di seluruh proyek.'
                    : '- Buka `docs/audit_findings.json` / `docs/AUDIT_REPORT.md` untuk membaca seluruh item berstatus `open` pada ranah Anda (`' . ($empSlug ?: 'terkait') . '`), lalu periksa file sumber terkait dan dependensinya secara menyeluruh.';

                $gamePreset = (string) ($project->stack_config_json['preset'] ?? '');
                $isMobileTargetOrGame = in_array($project->target_type, [ProjectTargetType::FullstackWebMobile, ProjectTargetType::MobileOnly], true)
                    || ($project->target_type === ProjectTargetType::Game && in_array($gamePreset, ['flutter_flame', 'flutter_flame_api', 'web_flutter_game'], true));
                $hasMobileApp = $isMobileTargetOrGame
                    && (File::isDirectory("{$workspacePath}/mobile-app/lib") || File::isDirectory("{$workspacePath}/lib"));
                $mobileScreenCount = count(glob("{$workspacePath}/docs/audit-ui/mobile-app-*.png") ?: []);
                $missingMobileVisualAuditNote = ($hasMobileApp && $mobileScreenCount < 3)
                    ? "\n- **WAJIB SEIMBANG MOBILE + WEB + ADMIN (LAYAR DALAM MOBILE BELUM DIAUDIT VISUAL!):** Mobile App, Web Utama, dan Web Admin **SAMA-SAMA PENTING & HARUS SAMA-SAMA SEMPURNA**! Audit sebelumnya sudah memotret Web & Web Admin, tetapi di sisi Mobile baru memotret `LoginScreen`. **SEKARANG WAJIB** juga hidupkan API Server + Flutter Web Simulator (`?api_base_url=http://127.0.0.1:<port>`), aktifkan `flt-semantics-placeholder` di Chrome CDP, **LOGIN ke SEMUA peran pengguna sesuai PRD/Brief**, potret **minimal 4–6 layar dalam Mobile App (`docs/audit-ui/mobile-app-01-*.png`..`06-*.png`)** di `390x844` & `844x390`, inspeksi seluruh PNG via `read_file`, lalu audit tegas UI/UX Mobile pada bab `## Audit Visual Aplikasi Mobile` di `docs/UIUX_AUDIT_REPORT.md` berdampingan dengan verifikasi perbaikan Web/Admin!"
                    : '';

                $auditExecutionNote = match (true) {
                    in_array($empSlug, ['pm', 'backend', 'mobile', 'uiux'], true) => "## WAJIB EKSEKUSI PERBAIKAN MENYELURUH & ANTI-NYICIL (SELESAIKAN 100% POIN 1..N SEKALIGUS!)\n{$reportInstruction}\n- **⛔ DILARANG MENYICIL / ANTI PING-PONG:** Wajib tuntaskan **100% seluruh poin revisi `1..N` dari {$ownerName} + SEMUA temuan audit `open` (baik dari Adi maupun Ikram)** sekaligus dalam **1 siklus kerja ini** — DILARANG menyisakan 1 poin pun! Sapu juga layar/komponen terkait (padding, border, radius, ikon SVG, wrap teks, kontras, state error/loading/empty, & responsivitas `390px`/`1024px`/`1440px`), build ulang aset produksi, & pastikan seluruh test terkait lulus tanpa merusak fitur stabil.",
                    $empSlug === 'security' => "## WAJIB AUDIT KEAMANAN MENYELURUH & ANTI-ECERAN (SELURUH PROYEK + ITEM OPEN • DILARANG EDIT KODE SUMBER!)\n- **DILARANG KERAS MENGEDIT KODE SUMBER PROYEK (`app/`, `resources/`, `routes/`, `database/`, `mobile-app/`, `src/`)!** Jobdesk Ikram hanya mengaudit & melaporkan ke `Alif`/`Iwar`/`Winda` lewat `docs/AUDIT_REPORT.md` & `docs/audit_findings.json`!\n- **⛔ ANTI AUDIT ECERAN SATU-SATU:** Jalankan `php {$toolsDir}/audit_security_fast.php --workspace .` (<1 detik), periksa **SEMUA temuan `open`** SEKALIGUS sapu habis **SELURUH file Controller, FormRequest, Policy, Service, Route, Auth/RBAC, Upload/SQL/XSS, Mobile `ApiClient`/`TokenStore`/catch error, & `storage/logs/laravel.log`** — **WAJIB tulis SEMUA temuan `1..N` sekaligus dalam 1 laporan lengkap (DILARANG berhenti di 1-2 temuan saja lalu mencicil sisanya di putaran berikut!)**.\n- Perbarui `status: \"fixed\"` hanya bagi temuan yang benar-benar terbukti beres pada `docs/audit_findings.json` & laporkan di `docs/AUDIT_REPORT.md` (bila masih ada celah/bug sekecil apa pun yang berdampak, wajib status `open` + isi `file`, `description`, & `fix` yang eksak). Akhiri dengan baris eksak `VERDICT: PASS` atau `VERDICT: FAIL`.",
                    $empSlug === 'qa' => "## WAJIB AUDIT QA & UI/UX MENYELURUH KE DETAIL KECIL & ANTI-ECERAN (SELURUH PROYEK + REVISI + ITEM OPEN • DILARANG EDIT KODE SUMBER!)\n- **DILARANG KERAS MENGEDIT KODE SUMBER PROYEK (`app/`, `resources/`, `routes/`, `database/`, `mobile-app/`, `src/`)!** Jobdesk Adi hanya mengaudit & menugaskan perbaikan ke `Alif`/`Iwar`/`Winda`/`Iyan`!\n- **⛔ ANTI AUDIT ECERAN SATU-SATU (SEKALIGUS TUNTAS):** Buka `docs/audit_findings.json`, `docs/CLIENT_BRIEF_LOCK.json`, `docs/PRD.md`, `docs/client-attachments/*`, serta `CATATAN REVISI KLIEN` terbaru (**MENGALAHKAN BRIEF & PRD AWAL**), lalu **periksa SELURUH halaman, tab, modal, form, dan layar Mobile sampai tuntas dari awal hingga akhir, dan tulis SEMUA temuan `1..N` sekaligus dalam 1 laporan lengkap — DILARANG berhenti di 1-2 temuan saja!**\n- **WAJIB JALANKAN AUDIT OTOMATIS TERBARU DI RUN INI:** Jalankan `node {$toolsDir}/audit_ui_fast.mjs --workspace .` (untuk proyek Web/Hybrid) dan `node {$toolsDir}/audit_mobile_fast.mjs --workspace .` + `--target mobile` (untuk proyek Mobile/Game Flutter) agar **SELURUH route publik, `/admin/*` login, header Safari/CSP HTTP, tab Mobile, scene Game, & resolusi `1440px`/`1024px`/`390px`/`844x390` dipotret ulang & diukur secara faktual tanpa skor palsu**.{$missingMobileVisualAuditNote}\n- **INSPEKSI VISUAL KE DETAIL KECIL (WAJIB `read_file` SEMUA PNG TERBARU DALAM BATCH 4–6 FILE PER TURN — JANGAN TERTIPU `auto_visual_score: 100`!):** Periksa **SETIAP halaman/tab/step/modal** secara teliti: tombol pendek patah baris, teks/badge/kode transaksi terpotong (`...`), kebocoran string debug internal, duplikasi judul kartu/testimoni, ikon SVG vs emoji/stiker berbingkai putih, palet AI-slop ungu-pink yang tidak diminta, grafik `<div>` palsu, ketebalan border & konsistensi kartu antarhalaman, padding/alignment yang meleset, tabel/form yang mepet di `390px`, overlay menumpuk, `Step 1 -> Step 2 -> Step 3` multi-step form, layar empty/loading/error state, audio & kontrol Game, `storage/logs/laravel.log`, serta test E2E nyata!\n- **TOLAK (`VERDICT: FAIL`) jika masih ada cacat objektif, AI slop, regresi, atau fitur brief/revisi yang belum 100% di bagian mana pun proyek** — catat spesifik ke `docs/audit_findings.json` (`1 temuan = 1 masalah` lengkap `owner` `Winda`/`Iwar`/`Alif`/`Iyan`, path `file`, letak detail, dan `fix` langkah teknis langsung eksekusi), dan ubah `status: \"fixed\"` hanya jika terverifikasi langsung.\n- Perbarui **KEDUA** file `docs/QA_REPORT.md` **dan** `docs/UIUX_AUDIT_REPORT.md` dengan cakupan menyeluruh seluruh modul & detail kecil yang dicek (**JANGAN menghapus/memangkas bab `## Audit Visual Aplikasi Mobile` atau evaluasi Web Admin yang sudah ada!**) serta akhiri masing-masing dengan baris eksak `VERDICT: PASS` atau `VERDICT: FAIL`.",
                    default => null,
                };
            }

            $needsDesignCraft = !$isAutoFixTask && !$isScopedReauditTask && (bool) preg_match(
                '/ui\s*\/?\s*ux|ui|ux|tampilan|desain|design|layout|rapi|cantik|bagus|senada|selaras|seragam|samakan|tab|menu|halaman|laman|kartu|card|modal|form|qa-\d+/i',
                $taskMetaText
            );

            $designCraftRule = ($needsDesignCraft && in_array($empSlug, ['uiux', 'mobile', 'backend', 'qa'], true))
                ? "## STANDAR KUALITAS PRINCIPAL CRAFT (DILARANG REVISI ASAL JADI / MINIMALIS MURAHAN)\n"
                . "- Meski scope file terfokus, **kualitas visual & UX di halaman yang direvisi WAJIB kelas produk komersial / game studio papan atas (sesuai genre proyek)**: JANGAN hanya menukar 1 widget secara minimalis/polos.\n"
                . "- **Konsistensi Antar-Halaman (Wajib Cek Pembanding):** Baca layar/halaman referensi yang disebut serta `docs/design-tokens.json` / app shell utama agar warna header, ketebalan divider, padding, radius kartu, tipografi, indikator aktif, dan badge proporsional 100% menyatu.\n"
                . '- **Proporsi, Kedalaman Visual & Empty/Loaded State:** Pastikan tidak ada area kosong timpang, gunakan kontras/surface layering rapi, search/filter bar lega tidak menempel sempit, dan pastikan empty-state tampil estetik terstruktur (ilustrasi + kartu informasi/aksi ringkas yang membantu) bukan sekadar teks polos di tengah ruang kosong.'
                : null;

            $hasImageAttachments = $attachmentList !== '';
            $briefContext = !$isAutoFixTask ? mb_substr(trim((string) $project->brief), 0, 1500) : '';
            $scopedSkillLine = match (true) {
                $empSlug === 'security' => 'Baca `.gemini/skills/kantor-security-reliability/SKILL.md`, `docs/PRD.md`, & `docs/AUDIT_REPORT.md` agar perbaikan/audit tepat sasaran.',
                in_array($empSlug, ['uiux', 'backend', 'mobile', 'qa'], true) => 'Baca `.gemini/skills/kantor-ui-craft/SKILL.md`, referensi Anti-Slop pada skill domain terkait (`.gemini/skills/kantor-web-craft/references/ANTI_SLOP_AND_PATTERNS.md`, `.gemini/skills/kantor-mobile-craft/references/FLUTTER_AGENCY_PATTERNS.md`, atau `.gemini/skills/kantor-game-studio/references/GAME_ENGINES_AND_JUICE.md`), `.gemini/skills/kantor-security-reliability/SKILL.md`, serta `docs/PRD.md` / `docs/UI_UX_SPEC.md`.',
                default => null,
            };

            $ruleZeroFloor1Rev = "## ATURAN #0 (PRIORITAS TERTINGGI MUTLAK): KEPATUHAN REVISI MANUAL {$ownerName}, BRIEF & LAMPIRAN REFERENSI\n"
                . "- **HIERARKI KEBENARAN TERTINGGI:** `1. Catatan Revisi Manual {$ownerName} (terbaru) > 2. Lampiran Referensi (docs/client-attachments/*) & Brief {$ownerName} > 3. docs/CLIENT_BRIEF_LOCK.json & docs/PRD.md > 4. Standar Default Skill`.\n"
                . "- Jika revisi menambah fitur baru yang belum ada di `docs/PRD.md` awal, menghapus/menonaktifkan fitur, atau mengubah desain/alur, **WAJIB ikuti 100% instruksi Revisi {$ownerName}** tanpa membantah dan tanpa memulihkan fitur yang diminta dihapus! Perbarui `docs/PRD.md` / `docs/CLIENT_BRIEF_LOCK.json` bila ada perubahan fitur penting.\n"
                . '- **HEMAT TOKEN INTERNAL TOOLING (TANPA MENGURANGI KETELITIAN AUDIT):** **DILARANG** membuang token membaca kode sumber internal di `$KANTOR_TOOLS_DIR` (`audit_ui_fast.mjs`, `audit_mobile_fast.mjs`, `audit_security_fast.php`, dll.) — langsung jalankan perintah CLI-nya dan periksa teliti JSON output serta seluruh screenshot PNG-nya!';

            return implode("\n\n", array_filter([
                "# PERAN ANDA: {$empName} ({$empTitle})",
                $ruleZeroFloor1Rev,
                $resumeContinuitySection,
                "## ATURAN REVISI KONTEKSTUAL & AUDIT MENYELURUH (OTOMASI + INSPEKSI MENDALAM, NOL SKIP & JAGA KUALITAS DETAIL!)\n- Pahami **maksud inti permintaan revisi {$ownerName} secara teliti** — tingkatkan kualitas UI/UX, responsivitas, aset visual, logika, & detail kecilnya hingga 100% standar rilis agensi top-tier, bukan tambalan minimalis!\n- Pertahankan fitur lain yang sudah berjalan baik (**anti merusak fitur stabil**), sekaligus **cek komponen bersama, layout, CSS/token tema, navigasi, & halaman/layar yang berdekatan** agar seluruh aplikasi tetap seragam dan bebas regresi hingga detail terkecil.\n"
                . ($scopedSkillLine ? "- {$scopedSkillLine}\n" : '')
                . ($hasImageAttachments ? "- **WAJIB BACA REFERENSI & LAMPIRAN KLIEN (`read_file`):** Periksa seluruh file/gambar/dokumen pada `docs/client-attachments/` agar revisi 100% setia mengikuti brief & referensi!\n" : '')
                . "- Jika menjalankan Flutter test, WAJIB sertakan `--timeout 30s` dan gunakan `tester.pump(...)` alih-alih `pumpAndSettle()` bila ada animasi/timer berulang.\n- Jika menyentuh file Web (`Blade`/`CSS`/`JS`/`TSX`) pada proyek Vite/Laravel/React, WAJIB jalankan `npm run build`; jika menyentuh Flutter, perbarui `flutter build web --release --no-web-resources-cdn` (jangan pakai CDN gstatic agar tidak hang di Safari/offline preview).\n- Khusus **Adi (QA)** & **Ikram (Security)**: saat mengaudit hasil revisi, **DILARANG mengaudit separuh-separuh**! WAJIB lakukan audit **MENYELURUH ke seluruh proyek sampai detail kecil** (jalankan ulang `audit_ui_fast.mjs` + `audit_mobile_fast.mjs` + `audit_security_fast.php`, cek SEMUA route Web, `/admin/*` login, semua layar & Step form Mobile, detail spasi/ikon/wrap/kontras/border/error-handling, & `laravel.log` 0 error 500) supaya **0 komponen terlewat & 0 klaim PASS palsu**!",
                $designCraftRule,
                $targetFilesSection,
                $auditExecutionNote,
                "## KONTEKS PROYEK & SKOP REVISI\n- Nama Proyek: {$project->name}\n- Target Platform: {$project->target_type->value}\n- Workspace Path: {$workspacePath}\n- Tugas Revisi: {$task->title}"
                . ($briefContext !== '' ? "\n- Ringkasan Brief Klien: {$briefContext}" : ''),
                "## INSTRUKSI REVISI KLIEN SAAT INI ({$ownerName})\n{$task->instructions}",
                $revisionHistory !== '' ? "## CATATAN REVISI KLIEN\n{$revisionHistory}" : null,
                $attachmentList !== '' ? "## FILE REFERENSI & LAMPIRAN KLIEN\n{$attachmentList}" : null,
                app(TeamCollaborationService::class)->buildCollaborationPromptSection($project, $task, $workspacePath),
            ]));
        }

        $briefExplicitlyRequestsWeb = (bool) preg_match(
            '/\b(?:web\s*admin|admin\s*web|dashboard\s*web|portal\s*web|halaman\s*web|website\s*admin|backend\s*web|web\s*panel)\b/i',
            (string) $project->brief . ' ' . $task->instructions
        );
        $isStrictMobileOnly = $project->target_type === ProjectTargetType::MobileOnly && !$briefExplicitlyRequestsWeb;

        $isOfflineDeviceMobile = $isStrictMobileOnly && (in_array($dbEngine, ['none', 'local_device'], true) || in_array((string) ($stackConfig['preset'] ?? ''), ['flutter_only', 'expo_only'], true));

        $platformScopeNote = match (true) {
            $isStrictMobileOnly && $employee?->slug === 'backend' => "## FOKUS KHUSUS MOBILE-ONLY BACKEND (JSON API SAJA — DILARANG BUILD WEB ADMIN!)\nTarget proyek adalah **Mobile App Only (`mobile_only`)** dengan database **{$dbLabel}** dan stack **{$stack}**.\n- Bangun **HANYA Database ({$dbLabel}) & JSON REST API (`/api/v1/...`)** di subfolder `backend-api/` beserta migration, seeder (data unik bervariasi — **dilarang** copy-paste koordinat/row identik!), & PHPUnit API tests (happy path, 401/403 anti-IDOR, 422, concurrency).\n- Dokumentasikan seluruh endpoint JSON di `docs/API_CONTRACT.md` agar **Iwar** mengonsumsi API tersebut.\n- **DILARANG KERAS** membuat **Admin Web Portal, Web Frontend, Blade view dashboard, Inertia/React/Vue web UI, atau menjalankan Vite/Tailwind (`npm run build`)**! Tugas Anda murni JSON REST API — {$ownerName} memilih `Mobile App Only` dan TIDAK meminta web admin di brief.",
            $isStrictMobileOnly => "## ATURAN KETAT PLATFORM TARGET (`mobile_only` — TANPA WEB ADMIN / WEBSITE!)\n{$ownerName} memilih **Mobile App Only** dan **TIDAK meminta portal web/admin web di brief**.\n"
                . ($isOfflineDeviceMobile
                    ? "- Mode proyek ini adalah **Apps Offline (Memori HP Lokal: {$dbLabel})**: JANGAN membuat folder server `backend-api/` atau API login server! Simpan seluruh data, skor, atau progres langsung di memori HP (`sqflite` / `Hive` / `shared_preferences` / `AsyncStorage`).\n"
                    : "- Jika stage backend aktif, hanya gunakan JSON REST API murni (`/api/v1/...` di `backend-api/`).\n")
                . "- **Iyan / Winda / Iwar / Adi / Ikram WAJIB** merancang, mendesain, menguji, dan mengaudit **100% Aplikasi Mobile (`Flutter` / `Expo`)**.\n- **DILARANG KERAS** merencanakan, mendesain layar Desktop Web, membangun **Portal Web Admin / Dashboard Browser / Vite + Tailwind UI**, atau menuntut `audit_ui_fast.mjs` web!\n- Khusus **Adi (QA)**: tolak (`VERDICT: FAIL`) jika ditemukan Admin Web Portal atau halaman browser Vite/Tailwind yang tidak diminta di brief!",
            $project->target_type === ProjectTargetType::WebFrontendOnly => "## ATURAN KETAT PLATFORM TARGET (`web_frontend_only` — WEBSITE ONLY / FRONTEND SAJA)\n{$ownerName} memilih **Website Only (Landing / Frontend Saja)**. Fokus 100% membangun **Website Frontend / Landing Page / Katalog Publik** berdesain mewah tanpa membuat Web Admin Panel terpisah maupun aplikasi Flutter/Expo Mobile (kecuali diminta eksplisit di brief).",
            $project->target_type === ProjectTargetType::WebOnly => "## ATURAN KETAT PLATFORM TARGET (`web_only` — WEBSITE FRONTEND & ADMIN)\n{$ownerName} memilih **Website (Frontend & Admin)**. Fokus 100% Website (Halaman Publik Frontend + Portal Web Admin) beserta REST/Web endpoint-nya; jangan membuat project Flutter/Expo Mobile kecuali diminta eksplisit di brief.",
            $project->target_type === ProjectTargetType::Game => "## ATURAN KETAT STUDIO GAME INTERAKTIF 2D / 3D (`game` — {$stack} • DB: {$dbLabel})\n{$ownerName} menugaskan pembuatan **Game Interaktif 2D/3D** berstandar studio game profesional (Supercell / itch.io Featured / Steam Indie Polish):\n"
                . (in_array($dbEngine, ['none', 'local_device'], true) && !$briefExplicitlyRequestsWeb
                    ? "- **MODE GAME OFFLINE / MEMORI PERANGKAT (TANPA WEB ADMIN!):** Seluruh progress level, unlock karakter/skin, inventory, koin, & high score WAJIB tersimpan lokal offline di perangkat (`sqflite` / `Hive` / `shared_preferences` untuk HP, atau `localStorage` / `IndexedDB` untuk game web) **TANPA membangun Web Admin Panel maupun memaksa login server**!\n"
                    : "- **MODE GAME ONLINE / DATABASE PEMAIN (`{$dbLabel}`):** Sediakan autentikasi akun user/pemain (Register/Login/Profil), save progress & koin/item ke database, online global leaderboard, serta endpoint/panel kelola sesuai pilihan stack & database (`{$dbLabel}`).\n")
                . "- **Engine Game Nyata & Gameplay 60fps:** Wajib memakai engine game sejati (`Phaser 3` / `Three.js` / `Flutter Flame` — dilarang platformer `CustomPainter`/`fillRect` kotak polos!), memiliki Title Screen sinematik, tombol `Mulai Main` / `Cara Bermain`, HUD berkontras tinggi (Skor, Level/Wave, HP/Timer, Tombol Mute Audio & Pause), layar `Pause`, `Game Over`, & `Victory` dengan High Score Leaderboard.\n"
                . "- **Kontrol Ganda Desktop & Mobile Touch:** Wajib mendukung Keyboard/Mouse (`WASD` / Arrow / Space / Klik) **SEKALIGUS** kontrol sentuh/D-pad responsif di layar HP (`390x844` & `844x390` tanpa scroll liar), dilengkapi camera lerp, coyote time, & hit-stop.\n"
                . '- **Visual & Audio Nyata:** Dilarang kotak primitif polos kaku; gunakan sprite/tekstur/partikel/lighting kaya, dan bangkitkan audio BGM + SFX nyata via `python3 ' . $toolsDir . '/generate_game_audio.py --out public/audio` (atau `assets/audio` untuk Flutter) dengan pemutaran setelah interaksi klik pertama agar bebas blokir autoplay browser.',
            default => null,
        };

        $inlineWindaDocs = '';
        if ($empSlug === 'uiux') {
            $briefLockPath = "{$workspacePath}/docs/CLIENT_BRIEF_LOCK.json";
            $prdPath = "{$workspacePath}/docs/PRD.md";
            $inlineParts = [];
            if (File::isFile($briefLockPath)) {
                $inlineParts[] = "### Kontrak `docs/CLIENT_BRIEF_LOCK.json` (Disematkan Langsung):\n```json\n" . mb_substr(trim((string) File::get($briefLockPath)), 0, 6000) . "\n```";
            }
            if (File::isFile($prdPath)) {
                $rawPrd = trim((string) File::get($prdPath));
                $prdNote = mb_strlen($rawPrd) > 18000 ? "\n*(Dipotong pada 18.000 karakter pertama — baca lanjutan `docs/PRD.md` via `read_file` agar 0 detail terlewat!)*" : '';
                $inlineParts[] = "### Spesifikasi `docs/PRD.md` (Disematkan Langsung untuk Start Cepat):\n" . mb_substr($rawPrd, 0, 18000) . $prdNote;
            }
            if ($inlineParts !== []) {
                $inlineWindaDocs = "## KONTEKS PRD & BRIEF LOCK SIAP PAKAI (HEAD-START INSTAN + TETAP TELITI CEK LAMPIRAN!)\n" . implode("\n\n", $inlineParts);
            }
        }

        $initialCraftGate = match ($employee?->slug) {
            'pm' => "## STANDAR PERENCANAAN PERUSAHAAN BESAR (LENGKAP 100%, TAJAM & TANPA BASA-BASI!)\n"
                . "- **Kelengkapan Sistem & Fitur 100% (Zero Filler Prose):** Petakan 100% poin `Brief {$ownerName}` dan `docs/client-attachments/*` (seluruh role pengguna, modul utama, CRUD/admin bila sesuai platform, alur status transaksi, validasi, empty/error state, & edge cases) ke `docs/PRD.md` secara padat, terstruktur dengan tabel/bullet teknis yang jernih, tanpa bertele-tele esei panjang namun **0 fitur terlewat dan DILARANG menyingkat dengan `\"dll.\"` / `TBD`**!\n"
                . "- **Visual Asset & Reference Fidelity:** Daftar seluruh aset PNG raster yang wajib di-generate **`Winda`** via `image-generator` (6–12+ aset kaya: hero, foto produk/toko/dunia nyata, ikon transparan, avatar, empty state — BUKAN cuma 5 ikon kecil!) serta tangkap **visual language** dari gambar di `docs/client-attachments/*`.\n"
                . "- **Security, Concurrency & Anti-Clone Seeder:** Wajibkan arsitektur `Service + FormRequest + Policy`, `DB::transaction + lockForUpdate()`, idempotency key, & data seeder realistis yang bervariasi unik di tiap baris (**DILARANG** mencantumkan istilah teknis internal seperti mode mock/adapter di antarmuka pengguna!).\n"
                . '- **Interactive E2E Verification Plan:** Sertakan pengujian tombol CTA utama (`Daftar/Login/Transaksi Utama`) terhadap API/backend asli.',
            'uiux' => "## KEBEBASAN KREATIF, ANTI-SLOP AGENCY CRAFT & PARALLEL ASSET SPEED (>= 95% ANTI WIREFRAME!)\n"
                . "- **Adopsi Visual Language Referensi (`docs/client-attachments/*`) & Kelas Produk Global (`Stripe / Linear / Airbnb / Gojek / Supercell`):** Panggil `read_file` pada seluruh gambar/file di `docs/client-attachments/*` dan referensi Anti-Slop skill domain! Gunakan *layered elevation* (kartu putih/surface bersih bershadow lembut tanpa border wireframe `1px` kaku di setiap kotak), **DILARANG memakai gradien AI-slop ungu-pink neon yang tidak diminta**, **DILARANG pola 3-kartu emoji generik**, gunakan grid Bento/simetris penuh, dan densitas informatif di semua layar dalam (**ZERO layar `> 40%` putih kosong**!).\n"
                . "- **Spesifikasi Padat & Actionable:** Susun `docs/UI_UX_SPEC.md` secara terstruktur, tajam, dan lengkap mencakup seluruh layar, komponen, token, dan state (tanpa paragraf basa-basi berulang), serta tulis `docs/design-tokens.json`.\n"
                . '- **⚡ PARALLEL IMAGE GENERATION (6–12+ PNG Sekaligus & Dual Branding):** Panggil `image-generator` / `generate_image` untuk **SELURUH aset gambar secara PARALEL dalam 1 giliran (single parallel turn)** (hero penuh, foto/artwork item nyata, ikon/stiker berlatar bersih, avatar, dual SVG logo `brand-logo.svg` & `brand-logo-light.svg`, & `ic_launcher.png` 100% full canvas) sehingga cepat sekaligus kaya visual di `390px`/`1024px`/`1440px`/`844x390`.',
            'backend' => "## SELF-QA WAJIB SEBELUM HANDOFF (FITUR 100%, SECURITY KERAS & ANTI-SLOP AGENCY CRAFT!)\n"
                . "- **Arsitektur & Keamanan Produksi:** Terapkan `Service + FormRequest + Policy` (anti-IDOR), `DB::transaction + lockForUpdate()`, validasi MIME/re-encode upload, CSV formula neutralization, paginasi + index DB, serta `CACHE_STORE=file` + WAL SQLite tanpa error di `storage/logs/laravel.log`.\n"
                . "- **Zero AI Slop & Zero Debug Leak:** **DILARANG** merender string debug/arsitektur internal di UI, **DILARANG** membuat grafik batang `<div>` statis palsu (wajib SVG chart terukur / Chart.js / Recharts dari data nyata), **DILARANG** kotak abu-abu pengganti peta (wajib Leaflet / MapLibre street tiles nyata bila ada peta), gunakan `tabular-nums`, pastikan data seeder unik bervariasi (minimal 3 kartu/ulasan berbeda tanpa judul duplikat), `<title>` & `APP_NAME` sesuai brand resmi, `focus-visible` ring aktif, dan seluruh `<select>` memakai custom chevron SVG.\n"
                . ($isStrictMobileOnly
                    ? "- Jalankan `./vendor/bin/pint --test`, `php {$toolsDir}/audit_security_fast.php --workspace .`, & `php artisan test` hingga 100% pass sebelum handoff."
                    : "- **WAJIB SELF-AUDIT VISUAL WEB + ADMIN LOGIN + KOMPATIBILITAS SAFARI & IFRAME PREVIEW (>= 95%):** Wajib izinkan preview iframe lokal, anti cache logo lintas proyek, & Safari HTTP (`frameAncestors: [\"'self'\", 'http://localhost:*', 'http://127.0.0.1:*']`, `xFrameOptions: false`, `upgradeInsecureRequests: null` + `hsts: false` saat HTTP lokal, `Cache-Control: no-store` / `maxAge: 0` untuk `express.static` lokal serta query `?v=<slug-proyek>` pada `brand-logo*.svg`), wajib jalankan `npm run build`, jalankan `node {$toolsDir}/audit_ui_fast.mjs --workspace .` (pastikan `/admin/*` & portal user terekam dalam kondisi LOGIN, bukan redirect `/login`!), lalu **WAJIB `read_file` SEMUA PNG (dalam batch 4–6 gambar)** & cek detail kecilnya. **JANGAN tertipu `auto_visual_score: 100`**: jika masih terasa kotak-garis wireframe, ada teks terpotong, atau halaman Admin tampak mentah, **poles dulu sampai kelas startup top-tier**, jalankan `audit_security_fast.php`, `./vendor/bin/pint --test`, & `php artisan test` hingga **100% pass**!"),
            'mobile' => "## BATAS JOBDESK & SELF-QA WAJIB MOBILE APP ENGINEER (IWAR)\n"
                . "- Fokus membangun aplikasi mobile (`Flutter` / `Expo`) di luar folder `backend-api/`. Jika proyek punya `docs/API_CONTRACT.md` / `backend-api/` dari **Alif**, konsumsi REST API tersebut 100% (zero endpoint PRD yang ditinggalkan!); jika standalone (`flutter_only` / `expo_only` / `database: none`), simpan data lokal SQLite/shared storage secara penuh.\n"
                . "- **KONEKSI API DINAMIS (`kantor-config.json`) & ANTI SILENT-FREEZE:** Pada `AppConfig.apiBaseUrl` untuk `kIsWeb`, baca `Uri.base.queryParameters['api_base_url']` atau muat `./kantor-config.json` secara dinamis saat startup (fallback `String.fromEnvironment('API_BASE_URL')`); **JANGAN pernah memaksa port `:8000`** saat `Uri.base.port` bukan port backend proyek!, izinkan `http://` lokal (`127.0.0.1`, `localhost`, `10.0.2.2`, `192.168.*`), simpan token aman di `flutter_secure_storage`, dan pada setiap submit form/tombol API tangkap **semua error (`on ApiException` DAN general `catch (e)`)** menjadi banner error terlihat.\n"
                . "- **UI MOBILE NATIVE >= 95% (ANTI WIREFRAME, REAL MAP TILES & ANTI TEKS TERPOTONG):** Gunakan kanvas halus dengan **kartu borderless bershadow lembut**, gunakan `flutter_map` street tiles nyata bila fitur memiliki peta lokasi/rute (**DILARANG** kotak abu-abu `CustomPainter` palsu!), pastikan horizontal chip/card rail punya tinggi & padding cukup tanpa memotong teks, tombol berdampingan punya lebar cukup (`maxLines: 1, softWrap: false` / `FittedBox`) agar label pendek tidak pernah patah baris, kode/ID transaksi tampil utuh, ikon PNG memiliki alpha transparan bersih, `padding.bottom >= 28` di atas Bottom Nav Bar, dan **isi bermakna di setiap layar dalam** (zero layar `> 40%` putih kosong!). Bungkus app shell di browser desktop dalam phone canvas `430px–480px` terpusat.\n"
                . "- **GAME ENGINE SEJATI & SPRITE NYATA (KHUSUS TARGET `game`):** Wajib gunakan `Flutter Flame` (bukan form putih kantor atau `CustomPainter` kotak `drawRect`!), lengkapi sprite PNG transparan + camera lerp + coyote time + hit-stop + HUD contrast plates!\n"
                . "- **AUDIO / SOUND NYATA WAJIB HIDUP (ANTI-FREEZE SAFARI WEB):** Jika game/app punya suara/pengaturan volume, **WAJIB** jalankan `python3 {$toolsDir}/generate_game_audio.py --out assets/audio` (daftarkan `assets/audio/` di `pubspec.yaml`), hubungkan `AudioService`, DAN **JANGAN PERNAH men-`await audio.playBgm(...)` sebelum `setState(() => _loading = false)`** (pakai `unawaited` + `.timeout(...)` + pancing BGM saat klik user pertama) agar Safari Web tidak pernah macet di kotak loading!\n"
                . "- **MODULARITAS & UI POLISH:** Pecah file Dart agar bersih (`< 450` baris/file); gunakan matrix grayscale + opacity untuk kartu terkunci (`BlendMode.srcATop` dilarang!); gunakan `OrientationBuilder` untuk portrait & landscape; bundel `.ttf` lokal bila memakai font kustom.\n"
                . "- **WAJIB SELF-QA VISUAL MOBILE SEBELUM HANDOFF (OTOMASI + INSPEKSI LANGSUNG):** Jalankan `flutter analyze && flutter test --no-pub --timeout 30s`, jalankan `flutter build web --release --no-web-resources-cdn`, jalankan `node {$toolsDir}/audit_mobile_fast.mjs --workspace .` (`auto_mobile_score === 100`), **DAN WAJIB jalankan `node {$toolsDir}/audit_ui_fast.mjs --workspace . --target mobile`** + login masuk ke SEMUA tab utama & multi-step form via `flt-semantics-placeholder`, potret `docs/audit-ui/mobile-app-*.png`, lalu **inspeksi visual sendiri lewat `read_file` hingga detail kecilnya** bersama `docs/client-attachments/*`!\n"
                . '- **DILARANG** merusak atau menulis ulang kode server di `backend-api/` milik **Alif**.',
            default => null,
        };

        $domainSkillPath = match ($project->target_type) {
            ProjectTargetType::Game => '.gemini/skills/kantor-game-studio/SKILL.md` beserta `.gemini/skills/kantor-game-studio/references/GAME_ENGINES_AND_JUICE.md',
            ProjectTargetType::MobileOnly => '.gemini/skills/kantor-mobile-craft/SKILL.md` beserta `.gemini/skills/kantor-mobile-craft/references/FLUTTER_AGENCY_PATTERNS.md',
            ProjectTargetType::FullstackWebMobile => '.gemini/skills/kantor-web-craft/SKILL.md` (`references/ANTI_SLOP_AND_PATTERNS.md`) dan `.gemini/skills/kantor-mobile-craft/SKILL.md` (`references/FLUTTER_AGENCY_PATTERNS.md`)',
            default => '.gemini/skills/kantor-web-craft/SKILL.md` beserta `.gemini/skills/kantor-web-craft/references/ANTI_SLOP_AND_PATTERNS.md',
        };

        $skillReferenceNote = match ($employee?->slug) {
            'pm' => "## SKILL & KONTRAK SALING-BACA WAJIB (DILARANG DILEWATI!)\n"
                . "- **WAJIB panggil `read_file`** ke `.gemini/skills/kantor-ui-craft/SKILL.md`, `{$domainSkillPath}`, dan `.gemini/skills/kantor-security-reliability/SKILL.md` agar `docs/PRD.md` sejak awal mewajibkan standar visual flagship anti-slop (Aplikasi, Game, & Web kelas produk mahal siap produksi), daftar aset PNG lengkap + audio nyata, `CACHE_STORE=file` (SQLite WAL), serta kontrak API eksak bagi Winda, Alif, Iwar, Adi, & Ikram.\n"
                . "- **WAJIB TULIS `docs/CLIENT_BRIEF_LOCK.json`:** Buat kontrak terstruktur berisi `brand_name`, `attachments` (daftar path persis di `docs/client-attachments/`), `required_features` (`REQ-01..N` lengkap kriteria terima), `excluded_items` (hal yang eksplisit dilarang user), dan `revisions` (`REV#` jika ada) — seluruh tim & Adi wajib 100% patuh pada kunci brief ini!\n"
                . '- Output wajib Anda (`docs/PRD.md` + `docs/CLIENT_BRIEF_LOCK.json`) adalah kontrak utama yang dibaca oleh seluruh tim berikutnya.',
            'uiux' => "## SKILL & KONTRAK SALING-BACA WAJIB (DILARANG DILEWATI!)\n"
                . "- **WAJIB panggil `read_file`** ke seluruh file `docs/client-attachments/*`, `.gemini/skills/kantor-ui-craft/SKILL.md`, DAN `{$domainSkillPath}` (serta verifikasi penuh `docs/PRD.md` & `docs/CLIENT_BRIEF_LOCK.json`).\n"
                . "- **WAJIB TULIS `docs/design-tokens.json`:** Kontrak token desain tunggal (palette light/dark bebas ungu-pink AI slop, skala tipografi, radius, layered shadow, spacing, motion curve) yang langsung dipakai Alif & Iwar tanpa mengarang warna acak!\n"
                . '- Output wajib Anda (`docs/UI_UX_SPEC.md`, `docs/design-tokens.json`, `public/images/*`, `assets/*` / `mobile-app/assets/*`) wajib berstandar agensi mahal, sinkron 100% dengan PRD & visual language referensi, & siap dieksekusi oleh Alif (Web) serta Iwar (Mobile).',
            'backend', 'mobile' => "## SKILL & KONTRAK SALING-BACA WAJIB (DILARANG DILEWATI!)\n"
                . "- **WAJIB panggil `read_file`** ke `docs/PRD.md`, `docs/CLIENT_BRIEF_LOCK.json` (jika ada), `docs/UI_UX_SPEC.md`, `docs/design-tokens.json` (jika ada), seluruh `docs/client-attachments/*`, `backend-api/routes/api.php` (atau `docs/API_CONTRACT.md`), serta skill `.gemini/skills/kantor-ui-craft/SKILL.md`, `{$domainSkillPath}`, dan `.gemini/skills/kantor-security-reliability/SKILL.md`.\n"
                . "- **ZERO SILENT ERROR DI FORM/TOMBOL:** Di Web maupun Mobile (`Flutter`/`Expo`), setiap submit form wajib menampilkan loading indicator dan menangkap **semua error (`on ApiException` DAN general `catch (e)` / error jaringan/parsing)** menjadi pesan error yang terlihat jelas oleh user!\n"
                . '- Jika sedang revisi, baca `docs/QA_REPORT.md`, `docs/UIUX_AUDIT_REPORT.md`, `docs/AUDIT_REPORT.md`, dan `docs/audit_findings.json` agar tidak mengulang bug/slop yang sama.',
            'qa' => "## SKILL & KONTRAK SALING-BACA WAJIB (DILARANG EDIT KODE SUMBER PROYEK!)\n"
                . "- **BATAS JOBDESK MUTLAK:** Adi adalah Auditor QA/UIUX independen — **DILARANG KERAS mengedit file kode sumber aplikasi** (`app/`, `resources/`, `routes/`, `database/`, `mobile-app/`, `src/`). Tugas Adi hanya audit menyeluruh & menulis temuan untuk `Alif`/`Iwar`/`Winda`/`Iyan`!\n"
                . "- **WAJIB panggil `read_file`** ke `docs/PRD.md`, `docs/CLIENT_BRIEF_LOCK.json` (verifikasi 100% setiap `REQ-*` & `excluded_items`!), `docs/UI_UX_SPEC.md`, `docs/design-tokens.json` (jika ada), `docs/client-attachments/*`, DAN skill `.gemini/skills/kantor-ui-craft/SKILL.md`, `{$domainSkillPath}`, + `.gemini/skills/kantor-security-reliability/SKILL.md` di SETIAP run audit (awal maupun pasca-fix!).\n"
                . '- **Standar Kelulusan Ketat (Zero Objective Defects + 100% Kepatuhan Brief/Revisi + Anti-Slop Agency Quality `>= 9.2/10`):** **DILARANG meluluskan** hanya karena `auto_visual_score: 100` atau cocok dengan `UI_UX_SPEC.md` jika hasil nyatanya masih wireframe kotak-garis `50%`, memakai AI-slop (gradien ungu-pink klise, grafik `<div>` palsu, kotak peta abu-abu, bocoran teks debug internal, judul kartu duplikat), kalah jauh dari gambar referensi `docs/client-attachments/*`, ada fitur `CLIENT_BRIEF_LOCK.json`/PRD/Brief/Revisi setengah jadi, gagal E2E API, atau ada layar dalam kosong `> 40%`!',
            'security' => "## SKILL & KONTRAK SALING-BACA WAJIB (DILARANG EDIT KODE SUMBER PROYEK!)\n"
                . "- **BATAS JOBDESK MUTLAK:** Ikram adalah Auditor Keamanan independen — **DILARANG KERAS mengedit file kode sumber aplikasi** (`app/`, `resources/`, `routes/`, `database/`, `mobile-app/`, `src/`, `.env`). Tugas Ikram hanya membaca/test dan menulis temuan ke `docs/AUDIT_REPORT.md` & `docs/audit_findings.json` (`owner: Alif|Iwar|Winda`) agar diperbaiki engineer terkait!\n"
                . "- **WAJIB panggil `read_file`** ke `docs/PRD.md`, `docs/QA_REPORT.md`, `docs/audit_findings.json`, dan `.gemini/skills/kantor-security-reliability/SKILL.md` sebelum audit.\n"
                . '- **AUDIT KEAMANAN & ARSITEKTUR MENYELURUH (100% TELITI, ZERO MISS):** Jalankan `audit_security_fast.php`, baca langsung Controllers, FormRequests, Policies, Services (`DB::transaction`/`lockForUpdate`/`idempotency`), serializer publik vs privat, sanitasi CSV/Upload/SQL, Flutter `ApiClient`/`TokenStore`/form error handling (`catch (e)`), uji E2E live HTTP API (`register`, `login`, anti-IDOR `403`, concurrency `409`, balance race `422`) & cek `storage/logs/laravel.log`, lalu catat seluruh temuan nyata ke `docs/AUDIT_REPORT.md` + `docs/audit_findings.json` (`VERDICT: FAIL` bila ada temuan Critical/High/reliabilitas serius!).',
            default => null,
        };

        $fastAuditNote = match (true) {
            $employee?->slug === 'qa' && !$isStrictMobileOnly => "## AUDIT UI/UX & MOBILE MENYELURUH (ZERO SHORTCUT & ANTI SKOR KARET!)\n- Jalankan `node {$toolsDir}/audit_ui_fast.mjs --workspace .` agar **SEMUA route Web, link menu, CSS/kontras, bocoran teks debug, judul kartu duplikat, teks terpotong, aset duplikat, emoji UI, Desktop `1440px` & Mobile `390px`** langsung terukur (`auto_visual_score`).\n"
                . ($project->target_type === ProjectTargetType::FullstackWebMobile
                    ? "- **WAJIB SEIMBANG 100% — MOBILE APP, WEB UTAMA, & WEB ADMIN SAMA-SAMA PENTING!** Ketiganya adalah produk inti klien dan **HARUS SAMA-SAMA RAPI & LOLOS AUDIT PENUH** (jangan berat sebelah hanya ke Web/Admin atau mengabaikan layar-dalam Mobile!).\n"
                    . "- Jalankan `node {$toolsDir}/audit_mobile_fast.mjs --workspace .` DAN `node {$toolsDir}/audit_ui_fast.mjs --workspace . --target mobile` untuk verifikasi aset, ikon, & boot Simulator Mobile.\n"
                    . "- **WAJIB SCREENSHOT & AUDIT VISUAL SEMUA LAYAR DALAM MOBILE APP & MULTI-STEP FORM (MINIMAL 5–8 SCREENSHOT `docs/audit-ui/mobile-app-*.png`):** Nyalakan server API + Flutter Web (`?api_base_url=http://127.0.0.1:<apiPort>`), aktifkan Semantics Flutter (`document.querySelector('flt-semantics-placeholder')?.click()`), **LOGIN ke SEMUA peran pengguna sesuai PRD/Brief**, potret Beranda Mobile, **Step 1 + Step 2 + Step 3 multi-step form/wizard** (klik `Lanjutkan`, JANGAN berhenti di Step 1!), layar Detail/Aktivitas, & Profil/Pengaturan di `390x844` + `844x390`! Inspeksi kritis setiap PNG: tolak (`VERDICT: FAIL`, `owner: \"Iwar\"`, `category: \"uiux\"`) jika ada tombol pendek patah baris, ID/teks terpotong (`...`), stiker ikon kotak putih di ubin berwarna, atau kartu bawah terpotong Bottom Nav Bar!\n"
                    . "- Pada `docs/UIUX_AUDIT_REPORT.md`, WAJIB buat evaluasi seimbang penuh untuk **Web Utama & Web Admin** sekaligus bab **`## Audit Visual Aplikasi Mobile`** mengevaluasi estetika, komposisi kartu/beranda (anti `ListTile`/putih polos), ergonomi tombol (`>=48dp`), SafeArea, & 4 UI state layar Mobile!\n"
                    . "- **WAJIB UJI E2E API NYATA DARI MOBILE WEB KE BACKEND (DILARANG MOCK SAJA!):** Jalankan test E2E nyata lewat simulator Flutter Web (`?api_base_url=http://127.0.0.1:<apiPort>`) atau script Chrome CDP menguji **Register akun baru, Login, Load Beranda, & Transaksi Utama** terhadap server API asli hingga mendapat respons `200`/`201` JSON! Cek log server statis Flutter agar TIDAK pernah ada request `/api/...` nyasar ke port static web (jika nyasar/gagal, WAJIB `VERDICT: FAIL`)!\n"
                    : '')
                . '- **WAJIB panggil `read_file`** pada `docs/audit-ui/summary.json`, `docs/audit-ui/mobile-summary.json` (jika ada), SEMUA PNG `docs/audit-ui/*.png` (dalam batch 4–6 gambar per panggilan agar konteks tetap responsif), serta `docs/client-attachments/*` (bila ada) — **TOLAK (`VERDICT: FAIL`) jika ada header `upgrade-insecure-requests` pada HTTP localhost (merusak Safari), route `/admin/*` atau portal terproteksi Web yang ter-redirect ke `/login` tanpa teraudit, ada layar Mobile/Web yang kosong > 40% putih polos, atau desain belum setara produk komersial top-tier!**' . "\n" . '- **WAJIB TULIS `docs/audit_findings.json`** berisi array `findings` lengkap dengan `id`, `severity`, `owner` (`Iwar`, `Winda`, `Alif`, `Iyan`), `area`, `file`, `description`, `fix`, dan `status` (`open` atau `fixed`) agar temuan tampil penuh di dashboard & otomatis diteruskan ke karyawan yang tepat!',
            $employee?->slug === 'qa' && $isStrictMobileOnly => "## FOKUS QA & CRAFT CHECK KHUSUS MOBILE APP ONLY (ZERO SHORTCUT & ANTI SKOR KARET!)\n- Jalankan `node {$toolsDir}/audit_mobile_fast.mjs --workspace .` untuk memverifikasi kelengkapan `assets/`, launcher icon `ic_launcher.png`, nama aplikasi, `ThemeData`, `SafeArea`, & 4 UI state (`auto_mobile_score === 100` & zero `auto_issues`).\n- Jika `build/web/index.html` tersedia (Flutter Web), jalankan juga `node {$toolsDir}/audit_ui_fast.mjs --workspace . --target mobile`, aktifkan `flt-semantics-placeholder`, **masuk ke SEMUA layar/tab utama & langkah form di dalam aplikasi** (bukan berhenti di `LoginScreen` saja!), potret minimal 4–6 screenshot (`docs/audit-ui/mobile-app-*.png`), dan inspeksi semua PNG lewat `read_file`!\n- Verifikasi koneksi API nyata (`backend-api/routes/api.php` vs endpoint client di `lib/`, pastikan `AppConfig` tidak salah mengarah ke port `:8000`) & jalankan test suite (`flutter analyze && flutter test` serta test API bila ada). **WAJIB panggil `read_file`** pada `docs/client-attachments/*` (bila ada)!\n- Pada `docs/UIUX_AUDIT_REPORT.md`, WAJIB muat bab **`## Audit Visual Aplikasi Mobile (Prioritas Utama)`** menilai layar-layar dalam Mobile secara ketat!\n- **WAJIB TULIS `docs/audit_findings.json`** berisi array `findings` lengkap dengan `owner` (`Iwar` / `Winda` / `Alif` / `Iyan`), `file`, dan `status` (`open` atau `fixed`).",
            $employee?->slug === 'security' => "## PERCEPAT PRE-SCAN KEAMANAN & AUDIT MENDALAM\n- Jalankan `php {$toolsDir}/audit_security_fast.php --workspace .` terlebih dahulu (<1 detik) untuk memetakan temuan awal (" . '`AndroidManifest INTERNET`, `usesCleartextTraffic`, `$guarded`, raw SQL, XSS, `innerHTML`, secret Firebase, `catch` kosong' . '), lalu lanjutkan pembacaan mendalam seluruh kode & test keamanan modul demi modul.',
            default => null,
        };

        $outputRule = $isStrictMobileOnly
            ? '## ATURAN OUTPUT' . "\n" . 'Kerjakan langsung file proyek nyata di dalam workspace saat ini (aplikasi Mobile di root + JSON API saja di `backend-api/` jika aktif — tanpa membuat Web Admin/Vite). Pada akhir jawaban, tulis ringkasan singkat file yang dibuat/diubah dan verifikasi test yang dijalankan. Khusus QA/Security wajib mencantumkan baris `VERDICT: PASS` atau `VERDICT: FAIL`.'
            : '## ATURAN OUTPUT' . "\n" . 'Kerjakan langsung file proyek nyata di dalam workspace saat ini. Pada proyek web dengan `package.json`, wajib jalankan `npm run build` sebelum selesai jika mengubah Blade/CSS/JS/TSX. Pada akhir jawaban, tulis ringkasan singkat file yang dibuat/diubah dan verifikasi yang dijalankan. Khusus QA/Security wajib mencantumkan baris `VERDICT: PASS` atau `VERDICT: FAIL`.';

        $ruleZeroFloor1 = "## ATURAN #0 (PRIORITAS TERTINGGI MUTLAK): KEPATUHAN BRIEF, LAMPIRAN REFERENSI & REVISI MANUAL {$ownerName}\n"
            . "- **HIERARKI KEBENARAN TERTINGGI:** `1. Catatan Revisi Manual {$ownerName} (terbaru) > 2. Lampiran Referensi (docs/client-attachments/*) & Brief {$ownerName} > 3. docs/CLIENT_BRIEF_LOCK.json & docs/PRD.md > 4. Standar Default Skill`.\n"
            . "- **100% SETIA BRIEF & ZERO BOCORAN INTERNAL:** Wujudkan seluruh fitur, identitas brand, alur, dan gaya referensi yang diminta {$ownerName} secara utuh; **DILARANG** menambah portal/modul yang dilarang brief, dan **DILARANG KERAS** membocorkan istilah internal/debug (seperti nama adapter database, mode mock, placeholder Lorem Ipsum, atau contoh proyek lain) ke dalam teks antarmuka aplikasi!\n"
            . '- **HEMAT TOKEN INTERNAL TOOLING (TANPA MENGURANGI KETELITIAN KERJA & AUDIT):** **DILARANG** membuang token membaca source code skrip internal di `$KANTOR_TOOLS_DIR` (`audit_ui_fast.mjs`, `audit_mobile_fast.mjs`, `audit_security_fast.php`, `generate_game_audio.py`, dll.) — langsung jalankan perintah CLI-nya dan periksa teliti JSON output serta seluruh hasil kerjanya!';

        return implode("\n\n", array_filter([
            $employee?->system_prompt ?? '',
            $ruleZeroFloor1,
            $resumeContinuitySection,
            "## KONTEKS PROYEK KLIEN\n- Nama Proyek: {$project->name}\n- Target Platform: {$project->target_type->value}\n- Database Target: {$dbLabel}\n- Stack Config: {$stack}\n- Workspace Path: {$workspacePath}\n- Tahap Saat Ini: {$task->stage} ({$task->title})\n- Iterasi Ke: {$task->iteration}",
            "## BRIEF / PERINTAH DARI {$ownerName}\n{$project->brief}",
            "## INSTRUKSI KHUSUS TUGAS INI\n{$task->instructions}",
            $inlineWindaDocs !== '' ? $inlineWindaDocs : null,
            $platformScopeNote,
            $initialCraftGate,
            $skillReferenceNote,
            $fastAuditNote,
            $attachmentList !== '' ? "## FILE LAMPIRAN & REFERENSI KLIEN (WAJIB DIBACA LANGSUNG VIA `read_file` & DIIKUTI 100%!)\n{$attachmentList}\n- WAJIB cocokkan gaya seni, tata letak HUD/menu, palet warna, & aset visualnya secara presisi (pakai `image-generator` dengan referensi lampiran tersebut bila perlu aset gambar/sprite/banner!)." : null,
            $revisionHistory !== '' ? "## CATATAN REVISI KLIEN ({$ownerName} — ATURAN TERTINGGI MENGALAHKAN BRIEF & PRD AWAL!)\n{$revisionHistory}\n- **Kepatuhan Revisi Manual:** Setiap penghapusan, penambahan, atau perubahan fitur dari revisi manual {$ownerName} WAJIB diwujudkan penuh walaupun berbeda atau belum ada di `docs/PRD.md` awal." : null,
            $checklist !== '' ? "## CHECKLIST WAJIB SEBELUM SELESAI\n{$checklist}" : null,
            app(\App\Services\AuditLearningService::class)->promptChecklistForProject($project, (string) ($employee?->slug ?? '')),
            app(\App\Services\McpServerService::class)->activePromptHint(),
            app(TeamCollaborationService::class)->buildCollaborationPromptSection($project, $task, $workspacePath),
            $outputRule,
        ]));
    }

    private function buildTaskResumeContinuitySection(ProjectTask $task): ?string
    {
        if ($task->runs()->doesntExist()) {
            return null;
        }

        $recentLogs = TaskLog::query()
            ->where('project_task_id', $task->id)
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->reverse();

        $touchedFiles = $recentLogs
            ->filter(fn(TaskLog $l): bool => !str_starts_with(trim((string) $l->message), 'Membaca file:'))
            ->pluck('file_ref')
            ->filter(fn($f): bool => is_string($f) && trim($f) !== '')
            ->unique()
            ->values()
            ->take(12);

        $recentSteps = $recentLogs
            ->map(fn(TaskLog $l): string => trim((string) (preg_replace('/\s+/', ' ', $l->message) ?? $l->message)))
            ->filter(fn(string $m): bool => $m !== ''
                && !str_starts_with($m, 'Memulai ')
                && !str_starts_with($m, 'Membaca file:')
                && !str_starts_with($m, 'Proyek "')
                && !str_starts_with($m, 'Auto-Retry')
                && !str_starts_with($m, 'Batas waktu')
                && !str_starts_with($m, 'Proses macet'))
            ->take(-6)
            ->values();

        if ($touchedFiles->isEmpty() && $recentSteps->isEmpty()) {
            return null;
        }

        $lines = [
            '## KONTINUITAS SESI SEBELUMNYA (DILARANG MENGULANG DARI AWAL!)',
            'Tugas ini melanjutkan eksekusi sebelumnya yang sempat terhenti/dilanjutkan. Progres di workspace **SUDAH TERSIMPAN di disk**:',
        ];

        if ($touchedFiles->isNotEmpty()) {
            $lines[] = '- File terakhir yang sudah ditulis/diedit: ' . $touchedFiles->map(fn(string $f): string => "`{$f}`")->implode(', ');
        }

        foreach ($recentSteps as $step) {
            $lines[] = '- Jejak langkah terakhir: ' . Str::limit($step, 180);
        }

        $lines[] = '- **ATURAN LANJUT KETAT:** Cek status file terbaru di workspace dan **lanjutkan dari titik progres terakhir tanpa mengulang pekerjaan atau pembacaan file yang sudah dilakukan berulang kali**. Gunakan 1x eksekusi tool otomatis (`audit_ui_fast.mjs` / test suite) tanpa membuat skrip ad-hoc duplikat, dan tuntaskan verifikasi & laporan sampai 100% akurat.';

        return implode("\n", $lines);
    }

    private function ensureFlagshipRootGuides(Project $project, string $workspacePath): void
    {
        if ($project->floor !== 1 || !File::isDirectory($workspacePath)) {
            return;
        }

        $agentsPath = "{$workspacePath}/AGENTS.md";
        $existingAgents = File::exists($agentsPath) ? (string) File::get($agentsPath) : '';
        if ($existingAgents === '' || str_contains($existingAgents, 'laravel-boost-guidelines')) {
            $flagshipRootGuide = implode("\n", [
                '# Kantor AI — Standar Proyek Produksi Kelas Global (>= 95%)',
                '',
                'Seluruh karyawan (Iyan, Winda, Alif, Iwar, Adi, Ikram) WAJIB membaca `.gemini/skills/kantor-ui-craft/SKILL.md`, `.gemini/skills/kantor-security-reliability/SKILL.md`, `docs/PRD.md`, `docs/UI_UX_SPEC.md`, serta seluruh file `docs/client-attachments/*` sebelum bekerja.',
                '',
                '## Aturan Mutlak Website, Aplikasi Mobile & Game',
                '1. **Standar Produk Mahal (Bukan Wireframe 50%):** Untuk Web & Mobile App, hindari menumpuk kotak border `1px solid #E2E8F0` polos di semua komponen. Gunakan layered elevation, shadow lembut, hero & foto/artwork penuh warna hasil `image-generator` (6-12+ aset kaya, bukan stiker ikon kotak putih di atas pastel), grid simetris (zero `3+2` bolong atau `1` review sendirian), dan nol layar dalam kosong `> 40%`.',
                '2. **Sesuai 100% Referensi & Brief:** Jika ada gambar di `docs/client-attachments/*`, adopsi visual language-nya secara presisi (shadow, kartu, banner, foto, peta/bottom sheet) — jangan hanya menyalin judul section.',
                '3. **Kelengkapan Fitur, Security & Reliabilitas Produksi:** Terapkan `Service + FormRequest + Policy` (anti-IDOR), `DB::transaction + lockForUpdate()` + idempotency key, zero Mass Assignment/CSV injection/N+1/empty catch, zero silent form failure di Mobile (`on ApiException` + `catch (e)`), & zero error di `storage/logs/laravel.log`.',
                '4. **Audit Nyata Tanpa Kecolongan:** Adi wajib mengaudit Web + Web Admin dalam kondisi LOGIN (`audit_ui_fast.mjs`) + minimal 4-6 screenshot layar dalam Mobile + benchmark langsung (*side-by-side*) ke `docs/client-attachments/*`; Ikram wajib mengaudit kode + keamanan + arsitektur end-to-end hingga nol temuan Critical/High.',
                '',
            ]);
            File::put($agentsPath, $flagshipRootGuide);
            File::put("{$workspacePath}/GEMINI.md", $flagshipRootGuide);
        }
    }

    private function syncWorkspaceArtifacts(Project $project, ProjectTask $task, string $workspacePath): void
    {
        $this->ensureFlagshipRootGuides($project, $workspacePath);

        $expectedFiles = [
            'docs/PRD.md' => [ArtifactType::Prd, 'PRD.md'],
            'docs/CLIENT_BRIEF_LOCK.json' => [ArtifactType::Prd, 'CLIENT_BRIEF_LOCK.json'],
            'docs/TEAM_MESSAGES.json' => [ArtifactType::Prd, 'TEAM_MESSAGES.json'],
            'docs/UI_UX_SPEC.md' => [ArtifactType::UiuxSpec, 'UI_UX_SPEC.md'],
            'docs/design-tokens.json' => [ArtifactType::UiuxSpec, 'design-tokens.json'],
            'docs/QA_REPORT.md' => [ArtifactType::TestReport, 'QA_REPORT.md'],
            'docs/UIUX_AUDIT_REPORT.md' => [ArtifactType::TestReport, 'UIUX_AUDIT_REPORT.md'],
            'docs/AUDIT_REPORT.md' => [ArtifactType::SecurityReport, 'AUDIT_REPORT.md'],
            'docs/PRODUCT_RESEARCH.md' => [ArtifactType::Prd, 'PRODUCT_RESEARCH.md'],
            'docs/UGC_BRIEF.md' => [ArtifactType::Prd, 'UGC_BRIEF.md'],
            'docs/UGC_SCRIPT.md' => [ArtifactType::UiuxSpec, 'UGC_SCRIPT.md'],
            'docs/CAPTION_PACK.md' => [ArtifactType::UiuxSpec, 'CAPTION_PACK.md'],
            'docs/VIDEO_REVIEW.md' => [ArtifactType::TestReport, 'VIDEO_REVIEW.md'],
            'docs/POSTING_PACK.md' => [ArtifactType::SecurityReport, 'POSTING_PACK.md'],
            'public/videos/ugc-final.mp4' => [ArtifactType::VideoUgc, 'ugc-final.mp4'],
        ];

        foreach ($expectedFiles as $relativePath => [$type, $title]) {
            $fullPath = "{$workspacePath}/{$relativePath}";
            if (!File::exists($fullPath)) {
                continue;
            }

            $storedPath = "projects/{$project->slug}/generated/{$title}";
            $stream = @fopen($fullPath, 'rb');
            if (is_resource($stream)) {
                try {
                    Storage::disk('local')->writeStream($storedPath, $stream);
                } finally {
                    fclose($stream);
                }
            } else {
                Storage::disk('local')->put($storedPath, File::get($fullPath));
            }

            TaskArtifact::query()->updateOrCreate(
                [
                    'project_id' => $project->id,
                    'type' => $type,
                    'title' => $title,
                ],
                [
                    'project_task_id' => $task->id,
                    'file_path' => $storedPath,
                    'summary' => "Dihasilkan oleh {$task->employee?->name} ({$relativePath})",
                ],
            );
        }

        self::syncAuditFindings($project, $workspacePath, $task);
    }

    /**
     * Sync Ikram's structured `docs/audit_findings.json` items into the `audit_findings` table.
     */
    public static function syncAuditFindings(Project $project, string $workspacePath, ?ProjectTask $task = null): void
    {
        if ($workspacePath === '') {
            return;
        }

        $isQaTask = $task?->employee?->slug === 'qa';
        $jsonPath = rtrim($workspacePath, '/') . '/docs/audit_findings.json';
        $items = null;
        $verdictPass = false;

        if (File::exists($jsonPath)) {
            $decoded = json_decode((string) File::get($jsonPath), true);
            if (is_array($decoded)) {
                $jsonVerdict = strtoupper(trim((string) ($decoded['verdict'] ?? '')));
                $ownerFlags = self::classifyAuditFindingsJsonOwner($decoded);
                $jsonBelongsToQa = $ownerFlags['is_qa'];
                $candidateItems = $decoded['audit_findings'] ?? $decoded['findings'] ?? null;

                if (!$isQaTask || $jsonBelongsToQa || !self::reportLatestVerdictIsFail(rtrim($workspacePath, '/') . '/docs/QA_REPORT.md')) {
                    $items = is_array($candidateItems) ? $candidateItems : null;
                    $verdictPass = $jsonVerdict === 'PASS';
                }

                if ($isQaTask && is_array($decoded['resolved_from_iteration_1'] ?? null)) {
                    foreach ($decoded['resolved_from_iteration_1'] as $resolvedNote) {
                        if (preg_match('/\b(QA-\d+)\b/i', (string) $resolvedNote, $rm)) {
                            $project->auditFindings()
                                ->where('title', 'like', '[' . strtoupper($rm[1]) . ']%')
                                ->update(['status' => FindingStatus::Fixed]);
                        }
                    }
                }
            }
        }

        if (!is_array($items) || $items === []) {
            $combinedMd = '';
            $auditMdPath = rtrim($workspacePath, '/') . '/docs/AUDIT_REPORT.md';
            $qaMdPath = rtrim($workspacePath, '/') . '/docs/QA_REPORT.md';
            $uiuxMdPath = rtrim($workspacePath, '/') . '/docs/UIUX_AUDIT_REPORT.md';
            if (!$isQaTask && File::exists($auditMdPath)) {
                $combinedMd .= "\n" . (string) File::get($auditMdPath);
            }
            if (File::exists($qaMdPath)) {
                $combinedMd .= "\n" . (string) File::get($qaMdPath);
            }
            if (File::exists($uiuxMdPath)) {
                $combinedMd .= "\n" . (string) File::get($uiuxMdPath);
            }

            if (trim($combinedMd) !== '') {
                $verdictPass = ($isQaTask ? true : !self::reportLatestVerdictIsFail($auditMdPath))
                    && !self::reportLatestVerdictIsFail($qaMdPath)
                    && !self::reportLatestVerdictIsFail($uiuxMdPath);
                $items = self::parseAuditReportMarkdown(
                    $verdictPass ? $combinedMd : self::extractLatestFailingMarkdownSection($combinedMd)
                );
            }
        }

        if (!self::reportLatestVerdictIsFail(rtrim($workspacePath, '/') . '/docs/AUDIT_REPORT.md')) {
            $project->auditFindings()
                ->where('status', FindingStatus::Open)
                ->where(function ($q): void {
                    $q->whereIn('category', [FindingCategory::Security->value, FindingCategory::FeatureGap->value])
                        ->orWhere('title', 'like', '[AUD-%');
                })
                ->update(['status' => FindingStatus::Fixed]);
        }

        if (
            !self::reportLatestVerdictIsFail(rtrim($workspacePath, '/') . '/docs/QA_REPORT.md')
            && !self::reportLatestVerdictIsFail(rtrim($workspacePath, '/') . '/docs/UIUX_AUDIT_REPORT.md')
        ) {
            $project->auditFindings()
                ->where('status', FindingStatus::Open)
                ->where(function ($q): void {
                    $q->whereIn('category', [FindingCategory::Uiux->value, FindingCategory::Bug->value])
                        ->orWhere('title', 'like', '[QA-%');
                })
                ->update(['status' => FindingStatus::Fixed]);
        }

        if ($verdictPass && $task?->employee?->slug === 'security') {
            $project->auditFindings()
                ->where('status', FindingStatus::Open)
                ->update(['status' => FindingStatus::Fixed]);
        }

        if (!is_array($items) || $items === []) {
            return;
        }
        $defaultStatus = $verdictPass ? FindingStatus::Fixed : FindingStatus::Open;
        $taskId = $task?->id ?? $project->tasks()->whereHas('employee', fn($q) => $q->whereIn('slug', ['security', 'qa']))->latest('id')->value('id');

        $activeOpenCodes = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            $code = trim((string) ($item['id'] ?? ''));
            $rawTitle = trim((string) ($item['title'] ?? $item['area'] ?? ''));
            if ($rawTitle === '') {
                continue;
            }

            $title = Str::limit($code !== '' && !str_contains($rawTitle, $code) ? "[{$code}] {$rawTitle}" : $rawTitle, 250);
            $catHint = strtolower((string) ($item['category'] ?? ($item['area'] ?? '') . ' ' . ($item['owner'] ?? '') . ' ' . ($item['description'] ?? '')));
            $category = match (true) {
                str_contains($catHint, 'ui') || str_contains($catHint, 'ux') || str_contains($catHint, 'visual') || str_contains($catHint, 'icon') || str_contains($catHint, 'logo') || str_contains($catHint, 'responsive') || str_contains($catHint, 'layout') || str_contains($catHint, 'modal') || str_contains($catHint, 'select') => FindingCategory::Uiux,
                str_contains($catHint, 'feature') || str_contains($catHint, 'gap') => FindingCategory::FeatureGap,
                str_contains($catHint, 'bug') || str_contains($catHint, 'qa') || str_contains($catHint, 'test') || str_contains($catHint, 'physics') || str_contains($catHint, 'gameplay') || str_contains($catHint, 'tilemap') || str_starts_with(strtoupper($code), 'QA-') => FindingCategory::Bug,
                default => FindingCategory::Security,
            };

            $sevRaw = strtolower((string) ($item['severity'] ?? 'medium'));
            $severity = FindingSeverity::tryFrom($sevRaw) ?? FindingSeverity::Medium;

            $statusRaw = strtolower((string) ($item['status'] ?? ''));
            $status = FindingStatus::tryFrom($statusRaw) ?? $defaultStatus;
            if ($status === FindingStatus::Open && $code !== '') {
                $activeOpenCodes[] = strtoupper($code);
            }

            $desc = trim((string) ($item['description'] ?? ''));
            $rec = trim((string) ($item['recommendation'] ?? $item['fix'] ?? ''));
            $owner = trim((string) ($item['owner'] ?? ''));
            $fullDesc = trim(implode("\n\n", array_filter([
                $owner !== '' ? "Penanggung Jawab: {$owner}" : '',
                $desc,
                $rec !== '' ? "Rekomendasi: {$rec}" : '',
            ])));
            $fileRef = trim((string) ($item['file_ref'] ?? $item['file'] ?? ''));

            $upperCode = strtoupper($code);
            $savedFinding = null;
            if ($upperCode !== '') {
                $savedFinding = AuditFinding::query()
                    ->where('project_id', $project->id)
                    ->where('title', 'like', "[{$upperCode}]%")
                    ->orderByDesc('id')
                    ->first();
            }

            if ($savedFinding instanceof AuditFinding) {
                $savedFinding->update([
                    'project_task_id' => $taskId,
                    'title' => $title,
                    'category' => $category,
                    'severity' => $severity,
                    'description' => $fullDesc !== '' ? $fullDesc : $title,
                    'file_ref' => $fileRef !== '' ? Str::limit($fileRef, 250) : null,
                    'status' => $status,
                ]);
                AuditFinding::query()
                    ->where('project_id', $project->id)
                    ->where('id', '!=', $savedFinding->id)
                    ->where('title', 'like', "[{$upperCode}]%")
                    ->where('status', FindingStatus::Open)
                    ->update(['status' => FindingStatus::Fixed]);
            } else {
                AuditFinding::query()->updateOrCreate(
                    [
                        'project_id' => $project->id,
                        'title' => $title,
                    ],
                    [
                        'project_task_id' => $taskId,
                        'category' => $category,
                        'severity' => $severity,
                        'description' => $fullDesc !== '' ? $fullDesc : $title,
                        'file_ref' => $fileRef !== '' ? Str::limit($fileRef, 250) : null,
                        'status' => $status,
                    ],
                );
            }
        }

        $prefixPattern = $isQaTask ? ['[QA-', '[UI-', '[UIUX-'] : ($task?->employee?->slug === 'security' ? ['[AUD-', '[SEC-'] : []);
        if ($prefixPattern !== []) {
            $existingOpen = $project->auditFindings()
                ->where('status', FindingStatus::Open)
                ->where(function ($q) use ($prefixPattern): void {
                    foreach ($prefixPattern as $idx => $prefix) {
                        $idx === 0
                            ? $q->where('title', 'like', $prefix . '%')
                            : $q->orWhere('title', 'like', $prefix . '%');
                    }
                })
                ->get();

            foreach ($existingOpen as $row) {
                if (preg_match('/^\[([A-Z]+-\d+)\]/', (string) $row->title, $m) && !in_array(strtoupper($m[1]), $activeOpenCodes, true)) {
                    $row->update(['status' => FindingStatus::Fixed]);
                }
            }
        }
    }

    private static function extractLatestFailingMarkdownSection(string $markdown): string
    {
        $chunks = preg_split('/\n(?=##\s+)/', $markdown);
        if (!is_array($chunks) || $chunks === []) {
            return $markdown;
        }

        $failingChunks = array_values(array_filter(
            $chunks,
            fn(string $chunk): bool => (bool) preg_match('/VERDICT\s*:\s*FAIL\b/i', $chunk)
        ));

        if ($failingChunks !== []) {
            return (string) end($failingChunks);
        }

        return (string) end($chunks);
    }

    /**
     * Fallback parser for structured `### AUD-XX — Title` sections and markdown table findings (`| **QA-XX** | ... |`).
     *
     * @return array<int, array<string, string>>
     */
    private static function parseAuditReportMarkdown(string $markdown): array
    {
        $items = [];
        $seenCodes = [];

        $sections = preg_split('/^###\s+/m', $markdown);
        if (is_array($sections)) {
            foreach (array_slice($sections, 1) as $section) {
                $lines = explode("\n", trim($section));
                $header = trim(array_shift($lines) ?? '');
                if ($header === '' || !preg_match('/^(AUD-[\w-]+|SEC-[\w-]+|QA-[\w-]+)/i', $header, $idMatch)) {
                    continue;
                }

                $code = strtoupper($idMatch[1]);
                $body = implode("\n", $lines);
                $severity = preg_match('/\*\*severity:\*\*\s*`?([a-z]+)/i', $body, $sevM) ? strtolower($sevM[1]) : 'medium';
                $category = preg_match('/\*\*category:\*\*\s*`?([^\n`]+)/i', $body, $catM) ? trim($catM[1]) : 'security';
                $title = preg_match('/\*\*title:\*\*\s*([^\n]+)/i', $body, $tM) ? trim($tM[1]) : trim(preg_replace('/^(?:AUD|SEC|QA)-[\w-]+\s*[—\-–:]\s*/i', '', $header) ?? $header);
                $description = preg_match('/\*\*description:\*\*\s*(.+?)(?=\n-\s*\*\*(?:file_ref|remediation):|\z)/is', $body, $dM) ? trim($dM[1]) : $title;
                $remediation = preg_match('/\*\*remediation:\*\*\s*(.+?)(?=\n---|\z)/is', $body, $rM) ? trim($rM[1]) : '';

                $seenCodes[$code] = true;
                $items[] = [
                    'id' => $code,
                    'category' => $category,
                    'severity' => $severity,
                    'title' => $title,
                    'description' => Str::limit($description, 600),
                    'recommendation' => Str::limit($remediation, 400),
                    'file_ref' => str_starts_with($code, 'QA-') ? 'docs/QA_REPORT.md' : 'docs/AUDIT_REPORT.md',
                ];
            }
        }

        // Also parse Adi/Ikram markdown table findings: | **QA-14-01** | uiux | HIGH | ref | desc | rec |
        foreach (explode("\n", $markdown) as $line) {
            $trimmedLine = trim($line);
            if (!str_starts_with($trimmedLine, '|') || !preg_match('/\|\s*\*{0,2}((?:QA|AUD|SEC)-[\w-]+)\*{0,2}\s*\|/i', $trimmedLine, $rowIdMatch)) {
                continue;
            }

            $code = strtoupper($rowIdMatch[1]);
            if (isset($seenCodes[$code])) {
                continue;
            }

            $cells = array_values(array_map('trim', explode('|', trim($trimmedLine, '| '))));
            if (count($cells) < 5) {
                continue;
            }

            // Skip already-resolved rows (e.g. Status column = FIXED / PASS / RESOLVED)
            if (isset($cells[5]) && preg_match('/\b(?:FIXED|PASS|RESOLVED)\b/i', $cells[5]) && !preg_match('/\bOPEN|FAIL\b/i', $cells[5])) {
                continue;
            }

            $category = strtolower(strip_tags(str_replace('`', '', $cells[1] ?? 'bug')));
            $severity = strtolower(strip_tags(str_replace(['`', '*'], '', $cells[2] ?? 'medium')));
            $fileCell = trim(strip_tags(str_replace('`', '', $cells[3] ?? '')));
            if (count($cells) >= 7 && preg_match('/\b(?:FIXED|PASS|RESOLVED)\b/i', $cells[5])) {
                continue;
            }
            $descCell = count($cells) >= 7 ? ($cells[6] ?: $cells[4]) : ($cells[4] ?? '');
            $recCell = count($cells) >= 6 ? ($cells[count($cells) - 1] ?? '') : '';

            $seenCodes[$code] = true;
            $items[] = [
                'id' => $code,
                'category' => $category !== '' ? $category : 'bug',
                'severity' => $severity !== '' ? $severity : 'medium',
                'title' => Str::limit(trim(strip_tags($descCell)), 140) ?: $code,
                'description' => Str::limit(trim(strip_tags($descCell)), 600),
                'recommendation' => Str::limit(trim(strip_tags($recCell)), 400),
                'file_ref' => $fileCell !== '' ? Str::limit($fileCell, 250) : '',
            ];
        }

        // Also parse numbered markdown items like: 1. **[KRITIS] Title** or 1. **[TINGGI — BELUM DIPERBAIKI] `UI-001`: Title**
        $numberedBlocks = preg_split('/^(?=\d+\.\s+\*\*\[)/m', $markdown);
        if (is_array($numberedBlocks)) {
            foreach ($numberedBlocks as $block) {
                $blockTrim = trim($block);
                $lines = explode("\n", $blockTrim);
                $firstLine = str_replace('**', '', trim((string) array_shift($lines)));
                if (!preg_match('/^(\d+)\.\s+\[([^\]]+)\]\s*(.+)$/i', $firstLine, $hm)) {
                    continue;
                }

                $badge = strtoupper($hm[2]);
                if (preg_match('/\b(LULUS|PASS|FIXED|RESOLVED)\b/i', $badge) && !str_contains($badge, 'LULUS SEBAGIAN')) {
                    continue;
                }

                $rawHeadline = trim($hm[3]);
                $code = strtoupper(preg_match('/^`?((?:QA|AUD|SEC|UI)-[\w-]+)`?\s*[:—\-–]?\s*(.*)$/i', $rawHeadline, $cm) ? $cm[1] : 'QA-' . str_pad($hm[1], 3, '0', STR_PAD_LEFT));
                if (isset($seenCodes[$code])) {
                    continue;
                }

                $title = preg_match('/^`?(?:QA|AUD|SEC|UI)-[\w-]+`?\s*[:—\-–]?\s*(.+)$/i', $rawHeadline, $tm)
                    ? trim($tm[1])
                    : trim($rawHeadline);

                $severity = match (true) {
                    str_contains($badge, 'KRITIS') || str_contains($badge, 'CRITICAL') => 'critical',
                    str_contains($badge, 'TINGGI') || str_contains($badge, 'HIGH') => 'high',
                    str_contains($badge, 'RENDAH') || str_contains($badge, 'LOW') => 'low',
                    default => 'medium',
                };

                $loc = preg_match('/-\s*\*\*Lokasi:\*\*\s*([^\n]+)/i', $blockTrim, $lm) ? trim(strip_tags($lm[1])) : '';
                $problem = preg_match('/-\s*\*\*(?:Masalah|Bukti):\*\*\s*(.+?)(?=\n\s*-\s*\*\*(?:Perbaikan|Wajib Diperbaiki):|\n---|\z)/is', $blockTrim, $pm) ? trim($pm[1]) : $title;
                $fix = preg_match('/-\s*\*\*(?:Perbaikan|Wajib Diperbaiki):\*\*\s*(.+?)(?=\n---|\z)/is', $blockTrim, $fm) ? trim($fm[1]) : '';
                $fileRef = implode(', ', self::extractTargetFilesFromText($loc . "\n" . $problem . "\n" . $fix));

                $seenCodes[$code] = true;
                $items[] = [
                    'id' => $code,
                    'category' => 'uiux',
                    'severity' => $severity,
                    'title' => Str::limit($title !== '' ? $title : $code, 160),
                    'description' => Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($problem))), 600),
                    'recommendation' => Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($fix))), 400),
                    'file_ref' => $fileRef !== '' ? $fileRef : 'docs/QA_REPORT.md',
                ];
            }
        }

        return $items;
    }

    public function verifyMandatoryAuditReport(
        Project $project,
        ProjectTask $task,
        string $workspacePath,
        int $runStartedAt,
        int $stageProgress
    ): bool {
        if (config('kantor.driver') === 'mock') {
            return true;
        }

        $slug = (string) ($task->employee?->slug ?? '');
        $relReport = match ($slug) {
            'qa' => 'docs/QA_REPORT.md',
            'security' => 'docs/AUDIT_REPORT.md',
            'ugc_reviewer' => 'docs/VIDEO_REVIEW.md',
            default => null,
        };

        if ($relReport === null) {
            return true;
        }

        $reportPath = rtrim($workspacePath, '/') . '/' . $relReport;
        clearstatcache(true, $reportPath);

        $exists = File::exists($reportPath);
        $mtime = $exists ? (int) (@filemtime($reportPath) ?: 0) : 0;
        $content = $exists ? trim((string) File::get($reportPath)) : '';
        $hasVerdict = $content !== '' && (bool) preg_match('/VERDICT\s*:\s*(PASS|FAIL)/i', $content);
        $wasUpdatedThisRun = $mtime >= ($runStartedAt - 2);

        $taskTitle = (string) $task->title;
        $isFocusedQaReaudit = $slug === 'qa'
            && $project->floor === 1
            && ($task->iteration > 1 || str_contains($taskTitle, 'Ulang') || str_contains($taskTitle, 'Pasca-Fix') || str_contains($taskTitle, 'Revisi'));

        if ($isFocusedQaReaudit) {
            $uiuxPath = rtrim($workspacePath, '/') . '/docs/UIUX_AUDIT_REPORT.md';
            $findingsPath = rtrim($workspacePath, '/') . '/docs/audit_findings.json';
            clearstatcache(true, $uiuxPath);
            clearstatcache(true, $findingsPath);

            $uiuxExists = File::exists($uiuxPath);
            $uiuxMtime = $uiuxExists ? (int) (@filemtime($uiuxPath) ?: 0) : 0;
            $uiuxContent = $uiuxExists ? trim((string) File::get($uiuxPath)) : '';
            $uiuxVerdict = $uiuxContent !== '' && (bool) preg_match('/VERDICT\s*:\s*(PASS|FAIL)/i', $uiuxContent);

            $findingsMtime = File::exists($findingsPath) ? (int) (@filemtime($findingsPath) ?: 0) : 0;
            $anyReportUpdatedThisRun = $wasUpdatedThisRun
                || $uiuxMtime >= ($runStartedAt - 2)
                || $findingsMtime >= ($runStartedAt - 2);

            $taskAnchor = min($runStartedAt, $task->created_at?->getTimestamp() ?? $runStartedAt) - 900;
            $bothRecentForCycle = $mtime >= $taskAnchor && $uiuxMtime >= $taskAnchor;

            if ($exists && $hasVerdict && $uiuxExists && $uiuxVerdict && $anyReportUpdatedThisRun && $bothRecentForCycle) {
                if (!$this->verifyMobileAppAuditCoverage($project, $task, $workspacePath, $uiuxContent, $stageProgress)) {
                    return false;
                }

                if (!app()->runningUnitTests() && !$this->verifyFreshVisualAuditArtifacts($project, $task, $workspacePath, $runStartedAt - 5, $stageProgress, $content, $uiuxContent)) {
                    return false;
                }

                return true;
            }
        }

        if ($exists && $wasUpdatedThisRun && $hasVerdict) {
            if ($slug === 'qa' && $project->floor === 1) {
                $uiuxPath = rtrim($workspacePath, '/') . '/docs/UIUX_AUDIT_REPORT.md';
                clearstatcache(true, $uiuxPath);
                $uiuxExists = File::exists($uiuxPath);
                $uiuxMtime = $uiuxExists ? (int) (@filemtime($uiuxPath) ?: 0) : 0;
                $uiuxContent = $uiuxExists ? trim((string) File::get($uiuxPath)) : '';
                $uiuxVerdict = $uiuxContent !== '' && (bool) preg_match('/VERDICT\s*:\s*(PASS|FAIL)/i', $uiuxContent);

                if (!$uiuxExists || $uiuxContent === '' || $uiuxMtime < ($runStartedAt - 2) || !$uiuxVerdict) {
                    $empName = $task->employee?->name ?? 'Adi';
                    $reason = "{$empName} tidak memperbarui laporan visual menyeluruh docs/UIUX_AUDIT_REPORT.md beserta VERDICT: PASS/FAIL. Pipeline dihentikan agar audit visual tidak dilewati.";
                    $task->update(['status' => TaskStatus::Failed, 'output_summary' => $reason]);
                    $project->update(['status' => ProjectStatus::Failed, 'current_stage' => $slug]);
                    TaskLog::query()->create([
                        'project_id' => $project->id,
                        'project_task_id' => $task->id,
                        'employee_slug' => $slug,
                        'employee_name' => $empName,
                        'role_title' => $task->employee?->title ?? 'Auditor',
                        'level' => 'error',
                        'progress' => $stageProgress,
                        'message' => $reason,
                    ]);

                    return false;
                }

                if (!$this->verifyMobileAppAuditCoverage($project, $task, $workspacePath, $uiuxContent, $stageProgress)) {
                    return false;
                }

                if (!app()->runningUnitTests() && !$this->verifyFreshVisualAuditArtifacts($project, $task, $workspacePath, $runStartedAt - 5, $stageProgress, $content, $uiuxContent)) {
                    return false;
                }
            }

            $secBodyWithoutVerdict = trim((string) preg_replace('/\bVERDICT\s*:\s*(PASS|FAIL)\b/i', '', $content));
            if ($slug === 'security' && $project->floor === 1 && !app()->runningUnitTests() && $secBodyWithoutVerdict === '') {
                $empName = $task->employee?->name ?? 'Ikram';
                $reason = "{$empName} menulis {$relReport} berisi VERDICT saja tanpa isi penjelasan hasil audit. Pipeline dihentikan untuk mencegah klaim PASS palsu.";
                $task->update(['status' => TaskStatus::Failed, 'output_summary' => $reason]);
                $project->update(['status' => ProjectStatus::Failed, 'current_stage' => $slug]);
                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $task->id,
                    'employee_slug' => $slug,
                    'employee_name' => $empName,
                    'role_title' => $task->employee?->title ?? 'Auditor',
                    'level' => 'error',
                    'progress' => $stageProgress,
                    'message' => $reason,
                ]);

                return false;
            }

            return true;
        }

        $empName = $task->employee?->name ?? strtoupper($slug);
        $reason = match (true) {
            !$exists || $content === '' => "{$empName} selesai tanpa membuat laporan {$relReport}. Pipeline dihentikan agar tidak melompat ke tahap berikutnya.",
            !$wasUpdatedThisRun => "{$empName} selesai tanpa memperbarui {$relReport} (laporan masih versi lama). Pipeline dihentikan agar hasil review/audit terbaru tidak terlewati.",
            default => "{$empName} memperbarui {$relReport} tanpa baris VERDICT: PASS/FAIL yang valid. Pipeline dihentikan untuk memastikan audit jelas.",
        };

        $task->update([
            'status' => TaskStatus::Failed,
            'output_summary' => $reason,
        ]);

        $project->update([
            'status' => ProjectStatus::Failed,
            'current_stage' => $slug,
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => $slug,
            'employee_name' => $empName,
            'role_title' => $task->employee?->title ?? 'Auditor',
            'level' => 'error',
            'progress' => $stageProgress,
            'message' => $reason,
        ]);

        return false;
    }

    private function verifyMobileAppAuditCoverage(
        Project $project,
        ProjectTask $task,
        string $workspacePath,
        string $uiuxContent,
        int $stageProgress
    ): bool {
        $gamePreset = (string) ($project->stack_config_json['preset'] ?? '');
        $isMobileCapableGame = $project->target_type === ProjectTargetType::Game
            && in_array($gamePreset, ['flutter_flame', 'flutter_flame_api', 'web_flutter_game'], true);

        if (!in_array($project->target_type, [ProjectTargetType::FullstackWebMobile, ProjectTargetType::MobileOnly], true) && !$isMobileCapableGame) {
            return true;
        }

        $hasMobileCode = File::isDirectory("{$workspacePath}/mobile-app/lib") || File::isDirectory("{$workspacePath}/lib");
        if (!$hasMobileCode) {
            return true;
        }

        $hasMobileSection = (bool) preg_match('/##[^\n]*(?:mobile|flutter|aplikasi\s*mobile)/i', $uiuxContent);
        $qaPath = "{$workspacePath}/docs/QA_REPORT.md";
        $qaContent = File::isFile($qaPath) ? (string) File::get($qaPath) : '';
        $hasMobileQaSection = (bool) preg_match('/(?:mobile|flutter|aplikasi\s*mobile|wizard|bottom\s*nav)/i', $qaContent);
        $mobileSummaryExists = File::isFile("{$workspacePath}/docs/audit-ui/mobile-summary.json");
        $hasFlutterWebBuild = File::isFile("{$workspacePath}/mobile-app/build/web/index.html")
            || File::isFile("{$workspacePath}/build/web/index.html");
        $mobileScreenshots = count(glob("{$workspacePath}/docs/audit-ui/mobile-app-*.png") ?: []);

        $failReason = null;
        if (!$hasMobileSection || !$hasMobileQaSection) {
            $failReason = ($task->employee?->name ?? 'Adi') . ' belum menulis bab audit lengkap Aplikasi Mobile pada docs/UIUX_AUDIT_REPORT.md dan docs/QA_REPORT.md. Pipeline dihentikan agar audit Mobile tidak dilewati.';
        } elseif (!app()->runningUnitTests() && !$mobileSummaryExists) {
            $failReason = ($task->employee?->name ?? 'Adi') . ' belum menjalankan audit_mobile_fast.mjs (docs/audit-ui/mobile-summary.json kosong). Pipeline dihentikan agar skor palsu tidak lolos.';
        } elseif (!app()->runningUnitTests() && $hasFlutterWebBuild && $mobileScreenshots < 4) {
            $failReason = ($task->employee?->name ?? 'Adi') . ' belum memotret layar-dalam Aplikasi Mobile + Step 2/3 form (docs/audit-ui/mobile-app-*.png minimal 4 layar). Pipeline dihentikan agar audit Mobile tidak dilewati.';
        }

        if ($failReason === null && !app()->runningUnitTests()) {
            $mobileSummaryPath = "{$workspacePath}/docs/audit-ui/mobile-summary.json";
            $findingsPath = "{$workspacePath}/docs/audit_findings.json";
            if (File::isFile($mobileSummaryPath) && File::isFile($findingsPath)) {
                $mSum = json_decode((string) File::get($mobileSummaryPath), true);
                $fDoc = json_decode((string) File::get($findingsPath), true);
                $mIssuesCount = is_array($mSum['auto_issues'] ?? null) ? count($mSum['auto_issues']) : 0;
                $mScore = (int) ($mSum['auto_mobile_score'] ?? 100);
                $findingsList = is_array($fDoc['findings'] ?? null) ? $fDoc['findings'] : [];
                $hasOpenMobileFinding = collect($findingsList)->contains(function ($item): bool {
                    if (!is_array($item) || strtolower((string) ($item['status'] ?? 'open')) !== 'open') {
                        return false;
                    }
                    $owner = strtolower((string) ($item['owner'] ?? ''));
                    $haystack = strtolower((string) (($item['area'] ?? '') . ' ' . ($item['file'] ?? '') . ' ' . ($item['description'] ?? '')));

                    return str_contains($owner, 'iwar')
                        || str_contains($haystack, 'mobile')
                        || str_contains($haystack, 'flutter')
                        || str_contains($haystack, '.dart');
                });
                if (($mScore < 100 || $mIssuesCount > 0) && $findingsList !== [] && !$hasOpenMobileFinding) {
                    $failReason = $project->target_type === ProjectTargetType::MobileOnly
                        ? ($task->employee?->name ?? 'Adi') . " menandai PASS padahal masih ada {$mIssuesCount} temuan Mobile pada mobile-summary.json (skor {$mScore}/100)."
                        : ($task->employee?->name ?? 'Adi') . " hanya melaporkan temuan Web dan melewatkan {$mIssuesCount} temuan Mobile pada mobile-summary.json (skor {$mScore}/100). Audit wajib mencakup Web & Mobile secara seimbang!";
                }
            }
        }

        if ($failReason === null) {
            return true;
        }

        $slug = (string) ($task->employee?->slug ?? 'qa');
        $task->update(['status' => TaskStatus::Failed, 'output_summary' => $failReason]);
        $project->update(['status' => ProjectStatus::Failed, 'current_stage' => $slug]);
        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => $slug,
            'employee_name' => $task->employee?->name ?? 'Adi',
            'role_title' => $task->employee?->title ?? 'Auditor',
            'level' => 'error',
            'progress' => $stageProgress,
            'message' => $failReason,
        ]);

        return false;
    }

    public function verifyFreshVisualAuditArtifacts(
        Project $project,
        ProjectTask $task,
        string $workspacePath,
        int $freshThreshold,
        int $stageProgress,
        string $qaContent = '',
        string $uiuxContent = ''
    ): bool {
        $qaBodyOnly = trim((string) preg_replace('/\bVERDICT\s*:\s*(PASS|FAIL)\b/i', '', $qaContent));
        $uiuxBodyOnly = trim((string) preg_replace('/\bVERDICT\s*:\s*(PASS|FAIL)\b/i', '', $uiuxContent));
        if (($qaContent !== '' && $qaBodyOnly === '') || ($uiuxContent !== '' && $uiuxBodyOnly === '')) {
            return $this->failAuditGate($project, $task, ($task->employee?->name ?? 'Adi') . ' menulis laporan audit berisi VERDICT saja tanpa isi evaluasi. Pipeline dihentikan untuk mencegah klaim PASS palsu.', $stageProgress);
        }

        $root = rtrim($workspacePath, '/');
        $gamePreset = (string) ($project->stack_config_json['preset'] ?? '');
        $briefExplicitlyRequestsWeb = (bool) preg_match(
            '/\b(?:web\s*admin|admin\s*web|dashboard\s*web|portal\s*web|halaman\s*web|website\s*admin|backend\s*web|web\s*panel)\b/i',
            (string) $project->brief . ' ' . $task->instructions
        );
        $isStrictMobileOnly = $project->target_type === ProjectTargetType::MobileOnly && !$briefExplicitlyRequestsWeb;
        $isMobileOnlyGame = $project->target_type === ProjectTargetType::Game
            && in_array($gamePreset, ['flutter_flame', 'flutter_flame_api'], true)
            && !$briefExplicitlyRequestsWeb;

        $hasWebWorkspace = File::isDirectory("{$root}/resources/views")
            || File::isFile("{$root}/package.json")
            || File::isFile("{$root}/index.html")
            || File::isFile("{$root}/public/index.html");
        $expectsWebAudit = !$isStrictMobileOnly && !$isMobileOnlyGame && $hasWebWorkspace;

        $empName = $task->employee?->name ?? 'Adi';

        if ($expectsWebAudit) {
            $summaryPath = "{$root}/docs/audit-ui/summary.json";
            clearstatcache(true, $summaryPath);
            $summaryMtime = File::isFile($summaryPath) ? (int) (@filemtime($summaryPath) ?: 0) : 0;

            if (!File::isFile($summaryPath) || $summaryMtime < $freshThreshold) {
                return $this->failAuditGate($project, $task, "{$empName} belum menjalankan audit_ui_fast.mjs pada run ini (docs/audit-ui/summary.json tidak ditemukan atau masih hasil lama). Pipeline dihentikan agar audit Web tidak dilewati.", $stageProgress);
            }

            $allPngs = glob("{$root}/docs/audit-ui/*.png") ?: [];
            $latestPngMtime = 0;
            foreach ($allPngs as $png) {
                clearstatcache(true, $png);
                $latestPngMtime = max($latestPngMtime, (int) (@filemtime($png) ?: 0));
            }
            if ($allPngs === [] || $latestPngMtime < $freshThreshold) {
                return $this->failAuditGate($project, $task, "{$empName} tidak memotret ulang screenshot Web pada docs/audit-ui/*.png di run ini. Pipeline dihentikan agar audit visual detail tidak dilewati.", $stageProgress);
            }
        }

        $hasMobileCode = File::isDirectory("{$root}/mobile-app/lib") || File::isDirectory("{$root}/lib");
        $isWebGameOnly = $project->target_type === ProjectTargetType::Game
            && in_array($gamePreset, ['phaser_2d', 'threejs_3d', 'html5_canvas_game'], true);
        $expectsMobileAudit = !$project->target_type->isWebsiteOnly() && !$isWebGameOnly && $hasMobileCode;

        if ($expectsMobileAudit) {
            $mobileSummaryPath = "{$root}/docs/audit-ui/mobile-summary.json";
            clearstatcache(true, $mobileSummaryPath);
            $mobileSummaryMtime = File::isFile($mobileSummaryPath) ? (int) (@filemtime($mobileSummaryPath) ?: 0) : 0;

            if (!File::isFile($mobileSummaryPath) || $mobileSummaryMtime < $freshThreshold) {
                return $this->failAuditGate($project, $task, "{$empName} belum menjalankan audit_mobile_fast.mjs pada run ini (docs/audit-ui/mobile-summary.json tidak ditemukan atau masih hasil lama). Pipeline dihentikan agar audit Mobile tidak dilewati.", $stageProgress);
            }

            $hasFlutterWebBuild = File::isFile("{$root}/mobile-app/build/web/index.html")
                || File::isFile("{$root}/build/web/index.html");
            if ($hasFlutterWebBuild) {
                $mobilePngs = glob("{$root}/docs/audit-ui/mobile-app-*.png") ?: [];
                $latestMobilePngMtime = 0;
                foreach ($mobilePngs as $png) {
                    clearstatcache(true, $png);
                    $latestMobilePngMtime = max($latestMobilePngMtime, (int) (@filemtime($png) ?: 0));
                }
                if (count($mobilePngs) < 4 || $latestMobilePngMtime < $freshThreshold) {
                    return $this->failAuditGate($project, $task, "{$empName} belum memotret ulang minimal 4 layar Aplikasi Mobile (docs/audit-ui/mobile-app-*.png) pada run ini. Pipeline dihentikan agar inspeksi visual Mobile tidak dilewati.", $stageProgress);
                }
            }
        }

        return true;
    }

    private function failAuditGate(Project $project, ProjectTask $task, string $reason, int $stageProgress): bool
    {
        $slug = (string) ($task->employee?->slug ?? 'qa');
        $task->update(['status' => TaskStatus::Failed, 'output_summary' => $reason]);
        $project->update(['status' => ProjectStatus::Failed, 'current_stage' => $slug]);
        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => $slug,
            'employee_name' => $task->employee?->name ?? 'Adi',
            'role_title' => $task->employee?->title ?? 'Auditor',
            'level' => 'error',
            'progress' => $stageProgress,
            'message' => $reason,
        ]);

        return false;
    }

    private function didAuditFail(ProjectTask $task, string $workspacePath): bool
    {
        $summary = (string) $task->output_summary;
        if (preg_match_all('/VERDICT\s*:\s*(PASS|FAIL)\b/i', $summary, $sm) && strtoupper((string) end($sm[1])) === 'FAIL') {
            return true;
        }

        $slug = (string) ($task->employee?->slug ?? '');

        if ($slug === 'qa') {
            $qaReport = "{$workspacePath}/docs/QA_REPORT.md";
            $uiuxReport = "{$workspacePath}/docs/UIUX_AUDIT_REPORT.md";

            if (self::reportLatestVerdictIsFail($qaReport) || self::reportLatestVerdictIsFail($uiuxReport)) {
                return true;
            }

            $hasMobileCode = File::isDirectory("{$workspacePath}/mobile-app/lib") || File::isDirectory("{$workspacePath}/lib");
            if (!app()->runningUnitTests() && $hasMobileCode && !File::isFile("{$workspacePath}/docs/audit-ui/mobile-summary.json")) {
                return true;
            }

            foreach (['summary.json' => 'auto_visual_score', 'mobile-live-summary.json' => 'auto_visual_score', 'mobile-summary.json' => 'auto_mobile_score', 'game-summary.json' => 'auto_visual_score'] as $file => $scoreKey) {
                $summaryPath = "{$workspacePath}/docs/audit-ui/{$file}";
                if (!File::isFile($summaryPath)) {
                    continue;
                }
                $decoded = json_decode((string) File::get($summaryPath), true);
                if (is_array($decoded) && (!($decoded['ok'] ?? true) || ($decoded[$scoreKey] ?? 100) < 100 || !empty($decoded['auto_issues']))) {
                    return true;
                }
            }

            if (config('kantor.driver') !== 'mock' && self::hasOpenFindingsInJson("{$workspacePath}/docs/audit_findings.json", 'qa')) {
                return true;
            }

            if (!app()->runningUnitTests() && (File::isFile("{$workspacePath}/build/web/index.html") || File::isFile("{$workspacePath}/mobile-app/build/web/index.html"))) {
                if ((glob("{$workspacePath}/docs/audit-ui/*.png") ?: []) === []) {
                    return true;
                }
            }

            return false;
        }

        if ($slug === 'security') {
            if (self::reportLatestVerdictIsFail("{$workspacePath}/docs/AUDIT_REPORT.md")) {
                return true;
            }

            if (config('kantor.driver') !== 'mock' && self::hasOpenFindingsInJson("{$workspacePath}/docs/audit_findings.json", 'security')) {
                return true;
            }

            return false;
        }

        $reportFile = match ($slug) {
            'ugc_qc' => "{$workspacePath}/docs/QA_REPORT.md",
            'ugc_reviewer' => "{$workspacePath}/docs/VIDEO_REVIEW.md",
            default => "{$workspacePath}/docs/AUDIT_REPORT.md",
        };

        return self::reportLatestVerdictIsFail($reportFile);
    }

    /**
     * Accurately classify whether `docs/audit_findings.json` belongs to QA (Adi), Security (Ikram), or both
     * without misclassifying Ikram's `findings` key as QA.
     *
     * @param  array<string, mixed>  $decoded
     * @return array{is_qa: bool, is_security: bool}
     */
    public static function classifyAuditFindingsJsonOwner(array $decoded): array
    {
        $auditorText = strtolower((string) ($decoded['auditor'] ?? ''));
        $isSecurity = str_contains($auditorText, 'ikram') || str_contains($auditorText, 'security') || str_contains($auditorText, 'audit_report');
        $isQa = str_contains($auditorText, 'adi') || str_contains($auditorText, 'qa') || str_contains($auditorText, 'uiux');

        $items = $decoded['findings'] ?? $decoded['audit_findings'] ?? [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $id = strtoupper(trim((string) ($item['id'] ?? '')));
                $report = strtolower(trim((string) ($item['report'] ?? '')));
                if (str_starts_with($id, 'SEC-') || str_starts_with($id, 'AUD-') || $report === 'audit' || $report === 'security') {
                    $isSecurity = true;
                } elseif (str_starts_with($id, 'QA-') || str_starts_with($id, 'UI-') || $report === 'qa' || $report === 'uiux') {
                    $isQa = true;
                }
            }
        }

        if (!$isSecurity && !$isQa) {
            // Legacy fallback when auditor/id metadata is omitted
            if (isset($decoded['audit_findings']) && !isset($decoded['findings'])) {
                $isSecurity = true;
            } else {
                $isQa = true;
            }
        }

        return ['is_qa' => $isQa, 'is_security' => $isSecurity];
    }

    private static function hasOpenFindingsInJson(string $jsonPath, ?string $scopeSlug = null): bool
    {
        if (!File::isFile($jsonPath)) {
            return false;
        }

        $decoded = json_decode((string) File::get($jsonPath), true);
        if (!is_array($decoded)) {
            return false;
        }

        $ownerFlags = self::classifyAuditFindingsJsonOwner($decoded);
        $jsonBelongsToSecurity = $ownerFlags['is_security'];
        $jsonBelongsToQa = $ownerFlags['is_qa'];

        if ($scopeSlug === 'qa' && $jsonBelongsToSecurity && !$jsonBelongsToQa) {
            return false;
        }
        if ($scopeSlug === 'security' && $jsonBelongsToQa && !$jsonBelongsToSecurity) {
            return false;
        }

        if ($scopeSlug === null && strtoupper(trim((string) ($decoded['verdict'] ?? ''))) === 'FAIL') {
            return true;
        }

        $items = $decoded['findings'] ?? $decoded['audit_findings'] ?? [];
        if (!is_array($items)) {
            return false;
        }

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = strtoupper(trim((string) ($item['id'] ?? '')));
            if ($scopeSlug === 'qa' && (str_starts_with($id, 'SEC-') || str_starts_with($id, 'AUD-'))) {
                continue;
            }
            if ($scopeSlug === 'security' && (str_starts_with($id, 'QA-') || str_starts_with($id, 'UI-'))) {
                continue;
            }
            $st = strtolower(trim((string) ($item['status'] ?? 'open')));
            if (!in_array($st, ['fixed', 'resolved', 'passed', 'closed'], true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Evaluate whether `docs/PRD.md` is sufficiently detailed and aligned with Brief + attachments.
     *
     * @return array<int, string>
     */
    public static function evaluatePrdCompleteness(Project $project, string $workspacePath): array
    {
        $prdPath = rtrim($workspacePath, '/') . '/docs/PRD.md';
        if (!File::isFile($prdPath)) {
            return ['File `docs/PRD.md` belum dibuat sama sekali.'];
        }

        $content = trim((string) File::get($prdPath));
        $gaps = [];

        if (mb_strlen($content) < 1200) {
            $gaps[] = '`docs/PRD.md` masih terlalu singkat/dangkal (< 1200 karakter) dan belum cukup detail untuk tim desain/engineering.';
        }

        if (preg_match('/^\s*(?:[-*]|\d+\.)?\s*.*(?:\bTODO\b|\bTBD\b|coming soon|to be determined|lorem ipsum|\[(?:isi|lengkapi|tambahkan)[^\]]*\])/im', $content, $m)) {
            $gaps[] = 'Masih terdapat placeholder belum selesai pada PRD (`' . trim((string) $m[0]) . '`).';
        }

        $requiredSections = [
            'User Personas / RBAC / Hak Akses' => '/\b(persona|rbac|hak\s+akses|role|izin\s+akses|pengguna)\b/i',
            'User Flows & Edge Cases' => '/\b(user\s+flow|alur\s+pengguna|edge\s+case|empty\s+state|validasi|skenario)\b/i',
            'Backlog Fitur & Spesifikasi Menu Detail' => '/\b(backlog|fitur|modul|layar|menu|halaman|p0)\b/i',
            'Arsitektur Data / ERD / API atau State' => '/\b(erd|arsitektur\s+data|endpoint|kontrak\s+api|schema|tabel|state|penyimpanan)\b/i',
            'Acceptance Criteria (Given / When / Then)' => '/\b(acceptance\s+criteria|kriteria\s+penerimaan|given\b.*\bwhen\b|responsif)\b/is',
        ];

        $missingSections = [];
        foreach ($requiredSections as $label => $pattern) {
            if (!preg_match($pattern, $content)) {
                $missingSections[] = $label;
            }
        }
        if ($missingSections !== []) {
            $gaps[] = 'Bab PRD wajib belum lengkap/terlewat: ' . implode(', ', $missingSections) . '.';
        }

        $attDir = rtrim($workspacePath, '/') . '/docs/client-attachments';
        if (File::isDirectory($attDir)) {
            $attachments = array_values(array_filter(
                scandir($attDir) ?: [],
                static fn(string $f): bool => $f !== '.' && $f !== '..' && !str_ends_with($f, '.txt') && !str_starts_with($f, '.')
            ));
            if ($attachments !== [] && !preg_match('/client-attachments|lampiran|referensi/i', $content)) {
                $matched = false;
                foreach ($attachments as $attName) {
                    $stem = pathinfo($attName, PATHINFO_FILENAME);
                    if ($stem !== '' && stripos($content, $stem) !== false) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    $gaps[] = 'Lampiran referensi klien (' . implode(', ', array_slice($attachments, 0, 5)) . ') belum dipetakan di dalam `docs/PRD.md`.';
                }
            }
        }

        return $gaps;
    }

    public function enforcePrdCompletenessGate(
        Project $project,
        ProjectTask $pmTask,
        string $workspacePath,
        int $stageProgress,
        bool $force = false
    ): bool {
        if (!$force && (config('kantor.driver') === 'mock' || app()->runningUnitTests())) {
            return false;
        }
        if ($workspacePath === '' || !File::isDirectory($workspacePath)) {
            return false;
        }

        $alreadyAutoRefined = $project->tasks()
            ->where('title', 'like', 'Auto-Lengkapi & Perdetail PRD%')
            ->exists();
        if ($alreadyAutoRefined) {
            return false;
        }

        $gaps = self::evaluatePrdCompleteness($project, $workspacePath);
        if ($gaps === []) {
            return false;
        }

        $pmEmployee = AiEmployee::query()->where('slug', 'pm')->first();
        if (!$pmEmployee instanceof AiEmployee) {
            return false;
        }

        $gapBullets = implode("\n", array_map(fn(string $g): string => "- {$g}", $gaps));
        $refinementTask = ProjectTask::query()->create([
            'project_id' => $project->id,
            'employee_id' => $pmEmployee->id,
            'stage' => 'planning',
            'title' => 'Auto-Lengkapi & Perdetail PRD — Iyan',
            'instructions' => "PRD Quality Gate mendeteksi `docs/PRD.md` belum lengkap/kurang detail sebelum tahap desain & coding dimulai:\n{$gapBullets}\n\n"
                . 'WAJIB lengkapi & perdetail `docs/PRD.md` sampai 100% mencakup seluruh permintaan Brief, `docs/client-attachments/*`, & Revisi Manual Bos Alwi (jika ada), lengkap dengan spesifikasi menu, modal, field form, 4 UI states, kontrak API/data, edge cases, Acceptance Criteria, serta tabel Self-Check 100%.',
            'status' => TaskStatus::Pending,
            'iteration' => $pmTask->iteration + 1,
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $refinementTask->id,
            'employee_slug' => 'system',
            'employee_name' => 'PRD Quality Gate',
            'role_title' => 'Validasi Kelengkapan PRD',
            'level' => 'warning',
            'progress' => $stageProgress,
            'message' => 'PRD Quality Gate mendeteksi docs/PRD.md kurang lengkap/detail (' . count($gaps) . ' celah). Iyan otomatis ditugaskan melengkapi PRD sebelum Winda & tim membangun aplikasi!',
        ]);

        return true;
    }

    /**
     * Fail-fast deterministic pre-check (<10s) right after Backend (Alif) or Mobile (Iwar) finishes,
     * catching fatal syntax errors, critical security flaws, or broken routes BEFORE burning a 10-min QA/Security LLM run.
     */
    public function runBuilderFailFastPreCheck(
        Project $project,
        ProjectTask $task,
        string $workspacePath,
        int $stageProgress
    ): bool {
        if (config('kantor.driver') === 'mock' || app()->runningUnitTests() || $workspacePath === '' || !File::isDirectory($workspacePath)) {
            return false;
        }

        // Prevent repeated pre-check loops on the same task
        if (str_starts_with((string) $task->title, 'Fail-Fast Fix:')) {
            return false;
        }

        $slug = (string) ($task->employee?->slug ?? '');
        $errors = [];
        $phpCli = PHP_SAPI === 'cli'
            ? PHP_BINARY
            : (is_executable('/opt/homebrew/bin/php') ? '/opt/homebrew/bin/php' : (is_executable('/usr/bin/php') ? '/usr/bin/php' : 'php'));

        if ($slug === 'backend') {
            $laravelRoot = File::isFile("{$workspacePath}/artisan")
                ? $workspacePath
                : (File::isFile("{$workspacePath}/backend-api/artisan") ? "{$workspacePath}/backend-api" : null);

            if ($laravelRoot !== null) {
                $routeProc = new Process([$phpCli, 'artisan', 'route:list', '--json'], $laravelRoot);
                $routeProc->setTimeout(10);
                $routeProc->run();
                if (!$routeProc->isSuccessful()) {
                    $errOut = trim($routeProc->getErrorOutput() ?: $routeProc->getOutput());
                    if ($errOut !== '') {
                        $errors[] = 'Laravel `artisan route:list` gagal: ' . Str::limit($errOut, 280);
                    }
                }
            }

            $secProc = new Process([$phpCli, storage_path('kantor-ai/tools/audit_security_fast.php'), '--workspace', $workspacePath], $workspacePath);
            $secProc->setTimeout(10);
            $secProc->run();
            $secData = json_decode($secProc->getOutput(), true);
            if (is_array($secData['findings'] ?? null)) {
                foreach ($secData['findings'] as $f) {
                    if (is_array($f) && strtolower((string) ($f['severity'] ?? '')) === 'critical') {
                        $errors[] = '[CRITICAL] ' . ($f['file'] ?? '') . ' -> ' . ($f['issue'] ?? '');
                    }
                }
            }
        } elseif ($slug === 'mobile') {
            $expoRoot = (File::isFile("{$workspacePath}/app.json") && File::isFile("{$workspacePath}/tsconfig.json"))
                ? $workspacePath
                : ((File::isFile("{$workspacePath}/mobile-app/app.json") && File::isFile("{$workspacePath}/mobile-app/tsconfig.json"))
                    ? "{$workspacePath}/mobile-app"
                    : null);
            if ($expoRoot !== null && File::isFile("{$expoRoot}/node_modules/.bin/tsc")) {
                $tscProc = new Process(["{$expoRoot}/node_modules/.bin/tsc", '--noEmit'], $expoRoot);
                $tscProc->setTimeout(15);
                $tscProc->run();
                if (!$tscProc->isSuccessful()) {
                    $errors[] = 'Expo TypeScript (`tsc --noEmit`) gagal: ' . Str::limit(trim($tscProc->getOutput() . ' ' . $tscProc->getErrorOutput()), 280);
                }
            }
        }

        if ($errors === []) {
            return false;
        }

        $errors = array_slice(array_values(array_unique($errors)), 0, 5);
        $bulletText = implode("\n", array_map(fn(string $e): string => "- {$e}", $errors));

        ProjectTask::query()->create([
            'project_id' => $project->id,
            'employee_id' => $task->employee_id,
            'stage' => 'building',
            'title' => "Fail-Fast Fix: {$task->employee?->name}",
            'instructions' => "Pre-check deterministik cepat (<10 detik) menemukan error fatal berikut yang WAJIB langsung diperbaiki sebelum masuk tahap Audit Adi/Ikram:\n{$bulletText}",
            'status' => TaskStatus::Pending,
            'iteration' => $task->iteration + 1,
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => 'system',
            'employee_name' => 'Fail-Fast Gate',
            'role_title' => 'Pre-Check Cepat (<10d)',
            'level' => 'warning',
            'progress' => $stageProgress,
            'message' => 'Fail-Fast Pre-Check mendeteksi ' . count($errors) . ' error fatal pasca-build — langsung diarahkan ke ' . $task->employee?->name . ' untuk perbaikan kilat sebelum masuk Audit!',
        ]);

        return true;
    }

    /**
     * Execute deterministic PHP/Node scanners when QA (Adi) or Security (Ikram) completes so
     * an LLM cannot claim VERDICT: PASS on paper while automated checks, browser renders, or logs still fail.
     */
    private function enforceIndependentMachineAudit(
        Project $project,
        ProjectTask $task,
        string $workspacePath,
        int $runStartedAt,
        int $stageProgress
    ): void {
        if (config('kantor.driver') === 'mock' || app()->runningUnitTests() || $workspacePath === '' || !File::isDirectory($workspacePath)) {
            return;
        }

        $slug = (string) ($task->employee?->slug ?? '');
        if ($slug === 'qa' && $project->floor === 1) {
            $hasMobile = File::isFile("{$workspacePath}/pubspec.yaml")
                || File::isFile("{$workspacePath}/mobile-app/pubspec.yaml")
                || File::isFile("{$workspacePath}/app.json");
            $hasWeb = File::isFile("{$workspacePath}/build/web/index.html")
                || File::isFile("{$workspacePath}/mobile-app/build/web/index.html")
                || File::isFile("{$workspacePath}/artisan")
                || File::isFile("{$workspacePath}/package.json")
                || File::isFile("{$workspacePath}/public/index.html")
                || File::isFile("{$workspacePath}/web/index.html");

            if ($hasMobile) {
                $proc = new Process(['node', storage_path('kantor-ai/tools/audit_mobile_fast.mjs'), '--workspace', $workspacePath], $workspacePath);
                $proc->setTimeout(15);
                $proc->run();
            }

            if ($hasWeb) {
                $summaryPath = "{$workspacePath}/docs/audit-ui/summary.json";
                clearstatcache(true, $summaryPath);
                $shots = glob("{$workspacePath}/docs/audit-ui/*.png") ?: [];
                $freshSummary = File::isFile($summaryPath) && ((int) (@filemtime($summaryPath) ?: 0)) >= ($runStartedAt - 2);
                if (!$freshSummary || $shots === []) {
                    $proc = new Process(['node', storage_path('kantor-ai/tools/audit_ui_fast.mjs'), '--workspace', $workspacePath], $workspacePath);
                    $proc->setTimeout(60);
                    $proc->run();
                }
            }

            $machineIssues = [];
            $hasMobileCode = File::isDirectory("{$workspacePath}/mobile-app/lib") || File::isDirectory("{$workspacePath}/lib");
            if (!app()->runningUnitTests() && $hasMobileCode && !File::isFile("{$workspacePath}/docs/audit-ui/mobile-summary.json")) {
                $machineIssues[] = 'File docs/audit-ui/mobile-summary.json belum ada — audit_mobile_fast.mjs belum dijalankan.';
            }

            if ($project->target_type === ProjectTargetType::Game) {
                $gameSummary = "{$workspacePath}/docs/audit-ui/game-summary.json";
                clearstatcache(true, $gameSummary);
                $freshGameSummary = File::isFile($gameSummary) && ((int) (@filemtime($gameSummary) ?: 0)) >= ($runStartedAt - 2);
                if (!$freshGameSummary) {
                    $proc = new Process(['node', storage_path('kantor-ai/tools/audit_game_fast.mjs'), '--workspace', $workspacePath], $workspacePath);
                    $proc->setTimeout(45);
                    $proc->run();
                }
            }

            foreach (['summary.json' => 'auto_visual_score', 'mobile-live-summary.json' => 'auto_visual_score', 'mobile-summary.json' => 'auto_mobile_score', 'game-summary.json' => 'auto_visual_score'] as $file => $scoreKey) {
                $p = "{$workspacePath}/docs/audit-ui/{$file}";
                if (!File::isFile($p)) {
                    continue;
                }
                $d = json_decode((string) File::get($p), true);
                if (!is_array($d)) {
                    continue;
                }
                $score = (int) ($d[$scoreKey] ?? 100);
                if (!($d['ok'] ?? true) || $score < 100 || !empty($d['auto_issues'])) {
                    foreach ((array) ($d['auto_issues'] ?? []) as $iss) {
                        $machineIssues[] = (string) $iss;
                    }
                    if (empty($d['auto_issues'])) {
                        $machineIssues[] = "{$file} melaporkan {$scoreKey} = {$score}/100 (wajib 100/100).";
                    }
                }
            }

            if ($hasWeb && (glob("{$workspacePath}/docs/audit-ui/*.png") ?: []) === []) {
                $machineIssues[] = 'Tidak ada satu pun screenshot browser PNG di docs/audit-ui/ hasil audit visual.';
            }

            $machineIssues = array_values(array_unique(array_filter($machineIssues)));
            if ($machineIssues !== [] && !self::reportLatestVerdictIsFail("{$workspacePath}/docs/UIUX_AUDIT_REPORT.md")) {
                $bullets = implode("\n", array_map(fn(string $i): string => "- [HIGH] {$i}", $machineIssues));
                File::append(
                    "{$workspacePath}/docs/UIUX_AUDIT_REPORT.md",
                    "\n\n---\n### MACHINE AUDIT GATE OVERRIDE (VERDICT DITOLAK OTOMATIS)\n{$bullets}\n\nVERDICT: FAIL\n"
                );
                $this->appendMachineFindingsToJson($workspacePath, 'qa', $machineIssues);
                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $task->id,
                    'employee_slug' => 'system',
                    'employee_name' => 'Machine Gate',
                    'role_title' => 'Verifikasi Otomatis',
                    'level' => 'warning',
                    'progress' => $stageProgress,
                    'message' => 'Machine Audit Gate membatalkan VERDICT: PASS palsu Adi karena masih ditemukan ' . count($machineIssues) . ' masalah nyata. Otomatis memicu perbaikan!',
                ]);
            }

            $qaReportPath = "{$workspacePath}/docs/QA_REPORT.md";
            $needsFullFeatureCheck = $task->stage === 'auditing'
                && ($task->iteration === 1 || str_contains(strtolower((string) $task->title), 'menyeluruh'));
            if ($needsFullFeatureCheck && File::isFile($qaReportPath) && !self::reportLatestVerdictIsFail($qaReportPath)) {
                $qaContent = (string) File::get($qaReportPath);
                if (!preg_match('/(?:AUDIT\s+KELENGKAPAN\s+FITUR|Kelengkapan\s+Fitur|Kelengkapan\s+PRD|Brief.*vs.*Hasil|Status\s+Revisi\s+Klien)/i', $qaContent)) {
                    $gapMsg = 'docs/QA_REPORT.md belum memuat bab `AUDIT KELENGKAPAN FITUR & PRD` (verifikasi 1-per-1 Revisi Manual Bos + Brief + PRD vs implementasi nyata).';
                    File::append(
                        $qaReportPath,
                        "\n\n---\n### MACHINE FEATURE/PRD GATE OVERRIDE (VERDICT DITOLAK OTOMATIS)\n- [HIGH] {$gapMsg}\n\nVERDICT: FAIL\n"
                    );
                    $this->appendMachineFindingsToJson($workspacePath, 'qa', [$gapMsg]);
                    TaskLog::query()->create([
                        'project_id' => $project->id,
                        'project_task_id' => $task->id,
                        'employee_slug' => 'system',
                        'employee_name' => 'Machine Gate',
                        'role_title' => 'Audit Kelengkapan Fitur & PRD',
                        'level' => 'warning',
                        'progress' => $stageProgress,
                        'message' => 'Machine Feature/PRD Gate menolak VERDICT: PASS Adi karena audit kelengkapan fitur & PRD belum dilakukan!',
                    ]);
                }
            }
        }

        if ($slug === 'security' && $project->floor === 1) {
            $phpCli = PHP_SAPI === 'cli'
                ? PHP_BINARY
                : (is_executable('/opt/homebrew/bin/php') ? '/opt/homebrew/bin/php' : (is_executable('/usr/bin/php') ? '/usr/bin/php' : 'php'));
            $proc = new Process([$phpCli, storage_path('kantor-ai/tools/audit_security_fast.php'), '--workspace', $workspacePath], $workspacePath);
            $proc->setTimeout(20);
            $proc->run();
            $secJson = json_decode($proc->getOutput(), true);
            $secFindings = is_array($secJson['findings'] ?? null) ? $secJson['findings'] : [];

            $blocking = array_values(array_filter($secFindings, fn($f): bool => is_array($f) && in_array(strtolower((string) ($f['severity'] ?? '')), ['critical', 'high', 'medium'], true)));
            if ($blocking !== [] && !self::reportLatestVerdictIsFail("{$workspacePath}/docs/AUDIT_REPORT.md")) {
                $lines = array_map(fn(array $f): string => '- [' . strtoupper((string) ($f['severity'] ?? 'HIGH')) . '] ' . ($f['file'] ?? '-') . ': ' . ($f['issue'] ?? ''), array_slice($blocking, 0, 15));
                File::append(
                    "{$workspacePath}/docs/AUDIT_REPORT.md",
                    "\n\n---\n### MACHINE SECURITY GATE OVERRIDE (VERDICT DITOLAK OTOMATIS)\n" . implode("\n", $lines) . "\n\nVERDICT: FAIL\n"
                );
                $this->appendMachineFindingsToJson(
                    $workspacePath,
                    'security',
                    array_map(fn(array $f): string => (string) ($f['file'] ?? '') . ' -> ' . (string) ($f['issue'] ?? ''), array_slice($blocking, 0, 15))
                );
                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $task->id,
                    'employee_slug' => 'system',
                    'employee_name' => 'Machine Gate',
                    'role_title' => 'Verifikasi Keamanan',
                    'level' => 'warning',
                    'progress' => $stageProgress,
                    'message' => 'Machine Security Gate membatalkan VERDICT: PASS Ikram karena masih ada ' . count($blocking) . ' temuan keamanan/log nyata. Otomatis memicu perbaikan!',
                ]);
            }
        }
    }

    /**
     * @param  array<int, string>  $issues
     */
    private function appendMachineFindingsToJson(string $workspacePath, string $source, array $issues): void
    {
        $jsonPath = "{$workspacePath}/docs/audit_findings.json";
        $existing = File::isFile($jsonPath) ? json_decode((string) File::get($jsonPath), true) : [];
        if (!is_array($existing)) {
            $existing = [];
        }
        $findings = is_array($existing['findings'] ?? null) ? $existing['findings'] : [];
        $idx = count($findings);

        foreach ($issues as $issue) {
            $idx += 1;
            $isMobile = (bool) preg_match('/Flutter|Dart|pubspec|playBgm|GoogleFonts|AndroidManifest|ic_launcher|assets\//i', $issue);
            $isWebBackend = (bool) preg_match('/laravel\.log|Controller|sqlite|\.php\b|http:\/\/|CACHE_STORE/i', $issue);
            $isPrdIssue = (bool) preg_match('/docs\/PRD\.md|Kelengkapan PRD/i', $issue);
            $owner = $isPrdIssue ? 'Iyan' : ($isWebBackend && !$isMobile ? 'Alif' : ($isMobile ? 'Iwar' : 'Winda'));
            $findings[] = [
                'id' => 'GATE-' . str_pad((string) $idx, 3, '0', STR_PAD_LEFT),
                'report' => $source === 'security' ? 'audit' : 'uiux',
                'severity' => 'high',
                'owner' => $owner,
                'area' => 'Machine Gate Verification',
                'file' => '',
                'description' => $issue,
                'fix' => $issue,
                'status' => 'open',
            ];
        }

        $existing['auditor'] = $source === 'security' ? 'Ikram (Security Machine Gate)' : 'Adi (QA Machine Gate)';
        $existing['verdict'] = 'FAIL';
        $existing['findings'] = $findings;
        File::put($jsonPath, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function buildUgcPrompt(
        Project $project,
        ProjectTask $task,
        string $workspacePath,
        string $checklist,
        string $attachmentList,
        string $revisionHistory,
        ?string $resumeContinuitySection = null,
        ?string $ownerName = null
    ): string {
        $ownerName = $ownerName ?: $this->resolveOwnerName();
        $employee = $task->employee;
        $slug = $employee?->slug ?? 'ugc_strategist';
        $stackConfig = $project->stack_config_json ?? [];
        $platforms = array_map('strtoupper', (array) ($stackConfig['platforms'] ?? ['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video']));
        $platformLabel = implode(', ', $platforms);
        $niche = (string) ($stackConfig['niche'] ?? 'auto');
        $rawSubtopic = (string) ($stackConfig['subtopic'] ?? 'auto');
        $contentType = (string) ($stackConfig['content_type'] ?? 'video_ugc');
        if ($rawSubtopic === 'auto' && $niche !== 'auto' && ($stackConfig['research_mode'] ?? 'auto') === 'auto') {
            $recentSubs = Project::query()
                ->where('floor', 2)
                ->where('id', '<', $project->id)
                ->where('stack_config_json->niche', $niche)
                ->latest('id')
                ->limit(30)
                ->get(['stack_config_json'])
                ->map(static fn(Project $p): string => (string) ($p->stack_config_json['subtopic'] ?? ''))
                ->filter(static fn(string $s): bool => $s !== '' && $s !== 'auto')
                ->values()
                ->all();
            $subtopic = Floor2ContentCatalog::resolveAutomaticSubtopic($niche, 'auto', $recentSubs, (int) $project->id);
        } else {
            $subtopic = $rawSubtopic;
        }
        $topicTitle = Floor2ContentCatalog::topicsByType()[$contentType]['topic_label'] ?? 'Niche / Genre';
        $topicLabel = Floor2ContentCatalog::topicLabel($contentType, $niche);
        $subtopicLabel = Floor2ContentCatalog::subtopicLabel($niche, $subtopic);
        $focusDescriptor = $subtopic !== 'auto' ? "{$topicLabel} → {$subtopicLabel}" : $topicLabel;
        $rawStyle = (string) ($stackConfig['ugc_style'] ?? 'auto');
        $style = Floor2ContentCatalog::resolveAutomaticStyle(
            $contentType,
            $rawStyle,
            $niche,
            $subtopic,
            "{$project->name} {$project->brief}",
            (int) $project->id
        );
        $styleLabel = Floor2ContentCatalog::styleLabel($contentType, $style);
        $styleGuide = Floor2ContentCatalog::styleGuide($contentType, $style);
        $contentTypeLabel = Floor2ContentCatalog::contentTypes()[$contentType] ?? 'Video UGC';
        $voiceGender = (string) ($stackConfig['voice_gender'] ?? 'auto');
        $resolvedVoice = (string) ($stackConfig['resolved_voice'] ?? Floor2ContentCatalog::resolveNeuralVoice($voiceGender, "{$project->name} {$topicLabel} {$niche} {$project->brief}"));
        $imageRatio = (string) ($stackConfig['image_aspect_ratio'] ?? '4:5');
        $duration = (int) ($stackConfig['duration'] ?? 15);
        $rawEngine = (string) ($stackConfig['video_engine'] ?? 'ai_motion_studio');
        $engine = $rawEngine === 'storyboard_only' ? 'storyboard_only' : 'ai_motion_studio';
        $productUrl = (string) ($stackConfig['product_url'] ?? '');
        $isProductCampaign = Floor2ContentCatalog::isProductCampaign($contentType, $style, $niche, "{$project->name} {$productUrl} {$project->brief}");
        $isBuyingIntentEdu = !$isProductCampaign && Floor2ContentCatalog::isBuyingIntentEduNiche($niche);
        $isKingdomHistory = $contentType === 'youtube_long_doc' && Floor2ContentCatalog::isKingdomHistoryNiche($niche, $subtopic);

        $authenticAssets = [];
        foreach (['docs/client-attachments', 'docs/product-assets'] as $relDir) {
            $absDir = "{$workspacePath}/{$relDir}";
            if (File::isDirectory($absDir)) {
                foreach (File::files($absDir) as $f) {
                    if (str_starts_with(strtolower($f->getFilename()), 'brand-logo.')) {
                        continue;
                    }
                    if (in_array(strtolower($f->getExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $authenticAssets[] = "{$relDir}/" . $f->getFilename();
                    }
                }
            }
        }
        $authenticListText = $authenticAssets !== []
            ? implode("\n", array_map(fn(string $p): string => "- `{$p}`", $authenticAssets))
            : '(Belum ada lampiran foto di docs/client-attachments/ atau docs/product-assets/)';

        $ttsProvider = (string) ($stackConfig['tts_provider'] ?? 'auto');
        $voiceCharacter = (string) ($stackConfig['voice_character'] ?? 'auto');
        $storyCharacters = Floor2ContentCatalog::normalizeStoryCharacters($stackConfig['story_characters'] ?? []);
        $storyCharactersBlock = Floor2ContentCatalog::formatStoryCharactersPrompt($storyCharacters);
        if ($contentType === 'animation_kit' || $ttsProvider === 'gemini_tts') {
            app(MuseVideoService::class)->syncGeminiTtsEnvFile();
        }
        $productAudience = (string) ($stackConfig['product_audience'] ?? 'auto');
        $productAudienceLabel = Floor2ContentCatalog::productAudienceLabel($productAudience);
        $audienceGuidance = match ($productAudience) {
            'male' => 'WAJIB pilih **produk khusus COWOK / PRIA** (misal: parfum cowok EDP tahan lama, shampo anti-ketombe/rambut pria, face wash/pomade/grooming pria, kemeja/jaket/sneakers pria, atau jam tangan/aksesoris pria) — JANGAN pilih skincare/makeup wanita!',
            'female' => 'WAJIB pilih **produk khusus CEWEK / WANITA** (misal: parfum cewek floral/elegan, shampo & hair care wanita, skincare/lipcare/fashion wanita) sesuai topik.',
            'unisex' => 'Pilih **produk UNISEX** (cocok pria & wanita, misal: parfum unisex, shampo anti-rontok unisex, gadget, home living, atau kopi/cemilan).',
            default => 'Rotasikan secara seimbang antara **produk COWOK (parfum/shampo/grooming/outfit pria), produk CEWEK (parfum/shampo/skincare/fashion), & produk UNISEX** — DILARANG terus-menerus hanya memilih skincare wanita!',
        };
        $subtitleStyleRaw = (string) ($stackConfig['subtitle_style'] ?? 'auto');
        $resolvedSubtitleStyle = Floor2ContentCatalog::resolveSubtitleStyle($subtitleStyleRaw, $style, $contentType, "{$project->name} {$topicLabel} {$niche}");
        $watermarkText = trim((string) ($stackConfig['watermark_text'] ?? ''));

        $singleGenderTopic = Floor2ContentCatalog::detectSingleGenderTopic($subtopic, "{$project->name} {$project->brief}");
        $unisexGuardLine = $singleGenderTopic === null && !$isProductCampaign
            ? "\n- **⛔ ATURAN MUTLAK TOPIK UNISEX (`JANGAN SEBUT GENDER SAMA SEKALI!`):** Penyakit/organ/masalah pada topik ini dialami semua orang (laki-laki & perempuan). **DILARANG KERAS menyebut kata `wanita`, `perempuan`, `cewek`, `berhijab`, `pria`, `laki-laki`, atau `cowok`** di mana pun (judul, kicker, fakta, kapsul tengah, naskah voiceover, nama produk pendukung, maupun `#Hashtag`)! Hanya topik biologis eksklusif 1 gender (seperti *haid/kehamilan* atau *jenggot/prostat*) yang boleh menyebut gender!"
            : '';

        $voiceRule = match ($voiceGender) {
            'female' => "Pilihan Suara Vokal: **CEWEK (`id-ID-GadisNeural`)** (Mesin TTS: `{$ttsProvider}`, Karakter: `{$voiceCharacter}`, Desain Subtitle: `{$resolvedSubtitleStyle}`). *(Catatan: Ini HANYA warna suara pembaca narasi — JANGAN menyebut kata wanita/cewek di naskah bila topiknya umum/unisex!)*",
            'male' => "Pilihan Suara Vokal: **COWOK (`id-ID-ArdiNeural`)** (Mesin TTS: `{$ttsProvider}`, Karakter: `{$voiceCharacter}`, Desain Subtitle: `{$resolvedSubtitleStyle}`). *(Catatan: Ini HANYA warna suara pembaca narasi — JANGAN menyebut kata pria/cowok di naskah bila topiknya umum/unisex!)*",
            'random' => $resolvedVoice === 'id-ID-ArdiNeural'
                ? "Pilihan Suara Vokal (Acak → COWOK): **`id-ID-ArdiNeural`** (Mesin TTS: `{$ttsProvider}`, Karakter: `{$voiceCharacter}`, Desain Subtitle: `{$resolvedSubtitleStyle}`). *(HANYA warna vokal narator — JANGAN menyebut gender di naskah bila topik umum/unisex!)*"
                : "Pilihan Suara Vokal (Acak → CEWEK): **`id-ID-GadisNeural`** (Mesin TTS: `{$ttsProvider}`, Karakter: `{$voiceCharacter}`, Desain Subtitle: `{$resolvedSubtitleStyle}`). *(HANYA warna vokal narator — JANGAN menyebut gender di naskah bila topik umum/unisex!)*",
            default => "Pilihan Suara Vokal: **OTOMATIS (`{$resolvedVoice}`)** (Mesin TTS: `{$ttsProvider}`, Karakter: `{$voiceCharacter}`, Desain Subtitle: `{$resolvedSubtitleStyle}`). *(HANYA warna vokal narator — JANGAN menyebut gender di naskah bila topik umum/unisex!)*",
        };

        $nonProductGuard = $isBuyingIntentEdu
            ? <<<PROMPT
🎯 ATURAN EDUKASI ORGANIK + SOLUSI PRODUK, ANIMASI PRODUK & ARAHAN TAUTAN BAWAH (`TANPA KATA BPOM!`):
- Kampanye ini memakai format **{$contentTypeLabel}** pada niche **{$focusDescriptor}** (`{$niche}` / `{$subtopic}`) — tampil sebagai **video edukasi ber-value tinggi**, dan di bagian akhir (`~15–20%` penutup) **WAJIB memberikan solusi praktis menggunakan 1 jenis produk/obat/herbal/salep/pembersih/alat nyata, menampilkan VISUAL ANIMASI 3D/2D PRODUKNYA, serta menutup halus dengan arahan *"cek di tautan bawah"*!**{$unisexGuardLine}
- **VARIASI SOLUSI PRODUK NYATA SANGAT LUAS:** Untuk `kesehatan_tubuh`, variasikan sesuai organ/penyakit **`{$subtopicLabel}`**: **Obat Rumahan, Herbal (Temulawak/Kurkumin Liver, Madu Lambung, Kejibeling Ginjal, Sidaguri Asam Urat, Bawang Hitam), Suplemen (Omega-3, Glucosamine, Magnesium, Bilberry, Zat Besi, Probiotik/Serat), Obat Luar (Salep Antijamur/Eksim/Wasir, Sabun Belerang, Tetes Mata/Telinga, Mouthwash, Cuci Hidung Sinus, Inhaler, Krim/Gel Hangat Otot, Shampo Ketoconazole), atau Alat Kesehatan (Tensimeter, Cek Gula, Nebulizer, Water Flosser, Kaos Kaki Kompresi/Deker)**! Untuk `masalah_rumah`, variasikan **cairan/bubuk/gel pembersih, umpan/obat hama, pasta/cat penambal bocor, filter air, & alat rumah**!
- **⛔ DILARANG KERAS KATA `"BPOM"` DI NASKAH & LAYAR:** Di seluruh voiceover, judul, pill kicker, fakta, kapsul tengah, maupun blok caption, **DILARANG KERAS menyebut kata `BPOM`** (*resmi BPOM*, *pilihan resmi BPOM*, *terdaftar BPOM*, dll.) agar tidak kaku seperti iklan klaim! Cukup sebut jenis/fungsi produknya secara alami lalu tutup santai mengarahkan ke **tautan di bawah** (*"Buat yang butuh [nama umum produk]-nya, cek di tautan bawah, ya."*).
- **BAHASA EDUKATIF AMAN:** Gunakan bahasa informatif wajar (*"membantu meredakan / menjaga fungsi organ / mendukung pemulihan / mencegah kambuh"*, tanpa klaim absolut *"sembuh total 100% dalam 1 hari"*).
PROMPT
            : <<<PROMPT
⛔ ATURAN KETAT NON-PRODUK & KESETIAAN INSTRUKSI (WAJIB DIPATUHI!):
- Kampanye ini **BUKAN iklan jualan skincare, kosmetik, sunscreen, atau produk affiliate Shopee/TikTok**!
- {$ownerName} memilih format **{$contentTypeLabel}** dengan topik/genre **{$focusDescriptor}** (`{$niche}` / `{$subtopic}`) dan style **{$styleLabel}**.
- **100% IKUTI PERINTAH & ANGKA {$ownerName}:** Dilarang mengubah fakta, angka spesifik (misal 4.000 jangan diubah jadi 40.000), urutan poin, atau cerita yang diminta {$ownerName}.
- **DILARANG KERAS** mencari, mengunduh, atau menampilkan skincare, sunscreen, kosmetik, parfum, atau iklan barang Shopee ke `docs/product-assets/` maupun ke dalam gambar/video!
- Jika genre diset `auto`, pilih secara variatif salah satu topik menarik nyata di luar produk jualan — cek proyek Lantai 2 sebelumnya agar topiknya beragam setiap batch, jangan mengulang topik yang sama!
PROMPT;

        $antiClicheHookRule = '- **⛔ LARANGAN KALIMAT PEMBUKA KLISE YANG SAMA TERUS-MENERUS:** **DILARANG KERAS** mengawali naskah dengan kalimat seragam seperti *"Pernah kepikiran gak..."*, *"Pernah terpikir gak..."*, *"Tahukah kamu..."*, *"Tau gak sih..."*, *"Di era sekarang..."*, atau *"Halo guys..."*! Tiap video **WAJIB** dibuka langsung masuk ke konteks temanya: **Sejarah** dibuka dengan tahun kejadian/kronik/konflik nyata; **Misteri/Horor** dibuka dengan suasana tempat/detik kejadian; **Teknologi/Fakta** dibuka dengan kontras angka/paradoks mengejutkan; **Produk Studio** dibuka dengan masalah/hasil nyata spesifik.';

        $toolsDir = storage_path('kantor-ai/tools');
        $venvPy = app(\App\Services\AgyOAuthBridgeService::class)->detectPythonBinary();

        $extraRoleContext = null;
        if ($slug === 'ugc_strategist') {
            $sameNicheTitles = ($niche !== '' && $niche !== 'auto')
                ? Project::query()
                    ->where('floor', 2)
                    ->where('id', '!=', $project->id)
                    ->where('stack_config_json->niche', $niche)
                    ->latest('id')
                    ->limit(70)
                    ->pluck('name')
                    ->filter()
                    ->values()
                    ->all()
                : [];
            $generalFloor2Titles = Project::query()
                ->where('floor', 2)
                ->where('id', '!=', $project->id)
                ->latest('id')
                ->limit(40)
                ->pluck('name')
                ->filter()
                ->values()
                ->all();
            $recentFloor2Titles = array_values(array_unique(array_merge($sameNicheTitles, $generalFloor2Titles)));
            $antiDuplicateBlock = $recentFloor2Titles !== []
                ? "\n- **MEMORI ANTI-DUPLIKAT (WAJIB TOPIK BARU & BERBEDA!):** Berikut topik `{$niche}` yang SUDAH pernah dibuat — **DILARANG mengulang topik/angle yang sama (kombinasikan organ/keluhan/ruangan/material/alat berbeda hingga ribuan variasi unik!)**:\n  - " . implode("\n  - ", array_slice($recentFloor2Titles, 0, 80))
                : '';

            if ($isProductCampaign) {
                $extraRoleContext = "## ASET PRODUK ASLI, SEGMEN PRODUK ({$productAudienceLabel}) & RISET STYLE (FAST-TRACK <= 90 DETIK!)\n{$authenticListText}\nInstruksi Khusus Raka:\n- **⚡ KECEPATAN KILAT (`<= 90 DETIK`):** **DILARANG** menjalankan `ls .gemini/skills` atau membaca file skill koding Dito (`remotion-motion-studio/*`, `ugc-video-studio/*`)! Tulis `docs/PRODUCT_RESEARCH.md` (`<= 60 baris` poin padat) dan `docs/UGC_BRIEF.md` (`<= 85 baris` tabel adegan padat) **SEKALIGUS secara paralel dalam 1 giliran**!\n- **Segmen Target Produk:** {$audienceGuidance}\n- **Riset Style & Produk Terlebih Dahulu:** Analisis format **{$contentTypeLabel}**, niche **{$topicLabel}**, sub-topik **{$subtopicLabel}**, dan style **{$styleLabel}** ({$styleGuide}). Jika niche diset `auto`, prioritaskan kategori bernilai tinggi seperti **Parfum, Shampo/Haircare, Grooming Pria/Wanita, Fashion, atau Gadget** secara variatif (cek proyek sebelumnya agar tidak berulang!).\n- **🇮🇩 BAHASA KREATOR INDONESIA NATURAL SEJAK BRIEF:** Tulis poin manfaat & hook di `PRODUCT_RESEARCH.md` dan `UGC_BRIEF.md` memakai bahasa review jujur kreator Indonesia sehari-hari (**DILARANG** menyalin kalimat brosur iklan terjemahan kaku seperti *\"Diformulasikan secara khusus untuk memberikan...\"*!).\n- Jika sudah ada foto produk asli di atas (`docs/client-attachments/`), JANGAN ganti ke produk lain; pelajari & catat detail fisik kemasan/label/merek persisnya di `docs/PRODUCT_RESEARCH.md` & `docs/UGC_BRIEF.md`.\n- Jika belum ada foto produk asli, cari **foto fisik produk BERSIH** (BOTOL/KEMASAN NYATA — **DILARANG** mengunduh banner promo penuh teks marketplace/Shopee seperti `✓ Membersihkan` atau badge diskon!) memakai: `{$venvPy} {$toolsDir}/fetch_product_assets.py --workspace . --query \"<nama merek & produk terbaru>\" --max 3` (atau tambah `--url <image_url>`). **WAJIB panggil `read_file` ke `docs/product-assets/product-1.jpg` (dst.)** dan **HAPUS** file yang berupa poster banner teks!\n{$antiClicheHookRule}{$antiDuplicateBlock}\n- {$voiceRule}";
            } else {
                $isSilentMetaphorMode = in_array($style, ['2d_metafora_bisu', '3d_metafora_bisu'], true) || $niche === 'cerita_bisu_metafora';
                $silentMetaphorRakaRule = $isSilentMetaphorMode
                    ? "\n- **🎬 ATURAN WAJIB ANIMASI CERITA BISU METAFORA (`3d_metafora_bisu` — 100% TANPA VO, WAJIB DUNIA & OBJEK 3D BERBEDA-BEDA TIAP VIDEO!):**\n"
                    . "  1. **⛔ ANTI MONOTON — JANGAN ITU-ITU TERUS (VARIASI BERGANTIAN TIAP VIDEO!):** Boleh sesekali memakai latar jalanan malam hujan / halte / jembatan / padang bunga **jika memang cocok persis dengan cerita**, tapi **JANGAN diulang terus-terusan beruntun di setiap video**! Setiap video cerita bisu (`44–56 detik`, **100% TANPA VOICEOVER** — murni visual + BGM + Foley SFX) wajib memvariasikan **dunia latar 3D, objek metafora fisik utama, jenis rintangan, warna baju tokoh, label meter (`%`), & latar resolusi** agar penonton selalu terasa segar mengikuti sub-topik `{$subtopicLabel}` (cek riwayat proyek terakhir di atas agar tidak sama berturut-turut!).\n"
                    . "  2. **CONTOH PETA DUNIA & OBJEK UNIK SESUAI SUB-TOPIK (PILIH/KEMBANGKAN YANG 100% COCOK CERITA!):**\n"
                    . "     - *Overthinking / Pikiran:* Kamar tidur malam 3D + jam dinding raksasa + bola-bola pikiran melayang memenuhi kamar → membuka jendela fajar memecah bola jadi burung/kupu-kupu cahaya!\n"
                    . "     - *Bandingkan Diri / Sosmed:* Jalur lari / labirin kaca 3D + layar HP holografik raksasa pamer trofi orang lain → mematikan layar & merawat tunas sendiri sampai tumbuh taman cahaya!\n"
                    . "     - *Keluarga / Pengorbanan:* Stasiun kereta senja / jalan pulang + payung sobek, kotak bekal hangat, & koper berat → membuka pintu rumah kayu hangat berpendar cahaya!\n"
                    . "     - *Kegagalan & Bangkit:* Bengkel tembikar / puncak bukit + guci/menara karya yang berkali-kali runtuh → menyambung retakan dengan cahaya emas (*Kintsugi*) hingga berdiri kokoh di cahaya pagi!\n"
                    . "     - *Kesepian & Harapan:* Taman kota sunyi / hutan pinus + bangku besi, lilin kecil dijaga dua tangan, & kucing kecil → lampion-lampion menyala hangat satu per satu!\n"
                    . "     - *Kerja Keras & Rezeki:* Ladang tanah kering retak / tanjakan kota + gerobak dorong / ember air & bibit → air menetes menghidupkan mata air & pohon buah keemasan!\n"
                    . "     - *Perjuangan / Semangat:* Tangga batu gunung berkabut + ransel berisi batu beban raksasa + lentera → mencapai puncak awan keemasan saat matahari terbit!\n"
                    . "  3. **RANCANG 5 ELEMEN VISUAL KUNCI DI `docs/TOPIC_RESEARCH.md` & `docs/UGC_BRIEF.md`:** (a) **Label Meter Unik** (variasikan: `HARAPAN`, `TENANG`, `FOKUS`, `SABAR`, `PERCAYA DIRI`, `RINDU`, `TEKAD`, `SEMANGAT` — JANGAN selalu `TENAGA`!) + kurva `%`; (b) **Set Lingkungan 3D & Properti Metafora Fisik Unik** (bukan copy-paste halte/jembatan!); (c) **Bentuk Rintangan Fisik Unik** (boleh proyektil kata, batu beban, layar HP, jam berdetak, ombak, guci pecah, angin dingin — sesuai cerita!); (d) **Titik Balik & Resolusi Visual Sebab-Akibat 100% Jelas Tanpa Suara**; (e) **1 Kalimat Penutup (`ending_quote`, 8–15 kata Bahasa Indonesia hangat, alami, puitis — tidak kaku!)**."
                    : '';
                $isCreatorEduNiche = in_array($niche, ['edukasi_kreator', 'edukasi_fb_pro'], true);
                $isFbProTopic = $niche === 'edukasi_fb_pro' || str_starts_with($subtopic, 'fb_pro_');
                $fbProRakaNote = $isFbProTopic
                    ? "\n  3. **FOKUS KHUSUS FACEBOOK PRO (`FB Pro`):** Wajib pakai konteks & istilah asli **Facebook Mode Profesional** (Dasbor Profesional, status *Rekomendasi Halaman/Profil*, Reels vs Video Panjang/VOD, Iklan In-Stream, Bintang, Langganan, KPM / Konten Tidak Asli, watermark aplikasi lain, setting akun payout & pajak) dengan contoh `SALAH vs BENAR` yang relevan bagi kreator FB Pro Indonesia! **DILARANG** menyarankan *follow-to-follow*, *like-back*, spam komentar, atau janji nominal gaji pasti."
                    : '';
                $edukasiKreatorRakaRule = $isCreatorEduNiche
                    ? "\n- **🎬 ATURAN WAJIB KONTEN EDUKASI KREATOR & TIPS VIRAL (`{$niche}` — PRAKTIS, BERBASIS CONTOH NYATA & AMAN MONETISASI!):**\n"
                    . "  1. **WAJIB BUKAN TEORI ABSTRAK — BERI CONTOH `BEFORE vs AFTER` NYATA:** Tiap video wajib menyertakan perbandingan nyata yang langsung bisa ditiru kreator Indonesia — misal **kalimat hook jelek vs hook bagus**, **judul sepi vs judul bikin klik**, **rumus hashtag (niche + topik + audiens, bukan asal `#fyp`)**, **durasi ideal per format**, **pola jam upload + tes konsistensi**, **grafik retensi 0–3 detik**, atau **kesalahan nyata yang bikin views mentok**!\n"
                    . "  2. **ARAHAN VISUAL INFOGRAFIS & SIMULASI JELAS:** Rancang adegan visual konkret (mockup layar HP/feed, kartu `SALAH vs BENAR`, kurva retensi naik/turun, perbandingan durasi & jam upload, komposisi hashtag 3-lapis, tombol play/stop-scroll) — **ZERO iklan produk Shopee/skincare/affiliate**, dan **ZERO janji palsu \"pasti jutaan views\" atau engagement-bait spam** (agar 100% aman monetisasi YouTube & Facebook)!{$fbProRakaNote}"
                    : '';
                $buyingIntentRakaRule = $isBuyingIntentEdu
                    ? "\n- **KOMPOSISI EMAS KONTEN EDUKASI (`80% PENJELASAN & TIPS MANDIRI` : `20% SOLUSI PRODUK + ANIMASI PRODUK + TAUTAN BAWAH — TANPA KATA BPOM!`):**\n"
                    . "  1. **80% Utama (Hook Manusia Sehari-hari Utuh + Bedah Mekanisme Tubuh/Masalah + 2–3 Tips Mandiri):** Pada **Adegan 1 (Hook Keluhan Harian)**, arahkan visual menampilkan **tokoh manusia normal utuh berambut & berpakaian di situasi nyata sehari-hari** (mis. mata berat mengantuk & perut bulat kekenyangan habis makan di meja makan, leher pegal di meja kerja, terbangun subuh di kasur — **DILARANG** mengarahkan manekin kepala gundul atau bedah organ dalam di Adegan 1!). Barulah mulai **Adegan 2 dst.** arahkan fokus makro ke organ dalam/pembuluh/sel/pipa rumah, diikuti **2–3 tips penanganan mandiri harian**!\n"
                    . "  2. **20% Penutup (Solusi Produk + Visual Animasi Produk + Jembatan Halus `Cek Tautan di Bawah` — TANPA Kata `BPOM`!):** Di adegan akhir (`~15–20%`), hubungkan secara alami ke **1 jenis produk/obat/herbal/salep/pembersih/alat solusi nyata** beserta **arahan bentuk visual animasi 3D/2D produknya** (misal tube krim gel, botol herbal/tetes, bubuk pembersih pipa, alat terapi) dan penutup santai menuju **tautan di bawah** (**DILARANG KERAS** memakai kata *BPOM* / *resmi BPOM*!). Cantumkan nama umum produk & kata kunci Shopee-nya di akhir `docs/UGC_BRIEF.md`."
                    : ($contentType === 'youtube_long_doc'
                        ? ($isKingdomHistory
                            ? (function () use ($duration, $topicLabel, $subtopicLabel): string{
                                $ytMinSec = max(480, $duration);
                                $ytMinMin = (int) round($ytMinSec / 60);
                                return "\n- **👑 ATURAN KHUSUS RISET DOKUMENTER SEJARAH KERAJAAN BESAR YOUTUBE 16:9 (`youtube_long_doc` • MINIMAL {$ytMinMin} MENIT — BOLEH 15–25+ MENIT AGAR CERITA UTUH!):**\n"
                                    . "  1. **PRIORITAS KERAJAAN BESAR NUSANTARA, ASIA & DUNIA (`{$topicLabel}` → `{$subtopicLabel}`):** Jika wilayah luar negeri, prioritaskan **Kerajaan/Kekaisaran Besar Asia** (Dinasti Qin/Han/Tang/Ming/Qing Tiongkok, Kekaisaran Mongol, Kesultanan Mughal India, Jepang Era Shogun, Joseon Korea, Khmer Angkor, Kesultanan Ottoman/Persia) serta peradaban besar Dunia (Romawi, Bizantium, Mesir Firaun, Aleksander Agung, Inca/Aztec). Untuk Indonesia, prioritaskan Majapahit, Sriwijaya, Kutai, Tarumanegara, Mataram Kuno, Singasari, Pajajaran, Samudera Pasai, Demak, Mataram Islam, Aceh, Gowa-Tallo, Ternate-Tidore.\n"
                                    . "  2. **100% SEJARAH NYATA TERVERIFIKASI & CERITA UTUH LENGKAP (DILARANG MEMANGKAS KRONOLOGI!):** Susun kronologi lengkap dari awal berdiri, raja/tokoh kunci, prasasti/catatan penting, strategi maritim/militer/ekonomi, konflik/ekspedisi perang, hingga kemunduran dan keruntuhannya dalam **10–18 bab (`>= {$ytMinMin} menit`, sangat boleh 15–25+ menit / `60–115+` beat visual dinamis)**! Jangan memangkas peristiwa penting demi mengejar durasi tertentu — pisahkan tegas bukti prasasti/arkeologi nyata vs catatan *Babad/Hikayat*.\n"
                                    . "  3. **TEMUAN NYATA MASA LAMPAU (FOTO ARTEFAK & SITUS ASLI) + SUMBER KREDIT WAJIB:** Karena masa lampau tidak punya rekaman CCTV, `~75%–85%` video adalah **animasi 2D/2.5D HTML+GSAP super hidup & interaktif** (peta wilayah mengembang, armada kapal/pasukan bergerak, adegan tokoh berakting detail di istana/medan perang), diselingi **`6–10` foto asli resolusi tinggi bebas watermark (Wikimedia Commons / Museum)** berupa **temuan artefak nyata (prasasti, koin kuno, patung, mahkota, manuskrip, situs candi/benteng saat ini)** lengkap dengan **nama sumber kredit eksak** untuk ditampilkan jujur di layar (`FOTO ASLI` untuk benda artefak/prasasti, `FOTO LOKASI` untuk kondisi situs hari ini) dan di deskripsi YouTube!";
                            })()
                            : (function () use ($duration, $topicLabel, $subtopicLabel): string{
                                $ytMinSec = max(480, $duration);
                                $ytMinMin = (int) round($ytMinSec / 60);
                                return "\n- **🎬 ATURAN KHUSUS RISET DOKUMENTER PANJANG YOUTUBE 16:9 (`youtube_long_doc` • MINIMAL {$ytMinMin} MENIT — BOLEH 15–25+ MENIT AGAR CERITA UTUH!):**\n"
                                    . "  1. **100% KISAH NYATA TERVERIFIKASI (ZERO KARANGAN!):** Riset kasus nyata terpercaya sesuai pilihan wilayah (`{$topicLabel}`) & sub-topik (`{$subtopicLabel}`) — mencakup kasus belum terpecahkan, kasus lama yang akhirnya terpecahkan (2 tahun hingga puluhan tahun kemudian), kasus viral terbaru, pembunuhan berantai (disajikan aman monetisasi), kasus plot twist pelaku, atau kasus dengan rekaman asli (911/119/ATC/CCTV/sidang). Catat kronologi lengkap (tanggal, lokasi, tokoh nyata, bukti forensik, plot twist, status terkini) untuk **10–18 bab (`>= {$ytMinMin} menit`, sangat boleh 15–25+ menit bila kisahnya utuh)**!\n"
                                    . "  2. **ARSIP FOOTAGE ASLI + KREDIT SUMBER WAJIB (BERLAKU DI SEMUA SUB-TOPIK!):** Di **SEMUA sub-topik** (belum terpecahkan, kasus lama terpecahkan, viral terbaru, plot twist, dll.), kapan pun kasus punya **foto asli, video/CCTV asli, atau rekaman suara asli (911/119/ATC/sidang)** yang sesuai naskah, **WAJIB dimasukkan** (tidak perlu menunggu sub-topik khusus rekaman!) lengkap dengan **nama sumber kredit eksak** untuk ditampilkan **DI DALAM VIDEO (on-screen)** sekaligus di **deskripsi YouTube**! Bila bagian tertentu tidak punya footage asli, tandai jelas agar Dito membuat **animasi HTML+GSAP 2.5D detail (`ANIMASI ILUSTRASI`)**.";
                            })())
                        : '');
                $extraRoleContext = "## RISET TOPIK, FAKTA & KONSEP EDITORIAL (FAST-TRACK <= 90 DETIK!)\n{$nonProductGuard}\nInstruksi Khusus Raka:\n- **⚡ KECEPATAN KILAT (`<= 90 DETIK`):** **DILARANG** menjalankan `ls`, `find .gemini`, atau membaca file skill koding Dito (`remotion-motion-studio/*`, `ugc-video-studio/*`)! Cukup maksimal `1` panggilan `search_web` singkat bila butuh angka fakta spesifik, lalu langsung tulis **`docs/TOPIC_RESEARCH.md` (ringkas `<= 65 baris` poin padat & LENGKAP!)** dan **`docs/UGC_BRIEF.md` (ringkas `<= 95 baris` tabel adegan + objek visual wajib)** **SEKALIGUS secara paralel dalam 1 giliran**!\n- **🎯 ATURAN MUTLAK JUDUL NATURAL, NYAMBUNG 100% DENGAN ISI, & ANTI JUDUL KOLON (`:` / SKRIPSI) DI SEMUA TEMA:**
  - Buat **1 kalimat judul tunggal yang langsung menohok rasa penasaran / emosi penonton dan 100% menyambung ke isi video** (`32–68 karakter`) — **⛔ DILARANG KERAS** memakai format dua judul dipisah titik dua (`:`) apalagi menempelkan metafora aneh di depan seperti ❌ *\"Kisah Bola di Bawah Air: Kenapa Semakin Dipaksa Lupa, Pikiran Justru Makin Berat?\"* (itu terdengar tidak nyambung & kaku seperti judul esai/makalah!).
  - Analogi visual (mis. bola di bawah air, dua benih, gelas retak) cukup menjadi **cerita & visual di dalam video**, BUKAN ditempel kaku pakai titik dua di judul! Contoh judul yang benar, natural, & langsung nyambung: ✅ *\"Kenapa Semakin Dipaksa Lupa, Pikiran Malah Makin Berat?\"*, ✅ *\"Dua Benih yang Sama, Tapi Nasibnya Berubah Total Gara-Gara Satu Batu\"*, ✅ *\"Kenapa Habis Makan Siang Mata Langsung Berat Banget?\"*, ✅ *\"Kenapa Laut Jawa Dulu Bukan Milik Indonesia Sebelum 1957?\"*.
- Riset **1 topik konkret, tajam, akurat, LENGKAP informasinya (sebab-akibat utuh, mekanisme/kronologi konkret, contoh/kontras nyata, & hikmah/solusi tuntas — anti dangkal!), & memancing rasa penasaran** sesuai genre **{$topicLabel}** (`{$niche}` / sub-topik `{$subtopicLabel}`) & gaya visual **{$styleLabel}** ({$styleGuide}).{$buyingIntentRakaRule}{$edukasiKreatorRakaRule}{$silentMetaphorRakaRule}\n- **🇮🇩 ANTI TERJEMAHAN HARFIAH & ANTI KATA KBBI KAKU (`JANGAN PAKSA \"SEPAK MULA\"`!) + WAJIB AKURAT ATURAN/FAKTA DI SEMUA TEMA:** Saat meriset pada tema apa pun (**Masalah Rumah, Kesehatan, Sepak Bola/Olahraga, Sejarah, Politik/Geopolitik, Teknologi/AI/Sains, Bisnis/Keuangan, Horor/Mistis, maupun Komedi**), tulis istilah yang benar-benar dipakai orang Indonesia sehari-hari di `TOPIC_RESEARCH.md` & `UGC_BRIEF.md`: pertahankan kata populer yang sudah akrab seperti **`kick-off` (DILARANG menulis *\"sepak mula\"*!)**, `offside`, `hat-trick`, `clean sheet`, `blunder`, `server cloud`, `sistem AI`; hindari terjemahan kaku (*\"ruang paruh\"*, *\"kotak enam yard\"*, *\"perangkap air U\"*, *\"bantalan hidung\"*); dan **pastikan aturan teknis/olahraga/fakta 100% akurat** (mis. di sepak bola bola *kick-off* tidak bisa langsung jadi gol bunuh diri tanpa dioper ke rekan setim dulu!).\n{$antiClicheHookRule}{$antiDuplicateBlock}\n- Tuangkan riset fakta lengkap, poin-poin inti per adegan (`6–14` adegan/beat hidup; durasi pilihan user adalah patokan minimal & boleh lebih panjang hingga `+50%–65%` agar informasi utuh & cerita bernapas natural!), sudut pembuka unik, & **daftar objek visual wajib per adegan yang `100%` sinkron dengan poin narasi dan sesuai ciri khas style `{$styleLabel}`** ke **`docs/TOPIC_RESEARCH.md`** dan **`docs/UGC_BRIEF.md`**.\n- **TIDAK PERLU** mengunduh foto produk jualan atau membuat `docs/product-assets/product-*.jpg`.\n- {$voiceRule}";
            }
        } elseif ($slug === 'ugc_script') {
            $inlineSintaDocs = [];
            foreach (['docs/UGC_BRIEF.md', 'docs/UGC_STRATEGY.md', 'docs/TOPIC_RESEARCH.md', 'docs/PRODUCT_RESEARCH.md'] as $relDoc) {
                $absDoc = "{$workspacePath}/{$relDoc}";
                if (File::isFile($absDoc)) {
                    $inlineSintaDocs[] = "### Isi `{$relDoc}` (Disematkan Langsung untuk Start Cepat):\n" . mb_substr(trim((string) File::get($absDoc)), 0, 8000);
                }
            }
            $sintaEmbeddedContext = $inlineSintaDocs !== []
                ? "\n\n## ⚡ KONTEKS RISET & BRIEF RAKA SIAP PAKAI (FAST-TRACK <= 90 DETIK — LANGSUNG TULIS OUTPUT!)\n"
                . "- **DILARANG MEMBACA ULANG & DILARANG `ls`:** Seluruh isi `docs/UGC_BRIEF.md` & `docs/TOPIC_RESEARCH.md` sudah disematkan penuh di bawah! **DILARANG** memanggil `read_file` ulang pada file tersebut, **DILARANG** menjalankan perintah shell `ls`/`find`, dan **DILARANG** membaca `.gemini/skills/*`!\n"
                . "- **LANGSUNG TULIS PARALEL DALAM 1 GILIRAN:** Langsung tulis **`docs/UGC_SCRIPT.md` (ringkas `<= 80 baris`)**, **`docs/UGC_VIDEO_PLAN.json`**, dan **`docs/CAPTION_PACK.md`** secara paralel dalam 1 giliran agar tahap naskah tuntas cepat (`<= 90 detik`)!\n\n"
                . implode("\n\n", $inlineSintaDocs)
                : '';

            $isYtLongDocScript = $contentType === 'youtube_long_doc';
            $effDuration = $isYtLongDocScript ? max(480, $duration) : $duration;
            $targetWordsMin = max(18, (int) round($effDuration * ($isYtLongDocScript ? 2.2 : 2.1)));
            $targetWordsMax = max(35, (int) round($effDuration * ($isYtLongDocScript ? 3.8 : 3.5)));
            $ytBeatMin = max(40, (int) round($effDuration / 14));
            $ytBeatMax = max(70, (int) round($effDuration / 8));
            $sceneTargetCount = $isYtLongDocScript
                ? "{$ytBeatMin}–{$ytBeatMax}"
                : max(6, min(18, (int) round($duration / 7) + 2));
            $nonProductNote = $isProductCampaign
                ? "\n- **⛔ LARANGAN KERAS MENYEBUT NOMINAL HARGA DI NASKAH (`ANTI PENONTON KABUR`):** **DILARANG** menyebutkan angka/nominal harga apa pun di dalam dialog, `UGC_SCRIPT.md` dialog, maupun `voiceover_text` (`Rp...`, `ratusan ribu`, `puluhan ribu`, `350 ribuan`, `39 ribuan`, `harga segini`, dll) serta kosongkan `\"price_tag\": \"\"`! Biarkan penonton terpikat oleh manfaat, aroma/kualitas, & pengalaman nyata lalu penasaran cek promo sendiri di keranjang/tautan profil (*\"cek promo hari ini di keranjang atau tautan profil\"*) — kecuali {$ownerName} eksplisit mencantumkan angka harga yang harus diucapkan di brief/revisi."
                : "\n{$nonProductGuard}\n- Tulis naskah slide/voiceover sesuai topik fakta/genre pada `docs/TOPIC_RESEARCH.md` & `docs/UGC_BRIEF.md` (BUKAN review produk/keranjang kuning!).";
            $fbViralEdukasiRule = in_array($niche, ['masalah_rumah', 'kesehatan_tubuh'], true)
                ? "\n- **🔥 FORMULA WAJIB EDUKASI ORGANIK (`80% EDUKASI & TIPS` : `20% SOLUSI PRODUK + ANIMASI PRODUK + CEK TAUTAN BAWAH — TANPA KATA BPOM!`):**\n"
                . "  1. **0%–15% (Hook Keluhan Sehari-hari yang *Relatable* — VISUAL MANUSIA UTUH BERPAKAIAN & BERAMBUT, BUKAN BEDAH ORGAN!):** Buka langsung dengan situasi/keluhan nyata sehari-hari (dilarang *\"Halo teman-teman\"* / *\"Tahukah kamu\"*). Untuk `visual_direction` Adegan 1 (situasi/keluhan harian seperti mata ngantuk habis makan, perut kekenyangan, haus, bangun loyo, leher pegal), **WAJIB arahkan visual menampilkan tokoh manusia utuh berambut & berpakaian (`Kantor3D.everydayPerson3D` di 3D) dengan ekspresi & bahasa tubuh nyata (mis. mata berat mengantuk + perut bulat kekenyangan di balik baju + meja makan) TANPA bedah organ dalam / TANPA manekin gundul leher terkelupas / TANPA rusuk kaca!**\n"
                . "  2. **15%–55% (Penjelasan Tubuh / Penyakit / Masalah yang Hangat & Mudah Dicerna — BARU MASUK VISUAL ORGAN DALAM / PEMBULUH / SEL):** Barulah mulai Adegan 2 dst. saat menjelaskan apa yang terjadi di dalam tubuh/rumah, arahkan visual *zoom-in* makro ke organ dalam, pembuluh darah, sel, atau pipa rumah!\n"
                . "  3. **55%–80% (2–3 Tips Mandiri Harian yang Bermanfaat):** Berikan 2–3 langkah praktis di rumah yang bikin penonton suka, *Save*, & *Share*.\n"
                . "  4. **80%–100% (Solusi Produk + Animasi 3D/2D Produknya + Halus `Cek di Tautan Bawah` — ZERO KATA `BPOM`!):** Pada 1–2 adegan terakhir (`~15–20%`), jelaskan secara halus dan edukatif solusi memakai **jenis produk/obat/herbal/salep/pembersih/alat terkait** beserta cara kerjanya, tampilkan **visual animasi 3D/2D produknya** yang jelas & detail, lalu tutup santai mengarahkan ke tautan di bawah (contoh: *\"Buat yang butuh [nama umum produk]-nya, bisa cek di tautan bawah, ya.\"* — tanpa menyebut harga!). **⛔ DILARANG KERAS** menulis atau mengucapkan kata **`BPOM`** (*resmi BPOM*, *pilihan BPOM*, *terdaftar BPOM*) di voiceover, judul, kicker, fakta, kapsul 3D, maupun di `docs/CAPTION_PACK.md`!"
                : (in_array($niche, ['edukasi_kreator', 'edukasi_fb_pro'], true)
                    ? "\n- **🎬 FORMULA WAJIB NASKAH EDUKASI KREATOR & TIPS VIRAL (`{$niche}` — LANGSUNG PRAKTIK, ANTI TEORI KOSONG & ZERO BAIT!):**\n"
                    . "  1. **0%–15% (Hook Masalah Nyata Kreator):** Langsung buka dengan kontras/masalah yang langsung dirasakan kreator (mis. *\"Baru tiga detik, penonton sudah langsung swipe — ini biasanya salahnya.\"*), TANPA basa-basi!\n"
                    . "  2. **15%–80% (Bedah Konkret + Contoh `SALAH vs BENAR`):** Wajib sebutkan **contoh nyata yang bisa langsung dipakai** — perbandingan kalimat *before vs after*, contoh formula judul/hashtag spesifik (3–5 hashtag relevan, bukan spam `#fyp #viral`), rentang angka realistis (mis. durasi Shorts/Reels/TikTok, jendela jam upload untuk diuji di analitik sendiri), atau alasan algoritma/retensi dengan bahasa obrolan sederhana!\n"
                    . "  3. **80%–100% (Checklist Praktis yang Bikin Orang Simpan & Praktikkan):** Tutup dengan 1 langkah aksi sederhana yang jelas untuk langsung dicoba di video berikutnya. **⛔ DILARANG** menyelipkan iklan produk Shopee/skincare, **DILARANG** janji palsu (*\"pasti tembus 1 juta views\"*), dan **DILARANG** *engagement-bait* (*\"komen 1 kalau setuju\"*)!"
                    . (($niche === 'edukasi_fb_pro' || str_starts_with($subtopic, 'fb_pro_'))
                        ? "\n  4. **KHUSUS `FB Pro` (Facebook Mode Profesional):** Pastikan contoh & langkah merujuk langsung ke fitur FB Pro (Dasbor Profesional, status rekomendasi, Reels/Video Panjang/In-Stream/Bintang, hindari KPM & reupload ber-watermark, setting payout/pajak). **DILARANG** menyarankan *saling follow/saling komen* atau menjanjikan gaji pasti!"
                        : '')
                    : '');
            $isSilentMetaphorScript = in_array($style, ['2d_metafora_bisu', '3d_metafora_bisu'], true) || $niche === 'cerita_bisu_metafora';
            $silentMetaphorSintaRule = $isSilentMetaphorScript
                ? "\n- **🎬 ATURAN MUTLAK NASKAH CERITA BISU TANPA VO (`3d_metafora_bisu` — MENGECUALIKAN SYARAT VOICEOVER & WAJIB DUNIA UNIK!):**\n"
                . "  - **WAJIB SET DI `docs/UGC_VIDEO_PLAN.json`:** `\"content_type\": \"animation_3d_code\"`, `\"style_key\": \"3d_metafora_bisu\"`, `\"no_voiceover\": true`, `\"voice_mode\": \"none\"`, `\"voiceover_text\": \"\"`, `\"subtitle_style\": \"none\"`, `\"hide_top_title\": true`, `\"bgm_track\": \"bgm_story_piano.wav\"`, `\"bgm_volume\": 1.35`, `\"duration\": " . max(44, min(60, $duration)) . "`, `\"meter_label\": \"<LABEL METER UNIK SESUAI CERITA>\"`, dan `\"ending_quote\": \"<1 KALIMAT PENUTUP 8-15 KATA HANGAT & ALAMI>\"`!\n"
                . "  - **⛔ VARIASI DUNIA & OBJEK (JANGAN ITU-ITU TERUS!) + WAJIB LANGSUNG PAHAM DALAM 3 DETIK TANPA SUARA:** Boleh sesekali memakai jalanan hujan/jembatan bila memang pas dengan naskah, tapi **jangan memakai set halte + jembatan yang sama terus-terusan**! Susun **`6–8` adegan visual bersambung** di `scenes[]` yang **latar ruang, objek metafora fisik, cuaca/SFX, & resolusi akhirnya 100% mengikuti `docs/UGC_BRIEF.md`** (mis. kamar tidur + jam raksasa + jendela fajar; stasiun kereta + payung + pintu rumah hangat; bengkel tembikar + guci retak emas; tangga batu gunung + batu beban + puncak awan; ladang kering + ember air + pohon buah; taman lampu + lilin + lampion; labirin layar HP + benih cahaya; atau jalanan malam/dermaga jika cocok!). Tiap adegan **WAJIB** punya rantai sebab-akibat fisik yang langsung dimengerti mata tanpa dibacakan (`[Tokoh melakukan aksi X] -> [Terjadi reaksi fisik Y] -> [Meter % berubah karena Y]`), **DILARANG** metafora abstrak yang membingungkan, dan **`ending_quote` WAJIB menyimpulkan persis aksi klimaks & resolusi yang baru dilihat penonton**!\n"
                . "  - **DILARANG MENULIS NARASI VO!** Kosongkan `voiceover_text` dan `scenes[i].voiceover_segment: \"\"`! Tiap adegan wajib punya: `duration_seconds` (`5–9` detik, total `44–56` detik), `title`, `visual_direction` super detail (posisi kamera, suasana/cuaca, objek metafora 3D spesifik, akting mikro sebab-akibat tokoh), `meter_from`, `meter_to`, `world_sign` (opsional jika relevan), `word_projectile` (opsional jika relevan), `sfx_cue` (pilih sesuai suasana nyata — pakai `rain_gentle` HANYA jika adegannya hujan; gunakan `clock_tick`, `wind_gust`, `footsteps`, `wood_snap`, `rock_crack`, `glass_shatter`, `door_slam`, `water`, `crash_impact`, `deep_impact`, `chime_sparkle`, `bird_morning` sesuai kejadian fisik!), dan array `sfx_events: [{\"at_sec\": 1.5, \"sfx\": \"...\"}]`!\n"
                . "  - Tulis `docs/UGC_SCRIPT.md` sebagai **Skenario Visual Bisu + Daftar Dunia/Objek 3D Unik, Kurva Meter (%), Foley SFX & 1 Kalimat Penutup**, dan tulis `docs/CAPTION_PACK.md` singkat alami (`10–22` kata + `4–5 #Hashtag`)."
                : '';
            $fullCanvasStoryStyles = [
                '3d_metafora_bisu',
                '2d_metafora_bisu',
                '2d_cerita_akar',
                '2d_code_cerita_akar',
                '2d_duel_diorama',
                '2d_orbit',
                '2d_batin',
                '2d_peta',
                '2d_suar',
                '2d_pelita',
                '2d_senyap',
                '2d_merinding',
                '2d_lawas',
                '2d_lilin',
                '2d_jelaga',
                '2d_teduh',
                '2d_pendar',
                '2d_lidi',
                '2d_piksel',
                '2d_anime_lofi',
                '2d_code_komik',
                '3d_code_palung',
                '3d_code_worldforge',
                '3d_code_cinestory',
                '3d_code_storybook',
                '3d_code_character_flow',
                '3d_code_paperworld',
                '3d_code_voxelverse',
                '3d_code_pixelstory',
            ];
            $hideTopTitleLiteral = in_array($style, $fullCanvasStoryStyles, true) ? 'true' : 'false';
            $isCeritaAkarCaption = in_array($style, ['2d_cerita_akar', '2d_code_cerita_akar'], true);
            $captionLengthRule = $isCeritaAkarCaption
                ? "KHUSUS STYLE `2d_cerita_akar` — SUPER PENDEK `8–18 KATA` (`1 KALIMAT PENDEK` SAJA) YANG RINGAN & MEMANCING ORANG KOMEN! (✅ *\"Yang bikin capek seringnya bukan jalannya, tapi keseringan lihat pencapaian orang lain. Ada yang lagi gini juga?\"* • *\"Niatnya cek HP 5 menit, rekor terlama kamu scroll sampai jam berapa?\"* • *\"Siapa yang masuk minimarket niat beli satu barang, keluar malah bawa dua kantong?\"* — **DILARANG** bikin caption panjang 2–3 kalimat atau ceramah!)"
                : "RINGKAS `12–28 KATA` / `1–2 KALIMAT BIASA` — NATURAL, SANTAI, GAMPANG DIMENGERTI, ANTI CAPTION ROBOT AI!";
            $isComedyGenre = in_array($niche, ['komedi_parodi', 'komedi_meme'], true);
            $isHorrorGenre = ($niche === 'mistis_horor');
            $isNostalgiaGenre = ($niche === 'kenangan_masa_kecil');
            $genreStoryMastery = '';
            if ($isComedyGenre) {
                $genreStoryMastery = "\n- **😂 ATURAN WAJIB KOMEDI ANTI-GARING (HARUS BENERAN LUCU & BIKIN BETAH NONTON!):**\n"
                    . "  - **Bercerita seperti teman tongkrongan yang jago melucu**, BUKAN gaya laporan proyek pasif (*\"jalur galian dibelokkan\"*, *\"gengsi mundur\"*, *\"halaman dibongkar\"*)!\n"
                    . "  - **WAJIB pakai monolog batin / celetukan spontan khas Indonesia** (*\"Dalam hati udah pede banget: wah, fix pensiun dini nih!\"*, *\"Pas diangkat... lah, kok malah tutup panci penyok?!\"*), eskalasi makin konyol (*Rule of Three*), dan **jeda timing (`...`) tepat sebelum punchline**!\n"
                    . "  - **⛔ DILARANG KERAS MENUTUP KOMEDI DENGAN CERAMAH BIJAK / PETUAH GURU SD** (❌ *\"Semangat boleh tinggi, asal baca petunjuk jangan kebalik\"* — itu bikin garing!). **WAJIB tutup langsung di puncak punchline atau reaksi paling kocak/apes yang bikin orang nyengir!**";
            } elseif ($isHorrorGenre) {
                $genreStoryMastery = "\n- **👻 ATURAN WAJIB HOROR BENERAN MERINDING (SLOW BURN, ATMOSFERIK & MISTERIUS!):**\n"
                    . "  - **WAJIB bikin bulu kuduk berdiri dan penonton penasaran sampai detik akhir** — bangun suasana sunyi perlahan lewat **detail indrawi nyata** (jam dinding lewat tengah malam, angin dingin di tengkuk, cahaya lampu teplok/motor berkedip, derit pintu, suara langkah pelan yang berhenti pas kamu berhenti, kejanggalan kecil yang makin mengerikan)!\n"
                    . "  - Gunakan sudut pandang dekat (*kamu* / cerita pengalaman nyata) dengan jeda sunyi (`...`) dan **`[whispers]` tipis HANYA di 1–2 puncak bisikan/kejutan** agar suara ElevenLabs v4 benar-benar mencekam!\n"
                    . "  - **⛔ DILARANG KERAS MEMATIKAN SUASANA HOROR DENGAN CERAMAH ILMIAH/WIKIPEDIA** (❌ *\"secara psikologis otak mengalami pareidolia\"* atau *\"alasan logisnya dulu belum ada listrik\"* — itu langsung membunuh rasa seramnya!). Jaga misteri dan rasa merindingnya tetap menggantung kuat sampai kalimat penutup!";
            } elseif ($isNostalgiaGenre) {
                $genreStoryMastery = "\n- **🌅 ATURAN WAJIB NOSTALGIA & KENANGAN MASA KECIL (HANGAT, DETAIL INDRAWI NYATA & BIKIN SENYUM HARU!):**\n"
                    . "  - **Bercerita seperti teman lama yang lagi nostalgia bareng** — hidupkan kenangan lewat **detail konkret khas masa kecil Indonesia** (uang jajan dua ribu, suara hujan di atap seng, bau tanah basah habis hujan, TV kartun Minggu pagi, dipanggil ibu pulang pas azan magrib, kipas angin rumah nenek, teman main sore yang dulu ketemu tiap hari)!\n"
                    . "  - Gunakan **`bgm_track: \"nostalgic_piano\"`** atau **`\"warm_acoustic\"`**, nada hangat `[warmly]` di pembuka & penutup, serta hindari kalimat klise puitis atau ceramah kaku — tutup dengan kalimat jujur sederhana yang langsung ngena di hati orang dewasa sekarang!";
            }
            $petaHookRule = $style === '2d_peta'
                ? "\n- **🗺️ HOOK WAJIB PEMBUKA KHUSUS STYLE PETA `2d_peta` (`0–3 DETIK` RETENTION YOUTUBE SHORTS — MENGECUALIKAN LARANGAN UMUM `\"Tahukah kamu\"`!):**\n"
                . "  - **WAJIB mulai kalimat pertama `voiceover_text` & `scenes[0].voiceover_segment`** dengan salah satu pembuka penasaran ini: **`\"Tahukah kamu ...?\"`** / **`\"Kamu tahu nggak ...?\"`** ATAU **`\"Kenapa ...?\"`** (contoh: ✅ *\"Tahukah kamu, kenapa Pulau Jawa yang empat kali lebih kecil dari Kalimantan justru dihuni lebih dari separuh penduduk Indonesia?\"* atau ✅ *\"Kenapa Selat Malaka yang cuma selebar beberapa kilometer bisa diperebutkan dunia ratusan tahun?\"*)!\n"
                . "  - Buat kalimat pembukanya langsung menohok kontras geografi/peta dalam 1 napas (tanpa basa-basi salam atau narasi ensiklopedia kaku)!"
                : '';
            $duelHookRule = $style === '2d_duel_diorama'
                ? "\n- **⚡ ATURAN WAJIB NASKAH DUEL 100 VS 100 (`2d_duel_diorama` — KOCAK, BAHASA NGOBROL ASLI & 100% LOLOS MONETISASI YT + FB!):**\n"
                . "  - **Hook 0–3 Detik, Penamaan Simetris A vs B & Bahasa Ngobrol Sehari-hari (ANTI KAKU/TERJEMAHAN!):** Langsung lempar premis duel absurdnya dengan bahasa obrolan santai orang Indonesia asli (✅ *\"Bayangin 100 kucing oren vs 100 anjing penjaga disuruh jaga dua toko ikan kembar selama 24 jam — Toko A dijaga kucing oren, Toko B dijaga anjing penjaga. Kira-kira toko mana yang ikannya masih aman?\"*). **WAJIB pakai penamaan simetris super jelas (`Toko A` & `Toko B` / `Tim A` & `Tim B` / `Desa A` & `Desa B` / `Pulau A` & `Pulau B`)** agar penonton langsung paham! **⛔ DILARANG** frasa kaku/aneh seperti *\"toko mana yang paling selamat\"* atau *\"siapa yang paling selamat\"*!\n"
                . "  - **Kronologi Nyata, Sebab-Akibat 100% Logis & Anti-Cringe:** Pecah alur jadi fase waktu jelas (`Jam 1 / Hari 1` → `Pertengahan` → `Titik Balik` → `Hasil Akhir & Twist Masuk Akal`). **⛔ WAJIB KONSISTEN SEBAB-AKIBATNYA** (mis. kalau kasir Toko A penuh uang di akhir, harus jelas uangnya datang dari mana — misal pembeli gemas berdatangan, BUKAN di tengah ikannya habis dimakan sendiri lalu ujung-ujungnya kasir tiba-tiba penuh!). **⛔ DILARANG** kata/gimmick *cringe* seperti *\"mukbang\"*, *\"auto sultan\"*, *\"bikin ngakak parah\"*, atau lelucon maksa!\n"
                . "  - **⛔ ZERO ENGAGEMENT-BAIT (SYARAT MONETISASI FACEBOOK REELS & YOUTUBE!):** Dilarang menyuruh penonton *\"komen 1 untuk kiri, komen 2 untuk kanan\"* atau spam CTA paksa! Jaga komedi tetap bersih, ramah pengiklan, & pakai BGM *royalty-free* ceria (`\"upbeat_fun\"` / `\"warm_acoustic\"` / `\"playful\"`)."
                : ($contentType === 'youtube_long_doc'
                    ? ($isKingdomHistory
                        ? "\n- **👑 ATURAN WAJIB NASKAH DOKUMENTER SEJARAH KERAJAAN YOUTUBE 16:9 (`youtube_long_doc` • MINIMAL " . max(8, (int) round($duration / 60)) . " MENIT — SANGAT BOLEH 15–20+ MENIT DEMI CERITA UTUH!):**\n"
                        . "  - **CERITA UTUH TANPA DIPOTONG (`>= " . max(8, (int) round($duration / 60)) . " MENIT` / `>= " . max(480, $duration) . " DETIK`, SANGAT BOLEH 15–20+ MENIT / `2.200–3.600+ KATA`, `{$sceneTargetCount}` BEAT × `9–14s` DI `UGC_VIDEO_PLAN.json`):** Angka " . max(8, (int) round($duration / 60)) . " menit hanyalah **batas MINIMAL**, BUKAN batas atas! **DILARANG keras memotong peristiwa, prasasti, raja penting, ekspedisi militer, atau transisi runtuhnya kerajaan demi mengejar durasi tertentu** — tulis kisah dari awal berdiri sampai runtuh secara **lengkap, utuh, epik, mengalir alami seperti bercerita ala *Historibnu / Ghazaliyin / Animated History* (`10–18 bab`)**, tanpa gaya kaku buku LKS/ensiklopedia! Eja tahun/angka di VO agar ElevenLabs lancar (contoh `1293 M` → *seribu dua ratus sembilan puluh tiga masehi*, `682 M` → *enam ratus delapan puluh dua masehi*). Untuk `content_title` & judul di `CAPTION_PACK.md`, **WAJIB cantumkan durasi menit dengan format `dalam <X> Menit`** (mis. *\"Sejarah Kerajaan Sriwijaya dalam 15 Menit (Dari Awal Berdiri Hingga Runtuh)\"* — perkirakan `<X>` dari total kata ÷ 125, lalu disinkronkan oleh Dito sesuai durasi render aktual!).\n"
                        . "  - **ARAHKAN VISUAL INTERAKTIF HIDUP DI SETIAP BEAT (ANTI SLIDE DIAM!):** Setiap `voiceover_segment` wajib disertai arahan visual spesifik untuk Dito: **peta ekspansi wilayah yang mekar/menyusut sesuai tahun**, **armada kapal/pasukan bergerak**, **akting tokoh istana/medan perang berbusana era akurat**, atau **momen penemuan artefak/prasasti/candi nyata masa lampau** (beserta nama museum/sumber kreditnya)!\n"
                        . "  - **DESKRIPSI YOUTUBE LENGKAP & TRANSPARAN (`docs/CAPTION_PACK.md`):** Wajib memuat (1) Judul YouTube CTR tinggi yang tajam & natural, (2) Ringkasan sejarah menarik + Daftar Bab/Timestamp, (3) **Daftar Kredit Sumber Foto Artefak/Prasasti/Situs Museum secara lengkap**, (4) **Kredit Host Karakter `ALWI`, Narator & Voice ElevenLabs, serta BGM Royalty-Free**, dan (5) **Disclaimer Transparansi YouTube** (kombinasi ilustrasi animasi 2.5D + foto artefak/situs arkeologi nyata untuk edukasi sejarah)."
                        : "\n- **🎬 ATURAN WAJIB NASKAH DOKUMENTER PANJANG YOUTUBE 16:9 (`youtube_long_doc` • MINIMAL " . max(8, (int) round($duration / 60)) . " MENIT — BOLEH 15–20+ MENIT DEMI CERITA UTUH!):**\n"
                        . "  - **DURASI MINIMAL `>= " . max(8, (int) round($duration / 60)) . " MENIT` (`>= " . max(480, $duration) . " DETIK`, BOLEH 15–20+ MENIT / `{$targetWordsMin}–{$targetWordsMax}+ KATA`, `{$sceneTargetCount}` BEAT × `9–14s`):** Tulis naskah investigasi mendalam berstruktur **10–16 bab** secara utuh dari awal hingga akhir (jangan potong detail atau fakta kasus penting demi mengejar durasi tertentu!), mengalir runtut, menegangkan, mudah dipahami penonton awam, & 100% akurat sesuai fakta kasus nyata (ZERO fiksi!).\n"
                        . "  - **SENSOR MONETISASI YOUTUBE (TERMASUK REKAMAN ASLI 911/119):** Tandai kata sensitif/kasar/kotor (baik di VO narator maupun di kutipan rekaman suara asli 911/119/ATC/sidang) agar Dito memasang **sensor beep `1000 Hz` (`tiiit`) + blur teks/visual** sehingga 100% lolos monetisasi YouTube.\n"
                        . "  - **DESKRIPSI YOUTUBE LENGKAP & TRANSPARAN (`docs/CAPTION_PACK.md`):** Wajib memuat (1) Judul YouTube CTR tinggi yang natural, (2) Ringkasan kasus menarik + Daftar Bab/Timestamp, (3) **Daftar Kredit Sumber Footage Asli (Foto / Video / Rekaman Suara 911-119) secara lengkap**, (4) **Kredit Host Karakter `ALWI`, Narator & Voice ElevenLabs, serta BGM Royalty-Free**, dan (5) **Disclaimer Transparansi YouTube** (menjelaskan kombinasi arsip nyata + ilustrasi animasi 2.5D & tujuan edukasi/dokumentasi).")
                    : '');
            $extraRoleContext = "## ARAHAN NASKAH, EMOSI ELEVENLABS v4 & DURASI (MINIMAL {$effDuration} DETIK)\n- Format: **{$contentTypeLabel}** • Topik/Genre: **{$topicLabel}** • Style: **{$styleLabel}** ({$styleGuide})\n- {$voiceRule}\n{$antiClicheHookRule}{$fbViralEdukasiRule}{$silentMetaphorSintaRule}{$petaHookRule}{$duelHookRule}{$genreStoryMastery}\n- **Aturan `docs/CAPTION_PACK.md` ({$captionLengthRule} — ANTI CAPTION ROBOT AI!):**
  - Tulis **HANYA 1 paket per platform target** (`{$platformLabel}`) berisi **Judul** (1 kalimat pendek biasa sehari-hari `30–55` karakter, TANPA titik dua `:`, TANPA judul puitis/kiasan membingungkan seperti *\"Yang Menunggu Hujan Besar Kalah oleh Tetesan Pagi\"*!) dan **1 blok `Caption Siap Tempel` (`1–2 kalimat pendek` / `12–28 kata` bahasa biasa yang ringan & langsung dimengerti dalam 2 detik, lalu langsung ditutup `4–5 #Hashtag` relevan menyatu di baris bawah blok caption yang sama tanpa dipisah label `Hashtag:` tersendiri!)**. **DILARANG** menulis variasi A-B-C!
  - **⛔ LARANGAN KERAS TEMPLATE CAPTION AI, GAYA WAWANCARA KAKU, & KATA PUITIS/MOTIVASI BERAT:** **DILARANG** memakai pola template berulang (*\"Pernah nggak sih...\"*, *\"Relate nggak?\"*, *\"Setuju nggak nih?\"*, *\"Kamu tim A atau tim B?\"*, *\"Menurut kamu, seberapa ngaruh sih...?\"*, *\"Kamu lagi di fase X atau Y nih?\"*), kalimat meta-promo (*\"Analogi X ini menjelaskan...\"*, *\"Video ini membahas...\"*, *\"Coba tonton sampai selesai...\"*, *\"Simpan video ini...\"*, *\"Semoga bermanfaat!\"*), maupun diksi kaku/puitis/terjemahan (*\"menempa mental biar nggak gampang runtuh\"*, *\"yang tugasnya sudah selesai\"*, *\"memaksa pikiran cemas pergi\"*, *\"langkah kerasa oleng\"*). Tulis **seperti orang biasa nulis caption santai & jujur**, nggak perlu maksa pertanyaan wawancara di akhir!
  - ✅ **Contoh caption natural & gampang dimengerti:** *\"Kalau terus nunggu sempurna, biasanya malah nggak pernah mulai. Mulai dulu aja, nanti sambil jalan dibenerin.\"* • *\"Sering kali yang kita takutin itu cuma serem di pikiran doang. Pas beneran dijalanin, ternyata nggak separah itu.\"* • *\"Pantesan habis makan siang malah ngantuk berat, ternyata ini penyebabnya.\"* • *\"Baru tahu ternyata dulu Laut Jawa bukan milik Indonesia sebelum tahun 1957.\"* • *\"Pas dipakai teksturnya ringan dan wanginya awet sampai sore. Yang butuh bisa cek tautan bawah ya.\"*\n- **Target Panjang Voiceover & Durasi Fleksibel (Minimal {$effDuration} Detik — BOLEH LEBIH PANJANG DEMI CERITA UTUH & INFORMASI LENGKAP!):** Tulis sekitar **{$targetWordsMin}–{$targetWordsMax}" . ($isYtLongDocScript ? '+' : '') . " kata** Bahasa Indonesia terstruktur menjadi **{$sceneTargetCount} adegan/beat hidup**! **Durasi `{$effDuration}s` adalah patokan MINIMAL — JANGAN PERNAH memampatkan cerita atau memotong detail penting jadi ringkasan terburu-buru demi angka detik!** Sangat diperbolehkan mengalir lebih panjang (mis. 15–20+ menit untuk dokumenter panjang, atau `65s–105s` untuk video pendek target `60s`) selama setiap kalimat natural, lengkap, & memikat!
- **🎬 KRIYA NASKAH KELAS KREATOR JUTAAN VIEW (`NATURAL + LENGKAP + SHOW, DON'T SUMMARIZE` — BERLAKU SEMUA TEMA, STYLE & FORMAT!):**
  - **(A) Informasi Lengkap & Utuh (Anti Dangkal / Anti Loncat Kesimpulan!):** Pastikan penonton benar-benar paham dan merasa *\"wah, dapat ilmu/cerita utuh!\"* — bangun alur lengkap: **Situasi konkret pembuka** → **Sebab-akibat / mekanisme nyata langkah demi langkah** → **Kontras/contoh spesifik yang terbayang di kepala** → **Klimaks / titik balik** → **Solusi praktis atau *punchline* penutup yang nempel di ingatan**!
  - **(B) Kalimat Pendek Bernapas (`6–14 Kata/Kalimat`) & Micro-Beat Visual:** Hindari kalimat rangkuman panjang 25–35 kata yang datar! Pecah jadi kalimat pendek ritmis dengan koma napas (`,`), titik (`.`), elipsis (`...`), dan tanya retoris (`?`). Lukiskan momen demi momen (*\"Tanahnya subur, cahaya matahari melimpah, air cukup, dan ruangnya luas.\"*) agar setiap klausa memicu animasi & SFX!
  - **(C) Konektor Obrolan Manusiawi:** Sambungkan antar-adegan seperti bercerita langsung ke teman (*\"Tapi tunggu dulu...\"*, *\"Kenapa bisa begitu?\"*, *\"Siapa pun yang melihat ini pasti mengira...\"*, *\"Padahal kenyataannya...\"*, *\"Sementara di sisi lain...\"*).
  - **(D) 🧲 HOOK AWAL NATURAL (0–3 DETIK) & PENUTUP NEMPEL (*CALLBACK PUNCHLINE* — ANTI KAKU, ANTI GANTUNG, ANTI CERAMAH!):**
    - **Hook Awal & Prinsip Cerita \"ZERO BINGUNG\" (Detik 0–5 WAJIB LANGSUNG PAHAM!):** Buka kalimat pertama langsung dengan **konflik KONKRET yang langsung terlihat di layar** — jelaskan dengan bahasa ngobrol sehari-hari **SIAPA tokohnya, APA yang dia bawa/hadapi, dan APA taruhannya** (✅ *\"Bayangin kamu cuma punya satu ember air buat bertahan hidup di jalan yang panas. Tapi baru sepuluh langkah, orang pertama minta air... kamu kasih.\"* atau *\"Bayangin dua orang bikin rumah di tanah yang sama, tapi nasibnya beda total pas badai datang.\"*). **⛔ DILARANG KERAS** membuka cerita dengan kalimat abstrak/kata mutiara mengambang sebelum penonton tahu apa yang terjadi di layar (❌ *\"Orang baik sering tumbang bukan karena malas. Embernya saja kosong.\"* — penonton bingung ember apa!), salam (*\"Halo teman-teman\"*), klise (*\"Tahukah kamu\"*), gaya koran tanpa subjek, atau dongeng kaku (*\"Di sebuah ladang yang tenang...\"*)!
    - **Alur Sebab-Akibat Jelas, Jembatan Makna Eksplisit & Tes Bahasa Ngobrol Sehari-hari (`30–55` Karakter):** Setiap adegan WAJIB punya sebab-akibat super jelas dan **WAJIB lulus TES NGOMONG SAMA TEMAN**: *\"Apakah orang Indonesia asli beneran ngomong kalimat ini sehari-hari?\"* Khusus parabel/analogi, di penutup **WAJIB sambungkan maknanya secara TERANG-TERANGAN** pakai bahasa biasa sehari-hari (✅ *\"Di kehidupan nyata juga sama... air di ember itu kayak tenagamu sendiri. Jaga diri sendiri dulu itu bukan egois, soalnya kalau kamu sendiri kecapekan, kamu juga nggak bakal kuat bantu orang lain.\"* — atau *\"Di kehidupan sehari-hari juga sama...\"*). Untuk **judul (`content_title`)**, WAJIB pakai kata-kata biasa sehari-hari (`30–55` karakter, ✅ *\"Nggak Enak Nolak Orang, Malah Capek Sendiri\"*, *\"Kebanyakan Bandingin Diri Sama Orang, Malah Susah Maju\"*). **⛔ DILARANG KERAS** diksi kaku/aneh/salah konteks manusia seperti ❌ *\"di hidup nyata\"* / *\"di hidup juga sama\"* (wajib *\"di kehidupan nyata\"* atau *\"di kehidupan sehari-hari\"*!), ❌ *\"gengsi mundur\"* / *\"persiapan sunyi\"* (pakai *\"persiapan yang matang\"*!), ❌ *\"tumbang\"* / *\"tanpa tumbang duluan\"* / *\"sering tumbang\"* untuk orang kecapekan (*tumbang* hanya untuk pohon roboh atau petarung KO!), ❌ *\"habis tenaga sendiri\"*, ❌ *\"mengisi diri sendiri\"*, ❌ *\"Terlalu Sering Bilang Iya\"*, ❌ *\"Diam-Diam Mengubah Hidupmu\"*, penutup menggantung, gaya ceramah kaku, atau teriak *\"Jangan lupa like, comment, subscribe!\"*!\n- **🇮🇩 STANDAR MUTLAK BAHASA INDONESIA LISAN NATURAL (`UJI BACA NYARING >= 9.5/10` — DILARANG KAKU, BUNTUNG, ATAU SALAH TATA BAHASA!):**\n  - **(1) ⛔ ANTI ISTILAH KARANGAN / TERJEMAHAN HARFIAH ANEH DI SEMUA TEMA (`{$topicLabel}`):** Pada `content_title`, `title` atas, `kicker` pill atas, `facts` chip, teks slide gambar, maupun `voiceover_text`, **WAJIB pakai gaya tutur lisan orang Indonesia yang asli sesuai tema**:\n    - *Kesehatan & Masalah Rumah:* Dilarang *\"bantalan hidung\"* (pakai *\"dinding dalam hidung\"*), *\"rambut penyapu\"* (*\"bulu-bulu halus di dalam hidung\"*), *\"garam bilas\"* (*\"larutan garam pencuci hidung\"*), *\"perangkap air U\"* / *\"segel air pipa\"* (*\"lekukan pipa bawah wastafel\"* / *\"air penahan bau got\"*), *\"kumparan pendingin\"* (*\"sirip pendingin AC\"*), *\"Cukur Licin\"*, *\"Efek Pegas Tenggelam\"*, *\"menebasnya meruncing\"*, *\"Konveyor Epitel\"*, atau *\"Usai\"* (*\"Habis\"* / *\"Setelah\"*).\n    - *Olahraga & Sepak Bola (WAJIB BAHASA BOLA ASLI & PATUH ATURAN RESMI!):* Pakai bahasa obrolan & komentator bola Indonesia yang akrab — **WAJIB pakai `kick-off` (DILARANG KERAS menulis *\"sepak mula\"*, apalagi pleonasme *\"begitu sepak mula dimulai\"*!)**, pakai `hat-trick`, `offside`, `clean sheet` / *tanpa kebobolan*, *mulut gawang* (bukan *\"kotak enam yard\"*), *celah sisi kotak penalti* (bukan *\"ruang paruh\"*), & *lemparan ke dalam*. **Pastikan aturan permainan 100% benar** (mis. bola *kick-off* tidak sah jadi gol bunuh diri bila ditendang langsung tanpa dioper ke teman setim dulu!).\n    - *Anti Gaya Koran Kaku, Susunan Kata Rancu, & Singkatan Asing Mentah (Semua Tema):* **DILARANG** membuka kalimat pertama tanpa subjek + tanggal koran (❌ *\"Menang 149 kosong pada 31 Oktober 2002...\"* -> ✅ *\"Bayangin ada klub sepak bola menang telak 149 kosong...\"*), **DILARANG** susunan kata rancu/bertumpuk (❌ *\"Pecahkan Rekor 117 Tahun di Dunia\"* -> ✅ *\"Pecahkan Rekor Dunia 117 Tahun\"*; ❌ *\"diskors 3 tahun dilarang ke stadion bersama 4 pemain\"* -> pisahkan fakta durasi pelatih vs pemain secara akurat!), dan **DILARANG** melempar singkatan klub/instansi asing mentah (`SOE`, `DSA`) tanpa memperkenalkan dulu siapa klubnya!\n    - *Sejarah, Politik, Geopolitik & Fakta Dunia:* Pakai kalimat aktif bercerita ala dokumenter populer — dilarang struktur pasif terjemahan Wikipedia seperti *\"Ini adalah alasan mengapa...\"*, *\"Hal ini dikarenakan oleh...\"*, *\"Di bawah pemerintahan dari...\"*, *\"Memainkan peran kunci dalam...\"*, atau *\"Pada akhir hari...\"*.\n    - *Teknologi, AI, Sains, Bisnis & Keuangan:* Dilarang menerjemahkan istilah populer secara kaku seperti *\"awan komputasi\"* (*\"server cloud\"*), *\"pembelajaran mesin dalam\"* (*\"sistem AI\"*), *\"arus kas terbakar\"* (*\"modal habis pelan-pelan\"*), atau *\"mengambil keuntungan dari\"* (*\"memanfaatkan\"*).\n    - *Horor, Cerita, Komedi & Produk UGC (ANTI BAHASA KARANGAN BAKU / NOVEL FORMAL / BERITA LALU LINTAS / TERJEMAHAN LUCU KAKU!):* Dilarang idiom novel terjemahan (*\"di depan hidungnya\"* — wajib *\"di depan matanya\"*!, *\"membuat hari saya\"*, *\"memberikan saya tatapan dingin\"*, *\"nepok lutut\"* — calque *slapped his knees*, ganti *\"bangun dari sofa\"*!, *\"nahan kuap\"* — ganti *\"udah ngantuk berat\"*!, *\"terbaca kayak lampu hijau\"* — ganti *\"malah dikira boleh lama-lama\"*!, *\"macet kardus\"* — ganti *\"kejebak tumpukan kardus\"*!, *\"nambah hujan stempel penolakan\"* — ganti *\"malah nyap kardus pakai stempel ditolak\"*!, *\"di catatan X, ini udah kayak...\"* — ganti *\"tapi rasanya udah kayak...\"*!), **dilarang nyelipin sitasi jurnal kaku (*\"Riset di jurnal PNAS tahun 2021 nemuin...\"*) di genre komedi/tongkrongan**, dilarang judul kaku ala berita (*\"Bilang Pamit Jam 8, Keluar Pagarnya Malah Jam 9\"* — wajib gaya ngobrol warkop: *\"Udah Pamit Jam 8, Kok Jam 9 Masih di Pagar?\"* / *\"Bilang Mau Pulang Jam 8, Eh Jam 9 Masih Ngobrol\"*!), dilarang kata/gaya karangan SD & novel formal yang kaku diucapkan (*\"mendongak\"*, *\"tak beranjak\"*, *\"nggak beranjak\"*, *\"penuh harap\"*, *\"kena tempias\"*, *\"menatap ujung aspal\"*, *\"maju dengan mantap\"*, *\"melangkah mantap\"*, *\"melangkah dengan mantap\"*, *\"berjalan mantap\"*, *\"lembap oleh lumut\"*, *\"Seorang warga sedang menggali\"*, *\"Seorang anak muda berlari kencang\"*, *\"menyipratkan genangan air\"*, *\"napasnya terengah\"*, *\"memaksa lari\"*, *\"terlihat jalur yang dilewati\"*, *\"lampu rem merah berhenti rapat\"*, *\"angkutan jalur baru yang lengang\"* — wajib ganti ke bahasa ngobrol sehari-hari: *\"lihat ke atas\"*, *\"nggak mau pindah\"*, *\"sambil berharap\"*, *\"kena cipratan hujan\"*, *\"dia jalan ke dekat...\"*, *\"ada orang yang lagi gali...\"*, *\"sepatunya nyipratin genangan air\"*, *\"napasnya udah ngos-ngosan\"*, *\"dari jauh kelihatan jalannya macet total nggak gerak\"*, *\"bus rute lain yang sepi dan lancar\"*!), maupun bahasa brosur iklan TV (*\"Diformulasikan secara khusus untuk memberikan kelembapan maksimal pada wajah Anda\"* -> tulis luwes ala kreator: *\"Pas dipakai, teksturnya ringan dan bikin kulit lembap seharian\"*).\n    - *⛔ ANTI SALAH ARTI CALQUE INGGRIS (`\"TOO X TO Y\"`) & ISTILAH TERJEMAHAN AMBIGU/LEBAY (SEMUA TEMA!):* **DILARANG KERAS** menerjemahkan pola Inggris `\"too [adj] to [negative verb]\"` menjadi `\"terlalu [sifat] untuk/buat [kejadian negatif]\"` karena di Bahasa Indonesia artinya jadi **terbalik/aneh** (❌ *\"pondasi yang terlalu dalam buat ikut roboh\"* -> ✅ *\"fondasi yang dalam banget, biar nanti nggak ikut roboh\"* / *\"fondasi yang terlalu kokoh sampai nggak bakal roboh\"*)! Hindari juga terjemahan harfiah/diksi melenceng seperti ❌ *\"merobek dindingnya\"* untuk plester komedo (✅ *\"bikin pori iritasi atau makin lebar\"*), ❌ *\"bahan larut minyak\"* / *\"LARUT MINYAK DARI DALAM\"* (✅ *\"bahan yang bisa menembus minyak di pori\"* / *\"BERSIHKAN MINYAK PORI\"*), ❌ *\"serum eksfoliasi Salicylic Acid lembut\"* (✅ *\"serum Salicylic Acid yang ringan\"*), ❌ *\"filamen minyak\"* (✅ *\"saluran minyak alami\"*), atau ❌ *\"air suhu ruang\"* (✅ *\"air biasa yang nggak panas\"*).\n  - **(2) ⛔ ANTI KALIMAT BUNTUNG / HILANG OBJEK & KATA DEPAN DEMI HEMAT KATA:** Jangan pernah memotong kata benda atau kata depan sampai kalimat jadi rusak/salah tata bahasa di tema mana pun! Contoh salah vs benar: ❌ *\"rebahan di AC kering\"* -> ✅ *\"rebahan di kamar ber-AC yang udaranya kering\"*; ❌ *\"buang di wastafel\"* -> ✅ *\"buang minyak bekas ke wastafel\"*; ❌ *\"minum hangat\"* -> ✅ *\"minum air hangat\"*; ❌ *\"Atur Bantal dan Buang Pelan\"* -> ✅ *\"Tidur Agak Tinggi & Buang Ingus Pelan\"*; ❌ *\"Ganti Air Putih\"* -> ✅ *\"Ganti ke Air Putih\"*; ❌ *\"kenapa leher justru muncul benjolan\"* -> ✅ *\"kenapa di dagu atau leher malah muncul benjolan\"*.\n  - **(3) ⛔ ANTI GAYA BUKU MANUAL LABORATORIUM & IKLAN TERJEMAHAN PASIF:** Jangan menumpuk angka derajat/milimeter kaku yang tidak pernah diucapkan orang sehari-hari (❌ *\"tinggikan bantal 15 sampai 20 derajat\"* -> ✅ *\"pakai bantal sedikit lebih tinggi\"*; ❌ *\"0,1 milimeter pada sudut 30 sampai 45 derajat\"* -> ✅ *\"cukur searah tumbuhnya rambut tanpa ditekan keras\"*). Pada adegan penutup produk, gunakan kalimat aktif ngobrol yang luwes (❌ *\"Contoh X bisa dicek di tautan bawah\"* -> ✅ *\"Buat yang butuh [nama produk]-nya, bisa cek di tautan bawah, ya.\"*).\n  - **(4) 🔗 UJI BACA NYARING & ALUR NYAMBUNG MULUS (`{$duration}s`):** Baca keras-keras setiap kalimat seolah sedang ngobrol santai dengan teman! Setiap `voiceover_segment` dari Adegan 1 sampai Adegan {$sceneTargetCount} **WAJIB saling menyambung alami** (*\"Masalahnya...\"*, *\"Nah, waktu kita...\"*, *\"Akibatnya...\"*, *\"Biar lebih lega...\"*). Jika ada 1 frasa saja yang terdengar seperti mesin penerjemah atau potongan kata kaku, tulis ulang sampai `100%` luwes!\n  - **DILARANG** mengakhiri semua kalimat dengan tanda seru (`!`)! Gunakan `!` maksimal 1–2 kali di puncak kejutan; variasikan titik tenang (`.`), tanya retoris (`?`), koma napas (`,`), dan elipsis (`...`).\n  - Pastikan `content_title` di `docs/UGC_VIDEO_PLAN.json` (serta judul di `docs/CAPTION_PACK.md`) berisi **1 kalimat judul tunggal yang natural, langsung nyambung 100% dengan isi, bikin penasaran, & TANPA titik dua (`:`) ala makalah/skripsi (`32–68` karakter)** — DAN **WAJIB tambahkan field `\"thumbnail_title\"` (`4–7` kata Bahasa Indonesia sehari-hari yang kontras, bikin penonton langsung klik, utuh tanpa kepotong, & 100% akurat logika fisik!)**, mis. *\"Ruang Tamunya di Indonesia, Dapurnya di Malaysia!\"* atau *\"Letusan Terkeras! Suaranya Terdengar Sampai Australia!\"*. **⛔ DILARANG KERAS** diksi kaku/menyesatkan logika fisik seperti ❌ *\"Pulau Sebatik Terbelah Sampai Dapur\"* (seolah pulaunya retak terbelah fisik beneran — padahal batas negara melintasi dapur rumah!) atau format `Metafora/Kisah X: Pertanyaan Y` yang terasa tidak nyambung seperti ❌ *\"Kisah Bola di Bawah Air: Kenapa Semakin Dipaksa Lupa, Pikiran Justru Makin Berat?\"* — langsung tulis inti yang natural & nyambung seperti ✅ *\"Kenapa Semakin Dipaksa Lupa, Pikiran Malah Makin Berat?\"* atau ✅ *\"Kenapa Muncul Benjolan Perih Habis Cukur Jenggot?\"* (biarkan metafora/analogi jadi kekuatan visual & cerita di dalam video!). Pastikan juga `voiceover_text` **100% sinkron kata-per-kata dengan `docs/UGC_SCRIPT.md`** serta isi `title` (judul adegan 3–6 kata bahasa sehari-hari utuh & jelas objeknya), `kicker` (label sederhana 2–4 kata bahasa sehari-hari, mis. `\"PENYEBAB BENJOLAN DAGU\"` atau `\"TIPS MERAWAT DI RUMAH\"`), `sfx_cue` (pilih efek suara yang sesuai isi adegan dari **42 Foley SFX Studio**: `\"soft_pop\"`, `\"pop_alert\"`, `\"scan_tech\"`, `\"electric_zap\"`, `\"water\"`, `\"spray_mist\"`, `\"fabric_pillow\"`, `\"brush_scrub\"`, `\"metallic_click\"`, `\"glass_ding\"`, `\"chime_sparkle\"`, `\"page_turn\"`, `\"deep_impact\"`, `\"creak_knock\"`, `\"sizzle_heat\"`, `\"footsteps\"`, `\"whip_whoosh\"`, `\"rock_crack\"`, `\"heavy_thud\"`, `\"thunder_storm\"`, `\"earth_rumble\"`, `\"wood_grow\"`, `\"cartoon_boing\"`, `\"stone_bounce\"`, `\"counter_tick\"`, `\"rain_gentle\"`, `\"wind_gust\"`, `\"fire_crackle\"`, `\"glass_shatter\"`, `\"bubble_pop\"`, `\"coin_clink\"`, `\"clock_tick\"`, `\"crowd_cheer\"`, `\"whistle_blow\"`, `\"keyboard_type\"`, `\"door_slam\"`, `\"riser_tension\"`, `\"success_fanfare\"` — serta opsional array `\"sfx_events\": [{\"at_word\": \"retak\", \"sfx\": \"rock_crack\"}]` untuk mengunci beberapa micro-SFX tepat di kata aksi dalam 1 kalimat; **JANGAN pakai `\"eerie_wind\"` atau `\"heartbeat\"` kecuali genre `mistis_horor` / topik jantung!**), `emotion_cue` (**WAJIB SESUAI GENRE & ANTI-LEBAY! Default kosong `\"\"` agar intonasi natural tenang mengalir mengikuti tanda baca; hanya gunakan `\"[warmly]\"` di pembuka/penutup cerita, `\"[curious]\"` ringan di hook pertanyaan; DILARANG KERAS menaruh `\"[excited]\"` / `\"[amazed]\"` di cerita tenang/parabel/psikologi/edukasi/kesehatan, dan DILARANG `\"[whispers]\"` / `\"[nervous]\"` di luar genre `mistis_horor`!**), & `voiceover_segment` tiap adegan.\n- Pastikan field `\"voice\"` pada `docs/UGC_VIDEO_PLAN.json` terisi eksak `\"id-ID-GadisNeural\"` atau `\"id-ID-ArdiNeural\"`, `\"tts_provider\": \"{$ttsProvider}\"`, `\"voice_character\": \"{$voiceCharacter}\"`, `\"subtitle_style\": \"{$resolvedSubtitleStyle}\"`, `\"hide_top_title\": {$hideTopTitleLiteral}`, `\"watermark_text\": \"{$watermarkText}\"`, `\"show_scene_label\": false`, `\"show_cta\": false`, `\"show_header\": false`, `\"show_product_thumb\": false`.{$nonProductNote}{$sintaEmbeddedContext}";
        } elseif ($slug === 'ugc_producer') {
            $inlineDitoParts = [];
            $ditoDocLimit = $contentType === 'youtube_long_doc' ? 48000 : 9500;
            $hasTruncatedDitoDoc = false;
            foreach (['docs/UGC_VIDEO_PLAN.json', 'docs/PRODUCT_RESEARCH.md', 'docs/UGC_BRIEF.md'] as $relDoc) {
                $absDoc = "{$workspacePath}/{$relDoc}";
                if (File::isFile($absDoc)) {
                    $rawDocText = trim((string) File::get($absDoc));
                    if (mb_strlen($rawDocText) > $ditoDocLimit) {
                        $hasTruncatedDitoDoc = true;
                        $inlineDitoParts[] = "### Isi `{$relDoc}` (BAGIAN AWAL DISEMATKAN — LANJUTKAN BACA SISANYA VIA `read_file` BER-RANGE!):\n" . mb_substr($rawDocText, 0, $ditoDocLimit) . "\n...[TERPOTONG]";
                    } else {
                        $inlineDitoParts[] = "### Isi `{$relDoc}` (SUDAH DISEMATKAN PENUH — JANGAN BACA ULANG VIA `read_file`!):\n" . $rawDocText;
                    }
                }
            }
            $ditoInlineBlock = $inlineDitoParts !== []
                ? "\n\n## ⚡ KONTEKS DOKUMEN SIAP PAKAI & ATURAN KECEPATAN TURBO DITO (`~4–6 MENIT` TOTAL!)\n"
                . ($hasTruncatedDitoDoc
                    ? "- Hanya baca lanjutan `docs/UGC_VIDEO_PLAN.json` yang bertanda `[TERPOTONG]` memakai `read_file(StartLine, EndLine)`!\n"
                    : "- **DILARANG** memanggil `read_file` ulang pada `docs/UGC_VIDEO_PLAN.json` / `docs/UGC_BRIEF.md` yang sudah disematkan penuh di bawah!\n")
                . "- **UKURAN KODE RINGKAS & DRY (`750–1.350 BARIS`, `~100–160 BARIS` PER ADEGAN) DENGAN PUSTAKA MASTER `window.Kantor3D`:** Wajib utamakan komponen studio `window.Kantor3D.*` (`everydayPerson3D`, `legAndFoot3D`, `kneeJoint3D`, `hand3D`, `magnifierCutaway3D`, `organModel3D` [9 organ], `homeCutaway3D` [3 sistem rumah], `productPackage3D` [3 kemasan], `stylizedPlayer3D`, `footballPitch`, `soccerBall`, `loftSlices`, `variableTube`, `hairStrand`, `makeScaleLabel`) + **Hero Framing (`camera.z ≈ 5.8–6.8`, mengisi `50%–65%` panggung tengah, DILARANG `camera.z > 8.0` objek kecil di bawah!)**! Bila naskah menjelaskan aksi luar + efek mikro di dalam (mis. pijatan menggesek kristal ke tulang rawan, air merembes retak beton, plak pembuluh), **WAJIB pasang skala ganda: benda utuh di bawah + `Kantor3D.magnifierCutaway3D` besar di tengah-atas**!\n"
                . "- **⛔ LARANGAN MUTLAK `write_file(Overwrite: true)` SETELAH FILE SCENE ADA (`18x LEBIH CEPAT`!):** Begitu `docs/Scene3D.html`, `docs/Scene2D.html`, atau `docs/CustomMotionScene.jsx` sudah dibuat, **DILARANG KERAS** menimpa ulang seluruh file ribuan baris memakai `write_file`! Untuk semua perbaikan pasca-preview maupun Revisi Tari/Klien, **WAJIB 100% memakai `edit_file` (`Edits: [...]`)** hanya pada bagian `buildSceneX` yang diubah (`~30 detik` vs `14 menit`!).\n"
                . "- **🎯 6 PRINSIP UNIVERSAL LOLOS RONDE 1 (`>= 9/10` SEKALI JADI DI SEMUA FORMAT, STYLE & TOPIK — HEMAT WAKTU & TOKEN!):** Wajib terapkan Hukum #7–#11 `OBJECT_REALISM_GUIDE.md` sejak draf pertama: (1) preflight `--audio-only` lalu kunci kamera, puncak aksi & `KantorMotion.sfx` tepat ke detik kata di `docs/.audio-cache/boundaries-*.json` (jangan tarik kamera sebelum kalimat selesai); (2) jangkar pengukur ruang fisik di koordinat dunia (`#world`/`THREE.Group`), sedangkan teks label, angka bar skala, & koordinat tepi wajib di ruang aman (`>= 18px`, 0% menabrak batang/subjek/terpotong tepi layar); (3) kontur organik meruncing halus ke pangkal, lintasan objek bergerak mematuhi batas fisik nyata (zero clipping/tembus daratan/dinding) & konsisten pewarnaan antar-adegan; (4) framing 100% utuh saat subjek bergerak/tumbang + pose karakter bersendi memegang properti fisik + wajah menyatu proporsional; (5) partikel atmosfer halus sesuai style + bersihkan elemen lama dengan `opacity: 0` penuh; (6) isi `\"bgm_track\"` sesuai mood genre + `\"bgm_volume\": 0.12` di `UGC_VIDEO_PLAN.json`!\n"
                . "- Saat memanggil `run_command` untuk `render_remotion.mjs` / `render_ugc_video.py` / `verify_video_qc.py`, **WAJIB set `WaitMsBeforeAsync: 10000` dan `NotificationTimeoutSeconds: 300`**.\n\n"
                . implode("\n\n", $inlineDitoParts)
                : '';

            if ($contentType === 'animation_kit') {
                $kitRoot = storage_path('downloads/animation-kit/extracted');
                $kitMap = Floor2ContentCatalog::animationKitStyleMap();
                $resolvedAkKey = ($style !== '' && $style !== 'auto' && isset($kitMap[$style]))
                    ? $style
                    : Floor2ContentCatalog::resolveAutomaticStyle('animation_kit', $niche, $subtopic, "{$project->name} {$project->brief}");
                if (!isset($kitMap[$resolvedAkKey])) {
                    $resolvedAkKey = 'ak_style_3d';
                }
                $akMeta = $kitMap[$resolvedAkKey];
                $akFolder = $akMeta['folder'];
                $akCode = $akMeta['code'];
                $akTag = $akMeta['tag'];
                $akName = $akMeta['name'];
                $akDefaultVoice = $akMeta['voice'];
                $akProjSlug = 'kantor-' . $project->id . '-' . \Illuminate\Support\Str::slug($project->name);
                $akProjDir = "{$kitRoot}/projects/{$akProjSlug}";
                $akPython = PHP_OS_FAMILY === 'Windows'
                    ? "{$kitRoot}\\.venv\\Scripts\\python.exe"
                    : "{$kitRoot}/.venv/bin/python";
                $geminiVoiceSetting = trim((string) (app(MuseVideoService::class)->getSettings()['gemini_tts_voice'] ?? 'auto'));
                $preferredGeminiVoice = ($voiceCharacter !== '' && $voiceCharacter !== 'auto' && array_key_exists($voiceCharacter, Floor2ContentCatalog::geminiTtsVoices()))
                    ? $voiceCharacter
                    : ($geminiVoiceSetting !== '' && $geminiVoiceSetting !== 'auto' ? $geminiVoiceSetting : $akDefaultVoice);
                $ttsNote = $ttsProvider === 'gemini_tts' || $ttsProvider === 'auto'
                    ? "Gunakan skrip asli `voiceover_tts.py` memakai pool multi-key Google AI Studio yang sudah disinkronkan di `{$kitRoot}/.env` (suara: `{$preferredGeminiVoice}`, prompt `STYLE` WAJIB Bahasa Indonesia asli tanpa logat Inggris). Setelah `voiceover_tts.py` sukses, catat pemakaian ke pelacak limit: `echo '{\"used_key\":\"...\"}' | php {$toolsDir}/read_gemini_tts_config.php --sync-usage`."
                    : "Provider TTS terpilih adalah `{$ttsProvider}`. Bila tidak memakai Gemini TTS, hasilkan `src/audio/voiceover.wav` (48kHz stereo -16 LUFS) memakai `{$ttsProvider}`, lalu jalankan `{$akPython} {$akProjDir}/scripts/voiceover_tts.py --align-only` untuk menghasilkan `sentence_times.json` & `word_times.json` asli (`estimated: false`).";

                $extraRoleContext = "## MODE ANIMATION KIT STUDIO ASLI (`[{$akCode} · {$akTag}] {$akName}` → `{$akFolder}` — 100% IDENTIK SKILL!)\n"
                    . "- **WAJIB BACA PERTAMA (READ-ONLY — DILARANG MENGUBAH FILE INTI KIT!):**\n"
                    . "  1. Baca `{$kitRoot}/{$akFolder}/SKILL.md` dan semua file di `{$kitRoot}/{$akFolder}/references/` untuk memahami 100% aturan visual, palet, lighting, kamera, karakter, dan daftar *Revision Traps* style **`{$akFolder}`**!\n"
                    . "  2. **RUNTIME BERSAMA SIAP PAKAI (JANGAN `npm install` / `pip install` ULANG!):**\n"
                    . "     - Kit Root: `{$kitRoot}`\n"
                    . "     - Python 3.12 venv: `{$akPython}`\n"
                    . "     - Remotion Binary CLI: `node {$kitRoot}/node_modules/@remotion/cli/remotion-cli.js`\n"
                    . "     - Proyek Build Dir: `{$akProjDir}`\n"
                    . "- **ALUR PRODUKSI 100% ASLI SKILL (`{$akFolder}`):**\n"
                    . "  1. **Scaffold Proyek:** Buat `{$akProjDir}` dengan menyalin starter & skrip asli dari `{$kitRoot}/{$akFolder}/assets/starters/` (serta `assets/fonts/` bila ada) ke `{$akProjDir}/src/` dan `{$kitRoot}/{$akFolder}/scripts/` ke `{$akProjDir}/scripts/`.\n"
                    . "  2. **Naskah & Timing:** Tulis `{$akProjDir}/docs/script.md` & `{$akProjDir}/src/data/sentence_times.json` (Bahasa Indonesia, angka ditulis sebagai kata lisan, durasi ~{$duration} detik sesuai brief & daftar karakter wajib bila ada).\n"
                    . "  3. **Voice-Over, BGM & SFX Asli Style:** {$ttsNote} Lalu jalankan `{$akPython} {$akProjDir}/scripts/make_audio.py`, `preflight_audio.py`, dan `check_mix.py` (WAJIB `PASS`).\n"
                    . "  4. **Bangun Scene & Akting Asli Style `{$akFolder}`:** Kustomisasi file scene (`scenes.js` atau `areas.js` + `acting.js` + `callouts.js` sesuai struktur starter `{$akFolder}`) mengikuti 100% aturan `SKILL.md` (zero neon/glitch, zero karakter/papan terpotong, multi-keyframe kamera, ekspresi dinamis).\n"
                    . "  5. **Inspeksi Visual Wajib (`contact_sheet.png`):** Render midpoint still semua shot memakai `node {$kitRoot}/node_modules/@remotion/cli/remotion-cli.js still ... --gl=angle`, gabung ke `{$akProjDir}/out/stills/contact_sheet.png`, salin ke `docs/qc-frames/contact_sheet.png`, dan **WAJIB periksa langsung dengan `read_file`**! Jika ada papan terpotong / framing kurang pas, perbaiki maksimal 1–2 putaran sebelum render penuh.\n"
                    . "  6. **Render Final MP4 & Salin ke Dashboard Lantai 2:** Render penuh dari `{$kitRoot}`:\n"
                    . "     `node node_modules/@remotion/cli/remotion-cli.js render projects/{$akProjSlug}/src/index.jsx <CompId> projects/{$akProjSlug}/final.mp4 --gl=angle --concurrency=2 --image-format=jpeg --jpeg-quality=92 --crf=17 --audio-codec=aac --audio-bitrate=192k`\n"
                    . "     Lalu salin hasilnya ke workspace proyek Kantorku AI:\n"
                    . "     - `mkdir -p public/videos docs/qc-frames && cp \"{$akProjDir}/final.mp4\" public/videos/ugc-final.mp4 && cp \"{$akProjDir}/out/stills/contact_sheet.png\" docs/qc-frames/contact_sheet.png`\n"
                    . "     - Simpan juga ringkasan `docs/UGC_PRODUCTION_PACK.md` & `docs/CAPTION_PACK.md` di workspace proyek agar tampil rapi di Dashboard!\n"
                    . "- **⛔ ATURAN KETAT:** JANGAN pernah memodifikasi file inti di `{$kitRoot}/{$akFolder}/` atau `{$kitRoot}/animation-kit/`, dan JANGAN membuat `render.bat` atau `test_render.bat`.";
            } elseif ($contentType === 'image_design') {
                $topicRule = $isProductCampaign
                    ? 'Bila mempromosikan produk dengan foto di atas, WAJIB sertakan path foto produk asli ke `image-generator` agar kemasan, warna, & merek **100% SAMA PERSIS dengan aslinya**.'
                    : "{$nonProductGuard}\n- Rancang tiap slide (`slide-1.png`..`slide-4.png`) dengan foto/ilustrasi editorial bertema topik **{$topicLabel} — {$subtopicLabel}** sesuai `docs/UGC_BRIEF.md`, headline Bahasa Indonesia besar terbaca jelas ala slide media viral Instagram, dan poin ringkas.\n- Set `show_product_thumb: false` dan JANGAN tempel foto produk skincare apapun.";
                $extraRoleContext = "## MODE GAMBAR / DESAIN ESTETIK SOSMED (`{$imageRatio}` — TANPA VIDEO)\n### Lampiran / Referensi Terdeteksi:\n{$authenticListText}\n- BACA skill `.gemini/skills/remotion-motion-studio/SKILL.md`, `references/OBJECT_REALISM_GUIDE.md`, dan `references/STYLES_UGC_AND_IMAGE.md` terlebih dahulu.\n- Hasilkan **4 slide/poster desain gambar siap upload** ke **`public/designs/slide-1.png`** s.d. **`public/designs/slide-4.png`** dengan rasio **`{$imageRatio}`** dan gaya visual **{$styleLabel}** ({$styleGuide}), di mana ilustrasi tiap slide **100% sinkron menampilkan objek/situasi yang tertulis di slide tersebut** (untuk slide pembuka keluhan harian gunakan manusia utuh berpakaian & berambut, bukan manekin bedah organ!).\n- {$topicRule}\n- **WAJIB** panggil **`read_file`** pada ke-4 file `public/designs/slide-1.png`..`slide-4.png` setelah dibuat untuk memastikan tidak ada teks terpotong/salah eja, anatomi jari/objek mulus, dan kontras tajam (ulangi slide yang kurang rapi sebelum lanjut!).\n- Tulis **`docs/DESIGN_BOARD.html`** berisi pratinjau galeri semua slide + `docs/UGC_PRODUCTION_PACK.md`. Tidak perlu merender MP4.";
            } elseif ($contentType === 'youtube_long_doc') {
                $kingdomModeBlock = $isKingdomHistory
                    ? "- **👑 STANDAR ANIMASI SEJARAH KERAJAAN SUPER HIDUP, DETAIL & INTERAKTIF (⛔ HARAM SLIDE DIAM / POLIGON KOTAK / OBJEK POLOS!):**\n"
                    . "  - Karena peristiwa kerajaan lampau tidak memiliki video asli, **`~75%–85%` durasi video WAJIB berupa animasi 2D/2.5D HTML+SVG/Canvas+GSAP penuh gerak (`1920×1080`, `40–60` beat × `8–15 detik` sinkron per-kalimat)** — **⛔ DILARANG KERAS** membuat slideshow gambar statis, objek geometri polos/kurang detail, atau poligon peta kotak-kotak!\n"
                    . "  - **WAJIB MENGGABUNGKAN 5 ELEMEN HIDUP DETAIL BERIKUT:** (a) **Peta Kartografi Geografis Nyata (`window.KantorGeoAtlas`)**: wajib muat `<script src=\"{$toolsDir}/geo-atlas-kit.js\"></script>` di `<head>` `Scene2D.html` (juga disuntik otomatis oleh `render_html_to_mp4.mjs`) lalu gunakan `KantorGeoAtlas.drawAtlasSea()`, `KantorGeoAtlas.drawRegions()` (garis pantai asli Natural Earth 50m + sungai & pegunungan), `KantorGeoAtlas.drawCityPins()` (bebas tabrakan teks!), & `KantorGeoAtlas.drawAnimatedRoute()` berikon kapal jung/armada/pasukan (`badge: \"\"` di kiri bawah); (b) **Tokoh Kerajaan, Prajurit, Gapura & Kapal Super Detail (`8–18+` layer + shading bervolume + relief ukiran batu bata/logam/layar mengembang)** — raja bermahkota bertatah/sorban kesultanan, panglima berbaju zirah sisik + keris berlekuk, mata & jubah ekspresif berakting kata kerja (`ANIMASI ILUSTRASI`); (c) **Arsitektur & Paralaks 3 Lapis** (candi/gapura terukir, pendopo berukir, awan, obor berkedip, asap, partikel debu/bara `embers`); (d) **Integrasi Foto Asli Temuan Masa Lampau (`6–10` foto HD museum/Wikimedia bebas watermark)**: prasasti batu, koin kuno, patung/relief, manuskrip (**`FOTO ASLI` + `Sumber: ...`**), atau foto situs reruntuhan hari ini (**`FOTO LOKASI` + `Sumber: ...`**); (e) **BGM Sejarah Epik:** gunakan `{$toolsDir}/studio-audio/bgm_nusantara_epic.wav` atau `{$toolsDir}/studio-audio/bgm_cinematic.wav` pada volume **`0.30–0.36` (default `0.33`)** + SFX historis!\n"
                    . "  - **THUMBNAIL SEJARAH KERAJAAN CTR TINGGI (`public/videos/thumbnail.jpg` via `image-generator`):** Gaya kolase epik ala *Historibnu / Ghazaliyin / Animated History* — arsitektur istana/gapura megah + raja/panglima ekspresif + peta wilayah bercahaya + judul besar 2 warna super kontras!\n"
                    : "- **2. PRIORITAS FOOTAGE ASLI (FOTO / VIDEO / REKAMAN SUARA 911-119) + RESTORASI HD + KREDIT SUMBER DI DALAM VIDEO:**\n"
                    . "  - Prioritaskan foto/video/rekaman suara asli dari **berbagai sumber publik tepercaya** (portal berita resmi, situs instansi/polisi/pengadilan, Wikimedia Commons, press photo, maupun arsip publik — **TIDAK terbatas pada Wikimedia saja!**) selama **mencantumkan kredit sumber secara jelas** dan tetap mematuhi etika (non-grafis, tanpa wajah anak pelaku/ABH)! Gunakan tool permanen `python3 {$toolsDir}/fetch_news_footage.py --workspace . --urls <url_artikel_berita_terverifikasi...>` (otomatis mengambil `og:image`, konversi `.webp` → `.jpg`, & menulis kredit lengkap ke `public/footage/news_manifest.json`), lalu **WAJIB cek tiap foto dengan `read_file`** sebelum dipakai! Jika foto/video asli buram, **WAJIB perbaiki jadi HD** (upscale + denoise + sharpen FFmpeg/Pillow).\n"
                    . "  - Gunakan BGM khas kasus/misteri yang konsisten di `{$toolsDir}/studio-audio/bgm_kasus_misteri.wav` (`volume 0.32–0.38`, target default `0.35`, agar suasana misteri terasa jelas & sinematik tapi VO tetap jernih) + SFX ringan tidak lebay.\n"
                    . "  - **THUMBNAIL YOUTUBE `16:9` CTR TINGGI (`public/videos/thumbnail.jpg`):** Wajib buat thumbnail `16:9` tajam & memancing klik ke **`public/videos/thumbnail.jpg`** memakai salah satu dari 2 gaya unggulan yang disetujui Bos Alwi: (A) **Kolase Arsip Foto Asli** (foto-foto asli kasus ditempel miring bergaya kertas arsip berbingkai robek + selotip kertas + kartu peta/bukti tengah + stempel merah tegas + headline besar 2-warna berkapsul oranye/merah di atas), ATAU (B) **Host `ALWI` + Adegan 2.5D + Foto Arsip Asli** + 2–4 kata teks besar kontras — lalu cek dengan `read_file`!\n";
                $ytMinSec = max(480, $duration);
                $ytMinMin = (int) round($ytMinSec / 60);
                $ytBMin = max(40, (int) round($ytMinSec / 14));
                $ytBMax = max(70, (int) round($ytMinSec / 8));
                $extraRoleContext = "## MODE KHUSUS DOKUMENTER PANJANG YOUTUBE 16:9 (`1920×1080` • MINIMAL {$ytMinMin} MENIT / {$ytMinSec} DETIK — BOLEH 15–25+ MENIT MENGIKUTI NASKAH UTUH SINTA!)\n"
                    . "- **WAJIB BACA PERTAMA:** Baca `.gemini/skills/youtube-long-doc-studio/SKILL.md` untuk standar lengkap Dito & tim Lantai 2!\n"
                    . "- **1. RASIO `16:9` (`1920×1080`), DURASI MINIMAL `>= {$ytMinSec} DETIK` (`>= {$ytMinMin} MENIT`, BOLEH 15–25+ MENIT!), & TANPA SUBTITLE LAYAR:** Render lewat `node {$toolsDir}/render_html_to_mp4.mjs --html docs/Scene2D.html --audio <audio_mix.m4a> --output public/videos/ugc-final.mp4 --width 1920 --height 1080 --fps 24`. **JANGAN pernah memangkas beat/cerita Sinta** hanya demi memperpendek durasi ke {$ytMinMin} menit — ikuti 100% panjang utuh `UGC_VIDEO_PLAN.json` (`15–25+ menit` sepenuhnya valid!). " . ($isKingdomHistory ? "**WAJIB SINKRONKAN MENIT DI JUDUL (`dalam <X> Menit`):** Setelah `ugc-final.mp4` selesai dirender dan durasi detik aktual diketahui (`actualMin = Math.round(durationSec / 60)`), **WAJIB pastikan `content_title` di `UGC_VIDEO_PLAN.json` dan Judul di `CAPTION_PACK.md` tetap memakai format `dalam {actualMin} Menit`** (mis. `Sejarah Kerajaan Sriwijaya dalam 15 Menit`, BUKAN menghapus angka menitnya!)." : "Jika judul mencantumkan angka menit, sinkronkan dengan durasi menit aktual video.") . " **⛔ DILARANG** memasang subtitle di layar (`subtitle_style: \"none\"`) karena VO ElevenLabs laki-laki sudah jernih.\n"
                    . $kingdomModeBlock
                    . "- **⏱️ HEMAT LIMIT CARI FOTO/FOOTAGE ASLI (MAKS. 2–3 MENIT / 1 SKRIP BATCH!):** Unduh maksimal **`6–10` foto asli** (plus `1–2` klip video pendek bila relevan) sekaligus dalam **1 skrip batch paralel (`timeout <= 12 dtk/URL`, maks. 2 kali percobaan)**. Jika URL gagal/diblokir, **langsung lewati** dan ganti dengan **`ANIMASI ILUSTRASI`** — dilarang berputar-putar mencari footage sampai puluhan giliran!\n"
                    . "- **🎯 ZERO-DRIFT PER-KALIMAT (`{$ytBMin}–{$ytBMax}+` BEAT × `9–14 DETIK`, IKUTI JUMLAH BEAT `UGC_VIDEO_PLAN.json`!):** Pecah/ikuti naskah Sinta menjadi **`{$ytBMin}–{$ytBMax}+` beat visual (`1–2 kalimat` / `9–14 detik` per beat)** dan generate **1 file audio ElevenLabs per beat** (atau `/with-timestamps`) sehingga `t0..t1` setiap pergantian frame dihitung langsung dari panjang sampel PCM aktual — **DILARANG menebak `b2`/`b3` di dalam 1 file audio 40 detik**!\n"
                    . "- **⛔ ZERO `image-generator` UNTUK ADEGAN VIDEO (HANYA UNTUK THUMBNAIL!), DILARANG SLIDESHOW GAMBAR STATIS, DILARANG KOTAK PARAGRAF TEKS POWERPOINT, DILARANG OBJEK PRIMITIF MALAS, & DILARANG TELAT PINDAH SCENE!**\n"
                    . "- **3. TATA LETAK 4 SUDUT BERSIH & SENSOR MONETISASI:**\n"
                    . "  - **Kanan Atas:** Watermark halus (`Muh Alwi Syahrir` / `watermark_text`) **polos tanpa kotak**. **Kiri Atas:** **SATU kartu bab dokumenter terpadu elegan** (`border-radius: 12px`, frosted gelap + **batang aksen emas vertikal utuh `4px` di dalam kiri**, baris 1 badge **`BAB N`** + judul bab, baris 2 tahun + sub-judul sejajar kiri **tanpa mengulang angka tahun ganda** — **DILARANG** 2 pill bertumpuk miring & **DILARANG** `border-left` pada `border-radius` yang memicu garis lengkung `(`!). **Kiri Bawah (WAJIB HALUS `13px`, ZERO `backdrop-filter`, & ANTI KEDAP-KEDIP!):** gunakan pill mikro solid-transparan (`background: rgba(15,23,42,0.74)`, `border: 1px solid rgba(255,255,255,0.16)`, `13px`, `padding: 5px 12px`, **JANGAN pakai `backdrop-filter`** agar tidak jadi kotak kosong!) dan jauhkan kartu fakta (`y <= 760`):\n"
                    . "  - **🌈 PENCAHAYAAN SIANG/PAGI/SENJA/MALAM SESUAI NASKAH (⛔ ANTI MALAM TERUS!):** Jangan membuat semua adegan gelap `#050a14`/`#101e2b`/`#1b2e26` seperti tengah malam! Adegan kejayaan, pelayaran dagang, belajar wihara, kota ramai, atau diplomasi WAJIB terang cerah alami sesuai naskah (langit biru siang/pagi keemasan + daratan hijau/terakota terang + peta `theme: 'daylight'`/`'parchment'`); tema gelap/malam (`night_mystery`/`storm_war`) HANYA untuk adegan yang memang malam, badai, atau serangan gelap!\n"
                    . "    1. **`VIDEO ASLI`** / **`FOTO ASLI`** / **`REKAMAN ASLI`** + `Sumber: ...`: **WAJIB** dipakai untuk **6–10 foto asli temuan arkeologi/museum/Wikimedia** (*prasasti batu, arca, candi*) maupun footage kasus nyata (`6–10` file di `public/footage/*.jpg`), **DILARANG** mengganti artefak nyata dengan vektor batu kartun polos di kotak hitam!\n"
                    . "    2. **`VIDEO LOKASI`** / **`FOTO LOKASI`** + `Sumber: ...`: Untuk video/foto suasana lokasi situs/candi/kota yang sama hari ini.\n"
                    . "    3. **`ANIMASI ILUSTRASI`** (tanpa sumber): Untuk adegan animasi **DAN** khusus sejarah kerajaan (`kerajaan_indonesia`) wajib **dipertahankan stabil konsisten di seluruh beat non-foto** (DILARANG mengosongkan `badge: \"\"` tiap berpindah ke peta lalu muncul lagi karena bikin pojok kiri bawah **kedap-kedip** tiap 10 detik!).\n"
                    . "    4. **PROPORSI PETA WAJAR (`<= 25%`) + ANTI KOTAK-KOTAK:** Peta HANYA dipakai saat narasi membahas letak wilayah/rute laut (DILARANG memvisualisasikan adegan wihara, istana, pasar darat, diplomasi, atau konflik keraton sebagai peta/laut melulu!), gunakan HANYA 1 kompas (kanan atas) & taruh bar bawah rapi bebas tabrakan pulau/label/player bar; **DILARANG** membuat adegan penelitian/dokumen hanya 2 kotak teks melayang di depan lantai polos & langit berawan!\n"
                    . "  - **Kanan Atas & Kiri Atas (⛔ ANTI DOBEL KETERANGAN!):** Kanan atas **HANYA** watermark halus (`Muh Alwi Syahrir`) polos tanpa kotak — **⛔ DILARANG keras membuat kotak tahun/judul tambahan (`yearText`, `1292 M`, dll.) di kanan atas** agar TIDAK dobel keterangan kanan & kiri! Kiri atas: pill oval gelap berborder emas (`Bab 1 • ...`) + maks 1 baris sub-label tahun/adegan di sisi kiri.\n"
                    . "  - **Kanan Bawah (ZONA AMAN MUTLAK `x >= 1610, y >= 760`):** Sprite permanen Host di `{$toolsDir}/host-avatars/alwi/` (`host_idle.png`, `host_talk.png`, `host_shock.png`) **TANPA kotak/bingkai/background** (`z-index: 60`, floating transparan bersih `225×225px`) + kapsul **biru gelap (`#0f172a → #1e293b`) berborder emas (`2px solid #fbbf24`)** (`margin-top: -2px` agar tidak menutup dada host!) bertuliskan **`HOST`** putih tebal + lip-sync amplitudo audio! Area kanan bawah (`x >= 1610, y >= 760`) WAJIB 100% kosong dari pulau/kapal/karakter/kartu!\n"
                    . "  - **⛔ DILARANG KERAS** teks teknis (`2.5D Studio`, `AUTO-FALLBACK`, `HD RESTORED`, `YT SAFE`), dan pastikan `ctx.fillText` dalam kotak memakai `maxWidth` / `wrapText` agar tidak pernah meluber!\n"
                    . "  - **SENSOR BEEP `1000 Hz` (`tiiit`) + BLUR KATA KASAR/SENSITIF:** Sensor beep `1000 Hz` bila ada kata kasar/umpatan/kata sensitif di VO maupun rekaman suara asli.\n"
                    . "- Setelah render `public/videos/ugc-final.mp4`, jalankan `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4` dan cek frame QC dengan `read_file`!";
            } elseif ($contentType === 'short_doc_vertical') {
                $shortDur = ($duration < 60 || $duration > 120) ? 90 : $duration;
                $extraRoleContext = "## MODE KHUSUS DOKUMENTER PENDEK VERTIKAL 9:16 (`1080×1920` • 60–120 DETIK • BERSIH TANPA HOST & TEKS BAWAH)\n"
                    . "- **1. RASIO `9:16` (`1080×1920`), DURASI WAJIB `60–120 DETIK` (TARGET `{$shortDur} DETIK`):** Render lewat `node {$toolsDir}/render_html_to_mp4.mjs --html docs/Scene2D.html --audio <audio_mix.m4a> --output public/videos/ugc-final.mp4 --width 1080 --height 1920 --fps 24`.\n"
                    . "- **2. ⛔ ATURAN TAMPILAN BERSIH WAJIB (REVISI PERMANEN BOS):**\n"
                    . "  - **DILARANG** menampilkan avatar/label **`HOST`** di pojok kanan bawah maupun di mana pun di dalam frame.\n"
                    . "  - **DILARANG** menampilkan teks sumber, kredit foto (`Sumber: ...`), atau badge kategori (`ANIMASI ILUSTRASI` / `FOTO ASLI` / `FOTO LOKASI`) di bagian bawah layar.\n"
                    . "  - **Kanan Atas:** Watermark halus polos sesuai `watermark_text` (`{$watermarkText}`).\n"
                    . "  - **Bagian Bawah:** HANYA **subtitle utama** (`{$resolvedSubtitleStyle}`) di zona aman Reels/Shorts/TikTok (`bottom: 240–320px`). Seluruh sumber berita/foto dicantumkan rapi di `docs/POSTING_PACK.md` (caption/deskripsi), BUKAN ditempel di dalam video.\n"
                    . "- **3. ⛔ WAJIB FOOTAGE / FOTO ASLI MINIMAL `3–5` FILE DI `public/footage/` (HARAM 100% ANIMASI VEKTOR!):** Meskipun hanya Reels/Shorts/TikTok `1–2` menit, **WAJIB** memuat minimal **`3–5` foto/dokumentasi asli** (disimpan di `public/footage/` dan benar-benar dirender di dalam `docs/Scene2D.html`, minimal `35%–50%` adegan!). **WAJIB jalankan** `python3 {$toolsDir}/fetch_news_footage.py --workspace . --urls <url_artikel_berita_terverifikasi...>` (otomatis mengambil foto `og:image` asli dari portal berita resmi/instansi/press photo, konversi `.webp` → `.jpg`, & mencatat kredit sumber ke `public/footage/news_manifest.json`) — **JANGAN hanya Wikimedia/foto gedung kota umum!** Periksa tiap foto dengan `read_file` (pastikan non-grafis, tanpa wajah ABH belum diburamkan, & bukan foto hoaks), lalu cantumkan sumber lengkap di `docs/POSTING_PACK.md`! **Tari (`ugc_reviewer`) WAJIB `VERDICT: FAIL`** jika `public/footage/` kosong atau video masih 100% animasi vektor tanpa foto asli!\n"
                    . "- **4. VISUAL & AUDIO:** Gaya **`{$style}`** ({$styleLabel}) — padat, tempo cepat, hook 3 detik pertama kuat, `6–10` beat sinkron audio ElevenLabs per-beat, non-grafis & aman monetisasi.\n"
                    . "- Setelah render `public/videos/ugc-final.mp4`, jalankan `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4` dan cek frame QC dengan `read_file`!";
            } elseif ($contentType === 'animation_3d_code' && $engine === 'ai_motion_studio') {
                $sceneBudget = $duration >= 90 ? 8 : ($duration >= 45 ? 6 : 4);
                $silentMetaphor3dGuard = ($style === '3d_metafora_bisu' || $niche === 'cerita_bisu_metafora')
                    ? "\n- **🌧️🌅 KUNCI STYLE UNGGULAN `3d_metafora_bisu` (ANIMASI CERITA BISU 3D THREE.JS — KUALITAS RENDER KONSISTEN CANTIK, TAPI DUNIA & OBJEK 100% UNIK SESUAI NASKAH!):**\n"
                    . "  - **100% TANPA VO & TANPA SUBTITLE:** Set `\"content_type\": \"animation_3d_code\"`, `\"style_key\": \"3d_metafora_bisu\"`, `\"no_voiceover\": true`, `\"voiceover_text\": \"\"`, `\"subtitle_style\": \"none\"`, `\"hide_top_title\": true`, `\"bgm_track\": \"bgm_story_piano.wav\"`, `\"bgm_volume\": 1.35`.\n"
                    . "  - **🎯 REFERENSI TEKNIK RENDER 3D (BEDA DARI ISI CERITA!):** Baca `{$toolsDir}/templates/metafora_bisu_3d_reference.html` **HANYA untuk meniru STANDAR KUALITAS RENDERING & TEKNIKNYA** (`setPixelRatio(2)`, `ACESFilmicToneMapping`, `PCFShadowMap 2048×2048`, `PMREMGenerator`, tokoh 3D organik `LatheGeometry` Pixar-style berbayangan nyata, lampu volumetrik ber-alpha lembut, `THREE.Points` bokeh bulat lembut `map`, pill kaca `data-ka-keep=\"1\"`, & tipografi penutup bulat tegas Kapurnama `'KantorRounded'` `paint-order: stroke fill` + aksen emas `#FBBF24`).\n"
                    . "  - **VARIASI SET & OBJEK 100% MENGIKUTI NASKAH (JANGAN ITU-ITU TERUS!):** Boleh memakai elemen jalan/hujan/jembatan jika memang tertulis di naskah proyek ini, namun **JANGAN asal menyalin halte + jembatan dari file referensi jika naskah membahas dunia/objek lain**! Bangun **SET DUNIA 3D, OBJEK METAFORA FISIK, KONTAK AKTING MIKRO, & WARNA PAKAIAN TOKOH 100% SESUAI `docs/UGC_VIDEO_PLAN.json`** (mis. kamar tidur malam + jam dinding raksasa + bola pikiran + jendela fajar; stasiun kereta + payung + koper + pintu rumah kayu hangat; bengkel tembikar + guci retak emas; tangga batu gunung + ransel batu beban + lentera + puncak awan; ladang kering retak + ember air + pohon buah; labirin kaca + layar HP holografik + kebun cahaya; dermaga + perahu + mercusuar; taman sunyi + lilin/lampion + kucing kecil!).\n"
                    . "  - **AKTING MIKRO SEBAB-AKIBAT 100% SINKRON NASKAH & TIPOGRAFI KAPURNAMA (`<div id=\"ui-layer\" data-ka-keep=\"1\">`):** Baca seluruh `scenes[]` di `docs/UGC_VIDEO_PLAN.json` satu per satu dan **WAJIB wujudkan 100% objek, papan/label, aksi tokoh, kurva meter `%`, & resolusi sesuai naskah (ZERO adegan melenceng atau dilewati!)**. Beri **jeda akting `1.5–2.2 detik` + *camera push-in*** pada tiap titik balik penting (menatap objek, reaksi, memilih, memperbaiki, membuka pintu, menolong) agar penonton langsung paham 100% ceritanya tanpa suara! Partikel `THREE.PointsMaterial` **WAJIB** pakai tekstur bokeh bulat halus (`map`), papan teks 3D wajib pakai `measureText()`, dan quote penutup memakai CSS **font bulat tebal bersih `'KantorRounded', 'SF Pro Rounded', 'Arial Rounded MT Bold'` (`font-weight: 900`, putih `#FFFFFF`, kata kunci akhir warna emas `#FBBF24`, `-webkit-text-stroke: 8px #1e1828; paint-order: stroke fill; filter: drop-shadow(...)` — HARAM jagged Canvas `strokeText`!)**."
                    : '';
                $extraRoleContext = "## MODE KHUSUS ANIMASI 3D THREE.JS KODE MULTI-ADEGAN (`docs/Scene3D.html` → MP4 • ZERO IMAGE-GENERATOR!){$silentMetaphor3dGuard}\n"
                    . "- **WAJIB BACA PERTAMA:** Baca `.gemini/skills/remotion-motion-studio/SKILL.md`, **`references/OBJECT_REALISM_GUIDE.md`** (kamus proporsi & sub-bagian asli semua benda/organ/tubuh/kemasan/rumah!), dan `references/STYLES_3D.md` terlebih dahulu!\n"
                    . "- **STANDAR VISUAL STUDIO THREE.JS 3D KUALITAS TINGGI (OBJEK & TUBUH WAJIB MIRIP BENTUK ASLI — BUKAN BALOK/KAPSUL/STIK KASAR!):**\n"
                    . "  1. Tulis **1 file HTML 3D WebGL lengkap di `docs/Scene3D.html`** (`1080×1920`, tanpa perlu `<script>` CDN eksternal karena `window.THREE`, `window.Kantor3D`, **`window.gsap`**, & **`window.KantorMotion`** otomatis disuntikkan lokal oleh exporter).\n"
                    . "  2. **WAJIB MULTI-ADEGAN NYATA (`{$sceneBudget}`–10 `THREE.Group` 3D BERBEDA), `100%` SINKRON NASKAH, & PEMISAHAN TEGAS `ADEGAN SITUASI HARIAN` VS `ADEGAN ORGAN DALAM`:**\n"
                    . "     - **ADEGAN SITUASI / KELUHAN HARIAN (Mis. `Adegan 1` Hook habis makan mata ngantuk & perut kekenyangan, tenggorokan haus, bangun pagi lemas, duduk kerja pegal, atau `Adegan Tips Harian`):** **WAJIB** tampilkan **tokoh manusia utuh berambut & berpakaian memakai `Kantor3D.everydayPerson3D({ gender, hairStyle, pose: 'full_sleepy', fullBelly: true, eyes: 'sleepy', touchThroat: true, seated: true })`** di latar keseharian nyata (meja makan/kursi/kamar) lengkap properti yang disebut VO (mangkuk nasi, es teh manis, gelas kopi, dll.)! **⛔ ATURAN GENDER WAJIB:** Jika topik biologis khusus wanita (*haid, menstruasi, PMS, hamil, menyusui, keputihan, rahim, menopause*), **WAJIB** set `gender: 'female'` + `hairStyle: 'long' | 'ponytail' | 'bob' | 'hijab'` (DILARANG KERAS karakter pria/rambut pendek cowok!); jika topik khusus pria (*jenggot/kumis/prostat*), set `gender: 'male', hairStyle: 'short'`! **⛔ DILARANG KERAS** menampilkan kepala manekin gundul berleher terkelupas trakea/faring atau rusuk kaca transparan berisi lambung/pankreas pada adegan situasi harian!\n"
                    . "     - **ADEGAN PENJELASAN MEKANISME BIOLOGIS (`Adegan 2 dst.` saat VO membahas proses di dalam tubuh seperti darah pekat, pankreas memompa insulin, asam lambung, kristal sendi):** Barulah tampilkan fokus makro 3D organ dalam, pembuluh darah, sel, atau blok jaringan cutaway berdetail tinggi tanpa menempelkan kepala manekin gundul!\n"
                    . "  3. **KEASLIAN BENTUK BENDA, ORGAN & ANATOMI (`OBJECT_REALISM_GUIDE.md` + `Kantor3D.loftSlices` & `variableTube`):**\n"
                    . "     - **a) PEMAHAT BENTUK ORGANIK/INDUSTRI NYATA (`Kantor3D.loftSlices`, `variableTube`, `hairStrand` & `hairBundle` — ZERO BALOK/KAPSUL KAKU & ZERO CELAH!):** Gunakan `Kantor3D.loftSlices(slices, opts)`, `Kantor3D.variableTube(points, radii, opts)`, `Kantor3D.hairStrand`, `Kantor3D.hairBundle`, & `THREE.LatheGeometry` sesuai `OBJECT_REALISM_GUIDE.md` agar setiap objek, rambut, organ, alat, & anggota tubuh menyatu mulus tanpa celah renggang, tanpa tabung rambut tumpul tegak `90°`, tanpa pembuluh melayang di luar kulit, dan tanpa cincin `Torus` memotong mesh!\n"
                    . "     - **b) PENCAHAYAAN, HELPER KARAKTER HARIAN/OLAHRAGA & MATERIAL PBR SPESIFIK STYLE (`{$style}` — `{$styleLabel}`):** Ikuti resep eksak style **`{$style}`** di `references/STYLES_3D.md`! Gunakan `Kantor3D.setupStudioLighting(scene, renderer)` (untuk style gelap/sinematik) atau `Kantor3D.setupLightStudio(scene, renderer, bgHex)` (untuk style cyclorama terang seperti `skala`/`bongkar`/`precision`/`rancang`/`ulik`), serta helper bawaan `Kantor3D.everydayPerson3D` (untuk adegan keluhan/kebiasaan harian manusia utuh berambut & berpakaian, mata ngantuk, perut kekenyangan!), `Kantor3D.footballPitch`, `Kantor3D.soccerBall`, `Kantor3D.goalPost`, `Kantor3D.trajectoryArrow3D`, `Kantor3D.stylizedPlayer3D` (untuk `stadion_taktik`/`tarkam`/`lidi`/`kotak`/`cerdik`/`rintis`/`negeri`), `Kantor3D.organTissueMaterial`, `Kantor3D.glassLiquidMaterial`, `Kantor3D.ceramicTileMaterial`, `Kantor3D.skinMaterial`, `Kantor3D.hairMaterial`, `Kantor3D.anatomicalCutCap`, `Kantor3D.fabricKnitMaterial`, `Kantor3D.leatherMaterial`, `Kantor3D.woodMaterial`, `Kantor3D.studioPedestal`, & `Kantor3D.createAtmosphereParticles`.\n"
                    . "     - **c) KELENGKAPAN `8–15` SUB-KOMPONEN PENGENAL & SILUET SERONG `3/4` (`|rotation.y| = 0.65..1.18` rad):** Setiap benda utama wajib dirakit lengkap bagian-bagian pengenal nyatanya sesuai `OBJECT_REALISM_GUIDE.md` dan diputar pada sudut profil 3/4 agar siluet aslinya langsung dikenali 100% dalam 0,5 detik (jangan menghadap lurus `0°` tumpul atau `90°` saling menutupi!).\n"
                    . "     - **c) STRUKTUR INTERNAL CUTAWAY DI DEPAN (`zFront + 0.045`) & ORIENTASI ALAT BENAR:** Taruh seluruh saluran folikel/akar/kelenjar/saraf/pembuluh/pipa di bidang potong depan `z = depth * 0.5 + 0.045` (`Kantor3D.placeOnCutawayFront(mesh, depth)`), dan pastikan kepala kerja alat menyentuh permukaan dengan gagang mengarah keluar (`+Y`).\n"
                    . "     - **d) KAPSUL TENGAH PROPORSIONAL TERKUNCI LAYAR (`Kantor3D.makeScaleLabel`) & 100% SINKRON VO:** Untuk 1 keterangan ringkas di bawah model 3D (maksimal **1 kapsul `2–4 kata` per adegan**, mis. `\"KOMPRES SEJUK 10 MENIT\"`), **WAJIB** panggil `window.Kantor3D.makeScaleLabel(text)` (proporsi piksel layar otomatis terkunci `~74px` di jarak `camera.z` berapa pun — **DILARANG KERAS** menulis fungsi `makeScalePill`/`CanvasTexture` sendiri!). Pastikan angka/kata label **100% sesuai kata yang diucapkan VO** (jangan menulis angka yang tidak disebut VO!). Jaga safe-zone `x: 70px–1010px`, `y: 300px–1360px`!\n"
                    . "  4. **KONTRAK WAJIB `window.renderAt(t, state)` & KOREOGRAFI KAMERA 3D HIDUP + PARTIKEL VFX + 42 FOLEY SFX (`window.gsap` + `window.KantorMotion`):** Exporter memanggil `window.renderAt(t, state)` tiap frame (`30fps`), di mana `state = { t, duration, progress, sceneIndex, sceneCount, sceneLocalT, sceneProgress, sceneTitle, sceneKicker, sceneFacts }`. Untuk setiap adegan, WAJIB gunakan **`const tl = KantorMotion.timeline({ sceneIndex })`** dengan **ZERO kamera diam kaku**: **`const cam3d = KantorMotion.glideCamera3D(tl, camera, waypoints)`** (otomatis membawa *subtle breathing drift* + *push-in/orbit/pull-back*!), tambah hentakan klimaks **`cam3d.punchZoom(at, { fovDelta: 5.5 })`** & **`cam3d.shake(at, { intensity: 0.14 })`**, hidupkan partikel & VFX dengan **`KantorMotion.createWeatherParticles3D(scene, tl, { preset: 'dust'|'rain'|'snow'|'embers'|'bubbles'|'sparks' })`**, **`KantorMotion.createBurst3D(scene, tl, at, { origin, color })`**, **`KantorMotion.createShockwave3D(scene, tl, at, { origin, color })`**, `popIn3D`, `stagger3D`, `to3D`, dan kunci micro-SFX dari **42 Foley SFX Studio** via **`KantorMotion.sfx(tl, localT, ...)`**, lalu panggil **`KantorMotion.scrub(tl, state.sceneLocalT)`** di dalam `renderAt`!\n"
                    . "  5. **HUD RESMI MINIMALIS (ATAU KANVAS PENUH `hide_top_title` UNTUK STYLE CERITA) & 42 FOLEY SFX STUDIO:** Exporter resmi (`#ka-official-hud`) otomatis merender **1 Pill Kicker di Atas (`top: 126px`)**, **Judul Utama Display 2-Warna (`top: 184px`)**, **Logo Brand Kanan Atas**, & **Subtitle Karaoke di Bawah (`bottom: 188px`)** (khusus style cerita/sinematik 3D seperti `3d_code_palung`/`3d_code_worldforge`/`3d_code_cinestory`/`3d_code_storybook`/`3d_code_character_flow`, judul atas otomatis disembunyikan agar pemandangan 3D penuh lapang!). **DILARANG** membuat `#hud` HTML, `hudScene`, atau `#metric-badge` sendiri! Isi `scenes[i].sfx_cue` & opsional `scenes[i].sfx_events` dari **42 Foley SFX Studio** (`soft_pop`, `pop_alert`, `scan_tech`, `electric_zap`, `heartbeat`, `water`, `spray_mist`, `fabric_pillow`, `brush_scrub`, `metallic_click`, `glass_ding`, `chime_sparkle`, `page_turn`, `deep_impact`, `whip_whoosh`, `rock_crack`, `heavy_thud`, `thunder_storm`, `earth_rumble`, `wood_grow`, `cartoon_boing`, `stone_bounce`, `counter_tick`, `rain_gentle`, `wind_gust`, `fire_crackle`, `glass_shatter`, `bubble_pop`, `coin_clink`, `clock_tick`, `crowd_cheer`, `whistle_blow`, `keyboard_type`, `door_slam`, `riser_tension`, `success_fanfare` — **DILARANG** memakai `footsteps` untuk kata kiasan *langkah/lorong* atau `sizzle_heat` untuk rasa hangat tubuh!).\n"
                    . "  6. **6 PRINSIP UNIVERSAL ANTI-REVISI RONDE 1 (`STYLES_2D.md` Bab `A2` & `OBJECT_REALISM_GUIDE.md` Hukum #7–#11):** Kunci timing kamera & SFX ke `boundaries-*.json`; jangkar pengukur ruang di `#world` & jaga teks label/skala/grid `0%` tabrakan atau terpotong tepi; bentuk organik meruncing menyatu pangkal + lintasan objek mematuhi batas fisik nyata (zero clipping); framing 100% utuh saat objek bergerak + pose karakter hidup; tambahkan partikel atmosfer halus sesuai style & bersihkan elemen lama dengan `opacity: 0`; serta isi `\"bgm_track\"` + `\"bgm_volume\": 0.12`!\n"
                    . "  7. **ZERO `image-generator`:** Isi `scenes[i].image_path: \"\"` di `docs/UGC_VIDEO_PLAN.json` — JANGAN memanggil `image-generator` sama sekali.\n"
                    . "- Tulis `docs/UGC_VIDEO_PLAN.json` dengan `\"content_type\": \"animation_3d_code\"`, `\"style_key\": \"{$style}\"`, `\"subtitle_style\": \"{$resolvedSubtitleStyle}\"`, `\"tts_provider\": \"{$ttsProvider}\"`, `\"voice_character\": \"{$voiceCharacter}\"`, `\"watermark_text\": \"{$watermarkText}\"`, `\"voice\": \"{$resolvedVoice}\"`, `\"duration\": {$duration}`, `\"show_header\": false`, `\"show_scene_label\": false`, `\"show_cta\": false`, `\"voiceover_text\"`, dan array `scenes` (`{$sceneBudget}`–10 adegan lengkap dengan `title`, `kicker`, `facts`, `sfx_cue`, `voiceover_segment`, & `image_path: \"\"`).\n"
                    . "- **⚡ ALUR TURBO `1x PREVIEW` → `1x BATCH EDIT_FILE` → `1x RENDER MP4` (SELESAI `~5 MENIT`, ANTI LOOPING!):**\n"
                    . "  1. Kunci `docs/UGC_VIDEO_PLAN.json` (boleh preflight `--audio-only` 1x), lalu tulis `docs/Scene3D.html` yang padat, modular, & DRY (`750–1.350 baris` memakai `window.Kantor3D.*`).\n"
                    . "  2. Jalankan preview cepat **MAKSIMAL 1 KALI**: `node {$toolsDir}/preview_scene3d_frames.mjs --workspace . --plan docs/UGC_VIDEO_PLAN.json` (`~2,5 detik`), lalu panggil **`read_file` secara PARALEL dalam 1 giliran** ke semua `docs/qc-frames/scene-preview-1..N.jpg`! Jika ada proporsi/rotasi yang perlu dipoles, perbaiki sekaligus dalam **1 panggilan `edit_file` (`Edits: [...]` — DILARANG `write_file` ulang seluruh file dan DILARANG memutar `preview_scene3d_frames.mjs` berulang 2–4 kali!)**.\n"
                    . "  3. Tulis ringkas `docs/UGC_STORYBOARD.html` & `docs/UGC_PRODUCTION_PACK.md` paralel, lalu langsung render MP4 final 1x: `node {$toolsDir}/remotion-studio/render_remotion.mjs --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4` diikuti `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4`!";
            } elseif ($contentType === 'animation_2d_code' && $engine === 'ai_motion_studio') {
                $sceneBudget = $duration >= 90 ? 8 : ($duration >= 45 ? 6 : 4);
                $petaGuard = $style === '2d_peta'
                    ? "\n- **🗺️ KUNCI STYLE WAJIB KHUSUS `2d_peta` (GARIS PETA — SATU KANVAS TERBANG KAMERA GSAP DARI ATAS, PETA AKURAT & SFX HALUS!):**\n"
                    . "  - **⛔ DILARANG KERAS latar laut gelap (`#0B1D2D`, `#081521`, `#09141d`)!** Wajib `Kantor2D.createAtlasBackdrop(parent, { showCoords: true })` (laut atlas terang `#C4D9E4 -> #8BAEC3`), **`Kantor2D.createMapPin`**, dan **`Kantor2D.createAnimatedRoute`**. Pasang **`Kantor2D.createCompassRose(..., { y: 255 })`** & **`Kantor2D.createScaleBar`** di `<g id=\"hud\">` **DI LUAR `#world`** agar tidak ikut ter-zoom atau terpotong tepi!\n"
                    . "  - **🎥 WAJIB KAMERA SATU KANVAS (DILARANG GANTI-GANTI SLIDE / GAMBAR TERPISAH!):** Bangun **SATU `<g id=\"world\">` utuh** (`KantorMotion.timeline({ global: true })` + `KantorMotion.createCamera2D('#world', { svg })`) di mana peta makro & detail mikro (pulau zoom `'sebatik'`/`'sunda_strait'`, desa, `createDetailedHouse25D`, `createVolcanoIcon`) terpasang di koordinat nyatanya dalam peta yang sama! Gerakkan **GSAP kamera dari atas secara sinematik & mulus** (`>= 5` keyframe `cam.panTo` dengan **geser, zoom in, & zoom out** konsisten antar adegan) — **⛔ DILARANG KERAS** menukar slide/gambar (`<g id=\"scene-1\">`..`<g id=\"scene-N\">` atau `opacity: 0 -> 1` antar slide berbeda)! Untuk frame pembuka (`0–4s`), tampilkan komposisi **Hero Map Bubble** (pulau utama + garis batas/rute putus-putus + pin radar merah + *inset circle zoom bubble* di tengah-bawah `y >= 440`) dan jaga area kiri-atas (`y: 110..380`, sisi kiri sebelum kompas) bebas dari kartu putih besar agar thumbnail tampil bersih tanpa tabrakan!\n"
                    . "  - **DETAIL KARTOGRAFI, PULAU UTUH & DIORAMA ANTI KOTAK/LINGKARAN POLOS:** Untuk pulau WAJIB pakai **`Kantor2D.createGeoIsland(parent, region, opts)`** (tersedia Natural Earth 50m `'sumatra'`, `'malaya'`, `'singapura'`, `'bangka_belitung'`, `'jawa'`, `'madura'`, `'bali'`, `'nusatenggara'`, `'kalimantan'`, `'sulawesi'`, `'maluku'`, `'papua'`, `'china'`, `'sebatik'`, `'sunda_strait'`) — **⛔ DILARANG pulau oval/lonjong buatan tangan** dan **⛔ DILARANG menggambar pulau retak/renggang seolah daratannya terbelah fisik beneran** (garis batas merah & `createBorderPillar` melintasi pulau yang tetap utuh menyatu)! Untuk rumah/pohon/patok/gunung api **⛔ DILARANG `<rect>` / `<circle>` polos!** Wajib pakai `Kantor2D.createDetailedHouse25D`, `Kantor2D.createFoliageCluster`, `Kantor2D.createVolcanoIcon`, & `Kantor2D.createBorderPillar`!\n"
                    . "  - **🧲 THUMBNAIL TITLE WAJIB & SFX KALEM (ANTI-LEBAY):** Pastikan `" . '"thumbnail_title"`' . " di `docs/UGC_VIDEO_PLAN.json` berisi hook singkat **4–7 kata Bahasa Indonesia lisan yang bikin penasaran klik & 100% akurat logika fisik** (contoh: *\"Ruang Tamunya di Indonesia, Dapurnya di Malaysia!\"* — dilarang kalimat rancu seperti *\"terbelah sampai dapur\"*!). Untuk audio cukup `4–7` micro-SFX halus (`gain: 0.08..0.14`, jeda `>= 8 dtk`) yang 100% sesuai kata VO (`whoosh` lembut kamera, `page_turn` dokumen sejarah, `footsteps` langkah kaki, `earth_rumble` khusus gempa/gunung api) — **⛔ DILARANG** spam `deep_impact`/`heavy_thud`/`creak_knock`/`chime_sparkle`/`pop_alert`!"
                    : '';
                $duelGuard = $style === '2d_duel_diorama'
                    ? "\n- **⚡ KUNCI STYLE ORISINAL `2d_duel_diorama` (TEATER DIORAMA 2.5D SINEMATIK — 100% BEDA DARI MINECRAFT/STICKMAN & ANTI STIKER!):**\n"
                    . "  - **⛔ LARANGAN KERAS:** **DILARANG** stiker karakter copy-paste berbaris, **DILARANG** lantai papan catur datar, **DILARANG** kotak scoreboard merah-biru raksasa menutupi atas layar (pakai **plang kayu/papan nama fisik *diegetic*** bertuliskan label simetris jelas seperti **`TOKO A` vs `TOKO B`** / **`TIM A` vs `TIM B`** / **`DESA A` vs `DESA B`**!), dan **DILARANG** menjiplak Minecraft/stickman!\n"
                    . "  - **4 TIPE SHOT FILM 2.5D (`~85%` FULL-SCREEN):** Bangun **1 dunia 2.5D berlapis kedalaman** (4 layer paralaks + bayangan arah konsisten + perubahan cahaya siang→senja→malam hangat + *occlusion* karakter mengintip di balik meja/dinding): (1) *Wide Border Shot* (hanya Hook & Finale ~15%), (2) *Hero Close-Up / Two-Shot* (`1–2` tokoh besar `35–55%` layar + *foreground prop* di pojok), (3) *Mid-Wide 3/4 Elevated Shot* (transformasi lingkungan & properti nyata), (4) *High-Angle Aerial Shot* (skala makro + kontras komedi)!"
                    : '';
                $silentMetaphorDitoGuard = ($style === '2d_metafora_bisu' || $niche === 'cerita_bisu_metafora')
                    ? "\n- **🌧️🌅 KUNCI STYLE UNGGULAN `2d_metafora_bisu` (ANIMASI CERITA BISU SIDE-SCROLL 2D/2.5D — TANPA VO, LEBIH BAGUS & LEBIH DETAIL!):**\n"
                    . "  - **⛔ ZERO VOICEOVER & ZERO SUBTITLE:** Pastikan `docs/UGC_VIDEO_PLAN.json` menyimpan `\"no_voiceover\": true`, `\"voiceover_text\": \"\"`, `\"subtitle_style\": \"none\"`, `\"hide_top_title\": true`, `\"bgm_track\": \"bgm_story_piano.wav\"`, `\"bgm_volume\": 0.62`, serta `duration_seconds` & `sfx_events` di tiap scene (`render_remotion.mjs` otomatis melewati TTS & meracik BGM sinematik penuh + Foley SFX presisi!).\n"
                    . "  - **🎥 1 DUNIA SIDE-SCROLLING PARALAKS 5 LAPIS (1080×1920, 30FPS — DILARANG SLIDE TERPISAH!):** Bangun `docs/Scene2D.html` memakai **HTML5 Canvas2D beresolusi penuh `1080×1920`** (render deterministik `window.renderAt(t, state)` dengan PRNG tetap — ZERO `Math.random()` liar per frame!) yang menggulir kamera mulus mengikuti tokoh dari kiri ke kanan melintasi satu dunia berkesinambungan:\n"
                    . "    1. **Atmosfer & Pencahayaan Sinematik Lebih Detail:** Gradasi langit malam hujan (`#111827 -> #1e293b -> #334155`) → perlahan berubah menjadi **fajar keemasan hangat (`#2e294e -> #e78a6b -> #fde68a`)** lengkap awan paralaks, kerucut cahaya lampu jalan volumetrik (*soft additive radial glow*), hujan miring 2 lapis (jauh tipis + dekat tajam), kabut tipis melayang, & partikel kunang-kunang/kelopak bunga di akhir!\n"
                    . "    2. **Arsitektur Kampung/Kota Indonesia Kaya Detail:** Rumah atap genteng berbaris bertekstur, jendela kaca berpendar hangat dengan bingkai/tirai, tiang listrik + kabel menggantung, motor/tanaman/pagar, halte/pos ronda/papan kayu bertuliskan **rambu metafora** dari `UGC_VIDEO_PLAN.json` + siluet NPC duduk pasrah bermeter `0%`, jurang gelap & jembatan papan kayu retak, pepohonan berdaun berlapis bergoyang angin, serta **genangan air jalanan dengan pantulan cahaya vertikal + cincin riak tetes hujan**!\n"
                    . "    3. **Tokoh Bersendi Ekspresif + Diegetic Overhead Meter (`%`):** Gambar tokoh profil samping dengan anatomi bersendi mulus (kepala, rambut, mata berkedip + alis ekspresif, bahu, lengan atas/bawah, badan berjaket lipatan shading, ransel memantul, paha, betis, sepatu) yang **posturnya berubah nyata sesuai cerita** (jalan tegak → membungkuk lelah → jatuh berlutut dengan cipratan air → merangkak/bergantung → dibantu tokoh pendamping → melangkah tegak menuju fajar!). Di atas kepala setiap tokoh tampil **pill gelap elegan** berisi `meter_label`, angka `%` smooth tween, & bar tipis berpendar (emas → merah berkedip `<15%` → emas/hijau cerah saat pulih).\n"
                    . "    4. **Proyektil Kata Berpendar + Shockwave + Camera Shake:** Saat momen hantaman, luncurkan berkas energi merah/oranye menyala dengan teks putih kapital ber-outline tebal (`word_projectile`) yang menghantam tokoh memicu **cincin shockwave**, ledakan partikel bara, *camera trauma shake*, kilatan tepi merah, postur terpental, & penurunan meter!\n"
                    . "    5. **Finale Padang Bunga Fajar & 1 Kalimat Penutup (`ending_quote`):** Di `6–8 detik` terakhir, kamera mundur pelan memperlihatkan tokoh berjalan menuju cahaya fajar di antara bunga liar warna-warni bergoyang angin, lalu tampilkan **`ending_quote`** bersih ber-outline gelap lembut di langit atas (`y ≈ 20%–30%`) — **satu-satunya teks narasi di seluruh video!**"
                    : '';
                $extraRoleContext = "## MODE KHUSUS ANIMASI 2D HTML/SVG/CANVAS KODE MULTI-ADEGAN (`docs/Scene2D.html` → MP4 • ZERO IMAGE-GENERATOR!)\n"
                    . "- **WAJIB BACA PERTAMA:** Baca `.gemini/skills/remotion-motion-studio/SKILL.md`, **`references/OBJECT_REALISM_GUIDE.md`**, dan **`references/STYLES_2D.md`** (resep lengkap seluruh 48 style Motion 2D termasuk `2d_cerita_akar` & `2d_metafora_bisu`!) terlebih dahulu!{$petaGuard}{$duelGuard}{$silentMetaphorDitoGuard}\n"
                    . "- **STANDAR VISUAL STUDIO 2D HTML/SVG/CANVAS KUALITAS TINGGI (100% SINKRON NASKAH, SESUAI PALET STYLE `{$style}`, KAMERA `Camera2D` HIDUP & FOLEY PRESISI!):**\n"
                    . "  1. Tulis **1 file HTML 2D lengkap di `docs/Scene2D.html`** (`1080×1920`, seluruh aset vektor SVG/Canvas2D + CSS inline lokal tanpa `<script>` CDN eksternal karena **`window.gsap`** [`DrawSVGPlugin`, `MorphSVGPlugin`, `MotionPathPlugin`, `CustomEase`, `CustomWiggle`], **`window.KantorMotion`**, & **`window.Kantor2D`** sudah otomatis disuntikkan lokal oleh exporter!), mengeksekusi **palet warna latar, tekstur bidang, ketebalan garis, & koreografi gerak spesifik style `{$style}` (`{$styleLabel}`)** sesuai tabel `references/STYLES_2D.md`!\n"
                    . "  2. **WAJIB MULTI-ADEGAN NYATA (`{$sceneBudget}`–10 ADEGAN 2D BERBEDA) & `100%` SINKRON KATA-PER-KATA DENGAN NASKAH:** Setiap adegan di `docs/UGC_VIDEO_PLAN.json` WAJIB menampilkan komposisi SVG/Canvas unik yang **menggambarkan secara visual SELURUH benda, ekspresi, gejala fisik, lapangan/bola/grafik, maupun aksi yang diucapkan di `scenes[i].voiceover_segment` & `scenes[i].title`**! Pada **Adegan Situasi/Keluhan Harian** (mis. Adegan 1 habis makan mata ngantuk & perut kekenyangan, haus, leher pegal), **WAJIB gambar karakter manusia 2D utuh berambut & berpakaian** di latar nyata (meja makan/kursi/kamar) **TANPA bedah organ dalam**; barulah pada **Adegan 2+ Penjelasan Ilmiah** fokus ke penampang organ dalam/pembuluh/sel!\n"
                    . "  3. **KEASLIAN BENTUK BENDA, VARIASI PROP UNIK & KARAKTER EKSPRESIF (`OBJECT_REALISM_GUIDE.md` + `window.Kantor2D`):** Rakit setiap subjek (tokoh, objek cerita, lapangan/bola, organ, kemasan, pipa rumah) dari **`6–14` `<path>` Bezier berlapis (`C`/`Q` / `bezierCurveTo`)** lengkap gradien 3-stop & bagian pengenal aslinya — **⛔ DILARANG** menggambar subjek hanya pakai `<rect>`/`<circle>` polos (kecuali pixel/terminal) dan **⛔ DILARANG MENEMPEL PROP SERAGAM (penggaris kuning `createDepthRuler`, kartu kalender merah `createCalendarHud`, atau ikat kepala merah) di video yang tidak membutuhkannya** — pakai helper tersebut HANYA jika isi cerita memang membahas ukuran/hari, dan ciptakan tampilan tokoh & latar yang 100% unik sesuai cerita proyek ini! Setelah menulis `docs/Scene2D.html`, **WAJIB** jalankan `node {$toolsDir}/preview_scene3d_frames.mjs --workspace . --plan docs/UGC_VIDEO_PLAN.json` (pastikan `layout_issues: []`) dan periksa kritis seluruh `docs/qc-frames/scene-preview-1..N.jpg` via `read_file` sebelum render MP4!\n"
                    . "  4. **KONTRAK WAJIB `window.renderAt(t, state)`, KAMERA AFTER EFFECTS `KantorMotion.createCamera2D('#world')` (ZERO STATIC HOLD & ZERO JUMP-CUT!), PARTIKEL VFX & 42 FOLEY SFX:** Exporter memanggil `window.renderAt(t, state)` tiap frame (`30fps`), di mana `state = { t, duration, progress, sceneIndex, sceneCount, sceneLocalT, sceneProgress, sceneTitle, sceneFacts }`. **Di SEMUA 48 style 2D (`{$style}` — tetap 100% setia pada palet, tekstur, garis, & estetika khas `{$styleLabel}` di `STYLES_2D.md`!)**, WAJIB buat gerakan kamera hidup & sinematik tanpa diam beku dan tanpa *jump-cut* patah antar-adegan dalam 1 dunia (mulai kamera adegan `i+1` di posisi akhir adegan `i`, atau pakai 1 timeline global `KantorMotion.timeline({ global: true })`) dengan **`const cam = KantorMotion.createCamera2D('#world', { svg })`**: **`cam.drift`** (napas/dolly halus di momen tenang), **`cam.follow`** (mengikuti subjek/bola/aliran), **`cam.dollyZoom`** (push-in emosi & wide pull-back reveal), **`cam.whipPan`** ber-motion-blur nyata, **`cam.punchZoom`** (hentakan impact zoom), & **`cam.shake`**! Hidupkan atmosfer & aksi dengan **`Kantor2D.createParticles`** (11 preset: `dust`/`rain`/`snow`/`sparks`/`embers`/`leaves`/`confetti`/`bubbles`/`smoke`/`blood_cells`/`debris`), **`Kantor2D.createShockwave`**, **`Kantor2D.createSpeedLines`**, **`Kantor2D.createLightRays`**, `popIn2D`, `draw2D`, `morph2D`, `flowAlongPath2D`, `counter2D`, + kunci micro-SFX dari **42 Foley SFX Studio** lewat **`KantorMotion.sfx(tl, localT, ...)`**, lalu panggil **`KantorMotion.scrub(tl, state.sceneLocalT)`** di dalam `window.renderAt`!\n"
                    . "  5. **HEADER CANTIK RESMI (EDUKASI/DATA) ATAU KANVAS PENUH `hide_top_title` (STYLE CERITA/SINEMATIK):** Exporter resmi (`#ka-official-hud`) otomatis merender **Judul Utama + 1 Pill Kicker di Atas (`top: 146px`)** serta **Subtitle Karaoke di Bawah (`bottom: 188px`)** untuk style edukasi/data/anatomi/rumah/sport, dan **otomatis menyembunyikan kotak judul atas (`hide_top_title: true`)** untuk semua style cerita/sinematik 2D (`2d_cerita_akar`, `2d_orbit`, `2d_batin`, `2d_peta`, `2d_suar`, `2d_pelita`, `2d_senyap`, `2d_merinding`, `2d_lawas`, `2d_lilin`, `2d_jelaga`, `2d_teduh`, `2d_pendar`, `2d_lidi`, `2d_piksel`, `2d_anime_lofi`, `2d_code_komik`) agar seluruh kanvas 2D lapang tanpa tertutup! **DILARANG KERAS** membuat `#hud` judul ganda!\n"
                    . "  6. **7 PRINSIP UNIVERSAL ANTI-REVISI RONDE 1 (`STYLES_2D.md` Bab `A2` & `OBJECT_REALISM_GUIDE.md` Hukum #7–#11):** (a) Kunci timing kamera, fase aksi & SFX persis ke `localT = word.start - sceneStart` dari `docs/.audio-cache/boundaries-*.json` — **WAJIB bagi setiap adegan `>= 8 detik` menjadi 2–3 micro-beat aksi & perpindahan kamera berurutan** (anti pose foto KTP monoton / anti 1 loop statis!); (b) pastikan fisika & titik kontak nyata (air jatuh/mengalir sesuai gravitasi, alat/palu tepat mengenai target, cipratan ke arah tepat, & pakai **`transformOrigin` lokal** — DILARANG `svgOrigin: '0 0'` pada `<g>` yang di-`translate`); (c) jangkar pengukur ruang di `#world` & jaga teks label/skala `0%` tabrakan/terpotong; (d) bentuk organik meruncing menyatu pangkal + zero clipping; (e) framing 100% utuh + reaksi karakter ekspresif/interaktif; (f) partikel atmosfer halus & bersihkan adegan lama dengan `opacity: 0`; serta (g) isi `\"bgm_track\"` + `\"bgm_volume\": 0.12`!\n"
                    . "  7. **ZERO `image-generator`:** Isi `scenes[i].image_path: \"\"` di `docs/UGC_VIDEO_PLAN.json` — JANGAN memanggil `image-generator` sama sekali.\n"
                    . "- Tulis `docs/UGC_VIDEO_PLAN.json` dengan `\"content_type\": \"animation_2d_code\"`, `\"style_key\": \"{$style}\"`, `\"subtitle_style\": \"{$resolvedSubtitleStyle}\"`, `\"tts_provider\": \"{$ttsProvider}\"`, `\"voice_character\": \"{$voiceCharacter}\"`, `\"watermark_text\": \"{$watermarkText}\"`, `\"voice\": \"{$resolvedVoice}\"`, `\"duration\": {$duration}`, `\"show_header\": false`, `\"show_scene_label\": false`, `\"show_cta\": false`, `\"voiceover_text\"`, dan array `scenes` (`{$sceneBudget}`–10 adegan lengkap dengan `title`, `kicker`, `facts`, `voiceover_segment`, & `image_path: \"\"`).\n"
                    . "- **URUTAN EKSEKUSI CEPAT & ANTI-MACET BUFFER:** Tulis `docs/UGC_VIDEO_PLAN.json` terlebih dahulu (boleh preflight `--audio-only` agar `scene_timings` & cache suara `docs/.audio-cache/` terkunci), bangun `docs/Scene2D.html` secara **modular bertahap** (`write_file` kerangka + Adegan 1–4 `<= 280` baris, lalu `edit_file` untuk Adegan lanjutan), buat `docs/UGC_STORYBOARD.html` & `docs/UGC_PRODUCTION_PACK.md`, lalu render penuh `node {$toolsDir}/remotion-studio/render_remotion.mjs --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4` dan verifikasi `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4` (**SAAT REVISI AUDIT / REVISI KLIEN / PERBAIKAN QC, WAJIB RENDER ULANG MP4!**)!";
            } elseif (in_array($contentType, ['animation_2d', 'animation_3d'], true) && $engine === 'ai_motion_studio') {
                $isProceduralStyle = !in_array($style, ['2d_anime_lofi'], true);
                $is3dTarget = $contentType === 'animation_3d' || str_starts_with($style, '3d_');
                $threeDRules = $is3dTarget
                    ? "- **STANDAR WAJIB MOTION 3D BERSIH FULL-BLEED (`1080×1920` GLSL DEPTH-PARALLAX CINEMA & 100% SINKRON NASKAH!):**\n  - **PRIORITAS UTAMA (VISUAL STUDIO SUPER CANTIK, ANCHOR-THEN-PARALLEL & SINKRON KATA-PER-KATA):** Generate `docs/scenes/scene-1.png` terlebih dahulu sebagai jangkar karakter/gaya sesuai resep style **`{$style}` (`{$styleLabel}`)** di `references/STYLES_3D.md`, lalu generate `docs/scenes/scene-2.png`..`scene-N.png` **secara PARALEL dalam 1 giliran** via `image-generator` dengan menjadikan `scene-1.png` referensi ketat (total **6–10 ilustrasi 3D vertikal `9:16` super-detail**), kemudian **GUNAKAN ENGINE BAWAAN `ThreeScene3D.jsx` + `MotionComposition.jsx`**!\n  - **SINKRONISASI OBJEK `100%` DENGAN NASKAH & ATURAN MANUSIA HARIAN VS ORGAN:** Setiap `scene-i.png` WAJIB menggambarkan secara jelas seluruh objek, ekspresi, gejala, properti, atau aksi di `scenes[i].voiceover_segment`! Pada **Adegan 1 (Hook Keluhan Harian)** tampilkan karakter manusia 3D utuh berambut & berpakaian di latar keseharian (mis. mata ngantuk + perut kekenyangan di meja makan, **TANPA** manekin gundul bedah organ!); barulah Adegan 2+ fokus makro ke organ dalam/pembuluh/mekanisme! **WAJIB panggil `read_file` pada seluruh `docs/scenes/scene-1..N.png`** setelah dibuat dan ulangi gambar yang masih cacat jari/teks/objek sebelum render MP4!\n  - **⛔ DILARANG KERAS:** JANGAN mengganti ilustrasi 3D sinematik dengan karakter kapsul/bola primitif Three.js kasar, JANGAN mengecilkan gambar ke bingkai kotak kecil, dan JANGAN menaruh podium hitam/cincin orbital melintang menutupi adegan utama!"
                    : "- **STANDAR WAJIB MOTION 2D INTERAKTIF NYATA — 100% SINKRON NASKAH & SESUAI STYLE `{$style}` (BUKAN SLIDESHOW `<Img>` STATIS!):**\n  - **PRIORITAS UTAMA — Tulis `docs/CustomMotionScene.jsx` berisi animasi vektor SVG/React interaktif penuh** digerakkan deterministik oleh `useCurrentFrame()`, `spring()`, & `interpolate()`, memanfaatkan komponen dari **`./StudioKit.jsx`** dan mengikuti **palet warna, atmosfer, & koreografi spesifik style `{$style}` (`{$styleLabel}`)** di `references/STYLES_2D.md`!\n  - **SINKRONISASI OBJEK `100%` DENGAN NASKAH & ATURAN MANUSIA HARIAN VS ORGAN:** Setiap bab/adegan di `CustomMotionScene.jsx` WAJIB menampilkan secara fisik seluruh objek, ekspresi, gejala, lapangan/bola/grafik, atau aksi yang disebut di `scenes[i].voiceover_segment`! Pada adegan situasi/keluhan harian (Adegan 1) gambar karakter manusia 2D utuh berambut & berpakaian di latar nyata (**tanpa** bedah organ dalam); barulah Adegan 2+ fokus ke diagram organ dalam/pembuluh/sel!\n  - **⛔ ANTI-TEKS-MELUBER & ANTI-DIAGRAM-AMBIGU (AGAR LOLOS AUDIT TARI DI RONDE 1!):**\n    1. Setiap label/pil/judul di atas kotak SVG **WAJIB** menggunakan lebar kotak minimal `(jumlah_karakter × fontSize × 0.72) + 44px` atau komponen HTML/pil dari `./StudioKit.jsx` (`display: inline-flex; padding: 6px 16px`) — **DILARANG** teks meluber atau mepet keluar tepi pil/kotak!\n    2. Setiap subjek & diagram cutaway **WAJIB** digambar memakai **`6–14` `<path>` Bezier organik SVG realistis, penampang berlapis, pembuluh/komponen detail, lensa pembesar, dan konteks lingkungan jelas** sesuai `references/OBJECT_REALISM_GUIDE.md` (**DILARANG KERAS** menggambar organ/benda hanya pakai tumpukan `<rect>`/`<circle>` polos!). Pastikan kontras teks tinggi (`>= 4.5:1`) di tema terang maupun gelap.\n    3. **JANGAN** menggambar watermark tambahan di dalam `CustomMotionScene.jsx` karena engine `BrandLockupOverlay` otomatis menampilkannya dengan kontras tinggi di pojok kanan atas untuk semua style terang maupun gelap.\n  - HANYA panggil `image-generator` bila ada foto produk asli klien atau benar-benar butuh ilustrasi latar spesifik — **JANGAN** malas membuat 4–6 gambar PNG lalu cuma men-zoom gambar itu sepanjang {$duration} detik!";
                $extraRoleContext = "## MODE ANIMASI {$contentTypeLabel} VIA REMOTION + THREE.JS 3D\n" . ($isProductCampaign ? "### Foto Produk Asli Terdeteksi:\n{$authenticListText}\n" : "{$nonProductGuard}\n") . '- BACA skill `.gemini/skills/remotion-motion-studio/SKILL.md`, `references/OBJECT_REALISM_GUIDE.md`, dan `references/' . ($is3dTarget ? 'STYLES_3D.md' : 'STYLES_2D.md') . "` terlebih dahulu.\n{$threeDRules}\n- **ATURAN KETAT ANTI-KEDIP, SAFE-ZONE TENGAH & OVERLAY RESMI (ZERO TOP-PILL CONTRADICTION!):**\n  - **JANGAN menggambar pill nomor scene (`01 • ...`, `ADEGAN 1/4`) di atas**; seluruh diagram/judul konten berada di **safe-zone tengah (`y: 160px..1400px`)** dan serahkan progress bar, watermark, serta subtitle ke overlay resmi! (Kecuali {$ownerName} secara eksplisit meminta label scene di catatan revisi/brief).\n  - Untuk merender subtitle sesuai preset (`{$resolvedSubtitleStyle}`), import & pakai `<EditorialSubtitle chunk={active_chunk} timeSec={time_sec} subtitleStyle={subtitle_style} />` dari `./MotionComposition.jsx` serta komponen bantu dari `./StudioKit.jsx` (**DILARANG** membuang token membaca source code internal di `{$toolsDir}`).\n  - **DILARANG** memakai `backdropFilter` atau `opacity` berdenyut (`Math.sin`) pada teks/kartu HUD maupun subtitle agar teks **100% bebas kedap-kedip**!\n  - Pecah durasi {$duration}s menjadi **6–10 momen/chapter visual dinamis** yang terus berevolusi mengikuti narasi.\n- " . ($isProductCampaign ? '⛔ **DILARANG MENEMPEL FOTO PRODUK MENTAH LANGSUNG KE `scenes[].image_path`!** Foto produk asli di `docs/client-attachments/` / `docs/product-assets/` **HANYA untuk referensi input `image-generator`** (atau aset komponen animasi) agar produk/kemasannya **100% identik** tampil DI DALAM adegan `docs/scenes/scene-1..N.png` berlatar 3D/2D nyata & bergaya hidup!' : ($is3dTarget ? 'Gunakan aset `docs/scenes/scene-*.png` resolusi vertikal `9:16` full-screen super-detail yang dihidupkan lewat `ThreeScene3D.jsx` GLSL Depth-Parallax Full HD `1080×1920`.' : ($isProceduralStyle ? 'Utamakan adegan prosedural Remotion SVG (`image_path: ""` diperbolehkan bila seluruh adegan digambar prosedural di `CustomMotionScene.jsx`).' : 'Siapkan 5–8 momen visual tematik hidup dalam `CustomMotionScene.jsx` (vektor SVG animasi + ilustrasi pendukung bila relevan) agar alur cerita terasa dinamis.'))) . "\n- Tulis `docs/UGC_VIDEO_PLAN.json` dengan `\"content_type\": \"{$contentType}\"`, `\"style_key\": \"{$style}\"`, `\"subtitle_style\": \"{$resolvedSubtitleStyle}\"`, `\"tts_provider\": \"{$ttsProvider}\"`, `\"voice_character\": \"{$voiceCharacter}\"`, `\"watermark_text\": \"{$watermarkText}\"`, `\"voice\": \"{$resolvedVoice}\"`, `\"duration\": {$duration}`, `\"show_header\": false`, `\"show_scene_label\": false`, `\"show_cta\": false`, `\"hook_badge\": \"\"`, `\"product_title\": \"\"`, `\"cta_text\": \"\"`, `\"authentic_product_images\"`, `\"show_product_thumb\": " . ($isProductCampaign && $authenticAssets !== [] ? 'true' : 'false') . ", `\"voiceover_text\"`, dan `scenes`.\n- **URUTAN EKSEKUSI CEPAT & ATURAN REVISI MP4:** Bila perlu cek durasi suara lebih dulu gunakan `--audio-only` (otomatis tersimpan di `docs/.audio-cache/` tanpa boros kuota TTS), tulis `docs/UGC_STORYBOARD.html` & `docs/UGC_PRODUCTION_PACK.md`, lalu render `node {$toolsDir}/remotion-studio/render_remotion.mjs --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4` dan verifikasi lewat `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4` (**setiap kali ada Revisi Audit Tari/Nadia, Revisi Manual Klien, atau perbaikan QC, WAJIB render ulang MP4 agar hasil terbaru masuk ke video!**)!";
            } elseif ($engine === 'ai_motion_studio') {
                $sceneBudget = $duration >= 90 ? 8 : ($duration >= 45 ? 6 : 4);
                $ugcAssetBlock = $isProductCampaign
                    ? "### Foto Produk Asli Terdeteksi:\n{$authenticListText}\n- **⛔ ATURAN ANTI-FOTO-MENTAH:** **DILARANG KERAS** mengisi `scenes[].image_path` langsung dengan `docs/product-assets/*` atau `docs/client-attachments/*` atau banner teks marketplace! Foto asli HANYA dipakai sebagai **gambar referensi (`reference_images`)** agar produk/botol/kemasan/warna/merek/label **100% SAMA PERSIS dengan foto aslinya** di dalam adegan UGC nyata bervariasi!"
                    : "{$nonProductGuard}\n- Hasilkan adegan visual sinematik realistis sesuai topik **{$topicLabel} — {$subtopicLabel}** dan style **{$styleLabel}** (`references/STYLES_UGC_AND_IMAGE.md`) yang **100% sinkron kata-per-kata dengan setiap `scenes[i].voiceover_segment`** (untuk adegan keluhan harian tampilkan manusia normal berambut & berpakaian di situasi nyata; untuk adegan penjelasan ilmiah/solusi tampilkan close-up visual yang sesuai VO)!";
                $ugcTitleTag = $isProductCampaign ? ' — WAJIB PRODUK ASLI 100% IDENTIK' : '';
                $extraRoleContext = "## MODE VIDEO KONTEN KREATOR / UGC SINEMATIK (`{$styleLabel}` — `9:16` FULL-BLEED{$ugcTitleTag})\n{$ugcAssetBlock}\n- BACA skill `.gemini/skills/ugc-video-studio/SKILL.md`, `.gemini/skills/remotion-motion-studio/references/OBJECT_REALISM_GUIDE.md`, dan `.gemini/skills/remotion-motion-studio/references/STYLES_UGC_AND_IMAGE.md` terlebih dahulu.\n- Panggil subagent **`image-generator`** (pola Anchor-then-Parallel: `scene-1.png` dulu lalu `scene-2..{$sceneBudget}.png` paralel) untuk **SEMUA adegan** `docs/scenes/scene-1.png` s.d. `scene-{$sceneBudget}.png` (`9:16` full-bleed) yang **100% menampilkan secara fisik objek, ekspresi, gejala, atau aksi pada `scenes[i].voiceover_segment`**, lalu **WAJIB panggil `read_file` pada seluruh `docs/scenes/scene-1..{$sceneBudget}.png`** untuk memastikan anatomi 5 jari mulus, objek sesuai naskah, & kemasan 100% identik (bila produk). **⛔ DILARANG mendaur ulang `scene-1/2/6` bila adegan lain kena `429 RESOURCE_EXHAUSTED` — bila 1 adegan saja terblokir kuota gambar, HENTIKAN & laporkan `RESOURCE_EXHAUSTED` agar sistem langsung rotasi ke Akun Pro lain!**\n- Tulis `docs/UGC_VIDEO_PLAN.json` berisi `\"product_title\": \"\"`, `\"hook_badge\": \"\"`, `\"price_tag\": \"\"`, `\"cta_text\": \"\"`, `\"show_scene_label\": false`, `\"show_cta\": false`, `\"content_type\": \"video_ugc\"`, `\"style_key\": \"{$style}\"`, `\"subtitle_style\": \"{$resolvedSubtitleStyle}\"`, `\"tts_provider\": \"{$ttsProvider}\"`, `\"voice_character\": \"{$voiceCharacter}\"`, `\"watermark_text\": \"{$watermarkText}\"`, `\"voice\": \"{$resolvedVoice}\"` ({$voiceRule}), `\"duration\": {$duration}`, `authentic_product_images`, `\"show_product_thumb\": false`, `voiceover_text` (Bahasa Indonesia ekspresif — **DILARANG menyebut nominal harga seperti 'Rp...', '350 ribuan', 'ratusan ribu',** julukan warna seperti 'jar ungu'/'botol biru', atau spam 'STOP SKIP!'), dan `scenes` di mana SETIAP `scenes[i].image_path` menunjuk ke file UNIK berbeda (`docs/scenes/scene-1.png`..`scene-N.png`).\n- **URUTAN EKSEKUSI CEPAT (ANTI-NYANGKUT LOG):** Tulis `docs/UGC_STORYBOARD.html` & `docs/UGC_PRODUCTION_PACK.md` **SEBELUM** menjalankan `{$venvPy} {$toolsDir}/render_ugc_video.py --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4` dan `verify_video_qc.py` — begitu QC `auto_issues: []` lolos, langsung selesaikan tugas!";
            }
            if ($extraRoleContext !== null && $ditoInlineBlock !== '') {
                $extraRoleContext .= $ditoInlineBlock;
            }
        } elseif ($slug === 'ugc_reviewer') {
            if ($contentType === 'animation_kit') {
                $akInlineParts = [];
                foreach (['docs/UGC_SCRIPT.md', 'docs/UGC_VIDEO_PLAN.json', 'docs/CAPTION_PACK.md'] as $relDoc) {
                    $absDoc = "{$workspacePath}/{$relDoc}";
                    if (File::isFile($absDoc)) {
                        $akInlineParts[] = "### Isi `{$relDoc}`:\n" . mb_substr(trim((string) File::get($absDoc)), 0, 4500);
                    }
                }
                $akInlineText = $akInlineParts !== [] ? "\n\n" . implode("\n\n", $akInlineParts) : '';
                $extraRoleContext = "## ⚡ CEK CEPAT NASKAH ANIMATION KIT (1× • <= 25 DETIK • TANPA REVISI VISUAL!)\n"
                    . "- **KHUSUS 22 STYLE ANIMATION KIT STUDIO:** Visual 100% mengikuti `SKILL.md` asli oleh Dito — **DILARANG mengaudit/merevisi visual, kamera, frame, atau audio MP4!** Jangan jalankan `ls`, `ffmpeg`, atau membaca gambar.\n"
                    . "- **FOKUS CEK NASKAH SAJA (`docs/UGC_SCRIPT.md`, `docs/UGC_VIDEO_PLAN.json`, `docs/CAPTION_PACK.md` sudah disematkan di bawah):**\n"
                    . "  1. **Judul (`content_title`)**: 1 kalimat natural gaya ngobrol warkop/sosmed (`<= 58` karakter, tanpa titik dua `:` kaku, bukan gaya berita/terpotong seperti *\"Keluar Pagarnya Malah...\"* — wajib enak dibaca & nyambung, mis. *\"Udah Pamit Jam 8, Kok Jam 9 Masih di Pagar?\"*).\n"
                    . "  2. **Keluwesan Naskah & Dialog (TES NGOBROL WARKOP)**: tolak frasa kaku, terjemahan harfiah Inggris (*\"nepok lutut\"*, *\"nahan kuap\"*, *\"terbaca kayak lampu hijau\"*, *\"macet kardus\"*, *\"nambah hujan stempel\"*), kalimat buntung, atau **sitasi jurnal kaku di genre komedi/tongkrongan**!\n"
                    . "  3. **Fakta, Karakter & Alur**: pastikan hitungan/fakta logis, karakter opsional Bos (jika ada) terpakai alami, & hook/punchline pas.\n"
                    . "- Langsung tulis **`docs/VIDEO_REVIEW.md`** super ringkas (<= 20 baris) dalam **1 giliran**:\n"
                    . "  - Bila ada frasa kaku / judul > 60 kar → tulis daftar eksak perbaikannya + tag `[REVISI_NASKAH]`, tutup **`VERDICT: FAIL`** (sistem otomatis kirim **1× ke Sinta saja** sebelum Dito render!).\n"
                    . "  - Bila naskah sudah natural & pas → tutup **`VERDICT: PASS`** agar Dito langsung render 1× jadi!{$akInlineText}";
            } elseif ($contentType === 'image_design') {
                $designFiles = File::isDirectory("{$workspacePath}/public/designs")
                    ? array_map(fn($f): string => 'public/designs/' . $f->getFilename(), File::files("{$workspacePath}/public/designs"))
                    : [];
                $designList = $designFiles !== [] ? implode(', ', $designFiles) : '(Belum ada file gambar di public/designs/)';
                $productAuditNote = $isProductCampaign
                    ? 'dan jika mempromosikan produk, kemasannya 100% identik dengan aslinya.'
                    : "dan pastikan slide 100% membahas topik/genre **{$topicLabel}** (**TOLAK `VERDICT: FAIL` jika malah berisi iklan skincare/sunscreen/produk yang tidak diminta Bos Alwi!**).";
                $extraRoleContext = "## AUDIT DESAIN GAMBAR & CAROUSEL (`{$imageRatio}` — MODE GAMBAR • WAJIB VISUAL & BAHASA INDONESIA `>= 9/10`!)\nDaftar File Desain: {$designList}\n" . ($isProductCampaign ? "### Foto Produk Asli Pembanding:\n{$authenticListText}\n" : '') . "Instruksi Audit Khusus Tari:\n- WAJIB panggil `read_file` secara paralel pada seluruh gambar di `public/designs/`" . ($isProductCampaign ? ' (serta foto produk asli bila ada)' : '') . ".\n- Pastikan teks Bahasa Indonesia terbaca tajam, layout bersih estetik sesuai gaya **{$styleLabel}**, tidak terpotong tepi, {$productAuditNote}\n- **🇮🇩 AUDIT WAJIB KELUWEZAN & TATA BAHASA INDONESIA DI SLIDE & CAPTION (`WAJIB >= 9/10` — JIKA KAKU/SALAH WAJIB `VERDICT: FAIL` + TAG `[REVISI_NASKAH]`!):** Periksa setiap kalimat headline, poin isi slide, & `docs/CAPTION_PACK.md` sesuai tema **{$topicLabel}** — tolak dengan `VERDICT: FAIL` + `[REVISI_NASKAH]` bila ada kalimat terjemahan kaku (*\"ini adalah alasan mengapa\"*, *\"ruang paruh\"*, *\"perangkap air U\"*, *\"diformulasikan secara khusus untuk wajah Anda\"*) atau judul buntung tanpa objek (*\"Buang Pelan\"*, *\"Ganti Air Putih\"*)!\n- Jika desain kosong, buram, tipografi bertumpuk, melenceng dari topik, atau bahasa masih kaku `< 9/10` -> tulis seluruh temuan sekaligus ke `docs/VIDEO_REVIEW.md` dan beri `VERDICT: FAIL`. Jika visual & bahasa sudah `>= 9/10` -> beri `VERDICT: PASS`.";
            } else {
                $mp4Path = "{$workspacePath}/public/videos/ugc-final.mp4";
                $inspection = app(MuseVideoService::class)->inspectVideoFile($mp4Path, $duration);
                $inspectionJson = json_encode($inspection, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $petaAuditGuard = $style === '2d_peta'
                    ? "\n- **🗺️ AUDIT WAJIB KHUSUS `2d_peta` (GARIS PETA — SATU KANVAS TERBANG, NATURAL EARTH, DETAIL, THUMBNAIL & ANTI-LEBAY SFX!):** WAJIB panggil `read_file` pada **`public/videos/thumbnail.jpg`** bersama `docs/qc-frames/frame-*.jpg`, dan WAJIB **`VERDICT: FAIL`** bila: (1) latar laut gelap (`#0B1D2D`/`#081521`) atau kompas/scale bar terpotong tepi layar; (2) video masih ganti-ganti gambar/slide terpisah (`opacity: 0->1` antar scene berlainan) alih-alih **SATU kanvas `<g id=\"world\">` kontinu dengan kamera GSAP terbang mulus dari atas (geser + zoom in/out via `cam.panTo` / `cam.dollyZoom`)**; (3) pulau tampak oval/lonjong/kotak bukan Natural Earth (`Kantor2D.createGeoIsland` incl. `'sebatik'`/`'sunda_strait'`), tampak dibelah retak fisik beneran, atau rumah/pohon masih berupa `<rect>`/`<circle>` polos tanpa `createDetailedHouse25D`/`createFoliageCluster`/`createBorderPillar`/`createVolcanoIcon`; (4) SFX bising/lebay/tidak cocok naskah (mis. `deep_impact`/`heavy_thud`/`creak_knock`/`chime_sparkle` di adegan peta/arsip tenang) atau masih memakai Edge TTS (`Neural`) padahal kuota ElevenLabs tersedia; (5) **`thumbnail.jpg` menumpuk/bertabrakan dengan kartu info/kompas ATAU teks `thumbnail_title`/`content_title` terdengar kaku/buntung/menyesatkan** (mis. ❌ *\"Pulau Sebatik Terbelah Sampai Dapur\"* — wajib `[REVISI_NASKAH]` menjadi hook kontras yang natural & menarik klik, mis. *\"Ruang Tamunya di Indonesia, Dapurnya di Malaysia!\"*); **ATAU (6) kalimat pertama `voiceover_text` & `scenes[0].voiceover_segment` tidak dibuka dengan hook `\"Tahukah kamu...\"` / `\"Kamu tahu nggak...\"` / `\"Kenapa...\"` (wajib `[REVISI_NASKAH]`)!**"
                    : '';
                $duelAuditGuard = $style === '2d_duel_diorama'
                    ? "\n- **⚡ AUDIT WAJIB STYLE `2d_duel_diorama` (TEATER DIORAMA 2.5D SINEMATIK):** WAJIB `VERDICT: FAIL` bila karakter tampak seperti **stiker copy-paste berbaris kaku**, bila memakai **lantai papan catur datar**, bila menempel **kotak scoreboard raksasa** menutupi atas layar (wajib *diegetic signpost* simetris `TOKO A` vs `TOKO B` / `TIM A` vs `TIM B`!), bila terjebak split-screen sempit tanpa variasi 4 tipe shot film 2.5D (`~85%` full-screen + *foreground prop* + *Hero Close-Up* `35–55%` + perubahan cahaya siang-malam), bila menjiplak stickman/Minecraft, **bila logika sebab-akibat naskah loncat/tidak sinkron dengan hasil akhirnya atau memakai bahasa kaku/cringe (*\"yang paling selamat\"*, *\"mukbang\"*) (wajib `[REVISI_NASKAH]`)**, atau bila ada *engagement-bait* spam (*\"komen 1 / komen 2\"*)!"
                    : ($contentType === 'youtube_long_doc'
                        ? (function () use ($duration, $isKingdomHistory): string{
                            $ytMinSecRev = max(480, $duration);
                            $ytMinMinRev = (int) round($ytMinSecRev / 60);
                            $bgmHint = $isKingdomHistory ? '`bgm_nusantara_epic.wav`/`bgm_cinematic.wav`' : '`bgm_kasus_misteri.wav`';
                            $kingdomTitleAudit = $isKingdomHistory
                                ? ' dan khusus sejarah kerajaan WAJIB ada angka menit aktual pada judul (`dalam <X> Menit`, selisih `<= 1` menit dengan durasi video `ugc-final.mp4`!)'
                                : '';
                            $badgeRuleAudit = $isKingdomHistory
                                ? 'label `ANIMASI ILUSTRASI` **berubah-ubah ON/OFF antar beat (`badge: \"\"` <-> `\"ANIMASI ILUSTRASI\"`) sehingga pojok kiri bawah kedap-kedip tiap 10 detik**'
                                : 'label `ANIMASI ILUSTRASI` dipasang pada animasi data/infografis panjang atau melompat kedap-kedip tiap beat';
                            $kotakSceneAudit = 'adegan dokumen/penelitian/beasiswa tampak sepi seperti **2 kotak teks rata melayang di atas lantai datar & langit berawan** (tanpa rak buku/interior arsip/gulungan perkamen detail), peta dinding ruangan tampak **oval/elips polos lonjong bukan kontur pulau nyata (`KantorGeoAtlas.drawRegions`)**, kartu fakta (`drawFactChip`) / bar linimasa bawah menabrak gulungan naskah, pulau Jawa/Sumatra, atau label lintang kiri, peta punya **2 kompas dobel / label kota bertabrakan atau teks label keluar meluber di bawah kotak pill**, **> 28% video didominasi peta/laut padahal naskah membahas adegan darat/istana/wihara**, ATAU artefak/prasasti/candi nyata (`Prasasti Kedukan Bukit`, `Talang Tuo`, `Kota Kapur`, `Muaro Jambi`, `Nalanda`, dll.) hanya digambar vektor batu kartun tanpa mengunduh/menampilkan foto asli (`FOTO ASLI`/`FOTO LOKASI`) sama sekali';
                            return "\n- **🎬 AUDIT WAJIB DOKUMENTER PANJANG YOUTUBE 16:9 (`youtube_long_doc` — WAJIB BACA `.gemini/skills/youtube-long-doc-studio/SKILL.md` & AUDIT SUPER TELITI `>= 9/10`!):** WAJIB `VERDICT: FAIL` bila: (1) durasi video **di bawah {$ytMinMinRev} menit (`< {$ytMinSecRev} detik`)**, resolusi bukan `1920×1080` (`16:9`), atau ada sisipan cover `9:16` di detik `00:00` (*catatan: durasi lebih panjang `15–25+ menit` agar kisah utuh lengkap sangat diperbolehkan dan BAGUS!{$kingdomTitleAudit}*); (2) masih ada subtitle layar, label teknis terlarang (`2.5D Studio`/`REKONSTRUKSI NON-GRAFIS`/`AUTO-FALLBACK`/`HD RESTORED`/`YT SAFE`), label `ANIMASI ILUSTRASI` yang **kedap-kedip** (termasuk akibat `backdrop-filter` atau selang-seling `\"\"` vs `ANIMASI ILUSTRASI`), **terlalu besar/tebal/kasar (`> 14px` / border putih tebal)**, ada **kartu fakta gelap samar membayang di atasnya (`y > 780`)**, masih menampilkan `Sumber: Rekonstruksi...`, **ATAU header bab kiri atas (`#chapterWrap`) tampak kurang rapi (2 pill bertumpuk tidak sejajar, artefak garis lengkung `(` dari `border-left` pada sudut `border-radius`, atau mengulang angka tahun ganda mis. `671 MASEHI • ... 671 M` — wajib 1 kartu terpadu berbatang emas vertikal dalam!)**; (2b) **desain animasi terlihat seperti MALAM TERUS (latar hitam/biru-malam `#050a14`/`#0c2240`/`#1b2e26` pada adegan yang naskahnya suasana siang hari, belajar di candi, kejayaan dagang, atau diplomasi — suasana/cahaya video WAJIB mengikuti naskah!)**; (3) **Host `ALWI` terbungkus kotak/bingkai/border persegi, tertutup/tertabrak elemen scene (`x >= 1610, y >= 760`), kapsul `HOST` menutupi dada avatar, ATAU ada DOBEL KETERANGAN di kanan atas (`1292 M` / banner tahun di kanan atas selain watermark polos `Muh Alwi Syahrir`)**; (4) **label `VIDEO ASLI`/`FOTO ASLI` bohong/salah konteks** (mis. foto diam dilabeli `VIDEO ASLI`, foto situs hari ini dilabeli foto kejadian/artefak, atau foto tidak nyambung narasi!), atau **{$badgeRuleAudit}**; (5) **objek/karakter tampak polos/kurang detail (`< 8` layer), {$kotakSceneAudit}, peta tampak kotak-kotak hand-coded bukan garis pantai akurat (`window.KantorGeoAtlas` / Natural Earth 50m), nama kota di peta saling bertabrakan**, ada visual titik merah/biru untuk manusia, lingkaran konsentris kosong, karakter chibi tersenyum, kotak paragraf PowerPoint, atau jumlah beat audio `< 35` untuk video `>= 8 menit`; (6) tempo VO terlalu cepat (`> 1.05x`) atau lambat/terputus jeda mati, BGM bukan track resmi yang sesuai ({$bgmHint}) / terlalu pelan (`< 0.28`), tidak ada lead-in `0.5s` / outro tail `1.5s`, atau kata kasar/sensitif belum disensor beep `1000 Hz`/blur; (7) ada watermark agensi berbayar (`Getty`/`AP`/`Reuters`/`FNTV`/`Shutterstock`) di video/thumbnail, atau **ada teks di dalam kotak/kartu yang meluber keluar/menabrak garis border**; (8) **naskah terasa dipotong-potong/dipadatkan terburu-buru menghilangkan bagian penting sejarah**, atau masih ada kata kaku/puitis/gaya buku paket LKS/salah konteks — wajib `[REVISI_NASKAH]` (dan Dito wajib **delta-cache per-beat** agar hemat kredit ElevenLabs!); atau (9) `public/videos/thumbnail.jpg` (`16:9`) belum ada/kurang tajam/teks badge tidak center!";
                        })()
                        : '');
                $silentMetaphorAuditGuard = (in_array($style, ['3d_metafora_bisu', '2d_metafora_bisu'], true) || $niche === 'cerita_bisu_metafora')
                    ? "\n- **🎬 AUDIT WAJIB CERITA BISU 3D/2D (`{$style}` — PAHAM TANPA SUARA, 100% SINKRON NASKAH & VARIASI SET!):** Baca `docs/UGC_VIDEO_PLAN.json` + `docs/UGC_SCRIPT.md` lalu bandingkan langsung dengan seluruh `docs/qc-frames/frame-1..N.jpg`! **WAJIB `VERDICT: FAIL`** apabila: (1) **objek/adegan di layar melenceng atau melewati aksi penting di `scenes[].visual_direction`** (misal naskah membahas kamar/stasiun/bengkel tapi layar malah asal tempel halte/jembatan); (2) **alur sebab-akibat tidak langsung dipahami tanpa suara** (penonton bingung tokoh sedang melakukan apa atau kenapa meter `%` berubah); (3) **`ending_quote` tidak nyambung dengan adegan klimaks & resolusi yang baru tampil** atau kalimatnya kaku/terpotong/kurang kontras; atau (4) partikel bokeh masih berupa titik kotak putih tajam / karakter saling tumpang tindih!"
                    : '';
                $extraRoleContext = "## HASIL INSPEKSI TEKNIS VIDEO & AUDIO (`public/videos/ugc-final.mp4`)\nFormat: `{$contentType}` • Topik/Genre: `{$topicLabel}` • Mode Mesin Video: `{$engine}` • Iterasi Audit: `{$task->iteration}`\n" . ($isProductCampaign ? "### Foto Produk Asli Pembanding:\n{$authenticListText}\n" : '') . "```json\n{$inspectionJson}\n```{$petaAuditGuard}{$duelAuditGuard}{$silentMetaphorAuditGuard}\nInstruksi Audit Ketat & Cepat Tari (TETAP SANGAT TELITI, WAJIB SKOR `>= 9/10` UNTUK `PASS`, & EKSEKUSI PARALEL CEPAT!):\n- **⚡ EKSEKUSI CEPAT TANPA MENGURANGI KETELITIAN (`HEMAT WAKTU GILIRAN`):** Jalankan `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4`, lalu **WAJIB panggil `read_file` ke SELURUH `docs/qc-frames/frame-1.jpg` s.d. `frame-N.jpg` SEKALIGUS SECARA PARALEL DALAM 1 GILIRAN** (jangan satu-satu per giliran!) SEBELUM melihat kode! Audit **SELURUH adegan dari awal sampai akhir sekaligus (anti-eceran)** agar bila ada yang `< 9/10`, Dito bisa menuntaskan 100% perbaikan dalam 1 kali `edit_file`!\n- **STANDAR KUALITAS MUTLAK (`>= 9/10 = VERDICT: PASS`, `< 9/10 = VERDICT: FAIL` — KUALITAS JANGAN TURUN!):** Bandingkan teliti setiap `frame-i.jpg` terhadap `scenes[i].voiceover_segment`, `scenes[i].title`, dan `.gemini/skills/remotion-motion-studio/references/OBJECT_REALISM_GUIDE.md`. " . ($isProductCampaign ? 'Jika ada adegan menempel foto mentah, mendaur ulang `scene-*.png`, jari/wajah kreator cacat, objek tidak sinkron kalimat VO, menyebut harga (`Rp`, `ribuan`) tanpa perintah Bos Alwi, atau kemasan tidak 100% identik foto asli -> beri skor `< 9/10` dan `VERDICT: FAIL`; hanya beri `VERDICT: PASS` jika semua adegan `>= 9/10`.' : "Pada Iterasi `1–3`, **WAJIB TOLAK (`VERDICT: FAIL`)** bila masih ada **1 ADEGAN SAJA dengan skor `< 9/10`**, termasuk bila ditemukan:\n  - **(0) Objek Visual Belum Sinkron Naskah ATAU Manekin Bedah Organ Nyasar di Adegan Situasi Harian:** Objek/gejala yang diucapkan VO tidak ada di `frame-i.jpg`, **ATAU pada adegan situasi/keluhan harian (mis. Adegan 1 habis makan mata ngantuk, perut kekenyangan, tenggorokan haus) malah menampilkan manekin kepala gundul berleher terkelupas / dada kaca berisi organ dalam** alih-alih manusia normal utuh berambut & berpakaian (`Kantor3D.everydayPerson3D`)!\n  - **(1) Bentuk Kaku / Kurang Bagian Pengenal (`< 9/10`, Kecuali Style Stylized Sengaja seperti `voxelverse`/`kotak`/`ketik`/`lidi`/`piksel`/`pikto`):** Objek, organ, alat, perabot, bola/lapangan sport, kemasan produk akhir, atau karakter masih tampak kaku/polos kurang mirip wujud asli, atau rambut/bulu mata/jenggot pada adegan anatomi rambut tampak seperti sosis tegak `90°`.\n  - **(2) Potongan Buntung / Tangan Cakar Melayang / Celah Frankenstein / Objek Kekecilan (`< 9/10`):** Telapak kaki dipotong setengah (*half-foot*), tangan melayang tanpa lengan baju, sendi digambar pipa lurus, tumit mengambang, pembuluh mencuat keluar kulit, dua objek saling menembus (*clipping*), **ATAU kamera terlalu jauh (`camera.z > 8.0`) sehingga objek tampak kecil di bawah dan menyisakan ruang hitam kosong besar di tengah-atas** (wajib Hero Framing + `magnifierCutaway3D` untuk mekanisme mikro)!\n  - **(3) Sudut Tumpul (`0°`/`90°`), Kontras Samar, atau Cacat Teks:** Siluet memanjang menghadap `0°` tumpul, blok cutaway rata `0°` bak tembok 2D, warna bagian bersentuhan menyatu samar, kata subtitle dempet tanpa spasi, atau `auto_issues` belum kosong!") . "\n- Pastikan **naskah `UGC_VIDEO_PLAN.json` menyambung utuh dengan `UGC_SCRIPT.md`**, **subtitle rapi tanpa kedap-kedip**, serta **frame bersih tanpa pill nomor scene (`03 • ...`)**.\n- **🇮🇩 AUDIT WAJIB KELUWEZAN BAHASA INDONESIA, KELENGKAPAN INFORMASI, ANTI-KBBI-KAKU & AKURASI FAKTA/ATURAN DI SEMUA TEMA (`{$topicLabel}` • `WAJIB >= 9/10` — JIKA KAKU/DANGKAL/SALAH WAJIB `VERDICT: FAIL` + TAG `[REVISI_NASKAH]`!):** Tari **WAJIB membaca & mengaudit kata-per-kata** seluruh kalimat di `content_title`, `voiceover_text`, `scenes[i].voiceover_segment`, `scenes[i].title`, `scenes[i].kicker`, `scenes[i].facts`, teks kapsul tengah `frame-i.jpg` (dilarang kapsul kata benda buntung seperti *\"GAWANG SENDIRI\"*!), serta `docs/CAPTION_PACK.md` sesuai gaya bicara asli orang Indonesia & kebenaran aturan di tema **{$topicLabel}**! **WAJIB TOLAK (`VERDICT: FAIL`) dan cantumkan tag eksak `[REVISI_NASKAH]`** di `docs/VIDEO_REVIEW.md` beserta **usulan kalimat pengganti yang akurat, lengkap, & luwes** apabila:
  0. **Judul (`content_title` / Judul Caption) tidak natural, tidak nyambung dengan isi, atau memakai format kaku dua bagian bertitik dua (`:`) ala makalah** (mis. ❌ *\"Kisah Bola di Bawah Air: Kenapa Semakin Dipaksa Lupa...\"* — wajib 1 kalimat tunggal natural yang langsung nyambung dengan isi video!), **ATAU Hook Awal terasa lambat/klise/kaku, Penutup Akhir terasa menggantung/seperti ceramah kaku**, **ATAU naskah terasa dangkal, kurang lengkap informasinya, loncat-loncat, atau terburu-buru seperti ringkasan artikel kaku** (ingat: durasi video sangat boleh mengalir lebih panjang hingga `+50%–65%` dari pilihan minimal agar alur cerita/penjelasan natural, bernapas, & utuh memuaskan penonton!);\n  1. Memakai **kata kamus/KBBI kaku yang tidak lazim diucapkan lisan atau pleonasme** (mis. *\"sepak mula\"* / *\"begitu sepak mula dimulai\"* padahal orang Indonesia bilang *kick-off*; *\"trigol\"*; *\"luar posisi\"*) maupun **istilah karangan / terjemahan harfiah aneh** (Kesehatan/Rumah: *\"bantalan hidung\"*, *\"rambut penyapu\"*, *\"perangkap air U\"*, *\"cukur licin\"*; Bola: *\"ruang paruh\"*, *\"kotak enam yard\"*, *\"penjaga bersih\"*; Sains/Bisnis: *\"awan komputasi\"*, *\"arus kas terbakar\"*; Cerita: *\"membuat hari saya\"*, *\"pada akhir hari\"*);\n  2. **Salah fakta / salah aturan dasar topik / menggabungkan dua fakta hingga melenceng** (mis. menulis *\"sepak mula / kick-off langsung ke gawang sendiri\"* padahal menurut aturan resmi sepak bola FIFA bola *kick-off* wajib dioper ke pemain kedua dulu baru bisa jadi gol bunuh diri; atau menulis *\"Zaka Be diskors 3 tahun bersama 4 pemain\"* padahal skorsing 3 tahun hanya untuk pelatihnya!);\n  3. **Gaya berita koran kaku, kalimat pembuka tanpa subjek, susunan kata rancu, kalimat buntung tanpa objek/kata depan, atau singkatan asing mentah tanpa perkenalan** (mis. *\"Menang 149 kosong pada 31 Oktober 2002...\"* tanpa subjek, *\"Pecahkan Rekor 117 Tahun di Dunia\"* seharusnya *\"Pecahkan Rekor Dunia 117 Tahun\"*, *\"diskors 3 tahun dilarang ke stadion\"*, *\"rebahan di AC kering\"*, *\"buang di wastafel\"*, *\"minum hangat\"*, *\"Atur Bantal dan Buang Pelan\"*, *\"Diformulasikan secara khusus untuk wajah Anda\"*, *\"Contoh X bisa dicek di tautan bawah\"*)." . ($isBuyingIntentEdu ? "\n- **GERBANG SOLUSI PRODUK, ANIMASI PRODUK & TANPA KATA `BPOM`:** Untuk niche `{$niche}`, pastikan adegan akhir menampilkan visual animasi 3D/2D produk solusinya & menutup halus ke tautan bawah, **NAMUN WAJIB TOLAK (`VERDICT: FAIL`)** bila menyebut kata **`BPOM`**!" : '') . "\n- **AUDIT AUDIO MIX, SFX WAJAR & NETRALITAS GENDER UNISEX:** Pastikan `has_audio: true`, `av_sync_diff_sec <= 1.0`, BGM + SFX halus kontekstual sesuai naskah (**TOLAK `VERDICT: FAIL` bila SFX lebay/terlalu sering/tidak cocok dengan konteks kalimat**, misal ledakan/benturan keras saat adegan santai!), dan **TOLAK `VERDICT: FAIL` bila topik penyakit/masalah umum unisex menyebut kata `wanita/perempuan/cewek/berhijab/pria/cowok/laki-laki` (kecuali topik biologis 1 gender seperti haid/kehamilan atau jenggot/prostat!)**.\n- Tutup `docs/VIDEO_REVIEW.md` dengan **`VERDICT: PASS` HANYA JIKA SELURUH ADEGAN VISUAL DAN KELUWEZAN BAHASA INDONESIA NASKAH SUDAH MENCAPAI SKOR `>= 9/10`**; jika masih ada adegan visual `< 9/10` atau kalimat naskah/judul kaku `< 9/10` (pada Iterasi `1–3`), tulis daftar perbaikan lengkap semua adegan & kalimat sekaligus (anti-eceran, sertakan tag `[REVISI_NASKAH]` bila naskah perlu diperbaiki Sinta!) dan tutup **`VERDICT: FAIL`**!";
            }
        } elseif ($slug === 'ugc_qc') {
            $assetCheckLine = $contentType === 'image_design'
                ? 'Pastikan file gambar nyata ada di `public/designs/slide-1.png`..`slide-4.png`.'
                : ($contentType === 'animation_kit'
                    ? 'Khusus **Animation Kit Studio Asli** (tanpa tahap revisi Tari): pastikan video nyata ada di `public/videos/ugc-final.mp4` (`> 200 KB`) & `docs/qc-frames/contact_sheet.png` (hasil self-QC skill asli Dito sudah selesai), lalu langsung finalisasi paket posting dan tutup `docs/QA_REPORT.md` dengan `VERDICT: PASS`!'
                    : 'Pastikan video nyata ada di `public/videos/ugc-final.mp4` (`> 50 KB`) dan `docs/VIDEO_REVIEW.md` berstatus `VERDICT: PASS`.');
            $nadiaInlineParts = [];
            foreach (['docs/CAPTION_PACK.md', 'docs/VIDEO_REVIEW.md', 'docs/UGC_BRIEF.md'] as $relDoc) {
                $absDoc = "{$workspacePath}/{$relDoc}";
                if (File::isFile($absDoc)) {
                    $nadiaInlineParts[] = "### Isi `{$relDoc}`:\n" . mb_substr(trim((string) File::get($absDoc)), -3000);
                }
            }
            $nadiaInlineText = $nadiaInlineParts !== [] ? "\n\n" . implode("\n\n", $nadiaInlineParts) : '';
            $extraRoleContext = $contentType === 'youtube_long_doc'
                ? "## ⚡ PAKET POSTING YOUTUBE PANJANG & AUDIT KEPATUHAN (`docs/POSTING_PACK.md` & `docs/QA_REPORT.md`)\n- **DILARANG** menjalankan `ls` atau membaca `.gemini/skills/*` — dokumen sudah disematkan di bawah! Langsung tulis **`docs/POSTING_PACK.md`** dan **`docs/QA_REPORT.md`** secara paralel dalam **1 giliran**!\n- Platform Target Pilihan Bos Alwi: **{$platformLabel}** (Khusus YouTube Video biasa 16:9, BUKAN Shorts/Facebook/IG/TikTok).\n- {$assetCheckLine} Pastikan juga **`public/videos/thumbnail.jpg`** ada dan siap upload.\n- **WAJIB PERTAHANKAN KREDIT LENGKAP DI `docs/POSTING_PACK.md`:** Salin & rapikan dari `docs/CAPTION_PACK.md` ke bagian `## YouTube` di `docs/POSTING_PACK.md`: (1) **Judul YouTube final** yang natural & CTR tinggi" . ($isKingdomHistory ? " (**WAJIB mencantumkan durasi menit aktual dengan format `dalam <X> Menit`, mis. `dalam 15 Menit`!**)" : '') . ", (2) **Ringkasan deskripsi lengkap** (TIDAK dipotong 30–55 kata!), (3) **Daftar Bab / Timestamp lengkap**, (4) **Daftar seluruh kredit sumber foto artefak/situs/arsip/rekaman asli**, (5) **Kredit Host `ALWI`, Narator ElevenLabs, & BGM Royalty-Free**, serta (6) **Disclaimer Transparansi YouTube** + `5–8 #Hashtag` relevan.\n- Tutup `docs/QA_REPORT.md` secara singkat dengan baris eksak `VERDICT: PASS` (pastikan judul, deskripsi & kredit di `POSTING_PACK.md` lengkap & luwes; bila masih kurang/kaku beri `VERDICT: FAIL`) atau `VERDICT: FAIL`.{$nadiaInlineText}"
                : "## ⚡ PAKET POSTING FINAL & AUDIT KEPATUHAN (FAST-TRACK <= 45 DETIK!)\n- **DILARANG** menjalankan `ls` atau membaca `.gemini/skills/*` — dokumen sudah disematkan di bawah! Langsung tulis **`docs/POSTING_PACK.md`** dan **`docs/QA_REPORT.md`** secara paralel dalam **1 giliran**!\n- Platform Target Pilihan Bos Alwi: **{$platformLabel}**" . ($productUrl !== '' ? "\n- Tautan / Referensi Affiliate: `{$productUrl}`" : '') . "\n- {$assetCheckLine}\n- **⛔ ATURAN CAPTION PAS, MURNI EDUKATIF & RINGKAS (`docs/POSTING_PACK.md` — WAJIB 1 FINAL PER PLATFORM, `30–55 KATA` SAJA!):**\n  - Susun **HANYA 1 paket posting final** untuk masing-masing platform di `{$platformLabel}` (**DILARANG** membuat variasi Opsi A/B/C atau strategi bertele-tele!).\n  - **JANGAN KEPANJANGAN, TANPA KATA `BPOM`, & WAJIB ADA `#HASHTAG` MENYATU:** Pastikan **1 blok `Caption Siap Tempel`** benar-benar pas (`2–3 kalimat singkat` / `30–55 kata` saja, jembatan halus ke tautan bawah diperbolehkan namun **DILARANG menyebut kata `BPOM`**!) **dan WAJIB langsung ditutup `4–5 #Hashtag` relevan menyatu di baris bawah blok caption yang sama**" . ($isBuyingIntentEdu ? ', lalu di baris paling bawah (terpisah di luar blok caption) cantumkan **`Catatan Produk Shopee: <nama alat/produk & kata kunci Shopee>`** berdasarkan `docs/UGC_BRIEF.md`' : '') . ".\n- Tutup `docs/QA_REPORT.md` secara singkat dengan baris eksak `VERDICT: PASS` (pastikan judul & caption di `POSTING_PACK.md` sudah `100%` Bahasa Indonesia luwes sesuai tema **{$topicLabel}** tanpa kalimat terjemahan kaku/buntung; bila naskah utama masih kaku beri `VERDICT: FAIL` + `[REVISI_NASKAH]`) atau `VERDICT: FAIL`.{$nadiaInlineText}";
        }

        $isFloor2RevisionOrReaudit = $task->stage === 'revision'
            || ($task->stage === 'auditing' && ($task->iteration > 1 || str_contains((string) $task->title, 'Ulang') || str_contains((string) $task->title, 'Pasca-Fix') || str_contains((string) $task->title, 'Revisi')));

        $floor2RevisionBlock = null;
        if ($isFloor2RevisionOrReaudit) {
            $renderCmdHint = $contentType === 'image_design'
                ? 'perbarui slide `public/designs/slide-1.png`..`slide-4.png` + `docs/DESIGN_BOARD.html`'
                : (in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'youtube_long_doc'], true)
                    ? "`node {$toolsDir}/remotion-studio/render_remotion.mjs --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4` diikuti `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4`"
                    : "`{$venvPy} {$toolsDir}/render_ugc_video.py --workspace . --plan docs/UGC_VIDEO_PLAN.json --output public/videos/ugc-final.mp4` diikuti `{$venvPy} {$toolsDir}/verify_video_qc.py --workspace . --video public/videos/ugc-final.mp4`");

            $priorReviewExcerpt = '';
            if (File::isFile("{$workspacePath}/docs/VIDEO_REVIEW.md")) {
                $priorReviewExcerpt .= "\n### Temuan Terakhir `docs/VIDEO_REVIEW.md`:\n" . mb_substr(trim((string) File::get("{$workspacePath}/docs/VIDEO_REVIEW.md")), -4500);
            }
            if (File::isFile("{$workspacePath}/docs/QA_REPORT.md")) {
                $priorReviewExcerpt .= "\n### Temuan Terakhir `docs/QA_REPORT.md`:\n" . mb_substr(trim((string) File::get("{$workspacePath}/docs/QA_REPORT.md")), -2500);
            }

            if (in_array($slug, ['ugc_reviewer', 'ugc_qc'], true)) {
                $floor2RevisionBlock = "## ⚡ MODE AUDIT ULANG LANTAI 2 (TETAP TELITI VISUAL & NASKAH INDONESIA `>= 9/10 = PASS`, PARALEL CEPAT & ANTI-ECERAN!)\n"
                    . "- **PRIORITAS #1:** Verifikasi teliti apakah **100% poin Revisi Manual {$ownerName}** (bila ada) + seluruh temuan visual & naskah pada review sebelumnya sudah benar-benar beres di file video/gambar & `docs/UGC_VIDEO_PLAN.json` terbaru!\n"
                    . "- **TELITI VISUAL + KELUWEZAN BAHASA INDONESIA `>= 9/10` & CEPAT PARALEL:** Panggil `read_file` ke seluruh `docs/qc-frames/frame-1.jpg..frame-N.jpg` **SEKALIGUS secara paralel dalam 1 giliran**, dan cek juga keluwezan kalimat Bahasa Indonesia di VO, `title`, `kicker`, kapsul tengah, & caption! Nilai jujur: **wajib `>= 9/10` di semua adegan visual DAN bahasa Indonesia natural `>= 9/10` untuk `VERDICT: PASS`**; bila masih ada visual `< 9/10` atau kalimat kaku/buntung `< 9/10` (pada Iterasi `1–3`), tulis semua sisa temuan sekaligus (anti-eceran, tambahkan `[REVISI_NASKAH]` bila naskah masih kaku!) dan beri `VERDICT: FAIL`!{$priorReviewExcerpt}";
            } elseif ($slug === 'ugc_script') {
                $currentScriptDocs = [];
                foreach (['docs/UGC_SCRIPT.md', 'docs/UGC_VIDEO_PLAN.json', 'docs/CAPTION_PACK.md'] as $relScriptDoc) {
                    $absScriptDoc = "{$workspacePath}/{$relScriptDoc}";
                    if (File::isFile($absScriptDoc)) {
                        $currentScriptDocs[] = "### Isi Saat Ini `{$relScriptDoc}`:\n" . mb_substr(trim((string) File::get($absScriptDoc)), 0, 8500);
                    }
                }
                $embeddedCurrentScripts = $currentScriptDocs !== [] ? "\n\n" . implode("\n\n", $currentScriptDocs) : '';
                $floor2RevisionBlock = "## ⚡ MODE REVISI NASKAH NATURAL INDONESIA (`SINTA` — FAST-TRACK <= 60 DETIK DALAM 1 GILIRAN!)\n"
                    . "- **TUGAS FOKUS SINTA:** Perbaiki tuntas **100% kalimat kaku, istilah terjemahan aneh, kalimat buntung tanpa objek/kata depan, & gaya manual laboratorium** sesuai catatan Tari di `docs/VIDEO_REVIEW.md` / Revisi Manual {$ownerName} hingga seluruh kalimat Bahasa Indonesia terdengar `100%` luwes, hidup, dan natural saat dibaca nyaring (`>= 9.5/10`)!\n"
                    . "- **SINKRON 100% DI 3 FILE SEKALIGUS:** Perbarui `docs/UGC_SCRIPT.md`, `docs/UGC_VIDEO_PLAN.json` (`content_title`, **`thumbnail_title`**, `voiceover_text`, `scenes[].voiceover_segment`, `scenes[].title`, `scenes[].kicker`, `scenes[].facts`), dan `docs/CAPTION_PACK.md` sekaligus secara paralel dalam **1 giliran** (`edit_file` / `write_file`), pertahankan jumlah adegan & struktur JSON agar Dito bisa langsung me-render ulang suara & video tanpa error!{$priorReviewExcerpt}{$embeddedCurrentScripts}";
            } else {
                $isSingleCanvasRebuild = $style === '2d_peta' && (
                    str_contains($priorReviewExcerpt . ' ' . $task->instructions . ' ' . $revisionHistory, 'SATU kanvas')
                    || str_contains($priorReviewExcerpt . ' ' . $task->instructions . ' ' . $revisionHistory, 'SATU KANVAS')
                    || str_contains($priorReviewExcerpt . ' ' . $task->instructions . ' ' . $revisionHistory, 'ganti slide')
                    || str_contains($priorReviewExcerpt . ' ' . $task->instructions . ' ' . $revisionHistory, '1 canvas')
                    || (File::isFile("{$workspacePath}/docs/Scene2D.html") && preg_match('/id=["\'](?:scene|sc|slide)-?\d+["\']/i', (string) File::get("{$workspacePath}/docs/Scene2D.html")))
                );
                $rewriteRuleLine = $isSingleCanvasRebuild
                    ? "- **🔄 REBUILD ARSITEKTUR SATU KANVAS `#world` DI `2d_peta`:** Karena revisi meminta penghapusan slide terpisah menjadi **1 kanvas peta kontinu (`<g id=\"world\">` + kamera GSAP `panTo` geser/zoom in/zoom out)**, kamu BOLEH memakai `write_file` bersih 1x pada `docs/Scene2D.html` untuk menyatukan seluruh peta & diorama ke satu `<g id=\"world\">` (plus `<g id=\"hud\">` kompas & scale bar di luar `#world`)!"
                    : "- **⛔ LARANGAN MUTLAK `write_file` OVERWRITE (`HEMAT 14 MENIT!`):** File `docs/Scene3D.html` / `docs/Scene2D.html` / `docs/CustomMotionScene.jsx` sudah ada! **DILARANG KERAS** menimpa ulang seluruh file ribuan baris memakai `write_file` — **WAJIB 100% gunakan `edit_file` (`Edits: [...]`)** untuk memperbaiki presisi seluruh fungsi adegan yang memiliki temuan di `docs/VIDEO_REVIEW.md` / Revisi Manual {$ownerName} hingga level `>= 9/10`!";
                $floor2RevisionBlock = "## ⚡ MODE REVISI TURBO LANTAI 2 — TUNTASKAN `100%` TEMUAN KE LEVEL `>= 9/10` VIA `edit_file` (`DILARANG write_file OVERWRITE!`)\n"
                    . "{$rewriteRuleLine}\n"
                    . "- **⚡ PREVIEW PARALEL CEPAT → LANGSUNG RENDER MP4:** Tuntaskan 100% semua poin temuan sekaligus via `edit_file` (anti-menyicil!), cek `preview_scene3d_frames.mjs` + baca paralel via `read_file` (maksimal 1 kali cek cepat), lalu langsung jalankan {$renderCmdHint} dan pastikan `auto_issues: []`!\n"
                    . "- Pertahankan opsi produksi Lantai 2 (`content_type`: `{$contentType}`, style: `{$style}`, suara: `{$resolvedVoice}`, TTS: `{$ttsProvider}`, karakter: `{$voiceCharacter}`, subtitle: `{$resolvedSubtitleStyle}`, watermark: `{$watermarkText}`, durasi: `{$duration}s`) kecuali diminta diubah oleh Revisi Manual {$ownerName}.\n"
                    . "- **ATURAN SUARA CERDAS (`HEMAT KREDIT` vs `[REVISI_NASKAH]`):** Jika Sinta baru saja memperbarui naskah (`[REVISI_NASKAH]`), **WAJIB gunakan `docs/UGC_VIDEO_PLAN.json` terbaru hasil perbaikan Sinta (jangan kembalikan teks lama!)** dan sesuaikan teks `makeScaleLabel` di `Scene3D.html` / `Scene2D.html` agar ikut natural (`render_remotion.mjs` otomatis mensintesis suara baru karena hash `voiceover_text` berubah). Namun jika revisi **murni visual** tanpa perubahan naskah, **JANGAN mengubah `voiceover_text` dan JANGAN memakai `--regenerate-voice`** supaya cache suara di `docs/.audio-cache/` dipakai ulang (`0` kredit ElevenLabs!).{$priorReviewExcerpt}";
            }
        }

        $ruleZeroFloor2 = "## ATURAN #0 (PRIORITAS TERTINGGI MUTLAK): CATATAN REVISI MANUAL {$ownerName} & LAMPIRAN REFERENSI DI ATAS SEMUA ATURAN DEFAULT!\n"
            . "- **CATATAN REVISI MANUAL {$ownerName} & LAMPIRAN REFERENSI (`docs/client-attachments/*`) ADALAH PRIORITAS TERTINGGI DI ATAS SEMUA ATURAN DEFAULT!** Jika {$ownerName} meminta perubahan teks, gaya visual, durasi, posisi elemen, penambahan/penghapusan keterangan atau adegan, WAJIB ikuti 100% tanpa ditimpa aturan default!\n"
            . '- **HEMAT TOKEN INTERNAL TOOLING (TANPA MENGURANGI KETELITIAN AUDIT):** **DILARANG** membuang token membaca source code internal di `$KANTOR_TOOLS_DIR` (`render_remotion.mjs`, `render_ugc_video.py`, `verify_video_qc.py`, dll.) — langsung jalankan perintah CLI-nya dan periksa teliti JSON output serta seluruh frame hasilnya!';

        $floor2OutputRule = $isProductCampaign
            ? "## ATURAN OUTPUT LANTAI 2 STUDIO (WAJIB BAHASA INDONESIA)\nKerjakan langsung file markdown/JSON/HTML nyata di dalam workspace saat ini (`docs/` dan `public/`). Seluruh konten (`UGC_BRIEF.md`, `UGC_SCRIPT.md`, **`UGC_VIDEO_PLAN.json`**, `UGC_STORYBOARD.html`, `CAPTION_PACK.md`, dan `POSTING_PACK.md`) **WAJIB ditulis dalam Bahasa Indonesia natural** serta patuhi 100% angka, detail produk, dan instruksi {$ownerName}. **KHUSUS NASKAH (`UGC_SCRIPT.md` dialog & `voiceover_text`):** DILARANG menyebut nominal harga (`Rp...`, `ratusan ribu`, `350 ribuan`) kecuali diminta eksplisit di brief/revisi agar penonton tidak langsung kabur saat mendengar harga. Khusus Reviewer (`Tari`) dan Content QC (`Nadia`) wajib memeriksa tuntas seluruh frame/naskah sekaligus (anti-eceran) dan menutup dengan baris eksak `VERDICT: PASS` atau `VERDICT: FAIL`."
            : "## ATURAN OUTPUT LANTAI 2 STUDIO (WAJIB BAHASA INDONESIA & SESUAI BRIEF)\nKerjakan langsung file markdown/JSON/HTML nyata di dalam workspace saat ini (`docs/` dan `public/`). Seluruh naskah (`TOPIC_RESEARCH.md`, `UGC_BRIEF.md`, `UGC_SCRIPT.md`, **`UGC_VIDEO_PLAN.json`**, `UGC_STORYBOARD.html`, `CAPTION_PACK.md`, dan `POSTING_PACK.md`) **WAJIB mengikuti 100% topik, urutan poin, angka spesifik, dan perintah {$ownerName} dalam Bahasa Indonesia natural** (BUKAN template iklan produk/harga Rupiah!). Khusus Reviewer (`Tari`) dan Content QC (`Nadia`) wajib memeriksa tuntas seluruh frame/naskah sekaligus (anti-eceran) dan menutup dengan baris eksak `VERDICT: PASS` atau `VERDICT: FAIL`.";

        return implode("\n\n", array_filter([
            $employee?->system_prompt ?? '',
            $ruleZeroFloor2,
            $resumeContinuitySection,
            $floor2RevisionBlock,
            "## KONTEKS KAMPANYE LANTAI 2 (STUDIO KONTEN & ANIMASI)\n- Nama Proyek: {$project->name}\n- Format Output: {$contentTypeLabel} (`{$contentType}`)\n- {$topicTitle}: {$topicLabel} (`{$niche}`)\n- Sub-Topik / Fokus Spesifik: {$subtopicLabel} (`{$subtopic}`)\n- Style Visual Pilihan: {$styleLabel} (`{$style}`)\n- Desain Subtitle Pilihan: `{$resolvedSubtitleStyle}`\n- {$voiceRule}" . ($watermarkText !== '' ? "\n- Watermark Akun Wajib: `{$watermarkText}`" : '') . "\n- Platform Target: {$platformLabel}\n- Rasio / Durasi Target: " . ($contentType === 'image_design' ? "Gambar {$imageRatio}" : "Video {$duration} detik (Rasio Vertikal 9:16)") . "\n- Engine Studio: {$engine}\n- Link/Referensi: " . ($productUrl !== '' ? $productUrl : '(Mode Riset Otomatis oleh Raka)') . "\n- Workspace Path: {$workspacePath}\n- Tahap Saat Ini: {$task->stage} ({$task->title})\n- Iterasi Ke: {$task->iteration}",
            "## BRIEF / PERINTAH DARI {$ownerName}\n{$project->brief}",
            "## INSTRUKSI KHUSUS TUGAS INI\n{$task->instructions}",
            $extraRoleContext,
            $attachmentList !== '' ? "## FOTO / VIDEO / LAMPIRAN REFERENSI KLIEN (WAJIB DIPAKAI & DIIKUTI 100%!)\n{$attachmentList}" : null,
            $storyCharactersBlock !== '' ? $storyCharactersBlock : null,
            $revisionHistory !== '' ? "## CATATAN REVISI KLIEN ({$ownerName} — PRIORITAS TERTINGGI DI ATAS ATURAN DEFAULT!)\n{$revisionHistory}" : null,
            $checklist !== '' ? "## CHECKLIST WAJIB SEBELUM SELESAI\n{$checklist}" : null,
            app(\App\Services\AuditLearningService::class)->promptChecklistForProject($project, (string) ($employee?->slug ?? '')),
            app(\App\Services\McpServerService::class)->activePromptHint(),
            app(TeamCollaborationService::class)->buildCollaborationPromptSection($project, $task, $workspacePath),
            $floor2OutputRule,
        ]));
    }

    private function runMuseVideoStep(Project $project, ProjectTask $task, string $workspacePath, int $stageProgress, int $runStartedAt = 0): bool
    {
        if (config('kantor.driver') === 'mock') {
            return true;
        }

        $stackCfg = is_array($project->stack_config_json) ? $project->stack_config_json : [];
        $contentType = (string) ($stackCfg['content_type'] ?? 'video_ugc');

        if ($contentType === 'image_design') {
            $designDir = "{$workspacePath}/public/designs";
            File::ensureDirectoryExists($designDir);
            $hasDesigns = collect(File::files($designDir))
                ->contains(fn($f): bool => in_array(strtolower($f->getExtension()), ['png', 'jpg', 'jpeg', 'webp'], true));

            if (!$hasDesigns && File::isDirectory("{$workspacePath}/docs/scenes")) {
                $idx = 1;
                foreach (File::files("{$workspacePath}/docs/scenes") as $sceneFile) {
                    if (in_array(strtolower($sceneFile->getExtension()), ['png', 'jpg', 'jpeg', 'webp'], true)) {
                        File::copy($sceneFile->getPathname(), "{$designDir}/slide-{$idx}." . $sceneFile->getExtension());
                        $idx++;
                    }
                }
            }

            return true;
        }

        $muse = app(MuseVideoService::class);
        $settings = $muse->getSettings();
        $rawEngine = (string) ($stackCfg['video_engine'] ?? $settings['video_driver'] ?? 'ai_motion_studio');
        $engine = $rawEngine === 'storyboard_only' ? 'storyboard_only' : 'ai_motion_studio';
        if ($engine !== 'ai_motion_studio') {
            return true;
        }

        $outputMp4 = "{$workspacePath}/public/videos/ugc-final.mp4";
        if (in_array($contentType, ['youtube_long_doc', 'animation_kit'], true) && is_file($outputMp4) && filesize($outputMp4) > 200_000) {
            return true;
        }
        $duration = (int) ($stackCfg['duration'] ?? $settings['video_duration'] ?? 15);
        $duration = max(5, min(1200, $duration));
        $styleKey = (string) ($stackCfg['ugc_style'] ?? 'auto');
        $voiceGender = (string) ($stackCfg['voice_gender'] ?? 'auto');
        $resolvedVoice = (string) ($stackCfg['resolved_voice'] ?? Floor2ContentCatalog::resolveNeuralVoice($voiceGender, "{$project->name} {$project->brief}"));
        $rendererOverrides = [
            'tts_provider' => (string) ($stackCfg['tts_provider'] ?? ''),
            'voice_character' => (string) ($stackCfg['voice_character'] ?? ''),
            'subtitle_style' => (string) ($stackCfg['subtitle_style'] ?? 'auto'),
            'watermark_text' => (string) ($stackCfg['watermark_text'] ?? ''),
            'brand_logo_path' => (string) ($stackCfg['brand_logo_path'] ?? ''),
        ];
        $useRemotion = in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d', 'animation_3d_code', 'youtube_long_doc', 'short_doc_vertical'], true);
        $studioLabel = $useRemotion ? 'Remotion Motion Studio' : 'Motion Studio';

        if (is_file($outputMp4) && filesize($outputMp4) > 50_000) {
            clearstatcache(true, $outputMp4);
            $mp4Mtime = (int) (@filemtime($outputMp4) ?: 0);
            $sceneSourceMtime = 0;
            foreach (['docs/UGC_VIDEO_PLAN.json', 'docs/CustomMotionScene.jsx', 'docs/Scene3D.html', 'docs/Scene2D.html'] as $sceneRel) {
                $sceneAbs = "{$workspacePath}/{$sceneRel}";
                clearstatcache(true, $sceneAbs);
                if (is_file($sceneAbs)) {
                    $sceneSourceMtime = max($sceneSourceMtime, (int) (@filemtime($sceneAbs) ?: 0));
                }
            }
            $isFreshForRun = $runStartedAt <= 0 || ($mp4Mtime >= ($runStartedAt - 2) && $mp4Mtime >= $sceneSourceMtime);
            $check = $isFreshForRun ? $muse->inspectVideoFile($outputMp4, $duration) : ['passed' => false];
            if ($check['passed']) {
                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $task->id,
                    'employee_slug' => 'ugc_producer',
                    'employee_name' => 'Dito',
                    'role_title' => 'AI Visual & Motion Studio Producer',
                    'level' => 'success',
                    'progress' => $stageProgress,
                    'message' => "{$studioLabel} selesai merender video 9:16 + suara Indonesia (" . max(1, (int) round(((int) filesize($outputMp4)) / 1024)) . ' KB) ke public/videos/ugc-final.mp4.',
                ]);

                return true;
            }
        }

        try {
            $result = $useRemotion
                ? $muse->generateRemotionVideo($workspacePath, $outputMp4, $duration, $contentType, $styleKey, $resolvedVoice, $rendererOverrides)
                : $muse->generateMotionStudioVideo($workspacePath, $outputMp4, $duration, $rendererOverrides);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $task->id,
                'employee_slug' => 'ugc_producer',
                'employee_name' => 'Dito',
                'role_title' => 'AI Visual & Motion Studio Producer',
                'level' => 'success',
                'progress' => $stageProgress,
                'message' => "{$studioLabel} selesai merender video 9:16 + suara {$result['voice']} (" . max(1, (int) round($result['bytes'] / 1024)) . ' KB) ke public/videos/ugc-final.mp4.',
            ]);

            return true;
        } catch (Throwable $e) {
            $err = AgyRunnerService::sanitizeErrorMessage($e->getMessage());
            $task->update([
                'status' => TaskStatus::Failed,
                'output_summary' => "{$studioLabel} gagal merender video: {$err}",
            ]);
            $project->update(['status' => ProjectStatus::Failed]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $task->id,
                'employee_slug' => 'ugc_producer',
                'employee_name' => 'Dito',
                'role_title' => 'AI Visual & Motion Studio Producer',
                'level' => 'error',
                'progress' => $stageProgress,
                'message' => "Gagal render video {$studioLabel}: {$err}",
            ]);

            return false;
        }
    }

    private function handleFloor2AutoUpload(Project $project, ProjectTask $task, string $workspacePath): void
    {
        $stack = is_array($project->stack_config_json) ? $project->stack_config_json : [];
        if (strtolower(trim((string) ($stack['content_type'] ?? ''))) === 'youtube_long_doc') {
            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $task->id,
                'employee_slug' => 'ugc_qc',
                'employee_name' => 'Nadia',
                'role_title' => 'Compliance & Platform Posting Packager',
                'level' => 'info',
                'message' => 'Auto-upload dilewati untuk format YouTube Panjang HD (`1920x1080`): file asli Full HD (`public/videos/ugc-final.mp4`), `thumbnail.jpg`, & `docs/POSTING_PACK.md` siap di-upload manual Bos Alwi di YouTube Studio tanpa kompresi.',
            ]);

            return;
        }

        $muse = app(MuseVideoService::class);
        $mp4Rel = File::exists("{$workspacePath}/public/videos/ugc-final.mp4") ? 'public/videos/ugc-final.mp4' : '';
        $designPaths = [];
        if (File::isDirectory("{$workspacePath}/public/designs")) {
            foreach (File::files("{$workspacePath}/public/designs") as $f) {
                if (in_array(strtolower($f->getExtension()), ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    $designPaths[] = 'public/designs/' . $f->getFilename();
                }
            }
        }
        $dispatched = $muse->dispatchAutoUploadWebhook($project, $mp4Rel, $designPaths);
        $settings = $muse->getSettings();
        $replizPosted = false;
        $replizNote = '';

        $hasProjectReplizTargets = !empty($project->stack_config_json['repliz_target_account_ids'] ?? null);
        if (!empty($settings['repliz_enabled']) && (!empty($settings['repliz_selected_accounts']) || $hasProjectReplizTargets)) {
            $replizRes = app(ReplizAutoPostService::class)->publishProject($project);
            $replizPosted = (int) ($replizRes['posted'] ?? 0) > 0;
            $replizNote = (string) ($replizRes['message'] ?? '');
        }

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => 'ugc_qc',
            'employee_name' => 'Nadia',
            'role_title' => 'Compliance & Platform Posting Packager',
            'level' => ($dispatched || $replizPosted) ? 'success' : 'info',
            'message' => $replizNote !== ''
                ? $replizNote
                : ($dispatched
                    ? 'Auto-Upload Webhook berhasil dikirim lengkap dengan URL aset media & paket caption multi-platform.'
                    : 'Mode Generate Saja aktif — Video/Desain & Paket Posting siap diunduh / di-upload manual Bos Alwi.'),
        ]);
    }

    private function queueAnimationKitScriptFixOnce(Project $project, ProjectTask $auditTask): void
    {
        $nextRev = $project->revision_count + 1;
        $project->update([
            'status' => ProjectStatus::NeedsRevision,
            'revision_count' => $nextRev,
        ]);

        $scriptWriter = AiEmployee::query()->where('slug', 'ugc_script')->first();
        if (!$scriptWriter instanceof AiEmployee) {
            return;
        }

        $safeAuditSummary = AgyRunnerService::sanitizeErrorMessage((string) $auditTask->output_summary);
        $workspacePath = (string) $project->workspace_path;
        $reviewFile = "{$workspacePath}/docs/VIDEO_REVIEW.md";
        $reviewExcerpt = ($workspacePath !== '' && File::isFile($reviewFile))
            ? "\n\nRingkasan cek cepat Tari:\n" . mb_substr(trim((string) File::get($reviewFile)), 0, 2000)
            : '';

        ProjectTask::query()->create([
            'project_id' => $project->id,
            'employee_id' => $scriptWriter->id,
            'stage' => 'revision',
            'title' => "Kolaborasi @Sinta: Perbaikan Naskah Cepat #{$nextRev}",
            'instructions' => "Perbaikan CEPAT 1× KHUSUS NASKAH saja (sebelum Dito render — visual tidak direvisi): rapikan judul (<= 60 karakter, natural, tanpa ':') dan seluruh kalimat kaku pada `docs/UGC_SCRIPT.md`, `docs/UGC_VIDEO_PLAN.json`, dan `docs/CAPTION_PACK.md` agar 100% Bahasa Indonesia sehari-hari yang luwes. Temuan: {$safeAuditSummary}{$reviewExcerpt}",
            'status' => TaskStatus::Pending,
            'iteration' => $auditTask->iteration + 1,
        ]);
    }

    private function queueFloor2AutoFixIteration(Project $project, ProjectTask $auditTask): void
    {
        $nextRev = $project->revision_count + 1;
        $project->update([
            'status' => ProjectStatus::NeedsRevision,
            'revision_count' => $nextRev,
        ]);

        $producer = AiEmployee::query()->where('slug', 'ugc_producer')->first();
        if (!$producer instanceof AiEmployee) {
            return;
        }

        $safeAuditSummary = AgyRunnerService::sanitizeErrorMessage((string) $auditTask->output_summary);
        $workspacePath = (string) $project->workspace_path;
        $reviewTextParts = [$safeAuditSummary];
        foreach (['docs/VIDEO_REVIEW.md', 'docs/QA_REPORT.md'] as $relAuditDoc) {
            $absAuditDoc = "{$workspacePath}/{$relAuditDoc}";
            if ($workspacePath !== '' && File::isFile($absAuditDoc)) {
                $reviewTextParts[] = (string) File::get($absAuditDoc);
            }
        }
        $combinedAuditText = implode("\n", $reviewTextParts);
        $needsScriptRevision = (bool) preg_match(
            '/\[REVISI_NASKAH\]|istilah\s+terjemahan\s+kaku|kalimat\s+(?:masih\s+)?kaku|kalimat\s+buntung|tidak\s+natural\s+indonesia|bahasa\s+indonesia\s+(?:kurang|tidak)\s+natural/i',
            $combinedAuditText
        );

        $existingPendingProducer = $project->tasks()
            ->where('employee_id', $producer->id)
            ->where('stage', 'revision')
            ->where('status', TaskStatus::Pending)
            ->orderBy('id')
            ->first();

        $targetIter = max($auditTask->iteration + 1, $nextRev + 1);
        if ($existingPendingProducer instanceof ProjectTask) {
            $targetIter = $existingPendingProducer->iteration;
            $existingPendingProducer->update([
                'title' => "Perbaikan Video & Audio Terpadu (hingga #{$nextRev}) (Dito)",
                'instructions' => trim((string) $existingPendingProducer->instructions)
                    . "\n\n- Tambahan temuan {$auditTask->employee?->name} (#{$nextRev}): {$safeAuditSummary}",
                'iteration' => $targetIter,
            ]);
        } else {
            $ditoInstructionPrefix = $needsScriptRevision
                ? "Setelah Sinta selesai memperbaiki keluwezan naskah Bahasa Indonesia di docs/UGC_VIDEO_PLAN.json, selaraskan label kapsul/visual & perbaiki tuntas 100% seluruh temuan visual/audio sesuai review {$auditTask->employee?->name}, lalu render ulang video + suara baru: "
                : "Perbaiki tuntas 100% seluruh cacat video/audio/crop sekaligus sesuai hasil review {$auditTask->employee?->name}, perbarui docs/UGC_VIDEO_PLAN.json (pastikan 9:16, audio & durasi sinkron), lalu render ulang: ";
            ProjectTask::query()->create([
                'project_id' => $project->id,
                'employee_id' => $producer->id,
                'stage' => 'revision',
                'title' => "Perbaikan Video & Audio #{$nextRev} (Dito)",
                'instructions' => $ditoInstructionPrefix . $safeAuditSummary,
                'status' => TaskStatus::Pending,
                'iteration' => $targetIter,
            ]);
        }

        if ($needsScriptRevision) {
            $scriptWriter = AiEmployee::query()->where('slug', 'ugc_script')->first();
            if ($scriptWriter instanceof AiEmployee) {
                $existingPendingScript = $project->tasks()
                    ->where('employee_id', $scriptWriter->id)
                    ->where('stage', 'revision')
                    ->where('status', TaskStatus::Pending)
                    ->orderBy('id')
                    ->first();

                if ($existingPendingScript instanceof ProjectTask) {
                    $existingPendingScript->update([
                        'title' => "Kolaborasi @Sinta: Perbaikan Naskah Natural Indonesia #{$nextRev}",
                        'instructions' => trim((string) $existingPendingScript->instructions)
                            . "\n\n- Tambahan temuan naskah {$auditTask->employee?->name} (#{$nextRev}): {$safeAuditSummary}",
                        'iteration' => $targetIter,
                    ]);
                } else {
                    ProjectTask::query()->create([
                        'project_id' => $project->id,
                        'employee_id' => $scriptWriter->id,
                        'stage' => 'revision',
                        'title' => "Kolaborasi @Sinta: Perbaikan Naskah Natural Indonesia #{$nextRev}",
                        'instructions' => "Perbaiki seluruh kalimat kaku, istilah terjemahan harfiah, dan kalimat buntung pada docs/UGC_SCRIPT.md, docs/UGC_VIDEO_PLAN.json (content_title, voiceover_text, voiceover_segment, title, kicker, facts), serta docs/CAPTION_PACK.md sesuai temuan [REVISI_NASKAH] dari {$auditTask->employee?->name} agar 100% menjadi Bahasa Indonesia sehari-hari yang natural dan luwes: {$safeAuditSummary}",
                        'status' => TaskStatus::Pending,
                        'iteration' => $targetIter,
                    ]);
                }
            }
        }

        $reviewer = AiEmployee::query()->where('slug', 'ugc_reviewer')->first();
        if ($reviewer instanceof AiEmployee) {
            $pendingRevTask = $project->tasks()
                ->where('employee_id', $reviewer->id)
                ->where('stage', 'auditing')
                ->where('status', TaskStatus::Pending)
                ->first();
            if ($pendingRevTask instanceof ProjectTask) {
                $pendingRevTask->update(['iteration' => $targetIter]);
            } else {
                ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $reviewer->id,
                    'stage' => 'auditing',
                    'title' => "Review Video & Audio Ulang #{$nextRev}",
                    'instructions' => 'Inspeksi ulang menyeluruh hasil perbaikan video, sinkronisasi audio, dan framing 9:16 hingga layak tayang (VERDICT: PASS).',
                    'status' => TaskStatus::Pending,
                    'iteration' => $targetIter,
                ]);
            }
        }

        $pendingQcTask = $project->tasks()
            ->whereHas('employee', fn($q) => $q->where('slug', 'ugc_qc'))
            ->where('status', TaskStatus::Pending)
            ->first();

        if ($pendingQcTask instanceof ProjectTask) {
            $pendingQcTask->update(['iteration' => $targetIter]);
        } else {
            $qc = AiEmployee::query()->where('slug', 'ugc_qc')->first();
            if ($qc instanceof AiEmployee) {
                ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $qc->id,
                    'stage' => 'auditing',
                    'title' => "QC Final Multi-Platform Pasca-Fix #{$nextRev}",
                    'instructions' => 'Finalisasi docs/POSTING_PACK.md & verifikasi kepatuhan platform setelah review video lulus (VERDICT: PASS).',
                    'status' => TaskStatus::Pending,
                    'iteration' => $targetIter,
                ]);
            }
        }

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $auditTask->id,
            'employee_slug' => $auditTask->employee?->slug ?? 'ugc_reviewer',
            'employee_name' => $auditTask->employee?->name ?? 'Tari',
            'role_title' => $auditTask->employee?->title ?? 'Video, Audio & Frame Reviewer',
            'level' => 'warning',
            'message' => "Auto-Fix Video #{$nextRev}: temuan audio/crop/visual dikembalikan ke Dito untuk perbaikan & regenerate otomatis.",
        ]);
    }

    public static function reportLatestVerdictIsFail(string $path): bool
    {
        if (!File::exists($path)) {
            return false;
        }

        preg_match_all('/VERDICT\s*:\s*(PASS|FAIL)\b/i', File::get($path), $matches);
        if ($matches[1] === []) {
            return false;
        }

        return strtoupper((string) end($matches[1])) === 'FAIL';
    }

    public static function hasUnresolvedAuditVerdict(Project $project, string $workspacePath): bool
    {
        if ($workspacePath === '') {
            return false;
        }

        $isAnimationKit = $project->floor === 2
            && (($project->stack_config_json['content_type'] ?? '') === 'animation_kit');
        $reportPaths = $project->floor === 2
            ? ($isAnimationKit
                ? ["{$workspacePath}/docs/QA_REPORT.md"]
                : ["{$workspacePath}/docs/VIDEO_REVIEW.md", "{$workspacePath}/docs/QA_REPORT.md"])
            : ["{$workspacePath}/docs/QA_REPORT.md", "{$workspacePath}/docs/UIUX_AUDIT_REPORT.md", "{$workspacePath}/docs/AUDIT_REPORT.md"];

        foreach ($reportPaths as $path) {
            if (self::reportLatestVerdictIsFail($path)) {
                return true;
            }
        }

        if ($project->floor === 1) {
            if (self::hasOpenFindingsInJson("{$workspacePath}/docs/audit_findings.json")) {
                return true;
            }

            $hasMobileCode = File::isDirectory("{$workspacePath}/mobile-app/lib") || File::isDirectory("{$workspacePath}/lib");
            if (!app()->runningUnitTests() && $hasMobileCode && !File::isFile("{$workspacePath}/docs/audit-ui/mobile-summary.json")) {
                return true;
            }

            foreach (['summary.json' => 'auto_visual_score', 'mobile-summary.json' => 'auto_mobile_score'] as $file => $scoreKey) {
                $summaryPath = "{$workspacePath}/docs/audit-ui/{$file}";
                if (!File::isFile($summaryPath)) {
                    continue;
                }
                $decoded = json_decode((string) File::get($summaryPath), true);
                if (!is_array($decoded)) {
                    continue;
                }
                if (!($decoded['ok'] ?? true) || ($decoded[$scoreKey] ?? 100) < 100 || !empty($decoded['auto_issues'])) {
                    return true;
                }
            }

            if (!app()->runningUnitTests() && (File::isFile("{$workspacePath}/build/web/index.html") || File::isFile("{$workspacePath}/mobile-app/build/web/index.html"))) {
                $shots = glob("{$workspacePath}/docs/audit-ui/*.png") ?: [];
                if ($shots === []) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function scheduleAuditResumeIfUnresolved(Project $project): bool
    {
        $workspacePath = (string) $project->workspace_path;
        $hasReportFail = self::hasUnresolvedAuditVerdict($project, $workspacePath);
        $hasOpenFindings = $project->auditFindings()->where('status', FindingStatus::Open)->exists();

        if (!$hasReportFail && !$hasOpenFindings) {
            return false;
        }

        $nextRev = $project->revision_count + 1;
        $project->update([
            'revision_count' => $nextRev,
            'max_revisions' => max($project->max_revisions, $nextRev + 3),
        ]);

        if ($project->floor === 2) {
            self::scheduleFloor2AutoFixChain(
                $project,
                $nextRev,
                'Perbaiki seluruh temuan pada review/QC sebelumnya (audio, framing 9:16, & kepatuhan platform) hingga VERDICT: PASS.'
            );

            return true;
        }

        $qaReportPath = "{$workspacePath}/docs/QA_REPORT.md";
        $auditReportPath = "{$workspacePath}/docs/AUDIT_REPORT.md";
        $qaFailing = self::reportLatestVerdictIsFail($qaReportPath);
        $auditFailing = self::reportLatestVerdictIsFail($auditReportPath);

        $scopedBuckets = self::buildScopedAutoFixBuckets(
            $project,
            $workspacePath,
            null,
            $qaFailing
            ? 'Perbaiki HANYA temuan FAIL terbaru pada docs/QA_REPORT.md.'
            : 'Perbaiki temuan terbuka pada docs/AUDIT_REPORT.md & docs/QA_REPORT.md yang masih berstatus FAIL/open.'
        );

        self::scheduleFloor1AutoFixChain(
            $project,
            $nextRev,
            $scopedBuckets,
            $auditFailing || ($hasOpenFindings && !File::exists($auditReportPath)),
            null
        );

        return true;
    }

    private function queueAutoFixIteration(Project $project, ProjectTask $auditTask): void
    {
        $nextRev = $project->revision_count + 1;
        $project->update([
            'status' => ProjectStatus::NeedsRevision,
            'revision_count' => $nextRev,
        ]);

        $workspacePath = (string) $project->workspace_path;
        $auditReportPath = "{$workspacePath}/docs/AUDIT_REPORT.md";
        $auditStillFails = ($auditTask->employee?->slug === 'security')
            || self::reportLatestVerdictIsFail($auditReportPath);

        $safeAuditSummary = AgyRunnerService::sanitizeErrorMessage((string) $auditTask->output_summary);
        $scopedBuckets = self::buildScopedAutoFixBuckets(
            $project,
            $workspacePath,
            $auditTask,
            $safeAuditSummary
        );

        self::scheduleFloor1AutoFixChain(
            $project,
            $nextRev,
            $scopedBuckets,
            $auditStillFails,
            $auditTask
        );
    }

    /**
     * Build per-specialist scoped revision instructions from open Audit/QA findings so engineers
     * fix ONLY the exact failing files/findings assigned to their role instead of scanning the repo.
     *
     * @return array<string, string> Map of employee slug ('uiux'|'backend'|'mobile') => scoped instructions
     */
    private static function buildScopedAutoFixBuckets(
        Project $project,
        string $workspacePath,
        ?ProjectTask $sourceAuditTask,
        string $fallbackSummary,
    ): array {
        $gamePreset = (string) ($project->stack_config_json['preset'] ?? '');
        $isWebGameOnly = $project->target_type === ProjectTargetType::Game
            && in_array($gamePreset, ['phaser_2d', 'threejs_3d', 'html5_canvas_game'], true);
        $isMobileGameOnly = $project->target_type === ProjectTargetType::Game
            && $gamePreset === 'flutter_flame';
        $allowMobile = !$project->target_type->isWebsiteOnly() && !$isWebGameOnly;
        $allowWeb = $project->target_type !== ProjectTargetType::MobileOnly && !$isMobileGameOnly;
        $dbEngine = (string) ($project->stack_config_json['database'] ?? '');
        $backendTaskSkipped = $project->tasks()
            ->where('stage', 'building')
            ->whereHas('employee', fn($q) => $q->where('slug', 'backend'))
            ->where('status', TaskStatus::Skipped)
            ->exists();
        $allowBackend = ($allowWeb || !in_array($dbEngine, ['none', 'local_device'], true) && !in_array($gamePreset, ['flutter_only', 'expo_only'], true))
            && !$backendTaskSkipped;
        $sourceSlug = $sourceAuditTask?->employee?->slug;

        $qaAbs = $workspacePath !== '' ? rtrim($workspacePath, '/') . '/docs/QA_REPORT.md' : '';
        $uiuxAbs = $workspacePath !== '' ? rtrim($workspacePath, '/') . '/docs/UIUX_AUDIT_REPORT.md' : '';
        $auditAbs = $workspacePath !== '' ? rtrim($workspacePath, '/') . '/docs/AUDIT_REPORT.md' : '';
        $jsonAbs = $workspacePath !== '' ? rtrim($workspacePath, '/') . '/docs/audit_findings.json' : '';
        $qaFailing = $qaAbs !== '' && self::reportLatestVerdictIsFail($qaAbs);
        $uiuxFailing = $uiuxAbs !== '' && self::reportLatestVerdictIsFail($uiuxAbs);
        $auditFailing = $auditAbs !== '' && self::reportLatestVerdictIsFail($auditAbs);

        $normalizedItems = [];

        // Prefer structured docs/audit_findings.json first when its verdict matches the failing audit/QA source.
        if ($jsonAbs !== '' && File::exists($jsonAbs)) {
            $decoded = json_decode((string) File::get($jsonAbs), true);
            if (is_array($decoded)) {
                $jsonVerdict = strtoupper(trim((string) ($decoded['verdict'] ?? '')));
                $ownerFlags = self::classifyAuditFindingsJsonOwner($decoded);
                $jsonIsQa = $ownerFlags['is_qa'];
                $jsonIsSecurity = $ownerFlags['is_security'];
                $rawJsonItems = $decoded['findings'] ?? $decoded['audit_findings'] ?? [];

                $shouldUseJson = is_array($rawJsonItems)
                    && $rawJsonItems !== []
                    && $jsonVerdict === 'FAIL'
                    && (($sourceSlug === 'qa' && ($jsonIsQa || $qaFailing || $uiuxFailing))
                        || ($sourceSlug === 'security' && ($jsonIsSecurity || $auditFailing))
                        || ($sourceSlug === null && ($qaFailing || $uiuxFailing || $auditFailing)));

                if ($shouldUseJson) {
                    foreach ($rawJsonItems as $item) {
                        if (!is_array($item)) {
                            continue;
                        }
                        $status = strtolower(trim((string) ($item['status'] ?? 'open')));
                        if (in_array($status, ['fixed', 'resolved', 'passed'], true)) {
                            continue;
                        }

                        $code = trim((string) ($item['id'] ?? ''));
                        $rawTitle = trim((string) ($item['title'] ?? $item['area'] ?? ''));
                        $title = trim($code !== '' && !str_contains($rawTitle, $code) ? "[{$code}] {$rawTitle}" : $rawTitle);
                        $desc = trim((string) ($item['description'] ?? ''));
                        $rec = trim((string) ($item['recommendation'] ?? $item['fix'] ?? ''));
                        $fileRef = trim((string) ($item['file_ref'] ?? $item['file'] ?? ''));
                        $owner = strtolower(trim((string) ($item['owner'] ?? $item['assignee'] ?? '')));
                        $reportTag = strtolower(trim((string) ($item['report'] ?? '')));
                        $catHint = strtolower((string) ($item['category'] ?? $rawTitle . ' ' . $desc));

                        $normalizedItems[] = [
                            'code' => strtoupper($code),
                            'category' => ($reportTag === 'uiux' || str_contains($catHint, 'ui') || str_contains($catHint, 'ux') || str_contains($catHint, 'icon') || str_contains($catHint, 'logo') || str_contains($catHint, 'layout') || str_contains($catHint, 'landscape')) ? 'uiux' : 'bug',
                            'severity' => strtoupper((string) ($item['severity'] ?? 'high')),
                            'owner' => $owner,
                            'from_uiux_report' => $reportTag === 'uiux',
                            'title' => $title !== '' ? $title : 'Temuan Audit',
                            'description' => $desc,
                            'fix' => $rec,
                            'file_ref' => $fileRef,
                        ];
                    }
                }
            }
        }

        $jsonCodesSeen = collect($normalizedItems)
            ->pluck('code')
            ->filter(fn($c): bool => is_string($c) && $c !== '')
            ->flip()
            ->all();

        // Dedicated UI/UX Audit Report (`docs/UIUX_AUDIT_REPORT.md`): merge only findings not already structured in audit_findings.json, preserving real owner!
        if ($uiuxFailing && $uiuxAbs !== '' && File::exists($uiuxAbs) && $sourceSlug !== 'security') {
            $latestUiuxSection = self::extractLatestFailingMarkdownSection((string) File::get($uiuxAbs));
            foreach (self::parseAuditReportMarkdown($latestUiuxSection) as $parsed) {
                $parsedCode = strtoupper(trim((string) ($parsed['id'] ?? '')));
                if ($parsedCode !== '' && isset($jsonCodesSeen[$parsedCode])) {
                    continue;
                }
                $parsedTitle = trim($parsedCode !== '' ? "[{$parsedCode}] {$parsed['title']}" : (string) ($parsed['title'] ?? ''));
                $mdBlob = strtolower($parsedTitle . ' ' . ($parsed['description'] ?? '') . ' ' . ($parsed['recommendation'] ?? '') . ' ' . ($parsed['file_ref'] ?? ''));
                $parsedOwner = match (true) {
                    str_contains($mdBlob, 'owner: iwar') || (str_contains($mdBlob, 'iwar') && !str_contains($mdBlob, 'winda')) => 'iwar',
                    str_contains($mdBlob, 'owner: alif') || (str_contains($mdBlob, 'alif') && !str_contains($mdBlob, 'winda')) => 'alif',
                    str_contains($mdBlob, 'owner: iyan') => 'iyan',
                    default => 'winda',
                };
                $normalizedItems[] = [
                    'code' => $parsedCode,
                    'category' => 'uiux',
                    'severity' => strtoupper((string) ($parsed['severity'] ?? 'high')),
                    'owner' => $parsedOwner,
                    'from_uiux_report' => true,
                    'title' => $parsedTitle,
                    'description' => trim((string) ($parsed['description'] ?? '')),
                    'fix' => trim((string) ($parsed['recommendation'] ?? '')),
                    'file_ref' => (string) ($parsed['file_ref'] ?? ''),
                ];
            }
        }

        $hasQaItems = collect($normalizedItems)->contains(fn(array $it): bool => (bool) preg_match('/\bQA-\d+/i', $it['title']));

        // Merge QA markdown items when QA fails (or fallback if JSON yielded no open items).
        if (
            ($normalizedItems === [] && ($sourceSlug === 'qa' || ($qaFailing && !$auditFailing)))
            || ($sourceSlug === null && $qaFailing && !$hasQaItems)
        ) {
            if ($qaAbs !== '' && File::exists($qaAbs)) {
                $latestQaSection = self::extractLatestFailingMarkdownSection((string) File::get($qaAbs));
                foreach (self::parseAuditReportMarkdown($latestQaSection) as $parsed) {
                    $normalizedItems[] = [
                        'category' => strtolower((string) ($parsed['category'] ?? 'uiux')),
                        'severity' => strtoupper((string) ($parsed['severity'] ?? 'high')),
                        'owner' => '',
                        'from_uiux_report' => false,
                        'title' => trim(($parsed['id'] ?? '') !== '' ? "[{$parsed['id']}] {$parsed['title']}" : (string) ($parsed['title'] ?? '')),
                        'description' => trim((string) ($parsed['description'] ?? '') . ' ' . (string) ($parsed['recommendation'] ?? '')),
                        'file_ref' => (string) ($parsed['file_ref'] ?? ''),
                    ];
                }
            }
        } elseif ($normalizedItems === [] && $auditFailing && $auditAbs !== '' && File::exists($auditAbs)) {
            $latestAuditSection = self::extractLatestFailingMarkdownSection((string) File::get($auditAbs));
            foreach (self::parseAuditReportMarkdown($latestAuditSection) as $parsed) {
                $normalizedItems[] = [
                    'category' => strtolower((string) ($parsed['category'] ?? 'security')),
                    'severity' => strtoupper((string) ($parsed['severity'] ?? 'medium')),
                    'owner' => '',
                    'from_uiux_report' => false,
                    'title' => trim(($parsed['id'] ?? '') !== '' ? "[{$parsed['id']}] {$parsed['title']}" : (string) ($parsed['title'] ?? '')),
                    'description' => trim((string) ($parsed['description'] ?? '') . ' ' . (string) ($parsed['recommendation'] ?? '')),
                    'file_ref' => (string) ($parsed['file_ref'] ?? ''),
                ];
            }
        }

        if ($normalizedItems === [] && ($auditFailing || (!$qaFailing && $sourceSlug !== 'qa'))) {
            $openFindings = $project->auditFindings()
                ->where('status', FindingStatus::Open)
                ->when($sourceAuditTask !== null, fn($q) => $q->where('project_task_id', $sourceAuditTask->id))
                ->get();

            foreach ($openFindings as $finding) {
                $normalizedItems[] = [
                    'category' => $finding->category->value,
                    'severity' => strtoupper($finding->severity->value),
                    'owner' => '',
                    'title' => (string) $finding->title,
                    'description' => (string) $finding->description,
                    'file_ref' => (string) ($finding->file_ref ?? ''),
                ];
            }
        } elseif ($sourceSlug === null) {
            $seenTitles = collect($normalizedItems)->pluck('title')->all();
            foreach ($project->auditFindings()->where('status', FindingStatus::Open)->get() as $finding) {
                if (in_array((string) $finding->title, $seenTitles, true)) {
                    continue;
                }
                if (str_starts_with((string) $finding->title, '[QA-') && !$qaFailing) {
                    continue;
                }
                if ((str_starts_with((string) $finding->title, '[AUD-') || str_starts_with((string) $finding->title, '[SEC-')) && !$auditFailing) {
                    continue;
                }
                $normalizedItems[] = [
                    'category' => $finding->category->value,
                    'severity' => strtoupper($finding->severity->value),
                    'owner' => preg_match('/Penanggung Jawab:\s*([^\n]+)/i', (string) $finding->description, $om) ? strtolower(trim($om[1])) : '',
                    'title' => (string) $finding->title,
                    'description' => (string) $finding->description,
                    'file_ref' => (string) ($finding->file_ref ?? ''),
                ];
            }
        }

        $buckets = [
            'pm' => [],
            'uiux' => [],
            'backend' => [],
            'mobile' => [],
        ];

        foreach ($normalizedItems as $item) {
            $owner = (string) ($item['owner'] ?? '');
            $blob = $item['file_ref'] . "\n" . $item['title'] . "\n" . $item['description'];
            $extractedFiles = self::extractTargetFilesFromText($blob);
            $effectiveRef = trim($item['file_ref'] !== '' ? $item['file_ref'] : implode(', ', $extractedFiles));

            $ownerWantsPm = str_contains($owner, 'iyan') || $owner === 'pm';
            $ownerWantsMobile = $allowMobile && (str_contains($owner, 'iwar') || str_contains($owner, 'mobile'));
            $ownerWantsUiux = str_contains($owner, 'winda') || str_contains($owner, 'uiux');
            $ownerWantsBackend = $allowBackend && (str_contains($owner, 'alif') || str_contains($owner, 'backend'));
            $isPrdTarget = (bool) preg_match('/docs\/prd\.md|\bprd\b.*(?:kurang|belum|terlewat|tidak lengkap|dangkal)|feature.?gap.*prd/i', $blob);

            $isMobileTarget = $allowMobile && (bool) preg_match(
                '/(?:^|[\/\s`])(?:mobile-app\/|lib\/|android\/|ios\/)|\.dart\b|pubspec\.yaml|flutter|mipmap|ic_launcher|kDebugMode|launcher|app_name|\bapk\b|offline_seed_data|title_screen|game_models|gameplay_screen|pixel_painter|game_hud/i',
                $blob
            );
            $blobWithoutUrls = (string) preg_replace('/https?:\/\/\S+/i', '', $blob);
            $isBackendTarget = $allowBackend && (bool) preg_match(
                '/(?:^|[\/\s`])(?:backend-api\/|app\/|routes\/|database\/|config\/|tests\/)|(?<!\.blade)\.php\b|\bSeeder\b|\bbackend\b|\bapi\b|endpoint|webhook|hmac|signature|sql|migrasi|migration|controller|middleware|rate.?limit|sanctum|simulator/i',
                $blobWithoutUrls
            );
            $isWebBladeTarget = $allowWeb && (bool) preg_match('/\.blade\.php\b|resources\/views\/|\.css\b|\.scss\b|\btailwind\b/i', $blob);
            $isVisualAssetTarget = (bool) preg_match('/public\/images\/|assets\/images\/|app-icon\.svg|brand-logo\.svg|image-generator|\.svg\b|\.png\b|rich_raster_assets/i', $blob);
            $isUiuxTarget = $item['category'] === FindingCategory::Uiux->value
                || (bool) preg_match('/\bui\/?ux\b|responsif|responsive|kontras|overflow|tampilan|layout|dark.?mode|design.?system|landscape/i', $blob);

            $line = "- [{$item['severity']}] {$item['title']}";
            if ($effectiveRef !== '' && !preg_match('/^docs\/(?:AUDIT|QA)_REPORT\.md$/i', $effectiveRef)) {
                $line .= " (Target file: `{$effectiveRef}`)";
            }
            $shortDesc = Str::limit(trim((string) (preg_replace('/\s+/', ' ', $item['description']) ?? $item['description'])), 260);
            if ($shortDesc !== '' && $shortDesc !== $item['title']) {
                $line .= " -> Masalah: {$shortDesc}";
            }
            $rawFix = trim((string) ($item['fix'] ?? ''));
            if ($rawFix !== '') {
                $shortFix = Str::limit((string) (preg_replace('/\s+/', ' ', $rawFix) ?? $rawFix), 360);
                $line .= " | Fix wajib: {$shortFix}";
            }

            $routedAnywhere = false;

            if ($ownerWantsPm || ($isPrdTarget && !$ownerWantsUiux && !$ownerWantsBackend && !$ownerWantsMobile && !$isMobileTarget && !$isBackendTarget && !$isWebBladeTarget)) {
                $buckets['pm'][] = $line;
                $routedAnywhere = true;
            }

            if ($isMobileTarget || $ownerWantsMobile) {
                $buckets['mobile'][] = $line;
                $routedAnywhere = true;
            }

            if (
                $ownerWantsUiux
                || $isVisualAssetTarget
                || ((!$ownerWantsMobile && !$ownerWantsBackend) && (!empty($item['from_uiux_report']) || ($isUiuxTarget && !$isBackendTarget && !$isMobileTarget && ($allowWeb || !$isWebBladeTarget))))
            ) {
                $buckets['uiux'][] = $line;
                $routedAnywhere = true;
            }

            $bladeNeedsBackend = $allowBackend && $isWebBladeTarget && ($ownerWantsBackend || !$isUiuxTarget);
            if ($isBackendTarget || $bladeNeedsBackend || $ownerWantsBackend || (!$routedAnywhere && $allowBackend)) {
                $buckets['backend'][] = $line;
            } elseif (!$routedAnywhere && $allowMobile) {
                $buckets['mobile'][] = $line;
            }
        }

        $scopedInstructions = [];
        $sourceLabel = $sourceAuditTask?->employee?->name ?? 'Audit & QA';

        foreach ($buckets as $slug => $lines) {
            $lines = array_values(array_unique($lines));
            if ($lines === []) {
                continue;
            }

            $scopedInstructions[$slug] = "Perbaiki tuntas seluruh daftar temuan {$sourceLabel} khusus ranah Anda di bawah ini — sekalian rapikan detail kecil di komponen, style, layout, import, route, dan test yang terhubung agar konsisten, bebas regresi, responsif portrait/landscape + 390px/1024px/1440px, dan bertaraf kelas aplikasi flagship:\n"
                . implode("\n", array_slice($lines, 0, 35));
        }

        if ($scopedInstructions === []) {
            $reportBlob = '';
            if ($uiuxFailing && $uiuxAbs !== '' && File::exists($uiuxAbs)) {
                $reportBlob .= "\n" . self::extractLatestFailingMarkdownSection((string) File::get($uiuxAbs));
            }
            if ($qaFailing && $qaAbs !== '' && File::exists($qaAbs)) {
                $reportBlob .= "\n" . self::extractLatestFailingMarkdownSection((string) File::get($qaAbs));
            }
            if ($auditFailing && $auditAbs !== '' && File::exists($auditAbs)) {
                $reportBlob .= "\n" . self::extractLatestFailingMarkdownSection((string) File::get($auditAbs));
            }

            $fullSignal = trim($fallbackSummary . "\n" . $reportBlob);
            $summary = trim($fallbackSummary) !== '' ? Str::limit($fallbackSummary, 600) : "Periksa laporan {$sourceLabel} dan perbaiki item yang berstatus FAIL saja.";
            $mobileMentioned = $allowMobile && (bool) preg_match('/mobile-app\/|lib\/|flutter|pubspec|\.dart|android\/|ios\/|mipmap|ic_launcher|\bmobile\b/i', $fullSignal);
            $uiuxMentioned = (bool) preg_match('/ui\/?ux|responsif|kontras|layout|tampilan|\.blade\.php|resources\/views|brand-logo|app-icon|image-generator/i', $fullSignal);
            $backendMentioned = (bool) preg_match('/backend-api\/|routes\/|controller|(?<!\.blade)\.php|endpoint|database|Seeder\b/i', $fullSignal);

            if ($uiuxMentioned && !$mobileMentioned && !$backendMentioned && $allowWeb) {
                $scopedInstructions['uiux'] = "Perbaiki HANYA temuan UI/UX pada laporan {$sourceLabel}: {$summary}";
            } elseif ($mobileMentioned && !$backendMentioned) {
                $scopedInstructions['mobile'] = "Perbaiki HANYA temuan Mobile/Flutter pada laporan {$sourceLabel}: {$summary}";
            } else {
                if ($backendMentioned || !$mobileMentioned) {
                    $scopedInstructions['backend'] = "Perbaiki HANYA temuan Backend/Web pada laporan {$sourceLabel}: {$summary}";
                }
                if ($mobileMentioned) {
                    $scopedInstructions['mobile'] = "Perbaiki HANYA temuan sisi Mobile/Flutter pada laporan {$sourceLabel}: {$summary}";
                }
            }
        }

        return $scopedInstructions;
    }

    /**
     * Extract concrete code/config file paths referenced inside revision instructions or audit findings.
     *
     * @return array<int, string>
     */
    public static function extractTargetFilesFromText(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        preg_match_all(
            '/(?:[a-zA-Z0-9_\-]+\/)+[a-zA-Z0-9_\-\.]+\.(?:blade\.php|php|dart|js|ts|tsx|jsx|css|scss|json|yaml|yml|xml|kt|swift|sql)\b/',
            $text,
            $matches
        );

        $ignoredDocs = [
            'docs/AUDIT_REPORT.md',
            'docs/QA_REPORT.md',
            'docs/audit_findings.json',
            'docs/PRD.md',
            'docs/UI_UX_SPEC.md',
            'docs/PRODUCT_RESEARCH.md',
        ];

        $paths = [];
        foreach ($matches[0] ?? [] as $rawPath) {
            $clean = ltrim(trim((string) $rawPath), './');
            if ($clean === '' || in_array($clean, $ignoredDocs, true) || str_contains($clean, '://')) {
                continue;
            }
            $paths[$clean] = $clean;
        }

        return array_values(array_slice($paths, 0, 25));
    }

    /**
     * @param  array<string, string>  $scopedBuckets
     */
    private static function scheduleFloor1AutoFixChain(
        Project $project,
        int $nextRev,
        array $scopedBuckets,
        bool $includeSecurity,
        ?ProjectTask $sourceAuditTask
    ): void {
        $sourceLabel = $sourceAuditTask?->employee?->name ?? 'Audit & QA';
        $teamNames = [];

        $roleTitles = [
            'pm' => "Auto-Fix Temuan {$sourceLabel} — Kelengkapan PRD & Fitur (Iterasi #{$nextRev})",
            'uiux' => "Auto-Fix Temuan {$sourceLabel} — UI/UX (Iterasi #{$nextRev})",
            'backend' => "Auto-Fix Temuan {$sourceLabel} — Backend/Web (Iterasi #{$nextRev})",
            'mobile' => "Auto-Fix Temuan {$sourceLabel} — Mobile Flutter (Iterasi #{$nextRev})",
        ];

        $existingWaveIter = (int) ($project->tasks()
            ->where('stage', 'revision')
            ->where('status', TaskStatus::Pending)
            ->min('iteration') ?: 0);
        $targetIter = $existingWaveIter > 0
            ? $existingWaveIter
            : ($sourceAuditTask !== null ? $sourceAuditTask->iteration + 1 : $nextRev + 1);

        foreach (['pm', 'uiux', 'backend', 'mobile'] as $slug) {
            if (!isset($scopedBuckets[$slug]) || trim($scopedBuckets[$slug]) === '') {
                continue;
            }

            $emp = AiEmployee::query()->where('slug', $slug)->first();
            if (!$emp instanceof AiEmployee) {
                continue;
            }

            $existingPendingRole = $project->tasks()
                ->where('employee_id', $emp->id)
                ->where('stage', 'revision')
                ->where('status', TaskStatus::Pending)
                ->orderBy('id')
                ->first();

            if ($existingPendingRole instanceof ProjectTask) {
                $existingPendingRole->update([
                    'title' => "Auto-Fix Terpadu {$sourceLabel} — {$emp->name} (hingga #{$nextRev})",
                    'instructions' => trim((string) $existingPendingRole->instructions) . "\n\n" . $scopedBuckets[$slug],
                    'iteration' => $targetIter,
                ]);
            } else {
                ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $emp->id,
                    'stage' => 'revision',
                    'title' => $roleTitles[$slug],
                    'instructions' => $scopedBuckets[$slug],
                    'status' => TaskStatus::Pending,
                    'iteration' => $targetIter,
                ]);
            }

            $teamNames[] = $emp->name;
        }

        if ($teamNames === []) {
            return;
        }

        $hasPendingQa = $project->tasks()
            ->whereHas('employee', fn($q) => $q->where('slug', 'qa'))
            ->where('status', TaskStatus::Pending)
            ->exists();

        if (!$hasPendingQa) {
            $qaEmployee = AiEmployee::query()->where('slug', 'qa')->first();
            if ($qaEmployee instanceof AiEmployee) {
                ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $qaEmployee->id,
                    'stage' => 'auditing',
                    'title' => "Audit QA Ulang Pasca-Fix #{$nextRev}",
                    'instructions' => 'Verifikasi menyeluruh seluruh perbaikan pada proyek hingga seluruh test dan inspeksi visual lulus 100% (VERDICT: PASS).',
                    'status' => TaskStatus::Pending,
                    'iteration' => $targetIter,
                ]);
            }
        }

        if ($includeSecurity) {
            $hasPendingSec = $project->tasks()
                ->whereHas('employee', fn($q) => $q->where('slug', 'security'))
                ->where('status', TaskStatus::Pending)
                ->exists();

            if (!$hasPendingSec) {
                $secEmployee = AiEmployee::query()->where('slug', 'security')->first();
                if ($secEmployee instanceof AiEmployee) {
                    ProjectTask::query()->create([
                        'project_id' => $project->id,
                        'employee_id' => $secEmployee->id,
                        'stage' => 'auditing',
                        'title' => "Audit Security Ulang Pasca-Fix #{$nextRev}",
                        'instructions' => 'Audit ulang menyeluruh file & temuan keamanan yang berstatus open pada docs/AUDIT_REPORT.md & docs/audit_findings.json beserta regresi terkait, tandai fixed jika beres, lalu berikan VERDICT: PASS/FAIL.',
                        'status' => TaskStatus::Pending,
                        'iteration' => $targetIter,
                    ]);
                }
            }
        }

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $sourceAuditTask?->id,
            'employee_slug' => $sourceAuditTask?->employee?->slug ?? 'system',
            'employee_name' => $sourceAuditTask?->employee?->name ?? 'Sistem',
            'role_title' => $sourceAuditTask?->employee?->title ?? 'Orkestrator',
            'level' => 'warning',
            'message' => 'Auto-Fix Loop #' . $nextRev . ': perbaikan terfokus dijadwalkan khusus untuk [' . implode(' + ', $teamNames) . '], diikuti verifikasi ulang QA & Security.',
        ]);
    }

    private static function scheduleFloor2AutoFixChain(Project $project, int $nextRev, string $instructions): void
    {
        $producer = AiEmployee::query()->where('slug', 'ugc_producer')->first();
        if (!$producer instanceof AiEmployee) {
            return;
        }

        ProjectTask::query()->create([
            'project_id' => $project->id,
            'employee_id' => $producer->id,
            'stage' => 'revision',
            'title' => "Perbaikan Video & Audio #{$nextRev} (Dito)",
            'instructions' => $instructions,
            'status' => TaskStatus::Pending,
            'iteration' => $nextRev + 1,
        ]);

        $reviewer = AiEmployee::query()->where('slug', 'ugc_reviewer')->first();
        if ($reviewer instanceof AiEmployee) {
            ProjectTask::query()->create([
                'project_id' => $project->id,
                'employee_id' => $reviewer->id,
                'stage' => 'auditing',
                'title' => "Review Video & Audio Ulang #{$nextRev}",
                'instructions' => 'Inspeksi ulang hasil perbaikan video, sinkronisasi audio, dan framing 9:16 hingga layak tayang (VERDICT: PASS).',
                'status' => TaskStatus::Pending,
                'iteration' => $nextRev + 1,
            ]);
        }

        $qc = AiEmployee::query()->where('slug', 'ugc_qc')->first();
        if ($qc instanceof AiEmployee) {
            ProjectTask::query()->create([
                'project_id' => $project->id,
                'employee_id' => $qc->id,
                'stage' => 'auditing',
                'title' => "QC Final Multi-Platform Pasca-Fix #{$nextRev}",
                'instructions' => 'Finalisasi docs/POSTING_PACK.md & verifikasi kepatuhan platform setelah review video lulus (VERDICT: PASS).',
                'status' => TaskStatus::Pending,
                'iteration' => $nextRev + 1,
            ]);
        }
    }

    private function calculateStageProgress(Project $project): int
    {
        $total = max(1, $project->tasks()->where('status', '!=', TaskStatus::Skipped)->count());
        $done = $project->tasks()->where('status', TaskStatus::Passed)->count();

        return (int) min(95, max(10, round((($done + 0.5) / $total) * 100)));
    }

    private function projectStatusForStage(string $stage): ProjectStatus
    {
        return match ($stage) {
            'planning' => ProjectStatus::Planning,
            'designing' => ProjectStatus::Designing,
            'auditing' => ProjectStatus::Auditing,
            'revision' => ProjectStatus::NeedsRevision,
            default => ProjectStatus::Building,
        };
    }

    private function ensureBuiltFrontendAssets(string $workspacePath): void
    {
        if (config('kantor.driver') === 'mock') {
            return;
        }

        $packageJsonPath = "{$workspacePath}/package.json";
        if (!File::exists($packageJsonPath) || !File::isDirectory("{$workspacePath}/node_modules")) {
            return;
        }

        $pkg = json_decode((string) File::get($packageJsonPath), true);
        if (!is_array($pkg) || !isset($pkg['scripts']['build'])) {
            return;
        }

        // Skip redundant `npm run build` when built manifest/bundle is already newer than source files
        $manifestCandidates = [
            "{$workspacePath}/public/build/manifest.json",
            "{$workspacePath}/dist/index.html",
            "{$workspacePath}/build/index.html",
        ];
        $builtMtime = 0;
        foreach ($manifestCandidates as $candidate) {
            if (is_file($candidate)) {
                $builtMtime = max($builtMtime, (int) @filemtime($candidate));
            }
        }
        if ($builtMtime > 0) {
            $latestSrcMtime = (int) @filemtime($packageJsonPath);
            foreach (['resources', 'src'] as $srcSubdir) {
                $dirPath = "{$workspacePath}/{$srcSubdir}";
                if (!is_dir($dirPath)) {
                    continue;
                }
                foreach (File::allFiles($dirPath) as $f) {
                    $latestSrcMtime = max($latestSrcMtime, (int) $f->getMTime());
                }
            }
            if ($builtMtime >= $latestSrcMtime) {
                return;
            }
        }

        try {
            $process = new Process(['npm', 'run', 'build'], $workspacePath, timeout: 120);
            $process->run();
        } catch (Throwable) {
            // Non-fatal fallback; QA will still catch actual asset/runtime issues.
        }
    }

    private function extractWordDocumentText(string $filePath, string $extension): string
    {
        if ($extension === 'docx' && class_exists(ZipArchive::class)) {
            $zip = new ZipArchive;
            if ($zip->open($filePath) === true) {
                $xml = $zip->getFromName('word/document.xml');
                $zip->close();

                if (is_string($xml) && $xml !== '') {
                    $withBreaks = preg_replace('/<\/w:(p|tr|tbl)>/', "\n", $xml) ?? $xml;
                    $plain = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_XML1, 'UTF-8');
                    $cleaned = trim((string) (preg_replace("/\n{3,}/", "\n\n", $plain) ?? $plain));
                    if ($cleaned !== '') {
                        return $cleaned;
                    }
                }
            }
        }

        if (is_executable('/usr/bin/textutil')) {
            try {
                $process = new Process(['/usr/bin/textutil', '-convert', 'txt', '-stdout', $filePath], timeout: 15);
                $process->run();
                if ($process->isSuccessful()) {
                    $out = trim($process->getOutput());
                    if ($out !== '') {
                        return $out;
                    }
                }
            } catch (Throwable) {
                // Non-fatal fallback if textutil fails.
            }
        }

        return '';
    }

    private function resolveOwnerName(): string
    {
        try {
            $brandOwner = trim((string) (app(BrandSettingsService::class)->get()['owner_name'] ?? ''));
            if ($brandOwner !== '') {
                return $brandOwner;
            }
        } catch (Throwable) {
            // Fallback safely when BrandSettingsService cannot be resolved in isolated tests.
        }

        return trim((string) config('kantor.admin.name', 'Bos Alwi')) ?: 'Bos Alwi';
    }

    private function syncSkillDirectoryIfNewer(string $srcDir, string $dstDir): void
    {
        File::ensureDirectoryExists($dstDir);
        foreach (File::allFiles($srcDir) as $srcFile) {
            $relPath = $srcFile->getRelativePathname();
            $dstFile = rtrim($dstDir, '/') . '/' . $relPath;
            $srcMtime = (int) $srcFile->getMTime();
            $dstMtime = is_file($dstFile) ? (int) (@filemtime($dstFile) ?: 0) : 0;
            if (!is_file($dstFile) || $srcMtime > $dstMtime) {
                File::ensureDirectoryExists(dirname($dstFile));
                File::copy($srcFile->getPathname(), $dstFile);
            }
        }
    }

    private function autoCleanUiuxSpriteAlpha(string $workspacePath): void
    {
        if (config('kantor.driver') === 'mock' || app()->runningUnitTests() || $workspacePath === '' || !File::isDirectory($workspacePath)) {
            return;
        }

        $scriptPath = storage_path('kantor-ai/tools/clean_sprite_alpha.py');
        if (!is_file($scriptPath)) {
            return;
        }

        $pyBin = app(\App\Services\AgyOAuthBridgeService::class)->detectPythonBinary();

        $spriteDirs = [
            "{$workspacePath}/public/images/icons",
            "{$workspacePath}/public/images/sprites",
            "{$workspacePath}/assets/icons",
            "{$workspacePath}/assets/sprites",
            "{$workspacePath}/mobile-app/assets/icons",
            "{$workspacePath}/mobile-app/assets/sprites",
        ];

        foreach ($spriteDirs as $dir) {
            if (!File::isDirectory($dir)) {
                continue;
            }
            try {
                $proc = new Process([$pyBin, $scriptPath, '--input', $dir, '--inplace'], $workspacePath, timeout: 25);
                $proc->run();
            } catch (Throwable) {
                // Non-blocking helper
            }
        }

        $rootAssetDirs = [
            "{$workspacePath}/public/images",
            "{$workspacePath}/assets",
            "{$workspacePath}/mobile-app/assets",
        ];
        foreach ($rootAssetDirs as $rootDir) {
            if (!File::isDirectory($rootDir)) {
                continue;
            }
            foreach (File::allFiles($rootDir) as $file) {
                if (strtolower($file->getExtension()) !== 'png') {
                    continue;
                }
                $fname = $file->getFilename();
                $relPath = $file->getPathname();
                if (preg_match('/(?:mipmap|ic_launcher|hero|banner|bg-|background|splash|photo|cover)/i', $relPath)) {
                    continue;
                }
                if (!preg_match('/^(?:icon|sprite|sticker|mascot|badge|service|cat|category|item|char|enemy|prop|coin|avatar)[-_a-z0-9]*\.png$/i', $fname)) {
                    continue;
                }
                try {
                    $proc = new Process([$pyBin, $scriptPath, '--input', $relPath, '--inplace'], $workspacePath, timeout: 10);
                    $proc->run();
                } catch (Throwable) {
                    // Non-blocking helper
                }
            }
        }
    }
}
