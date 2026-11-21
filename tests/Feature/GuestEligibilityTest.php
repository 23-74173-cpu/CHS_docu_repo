<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\CouncilRosterEntry;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class GuestEligibilityTest extends TestCase
{
    use ProtectedActionFixtures;

    public function test_sensitive_admin_manages_roster_without_creating_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);
        $this->actingAs($admin)
            ->from(route('council-roster.index', ['modal' => 'councilRosterModal']))
            ->post(route('council-roster.store'), ['name' => '', 'email' => 'invalid', 'committee_key' => 'cfim', 'active' => 1])
            ->assertRedirect(route('council-roster.index', ['modal' => 'councilRosterModal']))
            ->assertSessionHasErrors(['name', 'email']);

        // Roster writes run through the protected command, which requires a bound active session.
        $this->signInBound($admin)
            ->post(route('council-roster.store'), ['name' => 'Council member', 'email' => 'ROSTER@example.test', 'committee_key' => 'cfim', 'active' => 1])
            ->assertRedirect(route('council-roster.index'));
        $this->assertDatabaseHas('council_roster_entries', ['email' => 'roster@example.test', 'active' => true]);
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($admin)->get(route('council-roster.index'))
            ->assertOk()
            ->assertSee('id="councilRosterModal"', false)
            ->assertSee('id="council-roster-search"', false)
            ->assertSee('data-roster-filters', false)
            // The add/update dialog opens from the page-header action (redesign: no duplicate dial item).
            ->assertSee('data-open-modal="councilRosterModal"', false)
             ->assertSee('class="roster-directory-card"', false)
            ->assertSee('roster@example.test', false)
            ->assertSee('CFIM', false)
            ->assertDontSee('>Council roster</h2>', false);
        // Deactivating an active roster entry is protected: send the administrator's proof (factory default).
        $this->signInBound($admin)->post(route('council-roster.store'), ['name' => 'Council member', 'email' => 'roster@example.test', 'committee_key' => 'cfim', 'active' => 0, 'actor_password' => 'password'])->assertRedirect(route('council-roster.index'));
        $this->assertDatabaseCount('council_roster_entries', 1);
        $member = User::factory()->create(['role' => 'member', 'committee_key' => 'cfim']);
        $this->actingAs($member)->get(route('council-roster.index'))->assertForbidden();
        $this->actingAs($member)->post(route('council-roster.store'), [])->assertForbidden();
    }

    public function test_roster_search_and_filters_scope_entries(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);

        CouncilRosterEntry::query()->create([
            'name' => 'River Council Member',
            'email' => 'river@example.test',
            'committee_key' => 'cfim',
            'active' => true,
        ]);
        CouncilRosterEntry::query()->create([
            'name' => 'River Former Member',
            'email' => 'former@example.test',
            'committee_key' => 'cfim',
            'active' => false,
        ]);
        CouncilRosterEntry::query()->create([
            'name' => 'River Other Committee',
            'email' => 'other@example.test',
            'committee_key' => 'chear',
            'active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('council-roster.index', ['q' => 'river', 'committee' => 'cfim', 'status' => 'active']))
            ->assertOk()
            ->assertSee('River Council Member', false)
            ->assertDontSee('River Former Member', false)
            ->assertDontSee('River Other Committee', false);
    }

    public function test_only_authorized_officer_can_confirm_exact_email_with_audit(): void
    {
        $guest = GuestRequest::factory()->create(['committee_key' => 'cfim', 'email_verified' => false, 'roster_entry_id' => null]);
        $officer = User::factory()->create(['role' => 'member', 'committee_key' => 'cfim']);
        UserCommitteeAssignment::create(['user_id' => $officer->id, 'committee_key' => 'cfim', 'position' => 'Project Head', 'active' => true]);
        CommitteeWorkflowAuthority::create(['user_id' => $officer->id, 'committee_key' => 'cfim', 'stage' => 'review', 'active' => true]);
        $regular = User::factory()->create(['role' => 'member', 'committee_key' => 'cfim']);
        $this->actingAs($regular)->post(route('guest-requests.confirm-email', $guest), [])->assertForbidden();
        $this->actingAs($officer)->post(route('guest-requests.confirm-email', $guest), ['email' => 'wrong@example.test', 'notes' => 'Confirmed in person'])->assertSessionHasErrors('email');
        $this->actingAs($officer)->post(route('guest-requests.confirm-email', $guest), ['email' => $guest->requester_email, 'notes' => 'Confirmed in person'])->assertRedirect();
        $this->assertTrue($guest->refresh()->deliveryEligible());
        $this->assertSame($officer->id, $guest->email_confirmed_by);
        $this->assertNotNull($guest->email_confirmed_at);
        $this->assertDatabaseHas('guest_request_activities', ['guest_request_id' => $guest->id, 'actor_id' => $officer->id, 'action' => 'email_confirmed']);
        $outsider = User::factory()->create(['role' => 'member', 'committee_key' => 'cads']);
        $this->actingAs($outsider)->post(route('guest-requests.confirm-email', $guest), [])->assertNotFound();
    }
}
