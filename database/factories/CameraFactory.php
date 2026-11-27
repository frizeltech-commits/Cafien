<?php

namespace Database\Factories;

use App\Models\Camera;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Camera>
 */
class CameraFactory extends Factory
{
    protected $model = Camera::class;

    public function definition(): array
    {
        return [
            'name' => 'Main Hall Camera '.$this->faker->unique()->numberBetween(1, 99),
            'source_type' => Camera::SOURCE_VIDEO_FILE,
            'source_path' => '../dataset/video-simulation/sample.mp4',
            'preview_image_path' => null,
            'frame_width' => null,
            'frame_height' => null,
            'status' => Camera::STATUS_OFFLINE,
            'is_active' => true,
            'last_processed_at' => null,
            'last_error' => null,
        ];
    }
}
