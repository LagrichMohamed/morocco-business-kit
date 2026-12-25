<?php

use LagrichMohamed\MoroccoBusinessKit\Support\FrenchNumber;

it('writes numbers below one hundred', function (int $number, string $words) {
    expect(FrenchNumber::inWords($number))->toBe($words);
})->with([
    [0, 'zéro'],
    [1, 'un'],
    [16, 'seize'],
    [17, 'dix-sept'],
    [20, 'vingt'],
    [21, 'vingt et un'],
    [22, 'vingt-deux'],
    [31, 'trente et un'],
    [41, 'quarante et un'],
    [51, 'cinquante et un'],
    [61, 'soixante et un'],
    [70, 'soixante-dix'],
    [71, 'soixante et onze'],
    [77, 'soixante-dix-sept'],
    [80, 'quatre-vingts'],
    [81, 'quatre-vingt-un'],
    [90, 'quatre-vingt-dix'],
    [91, 'quatre-vingt-onze'],
    [99, 'quatre-vingt-dix-neuf'],
]);

it('writes hundreds and thousands', function (int $number, string $words) {
    expect(FrenchNumber::inWords($number))->toBe($words);
})->with([
    [100, 'cent'],
    [101, 'cent un'],
    [180, 'cent quatre-vingts'],
    [200, 'deux cents'],
    [201, 'deux cent un'],
    [1000, 'mille'],
    [1001, 'mille un'],
    [1100, 'mille cent'],
    [1290, 'mille deux cent quatre-vingt-dix'],
    [1500, 'mille cinq cents'],
    [2000, 'deux mille'],
    [21000, 'vingt et un mille'],
    [80000, 'quatre-vingt mille'],
    [200000, 'deux cent mille'],
    [380200, 'trois cent quatre-vingt mille deux cents'],
]);

it('writes millions and milliards', function (int $number, string $words) {
    expect(FrenchNumber::inWords($number))->toBe($words);
})->with([
    [1000000, 'un million'],
    [1000001, 'un million un'],
    [1500000, 'un million cinq cent mille'],
    [2000000, 'deux millions'],
    [80000000, 'quatre-vingts millions'],
    [200000000, 'deux cents millions'],
    [201000000, 'deux cent un millions'],
    [1000000000, 'un milliard'],
    [80000000000, 'quatre-vingts milliards'],
    [999999999999, 'neuf cent quatre-vingt-dix-neuf milliards neuf cent quatre-vingt-dix-neuf millions neuf cent quatre-vingt-dix-neuf mille neuf cent quatre-vingt-dix-neuf'],
]);
