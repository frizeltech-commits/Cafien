<?php

use App\Support\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 32)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        $now = now();

        foreach (UserRole::definitions() as $slug => $meta) {
            DB::table('roles')->insert([
                'name' => $meta['name'],
                'slug' => $slug,
                'description' => $meta['description'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
