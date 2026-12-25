<?php

use LagrichMohamed\MoroccoBusinessKit\Rib;

dataset('well-formed RIB numbers', [
    'Attijariwafa bank' => '007780000123456789012396',
    'Bank of Africa' => '011780000123456789012386',
    'CIH Bank' => '230780000123456789012372',
    'Al Barid Bank' => '350780000123456789012363',
    'unknown bank code' => '999780000123456789012341',
]);

it('parses well-formed RIB numbers', function (string $rib) {
    expect((string) Rib::from($rib))->toBe($rib)
        ->and((string) Rib::tryFrom($rib))->toBe($rib);
})->with('well-formed RIB numbers');

it('accepts spaces, dots and hyphens', function (string $input) {
    expect((string) Rib::from($input))->toBe('007780000123456789012396');
})->with([
    '007 780 0001234567890123 96',
    '007.780.0001234567890123.96',
    '007-780-0001234567890123-96',
]);
