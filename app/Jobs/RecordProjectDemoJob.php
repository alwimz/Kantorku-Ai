<?php

namespace App\Jobs;

use App\Services\ProjectDemoVideoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RecordProjectDemoJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;

    public int $tries = 1;

    public function __construct(public string $demoId) {}

    public function handle(ProjectDemoVideoService $service): void
    {
        $service->runRecording($this->demoId);
    }

    public function failed(\Throwable $e): void
    {
        app(ProjectDemoVideoService::class)->markFailed($this->demoId, $e->getMessage());
    }
}
