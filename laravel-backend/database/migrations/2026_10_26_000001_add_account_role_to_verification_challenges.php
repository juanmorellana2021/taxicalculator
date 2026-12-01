<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('verification_challenges', function (Blueprint $table) {
            $table->string('account_role', 24)->default('driver')->after('channel');
                    $table->string('account_name', 120)->nullable()->after('account_role');
        });
    }

    public function down(): void
    {
        Schema::table('verification_challenges', function (Blueprint $table) {
            $table->dropColumn(['account_role', 'account_name']);
        });
    }
};
