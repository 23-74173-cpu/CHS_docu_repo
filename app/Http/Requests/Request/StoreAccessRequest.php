<?php

namespace App\Http\Requests\Request;

use App\Models\DocumentRequest;
use App\Services\CommitteeContext;
use App\Services\DocumentRequests;
use App\Services\UimContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filing an access request: target must be a known committee that is not
 * your own, and no duplicate open request with the same target + subject.
 */
class StoreAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        CommitteeContext::current($this, $user);
        $known = UimContent::knownCommitteeIds();

        return [
            'to_committee_key' => [
                'required', 'string',
                Rule::in($known),
                function ($attribute, $value, $fail) use ($user) {
                    if ($user->belongsToCommittee($value)) {
                        $fail('You cannot request documents from your own committee.');
                    }
                },
            ],
            'type' => ['nullable', 'string', 'max:40'],
            'requested_item' => ['nullable', 'string', 'max:160'],
            'subject' => ['required', 'string', 'max:160'],
            'purpose' => ['required', 'string', 'max:2000'],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'due_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'requested_document_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($user): void {
                if (! DocumentRequests::knownTargets($user, CommitteeContext::current($this, $user))
                    ->whereKey($value)->where('committee_key', $this->input('to_committee_key'))->exists()) {
                    $fail('Choose a currently visible eligible document or use a free-text request.');
                }
            }],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->any()) {
                return;
            }

            $type = (string) ($this->input('type') ?: DocumentRequest::TYPE_DOCUMENT_ACCESS);
            $options = UimContent::requestTypeOptions($this->input('to_committee_key'));
            if (! array_key_exists($type, $options)) {
                $validator->errors()->add('type', 'Choose a published request type for the selected committee.');
            }

            if ($type === DocumentRequest::TYPE_OTHER && ! $this->filled('requested_item')) {
                $validator->errors()->add('requested_item', 'Describe the requested item when choosing Other.');
            }

            if ($type !== DocumentRequest::TYPE_OTHER && $this->filled('requested_item')) {
                $validator->errors()->add('requested_item', 'This field is only used when choosing Other.');
            }

            if ($validator->errors()->any()) {
                return;
            }

            $user = $this->user();
            $duplicate = DocumentRequest::where('kind', DocumentRequest::KIND_REQUEST)
                ->where('status', DocumentRequest::STATUS_PENDING)
                ->where('from_committee_key', CommitteeContext::current($this, $user))
                ->where('to_committee_key', $this->input('to_committee_key'))
                ->where('subject', $this->input('subject'))
                ->exists();
            if ($duplicate) {
                $validator->errors()->add('subject', 'An open request with the same target and subject already exists.');
            }
        });
    }
}
