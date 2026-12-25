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

it('explains the failure in each language', function (string $locale, string $message) {
    app()->setLocale($locale);

    $validator = Validator::make(['ice' => '999000001000076'], ['ice' => [new IceRule]]);

    expect($validator->errors()->first('ice'))->toBe($message);
})->with([
    'English' => ['en', 'The ice must be a well-formed ICE (15 digits with a correct check key).'],
    'French' => ['fr', 'Le champ ice doit être un ICE bien formé (15 chiffres avec une clé de contrôle correcte).'],
    'Arabic' => ['ar', 'يجب أن يكون حقل ice رقم تعريف موحد للمقاولة (ICE) صحيح الصيغة، مكوّناً من 15 رقماً مع مفتاح مراقبة سليم.'],
]);
