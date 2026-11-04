<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_shortcuts_are_hidden_and_refused_without_the_flag(): void
    {
        config(['demo.shortcuts' => false]);

        $this->get(route('login'))->assertOk()->assertDontSee('<div class="demo-login"', false);
        $this->post(route('demo.login'), ['email' => 'demo.adviser@example.test'])->assertNotFound();
        $this->assertGuest();
    }

    public function test_local_login_page_lists_shortcuts_only_when_enabled_without_passwords(): void
    {
        config(['demo.shortcuts' => true, 'demo.password' => 'demo-test-password-16']);

        $response = $this->get(route('login'))->assertOk();
        $this->assertSame(15, substr_count($response->getContent(), '<button class="demo-login-user"'));
        $response->assertSee('Local test accounts')
            ->assertSee(route('demo.login'), false)
            ->assertSee('Welcome back.')
            ->assertSee(route('login.store'), false)
            ->assertSee(route('google.redirect'), false);
        $this->assertStringNotContainsString(
            (string) config('demo.password'),
            $response->getContent(),
            'The demo password must never appear in login markup.',
        );
    }

    public function test_demo_member_signs_in_to_the_member_dashboard(): void
    {
        config(['demo.shortcuts' => true]);
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'email' => 'demo.cfim.member@example.test']);

        $this->post(route('demo.login'), ['email' => 'demo.cfim.member@example.test'])
            ->assertRedirect(route('member.dashboard'));
        $this->assertAuthenticatedAs($member->fresh());
    }

    public function test_demo_admin_signs_in_to_the_admin_dashboard(): void
    {
        config(['demo.shortcuts' => true]);
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'admin_role' => User::ADMIN_ROLE_ADVISER,
            'email' => 'demo.adviser@example.test',
        ]);

        $this->post(route('demo.login'), ['email' => 'demo.adviser@example.test'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin->fresh());
    }

    public function test_non_demo_addresses_and_missing_accounts_are_rejected(): void
    {
        config(['demo.shortcuts' => true]);
        User::factory()->create(['email' => 'real.person@g.batstate-u.edu.ph']);

        $this->post(route('demo.login'), ['email' => 'real.person@g.batstate-u.edu.ph'])->assertNotFound();
        $this->post(route('demo.login'), ['email' => 'demo.nobody@example.test'])->assertNotFound();
        $this->post(route('demo.login'), ['email' => 'not-an-email'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
