<?php

namespace App\Services;

use App\Models\AiAccount;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Centralized Model Context Protocol (MCP) Server Hub for Kantorku AI.
 * Stores MCP server definitions once and automatically syncs `.gemini/config/mcp_config.json`
 * across every Google CLI account in the Account Pool.
 */
class McpServerService
{
    private const SETTINGS_RELATIVE_PATH = 'kantor-ai/mcp-servers.json';

    /**
     * Built-in 1-click presets that buyers/developers can enable immediately.
     *
     * @return array<string, array<string, mixed>>
     */
    public function presets(): array
    {
        return [
            'context7' => [
                'name' => 'context7',
                'label' => 'Context7 Docs (Dokumentasi Library & Framework Terbaru)',
                'description' => 'Mengambil dokumentasi resmi & contoh kode terbaru (Laravel, Next.js, Flutter, Three.js, Tailwind) agar AI bebas halusinasi API usang.',
                'type' => 'stdio',
                'command' => 'npx',
                'args' => ['-y', '@upstash/context7-mcp'],
                'url' => '',
                'env' => [],
                'headers' => [],
            ],
            'sequential-thinking' => [
                'name' => 'sequential-thinking',
                'label' => 'Sequential Thinking (Penalaran Arsitektur Bertahap)',
                'description' => 'Membantu agen memecah arsitektur kompleks, debugging multi-file, dan perencanaan sistem secara sistematis.',
                'type' => 'stdio',
                'command' => 'npx',
                'args' => ['-y', '@modelcontextprotocol/server-sequential-thinking'],
                'url' => '',
                'env' => [],
                'headers' => [],
            ],
            'memory' => [
                'name' => 'memory',
                'label' => 'Knowledge Graph Memory (Memori Konteks Lintas Sesi)',
                'description' => 'Menyimpan entitas & keputusan penting dalam grafik pengetahuan lokal.',
                'type' => 'stdio',
                'command' => 'npx',
                'args' => ['-y', '@modelcontextprotocol/server-memory'],
                'url' => '',
                'env' => [],
                'headers' => [],
            ],
            'playwright' => [
                'name' => 'playwright',
                'label' => 'Playwright Browser Automation MCP',
                'description' => 'Otomasi inspeksi DOM, interaksi klik nyata, & pengujian browser headless untuk QA/Frontend.',
                'type' => 'stdio',
                'command' => 'npx',
                'args' => ['-y', '@playwright/mcp@latest', '--headless'],
                'url' => '',
                'env' => [],
                'headers' => [],
            ],
            'firebase' => [
                'name' => 'firebase',
                'label' => 'Firebase Official MCP Server',
                'description' => 'Manajemen proyek Firebase, Firestore rules, Auth, & Hosting langsung lewat MCP.',
                'type' => 'stdio',
                'command' => 'npx',
                'args' => ['-y', 'firebase-tools@latest', 'experimental:mcp'],
                'url' => '',
                'env' => [],
                'headers' => [],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $raw = $this->readRaw();
        $servers = $raw['servers'] ?? [];
        if (! is_array($servers)) {
            return [];
        }

        return array_values(array_map(fn (array $item): array => $this->normalizeServer($item), $servers));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allForUi(): array
    {
        return array_map(function (array $srv): array {
            $maskedEnv = [];
            foreach (($srv['env'] ?? []) as $k => $v) {
                $val = (string) $v;
                $maskedEnv[$k] = strlen($val) > 8
                    ? substr($val, 0, 4).'••••'.substr($val, -3)
                    : ($val !== '' ? '••••••' : '');
            }
            $maskedHeaders = [];
            foreach (($srv['headers'] ?? []) as $k => $v) {
                $val = (string) $v;
                $maskedHeaders[$k] = strlen($val) > 10
                    ? substr($val, 0, 6).'••••'.substr($val, -3)
                    : ($val !== '' ? '••••••' : '');
            }

            return [
                'name' => $srv['name'],
                'label' => $srv['label'] ?: $srv['name'],
                'description' => $srv['description'] ?? '',
                'type' => $srv['type'],
                'command' => $srv['command'] ?? '',
                'args' => $srv['args'] ?? [],
                'url' => $srv['url'] ?? '',
                'enabled' => (bool) ($srv['enabled'] ?? true),
                'env_masked' => $maskedEnv,
                'headers_masked' => $maskedHeaders,
            ];
        }, $this->all());
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<int, array<string, mixed>>
     */
    public function upsert(array $input): array
    {
        $presetKey = trim((string) ($input['preset'] ?? ''));
        $presets = $this->presets();
        if ($presetKey !== '' && isset($presets[$presetKey])) {
            $base = $presets[$presetKey];
            $base['enabled'] = array_key_exists('enabled', $input) ? (bool) $input['enabled'] : true;
            if (! empty($input['env']) && is_array($input['env'])) {
                $base['env'] = array_merge($base['env'], $input['env']);
            }
            $normalized = $this->normalizeServer($base);
        } else {
            $normalized = $this->normalizeServer($input);
        }

        if ($normalized['name'] === '') {
            throw new \InvalidArgumentException('Nama MCP server wajib diisi (huruf kecil, angka, tanda hubung).');
        }
        if ($normalized['type'] === 'http' && $normalized['url'] === '') {
            throw new \InvalidArgumentException('URL endpoint HTTP/SSE MCP wajib diisi untuk tipe HTTP.');
        }
        if ($normalized['type'] === 'stdio' && $normalized['command'] === '') {
            throw new \InvalidArgumentException('Command executable (mis. npx / uvx / node) wajib diisi untuk tipe stdio.');
        }

        $servers = $this->all();
        $replaced = false;
        foreach ($servers as $idx => $existing) {
            if ($existing['name'] === $normalized['name']) {
                // Preserve existing secrets if not re-supplied
                if ($normalized['env'] === [] && ! empty($existing['env'])) {
                    $normalized['env'] = $existing['env'];
                }
                if ($normalized['headers'] === [] && ! empty($existing['headers'])) {
                    $normalized['headers'] = $existing['headers'];
                }
                $servers[$idx] = $normalized;
                $replaced = true;
                break;
            }
        }
        if (! $replaced) {
            $servers[] = $normalized;
        }

        $this->writeRaw(['servers' => array_values($servers)]);
        $this->syncAllAccounts();

        return $this->allForUi();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function setEnabled(string $name, bool $enabled): array
    {
        $cleanName = $this->sanitizeName($name);
        $servers = $this->all();
        foreach ($servers as $idx => $srv) {
            if ($srv['name'] === $cleanName) {
                $servers[$idx]['enabled'] = $enabled;
            }
        }

        $this->writeRaw(['servers' => array_values($servers)]);
        $this->syncAllAccounts();

        return $this->allForUi();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function remove(string $name): array
    {
        $cleanName = $this->sanitizeName($name);
        $servers = array_values(array_filter(
            $this->all(),
            fn (array $srv): bool => $srv['name'] !== $cleanName
        ));

        $this->writeRaw(['servers' => $servers]);
        $this->syncAllAccounts();

        return $this->allForUi();
    }

    /**
     * Sync active MCP servers into a specific Google CLI account's `.gemini/config/mcp_config.json`.
     */
    public function syncAccount(AiAccount $account): void
    {
        if (trim((string) $account->home_dir) === '') {
            return;
        }

        $configDir = rtrim($account->home_dir, '/').'/.gemini/config';
        File::ensureDirectoryExists($configDir, 0755, true);
        $mcpPath = "{$configDir}/mcp_config.json";

        $mcpServersMap = [];
        foreach ($this->all() as $srv) {
            if (! ($srv['enabled'] ?? true)) {
                continue;
            }
            if ($srv['type'] === 'http') {
                $entry = [
                    'serverUrl' => $srv['url'],
                ];
                if (! empty($srv['headers'])) {
                    $entry['headers'] = $srv['headers'];
                }
            } else {
                $entry = [
                    'command' => $srv['command'],
                    'args' => array_values($srv['args'] ?? []),
                ];
                if (! empty($srv['env'])) {
                    $entry['env'] = $srv['env'];
                }
            }
            $mcpServersMap[$srv['name']] = $entry;
        }

        $payload = ['mcpServers' => (object) $mcpServersMap];
        File::put($mcpPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function syncAllAccounts(): int
    {
        if (app()->environment('testing') || app()->runningUnitTests()) {
            return 0;
        }

        $count = 0;
        foreach (AiAccount::query()->get() as $account) {
            $this->syncAccount($account);
            $count++;
        }

        return $count;
    }

    /**
     * Build a prompt summary of active MCP servers so agents know what MCP tools they have available.
     */
    public function activePromptHint(): ?string
    {
        $enabled = array_values(array_filter($this->all(), fn (array $s): bool => (bool) ($s['enabled'] ?? true)));
        if ($enabled === []) {
            return null;
        }

        $lines = array_map(
            fn (array $s): string => "- `{$s['name']}` ({$s['label']}): ".($s['description'] ?: ($s['type'] === 'http' ? $s['url'] : $s['command'])),
            $enabled
        );

        return "## MCP SERVERS AKTIF (TERSEDIA VIA `call_mcp_tool` / `list_resources`)\n".implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function normalizeServer(array $item): array
    {
        $name = $this->sanitizeName((string) ($item['name'] ?? ''));
        $type = strtolower(trim((string) ($item['type'] ?? ''))) === 'http' ? 'http' : 'stdio';
        $url = trim((string) ($item['url'] ?? ''));
        if ($url !== '' && preg_match('#^https?://#i', $url)) {
            $type = 'http';
        }

        $rawArgs = $item['args'] ?? [];
        if (is_string($rawArgs)) {
            $rawArgs = preg_split('/\s+/', trim($rawArgs)) ?: [];
        }
        $args = array_values(array_filter(array_map(fn ($v): string => trim((string) $v), is_array($rawArgs) ? $rawArgs : []), fn (string $v): bool => $v !== ''));

        $env = $this->parseKeyValueMap($item['env'] ?? []);
        $headers = $this->parseKeyValueMap($item['headers'] ?? []);

        return [
            'name' => $name,
            'label' => trim((string) ($item['label'] ?? '')) ?: $name,
            'description' => Str::limit(trim((string) ($item['description'] ?? '')), 200, ''),
            'type' => $type,
            'command' => trim((string) ($item['command'] ?? '')),
            'args' => $args,
            'url' => $url,
            'env' => $env,
            'headers' => $headers,
            'enabled' => array_key_exists('enabled', $item) ? (bool) $item['enabled'] : true,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function parseKeyValueMap(mixed $raw): array
    {
        $out = [];
        if (is_string($raw)) {
            foreach (preg_split('/\r?\n/', trim($raw)) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $sep = strpos($line, '=') !== false ? '=' : (strpos($line, ':') !== false ? ':' : null);
                if ($sep === null) {
                    continue;
                }
                [$k, $v] = explode($sep, $line, 2);
                $k = trim($k);
                $v = trim($v);
                if ($k !== '' && $v !== '') {
                    $out[$k] = $v;
                }
            }

            return $out;
        }

        if (is_array($raw)) {
            foreach ($raw as $k => $v) {
                $key = trim((string) $k);
                $val = trim((string) $v);
                if ($key !== '' && $val !== '') {
                    $out[$key] = $val;
                }
            }
        }

        return $out;
    }

    private function sanitizeName(string $raw): string
    {
        $slug = strtolower(trim($raw));
        $slug = preg_replace('/[^a-z0-9_-]+/', '-', $slug) ?? '';

        return trim(substr($slug, 0, 40), '-_');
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function writeRaw(array $data): void
    {
        $path = $this->settingsPath();
        File::ensureDirectoryExists(dirname($path), 0755, true);
        File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function settingsPath(): string
    {
        if (app()->environment('testing') || app()->runningUnitTests()) {
            return storage_path('framework/testing/mcp-servers.json');
        }

        return storage_path(self::SETTINGS_RELATIVE_PATH);
    }
}
