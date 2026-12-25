<?php

use LagrichMohamed\MoroccoBusinessKit\Bank;

it('knows the bank codes', function (string $code, string $label) {
    expect(Bank::from($code)->label())->toBe($label);
})->with([
    ['001', 'Bank Al-Maghrib'],
    ['007', 'Attijariwafa bank'],
    ['011', 'Bank of Africa'],
    ['013', 'BMCI'],
    ['021', 'Crédit du Maroc'],
    ['022', 'Saham Bank'],
    ['190', 'Banque Centrale Populaire'],
    ['225', 'Crédit Agricole du Maroc'],
    ['230', 'CIH Bank'],
    ['310', 'Trésorerie Générale du Royaume'],
    ['350', 'Al Barid Bank'],
]);
