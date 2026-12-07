<?php

namespace App\Models;

use App\Services\PublicIdGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class Contact extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'brokerage_name',
        'contact',
        'cell_phone',
        'email',
        'authorizing_authority',
        'address',
        'city',
        'province_state',
        'zip_code',
        'duplicate_status',
        'broker_status',
        'email_status',
        'subscription_status',
        'unsubscribed_at',
        'email_invalid_at',
        'last_delivered_at',
        'status_notes',
        'phone_duplicate_status',
        'possible_duplicate',
        'duplicate_notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (Contact $contact) {
            if (empty($contact->contact_id)) {
                $contact->contact_id = app(PublicIdGenerator::class)
                    ->generate('CON');
            }
        });

        static::deleting(function (Contact $contact) {
            if (! $contact->isForceDeleting()) {
                $userId = auth()->id();

                DB::table('contacts')
                    ->where('id', $contact->getKey())
                    ->update([
                        'deleted_by' => $userId,
                    ]);

                $contact->deleted_by = $userId;
            }
        });
    }

    // Customer account this contact belongs to.
    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(CustomerAccount::class, 'customer_account_id');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(
            ContactCategory::class,
            'contact_category_assignments',
            'contact_id',
            'contact_category_id'
        )->withPivot('created_at');
    }

    protected function casts(): array
    {
        return [
            'unsubscribed_at' => 'datetime',
            'email_invalid_at' => 'datetime',
            'last_delivered_at' => 'datetime',
            'possible_duplicate' => 'boolean',
        ];
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            ContactTag::class,
            'contact_tag_assignments',
            'contact_id',
            'contact_tag_id'
        )->withPivot('created_at');
    }
}
