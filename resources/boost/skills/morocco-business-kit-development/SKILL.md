---
name: morocco-business-kit-development
description: Validate Moroccan ICE and RIB numbers, convert a RIB to an IBAN, and calculate TVA with lagrichmohamed/morocco-business-kit. Use when working on forms, imports or invoices that contain an ICE, a RIB or Moroccan TVA.
---

# Morocco Business Kit

## When to use this skill

Use it when code accepts, stores or displays a Moroccan ICE (company identifier) or RIB (bank account number), or calculates Moroccan TVA. Do not write your own check key or TVA calculation.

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

## Mistakes to avoid

- **Do not cast an ICE or RIB to an integer.** It loses leading zeros, and the rules reject integers. Store them in string columns.
- **Do not call a well-formed number "verified".** The check only covers the format and the check key, not whether the company or account exists.
