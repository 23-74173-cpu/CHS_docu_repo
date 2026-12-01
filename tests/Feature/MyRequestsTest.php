<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\DocumentRequest;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyRequestsTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $committee = 'cfim'): User
    {
        $user = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => $committee]);
        UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => $committee, 'position' => 'Member', 'active' => true]);

        return $user;
    }

    private function document(User $creator, string $subject): DocumentRequest
    {
        return DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST, 'type' => DocumentRequest::TYPE_DOCUMENT_ACCESS,
            'from_committee_key' => 'cfim', 'to_committee_key' => 'chear',
            'created_by' => $creator->id, 'subject' => $subject, 'purpose' => 'Synthetic request purpose',
            'status' => DocumentRequest::STATUS_PENDING,
        ]);
    }

    private function committee(User $creator, string $subject): CommitteeRequest
    {
        return CommitteeRequest::factory()->create([
            'created_by' => $creator->id, 'committee_key' => 'chear', 'subject' => $subject,
            'source' => CommitteeRequest::SOURCE_INTERNAL,
        ]);
    }

    public function test_all_requests_contains_only_owned_visible_records_and_compact_overviews(): void
    {
        $member = $this->member();
        $other = $this->member();
        $document = $this->document($member, 'Owned document request');
        $committee = $this->committee($member, 'Owned committee request');
        $this->document($other, 'Other member document');
        $this->committee($other, 'Other member committee');
        GuestRequest::factory()->create(['requester_email' => $member->email, 'requester_name' => 'Historical identity must not be linked']);

        $this->actingAs($member)->get('/member/my-requests')->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 2)
            ->assertSee('Owned document request')->assertSee('Owned committee request')
            ->assertDontSee('Other member document')->assertDontSee('Other member committee')
            ->assertDontSee('Historical identity must not be linked')
            ->assertSee('id="reqModal-'.$document->id.'"', false)
            ->assertSee('data-request-overview-modal', false)
            ->assertSee(route('member.requests.show', $document), false)
            ->assertSee('id="committee-request-member-'.$committee->id.'"', false);
    }

    public function test_type_tabs_select_the_actual_request_models(): void
    {
        $member = $this->member();
        $this->document($member, 'Document tab fixture');
        $this->committee($member, 'Committee tab fixture');

        $this->actingAs($member)->get('/member/my-requests?type=document')->assertOk()
            ->assertSee('Document tab fixture')->assertDontSee('Committee tab fixture');
        $this->get('/member/my-requests?type=committee')->assertOk()
            ->assertSee('Committee tab fixture')->assertDontSee('Document tab fixture');
    }

    public function test_ownership_does_not_bypass_existing_visibility_after_assignment_revocation(): void
    {
        $member = $this->member();
        $this->document($member, 'Revoked document fixture');
        $this->committee($member, 'Revoked committee fixture');
        $member->committeeAssignments()->update(['active' => false]);

        $this->actingAs($member->fresh())->get('/member/my-requests')->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 0)
            ->assertDontSee('Revoked document fixture')->assertDontSee('Revoked committee fixture');
    }

    public function test_mixed_pagination_and_filters_preserve_scope_and_query(): void
    {
        $member = $this->member();
        for ($i = 0; $i < 13; $i++) {
            $record = $i % 2 === 0 ? $this->document($member, 'Needle '.$i) : $this->committee($member, 'Needle '.$i);
            $record->forceFill(['created_at' => '2026-03-10 12:00:00'])->save();
        }
        $this->document($member, 'Outside search');

        $this->actingAs($member)->get('/member/my-requests?q=Needle&status=pending&date_from=2026-03-10&date_to=2026-03-10&page=2')
            ->assertOk()->assertViewHas('requests', fn ($requests) => $requests->total() === 13 && $requests->count() === 1 && $requests->currentPage() === 2)
            ->assertSee('date_from=2026-03-10', false)->assertSee('q=Needle', false)->assertDontSee('Outside search');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->member())->get('/member/my-requests?type=guest&status=invalid&date_from=2026-03-12&date_to=2026-03-10')
            ->assertSessionHasErrors(['type', 'status', 'date_from']);
    }

    public function test_my_requests_is_member_only(): void
    {
        $this->get('/member/my-requests')->assertRedirect('/login');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get('/member/my-requests')->assertForbidden();
    }

    public function test_personal_navigation_and_legacy_access_keep_existing_policy_gates(): void
    {
        $member = $this->member();
        $this->actingAs($member)->get('/member/my-requests')->assertOk()
            ->assertSee('My requests')->assertSee('Legacy requests')->assertDontSee('Guest requests');
        $member->committeeAssignments()->update(['active' => false]);
        $this->actingAs($member->fresh())->get('/member/my-requests')->assertOk()->assertDontSee('Legacy requests');
        $this->get(route('guest-requests.index'))->assertForbidden();
    }

    public function test_cards_share_readable_structure_and_keep_existing_view_hooks(): void
    {
        $member = $this->member();
        $title = str_repeat('Long document title ', 6).'<script>unsafeTitle()</script>';
        $this->document($member, $title);
        $this->committee($member, 'Committee card fixture');

        $response = $this->actingAs($member)->get('/member/my-requests')->assertOk();
        $response->assertSee('request-workspace-card', false)->assertSee('request-card-header', false)
            ->assertSee('request-card-footer', false)->assertSee('data-list-view-key="member-my-requests"', false)
            ->assertSee('data-list-view-button="cards"', false)->assertSee('data-list-view-button="table"', false)
            ->assertSee('Synthetic request purpose')->assertSee('View details')
            ->assertSee(e($title), false)->assertDontSee('<script>unsafeTitle()</script>', false);
    }

    public function test_reference_search_cannot_broaden_ownership_or_visibility(): void
    {
        $member = $this->member();
        $owned = $this->document($member, 'Owned reference fixture');
        $foreign = $this->document($this->member(), 'Foreign reference fixture');
        $this->actingAs($member)->get('/member/my-requests?q=DR-'.$owned->id)->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 1)
            ->assertSee('Owned reference fixture')->assertDontSee('Foreign reference fixture');
        $this->get('/member/my-requests?q=DR-'.$foreign->id)->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 0);
    }

    public function test_owned_document_requests_outside_current_committee_scope_stay_hidden(): void
    {
        $member = $this->member('cads');
        $this->document($member, 'Owned but no longer visible document');
        $this->actingAs($member)->get('/member/my-requests')->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 0)
            ->assertDontSee('Owned but no longer visible document');
    }

    public function test_operational_queues_still_show_authorized_other_member_submissions(): void
    {
        $requester = $this->member();
        $officer = $this->member('chear');
        $this->document($requester, 'Operational document fixture');
        $this->committee($requester, 'Operational committee fixture');
        $imported = CommitteeRequest::factory()->create([
            'created_by' => null, 'committee_key' => 'chear', 'source' => CommitteeRequest::SOURCE_IMPORTED,
            'subject' => 'Historical committee fixture',
        ]);

        $this->actingAs($officer)->get('/member/requests')->assertOk()->assertSee('Operational document fixture');
        $this->get('/member/committee-requests')->assertOk()->assertSee('Operational committee fixture')
            ->assertSee('Historical committee fixture')->assertSee('Imported');
        $this->get('/member/my-requests')->assertOk()
            ->assertViewHas('requests', fn ($requests) => $requests->total() === 0)
            ->assertDontSee('Operational document fixture')->assertDontSee('Operational committee fixture')
            ->assertDontSee($imported->subject);
    }
}
