<?php

namespace App\Http\Requests;

use App\Enums\ConsultationStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateConsultationRequest extends FormRequest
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
            'chief_complaint' => ['sometimes', 'required', 'string', 'max:2000'],
            'history' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'examination_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'status' => ['sometimes', Rule::enum(ConsultationStatus::class)->except(ConsultationStatus::Completed)],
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
        ];
    }
}
