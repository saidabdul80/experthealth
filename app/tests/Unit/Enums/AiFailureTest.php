<?php

namespace Tests\Unit\Enums;

use App\Enums\AiFailure;
use App\Enums\ReviewDecision;
use PHPUnit\Framework\TestCase;

class AiFailureTest extends TestCase
{
    public function test_wording_shown_to_staff_never_names_ai_or_the_provider(): void
    {
        $wording = [
            ...array_map(fn (AiFailure $failure): string => $failure->message(), AiFailure::cases()),
            ...array_map(fn (ReviewDecision $decision): string => $decision->label(), ReviewDecision::cases()),
        ];

        foreach ($wording as $text) {
            $this->assertDoesNotMatchRegularExpression('/\bAI\b|openai|gpt/i', $text);
        }
    }
}
