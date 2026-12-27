<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Models\AiAccount;
use Illuminate\Database\Seeder;

class AiAccountSeeder extends Seeder
{
    /**
     * Seed the 4 Google AI Pro failover pool accounts.
     */
    public function run(): void
    {
        $basePath = rtrim((string) config('kantor.accounts_base'), '/');

        foreach (range(1, 4) as $number) {
            AiAccount::query()->firstOrCreate(
                ['priority' => $number],
                [
                    'name' => "Akun Pro {$number}",
                    'email_label' => "google-ai-pro-{$number}@gmail.com",
                    'home_dir' => "{$basePath}/acc{$number}",
                    'status' => AccountStatus::Active,
                    'cooldown_until' => null,
                    'last_error' => null,
                    'total_runs' => 0,
                    'total_tokens_used' => 0,
                ],
            );
        }
    }
}
