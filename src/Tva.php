<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaRate;

class Tva
{
    protected function __construct(
        public string $ht,
        public string $tva,
        public string $ttc,
    ) {}

    public static function fromHt(string $amount, TvaRate|int $rate): self
    {
        $ht = self::toCentimes($amount);
        $tva = self::divideHalfUp($ht * self::toPercent($rate), 100);

        return self::fromCentimes($ht, $tva);
    }

    public static function fromTtc(string $amount, TvaRate|int $rate): self
    {
        $ttc = self::toCentimes($amount);
        $ht = self::divideHalfUp($ttc * 100, 100 + self::toPercent($rate));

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

    protected static function divideHalfUp(int $dividend, int $divisor): int
    {
        return intdiv(2 * $dividend + $divisor, 2 * $divisor);
    }

    protected static function toPercent(TvaRate|int $rate): int
    {
        if ($rate instanceof TvaRate) {
            return $rate->value;
        }

        if ($rate < 0 || $rate > 100) {
            throw InvalidTvaRate::outOfRange();
        }

        return $rate;
    }

    protected static function toCentimes(string $amount): int
    {
        if (! preg_match('/\A\d{1,13}(\.\d{1,2})?\z/', $amount)) {
            throw InvalidTvaAmount::notInDirhams();
        }

        [$dirhams, $centimes] = [...explode('.', $amount), ''];

        return (int) ($dirhams.str_pad($centimes, 2, '0'));
    }

    protected static function toDirhams(int $centimes): string
    {
        return sprintf('%d.%02d', intdiv($centimes, 100), $centimes % 100);
    }
}
