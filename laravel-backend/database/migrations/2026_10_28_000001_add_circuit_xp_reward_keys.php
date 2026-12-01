<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circuit_xp_entries', function (Blueprint $table) {
            $table->string('reward_key', 64)->default('ride')->after('xp');
            $table->dropUnique(['user_id', 'ride_request_id']);
            $table->unique(['user_id', 'ride_request_id', 'reward_key']);
        });
    }

    public function down(): void
    {
        Schema::table('circuit_xp_entries', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'ride_request_id', 'reward_key']);
            $table->dropColumn('reward_key');
            $table->unique(['user_id', 'ride_request_id']);
        });
    }
};