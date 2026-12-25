<?php

use Illuminate\Support\Facades\Validator;
use LagrichMohamed\MoroccoBusinessKit\Rules\RibRule;

it('passes for a well-formed RIB', function (string $rib) {
    expect(Validator::make(['rib' => $rib], ['rib' => ['required', new RibRule]])->passes())->toBeTrue();
})->with([
    '007780000123456789012396',
    '007 780 0001234567890123 96',
    'unknown bank code' => '999780000123456789012341',
]);

it('fails for a badly formed RIB', function (mixed $rib) {
    expect(Validator::make(['rib' => $rib], ['rib' => [new RibRule]])->fails())->toBeTrue();
})->with([
    'wrong key' => '007780000123456789012397',
    'null' => [null],
    'integer' => 7780000123456789,
    'array' => [['007780000123456789012396']],
]);

it('explains the failure in each language', function (string $locale, string $message) {
    app()->setLocale($locale);

    $validator = Validator::make(['rib' => '007780000123456789012397'], ['rib' => [new RibRule]]);

    expect($validator->errors()->first('rib'))->toBe($message);
})->with([
    'English' => ['en', 'The rib must be a well-formed RIB (24 digits with a correct check key).'],
    'French' => ['fr', 'Le champ rib doit être un RIB bien formé (24 chiffres avec une clé de contrôle correcte).'],
    'Arabic' => ['ar', 'يجب أن يكون حقل rib رقم تعريف بنكي (RIB) صحيح الصيغة، مكوّناً من 24 رقماً مع مفتاح مراقبة سليم.'],
]);
