<?php

namespace Tests\Feature;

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
use App\Services\AgyRunnerService;
use App\Services\MuseVideoService;
use App\Services\ReplizAutoPostService;
use App\Support\Floor2ContentCatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Floor2UgcAndMuseTest extends TestCase
{
    use RefreshDatabase;

    private ?string $originalSettingsBackup = null;

    /** @var array<int, string> */
    private array $cleanupPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        $settingsPath = storage_path(MuseVideoService::SETTINGS_RELATIVE_PATH);
        if (File::exists($settingsPath)) {
            $this->originalSettingsBackup = File::get($settingsPath);
        }
    }

    protected function tearDown(): void
    {
        $settingsPath = storage_path(MuseVideoService::SETTINGS_RELATIVE_PATH);
        if ($this->originalSettingsBackup !== null) {
            File::ensureDirectoryExists(dirname($settingsPath));
            File::put($settingsPath, $this->originalSettingsBackup);
        } elseif (File::exists($settingsPath)) {
            File::delete($settingsPath);
        }

        foreach ($this->cleanupPaths as $path) {
            if (File::isDirectory($path)) {
                File::deleteDirectory($path);
            } elseif (File::isFile($path)) {
                File::delete($path);
            }
        }

        parent::tearDown();
    }

    public function test_dashboard_isolates_floor_1_and_floor_2_employees_and_projects(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        Project::factory()->create([
            'name' => 'Website Klinik Floor 1',
            'floor' => 1,
            'target_type' => ProjectTargetType::WebOnly,
            'status' => ProjectStatus::Building,
        ]);

        Project::factory()->create([
            'name' => 'Campaign Serum Floor 2',
            'floor' => 2,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
        ]);

        $floor1 = $this->actingAs($admin)->get(route('dashboard', ['floor' => 1]));
        $floor1->assertOk()
            ->assertSee('Iyan')
            ->assertSee('Adi')
            ->assertSee('Website Klinik Floor 1')
            ->assertDontSee('Raka')
            ->assertDontSee('Tari')
            ->assertDontSee('Campaign Serum Floor 2');

        $floor2 = $this->actingAs($admin)->get(route('dashboard', ['floor' => 2]));
        $floor2->assertOk()
            ->assertSee('Raka')
            ->assertSee('Sinta')
            ->assertSee('Dito')
            ->assertSee('Tari')
            ->assertSee('Nadia')
            ->assertSee('Campaign Serum Floor 2')
            ->assertDontSee('Website Klinik Floor 1');

        $liveFloor2 = $this->actingAs($admin)->getJson(route('office.live-state', ['floor' => 2]));
        $liveFloor2->assertOk()
            ->assertJsonPath('floor', 2)
            ->assertJsonCount(5, 'employees')
            ->assertJsonPath('active_project.name', 'Campaign Serum Floor 2');
    }

    public function test_admin_can_submit_manual_floor2_ugc_campaign_batch_across_all_4_platforms(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $photo = UploadedFile::fake()->image('produk-serum.jpg', 720, 1280);

        $response = $this->actingAs($admin)->post(route('projects.store'), [
            'floor' => 2,
            'name' => 'Racun Serum Glass Skin',
            'target_type' => ProjectTargetType::VideoUgc->value,
            'stack_preset' => 'ugc_video_pack',
            'ugc_platforms' => ['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video'],
            'ugc_niche' => 'skincare_beauty',
            'ugc_style' => 'ugc_review',
            'ugc_duration' => 30,
            'ugc_batch_count' => 2,
            'ugc_engine' => 'ai_motion_studio',
            'product_url' => 'https://shopee.co.id/contoh-produk',
            'brief' => 'Review jujur serum wajah mencerahkan kulit kusam dengan pencahayaan kamar estetik.',
            'attachments' => [$photo],
        ]);

        $projects = Project::query()->where('floor', 2)->orderBy('id')->get();
        $this->assertCount(2, $projects);

        $response->assertRedirect(route('dashboard', ['floor' => 2, 'project' => $projects->first()->id]));

        Queue::assertPushed(RunProjectPipelineJob::class, 2);

        $slugs = $projects->first()->tasks()->with('employee')->orderBy('id')->get()->pluck('employee.slug')->all();
        $this->assertSame(['ugc_strategist', 'ugc_script', 'ugc_producer', 'ugc_reviewer', 'ugc_qc'], $slugs);
        $this->assertSame(
            ['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video'],
            $projects->first()->stack_config_json['platforms']
        );
    }

    public function test_admin_can_configure_floor2_autopilot_quota_and_trigger_daily_batch(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $settingsRes = $this->actingAs($admin)->post(route('floor2.settings'), [
            '_section' => 'autopilot',
            'video_driver' => 'ai_motion_studio',
            'video_duration' => 20,
            'autopilot_enabled' => '1',
            'autopilot_batch_size' => 2,
            'autopilot_batches_per_day' => 3,
            'autopilot_run_time' => '07:30',
            'default_platforms' => ['tiktok', 'shopee_video'],
            'default_niche' => 'gadget_aksesoris',
        ]);

        $settingsRes->assertRedirect(route('dashboard', ['floor' => 2]));

        $muse = app(MuseVideoService::class);
        $saved = $muse->getSettings();
        $this->assertSame('ai_motion_studio', $saved['video_driver']);
        $this->assertTrue($saved['autopilot_enabled']);
        $this->assertSame(2, $saved['autopilot_batch_size']);
        $this->assertSame(3, $saved['autopilot_batches_per_day']);
        $this->assertSame('07:30', $saved['autopilot_run_time']);
        $this->assertFalse($saved['auto_upload_enabled']);
        $this->assertSame(20, $saved['video_duration']);

        // Separate Upload modal endpoint updates upload webhook without overwriting batch settings
        $this->actingAs($admin)->post(route('floor2.settings'), [
            '_section' => 'upload',
            'auto_upload_enabled' => '1',
            'upload_webhook_url' => 'https://hook.test.local/ugc-upload',
        ])->assertRedirect(route('dashboard', ['floor' => 2]));

        $afterUpload = $muse->getSettings();
        $this->assertTrue($afterUpload['auto_upload_enabled']);
        $this->assertSame('https://hook.test.local/ugc-upload', $afterUpload['upload_webhook_url']);
        $this->assertSame(2, $afterUpload['autopilot_batch_size']);
        $this->assertSame(3, $afterUpload['autopilot_batches_per_day']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('Autopilot ON • 2 Konten/Hari (07:30 WIB)')
            ->assertSee('id="floor2-upload-modal"', false);

        // Manual "Generate Sekarang" honors configured autopilot_batch_size (2) immediately
        $runRes = $this->actingAs($admin)->post(route('floor2.autopilot.run'));
        $runRes->assertRedirect(route('dashboard', ['floor' => 2]));

        $this->assertSame(2, Project::query()->where('floor', 2)->whereDate('created_at', today())->count());
        Queue::assertPushed(RunProjectPipelineJob::class, 2);

        $this->artisan('kantor:run-daily-ugc')->assertExitCode(0);
        $this->assertSame(4, Project::query()->where('floor', 2)->whereDate('created_at', today())->count());

        // Saving with `_action=save_and_run` persists new settings AND immediately triggers autopilot_batch_size (3) campaigns
        $this->actingAs($admin)->post(route('floor2.settings'), [
            '_section' => 'autopilot',
            '_action' => 'save_and_run',
            'default_content_type' => 'image_design',
            'default_content_style' => 'img_trivia_fakta',
            'default_niche' => 'teknologi_sains',
            'video_driver' => 'ai_motion_studio',
            'video_duration' => 15,
            'autopilot_enabled' => '1',
            'autopilot_batch_size' => 3,
            'autopilot_batches_per_day' => 2,
            'autopilot_run_time' => '08:00',
            'default_platforms' => ['instagram_reels'],
        ])->assertRedirect(route('dashboard', ['floor' => 2]));

        $this->assertSame(7, Project::query()->where('floor', 2)->whereDate('created_at', today())->count());
    }

    public function test_muse_video_service_generates_mp4_and_inspects_audio_and_vertical_aspect_ratio(): void
    {
        $muse = app(MuseVideoService::class);
        $muse->saveSettings([
            'video_driver' => 'muse_ai',
            'muse_base_url' => 'https://api.muse-test.local/v1',
            'muse_model' => 'muse-video-ext',
            'muse_api_key' => 'sk-muse-fake',
            'video_duration' => 10,
            'autopilot_enabled' => false,
            'daily_video_quota' => 3,
            'default_platforms' => ['tiktok', 'shopee_video'],
            'default_niche' => 'trending_all',
            'auto_upload_enabled' => false,
            'upload_webhook_url' => '',
        ]);

        $validMp4 = $this->buildSyntheticMp4(720, 1280, 10, true);

        Http::fake([
            'https://api.muse-test.local/v1/videos/generations' => Http::response(['task_id' => 'muse_task_99'], 200),
            'https://api.muse-test.local/v1/videos/muse_task_99' => Http::response([
                'status' => 'SUCCEEDED',
                'video_url' => 'https://cdn.muse-test.local/render/final.mp4',
            ], 200),
            'https://cdn.muse-test.local/render/final.mp4' => Http::response($validMp4, 200, ['Content-Type' => 'video/mp4']),
        ]);

        $tmpDir = sys_get_temp_dir() . '/kantor-muse-test-' . uniqid();
        $this->cleanupPaths[] = $tmpDir;
        $outMp4 = "{$tmpDir}/public/videos/ugc-final.mp4";

        $gen = $muse->generateVideo('Handheld vertical 9:16 skincare UGC demo', $outMp4, 10);
        $this->assertSame('muse_task_99', $gen['task_id']);
        $this->assertFileExists($outMp4);

        $goodCheck = $muse->inspectVideoFile($outMp4, 10);
        $this->assertTrue($goodCheck['passed']);
        $this->assertTrue($goodCheck['has_audio']);
        $this->assertTrue($goodCheck['is_vertical']);
        $this->assertSame(720, $goodCheck['width']);
        $this->assertSame(1280, $goodCheck['height']);

        // Defective video: landscape 16:9 (1280x720), cut off at 3s, no audio track!
        $badMp4Path = "{$tmpDir}/bad.mp4";
        File::put($badMp4Path, $this->buildSyntheticMp4(1280, 720, 3, false));
        $badCheck = $muse->inspectVideoFile($badMp4Path, 10);
        $this->assertFalse($badCheck['passed']);
        $this->assertFalse($badCheck['has_audio']);
        $this->assertGreaterThanOrEqual(3, count($badCheck['issues']));
    }

    public function test_floor2_revision_supports_tari_reviewer_and_streams_mp4_in_workspace(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $workspace = sys_get_temp_dir() . '/kantor-f2-ws-' . uniqid();
        $this->cleanupPaths[] = $workspace;
        File::ensureDirectoryExists("{$workspace}/public/videos");
        File::ensureDirectoryExists("{$workspace}/docs");
        File::put("{$workspace}/public/videos/ugc-final.mp4", $this->buildSyntheticMp4(720, 1280, 10, true));
        File::put("{$workspace}/docs/POSTING_PACK.md", "# Paket Posting TikTok & Shopee\nSiap upload.");

        $project = Project::factory()->create([
            'name' => 'Campaign Blender Portable',
            'floor' => 2,
            'workspace_path' => $workspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $wsRes = $this->actingAs($admin)->getJson(route('projects.workspace', $project));
        $wsRes->assertOk()
            ->assertJsonPath('project.floor', 2)
            ->assertJsonCount(1, 'videos');

        $streamRes = $this->actingAs($admin)->get(route('projects.workspace.file', [
            'project' => $project,
            'path' => 'public/videos/ugc-final.mp4',
            'mode' => 'raw',
        ]));
        $streamRes->assertOk();

        $revRes = $this->actingAs($admin)->post(route('projects.revisions.store', $project), [
            'revision_mode' => 'manual',
            'target_employee_slugs' => ['ugc_producer', 'ugc_reviewer'],
            'include_qa_check' => true,
            'instructions' => 'Audio kurang sinkron di detik 4 dan frame produk agak terpotong di kiri.',
        ]);

        $revRes->assertRedirect(route('dashboard', ['floor' => 2, 'project' => $project->id]));

        $revSlugs = ProjectTask::query()
            ->where('project_id', $project->id)
            ->where('stage', 'revision')
            ->with('employee')
            ->orderBy('id')
            ->get()
            ->pluck('employee.slug')
            ->all();

        $this->assertSame(['ugc_producer', 'ugc_reviewer', 'ugc_qc'], $revSlugs);

        $reviewer = AiEmployee::query()->where('slug', 'ugc_reviewer')->firstOrFail();
        $this->assertSame('Tari', $reviewer->name);
    }

    public function test_floor2_workspace_uses_ugc_status_and_artifact_labels_not_software_house_labels(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $workspace = sys_get_temp_dir() . '/kantor-f2-labels-' . uniqid();
        $this->cleanupPaths[] = $workspace;
        File::ensureDirectoryExists("{$workspace}/docs");
        File::put("{$workspace}/docs/UGC_STORYBOARD.html", '<html><body>Storyboard</body></html>');

        $project = Project::factory()->create([
            'name' => 'Campaign Serum Skincare',
            'floor' => 2,
            'workspace_path' => $workspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Auditing,
            'stack_config_json' => [
                'video_engine' => 'storyboard_only',
                'duration_seconds' => 15,
                'platforms' => ['tiktok', 'instagram_reels'],
            ],
        ]);

        TaskArtifact::query()->create([
            'project_id' => $project->id,
            'type' => ArtifactType::TestReport,
            'title' => 'VIDEO_REVIEW.md',
            'file_path' => "{$workspace}/docs/VIDEO_REVIEW.md",
            'summary' => 'Review audio & frame',
        ]);
        TaskArtifact::query()->create([
            'project_id' => $project->id,
            'type' => ArtifactType::UiuxSpec,
            'title' => 'UGC_SCRIPT.md',
            'file_path' => "{$workspace}/docs/UGC_SCRIPT.md",
            'summary' => 'Naskah UGC',
        ]);
        TaskArtifact::query()->create([
            'project_id' => $project->id,
            'type' => ArtifactType::Prd,
            'title' => 'PRODUCT_RESEARCH.md',
            'file_path' => "{$workspace}/docs/PRODUCT_RESEARCH.md",
            'summary' => 'Riset Produk',
        ]);

        $wsRes = $this->actingAs($admin)->getJson(route('projects.workspace', $project))
            ->assertOk()
            ->assertJsonPath('project.status_label', 'Review Video & QC (Tari & Nadia)')
            ->assertJsonPath('ugc_meta.video_engine', 'storyboard_only')
            ->assertJsonPath('ugc_meta.duration_seconds', 15);

        $labelsByTitle = collect($wsRes->json('artifacts'))->pluck('type_label', 'title')->all();
        $this->assertSame('Review Video & Audio', $labelsByTitle['VIDEO_REVIEW.md']);
        $this->assertSame('Naskah & Hook Studio', $labelsByTitle['UGC_SCRIPT.md']);
        $this->assertSame('Riset Produk & Referensi', $labelsByTitle['PRODUCT_RESEARCH.md']);

        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $this->assertStringContainsString('BAHASA INDONESIA', (string) $sinta->system_prompt);
        $this->assertStringNotContainsString('prompt bahasa Inggris', strtolower((string) $sinta->system_prompt));

        $sintaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $sinta->id,
            'stage' => 'designing',
        ]);
        $prompt = (new RunProjectPipelineJob($project->id))->buildPrompt($project, $sintaTask, $workspace);
        $this->assertStringContainsString('ATURAN OUTPUT LANTAI 2 STUDIO', $prompt);
    }

    public function test_floor2_supports_ai_motion_studio_engine_and_renders_real_9_16_mp4_with_skill(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)->post(route('floor2.settings'), [
            'video_driver' => 'ai_motion_studio',
            'video_duration' => 15,
            'daily_video_quota' => 3,
            'default_platforms' => ['tiktok', 'shopee_video'],
            'default_niche' => 'skincare_beauty',
        ])->assertRedirect(route('dashboard', ['floor' => 2]));

        $this->assertSame('ai_motion_studio', app(MuseVideoService::class)->getSettings()['video_driver']);

        $workspace = sys_get_temp_dir() . '/kantor-motion-studio-' . uniqid();
        $this->cleanupPaths[] = $workspace;
        File::ensureDirectoryExists("{$workspace}/docs");

        $project = Project::factory()->create([
            'name' => 'Serum Glow Viral Gratis',
            'floor' => 2,
            'workspace_path' => $workspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Building,
            'stack_config_json' => [
                'video_engine' => 'ai_motion_studio',
                'duration' => 5,
                'platforms' => ['tiktok'],
            ],
        ]);

        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $ditoTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $dito->id,
            'stage' => 'building',
        ]);

        File::ensureDirectoryExists("{$workspace}/docs/client-attachments");
        $img = imagecreatetruecolor(600, 600);
        if ($img !== false) {
            $green = imagecolorallocate($img, 16, 185, 129);
            imagefill($img, 0, 0, $green);
            imagepng($img, "{$workspace}/docs/client-attachments/real-product.png");
            imagedestroy($img);
        }

        $ditoPrompt = (new RunProjectPipelineJob($project->id))->buildPrompt($project, $ditoTask, $workspace);
        $this->assertStringContainsString('WAJIB PRODUK ASLI 100% IDENTIK', $ditoPrompt);
        $this->assertStringContainsString('docs/client-attachments/real-product.png', $ditoPrompt);
        $this->assertStringContainsString('ugc-video-studio/SKILL.md', $ditoPrompt);

        File::put("{$workspace}/docs/UGC_VIDEO_PLAN.json", json_encode([
            'product_title' => 'Serum Brightening Viral',
            'hook_badge' => 'STOP SCROLL • KULIT GLOWING!',
            'price_tag' => 'Rp39.000',
            'cta_text' => 'Cek Keranjang Sekarang!',
            'voice' => 'id-ID-GadisNeural',
            'duration' => 5,
            'authentic_product_images' => ['docs/client-attachments/real-product.png'],
            'voiceover_text' => 'Kulit kusam? Pakai serum ini biar glowing seharian!',
            'scenes' => [
                ['image_path' => 'docs/client-attachments/real-product.png', 'caption' => 'Produk Asli', 'motion' => 'zoom_in'],
                ['image_path' => '', 'caption' => 'Tekstur ringan', 'motion' => 'zoom_out'],
            ],
        ]));

        $outMp4 = "{$workspace}/public/videos/ugc-final.mp4";
        $res = app(MuseVideoService::class)->generateMotionStudioVideo($workspace, $outMp4, 5);
        $this->assertFileExists($outMp4);
        $this->assertGreaterThan(10_000, $res['bytes']);

        $inspection = app(MuseVideoService::class)->inspectVideoFile($outMp4, 5);
        $this->assertTrue($inspection['passed'], implode('; ', $inspection['issues']));
        $this->assertTrue($inspection['has_audio']);
        $this->assertTrue($inspection['is_vertical']);
        $this->assertSame(1080, $inspection['width']);
        $this->assertSame(1920, $inspection['height']);
    }

    public function test_floor2_content_types_styles_voice_auto_detection_and_document_json_preview(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        // Voice auto-detection matches male products vs female products vs manual overrides
        $this->assertSame('id-ID-ArdiNeural', Floor2ContentCatalog::resolveNeuralVoice('auto', 'Barber Daily Shampo & Pomade Pria'));
        $this->assertSame('id-ID-GadisNeural', Floor2ContentCatalog::resolveNeuralVoice('auto', 'Serum Glowing Lip Tint Wanita'));
        $this->assertSame('id-ID-ArdiNeural', Floor2ContentCatalog::resolveNeuralVoice('male', 'Serum Kecantikan'));
        $this->assertSame('id-ID-GadisNeural', Floor2ContentCatalog::resolveNeuralVoice('female', 'Pomade Barber'));

        // Each content format exposes distinct styles without mixing video styles into image_design
        // Each content format exposes distinct styles and format-exclusive niche/genre options without mixing
        $stylesByType = Floor2ContentCatalog::stylesByType();
        $this->assertArrayHasKey('img_carousel_tips', $stylesByType['image_design']);
        $this->assertArrayNotHasKey('ugc_review', $stylesByType['image_design']);
        $this->assertArrayHasKey('2d_lantang', $stylesByType['animation_2d']);
        $this->assertArrayHasKey('3d_precision', $stylesByType['animation_3d']);

        $topicsByType = Floor2ContentCatalog::topicsByType();
        $this->assertSame('Niche Produk & Affiliate', $topicsByType['video_ugc']['topic_label']);
        $this->assertArrayHasKey('skincare_beauty', $topicsByType['video_ugc']['options']);
        $this->assertArrayNotHasKey('mistis_horor', $topicsByType['video_ugc']['options']);
        $this->assertArrayHasKey('mistis_horor', $topicsByType['animation_3d']['options']);
        $this->assertArrayHasKey('politik_geopolitik', $topicsByType['image_design']['options']);
        $this->assertArrayHasKey('sejarah_peristiwa', $topicsByType['image_design']['options']);
        $this->assertArrayHasKey('teknologi_sains', $topicsByType['image_design']['options']);
        $this->assertArrayHasKey('mistis_horor', $topicsByType['image_design']['options']);
        $this->assertArrayHasKey('komedi_meme', $topicsByType['image_design']['options']);
        $this->assertSame('auto', Floor2ContentCatalog::normalizeTopicForType('video_ugc', 'mistis_horor'));
        $this->assertFalse(Floor2ContentCatalog::isProductCampaign('image_design', 'img_trivia_fakta', 'auto'));
        $this->assertFalse(Floor2ContentCatalog::isProductCampaign('image_design', 'img_trivia_fakta', 'politik_geopolitik'));
        $this->assertTrue(Floor2ContentCatalog::isProductCampaign('video_ugc', 'auto', 'auto'));

        $subtopics = Floor2ContentCatalog::subtopicsByTopic();
        $this->assertArrayHasKey('kisah_malam', $subtopics['mistis_horor']);
        $this->assertArrayHasKey('geopolitik_dunia', $subtopics['politik_geopolitik']);
        $this->assertArrayHasKey('moisturizer_barrier', $subtopics['skincare_beauty']);
        $this->assertSame('kisah_malam', Floor2ContentCatalog::normalizeSubtopicForTopic('mistis_horor', 'kisah_malam'));
        $this->assertSame('auto', Floor2ContentCatalog::normalizeSubtopicForTopic('politik_geopolitik', 'kisah_malam'));

        // Image design project creation + workspace JSON gallery + artifact JSON preview (no auto download)
        $workspace = sys_get_temp_dir() . '/kantor-img-design-' . uniqid();
        $this->cleanupPaths[] = $workspace;
        File::ensureDirectoryExists("{$workspace}/public/designs");
        File::ensureDirectoryExists("{$workspace}/docs");
        $img = imagecreatetruecolor(400, 500);
        if ($img !== false) {
            imagepng($img, "{$workspace}/public/designs/slide-1.png");
            imagedestroy($img);
        }

        $res = $this->actingAs($admin)->post(route('projects.store'), [
            'floor' => 2,
            'name' => 'Carousel Tips Tidur Berkualitas',
            'target_type' => ProjectTargetType::VideoUgc->value,
            'content_type' => 'image_design',
            'ugc_style' => 'img_carousel_tips',
            'image_aspect_ratio' => '4:5',
            'ugc_platforms' => ['tiktok', 'instagram_reels'],
            'ugc_niche' => 'cerita_lifestyle',
            'brief' => 'Buat 4 slide carousel cerita & tips tidur nyenyak dengan desain minimalis estetik.',
        ]);

        $project = Project::query()->where('name', 'Carousel Tips Tidur Berkualitas')->firstOrFail();
        $res->assertRedirect(route('dashboard', ['floor' => 2, 'project' => $project->id]));
        $this->assertSame('image_design', $project->stack_config_json['content_type']);
        $this->assertSame('img_carousel_tips', $project->stack_config_json['ugc_style']);
        $this->assertSame('4:5', $project->stack_config_json['image_aspect_ratio']);

        $project->update(['workspace_path' => $workspace]);

        Storage::disk('local')->put("projects/{$project->slug}/artifacts/CAPTION_PACK.md", '# Caption Estetik');
        $artifact = TaskArtifact::query()->create([
            'project_id' => $project->id,
            'type' => ArtifactType::Prd,
            'title' => 'CAPTION_PACK.md',
            'file_path' => "projects/{$project->slug}/artifacts/CAPTION_PACK.md",
            'summary' => 'Caption Carousel',
        ]);

        $this->actingAs($admin)
            ->getJson(route('projects.workspace', $project))
            ->assertOk()
            ->assertJsonPath('project.target_type_label', 'Gambar & Carousel')
            ->assertJsonPath('ugc_meta.content_type', 'image_design')
            ->assertJsonPath('ugc_meta.image_aspect_ratio', '4:5')
            ->assertJsonCount(1, 'ugc_meta.designs');

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('Gambar &amp; Carousel •', false);

        $this->actingAs($admin)
            ->getJson(route('projects.artifacts.download', ['project' => $project, 'artifact' => $artifact, 'mode' => 'json']))
            ->assertOk()
            ->assertJsonPath('content', '# Caption Estetik');

        // HTML storyboards rendered via mode=raw serve text/html (not JSON) and rewrite relative image paths
        File::ensureDirectoryExists("{$workspace}/docs/scenes");
        File::put("{$workspace}/docs/scenes/scene-1.png", 'fake-png');
        File::put("{$workspace}/docs/UGC_STORYBOARD.html", '<!DOCTYPE html><html><body><img src="scenes/scene-1.png"></body></html>');

        $htmlRes = $this->actingAs($admin)
            ->get(route('projects.workspace.file', ['project' => $project, 'path' => 'docs/UGC_STORYBOARD.html', 'mode' => 'raw']))
            ->assertOk();
        $this->assertStringContainsString('text/html', (string) $htmlRes->headers->get('Content-Type'));
        $htmlRes->assertSee('docs%2Fscenes%2Fscene-1.png', false);
    }

    public function test_pipeline_syncs_all_floor_skills_and_seeder_upgrades_raka_and_nadia(): void
    {
        $this->seed(DatabaseSeeder::class);

        $raka = AiEmployee::query()->where('slug', 'ugc_strategist')->firstOrFail();
        $nadia = AiEmployee::query()->where('slug', 'ugc_qc')->firstOrFail();
        $this->assertStringContainsString('Pinterest', $raka->system_prompt);
        $this->assertStringContainsString('fetch_product_assets.py', $raka->system_prompt);
        $this->assertStringContainsString('Anti-Shadowban', $nadia->system_prompt);

        $f1Ws = sys_get_temp_dir() . '/kantor-f1-skills-' . uniqid();
        $f2Ws = sys_get_temp_dir() . '/kantor-f2-skills-' . uniqid();
        $this->cleanupPaths[] = $f1Ws;
        $this->cleanupPaths[] = $f2Ws;

        $f1Project = Project::factory()->create([
            'floor' => 1,
            'workspace_path' => $f1Ws,
        ]);
        $f2Project = Project::factory()->create([
            'floor' => 2,
            'target_type' => ProjectTargetType::VideoUgc,
            'workspace_path' => $f2Ws,
        ]);

        $job = new RunProjectPipelineJob($f2Project->id);
        $method = new \ReflectionMethod(RunProjectPipelineJob::class, 'prepareWorkspaceWithAttachments');
        $method->invoke($job, $f1Project, $f1Ws);
        $method->invoke($job, $f2Project, $f2Ws);

        $this->assertFileExists("{$f1Ws}/.gemini/skills/kantor-ui-craft/SKILL.md");
        $this->assertFileExists("{$f1Ws}/.gemini/skills/kantor-security-reliability/SKILL.md");
        $this->assertFileExists("{$f2Ws}/.gemini/skills/ugc-video-studio/SKILL.md");
        $this->assertFileExists("{$f2Ws}/.gemini/skills/remotion-motion-studio/SKILL.md");
        $this->assertFileExists("{$f2Ws}/.gemini/skills/remotion-motion-studio/references/STYLES_2D.md");
    }

    public function test_elevenlabs_tts_settings_encrypt_key_and_redact_publicly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('floor2.settings'), [
                'video_driver' => 'ai_motion_studio',
                'video_duration' => 15,
                'default_platforms' => ['tiktok', 'youtube_shorts'],
                'tts_provider' => 'elevenlabs',
                'elevenlabs_api_key' => 'sk_test_fake_secret_value_123456',
                'elevenlabs_voice_female' => 'EXAVITQu4vr4xnSDxMaL',
                'elevenlabs_voice_male' => 'pNInz6obpgDQGcFmaJgB',
            ])
            ->assertRedirect(route('dashboard', ['floor' => 2]));

        $raw = (string) File::get(storage_path(MuseVideoService::SETTINGS_RELATIVE_PATH));
        $this->assertStringNotContainsString('sk_test_fake_secret_value_123456', $raw);
        $this->assertStringContainsString('elevenlabs_api_key_encrypted', $raw);

        /** @var MuseVideoService $muse */
        $muse = app(MuseVideoService::class);
        $pub = $muse->getPublicSettings();
        $this->assertTrue($pub['has_elevenlabs_api_key']);
        $this->assertArrayNotHasKey('elevenlabs_api_key', $pub);
        $this->assertSame('elevenlabs', $pub['tts_provider']);
        $this->assertSame('EXAVITQu4vr4xnSDxMaL', $pub['elevenlabs_voice_female']);
        $this->assertSame('pNInz6obpgDQGcFmaJgB', $pub['elevenlabs_voice_male']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('ElevenLabs Aktif')
            ->assertDontSee('sk_test_fake_secret_value_123456');

        $this->actingAs($admin)
            ->post(route('floor2.settings'), [
                'video_driver' => 'ai_motion_studio',
                'video_duration' => 15,
                'default_platforms' => ['tiktok'],
                'tts_provider' => 'auto',
                'elevenlabs_clear_key' => '1',
            ])
            ->assertRedirect(route('dashboard', ['floor' => 2]));

        $this->assertFalse($muse->getPublicSettings()['has_elevenlabs_api_key']);

        $this->actingAs($admin)
            ->get('/floor2/settings')
            ->assertRedirect(route('dashboard', ['floor' => 2]));
    }

    public function test_floor2_supports_extended_storytelling_durations_up_to_three_minutes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('90 Detik (1,5 Menit', false)
            ->assertSee('120 Detik (2 Menit', false)
            ->assertSee('180 Detik (3 Menit', false);

        foreach ([90, 120, 180] as $sec) {
            $this->actingAs($admin)
                ->post(route('projects.store'), [
                    'floor' => 2,
                    'name' => "Kisah Malam {$sec}s",
                    'target_type' => ProjectTargetType::VideoUgc->value,
                    'content_type' => 'animation_2d',
                    'ugc_style' => '2d_pelita',
                    'ugc_duration' => $sec,
                    'ugc_platforms' => ['tiktok', 'youtube_shorts'],
                    'ugc_niche' => 'mistis_horor',
                    'brief' => "Cerita panjang durasi {$sec} detik penuh suspense.",
                ])
                ->assertRedirect();

            $created = Project::query()->where('name', "Kisah Malam {$sec}s")->firstOrFail();
            $this->assertSame($sec, $created->stack_config_json['duration']);
        }
    }

    public function test_floor2_supports_per_item_batch_voice_character_brand_logo_watermark_and_video_reference(): void
    {
        Queue::fake();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('Lantai 2 • Studio Konten')
            ->assertSee('Kirim Perintah Manual Studio')
            ->assertSee('Desain Subtitle Video')
            ->assertSee('Minimalis Tanpa Kotak')
            ->assertSee('Putri Maharani (ID)')
            ->assertSee('Ucan (ID)');

        $logo = UploadedFile::fake()->image('brand.png', 120, 120);
        $refVideo = UploadedFile::fake()->create('contoh-referensi.mp4', 2048, 'video/mp4');

        $this->actingAs($admin)
            ->post(route('projects.store'), [
                'floor' => 2,
                'name' => 'Fakta Sulawesi',
                'target_type' => ProjectTargetType::VideoUgc->value,
                'content_type' => 'animation_3d',
                'ugc_style' => '3d_character_flow',
                'ugc_duration' => 30,
                'ugc_platforms' => ['tiktok', 'youtube_shorts'],
                'tts_provider' => 'elevenlabs',
                'voice_character' => '9xbpr4eAs6X2XRr5hfZ3',
                'subtitle_style' => 'clean_shadow',
                'watermark_text' => '@alwi.studio',
                'brand_logo' => $logo,
                'ugc_batch_count' => 2,
                'brief' => 'Bahas sejarah Perahu Pinisi dengan angka 4.000 pasak kayu secara presisi.',
                'batch_items' => [
                    2 => [
                        'name' => 'Benteng Fort Rotterdam',
                        'brief' => 'Bahas sejarah arsitektur Benteng Fort Rotterdam abad ke-17.',
                    ],
                ],
                'attachments' => [$refVideo],
            ])
            ->assertRedirect();

        $p1 = Project::query()->where('name', 'Fakta Sulawesi (#1)')->firstOrFail();
        $p2 = Project::query()->where('name', 'Benteng Fort Rotterdam')->firstOrFail();
        $this->cleanupPaths[] = $p1->workspace_path;
        $this->cleanupPaths[] = $p2->workspace_path;

        $this->assertNotSame($p1->brief, $p2->brief);
        $this->assertStringContainsString('4.000 pasak kayu', $p1->brief);
        $this->assertStringContainsString('Fort Rotterdam', $p2->brief);
        $this->assertSame('elevenlabs', $p1->stack_config_json['tts_provider']);
        $this->assertSame('9xbpr4eAs6X2XRr5hfZ3', $p1->stack_config_json['voice_character']);
        $this->assertSame('clean_shadow', $p1->stack_config_json['subtitle_style']);
        $this->assertSame('@alwi.studio', $p1->stack_config_json['watermark_text']);
        $this->assertSame('docs/client-attachments/brand-logo.png', $p1->stack_config_json['brand_logo_path']);
        $this->assertFileExists($p1->workspace_path . '/docs/client-attachments/brand-logo.png');
        $this->assertFileExists($p2->workspace_path . '/docs/client-attachments/brand-logo.png');
        $this->assertFileExists($p1->workspace_path . '/docs/client-attachments/contoh-referensi.mp4');
        $this->assertFileExists($p2->workspace_path . '/docs/client-attachments/contoh-referensi.mp4');
    }

    public function test_elevenlabs_catalog_includes_popular_indonesian_voices(): void
    {
        $female = Floor2ContentCatalog::elevenLabsFemaleVoices();
        $male = Floor2ContentCatalog::elevenLabsMaleVoices();

        foreach (['TrU3igk19A4aIUi2GAA2', '4RK3Moe6TpBQ4otXBFtc', 'iWydkXKoiVtvdn4vLKp9', 'o5s6XRBkPSTD4syv6mZg', 'U3dExJoUNcmTY5H6GMuG'] as $voiceId) {
            $this->assertArrayHasKey($voiceId, $female);
        }

        foreach (['WXmGNP5rvPWuO0RYTqfP', 'zmqLb9Ysr8fUvDD7hXK8', 'SCDJ1Fy4al0KS1awS6H9', 'ZVrEtGeSUGWD8ZxwiQFj', 'Ij5fL53dSDi2wO4weHqc', 'UFHqTMrq8xJwvZqvLPBv', 'RMwK8ThMVBJ6qopVD8K9', '5sa6S1y3Hjwny6ROnxnW', 'KCiLcCPs7bkrLUKGPXsU', 'iXU0mLW4S1QJu3df6t39'] as $voiceId) {
            $this->assertArrayHasKey($voiceId, $male);
        }
    }

    public function test_dashboard_live_state_marks_completed_update_steps_ndjson_as_done(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $emp = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $account = AiAccount::query()->firstOrFail();

        $project = Project::factory()->create([
            'floor' => 2,
            'name' => 'Test Ndjson Done Project',
            'status' => ProjectStatus::Designing,
            'workspace_path' => storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/test-ndjson-' . uniqid()),
        ]);
        $this->cleanupPaths[] = $project->workspace_path;

        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $emp->id,
            'stage' => 'designing',
            'status' => TaskStatus::Running,
        ]);

        $ndjsonPath = storage_path('kantor-ai/logs/test-run-' . uniqid() . '.ndjson');
        File::ensureDirectoryExists(dirname($ndjsonPath));
        File::put($ndjsonPath, implode("\n", [
            json_encode([
                'event' => 'step_update',
                'step_update' => [
                    'step_index' => 1,
                    'step_type' => 'tool',
                    'tool_name' => 'update_steps',
                    'state' => 'ACTIVE',
                    'tool_info' => ['parameters' => ['steps' => [['title' => 'Rencana video', 'status' => 'in_progress']]]],
                ],
            ]),
            json_encode([
                'event' => 'step_update',
                'step_update' => [
                    'step_index' => 1,
                    'step_type' => 'tool',
                    'tool_name' => 'update_steps',
                    'state' => 'DONE',
                    'duration_seconds' => 0.4,
                    'tool_info' => ['parameters' => ['steps' => [['title' => 'Rencana video', 'status' => 'in_progress']]]],
                ],
            ]),
            json_encode([
                'event' => 'step_update',
                'step_update' => [
                    'step_index' => 2,
                    'step_type' => 'tool',
                    'tool_name' => 'edit_file',
                    'state' => 'DONE',
                    'duration_seconds' => 1.2,
                    'tool_info' => ['parameters' => ['Path' => 'docs/UGC_SCRIPT.md']],
                ],
            ]),
            json_encode(['event' => 'result', 'status' => 'SUCCESS']),
        ]));

        TaskRun::factory()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $account->id,
            'status' => RunStatus::Running,
            'log_path' => $ndjsonPath,
            'started_at' => now()->subMinute(),
        ]);

        try {
            $res = $this->actingAs($admin)
                ->getJson("/office/live-state?floor=2&project={$project->id}")
                ->assertOk();

            $logs = $res->json('logs') ?? [];
            $this->assertNotEmpty($logs);
            $activeLogs = array_filter($logs, fn(array $l): bool => ($l['work_state'] ?? '') === 'active');
            $this->assertCount(0, $activeLogs);
        } finally {
            File::delete($ndjsonPath);
        }
    }

    public function test_floor2_supports_parfum_shampo_and_male_female_product_audiences(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $ugcTopics = Floor2ContentCatalog::topicsByType()['video_ugc']['options'];
        $this->assertArrayHasKey('parfum_haircare', $ugcTopics);
        $this->assertArrayHasKey('mens_lifestyle', $ugcTopics);

        $audiences = Floor2ContentCatalog::productAudiences();
        $this->assertArrayHasKey('male', $audiences);
        $this->assertArrayHasKey('female', $audiences);
        $this->assertArrayHasKey('unisex', $audiences);

        $this->assertSame('male', Floor2ContentCatalog::resolveAutomaticAudience('auto', 0));
        $this->assertSame('female', Floor2ContentCatalog::resolveAutomaticAudience('auto', 1));
        $this->assertSame('unisex', Floor2ContentCatalog::resolveAutomaticAudience('auto', 2));
        $this->assertSame('unisex', Floor2ContentCatalog::resolveContextualAudience('animation_3d_code', 'kesehatan_tubuh', 'sendi_otot_saraf', 'auto', 1));
        $this->assertSame('unisex', Floor2ContentCatalog::resolveContextualAudience('animation_3d_code', 'masalah_rumah', 'wastafel_pipa_lemak', 'female', 0));
        $this->assertSame('female', Floor2ContentCatalog::resolveContextualAudience('animation_3d_code', 'kesehatan_tubuh', 'kesehatan_wanita_hormon', 'auto', 0));
        $this->assertSame('male', Floor2ContentCatalog::resolveContextualAudience('animation_3d_code', 'kesehatan_tubuh', 'stamina_vitalitas_pria', 'auto', 1));
        $this->assertSame('id-ID-ArdiNeural', Floor2ContentCatalog::resolveNeuralVoice('auto', 'parfum_haircare parfum cowok produk cowok'));

        $this->actingAs($admin)
            ->post(route('floor2.settings'), [
                'default_content_type' => 'video_ugc',
                'default_content_style' => 'ugc_review',
                'default_niche' => 'parfum_haircare',
                'default_subtopic' => 'parfum_wangi_tahan_lama',
                'default_product_audience' => 'male',
                'default_voice_gender' => 'auto',
                'video_driver' => 'ai_motion_studio',
                'video_duration' => 30,
                'default_platforms' => ['tiktok', 'instagram_reels'],
            ])
            ->assertRedirect();

        $saved = app(MuseVideoService::class)->getSettings();
        $this->assertSame('male', $saved['default_product_audience']);
        $this->assertSame('parfum_haircare', $saved['default_niche']);
        $this->assertSame('parfum_wangi_tahan_lama', $saved['default_subtopic']);
    }

    public function test_agy_runner_detects_subagent_image_quota_block_and_parses_reset_after(): void
    {
        $this->seed(DatabaseSeeder::class);
        $emp = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();

        $ws = storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/test-quota-failover-' . uniqid());
        File::ensureDirectoryExists("{$ws}/docs");
        $this->cleanupPaths[] = $ws;

        File::put("{$ws}/docs/UGC_VIDEO_PLAN.json", json_encode([
            'scenes' => [['image_path' => 'docs/scenes/scene-1.png']],
        ]));

        $project = Project::factory()->create([
            'floor' => 2,
            'workspace_path' => $ws,
            'status' => ProjectStatus::NeedsRevision,
        ]);
        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $emp->id,
            'stage' => 'building',
        ]);
        $task->setRelation('employee', $emp);

        $svc = app(AgyRunnerService::class);
        $quotaMsg = 'Status terblokir `RESOURCE_EXHAUSTED (HTTP 429)`: Your quota will reset after 4h16m0s.';

        $this->assertSame(256, AgyRunnerService::parseCooldownMinutes($quotaMsg));
        $this->assertTrue($svc->isSubagentQuotaBlocked($quotaMsg, $task, $ws));
        $this->assertFalse($svc->isSubagentQuotaBlocked('Semua scene selesai dirender dan lolos QC.', $task, $ws));

        $uiux = AiEmployee::query()->where('slug', 'uiux')->firstOrFail();
        $uiuxTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $uiux->id,
            'stage' => 'designing',
        ]);
        $uiuxTask->setRelation('employee', $uiux);
        File::put("{$ws}/docs/UI_UX_SPEC.md", implode("\n", [
            '# UI/UX Spec AW LUXE',
            str_repeat("Token desain plum, lilac, gold, kontras WCAG AA.\n", 25),
            '- public/assets/images/brand-logo.svg',
            '- public/assets/images/hero.png',
            '- public/assets/images/product-1.png',
        ]));
        File::ensureDirectoryExists("{$ws}/public/assets/images");
        File::put("{$ws}/public/assets/images/brand-logo.svg", str_repeat('x', 512));
        File::put("{$ws}/public/assets/images/hero.png", str_repeat('x', 512));

        $uiuxSummaryWithFallbackNote = "Perancangan UI/UX selesai lengkap.\n### Catatan Teknis\n- Status `image-generator`: RESOURCE_EXHAUSTED, HTTP 429; aset dirender via Studio Canvas 2D lokal.";
        // Missing product-1.png must STILL be flagged as blocked (zero corners cut)
        $this->assertTrue($svc->isSubagentQuotaBlocked($uiuxSummaryWithFallbackNote, $uiuxTask, $ws));

        File::put("{$ws}/public/assets/images/product-1.png", str_repeat('x', 512));
        $this->assertFalse($svc->isSubagentQuotaBlocked($uiuxSummaryWithFallbackNote, $uiuxTask, $ws));
        $this->assertTrue($svc->isSubagentQuotaBlocked('Status terblokir `RESOURCE_EXHAUSTED (HTTP 429)`: gagal membuat desain.', $uiuxTask, $ws));

        $account = AiAccount::factory()->create(['name' => 'Akun Pro 4']);
        $prevRun = TaskRun::query()->create([
            'project_task_id' => $uiuxTask->id,
            'ai_account_id' => $account->id,
            'status' => RunStatus::RateLimited,
            'started_at' => now(),
            'finished_at' => now(),
        ]);
        $checkpointPrompt = $svc->buildFailoverCheckpointPrompt(
            'PROMPT ASLI TUGAS',
            $uiuxTask,
            $prevRun,
            $account,
            $ws,
            'Limit kuota terdeteksi (HTTP 429).'
        );
        $this->assertStringContainsString('CHECKPOINT OTOMATIS', $checkpointPrompt);
        $this->assertStringContainsString('Akun `Akun Pro 4`', $checkpointPrompt);
        $this->assertStringContainsString('docs/UI_UX_SPEC.md', $checkpointPrompt);
        $this->assertStringContainsString('public/assets/images/product-1.png', $checkpointPrompt);
        $this->assertStringContainsString('PROMPT ASLI TUGAS', $checkpointPrompt);
        @unlink(storage_path("kantor-ai/checkpoints/task-{$uiuxTask->id}.json"));
    }

    public function test_floor2_supports_dedicated_threejs_html_3d_code_format_without_image_quota(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $this->assertArrayHasKey('animation_3d_code', \App\Support\Floor2ContentCatalog::contentTypes());
        $this->assertArrayHasKey('animation_2d_code', \App\Support\Floor2ContentCatalog::contentTypes());
        $this->assertArrayHasKey('3d_code_anatomi', \App\Support\Floor2ContentCatalog::stylesByType()['animation_3d_code']);
        $this->assertArrayHasKey('2d_code_anatomi', \App\Support\Floor2ContentCatalog::stylesByType()['animation_2d_code']);
        $this->assertArrayHasKey('kesehatan_tubuh', \App\Support\Floor2ContentCatalog::topicsByType()['animation_3d_code']['options']);
        $this->assertArrayHasKey('masalah_rumah', \App\Support\Floor2ContentCatalog::topicsByType()['animation_3d_code']['options']);
        $this->assertArrayHasKey('kesehatan_tubuh', \App\Support\Floor2ContentCatalog::topicsByType()['animation_2d_code']['options']);
        $this->assertArrayHasKey('masalah_rumah', \App\Support\Floor2ContentCatalog::topicsByType()['animation_2d_code']['options']);

        $this->actingAs($admin)
            ->get(route('dashboard', ['floor' => 2]))
            ->assertOk()
            ->assertSee('Video Animasi 3D Three.js Kode (Multi-Adegan • Tanpa Kuota Gambar)')
            ->assertSee('Video Animasi 2D HTML/SVG Kode (Multi-Adegan • Tanpa Kuota Gambar)');

        $project = Project::query()->create([
            'name' => 'Tes Sinyal Tubuh 3D HTML',
            'slug' => 'tes-sinyal-tubuh-3d-html',
            'floor' => 2,
            'target_type' => ProjectTargetType::VideoUgc,
            'brief' => 'Buat simulasi 3D HTML multi-adegan untuk sinyal tubuh.',
            'workspace_path' => storage_path('framework/testing/sinyal-3d-html'),
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'animation_3d_code',
                'style' => '3d_code_anatomi',
                'niche' => 'kesehatan_tubuh',
                'duration' => 60,
            ],
        ]);
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $winda = AiEmployee::query()->where('slug', 'uiux')->firstOrFail();

        $ditoTask = ProjectTask::query()->create([
            'project_id' => $project->id,
            'employee_id' => $dito->id,
            'stage' => 'production',
            'title' => 'Produksi 3D HTML',
            'instructions' => 'Render Scene3D.html',
            'status' => TaskStatus::Pending,
        ]);
        $this->assertFalse(\App\Services\AgyRunnerService::taskRequiresImageGeneration($ditoTask));

        // Format animation_2d_code juga berjalan tanpa kuota image-generator
        $project->update(['stack_config_json' => ['content_type' => 'animation_2d_code', 'style' => '2d_code_anatomi']]);
        $this->assertFalse(\App\Services\AgyRunnerService::taskRequiresImageGeneration($ditoTask->fresh()));

        // Lantai 1 UI/UX & format animation_3d biasa tetap membutuhkan image-generator
        $l1Project = Project::query()->create([
            'name' => 'Web App L1',
            'slug' => 'web-app-l1',
            'floor' => 1,
            'target_type' => ProjectTargetType::WebOnly,
            'brief' => 'Bangun web app lengkap.',
            'workspace_path' => storage_path('framework/testing/l1-web'),
            'status' => ProjectStatus::Planning,
        ]);
        $windaTask = ProjectTask::query()->create([
            'project_id' => $l1Project->id,
            'employee_id' => $winda->id,
            'stage' => 'design',
            'title' => 'Desain UI',
            'instructions' => 'Buat aset visual.',
            'status' => TaskStatus::Pending,
        ]);
        $this->assertTrue(\App\Services\AgyRunnerService::taskRequiresImageGeneration($windaTask));

        $project->update(['stack_config_json' => ['content_type' => 'animation_3d', 'style' => '3d_luxury_dark']]);
        $this->assertTrue(\App\Services\AgyRunnerService::taskRequiresImageGeneration($ditoTask->fresh()));
    }

    public function test_stop_all_projects_and_watchdog_and_mcp_hub_work_cleanly(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $activeProj = Project::query()->create([
            'name' => 'Active Studio Batch',
            'slug' => 'active-studio-batch',
            'floor' => 2,
            'target_type' => ProjectTargetType::VideoUgc,
            'brief' => 'Uji tombol hentikan semua proyek.',
            'workspace_path' => storage_path('framework/testing/stop-all-l2'),
            'status' => ProjectStatus::Building,
        ]);

        $this->actingAs($admin)
            ->post(route('projects.stop-all'), ['floor' => 2])
            ->assertRedirect();
        $this->assertSame(ProjectStatus::Failed, $activeProj->fresh()->status);
        AgyRunnerService::clearStopRequest($activeProj->id);

        $mcpRes = $this->actingAs($admin)->postJson(route('ai-settings.mcp.save'), [
            'name' => 'playwright-local',
            'transport' => 'stdio',
            'command' => 'npx',
            'args' => '-y @playwright/mcp@latest',
        ]);
        $mcpRes->assertOk()->assertJsonPath('ok', true);

        $report = app(\App\Services\PipelineWatchdogService::class)->heal();
        $this->assertIsArray($report);
        $this->assertArrayHasKey('zombies_resumed', $report);

        $learned = app(\App\Services\AuditLearningService::class)->extractReusableRules(
            "### Temuan #1 [Dinding Penampang]: Gunakan transisi smoothstep mulus agar bebas self-intersection.\n- **[FAIL]** Pastikan rasio CanvasTexture identik dengan PlaneGeometry."
        );
        $this->assertCount(2, $learned);
    }

    public function test_floor2_catalog_preserves_legacy_styles_and_adds_html_3d_2d_and_sport_styles(): void
    {
        $styles = Floor2ContentCatalog::stylesByType();

        // All legacy animation_3d_code + 30 HTML Three.js styles + Stadion Taktik present, zero Blender-only keys
        foreach ([
            'auto',
            '3d_code_anatomi',
            '3d_code_rumah',
            '3d_code_sejarah',
            '3d_code_sains',
            '3d_code_stadion_taktik',
            '3d_code_tarkam',
            '3d_code_ulik',
            '3d_code_infrastruktur',
            '3d_code_bedah',
            '3d_code_rancang',
            '3d_code_bongkar',
            '3d_code_innerworks',
            '3d_code_precision',
            '3d_code_skala',
            '3d_code_palung',
            '3d_code_pusaka',
            '3d_code_chronicle',
            '3d_code_worldforge',
            '3d_code_timeforge',
            '3d_code_buildforge',
            '3d_code_rintis',
            '3d_code_negeri',
            '3d_code_cerdik',
            '3d_code_lidi',
            '3d_code_tipikal',
            '3d_code_nekat',
            '3d_code_kotak',
            '3d_code_voxelverse',
            '3d_code_paperworld',
            '3d_code_pixelstory',
            '3d_code_character_flow',
            '3d_code_cinestory',
            '3d_code_panelverse',
            '3d_code_storybook',
            '3d_code_ketik',
        ] as $key3d) {
            $this->assertArrayHasKey($key3d, $styles['animation_3d_code']);
        }
        $this->assertArrayNotHasKey('3d_code_kalem', $styles['animation_3d_code']);
        $this->assertArrayNotHasKey('3d_code_hush', $styles['animation_3d_code']);

        // All 42 2D Motion Graphics styles + Sport tactical 2D + legacy 2D keys present in both animation_2d & animation_2d_code
        foreach ([
            '2d_pelita',
            '2d_arsip',
            '2d_kliping',
            '2d_geometrik',
            '2d_cuan',
            '2d_orbit',
            '2d_blueprint',
            '2d_sketsa',
            '2d_hikayat',
            '2d_terminal',
            '2d_cair',
            '2d_flatlife',
            '2d_lantang',
            '2d_peta',
            '2d_kaset',
            '2d_lempung',
            '2d_piksel',
            '2d_titik',
            '2d_mabar',
            '2d_babad',
            '2d_semesta',
            '2d_tubuh',
            '2d_chat',
            '2d_angka',
            '2d_papan',
            '2d_midnight',
            '2d_miniatur',
            '2d_tajuk',
            '2d_konglo',
            '2d_batin',
            '2d_senyap',
            '2d_merinding',
            '2d_pendar',
            '2d_teduh',
            '2d_hening',
            '2d_lidi',
            '2d_temaram',
            '2d_pikto',
            '2d_lawas',
            '2d_suar',
            '2d_lilin',
            '2d_jelaga',
        ] as $key2d) {
            $this->assertArrayHasKey($key2d, $styles['animation_2d']);
            $this->assertArrayHasKey($key2d, $styles['animation_2d_code']);
        }
        $this->assertArrayHasKey('2d_taktik_sport', $styles['animation_2d']);
        $this->assertArrayHasKey('2d_code_taktik_sport', $styles['animation_2d_code']);

        // Automatic style resolver maps football/sports accurately
        $this->assertSame(
            '3d_code_tarkam',
            Floor2ContentCatalog::resolveAutomaticStyle('animation_3d_code', 'auto', 'olahraga_sport', 'bola_momen_lucu')
        );
        $this->assertSame(
            '3d_code_stadion_taktik',
            Floor2ContentCatalog::resolveAutomaticStyle('animation_3d_code', 'auto', 'olahraga_sport', 'bola_taktik_strategi')
        );
        $this->assertSame(
            '2d_taktik_sport',
            Floor2ContentCatalog::resolveAutomaticStyle('animation_2d', 'auto', 'olahraga_sport', 'bola_fakta_rahasia')
        );
    }

    public function test_tari_script_audit_revisi_naskah_routes_sinta_before_dito_and_enforces_natural_indonesian(): void
    {
        $this->seed(DatabaseSeeder::class);

        $workspace = sys_get_temp_dir() . '/kantor-f2-script-audit-' . uniqid();
        $this->cleanupPaths[] = $workspace;
        File::ensureDirectoryExists("{$workspace}/docs");
        File::ensureDirectoryExists("{$workspace}/public/videos");
        File::put("{$workspace}/public/videos/ugc-final.mp4", $this->buildSyntheticMp4(1080, 1920, 60, true));
        File::put("{$workspace}/docs/UGC_SCRIPT.md", "# UGC Script\nRebahan di AC kering bikin bantalan hidung bengkak dan minum hangat.");
        File::put("{$workspace}/docs/UGC_VIDEO_PLAN.json", json_encode([
            'content_title' => 'Kenapa Hidung Mampet Saat Rebahan di Kamar AC?',
            'voiceover_text' => 'Rebahan di AC kering bikin bantalan hidung bengkak.',
            'scenes' => [
                ['scene_number' => 1, 'title' => 'Atur Bantal dan Buang Pelan', 'voiceover_segment' => 'Rebahan di AC kering bikin bantalan hidung bengkak.'],
            ],
        ]));
        File::put("{$workspace}/docs/CAPTION_PACK.md", "# Caption\nCek di tautan bawah, ya.\n\n#SinyalTubuh");

        $project = Project::factory()->create([
            'name' => 'Autopilot L2 — Test Audit Naskah',
            'floor' => 2,
            'workspace_path' => $workspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Auditing,
            'max_revisions' => 5,
            'stack_config_json' => [
                'content_type' => 'animation_3d_code',
                'niche' => 'kesehatan_tubuh',
                'sub_topic' => 'paru_tht_sinus',
                'style' => '3d_code_anatomi',
                'video_engine' => 'ai_motion_studio',
                'duration' => 60,
                'platforms' => ['tiktok'],
            ],
        ]);

        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $tari = AiEmployee::query()->where('slug', 'ugc_reviewer')->firstOrFail();
        $nadia = AiEmployee::query()->where('slug', 'ugc_qc')->firstOrFail();

        $sintaInitialTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $sinta->id,
            'stage' => 'designing',
            'status' => TaskStatus::Passed,
            'iteration' => 1,
        ]);

        $tariTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $tari->id,
            'stage' => 'auditing',
            'title' => 'Review Audio/Suara, Visual Animasi & Kesesuaian Genre',
            'status' => TaskStatus::Pending,
            'iteration' => 1,
        ]);

        ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $nadia->id,
            'stage' => 'auditing',
            'title' => 'Audit Kepatuhan Platform & Paket Siap Posting',
            'status' => TaskStatus::Pending,
            'iteration' => 1,
        ]);

        $job = new RunProjectPipelineJob($project->id);
        AgyRunnerService::clearStopRequest($project->id);
        $sintaPrompt = $job->buildPrompt($project, $sintaInitialTask, $workspace);
        $tariPrompt = $job->buildPrompt($project, $tariTask, $workspace);

        $this->assertStringContainsString('STANDAR MUTLAK BAHASA INDONESIA LISAN NATURAL', $sintaPrompt);
        $this->assertStringContainsString('ANTI KALIMAT BUNTUNG', $sintaPrompt);
        $this->assertStringContainsString('Olahraga & Sepak Bola (', $sintaPrompt);
        $this->assertStringContainsString('Sejarah, Politik, Geopolitik & Fakta Dunia:', $sintaPrompt);
        $this->assertStringContainsString('AUDIT WAJIB KELUWEZAN BAHASA INDONESIA, KELENGKAPAN INFORMASI, ANTI-KBBI-KAKU & AKURASI FAKTA/ATURAN DI SEMUA TEMA', $tariPrompt);
        $this->assertStringContainsString('[REVISI_NASKAH]', $tariPrompt);

        // Verify other themes & formats (e.g. image_design Politik/Sejarah & Raka Olahraga/Bola) also enforce natural Indonesian + [REVISI_NASKAH]
        $raka = AiEmployee::query()->where('slug', 'ugc_strategist')->firstOrFail();
        $sportCarouselProject = Project::factory()->create([
            'name' => 'Carousel Sejarah & Taktik Bola',
            'floor' => 2,
            'workspace_path' => $workspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'image_design',
                'niche' => 'olahraga_sport',
                'sub_topic' => 'taktik_formasi_jenius',
                'style' => 'img_sport_statistik',
                'platforms' => ['instagram_reels'],
            ],
        ]);
        $rakaSportTask = ProjectTask::factory()->create([
            'project_id' => $sportCarouselProject->id,
            'employee_id' => $raka->id,
            'stage' => 'planning',
        ]);
        $tariCarouselTask = ProjectTask::factory()->create([
            'project_id' => $sportCarouselProject->id,
            'employee_id' => $tari->id,
            'stage' => 'auditing',
        ]);
        $sportJob = new RunProjectPipelineJob($sportCarouselProject->id);
        $this->assertStringContainsString('ANTI TERJEMAHAN HARFIAH & ANTI KATA KBBI KAKU', $sportJob->buildPrompt($sportCarouselProject, $rakaSportTask, $workspace));
        $this->assertStringContainsString('[REVISI_NASKAH]', $sportJob->buildPrompt($sportCarouselProject, $tariCarouselTask, $workspace));

        $executionOrder = [];
        $capturedSintaRevPrompt = '';
        $tariCallCount = 0;

        $fakeRunner = \Mockery::mock(AgyRunnerService::class);
        $fakeRunner->shouldReceive('runTaskWithFailover')
            ->andReturnUsing(function (ProjectTask $t, string $prompt) use (&$executionOrder, &$capturedSintaRevPrompt, &$tariCallCount, $workspace): TaskRun {
                $slug = (string) $t->employee?->slug;
                $executionOrder[] = $slug;

                if ($slug === 'ugc_reviewer') {
                    $tariCallCount++;
                    if ($tariCallCount === 1) {
                        $failDoc = "# VIDEO REVIEW\n[REVISI_NASKAH] Kalimat 'rebahan di AC kering', 'bantalan hidung', dan 'Atur Bantal dan Buang Pelan' masih kaku & buntung (< 9/10).\nVERDICT: FAIL";
                        File::put("{$workspace}/docs/VIDEO_REVIEW.md", $failDoc);

                        return TaskRun::factory()->make([
                            'status' => RunStatus::Success,
                            'output_text' => $failDoc,
                        ]);
                    }

                    $passDoc = "# VIDEO REVIEW\nSeluruh visual >= 9.3/10 dan bahasa Indonesia sudah 100% luwes natural >= 9.5/10.\nVERDICT: PASS";
                    File::put("{$workspace}/docs/VIDEO_REVIEW.md", $passDoc);

                    return TaskRun::factory()->make([
                        'status' => RunStatus::Success,
                        'output_text' => $passDoc,
                    ]);
                }

                if ($slug === 'ugc_script') {
                    $capturedSintaRevPrompt = $prompt;
                    File::put("{$workspace}/docs/UGC_SCRIPT.md", "# UGC Script\nRebahan di kamar ber-AC yang udaranya kering bikin dinding dalam hidung membengkak.");
                    File::put("{$workspace}/docs/UGC_VIDEO_PLAN.json", json_encode([
                        'content_title' => 'Kenapa Hidung Mampet Sebelah Saat Rebahan di Kamar Ber-AC?',
                        'voiceover_text' => 'Rebahan di kamar ber-AC yang udaranya kering bikin dinding dalam hidung membengkak.',
                        'scenes' => [
                            ['scene_number' => 1, 'title' => 'Tidur Agak Tinggi & Buang Ingus Pelan', 'voiceover_segment' => 'Rebahan di kamar ber-AC yang udaranya kering bikin dinding dalam hidung membengkak.'],
                        ],
                    ]));

                    return TaskRun::factory()->make([
                        'status' => RunStatus::Success,
                        'output_text' => 'Naskah diperbaiki menjadi Bahasa Indonesia lisan yang natural.',
                    ]);
                }

                if ($slug === 'ugc_producer') {
                    return TaskRun::factory()->make([
                        'status' => RunStatus::Success,
                        'output_text' => 'Video & suara baru dirender ulang.',
                    ]);
                }

                File::put("{$workspace}/docs/POSTING_PACK.md", "# Posting Pack\nSiap tayang.\n\n#SinyalTubuh");
                File::put("{$workspace}/docs/QA_REPORT.md", "# QA Report\nVERDICT: PASS");

                return TaskRun::factory()->make([
                    'status' => RunStatus::Success,
                    'output_text' => "QA selesai.\nVERDICT: PASS",
                ]);
            });

        $job->handle($fakeRunner);

        $this->assertSame(
            ['ugc_reviewer', 'ugc_script', 'ugc_producer', 'ugc_reviewer', 'ugc_qc'],
            $executionOrder,
            'Logs: ' . \App\Models\TaskLog::query()->pluck('message')->implode(' | ') . ' | Status: ' . $project->fresh()->status->value . ' | Tasks: ' . $project->tasks()->pluck('status', 'title')->toJson()
        );
        $this->assertStringContainsString('MODE REVISI NASKAH NATURAL INDONESIA', $capturedSintaRevPrompt);
        $this->assertSame(ProjectStatus::Completed, $project->fresh()->status);
    }

    public function test_floor2_2d_story_world_camera_karaoke_green_and_foley_sfx_catalog_integration(): void
    {
        $this->seed(DatabaseSeeder::class);

        $styles2dCode = Floor2ContentCatalog::stylesByType()['animation_2d_code'] ?? [];
        $styles2d = Floor2ContentCatalog::stylesByType()['animation_2d'] ?? [];
        $this->assertArrayHasKey('2d_cerita_akar', $styles2dCode);
        $this->assertArrayHasKey('2d_cerita_akar', $styles2d);
        $this->assertArrayHasKey('karaoke_green', Floor2ContentCatalog::subtitleStyles());

        $this->assertSame(
            'karaoke_green',
            Floor2ContentCatalog::resolveSubtitleStyle('auto', '2d_cerita_akar', 'animation_2d_code', 'Parabel dua benih dan batu besar')
        );
        $this->assertSame(
            'motivasi_inspirasi',
            Floor2ContentCatalog::resolveAutomaticNiche('animation_2d_code', '2d_cerita_akar')
        );
        $this->assertSame(
            '2d_cerita_akar',
            Floor2ContentCatalog::resolveAutomaticStyle('animation_2d_code', 'auto', 'motivasi_inspirasi', '', '', 0)
        );

        $workspace = sys_get_temp_dir() . '/kantor-f2-story2d-' . uniqid();
        $this->cleanupPaths[] = $workspace;
        File::ensureDirectoryExists("{$workspace}/docs");

        $project = Project::factory()->create([
            'name' => 'Parabel Dua Benih dan Batu Raksasa',
            'floor' => 2,
            'workspace_path' => $workspace,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'niche' => 'motivasi_inspirasi',
                'ugc_style' => '2d_cerita_akar',
                'subtitle_style' => 'auto',
                'duration' => 60,
                'platforms' => ['instagram_reels', 'tiktok'],
            ],
        ]);

        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $sintaTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $sinta->id,
            'stage' => 'planning',
        ]);
        $ditoTask = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $dito->id,
            'stage' => 'building',
        ]);

        $job = new RunProjectPipelineJob($project->id);
        $sintaPrompt = $job->buildPrompt($project, $sintaTask, $workspace);
        $ditoPrompt = $job->buildPrompt($project, $ditoTask, $workspace);

        $this->assertStringContainsString('rock_crack', $sintaPrompt);
        $this->assertStringContainsString('sfx_events', $sintaPrompt);
        $this->assertStringContainsString('"subtitle_style": "karaoke_green"', $sintaPrompt);
        $this->assertStringContainsString('"hide_top_title": true', $sintaPrompt);

        $this->assertStringContainsString('KantorMotion.createCamera2D', $ditoPrompt);
        $this->assertStringContainsString('window.Kantor2D', $ditoPrompt);
        $this->assertStringContainsString('whipPan', $ditoPrompt);

        $audioDir = storage_path('kantor-ai/tools/studio-audio');
        foreach ([
            'bgm_story_piano.wav',
            'sfx_whip_whoosh.wav',
            'sfx_rock_crack.wav',
            'sfx_heavy_thud.wav',
            'sfx_thunder_storm.wav',
            'sfx_earth_rumble.wav',
            'sfx_wood_grow.wav',
            'sfx_cartoon_boing.wav',
            'sfx_stone_bounce.wav',
            'sfx_counter_tick.wav',
        ] as $wavName) {
            $this->assertFileExists("{$audioDir}/{$wavName}");
        }
    }

    public function test_universal_natural_complete_scripts_flexible_duration_42_sfx_and_2d_3d_vfx_camera_kit(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. Verify all 55 studio audio tracks (13 BGM + 42 SFX) exist on disk
        $audioDir = storage_path('kantor-ai/tools/studio-audio');
        $bgmFiles = glob("{$audioDir}/bgm_*.wav") ?: [];
        $sfxFiles = glob("{$audioDir}/sfx_*.wav") ?: [];
        $this->assertGreaterThanOrEqual(13, count($bgmFiles));
        $this->assertGreaterThanOrEqual(42, count($sfxFiles));
        foreach ([
            'sfx_rain_gentle.wav',
            'sfx_wind_gust.wav',
            'sfx_fire_crackle.wav',
            'sfx_glass_shatter.wav',
            'sfx_bubble_pop.wav',
            'sfx_coin_clink.wav',
            'sfx_clock_tick.wav',
            'sfx_crowd_cheer.wav',
            'sfx_whistle_blow.wav',
            'sfx_keyboard_type.wav',
            'sfx_door_slam.wav',
            'sfx_riser_tension.wav',
            'sfx_success_fanfare.wav',
        ] as $newWav) {
            $this->assertFileExists("{$audioDir}/{$newWav}");
        }

        // 2. Verify After Effects 2D/3D camera & deterministic particle VFX helpers are bundled in gsap.bundle.js
        $bundleJs = (string) File::get(storage_path('kantor-ai/tools/gsap.bundle.js'));
        foreach ([
            'punchZoom',
            'drift',
            'dollyZoom',
            'shakeCamera3D',
            'punchZoom3D',
            'createBurst3D',
            'createShockwave3D',
            'createWeatherParticles3D',
            'createParticles',
            'createShockwave',
            'createSpeedLines',
            'createLightRays',
        ] as $apiSymbol) {
            $this->assertStringContainsString($apiSymbol, $bundleJs);
        }

        // 3. Verify flexible longer duration passes inspection (e.g., 95s video for 60s baseline target passes, 45s fails)
        $tmpDir = storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/test-flex-dur-' . uniqid());
        File::ensureDirectoryExists($tmpDir);
        $this->cleanupPaths[] = $tmpDir;
        $longMp4 = "{$tmpDir}/long-95s.mp4";
        $shortMp4 = "{$tmpDir}/short-45s.mp4";
        File::put($longMp4, $this->buildSyntheticMp4(1080, 1920, 95, true));
        File::put($shortMp4, $this->buildSyntheticMp4(1080, 1920, 45, true));

        $muse = app(MuseVideoService::class);
        $longRes = $muse->inspectVideoFile($longMp4, 60);
        $shortRes = $muse->inspectVideoFile($shortMp4, 60);
        $this->assertTrue($longRes['passed'], 'Video naturally longer than 60s baseline (95s) must PASS.');
        $this->assertFalse($shortRes['passed'], 'Video shorter than 60s baseline (45s) must FAIL.');

        // 4. Verify Sinta, Dito (2D & 3D), & Tari prompts embed flexible duration, complete natural scripts, & 2D/3D camera/VFX
        $project3d = Project::factory()->create([
            'name' => 'Kenapa Tidur Miring Kiri Bikin Lambung Lebih Nyaman',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'animation_3d_code',
                'niche' => 'kesehatan_tubuh',
                'ugc_style' => '3d_code_anatomi',
                'duration' => 60,
                'platforms' => ['tiktok'],
            ],
        ]);
        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $tari = AiEmployee::query()->where('slug', 'ugc_reviewer')->firstOrFail();

        $sintaTask = ProjectTask::factory()->create(['project_id' => $project3d->id, 'employee_id' => $sinta->id, 'stage' => 'planning']);
        $ditoTask = ProjectTask::factory()->create(['project_id' => $project3d->id, 'employee_id' => $dito->id, 'stage' => 'building']);
        $tariTask = ProjectTask::factory()->create(['project_id' => $project3d->id, 'employee_id' => $tari->id, 'stage' => 'auditing']);

        $job = new RunProjectPipelineJob($project3d->id);
        $sintaPrompt = $job->buildPrompt($project3d, $sintaTask, $tmpDir);
        $ditoPrompt = $job->buildPrompt($project3d, $ditoTask, $tmpDir);
        $tariPrompt = $job->buildPrompt($project3d, $tariTask, $tmpDir);

        $this->assertStringContainsString('BOLEH LEBIH PANJANG', $sintaPrompt);
        $this->assertStringContainsString('126–210 kata', $sintaPrompt);
        $this->assertStringContainsString('42 Foley SFX Studio', $sintaPrompt);
        $this->assertStringContainsString('HOOK AWAL NATURAL', $sintaPrompt);
        $this->assertStringContainsString('TANPA titik dua (`:`)', $sintaPrompt);
        $this->assertStringContainsString('createWeatherParticles3D', $ditoPrompt);
        $this->assertStringContainsString('createBurst3D', $ditoPrompt);
        $this->assertStringContainsString('punchZoom', $ditoPrompt);
        $this->assertStringContainsString('kurang lengkap informasinya', $tariPrompt);

        // 5. Verify Project::resolveContentTitleFromWorkspace automatically strips stiff essay colon metaphor prefixes
        $colonWs = storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/test-colon-title-' . uniqid());
        File::ensureDirectoryExists("{$colonWs}/docs");
        $this->cleanupPaths[] = $colonWs;
        File::put("{$colonWs}/docs/UGC_VIDEO_PLAN.json", json_encode([
            'content_title' => 'Kisah Bola di Bawah Air: Kenapa Semakin Dipaksa Lupa, Pikiran Justru Makin Berat?',
        ]));
        $this->assertSame(
            'Kenapa Semakin Dipaksa Lupa, Pikiran Justru Makin Berat?',
            Project::resolveContentTitleFromWorkspace($colonWs)
        );
    }

    public function test_map_projects_autopost_to_ig_garis_peta_and_personal_yt_fb_only(): void
    {
        $ws = storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/test-map-routing-' . uniqid());
        File::ensureDirectoryExists("{$ws}/public/videos");
        File::ensureDirectoryExists("{$ws}/docs");
        $this->cleanupPaths[] = $ws;

        File::put("{$ws}/public/videos/ugc-final.mp4", $this->buildSyntheticMp4(1080, 1920, 45, true));
        File::put("{$ws}/public/videos/.thumb-embedded.json", '{"ok":true}');
        File::put("{$ws}/docs/CAPTION_PACK.md", "## Instagram\nCaption uji peta Indonesia\n#GarisPeta\n");

        $muse = app(MuseVideoService::class);
        $muse->saveSettings([
            'repliz_enabled' => true,
            'repliz_access_key' => 'rk-test',
            'repliz_secret_key' => 'rs-test',
            'repliz_selected_accounts' => ['acc_fb_alwi', 'acc_yt_alwi'],
        ]);

        Http::fake([
            'https://api.repliz.com/public/account*' => Http::response([
                'docs' => [
                    ['id' => 'acc_fb_alwi', 'platform' => 'facebook', 'name' => 'Muh Alwi Syahrir', 'is_connected' => true],
                    ['id' => 'acc_ig_peta', 'platform' => 'instagram', 'name' => 'GARIS PETA', 'username' => 'garispeta', 'is_connected' => true],
                    ['id' => 'acc_yt_peta', 'platform' => 'youtube', 'name' => 'GARSI PETA', 'username' => '@garispeta_id', 'is_connected' => true],
                    ['id' => 'acc_yt_alwi', 'platform' => 'youtube', 'name' => 'Alwi Mz', 'username' => '@muhalwisyahrir', 'is_connected' => true],
                    ['id' => 'acc_tt_alwi', 'platform' => 'tiktok', 'name' => 'MUH ALWI SYAHRIR', 'username' => 'alwims21', 'is_connected' => true],
                    ['id' => 'acc_ig_alwi', 'platform' => 'instagram', 'name' => 'Muh Alwi Syahrir', 'username' => 'muhalwisyahrir99', 'is_connected' => true],
                ],
            ], 200),
            'https://api.repliz.com/public/storage/file/init' => Http::response([
                '_id' => 'f1',
                'uploadUrl' => 'https://upload.example.test/put',
            ], 200),
            'https://upload.example.test/put' => Http::response('ok', 200),
            'https://api.repliz.com/public/storage/file/*/complete' => Http::response([
                'url' => 'https://cdn.example.test/map.mp4',
            ], 200),
            'https://api.repliz.com/public/schedule' => Http::response([
                'data' => ['_id' => 'sch_1'],
            ], 200),
        ]);

        $project = Project::factory()->create([
            'floor' => 2,
            'name' => 'Kenapa Satu Pulau Sebatik Terbelah Dua Negara?',
            'workspace_path' => $ws,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'ugc_style' => '2d_peta',
                'style_key' => '2d_peta',
                'watermark_text' => 'GARIS PETA',
            ],
        ]);

        $res = app(ReplizAutoPostService::class)->publishProject($project);
        $this->assertTrue($res['ok']);
        $this->assertSame(3, $res['posted']);

        $scheduledIds = collect($res['results'])->pluck('account_id')->all();
        $this->assertEqualsCanonicalizing(['acc_ig_peta', 'acc_yt_alwi', 'acc_fb_alwi'], $scheduledIds);
        $this->assertNotContains('acc_yt_peta', $scheduledIds);
        $this->assertNotContains('acc_tt_alwi', $scheduledIds);
        $this->assertNotContains('acc_ig_alwi', $scheduledIds);
    }

    public function test_2d_peta_single_canvas_natural_earth_details_sfx_guard_and_style_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $bundleJs = (string) File::get(storage_path('kantor-ai/tools/gsap.bundle.js'));
        foreach ([
            'createDetailedHouse25D',
            'createFoliageCluster',
            'createVolcanoIcon',
            'createBorderPillar',
            '"sebatik":',
            '"sunda_strait":',
        ] as $symbol) {
            $this->assertStringContainsString($symbol, $bundleJs);
        }

        $tmpDir = storage_path('kantor-ai/workspaces/lantai-2-studio-ugc/test-peta-guard-' . uniqid());
        File::ensureDirectoryExists($tmpDir);
        $this->cleanupPaths[] = $tmpDir;

        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $tari = AiEmployee::query()->where('slug', 'ugc_reviewer')->firstOrFail();
        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();

        File::ensureDirectoryExists("{$tmpDir}/docs");
        File::put("{$tmpDir}/docs/Scene2D.html", '<svg><g id="scene-1"></g><g id="scene-2"></g><g id="scene-3"></g></svg>');

        $petaProject = Project::factory()->create([
            'name' => 'Kenapa Pulau Sebatik Terbelah Dua Negara?',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Building,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'niche' => 'sejarah_unik_dunia',
                'ugc_style' => '2d_peta',
                'duration' => 60,
                'platforms' => ['instagram', 'youtube', 'facebook'],
            ],
        ]);
        $petaSintaTask = ProjectTask::factory()->create(['project_id' => $petaProject->id, 'employee_id' => $sinta->id, 'stage' => 'designing']);
        $petaDitoTask = ProjectTask::factory()->create(['project_id' => $petaProject->id, 'employee_id' => $dito->id, 'stage' => 'building']);
        $petaRevDitoTask = ProjectTask::factory()->create(['project_id' => $petaProject->id, 'employee_id' => $dito->id, 'stage' => 'revision', 'iteration' => 2]);
        $petaTariTask = ProjectTask::factory()->create(['project_id' => $petaProject->id, 'employee_id' => $tari->id, 'stage' => 'auditing']);

        $petaJob = new RunProjectPipelineJob($petaProject->id);
        $petaSintaPrompt = $petaJob->buildPrompt($petaProject, $petaSintaTask, $tmpDir);
        $petaDitoPrompt = $petaJob->buildPrompt($petaProject, $petaDitoTask, $tmpDir);
        $petaRevDitoPrompt = $petaJob->buildPrompt($petaProject, $petaRevDitoTask, $tmpDir);
        $petaTariPrompt = $petaJob->buildPrompt($petaProject, $petaTariTask, $tmpDir);

        $this->assertStringContainsString('thumbnail_title', $petaSintaPrompt);
        $this->assertStringContainsString('SATU KANVAS', $petaDitoPrompt);
        $this->assertStringContainsString('Hero Map Bubble', $petaDitoPrompt);
        $this->assertStringContainsString('createDetailedHouse25D', $petaDitoPrompt);
        $this->assertStringContainsString('createFoliageCluster', $petaDitoPrompt);
        $this->assertStringContainsString('thumbnail_title', $petaDitoPrompt);
        $this->assertStringContainsString('SFX KALEM', $petaDitoPrompt);
        $this->assertStringContainsString('REBUILD ARSITEKTUR SATU KANVAS', $petaRevDitoPrompt);
        $this->assertStringContainsString('SATU kanvas', $petaTariPrompt);
        $this->assertStringContainsString('thumbnail.jpg', $petaTariPrompt);
        $this->assertStringContainsString('ANTI-LEBAY SFX', $petaTariPrompt);

        // Ensure 2d_duel_diorama stays isolated and does NOT receive 2d_peta single-canvas map guards
        $duelProject = Project::factory()->create([
            'name' => 'Kenapa Dua Toko Selalu Bersebelahan?',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Building,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'niche' => 'psikologi_bisnis',
                'ugc_style' => '2d_duel_diorama',
                'duration' => 60,
                'platforms' => ['tiktok'],
            ],
        ]);
        $duelDitoTask = ProjectTask::factory()->create(['project_id' => $duelProject->id, 'employee_id' => $dito->id, 'stage' => 'building']);
        $duelPrompt = (new RunProjectPipelineJob($duelProject->id))->buildPrompt($duelProject, $duelDitoTask, $tmpDir);
        $this->assertStringNotContainsString('SATU KANVAS', $duelPrompt);
        $this->assertStringNotContainsString('createDetailedHouse25D', $duelPrompt);
        $this->assertStringContainsString('2d_duel_diorama', $duelPrompt);

        // Verify youtube_long_doc scales targets dynamically for 12-minute (720s) kingdom history docs
        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $yt12Project = Project::factory()->create([
            'name' => 'Sejarah Kerajaan Sriwijaya dalam 12 Menit (Dari Awal Berdiri Hingga Runtuh)',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Building,
            'stack_config_json' => [
                'content_type' => 'youtube_long_doc',
                'niche' => 'kerajaan_indonesia',
                'subtopic' => 'kerajaan_hindu_buddha',
                'ugc_style' => '25d_dokumenter_alwi',
                'duration' => 720,
                'platforms' => ['youtube_video'],
            ],
        ]);
        $ytSintaTask = ProjectTask::factory()->create(['project_id' => $yt12Project->id, 'employee_id' => $sinta->id, 'stage' => 'scripting']);
        $ytDitoTask = ProjectTask::factory()->create(['project_id' => $yt12Project->id, 'employee_id' => $dito->id, 'stage' => 'building']);
        $ytSintaPrompt = (new RunProjectPipelineJob($yt12Project->id))->buildPrompt($yt12Project, $ytSintaTask, $tmpDir);
        $ytDitoPrompt = (new RunProjectPipelineJob($yt12Project->id))->buildPrompt($yt12Project, $ytDitoTask, $tmpDir);
        $this->assertStringContainsString('MINIMAL 12 MENIT', $ytSintaPrompt);
        $this->assertStringContainsString('15–20+ MENIT', $ytSintaPrompt);
        $this->assertStringContainsString('dalam <X> Menit', $ytSintaPrompt);
        $this->assertStringContainsString('51–90', $ytSintaPrompt);
        $this->assertStringContainsString('MINIMAL 12 MENIT / 720 DETIK', $ytDitoPrompt);
        $this->assertStringContainsString('dalam {actualMin} Menit', $ytDitoPrompt);
        $this->assertStringContainsString('51–90', $ytDitoPrompt);

        // Verify workspace API exposes repliz_post_url & per-platform repliz_accounts inside ugc_meta
        app(MuseVideoService::class)->saveSettings([
            'repliz_selected_accounts' => ['acc-fb', 'acc-yt'],
            'repliz_cached_accounts' => [
                ['id' => 'acc-fb', 'platform' => 'facebook', 'name' => 'Muh Alwi Syahrir', 'is_connected' => true],
                ['id' => 'acc-yt', 'platform' => 'youtube', 'name' => 'Alwi Mz', 'is_connected' => true],
                ['id' => 'acc-ig-peta', 'platform' => 'instagram', 'name' => 'GARIS PETA', 'is_connected' => true],
                ['id' => 'acc-yt-peta', 'platform' => 'youtube', 'name' => 'GARIS PETA', 'is_connected' => true],
            ],
        ]);
        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $wsRes = $this->actingAs($admin)->getJson("/projects/{$yt12Project->id}/workspace");
        $wsRes->assertOk()
            ->assertJsonPath('ugc_meta.repliz_post_url', "/projects/{$yt12Project->id}/repliz-post")
            ->assertJsonCount(1, 'ugc_meta.repliz_accounts')
            ->assertJsonPath('ugc_meta.repliz_accounts.0.id', 'acc-yt')
            ->assertJsonPath('ugc_meta.repliz_accounts.0.label', 'Post YT');

        // Verify read_elevenlabs_config.php emits valid JSON with has_funded_account key
        $cfgJson = shell_exec('php ' . escapeshellarg(storage_path('kantor-ai/tools/read_elevenlabs_config.php')));
        $cfg = json_decode((string) $cfgJson, true);
        $this->assertIsArray($cfg);
        $this->assertArrayHasKey('has_funded_account', $cfg);
        $this->assertIsBool($cfg['has_funded_account']);
    }

    public function test_edukasi_kreator_catalog_prompts_and_strict_repliz_targeting(): void
    {
        $this->seed(DatabaseSeeder::class);

        $topics = Floor2ContentCatalog::topicsByType();
        foreach (['animation_3d', 'animation_3d_code', 'animation_2d', 'animation_2d_code', 'image_design'] as $type) {
            $this->assertArrayHasKey('edukasi_kreator', $topics[$type]['options']);
            $this->assertArrayHasKey('edukasi_fb_pro', $topics[$type]['options']);
        }
        $this->assertArrayNotHasKey('edukasi_kreator', $topics['video_ugc']['options']);
        $this->assertArrayNotHasKey('edukasi_fb_pro', $topics['video_ugc']['options']);

        $subs = Floor2ContentCatalog::subtopicsByTopic()['edukasi_kreator'];
        $this->assertArrayHasKey('auto', $subs);
        $this->assertCount(22, $subs); // auto + 15 umum + 6 FB Pro
        $this->assertArrayHasKey('hook_3_detik', $subs);
        $this->assertArrayHasKey('judul_thumbnail_ctr', $subs);
        $this->assertArrayHasKey('hashtag_seo_fyp', $subs);
        $this->assertArrayHasKey('durasi_ideal_video', $subs);
        $this->assertArrayHasKey('jam_upload_konsistensi', $subs);
        $this->assertArrayHasKey('fb_pro_pemula', $subs);
        $this->assertArrayHasKey('fb_pro_monetisasi', $subs);
        $this->assertArrayHasKey('fb_pro_jangkauan_interaksi', $subs);
        $this->assertArrayHasKey('fb_pro_pelanggaran_kpm', $subs);
        $this->assertArrayHasKey('fb_pro_gaji_payout', $subs);
        $this->assertArrayHasKey('fb_pro_reels_vod_jadwal', $subs);

        $fbSubs = Floor2ContentCatalog::subtopicsByTopic()['edukasi_fb_pro'];
        $this->assertArrayHasKey('auto', $fbSubs);
        $this->assertCount(13, $fbSubs); // auto + 12 FB Pro subtopics
        $this->assertArrayHasKey('fb_pro_banding_pemulihan', $fbSubs);
        $this->assertArrayHasKey('fb_pro_dasbor_analitik', $fbSubs);
        $this->assertArrayHasKey('fb_pro_fb_affiliate_bisnis', $fbSubs);

        $this->assertSame('edukasi_kreator', Floor2ContentCatalog::resolveAutomaticNiche('animation_2d_code', 'auto', 'tips hook 3 detik dan hastag biar fyp'));
        $this->assertSame('edukasi_fb_pro', Floor2ContentCatalog::resolveAutomaticNiche('animation_2d_code', 'auto', 'tips fb pro biar lolos monetisasi dan hindari kpm'));
        $this->assertSame('2d_papan', Floor2ContentCatalog::resolveAutomaticStyle('animation_2d_code', 'auto', 'edukasi_fb_pro', 'fb_pro_pemula', '', 0));
        $this->assertSame('2d_papan', Floor2ContentCatalog::resolveAutomaticStyle('animation_2d_code', 'auto', 'edukasi_kreator', 'hook_3_detik', '', 0));

        $raka = AiEmployee::query()->where('slug', 'ugc_strategist')->firstOrFail();
        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $tmpDir = sys_get_temp_dir() . '/kantor-edukasi-kreator-' . uniqid();
        $this->cleanupPaths[] = $tmpDir;
        File::ensureDirectoryExists("{$tmpDir}/docs");

        $project = Project::factory()->create([
            'name' => '3 Detik Pertama Penentu FYP',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'niche' => 'edukasi_kreator',
                'subtopic' => 'hook_3_detik',
                'ugc_style' => '2d_papan',
                'duration' => 50,
                'platforms' => ['youtube_shorts', 'facebook_reels'],
                'repliz_target_account_ids' => ['acc-yt-alwi', 'acc-fb-alwi'],
            ],
        ]);
        $rakaTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $raka->id, 'stage' => 'planning']);
        $sintaTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $sinta->id, 'stage' => 'designing']);

        $rakaPrompt = (new RunProjectPipelineJob($project->id))->buildPrompt($project, $rakaTask, $tmpDir);
        $sintaPrompt = (new RunProjectPipelineJob($project->id))->buildPrompt($project, $sintaTask, $tmpDir);
        $this->assertStringContainsString('BEFORE vs AFTER', $rakaPrompt);
        $this->assertStringContainsString('FORMULA WAJIB NASKAH EDUKASI KREATOR', $sintaPrompt);

        $fbProProject = Project::factory()->create([
            'name' => 'Hindari KPM di FB Pro',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'niche' => 'edukasi_fb_pro',
                'subtopic' => 'auto',
                'ugc_style' => '2d_papan',
                'duration' => 50,
                'platforms' => ['facebook_reels'],
            ],
        ]);
        $fbProRakaTask = ProjectTask::factory()->create(['project_id' => $fbProProject->id, 'employee_id' => $raka->id, 'stage' => 'planning']);
        $fbProSintaTask = ProjectTask::factory()->create(['project_id' => $fbProProject->id, 'employee_id' => $sinta->id, 'stage' => 'designing']);
        $this->assertStringContainsString('FACEBOOK PRO', (new RunProjectPipelineJob($fbProProject->id))->buildPrompt($fbProProject, $fbProRakaTask, $tmpDir));
        $this->assertStringContainsString('KHUSUS `FB Pro`', (new RunProjectPipelineJob($fbProProject->id))->buildPrompt($fbProProject, $fbProSintaTask, $tmpDir));

        app(MuseVideoService::class)->saveSettings([
            'repliz_access_key' => 'test-key',
            'repliz_secret_key' => 'test-secret',
            'repliz_enabled' => true,
            'repliz_selected_accounts' => ['acc-yt-alwi', 'acc-tt-alwi', 'acc-ig-alwi', 'acc-fb-alwi'],
            'repliz_cached_accounts' => [
                ['id' => 'acc-yt-alwi', 'platform' => 'youtube', 'name' => 'Alwi Mz', 'is_connected' => true],
                ['id' => 'acc-fb-alwi', 'platform' => 'facebook', 'name' => 'Muh Alwi Syahrir', 'is_connected' => true],
                ['id' => 'acc-tt-alwi', 'platform' => 'tiktok', 'name' => 'MUH ALWI SYAHRIR', 'is_connected' => true],
                ['id' => 'acc-ig-alwi', 'platform' => 'instagram', 'name' => 'Muh Alwi Syahrir', 'is_connected' => true],
                ['id' => 'acc-ig-peta', 'platform' => 'instagram', 'name' => 'GARIS PETA', 'is_connected' => true],
            ],
        ]);

        $admin = User::query()->where('is_admin', true)->firstOrFail();
        $wsRes = $this->actingAs($admin)->getJson("/projects/{$project->id}/workspace");
        $wsRes->assertOk()->assertJsonCount(2, 'ugc_meta.repliz_accounts');
        $wsIds = collect($wsRes->json('ugc_meta.repliz_accounts'))->pluck('id')->all();
        $this->assertSame(['acc-yt-alwi', 'acc-fb-alwi'], $wsIds);

        // If project targets are disconnected/missing, ReplizAutoPostService must NOT fall back to TikTok/IG.
        Http::fake(['*' => Http::response(['docs' => [['id' => 'acc-tt-alwi', 'platform' => 'tiktok', 'name' => 'MUH ALWI SYAHRIR', 'isConnected' => true]]], 200)]);
        $res = app(ReplizAutoPostService::class)->publishProject($project);
        $this->assertFalse($res['ok']);
        $this->assertSame(0, $res['posted']);
        $this->assertStringContainsString('dibatalkan', $res['message']);
    }

    public function test_cerita_bisu_metafora_catalog_style_and_no_vo_prompts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $styles = Floor2ContentCatalog::stylesByType();
        $this->assertArrayHasKey('2d_metafora_bisu', $styles['animation_2d_code']);
        $this->assertArrayHasKey('2d_metafora_bisu', $styles['animation_2d']);
        $this->assertArrayHasKey('3d_metafora_bisu', $styles['animation_3d_code']);

        $topics = Floor2ContentCatalog::topicsByType();
        $this->assertArrayHasKey('cerita_bisu_metafora', $topics['animation_2d_code']['options']);
        $this->assertArrayHasKey('cerita_bisu_metafora', $topics['animation_2d']['options']);
        $this->assertArrayHasKey('cerita_bisu_metafora', $topics['animation_3d_code']['options']);

        $subs = Floor2ContentCatalog::subtopicsByTopic()['cerita_bisu_metafora'];
        $this->assertArrayHasKey('auto', $subs);
        $this->assertCount(9, $subs); // auto + 8 subtopics
        $this->assertArrayHasKey('perjuangan_semangat', $subs);
        $this->assertArrayHasKey('overthinking_beban_pikiran', $subs);

        $this->assertSame('none', Floor2ContentCatalog::resolveSubtitleStyle('auto', '2d_metafora_bisu', 'animation_2d_code'));
        $this->assertSame('none', Floor2ContentCatalog::resolveSubtitleStyle('auto', '3d_metafora_bisu', 'animation_3d_code'));
        $this->assertSame('cerita_bisu_metafora', Floor2ContentCatalog::resolveAutomaticNiche('animation_2d_code', '2d_metafora_bisu', ''));
        $this->assertSame('cerita_bisu_metafora', Floor2ContentCatalog::resolveAutomaticNiche('animation_3d_code', '3d_metafora_bisu', ''));
        $this->assertSame('cerita_bisu_metafora', Floor2ContentCatalog::resolveAutomaticNiche('animation_2d_code', 'auto', 'buat animasi cerita bisu tanpa vo'));
        $this->assertSame('2d_metafora_bisu', Floor2ContentCatalog::resolveAutomaticStyle('animation_2d_code', 'auto', 'cerita_bisu_metafora'));
        $this->assertSame('3d_metafora_bisu', Floor2ContentCatalog::resolveAutomaticStyle('animation_3d_code', 'auto', 'cerita_bisu_metafora'));

        $raka = AiEmployee::query()->where('slug', 'ugc_strategist')->firstOrFail();
        $sinta = AiEmployee::query()->where('slug', 'ugc_script')->firstOrFail();
        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $tmpDir = sys_get_temp_dir() . '/kantor-metafora-bisu-' . uniqid();
        $this->cleanupPaths[] = $tmpDir;
        File::ensureDirectoryExists("{$tmpDir}/docs");

        $project = Project::factory()->create([
            'name' => 'Perjalanan Malam Menuju Fajar',
            'floor' => 2,
            'workspace_path' => $tmpDir,
            'target_type' => ProjectTargetType::VideoUgc,
            'status' => ProjectStatus::Planning,
            'stack_config_json' => [
                'content_type' => 'animation_2d_code',
                'niche' => 'cerita_bisu_metafora',
                'subtopic' => 'kegagalan_bangkit',
                'ugc_style' => '2d_metafora_bisu',
                'duration' => 48,
                'platforms' => ['youtube_shorts', 'facebook_reels'],
            ],
        ]);
        $rakaTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $raka->id, 'stage' => 'planning']);
        $sintaTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $sinta->id, 'stage' => 'designing']);
        $ditoTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $dito->id, 'stage' => 'building']);

        $job = new RunProjectPipelineJob($project->id);
        $rakaPrompt = $job->buildPrompt($project, $rakaTask, $tmpDir);
        $this->assertStringContainsString('100% TANPA VOICEOVER', $rakaPrompt);
        $this->assertStringContainsString('ANTI MONOTON', $rakaPrompt);
        $this->assertStringContainsString('"no_voiceover": true', $job->buildPrompt($project, $sintaTask, $tmpDir));
        $this->assertStringContainsString('SIDE-SCROLLING PARALAKS 5 LAPIS', $job->buildPrompt($project, $ditoTask, $tmpDir));
    }

    public function test_floor2_registers_all_22_labeled_animation_kit_styles_and_supports_multi_role_story_characters(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        $kitMap = Floor2ContentCatalog::animationKitStyleMap();
        $this->assertCount(22, $kitMap);
        $this->assertSame('AK-01', $kitMap['ak_style_3d']['code']);
        $this->assertSame('AK-22', $kitMap['ak_style_ukiyoe']['code']);

        $characters = [
            ['role' => 'main', 'name' => 'Alwi', 'note' => 'cowok ramah bertopi'],
            ['role' => 'main', 'name' => 'Rani', 'note' => 'partner cerdik'],
            ['role' => 'antagonist', 'name' => 'Bos Galak', 'note' => 'suka marah'],
            ['role' => 'antagonist', 'name' => 'Reno', 'note' => 'saingan licik'],
            ['role' => 'supporting', 'name' => 'Pak RT', 'note' => 'bijak'],
            ['role' => 'supporting', 'name' => 'Ibu Warung', 'note' => 'saksi mata'],
        ];

        $resp = $this->actingAs($admin)->post(route('projects.store'), [
            'floor' => 2,
            'name' => 'Tes Animation Kit 3D Chibi + Karakter',
            'target_type' => ProjectTargetType::VideoUgc->value,
            'stack_preset' => 'ugc_video_pack',
            'content_type' => 'animation_kit',
            'ugc_niche' => 'showcase_produk',
            'ugc_style' => 'ak_style_3d',
            'tts_provider' => 'gemini_tts',
            'voice_character' => 'Sulafat',
            'ugc_duration' => 60,
            'ugc_platforms' => ['tiktok', 'youtube_shorts'],
            'story_characters_json' => json_encode($characters),
            'brief' => 'Video 3D Chibi membahas spesifikasi & manfaat Powerbank 60000mAh.',
        ]);

        $resp->assertRedirect();
        $project = Project::query()->where('floor', 2)->latest('id')->firstOrFail();
        $this->assertSame('animation_kit', $project->stack_config_json['content_type']);
        $this->assertSame('ak_style_3d', $project->stack_config_json['ugc_style']);
        $this->assertSame('gemini_tts', $project->stack_config_json['tts_provider']);
        $this->assertCount(6, $project->stack_config_json['story_characters']);

        $dito = AiEmployee::query()->where('slug', 'ugc_producer')->firstOrFail();
        $ditoTask = ProjectTask::factory()->create(['project_id' => $project->id, 'employee_id' => $dito->id, 'stage' => 'building']);
        $tmpDir = storage_path('framework/testing/ak-prompt-' . uniqid());
        File::ensureDirectoryExists($tmpDir);
        $this->cleanupPaths[] = $tmpDir;

        $job = new RunProjectPipelineJob($project->id);
        $prompt = $job->buildPrompt($project, $ditoTask, $tmpDir);
        $this->assertStringContainsString('[AK-01 · 3D Chibi]', $prompt);
        $this->assertStringContainsString('style-3d', $prompt);
        $this->assertStringContainsString('Alwi (cowok ramah bertopi)', $prompt);
        $this->assertStringContainsString('Bos Galak (suka marah)', $prompt);
        $this->assertStringContainsString('Pak RT (bijak)', $prompt);

        $dash = $this->actingAs($admin)->get(route('dashboard', ['floor' => 2]));
        $dash->assertOk()
            ->assertSee('Google AI Studio (TTS)')
            ->assertSee('[AK-01 · 3D Chibi]')
            ->assertSee('Karakter Cerita')
            ->assertDontSee('Karakter Suara Cewek');
    }

    public function test_admin_can_manage_multiple_google_ai_studio_tts_keys_and_track_remaining_daily_limit(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->where('is_admin', true)->firstOrFail();

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push(['name' => 'models/gemini-3.8-flash-lite-tts'], 200)
                ->push(['name' => 'models/gemini-3.8-flash-lite-tts'], 200)
                ->push(['error' => ['message' => 'Quota exceeded']], 429),
        ]);

        // Add Key #1 (limit 15/day)
        $r1 = $this->actingAs($admin)->postJson(route('ai-settings.gemini-tts.save'), [
            'account_name' => 'Google Utama',
            'gemini_api_key' => 'AIzaSyTestKeyOne1234567890',
            'daily_limit' => 15,
            'activate_account' => true,
        ]);
        $r1->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.total_keys', 1)
            ->assertJsonPath('summary.total_remaining_today', 15);
        $this->assertStringNotContainsString('AIzaSyTestKeyOne1234567890', $r1->getContent());

        // Add Key #2 (limit 30/day)
        $r2 = $this->actingAs($admin)->postJson(route('ai-settings.gemini-tts.save'), [
            'account_name' => 'Google Cadangan 2',
            'gemini_api_key' => 'AIzaSyTestKeyTwo9876543210',
            'daily_limit' => 30,
            'activate_account' => false,
        ]);
        $r2->assertOk()
            ->assertJsonPath('summary.total_keys', 2)
            ->assertJsonPath('summary.total_daily_limit', 45)
            ->assertJsonPath('summary.total_remaining_today', 45);

        $accounts = $r2->json('accounts');
        $key2Id = (string) $accounts[1]['id'];

        // Record 1 usage on Key #1 and mark Key #2 exhausted via pool tracker
        $muse = app(MuseVideoService::class);
        $muse->recordGeminiTtsPoolUsage('AIzaSyTestKeyOne1234567890', ['AIzaSyTestKeyTwo9876543210']);
        $sumAfter = $muse->getGeminiTtsSummary();
        $this->assertSame(14, $sumAfter['total_remaining_today']);

        // Reset daily usage restores full 45/day pool
        $rReset = $this->actingAs($admin)->postJson(route('ai-settings.gemini-tts.reset-usage'), []);
        $rReset->assertOk()->assertJsonPath('summary.total_remaining_today', 45);

        // Live check returning 429 marks Key #2 exhausted
        $rCheck429 = $this->actingAs($admin)->postJson(route('ai-settings.gemini-tts.check'), [
            'account_id' => $key2Id,
        ]);
        $rCheck429->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('quota.status', 'exhausted')
            ->assertJsonPath('summary.total_remaining_today', 15);

        // Delete Key #2
        $rDel = $this->actingAs($admin)->deleteJson(route('ai-settings.gemini-tts.destroy', ['accountId' => $key2Id]));
        $rDel->assertOk()->assertJsonPath('summary.total_keys', 1);
    }

    private function buildSyntheticMp4(int $width, int $height, int $durationSeconds, bool $includeAudio): string
    {
        $mvhd = 'mvhd' . pack('C4', 0, 0, 0, 0) . str_repeat("\x00", 8) . pack('N', 1000) . pack('N', $durationSeconds * 1000);
        $tkhd = 'tkhd' . pack('C4', 0, 0, 0, 1) . str_repeat("\x00", 72) . pack('N', $width << 16) . pack('N', $height << 16);
        $tracks = 'vide' . ($includeAudio ? 'sounmp4a' : '');

        return 'ftypisom' . 'moov' . $mvhd . $tkhd . $tracks . str_repeat("\x01", 12_000);
    }
}
