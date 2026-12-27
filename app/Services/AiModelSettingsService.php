<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\AiAccount;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class AiModelSettingsService
{
    private const SETTINGS_RELATIVE_PATH = 'kantor-ai/ai-settings.json';

    private const LIVE_CATALOG_RELATIVE_PATH = 'kantor-ai/live-models.json';

    private const LIVE_PROVIDER_MODELS_RELATIVE_PATH = 'kantor-ai/live-provider-models.json';

    /**
     * Return active catalog combining CLI models + ONLY API providers whose API key is configured.
     *
     * @return array<string, array{id: string, label: string, group: string, badge: string, description: string, source?: string}>
     */
    public function catalog(): array
    {
        $cliModels = $this->cliCatalog();
        $apiModels = $this->configuredApiModelsCatalog();

        return array_merge($cliModels, $apiModels);
    }

    /**
     * @return array<string, array{id: string, label: string, group: string, badge: string, description: string, source: string}>
     */
    public function cliCatalog(): array
    {
        $base = [];
        foreach ($this->defaultCatalog() as $id => $meta) {
            $meta['source'] = $meta['source'] ?? 'cli';
            $base[$id] = $meta;
        }
        $livePath = $this->liveCatalogPath();

        if (! File::exists($livePath)) {
            return $base;
        }

        $decoded = json_decode((string) File::get($livePath), true);
        if (! is_array($decoded) || ! is_array($decoded['models'] ?? null) || $decoded['models'] === []) {
            return $base;
        }

        $merged = [];
        foreach ($decoded['models'] as $item) {
            if (! is_array($item)) {
                continue;
            }
            $id = trim((string) ($item['id'] ?? ''));
            if ($id === '') {
                continue;
            }
            if (isset($base[$id])) {
                $merged[$id] = $base[$id];
                $merged[$id]['source'] = 'cli';
                if (trim((string) ($item['label'] ?? '')) !== '') {
                    $merged[$id]['label'] = trim((string) $item['label']);
                }
            } else {
                $label = trim((string) ($item['label'] ?? '')) ?: ucwords(str_replace(['-', '_'], ' ', $id));
                $merged[$id] = [
                    'id' => $id,
                    'label' => $label,
                    'group' => $this->inferGroup($id),
                    'badge' => 'Live CLI',
                    'description' => "Model terdeteksi aktif langsung dari `agy models` ({$id}).",
                    'source' => 'cli',
                ];
            }
        }

        return $merged !== [] ? $merged : $base;
    }

    /**
     * Return API-key models ONLY for providers that have passed REAL live `/models` verification!
     *
     * @return array<string, array{id: string, label: string, group: string, badge: string, description: string, source: string}>
     */
    public function configuredApiModelsCatalog(): array
    {
        $configured = $this->configuredProvidersMap();
        $cachedLive = $this->readLiveProviderModelsCache();

        $out = [];
        foreach (['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'] as $prov) {
            if (empty($configured[$prov])) {
                continue;
            }
            $liveList = $cachedLive[$prov]['models'] ?? [];
            if (! is_array($liveList) || $liveList === []) {
                continue;
            }
            foreach ($liveList as $m) {
                if (! is_array($m) || empty($m['id'])) {
                    continue;
                }
                $id = (string) $m['id'];
                $out[$id] = [
                    'id' => $id,
                    'label' => (string) ($m['label'] ?? $id),
                    'group' => (string) ($m['group'] ?? $this->providerGroupLabel($prov)),
                    'badge' => (string) ($m['badge'] ?? strtoupper($prov).' Live'),
                    'description' => (string) ($m['description'] ?? "Model resmi terverifikasi dari API Key {$prov} Anda."),
                    'source' => $prov,
                ];
            }
        }

        return $out;
    }

    /**
     * Query `agy models` using a connected account to refresh the live model catalog.
     *
     * @return array{ok: bool, count: int, catalog: array<string, array{id: string, label: string, group: string, badge: string, description: string}>, message: string}
     */
    public function syncLiveCatalog(): array
    {
        $runner = app(AgyRunnerService::class);
        $binary = $runner->detectAgyBinary();

        if ($binary === null) {
            return [
                'ok' => false,
                'count' => count($this->catalog()),
                'catalog' => $this->catalog(),
                'message' => 'Binary `agy` belum ditemukan di mesin ini. Menampilkan daftar model bawaan.',
            ];
        }

        $oauthBridge = app(AgyOAuthBridgeService::class);
        $connectedAccounts = AiAccount::query()
            ->where('status', '!=', AccountStatus::Disabled->value)
            ->orderBy('priority')
            ->get()
            ->filter(fn (AiAccount $acc): bool => $oauthBridge->isOAuthConnected($acc))
            ->values();

        if ($connectedAccounts->isEmpty()) {
            return [
                'ok' => false,
                'count' => count($this->catalog()),
                'catalog' => $this->catalog(),
                'message' => 'Belum ada akun Google OAuth yang terhubung. Menampilkan 20 model resmi.',
            ];
        }

        $parsedById = [];
        $syncedAccountNames = [];
        $lastOutput = '';

        foreach ($connectedAccounts as $account) {
            $proc = new Process(
                command: [$binary, 'models'],
                cwd: base_path(),
                env: AgyRunnerService::buildSanitizedChildEnv($account->home_dir),
                timeout: 45,
            );
            $proc->run();

            $output = trim($proc->getOutput()."\n".$proc->getErrorOutput());
            $lastOutput = $output;
            $candidate = $this->parseAgyModelsOutput($output);
            if ($candidate !== []) {
                $syncedAccountNames[] = $account->name;
                foreach ($candidate as $item) {
                    $id = $item['id'];
                    if (! isset($parsedById[$id])) {
                        $parsedById[$id] = $item;
                    }
                }
                if (count($parsedById) >= count($this->defaultCatalog())) {
                    break;
                }
            }
        }

        $parsed = array_values($parsedById);
        $syncedAccountName = $syncedAccountNames !== [] ? implode(', ', $syncedAccountNames) : null;

        if ($parsed === []) {
            $errHint = str_contains(strtolower($lastOutput), 'not allowed by policy') || str_contains(strtolower($lastOutput), '403')
                ? 'Koneksi refresh live terblokir proxy sandbox; menampilkan 20 model resmi terverifikasi.'
                : 'Gagal mengambil daftar terbaru dari `agy models` (timeout/koneksi); menampilkan 20 model resmi terverifikasi.';

            return [
                'ok' => false,
                'count' => count($this->catalog()),
                'catalog' => $this->catalog(),
                'message' => $errHint,
            ];
        }

        $livePath = $this->liveCatalogPath();
        File::ensureDirectoryExists(dirname($livePath), 0755, true);
        File::put($livePath, json_encode([
            'synced_at' => now()->toIso8601String(),
            'account' => $syncedAccountName,
            'models' => $parsed,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $catalog = $this->catalog();

        return [
            'ok' => true,
            'count' => count($catalog),
            'catalog' => $catalog,
            'message' => 'Berhasil menyegarkan '.count($catalog).' model nyata langsung dari akun Google Anda!',
        ];
    }

    /**
     * @return array<int, array{id: string, label: string}>
     */
    public function parseAgyModelsOutput(string $rawOutput): array
    {
        $clean = preg_replace('/\x1b\[[0-9;?]*[A-Za-z]/', '', $rawOutput) ?? $rawOutput;
        $clean = str_replace("\r", "\n", $clean);
        $models = [];
        $seen = [];

        foreach (explode("\n", $clean) as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, 'Fetching ') || str_starts_with($trimmed, 'Error:')) {
                continue;
            }
            if (preg_match('/^((?:gemini|claude|gpt|o[1-9])[a-zA-Z0-9._@-]+)\s+(.+)$/', $trimmed, $m)) {
                $id = trim($m[1]);
                $label = trim($m[2]);
                if (! isset($seen[$id])) {
                    $seen[$id] = true;
                    $models[] = ['id' => $id, 'label' => $label];
                }
            }
        }

        return $models;
    }

    /**
     * @return array<string, array{id: string, label: string, group: string, badge: string, description: string}>
     */
    public function defaultCatalog(): array
    {
        return [
            'gemini-4-hydrogen-high' => [
                'id' => 'gemini-4-hydrogen-high',
                'label' => 'Gemini 4 Hydrogen (High)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Rekomendasi',
                'description' => 'Paling kuat & seimbang untuk fullstack web, Flutter/APK & game 2D/3D.',
            ],
            'gemini-4-hydrogen-xhigh' => [
                'id' => 'gemini-4-hydrogen-xhigh',
                'label' => 'Gemini 4 Hydrogen (XHigh)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Reasoning Maksimal',
                'description' => 'Penalaran terdalam seri Hydrogen untuk arsitektur & debugging kompleks.',
            ],
            'gemini-4-hydrogen-medium' => [
                'id' => 'gemini-4-hydrogen-medium',
                'label' => 'Gemini 4 Hydrogen (Medium)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Seimbang',
                'description' => 'Cepat dan cerdas untuk fitur & revisi proyek harian.',
            ],
            'gemini-4-hydrogen-low' => [
                'id' => 'gemini-4-hydrogen-low',
                'label' => 'Gemini 4 Hydrogen (Low)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Cepat & Hemat',
                'description' => 'Eksekusi cepat untuk tugas ringan & chat proyek.',
            ],
            'gemini-4-neon-high' => [
                'id' => 'gemini-4-neon-high',
                'label' => 'Gemini 4 Neon (High)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Stabil / Fallback',
                'description' => 'Flagship seri Neon yang cepat & sangat stabil sebagai fallback utama.',
            ],
            'gemini-4-neon-xhigh' => [
                'id' => 'gemini-4-neon-xhigh',
                'label' => 'Gemini 4 Neon (XHigh)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Deep Neon',
                'description' => 'Reasoning ekstra seri Neon untuk audit kode & keamanan menyeluruh.',
            ],
            'gemini-4-neon-medium' => [
                'id' => 'gemini-4-neon-medium',
                'label' => 'Gemini 4 Neon (Medium)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Cepat',
                'description' => 'Respon gesit seri Neon untuk revisi UI dan CRUD cepat.',
            ],
            'gemini-4-neon-low' => [
                'id' => 'gemini-4-neon-low',
                'label' => 'Gemini 4 Neon (Low)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Kilat',
                'description' => 'Latensi rendah dan paling hemat kuota pada seri Neon.',
            ],
            'gemini-4-carbon-high' => [
                'id' => 'gemini-4-carbon-high',
                'label' => 'Gemini 4 Carbon (High)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Coding & Refactor',
                'description' => 'Seri Carbon berfokus pada kualitas implementasi kode & tes.',
            ],
            'gemini-4-carbon-medium' => [
                'id' => 'gemini-4-carbon-medium',
                'label' => 'Gemini 4 Carbon (Medium)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Seimbang',
                'description' => 'Eksekusi kode harian cepat pada seri Carbon.',
            ],
            'gemini-4-carbon-low' => [
                'id' => 'gemini-4-carbon-low',
                'label' => 'Gemini 4 Carbon (Low)',
                'group' => 'Gemini 4 (Utama)',
                'badge' => 'Ringan',
                'description' => 'Cepat & irit token untuk perbaikan kecil.',
            ],
            'claude-sonnet-5-5-high' => [
                'id' => 'claude-sonnet-5-5-high',
                'label' => 'Claude Sonnet 5.5 (High)',
                'group' => 'Anthropic Claude',
                'badge' => 'UI & Fullstack',
                'description' => 'Sangat rapi untuk desain antarmuka, frontend modern & refactoring.',
            ],
            'claude-sonnet-5-5-medium' => [
                'id' => 'claude-sonnet-5-5-medium',
                'label' => 'Claude Sonnet 5.5 (Medium)',
                'group' => 'Anthropic Claude',
                'badge' => 'Cepat',
                'description' => 'Claude Sonnet 5.5 mode seimbang antara kecepatan dan ketelitian.',
            ],
            'claude-sonnet-5-5-low' => [
                'id' => 'claude-sonnet-5-5-low',
                'label' => 'Claude Sonnet 5.5 (Low)',
                'group' => 'Anthropic Claude',
                'badge' => 'Hemat',
                'description' => 'Claude Sonnet 5.5 cepat untuk perubahan terfokus.',
            ],
            'claude-opus-5-5-high' => [
                'id' => 'claude-opus-5-5-high',
                'label' => 'Claude Opus 5.5 (High)',
                'group' => 'Anthropic Claude',
                'badge' => 'Flagship Opus',
                'description' => 'Model Anthropic tertinggi untuk sistem kompleks & audit kritis.',
            ],
            'claude-opus-5-5-medium' => [
                'id' => 'claude-opus-5-5-medium',
                'label' => 'Claude Opus 5.5 (Medium)',
                'group' => 'Anthropic Claude',
                'badge' => 'Pro Opus',
                'description' => 'Claude Opus 5.5 dengan kecepatan eksekusi lebih ringan.',
            ],
            'claude-opus-5-5-low' => [
                'id' => 'claude-opus-5-5-low',
                'label' => 'Claude Opus 5.5 (Low)',
                'group' => 'Anthropic Claude',
                'badge' => 'Opus Cepat',
                'description' => 'Claude Opus 5.5 hemat token.',
            ],
            'gemini-pro-orchestrator-neon' => [
                'id' => 'gemini-pro-orchestrator-neon',
                'label' => 'Orchestrator (Neon)',
                'group' => 'Orchestrator',
                'badge' => 'Multi-Agent',
                'description' => 'Model orkestrasi tugas & koordinasi pipeline otomatis (Neon).',
            ],
            'gemini-pro-orchestrator' => [
                'id' => 'gemini-pro-orchestrator',
                'label' => 'Orchestrator (Carbon)',
                'group' => 'Orchestrator',
                'badge' => 'Multi-Agent',
                'description' => 'Model orkestrasi tugas & koordinasi pipeline otomatis (Carbon).',
            ],
            'gemini-pro-orchestrator-argon' => [
                'id' => 'gemini-pro-orchestrator-argon',
                'label' => 'Orchestrator (Argon)',
                'group' => 'Orchestrator (CLI)',
                'badge' => 'Multi-Agent',
                'description' => 'Model orkestrasi tugas & koordinasi pipeline otomatis (Argon).',
                'source' => 'cli',
            ],
        ];
    }

    /**
     * Curated official models per API provider, shown ONLY after that provider's API key is saved
     * (and automatically replaced by real live `/models` results once verified!).
     *
     * @return array<string, array<string, array{id: string, label: string, group: string, badge: string, description: string, source: string}>>
     */
    public function curatedApiFallbackModels(): array
    {
        return [
            'gemini' => [
                'gemini-2.5-pro' => [
                    'id' => 'gemini-2.5-pro',
                    'label' => 'Gemini 2.5 Pro',
                    'group' => $this->providerGroupLabel('gemini'),
                    'badge' => 'Flagship Coding',
                    'description' => 'Model flagship Google Gemini API untuk arsitektur fullstack, game & reasoning.',
                    'source' => 'gemini',
                ],
                'gemini-2.5-flash' => [
                    'id' => 'gemini-2.5-flash',
                    'label' => 'Gemini 2.5 Flash',
                    'group' => $this->providerGroupLabel('gemini'),
                    'badge' => 'Cepat & Hemat',
                    'description' => 'Eksekusi super cepat via Google Gemini API Key.',
                    'source' => 'gemini',
                ],
            ],
            'anthropic' => [
                'claude-sonnet-4-5' => [
                    'id' => 'claude-sonnet-4-5',
                    'label' => 'Claude Sonnet 4.5',
                    'group' => $this->providerGroupLabel('anthropic'),
                    'badge' => 'UI/UX & Coding',
                    'description' => 'Spesialis UI/UX & fullstack langsung menggunakan Anthropic API Key.',
                    'source' => 'anthropic',
                ],
                'claude-opus-4-5' => [
                    'id' => 'claude-opus-4-5',
                    'label' => 'Claude Opus 4.5',
                    'group' => $this->providerGroupLabel('anthropic'),
                    'badge' => 'Flagship Opus',
                    'description' => 'Penalaran terdalam Anthropic API untuk sistem skala besar.',
                    'source' => 'anthropic',
                ],
            ],
            'openai' => [
                'gpt-4.1' => [
                    'id' => 'gpt-4.1',
                    'label' => 'GPT-4.1',
                    'group' => $this->providerGroupLabel('openai'),
                    'badge' => 'Coding Presisi',
                    'description' => 'Model flagship coding & tool-calling via OpenAI API Key.',
                    'source' => 'openai',
                ],
                'o4-mini' => [
                    'id' => 'o4-mini',
                    'label' => 'o4-mini (Reasoning)',
                    'group' => $this->providerGroupLabel('openai'),
                    'badge' => 'Reasoning Cepat',
                    'description' => 'Model reasoning cepat & efisien via OpenAI API Key.',
                    'source' => 'openai',
                ],
            ],
            'openrouter' => [
                'openrouter/anthropic/claude-sonnet-4' => [
                    'id' => 'openrouter/anthropic/claude-sonnet-4',
                    'label' => 'Claude Sonnet 4 (OpenRouter)',
                    'group' => $this->providerGroupLabel('openrouter'),
                    'badge' => 'OpenRouter',
                    'description' => 'Akses Claude Sonnet 4 melalui saldo OpenRouter Anda.',
                    'source' => 'openrouter',
                ],
                'openrouter/google/gemini-2.5-pro' => [
                    'id' => 'openrouter/google/gemini-2.5-pro',
                    'label' => 'Gemini 2.5 Pro (OpenRouter)',
                    'group' => $this->providerGroupLabel('openrouter'),
                    'badge' => 'OpenRouter',
                    'description' => 'Akses Gemini 2.5 Pro melalui saldo OpenRouter Anda.',
                    'source' => 'openrouter',
                ],
                'openrouter/deepseek/deepseek-chat-v3-0324' => [
                    'id' => 'openrouter/deepseek/deepseek-chat-v3-0324',
                    'label' => 'DeepSeek V3 (OpenRouter)',
                    'group' => $this->providerGroupLabel('openrouter'),
                    'badge' => 'Hemat',
                    'description' => 'Akses DeepSeek V3 melalui OpenRouter.',
                    'source' => 'openrouter',
                ],
            ],
            'deepseek' => [
                'deepseek-chat' => [
                    'id' => 'deepseek-chat',
                    'label' => 'DeepSeek V3 (deepseek-chat)',
                    'group' => $this->providerGroupLabel('deepseek'),
                    'badge' => 'Super Hemat',
                    'description' => 'Model coding sangat hemat biaya via DeepSeek API resmi.',
                    'source' => 'deepseek',
                ],
                'deepseek-reasoner' => [
                    'id' => 'deepseek-reasoner',
                    'label' => 'DeepSeek R1 (deepseek-reasoner)',
                    'group' => $this->providerGroupLabel('deepseek'),
                    'badge' => 'Reasoning',
                    'description' => 'Model penalaran mendalam via DeepSeek API resmi.',
                    'source' => 'deepseek',
                ],
            ],
        ];
    }

    public function providerGroupLabel(string $provider): string
    {
        return match ($provider) {
            'gemini' => 'Google Gemini API (Sesuai API Key)',
            'anthropic' => 'Anthropic Claude API (Sesuai API Key)',
            'openai' => 'OpenAI API (Sesuai API Key)',
            'openrouter' => 'OpenRouter (Sesuai API Key)',
            'deepseek' => 'DeepSeek API (Sesuai API Key)',
            'custom' => 'Custom Endpoint (Sesuai API Key)',
            default => 'API Key Universal',
        };
    }

    /**
     * Verify an API key live against the provider's official `/models` endpoint,
     * save the key encrypted if valid, cache the discovered models, and return the refreshed catalog!
     *
     * @return array{ok: bool, provider: string, count: int, models: array<int, array<string, string>>, catalog: array<string, mixed>, message: string}
     */
    public function verifyAndFetchProviderModels(
        string $provider,
        ?string $rawApiKey = null,
        ?string $customBaseUrl = null
    ): array {
        $key = trim((string) $rawApiKey);
        if ($key === '') {
            $key = $this->getDecryptedApiKey($provider);
        }
        if ($key === '') {
            return [
                'ok' => false,
                'provider' => $provider,
                'count' => 0,
                'models' => [],
                'catalog' => $this->catalog(),
                'message' => 'Masukkan API Key terlebih dahulu sebelum mengecek model.',
            ];
        }

        $settings = $this->get();
        $baseUrl = rtrim(trim((string) ($customBaseUrl ?: ($settings['custom_base_url'] ?? ''))), '/');
        $groupLabel = $this->providerGroupLabel($provider);
        $discovered = [];

        try {
            if ($provider === 'gemini') {
                $resp = $this->providerHttpGet('https://generativelanguage.googleapis.com/v1beta/models', [
                    'x-goog-api-key' => $key,
                ]);
                if (! $resp->successful()) {
                    return $this->failVerify($provider, 'API Key Google Gemini ditolak oleh server Google (HTTP '.$resp->status().'). Pastikan API Key berasal dari Google AI Studio.');
                }
                foreach (($resp->json('models') ?? []) as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $methods = (array) ($item['supportedGenerationMethods'] ?? []);
                    if (! in_array('generateContent', $methods, true)) {
                        continue;
                    }
                    $id = preg_replace('/^models\//', '', (string) ($item['name'] ?? '')) ?? '';
                    if ($id === '' || str_contains($id, 'embedding') || str_contains($id, 'aqa') || str_contains($id, 'tts') || str_contains($id, 'imagen')) {
                        continue;
                    }
                    $discovered[] = [
                        'id' => $id,
                        'label' => trim((string) ($item['displayName'] ?? $id)).' ('.$id.')',
                        'group' => $groupLabel,
                        'badge' => 'Live Gemini API',
                        'description' => Str::limit(trim((string) ($item['description'] ?? "Model resmi aktif dari Google Gemini API ({$id}).")), 120),
                        'source' => 'gemini',
                    ];
                }
            } elseif ($provider === 'anthropic') {
                $resp = $this->providerHttpGet('https://api.anthropic.com/v1/models?limit=50', [
                    'x-api-key' => $key,
                    'anthropic-version' => '2023-06-01',
                ]);
                if (! $resp->successful()) {
                    return $this->failVerify($provider, 'API Key Anthropic Claude ditolak oleh server Anthropic (HTTP '.$resp->status().'). Pastikan memakai key sk-ant-... resmi Anthropic.');
                }
                foreach (($resp->json('data') ?? []) as $item) {
                    if (! is_array($item) || empty($item['id'])) {
                        continue;
                    }
                    $id = (string) $item['id'];
                    $discovered[] = [
                        'id' => $id,
                        'label' => trim((string) ($item['display_name'] ?? $id)).' ('.$id.')',
                        'group' => $groupLabel,
                        'badge' => 'Live Claude API',
                        'description' => "Model resmi aktif pada akun Anthropic Anda ({$id}).",
                        'source' => 'anthropic',
                    ];
                }
            } elseif ($provider === 'openrouter') {
                $authResp = $this->providerHttpGet('https://openrouter.ai/api/v1/auth/key', [], $key);
                if (! $authResp->successful()) {
                    return $this->failVerify($provider, 'API Key OpenRouter ditolak oleh server OpenRouter (HTTP '.$authResp->status().'). Pastikan memakai key sk-or-v1-... resmi.');
                }
                $resp = $this->providerHttpGet('https://openrouter.ai/api/v1/models', [], $key);
                $priorityPrefixes = ['anthropic/claude-', 'google/gemini-2.5', 'google/gemini-3', 'openai/gpt-4.1', 'openai/gpt-5', 'openai/o3', 'openai/o4', 'deepseek/deepseek-', 'qwen/qwen3-coder', 'qwen/qwen-2.5-coder'];
                foreach (($resp->json('data') ?? []) as $item) {
                    if (! is_array($item) || empty($item['id'])) {
                        continue;
                    }
                    $rawId = (string) $item['id'];
                    $matchesPriority = false;
                    foreach ($priorityPrefixes as $pref) {
                        if (str_starts_with($rawId, $pref)) {
                            $matchesPriority = true;
                            break;
                        }
                    }
                    if (! $matchesPriority && count($discovered) >= 35) {
                        continue;
                    }
                    $fullId = 'openrouter/'.$rawId;
                    $discovered[] = [
                        'id' => $fullId,
                        'label' => trim((string) ($item['name'] ?? $rawId)),
                        'group' => $groupLabel,
                        'badge' => 'OpenRouter Live',
                        'description' => "Model aktif dari katalog OpenRouter ({$rawId}).",
                        'source' => 'openrouter',
                    ];
                    if (count($discovered) >= 45) {
                        break;
                    }
                }
            } else {
                $endpoint = match ($provider) {
                    'openai' => 'https://api.openai.com/v1/models',
                    'deepseek' => 'https://api.deepseek.com/v1/models',
                    'custom' => ($baseUrl !== '' ? "{$baseUrl}/models" : ''),
                    default => '',
                };
                if ($endpoint === '') {
                    return $this->failVerify($provider, 'Isi Custom Base URL terlebih dahulu (contoh: https://api.groq.com/openai/v1).');
                }
                $resp = $this->providerHttpGet($endpoint, [], $key);
                if (! $resp->successful()) {
                    return $this->failVerify($provider, 'API Key ditolak oleh server '.strtoupper($provider).' (HTTP '.$resp->status().'). Pastikan API Key milik provider '.strtoupper($provider).' yang benar.');
                }
                foreach (($resp->json('data') ?? []) as $item) {
                    if (! is_array($item) || empty($item['id'])) {
                        continue;
                    }
                    $id = (string) $item['id'];
                    if ($provider === 'openai' && ! preg_match('/^(gpt-4\.1|gpt-4o|gpt-5|o1|o3|o4|codex)/i', $id)) {
                        continue;
                    }
                    if ($provider === 'openai' && preg_match('/(realtime|audio|transcribe|tts|search|image)/i', $id)) {
                        continue;
                    }
                    $discovered[] = [
                        'id' => $id,
                        'label' => $id,
                        'group' => $groupLabel,
                        'badge' => strtoupper($provider).' Live',
                        'description' => 'Model real terverifikasi dari akun '.strtoupper($provider)." Anda ({$id}).",
                        'source' => $provider,
                    ];
                    if (count($discovered) >= 40) {
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            return $this->failVerify($provider, 'Gagal terhubung ke server '.strtoupper($provider).': '.$e->getMessage());
        }

        if ($discovered === []) {
            return $this->failVerify($provider, 'Server '.strtoupper($provider).' merespons tanpa daftar model yang didukung untuk key ini.');
        }

        $saveInput = ['api_keys' => [$provider => $key]];
        if ($provider === 'custom' && $baseUrl !== '') {
            $saveInput['custom_base_url'] = $baseUrl;
        }
        $this->save($saveInput);

        $cache = $this->readLiveProviderModelsCache();
        $cache[$provider] = [
            'verified_at' => now()->toIso8601String(),
            'count' => count($discovered),
            'models' => $discovered,
        ];
        $cachePath = $this->liveProviderModelsPath();
        File::ensureDirectoryExists(dirname($cachePath), 0755, true);
        File::put($cachePath, json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $refreshedCatalog = $this->catalog();

        return [
            'ok' => true,
            'provider' => $provider,
            'count' => count($discovered),
            'models' => $discovered,
            'catalog' => $refreshedCatalog,
            'message' => 'API Key '.strtoupper($provider).' valid & tersimpan! '.count($discovered).' model resmi berhasil dimuat ke pilihan Model AI.',
        ];
    }

    /**
     * Execute HTTP GET to an AI provider `/models` endpoint with verified TLS CA bundle discovery.
     *
     * @param  array<string, string>  $headers
     */
    private function providerHttpGet(string $url, array $headers = [], ?string $bearer = null): Response
    {
        $req = Http::timeout(15);
        $caCandidates = array_filter([
            (string) env('SSL_CERT_FILE', ''),
            storage_path('kantor-ai/certs/cacert.pem'),
            '/etc/ssl/cert.pem',
            '/etc/ssl/certs/ca-certificates.crt',
            '/opt/homebrew/etc/ca-certificates/cert.pem',
            base_path('vendor/composer/ca-bundle/res/cacert.pem'),
        ]);
        foreach ($caCandidates as $caFile) {
            if (@is_readable($caFile)) {
                $req = $req->withOptions(['verify' => $caFile]);
                break;
            }
        }
        if ($headers !== []) {
            $req = $req->withHeaders($headers);
        }
        if ($bearer !== null && $bearer !== '') {
            $req = $req->withToken($bearer);
        }

        return $req->get($url);
    }

    /**
     * @return array{ok: false, provider: string, count: int, models: array<never>, catalog: array<string, mixed>, message: string}
     */
    private function failVerify(string $provider, string $message): array
    {
        return [
            'ok' => false,
            'provider' => $provider,
            'count' => 0,
            'models' => [],
            'catalog' => $this->catalog(),
            'message' => $message,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function readLiveProviderModelsCache(): array
    {
        $path = $this->liveProviderModelsPath();
        if (! File::exists($path)) {
            return [];
        }
        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $defaultModel = trim((string) config('kantor.agy_model', 'gemini-4-hydrogen-high'));
        if ($defaultModel === '' || strlen($defaultModel) < 4 || ctype_digit($defaultModel)) {
            $defaultModel = 'gemini-4-hydrogen-high';
        }

        $envMode = trim((string) env('KANTOR_PROVIDER_MODE', 'cli'));
        $defaultProviderMode = $envMode === 'api' ? 'api' : 'cli';

        $defaults = [
            'model' => $defaultModel,
            'model_label' => $this->resolveLabel($defaultModel, (string) config('kantor.agy_model_label', '')),
            'last_cli_model' => $defaultModel,
            'fallback_model' => 'gemini-4-neon-high',
            'fallback_model_label' => $this->resolveLabel('gemini-4-neon-high'),
            'mode' => (string) config('kantor.agy_mode', 'auto'),
            'provider_mode' => $defaultProviderMode,
            'active_api_provider' => 'deepseek',
            'custom_base_url' => (string) env('CUSTOM_AI_BASE_URL', ''),
            'api_keys_encrypted' => [],
            'providers_configured' => $this->buildConfiguredProvidersMap([]),
            'updated_at' => null,
        ];

        $path = $this->settingsPath();
        if (! File::exists($path)) {
            return $defaults;
        }

        $decoded = json_decode((string) File::get($path), true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        $model = trim((string) ($decoded['model'] ?? $defaults['model']));
        if ($model === '' || strlen($model) < 4 || ctype_digit($model)) {
            $model = $defaults['model'];
        }

        $fallbackModel = trim((string) ($decoded['fallback_model'] ?? $defaults['fallback_model']));
        if ($fallbackModel === '' || strlen($fallbackModel) < 4 || ctype_digit($fallbackModel)) {
            $fallbackModel = 'gemini-4-neon-high';
        }

        $mode = trim((string) ($decoded['mode'] ?? $defaults['mode']));
        if (! in_array($mode, ['auto', 'accept-edits', 'plan'], true)) {
            $mode = 'auto';
        }

        $providerMode = trim((string) ($decoded['provider_mode'] ?? $defaults['provider_mode']));
        if (! in_array($providerMode, ['cli', 'api'], true)) {
            $providerMode = 'cli';
        }

        $activeApiProvider = trim((string) ($decoded['active_api_provider'] ?? 'deepseek'));
        if (! in_array($activeApiProvider, ['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'], true)) {
            $activeApiProvider = 'deepseek';
        }

        $encMap = is_array($decoded['api_keys_encrypted'] ?? null) ? $decoded['api_keys_encrypted'] : [];

        return [
            'model' => $model,
            'model_label' => $this->resolveLabel($model, (string) ($decoded['model_label'] ?? '')),
            'last_cli_model' => trim((string) ($decoded['last_cli_model'] ?? '')) ?: $defaults['last_cli_model'],
            'fallback_model' => $fallbackModel,
            'fallback_model_label' => $this->resolveLabel($fallbackModel),
            'mode' => $mode,
            'provider_mode' => $providerMode,
            'active_api_provider' => $activeApiProvider,
            'custom_base_url' => trim((string) ($decoded['custom_base_url'] ?? $defaults['custom_base_url'])),
            'api_keys_encrypted' => $encMap,
            'providers_configured' => $this->buildConfiguredProvidersMap($encMap),
            'updated_at' => is_string($decoded['updated_at'] ?? null) ? $decoded['updated_at'] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $encMap
     * @return array<string, bool>
     */
    private function buildConfiguredProvidersMap(array $encMap): array
    {
        $providers = ['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'];
        $status = [];
        foreach ($providers as $prov) {
            $status[$prov] = $this->decryptKeyFromMap($prov, $encMap) !== '';
        }

        return $status;
    }

    /**
     * @param  array<string, mixed>  $encMap
     */
    private function decryptKeyFromMap(string $provider, array $encMap): string
    {
        $cipher = trim((string) ($encMap[$provider] ?? ''));
        if ($cipher !== '') {
            try {
                $plain = trim(Crypt::decryptString($cipher));
                if ($plain !== '') {
                    return $plain;
                }
            } catch (\Throwable) {
                // Ignore key rotation mismatch and fall back to env
            }
        }

        return match ($provider) {
            'gemini' => trim((string) env('GEMINI_API_KEY', env('GOOGLE_API_KEY', ''))),
            'anthropic' => trim((string) env('ANTHROPIC_API_KEY', '')),
            'openai' => trim((string) env('OPENAI_API_KEY', '')),
            'openrouter' => trim((string) env('OPENROUTER_API_KEY', '')),
            'deepseek' => trim((string) env('DEEPSEEK_API_KEY', '')),
            'custom' => trim((string) env('CUSTOM_AI_API_KEY', '')),
            default => '',
        };
    }

    /**
     * Read raw decoded JSON from `ai-settings.json` without triggering catalog/label resolution.
     *
     * @return array<string, mixed>
     */
    private function readRawSettingsMap(): array
    {
        $path = $this->settingsPath();
        if (! File::exists($path)) {
            return [];
        }
        $decoded = json_decode((string) File::get($path), true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, bool>
     */
    public function configuredProvidersMap(): array
    {
        $decoded = $this->readRawSettingsMap();
        $encMap = is_array($decoded['api_keys_encrypted'] ?? null) ? $decoded['api_keys_encrypted'] : [];

        return $this->buildConfiguredProvidersMap($encMap);
    }

    public function getDecryptedApiKey(string $provider): string
    {
        $decoded = $this->readRawSettingsMap();
        $encMap = is_array($decoded['api_keys_encrypted'] ?? null) ? $decoded['api_keys_encrypted'] : [];

        return $this->decryptKeyFromMap($provider, $encMap);
    }

    /**
     * Resolve direct API provider credentials ONLY when `provider_mode === 'api'`
     * for the single explicitly selected `active_api_provider` (zero cross-provider or CLI collision!).
     *
     * @return ?array{provider: string, api_key: string, base_url: string, model: string, label: string}
     */
    public function resolveApiProviderConfig(?string $preferredModelId = null): ?array
    {
        $settings = $this->get();
        if (($settings['provider_mode'] ?? 'cli') !== 'api') {
            return null;
        }

        $provider = (string) ($settings['active_api_provider'] ?? 'deepseek');
        $key = $this->getDecryptedApiKey($provider);
        if ($key === '') {
            return null;
        }

        $model = trim((string) ($preferredModelId ?: $settings['model']));
        if ($model === '' || strlen($model) < 4 || ctype_digit($model)) {
            return null;
        }

        $customUrl = rtrim((string) ($settings['custom_base_url'] ?? ''), '/');

        return match ($provider) {
            'gemini' => [
                'provider' => 'gemini',
                'api_key' => $key,
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
                'model' => preg_replace('/^models\//', '', $model) ?: $model,
                'label' => 'Google Gemini API',
            ],
            'anthropic' => [
                'provider' => 'anthropic',
                'api_key' => $key,
                'base_url' => 'https://api.anthropic.com',
                'model' => $model,
                'label' => 'Anthropic Claude API',
            ],
            'openai' => [
                'provider' => 'openai',
                'api_key' => $key,
                'base_url' => 'https://api.openai.com/v1',
                'model' => $model,
                'label' => 'OpenAI API',
            ],
            'openrouter' => [
                'provider' => 'openrouter',
                'api_key' => $key,
                'base_url' => 'https://openrouter.ai/api/v1',
                'model' => str_starts_with($model, 'openrouter/') ? substr($model, strlen('openrouter/')) : $model,
                'label' => 'OpenRouter API',
            ],
            'deepseek' => [
                'provider' => 'deepseek',
                'api_key' => $key,
                'base_url' => 'https://api.deepseek.com/v1',
                'model' => $model,
                'label' => 'DeepSeek API',
            ],
            'custom' => $customUrl !== '' ? [
                'provider' => 'custom',
                'api_key' => $key,
                'base_url' => $customUrl,
                'model' => $model,
                'label' => 'Custom AI Endpoint',
            ] : null,
            default => null,
        };
    }

    public function activeModel(): string
    {
        return $this->get()['model'];
    }

    public function activeModelLabel(): string
    {
        return $this->get()['model_label'];
    }

    public function fallbackModel(): string
    {
        return $this->get()['fallback_model'];
    }

    public function activeMode(): string
    {
        return $this->get()['mode'];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function save(array $input): array
    {
        $path = $this->settingsPath();
        File::ensureDirectoryExists(dirname($path), 0755, true);
        $lockHandle = @fopen($path.'.lock', 'c+');
        if (is_resource($lockHandle)) {
            @flock($lockHandle, LOCK_EX);
        }

        try {
            $current = $this->get();
            $model = trim((string) ($input['model'] ?? $current['model']));
            if ($model === '' || strlen($model) < 4 || ctype_digit($model)) {
                $model = $current['model'];
            }

            $fallbackModel = trim((string) ($input['fallback_model'] ?? $current['fallback_model']));
            if ($fallbackModel === '' || strlen($fallbackModel) < 4 || ctype_digit($fallbackModel)) {
                $fallbackModel = 'gemini-4-neon-high';
            }

            $mode = trim((string) ($input['mode'] ?? $current['mode']));
            if (! in_array($mode, ['auto', 'accept-edits', 'plan'], true)) {
                $mode = $current['mode'];
            }

            $providerMode = trim((string) ($input['provider_mode'] ?? ($current['provider_mode'] ?? 'cli')));
            if (! in_array($providerMode, ['cli', 'api'], true)) {
                $providerMode = 'cli';
            }

            $activeApiProvider = trim((string) ($input['active_api_provider'] ?? ($current['active_api_provider'] ?? 'deepseek')));
            if (! in_array($activeApiProvider, ['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'], true)) {
                $activeApiProvider = 'deepseek';
            }

            $customBaseUrl = array_key_exists('custom_base_url', $input)
                ? trim((string) ($input['custom_base_url'] ?? ''))
                : (string) ($current['custom_base_url'] ?? '');

            $encMap = is_array($current['api_keys_encrypted'] ?? null) ? $current['api_keys_encrypted'] : [];
            if (is_array($input['api_keys'] ?? null)) {
                foreach (['gemini', 'anthropic', 'openai', 'openrouter', 'deepseek', 'custom'] as $prov) {
                    if (! array_key_exists($prov, $input['api_keys'])) {
                        continue;
                    }
                    $rawKey = trim((string) ($input['api_keys'][$prov] ?? ''));
                    if ($rawKey === '__CLEAR__') {
                        unset($encMap[$prov]);
                        $cache = $this->readLiveProviderModelsCache();
                        if (isset($cache[$prov])) {
                            unset($cache[$prov]);
                            File::put($this->liveProviderModelsPath(), json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                        }
                    } elseif ($rawKey !== '') {
                        $encMap[$prov] = Crypt::encryptString($rawKey);
                    }
                }
            }

            $customLabel = trim((string) ($input['model_label'] ?? ''));
            $cliCatalog = $this->cliCatalog();
            $lastCliModel = trim((string) ($current['last_cli_model'] ?? ''));
            if ($lastCliModel === '' || ! isset($cliCatalog[$lastCliModel])) {
                $lastCliModel = 'gemini-4-hydrogen-high';
            }
            if ($providerMode === 'cli' && isset($cliCatalog[$model])) {
                $lastCliModel = $model;
            }

            $payload = [
                'model' => $model,
                'model_label' => $this->resolveLabel($model, $customLabel),
                'last_cli_model' => $lastCliModel,
                'fallback_model' => $fallbackModel,
                'fallback_model_label' => $this->resolveLabel($fallbackModel),
                'mode' => $mode,
                'provider_mode' => $providerMode,
                'active_api_provider' => $activeApiProvider,
                'custom_base_url' => $customBaseUrl,
                'api_keys_encrypted' => $encMap,
                'updated_at' => now()->toIso8601String(),
            ];

            File::put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), true);

            $payload['providers_configured'] = $this->buildConfiguredProvidersMap($encMap);

            return $payload;
        } finally {
            if (is_resource($lockHandle)) {
                @flock($lockHandle, LOCK_UN);
                @fclose($lockHandle);
            }
        }
    }

    public function resolveLabel(string $modelId, string $preferredLabel = ''): string
    {
        $catalog = $this->catalog();
        if (isset($catalog[$modelId])) {
            return $catalog[$modelId]['label'];
        }

        $defaults = $this->defaultCatalog();
        if (isset($defaults[$modelId])) {
            return $defaults[$modelId]['label'];
        }

        if (trim($preferredLabel) !== '') {
            return trim($preferredLabel);
        }

        return ucwords(str_replace(['-', '_'], ' ', $modelId));
    }

    public function settingsPath(): string
    {
        if (app()->runningUnitTests()) {
            return storage_path('framework/testing/kantor-ai-settings.json');
        }

        return storage_path(self::SETTINGS_RELATIVE_PATH);
    }

    public function liveCatalogPath(): string
    {
        if (app()->runningUnitTests()) {
            return storage_path('framework/testing/kantor-live-models.json');
        }

        return storage_path(self::LIVE_CATALOG_RELATIVE_PATH);
    }

    public function liveProviderModelsPath(): string
    {
        if (app()->runningUnitTests()) {
            return storage_path('framework/testing/kantor-live-provider-models.json');
        }

        return storage_path(self::LIVE_PROVIDER_MODELS_RELATIVE_PATH);
    }

    private function inferGroup(string $modelId): string
    {
        if (str_contains($modelId, 'orchestrator')) {
            return 'Orchestrator';
        }
        if (str_starts_with($modelId, 'claude-')) {
            return 'Anthropic Claude';
        }

        return 'Gemini 4 (Utama)';
    }
}
