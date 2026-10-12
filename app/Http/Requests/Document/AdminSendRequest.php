<?php

namespace App\Http\Requests\Document;

use App\Models\Document;
use App\Models\User;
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
            'committees' => ['nullable', 'array', 'min:1', 'required_without:users'],
            'committees.*' => ['string', 'distinct', function ($attribute, $value, $fail) use ($known, $ownKey) {
                if (! in_array($value, $known, true)) {
                    $fail('Unknown committee selected.');
                }
                if ($ownKey !== null && $value === $ownKey) {
                    $fail('A document cannot be shared with its own committee.');
                }
            }],
            'users' => ['nullable', 'array', 'min:1', 'required_without:committees'],
            'users.*' => ['integer', 'distinct', 'exists:users,id', function ($attribute, $value, $fail): void {
                if (! User::query()->whereKey($value)->where('role', User::ROLE_ADMIN)->where('admin_role', User::ADMIN_ROLE_EXECUTIVE)->exists()) {
                    $fail('Only executive accounts can receive direct document access.');
                }
            }],
            'note' => ['nullable', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'no_expiry' => ['nullable', 'boolean'],
        ];
    }
}
