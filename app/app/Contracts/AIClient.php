<?php

namespace App\Contracts;

use App\Exceptions\AIServiceException;
use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;

interface AIClient
{
    /**
     * @throws AIServiceException
     */
    public function send(AIRequest $request): AIResponse;
}
