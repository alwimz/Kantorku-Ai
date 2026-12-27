<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Cross-platform Dependency & Environment Health Checker (macOS, Windows, Linux).
 * Gives buyers and admins an instant 1-click readiness report inside Setup Akun.
 */
class SystemHealthService
{
    /**
     * @return array{ok: bool, os: string, os_family: string, ready_count: int, total_count: int, summary: string, checks: array<int, array<string, mixed>>}
     */
    public function inspect(): array
    {
        $osFamily = PHP_OS_FAMILY;
        $osLabel = match ($osFamily) {
            'Darwin' => 'macOS',
            'Windows' => 'Windows',
            default => 'Linux',
        };

        $checks = [];

        // 1. PHP Runtime
        $phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
        $checks[] = [
            'key' => 'php',
            'label' => 'PHP Runtime',
            'ok' => $phpOk,
            'required' => true,
            'detail' => 'PHP '.PHP_VERSION,
            'install_hint' => $this->installHint($osFamily, 'php'),
        ];

        // 2. Node.js (Frontend, Remotion, QA Audit)
        $nodeVer = $this->probeVersion(['node', '-v']);
        $checks[] = [
            'key' => 'node',
            'label' => 'Node.js (Vite & Remotion)',
            'ok' => $nodeVer !== null,
            'required' => true,
            'detail' => $nodeVer ?: 'Tidak ditemukan di PATH',
            'install_hint' => $this->installHint($osFamily, 'node'),
        ];

        // 3. Python 3 & Studio Venv
        $toolsDir = storage_path('kantor-ai/tools');
        $venvPy = $osFamily === 'Windows'
            ? "{$toolsDir}\\venv\\Scripts\\python.exe"
            : "{$toolsDir}/venv/bin/python";
        $pyBin = is_file($venvPy) ? $venvPy : ($osFamily === 'Windows' ? 'python' : 'python3');
        $pyVer = $this->probeVersion([$pyBin, '--version']);
        $checks[] = [
            'key' => 'python',
            'label' => 'Python 3 (Audio TTS & Video Tools)',
            'ok' => $pyVer !== null,
            'required' => true,
            'detail' => $pyVer ? ($pyVer.(is_file($venvPy) ? ' (venv siap)' : ' (sistem)')) : 'Tidak ditemukan',
            'install_hint' => $this->installHint($osFamily, 'python'),
        ];

        // 4. FFmpeg (Audio & Video Rendering)
        $ffmpegBin = $this->findBinary('ffmpeg');
        $ffmpegVer = $ffmpegBin ? $this->probeVersion([$ffmpegBin, '-version']) : null;
        $checks[] = [
            'key' => 'ffmpeg',
            'label' => 'FFmpeg (Render Video & Audio)',
            'ok' => $ffmpegVer !== null,
            'required' => true,
            'detail' => $ffmpegVer ? strtok($ffmpegVer, "\n") : 'Belum terpasang',
            'install_hint' => $this->installHint($osFamily, 'ffmpeg'),
        ];

        // 5. Chrome / Chromium (Remotion & QA UI Audit)
        $chromePath = $this->detectChromeBinary($osFamily);
        $checks[] = [
            'key' => 'chrome',
            'label' => 'Google Chrome / Chromium',
            'ok' => $chromePath !== null,
            'required' => false,
            'detail' => $chromePath ? basename($chromePath) : 'Opsional — disarankan untuk Render Video & Audit UI',
            'install_hint' => $this->installHint($osFamily, 'chrome'),
        ];

        // 6. AI Engine (agy CLI or Direct API Key Mode)
        $agyPath = app(AgyRunnerService::class)->detectAgyBinary();
        $aiSettings = app(AiModelSettingsService::class)->get();
        $configuredProviders = array_filter((array) ($aiSettings['providers_configured'] ?? []));
        $isApiModeReady = (($aiSettings['provider_mode'] ?? 'cli') === 'api' || ($aiSettings['engine_mode'] ?? '') === 'api_key')
            && ($configuredProviders !== [] || ! empty($aiSettings['has_any_api_key']));
        $engineOk = $agyPath !== null || $isApiModeReady || $configuredProviders !== [];
        $checks[] = [
            'key' => 'ai_engine',
            'label' => 'Engine AI (Google CLI / API Key)',
            'ok' => $engineOk,
            'required' => true,
            'detail' => $isApiModeReady
                ? 'Mode API Key Universal aktif'
                : ($agyPath ? 'agy CLI terdeteksi' : 'agy CLI belum terpasang — bisa pakai mode API Key langsung'),
            'install_hint' => 'Aktifkan mode API Key Universal di Setup Akun, atau pasang Antigravity CLI (agy).',
        ];

        // 7. Database & Writable Storage
        $dbOk = true;
        $dbDetail = (string) config('database.default', 'sqlite');
        try {
            DB::select('SELECT 1');
        } catch (\Throwable $e) {
            $dbOk = false;
            $dbDetail = 'Error DB: '.$e->getMessage();
        }
        $storageDir = storage_path('kantor-ai');
        if (! File::isDirectory($storageDir)) {
            @File::makeDirectory($storageDir, 0755, true);
        }
        $storageWritable = is_writable($storageDir);
        $checks[] = [
            'key' => 'storage_db',
            'label' => 'Database & Folder Storage',
            'ok' => $dbOk && $storageWritable,
            'required' => true,
            'detail' => ($dbOk ? "DB ({$dbDetail}) aktif" : $dbDetail).' • '.($storageWritable ? 'Storage writable' : 'Storage read-only'),
            'install_hint' => 'Pastikan folder storage/ memiliki izin tulis (chmod -R 775 storage) dan jalankan php artisan migrate.',
        ];

        $readyCount = collect($checks)->where('ok', true)->count();
        $totalCount = count($checks);
        $requiredFailed = collect($checks)->where('required', true)->where('ok', false)->count();

        return [
            'ok' => $requiredFailed === 0,
            'os' => $osLabel,
            'os_family' => $osFamily,
            'ready_count' => $readyCount,
            'total_count' => $totalCount,
            'summary' => $requiredFailed === 0
                ? "PC {$osLabel} siap 100% ({$readyCount}/{$totalCount} komponen aktif)."
                : "Ada {$requiredFailed} komponen wajib yang belum siap di {$osLabel}.",
            'checks' => $checks,
        ];
    }

    private function findBinary(string $name): ?string
    {
        $envKey = strtoupper($name).'_PATH';
        $fromEnv = trim((string) getenv($envKey));
        if ($fromEnv !== '' && is_file($fromEnv)) {
            return $fromEnv;
        }

        $localAppData = rtrim((string) (getenv('LOCALAPPDATA') ?: ''), '\\/');
        $userProfile = rtrim((string) (getenv('USERPROFILE') ?: getenv('HOME') ?: ''), '\\/');

        $candidates = [];
        if (PHP_OS_FAMILY === 'Windows') {
            $candidates = [
                "C:\\ffmpeg\\bin\\{$name}.exe",
                "C:\\Program Files\\ffmpeg\\bin\\{$name}.exe",
            ];
            if ($localAppData !== '') {
                $candidates[] = "{$localAppData}\\Microsoft\\WinGet\\Links\\{$name}.exe";
                $packagesDir = "{$localAppData}\\Microsoft\\WinGet\\Packages";
                if (is_dir($packagesDir)) {
                    foreach (glob("{$packagesDir}\\*\\*\\bin\\{$name}.exe") ?: [] as $match) {
                        $candidates[] = $match;
                    }
                    foreach (glob("{$packagesDir}\\*\\bin\\{$name}.exe") ?: [] as $match) {
                        $candidates[] = $match;
                    }
                }
            }
            if ($userProfile !== '') {
                $candidates[] = "{$userProfile}\\scoop\\shims\\{$name}.exe";
                $candidates[] = "{$userProfile}\\AppData\\Local\\Microsoft\\WinGet\\Links\\{$name}.exe";
            }
            $candidates[] = "C:\\ProgramData\\chocolatey\\bin\\{$name}.exe";
        } else {
            $candidates = ["/opt/homebrew/bin/{$name}", "/usr/local/bin/{$name}", "/usr/bin/{$name}"];
        }

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $locator = PHP_OS_FAMILY === 'Windows' ? ['where', $name] : ['which', $name];
        try {
            $proc = new Process($locator);
            $proc->setTimeout(2);
            $proc->run();
            if ($proc->isSuccessful()) {
                $first = trim((string) strtok(trim($proc->getOutput()), "\r\n"));
                if ($first !== '' && is_file($first)) {
                    return $first;
                }
            }
        } catch (\Throwable) {
        }

        return null;
    }

    private function detectChromeBinary(string $osFamily): ?string
    {
        $fromEnv = trim((string) getenv('CHROME_PATH'));
        if ($fromEnv !== '' && is_file($fromEnv)) {
            return $fromEnv;
        }

        $candidates = match ($osFamily) {
            'Darwin' => [
                '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
                '/Applications/Brave Browser.app/Contents/MacOS/Brave Browser',
                '/Applications/Chromium.app/Contents/MacOS/Chromium',
            ],
            'Windows' => [
                'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
                (string) getenv('LOCALAPPDATA').'\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            ],
            default => [
                '/usr/bin/google-chrome-stable',
                '/usr/bin/google-chrome',
                '/usr/bin/chromium-browser',
                '/usr/bin/chromium',
            ],
        };

        foreach ($candidates as $c) {
            if ($c !== '' && is_file($c)) {
                return $c;
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $cmd
     */
    private function probeVersion(array $cmd): ?string
    {
        try {
            $proc = new Process($cmd);
            $proc->setTimeout(PHP_OS_FAMILY === 'Windows' ? 8 : 3);
            $proc->run();
            if (! $proc->isSuccessful()) {
                return null;
            }
            $out = trim($proc->getOutput() ?: $proc->getErrorOutput());

            return $out !== '' ? trim((string) strtok($out, "\r\n")) : 'OK';
        } catch (\Throwable) {
            return null;
        }
    }

    private function installHint(string $osFamily, string $tool): string
    {
        return match ($osFamily) {
            'Darwin' => match ($tool) {
                'php' => 'brew install php',
                'node' => 'brew install node',
                'python' => 'brew install python3',
                'ffmpeg' => 'brew install ffmpeg',
                'chrome' => 'brew install --cask google-chrome',
                default => '',
            },
            'Windows' => match ($tool) {
                'php' => 'winget install PHP.PHP.8.3 (atau Laragon / Herd Windows)',
                'node' => 'winget install OpenJS.NodeJS.LTS',
                'python' => 'winget install Python.Python.3.12',
                'ffmpeg' => 'winget install Gyan.FFmpeg',
                'chrome' => 'winget install Google.Chrome',
                default => '',
            },
            default => match ($tool) {
                'php' => 'sudo apt install -y php8.3 php8.3-cli php8.3-sqlite3 php8.3-curl php8.3-mbstring php8.3-xml',
                'node' => 'curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs',
                'python' => 'sudo apt install -y python3 python3-venv python3-pip',
                'ffmpeg' => 'sudo apt install -y ffmpeg',
                'chrome' => 'sudo apt install -y chromium-browser',
                default => '',
            },
        };
    }
}
