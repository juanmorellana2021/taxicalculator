<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('base_fare', 10, 2)->default(8);
            $table->decimal('per_km_rate', 10, 2)->default(3.5);
            $table->decimal('waiting_rate', 10, 2)->default(0.8);
            $table->decimal('airport_fee', 10, 2)->default(10);
            $table->decimal('terrain_factor', 4, 2)->default(1.5);
            $table->string('trip_type', 24)->default('standard');
            $table->decimal('fuel_factor', 4, 2)->default(1.15);
            $table->decimal('night_multiplier', 4, 2)->default(1.2);
            $table->unsignedSmallInteger('waiting_minutes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_settings');
    }
};