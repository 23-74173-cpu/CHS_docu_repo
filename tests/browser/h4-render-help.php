<?php

// Vendor-only fixture renderer: no Application, dotenv, config, session or PDO.
require __DIR__.'/../../vendor/autoload.php';

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Concerns\ManagesLoops;

$role = $argv[1] ?? 'member';
if (! in_array($role, ['member', 'admin', 'executive'], true)) {
    throw new InvalidArgumentException('Unknown fixture role');
}
$user = new class($role)
{
    public function __construct(private string $role) {}

    public function isAdmin(): bool
    {
        return $this->role !== 'member';
    }

    public function isExecutiveAdmin(): bool
    {
        return $this->role === 'executive';
    }
};
Container::getInstance()->instance(Factory::class, new class($user) implements Factory
{
    public function __construct(private object $fixtureUser) {}

    public function user(): object
    {
        return $this->fixtureUser;
    }

    public function guard($name = null): never
    {
        throw new LogicException('No guard in offline fixture');
    }

    public function shouldUse($name): never
    {
        throw new LogicException('No guard in offline fixture');
    }
});
$compiler = new BladeCompiler(new Filesystem, '/tmp/opencode');
$compiler->withoutComponentTags();
$compiled = $compiler->compileString(file_get_contents(__DIR__.'/../../resources/views/components/help-center.blade.php'));
token_get_all($compiled, TOKEN_PARSE);
$__env = new class
{
    use ManagesLoops;
};
eval('?>'.$compiled);
