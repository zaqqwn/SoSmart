<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Renames the domain schema to the names on the ERD (14 December 2026):
 * listings becomes items, and every column takes the ERD's camelCase name
 * (users.id -> userID, listings.title -> itemTitle, orders.status ->
 * orderStatus, ...). Rows are kept: it is a rename, not a rebuild.
 *
 * MySQL refuses to rename a column that a CHECK constraint uses, and a
 * foreign key keeps its old name after a rename. So every foreign key and
 * CHECK is dropped first and recreated under the new names afterwards.
 *
 * Laravel's own tables (sessions, cache, jobs) and push_subscriptions'
 * columns keep their framework names; push_subscriptions.user_id now points
 * at users.userID.
 */
return new class extends Migration
{
    // --- TABLES (old => new) ---
    private const TABLES = [
        'listings'        => 'items',
        'listing_options' => 'item_options',
    ];

    // --- COLUMNS, keyed by the NEW table name (old => new) ---
    private const COLUMNS = [
        'users' => [
            'id'                => 'userID',
            'name'              => 'userName',
            'email'             => 'userEmail',
            'email_verified_at' => 'userVerifiedAt',
            'password'          => 'userPass',
            'account_status'    => 'accountStatus',
        ],
        'students' => [
            'student_id' => 'studentID',
            'matric_no'  => 'matricNo',
        ],
        'buyers' => [
            'buyer_id'                  => 'buyerID',
            'default_delivery_location' => 'defaultLocation',
            'delivery_notes'            => 'deliveryNotes',
        ],
        'sellers' => [
            'seller_id'    => 'sellerID',
            'qr_code_path' => 'qrCodePath',
            'is_available' => 'isAvailable',
        ],
        'admins' => [
            'admin_id' => 'adminID',
            'staff_id' => 'staffID',
        ],
        'categories' => [
            'id'   => 'categoryID',
            'name' => 'categoryName',
            'slug' => 'categorySlug',
            'icon' => 'categoryIcon',
            'type' => 'categoryType',
        ],
        'items' => [
            'id'                  => 'itemID',
            'seller_id'           => 'sellerID',
            'category_id'         => 'categoryID',
            'title'               => 'itemTitle',
            'description'         => 'itemDesc',
            'price'               => 'itemPrice',
            'price_unit'          => 'itemPriceUnit',
            'image_path'          => 'itemImage',
            'availability_status' => 'availabilityStatus',
            'moderation_status'   => 'moderationStatus',
            'deleted_at'          => 'itemDeletedAt',
        ],
        'item_options' => [
            'id'         => 'itemOptionID',
            'listing_id' => 'itemID',
            'name'       => 'optionName',
            'price'      => 'optionPrice',
        ],
        'urgent_requests' => [
            'id'           => 'urgentReqID',
            'buyer_id'     => 'buyerID',
            'category_id'  => 'categoryID',
            'description'  => 'urgentReqDesc',
            'compensation' => 'urgentReqCompensation',
            'status'       => 'urgentReqStatus',
            'expires_at'   => 'urgentReqExpiresAt',
        ],
        'orders' => [
            'id'                => 'orderID',
            'buyer_id'          => 'buyerID',
            'seller_id'         => 'sellerID',
            'listing_id'        => 'itemID',
            'urgent_request_id' => 'urgentReqID',
            'quantity'          => 'orderQuantity',
            'agreed_price'      => 'agreedPrice',
            'selected_option'   => 'selectedOption',
            'notes'             => 'orderNotes',
            'status'            => 'orderStatus',
            'order_date'        => 'orderDate',
            'delivered_at'      => 'orderDeliveredAt',
        ],
        'payments' => [
            'id'           => 'paymentID',
            'order_id'     => 'orderID',
            'receipt_path' => 'receiptPath',
            'status'       => 'paymentStatus',
            'verified_at'  => 'paymentVerifiedAt',
        ],
        'reviews' => [
            'id'                => 'reviewID',
            'order_id'          => 'orderID',
            'rating'            => 'reviewRating',
            'review_text'       => 'reviewDesc',
            'review_date'       => 'reviewDate',
            'moderation_status' => 'reviewStatus',
        ],
    ];

    // --- FOREIGN KEYS, written with the NEW names: [table, column, parent, parent column, on delete] ---
    private const FOREIGN_KEYS = [
        ['students',           'studentID',   'users',           'userID',      'cascade'],
        ['buyers',             'buyerID',     'students',        'studentID',   'cascade'],
        ['sellers',            'sellerID',    'students',        'studentID',   'cascade'],
        ['admins',             'adminID',     'users',           'userID',      'cascade'],
        ['items',              'sellerID',    'sellers',         'sellerID',    'cascade'],
        ['items',              'categoryID',  'categories',      'categoryID',  'restrict'],
        ['item_options',       'itemID',      'items',           'itemID',      'cascade'],
        ['urgent_requests',    'buyerID',     'buyers',          'buyerID',     'cascade'],
        ['urgent_requests',    'categoryID',  'categories',      'categoryID',  'restrict'],
        ['orders',             'buyerID',     'buyers',          'buyerID',     'restrict'],
        ['orders',             'sellerID',    'sellers',         'sellerID',    'restrict'],
        ['orders',             'itemID',      'items',           'itemID',      'restrict'],
        ['orders',             'urgentReqID', 'urgent_requests', 'urgentReqID', 'restrict'],
        ['payments',           'orderID',     'orders',          'orderID',     'cascade'],
        ['reviews',            'orderID',     'orders',          'orderID',     'cascade'],
        ['push_subscriptions', 'user_id',     'users',           'userID',      'cascade'],
    ];

    // --- UNIQUE INDEXES, NEW names: [table, columns] ---
    private const UNIQUES = [
        ['users',        ['userEmail']],
        ['students',     ['matricNo']],
        ['admins',       ['staffID']],
        ['categories',   ['categorySlug']],
        ['item_options', ['itemID', 'optionName']],
        ['orders',       ['urgentReqID']],
        ['payments',     ['orderID']],
        ['reviews',      ['orderID']],
    ];

    public function up(): void
    {
        $this->dropChecks();
        $this->dropForeignKeys(old: true);

        foreach (self::TABLES as $old => $new) {
            Schema::rename($old, $new);
        }

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $old => $new) {
                DB::statement("ALTER TABLE `{$table}` RENAME COLUMN `{$old}` TO `{$new}`");
            }
        }

        $this->renameUniques(toNew: true);
        $this->addForeignKeys(new: true);

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_source_xor CHECK ((itemID IS NULL) <> (urgentReqID IS NULL))');
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range CHECK (reviewRating BETWEEN 1 AND 5)');
    }

    public function down(): void
    {
        $this->dropChecks();
        $this->dropForeignKeys(old: false);

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $old => $new) {
                DB::statement("ALTER TABLE `{$table}` RENAME COLUMN `{$new}` TO `{$old}`");
            }
        }

        $this->renameUniques(toNew: false);

        foreach (self::TABLES as $old => $new) {
            Schema::rename($new, $old);
        }

        $this->addForeignKeys(new: false);

        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_source_xor CHECK ((listing_id IS NULL) <> (urgent_request_id IS NULL))');
        DB::statement('ALTER TABLE reviews ADD CONSTRAINT reviews_rating_range CHECK (rating BETWEEN 1 AND 5)');
    }

    // --- HELPERS ---

    private function dropChecks(): void
    {
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_source_xor');
        DB::statement('ALTER TABLE reviews DROP CONSTRAINT reviews_rating_range');
    }

    /** A foreign key written with the new names, translated back to the old ones. */
    private function oldNames(array $fk): array
    {
        [$table, $column, $parent, $parentColumn, $onDelete] = $fk;
        $oldTable  = array_search($table, self::TABLES, true) ?: $table;
        $oldParent = array_search($parent, self::TABLES, true) ?: $parent;
        $oldColumn = array_search($column, self::COLUMNS[$table] ?? [], true) ?: $column;
        $oldParentColumn = array_search($parentColumn, self::COLUMNS[$parent] ?? [], true) ?: $parentColumn;

        return [$oldTable, $oldColumn, $oldParent, $oldParentColumn, $onDelete];
    }

    private function dropForeignKeys(bool $old): void
    {
        foreach (self::FOREIGN_KEYS as $fk) {
            [$table, $column] = $old ? $this->oldNames($fk) : $fk;
            $covered = $this->coveredByKey($fk[0], $fk[1]);

            Schema::table($table, function (Blueprint $t) use ($table, $column, $covered) {
                $t->dropForeign([$column]);
                // MySQL created a plain index for the foreign key unless the
                // primary key or a UNIQUE index already started with the column;
                // those are kept (and the UNIQUE ones renamed below).
                if (! $covered) {
                    $t->dropIndex(strtolower("{$table}_{$column}_foreign"));
                }
            });
        }
    }

    private function addForeignKeys(bool $new): void
    {
        foreach (self::FOREIGN_KEYS as $fk) {
            [$table, $column, $parent, $parentColumn, $onDelete] = $new ? $fk : $this->oldNames($fk);

            Schema::table($table, function (Blueprint $t) use ($column, $parent, $parentColumn, $onDelete) {
                $foreign = $t->foreign($column)->references($parentColumn)->on($parent);
                $onDelete === 'cascade' ? $foreign->cascadeOnDelete() : $foreign->restrictOnDelete();
            });
        }
    }

    /** True when the primary key or a UNIQUE index begins with this column (new names). */
    private function coveredByKey(string $table, string $column): bool
    {
        $primaryKeys = ['students' => 'studentID', 'buyers' => 'buyerID', 'sellers' => 'sellerID', 'admins' => 'adminID'];
        if (($primaryKeys[$table] ?? null) === $column) {
            return true;
        }

        foreach (self::UNIQUES as [$t, $c]) {
            if ($t === $table && $c[0] === $column) {
                return true;
            }
        }

        return false;
    }

    private function renameUniques(bool $toNew): void
    {
        foreach (self::UNIQUES as [$table, $columns]) {
            $oldTable = array_search($table, self::TABLES, true) ?: $table;
            $oldColumns = array_map(fn ($c) => array_search($c, self::COLUMNS[$table], true) ?: $c, $columns);

            $oldName = strtolower($oldTable.'_'.implode('_', $oldColumns).'_unique');
            $newName = strtolower($table.'_'.implode('_', $columns).'_unique');

            // Runs while the tables carry their new names in both directions:
            // after the table rename in up(), before it is undone in down().
            [$from, $to] = $toNew ? [$oldName, $newName] : [$newName, $oldName];
            DB::statement("ALTER TABLE `{$table}` RENAME INDEX `{$from}` TO `{$to}`");
        }
    }
};
