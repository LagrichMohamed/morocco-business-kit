<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

class Digits
{
    public static function clean(mixed $input, int $length): ?string
    {
        if (! is_string($input)) {
            return null;
        }

        $digits = str_replace([' ', '.', '-'], '', $input);

        if (strlen($digits) !== $length) {
            return null;
        }

        if (! ctype_digit($digits)) {
            return null;
        }

        return $digits;
    }
}
