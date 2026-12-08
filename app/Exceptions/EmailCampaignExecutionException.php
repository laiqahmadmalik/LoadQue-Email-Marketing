<?php

namespace App\Exceptions;

use RuntimeException;

class EmailCampaignExecutionException extends RuntimeException
{
    public function __construct(
        public readonly int $messageCode,
        public readonly int $httpStatus = 409
    ) {
        parent::__construct('Email campaign execution failed.');
    }
}