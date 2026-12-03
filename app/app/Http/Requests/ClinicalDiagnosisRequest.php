<?php

namespace App\Http\Requests;

use App\Enums\AiAssessmentState;
use App\Enums\ReviewDecision;
use App\Models\Consultation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicalDiagnosisRequest extends FormRequest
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
            'disease_id' => ['nullable', 'integer', Rule::exists('diseases', 'id')],
            'diagnosis_text' => ['required', 'string', 'max:255'],
            'review_decision' => ['required', Rule::enum(ReviewDecision::class)],
            'ai_assessment_id' => [
                'nullable',
                'integer',
                Rule::requiredIf($this->input('review_decision') !== ReviewDecision::Manual->value),
                Rule::exists('ai_assessments', 'id')
                    ->where('consultation_id', $this->consultationId())
                    ->where('status', AiAssessmentState::Completed->value),
            ],
            'reasoning' => ['nullable', 'string', 'max:5000'],
            'management_plan' => ['nullable', 'string', 'max:5000'],
            'referral' => ['nullable', 'string', 'max:2000'],
            'approved_advice' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function consultationId(): ?int
    {
        $consultation = $this->route('consultation');

        return $consultation instanceof Consultation ? $consultation->id : null;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['ai_assessment_id.required' => 'Choose the assessment you reviewed, or record a manual decision.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'disease_id' => 'catalogue condition',
            'diagnosis_text' => 'diagnosis',
            'ai_assessment_id' => 'suggestion',
            'approved_advice' => 'advice for the patient',
        ];
    }
}
