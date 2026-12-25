<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidIce;
use LagrichMohamed\MoroccoBusinessKit\Support\CheckKey;
use Stringable;

class Ice implements Stringable
{
    protected function __construct(
        protected string $digits,
    ) {}

    public static function from(mixed $input): self
    {
        return self::tryFrom($input) ?? throw InvalidIce::notWellFormed();
    }

    public static function tryFrom(mixed $input): ?self
    {
        if (! is_string($input)) {
            return null;
        }

        if (strlen($input) !== 15) {
            return null;
        }

        if (! ctype_digit($input)) {
            return null;
        }

        if (str_starts_with($input, '000000000')) {
            return null;
        }

        if (CheckKey::for(substr($input, 0, 13)) !== substr($input, 13)) {
            return null;
        }

        return new self($input);
    }

    public function __toString(): string
    {
        return $this->digits;
    }
}
