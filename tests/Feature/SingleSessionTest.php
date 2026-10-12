<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\SocialiteManager;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class SingleSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Cache::flush();
        Mockery::close();
        parent::tearDown();
    }

    public function test_second_password_login_signs_out_the_first_session(): void
    {
        $user = $this->member();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'member-pass-1',
        ]);
        $firstSessionId = $user->refresh()->active_session_id;
        Auth::logout();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'member-pass-1',
        ])->assertRedirect('/member/dashboard');

        $this->assertNotSame($firstSessionId, $user->refresh()->active_session_id);

        $user->forceFill(['active_session_id' => $firstSessionId])->save();
        AccountSession::forget($user);
        $this->actingAs($user)
            ->get('/member/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_password_login_regenerates_the_session_id(): void
    {
        $user = $this->member();
        $oldSessionId = $this->app['session']->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'member-pass-1',
        ])->assertRedirect('/member/dashboard');

        $this->assertNotSame($oldSessionId, $this->app['session']->getId());
    }

    public function test_google_login_replaces_the_existing_session(): void
    {
        $user = $this->member();
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'member-pass-1',
        ]);
        $oldSessionId = $user->refresh()->active_session_id;
        Auth::logout();

        $this->mockGoogleCallback($user->email);
        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');

        $this->assertNotSame($oldSessionId, $user->refresh()->active_session_id);

        $user->forceFill(['active_session_id' => $oldSessionId])->save();
        AccountSession::forget($user);
        $this->actingAs($user)
            ->get('/member/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    public function test_google_login_regenerates_the_session_id(): void
    {
        $user = $this->member();
        $oldSessionId = $this->app['session']->getId();

        $this->mockGoogleCallback($user->email);
        $this->get('/auth/google/callback')->assertRedirect('/member/dashboard');

        $this->assertNotSame($oldSessionId, $this->app['session']->getId());
    }

    public function test_logout_clears_the_active_session_marker(): void
    {
        $user = $this->member();

        $this->actingAs($user);
        $this->app['request']->setLaravelSession($this->app['session']->driver());
        $user->forceFill(['active_session_id' => $this->app['session']->getId()])->save();
        AccountSession::forget($user);

        AccountSession::logout($user);

        $this->assertNull($user->refresh()->active_session_id);
        $this->assertNull($user->remember_token);
        $this->assertGuest();
    }

    public function test_old_remember_cookie_cannot_resurrect_a_replaced_session(): void
    {
        $user = $this->member();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'member-pass-1',
            'remember' => '1',
        ]);
        $oldRememberToken = $user->refresh()->remember_token;
        $this->assertNotNull($oldRememberToken);
        Auth::logout();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'member-pass-1',
            'remember' => '1',
        ]);

        $newRememberToken = $user->refresh()->remember_token;
        $this->assertNotSame($oldRememberToken, $newRememberToken);
        $this->assertNull(Auth::guard()->getProvider()->retrieveByToken($user->id, $oldRememberToken));
    }

    private function member(): User
    {
        return User::create([
            'name' => 'Dana Member',
            'email' => 'dana@g.batstate-u.edu.ph',
            'password' => 'member-pass-1',
            'role' => User::ROLE_MEMBER,
            'committee_key' => 'cfim',
        ]);
    }

    private function mockGoogleCallback(string $email): void
    {
        $google = new SocialiteUser;
        $google->id = 'google-'.$email;
        $google->email = $email;
        $google->name = 'Google User';
        $google->user = [
            'email_verified' => true,
            'hd' => 'g.batstate-u.edu.ph',
        ];

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($google);
        $factory = Mockery::mock(SocialiteManager::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        Socialite::swap($factory);
    }
}
