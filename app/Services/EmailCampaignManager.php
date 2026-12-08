<?php

namespace App\Services;

//use App\Models\EmailCampaignRun;

class EmailCampaignManager
{
    public function __construct(
        private readonly EmailCampaignAudienceResolver $audienceResolver
    ) {
    }

    public function executeRun(int $runId, int $accountId): array
    {
        return $this->audienceResolver->freezeRecipients(
            $runId,
            $accountId
        );
    }
}