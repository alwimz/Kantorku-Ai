<?php

namespace App\Services;

use App\Models\Project;
use App\Support\Floor2ContentCatalog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class MuseVideoService
{
    public const string SETTINGS_RELATIVE_PATH = 'app/private/kantor-ai/floor2-settings.json';

    /**
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        $defaults = [
            'default_content_type' => 'video_ugc',
            'default_content_style' => 'auto',
            'default_voice_gender' => 'auto',
            'default_subtitle_style' => 'auto',
            'tts_provider' => 'auto',
            'elevenlabs_api_key' => (string) env('ELEVENLABS_API_KEY', ''),
            'elevenlabs_voice_female' => 'I7sakys8pBZ1Z5f0UhT9',
            'elevenlabs_voice_male' => '9xbpr4eAs6X2XRr5hfZ3',
            'elevenlabs_custom_voice_id' => '',
            'default_image_ratio' => '4:5',
            'video_driver' => 'ai_motion_studio',
            'muse_base_url' => (string) env('MUSE_AI_BASE_URL', 'https://api.apimart.ai/v1'),
            'muse_model' => (string) env('MUSE_AI_MODEL', 'muse-video-ext'),
            'muse_api_key' => (string) env('MUSE_AI_API_KEY', ''),
            'video_duration' => 15,
            'autopilot_enabled' => false,
            'autopilot_schedule_mode' => 'daily_at',
            'autopilot_batches_per_day' => 1,
            'autopilot_run_time' => '09:00',
            'autopilot_batch_size' => 1,
            'daily_video_quota' => 0,
            'elevenlabs_accounts' => [],
            'elevenlabs_active_account_id' => '',
            'gemini_tts_accounts' => [],
            'gemini_tts_active_account_id' => '',
            'gemini_tts_voice' => 'auto',
            'default_story_characters' => [],
            'default_platforms' => ['tiktok', 'youtube_shorts', 'instagram_reels', 'shopee_video'],
            'default_niche' => 'auto',
            'default_subtopic' => 'auto',
            'default_product_audience' => 'auto',
            'auto_upload_enabled' => false,
            'upload_webhook_url' => '',
            'repliz_enabled' => false,
            'repliz_access_key' => (string) env('REPLIZ_ACCESS_KEY', ''),
            'repliz_secret_key' => (string) env('REPLIZ_SECRET_KEY', ''),
            'repliz_selected_accounts' => [],
            'repliz_cached_accounts' => [],
            'repliz_default_delay_minutes' => 5,
            'repliz_youtube_privacy' => 'public',
            'repliz_first_comment' => '',
            'watermark_text' => '',
            'brand_logo_path' => '',
        ];

        $path = storage_path(self::SETTINGS_RELATIVE_PATH);
        if (! File::exists($path)) {
            return $defaults;
        }

        $raw = json_decode((string) File::get($path), true);
        if (! is_array($raw)) {
            return $defaults;
        }

        $apiKey = $defaults['muse_api_key'];
        if (! empty($raw['muse_api_key_encrypted']) && is_string($raw['muse_api_key_encrypted'])) {
            try {
                $apiKey = Crypt::decryptString($raw['muse_api_key_encrypted']);
            } catch (Throwable) {
                $apiKey = '';
            }
        }

        $elevenLabsKey = $defaults['elevenlabs_api_key'];
        if (! empty($raw['elevenlabs_api_key_encrypted']) && is_string($raw['elevenlabs_api_key_encrypted'])) {
            try {
                $elevenLabsKey = Crypt::decryptString($raw['elevenlabs_api_key_encrypted']);
            } catch (Throwable) {
                $elevenLabsKey = '';
            }
        }

        $replizAccessKey = $defaults['repliz_access_key'];
        if (! empty($raw['repliz_access_key_encrypted']) && is_string($raw['repliz_access_key_encrypted'])) {
            try {
                $replizAccessKey = Crypt::decryptString($raw['repliz_access_key_encrypted']);
            } catch (Throwable) {
                $replizAccessKey = '';
            }
        }

        $replizSecretKey = $defaults['repliz_secret_key'];
        if (! empty($raw['repliz_secret_key_encrypted']) && is_string($raw['repliz_secret_key_encrypted'])) {
            try {
                $replizSecretKey = Crypt::decryptString($raw['repliz_secret_key_encrypted']);
            } catch (Throwable) {
                $replizSecretKey = '';
            }
        }

        $batchesPerDayRaw = (int) ($raw['autopilot_batches_per_day'] ?? $defaults['autopilot_batches_per_day']);

        return [
            'default_content_type' => array_key_exists((string) ($raw['default_content_type'] ?? ''), Floor2ContentCatalog::contentTypes())
                ? (string) $raw['default_content_type']
                : $defaults['default_content_type'],
            'default_content_style' => in_array((string) ($raw['default_content_style'] ?? ''), Floor2ContentCatalog::allStyleKeys(), true)
                ? (string) $raw['default_content_style']
                : $defaults['default_content_style'],
            'default_voice_gender' => array_key_exists((string) ($raw['default_voice_gender'] ?? ''), Floor2ContentCatalog::voiceOptions())
                ? (string) $raw['default_voice_gender']
                : $defaults['default_voice_gender'],
            'default_subtitle_style' => array_key_exists((string) ($raw['default_subtitle_style'] ?? ''), Floor2ContentCatalog::subtitleStyles())
                ? (string) $raw['default_subtitle_style']
                : $defaults['default_subtitle_style'],
            'tts_provider' => in_array($raw['tts_provider'] ?? '', ['auto', 'gemini_tts', 'elevenlabs', 'edge_tts'], true)
                ? (string) $raw['tts_provider']
                : (($raw['tts_provider'] ?? '') === 'voxcpm' ? 'elevenlabs' : $defaults['tts_provider']),
            'elevenlabs_api_key' => $elevenLabsKey,
            'elevenlabs_voice_female' => array_key_exists((string) ($raw['elevenlabs_voice_female'] ?? ''), Floor2ContentCatalog::elevenLabsFemaleVoices())
                ? (string) $raw['elevenlabs_voice_female']
                : $defaults['elevenlabs_voice_female'],
            'elevenlabs_voice_male' => array_key_exists((string) ($raw['elevenlabs_voice_male'] ?? ''), Floor2ContentCatalog::elevenLabsMaleVoices())
                ? (string) $raw['elevenlabs_voice_male']
                : $defaults['elevenlabs_voice_male'],
            'elevenlabs_custom_voice_id' => trim((string) ($raw['elevenlabs_custom_voice_id'] ?? '')),
            'elevenlabs_accounts' => $this->normalizeStoredElevenLabsAccounts($raw, $elevenLabsKey),
            'elevenlabs_active_account_id' => is_string($raw['elevenlabs_active_account_id'] ?? null)
                ? trim((string) $raw['elevenlabs_active_account_id'])
                : ($elevenLabsKey !== '' ? 'legacy-default' : ''),
            'gemini_tts_accounts' => $this->normalizeStoredGeminiTtsAccounts($raw),
            'gemini_tts_active_account_id' => is_string($raw['gemini_tts_active_account_id'] ?? null)
                ? trim((string) $raw['gemini_tts_active_account_id'])
                : '',
            'gemini_tts_voice' => array_key_exists((string) ($raw['gemini_tts_voice'] ?? ''), Floor2ContentCatalog::geminiTtsVoices())
                ? (string) $raw['gemini_tts_voice']
                : 'auto',
            'default_story_characters' => Floor2ContentCatalog::normalizeStoryCharacters($raw['default_story_characters'] ?? []),
            'default_image_ratio' => array_key_exists((string) ($raw['default_image_ratio'] ?? ''), Floor2ContentCatalog::imageRatios())
                ? (string) $raw['default_image_ratio']
                : $defaults['default_image_ratio'],
            'video_driver' => in_array($raw['video_driver'] ?? '', ['ai_motion_studio', 'storyboard_only'], true)
                ? (string) $raw['video_driver']
                : $defaults['video_driver'],
            'muse_base_url' => rtrim((string) ($raw['muse_base_url'] ?? $defaults['muse_base_url']), '/'),
            'muse_model' => trim((string) ($raw['muse_model'] ?? $defaults['muse_model'])) ?: 'muse-video-ext',
            'muse_api_key' => $apiKey,
            'video_duration' => max(5, min(1200, (int) ($raw['video_duration'] ?? $defaults['video_duration']))),
            'autopilot_enabled' => (bool) ($raw['autopilot_enabled'] ?? false),
            'autopilot_schedule_mode' => in_array($raw['autopilot_schedule_mode'] ?? '', ['daily_at', 'twice_daily', 'hourly', 'every_two_hours'], true)
                ? (string) $raw['autopilot_schedule_mode']
                : $defaults['autopilot_schedule_mode'],
            'autopilot_batches_per_day' => in_array($batchesPerDayRaw, [1, 2, 3, 4, 6, 12, 24], true)
                ? $batchesPerDayRaw
                : $defaults['autopilot_batches_per_day'],
            'autopilot_run_time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($raw['autopilot_run_time'] ?? '')) === 1
                ? (string) $raw['autopilot_run_time']
                : $defaults['autopilot_run_time'],
            'autopilot_batch_size' => max(1, min(50, (int) ($raw['autopilot_batch_size'] ?? $defaults['autopilot_batch_size']))),
            'daily_video_quota' => max(0, (int) ($raw['daily_video_quota'] ?? $defaults['daily_video_quota'])),
            'default_platforms' => is_array($raw['default_platforms'] ?? null) && $raw['default_platforms'] !== []
                ? array_values(array_map('strval', $raw['default_platforms']))
                : $defaults['default_platforms'],
            'default_niche' => (string) ($raw['default_niche'] ?? $defaults['default_niche']),
            'default_subtopic' => (string) ($raw['default_subtopic'] ?? $defaults['default_subtopic']),
            'default_product_audience' => array_key_exists((string) ($raw['default_product_audience'] ?? ''), Floor2ContentCatalog::productAudiences())
                ? (string) $raw['default_product_audience']
                : $defaults['default_product_audience'],
            'auto_upload_enabled' => (bool) ($raw['auto_upload_enabled'] ?? false),
            'upload_webhook_url' => trim((string) ($raw['upload_webhook_url'] ?? '')),
            'repliz_enabled' => (bool) ($raw['repliz_enabled'] ?? false),
            'repliz_access_key' => $replizAccessKey,
            'repliz_secret_key' => $replizSecretKey,
            'repliz_selected_accounts' => is_array($raw['repliz_selected_accounts'] ?? null)
                ? array_values(array_filter(array_map('strval', $raw['repliz_selected_accounts'])))
                : [],
            'repliz_cached_accounts' => is_array($raw['repliz_cached_accounts'] ?? null)
                ? array_values(array_filter($raw['repliz_cached_accounts'], 'is_array'))
                : [],
            'repliz_default_delay_minutes' => max(1, min(1440, (int) ($raw['repliz_default_delay_minutes'] ?? 5))),
            'repliz_youtube_privacy' => in_array($raw['repliz_youtube_privacy'] ?? '', ['public', 'unlisted', 'private'], true)
                ? (string) $raw['repliz_youtube_privacy']
                : 'public',
            'repliz_first_comment' => trim((string) ($raw['repliz_first_comment'] ?? '')),
            'watermark_text' => trim((string) ($raw['watermark_text'] ?? '')),
            'brand_logo_path' => trim((string) ($raw['brand_logo_path'] ?? '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublicSettings(): array
    {
        $settings = $this->getSettings();
        $hasKey = trim((string) $settings['muse_api_key']) !== '';
        $hasElevenLabsKey = trim((string) $settings['elevenlabs_api_key']) !== '';
        $hasWebhook = trim((string) $settings['upload_webhook_url']) !== '';

        return [
            'default_content_type' => $settings['default_content_type'],
            'default_content_style' => $settings['default_content_style'],
            'default_voice_gender' => $settings['default_voice_gender'],
            'default_subtitle_style' => $settings['default_subtitle_style'],
            'tts_provider' => $settings['tts_provider'],
            'has_elevenlabs_api_key' => $hasElevenLabsKey,
            'elevenlabs_voice_female' => $settings['elevenlabs_voice_female'],
            'elevenlabs_voice_male' => $settings['elevenlabs_voice_male'],
            'elevenlabs_custom_voice_id' => $settings['elevenlabs_custom_voice_id'],
            'elevenlabs_accounts' => $this->getElevenLabsAccountsPublic($settings),
            'elevenlabs_active_account_id' => (string) ($settings['elevenlabs_active_account_id'] ?? ''),
            'gemini_tts_accounts' => $this->getGeminiTtsAccountsPublic($settings),
            'gemini_tts_active_account_id' => (string) ($settings['gemini_tts_active_account_id'] ?? ''),
            'gemini_tts_voice' => (string) ($settings['gemini_tts_voice'] ?? 'auto'),
            'gemini_tts_summary' => $this->getGeminiTtsSummary($settings),
            'has_gemini_tts_api_key' => count($settings['gemini_tts_accounts'] ?? []) > 0,
            'default_story_characters' => Floor2ContentCatalog::normalizeStoryCharacters($settings['default_story_characters'] ?? []),
            'default_image_ratio' => $settings['default_image_ratio'],
            'video_driver' => $settings['video_driver'],
            'muse_base_url' => $settings['muse_base_url'],
            'muse_model' => $settings['muse_model'],
            'has_muse_api_key' => $hasKey,
            'video_duration' => $settings['video_duration'],
            'autopilot_enabled' => $settings['autopilot_enabled'],
            'autopilot_schedule_mode' => $settings['autopilot_schedule_mode'],
            'autopilot_batches_per_day' => $settings['autopilot_batches_per_day'],
            'autopilot_run_time' => $settings['autopilot_run_time'],
            'autopilot_batch_size' => $settings['autopilot_batch_size'],
            'daily_video_quota' => $settings['daily_video_quota'],
            'default_platforms' => $settings['default_platforms'],
            'default_niche' => $settings['default_niche'],
            'default_subtopic' => $settings['default_subtopic'],
            'default_product_audience' => $settings['default_product_audience'],
            'auto_upload_enabled' => $settings['auto_upload_enabled'],
            'upload_webhook_url' => $settings['upload_webhook_url'],
            'has_upload_webhook' => $hasWebhook,
            'repliz_enabled' => $settings['repliz_enabled'],
            'has_repliz_keys' => trim((string) $settings['repliz_access_key']) !== '' && trim((string) $settings['repliz_secret_key']) !== '',
            'repliz_selected_accounts' => $settings['repliz_selected_accounts'],
            'repliz_cached_accounts' => $settings['repliz_cached_accounts'],
            'repliz_default_delay_minutes' => $settings['repliz_default_delay_minutes'],
            'repliz_youtube_privacy' => $settings['repliz_youtube_privacy'],
            'repliz_first_comment' => $settings['repliz_first_comment'],
            'watermark_text' => $settings['watermark_text'],
            'brand_logo_path' => $settings['brand_logo_path'],
            'has_brand_logo' => $settings['brand_logo_path'] !== '' && is_file($settings['brand_logo_path']),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function saveSettings(array $input): void
    {
        $path = storage_path(self::SETTINGS_RELATIVE_PATH);
        File::ensureDirectoryExists(dirname($path));
        $lockFp = @fopen($path.'.lock', 'c+');
        if (is_resource($lockFp)) {
            @flock($lockFp, LOCK_EX);
        }

        try {
            $current = $this->getSettings();

        $nextKey = $current['muse_api_key'];
        if (array_key_exists('muse_api_key', $input) && trim((string) $input['muse_api_key']) !== '') {
            $nextKey = trim((string) $input['muse_api_key']);
        }

        $nextElevenKey = $current['elevenlabs_api_key'];
        if (! empty($input['elevenlabs_clear_key'])) {
            $nextElevenKey = '';
        } elseif (array_key_exists('elevenlabs_api_key', $input) && trim((string) $input['elevenlabs_api_key']) !== '') {
            $nextElevenKey = trim((string) $input['elevenlabs_api_key']);
        }

        $nextReplizAccess = $current['repliz_access_key'];
        $nextReplizSecret = $current['repliz_secret_key'];
        if (! empty($input['repliz_clear_keys'])) {
            $nextReplizAccess = '';
            $nextReplizSecret = '';
        } else {
            if (array_key_exists('repliz_access_key', $input) && trim((string) $input['repliz_access_key']) !== '') {
                $nextReplizAccess = trim((string) $input['repliz_access_key']);
            }
            if (array_key_exists('repliz_secret_key', $input) && trim((string) $input['repliz_secret_key']) !== '') {
                $nextReplizSecret = trim((string) $input['repliz_secret_key']);
            }
        }

        $batchesPerDayInput = (int) ($input['autopilot_batches_per_day'] ?? 0);

        $payload = [
            'default_content_type' => (string) ($input['default_content_type'] ?? $current['default_content_type']),
            'default_content_style' => (string) ($input['default_content_style'] ?? $current['default_content_style']),
            'default_voice_gender' => (string) ($input['default_voice_gender'] ?? $current['default_voice_gender']),
            'default_subtitle_style' => array_key_exists((string) ($input['default_subtitle_style'] ?? ''), Floor2ContentCatalog::subtitleStyles())
                ? (string) $input['default_subtitle_style']
                : $current['default_subtitle_style'],
            'tts_provider' => in_array($input['tts_provider'] ?? '', ['auto', 'gemini_tts', 'elevenlabs', 'edge_tts'], true)
                ? (string) $input['tts_provider']
                : $current['tts_provider'],
            'elevenlabs_api_key_encrypted' => $nextElevenKey !== '' ? Crypt::encryptString($nextElevenKey) : null,
            'elevenlabs_voice_female' => (string) ($input['elevenlabs_voice_female'] ?? $current['elevenlabs_voice_female']),
            'elevenlabs_voice_male' => (string) ($input['elevenlabs_voice_male'] ?? $current['elevenlabs_voice_male']),
            'elevenlabs_custom_voice_id' => array_key_exists('elevenlabs_custom_voice_id', $input)
                ? trim((string) $input['elevenlabs_custom_voice_id'])
                : (string) $current['elevenlabs_custom_voice_id'],
            'elevenlabs_accounts' => array_key_exists('elevenlabs_accounts', $input)
                ? array_values((array) $input['elevenlabs_accounts'])
                : (array) ($current['elevenlabs_accounts'] ?? []),
            'elevenlabs_active_account_id' => array_key_exists('elevenlabs_active_account_id', $input)
                ? trim((string) $input['elevenlabs_active_account_id'])
                : (string) ($current['elevenlabs_active_account_id'] ?? ''),
            'gemini_tts_accounts' => array_key_exists('gemini_tts_accounts', $input)
                ? array_values((array) $input['gemini_tts_accounts'])
                : (array) ($current['gemini_tts_accounts'] ?? []),
            'gemini_tts_active_account_id' => array_key_exists('gemini_tts_active_account_id', $input)
                ? trim((string) $input['gemini_tts_active_account_id'])
                : (string) ($current['gemini_tts_active_account_id'] ?? ''),
            'gemini_tts_voice' => array_key_exists('gemini_tts_voice', $input) && array_key_exists((string) $input['gemini_tts_voice'], Floor2ContentCatalog::geminiTtsVoices())
                ? (string) $input['gemini_tts_voice']
                : (string) ($current['gemini_tts_voice'] ?? 'auto'),
            'default_story_characters' => array_key_exists('default_story_characters', $input)
                ? Floor2ContentCatalog::normalizeStoryCharacters($input['default_story_characters'])
                : Floor2ContentCatalog::normalizeStoryCharacters($current['default_story_characters'] ?? []),
            'default_image_ratio' => (string) ($input['default_image_ratio'] ?? $current['default_image_ratio']),
            'video_driver' => (string) ($input['video_driver'] ?? $current['video_driver']),
            'muse_base_url' => rtrim((string) ($input['muse_base_url'] ?? $current['muse_base_url']), '/'),
            'muse_model' => trim((string) ($input['muse_model'] ?? $current['muse_model'])) ?: 'muse-video-ext',
            'muse_api_key_encrypted' => $nextKey !== '' ? Crypt::encryptString($nextKey) : null,
            'video_duration' => (int) ($input['video_duration'] ?? $current['video_duration']),
            'autopilot_enabled' => array_key_exists('autopilot_enabled', $input)
                ? (bool) $input['autopilot_enabled']
                : (bool) $current['autopilot_enabled'],
            'autopilot_schedule_mode' => in_array($input['autopilot_schedule_mode'] ?? '', ['daily_at', 'twice_daily', 'hourly', 'every_two_hours'], true)
                ? (string) $input['autopilot_schedule_mode']
                : $current['autopilot_schedule_mode'],
            'autopilot_batches_per_day' => in_array($batchesPerDayInput, [1, 2, 3, 4, 6, 12, 24], true)
                ? $batchesPerDayInput
                : $current['autopilot_batches_per_day'],
            'autopilot_run_time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) ($input['autopilot_run_time'] ?? '')) === 1
                ? (string) $input['autopilot_run_time']
                : $current['autopilot_run_time'],
            'autopilot_batch_size' => max(1, min(50, (int) ($input['autopilot_batch_size'] ?? $current['autopilot_batch_size']))),
            'daily_video_quota' => max(0, (int) ($input['daily_video_quota'] ?? $current['daily_video_quota'])),
            'default_platforms' => array_values(array_map('strval', $input['default_platforms'] ?? $current['default_platforms'])),
            'default_niche' => (string) ($input['default_niche'] ?? $current['default_niche']),
            'default_subtopic' => (string) ($input['default_subtopic'] ?? $current['default_subtopic']),
            'default_product_audience' => array_key_exists((string) ($input['default_product_audience'] ?? ''), Floor2ContentCatalog::productAudiences())
                ? (string) $input['default_product_audience']
                : $current['default_product_audience'],
            'auto_upload_enabled' => array_key_exists('auto_upload_enabled', $input)
                ? (bool) $input['auto_upload_enabled']
                : (bool) $current['auto_upload_enabled'],
            'upload_webhook_url' => array_key_exists('upload_webhook_url', $input)
                ? trim((string) $input['upload_webhook_url'])
                : (string) $current['upload_webhook_url'],
            'repliz_enabled' => array_key_exists('repliz_enabled', $input)
                ? (bool) $input['repliz_enabled']
                : (bool) $current['repliz_enabled'],
            'repliz_access_key_encrypted' => $nextReplizAccess !== '' ? Crypt::encryptString($nextReplizAccess) : null,
            'repliz_secret_key_encrypted' => $nextReplizSecret !== '' ? Crypt::encryptString($nextReplizSecret) : null,
            'repliz_selected_accounts' => array_key_exists('repliz_selected_accounts', $input)
                ? array_values(array_filter(array_map('strval', (array) $input['repliz_selected_accounts'])))
                : (array) $current['repliz_selected_accounts'],
            'repliz_cached_accounts' => array_key_exists('repliz_cached_accounts', $input)
                ? array_values(array_filter((array) $input['repliz_cached_accounts'], 'is_array'))
                : (array) $current['repliz_cached_accounts'],
            'repliz_default_delay_minutes' => array_key_exists('repliz_default_delay_minutes', $input)
                ? max(1, min(1440, (int) $input['repliz_default_delay_minutes']))
                : (int) $current['repliz_default_delay_minutes'],
            'repliz_youtube_privacy' => in_array($input['repliz_youtube_privacy'] ?? '', ['public', 'unlisted', 'private'], true)
                ? (string) $input['repliz_youtube_privacy']
                : (string) $current['repliz_youtube_privacy'],
            'repliz_first_comment' => array_key_exists('repliz_first_comment', $input)
                ? trim((string) $input['repliz_first_comment'])
                : (string) $current['repliz_first_comment'],
            'watermark_text' => array_key_exists('watermark_text', $input)
                ? trim((string) $input['watermark_text'])
                : (string) $current['watermark_text'],
            'brand_logo_path' => array_key_exists('brand_logo_path', $input)
                ? trim((string) $input['brand_logo_path'])
                : (string) $current['brand_logo_path'],
        ];

            File::put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } finally {
            if (is_resource($lockFp)) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<int, array<string, mixed>>
     */
    private function normalizeStoredElevenLabsAccounts(array $raw, string $activePlainKey): array
    {
        $items = is_array($raw['elevenlabs_accounts'] ?? null) ? $raw['elevenlabs_accounts'] : [];
        $out = [];
        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = trim((string) ($row['id'] ?? ''));
            $enc = trim((string) ($row['key_encrypted'] ?? ''));
            if ($id === '' || $enc === '') {
                continue;
            }
            $out[] = [
                'id' => $id,
                'name' => trim((string) ($row['name'] ?? '')) ?: 'Akun ElevenLabs',
                'key_encrypted' => $enc,
                'masked' => trim((string) ($row['masked'] ?? '')) ?: 'sk_••••',
                'last_quota' => is_array($row['last_quota'] ?? null) ? $row['last_quota'] : null,
            ];
        }

        if ($out === [] && $activePlainKey !== '') {
            $out[] = [
                'id' => 'legacy-default',
                'name' => 'Akun ElevenLabs Utama',
                'key_encrypted' => Crypt::encryptString($activePlainKey),
                'masked' => $this->maskSecret($activePlainKey),
                'last_quota' => null,
            ];
        }

        return $out;
    }

    /**
     * @param  ?array<string, mixed>  $settings
     * @return array<int, array<string, mixed>>
     */
    public function getElevenLabsAccountsPublic(?array $settings = null): array
    {
        $s = $settings ?? $this->getSettings();
        $activeId = trim((string) ($s['elevenlabs_active_account_id'] ?? ''));
        $accounts = is_array($s['elevenlabs_accounts'] ?? null) ? $s['elevenlabs_accounts'] : [];

        return array_values(array_map(static function (array $row) use ($activeId): array {
            $id = (string) ($row['id'] ?? '');

            return [
                'id' => $id,
                'name' => (string) ($row['name'] ?? 'Akun ElevenLabs'),
                'masked' => (string) ($row['masked'] ?? 'sk_••••'),
                'is_active' => $activeId !== '' && $id === $activeId,
                'last_quota' => is_array($row['last_quota'] ?? null) ? $row['last_quota'] : null,
            ];
        }, $accounts));
    }

    /**
     * Save or update a named ElevenLabs API key profile and optionally switch active key immediately.
     *
     * @return array{ok: bool, accounts: array<int, array<string, mixed>>, active_account_id: string, message: string}
     */
    public function saveElevenLabsAccount(string $name, string $rawKey, bool $activate = true, ?array $quotaSnapshot = null): array
    {
        $cleanKey = trim($rawKey);
        $cleanName = trim($name);
        $settings = $this->getSettings();
        $accounts = is_array($settings['elevenlabs_accounts'] ?? null) ? $settings['elevenlabs_accounts'] : [];
        $activeId = trim((string) ($settings['elevenlabs_active_account_id'] ?? ''));

        $matchedIndex = null;
        foreach ($accounts as $idx => $acc) {
            try {
                if (Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')) === $cleanKey) {
                    $matchedIndex = $idx;
                    break;
                }
            } catch (Throwable) {
                // Ignore key decryption errors on stale profiles
            }
        }

        if ($matchedIndex !== null) {
            $id = (string) $accounts[$matchedIndex]['id'];
            if ($cleanName !== '') {
                $accounts[$matchedIndex]['name'] = $cleanName;
            }
            $accounts[$matchedIndex]['masked'] = $this->maskSecret($cleanKey);
            if ($quotaSnapshot !== null) {
                $accounts[$matchedIndex]['last_quota'] = $quotaSnapshot;
            }
        } else {
            $id = 'el-'.substr(sha1($cleanKey.'|'.microtime(true)), 0, 10);
            $accounts[] = [
                'id' => $id,
                'name' => $cleanName !== '' ? $cleanName : ('Akun ElevenLabs '.(count($accounts) + 1)),
                'key_encrypted' => Crypt::encryptString($cleanKey),
                'masked' => $this->maskSecret($cleanKey),
                'last_quota' => $quotaSnapshot,
            ];
        }

        $savePayload = [
            'elevenlabs_accounts' => $accounts,
            'elevenlabs_active_account_id' => $activate || $activeId === '' ? $id : $activeId,
        ];
        if ($activate || trim((string) ($settings['elevenlabs_api_key'] ?? '')) === '') {
            $savePayload['elevenlabs_api_key'] = $cleanKey;
            if (($settings['tts_provider'] ?? 'auto') === 'edge_tts') {
                $savePayload['tts_provider'] = 'elevenlabs';
            }
        }

        $this->saveSettings($savePayload);
        $fresh = $this->getSettings();

        return [
            'ok' => true,
            'accounts' => $this->getElevenLabsAccountsPublic($fresh),
            'active_account_id' => (string) ($fresh['elevenlabs_active_account_id'] ?? $id),
            'message' => 'Akun ElevenLabs tersimpan'.($activate ? ' & langsung diaktifkan!' : '.'),
        ];
    }

    /**
     * Switch the active ElevenLabs API key to another saved profile (e.g. when credits run out).
     *
     * @return array{ok: bool, accounts: array<int, array<string, mixed>>, active_account_id: string, message: string}
     */
    public function activateElevenLabsAccount(string $accountId): array
    {
        $settings = $this->getSettings();
        $accounts = is_array($settings['elevenlabs_accounts'] ?? null) ? $settings['elevenlabs_accounts'] : [];
        foreach ($accounts as $acc) {
            if ((string) ($acc['id'] ?? '') !== $accountId) {
                continue;
            }
            $plain = '';
            try {
                $plain = trim(Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')));
            } catch (Throwable) {
                $plain = '';
            }
            if ($plain === '') {
                return [
                    'ok' => false,
                    'accounts' => $this->getElevenLabsAccountsPublic($settings),
                    'active_account_id' => (string) ($settings['elevenlabs_active_account_id'] ?? ''),
                    'message' => 'API Key akun ElevenLabs ini rusak/kosong. Silakan hapus dan simpan ulang.',
                ];
            }

            $this->saveSettings([
                'elevenlabs_api_key' => $plain,
                'elevenlabs_active_account_id' => $accountId,
            ]);
            $fresh = $this->getSettings();

            return [
                'ok' => true,
                'accounts' => $this->getElevenLabsAccountsPublic($fresh),
                'active_account_id' => $accountId,
                'message' => "Akun ElevenLabs aktif diganti ke \"{$acc['name']}\" ({$acc['masked']}).",
            ];
        }

        return [
            'ok' => false,
            'accounts' => $this->getElevenLabsAccountsPublic($settings),
            'active_account_id' => (string) ($settings['elevenlabs_active_account_id'] ?? ''),
            'message' => 'Akun ElevenLabs tidak ditemukan.',
        ];
    }

    /**
     * @return array{ok: bool, accounts: array<int, array<string, mixed>>, active_account_id: string, message: string}
     */
    public function deleteElevenLabsAccount(string $accountId): array
    {
        $settings = $this->getSettings();
        $accounts = array_values(array_filter(
            is_array($settings['elevenlabs_accounts'] ?? null) ? $settings['elevenlabs_accounts'] : [],
            static fn (array $acc): bool => (string) ($acc['id'] ?? '') !== $accountId
        ));

        $activeId = (string) ($settings['elevenlabs_active_account_id'] ?? '');
        $savePayload = ['elevenlabs_accounts' => $accounts];

        if ($activeId === $accountId) {
            $next = $accounts[0] ?? null;
            if (is_array($next)) {
                try {
                    $savePayload['elevenlabs_api_key'] = trim(Crypt::decryptString((string) ($next['key_encrypted'] ?? '')));
                    $savePayload['elevenlabs_active_account_id'] = (string) $next['id'];
                } catch (Throwable) {
                    $savePayload['elevenlabs_clear_key'] = true;
                    $savePayload['elevenlabs_active_account_id'] = '';
                }
            } else {
                $savePayload['elevenlabs_clear_key'] = true;
                $savePayload['elevenlabs_active_account_id'] = '';
            }
        }

        $this->saveSettings($savePayload);
        $fresh = $this->getSettings();

        return [
            'ok' => true,
            'accounts' => $this->getElevenLabsAccountsPublic($fresh),
            'active_account_id' => (string) ($fresh['elevenlabs_active_account_id'] ?? ''),
            'message' => 'Akun ElevenLabs dihapus.',
        ];
    }

    /**
     * Verify ElevenLabs API Key and fetch live remaining character credits from `/v1/user/subscription`.
     *
     * @return array<string, mixed>
     */
    public function checkElevenLabsSubscription(?string $rawKey = null, ?string $accountId = null): array
    {
        $settings = $this->getSettings();
        $accounts = is_array($settings['elevenlabs_accounts'] ?? null) ? $settings['elevenlabs_accounts'] : [];
        $keyToCheck = trim((string) ($rawKey ?? ''));

        if ($keyToCheck === '' && $accountId !== null && $accountId !== '') {
            foreach ($accounts as $acc) {
                if ((string) ($acc['id'] ?? '') === $accountId) {
                    try {
                        $keyToCheck = trim(Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')));
                    } catch (Throwable) {
                        $keyToCheck = '';
                    }
                    break;
                }
            }
        }

        if ($keyToCheck === '' && $accountId === null && ! empty($settings['elevenlabs_active_account_id'])) {
            $activeId = (string) $settings['elevenlabs_active_account_id'];
            foreach ($accounts as $acc) {
                if ((string) ($acc['id'] ?? '') === $activeId) {
                    try {
                        $keyToCheck = trim(Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')));
                    } catch (Throwable) {
                        $keyToCheck = '';
                    }
                    break;
                }
            }
        }

        if ($keyToCheck === '') {
            $keyToCheck = trim((string) ($settings['elevenlabs_api_key'] ?? ''));
        }

        if ($keyToCheck === '') {
            return [
                'ok' => false,
                'message' => 'Masukkan API Key ElevenLabs atau pilih akun tersimpan terlebih dahulu.',
            ];
        }

        try {
            $buildReq = function (bool $forceDirect = false) use ($keyToCheck) {
                $req = Http::timeout(15)->withHeaders([
                    'xi-api-key' => $keyToCheck,
                    'Accept' => 'application/json',
                ]);
                if ($forceDirect) {
                    $req = $req->withOptions(['proxy' => '']);
                }
                $bundledCa = storage_path('kantor-ai/certs/cacert.pem');
                $caCandidates = $forceDirect
                    ? [$bundledCa, '/opt/homebrew/etc/openssl@3/cert.pem', '/opt/homebrew/etc/ca-certificates/cert.pem', '/etc/ssl/cert.pem', base_path('vendor/composer/ca-bundle/res/cacert.pem')]
                    : [(string) env('SSL_CERT_FILE', ''), $bundledCa, '/opt/homebrew/etc/openssl@3/cert.pem', '/opt/homebrew/etc/ca-certificates/cert.pem', '/etc/ssl/cert.pem', base_path('vendor/composer/ca-bundle/res/cacert.pem')];
                foreach ($caCandidates as $caFile) {
                    if ($caFile !== '' && @is_readable($caFile)) {
                        $req = $req->withOptions(['verify' => $caFile]);
                        break;
                    }
                }

                return $req;
            };

            try {
                $resp = $buildReq(false)->get('https://api.elevenlabs.io/v1/user/subscription');
            } catch (Throwable $connErr) {
                if (preg_match('/via 127\.0\.0\.1|Connection refused|cURL error (?:6|7|60)/i', $connErr->getMessage()) === 1) {
                    if (str_contains($connErr->getMessage(), 'cURL error 6')) {
                        usleep(400_000);
                    }
                    $resp = $buildReq(true)->get('https://api.elevenlabs.io/v1/user/subscription');
                } else {
                    throw $connErr;
                }
            }
            if (! $resp->successful()) {
                $errDetail = '';
                $errJson = $resp->json();
                if (is_array($errJson['detail'] ?? null)) {
                    $dStatus = trim((string) ($errJson['detail']['status'] ?? ''));
                    $dMsg = trim((string) ($errJson['detail']['message'] ?? ''));
                    $errDetail = trim($dStatus.($dStatus !== '' && $dMsg !== '' ? ' — ' : '').$dMsg);
                } elseif (is_string($errJson['detail'] ?? null)) {
                    $errDetail = trim($errJson['detail']);
                }

                return [
                    'ok' => false,
                    'message' => 'API Key ElevenLabs ditolak (HTTP '.$resp->status().').'
                        .($errDetail !== '' ? " Detail ElevenLabs: {$errDetail}" : ' Pastikan key valid dan masih aktif.'),
                ];
            }

            $json = $resp->json() ?? [];
            $used = (int) ($json['character_count'] ?? 0);
            $limit = (int) ($json['character_limit'] ?? 0);
            $remaining = max(0, $limit - $used);
            $snapshot = [
                'tier' => (string) ($json['tier'] ?? 'free'),
                'status' => (string) ($json['status'] ?? 'active'),
                'character_count' => $used,
                'character_limit' => $limit,
                'remaining_characters' => $remaining,
                'next_reset_unix' => isset($json['next_character_count_reset_unix']) ? (int) $json['next_character_count_reset_unix'] : null,
                'checked_at' => now()->toIso8601String(),
            ];

            if ($accountId !== null && $accountId !== '') {
                foreach ($accounts as $idx => $acc) {
                    if ((string) ($acc['id'] ?? '') === $accountId) {
                        $accounts[$idx]['last_quota'] = $snapshot;
                    }
                }
                $this->saveSettings(['elevenlabs_accounts' => $accounts]);
            }

            return [
                'ok' => true,
                'quota' => $snapshot,
                'accounts' => $this->getElevenLabsAccountsPublic(),
                'message' => sprintf(
                    'Valid (%s) • Sisa %s / %s karakter.',
                    strtoupper($snapshot['tier']),
                    number_format($remaining),
                    number_format($limit)
                ),
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi server ElevenLabs: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Normalize stored Google AI Studio (Gemini TTS) multi-key accounts with daily limit reset.
     *
     * @param  array<string, mixed>  $raw
     * @return array<int, array<string, mixed>>
     */
    private function normalizeStoredGeminiTtsAccounts(array $raw): array
    {
        $today = now()->toDateString();
        $items = is_array($raw['gemini_tts_accounts'] ?? null) ? $raw['gemini_tts_accounts'] : [];
        $out = [];

        foreach ($items as $row) {
            if (! is_array($row)) {
                continue;
            }
            $id = trim((string) ($row['id'] ?? ''));
            $enc = trim((string) ($row['key_encrypted'] ?? ''));
            if ($id === '' || $enc === '') {
                continue;
            }
            $dailyLimit = max(1, min(100000, (int) ($row['daily_limit'] ?? 15)));
            $usageDate = trim((string) ($row['usage_date'] ?? $today));
            $usedToday = $usageDate === $today ? max(0, (int) ($row['used_today'] ?? 0)) : 0;
            $status = trim((string) ($row['status'] ?? 'active'));
            if ($usageDate !== $today && $status === 'exhausted') {
                $status = 'active';
            }
            if (! in_array($status, ['active', 'exhausted', 'invalid'], true)) {
                $status = 'active';
            }
            $remaining = $status === 'exhausted' ? 0 : max(0, $dailyLimit - $usedToday);
            $lastQuota = is_array($row['last_quota'] ?? null) ? $row['last_quota'] : [];
            $lastQuota['daily_limit'] = $dailyLimit;
            $lastQuota['used_today'] = $usedToday;
            $lastQuota['remaining_today'] = $remaining;
            $lastQuota['status'] = $status;

            $out[] = [
                'id' => $id,
                'name' => trim((string) ($row['name'] ?? '')) ?: 'Google AI Studio Key',
                'key_encrypted' => $enc,
                'masked' => trim((string) ($row['masked'] ?? '')) ?: 'AIza••••',
                'daily_limit' => $dailyLimit,
                'used_today' => $usedToday,
                'usage_date' => $today,
                'status' => $status,
                'last_quota' => $lastQuota,
            ];
        }

        // Auto-import existing Animation Kit .env key once if pool is empty (never leaks raw key to UI).
        if ($out === [] && ! app()->runningUnitTests()) {
            $kitEnv = storage_path('downloads/animation-kit/extracted/.env');
            if (is_file($kitEnv) && is_readable($kitEnv)) {
                $lines = @file($kitEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
                $idx = 1;
                foreach ($lines as $line) {
                    if (preg_match('/^\s*GEMINI_API_KEY(?:_\d+)?\s*=\s*(.+)\s*$/', $line, $m) === 1) {
                        $plain = trim($m[1], " \t\n\r\0\x0B\"'");
                        if ($plain === '') {
                            continue;
                        }
                        $out[] = [
                            'id' => 'gm-env-'.$idx,
                            'name' => $idx === 1 ? 'Google AI Studio Utama (.env)' : "Google AI Studio Cadangan {$idx}",
                            'key_encrypted' => Crypt::encryptString($plain),
                            'masked' => $this->maskSecret($plain),
                            'daily_limit' => 15,
                            'used_today' => 0,
                            'usage_date' => $today,
                            'status' => 'active',
                            'last_quota' => [
                                'daily_limit' => 15,
                                'used_today' => 0,
                                'remaining_today' => 15,
                                'status' => 'active',
                                'message' => 'Siap dipakai (impor otomatis dari .env Animation Kit)',
                            ],
                        ];
                        $idx++;
                    }
                }
            }
        }

        return $out;
    }

    /**
     * @param  ?array<string, mixed>  $settings
     * @return array<int, array<string, mixed>>
     */
    public function getGeminiTtsAccountsPublic(?array $settings = null): array
    {
        $s = $settings ?? $this->getSettings();
        $activeId = trim((string) ($s['gemini_tts_active_account_id'] ?? ''));
        $accounts = is_array($s['gemini_tts_accounts'] ?? null) ? $s['gemini_tts_accounts'] : [];
        if ($activeId === '' && isset($accounts[0]['id'])) {
            $activeId = (string) $accounts[0]['id'];
        }

        return array_values(array_map(static function (array $row) use ($activeId): array {
            $id = (string) ($row['id'] ?? '');
            $dailyLimit = max(1, (int) ($row['daily_limit'] ?? 15));
            $usedToday = max(0, (int) ($row['used_today'] ?? 0));
            $status = (string) ($row['status'] ?? 'active');
            $remaining = $status === 'exhausted' ? 0 : max(0, $dailyLimit - $usedToday);

            return [
                'id' => $id,
                'name' => (string) ($row['name'] ?? 'Google AI Studio Key'),
                'masked' => (string) ($row['masked'] ?? 'AIza••••'),
                'is_active' => $activeId !== '' && $id === $activeId,
                'daily_limit' => $dailyLimit,
                'used_today' => $usedToday,
                'remaining_today' => $remaining,
                'status' => $status,
                'last_quota' => is_array($row['last_quota'] ?? null) ? $row['last_quota'] : null,
            ];
        }, $accounts));
    }

    /**
     * @param  ?array<string, mixed>  $settings
     * @return array{total_keys: int, active_keys: int, total_daily_limit: int, total_used_today: int, total_remaining_today: int, active_account_name: string, has_available_key: bool}
     */
    public function getGeminiTtsSummary(?array $settings = null): array
    {
        $public = $this->getGeminiTtsAccountsPublic($settings);
        $totalLimit = 0;
        $totalUsed = 0;
        $totalRem = 0;
        $activeKeys = 0;
        $activeName = '';

        foreach ($public as $acc) {
            if ($acc['is_active']) {
                $activeName = (string) $acc['name'];
            }
            if ($acc['status'] !== 'invalid') {
                $totalLimit += (int) $acc['daily_limit'];
                $totalUsed += (int) $acc['used_today'];
                $totalRem += (int) $acc['remaining_today'];
                if ($acc['remaining_today'] > 0 && $acc['status'] === 'active') {
                    $activeKeys++;
                }
            }
        }

        return [
            'total_keys' => count($public),
            'active_keys' => $activeKeys,
            'total_daily_limit' => $totalLimit,
            'total_used_today' => $totalUsed,
            'total_remaining_today' => $totalRem,
            'active_account_name' => $activeName,
            'has_available_key' => $totalRem > 0,
        ];
    }

    /**
     * Return ordered decrypted Google AI Studio keys (active funded key first, then other funded keys).
     *
     * @param  ?array<string, mixed>  $settings
     * @return array<int, array{id: string, name: string, api_key: string, remaining_today: int}>
     */
    public function getOrderedGeminiTtsKeys(?array $settings = null): array
    {
        $s = $settings ?? $this->getSettings();
        $activeId = trim((string) ($s['gemini_tts_active_account_id'] ?? ''));
        $accounts = is_array($s['gemini_tts_accounts'] ?? null) ? $s['gemini_tts_accounts'] : [];

        $primary = [];
        $others = [];
        $fallback = [];

        foreach ($accounts as $acc) {
            if (! is_array($acc)) {
                continue;
            }
            $plain = '';
            try {
                $plain = trim(Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')));
            } catch (Throwable) {
                $plain = '';
            }
            if ($plain === '') {
                continue;
            }
            $id = (string) ($acc['id'] ?? '');
            $status = (string) ($acc['status'] ?? 'active');
            $dailyLimit = max(1, (int) ($acc['daily_limit'] ?? 15));
            $usedToday = max(0, (int) ($acc['used_today'] ?? 0));
            $rem = $status === 'exhausted' ? 0 : max(0, $dailyLimit - $usedToday);
            $row = [
                'id' => $id,
                'name' => (string) ($acc['name'] ?? 'Google AI Studio Key'),
                'api_key' => $plain,
                'remaining_today' => $rem,
            ];

            if ($status === 'invalid') {
                continue;
            }
            if ($rem <= 0) {
                $fallback[] = $row;
            } elseif ($activeId !== '' && $id === $activeId) {
                $primary[] = $row;
            } else {
                $others[] = $row;
            }
        }

        return array_values(array_merge($primary, $others, $primary === [] && $others === [] ? $fallback : []));
    }

    /**
     * Sync ordered Google AI Studio keys into Animation Kit's local .env file (`0600`).
     */
    public function syncGeminiTtsEnvFile(?array $settings = null): void
    {
        if (app()->runningUnitTests()) {
            return;
        }
        $kitDir = storage_path('downloads/animation-kit/extracted');
        if (! File::isDirectory($kitDir)) {
            return;
        }

        $ordered = $this->getOrderedGeminiTtsKeys($settings);
        if ($ordered === []) {
            return;
        }

        $lines = [];
        foreach ($ordered as $idx => $item) {
            $envName = $idx === 0 ? 'GEMINI_API_KEY' : 'GEMINI_API_KEY_'.($idx + 1);
            $lines[] = "{$envName}={$item['api_key']}";
        }
        $envPath = "{$kitDir}/.env";
        File::put($envPath, implode("\n", $lines)."\n");
        @chmod($envPath, 0600);
    }

    /**
     * Save or update a Google AI Studio (Gemini TTS) API key in the multi-key pool.
     *
     * @return array<string, mixed>
     */
    public function saveGeminiTtsAccount(
        string $name,
        string $rawKey,
        int $dailyLimit = 15,
        bool $activate = true,
        ?array $quotaSnapshot = null
    ): array {
        $cleanKey = trim($rawKey);
        $cleanName = trim($name);
        $limit = max(1, min(100000, $dailyLimit));
        $today = now()->toDateString();

        $settings = $this->getSettings();
        $accounts = is_array($settings['gemini_tts_accounts'] ?? null) ? $settings['gemini_tts_accounts'] : [];
        $activeId = trim((string) ($settings['gemini_tts_active_account_id'] ?? ''));

        $matchedIndex = null;
        foreach ($accounts as $idx => $acc) {
            try {
                if (Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')) === $cleanKey) {
                    $matchedIndex = $idx;
                    break;
                }
            } catch (Throwable) {
                // Ignore stale decryption errors
            }
        }

        $status = (string) ($quotaSnapshot['status'] ?? 'active');
        if (! in_array($status, ['active', 'exhausted', 'invalid'], true)) {
            $status = 'active';
        }

        if ($matchedIndex !== null) {
            $id = (string) $accounts[$matchedIndex]['id'];
            if ($cleanName !== '') {
                $accounts[$matchedIndex]['name'] = $cleanName;
            }
            $accounts[$matchedIndex]['masked'] = $this->maskSecret($cleanKey);
            $accounts[$matchedIndex]['daily_limit'] = $limit;
            $accounts[$matchedIndex]['status'] = $status;
            $accounts[$matchedIndex]['usage_date'] = $today;
            if ($quotaSnapshot !== null) {
                $accounts[$matchedIndex]['last_quota'] = $quotaSnapshot;
            }
        } else {
            $id = 'gm-'.substr(sha1($cleanKey.'|'.microtime(true)), 0, 10);
            $accounts[] = [
                'id' => $id,
                'name' => $cleanName !== '' ? $cleanName : ('Google AI Studio '.(count($accounts) + 1)),
                'key_encrypted' => Crypt::encryptString($cleanKey),
                'masked' => $this->maskSecret($cleanKey),
                'daily_limit' => $limit,
                'used_today' => $status === 'exhausted' ? $limit : 0,
                'usage_date' => $today,
                'status' => $status,
                'last_quota' => $quotaSnapshot ?? [
                    'daily_limit' => $limit,
                    'used_today' => 0,
                    'remaining_today' => $limit,
                    'status' => $status,
                    'checked_at' => now()->toIso8601String(),
                    'message' => 'Tersimpan & siap dipakai',
                ],
            ];
        }

        $savePayload = [
            'gemini_tts_accounts' => $accounts,
            'gemini_tts_active_account_id' => $activate || $activeId === '' ? $id : $activeId,
        ];
        $this->saveSettings($savePayload);
        $fresh = $this->getSettings();
        $this->syncGeminiTtsEnvFile($fresh);

        return [
            'ok' => true,
            'accounts' => $this->getGeminiTtsAccountsPublic($fresh),
            'summary' => $this->getGeminiTtsSummary($fresh),
            'active_account_id' => (string) ($fresh['gemini_tts_active_account_id'] ?? $id),
            'message' => 'API Key Google AI Studio tersimpan'.($activate ? ' & langsung diaktifkan!' : '.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function activateGeminiTtsAccount(string $accountId): array
    {
        $settings = $this->getSettings();
        $accounts = is_array($settings['gemini_tts_accounts'] ?? null) ? $settings['gemini_tts_accounts'] : [];
        foreach ($accounts as $acc) {
            if ((string) ($acc['id'] ?? '') !== $accountId) {
                continue;
            }
            $this->saveSettings(['gemini_tts_active_account_id' => $accountId]);
            $fresh = $this->getSettings();
            $this->syncGeminiTtsEnvFile($fresh);

            return [
                'ok' => true,
                'accounts' => $this->getGeminiTtsAccountsPublic($fresh),
                'summary' => $this->getGeminiTtsSummary($fresh),
                'active_account_id' => $accountId,
                'message' => "API Key Google AI Studio aktif diganti ke \"{$acc['name']}\" ({$acc['masked']}).",
            ];
        }

        return [
            'ok' => false,
            'accounts' => $this->getGeminiTtsAccountsPublic($settings),
            'summary' => $this->getGeminiTtsSummary($settings),
            'active_account_id' => (string) ($settings['gemini_tts_active_account_id'] ?? ''),
            'message' => 'API Key Google AI Studio tidak ditemukan.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteGeminiTtsAccount(string $accountId): array
    {
        $settings = $this->getSettings();
        $accounts = array_values(array_filter(
            is_array($settings['gemini_tts_accounts'] ?? null) ? $settings['gemini_tts_accounts'] : [],
            static fn (array $acc): bool => (string) ($acc['id'] ?? '') !== $accountId
        ));

        $activeId = (string) ($settings['gemini_tts_active_account_id'] ?? '');
        $savePayload = ['gemini_tts_accounts' => $accounts];
        if ($activeId === $accountId) {
            $savePayload['gemini_tts_active_account_id'] = (string) ($accounts[0]['id'] ?? '');
        }

        $this->saveSettings($savePayload);
        $fresh = $this->getSettings();
        $this->syncGeminiTtsEnvFile($fresh);

        return [
            'ok' => true,
            'accounts' => $this->getGeminiTtsAccountsPublic($fresh),
            'summary' => $this->getGeminiTtsSummary($fresh),
            'active_account_id' => (string) ($fresh['gemini_tts_active_account_id'] ?? ''),
            'message' => 'API Key Google AI Studio dihapus.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resetGeminiTtsUsage(?string $accountId = null): array
    {
        $today = now()->toDateString();
        $settings = $this->getSettings();
        $accounts = is_array($settings['gemini_tts_accounts'] ?? null) ? $settings['gemini_tts_accounts'] : [];
        foreach ($accounts as $idx => $acc) {
            if ($accountId !== null && $accountId !== '' && (string) ($acc['id'] ?? '') !== $accountId) {
                continue;
            }
            $limit = max(1, (int) ($acc['daily_limit'] ?? 15));
            $accounts[$idx]['used_today'] = 0;
            $accounts[$idx]['usage_date'] = $today;
            if (($accounts[$idx]['status'] ?? '') === 'exhausted') {
                $accounts[$idx]['status'] = 'active';
            }
            $accounts[$idx]['last_quota'] = array_merge(
                is_array($accounts[$idx]['last_quota'] ?? null) ? $accounts[$idx]['last_quota'] : [],
                [
                    'daily_limit' => $limit,
                    'used_today' => 0,
                    'remaining_today' => $limit,
                    'status' => $accounts[$idx]['status'],
                    'checked_at' => now()->toIso8601String(),
                    'message' => 'Hitungan limit harian direset',
                ]
            );
        }

        $this->saveSettings(['gemini_tts_accounts' => $accounts]);
        $fresh = $this->getSettings();
        $this->syncGeminiTtsEnvFile($fresh);

        return [
            'ok' => true,
            'accounts' => $this->getGeminiTtsAccountsPublic($fresh),
            'summary' => $this->getGeminiTtsSummary($fresh),
            'message' => 'Hitungan sisa limit Google AI Studio berhasil direset.',
        ];
    }

    /**
     * Record 1 successful TTS call and/or mark exhausted (HTTP 429) keys from CLI runners.
     *
     * @param  array<int, string>  $exhaustedKeys
     */
    public function recordGeminiTtsPoolUsage(string $usedKey = '', array $exhaustedKeys = []): void
    {
        $today = now()->toDateString();
        $settings = $this->getSettings();
        $accounts = is_array($settings['gemini_tts_accounts'] ?? null) ? $settings['gemini_tts_accounts'] : [];
        $changed = false;
        $promotedId = '';

        foreach ($accounts as $idx => $acc) {
            $plain = '';
            try {
                $plain = trim(Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')));
            } catch (Throwable) {
                $plain = '';
            }
            if ($plain === '') {
                continue;
            }
            $limit = max(1, (int) ($acc['daily_limit'] ?? 15));
            $used = ($acc['usage_date'] ?? '') === $today ? max(0, (int) ($acc['used_today'] ?? 0)) : 0;

            if (in_array($plain, $exhaustedKeys, true)) {
                $accounts[$idx]['used_today'] = $limit;
                $accounts[$idx]['usage_date'] = $today;
                $accounts[$idx]['status'] = 'exhausted';
                $accounts[$idx]['last_quota'] = [
                    'daily_limit' => $limit,
                    'used_today' => $limit,
                    'remaining_today' => 0,
                    'status' => 'exhausted',
                    'http_code' => 429,
                    'checked_at' => now()->toIso8601String(),
                    'message' => 'Limit harian habis (HTTP 429 RESOURCE_EXHAUSTED)',
                ];
                $changed = true;
            } elseif ($usedKey !== '' && $plain === $usedKey) {
                $nextUsed = min($limit, $used + 1);
                $rem = max(0, $limit - $nextUsed);
                $accounts[$idx]['used_today'] = $nextUsed;
                $accounts[$idx]['usage_date'] = $today;
                $accounts[$idx]['status'] = $rem > 0 ? 'active' : 'exhausted';
                $accounts[$idx]['last_quota'] = [
                    'daily_limit' => $limit,
                    'used_today' => $nextUsed,
                    'remaining_today' => $rem,
                    'status' => $accounts[$idx]['status'],
                    'http_code' => 200,
                    'checked_at' => now()->toIso8601String(),
                    'message' => "Terpakai {$nextUsed} / {$limit} hari ini (sisa {$rem})",
                ];
                $promotedId = (string) ($acc['id'] ?? '');
                $changed = true;
            }
        }

        if ($changed) {
            $saveData = ['gemini_tts_accounts' => $accounts];
            if ($promotedId !== '') {
                $saveData['gemini_tts_active_account_id'] = $promotedId;
            }
            $this->saveSettings($saveData);
            $this->syncGeminiTtsEnvFile();
        }
    }

    /**
     * Check live Google AI Studio API Key validity & TTS quota status.
     *
     * @return array<string, mixed>
     */
    public function checkGeminiTtsKey(?string $rawKey = null, ?string $accountId = null): array
    {
        $settings = $this->getSettings();
        $accounts = is_array($settings['gemini_tts_accounts'] ?? null) ? $settings['gemini_tts_accounts'] : [];
        $keyToCheck = trim((string) ($rawKey ?? ''));
        $matchedIdx = null;

        if ($accountId !== null && $accountId !== '') {
            foreach ($accounts as $idx => $acc) {
                if ((string) ($acc['id'] ?? '') === $accountId) {
                    $matchedIdx = $idx;
                    if ($keyToCheck === '') {
                        try {
                            $keyToCheck = trim(Crypt::decryptString((string) ($acc['key_encrypted'] ?? '')));
                        } catch (Throwable) {
                            $keyToCheck = '';
                        }
                    }
                    break;
                }
            }
        } elseif ($keyToCheck === '') {
            $ordered = $this->getOrderedGeminiTtsKeys($settings);
            if ($ordered !== []) {
                $keyToCheck = $ordered[0]['api_key'];
                $accountId = $ordered[0]['id'];
                foreach ($accounts as $idx => $acc) {
                    if ((string) ($acc['id'] ?? '') === $accountId) {
                        $matchedIdx = $idx;
                        break;
                    }
                }
            }
        }

        if ($keyToCheck === '') {
            return [
                'ok' => false,
                'message' => 'Masukkan API Key Google AI Studio atau simpan minimal 1 key terlebih dahulu.',
            ];
        }

        $dailyLimit = $matchedIdx !== null ? max(1, (int) ($accounts[$matchedIdx]['daily_limit'] ?? 15)) : 15;
        $usedToday = $matchedIdx !== null ? max(0, (int) ($accounts[$matchedIdx]['used_today'] ?? 0)) : 0;

        try {
            $resp = Http::timeout(15)
                ->withHeaders(['x-goog-api-key' => $keyToCheck, 'Accept' => 'application/json'])
                ->get('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash-lite-tts');

            $code = $resp->status();
            // Fallback check against /v1beta/models if specific model endpoint returns 404 on some tiers
            if ($code === 404) {
                $resp = Http::timeout(15)
                    ->withHeaders(['x-goog-api-key' => $keyToCheck, 'Accept' => 'application/json'])
                    ->get('https://generativelanguage.googleapis.com/v1beta/models?pageSize=5');
                $code = $resp->status();
            }

            if ($code === 429) {
                $snapshot = [
                    'status' => 'exhausted',
                    'daily_limit' => $dailyLimit,
                    'used_today' => $dailyLimit,
                    'remaining_today' => 0,
                    'http_code' => 429,
                    'checked_at' => now()->toIso8601String(),
                    'message' => 'Limit harian Google AI Studio habis (HTTP 429). Otomatis alihkan ke key cadangan.',
                ];
                if ($matchedIdx !== null) {
                    $accounts[$matchedIdx]['status'] = 'exhausted';
                    $accounts[$matchedIdx]['used_today'] = $dailyLimit;
                    $accounts[$matchedIdx]['last_quota'] = $snapshot;
                    $this->saveSettings(['gemini_tts_accounts' => $accounts]);
                    $this->syncGeminiTtsEnvFile();
                }

                return [
                    'ok' => false,
                    'quota' => $snapshot,
                    'accounts' => $this->getGeminiTtsAccountsPublic(),
                    'summary' => $this->getGeminiTtsSummary(),
                    'message' => $snapshot['message'],
                ];
            }

            if (! $resp->successful()) {
                $errMsg = trim((string) ($resp->json('error.message') ?? 'API Key tidak valid atau akses ditolak.'));
                $snapshot = [
                    'status' => 'invalid',
                    'daily_limit' => $dailyLimit,
                    'used_today' => $usedToday,
                    'remaining_today' => 0,
                    'http_code' => $code,
                    'checked_at' => now()->toIso8601String(),
                    'message' => "Ditolak (HTTP {$code}): {$errMsg}",
                ];
                if ($matchedIdx !== null) {
                    $accounts[$matchedIdx]['status'] = 'invalid';
                    $accounts[$matchedIdx]['last_quota'] = $snapshot;
                    $this->saveSettings(['gemini_tts_accounts' => $accounts]);
                }

                return [
                    'ok' => false,
                    'quota' => $snapshot,
                    'accounts' => $this->getGeminiTtsAccountsPublic(),
                    'summary' => $this->getGeminiTtsSummary(),
                    'message' => $snapshot['message'],
                ];
            }

            $remaining = max(0, $dailyLimit - $usedToday);
            $snapshot = [
                'status' => $remaining > 0 ? 'active' : 'exhausted',
                'daily_limit' => $dailyLimit,
                'used_today' => $usedToday,
                'remaining_today' => $remaining,
                'http_code' => $code,
                'checked_at' => now()->toIso8601String(),
                'message' => "Valid & Aktif • Sisa {$remaining} / {$dailyLimit} req hari ini.",
            ];
            if ($matchedIdx !== null) {
                $accounts[$matchedIdx]['status'] = $snapshot['status'];
                $accounts[$matchedIdx]['last_quota'] = $snapshot;
                $this->saveSettings(['gemini_tts_accounts' => $accounts]);
                $this->syncGeminiTtsEnvFile();
            }

            return [
                'ok' => true,
                'quota' => $snapshot,
                'accounts' => $this->getGeminiTtsAccountsPublic(),
                'summary' => $this->getGeminiTtsSummary(),
                'message' => $snapshot['message'],
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi Google AI Studio: '.$e->getMessage(),
            ];
        }
    }

    private function maskSecret(string $secret): string
    {
        $clean = trim($secret);
        $len = strlen($clean);
        if ($len <= 8) {
            return str_repeat('•', max(4, $len));
        }

        return substr($clean, 0, 5).'••••'.substr($clean, -4);
    }

    /**
     * Render a real vertical 9:16 MP4 locally using Gemini 4 scene assets + neural Indonesian voiceover + FFmpeg motion compositor.
     *
     * @param  array<string, string>  $overrides
     * @return array{video_url: string, task_id: string, bytes: int, duration_seconds: float, voice: string}
     */
    public function generateMotionStudioVideo(
        string $workspacePath,
        string $outputMp4Path,
        int $duration = 15,
        array $overrides = []
    ): array {
        $scriptPath = storage_path('kantor-ai/tools/render_ugc_video.py');
        if (! is_file($scriptPath)) {
            throw new RuntimeException('Renderer Motion Studio tidak ditemukan di '.$scriptPath);
        }

        $planPath = rtrim($workspacePath, '/').'/docs/UGC_VIDEO_PLAN.json';
        if (! is_file($planPath)) {
            $scriptMd = rtrim($workspacePath, '/').'/docs/UGC_SCRIPT.md';
            $museJson = rtrim($workspacePath, '/').'/docs/MUSE_PROMPT.json';
            $museData = is_file($museJson) ? json_decode((string) File::get($museJson), true) : [];
            File::ensureDirectoryExists(dirname($planPath));
            File::put($planPath, json_encode([
                'product_title' => is_array($museData) ? ($museData['product_title'] ?? 'Rekomendasi Produk Viral') : 'Rekomendasi Produk Viral',
                'hook_badge' => 'REVIEW JUJUR • WAJIB COBA',
                'price_tag' => '',
                'cta_text' => 'Cek Keranjang Sekarang!',
                'voice' => 'id-ID-GadisNeural',
                'duration' => $duration,
                'voiceover_text' => is_file($scriptMd) ? '' : ((string) ($museData['prompt'] ?? '')),
                'scenes' => [],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $pythonBin = app(AgyOAuthBridgeService::class)->detectPythonBinary();

        $process = new Process(
            [$pythonBin, $scriptPath, '--workspace', $workspacePath, '--plan', $planPath, '--output', $outputMp4Path],
            $workspacePath,
            $this->buildRendererEnv($overrides),
            timeout: 1800,
        );
        $process->run();

        if (! $process->isSuccessful() || ! is_file($outputMp4Path) || filesize($outputMp4Path) < 10_000) {
            $err = trim($process->getErrorOutput() ?: $process->getOutput());
            throw new RuntimeException('Gagal merender video Motion Studio: '.($err !== '' ? $err : 'output MP4 kosong.'));
        }

        $meta = json_decode(trim($process->getOutput()), true);

        return [
            'video_url' => $outputMp4Path,
            'task_id' => 'ai_motion_studio',
            'bytes' => (int) filesize($outputMp4Path),
            'duration_seconds' => (float) ($meta['duration_seconds'] ?? $duration),
            'voice' => (string) ($meta['voice'] ?? 'id-ID-GadisNeural'),
        ];
    }

    /**
     * Render a programmatic 2D or 3D vertical 9:16 animation via Remotion + Chromium + neural Indonesian voiceover.
     * Falls back seamlessly to Motion Studio Python compositor if Chrome/Remotion is unavailable.
     *
     * @param  array<string, string>  $overrides
     * @return array{video_url: string, task_id: string, bytes: int, duration_seconds: float, voice: string}
     */
    public function generateRemotionVideo(
        string $workspacePath,
        string $outputMp4Path,
        int $duration = 15,
        string $contentType = 'animation_2d',
        string $styleKey = '2d_lantang',
        string $voice = 'id-ID-GadisNeural',
        array $overrides = []
    ): array {
        $scriptPath = storage_path('kantor-ai/tools/remotion-studio/render_remotion.mjs');
        $planPath = rtrim($workspacePath, '/').'/docs/UGC_VIDEO_PLAN.json';

        if (is_file($planPath)) {
            $plan = json_decode((string) File::get($planPath), true);
            if (is_array($plan)) {
                $plan['content_type'] = $plan['content_type'] ?? $contentType;
                $plan['style_key'] = $plan['style_key'] ?? $styleKey;
                $plan['voice'] = $plan['voice'] ?? $voice;
                if (! empty($overrides['tts_provider']) && empty($plan['tts_provider'])) {
                    $plan['tts_provider'] = $overrides['tts_provider'];
                }
                if (! empty($overrides['voice_character']) && $overrides['voice_character'] !== 'auto' && empty($plan['voice_character'])) {
                    $plan['voice_character'] = $overrides['voice_character'];
                }
                if (! empty($overrides['watermark_text']) && empty($plan['watermark_text'])) {
                    $plan['watermark_text'] = $overrides['watermark_text'];
                }
                if (! empty($overrides['brand_logo_path']) && empty($plan['brand_logo_path'])) {
                    $plan['brand_logo_path'] = $overrides['brand_logo_path'];
                }
                if (! empty($overrides['subtitle_style']) && empty($plan['subtitle_style'])) {
                    $plan['subtitle_style'] = $overrides['subtitle_style'];
                }
                File::put($planPath, json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        }

        if (is_file($scriptPath) && ! app()->runningUnitTests()) {
            $nodeBin = is_file('/opt/homebrew/bin/node') ? '/opt/homebrew/bin/node' : 'node';
            $process = new Process(
                [$nodeBin, $scriptPath, '--workspace', $workspacePath, '--plan', $planPath, '--output', $outputMp4Path],
                $workspacePath,
                $this->buildRendererEnv($overrides),
                timeout: 1800,
            );
            $process->run();

            if ($process->isSuccessful() && is_file($outputMp4Path) && filesize($outputMp4Path) > 10_000) {
                $meta = json_decode(trim($process->getOutput()), true);

                return [
                    'video_url' => $outputMp4Path,
                    'task_id' => 'remotion_studio',
                    'bytes' => (int) filesize($outputMp4Path),
                    'duration_seconds' => (float) ($meta['duration_seconds'] ?? $duration),
                    'voice' => (string) ($meta['voice'] ?? $voice),
                ];
            }
        }

        return $this->generateMotionStudioVideo($workspacePath, $outputMp4Path, $duration, $overrides);
    }

    /**
     * Call Muse AI REST Video API (compatible with APIMart / MuseVideos REST wrapper) and download MP4.
     *
     * @param  array<int, string>  $referenceImages
     * @return array{video_url: string, task_id: string, bytes: int}
     */
    public function generateVideo(
        string $prompt,
        string $outputMp4Path,
        int $duration = 10,
        array $referenceImages = []
    ): array {
        $settings = $this->getSettings();
        $apiKey = trim((string) $settings['muse_api_key']);
        if ($apiKey === '') {
            throw new RuntimeException('API Key Muse AI belum diisi. Buka Setup Otomasi & Muse AI di Lantai 2 lalu klik Lanjutkan.');
        }

        $baseUrl = rtrim((string) $settings['muse_base_url'], '/');
        if (! str_starts_with($baseUrl, 'https://')) {
            throw new RuntimeException('Base URL Muse AI harus menggunakan HTTPS yang valid.');
        }

        $body = [
            'model' => (string) $settings['muse_model'],
            'prompt' => $prompt,
            'aspect_ratio' => '9:16',
            'duration' => max(5, min(180, $duration)),
            'resolution' => '720p',
        ];

        $imageUris = $this->encodeReferenceImages($referenceImages);
        if ($imageUris !== []) {
            $body['image_urls'] = $imageUris;
        }

        $submit = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(45)
            ->post("{$baseUrl}/videos/generations", $body);

        if (! $submit->successful()) {
            throw new RuntimeException('Muse AI menolak permintaan render (HTTP '.$submit->status().'): '.$submit->body());
        }

        $submitJson = $submit->json();
        $taskId = (string) ($submitJson['task_id'] ?? $submitJson['id'] ?? $submitJson['data']['task_id'] ?? $submitJson['data']['id'] ?? '');
        $directVideoUrl = $this->extractVideoUrl($submitJson);

        if ($directVideoUrl === null) {
            if ($taskId === '') {
                throw new RuntimeException('Muse AI tidak mengembalikan task_id maupun URL video.');
            }

            $directVideoUrl = $this->pollForVideoUrl($baseUrl, $apiKey, $taskId);
        }

        $videoResponse = Http::timeout(120)->get($directVideoUrl);
        if (! $videoResponse->successful() || strlen($videoResponse->body()) === 0) {
            throw new RuntimeException('Gagal mengunduh file MP4 hasil render dari Muse AI (HTTP '.$videoResponse->status().').');
        }

        File::ensureDirectoryExists(dirname($outputMp4Path));
        File::put($outputMp4Path, $videoResponse->body());

        return [
            'video_url' => $directVideoUrl,
            'task_id' => $taskId !== '' ? $taskId : 'direct',
            'bytes' => strlen($videoResponse->body()),
        ];
    }

    /**
     * @param  array<int, string>  $designRelativePaths
     */
    public function dispatchAutoUploadWebhook(Project $project, string $mp4RelativePath = '', array $designRelativePaths = []): bool
    {
        $settings = $this->getSettings();
        if (! $settings['auto_upload_enabled'] || $settings['upload_webhook_url'] === '') {
            return false;
        }

        $webhookUrl = (string) $settings['upload_webhook_url'];
        if (! str_starts_with($webhookUrl, 'https://')) {
            return false;
        }

        $workspacePath = (string) $project->workspace_path;
        $captionFile = "{$workspacePath}/docs/CAPTION_PACK.md";
        $postingFile = "{$workspacePath}/docs/POSTING_PACK.md";

        $designUrls = array_values(array_map(
            fn (string $relPath): string => route('projects.workspace.file', ['project' => $project->id, 'path' => $relPath, 'mode' => 'download']),
            $designRelativePaths
        ));

        $payload = [
            'project_id' => $project->id,
            'campaign_name' => $project->name,
            'content_type' => $project->stack_config_json['content_type'] ?? 'video_ugc',
            'style' => $project->stack_config_json['ugc_style'] ?? 'auto',
            'platforms' => $project->stack_config_json['platforms'] ?? [],
            'niche' => $project->stack_config_json['niche'] ?? 'trending_all',
            'product_url' => $project->stack_config_json['product_url'] ?? '',
            'video_download_url' => $mp4RelativePath !== ''
                ? route('projects.workspace.file', ['project' => $project->id, 'path' => $mp4RelativePath, 'mode' => 'download'])
                : null,
            'design_download_urls' => $designUrls,
            'caption_markdown' => File::exists($captionFile) ? File::get($captionFile) : '',
            'posting_pack_markdown' => File::exists($postingFile) ? File::get($postingFile) : '',
        ];

        $res = Http::acceptJson()->timeout(30)->post($webhookUrl, $payload);

        return $res->successful();
    }

    /**
     * Inspect an MP4 file for audio stream, vertical 9:16 framing, duration truncation, and corruption.
     *
     * @return array{
     *     exists: bool,
     *     bytes: int,
     *     valid_mp4: bool,
     *     has_video: bool,
     *     has_audio: bool,
     *     width: ?int,
     *     height: ?int,
     *     is_vertical: bool,
     *     duration_seconds: ?float,
     *     issues: array<int, string>,
     *     passed: bool
     * }
     */
    public function inspectVideoFile(string $mp4Path, int $expectedDuration = 10): array
    {
        if (! is_file($mp4Path)) {
            return [
                'exists' => false,
                'bytes' => 0,
                'valid_mp4' => false,
                'has_video' => false,
                'has_audio' => false,
                'width' => null,
                'height' => null,
                'is_vertical' => false,
                'duration_seconds' => null,
                'issues' => ['File MP4 belum tersedia di public/videos/ugc-final.mp4.'],
                'passed' => false,
            ];
        }

        $bytes = (int) filesize($mp4Path);
        $raw = (string) file_get_contents($mp4Path, false, null, 0, min($bytes, 1_500_000));
        $tailOffset = max(0, $bytes - 1_000_000);
        if ($tailOffset > 0) {
            $raw .= (string) file_get_contents($mp4Path, false, null, $tailOffset, 1_000_000);
        }

        $hasFtyp = str_contains($raw, 'ftyp');
        $hasMoov = str_contains($raw, 'moov');
        $hasVideo = str_contains($raw, 'vide') || str_contains($raw, 'avc1') || str_contains($raw, 'hev1') || str_contains($raw, 'hvc1');
        $hasAudio = str_contains($raw, 'soun') || str_contains($raw, 'mp4a') || str_contains($raw, 'Opus');
        $width = null;
        $height = null;
        $duration = null;

        $ffprobeBin = null;
        foreach (['/opt/homebrew/bin/ffprobe', '/usr/local/bin/ffprobe', '/usr/bin/ffprobe'] as $candidateBin) {
            if (is_file($candidateBin)) {
                $ffprobeBin = $candidateBin;
                break;
            }
        }

        if ($ffprobeBin !== null && $bytes >= 10_000) {
            try {
                $probeProc = new Process([$ffprobeBin, '-v', 'quiet', '-print_format', 'json', '-show_format', '-show_streams', $mp4Path], timeout: 10);
                $probeProc->run();
                if ($probeProc->isSuccessful()) {
                    $probeData = json_decode($probeProc->getOutput(), true);
                    if (is_array($probeData)) {
                        foreach ((array) ($probeData['streams'] ?? []) as $stream) {
                            if (! is_array($stream)) {
                                continue;
                            }
                            if (($stream['codec_type'] ?? '') === 'video') {
                                $hasVideo = true;
                                $w = (int) ($stream['width'] ?? 0);
                                $h = (int) ($stream['height'] ?? 0);
                                if ($w > 0 && $h > 0) {
                                    $width = $w;
                                    $height = $h;
                                }
                            } elseif (($stream['codec_type'] ?? '') === 'audio') {
                                $hasAudio = true;
                            }
                        }
                        $fmtDur = (float) ($probeData['format']['duration'] ?? 0);
                        if ($fmtDur > 0) {
                            $duration = round($fmtDur, 2);
                        }
                    }
                }
            } catch (Throwable) {
                // Fall back to binary MP4 box inspection below.
            }
        }

        if ($duration === null && ($mvhdPos = strpos($raw, 'mvhd')) !== false && strlen($raw) >= $mvhdPos + 28) {
            $version = ord($raw[$mvhdPos + 4]);
            if ($version === 0) {
                $timescale = unpack('N', substr($raw, $mvhdPos + 16, 4))[1] ?? 0;
                $durUnits = unpack('N', substr($raw, $mvhdPos + 20, 4))[1] ?? 0;
                if ($timescale > 0 && $durUnits > 0) {
                    $duration = round($durUnits / $timescale, 2);
                }
            }
        }

        if (($width === null || $height === null) && ($tkhdPos = strpos($raw, 'tkhd')) !== false && strlen($raw) >= $tkhdPos + 88) {
            $version = ord($raw[$tkhdPos + 4]);
            $offset = $version === 1 ? 88 : 76;
            if (strlen($raw) >= $tkhdPos + $offset + 12) {
                $wFixed = unpack('N', substr($raw, $tkhdPos + $offset + 4, 4))[1] ?? 0;
                $hFixed = unpack('N', substr($raw, $tkhdPos + $offset + 8, 4))[1] ?? 0;
                $w = (int) round($wFixed / 65536);
                $h = (int) round($hFixed / 65536);
                if ($w > 0 && $h > 0) {
                    $width = $w;
                    $height = $h;
                }
            }
        }

        $isVertical = $width !== null && $height !== null ? $height > $width : true;
        $issues = [];

        if ($bytes < 10_000) {
            $issues[] = "Ukuran video terlalu kecil ({$bytes} bytes) / korup.";
        }
        if (! $hasFtyp || ! $hasMoov) {
            $issues[] = 'Header/container MP4 (ftyp/moov) tidak lengkap atau file terpotong saat download.';
        }
        if (! $hasVideo) {
            $issues[] = 'Track video tidak ditemukan di dalam berkas MP4.';
        }
        if (! $hasAudio) {
            $issues[] = 'Stream audio tidak terdeteksi (video bisu / berisiko audio tidak sinkron dengan voiceover).';
        }
        if ($width !== null && $height !== null && $width >= $height) {
            $issues[] = "Dimensi video {$width}x{$height} bukan vertikal 9:16 (berisiko terpotong di TikTok/Shorts/Reels/Shopee).";
        }
        // Duration floor rule: slightly exceeding target is totally fine (natural voice breathing),
        // but falling noticeably BELOW the user's chosen target duration is rejected.
        $minAllowedDuration = $expectedDuration >= 10 ? ($expectedDuration - 1.5) : ($expectedDuration * 0.85);
        if ($duration !== null && $expectedDuration > 0 && $duration < $minAllowedDuration) {
            $issues[] = "Durasi video ({$duration}s) berada di bawah minimal pilihan {$expectedDuration}s (lewat sedikit tidak masalah, asal tidak kurang).";
        }

        return [
            'exists' => true,
            'bytes' => $bytes,
            'valid_mp4' => $hasFtyp && $hasMoov,
            'has_video' => $hasVideo,
            'has_audio' => $hasAudio,
            'width' => $width,
            'height' => $height,
            'is_vertical' => $isVertical,
            'duration_seconds' => $duration,
            'issues' => $issues,
            'passed' => $issues === [],
        ];
    }

    private function pollForVideoUrl(string $baseUrl, string $apiKey, string $taskId): string
    {
        $maxPolls = 40;
        for ($i = 0; $i < $maxPolls; $i++) {
            $res = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(30)
                ->get("{$baseUrl}/videos/{$taskId}");

            if ($res->status() === 404) {
                $res = Http::withToken($apiKey)
                    ->acceptJson()
                    ->timeout(30)
                    ->get("{$baseUrl}/tasks/{$taskId}");
            }

            if ($res->successful()) {
                $json = $res->json();
                $url = $this->extractVideoUrl($json);
                if ($url !== null) {
                    return $url;
                }

                $status = strtoupper((string) ($json['status'] ?? $json['data']['status'] ?? ''));
                if (in_array($status, ['FAILED', 'ERROR', 'CANCELLED'], true)) {
                    $errMsg = (string) ($json['error'] ?? $json['message'] ?? $json['data']['error'] ?? 'Render gagal di server Muse AI.');
                    throw new RuntimeException($errMsg);
                }
            }

            if (app()->runningUnitTests()) {
                continue;
            }

            sleep(4);
        }

        throw new RuntimeException("Render Muse AI (task {$taskId}) melewati batas tunggu polling.");
    }

    private function extractVideoUrl(mixed $payload): ?string
    {
        if (! is_array($payload)) {
            return null;
        }

        $candidates = [
            $payload['video_url'] ?? null,
            $payload['url'] ?? null,
            $payload['output']['url'] ?? null,
            $payload['data']['video_url'] ?? null,
            $payload['data']['url'] ?? null,
            $payload['data']['output']['video_url'] ?? null,
            $payload['data']['response']['resultUrls'][0] ?? null,
            $payload['result']['videos'][0]['url'] ?? null,
        ];

        foreach ($candidates as $url) {
            if (is_string($url) && (str_starts_with($url, 'https://') || str_starts_with($url, 'http://'))) {
                return $url;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    private function encodeReferenceImages(array $paths): array
    {
        $uris = [];
        foreach (array_slice($paths, 0, 3) as $path) {
            if (! is_file($path) || filesize($path) > 4_000_000) {
                continue;
            }
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            };
            $uris[] = "data:{$mime};base64,".base64_encode((string) file_get_contents($path));
        }

        return $uris;
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function buildRendererEnv(array $overrides = []): array
    {
        $settings = $this->getSettings();
        $ttsProvider = trim((string) ($overrides['tts_provider'] ?? ''));
        if ($ttsProvider === '') {
            $ttsProvider = (string) ($settings['tts_provider'] ?? 'auto');
        }
        $voiceChar = trim((string) ($overrides['voice_character'] ?? ''));
        if ($voiceChar === '' || $voiceChar === 'auto') {
            $voiceChar = trim((string) ($settings['elevenlabs_custom_voice_id'] ?? ''));
        }
        $watermark = trim((string) ($overrides['watermark_text'] ?? ''));
        if ($watermark === '') {
            $watermark = (string) ($settings['watermark_text'] ?? '');
        }
        $brandLogo = trim((string) ($overrides['brand_logo_path'] ?? ''));
        if ($brandLogo === '') {
            $brandLogo = (string) ($settings['brand_logo_path'] ?? '');
        }
        $subtitleStyle = trim((string) ($overrides['subtitle_style'] ?? ''));
        if ($subtitleStyle === '') {
            $subtitleStyle = (string) ($settings['default_subtitle_style'] ?? 'auto');
        }

        $localAppData = rtrim((string) (getenv('LOCALAPPDATA') ?: ''), '\\/');
        $hostPath = (string) (getenv('PATH') ?: '');
        $pathParts = PHP_OS_FAMILY === 'Windows'
            ? array_filter([
                $localAppData !== '' ? "{$localAppData}\\Microsoft\\WinGet\\Links" : null,
                $hostPath,
            ])
            : array_filter(['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin', '/bin', $hostPath]);

        $env = array_merge(AgyRunnerService::windowsSystemEnv(), [
            'PATH' => implode(PATH_SEPARATOR, array_unique($pathParts)),
            'KANTOR_TTS_PROVIDER' => app()->runningUnitTests() ? 'edge_tts' : $ttsProvider,
            'ELEVENLABS_API_KEY' => (string) ($settings['elevenlabs_api_key'] ?? ''),
            'ELEVENLABS_VOICE_FEMALE' => (string) ($settings['elevenlabs_voice_female'] ?? 'I7sakys8pBZ1Z5f0UhT9'),
            'ELEVENLABS_VOICE_MALE' => (string) ($settings['elevenlabs_voice_male'] ?? '9xbpr4eAs6X2XRr5hfZ3'),
            'KANTOR_SUBTITLE_STYLE' => $subtitleStyle,
        ]);
        if (app()->runningUnitTests()) {
            $env['KANTOR_OFFLINE_TEST'] = '1';
        }
        if ($voiceChar !== '' && $voiceChar !== 'auto') {
            $env['KANTOR_VOICE_CHARACTER'] = $voiceChar;
        }
        if ($watermark !== '') {
            $env['KANTOR_WATERMARK_TEXT'] = $watermark;
        }
        if ($brandLogo !== '') {
            $env['KANTOR_BRAND_LOGO_PATH'] = $brandLogo;
        }

        return $env;
    }
}
