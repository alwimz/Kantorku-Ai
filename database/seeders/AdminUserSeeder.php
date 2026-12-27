<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the single owner administrator account for Kantor AI.
     */
    public function run(): void
    {
        $adminConfig = config('kantor.admin');

        $admin = User::query()->firstOrNew([
            'email' => (string) $adminConfig['email'],
        ]);

        if (! $admin->exists || trim((string) $admin->name) === '') {
            $admin->name = (string) $adminConfig['name'];
        }
        $admin->is_admin = true;

        if (! $admin->exists) {
            $admin->password = (string) $adminConfig['password'];
            $admin->email_verified_at = now();
        }

        $admin->save();
    }
}
