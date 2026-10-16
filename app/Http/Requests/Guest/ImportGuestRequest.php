<?php

namespace App\Http\Requests\Guest;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ImportGuestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->attributes->has('guest_form');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'google_response_id' => ['required', 'string', 'max:191'],
            'requester_name' => ['required', 'string', 'max:120'],
            'requester_email' => ['required', 'email:rfc', 'max:255'],
            'email_verified' => ['required', 'boolean'],
            'request_type' => ['required', 'string', 'max:60'],
            'details' => ['required', 'string', 'max:20000'],
            'submitted_at' => ['required', 'date', 'before_or_equal:now'],
            'committee' => ['prohibited'],
            'committee_key' => ['prohibited'],
            'form_id' => ['prohibited'],
            'attachments' => ['sometimes', 'array', 'max:3'],
            'attachments.*' => ['array:drive_file_id,name,content_base64,unavailable'],
            'attachments.*.drive_file_id' => ['required', 'string', 'max:255'],
            'attachments.*.name' => ['required', 'string', 'max:255'],
            'attachments.*.content_base64' => ['nullable', 'string'],
            'attachments.*.unavailable' => ['sometimes', 'boolean'],
            'answers' => ['sometimes', 'array', 'max:100'],
            'answers.*' => ['array', 'max:30'],
            'answers.*.*' => ['string', 'max:10000'],
            'cads' => ['sometimes', 'array'],
            'cads.position_category' => ['sometimes', 'string', 'max:120'],
            'cads.specified_position' => ['sometimes', 'string', 'max:160'],
            'cads.document_types' => ['sometimes', 'array', 'max:20'],
            'cads.document_types.*' => ['string', 'max:120'],
            'cads.document_url' => ['sometimes', 'url:http,https', 'max:2048'],
            'cads.project_title' => ['sometimes', 'string', 'max:200'],
            'cads.finalization_status' => ['sometimes', 'string', 'max:80'],
            'cads.requester_remarks' => ['nullable', 'string', 'max:5000'],
        ];

        return $rules;
    }
}
