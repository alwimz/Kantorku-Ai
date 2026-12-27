<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Native Repliz Public API Auto-Post Service for Facebook Page, Instagram, YouTube, TikTok & Threads.
 * Supports uploading local videos/images directly from localhost via Repliz Storage API
 * and scheduling/publishing across multiple social accounts in one pass.
 */
class ReplizAutoPostService
{
    public const BASE_URL = 'https://api.repliz.com';

    /**
     * Fetch connected social media accounts (Facebook, Instagram, YouTube, TikTok, etc.) from Repliz.
     *
     * @return array{ok: bool, accounts: array<int, array<string, mixed>>, message: string}
     */
    public function fetchAccounts(string $accessKey, string $secretKey): array
    {
        $accessKey = trim($accessKey);
        $secretKey = trim($secretKey);
        if ($accessKey === '' || $secretKey === '') {
            return [
                'ok' => false,
                'accounts' => [],
                'message' => 'Masukkan Repliz Access Key dan Secret Key terlebih dahulu.',
            ];
        }

        try {
            $resp = $this->client($accessKey, $secretKey)->get(self::BASE_URL.'/public/account', [
                'page' => 1,
                'limit' => 50,
            ]);

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'accounts' => [],
                    'message' => 'Repliz API menolak autentikasi (HTTP '.$resp->status().'). Cek Access Key & Secret Key di Settings → Public API Repliz.',
                ];
            }

            $json = $resp->json();
            $rawDocs = is_array($json['docs'] ?? null)
                ? $json['docs']
                : (is_array($json['data'] ?? null) ? $json['data'] : (is_array($json) ? $json : []));

            $accounts = [];
            foreach ($rawDocs as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $id = (string) ($item['_id'] ?? $item['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                $type = strtolower((string) ($item['type'] ?? $item['platform'] ?? 'other'));
                $accounts[] = [
                    'id' => $id,
                    'name' => (string) ($item['name'] ?? $item['username'] ?? $id),
                    'username' => (string) ($item['username'] ?? ''),
                    'platform' => $type,
                    'is_connected' => (bool) ($item['isConnected'] ?? true),
                    'picture' => (string) ($item['picture'] ?? ''),
                ];
            }

            return [
                'ok' => true,
                'accounts' => $accounts,
                'message' => count($accounts) > 0
                    ? 'Berhasil memuat '.count($accounts).' akun sosmed dari Repliz (FB / IG / YouTube / TikTok).'
                    : 'Koneksi Repliz berhasil, tetapi belum ada akun sosmed (Facebook Page / IG / YouTube) yang dihubungkan di dashboard Repliz.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'accounts' => [],
                'message' => 'Gagal terhubung ke api.repliz.com: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Upload a local MP4 or PNG/JPG file directly to Repliz Storage API (works from localhost!).
     */
    public function uploadLocalMedia(string $accessKey, string $secretKey, string $localFilePath): string
    {
        if (! is_file($localFilePath)) {
            throw new RuntimeException("File media tidak ditemukan: {$localFilePath}");
        }

        $fileName = basename($localFilePath);
        $fileSize = (int) filesize($localFilePath);
        $ext = strtolower(pathinfo($localFilePath, PATHINFO_EXTENSION));
        $mimeType = match ($ext) {
            'mp4' => 'video/mp4',
            'mov' => 'video/quicktime',
            'webm' => 'video/webm',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        $initResp = null;
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                $initResp = $this->client($accessKey, $secretKey)->post(self::BASE_URL.'/public/storage/file/init', [
                    'filename' => $fileName,
                    'mimetype' => $mimeType,
                    'size' => $fileSize,
                ]);
                break;
            } catch (Throwable $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
                sleep(3);
            }
        }

        if (! $initResp->successful()) {
            if (in_array($initResp->status(), [402, 403, 404, 413], true)) {
                return $this->uploadViaFreePublicHost($localFilePath, $fileName);
            }

            throw new RuntimeException('Repliz Storage init gagal (HTTP '.$initResp->status().'): '.Str::limit($initResp->body(), 180));
        }

        $initData = $initResp->json();
        $fileId = (string) ($initData['_id'] ?? $initData['id'] ?? $initData['data']['_id'] ?? $initData['data']['id'] ?? '');
        $uploadUrl = (string) ($initData['uploadUrl'] ?? $initData['presignedUrl'] ?? $initData['url'] ?? $initData['data']['uploadUrl'] ?? '');
        if ($fileId === '' || $uploadUrl === '') {
            throw new RuntimeException('Respons Repliz Storage init tidak berisi uploadUrl/id yang valid.');
        }

        $binary = (string) File::get($localFilePath);
        $putReq = Http::timeout(180);
        if ($caPath = $this->resolveCaBundlePath()) {
            $putReq = $putReq->withOptions(['verify' => $caPath]);
        }
        $putResp = $putReq
            ->withBody($binary, $mimeType)
            ->put($uploadUrl);

        if (! $putResp->successful()) {
            throw new RuntimeException('Upload file ke Repliz Storage gagal (HTTP '.$putResp->status().').');
        }

        $completeResp = $this->client($accessKey, $secretKey)->post(self::BASE_URL."/public/storage/file/{$fileId}/complete");
        if (! $completeResp->successful()) {
            throw new RuntimeException('Finalisasi upload Repliz Storage gagal (HTTP '.$completeResp->status().').');
        }

        $compData = $completeResp->json();
        $publicUrl = (string) ($compData['url'] ?? $compData['fileUrl'] ?? $compData['data']['url'] ?? $initData['publicUrl'] ?? '');
        if ($publicUrl === '') {
            throw new RuntimeException('Repliz Storage complete tidak mengembalikan URL publik media.');
        }

        return $publicUrl;
    }

    /**
     * Free direct-HTTPS fallback host chain with strict post-upload Range byte verification
     * so 0-byte or 404 CDN glitches (like Catbox serving Content-Length: 0) are never sent to Repliz.
     */
    private function uploadViaFreePublicHost(string $localFilePath, string $fileName): string
    {
        $uploadPath = $this->compressForUpload($localFilePath);
        $fileSize = (int) filesize($uploadPath);
        if ($fileSize <= 0) {
            throw new RuntimeException("File media lokal kosong (0 byte): {$uploadPath}");
        }
        if ($fileSize > 200 * 1024 * 1024) {
            throw new RuntimeException('Ukuran file melebihi batas 200 MB untuk host gratis; kompres video atau aktifkan Storage Add-on Repliz.');
        }

        $providers = [
            [
                'name' => 'Litterbox 72h',
                'endpoint' => 'https://litterbox.catbox.moe/resources/internals/api.php',
                'fields' => ['reqtype=fileupload', 'time=72h'],
                'file_field' => 'fileToUpload',
                'use_filename' => true,
                'parse_url' => fn (string $body): string => str_starts_with(trim($body), 'https://') ? trim($body) : '',
            ],
            [
                'name' => 'Catbox CDN',
                'endpoint' => 'https://catbox.moe/user/api.php',
                'fields' => ['reqtype=fileupload'],
                'file_field' => 'fileToUpload',
                'use_filename' => true,
                'parse_url' => fn (string $body): string => str_starts_with(trim($body), 'https://') ? trim($body) : '',
            ],
            [
                'name' => 'Tmpfiles',
                'endpoint' => 'https://tmpfiles.org/api/v1/upload',
                'fields' => [],
                'file_field' => 'file',
                'use_filename' => false,
                'parse_url' => function (string $body): string {
                    $json = json_decode($body, true);
                    $rawUrl = is_array($json) ? (string) ($json['data']['url'] ?? '') : '';
                    if ($rawUrl === '' || ! str_contains($rawUrl, 'tmpfiles.org/')) {
                        return '';
                    }

                    return str_contains($rawUrl, 'tmpfiles.org/dl/')
                        ? $rawUrl
                        : preg_replace('#https?://tmpfiles\.org/#', 'https://tmpfiles.org/dl/', $rawUrl, 1) ?? '';
                },
            ],
        ];

        $curlBin = is_executable('/usr/bin/curl') ? '/usr/bin/curl' : (is_executable('/opt/homebrew/bin/curl') ? '/opt/homebrew/bin/curl' : null);
        $errors = [];

        foreach ($providers as $providerIdx => $provider) {
            $candidateUrl = '';
            $rawBody = '';
            $maxAttempts = ($provider['name'] === 'Tmpfiles') ? 1 : 2;

            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                if ($attempt > 1) {
                    sleep(2);
                }

                if ($curlBin !== null) {
                    // Prefer direct connection first; retry with --http1.1 or inherited proxy if transient curl error occurs.
                    $modes = $attempt === 1 ? [[true, false], [false, false]] : [[true, true], [false, true]];
                    foreach ($modes as [$directMode, $forceHttp1]) {
                        $cmd = [
                            $curlBin, '-sS', '--max-time', '120', '--connect-timeout', '15',
                            '--speed-limit', '4096', '--speed-time', '25',
                        ];
                        if ($forceHttp1) {
                            $cmd[] = '--http1.1';
                        }
                        foreach ($provider['fields'] as $fieldArg) {
                            $cmd[] = '-F';
                            $cmd[] = $fieldArg;
                        }
                        $fileSpec = $provider['use_filename']
                            ? '@'.$uploadPath.';filename='.$fileName
                            : '@'.$uploadPath;
                        $cmd[] = '-F';
                        $cmd[] = $provider['file_field'].'='.$fileSpec;
                        $cmd[] = $provider['endpoint'];

                        $env = $directMode
                            ? ['PATH' => '/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin']
                            : null;
                        $proc = new Process($cmd, null, $env, null, 165);
                        $proc->run();
                        $rawBody = trim($proc->getOutput());
                        $candidateUrl = $proc->isSuccessful() ? ($provider['parse_url'])($rawBody) : '';
                        if ($candidateUrl !== '') {
                            break;
                        }
                        if (! in_array($proc->getExitCode(), [6, 7, 28, 35, 56, 92], true)) {
                            break;
                        }
                    }
                }

                if ($candidateUrl === '') {
                    $stream = @fopen($uploadPath, 'r');
                    if ($stream !== false) {
                        try {
                            $req = Http::timeout(150)->connectTimeout(20);
                            if ($this->shouldBypassDeadLoopbackProxy()) {
                                $req = $req->withOptions(['proxy' => '']);
                            }
                            if ($caPath = $this->resolveCaBundlePath()) {
                                $req = $req->withOptions(['verify' => $caPath]);
                            }
                            $extraFields = [];
                            foreach ($provider['fields'] as $fieldArg) {
                                [$fk, $fv] = array_pad(explode('=', $fieldArg, 2), 2, '');
                                if ($fk !== '') {
                                    $extraFields[$fk] = $fv;
                                }
                            }
                            $resp = $req
                                ->attach($provider['file_field'], $stream, $fileName)
                                ->post($provider['endpoint'], $extraFields);
                            $rawBody = trim($resp->body());
                            if ($resp->successful()) {
                                $candidateUrl = ($provider['parse_url'])($rawBody);
                            }
                        } catch (Throwable $e) {
                            $rawBody = $e->getMessage();
                        } finally {
                            if (is_resource($stream)) {
                                fclose($stream);
                            }
                        }
                    }
                }

                if ($candidateUrl !== '' && $this->verifyPublicMediaUrl($candidateUrl, $fileSize)) {
                    return $candidateUrl;
                }
                $candidateUrl = '';
            }

            $errors[] = $provider['name'].': '.Str::limit($rawBody ?: 'upload / verifikasi media gagal', 90);
        }

        throw new RuntimeException('Semua host upload gratis gagal atau mengembalikan file kosong: '.implode(' | ', $errors));
    }

    /**
     * Confirm the uploaded CDN URL actually serves non-empty media bytes (rejects 404 or 0-byte responses).
     */
    private function verifyPublicMediaUrl(string $url, int $expectedSize): bool
    {
        $curlBin = is_executable('/usr/bin/curl') ? '/usr/bin/curl' : (is_executable('/opt/homebrew/bin/curl') ? '/opt/homebrew/bin/curl' : null);
        if ($curlBin !== null) {
            foreach ([true, false] as $directMode) {
                $env = $directMode ? ['PATH' => '/opt/homebrew/bin:/usr/local/bin:/usr/bin:/bin'] : null;
                $proc = new Process([
                    $curlBin, '-sS', '-L', '-i', '-r', '0-63', '--max-time', '20', '--connect-timeout', '10', $url,
                ], null, $env, null, 25);
                $proc->run();
                if (! $proc->isSuccessful()) {
                    continue;
                }
                $raw = $proc->getOutput();
                $blocks = preg_split("/\r?\n\r?\n/", $raw) ?: [];
                while (count($blocks) > 2 && preg_match('/^HTTP\/[0-9.]+\s+3\d\d\b/i', $blocks[0]) === 1) {
                    array_shift($blocks);
                }
                $headers = $blocks[0] ?? '';
                $body = implode("\n\n", array_slice($blocks, 1));

                if (preg_match('/HTTP\/[0-9.]+\s+(200|206)\b/i', $headers) !== 1) {
                    return false;
                }
                // Reject HTML interstitial/error pages masquerading as binary media URLs (e.g. Cloudflare/expired links on IG)
                if (preg_match('/Content-Type:\s*text\/html\b/i', $headers) === 1 || preg_match('/^\s*<(?:!doctype|html)\b/i', $body) === 1) {
                    return false;
                }
                if (preg_match('/Content-Range:\s*bytes\s+\d+-\d+\/(\d+)/i', $headers, $m) === 1) {
                    $remoteTotal = (int) $m[1];

                    return $remoteTotal > 0 && ($expectedSize < 1024 || $remoteTotal >= (int) floor($expectedSize * 0.95));
                }
                if (preg_match('/Content-Length:\s*0\b/i', $headers) === 1 && strlen($body) === 0) {
                    return false;
                }
                if (strlen($body) > 0) {
                    return true;
                }
            }

            return false;
        }

        return false;
    }

    /**
     * Shrink heavy 2D/3D renders (often 80-95 MB) to a social-ready ~10-16 MB H.264 copy so uploads complete in seconds.
     */
    private function compressForUpload(string $path): string
    {
        $size = (int) @filesize($path);
        if ($size <= 24 * 1024 * 1024 || ! str_ends_with(strtolower($path), '.mp4')) {
            return $path;
        }

        $out = strtolower(basename($path)) === 'ugc-final.mp4'
            ? dirname($path).'/ugc-final-upload.mp4'
            : sys_get_temp_dir().'/kantor_upload_'.md5($path).'.mp4';
        if (is_file($out) && filemtime($out) >= filemtime($path) && filesize($out) > 1024) {
            return $out;
        }

        $ffmpeg = is_executable('/opt/homebrew/bin/ffmpeg') ? '/opt/homebrew/bin/ffmpeg' : 'ffmpeg';
        $proc = new Process([
            $ffmpeg, '-y', '-i', $path,
            '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '24', '-maxrate', '2500k', '-bufsize', '5000k',
            '-pix_fmt', 'yuv420p', '-c:a', 'aac', '-b:a', '128k', '-movflags', '+faststart', $out,
        ]);
        $proc->setTimeout(600);
        $proc->run();

        return ($proc->isSuccessful() && is_file($out) && filesize($out) > 1024) ? $out : $path;
    }

    /**
     * Publish / schedule a completed Floor 2 project (video MP4 or image designs)
     * to selected Facebook Page, Instagram, YouTube, or TikTok accounts on Repliz.
     *
     * @param  array<int, array{id: string, platform?: string, name?: string}>  $targetAccounts
     * @return array{ok: bool, posted: int, failed: int, results: array<int, array<string, mixed>>, message: string}
     */
    public function publishProject(
        Project $project,
        array $targetAccounts = [],
        ?string $scheduleAtIso = null,
        ?string $customCaption = null,
        ?string $firstComment = null,
        ?string $overrideMp4Path = null,
    ): array {
        $muse = app(MuseVideoService::class);
        $settings = $muse->getSettings();
        $accessKey = trim((string) ($settings['repliz_access_key'] ?? ''));
        $secretKey = trim((string) ($settings['repliz_secret_key'] ?? ''));

        if ($accessKey === '' || $secretKey === '') {
            return [
                'ok' => false,
                'posted' => 0,
                'failed' => 0,
                'results' => [],
                'message' => 'Repliz Access Key & Secret Key belum diatur di Pengaturan Upload Lantai 2.',
            ];
        }

        $stack = is_array($project->stack_config_json) ? $project->stack_config_json : [];
        $contentTypeForPost = strtolower(trim((string) ($stack['content_type'] ?? '')));
        $isLongYouTubeDoc = $contentTypeForPost === 'youtube_long_doc';

        if ($isLongYouTubeDoc && $targetAccounts === []) {
            return [
                'ok' => true,
                'posted' => 0,
                'failed' => 0,
                'results' => [],
                'message' => 'Auto-upload otomatis dinonaktifkan untuk video YouTube panjang HD (`1920x1080`) sesuai permintaan Bos Alwi — upload manual versi HD langsung di YouTube Studio.',
            ];
        }

        if ($targetAccounts === []) {
            $styleKey = strtolower(trim((string) ($stack['style_key'] ?? $stack['style'] ?? $stack['ugc_style'] ?? $stack['visual_style'] ?? '')));
            $wmText = trim((string) ($stack['watermark_text'] ?? ''));
            $isMapProject = ! $isLongYouTubeDoc && ($styleKey === '2d_peta' || preg_match('/\b(?:garis|garsi)\s*peta\b/i', $wmText) === 1);

            $isGarisPetaAccount = static function (array $acc): bool {
                $hay = strtolower(trim(((string) ($acc['name'] ?? '')).' '.((string) ($acc['username'] ?? ''))));

                return preg_match('/(?:garis|garsi)\s*peta|garispeta/', $hay) === 1;
            };

            $projectTargetIds = array_values(array_filter(array_map('strval', (array) ($stack['repliz_target_account_ids'] ?? []))));
            if ($projectTargetIds !== []) {
                // Dedicated per-project routing: strictly publish ONLY to the listed connected accounts (never fall back to global accounts).
                $liveRes = $this->fetchAccounts($accessKey, $secretKey);
                $pool = (! empty($liveRes['ok']) && is_array($liveRes['accounts'] ?? null))
                    ? $liveRes['accounts']
                    : (is_array($settings['repliz_cached_accounts'] ?? null) ? $settings['repliz_cached_accounts'] : []);

                $poolMap = [];
                foreach ($pool as $acc) {
                    if (! is_array($acc) || empty($acc['id'])) {
                        continue;
                    }
                    if (array_key_exists('is_connected', $acc) && ! $acc['is_connected']) {
                        continue;
                    }
                    $poolMap[(string) $acc['id']] = $acc;
                }

                foreach ($projectTargetIds as $tid) {
                    if (! isset($poolMap[$tid])) {
                        continue;
                    }
                    $meta = $poolMap[$tid];
                    $targetAccounts[] = [
                        'id' => $tid,
                        'platform' => strtolower((string) ($meta['platform'] ?? $meta['type'] ?? 'youtube')),
                        'name' => (string) ($meta['name'] ?? $meta['username'] ?? $tid),
                    ];
                }

                if ($targetAccounts === []) {
                    return [
                        'ok' => false,
                        'posted' => 0,
                        'failed' => 0,
                        'results' => [],
                        'message' => 'Target akun Repliz khusus proyek tidak ditemukan atau sedang terputus — auto-upload dibatalkan agar tidak salah kirim ke akun lain.',
                    ];
                }
            } elseif ($isLongYouTubeDoc) {
                // Dedicated routing: YouTube long-form documentaries ONLY post to Muh Alwi Syahrir / Alwi Mz YouTube (NOT Shorts, NOT GARIS PETA, NOT FB/IG/TikTok)
                $liveRes = $this->fetchAccounts($accessKey, $secretKey);
                $pool = (! empty($liveRes['ok']) && is_array($liveRes['accounts'] ?? null))
                    ? $liveRes['accounts']
                    : (is_array($settings['repliz_cached_accounts'] ?? null) ? $settings['repliz_cached_accounts'] : []);

                foreach ($pool as $acc) {
                    if (! is_array($acc) || empty($acc['id'])) {
                        continue;
                    }
                    if (array_key_exists('is_connected', $acc) && ! $acc['is_connected']) {
                        continue;
                    }
                    $platform = strtolower((string) ($acc['platform'] ?? $acc['type'] ?? ''));
                    if (! str_contains($platform, 'youtube') || $isGarisPetaAccount($acc)) {
                        continue;
                    }
                    $targetAccounts[] = [
                        'id' => (string) $acc['id'],
                        'platform' => $platform,
                        'name' => (string) ($acc['name'] ?? $acc['username'] ?? $acc['id']),
                    ];
                }
            } elseif ($isMapProject) {
                $liveRes = $this->fetchAccounts($accessKey, $secretKey);
                $pool = (! empty($liveRes['ok']) && is_array($liveRes['accounts'] ?? null))
                    ? $liveRes['accounts']
                    : (is_array($settings['repliz_cached_accounts'] ?? null) ? $settings['repliz_cached_accounts'] : []);

                $selectedMapIds = array_values(array_filter(array_map('strval', (array) ($settings['repliz_selected_accounts'] ?? []))));
                foreach ($pool as $acc) {
                    if (! is_array($acc) || empty($acc['id'])) {
                        continue;
                    }
                    if (array_key_exists('is_connected', $acc) && ! $acc['is_connected']) {
                        continue;
                    }
                    $accId = (string) $acc['id'];
                    $platform = strtolower((string) ($acc['platform'] ?? $acc['type'] ?? 'youtube'));
                    $isGarisPeta = $isGarisPetaAccount($acc);

                    // Policy: for map projects (`2d_peta`), post ONLY to IG GARIS PETA (watermark GARIS PETA),
                    // personal YouTube (`Alwi Mz` / Muh Alwi Syahrir), and personal Facebook (`Muh Alwi Syahrir`) — NEVER to YouTube GARIS PETA!
                    if ($isGarisPeta && str_contains($platform, 'youtube')) {
                        continue;
                    }

                    $isIgGarisPeta = $isGarisPeta && str_contains($platform, 'instagram');
                    $isPersonalYtOrFb = ! $isGarisPeta
                        && (str_contains($platform, 'facebook') || str_contains($platform, 'youtube'))
                        && ($selectedMapIds === [] || in_array($accId, $selectedMapIds, true) || preg_match('/alwi/i', (string) ($acc['name'] ?? '').' '.((string) ($acc['username'] ?? ''))) === 1);

                    if (! $isIgGarisPeta && ! $isPersonalYtOrFb) {
                        continue;
                    }

                    $targetAccounts[] = [
                        'id' => $accId,
                        'platform' => $platform,
                        'name' => (string) ($acc['name'] ?? $acc['username'] ?? $accId),
                        'personal_wm' => $isPersonalYtOrFb,
                    ];
                }
            } else {
                $selectedIds = array_values(array_filter(array_map('strval', (array) ($settings['repliz_selected_accounts'] ?? []))));
                $cachedAccounts = is_array($settings['repliz_cached_accounts'] ?? null) ? $settings['repliz_cached_accounts'] : [];
                $cachedMap = collect($cachedAccounts)->keyBy('id');
                foreach ($selectedIds as $sid) {
                    $meta = $cachedMap->get($sid);
                    if (is_array($meta) && $isGarisPetaAccount($meta)) {
                        continue;
                    }
                    $targetAccounts[] = [
                        'id' => $sid,
                        'platform' => is_array($meta) ? strtolower((string) ($meta['platform'] ?? 'facebook')) : 'facebook',
                        'name' => is_array($meta) ? (string) ($meta['name'] ?? $sid) : $sid,
                    ];
                }
            }
        }

        if ($targetAccounts === []) {
            return [
                'ok' => false,
                'posted' => 0,
                'failed' => 0,
                'results' => [],
                'message' => 'Belum ada akun Repliz (Facebook / IG / YouTube) yang dicentang untuk auto-post.',
            ];
        }

        $workspacePath = (string) $project->workspace_path;
        $mp4Path = ($overrideMp4Path !== null && trim($overrideMp4Path) !== '' && is_file($overrideMp4Path))
            ? $overrideMp4Path
            : rtrim($workspacePath, '/').'/public/videos/ugc-final.mp4';
        $designDir = rtrim($workspacePath, '/').'/public/designs';
        $designFiles = [];
        if (is_dir($designDir)) {
            foreach (File::files($designDir) as $f) {
                if (in_array(strtolower($f->getExtension()), ['png', 'jpg', 'jpeg', 'webp'], true)) {
                    $designFiles[] = $f->getPathname();
                }
            }
            sort($designFiles);
        }

        $hasVideo = is_file($mp4Path) && filesize($mp4Path) > 10_000;
        if (! $hasVideo && $designFiles === []) {
            return [
                'ok' => false,
                'posted' => 0,
                'failed' => 0,
                'results' => [],
                'message' => 'Tidak ditemukan file video (public/videos/ugc-final.mp4) maupun gambar desain di proyek ini.',
            ];
        }

        // Upload media once to Repliz Storage and reuse URLs across FB, IG, and YouTube
        $medias = [];
        $postType = 'video';
        try {
            if ($hasVideo) {
                // Guarantee 0.15s high-CTR cover frame is embedded at 0.0s of MP4 so BOTH IG Reels & YT Shorts display the thumbnail automatically!
                $embedMarker = rtrim($workspacePath, '/').'/public/videos/.thumb-embedded.json';
                $thumbScript = storage_path('kantor-ai/tools/generate_auto_thumbnail.py');
                $venvPy = storage_path('kantor-ai/tools/venv/bin/python');
                $hasOverrideMp4 = $overrideMp4Path !== null && trim($overrideMp4Path) !== '' && is_file($overrideMp4Path);
                if (! $isLongYouTubeDoc && ! $hasOverrideMp4 && ! is_file($embedMarker) && is_file($thumbScript) && is_file($venvPy)) {
                    try {
                        \Illuminate\Support\Facades\Process::timeout(90)->run([
                            $venvPy,
                            $thumbScript,
                            '--workspace', $workspacePath,
                            '--embed-video', 'public/videos/ugc-final.mp4',
                        ]);
                    } catch (\Throwable) {
                        // Never block upload if optional cover embedding fails
                    }
                }

                $videoUrl = $this->uploadLocalMedia($accessKey, $secretKey, $mp4Path);
                $mediaObj = ['type' => 'video', 'url' => $videoUrl];

                $customThumb = rtrim($workspacePath, '/').'/public/videos/thumbnail.jpg';
                $fallbackThumb = rtrim($workspacePath, '/').'/docs/qc-frames/frame-1.jpg';
                $thumbPath = is_file($customThumb) ? $customThumb : $fallbackThumb;
                if (is_file($thumbPath)) {
                    try {
                        $mediaObj['thumbnail'] = $this->uploadLocalMedia($accessKey, $secretKey, $thumbPath);
                    } catch (\Throwable) {
                        // Optional thumbnail failure must not block main video posting
                    }
                }
                $medias[] = $mediaObj;
            } else {
                $postType = count($designFiles) > 1 ? 'album' : 'image';
                foreach (array_slice($designFiles, 0, 10) as $imgPath) {
                    $medias[] = [
                        'type' => 'image',
                        'url' => $this->uploadLocalMedia($accessKey, $secretKey, $imgPath),
                    ];
                }
            }
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'posted' => 0,
                'failed' => count($targetAccounts),
                'results' => [],
                'message' => 'Upload media ke Repliz gagal: '.$e->getMessage(),
            ];
        }

        $captionText = trim((string) ($customCaption ?? ''));
        if ($captionText === '') {
            $captionText = $this->extractCleanCaption($workspacePath, $project);
        }
        $titleText = Str::limit(trim((string) $project->name), 96, '');
        $hashtags = $this->extractHashtags($this->extractCleanCaption($workspacePath, $project));
        $delayMinutes = max(1, (int) ($settings['repliz_default_delay_minutes'] ?? 5));
        $scheduleIso = $scheduleAtIso ?: now('Asia/Jakarta')->addMinutes($delayMinutes)->toIso8601String();
        $ytPrivacy = in_array($settings['repliz_youtube_privacy'] ?? '', ['public', 'unlisted', 'private'], true)
            ? (string) $settings['repliz_youtube_privacy']
            : 'public';

        $results = [];
        $posted = 0;
        $failed = 0;
        $personalMedias = null;

        foreach ($targetAccounts as $acc) {
            $accId = (string) ($acc['id'] ?? '');
            $platform = strtolower((string) ($acc['platform'] ?? 'facebook'));
            $accName = (string) ($acc['name'] ?? $accId);
            if ($accId === '') {
                continue;
            }

            $accMedias = $medias;
            if (! empty($acc['personal_wm']) && $hasVideo) {
                if ($personalMedias === null) {
                    $personalMedias = $medias;
                    $rwTool = storage_path('kantor-ai/tools/rewatermark_video.py');
                    $venvPy = storage_path('kantor-ai/tools/venv/bin/python');
                    if (is_file($rwTool) && is_file($venvPy)) {
                        $tmpPersonalMp4 = sys_get_temp_dir().'/kantor_personal_wm_'.$project->id.'_'.uniqid().'.mp4';
                        try {
                            $stackWm = (string) (($project->stack_config_json ?? [])['watermark_text'] ?? 'GARIS PETA');
                            $rwRes = \Illuminate\Support\Facades\Process::timeout(120)->run([
                                $venvPy, $rwTool,
                                '--input', $mp4Path,
                                '--output', $tmpPersonalMp4,
                                '--old-wm', $stackWm,
                                '--id', (string) $project->id,
                            ]);
                            if ($rwRes->successful() && is_file($tmpPersonalMp4) && filesize($tmpPersonalMp4) > 10_000) {
                                $pUrl = $this->uploadLocalMedia($accessKey, $secretKey, $tmpPersonalMp4);
                                $pMedia = ['type' => 'video', 'url' => $pUrl];
                                if (! empty($medias[0]['thumbnail'])) {
                                    $pMedia['thumbnail'] = $medias[0]['thumbnail'];
                                }
                                $personalMedias = [$pMedia];
                            }
                        } catch (\Throwable) {
                            // Keep main uploaded media as fallback
                        } finally {
                            @unlink($tmpPersonalMp4);
                        }
                    }
                }
                $accMedias = $personalMedias;
            }

            $accountCaption = trim((string) ($customCaption ?? ''));
            if ($accountCaption === '') {
                $accountCaption = $this->extractCleanCaption($workspacePath, $project, $platform);
            }

            $additionalInfo = [];
            if (str_contains($platform, 'youtube')) {
                $additionalInfo = [
                    'privacy' => $ytPrivacy,
                    'isMadeForKids' => false,
                    'tags' => array_slice($hashtags, 0, 15),
                ];
            }

            // Always compute future scheduleAt right before calling /public/schedule (never before multi-minute uploads!)
            $postScheduleIso = $scheduleAtIso ?: now('Asia/Jakarta')->addMinutes($delayMinutes)->toIso8601String();
            $scheduleIso = $postScheduleIso;

            $payload = [
                'accountId' => $accId,
                'title' => str_contains($platform, 'youtube') ? $titleText : '',
                'description' => Str::limit($accountCaption, $isLongYouTubeDoc ? 4900 : 2100, ''),
                'type' => $isLongYouTubeDoc && str_contains($platform, 'youtube') ? 'video' : $postType,
                'scheduleAt' => $postScheduleIso,
                'medias' => $accMedias,
            ];
            if ($additionalInfo !== []) {
                $payload['additionalInfo'] = $additionalInfo;
            }

            try {
                $resp = null;
                $lastErr = null;
                for ($attempt = 1; $attempt <= 3; $attempt++) {
                    try {
                        $resp = $this->client($accessKey, $secretKey)->post(self::BASE_URL.'/public/schedule', $payload);
                        if ($resp->successful() || $resp->status() < 500) {
                            break;
                        }
                    } catch (\Throwable $netErr) {
                        $lastErr = $netErr;
                    }
                    if ($attempt < 3) {
                        sleep(3);
                        // Refresh future scheduleAt after retry delay
                        if (! $scheduleAtIso) {
                            $postScheduleIso = now('Asia/Jakarta')->addMinutes($delayMinutes)->toIso8601String();
                            $scheduleIso = $postScheduleIso;
                            $payload['scheduleAt'] = $postScheduleIso;
                        }
                    }
                }
                if ($resp === null && $lastErr instanceof \Throwable) {
                    throw $lastErr;
                }
                if ($resp !== null && $resp->successful()) {
                    $posted++;
                    $respJson = $resp->json();
                    $results[] = [
                        'ok' => true,
                        'account_id' => $accId,
                        'account_name' => $accName,
                        'platform' => $platform,
                        'schedule_id' => (string) ($respJson['_id'] ?? $respJson['id'] ?? $respJson['data']['_id'] ?? $respJson['data']['id'] ?? ''),
                        'schedule_at' => $postScheduleIso,
                    ];
                } else {
                    $failed++;
                    $results[] = [
                        'ok' => false,
                        'account_id' => $accId,
                        'account_name' => $accName,
                        'platform' => $platform,
                        'error' => $resp !== null ? ('HTTP '.$resp->status().': '.Str::limit($resp->body(), 180)) : 'Gagal terhubung ke Repliz',
                    ];
                }
            } catch (\Throwable $e) {
                $failed++;
                $results[] = [
                    'ok' => false,
                    'account_id' => $accId,
                    'account_name' => $accName,
                    'platform' => $platform,
                    'error' => $e->getMessage(),
                ];
            }
        }

        // Persist posting history onto project stack_config_json
        $stackCfg = is_array($project->stack_config_json) ? $project->stack_config_json : [];
        $history = is_array($stackCfg['repliz_posts'] ?? null) ? $stackCfg['repliz_posts'] : [];
        $history[] = [
            'at' => now('Asia/Jakarta')->toIso8601String(),
            'schedule_at' => $scheduleIso,
            'posted' => $posted,
            'failed' => $failed,
            'results' => $results,
        ];
        $stackCfg['repliz_posts'] = array_slice($history, -10);
        $project->update(['stack_config_json' => $stackCfg]);

        return [
            'ok' => $posted > 0 && $failed === 0,
            'posted' => $posted,
            'failed' => $failed,
            'results' => $results,
            'message' => $posted > 0
                ? "Auto-Post Repliz menjadwalkan {$posted} akun berhasil".($failed > 0 ? " ({$failed} gagal)" : '')." untuk tayang {$scheduleIso}."
                : "Auto-Post Repliz gagal pada {$failed} akun. Cek paket Premium Repliz & status koneksi akun sosmed.",
        ];
    }

    private function extractCleanCaption(string $workspacePath, Project $project, string $platform = ''): string
    {
        $platformKey = strtolower(trim($platform));
        $candidates = [
            rtrim($workspacePath, '/').'/docs/POSTING_PACK.md',
            rtrim($workspacePath, '/').'/docs/CAPTION_PACK.md',
        ];

        foreach ($candidates as $file) {
            if (! is_file($file)) {
                continue;
            }
            $raw = trim((string) File::get($file));
            if ($raw === '') {
                continue;
            }

            // Pick matching `## Platform` section, or first section as clean single-platform fallback (keeping #hashtags intact!)
            if (preg_match_all('/^##\s+([^\n]+)\n([\s\S]*?)(?=^##\s+|^---|\z)/m', $raw, $sections, PREG_SET_ORDER)) {
                $chosenBody = null;
                if ($platformKey !== '') {
                    foreach ($sections as $sec) {
                        $heading = strtolower(trim($sec[1]));
                        if (str_contains($heading, $platformKey)) {
                            $chosenBody = $sec[2];
                            break;
                        }
                    }
                }
                $chosenBody ??= $sections[0][2] ?? null;
                if (is_string($chosenBody) && trim($chosenBody) !== '') {
                    $sectionBody = $this->sanitizeCaptionText($chosenBody);
                    if ($sectionBody !== '') {
                        return Str::limit($sectionBody, 750, '');
                    }
                }
            }
        }

        $captionFile = rtrim($workspacePath, '/').'/docs/CAPTION_PACK.md';
        if (is_file($captionFile)) {
            $raw = trim((string) File::get($captionFile));
            $cleaned = $this->sanitizeCaptionText($raw);
            if ($cleaned !== '') {
                return Str::limit($cleaned, 750, '');
            }
        }

        $planFile = rtrim($workspacePath, '/').'/docs/UGC_VIDEO_PLAN.json';
        if (is_file($planFile)) {
            $plan = json_decode((string) File::get($planFile), true);
            $vo = trim((string) ($plan['voiceover_text'] ?? ''));
            if ($vo !== '') {
                return Str::limit($project->name."\n\n".$vo, 1500, '');
            }
        }

        return trim((string) $project->name."\n\n".Str::limit((string) $project->brief, 400));
    }

    private function sanitizeCaptionText(string $text): string
    {
        // Remove fenced code block markers (```text / ```) while keeping inner caption text
        $text = (string) preg_replace('/^\s*```[a-zA-Z0-9_-]*\s*$/m', '', $text);
        // Remove markdown horizontal rules & headings (### Caption Siap Tempel, etc.)
        $text = (string) preg_replace('/^\s*(?:---+|___+|\*\*\*+)\s*$/m', '', $text);
        $text = (string) preg_replace('/^\s*#{1,6}\s+.*$/m', '', $text);
        // Remove internal metadata lines (Produk Tautan Bawah, Catatan Shopee, File Video, Durasi, Status, Platform)
        $text = (string) preg_replace('/^\s*[-*>]?\s*\*{0,2}(?:Produk\s+Tautan\s+Bawah|Catatan\s+Produk\s+Shopee|File\s+Video|Durasi|Status|Platform|Jadwal|Target\s+Platform|Watermark)[^\n]*$/imu', '', $text);
        // Remove standalone Judul line (judul already sent in title field)
        $text = (string) preg_replace('/^\s*[-*>]?\s*\*{0,2}Judul[^:\n]*:\*{0,2}\s*[^\n]*$/imu', '', $text);
        // Strip inline meta labels like "**Caption Siap Tempel:**" or "Hook:" or "Hashtag:"
        $text = (string) preg_replace('/^\s*[-*>]?\s*\*{0,2}(?:Caption(?:\s+Siap\s+Tempel)?|Hook|Hashtag|Deskripsi)[^:\n]*:\*{0,2}\s*/imu', '', $text);
        // Strip leading markdown blockquote ">" or list bullets "- " / "• "
        $text = (string) preg_replace('/^\s*(?:>\s*|[-•]\s+)/m', '', $text);
        // Strip markdown inline bold/italic/code symbols (**text**, *text*, __text__, `text`) while keeping #hashtags intact!
        $text = (string) preg_replace('/\*\*(.+?)\*\*/s', '$1', $text);
        $text = (string) preg_replace('/__(.+?)__/s', '$1', $text);
        $text = (string) preg_replace('/`([^`]+)`/', '$1', $text);
        $text = (string) preg_replace('/(?<!\w)\*([^*\n]+)\*(?!\w)/', '$1', $text);
        // Remove stray leftover backticks or double asterisks
        $text = str_replace(['```', '**', '`'], '', $text);
        $text = trim((string) preg_replace('/[ \t]+\n/', "\n", $text));
        $text = trim((string) preg_replace('/\n{3,}/', "\n\n", $text));

        return $text;
    }

    /**
     * @return array<int, string>
     */
    private function extractHashtags(string $text): array
    {
        preg_match_all('/#([a-zA-Z0-9_]+)/', $text, $m);

        return array_values(array_unique(array_map('strtolower', $m[1] ?? [])));
    }

    private function client(string $accessKey, string $secretKey): PendingRequest
    {
        $req = Http::timeout(60)
            ->connectTimeout(20)
            ->withBasicAuth($accessKey, $secretKey)
            ->acceptJson();

        if ($this->shouldBypassDeadLoopbackProxy()) {
            $req = $req->withOptions(['proxy' => '']);
            if ($ca = $this->resolveCaBundlePath(false)) {
                $req = $req->withOptions(['verify' => $ca]);
            }
        } elseif ($ca = $this->resolveCaBundlePath(true)) {
            $req = $req->withOptions(['verify' => $ca]);
        }

        return $req;
    }

    private function shouldBypassDeadLoopbackProxy(): bool
    {
        foreach (['HTTPS_PROXY', 'HTTP_PROXY', 'https_proxy', 'http_proxy'] as $var) {
            $val = trim((string) (getenv($var) ?: $_SERVER[$var] ?? ''));
            if ($val !== '' && preg_match('#^https?://(?:127\.0\.0\.1|localhost):(\d+)#i', $val, $m)) {
                $sock = @fsockopen('127.0.0.1', (int) $m[1], $errno, $errstr, 0.25);
                if (is_resource($sock)) {
                    fclose($sock);

                    return false;
                }

                return true;
            }
        }

        return false;
    }

    private function resolveCaBundlePath(bool $includeSessionProxyCert = true): ?string
    {
        $certLocs = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : [];
        $sessionCerts = $includeSessionProxyCert
            ? [(string) (getenv('CURL_CA_BUNDLE') ?: ''), (string) (getenv('SSL_CERT_FILE') ?: '')]
            : [];
        $candidates = array_filter([
            ...$sessionCerts,
            '/opt/homebrew/etc/ca-certificates/cert.pem',
            '/opt/homebrew/etc/openssl@3/cert.pem',
            '/etc/ssl/cert.pem',
            '/private/etc/ssl/cert.pem',
            '/etc/ssl/certs/ca-certificates.crt',
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
            (string) ($certLocs['default_cert_file'] ?? ''),
        ]);

        foreach ($candidates as $ca) {
            if ($ca !== '' && @is_readable($ca)) {
                return $ca;
            }
        }

        return null;
    }
}
