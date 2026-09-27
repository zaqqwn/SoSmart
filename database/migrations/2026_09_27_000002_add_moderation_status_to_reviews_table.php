<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            // A tombstone rather than deletion: the abusive text disappears,
            // but UNIQUE(order_id) still prevents the same order being used
            // to submit another review after moderation.
            $table->enum('moderation_status', ['visible', 'removed'])
                ->default('visible')
                ->after('review_date');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('moderation_status');
        });
    }
};
