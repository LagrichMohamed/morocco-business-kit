<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Support\Centimes;
use LagrichMohamed\MoroccoBusinessKit\Support\Percent;

class Tva
{
    protected function __construct(
        public string $ht,
        public string $tva,
        public string $ttc,
    ) {}

    public static function fromHt(string $amount, TvaRate|int $rate): self
    {
        $ht = Centimes::parse($amount);
        $tva = Centimes::fraction($ht, Percent::from($rate), 100);

        return self::fromCentimes($ht, $tva);
    }

    public static function fromTtc(string $amount, TvaRate|int $rate): self
    {
        $ttc = Centimes::parse($amount);
        $ht = Centimes::fraction($ttc, 100, 100 + Percent::from($rate));

        return self::fromCentimes($ht, $ttc - $ht);
    }

    protected static function fromCentimes(int $ht, int $tva): self
    {
        return new self(
            ht: Centimes::format($ht),
            tva: Centimes::format($tva),
            ttc: Centimes::format($ht + $tva),
        );
    }
}
