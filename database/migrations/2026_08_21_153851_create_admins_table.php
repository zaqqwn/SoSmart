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
        // Subclass relation for Admin. staff_id is mandatory and unique: every admin
        // is a real member of staff, and no two share an ID.
        Schema::create('admins', function (Blueprint $table) {
            $table->foreignId('admin_id')->constrained('users')->cascadeOnDelete();
            $table->primary('admin_id');

            $table->string('staff_id', 50)->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
