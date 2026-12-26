<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidRib;
use LagrichMohamed\MoroccoBusinessKit\Support\CheckKey;
use LagrichMohamed\MoroccoBusinessKit\Support\Digits;
use Stringable;

class Rib implements Stringable
{
    protected function __construct(
        protected string $digits,
    ) {}

    public static function from(mixed $input): self
    {
        return self::tryFrom($input) ?? throw InvalidRib::notWellFormed();
    }

    public static function tryFrom(mixed $input): ?self
    {
        $digits = Digits::clean($input, length: 24);

        if ($digits === null) {
            return null;
        }

        if (CheckKey::for(substr($digits, 0, 22)) !== substr($digits, 22)) {
            return null;
        }

        return new self($digits);
    }

    public static function fake(?Bank $bank = null): self
    {
        $banks = Bank::cases();
        $bank ??= $banks[array_rand($banks)];
        $digits = "{$bank->value}999".Digits::random(16);

        return new self($digits.CheckKey::for($digits));
    }

    public function bank(): ?Bank
    {
        return Bank::tryFrom(substr($this->digits, 0, 3));
    }

    public function iban(): string
    {
        return "MA64{$this->digits}";
    }

    public function formatted(): string
    {
        return implode(' ', [
            substr($this->digits, 0, 3),
            substr($this->digits, 3, 3),
            substr($this->digits, 6, 16),
            substr($this->digits, 22),
        ]);
    }

    public function __toString(): string
    {
        return $this->digits;
    }
}
