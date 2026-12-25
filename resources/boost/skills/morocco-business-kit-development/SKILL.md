---
name: morocco-business-kit-development
description: Validate Moroccan ICE and RIB numbers, convert a RIB to an IBAN, calculate TVA, and write dirham amounts in French words with lagrichmohamed/morocco-business-kit. Use when working on forms, imports or invoices that contain an ICE, a RIB, Moroccan TVA or an amount in words.
---

# Morocco Business Kit

## When to use this skill

Use it when code accepts, stores or displays a Moroccan ICE (company identifier) or RIB (bank account number), calculates Moroccan TVA, or writes a dirham amount in French words. Do not write your own version of these.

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

Pass amounts as strings, never floats. `TvaRate::Reduced` is 10%. The developer chooses the rate: ask when it is not known.

For another rate, such as the original rate of an older invoice, or 0% for an exempt line, pass a whole number from 0 to 100. Anything else throws `InvalidTvaRate`.

```php
$amount = Tva::fromHt('1000.00', 14);
$amount->ttc;  // '1140.00'
```

## Amount in words

```php
use LagrichMohamed\MoroccoBusinessKit\Dirhams;

Dirhams::inWords('1290.50');
// 'mille deux cent quatre-vingt-dix dirhams et cinquante centimes'
```

French only. It returns only the amount, so write the sentence around it, such as "Arrêtée la présente facture à la somme de ...". Pass a string with at most two decimals. Anything else throws `InvalidDirhamsAmount`.

## Mistakes to avoid

- **Do not cast an ICE or RIB to an integer.** It loses leading zeros, and the rules reject integers. Store them in string columns.
- **Do not call a well-formed number "verified".** The check only covers the format and the check key, not whether the company or account exists.
