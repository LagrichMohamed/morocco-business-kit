<?php

return [
    'invalid_tax_id' => 'The tax ID (IF) of the company must contain only digits.',
    'invalid_year' => 'The year must be between 2000 and 2099.',
    'invalid_month' => 'The month must be between 1 and 12.',
    'invalid_quarter' => 'The quarter must be between 1 and 4.',
    'missing_invoice_number' => 'The invoice number is missing.',
    'missing_description' => 'The description of what was bought is missing.',
    'missing_supplier_name' => 'The name of the supplier is missing.',
    'missing_supplier_id' => 'The supplier needs a tax ID (IF) or an ICE.',
    'forbidden_character' => 'This text contains a character that an XML file cannot hold.',
    'invalid_amount' => 'The amount must be zero or more, such as 1290.50, with at most 12 digits before the dot and 2 after it.',
    'invalid_rate' => 'The TVA rate must be a whole number from 0 to 100.',
    'invalid_prorata' => 'The prorata must be a percentage from 0 to 100, with at most 2 decimals.',
    'malformed_ice' => 'The ICE of the supplier is not well formed. Check it on the invoice.',
    'missing_supplier_tax_id' => 'The tax ID (IF) of the supplier is missing.',
    'missing_supplier_ice' => 'The ICE of the supplier is missing.',
    'unexpected_tva' => 'The TVA is more than 1 dirham away from the HT amount multiplied by the rate.',
    'duplicate_invoice' => 'An earlier line has the same supplier, invoice number, rate and payment date.',
    'paid_before_invoice' => 'The payment date is before the invoice date.',
    'paid_after_period' => 'The payment date is after the end of the period.',
];
