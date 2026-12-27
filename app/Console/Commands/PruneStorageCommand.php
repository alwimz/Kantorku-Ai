<?php

namespace App\Console\Commands;

use App\Services\StorageHygieneService;
use Illuminate\Console\Command;

class PruneStorageCommand extends Command
{
    protected $signature = 'kantor:prune-storage
        {--account-hours=4 : Hapus cache percakapan/brain CLI statis yang lebih tua dari N jam (aman untuk token OAuth)}
        {--workspace-hours=12 : Rampingkan folder intermediate workspace selesai/gagal yang lebih tua dari N jam}
        {--log-hours=48 : Hapus log NDJSON run lama yang lebih tua dari N jam}';

    protected $description = 'Bersihkan sampah cache CLI, intermediate build, & log lama agar hemat disk dan memori di PC/VPS';

    public function handle(StorageHygieneService $hygiene): int
    {
        $res = $hygiene->prune(
            accountHours: max(1, (int) $this->option('account-hours')),
            workspaceHours: max(1, (int) $this->option('workspace-hours')),
            logHours: max(1, (int) $this->option('log-hours')),
        );

        $this->info(sprintf(
            'Pembersihan selesai: membebaskan %.1f MB (%d akun dirapikan, %d workspace dirampingkan, %d log & %d file temp dihapus).',
            $res['freed_mb'],
            $res['accounts_cleaned'],
            $res['workspaces_slimmed'],
            $res['logs_deleted'],
            $res['temp_deleted'],
        ));

        return self::SUCCESS;
    }
}
