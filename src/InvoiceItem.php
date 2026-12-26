<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum InvoiceItem: string
{
    case Number = 'number';
    case Date = 'date';
    case SellerName = 'seller_name';
    case SellerIce = 'seller_ice';
    case SellerTaxId = 'seller_tax_id';
    case SellerProfessionalTax = 'seller_professional_tax';
    case SellerTradeRegister = 'seller_trade_register';
    case ClientName = 'client_name';
    case ClientAddress = 'client_address';
    case ClientIce = 'client_ice';
    case Lines = 'lines';
    case Tva = 'tva';
    case Exemption = 'exemption';
    case Payment = 'payment';

    public function label(?string $locale = null): string
    {
        return trans("morocco-business-kit::invoice.{$this->value}", locale: $locale);
    }

    public function article(): string
    {
        return match ($this) {
            self::Number => 'CGI, art. 145-III',
            self::Date => 'CGI, art. 145-III-3°',
            self::SellerName => 'CGI, art. 145-III-1°',
            self::SellerIce => 'CGI, art. 145-VIII',
            self::SellerTaxId, self::SellerProfessionalTax => 'CGI, art. 145-III-2°',
            self::SellerTradeRegister => 'Code de commerce, art. 49',
            self::ClientName, self::ClientAddress, self::ClientIce => 'CGI, art. 145-III-4°',
            self::Lines => 'CGI, art. 145-III-5°',
            self::Tva, self::Exemption => 'CGI, art. 145-III-6°',
            self::Payment => 'CGI, art. 145-III-7°',
        };
    }

    public function condition(): ?InvoiceCondition
    {
        return match ($this) {
            self::SellerTradeRegister => InvoiceCondition::SellerInTradeRegister,
            self::ClientIce => InvoiceCondition::ClientIsBusiness,
            self::Tva => InvoiceCondition::TvaCharged,
            self::Exemption => InvoiceCondition::TvaExempt,
            default => null,
        };
    }

    public function isIce(): bool
    {
        return in_array($this, [self::SellerIce, self::ClientIce]);
    }
}
