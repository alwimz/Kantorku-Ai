<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\ArtifactType;
use App\Enums\FindingCategory;
use App\Enums\FindingSeverity;
use App\Enums\FindingStatus;
use App\Enums\ProjectStatus;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Models\AiAccount;
use App\Models\AiEmployee;
use App\Models\AuditFinding;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskArtifact;
use App\Models\TaskRun;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_admin_four_accounts_and_six_employees_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('ai_accounts', 4);
        $this->assertDatabaseCount('ai_employees', 11);

        $admin = User::query()->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame('Bos Alwi', $admin->name);

        $accounts = AiAccount::query()->orderBy('priority')->get();
        $this->assertSame([1, 2, 3, 4], $accounts->pluck('priority')->all());
        $this->assertSame(
            ['Akun Pro 1', 'Akun Pro 2', 'Akun Pro 3', 'Akun Pro 4'],
            $accounts->pluck('name')->all()
        );

        $employees = AiEmployee::query()->onFloor(1)->ordered()->get();
        $this->assertSame(
            ['pm', 'uiux', 'backend', 'mobile', 'qa', 'security'],
            $employees->pluck('slug')->all()
        );
        $this->assertSame(
            ['Iyan', 'Winda', 'Alif', 'Iwar', 'Adi', 'Ikram'],
            $employees->pluck('name')->all()
        );

        $floor2Employees = AiEmployee::query()->onFloor(2)->ordered()->get();
        $this->assertSame(
            ['ugc_strategist', 'ugc_script', 'ugc_producer', 'ugc_reviewer', 'ugc_qc'],
            $floor2Employees->pluck('slug')->all()
        );
        $this->assertSame(
            ['Raka', 'Sinta', 'Dito', 'Tari', 'Nadia'],
            $floor2Employees->pluck('name')->all()
        );

        foreach ($employees->merge($floor2Employees) as $employee) {
            $this->assertNotEmpty($employee->system_prompt);
            $this->assertIsArray($employee->checklist_json);
            $this->assertGreaterThanOrEqual(4, count($employee->checklist_json));
        }
    }

    public function test_available_account_scope_respects_status_cooldown_and_priority(): void
    {
        $acc1Cooldown = AiAccount::factory()->cooldown(30)->create(['priority' => 1]);
        $acc2ExpiredCooldown = AiAccount::factory()->create([
            'priority' => 2,
            'status' => AccountStatus::Active,
            'cooldown_until' => now()->subMinute(),
        ]);
        $acc3AuthRequired = AiAccount::factory()->authRequired()->create(['priority' => 3]);
        $acc4Active = AiAccount::factory()->create(['priority' => 4, 'status' => AccountStatus::Active]);

        $availableIds = AiAccount::query()->available()->pluck('id')->all();

        $this->assertSame([$acc2ExpiredCooldown->id, $acc4Active->id], $availableIds);
        $this->assertFalse($acc1Cooldown->isHealthy());
        $this->assertFalse($acc3AuthRequired->isHealthy());
        $this->assertTrue($acc2ExpiredCooldown->isHealthy());
    }

    public function test_core_pipeline_models_and_relationships_work_end_to_end(): void
    {
        $this->seed(DatabaseSeeder::class);

        $pm = AiEmployee::query()->where('slug', 'pm')->firstOrFail();
        $account = AiAccount::query()->available()->firstOrFail();

        $project = Project::factory()->create([
            'name' => 'Aplikasi Kasir UMKM',
            'status' => ProjectStatus::Planning,
        ]);

        $task = ProjectTask::factory()->create([
            'project_id' => $project->id,
            'employee_id' => $pm->id,
            'stage' => 'planning',
            'status' => TaskStatus::Passed,
        ]);

        $run = TaskRun::factory()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $account->id,
            'status' => RunStatus::Success,
            'exit_code' => 0,
        ]);

        $artifact = TaskArtifact::factory()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'type' => ArtifactType::Prd,
        ]);

        $finding = AuditFinding::factory()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'category' => FindingCategory::Security,
            'severity' => FindingSeverity::High,
            'status' => FindingStatus::Open,
        ]);

        $this->assertTrue($project->tasks->contains($task));
        $this->assertTrue($project->artifacts->contains($artifact));
        $this->assertTrue($project->auditFindings->contains($finding));
        $this->assertTrue($task->runs->contains($run));
        $this->assertSame($pm->id, $task->employee->id);
        $this->assertSame($account->id, $run->account->id);
    }
}
