<?php

namespace App\Http\Requests\Document;

use App\Models\Document;
use App\Services\UimContent;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Share targets must be known committee ids and never the document's own
 * committee. The owning committee always comes from the document, never
 * from request input.
 */
class ShareDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $known = UimContent::knownCommitteeIds();
        // The owning committee comes from the document row, never from input.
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
        ];
    }
}
