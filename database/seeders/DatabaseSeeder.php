<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            SettingSeeder::class,
            OperatingHourSeeder::class,
        ]);

        if (app()->environment(['local', 'development'])) {
            $this->call([
                DemoUserSeeder::class,
                DemoCatalogSeeder::class,
                DemoTableSeeder::class,
            ]);
        }
    }
}
