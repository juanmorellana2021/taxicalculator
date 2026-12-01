<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->boolean('is_circuit_ride')->default(false)->after('driver_circuit_board');
            $table->unsignedTinyInteger('circuit_level')->nullable()->after('is_circuit_ride');
            $table->json('circuit_stops')->nullable()->after('circuit_level');
            $table->unsignedTinyInteger('circuit_stops_completed')->default(0)->after('circuit_stops');
        });
    }

    public function down(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->dropColumn(['is_circuit_ride', 'circuit_level', 'circuit_stops', 'circuit_stops_completed']);
        });
    }
};