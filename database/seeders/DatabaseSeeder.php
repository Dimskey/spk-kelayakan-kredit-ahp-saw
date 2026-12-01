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
            User::firstOrCreate(
                ['email' => $adminEmail],
                [
                    'name' => $adminName,
                    'password' => Hash::make($adminPassword),
                ]
            );
        }

        $this->call([
            SpkCriteriaSeeder::class,
        ]);
    }
}
