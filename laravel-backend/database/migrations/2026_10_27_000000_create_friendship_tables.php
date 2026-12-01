<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('friendships')) {
            Schema::create('friendships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('addressee_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('blocked_by_id')->nullable()->constrained('users')->nullOnDelete();
                // Canonical "lowerId-higherId" key so a pair can only have one row.
                $table->string('pair_key', 32)->unique();
                $table->string('status', 16)->default('pending')->index();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('friend_messages')) {
            Schema::create('friend_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('friendship_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamps();
                $table->index(['friendship_id', 'id']);
            });
        }

        if (!Schema::hasTable('friend_message_reports')) {
            Schema::create('friend_message_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('friend_message_id')->constrained()->cascadeOnDelete();
                $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['friend_message_id', 'reporter_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('friend_message_reports');
        Schema::dropIfExists('friend_messages');
        Schema::dropIfExists('friendships');
    }
};
