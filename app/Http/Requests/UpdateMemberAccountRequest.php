<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\UimContent;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateMemberAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageMembers', User::class) === true && $this->route('member') instanceof User && ! $this->route('member')->isAdmin();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('member')->id)],
            'password' => ['nullable', 'string', 'confirmed', PasswordPolicy::rule()],
            'committee_key' => ['nullable', 'string', 'max:60', Rule::in(UimContent::knownCommitteeIds())],
            'position' => ['nullable', 'string', 'max:120'],
            'assignments_present' => ['required', Rule::in(['1', 1])],
            'assignments' => ['nullable', 'array', 'max:20'],
            'assignments.*.committee_key' => ['required', 'string', 'max:60', Rule::in(UimContent::knownCommitteeIds())],
            'assignments.*.position' => ['nullable', 'string', 'max:120'],
            'assignments.*.position_preset' => ['nullable', 'string', Rule::in([...config('committees.member_positions', []), 'Other'])],
            'assignments.*.position_other' => ['nullable', 'string', 'max:120'],
            'assignments.*.active' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }
}
