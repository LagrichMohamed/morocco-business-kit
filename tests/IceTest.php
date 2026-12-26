<?php

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidIce;
use LagrichMohamed\MoroccoBusinessKit\Ice;

dataset('well-formed ICE numbers', [
    'head office' => '999000001000075',
    'branch 0001' => '999000001000172',
    'another company' => '999000002000048',
    'leading zero' => '012345678000016',
    'key 97' => '999000090000097',
]);

it('parses well-formed ICE numbers', function (string $ice) {
    expect((string) Ice::from($ice))->toBe($ice)
        ->and((string) Ice::tryFrom($ice))->toBe($ice);
})->with('well-formed ICE numbers');

it('rejects values that are not 15 digits', function (mixed $input) {
    expect(Ice::tryFrom($input))->toBeNull()
        ->and(fn () => Ice::from($input))->toThrow(InvalidIce::class);
})->with([
    '14 digits' => '99900000100007',
    '16 digits' => '9990000010000750',
    'a letter' => '99900000100007A',
    'a trailing newline' => "999000001000075\n",
    'Arabic-Indic digits' => '٩٩٩٠٠٠٠٠١٠٠٠٠٧٥',
    'empty string' => '',
    'null' => [null],
    'integer' => 999000001000075,
]);

it('rejects a wrong key', function () {
    expect(Ice::tryFrom('999000001000076'))->toBeNull();
});

it('rejects key 00 when the key should be 97', function () {
    expect(Ice::tryFrom('999000090000000'))->toBeNull();
});

it('rejects an empty company part', function () {
    expect(Ice::tryFrom('000000000000097'))->toBeNull();
});

it('accepts spaces, dots and hyphens', function (string $input) {
    expect((string) Ice::from($input))->toBe('999000001000075');
})->with([
    '999 000 001 0000 75',
    '999.000.001.0000.75',
    '999000001-0000-75',
    ' 999000001000075 ',
]);

it('accepts tabs and Unicode spaces from copied text', function (string $input) {
    expect((string) Ice::from($input))->toBe('999000001000075');
})->with([
    'tab' => "999000001\t0000\t75",
    'no-break space' => "999\u{00A0}000\u{00A0}001\u{00A0}0000\u{00A0}75",
    'narrow no-break space' => "999\u{202F}000\u{202F}001\u{202F}0000\u{202F}75",
    'mixed separators' => "\u{00A0}999.000-001\t0000\u{202F}75 ",
]);

it('rejects invalid UTF-8', function () {
    expect(Ice::tryFrom("999000001000075\xFF"))->toBeNull();
});

it('makes fake numbers for tests', function () {
    $ices = array_map(fn () => (string) Ice::fake(), range(1, 200));

    foreach ($ices as $ice) {
        expect($ice)->toStartWith('999')
            ->and((string) Ice::tryFrom($ice))->toBe($ice);
    }

    expect(count(array_unique($ices)))->toBeGreaterThan(190);
});
