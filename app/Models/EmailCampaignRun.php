<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailCampaignRun extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_SENDING = 'sending';
    public const STATUS_PAUSED = 'paused';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'email_campaign_id',
        'run_number',
        'status',
        'recipients_frozen_at',
        'audience_review_required_at',
        'started_at',
        'completed_at',
        'first_sent_at',
        'retention_expires_at',
        'paused_at',
        'scheduled_at',
        'scheduled_local_at',
        'timezone',
    ];

    protected function casts(): array
    {
        return [
            'recipients_frozen_at' => 'datetime',
            'audience_review_required_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'first_sent_at' => 'datetime',
            'retention_expires_at' => 'datetime',
            'paused_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'scheduled_local_at' => 'datetime',
        ];
    }

    public function emailCampaign(): BelongsTo
    {
        return $this->belongsTo(EmailCampaign::class);
    }

    public function audienceSources(): HasMany
    {
        return $this->hasMany(
            EmailCampaignAudienceSource::class,
            'campaign_run_id'
        );
    }

    public function audienceContacts(): HasMany
    {
        return $this->hasMany(
            EmailCampaignAudienceContact::class,
            'campaign_run_id'
        );
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(
            EmailCampaignRecipient::class,
            'campaign_run_id'
        );
    }
}
