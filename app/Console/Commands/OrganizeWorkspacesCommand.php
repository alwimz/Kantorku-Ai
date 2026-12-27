<?php

namespace App\Console\Commands;

use App\Enums\ProjectStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class OrganizeWorkspacesCommand extends Command
{
    protected $signature = 'kantor:organize-workspaces {--dry-run : Simulasikan perubahan tanpa memindahkan atau menghapus folder}';

    protected $description = 'Merapikan folder workspace lokal per lantai, membuang sisa folder uji PHPUnit dan proyek yang sudah dihapus';

    public function handle(): int
    {
        $base = rtrim((string) config('kantor.workspaces_base'), '/');
        if ($base === '' || ! File::isDirectory($base)) {
            $this->info('Direktori workspaces belum ada.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $moved = 0;
        $skippedActive = 0;
        $removedJunk = 0;
        $archivedOrphans = 0;

        $projects = Project::query()->orderBy('id')->get();
        $protectedPaths = [];

        foreach ($projects as $project) {
            $currentPath = rtrim((string) $project->workspace_path, '/');
            $isAutopilot = $project->isAutopilot();
            $targetPath = Project::buildWorkspacePath((int) $project->floor, (int) $project->id, (string) $project->name, $project->created_at, $isAutopilot);

            $isRunning = in_array($project->status, [
                ProjectStatus::Queued,
                ProjectStatus::Planning,
                ProjectStatus::Designing,
                ProjectStatus::Building,
                ProjectStatus::Auditing,
                ProjectStatus::NeedsRevision,
            ], true) || $project->tasks()->where('status', TaskStatus::Running)->exists();

            if ($isRunning) {
                if ($currentPath !== '') {
                    $protectedPaths[] = $currentPath;
                }
                if ($currentPath !== $targetPath) {
                    $skippedActive++;
                    $this->warn("SKIP aktif #{$project->id} ({$project->name}): sedang berjalan di {$currentPath}");
                }

                continue;
            }

            if ($isAutopilot && $project->isAutopilotGenericName()) {
                $resolvedTitle = Project::resolveContentTitleFromWorkspace($currentPath);
                if ($resolvedTitle !== null) {
                    $this->line("RENAME #{$project->id}: {$project->name} -> {$resolvedTitle}");
                    if (! $dryRun) {
                        $project->update(['name' => $resolvedTitle]);
                    }
                    $targetPath = Project::buildWorkspacePath(2, (int) $project->id, $resolvedTitle, $project->created_at, true);
                }
            }

            if ($currentPath === $targetPath) {
                $protectedPaths[] = $targetPath;

                continue;
            }

            if ($currentPath !== '' && File::isDirectory($currentPath) && ! File::exists($targetPath)) {
                $relativeTarget = ltrim(str_replace($base, '', $targetPath), '/');
                $this->line('MOVE #'.$project->id.': '.basename($currentPath).' -> '.$relativeTarget);
                if (! $dryRun) {
                    File::ensureDirectoryExists(dirname($targetPath));
                    File::moveDirectory($currentPath, $targetPath);
                    $project->update(['workspace_path' => $targetPath]);
                } else {
                    $protectedPaths[] = $currentPath;
                }
                $protectedPaths[] = $targetPath;
                $moved++;
            } elseif (! File::isDirectory($currentPath)) {
                if (! $dryRun) {
                    $project->update(['workspace_path' => $targetPath]);
                }
                $protectedPaths[] = $targetPath;
                $moved++;
            } else {
                $protectedPaths[] = $currentPath;
            }
        }

        $reservedTopDirs = ['lantai-1-software-house', 'lantai-2-studio-ugc'];

        foreach (File::directories($base) as $dir) {
            $name = basename($dir);
            if (in_array($name, $reservedTopDirs, true) || in_array($dir, $protectedPaths, true)) {
                continue;
            }

            $this->line("DELETE yatim/sisa: {$name}");
            if (! $dryRun) {
                File::deleteDirectory($dir);
            }
            $removedJunk++;
        }

        $this->info("Selesai: moved={$moved}, skipped_active={$skippedActive}, deleted={$removedJunk}");

        return self::SUCCESS;
    }
}
