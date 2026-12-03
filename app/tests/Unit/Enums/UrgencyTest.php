<?php

namespace Tests\Unit\Enums;

use App\Enums\Urgency;
use PHPUnit\Framework\TestCase;

class UrgencyTest extends TestCase
{
    public function test_highest_urgency_wins_in_any_order(): void
    {
        $this->assertSame(Urgency::EmergencyReview, Urgency::highest(Urgency::EmergencyReview, Urgency::RoutineReview));
        $this->assertSame(Urgency::EmergencyReview, Urgency::highest(Urgency::Undetermined, Urgency::PromptReview, Urgency::EmergencyReview));
    }

    public function test_urgency_is_undetermined_without_evidence(): void
    {
        $this->assertSame(Urgency::Undetermined, Urgency::highest());
    }
}
