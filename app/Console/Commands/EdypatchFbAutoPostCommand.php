<?php

namespace App\Console\Commands;

use App\Services\ReplizAutoPostService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class EdypatchFbAutoPostCommand extends Command
{
    protected $signature = 'edypatch:fb-autopost
        {--dry-run : Preview posts without calling Repliz API}
        {--init-seen : Mark current blog feed posts as already posted so old 2021 archives are skipped}
        {--include-latest : With --init-seen, leave the newest #1 post un-marked for an immediate test}
        {--max=25 : Max new posts to schedule per run}
        {--delay=2 : Minutes before first scheduled post}
        {--gap=10 : Minutes between consecutive scheduled posts}';

    protected $description = 'Auto-post new EDY Patch Blogger articles strictly to Facebook Page "PES Patch All Update" via Repliz API';

    private const BLOG_FEED_URL = 'https://edypatch123.blogspot.com/feeds/posts/default?alt=json&max-results=100';
    private const TARGET_ACCOUNT_ID = '6b2d7f2bcb2cc1a650908ae6';
    private const TARGET_PAGE_NAME = 'PES Patch All Update';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $initSeen = (bool) $this->option('init-seen');
        $includeLatest = (bool) $this->option('include-latest');
        $maxPerRun = max(1, (int) $this->option('max'));
        $baseDelay = max(1, (int) $this->option('delay'));
        $gapMinutes = max(2, (int) $this->option('gap'));

        $posts = $this->fetchBlogPosts();
        if ($posts === []) {
            $this->warn('Tidak ada artikel yang terbaca dari feed Blogger.');

            return self::SUCCESS;
        }

        $statePath = storage_path('edypatch/fb_posted.json');
        $posted = $this->loadPosted($statePath);

        if ($initSeen) {
            $toMark = $includeLatest ? array_slice($posts, 1) : $posts;
            $before = count($posted);
            foreach ($toMark as $p) {
                $posted[$p['url']] = true;
            }
            $this->savePosted($statePath, array_keys($posted));
            $this->info('INIT DONE: '.(count($posted) - $before).' artikel ditandai sudah diposting (total: '.count($posted).').'
                .($includeLatest ? ' Artikel terbaru #1 dibiarkan siap uji posting!' : ''));

            return self::SUCCESS;
        }

        // Oldest new post first so Page timeline stays chronological
        $pending = [];
        foreach (array_reverse($posts) as $p) {
            if (! isset($posted[$p['url']])) {
                $pending[] = $p;
            }
        }
        $pending = array_slice($pending, 0, $maxPerRun);

        if ($pending === []) {
            $this->info('Tidak ada artikel baru untuk diposting ke Halaman Facebook.');

            return self::SUCCESS;
        }

        $accessKey = '';
        $secretKey = '';
        if (! $dryRun) {
            [$accessKey, $secretKey] = $this->loadReplizCredentials();
            if ($accessKey === '' || $secretKey === '') {
                $this->error('Kredensial Repliz tidak ditemukan di floor2-settings.json.');

                return self::FAILURE;
            }

            $accCheck = app(ReplizAutoPostService::class)->fetchAccounts($accessKey, $secretKey);
            if (! $accCheck['ok']) {
                $this->error('Gagal verifikasi akun Repliz: '.$accCheck['message']);

                return self::FAILURE;
            }
            $found = collect($accCheck['accounts'])->firstWhere('id', self::TARGET_ACCOUNT_ID);
            if (! is_array($found) || strtolower((string) ($found['platform'] ?? '')) !== 'facebook' || ($found['name'] ?? '') !== self::TARGET_PAGE_NAME || empty($found['is_connected'])) {
                $this->error('Guard gagal: akun target "'.self::TARGET_PAGE_NAME.'" ('.self::TARGET_ACCOUNT_ID.') tidak aktif/tidak cocok di Repliz.');

                return self::FAILURE;
            }

            // Live anti-duplicate sync straight from Repliz (success + pending)
            $liveReplizUrls = $this->fetchReplizExistingUrls($accessKey, $secretKey);
            foreach ($liveReplizUrls as $lu) {
                $posted[$lu] = true;
            }
            $this->savePosted($statePath, array_keys($posted));
            $pending = [];
            foreach (array_reverse($posts) as $p) {
                if (! isset($posted[$this->normalizeUrl($p['url'])])) {
                    $pending[] = $p;
                }
            }
            $pending = array_slice($pending, 0, $maxPerRun);
            if ($pending === []) {
                $this->info('Semua artikel terbaru sudah ada di antrean/tayang Repliz (0 duplikat).');

                return self::SUCCESS;
            }
        }

        $scheduledCount = 0;
        foreach ($pending as $idx => $post) {
            $caption = $this->buildCaption($post);
            $hasImg = $post['image'] !== '';
            $postType = $hasImg ? 'image' : 'text';
            $medias = $hasImg ? [['type' => 'image', 'url' => $post['image']]] : [];
            $scheduleIso = now('Asia/Jakarta')->addMinutes($baseDelay + ($idx * $gapMinutes))->toIso8601String();

            if ($dryRun) {
                $this->line('--- [DRY-RUN #'.($idx + 1).'] ---');
                $this->line('Page      : '.self::TARGET_PAGE_NAME.' ('.self::TARGET_ACCOUNT_ID.')');
                $this->line('Type      : '.$postType.' | Schedule: '.$scheduleIso);
                $this->line('Image     : '.($post['image'] ?: '(none)'));
                $this->line("Caption   :\n".$caption);
                continue;
            }

            $payload = [
                'accountId' => self::TARGET_ACCOUNT_ID,
                'title' => '',
                'description' => Str::limit($caption, 2100, ''),
                'type' => $postType,
                'scheduleAt' => $scheduleIso,
                'medias' => $medias,
            ];

            try {
                $resp = Http::timeout(45)
                    ->withBasicAuth($accessKey, $secretKey)
                    ->acceptJson()
                    ->post(ReplizAutoPostService::BASE_URL.'/public/schedule', $payload);

                // If Repliz rejects remote Blogger image URL, retry once cleanly as text link post
                if (! $resp->successful() && $postType === 'image') {
                    $payload['type'] = 'text';
                    $payload['medias'] = [];
                    $resp = Http::timeout(45)
                        ->withBasicAuth($accessKey, $secretKey)
                        ->acceptJson()
                        ->post(ReplizAutoPostService::BASE_URL.'/public/schedule', $payload);
                }

                if (! $resp->successful()) {
                    $this->error('GAGAL #'.($idx + 1).' ('.$post['title'].'): HTTP '.$resp->status().' '.Str::limit($resp->body(), 240));
                    continue;
                }

                $j = $resp->json();
                $rid = (string) ($j['_id'] ?? $j['id'] ?? $j['data']['_id'] ?? 'ok');
                $this->info('TERJADWAL #'.($idx + 1).' ['.$payload['type'].'] -> '.$post['title'].' (Repliz ID: '.$rid.', at '.$scheduleIso.')');
                $posted[$post['url']] = true;
                $this->savePosted($statePath, array_keys($posted));
                $scheduledCount++;
            } catch (Throwable $e) {
                $this->error('ERROR #'.($idx + 1).' ('.$post['title'].'): '.$e->getMessage());
            }
        }

        if (! $dryRun) {
            $this->info("Selesai: {$scheduledCount}/".count($pending).' artikel dijadwalkan ke Halaman "'.self::TARGET_PAGE_NAME.'".');
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array{title: string, url: string, published: string, labels: array<int, string>, snippet: string, image: string}>
     */
    private function fetchBlogPosts(): array
    {
        $resp = Http::timeout(20)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->get(self::BLOG_FEED_URL);
        if (! $resp->successful()) {
            return [];
        }

        $entries = $resp->json('feed.entry');
        if (! is_array($entries)) {
            return [];
        }

        $out = [];
        foreach ($entries as $e) {
            $title = trim((string) ($e['title']['$t'] ?? ''));
            $url = '';
            foreach ((array) ($e['link'] ?? []) as $lnk) {
                if (($lnk['rel'] ?? '') === 'alternate' && ! empty($lnk['href'])) {
                    $url = (string) $lnk['href'];
                    break;
                }
            }
            if ($title === '' || $url === '') {
                continue;
            }
            if (preg_match('/muh\s*alwi|alwhieaf/i', $title.' '.$url)) {
                continue;
            }

            $bodyHtml = (string) ($e['content']['$t'] ?? $e['summary']['$t'] ?? '');
            $thumb = (string) ($e['media$thumbnail']['url'] ?? '');
            $pub = substr((string) ($e['published']['$t'] ?? ''), 0, 19);
            // Safety guard: never auto-post legacy pre-revival archive posts (before 2026-12-24)
            if ($pub !== '' && $pub < '2026-12-24') {
                continue;
            }
            $labels = [];
            foreach ((array) ($e['category'] ?? []) as $cat) {
                $term = trim((string) ($cat['term'] ?? ''));
                if ($term !== '') {
                    $labels[] = $term;
                }
            }

            $clean = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', ' ', $bodyHtml) ?? $bodyHtml;
            // Cut off before Release Information / How to Install / Download Links so FB caption stays clean
            $clean = preg_replace('/<(?:h[1-6]|strong|b)[^>]*>\s*(?:features|release information|how to install|download links?|credits?).*$/is', ' ', $clean) ?? $clean;
            $clean = preg_replace('/<\/?(?:p|div|li|h[1-6]|br|ul|ol)[^>]*>/i', ' ', $clean) ?? $clean;
            $clean = html_entity_decode(strip_tags($clean), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $clean = trim(preg_replace('/\s+/u', ' ', str_replace("\xc2\xa0", ' ', $clean)) ?? '');
            $clean = trim(preg_replace('/\bDOWNLOAD\b/i', '', $clean) ?? '');
            $snippet = Str::limit($clean, 190, '...');

            $out[] = [
                'title' => $title,
                'url' => $url,
                'published' => $pub,
                'labels' => $labels,
                'snippet' => $snippet,
                'image' => $this->extractImage($bodyHtml, $thumb),
            ];
        }

        return $out;
    }

    private function extractImage(string $bodyHtml, string $thumb): string
    {
        $bad = ['favicon', 'avatar', 'emoji', 'pes-patch.com', '1x1', 'pixel', 's.w.org'];
        if (preg_match_all('/<img[^>]+src=[\'"](https?:\/\/[^\'"]+)[\'"]/i', $bodyHtml, $matches)) {
            foreach ($matches[1] as $src) {
                $low = strtolower($src);
                $skip = false;
                foreach ($bad as $b) {
                    if (str_contains($low, $b)) {
                        $skip = true;
                        break;
                    }
                }
                if ($skip) {
                    continue;
                }

                return (string) (preg_replace('/\/s\d+(-[a-zA-Z0-9-]+)?\//', '/s1080/', $src) ?? $src);
            }
        }
        if ($thumb !== '' && ! str_contains(strtolower($thumb), 'pes-patch.com')) {
            return (string) (preg_replace('/\/s\d+(-[a-zA-Z0-9-]+)?\//', '/s1080/', $thumb) ?? $thumb);
        }

        return '';
    }

    /**
     * @param  array{title: string, url: string, labels: array<int, string>, snippet: string}  $post
     */
    private function buildCaption(array $post): string
    {
        $tags = [];
        $seen = [];
        foreach (array_slice($post['labels'], 0, 4) as $lb) {
            $t = '#'.preg_replace('/[^A-Za-z0-9]/', '', $lb);
            if (strlen($t) > 2 && ! isset($seen[strtolower($t)])) {
                $seen[strtolower($t)] = true;
                $tags[] = $t;
            }
        }
        foreach (['#PESPatch', '#eFootball', '#PES'] as $base) {
            if (! isset($seen[strtolower($base)])) {
                $seen[strtolower($base)] = true;
                $tags[] = $base;
            }
        }
        $tagLine = implode(' ', array_slice($tags, 0, 6));

        $lines = [$post['title'], ''];
        if ($post['snippet'] !== '') {
            $lines[] = $post['snippet'];
            $lines[] = '';
        }
        $lines[] = 'Download & Details: '.$post['url'];
        $lines[] = '';
        $lines[] = $tagLine;

        return implode("\n", $lines);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function loadReplizCredentials(): array
    {
        $path = storage_path('app/private/kantor-ai/floor2-settings.json');
        if (! is_file($path)) {
            return ['', ''];
        }
        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            return ['', ''];
        }
        $akEnc = (string) ($data['repliz_access_key_encrypted'] ?? '');
        $skEnc = (string) ($data['repliz_secret_key_encrypted'] ?? '');
        if ($akEnc === '' || $skEnc === '') {
            return ['', ''];
        }

        return [
            trim(Crypt::decryptString($akEnc)),
            trim(Crypt::decryptString($skEnc)),
        ];
    }

    private function normalizeUrl(string $url): string
    {
        $u = rtrim(trim($url), '.,;)]">');
        $u = (string) (preg_replace('/\?.*$/', '', $u) ?? $u);
        $u = (string) (preg_replace('/^http:\/\//i', 'https://', $u) ?? $u);

        return strtolower($u);
    }

    /**
     * @return array<int, string>
     */
    private function fetchReplizExistingUrls(string $accessKey, string $secretKey): array
    {
        $found = [];
        $page = 1;
        while ($page <= 15) {
            try {
                $resp = Http::timeout(15)->withBasicAuth($accessKey, $secretKey)->get(ReplizAutoPostService::BASE_URL.'/public/schedule', [
                    'page' => $page,
                    'limit' => 100,
                ]);
                if (! $resp->successful()) {
                    break;
                }
                foreach ((array) ($resp->json('docs') ?? []) as $doc) {
                    $aid = (string) ($doc['accountId'] ?? ($doc['account']['_id'] ?? ''));
                    if ($aid !== self::TARGET_ACCOUNT_ID) {
                        continue;
                    }
                    $status = strtolower((string) ($doc['status'] ?? ''));
                    if (in_array($status, ['failed', 'cancelled', 'canceled'], true)) {
                        continue;
                    }
                    $desc = (string) ($doc['description'] ?? '');
                    if (preg_match_all('/https?:\/\/edypatch123\.blogspot\.com\/[^\s\)\]\">]+/i', $desc, $m)) {
                        foreach ($m[0] as $u) {
                            $found[] = $this->normalizeUrl($u);
                        }
                    }
                }
                if (! ($resp->json('hasNextPage') ?? false)) {
                    break;
                }
                $page++;
            } catch (Throwable) {
                break;
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * @return array<string, bool>
     */
    private function loadPosted(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $arr = json_decode((string) file_get_contents($path), true);
        if (! is_array($arr)) {
            return [];
        }

        $out = [];
        foreach ($arr as $u) {
            $out[$this->normalizeUrl((string) $u)] = true;
        }

        return $out;
    }

    /**
     * @param  array<int, string>  $urls
     */
    private function savePosted(string $path, array $urls): void
    {
        $dir = dirname($path);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        sort($urls);
        file_put_contents($path, json_encode(array_values(array_unique($urls)), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
