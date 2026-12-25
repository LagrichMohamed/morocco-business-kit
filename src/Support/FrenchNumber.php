<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

class FrenchNumber
{
    /** @var array<int, string> */
    protected static array $units = [
        'zéro', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf',
        'dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf',
    ];

    /** @var array<int, string> */
    protected static array $tens = [
        2 => 'vingt',
        3 => 'trente',
        4 => 'quarante',
        5 => 'cinquante',
        6 => 'soixante',
        8 => 'quatre-vingt',
    ];

    public static function inWords(int $number): string
    {
        return self::withPluralEnding($number);
    }

    protected static function withPluralEnding(int $number): string
    {
        $words = self::belowOneHundred($number);

        return $number === 80 ? "{$words}s" : $words;
    }

    protected static function belowOneHundred(int $number): string
    {
        if ($number < 20) {
            return self::$units[$number];
        }

        $ten = intdiv($number, 10);

        if ($ten === 7 || $ten === 9) {
            $ten--;
        }

        $words = self::$tens[$ten];
        $rest = $number - $ten * 10;

        if ($rest === 0) {
            return $words;
        }

        $rest = self::$units[$rest];

        if ($ten !== 8 && in_array($rest, ['un', 'onze'])) {
            return "{$words} et {$rest}";
        }

        return "{$words}-{$rest}";
    }
}
