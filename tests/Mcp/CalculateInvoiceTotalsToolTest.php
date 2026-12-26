<?php

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateInvoiceTotalsTool;

it('totals the lines of an invoice', function () {
    MoroccoBusinessServer::tool(CalculateInvoiceTotalsTool::class, ['lines' => [
        ['description' => 'Conseil', 'quantity' => '3', 'price' => '333.33', 'rate' => 20],
        ['description' => 'Transport', 'quantity' => '1.5', 'price' => '99.99', 'rate' => 10],
        ['quantity' => 2, 'price' => '50.00', 'rate' => 0],
    ]])
        ->assertOk()
        ->assertName('calculate-invoice-totals')
        ->assertExactStructuredContent([
            'ht' => '1249.98',
            'tva' => '215.00',
            'ttc' => '1464.98',
            'lines' => ['999.99', '149.99', '100.00'],
            'rates' => [
                ['rate' => 20, 'ht' => '999.99', 'tva' => '200.00'],
                ['rate' => 10, 'ht' => '149.99', 'tva' => '15.00'],
                ['rate' => 0, 'ht' => '100.00', 'tva' => '0.00'],
            ],
        ]);
});

it('returns an error for invalid input', function (array $input, string $message) {
    MoroccoBusinessServer::tool(CalculateInvoiceTotalsTool::class, $input)->assertHasErrors([$message]);
})->with([
    'no lines' => [[], 'lines'],
    'line without a rate' => [['lines' => [['quantity' => '1', 'price' => '10.00']]], 'Line 1 has no "rate".'],
    'price as a number' => [['lines' => [['quantity' => '1', 'price' => 10.5, 'rate' => 20]]], 'Line 1 has an invalid "price".'],
    'too large' => [['lines' => [['quantity' => '999999999999', 'price' => '999999999999.99', 'rate' => 20]]], 'too large'],
]);
