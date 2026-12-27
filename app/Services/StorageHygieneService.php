<?php

namespace App\Services;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Safe Storage & Memory Hygiene Service for Local PC & Cloud VPS.
 * Cleans multi-GB stateless CLI transcripts, per-account caches, old NDJSON logs,
 * and disposable build intermediates WITHOUT ever touching OAuth tokens, source code,
 * final MP4s/designs/APKs, or active running tasks.
 */
class StorageHygieneService
{
    /**
     * Execute safe garbage & cache cleanup and return reclaimed byte metrics.
     *
     * @return array{
     *     freed_bytes: int,
     *     freed_mb: float,
     *     accounts_cleaned: int,
     *     workspaces_slimmed: int,
     *     logs_deleted: int,
     *     temp_deleted: int
     * }
     */
    public function prune(int $accountHours = 4, int $workspaceHours = 12, int $logHours = 48): array
    {
        $freedBytes = 0;
        $accountsCleaned = 0;
        $workspacesSlimmed = 0;
        $logsDeleted = 0;
        $tempDeleted = 0;

        $accountCutoff = time() - (max(1, $accountHours) * 3600);
        $workspaceCutoff = time() - (max(1, $workspaceHours) * 3600);
        $logCutoff = time() - (max(1, $logHours) * 3600);

        // 1. Prune stateless CLI conversation/brain caches & duplicated per-account caches (100% OAuth-safe)
        $accountsRoot = storage_path('kantor-ai/accounts');
        if (File::isDirectory($accountsRoot)) {
            foreach (File::directories($accountsRoot) as $accDir) {
                $accFreed = 0;

                // Old CLI one-shot conversations, brain scratch frames, and CLI logs
                foreach ([
                    "{$accDir}/.gemini/antigravity-cli/conversations",
                    "{$accDir}/.gemini/antigravity-cli/brain",
                    "{$accDir}/.gemini/antigravity-cli/log",
                ] as $cliCacheDir) {
                    $accFreed += $this->deleteEntriesOlderThan($cliCacheDir, $accountCutoff);
                }

                // Safe per-account language-server / OS caches (PUB_CACHE & NPM/Composer are now shared!)
                foreach ([
                    "{$accDir}/.dartServer",
                    "{$accDir}/Library/Caches",
                    "{$accDir}/.pub-cache",
                    "{$accDir}/.npm/_cacache",
                ] as $dupCacheDir) {
                    if (File::isDirectory($dupCacheDir) && @filemtime($dupCacheDir) <= $accountCutoff) {
                        $accFreed += $this->directorySize($dupCacheDir);
                        @File::deleteDirectory($dupCacheDir);
                    }
                }

                if ($accFreed > 0) {
                    $accountsCleaned++;
                    $freedBytes += $accFreed;
                }
            }
        }

        // 2. Slim disposable intermediates inside completed/failed workspaces (preserves code, MP4, APK, & build/web preview!)
        $inactiveProjects = Project::query()
            ->whereIn('status', [ProjectStatus::Completed->value, ProjectStatus::Failed->value])
            ->get(['id', 'workspace_path', 'updated_at']);

        foreach ($inactiveProjects as $proj) {
            $ws = trim((string) $proj->workspace_path);
            if ($ws === '' || ! File::isDirectory($ws)) {
                continue;
            }
            $lastTouched = $proj->updated_at ? $proj->updated_at->getTimestamp() : (int) @filemtime($ws);
            if ($lastTouched > $workspaceCutoff) {
                continue;
            }

            $wsFreed = 0;
            foreach ([
                "{$ws}/scratch",
                "{$ws}/.dart_tool",
                "{$ws}/mobile-app/.dart_tool",
                "{$ws}/mobile-app/build/app/intermediates",
                "{$ws}/mobile-app/build/app/tmp",
                "{$ws}/mobile-app/android/.gradle",
                "{$ws}/node_modules/.cache",
                "{$ws}/node_modules/.vite",
                "{$ws}/frontend/node_modules/.cache",
            ] as $disposableDir) {
                if (File::isDirectory($disposableDir)) {
                    $wsFreed += $this->directorySize($disposableDir);
                    @File::deleteDirectory($disposableDir);
                }
            }

            if ($wsFreed > 0) {
                $workspacesSlimmed++;
                $freedBytes += $wsFreed;
            }
        }

        // 3. Prune old NDJSON run logs, prompt snapshots, and stale failover checkpoints
        foreach ([
            storage_path('kantor-ai/logs'),
            storage_path('kantor-ai/checkpoints'),
        ] as $logDir) {
            if (! File::isDirectory($logDir)) {
                continue;
            }
            foreach (File::files($logDir) as $file) {
                if ($file->getMTime() <= $logCutoff) {
                    $freedBytes += (int) $file->getSize();
                    if (@unlink($file->getPathname())) {
                        $logsDeleted++;
                    }
                }
            }
        }

        // 4. Clean stale /tmp/kantor-* & /tmp/remotion-* temp artifacts (> 2 hours old)
        $tmpCutoff = time() - 7200;
        $sysTmp = sys_get_temp_dir();
        foreach (glob($sysTmp.'/kantor-*') ?: [] as $tmpItem) {
            if ((int) @filemtime($tmpItem) <= $tmpCutoff) {
                if (is_dir($tmpItem)) {
                    $freedBytes += $this->directorySize($tmpItem);
                    @File::deleteDirectory($tmpItem);
                } else {
                    $freedBytes += (int) @filesize($tmpItem);
                    @unlink($tmpItem);
                }
                $tempDeleted++;
            }
        }

        // 5. Compact SQLite WAL & query planner statistics without locking readers
        try {
            if (config('database.default') === 'sqlite') {
                DB::statement('PRAGMA optimize');
                DB::statement('PRAGMA wal_checkpoint(TRUNCATE)');
            }
        } catch (\Throwable) {
            // Safe no-op if DB is busy
        }

        return [
            'freed_bytes' => $freedBytes,
            'freed_mb' => round($freedBytes / 1048576, 1),
            'accounts_cleaned' => $accountsCleaned,
            'workspaces_slimmed' => $workspacesSlimmed,
            'logs_deleted' => $logsDeleted,
            'temp_deleted' => $tempDeleted,
        ];
    }

    private function deleteEntriesOlderThan(string $dir, int $cutoffTimestamp): int
    {
        if (! File::isDirectory($dir)) {
            return 0;
        }
        $freed = 0;
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $dir.'/'.$entry;
            $mtime = (int) @filemtime($full);
            if ($mtime > $cutoffTimestamp) {
                continue;
            }
            if (is_dir($full) && ! is_link($full)) {
                $freed += $this->directorySize($full);
                @File::deleteDirectory($full);
            } else {
                $freed += (int) @filesize($full);
                @unlink($full);
            }
        }

        return $freed;
    }

    private function directorySize(string $dir): int
    {
        if (! File::isDirectory($dir)) {
            return 0;
        }
        $bytes = 0;
        try {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($it as $info) {
                if ($info->isFile()) {
                    $bytes += (int) $info->getSize();
                }
            }
        } catch (\Throwable) {
            // Ignore unreadable transient files
        }

        return $bytes;
    }
}
