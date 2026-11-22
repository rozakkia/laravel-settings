<?php

namespace Rozakkia\Settings;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Stores admin-editable overrides for config keys and writes the effective
 * values into config(). Definitions say which keys may be overridden.
 */
class SettingsManager
{
    /**
     * Definitions registered through define(), keyed by config key.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $registered = [];

    /**
     * Config values captured before the first override, keyed by config key.
     *
     * @var array<string, mixed>
     */
    protected array $defaults = [];

    protected bool $applied = false;

    /**
     * Register definitions. Keys defined after the overrides were applied are
     * applied at once, so provider order does not matter.
     *
     * @param  array<string, array{type: string, label?: string, group?: string, rules?: array<int, mixed>, options?: array<string, string>|\Closure}>  $definitions
     */
    public function define(array $definitions): void
    {
        $this->registered = array_merge($this->registered, $definitions);

        if ($this->applied) {
            $this->apply();
        }
    }

    /**
     * All definitions: registered ones, overridden by config('settings.definitions').
     *
     * @return Collection<string, array<string, mixed>>
     */
    public function definitions(): Collection
    {
        return collect(array_merge($this->registered, config('settings.definitions', [])));
    }

    /**
     * Effective value of a key.
     */
    public function get(string $key): mixed
    {
        return config($key);
    }

    /**
     * Raw stored values, keyed by config key.
     *
     * @return array<string, mixed>
     */
    public function stored(): array
    {
        // Fail open: before migrate, with the database or the cache store down, fall back
        // to config defaults and cache nothing, so the values apply once things are up.
        // Reads go through the query builder: this runs before DatabaseServiceProvider
        // boots, when Eloquent has no connection resolver yet.
        try {
            $cached = $this->cache()->get($this->cacheKey());

            if (is_array($cached)) {
                return $cached;
            }

            $model = new ($this->model());
            $connection = app('db')->connection($model->getConnectionName());

            if (! $connection->getSchemaBuilder()->hasTable($model->getTable())) {
                return [];
            }

            $values = $connection->table($model->getTable())->pluck('value', 'key')
                ->map(fn (?string $value): mixed => $value === null ? null : json_decode($value, true))
                ->all();
        } catch (Throwable) {
            return [];
        }

        try {
            $this->cache()->forever($this->cacheKey(), $values);
        } catch (Throwable) {
            // An unwritable cache only costs a query on the next request.
        }

        return $values;
    }

    /**
     * Whether the key has a stored override.
     */
    public function isOverridden(string $key): bool
    {
        return array_key_exists($key, $this->stored());
    }

    /**
     * The config value of the key before any override.
     */
    public function default(string $key): mixed
    {
        $this->snapshot($key);

        return $this->defaults[$key];
    }

    /**
     * Store an override for a defined key and apply it.
     *
     * @throws InvalidArgumentException when the key has no definition
     */
    public function set(string $key, mixed $value): void
    {
        $this->ensureDefined($key);

        $previousFile = null;

        if ($value instanceof UploadedFile) {
            $previousFile = $this->storedFile($key);
            $value = $this->storeUpload($value);
        }

        $this->model()::query()->updateOrCreate(['key' => $key], ['value' => $value]);

        // Deleted only once the new file and row are in place, so a failed write keeps the old one.
        if ($previousFile !== null && $previousFile !== $value) {
            $this->disk()->delete($previousFile);
        }

        $this->refresh();
    }

    /**
     * Remove the override for a key, restoring its config default.
     */
    public function forget(string $key): void
    {
        $file = $this->storedFile($key);

        $this->model()::query()->where('key', $key)->delete();

        if ($file !== null) {
            $this->disk()->delete($file);
        }

        $this->refresh();
    }

    /**
     * Validation rules per key, for callers that accept input.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->definitions()->map(fn (array $definition): array => $definition['rules'] ?? [])->all();
    }

    /**
     * Write every defined key's effective value into config().
     */
    public function apply(): void
    {
        // config:cache would serialize the overrides as if they were the defaults.
        if (app()->runningConsoleCommand('config:cache', 'optimize')) {
            return;
        }

        $stored = $this->stored();

        foreach ($this->definitions() as $key => $definition) {
            $this->snapshot($key);

            config([$key => array_key_exists($key, $stored)
                ? $this->toConfigValue($key, $definition, $stored[$key])
                : $this->defaults[$key]]);
        }

        $this->applied = true;
    }

    /**
     * Whether apply() has run at least once.
     */
    public function isApplied(): bool
    {
        return $this->applied;
    }

    /**
     * Drop the cache and re-apply after a write.
     */
    protected function refresh(): void
    {
        $this->cache()->forget($this->cacheKey());

        $this->apply();
    }

    /**
     * Store an upload for an image setting and return its disk path.
     *
     * @throws RuntimeException when the file cannot be stored
     */
    protected function storeUpload(UploadedFile $file): string
    {
        $path = $file->store(config('settings.directory', 'settings'), config('settings.disk', 'public'));

        if (! is_string($path)) {
            throw new RuntimeException('The uploaded file could not be stored.');
        }

        return $path;
    }

    /**
     * The stored disk path of an image setting, if any.
     */
    protected function storedFile(string $key): ?string
    {
        $path = $this->stored()[$key] ?? null;

        return ($this->definitions()[$key]['type'] ?? null) === 'image' && is_string($path) ? $path : null;
    }

    /**
     * Image settings store a disk path; config() gets its URL, or the default
     * when the disk cannot build one.
     *
     * @param  array<string, mixed>  $definition
     */
    protected function toConfigValue(string $key, array $definition, mixed $value): mixed
    {
        if (($definition['type'] ?? null) !== 'image' || ! is_string($value)) {
            return $value;
        }

        try {
            return $this->disk()->url($value);
        } catch (Throwable) {
            return $this->defaults[$key];
        }
    }

    protected function disk(): Filesystem
    {
        return app('filesystem')->disk(config('settings.disk', 'public'));
    }

    /**
     * Capture the config value of a key the first time it is seen.
     */
    protected function snapshot(string $key): void
    {
        if (! array_key_exists($key, $this->defaults)) {
            $this->defaults[$key] = config($key);
        }
    }

    protected function ensureDefined(string $key): void
    {
        if (! $this->definitions()->has($key)) {
            throw new InvalidArgumentException("Setting [{$key}] is not defined.");
        }
    }

    /**
     * @return class-string<Model>
     */
    protected function model(): string
    {
        return config('settings.model', Models\Setting::class);
    }

    protected function cache(): CacheRepository
    {
        return app('cache')->store(config('settings.cache.store'));
    }

    protected function cacheKey(): string
    {
        return config('settings.cache.key', 'settings');
    }
}
