<?php

namespace App\Http\Controllers;

use App\Enums\FindingStatus;
use App\Enums\ProjectStatus;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Models\AiAccount;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskLog;
use App\Models\TaskRun;
use App\Services\AccountQuotaService;
use App\Services\AgyRunnerService;
use App\Services\AiModelSettingsService;
use App\Services\BrandSettingsService;
use App\Services\McpServerService;
use App\Services\MuseVideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Process\Process;

class DashboardController extends Controller
{
    public function __construct(public AgyRunnerService $runner) {}

    public function index(Request $request): View
    {
        $state = $this->buildOfficeState($request);

        $mcpService = app(McpServerService::class);

        return view('dashboard.index', [
            'accounts' => $state['accounts'],
            'employees' => $state['employees'],
            'employeeStates' => $state['employeeStates']->keyBy('slug'),
            'activeFloor' => $state['activeFloor'],
            'floor2Settings' => $state['floor2Settings'],
            'todayUgcCount' => $state['todayUgcCount'],
            'activeProject' => $state['activeProject'],
            'recentProjects' => $state['recentProjects'],
            'progressPercent' => $state['progressPercent'],
            'agyBinaryPath' => $state['agyBinaryPath'],
            'workerAlive' => $state['workerAlive'],
            'ownerName' => $state['ownerName'],
            'brandSettings' => $state['brandSettings'],
            'accountQuotas' => $state['accountQuotas'],
            'aiSettings' => $state['aiSettings'],
            'aiModelCatalog' => $state['aiModelCatalog'],
            'mcpServers' => $mcpService->allForUi(),
            'mcpPresets' => array_values($mcpService->presets()),
            'officePayload' => $state['officePayload'],
        ]);
    }

    public function liveState(Request $request): JsonResponse
    {
        $state = $this->buildOfficeState($request, true);

        return response()->json($state['officePayload']);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOfficeState(Request $request, bool $lightweight = false): array
    {
        $accounts = AiAccount::query()
            ->orderBy('priority')
            ->get();

        if (! $lightweight) {
            $oauthBridge = app(\App\Services\AgyOAuthBridgeService::class);
            foreach ($accounts as $acc) {
                $oauthBridge->syncEmailFromToken($acc);
            }
        }

        $selectedProjectId = $request->integer('project');

        if ($request->has('floor')) {
            $activeFloor = $request->integer('floor') === 2 ? 2 : 1;
        } elseif ($selectedProjectId > 0) {
            $selectedFloor = (int) (Project::query()->whereKey($selectedProjectId)->value('floor') ?? 1);
            $activeFloor = $selectedFloor === 2 ? 2 : 1;
        } else {
            $activeFloor = 1;
        }

        $employees = AiEmployee::query()
            ->onFloor($activeFloor)
            ->ordered()
            ->get();

        $projectQuery = Project::query()
            ->where('floor', $activeFloor)
            ->with([
                'tasks' => fn ($query) => $query->with(['employee', 'runs.account', 'artifacts'])->orderBy('id'),
                'artifacts' => fn ($query) => $query->latest(),
                'revisions' => fn ($query) => $query->latest(),
                'logs' => fn ($query) => $query->orderByDesc('id')->limit(250),
                'auditFindings',
            ]);

        $openProjectQuery = (clone $projectQuery)
            ->where('status', '!=', ProjectStatus::Completed->value);

        if ($selectedProjectId > 0) {
            $activeProject = (clone $openProjectQuery)->find($selectedProjectId);
        } else {
            $activeProject = null;
        }

        if ($activeProject === null) {
            $activeStatuses = [
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ];

            $activeProject = (clone $openProjectQuery)
                ->whereIn('status', $activeStatuses)
                ->latest('updated_at')
                ->first()
                ?? (clone $openProjectQuery)
                    ->where('status', ProjectStatus::Queued->value)
                    ->orderBy('id')
                    ->first();

            if ($activeProject === null && $selectedProjectId === 0) {
                $newestOnFloor = (clone $projectQuery)->latest('updated_at')->first();
                if ($newestOnFloor instanceof Project && $newestOnFloor->status !== ProjectStatus::Completed) {
                    $activeProject = $newestOnFloor;
                }
            }
        }

        $recentProjects = $lightweight
            ? collect()
            : Project::query()
                ->where('floor', $activeFloor)
                ->withCount([
                    'revisions',
                    'artifacts',
                    'tasks',
                    'tasks as passed_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Passed),
                    'tasks as active_tasks_count' => fn ($query) => $query->whereIn('status', [TaskStatus::Pending, TaskStatus::Running]),
                    'auditFindings',
                ])
                ->latest('updated_at')
                ->limit(60)
                ->get();

        $floor2Settings = app(MuseVideoService::class)->getPublicSettings();
        $todayUgcCount = Project::query()
            ->where('floor', 2)
            ->whereDate('created_at', today())
            ->count();

        $tasksBySlug = $activeProject !== null
            ? $activeProject->tasks->groupBy(fn (ProjectTask $task): string => $task->employee?->slug ?? '')
                ->map(fn ($group): ?ProjectTask => $group->firstWhere('status', TaskStatus::Running)
                    ?? $group->firstWhere('status', TaskStatus::Pending)
                    ?? $group->last())
            : collect();

        $isProjectHalted = $activeProject !== null && $activeProject->status === ProjectStatus::Failed;
        $wasStoppedManually = $isProjectHalted
            && $activeProject->logs->contains(fn (TaskLog $l): bool => str_contains(strtolower((string) $l->message), 'dihentikan'));

        $latestLogBySlug = $activeProject !== null
            ? $activeProject->logs->groupBy('employee_slug')->map(fn ($group) => $group->first())
            : collect();

        $ndjsonStream = $activeProject !== null
            ? $this->extractNdjsonStream($activeProject)
            : ['logs' => [], 'latest_by_slug' => []];

        $hasActiveRevisionRun = $activeProject !== null
            && $activeProject->tasks->contains(fn (ProjectTask $t): bool => in_array($t->status, [TaskStatus::Pending, TaskStatus::Running], true));
        $openFindings = ($activeProject !== null && $activeProject->status === ProjectStatus::NeedsRevision && ! $hasActiveRevisionRun)
            ? $activeProject->auditFindings()->where('status', FindingStatus::Open)->get(['title', 'description'])
            : collect();

        $brandSettings = app(BrandSettingsService::class)->get($request->user());
        $ownerName = trim((string) ($brandSettings['owner_name'] ?? $request->user()?->name ?? config('kantor.admin.name', 'Bos Alwi')));
        if ($ownerName === '') {
            $ownerName = 'Bos Alwi';
        }

        $employeeStates = $employees->map(function (AiEmployee $employee) use ($tasksBySlug, $latestLogBySlug, $ndjsonStream, $isProjectHalted, $wasStoppedManually, $openFindings, $ownerName): array {
            /** @var ProjectTask|null $task */
            $task = $tasksBySlug->get($employee->slug);
            /** @var TaskLog|null $latestLog */
            $latestLog = $latestLogBySlug->get($employee->slug);
            /** @var array{file_ref?: ?string, activity?: string}|null $ndjsonHint */
            $ndjsonHint = $ndjsonStream['latest_by_slug'][$employee->slug] ?? null;

            $statusKey = 'idle';
            $statusLabel = 'Tidak Bekerja';
            $currentActivity = "Siap menerima perintah {$ownerName}";
            $currentFile = $ndjsonHint['file_ref'] ?? $latestLog?->file_ref;
            $accountName = $latestLog?->account_name;

            if ($task !== null) {
                $latestRun = $task->runs->last();
                $accountName = $latestRun?->account?->name ?? $accountName;
                $currentFile = $currentFile ?? $task->artifacts->last()?->title;

                $isStoppedTask = $task->status === TaskStatus::Failed
                    && ($wasStoppedManually || str_contains(strtolower((string) $task->output_summary), 'dihentikan'));

                [$statusKey, $statusLabel] = match ($task->status) {
                    TaskStatus::Running => match (true) {
                        in_array($employee->slug, ['qa', 'ugc_reviewer'], true) => ['reviewing', 'Sedang Review'],
                        in_array($employee->slug, ['security', 'ugc_qc'], true) => ['auditing', 'Sedang Audit'],
                        default => ['working', 'Sedang Bekerja'],
                    },
                    TaskStatus::Pending => $isProjectHalted
                        ? ['idle', 'Tidak Bekerja']
                        : ['waiting', 'Menunggu'],
                    TaskStatus::Passed => ['done', 'Selesai'],
                    TaskStatus::Failed => $isStoppedTask
                        ? ['stopped', 'Dihentikan']
                        : ['failed', 'Perlu Revisi'],
                    TaskStatus::Skipped => ['idle', 'Tidak Bekerja'],
                };

                $rawSummary = (string) ($task->output_summary ?: $task->title);

                if ($task->status === TaskStatus::Passed && $openFindings->isNotEmpty()) {
                    $ownerOpenCount = $openFindings->filter(function ($f) use ($employee): bool {
                        $desc = (string) $f->description;
                        if (preg_match('/Penanggung Jawab:\s*([^\n\r]+)/i', $desc, $m)) {
                            return (bool) preg_match('/\b'.preg_quote($employee->name, '/').'\b/i', $m[1]);
                        }

                        return (bool) preg_match('/\b'.preg_quote($employee->name, '/').'\b/i', $desc);
                    })->count();
                    if ($ownerOpenCount > 0) {
                        $statusKey = 'failed';
                        $statusLabel = 'Perlu Revisi';
                        $rawSummary = "Menunggu perbaikan {$ownerOpenCount} temuan audit terbuka";
                    } elseif (
                        ($employee->slug === 'security' && $openFindings->contains(fn ($f): bool => (bool) preg_match('/\[(?:AUD|SEC)-/i', (string) $f->title)))
                        || ($employee->slug === 'qa' && $openFindings->contains(fn ($f): bool => (bool) preg_match('/\[(?:QA|UI)-/i', (string) $f->title)))
                    ) {
                        $statusKey = 'waiting';
                        $statusLabel = 'Menunggu Perbaikan';
                    }
                }

                if (str_contains($rawSummary, 'exceeded the timeout') || strlen($rawSummary) > 220) {
                    $rawSummary = AgyRunnerService::sanitizeErrorMessage($rawSummary);
                }

                $currentActivity = $task->status === TaskStatus::Running && isset($ndjsonHint['activity'])
                    ? $ndjsonHint['activity']
                    : $rawSummary;
            }

            return [
                'id' => $employee->id,
                'slug' => $employee->slug,
                'name' => $employee->name,
                'title' => $employee->title,
                'status' => $statusKey,
                'status_label' => $statusLabel,
                'activity' => $currentActivity,
                'current_file' => $currentFile,
                'account_name' => $accountName,
                'is_active' => $employee->is_active,
            ];
        })->values();

        $taskStatusBySlug = $tasksBySlug
            ->map(fn (?ProjectTask $task): string => $task?->status?->value ?? 'skipped')
            ->all();

        $realLogs = $this->mergeRealAndNdjsonLogs($activeProject, $ndjsonStream['logs'], $taskStatusBySlug);

        $completedCount = $employeeStates->where('status', 'done')->count();
        $runningCount = $employeeStates->whereIn('status', ['working', 'reviewing', 'auditing'])->count();
        $nonSkipped = $activeProject !== null
            ? max(1, $activeProject->tasks->where('status', '!=', TaskStatus::Skipped)->count())
            : max(1, $employeeStates->count());

        $progressPercent = $activeProject !== null
            ? (int) min(100, round((($activeProject->tasks->where('status', TaskStatus::Passed)->count() + ($runningCount * 0.35)) / $nonSkipped) * 100))
            : 0;

        if ($activeProject !== null && in_array($activeProject->status, [ProjectStatus::NeedsRevision, ProjectStatus::Failed], true)) {
            $progressPercent = min(95, $progressPercent);
        }

        $hasActiveProjectTasks = $activeProject !== null
            && $activeProject->tasks->contains(fn (ProjectTask $t): bool => in_array($t->status, [TaskStatus::Pending, TaskStatus::Running], true));

        $actionMode = 'none';
        if ($activeProject !== null) {
            if ($activeProject->status === ProjectStatus::Failed || ($activeProject->status === ProjectStatus::NeedsRevision && ! $hasActiveProjectTasks)) {
                $actionMode = 'resume';
            } elseif (
                in_array($activeProject->status, [
                    ProjectStatus::Queued,
                    ProjectStatus::Planning,
                    ProjectStatus::Designing,
                    ProjectStatus::Building,
                    ProjectStatus::Auditing,
                    ProjectStatus::NeedsRevision,
                ], true)
            ) {
                $actionMode = 'stop';
            }
        }

        $agyBinaryPath = app()->runningUnitTests()
            ? $this->runner->detectAgyBinary()
            : Cache::remember('kantor:agy-binary-path', 60, fn (): ?string => $this->runner->detectAgyBinary());
        $workerAlive = $this->isQueueWorkerAlive();

        $taskQueue = $activeProject !== null
            ? $activeProject->tasks->map(function (ProjectTask $t) use ($activeProject): array {
                $statusVal = $t->status->value;
                $statusLabel = match ($t->status) {
                    TaskStatus::Running => 'Sedang Jalan',
                    TaskStatus::Pending => 'Antre (Pending)',
                    TaskStatus::Passed => 'Selesai',
                    TaskStatus::Failed => 'Gagal / Revisi',
                    TaskStatus::Skipped => 'Dilewati',
                };

                return [
                    'id' => $t->id,
                    'employee_name' => $t->employee?->name ?? 'Tim',
                    'employee_slug' => $t->employee?->slug ?? 'system',
                    'stage' => $t->stage,
                    'status' => $statusVal,
                    'status_label' => $statusLabel,
                    'title' => $t->title,
                    'iteration' => (int) $t->iteration,
                    'can_skip' => $t->status === TaskStatus::Pending,
                    'can_retry' => in_array($t->status, [TaskStatus::Failed, TaskStatus::Skipped], true),
                    'skip_url' => route('projects.tasks.skip', [$activeProject, $t], false),
                    'retry_url' => route('projects.tasks.retry', [$activeProject, $t], false),
                ];
            })->values()->all()
            : [];

        $runningOnFloor = Project::query()
            ->where('floor', $activeFloor)
            ->whereIn('status', [
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ])
            ->latest('updated_at')
            ->first()
            ?? Project::query()
                ->where('floor', $activeFloor)
                ->where('status', ProjectStatus::Queued->value)
                ->orderBy('id')
                ->first();

        $aiModelSettingsService = app(AiModelSettingsService::class);
        $aiSettings = $aiModelSettingsService->get();
        $aiModelCatalog = $lightweight ? [] : $aiModelSettingsService->catalog();

        $summarySource = $lightweight
            ? Project::query()
                ->where('floor', $activeFloor)
                ->select(['id', 'name', 'floor', 'status', 'updated_at'])
                ->withCount([
                    'tasks',
                    'tasks as passed_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Passed),
                ])
                ->latest('updated_at')
                ->limit(24)
                ->get()
            : $recentProjects;

        $projectsSummary = $summarySource->map(function (Project $proj) use ($activeProject, $progressPercent): array {
            $total = max(1, (int) ($proj->tasks_count ?? 0));
            $done = (int) ($proj->passed_tasks_count ?? 0);
            $pct = ($activeProject !== null && $activeProject->id === $proj->id)
                ? $progressPercent
                : (int) round(($done / $total) * 100);

            return [
                'id' => $proj->id,
                'name' => $proj->name,
                'status' => $proj->status->value,
                'status_label' => $proj->status->labelForFloor((int) $proj->floor),
                'progress' => $pct,
            ];
        })->values()->all();

        $latestLogId = $realLogs[0]['id'] ?? ($activeProject?->logs->first()?->id ?? 0);
        $activeTaskStatusSig = collect($taskQueue)
            ->map(fn (array $t): string => "{$t['id']}:{$t['status']}:{$t['iteration']}")
            ->implode('|');
        $stateHash = md5(implode('::', [
            (string) $latestLogId,
            (string) count($realLogs),
            $activeTaskStatusSig,
            (string) ($activeProject?->id ?? 0),
            (string) ($activeProject?->status?->value ?? 'none'),
            (string) $actionMode,
            (string) $progressPercent,
            $workerAlive ? '1' : '0',
        ]));

        $officePayload = [
            'state_hash' => $stateHash,
            'owner_name' => $ownerName,
            'brand_settings' => $brandSettings,
            'floor' => $activeFloor,
            'today_ugc_count' => $todayUgcCount,
            'floor2_settings' => $floor2Settings,
            'projects_summary' => $projectsSummary,
            'live_state_url' => route('office.live-state', array_filter([
                'floor' => $activeFloor,
                'project' => $activeProject?->id,
            ])),
            'running_project' => $runningOnFloor !== null ? [
                'id' => $runningOnFloor->id,
                'name' => $runningOnFloor->name,
                'live_state_url' => route('office.live-state', [
                    'floor' => $activeFloor,
                    'project' => $runningOnFloor->id,
                ]),
                'dashboard_url' => route('dashboard', [
                    'floor' => $activeFloor,
                    'project' => $runningOnFloor->id,
                ]),
            ] : null,
            'agy_installed' => $agyBinaryPath !== null,
            'agy_model' => $aiSettings['model'],
            'agy_model_label' => $aiSettings['model_label'],
            'worker_alive' => $workerAlive,
            'has_active_project' => $activeProject !== null,
            'progress_percent' => $progressPercent,
            'task_queue' => $taskQueue,
            'active_project' => $activeProject !== null ? [
                'id' => $activeProject->id,
                'floor' => $activeProject->floor,
                'name' => $activeProject->name,
                'workspace_path' => $activeProject->workspace_path,
                'status' => $activeProject->status->value,
                'status_label' => $activeProject->status->labelForFloor((int) $activeProject->floor),
                'current_stage' => $activeProject->current_stage,
                'revision_count' => $activeProject->revision_count,
                'action_mode' => $actionMode,
                'complete_url' => route('projects.complete', $activeProject),
                'resume_url' => route('projects.resume', $activeProject),
                'stop_url' => route('projects.stop', $activeProject),
            ] : null,
            'accounts' => $accounts->map(fn (AiAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'priority' => $account->priority,
                'status' => $account->status->value,
                'status_label' => $account->status->label(),
                'is_healthy' => $account->isHealthy(),
            ])->values(),
            'employees' => $employeeStates,
            'logs' => $realLogs,
        ];

        return [
            'accounts' => $accounts,
            'employees' => $employees,
            'employeeStates' => $employeeStates,
            'activeFloor' => $activeFloor,
            'floor2Settings' => $floor2Settings,
            'todayUgcCount' => $todayUgcCount,
            'activeProject' => $activeProject,
            'recentProjects' => $recentProjects,
            'progressPercent' => $progressPercent,
            'agyBinaryPath' => $agyBinaryPath,
            'workerAlive' => $workerAlive,
            'ownerName' => $ownerName,
            'brandSettings' => $brandSettings,
            'accountQuotas' => $lightweight ? [] : app(AccountQuotaService::class)->cachedAll(),
            'aiSettings' => $aiSettings,
            'aiModelCatalog' => $aiModelCatalog,
            'officePayload' => $officePayload,
        ];
    }

    private function isQueueWorkerAlive(): bool
    {
        if (app()->runningUnitTests() || config('kantor.driver') === 'mock') {
            return true;
        }

        return (bool) Cache::remember('kantor_worker_alive', 15, function (): bool {
            if (ProjectTask::query()->where('status', TaskStatus::Running)->exists()) {
                return true;
            }

            $activeLocks = array_merge(
                File::glob(storage_path('kantor-ai/pids/job-*.json')) ?: [],
                File::glob(storage_path('kantor-ai/jobs/job-*.json')) ?: [],
            );
            foreach ($activeLocks as $lockFile) {
                if (@filemtime($lockFile) >= (time() - 600)) {
                    return true;
                }
            }

            if (Schema::hasTable('jobs')) {
                if (DB::table('jobs')->whereNotNull('reserved_at')->exists()) {
                    return true;
                }
                $hasStuckUnreserved = DB::table('jobs')
                    ->whereNull('reserved_at')
                    ->where('available_at', '<=', now()->subMinutes(2)->timestamp)
                    ->exists();

                return ! $hasStuckUnreserved;
            }

            return true;
        });
    }

    /**
     * Parse live & historical `.ndjson` run logs for detailed file-level status.
     *
     * @return array{logs: array<int, array<string, mixed>>, latest_by_slug: array<string, array{file_ref: ?string, activity: string}>}
     */
    private function extractNdjsonStream(Project $project): array
    {
        $entries = [];
        $latestBySlug = [];
        $workspacePath = (string) ($project->workspace_path ?? '');
        $runs = $project->tasks->flatMap(fn (ProjectTask $t) => $t->runs)->sortBy('id');
        $latestRunId = $runs->last()?->id;

        /** @var TaskRun $run */
        foreach ($runs as $run) {
            $logPath = $run->log_path ?: storage_path("kantor-ai/logs/run-{$run->id}.ndjson");
            if (! is_string($logPath) || $logPath === '' || ! File::exists($logPath)) {
                continue;
            }

            $task = $project->tasks->firstWhere('id', $run->project_task_id);
            $emp = $task?->employee;
            $slug = $emp?->slug ?? 'system';
            $empName = $emp?->name ?? 'Sistem';
            $roleTitle = $emp?->title ?? 'Worker AI';
            $accountName = $run->account?->name ?? 'Akun Pro 1';

            $runIsRunning = $run->id === $latestRunId
                && $run->status === RunStatus::Running
                && $task?->status === TaskStatus::Running;
            $logMtime = (int) (@filemtime($logPath) ?: 0);
            $logSize = (int) (@filesize($logPath) ?: 0);
            $ndjsonCacheKey = "kantor:ndjson:v1:{$run->id}:{$logMtime}:{$logSize}:".($runIsRunning ? '1' : '0').':'.($task?->status?->value ?? '');
            if (! app()->runningUnitTests() && Cache::has($ndjsonCacheKey)) {
                $cachedRun = Cache::get($ndjsonCacheKey);
                if (is_array($cachedRun)) {
                    foreach ($cachedRun['entries'] ?? [] as $stepItem) {
                        $entries[] = $stepItem;
                    }
                    if (isset($cachedRun['latest']) && is_array($cachedRun['latest'])) {
                        $latestBySlug[$slug] = $cachedRun['latest'];
                    }

                    continue;
                }
            }

            if ($logSize > 524_288) {
                $fh = @fopen($logPath, 'rb');
                $lines = [];
                if (is_resource($fh)) {
                    @fseek($fh, max(0, $logSize - 393_216));
                    @fgets($fh); // discard partial first line
                    $tailChunk = (string) stream_get_contents($fh);
                    @fclose($fh);
                    $lines = preg_split('/\r\n|\r|\n/', $tailChunk, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                }
            } else {
                $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            }
            if (! is_array($lines)) {
                continue;
            }
            $baseTime = ($run->started_at ?? Carbon::createFromTimestamp(@filemtime($logPath) ?: time()))
                ->copy()
                ->setTimezone('Asia/Jakarta');
            $elapsedSec = 0.0;

            $stepsByIndex = [];
            $agentTextByIndex = [];
            $hasResultEvent = false;
            foreach ($lines as $idx => $rawLine) {
                $decoded = json_decode($rawLine, true);
                if (! is_array($decoded)) {
                    continue;
                }
                if (($decoded['event'] ?? '') === 'result') {
                    $hasResultEvent = true;

                    continue;
                }
                if (($decoded['event'] ?? '') !== 'step_update') {
                    continue;
                }
                $su = $decoded['step_update'] ?? null;
                if (! is_array($su)) {
                    continue;
                }

                $suStepType = (string) ($su['step_type'] ?? '');
                $stepIndex = (string) ($su['step_index'] ?? $idx);
                $state = strtoupper((string) ($su['state'] ?? 'ACTIVE'));
                $duration = isset($su['duration_seconds']) ? (float) $su['duration_seconds'] : null;

                if ($suStepType === 'agent_response') {
                    if (isset($su['text_delta']) && is_string($su['text_delta'])) {
                        $agentTextByIndex[$stepIndex] = ($agentTextByIndex[$stepIndex] ?? '').$su['text_delta'];
                    }
                    if ($duration !== null && $duration > 0) {
                        $elapsedSec += $duration;
                    }
                    if ($state === 'DONE') {
                        $chatBody = self::extractConciseAgentChat((string) ($agentTextByIndex[$stepIndex] ?? ''));
                        if ($chatBody !== null) {
                            $stepTime = $baseTime->copy()->addSeconds((int) round($elapsedSec));
                            if ($run->finished_at !== null) {
                                $fin = $run->finished_at->copy()->setTimezone('Asia/Jakarta');
                                if ($stepTime->gt($fin)) {
                                    $stepTime = $fin;
                                }
                            }
                            $stepsByIndex["chat-{$stepIndex}"] = [
                                'step_seq' => $idx,
                                'tool_name' => 'agent_response',
                                'is_chat' => true,
                                'sort_ts' => ($stepTime->timestamp * 10000) + $idx,
                                'time' => $stepTime->format('H:i:s').' WIB',
                                'employee_slug' => $slug,
                                'employee_name' => $empName,
                                'role_title' => $roleTitle,
                                'status' => 'info',
                                'work_state' => 'chat',
                                'is_rendering' => false,
                                'account' => $accountName,
                                'file_ref' => null,
                                'progress' => null,
                                'message' => $chatBody,
                                'chat_message' => $chatBody,
                                'summary' => Str::limit($chatBody, 85),
                            ];
                        }
                    }

                    continue;
                }

                if ($suStepType !== 'tool') {
                    continue;
                }

                // Older checklist updates never keep running across subsequent tool steps
                foreach ($stepsByIndex as $prevKey => $prevItem) {
                    if (($prevItem['tool_name'] ?? '') === 'update_steps' && ($prevItem['work_state'] ?? '') === 'active') {
                        $stepsByIndex[$prevKey]['work_state'] = 'done';
                        $stepsByIndex[$prevKey]['status'] = 'success';
                    }
                }

                $toolInfo = is_array($su['tool_info'] ?? null) ? $su['tool_info'] : [];
                $toolName = (string) ($su['tool_name'] ?? $toolInfo['name'] ?? 'tool');
                $params = is_array($toolInfo['parameters'] ?? null) ? $toolInfo['parameters'] : [];
                $state = strtoupper((string) ($su['state'] ?? 'ACTIVE'));
                $duration = isset($su['duration_seconds']) ? (float) $su['duration_seconds'] : null;
                $stepIndex = (string) ($su['step_index'] ?? $idx);

                if ($duration !== null && $duration > 0) {
                    $elapsedSec += $duration;
                } else {
                    $elapsedSec += 1.2;
                }

                $described = AgyRunnerService::describeToolStep(
                    toolName: $toolName,
                    args: $params,
                    state: $state,
                    workspacePath: $workspacePath,
                    durationSeconds: $duration,
                );

                $workState = $described['work_state'];
                $level = $described['level'];

                // Ensure log state strictly matches actual run/task status
                if (! $runIsRunning && $workState === 'active') {
                    if ($task?->status === TaskStatus::Failed || $run->status === RunStatus::Failed) {
                        $workState = 'error';
                        $level = 'error';
                    } else {
                        $workState = 'done';
                        $level = 'success';
                    }
                }

                $stepTime = $baseTime->copy()->addSeconds((int) round($elapsedSec));
                if ($run->finished_at !== null) {
                    $fin = $run->finished_at->copy()->setTimezone('Asia/Jakarta');
                    if ($stepTime->gt($fin)) {
                        $stepTime = $fin;
                    }
                }

                $cmdText = strtolower((string) ($params['CommandLine'] ?? $params['Prompt'] ?? $described['message'] ?? ''));
                $stepProgress = null;
                if (preg_match('/Render frame (\d+)%/i', (string) ($toolInfo['output'] ?? ''), $pctM)) {
                    $stepProgress = min(99, max(5, (int) $pctM[1]));
                }
                $isHeavyWork = $workState === 'active' && (
                    in_array($toolName, ['invoke_subagent', 'generate_image'], true)
                    || (bool) preg_match('/render_remotion|render_ugc_video|image-generator|flutter build|flutter test|ffmpeg|edge-tts/i', $cmdText)
                );

                $chatText = self::formatToolAsTeamChat(
                    $toolName,
                    $described['work_state'],
                    $described['file_ref'],
                    $described['message'],
                    $params,
                );

                $stepsByIndex[$stepIndex] = [
                    'step_seq' => $idx,
                    'tool_name' => $toolName,
                    'is_chat' => false,
                    'sort_ts' => ($stepTime->timestamp * 10000) + $idx,
                    'time' => $stepTime->format('H:i:s').' WIB',
                    'employee_slug' => $slug,
                    'employee_name' => $empName,
                    'role_title' => $roleTitle,
                    'status' => $level,
                    'work_state' => $workState,
                    'is_rendering' => $isHeavyWork,
                    'account' => $accountName,
                    'file_ref' => $described['file_ref'],
                    'progress' => $stepProgress,
                    'message' => $described['message'],
                    'chat_message' => $chatText,
                    'summary' => $described['summary'],
                ];
            }

            $runEntries = [];
            $runLatest = null;
            foreach ($stepsByIndex as $stepItem) {
                if (($hasResultEvent || ! $runIsRunning) && $stepItem['work_state'] === 'active') {
                    $stepItem['work_state'] = ($task?->status === TaskStatus::Failed || $run->status === RunStatus::Failed) ? 'error' : 'done';
                    $stepItem['status'] = $stepItem['work_state'] === 'error' ? 'error' : 'success';
                    $stepItem['is_rendering'] = false;
                }
                $entries[] = $stepItem;
                $runEntries[] = $stepItem;
                if ($stepItem['file_ref'] !== null || $stepItem['work_state'] === 'active') {
                    $runLatest = [
                        'file_ref' => $stepItem['file_ref'],
                        'activity' => $stepItem['summary'],
                    ];
                    $latestBySlug[$slug] = $runLatest;
                }
            }
            if (! app()->runningUnitTests()) {
                Cache::put($ndjsonCacheKey, ['entries' => $runEntries, 'latest' => $runLatest], $runIsRunning ? 30 : 1800);
            }
        }

        return [
            'logs' => $entries,
            'latest_by_slug' => $latestBySlug,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $ndjsonLogs
     * @param  array<string, string>  $taskStatusBySlug
     * @return array<int, array<string, mixed>>
     */
    private function mergeRealAndNdjsonLogs(?Project $project, array $ndjsonLogs, array $taskStatusBySlug): array
    {
        if ($project === null) {
            return [];
        }

        $combined = [];
        $seenKeys = [];
        $ndjsonEmployees = [];

        foreach ($ndjsonLogs as $item) {
            $dedup = $item['employee_slug'].'|'.$item['message'];
            $seenKeys[$dedup] = true;
            $ndjsonEmployees[$item['employee_slug']] = true;
            $combined[] = [
                'id' => 'ndjson-'.$item['sort_ts'],
                'sort_ts' => $item['sort_ts'],
                'time' => $item['time'],
                'employee_slug' => $item['employee_slug'],
                'employee_name' => $item['employee_name'],
                'role_title' => $item['role_title'],
                'status' => $item['status'],
                'work_state' => $item['work_state'],
                'is_chat' => $item['is_chat'] ?? false,
                'tool_name' => $item['tool_name'] ?? null,
                'is_rendering' => $item['is_rendering'] ?? false,
                'account' => $item['account'],
                'file_ref' => $item['file_ref'],
                'progress' => $item['progress'],
                'message' => $item['message'],
                'chat_message' => $item['chat_message'] ?? $item['message'],
            ];
        }

        $latestTaskLogIdBySlug = [];
        foreach ($project->logs as $log) {
            if (! isset($latestTaskLogIdBySlug[$log->employee_slug])) {
                $latestTaskLogIdBySlug[$log->employee_slug] = $log->id;
            }
        }

        foreach ($project->logs as $log) {
            $cleanMessage = (string) $log->message;
            $maxMsgLen = $log->employee_slug === 'owner' ? 450 : 220;
            if (str_contains($cleanMessage, 'exceeded the timeout') || strlen($cleanMessage) > $maxMsgLen + 40) {
                $cleanMessage = Str::limit(AgyRunnerService::sanitizeErrorMessage($cleanMessage), $maxMsgLen);
            }

            $dedup = $log->employee_slug.'|'.$cleanMessage;
            if (isset($seenKeys[$dedup])) {
                continue;
            }

            $empTaskStatus = $taskStatusBySlug[$log->employee_slug] ?? null;
            $isEmployeeRunning = $empTaskStatus === TaskStatus::Running->value;
            $isLatestDbLogForSlug = ($latestTaskLogIdBySlug[$log->employee_slug] ?? null) === $log->id;
            $hasNdjsonForSlug = isset($ndjsonEmployees[$log->employee_slug]);

            if (
                $hasNdjsonForSlug && in_array($cleanMessage, [
                    'Membaca file',
                    'Selesai membaca file',
                    'Menulis file',
                    'Selesai menulis file',
                    'Mengedit file',
                    'Selesai mengedit file',
                    'Menelusuri berkas',
                    'Selesai menelusuri berkas',
                    'Menjalankan perintah',
                    'Selesai menjalankan perintah',
                ], true)
            ) {
                continue;
            }

            $isStoppedMsg = str_contains(strtolower($cleanMessage), 'dihentikan');
            $workState = $log->employee_slug === 'owner'
                ? 'command'
                : ($isStoppedMsg ? 'stopped' : match ($log->level) {
                    'success' => 'done',
                    'error', 'warning' => 'error',
                    default => ($isEmployeeRunning && $isLatestDbLogForSlug && ! $hasNdjsonForSlug && (
                        str_starts_with($cleanMessage, 'Menulis file')
                        || str_starts_with($cleanMessage, 'Mengedit file')
                        || str_starts_with($cleanMessage, 'Membaca file')
                        || str_starts_with($cleanMessage, 'Menjalankan perintah')
                        || str_starts_with($cleanMessage, 'Memanggil subagent')
                        || str_starts_with($cleanMessage, 'Membuat gambar')
                        || str_starts_with($cleanMessage, 'Tahap kerja:')
                        || str_starts_with($cleanMessage, 'Memulai ')
                    ))
                        ? 'active'
                        : (($isEmployeeRunning || $empTaskStatus === TaskStatus::Passed->value) ? 'done' : 'info'),
                });

            $wibTime = ($log->created_at ?? now())->copy()->setTimezone('Asia/Jakarta');
            $ts = ($wibTime->timestamp * 10000) + $log->id;
            $combined[] = [
                'id' => $log->id,
                'sort_ts' => $ts,
                'time' => $wibTime->format('H:i:s').' WIB',
                'employee_slug' => $log->employee_slug,
                'employee_name' => $log->employee_name,
                'role_title' => $log->role_title,
                'status' => $log->level,
                'work_state' => $workState,
                'is_chat' => $log->employee_slug === 'owner',
                'tool_name' => null,
                'account' => $log->account_name,
                'file_ref' => $log->file_ref,
                'progress' => $log->progress,
                'message' => $cleanMessage,
                'chat_message' => self::humanizeRawLogMessage($cleanMessage, $log->file_ref),
            ];
        }

        foreach ($combined as &$entry) {
            $slug = (string) ($entry['employee_slug'] ?? '');
            if ($entry['work_state'] === 'active' && ($taskStatusBySlug[$slug] ?? null) !== TaskStatus::Running->value) {
                $entry['work_state'] = ($taskStatusBySlug[$slug] ?? null) === TaskStatus::Failed->value ? 'error' : 'done';
                $entry['status'] = $entry['work_state'] === 'error' ? 'error' : 'success';
                $entry['is_rendering'] = false;
            }
        }
        unset($entry);

        usort($combined, function (array $a, array $b): int {
            // Keep currently active operations pinned first, then chronological newest first
            $aActive = $a['work_state'] === 'active' ? 1 : 0;
            $bActive = $b['work_state'] === 'active' ? 1 : 0;
            if ($aActive !== $bActive) {
                return $bActive <=> $aActive;
            }

            return $b['sort_ts'] <=> $a['sort_ts'];
        });

        // Retain recent history per employee so busy engineers never hide earlier stages (Iyan, Winda, Adi, Ikram)
        $perEmployee = [];
        $balanced = [];
        foreach ($combined as $entry) {
            $slug = (string) ($entry['employee_slug'] ?? 'system');
            $perEmployee[$slug] = ($perEmployee[$slug] ?? 0) + 1;
            if ($perEmployee[$slug] <= 30) {
                $balanced[] = $entry;
            }
        }

        return $balanced;
    }

    private static function extractConciseAgentChat(string $rawText): ?string
    {
        $text = trim($rawText);
        if (strlen($text) < 20) {
            return null;
        }

        // Remove code blocks, file:// markdown links, and headings so chat bubbles read cleanly like Slack/Discord
        $text = (string) preg_replace('/```[\s\S]*?```/', ' ', $text);
        $text = (string) preg_replace('/\[([^\]]+)\]\(file:\/\/[^)]+\)/', '$1', $text);
        $text = (string) preg_replace('/^#{1,6}\s*/m', '', $text);
        $text = (string) preg_replace('/[*_`>]+/', '', $text);
        $text = trim((string) preg_replace('/\s+/', ' ', $text));

        if (strlen($text) < 18) {
            return null;
        }

        return Str::limit($text, 240);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private static function formatToolAsTeamChat(
        string $toolName,
        string $workState,
        ?string $fileRef,
        string $fallbackMessage,
        array $params
    ): string {
        $done = $workState === 'done';
        $err = $workState === 'error';

        if ($toolName === 'update_steps' && is_array($params['steps'] ?? null)) {
            $active = collect($params['steps'])
                ->filter(fn ($s): bool => is_array($s) && ($s['status'] ?? '') === 'in_progress')
                ->pluck('title')
                ->filter()
                ->implode(', ');

            return $active !== '' ? "Fokus ngerjain sekarang: {$active}." : 'Checklist kerja baru aja di-update.';
        }

        if ($toolName === 'write_file' || $toolName === 'write_to_file') {
            $f = $fileRef ?: 'file baru';

            return $done ? "Sudah beres bikin {$f}." : ($err ? "Ada kendala pas nulis {$f}." : "Lagi nulis {$f}...");
        }

        if ($toolName === 'edit_file' || $toolName === 'replace_file_content' || $toolName === 'multi_replace_file_content') {
            $f = $fileRef ?: 'kode proyek';

            return $done ? "Sudah dirapiin bagian {$f}." : ($err ? "Ada error pas ngubah {$f}." : "Lagi ngedit {$f}...");
        }

        if ($toolName === 'run_command') {
            $cmd = strtolower((string) ($params['CommandLine'] ?? $params['command'] ?? ''));
            $summary = trim((string) ($params['toolSummary'] ?? ''));
            if (str_contains($cmd, 'audit_security')) {
                return $done ? 'Cek celah keamanan & konfigurasi server selesai — aman.' : 'Lagi ngecek keamanan kode & konfigurasi server...';
            }
            if (str_contains($cmd, 'audit_mobile')) {
                return $done ? 'Audit aplikasi mobile & responsivitas layar selesai.' : 'Lagi ngecek tampilan & struktur aplikasi mobile...';
            }
            if (str_contains($cmd, 'audit_ui')) {
                return $done ? 'Audit visual tampilan Desktop & HP selesai dicek.' : 'Lagi ngecek tampilan Desktop & HP di browser.';
            }
            if (str_contains($cmd, 'npm run build') || str_contains($cmd, 'vite build')) {
                return $done ? 'Build tampilan frontend sudah beres.' : 'Lagi build CSS & JS produksi.';
            }
            if (
                str_contains($cmd, 'artisan test')
                || str_contains($cmd, 'phpunit')
                || str_contains($cmd, 'flutter test')
                || str_contains($cmd, 'npm test')
                || str_contains($cmd, 'vitest')
                || str_contains($cmd, 'jest')
                || str_contains($cmd, 'pytest')
            ) {
                return $done ? 'Semua automated test sudah selesai dijalankan.' : 'Lagi jalanin test suite buat mastiin nggak ada error.';
            }
            if (preg_match('/^\s*(ls|grep|rg|sed|head|tail|find|wc|cat)\b/', $cmd) === 1) {
                return $done ? 'Udah ngecek struktur berkas terkait di workspace.' : 'Lagi ngecek struktur berkas & kode yang ada...';
            }
            if (str_contains($cmd, 'fetch_product_assets')) {
                return $done ? 'Foto & aset produk sudah berhasil diunduh dan diverifikasi.' : 'Lagi ambil & verifikasi foto produk asli...';
            }
            if (
                str_contains($cmd, 'yt-dlp')
                || str_contains($cmd, 'wikimedia')
                || str_contains($cmd, 'docs/media')
                || str_contains($cmd, 'media/raw')
                || str_contains($cmd, 'media/clips')
                || str_contains($cmd, 'fetch_media')
                || str_contains($cmd, 'download_media')
                || (str_contains($cmd, 'curl') && (str_contains($cmd, '.jpg') || str_contains($cmd, '.png') || str_contains($cmd, '.mp4') || str_contains($cmd, '.webm') || str_contains($cmd, 'commons')))
            ) {
                return $done ? 'Footage & foto arsip asli sudah berhasil diunduh dan diverifikasi.' : 'Lagi mencari & mengunduh footage/foto asli...';
            }
            if (str_contains($cmd, 'build_audio') || str_contains($cmd, 'elevenlabs')) {
                return $done ? 'Generate suara narasi ElevenLabs & mixing BGM sudah beres.' : 'Lagi generate suara narasi ElevenLabs & mixing BGM...';
            }
            if (str_contains($cmd, 'build_thumbnail')) {
                return $done ? 'Thumbnail YouTube 16:9 sudah selesai dibuat.' : 'Lagi merancang & render thumbnail YouTube 16:9...';
            }
            if (str_contains($cmd, 'verify_video_qc')) {
                return $done ? 'QC sinkronisasi video, audio, dan frame selesai dicek.' : 'Lagi cek kualitas frame & sinkronisasi suara video...';
            }
            if (str_contains($cmd, '--audio-only')) {
                return $done ? 'Generate suara narasi & timing subtitle sudah beres.' : 'Lagi generate suara narasi & timing subtitle...';
            }
            if (str_contains($cmd, 'render_ugc') || str_contains($cmd, 'render_kantor') || str_contains($cmd, 'ffmpeg') || str_contains($cmd, 'remotion')) {
                return $done ? 'Render video & mastering audio sudah beres.' : 'Lagi render video & mastering audio...';
            }
            if ($summary !== '') {
                return $done ? "Sudah selesai: {$summary}." : "Lagi ngerjain: {$summary}...";
            }

            return self::humanizeRawLogMessage($fallbackMessage, $fileRef);
        }

        if ($toolName === 'search_web' || $toolName === 'google_web_search' || $toolName === 'web_search') {
            return $done ? 'Selesai mencari referensi kasus & sumber footage asli di web.' : 'Lagi mencari referensi kasus & sumber footage asli di web...';
        }

        if ($toolName === 'manage_task') {
            return $done ? 'Cek progres sub-tugas selesai.' : 'Lagi mantau antrean sub-tugas...';
        }

        if ($toolName === 'invoke_subagent') {
            $role = (string) ($params['Role'] ?? 'spesialis');

            return $done ? "Tugas bantu dari {$role} sudah masuk." : "Minta bantuan {$role} buat ngecek/ngerjain aset.";
        }

        return self::humanizeRawLogMessage($fallbackMessage, $fileRef);
    }

    private static function humanizeRawLogMessage(string $raw, ?string $fileRef = null): string
    {
        $lower = strtolower($raw);
        if (str_starts_with($raw, 'Selesai menjalankan perintah') || str_starts_with($raw, 'Menjalankan perintah')) {
            $done = str_starts_with($raw, 'Selesai');
            $dur = '';
            if (preg_match('/\(\d+(?:\.\d+)?\s*dtk\)/i', $raw, $m) === 1) {
                $dur = ' '.$m[0];
            }
            if (str_contains($lower, 'audit_security')) {
                return ($done ? 'Cek celah keamanan kode & server selesai' : 'Lagi ngecek celah keamanan kode').$dur.'.';
            }
            if (str_contains($lower, 'audit_ui')) {
                return ($done ? 'Audit visual tampilan Desktop & HP selesai' : 'Lagi ngecek tampilan visual di browser').$dur.'.';
            }
            if (str_contains($lower, 'audit_mobile')) {
                return ($done ? 'Audit aplikasi mobile selesai dicek' : 'Lagi ngecek tampilan aplikasi mobile').$dur.'.';
            }
            if (str_contains($lower, 'npm test') || str_contains($lower, 'artisan test') || str_contains($lower, 'phpunit') || str_contains($lower, 'flutter test')) {
                return ($done ? 'Automated test suite selesai dijalankan' : 'Lagi jalanin automated test suite').$dur.'.';
            }
            if (str_contains($lower, 'npm run build') || str_contains($lower, 'vite')) {
                return ($done ? 'Build aset frontend produksi selesai' : 'Lagi build aset frontend produksi').$dur.'.';
            }
            if (str_contains($lower, 'fetch_product_assets')) {
                return ($done ? 'Pengambilan & verifikasi foto produk selesai' : 'Lagi mengunduh foto produk').$dur.'.';
            }
            if (str_contains($lower, 'yt-dlp') || str_contains($lower, 'wikimedia') || str_contains($lower, 'docs/media') || str_contains($lower, 'media/raw') || str_contains($lower, 'media/clips')) {
                return ($done ? 'Pencarian & unduh footage/foto arsip asli selesai' : 'Lagi mencari & mengunduh footage/foto asli').$dur.'.';
            }
            if (str_contains($lower, 'build_audio') || str_contains($lower, 'elevenlabs')) {
                return ($done ? 'Generate suara narasi ElevenLabs & BGM selesai' : 'Lagi generate suara narasi ElevenLabs & BGM').$dur.'.';
            }
            if (str_contains($lower, 'build_thumbnail')) {
                return ($done ? 'Pembuatan thumbnail YouTube 16:9 selesai' : 'Lagi membuat thumbnail YouTube 16:9').$dur.'.';
            }
            if (str_contains($lower, 'render_') || str_contains($lower, 'ffmpeg')) {
                return ($done ? 'Proses render video & audio selesai' : 'Lagi proses render video & audio').$dur.'.';
            }
            if (preg_match('/\b(ls|grep|sed|head|tail|find|wc)\b/', $lower) === 1) {
                return ($done ? 'Pengecekan isi kode & berkas workspace selesai' : 'Lagi mengecek isi kode & berkas workspace').$dur.'.';
            }

            return ($done ? 'Pengecekan & eksekusi skrip teknis selesai' : 'Lagi menjalankan skrip teknis proyek').$dur.'.';
        }

        if (str_starts_with($raw, 'Menjalankan tool')) {
            return 'Sinkronisasi progres tugas tim selesai.';
        }

        return $raw;
    }
}
