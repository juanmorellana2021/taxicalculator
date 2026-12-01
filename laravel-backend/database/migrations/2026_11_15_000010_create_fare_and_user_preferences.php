<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fare_recommendations', function (Blueprint $table) {
            $table->id();
            $table->json('rates');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedInteger('meter_version')->default(1);
            $table->timestamps();
        });
        DB::table('fare_recommendations')->insert([
            'id' => 1,
            'rates' => json_encode([
                'baseFare' => 8, 'perKmRate' => 3.5, 'waitingRate' => 0.8, 'airportFee' => 10,
                'terrainFactor' => 1.5, 'tripType' => 'standard', 'fuelFactor' => 1.15,
                'nightMultiplier' => 1.2, 'waitingMinutes' => 0,
            ], JSON_THROW_ON_ERROR),
            'version' => 1,
            'meter_version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::create('user_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('theme', 10)->nullable();
            $table->json('driver_rates')->nullable();
            $table->unsignedInteger('meter_version_seen')->nullable();
            $table->unsignedTinyInteger('circuit_level_seen')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_preferences');
        Schema::dropIfExists('fare_recommendations');
    }
};
