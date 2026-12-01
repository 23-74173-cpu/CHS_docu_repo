<?php

namespace Tests\Feature;

use App\Models\CommitteeRequest;
use App\Models\DocumentRequest;
use App\Models\User;
use App\Support\NotificationLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class Phase8WorkspaceUiTest extends TestCase
{
    use RefreshDatabase;

    private function notification(User $user, string $title): string
    {
        $id = (string) Str::uuid();
        $user->notifications()->create(['id' => $id, 'type' => 'test-fixture', 'data' => ['title' => $title, 'body' => 'Synthetic message', 'url' => '/member/my-requests']]);

        return $id;
    }

    public function test_notification_history_is_owned_filtered_and_retained_after_read(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $other = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $id = $this->notification($member, 'Owned notice');
        $this->notification($other, 'Private other notice');

        $this->actingAs($member)->get('/notifications')->assertOk()->assertSee('Owned notice')->assertDontSee('Private other notice');
        $this->post('/notifications/'.$id.'/read')->assertRedirect();
        $this->get('/notifications?state=read')->assertOk()->assertSee('Owned notice')
            ->assertViewHas('notifications', fn ($notifications) => $notifications->total() === 1
                && $notifications->first()->id === $id && $notifications->first()->read_at !== null);
        $this->get('/notifications?state=unread')->assertOk()->assertDontSee('Owned notice')
            ->assertViewHas('notifications', fn ($notifications) => $notifications->total() === 0 && $notifications->isEmpty())
            ->assertViewHas('unreadCount', 0);
        $this->assertSame(1, $member->notifications()->count());
        $this->assertNotNull($member->notifications()->findOrFail($id)->read_at);
    }

    public function test_foreign_notification_read_is_denied_without_mutation(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $other = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $id = $this->notification($other, 'Private notice');
        $this->actingAs($member)->post('/notifications/'.$id.'/read')->assertNotFound();
        $this->assertNull($other->notifications()->findOrFail($id)->read_at);
    }

    public function test_mark_all_read_retains_history_and_updates_only_the_current_account(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $other = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $this->notification($member, 'First notice');
        $this->notification($member, 'Second notice');
        $foreign = $this->notification($other, 'Other notice');
        $this->actingAs($member)->get('/notifications')->assertOk()->assertSee('First notice')->assertSee('Second notice');
        $this->post('/notifications/read-all')->assertRedirect();
        $this->get('/notifications?state=unread')->assertOk()->assertDontSee('First notice')->assertDontSee('Second notice')
            ->assertViewHas('notifications', fn ($notifications) => $notifications->total() === 0 && $notifications->isEmpty())
            ->assertViewHas('unreadCount', 0);
        $this->assertSame(2, $member->notifications()->count());
        $this->assertSame(0, $member->unreadNotifications()->count());
        $this->assertNull($other->notifications()->findOrFail($foreign)->read_at);
    }

    public function test_notification_links_reject_external_and_script_destinations(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER]);
        $id = $this->notification($member, 'Untrusted destination');
        $member->notifications()->findOrFail($id)->update(['data' => ['title' => 'Untrusted destination', 'url' => 'javascript:unsafeNotification()']]);
        $this->actingAs($member)->get('/notifications')->assertOk()->assertSee('Untrusted destination')->assertDontSee('javascript:unsafeNotification()', false);
        $this->assertNull(NotificationLinks::local('//example.invalid/path'));
        $this->assertNull(NotificationLinks::local('/\\example.invalid/path'));
    }

    public function test_admin_profile_is_self_scoped_read_only_and_has_the_shared_account_menu(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Ari Longname']);
        $this->actingAs($admin)->get('/admin/profile')->assertOk()->assertSee('Ari Longname')
            ->assertSee('id="profileBtn"', false)->assertSee('id="notifBtn"', false)
            ->assertSee('Read-only account information')->assertDontSee('id="profile-password-form"', false);
    }

    public function test_notification_center_requires_authentication_and_validates_filters(): void
    {
        $this->get('/notifications')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MEMBER]))
            ->get('/notifications?state=deleted')->assertSessionHasErrors('state');
    }

    public function test_member_profile_keeps_existing_edit_photo_and_security_controls_without_role_editing(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $this->actingAs($member)->get('/member/profile')->assertOk()
            ->assertSee('Roles and committee assignments')->assertSee('Profile photo')
            ->assertSee('id="profile-info-form"', false)->assertSee('id="profile-password-form"', false)
            ->assertSee('data-password-toggle', false)->assertDontSee('name="admin_role"', false);
    }

    public function test_committee_overview_and_workspace_retain_imported_evidence_and_unavailable_files(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $record = CommitteeRequest::factory()->create([
            'committee_key' => 'cfim', 'created_by' => $member->id, 'source' => CommitteeRequest::SOURCE_IMPORTED,
            'payload' => ['privacy_consent' => 'Original synthetic consent evidence', 'import_attachment_references' => [['name' => 'Missing.pdf', 'status' => 'unavailable']]],
        ]);
        $record->activities()->create(['action' => 'submitted']);
        $this->actingAs($member)->get('/member/committee-requests')->assertOk()
            ->assertSee('data-request-overview-modal', false)->assertSee($record->reference())
            ->assertDontSee('data-doc-tabs', false)->assertDontSee('Original synthetic consent evidence');
        $this->get(route('member.committee-requests.show', $record))->assertOk()
            ->assertSee('cr-workspace', false)->assertSee('Original synthetic consent evidence')
            ->assertSee('Imported submission')->assertSee('Missing.pdf')->assertSee('Unavailable')
            ->assertDontSee('storage/app/private', false);
    }

    public function test_document_request_workspace_preserves_authorized_actions(): void
    {
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $record = DocumentRequest::create([
            'created_by' => $member->id, 'kind' => 'request', 'type' => 'document_access', 'status' => 'pending',
            'from_committee_key' => 'cfim', 'to_committee_key' => 'chear', 'subject' => 'Synthetic tabbed request', 'purpose' => 'Testing scoped dialog anatomy',
        ]);
        $this->actingAs($member)->get(route('member.requests.show', $record))->assertOk()
            ->assertSee('request-workspace-page', false)->assertSee('Request overview')
            ->assertSee('Testing scoped dialog anatomy')->assertSee(route('member.requests.cancel', $record), false)
            ->assertSee('Cancel request')->assertDontSee('role="tablist"', false);
    }
}
