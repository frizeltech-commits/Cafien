<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cameras', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('source_type', 24)->default('video_file')->index();
            // Internal video file path or RTSP stream URL. Never expose to public endpoints.
            $table->string('source_path', 500);
            // Private storage path (local disk) for admin-only ROI calibration preview frame.
            $table->string('preview_image_path', 500)->nullable();
            $table->unsignedInteger('frame_width')->nullable();
            $table->unsignedInteger('frame_height')->nullable();
            $table->string('status', 24)->default('offline')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_processed_at')->nullable()->index();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cameras');
    }
};
