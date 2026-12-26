<?php

namespace LagrichMohamed\MoroccoBusinessKit;

use Illuminate\Support\Str;
use LagrichMohamed\MoroccoBusinessKit\Exceptions\UnknownInvoiceItem;

class InvoiceCheck
{
    /**
     * @param  array<int, InvoiceItem>  $missing
     * @param  array<int, InvoiceItem>  $malformed
     */
    protected function __construct(
        protected array $missing,
        protected array $malformed,
    ) {}

    /** @param array<string, mixed> $invoice */
    public static function for(
        array $invoice,
        bool $clientIsBusiness = true,
        bool $tvaExempt = false,
        bool $sellerInTradeRegister = true,
    ): self {
        foreach (array_keys($invoice) as $key) {
            InvoiceItem::tryFrom($key) ?? throw UnknownInvoiceItem::named($key);
        }

        $required = array_filter(
            InvoiceItem::cases(),
            fn (InvoiceItem $item) => match ($item->condition()) {
                InvoiceCondition::ClientIsBusiness => $clientIsBusiness,
                InvoiceCondition::SellerInTradeRegister => $sellerInTradeRegister,
                InvoiceCondition::TvaCharged => ! $tvaExempt,
                InvoiceCondition::TvaExempt => $tvaExempt,
                null => true,
            },
        );

        return new self(
            missing: array_values(array_filter(
                $required,
                fn (InvoiceItem $item) => self::isMissing($item, $invoice[$item->value] ?? null),
            )),
            malformed: array_values(array_filter(
                InvoiceItem::cases(),
                fn (InvoiceItem $item) => self::isMalformed($item, $invoice[$item->value] ?? null),
            )),
        );
    }

    public function isComplete(): bool
    {
        return $this->missing === [] && $this->malformed === [];
    }

    /** @return array<int, InvoiceItem> */
    public function missing(): array
    {
        return $this->missing;
    }

    /** @return array<int, InvoiceItem> */
    public function malformed(): array
    {
        return $this->malformed;
    }

    protected static function isMissing(InvoiceItem $item, mixed $value): bool
    {
        if ($item === InvoiceItem::Lines) {
            return ! self::hasCompleteLines($value);
        }

        return self::isBlank($value);
    }

    protected static function isMalformed(InvoiceItem $item, mixed $value): bool
    {
        if (! $item->isIce()) {
            return false;
        }

        if (self::isBlank($value)) {
            return false;
        }

        return Ice::tryFrom($value) === null;
    }

    protected static function hasCompleteLines(mixed $lines): bool
    {
        if (! is_array($lines) || $lines === []) {
            return false;
        }

        return array_filter($lines, self::isCompleteLine(...)) === $lines;
    }

    protected static function isCompleteLine(mixed $line): bool
    {
        if (! is_array($line)) {
            return false;
        }

        foreach (['description', 'quantity', 'price'] as $key) {
            if (self::isBlank($line[$key] ?? null)) {
                return false;
            }
        }

        return true;
    }

    protected static function isBlank(mixed $value): bool
    {
        if (is_string($value)) {
            return Str::trim($value) === '';
        }

        return $value === null || $value === [];
    }
}
