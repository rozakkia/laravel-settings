<?php

use Rozakkia\Settings\Tests\Fixtures\BootProbeServiceProvider;

it('applies stored values before other providers boot', function () {
    expect(BootProbeServiceProvider::$seen)->toBe('Kampus')
        ->and(config('app.name'))->toBe('Kampus');
});
