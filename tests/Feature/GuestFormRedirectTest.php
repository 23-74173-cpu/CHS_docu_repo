<?php

namespace Tests\Feature;

use App\Models\SiteContent;
use App\Models\User;
use App\Services\UimContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GuestFormRedirectTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('validForms')]
    public function test_legacy_routes_preserve_internal_destinations_through_guest_login(string $committee, string $url): void
    {
        $this->publishUrl($committee, $url);

        $target = route('member.committee-requests.create', $committee);
        $this->get(route('guest-forms.redirect', $committee))->assertRedirect($target);
        $this->get($target)->assertRedirect(route('login'));
        $this->assertSame($target, session('url.intended'));
        $this->assertGuest();
    }

    #[DataProvider('validForms')]
    public function test_authorized_members_reach_internal_forms_from_legacy_routes(string $committee, string $url): void
    {
        $this->publishUrl($committee, $url);
        $member = User::factory()->create(['role' => User::ROLE_MEMBER, 'committee_key' => 'cfim']);
        $target = route('member.committee-requests.create', $committee);

        $this->actingAs($member)->get(route('guest-forms.redirect', $committee))->assertRedirect($target);
        $this->get($target)->assertOk()->assertViewIs('member.committee-request-form')
            ->assertViewHas('committee', $committee);
    }

    public function test_form_overrides_never_change_internal_navigation_or_cms(): void
    {
        $published = 'https://forms.gle/PUBLISHED_FIXTURE';
        $override = 'https://forms.gle/TEST_FIXTURE';
        $this->publishUrl('cfim', $published);
        config(['guest_forms.forms.cfim.url_override' => $override]);

        $environment = $this->app['env'];
        try {
            foreach (['local', 'testing', 'production', 'staging'] as $env) {
                $this->app['env'] = $env;
                $this->get('/request/cfim')->assertRedirect(route('member.committee-requests.create', 'cfim'));
            }
        } finally {
            $this->app['env'] = $environment;
        }

        $this->assertSame($published, collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim')['google_form_url']);
    }

    #[DataProvider('unsafeForms')]
    public function test_unsafe_overrides_and_redirect_input_cannot_change_internal_destination(string $url): void
    {
        $this->publishUrl('cfim', 'https://forms.gle/PUBLISHED_FIXTURE');
        config(['guest_forms.forms.cfim.url_override' => $url]);

        $this->get(route('guest-forms.redirect', ['committee' => 'cfim', 'redirect' => $url]))
            ->assertRedirect(route('member.committee-requests.create', 'cfim'))
            ->assertSessionMissing('url.intended');
    }

    public static function validForms(): array
    {
        return [
            ['cfim', 'https://docs.google.com/forms/d/e/TEST_ONLY_PLACEHOLDER/viewform?usp=pp_url&entry.1=test'],
            ['cads', 'https://forms.gle/TEST_ONLY_PLACEHOLDER'],
            ['chear', 'https://docs.google.com/forms/d/TEST_ONLY_PLACEHOLDER/viewform'],
        ];
    }

    public function test_unconfigured_google_forms_do_not_block_internal_navigation(): void
    {
        foreach (['cfim', 'chear'] as $committee) {
            $this->get(route('guest-forms.redirect', $committee))
                ->assertRedirect(route('member.committee-requests.create', $committee));
        }

        $this->publishUrl('chear', '');
        $this->get('/request/chear')->assertRedirect(route('member.committee-requests.create', 'chear'));
    }

    public function test_cads_ignores_the_configured_public_responder(): void
    {
        $url = 'https://docs.google.com/forms/d/e/CADS_RESPONDER/viewform?usp=header';
        config(['guest_forms.forms.cads.public_url' => $url]);

        $this->get(route('guest-forms.redirect', 'cads'))->assertRedirect(route('member.committee-requests.create', 'cads'));
        $this->assertGuest();
    }

    public function test_unknown_and_directory_slugs_are_not_found(): void
    {
        foreach (['unknown', 'directory-01', 'CFIM', 'demo-cams', 'cfim-extra', 'cfim%20', '%2F%2Fevil.test', 'cfim/extra'] as $committee) {
            $this->get('/request/'.$committee)->assertNotFound();
        }
    }

    #[DataProvider('unsafeForms')]
    public function test_unsafe_urls_are_rejected_by_cms_and_ignored_by_internal_navigation(string $url): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => 'adviser']);
        $this->actingAs($admin)->put(route('admin.committees.update', 'cfim'), [
            'abbr' => 'CFIM', 'name' => 'Financial committee', 'google_form_url' => $url,
        ])->assertSessionHasErrors('google_form_url');

        $this->assertNull(collect(UimContent::draftOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim')['google_form_url']);

        $this->app['auth']->forgetGuards();
        $this->publishUrl('cfim', $url);
        $this->get('/request/cfim')->assertRedirect(route('member.committee-requests.create', 'cfim'));
    }

    public static function unsafeForms(): array
    {
        return array_map(fn (string $url): array => [$url], [
            'https://docs.google.com.evil.test/forms/test',
            'https://forms.gle.evil.test/test',
            'http://docs.google.com/forms/test',
            'https://evil.test@docs.google.com/forms/test',
            'https://docs.google.com@evil.test/forms/test',
            'https://docs.google.com/documents/test',
            'https://docs.google.com/forms',
            'https://forms.gle/',
            'https://forms.gle',
            'https://forms.gle:443/test',
            'https://docs.google.com:8443/forms/test',
            'https://docs.google.com/forms/te\\st',
            "https://docs.google.com/forms/te\nst",
            "https://docs.google.com/forms/test\n",
            "\thttps://forms.gle/test",
            'https://docs.google.com/forms/test%0d%0aLocation:evil',
            'https://docs.google.com/forms/test%5cfoo',
        ]);
    }

    public function test_cms_url_is_nullable_separate_from_form_and_private_until_publish(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_role' => 'adviser']);
        $url = 'https://docs.google.com/forms/d/e/TEST_ONLY_PLACEHOLDER/viewform';
        $this->actingAs($admin)->get(route('admin.committees.edit', 'cfim'))->assertOk()
            ->assertSee('name="google_form_url"', false);
        $this->put(route('admin.committees.update', 'cfim'), [
            'abbr' => 'CFIM', 'name' => 'Financial committee', 'form' => 'funds', 'google_form_url' => $url,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.committees'));

        $draft = collect(UimContent::draftOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim');
        $this->assertSame('funds', $draft['form']);
        $this->assertSame($url, $draft['google_form_url']);
        $this->get('/request/cfim')->assertRedirect(route('member.committee-requests.create', 'cfim'));
        $this->get('/')->assertOk()->assertDontSee($url);

        $this->post(route('admin.publish'))->assertRedirect();
        $this->assertSame($url, collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim')['google_form_url']);
        $this->get('/request/cfim')->assertRedirect(route('member.committee-requests.create', 'cfim'));

        $this->put(route('admin.committees.update', 'cfim'), [
            'abbr' => 'CFIM', 'name' => 'Financial committee', 'form' => 'funds', 'google_form_url' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull(collect(UimContent::draftOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim')['google_form_url']);
        $this->assertSame($url, collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim')['google_form_url']);
        $this->get('/request/cfim')->assertRedirect(route('member.committee-requests.create', 'cfim'));
        $this->post(route('admin.publish'))->assertRedirect();
        $this->assertNull(collect(UimContent::publishedOf(UimContent::KEY_COMMITTEES))->firstWhere('id', 'cfim')['google_form_url']);
        $this->get('/request/cfim')->assertRedirect(route('member.committee-requests.create', 'cfim'));
    }

    public function test_internal_dashboards_and_request_creation_remain_gated(): void
    {
        $this->get(route('member.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('member.committee-requests.create', 'cfim'))->assertRedirect(route('login'));
        $this->post(route('member.committee-requests.store', 'cfim'), [])->assertRedirect(route('login'));
    }

    public function test_public_entry_uses_safe_named_route_links(): void
    {
        $externalUrl = 'https://forms.gle/PUBLISHED_FIXTURE';
        $this->publishUrl('cfim', $externalUrl);
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('const INTERNAL_REQUEST_TARGETS = ', false)
            ->assertSee('href="\'+esc(internalRequestTarget(', false)
            ->assertDontSee('GUEST_FORM_ROUTE_TEMPLATE', false)
            ->assertDontSee('guestFormTarget(', false)
            ->assertDontSee($externalUrl, false)
            ->assertDontSee('data-open-request=', false);

        $content = (string) $response->getContent();
        $this->assertSame(2, substr_count($content, 'esc(internalRequestTarget('));
        foreach (['cfim', 'chear', 'cads'] as $committee) {
            $response->assertSee(json_encode(route('member.committee-requests.create', $committee, false)), false);
        }
        $response->assertSee('Sign in to request', false)->assertSee('Open internal request', false);
    }

    private function publishUrl(string $committee, ?string $url): void
    {
        $committees = UimContent::defaultCommittees();
        foreach ($committees as &$mapping) {
            if ($mapping['id'] === $committee) {
                $mapping['google_form_url'] = $url;
            }
        }

        SiteContent::updateOrCreate(['key' => UimContent::KEY_COMMITTEES], ['published' => $committees]);
    }
}
