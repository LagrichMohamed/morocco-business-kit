<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidIce;
use LagrichMohamed\MoroccoBusinessKit\Support\CheckKey;
use LagrichMohamed\MoroccoBusinessKit\Support\Digits;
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
        $digits = Digits::clean($input, length: 15);

        if ($digits === null) {
            return null;
        }

        if (str_starts_with($digits, '000000000')) {
            return null;
        }

        if (CheckKey::for(substr($digits, 0, 13)) !== substr($digits, 13)) {
            return null;
        }

        return new self($digits);
    }

    public static function fake(): self
    {
        $digits = '999'.Digits::random(10);

        return new self($digits.CheckKey::for($digits));
    }

    public function __toString(): string
    {
        return $this->digits;
    }
}
