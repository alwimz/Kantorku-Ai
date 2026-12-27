<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectTask;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Continuous Audit-to-Skill Learning Service.
 *
 * Automatically distills every real finding from Tari (Lantai 2 Video/Design Reviewer),
 * Nadia (Content QC), Adi (Lantai 1 QA), and Ikram (Lantai 1 Security) whenever an audit
 * fails (VERDICT: FAIL), turning recurring mistakes into permanent first-pass guardrails
 * across all formats (2D, 3D, UGC, Image Design, Web, Mobile, Game) and all topics.
 */
class AuditLearningService
{
    private const MAX_RULES_PER_BUCKET = 12;

    public function storagePath(): string
    {
        return storage_path('kantor-ai/learned-audit-rules.json');
    }

    public function resolveBucket(Project $project): string
    {
        if ((int) $project->floor === 2) {
            $cfg = is_array($project->stack_config_json) ? $project->stack_config_json : [];
            $contentType = trim((string) ($cfg['content_type'] ?? 'video_ugc'));

            return 'floor2:'.($contentType !== '' ? $contentType : 'video_ugc');
        }

        return 'floor1:'.$project->target_type->value;
    }

    /**
     * Extract concise reusable guardrails from a failing audit report and persist them
     * to both JSON memory and skill reference markdown so future projects pass on Round 1.
     */
    public function learnFromAuditFailure(Project $project, ProjectTask $auditTask, string $workspacePath): int
    {
        $slug = (string) ($auditTask->employee?->slug ?? '');
        $candidates = match ($slug) {
            'ugc_reviewer' => ["{$workspacePath}/docs/VIDEO_REVIEW.md"],
            'ugc_qc' => ["{$workspacePath}/docs/QA_REPORT.md", "{$workspacePath}/docs/VIDEO_REVIEW.md"],
            'security' => ["{$workspacePath}/docs/SECURITY_AUDIT.md", "{$workspacePath}/docs/AUDIT_REPORT.md"],
            default => ["{$workspacePath}/docs/QA_REPORT.md", "{$workspacePath}/docs/AUDIT_REPORT.md"],
        };

        $rawReport = '';
        foreach ($candidates as $file) {
            if (File::isFile($file)) {
                $rawReport = (string) File::get($file);
                if (trim($rawReport) !== '') {
                    break;
                }
            }
        }

        if (trim($rawReport) === '') {
            $rawReport = (string) ($auditTask->output_summary ?? '');
        }

        $extracted = $this->extractReusableRules($rawReport);
        if ($extracted === []) {
            return 0;
        }

        $bucket = $this->resolveBucket($project);
        $store = $this->readStore();
        $existing = is_array($store[$bucket] ?? null) ? $store[$bucket] : [];

        $seenNorm = [];
        foreach ($existing as $item) {
            $seenNorm[$this->normalizeKey((string) ($item['rule'] ?? ''))] = true;
        }

        $added = 0;
        foreach ($extracted as $ruleText) {
            $norm = $this->normalizeKey($ruleText);
            if ($norm === '' || isset($seenNorm[$norm])) {
                continue;
            }
            $seenNorm[$norm] = true;
            array_unshift($existing, [
                'rule' => $ruleText,
                'auditor' => $slug !== '' ? $slug : 'auditor',
                'learned_at' => now()->toIso8601String(),
            ]);
            $added++;
        }

        if ($added === 0) {
            return 0;
        }

        $store[$bucket] = array_slice($existing, 0, self::MAX_RULES_PER_BUCKET);
        $this->writeStore($store);
        $this->syncLearnedSkillReferenceFiles($store);

        return $added;
    }

    public function promptChecklistForProject(Project $project, ?string $employeeSlug = null): ?string
    {
        if (! in_array((string) $employeeSlug, ['ugc_script', 'ugc_producer', 'uiux', 'backend', 'mobile'], true)) {
            return null;
        }

        $store = $this->readStore();
        $bucket = $this->resolveBucket($project);
        $items = is_array($store[$bucket] ?? null) ? $store[$bucket] : [];
        if ($items === []) {
            return null;
        }

        $lines = array_map(
            fn (array $row): string => '- '.trim((string) ($row['rule'] ?? '')),
            array_slice($items, 0, 8)
        );

        return "## PATOKAN OTOMATIS DARI RIWAYAT AUDIT SEBELUMNYA (`{$bucket}` — CEGAH SEJAK AWAL AGAR 0 REVISI!)\n"
            ."Poin-poin berikut pernah menjadi temuan audit pada proyek sebelumnya di format ini; terapkan prinsip umumnya secara kontekstual pada topik saat ini sejak penulisan pertama:\n"
            .implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    public function extractReusableRules(string $markdown): array
    {
        $clean = (string) preg_replace('/\[([^\]]+)\]\(file:\/\/[^)]+\)/u', '$1', $markdown);
        $clean = (string) preg_replace('/file:\/\/\S+/u', '', $clean);

        $rules = [];
        foreach (preg_split('/\R/u', $clean) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            // Heading findings e.g. "### Temuan #1 [Dinding Penampang]: ..." or "1. **Temuan #1 ...**"
            if (preg_match('/^(?:#{2,4}\s*)?(?:\d+\.\s*)?\*{0,2}(?:Temuan|Finding|Masalah|Bug|Cacat|Poin)\s*#?\d*\s*[:\-—–\[(\s]\s*(.+)$/iu', $trimmed, $m)) {
                $candidate = $this->sanitizeRuleLine($m[1]);
                if ($candidate !== null) {
                    $rules[] = $candidate;
                }

                continue;
            }

            // Bullet/numbered FAIL items
            if (preg_match('/^(?:[-*•]|\d+\.)\s+\*{0,2}\[?(?:FAIL|GAGAL|CRITICAL|HIGH|MAJOR|PERBAIKI)\]?\*{0,2}\s*[:\-—–]?\s*(.+)$/iu', $trimmed, $m)) {
                $candidate = $this->sanitizeRuleLine($m[1]);
                if ($candidate !== null) {
                    $rules[] = $candidate;
                }

                continue;
            }

            // Markdown table rows with FAIL / GAGAL
            if (str_starts_with($trimmed, '|') && preg_match('/\|\s*\*{0,2}(?:FAIL|GAGAL|BELUM)\*{0,2}\s*\|/iu', $trimmed)) {
                $cols = array_values(array_filter(array_map('trim', explode('|', trim($trimmed, '|')))));
                if (count($cols) >= 2) {
                    $candidate = $this->sanitizeRuleLine($cols[0].': '.$cols[1]);
                    if ($candidate !== null) {
                        $rules[] = $candidate;
                    }
                }
            }
        }

        return array_values(array_slice(array_unique($rules), 0, 8));
    }

    private function sanitizeRuleLine(string $raw): ?string
    {
        $text = strip_tags($raw);
        $text = str_replace(['**', '__', '`'], '', $text);
        $text = (string) preg_replace('/\b(?:LULUS|RESOLVED|TERATASI|PASS)\b.*$/iu', '', $text);
        $text = (string) preg_replace('/\s+/', ' ', $text);
        $text = trim($text, " \t\n\r\0\x0B-:;•[]()");

        if (mb_strlen($text) < 18) {
            return null;
        }

        return Str::limit($text, 190, '');
    }

    private function normalizeKey(string $text): string
    {
        $lower = Str::lower($text);
        $alnum = (string) preg_replace('/[^a-z0-9]+/u', ' ', $lower);

        return trim(mb_substr($alnum, 0, 96));
    }

    /**
     * @return array<string, list<array{rule: string, auditor: string, learned_at: string}>>
     */
    private function readStore(): array
    {
        $path = $this->storagePath();
        if (! File::isFile($path)) {
            return [];
        }
        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param  array<string, list<array{rule: string, auditor: string, learned_at: string}>>  $store
     */
    private function writeStore(array $store): void
    {
        $path = $this->storagePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param  array<string, list<array{rule: string, auditor: string, learned_at: string}>>  $store
     */
    private function syncLearnedSkillReferenceFiles(array $store): void
    {
        $floor2Sections = [];
        $floor1Sections = [];

        foreach ($store as $bucket => $entries) {
            if (! is_array($entries) || $entries === []) {
                continue;
            }
            $block = "## Format `{$bucket}`\n".implode("\n", array_map(
                fn (array $e): string => '- '.trim((string) ($e['rule'] ?? '')),
                array_slice($entries, 0, self::MAX_RULES_PER_BUCKET)
            ));
            if (str_starts_with($bucket, 'floor2:')) {
                $floor2Sections[] = $block;
            } else {
                $floor1Sections[] = $block;
            }
        }

        if ($floor2Sections !== []) {
            $f2Ref = resource_path('skills/remotion-motion-studio/references/LEARNED_FROM_AUDITS.md');
            File::ensureDirectoryExists(dirname($f2Ref));
            File::put($f2Ref, "# Patokan Otomatis dari Riwayat Audit Tari & Nadia (Semua Format & Topik)\n\n".implode("\n\n", $floor2Sections)."\n");
        }

        if ($floor1Sections !== []) {
            $f1Ref = resource_path('skills/kantor-security-reliability/references/LEARNED_FROM_AUDITS.md');
            File::ensureDirectoryExists(dirname($f1Ref));
            File::put($f1Ref, "# Patokan Otomatis dari Riwayat Audit Adi & Ikram (Web, Mobile, Game)\n\n".implode("\n\n", $floor1Sections)."\n");
        }
    }
}
