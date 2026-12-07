<?php

namespace App\Models;

use App\Services\PublicIdGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerAccount extends Model
{
    protected $fillable = [
        'account_name',
        'account_type',
        'owner_user_id',
        'status',
        'timezone',
    ];

    protected static function booted(): void
    {
        static::creating(function (CustomerAccount $account) {
            if (empty($account->customer_code)) {
                $account->customer_code = app(PublicIdGenerator::class)
                    ->generate('CUS');
            }
        });
    }

    // The original owner of this customer account.
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    // All users belonging to this customer account.
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'customer_account_id');
    }

    // All contacts belonging to this customer account.
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class, 'customer_account_id');
    }

    // All sender profiles belonging to this customer account.
    public function senderProfiles(): HasMany
    {
        return $this->hasMany(SenderProfile::class, 'customer_account_id');
    }

    // All categories belonging to this customer account.
    public function categories(): HasMany
    {
        return $this->hasMany(ContactCategory::class, 'customer_account_id');
    }

    public function tags(): HasMany
    {
        return $this->hasMany(ContactTag::class, 'customer_account_id');
    }
}
