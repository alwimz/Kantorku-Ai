<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ZipArchive;

class PackageReleaseCommand extends Command
{
    protected $signature = 'kantor:package-release
        {--output= : Lokasi file .zip rilis komersial (default: storage/app/releases/kantorku-ai-release.zip)}
        {--dry-run : Hanya cek daftar file & audit keamanan tanpa menulis .zip}';

    protected $description = 'Bungkus source code Kantorku AI menjadi paket .zip White-Label bersih siap jual tanpa membocorkan akun OAuth, API Key, database, atau proyek pribadi';

    public function handle(): int
    {
        $root = base_path();
        $excludedPrefixes = [
            '.git/',
            '.idea/',
            '.vscode/',
            '.phpunit.cache/',
            'node_modules/',
            'vendor/',
            'storage/logs/',
            'storage/framework/cache/',
            'storage/framework/sessions/',
            'storage/framework/views/',
            'storage/framework/testing/',
            'storage/app/private/',
            'storage/app/releases/',
            'storage/kantor-ai/accounts/',
            'storage/kantor-ai/logs/',
            'storage/kantor-ai/workspaces/',
            'storage/kantor-ai/demos/',
            'storage/kantor-ai/previews/',
            'storage/kantor-ai/builds/',
            'storage/kantor-ai/tools/venv/',
            'storage/kantor-ai/tools/video-demo/',
            'storage/kantor-ai/tools/remotion-studio/node_modules/',
            'storage/kantor-ai/tools/remotion-studio/.cached',
        ];

        $excludedExact = [
            '.env',
            '.env.backup',
            '.env.production',
            '.phpunit.result.cache',
            'auth.json',
            'database/database.sqlite',
            'storage/kantor-ai/ai-settings.json',
            'storage/kantor-ai/ai-settings.json.lock',
            'storage/kantor-ai/brand-settings.json',
            'storage/kantor-ai/brand-settings.json.lock',
        ];

        $filesToPack = [];
        $leakWarnings = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }
            $absPath = $fileInfo->getPathname();
            $relPath = ltrim(str_replace('\\', '/', substr($absPath, strlen($root))), '/');

            if (in_array($relPath, $excludedExact, true) || str_ends_with($relPath, '.sqlite') || str_ends_with($relPath, '.log') || str_ends_with($relPath, '.DS_Store')) {
                continue;
            }

            $skip = false;
            foreach ($excludedPrefixes as $prefix) {
                if (str_starts_with($relPath, $prefix)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

            // Audit text files < 512 KB for accidental raw API keys
            if ($fileInfo->getSize() < 524288 && preg_match('/\.(php|js|mjs|py|json|md|blade\.php|sh)$/i', $relPath) === 1) {
                $content = (string) @file_get_contents($absPath);
                if (preg_match('/\bsk_[a-f0-9]{32,}\b/', $content) === 1) {
                    $leakWarnings[] = "Potensi ElevenLabs API key terdeteksi di {$relPath}";
                }
            }

            $filesToPack[] = [$absPath, $relPath];
        }

        if ($leakWarnings !== []) {
            foreach ($leakWarnings as $warn) {
                $this->error($warn);
            }

            return self::FAILURE;
        }

        $count = count($filesToPack);
        if ((bool) $this->option('dry-run')) {
            $this->info("Dry-run lulus aman: {$count} file siap dibungkus (0 kebocoran kredensial/data pribadi).");

            return self::SUCCESS;
        }

        $outOpt = trim((string) $this->option('output'));
        $outZip = $outOpt !== ''
            ? $outOpt
            : storage_path('app/releases/kantorku-ai-release-'.date('Ymd-His').'.zip');
        File::ensureDirectoryExists(dirname($outZip));

        $zip = new ZipArchive;
        if ($zip->open($outZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->error("Gagal membuat arsip ZIP: {$outZip}");

            return self::FAILURE;
        }

        foreach ($filesToPack as [$absPath, $relPath]) {
            $zip->addFile($absPath, 'kantorku-ai/'.$relPath);
        }

        // Ensure runtime empty directories exist inside buyer archive
        foreach ([
            'storage/kantor-ai/accounts/.gitkeep',
            'storage/kantor-ai/logs/.gitkeep',
            'storage/kantor-ai/workspaces/.gitkeep',
            'storage/app/private/.gitkeep',
        ] as $keep) {
            $zip->addFromString('kantorku-ai/'.$keep, '');
        }

        $zip->close();
        $sizeMb = round(filesize($outZip) / 1048576, 2);
        $this->info("Paket rilis komersial berhasil dibuat: {$outZip} ({$count} file, {$sizeMb} MB)");

        return self::SUCCESS;
    }
}
