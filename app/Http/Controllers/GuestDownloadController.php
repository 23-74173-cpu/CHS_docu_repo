<?php

namespace App\Http\Controllers;

use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use App\Services\DocumentVersions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestDownloadController extends Controller
{
    public function __invoke(Request $request, string $grant): StreamedResponse
    {
        abort_unless($request->hasValidSignature(), 403, 'This download link is invalid or expired.');
        $seed = GuestDeliveryGrant::findOrFail($grant);
        $record = DB::transaction(function () use ($request, $grant, $seed): GuestDeliveryGrant {
            $guest = GuestRequest::query()->lockForUpdate()->findOrFail($seed->guest_request_id);
            $record = GuestDeliveryGrant::with(['document', 'version'])->lockForUpdate()->findOrFail($grant);
            $record->setRelation('request', $guest);
            $version = $record->document ? DocumentVersions::approvedVersionForGrant($record->document, $record->version) : null;
            abort_unless(hash_equals($record->token_hash, hash('sha256', (string) $request->query('token'))), 403, 'This download link is invalid or expired.');
            abort_unless($record->revoked_at === null && $record->expires_at->isFuture()
                && $record->download_count < $record->download_limit
                && $guest->status === GuestRequest::APPROVED && hash_equals($record->recipient_email, $guest->requester_email)
                && $record->request->deliveryEligible()
                && $record->document && $version && ! $record->document->restricted
                && $record->document->committee_key === $record->request->committee_key
                && Storage::disk('documents')->exists($version->stored_path), 403, 'This download link is invalid or expired.');
            $record->increment('download_count');
            $record->request->activities()->create(['action' => 'delivery_downloaded', 'meta' => ['grant_id' => $record->id, 'document_version_id' => $version->id, 'download_count' => $record->download_count]]);

            return $record;
        });

        abort_unless($record->document !== null, 404);
        $version = DocumentVersions::approvedVersionForGrant($record->document, $record->version);
        abort_unless($version !== null, 404);

        return Storage::disk('documents')->download($version->stored_path, Str::ascii($version->original_name), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']);
    }
}
