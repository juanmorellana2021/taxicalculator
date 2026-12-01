<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('role');
            $table->timestamp('driver_documents_due_at')->nullable()->after('is_admin');
        });

        DB::table('users')
            ->where('role', 'driver')
            ->whereNull('driver_documents_due_at')
            ->update(['driver_documents_due_at' => now()->addDays(30)]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'driver_documents_due_at']);
        });
    }
};
