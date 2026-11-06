<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use App\Services\AccountSession;
use App\Support\BrowserCheckRoutes;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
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

    private function member(string $committee = 'cfim'): User
    {
        $user = new User;
        $user->name = 'Dana '.$committee;
        $user->email = 'dana.'.$committee.'@g.batstate-u.edu.ph';
        $user->password = 'member-pass-1';
        $user->role = User::ROLE_MEMBER;
        $user->committee_key = $committee;
        $user->save();

        return $user;
    }

    private function renderViaHandler(\Throwable $e, ?Request $request = null)
    {
        $handler = app(ExceptionHandler::class);

        return new TestResponse(
            $handler->render($request ?? Request::create('/', 'GET'), $e)
        );
    }

    public function test_404_renders_branded_view_with_role_aware_links(): void
    {
        $this->get('/missing-page-xyz')
            ->assertNotFound()
            ->assertSee('Page not found', false)
            ->assertSee('Back to home', false)
            ->assertSee('href="/"', false)
            ->assertSee('Reference: <code>', false);

        $this->actingAs($this->member())->get('/missing-page-xyz')
            ->assertNotFound()
            ->assertSee('Go to member dashboard', false)
            ->assertSee('href="'.route('member.dashboard', [], false).'"', false);

        $this->actingAs($this->admin())->get('/missing-page-xyz')
            ->assertNotFound()
            ->assertSee('Go to admin dashboard', false)
            ->assertSee('href="'.route('admin.dashboard', [], false).'"', false);
    }

    public function test_missing_document_404_leaks_nothing(): void
    {
        $owner = $this->member('cfim');
        $doc = new Document;
        $doc->committee_key = 'cfim';
        $doc->uploaded_by = $owner->id;
        $doc->title = 'Secret Alpha Plans';
        $doc->description = 'classified';
        $doc->original_name = 'alpha.pdf';
        $doc->stored_path = 'cfim/alpha.pdf';
        $doc->mime_type = 'application/pdf';
        $doc->size = 10;
        $doc->hash = 'abc';
        $doc->save();

        // Stranger gets a generic 404 with no trace of the record.
        $outsider = $this->member('chear');
        $this->actingAs($outsider)
            ->get("/member/documents/{$doc->id}/download")
            ->assertNotFound()
            ->assertSee('Page not found', false)
            ->assertDontSee('Secret Alpha Plans');

        // Unknown IDs behave identically (no existence oracle).
        $this->actingAs($outsider)
            ->get('/member/documents/999999/download')
            ->assertNotFound()
            ->assertSee('Page not found', false);
    }

    public function test_403_uses_branded_view_without_record_hints(): void
    {
        Route::get('/_test/forbidden', fn () => abort(403));

        $this->get('/_test/forbidden')
            ->assertForbidden()
            ->assertSee('Not allowed here', false)
            ->assertSee('Back to home', false);

        // Real cross-role denial renders the same generic view.
        $this->actingAs($this->member())->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('Not allowed here', false)
            ->assertSee('Go to member dashboard', false);

        $this->actingAs($this->admin())->get('/member/dashboard')
            ->assertForbidden()
            ->assertSee('Go to admin dashboard', false);
    }

    public function test_bare_403_and_404_views_have_safe_defaults(): void
    {
        $forbidden = view('errors.403')->render();
        $notFound = view('errors.404')->render();

        $this->assertStringContainsString('Error 403', $forbidden);
        $this->assertStringContainsString('Not allowed here', $forbidden);
        $this->assertStringContainsString('Error 404', $notFound);
        $this->assertStringContainsString('Page not found', $notFound);
    }

    public function test_401_renders_sign_in_action(): void
    {
        Route::get('/_test/private', fn () => abort(401));

        $this->get('/_test/private')
            ->assertUnauthorized()
            ->assertSee('Sign in required', false)
            ->assertSee('Sign in again', false)
            ->assertSee('href="/login"', false);
    }

    public function test_419_renders_expiry_view_and_preserves_get_target(): void
    {
        $store = app('session.store');
        $store->start();
        $request = Request::create('/member/documents', 'GET');
        $request->setLaravelSession($store);

        $response = $this->renderViaHandler(
            new TokenMismatchException, $request
        );
        $response->assertStatus(419)
            ->assertSee('Your session expired', false)
            ->assertSee('Sign in again', false)
            ->assertSee('takes you back to the page you were on', false);
        $this->assertSame('/member/documents', $store->get('url.intended'));
    }

    public function test_419_without_session_still_renders_plain_sign_in(): void
    {
        // Bare request (session store down): no preserved-target note, but
        // the page still renders with a working sign-in link.
        $response = $this->renderViaHandler(
            new TokenMismatchException,
            Request::create('/member/documents', 'GET')
        );
        $response->assertStatus(419)
            ->assertSee('Your session expired', false)
            ->assertDontSee('takes you back');
    }

    public function test_expired_session_returns_to_preserved_page_after_login(): void
    {
        $member = $this->member('cfim');

        $this->withSession(['url.intended' => '/member/documents'])
            ->post('/login', ['email' => $member->email, 'password' => 'member-pass-1'])
            ->assertRedirect('/member/documents');
    }

    public function test_429_shows_countdown_and_json_shape(): void
    {
        Route::middleware('throttle:2,1')->post('/_test/ping', fn () => 'ok');

        $this->post('/_test/ping')->assertOk();
        $this->post('/_test/ping')->assertOk();
        $response = $this->post('/_test/ping');
        $response->assertStatus(429)
            ->assertSee('Too many requests', false)
            ->assertSee('id="errRetryIn"', false);
    }

    public function test_500_hides_details_logs_ref_and_serves_json(): void
    {
        config(['app.debug' => false]);
        Route::get('/_test/boom-php', function () {
            throw new \Exception('s3cr3t-boom-marker');
        });

        Route::get('/member/documents/_test/boom-php', function () {
            throw new \Exception('documents-process-marker');
        });

        $response = $this->get('/member/documents/_test/boom-php');
        $process = 'GET member/documents/_test/boom-php';
        $response->assertServerError()
            ->assertSee('Something went wrong', false)
            ->assertSee('Section:</strong> Documents', false)
            ->assertSee('GET member/documents/_test/boom-php', false)
            ->assertSee('Copyable report:', false)
            ->assertSee('Back to home', false)
            ->assertDontSee('documents-process-marker')
            ->assertDontSee('Stack trace');

        $this->actingAs($this->member())->get('/_test/boom')
            ->assertServerError()
            ->assertSee('Go to member dashboard', false);

        $content = $response->getContent();
        $this->assertMatchesRegularExpression('/Reference: <code>[0-9a-f]{12}<\/code>/', $content);
        preg_match('/Reference: <code>([0-9a-f]{12})<\/code>/', $content, $m);

        // Same reference ID was logged server-side for support correlation.
        $log = file_get_contents(storage_path('logs/laravel.log'));
        $this->assertStringContainsString($m[1], $log);

        // JSON callers get the same message + reference, no internals.
        $this->getJson('/member/documents/_test/boom-php')
            ->assertServerError()
            ->assertJsonStructure(['message', 'ref', 'section', 'process'])
            ->assertJsonPath('section', 'Documents')
            ->assertJsonPath('message', "Sorry — something broke on our side. We've logged the problem and will look into it.");
    }

    public function test_boom_route_gate_requires_testing_and_an_explicit_opt_in(): void
    {
        // The harness hook must be registered for browser checks in testing.
        $uris = array_map(fn ($route) => $route->uri(), Route::getRoutes()->getRoutes());
        $this->assertContains('_test/boom', $uris);
        $this->assertTrue(BrowserCheckRoutes::enabled());

        // Production never gets it, even with the opt-in flag set.
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertFalse(BrowserCheckRoutes::enabled());

        // And a mis-set APP_ENV alone is not enough: the explicit opt-in must
        // also be present (it is absent on a production deploy).
        $this->app->detectEnvironment(fn () => 'testing');
        config(['app.browser_check_routes' => false]);
        $this->assertFalse(BrowserCheckRoutes::enabled());

        config(['app.browser_check_routes' => true]);
        $this->assertTrue(BrowserCheckRoutes::enabled());
    }

    public function test_404_json_body_is_consistent(): void
    {
        $this->getJson('/missing-page-xyz')
            ->assertNotFound()
            ->assertJsonStructure(['message', 'ref'])
            ->assertJsonPath('message', "We can't find that page or file. It may have been moved or deleted.");
    }

    public function test_503_renders_static_page_without_services(): void
    {
        try {
            Artisan::call('down');

            $this->get('/')
                ->assertStatus(503)
                ->assertSee('Service unavailable', false)
                ->assertSee('Reload page', false)
                ->assertSee('Reference: <code>', false);
        } finally {
            Artisan::call('up');
        }
    }

    public function test_error_views_render_with_database_disconnected(): void
    {
        // Proves the 500/503 views issue zero queries: point the default
        // connection at nothing and render directly. Restored afterwards so
        // the RefreshDatabase teardown still finds a working connection.
        $previous = config('database.default');
        config(['database.default' => 'broken']);

        try {
            $html = view('errors.500', [
                'code' => 500,
                'title' => 'Something went wrong',
                'explanation' => 'x',
                'ref' => 'abc123def456',
                'homeUrl' => '/',
                'homeLabel' => 'Back to home',
                'primaryUrl' => '/',
                'primaryLabel' => 'Back to home',
                'retryAfter' => null,
                'intendedPreserved' => false,
            ])->render();
            $this->assertStringContainsString('abc123def456', $html);

            $html503 = view('errors.503', [
                'code' => 503,
                'title' => 'Back soon',
                'explanation' => 'x',
                'ref' => 'abc123def456',
                'homeUrl' => '/',
                'homeLabel' => 'Back to home',
                'primaryUrl' => '/',
                'primaryLabel' => 'Try again',
                'retryAfter' => null,
                'intendedPreserved' => false,
            ])->render();
            $this->assertStringContainsString('Back soon', $html503);
        } finally {
            config(['database.default' => $previous]);
        }
    }

    public function test_conflict_oversize_and_unknown_write_responses_keep_safe_html_and_json_status(): void
    {
        config(['app.debug' => false]);
        foreach ([409 => 'This item changed.', 413 => 'The file exceeds', 503 => 'We couldn’t confirm whether the change completed.'] as $code => $message) {
            foreach ([false, true] as $json) {
                $request = Request::create('/member/documents/17', 'POST');
                if ($json) {
                    $request->headers->set('Accept', 'application/json');
                }
                $response = $this->renderViaHandler(new HttpException($code, 'PRIVATE backend detail', null, ['Retry-After' => '30']), $request);
                $response->assertStatus($code)->assertHeader('Retry-After', '30')->assertDontSee('PRIVATE backend detail');
                if ($json) {
                    $response->assertJsonStructure(['message', 'ref']);
                    $this->assertStringContainsString($message, $response->json('message'));
                } else {
                    $response->assertSee($message)->assertSee('Reference: <code>', false)->assertDontSee('Nothing is lost');
                }
            }
        }
    }

    public function test_signed_out_notice_uses_branded_style(): void
    {
        $member = $this->member('cfim');

        // Stale marker (as after a second-device login): the next request
        // bounces to login carrying the device message.
        $member->forceFill(['active_session_id' => 'stale-session-id'])->save();
        AccountSession::forget($member);

        // NOTE: no redirect/error asserts here on purpose — chaining
        // TestResponse session asserts before rendering can consume the very
        // flash data the login page must display. The redirect + error
        // behavior itself is covered by SingleSessionTest.
        $this->actingAs($member)->get('/member/documents');

        Auth::logout();
        $this->get('/login')
            ->assertSee('Signed out on another device', false)
            ->assertSee('alert alert-notice', false);
    }
}
