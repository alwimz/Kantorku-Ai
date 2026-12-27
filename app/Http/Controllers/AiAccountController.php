<?php

namespace App\Http\Controllers;

use App\Enums\AccountStatus;
use App\Enums\RunStatus;
use App\Jobs\RunProjectPipelineJob;
use App\Models\AiAccount;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\TaskRun;
use App\Services\AccountPoolService;
use App\Services\AccountQuotaService;
use App\Services\AgyOAuthBridgeService;
use App\Services\AgyRunnerService;
use App\Services\AiModelSettingsService;
use App\Services\BrandSettingsService;
use App\Services\MuseVideoService;
use App\Services\ReplizAutoPostService;
use App\Support\Floor2ContentCatalog;
use App\Support\UrlSafetyGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\Process\Process;

class AiAccountController extends Controller
{
    public function store(Request $request, AccountPoolService $accountPool): RedirectResponse
    {
        $maxPriority = (int) (AiAccount::query()->max('priority') ?? 0);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:60'],
            'email_label' => ['nullable', 'string', 'max:120'],
            'priority' => ['nullable', 'integer', 'min:1', 'max:99'],
            'floor' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $accountsBase = rtrim((string) config('kantor.accounts_base', storage_path('kantor-ai/accounts')), '/');
        $slotNumber = 1;
        while (
            File::exists("{$accountsBase}/acc{$slotNumber}")
            || AiAccount::query()->where('home_dir', "{$accountsBase}/acc{$slotNumber}")->exists()
        ) {
            $slotNumber += 1;
        }

        $homeDir = "{$accountsBase}/acc{$slotNumber}";
        File::ensureDirectoryExists($homeDir, 0755, true);

        $rawName = trim((string) ($validated['name'] ?? ''));
        $accountName = $rawName !== '' ? $rawName : "Akun Pro {$slotNumber}";
        $priority = (int) ($validated['priority'] ?? ($maxPriority + 1));

        $account = AiAccount::query()->create([
            'name' => $accountName,
            'email_label' => trim((string) ($validated['email_label'] ?? '')) ?: null,
            'home_dir' => $homeDir,
            'priority' => max(1, min(99, $priority)),
            'status' => AccountStatus::Active,
        ]);

        $accountPool->ensureAccountDirectories();

        $routeParams = (int) ($validated['floor'] ?? 1) === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "{$account->name} berhasil ditambahkan! Klik tombol \"Login Google (Browser)\" pada kartu akun untuk langsung menghubungkan tanpa terminal.");
    }

    public function updateAiSettings(Request $request, AiModelSettingsService $aiSettings): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'model_preset' => ['nullable', 'string', 'max:140'],
            'custom_model' => ['nullable', 'string', 'max:140', 'regex:/^[a-zA-Z0-9._:\/-]+$/'],
            'fallback_model' => ['nullable', 'string', 'max:140', 'regex:/^[a-zA-Z0-9._:\/-]+$/'],
            'mode' => ['nullable', 'string', Rule::in(['auto', 'accept-edits', 'plan'])],
            'provider_mode' => ['nullable', 'string', Rule::in(['cli', 'api'])],
            'active_api_provider' => ['nullable', 'string', Rule::in(['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'])],
            'custom_base_url' => [
                'nullable',
                'url',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! UrlSafetyGuard::isSafeOutboundUrl($value)) {
                        $fail('Base URL tidak diizinkan demi keamanan server (SSRF protection). Gunakan endpoint HTTP/HTTPS yang aman.');
                    }
                },
            ],
            'api_keys' => ['nullable', 'array'],
            'api_keys.gemini' => ['nullable', 'string', 'max:300'],
            'api_keys.anthropic' => ['nullable', 'string', 'max:300'],
            'api_keys.openai' => ['nullable', 'string', 'max:300'],
            'api_keys.openrouter' => ['nullable', 'string', 'max:300'],
            'api_keys.deepseek' => ['nullable', 'string', 'max:300'],
            'api_keys.custom' => ['nullable', 'string', 'max:300'],
            'clear_provider' => ['nullable', 'string', Rule::in(['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'])],
            'clear_keys' => ['nullable', 'array'],
            'floor' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $preset = trim((string) ($validated['model_preset'] ?? ''));
        $custom = trim((string) ($validated['custom_model'] ?? ''));
        $providerMode = $validated['provider_mode'] ?? null;
        $activeProvider = $validated['active_api_provider'] ?? null;

        $chosenModel = $preset === '__custom__' ? $custom : ($preset !== '' ? $preset : $custom);
        if ($chosenModel === '' || strlen($chosenModel) < 4 || ctype_digit($chosenModel)) {
            $chosenModel = $aiSettings->activeModel();
        }

        $apiKeysInput = is_array($validated['api_keys'] ?? null) ? $validated['api_keys'] : [];
        $isClearing = false;
        if (! empty($validated['clear_provider'])) {
            $apiKeysInput[(string) $validated['clear_provider']] = '__CLEAR__';
            $isClearing = true;
        }
        if (is_array($validated['clear_keys'] ?? null)) {
            foreach ($validated['clear_keys'] as $provKey => $shouldClear) {
                if ($shouldClear && is_string($provKey)) {
                    $apiKeysInput[$provKey] = '__CLEAR__';
                    $isClearing = true;
                }
            }
        }

        if ($providerMode === 'api' && is_string($activeProvider) && $activeProvider !== '' && ! $isClearing) {
            $typedKey = trim((string) ($apiKeysInput[$activeProvider] ?? ''));
            if ($typedKey !== '' && $typedKey !== '__CLEAR__') {
                $verify = $aiSettings->verifyAndFetchProviderModels(
                    provider: $activeProvider,
                    rawApiKey: $typedKey,
                    customBaseUrl: $validated['custom_base_url'] ?? null,
                );
                if (! $verify['ok']) {
                    if ($request->expectsJson()) {
                        return response()->json(['ok' => false, 'message' => $verify['message']], 422);
                    }

                    return back()->withErrors(['api_keys' => $verify['message']]);
                }
                unset($apiKeysInput[$activeProvider]);
                $verifiedIds = array_column($verify['models'], 'id');
                if ($verifiedIds !== [] && ! in_array($chosenModel, $verifiedIds, true)) {
                    $chosenModel = (string) $verifiedIds[0];
                }
            } elseif (empty($aiSettings->configuredProvidersMap()[$activeProvider])) {
                $errMsg = 'Silakan masukkan & klik Cek Key untuk memverifikasi API Key '.strtoupper($activeProvider).' terlebih dahulu.';
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => $errMsg], 422);
                }

                return back()->withErrors(['api_keys' => $errMsg]);
            } else {
                $provCatalog = array_values(array_filter(
                    $aiSettings->catalog(),
                    static fn (array $m): bool => ($m['source'] ?? 'cli') === $activeProvider
                ));
                $provIds = array_column($provCatalog, 'id');
                if ($provIds !== [] && ! in_array($chosenModel, $provIds, true)) {
                    $chosenModel = (string) $provIds[0];
                }
            }
        }

        if ($providerMode === 'cli') {
            $cliCatalog = array_filter(
                $aiSettings->catalog(),
                static fn (array $m): bool => ($m['source'] ?? 'cli') === 'cli'
            );
            if ($preset !== '__custom__' && ! isset($cliCatalog[$chosenModel])) {
                $chosenModel = 'gemini-4-hydrogen-high';
            }
        }

        $saved = $aiSettings->save([
            'model' => $chosenModel,
            'fallback_model' => trim((string) ($validated['fallback_model'] ?? '')) ?: null,
            'mode' => $validated['mode'] ?? null,
            'provider_mode' => $validated['provider_mode'] ?? null,
            'active_api_provider' => $validated['active_api_provider'] ?? null,
            'custom_base_url' => $validated['custom_base_url'] ?? null,
            'api_keys' => $apiKeysInput,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'settings' => $saved,
                'catalog' => $aiSettings->catalog(),
                'message' => "Pengaturan AI berhasil disimpan ({$saved['model_label']}).",
            ]);
        }

        $routeParams = (int) ($validated['floor'] ?? 1) === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Model AI berhasil diubah ke {$saved['model_label']} ({$saved['model']}).");
    }

    public function refreshAiModels(AiModelSettingsService $aiSettings): JsonResponse
    {
        $res = $aiSettings->syncLiveCatalog();

        return response()->json($res, $res['ok'] ? 200 : 200);
    }

    public function verifyProviderKey(Request $request, AiModelSettingsService $aiSettings): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', Rule::in(['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'])],
            'api_key' => ['nullable', 'string', 'max:300'],
            'custom_base_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! UrlSafetyGuard::isSafeOutboundUrl($value)) {
                        $fail('Base URL tidak diizinkan demi keamanan server (SSRF protection). Gunakan endpoint HTTP/HTTPS yang aman.');
                    }
                },
            ],
        ]);

        $res = $aiSettings->verifyAndFetchProviderModels(
            provider: (string) $validated['provider'],
            rawApiKey: $validated['api_key'] ?? null,
            customBaseUrl: $validated['custom_base_url'] ?? null,
        );

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function startOAuth(Request $request, AiAccount $account, AgyOAuthBridgeService $bridge): JsonResponse
    {
        $forceRelogin = $request->boolean('force');
        $result = $bridge->startSession($account, $forceRelogin);

        return response()->json($result, ($result['ok'] ?? false) ? 200 : 422);
    }

    public function oauthStatus(AiAccount $account, AgyOAuthBridgeService $bridge): JsonResponse
    {
        return response()->json($bridge->status($account));
    }

    public function submitOAuthCode(Request $request, AiAccount $account, AgyOAuthBridgeService $bridge): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:2000'],
        ]);

        $result = $bridge->submitCode($account, (string) $validated['code']);
        if (($result['ok'] ?? false) === true) {
            RunProjectPipelineJob::resumeCooldownDeferredProjects();
        }

        return response()->json($result, ($result['ok'] ?? false) ? 200 : 422);
    }

    public function cancelOAuth(AiAccount $account, AgyOAuthBridgeService $bridge): JsonResponse
    {
        $bridge->cancelSession($account);

        return response()->json([
            'ok' => true,
            'status' => 'idle',
            'oauth_connected' => $bridge->isOAuthConnected($account),
            'email_label' => $account->email_label,
            'message' => 'Sesi login dibatalkan.',
        ]);
    }

    public function refreshQuota(AiAccount $account, AccountQuotaService $quotaService): JsonResponse
    {
        $snapshot = $quotaService->fetchAccountQuota($account);

        return response()->json($snapshot);
    }

    public function refreshAllQuotas(AccountQuotaService $quotaService): JsonResponse
    {
        $quotas = $quotaService->refreshAllConnected();

        return response()->json([
            'ok' => true,
            'quotas' => $quotas,
        ]);
    }

    public function updateBossName(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'floor' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $newName = trim((string) preg_replace('/\s+/u', ' ', (string) $validated['name']));
        if ($newName === '') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Nama Bos tidak boleh kosong.'], 422);
            }

            return redirect()->back()->withErrors(['name' => 'Nama Bos tidak boleh kosong.']);
        }

        $user = $request->user();
        if ($user !== null) {
            $user->update(['name' => $newName]);
        }
        if (File::isFile(storage_path('kantor-ai/brand-settings.json'))) {
            app(BrandSettingsService::class)->save(['owner_name' => $newName], $user);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'name' => $newName,
                'initials' => strtoupper(substr($newName, 0, 2)),
                'message' => "Nama Bos berhasil diubah menjadi {$newName}.",
            ]);
        }

        $routeParams = (int) ($validated['floor'] ?? 1) === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Nama Bos berhasil diubah menjadi {$newName}.");
    }

    public function updateEmployeeName(Request $request, AiEmployee $employee): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'floor' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $newName = trim((string) preg_replace('/\s+/u', ' ', (string) $validated['name']));
        if ($newName === '') {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Nama karyawan tidak boleh kosong.'], 422);
            }

            return redirect()->back()->withErrors(['name' => 'Nama karyawan tidak boleh kosong.']);
        }

        // Only update display name; role/title/SOP/slug stay locked
        $employee->update(['name' => $newName]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'slug' => $employee->slug,
                'name' => $newName,
                'initials' => strtoupper(substr($newName, 0, 2)),
                'message' => "Nama {$employee->title} berhasil diubah menjadi {$newName}.",
            ]);
        }

        $routeParams = ((int) ($validated['floor'] ?? $employee->floor) === 2) ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Nama {$employee->title} berhasil diubah menjadi {$newName}.");
    }

    public function update(Request $request, AiAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'email_label' => ['nullable', 'string', 'max:120'],
            'priority' => ['required', 'integer', 'min:1', 'max:99'],
            'status' => ['required', 'string', Rule::in([AccountStatus::Active->value, AccountStatus::Disabled->value])],
            'floor' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $account->update([
            'email_label' => $validated['email_label'] ?: null,
            'priority' => $validated['priority'],
            'status' => AccountStatus::from($validated['status']),
            'cooldown_until' => $validated['status'] === AccountStatus::Active->value ? null : $account->cooldown_until,
            'image_cooldown_until' => $validated['status'] === AccountStatus::Active->value ? null : $account->image_cooldown_until,
        ]);

        $routeParams = (int) ($validated['floor'] ?? 1) === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "{$account->name} berhasil diperbarui.");
    }

    public function reset(Request $request, AiAccount $account, AccountPoolService $accountPool): RedirectResponse
    {
        $accountPool->resetAccount($account);
        RunProjectPipelineJob::resumeCooldownDeferredProjects();
        $routeParams = $request->integer('floor') === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "{$account->name} berhasil di-reset ke status Active & siap dipakai.");
    }

    public function resetAllAccounts(Request $request, AccountPoolService $accountPool, AgyOAuthBridgeService $oauthBridge): RedirectResponse|JsonResponse
    {
        $count = 0;
        foreach (AiAccount::query()->get() as $account) {
            if ($account->status === AccountStatus::Disabled) {
                continue;
            }
            if ($oauthBridge->isOAuthConnected($account)) {
                $accountPool->resetAccount($account);
                $count++;
            }
        }

        if ($count > 0) {
            RunProjectPipelineJob::resumeCooldownDeferredProjects();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'reset_count' => $count,
                'message' => "{$count} akun OAuth berhasil di-reset ke status Active & siap dipakai.",
            ]);
        }

        $routeParams = $request->integer('floor') === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "{$count} akun OAuth berhasil di-reset ke status Active & siap dipakai.");
    }

    public function restartSystemWorkers(Request $request): JsonResponse
    {
        $cleanedLocks = 0;
        $dedupedJobs = 0;
        $resetAccounts = 0;

        $lockFiles = array_merge(
            File::glob(storage_path('kantor-ai/pids/job-*.json')) ?: [],
            File::glob(storage_path('kantor-ai/jobs/job-*.json')) ?: [],
        );
        foreach ($lockFiles as $lf) {
            $meta = json_decode((string) @file_get_contents($lf), true);
            $pid = is_array($meta) ? (int) ($meta['pid'] ?? 0) : 0;
            $pidAlive = $pid > 0 && function_exists('posix_kill') && @posix_kill($pid, 0);
            if (! $pidAlive || @filemtime($lf) < (time() - 900)) {
                @unlink($lf);
                $cleanedLocks++;
            }
        }

        foreach (Project::query()->pluck('id') as $pidId) {
            $procPidFile = AgyRunnerService::pidFilePath((int) $pidId);
            $procAlive = false;
            if (is_file($procPidFile)) {
                $procPid = (int) trim((string) @file_get_contents($procPidFile));
                $procAlive = $procPid > 0 && function_exists('posix_kill') && @posix_kill($procPid, 0);
                if (! $procAlive) {
                    @unlink($procPidFile);
                }
            }
            if (! $procAlive) {
                Cache::lock("kantor-pipeline-run-{$pidId}")->forceRelease();
            }
        }

        if (Schema::hasTable('jobs')) {
            DB::table('jobs')
                ->whereNotNull('reserved_at')
                ->where('reserved_at', '<=', time() - 600)
                ->update(['reserved_at' => null]);

            $seenProjects = [];
            foreach (DB::table('jobs')->whereNull('reserved_at')->orderByDesc('id')->get(['id', 'payload']) as $row) {
                $decoded = json_decode((string) ($row->payload ?? ''), true);
                $cmd = is_array($decoded) ? (string) ($decoded['data']['command'] ?? '') : '';
                if (preg_match('/projectId";i:(\d+);/', $cmd, $m) === 1) {
                    $pId = (int) $m[1];
                    if (isset($seenProjects[$pId])) {
                        DB::table('jobs')->where('id', $row->id)->delete();
                        $dedupedJobs++;
                    } else {
                        $seenProjects[$pId] = true;
                    }
                }
            }
        }

        $oauthBridge = app(AgyOAuthBridgeService::class);
        foreach (AiAccount::query()->whereIn('status', [AccountStatus::Cooldown, AccountStatus::AuthRequired])->get() as $acc) {
            if ($oauthBridge->isOAuthConnected($acc)) {
                if ($acc->status === AccountStatus::Cooldown && $acc->cooldown_until !== null && $acc->cooldown_until->isFuture()) {
                    continue;
                }
                $acc->update([
                    'status' => AccountStatus::Active,
                    'cooldown_until' => null,
                    'image_cooldown_until' => null,
                    'last_error' => null,
                ]);
                $resetAccounts++;
            }
        }

        try {
            Artisan::call('view:clear');
            Artisan::call('cache:clear');
            Artisan::call('queue:restart');
        } catch (\Throwable) {
            // Keep endpoint resilient even if cache driver is busy.
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $spawnedWorkers = false;
        $workerAlive = app()->runningUnitTests();

        if (! app()->runningUnitTests()) {
            $artisan = base_path('artisan');
            $safeArtisanRegex = preg_replace('/([.\\\\+*?\[\]^$(){}|])/', '\\\\$1', $artisan) ?? $artisan;
            $scopedWorkerPattern = $safeArtisanRegex.' queue:(work|listen)';

            try {
                (new Process(['pkill', '-f', $scopedWorkerPattern]))->setTimeout(2)->run();
            } catch (\Throwable) {
            }

            usleep(300_000);

            $checkQueueRunning = function (?string $queueName = null) use ($safeArtisanRegex): bool {
                try {
                    $safeQueue = $queueName !== null
                        ? (preg_replace('/([.\\\\+*?\[\]^$(){}|])/', '\\\\$1', $queueName) ?? $queueName)
                        : '';
                    $pattern = $queueName !== null
                        ? $safeArtisanRegex.' queue:work --queue='.$safeQueue
                        : $safeArtisanRegex.' queue:(listen|work)';
                    $check = new Process(['pgrep', '-f', $pattern]);
                    $check->setTimeout(2);
                    $check->run();

                    return $check->isSuccessful() && trim($check->getOutput()) !== '';
                } catch (\Throwable) {
                    return false;
                }
            };

            $phpBin = PHP_SAPI === 'cli' && is_executable(PHP_BINARY)
                ? PHP_BINARY
                : (is_executable('/opt/homebrew/bin/php')
                    ? '/opt/homebrew/bin/php'
                    : (is_executable('/usr/local/bin/php')
                        ? '/usr/local/bin/php'
                        : (is_executable('/usr/bin/php') ? '/usr/bin/php' : 'php')));

            $workerQueues = [
                'chat' => storage_path('logs/worker-chat.log'),
                'high,default' => storage_path('logs/worker-main.log'),
                'builds' => storage_path('logs/worker-builds.log'),
            ];
            File::ensureDirectoryExists(storage_path('logs'));

            foreach ($workerQueues as $queueName => $logFile) {
                if (! $checkQueueRunning($queueName)) {
                    $cmd = sprintf(
                        'nohup %s %s queue:work --queue=%s --max-time=3600 --tries=1 --timeout=0 >> %s 2>&1 &',
                        escapeshellarg($phpBin),
                        escapeshellarg($artisan),
                        escapeshellarg($queueName),
                        escapeshellarg($logFile)
                    );
                    @exec($cmd);
                    $spawnedWorkers = true;
                }
            }

            if ($spawnedWorkers) {
                usleep(300_000);
            }
            $workerAlive = $checkQueueRunning();
            Cache::put('kantor_worker_alive', $workerAlive, 15);
        }

        if ($resetAccounts > 0) {
            RunProjectPipelineJob::resumeCooldownDeferredProjects();
        }

        $pendingCount = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;

        return response()->json([
            'ok' => true,
            'worker_alive' => $workerAlive,
            'spawned_workers' => $spawnedWorkers,
            'pending_jobs' => $pendingCount,
            'cleaned_locks' => $cleanedLocks,
            'deduped_jobs' => $dedupedJobs,
            'reset_accounts' => $resetAccounts,
            'message' => sprintf(
                'Server Cache & Worker berhasil di-restart! Worker aktif (%d antrean siap jalan%s).',
                $pendingCount,
                $cleanedLocks + $dedupedJobs > 0 ? ", {$cleanedLocks} lock & {$dedupedJobs} antrean duplikat dibersihkan" : ''
            ),
        ]);
    }

    public function destroy(
        Request $request,
        AiAccount $account,
        AgyOAuthBridgeService $bridge,
        AccountQuotaService $quotaService,
    ): RedirectResponse {
        $routeParams = $request->integer('floor') === 2 ? ['floor' => 2] : [];

        if (AiAccount::query()->count() <= 1) {
            return redirect()
                ->route('dashboard', $routeParams)
                ->withErrors(['account' => 'Minimal harus ada 1 akun aktif di sistem.']);
        }

        $isRunningTask = TaskRun::query()
            ->where('ai_account_id', $account->id)
            ->where('status', RunStatus::Running)
            ->exists();

        if ($isRunningTask) {
            return redirect()
                ->route('dashboard', $routeParams)
                ->withErrors(['account' => "{$account->name} sedang dipakai menjalankan tugas aktif. Tunggu tugas selesai atau hentikan proyek terlebih dahulu sebelum menghapus."]);
        }

        $accountName = $account->name;
        $emailLabel = $account->email_label ?: 'tanpa email';

        $bridge->cancelSession($account);
        $quotaService->clearCachedSnapshot($account->id);

        foreach (['antigravity-oauth-token-unified', 'antigravity-oauth-token-unified.bak', 'antigravity-oauth-token', 'antigravity-oauth-token.bak'] as $tokName) {
            $tokFile = rtrim($account->home_dir, '/')."/.gemini/antigravity-cli/{$tokName}";
            if (is_file($tokFile)) {
                @unlink($tokFile);
            }
        }

        DB::transaction(function () use ($account): void {
            $account->taskRuns()->update(['ai_account_id' => null]);
            $account->delete();
        });

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "{$accountName} ({$emailLabel}) berhasil dihapus secara aman dari pool (riwayat proyek tetap tersimpan).");
    }

    public function updateFloor2Settings(Request $request, MuseVideoService $muse): RedirectResponse
    {
        $section = $request->string('_section')->toString();

        if ($section === 'upload') {
            $validated = $request->validate([
                'auto_upload_enabled' => ['nullable', 'boolean'],
                'upload_webhook_url' => [
                    'nullable',
                    'url',
                    'max:500',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (is_string($value) && trim($value) !== '' && ! UrlSafetyGuard::isSafeOutboundUrl($value)) {
                            $fail('URL webhook tidak diizinkan demi keamanan server (SSRF protection). Gunakan URL publik HTTP/HTTPS yang valid.');
                        }
                    },
                ],
                'repliz_enabled' => ['nullable', 'boolean'],
                'repliz_access_key' => ['nullable', 'string', 'max:255'],
                'repliz_secret_key' => ['nullable', 'string', 'max:255'],
                'repliz_clear_keys' => ['nullable', 'boolean'],
                'repliz_selected_accounts' => ['nullable', 'array'],
                'repliz_selected_accounts.*' => ['string', 'max:120'],
                'repliz_default_delay_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
                'repliz_youtube_privacy' => ['nullable', 'string', Rule::in(['public', 'unlisted', 'private'])],
                'repliz_first_comment' => ['nullable', 'string', 'max:1000'],
            ]);

            $muse->saveSettings([
                'auto_upload_enabled' => $request->boolean('auto_upload_enabled'),
                'upload_webhook_url' => $validated['upload_webhook_url'] ?? '',
                'repliz_enabled' => $request->boolean('repliz_enabled'),
                'repliz_access_key' => $validated['repliz_access_key'] ?? '',
                'repliz_secret_key' => $validated['repliz_secret_key'] ?? '',
                'repliz_clear_keys' => $request->boolean('repliz_clear_keys'),
                'repliz_selected_accounts' => $validated['repliz_selected_accounts'] ?? [],
                'repliz_default_delay_minutes' => (int) ($validated['repliz_default_delay_minutes'] ?? 5),
                'repliz_youtube_privacy' => $validated['repliz_youtube_privacy'] ?? 'public',
                'repliz_first_comment' => '',
            ]);

            return redirect()
                ->route('dashboard', ['floor' => 2])
                ->with('status', 'Pengaturan Auto-Post Repliz (FB / IG / YouTube) & Webhook Lantai 2 berhasil disimpan.');
        }

        $validated = $request->validate([
            'default_content_type' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::contentTypes()))],
            'default_content_style' => ['nullable', 'string', Rule::in(Floor2ContentCatalog::allStyleKeys())],
            'default_voice_gender' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::voiceOptions()))],
            'default_subtitle_style' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::subtitleStyles()))],
            'tts_provider' => ['nullable', 'string', Rule::in(['auto', 'gemini_tts', 'elevenlabs', 'edge_tts'])],
            'gemini_tts_voice' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::geminiTtsVoices()))],
            'default_voice_character' => ['nullable', 'string', 'max:64'],
            'default_story_characters_json' => ['nullable', 'string', 'max:8000'],
            'default_story_characters' => ['nullable', 'array', 'max:15'],
            'elevenlabs_api_key' => ['nullable', 'string', 'max:255'],
            'elevenlabs_clear_key' => ['nullable', 'boolean'],
            'elevenlabs_voice_female' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::elevenLabsFemaleVoices()))],
            'elevenlabs_voice_male' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::elevenLabsMaleVoices()))],
            'elevenlabs_custom_voice_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]*$/'],
            'default_image_ratio' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::imageRatios()))],
            'video_driver' => ['required', 'string', Rule::in(['ai_motion_studio', 'storyboard_only'])],
            'video_duration' => ['required', 'integer', Rule::in([5, 10, 15, 20, 30, 45, 60, 90, 120, 180])],
            'autopilot_enabled' => ['nullable', 'boolean'],
            'autopilot_batches_per_day' => ['nullable', 'integer', Rule::in([1, 2, 3, 4, 6, 12, 24])],
            'autopilot_run_time' => ['nullable', 'date_format:H:i'],
            'autopilot_batch_size' => ['nullable', 'integer', 'min:1', 'max:50'],
            'default_platforms' => ['required', 'array', 'min:1', 'max:4'],
            'default_platforms.*' => ['string', Rule::in(['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video'])],
            'default_niche' => ['nullable', 'string', 'max:120'],
            'default_subtopic' => ['nullable', 'string', 'max:120'],
            'default_product_audience' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::productAudiences()))],
            'auto_upload_enabled' => ['nullable', 'boolean'],
            'upload_webhook_url' => [
                'nullable',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! UrlSafetyGuard::isSafeOutboundUrl($value)) {
                        $fail('URL webhook tidak diizinkan demi keamanan server (SSRF protection). Gunakan URL publik HTTP/HTTPS yang valid.');
                    }
                },
            ],
            'watermark_text' => ['nullable', 'string', 'max:60'],
            'brand_logo' => ['nullable', 'file', 'max:5120', 'mimes:png,jpg,jpeg,webp,svg'],
            'brand_logo_clear' => ['nullable', 'boolean'],
            '_action' => ['nullable', 'string', Rule::in(['save', 'save_and_run'])],
        ]);

        $contentType = $validated['default_content_type'] ?? 'video_ugc';
        $contentStyle = $validated['default_content_style'] ?? 'auto';
        $resolvedNiche = trim((string) ($validated['default_niche'] ?? ''));
        if ($resolvedNiche === '') {
            $resolvedNiche = Floor2ContentCatalog::resolveAutomaticNiche($contentType, $contentStyle);
        }
        $resolvedSubtopic = Floor2ContentCatalog::normalizeSubtopicForTopic(
            $resolvedNiche,
            $validated['default_subtopic'] ?? 'auto'
        );

        $rawDefaultChars = $request->input('default_story_characters');
        if (! is_array($rawDefaultChars) && is_string($validated['default_story_characters_json'] ?? null)) {
            $decodedChars = json_decode((string) $validated['default_story_characters_json'], true);
            $rawDefaultChars = is_array($decodedChars) ? $decodedChars : [];
        }

        $singleVoiceChar = trim((string) ($validated['default_voice_character'] ?? ''));
        $existingSettings = $muse->getSettings();
        $resolvedFemVoice = $validated['elevenlabs_voice_female'] ?? ($existingSettings['elevenlabs_voice_female'] ?? 'I7sakys8pBZ1Z5f0UhT9');
        $resolvedMaleVoice = $validated['elevenlabs_voice_male'] ?? ($existingSettings['elevenlabs_voice_male'] ?? '9xbpr4eAs6X2XRr5hfZ3');
        $resolvedGeminiVoice = $validated['gemini_tts_voice'] ?? ($existingSettings['gemini_tts_voice'] ?? 'auto');
        if ($singleVoiceChar !== '' && $singleVoiceChar !== 'auto') {
            if (array_key_exists($singleVoiceChar, Floor2ContentCatalog::geminiTtsVoices())) {
                $resolvedGeminiVoice = $singleVoiceChar;
            } elseif (array_key_exists($singleVoiceChar, Floor2ContentCatalog::elevenLabsFemaleVoices())) {
                $resolvedFemVoice = $singleVoiceChar;
            } elseif (array_key_exists($singleVoiceChar, Floor2ContentCatalog::elevenLabsMaleVoices())) {
                $resolvedMaleVoice = $singleVoiceChar;
            }
        }

        $payload = [
            'default_content_type' => $contentType,
            'default_content_style' => $contentStyle,
            'default_voice_gender' => $validated['default_voice_gender'] ?? 'auto',
            'default_subtitle_style' => $validated['default_subtitle_style'] ?? 'auto',
            'tts_provider' => $validated['tts_provider'] ?? 'auto',
            'gemini_tts_voice' => $resolvedGeminiVoice,
            'elevenlabs_api_key' => $validated['elevenlabs_api_key'] ?? '',
            'elevenlabs_clear_key' => $request->boolean('elevenlabs_clear_key'),
            'elevenlabs_voice_female' => $resolvedFemVoice,
            'elevenlabs_voice_male' => $resolvedMaleVoice,
            'elevenlabs_custom_voice_id' => trim((string) ($validated['elevenlabs_custom_voice_id'] ?? '')),
            'default_story_characters' => Floor2ContentCatalog::normalizeStoryCharacters($rawDefaultChars ?? []),
            'default_image_ratio' => $validated['default_image_ratio'] ?? '4:5',
            'video_driver' => $validated['video_driver'],
            'video_duration' => (int) $validated['video_duration'],
            'autopilot_enabled' => $request->boolean('autopilot_enabled'),
            'autopilot_batches_per_day' => (int) ($validated['autopilot_batches_per_day'] ?? 1),
            'autopilot_run_time' => $validated['autopilot_run_time'] ?? '09:00',
            'autopilot_batch_size' => (int) ($validated['autopilot_batch_size'] ?? 1),
            'default_platforms' => $validated['default_platforms'],
            'default_niche' => $resolvedNiche,
            'default_subtopic' => $resolvedSubtopic,
            'default_product_audience' => $validated['default_product_audience'] ?? 'auto',
            'watermark_text' => trim((string) ($validated['watermark_text'] ?? '')),
        ];

        $logoDir = storage_path('app/private/kantor-ai');
        if ($request->boolean('brand_logo_clear')) {
            foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
                File::delete("{$logoDir}/floor2-brand-logo.{$ext}");
            }
            $payload['brand_logo_path'] = '';
        } elseif ($request->hasFile('brand_logo')) {
            $logoFile = $request->file('brand_logo');
            $logoExt = strtolower($logoFile->getClientOriginalExtension() ?: 'png');
            File::ensureDirectoryExists($logoDir);
            foreach (['png', 'jpg', 'jpeg', 'webp', 'svg'] as $ext) {
                File::delete("{$logoDir}/floor2-brand-logo.{$ext}");
            }
            $targetLogoPath = "{$logoDir}/floor2-brand-logo.{$logoExt}";
            File::put($targetLogoPath, (string) File::get($logoFile->getRealPath()));
            $payload['brand_logo_path'] = $targetLogoPath;
        }

        if ($request->has('auto_upload_enabled') || $request->has('upload_webhook_url')) {
            $payload['auto_upload_enabled'] = $request->boolean('auto_upload_enabled');
            $payload['upload_webhook_url'] = $validated['upload_webhook_url'] ?? '';
        }

        $muse->saveSettings($payload);

        if (($validated['_action'] ?? 'save') === 'save_and_run') {
            $autopilotArgs = ['--force' => true];
            $autopilotCmd = Artisan::all()['kantor:run-daily-ugc'] ?? null;
            if ($autopilotCmd !== null && $autopilotCmd->getDefinition()->hasOption('limit')) {
                $autopilotArgs['--limit'] = max(1, (int) ($payload['autopilot_batch_size'] ?? 1));
            }
            Artisan::call('kantor:run-daily-ugc', $autopilotArgs);
            $output = trim((string) Artisan::output());

            return redirect()
                ->route('dashboard', ['floor' => 2])
                ->with('status', $output !== '' ? "Pengaturan disimpan & langsung jalan: {$output}" : 'Pengaturan disimpan & batch langsung dijadwalkan!');
        }

        return redirect()
            ->route('dashboard', ['floor' => 2])
            ->with('status', 'Pengaturan Batch, Jadwal Otomasi & Studio Lantai 2 berhasil disimpan.');
    }

    public function fetchReplizAccounts(Request $request, MuseVideoService $muse, ReplizAutoPostService $repliz): JsonResponse
    {
        $validated = $request->validate([
            'repliz_access_key' => ['nullable', 'string', 'max:255'],
            'repliz_secret_key' => ['nullable', 'string', 'max:255'],
        ]);

        $current = $muse->getSettings();
        $accessKey = trim((string) ($validated['repliz_access_key'] ?? '')) ?: (string) ($current['repliz_access_key'] ?? '');
        $secretKey = trim((string) ($validated['repliz_secret_key'] ?? '')) ?: (string) ($current['repliz_secret_key'] ?? '');

        $res = $repliz->fetchAccounts($accessKey, $secretKey);
        if ($res['ok']) {
            $muse->saveSettings([
                'repliz_access_key' => $accessKey,
                'repliz_secret_key' => $secretKey,
                'repliz_cached_accounts' => $res['accounts'],
            ]);
        }

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function systemHealth(\App\Services\SystemHealthService $health): JsonResponse
    {
        return response()->json($health->inspect());
    }

    public function saveElevenLabsSettings(Request $request, MuseVideoService $muse): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_name' => ['nullable', 'string', 'max:80'],
            'elevenlabs_api_key' => ['nullable', 'string', 'max:255'],
            'activate_account' => ['nullable', 'boolean'],
            'tts_provider' => ['nullable', 'string', Rule::in(['auto', 'gemini_tts', 'elevenlabs', 'edge_tts'])],
            'default_voice_gender' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::voiceOptions()))],
            'elevenlabs_voice_female' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::elevenLabsFemaleVoices()))],
            'elevenlabs_voice_male' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::elevenLabsMaleVoices()))],
            'elevenlabs_custom_voice_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]*$/'],
        ]);

        $newKey = trim((string) ($validated['elevenlabs_api_key'] ?? ''));
        $voicePayload = array_filter([
            'tts_provider' => $validated['tts_provider'] ?? null,
            'default_voice_gender' => $validated['default_voice_gender'] ?? null,
            'elevenlabs_voice_female' => $validated['elevenlabs_voice_female'] ?? null,
            'elevenlabs_voice_male' => $validated['elevenlabs_voice_male'] ?? null,
        ], static fn (?string $v): bool => $v !== null && $v !== '');
        if (array_key_exists('elevenlabs_custom_voice_id', $validated)) {
            $voicePayload['elevenlabs_custom_voice_id'] = trim((string) ($validated['elevenlabs_custom_voice_id'] ?? ''));
        }
        if ($voicePayload !== []) {
            $muse->saveSettings($voicePayload);
        }

        $res = [
            'ok' => true,
            'accounts' => $muse->getElevenLabsAccountsPublic(),
            'active_account_id' => (string) ($muse->getSettings()['elevenlabs_active_account_id'] ?? ''),
            'message' => 'Pengaturan suara ElevenLabs berhasil disimpan.',
        ];

        if ($newKey !== '') {
            $quotaCheck = $muse->checkElevenLabsSubscription($newKey);
            $quotaSnapshot = ($quotaCheck['ok'] ?? false) && is_array($quotaCheck['quota'] ?? null)
                ? $quotaCheck['quota']
                : null;
            $res = $muse->saveElevenLabsAccount(
                name: (string) ($validated['account_name'] ?? ''),
                rawKey: $newKey,
                activate: $request->boolean('activate_account', true),
                quotaSnapshot: $quotaSnapshot,
            );
            if ($quotaSnapshot !== null) {
                $res['message'] .= ' '.$quotaCheck['message'];
            }
        }

        if ($request->expectsJson()) {
            return response()->json($res + ['settings' => $muse->getPublicSettings()]);
        }

        return back()->with('status', $res['message']);
    }

    public function activateElevenLabsAccount(Request $request, MuseVideoService $muse): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'string', 'max:64'],
        ]);

        $res = $muse->activateElevenLabsAccount($validated['account_id']);

        return response()->json($res + ['settings' => $muse->getPublicSettings()], $res['ok'] ? 200 : 422);
    }

    public function checkElevenLabsQuota(Request $request, MuseVideoService $muse): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['nullable', 'string', 'max:64'],
            'elevenlabs_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $res = $muse->checkElevenLabsSubscription(
            rawKey: $validated['elevenlabs_api_key'] ?? null,
            accountId: $validated['account_id'] ?? null,
        );

        return response()->json($res + ['settings' => $muse->getPublicSettings()], $res['ok'] ? 200 : 422);
    }

    public function deleteElevenLabsAccount(string $accountId, MuseVideoService $muse): JsonResponse
    {
        $res = $muse->deleteElevenLabsAccount($accountId);

        return response()->json($res + ['settings' => $muse->getPublicSettings()]);
    }

    public function saveGeminiTtsSettings(Request $request, MuseVideoService $muse): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_name' => ['nullable', 'string', 'max:80'],
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
            'daily_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'activate_account' => ['nullable', 'boolean'],
            'tts_provider' => ['nullable', 'string', Rule::in(['auto', 'gemini_tts', 'elevenlabs', 'edge_tts'])],
            'gemini_tts_voice' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::geminiTtsVoices()))],
        ]);

        $voicePayload = array_filter([
            'tts_provider' => $validated['tts_provider'] ?? null,
            'gemini_tts_voice' => $validated['gemini_tts_voice'] ?? null,
        ], static fn (?string $v): bool => $v !== null && $v !== '');
        if ($voicePayload !== []) {
            $muse->saveSettings($voicePayload);
        }

        $newKey = trim((string) ($validated['gemini_api_key'] ?? ''));
        $res = [
            'ok' => true,
            'accounts' => $muse->getGeminiTtsAccountsPublic(),
            'summary' => $muse->getGeminiTtsSummary(),
            'active_account_id' => (string) ($muse->getSettings()['gemini_tts_active_account_id'] ?? ''),
            'message' => 'Pengaturan suara Google AI Studio (Gemini TTS) berhasil disimpan.',
        ];

        if ($newKey !== '') {
            $check = $muse->checkGeminiTtsKey($newKey);
            $quotaSnapshot = is_array($check['quota'] ?? null) ? $check['quota'] : null;
            $dailyLimit = (int) ($validated['daily_limit'] ?? 15);
            if ($quotaSnapshot !== null) {
                $quotaSnapshot['daily_limit'] = $dailyLimit;
                if (($quotaSnapshot['status'] ?? '') === 'active') {
                    $quotaSnapshot['remaining_today'] = $dailyLimit;
                }
            }
            $res = $muse->saveGeminiTtsAccount(
                name: (string) ($validated['account_name'] ?? ''),
                rawKey: $newKey,
                dailyLimit: $dailyLimit,
                activate: $request->boolean('activate_account', true),
                quotaSnapshot: $quotaSnapshot,
            );
            if (! empty($check['message'])) {
                $res['message'] .= ' '.$check['message'];
            }
        }

        if ($request->expectsJson()) {
            return response()->json($res + ['settings' => $muse->getPublicSettings()]);
        }

        return back()->with('status', $res['message']);
    }

    public function activateGeminiTtsAccount(Request $request, MuseVideoService $muse): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'string', 'max:64'],
        ]);

        $res = $muse->activateGeminiTtsAccount($validated['account_id']);

        return response()->json($res + ['settings' => $muse->getPublicSettings()], $res['ok'] ? 200 : 422);
    }

    public function checkGeminiTtsQuota(Request $request, MuseVideoService $muse): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['nullable', 'string', 'max:64'],
            'gemini_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        $res = $muse->checkGeminiTtsKey(
            rawKey: $validated['gemini_api_key'] ?? null,
            accountId: $validated['account_id'] ?? null,
        );

        return response()->json($res + ['settings' => $muse->getPublicSettings()], $res['ok'] ? 200 : 422);
    }

    public function resetGeminiTtsUsage(Request $request, MuseVideoService $muse): JsonResponse
    {
        $validated = $request->validate([
            'account_id' => ['nullable', 'string', 'max:64'],
        ]);

        $res = $muse->resetGeminiTtsUsage($validated['account_id'] ?? null);

        return response()->json($res + ['settings' => $muse->getPublicSettings()]);
    }

    public function deleteGeminiTtsAccount(string $accountId, MuseVideoService $muse): JsonResponse
    {
        $res = $muse->deleteGeminiTtsAccount($accountId);

        return response()->json($res + ['settings' => $muse->getPublicSettings()]);
    }

    public function saveBrandAndProfile(Request $request, BrandSettingsService $brandService): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'min:2', 'max:60'],
            'brand_subtitle' => ['nullable', 'string', 'max:80'],
            'owner_name' => ['required', 'string', 'min:2', 'max:60'],
            'use_niche_channel_logos' => ['nullable', 'boolean'],
            'email' => [
                'nullable',
                'email',
                'max:190',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'new_password' => ['nullable', 'string', 'min:8', 'max:120', 'confirmed'],
            'floor' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $ownerName = trim((string) preg_replace('/\s+/u', ' ', (string) $validated['owner_name']));
        $brandName = trim((string) preg_replace('/\s+/u', ' ', (string) $validated['brand_name']));
        $brandSubtitle = trim((string) ($validated['brand_subtitle'] ?? ''));

        $passwordUpdated = false;
        if ($user !== null) {
            $userUpdates = ['name' => $ownerName];
            $emailInput = strtolower(trim((string) ($validated['email'] ?? '')));
            if ($emailInput !== '') {
                $userUpdates['email'] = $emailInput;
            }
            if (! empty($validated['new_password'])) {
                $userUpdates['password'] = Hash::make((string) $validated['new_password']);
                $passwordUpdated = true;
            }
            $user->update($userUpdates);
        }

        $savedBrand = $brandService->save([
            'brand_name' => $brandName,
            'brand_subtitle' => $brandSubtitle,
            'owner_name' => $ownerName,
            'use_niche_channel_logos' => $request->boolean('use_niche_channel_logos'),
            'setup_completed' => true,
        ], $user);

        $msg = $passwordUpdated
            ? 'Profil Brand White-Label, Email & Password Admin berhasil diperbarui!'
            : 'Profil Brand White-Label & Identitas Kantor berhasil disimpan!';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'brand_settings' => $savedBrand,
                'email' => $user?->email,
                'password_updated' => $passwordUpdated,
                'initials' => strtoupper(substr($ownerName, 0, 2)),
                'message' => $msg,
            ]);
        }

        $routeParams = (int) ($validated['floor'] ?? 1) === 2 ? ['floor' => 2] : [];

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', $msg);
    }

    public function saveMcpServer(Request $request, \App\Services\McpServerService $mcpService): JsonResponse
    {
        $validated = $request->validate([
            'preset' => ['nullable', 'string', 'max:60'],
            'name' => ['nullable', 'string', 'max:60'],
            'label' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', 'string', Rule::in(['stdio', 'http'])],
            'command' => ['nullable', 'string', 'max:190'],
            'args' => ['nullable'],
            'url' => [
                'nullable',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! UrlSafetyGuard::isSafeOutboundUrl($value)) {
                        $fail('URL MCP eksternal tidak diizinkan oleh SSRF guard (gunakan URL HTTPS publik yang valid).');
                    }
                },
            ],
            'env' => ['nullable'],
            'headers' => ['nullable'],
            'enabled' => ['nullable', 'boolean'],
        ]);

        try {
            $servers = $mcpService->upsert($validated);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'servers' => $servers,
            'message' => 'MCP Server berhasil disimpan & disinkronkan ke seluruh Akun Pool Google CLI!',
        ]);
    }

    public function toggleMcpServer(Request $request, \App\Services\McpServerService $mcpService): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'enabled' => ['required', 'boolean'],
        ]);

        $servers = $mcpService->setEnabled((string) $validated['name'], (bool) $validated['enabled']);

        return response()->json([
            'ok' => true,
            'servers' => $servers,
            'message' => ((bool) $validated['enabled'] ? 'MCP Server diaktifkan' : 'MCP Server dinonaktifkan').' di seluruh Akun Pool.',
        ]);
    }

    public function deleteMcpServer(string $name, \App\Services\McpServerService $mcpService): JsonResponse
    {
        $servers = $mcpService->remove($name);

        return response()->json([
            'ok' => true,
            'servers' => $servers,
            'message' => 'MCP Server dihapus dari seluruh Akun Pool.',
        ]);
    }
}
