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
        // Laravel's standard notifications table, unmodified. The column names are
        // fixed by the framework's DatabaseNotification model — renaming any of
        // them would break Laravel's own notification handling.
        Schema::create('notifications', function (Blueprint $table) {
            // UUID rather than auto-increment: notifications are written in bulk
            // and from queued jobs, so an id that needs no coordination with the
            // database is safer than one handed out sequentially.
            $table->uuid('id')->primary();

            // The notification class, e.g. App\Notifications\BroadcastPosted.
            // This is how one table stores many different kinds of notification.
            $table->string('type');

            // Polymorphic owner: creates notifiable_type + notifiable_id.
            // Deliberately has NO foreign key — a polymorphic column can point at
            // more than one table, so the database cannot constrain it.
            $table->morphs('notifiable');

            // JSON payload. The message and any links are rendered from this,
            // which is why one table serves every notification type.
            $table->text('data');

            // NULL means unread. The badge count is a WHERE read_at IS NULL.
            $table->timestamp('read_at')->nullable();

            // Kept, unlike the domain tables. Laravel orders the notification list
            // by created_at, and read_at means nothing without knowing when the
            // notification arrived.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
