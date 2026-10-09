<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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

    /**
     * Check whether the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Get the role assigned to the user.
     */
    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(
            Role::class,
            'role',
            'slug'
        );
    }

    /**
     * Check whether the user has a specific permission.
     */
    public function hasPermission(string $permission): bool
    {
        $role = $this->assignedRole;

        if (! $role) {
            return false;
        }

        return $role->permissions()
            ->where('slug', $permission)
            ->exists();
    }

    /**
     * Check whether the user account is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
