<?php

namespace Tests\Unit;

use App\Mail\GuestStatusMail;
use App\Notifications\AdminSendReceived;
use App\Notifications\OfferReceived;
use App\Notifications\RequestDecided;
use App\Notifications\RequestReceived;
use App\Notifications\ShareExpiring;
use PHPUnit\Framework\TestCase;

class FulfillmentQueueBoundaryTest extends TestCase
{
    public function test_transactional_notifications_and_guest_status_mail_wait_for_commit(): void
    {
        $messages = [
            new RequestReceived(1, 'CFIM', 'Synthetic request'),
            new OfferReceived(1, 'CHEAR'),
            new RequestDecided(1, 'Synthetic request', 'approved'),
            new AdminSendReceived(1),
            new ShareExpiring('Synthetic title'),
            new GuestStatusMail('approved', 'Synthetic reference'),
        ];
        foreach ($messages as $message) {
            $this->assertTrue($message->afterCommit, get_class($message).' must not escape a rolled-back transition.');
        }
    }
}
