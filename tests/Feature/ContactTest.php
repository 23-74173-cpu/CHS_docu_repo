<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use App\Models\CouncilContact;
use App\Services\ContactDirectory;
use App\Services\UimContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_payload_contains_recipient_ids_but_not_private_addresses(): void
    {
        $payload = UimContent::publishedPayload();
        $json = json_encode($payload);

        $this->assertNotNull($payload['council']['contact_id']);
        $this->assertNotNull($payload['leaders'][1]['contact_id']);
        $this->assertSame(
            $payload['leaders'][2]['contact_id'],
            collect($payload['committees'][1]['members'])->firstWhere('name', 'Villacrusis, JC Zylene, Castillo')['contact_id'],
        );
        $this->assertStringNotContainsString('24-79599@g.batstate-u.edu.ph', $json);
        $this->assertStringNotContainsString('25-73280@g.bastate-u.edu.ph', $json);
    }

    public function test_contact_queues_mail_to_the_stored_recipient_and_uses_sender_as_reply_to(): void
    {
        Mail::fake();
        $recipient = CouncilContact::where('key', 'pepino')->firstOrFail();

        $this->postJson('/contact', [
            'recipient_id' => $recipient->id,
            'name' => 'A Student',
            'email' => 'student@example.com',
            'subject' => 'Question about the council',
            'message' => 'Please let me know which committee handles this question.',
        ])->assertOk()->assertJson([
            'message' => 'Your message is queued for delivery to the council. Queuing is not a guarantee of delivery or a reply.',
        ]);

        // The request must not touch a mail transport: the message is queued
        // (see ContactMessage implements ShouldQueue) and delivered out of band.
        Mail::assertNothingSent();
        Mail::assertQueued(ContactMessage::class, function (ContactMessage $mail) use ($recipient): bool {
            return $mail->hasTo($recipient->email)
                && $mail->hasReplyTo('student@example.com')
                && $mail->subjectLine === 'Question about the council';
        });
    }

    public function test_unverified_recipient_is_not_contactable(): void
    {
        Mail::fake();
        $recipient = CouncilContact::where('key', 'dabu')->firstOrFail();

        $this->postJson('/contact', [
            'recipient_id' => $recipient->id,
            'name' => 'A Student',
            'email' => 'student@example.com',
            'subject' => 'Question',
            'message' => 'Please confirm the correct address before sending this message.',
        ])->assertStatus(422)->assertJsonPath('message', 'This contact address still needs verification.');

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_contact_recipient_mapping_survives_a_display_name_edit(): void
    {
        $payload = [
            'council' => [],
            'leaders' => [[
                'name' => 'Renamed President',
                'contact_key' => 'pepino',
            ]],
            'committees' => [],
        ];

        $attached = ContactDirectory::attachRecipientIds($payload);

        $this->assertSame(
            CouncilContact::where('key', 'pepino')->value('id'),
            $attached['leaders'][0]['contact_id'],
        );
    }

    public function test_contact_validates_sender_and_recipient_fields(): void
    {
        $this->postJson('/contact', [
            'recipient_id' => 999999,
            'name' => '',
            'email' => 'not-an-email',
            'subject' => 'x',
            'message' => 'short',
        ])->assertStatus(422)->assertJsonValidationErrors([
            'recipient_id', 'name', 'email', 'subject', 'message',
        ]);
    }
}
