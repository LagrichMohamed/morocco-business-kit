<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum TvaDeductionIssueCode: string
{
    case InvalidTaxId = 'invalid_tax_id';
    case InvalidYear = 'invalid_year';
    case InvalidMonth = 'invalid_month';
    case InvalidQuarter = 'invalid_quarter';
    case MissingInvoiceNumber = 'missing_invoice_number';
    case MissingDescription = 'missing_description';
    case MissingSupplierName = 'missing_supplier_name';
    case MissingSupplierId = 'missing_supplier_id';
    case ForbiddenCharacter = 'forbidden_character';
    case InvalidAmount = 'invalid_amount';
    case InvalidRate = 'invalid_rate';
    case InvalidProrata = 'invalid_prorata';
    case MalformedIce = 'malformed_ice';
    case MissingSupplierTaxId = 'missing_supplier_tax_id';
    case MissingSupplierIce = 'missing_supplier_ice';
    case UnexpectedTva = 'unexpected_tva';
    case DuplicateInvoice = 'duplicate_invoice';
    case PaidBeforeInvoice = 'paid_before_invoice';
    case PaidAfterPeriod = 'paid_after_period';

    public function message(?string $locale = null): string
    {
        return trans("morocco-business-kit::tva_deductions.{$this->value}", locale: $locale);
    }
}
