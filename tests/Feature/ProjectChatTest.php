<?php

namespace Tests\Feature;

use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Models\Project;
use App\Models\ProjectChatMessage;
use App\Models\User;
use App\Services\AgyRunnerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProjectChatTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'is_admin' => true,
        ]);
    }

    public function test_admin_can_chat_and_attach_screenshot_to_project_copilot(): void
    {
        config(['kantor.driver' => 'mock', 'queue.default' => 'sync']);

        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/test-project-chat-copilot';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists("{$ws}/docs");
        File::put("{$ws}/docs/PRD.md", "# PRD\nDetail lengkap");

        $project = Project::factory()->create([
            'name' => 'AntarKota Test Chat',
            'floor' => 1,
            'target_type' => ProjectTargetType::FullstackWebMobile,
            'workspace_path' => $ws,
            'status' => ProjectStatus::ReadyForReview,
        ]);

        $response = $this->actingAs($this->admin)->post(route('projects.chat.store', $project), [
            'message' => 'Tolong cek apakah semua fitur PRD dan UI sudah rapi.',
            'attachments' => [
                UploadedFile::fake()->image('ss-beranda.png', 320, 640),
            ],
        ]);

        $response->assertCreated();
        $payload = $response->json();

        $this->assertFalse($payload['is_running']);
        $this->assertCount(2, $payload['messages']);
        $this->assertSame('user', $payload['messages'][0]['role']);
        $this->assertCount(1, $payload['messages'][0]['attachments']);
        $this->assertSame('assistant', $payload['messages'][1]['role']);
        $this->assertSame('completed', $payload['messages'][1]['status']);
        $this->assertStringContainsString('AntarKota Test Chat', (string) $payload['messages'][1]['content']);

        $attPath = $payload['messages'][0]['attachments'][0]['relative_path'];
        $this->assertFileExists("{$ws}/{$attPath}");

        $attUrl = $payload['messages'][0]['attachments'][0]['url'];
        $this->actingAs($this->admin)->get($attUrl)->assertOk();

        File::deleteDirectory($ws);
    }

    public function test_concurrent_chat_is_blocked_and_stop_plus_clear_work(): void
    {
        $ws = rtrim((string) config('kantor.workspaces_base'), '/').'/lantai-1-software-house/test-project-chat-stop';
        File::deleteDirectory($ws);
        File::ensureDirectoryExists($ws);

        $project = Project::factory()->create([
            'workspace_path' => $ws,
            'status' => ProjectStatus::Completed,
        ]);

        ProjectChatMessage::query()->create([
            'project_id' => $project->id,
            'role' => 'assistant',
            'status' => 'pending',
            'content' => null,
        ]);

        $this->actingAs($this->admin)
            ->postJson(route('projects.chat.store', $project), [
                'message' => 'Cek ulang lagi dong',
            ])
            ->assertStatus(409);

        $stopRes = $this->actingAs($this->admin)
            ->postJson(route('projects.chat.stop', $project))
            ->assertOk();
        $this->assertFalse($stopRes->json('is_running'));

        $clearRes = $this->actingAs($this->admin)
            ->deleteJson(route('projects.chat.clear', $project))
            ->assertOk();
        $this->assertCount(0, $clearRes->json('messages'));

        File::deleteDirectory($ws);
    }

    public function test_build_sanitized_child_env_strips_ephemeral_local_sandbox_proxies(): void
    {
        $prevHttp = getenv('HTTP_PROXY');
        $prevHttps = getenv('HTTPS_PROXY');
        $prevCert = getenv('SSL_CERT_FILE');

        putenv('HTTP_PROXY=http://127.0.0.1:64102');
        putenv('HTTPS_PROXY=http://127.0.0.1:64102');
        putenv('SSL_CERT_FILE=/tmp/proxy_cert_123.pem');
        $_SERVER['HTTP_PROXY'] = 'http://127.0.0.1:64102';
        $_SERVER['HTTPS_PROXY'] = 'http://127.0.0.1:64102';
        $_SERVER['SSL_CERT_FILE'] = '/tmp/proxy_cert_123.pem';

        try {
            $env = AgyRunnerService::buildSanitizedChildEnv('/tmp/kantor-acc-test');
            $this->assertSame('/tmp/kantor-acc-test', $env['HOME']);
            $this->assertSame('127.0.0.1,localhost,::1', $env['NO_PROXY']);
            $this->assertFalse($env['HTTP_PROXY']);
            $this->assertFalse($env['HTTPS_PROXY']);
            $this->assertFalse($env['SSL_CERT_FILE']);
            $this->assertFalse($env['ANTIGRAVITY_SOURCE_METADATA']);
        } finally {
            putenv($prevHttp === false ? 'HTTP_PROXY' : "HTTP_PROXY={$prevHttp}");
            putenv($prevHttps === false ? 'HTTPS_PROXY' : "HTTPS_PROXY={$prevHttps}");
            putenv($prevCert === false ? 'SSL_CERT_FILE' : "SSL_CERT_FILE={$prevCert}");
            unset($_SERVER['HTTP_PROXY'], $_SERVER['HTTPS_PROXY'], $_SERVER['SSL_CERT_FILE']);
        }
    }
}
