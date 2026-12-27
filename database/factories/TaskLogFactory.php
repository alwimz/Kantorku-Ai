<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\TaskLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskLog>
 */
class TaskLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'project_task_id' => null,
            'task_run_id' => null,
            'employee_slug' => 'pm',
            'employee_name' => 'Iyan',
            'role_title' => 'Product Manager (PM)',
            'account_name' => 'Akun Pro 1',
            'level' => 'info',
            'file_ref' => 'docs/PRD.md',
            'progress' => 25,
            'message' => fake()->sentence(),
        ];
    }
}
