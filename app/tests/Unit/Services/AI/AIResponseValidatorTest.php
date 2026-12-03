<?php

namespace Tests\Unit\Services\AI;

use App\Enums\AiFailure;
use App\Exceptions\AIServiceException;
use App\Services\AI\AIResponseValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fakes\FakeAIClient;

class AIResponseValidatorTest extends TestCase
{
    public function test_accepts_output_that_matches_the_contract(): void
    {
        $output = FakeAIClient::output();
        $output['source_ids'] = ['KB-1'];

        $validated = (new AIResponseValidator)->validate((string) json_encode($output), ['KB-1']);

        $this->assertSame($output, $validated);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidOutput(): array
    {
        $with = fn (array $changes): string => (string) json_encode([...FakeAIClient::output(), ...$changes]);
        $differential = fn (array $changes): array => ['differential_diagnoses' => [[...FakeAIClient::output()['differential_diagnoses'][0], ...$changes]]];
        $incomplete = FakeAIClient::output();
        unset($incomplete['limitations']);

        return [
            'not JSON' => ['The patient has malaria.'],
            'truncated JSON' => ['{"assessment_status": "needs_info'],
            'JSON scalar' => ['"text"'],
            'missing field' => [(string) json_encode($incomplete)],
            'unexpected field' => [$with(['confidence' => '95%'])],
            'unknown status' => [$with(['assessment_status' => 'confirmed'])],
            'unknown urgency' => [$with(['urgency' => 'none'])],
            'empty summary' => [$with(['summary' => ' '])],
            'overlong summary' => [$with(['summary' => str_repeat('a', 2001)])],
            'list given as an object' => [$with(['red_flags' => ['a' => 'b']])],
            'too many differentials' => [$with(['differential_diagnoses' => array_fill(0, 9, FakeAIClient::output()['differential_diagnoses'][0])])],
            'invented source' => [$with(['source_ids' => ['KB-999']])],
            'invented source in a differential' => [$with($differential(['source_ids' => ['WHO-2024']]))],
            'confidence inside a differential' => [$with($differential(['confidence' => 0.9]))],
            'invented source in a consideration' => [$with(['management_considerations' => [['text' => 'Review.', 'source_ids' => ['KB-2']]]])],
        ];
    }

    #[DataProvider('invalidOutput')]
    public function test_rejects_output_that_breaks_the_contract(string $json): void
    {
        try {
            (new AIResponseValidator)->validate($json, ['KB-1']);
            $this->fail('The output should have been rejected.');
        } catch (AIServiceException $exception) {
            $this->assertSame(AiFailure::InvalidResponse, $exception->failure);
        }
    }

    public function test_withholds_dosing_and_says_so(): void
    {
        $json = (string) json_encode([
            ...FakeAIClient::output(),
            'management_considerations' => [
                ['text' => 'Give artemether 80 mg twice daily.', 'source_ids' => []],
                ['text' => 'Repeat the test if glucose exceeds 200 mg/dL.', 'source_ids' => []],
            ],
            'referral_advice' => 'Refer after paracetamol 1 g.',
        ]);

        $output = (new AIResponseValidator)->validate($json, []);

        $this->assertSame(['Repeat the test if glucose exceeds 200 mg/dL.'], array_column($output['management_considerations'], 'text'));
        $this->assertNull($output['referral_advice']);
        $this->assertStringStartsWith('2 suggestion(s) containing medicine dosing were withheld', $output['limitations'][1]);
    }
}
