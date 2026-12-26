<?php

namespace LagrichMohamed\MoroccoBusinessKit\Support;

use Closure;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidAmount;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidInvoiceLine;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidQuantity;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\InvalidTvaRate;
use LagrichMohamed\MoroccoBusinessKit\TvaRate;

/** @internal */
class InvoiceLine
{
    protected function __construct(
        public int $ht,
        public int $rate,
    ) {}

    public static function from(mixed $line, int $number): self
    {
        $read = fn (string $key, Closure $parse) => self::read($line, $number, $key, $parse);

        $thousandths = $read('quantity', self::thousandths(...));
        $price = $read('price', self::centimes(...));
        $rate = $read('rate', self::percent(...));

        return new self(Centimes::fraction($price, $thousandths, 1000), $rate);
    }

    /** @param Closure(mixed): int $parse */
    protected static function read(mixed $line, int $number, string $key, Closure $parse): int
    {
        $value = is_array($line) ? $line[$key] ?? null : null;

        if ($value === null || (is_string($value) && Str::trim($value) === '')) {
            throw InvalidInvoiceLine::missing($number, $key);
        }

        try {
            return $parse($value);
        } catch (InvalidArgumentException $exception) {
            throw InvalidInvoiceLine::invalid($number, $key, $exception);
        }
    }

    protected static function thousandths(mixed $quantity): int
    {
        if (is_int($quantity)) {
            $quantity = (string) $quantity;
        }

        if (! is_string($quantity) || ! preg_match('/\A\d{1,12}(\.\d{1,3})?\z/', $quantity)) {
            throw InvalidQuantity::notAQuantity();
        }

        [$whole, $decimals] = [...explode('.', $quantity), ''];

        return (int) ($whole.str_pad($decimals, 3, '0'));
    }

    protected static function centimes(mixed $price): int
    {
        return is_string($price) ? Centimes::parse($price) : throw InvalidAmount::notInDirhams();
    }

    protected static function percent(mixed $rate): int
    {
        return is_int($rate) || $rate instanceof TvaRate ? Percent::from($rate) : throw InvalidTvaRate::outOfRange();
    }
}
