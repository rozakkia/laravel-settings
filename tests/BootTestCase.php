<?php

namespace Rozakkia\Settings\Tests;

use PDO;
use Rozakkia\Settings\SettingsServiceProvider;
use Rozakkia\Settings\Tests\Fixtures\BootProbeServiceProvider;

/**
 * Boots the app against a file database that already holds a stored setting,
 * so overrides can be observed from another provider's boot().
 */
abstract class BootTestCase extends TestCase
{
    protected string $databasePath;

    protected function getPackageProviders($app): array
    {
        return [
            SettingsServiceProvider::class,
            BootProbeServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $this->databasePath = tempnam(sys_get_temp_dir(), 'settings-boot').'.sqlite';

        $pdo = new PDO('sqlite:'.$this->databasePath);
        $pdo->exec('create table settings (id integer primary key, key varchar unique, value text, created_at datetime, updated_at datetime)');
        $pdo->exec("insert into settings (key, value) values ('app.name', '\"Kampus\"')");

        $app['config']->set('database.default', 'boot');
        $app['config']->set('database.connections.boot', ['driver' => 'sqlite', 'database' => $this->databasePath, 'prefix' => '']);
        $app['config']->set('app.name', 'Default');
        $app['config']->set('settings.definitions', ['app.name' => ['type' => 'string']]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        @unlink($this->databasePath);
    }
}
