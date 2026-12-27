<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\AiAccount;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class AccountQuotaService
{
    private const CACHE_RELATIVE_PATH = 'kantor-ai/account-quotas.json';

    public function __construct(public AgyRunnerService $runner) {}

    public function cachePath(): string
    {
        return storage_path(self::CACHE_RELATIVE_PATH);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function cachedAll(): array
    {
        $path = $this->cachePath();
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);
        if (! is_array($decoded) || ! is_array($decoded['accounts'] ?? null)) {
            return [];
        }

        $out = [];
        foreach ($decoded['accounts'] as $id => $entry) {
            if (is_array($entry)) {
                $out[(int) $id] = $entry;
            }
        }

        return $out;
    }

    /**
     * Fetch live 5-hour & weekly quota usage for a single account via `agy usage --json`.
     *
     * @return array<string, mixed>
     */
    public function fetchAccountQuota(AiAccount $account): array
    {
        $oauthBridge = app(AgyOAuthBridgeService::class);
        if (! $oauthBridge->isOAuthConnected($account)) {
            return [
                'ok' => false,
                'account_id' => $account->id,
                'email_label' => $account->email_label,
                'checked_at' => now()->toIso8601String(),
                'error' => 'Akun belum login OAuth.',
                'gemini' => null,
                'claude' => null,
            ];
        }

        $oauthBridge->syncEmailFromToken($account);

        if (config('kantor.driver') === 'mock') {
            $snapshot = [
                'ok' => true,
                'account_id' => $account->id,
                'checked_at' => now()->toIso8601String(),
                'error' => null,
                'gemini' => [
                    'five_hour' => [
                        'percent' => 88,
                        'reset_at' => now()->addHours(4)->addMinutes(15)->utc()->toIso8601String(),
                        'description' => '4 jam 15 mnt lagi',
                    ],
                    'weekly' => [
                        'percent' => 72,
                        'reset_at' => now()->addDays(5)->addHours(6)->utc()->toIso8601String(),
                        'description' => '5 hari 6 jam lagi',
                    ],
                ],
                'claude' => [
                    'five_hour' => [
                        'percent' => 95,
                        'reset_at' => now()->addHours(4)->addMinutes(40)->utc()->toIso8601String(),
                        'description' => '4 jam 40 mnt lagi',
                    ],
                    'weekly' => [
                        'percent' => 91,
                        'reset_at' => now()->addDays(6)->addHours(12)->utc()->toIso8601String(),
                        'description' => '6 hari 12 jam lagi',
                    ],
                ],
            ];

            $this->saveCachedSnapshot($account->id, $snapshot);

            return $snapshot;
        }

        $binary = $this->runner->detectAgyBinary();
        if ($binary === null) {
            return [
                'ok' => false,
                'account_id' => $account->id,
                'checked_at' => now()->toIso8601String(),
                'error' => 'Binary `agy` belum terpasang di mesin ini.',
                'gemini' => null,
                'claude' => null,
            ];
        }

        $proc = new Process(
            command: [$binary, 'usage', '--json'],
            cwd: base_path(),
            env: AgyRunnerService::buildSanitizedChildEnv($account->home_dir),
            timeout: 35,
        );
        $proc->run();

        $rawOut = trim($proc->getOutput());
        $rawErr = trim($proc->getErrorOutput());
        $parsed = $this->parseUsageOutput($rawOut !== '' ? $rawOut : $rawErr);

        if ($parsed === null) {
            $combinedLower = strtolower($rawOut."\n".$rawErr);
            $isOAuthExpired = str_contains($combinedLower, 'please sign in')
                || str_contains($combinedLower, 'not logged into')
                || str_contains($combinedLower, 'invalid_grant');

            $errMsg = match (true) {
                str_contains($combinedLower, 'operation not permitted') || str_contains($combinedLower, 'not allowed by policy') || str_contains($combinedLower, '403') => 'Akses cek kuota live dibatasi sandbox; menampilkan data kuota terakhir.',
                str_contains($combinedLower, 'timed out') || str_contains($combinedLower, 'could not resolve') || str_contains($combinedLower, 'connection') => 'Koneksi ke server kuota Google sedang lambat/timeout.',
                str_contains($combinedLower, 'verification required') || str_contains($combinedLower, 'verify your account') => 'Akun Google perlu verifikasi akun (Verify Account) — silakan login ulang.',
                $isOAuthExpired => 'Sesi OAuth perlu disegarkan — klik Ganti / Login Ulang.',
                default => 'Belum dapat memuat pembaruan limit dari `agy usage` saat ini.',
            };

            $cachedPrev = $this->cachedAll()[$account->id] ?? null;
            if (! $isOAuthExpired && is_array($cachedPrev) && ($cachedPrev['ok'] ?? false)) {
                $cachedPrev['stale'] = true;
                $cachedPrev['notice'] = $errMsg;

                return $cachedPrev;
            }

            return [
                'ok' => false,
                'oauth_expired' => $isOAuthExpired,
                'account_id' => $account->id,
                'checked_at' => now()->toIso8601String(),
                'error' => $errMsg,
                'gemini' => null,
                'claude' => null,
            ];
        }

        $snapshot = [
            'ok' => true,
            'account_id' => $account->id,
            'email_label' => $account->email_label,
            'checked_at' => now()->toIso8601String(),
            'error' => null,
            'gemini' => $parsed['gemini'],
            'claude' => $parsed['claude'],
        ];

        $this->saveCachedSnapshot($account->id, $snapshot);

        return $snapshot;
    }

    /**
     * Refresh all OAuth-connected active/cooldown accounts.
     *
     * @return array<int, array<string, mixed>>
     */
    public function refreshAllConnected(): array
    {
        $accounts = AiAccount::query()
            ->where('status', '!=', AccountStatus::Disabled->value)
            ->orderBy('priority')
            ->get();

        $oauthBridge = app(AgyOAuthBridgeService::class);
        $results = [];
        foreach ($accounts as $account) {
            if (! $oauthBridge->isOAuthConnected($account)) {
                continue;
            }
            $results[$account->id] = $this->fetchAccountQuota($account);
        }

        return $results;
    }

    /**
     * Parse either JSON output from `agy usage --json` or fallback tabular text output.
     *
     * @return array{gemini: ?array<string, mixed>, claude: ?array<string, mixed>}|null
     */
    public function parseUsageOutput(string $rawOutput): ?array
    {
        $trimmed = trim($rawOutput);
        if ($trimmed === '') {
            return null;
        }

        $jsonStart = strpos($trimmed, '{');
        if ($jsonStart !== false) {
            $jsonCandidate = substr($trimmed, $jsonStart);
            $decoded = json_decode($jsonCandidate, true);
            if (is_array($decoded) && is_array($decoded['command']['data']['groups'] ?? null)) {
                $gemini = null;
                $claude = null;

                foreach ($decoded['command']['data']['groups'] as $group) {
                    if (! is_array($group)) {
                        continue;
                    }
                    $groupName = strtolower((string) ($group['name'] ?? ''));
                    $buckets = is_array($group['buckets'] ?? null) ? $group['buckets'] : [];
                    $normalized = $this->extractGroupBuckets($buckets);

                    if (str_contains($groupName, 'gemini')) {
                        $gemini = $normalized;
                    } elseif (str_contains($groupName, 'claude')) {
                        $claude = $normalized;
                    }
                }

                if ($gemini !== null || $claude !== null) {
                    return ['gemini' => $gemini, 'claude' => $claude];
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $buckets
     * @return array{five_hour: ?array<string, mixed>, weekly: ?array<string, mixed>}
     */
    private function extractGroupBuckets(array $buckets): array
    {
        $fiveHour = null;
        $weekly = null;

        foreach ($buckets as $bucket) {
            if (! is_array($bucket)) {
                continue;
            }
            $window = strtolower((string) ($bucket['window'] ?? ''));
            $fraction = isset($bucket['remaining_fraction']) ? (float) $bucket['remaining_fraction'] : null;
            $percent = $fraction !== null ? max(0, min(100, (int) round($fraction * 100))) : null;
            $resetAt = is_string($bucket['reset_time'] ?? null) ? trim($bucket['reset_time']) : null;
            $item = [
                'percent' => $percent,
                'reset_at' => $resetAt,
                'description' => $this->formatCountdownFromIso($resetAt),
            ];

            if ($window === '5h') {
                $fiveHour = $item;
            } elseif ($window === 'weekly') {
                $weekly = $item;
            }
        }

        return [
            'five_hour' => $fiveHour,
            'weekly' => $weekly,
        ];
    }

    public function formatCountdownFromIso(?string $iso): string
    {
        if ($iso === null || trim($iso) === '') {
            return '—';
        }

        try {
            $target = Carbon::parse($iso);
            $diffMinutes = (int) now()->diffInMinutes($target, false);
            if ($diffMinutes <= 0) {
                return 'Siap reset';
            }
            $days = intdiv($diffMinutes, 1440);
            $hours = intdiv($diffMinutes % 1440, 60);
            $mins = $diffMinutes % 60;

            if ($days > 0) {
                return "{$days} hari {$hours} jam lagi";
            }
            if ($hours > 0) {
                return "{$hours} jam {$mins} mnt lagi";
            }

            return "{$mins} mnt lagi";
        } catch (\Throwable) {
            return '—';
        }
    }

    public function clearCachedSnapshot(int $accountId): void
    {
        $all = $this->cachedAll();
        if (! array_key_exists($accountId, $all)) {
            return;
        }
        unset($all[$accountId]);

        $path = $this->cachePath();
        File::ensureDirectoryExists(dirname($path), 0755, true);
        File::put($path, json_encode([
            'updated_at' => now()->toIso8601String(),
            'accounts' => $all,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function saveCachedSnapshot(int $accountId, array $snapshot): void
    {
        $all = $this->cachedAll();
        $all[$accountId] = $snapshot;

        $path = $this->cachePath();
        File::ensureDirectoryExists(dirname($path), 0755, true);
        File::put($path, json_encode([
            'updated_at' => now()->toIso8601String(),
            'accounts' => $all,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
