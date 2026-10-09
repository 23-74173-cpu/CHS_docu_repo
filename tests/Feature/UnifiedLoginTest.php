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
        $user = new User();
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
        $user = new User();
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
        $member = new User();
        $member->name = 'Dana Member';
        $member->email = 'dana@g.batstate-u.edu.ph';
        $member->password = 'member-pass-1';
        $member->role = User::ROLE_MEMBER;
        $member->save();

        $this->actingAs($member)->get('/login')->assertRedirect('/member/dashboard');
    }

    public function test_wrong_portal_bounce_returns_to_that_portal(): void
    {
        $admin = new User();
        $admin->name = 'Ari Admin';
        $admin->email = 'ari@g.batstate-u.edu.ph';
        $admin->password = 'admin-pass-1';
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        // No Referer header and a destroyed session must still land back
        // on the portal page (not /) with the role error visible.
        $this->post('/member/login', [
            'email' => 'ari@g.batstate-u.edu.ph',
            'password' => 'admin-pass-1',
        ])->assertRedirect('/member/login')->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->get('/member/login')->assertOk()->assertSee('Committee member login');
    }

    public function test_portal_pages_identify_themselves(): void
    {
        $this->get('/login')->assertOk()->assertSee('One login for committee members and administrators.');
        $this->get('/member/login')->assertOk()->assertSee('Committee member login');
        $this->get('/admin/login')->assertOk()->assertSee('Administrator login');
    }
}
