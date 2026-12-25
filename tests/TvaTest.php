<?php

use LagrichMohamed\MoroccoBusinessKit\Tva;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

it('has the two rates in force since 1 January 2026', function () {
    expect(TvaRate::Standard->value)->toBe(20)
        ->and(TvaRate::Reduced->value)->toBe(10)
        ->and(TvaRate::cases())->toHaveCount(2);
});

it('calculates from HT', function (string $amount, TvaRate $rate, string $ht, string $tva, string $ttc) {
    $result = Tva::fromHt($amount, $rate);

    expect([$result->ht, $result->tva, $result->ttc])->toBe([$ht, $tva, $ttc]);
})->with([
    ['1000', TvaRate::Standard, '1000.00', '200.00', '1200.00'],
    ['1000.00', TvaRate::Standard, '1000.00', '200.00', '1200.00'],
    ['1000.5', TvaRate::Reduced, '1000.50', '100.05', '1100.55'],
    ['0', TvaRate::Standard, '0.00', '0.00', '0.00'],
]);

it('calculates from TTC', function (string $amount, TvaRate $rate, string $ht, string $tva, string $ttc) {
    $result = Tva::fromTtc($amount, $rate);

    expect([$result->ht, $result->tva, $result->ttc])->toBe([$ht, $tva, $ttc]);
})->with([
    ['1200.00', TvaRate::Standard, '1000.00', '200.00', '1200.00'],
    ['100', TvaRate::Standard, '83.33', '16.67', '100.00'],
    ['99.99', TvaRate::Reduced, '90.90', '9.09', '99.99'],
]);

it('rounds half up to the centime from HT', function (string $amount, TvaRate $rate, string $tva, string $ttc) {
    $result = Tva::fromHt($amount, $rate);

    expect([$result->ht, $result->tva, $result->ttc])->toBe([$amount, $tva, $ttc]);
})->with([
    ['99.99', TvaRate::Standard, '20.00', '119.99'],
    ['33.33', TvaRate::Reduced, '3.33', '36.66'],
    ['0.05', TvaRate::Reduced, '0.01', '0.06'],
    ['0.02', TvaRate::Standard, '0.00', '0.02'],
]);

it('rounds half up to the centime from TTC', function () {
    $result = Tva::fromTtc('200.00', TvaRate::Standard);

    expect([$result->ht, $result->tva, $result->ttc])->toBe(['166.67', '33.33', '200.00']);
});
