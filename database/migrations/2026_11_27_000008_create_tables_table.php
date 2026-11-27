<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->id();
            $table->string('table_number', 32)->unique();
            $table->unsignedSmallInteger('capacity');
            $table->string('location', 80);
            // Strictly operational condition: active | inactive | maintenance
            // Kept completely separate from AI occupancy and reservations.
            $table->string('operational_status', 24)->default('active')->index();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['operational_status', 'capacity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
