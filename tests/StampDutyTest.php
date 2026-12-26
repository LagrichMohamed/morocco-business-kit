<?php

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\StampDuty;

it('calculates the duty on a cash payment, rounded half up', function (string $amount, string $duty) {
    expect(StampDuty::forCash($amount))->toBe($duty);
})->with([
    ['12000.00', '30.00'],
    ['50000.00', '125.00'],
    ['1464.98', '3.66'],
    ['2.00', '0.01'],
    ['1.99', '0.00'],
    ['0', '0.00'],
]);

it('rejects an invalid amount', function () {
    expect(fn () => StampDuty::forCash('-1.00'))->toThrow(InvalidAmount::class);
});

it('knows its rate and article', function () {
    expect(StampDuty::Rate)->toBe('0.25')
        ->and(StampDuty::Article)->toBe('CGI, art. 252-I-B');
});
