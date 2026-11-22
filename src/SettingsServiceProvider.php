<?php

namespace Rozakkia\Settings;

use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Octane\Events\RequestReceived;

/**
 * Registers the settings manager, its config, and its migration.
 */
class SettingsServiceProvider extends ServiceProvider
{
    /**
     * Merge config and register the manager singleton.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/settings.php', 'settings');

        $this->app->singleton('settings', fn () => new SettingsManager);
        $this->app->alias('settings', SettingsManager::class);

        // Runs before any provider's boot(), so config read there already sees overrides.
        $this->app->booting(fn () => $this->app['settings']->apply());
    }

    /**
     * Load the migration and register publishables.
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Long-running processes boot once; re-apply so a worker sees fresh values.
        Event::listen(JobProcessing::class, fn () => $this->app['settings']->apply());

        // Octane points the container at the request sandbox before this fires.
        if (class_exists(RequestReceived::class)) {
            Event::listen(RequestReceived::class, fn () => $this->app['settings']->apply());
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/settings.php' => config_path('settings.php'),
            ], 'settings-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'settings-migrations');
        }
    }
}
