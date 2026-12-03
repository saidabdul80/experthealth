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
        return match ($this) {
            self::Disabled => 'The Health Expert is switched off. Rule results and manual review are still available.',
            self::NotConfigured => 'The Health Expert is not configured yet. Rule results and manual review are still available.',
            self::Timeout => 'The Health Expert took too long to answer. Your data is saved. Try again or continue with rule results.',
            self::Connection => 'The Health Expert could not be reached. Your data is saved. Try again or continue with rule results.',
            self::RateLimited => 'The Health Expert is busy. Wait a moment and try again, or continue with rule results.',
            self::QuotaExhausted => 'The Health Expert service has no remaining credit. Tell your administrator. Rule results are still available.',
            self::TokenBudget => 'You have reached the daily Health Expert limit. Rule results and manual review are still available.',
            self::Authentication => 'The Health Expert service rejected the request. Tell your administrator. Rule results are still available.',
            self::ProviderError => 'The Health Expert service reported an error. Your data is saved. Try again or continue with rule results.',
            self::Refused => 'The Health Expert declined to answer this request. Continue with rule results and manual review.',
            self::Incomplete => 'The answer was cut short and was discarded. Try again or continue with rule results.',
            self::InvalidResponse => 'The answer failed safety validation and was discarded. Try again or continue with rule results.',
            self::Interrupted => 'The request was interrupted. Your data is saved. Try again or continue with rule results.',
            self::Unexpected => 'The request failed. Your data is saved. Try again or continue with rule results.',
        };
    }
}
