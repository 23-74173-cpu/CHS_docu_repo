<?php

namespace App\Console\Commands;

use App\Models\GuestDeliveryGrant;
use App\Models\GuestRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireGuestDeliveries extends Command
{
    protected $signature = 'guest-deliveries:expire';

    protected $description = 'Record expired guest capabilities without deleting files or request history';

    public function handle(): int
    {
        GuestDeliveryGrant::whereNull('expired_at')->where('expires_at', '<=', now())->chunkById(100, function ($grants): void {
            foreach ($grants as $grant) {
                DB::transaction(function () use ($grant): void {
                    $request = GuestRequest::query()->lockForUpdate()->find($grant->guest_request_id);
                    $grant = GuestDeliveryGrant::query()->lockForUpdate()->find($grant->id);
                    if (! $request || ! $grant || $grant->expired_at || $grant->expires_at->isFuture()) {
                        return;
                    }
                    $grant->update(['expired_at' => now()]);
                    $request->activities()->create(['action' => 'delivery_expired', 'meta' => ['grant_id' => $grant->id]]);
                });
            }
        });
        GuestRequest::whereNotNull('ack_token_hash')->where('ack_expires_at', '<=', now())->chunkById(100, function ($requests): void {
            foreach ($requests as $request) {
                DB::transaction(function () use ($request): void {
                    $request = GuestRequest::query()->lockForUpdate()->find($request->id);
                    if (! $request?->ack_token_hash || $request->ack_expires_at?->isFuture()) {
                        return;
                    }
                    $request->update(['ack_token_hash' => null]);
                    $request->activities()->create(['action' => 'receipt_link_expired']);
                });
            }
        });
        $this->info('Expired capabilities recorded; all files and history retained.');

        return self::SUCCESS;
    }
}
