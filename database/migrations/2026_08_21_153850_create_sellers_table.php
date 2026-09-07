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
        // Subclass relation for Seller. Because the row only exists for actual
        // sellers, is_available can be NOT NULL — an integrity rule a single
        // users table could not enforce.
        Schema::create('sellers', function (Blueprint $table) {
            $table->foreignId('seller_id')->constrained('students', 'student_id')->cascadeOnDelete();
            $table->primary('seller_id');

            $table->string('qr_code_path')->nullable();
            $table->boolean('is_available')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sellers');
    }
};
