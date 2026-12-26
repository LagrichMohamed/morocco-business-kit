<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

/** @internal */
class CheckKey
{
    public static function for(string $digits): string
    {
        $remainder = 0;

        foreach (str_split("{$digits}00") as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return str_pad((string) (97 - $remainder), 2, '0', STR_PAD_LEFT);
    }
}
