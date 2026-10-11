<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserCommitteeAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\SocialiteManager;
use Laravel\Socialite\Two\InvalidStateException;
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
        $user->user = [
            'email_verified' => $verified,
            'hd' => strtolower(substr(strrchr($email, '@') ?: '', 1)),
        ];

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
        // Swap (not shouldReceive): repeated shouldReceive calls stack onto
        // the first mock, so a second flow in one test would reuse stale data.
        $factory = Mockery::mock(SocialiteManager::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        Socialite::swap($factory);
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

    public function test_access_denied_param_is_handled_without_calling_google(): void
    {
        // No Socialite mock: the error param must short-circuit first.
        $this->get('/auth/google/callback?error=access_denied')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_expired_state_returns_retry_message(): void
    {
        $this->mockGoogleCallback(new InvalidStateException);

        $this->get('/auth/google/callback?state=stale&code=abc')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logged_in_users_are_sent_to_their_dashboard(): void
    {
        $member = new User;
        $member->name = 'Dana Member';
        $member->email = 'dana@g.batstate-u.edu.ph';
        $member->password = 'member-pass-1';
        $member->role = User::ROLE_MEMBER;
        $member->save();

        $admin = new User;
        $admin->name = 'Ari Admin';
        $admin->email = 'ari@g.batstate-u.edu.ph';
        $admin->password = 'admin-pass-1';
        $admin->role = User::ROLE_ADMIN;
        $admin->save();

        $this->actingAs($member)->get('/auth/google/redirect')->assertRedirect('/member/dashboard');
        $this->actingAs($member)->get('/auth/google/callback')->assertRedirect('/member/dashboard');
        $this->actingAs($admin)->get('/auth/google/redirect')->assertRedirect('/admin/dashboard');
        $this->actingAs($admin)->get('/auth/google/callback')->assertRedirect('/admin/dashboard');
    }

    public function test_avatar_is_stored_only_when_no_uploaded_photo_exists(): void
    {
        $plain = new User;
        $plain->name = 'Plain User';
        $plain->email = 'plain@g.batstate-u.edu.ph';
        $plain->password = 'member-pass-1';
        $plain->role = User::ROLE_MEMBER;
        $plain->save();

        $photo = new User;
        $photo->name = 'Photo User';
        $photo->email = 'photo@g.batstate-u.edu.ph';
        $photo->password = 'member-pass-1';
        $photo->role = User::ROLE_MEMBER;
        $photo->photo_path = '/storage/uim/profiles/old.jpg';
        $photo->save();

        $this->mockGoogleCallback($this->socialUser('g-plain', 'plain@g.batstate-u.edu.ph'));
        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');
        $this->assertSame('https://example.com/avatar.png', $plain->refresh()->avatar);

        // New browser session for the second account.
        $this->post(route('member.logout'))->assertRedirect();
        $this->assertGuest();

        $this->mockGoogleCallback($this->socialUser('g-photo', 'photo@g.batstate-u.edu.ph'));
        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');
        $photo->refresh();
        $this->assertSame('/storage/uim/profiles/old.jpg', $photo->photo_path);
        $this->assertNull($photo->avatar);
        $this->assertSame('g-photo', $photo->google_id);
    }

    public function test_google_check_never_prints_the_secret(): void
    {
        config([
            'services.google.client_id' => 'test-client-id',
            'services.google.client_secret' => 'super-secret-value-123',
            'services.google.redirect' => 'http://localhost:8000/auth/google/callback',
        ]);

        $this->artisan('google:check')
            ->assertSuccessful()
            ->expectsOutputToContain('set')
            ->doesntExpectOutputToContain('super-secret-value-123')
            ->doesntExpectOutputToContain('test-client-id');
    }

    public function test_unrecognized_google_user_is_rejected_without_creating_an_account(): void
    {
        $this->mockGoogleCallback($this->socialUser('g-3', 'newbie@g.batstate-u.edu.ph'));

        $response = $this->get('/auth/google/callback');
        $response->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'newbie@g.batstate-u.edu.ph']);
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
        UserCommitteeAssignment::create([
            'user_id' => $existing->id,
            'committee_key' => 'cfim',
            'position' => 'Member',
            'active' => true,
        ]);

        $this->mockGoogleCallback($this->socialUser('g-9', 'dana@g.batstate-u.edu.ph'));

        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');

        $this->assertSame(1, User::where('email', 'dana@g.batstate-u.edu.ph')->count());
        $existing->refresh();
        $this->assertSame('g-9', $existing->google_id);
        // Linking never escalates or reassigns.
        $this->assertSame(User::ROLE_MEMBER, $existing->role);
        $this->assertSame('cfim', $existing->committee_key);
        $this->assertSame(['cfim'], $existing->refresh()->committeeKeys());
    }

    public function test_google_subject_with_a_different_verified_email_is_rejected(): void
    {
        $existing = User::create([
            'name' => 'Existing User',
            'email' => 'existing@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
            'google_id' => 'g-7',
        ]);
        $this->mockGoogleCallback($this->socialUser('g-7', 'different@g.batstate-u.edu.ph'));

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame('existing@g.batstate-u.edu.ph', $existing->refresh()->email);
        $this->assertDatabaseMissing('users', ['email' => 'different@g.batstate-u.edu.ph']);
    }

    public function test_mismatched_hosted_domain_claim_is_rejected(): void
    {
        $google = $this->socialUser('g-8', 'member@g.batstate-u.edu.ph');
        $google->user['hd'] = 'example.com';
        $this->mockGoogleCallback($google);

        $this->get('/auth/google/callback')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_page_offers_google_sign_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Continue with Google');
    }
}
