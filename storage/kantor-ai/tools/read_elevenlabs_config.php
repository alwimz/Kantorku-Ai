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

// Optional CLI sync mode called by render_ugc_video.py after automatic pool failover:
// php read_elevenlabs_config.php --sync-failover
// Reads JSON from STDIN: {"exhausted_keys": [...], "active_key": "sk_..."}
if (in_array('--sync-failover', $argv ?? [], true)) {
    $stdinRaw = stream_get_contents(STDIN);
    $payload = is_string($stdinRaw) && trim($stdinRaw) !== '' ? json_decode($stdinRaw, true) : null;
    if (is_array($payload)) {
        $exhaustedKeys = array_values(array_filter(array_map('strval', (array) ($payload['exhausted_keys'] ?? []))));
        $newActiveKey = trim((string) ($payload['active_key'] ?? ''));

        $settings = $muse->getSettings();
        $accounts = is_array($settings['elevenlabs_accounts'] ?? null) ? $settings['elevenlabs_accounts'] : [];
        $promotedId = '';
        $changed = false;

        foreach ($accounts as $idx => $acct) {
            if (! is_array($acct)) {
                continue;
            }
            $dec = '';
            if (! empty($acct['key_encrypted']) && is_string($acct['key_encrypted'])) {
                try {
                    $dec = trim(Crypt::decryptString($acct['key_encrypted']));
                } catch (\Throwable) {
                    $dec = '';
                }
            }
            if ($dec === '') {
                continue;
            }

            if (in_array($dec, $exhaustedKeys, true)) {
                $prevQuota = is_array($acct['last_quota'] ?? null) ? $acct['last_quota'] : [];
                $limit = (int) ($prevQuota['character_limit'] ?? 10000);
                $accounts[$idx]['last_quota'] = array_merge($prevQuota, [
                    'character_count' => $limit,
                    'character_limit' => $limit,
                    'remaining_characters' => 0,
                    'checked_at' => now()->toIso8601String(),
                ]);
                $changed = true;
            }

            if ($newActiveKey !== '' && $dec === $newActiveKey) {
                $promotedId = (string) ($acct['id'] ?? '');
            }
        }

        $saveData = [];
        if ($changed) {
            $saveData['elevenlabs_accounts'] = $accounts;
        }
        if ($newActiveKey !== '' && $promotedId !== '') {
            $saveData['elevenlabs_active_account_id'] = $promotedId;
            $saveData['elevenlabs_api_key'] = $newActiveKey;
        }
        if ($saveData !== []) {
            $muse->saveSettings($saveData);
        }
        if ($promotedId !== '') {
            try {
                $muse->checkElevenLabsSubscription(null, $promotedId);
            } catch (\Throwable) {
                // Non-fatal live quota refresh
            }
        }
    }
    echo json_encode(['ok' => true]);
    exit(0);
}

$settings = $muse->getSettings();

$legacyPrimaryKey = trim((string) ($settings['elevenlabs_api_key'] ?? ''));
$activeAccountId = trim((string) ($settings['elevenlabs_active_account_id'] ?? ''));
$rawAccounts = is_array($settings['elevenlabs_accounts'] ?? null) ? $settings['elevenlabs_accounts'] : [];

$activeFundedKey = '';
$otherFundedKeys = [];
$exhaustedKeys = [];
$nowTs = time();
$minUsableChars = 60;

foreach ($rawAccounts as $acct) {
    if (! is_array($acct)) {
        continue;
    }
    $decrypted = '';
    if (! empty($acct['key_encrypted']) && is_string($acct['key_encrypted'])) {
        try {
            $decrypted = trim(Crypt::decryptString($acct['key_encrypted']));
        } catch (\Throwable) {
            $decrypted = '';
        }
    }
    if ($decrypted === '' && ! empty($acct['api_key']) && is_string($acct['api_key'])) {
        $decrypted = trim($acct['api_key']);
    }
    if ($decrypted === '') {
        continue;
    }

    $acctId = trim((string) ($acct['id'] ?? ''));
    $rem = $acct['last_quota']['remaining_characters'] ?? null;
    $resetUnix = $acct['last_quota']['next_reset_unix'] ?? null;
    $quotaHasReset = is_numeric($resetUnix) && (int) $resetUnix > 0 && (int) $resetUnix <= $nowTs;
    $isExhausted = ! $quotaHasReset && is_numeric($rem) && (int) $rem < $minUsableChars;

    if ($isExhausted) {
        $exhaustedKeys[] = $decrypted;
    } elseif ($activeAccountId !== '' && $acctId === $activeAccountId) {
        $activeFundedKey = $decrypted;
    } else {
        $otherFundedKeys[] = $decrypted;
    }
}

$hasFundedAccount = ($activeFundedKey !== '' || $otherFundedKeys !== []);

$orderedCandidates = array_merge(
    $activeFundedKey !== '' ? [$activeFundedKey] : [],
    $otherFundedKeys,
    ($legacyPrimaryKey !== '' && ! in_array($legacyPrimaryKey, $exhaustedKeys, true)) ? [$legacyPrimaryKey] : [],
    (! $hasFundedAccount ? $exhaustedKeys : []),
    ($legacyPrimaryKey !== '' && ! $hasFundedAccount) ? [$legacyPrimaryKey] : [],
);

$accountsPool = [];
foreach ($orderedCandidates as $candidateKey) {
    if ($candidateKey !== '' && ! in_array($candidateKey, $accountsPool, true)) {
        $accountsPool[] = $candidateKey;
    }
}

$primaryKey = $accountsPool[0] ?? $legacyPrimaryKey;

echo json_encode([
    'provider' => (string) ($settings['tts_provider'] ?? 'auto'),
    'api_key' => $primaryKey,
    'accounts_pool' => $accountsPool,
    'has_funded_account' => $hasFundedAccount,
    'voice_female' => (string) ($settings['elevenlabs_voice_female'] ?? 'cgSgspJ2msm6clMCkdW9'),
    'voice_male' => (string) ($settings['elevenlabs_voice_male'] ?? 'nPczCjzI2devNBz1zQrb'),
    'watermark_text' => (string) ($settings['watermark_text'] ?? ''),
    'brand_logo_path' => (string) ($settings['brand_logo_path'] ?? ''),
], JSON_UNESCAPED_SLASHES);
