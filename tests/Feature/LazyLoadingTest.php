<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use InvalidArgumentException;
use Tests\TestCase;

class LazyLoadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_img_requires_dimensions_or_ratio(): void
    {
        try {
            Blade::render('<x-ui.img src="/x.webp" alt="x" />');
            $this->fail('x-ui.img must reject images without dimensions or ratio.');
        } catch (\Throwable $e) {
            // Blade wraps component exceptions (possibly twice); the root
            // cause must be ours.
            $root = $e;
            while ($root->getPrevious()) {
                $root = $root->getPrevious();
            }
            $this->assertInstanceOf(InvalidArgumentException::class, $root);
            $this->assertStringContainsString('width+height or ratio', $e->getMessage());
        }
    }

    public function test_img_is_lazy_by_default_and_eager_when_priority(): void
    {
        $lazy = Blade::render('<x-ui.img src="/a.webp" alt="a" width="80" height="80" />');
        $this->assertStringContainsString('loading="lazy"', $lazy);
        $this->assertStringContainsString('decoding="async"', $lazy);
        $this->assertStringNotContainsString('fetchpriority', $lazy);

        $eager = Blade::render('<x-ui.img src="/a.webp" alt="a" width="800" height="1000" :priority="true" />');
        $this->assertStringContainsString('loading="eager"', $eager);
        $this->assertStringContainsString('fetchpriority="high"', $eager);
    }

    public function test_lazy_section_hydrates_with_skeleton_noscript_and_busy(): void
    {
        $html = Blade::render(
            '<x-ui.lazy-section id="test-sec" label="Test section" minHeight="10rem"><p>Hello</p></x-ui.lazy-section>'
        );

        $this->assertStringContainsString('data-lazy-section', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
        $this->assertStringContainsString('role="region"', $html);
        $this->assertStringContainsString('aria-label="Test section"', $html);
        $this->assertStringContainsString('ui-lazy-skel', $html);
        $this->assertStringContainsString('<noscript>', $html);
        $this->assertStringContainsString('<p>Hello</p>', $html);
        $this->assertStringContainsString('hidden', $html);
    }

    public function test_lazy_section_fetch_mode_marks_source_and_status(): void
    {
        $html = Blade::render(
            '<x-ui.lazy-section id="test-fetch" label="Remote" src="/partial"><p>x</p></x-ui.lazy-section>'
        );

        $this->assertStringContainsString('data-lazy-src="/partial"', $html);
        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-busy="true"', $html);
    }

    public function test_landing_has_single_priority_hero_and_lazy_sections(): void
    {
        $response = $this->get('/')->assertOk();
        $content = $response->getContent();

        // Exactly one priority image (the hero): eager with high fetch priority.
        $this->assertSame(1, substr_count($content, 'fetchpriority="high"'));
        $this->assertStringContainsString('loading="eager"', $content);
        // Hero reserves space (no layout shift) and degrades gracefully.
        $this->assertMatchesRegularExpression('/<img[^>]*id="heroImg"[^>]*width="800"[^>]*height="1000"/', $content);
        // Shared runtime is wired.
        $this->assertStringContainsString('css/ui.css', $content);
        $this->assertStringContainsString('js/ui.js', $content);
        // Below-the-fold sections hydrate behind skeletons.
        foreach (['Committee directory', 'Leadership', 'Requests and contact'] as $label) {
            $response->assertSee('aria-label="'.$label.'"', false);
        }
        $this->assertStringContainsString('<noscript>', $content);
    }

    public function test_portal_lists_render_skeletons_over_server_tables(): void
    {
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get('/admin/documents')->assertOk();
        // Skeleton + hidden pre-rendered table: server pagination untouched.
        $response->assertSee('data-lazy-section', false);
        $response->assertSee('ui-lazy-skel', false);
        $response->assertSee('docs-table', false);
        $response->assertSee('aria-busy="true"', false);
    }

    public function test_page_modules_ship_with_their_markers(): void
    {
        foreach (['public/js/ui.js', 'public/js/pages/upload.js', 'public/js/pages/auto-submit.js', 'public/js/pages/committee-rows.js'] as $file) {
            $this->assertFileExists(base_path($file), "missing {$file}");
        }
    }
}
