<?php

namespace App\Models;

use Database\Factories\TaskLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'project_task_id',
    'task_run_id',
    'employee_slug',
    'employee_name',
    'role_title',
    'account_name',
    'level',
    'file_ref',
    'progress',
    'message',
])]
class TaskLog extends Model
{
    /** @use HasFactory<TaskLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'progress' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<ProjectTask, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    /**
     * @return BelongsTo<TaskRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(TaskRun::class, 'task_run_id');
    }
}
