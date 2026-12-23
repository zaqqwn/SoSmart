<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Telegram chat the SoSmart bot sends a student's notifications to
 * (19 December 2026). Null until the student links Telegram, which is required
 * before they can use the marketplace.
 *
 * Not unique: one phone may be linked to several accounts (the demo links every
 * seeded account to the presenter's own Telegram).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('telegramChatID', 32)->nullable()->after('userEmail');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('telegramChatID');
        });
    }
};
