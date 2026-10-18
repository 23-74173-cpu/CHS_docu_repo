<?php

namespace Tests\Feature;

use App\Models\CommitteeWorkflowAuthority;
use App\Models\GuestRequest;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_admin_manages_roster_without_creating_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'admin_role' => 'adviser']);
        $this->actingAs($admin)->post(route('council-roster.store'), ['name' => 'Council member', 'email' => 'ROSTER@example.test', 'committee_key' => 'cfim', 'active' => 1])->assertRedirect();
        $this->assertDatabaseHas('council_roster_entries', ['email' => 'roster@example.test', 'active' => true]);
        $this->assertDatabaseCount('users', 1);
        $this->actingAs($admin)->get(route('council-roster.index'))
            ->assertOk()
            ->assertSee('class="roster-table"', false)
            ->assertSee('roster@example.test', false)
            ->assertSee('CFIM', false);
        $this->actingAs($admin)->post(route('council-roster.store'), ['name' => 'Council member', 'email' => 'roster@example.test', 'committee_key' => 'cfim', 'active' => 0])->assertRedirect();
        $this->assertDatabaseCount('council_roster_entries', 1);
        $member = User::factory()->create(['role' => 'member', 'committee_key' => 'cfim']);
        $this->actingAs($member)->get(route('council-roster.index'))->assertForbidden();
        $this->actingAs($member)->post(route('council-roster.store'), [])->assertForbidden();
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
