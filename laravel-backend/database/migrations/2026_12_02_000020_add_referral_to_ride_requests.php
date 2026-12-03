<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->foreignId('referrer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('referral_commission_amount', 10, 2)->default(0);
            $table->index('referrer_id');
        });
    }

    public function down(): void
    {
        Schema::table('ride_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referrer_id');
            $table->dropColumn('referral_commission_amount');
        });
    }
};
