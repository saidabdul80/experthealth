<?php

namespace App\Enums;

enum AiFailure: string
{
    case Disabled = 'disabled';
    case NotConfigured = 'not_configured';
    case Timeout = 'timeout';
    case Connection = 'connection';
    case RateLimited = 'rate_limited';
    case QuotaExhausted = 'quota_exhausted';
    case TokenBudget = 'token_budget';
    case Authentication = 'authentication';
    case ProviderError = 'provider_error';
    case Refused = 'refused';
    case Incomplete = 'incomplete';
    case InvalidResponse = 'invalid_response';
    case Interrupted = 'interrupted';
    case Unexpected = 'unexpected';

    /**
     * Safe to show to staff: never contains provider or request detail.
     */
    public function message(): string
    {
        return __('assistant.failures.'.$this->value, ['name' => config('assistant.short_name')]);
    }
}
