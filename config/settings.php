<?php

use Rozakkia\Settings\Models\Setting;

return [
    // Table holding the overridden values.
    'table' => 'settings',

    // Eloquent model for the table; swap it to add auditing or logging.
    'model' => Setting::class,

    // Storage for "image" settings. The stored path becomes a URL in config().
    'disk' => 'public',
    'directory' => 'settings',

    // All stored values live in one cache entry, dropped on every write.
    // Use a shared store (redis, database) when running more than one server.
    'cache' => [
        'store' => null,
        'key' => 'settings',
    ],

    // Config keys an admin may override, keyed by dot-notation config key:
    // 'app.name' => ['type' => 'string', 'label' => 'Application name', 'group' => 'general', 'rules' => ['required', 'max:100']],
    // Types: string, text, boolean, integer, select (with 'options'), image.
    'definitions' => [],
];
