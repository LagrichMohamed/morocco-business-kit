# Changelog

All notable changes to `morocco-business-kit` will be documented in this file.

## 0.1.0 - Unreleased

- Validate and clean ICE numbers
- Validate RIB numbers, find the bank, and convert to an IBAN
- Accept spaces, tabs, dots and hyphens in both, including Unicode spaces copied from PDF, Word or Excel
- Calculate TVA from HT or TTC at 20% and 10%
- Show validation messages in French, Arabic and English
- Add a local MCP server with the `check-ice`, `check-rib` and `calculate-tva` tools
- Add a Laravel Boost skill
