<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Models\AiAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiAccount>
 */
class AiAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $priority = fake()->unique()->numberBetween(1, 999);

        return [
            'name' => 'Akun Pro '.$priority,
            'email_label' => 'pro'.$priority.'@gmail.com',
            'home_dir' => '/srv/kantor-ai/accounts/acc'.$priority,
            'priority' => $priority,
            'status' => AccountStatus::Active,
            'cooldown_until' => null,
            'last_error' => null,
            'total_runs' => 0,
            'total_tokens_used' => 0,
        ];
    }

    public function cooldown(int $minutes = 60): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::Cooldown,
            'cooldown_until' => now()->addMinutes($minutes),
            'last_error' => 'RESOURCE_EXHAUSTED: HTTP 429 quota reached',
        ]);
    }

    public function authRequired(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::AuthRequired,
            'last_error' => 'Authentication required: OAuth token expired',
        ]);
    }
}
