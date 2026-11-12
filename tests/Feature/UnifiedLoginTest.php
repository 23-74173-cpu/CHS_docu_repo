<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnifiedLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_is_routed_to_member_dashboard(): void
    {
        $user = new User;
        $user->name = 'Dana Member';
        $user->email = 'dana@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->save();

        $this->post('/login', [
            'email' => 'dana@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
        ])->assertRedirect('/member/dashboard');
    }

    public function test_admin_is_routed_to_admin_dashboard(): void
    {
        $user = new User;
        $user->name = 'Ari Admin';
        $user->email = 'ari@g.batstate-u.edu.ph';
        $user->password = 'admin-pass-1';
        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->post('/login', [
            'email' => 'ari@g.batstate-u.edu.ph',
            'password' => 'admin-pass-1',
        ])->assertRedirect('/admin/dashboard');
    }

    public function test_invalid_credentials_stay_guest(): void
    {
        $this->post('/login', [
            'email' => 'nobody@g.batstate-u.edu.ph',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_signed_in_users_bounce_to_their_dashboard(): void
    {
        $member = new User;
        $member->name = 'Dana Member';
        $member->email = 'dana@g.batstate-u.edu.ph';
        $member->password = 'member-pass-1';
        $member->role = User::ROLE_MEMBER;
        $member->save();

        $this->actingAs($member)->get('/login')->assertRedirect('/member/dashboard');
    }

    public function test_unified_login_page_identifies_itself(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('<h1 id="login-title">Welcome back.</h1>', false)
            ->assertSee('Continue with Google')
            ->assertDontSee('One login for committee members and administrators.')
            ->assertDontSee('School accounts only');
    }
}
