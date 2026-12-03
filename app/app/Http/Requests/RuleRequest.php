<?php

namespace App\Http\Requests;

use App\Enums\RuleCategory;
use App\Enums\Urgency;
use App\Services\Clinical\RuleConditionValidator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RuleRequest extends FormRequest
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
            'rule_key' => [Rule::requiredIf($this->isMethod('post')), 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', ...($this->isMethod('post') ? [Rule::unique('diagnosis_rules', 'rule_key')] : [])],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(RuleCategory::class)],
            'disease_id' => ['nullable', 'integer', Rule::exists('diseases', 'id'), 'required_if:category,diagnostic'],
            'conditions' => ['required', 'array'],
            'output' => ['required', 'array:summary,urgency,suggested_investigations,considerations'],
            'output.summary' => ['required', 'string', 'max:500'],
            'output.urgency' => ['required', Rule::enum(Urgency::class)],
            'output.suggested_investigations' => ['present', 'array', 'max:10'],
            'output.suggested_investigations.*' => ['string', Rule::exists('investigations', 'code')],
            'output.considerations' => ['present', 'array', 'max:10'],
            'output.considerations.*' => ['string', 'max:300'],
            'priority' => ['required', 'integer', 'between:1,1000'],
            'source_reference' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(RuleConditionValidator $conditions): array
    {
        return [
            function (Validator $validator) use ($conditions): void {
                if ($validator->errors()->has('conditions')) {
                    return;
                }

                foreach ($conditions->errors((array) $this->input('conditions')) as $message) {
                    $validator->errors()->add('conditions', $message);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rule_key.regex' => 'Use lowercase letters, numbers and underscores only.',
            'disease_id.required_if' => 'Choose the condition this rule points to.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rule_key' => 'key',
            'category' => 'type',
            'disease_id' => 'condition',
            'output.summary' => 'message to staff',
            'output.urgency' => 'urgency',
            'output.suggested_investigations' => 'suggested investigations',
            'output.considerations.*' => 'consideration',
            'source_reference' => 'source',
        ];
    }
}
