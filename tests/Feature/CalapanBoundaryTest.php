<?php

use App\Support\CalapanBoundary;

test('it allows land within Calapan City', function () {
    expect(CalapanBoundary::isWithinAllowedLand(13.411, 121.18))->toBeTrue();
});

test('it rejects water and locations outside Calapan City', function () {
    expect(CalapanBoundary::isWithinAllowedLand(13.41, 121.25))->toBeFalse();
    expect(CalapanBoundary::isWithinAllowedLand(13.55, 121.18))->toBeFalse();
});
