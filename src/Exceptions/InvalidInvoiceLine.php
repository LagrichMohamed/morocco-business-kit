<?php

namespace LagrichMohamed\MoroccoBusinessKit\Exceptions;

use InvalidArgumentException;
use Throwable;

class InvalidInvoiceLine extends InvalidArgumentException
{
    public static function missing(int $line, string $key): self
    {
        return new self("Line {$line} has no \"{$key}\".");
    }

    public static function invalid(int $line, string $key, Throwable $reason): self
    {
        return new self("Line {$line} has an invalid \"{$key}\". {$reason->getMessage()}", previous: $reason);
    }
}
