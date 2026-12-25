<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The system was renamed SoSmart (Student Marketplace with Urgent Request
 * System) on 12 November 2026, and its Emergency Broadcast feature became the
 * Urgent Request. This renames the table and the order's source column to
 * match. Rows are kept: it is a rename, not a rebuild.
 *
 * MySQL refuses to rename a column that a CHECK constraint or foreign key
 * uses, so those are dropped first and recreated under the new names.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_source_xor');

        Schema::table('orders', function (Blueprint $table) {
            // The UNIQUE index also serves the foreign key (MySQL dropped the
            // separate key index when UNIQUE was added), so there is no third index.
            $table->dropForeign(['broadcast_id']);
            $table->dropUnique(['broadcast_id']);
        });

        Schema::table('broadcasts', function (Blueprint $table) {
            $table->dropForeign(['buyer_id']);
            $table->dropForeign(['category_id']);
            $table->dropIndex('broadcasts_buyer_id_foreign');
            $table->dropIndex('broadcasts_category_id_foreign');
        });

        Schema::rename('broadcasts', 'urgent_requests');

        Schema::table('urgent_requests', function (Blueprint $table) {
            $table->foreign('buyer_id')->references('buyer_id')->on('buyers')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('broadcast_id', 'urgent_request_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            // One urgent request becomes at most one order (first seller wins).
            $table->unique('urgent_request_id');
            $table->foreign('urgent_request_id')->references('id')->on('urgent_requests')->restrictOnDelete();
        });

        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_source_xor
            CHECK ((listing_id IS NULL) <> (urgent_request_id IS NULL))
        ');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_source_xor');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['urgent_request_id']);
            $table->dropUnique(['urgent_request_id']);
        });

        Schema::table('urgent_requests', function (Blueprint $table) {
            $table->dropForeign(['buyer_id']);
            $table->dropForeign(['category_id']);
            $table->dropIndex('urgent_requests_buyer_id_foreign');
            $table->dropIndex('urgent_requests_category_id_foreign');
        });

        Schema::rename('urgent_requests', 'broadcasts');

        Schema::table('broadcasts', function (Blueprint $table) {
            $table->foreign('buyer_id')->references('buyer_id')->on('buyers')->cascadeOnDelete();
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('urgent_request_id', 'broadcast_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unique('broadcast_id');
            $table->foreign('broadcast_id')->references('id')->on('broadcasts')->restrictOnDelete();
        });

        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_source_xor
            CHECK ((listing_id IS NULL) <> (broadcast_id IS NULL))
        ');
    }
};
