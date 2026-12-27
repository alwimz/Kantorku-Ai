<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ProjectStatus;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Jobs\RunProjectPipelineJob;
use App\Models\AiAccount;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskLog;
use App\Models\TaskRun;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 24/7 Self-Healing Watchdog Service for Kantorku AI.
 * Automatically recovers orphaned/crashed workers, expired account cooldowns,
 * leaked concurrency slots, and transient Failed projects without manual intervention.
 */
class PipelineWatchdogService
{
    public const MAX_AUTO_HEALS_PER_TASK = 6;

    /**
     * Run a full self-healing sweep across accounts, locks, zombie projects, and recoverable failures.
     *
     * @return array{
     *     slots_repaired: int,
     *     cooldowns_cleared: int,
     *     zombies_resumed: int,
     *     failed_healed: int,
     *     cooldown_projects_woken: int
     * }
     */
    public function heal(): array
    {
        $stats = [
            'slots_repaired' => $this->reconcileAccountConcurrencySlots(),
            'cooldowns_cleared' => $this->clearExpiredAccountCooldowns(),
            'cooldown_projects_woken' => 0,
            'zombies_resumed' => 0,
            'failed_healed' => 0,
        ];

        $hasHealthyAccount = AiAccount::query()->availableFor(false)->exists()
            || (app(AiModelSettingsService::class)->resolveApiProviderConfig() !== null);

        if ($hasHealthyAccount) {
            $stats['cooldown_projects_woken'] = RunProjectPipelineJob::resumeCooldownDeferredProjects();
        }

        // 1. Recover zombie projects stuck in active/revision/orphaned-queued stages whose worker died / restarted (> 90s stale)
        $activeStatuses = [
            ProjectStatus::Queued->value,
            ProjectStatus::Planning->value,
            ProjectStatus::Designing->value,
            ProjectStatus::Building->value,
            ProjectStatus::Auditing->value,
            ProjectStatus::NeedsRevision->value,
        ];

        $activeProjects = Project::query()
            ->whereIn('status', $activeStatuses)
            ->where('updated_at', '<=', now()->subSeconds(90))
            ->get();

        foreach ($activeProjects as $project) {
            if (AgyRunnerService::isStopRequested($project->id)) {
                continue;
            }
            if (RunProjectPipelineJob::isPipelineRunning($project->id)) {
                continue;
            }
            if ($this->hasPendingQueueJob($project->id)) {
                continue;
            }

            RunProjectPipelineJob::releaseStaleLock($project->id);

            // Mark orphaned TaskRuns as failed and reset stuck running ProjectTasks back to Pending
            $runningTasks = $project->tasks()->where('status', TaskStatus::Running)->get();
            foreach ($runningTasks as $task) {
                TaskRun::query()
                    ->where('project_task_id', $task->id)
                    ->where('status', RunStatus::Running->value)
                    ->update([
                        'status' => RunStatus::Failed->value,
                        'exit_code' => 143,
                        'finished_at' => now(),
                    ]);

                $task->update([
                    'status' => TaskStatus::Pending,
                    'output_summary' => 'Dipulihkan otomatis oleh Watchdog 24 Jam dari worker yang terputus.',
                ]);
            }

            $project->update(['status' => ProjectStatus::Queued]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'employee_slug' => 'watchdog',
                'employee_name' => 'Watchdog 24 Jam',
                'role_title' => 'Auto-Recovery Sistem',
                'level' => 'warning',
                'progress' => 45,
                'message' => 'Mendeteksi worker sempat terhenti/restart — otomatis memulihkan & melanjutkan proyek dari progres terakhir tanpa klik manual.',
            ]);

            RunProjectPipelineJob::dispatch($project->id)->onQueue('high');
            $stats['zombies_resumed']++;
        }

        // 2. Recover recent Failed projects (< 24h) caused by transient timeouts, hangs, crashes, or temporary rate limits
        // NEVER auto-resume projects explicitly stopped by the user ("Dihentikan oleh ...") or fatal missing binary/API setup.
        if ($hasHealthyAccount) {
            $failedProjects = Project::query()
                ->where('status', ProjectStatus::Failed)
                ->where('updated_at', '>=', now()->subHours(24))
                ->where('updated_at', '<=', now()->subSeconds(45))
                ->get();

            foreach ($failedProjects as $project) {
                if (AgyRunnerService::isStopRequested($project->id) || RunProjectPipelineJob::isPipelineRunning($project->id)) {
                    continue;
                }

                $failedTasks = $project->tasks()->where('status', TaskStatus::Failed)->get();
                if ($failedTasks->isEmpty()) {
                    continue;
                }

                $stoppedManually = $failedTasks->contains(function (ProjectTask $t): bool {
                    $sum = (string) ($t->output_summary ?? '');

                    return str_contains($sum, 'Dihentikan oleh ')
                        || str_contains($sum, 'Pekerjaan dihentikan oleh ')
                        || str_contains($sum, 'belum terpasang dan belum ada API Key aktif');
                });

                if ($stoppedManually) {
                    continue;
                }

                $leadTask = $failedTasks->first();
                if (! $leadTask instanceof ProjectTask) {
                    continue;
                }

                $healCountKey = "kantor-watchdog-heal-task-{$leadTask->id}";
                $healsUsed = (int) Cache::get($healCountKey, 0);
                if ($healsUsed >= self::MAX_AUTO_HEALS_PER_TASK) {
                    continue;
                }

                Cache::put($healCountKey, $healsUsed + 1, now()->addHours(24));
                $nextHealNum = $healsUsed + 1;

                RunProjectPipelineJob::releaseStaleLock($project->id);
                AgyRunnerService::clearStopRequest($project->id);

                foreach ($failedTasks as $ft) {
                    $ft->update([
                        'status' => TaskStatus::Pending,
                        'output_summary' => "Auto-Heal 24 Jam (#{$nextHealNum}/".self::MAX_AUTO_HEALS_PER_TASK.') — melanjutkan otomatis dari progres terakhir.',
                    ]);
                }

                $project->update(['status' => ProjectStatus::Queued]);

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $leadTask->id,
                    'employee_slug' => $leadTask->employee?->slug ?? 'watchdog',
                    'employee_name' => $leadTask->employee?->name ?? 'Watchdog 24 Jam',
                    'role_title' => 'Auto-Recovery 24 Jam',
                    'level' => 'info',
                    'progress' => 45,
                    'message' => "Auto-Heal 24 Jam (#{$nextHealNum}/".self::MAX_AUTO_HEALS_PER_TASK."): memulihkan kendala sementara & melanjutkan progres {$leadTask->title} secara otomatis.",
                ]);

                RunProjectPipelineJob::dispatch($project->id)->onQueue('high');
                $stats['failed_healed']++;
            }
        }

        return $stats;
    }

    private function reconcileAccountConcurrencySlots(): int
    {
        if (! Schema::hasColumn('ai_accounts', 'active_runs')) {
            return 0;
        }

        $repaired = 0;
        $accountsWithSlots = AiAccount::query()->where('active_runs', '>', 0)->get();

        foreach ($accountsWithSlots as $account) {
            $liveRunsCount = TaskRun::query()
                ->where('ai_account_id', $account->id)
                ->where('status', RunStatus::Running->value)
                ->where('started_at', '>=', now()->subMinutes(95))
                ->get()
                ->filter(function (TaskRun $run): bool {
                    $projectId = (int) ($run->task?->project_id ?? 0);

                    return $projectId > 0 && RunProjectPipelineJob::isPipelineRunning($projectId);
                })
                ->count();

            if ((int) $account->active_runs !== $liveRunsCount) {
                $account->update(['active_runs' => $liveRunsCount]);
                $repaired++;
            }
        }

        return $repaired;
    }

    private function clearExpiredAccountCooldowns(): int
    {
        $cleared = AiAccount::query()
            ->where('status', AccountStatus::Cooldown)
            ->whereNotNull('cooldown_until')
            ->where('cooldown_until', '<=', now())
            ->update([
                'status' => AccountStatus::Active,
                'cooldown_until' => null,
                'last_error' => null,
            ]);

        if (Schema::hasColumn('ai_accounts', 'image_cooldown_until')) {
            AiAccount::query()
                ->whereNotNull('image_cooldown_until')
                ->where('image_cooldown_until', '<=', now())
                ->update(['image_cooldown_until' => null]);
        }

        return $cleared;
    }

    private function hasPendingQueueJob(int $projectId): bool
    {
        if (! Schema::hasTable('jobs')) {
            return false;
        }

        // Laravel JSON-encodes the serialized PHP command inside `jobs.payload`, escaping quotes as `\"`.
        // Match both escaped (`projectId\";i:ID;`) and unescaped (`projectId";i:ID;`), whether queued or actively reserved.
        return DB::table('jobs')
            ->where('payload', 'like', '%RunProjectPipelineJob%')
            ->where(function ($q) use ($projectId): void {
                $q->where('payload', 'like', '%projectId\\";i:'.$projectId.';%')
                    ->orWhere('payload', 'like', '%projectId";i:'.$projectId.';%');
            })
            ->exists();
    }
}
