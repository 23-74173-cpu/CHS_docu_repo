<?php

namespace App\Http\Controllers;

use App\Models\GuestDeliveryGrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestDownloadController extends Controller
{
    public function __invoke(Request $request, string $grant): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403, 'This download link is invalid or expired.');
        $record = GuestDeliveryGrant::with(['document', 'request'])->findOrFail($grant);
        abort_unless(hash_equals($record->token_hash, hash('sha256', (string) $request->query('token'))), 403, 'This download link is invalid or expired.');
        abort_unless($record->revoked_at === null && $record->expires_at->isFuture()
            && $record->download_count < $record->download_limit
            && $record->request->deliveryEligible()
            && $record->document->isApproved() && ! $record->document->restricted
            && $record->document->committee_key === $record->request->committee_key
            && Storage::disk('documents')->exists($record->document->stored_path), 403, 'This download link is invalid or expired.');
        $record->increment('download_count');
        $record->request->activities()->create(['action' => 'delivery_downloaded', 'meta' => ['grant_id' => $record->id, 'download_count' => $record->download_count]]);

        return Storage::disk('documents')->download($record->document->stored_path, Str::ascii($record->document->original_name), ['X-Content-Type-Options' => 'nosniff']);
    }
}
