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

it('asks for the client’s ICE only when the client is a business', function () {
    $invoice = [...completeInvoice(), 'client_ice' => null];

    expect(InvoiceCheck::for($invoice, clientIsBusiness: true)->missing())->toBe([InvoiceItem::ClientIce])
        ->and(InvoiceCheck::for($invoice, clientIsBusiness: false)->missing())->toBe([]);
});

it('asks for the trade register only when the seller is in it', function () {
    $invoice = [...completeInvoice(), 'seller_trade_register' => null];

    expect(InvoiceCheck::for($invoice, sellerInTradeRegister: true)->missing())->toBe([InvoiceItem::SellerTradeRegister])
        ->and(InvoiceCheck::for($invoice, sellerInTradeRegister: false)->missing())->toBe([]);
});

it('asks for the TVA amount, or for the exemption when the sale is exempt', function () {
    $invoice = [...completeInvoice(), 'tva' => null];
    $exemptInvoice = [...$invoice, 'exemption' => 'Exonérée, art. 91 du CGI'];

    expect(InvoiceCheck::for($invoice, tvaExempt: false)->missing())->toBe([InvoiceItem::Tva])
        ->and(InvoiceCheck::for($invoice, tvaExempt: true)->missing())->toBe([InvoiceItem::Exemption])
        ->and(InvoiceCheck::for($exemptInvoice, tvaExempt: true)->missing())->toBe([]);
});

it('needs a description, a quantity and a price on every line', function (mixed $lines) {
    expect(InvoiceCheck::for([...completeInvoice(), 'lines' => $lines])->missing())->toBe([InvoiceItem::Lines]);
})->with([
    'no lines' => [[]],
    'text instead of lines' => 'Création de site, 1000.00',
    'text instead of a line' => [['Création de site, 1000.00']],
    'no description' => [[['quantity' => 1, 'price' => '1000.00']]],
    'no quantity' => [[['description' => 'Création de site', 'price' => '1000.00']]],
    'no price' => [[['description' => 'Création de site', 'quantity' => 1]]],
    'blank price' => [[['description' => 'Création de site', 'quantity' => 1, 'price' => ' ']]],
    'second line without a price' => [[
        ['description' => 'Création de site', 'quantity' => 1, 'price' => '1000.00'],
        ['description' => 'Hébergement', 'quantity' => 1],
    ]],
]);

it('counts a quantity or price of zero as present', function (mixed $zero) {
    $lines = [['description' => 'Échantillon', 'quantity' => $zero, 'price' => $zero]];

    expect(InvoiceCheck::for([...completeInvoice(), 'lines' => $lines])->isComplete())->toBeTrue();
})->with([0, '0', '0.00', 0.0]);
