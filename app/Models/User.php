<?php

namespace App\Models;

use App\Services\PublicIdGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->user_code)) {
                $user->user_code = app(PublicIdGenerator::class)
                    ->generate('USR');
            }
        });
    }

    // Legacy admin check.
    // Keep temporarily for compatibility with existing functionality.
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Platform-level role checks.

    public function isSuperAdmin(): bool
    {
        return $this->platform_role === 'super_admin';
    }

    public function isPlatformAdmin(): bool
    {
        return $this->platform_role === 'platform_admin';
    }

    public function hasPlatformAccess(): bool
    {
        return in_array($this->platform_role, [
            'super_admin',
            'platform_admin',
        ], true);
    }

    // Customer account role checks.

    public function isCompanyOwner(): bool
    {
        return $this->customer_role === 'owner';
    }

    public function isCompanyAdmin(): bool
    {
        return $this->customer_role === 'company_admin';
    }

    public function isCustomerEmployee(): bool
    {
        return $this->customer_role === 'employee';
    }

    // Customer account this user belongs to.
    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    // Existing sender profile relationship.
    public function senderProfile(): HasOne
    {
        return $this->hasOne(SenderProfile::class);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
