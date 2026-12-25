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
]);

it('returns an error for invalid input', function (array $input) {
    MoroccoBusinessServer::tool(CalculateTvaTool::class, $input)->assertHasErrors();
})->with([
    'missing amount' => [['from' => 'ht', 'rate' => 20]],
    'missing from' => [['amount' => '100', 'rate' => 20]],
    'missing rate' => [['amount' => '100', 'from' => 'ht']],
    'unknown from' => [['amount' => '100', 'from' => 'net', 'rate' => 20]],
    'old rate' => [['amount' => '100', 'from' => 'ht', 'rate' => 14]],
    'negative amount' => [['amount' => '-100', 'from' => 'ht', 'rate' => 20]],
    'amount as a number' => [['amount' => 99.99, 'from' => 'ht', 'rate' => 20]],
]);
