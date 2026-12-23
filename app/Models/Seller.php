<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * A student who publishes items and accepts urgent requests. Overlaps with
 * Buyer — the same person routinely has a row in both tables.
 */
class Seller extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'sellerID';

    public $incrementing = false;

    /** Matches the column default, so a seller made in memory is active too. */
    protected $attributes = [
        'sellerActive' => true,
    ];

    protected $fillable = [
        'qrCodePath',
        'isAvailable',
        'sellerActive',
    ];

    protected function casts(): array
    {
        // MySQL stores this as tinyint(1); the cast returns a real boolean.
        return [
            'isAvailable'  => 'boolean',
            'sellerActive' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The Student this seller role belongs to. This is the real foreign key.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'sellerID', 'studentID');
    }

    /**
     * Convenience hop straight to the User — the identifier is the same value
     * at every level of the hierarchy.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sellerID', 'userID');
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'sellerID', 'sellerID');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'sellerID', 'sellerID');
    }

    /**
     * Every review this seller has earned, reached through their orders.
     * Reviews carry no sellerID of their own, so the path is
     * sellers -> orders -> reviews.
     */
    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(
            Review::class,   // the far model
            Order::class,    // the model in between
            'sellerID',     // FK on orders pointing at this seller
            'orderID',      // FK on reviews pointing at the order
            'sellerID',     // local key on this model
            'orderID'        // local key on orders
        )->where('reviews.reviewStatus', 'visible');
    }

    /**
     * The seller rating, computed on demand.
     *
     * There is deliberately no rating column on any table. A stored average
     * would drift the moment a review was edited or removed; this cannot.
     * Null means no reviews yet, which is different from a rating of zero.
     */
    public function averageRating(): ?float
    {
        $average = $this->reviews()->avg('reviewRating');

        return $average === null ? null : round((float) $average, 2);
    }

    public function reviewCount(): int
    {
        return $this->reviews()->count();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Sellers currently accepting URGENT REQUEST work.
     *
     * This flag governs urgent request targeting only. It deliberately does not
     * hide the seller's items from the marketplace: a student can keep
     * selling normally while opting out of urgent requests, which is the
     * common case - they are in class, not off campus.
     *
     * A seller who wants to stop selling altogether marks their individual
     * items unavailable, which is a per-item decision they already
     * control. So UC09 View Product and Service filters on items.availabilityStatus, and
     * only urgent request routing filters on this.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        // A seller who turned selling off (sellerActive) gets no requests either.
        return $query->where('isAvailable', true)->where('sellerActive', true);
    }

    /**
     * Store a new DuitNow QR image and point this seller at it, removing the
     * old file only once the new path is saved. False when the file could not
     * be written. Shared by UC06 Upload DuitNow QR and the Set up selling step.
     */
    public function replaceQr(UploadedFile $file): bool
    {
        $oldPath = $this->qrCodePath;

        /*
         | store() generates a random file name and ignores the one the browser
         | sent. That matters: a client supplied name like "../../.env" or
         | "shell.php" is how uploads become a way in.
         |
         | The 'public' disk is storage/app/public, which is OUTSIDE the web
         | root. It is reachable only through the public/storage symlink that
         | `php artisan storage:link` creates, so the web server serves these
         | files as files and never executes them.
         */
        $path = $file->store('qr', 'public');

        if (! $path) {
            return false;
        }

        try {
            $this->update(['qrCodePath' => $path]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }

        // Keep the working QR until its replacement is safely recorded.
        if ($oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return true;
    }
}
