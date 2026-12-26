<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Support\Centimes;

class StampDuty
{
    public const string Rate = '0.25';

    public const string Article = 'CGI, art. 252-I-B';

    public static function forCash(string $amount): string
    {
        $duty = Centimes::fraction(Centimes::parse($amount), Centimes::parse(self::Rate), 100 * 100);

        return Centimes::format($duty);
    }
}
