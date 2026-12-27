<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Database\Factories\AiAccountFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'email_label',
    'home_dir',
    'priority',
    'active_runs',
    'status',
    'cooldown_until',
    'image_cooldown_until',
    'last_used_at',
    'last_error',
    'total_runs',
    'total_tokens_used',
])]
class AiAccount extends Model
{
    /** @use HasFactory<AiAccountFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'active_runs' => 'integer',
            'status' => AccountStatus::class,
            'cooldown_until' => 'datetime',
            'image_cooldown_until' => 'datetime',
            'last_used_at' => 'datetime',
            'total_runs' => 'integer',
            'total_tokens_used' => 'integer',
        ];
    }

    /**
     * @return HasMany<TaskRun, $this>
     */
    public function taskRuns(): HasMany
    {
        return $this->hasMany(TaskRun::class);
    }

    /**
     * Scope accounts ordered by priority that are ready to execute tasks.
     *
     * @param  Builder<AiAccount>  $query
     * @return Builder<AiAccount>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $this->scopeAvailableFor($query, false);
    }

    /**
     * Scope accounts ordered by priority, optionally requiring healthy image-generation quota.
     *
     * @param  Builder<AiAccount>  $query
     * @return Builder<AiAccount>
     */
    public function scopeAvailableFor(Builder $query, bool $requiresImageGeneration = false): Builder
    {
        return $query
            ->where('status', AccountStatus::Active->value)
            ->where(function (Builder $subQuery): void {
                $subQuery->whereNull('cooldown_until')
                    ->orWhere('cooldown_until', '<=', now());
            })
            ->when($requiresImageGeneration, function (Builder $imgQuery): void {
                $imgQuery->where(function (Builder $sub): void {
                    $sub->whereNull('image_cooldown_until')
                        ->orWhere('image_cooldown_until', '<=', now());
                });
            })
            ->orderBy('active_runs')
            ->orderBy('priority')
            ->orderByRaw('COALESCE(last_used_at, "1970-01-01") ASC');
    }

    public function hasActiveImageCooldown(): bool
    {
        return $this->image_cooldown_until !== null && $this->image_cooldown_until->isFuture();
    }

    public function isHealthy(): bool
    {
        if ($this->status !== AccountStatus::Active) {
            return false;
        }

        return $this->cooldown_until === null || $this->cooldown_until->isPast();
    }
}
