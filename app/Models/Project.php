<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use Carbon\CarbonInterface;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'slug',
    'floor',
    'workspace_path',
    'repo_url',
    'target_type',
    'stack_config_json',
    'brief',
    'status',
    'current_stage',
    'revision_count',
    'max_revisions',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'target_type' => ProjectTargetType::class,
            'stack_config_json' => 'array',
            'status' => ProjectStatus::class,
            'revision_count' => 'integer',
            'max_revisions' => 'integer',
        ];
    }

    /**
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeOnFloor(Builder $query, int $floor): Builder
    {
        return $query->where('floor', $floor);
    }

    /**
     * @return HasMany<ProjectTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class);
    }

    /**
     * @return HasMany<TaskArtifact, $this>
     */
    public function artifacts(): HasMany
    {
        return $this->hasMany(TaskArtifact::class);
    }

    /**
     * @return HasMany<AuditFinding, $this>
     */
    public function auditFindings(): HasMany
    {
        return $this->hasMany(AuditFinding::class);
    }

    /**
     * @return HasMany<ProjectRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ProjectRevision::class);
    }

    /**
     * @return HasMany<TaskLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(TaskLog::class);
    }

    /**
     * @return HasMany<ProjectChatMessage, $this>
     */
    public function chatMessages(): HasMany
    {
        return $this->hasMany(ProjectChatMessage::class);
    }

    public static function floorWorkspaceDir(int $floor): string
    {
        return $floor === 2 ? 'lantai-2-studio-ugc' : 'lantai-1-software-house';
    }

    public static function buildWorkspaceFolderName(int $projectId, string $name, ?CarbonInterface $createdAt = null, bool $isAutopilot = false): string
    {
        $datePrefix = ($createdAt ?? now())->format('Y-m-d');
        $cleanName = Str::slug($name);
        $slugName = $cleanName !== '' ? $cleanName : 'proyek';

        $baseFolder = $isAutopilot
            ? "autopilot-{$datePrefix}/{$slugName}"
            : "{$datePrefix}_{$slugName}";

        $conflictExists = self::query()
            ->where('id', '!=', $projectId)
            ->where(function (Builder $query) use ($baseFolder): void {
                $query->where('workspace_path', 'like', '%/'.$baseFolder)
                    ->orWhere('workspace_path', $baseFolder);
            })
            ->exists();

        return $conflictExists ? "{$baseFolder}-{$projectId}" : $baseFolder;
    }

    public static function buildWorkspacePath(int $floor, int $projectId, string $name, ?CarbonInterface $createdAt = null, bool $isAutopilot = false): string
    {
        $base = rtrim((string) config('kantor.workspaces_base'), '/');

        return $base.'/'.self::floorWorkspaceDir($floor).'/'.self::buildWorkspaceFolderName($projectId, $name, $createdAt, $isAutopilot);
    }

    public function isAutopilot(): bool
    {
        return (int) $this->floor === 2
            && (($this->stack_config_json['preset'] ?? null) === 'ugc_autopilot' || $this->isAutopilotGenericName());
    }

    public function relativeWorkspaceLabel(): string
    {
        $path = trim((string) $this->workspace_path);
        if ($path === '') {
            return self::floorWorkspaceDir((int) $this->floor).'/'.self::buildWorkspaceFolderName((int) $this->id, (string) $this->name, $this->created_at, $this->isAutopilot());
        }

        $base = rtrim((string) config('kantor.workspaces_base'), '/').'/';
        if (str_starts_with($path, $base)) {
            return substr($path, strlen($base));
        }

        return basename($path);
    }

    public function isAutopilotGenericName(): bool
    {
        return (bool) preg_match('/^Autopilot\b/i', trim((string) $this->name));
    }

    public static function resolveContentTitleFromWorkspace(string $workspacePath): ?string
    {
        $root = rtrim($workspacePath, '/');
        if ($root === '' || ! File::isDirectory($root)) {
            return null;
        }

        $planPath = "{$root}/docs/UGC_VIDEO_PLAN.json";
        if (File::isFile($planPath)) {
            $decoded = json_decode((string) File::get($planPath), true);
            if (is_array($decoded)) {
                foreach (['content_title', 'product_name', 'title', 'topic'] as $key) {
                    $cleaned = self::cleanExtractedContentTitle((string) ($decoded[$key] ?? ''));
                    if ($cleaned !== null) {
                        return $cleaned;
                    }
                }
            }
        }

        $docCandidates = [
            "{$root}/docs/CAPTION_PACK.md",
            "{$root}/docs/UGC_SCRIPT.md",
            "{$root}/docs/UGC_BRIEF.md",
            "{$root}/docs/POSTING_PACK.md",
            "{$root}/docs/TOPIC_RESEARCH.md",
        ];

        foreach ($docCandidates as $docPath) {
            if (! File::isFile($docPath)) {
                continue;
            }
            $lines = array_slice(preg_split('/\R/', (string) File::get($docPath)) ?: [], 0, 20);
            foreach ($lines as $line) {
                if (preg_match('/^\s*(?:[-*]\s*)?\*{0,2}(?:Judul(?:\s+Konten)?|Topik(?:\s+(?:Konten|Video|Terpilih))?|Produk(?:\s+Utama)?)\s*:?\*{0,2}\s*:?\s*(.+)$/i', $line, $m)) {
                    $cleaned = self::cleanExtractedContentTitle($m[1]);
                    if ($cleaned !== null) {
                        return $cleaned;
                    }
                }
            }
        }

        foreach ($docCandidates as $docPath) {
            if (! File::isFile($docPath)) {
                continue;
            }
            $lines = array_slice(preg_split('/\R/', (string) File::get($docPath)) ?: [], 0, 8);
            foreach ($lines as $line) {
                if (preg_match('/^\s*#\s+(.+?)\s+[—–-]\s+(.+)$/u', $line, $m)) {
                    $cleaned = self::cleanExtractedContentTitle($m[2]);
                    if ($cleaned !== null) {
                        return $cleaned;
                    }
                }
            }
        }

        return null;
    }

    private static function cleanExtractedContentTitle(string $raw): ?string
    {
        $text = trim($raw);
        $text = str_replace(['`', '*'], '', $text);
        $text = trim($text, " \t\n\r\0\x0B\"'“”");
        $text = preg_replace('/\s*\([^)]*(?:docs\/|Nov\s+\d{4}|Fl\.?\s*Oz|\d+\s*g|2d_|3d_|Sisi Mistis|Mitos Mistis|Komedi Situasi|Menjelang|Catatan Penghujung)[^)]*\)\s*/i', ' ', $text) ?? $text;
        $text = preg_replace('/\s*\((?:30g|50g|100ml|2026)[^)]*\)\s*$/i', '', $text) ?? $text;
        $text = preg_replace('/\s*[—–-]\s*Autopilot\b.*$/i', '', $text) ?? $text;
        $text = preg_replace('/\s*\([^)]+\)\s*$/', '', $text) ?? $text;
        $text = preg_replace('/^[\/|•\-–—:\s]+/u', '', $text) ?? $text;
        $text = preg_replace('/^(?:Kerja|Kisah Malam|Topik Utama|Judul Utama|Topik Terpilih|Judul Konten|Solusi Produk Fisik|Utama)\s*:\s*/iu', '', $text) ?? $text;
        if (preg_match('/^(?:Kisah|Cerita|Parabel|Filosofi|Analogi|Misteri|Rahasia|Pelajaran)\b[^:]{2,45}:\s*(.{16,})$/iu', $text, $colonMatch)) {
            $text = trim($colonMatch[1]);
        }
        $text = preg_replace('/^(?:Kisah Malam)\s*["“]?(.+?)["”]?$/i', 'Kisah Malam $1', $text) ?? $text;
        $text = trim((string) preg_replace('/\s+/', ' ', $text), " \t\n\r\0\x0B\"'“”-");

        if ($text === '' || mb_strlen($text) < 4) {
            return null;
        }

        if (preg_match('/^(?:Autopilot|Kantor AI|Non-Produk|Video|Gambar|Carousel|TikTok|UGC_SCRIPT|POSTING_PACK|CAPTION_PACK|30 Nov)/i', $text)) {
            return null;
        }

        if (mb_strlen($text) > 88) {
            $cut = mb_substr($text, 0, 88);
            $lastSpace = mb_strrpos($cut, ' ');
            $text = $lastSpace !== false && $lastSpace >= 28 ? mb_substr($cut, 0, $lastSpace) : $cut;
        }

        return trim($text);
    }

    public function syncAutopilotTitleAndFolder(): bool
    {
        if ((int) $this->floor !== 2 || ! $this->isAutopilotGenericName()) {
            return false;
        }

        $currentPath = rtrim((string) $this->workspace_path, '/');
        $resolvedTitle = self::resolveContentTitleFromWorkspace($currentPath);
        if ($resolvedTitle === null) {
            return false;
        }

        $targetPath = self::buildWorkspacePath(2, (int) $this->id, $resolvedTitle, $this->created_at, true);
        $updates = ['name' => $resolvedTitle];

        if ($currentPath !== '' && $currentPath !== $targetPath && File::isDirectory($currentPath) && ! File::exists($targetPath)) {
            File::ensureDirectoryExists(dirname($targetPath));
            File::moveDirectory($currentPath, $targetPath);
            $updates['workspace_path'] = $targetPath;
        } elseif (! File::exists($currentPath)) {
            $updates['workspace_path'] = $targetPath;
        }

        $this->update($updates);

        return true;
    }
}
