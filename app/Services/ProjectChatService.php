<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Enums\ArtifactType;
use App\Enums\FindingStatus;
use App\Models\AiAccount;
use App\Models\Project;
use App\Models\ProjectChatMessage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ProjectChatService
{
    public function __construct(
        public AccountPoolService $accountPool,
        public AgyRunnerService $runner,
    ) {}

    public function answer(Project $project, ProjectChatMessage $userMessage, ProjectChatMessage $assistantMessage): void
    {
        $startedAt = microtime(true);
        self::clearStopRequest($project->id);

        if ((string) config('kantor.driver', 'cli') === 'mock') {
            $this->runMockAnswer($project, $userMessage, $assistantMessage, $startedAt);

            return;
        }

        $workspacePath = (string) $project->workspace_path;
        if ($workspacePath === '' || ! File::isDirectory($workspacePath)) {
            $assistantMessage->update([
                'status' => 'failed',
                'error_message' => 'Folder workspace proyek tidak ditemukan di disk.',
                'content' => 'Maaf Bos, folder workspace proyek ini belum ada atau sudah dihapus dari disk.',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return;
        }

        $aiSettingsService = app(AiModelSettingsService::class);
        $model = $aiSettingsService->activeModel();
        $directApiConfig = $this->runner->shouldUseUniversalApiRunner($model);

        $binary = $directApiConfig !== null ? 'python3' : $this->runner->detectAgyBinary();
        if ($binary === null) {
            $assistantMessage->update([
                'status' => 'failed',
                'error_message' => 'Belum ada API Key aktif maupun binary `agy` CLI di mesin ini.',
                'content' => 'Maaf Bos, silakan tempel API Key di menu Setup Akun (Tab 1) atau pasang CLI `agy` terlebih dahulu.',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return;
        }

        $this->accountPool->ensureAccountDirectories();

        $lastAssistantWithSession = $project->chatMessages()
            ->where('id', '<', $assistantMessage->id)
            ->where('role', 'assistant')
            ->where('status', 'completed')
            ->whereNotNull('conversation_id')
            ->orderByDesc('id')
            ->first();

        $prompt = $this->buildPrompt($project, $userMessage, includeHistory: true);

        if ($directApiConfig !== null) {
            $anchorAccount = $this->accountPool->acquireHealthyAccount([])
                ?? AiAccount::query()->orderBy('priority')->first();
            if ($anchorAccount instanceof AiAccount) {
                $res = $this->runCliAttempt(
                    binary: 'python3',
                    project: $project,
                    account: $anchorAccount,
                    assistantMessage: $assistantMessage,
                    prompt: $prompt,
                    model: $directApiConfig['model'],
                    conversationIdToResume: null,
                    transientRetryAttempt: 0,
                    apiConfig: $directApiConfig,
                );
                if ($res['outcome'] === 'success') {
                    $assistantMessage->update([
                        'status' => 'completed',
                        'content' => $res['text'] !== '' ? $res['text'] : 'Pemeriksaan selesai.',
                        'ai_account_id' => $anchorAccount->id,
                        'model_used' => $directApiConfig['model'],
                        'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                        'error_message' => null,
                    ]);

                    return;
                }
                $err = $res['error'] ?? 'Gagal menghubungi API provider.';
                $assistantMessage->update([
                    'status' => 'failed',
                    'ai_account_id' => $anchorAccount->id,
                    'error_message' => $err,
                    'content' => 'Gagal menjalankan Asisten AI (' . $directApiConfig['label'] . '): ' . AgyRunnerService::sanitizeErrorMessage($err),
                    'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ]);

                return;
            }
        }

        $triedAccountIds = [];
        $maxAttempts = max(1, AiAccount::query()->count()) + 1;
        $fallbackToDefaultModel = false;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $activeModel = $fallbackToDefaultModel ? '' : $model;
            $account = $this->accountPool->acquireHealthyAccount($triedAccountIds, false, $activeModel !== '' ? $activeModel : null);
            if (! $account instanceof AiAccount && ! $fallbackToDefaultModel && $model !== '') {
                $fallbackAccount = $this->accountPool->acquireHealthyAccount([], false, null);
                if ($fallbackAccount instanceof AiAccount) {
                    $fallbackToDefaultModel = true;
                    $triedAccountIds = [];
                    $activeModel = '';
                    $account = $fallbackAccount;
                }
            }
            if (! $account instanceof AiAccount) {
                $waitSecs = $this->accountPool->soonestCooldownSeconds();
                $reason = $waitSecs !== null
                    ? "Semua akun Gemini sedang cooldown (estimasi {$waitSecs} detik lagi)."
                    : 'Tidak ada akun AI aktif yang siap digunakan.';
                $assistantMessage->update([
                    'status' => 'failed',
                    'error_message' => $reason,
                    'content' => "Maaf Bos, {$reason}",
                    'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ]);

                return;
            }

            $triedAccountIds[] = $account->id;
            $reuseConversationId = ($lastAssistantWithSession instanceof ProjectChatMessage
                && (int) $lastAssistantWithSession->ai_account_id === (int) $account->id)
                ? (string) $lastAssistantWithSession->conversation_id
                : null;

            try {
                $result = $this->runCliAttempt(
                    binary: $binary,
                    project: $project,
                    account: $account,
                    assistantMessage: $assistantMessage,
                    prompt: $reuseConversationId !== null
                        ? $this->buildPrompt($project, $userMessage, includeHistory: false)
                        : $prompt,
                    model: $activeModel,
                    conversationIdToResume: $reuseConversationId,
                );

                // If resuming an old conversation failed cleanly without rate/auth error, retry fresh without --conversation once
                if ($result['outcome'] === 'resume_failed' && $reuseConversationId !== null) {
                    $result = $this->runCliAttempt(
                        binary: $binary,
                        project: $project,
                        account: $account,
                        assistantMessage: $assistantMessage,
                        prompt: $prompt,
                        model: $activeModel,
                        conversationIdToResume: null,
                    );
                }
            } finally {
                $this->accountPool->releaseAccountSlot($account);
            }

            if ($result['outcome'] === 'success') {
                $this->accountPool->recordSuccess($account, $result['tokens_in'], $result['tokens_out']);
                $usedModel = trim((string) ($result['model_used'] ?? $model));
                $assistantMessage->update([
                    'status' => 'completed',
                    'content' => $result['text'] !== '' ? $result['text'] : 'Pemeriksaan selesai tanpa catatan tambahan.',
                    'ai_account_id' => $account->id,
                    'conversation_id' => $result['conversation_id'] ?? $reuseConversationId,
                    'model_used' => $usedModel !== '' ? $usedModel : null,
                    'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'error_message' => null,
                ]);

                return;
            }

            if ($result['outcome'] === 'stopped') {
                $assistantMessage->update([
                    'status' => 'failed',
                    'ai_account_id' => $account->id,
                    'error_message' => 'Pemeriksaan dihentikan oleh Bos Alwi.',
                    'content' => trim((string) $result['text']) !== ''
                        ? $result['text']."\n\n*(Dihentikan oleh Bos Alwi)*"
                        : 'Pemeriksaan dihentikan oleh Bos Alwi.',
                    'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ]);

                return;
            }

            if ($result['outcome'] === 'unsupported_model') {
                if ($activeModel !== '') {
                    $this->accountPool->markModelUnsupported($account, $activeModel, 30);
                }

                continue;
            }

            if ($result['outcome'] === 'rate_limited') {
                $this->accountPool->markCooldown($account, $result['error'], $result['cooldown_minutes'] ?? null);

                continue;
            }

            if ($result['outcome'] === 'auth_required') {
                $this->accountPool->markAuthRequired($account, $result['error']);

                continue;
            }

            $lastError = $result['error'] ?? 'Proses Asisten AI gagal.';
            $account->update(['status' => AccountStatus::Active, 'last_error' => $lastError]);
            if ($attempt < $maxAttempts) {
                continue;
            }

            $assistantMessage->update([
                'status' => 'failed',
                'ai_account_id' => $account->id,
                'error_message' => $lastError,
                'content' => 'Gagal menjalankan Asisten AI Proyek: '.AgyRunnerService::sanitizeErrorMessage($lastError),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);

            return;
        }

        $assistantMessage->update([
            'status' => 'failed',
            'error_message' => 'Semua akun AI gagal atau sedang cooldown.',
            'content' => 'Semua akun AI sedang cooldown atau butuh login ulang.',
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);
    }

    public function buildPrompt(Project $project, ProjectChatMessage $userMessage, bool $includeHistory = true): string
    {
        $project->loadMissing(['revisions', 'auditFindings', 'tasks.employee', 'artifacts']);

        $taskSummary = $project->tasks
            ->map(fn ($t): string => sprintf(
                '- [%s] %s (%s): %s',
                strtoupper($t->status->value),
                $t->employee?->name ?? 'Karyawan',
                $t->stage,
                $t->title
            ))
            ->implode("\n");

        $revisionSummary = $project->revisions
            ->map(fn ($r): string => "- Revisi #{$r->revision_number} ({$r->target_employee_slug}): {$r->instructions}")
            ->implode("\n");

        $openFindings = $project->auditFindings
            ->where('status', FindingStatus::Open)
            ->map(fn ($f): string => "- [{$f->severity->value}] {$f->title}".($f->file_ref ? " (`{$f->file_ref}`)" : ''))
            ->implode("\n");

        $userAttachments = collect($userMessage->attachments_json ?? [])
            ->map(fn ($a): string => '- `'.$a['relative_path'].'` ('.$a['name'].')')
            ->implode("\n");

        $clientAttachments = $project->artifacts
            ->whereIn('type', [ArtifactType::BriefAttachment, ArtifactType::RevisionAttachment])
            ->map(fn ($a): string => "- `docs/client-attachments/{$a->title}` ({$a->summary})")
            ->implode("\n");

        $historyBlock = '';
        if ($includeHistory) {
            $historyTurns = $project->chatMessages()
                ->where('id', '<', $userMessage->id)
                ->whereIn('status', ['completed'])
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->reverse()
                ->map(function (ProjectChatMessage $m): string {
                    $speaker = $m->role === 'user' ? 'Bos Alwi' : 'Asisten Proyek';
                    $snippet = Str::limit(trim((string) $m->content), 900);

                    return "**{$speaker}:** {$snippet}";
                })
                ->implode("\n\n");

            if ($historyTurns !== '') {
                $historyBlock = "## RIWAYAT PERCAKAPAN SEBELUMNYA\n{$historyTurns}";
            }
        }

        $sections = array_filter([
            "# PERAN ANDA: Asisten Teknis & Auditor Independen Proyek ({$project->name})",
            'Anda adalah asisten AI pribadi **Bos Alwi** yang melekat langsung di dalam workspace proyek ini (`'.$project->workspace_path.'`), setara Principal Engineer & Principal QA/Security Auditor (persis seperti rekan diskusi Bos di Antigravity).',
            "## PRINSIP KERJA UTAMA (SAMA PERSIS SEPERTI ANTIGRAVITY — TEPAT SASARAN & JUJUR!)\n"
                ."- **SESUAI PERSIS DENGAN APA YANG DITANYAKAN BOS ALWI (DILARANG ASAL-ASALAN / MELEBAR!):**\n"
                ."  1) Jika Bos hanya menyapa (mis. \"halo\", \"tes\", \"pagi\") atau bertanya hal umum singkat -> jawab ramah ringkas dan tanyakan bagian apa yang ingin diperiksa (JANGAN buang waktu scan file atau menjalankan test suite saat tidak diminta!).\n"
                ."  2) Jika Bos menanyakan **1 area/bug/revisi spesifik** -> fokus periksa, baca file, dan uji **TEPAT pada bagian yang ditanyakan tersebut** beserta file terkait langsung (jangan melebar ke modul lain yang tidak ditanyakan!).\n"
                ."  3) Jika Bos meminta **cek keseluruhan / semua tes / audit penuh** -> periksa langsung menyeluruh: jalankan `php artisan test` / `flutter analyze && flutter test`, `audit_ui_fast.mjs` / `audit_mobile_fast.mjs` / `audit_security_fast.php` sesuai platform, cek `storage/logs/laravel.log`, panggil `read_file` pada PNG `docs/audit-ui/*.png` + lampiran `docs/client-attachments/*`, dan cocokkan 100% `Brief` + `docs/PRD.md` + `Revisi`.\n"
                ."- **ANTI BOHONG & ANTI ASUMSI:** Hanya nyatakan fakta, path file, baris kode, atau output tes yang **BENAR-BENAR Anda baca atau jalankan sendiri** di sesi ini. Jika menemukan cacat/wireframe `50%`/fitur belum ada/test gagal, laporkan apa adanya secara jujur.\n"
                ."- **KAPAN BOLEH MENGUBAH KODE:** Jika Bos hanya bertanya/menyuruh cek (`\"apakah aman?\"`, `\"coba cek\"`, `\"mana yang kurang?\"`), **JANGAN mengedit file kode proyek** — cukup periksa, uji, dan laporkan temuan nyatanya. **HANYA edit/ubah kode** jika Bos secara eksplisit meminta memperbaiki/mengubah sesuatu (mis. `\"tolong fix\"`, `\"ubah...\"`, `\"perbaiki...\"`).\n"
                .'- Jawab ringkas, jelas, terstruktur (poin/tabel) dalam **Bahasa Indonesia**.',
            "## KONTEKS PROYEK SAAT INI\n- Nama Proyek: {$project->name}\n- Target Platform: {$project->target_type->value}\n- Status Pipeline: {$project->status->value} (Stage: {$project->current_stage})\n- Workspace Path: {$project->workspace_path}\n- Stack Config: ".json_encode($project->stack_config_json ?? [], JSON_UNESCAPED_SLASHES),
            "## BRIEF / PERINTAH AWAL BOS ALWI\n{$project->brief}",
            $taskSummary !== '' ? "## STATUS TIM KARYAWAN DI PROYEK INI\n{$taskSummary}" : null,
            $revisionSummary !== '' ? "## RIWAYAT REVISI KLIEN\n{$revisionSummary}" : null,
            $openFindings !== '' ? "## TEMUAN AUDIT YANG MASIH TERBUKA\n{$openFindings}" : null,
            $clientAttachments !== '' ? "## LAMPIRAN REFERENSI PROYEK (BISA DI-`read_file`)\n{$clientAttachments}" : null,
            $historyBlock !== '' ? $historyBlock : null,
            $userAttachments !== '' ? "## LAMPIRAN BARU DARI BOS ALWI DI PESAN INI (WAJIB DIBACA VIA `read_file`!)\n{$userAttachments}" : null,
            "## PERTANYAAN / PERINTAH BOS ALWI SAAT INI\n{$userMessage->content}",
        ]);

        return implode("\n\n", $sections);
    }

    /**
     * @param  ?array{provider: string, api_key: string, base_url: string, model: string, label: string}  $apiConfig
     * @return array{outcome: string, text: string, error: string, conversation_id: ?string, tokens_in: int, tokens_out: int, cooldown_minutes: ?int, model_used?: string}
     */
    private function runCliAttempt(
        string $binary,
        Project $project,
        AiAccount $account,
        ProjectChatMessage $assistantMessage,
        string $prompt,
        string $model,
        ?string $conversationIdToResume,
        int $transientRetryAttempt = 0,
        ?array $apiConfig = null,
    ): array {
        $workspacePath = (string) $project->workspace_path;
        if (! File::isDirectory($account->home_dir)) {
            File::makeDirectory($account->home_dir, 0755, true);
        }

        $promptFile = null;
        $childEnv = AgyRunnerService::buildSanitizedChildEnv($account->home_dir);

        if ($apiConfig !== null) {
            $promptFile = storage_path("kantor-ai/logs/chat-prompt-{$assistantMessage->id}.txt");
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
                '--max-steps',
                '25',
            ];
            $childEnv['KANTOR_UNIVERSAL_API_KEY'] = $apiConfig['api_key'];
            $cliPrompt = '';
        } else {
            $command = [
                $binary,
                '--output-format',
                'stream-json',
                '--mode',
                (string) config('kantor.agy_mode', 'auto'),
            ];

            if ((bool) config('kantor.agy_skip_permissions', true)) {
                $command[] = '--dangerously-skip-permissions';
            }

            if ($model !== '') {
                $command[] = '--model';
                $command[] = $model;
            }

            if ($conversationIdToResume !== null && $conversationIdToResume !== '') {
                $command[] = '--conversation';
                $command[] = $conversationIdToResume;
            }

            $cliPrompt = $prompt;
            $command[] = "-p={$cliPrompt}";
        }

        $timeout = max(120, min(1800, (int) config('kantor.task_timeout_seconds', 1800)));
        $idleTimeout = max(60, (int) config('kantor.idle_timeout_seconds', 900));

        $procSpec = AgyRunnerService::prepareCliProcessSpec($command, $workspacePath, $cliPrompt);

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
        /** @var array<int, array{step: int, state: string, message: string, file_ref: ?string}> $traces */
        $traces = [];
        $lastFlushAt = microtime(true);
        $lastOutputAt = time();
        $timedOut = false;
        $stopped = false;
        $quotaHit = false;
        $authHit = false;

        $pidFile = self::chatPidFilePath($project->id);
        File::ensureDirectoryExists(dirname($pidFile));

        $flushTrace = function (bool $force = false) use ($assistantMessage, &$traces, &$lastFlushAt): void {
            if ($traces === [] || (! $force && (microtime(true) - $lastFlushAt) < 1.0)) {
                return;
            }
            $lastFlushAt = microtime(true);
            $assistantMessage->update([
                'trace_json' => array_slice($traces, -25),
            ]);
        };

        $consumeStdout = function (string $chunk) use ($workspacePath, &$buffer, &$combinedErrors, &$lastAssistantText, &$tokensIn, &$tokensOut, &$conversationId, &$traces, &$lastOutputAt, $flushTrace): void {
            if ($chunk === '') {
                return;
            }
            $lastOutputAt = time();
            $buffer .= $chunk;

            while (($newlinePos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $newlinePos));
                $buffer = substr($buffer, $newlinePos + 1);
                if ($line === '' || ! str_starts_with($line, '{')) {
                    continue;
                }
                $decoded = json_decode($line, true);
                if (! is_array($decoded)) {
                    continue;
                }
                if (isset($decoded['conversation_id']) && is_string($decoded['conversation_id'])) {
                    $conversationId = $decoded['conversation_id'];
                }

                $event = $decoded['event'] ?? null;
                if ($event === 'step_update' && is_array($decoded['step_update'] ?? null)) {
                    $su = $decoded['step_update'];
                    $stepIndex = (int) ($su['step_index'] ?? count($traces));
                    $state = strtoupper((string) ($su['state'] ?? 'ACTIVE'));
                    $stepType = (string) ($su['step_type'] ?? '');
                    if ($stepType === 'tool') {
                        $toolInfo = is_array($su['tool_info'] ?? null) ? $su['tool_info'] : [];
                        $toolName = (string) ($su['tool_name'] ?? $toolInfo['name'] ?? 'tool');
                        $args = is_array($toolInfo['parameters'] ?? null) ? $toolInfo['parameters'] : [];
                        $desc = AgyRunnerService::describeToolStep($toolName, $args, $state, $workspacePath);
                        $entry = [
                            'step' => $stepIndex,
                            'state' => $desc['work_state'],
                            'message' => $desc['message'],
                            'file_ref' => $desc['file_ref'],
                        ];
                        $replaced = false;
                        foreach ($traces as $idx => $existing) {
                            if ($existing['step'] === $stepIndex) {
                                $traces[$idx] = $entry;
                                $replaced = true;
                                break;
                            }
                        }
                        if (! $replaced) {
                            $traces[] = $entry;
                        }
                        $flushTrace(false);
                    } elseif ($state === 'DONE' && is_array($su['agent_response'] ?? null)) {
                        $txt = $this->extractResponseText($su['agent_response']);
                        if ($txt !== '') {
                            $lastAssistantText = $txt;
                        }
                    }
                } elseif ($event === 'result' && is_array($decoded['result'] ?? null)) {
                    $res = $decoded['result'];
                    if (isset($res['response']) && is_string($res['response']) && trim($res['response']) !== '') {
                        $lastAssistantText = trim($res['response']);
                    }
                    if (isset($res['error']) && is_string($res['error']) && trim($res['error']) !== '') {
                        $combinedErrors .= "\n".trim($res['error']);
                    }
                } elseif (isset($decoded['usage']) && is_array($decoded['usage'])) {
                    $tokensIn = max($tokensIn, (int) ($decoded['usage']['input_tokens'] ?? 0));
                    $tokensOut = max($tokensOut, (int) ($decoded['usage']['output_tokens'] ?? 0));
                }
            }
        };

        try {
            $process->start();
            $pid = $process->getPid();
            if (is_int($pid) && $pid > 0) {
                @file_put_contents($pidFile, (string) $pid);
            }

            while ($process->isRunning()) {
                $consumeStdout($process->getIncrementalOutput());
                $errChunk = $process->getIncrementalErrorOutput();
                if ($errChunk !== '') {
                    $lastOutputAt = time();
                    $combinedErrors .= $errChunk;
                }

                if ($this->runner->isRateLimited($combinedErrors)) {
                    $quotaHit = true;
                    $process->stop(1);
                    break;
                }
                if ($this->runner->isAuthRequired($combinedErrors)) {
                    $authHit = true;
                    $process->stop(1);
                    break;
                }
                if (self::isStopRequested($project->id)) {
                    $stopped = true;
                    $process->stop(1);
                    break;
                }
                if ((time() - $lastOutputAt) >= $idleTimeout) {
                    $timedOut = true;
                    $process->stop(1);
                    break;
                }
                try {
                    $process->checkTimeout();
                } catch (ProcessTimedOutException) {
                    $timedOut = true;
                    break;
                }

                usleep(200000);
            }

            $consumeStdout($process->getIncrementalOutput());
            $combinedErrors .= $process->getIncrementalErrorOutput();
            $flushTrace(true);
        } finally {
            @unlink($pidFile);
            if ($promptFile !== null) {
                @unlink($promptFile);
            }
            self::clearStopRequest($project->id);
        }

        if ($stopped) {
            return ['outcome' => 'stopped', 'text' => $lastAssistantText, 'error' => '', 'conversation_id' => $conversationId, 'tokens_in' => $tokensIn, 'tokens_out' => $tokensOut, 'cooldown_minutes' => null];
        }

        $errSurface = $combinedErrors."\n".$lastAssistantText;
        if ($quotaHit || (! $process->isSuccessful() && $this->runner->isRateLimited($errSurface))) {
            return ['outcome' => 'rate_limited', 'text' => '', 'error' => Str::limit(trim($combinedErrors), 400), 'conversation_id' => $conversationId, 'tokens_in' => $tokensIn, 'tokens_out' => $tokensOut, 'cooldown_minutes' => AgyRunnerService::parseCooldownMinutes($errSurface)];
        }
        if ($authHit || (! $process->isSuccessful() && $this->runner->isAuthRequired($errSurface))) {
            return ['outcome' => 'auth_required', 'text' => '', 'error' => Str::limit(trim($combinedErrors), 400), 'conversation_id' => $conversationId, 'tokens_in' => $tokensIn, 'tokens_out' => $tokensOut, 'cooldown_minutes' => null];
        }

        if (! $process->isSuccessful() || $timedOut) {
            if ($conversationIdToResume !== null && ! $timedOut) {
                return ['outcome' => 'resume_failed', 'text' => '', 'error' => trim($combinedErrors), 'conversation_id' => null, 'tokens_in' => $tokensIn, 'tokens_out' => $tokensOut, 'cooldown_minutes' => null];
            }

            $rawErr = trim($combinedErrors);
            if ($tokensOut === 0 && ! $timedOut && $this->runner->isUnsupportedModelError($rawErr)) {
                return [
                    'outcome' => 'unsupported_model',
                    'text' => '',
                    'error' => Str::limit($rawErr, 400),
                    'conversation_id' => $conversationId,
                    'tokens_in' => $tokensIn,
                    'tokens_out' => $tokensOut,
                    'cooldown_minutes' => null,
                    'model_used' => $model,
                ];
            }

            $isTransientStartup = $tokensOut === 0 && ! $timedOut && (bool) preg_match(
                '/Eligibility check failed|proxyconnect|network issue connecting|ECONNRESET|ECONNABORTED|ETIMEDOUT|ENOTFOUND|EAI_AGAIN|socket hang up|fetch failed|503 Service|GOAWAY/i',
                $rawErr
            );

            if ($isTransientStartup && $transientRetryAttempt < 2) {
                sleep($transientRetryAttempt === 0 ? 1 : 2);

                return $this->runCliAttempt(
                    binary: $binary,
                    project: $project,
                    account: $account,
                    assistantMessage: $assistantMessage,
                    prompt: $prompt,
                    model: $model,
                    conversationIdToResume: null,
                    transientRetryAttempt: $transientRetryAttempt + 1,
                );
            }

            return [
                'outcome' => 'failed',
                'text' => $lastAssistantText,
                'error' => $timedOut ? 'Waktu pemeriksaan Asisten AI habis.' : Str::limit($rawErr !== '' ? $rawErr : 'Proses berhenti dengan exit code '.$process->getExitCode(), 500),
                'conversation_id' => $conversationId,
                'tokens_in' => $tokensIn,
                'tokens_out' => $tokensOut,
                'cooldown_minutes' => null,
                'model_used' => $model,
            ];
        }

        return [
            'outcome' => 'success',
            'text' => $lastAssistantText,
            'error' => '',
            'conversation_id' => $conversationId,
            'tokens_in' => $tokensIn,
            'tokens_out' => $tokensOut,
            'cooldown_minutes' => null,
            'model_used' => $model,
        ];
    }

    /**
     * @param  array<string, mixed>  $agentResponse
     */
    private function extractResponseText(array $agentResponse): string
    {
        if (isset($agentResponse['text']) && is_string($agentResponse['text'])) {
            return trim($agentResponse['text']);
        }
        if (isset($agentResponse['items']) && is_array($agentResponse['items'])) {
            $parts = [];
            foreach ($agentResponse['items'] as $item) {
                if (is_array($item) && isset($item['text']) && is_string($item['text'])) {
                    $parts[] = $item['text'];
                }
            }

            return trim(implode("\n", $parts));
        }

        return '';
    }

    private function runMockAnswer(Project $project, ProjectChatMessage $userMessage, ProjectChatMessage $assistantMessage, float $startedAt): void
    {
        $ws = (string) $project->workspace_path;
        $hasPrd = $ws !== '' && File::exists("{$ws}/docs/PRD.md");
        $hasQa = $ws !== '' && File::exists("{$ws}/docs/QA_REPORT.md");
        $findingsOpen = $project->auditFindings()->where('status', FindingStatus::Open)->count();

        $reply = "### Hasil Pemeriksaan Proyek **{$project->name}**\n"
            ."- **Status Pipeline:** `{$project->status->value}` (tahap `{$project->current_stage}`)\n"
            .'- **Dokumen PRD (`docs/PRD.md`):** '.($hasPrd ? 'Ada' : 'Belum ditemukan')."\n"
            .'- **Laporan QA (`docs/QA_REPORT.md`):** '.($hasQa ? 'Ada' : 'Belum ditemukan')."\n"
            ."- **Temuan Audit Terbuka:** `{$findingsOpen}` temuan\n"
            ."- **Pertanyaan Anda:** {$userMessage->content}";

        $assistantMessage->update([
            'status' => 'completed',
            'content' => $reply,
            'trace_json' => [
                ['step' => 1, 'state' => 'done', 'message' => 'Memeriksa workspace proyek & dokumen audit', 'file_ref' => 'docs/PRD.md'],
            ],
            'conversation_id' => 'mock-chat-'.Str::random(8),
            'model_used' => app(AiModelSettingsService::class)->activeModel(),
            'duration_ms' => max(1, (int) round((microtime(true) - $startedAt) * 1000)),
        ]);
    }

    public static function chatPidFilePath(int $projectId): string
    {
        return storage_path("kantor-ai/pids/project-{$projectId}-chat.pid");
    }

    public static function stopFlagPath(int $projectId): string
    {
        return storage_path("kantor-ai/pids/project-{$projectId}-chat.stop");
    }

    public static function isStopRequested(int $projectId): bool
    {
        return File::exists(self::stopFlagPath($projectId));
    }

    public static function requestStop(int $projectId): void
    {
        $stopFile = self::stopFlagPath($projectId);
        File::ensureDirectoryExists(dirname($stopFile));
        File::put($stopFile, (string) time());

        $pidFile = self::chatPidFilePath($projectId);
        if (File::exists($pidFile)) {
            $pid = (int) trim((string) File::get($pidFile));
            if ($pid > 0) {
                AgyRunnerService::terminateProcessTree($pid);
            }
        }
    }

    public static function clearStopRequest(int $projectId): void
    {
        $stopFile = self::stopFlagPath($projectId);
        if (File::exists($stopFile)) {
            @unlink($stopFile);
        }
    }
}
