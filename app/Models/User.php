<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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
    use HasFactory, Notifiable;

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
}
