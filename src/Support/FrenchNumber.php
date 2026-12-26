<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

/** @internal */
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
        if ($number === 0) {
            return self::$units[0];
        }

        return implode(' ', array_filter([
            self::scale(intdiv($number, 1_000_000_000), 'milliard'),
            self::scale(intdiv($number, 1_000_000) % 1000, 'million'),
            self::thousands(intdiv($number, 1000) % 1000),
            self::withPluralEnding($number % 1000),
        ]));
    }

    protected static function scale(int $count, string $name): string
    {
        if ($count === 0) {
            return '';
        }

        if ($count === 1) {
            return "un {$name}";
        }

        return self::withPluralEnding($count)." {$name}s";
    }

    protected static function thousands(int $count): string
    {
        if ($count === 0) {
            return '';
        }

        if ($count === 1) {
            return 'mille';
        }

        return self::belowOneThousand($count).' mille';
    }

    protected static function withPluralEnding(int $number): string
    {
        $words = self::belowOneThousand($number);

        $endsInHundreds = $number >= 200 && $number % 100 === 0;
        $endsInEighty = $number % 100 === 80;

        return $endsInHundreds || $endsInEighty ? "{$words}s" : $words;
    }

    protected static function belowOneThousand(int $number): string
    {
        $hundreds = intdiv($number, 100);
        $rest = $number % 100;

        return implode(' ', array_filter([
            $hundreds > 1 ? self::$units[$hundreds] : '',
            $hundreds > 0 ? 'cent' : '',
            $rest > 0 ? self::belowOneHundred($rest) : '',
        ]));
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
