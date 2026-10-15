<?php

namespace App\Http\Requests\Guest;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
            'action' => ['required', 'in:claim,forward,approve,reject,corrections'],
            'notes' => ['required_unless:action,claim', 'nullable', 'string', 'max:5000'],
            'approval_assignee_id' => ['required_if:action,forward', 'nullable', 'integer', 'exists:users,id'],
        ];
    }
}
