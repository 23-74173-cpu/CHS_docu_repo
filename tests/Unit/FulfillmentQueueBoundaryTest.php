<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class FulfillmentQueueBoundaryTest extends TestCase
{
    public function test_transactional_notifications_and_guest_status_mail_wait_for_commit(): void
    {
        $messages = [
            new \App\Notifications\RequestReceived(1, 'CFIM', 'Synthetic request'),
            new \App\Notifications\OfferReceived(1, 'CHEAR'),
            new \App\Notifications\RequestDecided(1, 'Synthetic request', 'approved'),
            new \App\Notifications\AdminSendReceived(1),
            new \App\Notifications\ShareExpiring('Synthetic title'),
            new \App\Mail\GuestStatusMail('approved', 'Synthetic reference'),
        ];
        foreach ($messages as $message) {
            $this->assertTrue($message->afterCommit, get_class($message).' must not escape a rolled-back transition.');
        }
    }
}
