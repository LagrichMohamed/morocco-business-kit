<?php

use LagrichMohamed\MoroccoBusinessKit\IncomeTaxWithholding;
use LagrichMohamed\MoroccoBusinessKit\InvoiceTotals;
use LagrichMohamed\MoroccoBusinessKit\Tva;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;
use LagrichMohamed\MoroccoBusinessKit\TvaWithholding;
use LagrichMohamed\MoroccoBusinessKit\Withholding;

it('calculates what is withheld and what is paid', function (
    ?IncomeTaxWithholding $incomeTax,
    ?TvaWithholding $tva,
    string $incomeTaxWithheld,
    string $tvaWithheld,
    string $netToPay,
) {
    $payment = Withholding::for(Tva::fromHt('10000.00', TvaRate::Standard), incomeTax: $incomeTax, tva: $tva);

    expect([$payment->incomeTax, $payment->tva, $payment->netToPay])
        ->toBe([$incomeTaxWithheld, $tvaWithheld, $netToPay]);
})->with([
    'company with a certificate' => [IncomeTaxWithholding::Company, TvaWithholding::WithCertificate, '500.00', '1500.00', '10000.00'],
    'person with a certificate' => [IncomeTaxWithholding::Individual, TvaWithholding::WithCertificate, '1000.00', '1500.00', '9500.00'],
    'company without a certificate' => [IncomeTaxWithholding::Company, TvaWithholding::WithoutCertificate, '500.00', '2000.00', '9500.00'],
    'income tax only' => [IncomeTaxWithholding::Company, null, '500.00', '0.00', '11500.00'],
    'TVA only' => [null, TvaWithholding::WithCertificate, '0.00', '1500.00', '10500.00'],
    'nothing' => [null, null, '0.00', '0.00', '12000.00'],
]);

it('accepts the totals of an invoice with several rates', function () {
    $totals = InvoiceTotals::for([
        ['quantity' => '3', 'price' => '333.33', 'rate' => TvaRate::Standard],
        ['quantity' => '1.5', 'price' => '99.99', 'rate' => TvaRate::Reduced],
        ['quantity' => '2', 'price' => '50.00', 'rate' => 0],
    ]);

    $payment = Withholding::for($totals, incomeTax: IncomeTaxWithholding::Company, tva: TvaWithholding::WithCertificate);

    expect([$payment->incomeTax, $payment->tva, $payment->netToPay])->toBe(['62.50', '161.25', '1241.23']);
});

it('makes the caller choose both, even when the choice is none', function (array $arguments) {
    expect(fn () => Withholding::for(Tva::fromHt('100', 20), ...$arguments))->toThrow(ArgumentCountError::class);
})->with([
    'nothing chosen' => [[]],
    'income tax only' => [['incomeTax' => null]],
    'TVA only' => [['tva' => null]],
]);

it('knows the rate, the article and the label of each case', function (
    IncomeTaxWithholding|TvaWithholding $withholding,
    int $rate,
    string $article,
    string $label,
) {
    expect($withholding->rate())->toBe($rate)
        ->and($withholding->article())->toBe($article)
        ->and($withholding->label('fr'))->toBe($label);
})->with([
    [IncomeTaxWithholding::Company, 5, 'CGI, art. 19-IV-A', 'Honoraires versés à une société'],
    [IncomeTaxWithholding::Individual, 10, 'CGI, art. 73-II-B-8°', 'Honoraires versés à une personne physique (RNR ou RNS)'],
    [TvaWithholding::WithCertificate, 75, 'CGI, art. 117-V', 'Avec attestation de régularité fiscale'],
    [TvaWithholding::WithoutCertificate, 100, 'CGI, art. 117-IV et 117-V', 'Sans attestation de régularité fiscale'],
]);

it('has a label for each case in every language', function (string $locale) {
    foreach ([...IncomeTaxWithholding::cases(), ...TvaWithholding::cases()] as $withholding) {
        expect($withholding->label($locale))->not->toContain('morocco-business-kit::');
    }
})->with(['fr', 'en', 'ar']);
