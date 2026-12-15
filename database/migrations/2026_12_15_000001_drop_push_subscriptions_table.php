<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phone notifications (Web Push) were removed on 15 December 2026, so the table
 * that stored each browser's push subscription goes too. Urgent requests still
 * reach sellers through the Available work page and its navigation count.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }

    public function down(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('userID')->on('users')->cascadeOnDelete();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key', 255);
            $table->string('auth_token', 255);
            $table->timestamp('subscribed_at')->useCurrent();
        });
    }
};
