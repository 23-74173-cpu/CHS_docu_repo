<?php

namespace App\Http\Requests\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Deciding a request/offer: approve (with documents, requests only),
 * accept (offers only), or decline with an optional response note.
 */
class DecideAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approve,accept,decline'],
            'document_ids' => [
                Rule::when(
                    $this->input('decision') === 'approve',
                    ['required', 'array', 'min:1', 'max:50'],
                    ['nullable', 'array', 'max:50'],
                ),
            ],
            'document_ids.*' => ['integer', 'exists:documents,id'],
            'response_note' => [
                Rule::when(
                    $this->input('decision') === 'decline',
                    ['required', 'string', 'min:3', 'max:2000'],
                    ['nullable', 'string', 'max:2000'],
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'document_ids.required' => 'Choose at least one eligible document before approving.',
            'document_ids.min' => 'Choose at least one eligible document before approving.',
            'response_note.required' => 'A reason is required to decline.',
        ];
    }
}
