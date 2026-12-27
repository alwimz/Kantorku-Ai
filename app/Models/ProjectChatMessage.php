<?php

namespace App\Models;

use Database\Factories\ProjectChatMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id',
    'role',
    'status',
    'content',
    'attachments_json',
    'trace_json',
    'ai_account_id',
    'conversation_id',
    'model_used',
    'duration_ms',
    'error_message',
])]
class ProjectChatMessage extends Model
{
    /** @use HasFactory<ProjectChatMessageFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachments_json' => 'array',
            'trace_json' => 'array',
            'duration_ms' => 'integer',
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
     * @return BelongsTo<AiAccount, $this>
     */
    public function aiAccount(): BelongsTo
    {
        return $this->belongsTo(AiAccount::class);
    }
}
