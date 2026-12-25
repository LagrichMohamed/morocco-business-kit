<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidRib extends InvalidArgumentException
{
    public static function notWellFormed(): self
    {
        return new self('The value is not a well-formed RIB (24 digits with a correct check key).');
    }
}
