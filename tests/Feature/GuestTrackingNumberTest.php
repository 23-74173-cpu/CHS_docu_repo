<?php

namespace Tests\Feature;

use App\Mail\GuestTrackingNumberAssignedMail;
use App\Models\CommitteeWorkflowAuthority;
use App\Models\GuestRequest;
use App\Models\GuestRequestActivity;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuestTrackingNumberTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_cads_secretariat_can_assign_a_unique_tracking_number_once(): void
    {
        Mail::fake();
        $secretariat = $this->user('Secretary General / Facilitating Officer');
        $request = GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'status' => GuestRequest::APPROVED,
            'requester_email' => 'requester@example.test',
        ]);

        $this->actingAs($secretariat)
            ->post(route('guest-requests.transition', $request), [
                'action' => 'assign_tracking_number',
                'tracking_number' => 'CADS-LOCAL-17',
                'tracking_note' => 'Assigned after final review.',
            ])
            ->assertRedirect();

        $request->refresh();
        $this->assertSame('CADS-LOCAL-17', $request->tracking_number);
        $this->assertSame($secretariat->id, $request->tracking_assigned_by);
        $this->assertNotNull($request->tracking_assigned_at);
        $this->assertSame('Assigned after final review.', $request->tracking_assignment_note);
        $this->assertSame('tracking_number_assigned', $request->activities()->latest('id')->value('action'));
        Mail::assertQueued(GuestTrackingNumberAssignedMail::class, function (GuestTrackingNumberAssignedMail $mail) use ($request): bool {
            return $mail->reference === $request->reference && $mail->trackingNumber === 'CADS-LOCAL-17';
        });

        $this->actingAs($secretariat)
            ->post(route('guest-requests.transition', $request), [
                'action' => 'assign_tracking_number',
                'tracking_number' => 'CADS-LOCAL-18',
            ])
            ->assertForbidden();
    }

    public function test_regular_cads_member_cannot_assign_a_tracking_number(): void
    {
        $member = $this->user('CADS Member');
        $request = GuestRequest::factory()->create(['committee_key' => 'cads', 'status' => GuestRequest::APPROVED]);

        $this->actingAs($member)
            ->post(route('guest-requests.transition', $request), [
                'action' => 'assign_tracking_number',
                'tracking_number' => 'UNAUTHORIZED-1',
            ])
            ->assertForbidden();
    }

    public function test_tracking_number_is_unique(): void
    {
        $secretariat = $this->user('Secretariat');
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'status' => GuestRequest::APPROVED,
            'tracking_number' => 'CADS-LOCAL-19',
        ]);
        $request = GuestRequest::factory()->create(['committee_key' => 'cads', 'status' => GuestRequest::APPROVED]);

        $this->actingAs($secretariat)
            ->post(route('guest-requests.transition', $request), [
                'action' => 'assign_tracking_number',
                'tracking_number' => 'CADS-LOCAL-19',
            ])
            ->assertSessionHasErrors('tracking_number');
    }

    public function test_cads_details_show_answers_and_document_link_to_authorized_members(): void
    {
        $member = $this->user('CADS Member');
        $request = GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'raw_payload' => [
                'cads' => [
                    'position_category' => 'Committee Head',
                    'specified_position' => 'CADS Head',
                    'document_types' => ['Resolution', 'Minutes of the Meeting'],
                    'document_url' => 'https://docs.google.com/document/d/cads-document/edit',
                    'project_title' => 'Academic documents',
                    'finalization_status' => 'In Progress',
                    'requester_remarks' => 'Review the latest version.',
                ],
            ],
        ]);

        $this->actingAs($member)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('data-request-overview-modal', false)
            ->assertSee(route('guest-requests.show', $request), false);
        $this->get(route('guest-requests.show', $request))->assertOk()
            ->assertSee('Position category', false)
            ->assertSee('Minutes of the Meeting', false)
            ->assertSee('Open Document', false)
            ->assertSee('https://docs.google.com/document/d/cads-document/edit', false)
            ->assertSee('Tracking number');
    }

    public function test_guest_request_dates_display_in_philippine_time_without_changing_utc_storage(): void
    {
        $member = $this->user('CADS Member');
        $request = GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'submitted_at' => '2026-10-16 15:45:08',
            'tracking_number' => 'CADS-TIMEZONE-1',
            'tracking_assigned_at' => '2026-10-16 16:05:00',
        ]);
        GuestRequestActivity::factory()->create([
            'guest_request_id' => $request->id,
            'action' => 'imported',
            'to_status' => GuestRequest::PENDING_REVIEW,
            'created_at' => '2026-10-16 15:46:00',
        ]);

        $this->actingAs($member)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('Oct 16, 2026 11:45 PM PHT')
            ->assertSee('Oct 17, 2026 12:05 AM PHT')
            ->assertSee('Oct 16, 2026 11:46 PM PHT');

        $this->assertSame('UTC', config('app.timezone'));
        $this->assertSame('2026-10-16 15:45:08', $request->fresh()->getRawOriginal('submitted_at'));
        $this->assertSame('2026-10-16 16:05:00', $request->fresh()->getRawOriginal('tracking_assigned_at'));
    }

    private function user(string $position): User
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cads', 'position' => $position]);
        UserCommitteeAssignment::create([
            'user_id' => $user->id,
            'committee_key' => 'cads',
            'position' => $position,
            'active' => true,
        ]);
        CommitteeWorkflowAuthority::create([
            'user_id' => $user->id,
            'committee_key' => 'cads',
            'stage' => CommitteeWorkflowAuthority::STAGE_APPROVAL,
            'active' => true,
        ]);

        return $user;
    }
}
