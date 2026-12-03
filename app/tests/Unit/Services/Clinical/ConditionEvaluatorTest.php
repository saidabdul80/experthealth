<?php

namespace Tests\Unit\Services\Clinical;

use App\Enums\TruthValue;
use App\Services\Clinical\ClinicalFacts;
use App\Services\Clinical\ConditionEvaluator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ConditionEvaluatorTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, TruthValue}>
     */
    public static function leaves(): array
    {
        $leaf = fn (string $field, string $operator, mixed $value = null): array => ['field' => $field, 'operator' => $operator, 'value' => $value];

        return [
            'equal text' => [$leaf('symptoms.fever', 'eq', 'present'), TruthValue::True],
            'equal text in another case' => [$leaf('investigations.rdt.result', 'eq', 'POSITIVE'), TruthValue::True],
            'different text' => [$leaf('symptoms.fever', 'eq', 'absent'), TruthValue::False],
            'not equal' => [$leaf('symptoms.fever', 'neq', 'absent'), TruthValue::True],
            'one of several' => [$leaf('patient.sex', 'in', ['male', 'female']), TruthValue::True],
            'at the lower bound' => [$leaf('vitals.temperature_c', 'gte', 38.5), TruthValue::True],
            'not above an equal value' => [$leaf('vitals.temperature_c', 'gt', 38.5), TruthValue::False],
            'below' => [$leaf('vitals.temperature_c', 'lt', 39), TruthValue::True],
            'between' => [$leaf('vitals.temperature_c', 'between', [38, 39]), TruthValue::True],
            'outside a range' => [$leaf('vitals.temperature_c', 'between', [36, 37]), TruthValue::False],
            'number compared with text' => [$leaf('symptoms.fever', 'gt', 3), TruthValue::Unknown],
            'unrecorded value is unknown for equality' => [$leaf('symptoms.cough', 'eq', 'present'), TruthValue::Unknown],
            'unrecorded value is unknown for absence' => [$leaf('symptoms.cough', 'eq', 'absent'), TruthValue::Unknown],
            'unrecorded value is unknown for inequality' => [$leaf('symptoms.cough', 'neq', 'present'), TruthValue::Unknown],
            'missing operator sees an unrecorded value' => [$leaf('symptoms.cough', 'missing'), TruthValue::True],
            'known operator sees a recorded value' => [$leaf('symptoms.fever', 'known'), TruthValue::True],
        ];
    }

    /**
     * @param  array<string, mixed>  $leaf
     */
    #[DataProvider('leaves')]
    public function test_compares_a_single_condition(array $leaf, TruthValue $expected): void
    {
        $result = (new ConditionEvaluator)->evaluate($leaf, $this->facts());

        $this->assertSame($expected, $result->truth);
    }

    public function test_all_group_is_unknown_when_a_required_finding_is_missing(): void
    {
        $result = (new ConditionEvaluator)->evaluate(['all' => [
            ['field' => 'symptoms.fever', 'operator' => 'eq', 'value' => 'present'],
            ['field' => 'symptoms.chills', 'operator' => 'eq', 'value' => 'present'],
        ]], $this->facts());

        $this->assertSame(TruthValue::Unknown, $result->truth);
        $this->assertSame(['symptoms.fever'], array_column($result->supporting, 'field'));
        $this->assertSame(['symptoms.chills'], array_column($result->missing, 'field'));
    }

    public function test_all_group_is_false_when_one_finding_contradicts_even_if_another_is_missing(): void
    {
        $result = (new ConditionEvaluator)->evaluate(['all' => [
            ['field' => 'symptoms.headache', 'operator' => 'eq', 'value' => 'present'],
            ['field' => 'symptoms.chills', 'operator' => 'eq', 'value' => 'present'],
        ]], $this->facts());

        $this->assertSame(TruthValue::False, $result->truth);
    }

    public function test_nested_any_group_satisfies_its_parent(): void
    {
        $result = (new ConditionEvaluator)->evaluate(['all' => [
            ['field' => 'symptoms.fever', 'operator' => 'eq', 'value' => 'present'],
            ['any' => [
                ['field' => 'symptoms.chills', 'operator' => 'eq', 'value' => 'present'],
                ['all' => [
                    ['field' => 'vitals.temperature_c', 'operator' => 'gte', 'value' => 38],
                    ['field' => 'patient.sex', 'operator' => 'eq', 'value' => 'female'],
                ]],
            ]],
        ]], $this->facts());

        $this->assertSame(TruthValue::True, $result->truth);
    }

    public function test_rejects_an_unsupported_operator(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ConditionEvaluator)->evaluate(['field' => 'symptoms.fever', 'operator' => 'exec', 'value' => 'phpinfo()'], $this->facts());
    }

    public function test_rejects_an_empty_group(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ConditionEvaluator)->evaluate(['all' => []], $this->facts());
    }

    private function facts(): ClinicalFacts
    {
        return ClinicalFacts::fromArray([
            'symptoms.fever' => 'present',
            'symptoms.headache' => 'absent',
            'symptoms.chills' => 'unknown',
            'vitals.temperature_c' => 38.5,
            'patient.sex' => 'female',
            'investigations.rdt.result' => 'Positive',
        ]);
    }
}
