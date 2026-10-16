<?php

namespace App\Services;

use App\Models\CommitteeImportReceipt;
use App\Models\CommitteeRequest;
use App\Models\CommitteeRequestActivity;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CommitteeImports
{
    public function import(array $data, array $identity): CommitteeRequest
    {
        $paths = [];

        try {
            return DB::transaction(function () use ($data, $identity, &$paths): CommitteeRequest {
                $existing = CommitteeRequest::query()->where('external_form_id', $identity['id'])
                    ->where('external_response_id', $data['google_response_id'])->first();
                if ($existing) {
                    return $existing;
                }

                abort_if(CommitteeImportReceipt::where('signature_hash', $identity['signature_hash'])->exists(), 409, 'Import replay rejected.');

                $email = Str::lower(trim($data['requester_email']));
                $request = CommitteeRequest::create([
                    'committee_key' => $identity['committee_key'],
                    'kind' => CommitteeRequest::KIND_FUNDS,
                    'source' => CommitteeRequest::SOURCE_IMPORTED,
                    'submission_key' => hash('sha256', $identity['id'].'.'.$data['google_response_id']),
                    'created_by' => null,
                    'subject' => self::subject($data),
                    'requester_name' => $data['requester_name'],
                    'requester_email' => $email,
                    'external_form_id' => $identity['id'],
                    'external_response_id' => $data['google_response_id'],
                    'payload' => self::payload($data),
                    'status' => CommitteeRequest::STATUS_PENDING,
                    'workflow_stage' => CommitteeRequest::STAGE_SUBMITTED,
                ]);
                $references = [];
                $attachments = self::storeAttachments($request->id, $data['attachments'] ?? [], $paths, $references);
                if ($references !== []) {
                    $payload = $request->payload ?? [];
                    $payload['import_attachment_references'] = $references;
                    if ($attachments !== []) {
                        $payload['attachment'] = $attachments[0];
                    }
                    $payload['attachments'] = $attachments;
                    $request->update(['payload' => $payload]);
                }
                CommitteeRequestActivity::create([
                    'committee_request_id' => $request->id,
                    'user_id' => null,
                    'action' => CommitteeRequestActivity::ACTION_SUBMITTED,
                    'meta' => [
                        'committee_key' => $request->committee_key,
                        'kind' => $request->kind,
                        'source' => CommitteeRequest::SOURCE_IMPORTED,
                        'external_form_id' => $identity['id'],
                        'external_response_id' => $data['google_response_id'],
                        'submitted_at' => $data['submitted_at'],
                    ],
                ]);
                CommitteeImportReceipt::create([
                    'signature_hash' => $identity['signature_hash'], 'signed_at' => $identity['signed_at'], 'committee_request_id' => $request->id,
                ]);

                return $request;
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('documents')->delete($path);
            }
            // The database unique pair is the final concurrent-import guard.
            if ($exception instanceof QueryException && $exception->getCode() === '23000') {
                $existing = CommitteeRequest::where('external_form_id', $identity['id'])
                    ->where('external_response_id', $data['google_response_id'])->first();
                if ($existing) {
                    return $existing;
                }
            }
            throw $exception;
        }
    }

    /** @return array<string, mixed> */
    private static function payload(array $data): array
    {
        return [
            'requesting_officer' => $data['requester_name'],
            'request_type' => $data['request_type'],
            'description' => $data['details'],
            'submitted_at' => $data['submitted_at'],
        ];
    }

    private static function subject(array $data): string
    {
        $requestType = trim((string) ($data['request_type'] ?? ''));

        return $requestType !== '' ? $requestType : 'Financial request';
    }

    /**
     * @param  array<int, array<string, mixed>>  $attachments
     * @param  array<int, string>  $paths
     * @param  array<int, array{drive_file_id: string, name: string, status: string}>  $references
     * @return array<int, array{path: string, name: string, mime: string, size: int}>
     */
    private static function storeAttachments(int $requestId, array $attachments, array &$paths, array &$references): array
    {
        $stored = [];

        foreach ($attachments as $attachment) {
            $name = basename(str_replace('\\', '/', (string) ($attachment['name'] ?? 'attachment')));
            $references[] = ['drive_file_id' => $attachment['drive_file_id'], 'name' => $name, 'status' => 'unavailable'];
            $bytes = isset($attachment['content_base64']) && ! ($attachment['unavailable'] ?? false)
                ? base64_decode((string) $attachment['content_base64'], true) : false;
            if ($bytes === false || strlen($bytes) === 0 || strlen($bytes) > (int) config('guest_forms.attachment_max_bytes')) {
                continue;
            }
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
            if (! in_array($extension, config('documents.allowed_extensions'), true)
                || in_array($extension, config('documents.blocked_extensions'), true)
                || ! in_array($mime, config('documents.mime_map.'.$extension, []), true)) {
                continue;
            }
            $path = 'committee-requests/'.$requestId.'/'.Str::uuid().'.'.$extension;
            if (! Storage::disk('documents')->put($path, $bytes)) {
                continue;
            }
            $paths[] = $path;
            $references[array_key_last($references)]['status'] = 'available';
            $stored[] = ['path' => $path, 'name' => $name, 'mime' => $mime, 'size' => strlen($bytes)];
        }

        return $stored;
    }
}
