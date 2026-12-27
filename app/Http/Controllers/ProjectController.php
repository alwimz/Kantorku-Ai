<?php

namespace App\Http\Controllers;

use App\Enums\ArtifactType;
use App\Enums\ProjectStatus;
use App\Enums\ProjectTargetType;
use App\Enums\RunStatus;
use App\Enums\TaskStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\StoreProjectRevisionRequest;
use App\Jobs\RunProjectPipelineJob;
use App\Models\AiEmployee;
use App\Models\Project;
use App\Models\ProjectRevision;
use App\Models\ProjectTask;
use App\Models\TaskArtifact;
use App\Models\TaskLog;
use App\Models\TaskRun;
use App\Services\AgyRunnerService;
use App\Services\AiModelSettingsService;
use App\Services\BrandSettingsService;
use App\Services\MuseVideoService;
use App\Services\ProjectBuildService;
use App\Services\ProjectPreviewService;
use App\Services\ReplizAutoPostService;
use App\Support\Floor2ContentCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Process\Process;
use ZipArchive;

class ProjectController extends Controller
{
    public function store(StoreProjectRequest $request, MuseVideoService $muse): RedirectResponse|JsonResponse
    {
        $validated = $request->validated();
        $targetType = ProjectTargetType::from($validated['target_type']);
        $floor = ((int) ($validated['floor'] ?? 1) === 2 || $targetType === ProjectTargetType::VideoUgc) ? 2 : 1;

        $brandSettings = app(BrandSettingsService::class)->get($request->user());
        $ownerName = trim((string) ($brandSettings['owner_name'] ?? $request->user()?->name ?? 'Bos')) ?: 'Bos';
        $useNicheChannelLogos = (bool) ($brandSettings['use_niche_channel_logos'] ?? false);

        if ($floor === 2) {
            $floor2Settings = $muse->getSettings();
            $batchCount = max(1, min(5, (int) ($validated['ugc_batch_count'] ?? 1)));
            $platforms = ! empty($validated['ugc_platforms']) ? $validated['ugc_platforms'] : $floor2Settings['default_platforms'];
            $contentType = (string) ($validated['content_type'] ?? $floor2Settings['default_content_type'] ?? 'video_ugc');
            $style = (string) ($validated['ugc_style'] ?? $floor2Settings['default_content_style'] ?? 'auto');
            $ttsProvider = trim((string) ($validated['tts_provider'] ?? $floor2Settings['tts_provider'] ?? 'auto')) ?: 'auto';
            $explicitCustomVoiceId = trim((string) ($validated['custom_voice_id'] ?? ''));
            $selectedVoiceCharacter = trim((string) ($validated['voice_character'] ?? ''));
            $fallbackCustomVoiceId = $ttsProvider === 'gemini_tts'
                ? trim((string) ($floor2Settings['gemini_tts_voice'] ?? ''))
                : trim((string) ($floor2Settings['elevenlabs_custom_voice_id'] ?? ''));
            $voiceCharacter = $explicitCustomVoiceId !== ''
                ? $explicitCustomVoiceId
                : (($selectedVoiceCharacter !== '' && $selectedVoiceCharacter !== 'auto')
                    ? $selectedVoiceCharacter
                    : ($fallbackCustomVoiceId !== '' ? $fallbackCustomVoiceId : 'auto'));
            $voiceGenderRaw = (string) ($validated['voice_gender'] ?? $floor2Settings['default_voice_gender'] ?? 'auto');
            $voiceGender = Floor2ContentCatalog::resolveGenderFromCharacter($voiceCharacter, $voiceGenderRaw);
            $watermarkText = trim((string) ($validated['watermark_text'] ?? $floor2Settings['watermark_text'] ?? ''));
            $rawBrief = trim((string) ($validated['brief'] ?? ''));
            $subtitleStyle = Floor2ContentCatalog::resolveSubtitleStyle(
                (string) ($validated['subtitle_style'] ?? $floor2Settings['default_subtitle_style'] ?? 'auto'),
                $style,
                $contentType,
                "{$validated['name']} {$rawBrief}"
            );
            $defaultBrandLogo = trim((string) ($floor2Settings['brand_logo_path'] ?? ''));
            $uploadedBrandLogo = $request->file('brand_logo');
            $imageRatio = (string) ($validated['image_aspect_ratio'] ?? $floor2Settings['default_image_ratio'] ?? '4:5');
            $duration = (int) ($validated['ugc_duration'] ?? $floor2Settings['video_duration']);
            if ($contentType === 'youtube_long_doc') {
                $duration = max(480, $duration < 480 ? 540 : $duration);
                $imageRatio = '16:9';
                $subtitleStyle = 'none';
                $style = ($style === '' || $style === 'auto') ? '25d_dokumenter_alwi' : $style;
                $voiceGender = 'male';
                $platforms = ['youtube_video'];
            } elseif ($contentType === 'short_doc_vertical') {
                $duration = ($duration < 60 || $duration > 120) ? 90 : $duration;
                $imageRatio = '9:16';
                $style = ($style === '' || $style === 'auto') ? '2d_arsip_bersih' : $style;
                $subtitleStyle = ($subtitleStyle === '' || $subtitleStyle === 'none') ? 'karaoke_gold' : $subtitleStyle;
                if (empty($validated['ugc_platforms'])) {
                    $platforms = ['facebook_reels', 'youtube_shorts', 'tiktok', 'instagram_reels'];
                }
            }
            $videoEngine = (string) ($validated['ugc_engine'] ?? $floor2Settings['video_driver']);
            $productUrl = trim((string) ($validated['product_url'] ?? ''));
            $rawStoryChars = $validated['story_characters'] ?? null;
            if (! is_array($rawStoryChars) && is_string($validated['story_characters_json'] ?? null)) {
                $decodedStoryChars = json_decode((string) $validated['story_characters_json'], true);
                $rawStoryChars = is_array($decodedStoryChars) ? $decodedStoryChars : [];
            }
            $storyCharacters = Floor2ContentCatalog::normalizeStoryCharacters($rawStoryChars ?? []);
            if ($contentType === 'animation_kit' || $ttsProvider === 'gemini_tts') {
                $muse->syncGeminiTtsEnvFile($floor2Settings);
            }
            $platformLabel = implode(', ', array_map('strtoupper', $platforms));
            $contentTypeLabel = Floor2ContentCatalog::contentTypes()[$contentType] ?? 'Video Studio';
            $styleLabel = Floor2ContentCatalog::styleLabel($contentType, $style);
            $niche = trim((string) ($validated['ugc_niche'] ?? '')) !== ''
                ? trim((string) $validated['ugc_niche'])
                : Floor2ContentCatalog::resolveAutomaticNiche($contentType, $style, "{$validated['name']} {$productUrl} {$rawBrief}");
            if ($niche === 'cerita_bisu_metafora' && in_array($contentType, ['animation_2d_code', 'animation_2d', 'video_ugc'], true) && $style !== '2d_metafora_bisu') {
                $contentType = 'animation_3d_code';
                $style = '3d_metafora_bisu';
                $subtitleStyle = 'none';
                $contentTypeLabel = Floor2ContentCatalog::contentTypes()[$contentType] ?? 'Video Animasi 3D Three.js Kode';
                $styleLabel = Floor2ContentCatalog::styleLabel($contentType, $style);
            }
            $subtopic = Floor2ContentCatalog::normalizeSubtopicForTopic(
                $niche,
                (string) ($validated['ugc_subtopic'] ?? $floor2Settings['default_subtopic'] ?? 'auto')
            );
            $productAudienceSetting = (string) ($validated['product_audience'] ?? $floor2Settings['default_product_audience'] ?? 'auto');
            $topicLabel = Floor2ContentCatalog::topicLabel($contentType, $niche);
            $subtopicLabel = Floor2ContentCatalog::subtopicLabel($niche, $subtopic);
            $focusText = $subtopic !== 'auto' ? "{$topicLabel} • {$subtopicLabel}" : $topicLabel;
            $resolvedAudiencePreview = Floor2ContentCatalog::resolveContextualAudience(
                $contentType,
                $niche,
                $subtopic,
                $productAudienceSetting,
                0,
                "{$validated['name']} {$rawBrief}"
            );
            $audienceHintText = $resolvedAudiencePreview === 'male' ? 'khusus pria' : ($resolvedAudiencePreview === 'female' ? 'khusus wanita' : '');
            $resolvedVoice = Floor2ContentCatalog::resolveNeuralVoice(
                $voiceGender,
                "{$validated['name']} {$niche} {$subtopic} {$audienceHintText} {$productUrl} {$rawBrief}"
            );

            $effectiveBrief = $rawBrief !== ''
                ? $rawBrief
                : ($contentType === 'image_design'
                    ? "Riset topik/ide spesifik ({$styleLabel} • {$focusText}), susun copy & caption Bahasa Indonesia, rancang & generate gambar desain {$imageRatio} siap upload, review estetika, lalu paketkan untuk [{$platformLabel}]."
                    : ($contentType === 'youtube_long_doc'
                        ? "Riset topik {$focusText} 100% fakta terverifikasi ({$contentTypeLabel} • {$styleLabel}), susun naskah dokumenter Bahasa Indonesia ≥ 8 menit, produksi video 16:9 animasi 2.5D detail & hidup berpadu foto asli arsip/artefak HD bersuara {$resolvedVoice} dengan Host ALWI, buat thumbnail CTR tinggi, lalu paketkan judul & deskripsi kredit lengkap untuk [{$platformLabel}]."
                        : ($contentType === 'short_doc_vertical'
                            ? "Riset topik {$focusText} 100% fakta terverifikasi ({$contentTypeLabel} • {$styleLabel}), susun naskah padat Bahasa Indonesia {$duration} detik (1–2 menit) dengan hook kuat, produksi video vertikal 9:16 (1080×1920) BERSIH TANPA avatar/label HOST dan TANPA teks sumber/badge di bawah layar (hanya subtitle utama rapi di zona aman & watermark kanan atas; sumber lengkap tulis di caption), bersuara {$resolvedVoice}, lalu paketkan untuk [{$platformLabel}]."
                            : "Riset ide/produk ({$contentTypeLabel} • {$styleLabel} • {$focusText}), susun script Bahasa Indonesia, produksi video vertikal 9:16 berdurasi {$duration} detik bersuara {$resolvedVoice}, review audio/visualnya, lalu paketkan caption siap upload untuk [{$platformLabel}].")));

            if ($productUrl !== '' && ! str_contains($effectiveBrief, $productUrl)) {
                $effectiveBrief .= "\n\nLink / Referensi Produk Target: {$productUrl}";
            }

            /** @var array<int, UploadedFile> $files */
            $files = $request->file('attachments', []);
            $batchItemsInput = is_array($validated['batch_items'] ?? null) ? $validated['batch_items'] : [];
            $employees = AiEmployee::query()->onFloor(2)->ordered()->get()->keyBy('slug');

            $createdProjects = DB::transaction(function () use (
                $validated,
                $batchCount,
                $batchItemsInput,
                $platforms,
                $niche,
                $contentType,
                $style,
                $voiceGender,
                $ttsProvider,
                $voiceCharacter,
                $watermarkText,
                $subtitleStyle,
                $defaultBrandLogo,
                $uploadedBrandLogo,
                $imageRatio,
                $duration,
                $storyCharacters,
                $videoEngine,
                $productUrl,
                $effectiveBrief,
                $files,
                $employees,
                $subtopic,
                $productAudienceSetting,
                $contentTypeLabel,
                $styleLabel,
                $focusText,
                $platformLabel,
                $ownerName,
                $useNicheChannelLogos
            ): array {
                $created = [];
                $stages = Floor2ContentCatalog::pipelineStages($contentType, $imageRatio);
                $sharedAttachments = [];
                $storedLogoRelPath = '';
                $storedLogoStoragePath = '';
                if ($uploadedBrandLogo instanceof UploadedFile) {
                    $logoExt = strtolower($uploadedBrandLogo->getClientOriginalExtension() ?: 'png');
                    $storedLogoStoragePath = $uploadedBrandLogo->store('projects/floor2-logos', 'local');
                    $storedLogoRelPath = "docs/client-attachments/brand-logo.{$logoExt}";
                } else {
                    // Niche-aware official logo fallback: gated behind use_niche_channel_logos (true for Bos Alwi, off for white-label buyers).
                    $nicheLogo = '';
                    if ($useNicheChannelLogos) {
                        $nicheLogoMap = [
                            'masalah_rumah' => public_path('brand-logos/watermark-cek-rumah.png'),
                            'kesehatan_tubuh' => public_path('brand-logos/watermark-sinyal-tubuh.png'),
                        ];
                        $nicheLogo = $nicheLogoMap[$niche] ?? '';
                    }
                    $resolvedDefaultLogo = ($useNicheChannelLogos && $nicheLogo !== '' && is_file($nicheLogo))
                        ? $nicheLogo
                        : ((! $useNicheChannelLogos || in_array($niche, ['masalah_rumah', 'kesehatan_tubuh'], true)) && $defaultBrandLogo !== '' && is_file($defaultBrandLogo) ? $defaultBrandLogo : '');
                    if ($resolvedDefaultLogo !== '') {
                        $defaultBrandLogo = $resolvedDefaultLogo;
                        $logoExt = strtolower(pathinfo($resolvedDefaultLogo, PATHINFO_EXTENSION) ?: 'png');
                        $storedLogoRelPath = "docs/client-attachments/brand-logo.{$logoExt}";
                    }
                }

                for ($batch = 1; $batch <= $batchCount; $batch++) {
                    $batchItem = is_array($batchItemsInput[$batch] ?? null) ? $batchItemsInput[$batch] : [];
                    $itemNameRaw = trim((string) ($batchItem['name'] ?? ''));
                    $itemBriefRaw = trim((string) ($batchItem['brief'] ?? ''));

                    $campaignName = $batch === 1
                        ? ($batchCount > 1 ? "{$validated['name']} (#1)" : $validated['name'])
                        : ($itemNameRaw !== '' ? $itemNameRaw : "{$validated['name']} (#{$batch})");

                    if ($batch === 1 || $itemBriefRaw === '') {
                        if ($batch > 1 && $itemNameRaw !== '') {
                            $itemBrief = "Fokus Konten #{$batch}: {$itemNameRaw} ({$contentTypeLabel} • {$styleLabel} • {$focusText}). Buat narasi, adegan visual, dan sudut pandang ORISINAL yang berbeda dari item batch lainnya, lalu paketkan untuk [{$platformLabel}].";
                        } elseif ($batch > 1) {
                            $itemBrief = $effectiveBrief."\n\n[ATURAN BATCH #{$batch}/{$batchCount}]: WAJIB pilih sudut pandang, topik/sub-cerita, hook pembuka, dan adegan visual yang BERBEDA nyata dari item batch lainnya (dilarang membuat isi yang sama!).";
                        } else {
                            $itemBrief = $effectiveBrief;
                        }
                    } else {
                        $itemBrief = $itemBriefRaw;
                    }
                    if ($productUrl !== '' && ! str_contains($itemBrief, $productUrl)) {
                        $itemBrief .= "\n\nLink / Referensi Produk Target: {$productUrl}";
                    }

                    $resolvedAudience = Floor2ContentCatalog::resolveContextualAudience(
                        $contentType,
                        $niche,
                        $subtopic,
                        $productAudienceSetting,
                        $batch - 1,
                        "{$campaignName} {$itemBrief}"
                    );
                    $audienceKeyword = $resolvedAudience === 'male'
                        ? 'khusus pria'
                        : ($resolvedAudience === 'female' ? 'khusus wanita' : '');
                    $itemVoice = Floor2ContentCatalog::resolveNeuralVoice(
                        $voiceGender,
                        "{$campaignName} {$niche} {$subtopic} {$audienceKeyword} {$productUrl} {$itemBrief}",
                        $batchCount > 1 ? ($batch - 1) : null
                    );

                    $baseSlug = Str::slug($campaignName);
                    $slug = $baseSlug.'-'.Str::lower(Str::random(5));

                    $project = Project::query()->create([
                        'name' => $campaignName,
                        'slug' => $slug,
                        'floor' => 2,
                        'workspace_path' => rtrim((string) config('kantor.workspaces_base'), '/').'/'.Project::floorWorkspaceDir(2).'/'.$slug,
                        'target_type' => ProjectTargetType::VideoUgc,
                        'stack_config_json' => [
                            'preset' => 'ugc_video_pack',
                            'content_type' => $contentType,
                            'platforms' => $platforms,
                            'niche' => $niche,
                            'subtopic' => $subtopic,
                            'product_audience' => $resolvedAudience,
                            'product_audience_mode' => $productAudienceSetting,
                            'ugc_style' => $style,
                            'voice_gender' => $voiceGender,
                            'tts_provider' => $ttsProvider,
                            'voice_character' => $voiceCharacter,
                            'subtitle_style' => $subtitleStyle,
                            'watermark_text' => $watermarkText,
                            'brand_logo_path' => $storedLogoRelPath,
                            'resolved_voice' => $itemVoice,
                            'image_aspect_ratio' => $imageRatio,
                            'duration' => $duration,
                            'video_engine' => $videoEngine,
                            'product_url' => $productUrl,
                            'story_characters' => $storyCharacters,
                            'research_mode' => $productUrl === '' && trim((string) ($validated['brief'] ?? '')) === '' && $itemBriefRaw === '' ? 'auto' : 'guided',
                        ],
                        'brief' => $itemBrief,
                        'status' => ProjectStatus::Queued,
                        'current_stage' => 'ugc_strategist',
                        'revision_count' => 0,
                        'max_revisions' => (int) config('kantor.default_max_revisions', 3),
                    ]);

                    $project->update([
                        'workspace_path' => Project::buildWorkspacePath(2, (int) $project->id, $campaignName, $project->created_at),
                    ]);

                    $firstTask = null;
                    foreach ($stages as $index => $stage) {
                        $emp = $employees->get($stage['slug']);
                        if (! $emp instanceof AiEmployee) {
                            continue;
                        }

                        $task = ProjectTask::query()->create([
                            'project_id' => $project->id,
                            'employee_id' => $emp->id,
                            'stage' => $stage['stage'],
                            'title' => $stage['title'],
                            'instructions' => $itemBrief,
                            'status' => TaskStatus::Pending,
                            'output_summary' => null,
                            'iteration' => 1,
                        ]);

                        if ($index === 0) {
                            $firstTask = $task;
                        }
                    }

                    if ($batch === 1) {
                        $sharedAttachments = $this->storeAttachments($project, $firstTask, $files, ArtifactType::BriefAttachment, 'Referensi Studio');
                    } else {
                        $this->cloneAttachmentsToProject($project, $firstTask, $sharedAttachments);
                    }

                    if ($storedLogoRelPath !== '' && is_string($project->workspace_path) && $project->workspace_path !== '') {
                        $logoAbsDest = rtrim($project->workspace_path, '/').'/'.$storedLogoRelPath;
                        File::ensureDirectoryExists(dirname($logoAbsDest));
                        if ($storedLogoStoragePath !== '' && Storage::disk('local')->exists($storedLogoStoragePath)) {
                            File::put($logoAbsDest, (string) Storage::disk('local')->get($storedLogoStoragePath));
                        } elseif ($defaultBrandLogo !== '' && is_file($defaultBrandLogo)) {
                            File::copy($defaultBrandLogo, $logoAbsDest);
                        }
                    }

                    TaskLog::query()->create([
                        'project_id' => $project->id,
                        'project_task_id' => $firstTask?->id,
                        'employee_slug' => 'owner',
                        'employee_name' => $ownerName,
                        'role_title' => 'Perintah Studio Lantai 2',
                        'level' => 'info',
                        'progress' => 5,
                        'message' => "Perintah Studio Lantai 2 diteruskan ke [Raka → Sinta → Dito → Tari → Nadia]: {$itemBrief}",
                    ]);

                    TaskLog::query()->create([
                        'project_id' => $project->id,
                        'project_task_id' => $firstTask?->id,
                        'employee_slug' => 'ugc_strategist',
                        'employee_name' => 'Raka',
                        'role_title' => 'Product & Viral Hook Strategist',
                        'level' => 'info',
                        'progress' => 5,
                        'message' => "Proyek Studio \"{$project->name}\" diterima oleh Tim Lantai 2 (Raka → Sinta → Dito → Tari → Nadia).",
                    ]);

                    $created[] = $project;
                }

                return $created;
            });

            foreach ($createdProjects as $createdProject) {
                RunProjectPipelineJob::dispatch($createdProject->id)->onQueue('high');
            }

            $firstProject = $createdProjects[0];
            $runningFloor2 = $this->findRunningProjectOnFloor(2, $createdProjects);
            if ($request->expectsJson()) {
                $watchProject = $runningFloor2 instanceof Project ? $runningFloor2 : $firstProject;

                return response()->json([
                    'ok' => true,
                    'project_id' => $watchProject->id,
                    'floor' => 2,
                    'live_state_url' => route('office.live-state', ['floor' => 2, 'project' => $watchProject->id]),
                    'message' => $batchCount > 1
                        ? "{$batchCount} batch Konten Studio Lantai 2 dikirim ke antrean tim!"
                        : "Proyek Studio \"{$firstProject->name}\" dikirim ke antrean Tim Lantai 2!",
                ]);
            }

            if ($runningFloor2 instanceof Project) {
                return redirect()
                    ->route('dashboard', ['floor' => 2, 'project' => $runningFloor2->id])
                    ->with('status', "\"{$firstProject->name}\" masuk antrean Lantai 2! Log tetap memantau \"{$runningFloor2->name}\" hingga selesai.");
            }

            return redirect()
                ->route('dashboard', ['floor' => 2, 'project' => $firstProject->id])
                ->with('status', $batchCount > 1
                    ? "{$batchCount} batch Konten Studio Lantai 2 dikirim ke antrean tim!"
                    : "Proyek Studio \"{$firstProject->name}\" dikirim ke antrean Tim Lantai 2!");
        }

        $project = DB::transaction(function () use ($request, $validated, $targetType, $ownerName): Project {
            $baseSlug = Str::slug($validated['name']);
            $slug = $baseSlug.'-'.Str::lower(Str::random(5));

            $project = Project::query()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'floor' => 1,
                'workspace_path' => rtrim((string) config('kantor.workspaces_base'), '/').'/'.Project::floorWorkspaceDir(1).'/'.$slug,
                'target_type' => $targetType,
                'stack_config_json' => [
                    'preset' => $validated['stack_preset'],
                    'database' => $validated['database_engine'] ?? 'sqlite',
                ],
                'brief' => $validated['brief'],
                'status' => ProjectStatus::Queued,
                'current_stage' => 'pm',
                'revision_count' => 0,
                'max_revisions' => (int) config('kantor.default_max_revisions', 3),
            ]);

            $project->update([
                'workspace_path' => Project::buildWorkspacePath(1, (int) $project->id, (string) $validated['name'], $project->created_at),
            ]);

            $employees = AiEmployee::query()->onFloor(1)->ordered()->get()->keyBy('slug');
            $stages = [
                ['slug' => 'pm', 'stage' => 'planning', 'title' => 'Menyusun PRD, User Flow & Acceptance Criteria'],
                ['slug' => 'uiux', 'stage' => 'designing', 'title' => 'Merancang Design System & Layout Responsif'],
                ['slug' => 'backend', 'stage' => 'building', 'title' => 'Membangun Database, API & Web Dashboard'],
                ['slug' => 'mobile', 'stage' => 'building', 'title' => 'Membangun Aplikasi Mobile Sesuai Kontrak API'],
                ['slug' => 'qa', 'stage' => 'auditing', 'title' => 'Menjalankan Test Suite & Inspeksi Visual Desktop/Mobile'],
                ['slug' => 'security', 'stage' => 'auditing', 'title' => 'Audit Keamanan OWASP, RBAC & Kualitas Kode'],
            ];

            $pmTask = null;

            foreach ($stages as $index => $stage) {
                $employee = $employees->get($stage['slug']);
                if (! $employee instanceof AiEmployee) {
                    continue;
                }

                $dbEngine = (string) ($validated['database_engine'] ?? 'sqlite');
                $stackPreset = (string) ($validated['stack_preset'] ?? '');
                $isStandaloneMobile = in_array($stackPreset, ['flutter_only', 'expo_only', 'flutter_firebase', 'flutter_flame'], true);
                $isWebGame = $targetType === ProjectTargetType::Game && in_array($stackPreset, ['phaser_2d', 'threejs_3d', 'html5_canvas_game'], true);
                $isMobileGameOnly = $targetType === ProjectTargetType::Game && $stackPreset === 'flutter_flame';
                $isOnlineMultiGame = $targetType === ProjectTargetType::Game && in_array($stackPreset, ['flutter_flame_api', 'web_flutter_game'], true);

                $status = TaskStatus::Pending;
                if ($stage['slug'] === 'mobile' && ($targetType->isWebsiteOnly() || $isWebGame)) {
                    $status = TaskStatus::Skipped;
                } elseif (
                    $stage['slug'] === 'backend'
                    && (($targetType === ProjectTargetType::MobileOnly && (in_array($dbEngine, ['none', 'local_device'], true) || $isStandaloneMobile))
                        || ($isMobileGameOnly && in_array($dbEngine, ['none', 'local_device', 'firebase', 'supabase'], true)))
                ) {
                    $status = TaskStatus::Skipped;
                }

                $taskTitle = match (true) {
                    $stage['slug'] === 'pm' && $targetType === ProjectTargetType::Game => 'Menyusun Game Design Document (GDD), Core Loop, Level & Kontrol',
                    $stage['slug'] === 'uiux' && $targetType === ProjectTargetType::Game => 'Merancang Art Direction, HUD Skor/Nyawa, Menu Start/Pause & Kontrol Responsif',
                    $stage['slug'] === 'backend' && ($isWebGame || $isOnlineMultiGame) => 'Membangun Engine / Backend Game 2D/3D, Leaderboard & Penyimpanan',
                    $stage['slug'] === 'mobile' && ($isMobileGameOnly || $isOnlineMultiGame) => 'Membangun Game Mobile 60fps (Flutter Flame), Touch Control & Audio BGM/SFX',
                    $stage['slug'] === 'backend' && $targetType === ProjectTargetType::MobileOnly => 'Membangun Database & REST API Backend untuk Aplikasi Mobile',
                    default => $stage['title'],
                };

                $task = ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $employee->id,
                    'stage' => $stage['stage'],
                    'title' => $taskTitle,
                    'instructions' => $validated['brief'],
                    'status' => $status,
                    'output_summary' => null,
                    'iteration' => 1,
                ]);

                if ($index === 0) {
                    $pmTask = $task;
                }
            }

            /** @var array<int, UploadedFile> $files */
            $files = $request->file('attachments', []);
            $this->storeAttachments($project, $pmTask, $files, ArtifactType::BriefAttachment, 'Dokumen brief awal');

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $pmTask?->id,
                'employee_slug' => 'owner',
                'employee_name' => $ownerName,
                'role_title' => 'Perintah Proyek Baru',
                'level' => 'info',
                'progress' => 5,
                'message' => "Perintah Proyek \"{$project->name}\" diteruskan ke Tim Lantai 1: {$validated['brief']}",
            ]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $pmTask?->id,
                'employee_slug' => 'pm',
                'employee_name' => 'Iyan',
                'role_title' => 'Product Manager (PM)',
                'level' => 'info',
                'progress' => 5,
                'message' => "Perintah proyek \"{$project->name}\" diterima dari {$ownerName}. Masuk antrean eksekusi nyata (".app(AiModelSettingsService::class)->activeModelLabel().').',
            ]);

            return $project;
        });

        RunProjectPipelineJob::dispatch($project->id)->onQueue('high');

        $runningFloor1 = $this->findRunningProjectOnFloor(1, [$project]);
        if ($request->expectsJson()) {
            $watchProject = $runningFloor1 instanceof Project ? $runningFloor1 : $project;

            return response()->json([
                'ok' => true,
                'project_id' => $watchProject->id,
                'floor' => 1,
                'live_state_url' => route('office.live-state', ['floor' => 1, 'project' => $watchProject->id]),
                'message' => "Perintah proyek \"{$project->name}\" dikirim ke antrean tim!",
            ]);
        }

        if ($runningFloor1 instanceof Project) {
            return redirect()
                ->route('dashboard', ['project' => $runningFloor1->id])
                ->with('status', "\"{$project->name}\" masuk antrean worker! Log tetap memantau \"{$runningFloor1->name}\" hingga selesai.");
        }

        return redirect()
            ->route('dashboard', ['project' => $project->id])
            ->with('status', "Perintah proyek \"{$project->name}\" telah dikirim ke antrean worker nyata Kantorku Ai!");
    }

    public function runFloor2Autopilot(): RedirectResponse
    {
        $runningBefore = $this->findRunningProjectOnFloor(2);

        $floor2Settings = app(\App\Services\MuseVideoService::class)->getSettings();
        $autopilotArgs = ['--force' => true];
        $autopilotCmd = Artisan::all()['kantor:run-daily-ugc'] ?? null;
        if ($autopilotCmd !== null && $autopilotCmd->getDefinition()->hasOption('limit')) {
            $autopilotArgs['--limit'] = max(1, (int) ($floor2Settings['autopilot_batch_size'] ?? 1));
        }
        Artisan::call('kantor:run-daily-ugc', $autopilotArgs);
        $output = trim((string) Artisan::output());

        $routeParams = ['floor' => 2];
        if ($runningBefore instanceof Project) {
            $routeParams['project'] = $runningBefore->id;
        }

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', $output !== '' ? $output : 'Batch Autopilot Studio Harian Lantai 2 dijalankan!');
    }

    /**
     * @param  array<int, Project>  $excludeProjects
     */
    private function findRunningProjectOnFloor(int $floor, array $excludeProjects = []): ?Project
    {
        $excludeIds = array_map(static fn (Project $p): int => (int) $p->id, $excludeProjects);

        return Project::query()
            ->where('floor', $floor)
            ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->whereIn('status', [
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ])
            ->latest('updated_at')
            ->first();
    }

    public function workspace(
        Request $request,
        Project $project,
        ProjectPreviewService $previewService,
        ProjectBuildService $buildService
    ): JsonResponse {
        RunProjectPipelineJob::syncAuditFindings($project, (string) $project->workspace_path);

        $project->load([
            'artifacts' => fn ($query) => $query->latest(),
            'revisions' => fn ($query) => $query->latest(),
            'auditFindings' => fn ($query) => $query->latest(),
        ]);

        $files = $this->scanWorkspaceFiles($project);

        $screenshots = [];
        $videos = [];
        foreach ($project->artifacts as $artifact) {
            if (
                in_array($artifact->type, [ArtifactType::ScreenshotDesktop, ArtifactType::ScreenshotMobile], true)
                || $this->isImageFile($artifact->title)
            ) {
                $screenshots[] = [
                    'title' => $artifact->title,
                    'type_label' => $artifact->type->label(),
                    'summary' => $artifact->summary,
                    'raw_url' => route('projects.artifacts.download', [$project, $artifact, 'inline' => 1], false),
                    'download_url' => route('projects.artifacts.download', [$project, $artifact], false),
                ];
            }
        }

        foreach ($files as $file) {
            if ($file['is_image']) {
                $screenshots[] = [
                    'title' => $file['name'],
                    'type_label' => 'Screenshot / Gambar Workspace',
                    'summary' => $file['relative_path'],
                    'raw_url' => $file['raw_url'],
                    'download_url' => $file['download_url'],
                ];
            } elseif (! empty($file['is_video'])) {
                $videos[] = [
                    'title' => $file['name'],
                    'type_label' => 'Video Studio Final (MP4)',
                    'summary' => $file['relative_path']." • {$file['size_kb']} KB",
                    'raw_url' => $file['raw_url'],
                    'download_url' => $file['download_url'],
                ];
            }
        }

        $isFloorTwo = $project->floor === 2;
        $statusLabel = $project->status->labelForFloor((int) $project->floor);

        $artifactTypeLabel = static function (TaskArtifact $artifact) use ($isFloorTwo): string {
            $name = strtoupper((string) $artifact->title);
            if (str_contains($name, 'TEAM_MESSAGES')) {
                return 'Komunikasi Tim';
            }
            if (str_contains($name, 'CLIENT_BRIEF_LOCK')) {
                return 'Kunci Brief Klien';
            }
            if (! $isFloorTwo) {
                return $artifact->type->label();
            }

            return match (true) {
                str_contains($name, 'VIDEO_REVIEW') => 'Review Video & Audio',
                str_contains($name, 'UGC_SCRIPT') => 'Naskah & Hook Studio',
                str_contains($name, 'CAPTION_PACK') => 'Caption & Hashtag',
                str_contains($name, 'PRODUCT_RESEARCH') => 'Riset Produk & Referensi',
                str_contains($name, 'UGC_BRIEF') => 'Brief Kampanye Studio',
                str_contains($name, 'UGC_VIDEO_PLAN') || str_contains($name, 'MUSE_PROMPT') => 'Rencana Video & Audio Studio',
                str_contains($name, 'POSTING_PACK') => 'Paket Posting Final',
                str_contains($name, 'STORYBOARD') => 'Storyboard 9:16',
                str_contains($name, 'QA_REPORT') => 'QC Konten & Kepatuhan',
                default => $artifact->type->label(),
            };
        };

        $storyboardFile = collect($files)->firstWhere('relative_path', 'docs/UGC_STORYBOARD.html')
            ?? collect($files)->firstWhere('relative_path', 'docs/DESIGN_BOARD.html');
        $stackCfg = is_array($project->stack_config_json) ? $project->stack_config_json : [];
        $contentType = (string) ($stackCfg['content_type'] ?? 'video_ugc');
        $styleKey = (string) ($stackCfg['ugc_style'] ?? 'auto');
        $designFiles = collect($files)
            ->filter(fn (array $f): bool => ! empty($f['is_image']) && str_starts_with((string) $f['relative_path'], 'public/designs/'))
            ->values()
            ->all();
        if ($designFiles === [] && $contentType === 'image_design') {
            $designFiles = collect($files)
                ->filter(fn (array $f): bool => ! empty($f['is_image']) && str_starts_with((string) $f['relative_path'], 'docs/scenes/'))
                ->values()
                ->all();
        }

        $revisionsList = $project->revisions->map(fn (ProjectRevision $rev): array => [
            'id' => $rev->id,
            'revision_number' => $rev->revision_number,
            'target_employee_slug' => strtoupper($rev->target_employee_slug),
            'instructions' => $rev->instructions,
            'status' => $rev->status,
            'created_at' => $rev->created_at?->diffForHumans(),
        ])->values()->all();

        $findingsList = $project->auditFindings
            ->sort(fn ($a, $b): int => [($a->status->value === 'open' ? 0 : 1), -$a->id] <=> [($b->status->value === 'open' ? 0 : 1), -$b->id])
            ->values()
            ->map(fn ($finding): array => [
                'id' => $finding->id,
                'category' => $finding->category->value,
                'severity' => $finding->severity->value,
                'title' => $finding->title,
                'description' => $finding->description,
                'file_ref' => $finding->file_ref,
                'status' => $finding->status->value,
                'status_label' => match ($finding->status->value) {
                    'fixed' => 'Selesai / Terverifikasi',
                    'ignored' => 'Diabaikan',
                    default => 'Belum Selesai',
                },
            ])->values()->all();

        if ($isFloorTwo) {
            [$f2Findings, $f2Reviews] = $this->collectFloor2ReviewAndRevisions($project, (string) $project->workspace_path);
            if ($findingsList === [] && $f2Findings !== []) {
                $findingsList = $f2Findings;
            }
            foreach ($f2Reviews as $revItem) {
                $revisionsList[] = $revItem;
            }
        }

        return response()->json([
            'project' => [
                'id' => $project->id,
                'floor' => $project->floor,
                'name' => $project->name,
                'slug' => $project->slug,
                'brief' => $project->brief,
                'status' => $project->status->value,
                'status_label' => $statusLabel,
                'target_type' => $project->target_type->value,
                'target_type_label' => $isFloorTwo
                    ? Floor2ContentCatalog::shortContentLabel($contentType)
                    : $project->target_type->label(),
                'revision_count' => $project->revision_count,
                'workspace_path' => $project->workspace_path,
                'monitor_url' => route('dashboard', ['floor' => $project->floor, 'project' => $project->id], false),
                'complete_url' => route('projects.complete', $project, false),
                'resume_url' => route('projects.resume', $project, false),
                'revision_url' => route('projects.revisions.store', $project, false),
                'delete_url' => route('projects.destroy', $project, false),
                'zip_url' => route('projects.workspace.zip', $project, false),
                'preview_start_url' => route('projects.preview.start', $project, false),
                'preview_stop_url' => route('projects.preview.stop', $project, false),
                'apk_build_url' => route('projects.apk.build', $project, false),
                'apk_status_url' => route('projects.apk-status', $project, false),
                'deploy_github_url' => route('projects.github.deploy', $project, false),
                'chat_url' => route('projects.chat.index', $project, false),
                'chat_store_url' => route('projects.chat.store', $project, false),
                'chat_stop_url' => route('projects.chat.stop', $project, false),
                'chat_clear_url' => route('projects.chat.clear', $project, false),
            ],
            'ugc_meta' => $isFloorTwo ? [
                'content_type' => $contentType,
                'content_type_label' => Floor2ContentCatalog::contentTypes()[$contentType] ?? 'Video Studio',
                'style_key' => $styleKey,
                'style_label' => Floor2ContentCatalog::styleLabel($contentType, $styleKey),
                'voice_gender' => (string) ($stackCfg['voice_gender'] ?? 'auto'),
                'tts_provider' => (string) ($stackCfg['tts_provider'] ?? 'auto'),
                'voice_character' => (string) ($stackCfg['voice_character'] ?? 'auto'),
                'subtitle_style' => (string) ($stackCfg['subtitle_style'] ?? 'auto'),
                'watermark_text' => (string) ($stackCfg['watermark_text'] ?? ''),
                'image_aspect_ratio' => (string) ($stackCfg['image_aspect_ratio'] ?? '4:5'),
                'video_engine' => ($stackCfg['video_engine'] ?? '') === 'storyboard_only' ? 'storyboard_only' : 'ai_motion_studio',
                'duration_seconds' => (int) ($stackCfg['duration'] ?? $stackCfg['duration_seconds'] ?? 15),
                'platforms' => array_values((array) ($stackCfg['platforms'] ?? [])),
                'niche' => (string) ($stackCfg['niche'] ?? 'trending_all'),
                'storyboard_url' => is_array($storyboardFile) ? ($storyboardFile['raw_url'] ?? null) : null,
                'designs' => $designFiles,
                'repliz_post_url' => route('projects.repliz.post', $project, false),
                'repliz_posts' => array_values((array) ($stackCfg['repliz_posts'] ?? [])),
                'repliz_accounts' => $this->resolveWorkspaceReplizAccounts($contentType, $styleKey, $stackCfg),
            ] : null,
            'files' => $files,
            'screenshots' => $screenshots,
            'videos' => $videos,
            'preview' => $previewService->status($project, $request->getHost()),
            'apk' => $buildService->status($project),
            'github' => [
                'repo_url' => (string) ($stackCfg['github_repo_url'] ?? ''),
                'branch' => (string) ($stackCfg['github_branch'] ?? 'main'),
                'last_deployed_at' => (string) ($stackCfg['github_last_deployed_at'] ?? ''),
                'last_commit' => (string) ($stackCfg['github_last_commit'] ?? ''),
            ],
            'artifacts' => $project->artifacts->map(fn (TaskArtifact $artifact): array => [
                'id' => $artifact->id,
                'title' => $artifact->title,
                'type' => $artifact->type->value,
                'type_label' => $artifactTypeLabel($artifact),
                'summary' => $artifact->summary,
                'preview_url' => route('projects.artifacts.download', ['project' => $project, 'artifact' => $artifact, 'mode' => 'json'], false),
                'download_url' => route('projects.artifacts.download', [$project, $artifact], false),
            ])->values(),
            'revisions' => $revisionsList,
            'findings' => $findingsList,
        ]);
    }

    public function workspaceFile(Request $request, Project $project): JsonResponse|BinaryFileResponse|Response
    {
        $relativePath = ltrim(str_replace('\\', '/', $request->string('path')->toString()), '/');
        $baseLower = strtolower(basename($relativePath));
        $extLower = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $isSensitiveEnv = $baseLower === '.env'
            || (str_starts_with($baseLower, '.env.') && ! in_array($baseLower, ['.env.example', '.env.sample', '.env.template'], true));
        $isSensitiveSecret = in_array($extLower, ['sqlite', 'sqlite3', 'db', 'key', 'pem', 'p12', 'pfx', 'jks', 'keystore'], true)
            || in_array($baseLower, ['id_rsa', 'id_ed25519', 'id_ecdsa', 'credentials.json', 'service-account.json'], true)
            || str_contains($baseLower, 'service-account')
            || str_contains($baseLower, 'oauth-token');

        if ($relativePath === '' || str_contains($relativePath, '..') || $isSensitiveEnv || $isSensitiveSecret) {
            abort(403, 'Akses file tidak diizinkan.');
        }

        $workspacePath = (string) $project->workspace_path;
        $realRoot = $workspacePath !== '' ? realpath($workspacePath) : false;
        $realFile = $realRoot !== false ? realpath($realRoot.DIRECTORY_SEPARATOR.$relativePath) : false;

        if ($realRoot === false || $realFile === false || ! str_starts_with($realFile, $realRoot.DIRECTORY_SEPARATOR) || ! is_file($realFile)) {
            abort(404, 'File tidak ditemukan di workspace proyek.');
        }

        $mode = $request->string('mode')->toString();

        if ($mode === 'download') {
            return response()->download($realFile, basename($realFile), [
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        if ($mode === 'raw') {
            if ($extLower === 'svg') {
                return response()->file($realFile, [
                    'Content-Type' => 'image/svg+xml; charset=UTF-8',
                    'Content-Security-Policy' => "sandbox; default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline';",
                    'X-Content-Type-Options' => 'nosniff',
                    'Referrer-Policy' => 'no-referrer',
                ]);
            }

            if ($this->isImageFile($realFile) || $this->isVideoFile($realFile)) {
                return response()->file($realFile, [
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }

            if (in_array($extLower, ['html', 'htm'], true)) {
                $html = (string) File::get($realFile);
                $baseDir = dirname($relativePath);
                $basePrefix = ($baseDir === '.' || $baseDir === '') ? '' : trim($baseDir, '/').'/';

                $rewritten = (string) preg_replace_callback(
                    '/\b(src|poster)=(["\'])((?!https?:|data:|\/|#)[^"\']+\.(?:png|jpe?g|webp|gif|mp4|webm))\2/i',
                    function (array $m) use ($project, $basePrefix, $realRoot): string {
                        $attr = $m[1];
                        $quote = $m[2];
                        $assetRel = ltrim(preg_replace('/^\.\//', '', $m[3]) ?? $m[3], '/');
                        $candidate = str_starts_with($assetRel, 'docs/') || str_starts_with($assetRel, 'public/')
                            ? $assetRel
                            : $basePrefix.$assetRel;
                        $resolved = realpath($realRoot.DIRECTORY_SEPARATOR.$candidate);
                        if ($resolved === false || ! str_starts_with($resolved, $realRoot.DIRECTORY_SEPARATOR)) {
                            $candidate = $assetRel;
                        }
                        $url = route('projects.workspace.file', [
                            'project' => $project->id,
                            'path' => str_replace('\\', '/', $candidate),
                            'mode' => 'raw',
                        ], false);

                        return "{$attr}={$quote}{$url}{$quote}";
                    },
                    $html
                );

                return response($rewritten, 200, [
                    'Content-Type' => 'text/html; charset=UTF-8',
                    'Content-Security-Policy' => "sandbox allow-forms; default-src 'none'; img-src 'self' data: blob:; media-src 'self' data: blob:; style-src 'unsafe-inline' 'self'; font-src 'self' data:;",
                    'X-Content-Type-Options' => 'nosniff',
                    'Referrer-Policy' => 'no-referrer',
                ]);
            }
        }

        $size = (int) filesize($realFile);
        if ($this->isImageFile($realFile) || $this->isVideoFile($realFile)) {
            $isVideo = $this->isVideoFile($realFile);

            return response()->json([
                'path' => $relativePath,
                'name' => basename($realFile),
                'size' => $size,
                'is_image' => ! $isVideo,
                'is_video' => $isVideo,
                'raw_url' => route('projects.workspace.file', ['project' => $project->id, 'path' => $relativePath, 'mode' => 'raw'], false),
                'download_url' => route('projects.workspace.file', ['project' => $project->id, 'path' => $relativePath, 'mode' => 'download'], false),
            ]);
        }

        $maxBytes = 150000;
        $rawContent = (string) file_get_contents($realFile, false, null, 0, $maxBytes);
        $isBinary = str_contains($rawContent, "\0");

        return response()->json([
            'path' => $relativePath,
            'name' => basename($realFile),
            'size' => $size,
            'is_image' => false,
            'is_binary' => $isBinary,
            'truncated' => $size > $maxBytes,
            'content' => $isBinary ? 'File biner tidak dapat dipratinjau. Silakan klik tombol Unduh.' : $rawContent,
            'download_url' => route('projects.workspace.file', ['project' => $project->id, 'path' => $relativePath, 'mode' => 'download']),
        ]);
    }

    public function storeRevision(StoreProjectRevisionRequest $request, Project $project): RedirectResponse
    {
        $validated = $request->validated();
        $pipelineAlreadyRunning = RunProjectPipelineJob::isPipelineRunning($project->id);

        DB::transaction(function () use ($request, $project, $validated, $pipelineAlreadyRunning): void {
            $nextRevisionNumber = $project->revision_count + 1;
            [$recordSlug, $orderedSlugs] = $this->resolveRevisionTargets($project, $validated);

            $revision = ProjectRevision::query()->create([
                'project_id' => $project->id,
                'user_id' => $request->user()?->id,
                'revision_number' => $nextRevisionNumber,
                'target_employee_slug' => $recordSlug,
                'instructions' => $validated['instructions'],
                'status' => 'in_progress',
            ]);

            $employees = AiEmployee::query()
                ->whereIn('slug', $orderedSlugs)
                ->get()
                ->keyBy('slug');

            $firstSlug = $orderedSlugs[0] ?? 'pm';
            $updatePayload = [
                'revision_count' => $nextRevisionNumber,
                'max_revisions' => max($project->max_revisions, $nextRevisionNumber + 4),
            ];
            if (! $pipelineAlreadyRunning) {
                $updatePayload['status'] = ProjectStatus::NeedsRevision;
                $updatePayload['current_stage'] = $firstSlug;
            }
            $project->update($updatePayload);

            $firstTask = null;
            $assignedNames = [];
            $hasUiuxInTeam = in_array('uiux', $orderedSlugs, true);

            foreach ($orderedSlugs as $slug) {
                $emp = $employees->get($slug);
                if (! $emp instanceof AiEmployee) {
                    continue;
                }

                $assignedNames[] = $emp->name;
                $isAuditRole = in_array($slug, ['qa', 'security'], true);
                $targetStage = $isAuditRole ? 'auditing' : 'revision';
                $taskInstructions = match (true) {
                    $slug === 'pm' && count($orderedSlugs) > 1 => "Catat poin eksekusi singkat HANYA untuk revisi klien #{$nextRevisionNumber} bagi tim berikutnya (".implode(', ', $orderedSlugs).") tanpa mengubah dokumen/fitur lain: {$validated['instructions']}",
                    $slug === 'uiux' && count($orderedSlugs) > 1 => "KHUSUS RANAH UI/UX & ASET VISUAL (Winda): Baca 100% instruksi revisi & semua gambar/lampiran di `docs/client-attachments/`, perbarui `docs/UI_UX_SPEC.md`, dan generate/rapikan seluruh aset visual/sprite/background PNG/SVG via `image-generator` agar tim engineer berikutnya langsung memasangnya: {$validated['instructions']}",
                    in_array($slug, ['mobile', 'backend'], true) && $hasUiuxInTeam => "KHUSUS RANAH ENGINEER ({$emp->name}): Implementasikan seluruh perubahan kode, navigasi, data, state UI, test, & build sesuai instruksi revisi + `docs/UI_UX_SPEC.md` & aset PNG dari Winda di bawah (`image-generator` cukup dipakai bila masih ada aset kurang; jangan menimpa peran desain Winda): {$validated['instructions']}",
                    $slug === 'qa' && count($orderedSlugs) > 1 => "Verifikasi hasil revisi #{$nextRevisionNumber} ({$validated['instructions']}) termasuk screenshot live & test terkait, lalu cantumkan VERDICT: PASS/FAIL.",
                    $slug === 'security' && count($orderedSlugs) > 1 => "Audit ulang keamanan pasca revisi #{$nextRevisionNumber} ({$validated['instructions']}), perbarui docs/AUDIT_REPORT.md & docs/audit_findings.json, lalu cantumkan VERDICT: PASS/FAIL.",
                    $slug === 'ugc_reviewer' => "Inspeksi menyeluruh hasil revisi #{$nextRevisionNumber} ({$validated['instructions']}): cek semua frame, audio, logo, & subtitle sekaligus lalu tutup docs/VIDEO_REVIEW.md dengan VERDICT: PASS/FAIL.",
                    $slug === 'ugc_qc' => "Finalisasi 1 paket posting terbaik per platform di docs/POSTING_PACK.md & verifikasi kepatuhan pasca revisi #{$nextRevisionNumber} ({$validated['instructions']}) lalu tutup docs/QA_REPORT.md dengan VERDICT: PASS/FAIL.",
                    default => $validated['instructions'],
                };

                // Consolidate consecutive client revisions for BOTH Floor 1 & Floor 2:
                // if this role already has a Pending task (auditing or revision), merge all new revision points
                // into that single task so 2-3 back-to-back revisions execute together in ONE pass!
                $existingPendingRoleTask = $project->tasks()
                    ->where('employee_id', $emp->id)
                    ->whereIn('stage', ['revision', 'auditing'])
                    ->where('status', TaskStatus::Pending)
                    ->orderBy('id')
                    ->first();

                if ($existingPendingRoleTask instanceof ProjectTask) {
                    $existingPendingRoleTask->update([
                        'title' => ($isAuditRole || in_array($slug, ['ugc_reviewer', 'ugc_qc'], true))
                            ? "Audit & Verifikasi Menyeluruh (hingga Revisi #{$nextRevisionNumber})"
                            : "Revisi Klien Terpadu (hingga #{$nextRevisionNumber}) — {$emp->name}",
                        'instructions' => trim((string) $existingPendingRoleTask->instructions)
                            ."\n\n- Revisi #{$nextRevisionNumber} (WAJIB dikerjakan sekaligus bersama poin di atas dalam 1 putaran): {$taskInstructions}",
                        'iteration' => $nextRevisionNumber + 1,
                    ]);

                    if ($firstTask === null) {
                        $firstTask = $existingPendingRoleTask;
                    }

                    continue;
                }

                $createdTask = ProjectTask::query()->create([
                    'project_id' => $project->id,
                    'employee_id' => $emp->id,
                    'stage' => $targetStage,
                    'title' => "Revisi Klien #{$nextRevisionNumber} ({$emp->name})",
                    'instructions' => $taskInstructions,
                    'status' => TaskStatus::Pending,
                    'output_summary' => null,
                    'iteration' => $nextRevisionNumber + 1,
                ]);

                if ($firstTask === null) {
                    $firstTask = $createdTask;
                }
            }

            /** @var array<int, UploadedFile> $files */
            $files = $request->file('attachments', []);
            $this->storeAttachments(
                $project,
                $firstTask,
                $files,
                ArtifactType::RevisionAttachment,
                "Lampiran Revisi #{$revision->revision_number}"
            );

            $firstEmployee = $employees->get($firstSlug);
            $teamLabel = implode(' → ', $assignedNames);
            $modeLabel = (($validated['revision_mode'] ?? 'auto') === 'manual' || ! empty($validated['target_employee_slugs']))
                ? 'Manual'
                : 'Otomatis';

            $ownerName = $this->resolveOwnerName($request);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $firstTask?->id,
                'employee_slug' => 'owner',
                'employee_name' => $ownerName,
                'role_title' => "Revisi {$modeLabel}",
                'level' => 'info',
                'message' => "Revisi #{$nextRevisionNumber} ({$modeLabel}) diteruskan ke [{$teamLabel}]: {$validated['instructions']}",
            ]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $firstTask?->id,
                'employee_slug' => $firstEmployee?->slug ?? 'pm',
                'employee_name' => $firstEmployee?->name ?? 'Iyan',
                'role_title' => $firstEmployee?->title ?? 'Product Manager (PM)',
                'level' => 'info',
                'message' => "Revisi Klien #{$nextRevisionNumber} ({$modeLabel}) diterima untuk dikerjakan [{$teamLabel}]: {$validated['instructions']}",
            ]);
        });

        AgyRunnerService::clearStopRequest($project->id);
        if (! $pipelineAlreadyRunning) {
            RunProjectPipelineJob::dispatch($project->id)->onQueue('high');
        }

        return redirect()
            ->route('dashboard', $project->floor === 2 ? ['floor' => 2, 'project' => $project->id] : ['project' => $project->id])
            ->with('status', $pipelineAlreadyRunning
                ? "Revisi #{$project->revision_count} ditambahkan ke antrean — akan otomatis dilanjutkan setelah tugas yang sedang berjalan selesai!"
                : "Revisi #{$project->revision_count} untuk proyek \"{$project->name}\" telah dikirim ke antrean tim!");
    }

    public function stop(Request $request, Project $project): RedirectResponse
    {
        $ownerName = $this->resolveOwnerName($request);
        AgyRunnerService::requestStop($project->id);
        $pidFile = AgyRunnerService::pidFilePath($project->id);
        if (is_file($pidFile)) {
            $pid = (int) trim((string) @file_get_contents($pidFile));
            if ($pid > 0) {
                AgyRunnerService::terminateProcessTree($pid);
            }
            @unlink($pidFile);
        }
        $jobLockFile = storage_path("kantor-ai/pids/job-{$project->id}.json");
        if (is_file($jobLockFile)) {
            $meta = json_decode((string) @file_get_contents($jobLockFile), true);
            $jobPid = is_array($meta) ? (int) ($meta['pid'] ?? 0) : 0;
            if ($jobPid > 0 && $jobPid !== getmypid()) {
                AgyRunnerService::terminateProcessTree($jobPid);
            }
            @unlink($jobLockFile);
        }

        if (Schema::hasTable('jobs')) {
            foreach (DB::table('jobs')->get(['id', 'payload']) as $row) {
                $rawPayload = (string) ($row->payload ?? '');
                $decoded = json_decode($rawPayload, true);
                $commandSerialized = is_array($decoded) ? (string) ($decoded['data']['command'] ?? '') : '';
                if (
                    str_contains($commandSerialized, "projectId\";i:{$project->id};")
                    || str_contains($rawPayload, "projectId\\\";i:{$project->id};")
                ) {
                    DB::table('jobs')->where('id', $row->id)->delete();
                }
            }
        }

        Cache::lock("kantor-pipeline-run-{$project->id}")->forceRelease();

        DB::transaction(function () use ($project, $ownerName): void {
            $runningTask = $project->tasks()
                ->with('employee')
                ->where('status', TaskStatus::Running)
                ->orderBy('id')
                ->first();

            $runningTaskIds = $project->tasks()
                ->where('status', TaskStatus::Running)
                ->pluck('id');

            if ($runningTaskIds->isNotEmpty()) {
                TaskRun::query()
                    ->whereIn('project_task_id', $runningTaskIds)
                    ->where('status', RunStatus::Running)
                    ->update([
                        'status' => RunStatus::Failed,
                        'finished_at' => now(),
                    ]);
            }

            $project->tasks()
                ->where('status', TaskStatus::Running)
                ->update([
                    'status' => TaskStatus::Failed,
                    'output_summary' => "Dihentikan manual oleh {$ownerName}.",
                ]);

            $project->update([
                'status' => ProjectStatus::Failed,
                'current_stage' => $runningTask?->employee?->slug ?? $project->current_stage,
            ]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $runningTask?->id,
                'employee_slug' => $runningTask?->employee?->slug ?? 'system',
                'employee_name' => $runningTask?->employee?->name ?? 'Sistem',
                'role_title' => $runningTask?->employee?->title ?? 'Orkestrator',
                'level' => 'warning',
                'message' => "Pekerjaan proyek \"{$project->name}\" dihentikan manual oleh {$ownerName}.",
            ]);
        });

        $hasOtherActive = Project::query()
            ->where('floor', $project->floor)
            ->where('id', '!=', $project->id)
            ->whereIn('status', [
                ProjectStatus::Queued->value,
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ])
            ->exists();

        $routeParams = $hasOtherActive
            ? ($project->floor === 2 ? ['floor' => 2] : [])
            : ($project->floor === 2 ? ['floor' => 2, 'project' => $project->id] : ['project' => $project->id]);

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Pekerjaan proyek \"{$project->name}\" telah dihentikan. Klik Lanjutkan jika ingin meneruskan nanti.");
    }

    public function stopAll(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $ownerName = $this->resolveOwnerName($request);
        $scope = (string) $request->input('scope', 'floor');
        $floorInput = $request->integer('floor', 1) === 2 ? 2 : 1;

        $activeStatuses = [
            ProjectStatus::Queued->value,
            ProjectStatus::Planning->value,
            ProjectStatus::Designing->value,
            ProjectStatus::Building->value,
            ProjectStatus::Auditing->value,
            ProjectStatus::NeedsRevision->value,
        ];

        $query = Project::query()->where(function ($q) use ($activeStatuses): void {
            $q->whereIn('status', $activeStatuses)
                ->orWhereHas('tasks', fn ($tq) => $tq->where('status', TaskStatus::Running));
        });

        if ($scope !== 'all') {
            $query->where('floor', $floorInput);
        }

        $projects = $query->get();
        $stoppedCount = 0;

        foreach ($projects as $project) {
            AgyRunnerService::requestStop($project->id);
            $pidFile = AgyRunnerService::pidFilePath($project->id);
            if (is_file($pidFile)) {
                $pid = (int) trim((string) @file_get_contents($pidFile));
                if ($pid > 0) {
                    AgyRunnerService::terminateProcessTree($pid);
                    if (function_exists('posix_kill')) {
                        @posix_kill($pid, 15);
                    }
                }
                @unlink($pidFile);
            }
            @unlink(storage_path("kantor-ai/pids/job-{$project->id}.json"));
            Cache::lock("kantor-pipeline-run-{$project->id}")->forceRelease();

            if (Schema::hasTable('jobs')) {
                foreach (DB::table('jobs')->get(['id', 'payload']) as $row) {
                    $rawPayload = (string) ($row->payload ?? '');
                    if (
                        str_contains($rawPayload, "projectId\";i:{$project->id};")
                        || str_contains($rawPayload, "projectId\\\";i:{$project->id};")
                    ) {
                        DB::table('jobs')->where('id', $row->id)->delete();
                    }
                }
            }

            DB::transaction(function () use ($project, $ownerName): void {
                $runningTaskIds = $project->tasks()->where('status', TaskStatus::Running)->pluck('id');
                if ($runningTaskIds->isNotEmpty()) {
                    TaskRun::query()
                        ->whereIn('project_task_id', $runningTaskIds)
                        ->where('status', RunStatus::Running)
                        ->update([
                            'status' => RunStatus::Failed,
                            'finished_at' => now(),
                        ]);
                }

                $project->tasks()
                    ->where('status', TaskStatus::Running)
                    ->update([
                        'status' => TaskStatus::Failed,
                        'output_summary' => "Dihentikan manual oleh {$ownerName} (Hentikan Semua).",
                    ]);

                $project->update(['status' => ProjectStatus::Failed]);

                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'employee_slug' => 'owner',
                    'employee_name' => $ownerName,
                    'role_title' => 'Kontrol Massal',
                    'level' => 'warning',
                    'message' => "Pekerjaan proyek \"{$project->name}\" dihentikan oleh {$ownerName} melalui Hentikan Semua.",
                ]);
            });

            $stoppedCount++;
        }

        $msg = $stoppedCount > 0
            ? "Berhasil menghentikan {$stoppedCount} proyek aktif/antrean sekaligus."
            : 'Tidak ada proyek yang sedang berjalan atau mengantre saat ini.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'stopped_count' => $stoppedCount, 'message' => $msg]);
        }

        return redirect()
            ->route('dashboard', $floorInput === 2 ? ['floor' => 2] : [])
            ->with('status', $msg);
    }

    public function skipTask(Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        $ownerName = $this->resolveOwnerName($request);

        $routeParams = ['floor' => (int) $project->floor, 'project' => $project->id];

        if ($task->status !== TaskStatus::Pending) {
            return redirect()
                ->route('dashboard', $routeParams)
                ->withErrors(['task' => "Tugas #{$task->id} ({$task->title}) tidak berstatus Pending sehingga tidak bisa dilewati."]);
        }

        $task->update([
            'status' => TaskStatus::Skipped,
            'output_summary' => "Dilewati manual oleh {$ownerName} dari Panel Antrean.",
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => 'owner',
            'employee_name' => $ownerName,
            'role_title' => 'Kontrol Antrean',
            'level' => 'warning',
            'message' => "Tugas #{$task->id} ({$task->title}) dilewati manual dari antrean.",
        ]);

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Tugas #{$task->id} ({$task->title}) berhasil dilewati.");
    }

    public function retryTask(Request $request, Project $project, ProjectTask $task): RedirectResponse
    {
        abort_unless((int) $task->project_id === (int) $project->id, 404);
        $ownerName = $this->resolveOwnerName($request);

        $routeParams = ['floor' => (int) $project->floor, 'project' => $project->id];

        if (! in_array($task->status, [TaskStatus::Failed, TaskStatus::Skipped], true)) {
            return redirect()
                ->route('dashboard', $routeParams)
                ->withErrors(['task' => 'Hanya tugas berstatus Failed atau Skipped yang bisa diulangi.']);
        }

        $task->update([
            'status' => TaskStatus::Pending,
            'output_summary' => null,
            'started_at' => null,
            'finished_at' => null,
        ]);

        $project->update([
            'status' => $task->stage === 'revision' ? ProjectStatus::NeedsRevision : ProjectStatus::Queued,
            'current_stage' => $task->employee?->slug ?? $project->current_stage,
        ]);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'project_task_id' => $task->id,
            'employee_slug' => 'owner',
            'employee_name' => $ownerName,
            'role_title' => 'Kontrol Antrean',
            'level' => 'info',
            'message' => "Tugas #{$task->id} ({$task->title}) dijadwalkan ulang ke antrean.",
        ]);

        AgyRunnerService::clearStopRequest((int) $project->id);

        if (! RunProjectPipelineJob::isPipelineRunning((int) $project->id)) {
            RunProjectPipelineJob::dispatch($project->id)->onQueue('high');
        }

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Tugas #{$task->id} ({$task->title}) dimasukkan kembali ke antrean eksekusi.");
    }

    /**
     * Collect Tari (ugc_reviewer) & Nadia (ugc_qc) review findings, revisions needed,
     * and PASS/FAIL iteration history from Floor 2 workspace files & project tasks.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function collectFloor2ReviewAndRevisions(Project $project, string $workspacePath): array
    {
        $findings = [];
        $reviews = [];

        $reviewFiles = [
            ['rel' => 'docs/VIDEO_REVIEW.md', 'owner' => 'Tari (Video & Audio Reviewer)'],
            ['rel' => 'docs/QA_REPORT.md', 'owner' => 'Nadia (QC Kepatuhan & Paket)'],
        ];

        $idx = 1;
        foreach ($reviewFiles as $rf) {
            $abs = rtrim($workspacePath, '/').'/'.$rf['rel'];
            if ($workspacePath === '' || ! File::exists($abs)) {
                continue;
            }
            $content = (string) File::get($abs);
            if (trim($content) === '') {
                continue;
            }

            $verdictFail = preg_match('/VERDICT:\s*FAIL/i', $content) === 1;
            $verdictPass = preg_match('/VERDICT:\s*PASS/i', $content) === 1;
            $status = $verdictFail ? 'open' : 'fixed';
            $fileFindingsCount = 0;

            // 1. Parse structured Markdown section findings (e.g. "### Temuan #1 [KRITIS — Adegan 1..8]: Judul" or "### 1. Judul")
            if (preg_match_all('/(?:^|\n)#{3,4}\s+((?:Temuan|Catatan|Masalah|Issue|Poin|Revisi|\d+\.)[^\n]+)\n([\s\S]*?)(?=(?:\n#{2,4}\s+)|(?:\n---\s*\n)|(?:\nVERDICT:)|\z)/iu', $content, $secMatches, PREG_SET_ORDER)) {
                foreach ($secMatches as $sm) {
                    $rawHeading = trim(str_replace(['**', '`'], '', strip_tags((string) $sm[1])));
                    $rawSectionBody = trim((string) $sm[2]);

                    $sev = 'high';
                    if (preg_match('/\[(KRITIS|CRITICAL|FATAL|HIGH|MAYOR|MAJOR|MEDIUM|SEDANG|MINOR|LOW)[^\]]*\]/iu', $rawHeading, $sevMatch)) {
                        $sevWord = strtoupper($sevMatch[1]);
                        $sev = in_array($sevWord, ['KRITIS', 'CRITICAL', 'FATAL', 'HIGH'], true)
                            ? 'high'
                            : (in_array($sevWord, ['MAYOR', 'MAJOR', 'MEDIUM', 'SEDANG'], true) ? 'medium' : 'low');
                    }

                    $cleanLines = [];
                    foreach (preg_split('/\R/u', $rawSectionBody) ?: [] as $ln) {
                        $ln = trim((string) preg_replace('/^\s*[-*•\d.]+\s*/u', '', trim($ln)));
                        $ln = trim((string) preg_replace('/\s+/', ' ', str_replace(['**', '`', '*'], '', $ln)));
                        if ($ln !== '') {
                            $cleanLines[] = $ln;
                        }
                    }
                    $detailText = implode(' • ', array_slice($cleanLines, 0, 3));

                    $findings[] = [
                        'id' => 9000 + $idx++,
                        'category' => 'review',
                        'severity' => $verdictFail ? $sev : 'info',
                        'title' => "{$rf['owner']} — {$rawHeading}",
                        'description' => $detailText !== '' ? Str::limit($detailText, 420) : 'Klik Buka Laporan Lengkap untuk rincian perbaikan.',
                        'file_ref' => $rf['rel'],
                        'status' => $status,
                        'status_label' => $verdictFail ? 'Perlu Revisi' : '✓ Terverifikasi',
                    ];
                    $fileFindingsCount++;
                }
            }

            // 2. Parse numbered or bulleted bold items (e.g. "1. **Judul**:\n  - Penjelasan" or "- **[HIGH] Judul**: Penjelasan")
            $parseScope = $content;
            if ($verdictFail && preg_match('/(?:^|\n)##\s+[^\n]*(?:Daftar Perbaikan|Temuan Wajib|Perbaikan Wajib|Action Plan|Catatan Perbaikan)[^\n]*\n([\s\S]*?)(?=(?:\nVERDICT:)|\z)/iu', $content, $scopeMatch)) {
                $parseScope = (string) $scopeMatch[1];
            }
            if ($fileFindingsCount === 0 && preg_match_all('/(?:^|\n)\s*(?:\d+\.|[-*])\s+\*\*([^*]+)\*\*:?[ \t]*([^\n]*(?:\n[ \t]+[-*]\s+[^\n]+)*)/u', $parseScope, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $m) {
                    $title = trim(strip_tags((string) $m[1]));
                    $cleanMetaTitle = trim($title, ": \t\n\r\0\x0B");
                    if (preg_match('/^(Proyek|Nama Proyek|Judul Konten|Reviewer|Auditor|Iterasi|Iterasi Audit|Tanggal|Waktu|File|File Video|File Utama.*|File yang Diaudit|Sumber Kode|Frame QC|Format.*|Kategori.*|Platform.*|Durasi|Status|Verdict|Hasil Akhir|Standar Kelulusan|Status Teknis.*|Sinkronisasi.*|Loudness.*|Kebersihan.*|Evaluasi.*|Voiceover.*)$/iu', $cleanMetaTitle)) {
                        continue;
                    }
                    $body = trim((string) preg_replace('/\s+/', ' ', str_replace(['**', '`'], '', (string) $m[2])));
                    $combinedItem = $title.' '.$body;
                    if ($verdictFail && preg_match('/\b(tidak\s+perlu\s+revisi|pass\b|lolos\s+qc|lulus\s+qc|100%\s+bersih|sinkron\s+sempurna)\b/iu', $combinedItem) === 1) {
                        continue;
                    }
                    $fromActionSection = $parseScope !== $content;
                    $isIssue = $verdictFail && (
                        $fromActionSection
                        || preg_match('/fail|perlu\s+(?:perbaikan|revisi|diperbaiki)|gagal|meleset|memotong|kurang|cacat|tabrak|robek|potong|buram|bisu|pindahkan|ganti|perbaiki|ubah|rapikan|selaraskan|tambahkan/iu', $combinedItem) === 1
                    );
                    if ($verdictFail && ! $isIssue) {
                        continue;
                    }
                    $findings[] = [
                        'id' => 9000 + $idx++,
                        'category' => 'review',
                        'severity' => $isIssue ? 'high' : 'info',
                        'title' => "{$rf['owner']} — {$cleanMetaTitle}",
                        'description' => $body !== '' ? Str::limit($body, 380) : 'Klik Buka Laporan Lengkap untuk rincian perbaikan.',
                        'file_ref' => $rf['rel'],
                        'status' => $isIssue ? 'open' : $status,
                        'status_label' => $isIssue ? 'Perlu Revisi' : '✓ Terverifikasi',
                    ];
                    $fileFindingsCount++;
                }
            }

            // 3. Parse FAIL table rows if no structured section/bullet items matched
            if ($fileFindingsCount === 0 && $verdictFail && preg_match_all('/^\|\s*([^|]+)\|\s*([^|]+)\|\s*([^|]+)\|\s*\*{0,2}FAIL\*{0,2}\s*\|/imu', $content, $tblMatches, PREG_SET_ORDER)) {
                foreach ($tblMatches as $tm) {
                    $param = trim(str_replace(['**', '`'], '', (string) $tm[1]));
                    $measured = trim(str_replace(['**', '`'], '', (string) $tm[2]));
                    $std = trim(str_replace(['**', '`'], '', (string) $tm[3]));
                    $findings[] = [
                        'id' => 9000 + $idx++,
                        'category' => 'review',
                        'severity' => 'high',
                        'title' => "{$rf['owner']} — {$param}",
                        'description' => Str::limit("Temuan: {$measured} (Standar: {$std})", 360),
                        'file_ref' => $rf['rel'],
                        'status' => 'open',
                        'status_label' => 'Perlu Revisi',
                    ];
                    $fileFindingsCount++;
                }
            }

            // 4. Fallback summary only when file has no extractable items at all
            if ($fileFindingsCount === 0 && ($verdictPass || $verdictFail)) {
                $cleanExcerpt = trim((string) preg_replace('/\s+/', ' ', strip_tags(str_replace(['#', '*', '`', '|', '---'], ' ', $content))));
                $findings[] = [
                    'id' => 9000 + $idx++,
                    'category' => 'review',
                    'severity' => $verdictFail ? 'high' : 'info',
                    'title' => $rf['owner'],
                    'description' => $verdictFail
                        ? Str::limit($cleanExcerpt, 340)
                        : 'Seluruh parameter kualitas video, audio, subtitle, dan paket posting lolos QC.',
                    'file_ref' => $rf['rel'],
                    'status' => $status,
                    'status_label' => $verdictFail ? 'Perlu Revisi' : '✓ Lulus QC',
                ];
            }
        }

        $allProjectTasks = $project->tasks()->with('employee')->orderByDesc('id')->get();
        $reviewTasks = $allProjectTasks->filter(
            fn (ProjectTask $t): bool => in_array($t->employee?->slug ?? '', ['ugc_reviewer', 'ugc_qc'], true)
        )->values();
        $hasFixForIter = static function (int $iter) use ($allProjectTasks): bool {
            return $allProjectTasks->contains(
                fn (ProjectTask $pt): bool => $pt->stage === 'revision' && (int) $pt->iteration >= $iter
            );
        };
        $videoReviewFailing = File::exists(rtrim($workspacePath, '/').'/docs/VIDEO_REVIEW.md')
            && preg_match('/VERDICT:\s*FAIL/i', (string) File::get(rtrim($workspacePath, '/').'/docs/VIDEO_REVIEW.md')) === 1;
        $qaReportFailing = File::exists(rtrim($workspacePath, '/').'/docs/QA_REPORT.md')
            && preg_match('/VERDICT:\s*FAIL/i', (string) File::get(rtrim($workspacePath, '/').'/docs/QA_REPORT.md')) === 1;

        foreach ($reviewTasks as $t) {
            $empSlug = $t->employee?->slug ?? '';
            $empName = $t->employee?->name ?? ($empSlug === 'ugc_qc' ? 'Nadia' : 'Tari');
            $rawOutput = trim((string) $t->output_summary);
            $cleanOutput = trim((string) preg_replace('/\[([^\]]+)\]\s*\(\s*file:\/\/[^)]+\)/su', '$1', $rawOutput));
            $cleanOutput = trim((string) preg_replace('/file:\/\/\S+/u', '', $cleanOutput));
            $cleanOutput = trim((string) preg_replace('/\s+/', ' ', str_replace(['**', '`'], '', $cleanOutput)));
            if (str_starts_with($cleanOutput, 'Sedang menyusun kode')) {
                $cleanOutput = '';
            }

            $iterNum = max(1, (int) $t->iteration);
            $reportCurrentlyFailing = ($empSlug === 'ugc_reviewer' && $videoReviewFailing) || ($empSlug === 'ugc_qc' && $qaReportFailing);
            $triggeredRevision = $hasFixForIter($iterNum + 1) || ($t->status === TaskStatus::Passed && $reportCurrentlyFailing);

            $needsFix = str_contains(strtoupper($rawOutput), 'VERDICT: FAIL')
                || $t->status === TaskStatus::Failed
                || $triggeredRevision;

            $revStatus = match (true) {
                $t->status === TaskStatus::Running => 'in_progress',
                $t->status === TaskStatus::Pending => 'waiting',
                $needsFix => 'needs_revision',
                $t->status === TaskStatus::Passed => 'completed',
                default => 'waiting',
            };

            $findingTitlesShort = collect($findings)
                ->pluck('title')
                ->map(fn ($ft): string => trim((string) preg_replace('/^[^—]+—\s*/u', '', (string) $ft)))
                ->take(2)
                ->implode('; ');
            $findingsTotal = count($findings);

            $historyDesc = match ($revStatus) {
                'in_progress' => $empSlug === 'ugc_qc'
                    ? 'Nadia sedang memverifikasi kepatuhan platform & menyusun paket siap posting.'
                    : 'Tari sedang memeriksa kualitas visual frame 9:16, kejernihan voiceover, & sinkronisasi subtitle.',
                'waiting' => "Menunggu giliran verifikasi otomatis setelah tahap sebelumnya selesai ({$t->title}).",
                'needs_revision' => $findingsTotal > 0
                    ? Str::limit("Menemukan {$findingsTotal} catatan perbaikan wajib ({$findingTitlesShort}). Rincian lengkap ada di kolom kiri.", 260)
                    : ($cleanOutput !== '' ? Str::limit($cleanOutput, 240) : 'Menemukan catatan perbaikan yang sedang dikerjakan ulang oleh tim Studio.'),
                'completed' => 'Seluruh parameter visual, sinkronisasi suara, subtitle, & kepatuhan dinyatakan LULUS (VERDICT: PASS).',
            };

            $reviews[] = [
                'id' => $t->id,
                'revision_number' => $iterNum,
                'target_employee_slug' => strtoupper($empName).' • '.($empSlug === 'ugc_qc' ? 'QC & Paket' : 'Review Video/Audio'),
                'instructions' => $historyDesc,
                'status' => $revStatus,
                'created_at' => $t->finished_at?->diffForHumans() ?? $t->updated_at?->diffForHumans(),
            ];

            // Only emit task-level finding if the task itself crashed/failed AND no report file findings exist yet
            if ($findings === [] && $needsFix && $cleanOutput !== '') {
                $findings[] = [
                    'id' => 9500 + $t->id,
                    'category' => 'review',
                    'severity' => 'high',
                    'title' => "{$empName} • {$t->title}",
                    'description' => Str::limit($cleanOutput, 340),
                    'file_ref' => $empSlug === 'ugc_qc' ? 'docs/QA_REPORT.md' : 'docs/VIDEO_REVIEW.md',
                    'status' => 'open',
                    'status_label' => 'Perlu Revisi',
                ];
            }
        }

        return [$findings, $reviews];
    }

    /**
     * @return array{is_git: bool, files: array<int, array{status: string, path: string}>, diff_preview: string}
     */
    private function collectGitChanges(string $workspacePath): array
    {
        if ($workspacePath === '' || ! File::isDirectory("{$workspacePath}/.git")) {
            return ['is_git' => false, 'files' => [], 'diff_preview' => ''];
        }

        $runGit = static function (array $cmd) use ($workspacePath): string {
            try {
                $proc = new Process($cmd, $workspacePath);
                $proc->setTimeout(3);
                $proc->run();

                return $proc->isSuccessful() ? trim($proc->getOutput()) : '';
            } catch (\Throwable) {
                return '';
            }
        };

        $statusOut = $runGit(['git', 'status', '--short', '--untracked-files=all']);
        $files = [];
        if ($statusOut !== '') {
            foreach (explode("\n", $statusOut) as $line) {
                $line = rtrim($line);
                if ($line === '' || strlen($line) < 4) {
                    continue;
                }
                $files[] = [
                    'status' => trim(substr($line, 0, 2)),
                    'path' => trim(substr($line, 3)),
                ];
                if (count($files) >= 60) {
                    break;
                }
            }
        }

        $diffText = $runGit(['git', 'diff', '--unified=2', '--no-color']);
        if ($diffText === '' && $files !== []) {
            $diffText = $runGit(['git', 'log', '-n', '5', '--stat', '--oneline', '--no-color']);
        }

        return [
            'is_git' => true,
            'files' => $files,
            'diff_preview' => Str::limit($diffText, 8000, "\n... (diff dipotong untuk performa)"),
        ];
    }

    public function deployGithub(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'repo' => ['required', 'string', 'max:255'],
            'branch' => ['nullable', 'string', 'max:80', 'regex:/^[A-Za-z0-9._\-\/]+$/'],
            'token' => ['nullable', 'string', 'max:255'],
            'commit_message' => ['nullable', 'string', 'max:180'],
            'visibility' => ['nullable', 'string', Rule::in(['private', 'public'])],
        ]);

        $workspacePath = (string) $project->workspace_path;
        if ($workspacePath === '' || ! File::isDirectory($workspacePath)) {
            return response()->json(['ok' => false, 'message' => 'Folder workspace proyek tidak ditemukan.'], 422);
        }

        $rawRepo = trim((string) $validated['repo']);
        $branch = trim((string) ($validated['branch'] ?? 'main')) ?: 'main';
        $token = trim((string) ($validated['token'] ?? ''));
        $commitMessage = trim((string) ($validated['commit_message'] ?? '')) ?: "Deploy dari Kantorku Ai: {$project->name}";
        $isPrivate = ($validated['visibility'] ?? 'private') !== 'public';

        $repoUrl = $rawRepo;
        $allowedRepoPattern = app()->environment('testing')
            ? '/^(?:https?:\/\/|git@github\.com:|file:\/\/)/i'
            : '/^(?:https?:\/\/|git@github\.com:)/i';
        if (! preg_match($allowedRepoPattern, $rawRepo)) {
            if (preg_match('/^[A-Za-z0-9_.\-]+\/[A-Za-z0-9_.\-]+$/', $rawRepo)) {
                $repoUrl = "https://github.com/{$rawRepo}.git";
            } elseif (preg_match('/^[A-Za-z0-9_.\-]+$/', $rawRepo)) {
                if ($token === '') {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Masukkan URL lengkap (https://github.com/user/repo.git) atau sertakan GitHub Personal Access Token untuk membuat repo baru otomatis.',
                    ], 422);
                }

                $httpClient = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(12);
                $caBundle = (string) (getenv('CURL_CA_BUNDLE') ?: getenv('SSL_CERT_FILE') ?: '');
                if ($caBundle !== '' && is_readable($caBundle)) {
                    $httpClient = $httpClient->withOptions(['verify' => $caBundle]);
                }

                $apiRes = $httpClient->post('https://api.github.com/user/repos', [
                    'name' => $rawRepo,
                    'private' => $isPrivate,
                    'description' => Str::limit((string) $project->name, 140),
                ]);

                if (! $apiRes->successful()) {
                    $apiErr = (string) ($apiRes->json('message') ?? 'Gagal membuat repository di GitHub.');

                    return response()->json([
                        'ok' => false,
                        'message' => "GitHub API ({$apiRes->status()}): {$apiErr}",
                    ], 422);
                }

                $repoUrl = (string) ($apiRes->json('clone_url') ?: "https://github.com/{$apiRes->json('full_name')}.git");
            } else {
                return response()->json([
                    'ok' => false,
                    'message' => 'Format repository tidak valid. Gunakan URL GitHub (https://github.com/user/repo.git) atau nama repo.',
                ], 422);
            }
        }

        $safeGitIgnore = "{$workspacePath}/.gitignore";
        if (! File::exists($safeGitIgnore)) {
            File::put($safeGitIgnore, implode("\n", [
                '.env',
                '/vendor/',
                '/node_modules/',
                '/build/',
                '/.dart_tool/',
                'storage/*.key',
                'mobile-app/build/',
                'mobile-app/.dart_tool/',
                '.DS_Store',
            ])."\n");
        }

        $runGit = function (array $args, array $extraEnv = []) use ($workspacePath, $token): array {
            $proc = new Process($args, $workspacePath, array_merge(['GIT_TERMINAL_PROMPT' => '0'], $extraEnv));
            $proc->setTimeout(45);
            $proc->run();
            $out = trim($proc->getOutput()."\n".$proc->getErrorOutput());
            if ($token !== '') {
                $out = str_replace([$token, base64_encode("x-access-token:{$token}")], '***', $out);
            }

            return ['ok' => $proc->isSuccessful(), 'output' => $out];
        };

        if (! File::isDirectory("{$workspacePath}/.git")) {
            $initRes = $runGit(['git', 'init']);
            if (! $initRes['ok']) {
                return response()->json(['ok' => false, 'message' => 'Gagal git init: '.$initRes['output']], 500);
            }
            $runGit(['git', 'config', 'user.name', config('kantor.admin.name', 'Kantorku Ai')]);
            $runGit(['git', 'config', 'user.email', config('kantor.admin.email', 'admin@kantor-ai.local')]);
        } else {
            $nameCheck = $runGit(['git', 'config', 'user.name']);
            if (! $nameCheck['ok'] || $nameCheck['output'] === '') {
                $runGit(['git', 'config', 'user.name', config('kantor.admin.name', 'Kantorku Ai')]);
                $runGit(['git', 'config', 'user.email', config('kantor.admin.email', 'admin@kantor-ai.local')]);
            }
        }

        $runGit(['git', 'add', '-A']);
        $statusCheck = $runGit(['git', 'status', '--porcelain']);
        if ($statusCheck['output'] !== '') {
            $commitRes = $runGit(['git', 'commit', '-m', $commitMessage]);
            if (! $commitRes['ok']) {
                return response()->json(['ok' => false, 'message' => 'Gagal git commit: '.$commitRes['output']], 422);
            }
        }

        $runGit(['git', 'branch', '-M', $branch]);

        $remoteExists = $runGit(['git', 'remote', 'get-url', 'origin']);
        if ($remoteExists['ok']) {
            $runGit(['git', 'remote', 'set-url', 'origin', $repoUrl]);
        } else {
            $runGit(['git', 'remote', 'add', 'origin', $repoUrl]);
        }

        $pushCmd = ['git'];
        if ($token !== '' && str_starts_with(strtolower($repoUrl), 'https://')) {
            $authHeader = 'Authorization: Basic '.base64_encode("x-access-token:{$token}");
            $pushCmd[] = '-c';
            $pushCmd[] = 'credential.helper=';
            $pushCmd[] = '-c';
            $pushCmd[] = "http.https://github.com/.extraheader={$authHeader}";
        }
        array_push($pushCmd, 'push', '-u', 'origin', $branch);

        $pushRes = $runGit($pushCmd);
        if (! $pushRes['ok']) {
            $errOut = $pushRes['output'] ?: 'Periksa URL repo & hak akses/Token GitHub.';
            if (stripos($errOut, 'not allowed by policy') !== false) {
                $errOut .= ' (Koneksi ke github.com diblokir proxy sandbox server lokal — jalankan server Laravel di luar sandbox atau beri izin akses jaringan.)';
            }

            return response()->json([
                'ok' => false,
                'message' => 'Push GitHub gagal: '.Str::limit($errOut, 420),
            ], 422);
        }

        $headProc = $runGit(['git', 'rev-parse', '--short', 'HEAD']);
        $commitHash = $headProc['ok'] ? trim($headProc['output']) : '';
        $cleanBrowseUrl = preg_replace('/\.git$/', '', $repoUrl) ?? $repoUrl;

        $stackCfg = is_array($project->stack_config_json) ? $project->stack_config_json : [];
        $stackCfg['github_repo_url'] = $cleanBrowseUrl;
        $stackCfg['github_branch'] = $branch;
        $stackCfg['github_last_deployed_at'] = now()->setTimezone('Asia/Jakarta')->format('d M Y H:i').' WIB';
        $stackCfg['github_last_commit'] = $commitHash;
        $project->update(['stack_config_json' => $stackCfg]);

        $ownerName = $this->resolveOwnerName($request);

        TaskLog::query()->create([
            'project_id' => $project->id,
            'employee_slug' => 'owner',
            'employee_name' => $ownerName,
            'role_title' => 'Deploy GitHub',
            'level' => 'success',
            'message' => "Kode proyek \"{$project->name}\" berhasil di-push ke GitHub ({$cleanBrowseUrl} @ {$branch} [{$commitHash}]).",
        ]);

        return response()->json([
            'ok' => true,
            'message' => "Berhasil push ke GitHub ({$branch} • {$commitHash})!",
            'github' => [
                'repo_url' => $cleanBrowseUrl,
                'branch' => $branch,
                'last_deployed_at' => $stackCfg['github_last_deployed_at'],
                'last_commit' => $commitHash,
            ],
        ]);
    }

    public function destroy(Project $project, ProjectPreviewService $previewService): RedirectResponse
    {
        $projectId = (int) $project->id;
        $projectName = (string) $project->name;
        $projectSlug = (string) $project->slug;
        $floor = (int) $project->floor;
        $workspacePath = (string) $project->workspace_path;

        $previewService->stop($project);
        AgyRunnerService::requestStop($projectId);
        Cache::lock("kantor-pipeline-run-{$projectId}")->forceRelease();

        $jobLockFile = storage_path("kantor-ai/pids/job-{$projectId}.json");
        if (is_file($jobLockFile)) {
            $meta = json_decode((string) @file_get_contents($jobLockFile), true);
            $jobPid = is_array($meta) ? (int) ($meta['pid'] ?? 0) : 0;
            if ($jobPid > 0 && $jobPid !== getmypid()) {
                AgyRunnerService::terminateProcessTree($jobPid);
            }
            @unlink($jobLockFile);
        }

        @unlink(AgyRunnerService::pidFilePath($projectId));
        @unlink(AgyRunnerService::stopFlagPath($projectId));
        @unlink(storage_path("kantor-ai/builds/apk-build-{$projectId}.json"));
        @unlink(storage_path("kantor-ai/previews/apk-build-{$projectId}.json"));

        if (Schema::hasTable('jobs')) {
            $queuedRows = DB::table('jobs')
                ->where('payload', 'like', '%Project%')
                ->get(['id', 'payload']);
            $jobIdsToDelete = [];
            foreach ($queuedRows as $row) {
                $payload = (string) $row->payload;
                if (
                    str_contains($payload, "projectId\\\";i:{$projectId};")
                    || str_contains($payload, "projectId\";i:{$projectId};")
                ) {
                    $jobIdsToDelete[] = $row->id;
                }
            }
            if ($jobIdsToDelete !== []) {
                DB::table('jobs')->whereIn('id', $jobIdsToDelete)->delete();
            }
        }

        $project->delete();

        $baseReal = realpath((string) config('kantor.workspaces_base'));
        $wsReal = $workspacePath !== '' ? realpath($workspacePath) : false;
        if (
            $baseReal !== false
            && $wsReal !== false
            && str_starts_with($wsReal, rtrim($baseReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
        ) {
            File::deleteDirectory($wsReal);

            $parentDir = dirname($wsReal);
            $parentName = basename($parentDir);
            if (
                str_starts_with($parentName, 'autopilot-')
                && str_starts_with($parentDir, rtrim($baseReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)
                && File::isDirectory($parentDir)
                && File::directories($parentDir) === []
                && File::files($parentDir) === []
            ) {
                File::deleteDirectory($parentDir);
            }
        }

        if ($projectSlug !== '') {
            Storage::disk('local')->deleteDirectory("projects/{$projectSlug}");
        }

        return redirect()
            ->route('dashboard', $floor === 2 ? ['floor' => 2] : [])
            ->with('status', "Proyek \"{$projectName}\" beserta seluruh file workspace berhasil dihapus permanen.");
    }

    public function postToRepliz(Request $request, Project $project, ReplizAutoPostService $repliz): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'account_ids' => ['nullable', 'array'],
            'account_ids.*' => ['string', 'max:120'],
            'schedule_at' => ['nullable', 'string', 'max:60'],
            'caption' => ['nullable', 'string', 'max:2200'],
            'first_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $targets = [];
        if (! empty($validated['account_ids'])) {
            $stackCfgPost = is_array($project->stack_config_json) ? $project->stack_config_json : [];
            $stylePost = strtolower(trim((string) ($stackCfgPost['style_key'] ?? $stackCfgPost['style'] ?? $stackCfgPost['ugc_style'] ?? '')));
            $wmPost = trim((string) ($stackCfgPost['watermark_text'] ?? ''));
            $isMapPost = ($stylePost === '2d_peta' || preg_match('/\b(?:garis|garsi)\s*peta\b/i', $wmPost) === 1);

            $cached = collect(app(\App\Services\MuseVideoService::class)->getSettings()['repliz_cached_accounts'] ?? [])->keyBy('id');
            foreach ($validated['account_ids'] as $aid) {
                $meta = $cached->get($aid);
                $plat = is_array($meta) ? strtolower((string) ($meta['platform'] ?? 'facebook')) : 'facebook';
                $hay = is_array($meta) ? strtolower(trim(((string) ($meta['name'] ?? '')).' '.((string) ($meta['username'] ?? '')))) : '';
                $isGarisPeta = preg_match('/(?:garis|garsi)\s*peta|garispeta/', $hay) === 1;
                $targets[] = [
                    'id' => (string) $aid,
                    'platform' => $plat,
                    'name' => is_array($meta) ? (string) ($meta['name'] ?? $aid) : (string) $aid,
                    'personal_wm' => $isMapPost && ! $isGarisPeta && (str_contains($plat, 'facebook') || str_contains($plat, 'youtube')),
                ];
            }
        }

        $res = $repliz->publishProject(
            $project,
            $targets,
            $validated['schedule_at'] ?? null,
            $validated['caption'] ?? null,
            $validated['first_comment'] ?? null,
        );

        if ($res['posted'] > 0) {
            TaskLog::query()->create([
                'project_id' => $project->id,
                'employee_slug' => 'ugc_qc',
                'employee_name' => 'Nadia',
                'role_title' => 'Auto-Post Repliz',
                'level' => 'success',
                'message' => $res['message'],
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json($res, $res['ok'] ? 200 : 422);
        }

        return redirect()
            ->route('dashboard', ['floor' => (int) $project->floor, 'project' => $project->id])
            ->with($res['ok'] ? 'status' : 'error', $res['message']);
    }

    /**
     * Resolve cached Repliz accounts formatted for quick manual per-platform triggers in the Floor 2 workspace UI.
     *
     * @param  array<string, mixed>  $stackCfg
     * @return array<int, array{id: string, platform: string, label: string, last_ok: bool|null}>
     */
    private function resolveWorkspaceReplizAccounts(string $contentType, string $styleKey, array $stackCfg): array
    {
        $settings = app(MuseVideoService::class)->getSettings();
        $cached = is_array($settings['repliz_cached_accounts'] ?? null) ? $settings['repliz_cached_accounts'] : [];
        $selectedIds = array_values(array_filter(array_map('strval', (array) ($settings['repliz_selected_accounts'] ?? []))));
        $wmText = trim((string) ($stackCfg['watermark_text'] ?? ''));
        $isLongYt = strtolower(trim($contentType)) === 'youtube_long_doc';
        $isMap = ! $isLongYt && (strtolower(trim($styleKey)) === '2d_peta' || preg_match('/\b(?:garis|garsi)\s*peta\b/i', $wmText) === 1);

        $latestStatusByAccount = [];
        foreach ((array) ($stackCfg['repliz_posts'] ?? []) as $attempt) {
            if (! is_array($attempt)) {
                continue;
            }
            foreach ((array) ($attempt['results'] ?? []) as $res) {
                if (is_array($res) && ! empty($res['account_id'])) {
                    $latestStatusByAccount[(string) $res['account_id']] = ! empty($res['ok']);
                }
            }
        }

        $out = [];
        foreach ($cached as $acc) {
            if (! is_array($acc) || empty($acc['id'])) {
                continue;
            }
            if (array_key_exists('is_connected', $acc) && ! $acc['is_connected']) {
                continue;
            }
            $id = (string) $acc['id'];
            $plat = strtolower((string) ($acc['platform'] ?? $acc['type'] ?? ''));
            $hay = strtolower(trim(((string) ($acc['name'] ?? '')).' '.((string) ($acc['username'] ?? ''))));
            $isGarisPeta = preg_match('/(?:garis|garsi)\s*peta|garispeta/', $hay) === 1;
            $projectTargetIds = array_values(array_filter(array_map('strval', (array) ($stackCfg['repliz_target_account_ids'] ?? []))));

            if ($projectTargetIds !== []) {
                if (! in_array($id, $projectTargetIds, true)) {
                    continue;
                }
            } elseif ($isLongYt) {
                if (! str_contains($plat, 'youtube') || $isGarisPeta) {
                    continue;
                }
            } elseif ($isMap) {
                if ($isGarisPeta && str_contains($plat, 'youtube')) {
                    continue;
                }
                $isIgPeta = $isGarisPeta && str_contains($plat, 'instagram');
                $isPersonalYtFb = ! $isGarisPeta && (str_contains($plat, 'facebook') || str_contains($plat, 'youtube'))
                    && ($selectedIds === [] || in_array($id, $selectedIds, true) || str_contains($hay, 'alwi'));
                if (! $isIgPeta && ! $isPersonalYtFb) {
                    continue;
                }
            } elseif ($isGarisPeta || ($selectedIds !== [] && ! in_array($id, $selectedIds, true))) {
                continue;
            }

            $shortPlat = str_contains($plat, 'instagram') ? 'IG' : (str_contains($plat, 'youtube') ? 'YT' : (str_contains($plat, 'facebook') ? 'FB' : strtoupper($plat)));
            $lastOk = array_key_exists($id, $latestStatusByAccount) ? $latestStatusByAccount[$id] : null;
            $label = $lastOk === true
                ? "{$shortPlat} ✓"
                : ($lastOk === false ? "Ulang {$shortPlat}" : "Post {$shortPlat}");
            $out[] = [
                'id' => $id,
                'platform' => $plat,
                'label' => $label,
                'last_ok' => $lastOk,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: string, 1: array<int, string>}
     */
    private function resolveRevisionTargets(Project $project, array $validated): array
    {
        if ($project->floor === 2) {
            $canonicalOrder = ['ugc_strategist', 'ugc_script', 'ugc_producer', 'ugc_reviewer', 'ugc_qc'];
            $mode = (string) ($validated['revision_mode'] ?? '');
            $singleSlug = (string) ($validated['target_employee_slug'] ?? '');
            /** @var array<int, string> $multiSlugs */
            $multiSlugs = array_values(array_filter(array_map('strval', $validated['target_employee_slugs'] ?? [])));

            if ($mode === 'auto' || $singleSlug === 'auto' || ($multiSlugs === [] && $singleSlug === '')) {
                $instr = strtolower((string) ($validated['instructions'] ?? ''));
                $needsStrategistOrScript = (bool) preg_match('/\b(topik|ide|naskah|script|cerita|narasi|durasi|ganti produk|ganti tema|hook)\b/i', $instr);
                $isVisualOrProductionOnly = (bool) preg_match('/\b(logo|watermark|subtitle|suara|audio|tts|animasi|warna|font|adegan|scene|video|gambar|crop|frame|caption|posting)\b/i', $instr);

                if ($isVisualOrProductionOnly && ! $needsStrategistOrScript) {
                    return ['auto', ['ugc_producer', 'ugc_reviewer', 'ugc_qc']];
                }

                return ['auto', $canonicalOrder];
            }

            $chosen = $multiSlugs !== [] ? $multiSlugs : [$singleSlug];
            if (! empty($validated['include_qa_check'])) {
                if (! in_array('ugc_reviewer', $chosen, true)) {
                    $chosen[] = 'ugc_reviewer';
                }
                if (! in_array('ugc_qc', $chosen, true)) {
                    $chosen[] = 'ugc_qc';
                }
            }

            $ordered = array_values(array_intersect($canonicalOrder, array_unique($chosen)));
            $joined = implode(',', $ordered);
            $recordSlug = strlen($joined) <= 32 ? $joined : 'multi-tim';

            return [$recordSlug, $ordered];
        }

        $canonicalOrder = ['pm', 'uiux', 'backend', 'mobile', 'qa', 'security'];
        $mode = (string) ($validated['revision_mode'] ?? '');
        $singleSlug = (string) ($validated['target_employee_slug'] ?? '');
        /** @var array<int, string> $multiSlugs */
        $multiSlugs = array_values(array_filter(array_map('strval', $validated['target_employee_slugs'] ?? [])));

        if ($mode === 'auto' || $singleSlug === 'auto' || ($multiSlugs === [] && $singleSlug === '')) {
            $instr = strtolower((string) ($validated['instructions'] ?? ''));
            $isAuditOrSecurityFocus = (bool) preg_match('/audit|ikram|security|keamanan|owasp|aud-\d+|qa_report|temuan/i', $instr);

            if ($isAuditOrSecurityFocus) {
                $autoSlugs = ['backend'];
                if (! $project->target_type->isWebsiteOnly()) {
                    $autoSlugs[] = 'mobile';
                }
                $autoSlugs[] = 'qa';
                $autoSlugs[] = 'security';

                return ['auto', $autoSlugs];
            }

            $mentionsBackend = (bool) preg_match('/\b(api|endpoint|backend|database|db|sql|migrasi|migration|seeder|webhook|controller|server|midtrans|sanctum|login api|tambah|fitur|voucher|diskon|checkout|bayar)\b/i', $instr);
            $mentionsWeb = (bool) preg_match('/\b(web|website|browser|landing|admin panel|blade|react|next|vue)\b/i', $instr);
            $mentionsMobile = (bool) preg_match('/\b(mobile|flutter|apk|android|ios|dart|layar|tab\d*|menu|notifikasi|notif|overflow|renderflex|navigasi|bottombar)\b/i', $instr);
            $mentionsUiUx = (bool) preg_match('/\b(ui\s*\/?\s*ux|ui|ux|tampilan|desain|design|layout|rapi|kerapian|tab\d*|menu|halaman|laman|tombol|button|warna|ikon|icon|font|spacing|overflow|notifikasi|notif|kartu|card|senada|selaras|seragam|samakan)\b/i', $instr);

            $gamePreset = (string) ($project->stack_config_json['preset'] ?? '');
            $isWebGameProject = $project->target_type === ProjectTargetType::Game
                && in_array($gamePreset, ['phaser_2d', 'threejs_3d', 'html5_canvas_game'], true);
            $isMobileGameProject = $project->target_type === ProjectTargetType::Game
                && in_array($gamePreset, ['flutter_flame', 'flutter_flame_api'], true);

            if ($mentionsUiUx && ! $mentionsBackend) {
                $autoSlugs = ['uiux'];
                if ($project->target_type === ProjectTargetType::MobileOnly || $isMobileGameProject) {
                    $autoSlugs[] = 'mobile';
                } elseif ($project->target_type->isWebsiteOnly() || $isWebGameProject) {
                    $autoSlugs[] = 'backend';
                } else {
                    if ($mentionsWeb || ! $mentionsMobile) {
                        $autoSlugs[] = 'backend';
                    }
                    $autoSlugs[] = 'mobile';
                }
                $autoSlugs[] = 'qa';

                return ['auto', array_values(array_unique($autoSlugs))];
            }

            if ($mentionsMobile && ! $mentionsBackend && ! $mentionsWeb && ! $project->target_type->isWebsiteOnly() && ! $isWebGameProject) {
                return ['auto', ['mobile', 'qa']];
            }

            if ($mentionsBackend && ! $mentionsMobile && ! $mentionsUiUx) {
                $engineerSlug = ($project->target_type === ProjectTargetType::MobileOnly || $isMobileGameProject) ? 'mobile' : 'backend';

                return ['auto', [$engineerSlug, 'qa', 'security']];
            }

            $autoSlugs = ['pm', 'uiux'];
            if ($project->target_type !== ProjectTargetType::MobileOnly && ! $isMobileGameProject) {
                $autoSlugs[] = 'backend';
            }
            if (! $project->target_type->isWebsiteOnly() && ! $isWebGameProject) {
                $autoSlugs[] = 'mobile';
            }
            $autoSlugs[] = 'qa';

            return ['auto', $autoSlugs];
        }

        $chosen = $multiSlugs !== [] ? $multiSlugs : [$singleSlug];
        if (! empty($validated['include_qa_check']) && ! in_array('qa', $chosen, true)) {
            $chosen[] = 'qa';
        }

        $ordered = array_values(array_intersect($canonicalOrder, array_unique($chosen)));
        $joined = implode(',', $ordered);
        $recordSlug = strlen($joined) <= 32 ? $joined : 'multi-tim';

        return [$recordSlug, $ordered];
    }

    public function complete(Request $request, Project $project): RedirectResponse
    {
        $ownerName = $this->resolveOwnerName($request);

        DB::transaction(function () use ($project, $ownerName): void {
            $project->update([
                'status' => ProjectStatus::Completed,
            ]);

            TaskLog::query()->create([
                'project_id' => $project->id,
                'employee_slug' => 'system',
                'employee_name' => $ownerName,
                'role_title' => 'Owner & Director',
                'level' => 'success',
                'progress' => 100,
                'message' => "Proyek \"{$project->name}\" ditandai Selesai oleh {$ownerName} (tetap bisa direvisi kapan saja bila diperlukan).",
            ]);
        });

        RunProjectPipelineJob::dispatchNextWaitingOrAutopilot((int) $project->floor, (int) $project->id);

        $hasNextWork = Project::query()
            ->where('floor', $project->floor)
            ->where('id', '!=', $project->id)
            ->whereIn('status', [
                ProjectStatus::Queued->value,
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ])
            ->exists();

        $routeParams = $hasNextWork
            ? ($project->floor === 2 ? ['floor' => 2] : [])
            : ($project->floor === 2 ? ['floor' => 2, 'project' => $project->id] : ['project' => $project->id]);

        return redirect()
            ->route('dashboard', $routeParams)
            ->with('status', "Proyek \"{$project->name}\" ditandai Selesai! Tombol Revisi tetap tersedia jika butuh perubahan lagi.");
    }

    public function resume(Request $request, Project $project): RedirectResponse
    {
        $ownerName = $this->resolveOwnerName($request);
        AgyRunnerService::clearStopRequest($project->id);
        RunProjectPipelineJob::releaseStaleLock($project->id);

        DB::transaction(function () use ($project, $ownerName): void {
            $project->tasks()
                ->where('status', TaskStatus::Failed)
                ->update([
                    'status' => TaskStatus::Pending,
                    'output_summary' => "Dijadwalkan ulang oleh {$ownerName}.",
                ]);

            $nextPendingTask = $project->tasks()
                ->with('employee')
                ->whereIn('status', [TaskStatus::Pending, TaskStatus::Running])
                ->orderByRaw("CASE
                    WHEN stage = 'planning' THEN 0
                    WHEN stage = 'designing' THEN 1
                    WHEN stage IN ('building', 'building_web', 'building_mobile') THEN 2
                    WHEN stage = 'revision' THEN 3
                    ELSE 4
                END")
                ->orderBy('id')
                ->first();

            $scheduledAuditFix = false;
            if (! $nextPendingTask instanceof ProjectTask) {
                $scheduledAuditFix = RunProjectPipelineJob::scheduleAuditResumeIfUnresolved($project);
                if ($scheduledAuditFix) {
                    $nextPendingTask = $project->tasks()
                        ->with('employee')
                        ->whereIn('status', [TaskStatus::Pending, TaskStatus::Running])
                        ->orderByRaw("CASE
                            WHEN stage = 'planning' THEN 0
                            WHEN stage = 'designing' THEN 1
                            WHEN stage IN ('building', 'building_web', 'building_mobile') THEN 2
                            WHEN stage = 'revision' THEN 3
                            ELSE 4
                        END")
                        ->orderBy('id')
                        ->first();
                }
            }

            $project->update([
                'status' => $scheduledAuditFix ? ProjectStatus::NeedsRevision : ProjectStatus::Queued,
                'current_stage' => $nextPendingTask?->employee?->slug ?? $project->current_stage,
            ]);

            if (! $scheduledAuditFix) {
                $targetWho = $nextPendingTask?->employee?->name;
                TaskLog::query()->create([
                    'project_id' => $project->id,
                    'project_task_id' => $nextPendingTask?->id,
                    'employee_slug' => $nextPendingTask?->employee?->slug ?? 'system',
                    'employee_name' => $targetWho ?? 'Sistem',
                    'role_title' => $nextPendingTask?->employee?->title ?? 'Orkestrator',
                    'level' => 'info',
                    'message' => $targetWho
                        ? "Proyek \"{$project->name}\" dilanjutkan oleh {$ownerName} — fokus meneruskan tahap {$targetWho}."
                        : "Proyek \"{$project->name}\" dilanjutkan oleh {$ownerName} dan masuk antrean worker.",
                ]);
            }
        });

        RunProjectPipelineJob::dispatch($project->id)->onQueue('high');

        $busyOther = Project::query()
            ->where('id', '!=', $project->id)
            ->whereIn('status', [
                ProjectStatus::Planning->value,
                ProjectStatus::Designing->value,
                ProjectStatus::Building->value,
                ProjectStatus::Auditing->value,
                ProjectStatus::NeedsRevision->value,
            ])
            ->first(['id', 'name']);

        $statusNotice = $busyOther !== null
            ? "Proyek \"{$project->name}\" masuk antrean — otomatis berjalan tepat setelah \"{$busyOther->name}\" selesai."
            : "Proyek \"{$project->name}\" dilanjutkan & sedang diproses worker Kantorku Ai!";

        return redirect()
            ->route('dashboard', $project->floor === 2 ? ['floor' => 2, 'project' => $project->id] : ['project' => $project->id])
            ->with('status', $statusNotice);
    }

    public function downloadArtifact(Request $request, Project $project, TaskArtifact $artifact): JsonResponse|StreamedResponse
    {
        if ($artifact->project_id !== $project->id) {
            abort(404);
        }

        if (! Storage::disk('local')->exists($artifact->file_path)) {
            abort(404, 'File lampiran tidak ditemukan.');
        }

        $isImg = $this->isImageFile($artifact->title);
        $isVid = $this->isVideoFile($artifact->title);

        if ($request->string('mode')->toString() === 'json') {
            $rawUrl = route('projects.artifacts.download', ['project' => $project, 'artifact' => $artifact, 'inline' => 1]);
            $dlUrl = route('projects.artifacts.download', [$project, $artifact]);

            if ($isImg || $isVid) {
                return response()->json([
                    'name' => $artifact->title,
                    'is_image' => $isImg,
                    'is_video' => $isVid,
                    'raw_url' => $rawUrl,
                    'download_url' => $dlUrl,
                ]);
            }

            $rawContent = (string) Storage::disk('local')->get($artifact->file_path);
            $truncated = strlen($rawContent) > 120_000;
            $slice = $truncated ? substr($rawContent, 0, 120_000) : $rawContent;
            $utf8 = mb_check_encoding($slice, 'UTF-8') ? $slice : mb_convert_encoding($slice, 'UTF-8', 'UTF-8');

            return response()->json([
                'name' => $artifact->title,
                'is_image' => false,
                'is_video' => false,
                'content' => $utf8,
                'truncated' => $truncated,
                'download_url' => $dlUrl,
            ]);
        }

        if ($request->boolean('inline') && ($isImg || $isVid)) {
            return Storage::disk('local')->response($artifact->file_path, $artifact->title);
        }

        return Storage::disk('local')->download($artifact->file_path, $artifact->title);
    }

    public function downloadZip(Project $project): BinaryFileResponse
    {
        $workspacePath = (string) $project->workspace_path;
        $realRoot = $workspacePath !== '' ? realpath($workspacePath) : false;
        if ($realRoot === false || ! is_dir($realRoot)) {
            abort(404, 'Folder workspace proyek belum tersedia.');
        }

        if (! class_exists(ZipArchive::class)) {
            abort(500, 'Ekstensi ZipArchive tidak tersedia di server PHP.');
        }

        $exportDir = storage_path('app/private/exports');
        File::ensureDirectoryExists($exportDir);
        $zipPath = "{$exportDir}/{$project->slug}-".time().'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Gagal membuat arsip ZIP proyek.');
        }

        foreach ($this->scanWorkspaceFiles($project) as $fileInfo) {
            $fullFile = $realRoot.DIRECTORY_SEPARATOR.$fileInfo['relative_path'];
            if (is_file($fullFile)) {
                $zip->addFile($fullFile, $fileInfo['relative_path']);
            }
        }

        $zip->close();

        if (! is_file($zipPath)) {
            abort(404, 'Belum ada file di workspace yang dapat diunduh.');
        }

        return response()
            ->download($zipPath, "{$project->slug}.zip")
            ->deleteFileAfterSend(true);
    }

    public function startPreview(Request $request, Project $project, ProjectPreviewService $previewService): JsonResponse
    {
        try {
            $preview = $previewService->start($project, $request->getHost());

            return response()->json([
                'ok' => true,
                'preview' => $preview,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
                'preview' => $previewService->status($project, $request->getHost()),
            ], 422);
        }
    }

    public function stopPreview(Request $request, Project $project, ProjectPreviewService $previewService): JsonResponse
    {
        $preview = $previewService->stop($project, $request->getHost());

        return response()->json([
            'ok' => true,
            'preview' => $preview,
        ]);
    }

    public function apkStatus(Project $project, ProjectBuildService $buildService): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'apk_build' => $buildService->status($project),
        ]);
    }

    public function buildApk(Project $project, ProjectBuildService $buildService): JsonResponse
    {
        $result = $buildService->queueApkBuild($project);

        return response()->json($result, $result['started'] ? 200 : 422);
    }

    public function downloadApk(Request $request, Project $project): BinaryFileResponse
    {
        $relativePath = ltrim(str_replace('\\', '/', $request->string('path')->toString()), '/');
        if ($relativePath === '' || str_contains($relativePath, '..') || ! str_ends_with(strtolower($relativePath), '.apk')) {
            abort(403, 'Akses file APK tidak valid.');
        }

        $workspacePath = (string) $project->workspace_path;
        $realRoot = $workspacePath !== '' ? realpath($workspacePath) : false;
        $realApk = $realRoot !== false ? realpath($realRoot.DIRECTORY_SEPARATOR.$relativePath) : false;

        if ($realRoot === false || $realApk === false || ! str_starts_with($realApk, $realRoot.DIRECTORY_SEPARATOR) || ! is_file($realApk)) {
            abort(404, 'File APK tidak ditemukan.');
        }

        return response()->download($realApk, basename($realApk));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function scanWorkspaceFiles(Project $project): array
    {
        $workspacePath = (string) $project->workspace_path;
        if ($workspacePath === '' || ! File::isDirectory($workspacePath)) {
            return [];
        }

        $realRoot = realpath($workspacePath);
        if ($realRoot === false) {
            return [];
        }

        $ignoredDirs = ['.git', '.gemini', '.agent', '.agents', '.claude', '.cursor', 'vendor', 'node_modules', '.dart_tool', 'build', '.next', '.idea', '.vscode', '.gradle', 'Pods', 'DerivedData'];
        $ignoredPrefixes = ['bootstrap/cache', 'storage/framework', 'storage/logs'];
        $files = [];

        $filterIterator = new \RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($realRoot, RecursiveDirectoryIterator::SKIP_DOTS),
            static function (SplFileInfo $current) use ($realRoot, $ignoredDirs, $ignoredPrefixes): bool {
                $name = $current->getFilename();
                if ($name === '.env') {
                    return false;
                }
                if ($current->isDir()) {
                    if (in_array($name, $ignoredDirs, true)) {
                        return false;
                    }
                    $relUnix = str_replace('\\', '/', ltrim(str_replace($realRoot, '', $current->getPathname()), DIRECTORY_SEPARATOR));
                    foreach ($ignoredPrefixes as $prefix) {
                        if ($relUnix === $prefix || str_starts_with($relUnix, $prefix.'/')) {
                            return false;
                        }
                    }
                }

                return true;
            }
        );

        $iterator = new RecursiveIteratorIterator($filterIterator, RecursiveIteratorIterator::SELF_FIRST);

        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            if ($item->isFile()) {
                $fullPath = $item->getPathname();
                $relative = ltrim(str_replace($realRoot, '', $fullPath), DIRECTORY_SEPARATOR);
                $relativeUnix = str_replace('\\', '/', $relative);
                $folder = dirname($relativeUnix);
                $isImg = $this->isImageFile($relativeUnix);
                $isVid = $this->isVideoFile($relativeUnix);
                $files[] = [
                    'name' => $item->getFilename(),
                    'folder' => $folder === '.' ? '/' : $folder,
                    'relative_path' => $relativeUnix,
                    'size_kb' => max(1, (int) round($item->getSize() / 1024)),
                    'is_image' => $isImg,
                    'is_video' => $isVid,
                    'preview_url' => route('projects.workspace.file', ['project' => $project->id, 'path' => $relativeUnix], false),
                    'raw_url' => route('projects.workspace.file', ['project' => $project->id, 'path' => $relativeUnix, 'mode' => 'raw'], false),
                    'download_url' => route('projects.workspace.file', ['project' => $project->id, 'path' => $relativeUnix, 'mode' => 'download'], false),
                ];

                if (count($files) >= 2000) {
                    break;
                }
            }
        }

        usort($files, fn (array $a, array $b): int => [$a['folder'], $a['name']] <=> [$b['folder'], $b['name']]);

        return $files;
    }

    private function isImageFile(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp', 'gif'], true);
    }

    private function isVideoFile(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'mov', 'webm', 'mkv'], true);
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{title: string, file_path: string, summary: string, display_name: string}>
     */
    private function storeAttachments(
        Project $project,
        ?ProjectTask $task,
        array $files,
        ArtifactType $type,
        string $summaryPrefix
    ): array {
        $stored = [];
        foreach ($files as $file) {
            $safeName = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 80, '');
            $extension = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $originalDisplayName = trim($safeName) !== '' ? "{$safeName}.{$extension}" : "lampiran.{$extension}";
            $storedPath = $file->store("projects/{$project->slug}/attachments", 'local');
            $summary = sprintf(
                '%s (%s • %s KB)',
                $summaryPrefix,
                strtoupper($extension),
                max(1, (int) round(($file->getSize() ?: 0) / 1024))
            );

            TaskArtifact::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $task?->id,
                'type' => $type,
                'title' => $originalDisplayName,
                'file_path' => $storedPath,
                'summary' => $summary,
            ]);

            if (is_string($project->workspace_path) && $project->workspace_path !== '') {
                $destDir = rtrim($project->workspace_path, '/').'/docs/client-attachments';
                File::ensureDirectoryExists($destDir);
                $destPath = "{$destDir}/{$originalDisplayName}";
                if (! File::exists($destPath) && Storage::disk('local')->exists($storedPath)) {
                    File::put($destPath, (string) Storage::disk('local')->get($storedPath));
                }
            }

            $stored[] = [
                'title' => $originalDisplayName,
                'file_path' => $storedPath,
                'summary' => $summary,
                'display_name' => $originalDisplayName,
            ];
        }

        return $stored;
    }

    /**
     * @param  array<int, array{title: string, file_path: string, summary: string, display_name: string}>  $attachments
     */
    private function cloneAttachmentsToProject(Project $project, ?ProjectTask $task, array $attachments): void
    {
        foreach ($attachments as $att) {
            TaskArtifact::query()->create([
                'project_id' => $project->id,
                'project_task_id' => $task?->id,
                'type' => ArtifactType::BriefAttachment,
                'title' => $att['title'],
                'file_path' => $att['file_path'],
                'summary' => $att['summary'],
            ]);

            if (is_string($project->workspace_path) && $project->workspace_path !== '') {
                $destDir = rtrim($project->workspace_path, '/').'/docs/client-attachments';
                File::ensureDirectoryExists($destDir);
                $destPath = "{$destDir}/{$att['display_name']}";
                if (! File::exists($destPath) && Storage::disk('local')->exists($att['file_path'])) {
                    File::put($destPath, (string) Storage::disk('local')->get($att['file_path']));
                }
            }
        }
    }

    private function resolveOwnerName(?Request $request = null): string
    {
        $user = $request?->user() ?? auth()->user();
        $brandSettings = app(BrandSettingsService::class)->get($user);

        return trim((string) ($brandSettings['owner_name'] ?? $user?->name ?? 'Bos')) ?: 'Bos';
    }
}
