# Morocco Business Kit

[![Tests](https://github.com/LagrichMohamed/morocco-business-kit/actions/workflows/run-tests.yml/badge.svg?branch=main)](https://github.com/LagrichMohamed/morocco-business-kit/actions/workflows/run-tests.yml)
[![MIT licence](https://img.shields.io/badge/licence-MIT-blue.svg)](LICENSE.md)

Laravel validation and helpers for Moroccan businesses, built for Moroccan developers.

- Validate an ICE or a RIB, with error messages in French, Arabic and English
- Find the bank of a RIB and convert it to an IBAN
- Calculate TVA without floats
- Write an amount in words, in French
- Let AI agents run the same checks through a local MCP server

## Installation

You need PHP 8.3 or later, and Laravel 12 or 13.

```bash
composer require lagrichmohamed/morocco-business-kit
```

## Usage

The ICE and RIB numbers in this README are made up.

### Validate an ICE or a RIB

```php
use LagrichMohamed\MoroccoBusinessKit\Rules\IceRule;
use LagrichMohamed\MoroccoBusinessKit\Rules\RibRule;

$request->validate([
    'ice' => ['required', new IceRule],
    'rib' => ['required', new RibRule],
]);
```

Spaces, tabs, dots and hyphens are allowed, including the special spaces that appear when people copy from PDF, Word or Excel. The value must be a string, because an integer loses its leading zeros. Only the digits 0 to 9 are accepted.

Error messages follow the locale of your app. To change them, publish the translations:

```bash
php artisan vendor:publish --tag=morocco-business-kit-translations
```

### Clean an ICE before storing it

```php
use LagrichMohamed\MoroccoBusinessKit\Ice;

$ice = Ice::from('999 000 001 0000 75');  // throws InvalidIce when not well formed
$ice = Ice::tryFrom($input);              // null when not well formed

(string) $ice;  // '999000001000075'
```

### Work with a RIB

```php
use LagrichMohamed\MoroccoBusinessKit\Rib;

$rib = Rib::from('007 780 0001234567890123 96');  // throws InvalidRib when not well formed
$rib = Rib::tryFrom($input);                      // null when not well formed

$rib->bank();           // Bank::AttijariwafaBank, or null when the code is unknown
$rib->bank()?->label(); // 'Attijariwafa bank'
$rib->iban();           // 'MA64007780000123456789012396'
$rib->formatted();      // '007 780 0001234567890123 96'
```

A RIB with an unknown bank code can still be well formed.

### Calculate TVA

```php
use LagrichMohamed\MoroccoBusinessKit\Tva;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

$amount = Tva::fromHt('1000.00', TvaRate::Standard);   // 20%
$amount = Tva::fromTtc('1200.00', TvaRate::Standard);

$amount->ht;   // '1000.00'
$amount->tva;  // '200.00'
$amount->ttc;  // '1200.00'
```

Use `TvaRate::Reduced` for 10%. Amounts are strings in dirhams, with a dot and at most two decimals. Anything else, including a negative amount, throws `InvalidTvaAmount`.

For another rate, such as the original rate of an older invoice, or 0% for an exempt line, pass a whole number from 0 to 100:

```php
$amount = Tva::fromHt('1000.00', 14);

$amount->tva;  // '140.00'
$amount->ttc;  // '1140.00'
```

A number outside that range throws `InvalidTvaRate`.

### Write an amount in words

Moroccan invoices customarily end with a line such as "Arrêtée la présente facture à la somme de ...". We found no text that requires it, but accountants usually expect it.

```php
use LagrichMohamed\MoroccoBusinessKit\Dirhams;

Dirhams::inWords('1290.50');
// 'mille deux cent quatre-vingt-dix dirhams et cinquante centimes'
```

You get only the amount, so you write the sentence around it. The words are in French, in the traditional spelling, and the `intl` extension is not needed. Amounts are strings with a dot, at most 12 digits before it and two after it. Anything else throws `InvalidDirhamsAmount`.

## MCP server for AI agents

AI models often get long check key calculations wrong. This package includes a local [MCP](https://modelcontextprotocol.io) server, so an agent that reads your supplier lists or invoices can check each number with real code instead of guessing.

| Tool | What it does |
| --- | --- |
| `check-ice` | Says whether an ICE is well formed, and returns it cleaned |
| `check-rib` | Says whether a RIB is well formed, and returns the bank name and IBAN |
| `calculate-tva` | Calculates HT, TVA and TTC from an amount, at 20% or 10% |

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

The package does not log the numbers. Your agent does send what it reads to its AI provider, and a person's RIB is personal data, so think about that before sharing real ones.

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

### Rounding

We found no official rounding rule, so this is ours: round half up, to the centime.

- From HT: TVA is calculated and rounded, then TTC = HT + TVA.
- From TTC: HT is calculated and rounded, then TVA = TTC - HT.

HT + TVA is therefore always exactly TTC. On an invoice with many lines, rounding each line or only the total can give results that differ by a few centimes. That choice is yours.

### Sources

We found no official text for the ICE and RIB check keys, nor an official list of bank codes. The rules in this package come from public descriptions:

- ICE check key: [mysunday.ma](https://mysunday.ma/outils/verifier-ice)
- RIB structure and bank codes: [infopratique.ma](https://infopratique.ma/banques/rib-iban/) and [mparsio.com](https://mparsio.com/outils/code-banque)
- TVA rates: [expertisecomptable.ma](https://www.expertisecomptable.ma/guides/tva-maroc-2026/)

If you know of an official source, please open an issue.

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Contributing

See [CONTRIBUTING](CONTRIBUTING.md).

## Credits

- [Mohamed Lagrich](https://github.com/LagrichMohamed)
- Built from [Spatie's Laravel package template](https://github.com/spatie/package-skeleton-laravel)

## License

The MIT License (MIT). See [LICENSE](LICENSE.md).
