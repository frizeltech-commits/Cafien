<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupancy_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')
                ->nullable()
                ->constrained('cameras')
                ->nullOnDelete();
            $table->timestamp('recorded_at')->index();
            $table->unsignedSmallInteger('total_active_tables');
            $table->unsignedSmallInteger('occupied_tables');
            $table->unsignedSmallInteger('available_tables');
            $table->unsignedSmallInteger('unknown_tables')->default(0);
            $table->decimal('occupancy_percentage', 5, 2);
            $table->string('crowd_level', 24)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupancy_snapshots');
    }
};
