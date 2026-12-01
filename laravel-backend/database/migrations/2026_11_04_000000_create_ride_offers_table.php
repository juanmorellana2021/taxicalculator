<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ride_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ride_request_id')->constrained('ride_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('sender_role', 12);
            $table->decimal('amount', 10, 2);
            $table->string('status', 16)->default('pending');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index(['ride_request_id', 'status']);
            $table->index(['ride_request_id', 'sender_role', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ride_offers');
    }
};
