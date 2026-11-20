<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\View\Compilers\BladeCompiler;
use PHPUnit\Framework\TestCase;

/** Pure component-body rendering, no Laravel Application, dotenv, PDO or sessions. */
final class H4ConvenienceBladeTest extends TestCase
{
    private function renderBody(string $component, array $values): string
    {
        $compiler = new BladeCompiler(new Filesystem, '/tmp/opencode');
        $compiler->withoutComponentTags();
        $source = file_get_contents(__DIR__.'/../../resources/views/components/ui/'.$component.'.blade.php');
        // Props are supplied directly, not resolved through the application/view factory.
        $source = preg_replace('/^@props\([^\n]+\)\s*$/m', '', $source);
        $compiled = $compiler->compileString($source);
        token_get_all($compiled, TOKEN_PARSE);
        extract($values, EXTR_SKIP);
        ob_start();
        try {
            eval('?>'.$compiled);

            return ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public function test_reference_is_escaped_in_visible_text_and_clipboard_attribute(): void
    {
        $html = $this->renderBody('copy-reference', ['value' => '"><img src=x onerror=alert(1)>', 'label' => 'reference']);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img', $html);
        $this->assertStringContainsString('role="status"', $html);
    }

    public function test_expiry_has_pht_exact_and_relative_time_without_mutating_source(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-21 00:00:00', 'UTC'));
        try {
            $value = Carbon::parse('2026-11-22 04:30:00', 'UTC');
            $html = $this->renderBody('expiry', compact('value'));
            $this->assertStringContainsString('Nov 22, 2026 · 12:30 PM', $html);
            $this->assertStringContainsString('PHT', $html);
            $this->assertStringContainsString('Expires', $html);
            $this->assertSame('UTC', $value->timezoneName);
            $past = $this->renderBody('expiry', ['value' => Carbon::parse('2026-11-20', 'UTC')]);
            $this->assertStringContainsString('Expired', $past);
            $this->assertStringContainsString('No expiry date', $this->renderBody('expiry', ['value' => null]));
        } finally {
            Carbon::setTestNow();
        }
    }
}
