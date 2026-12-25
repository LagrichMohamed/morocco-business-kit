<?php

use Illuminate\Support\Facades\Validator;
use LagrichMohamed\MoroccoBusinessKit\Rules\IceRule;

it('passes for a well-formed ICE', function (string $ice) {
    expect(Validator::make(['ice' => $ice], ['ice' => ['required', new IceRule]])->passes())->toBeTrue();
})->with(['999000001000075', '999 000 001 0000 75']);

it('fails for a badly formed ICE', function (mixed $ice) {
    expect(Validator::make(['ice' => $ice], ['ice' => [new IceRule]])->fails())->toBeTrue();
})->with([
    'wrong key' => '999000001000076',
    'null' => [null],
    'integer' => 999000001000075,
    'array' => [['999000001000075']],
]);
