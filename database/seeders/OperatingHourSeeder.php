<?php

namespace Database\Seeders;

use App\Models\OperatingHour;
use Illuminate\Database\Seeder;

class OperatingHourSeeder extends Seeder
{
    public function run(): void
    {
        $days = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            7 => 'Sunday',
        ];

        foreach ($days as $isoDay => $name) {
            OperatingHour::query()->firstOrCreate(
                ['day_of_week' => $isoDay],
                [
                    'day_name' => $name,
                    'open_time' => '07:00:00',
                    'close_time' => '22:00:00',
                    'is_closed' => false,
                ]
            );
        }
    }
}
