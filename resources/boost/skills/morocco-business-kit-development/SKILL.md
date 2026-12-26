---
name: morocco-business-kit-development
description: Validate Moroccan ICE and RIB numbers, convert a RIB to an IBAN, calculate TVA, invoice totals, withholding tax (retenue à la source) and stamp duty, write dirham amounts in French words, find missing items on Moroccan invoices, make the Simpl-TVA deductions file, and make fake ICE and RIB numbers for tests with lagrichmohamed/morocco-business-kit. Use when working on forms, imports, invoices, payments, TVA declarations, factories or tests for a Moroccan business.
---

# Morocco Business Kit

## When to use this skill

Use it when code accepts, stores or displays a Moroccan ICE (company identifier) or RIB (bank account number), calculates Moroccan TVA, invoice totals, withholding tax or stamp duty, writes a dirham amount in French words, checks what a Moroccan invoice must show, or makes the TVA deductions file. Do not write your own version of these.

All classes are in `LagrichMohamed\MoroccoBusinessKit`. Amounts are always strings such as `'1250.50'`, never floats, with at most 12 digits before the dot and 2 after it. Anything else throws `InvalidAmount`.

## Validation

```php
use LagrichMohamed\MoroccoBusinessKit\Rules\IceRule;
use LagrichMohamed\MoroccoBusinessKit\Rules\RibRule;

$request->validate([
    'ice' => ['required', new IceRule],
    'rib' => ['required', new RibRule],
]);
```

The rules accept spaces, dots and hyphens, and do not change the input. Clean the value before storing it:

```php
use LagrichMohamed\MoroccoBusinessKit\Ice;

$ice = Ice::from('999 000 001 0000 75');  // throws InvalidIce
$ice = Ice::tryFrom($input);              // null when not well formed
(string) $ice;                            // '999000001000075', ready to store
```

## RIB

```php
use LagrichMohamed\MoroccoBusinessKit\Rib;

$rib = Rib::from('007 780 0001234567890123 96');  // throws InvalidRib
$rib = Rib::tryFrom($input);                      // null when not well formed
$rib->bank();       // ?Bank enum, null when the code is unknown
$rib->iban();       // 'MA64007780000123456789012396'
$rib->formatted();  // '007 780 0001234567890123 96'
```

An unknown bank code does not make a RIB invalid.

## TVA

```php
use LagrichMohamed\MoroccoBusinessKit\Tva;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

$amount = Tva::fromHt('1000.00', TvaRate::Standard);   // 20%
$amount = Tva::fromTtc('1200.00', TvaRate::Standard);
$amount->ht;   // '1000.00'
$amount->tva;  // '200.00'
$amount->ttc;  // '1200.00'
```

`TvaRate::Reduced` is 10%. The developer chooses the rate: ask when it is not known.

For another rate, such as the original rate of an older invoice, or 0% for an exempt line, pass a whole number from 0 to 100. Anything else throws `InvalidTvaRate`.

```php
$amount = Tva::fromHt('1000.00', 14);
$amount->ttc;  // '1140.00'
```

## Invoice totals

```php
use LagrichMohamed\MoroccoBusinessKit\InvoiceTotals;

$totals = InvoiceTotals::for([
    ['description' => 'Conseil', 'quantity' => '3', 'price' => '333.33', 'rate' => TvaRate::Standard],
    ['description' => 'Livres', 'quantity' => '2', 'price' => '50.00', 'rate' => 0],
]);

$totals->ht;     // also ->tva and ->ttc
$totals->lines;  // the HT total of each line
$totals->rates;  // one array per rate, highest first: rate, ht and tva
```

`quantity` is an integer or a string with up to three decimals. TVA is calculated once per rate. A line without a quantity, price or rate throws `InvalidInvoiceLine`: ask for the rate, never assume one.

## Withholding tax and stamp duty

```php
use LagrichMohamed\MoroccoBusinessKit\IncomeTaxWithholding;
use LagrichMohamed\MoroccoBusinessKit\StampDuty;
use LagrichMohamed\MoroccoBusinessKit\TvaWithholding;
use LagrichMohamed\MoroccoBusinessKit\Withholding;

$payment = Withholding::for(
    $totals,                                   // an InvoiceTotals or a Tva
    incomeTax: IncomeTaxWithholding::Company,  // or Individual, or null
    tva: TvaWithholding::WithCertificate,      // or WithoutCertificate, or null
);

$payment->incomeTax;  // also ->tva and ->netToPay

StampDuty::forCash('12000.00');  // '30.00', on the TTC amount received in cash
```

The package does not decide who must withhold. Ask which cases apply.

## Amount in words

```php
use LagrichMohamed\MoroccoBusinessKit\Dirhams;

Dirhams::inWords('1290.50');
// 'mille deux cent quatre-vingt-dix dirhams et cinquante centimes'
```

French only. It returns only the amount, so write the sentence around it, such as "Arrêtée la présente facture à la somme de ...".

## Missing items on an invoice

```php
use LagrichMohamed\MoroccoBusinessKit\InvoiceCheck;
use LagrichMohamed\MoroccoBusinessKit\InvoiceItem;

$check = InvoiceCheck::for([
    'number' => 'F-2027-001',
    'seller_ice' => '999000001000075',
    'lines' => [
        ['description' => 'Création de site', 'quantity' => 1, 'price' => '1000.00'],
    ],
    // ...
], clientIsBusiness: true, tvaExempt: false, sellerInTradeRegister: true);

$check->isComplete();  // true when nothing is missing or malformed
$check->missing();     // array of InvoiceItem
$check->malformed();   // array of InvoiceItem: an ICE that is present but not well formed

InvoiceItem::SellerTaxId->label();    // in the current locale, or label('fr')
InvoiceItem::SellerTaxId->article();  // 'CGI, art. 145-III-2°'
```

The keys are the values of `InvoiceItem`. Any other key throws `UnknownInvoiceItem`. Read the list from `InvoiceItem::cases()` instead of copying it.

The list is not for auto-entrepreneurs or people under the contribution professionnelle unique.

## TVA deductions file

```php
use LagrichMohamed\MoroccoBusinessKit\PaymentMethod;
use LagrichMohamed\MoroccoBusinessKit\TvaDeduction;
use LagrichMohamed\MoroccoBusinessKit\TvaDeductions;

$deductions = TvaDeductions::monthly(taxId: '99900001', year: 2027, month: 1);  // or ::quarterly(..., quarter: 1)

$deductions->add(new TvaDeduction(
    invoiceNumber: 'F-2027-014',
    description: 'Fournitures de bureau',
    ht: '1000.00',
    tva: '200.00',
    rate: TvaRate::Standard,
    supplierName: 'Exemple SARL',
    supplierTaxId: '99900002',
    supplierIce: '999000001000075',
    paymentMethod: PaymentMethod::Transfer,
    paidOn: new DateTimeImmutable('2027-01-20'),
    invoicedOn: new DateTimeImmutable('2027-01-05'),
));

$deductions->errors();        // array of TvaDeductionIssue: line, field, code and message()
$deductions->warnings();      // same, but the file can still be made
$deductions->saveZip($path);  // or toXml(). Throws InvalidTvaDeductions when there are errors
```

Pass the HT and TVA printed on the supplier's invoice, without recalculating them. The file is not yet tested on the Simpl-TVA portal, and the package never sends it. Tell users that loading it replaces what is already in the draft declaration for that period, and that the draft must exist first.

## Fake numbers for tests

```php
'ice' => (string) Ice::fake(),
'rib' => (string) Rib::fake(),  // or Rib::fake(Bank::CihBank)
```

Use them only in factories and tests.

## Mistakes to avoid

- **Do not cast an ICE or RIB to an integer.** It loses leading zeros, and the rules reject integers. Store them in string columns.
- **Do not call a well-formed number "verified".** The check only covers the format and the check key, not whether the company or account exists.
- **Do not call an invoice "compliant" or "valid".** The check only says which items of the list are missing.
- **Do not guess a tax rate or a withholding case.** The package calculates, and a person decides which rule applies.
