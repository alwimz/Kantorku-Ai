<?php

namespace Database\Factories;

use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(3, true);
        $slug = Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999);

        return [
            'name' => Str::title($name),
            'slug' => $slug,
            'floor' => 1,
            'workspace_path' => storage_path('kantor-ai/workspaces/'.$slug),
            'repo_url' => null,
            'target_type' => ProjectTargetType::WebOnly,
            'stack_config_json' => ['backend' => 'laravel', 'frontend' => 'tailwind'],
            'brief' => fake()->paragraph(),
            'status' => ProjectStatus::Queued,
            'current_stage' => 'pm',
            'revision_count' => 0,
            'max_revisions' => 25,
        ];
    }
}
