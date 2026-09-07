<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('broadcast_responses', function (Blueprint $table) {
            $table->id();

            // Composition: an offer has no meaning without the request it answers.
            $table->foreignId('broadcast_id')->constrained()->cascadeOnDelete();

            // Only a seller can bid. Referencing sellers rather than users means
            // a buyer-only student or an admin cannot respond.
            $table->foreignId('seller_id')->constrained('sellers', 'seller_id')->cascadeOnDelete();

            // Optional note to the buyer — "I can be there in 10 minutes".
            $table->text('message')->nullable();

            // NOT NULL even when the seller is happy with the buyer's compensation.
            // A nullable price would be ambiguous: it could mean "I accept your
            // figure" or "I forgot to enter one". Always stating a price means
            // orders.agreed_price has exactly one source.
            $table->decimal('proposed_price', 8, 2);

            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending');

            // One offer per seller per broadcast. Sellers may edit their own
            // pending response, but cannot stack a second bid on the same request.
            $table->unique(['broadcast_id', 'seller_id']);
        });

        // A broadcast may have at most ONE accepted response, otherwise a single
        // request could spawn two orders and the buyer would be charged twice.
        // The generated column is 1 for accepted rows and NULL for every other
        // row; because a UNIQUE index never treats two NULLs as duplicates, this
        // constrains only the accepted ones.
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcast_responses');
    }
};
