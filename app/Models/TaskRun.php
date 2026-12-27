<?php

namespace App\Models;

use App\Enums\RunStatus;
use Database\Factories\TaskRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_task_id',
    'ai_account_id',
    'conversation_id',
    'status',
    'exit_code',
    'log_path',
    'tokens_input',
    'tokens_output',
    'started_at',
    'finished_at',
])]
class TaskRun extends Model
{
    /** @use HasFactory<TaskRunFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RunStatus::class,
            'exit_code' => 'integer',
            'tokens_input' => 'integer',
            'tokens_output' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ProjectTask, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'project_task_id');
    }

    /**
     * @return BelongsTo<AiAccount, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(AiAccount::class, 'ai_account_id');
    }
}
