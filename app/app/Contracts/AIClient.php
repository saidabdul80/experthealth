<?php

namespace App\Contracts;

use App\Exceptions\AIServiceException;
use App\Services\AI\AIRequest;
use App\Services\AI\AIResponse;
use Closure;

interface AIClient
{
    /**
     * @throws AIServiceException
     */
    public function send(AIRequest $request): AIResponse;

    /**
     * Passes on the answer's text as it is written, then returns the whole of it.
     *
     * @param  Closure(string): void  $onDelta
     *
     * @throws AIServiceException
     */
    public function stream(AIRequest $request, Closure $onDelta): AIResponse;
}
