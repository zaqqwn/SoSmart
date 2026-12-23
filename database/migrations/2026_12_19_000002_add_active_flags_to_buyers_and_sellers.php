<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Switchable roles (19 December 2026). A student chooses Buy, Sell or Both at
 * registration and can turn either role off or on later in their profile.
 *
 * Turning a role off never deletes its row: past orders, payments and reviews
 * point at it. The flag only stops new activity in that role. Existing rows
 * stay active, so nothing changes for students who registered before this.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('buyers', function (Blueprint $table) {
            $table->boolean('buyerActive')->default(true);
        });

        Schema::table('sellers', function (Blueprint $table) {
            $table->boolean('sellerActive')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('buyers', fn (Blueprint $table) => $table->dropColumn('buyerActive'));
        Schema::table('sellers', fn (Blueprint $table) => $table->dropColumn('sellerActive'));
    }
};
