<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;

/** @internal */
class Centimes
{
    public static function parse(string $amount): int
    {
        return self::tryParse($amount) ?? throw InvalidAmount::notInDirhams();
    }

    public static function tryParse(string $amount): ?int
    {
        if (! preg_match('/\A\d{1,12}(\.\d{1,2})?\z/', $amount)) {
            return null;
        }

        [$dirhams, $centimes] = [...explode('.', $amount), ''];

        return (int) ($dirhams.str_pad($centimes, 2, '0'));
    }

    public static function format(int $centimes): string
    {
        return sprintf('%d.%02d', intdiv($centimes, 100), $centimes % 100);
    }

    public static function fraction(int $centimes, int $numerator, int $denominator): int
    {
        if ($numerator > 0 && $centimes > intdiv(PHP_INT_MAX, $numerator)) {
            throw InvalidAmount::tooLarge();
        }

        $product = $centimes * $numerator;
        $remainder = $product % $denominator;
        $quotient = intdiv($product, $denominator);

        return $remainder >= $denominator - $remainder ? $quotient + 1 : $quotient;
    }

    /** @param array<int, int> $amounts */
    public static function sum(array $amounts): int
    {
        $sum = 0;

        foreach ($amounts as $amount) {
            if ($amount > PHP_INT_MAX - $sum) {
                throw InvalidAmount::tooLarge();
            }

            $sum += $amount;
        }

        return $sum;
    }
}
