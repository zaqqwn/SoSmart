<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // Separate from availability_status: sellers decide whether they
            // are currently selling; only an administrator controls whether
            // the content is allowed on the marketplace at all.
            $table->enum('moderation_status', ['visible', 'removed'])
                ->default('visible')
                ->after('availability_status');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('moderation_status');
        });
    }
};
