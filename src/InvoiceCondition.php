<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum InvoiceCondition: string
{
    case ClientIsBusiness = 'client_is_business';
    case SellerInTradeRegister = 'seller_in_trade_register';
    case TvaCharged = 'tva_charged';
    case TvaExempt = 'tva_exempt';
}
