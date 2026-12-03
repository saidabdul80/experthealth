<?php

namespace Tests\Feature\Services;

use App\Models\Patient;
use App\Services\AI\FreeTextSanitizer;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class FreeTextSanitizerTest extends TestCase
{
    #[TestWith(['Aisha Bello reports fever', 'Aisha'])]
    #[TestWith(['Mrs BELLO reports fever', 'BELLO'])]
    #[TestWith(['Call 0803 123 4567 for results', '123 4567'])]
    #[TestWith(['Call +2348031234567 for results', '8031234567'])]
    #[TestWith(['Email aisha.b@example.com', 'aisha.b@example.com'])]
    #[TestWith(['NIN 12345678901 supplied', '12345678901'])]
    #[TestWith(['Number KB-ABCD1234 on file', 'KB-ABCD1234'])]
    #[TestWith(['Born 14/03/1990', '14/03/1990'])]
    #[TestWith(['Born 14 March 1990', '14 March 1990'])]
    #[TestWith(['Lives at 12 Palace Road', '12 Palace Road'])]
    #[TestWith(['Seen by Halima', 'Halima'])]
    public function test_removes_direct_identifiers(string $text, string $identifier): void
    {
        $clean = (new FreeTextSanitizer)->sanitize($text, $this->patient(), ['Dr Halima Sani']);

        $this->assertStringNotContainsString($identifier, $clean);
    }

    #[TestWith(['BP 120/80 then 130/85, pulse 98, temp 38.5'])]
    #[TestWith(['Readings 120 80 130 85 98 over the day'])]
    #[TestWith(['Fever for 3 days, SpO2 96'])]
    public function test_keeps_clinical_values(string $text): void
    {
        $this->assertSame($text, (new FreeTextSanitizer)->sanitize($text, $this->patient()));
    }

    private function patient(): Patient
    {
        return new Patient([
            'patient_number' => 'KB-ABCD1234',
            'name' => 'Aisha Bello',
            'date_of_birth' => '1990-03-14',
            'phone' => '08031234567',
            'address' => '12 Palace Road',
        ]);
    }
}
