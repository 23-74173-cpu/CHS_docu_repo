<?php

namespace App\Http\Requests;

use App\Services\CommitteeRegistry;
use App\Services\CommitteeWorkflowAuthorities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CommitteeWorkflowAuthorityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'committee_key' => ['required', Rule::in(CommitteeRegistry::keys())],
            'reviewer_ids' => ['required', 'array', 'min:1'],
            'reviewer_ids.*' => ['required', 'integer', 'distinct'],
            'approver_ids' => ['required', 'array', 'min:1'],
            'approver_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $committee = (string) $this->input('committee_key');
            $reviewerIds = array_values((array) $this->input('reviewer_ids', []));
            $approverIds = array_values((array) $this->input('approver_ids', []));
            $invalidReviewers = CommitteeWorkflowAuthorities::invalidUserIds($committee, 'Project Head', $reviewerIds);
            $invalidApprovers = CommitteeWorkflowAuthorities::invalidUserIds($committee, 'Facilitating Officer', $approverIds);

            foreach ($reviewerIds as $index => $id) {
                if (in_array((int) $id, $invalidReviewers, true)) {
                    $validator->errors()->add("reviewer_ids.{$index}", 'The selected reviewer is not an eligible Project Head for this committee.');
                }
            }
            foreach ($approverIds as $index => $id) {
                if (in_array((int) $id, $invalidApprovers, true)) {
                    $validator->errors()->add("approver_ids.{$index}", 'The selected approver is not an eligible Facilitating Officer for this committee.');
                }
            }
        });
    }
}
