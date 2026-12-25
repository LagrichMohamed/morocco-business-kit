<?php

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckRibTool;

it('accepts a well-formed RIB', function (string $rib, ?string $bank, string $iban) {
    MoroccoBusinessServer::tool(CheckRibTool::class, ['rib' => $rib])
        ->assertOk()
        ->assertName('check-rib')
        ->assertExactStructuredContent(['well_formed' => true, 'bank' => $bank, 'iban' => $iban]);
})->with([
    'known bank' => ['007 780 0001234567890123 96', 'Attijariwafa bank', 'MA64007780000123456789012396'],
    'unknown bank' => ['999780000123456789012341', null, 'MA64999780000123456789012341'],
]);

it('answers normally for a badly formed RIB', function (mixed $rib) {
    MoroccoBusinessServer::tool(CheckRibTool::class, ['rib' => $rib])
        ->assertOk()
        ->assertExactStructuredContent(['well_formed' => false, 'bank' => null, 'iban' => null]);
})->with([
    'wrong key' => '007780000123456789012397',
    'integer' => 7780000123456789,
]);

it('returns an error when the RIB is missing', function () {
    MoroccoBusinessServer::tool(CheckRibTool::class)->assertHasErrors();
});

it('says that well formed does not mean the account exists', function () {
    expect(app(CheckRibTool::class)->description())->toContain('does not mean that the account exists');
});
