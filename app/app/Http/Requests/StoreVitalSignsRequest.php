<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreVitalSignsRequest extends FormRequest
{
    /**
     * Authorization is enforced by policies in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...VitalRules::rules(),
            'recorded_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (collect($this->only(VitalRules::MEASURES))->filter(fn (mixed $value): bool => filled($value))->isEmpty()) {
                    $validator->errors()->add('temperature_c', 'Record at least one measurement.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...VitalRules::attributes(),
        ];
    }
}
