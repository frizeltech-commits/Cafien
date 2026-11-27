<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\UserRole;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (UserRole::definitions() as $slug => $meta) {
            Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $meta['name'],
                    'description' => $meta['description'],
                ]
            );
        }
    }
}
