<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Department logo contracts: the shared x-ui.logo component renders
 * everywhere the placeholder monogram used to, with explicit dimensions
 * (no layout shift), the single priority image on the login page, and
 * static icon files on disk.
 */
class LogoTest extends TestCase
{
    use RefreshDatabase;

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

    private function member(): User
    {
        $user = new User;
        $user->name = 'Dana Member';
        $user->email = 'dana@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = 'cfim';
        $user->save();

        return $user;
    }

    public function test_login_logo_is_the_single_priority_image(): void
    {
        $response = $this->get('/login')->assertOk();

        $response
            ->assertSee('alt="CHS Student Council logo"', false)
            ->assertSee('src="/assets/logos/chs-sc-logo-128.png"', false)
            ->assertSee('width="112"', false)
            ->assertSee('height="112"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'fetchpriority="high"'));
        $this->assertStringNotContainsString('auth-mark', $response->getContent());
    }

    public function test_sidebar_shell_uses_logo_in_both_portals(): void
    {
        $this->actingAs($this->member())->get('/member/dashboard')->assertOk()
            ->assertSee('alt="CHS Student Council logo"', false)
            ->assertSee('CHS SC · UIM', false)
            ->assertDontSee('brand-mark');

        $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk()
            ->assertSee('alt="CHS Student Council logo"', false)
            ->assertDontSee('brand-mark');
    }

    public function test_error_pages_use_logo_without_services(): void
    {
        $previous = config('database.default');

        try {
            config(['database.default' => 'broken']);
            $this->get('/missing-page-xyz')
                ->assertNotFound()
                ->assertSee('alt="CHS Student Council logo"', false)
                ->assertDontSee('err-mark');
        } finally {
            config(['database.default' => $previous]);
        }
    }

    public function test_landing_header_and_footer_use_logo(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('alt="CHS Student Council logo"', false)
            ->assertDontSee('brand-mark');
    }

    public function test_logo_and_icon_files_exist(): void
    {
        foreach ([
            'public/assets/logos/chs-sc-logo.png',
            'public/assets/logos/chs-sc-logo.webp',
            'public/assets/logos/chs-sc-logo-128.png',
            'public/assets/logos/cfim.webp',
            'public/assets/logos/chear.webp',
            'public/assets/logos/cads.webp',
            'public/assets/logos/cfim.jpeg',
            'public/assets/logos/chear.jpeg',
            'public/assets/logos/cads.jpeg',
            'public/assets/logos/cams.jpeg',
            'public/assets/logos/caress.jpeg',
            'public/assets/logos/cast.jpeg',
            'public/assets/logos/ccape.jpeg',
            'public/assets/logos/cdrrm.jpeg',
            'public/assets/logos/core.jpeg',
            'public/assets/logos/csdg.jpeg',
            'public/images/icon-192.png',
            'public/apple-touch-icon.png',
            'public/favicon-32x32.png',
        ] as $file) {
            $this->assertFileExists(base_path($file), "missing {$file}");
            $this->assertGreaterThan(0, filesize(base_path($file)), "empty {$file}");
        }

        [$w, $h] = getimagesize(base_path('public/assets/logos/chs-sc-logo-128.png'));
        $this->assertSame(128, $w);
        $this->assertSame(128, $h);
    }
}
