<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use DateTimeInterface;
use Illuminate\Support\Str;

class TvaDeduction
{
    public string $supplierTaxId;

    public string $supplierIce;

    public function __construct(
        public string $invoiceNumber,
        public string $description,
        public string $ht,
        public string $tva,
        public TvaRate|int $rate,
        public string $supplierName,
        ?string $supplierTaxId,
        ?string $supplierIce,
        public PaymentMethod $paymentMethod,
        public DateTimeInterface $paidOn,
        public DateTimeInterface $invoicedOn,
        public int|string|null $prorata = null,
    ) {
        $this->invoiceNumber = Str::trim($invoiceNumber);
        $this->description = Str::trim($description);
        $this->supplierName = Str::trim($supplierName);
        $this->supplierTaxId = Str::trim($supplierTaxId ?? '');
        $this->supplierIce = (string) (Ice::tryFrom($supplierIce) ?? Str::trim($supplierIce ?? ''));
    }
}
