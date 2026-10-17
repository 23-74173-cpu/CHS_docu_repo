<?php

namespace App\Console\Commands;

use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Notifications\RequestShareStatus;
use App\Notifications\ShareExpiring;
use App\Services\DocumentRequests;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Daily share-expiry pass. Idempotent: reminder and expiry activities are
 * recorded once per share (checked before writing), so re-runs and
 * overlapping schedules never double-notify.
 */
class ExpireShares extends Command
{
    protected $signature = 'shares:expire';

    protected $description = 'Record expired shares and remind holders one day before expiry';

    public function handle(): int
    {
        $reminded = 0;
        $expired = 0;

        // Remind holders of shares expiring within the next 24 hours.
        $dueSoon = DocumentShare::with(['document', 'recipient'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDay())
            ->get();

        foreach ($dueSoon as $share) {
            DB::transaction(function () use ($share, &$reminded): void {
                $share = DocumentShare::query()->lockForUpdate()->find($share->id);
                if (! $share || $share->expires_at === null || ! $share->isActive() || $share->expires_at->gt(now()->addDay())) {
                    return;
                }
                $already = DocumentActivity::where('document_id', $share->document_id)
                    ->where('action', DocumentActivity::EXPIRY_REMINDED)
                    ->where('meta->share_id', $share->id)
                    ->where(function ($cycle) use ($share): void {
                        $cycle->where('meta->expires_at', $share->expires_at->toIso8601String())
                            ->orWhere(fn ($legacy) => $legacy->whereNull('meta->expires_at')->whereBetween('created_at', [$share->expires_at->copy()->subDay(), $share->expires_at]));
                    })
                    ->exists();
                if ($already || ! $share->document) {
                    return;
                }
                if ($share->source === DocumentShare::SOURCE_REQUEST && $share->request_id && $share->document->committee_key !== $share->committee_key) {
                    DocumentRequests::notifyCommittee($share->document->committee_key, new RequestShareStatus($share->request_id, false, true));
                }

                if ($share->isDirect()) {
                    $share->recipient?->notify(new ShareExpiring($share->document->title));
                } else {
                    DocumentRequests::notifyCommittee(
                        $share->committee_key,
                        new ShareExpiring($share->document->title)
                    );
                }
                DocumentActivity::create([
                    'document_id' => $share->document_id,
                    'user_id' => null,
                    'action' => DocumentActivity::EXPIRY_REMINDED,
                    'meta' => ['share_id' => $share->id, 'expires_at' => $share->expires_at->toIso8601String()],
                ]);
                $reminded++;
            });
        }

        // Record newly lapsed shares (expiry itself is derived from expires_at).
        $lapsed = DocumentShare::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($lapsed as $share) {
            DB::transaction(function () use ($share, &$expired): void {
                $share = DocumentShare::query()->lockForUpdate()->find($share->id);
                if (! $share || $share->isActive()) {
                    return;
                }
                $already = DocumentActivity::where('document_id', $share->document_id)
                    ->where('action', DocumentActivity::EXPIRED)
                    ->where('meta->share_id', $share->id)
                    ->where(function ($cycle) use ($share): void {
                        $cycle->where('meta->expires_at', $share->expires_at->toIso8601String())
                            ->orWhere(fn ($legacy) => $legacy->whereNull('meta->expires_at')->where('created_at', '>=', $share->expires_at));
                    })
                    ->exists();
                if ($already) {
                    return;
                }

                if ($share->source === DocumentShare::SOURCE_REQUEST && $share->request_id) {
                    DocumentRequests::notifyCommittee($share->committee_key, new RequestShareStatus($share->request_id, true));
                    if ($share->document && $share->document->committee_key !== $share->committee_key) {
                        DocumentRequests::notifyCommittee($share->document->committee_key, new RequestShareStatus($share->request_id, true, true));
                    }
                }

                DocumentActivity::create([
                    'document_id' => $share->document_id,
                    'user_id' => null,
                    'action' => DocumentActivity::EXPIRED,
                    'meta' => ['share_id' => $share->id, 'expires_at' => $share->expires_at->toIso8601String()],
                ]);
                $expired++;
            });
        }

        $this->info("Reminded: {$reminded}. Newly expired: {$expired}.");

        return self::SUCCESS;
    }
}
