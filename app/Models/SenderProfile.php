<?php

namespace App\Models;

use App\Services\PublicIdGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SenderProfile extends Model
{
    protected $fillable = [
        'sender_name',
        'from_email',
        'reply_to_email',
        'reply_to_verified_at',
        'is_active',
    ];

    protected static function booted(): void
    {
        static::creating(function (SenderProfile $profile) {
            if (empty($profile->sender_code)) {
                $profile->sender_code = app(PublicIdGenerator::class)
                    ->generate('SND');
            }
        });
    }

    // Customer account this sender profile belongs to.
    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    // User who originally created or owns this sender profile.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'reply_to_verified_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }
}
