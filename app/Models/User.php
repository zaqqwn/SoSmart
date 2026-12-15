<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Superclass of the user hierarchy.
 *
 * Student and Admin are disjoint subtypes discriminated by `role`.
 * Buyer and Seller are overlapping subtypes of Student, reached through
 * the student relation rather than from here.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    // No Notifiable trait: the system keeps no in-app notification records.
    // The OTP email is sent with Mail; there are no phone notifications.
    use HasFactory;

    /**
     * The domain tables carry no created_at / updated_at columns.
     */
    public $timestamps = false;

    protected $primaryKey = 'userID';

    /** The password column is userPass, not Laravel's default `password`. */
    protected $authPasswordName = 'userPass';

    /**
     * Mass-assignable attributes.
     *
     * `role` and `accountStatus` are deliberately absent. If they were
     * listed, a registration request containing role=admin would create an
     * administrator. Both are set explicitly in application code.
     */
    protected $fillable = [
        'userName',
        'userEmail',
        'userPass',
    ];

    protected $hidden = [
        'userPass',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'userVerifiedAt' => 'datetime',
            'userPass' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    | Every key is stated explicitly. Laravel infers a foreign key from the
    | model name — it would look for `user_id` — but each subclass table names
    | its key after itself, so the guess would be wrong every time.
    */

    /**
     * The Student subclass row, if this user is a student.
     */
    public function student(): HasOne
    {
        //                            related          foreign key   local key
        return $this->hasOne(Student::class, 'studentID', 'userID');
    }

    /**
     * The Admin subclass row, if this user is an administrator.
     */
    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'adminID', 'userID');
    }

    /*
    |--------------------------------------------------------------------------
    | Role and status
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    public function isVerified(): bool
    {
        return $this->accountStatus === 'verified';
    }

    public function isSuspended(): bool
    {
        return $this->accountStatus === 'suspended';
    }

    /*
    |--------------------------------------------------------------------------
    | UC27 Update Account Status
    |--------------------------------------------------------------------------
    | Only Student accounts are managed here. Administrators cannot suspend
    | themselves or one another through the student-account use case.
    */

    public function verifyByAdmin(): void
    {
        $this->changeStudentStatus('unverified', 'verified', function (self $user) {
            // Administrative verification replaces the OTP decision, so both
            // representations of verified email state must change together.
            $user->userVerifiedAt = $user->userVerifiedAt ?? now();
        });
    }

    /**
     * Why an administrator may not suspend this student yet, or null.
     *
     * Suspension ends the student's session, so every order they are part
     * of - as buyer or as seller - would stop at their next step: a paid
     * order nobody can deliver, a delivered order nobody can confirm. It
     * therefore waits until none of their orders is still in play.
     * buyerID and sellerID hold the same value as users.id, so one query
     * covers both roles.
     */
    public function suspensionBlockReason(): ?string
    {
        $open = Order::query()
            ->open()
            ->where(fn (Builder $query) => $query
                ->where('buyerID', $this->userID)
                ->orWhere('sellerID', $this->userID))
            ->count();

        if ($open === 0) {
            return null;
        }

        return "This student has {$open} open ".($open === 1 ? 'order' : 'orders')
            .'. Suspend the account once every order is completed or cancelled.';
    }

    public function suspendByAdmin(): void
    {
        // Checked after the account row is locked. Order::fromItem() and
        // UrgentRequest::acceptBy() share-lock both parties' rows, so a new
        // order cannot appear between this count and the save.
        $this->changeStudentStatus('verified', 'suspended', function (self $user) {
            $reason = $user->suspensionBlockReason();
            if ($reason !== null) {
                throw new RuntimeException($reason);
            }
        });
    }

    public function reactivateByAdmin(): void
    {
        $this->changeStudentStatus('suspended', 'verified', function (self $user) {
            // Keeps an older/imported suspended record internally consistent.
            $user->userVerifiedAt = $user->userVerifiedAt ?? now();
        });
    }

    private function changeStudentStatus(string $from, string $to, ?callable $beforeSave = null): void
    {
        DB::transaction(function () use ($from, $to, $beforeSave) {
            $user = self::query()->whereKey($this->userID)->lockForUpdate()->firstOrFail();

            if (! $user->isStudent()) {
                throw new RuntimeException('Administrator accounts cannot be changed here.');
            }

            if ($user->accountStatus !== $from) {
                throw new RuntimeException('This account changed after the page was opened. Check its current status below, then try again.');
            }

            if ($beforeSave !== null) {
                $beforeSave($user);
            }

            $user->accountStatus = $to;
            $user->save();
        });

        $this->refresh();
    }
}
