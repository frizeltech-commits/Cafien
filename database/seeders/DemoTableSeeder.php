<?php

namespace Database\Seeders;

use App\Models\CafeTable;
use Illuminate\Database\Seeder;

class DemoTableSeeder extends Seeder
{
    /**
     * Seed development-only sample floor tables for Cafien.
     * Skipped automatically in production environments.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoTableSeeder skipped in production environment.');

            return;
        }

        $tables = [
            ['table_number' => 'T-01', 'capacity' => 2, 'location' => 'Window Bar', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Sunlit two-seat table near the front window.'],
            ['table_number' => 'T-02', 'capacity' => 2, 'location' => 'Window Bar', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Quiet two-seat table with power outlet.'],
            ['table_number' => 'T-03', 'capacity' => 4, 'location' => 'Indoor Main', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Walnut dining table in main hall.'],
            ['table_number' => 'T-04', 'capacity' => 4, 'location' => 'Indoor Main', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Central four-seat table near espresso bar.'],
            ['table_number' => 'T-05', 'capacity' => 4, 'location' => 'Indoor Main', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Spacious table suitable for laptop work.'],
            ['table_number' => 'T-06', 'capacity' => 6, 'location' => 'Lounge Corner', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Communal corner table for small groups.'],
            ['table_number' => 'T-07', 'capacity' => 2, 'location' => 'Patio', 'operational_status' => CafeTable::STATUS_ACTIVE, 'description' => 'Outdoor shaded coffee table.'],
            ['table_number' => 'T-08', 'capacity' => 4, 'location' => 'Patio', 'operational_status' => CafeTable::STATUS_MAINTENANCE, 'description' => 'Scheduled table refinishing.'],
        ];

        foreach ($tables as $item) {
            CafeTable::query()->firstOrCreate(
                ['table_number' => $item['table_number']],
                [
                    'capacity' => $item['capacity'],
                    'location' => $item['location'],
                    'operational_status' => $item['operational_status'],
                    'description' => $item['description'],
                ]
            );
        }
    }
}
