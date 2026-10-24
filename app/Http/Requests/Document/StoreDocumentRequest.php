<?php

namespace App\Http\Requests\Document;

use App\Rules\AllowedDocument;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates committee document uploads.
 *
 * php.ini note: if the file exceeds upload_max_filesize/post_max_size,
 * PHP discards the body and no file reaches validation. withValidator()
 * turns that into a friendly error instead of a bare 413/required failure.
 */
class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'folder_id' => ['nullable', 'integer'],
            'copy_from' => ['nullable', 'integer', 'exists:documents,id'],
            'fulfillment_request_id' => ['nullable', 'integer', 'prohibits:copy_from'],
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
        $validator->after(function ($validator) {
            if ($this->hasFile('file')) {
                return;
            }

            // Multipart body arrived but PHP dropped the file: almost always
            // an over-limit upload (upload_max_filesize / post_max_size).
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
