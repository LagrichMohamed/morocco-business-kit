<?php

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaRate;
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

it('rejects invalid amounts', function (string $amount) {
    expect(fn () => Tva::fromHt($amount, TvaRate::Standard))->toThrow(InvalidTvaAmount::class)
        ->and(fn () => Tva::fromTtc($amount, TvaRate::Standard))->toThrow(InvalidTvaAmount::class);
})->with([
    'negative' => '-1.00',
    'three decimals' => '1.005',
    'comma' => '1250,50',
    'thousands separator' => '1 250.50',
    'exponent' => '1e3',
    'no decimals after the dot' => '1.',
    'trailing newline' => "1.00\n",
    'empty string' => '',
    'text' => 'abc',
    'too large for whole centimes' => '99999999999999',
]);

it('stays exact for the largest accepted amount', function () {
    $result = Tva::fromHt('9999999999999.99', TvaRate::Standard);

    expect([$result->tva, $result->ttc])->toBe(['2000000000000.00', '11999999999999.99']);
});

it('calculates from HT at any whole rate', function (string $amount, int $rate, string $ht, string $tva, string $ttc) {
    $result = Tva::fromHt($amount, $rate);

    expect([$result->ht, $result->tva, $result->ttc])->toBe([$ht, $tva, $ttc]);
})->with([
    ['1000', 14, '1000.00', '140.00', '1140.00'],
    ['1000', 7, '1000.00', '70.00', '1070.00'],
    ['99.99', 14, '99.99', '14.00', '113.99'],
    ['99.99', 16, '99.99', '16.00', '115.99'],
    ['100', 0, '100.00', '0.00', '100.00'],
    ['100', 100, '100.00', '100.00', '200.00'],
]);

it('calculates from TTC at any whole rate', function (string $amount, int $rate, string $ht, string $tva, string $ttc) {
    $result = Tva::fromTtc($amount, $rate);

    expect([$result->ht, $result->tva, $result->ttc])->toBe([$ht, $tva, $ttc]);
})->with([
    ['114', 14, '100.00', '14.00', '114.00'],
    ['100', 0, '100.00', '0.00', '100.00'],
    ['200', 100, '100.00', '100.00', '200.00'],
]);

it('rejects rates outside 0 to 100', function (int $rate) {
    expect(fn () => Tva::fromHt('100', $rate))->toThrow(InvalidTvaRate::class)
        ->and(fn () => Tva::fromTtc('100', $rate))->toThrow(InvalidTvaRate::class);
})->with([-100, -1, 101]);
