<?php

namespace App\Http\Requests;

use App\Enums\ProjectTargetType;
use App\Support\Floor2ContentCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isFloorTwo = $this->integer('floor', 1) === 2
            || $this->input('target_type') === ProjectTargetType::VideoUgc->value;

        return [
            'floor' => ['nullable', 'integer', Rule::in([1, 2])],
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'target_type' => ['required', 'string', Rule::enum(ProjectTargetType::class)],
            'stack_preset' => [
                Rule::requiredIf(! $isFloorTwo),
                'nullable',
                'string',
                Rule::in([
                    'laravel_tailwind',
                    'laravel_react',
                    'laravel_vue',
                    'nextjs_tailwind',
                    'react_vite',
                    'node_react',
                    'php_native',
                    'html_css_js',
                    'python_fastapi',
                    'go_react',
                    'laravel_flutter',
                    'nextjs_flutter',
                    'node_flutter',
                    'golang_flutter',
                    'python_flutter',
                    'firebase_flutter',
                    'laravel_expo',
                    'nextjs_expo',
                    'node_expo',
                    'flutter_laravel',
                    'flutter_node',
                    'flutter_firebase',
                    'flutter_only',
                    'expo_laravel',
                    'expo_node',
                    'expo_only',
                    'phaser_2d',
                    'threejs_3d',
                    'html5_canvas_game',
                    'flutter_flame',
                    'flutter_flame_api',
                    'web_flutter_game',
                    'ugc_video_pack',
                ]),
            ],
            'database_engine' => ['nullable', 'string', Rule::in(['sqlite', 'mysql', 'mariadb', 'postgresql', 'firebase', 'supabase', 'firebase_supabase', 'local_device', 'none'])],
            'brief' => ['required', 'string', $isFloorTwo ? 'min:3' : 'min:10', 'max:10000'],
            'ugc_platforms' => ['nullable', 'array', 'max:5'],
            'ugc_platforms.*' => ['string', Rule::in(['tiktok', 'youtube_shorts', 'youtube_video', 'instagram_reels', 'shopee_video'])],
            'ugc_niche' => ['nullable', 'string', 'max:120'],
            'ugc_subtopic' => ['nullable', 'string', 'max:120'],
            'product_audience' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::productAudiences()))],
            'content_type' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::contentTypes()))],
            'ugc_style' => ['nullable', 'string', Rule::in(Floor2ContentCatalog::allStyleKeys())],
            'voice_gender' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::voiceOptions()))],
            'subtitle_style' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::subtitleStyles()))],
            'tts_provider' => ['nullable', 'string', Rule::in(['auto', 'gemini_tts', 'elevenlabs', 'edge_tts'])],
            'voice_character' => ['nullable', 'string', Rule::in(array_values(array_unique(array_merge(
                array_keys(Floor2ContentCatalog::allVoiceCharacters()),
                array_keys(Floor2ContentCatalog::geminiTtsVoices())
            ))))],
            'story_characters_json' => ['nullable', 'string', 'max:8000'],
            'story_characters' => ['nullable', 'array', 'max:15'],
            'story_characters.*.role' => ['nullable', 'string', Rule::in(['main', 'antagonist', 'supporting'])],
            'story_characters.*.name' => ['nullable', 'string', 'max:60'],
            'story_characters.*.note' => ['nullable', 'string', 'max:120'],
            'custom_voice_id' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]*$/'],
            'watermark_text' => ['nullable', 'string', 'max:60'],
            'brand_logo' => ['nullable', 'file', 'max:5120', 'mimes:png,jpg,jpeg,webp,svg'],
            'image_aspect_ratio' => ['nullable', 'string', Rule::in(array_keys(Floor2ContentCatalog::imageRatios()))],
            'ugc_duration' => ['nullable', 'integer', Rule::in([5, 10, 15, 20, 30, 45, 60, 90, 120, 180, 480, 540, 600, 720, 900])],
            'ugc_engine' => ['nullable', 'string', Rule::in(['ai_motion_studio', 'storyboard_only'])],
            'ugc_batch_count' => ['nullable', 'integer', 'min:1', 'max:5'],
            'batch_items' => ['nullable', 'array', 'max:5'],
            'batch_items.*.name' => ['nullable', 'string', 'max:120'],
            'batch_items.*.brief' => ['nullable', 'string', 'max:5000'],
            'product_url' => ['nullable', 'string', 'max:500'],
            'attachments' => ['nullable', 'array', 'max:25'],
            'attachments.*' => [
                'file',
                'max:51200',
                'mimes:pdf,doc,docx,jpg,jpeg,png,webp,mp4,mov,webm,mkv,mp3,wav,m4a,ogg',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama proyek wajib diisi.',
            'brief.required' => 'Instruksi atau brief proyek wajib diisi.',
            'attachments.max' => 'Maksimal 25 file lampiran per perintah proyek.',
            'attachments.*.mimes' => 'File harus berupa PDF, Word (.doc/.docx), gambar (.jpg/.jpeg/.png/.webp), atau video referensi (.mp4/.mov/.webm/.mkv).',
            'attachments.*.max' => 'Ukuran setiap file maksimal 50 MB.',
        ];
    }
}
