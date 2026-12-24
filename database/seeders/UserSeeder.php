<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Optional bootstrap account. No production identities are created automatically.
     * Configure SEED_SYSTEM_ADMIN_EMAIL and SEED_SYSTEM_ADMIN_PASSWORD when a fresh install needs one.
     */
    public function run(): void
    {
        $email = env('SEED_SYSTEM_ADMIN_EMAIL');
        $password = env('SEED_SYSTEM_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('UserSeeder dilewati: set SEED_SYSTEM_ADMIN_EMAIL dan SEED_SYSTEM_ADMIN_PASSWORD bila membutuhkan akun bootstrap.');
            return;
        }

        User::query()->updateOrCreate(['email' => $email], [
            'name' => env('SEED_SYSTEM_ADMIN_NAME', 'Administrator Sistem'),
            'password' => $password,
            'role' => UserRole::SystemAdmin->value,
            'employee_id' => null,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}
