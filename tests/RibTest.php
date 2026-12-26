<?php

use LagrichMohamed\MoroccoBusinessKit\Bank;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidRib;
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

it('rejects badly formed RIB numbers', function (mixed $input) {
    expect(Rib::tryFrom($input))->toBeNull()
        ->and(fn () => Rib::from($input))->toThrow(InvalidRib::class);
})->with([
    'wrong key' => '007780000123456789012397',
    '23 digits' => '00778000012345678901239',
    '25 digits' => '0077800001234567890123960',
    'a letter' => '00778000012345678901239A',
    'empty string' => '',
    'null' => [null],
    'integer' => 7780000123456789,
]);

it('detects every single-digit typo', function () {
    $rib = '007780000123456789012396';
    $typos = [];

    foreach (str_split($rib) as $position => $digit) {
        foreach (array_diff(range(0, 9), [(int) $digit]) as $wrongDigit) {
            $typos[] = substr_replace($rib, (string) $wrongDigit, $position, 1);
        }
    }

    expect($typos)->toHaveCount(216)
        ->and(array_filter($typos, fn (string $typo) => Rib::tryFrom($typo) !== null))->toBeEmpty();
});

it('detects every swap of two different neighbouring digits', function () {
    $rib = '007780000123456789012396';
    $swaps = [];

    foreach (range(0, 22) as $position) {
        $swapped = substr_replace($rib, strrev(substr($rib, $position, 2)), $position, 2);

        if ($swapped !== $rib) {
            $swaps[] = $swapped;
        }
    }

    expect($swaps)->not->toBeEmpty()
        ->and(array_filter($swaps, fn (string $swap) => Rib::tryFrom($swap) !== null))->toBeEmpty();
});

it('finds the bank', function (string $rib, ?Bank $bank) {
    expect(Rib::from($rib)->bank())->toBe($bank);
})->with([
    ['007780000123456789012396', Bank::AttijariwafaBank],
    ['011780000123456789012386', Bank::BankOfAfrica],
    ['230780000123456789012372', Bank::CihBank],
    ['350780000123456789012363', Bank::AlBaridBank],
    'unknown code' => ['999780000123456789012341', null],
]);

it('converts to an IBAN', function () {
    expect(Rib::from('007 780 0001234567890123 96')->iban())->toBe('MA64007780000123456789012396');
});

it('produces an IBAN that passes the ISO 13616 check', function (string $rib) {
    $iban = Rib::from($rib)->iban();
    $rearranged = substr($iban, 4).'2210'.substr($iban, 2, 2);

    $remainder = array_reduce(
        str_split($rearranged),
        fn (int $carry, string $digit) => ($carry * 10 + (int) $digit) % 97,
        0,
    );

    expect($remainder)->toBe(1);
})->with('well-formed RIB numbers');

it('formats for display', function () {
    expect(Rib::from('007780000123456789012396')->formatted())->toBe('007 780 0001234567890123 96');
});

it('accepts tabs and Unicode spaces from copied text', function (string $input) {
    expect((string) Rib::from($input))->toBe('007780000123456789012396');
})->with([
    'tab' => "007\t780\t0001234567890123\t96",
    'no-break space' => "007\u{00A0}780\u{00A0}0001234567890123\u{00A0}96",
    'narrow no-break space' => "007\u{202F}780\u{202F}0001234567890123\u{202F}96",
    'mixed separators' => "\u{00A0}007.780-0001234567890123\t96\u{202F}",
]);

it('rejects a trailing newline and invalid UTF-8', function (string $input) {
    expect(Rib::tryFrom($input))->toBeNull();
})->with([
    'trailing newline' => "007780000123456789012396\n",
    'trailing newline after a no-break space' => "007780000123456789012396\u{00A0}\n",
    'invalid UTF-8' => "007780000123456789012396\xFF",
]);

it('makes fake numbers for tests', function () {
    $ribs = array_map(fn () => (string) Rib::fake(), range(1, 200));

    foreach ($ribs as $rib) {
        expect((string) Rib::tryFrom($rib))->toBe($rib)
            ->and(substr($rib, 3, 3))->toBe('999')
            ->and(Rib::from($rib)->bank())->not->toBeNull();
    }

    expect(array_unique($ribs))->toHaveCount(200);
});

it('makes a fake number for a chosen bank', function () {
    expect(Rib::fake(Bank::CihBank)->bank())->toBe(Bank::CihBank);
});
