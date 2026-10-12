<?php

namespace App\Console\Commands;

use App\Models\DocumentActivity;
use App\Models\DocumentShare;
use App\Notifications\ShareExpiring;
use App\Services\DocumentRequests;
use Illuminate\Console\Command;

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
            $already = DocumentActivity::where('document_id', $share->document_id)
                ->where('action', DocumentActivity::EXPIRY_REMINDED)
                ->where('meta->share_id', $share->id)
                ->exists();
            if ($already || ! $share->document) {
                continue;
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
                'meta' => ['share_id' => $share->id],
            ]);
            $reminded++;
        }

        // Record newly lapsed shares (expiry itself is derived from expires_at).
        $lapsed = DocumentShare::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        foreach ($lapsed as $share) {
            $already = DocumentActivity::where('document_id', $share->document_id)
                ->where('action', DocumentActivity::EXPIRED)
                ->where('meta->share_id', $share->id)
                ->exists();
            if ($already) {
                continue;
            }

            DocumentActivity::create([
                'document_id' => $share->document_id,
                'user_id' => null,
                'action' => DocumentActivity::EXPIRED,
                'meta' => ['share_id' => $share->id],
            ]);
            $expired++;
        }

        $this->info("Reminded: {$reminded}. Newly expired: {$expired}.");

        return self::SUCCESS;
    }
}
