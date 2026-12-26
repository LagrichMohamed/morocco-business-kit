<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaRate;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

/** @internal */
class Percent
{
    public static function from(TvaRate|int $rate): int
    {
        if ($rate instanceof TvaRate) {
            return $rate->value;
        }

        if ($rate < 0 || $rate > 100) {
            throw InvalidTvaRate::outOfRange();
        }

        return $rate;
    }
}
