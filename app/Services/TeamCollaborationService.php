<?php

namespace App\Services;

use App\Enums\TaskStatus;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskLog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Inter-Employee Collaboration & Communication Bus (`docs/TEAM_MESSAGES.json`).
 * Enables every employee on Floor 1 & Floor 2 to message teammates about errors,
 * missing assets/APIs, or handoff notes, surfaces messages live in Team Chat,
 * and safely schedules peer-fix handoffs when a teammate reports a blocker.
 */
class TeamCollaborationService
{
    public const MESSAGES_REL_PATH = 'docs/TEAM_MESSAGES.json';

    public const MAX_PEER_HANDOFFS_PER_PROJECT = 6;

    /**
     * Build prompt instructions teaching the current employee how to read incoming
     * teammate messages and how to message/request help from teammates when needed.
     */
    public function buildCollaborationPromptSection(Project $project, ProjectTask $task, string $workspacePath): string
    {
        $employees = AiEmployee::query()->onFloor((int) $project->floor)->ordered()->get();
        $selfSlug = (string) ($task->employee?->slug ?? '');
        $selfName = (string) ($task->employee?->name ?? 'Karyawan');

        $rosterLines = $employees
            ->filter(fn (AiEmployee $e): bool => $e->slug !== $selfSlug)
            ->map(fn (AiEmployee $e): string => "- **{$e->name}** (`{$e->slug}` — {$e->title})")
            ->implode("\n");

        $inbox = $this->getPendingMessagesFor($workspacePath, $selfSlug, $selfName);
        $inboxSection = '';
        if ($inbox !== []) {
            $lines = [];
            foreach ($inbox as $msg) {
                $id = (string) ($msg['id'] ?? 'MSG');
                $from = (string) ($msg['from_name'] ?? $msg['from'] ?? 'Rekan');
                $type = strtoupper((string) ($msg['type'] ?? 'info'));
                $text = trim((string) ($msg['message'] ?? ''));
                $fileRef = trim((string) ($msg['file'] ?? ''));
                $filePart = $fileRef !== '' ? " (File: `{$fileRef}`)" : '';
                $lines[] = "- **[{$id} • {$type}] dari {$from}:** {$text}{$filePart}";
            }
            $inboxSection = "### Pesan Masuk untuk {$selfName} (WAJIB Dibaca & Ditindaklanjuti!)\n"
                .implode("\n", $lines)
                ."\n- Setelah Anda menyelesaikan permintaan rekan di atas, ubah `\"status\": \"resolved\"` dan tambahkan `\"reply\"` singkat pada item tersebut di `docs/TEAM_MESSAGES.json`.\n\n";
        }

        $auditorHint = in_array($selfSlug, ['qa', 'security', 'ugc_reviewer', 'ugc_qc'], true)
            ? "\n- **Khusus Auditor/Reviewer:** Jika menemukan masalah yang perlu diperbaiki, tuliskan `VERDICT: FAIL` lengkap dengan daftar temuan di laporan review Anda (sistem otomatis menjadwalkan tugas `Perbaikan` ke rekan terkait). Di `docs/TEAM_MESSAGES.json`, cukup gunakan `\"type\": \"info\"` atau `\"handoff\"` agar tidak memicu tugas perbaikan ganda."
            : '';

        return "## KOMUNIKASI & KOLABORASI ANTAR-KARYAWAN (`docs/TEAM_MESSAGES.json`)\n"
            .$inboxSection
            ."Rekan satu lantai yang bisa Anda hubungi langsung:\n{$rosterLines}\n\n"
            ."- Jika Anda menemukan **error dari bagian rekan lain**, API/schema belum tersedia, aset gambar/naskah kurang pas, atau butuh koordinasi penting, **tulis pesan terstruktur** ke `docs/TEAM_MESSAGES.json` (array `messages`) dengan format:\n"
            ."```json\n"
            ."{\n"
            ."  \"messages\": [\n"
            ."    {\n"
            ."      \"id\": \"MSG-01\",\n"
            ."      \"from\": \"{$selfSlug}\",\n"
            ."      \"from_name\": \"{$selfName}\",\n"
            ."      \"to\": \"<slug_rekan>\",\n"
            ."      \"type\": \"fix_request\",\n"
            ."      \"file\": \"<path_file_terkait_opsional>\",\n"
            ."      \"message\": \"Penjelasan spesifik error/kebutuhan agar rekan langsung paham & bisa perbaiki.\",\n"
            ."      \"status\": \"open\"\n"
            ."    }\n"
            ."  ]\n"
            ."}\n"
            ."```\n"
            ."- Gunakan `\"type\": \"fix_request\"` atau `\"blocker\"` **hanya jika rekan tersebut benar-benar perlu dipanggil memperbaiki error/kekurangan** agar pekerjaan Anda lancar; gunakan `\"type\": \"handoff\"` atau `\"info\"` untuk catatan koordinasi biasa tanpa memicu tugas perbaikan ulang.{$auditorHint}\n"
            .'- Jangan hapus pesan lama di `docs/TEAM_MESSAGES.json` — selalu append pesan baru atau ubah `status` pesan masuk menjadi `"resolved"`.';
    }

    /**
     * Read unread/open messages addressed to a specific employee slug or name.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPendingMessagesFor(string $workspacePath, string $employeeSlug, string $employeeName = ''): array
    {
        $messages = $this->readMessages($workspacePath);
        $slugLow = strtolower(trim($employeeSlug));
        $nameLow = strtolower(trim($employeeName));

        return array_values(array_filter($messages, function (array $m) use ($slugLow, $nameLow): bool {
            $status = strtolower(trim((string) ($m['status'] ?? 'open')));
            if (in_array($status, ['resolved', 'closed', 'done'], true)) {
                return false;
            }
            $to = strtolower(trim((string) ($m['to'] ?? '')));
            $toName = strtolower(trim((string) ($m['to_name'] ?? '')));

            return ($slugLow !== '' && ($to === $slugLow || $to === 'all'))
                || ($nameLow !== '' && ($to === $nameLow || $toName === $nameLow));
        }));
    }

    /**
     * Synchronize new inter-employee messages into live Team Chat (`TaskLog`)
     * and queue safe peer-fix handoff tasks when an employee reports a `fix_request` / `blocker`.
     *
     * @return array{logged: int, handoffs_queued: int}
     */
    public function processTeamMessagesAfterTask(Project $project, ProjectTask $task, string $workspacePath, int $stageProgress): array
    {
        $messages = $this->readMessages($workspacePath);
        if ($messages === []) {
            return ['logged' => 0, 'handoffs_queued' => 0];
        }

        $employeesBySlug = AiEmployee::query()->onFloor((int) $project->floor)->get()->keyBy('slug');
        $employeesByLowerName = $employeesBySlug->keyBy(fn (AiEmployee $e): string => strtolower($e->name));

        $senderEmployee = $task->employee;
        $senderSlug = (string) ($senderEmployee?->slug ?? '');
        $logged = 0;
        $handoffsQueued = 0;
        $modified = false;

        $existingHandoffs = $project->tasks()
            ->where('title', 'like', 'Kolaborasi @%')
            ->count();

        foreach ($messages as $idx => $msg) {
            $status = strtolower(trim((string) ($msg['status'] ?? 'open')));
            $type = strtolower(trim((string) ($msg['type'] ?? 'info')));
            $text = trim((string) ($msg['message'] ?? ''));
            if ($text === '') {
                continue;
            }

            $fromRaw = strtolower(trim((string) ($msg['from'] ?? $senderSlug)));
            $toRaw = strtolower(trim((string) ($msg['to'] ?? '')));

            /** @var ?AiEmployee $fromEmp */
            $fromEmp = $employeesBySlug->get($fromRaw) ?? $employeesByLowerName->get($fromRaw) ?? $senderEmployee;
            /** @var ?AiEmployee $toEmp */
            $toEmp = $employeesBySlug->get($toRaw) ?? $employeesByLowerName->get($toRaw);

            // Log newly resolved replies cleanly into Team Chat
            if (in_array($status, ['resolved', 'done'], true) && empty($msg['reply_logged_at']) && trim((string) ($msg['reply'] ?? '')) !== '') {
                $replyText = trim((string) $msg['reply']);
                $replier = $toEmp ?? $senderEmployee;
                $targetLabel = $fromEmp?->name ?? 'Tim';

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $task->id,
                    'employee_slug' => $replier?->slug ?? $senderSlug,
                    'employee_name' => $replier?->name ?? 'Karyawan AI',
                    'role_title' => $replier?->title ?? 'Kolaborasi Tim',
                    'level' => 'success',
                    'progress' => $stageProgress,
                    'file_ref' => trim((string) ($msg['file'] ?? '')) ?: null,
                    'message' => "Balasan ke @{$targetLabel}: ".Str::limit($replyText, 240),
                ]);
                $messages[$idx]['reply_logged_at'] = now()->toIso8601String();
                $modified = true;
                $logged++;

                continue;
            }

            // Log brand-new open messages into live Team Chat
            if (empty($msg['logged_at'])) {
                $toLabel = $toEmp?->name ?? ($toRaw !== '' ? ucfirst($toRaw) : 'Tim');
                $prefix = in_array($type, ['fix_request', 'blocker', 'error'], true)
                    ? "Minta perbaikan ke @{$toLabel}: "
                    : "Pesan ke @{$toLabel}: ";

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $task->id,
                    'employee_slug' => $fromEmp?->slug ?? $senderSlug,
                    'employee_name' => $fromEmp?->name ?? 'Karyawan AI',
                    'role_title' => $fromEmp?->title ?? 'Kolaborasi Tim',
                    'level' => in_array($type, ['fix_request', 'blocker', 'error'], true) ? 'warning' : 'info',
                    'progress' => $stageProgress,
                    'file_ref' => trim((string) ($msg['file'] ?? '')) ?: null,
                    'message' => $prefix.Str::limit($text, 240),
                ]);

                $messages[$idx]['logged_at'] = now()->toIso8601String();
                $modified = true;
                $logged++;
            }

            // Automatically schedule a peer-fix task if open blocker/fix_request targets a valid teammate.
            // Auditors (`qa`, `security`, `ugc_reviewer`, `ugc_qc`) already trigger structured `Perbaikan`
            // tasks on `VERDICT: FAIL`, so never double-queue a redundant `Kolaborasi` task from them,
            // and never stack another revision task if the target teammate already has one Pending/Running.
            $auditorSlugs = ['qa', 'security', 'ugc_reviewer', 'ugc_qc'];
            $isFromAuditor = in_array($senderSlug, $auditorSlugs, true) || in_array($fromRaw, $auditorSlugs, true);
            $targetHasActiveRevision = $toEmp instanceof AiEmployee && $project->tasks()
                ->where('employee_id', $toEmp->id)
                ->where('stage', 'revision')
                ->whereIn('status', [TaskStatus::Pending, TaskStatus::Running])
                ->exists();

            $isActionableFix = in_array($type, ['fix_request', 'blocker', 'error'], true)
                && ! in_array($status, ['resolved', 'closed', 'done'], true)
                && empty($msg['handoff_task_id'])
                && $toEmp instanceof AiEmployee
                && $toEmp->slug !== $senderSlug
                && ! $isFromAuditor
                && ! $targetHasActiveRevision
                && ! in_array($toEmp->slug, $auditorSlugs, true);

            if ($isActionableFix && $existingHandoffs < self::MAX_PEER_HANDOFFS_PER_PROJECT) {
                $fromLabel = $fromEmp?->name ?? 'Rekan Tim';
                $fileNote = trim((string) ($msg['file'] ?? '')) !== '' ? "\nFile terkait: `".trim((string) $msg['file']).'`' : '';
                $msgId = (string) ($msg['id'] ?? ('MSG-'.($idx + 1)));

                $peerTask = ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $toEmp->id,
                    'stage' => 'revision',
                    'title' => "Kolaborasi @{$toEmp->name} (dari {$fromLabel} • {$msgId})",
                    'instructions' => "Permintaan kolaborasi / perbaikan langsung dari **{$fromLabel}** (`{$msgId}`):\n{$text}{$fileNote}\n\nSetelah selesai diperbaiki & diverifikasi, perbarui `docs/TEAM_MESSAGES.json` untuk `{$msgId}` menjadi `\"status\": \"resolved\"` dengan ringkasan `\"reply\"` agar {$fromLabel} bisa melanjutkan lancar.",
                    'status' => TaskStatus::Pending,
                    'iteration' => $task->iteration + 1,
                ]);

                // If sender is a builder/producer blocked by a teammate, re-queue sender right after teammate finishes
                if ($fromEmp instanceof AiEmployee && in_array($fromEmp->slug, ['backend', 'mobile', 'uiux', 'ugc_producer'], true)) {
                    $existingPendingSender = $project->tasks()
                        ->where('employee_id', $fromEmp->id)
                        ->where('status', TaskStatus::Pending)
                        ->orderBy('id')
                        ->first();
                    if ($existingPendingSender instanceof ProjectTask) {
                        if ($existingPendingSender->iteration < $peerTask->iteration) {
                            $existingPendingSender->update(['iteration' => $peerTask->iteration]);
                        }
                    } else {
                        ProjectTask::query()->create([
                            'project_id' => $project->id,
                            'employee_id' => $fromEmp->id,
                            'stage' => 'revision',
                            'title' => "Lanjut Kerja {$fromEmp->name} Pasca-Kolaborasi {$toEmp->name}",
                            'instructions' => "Rekan Anda ({$toEmp->name}) telah menyelesaikan permintaan `{$msgId}` di `docs/TEAM_MESSAGES.json`. Baca balasan `reply` dari {$toEmp->name}, lalu lanjutkan & tuntaskan seluruh pekerjaan Anda sekaligus hingga 100% beres.",
                            'status' => TaskStatus::Pending,
                            'iteration' => $peerTask->iteration,
                        ]);
                    }
                }

                $messages[$idx]['handoff_task_id'] = $peerTask->id;
                $modified = true;
                $existingHandoffs++;
                $handoffsQueued++;
            }
        }

        if ($modified) {
            $this->writeMessages($workspacePath, $messages);
        }

        return ['logged' => $logged, 'handoffs_queued' => $handoffsQueued];
    }

    /**
     * Autonomous Boss Supervisor ("Bos Alwi • Komando Otomatis") recovery when a task encounters
     * an unexpected runtime/build/API error: logs clear coordination in Team Chat and routes
     * a targeted self-healing fix without pausing for manual intervention (zero overhead on happy path!).
     */
    public function escalateErrorToSupervisor(
        Project $project,
        ProjectTask $failedTask,
        string $errorSummary,
        string $workspacePath,
        int $stageProgress
    ): bool {
        $existingSupervisorFixes = $project->tasks()
            ->where('title', 'like', 'Auto-Recovery Bos:%')
            ->count();

        if ($existingSupervisorFixes >= 3) {
            return false;
        }

        $ownerName = '';
        try {
            $ownerName = trim((string) (app(BrandSettingsService::class)->get()['owner_name'] ?? ''));
        } catch (\Throwable) {
            $ownerName = '';
        }
        if ($ownerName === '') {
            $ownerName = trim((string) config('kantor.admin.name', 'Bos Alwi')) ?: 'Bos Alwi';
        }
        $empSlug = (string) ($failedTask->employee?->slug ?? '');
        $empName = (string) ($failedTask->employee?->name ?? 'Karyawan AI');
        $cleanErr = Str::limit(trim($errorSummary), 260);

        // Route cross-role errors to the right specialist automatically
        $targetSlug = $empSlug;
        if ($empSlug === 'mobile' && preg_match('/api\/v1|SQLSTATE|500 Internal|laravel|backend-api|Connection refused/i', $cleanErr) === 1) {
            $targetSlug = 'backend';
        } elseif ($empSlug === 'ugc_producer' && preg_match('/UGC_SCRIPT|voiceover_text|naskah|script/i', $cleanErr) === 1) {
            $targetSlug = 'ugc_script';
        }

        $targetEmp = AiEmployee::query()
            ->onFloor((int) $project->floor)
            ->where('slug', $targetSlug)
            ->first() ?? $failedTask->employee;

        if (! $targetEmp instanceof AiEmployee) {
            return false;
        }

        $messages = $this->readMessages($workspacePath);
        $msgId = 'AUTO-'.str_pad((string) (count($messages) + 1), 2, '0', STR_PAD_LEFT);
        $messages[] = [
            'id' => $msgId,
            'from' => 'owner',
            'from_name' => $ownerName,
            'to' => $targetEmp->slug,
            'type' => 'fix_request',
            'message' => "Kendala pada tugas {$empName}: {$cleanErr}. Tolong langsung perbaiki sampai bersih.",
            'status' => 'open',
            'logged_at' => now()->toIso8601String(),
        ];
        $this->writeMessages($workspacePath, $messages);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $failedTask->id,
            'employee_slug' => 'owner',
            'employee_name' => $ownerName,
            'role_title' => 'Komando Otomatis',
            'level' => 'warning',
            'progress' => $stageProgress,
            'message' => "{$empName} mengalami kendala ({$cleanErr}) → {$ownerName} otomatis menugaskan @{$targetEmp->name} untuk memperbaiki lalu melanjutkan tanpa berhenti.",
        ]);

        if ($targetEmp->slug === $empSlug) {
            $failedTask->update([
                'status' => TaskStatus::Pending,
                'instructions' => trim((string) $failedTask->instructions)."\n\n## ARAHAN AUTO-RECOVERY {$ownerName} ({$msgId})\nPercobaan sebelumnya gagal dengan error:\n`{$cleanErr}`\nPerbaiki akar error tersebut secara langsung lalu selesaikan tugas dengan cepat & bersih.",
                'output_summary' => "Auto-Recovery {$ownerName}: memperbaiki error lalu melanjutkan...",
            ]);
        } else {
            $prereqIteration = max(1, (int) $failedTask->iteration);
            ProjectTask::query()->create([
                'project_id' => $project->id,
                'employee_id' => $targetEmp->id,
                'stage' => 'building',
                'title' => "Auto-Recovery Bos: @{$targetEmp->name} (untuk {$empName})",
                'instructions' => "{$empName} terhambat error berikut:\n`{$cleanErr}`\nSegera perbaiki bagian Anda ({$targetEmp->name}) secara tuntas, verifikasi berjalan normal, dan tandai `{$msgId}` sebagai `resolved` di `docs/TEAM_MESSAGES.json`.",
                'status' => TaskStatus::Pending,
                'iteration' => $prereqIteration,
            ]);
            $failedTask->update([
                'status' => TaskStatus::Pending,
                'iteration' => $prereqIteration + 1,
                'output_summary' => "Menunggu @{$targetEmp->name} memperbaiki error sesuai arahan {$ownerName}...",
            ]);
        }

        return true;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function readMessages(string $workspacePath): array
    {
        if ($workspacePath === '') {
            return [];
        }
        $path = rtrim($workspacePath, '/').'/'.self::MESSAGES_REL_PATH;
        if (! File::isFile($path)) {
            return [];
        }
        $decoded = json_decode((string) File::get($path), true);
        if (! is_array($decoded)) {
            return [];
        }
        $list = $decoded['messages'] ?? $decoded;
        if (! is_array($list)) {
            return [];
        }

        return array_values(array_filter($list, 'is_array'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     */
    public function writeMessages(string $workspacePath, array $messages): void
    {
        $path = rtrim($workspacePath, '/').'/'.self::MESSAGES_REL_PATH;
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode(['messages' => array_values($messages)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
