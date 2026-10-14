<?php

namespace App\Http\Requests\CommitteeRequest;

use App\Models\CommitteeRequest;
use App\Services\UimContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommitteeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', CommitteeRequest::class) === true
            && UimContent::isKnownCommitteeKey((string) $this->route('committee'));
    }

    public function rules(): array
    {
        $committee = (string) $this->route('committee');

        return [
            'kind' => [
                'required',
                Rule::in(match ($committee) {
                    'cfim' => ['funds'],
                    'chear' => ['assistance'],
                    'cads' => ['tracking'],
                    default => [],
                }),
            ],
            'submission_key' => ['required', 'uuid', 'max:64'],
            'description' => ['required_if:kind,funds', 'nullable', 'string', 'max:5000'],
            'org' => ['required_if:kind,assistance,funds', 'nullable', 'string', 'max:160'],
            'request_type' => ['required_if:kind,funds', 'nullable', Rule::in(['Fund request', 'Supporting documents'])],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:999999999.99'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,png,jpg,jpeg', 'max:10240'],
            'assistance_type' => ['required_if:kind,assistance', 'nullable', 'string', 'max:160'],
            'event_date' => ['required_if:kind,assistance', 'nullable', 'string', 'max:120'],
            'details' => ['required_if:kind,assistance', 'nullable', 'string', 'max:5000'],
            'document_type' => ['required_if:kind,tracking', 'nullable', 'string', 'max:120'],
            'document_link' => ['required_if:kind,tracking', 'nullable', 'url:http,https', 'max:2048'],
            'project_title' => ['required_if:kind,tracking', 'nullable', 'string', 'max:200'],
            'position_category' => ['required_if:kind,tracking', 'nullable', 'string', 'max:120'],
            'specified_position' => ['required_if:kind,tracking', 'nullable', 'string', 'max:160'],
            'finalization_status' => ['required_if:kind,tracking', 'nullable', 'string', 'max:80'],
            'consent' => ['accepted'],
            'secretariat_remarks' => ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $kind = match ((string) $this->route('committee')) {
            'cfim' => 'funds',
            'chear' => 'assistance',
            default => 'tracking',
        };

        $this->merge(['kind' => $kind]);
    }
}
