<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class EdypatchHubController extends Controller
{
    private const BLOG_FEED_URL = 'https://edypatch123.blogspot.com/feeds/posts/default?alt=json&max-results=10';

    public function index(): View
    {
        $stockDir = $this->stockDir();
        $seenCount = $this->jsonCount(storage_path('edypatch/seen_urls.json'));
        $postedUrls = $this->loadStringList(storage_path('edypatch/fb_posted.json'));
        $postedMap = array_fill_keys($postedUrls, true);

        $files = $this->listStockFiles($stockDir);
        $logTail = $this->readLogTail(storage_path('logs/edypatch-scrape.log'), 45);
        $livePosts = $this->fetchLivePosts($postedMap);

        return view('edypatch.index', [
            'seenCount' => $seenCount,
            'postedCount' => count($postedUrls),
            'files' => $files,
            'stockDir' => $stockDir,
            'logTail' => $logTail,
            'livePosts' => $livePosts,
        ]);
    }

    public function scrape(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'batch_size' => ['nullable', 'integer', 'in:10,20,30'],
        ]);
        $batchSize = (int) ($data['batch_size'] ?? 20);

        $exit = Artisan::call('edypatch:daily-scrape', [
            '--batch-size' => $batchSize,
            '--max-batches' => 1,
        ]);
        $output = trim(Artisan::output());

        return redirect()->route('edypatch.index')->with([
            'action_status' => $exit === 0 ? 'ok' : 'err',
            'action_title' => $exit === 0
                ? "Scrape selesai (target {$batchSize} artikel baru)."
                : 'Scrape gagal dijalankan — cek log di bawah.',
            'action_output' => $output !== '' ? $output : '(tidak ada output)',
        ]);
    }

    public function fbPost(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'max' => ['nullable', 'integer', 'in:1,5,10,20,30'],
        ]);
        $max = (int) ($data['max'] ?? 20);

        $exit = Artisan::call('edypatch:fb-autopost', [
            '--max' => $max,
            '--delay' => 2,
            '--gap' => 10,
        ]);
        $output = trim(Artisan::output());

        return redirect()->route('edypatch.index')->with([
            'action_status' => $exit === 0 ? 'ok' : 'err',
            'action_title' => $exit === 0
                ? 'Proses auto-post ke Halaman "PES Patch All Update" selesai.'
                : 'Auto-post Facebook gagal — cek detail di bawah.',
            'action_output' => $output !== '' ? $output : '(tidak ada output)',
        ]);
    }

    public function fbPreview(): RedirectResponse
    {
        $exit = Artisan::call('edypatch:fb-autopost', [
            '--dry-run' => true,
            '--max' => 5,
        ]);
        $output = trim(Artisan::output());

        return redirect()->route('edypatch.index')->with([
            'action_status' => $exit === 0 ? 'info' : 'err',
            'action_title' => 'Preview (Dry-Run) postingan Facebook berikutnya (belum dikirim).',
            'action_output' => $output !== '' ? $output : '(tidak ada artikel baru)',
        ]);
    }

    public function download(string $filename): BinaryFileResponse
    {
        $base = basename($filename);
        if (! preg_match('/^edypatch-[A-Za-z0-9._-]+\.(xml|html)$/', $base)) {
            abort(404);
        }

        $dirReal = realpath($this->stockDir());
        $fileReal = realpath($this->stockDir().'/'.$base);
        if ($dirReal === false || $fileReal === false || ! str_starts_with($fileReal, $dirReal.DIRECTORY_SEPARATOR) || ! is_file($fileReal)) {
            abort(404);
        }

        return response()->download($fileReal, $base);
    }

    private function stockDir(): string
    {
        $home = (string) (getenv('HOME') ?: '/Users/muhalwisyahrir');

        return rtrim($home, '/').'/Desktop/EDYPatch-Stok-Harian';
    }

    /**
     * @return array<int, string>
     */
    private function loadStringList(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }
        $arr = json_decode((string) file_get_contents($path), true);

        return is_array($arr) ? array_values(array_map('strval', $arr)) : [];
    }

    private function jsonCount(string $path): int
    {
        return count($this->loadStringList($path));
    }

    /**
     * @return array<int, array{name: string, ext: string, size_kb: float, mtime: string, ts: int, entries: int}>
     */
    private function listStockFiles(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }
        $items = [];
        foreach (scandir($dir) ?: [] as $name) {
            if (! preg_match('/^edypatch-[A-Za-z0-9._-]+\.(xml|html)$/', $name)) {
                continue;
            }
            $full = $dir.'/'.$name;
            if (! is_file($full)) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $entries = 0;
            if ($ext === 'xml') {
                $raw = (string) file_get_contents($full);
                $entries = substr_count($raw, '<entry>');
            } elseif ($ext === 'html') {
                $raw = (string) file_get_contents($full);
                $entries = substr_count($raw, '<article>');
            }
            $ts = (int) filemtime($full);
            $items[] = [
                'name' => $name,
                'ext' => strtoupper($ext),
                'size_kb' => round(((int) filesize($full)) / 1024, 1),
                'mtime' => date('d M Y H:i', $ts),
                'ts' => $ts,
                'entries' => $entries,
            ];
        }
        usort($items, fn (array $a, array $b): int => $b['ts'] <=> $a['ts']);

        return $items;
    }

    private function readLogTail(string $path, int $lines): string
    {
        if (! is_file($path)) {
            return 'Belum ada riwayat scraper otomatis.';
        }
        $all = file($path, FILE_IGNORE_NEW_LINES) ?: [];

        return implode("\n", array_slice($all, -$lines));
    }

    /**
     * @param  array<string, bool>  $postedMap
     * @return array<int, array{title: string, url: string, published: string, image: string, posted: bool}>
     */
    private function fetchLivePosts(array $postedMap): array
    {
        try {
            $resp = Http::timeout(8)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->get(self::BLOG_FEED_URL);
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
                $body = (string) ($e['content']['$t'] ?? '');
                $img = '';
                if (preg_match('/<img[^>]+src=[\'"](https?:\/\/[^\'"]+)[\'"]/i', $body, $m)) {
                    $img = str_contains(strtolower($m[1]), 'pes-patch.com') ? '' : $m[1];
                }
                $out[] = [
                    'title' => $title,
                    'url' => $url,
                    'published' => substr((string) ($e['published']['$t'] ?? ''), 0, 10),
                    'image' => $img,
                    'posted' => isset($postedMap[$url]),
                ];
            }

            return $out;
        } catch (Throwable) {
            return [];
        }
    }
}
