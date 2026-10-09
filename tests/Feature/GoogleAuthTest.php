<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function socialUser(string $id, string $email, bool $verified = true): SocialiteUser
    {
        $user = new SocialiteUser;
        $user->id = $id;
        $user->email = $email;
        $user->name = 'Google User';
        $user->avatar = 'https://example.com/avatar.png';
        $user->user = ['email_verified' => $verified];

        return $user;
    }

    private function mockGoogleCallback(SocialiteUser|\Throwable $result): void
    {
        $provider = Mockery::mock();
        if ($result instanceof \Throwable) {
            $provider->shouldReceive('user')->andThrow($result);
        } else {
            $provider->shouldReceive('user')->andReturn($result);
        }
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_wrong_domain_is_rejected(): void
    {
        $this->mockGoogleCallback($this->socialUser('g-1', 'someone@gmail.com'));

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_unverified_email_is_rejected(): void
    {
        $this->mockGoogleCallback($this->socialUser('g-2', 'user@g.batstate-u.edu.ph', false));

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_denied_consent_returns_friendly_error(): void
    {
        $this->mockGoogleCallback(new \RuntimeException('access denied'));

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_new_google_user_is_created_unassigned_as_member(): void
    {
        $this->mockGoogleCallback($this->socialUser('g-3', 'newbie@g.batstate-u.edu.ph'));

        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'newbie@g.batstate-u.edu.ph')->firstOrFail();
        $this->assertSame(User::ROLE_MEMBER, $user->role);
        $this->assertNull($user->committee_key);
        $this->assertNull($user->position);
        $this->assertNull($user->password);
        $this->assertSame('g-3', $user->google_id);

        // Waiting-for-assignment notice, and no document access.
        $this->get('/member/dashboard')->assertOk()->assertSee('waiting for an administrator');
        $this->get('/member/documents')->assertOk()->assertDontSee('Budget');
    }

    public function test_existing_email_is_linked_instead_of_duplicated(): void
    {
        $existing = new User;
        $existing->name = 'Dana Member';
        $existing->email = 'dana@g.batstate-u.edu.ph';
        $existing->password = 'member-pass-1';
        $existing->role = User::ROLE_MEMBER;
        $existing->committee_key = 'cfim';
        $existing->position = 'Member';
        $existing->save();

        $this->mockGoogleCallback($this->socialUser('g-9', 'dana@g.batstate-u.edu.ph'));

        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');

        $this->assertSame(1, User::where('email', 'dana@g.batstate-u.edu.ph')->count());
        $existing->refresh();
        $this->assertSame('g-9', $existing->google_id);
        // Linking never escalates or reassigns.
        $this->assertSame(User::ROLE_MEMBER, $existing->role);
        $this->assertSame('cfim', $existing->committee_key);
    }

    public function test_google_signup_never_creates_admins(): void
    {
        $this->mockGoogleCallback($this->socialUser('g-7', 'boss@g.batstate-u.edu.ph'));

        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');

        $user = User::where('email', 'boss@g.batstate-u.edu.ph')->firstOrFail();
        $this->assertSame(User::ROLE_MEMBER, $user->role);
        $this->assertSame(0, User::where('role', User::ROLE_ADMIN)->count());
    }

    public function test_login_page_offers_google_sign_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Continue with Google');
    }
}
