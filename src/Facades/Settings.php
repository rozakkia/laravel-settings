<?php

namespace Rozakkia\Settings\Facades;

use Illuminate\Support\Facades\Facade;
use Rozakkia\Settings\SettingsManager;

/**
 * @method static void define(array $definitions)
 * @method static \Illuminate\Support\Collection definitions()
 * @method static mixed get(string $key)
 * @method static array stored()
 * @method static bool isOverridden(string $key)
 * @method static mixed default(string $key)
 * @method static void set(string $key, mixed $value)
 * @method static void forget(string $key)
 * @method static array rules()
 * @method static void apply()
 * @method static bool isApplied()
 *
 * @see SettingsManager
 */
class Settings extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'settings';
    }
}
