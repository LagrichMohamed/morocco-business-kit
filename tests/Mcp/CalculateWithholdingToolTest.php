<?php

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateWithholdingTool;

function withholdingArguments(): array
{
    return [
        'lines' => [['quantity' => '1', 'price' => '10000.00', 'rate' => 20]],
        'income_tax' => 'company',
        'tva' => 'with_certificate',
    ];
}

it('calculates the amounts withheld and the net to pay', function () {
    MoroccoBusinessServer::tool(CalculateWithholdingTool::class, withholdingArguments())
        ->assertOk()
        ->assertName('calculate-withholding')
        ->assertExactStructuredContent([
            'ht' => '10000.00',
            'tva' => '2000.00',
            'ttc' => '12000.00',
            'income_tax_withheld' => '500.00',
            'income_tax_article' => 'CGI, art. 19-IV-A',
            'tva_withheld' => '1500.00',
            'tva_article' => 'CGI, art. 117-V',
            'net_to_pay' => '10000.00',
        ]);
});

it('withholds nothing when the user says so', function () {
    MoroccoBusinessServer::tool(CalculateWithholdingTool::class, [
        ...withholdingArguments(),
        'income_tax' => 'none',
        'tva' => 'none',
    ])
        ->assertOk()
        ->assertStructuredContentPath('income_tax_withheld', '0.00')
        ->assertStructuredContentPath('income_tax_article', null)
        ->assertStructuredContentPath('tva_withheld', '0.00')
        ->assertStructuredContentPath('tva_article', null)
        ->assertStructuredContentPath('net_to_pay', '12000.00');
});

it('returns an error for invalid input', function (array $input, string $message) {
    MoroccoBusinessServer::tool(CalculateWithholdingTool::class, [...withholdingArguments(), ...$input])
        ->assertHasErrors([$message]);
})->with([
    'income tax not chosen' => [['income_tax' => null], 'income tax'],
    'TVA not chosen' => [['tva' => null], 'tva'],
    'unknown case' => [['income_tax' => 'maybe'], 'income tax'],
    'invalid line' => [['lines' => [['quantity' => '1', 'price' => '10000.00']]], 'Line 1 has no "rate".'],
]);

it('tells the agent to ask the user', function () {
    expect(app(CalculateWithholdingTool::class)->description())
        ->toContain('Ask the user which cases apply')
        ->toContain('Never decide');
});
