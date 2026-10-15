<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteContent;
use App\Rules\GoogleFormUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommitteeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', SiteContent::class);
    }

    public function rules(): array
    {
        return [
            'abbr' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:160'],
            'blurb' => ['nullable', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:1', 'max:99'],
            'form' => ['nullable', Rule::in(['funds', 'assistance', 'tracking'])],
            'google_form_url' => ['nullable', 'string', 'max:2048', new GoogleFormUrl],
            'head' => ['nullable', 'array'],
            'head.name' => ['nullable', 'string', 'max:120'],
            'head.position' => ['nullable', 'string', 'max:120'],
            'members' => ['nullable', 'array', 'max:30'],
            'members.*.member_id' => ['nullable', 'string', 'max:64', 'regex:/^[a-f0-9-]+$/'],
            'members.*.name' => ['required_with:members.*.member_id', 'nullable', 'string', 'max:120'],
            'members.*.position' => ['required_with:members.*.member_id', 'nullable', 'string', 'max:120'],
            'members.*.rank' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
