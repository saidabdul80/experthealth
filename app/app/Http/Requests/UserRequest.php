<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'role' => ['required', 'string', Rule::exists('roles', 'slug'), Rule::notIn(['patient'])],
            'facility_id' => ['nullable', 'integer', Rule::exists('health_facilities', 'id')->where('active', true), 'required_unless:role,administrator'],
            'can_sign_off' => ['required', 'boolean'],
            'active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['facility_id.required_unless' => 'Choose the facility this person works in. Only the super administrator works without one.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'facility_id' => 'facility',
        ];
    }
}
