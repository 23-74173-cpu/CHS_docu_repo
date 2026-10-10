<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Frontend conventions guardrails (see docs/FRONTEND-CONVENTIONS.md).
 * Scans Blade SOURCES so future work cannot silently skip the lazy-loading
 * convention: no raw <img> without loading/dimensions, at most one priority
 * image per page, and the known heavy panels wrapped in x-ui.lazy-section.
 */
class FrontendConventionsTest extends TestCase
{
    /** @return array<string, string> path => source without <script> blocks */
    private function viewSources(): array
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)
        );
        $sources = [];
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $rel = substr($file->getPathname(), strlen(resource_path('views')) + 1);
            $src = file_get_contents($file->getPathname());
            // Client-rendered <img> strings inside page scripts already carry
            // their own loading/fallback handling; the convention governs
            // server-rendered markup.
            $src = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $src);
            $sources[$rel] = $src;
        }

        return $sources;
    }

    public function test_no_raw_img_without_loading_and_dimensions(): void
    {
        $offenders = [];
        foreach ($this->viewSources() as $rel => $src) {
            // The component itself builds the tag dynamically; everything
            // else must go through <x-ui.img>.
            if (str_starts_with($rel, 'components'.DIRECTORY_SEPARATOR.'ui'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (preg_match_all('/<img\b[^>]*>/si', $src, $m)) {
                foreach ($m[0] as $tag) {
                    if (!str_contains($tag, 'loading=') || !str_contains($tag, 'width=')) {
                        $offenders[] = $rel.': '.substr($tag, 0, 80);
                    }
                }
            }
        }

        $this->assertSame([], $offenders, 'Raw <img> without loading/dimensions. Use <x-ui.img>.');
    }

    public function test_at_most_one_priority_image_per_page(): void
    {
        $offenders = [];
        foreach ($this->viewSources() as $rel => $src) {
            if (str_starts_with($rel, 'components'.DIRECTORY_SEPARATOR.'ui'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            preg_match_all('/<x-ui\.img\b[^>]*>/si', $src, $m);
            $priority = count(array_filter($m[0], fn ($tag) => str_contains($tag, 'priority')));
            if ($priority > 1) {
                $offenders[] = $rel.": {$priority} priority images";
            }
        }

        $this->assertSame([], $offenders, 'Only one priority (LCP) image per page.');
    }

    public function test_font_stylesheet_never_blocks_first_paint(): void
    {
        // The Google Fonts CSS must load async (media swap) with a noscript
        // fallback — never as a render-blocking stylesheet.
        foreach (['layouts/base.blade.php', 'uim-alternative.blade.php', 'uim.blade.php'] as $rel) {
            $orig = file_get_contents(resource_path('views'.DIRECTORY_SEPARATOR.$rel));
            // The noscript fallback is render-blocking by design (no JS to
            // swap with); only the primary tag must be async.
            $src = preg_replace('/<noscript>.*?<\/noscript>/si', '', $orig);
            preg_match_all('/<link[^>]*fonts\.googleapis\.com\/css2[^>]*>/', $src, $m);
            $this->assertNotEmpty($m[0], "{$rel} must load the font CSS.");
            foreach ($m[0] as $tag) {
                $this->assertStringContainsString('media="print"', $tag, "{$rel}: font CSS must be async.");
                $this->assertStringContainsString('onload=', $tag, "{$rel}: font CSS must swap in on load.");
            }
            $this->assertStringContainsString(
                '<noscript><link href="https://fonts.googleapis.com/css2',
                $orig,
                "{$rel} must keep a noscript font fallback."
            );
        }
    }

    public function test_heavy_panels_use_lazy_sections(): void
    {
        $required = [
            'member'.DIRECTORY_SEPARATOR.'documents.blade.php' => 1,
            'member'.DIRECTORY_SEPARATOR.'requests.blade.php' => 1,
            'admin'.DIRECTORY_SEPARATOR.'documents.blade.php' => 1,
            'admin'.DIRECTORY_SEPARATOR.'requests.blade.php' => 1,
            'uim-alternative.blade.php' => 3,
        ];
        foreach ($required as $rel => $min) {
            $src = file_get_contents(resource_path('views'.DIRECTORY_SEPARATOR.$rel));
            $this->assertGreaterThanOrEqual(
                $min,
                substr_count($src, '<x-ui.lazy-section'),
                "{$rel} must wrap heavy panels in <x-ui.lazy-section>."
            );
        }
    }
}
