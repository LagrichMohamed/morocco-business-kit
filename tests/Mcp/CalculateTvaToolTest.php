<?php

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CalculateTvaTool;

it('calculates TVA', function (array $input, array $amounts) {
    MoroccoBusinessServer::tool(CalculateTvaTool::class, $input)
        ->assertOk()
        ->assertName('calculate-tva')
        ->assertExactStructuredContent($amounts);
})->with([
    'from HT' => [
        ['amount' => '99.99', 'from' => 'ht', 'rate' => 20],
        ['ht' => '99.99', 'tva' => '20.00', 'ttc' => '119.99'],
    ],
    'from TTC' => [
        ['amount' => '99.99', 'from' => 'ttc', 'rate' => 10],
        ['ht' => '90.90', 'tva' => '9.09', 'ttc' => '99.99'],
    ],
    'at an older rate' => [
        ['amount' => '1000', 'from' => 'ht', 'rate' => 14],
        ['ht' => '1000.00', 'tva' => '140.00', 'ttc' => '1140.00'],
    ],
    'exempt' => [
        ['amount' => '1000', 'from' => 'ht', 'rate' => 0],
        ['ht' => '1000.00', 'tva' => '0.00', 'ttc' => '1000.00'],
    ],
]);

it('returns an error for invalid input', function (array $input) {
    MoroccoBusinessServer::tool(CalculateTvaTool::class, $input)->assertHasErrors();
})->with([
    'missing amount' => [['from' => 'ht', 'rate' => 20]],
    'missing from' => [['amount' => '100', 'rate' => 20]],
    'missing rate' => [['amount' => '100', 'from' => 'ht']],
    'unknown from' => [['amount' => '100', 'from' => 'net', 'rate' => 20]],
    'rate above 100' => [['amount' => '100', 'from' => 'ht', 'rate' => 101]],
    'negative rate' => [['amount' => '100', 'from' => 'ht', 'rate' => -1]],
    'rate with decimals' => [['amount' => '100', 'from' => 'ht', 'rate' => 5.5]],
    'negative amount' => [['amount' => '-100', 'from' => 'ht', 'rate' => 20]],
    'amount as a number' => [['amount' => 99.99, 'from' => 'ht', 'rate' => 20]],
]);
