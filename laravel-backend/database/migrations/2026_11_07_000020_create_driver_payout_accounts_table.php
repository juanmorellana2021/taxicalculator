<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_payout_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('holder_name', 120);
            $table->string('bank_name', 80)->nullable();
            $table->text('account_number');
            $table->text('cci')->nullable();
            $table->text('yape_phone')->nullable();
            $table->text('plin_phone')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_payout_accounts');
    }
};
