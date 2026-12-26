# Contributing

Thanks for helping. Issues and pull requests are welcome in English, French or Arabic.

## Before you start

Open an issue first for a new feature, and describe the real task a Moroccan Laravel developer would use it for.

## Never share real numbers

Do not put real ICE or RIB numbers in issues, tests or pull requests. A person's RIB is personal data. Use the made-up numbers from the tests.

## Pull requests

- Write a test for each change in behaviour.
- Follow [Spatie's guidelines](https://spatie.be/guidelines).
- Run the checks:

```bash
composer test
composer analyse
composer format
```

If you change a rule, such as a bank code, a check key, a tax rate or an invoice item, link to your source.

## Change an invoice item

The list lives in one place, so a change in the law should be a small edit:

1. `src/InvoiceItem.php`: the item, its article and its condition.
2. `resources/lang/fr/invoice.php`, `ar/invoice.php` and `en/invoice.php`: its label.

The check, the MCP tool and the demo site read the list from there. Then update what describes it: the expected list in `tests/InvoiceItemTest.php` and the table in the README. The tests fail until they match.

Cite the article and the edition of the text you read, such as "CGI 2026, art. 145-III-2°".

## Change a tax rate

| Rate | File |
| --- | --- |
| TVA | `src/TvaRate.php` |
| Withholding tax | `src/IncomeTaxWithholding.php` and `src/TvaWithholding.php` |
| Stamp duty | `src/StampDuty.php` |

Each one holds its article too. Add a changelog line that names the article and the edition of the code, and update the README.

## Amounts

Read, round and write amounts only with `src/Support/Centimes.php`. Never use floats.
