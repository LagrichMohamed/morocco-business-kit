<?php

use LagrichMohamed\MoroccoBusinessKit\Mcp\MoroccoBusinessServer;
use LagrichMohamed\MoroccoBusinessKit\Mcp\Tools\CheckIceTool;

it('accepts a well-formed ICE and returns it cleaned', function () {
    MoroccoBusinessServer::tool(CheckIceTool::class, ['ice' => '999 000 001 0000 75'])
        ->assertOk()
        ->assertName('check-ice')
        ->assertExactStructuredContent(['well_formed' => true, 'ice' => '999000001000075']);
});

it('answers normally for a badly formed ICE', function (mixed $ice) {
    MoroccoBusinessServer::tool(CheckIceTool::class, ['ice' => $ice])
        ->assertOk()
        ->assertExactStructuredContent(['well_formed' => false, 'ice' => null]);
})->with([
    'wrong key' => '999000001000076',
    'key 00 instead of 97' => '999000090000000',
    'integer' => 999000001000075,
]);

it('returns an error when the ICE is missing', function () {
    MoroccoBusinessServer::tool(CheckIceTool::class)->assertHasErrors();
});

it('says that well formed does not mean the company exists', function () {
    expect(app(CheckIceTool::class)->description())->toContain('does not mean that the company exists');
});
