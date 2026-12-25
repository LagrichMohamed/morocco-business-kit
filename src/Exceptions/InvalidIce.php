<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidIce extends InvalidArgumentException
{
    public static function notWellFormed(): self
    {
        return new self('The value is not a well-formed ICE (15 digits with a correct check key).');
    }
}
