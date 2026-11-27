<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occupancy_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')
                ->constrained('tables')
                ->cascadeOnDelete();
            $table->foreignId('camera_id')
                ->nullable()
                ->constrained('cameras')
                ->nullOnDelete();
            $table->string('previous_status', 24)->nullable();
            $table->string('status', 24)->index();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->timestamp('detected_at')->index();
            $table->timestamp('source_timestamp')->nullable();
            $table->timestamps();

            $table->index(['table_id', 'detected_at']);
            $table->index(['detected_at', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupancy_logs');
    }
};
