<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_settings', function (Blueprint $table) {
            $table->string('vehicle_type', 40)->nullable();
            $table->string('vehicle_make', 60)->nullable();
            $table->string('vehicle_model', 60)->nullable();
            $table->unsignedSmallInteger('vehicle_year')->nullable();
            $table->string('vehicle_color', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('driver_settings', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'vehicle_make', 'vehicle_model', 'vehicle_year', 'vehicle_color']);
        });
    }
};
