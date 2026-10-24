<?php

namespace App\Http\Requests\Document;

use App\Rules\AllowedDocument;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a controlled binary revision. Metadata stays on the document;
 * the new file becomes a new immutable version in draft state.
 */
class RevisionDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'revision_note' => ['nullable', 'string', 'max:1000'],
            'file' => [
                'required',
                'file',
                'max:'.config('documents.max_kb', 20480),
                new AllowedDocument,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'The file is too large. Maximum size is '.number_format(config('documents.max_kb', 20480) / 1024, 0).' MB.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->hasFile('file')) {
                return;
            }

            $contentLength = (int) $this->server('CONTENT_LENGTH', 0);
            if ($contentLength > 0 && str_contains((string) $this->header('Content-Type'), 'multipart')) {
                $validator->errors()->add(
                    'file',
                    'The file could not be uploaded — it likely exceeds the server limit ('.ini_get('upload_max_filesize').' per file). Try a smaller file or ask an administrator to raise upload_max_filesize and post_max_size.'
                );
            }
        });
    }
}
