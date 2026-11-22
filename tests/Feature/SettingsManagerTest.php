<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Rozakkia\Settings\Facades\Settings;
use Rozakkia\Settings\Models\Setting;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.name' => 'Default', 'app.flag' => true]);

    Settings::define([
        'app.name' => ['type' => 'string'],
        'app.flag' => ['type' => 'boolean'],
    ]);
});

it('runs on sqlite', function () {
    expect(config('database.connections.'.config('database.default').'.driver'))->toBe('sqlite');
});

it('overrides config with a stored value', function () {
    Settings::set('app.name', 'Kampus');

    expect(config('app.name'))->toBe('Kampus')
        ->and(Settings::get('app.name'))->toBe('Kampus')
        ->and(Settings::isOverridden('app.name'))->toBeTrue()
        ->and(Settings::default('app.name'))->toBe('Default');
});

it('restores the default on forget', function () {
    Settings::set('app.name', 'Kampus');
    Settings::forget('app.name');

    expect(config('app.name'))->toBe('Default')
        ->and(Settings::isOverridden('app.name'))->toBeFalse()
        ->and(Setting::count())->toBe(0);
});

it('keeps a stored false', function () {
    Settings::set('app.flag', false);

    expect(config('app.flag'))->toBeFalse();
});

it('leaves sibling config keys intact', function () {
    config(['app.other' => 'x']);

    Settings::set('app.name', 'Kampus');

    expect(config('app.other'))->toBe('x');
});

it('rejects an undefined key', function () {
    Settings::set('mail.password', 'x');
})->throws(InvalidArgumentException::class);

it('serves stored values from cache without querying', function () {
    Settings::set('app.name', 'Kampus');
    Settings::stored();

    DB::enableQueryLog();
    Settings::stored();
    Settings::apply();

    expect(DB::getQueryLog())->toBe([]);
});

it('drops the cache on set', function () {
    Settings::stored();
    Setting::create(['key' => 'app.flag', 'value' => false]);

    Settings::set('app.name', 'Baru');

    expect(Settings::stored())->toBe(['app.flag' => false, 'app.name' => 'Baru']);
});

it('lets app config definitions win over define()', function () {
    config(['settings.definitions' => ['app.name' => ['type' => 'text']]]);

    expect(Settings::definitions()['app.name']['type'])->toBe('text');
});

it('returns validation rules per key', function () {
    Settings::define(['app.name' => ['type' => 'string', 'rules' => ['required']]]);

    expect(Settings::rules())->toBe(['app.name' => ['required'], 'app.flag' => []]);
});
