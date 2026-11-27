<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')
                ->constrained('cameras')
                ->cascadeOnDelete();
            $table->foreignId('table_id')
                ->constrained('tables')
                ->cascadeOnDelete();
            // Normalized polygon coordinates [{ "x": 0..1, "y": 0..1 }, ...] (min 3 points).
            $table->json('polygon_points');
            $table->string('label', 80)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['camera_id', 'table_id']);
            $table->index(['camera_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_regions');
    }
};
