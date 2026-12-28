<?php

namespace App\Services\Ai;

use RuntimeException;

/** The model refused because a free-tier quota (per minute or per day) is used up. */
class AiQuotaExceeded extends RuntimeException
{
    public function __construct(string $message = 'The AI assistant has reached its free limit.', public readonly bool $daily = false)
    {
        parent::__construct($message, 429);
    }
}
