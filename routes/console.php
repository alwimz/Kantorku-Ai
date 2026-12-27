<?php

use App\Services\MuseVideoService;
use Illuminate\Support\Facades\Schedule;

$batchesPerDay = 1;
$runTime = '09:00';
try {
    $f2Settings = app(MuseVideoService::class)->getSettings();
    $batchesPerDay = (int) ($f2Settings['autopilot_batches_per_day'] ?? 1);
    if ($batchesPerDay <= 1) {
        $mode = (string) ($f2Settings['autopilot_schedule_mode'] ?? 'daily_at');
        $batchesPerDay = match ($mode) {
            'twice_daily' => 2,
            'every_two_hours' => 12,
            'hourly' => 24,
            default => 1,
        };
    }
    $runTime = (string) ($f2Settings['autopilot_run_time'] ?? '09:00');
} catch (Throwable) {
    // Fallback to default daily schedule when booting before config is ready
}

$event = Schedule::command('kantor:run-daily-ugc')->timezone('Asia/Jakarta')->withoutOverlapping();

[$startHour, $startMinute] = array_map('intval', explode(':', $runTime));

if ($batchesPerDay >= 24) {
    $event->hourlyAt($startMinute);
} elseif ($batchesPerDay > 1) {
    $stepHours = max(1, intdiv(24, $batchesPerDay));
    $hours = [];
    for ($i = 0; $i < $batchesPerDay; $i++) {
        $hours[] = ($startHour + ($i * $stepHours)) % 24;
    }
    $hours = array_values(array_unique($hours));
    sort($hours);
    $event->cron(sprintf('%d %s * * *', $startMinute, implode(',', $hours)));
} else {
    $event->dailyAt($runTime);
}

// 24/7 Self-Healing Watchdog: auto-recover interrupted workers, expired cooldowns, & transient hangs every minute
Schedule::command('kantor:watchdog')->everyMinute()->withoutOverlapping();

// Auto-prune stateless CLI transcripts, temp frames, & stale build caches every 6 hours to keep PC/VPS disk lean
Schedule::command('kantor:prune-storage')->everySixHours()->withoutOverlapping();

// EDY Patch -> Facebook Page "PES Patch All Update" auto-poster via Repliz API (checks every 5 minutes, schedules ALL new up to 25 at 10-min anti-spam gap)
Schedule::command('edypatch:fb-autopost --max=25 --delay=2 --gap=10')->everyFiveMinutes()->withoutOverlapping();

// EDY Patch -> Daily unseen article scraper (20 fresh articles every morning at 07:00 WITA -> Desktop/EDYPatch-Stok-Harian)
Schedule::command('edypatch:daily-scrape --batch-size=20 --max-batches=1')->timezone('Asia/Makassar')->dailyAt('07:00')->withoutOverlapping();
