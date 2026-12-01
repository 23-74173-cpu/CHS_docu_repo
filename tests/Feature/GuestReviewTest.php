<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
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

    public function test_guest_detail_modal_uses_summary_sections_without_changing_delivery_controls(): void
    {
        $reviewer = $this->officer('cfim', 'review');
        $guest = GuestRequest::factory()->create(['committee_key' => 'cfim', 'details' => 'Imported purpose']);

        $this->actingAs($reviewer)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('Request summary', false)
            ->assertSee('Imported request information', false)
            ->assertSee('Review and approval', false)
            ->assertSee('Verification and recipient confirmation', false)
            ->assertSee('Activity and history', false)
            ->assertSee('Record confirmation', false)
            ->assertDontSee('Queue delivery', false);
    }

    public function test_guest_search_header_keeps_status_filter_selection(): void
    {
        $reviewer = $this->officer('cfim', 'review');
        GuestRequest::factory()->create(['committee_key' => 'cfim', 'status' => GuestRequest::APPROVED]);

        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => 'UIM', 'status' => GuestRequest::APPROVED]))
            ->assertOk()
            ->assertSee('id="guest-request-search"', false)
            ->assertSee('id="guest-status"', false)
            ->assertSee('value="approved" selected', false)
            ->assertSee('data-guest-filters', false);
    }

    public function test_guest_request_date_filters_use_submitted_date_and_validate_ranges(): void
    {
        $reviewer = $this->officer('cfim', 'review');
        $inside = GuestRequest::factory()->create(['committee_key' => 'cfim', 'submitted_at' => '2026-05-10 12:00:00']);
        $outside = GuestRequest::factory()->create(['committee_key' => 'cfim', 'submitted_at' => '2026-05-11 00:00:00']);

        $this->actingAs($reviewer)->get(route('guest-requests.index', ['date_from' => '2026-05-10', 'date_to' => '2026-05-10']))
            ->assertOk()->assertSee($inside->reference, false)->assertDontSee($outside->reference, false);
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['date_from' => 'not-a-date']))
            ->assertSessionHasErrors('date_from');
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['date_from' => '2026-05-11', 'date_to' => '2026-05-10']))
            ->assertSessionHasErrors('date_from');
    }

    public function test_cads_guest_modal_groups_imported_fields_and_omits_document_delivery(): void
    {
        $reviewer = $this->officer('cads', 'review');
        $guest = GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'raw_payload' => ['cads' => [
                'position_category' => 'Researcher',
                'specified_position' => 'Student investigator',
                'document_types' => ['Endorsement'],
                'project_title' => 'Fictional project',
                'finalization_status' => 'Final copy',
                'document_url' => 'https://example.test/document',
            ]],
        ]);

        $this->actingAs($reviewer)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('Position category', false)
            ->assertSee('Specified position', false)
            ->assertSee('Final copy', false)
            ->assertSee('Finalization status', false)
            ->assertDontSee('Fulfillment and delivery', false)
            ->assertDontSee('Queue delivery', false);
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

    public function test_index_cards_open_compact_overview_and_details_page_keeps_review_actions(): void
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

        $response = $this->actingAs($reviewer)->get(route('guest-requests.index'));
        $response
            ->assertOk()
            ->assertSee('role="search"', false)
            ->assertSee('id="guest-request-search"', false)
            ->assertSee('data-header-search', false)
            ->assertSee('data-guest-filters', false)
            ->assertDontSee('guest-reference', false)
            ->assertSee('type="search"', false)
            ->assertSee('>Reset</a>', false)
            ->assertSee($guest->reference, false)
            ->assertSee('assistance', false)
            ->assertSee('1 attachment', false)
            ->assertSee('Google Forms / Guest', false)
            ->assertSee('data-request-overview-modal', false)
            ->assertSee(route('guest-requests.show', $guest), false);

        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $modalId = 'guest-request-'.$guest->id;
        $opener = $xpath->query('//*[@data-guest-request-grid]//article//button[@data-open-modal="'.$modalId.'"]')->item(0);

        $this->assertNotNull($opener);
        $this->assertSame('button', $opener->getAttribute('type'));
        $this->assertSame('dialog', $opener->getAttribute('aria-haspopup'));
        $this->assertSame('Quick overview for '.$guest->reference, $opener->getAttribute('aria-label'));
        $this->assertSame($guest->request_type, trim($opener->textContent));

        $dialog = $xpath->query('//*[@id="'.$opener->getAttribute('data-open-modal').'"]')->item(0);
        $this->assertNotNull($dialog);
        $this->assertSame('dialog', $dialog->getAttribute('role'));
        $this->assertTrue($dialog->hasAttribute('hidden'));
        $this->assertSame($guest->request_type, $xpath->evaluate('normalize-space(.//*[@id="'.$modalId.'-title"])', $dialog));
        $this->assertSame(0, $xpath->query('.//form | .//*[@role="tablist"] | .//iframe', $dialog)->length);
        $this->assertSame(1, $xpath->query('.//*[contains(@class,"request-overview-modal")]', $dialog)->length);
        $this->assertLessThanOrEqual(243, strlen($xpath->evaluate('normalize-space(.//*[contains(@class,"request-overview-summary")])', $dialog)));

        $this->get(route('guest-requests.show', $guest))->assertOk()
            ->assertSee('guest-request-workspace', false)
            ->assertSee('Review and approval')
            ->assertSee('Activity history')
            ->assertSee('Download private attachment');
    }

    public function test_index_empty_state_uses_neutral_wording(): void
    {
        $reviewer = $this->officer('cfim', 'review');

        $this->actingAs($reviewer)->get(route('guest-requests.index'))
            ->assertOk()
            ->assertSee('No guest requests yet.', false)
            ->assertDontSee('No guest requests match these filters.', false)
            ->assertDontSee('your committee queue', false);

        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => 'nothing-matches']))
            ->assertOk()
            ->assertSee('No guest requests match these filters.', false)
            ->assertSee('Clear filters', false);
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

    public function test_roster_has_compact_private_responsive_table(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);
        CouncilRosterEntry::factory()->create(['name' => 'Roster Example', 'email' => 'roster@example.test', 'committee_key' => 'cfim', 'active' => true]);

        $this->actingAs($admin)->get(route('council-roster.index'))
            ->assertOk()
            ->assertSee('Private email roster used to verify guest-request eligibility.', false)
            ->assertSee('Roster Example', false)
            ->assertSee('id="roster-name"', false)
            ->assertSee('class="roster-directory-card"', false)
            ->assertSee('scope="col">Email', false)
            ->assertSee('roster-state', false);
    }

    public function test_index_search_matches_partial_reference_tracking_and_requester(): void
    {
        $reviewer = $this->officer('cads', 'review');

        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'reference' => 'UIM-ABCD1234',
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'reference' => 'UIM-EFGH5678',
            'tracking_number' => 'CADS-2026-0007',
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'reference' => 'UIM-IJKL9012',
            'requester_name' => 'Juan Dela Cruz',
            'requester_email' => 'juan.dela.cruz@example.test',
        ]);
        GuestRequest::factory()->create([
            'committee_key' => 'cads',
            'reference' => 'UIM-MNOP3456',
            'tracking_number' => 'CADS-2026-9999',
            'requester_name' => 'Someone Else',
            'requester_email' => 'someone@example.test',
        ]);
        // A term matching this row must still not leak across the committee scope.
        GuestRequest::factory()->create([
            'committee_key' => 'cfim',
            'reference' => 'UIM-ABCD9999',
            'requester_name' => 'Juan Dela Cruz',
        ]);

        // Partial, case-insensitive reference (matches "ABCD" in "UIM-ABCD1234").
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => 'abcd']))
            ->assertOk()
            ->assertSee('UIM-ABCD1234', false)
            ->assertDontSee('UIM-ABCD9999', false)
            ->assertDontSee('UIM-MNOP3456', false);

        // Partial tracking number.
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => '0007']))
            ->assertOk()
            ->assertSee('UIM-EFGH5678', false)
            ->assertDontSee('UIM-MNOP3456', false);

        // Partial requester name.
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => 'dela']))
            ->assertOk()
            ->assertSee('UIM-IJKL9012', false)
            ->assertDontSee('UIM-MNOP3456', false);

        // Partial requester email, in any case.
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => 'JUAN.DELA']))
            ->assertOk()
            ->assertSee('UIM-IJKL9012', false)
            ->assertDontSee('UIM-MNOP3456', false);
    }

    public function test_index_search_escapes_wildcards_and_bounds_input(): void
    {
        $reviewer = $this->officer('cads', 'review');
        $guest = GuestRequest::factory()->create(['committee_key' => 'cads', 'reference' => 'UIM-WILD0001']);

        // A bare wildcard must not broaden into "match everything".
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => '%']))
            ->assertOk()
            ->assertSee('No guest requests match these filters.', false);

        // An over-long term must not error and must simply return nothing.
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => str_repeat('x', 500)]))
            ->assertOk()
            ->assertSee('No guest requests match these filters.', false);

        // The ordinary case still matches the intended row.
        $this->actingAs($reviewer)->get(route('guest-requests.index', ['q' => 'WILD0001']))
            ->assertOk()
            ->assertSee($guest->reference, false);
    }
}
