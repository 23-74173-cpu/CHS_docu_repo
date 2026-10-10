<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAccountsTest extends TestCase
{
    use RefreshDatabase;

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
            'password' => 'new-pass-12',
            'password_confirmation' => 'new-pass-12',
        ])->assertRedirect('/admin/members')->assertSessionHas('status');

        $member = $this->member('Dana Member');
        $this->put("/admin/members/{$member->id}/edit", [
            'name' => 'Dana Renamed',
            'email' => 'dana.member@g.batstate-u.edu.ph',
        ])->assertRedirect('/admin/members')->assertSessionHas('status');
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

    public function test_shell_has_bottom_logout_topbar_and_card_header(): void
    {
        $this->actingAs($this->admin());

        $response = $this->get('/admin/members')->assertOk();
        // Admin top bar: no unwired bell, profile dropdown with logout only.
        $response->assertDontSee('id="notifBtn"', false)
            ->assertSee('id="profileMenu"', false)
            ->assertSee('id="profileLogout"', false)
            ->assertSee('profile-chip', false);
        // No duplicate user block at the bottom of the sidebar.
        $response->assertDontSee('<div class="sidebar-foot"', false);
        // Section header rendered inside a card.
        $response->assertSee('page-head-card', false);
        // Logout form sits after the nav (bottom of the sidebar).
        $content = $response->getContent();
        $this->assertGreaterThan(
            strpos($content, 'side-links'),
            strpos($content, 'admin/logout')
        );
    }
}
