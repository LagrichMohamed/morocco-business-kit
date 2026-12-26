<?php

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidInvoiceLine;
use LagrichMohamed\MoroccoBusinessKit\InvoiceCheck;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;
use LagrichMohamed\MoroccoBusinessKit\InvoiceTotals;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

function invoiceLines(): array
{
    return [
        ['description' => 'Conseil', 'quantity' => '3', 'price' => '333.33', 'rate' => TvaRate::Standard],
        ['description' => 'Transport', 'quantity' => '1.5', 'price' => '99.99', 'rate' => TvaRate::Reduced],
        ['description' => 'Livres', 'quantity' => '2', 'price' => '50.00', 'rate' => 0],
    ];
}

it('totals an invoice with several rates', function () {
    $totals = InvoiceTotals::for(invoiceLines());

    expect([$totals->ht, $totals->tva, $totals->ttc])->toBe(['1249.98', '215.00', '1464.98'])
        ->and($totals->lines)->toBe(['999.99', '149.99', '100.00'])
        ->and($totals->rates)->toBe([
            ['rate' => 20, 'ht' => '999.99', 'tva' => '200.00'],
            ['rate' => 10, 'ht' => '149.99', 'tva' => '15.00'],
            ['rate' => 0, 'ht' => '100.00', 'tva' => '0.00'],
        ]);
});

it('lists the highest rate first, whatever the order of the lines', function () {
    $totals = InvoiceTotals::for(array_reverse(invoiceLines()));

    expect(array_column($totals->rates, 'rate'))->toBe([20, 10, 0])
        ->and($totals->lines)->toBe(['100.00', '149.99', '999.99']);
});

it('calculates TVA once per rate, not once per line', function () {
    $totals = InvoiceTotals::for([
        ['quantity' => 1, 'price' => '0.02', 'rate' => TvaRate::Standard],
        ['quantity' => 1, 'price' => '0.02', 'rate' => 20],
        ['quantity' => 1, 'price' => '0.02', 'rate' => 20],
    ]);

    expect($totals->tva)->toBe('0.01')
        ->and($totals->rates)->toBe([['rate' => 20, 'ht' => '0.06', 'tva' => '0.01']]);
});

it('rounds each line half up to the centime', function (int|string $quantity, string $price, string $total) {
    expect(InvoiceTotals::for([['quantity' => $quantity, 'price' => $price, 'rate' => 0]])->ht)->toBe($total);
})->with([
    'half' => ['0.5', '0.01', '0.01'],
    'below half' => ['0.499', '0.01', '0.00'],
    'three decimals' => ['1.005', '10.00', '10.05'],
    'one decimal' => ['2.5', '3', '7.50'],
    'integer' => [12, '9.99', '119.88'],
    'zero' => [0, '9.99', '0.00'],
    'free' => ['3', '0', '0.00'],
]);

it('totals an invoice without lines to zero', function () {
    $totals = InvoiceTotals::for([]);

    expect([$totals->ht, $totals->tva, $totals->ttc, $totals->lines, $totals->rates])
        ->toBe(['0.00', '0.00', '0.00', [], []]);
});

it('names the line and the key that is missing', function (string $key, mixed $blank) {
    $lines = invoiceLines();
    $lines[1][$key] = $blank;

    expect(fn () => InvoiceTotals::for($lines))
        ->toThrow(InvalidInvoiceLine::class, "Line 2 has no \"{$key}\".");
})->with(['quantity', 'price', 'rate'])->with(['null' => [null], 'empty string' => '', 'spaces' => ' ']);

it('names the line and the key that is not valid', function (string $key, mixed $value) {
    $lines = invoiceLines();
    $lines[2][$key] = $value;

    expect(fn () => InvoiceTotals::for($lines))
        ->toThrow(InvalidInvoiceLine::class, "Line 3 has an invalid \"{$key}\".");
})->with([
    'negative quantity' => ['quantity', '-1'],
    'negative integer quantity' => ['quantity', -1],
    'quantity with four decimals' => ['quantity', '1.0001'],
    'quantity as a float' => ['quantity', 1.5],
    'quantity with a comma' => ['quantity', '1,5'],
    'negative price' => ['price', '-1.00'],
    'price with three decimals' => ['price', '1.005'],
    'price as a float' => ['price', 1.5],
    'rate above 100' => ['rate', 101],
    'negative rate' => ['rate', -1],
    'rate as text' => ['rate', '20'],
    'rate as a float' => ['rate', 20.0],
]);

it('says that a line is not an array', function () {
    expect(fn () => InvoiceTotals::for(['Conseil']))->toThrow(InvalidInvoiceLine::class, 'Line 1 has no "quantity".');
});

it('throws when the result is too large to be exact', function () {
    $line = ['quantity' => '999999999999', 'price' => '999999999999.99', 'rate' => 20];

    expect(fn () => InvoiceTotals::for([$line]))->toThrow(InvalidAmount::class, 'too large');
});

it('takes the same lines as the invoice check', function () {
    $check = InvoiceCheck::for(['lines' => invoiceLines()]);

    expect($check->missing())->not->toContain(InvoiceItem::Lines);
});
