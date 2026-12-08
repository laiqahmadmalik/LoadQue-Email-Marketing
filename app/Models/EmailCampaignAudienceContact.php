<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailCampaignAudienceContact extends Model
{
    public const ACTION_INCLUDE = 'include';
    public const ACTION_EXCLUDE = 'exclude';

    protected $fillable = [
        'campaign_run_id',
        'contact_id',
        'action',
    ];

    public function campaignRun(): BelongsTo
    {
        return $this->belongsTo(
            EmailCampaignRun::class,
            'campaign_run_id'
        );
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
