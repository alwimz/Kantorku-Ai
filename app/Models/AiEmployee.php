<?php

namespace App\Models;

use Database\Factories\AiEmployeeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'slug',
    'name',
    'title',
    'avatar',
    'system_prompt',
    'checklist_json',
    'sort_order',
    'is_active',
    'floor',
])]
class AiEmployee extends Model
{
    /** @use HasFactory<AiEmployeeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'checklist_json' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
            'floor' => 'integer',
        ];
    }

    /**
     * @return HasMany<ProjectTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'employee_id');
    }

    /**
     * @param  Builder<AiEmployee>  $query
     * @return Builder<AiEmployee>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }

    /**
     * @param  Builder<AiEmployee>  $query
     * @return Builder<AiEmployee>
     */
    public function scopeOnFloor(Builder $query, int $floor): Builder
    {
        return $query->where('floor', $floor);
    }
}
