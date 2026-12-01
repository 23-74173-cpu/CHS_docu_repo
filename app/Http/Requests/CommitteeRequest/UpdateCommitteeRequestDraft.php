<?php

namespace App\Http\Requests\CommitteeRequest;

use App\Models\CommitteeRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCommitteeRequestDraft extends FormRequest
{
    private ?CommitteeRequest $committeeDraft = null;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('editDraft', $this->draft()) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::rulesFor($this->draft());
    }

    public function draft(): CommitteeRequest
    {
        // Route-model binding hands over a model; scalar routes hand over the id.
        $route = $this->route('committeeRequest');
        $id = $route instanceof CommitteeRequest ? (int) $route->getKey() : (int) $route;

        return $this->committeeDraft ??= CommitteeRequest::visibleTo($this->user())->findOrFail($id);
    }

    /** @return array<string, array<int, mixed>> */
    public static function rulesFor(CommitteeRequest $draft): array
    {
        $rules = [
            'draft_revision' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'kind' => ['required', Rule::in([$draft->kind])],
        ];
        $allowed = StoreCommitteeRequest::payloadFields($draft->kind);
        foreach (StoreCommitteeRequest::originalFieldRules() as $key => $fieldRules) {
            $rules[$key] = in_array($key, $allowed, true) ? $fieldRules : ['prohibited'];
        }
        foreach (['committee_key', 'source', 'created_by', 'status', 'workflow_stage', 'submission_key', 'payload', 'attachment', 'attachments', 'consent', 'secretariat_remarks'] as $key) {
            $rules[$key] = ['prohibited'];
        }

        return $rules;
    }
}
