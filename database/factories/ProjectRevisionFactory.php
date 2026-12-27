<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\ProjectRevision;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectRevision>
 */
class ProjectRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'user_id' => User::factory()->admin(),
            'revision_number' => 1,
            'target_employee_slug' => 'pm',
            'instructions' => fake()->paragraph(),
            'status' => 'queued',
        ];
    }
}
