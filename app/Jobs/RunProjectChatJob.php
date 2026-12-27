<?php

namespace App\Jobs;

use App\Models\Project;
use App\Models\ProjectChatMessage;
use App\Services\ProjectChatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class RunProjectChatJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(
        public int $projectId,
        public int $userMessageId,
        public int $assistantMessageId,
    ) {
        $this->onQueue('chat');
    }

    public function handle(ProjectChatService $chatService): void
    {
        $lock = Cache::lock("project-chat-{$this->projectId}", 1860);
        if (! $lock->get()) {
            ProjectChatMessage::query()
                ->where('id', $this->assistantMessageId)
                ->update([
                    'status' => 'failed',
                    'error_message' => 'Asisten AI masih memproses pertanyaan sebelumnya. Tunggu sebentar ya, Bos.',
                    'content' => 'Asisten AI masih memproses pertanyaan sebelumnya untuk proyek ini.',
                ]);

            return;
        }

        try {
            $project = Project::query()->find($this->projectId);
            $userMessage = ProjectChatMessage::query()->find($this->userMessageId);
            $assistantMessage = ProjectChatMessage::query()->find($this->assistantMessageId);

            if (! $project instanceof Project || ! $userMessage instanceof ProjectChatMessage || ! $assistantMessage instanceof ProjectChatMessage) {
                return;
            }

            $assistantMessage->update(['status' => 'running']);
            $chatService->answer($project, $userMessage, $assistantMessage);
        } catch (Throwable $e) {
            ProjectChatMessage::query()
                ->where('id', $this->assistantMessageId)
                ->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                    'content' => 'Terjadi kendala saat menjalankan Asisten AI Proyek: '.$e->getMessage(),
                ]);
        } finally {
            $lock->release();
        }
    }
}
