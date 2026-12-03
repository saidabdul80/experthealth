<?php

namespace App\Http\Requests;

use App\Enums\FindingPresence;
use App\Enums\Severity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultationRequest extends FormRequest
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
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'string', 'max:5000'],
            'examination_notes' => ['nullable', 'string', 'max:5000'],
            'symptoms' => ['sometimes', 'array', 'max:80'],
            'symptoms.*.symptom_id' => ['required', 'integer', 'distinct', Rule::exists('symptoms', 'id')],
            'symptoms.*.presence' => ['required', Rule::enum(FindingPresence::class)],
            'symptoms.*.duration_days' => ['nullable', 'integer', 'between:0,3650'],
            'symptoms.*.severity' => ['nullable', Rule::enum(Severity::class)],
            'symptoms.*.notes' => ['nullable', 'string', 'max:500'],
            'vitals' => ['sometimes', 'nullable', 'array'],
            ...VitalRules::rules('vitals.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'chief_complaint' => 'presenting complaint',
            'examination_notes' => 'examination',
            'symptoms.*.symptom_id' => 'symptom',
            'symptoms.*.duration_days' => 'duration',
            'symptoms.*.severity' => 'severity',
            'symptoms.*.notes' => 'note',
            ...VitalRules::attributes('vitals.'),
        ];
    }
}
