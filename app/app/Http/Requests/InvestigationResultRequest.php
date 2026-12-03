<?php

namespace App\Http\Requests;

use App\Enums\InvestigationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvestigationResultRequest extends FormRequest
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
            'investigation_id' => [Rule::requiredIf($this->isMethod('post')), 'integer', Rule::exists('investigations', 'id')->where('active', true)],
            'status' => ['required', Rule::enum(InvestigationStatus::class)],
            'result' => ['nullable', 'string', 'max:255', 'required_if:status,resulted'],
            'unit' => ['nullable', 'string', 'max:32'],
            'reference_range' => ['nullable', 'string', 'max:64'],
            'recorded_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['result.required_if' => 'Enter the result before marking this test as resulted.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'investigation_id' => 'investigation',
        ];
    }
}
