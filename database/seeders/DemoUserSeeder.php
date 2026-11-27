<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\UserRole;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Seed development-only demo accounts for Cafien roles.
     * Never runs automatically in production environments.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoUserSeeder skipped in production environment.');

            return;
        }

        $accounts = [
            [
                'name' => 'Alya Pranata',
                'email' => 'owner@cafien.test',
                'password' => 'CafienOwner!2026',
                'role' => UserRole::OWNER,
            ],
            [
                'name' => 'Dimas Wijaya',
                'email' => 'admin@cafien.test',
                'password' => 'CafienAdmin!2026',
                'role' => UserRole::ADMIN,
            ],
            [
                'name' => 'Raka Santoso',
                'email' => 'staff@cafien.test',
                'password' => 'CafienStaff!2026',
                'role' => UserRole::STAFF,
            ],
            [
                'name' => 'Nadia Kusuma',
                'email' => 'customer@cafien.test',
                'password' => 'CafienGuest!2026',
                'role' => UserRole::CUSTOMER,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);

            if (! $user->exists) {
                $user->name = $account['name'];
                $user->password = Hash::make($account['password']);
                $user->email_verified_at = now();
                $user->save();
            }

            $user->assignRole($account['role']);
        }
    }
}
