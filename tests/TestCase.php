<?php

namespace Rozakkia\Settings\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Rozakkia\Settings\SettingsServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            SettingsServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
    }
}
