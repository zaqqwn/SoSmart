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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Composition: the payment record belongs to the order and dies with it.
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // This is what makes Order→Payment a true 1:1 rather than 1:many.
            // Without it the schema would permit two payment rows for one order.
            $table->unique('order_id');

            // Path to the uploaded DuitNow transfer receipt, and the only thing the
            // buyer supplies. There is deliberately no amount column: the sum owed
            // is quantity × agreed_price on the order, and a buyer-entered figure
            // would be an unverified claim that could disagree with it.
            $table->string('receipt_path');

            // Set by the seller after confirming the transfer in their own banking
            // app. The receipt is evidence for dispute resolution, not the check.
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');

            // Stamped on verification. That same event advances the order to
            // in_progress, so the seller never starts work on an unpaid order.
            $table->timestamp('verified_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
