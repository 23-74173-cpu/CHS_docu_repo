<?php

namespace App\Services;

use App\Models\CouncilRosterEntry;
use App\Models\GuestImportReceipt;
use App\Models\GuestRequest;
use App\Notifications\GuestRequestUpdated;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GuestImports
{
    public function import(array $data, array $identity): GuestRequest
    {
        $paths = [];
        try {
            $request = DB::transaction(function () use ($data, $identity, &$paths): GuestRequest {
                $existing = GuestRequest::query()->where('form_id', $identity['id'])
                    ->where('google_response_id', $data['google_response_id'])->first();
                if ($existing) {
                    return $existing;
                }
                abort_if(GuestImportReceipt::where('signature_hash', $identity['signature_hash'])->exists(), 409, 'Import replay rejected.');
                $email = Str::lower(trim($data['requester_email']));
                $verified = $identity['verified_email'] && $data['email_verified'];
                $roster = $verified ? CouncilRosterEntry::where('email', $email)
                    ->where('committee_key', $identity['committee_key'])->where('active', true)->first() : null;
                $safe = collect($data)->except('attachments')->all();
                $request = GuestRequest::create([
                    'form_id' => $identity['id'],
                    'google_response_id' => $data['google_response_id'],
                    'committee_key' => $identity['committee_key'],
                    'requester_name' => $data['requester_name'],
                    'requester_email' => $email,
                    'email_verified' => $verified,
                    'roster_entry_id' => $roster?->id,
                    'eligibility_status' => $roster ? 'verified' : 'unverified',
                    'request_type' => $data['request_type'],
                    'details' => $data['details'],
                    'submitted_at' => Carbon::parse($data['submitted_at'])->utc(),
                    'raw_payload' => $safe,
                    'source' => $identity['source'] ?? 'Google Forms / Guest',
                    'status' => GuestRequest::PENDING_REVIEW,
                ]);
                foreach ($data['attachments'] ?? [] as $attachment) {
                    $record = $request->attachments()->create([
                        'drive_file_id' => $attachment['drive_file_id'],
                        'name' => basename(str_replace('\\', '/', $attachment['name'])),
                    ]);
                    $bytes = isset($attachment['content_base64']) && ! ($attachment['unavailable'] ?? false)
                        ? base64_decode($attachment['content_base64'], true) : false;
                    if ($bytes === false || strlen($bytes) === 0 || strlen($bytes) > (int) config('guest_forms.attachment_max_bytes')) {
                        continue;
                    }
                    $extension = strtolower(pathinfo($record->name, PATHINFO_EXTENSION));
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
                    if (! in_array($extension, config('documents.allowed_extensions'), true)
                        || in_array($extension, config('documents.blocked_extensions'), true)
                        || ! in_array($mime, config('documents.mime_map.'.$extension, []), true)) {
                        continue;
                    }
                    $path = 'guest-requests/'.$request->id.'/'.Str::uuid().'.'.$extension;
                    if (! Storage::disk('documents')->put($path, $bytes)) {
                        continue;
                    }
                    $paths[] = $path;
                    $record->update(['stored_path' => $path, 'mime_type' => $mime, 'size' => strlen($bytes), 'status' => 'available']);
                }
                GuestImportReceipt::create([
                    'signature_hash' => $identity['signature_hash'], 'signed_at' => $identity['signed_at'], 'guest_request_id' => $request->id,
                ]);
                $request->activities()->create(['action' => 'imported', 'to_status' => $request->status]);

                return $request;
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('documents')->delete($path);
            }
            // The database unique pair is the final concurrent-import guard.
            if ($exception instanceof QueryException && $exception->getCode() === '23000') {
                $existing = GuestRequest::where('form_id', $identity['id'])
                    ->where('google_response_id', $data['google_response_id'])->first();
                if ($existing) {
                    return $existing;
                }
            }
            throw $exception;
        }

        // Dispatch failures must not trigger rollback cleanup for committed files.
        if ($request->wasRecentlyCreated) {
            DocumentRequests::notifyCommittee($request->committee_key,
                new GuestRequestUpdated($request->id, $request->reference));
        }

        return $request;
    }
}
