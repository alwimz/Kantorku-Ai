<?php

namespace Database\Factories;

use App\Enums\FindingCategory;
use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Models\AuditFinding;
use App\Models\Project;
use App\Models\ProjectTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditFinding>
 */
class AuditFindingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'project_task_id' => ProjectTask::factory(),
            'category' => FindingCategory::Security,
            'severity' => FindingSeverity::High,
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(),
            'file_ref' => 'routes/web.php:12',
            'status' => FindingStatus::Open,
        ];
    }
}
