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
        // Created before listings and broadcasts, which both hold a foreign key
        // to this table.
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);

            // URL-safe form of name, used in routes such as /listings/food-runner.
            // Unique because it identifies the category in a URL.
            $table->string('slug', 100)->unique();

            // Icon key from the design system (food, print, car, box) — not a file path.
            $table->string('icon', 50)->nullable();

            // The only place the schema records service vs product. This is what
            // lets listings hold both in one table.
            $table->enum('type', ['service', 'product'])->default('service');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
