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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // RESTRICT, not CASCADE: an order is a financial record and the seller
            // needs their transaction history. Suspend a user via account_status
            // rather than deleting one who has traded.
            $table->foreignId('buyer_id')->constrained('buyers', 'buyer_id')->restrictOnDelete();

            // The other party to the transaction. Stored, not derived: the fulfilling
            // seller is fixed once the order exists — a listing never changes owner
            // and a closed broadcast never reopens. Deriving it would mean a
            // five-table COALESCE join on every seller-facing screen.
            $table->foreignId('seller_id')->constrained('sellers', 'seller_id')->restrictOnDelete();

            // An order originates from EITHER a listing OR a broadcast, never both
            // and never neither. Both are nullable so each can be the absent one;
            // the CHECK constraint below is what makes it exclusive.
            //
            // RESTRICT rather than SET NULL is deliberate — nulling one of these
            // would leave both null and break the very constraint that guards them.
            $table->foreignId('listing_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('broadcast_id')->nullable()->constrained()->restrictOnDelete();

            $table->unsignedInteger('quantity')->default(1);

            // Snapshot of the price at the moment of agreement. Deliberately NOT
            // read from listings.price, which the seller can change afterwards —
            // that would silently rewrite the value of historical orders.
            $table->decimal('agreed_price', 8, 2);

            $table->text('notes')->nullable();

            $table->enum('status', ['pending', 'accepted', 'in_progress', 'delivered', 'completed', 'cancelled'])
                  ->default('pending');

            $table->timestamp('order_date')->useCurrent();

            // Set when the seller marks delivery. The scheduled auto-complete job
            // measures the buyer-confirmation window from this column — with no
            // updated_at, the elapsed time is recorded nowhere else.
            $table->timestamp('delivered_at')->nullable();
        });

        // Laravel's Blueprint has no check() method, so this is raw SQL.
        // (A IS NULL) <> (B IS NULL) is exclusive-or: true only when exactly
        // one of the two is set. MySQL enforces CHECK from 8.0.16 onward.
        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_source_xor
            CHECK ((listing_id IS NULL) <> (broadcast_id IS NULL))
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Dropping the table removes its check constraint with it.
        Schema::dropIfExists('orders');
    }
};
