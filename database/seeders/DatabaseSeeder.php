<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = trim((string) env('SEED_ADMIN_EMAIL', ''));
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', '');
        $adminName = trim((string) env('SEED_ADMIN_NAME', 'Analis Kredit B2B')) ?: 'Analis Kredit B2B';

        if ($adminEmail !== '' && $adminPassword !== '') {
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
        }

        $managerEmail = trim((string) env('SEED_MANAGER_EMAIL', ''));
        $managerPassword = (string) env('SEED_MANAGER_PASSWORD', '');
        $managerName = trim((string) env('SEED_MANAGER_NAME', 'Manager Kredit B2B')) ?: 'Manager Kredit B2B';

        if ($managerEmail !== '' && $managerPassword !== '') {
            User::firstOrCreate(
                ['email' => $managerEmail],
                [
                    'name' => $managerName,
                    'password' => Hash::make($managerPassword),
                    'role' => User::ROLE_MANAGER,
                ]
            );
        }

        $this->call([
            SpkCriteriaSeeder::class,
        ]);
    }
}
