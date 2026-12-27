<?php

namespace App\Services;

use App\Jobs\RecordProjectDemoJob;
use App\Models\Project;
use App\Support\Floor2ContentCatalog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class ProjectDemoVideoService
{
    public function demosBaseDir(): string
    {
        return rtrim((string) config('kantor.demos_base', storage_path('kantor-ai/demos')), '/');
    }

    /**
     * Daftar proyek dari Kantor AI (Lantai 1) dan /opt/homebrew/var/www yang siap direkam menjadi video 9:16.
     *
     * @return array<int, array<string, string>>
     */
    public function listAvailableTargets(): array
    {
        $targets = [];

        $projects = Project::query()
            ->where('floor', 1)
            ->orderByDesc('id')
            ->get(['id', 'name', 'workspace_path', 'status']);

        foreach ($projects as $project) {
            $ws = (string) $project->workspace_path;
            if ($ws === '' || ! File::isDirectory($ws)) {
                continue;
            }
            $targets[] = [
                'key' => "project:{$project->id}",
                'source_type' => 'project',
                'source_id' => (string) $project->id,
                'name' => $project->name,
                'label' => "[Kantor AI #{$project->id}] {$project->name}",
                'path' => $ws,
                'status' => $project->status->value,
            ];
        }

        return $targets;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDemos(): array
    {
        $items = $this->readIndex();

        return array_values(array_map(function (array $item): array {
            $id = (string) ($item['id'] ?? '');
            $dir = $this->demoDir($id);
            $hasVideo = $id !== '' && File::isFile("{$dir}/demo-reel-9x16.mp4");
            $hasPoster = $id !== '' && File::isFile("{$dir}/demo-poster.png");

            return [
                ...$item,
                'video_url' => $hasVideo ? route('demo-studio.stream', ['demoId' => $id]) : null,
                'download_url' => $hasVideo ? route('demo-studio.stream', ['demoId' => $id, 'download' => 1]) : null,
                'poster_url' => $hasPoster ? route('demo-studio.poster', ['demoId' => $id]) : null,
            ];
        }, $items));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function enqueueDemo(array $input): array
    {
        $targetKey = (string) ($input['target_key'] ?? '');
        $target = collect($this->listAvailableTargets())->firstWhere('key', $targetKey);
        if (! is_array($target)) {
            throw new \InvalidArgumentException('Proyek target tidak ditemukan atau folder tidak valid.');
        }

        $demoId = Str::slug((string) $target['name']).'-'.date('YmdHis').'-'.Str::lower(Str::random(4));
        $floor2Settings = app(MuseVideoService::class)->getPublicSettings();
        $voiceCharacter = trim((string) ($input['voice_character'] ?? 'auto')) ?: 'auto';
        $voiceGenderRaw = (string) ($input['voice_gender'] ?? ($floor2Settings['voice_gender'] ?? 'male'));
        if (! in_array($voiceGenderRaw, ['male', 'female'], true)) {
            $voiceGenderRaw = (string) ($floor2Settings['voice_gender'] ?? 'male');
        }
        $voiceGender = Floor2ContentCatalog::resolveGenderFromCharacter($voiceCharacter, $voiceGenderRaw);
        $voice = $voiceGender === 'female' ? 'id-ID-GadisNeural' : 'id-ID-ArdiNeural';
        $ttsProvider = in_array((string) ($input['tts_provider'] ?? 'elevenlabs'), ['elevenlabs', 'edge_tts', 'auto'], true)
            ? (string) ($input['tts_provider'] ?? 'elevenlabs')
            : 'elevenlabs';
        $watermarkText = trim((string) ($input['watermark_text'] ?? $floor2Settings['watermark_text'] ?? ''));
        $duration = max(12, min(120, (int) ($input['duration'] ?? 30)));
        $mode = in_array((string) ($input['mode'] ?? 'combo'), ['auto', 'combo', 'desktop', 'desktop_web', 'desktop_admin', 'mobile'], true)
            ? (string) ($input['mode'] ?? 'combo')
            : 'combo';
        $shortProjectName = trim((string) explode('—', (string) $target['name'])[0]);
        $defaultHook = match ($mode) {
            'mobile' => "Demo Live Aplikasi Mobile {$shortProjectName}",
            'desktop_web' => "Demo Live Website {$shortProjectName}",
            'desktop_admin', 'desktop' => "Panel Admin {$shortProjectName} Rapi & Real-Time!",
            default => "Sistem {$shortProjectName} Rapi & Siap Pakai Bisnis!",
        };

        $entry = [
            'id' => $demoId,
            'project_name' => (string) $target['name'],
            'source_key' => $targetKey,
            'workspace_path' => (string) $target['path'],
            'prompt_text' => trim((string) ($input['prompt_text'] ?? '')),
            'hook_text' => trim((string) ($input['hook_text'] ?? '')) ?: $defaultHook,
            'cta_text' => trim((string) ($input['cta_text'] ?? '')) ?: 'Mau dibuatkan sistem seperti ini? DM / WhatsApp!',
            'voice' => $voice,
            'voice_gender' => $voiceGender,
            'voice_character' => $voiceCharacter,
            'tts_provider' => $ttsProvider,
            'watermark_text' => $watermarkText,
            'duration' => $duration,
            'duration_target' => $duration,
            'mode' => $mode,
            'status' => 'queued',
            'scenes_count' => 0,
            'error' => null,
            'created_at' => now()->toIso8601String(),
        ];

        $items = $this->readIndex();
        array_unshift($items, $entry);
        $this->writeIndex(array_slice($items, 0, 40));

        RecordProjectDemoJob::dispatch($demoId)->onQueue('builds');

        return $entry;
    }

    public function runRecording(string $demoId): void
    {
        $entry = $this->findDemo($demoId);
        if ($entry === null) {
            return;
        }

        $this->updateDemo($demoId, ['status' => 'running', 'error' => null]);

        $outDir = $this->demoDir($demoId);
        File::ensureDirectoryExists($outDir);

        $orchestratorScript = base_path('storage/kantor-ai/tools/run_video_demo_project.mjs');
        $nodeBin = File::exists('/opt/homebrew/bin/node') ? '/opt/homebrew/bin/node' : 'node';
        $childEnv = AgyRunnerService::buildSanitizedChildEnv((string) ($_SERVER['HOME'] ?? getenv('HOME') ?: '/tmp'));
        $childEnv['KANTOR_TTS_PROVIDER'] = (string) ($entry['tts_provider'] ?? 'elevenlabs');
        if (trim((string) ($entry['voice_character'] ?? 'auto')) !== '' && ($entry['voice_character'] ?? 'auto') !== 'auto') {
            $childEnv['KANTOR_VOICE_CHARACTER'] = (string) $entry['voice_character'];
        }
        if (trim((string) ($entry['watermark_text'] ?? '')) !== '') {
            $childEnv['KANTOR_WATERMARK_TEXT'] = (string) $entry['watermark_text'];
        }

        try {
            $proc = new Process(
                command: [
                    $nodeBin,
                    $orchestratorScript,
                    '--workspace',
                    (string) $entry['workspace_path'],
                    '--out',
                    $outDir,
                    '--mode',
                    (string) ($entry['mode'] ?? 'auto'),
                    '--prompt',
                    (string) ($entry['prompt_text'] ?? ''),
                    '--hook',
                    (string) ($entry['hook_text'] ?? ''),
                    '--cta',
                    (string) ($entry['cta_text'] ?? ''),
                    '--voice',
                    (string) ($entry['voice'] ?? 'id-ID-ArdiNeural'),
                    '--tts-provider',
                    (string) ($entry['tts_provider'] ?? 'elevenlabs'),
                    '--voice-character',
                    (string) ($entry['voice_character'] ?? 'auto'),
                    '--watermark',
                    (string) ($entry['watermark_text'] ?? ''),
                    '--duration',
                    (string) ((int) ($entry['duration'] ?? 24)),
                    '--name',
                    (string) $entry['project_name'],
                ],
                cwd: base_path(),
                env: $childEnv,
                timeout: 1150,
            );
            $proc->run();
            if (! $proc->isSuccessful()) {
                throw new \RuntimeException(trim($proc->getErrorOutput() ?: $proc->getOutput() ?: 'Gagal merekam demo di Kantor AI Studio Engine.'));
            }

            $resultPath = "{$outDir}/result.json";
            $meta = File::isFile($resultPath) ? json_decode((string) File::get($resultPath), true) : [];
            File::deleteDirectory("{$outDir}/engine-out/.frames");

            $this->updateDemo($demoId, [
                'status' => 'completed',
                'engine' => $meta['engine'] ?? 'kantor-ai/demo-engine',
                'hook_text' => $meta['hook_text'] ?? $entry['hook_text'],
                'cta_text' => $meta['cta_text'] ?? $entry['cta_text'],
                'scenes_count' => $meta['scenes_count'] ?? 4,
                'duration_sec' => $meta['duration_sec'] ?? (int) ($entry['duration'] ?? 30),
                'narration' => $meta['narration'] ?? null,
                'error' => null,
            ]);
        } catch (ProcessTimedOutException) {
            $this->updateDemo($demoId, [
                'status' => 'failed',
                'error' => 'Proses perekaman & render video melebihi batas waktu (19 menit). Coba durasi ~30–60 dtk atau rekam ulang.',
            ]);
        } catch (Throwable $e) {
            $this->updateDemo($demoId, [
                'status' => 'failed',
                'error' => Str::limit($e->getMessage(), 320),
            ]);
        }
    }

    public function findDemo(string $demoId): ?array
    {
        foreach ($this->readIndex() as $item) {
            if (($item['id'] ?? '') === $demoId) {
                return $item;
            }
        }

        return null;
    }

    public function deleteDemo(string $demoId): void
    {
        $filtered = array_values(array_filter(
            $this->readIndex(),
            fn (array $item): bool => ($item['id'] ?? '') !== $demoId
        ));
        $this->writeIndex($filtered);
        File::deleteDirectory($this->demoDir($demoId));
    }

    public function demoDir(string $demoId): string
    {
        $clean = trim($demoId);
        if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,120}$/', $clean) !== 1) {
            throw new \InvalidArgumentException('ID demo tidak valid.');
        }

        return $this->demosBaseDir().'/'.$clean;
    }

    private function looksLikeRunnableProject(string $dir): bool
    {
        foreach ([
            'artisan',
            'backend/artisan',
            'backend-api/artisan',
            'web/artisan',
            'package.json',
            'index.html',
            'dist/index.html',
            'public/index.html',
            'build/index.html',
            'build/web/index.html',
            'mobile/build/web/index.html',
            'mobile-app/build/web/index.html',
        ] as $rel) {
            if (File::isFile("{$dir}/{$rel}")) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readIndex(): array
    {
        $path = $this->demosBaseDir().'/index.json';
        if (! File::isFile($path)) {
            return [];
        }
        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    public function markFailed(string $demoId, string $errorMessage): void
    {
        $this->updateDemo($demoId, [
            'status' => 'failed',
            'error' => AgyRunnerService::sanitizeErrorMessage($errorMessage),
            'finished_at' => now('Asia/Jakarta')->toIso8601String(),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function writeIndex(array $items): void
    {
        $base = $this->demosBaseDir();
        File::ensureDirectoryExists($base);
        $path = "{$base}/index.json";
        $fp = @fopen($path, 'c+');
        if ($fp !== false) {
            if (@flock($fp, LOCK_EX)) {
                ftruncate($fp, 0);
                rewind($fp);
                fwrite($fp, (string) json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                fflush($fp);
                @flock($fp, LOCK_UN);
            }
            fclose($fp);

            return;
        }
        File::put($path, json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<string, mixed>  $patch
     */
    private function updateDemo(string $demoId, array $patch): void
    {
        $items = $this->readIndex();
        foreach ($items as $idx => $item) {
            if (($item['id'] ?? '') === $demoId) {
                $items[$idx] = [...$item, ...$patch];
                break;
            }
        }
        $this->writeIndex($items);
    }
}
