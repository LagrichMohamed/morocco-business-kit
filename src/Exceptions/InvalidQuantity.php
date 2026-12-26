<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;

class InvalidQuantity extends InvalidArgumentException
{
    public static function notAQuantity(): self
    {
        return new self("The quantity must be zero or more, as an integer or as text such as '1.5', with at most 12 digits before the dot and 3 after it.");
    }
}
