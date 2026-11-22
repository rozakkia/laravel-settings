<?php

namespace Rozakkia\Settings\Tests\Fixtures;

use Illuminate\Support\ServiceProvider;

/**
 * Records config('app.name') as seen from a provider's boot().
 */
class BootProbeServiceProvider extends ServiceProvider
{
    public static ?string $seen = null;

    public function boot(): void
    {
        static::$seen = config('app.name');
    }
}
