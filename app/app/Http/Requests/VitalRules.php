<?php

namespace App\Http\Requests;

/**
 * Plausible ranges only: they catch typing errors and make no clinical judgement.
 */
final class VitalRules
{
    public const array MEASURES = ['temperature_c', 'systolic_bp', 'diastolic_bp', 'pulse', 'respiratory_rate', 'spo2', 'weight_kg', 'height_cm'];

    /**
     * @return array<string, list<string>>
     */
    public static function rules(string $prefix = ''): array
    {
        return [
            "{$prefix}temperature_c" => ['nullable', 'numeric', 'decimal:0,1', 'between:25,45'],
            "{$prefix}systolic_bp" => ['nullable', 'integer', 'between:40,300', "required_with:{$prefix}diastolic_bp"],
            "{$prefix}diastolic_bp" => ['nullable', 'integer', 'between:20,200', "required_with:{$prefix}systolic_bp", "lt:{$prefix}systolic_bp"],
            "{$prefix}pulse" => ['nullable', 'integer', 'between:20,250'],
            "{$prefix}respiratory_rate" => ['nullable', 'integer', 'between:4,120'],
            "{$prefix}spo2" => ['nullable', 'integer', 'between:40,100'],
            "{$prefix}weight_kg" => ['nullable', 'numeric', 'decimal:0,2', 'between:0.3,400'],
            "{$prefix}height_cm" => ['nullable', 'numeric', 'decimal:0,1', 'between:20,250'],
        ];
    }

    /**
     * Readable field names for validation messages.
     *
     * @return array<string, string>
     */
    public static function attributes(string $prefix = ''): array
    {
        return [
            "{$prefix}temperature_c" => 'temperature',
            "{$prefix}systolic_bp" => 'systolic BP',
            "{$prefix}diastolic_bp" => 'diastolic BP',
            "{$prefix}pulse" => 'pulse',
            "{$prefix}respiratory_rate" => 'respiratory rate',
            "{$prefix}spo2" => 'oxygen saturation',
            "{$prefix}weight_kg" => 'weight',
            "{$prefix}height_cm" => 'height',
        ];
    }
}
