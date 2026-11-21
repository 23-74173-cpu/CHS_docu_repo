<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\ProtectedActionFixtures;
use Tests\TestCase;

class MemberAccountsTest extends TestCase
{
    use ProtectedActionFixtures;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake();
    }

    private function admin(): User
    {
        $user = new User;
        $user->name = 'Ari Admin';
        $user->email = 'ari@g.batstate-u.edu.ph';
        $user->password = 'admin-pass-1';
        $user->role = User::ROLE_ADMIN;
        $user->save();

        return $user;
    }

    private function member(string $name, string $committee = 'cfim'): User
    {
        $user = new User;
        $user->name = $name;
        $user->email = strtolower(str_replace(' ', '.', $name)).'@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->save();

        return $user;
    }

    public function test_create_and_edit_page_routes_redirect_to_index_with_modal(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/members/create')
            ->assertRedirect('/admin/members?modal=memberModal');

        $member = $this->member('Dana Member');
        $this->get("/admin/members/{$member->id}/edit")
            ->assertRedirect("/admin/members?modal=memberModal&edit={$member->id}");

        // The modal renders on the index.
        $this->get('/admin/members?modal=memberModal&edit='.$member->id)
            ->assertOk()
            ->assertSee('Edit member', false)
            ->assertSee('Dana Member', false);
    }

    public function test_search_and_committee_filter(): void
    {
        $this->actingAs($this->admin());
        $this->member('Dana Member', 'cfim');
        $this->member('Eli Member', 'chear');

        $this->get('/admin/members')
            ->assertOk()
            ->assertSee('id="admin-member-search"', false)
            ->assertSee('data-member-filters', false)
            ->assertDontSee('Search by name or email', false);

        $this->get('/admin/members?q=dana')->assertOk()->assertSee('Dana Member', false)->assertDontSee('Eli Member', false);
        $this->get('/admin/members?committee=chear')->assertOk()->assertSee('Eli Member', false)->assertDontSee('Dana Member', false);
    }

    public function test_unassigned_filter_and_badge(): void
    {
        $this->actingAs($this->admin());
        $loner = $this->member('Lonely Member', 'cfim');
        $loner->committee_key = null;
        $loner->save();

        $this->get('/admin/members?committee=unassigned')
            ->assertOk()
            ->assertSee('Lonely Member', false)
            ->assertSee('Unassigned', false);
    }

    public function test_store_and_update_stay_on_index_with_flash(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/members', [
            'name' => 'New Person',
            'email' => 'new@g.batstate-u.edu.ph',
            'password' => 'new-passphrase-12',
            'password_confirmation' => 'new-passphrase-12',
        ])->assertRedirect('/admin/members')->assertSessionHas('status');

        // The edit modal always posts assignments_present (here: the member's empty assignment
        // set, unchanged); an email change is protected, so the session-bound admin sends proof.
        $member = $this->member('Dana Member');
        $this->signInBound(User::where('email', 'ari@g.batstate-u.edu.ph')->firstOrFail())
            ->put("/admin/members/{$member->id}/edit", [
                'name' => 'Dana Renamed',
                'email' => 'dana.member@g.batstate-u.edu.ph',
                'assignments_present' => '1',
                'actor_password' => 'admin-pass-1',
            ])->assertRedirect('/admin/members')->assertSessionHas('status');
        $this->assertSame('dana.member@g.batstate-u.edu.ph', $member->refresh()->email);
    }

    public function test_invalid_committee_assignment_is_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->from('/admin/members')
            ->post('/admin/members', [
                'name' => 'Invalid Assignment',
                'email' => 'invalid-assignment@g.batstate-u.edu.ph',
                'password' => 'new-passphrase-12',
                'password_confirmation' => 'new-passphrase-12',
                'committee_key' => 'not-a-committee',
            ])
            ->assertRedirect('/admin/members')
            ->assertSessionHasErrors(['committee_key']);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-assignment@g.batstate-u.edu.ph']);
    }

    public function test_validation_failure_returns_to_modal_with_errors(): void
    {
        $this->actingAs($this->admin());
        $member = $this->member('Dana Member');

        // Posting from the modal URL preserves ?modal=&edit= on back().
        $this->from("/admin/members?modal=memberModal&edit={$member->id}")
            ->put("/admin/members/{$member->id}/edit", [
                'name' => '',
                'email' => 'not-an-email',
            ])
            ->assertRedirect('/admin/members?modal=memberModal&edit='.$member->id)
            ->assertSessionHasErrors(['name', 'email']);
    }

    public function test_shell_has_bottom_logout_topbar_and_plain_page_header(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get('/admin/members')->assertOk();
        // Admin top bar: the wired notification bell and the profile dropdown with logout.
        $response->assertSee('id="notifBtn"', false)
            ->assertSee('id="profileMenu"', false)
            ->assertSee('id="profileLogout"', false)
            ->assertSee('profile-chip', false);
        // No duplicate user block at the bottom of the sidebar.
        $response->assertDontSee('<div class="sidebar-foot"', false);
        // The reviewed Members page opts into the plain page header.
        $response->assertSee('page-head-plain', false);
        // Logout form sits after the nav (bottom of the sidebar).
        $content = $response->getContent();
        $this->assertGreaterThan(
            strpos($content, 'side-links'),
            strpos($content, 'admin/logout')
        );
    }

    public function test_one_account_can_hold_multiple_committee_positions(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/members', [
            'name' => 'Multi Position Member',
            'email' => 'multi-position@g.batstate-u.edu.ph',
            'password' => 'new-passphrase-12',
            'password_confirmation' => 'new-passphrase-12',
            'assignments' => [
                ['committee_key' => 'cfim', 'position' => 'Auditor'],
                ['committee_key' => 'chear', 'position' => 'Facilitating Officer'],
                ['committee_key' => 'chear', 'position' => 'Member'],
            ],
        ])->assertRedirect('/admin/members');

        $member = User::where('email', 'multi-position@g.batstate-u.edu.ph')->firstOrFail();
        $this->assertSame('cfim', $member->committee_key);
        $this->assertSame('Auditor', $member->position);
        $this->assertCount(3, $member->committeeAssignments()->where('active', true)->get());
        $this->assertTrue($member->belongsToCommittee('chear'));
        $this->assertFalse($member->isAdmin());
    }

    public function test_member_table_uses_accessible_edit_labels_and_collapses_extra_assignments(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/members', [
            'name' => 'Alexandria Constantine Member',
            'email' => 'alexandria-constantine@g.batstate-u.edu.ph',
            'password' => 'new-passphrase-12',
            'password_confirmation' => 'new-passphrase-12',
            'assignments' => [
                ['committee_key' => 'cfim', 'position' => 'Auditor'],
                ['committee_key' => 'chear', 'position' => 'Facilitating Officer'],
                ['committee_key' => 'chear', 'position' => 'Member'],
                ['committee_key' => 'cads', 'position' => 'Member'],
            ],
        ])->assertRedirect('/admin/members');

        $member = User::where('email', 'alexandria-constantine@g.batstate-u.edu.ph')->firstOrFail();
        $active = $member->committeeAssignments->where('active', true)->values();
        $this->assertCount(4, $active);
        // Overflow assignments are listed in the row's disclosure as "position · committee".
        $overflow = $active->skip(3)->map(fn ($a) => '<li>'.$a->position.' · '.config('committees.operational.'.$a->committee_key.'.abbr', $a->committee_key).'</li>')->join('');

        $this->get('/admin/members')
            ->assertOk()
            ->assertSee('member-directory-card', false)
            ->assertSee('aria-label="Edit Alexandria Constantine Member"', false)
            ->assertSee('title="Alexandria Constantine Member"', false)
            ->assertSee('<summary>1 more assignment</summary>', false)
            ->assertSee('<span class="member-assignment-badge is-other">Auditor</span>', false)
            ->assertDontSee('No committee yet', false)
            ->assertSee($overflow, false);
    }

    public function test_other_position_is_saved_as_custom_text_without_granting_admin_access(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/members', [
            'name' => 'Custom Position Member',
            'email' => 'custom-position@g.batstate-u.edu.ph',
            'password' => 'new-passphrase-12',
            'password_confirmation' => 'new-passphrase-12',
            'assignments' => [
                ['committee_key' => 'cfim', 'position_preset' => 'Other', 'position_other' => 'Records Lead'],
                ['committee_key' => 'chear', 'position_preset' => 'Member'],
            ],
        ])->assertRedirect('/admin/members');

        $member = User::where('email', 'custom-position@g.batstate-u.edu.ph')->firstOrFail();

        $this->assertSame('Records Lead', $member->committeeAssignments()->where('committee_key', 'cfim')->value('position'));
        $this->assertSame('Member', $member->committeeAssignments()->where('committee_key', 'chear')->value('position'));
        $this->assertFalse($member->isAdmin());
    }

    public function test_member_editor_restores_custom_positions_and_uses_the_standard_image_picker(): void
    {
        $this->actingAs($this->admin());
        $member = $this->member('Custom Position Member');
        $member->committeeAssignments()->create([
            'committee_key' => 'cfim',
            'position' => 'Records Lead',
            'active' => true,
        ]);
        $member->committeeAssignments()->create([
            'committee_key' => 'chear',
            'position' => 'Auditor',
            'active' => true,
        ]);

        $this->get('/admin/members?modal=memberModal&edit='.$member->id)->assertOk()
            ->assertSee('name="assignments[0][position_preset]"', false)
            ->assertSee('value="Records Lead"', false)
            ->assertSee('value="Auditor" selected', false)
            ->assertSee('data-image-picker', false)
            ->assertSee('data-inline-image-picker', false)
            ->assertSee('id="mm-photo-input"', false);
    }

    public function test_member_editor_rejects_invalid_profile_photo(): void
    {
        $this->actingAs($this->admin());
        $member = $this->member('Photo Validation Member');

        $this->from('/admin/members?modal=memberModal&edit='.$member->id)
            ->put('/admin/members/'.$member->id.'/edit', [
                'name' => $member->name,
                'email' => $member->email,
                'photo' => UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain'),
            ])
            ->assertRedirect('/admin/members?modal=memberModal&edit='.$member->id)
            ->assertSessionHasErrors('photo');

        $this->assertNull($member->refresh()->photo_path);
    }

    public function test_duplicate_committee_and_position_assignments_are_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->from('/admin/members')->post('/admin/members', [
            'name' => 'Duplicate Assignment',
            'email' => 'duplicate-assignment@g.batstate-u.edu.ph',
            'password' => 'new-passphrase-12',
            'password_confirmation' => 'new-passphrase-12',
            'assignments' => [
                ['committee_key' => 'cfim', 'position' => 'Member'],
                ['committee_key' => 'cfim', 'position' => 'Member'],
            ],
        ])->assertRedirect('/admin/members')->assertSessionHasErrors('assignments');

        $this->assertDatabaseMissing('users', ['email' => 'duplicate-assignment@g.batstate-u.edu.ph']);
    }

    public function test_inactive_assignments_do_not_grant_committee_access(): void
    {
        $member = $this->member('Inactive Assignment', 'cfim');
        $member->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        UserCommitteeAssignment::where('user_id', $member->id)->update(['active' => false]);
        $member->refresh();

        $this->assertSame([], $member->committeeKeys());
        $this->assertFalse($member->belongsToCommittee('cfim'));
    }

    public function test_member_index_renders_compact_cards_with_named_edit_actions(): void
    {
        $this->actingAs($this->admin());
        $member = $this->member('Dana Member', 'cfim');
        $member->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);

        $this->get('/admin/members')
            ->assertOk()
            ->assertSee('member-directory', false)
            ->assertSee('member-card-name', false)
            ->assertDontSee('<table class="member-table">', false)
            ->assertSee('data-open-modal="memberModal"', false)
            ->assertSee('Add member', false)
            ->assertSee('aria-label="Edit Dana Member"', false)
            ->assertSee('btn btn-quiet', false)
            ->assertDontSee('<table class="docs-table">', false);
    }

    public function test_member_position_chips_only_filter_real_member_assignments(): void
    {
        $admin = $this->admin();
        $projectHead = $this->member('Project Head Member', 'cfim');
        $projectHead->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Project Head', 'active' => true]);
        $facilitatingOfficer = $this->member('Facilitating Officer Member', 'chear');
        $facilitatingOfficer->committeeAssignments()->create(['committee_key' => 'chear', 'position' => 'Facilitating Officer', 'active' => true]);
        $secretariat = $this->member('Secretariat Member', 'cads');
        $secretariat->committeeAssignments()->create(['committee_key' => 'cads', 'position' => 'Secretariat', 'active' => true]);
        $admin->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Project Head', 'active' => true]);

        $this->actingAs($admin)->get('/admin/members')
            ->assertOk()
            ->assertSee('Project Head', false)
            ->assertSee('Facilitating Officer', false)
            ->assertSee('Secretariat', false)
            ->assertSee('member-quick-filters', false)
            ->assertDontSee('id="member-'.$admin->id.'-name"', false);

        $this->get('/admin/members?position=Project%20Head')
            ->assertOk()
            ->assertSee('Project Head Member', false)
            ->assertDontSee('Facilitating Officer Member', false)
            ->assertDontSee('Secretariat Member', false)
            ->assertDontSee('id="member-'.$admin->id.'-name"', false);
    }

    public function test_member_avatar_falls_back_to_initials(): void
    {
        $this->actingAs($this->admin());
        $member = $this->member('Dana Member', 'cfim');
        $member->photo_path = '/storage/uim/profiles/missing-photo.webp';
        $member->save();

        // A broken photo URL still renders the initials fallback (never a broken-image icon).
        $this->get('/admin/members')
            ->assertOk()
            ->assertSee('avatar-fallback', false)
            ->assertSee('DM', false);
    }

    public function test_member_can_switch_only_to_an_active_assigned_committee(): void
    {
        $member = $this->member('Context Member', 'cfim');
        $member->committeeAssignments()->create(['committee_key' => 'chear', 'position' => 'Member', 'active' => true]);

        $this->actingAs($member)->post('/member/committee-context', ['committee_key' => 'chear'])
            ->assertRedirect();

        $this->actingAs($member)->post('/member/committee-context', ['committee_key' => 'cads'])
            ->assertForbidden();
    }

    public function test_multi_committee_member_sees_only_authorized_committee_documents(): void
    {
        $member = $this->member('Document Scope Member', 'cfim');
        $member->committeeAssignments()->create(['committee_key' => 'cfim', 'position' => 'Member', 'active' => true]);
        $member->committeeAssignments()->create(['committee_key' => 'chear', 'position' => 'Member', 'active' => true]);

        foreach (['cfim', 'chear', 'cads'] as $committee) {
            Document::create([
                'committee_key' => $committee,
                'uploaded_by' => $member->id,
                'title' => strtoupper($committee).' file',
                'original_name' => $committee.'.pdf',
                'stored_path' => $committee.'.pdf',
                'mime_type' => 'application/pdf',
                'size' => 10,
                'hash' => hash('sha256', $committee),
            ]);
        }

        $this->assertSame(['cfim', 'chear'], Document::visibleTo($member)->orderBy('committee_key')->pluck('committee_key')->all());
    }
}
