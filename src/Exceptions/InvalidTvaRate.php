<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidTvaRate extends InvalidArgumentException
{
    public static function outOfRange(): self
    {
        return new self('The TVA rate must be a whole number from 0 to 100.');
    }
}
