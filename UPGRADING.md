# Upgrading

## From 0.2 to 0.3

### One exception for amounts

`InvalidAmount` replaces `InvalidTvaAmount` and `InvalidDirhamsAmount`:

```php
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;

try {
    $amount = Tva::fromHt($input, TvaRate::Standard);
} catch (InvalidAmount) {
    // ...
}
```

### One amount format

`Tva` now accepts at most 12 digits before the dot, like `Dirhams`. It was 13.

### More banks

`Rib::bank()` now returns a bank for 41 codes that gave `null` before. If you use `match` on `Bank`, add a `default` arm or the new cases.

### PHP extensions

The package now needs `ext-dom`, which Laravel also needs. `TvaDeductions::saveZip()` needs `ext-zip`.
