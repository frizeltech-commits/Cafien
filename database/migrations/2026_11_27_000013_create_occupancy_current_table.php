<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupancy_current', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')
                ->unique()
                ->constrained('tables')
                ->cascadeOnDelete();
            $table->foreignId('camera_id')
                ->nullable()
                ->constrained('cameras')
                ->nullOnDelete();
            $table->string('status', 24)->default('unknown')->index();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->timestamp('detected_at')->nullable()->index();
            $table->timestamp('source_timestamp')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupancy_current');
    }
};
