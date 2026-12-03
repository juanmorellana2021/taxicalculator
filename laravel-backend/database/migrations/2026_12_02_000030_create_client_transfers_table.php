<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('driver_client_id')->constrained('driver_clients')->cascadeOnDelete();
            $table->foreignId('from_driver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('to_driver_id')->constrained('users')->cascadeOnDelete();
            // Informational: the sale is settled between drivers, the app does not move money.
            $table->decimal('price', 10, 2)->nullable();
            $table->string('status', 16)->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['to_driver_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_transfers');
    }
};
