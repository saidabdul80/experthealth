<?php

namespace App\Http\Requests;

use App\Enums\FindingPresence;
use App\Enums\Severity;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncSymptomsRequest extends FormRequest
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
            'symptoms' => ['present', 'array', 'max:80'],
            'symptoms.*.symptom_id' => ['required', 'integer', 'distinct', Rule::exists('symptoms', 'id')],
            'symptoms.*.presence' => ['required', Rule::enum(FindingPresence::class)],
            'symptoms.*.duration_days' => ['nullable', 'integer', 'between:0,3650'],
            'symptoms.*.severity' => ['nullable', Rule::enum(Severity::class)],
            'symptoms.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'symptoms.*.symptom_id' => 'symptom',
            'symptoms.*.duration_days' => 'duration',
            'symptoms.*.severity' => 'severity',
            'symptoms.*.notes' => 'note',
        ];
    }
}
