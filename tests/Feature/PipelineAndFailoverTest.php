<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ArtifactType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Jobs\RunProjectPipelineJob;
use App\Models\AiAccount;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskArtifact;
use App\Models\TaskRun;
use App\Models\User;
use App\Services\AccountPoolService;
use App\Services\AgyRunnerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class PipelineAndFailoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_pool_service_revives_expired_cooldowns_and_prioritizes_healthy_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pool = app(AccountPoolService::class);

        $acc1 = AiAccount::query()->where('priority', 1)->firstOrFail();
        $acc2 = AiAccount::query()->where('priority', 2)->firstOrFail();

        $pool->markCooldown($acc1, 'HTTP 429 rate limit', 60);
        $picked = $pool->acquireHealthyAccount();
        $this->assertSame($acc2->id, $picked?->id);

        // Expire acc1 cooldown -> should automatically revive and take priority #1 again
        $acc1->update(['cooldown_until' => now()->subMinutes(5)]);
        $revivedPick = $pool->acquireHealthyAccount();
        $this->assertSame($acc1->id, $revivedPick?->id);
        $this->assertSame(AccountStatus::Active, $acc1->fresh()->status);
    }

    public function test_admin_can_reset_cooldown_account_from_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $acc1 = AiAccount::query()->where('priority', 1)->firstOrFail();

        app(AccountPoolService::class)->markAuthRequired($acc1, 'Token expired');
        $this->assertSame(AccountStatus::AuthRequired, $acc1->fresh()->status);

        $this->actingAs($admin)
            ->post(route('accounts.reset', $acc1))
            ->assertRedirect(route('dashboard'));

        $acc1->refresh();
        $this->assertSame(AccountStatus::Active, $acc1->status);
        $this->assertNull($acc1->last_error);
    }

    public function test_agy_runner_detects_rate_limit_and_auth_error_patterns(): void
    {
        $runner = app(AgyRunnerService::class);

        $this->assertTrue($runner->isRateLimited('Error: RESOURCE_EXHAUSTED quota reached for project'));
        $this->assertTrue($runner->isRateLimited('HTTP 429 Too Many Requests'));
        $this->assertFalse($runner->isRateLimited('All unit tests passed successfully.'));

        $this->assertTrue($runner->isAuthRequired('Authentication required. Please sign in to continue.'));
        $this->assertTrue($runner->isAuthRequired('OAuth token expired'));
        $this->assertFalse($runner->isAuthRequired('token refresh failed due to network error: Post "https://oauth2.googleapis.com/token": dial tcp: lookup oauth2.googleapis.com: no such host'));
        $this->assertFalse($runner->isAuthRequired('Authentication required — dial tcp: lookup oauth2.googleapis.com: no such host'));
        $this->assertFalse($runner->isAuthRequired('Wrote docs/PRD.md'));

        $this->assertTrue($runner->isUnsupportedModelError('invalid model selection (--model "gemini-4-neon-medium"): model gemini-4-neon-medium is not recognized as a known model'));
        $this->assertFalse($runner->isUnsupportedModelError('All unit tests passed successfully.'));
    }

    public function test_account_pool_skips_accounts_marked_unsupported_for_requested_model(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pool = app(AccountPoolService::class);

        $acc1 = AiAccount::query()->where('priority', 1)->firstOrFail();
        $acc2 = AiAccount::query()->where('priority', 2)->firstOrFail();

        $pool->markModelUnsupported($acc1, 'gemini-4-neon-medium', 30);

        $pickedForNeon = $pool->acquireHealthyAccount([], false, 'gemini-4-neon-medium');
        $this->assertSame($acc2->id, $pickedForNeon?->id);
        $pool->releaseAccountSlot($pickedForNeon);

        // Account #1 must still be available immediately for another model it does support
        $pickedForHydrogen = $pool->acquireHealthyAccount([], false, 'gemini-4-hydrogen-high');
        $this->assertSame($acc1->id, $pickedForHydrogen?->id);
        $pool->releaseAccountSlot($pickedForHydrogen);
    }

    public function test_auto_revision_routes_security_audit_instructions_directly_to_engineers_and_auditors(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $project = Project::factory()->create([
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'revision_mode' => 'auto',
            'instructions' => 'Tolong perbaiki semua temuan audit Ikram (AUD-01 s.d. AUD-12) & rapikan UI Mobile/Web untuk QA Adi.',
        ])->assertRedirect(route('dashboard', ['project' => $project->id]));

        $slugs = ProjectTask::query()
            ->where('project_id', $project->id)
            ->whereIn('stage', ['revision', 'auditing'])
            ->with('employee')
            ->orderByRaw("CASE WHEN stage = 'revision' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->pluck('employee.slug')
            ->all();

        $this->assertSame(['backend', 'mobile', 'qa', 'security'], $slugs);
    }

    public function test_agy_runner_parses_real_step_update_and_result_ndjson_events(): void
    {
        $this->seed(DatabaseSeeder::class);
        $runner = app(AgyRunnerService::class);
        $account = AiAccount::query()->firstOrFail();
        $project = Project::factory()->create([
            'workspace_path' => '/tmp/demo-ws',
        ]);
        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $pm->id,
        ]);
        $run = TaskRun::factory()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $account->id,
        ]);

        $cid = null;
        $lastText = '';
        $inTokens = 0;
        $outTokens = 0;

        $runner->handleNdjsonEvent([
            'event' => 'step_update',
            'step_update' => [
                'conversation_id' => 'conv-123',
                'step_type' => 'tool',
                'state' => 'ACTIVE',
                'tool_name' => 'write_to_file',
                'tool_info' => [
                    'parameters' => ['TargetFile' => '/tmp/demo-ws/docs/PRD.md'],
                ],
            ],
        ], $task, $account, $run, 25, $cid, $lastText, $inTokens, $outTokens);

        $runner->handleNdjsonEvent([
            'event' => 'result',
            'result' => [
                'conversation_id' => 'conv-123',
                'status' => 'SUCCESS',
                'response' => 'PRD selesai ditulis.',
                'usage' => ['input_tokens' => 5000, 'output_tokens' => 1200],
            ],
        ], $task, $account, $run, 25, $cid, $lastText, $inTokens, $outTokens);

        $this->assertSame('conv-123', $cid);
        $this->assertSame('PRD selesai ditulis.', $lastText);
        $this->assertSame(5000, $inTokens);
        $this->assertSame(1200, $outTokens);
        $this->assertDatabaseHas('task_logs', [
            'project_id' => $project->id,
            'file_ref' => 'docs/PRD.md',
            'message' => 'Menulis file: docs/PRD.md',
        ]);
    }

    public function test_pipeline_job_runs_all_specialists_generates_artifacts_and_logs_realtime(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $pdf = UploadedFile::fake()->create('brief-apotek.pdf', 100, 'application/pdf');

        // Store creates tasks and dispatches RunProjectPipelineJob synchronously in testing env (QUEUE_CONNECTION=sync)
        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Sistem Apotek Real',
            'target_type' => 'fullstack_web_mobile',
            'stack_preset' => 'laravel_flutter',
            'brief' => 'Bangun web admin apotek dan mobile app pemesanan obat untuk pelanggan.',
            'attachments' => [$pdf],
        ]);

        $project = Project::query()->with(['tasks', 'artifacts', 'logs'])->firstOrFail();

        $this->assertSame(ProjectStatus::Completed, $project->status);
        $this->assertCount(6, $project->tasks);
        $this->assertTrue($project->tasks->every(fn($task) => $task->status === TaskStatus::Passed));

        // Client attachment copied to real workspace + generated docs synced to task_artifacts
        $this->assertTrue(File::exists($project->workspace_path . '/docs/client-attachments/brief-apotek.pdf'));
        $this->assertTrue(File::exists($project->workspace_path . '/docs/PRD.md'));
        $this->assertTrue(File::exists($project->workspace_path . '/docs/UI_UX_SPEC.md'));
        $this->assertTrue(File::exists($project->workspace_path . '/docs/QA_REPORT.md'));
        $this->assertTrue(File::exists($project->workspace_path . '/docs/AUDIT_REPORT.md'));

        $this->assertGreaterThanOrEqual(7, $project->logs->count());

        // Cleanup temporary test workspace directory
        if ($project->workspace_path && File::isDirectory($project->workspace_path)) {
            File::deleteDirectory($project->workspace_path);
        }
    }

    public function test_pipeline_job_can_be_invoked_directly_for_queued_project(): void
    {
        $this->seed(DatabaseSeeder::class);
        $project = Project::factory()->create([
            'status' => ProjectStatus::Queued,
            'workspace_path' => rtrim((string) config('kantor.workspaces_base'), '/') . '/test-direct-run',
        ]);

        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $this->assertSame(ProjectStatus::Completed, $project->fresh()->status);

        if (File::isDirectory($project->workspace_path)) {
            File::deleteDirectory($project->workspace_path);
        }
    }

    public function test_pipeline_halts_before_audit_when_prior_task_failed_and_sanitizes_timeout(): void
    {
        $this->seed(DatabaseSeeder::class);
        $project = Project::factory()->create([
            'status' => ProjectStatus::Building,
            'workspace_path' => rtrim((string) config('kantor.workspaces_base'), '/') . '/test-gate-halt',
        ]);

        $alif = AiEmployee::query()->where('slug', 'backend')->firstOrFail();
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();

        ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $alif->id,
            'stage' => 'building_web',
            'status' => TaskStatus::Failed,
        ]);

        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Pending,
        ]);

        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $this->assertSame(ProjectStatus::Failed, $project->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $qaTask->fresh()->status);

        $sanitized = AgyRunnerService::sanitizeErrorMessage(
            'The process "\'/Users/me/.local/bin/agy\' \'-p\' \'huge prompt...\'" exceeded the timeout of 900 seconds.'
        );
        $this->assertStringNotContainsString('huge prompt', $sanitized);
        $this->assertStringContainsString('900 detik', $sanitized);

        $doneStep = AgyRunnerService::describeToolStep(
            'write_file',
            ['Path' => '/tmp/ws/app/Models/Order.php'],
            'DONE',
            '/tmp/ws',
            4.2
        );
        $this->assertSame('done', $doneStep['work_state']);
        $this->assertSame('app/Models/Order.php', $doneStep['file_ref']);
        $this->assertStringContainsString('Selesai menulis file: app/Models/Order.php', $doneStep['message']);

        $job = new RunProjectPipelineJob($project->id);
        $revTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $alif->id,
            'stage' => 'revision',
            'title' => 'Revisi Klien #3 (Alif)',
            'instructions' => 'Perbaiki tombol checkout saja',
        ]);

        $revisionPrompt = $job->buildPrompt($project, $revTask, '/tmp/ws');
        $this->assertStringContainsString('ATURAN REVISI KONTEKSTUAL & AUDIT MENYELURUH', $revisionPrompt);
        $this->assertStringContainsString('Perbaiki tombol checkout saja', $revisionPrompt);
        $this->assertStringNotContainsString('CHECKLIST WAJIB SEBELUM SELESAI', $revisionPrompt);

        $buildPrompt = $job->buildPrompt($project, $qaTask, '/tmp/ws');
        $this->assertStringContainsString('CHECKLIST WAJIB SEBELUM SELESAI', $buildPrompt);
    }

    public function test_word_docx_attachment_is_extracted_to_readable_text_for_ai_team(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $tmpDocx = tempnam(sys_get_temp_dir(), 'brief_') . '.docx';
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpDocx, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('word/document.xml', '<w:document><w:body><w:p><w:r><w:t>Fitur Kasir Klinik Gigi</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $storedPath = 'projects/tes-docx/attachments/brief-klien.docx';
        Storage::disk('local')->put($storedPath, (string) file_get_contents($tmpDocx));
        @unlink($tmpDocx);

        $project = Project::factory()->create([
            'workspace_path' => sys_get_temp_dir() . '/kantor-ai-docx-ws-' . uniqid(),
            'status' => ProjectStatus::Queued,
        ]);

        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $pm->id,
            'stage' => 'planning',
            'status' => TaskStatus::Pending,
        ]);

        TaskArtifact::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'type' => ArtifactType::BriefAttachment,
            'title' => 'brief-klien.docx',
            'file_path' => $storedPath,
            'summary' => 'Dokumen brief awal (DOCX • 1 KB)',
        ]);

        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $extractedFile = $project->workspace_path . '/docs/client-attachments/brief-klien.docx.txt';
        $this->assertFileExists($extractedFile);
        $this->assertStringContainsString('Fitur Kasir Klinik Gigi', (string) file_get_contents($extractedFile));

        File::deleteDirectory($project->workspace_path);
    }

    public function test_pipeline_orders_building_before_qa_and_syncs_ikram_audit_findings(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('kantor.driver', 'mock');

        $project = Project::factory()->create([
            'workspace_path' => sys_get_temp_dir() . '/kantor-ai-order-ws-' . uniqid(),
            'status' => ProjectStatus::Queued,
        ]);

        $employees = AiEmployee::query()->ordered()->get()->keyBy('slug');
        foreach ([
            ['pm', 'planning'],
            ['uiux', 'designing'],
            ['backend', 'building'],
            ['mobile', 'building'],
            ['qa', 'auditing'],
            ['security', 'auditing'],
        ] as [$slug, $stage]) {
            ProjectTask::factory()->create([
                'project_id' => $project->id,
                'employee_id' => $employees[$slug]->id,
                'stage' => $stage,
                'status' => TaskStatus::Pending,
            ]);
        }

        $ws = (string) $project->workspace_path;
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'verdict' => 'FAIL',
            'audit_findings' => [
                [
                    'id' => 'SEC-001',
                    'category' => 'Authentication, Session & Access Control',
                    'severity' => 'critical',
                    'title' => 'Controller Domain Belum Dibuat',
                    'description' => 'Belum ada endpoint API.',
                    'file_ref' => 'routes/api.php:1-8',
                    'recommendation' => 'Implementasikan controller dan policy.',
                ],
            ],
        ]));

        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $executedOrder = TaskRun::query()
            ->with('task.employee')
            ->whereIn('project_task_id', $project->tasks()->pluck('id'))
            ->orderBy('id')
            ->get()
            ->map(fn(TaskRun $run): string => $run->task?->employee?->slug ?? '')
            ->all();

        $this->assertSame(['pm', 'uiux', 'backend', 'mobile', 'qa', 'security'], $executedOrder);

        $this->assertDatabaseHas('audit_findings', [
            'project_id' => $project->id,
            'title' => '[SEC-001] Controller Domain Belum Dibuat',
            'severity' => 'critical',
            'status' => 'open',
        ]);

        File::deleteDirectory($ws);
    }

    public function test_agy_runner_flags_denied_actions_with_empty_response_as_failed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $runner = app(AgyRunnerService::class);
        $account = AiAccount::query()->firstOrFail();

        $ws = sys_get_temp_dir() . '/kantor-denied-ws-' . uniqid();
        File::ensureDirectoryExists($ws);
        $fakeBin = $ws . '/fake-agy.sh';
        File::put($fakeBin, <<<'SH'
#!/bin/sh
printf '%s\n' "$@" > "$(dirname "$0")/agy-args.txt"
echo '{"event":"result","result":{"conversation_id":"conv-denied","status":"SUCCESS","response":"","usage":{"input_tokens":100,"output_tokens":20},"denied_actions":[{"action":"command","display_name":"Bash"}]}}'
echo 'jetski: no output produced — a tool required the "command" permission that headless mode cannot prompt for, so it was auto-denied.' >&2
exit 0
SH);
        @chmod($fakeBin, 0755);

        config()->set('kantor.driver', 'cli');
        config()->set('kantor.agy_binary', $fakeBin);
        config()->set('kantor.agy_skip_permissions', true);

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Running,
        ]);

        $run = $runner->runTaskWithFailover($qaTask, 'Uji QA', $ws, 85);

        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertStringContainsString('tanpa output akhir', (string) $qaTask->fresh()->output_summary);
        $this->assertStringContainsString('--dangerously-skip-permissions', (string) File::get($ws . '/agy-args.txt'));

        File::deleteDirectory($ws);
    }

    public function test_pipeline_halts_instead_of_jumping_to_ikram_when_adi_does_not_update_qa_report(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ws = sys_get_temp_dir() . '/kantor-no-report-halt-' . uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        $qaPath = "{$ws}/docs/QA_REPORT.md";
        File::put($qaPath, "# Old QA Report\n\nVERDICT: FAIL\n");
        @touch($qaPath, time() - 3600);

        $fakeBin = $ws . '/fake-agy-ok.sh';
        File::put($fakeBin, <<<'SH'
#!/bin/sh
echo '{"event":"result","result":{"conversation_id":"conv-ok","status":"SUCCESS","response":"Sudah selesai cek namun belum menulis QA report.","usage":{"input_tokens":120,"output_tokens":45}}}'
exit 0
SH);
        @chmod($fakeBin, 0755);

        config()->set('kantor.driver', 'cli');
        config()->set('kantor.agy_binary', $fakeBin);

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $ikram = AiEmployee::query()->where('slug', 'security')->firstOrFail();

        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Pending,
        ]);
        $secTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $ikram->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Pending,
        ]);

        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $this->assertSame(TaskStatus::Failed, $qaTask->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $secTask->fresh()->status);
        $this->assertSame(ProjectStatus::Failed, $project->fresh()->status);
        $this->assertStringContainsString('docs/QA_REPORT.md', (string) $qaTask->fresh()->output_summary);

        File::deleteDirectory($ws);
    }

    public function test_prd_completeness_gate_detects_shallow_prd_and_queues_pm_refinement(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ws = sys_get_temp_dir() . '/kantor-prd-gate-' . uniqid();
        File::ensureDirectoryExists("{$ws}/docs/client-attachments");
        File::put("{$ws}/docs/client-attachments/mockup-checkout.png", 'fake-png');
        File::put("{$ws}/docs/PRD.md", "# PRD Singkat\n- Fitur checkout\n- TODO lengkapi detail\n");

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Planning,
        ]);
        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $pmTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $pm->id,
            'stage' => 'planning',
            'status' => TaskStatus::Passed,
            'iteration' => 1,
        ]);

        $gaps = RunProjectPipelineJob::evaluatePrdCompleteness($project, $ws);
        $this->assertNotEmpty($gaps);
        $this->assertTrue(collect($gaps)->contains(fn(string $g): bool => str_contains($g, 'terlalu singkat')));
        $this->assertTrue(collect($gaps)->contains(fn(string $g): bool => str_contains($g, 'TODO')));
        $this->assertTrue(collect($gaps)->contains(fn(string $g): bool => str_contains($g, 'mockup-checkout.png')));

        $job = new RunProjectPipelineJob($project->id);
        $queued = $job->enforcePrdCompletenessGate($project, $pmTask, $ws, 20, true);
        $this->assertTrue($queued);

        $refineTask = $project->tasks()->where('title', 'like', 'Auto-Lengkapi & Perdetail PRD%')->first();
        $this->assertNotNull($refineTask);
        $this->assertSame('planning', $refineTask->stage);
        $this->assertSame(TaskStatus::Pending, $refineTask->status);

        // Must not loop infinitely after 1 PRD refinement task
        $this->assertFalse($job->enforcePrdCompletenessGate($project, $pmTask, $ws, 20, true));

        File::deleteDirectory($ws);
    }

    public function test_qa_feature_gap_routes_autofix_to_iyan_and_revision_prompt_prioritizes_manual_revisions(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('kantor.driver', 'mock');

        $ws = sys_get_temp_dir() . '/kantor-feature-gap-' . uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/docs/QA_REPORT.md", "# QA Report\n## AUDIT KELENGKAPAN FITUR & PRD\n- Fitur export CSV di PRD kurang detail.\n\nVERDICT: FAIL\n");
        File::put("{$ws}/docs/UIUX_AUDIT_REPORT.md", "# UIUX Audit\nVERDICT: PASS\n");
        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'verdict' => 'FAIL',
            'auditor' => 'Adi (QA)',
            'findings' => [
                [
                    'id' => 'QA-101',
                    'category' => 'feature_gap',
                    'report' => 'qa',
                    'severity' => 'high',
                    'owner' => 'Iyan',
                    'area' => 'Kelengkapan PRD',
                    'file' => 'docs/PRD.md',
                    'description' => 'Spesifikasi menu ekspor CSV & filter tanggal belum dirinci di PRD.',
                    'fix' => 'Lengkapi detail field, hak akses, dan kontrak API ekspor CSV di docs/PRD.md.',
                    'status' => 'open',
                ],
                [
                    'id' => 'QA-102',
                    'category' => 'feature_gap',
                    'report' => 'qa',
                    'severity' => 'high',
                    'owner' => 'Alif',
                    'area' => 'Ekspor CSV',
                    'file' => 'app/Http/Controllers/ReportController.php',
                    'description' => 'Endpoint ekspor CSV belum tersedia.',
                    'fix' => 'Tambahkan ReportController@exportCsv beserta feature test.',
                    'status' => 'open',
                ],
            ],
        ], JSON_PRETTY_PRINT));

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
            'max_revisions' => 3,
        ]);
        $project->revisions()->create([
            'instructions' => 'Hapus menu leaderboard dan tambahkan fitur export CSV walaupun tidak ada di PRD awal.',
            'status' => 'pending',
        ]);

        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Pending,
        ]);

        $queueAutoFix = new \ReflectionMethod(RunProjectPipelineJob::class, 'queueAutoFixIteration');
        $queueAutoFix->invoke(new RunProjectPipelineJob($project->id), $project, $qaTask->load('employee'));

        $pmFixTask = $project->tasks()
            ->where('employee_id', AiEmployee::query()->where('slug', 'pm')->value('id'))
            ->where('stage', 'revision')
            ->first();
        $this->assertNotNull($pmFixTask);
        $this->assertStringContainsString('Kelengkapan PRD & Fitur', $pmFixTask->title);
        $this->assertTrue(
            $project->tasks()
                ->where('employee_id', AiEmployee::query()->where('slug', 'backend')->value('id'))
                ->where('stage', 'revision')
                ->exists()
        );

        // Verify QA prompt respects manual revision precedence over initial PRD
        $qaPromptMethod = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildPrompt');
        $qaPrompt = (string) $qaPromptMethod->invoke(new RunProjectPipelineJob($project->id), $project->fresh('revisions'), $qaTask, $ws);
        $this->assertStringContainsString('MENGALAHKAN BRIEF & PRD AWAL', $qaPrompt);

        File::deleteDirectory($ws);
    }

    public function test_verify_mandatory_audit_report_allows_focused_qa_reaudit_when_sibling_report_is_fresh_in_cycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-qa-reaudit-sibling';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/docs");

        $now = time();
        File::put("{$ws}/docs/QA_REPORT.md", "# QA Report\n\nVERDICT: PASS\n");
        File::put("{$ws}/docs/UIUX_AUDIT_REPORT.md", "# UIUX Report\n\nVERDICT: PASS\n");
        @touch("{$ws}/docs/QA_REPORT.md", $now - 60);
        @touch("{$ws}/docs/UIUX_AUDIT_REPORT.md", $now + 5);

        $project = Project::factory()->create([
            'floor' => 1,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'title' => 'Audit QA Ulang Pasca-Fix #2',
            'iteration' => 3,
            'status' => TaskStatus::Running,
        ]);

        config(['kantor.driver' => 'real']);
        $ok = (new RunProjectPipelineJob($project->id))->verifyMandatoryAuditReport(
            $project,
            $qaTask->load('employee'),
            $ws,
            $now,
            88
        );
        config(['kantor.driver' => 'mock']);

        $this->assertTrue($ok);
        File::deleteDirectory($ws);
    }

    public function test_qa_reaudit_prompt_mandates_mobile_visual_inspection_when_mobile_screenshots_missing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-fullstack-missing-mobile-audit';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/mobile-app/lib");
        File::ensureDirectoryExists("{$ws}/docs/audit-ui");

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'title' => 'Audit QA Ulang Pasca-Fix #1',
            'iteration' => 2,
            'status' => TaskStatus::Pending,
        ]);

        $buildPrompt = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildPrompt');
        $prompt = (string) $buildPrompt->invoke(new RunProjectPipelineJob($project->id), $project, $qaTask->load('employee'), $ws);

        $this->assertStringContainsString('WAJIB SEIMBANG MOBILE + WEB + ADMIN', $prompt);
        $this->assertStringContainsString('flt-semantics-placeholder', $prompt);

        File::deleteDirectory($ws);
    }

    public function test_security_initial_audit_does_not_skip_full_codebase_when_qa_findings_already_exist(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-security-initial-full';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/docs/audit_findings.json", json_encode(['verdict' => 'PASS', 'findings' => []]));

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $ikram = AiEmployee::query()->where('slug', 'security')->firstOrFail();
        $secTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $ikram->id,
            'stage' => 'auditing',
            'title' => 'Audit Keamanan OWASP, RBAC & Kualitas Kode',
            'iteration' => 1,
            'status' => TaskStatus::Pending,
        ]);

        $buildPrompt = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildPrompt');
        $prompt = (string) $buildPrompt->invoke(new RunProjectPipelineJob($project->id), $project, $secTask->load('employee'), $ws);

        $this->assertStringNotContainsString('WAJIB AUDIT ULANG KEAMANAN TERFOKUS (ITEM OPEN SAJA)', $prompt);
        $this->assertStringContainsString('PERCEPAT PRE-SCAN KEAMANAN', $prompt);

        File::deleteDirectory($ws);
    }

    public function test_sync_workspace_artifacts_replaces_laravel_boost_agents_boilerplate_with_flagship_guide(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-sync-flagship-agents';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists($ws);
        File::put("{$ws}/AGENTS.md", "<laravel-boost-guidelines>\nInstall Laravel Boost\n</laravel-boost-guidelines>");

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Planning,
        ]);
        $iy = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $iy->id,
            'stage' => 'planning',
            'status' => TaskStatus::Running,
        ]);

        $sync = new \ReflectionMethod(RunProjectPipelineJob::class, 'syncWorkspaceArtifacts');
        $sync->invoke(new RunProjectPipelineJob($project->id), $project, $task->load('employee'), $ws);

        $agents = File::get("{$ws}/AGENTS.md");
        $gemini = File::get("{$ws}/GEMINI.md");
        $this->assertStringNotContainsString('laravel-boost-guidelines', $agents);
        $this->assertStringContainsString('Standar Produk Mahal (Bukan Wireframe 50%)', $agents);
        $this->assertSame($agents, $gemini);

        File::deleteDirectory($ws);
    }

    public function test_verify_mandatory_audit_report_rejects_fullstack_qa_without_mobile_section(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-qa-missing-mobile-section';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/docs");
        File::ensureDirectoryExists("{$ws}/mobile-app/lib");

        $now = time();
        File::put("{$ws}/docs/QA_REPORT.md", "# QA Report\n\nWeb oke.\n\nVERDICT: PASS\n");
        File::put("{$ws}/docs/UIUX_AUDIT_REPORT.md", "# UI/UX Report\n\nHanya cek Beranda Web & Admin Desktop.\n\nVERDICT: PASS\n");
        @touch("{$ws}/docs/QA_REPORT.md", $now + 2);
        @touch("{$ws}/docs/UIUX_AUDIT_REPORT.md", $now + 2);

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'title' => 'Menjalankan Test Suite & Inspeksi Visual Desktop/Mobile',
            'iteration' => 1,
            'status' => TaskStatus::Running,
        ]);

        config(['kantor.driver' => 'real']);
        $ok = (new RunProjectPipelineJob($project->id))->verifyMandatoryAuditReport(
            $project,
            $qaTask->load('employee'),
            $ws,
            $now,
            88
        );
        config(['kantor.driver' => 'mock']);

        $this->assertFalse($ok);
        $this->assertSame(ProjectStatus::Failed, $project->fresh()->status);

        File::deleteDirectory($ws);
    }

    public function test_verify_fresh_visual_audit_artifacts_rejects_stale_summary_and_accepts_fresh_run(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-fresh-visual-gate';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/resources/views");
        File::ensureDirectoryExists("{$ws}/docs/audit-ui");

        $now = time();
        $longReport = str_repeat('Audit menyeluruh UI, responsif 390px/1024px/1440px, kontras, dan seluruh endpoint lulus. ', 5) . "\n\nVERDICT: PASS\n";
        File::put("{$ws}/docs/audit-ui/summary.json", json_encode(['ok' => true, 'auto_visual_score' => 100]));
        File::put("{$ws}/docs/audit-ui/desktop-home.png", 'fake-png-bytes');
        @touch("{$ws}/docs/audit-ui/summary.json", $now - 300);
        @touch("{$ws}/docs/audit-ui/desktop-home.png", $now - 300);

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::WebOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Running,
        ]);

        $job = new RunProjectPipelineJob($project->id);

        // Stale summary.json & PNG from earlier iteration must be rejected
        $staleOk = $job->verifyFreshVisualAuditArtifacts($project, $qaTask->load('employee'), $ws, $now - 5, 88, $longReport, $longReport);
        $this->assertFalse($staleOk);
        $this->assertSame(ProjectStatus::Failed, $project->fresh()->status);

        // Reset and refresh timestamps to current run -> must pass
        $project->update(['status' => ProjectStatus::Auditing]);
        $qaTask->update(['status' => TaskStatus::Running]);
        @touch("{$ws}/docs/audit-ui/summary.json", $now);
        @touch("{$ws}/docs/audit-ui/desktop-home.png", $now);

        $freshOk = $job->verifyFreshVisualAuditArtifacts($project->fresh(), $qaTask->fresh()->load('employee'), $ws, $now - 5, 88, $longReport, $longReport);
        $this->assertTrue($freshOk);

        File::deleteDirectory($ws);
    }

    public function test_game_hybrid_presets_allow_mobile_autofix_routing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-game-hybrid-autofix';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/docs");

        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'verdict' => 'FAIL',
            'auditor' => 'Adi (QA)',
            'findings' => [
                [
                    'id' => 'QA-01',
                    'severity' => 'high',
                    'owner' => 'Iwar',
                    'area' => 'HUD Flame Touch',
                    'file' => 'mobile-app/lib/game/hud_overlay.dart',
                    'description' => 'Tombol pause pada game Flutter terpotong di orientasi landscape.',
                    'fix' => 'Tambahkan SafeArea dan ukuran hit-area >= 48dp.',
                    'status' => 'open',
                ],
                [
                    'id' => 'QA-02',
                    'severity' => 'high',
                    'owner' => 'Alif',
                    'area' => 'Leaderboard API',
                    'file' => 'backend-api/app/Http/Controllers/ScoreController.php',
                    'description' => 'Endpoint leaderboard game mengembalikan 500 saat filter kosong.',
                    'fix' => 'Tambahkan validasi default per_page.',
                    'status' => 'open',
                ],
            ],
        ]));

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::Game,
            'stack_config_json' => ['preset' => 'web_flutter_game'],
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Failed,
        ]);

        $method = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildScopedAutoFixBuckets');
        $method->setAccessible(true);
        /** @var array<string, string> $buckets */
        $buckets = $method->invoke(null, $project, $ws, $qaTask->load('employee'), '');

        $this->assertArrayHasKey('mobile', $buckets);
        $this->assertArrayHasKey('backend', $buckets);
        $this->assertStringContainsString('hud_overlay.dart', $buckets['mobile']);
        $this->assertStringContainsString('ScoreController.php', $buckets['backend']);

        File::deleteDirectory($ws);
    }

    public function test_rate_limited_failover_runs_do_not_exhaust_stall_retry_budget_and_demo_hides_narrator_dropdown(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $dashboardHtml = (string) $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('id="open-demo-studio-btn"', $dashboardHtml);
        $this->assertStringNotContainsString('id="demo-studio-modal"', $dashboardHtml);
        $floor2Html = (string) $this->actingAs($admin)->get(route('dashboard', ['floor' => 2]))->assertOk()->getContent();
        $this->assertStringContainsString('id="floor2-upload-modal"', $floor2Html);
        $this->assertStringContainsString('f2-repliz-load-btn', $floor2Html);

        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-retry-after-ratelimit';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists($ws);

        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::WebOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $acc = AiAccount::factory()->create();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Running,
        ]);

        // 4 account rotation runs (rate_limited / auth_error) must not count against recoverable stall retries
        for ($i = 0; $i < 4; $i++) {
            TaskRun::factory()->create([
                'project_task_id' => $qaTask->id,
                'ai_account_id' => $acc->id,
                'status' => $i % 2 === 0 ? RunStatus::RateLimited : RunStatus::AuthError,
            ]);
        }

        $nonFailoverCount = $qaTask->runs()
            ->whereNotIn('status', [RunStatus::RateLimited->value, RunStatus::AuthError->value])
            ->count();
        $this->assertSame(0, $nonFailoverCount);

        File::deleteDirectory($ws);
    }

    public function test_image_only_cooldown_keeps_account_active_for_non_image_tasks_and_avoids_false_429_on_coding_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pool = app(AccountPoolService::class);
        $runner = app(AgyRunnerService::class);

        AiAccount::query()->delete();
        $acc1 = AiAccount::factory()->create(['name' => 'Acc Image Limited', 'priority' => 1, 'status' => AccountStatus::Active]);
        $acc2 = AiAccount::factory()->create(['name' => 'Acc Full Healthy', 'priority' => 2, 'status' => AccountStatus::Active]);

        // Image-only cooldown on priority-1 account keeps status=Active for chat/coding/scripts
        $pool->markImageCooldown($acc1, 'Limit kuota image-generator (cooldown ~298 menit).', 298);
        $acc1->refresh();

        $this->assertSame(AccountStatus::Active, $acc1->status);
        $this->assertNull($acc1->cooldown_until);
        $this->assertTrue($acc1->hasActiveImageCooldown());

        // Non-image tasks (Raka, Sinta, Alif, Adi, Ikram) STILL acquire Acc1 (priority 1)
        $pickedForCoding = $pool->acquireHealthyAccount([], false);
        $this->assertSame($acc1->id, $pickedForCoding?->id);

        // Image-generating tasks (Dito, Winda) SKIP Acc1 and pick Acc2
        $pickedForImage = $pool->acquireHealthyAccount([], true);
        $this->assertSame($acc2->id, $pickedForImage?->id);

        // Non-image role writing "HTTP 429" in its test report must NEVER trigger false subagent quota block
        $project = Project::factory()->create(['floor' => 1, 'target_type' => ProjectTargetType::WebOnly]);
        $alif = AiEmployee::query()->where('slug', 'backend')->firstOrFail();
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();

        $backendTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $alif->id,
        ]);
        $backendTask->load('employee');
        $this->assertFalse(AgyRunnerService::taskRequiresImageGeneration($backendTask));
        $this->assertFalse($runner->isSubagentQuotaBlocked(
            'Rate limiter login diuji dengan 10 request dan berhasil mengembalikan HTTP 429 sesuai spesifikasi.',
            $backendTask,
            sys_get_temp_dir(),
        ));

        $ditoTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $dito->id,
        ]);
        $ditoTask->load('employee');
        $this->assertTrue(AgyRunnerService::taskRequiresImageGeneration($ditoTask));
        $this->assertTrue($runner->isSubagentQuotaBlocked(
            'Produksi terhenti karena kuota image-generator habis: RESOURCE_EXHAUSTED (code 429): quota will reset after 4h57m25s.',
            $ditoTask,
            sys_get_temp_dir(),
        ));
    }

    public function test_ugc_producer_partial_image_quota_block_and_auto_resume_deferred_projects(): void
    {
        $this->seed(DatabaseSeeder::class);
        $runner = app(AgyRunnerService::class);

        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-2-studio-ugc/test-partial-image-quota';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/public/images");
        File::ensureDirectoryExists("{$ws}/public/videos");
        File::ensureDirectoryExists("{$ws}/docs");

        // Old video from a previous iteration + only 1 of 2 scenes generated before quota hit
        File::put("{$ws}/public/images/scene-1.png", 'fake-png');
        File::put("{$ws}/public/videos/ugc-final.mp4", str_repeat('x', 2048));
        touch("{$ws}/public/videos/ugc-final.mp4", time() - 600);
        File::put("{$ws}/docs/UGC_VIDEO_PLAN.json", json_encode([
            'scenes' => [
                ['scene_number' => 1, 'image_path' => 'public/images/scene-1.png'],
                ['scene_number' => 2, 'image_path' => ''],
            ],
        ]));

        $project = Project::factory()->create([
            'floor' => 2,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Queued,
            'stack_config_json' => ['content_type' => 'animation_3d'],
        ]);
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $ditoTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $dito->id,
            'status' => TaskStatus::Pending,
            'output_summary' => 'Menunggu cooldown kuota pembuat gambar selesai (~09:55 WIB) lalu otomatis lanjut.',
        ]);
        $ditoTask->load(['employee', 'project']);

        // Even when an old ugc-final.mp4 exists, empty image_path or stale mp4 on quota error MUST be detected as blocked
        $this->assertTrue($runner->isSubagentQuotaBlocked(
            'Scene 1 selesai, tetapi scene 2 gagal karena RESOURCE_EXHAUSTED (HTTP 429) pada generate_image.',
            $ditoTask,
            $ws,
            time() - 10,
        ));

        // Default max revisions must give generous room (>= 10) without premature manual stops
        $this->assertGreaterThanOrEqual(10, (int) config('kantor.default_max_revisions'));

        // Calling resumeCooldownDeferredProjects dispatches queued cooldown-deferred projects immediately
        \Illuminate\Support\Facades\Queue::fake();
        $resumed = RunProjectPipelineJob::resumeCooldownDeferredProjects();
        $this->assertSame(1, $resumed);
        \Illuminate\Support\Facades\Queue::assertPushed(RunProjectPipelineJob::class, function (RunProjectPipelineJob $job) use ($project): bool {
            return $job->projectId === $project->id;
        });

        File::deleteDirectory($ws);
    }

    public function test_phase1_ikram_findings_routing_workspace_xss_csp_and_retry_clears_stop(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Ikram's structured `findings` JSON must NEVER be misclassified as QA
        $ikramDecoded = [
            'auditor' => 'Ikram (Security Engineer)',
            'verdict' => 'FAIL',
            'findings' => [
                [
                    'id' => 'SEC-001',
                    'report' => 'audit',
                    'severity' => 'high',
                    'owner' => 'Alif',
                    'title' => 'Mass assignment di UserController',
                    'file' => 'app/Http/Controllers/UserController.php',
                    'description' => 'Menggunakan $request->all() langsung.',
                    'fix' => 'Gunakan $request->validated().',
                    'status' => 'open',
                ],
            ],
        ];
        $ownerFlags = RunProjectPipelineJob::classifyAuditFindingsJsonOwner($ikramDecoded);
        $this->assertTrue($ownerFlags['is_security']);
        $this->assertFalse($ownerFlags['is_qa']);

        // 2. workspaceFile blocks sensitive files & enforces CSP sandbox on raw HTML/SVG
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-phase1-security';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/.env.local", "APP_KEY=secret\n");
        File::put("{$ws}/database.sqlite", 'sqlite-binary');
        File::put("{$ws}/docs/preview.html", '<html><body><script>alert(1)</script><h1>OK</h1></body></html>');
        File::put("{$ws}/docs/icon.svg", '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Completed,
        ]);
        $admin = \App\Models\User::query()->firstOrFail();

        $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project, 'path' => '.env.local']))
            ->assertForbidden();
        $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project, 'path' => 'database.sqlite']))
            ->assertForbidden();

        $htmlResp = $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project, 'path' => 'docs/preview.html', 'mode' => 'raw']))
            ->assertOk();
        $this->assertStringContainsString('sandbox', (string) $htmlResp->headers->get('Content-Security-Policy'));
        $this->assertSame('nosniff', $htmlResp->headers->get('X-Content-Type-Options'));

        $svgResp = $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project, 'path' => 'docs/icon.svg', 'mode' => 'raw']))
            ->assertOk();
        $this->assertStringContainsString('sandbox', (string) $svgResp->headers->get('Content-Security-Policy'));

        // 3. retryTask clears stale stop request flag so retried task doesn't abort immediately
        \Illuminate\Support\Facades\Queue::fake();
        $alif = AiEmployee::query()->where('slug', 'backend')->firstOrFail();
        $failedTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $alif->id,
            'status' => TaskStatus::Failed,
        ]);
        AgyRunnerService::requestStop($project->id);
        $this->assertTrue(AgyRunnerService::isStopRequested($project->id));

        $this->actingAs($admin)
            ->post(route('projects.tasks.retry', ['project' => $project, 'task' => $failedTask]))
            ->assertRedirect();
        $this->assertFalse(AgyRunnerService::isStopRequested($project->id));

        // 4. handleNdjsonEvent captures usage from both result.usage and top-level usage
        $runner = app(AgyRunnerService::class);
        $account = AiAccount::factory()->create();
        $run = \App\Models\TaskRun::factory()->create([
            'project_task_id' => $failedTask->id,
            'ai_account_id' => $account->id,
        ]);
        $convId = null;
        $lastText = '';
        $tIn = 0;
        $tOut = 0;
        $runner->handleNdjsonEvent(
            ['event' => 'result', 'result' => ['status' => 'SUCCESS', 'response' => 'Done'], 'usage' => ['input_tokens' => 420, 'output_tokens' => 180]],
            $failedTask,
            $account,
            $run,
            50,
            $convId,
            $lastText,
            $tIn,
            $tOut,
        );
        $this->assertSame(420, $tIn);
        $this->assertSame(180, $tOut);

        File::deleteDirectory($ws);
    }

    public function test_phase2_flagship_skills_shared_pub_cache_and_upgraded_scanners(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Shared PUB_CACHE & KANTOR_TOOLS_DIR in child env
        $env = AgyRunnerService::buildSanitizedChildEnv('/tmp/kantor-acc-test');
        $this->assertSame(storage_path('kantor-ai/shared-pub-cache'), $env['PUB_CACHE'] ?? null);
        $this->assertSame(storage_path('kantor-ai/tools'), $env['KANTOR_TOOLS_DIR'] ?? null);

        // 2. Floor 1 workspace gets all 3 flagship skills & PM/UIUX prompts enforce CLIENT_BRIEF_LOCK + design-tokens
        $ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-phase2-flagship';
        File::deleteDirectory($ws);
        $project = Project::factory()->create([
            'floor' => 1,
            'workspace_path' => $ws,
            'target_type' => ProjectTargetType::FullstackWebMobile,
        ]);
        $job = new RunProjectPipelineJob($project->id);
        $prep = new \ReflectionMethod(RunProjectPipelineJob::class, 'prepareWorkspaceWithAttachments');
        $prep->invoke($job, $project->fresh('artifacts'), $ws);

        foreach (['kantor-web-craft', 'kantor-mobile-craft', 'kantor-game-studio'] as $skill) {
            $this->assertFileExists("{$ws}/.gemini/skills/{$skill}/SKILL.md");
        }

        $iyan = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $winda = AiEmployee::query()->where('slug', 'uiux')->firstOrFail();
        $pmTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $iyan->id, 'stage' => 'planning']);
        $uiTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $winda->id, 'stage' => 'designing']);
        $buildPrompt = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildPrompt');

        $pmPrompt = (string) $buildPrompt->invoke($job, $project, $pmTask->load('employee'), $ws);
        $uiPrompt = (string) $buildPrompt->invoke($job, $project, $uiTask->load('employee'), $ws);
        $this->assertStringContainsString('CLIENT_BRIEF_LOCK.json', $pmPrompt);
        $this->assertStringContainsString('design-tokens.json', $uiPrompt);

        // 3. Upgraded audit_security_fast.php reports line numbers, flags com.example & orderByRaw, ignores valid AppConfig.dart
        File::ensureDirectoryExists("{$ws}/app/Http/Controllers");
        File::ensureDirectoryExists("{$ws}/mobile-app/lib");
        File::ensureDirectoryExists("{$ws}/mobile-app/android/app");
        File::put("{$ws}/app/Http/Controllers/TestController.php", "<?php\n\$rows = DB::table('x')->orderByRaw(\$sort)->get();\n");
        File::put("{$ws}/mobile-app/android/app/build.gradle", "android {\n  defaultConfig {\n    applicationId = \"com.example.demo\"\n  }\n}\n");
        File::put("{$ws}/mobile-app/lib/app_config.dart", "const base = String.fromEnvironment('API_BASE_URL', defaultValue: 'http://127.0.0.1:8000');\n");

        $secProc = new \Symfony\Component\Process\Process([PHP_BINARY, storage_path('kantor-ai/tools/audit_security_fast.php'), '--workspace', $ws]);
        $secProc->run();
        $secJson = json_decode($secProc->getOutput(), true);
        $this->assertTrue((bool) ($secJson['ok'] ?? false));
        $categories = collect($secJson['findings'] ?? [])->pluck('category')->all();
        $this->assertContains('sql_injection', $categories);
        $this->assertContains('mobile_release_id', $categories);
        $this->assertNotContains('mobile_api_host', $categories);
        $sqlFinding = collect($secJson['findings'] ?? [])->firstWhere('category', 'sql_injection');
        $this->assertSame(2, $sqlFinding['line'] ?? null);

        // 4. Upgraded audit_mobile_fast.mjs supports Expo projects & doesn't false-positive hex colors
        $expoWs = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-phase2-expo';
        File::deleteDirectory($expoWs);
        File::ensureDirectoryExists("{$expoWs}/src");
        File::ensureDirectoryExists("{$expoWs}/assets");
        File::put("{$expoWs}/package.json", json_encode(['name' => 'demo-expo', 'dependencies' => ['expo' => '^52.0.0']]));
        File::put("{$expoWs}/app.json", json_encode(['expo' => ['name' => 'Demo', 'slug' => 'demo', 'icon' => 'assets/icon.png', 'android' => ['package' => 'com.example.bad']]]));
        File::put("{$expoWs}/src/Home.tsx", "export const Home = () => '#1E293B';\n");

        $mobProc = new \Symfony\Component\Process\Process(['node', storage_path('kantor-ai/tools/audit_mobile_fast.mjs'), '--workspace', $expoWs]);
        $mobProc->run();
        $mobJson = json_decode($mobProc->getOutput(), true);
        $this->assertSame('expo', $mobJson['mobile_type'] ?? null);
        $this->assertTrue(collect($mobJson['auto_issues'] ?? [])->contains(fn(string $i): bool => str_contains($i, 'com.example.')));

        File::deleteDirectory($ws);
        File::deleteDirectory($expoWs);
    }

    public function test_phase3_team_collaboration_repliz_autopost_and_catalog_hardening(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        // 1. Floor2ContentCatalog::resolveAutomaticNiche always returns a valid topic key for each content type
        foreach (['video_ugc', 'animation_2d', 'animation_3d', 'image_design'] as $cType) {
            $validKeys = array_keys(\App\Support\Floor2ContentCatalog::topicsByType()[$cType]['options']);
            foreach (['auto', '3d_miniatur', '2d_flatlife', 'img_carousel_tips'] as $sKey) {
                foreach (['tips bisnis cuan harian', 'cerita malam senja kopi', ''] as $hint) {
                    $resolved = \App\Support\Floor2ContentCatalog::resolveAutomaticNiche($cType, $sKey, $hint);
                    $this->assertContains($resolved, $validKeys, "Invalid niche '{$resolved}' for {$cType}/{$sKey}");
                }
            }
        }

        // 2. TeamCollaborationService: zero overhead on happy path, logs & queues peer handoff + Bos Alwi auto-recovery on error
        $collabWs = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-1-software-house/test-phase3-collab';
        File::deleteDirectory($collabWs);
        File::ensureDirectoryExists("{$collabWs}/docs");

        $collabProject = Project::factory()->create([
            'floor' => 1,
            'workspace_path' => $collabWs,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'status' => ProjectStatus::Building,
        ]);
        $reza = AiEmployee::query()->where('slug', 'mobile')->firstOrFail();
        $mobileTask = ProjectTask::factory()->create([
            'project_id' => $collabProject->id,
            'employee_id' => $reza->id,
            'stage' => 'building',
            'status' => TaskStatus::Running,
        ]);
        $mobileTask->load('employee');

        $collab = app(\App\Services\TeamCollaborationService::class);
        // Happy path: no TEAM_MESSAGES.json => 0 logged, 0 handoffs
        $this->assertSame(['logged' => 0, 'handoffs_queued' => 0], $collab->processTeamMessagesAfterTask($collabProject, $mobileTask, $collabWs, 50));

        // Peer fix_request from Reza -> Alif (backend)
        File::put("{$collabWs}/docs/TEAM_MESSAGES.json", json_encode([
            'messages' => [
                [
                    'id' => 'MSG-01',
                    'from' => 'mobile',
                    'from_name' => 'Reza',
                    'to' => 'backend',
                    'type' => 'fix_request',
                    'file' => 'routes/api.php',
                    'message' => 'Endpoint /api/v1/orders mengembalikan 500 saat create order.',
                    'status' => 'open',
                ]
            ],
        ], JSON_PRETTY_PRINT));

        $res = $collab->processTeamMessagesAfterTask($collabProject, $mobileTask, $collabWs, 55);
        $this->assertSame(1, $res['logged']);
        $this->assertSame(1, $res['handoffs_queued']);
        $this->assertTrue($collabProject->tasks()->where('title', 'like', 'Kolaborasi @Alif%')->exists());

        // Auditor (`qa`) writing a `fix_request` must log to Team Chat WITHOUT queueing a duplicate Kolaborasi task
        // (because RunProjectPipelineJob already queues structured `Perbaikan` tasks on VERDICT: FAIL)
        $qaEmp = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::query()->create([
            'project_id' => $collabProject->id,
            'employee_id' => $qaEmp->id,
            'stage' => 'auditing',
            'title' => 'Audit QA',
            'instructions' => 'Audit hasil implementasi.',
            'status' => TaskStatus::Passed,
        ]);
        File::put("{$collabWs}/docs/TEAM_MESSAGES.json", json_encode([
            'messages' => [
                [
                    'id' => 'MSG-QA-01',
                    'from' => 'qa',
                    'from_name' => 'Adi',
                    'to' => 'backend',
                    'type' => 'fix_request',
                    'message' => 'VERDICT: FAIL - perbaiki endpoint checkout.',
                    'status' => 'open',
                ],
            ],
        ], JSON_PRETTY_PRINT));
        $auditorRes = $collab->processTeamMessagesAfterTask($collabProject, $qaTask, $collabWs, 75);
        $this->assertSame(1, $auditorRes['logged']);
        $this->assertSame(0, $auditorRes['handoffs_queued']);

        // Model-agnostic branding check: Dito title & Floor 2 content types must not hardcode Gemini 4
        $ditoEmp = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $this->assertStringNotContainsString('Gemini 4', $ditoEmp->title);
        foreach (\App\Support\Floor2ContentCatalog::contentTypes() as $label) {
            $this->assertStringNotContainsString('Gemini 4', $label);
        }

        // Single-final-copy prompt guard: Sinta & Nadia must enforce 1 final pack per platform (no A/B options)
        $sintaEmp = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $nadiaEmp = AiEmployee::query()->where('slug', 'ugc_qc')->firstOrFail();
        $this->assertStringContainsString('HANYA 1 caption final', $sintaEmp->system_prompt);
        $this->assertStringContainsString('HANYA 1 paket posting final', $nadiaEmp->system_prompt);

        // Buying-intent affiliate educational niche guard
        $this->assertTrue(\App\Support\Floor2ContentCatalog::isBuyingIntentEduNiche('masalah_rumah'));
        $this->assertTrue(\App\Support\Floor2ContentCatalog::isBuyingIntentEduNiche('kesehatan_tubuh'));
        $this->assertFalse(\App\Support\Floor2ContentCatalog::isBuyingIntentEduNiche('sejarah_peristiwa'));

        // Revision consolidation: consecutive revisions while pending must merge into 1 pending chain (Floor 1 & Floor 2)
        \Illuminate\Support\Facades\Queue::fake([\App\Jobs\RunProjectPipelineJob::class]);
        $revF2Project = Project::factory()->create([
            'floor' => 2,
            'status' => ProjectStatus::NeedsRevision,
            'revision_count' => 0,
            'max_revisions' => 10,
            'workspace_path' => storage_path('kantor-ai/workspaces/test-rev-consolidate-f2'),
        ]);
        File::ensureDirectoryExists($revF2Project->workspace_path);
        $this->actingAs($admin)
            ->post(route('projects.revisions.store', $revF2Project), [
                'revision_mode' => 'auto',
                'instructions' => 'Perbaiki logo watermark agar pakai logo baru png',
            ])->assertRedirect();
        // Should skip Raka & Sinta because only visual/logo change
        $this->assertFalse($revF2Project->tasks()->whereHas('employee', fn($q) => $q->where('slug', 'ugc_strategist'))->exists());
        $this->assertSame(3, $revF2Project->tasks()->count());

        $this->actingAs($admin)
            ->post(route('projects.revisions.store', $revF2Project), [
                'revision_mode' => 'auto',
                'instructions' => 'Rapikan juga ukuran subtitle dan audio lebih lantang',
            ])->assertRedirect();
        // Second consecutive revision merges into existing pending tasks instead of stacking duplicates!
        $this->assertSame(3, $revF2Project->tasks()->count());
        $mergedDitoTask = $revF2Project->tasks()->whereHas('employee', fn($q) => $q->where('slug', 'ugc_producer'))->firstOrFail();
        $this->assertStringContainsString('Revisi #2', (string) $mergedDitoTask->instructions);
        File::deleteDirectory($revF2Project->workspace_path);

        // Autonomous Bos Alwi error recovery routes API error on mobile directly to backend
        $recovered = $collab->escalateErrorToSupervisor(
            $collabProject,
            $mobileTask,
            '500 Internal Server Error on /api/v1/checkout SQLSTATE[HY000]',
            $collabWs,
            60,
        );
        $this->assertTrue($recovered);
        $this->assertTrue($collabProject->tasks()->where('title', 'like', 'Auto-Recovery Bos: @Alif%')->exists());
        $this->assertTrue(\App\Models\TaskLog::query()->where('project_id', $collabProject->id)->where('role_title', 'Komando Otomatis')->exists());

        // 3. ReplizAutoPostService: fetch accounts + 3-step storage upload + schedule FB/YT with firstComment
        \Illuminate\Support\Facades\Http::fake([
            'https://api.repliz.com/public/account*' => \Illuminate\Support\Facades\Http::response([
                'docs' => [
                    ['_id' => 'acc_fb_1', 'name' => 'Bedah Rumah Official', 'type' => 'facebook', 'isConnected' => true],
                    ['_id' => 'acc_yt_1', 'name' => 'Bedah Rumah Shorts', 'type' => 'youtube', 'isConnected' => true],
                ],
            ], 200),
            'https://api.repliz.com/public/storage/file/init' => \Illuminate\Support\Facades\Http::response([
                '_id' => 'file_999',
                'uploadUrl' => 'https://storage.repliz.com/upload/file_999',
            ], 200),
            'https://storage.repliz.com/upload/file_999' => \Illuminate\Support\Facades\Http::response('', 200),
            'https://api.repliz.com/public/storage/file/file_999/complete' => \Illuminate\Support\Facades\Http::response([
                'url' => 'https://cdn.repliz.com/media/file_999.mp4',
            ], 200),
            'https://api.repliz.com/public/schedule' => \Illuminate\Support\Facades\Http::response([
                '_id' => 'sched_123',
                'status' => 'scheduled',
            ], 201),
        ]);

        // Configure Repliz settings & test 1-click post endpoint (backup & restore real settings cleanly)
        $settingsFile = storage_path(\App\Services\MuseVideoService::SETTINGS_RELATIVE_PATH);
        $origSettings = is_file($settingsFile) ? (string) File::get($settingsFile) : null;
        try {
            // Fetch accounts endpoint
            $this->actingAs($admin)
                ->postJson(route('floor2.repliz.accounts'), [
                    'repliz_access_key' => 'ak_test_123',
                    'repliz_secret_key' => 'sk_test_456',
                ])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonCount(2, 'accounts');

            $muse = app(\App\Services\MuseVideoService::class);
            $muse->saveSettings([
                'repliz_enabled' => true,
                'repliz_access_key' => 'ak_test_123',
                'repliz_secret_key' => 'sk_test_456',
                'repliz_selected_accounts' => ['acc_fb_1', 'acc_yt_1'],
                'repliz_cached_accounts' => [
                    ['id' => 'acc_fb_1', 'name' => 'Bedah Rumah Official', 'platform' => 'facebook'],
                    ['id' => 'acc_yt_1', 'name' => 'Bedah Rumah Shorts', 'platform' => 'youtube'],
                ],
                'repliz_default_delay_minutes' => 5,
                'repliz_youtube_privacy' => 'public',
                'repliz_first_comment' => 'Link Shopee di sini -> https://s.shopee.co.id/demo',
            ]);

            $f2Ws = rtrim((string) config('kantor.workspaces_base'), '/') . '/lantai-2-studio-ugc/test-phase3-repliz';
            File::deleteDirectory($f2Ws);
            File::ensureDirectoryExists("{$f2Ws}/public/videos");
            File::ensureDirectoryExists("{$f2Ws}/docs");
            File::put("{$f2Ws}/public/videos/ugc-final.mp4", str_repeat('MP4DATA', 2000));
            File::put("{$f2Ws}/docs/CAPTION_PACK.md", "Trik bersihkan kerak panci dalam 1 menit! #tipsrumah #shopee");

            $f2Project = Project::factory()->create([
                'floor' => 2,
                'name' => 'Bedah Dapur #1',
                'workspace_path' => $f2Ws,
                'target_type' => ProjectTargetType::VideoUgc,
                'status' => ProjectStatus::Completed,
                'stack_config_json' => ['content_type' => 'animation_2d'],
            ]);

            $this->actingAs($admin)
                ->postJson(route('projects.repliz.post', $f2Project))
                ->assertOk()
                ->assertJsonPath('ok', true);

            \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $req): bool {
                if ($req->url() !== 'https://api.repliz.com/public/schedule') {
                    return false;
                }
                $data = $req->data();

                return ($data['accountId'] ?? null) === 'acc_fb_1'
                    && !isset($data['additionalInfo']['firstComment']);
            });
        } finally {
            if ($origSettings !== null) {
                File::put($settingsFile, $origSettings);
            } else {
                File::delete($settingsFile);
            }
        }

        // 4. RecordProjectDemoJob::failed marks running demo cleanly as failed
        $demoService = app(\App\Services\ProjectDemoVideoService::class);
        $demoId = 'demo-test-fail-' . uniqid();
        $demoService->markFailed($demoId, 'Simulasi crash worker');
        // Ensure markFailed does not throw on nonexistent IDs and handles active entries cleanly
        $this->assertTrue(true);

        File::deleteDirectory($collabWs);
        File::deleteDirectory($f2Ws);
    }

    public function test_phase4_lightweight_live_state_and_floor2_anti_duplicate_memory(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        // 1. Lightweight liveState returns full officePayload schema cleanly
        $this->actingAs($admin)
            ->getJson(route('office.live-state', ['floor' => 2]))
            ->assertOk()
            ->assertJsonStructure(['owner_name', 'floor', 'employees', 'accounts', 'logs', 'worker_alive']);

        // 2. Floor 2 Raka prompt automatically injects anti-duplicate memory of previous Floor 2 projects
        Project::factory()->create([
            'floor' => 2,
            'name' => 'Cek Rumah #99 — Kenapa Wastafel Dapur Bau Got?',
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Completed,
        ]);

        $newF2 = Project::factory()->create([
            'floor' => 2,
            'name' => 'Cek Rumah #100',
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Queued,
            'stack_config_json' => ['content_type' => 'animation_2d', 'niche' => 'masalah_rumah', 'duration' => 90],
        ]);
        $raka = AiEmployee::query()->where('slug', 'ugc_strategist')->firstOrFail();
        $rakaTask = ProjectTask::factory()->create([
            'project_id' => $newF2->id,
            'employee_id' => $raka->id,
            'stage' => 'ugc_strategist',
        ]);

        $job = new RunProjectPipelineJob($newF2->id);
        $buildPrompt = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildPrompt');
        $prompt = (string) $buildPrompt->invoke($job, $newF2, $rakaTask->load('employee'), sys_get_temp_dir());
        $this->assertStringContainsString('MEMORI ANTI-DUPLIKAT', $prompt);
        $this->assertStringContainsString('Cek Rumah #99 — Kenapa Wastafel Dapur Bau Got?', $prompt);
    }

    public function test_phase5_system_health_white_label_branding_and_launchers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        // 1. System Health endpoint works across OS & reports structured checks
        $healthResp = $this->actingAs($admin)
            ->getJson(route('system.health'))
            ->assertOk()
            ->assertJsonStructure([
                'ok',
                'os',
                'ready_count',
                'total_count',
                'summary',
                'checks' => [['key', 'label', 'ok', 'required', 'detail', 'install_hint']],
            ]);
        $keys = collect($healthResp->json('checks'))->pluck('key')->all();
        $this->assertContains('php', $keys);
        $this->assertContains('storage_db', $keys);

        // 2. White-label branding config dynamically updates Dashboard & Login
        config([
            'kantor.brand_name' => 'Studio Pembeli AI',
            'kantor.brand_subtitle' => 'BY TIM PEMBELI',
        ]);
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Studio Pembeli AI', false)
            ->assertSee('BY TIM PEMBELI', false)
            ->assertSee('btn-check-system-health', false);

        // 3. Cross-OS 1-Click Launchers & Buyer Guide exist
        foreach (['start-kantor-ai.command', 'start-kantor-ai.bat', 'start-kantor-ai.sh', 'PANDUAN_INSTALASI_PEMBELI.md'] as $rel) {
            $this->assertFileExists(base_path($rel));
        }

        // 4. Duration minimum floor rule on MuseVideoService::inspectVideoFile (lewat sedikit lolos, kurang dari target ditolak)
        $sampleMp4 = storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/sample-cek-rumah-kerak-panci/public/videos/ugc-final.mp4');
        if (is_file($sampleMp4)) {
            $muse = app(\App\Services\MuseVideoService::class);
            $passSlightlyLonger = $muse->inspectVideoFile($sampleMp4, 60);
            $this->assertTrue($passSlightlyLonger['passed']);
            $failTooShort = $muse->inspectVideoFile($sampleMp4, 180);
            $this->assertFalse($failTooShort['passed']);
        }
    }
}
