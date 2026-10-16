<?php

namespace App\Services;

use App\Models\CommitteeRequest;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CommitteeRequestFiles
{
    public static function downloadFirst(CommitteeRequest $request): StreamedResponse
    {
        foreach ($request->supportingAttachments() as $index => $file) {
            if (($file['status'] ?? '') === 'available') {
                return self::response($request, $index, true);
            }
        }

        abort(404);
    }

    public static function response(CommitteeRequest $request, int $index, bool $download = false): StreamedResponse
    {
        $file = $request->supportingAttachments()[$index] ?? null;
        abort_unless(is_array($file) && ($file['status'] ?? '') === 'available' && is_string($file['path'] ?? null), 404);
        $disk = Storage::disk('documents');
        abort_unless($disk->exists($file['path']), 404);
        // Do not trust a stored filename or client-supplied MIME for inline rendering.
        $mime = $disk->mimeType($file['path']) ?: 'application/octet-stream';
        $inline = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'], true);

        return $disk->response(
            $file['path'],
            str_replace(["\r", "\n"], '', basename(str_replace('\\', '/', (string) ($file['name'] ?? 'attachment')))),
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
                'Content-Security-Policy' => "sandbox; default-src 'none'; frame-ancestors 'self'",
                'X-Frame-Options' => 'SAMEORIGIN',
            ],
            $download || ! $inline ? 'attachment' : 'inline',
        );
    }
}
