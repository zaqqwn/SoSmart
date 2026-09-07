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
        // Created before orders, which carries a nullable foreign key to this table.
        Schema::create('broadcasts', function (Blueprint $table) {
            $table->id();

            // Composition: an urgent request has no meaning without the buyer
            // who raised it.
            $table->foreignId('buyer_id')->constrained('buyers', 'buyer_id')->cascadeOnDelete();

            // The only thing the buyer must choose. It is also the routing key:
            // only sellers with a listing in this category are notified.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();

            // Optional. Nothing forces the buyer to explain the request.
            $table->text('description')->nullable();

            // Optional. NULL means "make me an offer"; a value is an opening price
            // the seller may still counter with proposed_price on their response.
            $table->decimal('compensation', 8, 2)->nullable();

            $table->enum('status', ['active', 'closed', 'expired'])->default('active');

            // Set by the database, never supplied by the buyer: every broadcast
            // lives 5 minutes. Urgency defines this feature, so the window is a
            // system rule rather than a user choice.
            $table->timestamp('expires_at')->default(DB::raw('(NOW() + INTERVAL 5 MINUTE)'));
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('broadcasts');
    }
};
