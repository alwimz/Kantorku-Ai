<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class EdypatchDailyScrapeCommand extends Command
{
    protected $signature = 'edypatch:daily-scrape
        {--batch-size=20 : Articles per daily XML file}
        {--max-batches=1 : Number of daily XML batches to generate}
        {--out-dir= : Output directory (defaults to ~/Desktop/EDYPatch-Stok-Harian)}';

    protected $description = 'Automatically scrape new unseen PES & eFootball mod articles daily into Blogger XML';

    public function handle(): int
    {
        $script = base_path('scripts/scrape-edypatch-daily.py');
        if (! is_file($script)) {
            $this->error("Scraper script not found: {$script}");

            return self::FAILURE;
        }

        $batchSize = max(1, (int) $this->option('batch-size'));
        $maxBatches = max(1, (int) $this->option('max-batches'));
        $outDir = trim((string) $this->option('out-dir'));
        if ($outDir === '') {
            $home = (string) (getenv('HOME') ?: '/Users/muhalwisyahrir');
            $outDir = rtrim($home, '/').'/Desktop/EDYPatch-Stok-Harian';
        }

        $process = new Process([
            'python3',
            $script,
            '--batch-size', (string) $batchSize,
            '--max-batches', (string) $maxBatches,
            '--out-dir', $outDir,
        ]);
        $process->setTimeout(240);
        $process->run();

        $output = trim($process->getOutput().($process->getErrorOutput() !== '' ? "\n".$process->getErrorOutput() : ''));
        $logPath = storage_path('logs/edypatch-scrape.log');
        $stamp = now('Asia/Makassar')->format('Y-m-d H:i:s T');
        File::ensureDirectoryExists(dirname($logPath));
        File::append($logPath, "[{$stamp}] exit={$process->getExitCode()}\n{$output}\n\n");

        if (! $process->isSuccessful()) {
            $this->error("Daily scraper failed (exit {$process->getExitCode()}). See {$logPath}");
            $this->line($output);

            return self::FAILURE;
        }

        $this->info("Daily scraper finished OK. Output saved to {$outDir}");
        $this->line($output);

        return self::SUCCESS;
    }
}
