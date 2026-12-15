<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = strtolower(trim((string) env('SEED_ADMIN_EMAIL', 'admin@mail.com'))) ?: 'admin@mail.com';
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'password123') ?: 'password123';
        $adminName = trim((string) env('SEED_ADMIN_NAME', 'Analis Kredit B2B')) ?: 'Analis Kredit B2B';

        $adminUser = User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
                'role' => User::ROLE_ADMIN,
            ]
        );
        if ($adminUser->role !== User::ROLE_ADMIN) {
            $adminUser->update(['role' => User::ROLE_ADMIN]);
        }

        $managerEmail = strtolower(trim((string) env('SEED_MANAGER_EMAIL', 'manager@mail.com'))) ?: 'manager@mail.com';
        $managerPassword = (string) env('SEED_MANAGER_PASSWORD', 'password') ?: 'password123';
        $managerName = trim((string) env('SEED_MANAGER_NAME', 'Manager Kredit B2B')) ?: 'Manager Kredit B2B';

        $managerUser = User::firstOrCreate(
            ['email' => $managerEmail],
            [
                'name' => $managerName,
                'password' => Hash::make($managerPassword),
                'role' => User::ROLE_MANAGER,
            ]
        );
        if ($managerUser->role !== User::ROLE_MANAGER) {
            $managerUser->update(['role' => User::ROLE_MANAGER]);
        }

        $this->call([
            SpkCriteriaSeeder::class,
        ]);
    }
}
