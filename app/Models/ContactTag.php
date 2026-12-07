<?php

namespace App\Models;

use App\Services\PublicIdGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ContactTag extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
    ];

    protected static function booted(): void
    {
        static::creating(function (ContactTag $tag) {
            if (empty($tag->tag_code)) {
                $tag->tag_code = app(PublicIdGenerator::class)
                    ->generate('TAG');
            }
        });
    }

    public function customerAccount(): BelongsTo
    {
        return $this->belongsTo(
            CustomerAccount::class,
            'customer_account_id'
        );
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(
            Contact::class,
            'contact_tag_assignments',
            'contact_tag_id',
            'contact_id'
        )->withPivot('created_at');
    }
}
