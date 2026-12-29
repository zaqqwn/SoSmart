<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "closed" did not say why a request closed. A seller accepting it is the only
 * reason, so the stored value now says that, the same word the screens use.
 *
 * MySQL refuses to drop an ENUM value that rows still use, so each direction
 * allows both words, moves the rows, then removes the old word.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rename('closed', 'accepted');
    }

    public function down(): void
    {
        $this->rename('accepted', 'closed');
    }

    private function rename(string $from, string $to): void
    {
        $this->allow("'active','{$from}','{$to}','expired'");

        DB::table('urgent_requests')->where('urgentReqStatus', $from)->update(['urgentReqStatus' => $to]);

        $this->allow("'active','{$to}','expired'");
    }

    private function allow(string $values): void
    {
        DB::statement("ALTER TABLE urgent_requests MODIFY urgentReqStatus ENUM({$values}) NOT NULL DEFAULT 'active'");
    }
};
