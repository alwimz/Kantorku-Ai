<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * White-Label Brand & Owner Profile Service.
 * Allows buyers to customize Brand Name, Subtitle, Owner Title, and Niche Channel Logo behavior
 * directly from the UI without touching .env or source code, while preserving existing defaults.
 */
class BrandSettingsService
{
    private const SETTINGS_RELATIVE_PATH = 'kantor-ai/brand-settings.json';

    /**
     * @return array{
     *     brand_name: string,
     *     brand_subtitle: string,
     *     owner_name: string,
     *     use_niche_channel_logos: bool,
     *     setup_completed: bool
     * }
     */
    public function get(?User $user = null): array
    {
        $raw = $this->readRaw();
        $resolvedUser = $user ?? Auth::user();
        $defaultBrand = (string) config('kantor.brand_name', 'Kantorku Ai');
        $defaultSubtitle = (string) config('kantor.brand_subtitle', 'BY MUH ALWI SYAHRIR');
        $defaultOwner = trim((string) ($resolvedUser?->name ?? config('kantor.admin.name', 'Bos Admin'))) ?: 'Bos Admin';

        $brandName = trim((string) ($raw['brand_name'] ?? '')) ?: $defaultBrand;
        $brandSubtitle = array_key_exists('brand_subtitle', $raw)
            ? trim((string) $raw['brand_subtitle'])
            : $defaultSubtitle;
        $ownerName = trim((string) ($raw['owner_name'] ?? '')) ?: $defaultOwner;

        $isOriginalCreator = stripos($ownerName, 'Alwi') !== false || stripos($brandSubtitle, 'ALWI') !== false;
        $useNicheLogos = array_key_exists('use_niche_channel_logos', $raw)
            ? (bool) $raw['use_niche_channel_logos']
            : $isOriginalCreator;

        return [
            'brand_name' => $brandName,
            'brand_subtitle' => $brandSubtitle,
            'owner_name' => $ownerName,
            'use_niche_channel_logos' => $useNicheLogos,
            'setup_completed' => (bool) ($raw['setup_completed'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(array $input, ?User $user = null): array
    {
        $path = $this->settingsPath();
        File::ensureDirectoryExists(dirname($path));
        $lockFp = @fopen($path.'.lock', 'c+');
        if (is_resource($lockFp)) {
            @flock($lockFp, LOCK_EX);
        }

        try {
            $current = $this->readRaw();
            $next = [
                'brand_name' => array_key_exists('brand_name', $input)
                    ? mb_substr(trim((string) $input['brand_name']), 0, 60)
                    : (string) ($current['brand_name'] ?? config('kantor.brand_name', 'Kantorku Ai')),
                'brand_subtitle' => array_key_exists('brand_subtitle', $input)
                    ? mb_substr(trim((string) $input['brand_subtitle']), 0, 80)
                    : (string) ($current['brand_subtitle'] ?? config('kantor.brand_subtitle', '')),
                'owner_name' => array_key_exists('owner_name', $input)
                    ? mb_substr(trim((string) $input['owner_name']), 0, 60)
                    : (string) ($current['owner_name'] ?? ($user?->name ?? 'Bos Admin')),
                'use_niche_channel_logos' => array_key_exists('use_niche_channel_logos', $input)
                    ? (bool) $input['use_niche_channel_logos']
                    : (bool) ($current['use_niche_channel_logos'] ?? false),
                'setup_completed' => array_key_exists('setup_completed', $input)
                    ? (bool) $input['setup_completed']
                    : true,
                'updated_at' => now()->toIso8601String(),
            ];

            File::put($path, json_encode($next, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } finally {
            if (is_resource($lockFp)) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }

        return $this->get($user);
    }

    /**
     * @return array<string, mixed>
     */
    private function readRaw(): array
    {
        $path = $this->settingsPath();
        if (! File::isFile($path)) {
            return [];
        }
        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    private function settingsPath(): string
    {
        if (app()->environment('testing') || app()->runningUnitTests()) {
            return storage_path('framework/testing/brand-settings.json');
        }

        return storage_path(self::SETTINGS_RELATIVE_PATH);
    }
}
