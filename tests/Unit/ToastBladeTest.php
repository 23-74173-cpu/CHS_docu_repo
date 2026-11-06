<?php

namespace Tests\Unit;

use Illuminate\Container\Container;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Concerns\ManagesLoops;
use PHPUnit\Framework\TestCase;

/** Compile and render the toast without app boot, a database or component resolution. */
final class ToastBladeTest extends TestCase
{
    private function renderToast(array $flash = [], array $messages = []): string
    {
        $previous = Container::getInstance();
        $container = new Container;
        Container::setInstance($container);
        $session = new Store('offline-toast', new ArraySessionHandler(10));
        $session->start();
        $session->put($flash);
        $container->instance('session', $session);
        $errors = (new ViewErrorBag)->put('default', new MessageBag($messages));
        $__env = new class
        {
            use ManagesLoops;
        };
        $compiler = new BladeCompiler(new Filesystem, sys_get_temp_dir());
        $compiler->withoutComponentTags();
        $compiled = $compiler->compileString(file_get_contents(__DIR__.'/../../resources/views/components/toast.blade.php'));

        try {
            token_get_all($compiled, TOKEN_PARSE);
            ob_start();
            try {
                eval('?>'.$compiled);

                return ob_get_contents();
            } finally {
                ob_end_clean();
            }
        } finally {
            Container::setInstance($previous);
        }
    }

    public function test_layout_without_flash_or_errors_renders(): void
    {
        $this->assertStringNotContainsString('data-toast', $this->renderToast());
    }

    public function test_committed_pending_warning_remains_persistent(): void
    {
        $html = $this->renderToast(['status' => 'Saved safely.', 'status_outcome' => 'committed_pending']);
        $this->assertStringContainsString('data-toast-persistent', $html);
        $this->assertStringContainsString('Do not repeat this change.', $html);
        $this->assertStringContainsString('Saved safely.', $html);
    }

    public function test_all_field_errors_and_recovery_metadata_remain_available(): void
    {
        $html = $this->renderToast(['_uim_form_recovery' => ['bag' => 'default', 'values' => ['title' => 'Retained']]], [
            'title' => ['Enter a title.', 'Use a shorter title.'],
            'email' => ['Enter a valid email.'],
        ]);
        $this->assertStringContainsString('data-error-summary', $html);
        foreach (['Enter a title.', 'Use a shorter title.', 'Enter a valid email.', 'data-form-recovery', 'Retained'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }
}
