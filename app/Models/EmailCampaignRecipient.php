<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailCampaignRecipient extends Model
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_BOUNCED = 'bounced';
    public const STATUS_FAILED = 'failed';
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';
    public const STATUS_COMPLAINED = 'complained';

    protected $fillable = [
        'campaign_run_id',
        'contact_id',
        'contact_public_id',
        'recipient_name',
        'recipient_email',
        'sequence_number',
        'status',
        'sent_at',
        'delivered_at',
        'ses_message_id',
        'bounce_type',
        'bounce_reason',
        'open_count',
        'click_count',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'sequence_number' => 'integer',
            'open_count' => 'integer',
            'click_count' => 'integer',
        ];
    }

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
