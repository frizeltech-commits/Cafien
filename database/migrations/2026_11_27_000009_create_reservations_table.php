<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('reservation_code', 24)->unique();
            $table->date('reservation_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('guest_count');
            $table->string('status', 24)->default('pending')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['reservation_date', 'status']);
            $table->index(['user_id', 'reservation_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
