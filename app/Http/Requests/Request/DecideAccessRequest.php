<?php

namespace App\Http\Requests\Request;

use Illuminate\Foundation\Http\FormRequest;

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
            'document_ids' => ['nullable', 'array', 'max:50'],
            'document_ids.*' => ['integer', 'exists:documents,id'],
            'response_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
