<?php

namespace App\Http\Requests\Admin;

use App\Models\SiteContent;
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
            'form' => ['nullable', Rule::in(['funds', 'assistance', 'tracking'])],
            'head.name' => ['required', 'string', 'max:120'],
            'head.position' => ['required', 'string', 'max:120'],
            'members' => ['required', 'array', 'min:1', 'max:30'],
            'members.*.member_id' => ['nullable', 'string', 'max:64', 'regex:/^[a-f0-9-]+$/'],
            'members.*.name' => ['required', 'string', 'max:120'],
            'members.*.position' => ['required', 'string', 'max:120'],
            'members.*.rank' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
