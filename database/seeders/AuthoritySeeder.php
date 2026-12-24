<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\AuthorityAssignment;
use App\Models\User;
use Illuminate\Database\Seeder;

class AuthoritySeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SEED_AUTHORITY_EMAIL');
        if (! $email) return;

        $official = User::query()->where('email', $email)->where('role', UserRole::PejabatBerwenang->value)->first();
        if (! $official) {
            $this->command?->warn('AuthoritySeeder dilewati: akun pejabat berwenang tidak ditemukan.');
            return;
        }

        AuthorityAssignment::query()->updateOrCreate(
            ['user_id' => $official->id, 'proposal_type_id' => null, 'capacity' => env('SEED_AUTHORITY_CAPACITY', 'Pejabat Berwenang')],
            ['legal_basis' => env('SEED_AUTHORITY_LEGAL_BASIS'), 'starts_at' => today()->startOfYear(), 'ends_at' => null, 'is_active' => true]
        );
    }
}
