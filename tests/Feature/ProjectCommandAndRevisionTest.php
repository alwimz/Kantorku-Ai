<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ArtifactType;
use App\Enums\FindingCategory;
use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Jobs\RunProjectPipelineJob;
use App\Models\AiAccount;
use App\Models\AiEmployee;
use App\Models\AuditFinding;
use App\Models\Project;
use App\Models\ProjectRevision;
use App\Models\ProjectTask;
use App\Models\TaskArtifact;
use App\Models\TaskLog;
use App\Models\TaskRun;
use App\Models\User;
use App\Services\AccountQuotaService;
use App\Services\AgyRunnerService;
use App\Services\AiModelSettingsService;
use App\Services\MuseVideoService;
use App\Services\ProjectBuildService;
use App\Services\ProjectPreviewService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ProjectCommandAndRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_project_with_pdf_word_and_image_attachments(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $pdf = UploadedFile::fake()->create('brief-klien.pdf', 120, 'application/pdf');
        $docx = UploadedFile::fake()->create(
            'spesifikasi.docx',
            90,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
        $image = UploadedFile::fake()->image('desain-referensi.png', 400, 300);

        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Sistem Booking Klinik',
            'target_type' => 'fullstack_web_mobile',
            'stack_preset' => 'laravel_flutter',
            'brief' => 'Bangun web admin klinik dan aplikasi mobile booking pasien lengkap dengan notifikasi.',
            'attachments' => [$pdf, $docx, $image],
        ]);

        $project = Project::query()->firstOrFail();

        $response->assertRedirect(route('dashboard', ['project' => $project->id]));
        $this->assertSame(ProjectStatus::Queued, $project->status);
        $this->assertCount(6, $project->tasks);
        $this->assertCount(3, $project->artifacts);
        Queue::assertPushed(RunProjectPipelineJob::class, fn (RunProjectPipelineJob $job): bool => $job->projectId === $project->id);

        foreach ($project->artifacts as $artifact) {
            $this->assertSame(ArtifactType::BriefAttachment, $artifact->type);
            Storage::disk('local')->assertExists($artifact->file_path);

            $this->actingAs($admin)
                ->get(route('projects.artifacts.download', [$project, $artifact]))
                ->assertOk();
        }
    }

    public function test_invalid_file_extensions_are_rejected_on_project_creation(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');

        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Proyek Uji Keamanan',
            'target_type' => 'web_only',
            'stack_preset' => 'laravel_tailwind',
            'brief' => 'Menguji validasi MIME dan ekstensi file berbahaya.',
            'attachments' => [$badFile],
        ]);

        $response->assertSessionHasErrors('attachments.0');
        $this->assertDatabaseCount('projects', 0);
        Queue::assertNothingPushed();
    }

    public function test_admin_can_submit_client_revision_with_attachment_and_poll_live_state(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $project = Project::factory()->create([
            'status' => ProjectStatus::Building,
            'revision_count' => 0,
        ]);

        $screenshot = UploadedFile::fake()->image('revisi-klien.jpg', 390, 844);

        $response = $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'target_employee_slug' => 'uiux',
            'instructions' => 'Klien minta tombol header lebih kontras dan tambah kolom nomor WhatsApp.',
            'attachments' => [$screenshot],
        ]);

        $response->assertRedirect(route('dashboard', ['project' => $project->id]));

        $project->refresh();
        $this->assertSame(ProjectStatus::NeedsRevision, $project->status);
        $this->assertSame(1, $project->revision_count);
        $this->assertDatabaseHas('project_revisions', [
            'project_id' => $project->id,
            'revision_number' => 1,
            'target_employee_slug' => 'uiux',
        ]);
        Queue::assertPushed(RunProjectPipelineJob::class, fn (RunProjectPipelineJob $job): bool => $job->projectId === $project->id);

        $artifact = TaskArtifact::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame(ArtifactType::RevisionAttachment, $artifact->type);
        Storage::disk('local')->assertExists($artifact->file_path);

        $liveResponse = $this->actingAs($admin)
            ->getJson(route('office.live-state', ['project' => $project->id]));

        $liveResponse->assertOk()
            ->assertJsonPath('active_project.id', $project->id)
            ->assertJsonPath('active_project.revision_count', 1)
            ->assertJsonStructure([
                'owner_name',
                'progress_percent',
                'accounts',
                'employees',
                'logs',
            ]);
    }

    public function test_admin_can_resume_any_project_from_project_list(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $project = Project::factory()->create([
            'status' => ProjectStatus::Queued,
            'current_stage' => 'pm',
        ]);

        $response = $this->actingAs($admin)->post(route('projects.resume', $project));

        $response->assertRedirect(route('dashboard', ['project' => $project->id]));
        Queue::assertPushed(RunProjectPipelineJob::class, fn (RunProjectPipelineJob $job): bool => $job->projectId === $project->id);

        $this->actingAs($admin)
            ->get(route('dashboard', ['project' => $project->id]))
            ->assertOk()
            ->assertSee($project->name)
            ->assertSee('Daftar Proyek Klien');
    }

    public function test_admin_can_browse_project_folder_files_screenshots_and_block_path_traversal(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $wsPath = rtrim((string) config('kantor.workspaces_base'), '/').'/test-folder-explorer';
        File::ensureDirectoryExists("{$wsPath}/docs");
        File::put("{$wsPath}/docs/PRD.md", "# PRD Test\nKonten asli.");
        File::put("{$wsPath}/.env", 'SECRET_KEY=do-not-expose');

        $project = Project::factory()->create([
            'workspace_path' => $wsPath,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $workspaceResponse = $this->actingAs($admin)
            ->getJson(route('projects.workspace', $project));

        $workspaceResponse->assertOk()
            ->assertJsonPath('project.id', $project->id)
            ->assertJsonCount(1, 'files')
            ->assertJsonPath('files.0.relative_path', 'docs/PRD.md');

        $filePreview = $this->actingAs($admin)
            ->getJson(route('projects.workspace.file', ['project' => $project->id, 'path' => 'docs/PRD.md']));

        $filePreview->assertOk()
            ->assertJsonPath('name', 'PRD.md')
            ->assertJsonPath('content', "# PRD Test\nKonten asli.");

        // Security checks: block .env and directory traversal
        $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project->id, 'path' => '.env']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project->id, 'path' => '../.env']))
            ->assertForbidden();

        $zipResponse = $this->actingAs($admin)
            ->get(route('projects.workspace.zip', $project));
        $zipResponse->assertOk();

        File::deleteDirectory($wsPath);
    }

    public function test_admin_can_create_web_only_project_with_expanded_language_stack(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Portal Berita Cepat',
            'target_type' => 'web_only',
            'stack_preset' => 'php_native',
            'brief' => 'Bangun portal berita ringan menggunakan PHP Native dan Tailwind CSS.',
        ]);

        $project = Project::query()->where('name', 'Portal Berita Cepat')->firstOrFail();
        $response->assertRedirect(route('dashboard', ['project' => $project->id]));
        $this->assertSame('php_native', $project->stack_config_json['preset'] ?? null);
        $this->assertSame(
            Project::buildWorkspacePath(1, (int) $project->id, 'Portal Berita Cepat'),
            $project->workspace_path
        );
        $this->assertStringContainsString('/lantai-1-software-house/', (string) $project->workspace_path);
    }

    public function test_workspace_endpoint_exposes_preview_apk_metadata_and_protects_apk_downloads(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $wsPath = rtrim((string) config('kantor.workspaces_base'), '/').'/test-preview-apk';
        File::ensureDirectoryExists("{$wsPath}/public");
        File::ensureDirectoryExists("{$wsPath}/build/app/outputs/flutter-apk");
        File::put("{$wsPath}/public/index.php", '<?php echo "OK";');
        File::put("{$wsPath}/pubspec.yaml", "name: demo_mobile\n");
        File::put("{$wsPath}/build/app/outputs/flutter-apk/app-release.apk", 'APKDATA');

        $project = Project::factory()->create([
            'workspace_path' => $wsPath,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $res = $this->actingAs($admin)->getJson(route('projects.workspace', $project));
        $res->assertOk()
            ->assertJsonPath('preview.supported', true)
            ->assertJsonPath('preview.stack_label', 'PHP / Static Web (public/)')
            ->assertJsonPath('apk.supported', true)
            ->assertJsonPath('apk.apks.0.name', 'app-release.apk');

        $this->actingAs($admin)
            ->get(route('projects.apk.download', ['project' => $project->id, 'path' => 'build/app/outputs/flutter-apk/app-release.apk']))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('projects.apk.download', ['project' => $project->id, 'path' => '../secret.apk']))
            ->assertForbidden();

        File::deleteDirectory($wsPath);
    }

    public function test_live_state_logs_use_wib_timezone_and_match_employee_completion_status(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $project = Project::factory()->create([
            'status' => ProjectStatus::Building,
            'current_stage' => 'backend',
        ]);

        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $pm->id,
            'stage' => 'planning',
            'status' => TaskStatus::Passed,
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => 'pm',
            'employee_name' => 'Iyan',
            'role_title' => 'Product Manager (PM)',
            'level' => 'info',
            'message' => 'Memulai Menyusun PRD',
        ]);

        $liveRes = $this->actingAs($admin)->getJson(route('office.live-state', ['project' => $project->id]));
        $liveRes->assertOk()
            ->assertJsonPath('logs.0.work_state', 'done');

        $this->assertStringEndsWith(' WIB', (string) $liveRes->json('logs.0.time'));
    }

    public function test_admin_can_submit_auto_or_multi_employee_client_revision(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $webProject = Project::factory()->create([
            'target_type' => ProjectTargetType::WebOnly,
            'status' => ProjectStatus::ReadyForReview,
            'revision_count' => 0,
        ]);

        // 1. Auto triage when unsure which employee is needed -> schedules Iyan, Winda, Alif, Adi in order
        $this->actingAs($admin)->post(route('projects.revisions.store', $webProject), [
            'revision_mode' => 'auto',
            'instructions' => 'Klien minta ubah tampilan checkout dan tambah diskon voucher otomatis.',
        ])->assertRedirect(route('dashboard', ['project' => $webProject->id]));

        $this->assertDatabaseHas('project_revisions', [
            'project_id' => $webProject->id,
            'revision_number' => 1,
            'target_employee_slug' => 'auto',
        ]);

        $autoTasks = ProjectTask::query()
            ->where('project_id', $webProject->id)
            ->with('employee')
            ->orderBy('id')
            ->get()
            ->map(fn (ProjectTask $t): string => $t->employee?->slug ?? '')
            ->all();

        $this->assertSame(['pm', 'uiux', 'backend', 'qa'], $autoTasks);

        // 2. Manual multi-employee selection (Winda + Alif + QA re-check)
        $this->actingAs($admin)->post(route('projects.revisions.store', $webProject), [
            'revision_mode' => 'manual',
            'target_employee_slugs' => ['backend', 'uiux'],
            'include_qa_check' => '1',
            'instructions' => 'Perbaiki halaman profil & responsivitas mobile.',
        ])->assertRedirect(route('dashboard', ['project' => $webProject->id]));

        $this->assertDatabaseHas('project_revisions', [
            'project_id' => $webProject->id,
            'revision_number' => 2,
            'target_employee_slug' => 'uiux,backend,qa',
        ]);
    }

    public function test_mobile_only_project_still_schedules_backend_api_task(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Aplikasi Toko Online',
            'target_type' => ProjectTargetType::MobileOnly->value,
            'stack_preset' => 'flutter_laravel',
            'database_engine' => 'postgresql',
            'brief' => 'Aplikasi toko online mobile lengkap dengan keranjang & checkout.',
        ])->assertRedirect();

        $project = Project::query()->where('name', 'Aplikasi Toko Online')->firstOrFail();
        $tasksBySlug = $project->tasks()->with('employee')->get()->keyBy(fn (ProjectTask $t): string => $t->employee?->slug ?? '');

        $this->assertSame('postgresql', $project->stack_config_json['database'] ?? null);
        $this->assertSame(TaskStatus::Pending, $tasksBySlug['backend']->status);
        $this->assertSame(TaskStatus::Pending, $tasksBySlug['mobile']->status);

        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Kalkulator Offline Mobile',
            'target_type' => ProjectTargetType::MobileOnly->value,
            'stack_preset' => 'flutter_only',
            'database_engine' => 'none',
            'brief' => 'Aplikasi kalkulator offline sederhana tanpa server atau database.',
        ])->assertRedirect();

        $offlineProject = Project::query()->where('name', 'Kalkulator Offline Mobile')->firstOrFail();
        $offlineTasks = $offlineProject->tasks()->with('employee')->get()->keyBy(fn (ProjectTask $t): string => $t->employee?->slug ?? '');

        $this->assertSame(TaskStatus::Skipped, $offlineTasks['backend']->status);
        $this->assertSame(TaskStatus::Pending, $offlineTasks['mobile']->status);

        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Game Petualangan Offline HP',
            'target_type' => ProjectTargetType::MobileOnly->value,
            'stack_preset' => 'flutter_only',
            'database_engine' => 'local_device',
            'brief' => 'Game platformer android offline yang menyimpan skor dan progres ke memori HP.',
        ])->assertRedirect();

        $localDeviceProject = Project::query()->where('name', 'Game Petualangan Offline HP')->firstOrFail();
        $localTasks = $localDeviceProject->tasks()->with('employee')->get()->keyBy(fn (ProjectTask $t): string => $t->employee?->slug ?? '');

        $this->assertSame('local_device', $localDeviceProject->stack_config_json['database'] ?? null);
        $this->assertSame(TaskStatus::Skipped, $localTasks['backend']->status);
        $this->assertSame(TaskStatus::Pending, $localTasks['mobile']->status);

        $job = new RunProjectPipelineJob($project->id);
        $alifPrompt = $job->buildPrompt($project, $tasksBySlug['backend'], $project->workspace_path);
        $this->assertStringContainsString('DILARANG KERAS** membuat **Admin Web Portal', $alifPrompt);

        $localJob = new RunProjectPipelineJob($localDeviceProject->id);
        $iwarLocalPrompt = $localJob->buildPrompt($localDeviceProject, $localTasks['mobile'], $localDeviceProject->workspace_path);
        $this->assertStringContainsString('Apps Offline', $iwarLocalPrompt);

        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Portal + Mobile Next Flutter',
            'target_type' => ProjectTargetType::FullstackWebMobile->value,
            'stack_preset' => 'nextjs_flutter',
            'database_engine' => 'postgresql',
            'brief' => 'Bangun portal web Next.js dan aplikasi Android Flutter lengkap.',
        ])->assertRedirect();

        $fsProject = Project::query()->where('name', 'Portal + Mobile Next Flutter')->firstOrFail();
        $this->assertSame('nextjs_flutter', $fsProject->stack_config_json['preset'] ?? null);
    }

    public function test_mobile_only_preview_detects_mobile_app_subfolder_and_never_falls_back_to_laravel_web_admin(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/mobile-app-preview-test';
        File::ensureDirectoryExists("{$ws}/backend-api");
        File::put("{$ws}/backend-api/artisan", '<?php // artisan');
        File::ensureDirectoryExists("{$ws}/mobile-app/android");
        File::put("{$ws}/mobile-app/pubspec.yaml", "name: test_game\n");
        File::put("{$ws}/mobile-app/android/gradlew", "#!/bin/sh\n");

        $builds = app(ProjectBuildService::class);
        $previews = app(ProjectPreviewService::class);

        $mobileRoot = $builds->detectMobileRoot($ws);
        $this->assertSame('flutter', $mobileRoot['type'] ?? null);
        $this->assertSame("{$ws}/mobile-app", $mobileRoot['path'] ?? null);

        $beforeWeb = $previews->detectWebStack($ws, false);
        $this->assertSame('flutter_web_pending', $beforeWeb['type']);
        $this->assertStringNotContainsString('Laravel', $beforeWeb['label']);

        File::ensureDirectoryExists("{$ws}/mobile-app/build/web");
        File::put("{$ws}/mobile-app/build/web/index.html", '<html>Flutter Web</html>');

        $afterWeb = $previews->detectWebStack($ws, false);
        $this->assertSame('flutter_web', $afterWeb['type']);
        $this->assertSame("{$ws}/mobile-app/build/web", $afterWeb['doc_root']);
        $this->assertSame("{$ws}/backend-api", $afterWeb['api_root']);
    }

    public function test_floor1_machine_ui_and_mobile_score_under_100_blocks_soft_qa_pass(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/ui-gate-strict-test';
        File::ensureDirectoryExists("{$ws}/docs/audit-ui");
        File::put("{$ws}/docs/QA_REPORT.md", "Skor: 10.0/10\nVERDICT: PASS\n");
        File::put("{$ws}/docs/AUDIT_REPORT.md", "VERDICT: PASS\n");
        File::put("{$ws}/docs/audit-ui/mobile-summary.json", json_encode([
            'ok' => true,
            'auto_mobile_score' => 78,
            'auto_issues' => ['rich_raster_assets_count < 2'],
        ]));

        $project = Project::factory()->create([
            'floor' => 1,
            'workspace_path' => $ws,
        ]);

        $this->assertTrue(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));

        File::put("{$ws}/docs/audit-ui/mobile-summary.json", json_encode([
            'ok' => true,
            'auto_mobile_score' => 96,
            'auto_issues' => [],
        ]));

        $this->assertTrue(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));

        File::put("{$ws}/docs/audit-ui/mobile-summary.json", json_encode([
            'ok' => true,
            'auto_mobile_score' => 100,
            'auto_issues' => [],
        ]));

        $this->assertFalse(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));
    }

    public function test_admin_can_stop_active_project_pipeline_and_resume_later(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $project = Project::factory()->create([
            'status' => ProjectStatus::Building,
            'current_stage' => 'backend',
        ]);

        $alif = AiEmployee::query()->where('slug', 'backend')->firstOrFail();
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();

        $runningTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $alif->id,
            'stage' => 'building',
            'status' => TaskStatus::Running,
        ]);

        $pendingTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.stop', $project))
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $this->assertSame(ProjectStatus::Failed, $project->fresh()->status);
        $this->assertSame(TaskStatus::Failed, $runningTask->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $pendingTask->fresh()->status);
        $this->assertTrue(AgyRunnerService::isStopRequested($project->id));

        // Ensure resume clears the stop flag cleanly
        $this->actingAs($admin)
            ->post(route('projects.resume', $project))
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $this->assertFalse(AgyRunnerService::isStopRequested($project->id));
        $this->assertSame(ProjectStatus::Queued, $project->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $runningTask->fresh()->status);
    }

    public function test_admin_can_mark_project_completed_and_still_submit_revision_afterwards(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $project = Project::factory()->create([
            'status' => ProjectStatus::ReadyForReview,
            'target_type' => ProjectTargetType::WebOnly,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.complete', $project))
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $this->assertSame(ProjectStatus::Completed, $project->fresh()->status);

        $liveAfterComplete = $this->actingAs($admin)->getJson(route('office.live-state', ['project' => $project->id]));
        $liveAfterComplete->assertOk()
            ->assertJsonPath('active_project', null)
            ->assertJsonPath('progress_percent', 0);

        $this->actingAs($admin)
            ->post(route('projects.revisions.store', $project), [
                'revision_mode' => 'manual',
                'target_employee_slugs' => ['backend'],
                'include_qa_check' => true,
                'instructions' => 'Tambah fitur ekspor Excel setelah selesai ditandai Bos Alwi.',
            ])
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $this->assertSame(ProjectStatus::NeedsRevision, $project->fresh()->status);
        $this->assertSame(1, $project->fresh()->revision_count);

        $liveAfterRevise = $this->actingAs($admin)->getJson(route('office.live-state', ['project' => $project->id]));
        $liveAfterRevise->assertOk()
            ->assertJsonPath('active_project.id', $project->id);
    }

    public function test_resume_schedules_autofix_for_unresolved_security_audit_findings(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $ws = sys_get_temp_dir().'/kantor-sec-resume-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/docs/AUDIT_REPORT.md", "### AUD-01 — Bypass Bayar\n- **severity:** `critical`\n- **title:** Bypass\n- **description:** Bug in lib/main.dart and api\n\nVERDICT: FAIL\n");

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'status' => ProjectStatus::NeedsRevision,
            'revision_count' => 3,
            'max_revisions' => 3,
        ]);

        $ikram = AiEmployee::query()->where('slug', 'security')->firstOrFail();
        ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $ikram->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Passed,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.resume', $project))
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $project->refresh();
        $this->assertSame(ProjectStatus::NeedsRevision, $project->status);
        $this->assertGreaterThan(3, $project->max_revisions);

        $pendingSlugs = $project->tasks()
            ->where('status', TaskStatus::Pending)
            ->with('employee')
            ->orderBy('id')
            ->get()
            ->pluck('employee.slug')
            ->all();

        $this->assertSame(['backend', 'mobile', 'qa', 'security'], $pendingSlugs);

        // Auto revision focused purely on Mobile UI/UX screens (e.g. menu notifikasi) must route to Winda->Iwar->Adi without Alif
        $uiProject = Project::factory()->create([
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'status' => ProjectStatus::ReadyForReview,
            'workspace_path' => $ws,
            'revision_count' => 0,
        ]);

        $uiRevisionRes = $this->actingAs($admin)->post(route('projects.revisions.store', $uiProject), [
            'revision_mode' => 'auto',
            'instructions' => 'tab menu di halaman notifikasi kurang rapi dan kurang bagus tampilan ui ux nya',
        ]);
        $uiRevisionRes->assertRedirect(route('dashboard', ['project' => $uiProject->id]));

        $latestRevisionSlugs = $uiProject->tasks()
            ->whereIn('stage', ['revision', 'auditing'])
            ->with('employee')
            ->orderByRaw("CASE WHEN stage = 'revision' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get()
            ->pluck('employee.slug')
            ->all();
        $this->assertSame(['uiux', 'mobile', 'qa'], $latestRevisionSlugs);

        File::deleteDirectory($ws);
    }

    public function test_flutter_web_staleness_detection_triggers_when_dart_source_is_newer(): void
    {
        $ws = sys_get_temp_dir().'/kantor-flutter-stale-'.uniqid();
        File::makeDirectory("{$ws}/lib", 0755, true);
        File::makeDirectory("{$ws}/build/web", 0755, true);
        File::put("{$ws}/pubspec.yaml", "name: test_app\n");
        File::put("{$ws}/lib/main.dart", "void main() {}\n");
        File::put("{$ws}/build/web/index.html", "<html></html>\n");
        File::put("{$ws}/build/web/main.dart.js", "// built\n");

        $now = time();
        touch("{$ws}/pubspec.yaml", $now - 120);
        touch("{$ws}/lib/main.dart", $now - 120);
        touch("{$ws}/build/web/main.dart.js", $now - 60);

        $builds = app(ProjectBuildService::class);
        $this->assertFalse($builds->isFlutterWebStale($ws));

        touch("{$ws}/lib/main.dart", $now);
        $this->assertTrue($builds->isFlutterWebStale($ws));

        File::makeDirectory("{$ws}/docs", 0755, true);
        File::put("{$ws}/docs/QA_REPORT.md", "Iterasi 12:\nVERDICT: FAIL\n\nIterasi 13:\nVERDICT: PASS\n");
        $project = Project::factory()->create(['floor' => 1, 'workspace_path' => $ws]);
        $this->assertFalse(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));

        File::put("{$ws}/docs/QA_REPORT.md", "Iterasi 13:\nVERDICT: PASS\n\nIterasi 14:\n| **QA-14-01** | `uiux` | **HIGH** | `lib/core/widgets/app_tab_bar.dart#L99-L141` | Badge tinggi 46px | Hapus alignment: Alignment.center |\n\nVERDICT: FAIL\n");
        File::put("{$ws}/docs/AUDIT_REPORT.md", "Audit:\nVERDICT: PASS\n");
        $this->assertTrue(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));

        $this->seed(DatabaseSeeder::class);
        $mobileOnly = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $ws,
            'revision_count' => 14,
            'max_revisions' => 16,
        ]);
        AuditFinding::query()->create([
            'project_id' => $mobileOnly->id,
            'category' => FindingCategory::Security,
            'severity' => FindingSeverity::High,
            'title' => '[AUD-01] Old security item already fixed in AUDIT_REPORT',
            'description' => 'Old backend/api description',
            'status' => FindingStatus::Open,
        ]);

        RunProjectPipelineJob::scheduleAuditResumeIfUnresolved($mobileOnly);
        $scheduledTasks = $mobileOnly->tasks()->with('employee')->orderBy('id')->get();
        $this->assertSame(['mobile', 'qa'], $scheduledTasks->pluck('employee.slug')->all());
        $this->assertStringContainsString('QA-14-01', (string) $scheduledTasks->first()->instructions);
        $this->assertStringNotContainsString('AUD-01', (string) $scheduledTasks->first()->instructions);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $wsRes = $this->actingAs($admin)->get(route('projects.workspace', $mobileOnly));
        $wsRes->assertOk()
            ->assertJsonPath('findings.0.status', 'open')
            ->assertJsonPath('findings.0.status_label', 'Belum Selesai')
            ->assertJsonPath('findings.1.status', 'fixed')
            ->assertJsonPath('findings.1.status_label', 'Selesai / Terverifikasi');

        File::deleteDirectory($ws);
    }

    public function test_stop_and_resume_releases_stale_lock_and_resumes_interrupted_employee_not_security(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        config()->set('kantor.driver', 'mock');

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $ws = sys_get_temp_dir().'/kantor-lock-resume-'.uniqid();

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::NeedsRevision,
            'current_stage' => 'backend',
        ]);

        $alif = AiEmployee::query()->where('slug', 'backend')->firstOrFail();
        $ikram = AiEmployee::query()->where('slug', 'security')->firstOrFail();

        $interruptedTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $alif->id,
            'stage' => 'revision',
            'status' => TaskStatus::Running,
        ]);

        ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $ikram->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Pending,
        ]);

        // Simulate orphaned lock from an earlier killed worker (no PID file on disk)
        $orphanLock = Cache::lock("kantor-pipeline-run-{$project->id}", 7200);
        $this->assertTrue($orphanLock->get());

        $this->actingAs($admin)->post(route('projects.stop', $project))->assertRedirect();
        $this->assertSame('backend', $project->fresh()->current_stage);
        $this->assertSame(TaskStatus::Failed, $interruptedTask->fresh()->status);

        // Even if lock gets acquired erroneously without PID file, handle()/resume() still unblocks cleanly
        $this->actingAs($admin)->post(route('projects.resume', $project))->assertRedirect();
        $this->assertSame('backend', $project->fresh()->current_stage);
        $this->assertSame(TaskStatus::Pending, $interruptedTask->fresh()->status);

        Cache::lock("kantor-pipeline-run-{$project->id}", 7200)->get();
        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));
        $this->assertSame(TaskStatus::Passed, $interruptedTask->fresh()->status);

        File::deleteDirectory($ws);
    }

    public function test_manual_revision_creates_normal_owner_log_without_clutter_banner(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $project = Project::factory()->create([
            'status' => ProjectStatus::NeedsRevision,
            'brief' => 'Bangun toko online lengkap dengan dashboard.',
        ]);

        $this->actingAs($admin)
            ->post(route('projects.revisions.store', $project), [
                'revision_mode' => 'manual',
                'target_employee_slugs' => ['uiux'],
                'include_qa_check' => true,
                'instructions' => 'upgrade ui ux halaman checkout',
            ])
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $this->assertDatabaseHas('task_logs', [
            'project_id' => $project->id,
            'employee_slug' => 'owner',
            'employee_name' => 'Bos Alwi',
            'role_title' => 'Revisi Manual',
        ]);

        $liveState = $this->actingAs($admin)
            ->getJson(route('office.live-state', ['project' => $project->id]))
            ->assertOk();

        $ownerLog = collect($liveState->json('logs'))->firstWhere('employee_slug', 'owner');
        $this->assertNotNull($ownerLog);
        $this->assertStringContainsString('Manual', $ownerLog['message']);
        $this->assertStringContainsString('upgrade ui ux halaman checkout', $ownerLog['message']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['project' => $project->id]))
            ->assertOk()
            ->assertSee('data-log-filter="owner"', false)
            ->assertDontSee('id="log-boss-instruction"', false);
    }

    public function test_adi_and_ikram_autofix_revisions_scope_only_relevant_findings_and_target_files(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $ws = sys_get_temp_dir().'/kantor-scoped-fix-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/docs/AUDIT_REPORT.md", "VERDICT: FAIL\n");
        File::put("{$ws}/docs/QA_REPORT.md", "VERDICT: FAIL\n");

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'status' => ProjectStatus::NeedsRevision,
            'brief' => 'BRIEF RAHASIA AWAL YANG TIDAK BOLEH MEMBUAT PEKERJA SCAN SEMUA FILE',
        ]);

        AuditFinding::query()->create([
            'project_id' => $project->id,
            'category' => FindingCategory::Security,
            'severity' => FindingSeverity::Critical,
            'title' => '[AUD-01] Simulator Payment Tanpa Guard',
            'description' => 'Batasi simulator pembayaran di PaymentController.',
            'file_ref' => 'backend-api/app/Http/Controllers/PaymentController.php',
            'status' => FindingStatus::Open,
        ]);

        AuditFinding::query()->create([
            'project_id' => $project->id,
            'category' => FindingCategory::Uiux,
            'severity' => FindingSeverity::High,
            'title' => '[QA-01] Tombol Header Mobile Overflow',
            'description' => 'Perbaiki lebar tombol di resources/views/checkout.blade.php agar responsif.',
            'file_ref' => 'resources/views/checkout.blade.php',
            'status' => FindingStatus::Open,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.resume', $project))
            ->assertRedirect(route('dashboard', ['project' => $project->id]));

        $revisionTasks = $project->tasks()
            ->where('stage', 'revision')
            ->with('employee')
            ->get()
            ->keyBy(fn (ProjectTask $t): string => $t->employee?->slug ?? '');

        $this->assertTrue($revisionTasks->has('backend'));
        $this->assertTrue($revisionTasks->has('uiux'));
        $this->assertFalse($revisionTasks->has('mobile'));

        $job = new RunProjectPipelineJob($project->id);
        $backendPrompt = $job->buildPrompt($project, $revisionTasks['backend'], $ws);
        $uiuxPrompt = $job->buildPrompt($project, $revisionTasks['uiux'], $ws);

        $this->assertStringContainsString('TARGET FILE WAJIB FOKUS', $backendPrompt);
        $this->assertStringContainsString('backend-api/app/Http/Controllers/PaymentController.php', $backendPrompt);
        $this->assertStringNotContainsString('resources/views/checkout.blade.php', $backendPrompt);
        $this->assertStringNotContainsString('BRIEF RAHASIA AWAL YANG TIDAK BOLEH', $backendPrompt);
        $this->assertStringNotContainsString('DILARANG KERAS** mengecek semua file workspace', $backendPrompt);
        $this->assertStringContainsString('MENYELURUH ke seluruh proyek sampai detail kecil', $backendPrompt);

        $this->assertStringContainsString('resources/views/checkout.blade.php', $uiuxPrompt);
        $this->assertStringNotContainsString('PaymentController.php', $uiuxPrompt);

        File::deleteDirectory($ws);
    }

    public function test_dashboard_prioritizes_actively_running_project_over_newer_failed_project(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $running = Project::factory()->create([
            'floor' => 2,
            'name' => 'UGC Sedang Jalan',
            'status' => ProjectStatus::Building,
            'current_stage' => 'ugc_producer',
        ]);

        Project::factory()->create([
            'floor' => 2,
            'name' => 'UGC Gagal Lebih Baru',
            'status' => ProjectStatus::Failed,
            'current_stage' => 'ugc_strategist',
        ]);

        $this->actingAs($admin)
            ->getJson(route('office.live-state', ['floor' => 2]))
            ->assertOk()
            ->assertJsonPath('active_project.id', $running->id)
            ->assertJsonPath('active_project.action_mode', 'stop');

        $stalledRev = Project::factory()->create([
            'floor' => 1,
            'name' => 'Proyek Mentok Batas Auto-Fix',
            'status' => ProjectStatus::NeedsRevision,
            'current_stage' => 'security',
        ]);
        $ikram = AiEmployee::query()->where('slug', 'security')->firstOrFail();
        ProjectTask::factory()->create([
            'project_id' => $stalledRev->id,
            'employee_id' => $ikram->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Passed,
        ]);

        $this->actingAs($admin)
            ->getJson(route('office.live-state', ['floor' => 1, 'project' => $stalledRev->id]))
            ->assertOk()
            ->assertJsonPath('active_project.action_mode', 'resume')
            ->assertJsonPath('progress_percent', 95);
    }

    public function test_admin_can_delete_project_safely_and_dashboard_shows_confirmation_modal_without_muse_ai(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $wsBase = rtrim((string) config('kantor.workspaces_base'), '/');
        File::ensureDirectoryExists($wsBase);
        $safeWorkspace = $wsBase.'/hapus-uji-'.uniqid();
        File::ensureDirectoryExists("{$safeWorkspace}/docs");
        File::put("{$safeWorkspace}/docs/UGC_SCRIPT.md", 'Halo kak');

        $f2Project = Project::factory()->create([
            'floor' => 2,
            'name' => 'Proyek UGC Siap Hapus',
            'slug' => 'hapus-uji-slug',
            'workspace_path' => $safeWorkspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::ReadyForReview,
        ]);
        $raka = AiEmployee::query()->where('slug', 'ugc_strategist')->firstOrFail();
        ProjectTask::factory()->create([
            'project_id' => $f2Project->id,
            'employee_id' => $raka->id,
            'stage' => 'planning',
            'status' => TaskStatus::Passed,
        ]);
        Storage::disk('local')->put("projects/{$f2Project->slug}/attachments/foto.jpg", 'fake-img');

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('id="delete-project-modal"', false)
            ->assertSee('Hapus Proyek Permanen?', false)
            ->assertDontSee('id="folder-complete-form"', false)
            ->assertDontSee('id="folder-btn-revision"', false)
            ->assertDontSee('id="folder-delete-btn"', false)
            ->assertDontSee('Muse AI');

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $f2Project))
            ->assertRedirect(route('dashboard', ['floor' => 2]));

        $this->assertDatabaseMissing('projects', ['id' => $f2Project->id]);
        $this->assertFalse(File::isDirectory($safeWorkspace));
        $this->assertFalse(Storage::disk('local')->exists("projects/{$f2Project->slug}/attachments/foto.jpg"));

        // Safety: workspace path outside workspaces_base must never be deleted
        $outsideDir = sys_get_temp_dir().'/kantor-outside-guard-'.uniqid();
        File::ensureDirectoryExists($outsideDir);
        File::put("{$outsideDir}/keep.txt", 'protected');

        $outsideProject = Project::factory()->create([
            'floor' => 1,
            'name' => 'Proyek Luar Sandbox',
            'workspace_path' => $outsideDir,
            'status' => ProjectStatus::Completed,
        ]);

        $this->actingAs($admin)
            ->delete(route('projects.destroy', $outsideProject))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('projects', ['id' => $outsideProject->id]);
        $this->assertTrue(File::isDirectory($outsideDir));
        File::deleteDirectory($outsideDir);
    }

    public function test_agy_runner_fails_over_immediately_when_quota_error_hangs_stream(): void
    {
        $this->seed(DatabaseSeeder::class);

        $runner = app(AgyRunnerService::class);
        $this->assertTrue($runner->isRateLimited('Individual quota reached. Please upgrade your subscription to increase your limits. Resets in 75h8m9s.'));
        $this->assertSame(4509, AgyRunnerService::parseCooldownMinutes('Individual quota reached. Resets in 75h8m9s.'));

        $tmpDir = sys_get_temp_dir().'/kantor-quota-test-'.uniqid();
        File::ensureDirectoryExists($tmpDir);
        $fakeAgy = "{$tmpDir}/fake-agy";
        $attemptLog = "{$tmpDir}/attempts.txt";
        file_put_contents($fakeAgy, <<<BASH
#!/usr/bin/env bash
echo "\$HOME" >> "{$attemptLog}"
COUNT=\$(wc -l < "{$attemptLog}" | tr -d ' ')
if [ "\$COUNT" -eq 1 ]; then
  echo '{"error":"Individual quota reached. Please upgrade your subscription to increase your limits. Resets in 75h8m9s."}'
  sleep 20
  exit 0
fi
echo '{"event":"result","result":{"response":"Selesai di Akun Pro 2","usage":{"input_tokens":10,"output_tokens":20}}}'
exit 0
BASH);
        chmod($fakeAgy, 0755);

        config()->set('kantor.driver', 'cli');
        config()->set('kantor.agy_binary', $fakeAgy);
        config()->set('kantor.idle_timeout_seconds', 10);

        $acc1 = AiAccount::query()->where('priority', 1)->firstOrFail();
        $acc2 = AiAccount::query()->where('priority', 2)->firstOrFail();
        $acc1->update(['status' => AccountStatus::Active, 'cooldown_until' => null]);
        $acc2->update(['status' => AccountStatus::Active, 'cooldown_until' => null]);

        $project = Project::factory()->create(['floor' => 2, 'workspace_path' => $tmpDir]);
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $task = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $dito->id]);

        $run = $runner->runTaskWithFailover($task, 'Test prompt', $tmpDir, 50);

        $this->assertSame(RunStatus::Success, $run->status);
        $this->assertSame($acc2->id, $run->ai_account_id);
        $acc1->refresh();
        $this->assertSame(AccountStatus::Cooldown, $acc1->status);
        $this->assertTrue($acc1->cooldown_until?->greaterThan(now()->addHours(70)));

        File::deleteDirectory($tmpDir);
    }

    public function test_organize_workspaces_command_cleans_junk_and_groups_autopilot_by_date(): void
    {
        $base = rtrim((string) config('kantor.workspaces_base'), '/');
        $oldFinished = "{$base}/toko-sepatu-abcde";
        $oldAutopilot = "{$base}/autopilot-l2-9-30-nov-2026-xyz12";
        $junkTest = "{$base}/kisah-malam-90s-zzzzz";
        $orphanDir = "{$base}/proyek-sudah-dihapus-12345";
        $activeDir = "{$base}/sedang-kerja-99999";

        File::ensureDirectoryExists("{$oldFinished}/docs");
        File::put("{$oldFinished}/docs/README.md", 'OK');
        File::ensureDirectoryExists("{$oldAutopilot}/docs");
        File::put("{$oldAutopilot}/docs/UGC_SCRIPT.md", "# Naskah\n**Judul:** Rahasia Laut Dalam\n");
        File::ensureDirectoryExists($junkTest);
        File::ensureDirectoryExists($orphanDir);
        File::ensureDirectoryExists($activeDir);

        $finishedProject = Project::factory()->create([
            'floor' => 1,
            'name' => 'Toko Sepatu Keren',
            'workspace_path' => $oldFinished,
            'status' => ProjectStatus::Completed,
        ]);

        $autopilotProject = Project::factory()->create([
            'floor' => 2,
            'name' => 'Autopilot L2 #9 — 30 Nov 2026',
            'stack_config_json' => ['preset' => 'ugc_autopilot'],
            'workspace_path' => $oldAutopilot,
            'status' => ProjectStatus::Completed,
        ]);

        $activeProject = Project::factory()->create([
            'floor' => 2,
            'name' => 'Sedang Jalan',
            'workspace_path' => $activeDir,
            'status' => ProjectStatus::Building,
        ]);

        $this->artisan('kantor:organize-workspaces')->assertExitCode(0);

        $expectedFinished = Project::buildWorkspacePath(1, (int) $finishedProject->id, 'Toko Sepatu Keren', $finishedProject->created_at, false);
        $expectedAutopilot = Project::buildWorkspacePath(2, (int) $autopilotProject->id, 'Rahasia Laut Dalam', $autopilotProject->created_at, true);
        $this->assertSame($expectedFinished, $finishedProject->fresh()->workspace_path);
        $this->assertTrue(File::exists("{$expectedFinished}/docs/README.md"));
        $this->assertSame('Rahasia Laut Dalam', $autopilotProject->fresh()->name);
        $this->assertSame($expectedAutopilot, $autopilotProject->fresh()->workspace_path);
        $this->assertStringContainsString('/lantai-2-studio-ugc/autopilot-', $expectedAutopilot);
        $this->assertTrue(File::exists("{$expectedAutopilot}/docs/UGC_SCRIPT.md"));
        $this->assertFalse(File::isDirectory($oldFinished));
        $this->assertFalse(File::isDirectory($oldAutopilot));
        $this->assertFalse(File::isDirectory($junkTest));
        $this->assertFalse(File::isDirectory($orphanDir));
        $this->assertTrue(File::isDirectory($activeDir));
        $this->assertSame($activeDir, $activeProject->fresh()->workspace_path);
    }

    public function test_submitting_new_project_while_another_is_running_keeps_focus_on_running_project_and_exposes_running_metadata(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $runningF1 = Project::factory()->create([
            'floor' => 1,
            'name' => 'Game Nusantara 2D',
            'status' => ProjectStatus::Auditing,
        ]);

        $responseF1 = $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Undangan Digital 3D',
            'target_type' => 'web_only',
            'stack_preset' => 'php_native',
            'brief' => 'Buat website undangan digital modern dengan animasi 3D ringan.',
        ]);

        $queuedF1 = Project::query()->where('name', 'Undangan Digital 3D')->firstOrFail();
        $this->assertSame(ProjectStatus::Queued, $queuedF1->status);
        $responseF1->assertRedirect(route('dashboard', ['project' => $runningF1->id]));

        $this->actingAs($admin)
            ->getJson(route('office.live-state', ['floor' => 1, 'project' => $queuedF1->id]))
            ->assertOk()
            ->assertJsonPath('active_project.id', $queuedF1->id)
            ->assertJsonPath('running_project.id', $runningF1->id);

        $runningF2 = Project::factory()->create([
            'floor' => 2,
            'name' => 'Video Fakta Laut',
            'status' => ProjectStatus::Designing,
            'target_type' => ProjectTargetType::VideoUgc,
        ]);

        $responseF2 = $this->actingAs($admin)->post(route('projects.store'), [
            'floor' => 2,
            'name' => 'Promo Kopi Susu',
            'target_type' => 'video_ugc',
            'content_type' => 'video_ugc',
            'ugc_style' => 'ugc_review',
            'voice_gender' => 'female',
            'ugc_platforms' => ['tiktok'],
            'ugc_niche' => 'auto',
            'ugc_duration' => 15,
            'brief' => 'Buat video promosi kopi susu kekinian durasi 15 detik untuk TikTok.',
        ]);

        $queuedF2 = Project::query()->where('name', 'Promo Kopi Susu')->firstOrFail();
        $this->assertSame(ProjectStatus::Queued, $queuedF2->status);
        $responseF2->assertRedirect(route('dashboard', ['floor' => 2, 'project' => $runningF2->id]));
    }

    public function test_adi_qa_findings_sync_to_db_and_route_accurately_to_mobile_uiux_and_backend(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/qa-routing-check-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        File::ensureDirectoryExists("{$ws}/mobile-app/build/web");

        File::put("{$ws}/docs/QA_REPORT.md", <<<'MD'
# Laporan QA
### B. Temuan yang Masih Gagal
1. **[KRITIS — BELUM DIPERBAIKI] `QA-001`: Launcher Icon Android Masih 42%**
   - **Lokasi:** `mobile-app/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png`
   - **Masalah:** Ikon terpotong di kiri atas.
   - **Wajib Diperbaiki:** Re-export `public/images/seed/app-icon.svg` penuh.

VERDICT: FAIL
MD);

        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'project' => 'Test Game',
            'auditor' => 'Adi (Principal QA)',
            'verdict' => 'FAIL',
            'findings' => [
                [
                    'id' => 'QA-001',
                    'severity' => 'critical',
                    'owner' => 'Iwar / Winda',
                    'area' => 'Android App Launcher Icon',
                    'file' => 'mobile-app/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png',
                    'description' => 'Ikon terpotong 42%.',
                    'fix' => 'Re-export app-icon.svg mengisi 100% kanvas.',
                    'status' => 'open',
                ],
                [
                    'id' => 'QA-002',
                    'severity' => 'high',
                    'owner' => 'Iwar',
                    'area' => 'Mobile Gameplay Physics',
                    'file' => 'mobile-app/lib/presentation/game/game_models.dart',
                    'description' => 'Musuh biasa melayang di udara.',
                    'fix' => 'Terapkan gravitasi untuk semua musuh.',
                    'status' => 'open',
                ],
                [
                    'id' => 'QA-007',
                    'severity' => 'medium',
                    'owner' => 'Alif',
                    'area' => 'Web Admin Select',
                    'file' => 'backend-api/resources/views/admin/shop.blade.php',
                    'description' => 'Dropdown native kaku.',
                    'fix' => 'Pakai x-admin.select.',
                    'status' => 'open',
                ],
            ],
        ], JSON_PRETTY_PRINT));

        $project = Project::factory()->create([
            'floor' => 1,
            'name' => 'Test Game',
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);

        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $qaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Passed,
        ]);

        RunProjectPipelineJob::syncAuditFindings($project, $ws, $qaTask);
        $this->assertSame(3, $project->auditFindings()->count());
        $this->assertTrue(RunProjectPipelineJob::scheduleAuditResumeIfUnresolved($project));

        $revisionTasks = $project->tasks()->where('stage', 'revision')->with('employee')->get();
        $assignedSlugs = $revisionTasks->pluck('employee.slug')->sort()->values()->all();
        $this->assertSame(['backend', 'mobile', 'uiux'], $assignedSlugs);

        $backendInstr = (string) $revisionTasks->firstWhere('employee.slug', 'backend')?->instructions;
        $this->assertStringContainsString('QA-007', $backendInstr);
        $this->assertStringNotContainsString('QA-002', $backendInstr);

        File::put("{$ws}/mobile-app/pubspec.yaml", "name: test_game\n");
        File::put("{$ws}/mobile-app/build/web/index.html", '<html></html>');
        File::put("{$ws}/mobile-app/build/web/main.dart.js", '// built');
        File::put("{$ws}/mobile-app/build/web/.kantor-api-base-url", 'http://127.0.0.1:8000/api/v1');

        $builds = app(ProjectBuildService::class);
        $this->assertFalse($builds->isFlutterWebStale("{$ws}/mobile-app", 'http://127.0.0.1:8000/api/v1'));
        $this->assertTrue($builds->isFlutterWebStale("{$ws}/mobile-app", 'http://127.0.0.1:8144/api/v1'));

        // Verify dedicated UIUX_AUDIT_REPORT.md alone blocks release & schedules Winda even if QA_REPORT.md passed
        $uiuxWs = rtrim((string) config('kantor.workspaces_base'), '/').'/uiux-report-gate-'.uniqid();
        File::ensureDirectoryExists("{$uiuxWs}/docs");
        File::put("{$uiuxWs}/docs/QA_REPORT.md", "Functional tests pass.\n\nVERDICT: PASS\n");
        File::put("{$uiuxWs}/docs/UIUX_AUDIT_REPORT.md", <<<'MD'
# Laporan UI/UX Audit
1. **[TINGGI] `UI-001`: Halaman Dalam Masih Kaku & Tombol Belum Punya Transisi**
   - **Lokasi:** `mobile-app/lib/presentation/screens/title_screen.dart`
   - **Masalah:** Latar gunung polos tanpa aset PNG dan layar masih terasa kaku.
   - **Perbaikan:** Tambahkan aset studio & animasi transisi responsif.

VERDICT: FAIL
MD);
        $uiuxProject = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $uiuxWs,
            'status' => ProjectStatus::Auditing,
        ]);
        $this->assertTrue(RunProjectPipelineJob::hasUnresolvedAuditVerdict($uiuxProject, $uiuxWs));
        $this->assertTrue(RunProjectPipelineJob::scheduleAuditResumeIfUnresolved($uiuxProject));
        $uiuxScheduled = $uiuxProject->tasks()->with('employee')->orderBy('id')->get()->pluck('employee.slug')->all();
        $this->assertSame(['uiux', 'mobile', 'qa'], $uiuxScheduled);

        File::deleteDirectory($uiuxWs);
        File::deleteDirectory($ws);
    }

    public function test_open_findings_in_audit_json_block_fake_markdown_pass(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/anti-lie-gate-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs/audit-ui");

        File::put("{$ws}/docs/QA_REPORT.md", "Semua ok.\n\nVERDICT: PASS\n");
        File::put("{$ws}/docs/UIUX_AUDIT_REPORT.md", "Visual ok.\n\nVERDICT: PASS\n");
        File::put("{$ws}/docs/AUDIT_REPORT.md", "Aman.\n\nVERDICT: PASS\n");
        File::put("{$ws}/docs/audit-ui/summary.json", json_encode([
            'ok' => true,
            'auto_visual_score' => 100,
            'auto_issues' => [],
        ]));
        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'verdict' => 'PASS',
            'findings' => [
                [
                    'id' => 'QA-001',
                    'owner' => 'Iwar',
                    'status' => 'open',
                    'description' => 'PlayBgm blocks Safari loading screen',
                ],
            ],
        ]));

        $project = Project::factory()->create([
            'floor' => 1,
            'workspace_path' => $ws,
        ]);

        $this->assertTrue(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));

        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'verdict' => 'PASS',
            'findings' => [
                [
                    'id' => 'QA-001',
                    'owner' => 'Iwar',
                    'status' => 'fixed',
                    'description' => 'PlayBgm now non-blocking',
                ],
            ],
        ]));

        $this->assertFalse(RunProjectPipelineJob::hasUnresolvedAuditVerdict($project, $ws));

        File::deleteDirectory($ws);
    }

    public function test_multi_task_revision_stays_in_progress_until_all_revision_tasks_finish(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/rev-multi-task-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $rev = ProjectRevision::query()->create([
            'project_id' => $project->id,
            'revision_number' => 1,
            'target_employee_slug' => 'auto',
            'instructions' => 'Perbaiki desain horizontal & tambah pulau Sumatra.',
            'status' => 'in_progress',
        ]);

        $employees = AiEmployee::query()->ordered()->get()->keyBy('slug');
        $windaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $employees['uiux']->id,
            'stage' => 'revision',
            'title' => 'Revisi Klien #1 (Winda)',
            'instructions' => 'Desain & aset.',
            'status' => TaskStatus::Pending,
        ]);
        $iwarTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $employees['mobile']->id,
            'stage' => 'revision',
            'title' => 'Revisi Klien #1 (Iwar)',
            'instructions' => 'Implementasi kode.',
            'status' => TaskStatus::Pending,
        ]);

        $fakeRunner = $this->mock(AgyRunnerService::class);
        $fakeRunner->shouldReceive('runTaskWithFailover')
            ->once()
            ->withArgs(fn (ProjectTask $t): bool => $t->id === $windaTask->id)
            ->andReturn(TaskRun::factory()->make([
                'status' => RunStatus::Success,
                'output_text' => 'Winda selesai',
            ]));
        $fakeRunner->shouldReceive('runTaskWithFailover')
            ->once()
            ->withArgs(fn (ProjectTask $t): bool => $t->id === $iwarTask->id)
            ->andReturn(TaskRun::factory()->make([
                'status' => RunStatus::Failed,
                'output_text' => 'Iwar simulasi terhenti sementara',
            ]));

        (new RunProjectPipelineJob($project->id))->handle($fakeRunner);

        $this->assertSame(TaskStatus::Passed, $windaTask->fresh()->status);
        $this->assertSame(TaskStatus::Failed, $iwarTask->fresh()->status);
        $this->assertSame('in_progress', $rev->fresh()->status);

        File::deleteDirectory($ws);
    }

    public function test_pipeline_auto_retries_task_on_timeout_and_resumes_from_prior_progress(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/auto-retry-timeout-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::NeedsRevision,
        ]);

        $employees = AiEmployee::query()->ordered()->get()->keyBy('slug');
        $windaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $employees['uiux']->id,
            'stage' => 'revision',
            'title' => 'Revisi Winda Panjang',
            'instructions' => 'Buat semua aset pixel-art.',
            'status' => TaskStatus::Pending,
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $windaTask->id,
            'employee_slug' => 'uiux',
            'employee_name' => 'Winda',
            'role_title' => 'UI/UX Designer',
            'level' => 'info',
            'file_ref' => 'assets/images/bg_world_sumatra.png',
            'message' => 'Menulis file: assets/images/bg_world_sumatra.png',
        ]);

        $account = AiAccount::query()->firstOrFail();
        $callCount = 0;
        $capturedPrompts = [];
        $fakeRunner = $this->mock(AgyRunnerService::class);
        $fakeRunner->shouldReceive('runTaskWithFailover')
            ->twice()
            ->andReturnUsing(function (ProjectTask $t, string $prompt) use (&$callCount, &$capturedPrompts, $account): TaskRun {
                $callCount++;
                $capturedPrompts[] = $prompt;

                if ($callCount === 1) {
                    $run = TaskRun::factory()->create([
                        'project_task_id' => $t->id,
                        'ai_account_id' => $account->id,
                        'status' => RunStatus::Failed,
                    ]);
                    $t->update(['output_summary' => 'Batas waktu eksekusi (5400 detik) terlewati sebelum selesai.']);

                    return $run;
                }

                return TaskRun::factory()->create([
                    'project_task_id' => $t->id,
                    'ai_account_id' => $account->id,
                    'status' => RunStatus::Success,
                ]);
            });

        (new RunProjectPipelineJob($project->id))->handle($fakeRunner);

        $this->assertSame(2, $callCount);
        $this->assertSame(TaskStatus::Passed, $windaTask->fresh()->status);
        $this->assertStringNotContainsString('KONTINUITAS SESI SEBELUMNYA', $capturedPrompts[0]);
        $this->assertStringContainsString('KONTINUITAS SESI SEBELUMNYA', $capturedPrompts[1]);
        $this->assertStringContainsString('assets/images/bg_world_sumatra.png', $capturedPrompts[1]);

        File::deleteDirectory($ws);
    }

    public function test_concurrent_manual_revision_does_not_dispatch_duplicate_job_while_pipeline_is_live(): void
    {
        $this->seed(DatabaseSeeder::class);
        Queue::fake();

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/concurrent-rev-lock-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::NeedsRevision,
            'current_stage' => 'mobile',
            'revision_count' => 1,
        ]);

        // Simulate an active pipeline lock held by current live PHP worker PID.
        $jobLockFile = RunProjectPipelineJob::jobLockFilePath($project->id);
        File::ensureDirectoryExists(dirname($jobLockFile));
        File::put($jobLockFile, json_encode(['pid' => getmypid(), 'updated_at' => time()]));

        $this->assertTrue(RunProjectPipelineJob::isPipelineRunning($project->id));

        $admin = User::query()->firstOrFail();
        $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'instructions' => 'Pisahkan pulau Borneo dan Papua menjadi dua pulau berbeda.',
            'revision_mode' => 'auto',
        ])->assertRedirect();

        Queue::assertNotPushed(RunProjectPipelineJob::class);
        $this->assertSame('mobile', $project->fresh()->current_stage);
        $this->assertSame(2, $project->fresh()->revision_count);

        @unlink($jobLockFile);
        File::deleteDirectory($ws);
    }

    public function test_multiple_manual_revisions_run_all_workers_before_qa_and_security(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('kantor.driver', 'mock');
        Queue::fake();

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/rev-order-strict-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");
        $project = Project::factory()->create([
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $admin = User::query()->firstOrFail();
        $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'instructions' => 'Perbaikan UI peta pulau horizontal dan warna.',
            'revision_mode' => 'auto',
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'instructions' => 'Perbaiki animasi boss Sumatera dan pastikan audio tidak delay.',
            'revision_mode' => 'auto',
        ])->assertRedirect();

        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $executedSlugs = TaskRun::query()
            ->with('task.employee')
            ->whereIn('project_task_id', $project->tasks()->pluck('id'))
            ->orderBy('id')
            ->get()
            ->map(fn (TaskRun $r): string => $r->task?->employee?->slug ?? '')
            ->all();

        $qaIndex = array_search('qa', $executedSlugs, true);
        $this->assertNotFalse($qaIndex);
        $qaPositionSlugs = array_slice($executedSlugs, 0, $qaIndex);
        $this->assertContains('uiux', $qaPositionSlugs);
        $this->assertContains('mobile', $qaPositionSlugs);
        $this->assertGreaterThanOrEqual(3, count($qaPositionSlugs));
        $this->assertNotContains('qa', $qaPositionSlugs);
        $this->assertNotContains('security', $qaPositionSlugs);

        File::deleteDirectory($ws);
    }

    public function test_account_pool_supports_adding_updating_and_safe_deleting_gemini_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)->post(route('accounts.store'), [
            'name' => 'Akun Cadangan Baru',
            'email_label' => 'cadangan@gmail.com',
            'priority' => 12,
            'floor' => 1,
        ])->assertRedirect(route('dashboard'));

        $added = AiAccount::query()->where('name', 'Akun Cadangan Baru')->first();
        $this->assertNotNull($added);
        $this->assertSame(12, $added->priority);
        $this->assertTrue(File::isDirectory($added->home_dir));

        $this->actingAs($admin)->patch(route('accounts.update', $added), [
            'email_label' => 'updated@gmail.com',
            'priority' => 15,
            'status' => 'active',
            'floor' => 1,
        ])->assertRedirect(route('dashboard'));
        $this->assertSame(15, $added->fresh()->priority);

        $this->actingAs($admin)->delete(route('accounts.destroy', $added), ['floor' => 1])
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('ai_accounts', ['id' => $added->id]);
    }

    public function test_account_delete_safely_preserves_history_blocks_running_and_oauth_syncs_email(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $tempHome = sys_get_temp_dir().'/kantor-safe-acc-'.uniqid();
        $tokenDir = "{$tempHome}/.gemini/antigravity-cli";
        File::ensureDirectoryExists($tokenDir, 0755, true);
        File::put("{$tokenDir}/antigravity-oauth-token", json_encode([
            'token' => 'ya29.test',
            'auth_method' => 'google',
            'id_token_email' => 'baru.berganti@gmail.com',
        ]));

        $account = AiAccount::factory()->create([
            'name' => 'Akun Riwayat Lama',
            'home_dir' => $tempHome,
            'email_label' => 'lama@gmail.com',
            'status' => AccountStatus::Cooldown,
            'cooldown_until' => now()->addHours(2),
            'priority' => 9,
        ]);

        // OAuth status should auto-sync real email from id_token_email
        $this->actingAs($admin)
            ->getJson(route('accounts.oauth.status', $account))
            ->assertOk()
            ->assertJsonPath('oauth_connected', true)
            ->assertJsonPath('email_label', 'baru.berganti@gmail.com');
        $this->assertSame('baru.berganti@gmail.com', $account->fresh()->email_label);

        $project = Project::factory()->create();
        $emp = AiEmployee::query()->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $emp->id,
            'status' => TaskStatus::Passed,
        ]);
        $run = TaskRun::query()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $account->id,
            'status' => RunStatus::Running,
            'started_at' => now(),
        ]);

        // Deleting while running must be safely blocked
        $this->actingAs($admin)->delete(route('accounts.destroy', $account), ['floor' => 1])
            ->assertSessionHasErrors('account');
        $this->assertDatabaseHas('ai_accounts', ['id' => $account->id]);

        // Once finished, deleting removes account cleanly while keeping historical task_run row
        $run->update(['status' => RunStatus::Success, 'finished_at' => now()]);
        $this->actingAs($admin)->delete(route('accounts.destroy', $account), ['floor' => 1])
            ->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('ai_accounts', ['id' => $account->id]);
        $this->assertNull($run->fresh()->ai_account_id);
        $this->assertFalse(File::exists("{$tokenDir}/antigravity-oauth-token"));

        File::deleteDirectory($tempHome);
    }

    public function test_task_queue_can_skip_pending_task_and_retry_failed_task(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $project = Project::factory()->create(['status' => ProjectStatus::NeedsRevision]);
        $winda = AiEmployee::query()->where('slug', 'uiux')->firstOrFail();
        $pendingTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $winda->id,
            'stage' => 'revision',
            'status' => TaskStatus::Pending,
            'title' => 'Revisi salah kirim',
        ]);

        $this->actingAs($admin)->post(route('projects.tasks.skip', [$project, $pendingTask]))
            ->assertRedirect(route('dashboard', ['floor' => 1, 'project' => $project->id]));
        $this->assertSame(TaskStatus::Skipped, $pendingTask->fresh()->status);

        $this->actingAs($admin)->post(route('projects.tasks.retry', [$project, $pendingTask]))
            ->assertRedirect(route('dashboard', ['floor' => 1, 'project' => $project->id]));
        $this->assertSame(TaskStatus::Pending, $pendingTask->fresh()->status);
        Queue::assertPushed(RunProjectPipelineJob::class);
    }

    public function test_deploy_github_initializes_commits_and_pushes_workspace_to_remote(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $tmpRoot = sys_get_temp_dir().'/kantor-gh-'.uniqid();
        $bareRemote = "{$tmpRoot}/remote.git";
        $ws = "{$tmpRoot}/workspace";
        File::ensureDirectoryExists($bareRemote);
        File::ensureDirectoryExists($ws);
        File::put("{$ws}/README.md", "# Explore Nusantara\n");
        File::put("{$ws}/.env", "APP_KEY=secret\n");

        $initBare = new Process(['git', 'init', '--bare', $bareRemote]);
        $initBare->mustRun();

        $project = Project::factory()->create([
            'name' => 'Explore Nusantara',
            'workspace_path' => $ws,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $res = $this->actingAs($admin)->postJson(route('projects.github.deploy', $project), [
            'repo' => "file://{$bareRemote}",
            'branch' => 'main',
            'commit_message' => 'Initial deploy test',
        ]);

        $res->assertOk()->assertJsonPath('ok', true)->assertJsonPath('github.branch', 'main');
        $this->assertStringContainsString('main', (string) ($project->fresh()->stack_config_json['github_branch'] ?? ''));
        $this->assertTrue(File::exists("{$ws}/.gitignore"));

        $secretToken = 'ghp_TestSecretTokenNeverLeak12345';
        $badRemote = $this->actingAs($admin)->postJson(route('projects.github.deploy', $project), [
            'repo' => 'https://127.0.0.1:1/invalid/repo.git',
            'branch' => 'main',
            'token' => $secretToken,
        ]);
        $badRemote->assertStatus(422);
        $this->assertStringNotContainsString($secretToken, (string) $badRemote->json('message'));

        File::deleteDirectory($tmpRoot);
    }

    public function test_tool_steps_and_live_state_always_include_file_context_for_internal_paths(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $ws = sys_get_temp_dir().'/kantor-log-ws-'.uniqid();
        File::ensureDirectoryExists($ws);

        $scratchStep = AgyRunnerService::describeToolStep(
            'read_file',
            ['Path' => '/opt/homebrew/var/www/kantor-ai/storage/kantor-ai/accounts/acc4/.gemini/antigravity-cli/brain/abc/scratch/screens/07b.png'],
            'ACTIVE',
            $ws
        );
        $this->assertSame('Membaca file: scratch/screens/07b.png', $scratchStep['message']);

        $otherInternalStep = AgyRunnerService::describeToolStep(
            'read_file',
            ['Path' => '/opt/homebrew/var/www/kantor-ai/storage/kantor-ai/accounts/acc4/.gemini/rules/AGENTS.md'],
            'ACTIVE',
            $ws
        );
        $this->assertSame('Membaca file: rules/AGENTS.md', $otherInternalStep['message']);

        $project = Project::factory()->create(['workspace_path' => $ws, 'status' => ProjectStatus::Auditing]);
        $adi = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $account = AiAccount::query()->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $adi->id,
            'stage' => 'qa',
            'status' => TaskStatus::Failed,
            'title' => 'Audit Visual',
        ]);

        $ndjsonPath = sys_get_temp_dir().'/kantor-run-'.uniqid().'.ndjson';
        File::put($ndjsonPath, json_encode([
            'event' => 'step_update',
            'step_update' => [
                'step_index' => 1,
                'state' => 'DONE',
                'step_type' => 'tool',
                'tool_name' => 'read_file',
                'tool_info' => [
                    'name' => 'read_file',
                    'parameters' => ['Path' => '/opt/homebrew/var/www/kantor-ai/storage/kantor-ai/accounts/acc4/.gemini/antigravity-cli/brain/abc/scratch/screens/07b.png'],
                ],
            ],
        ])."\n");

        TaskRun::query()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $account->id,
            'status' => RunStatus::RateLimited,
            'log_path' => $ndjsonPath,
            'started_at' => now(),
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => 'qa',
            'employee_name' => 'Adi',
            'role_title' => 'QA & Visual Reviewer',
            'level' => 'info',
            'message' => 'Membaca file',
        ]);

        $res = $this->actingAs($admin)->getJson(route('office.live-state', ['project_id' => $project->id]));
        $res->assertOk();
        $messages = collect($res->json('logs'))->pluck('message')->all();
        $this->assertContains('Selesai membaca file: scratch/screens/07b.png', $messages);
        $this->assertNotContains('Membaca file', $messages);

        @unlink($ndjsonPath);
        File::deleteDirectory($ws);
    }

    public function test_audit_mobile_fast_catches_android_sqlite_pragma_execute_and_unguarded_main_await(): void
    {
        $tmpWs = sys_get_temp_dir().'/kantor-audit-mob-'.uniqid();
        File::ensureDirectoryExists("{$tmpWs}/lib/data/local");
        File::ensureDirectoryExists("{$tmpWs}/assets/images");
        File::ensureDirectoryExists("{$tmpWs}/assets/audio");
        File::ensureDirectoryExists("{$tmpWs}/android/app/src/main/res/mipmap-xxhdpi");

        File::put("{$tmpWs}/pubspec.yaml", "name: sample_app\n");
        File::put("{$tmpWs}/assets/images/logo.png", str_repeat('A', 12000));
        File::put("{$tmpWs}/assets/images/banner.png", str_repeat('B', 12000));
        File::put("{$tmpWs}/assets/audio/sfx_1.wav", 'RIFF');
        File::put("{$tmpWs}/android/app/src/main/res/mipmap-xxhdpi/ic_launcher.png", 'PNG');
        File::put("{$tmpWs}/android/app/src/main/AndroidManifest.xml", '<manifest><application android:label="Sample App"><activity android:name=".MainActivity"><intent-filter><action android:name="android.intent.action.MAIN"/></intent-filter></activity><meta-data android:name="NormalTheme"/></application></manifest>');
        File::put("{$tmpWs}/lib/data/local/store.dart", "Future<void> init(dynamic db) async { await db.execute('PRAGMA journal_mode = WAL'); }");
        File::put("{$tmpWs}/lib/main.dart", "import 'package:flutter/material.dart';\nFuture<void> main() async { await db.init(); runApp(const SizedBox()); }\n");

        $proc = new Process([
            'node',
            base_path('storage/kantor-ai/tools/audit_mobile_fast.mjs'),
            '--workspace',
            $tmpWs,
        ]);
        $proc->mustRun();
        $decoded = json_decode($proc->getOutput(), true);
        $this->assertIsArray($decoded);
        $this->assertLessThan(100, $decoded['auto_mobile_score']);
        $issuesText = implode("\n", $decoded['auto_issues'] ?? []);
        $this->assertStringContainsString('PRAGMA', $issuesText);
        $this->assertStringContainsString('runApp', $issuesText);

        File::deleteDirectory($tmpWs);
    }

    public function test_scoped_reaudit_and_autofix_preserve_fix_guidance_and_avoid_owner_duplication(): void
    {
        $this->seed(DatabaseSeeder::class);

        $ws = sys_get_temp_dir().'/kantor-scoped-reaudit-'.uniqid();
        File::ensureDirectoryExists("{$ws}/docs");

        $project = Project::factory()->create([
            'target_type' => ProjectTargetType::MobileOnly,
            'workspace_path' => $ws,
            'status' => ProjectStatus::Auditing,
        ]);

        $longDesc = str_repeat('Pin posisi Jawa dan Bali saling bertumpuk di layar map landscape. ', 6);
        $fixStep = 'Kalibrasi pin Jawa ke (0.305, 0.715) dan Bali ke (0.565, 0.765) tanpa menyentuh layar lain.';

        File::put("{$ws}/docs/audit_findings.json", json_encode([
            'verdict' => 'FAIL',
            'auditor' => 'Adi (QA)',
            'findings' => [
                [
                    'id' => 'UIUX-015',
                    'category' => 'uiux',
                    'report' => 'uiux',
                    'severity' => 'high',
                    'owner' => 'Iwar',
                    'area' => 'Pin Jawa vs Bali di WorldMap',
                    'file' => 'lib/presentation/widgets/world_map_interactive_panel.dart',
                    'description' => $longDesc,
                    'fix' => $fixStep,
                    'status' => 'open',
                ],
            ],
        ]));

        File::put("{$ws}/docs/UIUX_AUDIT_REPORT.md", "## Temuan UI/UX\nVERDICT: FAIL\n### [UIUX-015] Pin Jawa vs Bali\n- File: lib/presentation/widgets/world_map_interactive_panel.dart\n- Owner: Iwar\n- Rekomendasi: {$fixStep}\n");

        $qaEmp = AiEmployee::query()->where('slug', 'qa')->firstOrFail();
        $reauditTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $qaEmp->id,
            'stage' => 'auditing',
            'title' => 'Audit QA Ulang Pasca-Fix #4',
            'instructions' => 'Verifikasi HANYA perbaikan pada area yang gagal.',
            'iteration' => 5,
        ]);

        $job = new RunProjectPipelineJob($project->id);
        $reauditPrompt = $job->buildPrompt($project, $reauditTask, $ws);
        $this->assertStringContainsString('WAJIB AUDIT QA & UI/UX MENYELURUH KE DETAIL KECIL', $reauditPrompt);
        $this->assertStringNotContainsString('DILARANG KERAS** mengulang inspeksi penuh', $reauditPrompt);
        $this->assertStringContainsString('INSPEKSI VISUAL KE DETAIL KECIL', $reauditPrompt);

        $method = new \ReflectionMethod(RunProjectPipelineJob::class, 'buildScopedAutoFixBuckets');
        $method->setAccessible(true);
        /** @var array<string, string> $buckets */
        $buckets = $method->invoke(null, $project, $ws, $reauditTask, '');

        $this->assertArrayHasKey('mobile', $buckets);
        $this->assertArrayNotHasKey('uiux', $buckets);
        $this->assertStringContainsString('Fix wajib: Kalibrasi pin Jawa ke (0.305, 0.715)', $buckets['mobile']);

        // Verify syncAuditFindings closes legacy [UIUX-001] and deduplicates updated [UIUX-015]
        AuditFinding::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $reauditTask->id,
            'category' => FindingCategory::Uiux,
            'severity' => FindingSeverity::High,
            'title' => '[UIUX-001] Lama Yang Sudah Beres',
            'description' => 'Temuan lama',
            'status' => FindingStatus::Open,
        ]);
        AuditFinding::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $reauditTask->id,
            'category' => FindingCategory::Uiux,
            'severity' => FindingSeverity::High,
            'title' => '[UIUX-015] Judul Lama Sebelum Diperbarui',
            'description' => 'Duplikat lama',
            'status' => FindingStatus::Open,
        ]);

        RunProjectPipelineJob::syncAuditFindings($project, $ws, $reauditTask);
        $openTitles = $project->auditFindings()->where('status', FindingStatus::Open)->pluck('title')->all();
        $this->assertCount(1, $openTitles);
        $this->assertSame('[UIUX-015] Pin Jawa vs Bali di WorldMap', $openTitles[0]);

        File::deleteDirectory($ws);
    }

    public function test_pipeline_schedules_auto_resume_on_cooldown_and_releases_stale_db_jobs(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);

        AiAccount::query()->update([
            'status' => AccountStatus::Cooldown,
            'cooldown_until' => now()->addMinutes(20),
        ]);

        $ws = sys_get_temp_dir().'/kantor-cooldown-'.uniqid();
        File::ensureDirectoryExists($ws);
        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Queued,
        ]);
        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $pm->id,
            'stage' => 'planning',
            'status' => TaskStatus::Pending,
            'title' => 'Susun PRD',
        ]);

        // Seed an orphaned reserved job lock older than 120s with no live PID
        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['displayName' => RunProjectPipelineJob::class, 'data' => ['command' => "O:32:\"App\\Jobs\\RunProjectPipelineJob\":1:{s:9:\"projectId\";i:{$project->id};}"]]),
            'attempts' => 1,
            'reserved_at' => time() - 300,
            'available_at' => time() - 300,
            'created_at' => time() - 300,
        ]);

        RunProjectPipelineJob::releaseStaleLock($project->id);
        $this->assertSame(0, DB::table('jobs')->where('payload', 'like', "%projectId%;i:{$project->id};%")->count());

        config()->set('kantor.driver', 'cli');
        (new RunProjectPipelineJob($project->id))->handle(app(AgyRunnerService::class));

        $this->assertSame(ProjectStatus::Queued, $project->fresh()->status);
        $this->assertSame(TaskStatus::Pending, $task->fresh()->status);
        Queue::assertPushed(RunProjectPipelineJob::class);

        File::deleteDirectory($ws);
    }

    public function test_project_and_revision_accept_more_than_five_image_attachments(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $files = [];
        for ($i = 1; $i <= 8; $i++) {
            $files[] = UploadedFile::fake()->image("ref-{$i}.png", 64, 64);
        }

        $this->actingAs($admin)->post(route('projects.store'), [
            'name' => 'Proyek Banyak Referensi',
            'floor' => 1,
            'target_type' => ProjectTargetType::MobileOnly->value,
            'stack_preset' => 'flutter_only',
            'brief' => 'Bangun game edukasi dengan 8 gambar referensi lengkap dari klien.',
            'attachments' => $files,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $project = Project::query()->where('name', 'Proyek Banyak Referensi')->firstOrFail();
        $this->assertSame(8, $project->artifacts()->where('type', ArtifactType::BriefAttachment)->count());

        $revFiles = [];
        for ($i = 1; $i <= 8; $i++) {
            $revFiles[] = UploadedFile::fake()->image("rev-{$i}.png", 64, 64);
        }

        $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'instructions' => 'Perbarui tampilan 8 aset sekaligus sesuai lampiran baru.',
            'revision_mode' => 'auto',
            'attachments' => $revFiles,
        ])->assertRedirect();

        $this->assertSame(8, $project->artifacts()->where('type', ArtifactType::RevisionAttachment)->count());

        File::deleteDirectory((string) $project->workspace_path);
    }

    public function test_preview_service_prefers_built_node_express_server_over_static_dist(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/node-express-preview-test';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/dist");
        File::ensureDirectoryExists("{$ws}/dist-server");
        File::put("{$ws}/dist/index.html", '<html><body>SPA</body></html>');
        File::put("{$ws}/dist-server/index.js", 'console.log("Server running");');
        File::put("{$ws}/package.json", (string) json_encode([
            'name' => 'node-react-app',
            'scripts' => [
                'dev' => 'vite',
                'start' => 'node dist-server/index.js',
            ],
        ]));

        $detected = app(ProjectPreviewService::class)->detectWebStack($ws, true);
        $this->assertTrue($detected['supported']);
        $this->assertSame('node_express_start', $detected['type']);
        $this->assertSame('Node.js Fullstack (Server + UI)', $detected['label']);

        $preview = app(ProjectPreviewService::class);
        File::put("{$ws}/.env.example", "NODE_ENV=development\nHOST=127.0.0.1\nSESSION_SECRET=\nJWT_SECRET=\n");

        $prepMethod = new \ReflectionMethod(ProjectPreviewService::class, 'prepareEnvironment');
        $prepMethod->setAccessible(true);
        /** @var array<string, string> $envOverrides */
        $envOverrides = $prepMethod->invoke($preview, $ws, 'node_express_start');

        $this->assertFileExists("{$ws}/.env");
        $this->assertArrayHasKey('SESSION_SECRET', $envOverrides);
        $this->assertGreaterThanOrEqual(48, strlen($envOverrides['SESSION_SECRET']));
        $this->assertArrayHasKey('JWT_SECRET', $envOverrides);
        $this->assertGreaterThanOrEqual(48, strlen($envOverrides['JWT_SECRET']));
        $this->assertStringContainsString('SESSION_SECRET='.$envOverrides['SESSION_SECRET'], (string) File::get("{$ws}/.env"));

        $cmdMethod = new \ReflectionMethod(ProjectPreviewService::class, 'buildLaunchCommand');
        $cmdMethod->setAccessible(true);
        $cmd = (string) $cmdMethod->invoke($preview, $ws, $detected, 8999, $envOverrides);
        $this->assertStringContainsString('SESSION_SECRET=', $cmd);
        $this->assertStringContainsString('HOST=0.0.0.0', $cmd);

        File::deleteDirectory($ws);
    }

    public function test_fullstack_preview_detects_web_admin_root_and_flutter_mobile_simultaneously(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/fullstack-dual-preview-test';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/web");
        File::ensureDirectoryExists("{$ws}/mobile-app/build/web");
        File::put("{$ws}/web/artisan", '<?php // artisan');
        File::put("{$ws}/mobile-app/pubspec.yaml", "name: antarkota\n");
        File::put("{$ws}/mobile-app/build/web/index.html", '<html><body>Flutter</body></html>');

        $detected = app(ProjectPreviewService::class)->detectWebStack($ws, true);
        $this->assertTrue($detected['supported']);
        $this->assertSame('flutter_web', $detected['type']);
        $this->assertSame('Flutter Web App + REST API', $detected['label']);
        $this->assertSame("{$ws}/web", $detected['api_root']);

        File::deleteDirectory($ws);
    }

    public function test_sync_api_env_avoids_duplicate_v1_prefix_when_mobile_code_already_uses_full_api_path(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/flutter-api-prefix-test';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/routes");
        File::ensureDirectoryExists("{$ws}/mobile-app/lib/data/repositories");
        File::put("{$ws}/routes/api.php", "<?php Route::prefix('v1')->group(function () {});");
        File::put("{$ws}/mobile-app/pubspec.yaml", "name: antarkota\n");
        File::put("{$ws}/mobile-app/lib/data/repositories/auth_repository.dart", "Future<void> reg() => api.post('/api/v1/auth/register-customer');");

        $resolved = app(ProjectBuildService::class)->syncApiEnvAndBuildUrl($ws, $ws, '127.0.0.1', 8162);
        $this->assertSame('http://127.0.0.1:8162', $resolved);

        File::deleteDirectory($ws);
    }

    public function test_dashboard_renders_fullscreen_office_controls_and_stretchable_log_panel(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $res = $this->actingAs($admin)->get(route('dashboard'));
        $res->assertOk()
            ->assertSee('id="kantor-3d-stage"', false)
            ->assertSee('id="btn-fullscreen-office"', false)
            ->assertSee('id="btn-toggle-bubbles"', false)
            ->assertSee('id="btn-fs-logs"', false)
            ->assertSee('id="btn-fs-new-project"', false)
            ->assertSee('id="kantor-fs-log-drawer"', false)
            ->assertDontSee('id="kantor-3d-roster-dock"', false)
            ->assertDontSee('id="kantor-3d-selected"', false)
            ->assertSee('lg:max-h-none', false);

        Queue::fake();
        $jsonStore = $this->actingAs($admin)->postJson(route('projects.store'), [
            'name' => 'Proyek Fullscreen AJAX',
            'target_type' => ProjectTargetType::WebOnly->value,
            'stack_preset' => 'laravel_tailwind',
            'database_engine' => 'sqlite',
            'brief' => 'Bangun web aplikasi admin rapi langsung dari mode layar penuh.',
        ]);
        $jsonStore->assertOk()->assertJsonPath('ok', true)->assertJsonStructure(['project_id', 'live_state_url']);
    }

    public function test_admin_can_manually_switch_ai_model_preset_and_custom_id_from_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $settingsService = app(AiModelSettingsService::class);
        $settingsPath = $settingsService->settingsPath();
        $backup = File::exists($settingsPath) ? File::get($settingsPath) : null;

        try {
            $this->actingAs($admin)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('BY MUH ALWI SYAHRIR')
                ->assertSee('Pilih Model AI Manual')
                ->assertSee('id="ai-model-settings-form"', false)
                ->assertSee('<option value="gemini-4-hydrogen-xhigh"', false)
                ->assertDontSee('<option value="0"', false);

            $this->actingAs($admin)
                ->postJson(route('ai-settings.update'), [
                    'model_preset' => 'claude-sonnet-5-5-high',
                    'fallback_model' => 'gemini-4-neon-high',
                ])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('settings.model', 'claude-sonnet-5-5-high')
                ->assertJsonPath('settings.model_label', 'Claude Sonnet 5.5 (High)')
                ->assertJsonPath('settings.fallback_model', 'gemini-4-neon-high');

            $this->actingAs($admin)
                ->getJson(route('office.live-state'))
                ->assertOk()
                ->assertJsonPath('agy_model', 'claude-sonnet-5-5-high')
                ->assertJsonPath('agy_model_label', 'Claude Sonnet 5.5 (High)');

            $parsedLive = $settingsService->parseAgyModelsOutput("Fetching...\ngemini-4-hydrogen-high\tGemini 4 Hydrogen (High)\nclaude-opus-5-5-high   Claude Opus 5.5 (High)\n");
            $this->assertCount(2, $parsedLive);
            $this->assertSame('gemini-4-hydrogen-high', $parsedLive[0]['id']);

            $this->actingAs($admin)
                ->postJson(route('ai-settings.update'), [
                    'provider_mode' => 'cli',
                    'model_preset' => 'gemini-4-hydrogen-xhigh',
                    'fallback_model' => 'gemini-4-hydrogen-high',
                ])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('settings.model', 'gemini-4-hydrogen-xhigh')
                ->assertJsonPath('settings.model_label', 'Gemini 4 Hydrogen (XHigh)')
                ->assertJsonPath('settings.fallback_model', 'gemini-4-hydrogen-high')
                ->assertJsonPath('settings.fallback_model_label', 'Gemini 4 Hydrogen (High)');

            $this->actingAs($admin)
                ->postJson(route('ai-settings.update'), [
                    'model_preset' => '__custom__',
                    'custom_model' => 'gemini-4-carbon-high',
                    'fallback_model' => 'gemini-4-neon-high',
                ])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('settings.model', 'gemini-4-carbon-high');
        } finally {
            if ($backup !== null) {
                File::put($settingsPath, $backup);
            } elseif (File::exists($settingsPath)) {
                File::delete($settingsPath);
            }
        }
    }

    public function test_boss_card_rendered_and_only_boss_and_employee_names_can_be_renamed(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $originalRole = $pm->title;
        $originalChecklist = $pm->checklist_json;

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-boss-card', false)
            ->assertSee('Ganti Nama Bos')
            ->assertSee('Owner &amp; Director', false)
            ->assertSee("data-rename-employee-form=\"{$pm->slug}\"", false);

        $this->actingAs($admin)
            ->patchJson(route('team.boss.update'), [
                'name' => 'Bos Budi',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('name', 'Bos Budi');

        $this->assertSame('Bos Budi', $admin->fresh()?->name);

        $this->actingAs($admin)
            ->patchJson(route('team.employees.update', $pm), [
                'name' => 'Andi',
                'title' => 'Harus Ditolak',
                'slug' => 'hacker',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('name', 'Andi');

        $pm->refresh();
        $this->assertSame('Andi', $pm->name);
        $this->assertSame($originalRole, $pm->title);
        $this->assertSame($originalChecklist, $pm->checklist_json);
        $this->assertSame('pm', $pm->slug);

        $this->actingAs($admin)
            ->getJson(route('office.live-state'))
            ->assertOk()
            ->assertJsonPath('owner_name', 'Bos Budi');
    }

    public function test_admin_can_connect_google_account_via_browser_oauth_endpoints_without_terminal(): void
    {
        config()->set('kantor.driver', 'mock');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $tempHome = sys_get_temp_dir().'/kantor-oauth-web-'.uniqid();
        File::ensureDirectoryExists($tempHome);

        try {
            $account = AiAccount::query()->create([
                'name' => 'Akun Pembeli Web',
                'email_label' => 'buyer@gmail.com',
                'home_dir' => $tempHome,
                'priority' => 9,
                'status' => AccountStatus::AuthRequired,
            ]);

            $this->actingAs($admin)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Login Google (Browser)')
                ->assertSee("data-oauth-start=\"{$account->id}\"", false);

            $this->actingAs($admin)
                ->postJson(route('accounts.oauth.start', $account), ['force' => false])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('status', 'connected')
                ->assertJsonPath('oauth_connected', true);

            $this->assertSame(AccountStatus::Active, $account->fresh()?->status);

            $this->actingAs($admin)
                ->getJson(route('accounts.oauth.status', $account))
                ->assertOk()
                ->assertJsonPath('oauth_connected', true);

            $this->actingAs($admin)
                ->postJson(route('accounts.oauth.cancel', $account))
                ->assertOk()
                ->assertJsonPath('ok', true);
        } finally {
            File::deleteDirectory($tempHome);
        }
    }

    public function test_account_quota_service_parses_agy_usage_json_and_endpoints_return_5h_and_weekly_limits(): void
    {
        config()->set('kantor.driver', 'mock');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $quotaService = app(AccountQuotaService::class);
        $sampleJson = json_encode([
            'status' => 'SUCCESS',
            'command' => [
                'name' => 'usage',
                'data' => [
                    'groups' => [
                        [
                            'name' => 'Gemini Models',
                            'buckets' => [
                                ['window' => 'weekly', 'remaining_fraction' => 0.14, 'reset_time' => '2026-12-08T06:33:18Z'],
                                ['window' => '5h', 'remaining_fraction' => 0.92, 'reset_time' => '2026-12-03T05:49:29Z'],
                            ],
                        ],
                        [
                            'name' => 'Claude and GPT models',
                            'buckets' => [
                                ['window' => 'weekly', 'remaining_fraction' => 0.99, 'reset_time' => '2026-12-09T16:49:39Z'],
                                ['window' => '5h', 'remaining_fraction' => 0.98, 'reset_time' => '2026-12-03T05:49:39Z'],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $parsed = $quotaService->parseUsageOutput("Fetching usage...\n{$sampleJson}");
        $this->assertNotNull($parsed);
        $this->assertSame(92, $parsed['gemini']['five_hour']['percent']);
        $this->assertSame(14, $parsed['gemini']['weekly']['percent']);
        $this->assertSame(98, $parsed['claude']['five_hour']['percent']);
        $this->assertSame(99, $parsed['claude']['weekly']['percent']);

        $tempHome = sys_get_temp_dir().'/kantor-quota-test-'.uniqid();
        $tokenDir = "{$tempHome}/.gemini/antigravity-cli";
        File::ensureDirectoryExists($tokenDir);
        File::put("{$tokenDir}/antigravity-oauth-token", '{"mock":true}');

        $cachePath = $quotaService->cachePath();
        $cacheBackup = File::exists($cachePath) ? File::get($cachePath) : null;

        try {
            $account = AiAccount::query()->create([
                'name' => 'Akun Quota Test',
                'home_dir' => $tempHome,
                'priority' => 11,
                'status' => AccountStatus::Active,
            ]);

            $this->actingAs($admin)
                ->postJson(route('accounts.quota.refresh', $account))
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('gemini.five_hour.percent', 88)
                ->assertJsonPath('gemini.weekly.percent', 72);

            $this->actingAs($admin)
                ->postJson(route('accounts.quotas.refresh'))
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonStructure(['ok', 'quotas']);

            $this->actingAs($admin)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Daftar Pool Akun', false)
                ->assertSee('Cek Limit Semua Akun')
                ->assertSee('Limit 5 Jam')
                ->assertSee('Limit Mingguan');
        } finally {
            File::deleteDirectory($tempHome);
            if ($cacheBackup !== null) {
                File::put($cachePath, $cacheBackup);
            } elseif (File::exists($cachePath)) {
                File::delete($cachePath);
            }
        }
        $runner = app(AgyRunnerService::class);
        $this->assertTrue($runner->isAuthRequired('Verification Required AGY_ERROR: {"short_error":"PERMISSION_DENIED (code 403): Verify your account to continue."}'));
        $this->assertTrue($runner->isAuthRequired('Eksekusi gagal (exit 3): This service has been disabled in this account for violation of Terms of Service. Please submit an appeal to continue using this product.'));
    }

    public function test_demo_studio_supports_desktop_web_and_desktop_admin_modes(): void
    {
        Queue::fake();

        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('id="demo-studio-modal"', false);

        $tempWs = storage_path('framework/testing/demo_mode_ws_'.uniqid());
        File::ensureDirectoryExists("{$tempWs}/build/web");
        File::put("{$tempWs}/build/web/index.html", '<html><body>Web App Demo</body></html>');

        $project = Project::query()->create([
            'name' => 'Demo Mode Test App',
            'slug' => 'demo-mode-test-app-'.uniqid(),
            'floor' => 1,
            'brief' => 'Temp project for mode test',
            'target_type' => ProjectTargetType::WebOnly->value,
            'workspace_path' => $tempWs,
            'status' => ProjectStatus::Completed,
        ]);

        $createdIds = [];

        try {
            $respWeb = $this->actingAs($admin)
                ->postJson(route('demo-studio.store'), [
                    'target_key' => "project:{$project->id}",
                    'mode' => 'desktop_web',
                    'tts_provider' => 'elevenlabs',
                ])
                ->assertCreated()
                ->assertJsonPath('demo.mode', 'desktop_web')
                ->assertJsonPath('demo.tts_provider', 'elevenlabs');
            $createdIds[] = $respWeb->json('demo.id');

            $respAdmin = $this->actingAs($admin)
                ->postJson(route('demo-studio.store'), [
                    'target_key' => "project:{$project->id}",
                    'mode' => 'desktop_admin',
                    'tts_provider' => 'edge_tts',
                ])
                ->assertCreated()
                ->assertJsonPath('demo.mode', 'desktop_admin')
                ->assertJsonPath('demo.tts_provider', 'edge_tts');
            $createdIds[] = $respAdmin->json('demo.id');

            $muse = app(MuseVideoService::class);
            $settingsPath = storage_path(MuseVideoService::SETTINGS_RELATIVE_PATH);
            $hadOriginalSettings = File::exists($settingsPath);
            $originalSettingsContent = $hadOriginalSettings ? File::get($settingsPath) : null;

            try {
                $this->actingAs($admin)
                    ->post(route('floor2.settings'), [
                        'tts_provider' => 'elevenlabs',
                        'video_driver' => 'ai_motion_studio',
                        'video_duration' => 15,
                        'default_platforms' => ['tiktok'],
                    ])
                    ->assertRedirect();

                $this->assertSame('elevenlabs', $muse->getSettings()['tts_provider'] ?? null);

                $this->actingAs($admin)
                    ->get(route('dashboard'))
                    ->assertOk()
                    ->assertSee('data-floor-tab-active="true"', false)
                    ->assertDontSee('demo-tts-provider', false);

                $this->actingAs($admin)
                    ->get(route('dashboard', ['floor' => 2]))
                    ->assertOk()
                    ->assertSee('f2-tts-provider', false)
                    ->assertSee('value="elevenlabs"', false)
                    ->assertDontSee('value="voxcpm"', false);
            } finally {
                if ($hadOriginalSettings && is_string($originalSettingsContent)) {
                    File::put($settingsPath, $originalSettingsContent);
                } else {
                    File::delete($settingsPath);
                }
            }

            $this->actingAs($admin)
                ->deleteJson(route('demo-studio.destroy', $createdIds[0]))
                ->assertOk();
        } finally {
            foreach ($createdIds as $id) {
                if ($id) {
                    $this->actingAs($admin)->deleteJson(route('demo-studio.destroy', $id));
                }
            }
            File::deleteDirectory($tempWs);
        }
    }

    public function test_floor_one_separates_frontend_only_target_and_mysql_mariadb_firebase_supabase_databases(): void
    {
        Queue::fake();

        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $dashboardHtml = preg_replace('/\s+/', ' ', (string) $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->getContent());

        $this->assertStringContainsString('value="web_only"', $dashboardHtml);
        $this->assertStringContainsString('Website (Frontend &amp; Admin)', $dashboardHtml);
        $this->assertStringContainsString('value="web_frontend_only"', $dashboardHtml);
        $this->assertStringContainsString('Website Only (Landing / Frontend Saja)', $dashboardHtml);
        $this->assertStringContainsString('value="mysql"', $dashboardHtml);
        $this->assertStringContainsString('>MySQL</option>', $dashboardHtml);
        $this->assertStringContainsString('value="mariadb"', $dashboardHtml);
        $this->assertStringContainsString('>MariaDB</option>', $dashboardHtml);
        $this->assertStringContainsString('value="firebase"', $dashboardHtml);
        $this->assertStringContainsString('Firebase (Firestore / Auth / Storage)', $dashboardHtml);
        $this->assertStringContainsString('value="supabase"', $dashboardHtml);
        $this->assertStringContainsString('Supabase (Cloud PostgreSQL + Auth)', $dashboardHtml);

        $cases = [
            ['target_type' => 'web_frontend_only', 'database_engine' => 'none', 'stack_preset' => 'html_css_js', 'expected_db' => 'Tanpa Database (Lokal / Statis)'],
            ['target_type' => 'web_only', 'database_engine' => 'mariadb', 'stack_preset' => 'laravel_tailwind', 'expected_db' => 'MariaDB'],
            ['target_type' => 'web_only', 'database_engine' => 'mysql', 'stack_preset' => 'laravel_tailwind', 'expected_db' => 'MySQL'],
            ['target_type' => 'fullstack_web_mobile', 'database_engine' => 'firebase', 'stack_preset' => 'firebase_flutter', 'expected_db' => 'Firebase (Firestore / Auth / Storage)'],
            ['target_type' => 'web_only', 'database_engine' => 'supabase', 'stack_preset' => 'nextjs_tailwind', 'expected_db' => 'Supabase (PostgreSQL + Auth + Storage)'],
        ];

        $job = new RunProjectPipelineJob(1);

        foreach ($cases as $index => $case) {
            $name = 'Test Opsi L1 '.$index.' '.uniqid();
            $this->actingAs($admin)
                ->post(route('projects.store'), [
                    'name' => $name,
                    'floor' => 1,
                    'target_type' => $case['target_type'],
                    'database_engine' => $case['database_engine'],
                    'stack_preset' => $case['stack_preset'],
                    'brief' => 'Buat sistem katalog dengan opsi terpisah.',
                ])
                ->assertRedirect();

            $project = Project::query()->where('name', $name)->firstOrFail();
            $this->assertSame($case['database_engine'], $project->stack_config_json['database'] ?? null);

            $task = $project->tasks()->firstOrFail();
            $prompt = $job->buildPrompt($project, $task, $project->workspace_path);
            $this->assertStringContainsString("Database Target: {$case['expected_db']}", $prompt);

            if ($case['target_type'] === 'web_frontend_only') {
                $this->assertTrue($project->target_type->isWebsiteOnly());
                $this->assertStringContainsString('WEBSITE ONLY / FRONTEND SAJA', $prompt);
            }
        }
    }

    public function test_multi_provider_api_key_verification_loads_models_per_provider_and_separates_cli_dropdown(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $service = app(AiModelSettingsService::class);
        $settingsPath = $service->settingsPath();
        $liveProviderPath = storage_path('kantor-ai/live-provider-models.json');
        $origSettings = File::exists($settingsPath) ? File::get($settingsPath) : null;
        $origLive = File::exists($liveProviderPath) ? File::get($liveProviderPath) : null;

        try {
            if (File::exists($settingsPath)) {
                File::delete($settingsPath);
            }
            if (File::exists($liveProviderPath)) {
                File::delete($liveProviderPath);
            }

            Http::fake([
                'https://api.deepseek.com/v1/models' => Http::response([
                    'data' => [
                        ['id' => 'deepseek-chat'],
                        ['id' => 'deepseek-reasoner'],
                    ],
                ], 200),
            ]);

            $verifyResp = $this->actingAs($admin)->postJson(route('ai-settings.verify-provider'), [
                'provider' => 'deepseek',
                'api_key' => 'sk-test-deepseek-1234567890abcdef',
            ]);

            $verifyResp->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('provider', 'deepseek')
                ->assertJsonPath('count', 2);

            $this->assertSame('sk-test-deepseek-1234567890abcdef', $service->getDecryptedApiKey('deepseek'));
            $catalog = $service->catalog();
            $this->assertArrayHasKey('deepseek-chat', $catalog);
            $this->assertSame('deepseek', $catalog['deepseek-chat']['source'] ?? null);
            $this->assertArrayNotHasKey('gpt-4.1', $catalog);

            $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
            $this->assertStringContainsString('Setup Akun, Model AI, MCP &amp; White-Label', $html);
            $this->assertStringContainsString('id="ai-engine-mode-switcher"', $html);
            $this->assertStringContainsString('id="btn-restart-system-workers"', $html);
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringNotContainsString('ROBLOX STUDIO', $html);
            $this->assertStringContainsString('id="header-worker-dot"', $html);
        } finally {
            if ($origSettings !== null) {
                File::ensureDirectoryExists(dirname($settingsPath));
                File::put($settingsPath, $origSettings);
            } elseif (File::exists($settingsPath)) {
                File::delete($settingsPath);
            }

            if ($origLive !== null) {
                File::ensureDirectoryExists(dirname($liveProviderPath));
                File::put($liveProviderPath, $origLive);
            } elseif (File::exists($liveProviderPath)) {
                File::delete($liveProviderPath);
            }
        }
    }

    public function test_game_2d_3d_project_target_creates_game_stages_and_prompt(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('projects.store'), [
                'name' => 'Petualangan Ksatria Nusantara 2D',
                'floor' => 1,
                'target_type' => 'game',
                'stack_preset' => 'phaser_2d',
                'database_engine' => 'none',
                'brief' => 'Buat game platformer aksi 2D ksatria nusantara 3 level dengan skor tertinggi dan efek suara.',
            ])
            ->assertRedirect();

        $gameProject = Project::query()->where('name', 'Petualangan Ksatria Nusantara 2D')->firstOrFail();
        $this->assertSame(ProjectTargetType::Game, $gameProject->target_type);
        $this->assertTrue($gameProject->target_type->isGame());

        $mobileTask = $gameProject->tasks()->whereHas('employee', fn ($q) => $q->where('slug', 'mobile'))->firstOrFail();
        $backendTask = $gameProject->tasks()->whereHas('employee', fn ($q) => $q->where('slug', 'backend'))->firstOrFail();
        $this->assertSame(TaskStatus::Skipped, $mobileTask->status);
        $this->assertSame(TaskStatus::Pending, $backendTask->status);

        $job = new RunProjectPipelineJob($gameProject->id);
        $prompt = $job->buildPrompt($gameProject, $backendTask, $gameProject->workspace_path);
        $this->assertStringContainsString('STUDIO GAME INTERAKTIF 2D / 3D', $prompt);
        $this->assertStringContainsString('phaser_2d', $prompt);
    }

    public function test_live_state_humanizes_team_chat_and_extracts_agent_response_messages(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $project = Project::factory()->create([
            'floor' => 1,
            'name' => 'Aplikasi Kasir Modern',
            'status' => ProjectStatus::Auditing,
            'current_stage' => 'security',
        ]);
        $ikram = AiEmployee::query()->where('slug', 'security')->firstOrFail();
        $acc = AiAccount::query()->orderBy('priority')->firstOrFail();
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $ikram->id,
            'stage' => 'auditing',
            'status' => TaskStatus::Running,
        ]);

        $tmpNdjson = sys_get_temp_dir().'/kantor-chat-log-'.uniqid().'.ndjson';
        File::put($tmpNdjson, implode("\n", [
            json_encode([
                'event' => 'step_update',
                'step_update' => [
                    'step_index' => 1,
                    'step_type' => 'agent_response',
                    'state' => 'DONE',
                    'text_delta' => 'Siap Bos, saya sedang mengaudit celah SQL injection dan akses endpoint kasir.',
                ],
            ]),
            json_encode([
                'event' => 'step_update',
                'step_update' => [
                    'step_index' => 2,
                    'step_type' => 'tool',
                    'tool_name' => 'run_command',
                    'state' => 'DONE',
                    'tool_info' => [
                        'name' => 'run_command',
                        'parameters' => [
                            'CommandLine' => 'php /opt/homebrew/var/www/kantor-ai/storage/kantor-ai/tools/audit_security_fast.php --workspace .',
                        ],
                    ],
                ],
            ]),
        ])."\n");

        TaskRun::query()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $acc->id,
            'status' => RunStatus::Running,
            'log_path' => $tmpNdjson,
            'started_at' => now(),
        ]);

        try {
            $resp = $this->actingAs($admin)
                ->getJson(route('office.live-state', ['floor' => 1, 'project' => $project->id]))
                ->assertOk()
                ->json('logs');

            $chatMessages = collect($resp)->pluck('chat_message')->filter()->values()->all();
            $this->assertTrue(collect($chatMessages)->contains(fn (string $m) => str_contains($m, 'Siap Bos, saya sedang mengaudit celah SQL injection')));
            $this->assertTrue(collect($chatMessages)->contains(fn (string $m) => str_contains($m, 'Cek celah keamanan & konfigurasi server selesai')));
        } finally {
            @unlink($tmpNdjson);
        }
    }

    public function test_admin_can_manage_and_switch_multiple_elevenlabs_api_accounts_from_setup_tab(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $muse = app(\App\Services\MuseVideoService::class);
        $settingsPath = storage_path(\App\Services\MuseVideoService::SETTINGS_RELATIVE_PATH);
        $backup = File::exists($settingsPath) ? File::get($settingsPath) : null;

        try {
            $initialCount = count($muse->getElevenLabsAccountsPublic());
            Http::fake([
                'https://api.elevenlabs.io/v1/user/subscription' => Http::response([
                    'tier' => 'creator',
                    'status' => 'active',
                    'character_count' => 12500,
                    'character_limit' => 100000,
                ], 200),
            ]);

            $this->actingAs($admin)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-ai-setup-tab="elevenlabs"', false)
                ->assertSee('ElevenLabs')
                ->assertSee('data-ai-setup-panel="elevenlabs"', false);

            $res1 = $this->actingAs($admin)
                ->postJson(route('ai-settings.elevenlabs.save'), [
                    'account_name' => 'Akun ElevenLabs Satu',
                    'elevenlabs_api_key' => 'sk_el_first_account_12345',
                    'activate_account' => true,
                    'tts_provider' => 'elevenlabs',
                ])
                ->assertOk()
                ->assertJsonPath('ok', true);

            $acc1Id = $res1->json('active_account_id');
            $this->assertNotEmpty($acc1Id);
            $this->assertSame('sk_el_first_account_12345', $muse->getSettings()['elevenlabs_api_key']);

            $res2 = $this->actingAs($admin)
                ->postJson(route('ai-settings.elevenlabs.save'), [
                    'account_name' => 'Akun ElevenLabs Cadangan',
                    'elevenlabs_api_key' => 'sk_el_second_account_67890',
                    'activate_account' => true,
                ])
                ->assertOk()
                ->assertJsonPath('ok', true);

            $acc2Id = $res2->json('active_account_id');
            $this->assertNotSame($acc1Id, $acc2Id);
            $this->assertCount($initialCount + 2, $res2->json('accounts'));
            $this->assertSame('sk_el_second_account_67890', $muse->getSettings()['elevenlabs_api_key']);

            // Switch back to Account 1 with 1 click
            $this->actingAs($admin)
                ->postJson(route('ai-settings.elevenlabs.activate'), ['account_id' => $acc1Id])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('active_account_id', $acc1Id);
            $this->assertSame('sk_el_first_account_12345', $muse->getSettings()['elevenlabs_api_key']);

            // Live credit check updates snapshot
            $this->actingAs($admin)
                ->postJson(route('ai-settings.elevenlabs.check'), ['account_id' => $acc1Id])
                ->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('quota.remaining_characters', 87500);

            // Delete account 2
            $this->actingAs($admin)
                ->deleteJson(url("/ai-settings/elevenlabs/{$acc2Id}"))
                ->assertOk()
                ->assertJsonPath('ok', true);
            $this->assertCount($initialCount + 1, $muse->getElevenLabsAccountsPublic());
        } finally {
            if ($backup !== null) {
                File::put($settingsPath, $backup);
            } elseif (File::exists($settingsPath)) {
                File::delete($settingsPath);
            }
        }
    }
}
