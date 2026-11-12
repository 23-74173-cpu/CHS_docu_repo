<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarShellTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?string $committee = null): User
    {
        $user = new User;
        $user->name = $role === User::ROLE_ADMIN ? 'Ari Admin' : 'Dana Member';
        $user->email = $role === User::ROLE_ADMIN ? 'ari@g.batstate-u.edu.ph' : 'dana@g.batstate-u.edu.ph';
        $user->password = 'password-123';
        $user->role = $role;
        $user->committee_key = $committee;
        $user->save();

        return $user;
    }

    public function test_admin_shell_has_hamburger_sidebar_and_labelled_nav(): void
    {
        $response = $this->actingAs($this->user(User::ROLE_ADMIN))->get('/admin/members')->assertOk();

        $response->assertSee('id="sidebarToggle"', false)
            ->assertSee('aria-controls="appSidebar"', false)
            ->assertSee('id="appSidebar"', false)
            ->assertSee('id="sidebarBackdrop"', false)
            ->assertSee('<p class="nav-section-label">Overview</p>', false)
            ->assertSee('<p class="nav-section-label">Work</p>', false)
            ->assertSee('<p class="nav-section-label">People</p>', false)
            ->assertSee('<p class="nav-section-label">Public site</p>', false)
            ->assertDontSee('<p class="nav-section-label">Publishing</p>', false)
            ->assertSee('aria-label="Dashboard"', false)
            ->assertSee('title="Documents"', false)
            ->assertSee('aria-label="Committee requests"', false)
            ->assertDontSee('>Submissions<', false)
            ->assertSee('id="adminLogoutForm"', false);
    }

    public function test_portal_pages_mount_the_partial_navigation_runtime(): void
    {
        // portal-nav.js swaps .main .wrap only; sidebar + topbar stay mounted.
        $this->actingAs($this->user(User::ROLE_ADMIN))->get('/admin/members')->assertOk()
            ->assertSee('js/portal-nav.js', false)
            ->assertSee('class="main"', false);

        $this->actingAs($this->user(User::ROLE_MEMBER, 'cfim'))->get('/member/dashboard')->assertOk()
            ->assertSee('js/portal-nav.js', false);
    }

    public function test_member_shell_has_hamburger_sidebar_and_labelled_nav(): void
    {
        $response = $this->actingAs($this->user(User::ROLE_MEMBER, 'cfim'))->get('/member/dashboard')->assertOk();

        $response->assertSee('id="sidebarToggle"', false)
            ->assertSee('aria-controls="appSidebar"', false)
            ->assertSee('id="appSidebar"', false)
            ->assertSee('<p class="nav-section-label">Overview</p>', false)
            ->assertSee('<p class="nav-section-label">Work</p>', false)
            ->assertSee('<p class="nav-section-label">Account</p>', false)
            ->assertSee('class="page-head page-head-editorial"', false)
            ->assertDontSee('class="page-head page-head-card', false)
            ->assertSee('aria-label="View public site"', false)
            ->assertSee('aria-label="Committee requests"', false)
            ->assertSee('aria-label="Document requests"', false)
            ->assertDontSee('>Submissions<', false)
            ->assertSee('id="logoutForm"', false)
            ->assertSee('id="notifBtn"', false);
    }
}
