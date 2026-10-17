<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\DocumentShare;
use App\Models\User;
use App\Notifications\AdminSendReceived;
use App\Notifications\CommitteeRequestUpdated;
use App\Notifications\DocumentWorkflowUpdated;
use App\Notifications\GuestDeliveryFailed;
use App\Notifications\GuestRequestUpdated;
use App\Notifications\OfferReceived;
use App\Notifications\RequestDecided;
use App\Notifications\RequestReceived;
use App\Notifications\RequestShareStatus;
use App\Notifications\ShareExpiring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification;
use Tests\TestCase;

/**
 * Guards the P2-05 decision: database notifications are the in-app source of
 * truth, email copies are OPTIONAL / NOT VERIFIED until a real transport and a
 * user consent model exist. It also pins the data-minimisation and duplicate
 * suppression properties those notifications rely on.
 *
 * See "Notification delivery model" in docs/OPERATIONS.md.
 */
class NotificationPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $committee = 'cfim'): User
    {
        return User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => $committee]);
    }

    /**
     * @return array<int, Notification>
     */
    private function internalNotifications(): array
    {
        return [
            new RequestReceived(1, 'CHEAR', 'Quarterly access'),
            new RequestShareStatus(1, false),
            new RequestShareStatus(1, true),
            new ShareExpiring('Shared report'),
            new AdminSendReceived(2),
            new OfferReceived(1, 'CHEAR'),
            new RequestDecided(1, 'Quarterly access', 'approved', null, 2),
            new RequestDecided(1, 'Quarterly access', 'declined', 'Out of scope'),
            new CommitteeRequestUpdated(1, 'Printing support', 'comment', 'Please advise.'),
            new DocumentWorkflowUpdated(1, 'Shared report', 'approved'),
            new GuestRequestUpdated(1, 'UIM-2026-0001'),
            new GuestDeliveryFailed(1),
        ];
    }

    public function test_internal_notifications_stay_database_only_pending_transport_and_preferences(): void
    {
        $user = $this->member();

        foreach ($this->internalNotifications() as $notification) {
            // If mail is added, this test (and the docs decision) must move in
            // the same change: transport verified, consent model shipped,
            // payload minimised, queue verified.
            $this->assertSame(['database'], $notification->via($user), $notification::class);
        }
    }

    public function test_database_payloads_expose_no_private_document_data_or_tokens(): void
    {
        $user = $this->member();

        foreach ($this->internalNotifications() as $notification) {
            $payload = $notification->toDatabase($user);
            $encoded = json_encode($payload, JSON_THROW_ON_ERROR);

            // The bell renders title/body and links internally.
            $this->assertArrayHasKey('title', $payload, $notification::class);
            $this->assertArrayHasKey('body', $payload, $notification::class);
            $this->assertArrayHasKey('url', $payload, $notification::class);

            // Links stay on the application host and carry no signature/token.
            $this->assertSame(
                parse_url((string) config('app.url'), PHP_URL_HOST),
                parse_url((string) $payload['url'], PHP_URL_HOST),
                $notification::class,
            );
            $this->assertStringNotContainsString('signature=', $encoded);
            $this->assertStringNotContainsString('expires=', $encoded);
            $this->assertStringNotContainsString('token=', $encoded);

            // No storage coordinates, file hashes, private paths, or addresses
            // leak into a payload that renders outside a policy-checked request.
            $this->assertStringNotContainsString('stored_path', $encoded, $notification::class);
            $this->assertStringNotContainsString('/storage/', $encoded, $notification::class);
            $this->assertStringNotContainsString('private/', $encoded, $notification::class);
            $this->assertDoesNotMatchRegularExpression('/\b[a-f0-9]{64}\b/', $encoded, $notification::class);
            $this->assertDoesNotMatchRegularExpression('/[\w.+-]+@[\w-]+\.[\w.-]+/', $encoded, $notification::class);
        }
    }

    public function test_expiry_reminder_is_emitted_once_per_share_per_cycle(): void
    {
        $owner = $this->member('cfim');
        $recipient = $this->member('chear');

        $document = Document::create([
            'committee_key' => $owner->committee_key,
            'uploaded_by' => $owner->id,
            'title' => 'Fading report',
            'original_name' => 'fading.pdf',
            'stored_path' => 'reports/fading.pdf',
            'mime_type' => 'application/pdf',
            'size' => 100,
            'hash' => hash('sha256', 'fading-report'),
        ]);
        DocumentShare::create([
            'document_id' => $document->id,
            'recipient_user_id' => $recipient->id,
            'shared_by' => $owner->id,
            'expires_at' => now()->addHours(12),
        ]);

        // Re-running the scheduler (the daily pass and any overlap) must not
        // duplicate the reminder.
        $this->artisan('shares:expire')->assertSuccessful();
        $this->artisan('shares:expire')->assertSuccessful();

        $this->assertSame(
            1,
            $recipient->notifications()->where('type', ShareExpiring::class)->count(),
        );
    }
}
