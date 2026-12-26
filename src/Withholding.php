<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Support\Centimes;

class Withholding
{
    protected function __construct(
        public string $incomeTax,
        public string $tva,
        public string $netToPay,
    ) {}

    public static function for(Tva|InvoiceTotals $amount, ?IncomeTaxWithholding $incomeTax, ?TvaWithholding $tva): self
    {
        $ht = Centimes::parse($amount->ht);
        $tvaCharged = Centimes::parse($amount->tva);

        $incomeTaxWithheld = Centimes::fraction($ht, $incomeTax?->rate() ?? 0, 100);
        $tvaWithheld = Centimes::fraction($tvaCharged, $tva?->rate() ?? 0, 100);

        return new self(
            incomeTax: Centimes::format($incomeTaxWithheld),
            tva: Centimes::format($tvaWithheld),
            netToPay: Centimes::format($ht + $tvaCharged - $incomeTaxWithheld - $tvaWithheld),
        );
    }
}
