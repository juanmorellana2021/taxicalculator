<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coin_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ride_request_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount');
            $table->string('reason', 40);
            $table->string('reward_key', 80);
            $table->timestamps();
            $table->unique(['user_id', 'reward_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_entries');
    }
};
