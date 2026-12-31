<h1>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/LagrichMohamed/morocco-business-kit/main/art/logo-dark.svg">
        <img alt="Morocco Business Kit" src="https://raw.githubusercontent.com/LagrichMohamed/morocco-business-kit/main/art/logo-light.svg" width="380">
    </picture>
</h1>

[![Tests](https://github.com/LagrichMohamed/morocco-business-kit/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/LagrichMohamed/morocco-business-kit/actions/workflows/run-tests.yml)
[![MIT licence](https://img.shields.io/badge/licence-MIT-blue.svg)](LICENSE.md)

Laravel validation, invoicing and tax helpers for Moroccan businesses, built for Moroccan developers.

Try it in the browser: [live demo](https://morocco-business-kit.lagrichmohamed.dev).

| You need to | Use |
| --- | --- |
| Validate an [ICE or a RIB](#validate-an-ice-or-a-rib), with messages in French, Arabic and English | `IceRule`, `RibRule` |
| Find the [bank and the IBAN](#read-a-rib) of a RIB | `Rib` |
| Calculate [TVA](#calculate-tva) and [invoice totals](#total-an-invoice) without floats | `Tva`, `InvoiceTotals` |
| Calculate [withholding tax](#calculate-withholding-tax) (retenue à la source) and [stamp duty](#calculate-stamp-duty-on-cash) | `Withholding`, `StampDuty` |
| Write an [amount in French words](#write-an-amount-in-words) | `Dirhams` |
| Find [what is missing on an invoice](#find-what-is-missing-on-an-invoice), and the article that asks for it | `InvoiceCheck` |
| Make the [TVA deductions file](#make-the-tva-deductions-file) for Simpl-TVA | `TvaDeductions` |
| Make [fake ICE and RIB numbers](#fake-numbers-for-tests) for tests | `Ice::fake()`, `Rib::fake()` |
| Give these tools to [an AI agent](#mcp-server-for-ai-agents) | Local MCP server |

It makes no network requests. Amounts are strings in dirhams, such as `'1250.50'`, with at most 12 digits before the dot and 2 after it. Anything else throws `InvalidAmount`.

## Installation

You need PHP 8.3 or later, and Laravel 12 or 13.

```bash
composer require lagrichmohamed/morocco-business-kit
```

All classes are in the `LagrichMohamed\MoroccoBusinessKit` namespace, and the two rules are in `LagrichMohamed\MoroccoBusinessKit\Rules`. The company names and numbers in this README are made up.

## Usage

### Validate an ICE or a RIB

```php
$request->validate([
    'ice' => ['required', new IceRule],
    'rib' => ['required', new RibRule],
]);
```

Spaces, tabs, dots and hyphens are allowed, including the special spaces that appear when people copy from PDF, Word or Excel. The value must be a string, because an integer loses its leading zeros. Only the digits 0 to 9 are accepted.

Clean an ICE before you store it:

```php
$ice = Ice::from('999 000 001 0000 75');  // throws InvalidIce when not well formed
$ice = Ice::tryFrom($input);              // null when not well formed

(string) $ice;  // '999000001000075'
```

Error messages follow the locale of your app. To change them, publish the translations:

```bash
php artisan vendor:publish --tag=morocco-business-kit-translations
```

[Well formed does not mean that the company or the account exists.](#well-formed-is-not-verified)

### Read a RIB

```php
$rib = Rib::from('007 780 0001234567890123 96');  // throws InvalidRib when not well formed
$rib = Rib::tryFrom($input);                      // null when not well formed

$rib->bank();           // Bank::AttijariwafaBank, or null when the code is unknown
$rib->bank()?->label(); // 'Attijariwafa bank'
$rib->iban();           // 'MA64007780000123456789012396'
$rib->formatted();      // '007 780 0001234567890123 96'
```

`Bank` knows 52 codes, including the regional Banques Populaires and the participative banks. A RIB with an unknown bank code can still be well formed.

### Calculate TVA

```php
$amount = Tva::fromHt('1000.00', TvaRate::Standard);   // 20%
$amount = Tva::fromTtc('1200.00', TvaRate::Standard);

$amount->ht;   // '1000.00'
$amount->tva;  // '200.00'
$amount->ttc;  // '1200.00'
```

`TvaRate::Reduced` is 10%. For another rate, such as the original rate of an older invoice, or 0% for an exempt line, pass a whole number from 0 to 100: `Tva::fromHt('1000.00', 14)`. Any other number throws `InvalidTvaRate`.

[You choose the rate, not the package.](#this-is-not-tax-advice)

### Total an invoice

```php
$totals = InvoiceTotals::for([
    ['description' => 'Conseil', 'quantity' => '3', 'price' => '333.33', 'rate' => TvaRate::Standard],
    ['description' => 'Transport', 'quantity' => '1.5', 'price' => '99.99', 'rate' => TvaRate::Reduced],
    ['description' => 'Livres', 'quantity' => '2', 'price' => '50.00', 'rate' => 0],
]);

$totals->ht;     // '1249.98'
$totals->tva;    // '215.00'
$totals->ttc;    // '1464.98'
$totals->lines;  // ['999.99', '149.99', '100.00']
$totals->rates;  // [['rate' => 20, 'ht' => '999.99', 'tva' => '200.00'], ...], highest rate first
```

- The same lines work for `InvoiceCheck`. Extra keys, such as `description`, are ignored.
- `quantity` is an integer, or a string with up to three decimals. `price` is the unit price HT, after any discount.
- A line without a quantity, price or rate throws `InvalidInvoiceLine`, which names the line and the key. The package never assumes a rate.
- Discounts, credit notes and other currencies are not covered.

[How totals are rounded](#rounding)

### Calculate withholding tax

When a client must keep part of your payment for the tax office (retenue à la source):

```php
$payment = Withholding::for(
    Tva::fromHt('10000.00', TvaRate::Standard),   // or an InvoiceTotals
    incomeTax: IncomeTaxWithholding::Company,     // or Individual, or null
    tva: TvaWithholding::WithCertificate,         // or WithoutCertificate, or null
);

$payment->incomeTax;  // '500.00'
$payment->tva;        // '1500.00'
$payment->netToPay;   // '10000.00'
```

| Case | Withheld | Source |
| --- | --- | --- |
| `IncomeTaxWithholding::Company` | 5% of HT, on fees paid to a company | CGI, art. 19-IV-A |
| `IncomeTaxWithholding::Individual` | 10% of HT, on fees paid to a person under the RNR or RNS regime | CGI, art. 73-II-B-8° |
| `TvaWithholding::WithCertificate` | 75% of the TVA on services, when the supplier gave an attestation de régularité fiscale | CGI, art. 117-V |
| `TvaWithholding::WithoutCertificate` | 100% of the TVA on services, equipment and works, without that certificate | CGI, art. 117-IV and 117-V |

You must pass both arguments, so that nobody forgets one. `null` means that nothing is withheld. Each case also has a `rate()`, an `article()` and a `label()`.

[Who must withhold is not decided here.](#who-must-withhold)

### Calculate stamp duty on cash

```php
StampDuty::forCash('12000.00');  // '30.00'
```

The droit de timbre is 0.25% of the amount received in cash, TVA included (CGI, art. 252-I-B).

[Some sellers do not pay it.](#who-does-not-pay-stamp-duty)

### Write an amount in words

```php
Dirhams::inWords('1290.50');
// 'mille deux cent quatre-vingt-dix dirhams et cinquante centimes'
```

You get only the amount, so you write the sentence around it, such as "Arrêtée la présente facture à la somme de ...". We found no text that requires that sentence, but accountants usually expect it. The words are in French, in the traditional spelling, and the `intl` extension is not needed.

### Find what is missing on an invoice

```php
$check = InvoiceCheck::for([
    'number' => 'F-2027-001',
    'date' => '2027-01-05',
    'seller_name' => 'Exemple SARL',
    'seller_ice' => '999000001000075',
    'client_ice' => '999000001000076',
    'lines' => [
        ['description' => 'Création de site', 'quantity' => 1, 'price' => '1000.00'],
    ],
    // ...
], clientIsBusiness: true, tvaExempt: false, sellerInTradeRegister: true);

$check->isComplete();  // false
$check->missing();     // [InvoiceItem::SellerTaxId, ...]
$check->malformed();   // [InvoiceItem::ClientIce], present but not well formed

InvoiceItem::SellerTaxId->label('fr');  // 'Identifiant fiscal (IF) du vendeur'
InvoiceItem::SellerTaxId->article();    // 'CGI, art. 145-III-2°'
```

The three named arguments are optional. The example shows their defaults, which fit a taxed sale between two companies.

| Key | Item | Source | Needed when |
| --- | --- | --- | --- |
| `number` | Invoice number, from a continuous series | CGI, art. 145-III | always |
| `date` | Date of the transaction | CGI, art. 145-III-3° | always |
| `seller_name` | Seller's name or company name | CGI, art. 145-III-1° | always |
| `seller_ice` | Seller's ICE | CGI, art. 145-VIII | always |
| `seller_tax_id` | Seller's tax ID (IF) | CGI, art. 145-III-2° | always |
| `seller_professional_tax` | Seller's professional tax number | CGI, art. 145-III-2° | always |
| `seller_trade_register` | Seller's trade register (RC) number and place | Code de commerce, art. 49 | the seller is in the trade register |
| `client_name` | Client's name or company name | CGI, art. 145-III-4° | always |
| `client_address` | Client's address | CGI, art. 145-III-4° | always |
| `client_ice` | Client's ICE | CGI, art. 145-III-4° | the client is a business |
| `lines` | Description, quantity and price of each line | CGI, art. 145-III-5° | always |
| `tva` | TVA amount, shown separately | CGI, art. 145-III-6° | the sale is not exempt |
| `exemption` | The exemption or suspension that applies | CGI, art. 145-III-6° | the sale is exempt or suspended (arts. 91, 92 and 94) |
| `payment` | Payment method and reference | CGI, art. 145-III-7° | always |

- An item is missing when it is absent, null, blank or an empty array. `lines` is missing when there is no line, or when a line has no description, quantity or price. Zero counts as present.
- `isComplete()` is true when nothing is missing and every ICE on the invoice is well formed. A badly formed ICE is reported by `malformed()`, not by `missing()`.
- An unknown key throws `UnknownInvoiceItem`, so a typing mistake is not reported as a missing item.

[Read the limits of this list before you rely on it.](#an-invoice-with-nothing-missing-is-not-proven-compliant)

### Make the TVA deductions file

Companies that declare TVA send the tax office a list of their supplier invoices, the relevé de déductions. This makes the file to upload on the Simpl-TVA portal.

> **Not proven yet.** Built from the tax office's specification V2.0 and annex V4.0. Not yet tested on the Simpl-TVA portal. If you have access to it, [please help us test](https://github.com/LagrichMohamed/morocco-business-kit/issues/1).

> [!WARNING]
> Loading the file on the portal replaces what is already in the draft declaration for that period.

```php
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
    prorata: null,
));

$deductions->errors();    // these stop the file
$deductions->warnings();  // probably mistakes, but the file can be made
$deductions->totals();    // ['ht' => '1000.00', 'tva' => '200.00', 'ttc' => '1200.00']
$deductions->toXml();     // throws InvalidTvaDeductions when there are errors
$deductions->saveZip(storage_path('app/releve.zip'));
```

`ht` and `tva` are the amounts printed on the supplier's invoice. The package does not recalculate the TVA, because suppliers round in their own way.

Each error and warning has a `line` (null when it is about the declaration), a `field`, a `code` and a `message()` in French, Arabic or English:

- **Errors:** a missing invoice number, description or supplier name, neither an IF nor an ICE for the supplier, a tax ID that is not only digits, a character that XML forbids, or an invalid amount, rate, prorata, year, month or quarter
- **Warnings:** a missing or badly formed ICE, a missing IF, a TVA more than 1 dirham away from HT × rate, two lines with the same supplier, invoice number, rate and payment date, or a payment before the invoice date or after the end of the period

`saveZip()` needs the `zip` extension of PHP. The XML inside the ZIP is named after the tax ID, the year and the period, such as `releve-deductions-99900001-2027-01.xml` or `releve-deductions-99900001-2027-T1.xml`. [Read what this file does not cover.](#the-tva-deductions-file)

### Fake numbers for tests

```php
Ice::fake();              // starts with 999, with a correct key
Rib::fake();              // city code 999, with a correct key
Rib::fake(Bank::CihBank);
```

In a factory:

```php
public function definition(): array
{
    return [
        'name' => fake()->company(),
        'ice' => (string) Ice::fake(),
        'rib' => (string) Rib::fake(),
    ];
}
```

Use them only in tests. We cannot promise that no real number looks like one of them.

## MCP server for AI agents

AI models read invoices well and calculate badly. This package includes a local [MCP](https://modelcontextprotocol.io) server, so an agent can check and calculate with real code instead of guessing.

| Tool | What it does |
| --- | --- |
| `check-ice` | Says whether an ICE is well formed, and returns it cleaned |
| `check-rib` | Says whether a RIB is well formed, and returns the bank name and IBAN |
| `calculate-tva` | Calculates HT, TVA and TTC from an amount, at any whole rate from 0 to 100 |
| `calculate-invoice-totals` | Totals the lines of an invoice, with one TVA amount per rate |
| `calculate-withholding` | Calculates the tax withheld and the net to pay, for the cases the user chose |
| `check-invoice` | Lists the required items missing from an invoice, with their article, and any badly formed ICE |
| `check-tva-deductions` | Returns the errors, warnings and totals of a list of TVA deductions. It writes no file |

The server needs [laravel/mcp](https://github.com/laravel/mcp), which is optional:

```bash
composer require laravel/mcp
```

To connect it to Claude Code, run this in your Laravel project:

```bash
claude mcp add morocco-business-kit -- php artisan mcp:start morocco-business-kit
```

Then ask, for example:

> Which of these supplier ICE numbers are badly formed? Atlas Demo: 999000001000075. Rif Demo: 999000001000076. Souss Demo: 999 000 002 0000 48. Oasis Demo: 999000090000000.

Claude Code called `check-ice` four times and answered (shortened):

> Two of the four are badly formed: **Rif Demo (999000001000076)** and **Oasis Demo (999000090000000)**.

The package does not log what it receives. Your agent does send what it reads to its AI provider. A person's RIB is personal data, and invoices hold names and addresses, so think about that before sharing real ones.

### Laravel Boost

The package also includes a skill for [Laravel Boost](https://laravel.com/docs/boost), so that coding agents know how to use it. Boost offers it when you run `php artisan boost:install`.

## Good to know

### Well formed is not verified

A pass means that the number has the right length and a correct check key. It does not mean that the company or the bank account exists.

### How to check for real

The package never makes network requests, so the numbers you check stay in your app. To find out whether a company or an account is real, a person has to look.

For an ICE:

- Go to the official portal, [ice.gov.ma](https://www.ice.gov.ma), and click "Récupérer votre ICE". Type the number in the ICE field, then the verification code. The other fields can stay empty. We found no public API for it.
- For an important supplier, also ask for the ICE certificate and compare the company name.

For a RIB, we found no public service in Morocco that confirms who owns it:

- Ask for the RIB document issued by the bank.
- Confirm the number with the person by phone, using a phone number you already have, not one from the same message as the RIB.
- A small first transfer also helps.

### This is not tax advice

You choose the TVA rate. The package does not know which rate applies to your product or service. `TvaRate` holds the two rates in force since 1 January 2026: 20% and 10%.

When you pass another rate, check that it is the right one for that invoice. This also goes for a credit note (avoir) for an older invoice.

### Who must withhold

The package only calculates. It does not decide who must withhold, because that depends on the payer, the service and the date:

- **Fees paid to companies.** The State, public bodies, banks and insurers withhold, and so do companies above a turnover threshold. The threshold is 500 million dirhams from 1 July 2026, 350 million from 1 January 2027 and 200 million from 1 January 2028 (CGI, art. 247-XXXXVI, and [circular 737](https://www.finances.gov.ma/Publication/dgi/2026/NC737LF2026.pdf)).
- **TVA on services.** Only the services on a list set by decree are covered. Services of 5,000 dirhams or less are excluded, up to 50,000 dirhams a month for each supplier (CGI, art. 117).

These rules were read in the 2026 edition of the tax code. Check them again in the 2027 edition.

### Who does not pay stamp duty

The stamp duty on cash does not apply to sellers who are not merchants, to professionals outside the RNR regime, to fuel sales at stations or to tobacco retailers (CGI, art. 252-I-B). That the amount includes TVA is the tax office's position, as reported by [Médias24](https://medias24.com/2018/02/16/droit-de-timbre-de-025-sur-les-transactions-en-especes-la-clarification-du-fisc/).

### An invoice with nothing missing is not proven compliant

The invoice check only says which items of the list are missing. No accountant has reviewed the list, so ask yours before you rely on it.

- **Not for everyone.** Article 145 of the tax code (CGI) does not apply to auto-entrepreneurs or to people under the contribution professionnelle unique (article 145-XI). Do not use this list for their invoices.
- **Not covered.** For sales of goods to private people, a till receipt can replace the invoice (article 145-III). Clinics and door-to-door sales have extra rules (articles 145-IV and 145-V).
- **Our reading.** Article 145-III-4° asks for the client's ICE without mentioning private clients. Private people do not have an ICE, so the package asks for it only when the client is a business.
- **Not in the list.** The seller's address, the HT and TTC totals, and the total in words are customary, but we found no text that requires them.
- **Not checked.** Only the format of ICE numbers is checked. The package does not check the other numbers, the dates, the sums or the invoice series.
- **Penalty for the ICE.** Article 198 ter sets 100 dirhams for each omission or error against article 145-VIII, the ICE rule.

The list follows the 2026 edition of the CGI. The 2027 finance law is reported to change article 145-IX, on electronic invoicing, from 1 January 2027. Electronic invoicing is out of scope, and the list must be checked again when the 2027 edition is published.

### The TVA deductions file

- **You send it.** The package never sends the file. Upload it, then check, sign and submit the declaration on the portal.
- **Create the draft first.** The portal refuses the file when there is no draft TVA declaration for the same tax ID and period. The file replaces what is already in that draft.
- **Your own tax ID.** The portal refuses a file with a tax ID that is not the declaring company's.
- **Size limit.** The file can be up to 1 MB as a ZIP and 150 MB as XML. The package does not check this. The specification mentions no limit on the number of lines.
- **No prorata means 100%.** The portal uses 100% for a line without a prorata.
- **No negative amounts.** We could not confirm how credit notes are written in this file.
- **Monthly and quarterly only.** The declarations for stopping or selling a business (regimes 3 and 4) are left out.
- **A badly formed ICE is only a warning,** because the annex accepts any text, and the tax office's own sample holds an ICE of 12 digits.

If you load a file from this package on the portal, please [tell us whether it was accepted](https://github.com/LagrichMohamed/morocco-business-kit/issues/1), without sharing the file.

### Rounding

We found no official rounding rule, so these are ours. Every amount is rounded half up, to the centime.

- **TVA from HT:** TVA is calculated and rounded, then TTC = HT + TVA.
- **TVA from TTC:** HT is calculated and rounded, then TVA = TTC - HT.
- **Invoice totals:** each line is quantity × price, rounded. TVA is calculated once per rate, on the sum of its lines, and not line by line. The two ways can differ by a few centimes.
- **Withholding tax and stamp duty:** each amount is rounded on its own.

HT + TVA is therefore always exactly TTC. A result that is too large to be exact throws `InvalidAmount`.

### Sources

We found no official text for the ICE and RIB check keys, nor an official list of bank codes. Those rules come from public descriptions:

- ICE check key: [mysunday.ma](https://mysunday.ma/outils/verifier-ice)
- RIB structure: [infopratique.ma](https://infopratique.ma/banques/rib-iban/)
- Bank codes: [mparsio.com](https://mparsio.com/outils/code-banque) and [Coda's payment documentation](https://docs.coda.co/payout/integration-guides/api-reference/initiate-a-payout-request/country-details/morocco). Only codes that are in both lists are included, without the banks that closed
- Invoice items, withholding tax and stamp duty: articles 19, 73, 117, 145, 198 ter, 247 and 252 of the 2026 Code général des impôts, published on [tax.gov.ma](https://www.tax.gov.ma), and article 49 of the Code de commerce, read through a summary of the text on [adala.justice.gov.ma](https://adala.justice.gov.ma)
- TVA deductions file: the tax office's documents for Simpl-TVA: the specification (cahier des charges EDI, relevé des déductions) V2.0 of 30 November 2017, annex 1 V4.0 and the sample file V2.0
- TVA rates: [expertisecomptable.ma](https://www.expertisecomptable.ma/guides/tva-maroc-2026/)

If you know of an official source, please open an issue.

## Versions

This package follows [semantic versioning](https://semver.org). Before 1.0, a minor version can break your code, and [UPGRADING](UPGRADING.md) says what to change.

| Package | PHP | Laravel |
| --- | --- | --- |
| 0.3 | 8.3, 8.4, 8.5 | 12, 13 |

- A change in the law, such as a new rate, is released as a minor version, with a changelog line that names the article.
- Classes marked `@internal` can change at any time. Do not use them in your app.

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md), and [UPGRADING](UPGRADING.md) when you change version.

## Contributing

See [CONTRIBUTING](CONTRIBUTING.md).

## Credits

- [Mohamed Lagrich](https://github.com/LagrichMohamed)
- Built from [Spatie's Laravel package template](https://github.com/spatie/package-skeleton-laravel)

## License

The MIT License (MIT). See [LICENSE](LICENSE.md).
