<?php

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\Support\Centimes;

it('reads and writes an amount', function (string $amount, int $centimes, string $written) {
    expect(Centimes::parse($amount))->toBe($centimes)
        ->and(Centimes::format($centimes))->toBe($written);
})->with([
    ['0', 0, '0.00'],
    ['0.05', 5, '0.05'],
    ['1.5', 150, '1.50'],
    ['007', 700, '7.00'],
    ['1250.50', 125050, '1250.50'],
    ['999999999999.99', 99999999999999, '999999999999.99'],
]);

it('rejects anything else', function (string $amount) {
    expect(fn () => Centimes::parse($amount))->toThrow(InvalidAmount::class);
})->with([
    'negative' => '-1.00',
    'three decimals' => '1.005',
    'comma' => '1250,50',
    'thousands separator' => '1 250.50',
    'exponent' => '1e3',
    'no digits before the dot' => '.50',
    'no decimals after the dot' => '1.',
    'trailing newline' => "1.00\n",
    'empty string' => '',
    'text' => 'abc',
    'Arabic-Indic digits' => '١٢',
    '13 digits before the dot' => '1000000000000',
]);

it('takes a fraction and rounds half up', function (int $centimes, int $numerator, int $denominator, int $result) {
    expect(Centimes::fraction($centimes, $numerator, $denominator))->toBe($result);
})->with([
    'exact' => [1000, 20, 100, 200],
    'below half' => [102, 20, 100, 20],
    'half' => [5, 10, 100, 1],
    'above half' => [103, 20, 100, 21],
    'half of an odd denominator is never reached' => [10, 1, 21, 0],
    'zero' => [0, 20, 100, 0],
    'nothing of it' => [1000, 0, 100, 0],
]);

it('throws instead of returning a wrong result when a number is too large', function (Closure $calculation) {
    expect($calculation)->toThrow(InvalidAmount::class);
})->with([
    'fraction' => [fn () => Centimes::fraction(PHP_INT_MAX, 2, 100)],
    'sum' => [fn () => Centimes::sum([PHP_INT_MAX, 1])],
]);

it('stays exact up to the largest integer', function () {
    expect(Centimes::fraction(PHP_INT_MAX, 1, 1))->toBe(PHP_INT_MAX)
        ->and(Centimes::sum([PHP_INT_MAX - 1, 1]))->toBe(PHP_INT_MAX)
        ->and(Centimes::sum([]))->toBe(0);
});
