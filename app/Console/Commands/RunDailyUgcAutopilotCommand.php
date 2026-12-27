<?php

namespace App\Console\Commands;

use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Enums\TaskStatus;
use App\Jobs\RunProjectPipelineJob;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\ProjectTask;
use App\Models\TaskLog;
use App\Services\MuseVideoService;
use App\Support\Floor2ContentCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RunDailyUgcAutopilotCommand extends Command
{
    protected $signature = 'kantor:run-daily-ugc
        {--force : Abaikan cek toggle autopilot dan langsung penuhi kuota hari ini}
        {--limit=0 : Batasi jumlah proyek yang dibuat pada eksekusi ini (misal 1 saat klik Generate Sekarang)}';

    protected $description = 'Jadwalkan kampanye Konten & Video Studio Lantai 2 sesuai kuota harian yang dikonfigurasi.';

    public function handle(MuseVideoService $museVideoService): int
    {
        $settings = $museVideoService->getSettings();
        if (! $settings['autopilot_enabled'] && ! $this->option('force')) {
            $this->info('Autopilot Lantai 2 sedang nonaktif.');

            return self::SUCCESS;
        }

        $batchSize = max(1, (int) ($settings['autopilot_batch_size'] ?? 1));
        $dailyQuota = max(0, (int) ($settings['daily_video_quota'] ?? 0));
        $todayCount = Project::query()
            ->where('floor', 2)
            ->whereDate('created_at', today())
            ->count();

        if ($dailyQuota > 0) {
            $quotaLeft = max(0, $dailyQuota - $todayCount);
            if ($quotaLeft === 0) {
                if (! $this->option('force')) {
                    $this->info("Kuota harian Lantai 2 ({$dailyQuota} proyek) sudah terpenuhi hari ini.");

                    return self::SUCCESS;
                }
                // Jika kuota harian sudah penuh tapi user klik manual Generate Sekarang / Simpan & Jalankan, hormati batch size yang diinput user
                $remaining = $batchSize;
            } else {
                $remaining = min($batchSize, $quotaLeft);
            }
        } else {
            $remaining = $batchSize;
        }

        $explicitLimit = max(0, (int) $this->option('limit'));
        if ($explicitLimit > 0) {
            $remaining = $this->option('force') ? $explicitLimit : min($remaining, $explicitLimit);
        }

        $ttsProvider = (string) ($settings['tts_provider'] ?? 'elevenlabs');
        $subtitleStyle = (string) ($settings['default_subtitle_style'] ?? 'auto');
        $watermarkText = trim((string) ($settings['watermark_text'] ?? ''));
        $brandLogoPath = trim((string) ($settings['brand_logo_path'] ?? ''));
        $defaultStoryCharacters = Floor2ContentCatalog::normalizeStoryCharacters($settings['default_story_characters'] ?? []);
        if ($ttsProvider === 'gemini_tts' || (string) ($settings['default_content_type'] ?? '') === 'animation_kit') {
            $museVideoService->syncGeminiTtsEnvFile($settings);
        }

        $platforms = $settings['default_platforms'];
        $contentType = (string) ($settings['default_content_type'] ?? 'video_ugc');
        $styleKey = (string) ($settings['default_content_style'] ?? 'auto');
        $niche = (string) ($settings['default_niche'] ?? 'auto');
        if ($niche === 'cerita_bisu_metafora' && in_array($contentType, ['animation_2d_code', 'animation_2d', 'video_ugc'], true) && $styleKey !== '2d_metafora_bisu') {
            $contentType = 'animation_3d_code';
            $styleKey = '3d_metafora_bisu';
            $subtitleStyle = 'none';
        }

        $brandCfg = app(\App\Services\BrandSettingsService::class)->get();
        if (! empty($brandCfg['use_niche_channel_logos'])) {
            if ($niche === 'masalah_rumah') {
                $watermarkText = $watermarkText !== '' ? $watermarkText : 'CEK RUMAH';
                $candLogo = public_path('brand-logos/watermark-cek-rumah.png');
                if ($brandLogoPath === '' && is_file($candLogo)) {
                    $brandLogoPath = $candLogo;
                }
            } elseif ($niche === 'kesehatan_tubuh') {
                $watermarkText = $watermarkText !== '' ? $watermarkText : 'SINYAL TUBUH';
                $candLogo = public_path('brand-logos/watermark-sinyal-tubuh.png');
                if ($brandLogoPath === '' && is_file($candLogo)) {
                    $brandLogoPath = $candLogo;
                }
            } else {
                // Jangan pernah bocorkan logo resmi Sinyal Tubuh / Cek Rumah / global lama ke kategori lain
                if ($brandLogoPath !== '' && preg_match('/(watermark-sinyal-tubuh|watermark-cek-rumah|floor2-brand-logo)/i', basename($brandLogoPath))) {
                    $brandLogoPath = '';
                }
            }
        }
        $subtopicSetting = Floor2ContentCatalog::normalizeSubtopicForTopic($niche, (string) ($settings['default_subtopic'] ?? 'auto'));
        $audienceMode = (string) ($settings['default_product_audience'] ?? 'auto');
        $voiceGender = (string) ($settings['default_voice_gender'] ?? 'auto');
        $imageRatio = (string) ($settings['default_image_ratio'] ?? '4:5');
        $topicLabel = Floor2ContentCatalog::topicLabel($contentType, $niche);
        $duration = (int) $settings['video_duration'];
        $engine = (string) $settings['video_driver'];
        $employees = AiEmployee::query()->onFloor(2)->ordered()->get()->keyBy('slug');

        $recentUsedSubtopics = ($niche !== '' && $niche !== 'auto')
            ? Project::query()
                ->where('floor', 2)
                ->where('stack_config_json->niche', $niche)
                ->latest('id')
                ->limit(30)
                ->get(['stack_config_json'])
                ->map(static fn (Project $p): string => (string) ($p->stack_config_json['subtopic'] ?? ''))
                ->filter(static fn (string $s): bool => $s !== '' && $s !== 'auto')
                ->values()
                ->all()
            : [];

        $platformText = implode(', ', array_map('strtoupper', $platforms));
        $typeLabel = Floor2ContentCatalog::contentTypes()[$contentType] ?? 'Video Studio';
        $styleLabel = Floor2ContentCatalog::styleLabel($contentType, $styleKey);

        for ($i = 1; $i <= $remaining; $i++) {
            $batchNumber = $todayCount + $i;
            $subtopic = Floor2ContentCatalog::resolveAutomaticSubtopic($niche, $subtopicSetting, $recentUsedSubtopics, $batchNumber - 1);
            if ($subtopic !== 'auto') {
                array_unshift($recentUsedSubtopics, $subtopic);
            }
            $subtopicLabel = Floor2ContentCatalog::subtopicLabel($niche, $subtopic);
            $focusText = $subtopic !== 'auto' ? "{$topicLabel} • {$subtopicLabel}" : $topicLabel;
            $resolvedAudience = Floor2ContentCatalog::resolveContextualAudience($contentType, $niche, $subtopic, $audienceMode, $batchNumber - 1);
            $isProductFocus = ($contentType === 'video_ugc' || $niche === 'showcase_produk');
            $audienceText = Floor2ContentCatalog::productAudienceLabel($resolvedAudience);
            $audienceKeyword = $resolvedAudience === 'male'
                ? 'khusus pria'
                : ($resolvedAudience === 'female' ? 'khusus wanita' : '');
            $resolvedVoice = Floor2ContentCatalog::resolveNeuralVoice($voiceGender, "{$topicLabel} {$subtopicLabel} {$niche} {$audienceKeyword}", $batchNumber - 1);
            $name = "Autopilot L2 #{$batchNumber} — ".now()->format('d M Y');
            $segmentClause = $isProductFocus
                ? " • Segmen: {$audienceText}"
                : ($resolvedAudience !== 'unisex' ? " • Fokus Spesifik: {$audienceKeyword}" : ' • Audiens: Umum / Unisex (Tanpa Sebut Gender)');
            $brief = $contentType === 'image_design'
                ? "Mode Full Automation Lantai 2 ({$typeLabel} • {$focusText}{$segmentClause} • Style: {$styleLabel}): Riset topik spesifik sesuai fokus (jika penyakit/masalah umum unisex, DILARANG menyebut wanita/cewek/pria/cowok kecuali topik biologis 1 gender seperti haid), susun copy & caption Bahasa Indonesia, hasilkan gambar desain {$imageRatio} estetik siap posting untuk platform [{$platformText}]."
                : "Mode Full Automation Lantai 2 ({$typeLabel} • {$focusText}{$segmentClause} • Style: {$styleLabel}): Riset ide sesuai fokus (jika penyakit/masalah umum unisex, DILARANG menyebut wanita/cewek/pria/cowok di naskah/judul/hashtag kecuali topik biologis 1 gender seperti haid), susun script Bahasa Indonesia bersuara {$resolvedVoice}, produksi video 9:16 berdurasi {$duration} detik, dan siapkan caption siap posting untuk [{$platformText}].";

            $project = DB::transaction(function () use ($name, $brief, $platforms, $platformText, $niche, $subtopic, $resolvedAudience, $audienceMode, $contentType, $styleKey, $voiceGender, $resolvedVoice, $imageRatio, $duration, $engine, $employees, $ttsProvider, $subtitleStyle, $watermarkText, $brandLogoPath, $defaultStoryCharacters): Project {
                $slug = Str::slug($name).'-'.Str::lower(Str::random(5));

                $project = Project::query()->create([
                    'name' => $name,
                    'slug' => $slug,
                    'floor' => 2,
                    'workspace_path' => rtrim((string) config('kantor.workspaces_base'), '/').'/'.Project::floorWorkspaceDir(2).'/'.$slug,
                    'target_type' => ProjectTargetType::VideoUgc,
                    'stack_config_json' => [
                        'preset' => 'ugc_autopilot',
                        'content_type' => $contentType,
                        'platforms' => $platforms,
                        'niche' => $niche,
                        'subtopic' => $subtopic,
                        'product_audience' => $resolvedAudience,
                        'product_audience_mode' => $audienceMode,
                        'ugc_style' => $styleKey,
                        'voice_gender' => $voiceGender,
                        'resolved_voice' => $resolvedVoice,
                        'tts_provider' => $ttsProvider,
                        'subtitle_style' => $subtitleStyle,
                        'watermark_text' => $watermarkText !== '' ? $watermarkText : null,
                        'brand_logo_path' => $brandLogoPath !== '' ? $brandLogoPath : null,
                        'image_aspect_ratio' => $imageRatio,
                        'duration' => $duration,
                        'video_engine' => $engine,
                        'story_characters' => $defaultStoryCharacters,
                        'research_mode' => 'auto',
                    ],
                    'brief' => $brief,
                    'status' => ProjectStatus::Queued,
                    'current_stage' => 'ugc_strategist',
                    'revision_count' => 0,
                    'max_revisions' => (int) config('kantor.default_max_revisions', 10),
                ]);

                $project->update([
                    'workspace_path' => Project::buildWorkspacePath(2, (int) $project->id, $name, $project->created_at, true),
                ]);

                $stages = Floor2ContentCatalog::pipelineStages($contentType, $imageRatio);

                $firstTask = null;
                foreach ($stages as $idx => $st) {
                    $emp = $employees->get($st['slug']);
                    if (! $emp instanceof AiEmployee) {
                        continue;
                    }

                    $t = ProjectTask::query()->create([
                        'project_id' => $project->id,
                        'employee_id' => $emp->id,
                        'stage' => $st['stage'],
                        'title' => $st['title'],
                        'instructions' => $brief,
                        'status' => TaskStatus::Pending,
                        'iteration' => 1,
                    ]);

                    if ($idx === 0) {
                        $firstTask = $t;
                    }
                }

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $firstTask?->id,
                    'employee_slug' => 'ugc_strategist',
                    'employee_name' => 'Raka',
                    'role_title' => 'Product & Viral Hook Strategist',
                    'level' => 'info',
                    'progress' => 5,
                    'message' => "Autopilot Lantai 2 menjadwalkan \"{$project->name}\" untuk [{$platformText}].",
                ]);

                return $project;
            });

            RunProjectPipelineJob::dispatch($project->id);
        }

        $this->info("Berhasil menjadwalkan {$remaining} kampanye Video UGC Lantai 2.");

        return self::SUCCESS;
    }
}
