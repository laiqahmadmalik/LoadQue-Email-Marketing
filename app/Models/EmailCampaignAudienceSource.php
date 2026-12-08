<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailCampaignAudienceSource extends Model
{
    protected $fillable = [
        'campaign_run_id',
        'contact_category_id',
        'contact_tag_id',
    ];

    public function campaignRun(): BelongsTo
    {
        return $this->belongsTo(
            EmailCampaignRun::class,
            'campaign_run_id'
        );
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            ContactCategory::class,
            'contact_category_id'
        );
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(
            ContactTag::class,
            'contact_tag_id'
        );
    }
}
