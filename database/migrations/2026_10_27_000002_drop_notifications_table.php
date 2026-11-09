<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The in-app notification inbox (View Notifications) was removed from scope.
 * Nothing writes or reads Laravel database notifications any more: matching
 * sellers find new requests under Available work, buyers see offers on their
 * request page, and the winning seller sees the order in Incoming orders.
 * Phone alerts use Web Push (push_subscriptions), not this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('notifications');
    }

    /** Recreates Laravel's standard table exactly as the original migration did. */
    public function down(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }
};
