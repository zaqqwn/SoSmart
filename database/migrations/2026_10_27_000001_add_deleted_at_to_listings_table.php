<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seller soft delete for UC "Manage Product and Service".
 *
 * Deleting a listing records WHEN the seller withdrew it instead of removing
 * the row. orders.listing_id is RESTRICT, so a hard delete was only ever
 * possible for a listing nobody had bought; a tombstone lets every listing be
 * deleted while each order keeps pointing at what was actually bought.
 *
 * This is a separate fact from availability_status (the seller's Pause) and
 * moderation_status (the administrator's Remove), so neither can undo it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable()->after('moderation_status');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });
    }
};
