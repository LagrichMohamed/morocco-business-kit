<?php

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckTvaDeductionsTool;

function deductionsArguments(array $line = []): array
{
    return [
        'tax_id' => '99900001',
        'year' => 2027,
        'month' => 1,
        'lines' => [[
            'invoice_number' => 'F-2027-014',
            'description' => 'Fournitures de bureau',
            'ht' => '1000.00',
            'tva' => '200.00',
            'rate' => 20,
            'supplier_name' => 'Exemple SARL',
            'supplier_tax_id' => '99900002',
            'supplier_ice' => '999000001000075',
            'payment_method' => 4,
            'paid_on' => '2027-01-20',
            'invoiced_on' => '2027-01-05',
            ...$line,
        ]],
    ];
}

it('finds nothing wrong with a complete line', function () {
    MoroccoBusinessServer::tool(CheckTvaDeductionsTool::class, deductionsArguments())
        ->assertOk()
        ->assertName('check-tva-deductions')
        ->assertExactStructuredContent([
            'errors' => [],
            'warnings' => [],
            'totals' => ['ht' => '1000.00', 'tva' => '200.00', 'ttc' => '1200.00'],
        ]);
});

it('returns errors and warnings with the names the agent used', function () {
    app()->setLocale('en');

    MoroccoBusinessServer::tool(CheckTvaDeductionsTool::class, deductionsArguments([
        'invoice_number' => null,
        'ht' => null,
        'supplier_ice' => '999000001000076',
        'paid_on' => '2027-02-01',
    ]))
        ->assertOk()
        ->assertExactStructuredContent([
            'errors' => [
                ['line' => 1, 'field' => 'invoice_number', 'code' => 'missing_invoice_number', 'message' => 'The invoice number is missing.'],
                ['line' => 1, 'field' => 'ht', 'code' => 'invalid_amount', 'message' => 'The amount must be zero or more, such as 1290.50, with at most 12 digits before the dot and 2 after it.'],
            ],
            'warnings' => [
                ['line' => 1, 'field' => 'supplier_ice', 'code' => 'malformed_ice', 'message' => 'The ICE of the supplier is not well formed. Check it on the invoice.'],
                ['line' => 1, 'field' => 'paid_on', 'code' => 'paid_after_period', 'message' => 'The payment date is after the end of the period.'],
            ],
            'totals' => null,
        ]);
});

it('checks a quarter', function () {
    $arguments = [...deductionsArguments(), 'month' => null, 'quarter' => 5];

    MoroccoBusinessServer::tool(CheckTvaDeductionsTool::class, $arguments)
        ->assertStructuredContentPath('errors.0.field', 'quarter')
        ->assertStructuredContentPath('errors.0.line', null);
});

it('returns an error for input it cannot check', function (array $input, string $message) {
    MoroccoBusinessServer::tool(CheckTvaDeductionsTool::class, [...deductionsArguments(), ...$input])
        ->assertHasErrors([$message]);
})->with([
    'no year' => [['year' => null], 'year'],
    'neither month nor quarter' => [['month' => null], 'month'],
    'month and quarter' => [['quarter' => 1], 'quarter'],
    'no lines' => [['lines' => []], 'lines'],
    'no rate' => [['lines' => deductionsArguments(['rate' => null])['lines']], 'lines.0.rate'],
    'unknown payment method' => [['lines' => deductionsArguments(['payment_method' => 8])['lines']], 'lines.0.payment_method'],
    'day before the month' => [['lines' => deductionsArguments(['paid_on' => '20/01/2027'])['lines']], 'lines.0.paid_on'],
    'amount as a number' => [['lines' => deductionsArguments(['ht' => 1000.5])['lines']], 'lines.0.ht'],
]);

it('tells the agent not to guess, and that it writes no file', function () {
    expect(app(CheckTvaDeductionsTool::class)->description())
        ->toContain('Leave out what you cannot read')
        ->toContain('never guess an amount or a number')
        ->toContain('does not write or send a file');
});
