<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('circuit_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('selected_board', 32)->nullable();
            $table->boolean('is_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('circuit_xp_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ride_request_id')->constrained()->cascadeOnDelete();
            $table->string('board', 32);
            $table->unsignedSmallInteger('xp');
            $table->timestamps();
            $table->unique(['user_id', 'ride_request_id']);
            $table->index(['user_id', 'board', 'created_at']);
        });

        Schema::table('ride_requests', function (Blueprint $table) {
            $table->string('passenger_circuit_board', 32)->nullable()->after('fare_estimate');
            $table->string('driver_circuit_board', 32)->nullable()->after('passenger_circuit_board');
        });
    }

    public function down(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->dropColumn(['passenger_circuit_board', 'driver_circuit_board']);
        });

        Schema::dropIfExists('circuit_xp_entries');
        Schema::dropIfExists('circuit_profiles');
    }
};