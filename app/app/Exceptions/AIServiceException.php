<?php

namespace App\Exceptions;

use App\Enums\AiFailure;
use RuntimeException;

/**
 * Carries a failure category only. Provider payloads and prompts must never be
 * placed in the message, because exception messages reach the logs.
 */
class AIServiceException extends RuntimeException
{
    public function __construct(public readonly AiFailure $failure, string $detail = '')
    {
        parent::__construct($detail === '' ? $failure->value : "{$failure->value}: {$detail}");
    }
}
