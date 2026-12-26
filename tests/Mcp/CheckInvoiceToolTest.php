<?php

use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;
use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckInvoiceTool;

function invoiceArguments(): array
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
        'lines' => [['description' => 'Création de site', 'quantity' => '1', 'price' => '1000.00']],
        'tva' => '200.00',
        'payment' => 'Virement, référence 001',
    ];
}

it('finds nothing missing in a complete invoice', function () {
    MoroccoBusinessServer::tool(CheckInvoiceTool::class, invoiceArguments())
        ->assertOk()
        ->assertName('check-invoice')
        ->assertExactStructuredContent(['complete' => true, 'missing' => [], 'malformed' => []]);
});

it('returns the missing and badly formed items with their label and article', function () {
    app()->setLocale('fr');

    MoroccoBusinessServer::tool(CheckInvoiceTool::class, [
        ...invoiceArguments(),
        'seller_tax_id' => null,
        'client_ice' => '999000001000076',
    ])
        ->assertOk()
        ->assertExactStructuredContent([
            'complete' => false,
            'missing' => [[
                'item' => 'seller_tax_id',
                'label' => 'Identifiant fiscal (IF) du vendeur',
                'article' => 'CGI, art. 145-III-2°',
            ]],
            'malformed' => [[
                'item' => 'client_ice',
                'label' => 'ICE du client',
                'article' => 'CGI, art. 145-III-4°',
            ]],
        ]);
});

it('does not call an invoice with a badly formed ICE complete', function () {
    MoroccoBusinessServer::tool(CheckInvoiceTool::class, [...invoiceArguments(), 'client_ice' => '999000001000076'])
        ->assertStructuredContentPath('complete', false)
        ->assertStructuredContentPath('missing', [])
        ->assertStructuredContentPath('malformed.0.item', 'client_ice');
});

it('applies the conditions', function () {
    $invoice = [
        ...invoiceArguments(),
        'client_ice' => null,
        'seller_trade_register' => null,
        'tva' => null,
        'exemption' => 'Exonérée, art. 91 du CGI',
    ];

    MoroccoBusinessServer::tool(CheckInvoiceTool::class, $invoice)
        ->assertStructuredContentPath('missing.0.item', 'seller_trade_register')
        ->assertStructuredContentPath('missing.1.item', 'client_ice')
        ->assertStructuredContentPath('missing.2.item', 'tva')
        ->assertStructuredContentCount(3, 'missing');

    MoroccoBusinessServer::tool(CheckInvoiceTool::class, [
        ...$invoice,
        'client_is_business' => false,
        'tva_exempt' => true,
        'seller_in_trade_register' => false,
    ])->assertExactStructuredContent(['complete' => true, 'missing' => [], 'malformed' => []]);
});

it('returns an error for invalid input', function (array $input, string $message) {
    MoroccoBusinessServer::tool(CheckInvoiceTool::class, [...invoiceArguments(), ...$input])
        ->assertHasErrors([$message]);
})->with([
    'unknown item' => [['seler_ice' => '999000001000075'], '"seler_ice" is not an invoice item.'],
    'condition as text' => [['tva_exempt' => 'maybe'], 'tva exempt'],
]);

it('describes every item to the agent', function () {
    $schema = app(CheckInvoiceTool::class)->toArray()['inputSchema'];

    expect(array_keys($schema['properties']))->toBe([
        ...array_column(InvoiceItem::cases(), 'value'),
        'client_is_business',
        'tva_exempt',
        'seller_in_trade_register',
    ])
        ->and($schema)->not->toHaveKey('required')
        ->and($schema['properties']['lines']['items']['properties'])->toHaveKeys(['description', 'quantity', 'price']);
});

it('explains its limits to the agent', function () {
    expect(app(CheckInvoiceTool::class)->description())
        ->toContain('does not prove that the invoice is compliant')
        ->toContain('Leave out what you cannot read')
        ->toContain('auto-entrepreneurs')
        ->toContain('contribution professionnelle unique');
});
