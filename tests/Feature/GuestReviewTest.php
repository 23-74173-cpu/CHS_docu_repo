<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestReviewTest extends TestCase
{
    use RefreshDatabase;

    private function officer(string $committee, string $stage): User
    {
        $user = User::factory()->create(['role' => 'member', 'committee_key' => $committee]);
        UserCommitteeAssignment::create(['user_id' => $user->id, 'committee_key' => $committee, 'position' => $stage === 'review' ? 'Project Head' : 'Facilitating Officer', 'active' => true]);
        CommitteeWorkflowAuthority::create(['user_id' => $user->id, 'committee_key' => $committee, 'stage' => $stage, 'active' => true]);

        return $user;
    }

    public function test_committee_claim_forward_and_approval_record_audit(): void
    {
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $reviewer = $this->officer($committee, 'review');
            $approver = $this->officer($committee, 'approval');
            $guest = GuestRequest::factory()->create(['committee_key' => $committee]);
            $url = route('guest-requests.transition', $guest);
            $this->actingAs($reviewer)->get(route('guest-requests.index'))->assertOk()->assertSee($guest->reference);
            $this->actingAs($reviewer)->post($url, ['action' => 'approve', 'notes' => 'Skip stage'])->assertForbidden();
            $this->actingAs($reviewer)->post($url, ['action' => 'claim'])->assertRedirect();
            $this->actingAs($reviewer)->post($url, ['action' => 'forward', 'notes' => 'Checked', 'approval_assignee_id' => $approver->id])->assertRedirect();
            $this->actingAs($approver)->post($url, ['action' => 'approve'])->assertSessionHasErrors('notes');
            $this->actingAs($approver)->post($url, ['action' => 'approve', 'notes' => 'Approved by officer'])->assertRedirect();
            $this->assertSame('approved', $guest->refresh()->status);
            $this->assertSame(['claim', 'forward', 'approve'], $guest->activities()->orderBy('id')->pluck('action')->all());
            $this->assertSame('pending_approval', $guest->activities()->latest('id')->first()->from_status);
        }
    }

    public function test_cross_committee_unassigned_executive_and_regular_member_cannot_decide(): void
    {
        $guest = GuestRequest::factory()->create(['committee_key' => 'cfim']);
        $outsider = $this->officer('cads', 'review');
        $this->actingAs($outsider)->get(route('guest-requests.index'))->assertOk()->assertDontSee($guest->reference);
        $this->actingAs($outsider)->post(route('guest-requests.transition', $guest), ['action' => 'claim'])->assertNotFound();
        foreach ([['role' => 'member', 'committee_key' => null], ['role' => 'admin', 'admin_role' => 'executive', 'admin_position' => 'president']] as $fields) {
            $user = User::factory()->create($fields);
            if ($user->isExecutiveAdmin()) {
                $this->actingAs($user)->get(route('guest-requests.index'))->assertOk()->assertSee($guest->reference)->assertDontSee($guest->requester_email);
                $this->post(route('guest-requests.transition', $guest), ['action' => 'claim'])->assertNotFound();
            } else {
                $this->actingAs($user)->get(route('guest-requests.index'))->assertForbidden();
            }
        }
        $regular = User::factory()->create(['role' => 'member', 'committee_key' => 'cfim']);
        $this->actingAs($regular)->post(route('guest-requests.transition', $guest), ['action' => 'claim'])->assertForbidden();
    }

    public function test_rejection_and_corrections_require_notes_and_audit(): void
    {
        $reviewer = $this->officer('cfim', 'review');
        foreach (['reject' => 'rejected', 'corrections' => 'corrections_requested'] as $action => $status) {
            $guest = GuestRequest::factory()->create(['committee_key' => 'cfim']);
            $url = route('guest-requests.transition', $guest);
            $this->actingAs($reviewer)->post($url, ['action' => 'claim'])->assertRedirect();
            $this->actingAs($reviewer)->post($url, ['action' => $action])->assertSessionHasErrors('notes');
            $this->actingAs($reviewer)->post($url, ['action' => $action, 'notes' => 'Needs changes'])->assertRedirect();
            $this->assertSame($status, $guest->refresh()->status);
            $this->assertSame($reviewer->id, $guest->activities()->latest('id')->first()->actor_id);
        }
    }

    public function test_index_filter_bar_and_scannable_cards(): void
    {
        $reviewer = $this->officer('cfim', 'review');
        $guest = GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'request_type' => 'assistance',
            'details' => str_repeat('Long details text. ', 40),
        ]);
        $guest->attachments()->create([
            'drive_file_id' => 'fake-drive-file-evidence',
            'name' => 'evidence.pdf',
            'stored_path' => 'guest/evidence.pdf',
            'status' => 'available',
        ]);

        $this->actingAs($reviewer)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('role="search"', false)
            ->assertSee('id="guest-reference"', false)
            ->assertSee('type="search"', false)
            ->assertSee('>Reset<', false)
            ->assertSee($guest->reference, false)
            ->assertSee('assistance', false)
            ->assertSee('1 attachment', false)
            ->assertSee('Google Forms / Guest', false)
            ->assertSee('Review details and history', false);
    }

    public function test_index_empty_state_uses_neutral_wording(): void
    {
        $reviewer = $this->officer('cfim', 'review');

        $this->actingAs($reviewer)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('No guest requests match these filters.', false)
            ->assertDontSee('your committee queue', false);
    }

    public function test_index_renders_long_text_and_many_rows(): void
    {
        $reviewer = $this->officer('cfim', 'review');
        $guests = GuestRequest::factory()->count(5)->create([
            'committee_key' => 'cfim',
            'details' => str_repeat('Very long request details. ', 60),
        ]);

        $page = $this->actingAs($reviewer)->get(route('guest-requests.index'))->assertOk();
        foreach ($guests as $guest) {
            $page->assertSee($guest->reference, false);
        }
    }

    public function test_roster_name_field_spans_two_columns(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);

        $this->actingAs($admin)->get(route('council-roster.index'))
            ->assertOk()
            ->assertSee('id="roster-name"', false)
            ->assertSee('field span-2', false);
    }
}
