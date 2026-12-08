# Laravel Settings

`rozakkia/laravel-settings`

Lets an admin override chosen config values at runtime. Overrides live in a `settings` table and
are written into `config()` on every request, so code that reads `config('app.name')` picks them up
without changes. Keys you do not define stay pure config/`.env`.

## Requirements

- PHP `^8.3`
- Laravel `^11.0 | ^12.0 | ^13.0`

## Installation

Not published on Packagist — add the repository first:

```json
"repositories": [
    {"type": "vcs", "url": "git@github.com:rozakkia/laravel-settings.git"}
]
```

```bash
composer require rozakkia/laravel-settings:^0.1
php artisan migrate
```

Publish the config (optional):

```bash
php artisan vendor:publish --tag=settings-config
```

## Defining settings

A definition is a dot-notation config key plus metadata. Only defined keys can be stored.

```php
// config/settings.php
'definitions' => [
    'app.name' => ['type' => 'string', 'label' => 'Application name', 'group' => 'general', 'rules' => ['required', 'max:100']],
    'app.logo' => ['type' => 'image', 'group' => 'branding', 'rules' => ['nullable', 'image', 'max:1024']],
],
```

Packages register theirs from a service provider; definitions in `config/settings.php` win on the
same key:

```php
Settings::define(['app.name' => ['type' => 'string']]);
```

Types: `string`, `text`, `boolean`, `integer`, `select` (with `options`), `image`.

## Usage

```php
use Rozakkia\Settings\Facades\Settings;

Settings::set('app.name', 'Kampus');  // store an override; config('app.name') is now 'Kampus'
Settings::forget('app.name');         // back to the config/.env value
Settings::get('app.name');            // effective value (same as config())
Settings::default('app.name');        // the config value before any override
Settings::isOverridden('app.name');   // whether a row exists
Settings::stored();                   // raw stored values
Settings::definitions();              // all definitions
Settings::rules();                    // validation rules per key
```

`set()` does not validate the value; validate input with `Settings::rules()` before calling it.

### Image settings

`set()` accepts an `UploadedFile` for an `image` setting. The file goes to the configured disk and
directory (`public`, `settings`), the previous file is deleted, and the table stores the path.
`config()` receives the file's URL. The `public` disk needs `php artisan storage:link`.

## How it applies

- Overrides are written into `config()` in a `booting` callback, before any provider's `boot()`.
- All stored values sit in one cache entry (`settings.cache.key`, default `settings`), dropped on
  every write. A warm cache means no database query.
- A missing table or an unreachable database leaves config defaults in place and caches nothing.
- Queue workers and Octane re-apply on `JobProcessing` / `RequestReceived`, so they see new values
  without a restart.

**More than one server:** use a shared cache store (`redis`, `database`). With the `file` store each
server keeps its own cache and the others keep serving old values.

**Never store secrets.** Credentials and drivers belong in `.env`; do not define them as settings.

## Configuration

`config/settings.php`: `table`, `model` (swap to add auditing), `disk`, `directory`,
`cache.store`, `cache.key`, `definitions`.

## Testing

```bash
composer install
vendor/bin/pest
```

## Versioning

While on 0.x, a minor release (`0.2` → `0.3`) may be breaking; a patch release (`0.3.0` → `0.3.1`) never is. Every release gets a `CHANGELOG.md` entry, and every breaking release gets a section in `UPGRADE.md`. Tags are never moved or deleted once created: a fix after a release ships as a new patch release (`0.3.1`) with its own `CHANGELOG.md` entry, so a `composer.lock` that pins a tag keeps getting the same code.
