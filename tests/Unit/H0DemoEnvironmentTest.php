<?php

namespace Tests\Unit;

use Database\Seeders\DemoDataSeeder;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

/** Pure configuration checks: no Laravel application, connection, seeder run or private input. */
final class H0DemoEnvironmentTest extends TestCase
{
    private Container $previousContainer;

    private Repository $config;

    protected function setUp(): void
    {
        $this->previousContainer = Container::getInstance();
        $container = new Container;
        $this->config = new Repository(['demo' => ['existing_target_approval_validated' => false]]);
        $container->instance('config', $this->config);
        Container::setInstance($container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previousContainer);
    }

    public function test_an_existing_local_target_is_denied_without_trusted_approval(): void
    {
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('local', 'chs_uim'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('testing', 'chs_uim'));
    }

    public function test_trusted_existing_target_approval_is_local_and_exact_only(): void
    {
        $this->config->set('demo.existing_target_approval_validated', true);
        $this->assertTrue(DemoDataSeeder::allowedEnvironment('local', 'chs_uim'));
        foreach (['testing', 'production', 'staging'] as $environment) {
            $this->assertFalse(DemoDataSeeder::allowedEnvironment($environment, 'chs_uim'));
        }
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('local', 'other_h0_database'));
    }

    public function test_a_truthy_string_cannot_substitute_for_the_trusted_approval(): void
    {
        $this->config->set('demo.existing_target_approval_validated', 'true');
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('local', 'chs_uim'));
    }

    public function test_the_existing_test_target_remains_allowed_without_production_access(): void
    {
        $this->assertTrue(DemoDataSeeder::allowedEnvironment('testing', 'chs_uim_test'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('production', 'chs_uim_test'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('staging', 'chs_uim_test'));
    }

    public function test_client_demo_needs_its_isolated_entry_not_the_generic_target_allowlist(): void
    {
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('testing', 'uim_client_demo_disposable'));
        $this->assertFalse(DemoDataSeeder::allowedEnvironment('production', 'uim_client_demo_disposable'));
    }
}
