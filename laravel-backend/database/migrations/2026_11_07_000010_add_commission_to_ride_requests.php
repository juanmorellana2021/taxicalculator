<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->decimal('commission_amount', 10, 2)->nullable()->after('fare_estimate');
            $table->decimal('driver_net_amount', 10, 2)->nullable()->after('commission_amount');
        });
    }

    public function down(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->dropColumn(['commission_amount', 'driver_net_amount']);
        });
    }
};
