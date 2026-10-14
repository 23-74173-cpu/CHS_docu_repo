<?php

namespace App\Http\Requests\Document;

use App\Enums\DocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates document workflow transitions. The policy (not this request)
 * decides whether the actor may perform the transition; this request only
 * validates the target state shape and required feedback/reason text.
 */
class TransitionDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'to_status' => ['required', 'string', Rule::in(DocumentStatus::values())],
            'feedback' => ['nullable', 'string', 'max:5000'],
            'reason' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            // Return and reject decisions always need feedback. The
            // send-back-to-review case (pending_approval -> pending_review) is
            // enforced inside DocumentWorkflow, which knows the current state.
            $to = (string) $this->input('to_status', '');
            $needsFeedback = in_array($to, [
                DocumentStatus::RevisionRequired->value,
                DocumentStatus::Rejected->value,
            ], true);

            if ($needsFeedback && trim((string) ($this->input('feedback') ?? $this->input('reason') ?? '')) === '') {
                $validator->errors()->add('feedback', 'Feedback is required for this decision.');
            }
        });
    }

    public function feedbackText(): ?string
    {
        $text = $this->input('feedback') ?? $this->input('reason');

        return is_string($text) && trim($text) !== '' ? trim($text) : null;
    }
}
