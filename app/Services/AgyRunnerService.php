<?php

namespace App\Services;

use App\Enums\RunStatus;
use App\Models\AiAccount;
use App\Models\ProjectTask;
use App\Models\TaskLog;
use App\Models\TaskRun;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class AgyRunnerService
{
    private ?int $lastDetectedCooldownMinutes = null;

    private bool $lastRateLimitWasImageOnly = false;

    private ?string $lastAuthErrorReason = null;

    private bool $lastErrorWasUnsupportedModel = false;

    private ?string $lastUnsupportedModel = null;

    private bool $lastErrorWasStreamStall = false;

    public static function taskRequiresImageGeneration(?ProjectTask $task): bool
    {
        $slug = $task?->employee?->slug;
        if ($slug === 'uiux') {
            return true;
        }
        if ($slug !== 'ugc_producer') {
            return false;
        }

        $stackCfg = is_array($task?->project?->stack_config_json) ? $task->project->stack_config_json : [];
        $contentType = (string) ($stackCfg['content_type'] ?? 'video_ugc');

        // animation_2d (SVG), animation_2d_code (HTML/SVG), & animation_3d_code (Three.js HTML) run locally without image-generator!
        return ! in_array($contentType, ['animation_2d', 'animation_2d_code', 'animation_3d_code'], true);
    }

    public function __construct(public AccountPoolService $accountPool) {}

    /**
     * Locate an executable `agy` CLI binary on the host machine.
     */
    public function detectAgyBinary(): ?string
    {
        $configured = trim((string) config('kantor.agy_binary', 'agy'));
        if ($configured !== '' && str_starts_with($configured, '/') && is_executable($configured)) {
            return $configured;
        }

        $home = rtrim((string) ($_SERVER['HOME'] ?? getenv('HOME') ?: getenv('USERPROFILE') ?: ''), '\\/');
        $localAppData = rtrim((string) (getenv('LOCALAPPDATA') ?: ''), '\\/');
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? array_filter([
                $localAppData !== '' ? "{$localAppData}\\agy\\bin\\agy.exe" : null,
                $localAppData !== '' ? "{$localAppData}\\Microsoft\\WinGet\\Links\\agy.exe" : null,
                $home !== '' ? "{$home}\\.local\\bin\\agy.exe" : null,
                $home !== '' ? "{$home}\\AppData\\Local\\agy\\bin\\agy.exe" : null,
                $home !== '' ? "{$home}\\.gemini\\antigravity\\bin\\agy.exe" : null,
                $home !== '' ? "{$home}\\AppData\\Roaming\\npm\\agy.cmd" : null,
            ])
            : array_filter([
                $home !== '' ? "{$home}/.local/bin/agy" : null,
                $home !== '' ? "{$home}/.gemini/antigravity/bin/agy" : null,
                '/opt/homebrew/bin/agy',
                '/usr/local/bin/agy',
                '/usr/bin/agy',
            ]);

        foreach ($candidates as $path) {
            if (is_file($path) && (PHP_OS_FAMILY === 'Windows' || is_executable($path))) {
                return $path;
            }
        }

        $locator = PHP_OS_FAMILY === 'Windows' ? ['where', $configured !== '' ? $configured : 'agy'] : ['which', $configured !== '' ? $configured : 'agy'];
        try {
            $which = new Process($locator);
            $which->setTimeout(3);
            $which->run();
            if ($which->isSuccessful()) {
                $resolved = trim((string) strtok(trim($which->getOutput()), "\r\n"));
                if ($resolved !== '' && is_file($resolved) && (PHP_OS_FAMILY === 'Windows' || is_executable($resolved))) {
                    return $resolved;
                }
            }
        } catch (\Throwable) {
        }

        return null;
    }

    /**
     * Determine whether execution should use the direct Universal Multi-Provider API Runner
     * instead of the `agy` CLI binary. Strictly mutually exclusive (`provider_mode === 'api'` ONLY)!
     *
     * @return ?array{provider: string, api_key: string, base_url: string, model: string, label: string}
     */
    public function shouldUseUniversalApiRunner(?string $preferredModel = null): ?array
    {
        if (config('kantor.driver') === 'mock') {
            return null;
        }

        $aiSettings = app(AiModelSettingsService::class);
        $s = $aiSettings->get();
        if (($s['provider_mode'] ?? 'cli') !== 'api') {
            return null;
        }

        return $aiSettings->resolveApiProviderConfig($preferredModel);
    }

    /**
     * Execute a task using either Pool Akun Google CLI (`provider_mode === 'cli'`)
     * OR the single selected API Key provider (`provider_mode === 'api'`) — strictly mutually exclusive!
     */
    public function runTaskWithFailover(
        ProjectTask $task,
        string $prompt,
        string $workspacePath,
        int $stageProgress = 50
    ): TaskRun {
        $task->loadMissing(['project', 'employee']);
        $attemptedAccountIds = [];
        $lastRun = null;
        $attemptPrompt = $prompt;

        if (config('kantor.driver') !== 'mock') {
            $aiSettings = app(AiModelSettingsService::class);
            $s = $aiSettings->get();
            if (($s['provider_mode'] ?? 'cli') === 'api') {
                $directApiConfig = $aiSettings->resolveApiProviderConfig();
                if ($directApiConfig === null) {
                    throw new RuntimeException('Mode API Key sedang aktif, tetapi API Key atau Model provider belum dipilih/diverifikasi di menu Setup Akun.');
                }
                $anchorAccount = AiAccount::query()->orderBy('priority')->first()
                    ?? AiAccount::query()->create([
                        'name' => 'API Direct Mode',
                        'home_dir' => rtrim((string) config('kantor.accounts_base', storage_path('kantor-ai/accounts')), '/').'/api-mode',
                        'priority' => 99,
                        'status' => \App\Enums\AccountStatus::Active,
                    ]);

                return $this->executeSingleAttempt($task, $anchorAccount, $attemptPrompt, $workspacePath, $stageProgress, $directApiConfig);
            }
        }

        $requiresImageGeneration = self::taskRequiresImageGeneration($task);
        $requestedModel = config('kantor.driver') === 'mock'
            ? ''
            : trim((string) (app(AiModelSettingsService::class)->get()['model'] ?? config('kantor.agy_model', '')));
        $overrideModelForRun = null;
        $fallbackExhaustedTriggered = false;

        while (true) {
            $preferredModelFilter = $overrideModelForRun === null && $requestedModel !== '' ? $requestedModel : null;
            $account = $this->accountPool->acquireHealthyAccount($attemptedAccountIds, $requiresImageGeneration, $preferredModelFilter);

            if (! $account instanceof AiAccount && ! $fallbackExhaustedTriggered && $preferredModelFilter !== null) {
                $fallbackCandidate = $this->accountPool->acquireHealthyAccount([], $requiresImageGeneration, null);
                if ($fallbackCandidate instanceof AiAccount) {
                    $configuredFallback = trim((string) app(AiModelSettingsService::class)->fallbackModel());
                    $overrideModelForRun = ($configuredFallback !== '' && strcasecmp($configuredFallback, $requestedModel) !== 0)
                        ? $configuredFallback
                        : '';
                    $fallbackExhaustedTriggered = true;
                    $attemptedAccountIds = [];
                    $account = $fallbackCandidate;
                    $fallbackLabel = $overrideModelForRun !== '' ? $overrideModelForRun : 'model default akun CLI';
                    $this->writeLog(
                        task: $task,
                        run: $lastRun,
                        accountName: $account->name,
                        level: 'warning',
                        message: "Semua akun aktif di pool belum mendukung model {$requestedModel} -> beralih otomatis ke {$fallbackLabel} pada {$account->name}.",
                        progress: $stageProgress,
                    );
                }
            }

            if (! $account instanceof AiAccount) {
                $hasNonImageActive = $requiresImageGeneration && AiAccount::query()->availableFor(false)->exists();
                $noAccountMsg = $hasNonImageActive
                    ? 'Semua Akun Google CLI sedang cooldown kuota pembuat gambar (image-generator) — akun tetap aktif untuk tugas non-gambar (riset, naskah, coding, QA).'
                    : 'Semua Akun Google CLI sedang cooldown, nonaktif, atau perlu login OAuth ulang.';

                $this->writeLog(
                    task: $task,
                    run: $lastRun,
                    accountName: null,
                    level: 'error',
                    message: $noAccountMsg,
                    progress: $stageProgress,
                );

                throw new RuntimeException('Tidak ada Akun Pro sehat yang tersedia di pool.');
            }

            $attemptedAccountIds[] = $account->id;

            try {
                $run = $this->executeSingleAttempt($task, $account, $attemptPrompt, $workspacePath, $stageProgress, null, $overrideModelForRun);
            } finally {
                $this->accountPool->releaseAccountSlot($account);
            }
            $lastRun = $run;

            if ($run->status === RunStatus::Success) {
                $this->clearFailoverCheckpoint($task->id);

                return $run;
            }

            if ($run->status === RunStatus::Failed && $this->lastErrorWasUnsupportedModel) {
                $unsupportedModelName = $this->lastUnsupportedModel ?: $requestedModel;
                if ($unsupportedModelName !== '' && $overrideModelForRun === null) {
                    $this->accountPool->markModelUnsupported($account, $unsupportedModelName, 30);
                }
                $this->writeLog(
                    task: $task,
                    run: $run,
                    accountName: $account->name,
                    level: 'warning',
                    message: "{$account->name} belum mendukung model {$unsupportedModelName} -> langsung failover ke akun lain di pool (skip 30 menit untuk model ini).",
                    progress: $stageProgress,
                );

                continue;
            }

            if ($run->status === RunStatus::RateLimited) {
                $cooldownMinutes = $this->lastDetectedCooldownMinutes;
                if ($this->lastRateLimitWasImageOnly) {
                    $reason = $cooldownMinutes !== null
                        ? "Limit kuota image-generator terdeteksi (cooldown gambar ~{$cooldownMinutes} menit; kuota chat/coding tetap aktif)."
                        : 'Limit kuota image-generator terdeteksi (kuota chat/coding tetap aktif).';
                    $this->accountPool->markImageCooldown($account, $reason, $cooldownMinutes);
                    $this->writeLog(
                        task: $task,
                        run: $run,
                        accountName: $account->name,
                        level: 'warning',
                        message: "{$account->name} menyentuh batas kuota image-generator (tetap aktif untuk riset/naskah/coding) -> failover ke akun berikutnya.",
                        progress: $stageProgress,
                    );
                } else {
                    $reason = $cooldownMinutes !== null
                        ? "Limit kuota terdeteksi (cooldown ~{$cooldownMinutes} menit)."
                        : 'Limit kuota terdeteksi (HTTP 429 / RESOURCE_EXHAUSTED).';
                    $this->accountPool->markCooldown($account, $reason, $cooldownMinutes);
                    $this->writeLog(
                        task: $task,
                        run: $run,
                        accountName: $account->name,
                        level: 'warning',
                        message: "{$account->name} menyentuh batas kuota -> menyimpan checkpoint terakhir & failover ke akun berikutnya.",
                        progress: $stageProgress,
                    );
                }
                $attemptPrompt = $this->buildFailoverCheckpointPrompt($prompt, $task, $run, $account, $workspacePath, $reason);

                continue;
            }

            if ($run->status === RunStatus::AuthError) {
                $reason = $this->lastAuthErrorReason ?: 'Autentikasi OAuth diperlukan / token kedaluwarsa.';
                $this->accountPool->markAuthRequired($account, $this->lastAuthErrorReason ?: 'Autentikasi OAuth diperlukan. Jalankan login agy untuk akun ini.');
                $this->writeLog(
                    task: $task,
                    run: $run,
                    accountName: $account->name,
                    level: 'error',
                    message: "{$account->name}: {$reason} -> menyimpan checkpoint & beralih ke akun berikutnya.",
                    progress: $stageProgress,
                );
                $attemptPrompt = $this->buildFailoverCheckpointPrompt($prompt, $task, $run, $account, $workspacePath, $reason);

                continue;
            }

            if (
                $run->status === RunStatus::Failed
                && (
                    $this->lastErrorWasStreamStall
                    || (
                        (int) ($run->tokens_output ?? 0) === 0
                        && (bool) preg_match('/invalid model selection|Eligibility check failed|stream reading error|connection reset by peer|ETIMEDOUT|ECONNRESET/i', (string) ($task->fresh()?->output_summary ?? ''))
                    )
                )
            ) {
                $reason = $this->lastErrorWasStreamStall
                    ? 'Stream CLI terputus / macet di tengah tugas (error_message / idle stall).'
                    : 'Error model/jaringan stream pada CLI.';
                $this->writeLog(
                    task: $task,
                    run: $run,
                    accountName: $account->name,
                    level: 'warning',
                    message: "{$account->name} mengalami gangguan koneksi stream/model — menyimpan checkpoint & mencoba failover ke akun berikutnya.",
                    progress: $stageProgress,
                );
                $attemptPrompt = $this->buildFailoverCheckpointPrompt($prompt, $task, $run, $account, $workspacePath, $reason);

                continue;
            }

            return $run;
        }
    }

    /**
     * @param  ?array{provider: string, api_key: string, base_url: string, model: string, label: string}  $apiConfig
     */
    private function executeSingleAttempt(
        ProjectTask $task,
        AiAccount $account,
        string $prompt,
        string $workspacePath,
        int $stageProgress,
        ?array $apiConfig = null,
        ?string $overrideModel = null
    ): TaskRun {
        $logsDir = storage_path('kantor-ai/logs');
        if (! File::isDirectory($logsDir)) {
            File::makeDirectory($logsDir, 0755, true);
        }

        if (! File::isDirectory($workspacePath)) {
            File::makeDirectory($workspacePath, 0755, true);
        }

        $run = TaskRun::query()->create([
            'project_task_id' => $task->id,
            'ai_account_id' => $account->id,
            'conversation_id' => null,
            'status' => RunStatus::Running,
            'started_at' => now(),
        ]);

        $logPath = "{$logsDir}/run-{$run->id}.ndjson";
        $run->update(['log_path' => $logPath]);

        $runnerLabel = $apiConfig !== null ? "{$apiConfig['label']} ({$apiConfig['model']})" : $account->name;
        $this->writeLog(
            task: $task,
            run: $run,
            accountName: $runnerLabel,
            level: 'info',
            message: "Memulai {$task->title} menggunakan {$runnerLabel}.",
            progress: max(5, $stageProgress - 8),
        );

        if (config('kantor.driver') === 'mock') {
            return $this->runMockAttempt($task, $account, $run, $workspacePath, $stageProgress);
        }

        return $this->runCliAttempt($task, $account, $run, $prompt, $workspacePath, $logPath, $stageProgress, $overrideModel, 0, $apiConfig);
    }

    /**
     * @param  ?array{provider: string, api_key: string, base_url: string, model: string, label: string}  $apiConfig
     */
    private function runCliAttempt(
        ProjectTask $task,
        AiAccount $account,
        TaskRun $run,
        string $prompt,
        string $workspacePath,
        string $logPath,
        int $stageProgress,
        ?string $overrideModel = null,
        int $transientRetryAttempt = 0,
        ?array $apiConfig = null,
        bool $disableConversationResume = false
    ): TaskRun {
        $promptFile = null;
        $binary = $apiConfig !== null ? 'python3' : $this->detectAgyBinary();
        if ($binary === null) {
            $errorMsg = 'Binary `agy` CLI belum terpasang dan belum ada API Key aktif. Isi API Key di menu Setup Akun atau pasang CLI.';
            $run->update([
                'status' => RunStatus::Failed,
                'exit_code' => 127,
                'finished_at' => now(),
            ]);

            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'error',
                message: $errorMsg,
                progress: $stageProgress,
            );

            return $run;
        }

        if (! File::isDirectory($account->home_dir)) {
            File::makeDirectory($account->home_dir, 0755, true);
        }

        if ($apiConfig === null) {
            try {
                app(McpServerService::class)->syncAccount($account);
            } catch (Throwable) {
                // Non-fatal MCP sync guard
            }
        }

        $this->ensureGitWorkspace($workspacePath);

        $aiSettings = app(AiModelSettingsService::class)->get();
        $mode = $aiSettings['mode'] !== '' ? $aiSettings['mode'] : (string) config('kantor.agy_mode', 'auto');
        $model = trim((string) ($aiSettings['model'] ?? config('kantor.agy_model', '')));
        $timeout = max(60, (int) config('kantor.task_timeout_seconds', 5400));
        if (! app()->runningUnitTests() && ((int) ($task->project?->floor ?? 1) === 2 || PHP_OS_FAMILY === 'Windows')) {
            $timeout = max($timeout, 5400);
        }

        $childEnv = self::buildSanitizedChildEnv($account->home_dir);
        $resumedConversationId = null;

        if ($apiConfig !== null) {
            $promptFile = storage_path("kantor-ai/logs/prompt-run-{$run->id}.txt");
            File::ensureDirectoryExists(dirname($promptFile), 0755, true);
            File::put($promptFile, $prompt);
            $command = [
                app(AgyOAuthBridgeService::class)->detectPythonBinary(),
                storage_path('kantor-ai/tools/universal_agent_runner.py'),
                '--provider',
                $apiConfig['provider'],
                '--base-url',
                $apiConfig['base_url'],
                '--model',
                $apiConfig['model'],
                '--workspace',
                $workspacePath,
                '--prompt-file',
                $promptFile,
            ];
            $childEnv['KANTOR_UNIVERSAL_API_KEY'] = $apiConfig['api_key'];
            $cliPrompt = '';
        } else {
            if (! $disableConversationResume && $transientRetryAttempt === 0) {
                $resumedConversationId = $this->findResumableConversationId($task, $account, $run->id);
            }

            $command = [$binary];
            if ($resumedConversationId !== null) {
                $cliPrompt = "LANJUTKAN TEPAT DARI TITIK TERAKHIR TANPA MENGULANG PEKERJAAN YANG SUDAH SELESAI!\n"
                    ."- JANGAN membaca ulang berkas atau mengulang generate suara/aset yang sudah beres di langkah sebelumnya.\n"
                    ."- Jika sebelumnya terputus saat menulis file kode/animasi besar (mis. `docs/Scene3D.html`, `docs/Scene2D.html`, atau modul besar), tulis kerangka modular ringkas terlebih dahulu (`<= 280` baris) menggunakan `write_file`, lalu lengkapi bagian detailnya bertahap memakai `edit_file` agar setiap langkah tersimpan cepat ke disk!\n"
                    .'- Selesaikan seluruh sisa langkah, render/build, dan verifikasi mandiri sekarang.';
                $command[] = '--resume';
                $command[] = $resumedConversationId;
            } else {
                $cliPrompt = $prompt;
            }

            $command[] = '--output-format';
            $command[] = 'stream-json';
            $command[] = '--mode';
            $command[] = $mode;

            if ((bool) config('kantor.agy_skip_permissions', true)) {
                $command[] = '--dangerously-skip-permissions';
            }

            $effectiveModel = $overrideModel !== null ? $overrideModel : $model;
            if ($effectiveModel !== '') {
                $command[] = '--model';
                $command[] = $effectiveModel;
            }

            $command[] = "-p={$cliPrompt}";
        }

        $procSpec = self::prepareCliProcessSpec($command, $workspacePath, $cliPrompt);

        $process = new Process(
            command: $procSpec['command'],
            cwd: $workspacePath,
            env: $childEnv,
            input: $procSpec['input'],
            timeout: $timeout,
        );

        $buffer = '';
        $combinedErrors = '';
        $lastAssistantText = '';
        $tokensIn = 0;
        $tokensOut = 0;
        $conversationId = null;
        /** @var array<int, string> $deniedActions */
        $deniedActions = [];

        $this->lastDetectedCooldownMinutes = null;
        $this->lastErrorWasUnsupportedModel = false;
        $this->lastUnsupportedModel = null;
        $this->lastErrorWasStreamStall = false;
        $timedOut = false;
        $idleTimedOut = false;
        $streamStalledOnError = false;
        $quotaDetectedMidStream = false;
        $authDetectedMidStream = false;
        $idleTimeout = max(2, (int) config('kantor.idle_timeout_seconds', 1200));
        $runStartedAt = time();
        $lastOutputAt = $runStartedAt;
        $lastActiveSignalAt = $runStartedAt;
        $lastTerminalErrorAt = null;
        $lastHeartbeatTickAt = $runStartedAt;
        /** @var ?TaskLog $heartbeatLog */
        $heartbeatLog = null;
        $stoppedByUser = false;
        $resultReceivedAt = null;
        $resultStatus = '';
        $forceExitedAfterResult = false;
        $pidFile = self::pidFilePath($task->project_id);
        File::ensureDirectoryExists(dirname($pidFile));

        if ($resumedConversationId !== null) {
            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'info',
                message: 'Melanjutkan langsung dari sesi terakhir tanpa mengulang pekerjaan yang sudah beres.',
                progress: $stageProgress,
            );
        }

        $consumeStdout = function (string $chunk) use ($task, $account, $run, $logPath, $stageProgress, &$buffer, &$combinedErrors, &$lastAssistantText, &$tokensIn, &$tokensOut, &$conversationId, &$deniedActions, &$lastOutputAt, &$lastActiveSignalAt, &$lastTerminalErrorAt, &$heartbeatLog, &$resultReceivedAt, &$resultStatus): void {
            if ($chunk === '') {
                return;
            }

            $nowTs = time();
            $lastOutputAt = $nowTs;
            $lastActiveSignalAt = $nowTs;
            if ($heartbeatLog instanceof TaskLog) {
                try {
                    $heartbeatLog->delete();
                } catch (Throwable) {
                }
                $heartbeatLog = null;
            }
            File::append($logPath, $chunk);
            $buffer .= $chunk;

            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);

                if ($line === '') {
                    continue;
                }

                $decoded = json_decode($line, true);
                if (! is_array($decoded)) {
                    $combinedErrors .= $line."\n";

                    continue;
                }

                $evName = (string) ($decoded['event'] ?? '');
                $stepUp = is_array($decoded['step_update'] ?? null) ? $decoded['step_update'] : [];
                $stType = (string) ($stepUp['step_type'] ?? '');
                $stState = (string) ($stepUp['state'] ?? '');

                if ($evName === 'result') {
                    $resultReceivedAt ??= time();
                    $resultStatus = strtoupper((string) ($decoded['result']['status'] ?? ''));
                    $lastTerminalErrorAt = null;
                } elseif ($stType === 'error_message' || ($stType === 'agent_response' && $stState === 'ERROR')) {
                    $lastTerminalErrorAt = time();
                } elseif (
                    in_array($stType, ['tool', 'subagent'], true) && $stState === 'ACTIVE'
                    || ($stType === 'agent_response' && ($stState === 'DONE' || ! empty($stepUp['text_delta'])))
                ) {
                    $lastTerminalErrorAt = null;
                }

                $this->handleNdjsonEvent(
                    decoded: $decoded,
                    task: $task,
                    account: $account,
                    run: $run,
                    stageProgress: $stageProgress,
                    conversationId: $conversationId,
                    lastAssistantText: $lastAssistantText,
                    tokensIn: $tokensIn,
                    tokensOut: $tokensOut,
                    combinedErrors: $combinedErrors,
                    deniedActions: $deniedActions,
                );
            }
        };

        $consumeStderr = function (string $chunk) use ($logPath, &$combinedErrors, &$lastOutputAt): void {
            if ($chunk === '') {
                return;
            }

            $lastOutputAt = time();
            File::append($logPath, $chunk);
            $combinedErrors .= $chunk;
        };

        try {
            $process->start();
            $pid = $process->getPid();
            if (is_int($pid) && $pid > 0) {
                @file_put_contents($pidFile, (string) $pid);
            }

            while ($process->isRunning()) {
                $consumeStdout($process->getIncrementalOutput());
                $consumeStderr($process->getIncrementalErrorOutput());

                if ($this->isRateLimited($combinedErrors)) {
                    $quotaDetectedMidStream = true;
                    if (is_int($pid) && $pid > 0) {
                        self::terminateProcessTree($pid);
                    }
                    $process->stop(1);
                    break;
                }

                if ($this->isAuthRequired($combinedErrors)) {
                    $authDetectedMidStream = true;
                    if (is_int($pid) && $pid > 0) {
                        self::terminateProcessTree($pid);
                    }
                    $process->stop(1);
                    break;
                }

                if (self::isStopRequested($task->project_id)) {
                    $stoppedByUser = true;
                    if (is_int($pid) && $pid > 0) {
                        self::terminateProcessTree($pid);
                    }
                    $process->stop(1);
                    break;
                }

                $nowLoop = time();
                $silentSeconds = $nowLoop - $lastOutputAt;
                if ($idleTimeout >= 60 && $silentSeconds >= 18 && ($nowLoop - $lastHeartbeatTickAt) >= 18) {
                    $lastHeartbeatTickAt = $nowLoop;
                    if (is_int($pid) && $pid > 0 && $this->hasLiveProcessOrDiskActivity($pid, $account->home_dir, $workspacePath, $lastActiveSignalAt)) {
                        $lastActiveSignalAt = $nowLoop;
                    }
                    $mins = intdiv($silentSeconds, 60);
                    $secs = $silentSeconds % 60;
                    $durLabel = $mins > 0 ? "{$mins}m {$secs}d" : "{$secs} detik";
                    $hbMsg = "Sedang menyusun kode & memproses langkah ini secara mendalam ({$durLabel} berjalan)...";
                    $renderProgFile = rtrim($workspacePath, '\\/').DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'videos'.DIRECTORY_SEPARATOR.'.kantor-render-progress.json';
                    if (is_file($renderProgFile) && @filemtime($renderProgFile) >= ($nowLoop - 120)) {
                        $rp = json_decode((string) @file_get_contents($renderProgFile), true);
                        if (is_array($rp) && isset($rp['pct'], $rp['done_frames'], $rp['total_frames'])) {
                            $hbMsg = "Merender frame video: {$rp['pct']}% ({$rp['done_frames']}/{$rp['total_frames']} frame) • {$durLabel} berjalan...";
                            $lastActiveSignalAt = $nowLoop;
                        }
                    }
                    try {
                        if ($heartbeatLog instanceof TaskLog) {
                            $heartbeatLog->forceFill([
                                'message' => $hbMsg,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ])->save();
                        } else {
                            $heartbeatLog = TaskLog::query()->create([
                                'project_id' => $task->project_id,
                                'project_task_id' => $task->id,
                                'task_run_id' => $run->id,
                                'employee_slug' => $task->employee?->slug ?? 'system',
                                'employee_name' => $task->employee?->name ?? 'Sistem',
                                'role_title' => $task->employee?->title ?? 'AI Specialist',
                                'account_name' => $apiConfig !== null ? "{$apiConfig['label']} ({$apiConfig['model']})" : $account->name,
                                'level' => 'info',
                                'progress' => $stageProgress,
                                'message' => $hbMsg,
                            ]);
                        }
                        $task->update(['output_summary' => $hbMsg]);
                    } catch (Throwable) {
                    }
                }

                $errorStallLimit = $idleTimeout >= 60 ? 45 : max(2, $idleTimeout);
                if ($lastTerminalErrorAt !== null && ($nowLoop - $lastTerminalErrorAt) >= $errorStallLimit) {
                    $childBusy = is_int($pid) && $pid > 0 && $this->hasLiveProcessOrDiskActivity($pid, $account->home_dir, $workspacePath, $lastTerminalErrorAt);
                    if (! $childBusy) {
                        $idleTimedOut = true;
                        $streamStalledOnError = true;
                        $this->lastErrorWasStreamStall = true;
                        if (is_int($pid) && $pid > 0) {
                            self::terminateProcessTree($pid);
                        }
                        $process->stop(1);
                        break;
                    }
                }

                if (($nowLoop - $lastActiveSignalAt) >= $idleTimeout) {
                    $idleTimedOut = true;
                    $this->lastErrorWasStreamStall = true;
                    if (is_int($pid) && $pid > 0) {
                        self::terminateProcessTree($pid);
                    }
                    $process->stop(1);
                    break;
                }

                if ($resultReceivedAt !== null && ($nowLoop - $resultReceivedAt) >= 1) {
                    $forceExitedAfterResult = $resultStatus === 'SUCCESS'
                        || ($tokensOut > 0 && trim($lastAssistantText) !== '' && ! $this->isRateLimited($combinedErrors) && ! $this->isAuthRequired($combinedErrors));
                    if (is_int($pid) && $pid > 0) {
                        self::terminateProcessTree($pid);
                    }
                    $process->stop(1);
                    break;
                }

                try {
                    $process->checkTimeout();
                } catch (ProcessTimedOutException) {
                    $timedOut = true;
                    if (is_int($pid) && $pid > 0) {
                        self::terminateProcessTree($pid);
                    }
                    break;
                }

                usleep(120000);
            }

            if (! $idleTimedOut && ! $stoppedByUser) {
                $consumeStdout($process->getIncrementalOutput());
                $consumeStderr($process->getIncrementalErrorOutput());
            } else {
                $remOut = $process->getIncrementalOutput();
                $remErr = $process->getIncrementalErrorOutput();
                if ($remOut !== '') {
                    File::append($logPath, $remOut);
                }
                if ($remErr !== '') {
                    File::append($logPath, $remErr);
                }
            }
        } catch (ProcessTimedOutException) {
            $timedOut = true;
        } finally {
            if ($heartbeatLog instanceof TaskLog) {
                try {
                    $heartbeatLog->delete();
                } catch (Throwable) {
                }
            }
            @unlink($pidFile);
            if ($promptFile !== null) {
                @unlink($promptFile);
            }
        }

        // If `--resume <conversation_id>` failed immediately without producing tokens, seamlessly fallback to fresh `-p`
        if ($resumedConversationId !== null && ! $process->isSuccessful() && ! $forceExitedAfterResult && ! $stoppedByUser && $tokensOut === 0) {
            return $this->runCliAttempt(
                task: $task,
                account: $account,
                run: $run,
                prompt: $prompt,
                workspacePath: $workspacePath,
                logPath: $logPath,
                stageProgress: $stageProgress,
                overrideModel: $overrideModel,
                transientRetryAttempt: $transientRetryAttempt,
                apiConfig: $apiConfig,
                disableConversationResume: true,
            );
        }

        if ($stoppedByUser || self::isStopRequested($task->project_id)) {
            $ownerLabel = app(BrandSettingsService::class)->get()['owner_name'] ?? 'Admin';
            $stopMsg = "Pekerjaan dihentikan oleh {$ownerLabel}.";
            $run->update([
                'status' => RunStatus::Failed,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode() ?? 130,
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            $task->update(['output_summary' => $stopMsg]);

            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'warning',
                message: $stopMsg,
                progress: $stageProgress,
            );

            return $run;
        }

        if (($timedOut || $idleTimedOut) && ! $quotaDetectedMidStream && ! $authDetectedMidStream && ! $this->isRateLimited($combinedErrors) && ! $this->isAuthRequired($combinedErrors)) {
            $timeoutMsg = $streamStalledOnError
                ? 'Stream CLI berhenti pada error_message selama 45 detik — beralih otomatis ke akun berikutnya.'
                : ($idleTimedOut
                    ? "Proses macet tanpa aktivitas baru selama {$idleTimeout} detik (kemungkinan perintah terminal/test hang). Klik Lanjutkan untuk mengulang."
                    : "Batas waktu eksekusi ({$timeout} detik) terlewati sebelum selesai.");
            $run->update([
                'status' => RunStatus::Failed,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode() ?? 124,
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            $task->update(['output_summary' => $timeoutMsg]);

            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'error',
                message: $timeoutMsg,
                progress: $stageProgress,
            );

            return $run;
        }

        // Only match rate-limit/auth errors against CLI/protocol errors ($combinedErrors),
        // NEVER against normal assistant markdown prose when agy succeeded with generated output!
        $this->lastDetectedCooldownMinutes = null;
        $this->lastRateLimitWasImageOnly = false;
        $this->lastAuthErrorReason = null;

        $subagentQuotaBlocked = $this->isSubagentQuotaBlocked($lastAssistantText, $task, $workspacePath, $runStartedAt);
        $completedCleanly = ! $quotaDetectedMidStream
            && ! $subagentQuotaBlocked
            && ! $authDetectedMidStream
            && ($process->isSuccessful() || $forceExitedAfterResult)
            && ($tokensOut > 0 || trim($lastAssistantText) !== '');
        $errorSurface = $completedCleanly ? $combinedErrors : ($combinedErrors."\n".$lastAssistantText);

        if ($quotaDetectedMidStream || $subagentQuotaBlocked || $this->isRateLimited($errorSurface)) {
            $this->lastDetectedCooldownMinutes = self::parseCooldownMinutes($errorSurface);
            $this->lastRateLimitWasImageOnly = $subagentQuotaBlocked
                && ! $quotaDetectedMidStream
                && ! $this->isRateLimited($combinedErrors);
            $run->update([
                'status' => RunStatus::RateLimited,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode(),
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            return $run;
        }

        if ($authDetectedMidStream || $this->isAuthRequired($errorSurface)) {
            if (preg_match('/disabled in this account|violation of Terms of Service|PERMISSION_DENIED.*403/i', $errorSurface) === 1) {
                $this->lastAuthErrorReason = 'Akun dinonaktifkan Google (403 Terms of Service) — ajukan banding di antigravity.google.com/appeal atau nonaktifkan akun ini.';
            }
            $run->update([
                'status' => RunStatus::AuthError,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode(),
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            return $run;
        }

        if (! $process->isSuccessful() && ! $forceExitedAfterResult) {
            $rawErr = trim($combinedErrors ?: $process->getErrorOutput() ?: 'Proses agy keluar dengan error.');
            $isUnsupportedModel = $tokensOut === 0 && $this->isUnsupportedModelError($rawErr);

            if ($isUnsupportedModel) {
                $this->lastErrorWasUnsupportedModel = true;
                $this->lastUnsupportedModel = ($overrideModel !== null && $overrideModel !== '') ? $overrideModel : $model;
                $errSnippet = self::sanitizeErrorMessage($rawErr);
                $run->update([
                    'status' => RunStatus::Failed,
                    'conversation_id' => $conversationId,
                    'exit_code' => $process->getExitCode(),
                    'tokens_input' => $tokensIn,
                    'tokens_output' => $tokensOut,
                    'finished_at' => now(),
                ]);
                $task->update(['output_summary' => "Model tidak didukung di {$account->name}: {$errSnippet}"]);

                return $run;
            }

            $isTransientModelOrNet = $tokensOut === 0 && (bool) preg_match(
                '/Eligibility check failed|network issue connecting|stream reading error|connection reset by peer|ECONNRESET|ECONNABORTED|ETIMEDOUT|ENOTFOUND|EAI_AGAIN|socket hang up|fetch failed|503 Service|GOAWAY/i',
                $rawErr
            );

            if ($isTransientModelOrNet && $transientRetryAttempt < 2) {
                $this->writeLog(
                    task: $task,
                    run: $run,
                    accountName: $account->name,
                    level: 'warning',
                    message: 'Gangguan startup/jaringan sementara pada CLI -> mencoba ulang otomatis dalam 3 detik...',
                    progress: $stageProgress,
                );
                sleep(3);

                return $this->runCliAttempt(
                    task: $task,
                    account: $account,
                    run: $run,
                    prompt: $prompt,
                    workspacePath: $workspacePath,
                    logPath: $logPath,
                    stageProgress: $stageProgress,
                    overrideModel: $overrideModel,
                    transientRetryAttempt: $transientRetryAttempt + 1,
                    apiConfig: $apiConfig,
                );
            }

            $errSnippet = self::sanitizeErrorMessage($rawErr);
            $run->update([
                'status' => RunStatus::Failed,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode(),
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            $task->update(['output_summary' => "Gagal: {$errSnippet}"]);

            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'error',
                message: "Eksekusi gagal (exit {$process->getExitCode()}): {$errSnippet}",
                progress: $stageProgress,
            );

            return $run;
        }

        $cliBlockedWithoutOutput = trim($lastAssistantText) === '' && (
            $deniedActions !== []
            || stripos($combinedErrors, 'no output produced') !== false
            || stripos($combinedErrors, 'auto-denied') !== false
            || $tokensOut === 0
        );

        if ($cliBlockedWithoutOutput) {
            $blockedList = $deniedActions !== [] ? ' ('.implode(', ', array_values(array_unique($deniedActions))).')' : '';
            $blockedMsg = "CLI menghentikan eksekusi tanpa output akhir{$blockedList}. Pekerjaan {$task->employee?->name} belum selesai dan harus diulang/diperbaiki.";

            $run->update([
                'status' => RunStatus::Failed,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode() ?? 1,
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            $task->update(['output_summary' => $blockedMsg]);

            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'error',
                message: $blockedMsg,
                progress: $stageProgress,
            );

            return $run;
        }

        $incompleteSubagentStop = (bool) preg_match(
            '/waiting\s+for\s+(?:the\s+)?[`"\']?image[- ]?generator[`"\']?\s+subagents?|terblokir\s+oleh\s+kuota\s+layanan\s+[`"\']?generate_image/i',
            $lastAssistantText
        );

        if ($incompleteSubagentStop) {
            $incompleteMsg = 'Belum selesai — proses berhenti sambil menunggu subagent gambar atau terkena limit generate_image.';

            $run->update([
                'status' => RunStatus::Failed,
                'conversation_id' => $conversationId,
                'exit_code' => $process->getExitCode() ?? 1,
                'tokens_input' => $tokensIn,
                'tokens_output' => $tokensOut,
                'finished_at' => now(),
            ]);

            $task->update(['output_summary' => $incompleteMsg]);

            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'warning',
                message: $incompleteMsg,
                progress: $stageProgress,
            );

            return $run;
        }

        $run->update([
            'status' => RunStatus::Success,
            'conversation_id' => $conversationId,
            'exit_code' => 0,
            'tokens_input' => $tokensIn,
            'tokens_output' => $tokensOut,
            'finished_at' => now(),
        ]);

        $this->accountPool->recordSuccess($account, $tokensIn, $tokensOut);

        $summary = trim($lastAssistantText) !== ''
            ? Str::limit(preg_replace('/\s+/', ' ', $lastAssistantText) ?? '', 260)
            : "Selesai dieksekusi oleh {$task->employee?->name}.";

        $task->update(['output_summary' => $summary]);

        $this->writeLog(
            task: $task,
            run: $run,
            accountName: $account->name,
            level: 'success',
            message: "Selesai: {$summary}",
            progress: min(98, $stageProgress + 10),
        );

        return $run;
    }

    private function findResumableConversationId(ProjectTask $task, AiAccount $account, int $excludeRunId): ?string
    {
        $prevRun = TaskRun::query()
            ->where('project_task_id', $task->id)
            ->where('id', '!=', $excludeRunId)
            ->where('ai_account_id', $account->id)
            ->whereNotNull('conversation_id')
            ->where('conversation_id', '!=', '')
            ->where('tokens_output', '>', 0)
            ->where('status', RunStatus::Failed->value)
            ->latest('id')
            ->first();

        if (! $prevRun instanceof TaskRun) {
            return null;
        }

        $convId = trim((string) $prevRun->conversation_id);
        if ($convId === '' || ! preg_match('/^[a-zA-Z0-9_-]{8,80}$/', $convId)) {
            return null;
        }

        $convDir = rtrim((string) $account->home_dir, '/').'/.gemini/antigravity-cli/conversations';
        if (! File::isDirectory($convDir)) {
            return null;
        }

        // Verify the conversation file actually exists in this account's CLI brain/conversations store
        $matches = glob("{$convDir}/*{$convId}*") ?: [];

        return $matches !== [] ? $convId : null;
    }

    private function hasLiveProcessOrDiskActivity(int $rootPid, string $homeDir, string $workspacePath, int $sinceTs): bool
    {
        // 1. Check if workspace docs/videos or CLI conversation store had an actual disk write after $sinceTs
        $docsDir = rtrim($workspacePath, '/').'/docs';
        if (is_dir($docsDir) && @filemtime($docsDir) > $sinceTs) {
            return true;
        }
        $videosDir = rtrim($workspacePath, '/').'/public/videos';
        if (is_dir($videosDir) && @filemtime($videosDir) > $sinceTs) {
            return true;
        }
        $convDir = rtrim($homeDir, '/').'/.gemini/antigravity-cli/conversations';
        if (is_dir($convDir) && @filemtime($convDir) > $sinceTs) {
            return true;
        }

        // 2. Inspect descendant worker processes ONLY (exclude root `agy` idle ~0.4% & MCP idle servers)
        if (PHP_OS_FAMILY === 'Windows') {
            $tmpBase = rtrim(sys_get_temp_dir(), '\\/');
            foreach (glob($tmpBase.DIRECTORY_SEPARATOR.'kantor-html-shards-*') ?: [] as $shardDir) {
                if (@filemtime($shardDir) > $sinceTs) {
                    return true;
                }
            }
            try {
                $probeSrc = implode("\n", [
                    'import ctypes, ctypes.wintypes as w, sys',
                    'root = int(sys.argv[2])',
                    'K32 = ctypes.windll.kernel32',
                    'class PE32(ctypes.Structure):',
                    '    _fields_ = [("dwSize",w.DWORD),("cntUsage",w.DWORD),("th32ProcessID",w.DWORD),("th32DefaultHeapID",ctypes.c_size_t),("th32ModuleID",w.DWORD),("cntThreads",w.DWORD),("th32ParentProcessID",w.DWORD),("pcPriClassBase",w.LONG),("dwFlags",w.DWORD),("szExeFile",w.WCHAR*260)]',
                    'snap = K32.CreateToolhelp32Snapshot(0x00000002, 0)',
                    'pe = PE32(); pe.dwSize = ctypes.sizeof(PE32)',
                    'children, names = {}, {}',
                    'if K32.Process32FirstW(snap, ctypes.byref(pe)):',
                    '    while True:',
                    '        children.setdefault(pe.th32ParentProcessID, []).append(pe.th32ProcessID)',
                    '        names[pe.th32ProcessID] = pe.szExeFile.lower()',
                    '        if not K32.Process32NextW(snap, ctypes.byref(pe)): break',
                    'K32.CloseHandle(snap)',
                    'q, seen, active = [root], set(), False',
                    'while q:',
                    '    cur = q.pop(0)',
                    '    for ch in children.get(cur, []):',
                    '        if ch in seen: continue',
                    '        seen.add(ch); q.append(ch)',
                    '        if any(k in names.get(ch, "") for k in ("ffmpeg", "chrome", "msedge", "node", "remotion")): active = True',
                    'sys.exit(0 if active else 1)',
                ]);
                $pyProbe = new Process([
                    app(AgyOAuthBridgeService::class)->detectPythonBinary(),
                    '-c',
                    'import base64,sys; exec(compile(base64.b64decode(sys.argv[1]),"<probe>","exec"))',
                    base64_encode($probeSrc),
                    (string) $rootPid,
                ]);
                $pyProbe->setTimeout(3);
                $pyProbe->run();

                return $pyProbe->isSuccessful();
            } catch (\Throwable) {
                return false;
            }
        }

        $pids = self::collectDescendantPids($rootPid);
        $pidList = implode(',', array_unique(array_filter($pids, fn (int $p): bool => $p > 0)));
        if ($pidList === '') {
            return false;
        }

        $psOut = @shell_exec('ps -o pcpu=,args= -p '.escapeshellarg($pidList).' 2>/dev/null');
        if (is_string($psOut)) {
            foreach (preg_split('/\r?\n/', trim($psOut)) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || ! preg_match('/^(\d+(?:\.\d+)?)\s+(.*)$/', $line, $m)) {
                    continue;
                }
                $cpu = (float) $m[1];
                $cmd = $m[2];
                if (str_contains($cmd, 'experimental:mcp') || str_contains($cmd, 'mcp-server.mjs')) {
                    continue;
                }
                if ($cpu >= 2.0) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<int, int>
     */
    public static function collectDescendantPids(int $parentPid): array
    {
        if ($parentPid <= 0) {
            return [];
        }

        $found = [];
        $queue = [$parentPid];
        $guard = 0;

        while ($queue !== [] && $guard < 50) {
            $guard++;
            $cur = array_shift($queue);
            $out = @shell_exec('pgrep -P '.((int) $cur).' 2>/dev/null');
            if (! is_string($out) || trim($out) === '') {
                continue;
            }
            foreach (preg_split('/\s+/', trim($out)) ?: [] as $rawChild) {
                $childPid = (int) $rawChild;
                if ($childPid > 0 && ! in_array($childPid, $found, true)) {
                    $found[] = $childPid;
                    $queue[] = $childPid;
                }
            }
        }

        return $found;
    }

    public static function terminateProcessTree(int $rootPid): void
    {
        if ($rootPid <= 0) {
            return;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            try {
                $proc = new Process(['taskkill', '/PID', (string) $rootPid, '/T', '/F']);
                $proc->setTimeout(4);
                $proc->run();
            } catch (\Throwable) {
            }

            return;
        }

        if (! function_exists('posix_kill')) {
            return;
        }

        $descendants = array_reverse(self::collectDescendantPids($rootPid));
        foreach ($descendants as $childPid) {
            @posix_kill($childPid, 15);
        }
        usleep(150000);
        foreach ($descendants as $childPid) {
            @posix_kill($childPid, 9);
        }
    }

    /**
     * Parse both Antigravity CLI v1.5+ (`step_update` / `result`) and legacy NDJSON lines.
     *
     * @param  array<string, mixed>  $decoded
     * @param  array<int, string>  $deniedActions
     */
    public function handleNdjsonEvent(
        array $decoded,
        ProjectTask $task,
        AiAccount $account,
        TaskRun $run,
        int $stageProgress,
        ?string &$conversationId,
        string &$lastAssistantText,
        int &$tokensIn,
        int &$tokensOut,
        string &$combinedErrors = '',
        array &$deniedActions = []
    ): void {
        $eventName = (string) ($decoded['event'] ?? '');
        $stepUpdate = is_array($decoded['step_update'] ?? null) ? $decoded['step_update'] : null;
        $resultPayload = is_array($decoded['result'] ?? null) ? $decoded['result'] : null;

        if ($conversationId === null) {
            $cid = $decoded['conversation_id']
                ?? $decoded['session_id']
                ?? $stepUpdate['conversation_id'] ?? $resultPayload['conversation_id']
                ?? null;

            if (is_string($cid) && $cid !== '') {
                $conversationId = $cid;
                $run->update(['conversation_id' => $cid]);
            }
        }

        // Antigravity CLI v1.5+ `result` event carries authoritative total usage + final response
        if ($eventName === 'result' && $resultPayload !== null) {
            $resUsage = is_array($resultPayload['usage'] ?? null)
                ? $resultPayload['usage']
                : (is_array($decoded['usage'] ?? null) ? $decoded['usage'] : []);
            $tokensIn = max($tokensIn, (int) ($resUsage['input_tokens'] ?? 0));
            $tokensOut = max($tokensOut, (int) ($resUsage['output_tokens'] ?? 0));

            if (isset($resultPayload['response']) && is_string($resultPayload['response']) && trim($resultPayload['response']) !== '') {
                $lastAssistantText = trim($resultPayload['response']);
            }

            if (is_array($resultPayload['denied_actions'] ?? null)) {
                foreach ($resultPayload['denied_actions'] as $denied) {
                    if (is_array($denied)) {
                        $label = trim((string) ($denied['display_name'] ?? $denied['action'] ?? ''));
                        if ($label !== '') {
                            $deniedActions[] = $label;
                        }
                    }
                }
            }

            if (isset($resultPayload['error']) && is_string($resultPayload['error']) && trim($resultPayload['error']) !== '') {
                $errText = trim($resultPayload['error']);
                $combinedErrors .= $errText."\n";
                if (! (self::isStopRequested($task->project_id) && strtolower($errText) === 'interrupted')) {
                    $this->writeLog(
                        task: $task,
                        run: $run,
                        accountName: $account->name,
                        level: 'error',
                        message: self::sanitizeErrorMessage($errText),
                        progress: $stageProgress,
                    );
                }
            }

            return;
        }

        // Antigravity CLI v1.5+ `step_update` event
        if ($eventName === 'step_update' && $stepUpdate !== null) {
            $stepUsage = is_array($stepUpdate['usage'] ?? null) ? $stepUpdate['usage'] : null;
            if ($stepUsage !== null) {
                $tokensIn += (int) ($stepUsage['input_tokens'] ?? 0);
                $tokensOut += (int) ($stepUsage['output_tokens'] ?? 0);
            }

            $stepType = (string) ($stepUpdate['step_type'] ?? '');
            $state = (string) ($stepUpdate['state'] ?? '');

            if ($stepType === 'tool' && $state === 'ACTIVE') {
                $toolInfo = is_array($stepUpdate['tool_info'] ?? null) ? $stepUpdate['tool_info'] : [];
                $toolName = (string) ($stepUpdate['tool_name'] ?? $toolInfo['name'] ?? 'tool');
                $params = is_array($toolInfo['parameters'] ?? null) ? $toolInfo['parameters'] : [];

                $this->recordToolUseLog(
                    toolName: $toolName,
                    args: $params,
                    task: $task,
                    account: $account,
                    run: $run,
                    stageProgress: $stageProgress,
                );
            } elseif ($stepType === 'error_message' || ($stepType === 'agent_response' && $state === 'ERROR')) {
                $alreadyWarned = str_contains($combinedErrors, 'agent_response ERROR');
                $combinedErrors .= "stream reading error / agent_response ERROR\n";
                $retryMsg = $stepType === 'error_message'
                    ? 'Stream CLI menerima error_message — memantau pemulihan singkat sebelum failover...'
                    : 'Koneksi stream AI sedang menyambung ulang otomatis...';
                $task->update(['output_summary' => $retryMsg]);
                if (! $alreadyWarned) {
                    $this->writeLog(
                        task: $task,
                        run: $run,
                        accountName: $account->name,
                        level: 'info',
                        message: $retryMsg,
                        progress: $stageProgress,
                    );
                }
            } elseif ($stepType === 'agent_response' && isset($stepUpdate['text_delta']) && is_string($stepUpdate['text_delta'])) {
                $lastAssistantText .= $stepUpdate['text_delta'];
            }

            return;
        }

        $usage = $decoded['usage'] ?? $decoded['stats'] ?? null;
        if (is_array($usage)) {
            $tokensIn = max($tokensIn, (int) ($usage['input_tokens'] ?? $usage['prompt_tokens'] ?? 0));
            $tokensOut = max($tokensOut, (int) ($usage['output_tokens'] ?? $usage['completion_tokens'] ?? 0));
        }

        if (isset($decoded['error']) && is_string($decoded['error']) && trim($decoded['error']) !== '') {
            $combinedErrors .= trim($decoded['error'])."\n";
            $this->writeLog(
                task: $task,
                run: $run,
                accountName: $account->name,
                level: 'error',
                message: Str::limit(trim($decoded['error']), 260),
                progress: $stageProgress,
            );
        }

        $toolName = $decoded['tool_name'] ?? $decoded['tool'] ?? $decoded['name'] ?? null;
        $args = $decoded['parameters'] ?? $decoded['arguments'] ?? $decoded['input'] ?? $decoded['args'] ?? [];
        if (is_string($toolName) && $toolName !== '') {
            $this->recordToolUseLog(
                toolName: $toolName,
                args: is_array($args) ? $args : [],
                task: $task,
                account: $account,
                run: $run,
                stageProgress: $stageProgress,
            );

            return;
        }

        $contentBlocks = $decoded['message']['content'] ?? $decoded['content'] ?? null;
        if (is_array($contentBlocks)) {
            foreach ($contentBlocks as $block) {
                if (! is_array($block)) {
                    continue;
                }
                $blockType = $block['type'] ?? '';
                if (in_array($blockType, ['tool_use', 'tool_call'], true)) {
                    $bName = (string) ($block['name'] ?? $block['tool_name'] ?? 'tool');
                    $bArgs = $block['input'] ?? $block['parameters'] ?? $block['arguments'] ?? [];
                    $this->recordToolUseLog(
                        toolName: $bName,
                        args: is_array($bArgs) ? $bArgs : [],
                        task: $task,
                        account: $account,
                        run: $run,
                        stageProgress: $stageProgress,
                    );
                } elseif (isset($block['text']) && is_string($block['text']) && trim($block['text']) !== '') {
                    $lastAssistantText = trim($block['text']);
                }
            }

            return;
        }

        $text = $decoded['result'] ?? $decoded['text'] ?? $decoded['content'] ?? $decoded['message'] ?? null;
        if (is_string($text) && trim($text) !== '') {
            $lastAssistantText = trim($text);
        }
    }

    /**
     * Format a human-readable Indonesian progress step and extract clean workspace file reference.
     *
     * @param  array<string, mixed>  $args
     * @return array{work_state: 'active'|'done'|'error', level: 'info'|'success'|'error', message: string, file_ref: ?string, summary: string}
     */
    public static function describeToolStep(
        string $toolName,
        array $args,
        string $state = 'ACTIVE',
        string $workspacePath = '',
        ?float $durationSeconds = null
    ): array {
        $normalizedState = strtoupper(trim($state));
        $workState = match ($normalizedState) {
            'DONE', 'COMPLETED', 'SUCCESS' => 'done',
            'ERROR', 'FAILED', 'CANCELLED' => 'error',
            default => 'active',
        };
        $level = match ($workState) {
            'done' => 'success',
            'error' => 'error',
            default => 'info',
        };

        $fileRef = null;
        $candidate = $args['TargetFile']
            ?? $args['target_file']
            ?? $args['Path']
            ?? $args['path']
            ?? $args['file_path']
            ?? $args['filepath']
            ?? $args['File']
            ?? $args['file']
            ?? $args['filename']
            ?? $args['AbsolutePath']
            ?? $args['DirectoryPath']
            ?? $args['SearchPath']
            ?? null;

        $externalPathNote = null;
        if (is_string($candidate) && trim($candidate) !== '') {
            $trimmedWs = rtrim(str_replace('\\', '/', $workspacePath), '/');
            $normalizedCand = str_replace('\\', '/', trim($candidate));
            $isInternalCliPath = str_contains($normalizedCand, '/.gemini/')
                || str_contains($normalizedCand, '/storage/kantor-ai/accounts/');

            if (! $isInternalCliPath) {
                if ($trimmedWs !== '' && str_starts_with($normalizedCand, $trimmedWs.'/')) {
                    $fileRef = ltrim(substr($normalizedCand, strlen($trimmedWs)), '/');
                } elseif ($trimmedWs !== '' && $normalizedCand === $trimmedWs) {
                    $fileRef = '/';
                } else {
                    $fileRef = ltrim(str_replace($trimmedWs, '', $normalizedCand), '/');
                }
            } elseif (str_contains($normalizedCand, '/scratch/')) {
                $afterScratch = ltrim((string) Str::after($normalizedCand, '/scratch/'), '/');
                $parts = array_values(array_filter(explode('/', $afterScratch), static fn (string $p): bool => $p !== ''));
                $externalPathNote = 'scratch/'.implode('/', array_slice($parts, -2));
            } elseif (str_contains($normalizedCand, '/skills/')) {
                $externalPathNote = basename(dirname($normalizedCand)).'/'.basename($normalizedCand);
            } else {
                $parentDir = basename(dirname($normalizedCand));
                $baseName = basename($normalizedCand);
                $externalPathNote = ($parentDir !== '' && $parentDir !== '.' && $parentDir !== '/')
                    ? "{$parentDir}/{$baseName}"
                    : $baseName;
            }
        }

        if ($toolName === 'update_steps' && is_array($args['steps'] ?? null)) {
            $inProgressTitles = collect($args['steps'])
                ->filter(fn ($s): bool => is_array($s) && ($s['status'] ?? '') === 'in_progress')
                ->pluck('title')
                ->filter()
                ->implode(', ');

            $message = $inProgressTitles !== ''
                ? "Tahap kerja: {$inProgressTitles}"
                : 'Memperbarui daftar langkah kerja';

            return [
                'work_state' => $workState,
                'level' => $level,
                'message' => $message,
                'file_ref' => $fileRef,
                'summary' => Str::limit($message, 140),
            ];
        }

        $verb = match ($toolName) {
            'write_file', 'write_to_file' => match ($workState) {
                'done' => 'Selesai menulis file',
                'error' => 'Gagal menulis file',
                default => 'Menulis file',
            },
            'edit_file', 'replace_file_content', 'multi_replace_file_content' => match ($workState) {
                'done' => 'Selesai mengedit file',
                'error' => 'Gagal mengedit file',
                default => 'Mengedit file',
            },
            'read_file', 'view_file' => match ($workState) {
                'done' => 'Selesai membaca file',
                'error' => 'Gagal membaca file',
                default => 'Membaca file',
            },
            'list_dir', 'find_by_name', 'grep_search' => match ($workState) {
                'done' => 'Selesai menelusuri berkas',
                'error' => 'Gagal menelusuri berkas',
                default => 'Menelusuri berkas',
            },
            'run_command' => match ($workState) {
                'done' => 'Selesai menjalankan perintah',
                'error' => 'Perintah gagal dijalankan',
                default => 'Menjalankan perintah',
            },
            'invoke_subagent' => match ($workState) {
                'done' => 'Selesai menjalankan subagent',
                'error' => 'Subagent gagal',
                default => 'Memanggil subagent',
            },
            'generate_image' => match ($workState) {
                'done' => 'Selesai membuat gambar AI',
                'error' => 'Gagal membuat gambar AI',
                default => 'Membuat gambar AI',
            },
            default => match ($workState) {
                'done' => "Selesai menjalankan tool `{$toolName}`",
                'error' => "Gagal menjalankan tool `{$toolName}`",
                default => "Menjalankan tool `{$toolName}`",
            },
        };

        $cmdRaw = $args['CommandLine'] ?? $args['command'] ?? $args['Role'] ?? null;
        $cmdPreview = is_string($cmdRaw) && trim($cmdRaw) !== ''
            ? ' — '.Str::limit(trim($cmdRaw), 90)
            : '';

        $durationSuffix = ($workState !== 'active' && $durationSeconds !== null && $durationSeconds > 0)
            ? ' ('.number_format($durationSeconds, 1).' dtk)'
            : '';

        $message = $fileRef !== null
            ? "{$verb}: {$fileRef}{$durationSuffix}"
            : ($externalPathNote !== null ? "{$verb}: {$externalPathNote}{$durationSuffix}" : "{$verb}{$cmdPreview}{$durationSuffix}");

        $summary = $fileRef !== null
            ? ($workState === 'done' ? "Menghasilkan {$fileRef}" : "Mengerjakan {$fileRef}")
            : Str::limit($message, 140);

        return [
            'work_state' => $workState,
            'level' => $level,
            'message' => $message,
            'file_ref' => $fileRef,
            'summary' => $summary,
        ];
    }

    /**
     * Strip oversized CLI invocation commands, internal prompt payloads, and raw stack traces.
     */
    public static function sanitizeErrorMessage(string $message): string
    {
        $trimmed = trim($message);
        if ($trimmed === '') {
            return 'Terjadi kesalahan saat eksekusi proses.';
        }

        if (preg_match('/exceeded\s+the\s+timeout\s+of\s+(\d+)\s+seconds/i', $trimmed, $m) === 1) {
            return "Batas waktu eksekusi ({$m[1]} detik) terlewati sebelum selesai.";
        }

        $clean = preg_replace('/The\s+process\s+"[^"]*(?:\'[^\']*\'[^"]*)*"\s*/is', '', $trimmed) ?? $trimmed;
        $clean = preg_replace('/--?p\s+[\'"].*/is', '', $clean) ?? $clean;
        $clean = trim((string) (preg_replace('/\s+/', ' ', $clean) ?? $clean));

        if ($clean === '') {
            return 'Proses eksekusi terhenti dengan error.';
        }

        return Str::limit($clean, 260);
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private function recordToolUseLog(
        string $toolName,
        array $args,
        ProjectTask $task,
        AiAccount $account,
        TaskRun $run,
        int $stageProgress
    ): void {
        $workspacePath = (string) ($task->project?->workspace_path ?? '');
        $described = self::describeToolStep(
            toolName: $toolName,
            args: $args,
            state: 'ACTIVE',
            workspacePath: $workspacePath,
        );

        $updatePayload = ['output_summary' => $described['summary']];
        if ($described['file_ref'] !== null) {
            $updatePayload['current_file'] = $described['file_ref'];
        }
        $task->update($updatePayload);

        $this->writeLog(
            task: $task,
            run: $run,
            accountName: $account->name,
            level: $described['level'],
            message: $described['message'],
            fileRef: $described['file_ref'],
            progress: $stageProgress,
        );
    }

    /**
     * Lightweight deterministic driver reserved for automated PHPUnit tests.
     */
    private function runMockAttempt(
        ProjectTask $task,
        AiAccount $account,
        TaskRun $run,
        string $workspacePath,
        int $stageProgress
    ): TaskRun {
        $slug = $task->employee?->slug ?? 'pm';
        $docsDir = "{$workspacePath}/docs";
        if (! File::isDirectory($docsDir)) {
            File::makeDirectory($docsDir, 0755, true);
        }

        [$fileRef, $content] = match ($slug) {
            'pm' => ['docs/PRD.md', "# PRD — {$task->project?->name}\n\n## Brief\n{$task->instructions}\n\n## Acceptance Criteria\n- Aplikasi berjalan stabil & aman.\n"],
            'uiux' => ['docs/UI_UX_SPEC.md', "# UI/UX Specification — {$task->project?->name}\n\n- Tema Executive Sapphire Blue & White\n- Responsif 390px & 1480px\n"],
            'backend' => ['docs/BACKEND_SUMMARY.md', "# Backend Implementation — {$task->project?->name}\n\n- API & Web Dashboard selesai dibangun.\n"],
            'mobile' => ['docs/MOBILE_SUMMARY.md', "# Mobile Implementation — {$task->project?->name}\n\n- Screen & integrasi API mobile selesai.\n"],
            'qa' => ['docs/QA_REPORT.md', "# QA Visual Report — {$task->project?->name}\n\nSTATUS: PASS\n- Desktop 1480px OK\n- Mobile 390px OK\n"],
            default => ['docs/AUDIT_REPORT.md', "# Security Audit Report — {$task->project?->name}\n\nVERDICT: PASS\n- 0 Critical, 0 High findings.\n"],
        };

        File::put("{$workspacePath}/{$fileRef}", $content);

        $run->update([
            'status' => RunStatus::Success,
            'conversation_id' => 'mock-'.Str::uuid()->toString(),
            'exit_code' => 0,
            'tokens_input' => 1200,
            'tokens_output' => 650,
            'finished_at' => now(),
        ]);

        $this->accountPool->recordSuccess($account, 1200, 650);

        $summary = "Menghasilkan {$fileRef} (VERDICT: PASS).";
        $task->update(['output_summary' => $summary]);

        $this->writeLog(
            task: $task,
            run: $run,
            accountName: $account->name,
            level: 'success',
            message: $summary,
            fileRef: $fileRef,
            progress: $stageProgress,
        );

        return $run;
    }

    public static function pidFilePath(int $projectId): string
    {
        return storage_path("kantor-ai/run-pids/project-{$projectId}.pid");
    }

    public static function stopFlagPath(int $projectId): string
    {
        return storage_path("kantor-ai/run-pids/project-{$projectId}.stop");
    }

    public static function isStopRequested(int $projectId): bool
    {
        return is_file(self::stopFlagPath($projectId));
    }

    public static function requestStop(int $projectId): void
    {
        $stopFile = self::stopFlagPath($projectId);
        File::ensureDirectoryExists(dirname($stopFile));
        @file_put_contents($stopFile, (string) time());

        $pidFile = self::pidFilePath($projectId);
        if (is_file($pidFile)) {
            $pid = (int) preg_replace('/\D+/', '', (string) @file_get_contents($pidFile));
            if ($pid > 0) {
                self::terminateProcessTree($pid);
            }
            @unlink($pidFile);
        }
    }

    public static function clearStopRequest(int $projectId): void
    {
        @unlink(self::stopFlagPath($projectId));
    }

    /**
     * Bangun environment anak yang bersih agar proxy sandbox sementara (127.0.0.1:*)
     * tidak ikut terbawa ke proses CLI agy atau test runner di masa mendatang.
     *
     * @return array<string, string|false>
     */
    public static function buildSanitizedChildEnv(string $homeDir): array
    {
        $currentPath = (string) (getenv('PATH') ?: (PHP_OS_FAMILY === 'Windows' ? '' : '/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin'));
        $hostHome = rtrim((string) ($_SERVER['HOME'] ?? getenv('HOME') ?: getenv('USERPROFILE') ?: ''), '\\/');
        $localAppData = rtrim((string) (getenv('LOCALAPPDATA') ?: ''), '\\/');
        $extraPaths = PHP_OS_FAMILY === 'Windows'
            ? array_filter([
                $localAppData !== '' ? "{$localAppData}\\agy\\bin" : null,
                $localAppData !== '' ? "{$localAppData}\\Microsoft\\WinGet\\Links" : null,
                $hostHome !== '' ? "{$hostHome}\\AppData\\Local\\agy\\bin" : null,
                $hostHome !== '' ? "{$hostHome}\\.local\\bin" : null,
                $currentPath,
            ])
            : array_filter([
                $hostHome !== '' ? "{$hostHome}/.local/bin" : null,
                '/opt/homebrew/bin',
                '/usr/local/bin',
                $currentPath,
            ]);

        $sharedPubCache = storage_path('kantor-ai/shared-pub-cache');
        $sharedNpmCache = storage_path('kantor-ai/shared-cache/npm');
        $sharedComposerCache = storage_path('kantor-ai/shared-cache/composer');
        $sharedPipCache = storage_path('kantor-ai/shared-cache/pip');
        foreach ([$sharedPubCache, $sharedNpmCache, $sharedComposerCache, $sharedPipCache] as $sharedDir) {
            if (! File::isDirectory($sharedDir)) {
                @File::makeDirectory($sharedDir, 0755, true);
            }
        }

        $normalizedHome = PHP_OS_FAMILY === 'Windows'
            ? rtrim(str_replace('/', '\\', $homeDir), '\\')
            : $homeDir;

        $env = [
            'HOME' => $normalizedHome,
            'USERPROFILE' => $normalizedHome,
            'PATH' => implode(PATH_SEPARATOR, array_unique($extraPaths)),
            'PUB_CACHE' => $sharedPubCache,
            'NPM_CONFIG_CACHE' => $sharedNpmCache,
            'npm_config_cache' => $sharedNpmCache,
            'COMPOSER_CACHE_DIR' => $sharedComposerCache,
            'PIP_CACHE_DIR' => $sharedPipCache,
            'KANTOR_TOOLS_DIR' => storage_path('kantor-ai/tools'),
            'NO_PROXY' => '127.0.0.1,localhost,::1',
            'no_proxy' => '127.0.0.1,localhost,::1',
            'ANTIGRAVITY_SOURCE_METADATA' => false,
            'RPC_PROXY_DEST_OVERRIDE' => false,
            'RPC_PROXY_HEADER_AS_EXTENSION' => false,
        ];

        $cliDir = rtrim($normalizedHome, '\\/').DIRECTORY_SEPARATOR.'.gemini'.DIRECTORY_SEPARATOR.'antigravity-cli';
        $hasFileToken = is_file($cliDir.DIRECTORY_SEPARATOR.'antigravity-oauth-token-unified')
            || is_file($cliDir.DIRECTORY_SEPARATOR.'antigravity-oauth-token');
        if (PHP_OS_FAMILY === 'Windows' || $hasFileToken) {
            $env['AGY_CLI_FORCE_FILE_TOKEN_STORAGE'] = '1';
        }

        foreach (['TMPDIR', 'USER', 'LOGNAME', 'SHELL', 'LANG', 'LC_ALL'] as $safeVar) {
            $val = getenv($safeVar);
            if (is_string($val) && $val !== '') {
                $env[$safeVar] = $val;
            }
        }

        if (PHP_OS_FAMILY === 'Windows') {
            foreach (self::windowsSystemEnv() as $winKey => $winVal) {
                if (! array_key_exists($winKey, $env)) {
                    $env[$winKey] = $winVal;
                }
            }
        }

        foreach (['HTTP_PROXY', 'HTTPS_PROXY', 'ALL_PROXY', 'http_proxy', 'https_proxy', 'all_proxy'] as $proxyKey) {
            $val = (string) ($_SERVER[$proxyKey] ?? getenv($proxyKey) ?: '');
            if ($val !== '' && preg_match('/^https?:\/\/(?:127\.0\.0\.1|localhost):\d+/i', $val) === 1) {
                $env[$proxyKey] = false;
            }
        }

        foreach ([
            'SSL_CERT_FILE',
            'CURL_CA_BUNDLE',
            'NODE_EXTRA_CA_CERTS',
            'GRPC_DEFAULT_SSL_ROOTS_FILE_PATH',
            'REQUESTS_CA_BUNDLE',
            'GIT_SSL_CAINFO',
            'PIP_CERT',
            'AWS_CA_BUNDLE',
            'npm_config_cafile',
        ] as $certKey) {
            $val = (string) ($_SERVER[$certKey] ?? getenv($certKey) ?: '');
            if ($val !== '' && str_contains($val, 'proxy_cert_')) {
                $env[$certKey] = false;
            }
        }

        return $env;
    }

    /**
     * Collect essential Windows environment variables directly via getenv() so
     * Symfony Process::getDefaultEnv() (under `php -S` + variables_order=GPCS)
     * never strips SystemRoot/WINDIR/LOCALAPPDATA and breaks Winsock DNS or DPAPI.
     *
     * @return array<string, string>
     */
    public static function windowsSystemEnv(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        $out = [];
        foreach ([
            'SystemRoot',
            'WINDIR',
            'COMSPEC',
            'PATHEXT',
            'SystemDrive',
            'ProgramData',
            'ALLUSERSPROFILE',
            'ProgramFiles',
            'ProgramFiles(x86)',
            'CommonProgramFiles',
            'LOCALAPPDATA',
            'APPDATA',
            'TEMP',
            'TMP',
            'OS',
            'NUMBER_OF_PROCESSORS',
            'PROCESSOR_ARCHITECTURE',
            'USERNAME',
            'USERDOMAIN',
            'USERPROFILE',
            'HOMEDRIVE',
            'HOMEPATH',
        ] as $key) {
            $val = getenv($key);
            if (is_string($val) && $val !== '') {
                $out[$key] = $val;
            }
        }

        $sysRoot = $out['SystemRoot'] ?? $out['WINDIR'] ?? 'C:\\Windows';
        $out['SystemRoot'] = $sysRoot;
        $out['WINDIR'] ??= $sysRoot;
        $out['SystemDrive'] ??= substr($sysRoot, 0, 2) ?: 'C:';
        $out['COMSPEC'] ??= "{$sysRoot}\\System32\\cmd.exe";
        $out['PATHEXT'] ??= '.COM;.EXE;.BAT;.CMD;.VBS;.VBE;.JS;.JSE;.WSF;.WSH;.MSC';

        return $out;
    }

    /**
     * Prepare CLI command for safe cross-platform execution.
     * On Windows, routes `agy.exe` through `win_exec_proxy.py` (stdin JSON argv -> direct CreateProcessW)
     * so Symfony Process never sends long multi-line prompts through `cmd.exe` (8,191-char limit).
     *
     * @param  array<int, string>  $command
     * @return array{command: array<int, string>, input: ?string}
     */
    public static function prepareCliProcessSpec(array $command, string $workspacePath, string $prompt = ''): array
    {
        if (PHP_OS_FAMILY !== 'Windows' || config('kantor.driver') === 'mock') {
            return ['command' => $command, 'input' => null];
        }

        $proxyScript = storage_path('kantor-ai/tools/win_exec_proxy.py');
        if (! is_file($proxyScript)) {
            return ['command' => $command, 'input' => null];
        }

        $totalLen = array_sum(array_map('strlen', $command));
        if ($prompt !== '' && $totalLen > 26_000 && is_dir($workspacePath)) {
            $promptDir = rtrim($workspacePath, '\\/').DIRECTORY_SEPARATOR.'.kantor-ai';
            File::ensureDirectoryExists($promptDir, 0755, true);
            $promptFile = $promptDir.DIRECTORY_SEPARATOR.'task-prompt.md';
            File::put($promptFile, $prompt);

            $shortPrompt = 'Baca dan jalankan seluruh instruksi lengkap di file `.kantor-ai/task-prompt.md` menggunakan `read_file` dari baris 1 sampai akhir sebelum melakukan apa pun.';
            foreach ($command as $idx => $arg) {
                if (str_starts_with($arg, '-p=')) {
                    $command[$idx] = "-p={$shortPrompt}";
                    break;
                }
            }
        }

        $encoded = json_encode(['argv' => $command], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (! is_string($encoded)) {
            return ['command' => $command, 'input' => null];
        }

        return [
            'command' => [app(AgyOAuthBridgeService::class)->detectPythonBinary(), $proxyScript],
            'input' => $encoded,
        ];
    }

    public function buildFailoverCheckpointPrompt(
        string $basePrompt,
        ProjectTask $task,
        TaskRun $previousRun,
        AiAccount $previousAccount,
        string $workspacePath,
        string $stopReason
    ): string {
        $lastSteps = $this->extractRunCheckpointSteps((string) ($previousRun->log_path ?? ''));
        $existingFiles = $this->collectWorkspaceDeliverableSnapshot($workspacePath);
        $checkpointPath = $this->checkpointFilePath($task->id);

        File::ensureDirectoryExists(dirname($checkpointPath));
        File::put($checkpointPath, json_encode([
            'task_id' => $task->id,
            'previous_run_id' => $previousRun->id,
            'previous_account' => $previousAccount->name,
            'stop_reason' => $stopReason,
            'stopped_at' => now()->toIso8601String(),
            'last_steps' => $lastSteps,
            'existing_files' => $existingFiles,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}');

        $lines = [
            '## CHECKPOINT OTOMATIS — TADI BERHENTI DI SINI, LANJUTKAN DARI SINI!',
            "- **Sesi sebelumnya berhenti pada:** Akun `{$previousAccount->name}` (`Run #{$previousRun->id}`) karena {$stopReason}.",
            "- **File penanda checkpoint tersimpan di:** `{$checkpointPath}`.",
        ];

        if ($lastSteps !== []) {
            $lines[] = '- **Titik berhenti terakhir (langkah terbaru sebelum berhenti):**';
            foreach ($lastSteps as $stepLine) {
                $lines[] = "  - {$stepLine}";
            }
        }

        if ($existingFiles !== []) {
            $lines[] = '- **File/aset hasil kerja yang SUDAH ADA & TERSIMPAN di workspace:**';
            foreach (array_slice($existingFiles, 0, 30) as $fileEntry) {
                $lines[] = "  - `{$fileEntry['path']}` ({$fileEntry['size_kb']} KB)";
            }
            if (count($existingFiles) > 30) {
                $extra = count($existingFiles) - 30;
                $lines[] = "  - ...dan {$extra} file lainnya sudah tersimpan di workspace.";
            }
        }

        $lines[] = '- **ATURAN LANJUT KETAT (TETAP TELITI, DILARANG SKIP AUDIT/VERIFIKASI!):**';
        $lines[] = '  1. **Jangan ulangi dari nol** pekerjaan pembuatan file/gambar yang sudah valid, utuh, & berkualitas final di disk — langsung **lanjutkan persis dari titik berhenti terakhir**.';
        $lines[] = '  2. **Tetap periksa akurasi & kualitas secara penuh:** pastikan setiap file yang sudah ada di atas benar-benar lengkap, bebas error/placeholder/cacat visual sebelum menggunakannya sebagai dasar tahap berikutnya.';
        $lines[] = '  3. **DILARANG mengambil jalan pintas:** seluruh checklist wajib, `npm run build`, pengujian runtime (`php artisan test` / Playwright visual / Mobile API), & audit ketahanan keamanan tetap wajib 100% tuntas & teliti tanpa satu pun poin terlewat!';

        $checkpointBlock = implode("\n", $lines);

        return "{$checkpointBlock}\n\n---\n\n{$basePrompt}";
    }

    private function checkpointFilePath(int $taskId): string
    {
        return storage_path("kantor-ai/checkpoints/task-{$taskId}.json");
    }

    private function clearFailoverCheckpoint(int $taskId): void
    {
        @unlink($this->checkpointFilePath($taskId));
    }

    /**
     * @return list<string>
     */
    private function extractRunCheckpointSteps(string $logPath): array
    {
        if ($logPath === '' || ! is_file($logPath)) {
            return [];
        }

        $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return [];
        }

        $steps = [];
        foreach (array_slice($lines, -220) as $rawLine) {
            $decoded = json_decode($rawLine, true);
            if (! is_array($decoded)) {
                continue;
            }
            $su = is_array($decoded['step_update'] ?? null) ? $decoded['step_update'] : null;
            if (! is_array($su)) {
                continue;
            }
            $toolName = (string) ($su['tool_name'] ?? $su['step_type'] ?? '');
            $state = (string) ($su['state'] ?? '');
            if ($toolName === '' || $toolName === 'system_message' || ! in_array($state, ['DONE', 'ACTIVE'], true)) {
                continue;
            }
            $idx = (int) ($su['step_index'] ?? 0);
            $params = is_array($su['tool_info']['parameters'] ?? null) ? $su['tool_info']['parameters'] : [];
            $target = (string) ($params['Path'] ?? $params['query'] ?? $params['CommandLine'] ?? '');
            $target = trim((string) preg_replace('/\s+/', ' ', strtok($target, "\n") ?: $target));
            $label = "Step #{$idx} [{$state}] `{$toolName}`".($target !== '' ? ': '.Str::limit($target, 110) : '');
            $steps[$idx] = $label;
        }

        return array_values(array_slice($steps, -6));
    }

    /**
     * @return list<array{path: string, size_kb: float}>
     */
    private function collectWorkspaceDeliverableSnapshot(string $workspacePath): array
    {
        if (! File::isDirectory($workspacePath)) {
            return [];
        }

        $dirs = [
            'docs',
            'public/assets/images',
            'public/images',
            'public/videos',
            'app/Models',
            'app/Http/Controllers',
            'resources/views',
            'routes',
            'tests',
            'mobile-app/lib',
        ];

        $rootPrefix = rtrim($workspacePath, '/').'/';
        $items = [];

        foreach ($dirs as $relDir) {
            $absDir = $rootPrefix.$relDir;
            if (! File::isDirectory($absDir)) {
                continue;
            }
            foreach (File::allFiles($absDir) as $file) {
                if ($file->getSize() <= 0) {
                    continue;
                }
                $relPath = ltrim(str_replace($rootPrefix, '', $file->getPathname()), '/');
                $items[] = [
                    'path' => $relPath,
                    'size_kb' => round($file->getSize() / 1024, 1),
                ];
            }
        }

        return $items;
    }

    public function isSubagentQuotaBlocked(string $assistantText, ?ProjectTask $task, string $workspacePath, int $runStartedAt = 0): bool
    {
        if (trim($assistantText) === '') {
            return false;
        }

        $slug = $task?->employee?->slug;
        if (! in_array($slug, ['uiux', 'ugc_producer'], true)) {
            return false;
        }

        if (preg_match('/RESOURCE_EXHAUSTED|exhausted\s+your\s+capacity|quota\s+will\s+reset|HTTP\s*429|batas\s+kuota\s+image-generator|(?:terblokir|gagal|blocked).{0,60}(?:RESOURCE_EXHAUSTED|429|kuota|generate_image)/i', $assistantText) !== 1) {
            return false;
        }

        if ($slug === 'uiux') {
            $isExplicitBlock = preg_match('/(?:Status|Tugas)\s+terblokir|VERDICT:\s*FAIL/i', $assistantText) === 1;
            $specPath = rtrim($workspacePath, '/').'/docs/UI_UX_SPEC.md';
            $specContent = File::exists($specPath) ? (string) File::get($specPath) : '';

            if (! $isExplicitBlock && strlen($specContent) >= 800 && preg_match_all('/(?:public\/(?:assets\/)?images|assets\/images|images)\/[a-zA-Z0-9._-]+\.(?:png|jpe?g|webp|svg)/i', $specContent, $matches) >= 1) {
                $referencedPaths = array_values(array_unique($matches[0]));
                $allExist = count($referencedPaths) >= 3;
                $rasterCount = 0;

                foreach ($referencedPaths as $relPath) {
                    $candidates = [
                        rtrim($workspacePath, '/').'/'.ltrim($relPath, '/'),
                        rtrim($workspacePath, '/').'/public/'.ltrim($relPath, '/'),
                    ];
                    $found = collect($candidates)->first(fn (string $p): bool => File::exists($p) && (int) @filesize($p) > 0);
                    if ($found === null) {
                        $allExist = false;
                        break;
                    }
                    if (preg_match('/\.(?:png|jpe?g|webp)$/i', $found) === 1) {
                        $rasterCount++;
                    }
                }

                if ($allExist && $rasterCount >= 1) {
                    return false;
                }
            }

            return true;
        }

        if ($slug !== 'ugc_producer') {
            return false;
        }

        if (preg_match('/batas\s+kuota\s+image-generator|intercutting.{0,40}kuota/i', $assistantText) === 1) {
            return true;
        }

        $videoPath = rtrim($workspacePath, '/').'/public/videos/ugc-final.mp4';
        if (! File::exists($videoPath)) {
            return true;
        }
        if ($runStartedAt > 0 && (int) @filemtime($videoPath) < ($runStartedAt - 2)) {
            return true;
        }

        $requiresImage = self::taskRequiresImageGeneration($task);
        $planPath = rtrim($workspacePath, '/').'/docs/UGC_VIDEO_PLAN.json';
        if (File::exists($planPath)) {
            $plan = json_decode((string) File::get($planPath), true);
            if (is_array($plan) && is_array($plan['scenes'] ?? null)) {
                $seenScenePaths = [];
                foreach ($plan['scenes'] as $scene) {
                    $relImg = is_array($scene) ? trim((string) ($scene['image_path'] ?? '')) : '';
                    if ($relImg === '') {
                        if ($requiresImage) {
                            return true;
                        }

                        continue;
                    }
                    if (! File::exists(rtrim($workspacePath, '/').'/'.ltrim($relImg, '/'))) {
                        return true;
                    }
                    $seenScenePaths[] = $relImg;
                }
                if (count($seenScenePaths) >= 3 && count(array_unique($seenScenePaths)) < count($seenScenePaths)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function isUnsupportedModelError(string $output): bool
    {
        return (bool) preg_match(
            '/invalid model selection|not recognized as a known model|model\s+\S+\s+is not recognized|unknown model/i',
            $output
        );
    }

    public function isRateLimited(string $output): bool
    {
        return (bool) preg_match('/RESOURCE_EXHAUSTED|HTTP\s*429|status\s*429|(?:individual\s+)?quota\s+reached|quota_exhausted|rate\s*limit|too\s+many\s+requests/i', $output);
    }

    public static function parseCooldownMinutes(string $output): ?int
    {
        if (preg_match('/(?:resets?\s+in|reset\s+after)\s+(?:(\d+)\s*d)?\s*(?:(\d+)\s*h)?\s*(?:(\d+)\s*m)?\s*(?:(\d+)\s*s)?/i', $output, $m) !== 1) {
            return null;
        }

        $days = (int) ($m[1] ?? 0);
        $hours = (int) ($m[2] ?? 0);
        $mins = (int) ($m[3] ?? 0);
        $secs = (int) ($m[4] ?? 0);

        $totalMinutes = ($days * 1440) + ($hours * 60) + $mins + ($secs > 0 ? 1 : 0);
        if ($totalMinutes <= 0) {
            return null;
        }

        return max(5, min(10080, $totalMinutes));
    }

    public function isAuthRequired(string $output): bool
    {
        // Never misclassify transient DNS / network / offline failures as OAuth expiration.
        if (
            preg_match('/no\s+such\s+host|network\s+error|dial\s+tcp|temporary\s+failure\s+in\s+name\s+resolution|connection\s+reset\s+by\s+peer|connection\s+refused|ECONNRESET|ETIMEDOUT|ENOTFOUND|i\/o\s+timeout/i', $output) === 1
            && preg_match('/disabled\s+in\s+this\s+account|violation\s+of\s+Terms\s+of\s+Service|verify\s+your\s+account/i', $output) !== 1
        ) {
            return false;
        }

        return (bool) preg_match('/authentication\s+required|verification\s+required|verify\s+your\s+account|not\s+logged\s+in|login\s+required|token\s+expired|unauthenticated|please\s+sign\s+in|service\s+has\s+been\s+disabled\s+in\s+this\s+account|violation\s+of\s+Terms\s+of\s+Service|submit\s+an\s+appeal/i', $output);
    }

    private function ensureGitWorkspace(string $workspacePath): void
    {
        if (File::isDirectory("{$workspacePath}/.git")) {
            return;
        }

        $gitInit = new Process(['git', 'init'], $workspacePath);
        $gitInit->run();
    }

    private function writeLog(
        ProjectTask $task,
        ?TaskRun $run,
        ?string $accountName,
        string $level,
        string $message,
        ?string $fileRef = null,
        ?int $progress = null
    ): void {
        TaskLog::query()->create([
            'project_id' => $task->project_id,
            'project_task_id' => $task->id,
            'task_run_id' => $run?->id,
            'employee_slug' => $task->employee?->slug ?? 'system',
            'employee_name' => $task->employee?->name ?? 'Sistem',
            'role_title' => $task->employee?->title ?? 'Orkestrator',
            'account_name' => $accountName,
            'level' => $level,
            'file_ref' => $fileRef,
            'progress' => $progress,
            'message' => $message,
        ]);
    }
}
