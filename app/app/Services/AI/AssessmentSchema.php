<?php

namespace App\Services\AI;

use App\Enums\AssessmentStatus;
use App\Enums\Urgency;

/**
 * Strict JSON schema sent to the model. Lengths and item counts are enforced
 * locally by AIResponseValidator, because strict mode does not support them all.
 */
final class AssessmentSchema
{
    public const string NAME = 'clinical_assessment';

    /**
     * @return array{type: string, properties: array<string, mixed>, required: list<string>, additionalProperties: false}
     */
    public static function definition(): array
    {
        $strings = ['type' => 'array', 'items' => ['type' => 'string']];

        return self::object([
            'assessment_status' => ['type' => 'string', 'enum' => array_column(AssessmentStatus::cases(), 'value')],
            'summary' => ['type' => 'string'],
            'urgency' => ['type' => 'string', 'enum' => array_column(Urgency::cases(), 'value')],
            'red_flags' => $strings,
            'follow_up_questions' => $strings,
            'differential_diagnoses' => ['type' => 'array', 'items' => self::object([
                'condition' => ['type' => 'string'],
                'reasoning' => ['type' => 'string'],
                'supporting_findings' => $strings,
                'contradictory_findings' => $strings,
                'missing_evidence' => $strings,
                'source_ids' => $strings,
            ])],
            'recommended_investigations' => ['type' => 'array', 'items' => self::object([
                'name' => ['type' => 'string'],
                'rationale' => ['type' => 'string'],
            ])],
            'management_considerations' => ['type' => 'array', 'items' => self::object([
                'text' => ['type' => 'string'],
                'source_ids' => $strings,
            ])],
            'referral_advice' => ['type' => ['string', 'null']],
            'limitations' => $strings,
            'source_ids' => $strings,
        ]);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array{type: string, properties: array<string, mixed>, required: list<string>, additionalProperties: false}
     */
    private static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }
}
