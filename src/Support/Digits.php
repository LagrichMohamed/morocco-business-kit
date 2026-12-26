<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

/** @internal */
class Digits
{
    public static function clean(mixed $input, int $length): ?string
    {
        if (! is_string($input)) {
            return null;
        }

        $digits = preg_replace('/[\p{Zs}\t.\-]+/u', '', $input);

        if ($digits === null) {
            return null;
        }

        if (strlen($digits) !== $length) {
            return null;
        }

        if (! ctype_digit($digits)) {
            return null;
        }

        return $digits;
    }
}
