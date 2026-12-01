<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequestWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $committee): User
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => $committee]);
        UserCommitteeAssignment::create([
            'user_id' => $member->id,
            'committee_key' => $committee,
            'position' => 'Member',
            'active' => true,
        ]);

        return $member;
    }

    private function documentRequest(User $creator): DocumentRequest
    {
        return DocumentRequest::create([
            'kind' => DocumentRequest::KIND_REQUEST,
            'type' => 'document_access',
            'from_committee_key' => $creator->committee_key,
            'to_committee_key' => 'chear',
            'created_by' => $creator->id,
            'subject' => 'Synthetic workspace request',
            'purpose' => 'Synthetic workspace purpose',
            'status' => DocumentRequest::STATUS_PENDING,
        ]);
    }

    public function test_document_request_overview_and_show_route_preserve_committee_visibility(): void
    {
        $requester = $this->member('cfim');
        $reviewer = $this->member('chear');
        $outsider = $this->member('cads');
        $record = $this->documentRequest($requester);

        $list = $this->actingAs($reviewer)->get(route('member.requests', ['tab' => 'incoming']))->assertOk();
        $this->assertStringContainsString('data-request-overview-modal', $list->getContent());
        $this->assertStringContainsString(route('member.requests.show', $record), $list->getContent());

        $this->get(route('member.requests.show', $record))->assertOk()
            ->assertSee('request-workspace-page', false)
            ->assertSee('Synthetic workspace purpose')
            ->assertSee('Activity history');
        $this->actingAs($outsider)->get(route('member.requests.show', $record))->assertNotFound();

        $adviser = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);
        $this->actingAs($adviser)->get(route('admin.requests.show', $record))
            ->assertOk()->assertViewIs('requests.show')->assertViewHas('prefix', 'admin');
    }

    public function test_guest_request_overview_and_detail_remain_committee_scoped_and_executive_identity_free(): void
    {
        $reviewer = $this->member('cfim');
        $outsider = $this->member('cads');
        $guest = GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'requester_name' => 'Synthetic private requester',
            'requester_email' => 'private-requester@example.test',
            'request_type' => 'Synthetic guest request',
            'details' => 'Synthetic guest request details.',
        ]);
        $executive = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_EXECUTIVE,
            'admin_position' => User::ADMIN_POSITION_PRESIDENT,
        ]);

        $list = $this->actingAs($reviewer)->get(route('guest-requests.index'))->assertOk();
        $list->assertSee('data-request-overview-modal', false)->assertSee($guest->reference);
        $this->get(route('guest-requests.show', $guest))->assertOk()
            ->assertSee('guest-request-workspace', false)
            ->assertSee('Synthetic guest request details.')
            ->assertSee('private-requester@example.test');
        $this->actingAs($outsider)->get(route('guest-requests.show', $guest))->assertNotFound();

        $oversight = $this->actingAs($executive)->get(route('guest-requests.index'))->assertOk();
        $oversight->assertSee($guest->reference)->assertDontSee('Synthetic private requester')
            ->assertDontSee('private-requester@example.test');
        $this->get(route('guest-requests.show', $guest))->assertNotFound();
        $adviser = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => User::ADMIN_ROLE_ADVISER]);
        $this->actingAs($adviser)->get(route('guest-requests.show', $guest))->assertOk()
            ->assertSee('guest-request-workspace', false);
    }
}
