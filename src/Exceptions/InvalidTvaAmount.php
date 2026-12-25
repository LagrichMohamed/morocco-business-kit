<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidTvaAmount extends InvalidArgumentException
{
    public static function notInDirhams(): self
    {
        return new self("The amount must be zero or more, in dirhams, such as '1250.50', with at most 13 digits before the dot and 2 after it.");
    }
}
