<?php

use LagrichMohamed\MoroccoBusinessKit\TvaRate;

it('has the two rates in force since 1 January 2026', function () {
    expect(TvaRate::Standard->value)->toBe(20)
        ->and(TvaRate::Reduced->value)->toBe(10)
        ->and(TvaRate::cases())->toHaveCount(2);
});
