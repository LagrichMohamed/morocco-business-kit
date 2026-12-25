<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidDirhamsAmount extends InvalidArgumentException
{
    public static function notInDirhams(): self
    {
        return new self("The amount must be zero or more, in dirhams, such as '1290.50', with at most 12 digits before the dot and 2 after it.");
    }
}
