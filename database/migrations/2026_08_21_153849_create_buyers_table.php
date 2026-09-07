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
        // Subclass relation for Buyer, hanging off students rather than users:
        // only a student can buy.
        Schema::create('buyers', function (Blueprint $table) {
            $table->foreignId('buyer_id')->constrained('students', 'student_id')->cascadeOnDelete();
            $table->primary('buyer_id');

            $table->string('default_delivery_location')->nullable();
            $table->text('delivery_notes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buyers');
    }
};
