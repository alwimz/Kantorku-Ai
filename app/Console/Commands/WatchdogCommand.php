<?php

namespace App\Console\Commands;

use App\Services\PipelineWatchdogService;
use Illuminate\Console\Command;

class WatchdogCommand extends Command
{
    protected $signature = 'kantor:watchdog';

    protected $description = '24/7 Self-Healing Watchdog: pulihkan worker terputus, proyek macet, slot akun bocor, dan cooldown selesai secara otomatis.';

    public function handle(PipelineWatchdogService $watchdog): int
    {
        $stats = $watchdog->heal();

        $this->line(sprintf(
            'Watchdog OK — slots_repaired=%d cooldowns_cleared=%d cooldown_woken=%d zombies_resumed=%d failed_healed=%d',
            $stats['slots_repaired'],
            $stats['cooldowns_cleared'],
            $stats['cooldown_projects_woken'],
            $stats['zombies_resumed'],
            $stats['failed_healed'],
        ));

        return self::SUCCESS;
    }
}
