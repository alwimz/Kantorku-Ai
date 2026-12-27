<?php

namespace Database\Factories;

use App\Enums\TaskStatus;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\ProjectTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectTask>
 */
class ProjectTaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'employee_id' => AiEmployee::factory(),
            'stage' => 'planning',
            'title' => fake()->sentence(4),
            'instructions' => fake()->paragraph(),
            'status' => TaskStatus::Pending,
            'output_summary' => null,
            'iteration' => 1,
        ];
    }
}
