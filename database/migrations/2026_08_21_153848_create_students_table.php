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
        // Intermediate subclass. Student and Admin are disjoint subtypes of User;
        // Buyer and Seller are overlapping subtypes of Student, not of User.
        Schema::create('students', function (Blueprint $table) {
            // Primary key and foreign key at once: the 1:1 with users is structural.
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->primary('student_id');

            // Matric number: a natural key issued by UiTM. NOT NULL, because every
            // row in this table is by definition a student. VARCHAR, not INT — it is
            // an identifier, never a quantity, and integers strip leading zeros.
            $table->string('matric_no', 15)->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
