<?php

namespace LagrichMohamed\MoroccoBusinessKit;

class Tva
{
    protected function __construct(
        public string $ht,
        public string $tva,
        public string $ttc,
    ) {}

    public static function fromHt(string $amount, TvaRate $rate): self
    {
        $ht = self::toCentimes($amount);
        $tva = intdiv($ht * $rate->value, 100);

        return self::fromCentimes($ht, $tva);
    }

    public static function fromTtc(string $amount, TvaRate $rate): self
    {
        $ttc = self::toCentimes($amount);
        $ht = intdiv($ttc * 100, 100 + $rate->value);

        return self::fromCentimes($ht, $ttc - $ht);
    }

    protected static function fromCentimes(int $ht, int $tva): self
    {
        return new self(
            ht: self::toDirhams($ht),
            tva: self::toDirhams($tva),
            ttc: self::toDirhams($ht + $tva),
        );
    }

    protected static function toCentimes(string $amount): int
    {
        [$dirhams, $centimes] = [...explode('.', $amount), ''];

        return (int) ($dirhams.str_pad($centimes, 2, '0'));
    }

    protected static function toDirhams(int $centimes): string
    {
        return sprintf('%d.%02d', intdiv($centimes, 100), $centimes % 100);
    }
}
