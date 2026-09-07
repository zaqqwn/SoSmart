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
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();

            // Composition: the review belongs to the order and dies with it.
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // One review per order. This is what stops rating inflation — a buyer
            // cannot review the same transaction repeatedly to lift a seller's score.
            $table->unique('order_id');

            // No buyer_id or seller_id here: both parties are reachable through
            // the order, and storing them would duplicate facts the order owns.
            $table->unsignedTinyInteger('rating');

            // Optional. A star rating with no words is still a valid review.
            $table->text('review_text')->nullable();

            $table->timestamp('review_date')->useCurrent();
        });

        // TINYINT would otherwise accept 0 to 255. The domain is 1 to 5, and the
        // database should refuse anything else rather than trusting validation.
        DB::statement('
            ALTER TABLE reviews
            ADD CONSTRAINT reviews_rating_range
            CHECK (rating BETWEEN 1 AND 5)
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
