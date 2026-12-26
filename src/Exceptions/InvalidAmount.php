<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidAmount extends InvalidArgumentException
{
    public static function notInDirhams(): self
    {
        return new self("The amount must be zero or more, in dirhams, such as '1290.50', with at most 12 digits before the dot and 2 after it.");
    }

    public static function tooLarge(): self
    {
        return new self('The amount is too large to calculate exactly.');
    }
}
