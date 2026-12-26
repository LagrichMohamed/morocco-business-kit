<?php

use LagrichMohamed\MoroccoBusinessKit\InvoiceCondition;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;

$items = [
    ['number', 'CGI, art. 145-III', null],
    ['date', 'CGI, art. 145-III-3°', null],
    ['seller_name', 'CGI, art. 145-III-1°', null],
    ['seller_ice', 'CGI, art. 145-VIII', null],
    ['seller_tax_id', 'CGI, art. 145-III-2°', null],
    ['seller_professional_tax', 'CGI, art. 145-III-2°', null],
    ['seller_trade_register', 'Code de commerce, art. 49', InvoiceCondition::SellerInTradeRegister],
    ['client_name', 'CGI, art. 145-III-4°', null],
    ['client_address', 'CGI, art. 145-III-4°', null],
    ['client_ice', 'CGI, art. 145-III-4°', InvoiceCondition::ClientIsBusiness],
    ['lines', 'CGI, art. 145-III-5°', null],
    ['tva', 'CGI, art. 145-III-6°', InvoiceCondition::TvaCharged],
    ['exemption', 'CGI, art. 145-III-6°', InvoiceCondition::TvaExempt],
    ['payment', 'CGI, art. 145-III-7°', null],
];

it('knows the article and the condition of each item', function (string $key, string $article, ?InvoiceCondition $condition) {
    $item = InvoiceItem::from($key);

    expect($item->article())->toBe($article)
        ->and($item->condition())->toBe($condition);
})->with($items);

it('has no other items', function () use ($items) {
    expect(array_column(InvoiceItem::cases(), 'value'))->toBe(array_column($items, 0));
});

it('has one label for each item in every language', function (string $locale) {
    $labels = trans('morocco-business-kit::invoice', locale: $locale);

    expect(array_keys($labels))->toBe(array_column(InvoiceItem::cases(), 'value'))
        ->and(array_filter($labels, fn (string $label) => trim($label) === ''))->toBeEmpty();
})->with(['fr', 'ar', 'en']);

it('gives the label in the current locale', function (string $locale, string $label) {
    app()->setLocale($locale);

    expect(InvoiceItem::SellerTaxId->label())->toBe($label);
})->with([
    ['fr', 'Identifiant fiscal (IF) du vendeur'],
    ['en', 'Seller’s tax ID (IF)'],
    ['ar', 'رقم التعريف الضريبي (IF) الخاص بالبائع'],
]);

it('gives the label in a chosen locale', function () {
    app()->setLocale('en');

    expect(InvoiceItem::Date->label('fr'))->toBe('Date de l’opération');
});

it('is listed in the README with its article', function (InvoiceItem $item) {
    $rows = preg_grep("/^\| `{$item->value}` \|/", file(__DIR__.'/../README.md'));

    expect($rows)->toHaveCount(1)
        ->and(reset($rows))->toContain("| {$item->article()} |");
})->with(InvoiceItem::cases());
