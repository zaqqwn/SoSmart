<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();

            // Composition: a listing cannot exist without the seller who offers it,
            // so it dies with them. Referencing sellers rather than users means a
            // non-seller cannot own a listing.
            $table->foreignId('seller_id')->constrained('sellers', 'seller_id')->cascadeOnDelete();

            // Aggregation: a category groups listings but does not own them.
            // RESTRICT refuses to delete a category that still has listings.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            $table->string('title', 150);
            $table->text('description');

            // DECIMAL, never FLOAT. Money must be exact; binary floating point
            // cannot represent values like 0.10 and errors compound when summed.
            $table->decimal('price', 8, 2);

            // "per hour", "per trip", "per item". Nullable — a product is just a price.
            $table->string('price_unit', 30)->nullable();

            // Path to the uploaded file on disk. The image itself is never in the database.
            $table->string('image_path')->nullable();

            // Toggled by hand by the seller. There is deliberately no stock table.
            $table->enum('availability_status', ['available', 'unavailable'])
                  ->default('available');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
