<?php

namespace Database\Factories;

use App\Enums\ArtifactType;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskArtifact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaskArtifact>
 */
class TaskArtifactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'project_task_id' => ProjectTask::factory(),
            'type' => ArtifactType::Prd,
            'title' => 'Product Requirements Document',
            'file_path' => 'docs/PRD.md',
            'summary' => fake()->sentence(),
        ];
    }
}
