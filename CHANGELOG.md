# Changelog

All notable changes to `morocco-business-kit` will be documented in this file.

## 0.3.2 - 2026-12-26

- Add the logo to the README

## 0.3.1 - 2026-12-26

- Name the XML inside the ZIP of the TVA deductions file after the tax ID, the year and the period, such as `releve-deductions-99900001-2027-01.xml`
- Explain in the README what the portal does with this file: it needs a draft declaration first, and replaces what is already in it

## 0.3.0 - 2026-12-26

Read [UPGRADING](UPGRADING.md) before you update from 0.2.

Added:

- `InvoiceCheck` finds which required items are missing on an invoice, and which ICE numbers are badly formed. `InvoiceItem` holds the label, article and condition of each item, in French, Arabic and English
- `InvoiceTotals` totals the lines of an invoice, with one TVA amount per rate
- `Withholding` calculates income tax and TVA withheld at the source, and the net to pay (CGI 2026, art. 19-IV-A, 73-II-B-8°, 117-IV and 117-V)
- `StampDuty` calculates the droit de timbre on cash payments (CGI 2026, art. 252-I-B)
- `TvaDeductions` checks a list of supplier invoices and makes the TVA deductions file, from the tax office's annex V4.0. Not yet tested on the Simpl-TVA portal
- `Ice::fake()` and `Rib::fake()` make numbers for tests
- 41 bank codes, including the regional Banques Populaires and the participative banks
- MCP tools: `check-invoice`, `calculate-invoice-totals`, `calculate-withholding` and `check-tva-deductions`

Changed:

- `InvalidAmount` replaces `InvalidTvaAmount` and `InvalidDirhamsAmount`
- Amounts have at most 12 digits before the dot everywhere. `Tva` accepted 13
- A result that is too large to be exact throws `InvalidAmount`
- The `calculate-tva` MCP tool accepts any whole rate from 0 to 100
- `ext-dom` is required, and `ext-zip` is suggested

## 0.2.0 - 2026-12-26

- Accept any whole TVA rate from 0 to 100 in `Tva::fromHt()` and `Tva::fromTtc()`, for older invoices and exempt lines
- Add `Dirhams::inWords()` to write an amount in French words
- Explain in the README how to check that a company or an account is real

## 0.1.0 - 2026-12-25

- Validate and clean ICE numbers
- Validate RIB numbers, find the bank, and convert to an IBAN
- Accept spaces, tabs, dots and hyphens in both, including Unicode spaces copied from PDF, Word or Excel
- Calculate TVA from HT or TTC at 20% and 10%
- Show validation messages in French, Arabic and English
- Add a local MCP server with the `check-ice`, `check-rib` and `calculate-tva` tools
- Add a Laravel Boost skill
