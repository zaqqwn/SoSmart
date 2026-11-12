<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Emergency Broadcast becomes "buyer names a price, first seller accepts".
 *
 * Sellers no longer send their own offers, so broadcast_responses has
 * nothing left to store. The rule it enforced — one request can produce at
 * most one order — moves onto orders.broadcast_id as a UNIQUE index. MySQL
 * lets a UNIQUE column hold many NULLs, so listing orders are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unique('broadcast_id');
        });

        Schema::dropIfExists('broadcast_responses');
    }

    public function down(): void
    {
        Schema::create('broadcast_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('broadcast_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('sellers', 'seller_id')->cascadeOnDelete();
            $table->text('message')->nullable();
            $table->decimal('proposed_price', 8, 2);
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending');
            $table->unique(['broadcast_id', 'seller_id']);
        });

        DB::statement("
            ALTER TABLE broadcast_responses
            ADD COLUMN accepted_marker TINYINT UNSIGNED
                GENERATED ALWAYS AS (IF(status = 'accepted', 1, NULL)) STORED
        ");
        DB::statement('
            ALTER TABLE broadcast_responses
            ADD CONSTRAINT broadcast_responses_one_accepted
            UNIQUE (broadcast_id, accepted_marker)
        ');

        // The foreign key needs an index of its own before the unique one goes.
        Schema::table('orders', function (Blueprint $table) {
            $table->index('broadcast_id');
            $table->dropUnique(['broadcast_id']);
        });
    }
};
