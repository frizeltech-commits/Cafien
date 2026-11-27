<?php

namespace Database\Factories;

use App\Models\CafeTable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CafeTable>
 */
class CafeTableFactory extends Factory
{
    protected $model = CafeTable::class;

    public function definition(): array
    {
        return [
            'table_number' => 'T-'.$this->faker->unique()->numberBetween(10, 99),
            'capacity' => $this->faker->randomElement([2, 4, 6]),
            'location' => $this->faker->randomElement(['Indoor Main', 'Window Bar', 'Lounge Corner', 'Patio']),
            'operational_status' => CafeTable::STATUS_ACTIVE,
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}
