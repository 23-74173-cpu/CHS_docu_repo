<?php

namespace App\Http\Requests\Request;

use App\Services\CommitteeContext;
use App\Services\UimContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Offering one of your own committee's documents. Document ownership and
 * the restricted flag are re-checked in the service at accept time too.
 */
class StoreOfferRequest extends FormRequest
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
                        $fail('You cannot offer documents to your own committee.');
                    }
                },
            ],
            'subject' => ['nullable', 'string', 'max:160'],
            'note' => ['nullable', 'string', 'max:500'],
            'reference_no' => ['nullable', 'string', 'max:60'],
        ];
    }
}
