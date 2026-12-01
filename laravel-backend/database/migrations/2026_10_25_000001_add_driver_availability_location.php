<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('driver_settings', function (Blueprint $table) {
            $table->boolean('is_available')->default(false)->after('user_id');
            $table->decimal('current_latitude', 10, 7)->nullable()->after('is_available');
            $table->decimal('current_longitude', 10, 7)->nullable()->after('current_latitude');
            $table->timestamp('location_updated_at')->nullable()->after('current_longitude');
            $table->index(['is_available', 'location_updated_at'], 'driver_settings_availability_updated_idx');
        });
    }

    public function down(): void
    {
        Schema::table('driver_settings', function (Blueprint $table) {
            $table->dropIndex('driver_settings_availability_updated_idx');
            $table->dropColumn(['is_available', 'current_latitude', 'current_longitude', 'location_updated_at']);
        });
    }
};