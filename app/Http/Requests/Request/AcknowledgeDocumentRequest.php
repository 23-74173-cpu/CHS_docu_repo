<?php

namespace App\Http\Requests\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AcknowledgeDocumentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isMember() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'fulfilled_at' => ['prohibited'],
            'fulfilled_by' => ['prohibited'],
            'delivered_at' => ['prohibited'],
            'committee_key' => ['prohibited'],
        ];
    }
}
