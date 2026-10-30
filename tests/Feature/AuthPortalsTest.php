<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPortalsTest extends TestCase
{
    use RefreshDatabase;

    private function member(): User
    {
        $user = new User;
        $user->name = 'Dana Member';
        $user->email = 'dana@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = 'cfim';
        $user->position = 'Deputy Officer';
        $user->save();

        return $user;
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

    public function test_guests_redirect_to_the_single_login(): void
    {
        $this->get('/member/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_login_page_has_an_accessible_password_visibility_toggle(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('id="toggle-password"', false)
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('Show password')
            ->assertSee('nonce="', false);
    }

    public function test_retired_portal_logins_redirect_to_the_single_login(): void
    {
        $this->get('/member/login')->assertRedirect('/login');
        $this->get('/admin/login')->assertRedirect('/login');
        $this->post('/member/login', ['email' => 'x@y.test'])->assertRedirect('/login');
        $this->post('/admin/login', ['email' => 'x@y.test'])->assertRedirect('/login');
    }

    public function test_member_login_reaches_member_dashboard(): void
    {
        $user = $this->member();

        $response = $this->post('/login', [
            'email' => 'dana@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
        ]);

        $response->assertRedirect('/member/dashboard');
        $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue())
            ->get('/member/dashboard')->assertOk()->assertSee('Dana Member');
    }

    public function test_admin_login_reaches_admin_dashboard(): void
    {
        $this->admin();

        $response = $this->post('/login', [
            'email' => 'ari@g.batstate-u.edu.ph',
            'password' => 'admin-pass-1',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue())
            ->get('/admin/dashboard')->assertOk();
    }

    public function test_invalid_credentials_stay_guest_with_errors(): void
    {
        $this->member();

        $this->post('/login', [
            'email' => 'dana@g.batstate-u.edu.ph',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_from_either_portal_lands_on_the_public_site(): void
    {
        $member = $this->member();
        $admin = $this->admin();

        $this->actingAs($member)->post(route('member.logout'))->assertRedirect(route('home'));
        $this->actingAs($admin)->post(route('admin.logout'))->assertRedirect(route('home'));
    }

    public function test_cross_role_dashboard_access_is_forbidden(): void
    {
        $member = $this->member();
        $admin = $this->admin();

        $this->actingAs($member)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($member)->get('/admin/content')->assertForbidden();
        $this->actingAs($admin)->get('/member/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/member/profile')->assertForbidden();
    }

    public function test_admin_command_provisions_admin_without_defaults(): void
    {
        $this->artisan('admin:create', [
            'email' => 'first@g.batstate-u.edu.ph',
            '--name' => 'First Admin',
            '--password' => 'first-pass-1',
        ])->assertSuccessful();

        $user = User::where('email', 'first@g.batstate-u.edu.ph')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->isAdmin());

        $this->artisan('admin:create', [
            'email' => 'first@g.batstate-u.edu.ph',
            '--password' => 'first-pass-1',
        ])->assertFailed();
    }
}
