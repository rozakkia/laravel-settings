<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Rozakkia\Settings\Facades\Settings;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    config(['app.logo' => null]);
    Settings::define(['app.logo' => ['type' => 'image']]);
});

it('stores an upload and exposes its url in config', function () {
    Settings::set('app.logo', UploadedFile::fake()->image('logo.png'));

    $path = Settings::stored()['app.logo'];

    Storage::disk('public')->assertExists($path);
    expect($path)->toStartWith('settings/')
        ->and(config('app.logo'))->toBe(Storage::disk('public')->url($path));
});

it('deletes the previous file on replace', function () {
    Settings::set('app.logo', UploadedFile::fake()->image('a.png'));
    $old = Settings::stored()['app.logo'];

    Settings::set('app.logo', UploadedFile::fake()->image('b.png'));

    Storage::disk('public')->assertMissing($old);
    Storage::disk('public')->assertExists(Settings::stored()['app.logo']);
});

it('deletes the file on forget', function () {
    Settings::set('app.logo', UploadedFile::fake()->image('a.png'));
    $path = Settings::stored()['app.logo'];

    Settings::forget('app.logo');

    Storage::disk('public')->assertMissing($path);
    expect(config('app.logo'))->toBeNull();
});

it('keeps the previous file when storing the new one fails', function () {
    Settings::set('app.logo', UploadedFile::fake()->image('a.png'));
    $old = Settings::stored()['app.logo'];

    $failing = new class(UploadedFile::fake()->image('b.png')->getPathname(), 'b.png') extends UploadedFile
    {
        public function store($path = '', $options = [])
        {
            return false;
        }
    };

    expect(fn () => Settings::set('app.logo', $failing))->toThrow(RuntimeException::class);

    Storage::disk('public')->assertExists($old);
    expect(Settings::stored()['app.logo'])->toBe($old);
});
