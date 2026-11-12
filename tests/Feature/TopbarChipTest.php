<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TopbarChipTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $name, string $email, string $role, ?string $committee = null): User
    {
        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = 'password-123';
        $user->role = $role;
        $user->committee_key = $committee;
        $user->save();

        return $user;
    }

    public function test_admin_chip_has_button_live_site_and_sign_out(): void
    {
        $this->actingAs($this->makeUser('Ari Admin', 'ari@g.batstate-u.edu.ph', User::ROLE_ADMIN));

        $response = $this->get('/admin/members')->assertOk();

        // Real button with menu semantics and no chevron affordance.
        $response->assertSee('<button type="button" class="profile-chip"', false)
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('aria-controls="profileMenu"', false)
            ->assertDontSee('class="chev"', false)
            ->assertSee('id="profileMenu"', false);
        // Admin menu (redesign): Profile, published-site link and confirmed POST logout.
        $response->assertSee('View published site', false)
            ->assertSee('Log out</button>', false)
            ->assertSee('data-confirm-title="Log out?"', false)
            ->assertSee('<form method="POST" action="'.route('admin.logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Profile</a>', false);
        // The redesigned chip shows the first name only; the full name stays in its accessible name.
        $response->assertSee('<span class="who"><strong>Ari</strong></span>', false)
            ->assertSee('account menu for Ari Admin', false);
    }

    public function test_role_hides_when_it_duplicates_the_name(): void
    {
        $this->actingAs($this->makeUser('Admin', 'admin@g.batstate-u.edu.ph', User::ROLE_ADMIN));

        $this->get('/admin/members')->assertOk()
            ->assertSee('<span class="who"><strong>Admin</strong></span>', false);
    }

    public function test_member_chip_has_profile_and_sign_out_but_no_live_site(): void
    {
        $this->actingAs($this->makeUser('Dana Member', 'dana@g.batstate-u.edu.ph', User::ROLE_MEMBER, 'cfim'));

        $response = $this->get('/member/dashboard')->assertOk();

        $response->assertSee('<button type="button" class="profile-chip"', false)
            ->assertSee('aria-haspopup="menu"', false)
            ->assertDontSee('class="chev"', false)
            ->assertSee('Profile</a>', false)
            ->assertSee('Log out</button>', false)
            ->assertSee('data-confirm-title="Log out?"', false)
            ->assertSee('<form method="POST" action="'.route('member.logout').'"', false)
            ->assertSee('name="_token"', false)
            ->assertDontSee('View published site', false);
        $response->assertSee('<span class="who"><strong>Dana</strong></span>', false)
            ->assertSee('account menu for Dana Member', false);
    }
}
