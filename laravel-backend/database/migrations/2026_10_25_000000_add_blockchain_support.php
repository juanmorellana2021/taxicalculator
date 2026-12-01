<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('blockchain_transactions')) {
            Schema::create('blockchain_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('trip_id')->nullable();
                $table->string('tx_hash')->unique()->nullable();
                $table->decimal('amount_altq', 20, 6);
                $table->enum('status', ['pending', 'confirmed', 'failed'])->default('pending');
                $table->text('error_message')->nullable();
                $table->string('recipient_wallet')->nullable();
                $table->timestamps();
                $table->index('user_id');
                $table->index('trip_id');
                $table->index('status');
                $table->index('created_at');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('trip_id')->references('id')->on('trips')->onDelete('set null');
            });
        }

        if (!Schema::hasColumn('users', 'solana_wallet')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('solana_wallet')->nullable()->after('email_verified_at');
            });
        }
        if (!Schema::hasColumn('users', 'altq_balance')) {
            Schema::table('users', function (Blueprint $table) {
                $table->decimal('altq_balance', 20, 6)->default(0)->after('solana_wallet');
            });
        }

        if (!Schema::hasColumn('trips', 'reward_altq')) {
            Schema::table('trips', function (Blueprint $table) {
                $table->decimal('reward_altq', 20, 6)->default(0)->after('suggested_fare');
            });
        }
        if (!Schema::hasColumn('trips', 'blockchain_tx_hash')) {
            Schema::table('trips', function (Blueprint $table) {
                $table->string('blockchain_tx_hash')->nullable()->after('reward_altq');
            });
        }
        if (!Schema::hasColumn('trips', 'blockchain_status')) {
            Schema::table('trips', function (Blueprint $table) {
                $table->enum('blockchain_status', ['pending', 'confirmed', 'failed'])->default('pending')->after('blockchain_tx_hash');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('blockchain_transactions');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['solana_wallet', 'altq_balance']);
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropColumn(['reward_altq', 'blockchain_tx_hash', 'blockchain_status']);
        });
    }
};
