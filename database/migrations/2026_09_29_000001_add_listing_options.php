<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('price', 8, 2);

            // One listing cannot offer the same named choice twice.
            $table->unique(['listing_id', 'name']);
        });

        Schema::table('orders', function (Blueprint $table) {
            // Snapshot the buyer's choice. The option row may be edited later,
            // but a historical order must keep the wording agreed at checkout.
            $table->string('selected_option', 100)->nullable()->after('agreed_price');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('selected_option');
        });

        Schema::dropIfExists('listing_options');
    }
};
