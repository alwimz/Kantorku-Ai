<?php

declare(strict_types=1);

use App\Services\MuseVideoService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Crypt;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

/** @var MuseVideoService $muse */
$muse = $app->make(MuseVideoService::class);

// CLI usage tracking called after Gemini TTS call:
// php read_gemini_tts_config.php --sync-usage
// STDIN JSON: {"used_key": "...", "exhausted_keys": ["..."]}
if (in_array('--sync-usage', $argv ?? [], true)) {
    $stdinRaw = stream_get_contents(STDIN);
    $payload = is_string($stdinRaw) && trim($stdinRaw) !== '' ? json_decode($stdinRaw, true) : null;
    if (is_array($payload)) {
        $usedKey = trim((string) ($payload['used_key'] ?? ''));
        $exhaustedKeys = array_values(array_filter(array_map('strval', (array) ($payload['exhausted_keys'] ?? []))));
        $muse->recordGeminiTtsPoolUsage($usedKey, $exhaustedKeys);
    }
    echo json_encode(['ok' => true]);
    exit(0);
}

$settings = $muse->getSettings();
$pool = $muse->getOrderedGeminiTtsKeys($settings);

echo json_encode([
    'provider' => (string) ($settings['tts_provider'] ?? 'auto'),
    'voice' => (string) ($settings['gemini_tts_voice'] ?? 'auto'),
    'model' => 'gemini-3.8-flash-lite-tts',
    'api_key' => $pool[0]['api_key'] ?? '',
    'accounts_pool' => array_values(array_map(static fn (array $r): string => (string) $r['api_key'], $pool)),
    'summary' => $muse->getGeminiTtsSummary($settings),
], JSON_UNESCAPED_SLASHES);
