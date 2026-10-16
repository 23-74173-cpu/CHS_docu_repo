<?php

namespace App\Http\Requests\Guest;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewGuestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'in:claim,forward,approve,reject,corrections,assign_tracking_number'],
            'notes' => ['required_unless:action,claim,assign_tracking_number', 'nullable', 'string', 'max:5000'],
            'approval_assignee_id' => ['required_if:action,forward', 'nullable', 'integer', 'exists:users,id'],
            'tracking_number' => ['required_if:action,assign_tracking_number', 'nullable', 'string', 'max:120', Rule::unique('guest_requests', 'tracking_number')],
            'tracking_note' => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tracking_number')) {
            $this->merge(['tracking_number' => trim((string) $this->input('tracking_number'))]);
        }
    }
}
