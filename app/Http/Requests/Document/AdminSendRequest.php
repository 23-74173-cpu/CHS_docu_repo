<?php

namespace App\Http\Requests\Document;

use App\Models\Document;
use App\Services\UimContent;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Admin Send: share with committees (never the document's own), optional
 * note, optional expiry date, or no expiry. Works for restricted docs.
 * The owning committee always comes from the document, never from input.
 */
class AdminSendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $known = UimContent::knownCommitteeIds();
        $ownKey = Document::whereKey($this->route('document'))->value('committee_key');

        return [
            'committees' => ['required', 'array', 'min:1'],
            'committees.*' => ['string', 'distinct', function ($attribute, $value, $fail) use ($known, $ownKey) {
                if (! in_array($value, $known, true)) {
                    $fail('Unknown committee selected.');
                }
                if ($ownKey !== null && $value === $ownKey) {
                    $fail('A document cannot be shared with its own committee.');
                }
            }],
            'note' => ['nullable', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'no_expiry' => ['nullable', 'boolean'],
        ];
    }
}
