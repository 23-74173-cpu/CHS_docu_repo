<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use PHPUnit\Framework\TestCase;

/** Pure Blade compilation and secret-restoration guard; no Application or database boot. */
final class PasswordRecoveryBladeTest extends TestCase
{
    public function test_recovery_views_and_modal_component_compile_without_flashing_secrets(): void
    {
        $compiler = new BladeCompiler(new Filesystem, '/tmp/opencode');
        $compiler->withoutComponentTags();

        foreach ([
            'resources/views/auth/forgot-password.blade.php',
            'resources/views/auth/reset-password.blade.php',
            'resources/views/components/admin/account-recovery.blade.php',
        ] as $path) {
            $source = file_get_contents(__DIR__.'/../../'.$path);
            self::assertIsString($source);
            $compiled = $compiler->compileString($source);
            token_get_all($compiled, TOKEN_PARSE);
        }

        $reset = file_get_contents(__DIR__.'/../../resources/views/auth/reset-password.blade.php');
        self::assertIsString($reset);
        self::assertStringNotContainsString("old('password'", $reset);
        self::assertStringNotContainsString("old('password_confirmation'", $reset);
        self::assertStringNotContainsString("old('token'", $reset);
    }
}
