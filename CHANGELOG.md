# Changelog

All notable changes to `morocco-business-kit` will be documented in this file.

## 0.3.0 - Unreleased

- Add `InvoiceCheck` to find which required items are missing on an invoice, and which ICE numbers are badly formed
- Add `InvoiceItem` with the label, article and condition of each item, in French, Arabic and English
- Add the `check-invoice` tool to the local MCP server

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
