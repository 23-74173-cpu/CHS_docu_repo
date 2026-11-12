<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingLoginVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_links_hidden_by_default_but_login_still_works(): void
    {
        config(['site.show_login_link' => false]);

        $this->get('/')->assertOk()
            ->assertDontSee('Log in', false)
            ->assertDontSee('Member Portal');

        $this->get('/login')->assertOk()->assertSee('Continue with Google');
        $this->get('/member/login')->assertRedirect('/login');
        $this->get('/admin/login')->assertRedirect('/login');
    }

    public function test_login_layout_order_and_back_links(): void
    {
        // Tab/DOM order: back link → logo → email → password → login → google.
        // The only way back is the plain top-left text link (no button in card).
        $this->get('/login')->assertOk()->assertSeeInOrder([
            'Back to site</a>',
            '<h1 id="login-title">Welcome back.</h1>',
            'id="email"',
            'id="password"',
            '>Log in <span aria-hidden="true">→</span></button>',
            'Continue with Google',
        ], false);
    }

    public function test_login_links_visible_when_flag_enabled(): void
    {
        config(['site.show_login_link' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Log in', false)
            ->assertSee('class="login-btn"', false)
            ->assertDontSee('Admin Login');
    }
}
