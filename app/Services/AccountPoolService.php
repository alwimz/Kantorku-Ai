<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\AiAccount;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class AccountPoolService
{
    /**
     * Automatically reactivate accounts whose cooldown window has expired.
     */
    public function reviveExpiredCooldowns(): int
    {
        $revivedFull = AiAccount::query()
            ->where('status', AccountStatus::Cooldown)
            ->whereNotNull('cooldown_until')
            ->where('cooldown_until', '<=', now())
            ->update([
                'status' => AccountStatus::Active,
                'cooldown_until' => null,
            ]);

        $revivedImage = AiAccount::query()
            ->whereNotNull('image_cooldown_until')
            ->where('image_cooldown_until', '<=', now())
            ->update([
                'image_cooldown_until' => null,
            ]);

        return $revivedFull + $revivedImage;
    }

    /**
     * Pick the least-busy, highest-priority healthy account and atomically reserve a slot
     * so parallel queue workers spread across available accounts instead of colliding on acc1.
     *
     * @param  array<int, int>  $excludeIds
     */
    public function acquireHealthyAccount(
        array $excludeIds = [],
        bool $requiresImageGeneration = false,
        ?string $preferredModel = null
    ): ?AiAccount {
        $this->reviveExpiredCooldowns();

        $effectiveExcludeIds = $excludeIds;
        $normalizedModel = trim((string) $preferredModel);
        if ($normalizedModel !== '') {
            $unsupportedIds = $this->unsupportedAccountIdsForModel($normalizedModel);
            if ($unsupportedIds !== []) {
                $effectiveExcludeIds = array_values(array_unique(array_merge($effectiveExcludeIds, $unsupportedIds)));
            }
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($effectiveExcludeIds, $requiresImageGeneration): ?AiAccount {
            // Auto-heal stale active_runs counters if no run was touched in >2 hours
            AiAccount::query()
                ->where('active_runs', '>', 0)
                ->where(function ($q): void {
                    $q->whereNull('last_used_at')
                        ->orWhere('last_used_at', '<=', now()->subHours(2));
                })
                ->update(['active_runs' => 0]);

            $candidates = AiAccount::query()
                ->availableFor($requiresImageGeneration)
                ->when($effectiveExcludeIds !== [], fn ($query) => $query->whereNotIn('id', $effectiveExcludeIds))
                ->get();

            $oauthBridge = app(AgyOAuthBridgeService::class);
            $connectedCandidates = $candidates->filter(
                fn (AiAccount $candidate): bool => $oauthBridge->isOAuthConnected($candidate)
            );
            $account = $connectedCandidates->isNotEmpty()
                ? $connectedCandidates->first()
                : $candidates->first();

            if ($account instanceof AiAccount) {
                $account->update([
                    'active_runs' => max(0, (int) $account->active_runs) + 1,
                    'last_used_at' => now(),
                ]);
            }

            return $account;
        });
    }

    /**
     * Temporarily remember that an account does not support a specific CLI model
     * so subsequent tasks immediately pool to other healthy accounts without repeated failures.
     */
    public function markModelUnsupported(AiAccount $account, string $model, int $ttlMinutes = 30): void
    {
        $normalizedModel = trim($model);
        if ($normalizedModel === '') {
            return;
        }

        Cache::put(
            $this->unsupportedModelCacheKey($account->id, $normalizedModel),
            true,
            now()->addMinutes(max(1, $ttlMinutes))
        );
    }

    public function isModelUnsupported(AiAccount $account, string $model): bool
    {
        $normalizedModel = trim($model);
        if ($normalizedModel === '') {
            return false;
        }

        return (bool) Cache::get($this->unsupportedModelCacheKey($account->id, $normalizedModel), false);
    }

    /**
     * @return array<int, int>
     */
    public function unsupportedAccountIdsForModel(?string $model): array
    {
        $normalizedModel = trim((string) $model);
        if ($normalizedModel === '') {
            return [];
        }

        $ids = [];
        foreach (AiAccount::query()->pluck('id') as $id) {
            $intId = (int) $id;
            if ((bool) Cache::get($this->unsupportedModelCacheKey($intId, $normalizedModel), false)) {
                $ids[] = $intId;
            }
        }

        return $ids;
    }

    private function unsupportedModelCacheKey(int $accountId, string $model): string
    {
        return 'kantor-unsupported-model:'.$accountId.':'.strtolower(trim($model));
    }

    public function releaseAccountSlot(?AiAccount $account): void
    {
        if (! $account instanceof AiAccount) {
            return;
        }
        AiAccount::query()
            ->whereKey($account->id)
            ->update([
                'active_runs' => \Illuminate\Support\Facades\DB::raw('CASE WHEN active_runs > 0 THEN active_runs - 1 ELSE 0 END'),
            ]);
    }

    public function markCooldown(AiAccount $account, string $reason, ?int $minutes = null): void
    {
        $cooldownMinutes = $minutes ?? (int) config('kantor.cooldown_minutes', 60);

        $account->update([
            'status' => AccountStatus::Cooldown,
            'cooldown_until' => now()->addMinutes($cooldownMinutes),
            'last_error' => $reason,
        ]);
    }

    /**
     * Cooldown ONLY the image-generation quota of this account while keeping it Active
     * for non-image tasks (chat, coding, PRD, scripts, QA, security, review).
     */
    public function markImageCooldown(AiAccount $account, string $reason, ?int $minutes = null): void
    {
        $cooldownMinutes = $minutes ?? (int) config('kantor.cooldown_minutes', 60);

        $updates = [
            'image_cooldown_until' => now()->addMinutes($cooldownMinutes),
            'last_error' => $reason,
        ];
        if ($account->status === AccountStatus::Cooldown) {
            $updates['status'] = AccountStatus::Active;
            $updates['cooldown_until'] = null;
        }

        $account->update($updates);
    }

    public function soonestCooldownSeconds(bool $requiresImageGeneration = false): ?int
    {
        $soonestAt = null;

        $soonestFull = AiAccount::query()
            ->where('status', AccountStatus::Cooldown)
            ->whereNotNull('cooldown_until')
            ->where('cooldown_until', '>', now())
            ->orderBy('cooldown_until')
            ->first();

        if ($soonestFull instanceof AiAccount && $soonestFull->cooldown_until !== null) {
            $soonestAt = $soonestFull->cooldown_until;
        }

        if ($requiresImageGeneration) {
            $soonestImage = AiAccount::query()
                ->where('status', AccountStatus::Active)
                ->whereNotNull('image_cooldown_until')
                ->where('image_cooldown_until', '>', now())
                ->orderBy('image_cooldown_until')
                ->first();

            if ($soonestImage instanceof AiAccount && $soonestImage->image_cooldown_until !== null) {
                if ($soonestAt === null || $soonestImage->image_cooldown_until->lt($soonestAt)) {
                    $soonestAt = $soonestImage->image_cooldown_until;
                }
            }
        }

        if ($soonestAt === null) {
            return null;
        }

        $seconds = (int) now()->diffInSeconds($soonestAt, false);

        return max(15, $seconds);
    }

    public function markAuthRequired(AiAccount $account, string $reason): void
    {
        $account->update([
            'status' => AccountStatus::AuthRequired,
            'cooldown_until' => null,
            'last_error' => $reason,
        ]);
    }

    public function recordSuccess(AiAccount $account, int $tokensInput = 0, int $tokensOutput = 0): void
    {
        $account->increment('total_runs');

        $totalTokens = max(0, $tokensInput) + max(0, $tokensOutput);
        if ($totalTokens > 0) {
            $account->increment('total_tokens_used', $totalTokens);
        }

        $account->update([
            'status' => AccountStatus::Active,
            'cooldown_until' => null,
            'last_error' => null,
        ]);
    }

    public function resetAccount(AiAccount $account): void
    {
        $account->update([
            'status' => AccountStatus::Active,
            'cooldown_until' => null,
            'image_cooldown_until' => null,
            'last_error' => null,
        ]);

        try {
            $activeModel = trim((string) (app(AiModelSettingsService::class)->get()['model'] ?? ''));
            if ($activeModel !== '') {
                Cache::forget($this->unsupportedModelCacheKey($account->id, $activeModel));
            }
        } catch (\Throwable) {
            // Non-fatal cache clear
        }
    }

    /**
     * Ensure isolated HOME directories exist for every pool account.
     */
    public function ensureAccountDirectories(): void
    {
        AiAccount::query()->orderBy('priority')->each(function (AiAccount $account): void {
            if ($account->home_dir !== '' && ! File::isDirectory($account->home_dir)) {
                File::makeDirectory($account->home_dir, 0755, true);
            }
        });
    }
}
