<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    public function isProtectedSuperAdmin(): bool
    {
        // The original seeded Super Admin has the Admin role.
        return $this->hasRole('Super Admin') ||
            ((int) $this->getKey() === 1 && $this->user_code === 'LUK_001' && $this->hasRole('Admin'));
    }

    public function canResetSuperAdminPassword(): bool
    {
        return (int) $this->status === 1 && $this->isProtectedSuperAdmin();
    }

    public function isProtectedFrom(User $actor): bool
    {
        return !$this->is($actor) && $this->isProtectedSuperAdmin() && !$actor->hasRole('Super Admin');
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $guarded = [];

    public function role()
{
    return $this->belongsTo(Role::class, 'role_id');
}

public function branch()
{
    return $this->belongsTo(Branch::class, 'branch_id');
}

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'show_password', // legacy plaintext column: never serialize
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
