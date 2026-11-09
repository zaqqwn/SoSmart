<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
    // OTP email is sent with Mail, and phone alerts with Web Push.
    use HasFactory;

    /**
     * The domain tables carry no created_at / updated_at columns.
     */
    public $timestamps = false;

    /**
     * Mass-assignable attributes.
     *
     * `role` and `account_status` are deliberately absent. If they were
     * listed, a registration request containing role=admin would create an
     * administrator. Both are set explicitly in application code.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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
        return $this->hasOne(Student::class, 'student_id', 'id');
    }

    /**
     * The Admin subclass row, if this user is an administrator.
     */
    public function admin(): HasOne
    {
        return $this->hasOne(Admin::class, 'admin_id', 'id');
    }

    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class);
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
        return $this->account_status === 'verified';
    }

    public function isSuspended(): bool
    {
        return $this->account_status === 'suspended';
    }

    /*
    |--------------------------------------------------------------------------
    | UC17 account administration
    |--------------------------------------------------------------------------
    | Only Student accounts are managed here. Administrators cannot suspend
    | themselves or one another through the student-account use case.
    */

    public function verifyByAdmin(): void
    {
        $this->changeStudentStatus('unverified', 'verified', function (self $user) {
            // Administrative verification replaces the OTP decision, so both
            // representations of verified email state must change together.
            $user->email_verified_at = $user->email_verified_at ?? now();
        });
    }

    public function suspendByAdmin(): void
    {
        $this->changeStudentStatus('verified', 'suspended');
    }

    public function reinstateByAdmin(): void
    {
        $this->changeStudentStatus('suspended', 'verified', function (self $user) {
            // Keeps an older/imported suspended record internally consistent.
            $user->email_verified_at = $user->email_verified_at ?? now();
        });
    }

    private function changeStudentStatus(string $from, string $to, ?callable $beforeSave = null): void
    {
        DB::transaction(function () use ($from, $to, $beforeSave) {
            $user = self::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();

            if (! $user->isStudent()) {
                throw new RuntimeException('Administrator accounts cannot be changed here.');
            }

            if ($user->account_status !== $from) {
                throw new RuntimeException('This account changed after the page was opened. Check its current status below, then try again.');
            }

            if ($beforeSave !== null) {
                $beforeSave($user);
            }

            $user->account_status = $to;
            $user->save();
        });

        $this->refresh();
    }
}
