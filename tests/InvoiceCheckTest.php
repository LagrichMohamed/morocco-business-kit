<?php

use LagrichMohamed\MoroccoBusinessKit\InvoiceCheck;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;

function completeInvoice(): array
{
    return [
        'number' => 'F-2027-001',
        'date' => '2027-01-05',
        'seller_name' => 'Exemple SARL',
        'seller_ice' => '999000001000075',
        'seller_tax_id' => '12345678',
        'seller_professional_tax' => '87654321',
        'seller_trade_register' => 'Casablanca 123456',
        'client_name' => 'Client Exemple SARL',
        'client_address' => '1 rue de l’Exemple, Rabat',
        'client_ice' => '999000002000048',
        'lines' => [
            ['description' => 'Création de site', 'quantity' => 1, 'price' => '1000.00'],
        ],
        'tva' => '200.00',
        'payment' => 'Virement, référence 001',
    ];
}

it('finds nothing missing in a complete invoice', function () {
    $check = InvoiceCheck::for(completeInvoice());

    expect($check->isComplete())->toBeTrue()
        ->and($check->missing())->toBe([]);
});

it('finds each missing item', function (string $key) {
    $invoice = completeInvoice();
    unset($invoice[$key]);

    $check = InvoiceCheck::for($invoice);

    expect($check->isComplete())->toBeFalse()
        ->and($check->missing())->toBe([InvoiceItem::from($key)]);
})->with(array_keys(completeInvoice()));

it('lists every missing item of an empty invoice in order', function () {
    expect(InvoiceCheck::for([])->missing())->toBe(
        array_map(InvoiceItem::from(...), array_keys(completeInvoice())),
    );
});

it('treats blank values as missing', function (mixed $blank) {
    $check = InvoiceCheck::for([...completeInvoice(), 'client_address' => $blank]);

    expect($check->missing())->toBe([InvoiceItem::ClientAddress]);
})->with([
    'null' => [null],
    'empty string' => '',
    'spaces' => '  ',
    'no-break space' => "\u{00A0}",
    'empty array' => [[]],
]);

it('counts zero as present', function (mixed $zero) {
    expect(InvoiceCheck::for([...completeInvoice(), 'tva' => $zero])->isComplete())->toBeTrue();
})->with([0, '0', '0.00']);
