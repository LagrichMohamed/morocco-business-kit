<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidDirhamsAmount;
use LagrichMohamed\MoroccoBusinessKit\Support\FrenchNumber;

class Dirhams
{
    public static function inWords(string $amount): string
    {
        [$dirhams, $centimes] = self::parse($amount);

        if ($centimes === 0) {
            return self::dirhamsInWords($dirhams);
        }

        if ($dirhams === 0) {
            return self::centimesInWords($centimes);
        }

        return self::dirhamsInWords($dirhams).' et '.self::centimesInWords($centimes);
    }

    /** @return array{int, int} */
    protected static function parse(string $amount): array
    {
        if (! preg_match('/\A\d{1,12}(\.\d{1,2})?\z/', $amount)) {
            throw InvalidDirhamsAmount::notInDirhams();
        }

        [$dirhams, $centimes] = [...explode('.', $amount), ''];

        return [(int) $dirhams, (int) str_pad($centimes, 2, '0')];
    }

    protected static function dirhamsInWords(int $dirhams): string
    {
        $words = FrenchNumber::inWords($dirhams);

        if ($dirhams < 2) {
            return "{$words} dirham";
        }

        if ($dirhams % 1_000_000 === 0) {
            return "{$words} de dirhams";
        }

        return "{$words} dirhams";
    }

    protected static function centimesInWords(int $centimes): string
    {
        $words = FrenchNumber::inWords($centimes);

        return $centimes === 1 ? "{$words} centime" : "{$words} centimes";
    }
}
