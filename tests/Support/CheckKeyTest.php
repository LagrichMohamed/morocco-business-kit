<?php

use LagrichMohamed\MoroccoBusinessKit\Support\CheckKey;

it('calculates the check key', function (string $digits, string $key) {
    expect(CheckKey::for($digits))->toBe($key);
})->with([
    'ICE' => ['9990000010000', '75'],
    'ICE with a leading zero' => ['0123456780000', '16'],
    'RIB' => ['0077800001234567890123', '96'],
]);

it('pads the check key to two digits', function () {
    expect(CheckKey::for('0000000000032'))->toBe('01');
});
