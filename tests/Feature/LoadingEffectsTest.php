<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Loading-effects contracts: progress bar, button states, upload progress,
 * offline toast, dashboard skeletons. Static-asset assertions pin the
 * mechanism; perceived behavior (timing, animation) is covered by the
 * Playwright checks in tests/browser/.
 */
class LoadingEffectsTest extends TestCase
{
    private function uiCss(): string
    {
        return file_get_contents(public_path('css/ui.css'));
    }

    private function uiJs(): string
    {
        return file_get_contents(public_path('js/ui.js'));
    }

    public function test_progress_bar_assets_and_triggers(): void
    {
        $this->assertStringContainsString('.ui-progress', $this->uiCss());
        $this->assertStringContainsString('ui-progress-slide', $this->uiCss());

        $js = $this->uiJs();
        $this->assertStringContainsString('progressShow', $js);
        $this->assertStringContainsString('pagehide', $js);
        // Reduced motion gets a static bar, never an animation.
        $this->assertStringContainsString('.ui-progress-bar{animation:none', $this->uiCss());
    }

    public function test_submit_guard_disables_buttons_and_blocks_doubles(): void
    {
        $js = $this->uiJs();
        $this->assertStringContainsString('uiBusy', $js);
        $this->assertStringContainsString('aria-busy', $js);
        $this->assertStringContainsString('is-loading', $js);
        $this->assertStringContainsString('defaultPrevented', $js);
        $this->assertStringContainsString('.btn.is-loading::after', $this->uiCss());
    }

    public function test_upload_reports_progress_without_automatic_replay(): void
    {
        $upload = file_get_contents(public_path('js/pages/upload.js'));
        $this->assertStringContainsString('XMLHttpRequest', $upload);
        $this->assertStringContainsString('upload.addEventListener(\'progress\'', $upload);
        $this->assertStringNotContainsString('fallbackSubmit', $upload);
        $this->assertStringContainsString('Check Documents before trying again', $upload);
        $this->assertStringContainsString('responseURL', $upload);

        $modal = file_get_contents(resource_path('views/documents/_upload-modal.blade.php'));
        $this->assertStringContainsString('id="uploadTrack"', $modal);
        $this->assertStringContainsString('role="progressbar"', $modal);
    }

    public function test_offline_toast_watches_connectivity(): void
    {
        $js = $this->uiJs();
        $this->assertStringContainsString("addEventListener('offline'", $js);
        $this->assertStringContainsString("addEventListener('online'", $js);
        $this->assertStringContainsString('ui-net-toast', $js);
        $this->assertStringContainsString('.ui-net-toast', $this->uiCss());
    }

    public function test_dashboard_lists_hydrate_behind_skeletons(): void
    {
        $src = file_get_contents(resource_path('views/member/dashboard.blade.php'));
        foreach (['Recent documents', 'Documents shared with us', 'Committee roster'] as $label) {
            $this->assertStringContainsString('label="'.$label.'"', $src);
        }
        $this->assertGreaterThanOrEqual(3, substr_count($src, '<x-ui.lazy-section'));
    }

    public function test_reduced_motion_covers_new_effects(): void
    {
        $css = $this->uiCss();
        $reduce = substr($css, strpos($css, 'prefers-reduced-motion'));
        foreach (['.ui-progress-bar{animation:none', '.btn.is-loading::after{animation:none', 'body{animation:none}'] as $rule) {
            $this->assertStringContainsString($rule, $reduce);
        }
    }
}
