<?php

namespace Database\Factories;

use App\Enums\RunStatus;
use App\Models\AiAccount;
use App\Models\ProjectTask;
use App\Models\TaskRun;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TaskRun>
 */
class TaskRunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_task_id' => ProjectTask::factory(),
            'ai_account_id' => AiAccount::factory(),
            'conversation_id' => (string) Str::uuid(),
            'status' => RunStatus::Running,
            'exit_code' => null,
            'log_path' => null,
            'tokens_input' => 0,
            'tokens_output' => 0,
            'started_at' => now(),
            'finished_at' => null,
        ];
    }
}
