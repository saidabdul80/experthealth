<?php

namespace App\Services\AI;

use App\Enums\AiFailure;
use App\Enums\AssessmentStatus;
use App\Enums\Urgency;
use App\Exceptions\AIServiceException;
use JsonException;

/**
 * Treats model output as untrusted. Anything that does not match the contract,
 * or cites a source that was not supplied, is rejected outright.
 */
class AIResponseValidator
{
    private const int MAX_TEXT = 2000;

    private const int MAX_ITEM = 600;

    private const int MAX_ITEMS = 12;

    private const int MAX_DIFFERENTIALS = 8;

    private const string DOSE_PATTERN = '/\b\d+(?:[.,]\d+)?\s*(?:mg|mcg|µg|micrograms?|milligrams?|grams?|g|ml|iu|units?|tablets?|capsules?|drops?)\b(?!\s*(?:\/|per\b))|\b\d+(?:[.,]\d+)?\s*(?:mg|mcg|µg|g|ml)\s*\/\s*kg\b/iu';

    /**
     * @param  list<string>  $allowedSourceIds
     * @return array<string, mixed>
     *
     * @throws AIServiceException
     */
    public function validate(string $json, array $allowedSourceIds): array
    {
        try {
            $output = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new AIServiceException(AiFailure::InvalidResponse, 'not valid JSON');
        }

        $output = $this->object($output, AssessmentSchema::definition()['required'], 'root');

        $this->enum($output['assessment_status'], array_column(AssessmentStatus::cases(), 'value'), 'assessment_status');
        $this->enum($output['urgency'], array_column(Urgency::cases(), 'value'), 'urgency');
        $this->text($output['summary'], self::MAX_TEXT, 'summary');

        foreach (['red_flags', 'follow_up_questions', 'limitations'] as $field) {
            $this->textList($output[$field], $field);
        }

        if ($output['referral_advice'] !== null) {
            $this->text($output['referral_advice'], self::MAX_TEXT, 'referral_advice');
        }

        foreach ($this->items($output['differential_diagnoses'], self::MAX_DIFFERENTIALS, 'differential_diagnoses') as $item) {
            $item = $this->object($item, ['condition', 'reasoning', 'supporting_findings', 'contradictory_findings', 'missing_evidence', 'source_ids'], 'differential');
            $this->text($item['condition'], 200, 'condition');
            $this->text($item['reasoning'], self::MAX_TEXT, 'reasoning');
            $this->textList($item['supporting_findings'], 'supporting_findings');
            $this->textList($item['contradictory_findings'], 'contradictory_findings');
            $this->textList($item['missing_evidence'], 'missing_evidence');
            $this->sources($item['source_ids'], $allowedSourceIds);
        }

        foreach ($this->items($output['recommended_investigations'], self::MAX_ITEMS, 'recommended_investigations') as $item) {
            $item = $this->object($item, ['name', 'rationale'], 'investigation');
            $this->text($item['name'], 200, 'name');
            $this->text($item['rationale'], self::MAX_ITEM, 'rationale');
        }

        foreach ($this->items($output['management_considerations'], self::MAX_ITEMS, 'management_considerations') as $item) {
            $item = $this->object($item, ['text', 'source_ids'], 'management');
            $this->text($item['text'], self::MAX_ITEM, 'text');
            $this->sources($item['source_ids'], $allowedSourceIds);
        }

        $this->sources($output['source_ids'], $allowedSourceIds);

        return $this->withholdDosing($output);
    }

    /**
     * The assistant must not prescribe. Items that name a dose are removed and
     * the removal is disclosed, instead of being silently shown.
     *
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    private function withholdDosing(array $output): array
    {
        $withheld = 0;
        $kept = [];

        foreach ($output['management_considerations'] as $item) {
            if (preg_match(self::DOSE_PATTERN, $item['text']) === 1) {
                $withheld++;
            } else {
                $kept[] = $item;
            }
        }

        $output['management_considerations'] = $kept;

        if ($output['referral_advice'] !== null && preg_match(self::DOSE_PATTERN, $output['referral_advice']) === 1) {
            $output['referral_advice'] = null;
            $withheld++;
        }

        if ($withheld > 0) {
            $output['limitations'][] = "{$withheld} suggestion(s) containing medicine dosing were withheld. This tool does not prescribe.";
        }

        return $output;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    private function object(mixed $value, array $keys, string $label): array
    {
        if (! is_array($value)) {
            $this->reject("{$label} is not an object");
        }

        $missing = array_diff($keys, array_keys($value));
        $unexpected = array_diff(array_keys($value), $keys);

        if ($missing !== [] || $unexpected !== []) {
            $this->reject("{$label} has missing or unexpected fields");
        }

        return $value;
    }

    /**
     * @return list<mixed>
     */
    private function items(mixed $value, int $max, string $label): array
    {
        if (! is_array($value) || ! array_is_list($value) || count($value) > $max) {
            $this->reject("{$label} is not a valid list");
        }

        return $value;
    }

    /**
     * @param  list<string>  $allowed
     */
    private function enum(mixed $value, array $allowed, string $label): void
    {
        if (! in_array($value, $allowed, true)) {
            $this->reject("{$label} has an unsupported value");
        }
    }

    private function text(mixed $value, int $max, string $label): void
    {
        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > $max) {
            $this->reject("{$label} is not valid text");
        }
    }

    private function textList(mixed $value, string $label): void
    {
        foreach ($this->items($value, self::MAX_ITEMS, $label) as $item) {
            $this->text($item, self::MAX_ITEM, $label);
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    private function sources(mixed $value, array $allowed): void
    {
        foreach ($this->items($value, self::MAX_ITEMS, 'source_ids') as $sourceId) {
            if (! in_array($sourceId, $allowed, true)) {
                $this->reject('unknown source reference');
            }
        }
    }

    private function reject(string $reason): never
    {
        throw new AIServiceException(AiFailure::InvalidResponse, $reason);
    }
}
