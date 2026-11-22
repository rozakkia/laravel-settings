<?php

namespace Rozakkia\Settings\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One overridden config value, keyed by its dot-notation config key.
 *
 * @property string $key
 * @property mixed $value
 */
class Setting extends Model
{
    protected $guarded = [];

    /**
     * Use the configured table name.
     */
    public function getTable(): string
    {
        return config('settings.table', 'settings');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
