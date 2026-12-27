<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Jobs\RecordProjectDemoJob;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProjectDemoStudioTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private string $demosTmpDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'is_admin' => true,
        ]);

        $this->demosTmpDir = storage_path('kantor-ai/demos-testing-'.uniqid());
        File::ensureDirectoryExists($this->demosTmpDir);
        config(['kantor.demos_base' => $this->demosTmpDir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->demosTmpDir);
        parent::tearDown();
    }

    public function test_demo_studio_lists_targets_and_queues_recording_job(): void
    {
        Queue::fake();

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/test-demo-studio';
        File::ensureDirectoryExists($ws);

        $project = Project::factory()->create([
            'floor' => 1,
            'name' => 'Demo Target App',
            'workspace_path' => $ws,
            'status' => ProjectStatus::Completed,
        ]);

        $this->get('/demo-studio')->assertRedirect('/login');

        $indexRes = $this->actingAs($this->admin)
            ->getJson('/demo-studio')
            ->assertOk();

        $targetKeys = collect($indexRes->json('targets'))->pluck('key')->all();
        $this->assertContains("project:{$project->id}", $targetKeys);

        $storeRes = $this->actingAs($this->admin)
            ->postJson('/demo-studio/record', [
                'target_key' => "project:{$project->id}",
                'hook_text' => 'Butuh Aplikasi Bisnis Kayak Gini?',
                'cta_text' => 'DM / WhatsApp Sekarang!',
                'voice_gender' => 'auto',
                'tts_provider' => 'elevenlabs',
                'voice_character' => '9xbpr4eAs6X2XRr5hfZ3',
                'duration' => 18,
                'mode' => 'auto',
            ])
            ->assertCreated();

        $demoId = (string) $storeRes->json('demo.id');
        $this->assertNotSame('', $demoId);
        $this->assertSame('queued', $storeRes->json('demo.status'));
        $this->assertSame('elevenlabs', $storeRes->json('demo.tts_provider'));
        $this->assertSame('9xbpr4eAs6X2XRr5hfZ3', $storeRes->json('demo.voice_character'));

        Queue::assertPushedOn('builds', RecordProjectDemoJob::class, function (RecordProjectDemoJob $job) use ($demoId): bool {
            return $job->demoId === $demoId;
        });

        // Verify streaming and deletion endpoints
        $demoDir = "{$this->demosTmpDir}/{$demoId}";
        File::ensureDirectoryExists($demoDir);
        File::put("{$demoDir}/demo-reel-9x16.mp4", 'fake-mp4-binary');
        File::put("{$demoDir}/demo-poster.png", 'fake-png-binary');

        $this->actingAs($this->admin)
            ->get("/demo-studio/videos/{$demoId}/stream")
            ->assertOk();

        $this->actingAs($this->admin)
            ->get("/demo-studio/videos/{$demoId}/poster")
            ->assertOk();

        $delRes = $this->actingAs($this->admin)
            ->deleteJson("/demo-studio/videos/{$demoId}")
            ->assertOk();
        $this->assertCount(0, $delRes->json('demos'));
        $this->assertDirectoryDoesNotExist($demoDir);

        File::deleteDirectory($ws);
    }
}
