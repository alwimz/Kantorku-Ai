<?php

namespace App\Services;

use App\Enums\AccountStatus;
use App\Models\AiAccount;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class AgyOAuthBridgeService
{
    public function __construct(
        public AgyRunnerService $runner,
        public AccountPoolService $accountPool,
    ) {}

    public function isOAuthConnected(AiAccount $account): bool
    {
        return $this->resolvedTokenPath($account) !== null;
    }

    /**
     * @return array<int, string>
     */
    public function tokenPaths(AiAccount $account): array
    {
        $cliDir = rtrim($account->home_dir, "\\/").DIRECTORY_SEPARATOR.'.gemini'.DIRECTORY_SEPARATOR.'antigravity-cli';

        return [
            $cliDir.DIRECTORY_SEPARATOR.'antigravity-oauth-token-unified',
            $cliDir.DIRECTORY_SEPARATOR.'antigravity-oauth-token',
        ];
    }

    public function resolvedTokenPath(AiAccount $account): ?string
    {
        foreach ($this->tokenPaths($account) as $path) {
            if (is_file($path) && (int) @filesize($path) > 0) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Start a background browser-friendly Google OAuth session for the account.
     *
     * @return array<string, mixed>
     */
    public function startSession(AiAccount $account, bool $forceRelogin = false): array
    {
        $this->accountPool->ensureAccountDirectories();

        if (! $forceRelogin && $this->isOAuthConnected($account)) {
            $this->syncEmailFromToken($account);
            if ($account->status === AccountStatus::AuthRequired) {
                $this->accountPool->resetAccount($account);
            }

            return [
                'ok' => true,
                'status' => 'connected',
                'oauth_connected' => true,
                'auth_url' => null,
                'email_label' => $account->email_label,
                'message' => "{$account->name} sudah terhubung dengan Google OAuth.",
            ];
        }

        if (config('kantor.driver') === 'mock') {
            $tokenPath = $this->tokenPath($account);
            File::ensureDirectoryExists(dirname($tokenPath), 0755, true);
            File::put($tokenPath, json_encode(['mock_oauth' => true, 'connected_at' => now()->toIso8601String()]));
            $this->accountPool->resetAccount($account);

            return [
                'ok' => true,
                'status' => 'connected',
                'oauth_connected' => true,
                'auth_url' => null,
                'email_label' => $account->email_label,
                'message' => "{$account->name} terhubung (mode mock).",
            ];
        }

        $binary = $this->runner->detectAgyBinary();
        if ($binary === null) {
            return [
                'ok' => false,
                'status' => 'error',
                'oauth_connected' => false,
                'auth_url' => null,
                'email_label' => $account->email_label,
                'message' => 'Binary `agy` belum terpasang di server. Jalankan installer Antigravity CLI terlebih dahulu.',
            ];
        }

        $this->cancelSession($account);

        if ($forceRelogin) {
            foreach ($this->tokenPaths($account) as $tp) {
                $backupPath = "{$tp}.bak";
                if (File::exists($tp) && (int) @filesize($tp) > 0) {
                    @rename($tp, $backupPath);
                }
            }
            File::ensureDirectoryExists(dirname($this->reloginMarkerPath($account)), 0755, true);
            File::put($this->reloginMarkerPath($account), (string) ($account->email_label ?? ''));
        }

        $sessionDir = storage_path('kantor-ai/oauth-sessions');
        File::ensureDirectoryExists($sessionDir, 0755, true);

        $sessionFile = $this->sessionFilePath($account);
        $codeFile = $this->codeFilePath($account);
        $bridgeScript = storage_path('kantor-ai/tools/agy_oauth_bridge.py');

        if (! File::exists($bridgeScript)) {
            return [
                'ok' => false,
                'status' => 'error',
                'oauth_connected' => false,
                'auth_url' => null,
                'message' => 'Script bridge OAuth tidak ditemukan.',
            ];
        }

        if (File::exists($codeFile)) {
            @unlink($codeFile);
        }

        $pythonBin = $this->detectPythonBinary();
        $normalizedHome = PHP_OS_FAMILY === 'Windows'
            ? rtrim(str_replace('/', '\\', $account->home_dir), '\\')
            : $account->home_dir;

        if (PHP_OS_FAMILY === 'Windows') {
            $logFile = preg_replace('/\.json$/i', '.log', $sessionFile) ?: ($sessionFile.'.log');
            @unlink($logFile);

            $spawnPy = 'import os, subprocess, sys; '
                .'cf = getattr(subprocess, "CREATE_NEW_PROCESS_GROUP", 0) | getattr(subprocess, "CREATE_NO_WINDOW", 0); '
                .'dn = open(os.devnull, "rb"); '
                .'lf = open(sys.argv[1], "ab"); '
                .'subprocess.Popen(sys.argv[2:], cwd=os.getcwd(), stdin=dn, stdout=lf, stderr=lf, creationflags=cf)';

            $launcher = new Process(
                [
                    $pythonBin,
                    '-c',
                    $spawnPy,
                    $logFile,
                    $pythonBin,
                    $bridgeScript,
                    '--home',
                    $normalizedHome,
                    '--session-file',
                    $sessionFile,
                    '--code-file',
                    $codeFile,
                    '--binary',
                    $binary,
                    '--timeout',
                    '300',
                ],
                base_path(),
                $this->bridgeEnv()
            );
            $launcher->setTimeout(10);
            $launcher->run();

            if (! $launcher->isSuccessful()) {
                $rawErr = $launcher->getErrorOutput() ?: $launcher->getOutput();
                $err = trim(str_replace("\0", '', $rawErr));

                return [
                    'ok' => false,
                    'status' => 'error',
                    'oauth_connected' => $this->isOAuthConnected($account),
                    'auth_url' => null,
                    'email_label' => $account->email_label,
                    'message' => 'Gagal menjalankan sesi login Python di Windows'
                        .($err !== '' ? ': '.mb_substr($err, 0, 220) : '. Pastikan Python 3 sudah terpasang.'),
                ];
            }
        } else {
            $cmd = sprintf(
                'nohup %s %s --home %s --session-file %s --code-file %s --binary %s --timeout 300 >/dev/null 2>&1 &',
                escapeshellarg($pythonBin),
                escapeshellarg($bridgeScript),
                escapeshellarg($normalizedHome),
                escapeshellarg($sessionFile),
                escapeshellarg($codeFile),
                escapeshellarg($binary),
            );

            $launcher = Process::fromShellCommandline($cmd, base_path(), $this->bridgeEnv());
            $launcher->setTimeout(10);
            $launcher->run();
        }

        // Wait up to 8 seconds for the bridge to extract the Google OAuth URL
        $deadline = microtime(true) + 8.0;
        $latest = [
            'ok' => true,
            'status' => 'starting',
            'oauth_connected' => false,
            'auth_url' => null,
            'message' => 'Menyiapkan tautan login Google...',
        ];

        while (microtime(true) < $deadline) {
            usleep(250_000);
            $state = $this->status($account);
            $latest = $state;

            if (in_array($state['status'], ['awaiting_auth', 'connected', 'error'], true)) {
                break;
            }
        }

        return $latest;
    }

    /**
     * Check live OAuth status for an account.
     *
     * @return array<string, mixed>
     */
    public function status(AiAccount $account): array
    {
        $connected = $this->isOAuthConnected($account);
        $sessionFile = $this->sessionFilePath($account);
        $session = File::exists($sessionFile) ? json_decode((string) File::get($sessionFile), true) : null;

        if ($connected) {
            $sessionStatus = is_array($session) ? (string) ($session['status'] ?? '') : '';
            if ($sessionStatus !== 'starting' && $sessionStatus !== 'awaiting_auth' && $sessionStatus !== 'verifying') {
                $this->finalizeConnectedAccount($account);

                return [
                    'ok' => true,
                    'status' => 'connected',
                    'oauth_connected' => true,
                    'auth_url' => null,
                    'email_label' => $account->email_label,
                    'message' => "{$account->name} sudah terhubung dengan Google OAuth!",
                ];
            }
        }

        if (! is_array($session)) {
            return [
                'ok' => true,
                'status' => $connected ? 'connected' : 'idle',
                'oauth_connected' => $connected,
                'auth_url' => null,
                'email_label' => $account->email_label,
                'message' => $connected ? "{$account->name} terhubung." : 'Belum ada sesi login aktif.',
            ];
        }

        $status = (string) ($session['status'] ?? 'idle');
        $pid = isset($session['pid']) ? (int) $session['pid'] : 0;

        if ($status === 'connected') {
            $this->finalizeConnectedAccount($account);

            return [
                'ok' => true,
                'status' => 'connected',
                'oauth_connected' => true,
                'auth_url' => null,
                'email_label' => $account->email_label,
                'message' => (string) ($session['message'] ?? 'Akun Google berhasil terhubung!'),
            ];
        }

        if (in_array($status, ['starting', 'awaiting_auth', 'verifying'], true) && $pid > 0 && ! $this->isProcessAlive($pid)) {
            if ($this->isOAuthConnected($account)) {
                $this->finalizeConnectedAccount($account);

                return [
                    'ok' => true,
                    'status' => 'connected',
                    'oauth_connected' => true,
                    'auth_url' => null,
                    'email_label' => $account->email_label,
                    'message' => "{$account->name} berhasil terhubung dengan Google OAuth!",
                ];
            }

            $this->restoreTokenBackupIfNeeded($account);
            $logFile = preg_replace('/\.json$/i', '.log', $sessionFile) ?: ($sessionFile.'.log');
            $logTail = is_file($logFile) ? trim((string) @file_get_contents($logFile)) : '';
            $diag = $logTail !== '' ? ' [PID '.$pid.' | '.mb_substr(preg_replace('/\s+/', ' ', $logTail), -260).']' : " [PID {$pid}]";

            return [
                'ok' => false,
                'status' => 'expired',
                'oauth_connected' => $this->isOAuthConnected($account),
                'auth_url' => null,
                'email_label' => $account->email_label,
                'message' => 'Sesi login sebelumnya sudah selesai/kedaluwarsa. Klik Login via Browser untuk memulai lagi.'.$diag,
            ];
        }

        $msg = (string) ($session['message'] ?? '');
        $detail = trim((string) ($session['detail'] ?? ''));
        if ($status === 'error' && $detail !== '' && ! str_contains($msg, $detail)) {
            $msg = rtrim($msg, '. ').'. Detail: '.mb_substr($detail, 0, 220);
        }

        return [
            'ok' => $status !== 'error',
            'status' => $status,
            'oauth_connected' => $connected,
            'auth_url' => is_string($session['auth_url'] ?? null) ? $session['auth_url'] : null,
            'email_label' => $account->email_label,
            'message' => $msg,
        ];
    }

    /**
     * Deliver a pasted Google OAuth authorization code (or callback URL) to the waiting bridge.
     *
     * @return array<string, mixed>
     */
    public function submitCode(AiAccount $account, string $code): array
    {
        $trimmed = trim($code);
        if ($trimmed === '') {
            return [
                'ok' => false,
                'status' => 'awaiting_auth',
                'oauth_connected' => $this->isOAuthConnected($account),
                'message' => 'Masukkan kode otorisasi dari halaman Google terlebih dahulu.',
            ];
        }

        if (config('kantor.driver') === 'mock') {
            $tokenPath = $this->tokenPath($account);
            File::ensureDirectoryExists(dirname($tokenPath), 0755, true);
            File::put($tokenPath, json_encode(['mock_oauth' => true, 'code_received' => true]));
            $this->accountPool->resetAccount($account);

            return [
                'ok' => true,
                'status' => 'connected',
                'oauth_connected' => true,
                'auth_url' => null,
                'message' => "{$account->name} berhasil terhubung!",
            ];
        }

        $current = $this->status($account);
        if ($current['status'] === 'connected') {
            return $current;
        }

        if (! in_array($current['status'], ['awaiting_auth', 'verifying', 'starting'], true)) {
            return [
                'ok' => false,
                'status' => 'expired',
                'oauth_connected' => false,
                'auth_url' => null,
                'message' => 'Sesi login belum aktif atau sudah kedaluwarsa. Klik Login via Browser terlebih dahulu.',
            ];
        }

        $codeFile = $this->codeFilePath($account);
        File::ensureDirectoryExists(dirname($codeFile), 0755, true);
        File::put($codeFile, $trimmed);

        $deadline = microtime(true) + 10.0;
        $latest = $current;
        while (microtime(true) < $deadline) {
            usleep(300_000);
            $latest = $this->status($account);
            if ($latest['status'] === 'connected' || $latest['status'] === 'error') {
                break;
            }
        }

        if ($latest['status'] === 'connected') {
            $this->finalizeConnectedAccount($account);
            $latest['email_label'] = $account->email_label;
        }

        return $latest;
    }

    public function cancelSession(AiAccount $account): void
    {
        $sessionFile = $this->sessionFilePath($account);
        if (File::exists($sessionFile)) {
            $decoded = json_decode((string) File::get($sessionFile), true);
            $pid = is_array($decoded) ? (int) ($decoded['pid'] ?? 0) : 0;
            if ($pid > 0 && $this->isProcessAlive($pid)) {
                if (PHP_OS_FAMILY === 'Windows') {
                    try {
                        $killer = new Process(['taskkill', '/PID', (string) $pid, '/T', '/F']);
                        $killer->setTimeout(3);
                        $killer->run();
                    } catch (\Throwable) {
                    }
                } elseif (function_exists('posix_kill')) {
                    @posix_kill($pid, 15);
                }
            }
            @unlink($sessionFile);
        }

        $codeFile = $this->codeFilePath($account);
        if (File::exists($codeFile)) {
            @unlink($codeFile);
        }

        $this->restoreTokenBackupIfNeeded($account);
    }

    public function syncEmailFromToken(AiAccount $account): ?string
    {
        $tokenPath = $this->resolvedTokenPath($account);
        if ($tokenPath === null) {
            return null;
        }

        $raw = (string) @file_get_contents($tokenPath);
        $decoded = json_decode(trim($raw), true);
        if (! is_array($decoded)) {
            return null;
        }

        $candidate = '';
        foreach (['id_token_email', 'email', 'user_email', 'account_email'] as $key) {
            $val = trim((string) ($decoded[$key] ?? ''));
            if ($val !== '' && filter_var($val, FILTER_VALIDATE_EMAIL) !== false) {
                $candidate = $val;
                break;
            }
        }

        if ($candidate !== '' && $candidate !== (string) $account->email_label) {
            $account->update(['email_label' => $candidate]);
        }

        return $candidate !== '' ? $candidate : null;
    }

    private function finalizeConnectedAccount(AiAccount $account): void
    {
        $oldEmail = (string) ($account->email_label ?? '');
        foreach ($this->tokenPaths($account) as $tp) {
            $backupPath = "{$tp}.bak";
            if (is_file($backupPath)) {
                @unlink($backupPath);
            }
        }

        $reloginMarker = $this->reloginMarkerPath($account);
        $hadReloginPending = is_file($reloginMarker);
        if ($hadReloginPending) {
            $oldEmail = trim((string) @file_get_contents($reloginMarker));
            @unlink($reloginMarker);
        }

        $newEmail = $this->syncEmailFromToken($account);
        $emailChanged = $newEmail !== null && $newEmail !== '' && $newEmail !== $oldEmail;

        if ($account->status === AccountStatus::AuthRequired || $hadReloginPending || $emailChanged) {
            $this->accountPool->resetAccount($account);
            if ($hadReloginPending || $emailChanged) {
                app(AccountQuotaService::class)->clearCachedSnapshot($account->id);
            }
        }
    }

    private function restoreTokenBackupIfNeeded(AiAccount $account): void
    {
        if (! $this->isOAuthConnected($account)) {
            foreach ($this->tokenPaths($account) as $tp) {
                $backupPath = "{$tp}.bak";
                if (is_file($backupPath) && (int) @filesize($backupPath) > 0) {
                    @rename($backupPath, $tp);
                }
            }
        }
        $reloginMarker = $this->reloginMarkerPath($account);
        if (is_file($reloginMarker)) {
            @unlink($reloginMarker);
        }
    }

    private function reloginMarkerPath(AiAccount $account): string
    {
        return storage_path("kantor-ai/oauth-sessions/acc-{$account->id}.relogin");
    }

    public function tokenPath(AiAccount $account): string
    {
        return $this->resolvedTokenPath($account)
            ?? rtrim($account->home_dir, "\\/").DIRECTORY_SEPARATOR.'.gemini'.DIRECTORY_SEPARATOR.'antigravity-cli'.DIRECTORY_SEPARATOR.'antigravity-oauth-token';
    }

    private function sessionFilePath(AiAccount $account): string
    {
        return storage_path("kantor-ai/oauth-sessions/acc-{$account->id}.json");
    }

    private function codeFilePath(AiAccount $account): string
    {
        return storage_path("kantor-ai/oauth-sessions/acc-{$account->id}.code");
    }

    public function isProcessAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return false;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            try {
                $proc = new Process(['tasklist', '/FI', "PID eq {$pid}", '/NH']);
                $proc->setTimeout(5);
                $proc->run();
                if ($proc->isSuccessful()) {
                    $out = trim($proc->getOutput());
                    if ($out === '' || preg_match('/^\s*INFO:/mi', $out) === 1) {
                        return false;
                    }

                    return preg_match('/\b'.preg_quote((string) $pid, '/').'\b/', $out) === 1;
                }
            } catch (\Throwable) {
            }

            // Fallback via Python OpenProcess if tasklist fails or is restricted
            try {
                $pyCheck = new Process([
                    $this->detectPythonBinary(),
                    '-c',
                    'import ctypes, sys; h = ctypes.windll.kernel32.OpenProcess(0x1000, False, int(sys.argv[1])); '
                    .'ok = bool(h); '
                    .'ctypes.windll.kernel32.CloseHandle(h) if h else None; '
                    .'sys.exit(0 if ok else 1)',
                    (string) $pid,
                ]);
                $pyCheck->setTimeout(3);
                $pyCheck->run();

                return $pyCheck->isSuccessful();
            } catch (\Throwable) {
                return false;
            }
        }

        if (function_exists('posix_kill')) {
            return @posix_kill($pid, 0);
        }

        $proc = new Process(['kill', '-0', (string) $pid]);
        $proc->run();

        return $proc->isSuccessful();
    }

    public function detectPythonBinary(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $venvPy = storage_path('kantor-ai\\tools\\venv\\Scripts\\python.exe');
            if (is_file($venvPy)) {
                return $venvPy;
            }

            $localAppData = rtrim((string) (getenv('LOCALAPPDATA') ?: ''), '\\/');
            if ($localAppData !== '') {
                foreach (glob("{$localAppData}\\Programs\\Python\\Python*\\python.exe") ?: [] as $match) {
                    if (is_file($match)) {
                        return $match;
                    }
                }
            }
            foreach (glob('C:\\Python*\\python.exe') ?: [] as $match) {
                if (is_file($match)) {
                    return $match;
                }
            }

            try {
                $where = new Process(['where', 'python']);
                $where->setTimeout(2);
                $where->run();
                if ($where->isSuccessful()) {
                    foreach (preg_split('/\r?\n/', trim($where->getOutput())) ?: [] as $line) {
                        $line = trim($line);
                        if ($line !== '' && is_file($line) && ! str_contains(strtolower($line), '\\windowsapps\\')) {
                            return $line;
                        }
                    }
                }
            } catch (\Throwable) {
            }

            return 'python';
        }

        $venvPy = storage_path('kantor-ai/tools/venv/bin/python');
        if (is_executable($venvPy)) {
            return $venvPy;
        }

        return is_executable('/usr/bin/python3') ? '/usr/bin/python3' : 'python3';
    }

    /**
     * @return array<string, string>
     */
    private function bridgeEnv(): array
    {
        $hostHome = rtrim((string) ($_SERVER['HOME'] ?? getenv('HOME') ?: getenv('USERPROFILE') ?: ''), '\\/');
        $localAppData = rtrim((string) (getenv('LOCALAPPDATA') ?: ''), '\\/');
        $currentPath = (string) (getenv('PATH') ?: (PHP_OS_FAMILY === 'Windows' ? '' : '/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin'));

        $pathParts = PHP_OS_FAMILY === 'Windows'
            ? array_filter([
                $localAppData !== '' ? "{$localAppData}\\agy\\bin" : null,
                $localAppData !== '' ? "{$localAppData}\\Microsoft\\WinGet\\Links" : null,
                $hostHome !== '' ? "{$hostHome}\\AppData\\Local\\agy\\bin" : null,
                $hostHome !== '' ? "{$hostHome}\\.local\\bin" : null,
                $currentPath,
            ])
            : array_filter([
                $hostHome !== '' ? "{$hostHome}/.local/bin" : null,
                '/opt/homebrew/bin',
                '/usr/local/bin',
                $currentPath,
            ]);

        $env = AgyRunnerService::windowsSystemEnv();
        $env['PATH'] = implode(PATH_SEPARATOR, array_unique($pathParts));
        $env['LANG'] = 'en_US.UTF-8';
        $env['LC_ALL'] = 'en_US.UTF-8';
        $env['AGY_CLI_FORCE_FILE_TOKEN_STORAGE'] = '1';

        return $env;
    }
}
